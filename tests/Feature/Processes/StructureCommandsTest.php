<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\CommandRisk;
use App\Commands\Menus\MenuCreate;
use App\Commands\Menus\MenuUpdate;
use App\Commands\Reports\ReportCreate;
use App\Commands\Reports\ReportDelete;
use App\Commands\Reports\ReportUpdate;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\Menu;
use App\Models\ProcessInstance;
use App\Models\Report;
use App\Navigation\SystemMenus;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessBudget;
use App\Processes\ProcessSummary;
use App\Processes\ProcessUndo;
use App\Processes\ProcessValidator;
use App\Reports\ReportDefinition;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;

/**
 * Strukturbefehle (B-142 P4.4, ARCHITECTURE Nr. 94, PROCESSES.md §5.2, Frage 13): Auswertungen und Menüeinträge anlegen,
 * ändern und löschen; für alle nur über die Freigabe, persönlich nur eigene, nicht geteilte Auswertungen; Rücknahme des
 * Angelegten, solange unverändert; Ändern und Löschen heikel.
 */
class StructureCommandsTest extends ProcessTestCase
{
    private Report $report;

    private Menu $reports;

    private Menu $root;

    protected function setUp(): void
    {
        parent::setUp();
        $table = $this->table()->loadMissing('fields');
        $appId = (int) $table->app_id;
        $this->root = $root = Menu::query()->create(['label' => ['de' => 'Buchhaltung'], 'app_id' => $appId, 'sort_order' => 10]);
        $this->reports = Menu::query()->create(['system_key' => SystemMenus::REPORTS, 'parent_id' => $root->id, 'app_id' => $appId, 'sort_order' => 10]);
        $this->report = Report::query()->create([
            'name' => 'Rechnungen je Status',
            'owner_id' => $this->admin->id,
            'is_shared' => true,
            'definition' => [
                'base' => $table->id,
                'fields' => [['key' => 'status', 'path' => [], 'field' => (int) $table->fields->firstWhere('name', 'status')?->id]],
                'groups' => ['status'],
                'measures' => [['key' => 'anzahl', 'agg' => 'count']],
            ],
        ]);
    }

    public function test_a_run_creates_a_report_with_its_menu_entry_and_undo_removes_both(): void
    {
        $instance = $this->start($this->define($this->creating()));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $copy = Report::query()->where('name', 'Offene Rechnungen 2026-12-06')->sole();
        $this->assertTrue($copy->is_shared, 'Für alle: geteilt.');
        $this->assertSame($this->admin->id, $copy->owner_id, 'Eigentümerin ist die freigebende Person.');
        // MySQL ordnet die Schlüssel in JSON-Spalten um.
        $this->assertEquals(ReportDefinition::fromArray($this->report->definition)->toArray(), $copy->definition);

        $menu = Menu::query()->where('route', ReportResource::VIEW_ROUTE)->sole();
        $this->assertSame($this->reports->id, $menu->parent_id, 'Ohne Gruppe in „Auswertungen“ der App.');
        $this->assertSame((string) $copy->id, (string) ((array) $menu->route_parameters)['record']);
        $this->assertSame('Offen', $menu->getTranslation('label', 'de'));

        $undo = new ProcessUndo($instance);
        $this->assertSame(['remove' => 2, 'changed' => 0, 'remain' => 0], $undo->preview()['structure']);
        // Ohne Datensätze bleibt der Knopf offen und heisst nicht „Nichts zurückzunehmen“.
        $this->actingAs($this->admin);
        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])
            ->mountAction('undo')
            ->assertMountedActionModalSee(['Angelegtes löschen', '2 angelegte Auswertungen und Menüeinträge werden gelöscht.'])
            ->assertMountedActionModalDontSee('Nichts zurückzunehmen');

        $this->undo($instance);

        $this->assertNull($copy->fresh());
        $this->assertNull($menu->fresh());
        // MySQL ordnet die Schlüssel einer JSON-Spalte um.
        $this->assertEquals(['removed' => 2, 'changed' => 0, 'remain' => 0], ((array) $instance->refresh()->undo_result)['structure']);
    }

    public function test_undo_keeps_what_was_changed_since(): void
    {
        $instance = $this->start($this->define($this->creating()));
        $copy = Report::query()->where('name', 'Offene Rechnungen 2026-12-06')->sole();
        $copy->update(['description' => 'von Hand ergänzt']);

        $this->assertSame(['remove' => 1, 'changed' => 1, 'remain' => 0], (new ProcessUndo($instance))->preview()['structure']);
        $this->undo($instance);

        $this->assertNotNull($copy->fresh(), 'Geändert: bleibt.');
        $this->assertSame(0, Menu::query()->where('route', ReportResource::VIEW_ROUTE)->count(), 'Der unveränderte Menüeintrag geht.');
    }

    public function test_change_and_delete_are_sensitive_and_named_by_the_summary(): void
    {
        $risk = app(CommandRisk::class);

        $this->assertFalse($risk->sensitive(ReportCreate::KEY));
        $this->assertFalse($risk->sensitive(MenuCreate::KEY));
        $this->assertTrue($risk->sensitive(ReportUpdate::KEY));
        $this->assertTrue($risk->sensitive(ReportDelete::KEY));
        $this->assertTrue($risk->sensitive(MenuUpdate::KEY));

        $document = $this->dunning([
            'key' => 'aufraeumen', 'params' => [],
            'effect' => [['command' => ReportDelete::KEY, 'report' => $this->report->uuid]],
            'steps' => [['id' => 'weg', 'block' => 'command', 'command' => ReportDelete::KEY, 'report' => $this->report->uuid]],
        ]);
        $this->assertSame([], array_column(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id)->errors, 'code'));
        $this->assertStringContainsString(__('processes.summary.structure_sensitive'), implode(' ', array_column(app(ProcessSummary::class)->lines($document), 'text')));
    }

    public function test_delete_refuses_a_report_that_is_still_in_use(): void
    {
        $context = $this->personContext();
        app(CommandExecutor::class)->run(MenuCreate::KEY, ['label' => 'Status', 'report' => $this->report->uuid], $context);

        try {
            app(CommandExecutor::class)->run(ReportDelete::KEY, ['report' => $this->report->uuid], $context);
            $this->fail('Menüeintrag zeigt noch auf die Auswertung');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.report_in_use', $e->errorCode);
        }

        Menu::query()->where('route', ReportResource::VIEW_ROUTE)->delete();
        app(CommandExecutor::class)->run(ReportDelete::KEY, ['report' => $this->report->uuid], $context);
        $this->assertNull($this->report->fresh());
    }

    public function test_personal_runs_handle_only_own_unshared_reports_and_no_menus(): void
    {
        $owner = $this->person(['reports.create', 'reports.view', ...self::dataRights('view')]);
        $context = CommandContext::forPersonal($owner, (int) $this->table()->app_id, 'process:test', now()->toImmutable(), ProcessBudget::fromLimits([]));
        $codeOf = function (string $command, array $input) use ($context): ?string {
            try {
                app(CommandExecutor::class)->run($command, $input, $context);

                return null;
            } catch (BusinessRuleException $e) {
                return $e->errorCode;
            }
        };

        $this->assertSame('commands.personal_structure', $codeOf(ReportCreate::KEY, ['name' => 'Meine', 'from' => $this->report->uuid, 'shared' => true]));
        $this->assertSame('commands.personal_structure', $codeOf(MenuCreate::KEY, ['label' => 'Meine']));
        $this->assertSame('commands.personal_structure', $codeOf(ReportUpdate::KEY, ['report' => $this->report->uuid, 'name' => 'Fremd']));

        $result = app(CommandExecutor::class)->run(ReportCreate::KEY, ['name' => 'Meine', 'from' => $this->report->uuid], $context);
        $mine = Report::query()->where('uuid', $result->output['report'])->sole();
        $this->assertFalse($mine->is_shared);
        $this->assertSame($owner->id, $mine->owner_id);
        $this->assertNull($codeOf(ReportUpdate::KEY, ['report' => $mine->uuid, 'name' => 'Meine neu']));
        $this->assertSame('Meine neu', $mine->fresh()?->name);

        $codes = fn (array $steps): array => array_column(app(ProcessValidator::class)->validate($this->dunning(['key' => 'meins', 'params' => [], 'limits' => ['max_records' => 10], 'steps' => $steps]), (int) $this->table()->app_id, true)->errors, 'code');
        $this->assertContains('processes.structure_personal', $codes([['id' => 'm', 'block' => 'command', 'command' => MenuCreate::KEY, 'label' => 'X']]));
        $this->assertContains('processes.structure_personal_share', $codes([['id' => 'r', 'block' => 'command', 'command' => ReportCreate::KEY, 'name' => 'X', 'from' => $this->report->uuid, 'shared' => true]]));
    }

    public function test_declared_effect_and_approval_check_the_rights_of_the_approver(): void
    {
        $declared = fn (array $effect): CommandContext => CommandContext::forDeclaredEffect($this->admin, (int) $this->table()->app_id, DeclaredEffect::fromArray($effect), 'process:test', now()->toImmutable(), ProcessBudget::fromLimits([]));

        try {
            app(CommandExecutor::class)->run(ReportUpdate::KEY, ['report' => $this->report->uuid, 'name' => 'X'], $declared([['command' => ReportUpdate::KEY, 'report' => 'andere']]));
            $this->fail('Nicht deklariert');
        } catch (AuthorizationException) {
        }

        try {
            app(CommandExecutor::class)->run(ReportCreate::KEY, ['name' => 'X', 'from' => $this->report->uuid, 'shared' => false], $declared([['command' => ReportCreate::KEY, 'table' => 'rechnungen']]));
            $this->fail('Für alle nur geteilt');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.report_must_share', $e->errorCode);
        }

        $effect = DeclaredEffect::fromArray([
            ['command' => ReportCreate::KEY, 'table' => 'rechnungen'],
            ['command' => ReportUpdate::KEY, 'report' => $this->report->uuid],
            ['command' => MenuCreate::KEY],
        ]);
        $approval = app(ProcessApproval::class);
        $appId = (int) $this->table()->app_id;

        $this->assertSame([], $approval->missingRights($this->admin, $effect, $appId));
        $clerk = $this->person(['reports.view', 'reports.create', ...self::dataRights('view')]);
        $this->assertEqualsCanonicalizing([ReportUpdate::KEY.': Rechnungen je Status', MenuCreate::KEY], $approval->missingRights($clerk, $effect, $appId));
    }

    public function test_menu_update_renames_and_moves_within_the_app(): void
    {
        $context = $this->personContext();
        $group = app(CommandExecutor::class)->run(MenuCreate::KEY, ['label' => 'Berichte', 'parent' => $this->root->uuid], $context)->output['menu'];
        $entry = app(CommandExecutor::class)->run(MenuCreate::KEY, ['label' => 'Status', 'report' => $this->report->uuid, 'position' => 1], $context)->output['menu'];

        app(CommandExecutor::class)->run(MenuUpdate::KEY, ['menu' => $entry, 'label' => 'Status je Rechnung', 'parent' => $group], $context);

        $menu = Menu::query()->where('uuid', $entry)->sole();
        $this->assertSame('Status je Rechnung', $menu->getTranslation('label', 'de'));
        $this->assertSame(Menu::query()->where('uuid', $group)->value('id'), $menu->parent_id);

        try {
            app(CommandExecutor::class)->run(MenuUpdate::KEY, ['menu' => $group, 'parent' => $entry], $context);
            $this->fail('Ein Eintrag mit Ziel ist keine Gruppe');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.menu_parent', $e->errorCode);
        }
    }

    public function test_the_validator_checks_sources_keys_and_variables(): void
    {
        $codes = fn (array $steps, array $effect = []): array => array_column(app(ProcessValidator::class)->validate($this->dunning(['key' => 'x', 'params' => [], 'effect' => $effect, 'steps' => $steps]), (int) $this->table()->app_id)->errors, 'code');

        $this->assertSame([], array_column(app(ProcessValidator::class)->validate($this->creating(), (int) $this->table()->app_id)->errors, 'code'));
        $this->assertContains('processes.report_source', $codes([['id' => 'a', 'block' => 'command', 'command' => ReportCreate::KEY, 'name' => 'X']]));
        $this->assertContains('processes.structure_must_share', $codes([['id' => 'a', 'block' => 'command', 'command' => ReportCreate::KEY, 'name' => 'X', 'from' => $this->report->uuid, 'shared' => false]]));
        $this->assertContains('processes.menu_report_variable', $codes([['id' => 'm', 'block' => 'command', 'command' => MenuCreate::KEY, 'label' => 'X', 'report' => '@fehlt']]));
        $this->assertContains('processes.structure_fixed_key', $codes([['id' => 'u', 'block' => 'command', 'command' => ReportUpdate::KEY, 'report' => '@neu', 'name' => 'X']]));
        $this->assertContains('processes.unknown_menu', $codes([['id' => 'u', 'block' => 'command', 'command' => MenuUpdate::KEY, 'menu' => 'gibt-es-nicht', 'label' => 'X']]));
        $this->assertContains('processes.effect_missing', array_column(app(ProcessValidator::class)->validate($this->creating(['effect' => []]), (int) $this->table()->app_id)->errors, 'code'));
    }

    /**
     * Lauf ohne Auswahl: Kopie einer Auswertung mit Datum im Namen, Menüeintrag darauf.
     *
     * @return array<string, mixed>
     */
    private function creating(array $overrides = []): array
    {
        return $this->dunning([
            'key' => 'auswertung_anlegen',
            'params' => [['name' => 'stichtag', 'type' => 'date', 'default' => 'today()']],
            'effect' => [['command' => ReportCreate::KEY, 'table' => 'rechnungen'], ['command' => MenuCreate::KEY]],
            'steps' => [
                ['id' => 'anlegen', 'block' => 'command', 'command' => ReportCreate::KEY, 'name' => 'Offene Rechnungen {{param(stichtag)}}', 'from' => $this->report->uuid, 'as' => 'neu'],
                ['id' => 'menue', 'block' => 'command', 'command' => MenuCreate::KEY, 'label' => ['de' => 'Offen', 'en' => 'Open'], 'report' => '@neu'],
            ],
            ...$overrides,
        ]);
    }

    private function personContext(): CommandContext
    {
        return new CommandContext($this->admin, (int) $this->table()->app_id, CommandContext::ORIGIN_PERSON, now()->toImmutable());
    }

    private function undo(ProcessInstance $instance): void
    {
        $this->actingAs($this->admin);
        app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);
    }
}
