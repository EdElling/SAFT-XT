<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Processes\ProcessStepMessage;
use App\Processes\ProcessValidator;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Block `human` (B-142 P3.3, ARCHITECTURE Nr. 88): Aufgabe anlegen, Wartepunkt, Erledigen mit Ergebnis als Variable,
 * Akteur nach dem Schritt, Frist mit und ohne `on_timeout`, Zuweisung an Rolle oder Person, Abbruch schliesst Aufgaben.
 */
class HumanBlockTest extends ProcessTestCase
{
    /** Rolle „Leitung“ mit Leserecht auf die Rechnungen, anfangs ohne Mitglieder. */
    private Role $leaders;

    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
        $this->leaders = Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $this->leaders->givePermissionTo(self::dataRights('view'));
    }

    public function test_an_approval_waits_for_the_role_and_the_person_who_approves_acts_afterwards(): void
    {
        $definition = $this->process($this->approval());
        $starter = $this->person([$definition->runPermission(), ...self::dataRights('view')], 'Sekretariat');
        $approver = $this->leader();
        $other = $this->person(self::dataRights('view'), 'Buchhaltung');

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']], $starter);

        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::WAITING_TASK], [$instance->status, $instance->displayStatus()]);
        $task = $instance->waitingTask();
        $this->assertNotNull($task);
        $this->assertSame([HumanTask::APPROVE, HumanTask::OPEN, 'Rechnung R-1 freigeben'], [$task->kind, $task->status, $task->displayTitle()]);
        // Ohne `record` hängt ein Datensatz als Parameter nicht an der Aufgabe (B-298/E1: mit `record` schon).
        $this->assertSame([null, null], [$task->record_table_id, $task->record_key]);
        $this->assertContains(__('human_tasks.notifications.new'), $this->titles($approver));
        $this->assertSame('Rechnung R-1 freigeben', $approver->notifications()->sole()->data['body'] ?? null);
        $this->assertSame([], $this->titles($other));

        $tasks = app(HumanTasks::class);
        $this->assertTrue($tasks->canSee($approver, $task));
        $this->assertFalse($tasks->canSee($other, $task));
        $this->assertFalse($tasks->canSee($starter, $task));

        try {
            $tasks->complete($task, $other, ['approved' => true]);
            $this->fail('Wer nicht zugewiesen ist, erledigt die Aufgabe nicht.');
        } catch (AuthorizationException) {
            $this->assertTrue($task->refresh()->isOpen());
        }

        // Kein „Jetzt fortsetzen“ an einer Aufgabe, auch nicht für die Verwaltung.
        try {
            app(ProcessService::class)->wake($instance, $this->admin);
            $this->fail('An einer Aufgabe gibt es kein „Jetzt fortsetzen“.');
        } catch (BusinessRuleException) {
            $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);
        }

        $this->actingAs($approver);
        $tasks->complete($task, $approver, ['approved' => true, 'comment' => 'passt']);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame([HumanTask::DONE, $approver->id], [$task->refresh()->status, $task->completed_by]);
        // MySQL ordnet die Schlüssel in JSON-Spalten um, darum Schlüssel für Schlüssel.
        $this->assertSame(['approved' => true, 'comment' => 'passt'], [
            'approved' => $task->result['approved'] ?? null,
            'comment' => $task->result['comment'] ?? null,
        ]);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        // Nach dem Schritt handelt die Person, die erledigt hat, mit der deklarierten Wirkung.
        $this->assertSame($approver->id, $this->lastActivity('R-1')?->causer_id);
        $step = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'freigabe')->sole();
        $this->assertSame(['task', $approver->id, 'approved'], [$step->output['woken'] ?? null, $step->output['by'] ?? null, $step->output['outcome'] ?? null]);
        $this->assertSame(__('processes.ui.steps.task_outcome.approved', ['user' => $approver->name]), ProcessStepMessage::taskOutcome((array) $step->output));
    }

    public function test_a_rejection_takes_the_else_branch_with_the_comment(): void
    {
        $definition = $this->process($this->approval());
        $approver = $this->leader();
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);

        $this->actingAs($approver);
        app(HumanTasks::class)->complete($instance->waitingTask(), $approver, ['approved' => false, 'comment' => 'zu früh']);

        $this->assertSame([ProcessInstance::FAILED, 'Abgelehnt: zu früh'], [$instance->refresh()->status, $instance->message]);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
    }

    public function test_an_input_checks_its_fields_and_offers_them_as_variables(): void
    {
        $definition = $this->process($this->approval(['steps' => [
            ['id' => 'eingabe', 'block' => 'human', 'kind' => 'input', 'to' => ['starter' => true], 'as' => 'antrag',
                'title' => 'Stufe für {{param(rechnung).nummer}}',
                'fields' => [['name' => 'stufe', 'type' => 'number', 'required' => true], ['name' => 'grund', 'type' => 'text']]],
            ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)',
                'values' => ['mahnstufe' => '@antrag.stufe']],
        ]]));
        $starter = $this->person([$definition->runPermission(), ...self::dataRights('view')], 'Sekretariat');
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-2']], $starter);
        $task = $instance->waitingTask();

        $this->assertSame([HumanTask::INPUT, [$starter->id]], [$task?->kind, $task?->users()->pluck('users.id')->all()]);
        $this->assertTrue(app(HumanTasks::class)->canSee($starter, $task));

        try {
            app(HumanTasks::class)->complete($task, $starter, ['grund' => 'nur Text']);
            $this->fail('Ein Pflichtfeld fehlt.');
        } catch (FieldRuleException) {
            $this->assertTrue($task->refresh()->isOpen());
        }

        app(HumanTasks::class)->complete($task, $starter, ['stufe' => '3', 'grund' => 'lange offen']);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(3, $this->value('R-2', 'mahnstufe'));
        $this->assertSame($starter->id, $this->lastActivity('R-2')?->causer_id);
    }

    public function test_without_on_timeout_the_deadline_reminds_once_and_the_task_stays_open(): void
    {
        $definition = $this->process($this->approval());
        $approver = $this->leader();
        $manager = $this->person([self::manage()], 'Verwaltung');
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00:00', (string) config('app.timezone')));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $task = $instance->waitingTask();

        $this->assertSame('2026-12-08', $task?->due_at?->setTimezone((string) config('app.timezone'))->format('Y-m-d'));
        $this->assertNotNull($instance->wake_at);

        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:00:00', (string) config('app.timezone')));
        $this->assertCount(1, app(ProcessService::class)->wakeDue());

        $reminder = __('human_tasks.notifications.reminder');
        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::WAITING_TASK], [$instance->refresh()->status, $instance->displayStatus()]);
        $this->assertNull($instance->wake_at);
        $this->assertTrue($task->refresh()->isOpen());
        $this->assertTrue($task->overdue());
        $this->assertContains($reminder, $this->titles($approver));
        $this->assertContains($reminder, $this->titles($manager));

        // Danach weckt nichts mehr, und die Aufgabe lässt sich weiter erledigen.
        $this->assertSame([], app(ProcessService::class)->wakeDue());
        $this->actingAs($approver);
        app(HumanTasks::class)->complete($task, $approver, ['approved' => true]);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertCount(1, array_filter($this->titles($approver), static fn (string $title): bool => $title === $reminder));
    }

    public function test_with_on_timeout_the_task_expires_and_the_branch_runs_without_a_person(): void
    {
        $definition = $this->process($this->approval(['steps' => [
            ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'title' => 'Freigeben',
                'timeout' => ['days' => 2], 'on_timeout' => [
                    ['id' => 'trotzdem', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '7']],
                    ['id' => 'ende', 'block' => 'end'],
                ]],
            ['id' => 'nie', 'block' => 'fail', 'message' => 'nicht erreicht'],
        ]]));
        $this->leader();
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $task = $instance->waitingTask();

        $this->travel(3)->days();
        auth()->logout();
        $this->assertCount(1, app(ProcessService::class)->wakeDue());

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(HumanTask::EXPIRED, $task?->refresh()->status);
        $this->assertSame(7, $this->value('R-1', 'mahnstufe'));
        $this->assertNull($this->lastActivity('R-1')?->causer_id);
    }

    public function test_cancelling_the_instance_cancels_its_open_task(): void
    {
        $definition = $this->process($this->approval());
        $approver = $this->leader();
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $task = $instance->waitingTask();

        app(ProcessService::class)->cancel($instance, $this->admin);

        $this->assertSame(HumanTask::CANCELLED, $task?->refresh()->status);
        $this->assertSame([], app(HumanTasks::class)->visibleOpenIds($approver));

        try {
            app(HumanTasks::class)->complete($task, $this->admin, ['approved' => true]);
            $this->fail('Eine abgebrochene Aufgabe lässt sich nicht erledigen.');
        } catch (BusinessRuleException $exception) {
            $this->assertSame('tasks.not_open', $exception->errorCode);
        }
    }

    public function test_the_management_completes_any_task_and_a_task_without_anyone_waits_for_them(): void
    {
        $definition = $this->process($this->approval());
        $manager = $this->person([self::manage(), ...self::dataRights('view')], 'Verwaltung');

        // Niemand hat die Rolle „Leitung“ (B-307): Die Aufgabe entsteht, die Verwaltung erfährt es; wer die Rolle später
        // bekommt, sieht sie auch.
        $orphan = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $this->assertSame(ProcessInstance::WAITING, $orphan->status);
        $this->assertContains(__('human_tasks.notifications.unassigned'), $this->titles($manager));

        $leader = $this->leader();
        $this->assertTrue(app(HumanTasks::class)->canComplete($leader, $orphan->waitingTask()));
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $task = $instance->waitingTask();

        $this->assertTrue(app(HumanTasks::class)->canComplete($manager, $task));
        $this->actingAs($manager);
        app(HumanTasks::class)->complete($task, $manager, ['approved' => true]);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
    }

    public function test_a_role_stays_dynamic_and_a_person_without_read_right_on_the_record_does_not_see_it(): void
    {
        $definition = $this->process($this->approval());
        $first = $this->leader();
        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $task = $instance->waitingTask();

        // Wer die Rolle später bekommt, sieht die Aufgabe auch.
        $later = $this->leader();
        $this->assertSame([$task?->id], app(HumanTasks::class)->visibleOpenIds($later));

        // Ohne Leserecht auf die Tabelle des Datensatzes nicht.
        $blind = User::factory()->create();
        $blind->assignRole(Role::query()->create(['name' => 'Leitung ohne Daten', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]));
        $this->assertTrue(app(HumanTasks::class)->canSee($first, $task));
        $this->assertSame([], app(HumanTasks::class)->visibleOpenIds($blind));
    }

    public function test_in_a_process_for_a_record_the_task_names_the_record_and_its_fields_are_written_back(): void
    {
        $leader = $this->leader();
        $this->process([
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'gebuehr',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['mahnstufe'], 'when' => 'mahnstufe >= 1'],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'betrag', 'block' => 'human', 'kind' => 'input', 'to' => ['role' => 'Leitung'], 'as' => 'b', 'title' => 'Gebühr für {{nummer}}',
                    'fields' => [['name' => 'gebuehr', 'type' => 'number', 'required' => true]]],
                ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => '@b.gebuehr']],
            ],
        ]);

        $writer = app(RecordWriter::class);
        $writer->update(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']), ['mahnstufe' => 1]);

        $task = HumanTask::query()->sole();
        $this->assertSame(['Gebühr für R-1', $this->table()->id, (string) $this->invoices['R-1']], [$task->displayTitle(), $task->record_table_id, $task->record_key]);
        $this->actingAs($leader);
        $this->assertSame('Rechnungen: R-1', app(HumanTasks::class)->recordLabel($task));

        app(HumanTasks::class)->complete($task, $leader, ['gebuehr' => '12.5']);

        $this->assertSame(ProcessInstance::DONE, ProcessInstance::query()->sole()->status);
        $this->assertSame('12.50', (string) $this->value('R-1', 'gebuehr'));
    }

    public function test_a_task_with_record_links_the_record_of_a_parameter_and_stays_without_one_when_it_is_empty(): void
    {
        $leader = $this->leader();
        $document = $this->approval();
        $document['params'][0]['required'] = false;
        $document['steps'][0]['record'] = 'param(rechnung)';
        $definition = $this->process($document);

        $task = $this->start($definition, ['rechnung' => $this->invoices['R-1']])->waitingTask();
        $this->assertSame([$this->table()->id, (string) $this->invoices['R-1']], [$task?->record_table_id, $task?->record_key]);
        $this->actingAs($leader);
        $this->assertSame('Rechnungen: R-1', app(HumanTasks::class)->recordLabel($task));

        // Ohne Datensatz im Parameter entsteht die Aufgabe ohne Link; der Prozess scheitert nicht.
        $empty = $this->start($definition, [])->waitingTask();
        $this->assertNotNull($empty);
        $this->assertSame([null, null], [$empty->record_table_id, $empty->record_key]);
    }

    public function test_fixed_people_must_read_the_table_of_the_record_of_the_task(): void
    {
        $reader = $this->person(self::dataRights('view'), 'Buchhaltung');
        $blind = $this->person([], 'Empfang');
        $document = $this->approval();
        $document['steps'][0]['to'] = ['users' => [$reader->id, $blind->id]];
        $definition = $this->process($document);
        $users = static fn (?HumanTask $task): array => $task?->users()->pluck('users.id')->map(static fn (mixed $id): int => (int) $id)->sort()->values()->all() ?? [];

        // Ohne Datensatz an der Aufgabe genügt die Mitgliedschaft in der App.
        $this->assertSame(collect([$reader->id, $blind->id])->sort()->values()->all(), $users($this->start($definition, ['rechnung' => $this->invoices['R-1']])->waitingTask()));

        $document['key'] = 'freigabe_mit_datensatz';
        $document['steps'][0]['record'] = 'param(rechnung)';
        $linked = $this->process($document);
        $this->assertSame([$reader->id], $users($this->start($linked, ['rechnung' => $this->invoices['R-1']])->waitingTask()));
    }

    public function test_record_wins_over_the_record_of_the_process(): void
    {
        $this->leader();
        $this->process([
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'kopie',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['mahnstufe'], 'when' => 'mahnstufe >= 1'],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.create', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'neu', 'block' => 'command', 'command' => 'record.create', 'table' => 'rechnungen', 'values' => ['nummer' => "'R-9'"], 'as' => 'neu'],
                ['id' => 'pruefen', 'block' => 'human', 'kind' => 'confirm', 'to' => ['role' => 'Leitung'], 'title' => 'Kopie prüfen', 'record' => '@neu'],
            ],
        ]);

        app(RecordWriter::class)->update(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']), ['mahnstufe' => 1]);

        $copy = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->where('nummer', 'R-9')->sole();
        $this->assertSame((string) $copy->getKey(), HumanTask::query()->sole()->record_key);
    }

    /** @param  array<string, mixed>  $step */
    #[DataProvider('invalidSteps')]
    public function test_the_validator_refuses(array $step, string $code, string $path): void
    {
        $errors = app(ProcessValidator::class)->validate($this->approval(['steps' => [$step, ...array_slice($this->approval()['steps'], 1)]]), (int) $this->table()->app_id)->errors;

        $this->assertContains([$path, 'processes.'.$code], array_map(static fn (array $error): array => [$error['path'], $error['code']], $errors));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2: string}> */
    public static function invalidSteps(): array
    {
        $human = ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'title' => 'X', 'as' => 'ok'];

        return [
            'Art fehlt' => [[...$human, 'kind' => 'frage'], 'human_kind', 'steps[0].kind'],
            'Empfänger fehlt' => [array_diff_key($human, ['to' => true]), 'human_to', 'steps[0].to'],
            'Eingabe ohne Felder' => [[...$human, 'kind' => 'input'], 'human_fields', 'steps[0].fields'],
            'Felder bei Freigabe' => [[...$human, 'fields' => [['name' => 'a', 'type' => 'text']]], 'human_fields_input', 'steps[0].fields'],
            'on_timeout ohne Frist' => [[...$human, 'on_timeout' => [['id' => 'e', 'block' => 'end']]], 'wait_on_timeout', 'steps[0].on_timeout'],
            'Ergebnis heisst record' => [[...$human, 'as' => 'record'], 'name', 'steps[0].as'],
            'Datensatz ist ein Feld' => [[...$human, 'record' => 'nummer'], 'invalid_value', 'steps[0].record'],
            'Datensatz unbekannt' => [[...$human, 'record' => 'param(fehlt)'], 'invalid_value', 'steps[0].record'],
        ];
    }

    public function test_the_validator_knows_the_fields_of_the_result(): void
    {
        $errors = app(ProcessValidator::class)->validate($this->approval(['steps' => [
            ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'title' => 'X', 'as' => 'ok'],
            ['id' => 'pruefen', 'block' => 'if', 'condition' => '@ok.betrag > 0', 'then' => [['id' => 'e', 'block' => 'end']]],
        ]]), (int) $this->table()->app_id)->errors;

        $this->assertContains('steps[1].condition', array_column($errors, 'path'));
        $this->assertStringContainsString('approved, comment', implode(' ', array_column($errors, 'message')));
    }

    /**
     * Freigabe durch die Rolle „Leitung“ mit Frist drei Tage, danach Mahnstufe + 1 oder Abbruch mit dem Kommentar.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function approval(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'freigabe',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Leitung'], 'as' => 'ok',
                    'title' => ['de' => 'Rechnung {{param(rechnung).nummer}} freigeben'], 'timeout' => 'add_days(today(), 3)'],
                ['id' => 'pruefen', 'block' => 'if', 'condition' => '@ok.approved',
                    'then' => [['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']]],
                    'else' => [['id' => 'nein', 'block' => 'fail', 'message' => 'Abgelehnt: {{@ok.comment}}']]],
            ],
            ...$overrides,
        ];
    }

    /** @param  array<string, mixed>  $document */
    private function process(array $document): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'process',
            'name' => ['de' => 'Freigabe', 'en' => 'Approval'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    private function leader(): User
    {
        return User::factory()->create()->assignRole($this->leaders);
    }

    private function lastActivity(string $nummer): ?Activity
    {
        return Activity::query()->where('subject_id', $this->invoices[$nummer])->where('event', 'updated')->latest('id')->first();
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }
}
