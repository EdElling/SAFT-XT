<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\User;
use DateTimeInterface;

/**
 * Feste Teile einer Regelformel (B-142 P2.1, FORMULA_SPEC Abschnitt 18, ARCHITECTURE Nr. 78): `changed(feld)`,
 * `old(feld)`, `isblank(feld)`, `user()`, `has_role('Rolle')` und die Benutzer-Felder des Datensatzes werden vor dem
 * Prüfen als Zahl, Datum oder Text eingesetzt; danach prüfen FormulaAnalyzer und Evaluator wie in berechneten Feldern.
 * Im Prüfer ($record null) stehen Platzhalter des richtigen Typs.
 *
 * - `changed(feld)`: beim Anlegen „ist gefüllt“, beim Ändern „wurde geändert“, beim Löschen 0.
 * - `old(feld)`: der gespeicherte Wert (beim Anlegen leer, beim Löschen der gespeicherte).
 * - `user()`: die auslösende Person, ohne Person leer; `has_role()` deren Rollen in der App, ohne Person 0. Unter
 *   „Ansicht als Rolle“ zählen die simulierten Rollen (wie im Zeilenrecht, Nr. 77).
 */
final class RuleScope
{
    /** Platzhalter je Typ für die Prüfung (wie ProcessScope). */
    private const array PLACEHOLDERS = [
        FormulaAnalyzer::NUMBER => '1',
        FormulaAnalyzer::DATE => '2000-01-01',
        FormulaAnalyzer::DATETIME => '2000-01-01 00:00:00',
    ];

    /** @var list<string>|null Rollen der App (Kleinschreibung), nur ausserhalb des Prüfers */
    private ?array $roles = null;

    public function __construct(
        public readonly CustomTable $table,
        public readonly ?DynamicRecord $record,
        public readonly string $event,
        public readonly ?User $user = null,
    ) {}

    /** Prüfer: Platzhalter statt Werte. */
    public static function placeholders(CustomTable $table, string $event = RuleFormat::UPDATED): self
    {
        return new self($table, null, $event);
    }

    public function checking(): bool
    {
        return $this->record === null;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    public function bind(array $node): array
    {
        return Printer::map($node, function (array $node): array {
            $pos = (int) ($node['pos'] ?? 1);
            $call = $node['call'] ?? null;

            if (is_string($call) && isset(RuleFormat::FUNCTIONS[$call])) {
                return $this->call($call, (array) ($node['args'] ?? []), $pos);
            }

            // Benutzer-Felder des Datensatzes: ihr Schlüssel als Zahl, damit `verantwortlich = user()` geht.
            if (isset($node['field']) && ! isset($node['path']) && ($field = $this->field((string) $node['field'])) !== null && $field->valueType() === FieldType::User) {
                return $this->number($this->checking() ? '1' : $this->record?->getAttribute($field->name), $pos);
            }

            return $node;
        });
    }

    /**
     * Feld der Grundtabelle (aktiv), sonst null.
     */
    public function field(string $name): ?CustomField
    {
        return $this->table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active);
    }

    /**
     * @param  list<array<string, mixed>>  $args
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function call(string $call, array $args, int $pos): array
    {
        [$min, $max] = RuleFormat::FUNCTIONS[$call];

        if (count($args) < $min || count($args) > $max) {
            throw FormulaException::at($pos, __('rules.errors.arguments', ['function' => $call, 'count' => $min]));
        }

        if ($call === 'user') {
            return $this->number($this->checking() ? '1' : $this->user?->getKey(), $pos);
        }

        if ($call === 'has_role') {
            return ['num' => $this->holdsRole($args[0], $pos) ? '1' : '0', 'pos' => $pos];
        }

        $name = isset($args[0]['field']) && ! isset($args[0]['path']) ? (string) $args[0]['field'] : '';
        $field = $name === '' ? null : $this->field($name);

        if ($field === null || in_array($field->valueType(), [FieldType::File], true)) {
            throw FormulaException::at((int) ($args[0]['pos'] ?? $pos), __('rules.errors.own_field', ['function' => $call]));
        }

        return match ($call) {
            'changed' => ['num' => $this->checking() || $this->changed($field) ? '1' : '0', 'pos' => $pos],
            'isblank' => ['num' => $this->checking() || self::blank($this->record?->getAttribute($field->name)) ? '1' : '0', 'pos' => $pos],
            default => $this->old($field, $pos),
        };
    }

    private function changed(CustomField $field): bool
    {
        $record = $this->record;

        return match ($this->event) {
            RuleFormat::CREATED => ! self::blank($record?->getAttribute($field->name)),
            RuleFormat::UPDATED => (bool) $record?->isDirty($field->name),
            default => false,
        };
    }

    /** @return array<string, mixed> */
    private function old(CustomField $field, int $pos): array
    {
        $type = FormulaAnalyzer::targetOf($field->valueType());

        $key = in_array($field->valueType(), [FieldType::Relation, FieldType::User], true);

        if ($this->checking()) {
            return match (true) {
                $key => ['num' => '1', 'pos' => $pos],
                $type === null => ['str' => 'x', 'pos' => $pos],
                default => self::literal($type, self::PLACEHOLDERS[$type], $pos),
            };
        }

        $value = $this->event === RuleFormat::CREATED ? null : $this->record?->getOriginal($field->name);

        if ($value instanceof DateTimeInterface) {
            $value = $value->format($field->valueType() === FieldType::Date ? 'Y-m-d' : 'Y-m-d H:i:s');
        }

        if ($key) {
            return $this->number($value, $pos);
        }

        return $type === null ? ['str' => self::blank($value) ? '' : (string) $value, 'pos' => $pos] : self::literal($type, $value, $pos);
    }

    /**
     * Rolle der App per Name (ohne Gross-/Kleinschreibung); unbekannt ist ein Fehler, auch im Prüfer.
     *
     * @param  array<string, mixed>  $arg
     *
     * @throws FormulaException
     */
    private function holdsRole(array $arg, int $pos): bool
    {
        $name = isset($arg['str']) ? mb_strtolower(trim((string) $arg['str']), 'UTF-8') : null;
        $roles = $this->table->app_id === null ? collect() : Role::query()->where('app_id', $this->table->app_id)->pluck('name');

        if ($name === null || ! $roles->contains(static fn (mixed $role): bool => mb_strtolower((string) $role, 'UTF-8') === $name)) {
            throw FormulaException::at((int) ($arg['pos'] ?? $pos), __('rules.errors.unknown_role', ['role' => (string) ($arg['str'] ?? '?'), 'roles' => $roles->implode(', ')]));
        }

        if ($this->checking() || $this->user === null) {
            return $this->checking();
        }

        $this->roles ??= $this->user->roles
            ->filter(fn (mixed $role): bool => $role instanceof Role && $role->app_id === $this->table->app_id)
            ->map(static fn (Role $role): string => mb_strtolower((string) $role->name, 'UTF-8'))
            ->values()->all();

        return in_array($name, $this->roles, true);
    }

    /** @return array<string, mixed> */
    private function number(mixed $value, int $pos): array
    {
        return self::blank($value) ? ['str' => '', 'pos' => $pos] : ['num' => (string) $value, 'pos' => $pos];
    }

    /** @return array<string, mixed> */
    private static function literal(string $type, mixed $value, int $pos): array
    {
        if (self::blank($value)) {
            return ['str' => '', 'pos' => $pos];
        }

        return $type === FormulaAnalyzer::NUMBER
            ? ['num' => is_bool($value) ? ($value ? '1' : '0') : (string) $value, 'pos' => $pos]
            : ['str' => (string) $value, 'type' => $type, 'pos' => $pos];
    }

    private static function blank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
