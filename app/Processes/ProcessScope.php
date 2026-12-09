<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use DateTimeInterface;

/**
 * Parameter und Variablen einer Instanz (PROCESSES.md §6.3, FORMULA_SPEC Abschnitt 17): `param(name)` und
 * `@name.feld` sind **feste Teile**. Vor jeder Prüfung und Auswertung setzt bind() sie als feste Werte in den Formelbaum
 * ein; danach prüfen und rechnen die vorhandenen Wege (SelectionAnalyzer, FormulaAnalyzer, Evaluator) wie gewohnt.
 *
 * Variablen: `select … as: name` (Menge, `@name.count`) und `command … as: name` (Datensatz, `@name` = Schlüssel,
 * `@name.feld` = Wert). Im Prüfer (placeholders) stehen Platzhalter des richtigen Typs statt der Werte.
 */
final class ProcessScope
{
    /** Platzhalter je Typ für die Prüfung. */
    private const array PLACEHOLDERS = [
        FormulaAnalyzer::NUMBER => '1',
        FormulaAnalyzer::DATE => '2000-01-01',
        FormulaAnalyzer::DATETIME => '2000-01-01 00:00:00',
        ProcessFormat::TEXT => 'x',
        ProcessFormat::KEY => '1',
    ];

    /** Markierung eines eingesetzten Parameters „Datensatz“ mit seiner Tabelle (B-229): nur so darf `id` verglichen werden. */
    public const string RECORD_MARK = 'record_param';

    /** @var array<string, array{type: string, value: mixed, table: ?string}> */
    private array $params = [];

    /** @var array<string, array{kind: string, table: CustomTable, id?: int|string|null, count?: int|null, record?: DynamicRecord|null}> */
    private array $variables = [];

    /** @param  bool  $placeholders  für den Prüfer: Werte sind Platzhalter ihres Typs */
    public function __construct(public readonly bool $placeholders = false) {}

    /**
     * @param  string  $type  Art des Parameters (ProcessFormat::PARAM_TYPES)
     * @param  string|null  $table  Tabelle eines Parameters „Datensatz“ (`table` der Definition)
     */
    public function withParam(string $name, string $type, mixed $value, ?string $table = null): self
    {
        $this->params[$name] = ['type' => $type, 'value' => $value, 'table' => $type === ProcessFormat::RECORD_PARAM ? $table : null];

        return $this;
    }

    public function withHits(string $name, CustomTable $table, ?int $count): self
    {
        $this->variables[$name] = ['kind' => 'hits', 'table' => $table, 'count' => $count];

        return $this;
    }

    public function withRecord(string $name, CustomTable $table, int|string|null $id, ?DynamicRecord $record = null): self
    {
        $this->variables[$name] = ['kind' => 'record', 'table' => $table, 'id' => $id, 'record' => $record];

        return $this;
    }

    /** Kopie für die Schritte eines Treffers: Variablen darin gelten nur für ihn. */
    public function fork(): self
    {
        return clone $this;
    }

    public function hasParam(string $name): bool
    {
        return isset($this->params[$name]);
    }

    public function hasVariable(string $name): bool
    {
        return isset($this->variables[$name]);
    }

    /** Tabelle einer Variablen (Datensatz oder Menge), sonst null. */
    public function tableOf(string $name): ?CustomTable
    {
        return $this->variables[$name]['table'] ?? null;
    }

    /**
     * Feste Teile einsetzen: param(name) und @name[.feld] werden zu Zahl, Datum oder Text. Ein Parameter „Datensatz“
     * trägt seine Tabelle als Markierung (RECORD_MARK): `id = param(x)` in einer Auswahl (B-229, Nachtrag zu Nr. 63).
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     *
     * @throws FormulaException bei unbekanntem Parameter, unbekannter Variable oder unbekanntem Feld
     */
    public function bind(array $node): array
    {
        return Printer::map($node, function (array $node): array {
            $pos = (int) ($node['pos'] ?? 1);

            if (($node['call'] ?? null) === 'param') {
                $literal = $this->literal(...[...$this->param($node, $pos), $pos]);
                $table = $this->params[self::paramName($node)]['table'] ?? null;

                return $table === null ? $literal : [...$literal, self::RECORD_MARK => $table];
            }

            if (isset($node['var'])) {
                return $this->literal(...[...$this->variable((string) $node['var'], $node['var_field'] ?? null, $pos), $pos]);
            }

            return $node;
        });
    }

    /**
     * Wert eines festen Teils ohne Formel (Text- und Verknüpfungsfelder, Platzhalter in Texten): param(x), @name,
     *
     * @name.feld.
     *
     * @param  array<string, mixed>  $node
     *
     * @throws FormulaException
     */
    public function value(array $node): mixed
    {
        $pos = (int) ($node['pos'] ?? 1);

        if (($node['call'] ?? null) === 'param') {
            return $this->param($node, $pos)[1];
        }

        return $this->variable((string) $node['var'], $node['var_field'] ?? null, $pos)[1];
    }

    /**
     * Typ eines festen Teils (ProcessFormat::TEXT, FormulaAnalyzer::NUMBER, DATE, DATETIME bzw. ProcessFormat::KEY).
     *
     * @param  array<string, mixed>  $node
     *
     * @throws FormulaException
     */
    public function typeOf(array $node): string
    {
        $pos = (int) ($node['pos'] ?? 1);

        return ($node['call'] ?? null) === 'param'
            ? $this->param($node, $pos)[0]
            : $this->variable((string) $node['var'], $node['var_field'] ?? null, $pos)[0];
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array{0: string, 1: mixed}
     */
    private function param(array $node, int $pos): array
    {
        $name = self::paramName($node);

        if ($name === '' || ! isset($this->params[$name])) {
            throw FormulaException::at($pos, __('processes.errors.unknown_param', ['name' => $name === '' ? '?' : $name]));
        }

        $type = ProcessFormat::formulaType($this->params[$name]['type']);

        return [$type, $this->placeholders ? self::PLACEHOLDERS[$type] : $this->params[$name]['value']];
    }

    /** @param  array<string, mixed>  $node */
    private static function paramName(array $node): string
    {
        $args = (array) ($node['args'] ?? []);

        return count($args) === 1 ? (string) ($args[0]['field'] ?? $args[0]['str'] ?? '') : '';
    }

    /** @return array{0: string, 1: mixed} */
    private function variable(string $name, ?string $field, int $pos): array
    {
        $variable = $this->variables[$name] ?? throw FormulaException::at($pos, __('processes.errors.unknown_variable', ['name' => '@'.$name]));

        if ($variable['kind'] === 'hits') {
            if ($field !== 'count') {
                throw FormulaException::at($pos, __('processes.errors.hits_field', ['name' => '@'.$name]));
            }

            return [FormulaAnalyzer::NUMBER, $this->placeholders ? 1 : $variable['count']];
        }

        if ($field === null || $field === 'id') {
            return [ProcessFormat::KEY, $this->placeholders ? 1 : $variable['id']];
        }

        $definition = $variable['table']->fields->firstWhere('name', $field);

        if ($definition === null || ! $definition->is_active) {
            throw FormulaException::at($pos, __('processes.errors.unknown_variable_field', ['name' => '@'.$name, 'field' => $field, 'table' => $variable['table']->label]));
        }

        $type = FormulaAnalyzer::targetOf($definition->valueType()) ?? ProcessFormat::TEXT;

        if ($this->placeholders) {
            return [$type, self::PLACEHOLDERS[$type]];
        }

        $record = $variable['record'] ?? null;

        if ($record === null && $variable['id'] !== null) {
            // Datensatz einer Variablen: angelegt oder geändert von diesem Prozess, darum ohne Zeilenrechte gelesen.
            $record = DynamicRecord::forTable($variable['table'])->newQuery()->withoutRowAccess()->find($variable['id']);
            $this->variables[$name]['record'] = $record;
        }

        $value = $record?->getAttribute($field);

        if ($value instanceof DateTimeInterface) {
            $value = $value->format($definition->valueType() === FieldType::Date ? 'Y-m-d' : 'Y-m-d H:i:s');
        }

        return [$type, $value];
    }

    /** @return array<string, mixed> */
    private function literal(string $type, mixed $value, int $pos): array
    {
        if ($value === null || $value === '') {
            return ['str' => '', 'pos' => $pos];
        }

        return match ($type) {
            FormulaAnalyzer::NUMBER, ProcessFormat::KEY => is_numeric($value) ? ['num' => (string) $value, 'pos' => $pos] : ['str' => (string) $value, 'pos' => $pos],
            FormulaAnalyzer::DATE, FormulaAnalyzer::DATETIME => ['str' => (string) $value, 'type' => $type, 'pos' => $pos],
            default => ['str' => (string) $value, 'pos' => $pos],
        };
    }
}
