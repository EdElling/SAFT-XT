<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Services\DynamicSchemaService;
use App\Work\WorkService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Prozesse (Bereich PRZ, B-142 P3.1, ARCHITECTURE Nr. 86): Menü „Automatisierung › Prozesse“, Zusammenfassung mit
 * Wartepunkt, Freigabe und Startdialog; Instanzseite mit „Wartet bis …“ und „Jetzt fortsetzen“ für die Verwaltung; wer
 * nur starten darf, sieht den Knopf nicht, und eine fällige Instanz läuft beim Öffnen der Seite von selbst weiter.
 */
class ProcessFlowsTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string STARTER = 'sara@example.com';

    private User $admin;

    private int $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->superAdmin(self::ADMIN);

        app(DynamicSchemaService::class)->createTable(['name' => 'rechnungen', 'label' => 'Rechnungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'mahnstufe', 'label' => 'Mahnstufe', 'type' => 'integer'],
        ]);
        $this->invoice = (int) app(RecordWriter::class)->create($this->table(), ['nummer' => 'R-1', 'mahnstufe' => 0])->id;
    }

    /** PRZ-01: eigener Menüeintrag, Zusammenfassung mit Wartepunkt, Freigabe mit Wirkung, Startdialog. */
    public function test_menu_summary_approval_and_start_dialog(): void
    {
        $definition = $this->define(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Automatisierung')
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Prozesse')
                ->visit('/admin/processes')
                ->waitForText('Rechnung nachfassen', 15)
                ->assertSee('Offene Instanzen');
            $this->clickRow($browser, 'Rechnung nachfassen')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Wartet 3 Tage.')
                ->assertSee('Ein Formular für den Ablauf folgt mit dem Blockeditor.');

            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Version 1 freigeben')
                ->waitForText('Datensätze ändern: Rechnungen (record.update)', 10)
                ->assertSee('nach einem Wartepunkt handelt er ohne Person')
                ->pause(600);
            $this->clickVisibleButton($browser, 'Freigeben')
                ->waitForText(__('processes.flow.approve_done', ['version' => 1]), 15);

            $this->assertSame(1, $definition->refresh()->current_version);

            $browser->visit('/admin/processes')
                ->waitForText('Rechnung nachfassen', 15);
            $this->rowAction($browser, 'Rechnung nachfassen', 'Starten')
                ->waitForText('Was dieser Prozess tut', 10)
                ->assertSee('Wartet 3 Tage.')
                ->assertSee('Rechnung');
        });
    }

    /** PRZ-02: Die Instanz wartet mit Weckzeit; die Verwaltung überspringt die Wartezeit nach einer Nachfrage. */
    public function test_a_waiting_instance_shows_its_wake_time_and_the_administration_continues_now(): void
    {
        $instance = $this->start($this->define(), $this->admin);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/processes')
                ->waitForText('Rechnung nachfassen', 15)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wake-at]', 20)
                ->assertSee('Prozess „Rechnung nachfassen“')
                ->assertSeeIn('[data-process-status]', 'Wartet')
                ->assertSeeIn('[data-process-wake-at]', 'Danach läuft die Instanz von selbst weiter.')
                ->assertMissing('[data-process-counters]')
                ->click('[data-process-wake]')
                ->waitForText('Wartezeit überspringen?', 10)
                ->assertSee('Sie läuft sofort weiter, als wäre die Zeit um.')
                ->pause(600);
            $this->clickVisibleButton($browser, 'Bestätigen')
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig')
                ->assertMissing('[data-process-wake-at]');
        });

        $this->assertSame(1, $this->level());
    }

    /** PRZ-03: Wer nur starten darf, überspringt nichts; ist die Zeit um, läuft die Instanz beim Öffnen der Seite weiter. */
    public function test_a_starter_cannot_skip_the_wait_and_a_due_instance_continues_when_the_page_opens(): void
    {
        $definition = $this->define();
        $role = Role::query()->create(['name' => 'Sekretariat', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo($definition->runPermission());
        $starter = $this->activeUser(self::STARTER)->assignRole($role);
        $instance = $this->start($definition, $starter);
        $second = $this->start($definition, $starter);
        $this->assertSame(ProcessInstance::WAITING, $second->status, 'Ein Prozess läuft mehrmals nebeneinander.');

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::STARTER)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Prozesse')
                ->assertDontSeeIn(self::SELECTOR_SIDEBAR, 'Läufe')
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wake-at]', 20)
                ->assertMissing('[data-process-wake]')
                ->assertPresent('[data-process-cancel]');

            // Die Wartezeit ist um; ohne Cron weckt das Öffnen der Seite.
            ProcessInstance::query()->whereKey($instance->id)->update(['wake_at' => now()->subMinute()]);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig');
        });

        $this->assertSame(1, $this->level());
        $this->assertSame(ProcessInstance::WAITING, $second->refresh()->status);
    }

    private function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('rechnungen');
    }

    private function define(bool $approve = true): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => 'nachfassen',
            'kind' => 'process',
            'name' => ['de' => 'Rechnung nachfassen'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'nachfassen',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true, 'label' => ['de' => 'Rechnung']]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 3]],
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ],
        ]]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }

    /** Starten wie im Startdialog, ohne Browser; das erste Stück läuft bis zum Wartepunkt. */
    private function start(ProcessDefinition $definition, User $user): ProcessInstance
    {
        $this->actingAs($user);

        $instance = app(ProcessService::class)->start($definition, ['rechnung' => $this->invoice], $user);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->work_item_id));

        return $instance->refresh();
    }

    private function level(): int
    {
        return (int) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoice)->getAttribute('mahnstufe');
    }
}
