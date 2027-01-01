<?php

declare(strict_types=1);

namespace App\DynamicData\Selection;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\Evaluator;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Prüft eine Auswahl im Kontext „Auswahl“ (ARCHITECTURE Nr. 52, FORMULA_SPEC Abschnitt 16) und teilt sie an ihren
 * obersten `and`-Gliedern:
 *
 * - feste Teile werden vorab ausgerechnet: `today()`, `now()` und `add_days()` auf festen Werten
 * - ein Glied in der Teilmenge des Zeilenrechts (dazu berechnete Felder und Feld gegen Feld) wird **Vorfilter**
 *   (RowFilterAnalyzer::compileSelection())
 * - jedes andere Glied wird **Nachfilter** und muss eine gültige Formel des Feldkontexts sein (FormulaAnalyzer);
 *   `isblank()`, `exists()`, `notexists()`, `user()` und Pfade über mehr als eine Verknüpfung gibt es nur im Vorfilter
 *
 * Im Namen einer Person (Vorgabe) müssen alle Tabellen in Pfaden, `exists()` und Feldern des Haupt-Datensatzes für sie
 * sichtbar sein, und Zusammenfassungen über Kind-Datensätze sind im Nachfilter gesperrt, bis sie mit Zeilenrecht lesen
 * (B-210).
 */
final class SelectionAnalyzer
{
    /** Funktionen, die es nur im Vorfilter gibt (Teilmenge des Zeilenrechts ohne master()). */
    public const array PREFILTER_ONLY = ['user', 'isblank', 'exists', 'notexists'];

    public function __construct(
        private readonly Parser $parser,
        private readonly RowFilterAnalyzer $rows,
        private readonly FormulaAnalyzer $formulas,
        private readonly CustomTableLookup $lookup,
    ) {}

    /**
     * @param  bool  $asPerson  im Namen der angemeldeten Person (Datenansicht, Befehle); false ohne Person: Läufe mit
     *                          deklarierter Wirkung (Nr. 49), SAFTs eigene Regeln und Tests
     * @param  CarbonImmutable|null  $moment  Zeitpunkt für today() und now(); Vorgabe jetzt
     * @param  (Closure(array<string, mixed>): array<string, mixed>)|null  $bind  setzt feste Teile eines Prozesses ein
     *                                                                            (param(), @name.feld; ProcessScope::bind())
     *
     * @throws FormulaException
     */
    public function analyze(CustomTable $table, string $formula, bool $asPerson = true, ?CarbonImmutable $moment = null, ?Closure $bind = null): Selection
    {
        if (trim($formula) === '') {
            throw FormulaException::general(__('data.selection.errors.empty'));
        }

        $table->loadMissing('fields');
        $moment ??= CarbonImmutable::now();
        $user = auth()->user();
        $pre = [];
        $post = [];
        $notes = [];

        foreach (self::terms($this->parser->parse($formula)) as $term) {
            // Meldungen nennen das Glied wie geschrieben, mit param() statt eingesetztem Wert (B-229, Nr. 53).
            $written = Printer::print($term);
            $term = self::fold($bind === null ? $term : $bind($term), $moment->toDateString(), $moment->format('Y-m-d H:i:s'));

            try {
                $tree = $this->rows->compileSelection($term, $table);
            } catch (FormulaException $notTranslatable) {
                $text = Printer::print($term);

                if ($notTranslatable->errorCode === FormulaException::FINAL) {
                    throw FormulaException::general(__('data.selection.errors.term', ['term' => $written, 'message' => $notTranslatable->getMessage()]));
                }

                if (self::prefilterOnly($term)) {
                    throw FormulaException::general(__('data.selection.errors.prefilter_only', ['term' => $written, 'message' => $notTranslatable->getMessage()]));
                }

                $post[] = $this->postFilter($table, $text, $asPerson);
                // Wie geschrieben: Ein eingesetzter Wert (param(x).feld, B-234) steht weder in der Vorschau noch beim Modell.
                $notes[] = ['term' => $written, 'reason' => self::reason($term, $notTranslatable)];

                continue;
            }

            if ($asPerson) {
                $this->assertVisible($table, $tree);
            }

            $pre[] = $tree;
        }

        return new Selection($table, $formula, $pre, $post, $notes, $user instanceof User ? (int) $user->getKey() : null, $asPerson);
    }

    /**
     * Tabellen, die die Auswahl ausser der Grundtabelle liest: im Vorfilter Ziele von Pfaden und Kind-Tabellen in
     * exists(), im Nachfilter Felder des Haupt-Datensatzes (B-259, Nr. 119). Für die deklarierte Wirkung eines Laufs
     * (Nr. 49), die das Lesen jeder Tabelle nennen muss. Zusammenfassungen im Nachfilter fehlen noch (B-313).
     *
     * @return list<CustomTable>
     */
    public function readTables(Selection $selection): array
    {
        $found = [];

        foreach ($selection->pre as $tree) {
            foreach (self::tablesOf($tree) as $key) {
                [$kind, $id] = explode(':', $key);
                $other = $kind === 'path' ? $this->targetOf((int) $id) : $this->lookup->byId((int) $id);

                if ($other !== null && $other->id !== $selection->table->id) {
                    $found[$other->id] = $other;
                }
            }
        }

        foreach ($selection->post as $ast) {
            foreach (FormulaAnalyzer::masters($ast) as $master) {
                $other = $this->lookup->byName($master['table']);

                if ($other !== null && $other->id !== $selection->table->id) {
                    $found[$other->id] = $other;
                }
            }
        }

        return array_values($found);
    }

    /**
     * Was im Namen einer Person nicht geht, auch ohne sie zu kennen (Prüfung einer Definition): Zusammenfassungen über
     * Kind-Datensätze im Nachfilter (B-210).
     *
     * @throws FormulaException
     */
    public static function assertForPerson(Selection $selection): void
    {
        foreach ($selection->post as $ast) {
            if (FormulaAnalyzer::aggregates($ast) !== []) {
                throw FormulaException::general(__('data.selection.errors.aggregate_person', ['term' => Printer::print($ast)]));
            }
        }
    }

    /**
     * Alle Tabellen ausser der Grundtabelle, aus denen die Auswahl liest: readTables() und dazu Zusammenfassungen über
     * Kind-Datensätze im Nachfilter. Für den Projektor (Nr. 62): Berührt die
     * Bedingung eine personenbezogene Tabelle, gilt die Schwelle auch für die Anzahl der Grundtabelle.
     *
     * @return list<CustomTable>
     */
    public function touchedTables(Selection $selection): array
    {
        $found = [];

        foreach ($this->readTables($selection) as $other) {
            $found[$other->id] = $other;
        }

        foreach ($selection->post as $ast) {
            foreach (FormulaAnalyzer::aggregates($ast) as $aggregate) {
                $other = $this->lookup->byName($aggregate['table']);

                if ($other !== null && $other->id !== $selection->table->id) {
                    $found[$other->id] = $other;
                }
            }
        }

        return array_values($found);
    }

    /**
     * Oberste `and`-Glieder.
     *
     * @param  array<string, mixed>  $node
     * @return list<array<string, mixed>>
     */
    public static function terms(array $node): array
    {
        if (($node['op'] ?? null) === 'and') {
            return [...self::terms((array) $node['left']), ...self::terms((array) $node['right'])];
        }

        return [$node];
    }

    /**
     * Feste Teile ausrechnen: today() und now() als Datum, add_days() auf einem festen Datum und einer festen Zahl,
     * ein Vorzeichen vor einer Zahl.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private static function fold(array $node, string $today, string $now): array
    {
        $call = $node['call'] ?? null;

        if (in_array($call, FormulaAnalyzer::CLOCK_FUNCTIONS, true) && ($node['args'] ?? []) === []) {
            return ['str' => $call === 'today' ? $today : $now, 'type' => $call === 'today' ? FormulaAnalyzer::DATE : FormulaAnalyzer::DATETIME, 'pos' => $node['pos'] ?? 1];
        }

        foreach (['left', 'right', 'neg'] as $key) {
            if (isset($node[$key])) {
                $node[$key] = self::fold((array) $node[$key], $today, $now);
            }
        }

        if (isset($node['args'])) {
            $node['args'] = array_map(static fn (array $arg): array => self::fold($arg, $today, $now), array_values((array) $node['args']));
        }

        if (isset($node['neg']['num']) && ! str_starts_with((string) $node['neg']['num'], '-')) {
            return ['num' => '-'.$node['neg']['num'], 'pos' => $node['pos'] ?? 1];
        }

        if ($call === 'add_days' && count((array) $node['args']) === 2 && isset($node['args'][0]['str'], $node['args'][1]['num'])
            && FormulaAnalyzer::isDate(substr((string) $node['args'][0]['str'], 0, 10))) {
            $date = Evaluator::addDays((string) $node['args'][0]['str'], (string) $node['args'][1]['num']);

            if ($date !== null) {
                return ['str' => $date, 'type' => strlen($date) > 10 ? FormulaAnalyzer::DATETIME : FormulaAnalyzer::DATE, 'pos' => $node['pos'] ?? 1];
            }
        }

        return $node;
    }

    /**
     * Enthält das Glied Funktionen oder Pfade, die es nur im Vorfilter gibt?
     *
     * @param  array<string, mixed>  $node
     */
    private static function prefilterOnly(array $node): bool
    {
        if (in_array($node['call'] ?? null, [...self::PREFILTER_ONLY, 'master'], true) || count((array) ($node['path'] ?? [])) > 2) {
            return true;
        }

        foreach ([$node['left'] ?? null, $node['right'] ?? null, $node['neg'] ?? null, ...(array) ($node['args'] ?? [])] as $child) {
            if (is_array($child) && self::prefilterOnly($child)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nachfilter: gültige Formel des Feldkontexts; im Namen einer Person ohne Zusammenfassungen und nur mit sichtbaren
     * Haupt-Datensätzen.
     *
     * @return array<string, mixed>
     *
     * @throws FormulaException
     */
    private function postFilter(CustomTable $table, string $text, bool $asPerson): array
    {
        try {
            $ast = $this->formulas->compile($text, $table->fields->keyBy('name')->all(), '', $table->name, allowToday: true)['ast'];
        } catch (FormulaException $e) {
            throw FormulaException::general(__('data.selection.errors.term', ['term' => $text, 'message' => $e->getMessage()]));
        }

        if (! $asPerson) {
            return $ast;
        }

        if (FormulaAnalyzer::aggregates($ast) !== []) {
            throw FormulaException::general(__('data.selection.errors.aggregate_person', ['term' => $text]));
        }

        foreach (FormulaAnalyzer::masters($ast) as $master) {
            $source = $this->lookup->byName((string) $master['table']);

            if ($source === null || ! DataAccess::current($source, 'view')) {
                throw FormulaException::general(__('data.selection.errors.hidden_table', ['table' => $source->label ?? $master['table']]));
            }
        }

        return $ast;
    }

    /**
     * Warum ein Glied Nachfilter ist, mit einer Umformung, wo es eine gibt.
     *
     * @param  array<string, mixed>  $term
     */
    private static function reason(array $term, FormulaException $notTranslatable): string
    {
        $text = Printer::print($term);

        if (str_contains($text, 'days_between(')) {
            return __('data.selection.hints.days_between');
        }

        return $notTranslatable->getMessage();
    }

    /**
     * Im Namen einer Person: Tabellen in Pfaden und exists() muss sie sehen dürfen (Tabellenrecht; die Zeilenrechte
     * darin setzt der Compiler).
     *
     * @param  array<string, mixed>  $tree
     *
     * @throws FormulaException
     */
    private function assertVisible(CustomTable $table, array $tree): void
    {
        foreach (self::tablesOf($tree) as $key) {
            [$kind, $id] = explode(':', $key);
            $other = $kind === 'path' ? $this->targetOf((int) $id) : $this->lookup->byId((int) $id);

            if ($other !== null && $other->id !== $table->id && ! DataAccess::current($other, 'view')) {
                throw FormulaException::general(__('data.selection.errors.hidden_table', ['table' => $other->label]));
            }
        }
    }

    /**
     * Verknüpfungen in Pfaden („path:<ID des Verknüpfungsfelds>“) und Kind-Tabellen in exists() („exists:<Tabellen-ID>“)
     * eines Baums.
     *
     * @param  array<string, mixed>  $node
     * @return array<string, string>
     */
    private static function tablesOf(array $node): array
    {
        $found = [];

        foreach ((array) ($node['path_ids'] ?? []) as $id) {
            $found['path:'.(int) $id] = 'path:'.(int) $id;
        }

        if (isset($node['exists'])) {
            $found['exists:'.(int) $node['exists']['table_id']] = 'exists:'.(int) $node['exists']['table_id'];
            $found += self::tablesOf((array) $node['exists']['cond']);
        }

        foreach (['left', 'right'] as $key) {
            if (isset($node[$key]) && is_array($node[$key])) {
                $found += self::tablesOf($node[$key]);
            }
        }

        foreach ((array) ($node['args'] ?? []) as $arg) {
            $found += is_array($arg) ? self::tablesOf($arg) : [];
        }

        return $found;
    }

    private function targetOf(int $relationId): ?CustomTable
    {
        $relation = CustomField::query()->find($relationId);

        return $relation === null ? null : $this->lookup->byName((string) ($relation->optionsArray()['table'] ?? ''));
    }
}
