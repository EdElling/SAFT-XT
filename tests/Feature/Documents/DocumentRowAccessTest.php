<?php

declare(strict_types=1);

namespace Tests\Feature\Documents;

use App\Documents\DocumentBatch;
use App\Documents\Templates\TemplateRenderer;
use App\Filament\Resources\DocumentTemplates\Pages\CreateDocumentTemplate;
use App\Filament\Resources\DocumentTemplates\Pages\EditDocumentTemplate;
use App\Filament\Resources\DocumentTemplates\Schemas\DocumentTemplateForm;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\DocumentsWork;
use App\Work\WorkService;
use Database\Seeders\GitarrenshopDemoSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\RestrictsRows;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Zeilenrechte in Dokumenten (B-020 Z2c Teil B, ARCHITECTURE Nr. 37, ROW_ACCESS.md §7): Dokumente nur für sichtbare
 * Datensätze, in der Vorlage nur sichtbare verknüpfte und Kind-Datensätze, die Vorschau einer Vorlage nur mit
 * sichtbaren Beispielen. Gitarrenshop-Demo; die Kasse sieht nur Einnahmen, Kunden mit Newsletter und Buchungen ab 100.
 */
#[CoversReadSite('app/Work/Types/DocumentsWork.php')]
#[CoversReadSite('app/Documents/Templates/RecordContext.php')]
#[CoversReadSite('app/Filament/Resources/DocumentTemplates/Concerns/PreviewsDocumentTemplate.php')]
#[CoversReadSite('app/Filament/Resources/DocumentTemplates/Schemas/DocumentTemplateForm.php')]
class DocumentRowAccessTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private CustomTable $receipts;

    private DocumentTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        Storage::fake('local');
        $this->seed(GitarrenshopDemoSeeder::class);
        $this->receipts = CustomTable::query()->where('name', 'gitarren_belege')->sole();
        $this->template = DocumentTemplate::query()->where('uuid', GitarrenshopDemoSeeder::INVOICE_TEMPLATE)->sole();
    }

    private function cashier(): User
    {
        return $this->actingAsRestricted($this->restrictedRole('Kasse', [
            'gitarren_belege' => "typ = 'Einnahme'",
            'gitarren_kunden' => 'newsletter = 1',
            'gitarren_buchungen' => 'netto >= 100',
        ], ['gitarren_belege' => ['view'], 'gitarren_kunden' => ['view'], 'gitarren_buchungen' => ['view']], ['documents.generate', 'documents.manage']));
    }

    private function receipt(string $number): DynamicRecord
    {
        return DynamicRecord::forTableName('gitarren_belege')->newQuery()->withoutRowAccess()->where('belegnummer', $number)->sole();
    }

    public function test_documents_are_generated_only_for_visible_records(): void
    {
        $user = $this->cashier();
        $income = $this->receipt('V-2025-001');
        $expense = $this->receipt('E-2025-004');

        $item = app(WorkService::class)->startAndDrive(DocumentsWork::KEY, [
            'template_id' => $this->template->id, 'record_ids' => [$income->getKey(), $expense->getKey()], 'store' => false,
            'format' => DocumentBatch::PDF, 'send' => false, 'copy' => false, 'document' => DocumentTemplate::FORMAT_PDF, 'file' => 'rechnungen.pdf',
        ], $user);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(1, $item->result['generated']);
        $this->assertCount(1, $item->result['notes']);
        $this->assertStringContainsString('#'.$expense->getKey(), $item->result['notes'][0], 'Nicht sichtbar wie gelöscht.');
    }

    public function test_template_renders_only_visible_related_and_child_records(): void
    {
        $user = $this->cashier();
        $renderer = app(TemplateRenderer::class);

        // Rossi (ohne Newsletter) ist nicht sichtbar: Empfänger leer, die Buchung unter 100 fehlt.
        $rossi = $renderer->render($this->template, $this->receipt('V-2025-002'), $user);
        $this->assertStringNotContainsString('Rossi', (string) $rossi->recipient);
        $this->assertStringContainsString('Telecaster-Typ', $rossi->html);
        $this->assertStringNotContainsString('Setup und Einstellung', $rossi->html);

        $meier = $renderer->render($this->template, $this->receipt('V-2025-001'), $user);
        $this->assertStringContainsString('Lena Meier', (string) $meier->recipient);
        $this->assertStringContainsString('Stratocaster-Typ', $meier->html);
    }

    public function test_preview_offers_and_uses_only_visible_samples(): void
    {
        $this->cashier();
        $incomeIds = DynamicRecord::forTableName('gitarren_belege')->newQuery()->where('typ', 'Einnahme')->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all();
        $this->assertNotSame([], $incomeIds);

        $options = DocumentTemplateForm::sampleOptions($this->receipts);
        $this->assertSame([], array_diff(array_keys($options), $incomeIds), 'Nur sichtbare Beispiele.');
        $this->assertSame(count($incomeIds), count($options));

        $sample = CreateDocumentTemplate::defaultSample($this->receipts, (string) $this->template->recipient);
        $this->assertSame('Einnahme', $sample?->getAttribute('typ'));

        // Ein nicht sichtbarer Datensatz als Beispiel ist wie keiner.
        $expense = $this->receipt('E-2025-004');
        Livewire::test(EditDocumentTemplate::class, ['record' => $this->template->getKey()])
            ->set('data.sample_id', (string) $expense->getKey())
            ->assertDispatched('document-template-preview', fn (string $name, array $params): bool => $params['pdf'] === null && str_contains((string) $params['message'], 'noch keine Datensätze'));
    }
}
