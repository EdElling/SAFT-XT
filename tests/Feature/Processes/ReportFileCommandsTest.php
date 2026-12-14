<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\Files\FileAttach;
use App\Commands\Files\FileDetach;
use App\Commands\Reports\ReportRun;
use App\DynamicData\Files\FilePruner;
use App\Exceptions\BusinessRuleException;
use App\Mail\ProcessMail;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\RecordFile;
use App\Models\Report;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessFiles;
use App\Processes\ProcessUndo;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail as Mailer;
use Illuminate\Support\Facades\Storage;

/**
 * Dateien und Auswertungen in Läufen (B-142 P4.2, ARCHITECTURE Nr. 92, PROCESSES.md §5.2): `report.run` mit Datenstufe
 * je Spalte und Datei im Ordner der Instanz, Anhang an `mail`, `file.attach` und `file.detach` mit Rücknahme über die
 * Kennung der Datei, ein Lauf ohne Auswahl.
 */
class ReportFileCommandsTest extends ProcessTestCase
{
    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->service()->addField($this->table(), ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'file', 'options' => ['kinds' => ['office', 'text'], 'max_files' => 3]]);

        $table = $this->table()->loadMissing('fields');
        $id = static fn (string $name): int => (int) $table->fields->firstWhere('name', $name)?->id;
        $this->report = Report::query()->create([
            'name' => 'Rechnungen je Status',
            'app_id' => $table->app_id,
            'owner_id' => $this->admin->id,
            'is_shared' => true,
            'definition' => [
                'base' => $table->id,
                'fields' => [
                    ['key' => 'status', 'path' => [], 'field' => $id('status')],
                    ['key' => 'nummer', 'path' => [], 'field' => $id('nummer')],
                ],
                'groups' => ['status'],
                'measures' => [['key' => 'anzahl', 'agg' => 'count']],
            ],
        ]);
    }

    public function test_a_run_without_selection_mails_the_report_as_attachment(): void
    {
        Mailer::fake();

        $instance = $this->start($this->define($this->reportMail()));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('chef@example.ch')
            && count($mail->attachments()) === 1 && $mail->attachments()[0]->as === 'Rechnungen je Status.xlsx');

        $files = (array) $instance->files;
        $this->assertCount(1, $files);
        $this->assertSame([ProcessFiles::REPORT, 'Rechnungen je Status.xlsx'], [$files[0]['kind'] ?? null, $files[0]['name'] ?? null]);
        Storage::disk('local')->assertExists(ProcessFiles::directory($instance).'/'.$files[0]['path']);

        $output = (array) ProcessStep::query()->where('process_instance_id', $instance->id)->where('command', ReportRun::KEY)->value('output');
        $this->assertSame(2, $output['count'] ?? null, 'Zwei Gruppen: offen und bezahlt.');
        $this->assertArrayNotHasKey('rows', $output, 'Das Protokoll hält nur Anzahl und Datei, keine Zeilen.');
    }

    public function test_the_report_result_carries_a_data_level_per_column(): void
    {
        $context = new CommandContext($this->admin, (int) $this->table()->app_id, CommandContext::ORIGIN_PERSON, now()->toImmutable());

        $result = app(CommandExecutor::class)->run(ReportRun::KEY, ['report' => $this->report->uuid, 'format' => 'none'], $context);
        $columns = array_column((array) $result->output['columns'], 'level', 'key');

        $this->assertSame(['status' => 2, 'anzahl' => 1], $columns, 'Gruppe auf einem Auswahlfeld: Stufe 2; Anzahl: Stufe 1.');
        $this->assertSame(2, $result->output['count']);
        $this->assertNull($result->output['file']);
    }

    public function test_a_declared_effect_runs_only_shared_and_declared_reports(): void
    {
        $context = fn (array $effect): CommandContext => new CommandContext($this->admin, (int) $this->table()->app_id, CommandContext::ORIGIN_PROCESS, now()->toImmutable(),
            DeclaredEffect::fromArray($effect), 'process:test');

        try {
            app(CommandExecutor::class)->run(ReportRun::KEY, ['report' => $this->report->uuid, 'format' => 'none'], $context([['command' => ReportRun::KEY, 'report' => 'andere']]));
            $this->fail('Nicht deklarierte Auswertung');
        } catch (AuthorizationException) {
        }

        $this->report->update(['is_shared' => false]);

        try {
            app(CommandExecutor::class)->run(ReportRun::KEY, ['report' => $this->report->uuid, 'format' => 'none'], $context([['command' => ReportRun::KEY, 'report' => $this->report->uuid]]));
            $this->fail('Nicht geteilte Auswertung');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.unknown_report', $e->errorCode);
        }
    }

    public function test_attach_and_detach_per_hit_and_undo_brings_detached_files_back(): void
    {
        $instance = $this->confirm($this->start($this->define($this->attaching())));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame('Rechnungen je Status.csv', $this->files('R-1')[0]['name'] ?? null);
        $this->assertSame(['R-1', 'R-2', 'R-4', 'R-5'], RecordFile::query()->whereNotNull('record_id')->get()
            ->map(fn (RecordFile $f): string => (string) array_search((int) $f->record_id, $this->invoices, true))->sort()->values()->all());

        $detach = $this->start($this->define($this->detaching('beleg')), []);
        $this->assertSame(ProcessInstance::DONE, $detach->status, (string) $detach->message);
        $this->assertNull($this->value('R-1', 'beleg'));
        $parked = RecordFile::query()->whereNull('record_id')->sole();
        $this->assertSame('process:'.$detach->uuid, $parked->detached_run);
        $this->assertSame(1, (new ProcessUndo($detach))->files());

        // Die geparkte Datei überlebt das Aufräumen, solange die Instanz besteht.
        $this->travel(2)->days();
        app(FilePruner::class)->prune();
        $this->assertNotNull($parked->fresh());

        $this->actingAs($this->admin);
        app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $detach->id], $this->admin, $detach->app_id);

        $this->assertSame((string) $this->invoices['R-1'], $parked->fresh()?->record_id);
        $this->assertNull($parked->fresh()?->detached_run);
        $this->assertSame($parked->id, $this->files('R-1')[0]['id'] ?? null);
    }

    public function test_attach_copies_the_files_of_another_record(): void
    {
        $this->confirm($this->start($this->define($this->attaching())));
        $context = new CommandContext($this->admin, (int) $this->table()->app_id, CommandContext::ORIGIN_PERSON, now()->toImmutable());

        $result = app(CommandExecutor::class)->run(FileAttach::KEY, ['table' => 'rechnungen', 'id' => $this->invoices['R-3'], 'field' => 'beleg',
            'from' => ['table' => 'rechnungen', 'id' => $this->invoices['R-1'], 'field' => 'beleg']], $context);

        $this->assertSame(1, $result->output['attached']);
        $copy = $this->files('R-3')[0];
        $this->assertNotSame($this->files('R-1')[0]['id'], $copy['id'], 'Eine Kopie mit eigener Kennung.');

        $result = app(CommandExecutor::class)->run(FileDetach::KEY, ['table' => 'rechnungen', 'id' => $this->invoices['R-3'], 'field' => 'beleg'], $context);
        $this->assertSame([1, 0], [$result->output['detached'], $result->output['kept']]);
    }

    public function test_the_validator_checks_reports_file_fields_and_attachments(): void
    {
        $codes = fn (array $document): array => array_column(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id)->errors, 'code');

        $this->assertSame([], $codes($this->reportMail()), 'Ein Lauf ohne Auswahl ist gültig.');
        $this->assertContains('processes.foreach_missing', $codes($this->reportMail(['steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer'],
        ]])));
        $this->assertContains('processes.unknown_report', $codes($this->reportMail(['steps' => [
            ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => 'gibt-es-nicht', 'as' => 'bericht'],
        ]])));
        $this->assertContains('processes.report_variable', $codes($this->reportMail(['steps' => [
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'chef@example.ch'], 'subject' => 'X', 'attach' => ['@bericht']],
        ]])));
        $this->assertContains('processes.not_a_file_field', $codes($this->detaching('nummer')));
    }

    /**
     * Auswertung einmal vorweg und als Anhang einer E-Mail, ohne Auswahl.
     *
     * @return array<string, mixed>
     */
    private function reportMail(array $overrides = []): array
    {
        return $this->dunning([
            'key' => 'bericht',
            'params' => [],
            'effect' => [['command' => 'report.run', 'report' => $this->report->uuid], ['command' => 'mail']],
            'steps' => [
                ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => $this->report->uuid, 'as' => 'bericht'],
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'chef@example.ch'],
                    'subject' => 'Rechnungen: {{@bericht.count}} Gruppen', 'attach' => ['@bericht']],
            ],
            ...$overrides,
        ]);
    }

    /** @return array<string, mixed> */
    private function attaching(): array
    {
        return $this->dunning([
            'key' => 'anhaengen',
            'effect' => [
                ['command' => 'report.run', 'report' => $this->report->uuid],
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'file.attach', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => $this->report->uuid, 'format' => 'csv', 'as' => 'bericht'],
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "status = 'offen'"],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer', 'show' => ['nummer']],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'anhaengen', 'block' => 'command', 'command' => 'file.attach', 'field' => 'beleg', 'report' => '@bericht'],
                ]],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function detaching(string $field): array
    {
        return $this->dunning([
            'key' => 'entfernen',
            'params' => [],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'file.detach', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'entfernen', 'block' => 'command', 'command' => 'file.detach', 'field' => $field],
                ]],
            ],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function files(string $nummer): array
    {
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);

        return array_values((array) $record->getAttribute('beleg'));
    }
}
