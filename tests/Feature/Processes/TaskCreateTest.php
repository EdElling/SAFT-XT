<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\DataPermissions;
use App\DynamicData\Write\WriteOptions;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Processes\HumanTasks;
use App\Processes\ProcessFormat;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleSummary;
use App\Processes\Rules\RuleTrial;
use App\Tasks\Types\ProcessResumeTask;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Befehl `task.create` (B-142 P3.3, Frage 26): Aufgabe ohne Warten aus Regeln nachher und Läufen, zugewiesen wie eine
 * Mitteilung, mit Datensatz und Frist; im Probelauf und nach einem Rollback keine Aufgabe.
 */
class TaskCreateTest extends RuleTestCase
{
    public function test_a_rule_after_creates_a_task_for_the_person_in_a_field_with_the_record_and_a_deadline(): void
    {
        $responsible = $this->person([DataPermissions::name('anmeldungen', 'view')], 'Kursleitung');
        $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00:00', (string) config('app.timezone')));
        $this->defineRule($this->rule('aufgabe', ['events' => ['created']], [
            ['id' => 'pruefen', 'block' => 'command', 'command' => 'task.create', 'to' => ['user' => 'verantwortlich'],
                'title' => ['de' => 'Anmeldung {{name}} prüfen', 'en' => 'Check enrolment {{name}}'], 'timeout' => ['days' => 3]],
        ], phase: 'after'));

        $enrolment = $this->enrol(['verantwortlich' => $responsible->id]);

        $task = HumanTask::query()->sole();
        $this->assertSame([HumanTask::TODO, HumanTask::OPEN, 'Anmeldung Anna prüfen', null], [$task->kind, $task->status, $task->displayTitle(), $task->process_instance_id]);
        $this->assertSame([$this->rulesTable()->id, (string) $enrolment->id], [$task->record_table_id, $task->record_key]);
        $this->assertSame('2026-12-15', $task->due_at?->setTimezone((string) config('app.timezone'))->format('Y-m-d'));
        $this->assertSame([$responsible->id], $task->users()->pluck('users.id')->map(static fn (mixed $id): int => (int) $id)->all());
        // Mit Datensatz nennt die Glocke den Titel nicht (Zeilenrechte gelten erst beim Öffnen).
        $bell = $responsible->notifications()->sole();
        $this->assertSame([__('human_tasks.notifications.new'), null], [$bell->data['title'] ?? null, $bell->data['body'] ?? null]);

        $this->actingAs($responsible);
        $this->assertSame([$task->id], app(HumanTasks::class)->visibleOpenIds($responsible));
        app(HumanTasks::class)->complete($task, $responsible, []);
        $this->assertSame([HumanTask::DONE, []], [$task->refresh()->status, $task->result]);
    }

    public function test_prozesse_fortsetzen_reminds_once_when_the_deadline_of_a_task_is_reached(): void
    {
        $responsible = $this->person([DataPermissions::name('anmeldungen', 'view')], 'Kursleitung');
        $this->travelTo(CarbonImmutable::parse('2026-12-12 10:00:00', (string) config('app.timezone')));
        $this->defineRule($this->rule('aufgabe', ['events' => ['created']], [
            ['id' => 'pruefen', 'block' => 'command', 'command' => 'task.create', 'to' => ['user' => 'verantwortlich'],
                'title' => ['de' => 'Anmeldung {{name}} prüfen'], 'timeout' => ['days' => 3]],
        ], phase: 'after'));
        $this->enrol(['verantwortlich' => $responsible->id]);
        $task = HumanTask::query()->sole();
        $resume = app(ProcessResumeTask::class);

        $resume->run([]);
        $this->assertNull($task->refresh()->reminded_at);

        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:05:00', (string) config('app.timezone')));
        $resume->run([]);
        $resume->run([]);

        $this->assertNotNull($task->refresh()->reminded_at);
        $this->assertSame(HumanTask::OPEN, $task->status);
        $titles = $responsible->notifications()->get()->map(static fn ($bell): mixed => $bell->data['title'] ?? null)->sort()->values()->all();
        $this->assertSame([__('human_tasks.notifications.reminder'), __('human_tasks.notifications.new')], $titles);
    }

    public function test_no_task_after_a_rollback_or_in_a_trial(): void
    {
        $document = $this->rule('aufgabe', ['events' => ['created', 'updated']], [
            ['id' => 'pruefen', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Prüfen'],
        ], phase: 'after');
        $definition = $this->defineRule($document);

        try {
            $this->writer()->batch(function (): void {
                $this->enrol(['name' => 'Zoe']);

                throw new RuntimeException('später gescheitert');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, HumanTask::query()->count());

        $anna = $this->enrol();
        $this->assertSame(1, HumanTask::query()->count());

        $lines = app(RuleTrial::class)->run($definition, (array) $definition->currentVersion()?->definition, $this->admin, 'updated', $anna->id, ['bemerkung' => 'x']);
        $this->assertStringContainsString(__('rules.trace.task_created'), implode("\n", array_column($lines, 'text')));
        $this->assertSame(1, HumanTask::query()->count());
    }

    public function test_a_run_creates_tasks_without_waiting(): void
    {
        $definition = $this->define($this->dunning(['steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "status = 'offen' and mahnstufe >= 2"],
            ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                ['id' => 'aufgabe', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Rechnung {{nummer}} anrufen', 'timeout' => 'add_days(param(stichtag), 2)'],
            ]],
        ], 'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'task.create']]]));

        $instance = $this->start($definition);

        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertEqualsCanonicalizing(['Rechnung R-2 anrufen', 'Rechnung R-5 anrufen'], HumanTask::query()->get()->map(static fn (HumanTask $task): string => $task->displayTitle())->all());
        $this->assertSame([(string) $this->invoices['R-2'], '2026-12-08'], [
            HumanTask::query()->where('record_key', (string) $this->invoices['R-2'])->sole()->record_key,
            HumanTask::query()->firstOrFail()->due_at?->setTimezone((string) config('app.timezone'))->format('Y-m-d'),
        ]);
    }

    public function test_a_run_links_the_task_to_the_record_of_a_parameter(): void
    {
        $definition = $this->define($this->dunning([
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => [['id' => 'aufgabe', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Anrufen', 'record' => 'param(rechnung)']],
            'effect' => [['command' => 'task.create']],
        ]));

        $this->start($definition, ['rechnung' => $this->invoices['R-2']]);

        $task = HumanTask::query()->sole();
        $this->assertSame([$this->table()->id, (string) $this->invoices['R-2']], [$task->record_table_id, $task->record_key]);
        $this->assertContains('task_record', ProcessFormat::features($definition->currentVersion()?->document() ?? []));
    }

    public function test_the_validators_refuse_task_create_where_it_does_not_belong(): void
    {
        $appId = (int) $this->rulesTable()->app_id;
        $codes = static fn (array $document, bool $personal = false): array => array_map(
            static fn (array $error): string => $error['path'].' '.$error['code'],
            app(ProcessValidator::class)->validate($document, $appId, $personal)->errors,
        );
        $task = ['id' => 'a', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'X'];

        $this->assertContains('steps[0].block rules.block', $codes($this->rule('x', [], [$task])));
        $this->assertContains('steps[0].timeout processes.wait_for', $codes($this->rule('x', [], [[...$task, 'timeout' => ['years' => 1]]], phase: 'after')));
        $this->assertContains('steps[0].to processes.notify_to', $codes($this->rule('x', [], [[...$task, 'to' => []]], phase: 'after')));
        $this->assertSame([], $codes($this->rule('x', [], [[...$task, 'timeout' => 'add_days(bestaetigt_am, 3)']], [['command' => 'task.create']], phase: 'after')));
        // Regeln kennen keine Parameter und Variablen: dort bleibt die Aufgabe beim Datensatz der Regel (B-298/E1).
        $this->assertContains('steps[0].record processes.unknown_key', $codes($this->rule('x', [], [[...$task, 'record' => 'id']], [['command' => 'task.create']], phase: 'after')));

        // Persönlicher Lauf: nur an die startende Person.
        $run = $this->dunning(['limits' => ['max_records' => 10], 'steps' => [[...$task, 'to' => ['role' => 'Buchhaltung']]]]);
        unset($run['effect']);
        $this->person([], 'Buchhaltung');
        $this->assertContains('steps[0].to processes.personal_task', $codes($run, true));
    }

    public function test_the_summaries_name_the_task(): void
    {
        $this->assertStringContainsString('„Prüfen“', implode(' ', array_column(app(RuleSummary::class)->lines($this->rule('x', ['events' => ['created']], [
            ['id' => 'a', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Prüfen'],
        ], phase: 'after')), 'text')));
        $this->assertStringContainsString('„Prüfen“', implode(' ', array_column(app(ProcessSummary::class)->lines($this->dunning(['steps' => [
            ['id' => 'a', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Prüfen'],
        ]])), 'text')));
        $this->assertStringContainsString(__('processes.summary.task_record', ['record' => '@neu']), implode(' ', array_column(app(ProcessSummary::class)->lines($this->dunning(['steps' => [
            ['id' => 'a', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Prüfen', 'record' => '@neu'],
        ]])), 'text')));
    }

    /** @param  array<string, mixed>  $values */
    private function enrol(array $values = [], ?WriteOptions $options = null): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu', ...$values], $options);
    }
}
