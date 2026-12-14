<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Exceptions\BusinessRuleException;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\ProcessWait;
use App\Models\ScheduledTask;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFlow;
use App\Processes\ProcessNotices;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\ProcessTriggers;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleChain;
use App\Processes\Rules\RuleSummary;
use App\Processes\Rules\RuleTrial;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Prozesse für einen Datensatz (B-142 P3.2, ARCHITECTURE Nr. 87): Start beim Speichern und aus einer Regel nach dem
 * Commit, Wartepunkt auf einen Datensatz mit Frist und `on_timeout`, Wecken aus dem Schreibweg (auch über berechnete
 * Felder), höchstens eine Instanz je Datensatz, Datensatz weg, Tiefe, Prüfer, Kosten ohne Abonnement.
 */
class ProcessRecordFlowTest extends RuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_saving_starts_the_process_once_per_record_and_a_change_of_the_record_wakes_it(): void
    {
        $definition = $this->process($this->payment());
        $clerk = $this->person(self::dataRights('view', 'update'), 'Sekretariat');
        $this->actingAs($clerk);

        // Nur die genannten Felder und die Bedingung lösen aus.
        $this->change('R-1', ['gebuehr' => '3']);
        $this->assertSame(0, $definition->instances()->count());

        $this->change('R-1', ['mahnstufe' => 1]);
        $instance = $definition->instances()->sole();

        $this->assertSame([ProcessInstance::RECORD, $clerk->id, (string) $this->invoices['R-1'], 0], [$instance->origin, $instance->user_id, $instance->record_key, $instance->depth]);
        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::WAITING_RECORD], [$instance->status, $instance->displayStatus()]);
        $this->assertTrue($instance->triggered());
        $this->assertEqualsWithDelta(now()->addDays(10)->getTimestamp(), $instance->wake_at?->getTimestamp(), 5);
        $this->assertSame((string) $this->invoices['R-1'], ProcessWait::query()->where('process_instance_id', $instance->id)->sole()->record_key);

        // Höchstens eine offene Instanz je Prozess und Datensatz; ein anderer Datensatz bekommt seine eigene.
        $this->change('R-1', ['mahnstufe' => 2]);
        $this->change('R-4', ['mahnstufe' => 1]);
        $this->assertSame(2, $definition->instances()->count());

        // Eine Änderung, die die Bedingung nicht erfüllt, lässt die Instanz warten und löscht die Markierung.
        $this->change('R-1', ['gebuehr' => '4']);
        $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);
        $this->assertNull(ProcessWait::query()->where('process_instance_id', $instance->id)->sole()->touched_at);

        $this->change('R-1', ['status' => 'bezahlt']);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertNull($instance->wake_at);
        $this->assertSame(0, ProcessWait::query()->where('process_instance_id', $instance->id)->count());
        $this->assertNotNull($this->value('R-1', 'gemahnt_am'));
        $this->assertSame(1, ProcessWait::query()->count());
        // Der Start von Hand ist für einen Prozess mit Datensatz gesperrt.
        $this->assertSame('processes.record_trigger', $this->failure(fn () => app(ProcessService::class)->start($definition, [], $this->admin))->errorCode);
    }

    public function test_the_deadline_runs_on_timeout_and_without_it_the_instance_fails_and_only_managers_are_told(): void
    {
        $definition = $this->process($this->payment());
        $clerk = $this->person(self::dataRights('view', 'update'), 'Sekretariat');
        $manager = $this->person([self::manage()], 'Verwaltung');
        $this->actingAs($clerk);
        $this->change('R-1', ['mahnstufe' => 1]);
        $instance = $definition->instances()->sole();

        $this->travel(9)->days();
        $this->assertSame([], app(ProcessService::class)->wakeDue());
        $this->travel(2)->days();
        auth()->logout();
        $this->assertCount(1, app(ProcessService::class)->wakeDue());

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame('5.00', (string) $this->value('R-1', 'gebuehr'));
        $this->assertNull($this->value('R-1', 'gemahnt_am'));
        $wait = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'zahlung')->latest('id')->first();
        $this->assertSame([ProcessStep::SKIPPED, ProcessFlow::WAIT_TIMEOUT], [$wait?->status, $wait?->error_code]);

        // Ohne on_timeout schlägt die Instanz fehl; die Person, die nur gespeichert hat, erfährt nichts.
        $steps = $this->payment()['steps'];
        unset($steps[0]['on_timeout']);
        $failing = $this->process($this->payment(['key' => 'zahlung_streng', 'steps' => $steps]));
        $this->actingAs($clerk);
        $this->change('R-2', ['mahnstufe' => 3]);
        $instance = $failing->instances()->sole();
        $this->travel(11)->days();
        auth()->logout();
        app(ProcessService::class)->wakeDue();

        $this->assertSame(ProcessInstance::FAILED, $instance->refresh()->status);
        $this->assertSame(0, ProcessWait::query()->where('process_instance_id', $instance->id)->count());
        $this->assertSame(1, $manager->notifications()->count());
        $this->assertSame(0, $clerk->notifications()->count());
    }

    public function test_a_condition_already_met_does_not_stop_and_a_deleted_record_cancels_the_instance(): void
    {
        $definition = $this->process($this->payment());

        // R-3 ist schon bezahlt: kein Halt.
        $this->change('R-3', ['mahnstufe' => 1]);
        $done = $definition->instances()->sole();
        $this->assertSame(ProcessInstance::DONE, $done->status);
        $wait = ProcessStep::query()->where('process_instance_id', $done->id)->where('block', 'zahlung')->sole();
        $this->assertSame([ProcessStep::SKIPPED, ProcessFlow::WAIT_MET], [$wait->status, $wait->error_code]);

        $this->change('R-1', ['mahnstufe' => 1]);
        $instance = $definition->instances()->where('record_key', (string) $this->invoices['R-1'])->sole();
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        $this->writer()->delete(DynamicRecord::forTable($this->table())->newQuery()->findOrFail($this->invoices['R-1']));

        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $this->assertSame(__('processes.messages.record_gone'), $instance->message);
        $this->assertSame(0, ProcessWait::query()->count());
    }

    public function test_a_rule_starts_the_process_after_the_commit_with_parameters_and_the_record(): void
    {
        $process = $this->process([
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'begruessen',
            'trigger' => ['on' => 'record', 'table' => 'anmeldungen'],
            'params' => [['name' => 'hinweis', 'type' => 'text', 'required' => true]],
            'effect' => [['command' => 'record.search', 'table' => 'anmeldungen'], ['command' => 'record.update', 'table' => 'anmeldungen']],
            'steps' => [
                ['id' => 'merken', 'block' => 'command', 'command' => 'record.update', 'values' => ['bemerkung' => 'param(hinweis)']],
                ['id' => 'anna', 'block' => 'if', 'condition' => "@record.name = 'Anna' and @record.bemerkung = 'Willkommen'", 'then' => [
                    ['id' => 'betrag', 'block' => 'command', 'command' => 'record.update', 'values' => ['betrag' => '7']],
                ]],
                ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 1]],
            ],
        ]);
        $document = $this->rule('starten', ['events' => ['updated'], 'when' => "changed(status) and status = 'bestaetigt'"], [
            ['id' => 'start', 'block' => 'command', 'command' => 'process.start', 'process' => 'begruessen', 'params' => ['hinweis' => "'Willkommen'"]],
        ], null, 'after');
        $validation = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id);
        $this->assertSame(['processes.effect_missing'], array_column($validation->errors, 'code'));
        $this->assertContains(['command' => 'process.start', 'process' => 'begruessen'], $validation->derivedEffect()->toDocument());
        $rule = $this->defineRule($document);
        $record = $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu']);

        // Rollt der Schreibvorgang zurück, startet nichts.
        try {
            $this->writer()->batch(function () use ($record): void {
                $this->writer()->update($record, ['status' => 'bestaetigt']);

                throw new BusinessRuleException('Abbruch', 'test.abort');
            });
        } catch (BusinessRuleException) {
        }

        $this->assertSame(0, $process->instances()->count());

        $this->writer()->update($record->refresh(), ['status' => 'bestaetigt']);
        $instance = $process->instances()->sole();

        $this->assertSame([ProcessInstance::RULE, ProcessInstance::WAITING, (string) $record->getKey()], [$instance->origin, $instance->status, $instance->record_key]);
        $this->assertSame('Willkommen', $instance->params['hinweis'] ?? null);
        $this->assertSame(['Willkommen', '7.00'], [$record->refresh()->getAttribute('bemerkung'), (string) $record->getAttribute('betrag')]);

        // Zusammenfassungen und Probelauf nennen den Prozess; der Probelauf startet nichts.
        $this->assertStringContainsString('Rechnung nachfassen', implode(' ', array_column(app(RuleSummary::class)->lines($document), 'text')));
        $other = $this->writer()->create($this->rulesTable(), ['name' => 'Ben', 'kurs' => $this->course, 'status' => 'neu']);
        $trial = app(RuleTrial::class)->run($rule, $rule->currentVersion()->document(), $this->admin, 'updated', $other->getKey(), ['status' => 'bestaetigt']);
        $this->assertStringContainsString('Rechnung nachfassen', implode(' ', array_column($trial, 'text')));
        $this->assertSame(1, $process->instances()->count());

        // Ein abgeschalteter Prozess wird übersprungen, das Speichern gelingt.
        $process->update(['is_active' => false]);
        $this->writer()->update($other->refresh(), ['status' => 'bestaetigt']);
        $this->assertSame(1, $process->instances()->count());
    }

    public function test_a_calculated_field_of_another_record_wakes_the_instance(): void
    {
        $definition = $this->process([
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'kurs_voll', 'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'kurs', 'type' => 'record', 'table' => 'kurse', 'required' => true]],
            'effect' => [['command' => 'record.search', 'table' => 'kurse'], ['command' => 'record.update', 'table' => 'kurse']],
            'steps' => [
                ['id' => 'voll', 'block' => 'wait', 'when' => 'belegt >= plaetze', 'record' => 'param(kurs)'],
                ['id' => 'schliessen', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'param(kurs)', 'values' => ['titel' => "'Gitarre (voll)'"]],
            ],
        ]);
        $instance = $this->start($definition, ['kurs' => $this->course]);

        $this->assertSame([ProcessInstance::WAITING_RECORD, null], [$instance->displayStatus(), $instance->wake_at]);

        $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu']);
        $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);
        $this->writer()->create($this->rulesTable(), ['name' => 'Ben', 'kurs' => $this->course, 'status' => 'neu']);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame('Gitarre (voll)', DynamicRecord::forTable($this->rulesTable('kurse'))->newQuery()->find($this->course)?->getAttribute('titel'));
    }

    public function test_continue_now_skips_the_wait_and_a_marked_subscription_is_caught_up_by_the_task(): void
    {
        $definition = $this->process($this->payment());
        $this->change('R-1', ['mahnstufe' => 1]);
        $this->change('R-4', ['mahnstufe' => 1]);
        [$first, $second] = $definition->instances()->orderBy('id')->get()->all();

        app(ProcessService::class)->wake($first, $this->admin);
        $this->assertSame(ProcessInstance::DONE, $first->refresh()->status);
        $this->assertNotNull($this->value('R-1', 'gemahnt_am'));

        // Am Writer vorbei geändert (wie beim Wiederherstellen): markieren, die Aufgabe holt es nach.
        DB::connection(DynamicRecord::forTable($this->table())->getConnectionName())->table(DynamicRecord::forTable($this->table())->getTable())
            ->where('id', $this->invoices['R-4'])->update(['status' => 'bezahlt']);
        $manager = $this->person([self::manage()], 'Verwaltung');
        ProcessNotices::restored((int) $this->table()->app_id);

        $this->assertSame(1, $manager->notifications()->count());
        $this->assertNotNull(ProcessWait::query()->where('process_instance_id', $second->id)->sole()->touched_at);
        $this->assertCount(1, app(ProcessService::class)->wakeDue());
        $this->assertSame(ProcessInstance::DONE, $second->refresh()->status);
    }

    public function test_starts_nested_deeper_than_the_maximum_fail_the_write(): void
    {
        $definition = $this->process($this->payment());

        $error = $this->failure(fn () => app(ProcessTriggers::class)->within(RuleChain::maxDepth(), fn () => $this->change('R-1', ['mahnstufe' => 1])));

        $this->assertSame('processes.start_depth', $error->errorCode);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
        $this->assertSame(0, $definition->instances()->count());

        app(ProcessTriggers::class)->within(RuleChain::maxDepth() - 1, fn () => $this->change('R-1', ['mahnstufe' => 1]));
        $this->assertSame(RuleChain::maxDepth(), $definition->instances()->sole()->depth);
    }

    public function test_writing_costs_no_query_without_a_subscription_on_the_table(): void
    {
        $definition = $this->process($this->payment());
        $this->change('R-1', ['mahnstufe' => 1]);
        $this->assertSame(1, ProcessWait::query()->count());
        app()->forgetScopedInstances();

        // Abonnement auf „rechnungen“: Schreiben in „anmeldungen“ fragt nicht nach.
        $count = $this->waitQueries(fn () => $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu']));
        $this->assertSame(0, $count);

        // Auf der Tabelle selbst ein UPDATE je geschriebenem Datensatz; ohne Treffer keine Prüfung.
        $this->assertSame(1, $this->waitQueries(fn () => $this->change('R-5', ['gebuehr' => '1'])));

        app(ProcessService::class)->cancel($definition->instances()->sole(), $this->admin);
        app()->forgetScopedInstances();
        $this->assertSame(4, $this->waitQueries(fn () => app(ProcessService::class)->wakeDue()), 'Die Aufgabe räumt auf, gleicht die Liste ab, sucht Markierte und beendete Arbeiten (B-142 P4.3).');
        $this->assertSame(0, $this->waitQueries(fn () => $this->change('R-5', ['gebuehr' => '2'])));
    }

    public function test_the_summary_names_trigger_wait_and_deadline(): void
    {
        $text = implode("\n", array_column(app(ProcessSummary::class)->lines($this->payment()), 'text'));

        $this->assertStringContainsString('Startet für einen Datensatz in „Rechnungen“, wenn er geändert wird (nur bei Änderung von „Mahnstufe“) und die Bedingung zutrifft.', $text);
        $this->assertStringContainsString('Wartet, bis der Datensatz in „Rechnungen“ die Bedingung erfüllt. Längstens 10 Tage.', $text);
        $this->assertStringContainsString('Ist die Frist erreicht:', $text);
    }

    /** @param  array<string, mixed>  $change */
    #[DataProvider('invalidProcesses')]
    public function test_the_validator_refuses(array $change, string $code, string $path): void
    {
        $errors = app(ProcessValidator::class)->validate($this->payment($change), (int) $this->table()->app_id)->errors;

        $this->assertContains([$path, 'processes.'.$code], array_map(static fn (array $error): array => [$error['path'], $error['code']], $errors));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2: string}> */
    public static function invalidProcesses(): array
    {
        $wait = static fn (array $block): array => ['steps' => [['id' => 'w', 'block' => 'wait', ...$block]]];

        return [
            'Bedingung liest einen verknüpften Datensatz' => [['trigger' => ['on' => 'record', 'table' => 'anmeldungen'], 'effect' => [['command' => 'record.search', 'table' => 'anmeldungen'], ['command' => 'record.search', 'table' => 'kurse']], ...$wait(['when' => "kurs.titel = 'x'"])], 'wait_when_fields', 'steps[0].when'],
            'Bedingung zählt Kind-Datensätze' => [['trigger' => ['on' => 'record', 'table' => 'kurse'], 'effect' => [['command' => 'record.search', 'table' => 'kurse'], ['command' => 'record.search', 'table' => 'anmeldungen']], ...$wait(['when' => 'count(anmeldungen) > 1'])], 'wait_when_fields', 'steps[0].when'],
            'on_timeout ohne Frist' => [$wait(['when' => "status = 'bezahlt'", 'on_timeout' => [['id' => 'e', 'block' => 'end']]]), 'wait_on_timeout', 'steps[0].on_timeout'],
            'Frist ohne when' => [$wait(['for' => ['days' => 1], 'timeout' => ['days' => 2]]), 'wait_when_only', 'steps[0].timeout'],
            'when und until' => [$wait(['when' => "status = 'bezahlt'", 'until' => 'today()']), 'wait_one', 'steps[0]'],
            'Ohne Datensatz' => [['trigger' => ['on' => 'manual'], ...$wait(['when' => "status = 'bezahlt'"])], 'wait_record_required', 'steps[0].record'],
            'Ereignis gelöscht' => [['trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['deleted']]], 'trigger_events', 'trigger.events'],
            'Felder ohne Ereignis' => [['trigger' => ['on' => 'record', 'table' => 'rechnungen', 'fields' => ['status']]], 'trigger_events_required', 'trigger.events'],
            'Pflichtparameter ohne Vorgabe' => [['params' => [['name' => 'x', 'type' => 'text', 'required' => true]]], 'trigger_param_default', 'params[0]'],
            'Variable record' => [['effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen'], ['command' => 'record.create', 'table' => 'rechnungen']],
                'steps' => [['id' => 'n', 'block' => 'command', 'command' => 'record.create', 'table' => 'rechnungen', 'as' => 'record', 'values' => ['nummer' => "'x'"]]]], 'variable_duplicate', 'steps[0].as'],
        ];
    }

    public function test_the_validator_warns_and_checks_process_start_in_rules(): void
    {
        $result = app(ProcessValidator::class)->validate($this->payment(['steps' => [
            ['id' => 'zahlung', 'block' => 'wait', 'when' => "status = 'bezahlt'"],
            ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '0']],
        ]]), (int) $this->table()->app_id);

        $this->assertSame([], $result->errors);
        $this->assertEqualsCanonicalizing(['processes.wait_no_timeout', 'processes.trigger_self'], array_column($result->warnings, 'code'));

        $this->process($this->payment());
        $codes = fn (array $trigger, array $step): array => array_column(app(ProcessValidator::class)->validate(
            $this->rule('r', $trigger, [['id' => 's', 'block' => 'command', 'command' => 'process.start', ...$step]], null, 'after'), (int) $this->table()->app_id,
        )->errors, 'code');
        $missing = ['processes.effect_missing'];

        $this->assertContains('rules.start_process', $codes([], ['process' => 'gibt_es_nicht']));
        $this->assertContains('rules.start_table', $codes([], ['process' => 'zahlung']));
        $this->assertContains('rules.start_deleted', $codes(['table' => 'rechnungen', 'events' => ['deleted']], ['process' => 'zahlung']));
        $this->assertContains('rules.start_param_unknown', $codes(['table' => 'rechnungen'], ['process' => 'zahlung', 'params' => ['x' => '1']]));
        // Übrig bleibt nur die Wirkung, die der Entwurf noch nicht deklariert.
        $this->assertSame($missing, $codes(['table' => 'rechnungen'], ['process' => 'zahlung']));
    }

    /**
     * Zahlung überwachen: startet, wenn die Mahnstufe auf mindestens 1 geändert wird; wartet auf „bezahlt“, längstens
     * 10 Tage, sonst Gebühr.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payment(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'zahlung',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['mahnstufe'], 'when' => 'mahnstufe >= 1'],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'zahlung', 'block' => 'wait', 'when' => "status = 'bezahlt'", 'timeout' => ['days' => 10], 'on_timeout' => [
                    ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => '5']],
                    ['id' => 'ende', 'block' => 'end'],
                ]],
                ['id' => 'danke', 'block' => 'command', 'command' => 'record.update', 'values' => ['gemahnt_am' => 'today()']],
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
            'name' => ['de' => 'Rechnung nachfassen', 'en' => 'Follow up invoice'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /** @param  array<string, mixed>  $values */
    private function change(string $nummer, array $values): void
    {
        $this->writer()->update(DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]), $values);
    }

    private function failure(callable $run): BusinessRuleException
    {
        try {
            $run();
        } catch (BusinessRuleException $e) {
            return $e;
        }

        $this->fail('Erwartet: BusinessRuleException.');
    }

    /** Abfragen auf process_waits während $run. */
    private function waitQueries(callable $run): int
    {
        $count = 0;
        $listening = true;
        DB::listen(function (QueryExecuted $query) use (&$count, &$listening): void {
            if ($listening && str_contains($query->sql, 'process_waits')) {
                $count++;
            }
        });
        $run();
        $listening = false;

        return $count;
    }
}
