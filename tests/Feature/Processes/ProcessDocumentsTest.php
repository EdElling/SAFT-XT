<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Documents\Templates\TemplateRenderer;
use App\DynamicData\DataPermissions;
use App\Exceptions\BusinessRuleException;
use App\Mail\DocumentMail;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFiles;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\ProcessUndo;
use App\Processes\ProcessValidator;
use App\Tasks\Types\WorkPruneTask;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Database\Seeders\GitarrenshopDemoSeeder;
use Filament\Support\Facades\FilamentView;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\RestrictsRows;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Belege in Läufen (B-142 P1b.2, PROCESSES.md §8.3, Frage 25): `document.generate` erzeugt je Treffer ein Dokument,
 * legt es auf Wunsch im Datensatz ab und fasst die Dokumente am Ende zu einer Sammeldatei (PDF oder ZIP) zusammen.
 * Mit deklarierter Wirkung ohne Zeilenrechte gerendert, im Namen einer Person nur für sichtbare Datensätze; die
 * Rücknahme löst abgelegte Dokumente, die Dokumente selbst bleiben. Gitarrenshop-Demo, Vorlage „Rechnung“.
 */
#[CoversReadSite('app/Commands/Documents/DocumentGenerate.php')]
#[CoversReadSite('app/Documents/Templates/RecordContext.php')]
class ProcessDocumentsTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private User $admin;

    private CustomTable $receipts;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        Storage::fake('local');
        $this->seed(GitarrenshopDemoSeeder::class);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->receipts = CustomTable::query()->where('name', 'gitarren_belege')->sole();
    }

    public function test_a_run_stores_each_document_collects_them_in_one_pdf_and_undo_detaches_them(): void
    {
        $instance = $this->runInvoices($this->invoices(['store' => true, 'collect' => 'pdf']));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(['Rechnung-V-2025-001.pdf', 'Rechnung-V-2025-002.pdf'], $this->outputs($instance, 'name'));
        $this->assertSame([2, 2], [count($this->filesOf('V-2025-001')), count($this->filesOf('V-2025-002'))], 'Neben der Belegdatei der Demo.');

        $this->assertCount(1, $instance->files);
        $file = array_intersect_key($instance->files[0], ['block' => 0, 'count' => 0, 'format' => 0]);
        ksort($file);
        $this->assertSame(['block' => 'rechnung', 'count' => 2, 'format' => 'pdf'], $file);
        $this->assertStringEndsWith('.pdf', $instance->files[0]['name']);
        $this->assertNotNull(ProcessFiles::file($instance, 0));
        Storage::disk('local')->assertMissing(ProcessFiles::directory($instance).'/parts/rechnung');
        $this->get(route('processes.file', ['uuid' => $instance->uuid, 'index' => 0]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('processes.file', ['uuid' => $instance->uuid, 'index' => 1]))->assertStatus(410);
        // Ein echter Download, kein Seitenwechsel im SPA-Modus (sonst zeigt der Browser die Datei als Text).
        $this->assertFalse(FilamentView::hasSpaMode(route('processes.file', ['uuid' => $instance->uuid, 'index' => 0])));

        $preview = (new ProcessUndo($instance))->preview();
        $this->assertSame([2, 2], [$preview['counts']['revert'], $preview['documents']]);

        $item = app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertStringContainsString('2 erzeugte Dokumente bleiben', (string) $item->message);
        $this->assertSame([1, 1], [count($this->filesOf('V-2025-001')), count($this->filesOf('V-2025-002'))], 'Abgelegte Dokumente sind gelöst.');
        $this->assertNotNull(ProcessFiles::file($instance->refresh(), 0), 'Die Sammeldatei bleibt.');
    }

    public function test_a_zip_without_storing_changes_no_record_and_old_files_are_pruned(): void
    {
        $instance = $this->runInvoices($this->invoices(['collect' => 'zip']));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(['zip', 2], [$instance->files[0]['format'], $instance->files[0]['count']]);
        $this->assertStringEndsWith('.zip', $instance->files[0]['name']);
        $this->assertSame([1, 1], [count($this->filesOf('V-2025-001')), count($this->filesOf('V-2025-002'))]);
        $this->assertSame([], (new ProcessUndo($instance))->items(), 'Ohne Ablage nichts zurückzunehmen.');

        // Aufräumen: nach Ablauf der Tage weg, ebenso Ordner ohne Instanz.
        Storage::disk('local')->put(ProcessFiles::ROOT.'/verwaist/x.pdf', 'x');
        app(WorkPruneTask::class)->run(['days' => 30]);
        $this->assertNotNull(ProcessFiles::file($instance, 0));
        Storage::disk('local')->assertMissing(ProcessFiles::ROOT.'/verwaist');

        $instance->forceFill(['finished_at' => now()->subDays(31)])->save();
        app(WorkPruneTask::class)->run(['days' => 30]);
        $this->assertNull(ProcessFiles::file($instance, 0));
    }

    public function test_declared_runs_render_without_row_access_and_persons_only_get_visible_records(): void
    {
        $cashier = $this->actingAsRestricted($this->restrictedRole('Kasse', [
            'gitarren_belege' => "typ = 'Einnahme'",
            'gitarren_kunden' => 'newsletter = 1',
        ], ['gitarren_belege' => ['view'], 'gitarren_kunden' => ['view'], 'gitarren_buchungen' => ['view']], ['documents.generate']));
        $template = DocumentTemplate::query()->where('uuid', GitarrenshopDemoSeeder::INVOICE_TEMPLATE)->sole();
        $rossi = $this->receipt('V-2025-002');
        $renderer = app(TemplateRenderer::class);

        // Rossi (ohne Newsletter) sieht die Kasse nicht; der Beleg eines Laufs mit deklarierter Wirkung nennt ihn.
        $this->assertStringNotContainsString('Rossi', (string) $renderer->render($template, $rossi, $cashier)->recipient);
        $this->assertStringContainsString('Rossi', (string) $renderer->render($template, $rossi, $cashier, system: true)->recipient);

        // Im Namen der Person: nur sichtbare Datensätze; eine Ausgabe ist wie keine.
        $context = CommandContext::person();
        $result = app(CommandExecutor::class)->run('document.generate', ['template' => 'Rechnung', 'id' => $rossi->getKey()], $context);
        $this->assertSame(['Rechnung-V-2025-002.pdf', false], [$result->output['name'], $result->output['stored']]);

        try {
            app(CommandExecutor::class)->run('document.generate', ['template' => 'Rechnung', 'id' => $this->receipt('E-2025-004')->getKey()], $context);
            $this->fail('Nicht sichtbar wie nicht vorhanden.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.record_not_found', $e->errorCode);
        }

        // Die Sammeldatei eines Laufs mit verborgenen Treffern lädt die startende Person nicht herunter.
        $instance = new ProcessInstance(['user_id' => $cashier->id, 'app_id' => $this->receipts->app_id, 'hidden_hits' => 1]);
        $this->assertFalse($cashier->can('download', $instance));
        $instance->hidden_hits = 0;
        $this->assertTrue($cashier->can('download', $instance));
    }

    public function test_a_run_sends_each_document_to_the_address_of_the_template_after_commit(): void
    {
        Mail::fake();
        $document = $this->invoices(['send' => true]);
        $document['effect'][] = ['command' => 'document.send', 'table' => 'gitarren_belege'];

        $instance = $this->runInvoices($document);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        Mail::assertSent(DocumentMail::class, 2);
        Mail::assertSent(DocumentMail::class, static fn (DocumentMail $mail): bool => str_contains($mail->mailSubject, 'V-2025-001'));
        $this->assertSame([1, 1], $this->outputs($instance, 'sent'));
        $this->assertSame(2, (new ProcessUndo($instance))->mails());

        // Validator: Versand braucht eine Adresse in der Vorlage und ist nicht persönlich.
        $appId = (int) $this->receipts->app_id;
        $codes = fn (array $document, bool $personal = false): array => array_column(app(ProcessValidator::class)->validate($document, $appId, $personal)->errors, 'code');
        $this->assertSame([], $codes($document));
        $this->assertContains('processes.effect_missing', $codes($this->invoices(['send' => true])));
        $this->assertContains('processes.personal_send', $codes($document, personal: true));
        DocumentTemplate::query()->where('uuid', GitarrenshopDemoSeeder::INVOICE_TEMPLATE)->update(['email_to' => null]);
        $this->assertContains('processes.document_no_mail', $codes($document));
    }

    public function test_validator_approval_and_summary(): void
    {
        $appId = (int) $this->receipts->app_id;
        $codes = fn (array $document, bool $personal = false): array => array_column(app(ProcessValidator::class)->validate($document, $appId, $personal)->errors, 'code');

        $this->assertSame([], $codes($this->invoices(['store' => true, 'collect' => 'pdf'])));
        $this->assertContains('processes.effect_missing', $codes($this->invoices(['store' => true], effect: false)));
        $this->assertContains('processes.unknown_template', $codes($this->invoices(['template' => 'Mahnung'])));
        $this->assertContains('processes.document_collect', $codes($this->invoices(['collect' => 'docx'])));

        $document = $this->invoices();
        $document['steps'][] = ['id' => 'oben', 'block' => 'command', 'command' => 'document.generate', 'template' => 'Rechnung'];
        $this->assertContains('processes.document_record', $codes($document));

        DocumentTemplate::query()->where('uuid', GitarrenshopDemoSeeder::INVOICE_TEMPLATE)->update(['file_field' => null]);
        $this->assertContains('processes.document_no_field', $codes($this->invoices(['store' => true])));
        $this->assertSame([], $codes($this->invoices(), personal: true), 'Auch in persönlichen Läufen.');

        // Freigabe: Dokumente erzeugen und Leserecht auf allem, was die Vorlage erreicht.
        $effect = DeclaredEffect::fromArray([['command' => 'document.generate', 'table' => 'gitarren_belege']]);
        $approval = app(ProcessApproval::class);
        $this->assertSame(['document.generate: gitarren_belege'], $approval->missingRights($this->approver([]), $effect, $appId));
        $missing = $approval->missingRights($this->approver(['documents.generate']), $effect, $appId);
        $this->assertContains('record.search: gitarren_kunden', $missing);
        $this->assertContains('record.search: gitarren_buchungen', $missing);
        $this->assertNotContains('record.search: gitarren_belege', $missing);

        $lines = array_column(app(ProcessSummary::class)->lines($this->invoices(['store' => true, 'collect' => 'zip'])), 'text');
        $this->assertContains('Erzeugt das Dokument „Rechnung“ für den Treffer. Legt es im Datensatz ab. Am Ende fasst er alle zu einer ZIP-Datei zum Herunterladen zusammen.', $lines);
    }

    /**
     * Rechnungen V-2025-001 und V-2025-002 als Dokumente.
     *
     * @param  array<string, mixed>  $block  Angaben des Blocks document.generate
     * @return array<string, mixed>
     */
    private function invoices(array $block = [], bool $effect = true): array
    {
        $store = ($block['store'] ?? false) === true;

        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'key' => 'rechnungen',
            'trigger' => ['on' => 'manual'],
            'limits' => ['max_records' => 10],
            ...($effect ? ['effect' => [
                ['command' => 'record.search', 'table' => 'gitarren_belege'],
                ['command' => 'document.generate', 'table' => 'gitarren_belege'],
                ...($store ? [['command' => 'record.update', 'table' => 'gitarren_belege']] : []),
            ]] : []),
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'gitarren_belege', 'as' => 'treffer', 'where' => "belegnummer = 'V-2025-001' or belegnummer = 'V-2025-002'", 'order' => ['belegnummer']],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer', 'show' => ['belegnummer']],
                ['id' => 'je_beleg', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'rechnung', 'block' => 'command', 'command' => 'document.generate', 'template' => 'Rechnung', ...$block],
                ]],
            ],
        ];
    }

    /** @param  array<string, mixed>  $document */
    private function runInvoices(array $document): ProcessInstance
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->receipts->app_id, 'key' => (string) $document['key'], 'kind' => 'run', 'name' => ['de' => 'Rechnungen']]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);
        $instance = app(ProcessService::class)->start($definition->refresh(), [], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $instance = app(ProcessService::class)->confirm($instance->refresh(), [], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));

        return $instance->refresh();
    }

    /** @return list<mixed> */
    private function outputs(ProcessInstance $instance, string $key): array
    {
        return ProcessStep::query()->where('process_instance_id', $instance->id)->where('command', 'document.generate')->orderBy('id')->pluck('output')
            ->map(static fn (mixed $output): mixed => ((array) $output)[$key] ?? null)->all();
    }

    private function receipt(string $number): DynamicRecord
    {
        return DynamicRecord::forTableName('gitarren_belege')->newQuery()->withoutRowAccess()->where('belegnummer', $number)->sole();
    }

    /** @return list<mixed> */
    private function filesOf(string $number): array
    {
        return array_values((array) $this->receipt($number)->dateien);
    }

    /** @param  list<string>  $permissions */
    private function approver(array $permissions): User
    {
        $role = Role::query()->create(['name' => 'freigabe-'.uniqid(), 'guard_name' => 'web', 'app_id' => $this->receipts->app_id]);
        $role->givePermissionTo([ProcessPermissions::MANAGE, DataPermissions::name('gitarren_belege', 'view'), ...$permissions]);

        return User::factory()->create()->assignRole($role);
    }
}
