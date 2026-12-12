<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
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
 * P3.2 (Nr. 87): Prozess für einen Datensatz startet beim Speichern, „Wartet auf Datensatz“ mit Frist, läuft mit der
 * Änderung des Datensatzes weiter; ist die Frist um, läuft beim Öffnen der Seite der Zweig für die Frist.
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
            ['name' => 'status', 'label' => 'Status', 'type' => 'string'],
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

    /** PRZ-06: Prozess für einen Datensatz: kein „Starten“, Start beim Speichern, Instanz wartet auf den Datensatz und läuft mit seiner Änderung weiter. */
    public function test_a_process_for_a_record_starts_on_saving_and_continues_when_the_record_changes(): void
    {
        $definition = $this->watch();
        $this->save(['status' => 'versendet']);
        $instance = $definition->instances()->sole();
        $this->assertSame(ProcessInstance::WAITING_RECORD, $instance->displayStatus());

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/processes')
                ->waitForText('Zahlung überwachen', 15)
                ->assertDontSee('Starten');
            $this->clickRow($browser, 'Zahlung überwachen')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Startet für einen Datensatz in „Rechnungen“')
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-record]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Datensatz')
                ->assertSeeIn('[data-process-wait-record]', 'Wartet auf Rechnungen: R-1, längstens bis')
                ->assertSee('Gestartet durch')
                ->assertSee('das Speichern des Datensatzes')
                ->assertPresent('[data-process-wake]');

            // Die Rechnung wird bezahlt: Das Speichern weckt die Instanz sofort.
            $this->save(['status' => 'bezahlt']);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig')
                ->assertMissing('[data-process-wait-record]');
        });

        $this->assertSame(3, $this->level());
        $this->assertSame(1, $definition->instances()->count());
    }

    /** PRZ-07: Die Frist ist um: Beim Öffnen der Seite läuft der Zweig für die Frist; „Jetzt fortsetzen“ fragt mit dem Text für den Datensatz. */
    public function test_a_reached_deadline_runs_the_timeout_branch_and_continue_now_asks_for_the_record(): void
    {
        $definition = $this->watch();
        $this->save(['status' => 'versendet']);
        $instance = $definition->instances()->sole();

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-record]', 20)
                ->click('[data-process-wake]')
                ->waitForText('Sie läuft sofort weiter, als wäre die Bedingung erfüllt.', 10);

            // Nicht bestätigt: Die Seite neu zu öffnen verwirft die Nachfrage.
            $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);

            // Die Frist ist um (sie steht an der Instanz und an der Position); ohne Cron weckt das Öffnen der Seite.
            $instance->update(['wake_at' => now()->subMinute(), 'position' => [...(array) $instance->position, 'wake' => now()->subMinute()->toIso8601String()]]);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig');
        });

        $this->assertSame(7, $this->level(), 'Der Zweig für die Frist lief, nicht der Rest des Prozesses.');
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

    /** Prozess für einen Datensatz: startet, wenn die Rechnung versendet wird, und wartet auf ihre Zahlung. */
    private function watch(): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => 'zahlung',
            'kind' => 'process',
            'name' => ['de' => 'Zahlung überwachen'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'zahlung',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['status'], 'when' => "status = 'versendet'"],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'zahlung', 'block' => 'wait', 'when' => "status = 'bezahlt'", 'timeout' => ['days' => 10], 'on_timeout' => [
                    ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '7']],
                    ['id' => 'ende', 'block' => 'end'],
                ]],
                ['id' => 'danke', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '3']],
            ],
        ]]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /**
     * Die Rechnung speichern wie in der Datenansicht; Start und Wecken laufen nach dem Commit.
     *
     * @param  array<string, mixed>  $values
     */
    private function save(array $values): void
    {
        $this->actingAs($this->admin);

        app(RecordWriter::class)->update(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoice), $values, WriteOptions::ui());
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
