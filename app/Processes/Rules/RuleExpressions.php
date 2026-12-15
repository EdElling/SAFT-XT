<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\DynamicData\Bulk\BulkChange;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Processes\ProcessFormat;
use App\Processes\References\ProcessReferences;
use App\Support\Translations;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Formeln einer Regel (B-142 P2.1, FORMULA_SPEC Abschnitt 18): Bedingung (`trigger.when`), Werte von `set` und
 * Platzhalter `{{…}}` in Meldungen von `reject`. Feste Teile setzt RuleScope ein, today() und now() der Augenblick;
 * danach prüft der FormulaAnalyzer wie bei berechneten Feldern und rechnet der Evaluator in PHP.
 *
 * Felder des Haupt-Datensatzes (`kurs.plaetze`) und Zusammenfassungen über Kind-Datensätze liest der Recalculator ohne
 * die Zeilenrechte der auslösenden Person (Nr. 49, Lesestelle des Recalculator); erlaubt sind dabei nur Tabellen, die
 * die deklarierte Wirkung als Lesen nennt (der Prüfer leitet sie mit readTables() ab).
 */
final class RuleExpressions
{
    /** @var array<string, array{ast: array<string, mixed>, type: string}> */
    private array $compiled = [];

    public function __construct(
        private readonly Parser $parser,
        private readonly FormulaAnalyzer $analyzer,
        private readonly Evaluator $evaluator,
        private readonly Recalculator $recalculator,
        private readonly CustomTableLookup $lookup,
    ) {}

    /**
     * Bedingung prüfen und (ausser im Prüfer) auswerten.
     *
     * @throws FormulaException
     */
    public function condition(string $formula, RuleScope $scope, CarbonImmutable $moment): bool
    {
        ['ast' => $ast] = $this->compile($formula, $scope, $moment);

        if ($scope->checking()) {
            return true;
        }

        return $this->evaluator->evaluateCondition($ast, $this->reader($scope, $ast), fn (array $node): mixed => Recalculator::aggregate($node, $scope->record?->getKey()));
    }

    /**
     * Wert für ein Feld dieses Datensatzes: Zahl, Ja/Nein, Datum und Datum mit Zeit als Formel; Text, Auswahl,
     * Verknüpfung und Benutzer als einfacher Wert ('Text', Zahl, Feld, verknüpfung.feld, old(feld), user()).
     *
     * @throws FormulaException
     */
    public function value(string $expression, CustomField $target, RuleScope $scope, CarbonImmutable $moment): mixed
    {
        $type = FormulaAnalyzer::targetOf($target->valueType());

        if ($type !== null && ! in_array($target->valueType(), [FieldType::Relation, FieldType::User], true)) {
            ['ast' => $ast, 'type' => $result] = $this->compile($expression, $scope, $moment);
            FormulaAnalyzer::assertResult($result, $type);

            return $scope->checking() ? null : BulkChange::formulaValue($target, $this->evaluator->evaluateStrict($ast, $this->reader($scope, $ast), fn (array $node): mixed => Recalculator::aggregate($node, $scope->record?->getKey())));
        }

        $value = $this->plain($expression, $scope);

        return $value === '' ? null : $value;
    }

    /**
     * Wert für einen Parameter eines Prozesses, den die Regel startet (`process.start`, B-142 P3.2): Datum, Zahl und
     * Ja/Nein als Formel im Kontext des auslösenden Datensatzes, Text und Datensatz als einfacher Wert.
     *
     * @param  string  $paramType  ProcessFormat::PARAM_TYPES
     *
     * @throws FormulaException
     */
    public function param(string $expression, string $paramType, RuleScope $scope, CarbonImmutable $moment): mixed
    {
        $type = ProcessFormat::formulaType($paramType);

        if (in_array($type, [ProcessFormat::TEXT, ProcessFormat::KEY], true)) {
            return $this->simple($expression, $scope);
        }

        ['ast' => $ast, 'type' => $result] = $this->compile($expression, $scope, $moment);
        FormulaAnalyzer::assertResult($result, $type);

        return $scope->checking() ? null : $this->evaluator->evaluateStrict($ast, $this->reader($scope, $ast), fn (array $node): mixed => Recalculator::aggregate($node, $scope->record?->getKey()));
    }

    /**
     * Platzhalter {{feld}}, {{verknüpfung.feld}}, {{old(feld)}}, {{user()}} einsetzen; Datum als Text, leer als ''.
     *
     * @param  string|array<string, string>|null  $text  Text oder {Sprache: Text}
     *
     * @throws FormulaException
     */
    public function interpolate(string|array|null $text, RuleScope $scope, CarbonImmutable $moment): string
    {
        $references = self::references();

        // Jede Sprache melden: Umbenennen führt alle Fassungen nach, nicht nur die angezeigte.
        foreach (is_array($text) ? $text : [(string) $text] as $one) {
            $references->text((string) $one, $scope->table);
        }

        $text = is_array($text) ? Translations::pick($text) : (string) $text;

        return $references->quietly(fn (): string => (string) preg_replace_callback('/\{\{\s*(.+?)\s*\}\}/u', function (array $m) use ($scope, $moment): string {
            try {
                $value = $this->plain($m[1], $scope);
            } catch (FormulaException) {
                // Zahl oder Datum aus einer Formel, z. B. {{plaetze - belegt}}.
                ['ast' => $ast] = $this->compile($m[1], $scope, $moment);
                $value = $scope->checking() ? '' : $this->evaluator->evaluate($ast, $this->reader($scope, $ast), fn (array $node): mixed => Recalculator::aggregate($node, $scope->record?->getKey()));
            }

            return is_scalar($value) ? (string) $value : '';
        }, $text));
    }

    /**
     * Tabellen, die eine Formel ausser dem Datensatz selbst liest (Haupt-Datensätze, Kind-Tabellen), für das abgeleitete
     * Lesen der deklarierten Wirkung (Nr. 49).
     *
     * @return list<string>
     *
     * @throws FormulaException
     */
    public function readTables(string $formula, RuleScope $scope, CarbonImmutable $moment): array
    {
        try {
            $ast = $this->compile($formula, $scope, $moment)['ast'];
        } catch (FormulaException $e) {
            // Einfacher Wert über eine Verknüpfung (Text eines Haupt-Datensatzes): dessen Tabelle.
            $node = $scope->bind($this->parser->parse($formula));

            if (isset($node['path']) && count((array) $node['path']) === 2) {
                return [$this->master($scope->table, (string) $node['path'][0], (string) $node['path'][1])->name];
            }

            if (isset($node['str']) || isset($node['num']) || isset($node['field'])) {
                return [];
            }

            throw $e;
        }

        $tables = array_map(static fn (array $master): string => (string) $master['table'], FormulaAnalyzer::masters($ast));

        Printer::map($ast, static function (array $node) use (&$tables): array {
            if (isset($node['agg'], $node['table'])) {
                $tables[] = (string) $node['table'];
            }

            return $node;
        });

        return array_values(array_unique($tables));
    }

    /**
     * Einfacher Wert ohne Rechnen (B-142 P2.2): Schlüssel eines Haupt-Datensatzes (`record: "auftrag"`), Empfängerin aus
     * einem Benutzer-Feld (`to.user`). Leer als null.
     *
     * @throws FormulaException
     */
    public function simple(string $expression, RuleScope $scope): mixed
    {
        $value = $this->plain($expression, $scope);

        return $value === '' ? null : $value;
    }

    /**
     * Einfacher Wert ohne Rechnen: 'Text', Zahl, Feld, `id` (Schlüssel dieses Datensatzes, P2.2), verknüpfung.feld und
     * die festen Teile aus RuleScope.
     *
     * @throws FormulaException
     */
    private function plain(string $expression, RuleScope $scope): mixed
    {
        self::references()->formula($expression, $scope->table);
        $node = $scope->bind($this->parser->parse($expression));
        $pos = (int) ($node['pos'] ?? 1);

        if (isset($node['str']) || isset($node['num'])) {
            return $node['str'] ?? $node['num'];
        }

        // Schlüssel des Datensatzes, z. B. für die Verknüpfung eines Folgedatensatzes (`auftrag ← id`).
        if (($node['field'] ?? null) === 'id' && ! isset($node['path']) && $scope->field('id') === null) {
            return $scope->checking() ? 1 : $scope->record?->getKey();
        }

        if (isset($node['field']) && ! isset($node['path'])) {
            $field = $scope->field((string) $node['field']) ?? throw FormulaException::at($pos, __('tables.formula.errors.unknown_field', ['field' => (string) $node['field']]));

            return $scope->checking() ? 'x' : self::scalar($scope->record?->getAttribute($field->name), $field);
        }

        if (isset($node['path']) && count((array) $node['path']) === 2) {
            [$relation, $name] = array_map('strval', (array) $node['path']);
            $table = $this->master($scope->table, $relation, $name, $pos);

            if ($scope->checking()) {
                return 'x';
            }

            $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active);
            $value = $this->recalculator->reader($scope->record, ['rule' => ['ast' => ['master' => $relation, 'master_field' => $name, 'master_table' => $table->name]]])($relation.'.'.$name);

            return $field === null ? $value : self::scalar($value, $field);
        }

        throw FormulaException::at($pos, __('rules.errors.simple_value'));
    }

    /**
     * Tabelle hinter einer Verknüpfung der Grundtabelle, die das Feld hat.
     *
     * @throws FormulaException
     */
    private function master(CustomTable $table, string $relation, string $field, int $pos = 1): CustomTable
    {
        $link = $table->fields->first(static fn (CustomField $f): bool => $f->name === $relation && $f->is_active && $f->valueType() === FieldType::Relation);
        $target = $link === null ? null : $this->lookup->byName((string) ($link->optionsArray()['table'] ?? ''));

        if ($target === null || ! $target->loadMissing('fields')->fields->contains(static fn (CustomField $f): bool => $f->name === $field && $f->is_active)) {
            throw FormulaException::at($pos, __('rules.errors.unknown_path', ['path' => $relation.'.'.$field]));
        }

        return $target;
    }

    /**
     * @return array{ast: array<string, mixed>, type: string}
     *
     * @throws FormulaException
     */
    private function compile(string $formula, RuleScope $scope, CarbonImmutable $moment): array
    {
        self::references()->formula($formula, $scope->table);
        $bound = Printer::print($scope->bind($this->parser->parse($formula)));
        $key = $scope->table->name.'|'.$moment->format('Y-m-d H:i:s').'|'.$bound;

        if (isset($this->compiled[$key])) {
            return $this->compiled[$key];
        }

        $compiled = $this->analyzer->compile($bound, $scope->table->fields->keyBy('name')->all(), '', $scope->table->name, allowToday: true);
        $today = $moment->toDateString();
        $now = $moment->format('Y-m-d H:i:s');

        return $this->compiled[$key] = ['ast' => Printer::map($compiled['ast'], static fn (array $node): array => match ($node['call'] ?? null) {
            'today' => ['str' => $today, 'type' => FormulaAnalyzer::DATE],
            'now' => ['str' => $now, 'type' => FormulaAnalyzer::DATETIME],
            default => $node,
        }), 'type' => (string) $compiled['type']];
    }

    /** Sammler der Verweise (B-142 P5.2, Nr. 98); meldet nur während einer Prüfung mit collect(). */
    private static function references(): ProcessReferences
    {
        return app(ProcessReferences::class);
    }

    /**
     * @param  array<string, mixed>  $ast
     * @return \Closure(string): mixed
     */
    private function reader(RuleScope $scope, array $ast): \Closure
    {
        return $scope->record === null
            ? static fn (string $name): mixed => null
            : $this->recalculator->reader($scope->record, ['rule' => ['ast' => $ast]]);
    }

    private static function scalar(mixed $value, CustomField $field): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format($field->valueType() === FieldType::DateTime ? 'Y-m-d H:i:s' : 'Y-m-d');
        }

        return is_bool($value) ? ($value ? 1 : 0) : $value;
    }
}
