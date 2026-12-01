<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Write\RecordWriter;
use App\Filament\Pages\DynamicDataPage;
use App\Livewire\DynamicDetailTable;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\RestrictsRows;

/**
 * Knöpfe je Zeile (B-020 Z3b, ROW_ACCESS.md §6): Bearbeiten, Löschen und Wiederherstellen nur bei Datensätzen, die die
 * Person ändern bzw. löschen darf (*sehen* ∧ *ändern* je Rolle mit dem Recht), in Liste, Detail-Popup und
 * Detailtabelle; eine Abfrage je Seite, keine ohne Einschränkung *ändern*. Die Person sieht Kunden der Region Ost und
 * darf nur solche der Stufe 1 ändern.
 */
class RowAccessButtonsTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private CustomTable $kunden;

    /** @var array<string, DynamicRecord> */
    private array $kunde = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
        ]);
        $bestellungen = $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
            ['name' => 'offen', 'label' => 'Offen', 'type' => 'boolean'],
        ]);
        $this->service()->updateTable($this->kunden, ['detail_field_ids' => [$this->fieldId('bestellungen', 'kunde_id')]]);

        $writer = app(RecordWriter::class);

        foreach (['Ost AG' => ['ost', 1], 'Ost GmbH' => ['ost', 5], 'West AG' => ['west', 1]] as $firma => [$region, $stufe]) {
            $this->kunde[$firma] = $writer->create($this->kunden, ['firma' => $firma, 'region' => $region, 'stufe' => $stufe]);
        }

        $writer->create($bestellungen, ['nummer' => 'B-1', 'kunde_id' => $this->kunde['Ost AG']->id, 'offen' => true]);
        $writer->create($bestellungen, ['nummer' => 'B-2', 'kunde_id' => $this->kunde['Ost AG']->id, 'offen' => false]);
    }

    /** @param  list<string>  $actions */
    private function ost(array $actions = ['view', 'update', 'delete'], ?string $change = 'stufe = 1'): User
    {
        $role = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'"], ['kunden' => $actions]);

        if ($change !== null) {
            $this->restrictChanges($role, ['kunden' => $change]);
        }

        return $this->actingAsRestricted($role);
    }

    public function test_edit_and_delete_only_on_records_the_person_may_change(): void
    {
        $this->ost();

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->assertCountTableRecords(2)
            ->assertActionVisible(TestAction::make('editRow')->table($this->kunde['Ost AG']))
            ->assertActionVisible(TestAction::make('deleteRow')->table($this->kunde['Ost AG']))
            ->assertActionHidden(TestAction::make('editRow')->table($this->kunde['Ost GmbH']))
            ->assertActionHidden(TestAction::make('deleteRow')->table($this->kunde['Ost GmbH']))
            // Ansehen bleibt bei jedem sichtbaren Datensatz.
            ->assertActionVisible(TestAction::make('viewRow')->table($this->kunde['Ost GmbH']));
    }

    public function test_update_and_delete_are_bracketed_separately_per_role(): void
    {
        // Rolle A darf ändern (nur Stufe 1), Rolle B darf löschen, ohne Einschränkung ändern: Löschen bei beiden.
        $a = $this->restrictChanges($this->restrictedRole('A', ['kunden' => "region = 'ost'"], ['kunden' => ['view', 'update']]), ['kunden' => 'stufe = 1']);
        $b = $this->restrictedRole('B', ['kunden' => "region = 'ost'"], ['kunden' => ['view', 'delete']]);
        $this->actingAsRestricted($a, $b);

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->assertCountTableRecords(2)
            ->assertActionHidden(TestAction::make('editRow')->table($this->kunde['Ost GmbH']))
            ->assertActionVisible(TestAction::make('deleteRow')->table($this->kunde['Ost GmbH']))
            ->assertActionVisible(TestAction::make('editRow')->table($this->kunde['Ost AG']));
    }

    public function test_restore_follows_the_update_rule(): void
    {
        $this->actingAs($this->superAdmin());
        $writer = app(RecordWriter::class);
        $kg = $writer->create($this->kunden, ['firma' => 'Ost KG', 'region' => 'ost', 'stufe' => 1]);
        $writer->delete($kg);
        $writer->delete($this->kunde['Ost GmbH']);
        $this->ost();

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->filterTable('trashed', false)
            ->assertCountTableRecords(2)
            ->assertActionVisible(TestAction::make('restoreRow')->table($kg))
            ->assertActionHidden(TestAction::make('restoreRow')->table($this->kunde['Ost GmbH']));
    }

    public function test_details_popup_offers_delete_like_the_list(): void
    {
        $this->ost();

        // Je Datensatz eine eigene Komponente: Das zuerst geöffnete Popup bliebe sonst im Test offen.
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->assertActionVisible([TestAction::make('details')->table($this->kunde['Ost AG']), TestAction::make('delete')]);
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->assertActionHidden([TestAction::make('details')->table($this->kunde['Ost GmbH']), TestAction::make('delete')]);
    }

    public function test_detail_table_shows_buttons_only_on_changeable_child_records(): void
    {
        $role = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'"], ['kunden' => ['view'], 'bestellungen' => ['view', 'update', 'delete']]);
        $this->restrictChanges($role, ['bestellungen' => 'offen = 1']);
        $this->actingAsRestricted($role);
        $children = DynamicRecord::forTableName('bestellungen')->newQuery()->orderBy('nummer')->get();

        Livewire::test(DynamicDetailTable::class, ['parentTable' => 'kunden', 'parentId' => $this->kunde['Ost AG']->id, 'relationFieldId' => $this->fieldId('bestellungen', 'kunde_id')])
            ->assertCountTableRecords(2)
            ->assertActionVisible(TestAction::make('editRow')->table($children[0]))
            ->assertActionHidden(TestAction::make('editRow')->table($children[1]))
            ->assertActionHidden(TestAction::make('deleteRow')->table($children[1]));
    }

    public function test_one_query_per_page_and_none_without_change_restriction(): void
    {
        $role = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'"], ['kunden' => ['view', 'update', 'delete']]);
        $this->actingAsRestricted($role);
        $this->get('/admin/data/kunden')->assertOk();
        $without = $this->queries();

        // Nur *sehen* eingeschränkt: alles Sichtbare ist änderbar, keine Abfrage; mit *ändern* genau eine für beide Knöpfe.
        $this->restrictChanges($role, ['kunden' => 'stufe = 1']);
        $with = $this->queries();

        $this->assertSame(1, $with - $without, "Mit Einschränkung ändern: $with, ohne: $without Abfragen.");
    }

    private function queries(): int
    {
        app()->forgetScopedInstances();
        DynamicRecord::forget();
        $count = 0;
        DB::listen(static function (QueryExecuted $query) use (&$count): void {
            $count++;
        });
        $this->get('/admin/data/kunden')->assertOk()->assertSee('Ost AG');

        return $count;
    }
}
