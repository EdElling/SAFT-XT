<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Models\UserTableState;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * Sprunglink in die Datenansicht (B-142 P1a.1, ARCHITECTURE Nr. 52): ?where=<Formel> öffnet eine vorübergehende Ansicht
 * mit dem Filter „Auswahl“, geprüft mit den Rechten der Person; eine ungültige oder nicht ganz übersetzbare Auswahl
 * wird gemeldet, dann gilt der gespeicherte Stand.
 */
class SelectionFilterTest extends DynamicDataTestCase
{
    private CustomTable $projekte;

    private DynamicRecord $alpha;

    private DynamicRecord $beta;

    private DynamicRecord $gamma;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->projekte = $this->service()->createTable(['name' => 'projekte', 'label' => 'Projekte'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true, 'is_searchable' => true],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen'], ['value' => 'erledigt']]]],
            ['name' => 'anzahl', 'label' => 'Anzahl', 'type' => 'integer'],
        ]);
        $this->alpha = DynamicRecord::forTable($this->projekte)->create(['titel' => 'Alpha', 'status' => 'offen', 'anzahl' => 3]);
        $this->beta = DynamicRecord::forTable($this->projekte)->create(['titel' => 'Beta', 'status' => 'erledigt', 'anzahl' => 7]);
        $this->gamma = DynamicRecord::forTable($this->projekte)->create(['titel' => 'Gamma', 'status' => 'offen', 'anzahl' => 9]);
    }

    private function open(string $where): Testable
    {
        return Livewire::withQueryParams(['where' => $where])->test(DynamicDataPage::class, ['table' => 'projekte']);
    }

    public function test_a_selection_link_opens_a_transient_view_with_its_matches(): void
    {
        $this->actingAs($admin = $this->superAdmin());
        $this->assertStringContainsString('where=', DynamicDataPage::urlFor('projekte', where: "status = 'offen' and anzahl > 5"));

        $page = $this->open("status = 'OFFEN' and anzahl > 5")
            ->assertSet('transientTableView', true)
            ->assertCanSeeTableRecords([$this->gamma])
            ->assertCanNotSeeTableRecords([$this->alpha, $this->beta])
            ->assertSee(__('data.selection.view.indicator', ['formula' => "status = 'OFFEN' and anzahl > 5"]));

        $this->assertNull(UserTableState::stateFor($admin->id, $page->instance()->rememberedTableKey()), 'Die vorübergehende Ansicht wird nicht gespeichert.');

        // Das ✕ am Kärtchen beendet die vorübergehende Ansicht.
        $page->call('removeTableFilter', '_selection')->assertRedirect(DynamicDataPage::urlFor('projekte'));
    }

    public function test_an_invalid_selection_is_reported_and_the_saved_view_applies(): void
    {
        $this->actingAs($this->superAdmin());

        $this->open('preis > 1')
            ->assertNotified(__('data.selection.view.invalid'))
            ->assertSet('transientTableView', false)
            ->assertSet('where', null)
            ->assertCanSeeTableRecords([$this->alpha, $this->beta, $this->gamma]);
    }

    public function test_a_selection_that_needs_php_is_reported_instead_of_filtered(): void
    {
        $this->actingAs($this->superAdmin());

        $this->open("status = 'offen' and anzahl * 2 > 10")
            ->assertNotified(__('data.selection.view.not_translatable'))
            ->assertSet('transientTableView', false)
            ->assertCanSeeTableRecords([$this->alpha, $this->beta, $this->gamma]);
    }

    public function test_the_view_shows_only_matches_the_person_may_see(): void
    {
        $role = Role::query()->create(['name' => 'Projektleitung', 'guard_name' => 'web']);
        $role->givePermissionTo(DataPermissions::name('projekte', 'view'));
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->projekte->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('anzahl < 8', $this->projekte)]);
        $this->actingAs(User::factory()->create()->assignRole($role));

        $this->open("status = 'offen'")
            ->assertCanSeeTableRecords([$this->alpha])
            ->assertCanNotSeeTableRecords([$this->beta, $this->gamma]);
    }
}
