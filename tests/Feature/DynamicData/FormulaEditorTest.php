<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Filament\Resources\CustomTables\RelationManagers\CustomFieldsRelationManager;
use App\Models\CustomTable;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/** Formeleditor (B-209 E1): Dialog an der Formel eines berechneten Felds und der Sammeländerung mit Bausteinen, Prüfung und Beispiel. */
class FormulaEditorTest extends DynamicDataTestCase
{
    private CustomTable $enrolments;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin());
        $this->service()->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'preis', 'label' => 'Preis', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->enrolments = $this->service()->createTable(['name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string', 'is_required' => true],
            ['name' => 'kurs_id', 'label' => 'Kurs', 'type' => 'relation', 'options' => ['table' => 'kurse', 'display_field' => 'titel']],
            ['name' => 'tarif', 'label' => 'Tarif', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
    }

    public function test_bulk_formula_editor_offers_blocks_checks_and_shows_an_example(): void
    {
        $course = app(RecordWriter::class)->create(CustomTable::query()->where('name', 'kurse')->firstOrFail(), ['titel' => 'Gitarre', 'preis' => '200.00'], WriteOptions::seed());
        $id = app(RecordWriter::class)->create($this->enrolments, ['name' => 'Anna', 'kurs_id' => $course->getKey(), 'tarif' => '100.00'], WriteOptions::seed())->getKey();
        $bulk = TestAction::make('bulkEdit')->table()->bulk();
        $editor = TestAction::make('formulaEditor')->schemaComponent('changes.tarif.formula', schema: 'mountedActionSchema0');

        Livewire::test(DynamicDataPage::class, ['table' => 'anmeldungen'])
            ->selectTableRecords([$id])
            ->mountAction($bulk)
            ->fillForm(['changes' => ['tarif' => ['on' => true, 'op' => 'formula', 'formula' => 'tarif']]])
            ->mountAction($editor)
            ->assertMountedActionModalSee('Formel bearbeiten – neuer Wert für „Tarif“')
            ->assertMountedActionModalSee('kurs_id.preis')
            ->assertMountedActionModalSeeHtml('data-formula-block="today()"')
            ->fillForm(['formula' => 'kurs_id.preis * 1.1'])
            ->assertMountedActionModalSee('Formel in Ordnung.')
            ->assertMountedActionModalSee("Beispiel, Datensatz {$id}: 100,00 → 220,00")
            ->fillForm(['formula' => 'kurs_id.preis *'])
            ->assertMountedActionModalSee('✖')
            ->fillForm(['formula' => 'kurs_id.preis * 2'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSchemaStateSet(['changes.tarif.formula' => 'kurs_id.preis * 2'], 'mountedActionSchema0');
    }

    public function test_computed_field_formula_editor_offers_the_field_context_and_adapts_the_result(): void
    {
        $this->service()->addField($this->enrolments->fresh(), ['name' => 'frist', 'label' => 'Frist', 'type' => 'date']);
        $this->service()->addField($this->enrolments->fresh(), [
            'name' => 'doppelt', 'label' => 'Doppelt', 'type' => 'computed',
            'options' => ['result' => 'decimal', 'precision' => 12, 'scale' => 2, 'formula' => 'tarif * 2'],
        ]);
        $edit = TestAction::make(EditAction::class)->table($this->enrolments->fields()->where('name', 'doppelt')->sole());
        $editor = TestAction::make('formulaEditor')->schemaComponent('options.formula', schema: 'mountedActionSchema0');

        Livewire::test(CustomFieldsRelationManager::class, ['ownerRecord' => $this->enrolments->fresh(), 'pageClass' => EditCustomTable::class])
            ->mountAction($edit)
            ->mountAction($editor)
            ->assertMountedActionModalSee('Formel bearbeiten – Feld „Doppelt“')
            ->assertMountedActionModalSee('Preis (kurs_id.preis)')
            ->assertMountedActionModalSeeHtml('data-formula-block="days_between("')
            // today() und now() nur in der Sammeländerung; das eigene Feld nicht (Kreis).
            ->assertMountedActionModalDontSeeHtml('data-formula-block="today()"')
            ->assertMountedActionModalDontSeeHtml('data-formula-block="doppelt"')
            ->assertMountedActionModalSee('Formel in Ordnung – hängt ab von: tarif')
            ->fillForm(['formula' => 'doppelt + 1'])
            ->assertMountedActionModalSeeHtml('data-formula-check="error"')
            // Ein Datum als Ergebnis ist in Ordnung: die Ergebnisart passt sich beim Übernehmen an (B-167).
            ->fillForm(['formula' => 'add_days(frist, 7)'])
            ->assertMountedActionModalSee('Ergebnis: ein Datum')
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSchemaStateSet(['options.formula' => 'add_days(frist, 7)', 'options.result' => 'date'], 'mountedActionSchema0');
    }

    public function test_bulk_formula_editor_leaves_out_master_fields_the_same_change_changes(): void
    {
        // Verknüpfung auf die eigene Tabelle (Nr. 45): ein Feld, das dieselbe Sammeländerung ändert, ist nicht lesbar.
        $this->service()->addField($this->enrolments->fresh(), ['name' => 'vorgaenger', 'label' => 'Vorgänger', 'type' => 'relation', 'options' => ['table' => 'anmeldungen', 'display_field' => 'name']]);
        $id = app(RecordWriter::class)->create($this->enrolments->fresh('fields'), ['name' => 'Anna', 'tarif' => '100.00'], WriteOptions::seed())->getKey();
        $bulk = TestAction::make('bulkEdit')->table()->bulk();
        $editor = TestAction::make('formulaEditor')->schemaComponent('changes.tarif.formula', schema: 'mountedActionSchema0');

        Livewire::test(DynamicDataPage::class, ['table' => 'anmeldungen'])
            ->selectTableRecords([$id])
            ->mountAction($bulk)
            ->fillForm(['changes' => ['tarif' => ['on' => true, 'op' => 'formula', 'formula' => '']]])
            ->mountAction($editor)
            // Das eigene Feld ist der bisherige Wert und wird angeboten.
            ->assertMountedActionModalSeeHtml('data-formula-block="tarif"')
            ->assertMountedActionModalDontSeeHtml('data-formula-block="vorgaenger.tarif"')
            ->assertMountedActionModalSeeHtml('data-formula-block="vorgaenger.name"')
            ->fillForm(['formula' => 'vorgaenger.tarif'])
            ->assertMountedActionModalSeeHtml('data-formula-check="error"');
    }
}
