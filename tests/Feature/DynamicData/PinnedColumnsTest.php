<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Filament\Pages\DynamicDataPage;
use App\Livewire\DynamicDetailTable;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Models\UserTableColumn;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** B-257: fixierte Spalten je Person, Tabelle und Menüeintrag bzw. Detailbeziehung. */
class PinnedColumnsTest extends DynamicDataTestCase
{
    private CustomTable $projekte;

    private CustomTable $schritte;

    private DynamicRecord $projekt;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->projekte = $this->service()->createTable(['name' => 'projekte', 'label' => 'Projekte', 'export_enabled' => true], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'ort', 'label' => 'Ort', 'type' => 'string'],
            ['name' => 'anzahl', 'label' => 'Anzahl', 'type' => 'integer'],
        ]);
        $this->schritte = $this->service()->createTable(['name' => 'schritte', 'label' => 'Schritte'], [
            ['name' => 'text', 'label' => 'Text', 'type' => 'string'],
            ['name' => 'projekt_id', 'label' => 'Projekt', 'type' => 'relation', 'options' => ['table' => 'projekte', 'display_field' => 'titel']],
        ]);
        $this->service()->updateTable($this->projekte, ['detail_field_ids' => [$this->relationId()]]);
        $this->projekt = DynamicRecord::forTable($this->projekte)->create(['titel' => 'Alpha', 'ort' => 'Bern', 'anzahl' => 3]);
        DynamicRecord::forTable($this->schritte)->create(['text' => 'Planen', 'projekt_id' => $this->projekt->id]);
        $this->actingAs($this->admin = $this->superAdmin());
    }

    private function relationId(): int
    {
        return (int) $this->schritte->fields()->where('name', 'projekt_id')->value('id');
    }

    private function page(?int $view = null): Testable
    {
        return Livewire::withQueryParams($view === null ? [] : ['view' => $view])->test(DynamicDataPage::class, ['table' => 'projekte']);
    }

    private function details(): Testable
    {
        return Livewire::test(DynamicDetailTable::class, ['parentTable' => 'projekte', 'parentId' => $this->projekt->id, 'relationFieldId' => $this->relationId()]);
    }

    public function test_pinned_columns_are_remembered_per_person_and_menu_entry(): void
    {
        $this->page()->assertDontSeeHtml('data-saft-pinned=')
            ->call('pinTableColumns', 2)->assertSeeHtml('data-saft-pinned="2"');

        $this->flushSession();
        $this->page()->assertSeeHtml('data-saft-pinned="2"');
        $this->page(999)->assertDontSeeHtml('data-saft-pinned=');
        $this->details()->assertDontSeeHtml('data-saft-pinned=');

        $this->actingAs($this->superAdmin());
        $this->page()->assertDontSeeHtml('data-saft-pinned=');
    }

    public function test_pinning_keeps_column_choice_and_order_and_the_other_way_round(): void
    {
        $page = $this->page();
        $key = $page->instance()->tableColumnsPreferenceKey();
        $state = array_reverse(array_map(static fn (array $item): array => $item['name'] === 'ort' ? [...$item, 'isToggled' => false] : $item, $page->get('tableColumns')));

        $page->call('pinTableColumns', 3)->call('applyTableColumnManager', $state, true);
        $this->assertSame(3, UserTableColumn::pinnedFor($this->admin->id, $key));

        $page->call('pinTableColumns', 1);
        $this->assertSame(1, UserTableColumn::pinnedFor($this->admin->id, $key));
        $this->assertSame(['ort' => false], UserTableColumn::columnsFor($this->admin->id, $key));
        $this->assertSame(array_column($state, 'name'), UserTableColumn::orderFor($this->admin->id, $key));
    }

    public function test_entries_stored_before_pinning_existed_stay_readable(): void
    {
        $key = $this->page()->instance()->tableColumnsPreferenceKey();
        UserTableColumn::query()->create(['user_id' => $this->admin->id, 'table_key' => $key, 'columns' => ['ort' => false]]);
        app()->forgetScopedInstances();

        $page = $this->page()->assertDontSeeHtml('data-saft-pinned=');
        $this->assertTrue($page->instance()->isTableColumnToggledHidden('ort'));
    }

    public function test_reset_view_and_reset_in_the_column_menu_unpin(): void
    {
        $this->page()->assertActionHidden('resetTableView')
            ->call('pinTableColumns', 1)
            ->assertActionVisible('resetTableView')
            ->callTableAction('resetTableView')
            ->assertActionHidden('resetTableView')
            ->assertDontSeeHtml('data-saft-pinned=');
        $this->assertSame(0, UserTableColumn::query()->count(), 'Vorgabe gilt wieder: kein Eintrag.');

        $this->details()->call('pinTableColumns', 2)->assertSeeHtml('data-saft-pinned="2"')
            ->call('resetTableColumnManager')->assertDontSeeHtml('data-saft-pinned=');
        $this->assertSame(0, UserTableColumn::query()->count());
    }

    public function test_detail_tables_keep_their_own_setting(): void
    {
        $this->details()->call('pinTableColumns', 1);

        $this->details()->assertSeeHtml('data-saft-pinned="1"');
        $this->page()->assertDontSeeHtml('data-saft-pinned=');
    }

    public function test_numbers_outside_the_choice_are_limited(): void
    {
        $this->page()->call('pinTableColumns', 99)->assertSeeHtml('data-saft-pinned="3"')
            ->call('pinTableColumns', -5)->assertDontSeeHtml('data-saft-pinned=');
    }

    public function test_export_ignores_pinned_columns(): void
    {
        $content = function (): string {
            $component = $this->page()->callAction(TestAction::make('export_csv')->table());

            return base64_decode((string) ($component->effects['download']['content'] ?? ''));
        };

        $before = $content();
        $this->page()->call('pinTableColumns', 2);

        $this->assertStringContainsString('Titel', $before);
        $this->assertSame($before, $content());
    }
}
