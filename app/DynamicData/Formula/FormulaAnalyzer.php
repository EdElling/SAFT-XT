<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

use App\Apps\AppInterfaces;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Plugins\PluginRegistry;

/**
 * Prüft eine Formel gegen ihre Tabelle (Felder, Funktionen, Anzahl der Argumente, Kind-Tabellen) und
 * ermittelt Abhängigkeiten, die Rechenreihenfolge und Kreisbezüge.
 *
 * Aggregate über Kind-Datensätze werden zu ['agg' => 'sum', 'table' => …, 'field' => …|null oder
 * 'expr' => Ausdruck je Kind-Datensatz (Felder der Kind-Tabelle), 'via' => Verknüpfungsfeld der Kind-Tabelle,
 * 'explicit' => bool (Verknüpfung in der Formel genannt)]. Felder des Haupt-Datensatzes (verknüpfung.feld, B-166) werden zu
 * ['master' => Verknüpfungsfeld, 'master_field' => Feld im Haupt-Datensatz, 'master_table' => dessen Tabelle].
 */
final class FormulaAnalyzer
{
    /** Funktion => [mindestens, höchstens] Argumente (null = beliebig viele). */
    public const array FUNCTIONS = [
        'round' => [1, 2],
        'roundup' => [1, 2],
        'rounddown' => [1, 2],
        'abs' => [1, 1],
        'min' => [2, null],
        'max' => [2, null],
        'coalesce' => [2, null],
    ];

    /** Funktionen mit fester Stellenzahl 0–10 als zweitem Argument (FORMULA_SPEC Abschnitt 7). */
    public const array ROUNDING_FUNCTIONS = ['round', 'roundup', 'rounddown'];

    /** Aggregate über Kind-Datensätze. */
    public const array AGGREGATES = ['sum', 'count', 'min', 'max', 'avg'];

    /**
     * Reservierte Namen: if(bedingung, dann[, sonst]) sowie and/or. Nicht in FUNCTIONS, weil die Formeln der
     * Auswertungen (ReportExpression) jene Liste mitbenutzen und if() dort (noch) nicht kennen.
     */
    public const array KEYWORDS = ['if', 'and', 'or', ...self::TEXT_FUNCTIONS];

    /** Unscharfe Textvergleiche (ohne Gross-/Kleinschreibung), Ergebnis 1 oder 0: contains(text, teil) usw. */
    public const array TEXT_FUNCTIONS = ['contains', 'startswith', 'endswith'];

    /**
     * Datumsfunktionen (B-184, B-167, FORMULA_SPEC Abschnitt 14): Name => [mindestens, höchstens] Argumente. Nicht in
     * FUNCTIONS, weil ihre Argumente Datumswerte sind; today() und now() nur dort, wo kein Ergebnis gespeichert wird
     * (compile(allowToday)).
     */
    public const array DATE_FUNCTIONS = ['days_between' => [2, 2], 'add_days' => [2, 2], 'today' => [0, 0], 'now' => [0, 0]];

    /** Heute und jetzt: ihr Wert gilt nur im Augenblick und wird darum nie in einem berechneten Feld gespeichert. */
    public const array CLOCK_FUNCTIONS = ['today', 'now'];

    /** Funktionen, die Zahlen oder Datumswerte nehmen (alle Werte vom selben Typ, FORMULA_SPEC Abschnitt 4). */
    public const array UNIFORM_FUNCTIONS = ['min', 'max', 'coalesce'];

    /** Ergebnistypen einer Formel (B-167): Zahl, Datum, Datum und Uhrzeit. */
    public const string NUMBER = 'number';

    public const string DATE = 'date';

    public const string DATETIME = 'datetime';

    /** Stellen, an denen ein Knoten stehen kann: Zahl, Datum, Zahl oder Datum, Seite eines Vergleichs (auch Text). */
    private const string AS_NUMBER = 'number';

    private const string AS_DATE = 'date';

    private const string AS_VALUE = 'value';

    private const string AS_COMPARED = 'compared';

    /** today() und now() erlaubt: nur während compile() mit allowToday (Sammeländerung). */
    private bool $allowToday = false;

    /** Datumsfunktion, deren Argument gerade geprüft wird (für die Meldung). */
    private ?string $dateFunction = null;

    /**
     * Eingebaute Funktionen und die Formelfunktionen der Plugins: Name => [mindestens, höchstens] Argumente.
     *
     * @return array<string, array{0: int, 1: int|null}>
     */
    public static function functions(): array
    {
        $functions = self::FUNCTIONS;

        foreach (app(PluginRegistry::class)->formulaFunctions() as $name => $function) {
            $functions[$name] = [$function->minArguments, $function->maxArguments];
        }

        return $functions;
    }

    /**
     * Kind-Tabellen eines Entwurfs (KI-App-Designer, B-107 Etappe 7a), die es in der Datenbank noch nicht gibt; null =
     * aus der Datenbank. Nur während withChildren() gesetzt.
     *
     * @var array<string, array<string, array{table: CustomTable, relations: list<string>}>>|null
     */
    private static ?array $virtualChildren = null;

    /**
     * Tabellen eines Entwurfs nach Name (für Felder des Haupt-Datensatzes); nur während withChildren() gesetzt.
     *
     * @var array<string, CustomTable>
     */
    private static array $virtualTables = [];

    /**
     * Formeln gegen nicht gespeicherte Tabellen prüfen: children() liefert während $check die angegebenen Kind-Tabellen.
     *
     * @template T
     *
     * @param  array<string, array<string, array{table: CustomTable, relations: list<string>}>>  $children  Tabelle => Kind-Tabellen
     * @param  \Closure(): T  $check
     * @param  array<string, CustomTable>  $tables  Tabellen des Entwurfs nach Name (Haupt-Datensätze)
     * @return T
     */
    public static function withChildren(array $children, \Closure $check, array $tables = []): mixed
    {
        [$before, $beforeTables] = [self::$virtualChildren, self::$virtualTables];
        self::$virtualChildren = $children;
        self::$virtualTables = $tables;

        try {
            return $check();
        } finally {
            self::$virtualChildren = $before;
            self::$virtualTables = $beforeTables;
        }
    }

    public function __construct(private readonly Parser $parser) {}

    /**
     * Formel lesen und prüfen.
     *
     * @param  array<string, CustomField>  $fields  Felder der Tabelle nach Name
     * @param  string|null  $table  Name der Tabelle (für Summen über Kind-Datensätze)
     * @param  bool  $allowToday  today() und now() erlauben: nur wo kein Ergebnis gespeichert wird (Sammeländerung)
     * @return array{ast: array<string, mixed>, fields: list<string>, type: string}
     */
    public function compile(string $formula, array $fields, string $self, ?string $table = null, bool $allowToday = false): array
    {
        $before = $this->allowToday;
        $this->allowToday = $allowToday;

        try {
            $ast = $this->check($this->parser->parse($formula), ['fields' => $fields, 'self' => $self, 'table' => $table], self::AS_VALUE);
        } finally {
            $this->allowToday = $before;
        }

        return ['ast' => self::strip($ast), 'fields' => self::fields($ast), 'type' => self::typeOf($ast)];
    }

    /**
     * Ergebnistyp eines geprüften Formelbaums (oder Teilbaums): number, date oder datetime.
     *
     * @param  array<string, mixed>  $node
     */
    public static function typeOf(array $node): string
    {
        return (string) ($node['type'] ?? self::NUMBER);
    }

    /**
     * Passt das Ergebnis zum Ziel? Datum und Uhrzeit nimmt auch ein Datum (00:00); sonst muss der Typ gleich sein.
     *
     * @throws FormulaException
     */
    public static function assertResult(string $type, string $target): void
    {
        if ($type !== $target && ! ($target === self::DATETIME && $type === self::DATE)) {
            throw FormulaException::general(__('tables.formula.errors.result', [
                'actual' => __('tables.formula.types.'.$type),
                'expected' => __('tables.formula.types.'.$target),
            ]));
        }
    }

    /** Ergebnistyp, den ein Feld aufnimmt: Zahl (auch Ja/Nein), Datum, Datum und Uhrzeit; null für andere Felder. */
    public static function targetOf(FieldType $valueType): ?string
    {
        return match ($valueType) {
            FieldType::Integer, FieldType::Decimal, FieldType::Boolean => self::NUMBER,
            FieldType::Date => self::DATE,
            FieldType::DateTime => self::DATETIME,
            default => null,
        };
    }

    /** Datum als Text 'JJJJ-MM-TT', das es im Kalender gibt. */
    public static function isDate(string $value): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Felder desselben Datensatzes, von denen ein Formelbaum abhängt – auch die Verknüpfung eines Felds des
     * Haupt-Datensatzes (B-166).
     *
     * @param  array<string, mixed>  $ast
     * @return list<string>
     */
    public static function fields(array $ast): array
    {
        $found = [];
        Printer::map($ast, static function (array $node) use (&$found): array {
            if (isset($node['master'])) {
                $found[] = (string) $node['master'];
            } elseif (isset($node['field']) && ! isset($node['agg'])) {
                $found[] = (string) $node['field'];
            }

            return $node;
        });

        return array_values(array_unique($found));
    }

    /**
     * Felder des Haupt-Datensatzes (verknüpfung.feld, B-166) eines Formelbaums, je Verknüpfung und Feld einmal.
     *
     * @param  array<string, mixed>  $ast
     * @return list<array{relation: string, table: string, field: string}>
     */
    public static function masters(array $ast): array
    {
        $found = [];
        Printer::map($ast, static function (array $node) use (&$found): array {
            if (isset($node['master'])) {
                $found[$node['master'].'.'.$node['master_field']] = ['relation' => (string) $node['master'], 'table' => (string) $node['master_table'], 'field' => (string) $node['master_field']];
            }

            return $node;
        });

        return array_values($found);
    }

    /**
     * Aggregate eines Formelbaums.
     *
     * @param  array<string, mixed>  $ast
     * @return list<array{agg: string, table: string, field: string|null, fields: list<string>, via: string}>
     */
    public static function aggregates(array $ast): array
    {
        $found = [];
        Printer::map($ast, static function (array $node) use (&$found): array {
            if (isset($node['agg'])) {
                $found[] = [
                    'agg' => (string) $node['agg'],
                    'table' => (string) $node['table'],
                    'field' => isset($node['field']) ? (string) $node['field'] : null,
                    // Alle Felder der Kind-Tabelle, die summiert werden (Feld oder Ausdruck).
                    'fields' => isset($node['expr']) ? self::fields((array) $node['expr']) : array_values(array_filter([isset($node['field']) ? (string) $node['field'] : null])),
                    'via' => (string) $node['via'],
                ];
            }

            return $node;
        });

        return $found;
    }

    /**
     * Kreisbezug, wenn das Feld $self die Formel $ast bekäme (die übrigen berechneten Felder wie gespeichert).
     *
     * @param  array<string, CustomField>  $fields
     * @param  array<string, mixed>  $ast
     *
     * @throws FormulaException bei Kreisbezug
     */
    public static function assertNoCycle(array $fields, string $self, array $ast, ?string $table = null): void
    {
        $field = new CustomField(['name' => $self, 'type' => FieldType::Computed->value, 'is_active' => true, 'options' => ['ast' => $ast]]);
        self::order([...array_filter($fields, static fn (CustomField $f): bool => $f->name !== $self), $field]);

        if ($table !== null) {
            self::assertNoTableCycle($table, $self, $ast);
        }
    }

    /**
     * Kreisbezug über Tabellen (B-166): Felder, Felder des Haupt-Datensatzes und Aggregate der gespeicherten berechneten
     * Felder aller Tabellen, mit $ast als neuer Formel von $table.$self – z. B. kurse.x = kursart.y und
     * kursarten.y = sum(kurse.x).
     *
     * @param  array<string, mixed>  $ast
     *
     * @throws FormulaException bei Kreisbezug
     */
    private static function assertNoTableCycle(string $table, string $self, array $ast): void
    {
        $formulas = [];

        foreach (CustomField::query()->with('custom_table')->where('type', FieldType::Computed->value)->get() as $field) {
            if ($field->is_active && $field->custom_table instanceof CustomTable && is_array($field->optionsArray()['ast'] ?? null)) {
                $formulas[$field->custom_table->name.'.'.$field->name] = $field->optionsArray()['ast'];
            }
        }

        $start = $table.'.'.$self;
        $formulas[$start] = $ast;
        $done = [];
        $visit = static function (string $node, array $trail) use (&$visit, &$done, $formulas, $start): void {
            $done[$node] = true;

            foreach (self::sources(explode('.', $node, 2)[0], (array) $formulas[$node]) as $source) {
                if ($source === $start) {
                    throw FormulaException::general(__('tables.formula.errors.cycle_tables', ['fields' => implode(' → ', [...$trail, $node, $start])]));
                }

                if (isset($formulas[$source]) && ! isset($done[$source])) {
                    $visit($source, [...$trail, $node]);
                }
            }
        };

        $visit($start, []);
    }

    /**
     * Woraus eine Formel der Tabelle rechnet: „tabelle.feld“ für eigene Felder, Felder des Haupt-Datensatzes und Felder
     * zusammengefasster Kind-Tabellen.
     *
     * @param  array<string, mixed>  $ast
     * @return list<string>
     */
    private static function sources(string $table, array $ast): array
    {
        $sources = array_map(static fn (string $field): string => $table.'.'.$field, self::fields($ast));

        foreach (self::masters($ast) as $master) {
            $sources[] = $master['table'].'.'.$master['field'];
        }

        foreach (self::aggregates($ast) as $aggregate) {
            foreach ($aggregate['fields'] as $field) {
                $sources[] = $aggregate['table'].'.'.$field;
            }
        }

        return array_values(array_unique($sources));
    }

    /**
     * Berechnete Felder einer Tabelle in Rechenreihenfolge (abhängige nach ihren Quellen).
     *
     * @param  iterable<CustomField>  $fields
     * @return list<CustomField>
     *
     * @throws FormulaException bei Kreisbezug
     */
    public static function order(iterable $fields): array
    {
        $computed = [];

        foreach ($fields as $field) {
            if ($field->type === FieldType::Computed && $field->is_active && is_array($field->optionsArray()['ast'] ?? null)) {
                $computed[$field->name] = $field;
            }
        }

        $ordered = [];
        $state = [];
        /**
         * @param  list<string>  $trail
         * @param  array<string, 'busy'|'done'>  $state  Zustand je Feld, von der Rekursion geteilt
         */
        $visit = static function (string $name, array $trail, array &$state) use (&$visit, &$ordered, $computed): void {
            if (($state[$name] ?? null) === 'done') {
                return;
            }

            if (($state[$name] ?? null) === 'busy') {
                // Mit den Formeln der beteiligten Felder: So ist sichtbar, welche Formel den Kreis schliesst.
                $cycle = array_slice([...$trail, $name], (int) array_search($name, $trail, true));
                $formulas = array_map(
                    static fn (string $field): string => $field.' = '.Printer::print((array) $computed[$field]->optionsArray()['ast']),
                    array_values(array_unique(array_slice($cycle, 0, -1))),
                );

                throw FormulaException::general(__('tables.formula.errors.cycle', ['fields' => implode(' → ', $cycle), 'formulas' => implode('; ', $formulas)]));
            }

            $state[$name] = 'busy';

            foreach (self::fields((array) $computed[$name]->optionsArray()['ast']) as $dependency) {
                if (isset($computed[$dependency])) {
                    $visit($dependency, [...$trail, $name], $state);
                }
            }

            $state[$name] = 'done';
            $ordered[] = $computed[$name];
        };

        foreach (array_keys($computed) as $name) {
            $visit($name, [], $state);
        }

        return $ordered;
    }

    /**
     * Kind-Tabellen: Designer-Tabellen mit Verknüpfungen auf diese Tabelle.
     *
     * @return array<string, array{table: CustomTable, relations: list<string>}>
     */
    public static function children(string $table): array
    {
        if (self::$virtualChildren !== null) {
            return self::$virtualChildren[$table] ?? [];
        }

        $children = [];

        foreach (CustomField::query()->with('custom_table.fields')->where('type', FieldType::Relation->value)->where('options->table', $table)->orderBy('id')->get() as $relation) {
            $child = $relation->custom_table;

            if ($child instanceof CustomTable && ! $child->isExternal() && $relation->is_active) {
                $children[$child->name] ??= ['table' => $child, 'relations' => []];
                $children[$child->name]['relations'][] = $relation->name;
            }
        }

        return $children;
    }

    /**
     * Knoten prüfen und Datumswerte mit ihrem Typ vermerken ('type' => 'date'|'datetime'). $as ist die Stelle, an der der
     * Knoten steht: Zahl, Datum, Wert (Zahl oder Datum) oder Seite eines Vergleichs (auch Text). Im Scope steht, ob
     * Felder des Datensatzes gemeint sind oder (in einer Zusammenfassung) Felder einer Kind-Tabelle.
     *
     * @param  array<string, mixed>  $node
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null, child?: CustomTable, childName?: string}  $scope
     * @return array<string, mixed>
     */
    private function check(array $node, array $scope, string $as): array
    {
        $pos = (int) ($node['pos'] ?? 1);
        $child = $scope['child'] ?? null;

        // Variablen (@name.feld) gibt es nur in Prozessen; dort sind sie vor der Prüfung durch feste Werte ersetzt.
        if (isset($node['var'])) {
            throw FormulaException::at($pos, __('tables.formula.errors.variable_outside_process', ['name' => Printer::print($node)]));
        }

        if (isset($node['str'])) {
            $text = (string) $node['str'];
            $looksLikeDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) === 1;

            return match (true) {
                $as === self::AS_COMPARED => $node,
                in_array($as, [self::AS_DATE, self::AS_VALUE], true) && self::isDate($text) => [...$node, 'type' => self::DATE],
                $as === self::AS_DATE || ($as === self::AS_VALUE && $looksLikeDate) => throw FormulaException::at($pos, __('tables.formula.errors.invalid_date', ['value' => $text])),
                default => throw FormulaException::at($pos, __('tables.formula.errors.text_outside_comparison')),
            };
        }

        if (isset($node['num'])) {
            return $this->expect($node, $as, $pos);
        }

        if (isset($node['field'])) {
            $name = (string) $node['field'];

            if ($child instanceof CustomTable) {
                throw FormulaException::at($pos, __('tables.formula.errors.aggregate_parent_field', ['field' => $name, 'table' => $scope['childName']]));
            }

            $field = $scope['fields'][$name] ?? null;

            if ($name === $scope['self']) {
                throw FormulaException::at($pos, __('tables.formula.errors.self', ['field' => $name]));
            }

            if ($field === null || ! $field->is_active) {
                throw FormulaException::at($pos, __('tables.formula.errors.unknown_field', ['field' => $name]));
            }

            return $this->typed($node, $field, $name, $pos, $as);
        }

        if (isset($node['path'])) {
            // verknüpfung.feld (Haupt-Datensatz, B-166) ausserhalb einer Zusammenfassung; sonst Feld einer Kind-Tabelle.
            return ! isset($scope['child']) && self::masterRelation((string) $node['path'][0], $scope, $pos) !== null
                ? $this->masterField($node, $scope, $pos, $as)
                : $this->childField($node, $scope, $pos, $as);
        }

        if (isset($node['call'])) {
            return $this->expect($this->call($node, $scope, $pos, $as), $as, $pos);
        }

        if (isset($node['neg'])) {
            $node['neg'] = $this->check($node['neg'], $scope, self::AS_NUMBER);

            return $this->expect($node, $as, $pos);
        }

        if (isset($node['op'])) {
            $op = (string) $node['op'];

            if (in_array($op, ['+', '-'], true)) {
                // datum + 5: mit einem Datum rechnet add_days(), nicht das Pluszeichen.
                foreach (['left', 'right'] as $key) {
                    $node[$key] = $this->check($node[$key], $scope, self::AS_VALUE);
                }

                if (self::typeOf($node['left']) !== self::NUMBER || self::typeOf($node['right']) !== self::NUMBER) {
                    throw FormulaException::at((int) ($node['left']['pos'] ?? $pos), __('tables.formula.errors.date_arithmetic'));
                }
            } else {
                // Die Seiten eines Vergleichs dürfen auch Text und Felder ohne Zahl sein (Auswahl, Text, Datum, Ja/Nein).
                $sides = in_array($op, Parser::COMPARISONS, true) ? self::AS_COMPARED : self::AS_NUMBER;

                foreach (['left', 'right'] as $key) {
                    $node[$key] = $this->check($node[$key], $scope, $sides);
                }
            }

            return $this->expect($node, $as, $pos);
        }

        return $node;
    }

    /**
     * Funktionsaufruf prüfen (ohne die Stelle, an der er steht; die prüft check()).
     *
     * @param  array<string, mixed>  $node
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null, child?: CustomTable, childName?: string}  $scope
     * @return array<string, mixed>
     */
    private function call(array $node, array $scope, int $pos, string $as): array
    {
        $name = (string) $node['call'];
        $args = (array) $node['args'];
        $nested = isset($scope['child']);

        if (! $nested && $this->isAggregate($name, $args, $scope, $pos)) {
            return $this->aggregate($name, $args, $pos, $scope);
        }

        if ($name === 'if') {
            $args = self::ifArguments($args, $pos);
            $condition = $this->check($args[0], $scope, self::AS_NUMBER);
            $branches = array_map(fn (array $arg): array => $this->check($arg, $scope, self::branch($as)), array_slice($args, 1));

            return [...$node, 'args' => [$condition, ...$branches], ...self::uniform('if', $branches, $pos)];
        }

        if (in_array($name, self::TEXT_FUNCTIONS, true)) {
            $node['args'] = array_map(fn (array $arg): array => $this->check($arg, $scope, self::AS_COMPARED), self::textArguments($name, $args, $pos));

            return $node;
        }

        if (in_array($name, self::CLOCK_FUNCTIONS, true)) {
            if (! $this->allowToday) {
                throw FormulaException::at($pos, __('tables.formula.errors.today_stored', ['function' => $name]));
            }

            self::countedArguments($name, $args, $pos);

            return [...$node, 'type' => $name === 'now' ? self::DATETIME : self::DATE];
        }

        if ($name === 'days_between') {
            $node['args'] = array_map(fn (array $arg): array => $this->dateArgument($name, $arg, $scope), self::countedArguments($name, $args, $pos));

            return $node;
        }

        if ($name === 'add_days') {
            [$date, $days] = self::countedArguments($name, $args, $pos);
            $date = $this->dateArgument($name, $date, $scope);

            return [...$node, 'args' => [$date, $this->check($days, $scope, self::AS_NUMBER)], 'type' => self::typeOf($date)];
        }

        [$min, $max] = self::functions()[$name] ?? throw FormulaException::at($pos, $nested && in_array($name, self::AGGREGATES, true)
            ? __('tables.formula.errors.aggregate_nested')
            : __('tables.formula.errors.unknown_function', ['function' => $name]));

        if (count($args) < $min || ($max !== null && count($args) > $max)) {
            throw FormulaException::at($pos, __('tables.formula.errors.arguments', ['function' => $name]));
        }

        // Nachkommastellen von round, roundup, rounddown: feste ganze Zahl 0–10.
        if (in_array($name, self::ROUNDING_FUNCTIONS, true) && isset($args[1]) && ! (isset($args[1]['num']) && ctype_digit((string) $args[1]['num']) && (int) $args[1]['num'] <= 10)) {
            throw FormulaException::at((int) ($args[1]['pos'] ?? $pos), __('tables.formula.errors.round_digits', ['function' => $name]));
        }

        // min, max und coalesce nehmen Zahlen oder Datumswerte (alle gleich), die übrigen nur Zahlen.
        if (in_array($name, self::UNIFORM_FUNCTIONS, true)) {
            $args = array_map(fn (array $arg): array => $this->check($arg, $scope, self::branch($as)), $args);

            return [...$node, 'args' => $args, ...self::uniform($name, $args, $pos)];
        }

        $node['args'] = array_map(fn (array $arg): array => $this->check($arg, $scope, self::AS_NUMBER), $args);

        return $node;
    }

    /**
     * Argument einer Datumsfunktion: ein Datumswert (Feld, today(), now(), add_days(), 'JJJJ-MM-TT', …). Die Meldung
     * nennt die Funktion.
     *
     * @param  array<string, mixed>  $node
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null, child?: CustomTable, childName?: string}  $scope
     * @return array<string, mixed>
     */
    private function dateArgument(string $function, array $node, array $scope): array
    {
        $before = $this->dateFunction;
        $this->dateFunction = $function;

        try {
            return $this->check($node, $scope, self::AS_DATE);
        } finally {
            $this->dateFunction = $before;
        }
    }

    /**
     * Verknüpfungsfeld der Tabelle, wenn der erste Teil eines Pfads eines ist (Feld des Haupt-Datensatzes, B-166); heisst
     * auch eine Kind-Tabelle so, ist der Pfad mehrdeutig.
     *
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null}  $scope
     *
     * @throws FormulaException wenn mehrdeutig
     */
    private static function masterRelation(string $name, array $scope, int $pos): ?CustomField
    {
        $field = $scope['fields'][$name] ?? null;

        if (! $field instanceof CustomField || ! $field->is_active || $field->type !== FieldType::Relation) {
            return null;
        }

        if ($scope['table'] !== null && isset(self::children($scope['table'])[$name])) {
            throw FormulaException::at($pos, __('tables.formula.errors.master_ambiguous', ['name' => $name]));
        }

        return $field;
    }

    /**
     * Feld des Haupt-Datensatzes (verknüpfung.feld, B-166, FORMULA_SPEC Abschnitt 15): eine Ebene, nur Designer-Tabellen,
     * in einer anderen App nur freigegebene Felder, im Baum keine berechneten Felder.
     *
     * @param  array<string, mixed>  $node
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null}  $scope
     * @return array<string, mixed>
     */
    private function masterField(array $node, array $scope, int $pos, string $as): array
    {
        $path = array_map('strval', (array) $node['path']);
        $label = implode('.', $path);

        if (count($path) !== 2) {
            throw FormulaException::at($pos, __('tables.formula.errors.master_depth', ['path' => $label, 'relation' => $path[0], 'field' => $path[1]]));
        }

        [$relationName, $fieldName] = $path;
        $tableName = (string) ($scope['fields'][$relationName]->optionsArray()['table'] ?? '');
        $master = self::table($tableName) ?? throw FormulaException::at($pos, __('tables.formula.errors.unknown_field', ['field' => $label]));

        if ($master->isExternal()) {
            throw FormulaException::at($pos, __('tables.formula.errors.master_external', ['path' => $label]));
        }

        $field = $master->fields->first(static fn (CustomField $f): bool => $f->name === $fieldName && $f->is_active)
            ?? throw FormulaException::at($pos, __('tables.formula.errors.unknown_master_field', ['field' => $fieldName, 'relation' => $relationName]));

        $owner = $scope['table'] === null ? null : self::table($scope['table']);

        if ($owner !== null && AppInterfaces::foreign($master, $owner->app_id) && ! AppInterfaces::fieldShared($master, $fieldName)) {
            throw FormulaException::at($pos, __('tables.formula.errors.master_not_shared', ['path' => $label]));
        }

        // Verknüpfung auf die eigene Tabelle (Baum): ein berechnetes Feld rechnete von Ebene zu Ebene.
        if ($tableName === $scope['table'] && $field->type === FieldType::Computed) {
            throw FormulaException::at($pos, __('tables.formula.errors.master_self_computed', ['path' => $label]));
        }

        return $this->typed(['master' => $relationName, 'master_field' => $fieldName, 'master_table' => $tableName, 'pos' => $pos], $field, $label, $pos, $as);
    }

    /** Tabelle samt Feldern nach Name: aus dem Entwurf (withChildren) oder aus der Datenbank. */
    private static function table(string $name): ?CustomTable
    {
        return self::$virtualTables[$name] ?? ($name === '' ? null : CustomTable::query()->with('fields')->where('name', $name)->first());
    }

    /**
     * Feld einer Kind-Tabelle (tabelle.feld): nur innerhalb einer Zusammenfassung, dort wird es zum Feld des
     * Kind-Datensatzes.
     *
     * @param  array<string, mixed>  $node
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null, child?: CustomTable, childName?: string}  $scope
     * @return array<string, mixed>
     */
    private function childField(array $node, array $scope, int $pos, string $as): array
    {
        $path = (array) $node['path'];
        $child = $scope['child'] ?? null;

        if (! $child instanceof CustomTable) {
            // Felder einer Kind-Tabelle sind viele Werte: als Datum nur in einer Zusammenfassung um die Datumsfunktion.
            throw FormulaException::at($pos, $as === self::AS_DATE
                ? __('tables.formula.errors.date_child_field', ['path' => implode('.', $path)])
                : __('tables.formula.errors.path_outside_aggregate', ['path' => implode('.', $path)]));
        }

        // Pfade über mehrere Ebenen gibt es nur im Kontext Zeilenrecht (B-020 Z2a).
        if (count($path) !== 2) {
            throw FormulaException::at($pos, __('tables.formula.errors.aggregate_path_depth', ['path' => implode('.', $path)]));
        }

        [$tableName, $fieldName] = $path;
        $childName = (string) $scope['childName'];

        if ($tableName !== $childName) {
            throw FormulaException::at($pos, __('tables.formula.errors.aggregate_one_table', ['table' => $childName]));
        }

        $field = $child->fields->firstWhere('name', $fieldName);

        if (! $field instanceof CustomField || ! $field->is_active) {
            throw FormulaException::at($pos, __('tables.formula.errors.unknown_child_field', ['field' => $fieldName, 'table' => $childName]));
        }

        $checked = $this->typed(['field' => $fieldName, 'pos' => $pos], $field, $childName.'.'.$fieldName, $pos, $as);

        // Über die eigene Tabelle (Baum): keine berechneten Felder, sonst rechnete es im Kreis.
        if ($childName === $scope['table'] && ($field->type === FieldType::Computed || $fieldName === $scope['self'])) {
            throw FormulaException::at($pos, __('tables.formula.errors.self_aggregate'));
        }

        return $checked;
    }

    /**
     * Feld an seiner Stelle: Rechnen nur mit Zahlen (Ja/Nein zählt als 1 oder 0, z. B. if(bezahlt, betrag, 0)), ein
     * Datum nur, wo ein Datum stehen darf, in Vergleichen jedes Feld ausser Dateien. Datumsfelder tragen ihren Typ.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function typed(array $node, CustomField $field, string $label, int $pos, string $as): array
    {
        // Benutzer-Felder (B-020 Z1-c, Z2a-m): nur im Kontext Zeilenrecht (RowFilterAnalyzer); ein gespeicherter Wert darf
        // nicht davon abhängen, wer gespeichert hat, und eine Benutzer-ID als fester Wert gilt nur in einer Installation.
        if ($field->type === FieldType::User) {
            throw FormulaException::at($pos, __('tables.formula.errors.user_field', ['field' => $label]));
        }

        $value = $field->valueType();

        if (in_array($value, [FieldType::Date, FieldType::DateTime], true)) {
            if ($as === self::AS_NUMBER) {
                throw FormulaException::at($pos, __('tables.formula.errors.not_number', ['field' => $label]));
            }

            return [...$node, 'type' => $value === FieldType::Date ? self::DATE : self::DATETIME];
        }

        return match (true) {
            $as === self::AS_DATE => throw FormulaException::at($pos, __('tables.formula.errors.not_date', ['field' => $label])),
            $as === self::AS_COMPARED => $value === FieldType::File ? throw FormulaException::at($pos, __('tables.formula.errors.not_comparable', ['field' => $label])) : $node,
            ! in_array($value, [FieldType::Integer, FieldType::Decimal, FieldType::Boolean], true) => throw FormulaException::at($pos, __('tables.formula.errors.not_number', ['field' => $label])),
            default => $node,
        };
    }

    /**
     * Passt der Typ eines geprüften Knotens an seine Stelle? Ein Datum, wo eine Zahl stehen muss, und umgekehrt sind
     * Fehler.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function expect(array $node, string $as, int $pos): array
    {
        $type = self::typeOf($node);

        if ($as === self::AS_NUMBER && $type !== self::NUMBER) {
            throw FormulaException::at($pos, __('tables.formula.errors.date_not_number'));
        }

        if ($as === self::AS_DATE && $type === self::NUMBER) {
            throw FormulaException::at($pos, __('tables.formula.errors.date_argument', ['function' => $this->dateFunction ?? 'days_between']));
        }

        return $node;
    }

    /** Stelle der Werte von if, min, max und coalesce: wie die Stelle der Funktion, ein Vergleich nimmt Zahl oder Datum. */
    private static function branch(string $as): string
    {
        return in_array($as, [self::AS_NUMBER, self::AS_DATE], true) ? $as : self::AS_VALUE;
    }

    /**
     * Typ von Werten, die einer sein müssen (if-Zweige, min, max, coalesce): alle Zahlen oder alle Datumswerte; mit
     * einer Uhrzeit irgendwo ist das Ergebnis Datum und Uhrzeit.
     *
     * @param  list<array<string, mixed>>  $values
     * @return array{type?: string}
     */
    private static function uniform(string $function, array $values, int $pos): array
    {
        $types = array_unique(array_map(self::typeOf(...), $values));

        if (in_array(self::NUMBER, $types, true) && count($types) > 1) {
            throw FormulaException::at($pos, __('tables.formula.errors.mixed_types', ['function' => $function]));
        }

        return match (true) {
            in_array(self::DATETIME, $types, true) => ['type' => self::DATETIME],
            in_array(self::DATE, $types, true) => ['type' => self::DATE],
            default => [],
        };
    }

    /**
     * Argumente einer Funktion mit fester Anzahl (DATE_FUNCTIONS).
     *
     * @param  list<array<string, mixed>>  $args
     * @return list<array<string, mixed>>
     */
    private static function countedArguments(string $name, array $args, int $pos): array
    {
        [$min, $max] = self::DATE_FUNCTIONS[$name];

        if (count($args) < $min || count($args) > $max) {
            throw FormulaException::at($pos, __('tables.formula.errors.arguments', ['function' => $name]));
        }

        return $args;
    }

    /**
     * contains/startswith/endswith(text, teil): genau zwei Werte; beide dürfen Text oder Felder ohne Zahl sein.
     *
     * @param  list<array<string, mixed>>  $args
     * @return list<array<string, mixed>>
     */
    private static function textArguments(string $name, array $args, int $pos): array
    {
        if (count($args) !== 2) {
            throw FormulaException::at($pos, __('tables.formula.errors.arguments', ['function' => $name]));
        }

        return $args;
    }

    /**
     * if(bedingung, dann[, sonst]): zwei oder drei Werte.
     *
     * @param  list<array<string, mixed>>  $args
     * @return list<array<string, mixed>>
     */
    private static function ifArguments(array $args, int $pos): array
    {
        if (count($args) < 2 || count($args) > 3) {
            throw FormulaException::at($pos, __('tables.formula.errors.arguments', ['function' => 'if']));
        }

        return $args;
    }

    /**
     * sum/avg/min/max(kind.feld[, verknüpfung]) oder count(kind[, verknüpfung]).
     *
     * @param  list<array<string, mixed>>  $args
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null}  $scope
     */
    private function isAggregate(string $name, array $args, array $scope, int $pos): bool
    {
        if (! in_array($name, self::AGGREGATES, true) || $args === [] || count($args) > 2 || (isset($args[1]) && ! isset($args[1]['field']))) {
            return false;
        }

        // Nur Felder des Haupt-Datensatzes (sum(kursart.tarif)): Zusammenfassungen gehen über Kind-Tabellen.
        if (count($args) === 1 && self::paths($args[0]) !== [] && self::childPaths($args[0], $scope, $pos) === [] && ! isset(self::FUNCTIONS[$name])) {
            throw FormulaException::at($pos, __('tables.formula.errors.aggregate_master', ['function' => $name]));
        }

        // min/max mit mehreren Werten sind die normalen Funktionen. Aggregat: ein Pfad oder ein Ausdruck mit
        // Pfaden (tabelle.feld), oder ein einzelner Name, der kein Feld dieser Tabelle ist (count(positionen)).
        return self::childPaths($args[0], $scope, $pos) !== [] || (isset($args[0]['field']) && ! isset($scope['fields'][$args[0]['field']]));
    }

    /**
     * Pfade in eine Kind-Tabelle (tabelle.feld), ohne Felder des Haupt-Datensatzes (verknüpfung.feld).
     *
     * @param  array<string, mixed>  $node
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null}  $scope
     * @return list<array<string, mixed>>
     */
    private static function childPaths(array $node, array $scope, int $pos): array
    {
        return array_values(array_filter(self::paths($node), static fn (array $path): bool => self::masterRelation((string) $path['path'][0], $scope, $pos) === null));
    }

    /**
     * Pfade (tabelle.feld) in einem Ausdruck.
     *
     * @param  array<string, mixed>  $node
     * @return list<array<string, mixed>>
     */
    private static function paths(array $node): array
    {
        $paths = [];
        Printer::map($node, static function (array $n) use (&$paths): array {
            if (isset($n['path'])) {
                $paths[] = $n;
            }

            return $n;
        });

        return $paths;
    }

    /**
     * sum/avg/min/max(kind.feld) – oder über einen Ausdruck je Kind-Datensatz, z. B.
     * sum(positionen.menge * positionen.einzelpreis) – sowie count(kind); optional mit Verknüpfung. min und max gehen
     * auch über Datumswerte und liefern dann ein Datum.
     *
     * @param  list<array<string, mixed>>  $args
     * @param  array{fields: array<string, CustomField>, self: string, table: string|null}  $scope
     * @return array<string, mixed>
     */
    private function aggregate(string $name, array $args, int $pos, array $scope): array
    {
        $paths = self::childPaths($args[0], $scope, $pos);
        $childName = $paths === [] ? (string) $args[0]['field'] : (string) $paths[0]['path'][0];
        $children = $scope['table'] === null ? [] : self::children($scope['table']);
        $child = $children[$childName] ?? throw FormulaException::at($pos, __('tables.formula.errors.unknown_child', ['table' => $childName]));

        if ($name !== 'count' && $paths === []) {
            throw FormulaException::at($pos, __('tables.formula.errors.aggregate_field', ['function' => $name]));
        }

        if ($name === 'count' && $paths !== []) {
            throw FormulaException::at($pos, __('tables.formula.errors.count_table'));
        }

        // Ein einzelnes Feld rechnet die Datenbank zusammen, ein Ausdruck wird je Kind-Datensatz berechnet.
        $simple = isset($args[0]['path']);
        $expression = $paths === [] ? null : $this->check($args[0], [...$scope, 'child' => $child['table'], 'childName' => $childName], self::AS_VALUE);
        $type = $expression === null ? self::NUMBER : self::typeOf($expression);

        if ($type !== self::NUMBER && in_array($name, ['sum', 'avg'], true)) {
            throw FormulaException::at($pos, __('tables.formula.errors.aggregate_date', ['function' => $name]));
        }

        $via = isset($args[1]) ? (string) $args[1]['field'] : null;

        if ($via === null && count($child['relations']) > 1) {
            throw FormulaException::at($pos, __('tables.formula.errors.via_needed', ['table' => $childName, 'relations' => implode(', ', $child['relations'])]));
        }

        if ($via !== null && ! in_array($via, $child['relations'], true)) {
            throw FormulaException::at((int) ($args[1]['pos'] ?? $pos), __('tables.formula.errors.unknown_via', ['field' => $via, 'table' => $childName]));
        }

        return array_filter([
            'agg' => $name,
            'table' => $childName,
            'field' => $simple && $expression !== null ? (string) $expression['field'] : null,
            'expr' => ! $simple && $expression !== null ? self::strip($expression) : null,
            'via' => $via ?? $child['relations'][0],
            'explicit' => $via !== null,
            'type' => $type === self::NUMBER ? null : $type,
        ], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * Positionen entfernen (nur für Meldungen beim Lesen nötig).
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private static function strip(array $node): array
    {
        return Printer::map($node, static function (array $n): array {
            unset($n['pos']);

            return $n;
        });
    }
}
