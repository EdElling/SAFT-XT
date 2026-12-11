<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Schema\FieldDefinitionNormalizer;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Processes\ProcessScope;

/**
 * Prüft eine Einschränkung im Kontext Zeilenrecht (B-020 Z2a, ARCHITECTURE Nr. 38, FORMULA_SPEC) und liefert den Baum
 * mit Feld-IDs (RowFilterTree). Erlaubt ist eine Teilmenge der Formelsprache, alles andere ist ein Fehler mit Position:
 *
 * - Bedingungen: Vergleich, `and`, `or`, Klammern, `isblank(x)`, ein Ja/Nein-Feld allein, `exists(kind, bedingung[,
 *   verknüpfung])`, `master(verknüpfung)`
 * - Vergleich: links ein Feld, ein Pfad über Verknüpfungen (`kurs.lehrperson.benutzer`) oder eine Systemspalte, rechts
 *   ein fester Wert oder `user()` (Z2a-j); Werte passend zur Art des Felds (Z2a-l), Personen nur mit `user()` (Z2a-k)
 * - höchstens 5 Ebenen für Pfade, exists() und Ketten aus master(); Pfade nur innerhalb einer Verbindung; Kreise über
 *   master() abgelehnt (Z2a-e)
 * - Personen-Tabellen (Z4, ARCHITECTURE Nr. 77): rechts `me('tabelle'[, 'benutzerfeld'])[.feld]` mit `=`/`<>` – ein Feld
 *   gleicher Art bzw. ohne Feld der Datensatz selbst gegen eine Verknüpfung auf diese Tabelle; `has_role('Name')` als
 *   Bedingung, Rollen der App der Tabelle. Beide nicht im Kontext Auswahl.
 */
final class RowFilterAnalyzer
{
    public const int MAX_DEPTH = 5;

    /** Funktionen des Kontexts. */
    public const array FUNCTIONS = ['user' => [0, 0], 'isblank' => [1, 1], 'exists' => [2, 3], 'master' => [1, 1], 'me' => [1, 2], 'has_role' => [1, 1]];

    /** Nur im Zeilenrecht, nicht in der Auswahl (Nr. 52, Nr. 77). */
    public const array ROW_ONLY = ['master', 'me', 'has_role'];

    /** Nur im Kontext Auswahl (B-226): keine Kind-Datensätze, die die Bedingung erfüllen. */
    public const array SELECTION_FUNCTIONS = ['notexists' => [2, 3]];

    /** Reserviert für spätere Etappen (FORMULA_SPEC §11): within (Z6), today/now (B-142). */
    public const array RESERVED = ['within', 'today', 'now'];

    private const array MIRRORED = ['=' => '=', '<>' => '<>', '<' => '>', '<=' => '>=', '>' => '<', '>=' => '<='];

    /** Kontext Auswahl (B-142 P1a.1, Nr. 52): berechnete Felder als Spalten, Feld gegen Feld, kein master(). */
    private bool $selection = false;

    public function __construct(private readonly Parser $parser, private readonly CustomTableLookup $lookup) {}

    /**
     * Ein Glied einer Auswahl (ARCHITECTURE Nr. 52, FORMULA_SPEC Abschnitt 16) als Vorfilter prüfen: die Teilmenge des
     * Zeilenrechts, dazu berechnete Felder als gespeicherte Spalten und Feld gegen Feld (Zahl gegen Zahl, Datum gegen
     * Datum, ohne Pfad); `master()` gibt es hier nicht. Wirft, wenn das Glied nicht übersetzbar ist.
     *
     * @param  array<string, mixed>  $node  Knoten des Parsers, feste Teile schon ausgerechnet
     * @return array<string, mixed> Baum mit Feld-IDs
     *
     * @throws FormulaException
     */
    public function compileSelection(array $node, CustomTable $table): array
    {
        $before = $this->selection;
        $this->selection = true;

        try {
            return $this->condition($node, $table, 0);
        } finally {
            $this->selection = $before;
        }
    }

    /**
     * Formel lesen und prüfen.
     *
     * @return array<string, mixed> Baum mit Feld-IDs
     *
     * @throws FormulaException
     */
    public function compile(string $formula, CustomTable $table): array
    {
        $tree = $this->condition($this->parser->parse($formula), $table, 0);
        $this->assertNoMasterCycle($table, $tree);

        return $tree;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function condition(array $node, CustomTable $table, int $depth): array
    {
        $pos = (int) ($node['pos'] ?? 1);

        if (isset($node['op']) && in_array($node['op'], ['and', 'or'], true)) {
            return ['op' => $node['op'], 'left' => $this->condition((array) $node['left'], $table, $depth), 'right' => $this->condition((array) $node['right'], $table, $depth)];
        }

        if (isset($node['op']) && in_array($node['op'], Parser::COMPARISONS, true)) {
            return $this->comparison($node, $table, $depth);
        }

        if (isset($node['op']) || isset($node['neg'])) {
            throw FormulaException::at($pos, __('row_access.errors.arithmetic'));
        }

        if (isset($node['call'])) {
            return $this->call($node, $table, $depth);
        }

        // Ein Ja/Nein-Feld allein ist eine Bedingung (bezahlt = bezahlt = 1).
        if (isset($node['field']) || isset($node['path'])) {
            [$ref, $kind, $label] = $this->reference($node, $table, $depth);

            if ($kind === RowFilterTypes::BOOLEAN) {
                return $ref;
            }

            throw FormulaException::at($pos, $kind === RowFilterTypes::RELATION
                ? __('row_access.errors.relation', ['field' => $label])
                : __('row_access.errors.condition_expected'));
        }

        throw FormulaException::at($pos, __('row_access.errors.condition_expected'));
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function call(array $node, CustomTable $table, int $depth): array
    {
        $pos = (int) ($node['pos'] ?? 1);
        $name = (string) $node['call'];
        $args = array_values((array) $node['args']);

        if ($this->selection && in_array($name, self::ROW_ONLY, true)) {
            throw FormulaException::at($pos, __('row_access.errors.unknown_function', ['function' => $name]));
        }

        if (in_array($name, self::RESERVED, true)) {
            throw FormulaException::at($pos, __('row_access.errors.reserved', ['function' => $name]));
        }

        $functions = $this->selection ? [...self::FUNCTIONS, ...self::SELECTION_FUNCTIONS] : self::FUNCTIONS;
        [$min, $max] = $functions[$name] ?? throw FormulaException::at($pos, __('row_access.errors.unknown_function', ['function' => $name]));

        if (count($args) < $min || count($args) > $max) {
            throw FormulaException::at($pos, __('row_access.errors.arguments', ['function' => $name]));
        }

        return match ($name) {
            'isblank' => ['call' => 'isblank', 'args' => [$this->reference($args[0], $table, $depth)[0]]],
            'exists' => $this->exists($args, $pos, $table, $depth),
            'notexists' => $this->exists($args, $pos, $table, $depth, negated: true),
            'master' => $this->master($args[0], $table, $depth),
            'has_role' => $this->roleCondition($args[0], $table, $pos),
            'me' => throw FormulaException::at($pos, __('row_access.errors.me_position')),
            default => throw FormulaException::at($pos, __('row_access.errors.user_position')),
        };
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function comparison(array $node, CustomTable $table, int $depth): array
    {
        $pos = (int) ($node['pos'] ?? 1);
        $op = (string) $node['op'];
        $left = (array) $node['left'];
        $right = (array) $node['right'];

        // menge * 2 > 3: Rechnen auf einer Seite geht nicht in SQL; vor dem Umdrehen, sonst irreführt die Meldung zum Wert.
        foreach ([$left, $right] as $side) {
            if (isset($side['op'])) {
                throw FormulaException::at((int) ($side['pos'] ?? $pos), $this->selection ? __('data.selection.hints.arithmetic') : __('row_access.errors.arithmetic'));
            }
        }

        // user() = verantwortlich, 5 < menge: Wert links, Bezug rechts → umdrehen.
        if (! self::isReference($left) && self::isReference($right)) {
            [$left, $right, $op] = [$right, $left, self::MIRRORED[$op]];
        }

        if (! self::isReference($left)) {
            throw FormulaException::at($pos, __('row_access.errors.value_expected'));
        }

        if ($this->selection && self::isRecordKey($left, $table)) {
            return $this->recordKey($op, $right, $table, $pos);
        }

        if ($this->selection && self::isReference($right)) {
            return $this->columns($op, $left, $right, $table, $depth, $pos);
        }

        [$ref, $kind, $label] = $this->reference($left, $table, $depth);

        if (($right['call'] ?? null) === 'me') {
            return $this->selection
                ? throw FormulaException::at((int) ($right['pos'] ?? $pos), __('row_access.errors.unknown_function', ['function' => 'me']))
                : ['op' => $op, 'left' => $ref, 'right' => $this->me($right, $op, $kind, $label, $ref, $table, $pos)];
        }

        if ($kind === RowFilterTypes::RELATION) {
            // Auswahl (B-142 P1b.2, ARCHITECTURE Nr. 63): eine Verknüpfung gleich bzw. ungleich einem festen Schlüssel,
            // z. B. semester = param(semester) oder kunde = @kunde in einem Lauf. In Zeilenrechten bleibt es beim Pfad.
            $key = isset($right['num']) && preg_match('/^\d+$/', (string) $right['num']) === 1 ? ['num' => (string) $right['num']]
                : (isset($right['str']) && (string) $right['str'] !== '' ? ['str' => (string) $right['str']] : null);

            if ($this->selection && $key !== null && in_array($op, ['=', '<>'], true)) {
                return ['op' => $op, 'left' => $ref, 'right' => $key];
            }

            throw FormulaException::at((int) ($left['pos'] ?? $pos), __('row_access.errors.relation', ['field' => $label]));
        }

        if ($kind === RowFilterTypes::FILE) {
            throw FormulaException::at((int) ($left['pos'] ?? $pos), __('row_access.errors.file', ['field' => $label]), FormulaException::FINAL);
        }

        if (! in_array($op, RowFilterTypes::OPERATORS[$kind], true)) {
            throw FormulaException::at($pos, __('row_access.errors.operator', ['operator' => $op, 'field' => $label, 'allowed' => implode(' ', RowFilterTypes::OPERATORS[$kind])]));
        }

        return ['op' => $op, 'left' => $ref, 'right' => $this->value($right, $kind, $label, $ref, $pos)];
    }

    /**
     * `id` ohne Pfad in einer Tabelle ohne eigenes Feld `id`: der Datensatz selbst (B-229).
     *
     * @param  array<string, mixed>  $node
     */
    private static function isRecordKey(array $node, CustomTable $table): bool
    {
        return ($node['field'] ?? null) === 'id' && ! isset($node['path'])
            && $table->fields->first(static fn (CustomField $f): bool => $f->name === 'id' && $f->is_active) === null;
    }

    /**
     * Der Datensatz selbst (nur Auswahl, B-229, Nachtrag zu Nr. 63): `id = param(x)` bzw. `id <> param(x)`, nur mit einem
     * Parameter „Datensatz“ derselben Tabelle (ProcessScope::RECORD_MARK). Einen frei geschriebenen Schlüssel gibt es nicht
     * (Nr. 53); der Fehler ist endgültig, damit das Glied nicht in den Nachfilter geht.
     *
     * @param  array<string, mixed>  $right
     * @return array<string, mixed>
     */
    private function recordKey(string $op, array $right, CustomTable $table, int $pos): array
    {
        $mark = $right[ProcessScope::RECORD_MARK] ?? null;

        if ($mark === null || ! in_array($op, ['=', '<>'], true)) {
            throw FormulaException::at($pos, __('row_access.errors.record_key', ['table' => $table->label]), FormulaException::FINAL);
        }

        if ((string) $mark !== $table->name) {
            throw FormulaException::at($pos, __('row_access.errors.record_key_table', [
                'other' => $this->lookup->byName((string) $mark)->label ?? (string) $mark,
                'table' => $table->label,
            ]), FormulaException::FINAL);
        }

        $key = isset($right['num']) ? ['num' => (string) $right['num']] : ['str' => (string) ($right['str'] ?? '')];

        return ['op' => $op, 'left' => ['key' => true], 'right' => $key];
    }

    /**
     * Feld gegen Feld (nur Auswahl): beide in der Grundtabelle, ohne Pfad, Zahl gegen Zahl bzw. gleiche Datumsart; eine
     * leere Seite ergibt 0 wie die Leer-Regel (NULL in SQL).
     *
     * @param  array<string, mixed>  $left
     * @param  array<string, mixed>  $right
     * @return array<string, mixed>
     */
    private function columns(string $op, array $left, array $right, CustomTable $table, int $depth, int $pos): array
    {
        if (isset($left['path']) || isset($right['path'])) {
            throw FormulaException::at($pos, __('row_access.errors.value_expected'));
        }

        [$leftRef, $leftKind] = $this->reference($left, $table, $depth);
        [$rightRef, $rightKind] = $this->reference($right, $table, $depth);
        $numbers = [RowFilterTypes::INTEGER, RowFilterTypes::DECIMAL];
        $comparable = (in_array($leftKind, $numbers, true) && in_array($rightKind, $numbers, true))
            || ($leftKind === $rightKind && in_array($leftKind, [RowFilterTypes::DATE, RowFilterTypes::DATETIME], true));

        if (! $comparable) {
            throw FormulaException::at($pos, __('row_access.errors.value_expected'));
        }

        return ['op' => $op, 'left' => $leftRef, 'right' => $rightRef];
    }

    /**
     * Rechte Seite `me('tabelle'[, 'benutzerfeld'])[.feld]` (Z4, Nr. 77): der eigene Datensatz bzw. sein Feld, nur mit
     * `=`/`<>`. Die Tabelle gehört zur App der eingeschränkten Tabelle und liegt in app_data; ein Feld hat dieselbe Art
     * wie links (Verknüpfungen auf dieselbe Tabelle), ohne Feld steht links eine Verknüpfung auf die Personen-Tabelle.
     *
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $ref
     * @return array<string, mixed>
     */
    private function me(array $node, string $op, string $kind, string $label, array $ref, CustomTable $table, int $pos): array
    {
        $pos = (int) ($node['pos'] ?? $pos);
        $args = array_values((array) ($node['args'] ?? []));
        $path = array_map('strval', (array) ($node['me_path'] ?? []));

        if (count($args) < 1 || count($args) > 2) {
            throw FormulaException::at($pos, __('row_access.errors.arguments', ['function' => 'me']));
        }

        if (! in_array($op, ['=', '<>'], true)) {
            throw FormulaException::at($pos, __('row_access.errors.me_operator', ['operator' => $op]));
        }

        $name = isset($args[0]['str']) ? (string) $args[0]['str'] : (string) ($args[0]['field'] ?? '');
        $own = $this->lookup->byName($name);

        if ($own === null || $own->isExternal() || $own->app_id === null || (int) $own->app_id !== (int) $table->app_id) {
            throw FormulaException::at((int) ($args[0]['pos'] ?? $pos), __('row_access.errors.me_table', ['table' => $name]));
        }

        $users = $own->fields->filter(static fn (CustomField $f): bool => $f->is_active && RowFilterTypes::kind($f) === RowFilterTypes::PERSON)->values();

        if (isset($args[1])) {
            $userName = isset($args[1]['str']) ? (string) $args[1]['str'] : (string) ($args[1]['field'] ?? '');
            $user = $users->first(static fn (CustomField $f): bool => $f->name === $userName)
                ?? throw FormulaException::at((int) ($args[1]['pos'] ?? $pos), __('row_access.errors.me_user_field', ['field' => $userName, 'table' => $own->name, 'fields' => $users->pluck('name')->implode(', ')]));
        } elseif ($users->count() === 1) {
            $user = $users->first();
        } else {
            throw FormulaException::at($pos, $users->isEmpty()
                ? __('row_access.errors.me_no_user_field', ['table' => $own->name])
                : __('row_access.errors.me_user_field_needed', ['table' => $own->name, 'fields' => $users->pluck('name')->implode(', ')]));
        }

        $me = ['table_id' => (int) $own->id, 'user_field_id' => (int) $user->id, 'explicit' => isset($args[1])];
        $relationTarget = fn (CustomField $relation): ?string => $this->lookup->byName((string) ($relation->optionsArray()['table'] ?? ''))?->name;

        if ($path === []) {
            $left = isset($ref['field_id']) ? CustomField::query()->find((int) $ref['field_id']) : null;

            if ($kind !== RowFilterTypes::RELATION || ! $left instanceof CustomField || $relationTarget($left) !== $own->name) {
                throw FormulaException::at($pos, __('row_access.errors.me_record', ['field' => $label, 'table' => $own->name]));
            }

            return ['me' => $me];
        }

        if (count($path) > 1) {
            throw FormulaException::at($pos, __('row_access.errors.me_depth'));
        }

        $field = $own->fields->first(static fn (CustomField $f): bool => $f->name === $path[0] && $f->is_active)
            ?? throw FormulaException::at($pos, __('row_access.errors.unknown_field', ['field' => $path[0], 'table' => $own->name]));
        $fieldKind = RowFilterTypes::kind($field);
        $same = $fieldKind === $kind;

        if ($same && $kind === RowFilterTypes::RELATION) {
            $left = isset($ref['field_id']) ? CustomField::query()->find((int) $ref['field_id']) : null;
            $same = $left instanceof CustomField && $relationTarget($left) !== null && $relationTarget($left) === $relationTarget($field);
        }

        if (! $same || $kind === RowFilterTypes::FILE) {
            throw FormulaException::at($pos, __('row_access.errors.me_kind', ['field' => $label, 'other' => $own->name.'.'.$field->name]));
        }

        return ['me' => [...$me, 'field_id' => (int) $field->id]];
    }

    /**
     * `has_role('Name')` (Z4, Nr. 77): eine Rolle der App der Tabelle, gespeichert über ihre ID.
     *
     * @param  array<string, mixed>  $arg
     * @return array<string, mixed>
     */
    private function roleCondition(array $arg, CustomTable $table, int $pos): array
    {
        $pos = (int) ($arg['pos'] ?? $pos);
        $name = isset($arg['str']) ? trim((string) $arg['str']) : throw FormulaException::at($pos, __('row_access.errors.role_name'));
        $roles = $table->app_id === null ? collect() : Role::query()->where('app_id', $table->app_id)->orderBy('name')->get(['id', 'name']);
        $role = $roles->first(static fn (Role $r): bool => $r->name === $name)
            ?? $roles->first(static fn (Role $r): bool => mb_strtolower((string) $r->name, 'UTF-8') === mb_strtolower($name, 'UTF-8'))
            ?? throw FormulaException::at($pos, __('row_access.errors.unknown_role', ['role' => $name, 'roles' => $roles->pluck('name')->implode(', ')]));

        return ['role_id' => (int) $role->getKey()];
    }

    /**
     * Fester Wert passend zur Art (Z2a-l) oder user() bei Personen (Z2a-k).
     *
     * @param  array<string, mixed>  $node
     * @param  array<string, mixed>  $ref
     * @return array<string, mixed>
     */
    private function value(array $node, string $kind, string $label, array $ref, int $pos): array
    {
        $pos = (int) ($node['pos'] ?? $pos);
        $isUser = ($node['call'] ?? null) === 'user' && ($node['args'] ?? []) === [];

        if ($kind === RowFilterTypes::PERSON) {
            return $isUser ? ['call' => 'user'] : throw FormulaException::at($pos, __('row_access.errors.person', ['field' => $label]));
        }

        if ($isUser) {
            throw FormulaException::at($pos, __('row_access.errors.user_position'));
        }

        // -5: Vorzeichen vor einer Zahl
        if (isset($node['neg']['num']) && ! isset($node['neg']['neg'])) {
            $node = ['num' => '-'.$node['neg']['num']];
        }

        if (isset($node['str']) && (string) $node['str'] === '') {
            throw FormulaException::at($pos, __('row_access.errors.empty_text', ['field' => $label]));
        }

        $number = isset($node['num']) ? (string) $node['num'] : null;
        $text = isset($node['str']) ? (string) $node['str'] : null;

        return match ($kind) {
            RowFilterTypes::INTEGER => $number !== null && preg_match('/^-?\d+$/', $number) === 1 ? ['num' => $number] : throw FormulaException::at($pos, __('row_access.errors.integer', ['field' => $label])),
            RowFilterTypes::DECIMAL => $number !== null ? ['num' => $number] : throw FormulaException::at($pos, __('row_access.errors.number', ['field' => $label])),
            RowFilterTypes::BOOLEAN => in_array($number, ['0', '1'], true) ? ['num' => $number] : throw FormulaException::at($pos, __('row_access.errors.boolean', ['field' => $label])),
            RowFilterTypes::DATE => $text !== null && self::isDate($text, false) ? ['str' => $text] : throw FormulaException::at($pos, __('row_access.errors.date', ['field' => $label])),
            RowFilterTypes::DATETIME => $text !== null && self::isDate($text, true) ? ['str' => $text] : throw FormulaException::at($pos, __('row_access.errors.datetime', ['field' => $label])),
            RowFilterTypes::SELECT => $this->choice($text, $ref, $label, $pos),
            RowFilterTypes::TEXT => $text !== null ? ['str' => $text] : throw FormulaException::at($pos, __('row_access.errors.text', ['field' => $label])),
            default => throw FormulaException::at($pos, __('row_access.errors.value_expected')),
        };
    }

    /**
     * Wert einer Auswahl: genau einer der gespeicherten Werte, gleich geschrieben (sonst verglichen MySQL und PostgreSQL
     * verschieden).
     *
     * @param  array<string, mixed>  $ref
     * @return array<string, mixed>
     */
    private function choice(?string $text, array $ref, string $label, int $pos): array
    {
        $field = CustomField::query()->find((int) ($ref['field_id'] ?? 0));
        $values = $field instanceof CustomField ? FieldDefinitionNormalizer::choiceValues($field) : [];

        // Auswahl (Nr. 52): Text ohne Gross-/Kleinschreibung – den gespeicherten Wert in seiner Schreibweise nehmen.
        if ($this->selection && $text !== null && ! in_array($text, $values, true)) {
            $text = array_find($values, static fn (string $v): bool => mb_strtolower($v, 'UTF-8') === mb_strtolower($text, 'UTF-8')) ?? $text;
        }

        if ($text === null || ! in_array($text, $values, true)) {
            throw FormulaException::at($pos, __('row_access.errors.choice', ['value' => (string) $text, 'field' => $label, 'values' => implode(', ', $values)]));
        }

        return ['str' => $text];
    }

    private static function isDate(string $text, bool $withTime): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}):(\d{2}))?$/', $text, $m) !== 1 || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return false;
        }

        return ! isset($m[4]) || ($withTime && (int) $m[4] < 24 && (int) $m[5] < 60 && (int) $m[6] < 60);
    }

    /** @param  array<string, mixed>  $node */
    private static function isReference(array $node): bool
    {
        return isset($node['field']) || isset($node['path']);
    }

    /**
     * Feld, Systemspalte oder Pfad über Verknüpfungen.
     *
     * @param  array<string, mixed>  $node
     * @return array{0: array<string, mixed>, 1: string, 2: string} Baum, Art, Name für Meldungen
     */
    private function reference(array $node, CustomTable $table, int $depth): array
    {
        $pos = (int) ($node['pos'] ?? 1);

        if (! self::isReference($node)) {
            throw FormulaException::at($pos, match ($node['call'] ?? null) {
                'user' => __('row_access.errors.user_position'),
                'me' => __('row_access.errors.me_position'),
                default => __('row_access.errors.value_expected'),
            });
        }

        $names = isset($node['path']) ? array_map('strval', (array) $node['path']) : [(string) $node['field']];
        $label = implode('.', $names);
        $hops = [];
        $current = $table;

        if ($depth + count($names) - 1 > self::MAX_DEPTH) {
            throw FormulaException::at($pos, __('row_access.errors.depth', ['max' => self::MAX_DEPTH]));
        }

        foreach (array_slice($names, 0, -1) as $name) {
            $relation = $this->field($current, $name, $pos);

            if (RowFilterTypes::kind($relation) !== RowFilterTypes::RELATION) {
                throw FormulaException::at($pos, __('row_access.errors.not_relation', ['field' => $name, 'path' => $label]));
            }

            $current = $this->target($current, $relation, $label, $pos);
            $hops[] = (int) $relation->id;
        }

        $last = $names[array_key_last($names)];
        $field = $current->fields->first(static fn (CustomField $f): bool => $f->name === $last && $f->is_active);

        if ($field === null && ! $current->isExternal() && RowFilterTypes::isSystem($last)) {
            return [[...($hops === [] ? [] : ['path_ids' => $hops]), 'system' => $last], RowFilterTypes::SYSTEM[$last], $label];
        }

        $field = $this->field($current, $last, $pos);
        $kind = RowFilterTypes::kind($field, $this->selection) ?? throw FormulaException::at($pos, __('row_access.errors.field_type', ['field' => $label]));

        return [[...($hops === [] ? [] : ['path_ids' => $hops]), 'field_id' => (int) $field->id], $kind, $label];
    }

    private function field(CustomTable $table, string $name, int $pos): CustomField
    {
        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active);

        return $field ?? throw FormulaException::at($pos, __('row_access.errors.unknown_field', ['field' => $name, 'table' => $table->name]));
    }

    /** Zieltabelle einer Verknüpfung, nur innerhalb derselben Verbindung. */
    private function target(CustomTable $table, CustomField $relation, string $label, int $pos): CustomTable
    {
        $target = $this->lookup->byName((string) ($relation->optionsArray()['table'] ?? ''));

        if ($target === null) {
            throw FormulaException::at($pos, __('row_access.errors.unknown_field', ['field' => $relation->name, 'table' => $table->name]));
        }

        if (self::connectionOf($target) !== self::connectionOf($table)) {
            throw FormulaException::at($pos, __('row_access.errors.other_connection', ['path' => $label]));
        }

        return $target;
    }

    /** Verbindung einer Tabelle: app_data oder die angebundene Datenbank. */
    public static function connectionOf(CustomTable $table): string
    {
        return $table->isExternal() ? 'ext:'.(int) $table->database_connection_id : 'app_data';
    }

    /**
     * exists(kind, bedingung[, verknüpfung]): Kind-Datensätze, die über eine Verknüpfung auf den Datensatz zeigen; mit
     * $negated notexists() (nur Auswahl, B-226): keine solchen.
     *
     * @param  list<array<string, mixed>>  $args
     * @return array<string, mixed>
     */
    private function exists(array $args, int $pos, CustomTable $table, int $depth, bool $negated = false): array
    {
        if ($depth + 1 > self::MAX_DEPTH) {
            throw FormulaException::at($pos, __('row_access.errors.depth', ['max' => self::MAX_DEPTH]));
        }

        $childName = isset($args[0]['field']) ? (string) $args[0]['field'] : throw FormulaException::at((int) ($args[0]['pos'] ?? $pos), __('row_access.errors.condition_expected'));
        // Nur Designer-Tabellen haben Kind-Tabellen (in app_data); angebundene Tabellen bleiben in ihrer Verbindung.
        $children = $table->isExternal() ? [] : FormulaAnalyzer::children($table->name);
        $child = $children[$childName] ?? throw FormulaException::at($pos, __('row_access.errors.unknown_child', ['table' => $childName, 'parent' => $table->name]));
        $via = isset($args[2]) ? (string) ($args[2]['field'] ?? '') : null;

        if ($via === null && count($child['relations']) > 1) {
            throw FormulaException::at($pos, __('row_access.errors.via_needed', ['table' => $childName, 'parent' => $table->name, 'relations' => implode(', ', $child['relations'])]));
        }

        if ($via !== null && ! in_array($via, $child['relations'], true)) {
            throw FormulaException::at((int) ($args[2]['pos'] ?? $pos), __('row_access.errors.unknown_via', ['field' => $via, 'table' => $childName, 'parent' => $table->name]));
        }

        $childTable = $this->lookup->byName($childName) ?? $child['table'];
        $relation = $this->field($childTable, $via ?? $child['relations'][0], $pos);

        return ['exists' => [
            'table_id' => (int) $childTable->id,
            'via_id' => (int) $relation->id,
            'explicit' => $via !== null,
            'cond' => $this->condition($args[1], $childTable, $depth + 1),
            ...($negated ? ['negated' => true] : []),
        ]];
    }

    /**
     * master(verknüpfung): sichtbar, wenn der verknüpfte Master für die Person sichtbar ist (Z2a-d).
     *
     * @param  array<string, mixed>  $arg
     * @return array<string, mixed>
     */
    private function master(array $arg, CustomTable $table, int $depth): array
    {
        $pos = (int) ($arg['pos'] ?? 1);
        $name = isset($arg['field']) ? (string) $arg['field'] : throw FormulaException::at($pos, __('row_access.errors.condition_expected'));
        $relation = $this->field($table, $name, $pos);

        if (RowFilterTypes::kind($relation) !== RowFilterTypes::RELATION) {
            throw FormulaException::at($pos, __('row_access.errors.not_relation', ['field' => $name, 'path' => 'master('.$name.')']));
        }

        $this->target($table, $relation, 'master('.$name.')', $pos);

        return ['master_id' => (int) $relation->id];
    }

    /**
     * Ketten aus master() über die gespeicherten Einschränkungen *sehen* aller Rollen: kein Kreis (auch kein Selbstverweis),
     * höchstens MAX_DEPTH Glieder. Der Compiler prüft zur Laufzeit noch einmal.
     *
     * @param  array<string, mixed>  $tree
     */
    private function assertNoMasterCycle(CustomTable $table, array $tree): void
    {
        $visit = function (CustomTable $current, array $tree, array $trail) use (&$visit): void {
            foreach (RowFilterTree::masterIds($tree) as $id) {
                $relation = CustomField::query()->find($id);
                $target = $relation === null ? null : $this->lookup->byName((string) ($relation->optionsArray()['table'] ?? ''));

                if ($target === null) {
                    continue;
                }

                $names = [...array_map(static fn (CustomTable $t): string => $t->name, $trail), $target->name];

                if (in_array((int) $target->id, array_map(static fn (CustomTable $t): int => (int) $t->id, $trail), true)) {
                    throw FormulaException::general(__('row_access.errors.cycle', ['tables' => implode(' → ', $names)]));
                }

                if (count($trail) >= self::MAX_DEPTH) {
                    throw FormulaException::general(__('row_access.errors.depth', ['max' => self::MAX_DEPTH]));
                }

                foreach (RowRestriction::query()->where('custom_table_id', $target->id)->whereNotNull('view_filter')->pluck('view_filter') as $next) {
                    $visit($target, (array) $next, [...$trail, $target]);
                }
            }
        };

        $visit($table, $tree, [$table]);
    }
}
