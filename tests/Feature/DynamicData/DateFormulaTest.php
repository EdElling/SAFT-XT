<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Numbering\NumberCondition;
use App\DynamicData\Numbering\NumberPattern;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Filament\Resources\CustomTables\RelationManagers\CustomFieldsRelationManager;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * Datumsfunktionen in Formeln (B-184, FORMULA_SPEC Abschnitt 14): days_between überall, today() nur ohne gespeichertes
 * Ergebnis; Formeln mit Ergebnis Datum, add_days und min/max über Datumsfelder (B-167).
 */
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
            'today() + 1' => 'Zeichen 1: Mit einem Datum rechnet add_days(datum, tage), z. B. add_days(start, 5); für die Tage zwischen zwei Daten days_between(a, b).',
            'round(today())' => 'Zeichen 7: Hier steht ein Datum, erwartet wird eine Zahl. Für eine Anzahl Tage days_between(a, b).',
            'days_between(budget, today())' => 'Zeichen 14: „budget“ ist kein Datum. Erwartet wird ein Datums- oder Datum-und-Uhrzeit-Feld.',
            "days_between(start, '2026-02-30')" => "Zeichen 21: „2026-02-30“ ist kein gültiges Datum. Schreibweise: 'JJJJ-MM-TT', z. B. '2026-12-31'.",
            'days_between(start, 5)' => "Zeichen 21: days_between() erwartet ein Datum: ein Datumsfeld, today(), add_days() oder 'JJJJ-MM-TT'.",
            'days_between(start)' => 'Zeichen 1: Falsche Anzahl Werte für days_between().',
            'start + 1' => 'Zeichen 1: Mit einem Datum rechnet add_days(datum, tage), z. B. add_days(start, 5); für die Tage zwischen zwei Daten days_between(a, b).',
            'start * 2' => 'Zeichen 1: „start“ ist kein Zahlenfeld.',
            'days_between(einsaetze.von, start)' => 'Zeichen 14: „einsaetze.von“ ist ein Feld einer Kind-Tabelle und hat viele Werte: in days_between() nur innerhalb einer Zusammenfassung, z. B. sum(days_between(tabelle.von, tabelle.bis)).',
            'days_between(start, start + 5)' => 'Zeichen 21: Mit einem Datum rechnet add_days(datum, tage), z. B. add_days(start, 5); für die Tage zwischen zwei Daten days_between(a, b).',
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

        $this->assertSame(['call' => 'days_between', 'args' => [['field' => 'start', 'type' => 'date'], ['str' => '2026-03-01', 'type' => 'date']]], $ast, 'Das Datum vom Start der Sammeländerung, nicht die Uhr.');
    }

    /** @return CustomTable Kind-Tabelle „einsaetze“ mit Verknüpfung auf „projekte“ */
    private function assignments(): CustomTable
    {
        return $this->service()->createTable(['name' => 'einsaetze', 'label' => 'Einsätze'], [
            ['name' => 'projekt_id', 'label' => 'Projekt', 'type' => 'relation', 'options' => ['table' => 'projekte', 'display_field' => 'name']],
            ['name' => 'von', 'label' => 'Von', 'type' => 'date'],
            ['name' => 'bis', 'label' => 'Bis', 'type' => 'date'],
        ]);
    }

    /** B-167: berechnete Felder mit Ergebnis Datum bzw. Datum und Uhrzeit, gespeichert und nachgeführt. */
    public function test_computed_fields_with_a_date_result_follow_their_sources(): void
    {
        $this->service()->addField($this->projects->fresh(), ['name' => 'faellig', 'label' => 'Fällig', 'type' => 'computed', 'options' => ['result' => 'date', 'formula' => 'add_days(start, 30)']]);
        $this->service()->addField($this->projects->fresh(), ['name' => 'abbau', 'label' => 'Abbau', 'type' => 'computed', 'options' => ['result' => 'datetime', 'formula' => 'add_days(ende, 1)']]);
        $this->service()->addField($this->projects->fresh(), ['name' => 'frist', 'label' => 'Frist', 'type' => 'computed', 'options' => ['result' => 'datetime', 'formula' => "coalesce(faellig, '2099-12-31')"]]);

        $record = DynamicRecord::forTable($this->projects->fresh('fields'))->create(['name' => 'A', 'start' => '2026-03-28', 'ende' => '2026-03-28 22:00:00']);
        $fresh = $record->fresh();
        $this->assertSame('2026-04-27', $fresh->faellig?->toDateString());
        $this->assertSame('2026-03-29 22:00:00', $fresh->abbau?->format('Y-m-d H:i:s'), 'Die Uhrzeit bleibt.');
        $this->assertSame('2026-04-27 00:00:00', $fresh->frist?->format('Y-m-d H:i:s'), 'Ein Datum in Datum und Uhrzeit ist 00:00.');

        $record->update(['start' => null]);
        $fresh = $record->fresh();
        $this->assertNull($fresh->faellig);
        $this->assertSame('2099-12-31', $fresh->frist?->toDateString(), 'Leer ersetzt coalesce.');
    }

    /** B-167 (Anwendungsfall aus #69): erste und letzte Lektion, Dauer vom ersten bis zum letzten Kind-Datensatz. */
    public function test_min_and_max_over_child_dates_give_dates(): void
    {
        $assignments = $this->assignments();
        $this->service()->addField($this->projects->fresh(), ['name' => 'erster', 'label' => 'Erster Einsatz', 'type' => 'computed', 'options' => ['result' => 'date', 'formula' => 'min(einsaetze.von)']]);
        $this->service()->addField($this->projects->fresh(), ['name' => 'spanne', 'label' => 'Spanne', 'type' => 'computed', 'options' => ['result' => 'integer', 'formula' => 'days_between(min(einsaetze.von), max(einsaetze.von)) + 1']]);
        $this->service()->addField($this->projects->fresh(), ['name' => 'letztes_ende', 'label' => 'Letztes Ende', 'type' => 'computed', 'options' => ['result' => 'date', 'formula' => 'max(add_days(einsaetze.von, 2))']]);
        // Eine Zusammenfassung in einem Vergleich liest die Kind-Datensätze, nicht ein gleichnamiges Feld des Datensatzes.
        $this->service()->addField($this->projects->fresh(), ['name' => 'spaet', 'label' => 'Spät', 'type' => 'computed', 'options' => ['result' => 'integer', 'formula' => "max(einsaetze.von) > '2026-03-15'"]]);
        $project = DynamicRecord::forTable($this->projects->fresh('fields'))->create(['name' => 'A']);
        $this->assertNull($project->fresh()->erster, 'Ohne Kinder leer.');
        $this->assertNull($project->fresh()->spanne);

        foreach (['2026-03-10', '2026-03-01', null, '2026-03-20'] as $from) {
            DynamicRecord::forTable($assignments->fresh('fields'))->create(['projekt_id' => $project->getKey(), 'von' => $from]);
        }

        $fresh = $project->fresh();
        $this->assertSame('2026-03-01', $fresh->erster?->toDateString());
        $this->assertSame(20, $fresh->spanne, 'Vom 1. bis zum 20. März; ein Einsatz ohne Datum zählt nicht.');
        $this->assertSame('2026-03-22', $fresh->letztes_ende?->toDateString(), 'Ausdruck je Kind-Datensatz, dann das späteste Datum.');
        $this->assertSame(1, $fresh->spaet);

        try {
            app(FormulaAnalyzer::class)->compile('sum(einsaetze.von)', $this->projects->fresh('fields')->fields->keyBy('name')->all(), '', 'projekte');
            $this->fail('sum über Datum angenommen');
        } catch (FormulaException $e) {
            $this->assertSame('Zeichen 1: sum() geht nicht über Datumswerte; über ein Datum gehen min() und max().', $e->getMessage());
        }
    }

    /** B-167: Ergebnisart und Formel müssen zusammenpassen; ein Wechsel zwischen Zahl und Datum legt die Spalte neu an. */
    public function test_the_result_type_fits_the_formula_and_can_change_with_values(): void
    {
        foreach ([
            ['options' => ['result' => 'decimal', 'formula' => 'add_days(start, 1)'], 'message' => 'Die Formel ergibt ein Datum, erwartet wird eine Zahl.'],
            ['options' => ['result' => 'date', 'formula' => 'budget * 2'], 'message' => 'Die Formel ergibt eine Zahl, erwartet wird ein Datum.'],
            ['options' => ['result' => 'date', 'formula' => 'add_days(ende, 1)'], 'message' => 'Die Formel ergibt Datum und Uhrzeit, erwartet wird ein Datum.'],
            ['options' => ['result' => 'datetime', 'formula' => 'now()'], 'message' => 'now() ist hier nicht möglich'],
            ['options' => ['result' => 'date', 'formula' => 'coalesce(start, 0)'], 'message' => 'coalesce() mischt Zahlen und Datumswerte'],
        ] as $case) {
            try {
                $this->service()->addField($this->projects->fresh(), ['name' => 'x', 'label' => 'X', 'type' => 'computed', 'options' => $case['options']]);
                $this->fail('Angenommen: '.$case['options']['formula']);
            } catch (BusinessRuleException $e) {
                $this->assertStringContainsString($case['message'], $e->getMessage(), $case['options']['formula']);
            }
        }

        $record = DynamicRecord::forTable($this->projects->fresh('fields'))->create(['name' => 'A', 'start' => '2026-03-10', 'ende' => '2026-03-12 08:00:00']);
        $this->assertSame('3.00', (string) $record->fresh()->dauer);

        $dauer = $this->projects->fresh('fields')->fields->firstWhere('name', 'dauer');
        $this->service()->updateField($dauer, ['options' => ['result' => 'date', 'formula' => 'add_days(start, days_between(start, ende))']]);
        $this->assertSame('2026-03-12', $record->fresh()->dauer?->toDateString(), 'Spalte neu angelegt und neu gerechnet.');

        $this->service()->updateField($dauer->fresh(), ['options' => ['result' => 'integer', 'formula' => 'days_between(start, ende)']]);
        $this->assertSame(2, $record->fresh()->dauer);
    }

    /** B-167: Ergibt die Formel ein Datum, stellt das Formular die Ergebnisart um; „in Ordnung“ nur, wenn sie passt. */
    public function test_the_field_form_follows_the_type_of_the_formula(): void
    {
        $this->actingAs($this->superAdmin());
        $dauer = $this->projects->fresh('fields')->fields->firstWhere('name', 'dauer');

        Livewire::test(CustomFieldsRelationManager::class, ['ownerRecord' => $this->projects->fresh(), 'pageClass' => EditCustomTable::class])
            ->mountAction(TestAction::make('edit')->table($dauer))
            ->fillForm(['options.formula' => 'add_days(start, 5)'])
            ->assertSchemaStateSet(['options.result' => 'date'], 'mountedActionSchema0')
            ->assertHasNoFormErrors(['options.formula'])
            // Von Hand eine unpassende Ergebnisart: die Formel wird sofort neu geprüft.
            ->fillForm(['options.result' => 'decimal'])
            ->assertHasFormErrors(['options.formula'])
            ->fillForm(['options.result' => 'date'])
            ->assertHasNoFormErrors(['options.formula'])
            ->fillForm(['options.formula' => 'days_between(start, ende)'])
            ->assertSchemaStateSet(['options.result' => 'decimal'], 'mountedActionSchema0')
            ->assertHasNoFormErrors(['options.formula']);
    }
}
