<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSchedule;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Tasks\Types\ProcessStartTask;
use App\Work\WorkService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Läufe (Bereich LAU, B-142 P1a.2, P1b.1): Menü, Bearbeiten mit Zusammenfassung und Freigeben, Startdialog, Vorschau mit
 * Abwahl, eingefrorene Treffer in der Datenansicht, Hinweis auf eine schon offene Instanz, Abbrechen; Rücknahme und
 * Protokoll im Klartext, persönliche Läufe (anlegen, abschalten, kopieren), Zeitplan; verfallene Vorschau und Wartezeit in
 * den Einstellungen (B-223).
 */
class ProcessRunsTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string OWNER = 'eva@example.com';

    private User $admin;

    /** @var array<string, int> */
    private array $invoices = [];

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
            $this->clickVisibleButton($browser, 'Freigeben')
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
    public function test_a_second_start_names_the_open_instance_and_it_can_be_cancelled(): void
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
            $this->rowAction($browser, 'Mahnlauf', 'Starten')
                ->waitForText('Was dieser Lauf tut', 10);
            $this->clickVisibleButton($browser, 'Starten')
                ->waitForText('läuft schon: gestartet von Carla Kollegin', 15)
                ->clickLink('Offene Instanz öffnen')
                ->waitFor('[data-process-cancel]', 20)
                ->click('[data-process-cancel]')
                ->acceptDialog()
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
                ->waitForText('Lauf zurücknehmen?', 10)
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
            $this->clickVisibleButton($browser, 'Bestätigen')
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
            $this->clickVisibleButton($browser, 'Bestätigen')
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

    /** @return list<string> */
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

    private function value(string $nummer, string $field): mixed
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->find($this->invoices[$nummer])?->getAttribute($field);
    }
}
