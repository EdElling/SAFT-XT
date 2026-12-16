<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Pages\AutomationPage;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessGroups\ProcessGroupResource;
use App\Filament\Widgets\AutomationStartWidget;
use App\Livewire\AutomationMonitor;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\Overview\AutomationTile;
use App\Processes\Overview\AutomationTiles;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/**
 * Seite „Automatisierung“ mit Gruppen, Kacheln und den Sichten „Starten“ und „Handlungsbedarf“ (B-273 W3, ARCHITECTURE
 * Nr. 107).
 */
final class AutomationOverviewTest extends ProcessTestCase
{
    private App $saftApp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->saftApp = App::query()->findOrFail($this->table()->app_id);
        $this->admin->forceFill(['current_app_id' => $this->saftApp->id])->save();
    }

    private function group(string $de, int $order = 0): ProcessGroup
    {
        return ProcessGroup::query()->create(['app_id' => $this->saftApp->id, 'name' => ['de' => $de, 'en' => $de.' (en)'], 'sort_order' => $order]);
    }

    /** Prozess für einen Datensatz der Rechnungen, von Hand am Datensatz startbar. */
    private function recordProcess(string $key = 'freigabe'): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->saftApp->id, 'key' => $key, 'kind' => 'process', 'name' => ['de' => 'Freigabe'],
        ]);
        $definition->revise([
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => $key,
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'manual' => true],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'notify']],
            'steps' => [['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Hallo']]],
        ], $this->admin->id);
        app(ProcessApproval::class)->approve($definition->latestVersion(), $this->admin);

        return $definition->refresh();
    }

    private function asPerson(User $user): User
    {
        $user->forceFill(['current_app_id' => $this->saftApp->id])->save();
        $this->actingAs($user);

        return $user;
    }

    public function test_tiles_are_arranged_in_groups_then_other_and_personal(): void
    {
        $billing = $this->group('Fakturierung', 2);
        $this->group('Leer', 1);
        $run = $this->define($this->dunning());
        $run->update(['process_group_id' => $billing->id]);
        $this->recordProcess();

        $board = app(AutomationTiles::class)->board($this->admin, $this->saftApp);

        $this->assertCount(2, $board->sections, 'Leere Gruppen entfallen');
        $this->assertSame($billing->id, $board->sections[0]['group']?->id);
        $this->assertSame(['mahnlauf'], array_map(static fn (AutomationTile $tile): string => $tile->definition->key, $board->sections[0]['tiles']));
        $this->assertNull($board->sections[1]['group']);
        $this->assertSame(AutomationTile::NONE, $board->sections[1]['tiles'][0]->button);
        $this->assertSame('Rechnungen', $board->sections[1]['tiles'][0]->recordTable);
        $this->assertTrue($board->sections[1]['tiles'][0]->manualAtRecord);
        $this->assertSame(AutomationTile::START, $board->sections[0]['tiles'][0]->button);
    }

    public function test_managers_see_inactive_definitions_dimmed_on_the_page_only(): void
    {
        $billing = $this->group('Rechnungsbearbeitung');
        $run = $this->define($this->dunning());
        $draft = ProcessDefinition::query()->create(['app_id' => $this->saftApp->id, 'key' => 'entwurf', 'kind' => 'run', 'name' => ['de' => 'Entwurf'], 'process_group_id' => $billing->id]);
        $run->update(['process_group_id' => $billing->id, 'is_active' => false]);
        $keys = static fn ($board): array => collect($board->sections)->flatMap(static fn (array $section): array => array_map(static fn (AutomationTile $tile): string => $tile->definition->key.':'.$tile->button, $section['tiles']))->sort()->values()->all();

        $this->assertSame(['entwurf:inactive', 'mahnlauf:inactive'], $keys(app(AutomationTiles::class)->board($this->admin, $this->saftApp, withInactive: true)));
        $this->assertSame([], $keys(app(AutomationTiles::class)->board($this->admin, $this->saftApp)), 'Dashboard nur Startbares');

        $this->actingAs($this->admin);
        $this->get(AutomationPage::getUrl())->assertOk()->assertSee('Rechnungsbearbeitung')->assertSee('data-automation-inactive', false)
            ->assertSee(__('automation.tile.not_released'))->assertSee(__('automation.tile.inactive'))
            ->assertSee('/admin/process-definitions/'.$run->uuid.'/edit', false);

        $starter = $this->person([$run->runPermission(), $draft->runPermission(), ...self::dataRights('view', 'update')]);
        $this->assertSame([], $keys(app(AutomationTiles::class)->board($starter, $this->saftApp, withInactive: true)), 'Wer nur startet, sieht Inaktives nicht');
    }

    public function test_starter_sees_only_what_they_may_start_and_no_monitor_view(): void
    {
        $run = $this->define($this->dunning());
        $this->define($this->dunning(['key' => 'zweiter']));
        $person = $this->asPerson($this->person([$run->runPermission(), ...self::dataRights('view', 'update')]));

        $board = app(AutomationTiles::class)->board($person, $this->saftApp);

        $this->assertSame(['mahnlauf'], array_map(static fn (AutomationTile $tile): string => $tile->definition->key, $board->sections[0]['tiles']));
        $this->assertTrue(ProcessPermissions::seesOverview($person));
        $this->get(AutomationPage::getUrl())->assertOk()->assertSee('Mahnlauf')->assertDontSee(__('automation.views.monitor'));
        $this->get(AutomationPage::getUrl(['view' => 'monitor']))->assertOk()->assertDontSee('data-automation-monitor', false);
    }

    public function test_person_without_any_automation_does_not_see_the_page(): void
    {
        $this->define($this->dunning());
        $this->asPerson($this->person(self::dataRights('view')));

        $this->get(AutomationPage::getUrl())->assertForbidden();
    }

    public function test_preview_waiting_for_the_starter_shows_on_tile_and_in_needs_me(): void
    {
        $run = $this->define($this->dunning());
        $instance = $this->start($run);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        $board = app(AutomationTiles::class)->board($this->admin, $this->saftApp);

        $this->assertSame(AutomationTile::PREVIEW, $board->sections[0]['tiles'][0]->button);
        $this->assertSame([$instance->id], array_map(static fn (ProcessInstance $i): int => $i->id, $board->previews));
        $this->assertTrue($board->needsMe());
    }

    public function test_start_from_tile_opens_the_start_dialog_and_starts(): void
    {
        $run = $this->define($this->dunning());

        Livewire::test(AutomationStartWidget::class, ['page' => true])
            ->assertSee('Mahnlauf')
            ->mountAction('start', ['definition' => $run->uuid])
            ->set('mountedActions.0.data.stichtag', '2026-12-06')
            ->call('callMountedAction')
            ->assertRedirect();

        $this->assertSame(1, ProcessInstance::query()->where('process_definition_id', $run->id)->count());
    }

    public function test_start_with_a_foreign_definition_is_refused(): void
    {
        $run = $this->define($this->dunning());
        $person = $this->asPerson($this->person(self::dataRights('view')));

        Livewire::actingAs($person)->test(AutomationStartWidget::class, ['page' => true])
            ->call('mountAction', 'start', ['definition' => $run->uuid])
            ->assertStatus(404);

        $this->assertSame(0, ProcessInstance::query()->count());
    }

    public function test_queries_do_not_grow_with_the_number_of_definitions(): void
    {
        $group = $this->group('Fakturierung');
        $count = function (): int {
            app()->forgetInstance(HumanTasks::class);
            DB::flushQueryLog();
            DB::enableQueryLog();
            app(AutomationTiles::class)->board($this->admin, $this->saftApp);
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $queries;
        };

        $first = $this->define($this->dunning());
        $first->update(['process_group_id' => $group->id]);
        $this->start($first);
        $this->actingAs($this->admin);
        $count();
        $few = $count();

        foreach (['zwei', 'drei', 'vier', 'fuenf'] as $key) {
            $this->define($this->dunning(['key' => $key]))->update(['process_group_id' => $group->id]);
        }
        $this->start(ProcessDefinition::query()->where('key', 'zwei')->firstOrFail());
        $this->actingAs($this->admin);
        $count();

        $this->assertSame($few, $count());
    }

    public function test_monitor_view_lists_failed_instances_and_invalid_approvals_for_managers(): void
    {
        $run = $this->define($this->dunning());
        $instance = $this->start($run);
        $instance->forceFill(['status' => ProcessInstance::FAILED, 'finished_at' => now(), 'message' => 'Kaputt'])->save();
        $broken = $this->define($this->dunning(['key' => 'kaputt']));
        $broken->forceFill(['is_active' => false, 'approval_problem' => 'Feld fehlt'])->save();

        Livewire::test(AutomationMonitor::class)
            ->assertSee('Kaputt')
            ->assertSee('Feld fehlt')
            ->assertSee(__('automation.monitor.requests', ['count' => 0]));

        $monitor = $this->asPerson($this->person([ProcessPermissions::MONITOR], 'Aufsicht'));
        Livewire::actingAs($monitor)->test(AutomationMonitor::class)
            ->assertSee('Kaputt')
            ->assertDontSee(__('automation.monitor.requests', ['count' => 0]));
    }

    public function test_monitor_view_is_refused_without_monitor_rights(): void
    {
        $run = $this->define($this->dunning());
        $person = $this->asPerson($this->person([$run->runPermission()]));

        Livewire::actingAs($person)->test(AutomationMonitor::class)->assertForbidden();
    }

    public function test_group_of_another_app_or_on_a_personal_run_is_dropped(): void
    {
        $other = App::query()->create(['name' => ['de' => 'Andere'], 'prefix' => 'andere']);
        $foreign = ProcessGroup::query()->create(['app_id' => $other->id, 'name' => ['de' => 'Fremd']]);
        $run = $this->define($this->dunning());

        $run->update(['process_group_id' => $foreign->id]);

        $this->assertNull($run->refresh()->process_group_id);
    }

    public function test_deleting_a_group_keeps_the_definitions_without_group(): void
    {
        $group = $this->group('Fakturierung');
        $run = $this->define($this->dunning());
        $run->update(['process_group_id' => $group->id]);

        $group->delete();

        $this->assertNull($run->refresh()->process_group_id);
        $this->assertTrue($run->is_active);
    }

    public function test_group_opens_for_editing_from_the_list(): void
    {
        $group = $this->group('Rechnungsbearbeitung');
        $this->actingAs($this->admin);

        $url = ProcessGroupResource::getUrl('edit', ['record' => $group]);

        $this->assertStringContainsString((string) $group->uuid, $url);
        $this->get($url)->assertOk()->assertSee('Rechnungsbearbeitung');
    }

    public function test_group_is_chosen_in_the_run_form(): void
    {
        $group = $this->group('Fakturierung');
        $run = $this->define($this->dunning());

        Livewire::test(EditProcessDefinition::class, ['record' => $run->uuid])
            ->fillForm(['process_group_id' => $group->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($group->id, $run->refresh()->process_group_id);
    }
}
