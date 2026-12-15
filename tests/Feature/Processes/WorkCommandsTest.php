<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\Data\ExportStart;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Mail\ProcessMail;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\ProcessWait;
use App\Models\WorkItem;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessBudget;
use App\Processes\ProcessFiles;
use App\Processes\ProcessRunner;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail as Mailer;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\Work\StartableWork;

/**
 * Arbeiten starten in Läufen und Prozessen (B-142 P4.3, ARCHITECTURE Nr. 93, PROCESSES.md §5.2, §7): `export.start`
 * mit Datei für die E-Mail, `import.start` aus einem Dateifeld mit Rücknahme, `work.start` mit Parametern nach dem
 * Schema der Art, Warten auf eine Arbeit als Wartepunkt mit Abbruch.
 */
class WorkCommandsTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['work.types' => [...(array) config('work.types'), StartableWork::class]]);
        $this->table()->update(['export_enabled' => true, 'import_enabled' => true]);
        $this->service()->addField($this->table(), ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'file', 'options' => ['kinds' => ['office', 'text'], 'max_files' => 3]]);
    }

    public function test_a_run_exports_waits_for_the_file_and_mails_it(): void
    {
        Mailer::fake();

        $instance = $this->start($this->define($this->exporting()), []);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => count($mail->attachments()) === 1
            && str_starts_with((string) $mail->attachments()[0]->as, 'rechnungen_') && str_ends_with((string) $mail->attachments()[0]->as, '.xlsx'));

        $files = (array) $instance->files;
        $this->assertSame([ProcessFiles::EXPORT, 4], [$files[0]['kind'] ?? null, $files[0]['count'] ?? null], 'Vier offene Rechnungen.');
        Storage::disk('local')->assertExists(ProcessFiles::directory($instance).'/'.$files[0]['path']);

        $output = (array) ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'export')->value('output');
        $this->assertSame(['work', WorkItem::DONE, 4], [$output['woken'] ?? null, $output['status'] ?? null, $output['count'] ?? null]);
        $this->assertSame(0, ProcessWait::query()->count(), 'Das Abonnement ist nach dem Aufwachen weg.');
    }

    public function test_a_declared_export_reads_without_row_access_and_a_person_with_hers(): void
    {
        $appId = (int) $this->table()->app_id;
        $effect = DeclaredEffect::fromArray([['command' => ExportStart::KEY, 'table' => 'rechnungen']]);
        $declared = CommandContext::forDeclaredEffect(null, $appId, $effect, 'process:test', now()->toImmutable(), new ProcessBudget);
        $trial = CommandContext::forDeclaredEffect(null, $appId, $effect, 'process:test', now()->toImmutable(), new ProcessBudget, trial: true);

        $result = app(CommandExecutor::class)->run(ExportStart::KEY, ['table' => 'rechnungen'], $trial);
        $this->assertSame(['trial', 5], [$result->output['status'], $result->output['count']], 'Ohne Person: alle Rechnungen, nichts gestartet.');

        $this->table()->update(['export_enabled' => false]);

        try {
            app(CommandExecutor::class)->run(ExportStart::KEY, ['table' => 'rechnungen'], $declared);
            $this->fail('Export nicht freigegeben');
        } catch (AuthorizationException $e) {
            $this->assertSame(__('commands.errors.export_disabled', ['table' => 'Rechnungen']), $e->getMessage());
        }
    }

    public function test_a_run_imports_the_file_of_a_record_and_undo_trashes_the_new_records(): void
    {
        $field = $this->table()->loadMissing('fields')->fields->firstWhere('name', 'beleg');
        $file = app(RecordFiles::class)->store($this->table(), $field, UploadedFile::fake()->createWithContent('neu.csv', "Nummer;Mahnstufe\nR-10;0\nR-11;1\n"));
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']);
        app(RecordWriter::class)->update($record, ['beleg' => [$file->toReference()]], WriteOptions::ui());

        $instance = $this->start($this->define($this->importing()), []);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(2, $this->imported()->count());
        $this->assertSame(2, $instance->counter()['records'] ?? null, 'Die importierten Datensätze zählen gegen die Grenze.');
        $this->assertSame(2, ((array) ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'import')->value('output'))['count'] ?? null);

        $this->actingAs($this->admin);
        app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);

        $this->assertSame(0, $this->imported()->count(), 'Die Rücknahme legt die importierten Datensätze in den Papierkorb.');
        $this->assertSame(2, $this->imported()->onlyTrashed()->count());
    }

    public function test_undo_trashes_imported_records_also_after_a_field_was_renamed(): void
    {
        $field = $this->table()->loadMissing('fields')->fields->firstWhere('name', 'beleg');
        $file = app(RecordFiles::class)->store($this->table(), $field, UploadedFile::fake()->createWithContent('neu.csv', "Nummer;Mahnstufe\nR-10;0\nR-11;1\n"));
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']);
        app(RecordWriter::class)->update($record, ['beleg' => [$file->toReference()]], WriteOptions::ui());
        $instance = $this->start($this->define($this->importing()), []);
        $this->assertSame(2, $this->imported()->count());

        // Die Einträge des Imports nennen das Feld noch beim alten Namen (B-284).
        $this->service()->updateField($this->table()->fields()->where('name', 'mahnstufe')->sole(), ['name' => 'stufe']);

        $this->actingAs($this->admin);
        $item = app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);

        $this->assertSame(2, $this->imported()->onlyTrashed()->count(), (string) $item->message);
        $this->assertArrayNotHasKey('lost_fields', (array) $item->result);
    }

    public function test_an_import_larger_than_the_remaining_budget_fails(): void
    {
        $field = $this->table()->loadMissing('fields')->fields->firstWhere('name', 'beleg');
        $file = app(RecordFiles::class)->store($this->table(), $field, UploadedFile::fake()->createWithContent('neu.csv', "Nummer\nR-10\nR-11\nR-12\n"));
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']);
        app(RecordWriter::class)->update($record, ['beleg' => [$file->toReference()]], WriteOptions::ui());

        $instance = $this->start($this->define($this->importing(['limits' => ['max_records' => 2]])), []);

        $this->assertSame(ProcessInstance::FAILED, $instance->status);
        $this->assertSame(ProcessRunner::WORK_FAILED, ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'import')->value('error_code'));
        $this->assertSame(0, $this->imported()->count());
        $this->assertSame(WorkItem::FAILED, WorkItem::query()->where('type', 'record_import')->sole()->status);
    }

    public function test_work_start_passes_typed_parameters_and_on_error_decides(): void
    {
        $instance = $this->start($this->define($this->working(['total' => '1 + 2', 'bis' => 'add_days(today(), 1)'])), []);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $item = WorkItem::query()->where('type', StartableWork::KEY)->sole();
        $parameters = (array) $item->parameters;
        $this->assertSame(3, $parameters['total'] ?? null, 'Zahl als ganze Zahl nach dem Schema.');
        $this->assertFalse($parameters['fail'] ?? null, 'Vorgabe aus dem Schema.');
        $this->assertSame(now()->addDay()->toDateString(), $parameters['bis'] ?? null, 'Datum als JJJJ-MM-TT.');
        $this->assertContains('3 gezählt', $this->notified(), 'Das Ergebnis steht als @arbeit.count bereit.');

        $continued = $this->start($this->define($this->working(['total' => '3', 'fail' => '1 = 1'], 'continue', 'weiter')), []);
        $this->assertSame(ProcessInstance::DONE, $continued->status, (string) $continued->message);
        $this->assertContains('nicht fertig', $this->notified(), '@arbeit.done ist falsch.');

        $failed = $this->start($this->define($this->working(['total' => '3', 'fail' => '1 = 1'], key: 'scheitern')), []);
        $this->assertSame(ProcessInstance::FAILED, $failed->status);
        $this->assertStringContainsString('Zählen auf Abruf', (string) $failed->message);
    }

    public function test_the_validator_and_the_approval_check_the_new_commands(): void
    {
        $appId = (int) $this->table()->app_id;
        $codes = fn (array $document): array => array_column(app(ProcessValidator::class)->validate($document, $appId)->errors, 'code');

        $this->assertSame([], $codes($this->exporting()));
        $this->assertSame([], $codes($this->working(['total' => '3'])));
        $this->assertContains('processes.work_type', $codes($this->working([], type: 'gibt_es_nicht')));
        $this->assertContains('processes.work_param_required', $codes($this->working([])));
        $this->assertContains('processes.work_param_unknown', $codes($this->working(['total' => '3', 'menge' => '1'])));
        $this->assertContains('processes.invalid_value', $codes($this->working(['total' => '0'])), 'Fester Wert unter dem Minimum.');

        // Warten nur unter „Zuerst“, nicht je Treffer.
        $perHit = $this->exporting(['steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer'],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                ['id' => 'export', 'block' => 'command', 'command' => 'export.start', 'table' => 'rechnungen', 'wait' => true],
            ]],
        ]]);
        $this->assertContains('processes.work_wait_position', $codes($perHit));

        $this->table()->update(['export_enabled' => false]);
        $this->assertContains('processes.export_disabled', $codes($this->exporting()));

        // Freigabe: Rechte wie beim Export von Hand; die Art entscheidet mit den festen Parametern.
        $this->table()->update(['export_enabled' => true]);
        $person = $this->person([...self::dataRights('view'), self::manage()]);
        $missing = fn (array $document): array => app(ProcessApproval::class)->missingRights($person, DeclaredEffect::fromArray($document['effect']), $appId, $document);

        $this->assertContains('export.start: rechnungen', $missing($this->exporting()));
        $this->assertNotContains('work.start: '.StartableWork::KEY, $missing($this->working(['total' => '3'])));
        $this->assertContains('work.start: '.StartableWork::KEY, $missing($this->working(['total' => '500'])), 'Mehr als 100 nur für den Super-Admin.');
    }

    public function test_a_process_waits_for_the_work_and_cancelling_cancels_it(): void
    {
        config(['work.driver' => 'queue', 'queue.default' => 'database']);
        Queue::fake();

        $definition = $this->process($this->working(['total' => '3'], kind: 'process', key: 'warten'));
        $instance = app(ProcessService::class)->start($definition, [], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $instance->refresh();

        $item = WorkItem::query()->where('type', StartableWork::KEY)->sole();
        $this->assertSame([ProcessInstance::WAITING, 'work', $item->id], [$instance->status, $instance->position['wait'] ?? null, $instance->position['work'] ?? null]);
        $this->assertSame(ProcessInstance::WAITING_WORK, $instance->displayStatus());
        $this->assertSame($item->id, ProcessWait::query()->sole()->work_item_id);

        app(ProcessService::class)->cancel($instance, $this->admin);

        $this->assertSame(WorkItem::CANCELLED, $item->fresh()->status, 'Mit der Instanz endet die abgewartete Arbeit.');
    }

    public function test_the_end_of_the_work_wakes_the_waiting_process(): void
    {
        config(['work.driver' => 'queue', 'queue.default' => 'database']);
        Queue::fake();

        $definition = $this->process($this->working(['total' => '3'], kind: 'process', key: 'aufwachen'));
        $instance = app(ProcessService::class)->start($definition, [], $this->admin);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);

        app(WorkService::class)->drive(WorkItem::query()->where('type', StartableWork::KEY)->sole());
        $this->drive($instance);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertContains('3 gezählt', $this->notified());
        $this->assertSame(0, ProcessWait::query()->count());
    }

    /**
     * Export der offenen Rechnungen unter „Zuerst“, warten, als Anhang einer E-Mail.
     *
     * @return array<string, mixed>
     */
    private function exporting(array $overrides = []): array
    {
        return $this->dunning([
            'key' => 'export',
            'params' => [],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'export.start', 'table' => 'rechnungen'],
                ['command' => 'mail'],
            ],
            'steps' => [
                ['id' => 'export', 'block' => 'command', 'command' => 'export.start', 'table' => 'rechnungen', 'where' => "status = 'offen'",
                    'fields' => ['nummer', 'faellig_am'], 'wait' => true, 'as' => 'export'],
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'chef@example.ch'],
                    'subject' => '{{@export.count}} offene Rechnungen', 'attach' => ['@export']],
            ],
            ...$overrides,
        ]);
    }

    /** @return array<string, mixed> */
    private function importing(array $overrides = []): array
    {
        return $this->dunning([
            'key' => 'import',
            'params' => [],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'import.start', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'import', 'block' => 'command', 'command' => 'import.start', 'table' => 'rechnungen',
                    'from' => ['table' => 'rechnungen', 'record' => (string) $this->invoices['R-1'], 'field' => 'beleg'], 'wait' => true, 'as' => 'import'],
            ],
            ...$overrides,
        ]);
    }

    /**
     * Arbeit starten, warten, das Ergebnis melden.
     *
     * @param  array<string, string>  $params
     * @return array<string, mixed>
     */
    private function working(array $params, ?string $onError = null, string $key = 'arbeit', string $kind = 'run', string $type = StartableWork::KEY): array
    {
        return $this->dunning([
            'kind' => $kind,
            'key' => $key,
            'params' => [],
            'effect' => [['command' => 'work.start', 'work' => $type], ['command' => 'notify']],
            'steps' => [
                ['id' => 'arbeit', 'block' => 'command', 'command' => 'work.start', 'type' => $type, 'params' => $params, 'wait' => true, 'as' => 'arbeit',
                    ...($onError === null ? [] : ['on_error' => $onError])],
                ['id' => 'pruefen', 'block' => 'if', 'condition' => '@arbeit.done', 'then' => [
                    ['id' => 'fertig', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => '{{@arbeit.count}} gezählt'],
                ], 'else' => [
                    ['id' => 'offen', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'nicht fertig'],
                ]],
            ],
        ]);
    }

    /** @param  array<string, mixed>  $document */
    private function process(array $document): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id, 'key' => (string) $document['key'], 'kind' => 'process', 'name' => ['de' => (string) $document['key']],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /**
     * Titel der Mitteilungen an die startende Person.
     *
     * @return list<string>
     */
    private function notified(): array
    {
        return $this->admin->notifications()->get()->map(static fn ($n): string => (string) ($n->data['title'] ?? ''))->values()->all();
    }

    /** @return Builder<DynamicRecord> */
    private function imported(): Builder
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->whereIn('nummer', ['R-10', 'R-11', 'R-12']);
    }
}
