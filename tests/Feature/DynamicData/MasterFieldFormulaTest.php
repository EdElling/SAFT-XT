<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaCheck;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Numbering\NumberCondition;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\WorkItem;
use App\Work\Types\RecomputeWork;
use App\Work\WorkService;

/**
 * Felder des Haupt-Datensatzes in berechneten Feldern (B-166 E1, FORMULA_SPEC Abschnitt 15): verknüpfung.feld lesen,
 * Prüfung, Nachführung bei Änderungen am Haupt-Datensatz (sofort bzw. als Arbeit) und Schema-Änderungen.
 */
class MasterFieldFormulaTest extends DynamicDataTestCase
{
    private CustomTable $kinds;

    private CustomTable $courses;

    private DynamicRecord $single;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kinds = $this->service()->createTable(['name' => 'kursarten', 'label' => 'Kursarten'], [
            ['name' => 'bezeichnung', 'label' => 'Bezeichnung', 'type' => 'string'],
            ['name' => 'tarif', 'label' => 'Tarif', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'form', 'label' => 'Form', 'type' => 'select', 'options' => ['options' => [['value' => 'Einzel'], ['value' => 'Gruppe']]]],
            ['name' => 'start', 'label' => 'Start', 'type' => 'date'],
        ]);
        $this->courses = $this->service()->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'bezeichnung', 'label' => 'Bezeichnung', 'type' => 'string'],
            ['name' => 'kursart', 'label' => 'Kursart', 'type' => 'relation', 'options' => ['table' => 'kursarten', 'display_field' => 'bezeichnung']],
            ['name' => 'lektionen', 'label' => 'Lektionen', 'type' => 'integer'],
        ]);
        $this->computed($this->courses, 'preis', 'kursart.tarif * lektionen');
        $this->computed($this->courses, 'einzel', "if(kursart.form = 'Einzel', 1, 0)", 'integer');
        $this->computed($this->courses, 'beginn', 'add_days(kursart.start, 7)', 'date');

        $this->single = DynamicRecord::forTableName('kursarten')->create(['bezeichnung' => 'Einzel 30', 'tarif' => 100, 'form' => 'Einzel', 'start' => '2026-08-17']);
    }

    private function computed(CustomTable $table, string $name, string $formula, string $result = 'decimal'): CustomField
    {
        return $this->service()->addField($table->fresh(), [
            'name' => $name, 'label' => ucfirst($name), 'type' => 'computed',
            'options' => ['result' => $result, 'precision' => 12, 'scale' => 2, 'formula' => $formula],
        ]);
    }

    private function course(array $values): DynamicRecord
    {
        return DynamicRecord::forTableName('kurse')->create(['bezeichnung' => 'Kurs', ...$values]);
    }

    private function fresh(DynamicRecord $record): DynamicRecord
    {
        return DynamicRecord::forTableName($record->definitionName())->newQuery()->withTrashed()->findOrFail($record->getKey());
    }

    private function check(CustomTable $table, string $formula, string $self = 'neu'): string
    {
        try {
            app(FormulaAnalyzer::class)->compile($formula, $table->fresh('fields')->fields->keyBy('name')->all(), $self, $table->name);
        } catch (FormulaException $e) {
            return $e->getMessage();
        }

        return 'ok';
    }

    public function test_fields_of_the_master_record_are_read_when_saving(): void
    {
        $course = $this->fresh($this->course(['kursart' => $this->single->id, 'lektionen' => 3]));
        $this->assertSame(['300.00', 1, '2026-08-24'], [$course->preis, $course->einzel, $course->beginn?->toDateString()]);

        // Leere Verknüpfung: leer bzw. der Vergleich nicht erfüllt.
        $empty = $this->fresh($this->course(['lektionen' => 3]));
        $this->assertSame([null, 0, null], [$empty->preis, $empty->einzel, $empty->beginn]);

        // Wechsel der Verknüpfung: der neue Haupt-Datensatz zählt.
        $group = DynamicRecord::forTableName('kursarten')->create(['bezeichnung' => 'Gruppe', 'tarif' => 40, 'form' => 'Gruppe']);
        $course->update(['kursart' => $group->id]);
        $this->assertSame(['120.00', 0, null], [$this->fresh($course)->preis, $this->fresh($course)->einzel, $this->fresh($course)->beginn]);

        // Die Prüfung nennt das Feld des Haupt-Datensatzes als Abhängigkeit, die Verknüpfung als eigenes Feld.
        $compiled = app(FormulaAnalyzer::class)->compile('kursart.tarif * lektionen', $this->courses->fresh('fields')->fields->keyBy('name')->all(), 'neu', 'kurse');
        $this->assertSame(['kursart', 'lektionen'], $compiled['fields']);
        $this->assertSame([['relation' => 'kursart', 'table' => 'kursarten', 'field' => 'tarif']], FormulaAnalyzer::masters($compiled['ast']));
    }

    public function test_changing_the_master_record_updates_the_records_reading_it(): void
    {
        $course = $this->course(['kursart' => $this->single->id, 'lektionen' => 2]);
        $trashed = $this->course(['kursart' => $this->single->id, 'lektionen' => 1]);
        $trashed->delete();
        $logged = Activity::query()->where('subject_type', $course->getMorphClass())->where('subject_id', $course->id)->count();

        $this->single->update(['tarif' => 110]);
        $this->assertSame('220.00', $this->fresh($course)->preis);
        $this->assertSame($logged + 1, Activity::query()->where('subject_type', $course->getMorphClass())->where('subject_id', $course->id)->count(), 'protokolliert wie Summen');

        // Im Papierkorb erst beim Wiederherstellen.
        $this->assertSame('100.00', $this->fresh($trashed)->preis);
        $this->fresh($trashed)->restore();
        $this->assertSame('110.00', $this->fresh($trashed)->preis);

        // Ein Feld, das keine Formel liest: keine Nachführung.
        $this->single->update(['bezeichnung' => 'Einzel 30 Minuten']);
        $this->assertSame($logged + 1, Activity::query()->where('subject_type', $course->getMorphClass())->where('subject_id', $course->id)->count());

        // Ein Haupt-Datensatz im Papierkorb liefert weiter seine Werte.
        $this->fresh($course)->delete();
        $this->fresh($trashed)->delete();
        $this->single->delete();
        $this->fresh($course)->restore();
        $this->assertSame('220.00', $this->fresh($course)->preis);
    }

    public function test_many_records_are_updated_as_work_after_the_commit(): void
    {
        config(['dynamic_data.follow_limit' => 1]);
        $first = $this->course(['kursart' => $this->single->id, 'lektionen' => 1]);
        $second = $this->course(['kursart' => $this->single->id, 'lektionen' => 2]);
        $other = $this->course(['lektionen' => 4]);
        $before = WorkItem::query()->max('id') ?? 0;

        $this->single->update(['tarif' => 80]);

        $item = WorkItem::query()->where('id', '>', $before)->where('type', RecomputeWork::KEY)->sole();
        // MySQL ordnet die Schlüssel in JSON-Spalten um: ohne Reihenfolge vergleichen.
        $this->assertEquals(['table' => 'kurse', 'via' => 'kursart', 'key' => $this->single->id], $item->parameters['filter']);
        $this->assertSame('100.00', $this->fresh($first)->preis, 'erst die Arbeit rechnet');

        $item = app(WorkService::class)->drive($item);
        $this->assertSame(['80.00', '160.00', null], [$this->fresh($first)->preis, $this->fresh($second)->preis, $this->fresh($other)->preis]);
        $this->assertSame(2, (int) $item->total);
    }

    public function test_several_levels_chain_over_computed_fields(): void
    {
        // Kursart → Kurs (preis liest kursart.tarif) → Anmeldung (betrag liest kurs.preis).
        $registrations = $this->service()->createTable(['name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'bezeichnung']],
            ['name' => 'rabatt', 'label' => 'Rabatt', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->computed($registrations, 'betrag', 'kurs.preis - coalesce(rabatt, 0)');
        $this->assertStringContainsString('nur über eine Verknüpfung', $this->check($registrations, 'kurs.kursart.tarif'));

        $course = $this->course(['kursart' => $this->single->id, 'lektionen' => 2]);
        $registration = DynamicRecord::forTableName('anmeldungen')->create(['kurs' => $course->id, 'rabatt' => 20]);
        $this->assertSame('180.00', $this->fresh($registration)->betrag);

        $this->single->update(['tarif' => 150]);
        $this->assertSame('280.00', $this->fresh($registration)->betrag);

        // Eine geänderte Formel rechnet auch die Tabellen nach, die Felder dieser Tabelle lesen.
        $this->service()->updateField($this->courses->fresh('fields')->fields->firstWhere('name', 'preis'), ['options' => ['result' => 'decimal', 'precision' => 12, 'scale' => 2, 'formula' => 'kursart.tarif * lektionen * 2']]);
        $this->assertSame('580.00', $this->fresh($registration)->betrag);
    }

    public function test_the_check_rejects_what_the_specification_excludes(): void
    {
        $this->service()->addField($this->kinds->fresh(), ['name' => 'leitung', 'label' => 'Leitung', 'type' => 'user']);
        $this->service()->addField($this->kinds->fresh(), ['name' => 'ober', 'label' => 'Ober', 'type' => 'relation', 'options' => ['table' => 'kursarten', 'display_field' => 'bezeichnung']]);
        $this->computed($this->kinds, 'doppelt', 'tarif * 2');

        foreach ([
            'kursart.preis' => 'Unbekanntes Feld „preis“ im Haupt-Datensatz von „kursart“.',
            'kursart.leitung = 1' => '„kursart.leitung“',
            'kursart.bezeichnung + 1' => 'kein Zahlenfeld',
            'sum(kursart.tarif)' => 'sum() fasst Kind-Datensätze zusammen',
            'kursart.tarif.x' => 'nur über eine Verknüpfung',
        ] as $formula => $message) {
            $this->assertStringContainsString($message, $this->check($this->courses, $formula), $formula);
        }

        // Baum: Felder des übergeordneten Datensatzes ja, berechnete nicht.
        $this->assertSame('ok', $this->check($this->kinds, 'ober.tarif'));
        $this->assertStringContainsString('keine berechneten Felder', $this->check($this->kinds, 'ober.doppelt'));
        $this->assertSame('ok', $this->check($this->courses, 'kursart.doppelt + 1'));

        // Heisst eine Verknüpfung wie eine Kind-Tabelle, ist der Pfad mehrdeutig.
        $this->service()->createTable(['name' => 'kursart', 'label' => 'Kursart-Notizen'], [
            ['name' => 'kurs', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'bezeichnung']],
            ['name' => 'tarif', 'label' => 'Tarif', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->assertStringContainsString('zugleich eine Verknüpfung und eine Kind-Tabelle', $this->check($this->courses, 'kursart.tarif'));
    }

    public function test_other_contexts_reject_master_fields_until_e2(): void
    {
        $courses = $this->courses->fresh('fields');

        try {
            BulkFormula::compile($courses, 'kursart.tarif * 2');
            $this->fail('Sammeländerung angenommen');
        } catch (FormulaException $e) {
            $this->assertStringContainsString('nur in berechneten Feldern', $e->getMessage());
        }

        $this->expectException(FormulaException::class);
        NumberCondition::compile("kursart.form = 'Einzel'", $courses->fields->keyBy('name')->all(), 'nummer', 'kurse');
    }

    public function test_cycles_across_tables_are_rejected(): void
    {
        $this->computed($this->kinds, 'umsatz', 'sum(kurse.lektionen)');

        try {
            $this->service()->updateField($this->courses->fresh('fields')->fields->firstWhere('name', 'lektionen'), ['type' => 'computed', 'options' => ['result' => 'integer', 'formula' => 'kursart.umsatz']]);
            $this->fail('Kreis angenommen');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('Kreisbezug über Tabellen', $e->getMessage());
        }

        $this->computed($this->courses, 'anteil', 'kursart.umsatz');

        try {
            $this->service()->updateField($this->kinds->fresh('fields')->fields->firstWhere('name', 'umsatz'), ['options' => ['result' => 'decimal', 'precision' => 12, 'scale' => 2, 'formula' => 'sum(kurse.anteil)']]);
            $this->fail('Kreis angenommen');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('kursarten.umsatz → kurse.anteil → kursarten.umsatz', $e->getMessage());
        }
    }

    public function test_schema_changes_follow_or_are_blocked(): void
    {
        $field = fn (CustomTable $table, string $name): CustomField => $table->fresh('fields')->fields->firstWhere('name', $name);

        $this->service()->updateField($field($this->kinds, 'tarif'), ['name' => 'tarif_semester']);
        $this->service()->updateField($field($this->courses, 'kursart'), ['name' => 'art']);
        $this->assertSame('art.tarif_semester * lektionen', $field($this->courses, 'preis')->optionsArray()['formula']);
        $this->assertSame('200.00', $this->fresh($this->course(['art' => $this->single->id, 'lektionen' => 2]))->preis);

        // Neue Bezeichnung und Optionen bleiben möglich (gesperrt ist nur ein anderer Werttyp).
        $this->service()->updateField($field($this->kinds, 'form'), ['label' => ['de' => 'Unterrichtsform'], 'options' => ['options' => [['value' => 'Einzel'], ['value' => 'Gruppe'], ['value' => 'Workshop']]]]);
        $this->service()->updateField($field($this->courses, 'art'), ['label' => ['de' => 'Art des Kurses']]);

        foreach ([
            'Feld des Haupt-Datensatzes löschen' => function () use ($field): void {
                $this->service()->updateField($field($this->kinds, 'tarif_semester'), ['is_active' => false]);
                $this->service()->dropField($field($this->kinds, 'tarif_semester'), 'tarif_semester');
            },
            'Feld des Haupt-Datensatzes zu Text' => fn () => $this->service()->updateField($field($this->kinds, 'start'), ['type' => 'string']),
            'Verknüpfung zu Zahl' => fn () => $this->service()->updateField($field($this->courses, 'art'), ['type' => 'integer', 'options' => []]),
            'Verknüpfung auf andere Tabelle' => fn () => $this->service()->updateField($field($this->courses, 'art'), ['options' => ['table' => 'kurse', 'display_field' => 'bezeichnung']]),
            'Verknüpfung löschen' => function () use ($field): void {
                $this->service()->updateField($field($this->courses, 'art'), ['is_active' => false]);
                $this->service()->dropField($field($this->courses, 'art'), 'art');
            },
        ] as $case => $change) {
            try {
                $change();
                $this->fail("Angenommen: {$case}");
            } catch (BusinessRuleException $e) {
                $this->assertMatchesRegularExpression('/„(kurse\.)?(preis|einzel|beginn)“/u', $e->getMessage(), $case);
            }
        }
    }

    public function test_assistant_check_knows_master_fields(): void
    {
        $problems = app(FormulaCheck::class)->problems(
            [['name' => 'netto', 'type' => 'computed', 'options' => ['result' => 'decimal', 'formula' => 'kursart.tarif * 0.9']]],
            $this->courses->fresh('fields')->fields,
            'kurse',
            null,
        );
        $this->assertSame([], $problems);

        $problems = app(FormulaCheck::class)->problems(
            [['name' => 'netto', 'type' => 'computed', 'options' => ['result' => 'decimal', 'formula' => 'kursart.gebuehr']]],
            $this->courses->fresh('fields')->fields,
            'kurse',
            null,
        );
        $this->assertCount(1, $problems);
    }
}
