<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessService;
use App\Processes\ProcessUndo;
use App\Work\WorkService;
use Database\Seeders\MusikschuleDemoSeeder;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Mengen und Belege in Läufen (Bereich LAU, B-142 P1b.2) am Rechnungslauf der Musikschule-Demo: Parameter „Datensatz“
 * im Startdialog, je Schülerin oder Schüler Rechnung mit Positionen und Semesterrechnung, Sammel-PDF auf der
 * Instanzseite, Rücknahme mit dem Hinweis auf die bleibenden Dokumente.
 */
class ProcessInvoiceRunTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string MODAL = 'mountedActionSchema0.';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->superAdmin(self::ADMIN);
        // Zweimal wie beim Aktualisieren: Installation, dann Verknüpfungen und Rechnungslauf.
        $this->seed(MusikschuleDemoSeeder::class);
        $this->seed(MusikschuleDemoSeeder::class);
    }

    /** LAU-11 */
    public function test_the_invoice_run_starts_with_a_chosen_semester_and_offers_one_pdf_with_all_invoices(): void
    {
        $invoicesBefore = $this->rows('rechnungen');

        $this->browse(function (Browser $browser): void {
            // Die Liste zeigt die Läufe der aktuellen App; die Musikschule über die App-Auswahl (?tab=).
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-definitions?tab=app-'.MusikschuleDemoSeeder::installedApp()?->id)
                ->waitForText('Rechnungslauf', 15);
            $this->rowAction($browser, 'Rechnungslauf', 'Starten')
                ->waitForText('Was dieser Lauf tut', 10)
                ->assertSee('Semester');
            $this->pickOption($browser, self::MODAL.'semester', 'FS 2027');
            $this->clickVisibleButton($browser, 'Starten')
                ->waitFor('[data-preview-confirm]', 60)
                ->assertSeeIn('[data-process-preview]', 'Lena')
                ->waitForTextIn('[data-preview-confirm]', 'Bestätigen und 3 verarbeiten', 10)
                ->click('[data-preview-confirm]')
                ->waitUsing(120, 500, fn (): bool => $this->openInstance()->status === ProcessInstance::DONE)
                ->waitFor('[data-process-file]', 30)
                ->assertSeeIn('[data-process-file]', 'herunterladen (3 Dokumente)');

            // Die Datei kommt als PDF, nicht als Seite (SPA-Modus); im Browser abgerufen, mit der Sitzung.
            $type = $browser->driver->executeAsyncScript(<<<'JS'
                const done = arguments[0];
                fetch(document.querySelector('[data-process-file] a').href).then(r => done(r.status + ' ' + r.headers.get('content-type')));
            JS);
            $this->assertSame('200 application/pdf', $type);
        });

        $this->assertSame(3, $this->rows('rechnungen') - $invoicesBefore);
        $this->assertSame(3, $this->openInstance()->files[0]['count'] ?? null);
    }

    /** LAU-12 */
    public function test_undoing_the_invoice_run_names_the_documents_that_stay(): void
    {
        $invoicesBefore = $this->rows('rechnungen');
        $instance = $this->runInvoices();
        $this->assertSame([ProcessInstance::DONE, 3], [$instance->status, $this->rows('rechnungen') - $invoicesBefore], (string) $instance->message);
        $revert = (new ProcessUndo($instance))->preview()['counts']['revert'];

        $this->browse(function (Browser $browser) use ($instance, $revert): void {
            $this->login($browser, self::ADMIN)
                ->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-monitor][data-status="done"]', 20);
            $this->clickVisibleButton($browser, 'Zurücknehmen')
                ->waitFor('[data-process-undo-documents]', 10)
                ->assertSeeIn('[data-process-undo-documents]', '3 erzeugte Dokumente bleiben')
                ->assertSeeIn('[data-process-undo-tables]', 'Rechnungen: 3')
                ->pause(400);
            $this->clickVisibleButton($browser, $revert.' Datensätze zurücknehmen')
                ->waitFor('[data-process-monitor][data-status="undone"]', 60)
                ->assertSeeIn('[data-process-status]', 'Zurückgenommen')
                ->assertPresent('[data-process-file]');
        });

        $this->assertSame(0, $this->rows('rechnungen') - $invoicesBefore, 'Die Rechnungen sind im Papierkorb.');
        $this->assertSame(3, DynamicRecord::forTableName('musikschule_anmeldungen')->newQuery()->withoutRowAccess()
            ->where('status', 'aktiv')->whereNull('rechnung')->count(), 'Die Anmeldungen sind wieder offen.');
    }

    private function definition(): ProcessDefinition
    {
        return ProcessDefinition::query()->where('key', MusikschuleDemoSeeder::INVOICE_RUN)->sole();
    }

    private function openInstance(): ProcessInstance
    {
        return $this->definition()->instances()->sole();
    }

    /** Rechnungslauf für das FS 2027 ohne Browser starten, bestätigen und durchlaufen lassen. */
    private function runInvoices(): ProcessInstance
    {
        $this->actingAs($this->admin);
        $semester = (int) DynamicRecord::forTableName('musikschule_semester')->newQuery()->withoutRowAccess()->where('bezeichnung', 'FS 2027')->value('id');
        $instance = app(ProcessService::class)->start($this->definition(), ['semester' => $semester, 'datum' => '2026-12-07', 'frist' => '30'], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $instance = app(ProcessService::class)->confirm($instance->refresh(), [], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));

        return $instance->refresh();
    }

    private function rows(string $table): int
    {
        return DynamicRecord::forTableName('musikschule_'.$table)->newQuery()->withoutRowAccess()->count();
    }
}
