<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Numbering\NumberCondition;
use App\DynamicData\Numbering\NumberPattern;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;

/** Datumsfunktionen in Formeln (B-184, FORMULA_SPEC Abschnitt 14): days_between überall, today() nur ohne gespeichertes Ergebnis. */
class DateFormulaTest extends DynamicDataTestCase
{
    private CustomTable $projects;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->projects = $this->service()->createTable(['name' => 'projekte', 'label' => 'Projekte'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'start', 'label' => 'Start', 'type' => 'date'],
            ['name' => 'ende', 'label' => 'Ende', 'type' => 'datetime'],
            ['name' => 'budget', 'label' => 'Budget', 'type' => 'decimal'],
            ['name' => 'dauer', 'label' => 'Dauer', 'type' => 'computed', 'options' => ['formula' => 'days_between(start, ende) + 1']],
        ]);
    }

    public function test_computed_field_counts_calendar_days_and_follows_changes(): void
    {
        $record = DynamicRecord::forTable($this->projects->fresh('fields'))->create(['name' => 'A', 'start' => '2026-03-28', 'ende' => '2026-03-30 08:00:00']);
        $this->assertSame('3.00', (string) $record->fresh()->dauer, 'Drei Kalendertage, die Sommerzeit zählt nicht.');

        $record->update(['ende' => null]);
        $this->assertNull($record->fresh()->dauer, 'Leer, sobald ein Datum fehlt.');
    }

    public function test_days_of_child_records_are_summed(): void
    {
        $assignments = $this->service()->createTable(['name' => 'einsaetze', 'label' => 'Einsätze'], [
            ['name' => 'projekt_id', 'label' => 'Projekt', 'type' => 'relation', 'options' => ['table' => 'projekte', 'display_field' => 'name']],
            ['name' => 'von', 'label' => 'Von', 'type' => 'date'],
            ['name' => 'bis', 'label' => 'Bis', 'type' => 'date'],
        ]);
        $this->service()->addField($this->projects->fresh(), ['name' => 'einsatztage', 'label' => 'Einsatztage', 'type' => 'computed', 'options' => ['formula' => 'sum(days_between(einsaetze.von, einsaetze.bis) + 1)']]);
        $project = DynamicRecord::forTable($this->projects->fresh('fields'))->create(['name' => 'A']);

        foreach ([['2026-03-01', '2026-03-03'], ['2026-03-10', '2026-03-10'], ['2026-03-20', null]] as [$from, $until]) {
            DynamicRecord::forTable($assignments->fresh('fields'))->create(['projekt_id' => $project->getKey(), 'von' => $from, 'bis' => $until]);
        }

        $this->assertSame('4.00', (string) $project->fresh()->einsatztage, '3 + 1 Tage; ein Einsatz ohne Ende zählt nicht.');
    }

    public function test_today_is_rejected_where_the_value_is_stored(): void
    {
        foreach ([
            ['name' => 'tage', 'label' => 'Tage', 'type' => 'computed', 'options' => ['formula' => 'days_between(start, today())']],
            ['name' => 'nr', 'label' => 'Nr', 'type' => 'number', 'options' => [NumberPattern::PATTERN => 'P-{000}', NumberCondition::OPTION => 'start < today()']],
        ] as $field) {
            try {
                $this->service()->addField($this->projects->fresh(), $field);
                $this->fail('Angenommen: '.$field['name']);
            } catch (BusinessRuleException $e) {
                $this->assertStringContainsString('today() ist hier nicht möglich', $e->getMessage(), $field['name']);
            }
        }
    }

    public function test_date_arguments_and_the_place_of_today_are_checked(): void
    {
        $fields = $this->projects->fresh('fields')->fields->keyBy('name')->all();
        $analyzer = app(FormulaAnalyzer::class);

        foreach ([
            'today()' => 'Zeichen 1: today() steht nur in days_between() oder in einem Vergleich, z. B. termin < today().',
            'today() + 1' => 'Zeichen 1: today() steht nur in days_between() oder in einem Vergleich, z. B. termin < today().',
            'days_between(budget, today())' => 'Zeichen 14: „budget“ ist kein Datum. days_between() braucht ein Datums- oder Datum-und-Uhrzeit-Feld.',
            "days_between(start, '2026-02-30')" => "Zeichen 21: „2026-02-30“ ist kein gültiges Datum. Schreibweise: 'JJJJ-MM-TT', z. B. '2026-12-31'.",
            'days_between(start, 5)' => "Zeichen 21: days_between() erwartet ein Datum: ein Datumsfeld, today() oder 'JJJJ-MM-TT'.",
            'days_between(start)' => 'Zeichen 1: Falsche Anzahl Werte für days_between().',
            'start + 1' => 'Zeichen 1: „start“ ist kein Zahlenfeld.',
            'days_between(einsaetze.von, start)' => 'Zeichen 14: „einsaetze.von“ ist ein Feld einer Kind-Tabelle und hat viele Werte: in days_between() nur innerhalb einer Zusammenfassung, z. B. sum(days_between(tabelle.von, tabelle.bis)).',
            'days_between(start, start + 5)' => 'Zeichen 21: Mit einem Datum rechnen (z. B. + 5 Tage) geht erst mit add_days(); für die Tage zwischen zwei Daten days_between(a, b).',
        ] as $formula => $message) {
            try {
                $analyzer->compile($formula, $fields, '', 'projekte', allowToday: true);
                $this->fail("Angenommen: {$formula}");
            } catch (FormulaException $e) {
                $this->assertSame($message, $e->getMessage(), $formula);
            }
        }

        $this->assertSame(['start'], $analyzer->compile('if(start < today(), days_between(start, today()), 0)', $fields, '', 'projekte', allowToday: true)['fields']);
    }

    public function test_bulk_formula_sets_today_once(): void
    {
        $this->travelTo(now()->setDate(2026, 3, 15));
        $ast = BulkFormula::compile($this->projects->fresh('fields'), 'days_between(start, today())', '2026-03-01');

        $this->assertSame(['call' => 'days_between', 'args' => [['field' => 'start'], ['str' => '2026-03-01']]], $ast, 'Das Datum vom Start der Sammeländerung, nicht die Uhr.');
    }
}
