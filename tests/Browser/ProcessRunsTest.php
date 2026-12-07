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
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Services\DynamicSchemaService;
use App\Work\WorkService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Läufe (Bereich LAU, B-142 P1a.2): Menü, Bearbeiten mit Zusammenfassung und Freigeben, Startdialog, Vorschau mit
 * Abwahl, eingefrorene Treffer in der Datenansicht, Hinweis auf eine schon offene Instanz, Abbrechen.
 */
class ProcessRunsTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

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
                ->waitFor('[data-process-data-link]', 30)
                ->click('[data-process-data-link]')
                ->waitForText('R-1', 20)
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

    private function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('rechnungen');
    }

    private function define(bool $approve = true): ProcessDefinition
    {
        $document = [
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

    /** Starten und bis zur Vorschau treiben (wie im Startdialog, ohne Browser). */
    private function start(ProcessDefinition $definition, User $user): ProcessInstance
    {
        $this->actingAs($user);
        $instance = app(ProcessService::class)->start($definition, ['stichtag' => '2026-12-06'], $user);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->work_item_id));

        return $instance->refresh();
    }

    private function value(string $nummer, string $field): mixed
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->find($this->invoices[$nummer])?->getAttribute($field);
    }
}
