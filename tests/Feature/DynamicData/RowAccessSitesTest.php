<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use AnourValar\EloquentSerialize\Facades\EloquentSerializeFacade;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\Data\ExportStart;
use App\DynamicData\Bulk\BulkChange;
use App\DynamicData\Bulk\BulkPreview;
use App\DynamicData\Bulk\BulkUndo;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\RecordCopier;
use App\DynamicData\Ui\DynamicTableBuilder;
use App\DynamicData\Ui\RelationPreview;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Support\RecordLink;
use App\Models\Activity;
use App\Models\BulkChange as BulkChangeHead;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\BulkRecordsWork;
use App\Work\Types\ExportWork;
use App\Work\WorkService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\RestrictsRows;
use Tests\Support\CoversReadSite;

/**
 * Sicherheitstests der übrigen person-Lesestellen (B-020 Z2c Teil B, ARCHITECTURE Nr. 37, ROW_ACCESS.md §7): Export,
 * Datei-Download, Sammeländerung (Auswahl, Vorschau, Rücknahme), Kopieren, Zuordnung einer Verknüpfung beim Import,
 * Vorschau eines verknüpften Datensatzes, Link und Subjekt eines Protokolleintrags. Eine Person der Region Ost sieht
 * nur die Kunden ihrer Region und nur Bestellungen ab 50; alles andere ist für sie nicht vorhanden.
 */
#[CoversReadSite('app/Work/Types/ExportWork.php')]
#[CoversReadSite('app/Commands/Data/ExportStart.php')]
#[CoversReadSite('app/Http/Controllers/RecordFileController.php')]
#[CoversReadSite('app/Work/Types/BulkRecordsWork.php')]
#[CoversReadSite('app/DynamicData/Bulk/BulkPreview.php')]
#[CoversReadSite('app/DynamicData/Bulk/BulkUndo.php')]
#[CoversReadSite('app/DynamicData/RecordCopier.php')]
#[CoversReadSite('app/DynamicData/Import/RecordImporter.php')]
#[CoversReadSite('app/DynamicData/Ui/RelationPreview.php')]
#[CoversReadSite('app/Filament/Support/RecordLink.php')]
#[CoversReadSite('app/Models/Activity.php')]
#[CoversReadSite('app/DynamicData/Eloquent/DynamicAwareMorphTo.php')]
class RowAccessSitesTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private CustomTable $kunden;

    private CustomTable $bestellungen;

    /** @var array<string, DynamicRecord> */
    private array $kunde = [];

    /** @var array<string, DynamicRecord> */
    private array $bestellung = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        Storage::fake('local');
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden', 'export_enabled' => true, 'bulk_enabled' => true], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true, 'show_in_table' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
            ['name' => 'dateien', 'label' => 'Dateien', 'type' => 'file', 'options' => ['kinds' => ['any'], 'max_files' => 3]],
        ]);
        $this->bestellungen = $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen', 'import_enabled' => true], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma', 'copy_with_parent' => true]],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
        ]);
        $this->service()->updateTable($this->kunden, ['detail_field_ids' => [$this->fieldId('bestellungen', 'kunde_id')]]);
        $this->kunden = $this->kunden->fresh('fields');
        $this->bestellungen = $this->bestellungen->fresh('fields');

        $writer = app(RecordWriter::class);

        foreach (['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west', 'West GmbH' => 'west'] as $firma => $region) {
            $this->kunde[$firma] = $writer->create($this->kunden, ['firma' => $firma, 'region' => $region]);
        }

        foreach ([['B-1', 'Ost AG', '100.00'], ['B-2', 'West AG', '100.00'], ['B-3', 'Ost GmbH', '20.00'], ['B-4', 'Ost AG', '10.00']] as [$nummer, $firma, $betrag]) {
            $this->bestellung[$nummer] = $writer->create($this->bestellungen, ['nummer' => $nummer, 'kunde_id' => $this->kunde[$firma]->id, 'betrag' => $betrag]);
        }
    }

    /**
     * Person der Region Ost: Kunden der Region, Bestellungen ab 50.
     *
     * @param  list<string>  $kunden
     * @param  list<string>  $bestellungen
     * @param  list<string>  $permissions
     */
    private function ost(array $kunden = ['view'], array $bestellungen = ['view'], array $permissions = []): User
    {
        return $this->actingAsRestricted($this->restrictedRole('Ost', ['kunden' => "region = 'ost'", 'bestellungen' => 'betrag >= 50'], ['kunden' => $kunden, 'bestellungen' => $bestellungen], $permissions));
    }

    /** @return list<int> */
    private function kundenIds(): array
    {
        return array_map(static fn (DynamicRecord $record): int => (int) $record->id, array_values($this->kunde));
    }

    /** @return array<int, mixed> Rohwerte der Spalte über alle Kunden, ohne Person */
    private function column(string $field): array
    {
        $user = auth()->user();
        auth()->logout();
        $values = DynamicRecord::forTable($this->kunden)->newQuery()->orderBy('id')->get()->mapWithKeys(static fn (DynamicRecord $r): array => [(int) $r->id => $r->getRawOriginal($field)])->all();

        if ($user instanceof User) {
            $this->actingAs($user);
        }

        return $values;
    }

    /** @param  array<string, array<string, mixed>>  $changes */
    private function bulk(array $changes, array $ids, ?int $undoOf = null): WorkItem
    {
        return app(WorkService::class)->startAndDrive(BulkRecordsWork::KEY, array_filter([
            'table_id' => $this->kunden->id, 'changes' => $changes, 'locked' => [], 'record_ids' => $ids, 'dry_run' => false, 'undo_of' => $undoOf,
        ], static fn (mixed $value): bool => $value !== null), auth()->user());
    }

    public function test_export_writes_only_visible_records(): void
    {
        $user = $this->ost(['view', 'export']);
        $query = app(DynamicTableBuilder::class)->query($this->kunden)->orderBy('firma');
        $fields = array_map(static fn (CustomField $field): string => $field->name, app(DynamicTableBuilder::class)->tableFields($this->kunden, null));

        $item = app(WorkService::class)->startAndDrive(ExportWork::KEY, [
            'table_id' => $this->kunden->id, 'fields' => $fields, 'format' => 'csv', 'title' => 'Kunden', 'file' => 'kunden.csv',
            'query' => EloquentSerializeFacade::serialize($query), 'rows' => 2, 'filter' => [], 'search' => '',
        ], $user);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(2, $item->result['rows']);
        $content = (string) Storage::disk('local')->get($item->directory().'/kunden.csv');
        $this->assertStringContainsString('Ost AG', $content);
        $this->assertStringContainsString('Ost GmbH', $content);
        $this->assertStringNotContainsString('West', $content);
    }

    public function test_export_start_as_a_person_counts_and_writes_only_visible_records(): void
    {
        $user = $this->ost(['view', 'export']);
        $context = new CommandContext($user, (int) $this->kunden->app_id, CommandContext::ORIGIN_PERSON, now()->toImmutable());

        $result = app(CommandExecutor::class)->run(ExportStart::KEY, ['table' => 'kunden', 'fields' => ['firma'], 'format' => 'csv'], $context);
        $item = app(WorkService::class)->drive(WorkItem::query()->where('uuid', $result->output['work'])->sole());

        $this->assertSame(2, $result->output['count'], 'Gezählt mit den Zeilenrechten der Person (B-142 P4.3).');
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $content = (string) Storage::disk('local')->get($item->directory().'/'.$item->resultFile());
        $this->assertStringContainsString('Ost AG', $content);
        $this->assertStringNotContainsString('West', $content);
    }

    public function test_file_of_a_hidden_record_is_not_found(): void
    {
        $field = $this->kunden->fields->firstWhere('name', 'dateien');
        $this->assertInstanceOf(CustomField::class, $field);
        $files = [];

        foreach (['Ost AG', 'West AG'] as $firma) {
            $files[$firma] = app(RecordFiles::class)->store($this->kunden, $field, UploadedFile::fake()->createWithContent(strtolower(str_replace(' ', '-', $firma)).'.txt', 'Vertrag '.$firma));
            app(RecordWriter::class)->update($this->kunde[$firma], ['dateien' => [$files[$firma]->toReference()]], WriteOptions::ui());
        }

        $this->ost();

        $this->get(route('files.show', ['file' => $files['Ost AG']->id]))->assertOk();
        $this->get(route('files.show', ['file' => $files['West AG']->id]))->assertNotFound();
    }

    public function test_bulk_change_fails_on_a_hidden_record_and_changes_nothing(): void
    {
        $this->ost(['view', 'update']);
        $change = ['bemerkung' => ['op' => 'set', 'value' => 'geprüft']];

        $all = $this->bulk($change, $this->kundenIds());
        $this->assertSame(WorkItem::FAILED, $all->status, (string) $all->message);
        $this->assertStringContainsString('#'.$this->kunde['West AG']->id, implode(' ', (array) ($all->result['errors'] ?? [])).' '.$all->message);
        $this->assertSame([null, null, null, null], array_values($this->column('bemerkung')), 'Nichts geändert.');

        $visible = $this->bulk($change, [$this->kunde['Ost AG']->id, $this->kunde['Ost GmbH']->id]);
        $this->assertSame([WorkItem::DONE, 2], [$visible->status, $visible->result['changed']], (string) $visible->message);
        $this->assertSame(['geprüft', 'geprüft', null, null], array_values($this->column('bemerkung')));
    }

    public function test_bulk_preview_shows_only_visible_records(): void
    {
        $this->ost(['view', 'update']);

        $preview = BulkPreview::for(BulkChange::fromArray($this->kunden, ['bemerkung' => ['op' => 'set', 'value' => 'geprüft']]), $this->kundenIds());

        $this->assertSame(4, $preview->count, 'Die Auswahl zählt, was übergeben wurde.');
        $this->assertSame(2, $preview->counts['changing']);
        $this->assertSame(['Ost AG', 'Ost GmbH'], array_map(static fn (array $example): string => (string) $example['record']->firma, $preview->examples));
    }

    public function test_bulk_undo_skips_hidden_records(): void
    {
        $this->actingAs($this->superAdmin());
        $head = BulkChangeHead::query()->where('run', (string) $this->bulk(['bemerkung' => ['op' => 'set', 'value' => 'geprüft']], $this->kundenIds())->result['run'])->firstOrFail();
        $this->ost(['view', 'update'], permissions: ['activity_log.view']);

        $preview = BulkUndo::of($head->id, $this->kunden)->preview();
        $this->assertSame([BulkUndo::REVERT => 2, BulkUndo::GONE => 2], array_filter($preview['counts']));
        $this->assertSame(4, $preview['total']);

        $undo = $this->bulk($head->field_changes ?? [], $head->recordIds(), $head->id);
        $this->assertSame(WorkItem::DONE, $undo->status, (string) $undo->message);
        $this->assertSame([2, 2, 2], [(int) $undo->result['reverted'], (int) $undo->result['gone'], (int) $undo->result['skipped']]);
        $this->assertSame([null, null, 'geprüft', 'geprüft'], array_values($this->column('bemerkung')), 'Die nicht sichtbaren Kunden behalten den Wert.');
    }

    public function test_copy_takes_only_visible_child_records(): void
    {
        $this->ost(['view', 'create'], ['view', 'create']);
        $copier = app(RecordCopier::class);
        $original = $this->kunde['Ost AG'];

        $this->assertSame(['bestellungen.kunde_id' => 'Bestellungen (1)'], $copier->options($this->kunden, $original), 'B-4 unter 50 ist nicht sichtbar.');

        $result = $copier->copy($this->kunden, $original, [...RecordCopier::values($this->kunden, $original), 'firma' => 'Ost AG (Kopie)'], [], ['bestellungen.kunde_id']);
        $this->assertSame(1, $result['children']);

        auth()->logout();
        $copied = DynamicRecord::forTable($this->bestellungen)->newQuery()->where('kunde_id', $result['record']->id)->pluck('nummer')->all();
        $this->assertSame(['B-1'], $copied);
    }

    public function test_import_assigns_relations_only_to_visible_records(): void
    {
        $this->ost(['view'], ['view', 'create', 'import']);
        $csv = static function (string $rows): string {
            $path = (string) tempnam(sys_get_temp_dir(), 'saft-test-');
            file_put_contents($path, "Nummer;Kunde;Betrag\n".$rows);

            return $path;
        };

        $hidden = $this->importRecords($this->bestellungen, $path = $csv("B-9;West AG;70\n"), 'bestellungen.csv');
        $this->assertSame(WorkItem::FAILED, $hidden->status);
        $this->assertStringContainsString('„West AG“ wurde nicht gefunden', (string) $hidden->message);
        unlink($path);

        $visible = $this->importRecords($this->bestellungen, $path = $csv("B-8;Ost AG;70\n"), 'bestellungen.csv');
        $this->assertSame(WorkItem::DONE, $visible->status, (string) $visible->message);
        $this->assertSame((int) $this->kunde['Ost AG']->id, (int) DynamicRecord::forTable($this->bestellungen)->newQuery()->where('nummer', 'B-8')->sole()->kunde_id);
        unlink($path);
    }

    public function test_relation_preview_finds_only_visible_records(): void
    {
        $this->ost();
        $field = $this->bestellungen->fields->firstWhere('name', 'kunde_id');
        $this->assertInstanceOf(CustomField::class, $field);

        $livewire = Livewire::test(DynamicDataPage::class, ['table' => 'bestellungen'])->instance();

        // Die Aktion selbst, mit der ID eines nicht sichtbaren Datensatzes (die Liste blendet sie schon aus, Z2b).
        $hidden = RelationPreview::make($field, fn (): int => (int) $this->kunde['West AG']->id, 'preview')?->livewire($livewire);
        $this->assertNotNull($hidden);
        $this->assertSame('Kunden: #'.$this->kunde['West AG']->id, (string) $hidden->getModalHeading());
        $this->assertSame([], $hidden->getExtraModalFooterActions(), 'Kein Link zu einem nicht sichtbaren Datensatz.');

        $visible = RelationPreview::make($field, fn (): int => (int) $this->kunde['Ost AG']->id, 'preview')?->livewire($livewire);
        $this->assertNotNull($visible);
        $this->assertSame('Kunden: Ost AG', (string) $visible->getModalHeading());
        $this->assertCount(1, $visible->getExtraModalFooterActions());
    }

    public function test_log_entries_link_and_load_only_visible_subjects(): void
    {
        $this->ost();
        $entry = fn (string $firma): Activity => Activity::query()->where('log_name', 'dynamic.kunden')->where('subject_id', $this->kunde[$firma]->id)->sole();
        $ost = $entry('Ost AG');
        $west = $entry('West AG');

        $this->assertStringContainsString('/admin/data/kunden', (string) RecordLink::forActivity($ost));
        $this->assertNull(RecordLink::forActivity($west), 'Kein Link zu einem nicht sichtbaren Datensatz.');
        $this->assertNull($west->subject, 'Kein Subjekt (Activity::morphInstanceTo).');

        // Eager Loading über DynamicAwareMorphTo, wie in „Meine Änderungen“ und im Protokoll.
        $loaded = Activity::query()->whereKey([$ost->id, $west->id])->with('subject')->get()->keyBy('id');
        $this->assertInstanceOf(DynamicRecord::class, $loaded[$ost->id]->subject);
        $this->assertNull($loaded[$west->id]->subject);
    }
}
