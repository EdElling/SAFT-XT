<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\Processes\Rules\RuleFormat;
use PHPUnit\Framework\TestCase;

/**
 * Die Funktionsmatrix in docs/concept/FORMULA_SPEC.md (Abschnitt 2) ist der Vertrag: Jede Funktion, die der Code kennt,
 * steht dort mit den richtigen Kontexten, und was dort als geplant (◇) steht, gibt es im Code noch nicht. Wer eine
 * Funktion baut, trägt sie zuerst in die Spezifikation ein (Fundament 2, F4).
 */
class FormulaSpecTest extends TestCase
{
    private const string SPEC = __DIR__.'/../../docs/concept/FORMULA_SPEC.md';

    /**
     * Zeilen der Matrix: Name => [feld, auswertung, zeilenrecht, auswahl, regel: Zeichen, aggregat: bool].
     *
     * @return array<string, array{feld: string, auswertung: string, zeilenrecht: string, auswahl: string, regel: string, aggregat: bool}>
     */
    private function matrix(): array
    {
        $text = (string) file_get_contents(self::SPEC);
        preg_match('/^## 2\. Funktionsmatrix.*?(?=^## 3\.)/ms', $text, $section);
        $this->assertNotEmpty($section, 'Abschnitt 2 fehlt in FORMULA_SPEC.md.');

        $rows = [];

        foreach (explode("\n", $section[0]) as $line) {
            if (! str_starts_with($line, '| `')) {
                continue;
            }

            $cells = array_map('trim', explode('|', trim($line, '| ')));
            preg_match_all('/`([a-z_]+)`/', $cells[0], $names);

            foreach ($names[1] as $name) {
                $rows[$name.(str_contains($cells[0], '(Aggregat)') ? '#agg' : '')] = [
                    'feld' => $cells[2],
                    'auswertung' => $cells[3],
                    'zeilenrecht' => $cells[4],
                    'auswahl' => $cells[5],
                    'regel' => $cells[6],
                    'aggregat' => str_contains($cells[0], '(Aggregat)'),
                ];
            }
        }

        return $rows;
    }

    public function test_every_known_function_is_specified_with_its_contexts(): void
    {
        $matrix = $this->matrix();

        foreach (array_keys(FormulaAnalyzer::FUNCTIONS) as $name) {
            $this->assertArrayHasKey($name, $matrix, "Funktion {$name} fehlt in der Matrix.");
            $this->assertSame('✔', $matrix[$name]['feld'], "{$name} muss im Feldkontext erlaubt sein.");
            $this->assertSame('✔', $matrix[$name]['auswertung'], "{$name} steht in FormulaAnalyzer::FUNCTIONS und gilt damit auch für Auswertungen.");
        }

        foreach ([...FormulaAnalyzer::TEXT_FUNCTIONS, 'if', 'and', 'or'] as $name) {
            $this->assertArrayHasKey($name, $matrix, "Schlüsselwort {$name} fehlt in der Matrix.");
            $this->assertSame('✔', $matrix[$name]['feld'], "{$name} muss im Feldkontext erlaubt sein.");
            $this->assertSame('–', $matrix[$name]['auswertung'], "{$name} gibt es in Auswertungen nicht (ReportExpression kennt nur FUNCTIONS).");
        }

        // Datumsfunktionen (B-184): today() im Feldkontext nur in der Sammeländerung („✔ nur Sammeländerung“).
        foreach (array_keys(FormulaAnalyzer::DATE_FUNCTIONS) as $name) {
            $this->assertArrayHasKey($name, $matrix, "Datumsfunktion {$name} fehlt in der Matrix.");
            $this->assertStringStartsWith('✔', $matrix[$name]['feld'], "{$name} muss im Feldkontext erlaubt sein.");
            $this->assertSame('✔', $matrix[$name]['auswertung'], "{$name} kennt ReportExpression.");
        }

        foreach (FormulaAnalyzer::AGGREGATES as $name) {
            $this->assertArrayHasKey($name.'#agg', $matrix, "Aggregat {$name} fehlt in der Matrix.");
            $this->assertSame(['✔', '–', '–'], [$matrix[$name.'#agg']['feld'], $matrix[$name.'#agg']['auswertung'], $matrix[$name.'#agg']['zeilenrecht']], "Aggregat {$name}: nur Feldkontext.");
        }
    }

    /** Kontext Zeilenrecht (B-020 Z2a): genau die Funktionen des RowFilterAnalyzer, dazu Vergleiche und and/or. */
    public function test_the_row_access_context_matches_the_row_filter_analyzer(): void
    {
        $matrix = $this->matrix();
        $allowed = [...array_keys(RowFilterAnalyzer::FUNCTIONS), 'and', 'or'];

        foreach ($matrix as $key => $row) {
            $name = explode('#', $key)[0];
            $expected = match (true) {
                $row['aggregat'] => '–',
                in_array($name, $allowed, true) => '✔',
                in_array($name, RowFilterAnalyzer::RESERVED, true) => '◇',
                default => '–',
            };

            $this->assertSame($expected, $row['zeilenrecht'], "{$name}: Spalte Zeilenrecht stimmt nicht mit RowFilterAnalyzer überein.");
        }

        foreach ([...$allowed, ...RowFilterAnalyzer::RESERVED] as $name) {
            $this->assertArrayHasKey($name, $matrix, "{$name} fehlt in der Matrix.");
        }
    }

    /**
     * Kontext Auswahl (B-142 P1a.1, Abschnitt 16): die Funktionen des Feldkontexts mit today() und now(), dazu die
     * Bausteine, die es nur im Vorfilter gibt; Aggregate nur ohne Person, kein master().
     */
    public function test_the_selection_context_matches_the_selection_analyzer(): void
    {
        $matrix = $this->matrix();

        foreach ($matrix as $key => $row) {
            $name = explode('#', $key)[0];
            $expected = match (true) {
                $row['aggregat'] => '✔ ohne Person',
                in_array($name, SelectionAnalyzer::PREFILTER_ONLY, true) => '✔',
                str_starts_with($row['feld'], '✔') => '✔',
                default => '–',
            };

            $this->assertSame($expected, $row['auswahl'], "{$name}: Spalte Auswahl stimmt nicht mit SelectionAnalyzer überein.");
        }
    }

    /**
     * Kontext Regel (B-142 P2.1, Abschnitt 18): der Feldkontext mit today() und now(), dazu die Funktionen, die
     * RuleScope vor dem Übersetzen durch feste Werte ersetzt; nicht exists, notexists, master, me und within.
     */
    public function test_the_rule_context_matches_the_rule_scope(): void
    {
        foreach ($this->matrix() as $key => $row) {
            $name = explode('#', $key)[0];
            $expected = match (true) {
                isset(RuleFormat::FUNCTIONS[$name]) => '✔',
                $row['aggregat'] => '✔',
                str_starts_with($row['feld'], '✔') => '✔',
                default => '–',
            };

            $this->assertSame($expected, $row['regel'], "{$name}: Spalte Regel stimmt nicht mit RuleScope überein.");
        }

        foreach (array_keys(RuleFormat::FUNCTIONS) as $name) {
            $this->assertArrayHasKey($name, $this->matrix(), "Regelfunktion {$name} fehlt in der Matrix.");
        }
    }

    public function test_every_specified_function_exists_and_planned_ones_do_not(): void
    {
        $formula = [...array_keys(FormulaAnalyzer::FUNCTIONS), ...array_keys(FormulaAnalyzer::DATE_FUNCTIONS), ...FormulaAnalyzer::TEXT_FUNCTIONS, 'if', 'and', 'or'];
        $known = [...$formula, ...array_keys(RowFilterAnalyzer::FUNCTIONS)];

        foreach ($this->matrix() as $key => $row) {
            $name = explode('#', $key)[0];

            if ($row['aggregat']) {
                $this->assertContains($name, FormulaAnalyzer::AGGREGATES, "Aggregat {$name} steht in der Matrix, aber nicht in FormulaAnalyzer::AGGREGATES.");

                continue;
            }

            // Geplant je Kontext: Feld und Auswertung kennt der FormulaAnalyzer, Zeilenrecht der RowFilterAnalyzer.
            if (in_array('◇', [$row['feld'], $row['auswertung']], true)) {
                $this->assertNotContains($name, $formula, "{$name} ist in der Matrix als geplant markiert, existiert aber schon – Matrix nachführen.");
            }

            if ($row['zeilenrecht'] === '◇') {
                $this->assertArrayNotHasKey($name, RowFilterAnalyzer::FUNCTIONS, "{$name} ist im Zeilenrecht als geplant markiert, existiert dort aber schon.");
            }

            if (! str_starts_with($row['feld'], '✔') && ! str_starts_with($row['auswertung'], '✔') && $row['zeilenrecht'] !== '✔') {
                continue;
            }

            $this->assertContains($name, $known, "{$name} steht in der Matrix, aber der Code kennt es nicht.");
        }
    }

    /**
     * Formeleditor (B-209): Er bietet je Stelle genau die Funktionen an, die die Matrix in der Spalte *Feld* erlaubt –
     * „✔ nur Sammeländerung“ nur dort, Aggregate nicht in der Bedingung eines Nummernkreises (Abschnitt 1).
     */
    public function test_the_formula_editor_offers_the_functions_of_the_matrix_per_context(): void
    {
        $matrix = $this->matrix();
        $operators = ['+', '-', '*', '/', '=', '<>', '<', '<=', '>', '>=', 'and', 'or'];
        $expected = static fn (bool $bulk, bool $aggregates): array => array_values(array_unique(array_merge(...array_map(
            static fn (string $key, array $row): array => match (true) {
                in_array(explode('#', $key)[0], $operators, true) => [],
                $row['aggregat'] => $aggregates && $row['feld'] === '✔' ? [explode('#', $key)[0]] : [],
                $row['feld'] === '✔', $bulk && $row['feld'] === '✔ nur Sammeländerung' => [explode('#', $key)[0]],
                default => [],
            },
            array_keys($matrix),
            $matrix,
        ))));

        foreach ([
            [FormulaContextKind::Field, false, true],
            [FormulaContextKind::BulkChange, true, true],
            [FormulaContextKind::Condition, false, false],
        ] as [$kind, $bulk, $aggregates]) {
            $offered = $kind->functions();
            $wanted = $expected($bulk, $aggregates);
            sort($offered);
            sort($wanted);
            $this->assertSame($wanted, $offered, "Kontext {$kind->value}: Funktionen im Formeleditor stimmen nicht mit der Matrix überein.");
        }

        // Auswertungen und Zeilenrecht (B-209 E2): die Spalten Auswertung bzw. Zeilenrecht; eine Kennzahl aus Werten
        // rechnet nur mit Zahlen, ohne Datumsfunktionen (Abschnitt 1).
        $column = static fn (string $name): array => array_values(array_filter(array_map(
            static fn (string $key, array $row): ?string => ! $row['aggregat'] && $row[$name] === '✔' && ! in_array(explode('#', $key)[0], $operators, true) ? explode('#', $key)[0] : null,
            array_keys($matrix),
            $matrix,
        )));

        foreach ([
            [FormulaContextKind::Report, $column('auswertung')],
            [FormulaContextKind::ReportCalc, array_values(array_diff($column('auswertung'), array_keys(FormulaAnalyzer::DATE_FUNCTIONS)))],
            [FormulaContextKind::RowAccess, $column('zeilenrecht')],
            [FormulaContextKind::Selection, $column('auswahl')],
            // Regel (P2.3): Spalte Regel samt Aggregaten (min und max einmal).
            [FormulaContextKind::Rule, array_values(array_unique([...$column('regel'), ...array_map(
                static fn (string $key): string => explode('#', $key)[0],
                array_keys(array_filter($matrix, static fn (array $row): bool => $row['aggregat'] && $row['regel'] === '✔')),
            )]))],
        ] as [$kind, $wanted]) {
            $offered = $kind->functions();
            sort($offered);
            sort($wanted);
            $this->assertSame($wanted, $offered, "Kontext {$kind->value}: Funktionen im Formeleditor stimmen nicht mit der Matrix überein.");
        }
    }
}
