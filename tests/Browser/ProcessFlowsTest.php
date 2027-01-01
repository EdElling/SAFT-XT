<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\FlowFormProfile;
use App\Ai\Proposals\RunProposal;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionInfolist;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use App\Tasks\Types\ProcessStartTask;
use App\Work\WorkService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Prozesse (Bereich PRZ, B-142 P3.1, ARCHITECTURE Nr. 86): Menü „Automatisierung › Prozesse“, Zusammenfassung mit
 * Wartepunkt, Freigabe und Startdialog; Instanzseite mit „Wartet bis …“ und „Jetzt fortsetzen“ für die Verwaltung; wer
 * nur starten darf, sieht den Knopf nicht, und eine fällige Instanz läuft beim Öffnen der Seite von selbst weiter.
 * P3.2 (Nr. 87): Prozess für einen Datensatz startet beim Speichern, „Wartet auf Datensatz“ mit Frist, läuft mit der
 * Änderung des Datensatzes weiter; ist die Frist um, läuft beim Öffnen der Seite der Zweig für die Frist.
 * P3.3 (Nr. 88): Freigabe und Eingabe in „Meine Aufgaben“, fremde Aufgaben „Nicht gefunden“, To-do aus `task.create`.
 * P3.4a (Nr. 89): Warten auf einen Unterprozess mit Links in beide Richtungen; Menge je Treffer mit Zählern und
 * Zeitplan auf der Seite des Prozesses.
 * P3.4b (Nr. 90): Liste „Überwachung“ mit dem Recht „Prozesse: überwachen“, „Schritt wiederholen“ nach behobener
 * Ursache mit „Versuch 2“ im Protokoll, Rücknahme eines Prozesses samt Unterprozess nur an der obersten Instanz.
 * P6b.2a (Nr. 100): Assistent auf der Seite eines Prozesses (Übernehmen ins JSON, Blockeditor folgt, Rückgängig).
 * B-272 W2 (Nr. 106): Muster einschalten in der Liste der Prozesse und im Table-Designer, Herkunft, „Zur Kenntnis genommen“.
 * B-273 W3 (Nr. 107): Gruppen, Seite „Automatisierung“ mit Kacheln, Reiter „Handlungsbedarf“, inaktive Kacheln.
 * B-273 W4 (Nr. 108): Startrecht je Gruppe im Formular der Gruppe, Matrix „Wer darf was“, Kachel über das Gruppenrecht.
 * B-298/E1 (Nr. 110): „Zu welchem Datensatz“ an der Aufgabe, Link auf der Seite der Aufgabe.
 * B-287 (Nr. 120): Ablaufbild auf der Seite des Prozesses und, mit dem Stand je Schritt, auf der Seite der Instanz.
 */
class ProcessFlowsTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string STARTER = 'sara@example.com';

    private const string LEADER = 'lea@example.com';

    private const string MODAL = 'mountedActionSchema0.';

    /** Dialog im Dialog („Workflow starten“ unter „Workflows“). */
    private const string NESTED = 'mountedActionSchema1.';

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
                // P5.3b: Die Seite der Definition sagt, wodurch der Prozess startet.
                ->assertSeeIn('[data-process-summary]', 'Wird von Hand gestartet.');
            // Das JSON ist beim Bearbeiten eingeklappt (P5.3a); sein Hinweis nennt das Formular „Ablauf“.
            $this->expandSection($browser, 'data-process-json-section')
                ->waitForText('Das Formular „Ablauf“ stellt denselben Prozess aus Bausteinen zusammen.', 15);

            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Version 1 freigeben')
                ->waitForText('nach einem Wartepunkt handelt er ohne Person', 10)
                ->assertSee('Datensätze ändern: Rechnungen (record.update)')
                ->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText(__('processes.flow.approve_done', ['version' => 1]), 15);

            $this->assertSame(1, $definition->refresh()->current_version);

            $browser->visit('/admin/processes')
                ->waitForText('Rechnung nachfassen', 15);
            $this->rowAction($browser, 'Rechnung nachfassen', 'Starten')
                ->waitForText('Was dieser Prozess tut', 10)
                ->assertSee('Wartet 3 Tage.')
                // Im Startdialog entfällt der Satz: Die Person startet gerade selbst.
                ->assertDontSee('Wird von Hand gestartet.')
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
                ->waitForText('Soll die Wartezeit übersprungen werden?', 10)
                ->assertSee('Sie läuft sofort weiter, als wäre die Zeit um.')
                ->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig')
                ->assertMissing('[data-process-wake-at]');
        });

        $this->assertSame(1, $this->level());
    }

    /** PRZ-85 (B-287, Nr. 120): Ablaufbild des Prozesses; auf der Instanzseite folgt der Stand je Schritt dem Fortsetzen. */
    public function test_the_flow_diagram_shows_where_the_instance_stands(): void
    {
        $set = static fn (string $id, int $level): array => ['id' => $id, 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => (string) $level]];
        $definition = $this->defineHuman('stufen', 'Stufen setzen', [
            ['id' => 'pruefen', 'block' => 'if', 'condition' => 'param(rechnung).mahnstufe >= 2', 'then' => [$set('hoch', 3)], 'else' => [$set('tief', 1)]],
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 3]],
            $set('danach', 2),
        ]);
        $instance = $this->start($definition, $this->admin);

        $this->browse(function (Browser $browser) use ($definition, $instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/processes/'.$definition->getRouteKey())
                ->waitFor('[data-process-summary]', 15);
            $this->expandSection($browser, 'data-flow-section')
                ->waitFor('[data-flow-diagram] [data-flow-step="warten"]', 10)
                ->assertSeeIn('[data-flow-step="warten"]', 'Wartet 3 Tage.')
                ->assertSeeIn('[data-flow-branch="else"]', 'Nein')
                ->assertMissing('[data-flow-step][data-state]')
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-diagram] [data-flow-step="warten"][data-state="current"]', 20)
                ->assertPresent('[data-flow-step="tief"][data-state="done"]')
                ->assertSeeIn('[data-flow-step="hoch"][data-state="not_run"]', 'Nicht ausgeführt')
                ->assertSeeIn('[data-flow-step="danach"][data-state="open"]', 'Noch offen');
            $browser->click('[data-process-wake]')->waitForText('Soll die Wartezeit übersprungen werden?', 10)->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitFor('[data-flow-step="danach"][data-state="done"]', 30)
                ->assertSeeIn('[data-flow-end]', 'Ende: Fertig');
        });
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
                ->assertSee('Herkunft')
                ->assertSee('Beim Speichern')
                ->assertSee('Für alle')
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

    /** PRZ-10: Freigabe durch eine Rolle: Instanz „Wartet auf Aufgabe“ mit Link, Aufgabe in Menü, Widget und Liste, „Freigeben“ mit Bemerkung, der Prozess läuft sofort weiter. */
    public function test_an_approval_task_appears_in_my_tasks_and_approving_continues_the_process(): void
    {
        $role = Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $definition = $this->defineHuman('freigabe', 'Rechnung freigeben', [
            ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'as' => 'entscheid',
                'title' => ['de' => 'Rechnung {{param(rechnung).nummer}} freigeben'], 'text' => ['de' => 'Bitte prüfen']],
            ['id' => 'pruefen', 'block' => 'if', 'condition' => '@entscheid.approved',
                'then' => [['id' => 'ja', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']]],
                'else' => [['id' => 'nein', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '2']]]],
        ]);
        $this->standardUser(self::LEADER)->assignRole($role);
        $instance = $this->start($definition, $this->admin);
        $task = HumanTask::query()->sole();

        $this->browse(function (Browser $browser) use ($instance, $task): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-task]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Aufgabe')
                ->assertSeeIn('[data-process-wait-task]', 'Wartet auf die Aufgabe „Rechnung R-1 freigeben“')
                ->assertPresent('[data-process-task-link]')
                ->assertMissing('[data-process-wake]');
            $browser->driver->manage()->deleteAllCookies();

            $this->login($browser, self::LEADER)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Meine Aufgaben')
                ->waitForText('Meine Aufgaben (1 offen)', 15)
                ->visit('/admin/my-tasks');
            $this->clickRow($browser, 'Rechnung R-1 freigeben')
                ->waitForText('Bitte prüfen', 15)
                ->assertSee('Rolle „Leitung“');
            $this->clickVisibleButton($browser, 'Freigeben')
                ->waitFor('.fi-modal-window textarea', 10)
                ->type('.fi-modal-window textarea', 'Passt so')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Freigeben')
                ->waitForText('Aufgabe erledigt', 15);

            // Die Leitung darf die Instanz nicht öffnen (weder gestartet noch Verwaltung); sie lief sofort weiter.
            $this->assertSame(HumanTask::DONE, $task->refresh()->status);
            $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        });

        $this->assertSame(1, $this->level());
        $this->assertEquals(['approved' => true, 'comment' => 'Passt so'], $task->refresh()->result);
    }

    /**
     * PRZ-83 (B-298/E1, Nr. 110): Im Blockeditor zeigt der Schritt „Aufgabe für Menschen“ seinen langen Titel ungekürzt; im
     * Feld „Zu welchem Datensatz“ den Parameter wählen und speichern. Die Aufgabe des einmaligen Prozesses zeigt den
     * Datensatz auf ihrer Seite als Link unter dem Text, der sich in einem neuen Tab öffnet.
     */
    public function test_a_task_names_its_record_in_the_block_editor_and_links_it_on_its_page(): void
    {
        $title = 'Rechnung {{param(rechnung).nummer}} freigeben, vorher Betrag, Fälligkeit und Mahnstufe prüfen';
        $definition = $this->defineHuman('freigabe_link', 'Rechnung freigeben', [
            ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => ['de' => $title], 'text' => ['de' => 'Bitte prüfen']],
        ], [['command' => 'record.search', 'table' => 'rechnungen']]);

        $this->browse(function (Browser $browser) use ($definition, $title): void {
            $this->login($browser, self::ADMIN)->visit('/admin/processes/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-flow-form-section')
                ->waitForTextIn('[data-flow-form-part="steps"]', '1 Schritt', 15);
            $this->expandSection($browser, 'data-flow-form-part="steps"')
                ->waitForTextIn('[data-flow-form-part="steps"]', 'Aufgabe für Menschen (die startende Person): Freigeben oder ablehnen: '.$title, 15);
            $browser->clickAtXPath("//*[@data-flow-form-part='steps']//*[contains(@class, 'fi-fo-repeater-item-header')][contains(., 'Aufgabe für Menschen')]")
                ->waitForText('Zu welchem Datensatz', 15);
            // Native Auswahl im offenen Eintrag; sein Schlüssel ist unbekannt.
            $record = (string) $browser->driver->executeScript("return [...document.querySelectorAll('[data-flow-form-part=\"steps\"] select[id$=\".record\"]')].find(s => s.offsetParent !== null)?.id ?? '';");
            $this->assertNotSame('', $record);
            $browser->select('select[id="'.$record.'"]', 'param(rechnung)')->pause(800);
            $this->assertSame('param(rechnung)', $browser->value('select[id="'.$record.'"]'));
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $version = $definition->refresh()->latestVersion();
        $this->assertSame('param(rechnung)', $version?->document()['steps'][0]['record'] ?? null);
        app(ProcessApproval::class)->approve($version, $this->admin);
        $this->start($definition->refresh(), $this->admin);
        $task = HumanTask::query()->sole();
        $this->assertSame((string) $this->invoice, $task->record_key);

        $this->browse(function (Browser $browser) use ($task): void {
            $browser->visit('/admin/my-tasks/'.$task->uuid)
                ->waitForText('Bitte prüfen', 15)
                ->assertSee('Rechnungen: R-1');
            $link = $browser->driver->executeScript("const a = [...document.querySelectorAll('a')].find(a => a.innerText.includes('Rechnungen: R-1')); return a ? [a.getAttribute('href'), a.getAttribute('target')] : null;");
            $this->assertIsArray($link);
            $this->assertStringContainsString('/admin/data/rechnungen', (string) $link[0]);
            $this->assertSame('_blank', $link[1]);
        });
    }

    /** PRZ-11: Eingabe: „Ausfüllen“ zeigt die Felder der Beschreibung, der Wert steht dem nächsten Schritt bereit; wer nicht zugewiesen ist, bekommt „Nicht gefunden“. */
    public function test_an_input_task_passes_its_values_on_and_stays_hidden_from_others(): void
    {
        $definition = $this->defineHuman('eingabe', 'Mahnstufe festlegen', [
            ['id' => 'antrag', 'block' => 'human', 'kind' => 'input', 'to' => ['starter' => true], 'as' => 'antrag',
                'title' => ['de' => 'Mahnstufe für {{param(rechnung).nummer}} festlegen'],
                'fields' => [['name' => 'stufe', 'type' => 'number', 'required' => true, 'default' => '2', 'label' => ['de' => 'Stufe']]]],
            ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '@antrag.stufe']],
        ]);
        $this->standardUser(self::STARTER);
        $instance = $this->start($definition, $this->admin);
        $task = HumanTask::query()->sole();

        $this->browse(function (Browser $browser) use ($instance, $task): void {
            $this->login($browser, self::STARTER)
                ->visit('/admin/my-tasks/'.$task->uuid)
                ->waitForText('Nicht gefunden', 15)
                ->assertDontSee('Mahnstufe für R-1 festlegen');
            $browser->driver->manage()->deleteAllCookies();

            $this->login($browser, self::ADMIN)
                ->visit('/admin/my-tasks/'.$task->uuid)
                ->waitForText('Mahnstufe für R-1 festlegen', 15);
            $this->clickVisibleButton($browser, 'Ausfüllen')
                ->waitFor('.fi-modal-window input[id$=".stufe"]', 10)
                ->assertInputValue('.fi-modal-window input[id$=".stufe"]', '2')
                ->clear('.fi-modal-window input[id$=".stufe"]')
                ->type('.fi-modal-window input[id$=".stufe"]', '4')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Absenden')
                ->waitForText('Aufgabe erledigt', 15);
            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSee('Eingegeben durch');
        });

        $this->assertSame(4, $this->level());
    }

    /** PRZ-12: To-do aus `task.create` ohne Warten: Art „Erledigen“, „Erledigt“ nach einer Nachfrage. */
    public function test_a_todo_from_task_create_is_done_without_a_waiting_process(): void
    {
        $definition = $this->defineHuman('todo', 'Rechnung zustellen', [
            ['id' => 'aufgabe', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true],
                'title' => ['de' => 'Rechnung {{param(rechnung).nummer}} persönlich zustellen'], 'timeout' => ['days' => 2]],
        ], [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'task.create']]);
        $instance = $this->start($definition, $this->admin);
        $this->assertSame(ProcessInstance::DONE, $instance->status, 'Niemand wartet auf ein To-do.');
        $task = HumanTask::query()->sole();

        $this->browse(function (Browser $browser) use ($task): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/my-tasks/'.$task->uuid)
                ->waitForText('Rechnung R-1 persönlich zustellen', 15)
                ->assertSee('Erledigen')
                ->assertMissing('[data-process-task-link]');
            $this->clickVisibleButton($browser, 'Erledigt')
                ->waitForText('Soll die Aufgabe als erledigt markiert werden?', 10)
                ->pause(300);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText('Aufgabe erledigt', 15);
        });

        $this->assertSame(HumanTask::DONE, $task->refresh()->status);
    }

    /** PRZ-15: Ein Prozess wartet auf seinen Unterprozess: Zustand und Link „Zum Unterprozess“, dort „Aufgerufen von“; endet der Unterprozess, läuft der Aufrufer von selbst weiter. */
    public function test_a_caller_waits_for_its_subprocess_and_continues_when_it_ends(): void
    {
        $this->defineHuman('pruefen', 'Rechnung prüfen', [
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
        ]);
        $caller = $this->defineHuman('aufrufen', 'Rechnung bearbeiten', [
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)'], 'as' => 'pruefung'],
            ['id' => 'danach', 'block' => 'if', 'condition' => '@pruefung.done', 'then' => [
                ['id' => 'fertig', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '5']],
            ]],
        ], [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen'], ['command' => 'process.start', 'process' => 'pruefen']]);
        $instance = $this->start($caller, $this->admin);
        $callee = $instance->callees()->sole();
        $this->assertSame(ProcessInstance::WAITING_CALL, $instance->displayStatus());

        $this->browse(function (Browser $browser) use ($instance, $callee): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-call]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Unterprozess')
                ->assertSeeIn('[data-process-wait-call]', 'Wartet auf den Unterprozess „Rechnung prüfen“.')
                ->assertMissing('[data-process-wake]')
                ->assertSee('Unterprozesse')
                ->assertPresent('a[href$="/admin/process-instances/'.$callee->uuid.'"]')
                ->click('[data-process-call-link]')
                ->waitForLocation('/admin/process-instances/'.$callee->uuid, 15)
                ->waitForText('Aufgerufen von', 15)
                ->assertSee('Rechnung bearbeiten');

            // Die Wartezeit des Unterprozesses ist um; ohne Cron weckt das Öffnen seiner Seite, dann läuft der Aufrufer.
            $callee->update(['wake_at' => now()->subMinute()]);

            $browser->visit('/admin/process-instances/'.$callee->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertMissing('[data-process-wait-call]');
        });

        $this->assertSame(5, $this->level());
    }

    /** PRZ-16: Menge in einem Prozess: je Treffer eine Transaktion, Zähler auf der Seite der Instanz; der Zeitplan steht auf der Seite des Prozesses. */
    public function test_a_process_works_through_a_set_and_shows_its_schedule(): void
    {
        app(RecordWriter::class)->create($this->table(), ['nummer' => 'R-2', 'mahnstufe' => 1]);
        $definition = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => 'alle', 'kind' => 'process', 'name' => ['de' => 'Alle mahnen']]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'alle',
            'trigger' => ['on' => 'manual'],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => 'mahnstufe < 5'],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                    ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
                ]],
            ],
        ]]);
        app(ProcessApproval::class)->approve($version, $this->admin);
        $definition->refresh();
        ScheduledTask::query()->create(['type' => ProcessStartTask::KEY, 'parameters' => [ProcessStartTask::PARAMETER => $definition->uuid], 'frequency' => 'daily', 'at_time' => '06:00']);
        $schedule = ProcessDefinitionInfolist::schedule($definition)[0];

        $this->actingAs($this->admin);
        $instance = app(ProcessService::class)->start($definition, [], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status, (string) $instance->message);

        $this->browse(function (Browser $browser) use ($instance, $schedule, $definition): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-counters]', 20)
                ->assertSeeIn('[data-process-counters]', 'Je Treffer: 2 verarbeitet · 0 mit Fehler')
                ->visit('/admin/processes/'.$definition->uuid)
                ->waitFor('[data-process-summary]', 15)
                ->assertSee('Zeitplan')
                ->assertSee($schedule)
                ->visit('/admin/processes/'.$definition->uuid.'/edit')
                ->waitFor('[data-process-json-section]', 15);
            // Das JSON ist beim Bearbeiten eingeklappt (P5.3a); sein Hinweis steht darin.
            $this->expandSection($browser, 'data-process-json-section')
                ->waitForText('„call“ startet einen anderen Prozess', 15);
        });

        $this->assertSame(1, $this->level());
    }

    /** PRZ-20: Wer „Prozesse: überwachen“ hat, sieht die Liste „Überwachung“, öffnet fremde Instanzen und bricht ab, überspringt aber keine Wartezeit. */
    public function test_a_monitoring_person_sees_the_list_and_controls_instances_of_others(): void
    {
        $instance = $this->start($this->define(), $this->admin);
        $role = Role::query()->create(['name' => 'Aufsicht', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo(ProcessPermissions::MONITOR);
        $this->activeUser(self::LEADER)->assignRole($role);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::LEADER)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Überwachung')
                ->visit('/admin/process-instances')
                ->waitForText('Rechnung nachfassen', 20)
                ->assertSee('Überwachung')
                ->assertSee('Wartet')
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wake-at]', 20)
                ->assertMissing('[data-process-wake]')
                ->click('[data-process-cancel]')
                ->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitFor('[data-process-monitor][data-status="cancelled"]', 30);
        });

        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $this->assertSame(0, $this->level());
    }

    /** PRZ-21: Ein an einem Fehler gescheiterter Schritt lässt sich nach behobener Ursache wiederholen; das Protokoll nennt „Versuch 2“. */
    public function test_a_failed_step_is_retried_after_the_cause_is_fixed(): void
    {
        // Eindeutige Kennung: Solange die zweite Rechnung sie trägt, scheitert der zweite Schritt und das Stück rollt zurück.
        app(DynamicSchemaService::class)->addField($this->table(), ['name' => 'kennung', 'label' => 'Kennung', 'type' => 'string', 'is_unique' => true]);
        $other = (int) app(RecordWriter::class)->create($this->table(), ['nummer' => 'R-2', 'kennung' => 'K-1'])->id;
        $instance = $this->start($this->defineHuman('kennzeichnen', 'Rechnung kennzeichnen', [
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '4']],
            ['id' => 'kennzeichnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['kennung' => "'K-1'"]],
        ]), $this->admin);
        $this->assertSame(ProcessInstance::FAILED, $instance->status);
        $this->assertSame(0, $this->level());

        $this->browse(function (Browser $browser) use ($instance, $other): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-retry-hint]', 20)
                ->assertSeeIn('[data-process-status]', 'Fehlgeschlagen')
                ->assertSeeIn('[data-process-retry-hint]', 'Ist die Ursache des Fehlers behoben');

            app(RecordWriter::class)->update(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($other), ['kennung' => 'K-2']);

            $browser->click('[data-process-retry]')
                ->waitForText('Soll der Schritt wiederholt werden?', 10)
                ->assertSee('Beheben Sie zuerst die Ursache')
                ->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig')
                ->assertMissing('[data-process-retry-hint]')
                ->waitForText('Versuch 2', 15);
        });

        $this->assertSame(4, $this->level());
        $this->assertSame(1, $instance->refresh()->attempt());
    }

    /** PRZ-22: „Zurücknehmen“ an der obersten Instanz nimmt den Unterprozess mit zurück; am Unterprozess gibt es den Knopf nicht. */
    public function test_a_process_is_undone_together_with_its_subprocess(): void
    {
        $this->defineHuman('pruefen', 'Rechnung prüfen', [
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '4']],
        ]);
        $caller = $this->start($this->defineHuman('aufrufen', 'Rechnung bearbeiten', [
            ['id' => 'status', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['status' => "'geprüft'"]],
            ['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']],
        ], [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen'], ['command' => 'process.start', 'process' => 'pruefen']]), $this->admin);
        $callee = $caller->callees()->sole();
        $this->assertSame([ProcessInstance::DONE, ProcessInstance::DONE, 4], [$caller->refresh()->status, $callee->status, $this->level()]);

        $this->browse(function (Browser $browser) use ($caller, $callee): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$callee->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->assertDontSee('Zurücknehmen')
                ->visit('/admin/process-instances/'.$caller->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20);
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitForText('Prozess zurücknehmen', 10)
                ->assertSeeIn('[data-process-undo-subprocesses]', 'Mit zurückgenommen wird 1 Unterprozess.')
                ->pause(600);
            $this->clickVisibleButton($browser, '1 Datensatz zurücknehmen')
                ->waitFor('[data-process-monitor][data-status="undone"]', 30)
                ->assertSeeIn('[data-process-status]', 'Zurückgenommen');
        });

        $this->assertSame(0, $this->level());
        $this->assertSame(ProcessInstance::UNDONE, $callee->refresh()->status);
    }

    /**
     * PRZ-41: Formular „Ablauf“ eines Prozesses über dem JSON: drei Teile mit Kurzangabe, ein Schritt ohne Baustein ist
     * allein gesperrt („Nur im JSON“), ein im Formular ergänzter Schritt steht nach dem Speichern im JSON (P5.3a).
     */
    public function test_the_steps_form_of_a_process_shows_its_parts_and_writes_the_json(): void
    {
        $definition = $this->define(approve: false);
        $document = (array) $definition->latestVersion()?->document();
        $foreign = ['id' => 'deckel', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen', 'where' => 'mahnstufe > 5', 'values' => ['mahnstufe' => '5']];
        $document['steps'][] = $foreign;
        $definition->latestVersion()?->update(['definition' => $document]);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/processes/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15)
                ->assertPresent('[data-flow-form-section] section.fi-collapsed');
            $this->expandSection($browser, 'data-flow-form-section')
                ->waitForTextIn('[data-flow-form-part="steps"]', '3 Schritte', 15)
                ->assertSeeIn('[data-flow-form-part="params"]', 'rechnung')
                ->assertSeeIn('[data-flow-form-part="trigger"]', 'Von Hand, nach Zeitplan oder als Unterprozess')
                ->assertDontSee('Dieses JSON ist kein Prozess, den das Formular darstellen kann.');
            $this->expandSection($browser, 'data-flow-form-part="steps"')
                ->waitForTextIn('[data-flow-form-part="steps"]', 'Warten: 3 Tage', 15)
                ->assertSeeIn('[data-flow-form-part="steps"]', 'Nur im JSON: record.update_where');
            $this->clickVisibleButton($browser, 'Schritt hinzufügen')
                ->waitForTextIn('[data-flow-form-part="steps"]', 'Neuer Schritt', 15)->pause(600);
            // Native Auswahl im neuen, offenen Eintrag; sein Schlüssel ist unbekannt.
            $type = (string) $browser->driver->executeScript("return [...document.querySelectorAll('[data-flow-form-part=\"steps\"] select[id$=\".type\"]')].find(s => s.value === '' && s.offsetParent !== null)?.id ?? '';");
            $this->assertNotSame('', $type);
            $browser->select('select[id="'.$type.'"]', 'end')
                ->waitForTextIn('[data-flow-form-part="steps"]', '4 Schritte', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $saved = (array) $definition->refresh()->latestVersion()?->document();
        $this->assertSame(['warten', 'mahnen', 'deckel', 'end'], array_column($saved['steps'], 'id'));
        $this->assertEquals($foreign, $saved['steps'][2]);
        $this->assertSame(['days' => 3], $saved['steps'][0]['for']);
    }

    /**
     * PRZ-46: Assistent auf der Seite eines Prozesses (B-051 P6b.2a, Nr. 100); der Entwurf kommt mit „Übernehmen“ ins JSON,
     * der Blockeditor folgt, „Rückgängig“ stellt beides wieder her, gespeichert ist nichts.
     */
    public function test_the_process_assistant_puts_its_draft_into_json_and_block_editor_and_undo_restores_it(): void
    {
        $definition = $this->define(approve: false);
        $this->enableAssistant();
        // Gespräch wie nach einer Runde gespeichert (FlowFormAssistant): fünf statt drei Tage warten.
        $session = AssistantSession::query()->create(['user_id' => $this->admin->id, 'app_id' => $this->table()->app_id, 'mode' => AgentMode::Design->value,
            'context' => ['assistant' => FlowFormProfile::ASSISTANT, 'subject' => (string) $definition->id],
            'title' => 'Fünf Tage warten', 'language' => 'de']);
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'kind' => null, 'blocks' => [['type' => 'text', 'text' => 'Fünf Tage warten']]]);
        $session->assistant_messages()->create(['role' => AgentMessage::ASSISTANT, 'kind' => AssistantMessage::ANSWER, 'blocks' => [['type' => 'text', 'text' => 'Der Prozess wartet jetzt fünf Tage, bevor er mahnt.']]]);
        $draft = (array) $definition->latestVersion()?->document();
        unset($draft['effect']);
        $draft['steps'][0]['for'] = ['days' => 5];
        RunProposal::store($session, [...$draft, 'name' => ['de' => 'Rechnung nachfassen']]);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/processes/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-flow-form-section')
                ->waitForTextIn('[data-flow-form-part="steps"]', '2 Schritte', 15);
            $this->expandSection($browser, 'data-flow-form-part="steps"')
                ->waitForTextIn('[data-flow-form-part="steps"]', 'Warten: 3 Tage', 15);
            $browser->script('window.scrollTo(0, 0);');
            $browser->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Assistent für Prozesse')
                ->assertSeeIn('[data-assistant-dock-panel]', 'Der Prozess wartet jetzt fünf Tage, bevor er mahnt.')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Prüfung: ohne Fehler')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Wartet 5 Tage.')
                ->click('[data-assistant-apply]')
                ->waitForTextIn('[data-assistant-dock-panel]', 'Übernommen: Der Prozess steht im Formular.', 15)
                ->waitForTextIn('[data-flow-form-part="steps"]', 'Warten: 5 Tage', 15)
                ->assertMissing('[data-assistant-apply]');
            $this->assertStringContainsString('"days": 5', $this->editorJson($browser));
            $browser->click('[data-assistant-dock-undo]')
                ->waitForTextIn('[data-assistant-dock-panel]', 'Rückgängig gemacht', 15)
                ->waitForTextIn('[data-flow-form-part="steps"]', 'Warten: 3 Tage', 15);
            $this->assertStringContainsString('"days": 3', $this->editorJson($browser));
        });

        // Übernehmen schreibt nur ins Formular; gespeichert wird erst mit „Speichern“.
        $this->assertSame(1, $definition->refresh()->versions()->count());
        $this->assertSame(['days' => 3], ((array) $definition->latestVersion()?->document())['steps'][0]['for']);
    }

    /**
     * PRZ-49/PRZ-50 (B-272 W1): „Workflow starten“ im Dialog „Workflows“ der Zeile mit dem Dialog der Parameter (Person, Auswahlliste);
     * die gewählte Person bekommt die Aufgabe, der Abschnitt „Workflows“ zeigt die Instanz, „Zurückziehen“ bricht ab.
     */
    public function test_a_workflow_starts_by_hand_at_the_record_and_is_withdrawn_in_the_workflows_dialog(): void
    {
        $definition = $this->approvalFlow();
        $role = Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo(DataPermissions::name('rechnungen', 'view'));
        $leader = $this->activeUser(self::LEADER)->assignRole($role);
        $leader->update(['name' => 'Lea Leitung']);
        $prefix = self::NESTED.'p'.$definition->id.'.';

        $this->browse(function (Browser $browser) use ($prefix): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/rechnungen')->waitForText('R-1', 15);
            $this->rowAction($browser, 'R-1', 'Workflows')
                ->waitForText('Für diesen Datensatz gibt es noch keine Workflows.', 15)
                ->pause(600);
            $this->clickVisibleButton($browser, 'Workflow starten')
                ->waitForText('Was dieser Prozess tut', 15)
                ->assertSee('Läuft für einen Datensatz in „Rechnungen“')
                ->assertSee('Auswahl: hoch, normal');
            $this->pickOption($browser, $prefix.'pruefer', 'Lea Leitung');
            $browser->select('select[id="'.$prefix.'prioritaet"]', 'hoch');
            $this->clickVisibleButton($browser, 'Starten')
                ->waitForText('„Freigabe einholen“ gestartet', 15)
                // Zurück in der Übersicht, der neue Workflow steht gleich darin.
                ->waitFor('[data-record-workflows] [data-workflow]', 15)
                ->assertSeeIn('[data-record-workflows]', 'Laufend')
                ->assertSeeIn('[data-record-workflows]', 'Lea Leitung')
                ->assertSeeIn('[data-record-workflows]', 'Wartet auf Aufgabe');
            $browser->click('[data-workflow-withdraw]')
                ->waitForText('Soll der Workflow zurückgezogen werden?', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText('zurückgezogen', 15);
        });

        $instance = $definition->instances()->sole();
        $this->assertSame([ProcessInstance::MANUAL, ProcessInstance::CANCELLED, $leader->id], [$instance->origin, $instance->status, (int) ($instance->params['pruefer'] ?? 0)]);
        $this->assertSame('hoch', $instance->params['prioritaet'] ?? null);
        $this->assertSame(HumanTask::CANCELLED, HumanTask::query()->sole()->status);
    }

    /** PRZ-51 (B-272 W1): Für zwei markierte Rechnungen je eine Instanz; wo der Workflow schon läuft, übersprungen. */
    public function test_marked_records_start_one_workflow_each(): void
    {
        $definition = $this->approvalFlow();
        $second = (int) app(RecordWriter::class)->create($this->table(), ['nummer' => 'R-2', 'mahnstufe' => 0])->id;
        $this->actingAs($this->admin);
        app(ProcessService::class)->startManually($definition, $this->table(), [$second], ['pruefer' => $this->admin->id], $this->admin);
        $prefix = self::MODAL.'p'.$definition->id.'.';

        $this->browse(function (Browser $browser) use ($second, $prefix): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/rechnungen')->waitForText('R-2', 15);
            $browser->clickAtXPath("(//input[contains(@class, 'fi-ta-record-checkbox')][@value='{$this->invoice}'])[1]")->pause(300)
                ->clickAtXPath("(//input[contains(@class, 'fi-ta-record-checkbox')][@value='{$second}'])[1]")->pause(300);
            // Die Sammelaktion ist ein Knopf mit Text; die Zeilen haben nur „Workflows“.
            $browser->driver->executeScript("[...document.querySelectorAll('button')].find(b => b.offsetParent !== null && b.textContent.trim() === 'Workflow starten').click();");
            $browser->waitForText('Für 2 markierte Datensätze, je Datensatz einer (höchstens 50).', 15);
            $this->pickOption($browser, $prefix.'pruefer', $this->admin->name);
            $this->clickVisibleButton($browser, 'Starten')
                ->waitForText('„Freigabe einholen“ gestartet', 15)
                ->assertSee('1 Datensatz übersprungen: Der Workflow läuft dort schon.');
        });

        $this->assertEqualsCanonicalizing([(string) $this->invoice, (string) $second], $definition->instances()->pluck('record_key')->map(static fn (mixed $key): string => (string) $key)->all());
    }

    /**
     * PRZ-56 (B-272 W2): „Muster einschalten“ unter „Automatisierung › Prozesse“: App, Tabelle und Muster, „So läuft es
     * ab“, die Kopie ist freigegeben und zeigt ihre Herkunft; ein zweites Mal nennt der Dialog die vorhandene Kopie und
     * schlägt Name „(2)“ und Schlüssel „_2“ vor.
     */
    public function test_a_pattern_is_enabled_from_the_process_list_and_shows_its_origin(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/processes')->waitForText('Muster einschalten', 15);
            $this->openPatternDialog($browser);
            $this->pickOption($browser, self::MODAL.'table', 'Rechnungen');
            $browser->pause(600)->select('select[id="'.self::MODAL.'pattern"]', 'approval')
                ->waitForText('So läuft es ab', 15)
                ->assertSee('Person, beim Start gewählt')
                ->assertSee('Gleich freigeben und aktivieren');
            $this->assertSame('approval_rechnungen', $browser->inputValue('[id="'.self::MODAL.'key"]'));
            $this->clickVisibleButton($browser, 'Einschalten')
                ->waitForText('Muster eingeschaltet', 15);

            $definition = ProcessDefinition::query()->where('key', 'approval_rechnungen')->sole();
            $browser->visit('/admin/processes/'.$definition->uuid.'/edit')
                ->waitForText('Freigabe einholen, Fassung 1', 15);

            $browser->visit('/admin/processes')->waitForText('Muster einschalten', 15);
            $this->openPatternDialog($browser);
            $this->pickOption($browser, self::MODAL.'table', 'Rechnungen');
            $browser->pause(600)->select('select[id="'.self::MODAL.'pattern"]', 'approval')
                ->waitForText('Für diese Tabelle ist das Muster schon eingeschaltet: „Freigabe einholen“.', 15);
            $this->assertSame('approval_rechnungen_2', $browser->inputValue('[id="'.self::MODAL.'key"]'));
        });

        $definition = ProcessDefinition::query()->where('key', 'approval_rechnungen')->sole();
        $this->assertSame(['approval', 1, 1, true], [$definition->pattern, $definition->pattern_version, $definition->current_version, $definition->is_active]);
    }

    /**
     * PRZ-57 (B-272 W2): Im Table-Designer „Zur Kenntnis mit Bestätigung“ an eine Rolle einschalten, am Datensatz starten;
     * das Protokoll der Instanz sagt „Noch keine Schritte“, die Rolle hat in „Meine Aufgaben“ nur „Zur Kenntnis
     * genommen“, die startende Person bekommt die Bemerkung.
     */
    public function test_an_acknowledgement_is_enabled_in_the_table_designer_and_confirmed_by_the_role(): void
    {
        $role = Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo(DataPermissions::name('rechnungen', 'view'));
        $this->standardUser(self::LEADER)->assignRole($role);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/table-designer/'.$this->table()->id.'/edit')
                ->waitForText('Muster einschalten', 15);
            $this->openPatternDialog($browser);
            $browser->select('select[id="'.self::MODAL.'pattern"]', 'acknowledge')
                ->waitFor('select[id="'.self::MODAL.'role"]', 15)
                ->select('select[id="'.self::MODAL.'role"]', 'Leitung')
                ->waitForText('So läuft es ab', 15)
                ->assertDontSee('Person, beim Start gewählt');
            $this->clickVisibleButton($browser, 'Einschalten')
                ->waitForText('Muster eingeschaltet', 15);

            $browser->visit('/admin/data/rechnungen')->waitForText('R-1', 15);
            $this->rowAction($browser, 'R-1', 'Workflows')->waitFor('[data-record-workflows]', 15)->pause(600);
            $this->clickVisibleButton($browser, 'Workflow starten')
                ->waitForText('Was dieser Prozess tut', 15)
                ->type('[id="'.self::NESTED.'p'.ProcessDefinition::query()->where('key', 'acknowledge_rechnungen')->value('id').'.note"]', 'Bitte ansehen')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Starten')
                ->waitForText('„Zur Kenntnis mit Bestätigung“ gestartet', 15);

            $instance = ProcessInstance::query()->sole();
            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-task]', 20)
                ->assertSee('Noch keine Schritte');
            $browser->driver->manage()->deleteAllCookies();

            $this->login($browser, self::LEADER)->visit('/admin/my-tasks');
            $this->clickRow($browser, 'Bitte zur Kenntnis nehmen: R-1 (Rechnungen)')
                ->waitForText('Bitte ansehen', 15)
                ->assertDontSee('Ablehnen');
            $this->clickVisibleButton($browser, 'Zur Kenntnis genommen')
                ->waitFor('.fi-modal-window textarea', 10)
                ->type('.fi-modal-window textarea', 'Gesehen')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Zur Kenntnis genommen')
                ->waitForText('Aufgabe erledigt', 15);
        });

        $this->assertEquals(['comment' => 'Gesehen'], HumanTask::query()->sole()->result);
        $this->assertSame(ProcessInstance::DONE, ProcessInstance::query()->sole()->status);
        $this->assertTrue($this->admin->notifications()->get()->contains(static fn ($n): bool => ($n->data['title'] ?? null) === 'Zur Kenntnis genommen: R-1 (Rechnungen)' && ($n->data['body'] ?? null) === 'Gesehen'));
    }

    /**
     * PRZ-63/PRZ-64/PRZ-66 (B-273 W3): Unter „Automatisierung › Übersicht“ steht der Prozess unter „Weitere“; über
     * „Gruppen“ eine Gruppe anlegen und aus der Liste bearbeiten (Adresse über die UUID), im Formular „Prozess“ zuordnen;
     * danach steht die Kachel unter der Gruppe. Reiter „Handlungsbedarf“ mit der fehlgeschlagenen Instanz und „Alle
     * anzeigen“ in die gefilterte Überwachung.
     */
    public function test_groups_order_the_tiles_and_needs_attention_leads_into_monitoring(): void
    {
        $definition = $this->define();
        $failed = $this->start($definition, $this->admin);
        $failed->forceFill(['status' => ProcessInstance::FAILED, 'finished_at' => now()])->save();
        $this->admin->forceFill(['current_app_id' => $this->table()->app_id])->save();

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Übersicht')
                ->visit('/admin/automation')
                ->waitFor('[data-automation-tile="nachfassen"]', 15)
                ->assertSee('Weitere')
                ->assertSee('Handlungsbedarf');

            $browser->clickAtXPath("//a[normalize-space(.)='Gruppen']")
                ->waitForText('Noch keine Gruppen', 15)
                ->visit('/admin/process-groups/create')
                ->waitFor('input[id="form.name.de"]', 15)
                ->select('select[id="form.app_id"]', (string) $this->table()->app_id)
                ->type('input[id="form.name.de"]', 'Mahnwesen')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitForText('Mahnwesen', 15);

            $this->clickRow($browser, 'Mahnwesen')
                ->waitFor('input[id="form.name.de"]', 15)
                ->assertInputValue('input[id="form.name.de"]', 'Mahnwesen')
                ->clear('input[id="form.name.de"]')
                ->type('input[id="form.name.de"]', 'Mahnwesen und Inkasso')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitForText('Mahnwesen und Inkasso', 15);

            $group = ProcessGroup::query()->sole();
            $browser->visit('/admin/processes/'.$definition->uuid.'/edit')
                ->waitFor('select[id="form.process_group_id"]', 15)
                ->select('select[id="form.process_group_id"]', (string) $group->id)
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitForText('Gespeichert', 15);

            $browser->visit('/admin/automation')
                ->waitFor('[data-automation-tile="nachfassen"]', 15)
                ->assertSee('Mahnwesen und Inkasso')
                ->assertDontSee('Weitere');

            $this->clickVisibleButton($browser, 'Handlungsbedarf')
                ->waitFor('[data-automation-section="failed"]', 15)
                ->assertSeeIn('[data-automation-section="failed"]', 'Rechnung nachfassen')
                ->clickAtXPath("//*[@data-automation-section='failed']//a[normalize-space(.)='Alle anzeigen']")
                ->waitForLocation('/admin/process-instances', 15)
                ->waitForText('Rechnung nachfassen', 15);
        });

        $this->assertSame(['de' => 'Mahnwesen und Inkasso'], ProcessGroup::query()->sole()->getTranslations('name'));
        $this->assertNotNull($definition->refresh()->process_group_id);
    }

    /**
     * PRZ-65/PRZ-67/PRZ-70 (B-273 W3): „Starten“ auf der Kachel öffnet den Startdialog; eine inaktive Definition sieht
     * die Verwaltung abgeblendet mit „Inaktiv“ und „Bearbeiten“, die Karte „Automatisierung“ auf dem Dashboard nicht.
     */
    public function test_the_tile_opens_the_start_dialog_and_managers_see_inactive_definitions_dimmed(): void
    {
        $definition = $this->define();
        $this->admin->forceFill(['current_app_id' => $this->table()->app_id])->save();

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/automation')
                ->waitFor('[data-automation-tile="nachfassen"]', 15)
                ->click('[data-automation-tile="nachfassen"] .saft-automation-tile-foot button')
                ->waitForText('Was dieser Prozess tut', 15)
                ->assertSee('Wartet 3 Tage.');

            $definition->forceFill(['is_active' => false])->save();
            $browser->visit('/admin/automation')
                ->waitFor('[data-automation-tile="nachfassen"][data-automation-inactive]', 15)
                ->assertSeeIn('[data-automation-tile="nachfassen"]', 'Inaktiv')
                ->clickAtXPath("//*[@data-automation-tile='nachfassen']//a[normalize-space(.)='Bearbeiten']")
                ->waitForLocation('/admin/processes/'.$definition->uuid.'/edit', 15);

            $browser->visit('/admin')
                ->waitForText('Automatisierung', 15)
                ->assertMissing('[data-automation-tile="nachfassen"]');
        });
    }

    /**
     * PRZ-74/PRZ-75/PRZ-78 (B-273 W4): Im Formular der Gruppe „Starten dürfen: Rollen“ eine Rolle ankreuzen; die
     * Matrix „Wer darf was“ zeigt die Zelle „über die Gruppe“ und die deklarierte Wirkung, und eine Person der Rolle
     * sieht die Kachel ohne Recht je Definition (additiv).
     */
    public function test_a_group_start_right_is_granted_in_the_group_form_and_shown_in_the_matrix(): void
    {
        $definition = $this->define();
        $appId = $this->table()->app_id;
        $group = ProcessGroup::query()->create(['app_id' => $appId, 'name' => ['de' => 'Mahnwesen']]);
        $definition->forceFill(['process_group_id' => $group->id])->save();
        $role = Role::query()->create(['name' => 'Sachbearbeitung', 'guard_name' => 'web', 'app_id' => $appId]);
        $starter = $this->activeUser(self::STARTER);
        $starter->forceFill(['current_app_id' => $appId])->save();
        $starter->assignRole($role);
        $this->admin->forceFill(['current_app_id' => $appId])->save();

        $this->browse(function (Browser $browser) use ($group): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-groups/'.$group->uuid.'/edit')
                ->waitForText('Starten dürfen: Rollen', 15)
                ->clickAtXPath("//label[.//*[normalize-space(.)='Sachbearbeitung']]//input[@type='checkbox']")
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitForText('Gespeichert', 15);

            $browser->visit('/admin/automation')
                ->waitFor('[data-automation-tile="nachfassen"]', 15)
                ->clickAtXPath("//a[normalize-space(.)='Wer darf was']")
                ->waitFor('[data-rights-matrix]', 15)
                ->assertSeeIn('[data-rights-matrix]', 'Mahnwesen')
                ->assertSeeIn('[data-rights-matrix]', 'Sachbearbeitung')
                ->assertPresent('[data-rights-row="nachfassen"] [data-rights-start="group"]')
                ->assertSeeIn('[data-rights-row="nachfassen"] [data-rights-effect]', 'Datensätze ändern: Rechnungen (record.update)')
                ->assertPresent('[data-rights-legend]');

            $this->logout($browser);
            $this->login($browser, self::STARTER)
                ->visit('/admin/automation')
                ->waitFor('[data-automation-tile="nachfassen"]', 15)
                ->assertDontSee('Wer darf was');
        });

        $this->assertTrue($role->refresh()->hasPermissionTo($group->startPermission()));
        $this->assertFalse($role->hasPermissionTo($definition->runPermission()));
    }

    /** Den Dialog „Muster einschalten“ öffnen (Kopfaktion; auf schmalen Seiten im Menü der Aktionen). */
    private function openPatternDialog(Browser $browser): Browser
    {
        $this->clickVisibleButton($browser, 'Muster einschalten');

        return $browser->waitForText('Einschalten', 15)->pause(600);
    }

    private function enableAssistant(): void
    {
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();
    }

    /** JSON im Feld „Definition“ des Formulars, wie Livewire es hält. */
    private function editorJson(Browser $browser): string
    {
        return (string) $browser->driver->executeScript("return window.Livewire.all().map(c => { try { return c.\$wire.get('data.document'); } catch (e) { return null; } }).find(v => typeof v === 'string') ?? '';");
    }

    /** Eingeklappten Abschnitt öffnen (Filament: Ereignis expand-section mit der id des Abschnitts). */
    private function expandSection(Browser $browser, string $marker): Browser
    {
        $browser->script("const el = document.querySelector('[{$marker}]'); window.dispatchEvent(new CustomEvent('expand-section', {detail: {id: el.id}}));");

        return $browser->pause(400);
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
     * Prozess mit Schritten für Menschen (B-142 P3.3), von Hand mit der Rechnung als Parameter.
     *
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array<string, mixed>>  $effect
     */
    private function defineHuman(string $key, string $name, array $steps, array $effect = [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']]): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => $key, 'kind' => 'process', 'name' => ['de' => $name]]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => $key,
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true, 'label' => ['de' => 'Rechnung']]],
            'effect' => $effect,
            'steps' => $steps,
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

    /** Prozess „Freigabe einholen“ für eine Rechnung, von Hand am Datensatz, an die gewählte Person (B-272 W1). */
    private function approvalFlow(): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => 'freigabe', 'kind' => 'process', 'name' => ['de' => 'Freigabe einholen']]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'freigabe',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'manual' => true],
            'params' => [
                ['name' => 'pruefer', 'type' => 'person', 'required' => true, 'label' => ['de' => 'Prüfer']],
                ['name' => 'prioritaet', 'type' => 'text', 'default' => "'normal'", 'options' => ['hoch', 'normal'], 'label' => ['de' => 'Priorität']],
            ],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['user' => 'param(pruefer)'], 'title' => ['de' => 'Rechnung {{nummer}} freigeben']],
            ],
        ]]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    private function level(): int
    {
        return (int) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoice)->getAttribute('mahnstufe');
    }
}
