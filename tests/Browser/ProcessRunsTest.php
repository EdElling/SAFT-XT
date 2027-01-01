<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolResultBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Agent\ProcessFormProfile;
use App\Ai\Agent\ProcessReviewProfile;
use App\Ai\FormAssistant\ProcessReviewAssistant;
use App\Ai\Proposals\RunProposal;
use App\Ai\Tools\ChooseRecordTool;
use App\Commands\Card;
use App\Commands\Messages\Mail;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Report;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Navigation\SystemMenus;
use App\Processes\AdHocActor;
use App\Processes\ApprovalWatch;
use App\Processes\HumanTasks;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Processes\ProcessSchedule;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Tasks\Types\ProcessStartTask;
use App\Work\WorkService;
use Carbon\CarbonImmutable;
use Facebook\WebDriver\WebDriverBy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Laravel\Dusk\Browser;
use Spatie\Permission\PermissionRegistrar;
use Tests\DuskTestCase;

/**
 * Läufe (Bereich LAU, B-142 P1a.2, P1b.1): Menü, Bearbeiten mit Zusammenfassung und Freigeben, Startdialog, Vorschau mit
 * Abwahl, eingefrorene Treffer in der Datenansicht, Hinweis auf eine schon offene Instanz, Abbrechen; Rücknahme und
 * Protokoll im Klartext, persönliche Läufe (anlegen, abschalten, kopieren), Zeitplan; verfallene Vorschau und Wartezeit in
 * den Einstellungen (B-223); Läufe des Assistenten (B-051 P6a.1a, Nr. 65): Freigabe mit Grenze und Abwahl, heikle
 * Schritte, Verwerfen, Anhalten und Fortsetzen, Rücknahme einer Folge, Reiter „Einmalig“; Auswahl und eigene
 * Routinen (B-051 P6a.1b, Nr. 66): Parameter „Datensatz“ im Vorschlag, für mich speichern, Antrag stellen, zurückziehen,
 * übernehmen und ablehnen, Auswahlkarte im Chat; feste Werte als Parameter beim Speichern (B-228). Die Vorschläge
 * entstehen ohne KI über ProcessService::propose(), die Auswahlkarte aus gespeicherten Nachrichten; Assistent auf der Seite
 * eines Laufs mit Übernehmen und Rückgängig (B-233), das Gespräch aus gespeicherten Nachrichten; Freigabe ungültig hält die
 * wartende Instanz an, „Version 1 neu freigeben“ löst sie (B-225, Nr. 83); Lauf ohne Auswahl mit Auswertung und E-Mail mit
 * Anhang, gelöste Datei kommt mit der Rücknahme zurück (B-142 P4.2, Nr. 92).
 */
class ProcessRunsTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string OWNER = 'eva@example.com';

    private const string ASSISTANT = 'sina@example.com';

    private User $admin;

    /** @var array<string, int> */
    private array $invoices = [];

    /** @var array<string, int> Lieferungen der Kunden (LAU-21) */
    private array $deliveries = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->superAdmin(self::ADMIN);

        app(DynamicSchemaService::class)->createTable(['name' => 'rechnungen', 'label' => 'Rechnungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen', 'label' => ['de' => 'Noch offen']], ['value' => 'bezahlt', 'label' => ['de' => 'Bezahlt']]]]],
            ['name' => 'faellig_am', 'label' => 'Fällig am', 'type' => 'date'],
            ['name' => 'mahnstufe', 'label' => 'Mahnstufe', 'type' => 'integer'],
        ]);

        foreach ([['R-1', 'offen', '2026-09-01'], ['R-2', 'offen', '2026-10-01'], ['R-3', 'bezahlt', '2026-09-01'], ['R-4', 'offen', '2026-11-30']] as [$nummer, $status, $faellig]) {
            $this->invoices[$nummer] = (int) app(RecordWriter::class)->create($this->table(), ['nummer' => $nummer, 'status' => $status, 'faellig_am' => $faellig, 'mahnstufe' => 0])->id;
        }
    }

    /** LAU-01 */
    public function test_menu_summary_and_approval(): void
    {
        $definition = $this->define(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Automatisierung')
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Läufe')
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnlauf', 15);
            $this->clickRow($browser, 'Mahnlauf')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Mahnt überfällige Rechnungen.')
                ->assertSeeIn('[data-process-summary]', 'Wählt Datensätze aus „Rechnungen“ nach einer Bedingung.')
                ->assertSeeIn('[data-process-summary]', '„Mahnstufe“ auf das Ergebnis von mahnstufe + 1')
                ->assertSeeIn('[data-process-summary]', '„Status“ auf „Noch offen“')
                ->assertDontSeeIn('[data-process-summary]', 'faellig_am < add_days');
            // Aufklappen; baut Livewire die Seite dazwischen neu auf, ist das <details> wieder zu (MySQL im CI).
            $browser->waitUsing(10, 300, static fn (): bool => (bool) $browser->script(<<<'JS'
                const detail = document.querySelector('[data-summary-detail]');
                if (! detail.open) { detail.querySelector('summary').click(); }
                return detail.open && detail.innerText.includes('faellig_am < add_days');
            JS)[0]);

            // Die Kopfaktionen liegen oben; nach dem Aufklappen der Bedingung ist die Seite weiter unten.
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Version 1 freigeben')
                ->waitForText('Datensätze ändern: Rechnungen (record.update)', 10)
                ->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText(__('processes.ui.approve.done', ['version' => 1]), 15);

            $this->assertSame(1, $definition->refresh()->current_version);
            $this->assertTrue($definition->is_active);
        });
    }

    /** LAU-02 */
    public function test_start_dialog_preview_with_deselection_and_confirm(): void
    {
        $this->define();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnlauf', 15);
            $this->rowAction($browser, 'Mahnlauf', 'Starten')
                ->waitForText('Was dieser Lauf tut', 10)
                ->assertSee('Wählt Datensätze aus „Rechnungen“ nach einer Bedingung.')
                ->assertSee('Stichtag');
            $this->clickVisibleButton($browser, 'Starten')
                ->waitFor('[data-preview-row="'.$this->invoices['R-2'].'"]', 30)
                ->assertPresent('[data-preview-row="'.$this->invoices['R-1'].'"]')
                ->assertMissing('[data-preview-row="'.$this->invoices['R-3'].'"]')
                ->assertMissing('[data-preview-row="'.$this->invoices['R-4'].'"]')
                ->click('[data-preview-toggle="'.$this->invoices['R-2'].'"]')
                ->waitForTextIn('[data-preview-confirm]', 'Bestätigen und 1 verarbeiten', 10)
                ->click('[data-preview-confirm]')
                ->waitUsing(60, 500, fn (): bool => ProcessInstance::query()->sole()->status === ProcessInstance::DONE)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig');
        });

        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        $this->assertSame(0, $this->value('R-2', 'mahnstufe'), 'In der Vorschau abgewählt.');
    }

    /** LAU-03 */
    public function test_frozen_hits_open_in_the_data_view(): void
    {
        $instance = $this->start($this->define(), $this->admin);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-data-link]', 30);
            // Die Instanzseite baut sich beim Laden noch neu auf (Livewire); im Browser in einem Zug klicken, sonst ist
            // das gefundene Element schon ersetzt („stale element“).
            $browser->script("document.querySelector('[data-process-data-link]').click();");
            $browser->waitForText('R-1', 20)
                ->assertSee('R-2')
                ->assertDontSee('R-3')
                ->assertDontSee('R-4');
        });
    }

    /** LAU-04 */
    public function test_an_open_instance_disables_start_and_is_cancelled_from_the_last_instance_column(): void
    {
        $definition = $this->define();
        $colleague = $this->superAdmin('carla@example.com');
        $colleague->update(['name' => 'Carla Kollegin']);
        $instance = $this->start($definition, $colleague);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnlauf', 15)
                ->assertSee('Carla Kollegin');
            // Starten gesperrt, solange die Instanz offen ist (Abnahme v0.16.0, Befund B5); „Letzte Instanz“ führt zu ihr.
            $row = "//tr[contains(@class, 'fi-ta-row')][contains(., 'Mahnlauf')]";
            $buttons = $browser->driver->findElements(WebDriverBy::xpath($row."//button[@aria-label='Starten' or contains(., 'Starten')][not(ancestor-or-self::*[contains(@class, 'saft-mobile-only')])]"));
            $this->assertNotEmpty($buttons);
            // Filament sperrt mit aria-disabled (nicht disabled), damit der Tooltip bleibt.
            $this->assertSame('true', $buttons[0]->getAttribute('aria-disabled'), 'Starten ist gesperrt.');
            $this->assertStringContainsString('Läuft schon: gestartet von Carla Kollegin', (string) $buttons[0]->getAttribute('x-tooltip'));
            $browser->clickAtXPath($row."//a[contains(@href, '/process-instances/')]")
                ->waitFor('[data-process-cancel]', 20)
                ->click('[data-process-cancel]')
                ->waitForText('Soll der Lauf abgebrochen werden?', 10)
                ->pause(300);
            // Dialog von SAFT statt Fenster des Browsers (Abnahme v0.16.0, Befund B4).
            $this->clickVisibleButton($browser, 'Ja')
                ->waitFor('[data-process-monitor][data-status="cancelled"]', 20);

            $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        });
    }

    /** LAU-06 */
    public function test_a_finished_run_shows_its_protocol_in_words_and_is_undone(): void
    {
        $definition = $this->define();
        $instance = $this->drive(app(ProcessService::class)->confirm($this->start($definition, $this->admin), [], $this->admin));
        $this->assertSame([ProcessInstance::DONE, 1, 1], [$instance->status, $this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $selectText = app(ProcessSummary::class)->stepTexts($definition->currentVersion()?->document() ?? [])['auswahl'];

        $this->browse(function (Browser $browser) use ($instance, $selectText): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->waitForText($selectText, 15);
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitForText('Lauf zurücknehmen', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, '2 Datensätze zurücknehmen')
                ->waitFor('[data-process-monitor][data-status="undone"]', 30)
                ->assertSeeIn('[data-process-status]', 'Zurückgenommen');
        });

        $this->assertSame([0, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    /** LAU-07 */
    public function test_a_person_creates_and_starts_a_personal_run(): void
    {
        $owner = $this->owner();
        $document = json_encode($this->personalDocument(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $this->browse(function (Browser $browser) use ($document): void {
            $this->login($browser, self::OWNER)
                ->visit('/admin/process-definitions')
                ->waitForText('Neuer persönlicher Lauf', 15)
                ->clickLink('Neuer persönlicher Lauf')
                ->waitForText('Definition (JSON)', 15);
            // Name und JSON über Livewire setzen (Code-Editor); die App ist vorbelegt.
            $browser->script(sprintf(
                "const page = Livewire.find(document.querySelector('.fi-page').getAttribute('wire:id')); page.set('data.name.de', 'Meine Mahnungen'); page.set('data.document', %s);",
                json_encode($document, JSON_THROW_ON_ERROR),
            ));
            $browser->waitForText('Wählt Datensätze aus „Rechnungen“ nach einer Bedingung.', 15);
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitUsing(15, 300, static fn (): bool => ProcessDefinition::query()->whereNotNull('owner_id')->exists());
            // Ein neuer persönlicher Lauf ist inaktiv; die Eigentümerin schaltet ihn unter „Bearbeiten“ ein.
            $browser->visit('/admin/process-definitions/'.ProcessDefinition::query()->whereNotNull('owner_id')->sole()->uuid.'/edit')
                ->waitForText('Definition (JSON)', 15)
                ->script("Livewire.find(document.querySelector('.fi-page').getAttribute('wire:id')).set('data.is_active', true);");
            $browser->pause(400);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitUsing(15, 300, static fn (): bool => (bool) ProcessDefinition::query()->whereNotNull('owner_id')->sole()->is_active)
                ->visit('/admin/process-definitions')
                ->waitForText('Meine Mahnungen', 15)
                ->assertSee('Persönlich · Eva Eigen')
                ->assertDontSee('(Entwurf)');
            $this->rowAction($browser, 'Meine Mahnungen', 'Starten')
                ->waitForText('Was dieser Lauf tut', 10);
            $this->clickVisibleButton($browser, 'Starten')
                ->waitFor('[data-preview-confirm]', 30)
                ->click('[data-preview-confirm]')
                ->waitFor('[data-process-monitor][data-status="done"]', 60);
        });

        $definition = ProcessDefinition::query()->where('owner_id', $owner->id)->sole();
        $this->assertSame([1, true], [$definition->current_version, $definition->is_active]);
        $this->assertSame([1, 1], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    /** LAU-08 */
    public function test_the_administration_switches_off_and_copies_a_personal_run(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Persönlich für', 15)
                ->assertSee('Eva Eigen')
                ->assertDontSee('Zeitplan entfernen');
            $this->clickVisibleButton($browser, 'Abschalten')
                ->waitForText('wieder einschalten', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText('Lauf abgeschaltet', 15);
            $this->clickVisibleButton($browser, 'Kopieren')
                ->waitForText('Kopieren als', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Kopieren')
                ->waitForText('„Kopie von Mahnen“ angelegt', 15);
        });

        $this->assertFalse($definition->refresh()->is_active);
        $this->assertContains(__('processes.notifications.personal_deactivated', ['name' => 'Mahnen']), $owner->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all());
        $copy = ProcessDefinition::query()->where('key', '!=', $definition->key)->whereNull('owner_id')->where('key', '!=', 'mahnlauf')->sole();
        $this->assertFalse($copy->is_active);
    }

    /** LAU-09 */
    public function test_the_owner_schedules_a_personal_run(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::OWNER)
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Kein Zeitplan', 15);
            $this->clickVisibleButton($browser, 'Zeitplan')
                ->waitForText('Zeitplan für „Mahnen“', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitForText('Zeitplan gespeichert', 15)
                ->waitForText('täglich um 06:00, nächster Start', 15);
        });

        $task = app(ProcessSchedule::class)->personalTask($definition);
        $this->assertNotNull($task);
        $this->assertSame([ProcessStartTask::KEY, $owner->id, true], [$task->type, $task->created_by, $task->is_active]);
    }

    /** LAU-10 */
    public function test_a_scheduled_task_starts_a_run_for_everyone_that_waits_for_confirmation(): void
    {
        $definition = $this->define();
        ScheduledTask::query()->update(['is_active' => false]);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/scheduled-tasks/create')
                ->waitForText('Art', 15);
            $browser->script("const page = Livewire.find(document.querySelector('.fi-page').getAttribute('wire:id')); page.set('data.type', 'process_start');");
            $browser->waitForText('Lauf', 15)
                ->script(sprintf("Livewire.find(document.querySelector('.fi-page').getAttribute('wire:id')).set('data.parameters.definition', '%s');", $definition->uuid));
            $browser->pause(600);
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitUsing(15, 300, static fn (): bool => ScheduledTask::query()->where('type', ProcessStartTask::KEY)->exists())
                ->visit('/admin/scheduled-tasks')
                ->waitForText('Prozess starten', 15);
            $row = "//tr[contains(@class, 'fi-ta-row')][contains(., 'Prozess starten')]";
            $browser->clickAtXPath($row."//button[@aria-label='Jetzt ausführen']")
                ->pause(400);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitUsing(20, 300, static fn (): bool => $definition->instances()->exists());

            $instance = $definition->instances()->sole();
            $this->assertSame([ProcessInstance::SCHEDULE, null], [$instance->origin, $instance->user_id]);
            $this->drive($instance);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="waiting"]', 20)
                ->assertSee('Zeitplan');
        });

        $this->assertSame(ScheduledTask::SUCCESS, ScheduledTask::query()->where('type', ProcessStartTask::KEY)->sole()->last_status);
        $this->assertContains(__('processes.notifications.scheduled_waiting', ['name' => 'Mahnlauf']), $this->admin->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all());
    }

    /** LAU-13 */
    public function test_an_expired_preview_no_longer_blocks_and_the_next_start_cancels_it(): void
    {
        $definition = $this->define();
        $colleague = $this->superAdmin('carla@example.com');
        $colleague->update(['name' => 'Carla Kollegin']);
        $old = $this->start($definition, $colleague);
        $old->update(['expires_at' => now()->subMinute()]);

        $this->browse(function (Browser $browser) use ($definition, $old): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnlauf', 15)
                ->assertSee('Verfallen');
            $this->rowAction($browser, 'Mahnlauf', 'Starten')
                ->waitForText('Was dieser Lauf tut', 10);
            $this->clickVisibleButton($browser, 'Starten')
                ->waitFor('[data-preview-row="'.$this->invoices['R-1'].'"]', 30)
                ->assertSeeIn('[data-process-expires]', 'Ohne Bestätigung verfällt die Vorschau am');

            $this->assertSame(ProcessInstance::CANCELLED, $old->refresh()->status);
            $this->assertSame(2, $definition->instances()->count());

            $browser->visit('/admin/process-instances/'.$old->uuid)
                ->waitFor('[data-process-monitor][data-status="cancelled"]', 20)
                ->assertSeeIn('[data-process-message]', 'Verfallen: Die Vorschau wurde nicht innerhalb von 24 Stunden bestätigt.')
                ->waitForText('Lauf verfallen', 15)
                ->assertSee('Vorschau nicht rechtzeitig bestätigt, Lauf abgebrochen.');
        });

        $this->assertContains(__('processes.notifications.expired', ['name' => 'Mahnlauf']), $this->titles($colleague));
    }

    /** LAU-14 */
    public function test_the_waiting_time_is_set_in_the_app_settings(): void
    {
        $definition = $this->define();
        $field = 'input[id="form.general.process_expire_hours"]';

        $this->browse(function (Browser $browser) use ($definition, $field): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/app-settings')
                ->waitFor($field, 15)
                ->assertSee('Läufe')
                ->assertInputValue($field, '24')
                ->clear($field)->type($field, '6')
                ->press('Änderungen speichern')
                ->waitUsing(15, 100, static fn (): bool => app(AppSettings::class)->refresh()->process_expire_hours === 6);

            $instance = $this->start($definition, $this->admin);
            $this->assertEqualsWithDelta(now()->addHours(6)->getTimestamp(), $instance->expires_at?->getTimestamp(), 60);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-expires]', 20)
                ->assertSeeIn('[data-process-expires]', AppLocale::dateTime($instance->expires_at) ?? '–');
        });
    }

    /** LAU-15 */
    public function test_a_proposal_is_approved_with_a_changed_limit_and_a_deselected_hit(): void
    {
        $instance = $this->propose($this->assistantUser());
        $this->assertSame(3, ((array) $instance->limits)['max_records']);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-approve]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Freigabe')
                ->assertSeeIn('[data-proposal-trial]', 'Gespeichert wurde nichts.')
                ->assertSeeIn('[data-process-expires]', 'Ohne Freigabe verfällt der Vorschlag am')
                ->assertPresent('[data-preview-row="'.$this->invoices['R-1'].'"]')
                ->assertPresent('[data-preview-row="'.$this->invoices['R-4'].'"]')
                ->assertMissing('[data-preview-row="'.$this->invoices['R-3'].'"]')
                ->assertInputValue('[data-proposal-max-records]', '3')
                // Die Seite baut sich beim Laden noch neu auf (Livewire, siehe LAU-03).
                ->pause(800)
                ->click('[data-preview-toggle="'.$this->invoices['R-2'].'"]')
                ->pause(800)
                ->clear('[data-proposal-max-records]')
                ->type('[data-proposal-max-records]', '5')
                ->click('[data-proposal-approve]')
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::DONE)
                ->waitFor('[data-process-monitor][data-status="done"]', 30)
                ->assertSeeIn('[data-process-status]', 'Fertig')
                ->assertMissing('[data-process-proposal]');
        });

        $instance->refresh();
        $this->assertSame(5, ((array) $instance->limits)['max_records']);
        $this->assertNotNull($instance->approved_at);
        $this->assertSame([1, 0, 1, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe'), $this->value('R-3', 'mahnstufe')]);
    }

    /** LAU-16 */
    public function test_a_risky_step_is_only_approved_with_its_checkbox(): void
    {
        $deleting = $this->proposalDocument("status = 'bezahlt'", []);
        $deleting['steps'][1]['do'] = [['id' => 'loeschen', 'block' => 'command', 'command' => 'record.delete']];
        $instance = $this->propose($this->assistantUser(['view', 'delete']), $deleting);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-risky-step="loeschen"]', 20)
                ->assertSeeIn('[data-process-approval]', 'Heikle Schritte, bitte einzeln bestätigen')
                ->assertSeeIn('[data-proposal-risky]', 'löscht Datensätze')
                ->pause(800)
                ->click('[data-proposal-approve]')
                ->waitForText('Bestätigen Sie jeden heiklen Schritt einzeln.', 10);
            $this->assertSame(ProcessInstance::PROPOSED, $instance->refresh()->status);

            $browser->click('[data-proposal-risky-step="loeschen"]')
                ->click('[data-proposal-approve]')
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::DONE)
                ->waitFor('[data-process-monitor][data-status="done"]', 30);
        });

        $this->assertNull($this->value('R-3', 'nummer'), 'R-3 liegt im Papierkorb.');
        $this->assertSame('R-1', $this->value('R-1', 'nummer'));
    }

    /** LAU-17 */
    public function test_a_proposal_is_rejected_after_a_confirmation(): void
    {
        $instance = $this->propose($this->assistantUser());

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-reject]', 20)
                ->pause(800)
                ->click('[data-proposal-reject]')
                ->waitForText('Soll die Ausführung verworfen werden?', 10)
                ->assertSee('Sie bleibt zum Nachvollziehen in der Liste stehen.')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitFor('[data-process-monitor][data-status="rejected"]', 20)
                ->assertSeeIn('[data-process-status]', 'Verworfen')
                ->assertMissing('[data-proposal-approve]');
        });

        $this->assertSame(ProcessInstance::REJECTED, $instance->refresh()->status);
        $this->assertSame([0, 0, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
    }

    /** LAU-18 */
    public function test_a_running_run_is_paused_and_resumed(): void
    {
        $user = $this->assistantUser();
        $instance = app(ProcessService::class)->approve($this->propose($user), $user);
        // Ohne Arbeit treibt die Seite den Lauf nicht weiter: Er steht auf „Läuft“, bis der Test ihn anhält.
        $work = $instance->work_item_id;
        $instance->update(['work_item_id' => null]);
        WorkItem::query()->whereKey($work)->delete();

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-pause]', 20)
                ->assertSeeIn('[data-process-status]', 'Läuft')
                ->pause(800)
                ->click('[data-process-pause]')
                ->waitFor('[data-process-monitor][data-status="paused"]', 20)
                ->assertSeeIn('[data-process-status]', 'Angehalten');
            $this->assertSame(ProcessInstance::PAUSED, $instance->refresh()->status);
            $this->assertSame([0, 0, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);

            $browser->waitFor('[data-process-resume]', 10)
                ->click('[data-process-resume]')
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::DONE)
                ->waitFor('[data-process-monitor][data-status="done"]', 30);
        });

        $this->assertSame([1, 1, 1], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
    }

    /** LAU-19 */
    public function test_a_sequence_is_undone_on_its_first_run_only(): void
    {
        $user = $this->assistantUser();
        $service = app(ProcessService::class);
        $first = $this->drive($service->approve($this->propose($user), $user));
        $next = $this->proposalDocument("status = 'offen' and mahnstufe >= 1", ['mahnstufe' => 'mahnstufe + 1'], 'Nochmals mahnen');
        $second = $this->drive($service->approve($this->propose($user, $next, $first), $user));
        $this->assertSame([ProcessInstance::DONE, ProcessInstance::DONE, 2], [$first->status, $second->status, $this->value('R-1', 'mahnstufe')]);

        $this->browse(function (Browser $browser) use ($first, $second): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$second->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->waitForText('Zum ersten Lauf der Folge', 10)
                ->assertDontSee('Zurücknehmen')
                ->clickLink('Zum ersten Lauf der Folge')
                ->waitForLocation('/admin/process-instances/'.$first->uuid, 15)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->assertDontSee('Zum ersten Lauf der Folge');
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitForText('Lauf zurücknehmen', 10)
                ->pause(400);
            $browser->driver->findElement(WebDriverBy::xpath("//button[contains(normalize-space(.), 'Datensätze zurücknehmen')]"))->click();
            $browser->waitFor('[data-process-monitor][data-status="undone"]', 30)
                ->assertSeeIn('[data-process-status]', 'Zurückgenommen');
        });

        $this->assertSame([0, 0, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
    }

    /** LAU-20 */
    public function test_assistant_runs_have_their_own_tab_only_for_people_who_have_some(): void
    {
        $this->propose($this->assistantUser());
        $definition = $this->define();
        ProcessPermissions::sync($definition);
        $role = Role::query()->create(['name' => 'Mahnwesen', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([$definition->runPermission(), DataPermissions::name('rechnungen', 'view')]);
        $this->activeUser('max@example.com')->assignRole($role);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ASSISTANT)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Läufe')
                ->visit('/admin/process-definitions')
                ->waitFor('[data-run-tab="assistant"]', 15)
                ->assertSeeIn('[data-run-tab="assistant"]', 'Einmalig')
                ->assertSeeIn('[data-run-tab="assistant"]', '1 wartet auf Freigabe')
                ->click('[data-run-tab="assistant"]')
                ->waitForLocation('/admin/process-instances/assistant', 15)
                ->waitForText('Sina Sekretariat', 15);
            $this->clickRow($browser, 'Mahnen')
                ->waitFor('[data-process-proposal]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Freigabe');

            $this->logout($browser);
            $this->login($browser, 'max@example.com')
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnlauf', 15)
                ->assertMissing('[data-run-tab="assistant"]');
        });
    }

    /** LAU-43: Prozess-Vorschlag mit Wartepunkt, „Laufzeit bis“ bei der Freigabe (B-051 P6a.2a, Nr. 95). */
    public function test_a_process_proposal_is_approved_with_run_until_and_waits(): void
    {
        $instance = $this->proposeProcess($this->assistantUser());
        $until = CarbonImmutable::now()->addDays(10);

        $this->browse(function (Browser $browser) use ($instance, $until): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-approve]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Freigabe')
                ->assertSeeIn('[data-process-proposal]', 'dann geben Sie den Prozess frei oder verwerfen ihn.')
                ->assertSeeIn('[data-proposal-trial-waiting]', 'Der Probelauf ist bis zum ersten Wartepunkt gekommen')
                ->assertInputValue('[data-proposal-run-until]', AdHocActor::defaultRunUntil()->toDateString())
                ->pause(800);
            $this->setDate($browser, '[data-proposal-run-until]', CarbonImmutable::now()->addDays(40)->toDateString());
            $browser->click('[data-proposal-approve]')
                ->waitFor('[data-proposal-run-until-error]', 10);
            $this->assertSame(ProcessInstance::PROPOSED, $instance->refresh()->status);

            $this->setDate($browser, '[data-proposal-run-until]', $until->toDateString());
            $browser->click('[data-proposal-approve]')
                ->waitForText('Freigegeben. Der Prozess arbeitet.', 15)
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::WAITING)
                ->refresh()
                ->waitFor('[data-process-run-until]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet')
                ->assertSeeIn('[data-process-run-until]', 'Läuft längstens bis')
                ->assertSeeIn('[data-process-extend]', 'Laufzeit verlängern')
                ->assertMissing('[data-process-proposal]');
        });

        $this->assertSame($until->endOfDay()->toDateTimeString(), $instance->refresh()->run_until?->toDateTimeString());
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'), 'Erst nach dem Wartepunkt.');
    }

    /** LAU-44: Ohne Recht steht der Prozess; die Person bekommt es zurück und führt ihn fort (Nr. 95). */
    public function test_a_held_assistant_process_is_continued_by_the_person(): void
    {
        $user = $this->assistantUser();
        $instance = $this->proposeProcess($user);
        $this->actingAs($user);
        $this->drive(app(ProcessService::class)->approve($instance, $user));
        $role = $user->roles()->firstOrFail();
        $role->revokePermissionTo(AgentMode::Data->permission());
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->browse(function (Browser $browser) use ($instance, $role): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-held-adhoc]', 20)
                ->assertSeeIn('[data-process-status]', 'Angehalten: Laufzeit oder Recht')
                ->assertSeeIn('[data-process-held-adhoc]', 'fehlt das Recht „KI-Assistent: Daten bearbeiten“');
            $this->assertSame(AdHocActor::RIGHTS, $instance->refresh()->approval_hold);

            $role->givePermissionTo(AgentMode::Data->permission());
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $browser->refresh()
                ->waitFor('[data-process-extend]', 20)
                ->assertSeeIn('[data-process-extend]', 'Fortführen')
                ->click('[data-process-extend]')
                ->waitForText('Prozess fortführen', 10)
                ->assertSee('Höchstens 30 Tage ab heute.');
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Absenden'));
            $browser->waitForText('Der Prozess läuft weiter.', 15)
                ->waitUntilMissing('[data-process-held-adhoc]', 15);
        });

        $this->assertSame([ProcessInstance::WAITING, null], [$instance->refresh()->status, $instance->approval_hold]);
    }

    /** LAU-45: Reiter „Einmalig“ auch über „Prozesse“, gefiltert nach Art (Nr. 95). */
    public function test_the_processes_list_has_a_tab_with_the_proposed_processes(): void
    {
        $user = $this->assistantUser();
        $this->propose($user);
        $this->proposeProcess($user);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/processes')
                ->waitFor('[data-run-tab="assistant"]', 15)
                ->assertSeeIn('[data-run-tab="processes"]', 'Prozesse')
                ->assertSeeIn('[data-run-tab="assistant"]', 'Einmalig')
                ->assertSeeIn('[data-run-tab="assistant"]', '1 wartet auf Freigabe')
                ->click('[data-run-tab="assistant"]')
                ->waitForLocation('/admin/process-instances/assistant', 15)
                ->waitForText('Erinnern', 15)
                ->assertDontSee('Mahnen')
                ->assertSeeIn('[data-run-tab="processes"]', 'Prozesse');
        });
    }

    /**
     * LAU-46: Ein Vorschlag mit Auswertung und E-Mail an die Person: Probelauf mit E-Mail-Zahl und Datei, heikler Schritt
     * mit Betreff, „Höchstens so viele E-Mails versenden“ mit 0 verhindert die Freigabe (B-051 P6a.2b, Nr. 96).
     */
    public function test_a_proposal_that_mails_a_report_needs_a_mail_limit_above_zero(): void
    {
        $report = $this->report();
        $user = $this->assistantUser();
        $user->roles()->firstOrFail()->givePermissionTo(Mail::PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);
        $instance = app(ProcessService::class)->propose($user, (int) $this->table()->app_id, [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'name' => ['de' => 'Bericht schicken'],
            'steps' => [
                ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => $report->uuid, 'as' => 'bericht'],
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['starter' => true], 'subject' => 'Wochenbericht', 'attach' => ['@bericht']],
            ],
        ]);
        $this->assertSame(0, ((array) $instance->limits)['max_mails'] ?? null);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-approve]', 20)
                ->assertSeeIn('[data-proposal-trial-mails]', 'Probelauf: 1 E-Mail an 1 Adresse. Versandt wurde nichts.')
                ->assertSeeIn('[data-proposal-trial-files]', 'der Probelauf behält sie nicht')
                ->assertSeeIn('[data-proposal-trial-file="bericht"]', '„Rechnungen je Status.xlsx“ mit 2 Zeilen')
                ->assertSeeIn('[data-proposal-risky]', 'Schritt „mailen“ versendet die E-Mail „Wochenbericht“ an Sie.')
                ->assertInputValue('[data-proposal-max-mails]', '0')
                ->check('[data-proposal-risky-step="mailen"]')
                ->click('[data-proposal-approve]')
                ->waitFor('[data-proposal-max-mails-error]', 10)
                ->assertSeeIn('[data-proposal-max-mails-error]', 'mindestens 1');
            $this->assertSame(ProcessInstance::PROPOSED, $instance->refresh()->status);

            $browser->clear('[data-proposal-max-mails]')
                ->type('[data-proposal-max-mails]', '1')
                ->pause(600)
                ->click('[data-proposal-approve]')
                ->waitForText('Freigegeben. Der Prozess arbeitet.', 15)
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::DONE);
        });

        $this->assertSame(1, ((array) $instance->refresh()->limits)['max_mails'] ?? null);
    }

    /**
     * LAU-47: Fehlt nach dem Wartepunkt das Recht „E-Mails: versenden“, hält SAFT den Prozess fest und nennt den Schritt;
     * mit dem Recht führt die Person ihn fort (Nr. 96).
     */
    public function test_a_process_without_the_right_to_send_is_held_and_names_the_step(): void
    {
        $user = $this->assistantUser();
        $role = $user->roles()->firstOrFail();
        $role->givePermissionTo(Mail::PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($user);
        $instance = app(ProcessService::class)->propose($user, (int) $this->table()->app_id, [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'name' => ['de' => 'Später erinnern'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
                ['id' => 'frage', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => 'Erinnern?', 'as' => 'ok'],
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['starter' => true], 'subject' => 'Erinnerung {{param(rechnung).nummer}}'],
            ],
        ], null, null, ['rechnung' => $this->invoices['R-1']]);
        $instance = $this->drive(app(ProcessService::class)->approve($instance, $user, ['max_mails' => 1], confirmed: ['mailen']));
        $this->assertSame(ProcessInstance::WAITING, $instance->status, (string) $instance->message);

        $role->revokePermissionTo(Mail::PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->travel(3)->days();
        app(ProcessService::class)->wakeDue();
        $user = $user->fresh() ?? $user;
        $this->actingAs($user);
        app(HumanTasks::class)->complete($instance->refresh()->waitingTask(), $user, ['approved' => true]);
        $instance->refresh();
        if ($instance->isOpen() && $instance->work_item_id !== null && WorkItem::query()->whereKey($instance->work_item_id)->value('status') !== WorkItem::DONE) {
            $instance = $this->drive($instance);
        }
        $this->travelBack();
        $this->assertSame([ProcessInstance::PAUSED, AdHocActor::STEP_RIGHTS], [$instance->status, $instance->approval_hold], (string) $instance->message);

        $this->browse(function (Browser $browser) use ($instance, $role): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-held-adhoc]', 20)
                ->assertSeeIn('[data-process-status]', 'Angehalten: Laufzeit oder Recht')
                ->assertSeeIn('[data-process-held-adhoc]', 'fehlt ein Recht für einen Schritt, etwa „E-Mails: versenden“')
                ->assertSeeIn('[data-process-message]', 'Schritt „mailen“.');

            $role->givePermissionTo(Mail::PERMISSION);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $browser->refresh()
                ->waitFor('[data-process-extend]', 20)
                ->assertSeeIn('[data-process-extend]', 'Fortführen')
                ->click('[data-process-extend]')
                ->waitForText('Prozess fortführen', 10);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Absenden'));
            $browser->waitForText('Der Prozess läuft weiter.', 15)
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::DONE);
        });

        $this->assertNull($instance->refresh()->approval_hold);
    }

    /** LAU-21 */
    public function test_a_proposal_with_a_chosen_record_shows_it_and_changes_only_its_records(): void
    {
        $customers = $this->customers();
        $user = $this->assistantUser();
        $this->grant($user, [DataPermissions::name('kunden', 'view'), DataPermissions::name('lieferungen', 'view'), DataPermissions::name('lieferungen', 'update')]);
        $this->actingAs($user);
        $instance = app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $this->deliveryDocument(), null, null, ['kunde' => $customers['Müller AG']]);

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-approve]', 20)
                ->assertSee('Kunde: Müller AG')
                ->assertPresent('[data-preview-row="'.$this->deliveries['L-1'].'"]')
                ->assertPresent('[data-preview-row="'.$this->deliveries['L-2'].'"]')
                ->assertMissing('[data-preview-row="'.$this->deliveries['L-3'].'"]')
                ->pause(800)
                ->click('[data-proposal-approve]')
                ->waitUsing(60, 500, static fn (): bool => $instance->refresh()->status === ProcessInstance::DONE)
                ->waitFor('[data-process-monitor][data-status="done"]', 30);
        });

        $this->assertSame([1, 1, 0], array_map(fn (string $nummer): int => (int) $this->delivery($nummer, 'geprueft'), ['L-1', 'L-2', 'L-3']));
    }

    /** LAU-22 */
    public function test_a_finished_assistant_run_is_saved_as_a_personal_run(): void
    {
        $user = $this->saver();
        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user), $user));

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Für mich speichern')
                ->waitFor('.fi-modal-window input[id$=".name"]', 10)
                ->assertSee('Als persönlichen Lauf speichern')
                ->assertInputValue('.fi-modal-window input[id$=".name"]', 'Mahnen')
                ->assertInputValue('.fi-modal-window input[id$=".max_records"]', '3')
                ->clear('.fi-modal-window input[id$=".name"]')
                ->type('.fi-modal-window input[id$=".name"]', 'Meine Mahnung')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitUsing(20, 300, static fn (): bool => ProcessDefinition::query()->where('source_instance_id', $instance->id)->exists());
            $definition = ProcessDefinition::query()->where('source_instance_id', $instance->id)->sole();
            $browser->waitForLocation('/admin/process-definitions/'.$definition->uuid.'/edit', 15)
                ->waitForText('Herkunft und Antrag', 15)
                ->assertSee('Entstanden aus')
                ->assertSee('Einmaliger Lauf „Mahnen“')
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitForText('Gespeichert als', 15)
                ->assertSee('Meine Mahnung');
        });

        $definition = ProcessDefinition::query()->where('source_instance_id', $instance->id)->sole();
        $document = (array) $definition->currentVersion()?->document();
        $this->assertSame([$user->id, null, 3], [$definition->owner_id, $definition->request_status, $document['limits']['max_records'] ?? null]);
        $this->assertContains(PersonalProcesses::PREVIEW_ID, array_column($document['steps'], 'id'));
    }

    /** LAU-23 */
    public function test_the_owner_requests_a_personal_run_for_everyone_and_withdraws_it(): void
    {
        [, $definition] = $this->saved();

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Für alle beantragen')
                ->waitFor('.fi-modal-window textarea[id$=".note"]', 10)
                ->type('.fi-modal-window textarea[id$=".note"]', 'Nützt der ganzen Buchhaltung')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Antrag stellen')
                ->waitForText('Antrag gestellt', 15)
                ->waitForText('Nützt der ganzen Buchhaltung', 15)
                ->assertSee('Offen');
            $this->assertSame(ProcessDefinition::REQUEST_OPEN, $definition->refresh()->request_status);

            $this->clickVisibleButton($browser, 'Antrag zurückziehen')
                ->waitFor('.fi-modal-window', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText('Antrag zurückgezogen', 15)
                ->waitForText('Zurückgezogen', 15);
        });

        $this->assertSame(ProcessDefinition::REQUEST_WITHDRAWN, $definition->refresh()->request_status);
        $this->assertContains(__('processes.notifications.requested', ['name' => 'Meine Mahnung']), $this->titles($this->admin));
    }

    /** LAU-24 */
    public function test_the_administration_finds_an_open_request_and_accepts_it_as_a_draft_for_everyone(): void
    {
        [$user, $definition] = $this->saved();
        app(PersonalProcesses::class)->fromInstance($this->propose($user), $user, ['de' => 'Ohne Antrag'], null, 3, true);
        app(ProcessRequests::class)->request($definition, $user, null);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions')
                ->waitForText('Ohne Antrag', 15)
                ->assertSee('Antrag offen');
            $this->applyFilters($browser, static fn (Browser $browser): Browser => $browser->check('input[id$="requests.isActive"]'))
                ->waitUntilMissingText('Ohne Antrag', 15)
                ->assertSee('Meine Mahnung')
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Antrag übernehmen')
                ->waitForText('Entwurf für alle', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitUsing(20, 300, static fn (): bool => $definition->refresh()->request_result_id !== null);
            $copy = ProcessDefinition::query()->findOrFail($definition->request_result_id);
            $browser->waitForLocation('/admin/process-definitions/'.$copy->uuid.'/edit', 15)
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->assertSee('Übernommen')
                ->assertSee('Lauf für alle');
        });

        $copy = ProcessDefinition::query()->findOrFail($definition->refresh()->request_result_id);
        $this->assertSame([ProcessDefinition::REQUEST_ACCEPTED, null, false], [$definition->request_status, $copy->owner_id, $copy->is_active]);
        $this->assertContains(__('processes.notifications.request_accepted', ['name' => 'Meine Mahnung']), $this->titles($user));
    }

    /** LAU-25 */
    public function test_declining_a_request_needs_a_reason_that_the_owner_sees(): void
    {
        [$user, $definition] = $this->saved();
        app(ProcessRequests::class)->request($definition, $user, null);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Antrag ablehnen')
                ->waitFor('.fi-modal-window textarea[id$=".reply"]', 10)
                ->pause(300);
            $this->disableNativeValidation($browser);
            $this->clickVisibleButton($browser, 'Antrag ablehnen')
                ->waitForText('Begründung muss ausgefüllt werden.', 10);
            $this->assertSame(ProcessDefinition::REQUEST_OPEN, $definition->refresh()->request_status);

            $browser->type('.fi-modal-window textarea[id$=".reply"]', 'Bitte zuerst mit der Buchhaltung klären');
            $this->clickVisibleButton($browser, 'Antrag ablehnen')
                ->waitForText('Antrag abgelehnt', 15)
                // Die Meldung verdeckt sonst das Benutzermenü.
                ->waitUntilMissingText('Antrag abgelehnt', 20);

            $this->logout($browser);
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->assertSee('Abgelehnt')
                ->assertSee('Bitte zuerst mit der Buchhaltung klären');
        });

        $this->assertSame(ProcessDefinition::REQUEST_DECLINED, $definition->refresh()->request_status);
        $this->assertContains(__('processes.notifications.request_declined', ['name' => 'Meine Mahnung']), $this->titles($user));
    }

    /** LAU-26 */
    public function test_saving_can_request_the_run_for_everyone_right_away(): void
    {
        $user = $this->saver();
        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user), $user));

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Für mich speichern')
                ->waitFor('.fi-modal-window [id$=".request"]', 10)
                ->assertMissing('.fi-modal-window textarea[id$=".note"]')
                ->click('.fi-modal-window [id$=".request"]')
                ->waitFor('.fi-modal-window textarea[id$=".note"]', 10)
                ->type('.fi-modal-window textarea[id$=".note"]', 'Gleich für alle')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitUsing(20, 300, static fn (): bool => ProcessDefinition::query()->where('source_instance_id', $instance->id)->exists())
                ->waitForText('Herkunft und Antrag', 15)
                ->assertSee('Offen');
        });

        $definition = ProcessDefinition::query()->where('source_instance_id', $instance->id)->sole();
        $this->assertSame([ProcessDefinition::REQUEST_OPEN, 'Gleich für alle', 1], [$definition->request_status, $definition->request_note, $definition->request_version]);
    }

    /** LAU-29 */
    public function test_saving_turns_fixed_values_into_parameters_and_keeps_the_dialog_open_on_an_invalid_default(): void
    {
        $user = $this->saver();
        $date = now()->subDays(30)->toDateString();
        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user, $this->proposalDocument("status = 'offen' and faellig_am < '{$date}'")), $user));
        $item = static fn (int $n): string => '.fi-modal-window .fi-fo-repeater-item:nth-child('.$n.') ';

        $this->browse(function (Browser $browser) use ($instance, $date, $item): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Für mich speichern')
                ->waitForText('Feste Werte als Parameter', 10)
                ->assertSee("Auswahl: status = 'offen'")
                ->assertSee("Auswahl: faellig_am < '{$date}'")
                ->assertMissing($item(1).'input[id$=".label"]')
                ->assertInputValue($item(2).'input[id$=".default"]', 'add_days(today(), -30)')
                ->click($item(1).'[id$=".chosen"]')
                ->waitFor($item(1).'input[id$=".label"]', 10)
                ->clear($item(1).'input[id$=".label"]')
                ->type($item(1).'input[id$=".label"]', 'Rechnungsstatus')
                ->clear($item(2).'input[id$=".default"]')
                ->type($item(2).'input[id$=".default"]', 'mahnstufe')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitForText('ist keine gültige Formel ohne Felder', 10)
                ->assertPresent('.fi-modal-window input[id$=".name"]')
                ->clear($item(2).'input[id$=".default"]')
                ->type($item(2).'input[id$=".default"]', 'add_days(today(), -60)')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitUsing(20, 300, static fn (): bool => ProcessDefinition::query()->where('source_instance_id', $instance->id)->exists())
                ->waitForText('Herkunft und Antrag', 15);
        });

        $document = (array) ProcessDefinition::query()->where('source_instance_id', $instance->id)->sole()->currentVersion()?->document();
        $this->assertSame('status = param(status) and faellig_am < param(faellig_am)', $document['steps'][0]['where']);
        $this->assertSame([['status', 'Rechnungsstatus', "'offen'"], ['faellig_am', 'Fällig am', 'add_days(today(), -60)']],
            array_map(static fn (array $param): array => [$param['name'], $param['label']['de'] ?? null, $param['default']], $document['params']));
    }

    /** LAU-30 */
    public function test_the_start_dialog_of_a_saved_run_asks_for_its_parameters_with_their_defaults(): void
    {
        $user = $this->saver();
        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user, $this->proposalDocument("status = 'offen' and faellig_am < '".now()->subDays(30)->toDateString()."'")), $user));
        $definition = app(PersonalProcesses::class)->fromInstance($instance, $user, ['de' => 'Mahnen nach Status'], null, 10, true,
            ['status' => ['label' => 'Rechnungsstatus', 'default' => ''], 'faellig_am' => ['label' => '', 'default' => '']]);
        $definition->update(['is_active' => true]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ASSISTANT)
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnen nach Status', 15);
            $this->rowAction($browser, 'Mahnen nach Status', 'Starten')
                ->waitForText('Was dieser Lauf tut', 10)
                ->assertSee('Rechnungsstatus')
                ->assertSee('Fällig am')
                // Der Parameter vergleicht ein Auswahlfeld: der Startdialog zeigt die Auswahlliste (B-236).
                ->assertSelected('.fi-modal-window select[id$=".status"]', 'offen')
                ->select('.fi-modal-window select[id$=".status"]', 'bezahlt')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Starten')
                ->waitFor('[data-preview-row="'.$this->invoices['R-3'].'"]', 30)
                ->assertMissing('[data-preview-row="'.$this->invoices['R-1'].'"]')
                ->assertMissing('[data-preview-row="'.$this->invoices['R-2'].'"]');
        });

        $this->assertSame(['status' => 'bezahlt', 'faellig_am' => now()->subDays(30)->toDateString()], (array) ProcessInstance::query()->where('process_definition_id', $definition->id)->sole()->params);
    }

    /** LAU-27 */
    public function test_a_selection_card_in_the_chat_shows_only_visible_records_and_the_choice(): void
    {
        $customers = $this->customers();
        $user = $this->assistantUser();
        $this->grant($user, [DataPermissions::name('kunden', 'view')]);
        RowRestriction::query()->create(['role_id' => $user->roles()->firstOrFail()->id, 'custom_table_id' => $this->named('kunden')->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("firma <> 'Weber AG'", $this->named('kunden'))]);
        $user->forceFill(['current_app_id' => $this->table()->app_id])->save();
        // Eingerichtet heisst nur „Anbieter gewählt“; ohne Frage geht keine Anfrage hinaus (wie KIA-19).
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $open = $this->selectionSession($user, 'Welcher Kunde ist gemeint?');
        $chosen = $this->selectionSession($user, 'Lieferungen von Müller prüfen', $customers['Müller AG']);

        $this->browse(function (Browser $browser) use ($open, $chosen, $customers): void {
            $this->login($browser, self::ASSISTANT)
                ->waitFor('[data-assistant-button]', 15)
                ->click('[data-assistant-button]')
                ->waitFor('[data-assistant-sessions]', 15)
                ->click('[data-assistant-sessions] summary')
                ->waitFor('[data-assistant-chat] [data-help-open="'.$open->id.'"]', 10)
                ->click('[data-assistant-chat] [data-help-open="'.$open->id.'"]')
                ->waitFor('[data-assistant-selection]', 15)
                ->assertSeeIn('[data-assistant-selection]', 'Welcher Kunde?')
                ->assertPresent('[data-assistant-choice="'.$customers['Müller AG'].'"]')
                ->assertPresent('[data-assistant-choice="'.$customers['Muster GmbH'].'"]')
                ->assertMissing('[data-assistant-choice="'.$customers['Weber AG'].'"]')
                ->click('[data-assistant-sessions] summary')
                ->waitFor('[data-assistant-chat] [data-help-open="'.$chosen->id.'"]', 10)
                ->click('[data-assistant-chat] [data-help-open="'.$chosen->id.'"]')
                ->waitFor('[data-assistant-selection-chosen]', 15)
                ->assertSeeIn('[data-assistant-selection-chosen]', 'Gewählt: Müller AG')
                ->assertMissing('[data-assistant-choice]');
            // Die Wahl steht nur an der Karte, nicht zusätzlich als Chatzeile (B-235).
            $this->assertSame(1, $browser->script("return document.querySelector('[data-assistant-chat]').innerText.split('Gewählt: Müller AG').length - 1")[0]);
        });
    }

    /** LAU-31: Assistent auf der Seite eines Laufs; der Entwurf kommt mit „Übernehmen“ in den Editor, gespeichert ist nichts. */
    public function test_the_run_assistant_puts_its_draft_into_the_editor_and_undo_restores_it(): void
    {
        $definition = $this->define();
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();
        // Gespräch wie nach einer Runde gespeichert (ProcessFormAssistant): die Mahnstufe um zwei statt um eins.
        $session = AssistantSession::query()->create(['user_id' => $this->admin->id, 'app_id' => $this->table()->app_id, 'mode' => AgentMode::Design->value,
            'context' => ['assistant' => ProcessFormProfile::ASSISTANT, 'subject' => (string) $definition->id, 'personal' => false],
            'title' => 'Mahnstufe um zwei erhöhen', 'language' => 'de']);
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'kind' => null, 'blocks' => [['type' => 'text', 'text' => 'Mahnstufe um zwei erhöhen']]]);
        $session->assistant_messages()->create(['role' => AgentMessage::ASSISTANT, 'kind' => AssistantMessage::ANSWER, 'blocks' => [['type' => 'text', 'text' => 'Der Schritt „mahnen“ erhöht die Mahnstufe jetzt um zwei.']]]);
        $draft = $this->dunningDocument();
        unset($draft['effect']);
        $draft['steps'][2]['do'][0]['values']['mahnstufe'] = 'mahnstufe + 2';
        RunProposal::store($session, [...$draft, 'name' => ['de' => 'Mahnlauf']]);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Definition (JSON)', 15)
                ->assertSeeIn('[data-process-summary]', '„Mahnstufe“ auf das Ergebnis von mahnstufe + 1')
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Der Schritt „mahnen“ erhöht die Mahnstufe jetzt um zwei.')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Prüfung: ohne Fehler')
                ->assertSeeIn('[data-assistant-dock-lines]', '„Mahnstufe“ auf das Ergebnis von mahnstufe + 2')
                ->click('[data-assistant-apply]')
                ->waitForTextIn('[data-assistant-dock-panel]', 'Übernommen: Der Lauf steht im Editor.', 15)
                ->waitForTextIn('[data-process-summary]', '„Mahnstufe“ auf das Ergebnis von mahnstufe + 2', 15)
                ->assertMissing('[data-assistant-apply]')
                ->click('[data-assistant-dock-undo]')
                ->waitForTextIn('[data-assistant-dock-panel]', 'Rückgängig gemacht', 15)
                ->waitForTextIn('[data-process-summary]', '„Mahnstufe“ auf das Ergebnis von mahnstufe + 1', 15);
        });

        // Übernehmen schreibt nur in den Editor; gespeichert wird erst mit „Speichern“.
        $this->assertSame(1, $definition->refresh()->versions()->count());
    }

    /**
     * LAU-40: Antrag im Gespräch prüfen (B-051 P6b.2b, Nr. 101); das Gespräch aus gespeicherten Nachrichten. Unter der
     * Antwort stehen die Zeilen von SAFT, „Als Begründung verwenden“ belegt den Dialog „Antrag ablehnen“ vor, die Person
     * lehnt selbst ab; danach bleibt das Gespräch lesbar, ohne Eingabefeld.
     */
    public function test_the_administration_reviews_a_request_with_the_assistant_and_declines_with_its_reason(): void
    {
        [$user, $definition] = $this->saved();
        app(ProcessRequests::class)->request($definition, $user, 'Bitte für alle');
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Assistent: Antrag prüfen')
                ->assertPresent('[data-assistant-dock-starter]')
                ->assertSeeIn('[data-assistant-dock-starter]', 'Antrag erklären');

            // Gespräch wie nach zwei Runden gespeichert (ProcessReviewAssistant): erklärt und eine Begründung vorgeschlagen.
            $session = AssistantSession::query()->create(['user_id' => $this->admin->id, 'app_id' => $this->table()->app_id, 'mode' => AgentMode::Design->value,
                'context' => ['assistant' => ProcessReviewProfile::ASSISTANT, 'subject' => (string) $definition->id, 'version' => (string) $definition->refresh()->request_version],
                'title' => 'Antrag erklären', 'language' => 'de']);
            $session->assistant_messages()->create(['role' => AgentMessage::USER, 'kind' => null, 'blocks' => [['type' => 'text', 'text' => 'Formuliere eine Begründung für die Ablehnung']]]);
            $session->assistant_messages()->create(['role' => AgentMessage::ASSISTANT, 'kind' => AssistantMessage::ANSWER, 'blocks' => [['type' => 'text', 'text' => 'Der Lauf erhöht die Mahnstufe offener Rechnungen. Vorschlag für die Begründung: Bitte den Status als Parameter führen.']]]);
            ProcessReviewAssistant::storeReply($session, 'Bitte den Status als Parameter führen.');

            $browser->refresh()
                ->waitForText('Herkunft und Antrag', 15)
                ->waitFor('[data-assistant-dock-panel]', 10)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Der Lauf erhöht die Mahnstufe offener Rechnungen.')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Prüfung als Lauf für alle: ohne Fehler')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Wirkung für alle: Datensätze lesen: Rechnungen (record.search); Datensätze ändern: Rechnungen (record.update)')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Trifft jetzt mit Ihren Rechten 3 Datensätze')
                ->assertMissing('[data-assistant-apply]')
                ->click('[data-assistant-dock-reply]')
                ->waitFor('.fi-modal-window textarea[id$=".reply"]', 10)
                ->pause(300)
                ->assertInputValue('.fi-modal-window textarea[id$=".reply"]', 'Bitte den Status als Parameter führen.');
            $this->assertSame(ProcessDefinition::REQUEST_OPEN, $definition->refresh()->request_status);

            $this->clickVisibleButton($browser, 'Antrag ablehnen')
                ->waitForText('Antrag abgelehnt', 15)
                ->waitFor('[data-assistant-dock-closed]', 15)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Der Lauf erhöht die Mahnstufe offener Rechnungen.')
                ->assertMissing('[data-assistant-dock-input]')
                ->assertMissing('[data-assistant-dock-reply]');
        });

        $this->assertSame([ProcessDefinition::REQUEST_DECLINED, 'Bitte den Status als Parameter führen.'], [$definition->refresh()->request_status, $definition->request_reply]);
    }

    /**
     * LAU-41: Ohne *KI-Assistent: Automatisierung* gibt es auf der Seite des Antrags keinen Assistenten; „Antrag
     * übernehmen“ legt die Kopie mit der aus den Schritten abgeleiteten Wirkung an, ohne Prüffehler (B-051 P6b.2b).
     */
    public function test_without_the_ai_right_there_is_no_review_assistant_and_the_accepted_copy_has_its_derived_effect(): void
    {
        [$user, $definition] = $this->saved();
        app(ProcessRequests::class)->request($definition, $user, null);
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $role = Role::query()->create(['name' => 'Verwaltung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([ProcessPermissions::MANAGE, DataPermissions::name('rechnungen', 'view'), DataPermissions::name('rechnungen', 'update')]);
        $this->activeUser('vera@example.com')->assignRole($role);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, 'vera@example.com')
                ->visit('/admin/process-definitions/'.$definition->uuid)
                ->waitForText('Herkunft und Antrag', 15)
                ->pause(400)
                ->assertMissing('[data-assistant-dock]');
            $this->assertCount(0, $browser->driver->findElements(WebDriverBy::xpath("//button[normalize-space(.)='Assistent']")));

            $this->clickVisibleButton($browser, 'Antrag übernehmen')
                ->waitForText('Die Wirkung leitet SAFT aus den Schritten ab', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitUsing(20, 300, static fn (): bool => $definition->refresh()->request_result_id !== null);
            $copy = ProcessDefinition::query()->findOrFail($definition->request_result_id);
            $browser->waitForLocation('/admin/process-definitions/'.$copy->uuid.'/edit', 15)
                ->waitForText('Prüfergebnis', 15)
                ->waitFor('[data-process-check]', 15)
                // Nur die Warnung zur Auswahl, kein Fehler zur Wirkung.
                ->assertMissing('[data-check-error]')
                ->assertDontSee('Die deklarierte Wirkung nennt')
                ->assertSeeIn('[data-process-effect]', 'Datensätze lesen: Rechnungen (record.search)')
                ->assertSeeIn('[data-process-effect]', 'Datensätze ändern: Rechnungen (record.update)');
        });

        $copy = ProcessDefinition::query()->findOrFail($definition->refresh()->request_result_id);
        $this->assertSame([null, false, null], [$copy->owner_id, $copy->is_active, $copy->current_version]);
    }

    /** @return list<string> */
    /** LAU-32: Die Freigabe wird ungültig, die wartende Instanz ist angehalten; neu freigegeben geht sie weiter. */
    public function test_an_invalid_approval_holds_the_waiting_instance_until_the_version_is_approved_again(): void
    {
        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([ProcessPermissions::MANAGE, DataPermissions::name('rechnungen', 'view'), DataPermissions::name('rechnungen', 'update')]);
        $approver = $this->activeUser('paula@example.com')->assignRole($role);
        $definition = $this->define(approve: false);
        app(ProcessApproval::class)->approve($definition->latestVersion(), $approver);
        $instance = $this->start($definition->refresh(), $this->admin);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        // Konto deaktiviert; im Test läuft die Prüfung nach der Antwort (defer) nicht von selbst.
        $approver->update(['is_active' => false]);
        app(ApprovalWatch::class)->flush();
        $this->assertSame('approver_inactive', $instance->refresh()->approval_hold);

        $this->browse(function (Browser $browser) use ($definition, $instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions')
                ->waitForText('Mahnlauf', 15)
                ->assertSee('Wartet (Freigabe ungültig)')
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-held]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet (Freigabe ungültig)')
                ->assertSeeIn('[data-process-held]', 'Abbrechen geht jederzeit.')
                ->assertMissing('[data-preview-confirm]')
                ->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Freigabe ungültig', 15)
                ->assertSee('Die Person, die freigegeben hat, gibt es nicht mehr oder ihr Konto ist deaktiviert.')
                ->assertSee('Eine offene Instanz ist angehalten, bis neu freigegeben ist.');

            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Version 1 neu freigeben')
                ->waitForText('Datensätze ändern: Rechnungen (record.update)', 10)
                ->pause(600);
            $this->clickVisibleButton($browser, 'Ja')
                ->waitForText(__('processes.ui.approve.done', ['version' => 1]), 15);

            $this->assertTrue($definition->refresh()->is_active);
            $this->assertNull($instance->refresh()->approval_hold);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-preview-confirm]', 20)
                ->assertMissing('[data-process-held]')
                ->assertSeeIn('[data-process-status]', 'Wartet');
        });
    }

    /** LAU-33: Formular „Ablauf“ über dem JSON; Teile eingeklappt mit Kurzangabe, eine Änderung schreibt das JSON neu. */
    public function test_the_steps_form_shows_the_run_in_collapsed_parts_and_writes_the_json(): void
    {
        $definition = $this->define(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15)
                ->assertPresent('[data-run-form-section] section.fi-collapsed');
            $this->expandSection($browser, 'data-run-form-section')
                ->waitForTextIn('[data-run-form-part="selection"]', 'Rechnungen · mit Filter', 15)
                ->assertSeeIn('[data-run-form-part="params"]', 'stichtag')
                ->assertSeeIn('[data-run-form-part="preview"]', 'Ein, 2 Spalten')
                ->assertSeeIn('[data-run-form-part="each"]', '1 Schritt')
                ->assertPresent('[data-run-form-part="each"] section.fi-collapsed');
            $this->expandSection($browser, 'data-run-form-part="each"')
                // Die Reihenfolge der Felder folgt dem JSON; MySQL ordnet dessen Schlüssel um.
                ->waitForTextIn('[data-run-form-part="each"]', 'Datensatz ändern: ', 15)
                ->assertSeeIn('[data-run-form-part="each"]', 'mahnstufe')
                ->assertSeeIn('[data-run-form-part="each"]', 'status');
            $this->expandSection($browser, 'data-run-form-part="preview"')
                ->waitFor('[data-run-form-part="preview"] button[role="switch"]', 15)
                ->click('[data-run-form-part="preview"] button[role="switch"]')
                ->waitForTextIn('[data-run-form-part="preview"]', 'Aus', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $document = (array) $definition->refresh()->latestVersion()?->document();
        $this->assertSame(['select', 'foreach'], array_column($document['steps'], 'block'));
        $this->assertEquals(['mahnstufe' => 'mahnstufe + 1', 'status' => "'offen'"], $document['steps'][1]['do'][0]['values']);
        $this->assertSame(2, $definition->versions()->count());
    }

    /** LAU-49: „Einmal ausführen“ nimmt den Stand im Editor; Freigabe auf der Seite der Instanz (B-275, Nr. 117). */
    public function test_the_editor_runs_once_without_saving(): void
    {
        $definition = $this->personal($this->owner());

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::OWNER)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->clickVisibleButton($browser, 'Einmal ausführen')
                ->waitForText('Einmal ausführen, nicht speichern', 15)
                ->waitFor('[data-run-once-dropped]', 10)
                ->assertSeeIn('[data-run-once-dropped]', 'die Vorschau')
                ->pause(400);
            $this->clickVisibleButton($browser, 'Probelauf starten')
                ->waitForText('„Mahnen“ wartet auf Ihre Freigabe', 20)
                ->assertPathIs('/admin/process-definitions/'.$definition->uuid.'/edit');
            $instance = ProcessInstance::query()->sole();
            $this->assertSame(0, (int) $this->value('R-1', 'mahnstufe'));

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-proposal-approve]', 20)
                ->assertSeeIn('[data-process-status]', 'Wartet auf Freigabe')
                ->assertSee('Einmal ausführen: prüfen und freigeben')
                ->assertSee('Von Hand aus dem Editor')
                ->pause(800)
                ->click('[data-proposal-approve]')
                ->waitFor('[data-process-monitor][data-status="done"]', 60);
        });

        $this->assertSame(1, (int) $this->value('R-1', 'mahnstufe'));
        $this->assertSame(1, $definition->versions()->count());
    }

    /** LAU-51: Die Überwachung nennt die Geltung, filtert danach und sucht nach dem Namen (B-275/E2, Nr. 118). */
    public function test_the_monitoring_shows_the_scope_and_searches_by_name(): void
    {
        $owner = $this->owner();
        $once = $this->instanceOf($owner, ['definition' => ['format' => 'saft-process/1', 'type' => 'run', 'name' => ['de' => 'Einzelner Versand'], 'steps' => []]]);
        $personal = $this->instanceOf($owner, ['process_definition_id' => $this->personal($owner)->id]);
        $this->instanceOf($owner, []);

        $this->browse(function (Browser $browser) use ($once, $personal): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-instances')
                ->waitForText('Einzelner Versand', 15)
                ->assertSeeIn('.fi-ta-table', 'Einmalig')
                ->assertSeeIn('.fi-ta-table', 'Persönlich · Eva Eigen')
                ->assertSeeIn('.fi-ta-table', 'Gelöschter Ablauf')
                ->assertSeeIn('.fi-ta-table', 'Definition gelöscht')
                ->type('.fi-ta-search-field input', 'versand')
                ->waitUntilMissingText('Gelöschter Ablauf', 15)
                ->assertSeeIn('.fi-ta-table', 'Einzelner Versand')
                ->visit('/admin/process-instances/'.$once->uuid)
                ->waitForText('Geltung', 15)
                ->assertSee('Einmalig')
                ->visit('/admin/process-instances/'.$personal->uuid)
                ->waitForText('Geltung', 15)
                ->assertSee('Persönlich · Eva Eigen')
                ->assertSee('Von Hand');
        });
    }

    /** @param  array<string, mixed>  $attributes */
    private function instanceOf(User $user, array $attributes): ProcessInstance
    {
        return ProcessInstance::query()->create(['app_id' => $this->table()->app_id, 'user_id' => $user->id, 'origin' => ProcessInstance::MANUAL,
            'status' => ProcessInstance::FAILED, 'started_at' => now(), 'finished_at' => now(), ...$attributes]);
    }

    /** LAU-50: Geht es einmalig nicht, steht der Grund unter der betroffenen Zeile, ohne Knopf zum Starten (B-275, Nr. 117). */
    public function test_the_dialog_marks_the_step_that_prevents_running_once(): void
    {
        $document = $this->dunningDocument();
        $document['steps'][2]['do'][] = ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Buchhaltung'], 'title' => 'Gemahnt'];
        $document['effect'][] = ['command' => 'notify'];
        $this->owner();
        $definition = $this->defineDocument('mahnlauf', 'Mahnlauf', $document);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->clickVisibleButton($browser, 'Einmal ausführen')
                ->waitFor('[data-summary-problem]', 15)
                ->assertSee('So lässt sich das nicht einmal ausführen:')
                ->assertSeeIn('[data-summary-problem]', 'die Rolle „Buchhaltung“')
                ->assertSeeIn('[data-summary-problem]', 'Geht einmalig nicht: Mitteilungen und Aufgaben gehen nur an Sie selbst.')
                ->assertDontSee('Probelauf starten')
                ->assertDontSee('steps[');
        });

        $this->assertSame(0, ProcessInstance::query()->count());
    }

    /**
     * LAU-52: Ein persönlicher Lauf liest Felder des Haupt-Datensatzes mit den Rechten der Person (B-259, Nr. 119):
     * Auswahlhilfe, gescheiterter Treffer bei ausgeblendetem Kunden, Ablehnung ohne Recht auf die Tabelle.
     */
    public function test_a_personal_run_reads_the_master_record_with_the_rights_of_the_person(): void
    {
        [$owner, $definition] = $this->personalWithCustomer();
        $role = $owner->roles()->firstOrFail();

        $this->browse(function (Browser $browser) use ($owner, $definition, $role): void {
            $url = '/admin/process-definitions/'.$definition->uuid.'/edit';
            $this->login($browser, self::OWNER)->visit($url)->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section');
            $this->expandSection($browser, 'data-run-form-part="each"')
                ->waitForTextIn('[data-run-form-part="each"]', 'Datensatz ändern: mahnstufe', 15)
                ->script("document.querySelectorAll('[data-run-form-part=\"each\"] .fi-collapsed [class*=item-header]:not([class*=item-header-])').forEach(e => e.click());");
            $browser->pause(800);
            $this->clickVisibleButton($browser, 'Editor');
            $browser->waitFor('textarea[data-formula-editor-input]', 15)->clear('textarea[data-formula-editor-input]');
            $this->insertFormulaBlock($browser, 'über „Kunde“', 'Erste Mahnstufe (kunde.mahnstufe_start)');
            $browser->assertInputValue('textarea[data-formula-editor-input]', 'kunde.mahnstufe_start')
                ->waitForTextIn('[data-formula-check]', 'Die Formel ist gültig.', 15)
                ->assertDontSee('folgt dessen Änderungen');

            // Die Zeilenrechte blenden den Kunden von R-1 aus: nur dieser Treffer scheitert.
            RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->named('kunden')->id,
                'view_filter' => app(RowFilterAnalyzer::class)->compile("firma <> 'Muster AG'", $this->named('kunden'))]);
            $this->actingAs($owner);
            $instance = $this->drive(app(ProcessService::class)->start($definition, [], $owner));
            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitForText('1 verarbeitet, 1 mit Fehler', 20)
                ->waitForText('Ein verknüpfter Datensatz ist nicht sichtbar oder gelöscht.', 15);

            $role->revokePermissionTo(DataPermissions::name('kunden', 'view'));
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $message = 'Die Tabelle hinter „kunde“ dürfen Sie nicht sehen („kunde.mahnstufe_start“).';
            $browser->visit($url)->waitForText($message, 20);
            $this->clickVisibleButton($browser, 'Einmal ausführen')
                ->waitFor('[data-summary-problem]', 15)
                ->assertSeeIn('[data-summary-problem]', $message)
                ->assertDontSee('Probelauf starten');
        });

        $this->assertSame([0, 3], [(int) $this->value('R-1', 'mahnstufe'), (int) $this->value('R-2', 'mahnstufe')]);
    }

    /** @return array{User, ProcessDefinition} Persönlicher Lauf, der die erste Mahnstufe des Kunden von R-1 und R-2 liest */
    private function personalWithCustomer(): array
    {
        $schema = app(DynamicSchemaService::class);
        $schema->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string'],
            ['name' => 'mahnstufe_start', 'label' => 'Erste Mahnstufe', 'type' => 'integer'],
        ]);
        $schema->addField($this->table(), ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']]);
        $writer = app(RecordWriter::class);

        foreach (['R-1' => 'Muster AG', 'R-2' => 'Weber AG'] as $nummer => $firma) {
            $customer = $writer->create($this->named('kunden'), ['firma' => $firma, 'mahnstufe_start' => 2]);
            $writer->update(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]), ['kunde' => $customer->id]);
        }

        $owner = $this->owner();
        $this->grant($owner, [DataPermissions::name('kunden', 'view')]);
        $document = ['format' => 'saft-process/1', 'kind' => 'run', 'key' => 'mahnen', 'trigger' => ['on' => 'manual'], 'limits' => ['max_records' => 100], 'steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1' or nummer = 'R-2'"],
            ['id' => 'je_treffer', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'kunde.mahnstufe_start + 1']],
            ]],
        ]];
        $definition = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $document);
        $definition->update(['is_active' => true]);

        return [$owner, $definition->refresh()];
    }

    /** LAU-34: Ein neuer Schritt im Formular steht im JSON, die Wirkung leitet SAFT ab. */
    public function test_a_step_added_in_the_form_gets_its_effect_derived(): void
    {
        $definition = $this->define(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section');
            $this->expandSection($browser, 'data-run-form-part="each"')
                ->waitForTextIn('[data-run-form-part="each"]', 'Schritt hinzufügen', 15);
            $this->clickVisibleButton($browser, 'Schritt hinzufügen')
                ->waitForTextIn('[data-run-form-part="each"]', 'Neuer Schritt', 15)->pause(600);
            // Native Auswahl im neuen, offenen Eintrag; sein Schlüssel ist unbekannt.
            $type = (string) $browser->driver->executeScript("return [...document.querySelectorAll('[data-run-form-part=\"each\"] select[id$=\".type\"]')].find(s => s.value === '' && s.offsetParent !== null)?.id ?? '';");
            $this->assertNotSame('', $type);
            $browser->select('select[id="'.$type.'"]', 'delete')
                ->waitForTextIn('[data-run-form-part="each"]', '2 Schritte', 15)
                ->waitForText('Datensätze löschen: Rechnungen (record.delete)', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $document = (array) $definition->refresh()->latestVersion()?->document();
        $this->assertSame(['mahnen', 'delete'], array_column($document['steps'][2]['do'], 'id'));
        $this->assertContainsEquals(['command' => 'record.delete', 'table' => 'rechnungen'], $document['effect']);
    }

    /** LAU-36: Schritt „E-Mail an …“ im Formular, Adresse aus einem Feld über eine Verknüpfung, Wirkung abgeleitet (P4.1). */
    public function test_a_mail_step_takes_the_address_of_a_linked_contact(): void
    {
        $schema = app(DynamicSchemaService::class);
        $schema->createTable(['name' => 'kontakte', 'label' => 'Kontakte'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'email', 'label' => 'E-Mail', 'type' => 'string'],
        ]);
        $schema->addField($this->table(), ['name' => 'kontakt', 'label' => 'Kontakt', 'type' => 'relation', 'options' => ['table' => 'kontakte', 'display_field' => 'name']]);
        $definition = $this->define(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section');
            $this->expandSection($browser, 'data-run-form-part="each"')
                ->waitForTextIn('[data-run-form-part="each"]', 'Schritt hinzufügen', 15);
            $this->clickVisibleButton($browser, 'Schritt hinzufügen')
                ->waitForTextIn('[data-run-form-part="each"]', 'Neuer Schritt', 15)->pause(600);
            $type = (string) $browser->driver->executeScript("return [...document.querySelectorAll('[data-run-form-part=\"each\"] select[id$=\".type\"]')].find(s => s.value === '' && s.offsetParent !== null)?.id ?? '';");
            $this->assertNotSame('', $type);
            $browser->select('select[id="'.$type.'"]', 'mail')
                ->waitForTextIn('[data-run-form-part="each"]', 'Die E-Mail geht nach aussen und lässt sich nicht zurücknehmen.', 15)
                ->assertSeeIn('[data-run-form-part="each"]', 'Hilfe zum E-Mail-Versand');
            $prefix = substr($type, 0, -strlen('type'));
            $browser->select('select[id="'.$prefix.'address_field"]', '{{kontakt.email}}')->pause(1000)
                ->assertInputValue('input[id="'.$prefix.'address"]', '{{kontakt.email}}')
                ->type('input[id="'.$prefix.'subject.de"]', 'Mahnung {{nummer}}')
                ->keys('input[id="'.$prefix.'subject.de"]', '{tab}')->pause(1200)
                ->waitForTextIn('[data-run-form-part="each"]', 'E-Mail an die Adresse {{kontakt.email}}: Mahnung {{nummer}}', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $document = (array) $definition->refresh()->latestVersion()?->document();
        $mail = $document['steps'][2]['do'][1];
        $this->assertSame(['mail', '{{kontakt.email}}', 'Mahnung {{nummer}}'], [$mail['command'], $mail['to']['address'] ?? null, $mail['subject']['de'] ?? null]);
        $this->assertContains('mail', array_column($document['effect'], 'command'));
    }

    /** LAU-37: Lauf ohne Auswahl mit „Zuerst“: Auswertung und E-Mail mit Anhang; die Instanz bietet die Datei an (P4.2). */
    public function test_a_run_without_selection_mails_a_report_and_offers_its_file(): void
    {
        $report = $this->report();
        $definition = $this->defineDocument('wochenbericht', 'Wochenbericht', [
            'effect' => [['command' => 'report.run', 'report' => $report->uuid], ['command' => 'mail']],
            'steps' => [
                ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => $report->uuid, 'as' => 'bericht'],
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'leitung@example.ch'],
                    'subject' => 'Wochenbericht: {{@bericht.count}} Zeilen', 'attach' => ['@bericht']],
            ],
        ]);
        $this->actingAs($this->admin);
        $instance = $this->drive(app(ProcessService::class)->start($definition, [], $this->admin));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);

        $this->browse(function (Browser $browser) use ($definition, $instance): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section')
                ->waitForTextIn('[data-run-form-part="selection"]', 'Keine Auswahl', 15)
                ->assertSeeIn('[data-run-form-part="first"]', '2 Schritte')
                ->assertMissing('[data-run-form-part="each"]');
            $this->expandSection($browser, 'data-run-form-part="first"')
                ->waitForTextIn('[data-run-form-part="first"]', 'Rechnungen je Status → @bericht', 15)
                ->assertSeeIn('[data-run-form-part="first"]', 'Wochenbericht: {{@bericht.count}} Zeilen');

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20)
                ->waitForTextIn('[data-process-file]', 'Rechnungen je Status.xlsx herunterladen (2 Zeilen)', 15);
        });
    }

    /** LAU-38: Ein Lauf entfernt eine Datei; die Rücknahme nennt sie und hängt sie wieder an (P4.2). */
    public function test_a_removed_file_comes_back_with_the_undo(): void
    {
        $report = $this->report();
        $attach = $this->defineDocument('anhaengen', 'Bericht anhängen', [
            'effect' => [['command' => 'report.run', 'report' => $report->uuid], ['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'file.attach', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => $report->uuid, 'format' => 'csv', 'as' => 'bericht'],
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'anhaengen', 'block' => 'command', 'command' => 'file.attach', 'field' => 'beleg', 'report' => '@bericht'],
                ]],
            ],
        ]);
        $detach = $this->defineDocument('entfernen', 'Beleg entfernen', [
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'file.detach', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'entfernen', 'block' => 'command', 'command' => 'file.detach', 'field' => 'beleg'],
                ]],
            ],
        ]);
        $this->actingAs($this->admin);
        $this->assertSame(ProcessInstance::DONE, $this->drive(app(ProcessService::class)->start($attach, [], $this->admin))->status);
        $this->assertCount(1, (array) $this->value('R-1', 'beleg'));
        $instance = $this->drive(app(ProcessService::class)->start($detach, [], $this->admin));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([], array_values(array_filter((array) $this->value('R-1', 'beleg'))));

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20);
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitForText('Lauf zurücknehmen', 10)
                ->waitForTextIn('[data-process-undo-files]', '1 gelöste Datei kommt zurück.', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, '1 Datensatz zurücknehmen')
                ->waitFor('[data-process-monitor][data-status="undone"]', 30);
        });

        $this->assertSame(['Rechnungen je Status.csv'], array_column(array_values((array) $this->value('R-1', 'beleg')), 'name'));
    }

    /**
     * LAU-39: Ein Lauf exportiert und wartet darauf; die Instanzseite zeigt „Wartet auf die Arbeit“ mit Link, der Browser
     * treibt die Arbeit, danach läuft der Lauf weiter und bietet die Datei an (P4.3).
     */
    public function test_a_run_waits_for_its_export_and_offers_the_file(): void
    {
        $this->table()->update(['export_enabled' => true]);
        $definition = $this->defineDocument('export', 'Offene Rechnungen exportieren', [
            'effect' => [['command' => 'export.start', 'table' => 'rechnungen'], ['command' => 'mail']],
            'steps' => [
                ['id' => 'export', 'block' => 'command', 'command' => 'export.start', 'table' => 'rechnungen', 'where' => "status = 'offen'",
                    'format' => 'xlsx', 'wait' => true, 'as' => 'export'],
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'leitung@example.ch'],
                    'subject' => '{{@export.count}} offene Rechnungen', 'attach' => ['@export']],
            ],
        ]);

        // Hier treibt niemand die Arbeit des Exports; das übernimmt der Browser der startenden Person.
        config(['work.driver' => 'queue', 'queue.default' => 'database']);
        Queue::fake();
        $this->actingAs($this->admin);
        $instance = $this->drive(app(ProcessService::class)->start($definition, [], $this->admin));
        $this->assertSame(ProcessInstance::WAITING, $instance->status, (string) $instance->message);
        $this->assertTrue($instance->waitsForWork());

        $this->browse(function (Browser $browser) use ($definition, $instance): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section');
            $this->expandSection($browser, 'data-run-form-part="first"')
                ->waitForTextIn('[data-run-form-part="first"]', 'Rechnungen → @export', 15);

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-work]', 20)
                ->assertSeeIn('[data-process-wait-work]', 'Wartet auf die Arbeit')
                ->assertSeeIn('[data-process-work-link]', 'Zur Arbeit')
                ->waitFor('[data-process-monitor][data-status="done"]', 40)
                ->waitForTextIn('[data-process-file]', 'herunterladen (3 Zeilen)', 15);
        });

        $this->assertSame(WorkItem::DONE, WorkItem::query()->where('type', 'export')->latest('id')->value('status'));
    }

    /** LAU-40: Ein Lauf importiert eine Datei aus einem Datensatz; die Rücknahme legt die neuen in den Papierkorb (P4.3). */
    public function test_an_imported_file_is_undone_and_the_export_remains(): void
    {
        $this->table()->update(['export_enabled' => true, 'import_enabled' => true]);
        app(DynamicSchemaService::class)->addField($this->table(), ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'file', 'options' => ['kinds' => ['office', 'text'], 'max_files' => 3]]);
        $field = $this->table()->loadMissing('fields')->fields->firstWhere('name', 'beleg');
        $file = app(RecordFiles::class)->store($this->table(), $field, UploadedFile::fake()->createWithContent('neu.csv', "Nummer;Mahnstufe\nR-10;0\nR-11;1\n"));
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']);
        app(RecordWriter::class)->update($record, ['beleg' => [$file->toReference()]], WriteOptions::ui());

        $definition = $this->defineDocument('import', 'Rechnungen importieren', [
            'effect' => [['command' => 'export.start', 'table' => 'rechnungen'], ['command' => 'import.start', 'table' => 'rechnungen'], ['command' => 'record.search', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'sichern', 'block' => 'command', 'command' => 'export.start', 'table' => 'rechnungen', 'format' => 'csv'],
                ['id' => 'import', 'block' => 'command', 'command' => 'import.start', 'table' => 'rechnungen',
                    'from' => ['table' => 'rechnungen', 'record' => (string) $this->invoices['R-1'], 'field' => 'beleg'], 'wait' => true, 'as' => 'import'],
            ],
        ]);
        $this->actingAs($this->admin);
        $instance = $this->drive(app(ProcessService::class)->start($definition, [], $this->admin));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $imported = fn () => DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->whereIn('nummer', ['R-10', 'R-11']);
        $this->assertSame(2, $imported()->count());

        $this->browse(function (Browser $browser) use ($instance): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20);
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitForText('Lauf zurücknehmen', 10)
                ->waitForTextIn('[data-process-undo-table="rechnungen"]', 'Rechnungen: 2', 10)
                ->assertSeeIn('[data-process-undo-works]', '1 gestartete Arbeit (Export oder andere) bleibt, wie sie ist.')
                ->pause(400);
            $this->clickVisibleButton($browser, '2 Datensätze zurücknehmen')
                ->waitFor('[data-process-monitor][data-status="undone"]', 30);
        });

        $this->assertSame(0, $imported()->count());
        $this->assertSame(2, $imported()->onlyTrashed()->count());
    }

    /**
     * LAU-41: Ein Lauf legt eine Kopie einer Auswertung an und hängt sie ins Menü; das Formular zeigt beide Schritte, die
     * Rücknahme löscht das Angelegte mit „Angelegtes löschen“ (P4.4).
     */
    public function test_a_run_creates_a_report_with_a_menu_entry_and_the_undo_deletes_both(): void
    {
        $report = $this->report();
        Menu::query()->create(['app_id' => $this->table()->app_id, 'label' => 'Auswertungen', 'system_key' => SystemMenus::REPORTS, 'sort_order' => 10]);
        $definition = $this->defineDocument('kopie', 'Auswertung kopieren', [
            'effect' => [['command' => 'report.create', 'table' => 'rechnungen'], ['command' => 'menu.create']],
            'steps' => [
                ['id' => 'kopie', 'block' => 'command', 'command' => 'report.create', 'from' => $report->uuid, 'name' => 'Rechnungen Kopie', 'as' => 'neu'],
                ['id' => 'eintrag', 'block' => 'command', 'command' => 'menu.create', 'label' => ['de' => '{{@neu.title}}'], 'report' => '@neu'],
            ],
        ]);
        $this->actingAs($this->admin);
        $instance = $this->drive(app(ProcessService::class)->start($definition, [], $this->admin));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $copy = Report::query()->where('name', 'Rechnungen Kopie')->sole();
        $this->assertSame(1, Menu::query()->where('route', ReportResource::VIEW_ROUTE)->count());

        $this->browse(function (Browser $browser) use ($definition, $instance): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section');
            $this->expandSection($browser, 'data-run-form-part="first"')
                ->waitForTextIn('[data-run-form-part="first"]', 'Auswertung anlegen: Rechnungen Kopie → @neu', 15)
                ->assertSeeIn('[data-run-form-part="first"]', 'Menüeintrag anlegen: {{@neu.title}}')
                ->assertSeeIn('[data-process-summary]', 'Legt die Auswertung „Rechnungen Kopie“ als Kopie von „Rechnungen je Status“ an.');

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20);
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitForText('Lauf zurücknehmen', 10)
                ->waitForTextIn('[data-process-undo-structure-remove]', '2 angelegte Auswertungen und Menüeinträge werden gelöscht.', 10)
                ->pause(400);
            $this->clickVisibleButton($browser, 'Angelegtes löschen')
                ->waitFor('[data-process-monitor][data-status="undone"]', 30);
        });

        $this->assertNull($copy->fresh());
        $this->assertSame(0, Menu::query()->where('route', ReportResource::VIEW_ROUTE)->count());
    }

    /** LAU-35: Was das Formular an einem Schritt nicht darstellen kann, sperrt nur diesen Schritt („Nur im JSON“); der Rest bleibt Formular (P5.3a). */
    public function test_a_step_beyond_the_form_is_locked_alone_and_survives_saving(): void
    {
        $definition = $this->define(approve: false);
        $document = $this->dunningDocument();
        $foreign = ['id' => 'deckel', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen', 'where' => 'mahnstufe > 5', 'values' => ['mahnstufe' => '5']];
        $document['steps'][2]['do'][] = $foreign;
        $definition->latestVersion()?->update(['definition' => $document]);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/process-definitions/'.$definition->uuid.'/edit')
                ->waitForText('Ablauf', 15);
            $this->expandSection($browser, 'data-run-form-section')
                ->waitForTextIn('[data-run-form-part="each"]', '2 Schritte', 15)
                ->assertDontSee('Dieser Lauf enthält Angaben, die das Formular nicht darstellen kann.');
            $this->expandSection($browser, 'data-run-form-part="each"')
                ->waitForTextIn('[data-run-form-part="each"]', 'Nur im JSON: record.update_where', 15);
            // Das Formular schreibt weiter: Vorschau aus, der gesperrte Schritt bleibt im Wortlaut.
            $this->expandSection($browser, 'data-run-form-part="preview"')
                ->waitFor('[data-run-form-part="preview"] button[role="switch"]', 15)
                ->click('[data-run-form-part="preview"] button[role="switch"]')
                ->waitForTextIn('[data-run-form-part="preview"]', 'Aus', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $saved = (array) $definition->refresh()->latestVersion()?->document();
        $this->assertSame(['select', 'foreach'], array_column($saved['steps'], 'block'));
        $this->assertEquals($foreign, $saved['steps'][1]['do'][1]);
    }

    /** Eingeklappten Abschnitt öffnen (Filament: Ereignis expand-section mit der id des Abschnitts). */
    private function expandSection(Browser $browser, string $marker): Browser
    {
        $browser->script("const el = document.querySelector('[{$marker}]'); window.dispatchEvent(new CustomEvent('expand-section', {detail: {id: el.id}}));");

        return $browser->pause(400);
    }

    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }

    private function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('rechnungen');
    }

    private function define(bool $approve = true): ProcessDefinition
    {
        $document = $this->dunningDocument();
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => 'mahnlauf',
            'kind' => 'run',
            'name' => ['de' => 'Mahnlauf'],
            'description' => ['de' => 'Mahnt überfällige Rechnungen.'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }

    /**
     * Freigegebener Lauf aus einem Dokument ohne Parameter (P4.2).
     *
     * @param  array<string, mixed>  $document
     */
    private function defineDocument(string $key, string $name, array $document): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => $key, 'kind' => 'run', 'name' => ['de' => $name]]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1,
            'definition' => ['format' => 'saft-process/1', 'kind' => 'run', 'key' => $key, 'trigger' => ['on' => 'manual'], ...$document]]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /** Geteilte Auswertung „Rechnungen je Status“ (gruppiert, mit Anzahl) und ein Dateifeld „Beleg“ (P4.2). */
    private function report(): Report
    {
        app(DynamicSchemaService::class)->addField($this->table(), ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'file', 'options' => ['kinds' => ['office', 'text'], 'max_files' => 3]]);
        $table = $this->table()->loadMissing('fields');
        $id = static fn (string $name): int => (int) $table->fields->firstWhere('name', $name)?->id;

        return Report::query()->create([
            'name' => 'Rechnungen je Status',
            'app_id' => $table->app_id,
            'owner_id' => $this->admin->id,
            'is_shared' => true,
            'definition' => [
                'base' => $table->id,
                'fields' => [['key' => 'status', 'path' => [], 'field' => $id('status')]],
                'groups' => ['status'],
                'measures' => [['key' => 'anzahl', 'agg' => 'count']],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function dunningDocument(): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'key' => 'mahnlauf',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'stichtag', 'type' => 'date', 'default' => "'2026-12-06'", 'label' => ['de' => 'Stichtag']]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'order' => ['faellig_am'],
                    'where' => "status = 'offen' and mahnstufe < 3 and faellig_am < add_days(param(stichtag), -30)"],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer', 'show' => ['nummer', 'faellig_am']],
                ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1', 'status' => "'offen'"]],
                ]],
            ],
        ];
    }

    /** Starten und bis zur Vorschau treiben (wie im Startdialog, ohne Browser). */
    private function start(ProcessDefinition $definition, User $user): ProcessInstance
    {
        $this->actingAs($user);
        $instance = app(ProcessService::class)->start($definition, ['stichtag' => '2026-12-06'], $user);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->work_item_id));

        return $instance->refresh();
    }

    private function drive(ProcessInstance $instance): ProcessInstance
    {
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));

        return $instance->refresh();
    }

    /** Person mit *Eigene Automatisierungen* und Lesen/Ändern der Rechnungen in einer Rolle der App. */
    private function owner(): User
    {
        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([ProcessPermissions::OWN, DataPermissions::name('rechnungen', 'view'), DataPermissions::name('rechnungen', 'update')]);
        $owner = $this->activeUser(self::OWNER)->assignRole($role);
        $owner->update(['name' => 'Eva Eigen']);

        return $owner;
    }

    private function personal(User $owner): ProcessDefinition
    {
        $definition = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $this->personalDocument());
        $definition->update(['is_active' => true]);

        return $definition->refresh();
    }

    /** @return array<string, mixed> Mahnlauf als persönlicher Lauf: ohne Wirkung, mit Grenze. */
    private function personalDocument(): array
    {
        $document = $this->dunningDocument();
        unset($document['effect']);

        return [...$document, 'key' => 'mahnen', 'limits' => ['max_records' => 100]];
    }

    /**
     * Person mit *Assistent: Daten bearbeiten* und Rechten auf den Rechnungen in einer Rolle der App.
     *
     * @param  list<string>  $actions
     */
    private function assistantUser(array $actions = ['view', 'update']): User
    {
        $role = Role::query()->create(['name' => 'Sekretariat', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([...array_map(static fn (string $action): string => DataPermissions::name('rechnungen', $action), $actions), AgentMode::Data->permission()]);
        $user = $this->activeUser(self::ASSISTANT)->assignRole($role);
        $user->update(['name' => 'Sina Sekretariat']);

        return $user;
    }

    /**
     * Definition eines Vorschlags wie aus dem Entwurf des Assistenten: Auswahl und Schritte je Treffer, ohne Vorschau.
     *
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    private function proposalDocument(string $where = "status = 'offen'", array $values = ['mahnstufe' => 'mahnstufe + 1'], string $name = 'Mahnen'): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => $name],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => $where],
                ['id' => 'je_treffer', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => $values],
                ]],
            ],
        ];
    }

    /**
     * Vorschlag ohne KI anlegen (wie `propose_process`).
     *
     * @param  array<string, mixed>|null  $document
     */
    private function propose(User $user, ?array $document = null, ?ProcessInstance $after = null): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $document ?? $this->proposalDocument(), null, $after);
    }

    /** Prozess „Erinnern“ wie aus dem Entwurf des Assistenten: zwei Tage warten, dann die Mahnstufe von R-1 erhöhen. */
    private function proposeProcess(User $user): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'name' => ['de' => 'Erinnern'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
                ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ],
        ], null, null, ['rechnung' => $this->invoices['R-1']]);
    }

    /** Datumsfeld (type="date") setzen: Tippen hängt im Chrome je nach Sprache an Teilfeldern. */
    private function setDate(Browser $browser, string $selector, string $date): void
    {
        $browser->script("const el = document.querySelector('".addslashes($selector)."'); el.value = '".$date."'; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));");
    }

    private function value(string $nummer, string $field): mixed
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->find($this->invoices[$nummer])?->getAttribute($field);
    }

    /** Person aus assistantUser() mit zusätzlich *Eigene Automatisierungen* (für „Für mich speichern“). */
    private function saver(): User
    {
        $user = $this->assistantUser();
        $this->grant($user, [ProcessPermissions::OWN]);

        return $user;
    }

    /** @param  list<string>  $permissions  zusätzlich in der Rolle der Person */
    private function grant(User $user, array $permissions): void
    {
        $user->roles()->firstOrFail()->givePermissionTo($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return array{User, ProcessDefinition} Person und ihr persönlicher Lauf „Meine Mahnung“ aus einem Vorschlag */
    private function saved(): array
    {
        $user = $this->saver();

        return [$user, app(PersonalProcesses::class)->fromInstance($this->propose($user), $user, ['de' => 'Meine Mahnung'], null, 3, true)];
    }

    /**
     * Kunden und ihre Lieferungen mit einer Verknüpfung (für den Parameter „Datensatz“, P6a.1b).
     *
     * @return array<string, int> Firma => Schlüssel
     */
    private function customers(): array
    {
        $schema = app(DynamicSchemaService::class);
        $schema->createTable(['name' => 'kunden', 'label' => 'Kunden'], [['name' => 'firma', 'label' => 'Firma', 'type' => 'string']]);
        $schema->createTable(['name' => 'lieferungen', 'label' => 'Lieferungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
            ['name' => 'geprueft', 'label' => 'Geprüft', 'type' => 'integer'],
        ]);
        $writer = app(RecordWriter::class);
        $customers = [];

        foreach (['Müller AG' => ['L-1', 'L-2'], 'Muster GmbH' => [], 'Weber AG' => ['L-3']] as $firma => $deliveries) {
            $customers[$firma] = (int) $writer->create($this->named('kunden'), ['firma' => $firma])->getKey();

            foreach ($deliveries as $nummer) {
                $this->deliveries[$nummer] = (int) $writer->create($this->named('lieferungen'), ['nummer' => $nummer, 'kunde' => $customers[$firma], 'geprueft' => 0])->getKey();
            }
        }

        return $customers;
    }

    /** @return array<string, mixed> Vorschlag „Lieferungen prüfen“ mit dem Parameter „Datensatz“ aus einer Auswahlkarte */
    private function deliveryDocument(): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Lieferungen prüfen'],
            'params' => [['name' => 'kunde', 'type' => 'record', 'table' => 'kunden', 'required' => true, 'label' => ['de' => 'Kunde']]],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'lieferungen', 'as' => 'treffer', 'where' => 'kunde = param(kunde) and geprueft = 0'],
                ['id' => 'je_treffer', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'pruefen', 'block' => 'command', 'command' => 'record.update', 'values' => ['geprueft' => '1']],
                ]],
            ],
        ];
    }

    /**
     * Sitzung des Assistenten, deren Runde mit einer Auswahlkarte endete, wie sie `choose_record` hinterlässt; mit $chosen
     * hat die Person darauf schon gewählt und der Assistent geantwortet. Ohne Anbieter.
     */
    private function selectionSession(User $user, string $title, ?int $chosen = null): AssistantSession
    {
        $session = AssistantSession::query()->create(['user_id' => $user->id, 'app_id' => $this->table()->app_id, 'mode' => AgentMode::Data->value,
            'title' => $title, 'language' => 'de']);
        $card = [...Card::selection('Welcher Kunde?', 'kunden', '')->toArray(), 'id' => 'c1', 'number' => 2, 'exact' => true];
        $messages = [
            [AgentMessage::USER, null, [new TextBlock($title)]],
            [AgentMessage::ASSISTANT, AssistantMessage::QUESTION, [new ToolUseBlock('t1', ChooseRecordTool::NAME, ['table' => 'kunden', 'question' => 'Welcher Kunde?'])]],
            [AgentMessage::USER, null, [new ToolResultBlock('t1', '{"card":"c1","shown":true}', false, ChooseRecordTool::NAME, ['card' => $card])]],
        ];

        if ($chosen !== null) {
            $messages[] = [AgentMessage::USER, null, [new TextBlock('I chose a record on card c1: reference r1 (table kunden).', ['choice' => ['card' => 'c1', 'ref' => 'r1', 'table' => 'kunden', 'key' => $chosen]])]];
            $messages[] = [AgentMessage::ASSISTANT, AssistantMessage::ANSWER, [new TextBlock('Danke, ich bereite den Lauf vor.')]];
        }

        foreach ($messages as [$role, $kind, $blocks]) {
            $session->assistant_messages()->create(['role' => $role, 'kind' => $kind, 'blocks' => (new AgentMessage($role, $blocks))->toArray()['blocks']]);
        }

        return $session;
    }

    private function named(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    private function delivery(string $nummer, string $field): mixed
    {
        return DynamicRecord::forTable($this->named('lieferungen'))->newQuery()->withoutRowAccess()->find($this->deliveries[$nummer])?->getAttribute($field);
    }
}
