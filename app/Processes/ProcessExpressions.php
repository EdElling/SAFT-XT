<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Bulk\BulkChange;
use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\Selection;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Processes\References\ProcessReferences;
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
 * Felder des Haupt-Datensatzes des Treffers (verknüpfung.feld, B-142 P2.2, Nr. 79): Der Prüfer leitet ihre Tabellen als
 * Lesen ab. Ein Lauf für alle liest sie mit der deklarierten Wirkung ohne Zeilenrechte über den Recalculator (wie Regeln
 * und berechnete Felder). Handelt eine Person ($scope->asPerson, B-259, Nr. 119), muss sie die Tabelle sehen dürfen, und
 * ein Haupt-Datensatz, den ihre Zeilenrechte ausblenden, lässt den Treffer scheitern, wie bei param(x).feld. Als leer
 * gälte er sonst als Wert: Das Zielfeld würde geleert, `if` nähme den falschen Zweig. In Auswahlen gilt er als leer, im
 * Vor- wie im Nachfilter (Nr. 52).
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
        private readonly Recalculator $recalculator,
        private readonly CustomTableLookup $lookup,
    ) {}

    /**
     * Auswahl eines Laufs, feste Teile eingesetzt: mit den Rechten der handelnden Person ($scope->asPerson) oder ohne
     * Person (deklarierte Wirkung). Beim Prüfen muss nicht die Person angemeldet sein, die handelt: Dann gelten die Rechte
     * von $scope->sees().
     *
     * @throws FormulaException
     */
    public function selection(CustomTable $table, string $where, ProcessScope $scope, CarbonImmutable $moment): Selection
    {
        self::references()->formula($where, $table, $scope);
        $selection = $this->selections->analyze($table, $where, $scope->asPerson && ! $scope->placeholders, $moment, $scope->bind(...));

        if ($scope->asPerson && $scope->placeholders) {
            SelectionAnalyzer::assertForPerson($selection);

            foreach ($this->selections->readTables($selection) as $other) {
                if (! $scope->sees($other)) {
                    throw FormulaException::general(__('data.selection.errors.hidden_table', ['table' => $other->label]));
                }
            }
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

        return $this->evaluator->evaluateCondition($ast, $this->fields($hit, $ast, $scope), static fn (array $node): mixed => Recalculator::aggregate($node, $hit?->getKey()));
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

            return $scope->placeholders ? null : BulkChange::formulaValue($target, $this->evaluator->evaluateStrict($ast, $this->fields($hit, $ast, $scope), static fn (array $node): mixed => Recalculator::aggregate($node, $hit?->getKey())));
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

        return $scope->placeholders ? null : $this->evaluator->evaluateStrict($ast, $this->fields(null, $ast, $scope));
    }

    /**
     * Wert eines Parameters eines Unterprozesses (`call` mit `params`, B-142 P3.4a): Datum und Zahl als Formel über dem
     * Treffer bzw. Datensatz des Prozesses und den festen Teilen; Text und „Datensatz“ als einfacher Wert. Ja/Nein ist
     * eine Bedingung. Datum als `Y-m-d`.
     *
     * @throws FormulaException
     */
    public function param(string $formula, string $paramType, ?CustomTable $hitTable, ProcessScope $scope, CarbonImmutable $moment, ?DynamicRecord $hit = null): mixed
    {
        if ($paramType === 'boolean') {
            return $this->condition($formula, $hitTable, $scope, $moment, $hit);
        }

        $type = ProcessFormat::formulaType($paramType);

        if ($type === ProcessFormat::TEXT || $type === ProcessFormat::KEY) {
            return $this->simple($formula, $hitTable, $scope, $hit);
        }

        ['ast' => $ast, 'type' => $result] = $this->compile($formula, $hitTable, $scope, $moment);
        FormulaAnalyzer::assertResult($result, $type);

        if ($scope->placeholders) {
            return null;
        }

        return $this->evaluator->evaluateStrict($ast, $this->fields($hit, $ast, $scope), static fn (array $node): mixed => Recalculator::aggregate($node, $hit?->getKey()));
    }

    /**
     * Zeitpunkt eines Wartepunkts (`wait until`, B-142 P3.1): Formel mit Ergebnis Datum oder Datum mit Zeit, ohne
     * Felder eines Treffers. Ein Datum gilt ab 00:00 in der Zeitzone der Anwendung. Leer (z. B. ein leeres Feld eines
     * Parameter-Datensatzes) ergibt null: Es wird nicht gewartet.
     *
     * @throws FormulaException
     */
    public function moment(string $formula, ProcessScope $scope, CarbonImmutable $moment, ?CustomTable $hitTable = null, ?DynamicRecord $hit = null): ?CarbonImmutable
    {
        ['ast' => $ast, 'type' => $type] = $this->compile($formula, $hitTable, $scope, $moment);

        if (! in_array($type, [FormulaAnalyzer::DATE, FormulaAnalyzer::DATETIME], true)) {
            throw FormulaException::at((int) ($ast['pos'] ?? 1), __('processes.errors.wait_until_type'));
        }

        if ($scope->placeholders) {
            return null;
        }

        // Der Auswerter liefert Datum und Datum mit Zeit als Text.
        $value = $this->evaluator->evaluateStrict($ast, $this->fields($hit, $ast, $scope), static fn (array $node): mixed => Recalculator::aggregate($node, $hit?->getKey()));

        return $value !== null && $value !== '' ? CarbonImmutable::parse($value, (string) config('app.timezone')) : null;
    }

    /**
     * Liest die Formel nur Felder des Datensatzes selbst (auch berechnete) und feste Teile? `wait when` (B-142 P3.2,
     * Nr. 87) wird nur geweckt, wenn sich dieser Datensatz ändert: Pfade über Verknüpfungen und Aggregate über
     * Kind-Datensätze gehören in ein berechnetes Feld.
     */
    public function ownFieldsOnly(string $formula): bool
    {
        $own = true;

        try {
            Printer::map($this->parser->parse($formula), static function (array $node) use (&$own): array {
                if (isset($node['path']) || isset($node['agg']) || in_array($node['call'] ?? null, ['count', 'exists'], true)) {
                    $own = false;
                }

                return $node;
            });
        } catch (FormulaException) {
            return true;
        }

        return $own;
    }

    /**
     * Ist die Formel ein fester Wert, ohne Felder, Parameter, Variablen und das heutige Datum? Dann prüfen Prüfer und
     * Freigabe ihren Wert schon vor dem Lauf (B-142 P4.3, Parameter von `work.start`).
     */
    public function isConstant(string $formula): bool
    {
        $constant = true;

        try {
            Printer::map($this->parser->parse($formula), static function (array $node) use (&$constant): array {
                if (isset($node['field']) || isset($node['var']) || isset($node['path']) || isset($node['agg'])
                    || in_array($node['call'] ?? null, ['param', 'today', 'now', 'count', 'exists'], true)) {
                    $constant = false;
                }

                return $node;
            });
        } catch (FormulaException) {
            return false;
        }

        return $constant;
    }

    /**
     * Tabelle (Name) und Schlüssel des Datensatzes eines Wartepunkts mit `record` (`@name` oder `param(x)`).
     *
     * @return array{0: ?string, 1: int|string|null}
     *
     * @throws FormulaException
     */
    public function recordOf(string $expression, ProcessScope $scope): array
    {
        self::references()->formula($expression, null, $scope);
        $node = $this->parser->parse($expression);
        $table = $scope->recordTableOf($node);

        if ($table === null) {
            throw FormulaException::at((int) ($node['pos'] ?? 1), __('processes.errors.wait_record'));
        }

        $key = $scope->placeholders ? null : $scope->value($node);

        return [$table, is_int($key) || is_string($key) ? $key : null];
    }

    /**
     * Einfacher Wert ohne Rechnen: 'Text', Zahl, Feld des Treffers, id, param(x), param(x).feld, @name, @name.feld.
     *
     * @throws FormulaException
     */
    public function simple(string $expression, ?CustomTable $hitTable, ProcessScope $scope, ?DynamicRecord $hit = null): mixed
    {
        self::references()->formula($expression, $hitTable, $scope);
        $node = $this->parser->parse($expression);
        $pos = (int) ($node['pos'] ?? 1);

        if (isset($node['str']) || isset($node['num'])) {
            return $node['str'] ?? $node['num'];
        }

        if (isset($node['var']) || ($node['call'] ?? null) === 'param') {
            $scope->typeOf($node);

            return $scope->placeholders ? null : $scope->value($node);
        }

        // Feld des Haupt-Datensatzes (B-142 P2.2): Text, Auswahl, Verknüpfung oder Benutzer.
        if (isset($node['path']) && count((array) $node['path']) === 2 && $hitTable !== null) {
            [$relation, $field] = array_map('strval', (array) $node['path']);
            $master = $this->master($hitTable, $relation, $field, $scope, $pos);

            if ($hit === null) {
                return null;
            }

            $value = $this->fields($hit, ['master' => $relation, 'master_field' => $field, 'master_table' => $master->name], $scope)($relation.'.'.$field);

            return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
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
     * Datensätze, deren Felder ein Text über {{@name.feld}} oder {{param(x).feld}} nennt (B-291), in allen Sprachen.
     *
     * @param  mixed  $text  Text oder {Sprache: Text}
     * @return list<array{table: string, id: int|string}>
     */
    public function recordsIn(mixed $text, ProcessScope $scope): array
    {
        $records = [];

        foreach (is_array($text) ? $text : [$text] as $one) {
            preg_match_all('/\{\{\s*(.+?)\s*\}\}/u', is_string($one) ? $one : '', $matches);

            foreach ($matches[1] as $expression) {
                $record = $scope->recordBehind($this->parser->parse($expression));

                if ($record !== null) {
                    $records[$record['table'].'#'.$record['id']] = $record;
                }
            }
        }

        return array_values($records);
    }

    /**
     * Platzhalter {{feld}}, {{@name.feld}}, {{param(x)}} und {{param(x).feld}} in einem Text einsetzen (Mitteilungen).
     *
     * @throws FormulaException
     */
    public function interpolate(string $text, ?CustomTable $hitTable, ProcessScope $scope, ?DynamicRecord $hit = null): string
    {
        $references = self::references();
        $references->text($text, $hitTable, $scope);

        return $references->quietly(fn (): string => (string) preg_replace_callback('/\{\{\s*(.+?)\s*\}\}/u', function (array $m) use ($hitTable, $scope, $hit): string {
            $value = $this->simple($m[1], $hitTable, $scope, $hit);

            // Ein Parameter „Person“ (B-272 W1) erscheint im Text mit Namen, nicht als ID.
            if (preg_match('/^param\(\s*([a-z][a-z0-9_]*)\s*\)$/', trim($m[1]), $param) === 1 && $scope->paramType($param[1]) === ProcessFormat::PERSON_PARAM) {
                return is_numeric($value) ? (string) (User::query()->find((int) $value)->name ?? '–') : '';
            }

            return is_scalar($value) ? (string) $value : '';
        }, $text));
    }

    /**
     * @return array{ast: array<string, mixed>, type: string}
     *
     * @throws FormulaException
     */
    private function compile(string $formula, ?CustomTable $hitTable, ProcessScope $scope, CarbonImmutable $moment): array
    {
        self::references()->formula($formula, $hitTable, $scope);
        $bound = Printer::print($scope->bind($this->parser->parse($formula)));
        $key = ($hitTable === null ? '' : $hitTable->name).'|'.$moment->format('Y-m-d H:i:s').'|'.$bound;

        // Gemerkt wird nur die Übersetzung: Lesen und Rechte hängen am Lauf und an der Person, nicht an der Formel.
        $compiled = $this->compiled[$key] ??= $this->translate($bound, $hitTable, $moment);
        $this->masters($compiled['ast'], $scope);

        return $compiled;
    }

    /**
     * @return array{ast: array<string, mixed>, type: string}
     *
     * @throws FormulaException
     */
    private function translate(string $bound, ?CustomTable $hitTable, CarbonImmutable $moment): array
    {
        $fields = $hitTable === null ? [] : $hitTable->fields->keyBy('name')->all();
        $compiled = $this->analyzer->compile($bound, $fields, '', $hitTable?->name, allowToday: true);
        $today = $moment->toDateString();
        $now = $moment->format('Y-m-d H:i:s');

        return ['ast' => Printer::map($compiled['ast'], static fn (array $node): array => match ($node['call'] ?? null) {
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
     *
     * @throws FormulaException
     */
    private function masters(array $ast, ProcessScope $scope): void
    {
        foreach (FormulaAnalyzer::masters($ast) as $master) {
            $scope->noteRead((string) $master['table']);

            if (($table = $this->lookup->byName((string) $master['table'])) !== null) {
                $scope->assertSees($table, $master['relation'], $master['relation'].'.'.$master['field']);
            }
        }
    }

    /**
     * Tabelle hinter einer Verknüpfung des Treffers, die das Feld hat.
     *
     * @throws FormulaException
     */
    private function master(CustomTable $table, string $relation, string $field, ProcessScope $scope, int $pos): CustomTable
    {
        $link = $table->fields->first(static fn (CustomField $f): bool => $f->name === $relation && $f->is_active && $f->valueType() === FieldType::Relation);
        $target = $link === null ? null : $this->lookup->byName((string) ($link->optionsArray()['table'] ?? ''));

        if ($target === null || ! $target->loadMissing('fields')->fields->contains(static fn (CustomField $f): bool => $f->name === $field && $f->is_active)) {
            throw FormulaException::at($pos, __('rules.errors.unknown_path', ['path' => $relation.'.'.$field]));
        }

        $scope->noteRead($target->name);
        $scope->assertSees($target, $relation, $relation.'.'.$field, $pos);

        return $target;
    }

    /**
     * Felder des Treffers. Haupt-Datensätze im Baum liest in einem Lauf für alle der Recalculator ohne Zeilenrechte; handelt
     * eine Person, liest BulkFormula sie in ihrem Namen, und ein nicht sichtbarer lässt den Treffer scheitern (Nr. 119).
     *
     * @param  array<string, mixed>  $ast
     * @return Closure(string): mixed
     */
    private function fields(?DynamicRecord $hit, array $ast, ProcessScope $scope): Closure
    {
        $tables = $hit === null ? [] : array_column(FormulaAnalyzer::masters($ast), 'table', 'relation');

        if ($hit === null || $tables === []) {
            return static fn (string $name): mixed => $hit?->getAttribute($name);
        }

        if (! $scope->asPerson) {
            return $this->recalculator->reader($hit, ['p' => ['ast' => $ast]]);
        }

        $masters = [];

        return static function (string $name) use ($hit, $tables, &$masters): mixed {
            if (! str_contains($name, '.')) {
                return $hit->getAttribute($name);
            }

            [$relation, $field] = explode('.', $name, 2);
            $key = $hit->getAttribute($relation);

            if ($key === null || $key === '') {
                return null;
            }

            $masters[$relation] ??= BulkFormula::masters([$relation => $tables[$relation]], [$hit])[$tables[$relation]][(string) $key] ?? null;

            return ($masters[$relation] ?? throw new BusinessRuleException(__('processes.errors.link_record', ['path' => $name]), 'processes.link_record'))->getAttribute($field);
        };
    }
}
