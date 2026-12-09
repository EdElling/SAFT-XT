<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Bulk\BulkChange;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\Selection;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use Carbon\CarbonImmutable;
use Closure;
use DateTimeInterface;

/**
 * Formeln eines Prozesses im Kontext `process` (FORMULA_SPEC Abschnitt 17): Bedingungen von `if`, Werte von Befehlen,
 * Vorgaben der Parameter und die Auswahl von `select`. Feste Teile (param(), @name.feld) setzt ProcessScope::bind() ein,
 * today() und now() der Zeitpunkt der Instanz; danach prüfen FormulaAnalyzer bzw. SelectionAnalyzer und rechnet der
 * Evaluator wie gewohnt. Felder sind die des Treffers (im foreach), sonst gibt es keine.
 *
 * Felder eines Parameters „Datensatz“ (param(x).feld, auch über Verknüpfungen, B-234) sind feste Teile wie param(x);
 * nur in Vorgaben von Parametern gibt es sie nicht.
 *
 * Felder des Haupt-Datensatzes (verknüpfung.feld) sind in Prozessen noch nicht erlaubt: Sie läsen im Namen der Person,
 * eine Definition mit deklarierter Wirkung aber ohne sie (Nr. 49).
 */
final class ProcessExpressions
{
    /** @var array<string, array{ast: array<string, mixed>, type: string}> geprüfte Bäume je Tabelle, Text und Zeitpunkt */
    private array $compiled = [];

    public function __construct(
        private readonly Parser $parser,
        private readonly FormulaAnalyzer $analyzer,
        private readonly Evaluator $evaluator,
        private readonly SelectionAnalyzer $selections,
    ) {}

    /**
     * Auswahl eines Laufs: ohne Person (deklarierte Wirkung), feste Teile eingesetzt.
     *
     * @throws FormulaException
     */
    public function selection(CustomTable $table, string $where, ProcessScope $scope, CarbonImmutable $moment, bool $asPerson = false): Selection
    {
        $selection = $this->selections->analyze($table, $where, $asPerson, $moment, $scope->bind(...));

        foreach ($selection->post as $ast) {
            self::assertNoMasters($ast);
        }

        return $selection;
    }

    /**
     * Vergleicht die Bedingung den Datensatz selbst (`id = param(x)`, B-229)? Das geht nur in einer Auswahl, die SAFT mit
     * eingesetzten Parametern prüft, nicht in der Bedingung von record.update_where, die als Text an den Befehl geht.
     */
    public function comparesRecordKey(CustomTable $table, string $formula): bool
    {
        if ($table->fields->contains(static fn (CustomField $f): bool => $f->name === 'id' && $f->is_active)) {
            return false;
        }

        $found = false;

        Printer::map($this->parser->parse($formula), static function (array $node) use (&$found): array {
            $found = $found || (($node['field'] ?? null) === 'id' && ! isset($node['path']));

            return $node;
        });

        return $found;
    }

    /**
     * Formel mit eingesetzten festen Teilen (param(), @name.feld) als Text, z. B. für die Bedingung von
     * record.update_where, die der Befehl selbst als Auswahl prüft.
     *
     * @throws FormulaException
     */
    public function bound(string $formula, ProcessScope $scope): string
    {
        return Printer::print($scope->bind($this->parser->parse($formula)));
    }

    /**
     * Bedingung prüfen und mit dem Treffer auswerten.
     *
     * @throws FormulaException
     */
    public function condition(string $formula, ?CustomTable $hitTable, ProcessScope $scope, CarbonImmutable $moment, ?DynamicRecord $hit = null): bool
    {
        ['ast' => $ast] = $this->compile($formula, $hitTable, $scope, $moment);

        if ($scope->placeholders) {
            return true;
        }

        return $this->evaluator->evaluateCondition($ast, self::fields($hit), static fn (array $node): mixed => Recalculator::aggregate($node, $hit?->getKey()));
    }

    /**
     * Wert für ein Feld: Zahl, Ja/Nein, Datum und Datum mit Zeit als Formel; Text, Auswahl, Verknüpfung und Benutzer als
     * einfacher Wert ('Text', Feld des Treffers, id, param(x), param(x).feld, @name, @name.feld).
     *
     * @throws FormulaException
     */
    public function value(string $expression, CustomField $target, ?CustomTable $hitTable, ProcessScope $scope, CarbonImmutable $moment, ?DynamicRecord $hit = null): mixed
    {
        $type = FormulaAnalyzer::targetOf($target->valueType());

        if ($type !== null && $target->valueType() !== FieldType::Relation && $target->valueType() !== FieldType::User) {
            ['ast' => $ast, 'type' => $result] = $this->compile($expression, $hitTable, $scope, $moment);
            FormulaAnalyzer::assertResult($result, $type);

            return $scope->placeholders ? null : BulkChange::formulaValue($target, $this->evaluator->evaluateStrict($ast, self::fields($hit), static fn (array $node): mixed => Recalculator::aggregate($node, $hit?->getKey())));
        }

        return $this->simple($expression, $hitTable, $scope, $hit);
    }

    /**
     * Wert eines Parameters aus seiner Vorgabe (Formel ohne Felder, z. B. today() oder add_days(today(), -30)).
     *
     * @throws FormulaException
     */
    public function constant(string $formula, string $paramType, ProcessScope $scope, CarbonImmutable $moment): mixed
    {
        $type = ProcessFormat::formulaType($paramType);

        // Der Startdialog liest keine Datensätze: in Vorgaben kein Feld eines Parameters (B-234).
        Printer::map($this->parser->parse($formula), static fn (array $node): array => isset($node['param_path'])
            ? throw FormulaException::at((int) ($node['pos'] ?? 1), __('processes.errors.param_path_default', ['path' => Printer::print($node)]))
            : $node);

        if ($type === ProcessFormat::TEXT) {
            return $this->simple($formula, null, $scope);
        }

        ['ast' => $ast, 'type' => $result] = $this->compile($formula, null, $scope, $moment);
        FormulaAnalyzer::assertResult($result, $type);

        return $scope->placeholders ? null : $this->evaluator->evaluateStrict($ast, self::fields(null));
    }

    /**
     * Einfacher Wert ohne Rechnen: 'Text', Zahl, Feld des Treffers, id, param(x), param(x).feld, @name, @name.feld.
     *
     * @throws FormulaException
     */
    public function simple(string $expression, ?CustomTable $hitTable, ProcessScope $scope, ?DynamicRecord $hit = null): mixed
    {
        $node = $this->parser->parse($expression);
        $pos = (int) ($node['pos'] ?? 1);

        if (isset($node['str']) || isset($node['num'])) {
            return $node['str'] ?? $node['num'];
        }

        if (isset($node['var']) || ($node['call'] ?? null) === 'param') {
            $scope->typeOf($node);

            return $scope->placeholders ? null : $scope->value($node);
        }

        if (isset($node['field'])) {
            $name = (string) $node['field'];

            if ($hitTable === null) {
                throw FormulaException::at($pos, __('processes.errors.no_hit', ['field' => $name]));
            }

            if ($name !== 'id' && $hitTable->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active) === null) {
                throw FormulaException::at($pos, __('tables.formula.errors.unknown_field', ['field' => $name]));
            }

            if ($hit === null) {
                return null;
            }

            $value = $name === 'id' ? $hit->getKey() : $hit->getAttribute($name);

            return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
        }

        throw FormulaException::at($pos, __('processes.errors.simple_value'));
    }

    /**
     * Platzhalter {{feld}}, {{@name.feld}}, {{param(x)}} und {{param(x).feld}} in einem Text einsetzen (Mitteilungen).
     *
     * @throws FormulaException
     */
    public function interpolate(string $text, ?CustomTable $hitTable, ProcessScope $scope, ?DynamicRecord $hit = null): string
    {
        return (string) preg_replace_callback('/\{\{\s*(.+?)\s*\}\}/u', function (array $m) use ($hitTable, $scope, $hit): string {
            $value = $this->simple($m[1], $hitTable, $scope, $hit);

            return is_scalar($value) ? (string) $value : '';
        }, $text);
    }

    /**
     * @return array{ast: array<string, mixed>, type: string}
     *
     * @throws FormulaException
     */
    private function compile(string $formula, ?CustomTable $hitTable, ProcessScope $scope, CarbonImmutable $moment): array
    {
        $bound = Printer::print($scope->bind($this->parser->parse($formula)));
        $key = ($hitTable === null ? '' : $hitTable->name).'|'.$moment->format('Y-m-d H:i:s').'|'.$bound;

        if (isset($this->compiled[$key])) {
            return $this->compiled[$key];
        }

        $fields = $hitTable === null ? [] : $hitTable->fields->keyBy('name')->all();
        $compiled = $this->analyzer->compile($bound, $fields, '', $hitTable?->name, allowToday: true);
        self::assertNoMasters($compiled['ast']);
        $today = $moment->toDateString();
        $now = $moment->format('Y-m-d H:i:s');

        return $this->compiled[$key] = ['ast' => Printer::map($compiled['ast'], static fn (array $node): array => match ($node['call'] ?? null) {
            'today' => ['str' => $today, 'type' => FormulaAnalyzer::DATE],
            'now' => ['str' => $now, 'type' => FormulaAnalyzer::DATETIME],
            default => $node,
        }), 'type' => (string) $compiled['type']];
    }

    /**
     * @param  array<string, mixed>  $ast
     *
     * @throws FormulaException
     */
    private static function assertNoMasters(array $ast): void
    {
        $masters = FormulaAnalyzer::masters($ast);

        if ($masters !== []) {
            throw FormulaException::general(__('processes.errors.master_fields', ['path' => $masters[0]['relation'].'.'.$masters[0]['field']]));
        }
    }

    /** @return Closure(string): mixed */
    private static function fields(?DynamicRecord $hit): Closure
    {
        return static fn (string $name): mixed => $hit?->getAttribute($name);
    }
}
