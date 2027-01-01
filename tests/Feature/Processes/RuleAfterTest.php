<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Mail\ProcessMail;
use App\Models\DynamicRecord;
use App\Models\ProcessVersion;
use App\Models\RowRestriction;
use App\Models\RuleRun;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

/** Regeln nach dem Speichern (B-142 P2.2, RULES.md §6, §7, ARCHITECTURE Nr. 79): Befehle, Ketten, Kreise, Protokoll. */
final class RuleAfterTest extends RuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'bestaetigungen', 'label' => 'Bestätigungen'], [
            ['name' => 'anmeldung', 'label' => 'Anmeldung', 'type' => 'relation', 'options' => ['table' => 'anmeldungen', 'display_field' => 'name']],
            ['name' => 'text', 'label' => 'Text', 'type' => 'string'],
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_unique' => true],
        ]);
    }

    /** @param  array<string, mixed>  $values */
    private function enrol(array $values = [], ?WriteOptions $options = null): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => 'Anna', 'kurs' => $this->course, 'status' => 'neu', ...$values], $options);
    }

    private function record(string $table, int|string $id): DynamicRecord
    {
        return DynamicRecord::forTable($this->rulesTable($table))->newQuery()->withoutRowAccess()->findOrFail($id);
    }

    /** @return list<DynamicRecord> */
    private function confirmations(): array
    {
        return DynamicRecord::forTable($this->rulesTable('bestaetigungen'))->newQuery()->withoutRowAccess()->orderBy('id')->get()->all();
    }

    /** @param  array<string, mixed>  $values */
    private function confirmRule(array $values = ['text' => 'name'], bool $unlessLinked = true): void
    {
        $this->defineRule($this->rule('bestaetigen', ['events' => ['created', 'updated'], 'when' => "changed(status) and status = 'bestaetigt'"], [
            ['id' => 'anlegen', 'block' => 'command', 'command' => 'record.create', 'table' => 'bestaetigungen', ...($unlessLinked ? ['unless_linked' => 'anmeldung'] : []), 'values' => $values],
        ], phase: 'after'));
    }

    private function failure(callable $write): BusinessRuleException
    {
        try {
            $write();
        } catch (BusinessRuleException $e) {
            return $e;
        }

        $this->fail('Die Regel ist nicht gescheitert.');
    }

    public function test_create_unless_linked_sets_the_link_once_and_is_marked_in_the_log(): void
    {
        $this->confirmRule();
        $anna = $this->enrol();

        $this->assertSame([], $this->confirmations(), 'Bedingung falsch: nichts angelegt');

        $this->writer()->update($anna, ['status' => 'bestaetigt']);
        $this->writer()->update($anna, ['status' => 'neu']);
        $this->writer()->update($this->record('anmeldungen', $anna->id), ['status' => 'bestaetigt']);

        $confirmations = $this->confirmations();
        $this->assertCount(1, $confirmations, 'schon verknüpft: kein zweiter Datensatz');
        $this->assertSame([(int) $anna->id, 'Anna'], [(int) $confirmations[0]->anmeldung, $confirmations[0]->text]);

        $activity = Activity::query()->where('subject_type', $confirmations[0]->getMorphClass())->where('event', 'created')->sole();
        $this->assertSame('process', $activity->properties['via']);
        $this->assertSame('bestaetigen', $activity->properties['rule']['key']);
        $this->assertSame($this->admin->id, (int) $activity->causer_id, 'causer bleibt die auslösende Person');
    }

    public function test_follow_up_changes_inherit_the_run_of_the_trigger(): void
    {
        $this->confirmRule();
        $this->enrol(['status' => 'bestaetigt'], WriteOptions::bulk('bulk:abc'));

        $confirmation = $this->confirmations()[0];
        $activity = Activity::query()->where('subject_type', $confirmation->getMorphClass())->sole();
        $this->assertSame('bulk:abc', $activity->properties['run']);
    }

    public function test_undoing_a_run_takes_back_follow_ups_of_rules_and_runs_no_rules(): void
    {
        $this->confirmRule();
        $this->defineRule($this->rule('zurueck', ['events' => ['updated'], 'when' => "changed(status) and status = 'neu'"], [
            ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'wieder neu'],
        ], phase: 'after'));
        $anna = $this->enrol();
        $run = $this->define([
            'format' => 'saft-process/1', 'kind' => 'run', 'key' => 'bestaetigen_lauf', 'trigger' => ['on' => 'manual'],
            'effect' => [['command' => 'record.search', 'table' => 'anmeldungen'], ['command' => 'record.update', 'table' => 'anmeldungen']],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'anmeldungen', 'as' => 'treffer', 'where' => "status = 'neu'"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['status' => "'bestaetigt'"]],
                ]],
            ],
        ]);
        $instance = $this->start($run, []);
        $this->assertCount(1, $this->confirmations());

        app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);

        $this->assertSame('neu', $this->record('anmeldungen', $anna->id)->status);
        $this->assertSame(0, DynamicRecord::forTable($this->rulesTable('bestaetigungen'))->newQuery()->withoutRowAccess()->count(), 'Folgedatensatz im Papierkorb');
        $this->assertNotContains('wieder neu', $this->admin->notifications()->get()->map(static fn ($n): string => (string) $n->data['title'])->all(), 'Rücknahme ohne Regeln');
    }

    public function test_update_of_the_master_record_with_a_value_from_it(): void
    {
        $this->defineRule($this->rule('platz', ['events' => ['created']], [
            ['id' => 'kurs', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'kurs', 'values' => ['plaetze' => 'kurs.plaetze + 1']],
        ], phase: 'after'));

        $this->enrol();
        $this->enrol(['kurs' => null]);

        $this->assertSame(3, (int) $this->record('kurse', $this->course)->plaetze, 'nur die Anmeldung mit Kurs zählt');
    }

    public function test_update_of_children_through_the_relation_with_a_filter(): void
    {
        $anna = $this->enrol();
        $ben = $this->enrol(['name' => 'Ben', 'status' => 'bestaetigt']);
        $this->defineRule([
            ...$this->rule('titel', ['table' => 'kurse', 'events' => ['updated'], 'fields' => ['titel']], [
                ['id' => 'kinder', 'block' => 'command', 'command' => 'record.update', 'children' => 'anmeldungen', 'where' => "status = 'neu'", 'values' => ['bemerkung' => 'titel']],
            ], phase: 'after'),
        ]);

        $this->writer()->update($this->record('kurse', $this->course), ['titel' => 'Laute']);

        $this->assertSame('Laute', $this->record('anmeldungen', $anna->id)->bemerkung);
        $this->assertNull($this->record('anmeldungen', $ben->id)->bemerkung);
    }

    /** Der Nachfilter liest mit der freigegebenen Wirkung: dieselben Kinder, gleich wer speichert (Nr. 119). */
    public function test_children_filtered_by_a_master_field_do_not_depend_on_who_saves(): void
    {
        $this->service()->createTable(['name' => 'lehrer', 'label' => 'Lehrer'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $this->service()->addField($this->rulesTable(), ['name' => 'lehrer', 'label' => 'Lehrer', 'type' => 'relation', 'options' => ['table' => 'lehrer', 'display_field' => 'name']]);
        $teacher = $this->writer()->create($this->rulesTable('lehrer'), ['name' => 'Muster']);
        $anna = $this->enrol(['lehrer' => $teacher->id]);
        $ben = $this->enrol(['name' => 'Ben']);
        $definition = $this->defineRule([
            ...$this->rule('titel', ['table' => 'kurse', 'events' => ['updated'], 'fields' => ['titel']], [
                ['id' => 'kinder', 'block' => 'command', 'command' => 'record.update', 'children' => 'anmeldungen', 'where' => "contains(lehrer.name, 'muster')", 'values' => ['bemerkung' => 'titel']],
            ], phase: 'after'),
        ]);
        // Gleich statt identisch: MySQL speichert die Schlüssel in JSON in eigener Reihenfolge.
        $this->assertContainsEquals(['command' => 'record.search', 'table' => 'lehrer'], ProcessVersion::query()->where('process_definition_id', $definition->id)->sole()->definition['effect']);

        $person = $this->person([DataPermissions::name('kurse', 'view'), DataPermissions::name('kurse', 'update'), DataPermissions::name('lehrer', 'view')], 'Kursbüro');
        RowRestriction::query()->create(['role_id' => $person->roles()->sole()->id, 'custom_table_id' => $this->rulesTable('lehrer')->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("name <> 'Muster'", $this->rulesTable('lehrer'))]);
        $this->actingAs($person);

        $this->writer()->update($this->record('kurse', $this->course), ['titel' => 'Laute']);

        $this->assertSame('Laute', $this->record('anmeldungen', $anna->id)->bemerkung);
        $this->assertNull($this->record('anmeldungen', $ben->id)->bemerkung);
    }

    public function test_notify_goes_out_after_the_commit_and_not_after_a_rollback(): void
    {
        $this->defineRule($this->rule('melden', ['events' => ['created']], [
            ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Neue Anmeldung {{name}}', 'en' => 'New enrolment {{name}}']],
        ], phase: 'after'));

        try {
            $this->writer()->batch(function (): void {
                $this->enrol(['name' => 'Zoe']);

                throw new RuntimeException('später gescheitert');
            });
        } catch (RuntimeException) {
        }

        $this->enrol();

        $this->assertSame(['Neue Anmeldung Anna'], $this->admin->notifications()->get()->map(static fn ($n): string => (string) $n->data['title'])->all());
    }

    public function test_a_failing_command_rolls_back_everything_names_the_rule_and_is_protocolled(): void
    {
        $this->confirmRule(['text' => 'name', 'nummer' => "'B-1'"], unlessLinked: false);
        $this->enrol(['status' => 'bestaetigt']);

        $e = $this->failure(fn () => $this->enrol(['name' => 'Ben', 'status' => 'bestaetigt']));

        $this->assertSame('rules.failed', $e->errorCode);
        $this->assertStringContainsString('„Regel bestaetigen“', $e->getMessage());
        $this->assertSame(1, DynamicRecord::forTable($this->rulesTable())->newQuery()->withoutRowAccess()->count(), 'Ben ist zurückgerollt');

        $run = RuleRun::query()->sole();
        $this->assertSame([RuleRun::ERROR, 0], [$run->outcome, $run->depth]);
        $this->assertNotNull($run->chain_id);
    }

    public function test_a_chain_stops_at_the_same_rule_for_the_same_record_and_the_graph_warns(): void
    {
        $anna = $this->enrol();
        $ben = $this->enrol(['name' => 'Ben']);
        $toCourse = $this->rule('zum_kurs', ['events' => ['updated'], 'fields' => ['bemerkung']], [
            ['id' => 'kurs', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'kurs', 'values' => ['titel' => 'bemerkung']],
        ], phase: 'after');
        $this->defineRule($this->rule('zu_den_anmeldungen', ['table' => 'kurse', 'events' => ['updated'], 'fields' => ['titel']], [
            ['id' => 'kinder', 'block' => 'command', 'command' => 'record.update', 'children' => 'anmeldungen', 'values' => ['bemerkung' => 'titel']],
        ], phase: 'after'));

        $toCourse['effect'] = app(ProcessValidator::class)->validate($toCourse, (int) $this->rulesTable()->app_id)->derivedEffect()->toArray();
        $warnings = app(ProcessValidator::class)->validate($toCourse, (int) $this->rulesTable()->app_id)->warnings;
        $this->assertSame(['rules.cycle'], array_column($warnings, 'code'));
        $this->defineRule($toCourse);

        $this->writer()->update($anna, ['bemerkung' => 'Harfe']);

        $this->assertSame('Harfe', $this->record('kurse', $this->course)->titel);
        $this->assertSame('Harfe', $this->record('anmeldungen', $ben->id)->bemerkung);
    }

    public function test_a_chain_deeper_than_the_maximum_rolls_back(): void
    {
        config(['commands.rule_chain_max_depth' => 1]);
        $anna = $this->enrol();
        $this->defineRule($this->rule('zum_kurs', ['events' => ['updated'], 'fields' => ['bemerkung']], [
            ['id' => 'kurs', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'kurs', 'values' => ['titel' => 'bemerkung']],
        ], phase: 'after'));
        $this->defineRule($this->rule('zu_den_anmeldungen', ['table' => 'kurse', 'events' => ['updated'], 'fields' => ['titel']], [
            ['id' => 'kinder', 'block' => 'command', 'command' => 'record.update', 'children' => 'anmeldungen', 'values' => ['bemerkung' => 'titel']],
        ], phase: 'after'));

        $e = $this->failure(fn () => $this->writer()->update($anna, ['bemerkung' => 'Harfe']));

        $this->assertSame('rules.chain_depth', $e->errorCode);
        $this->assertSame('Gitarre', $this->record('kurse', $this->course)->titel);
        $this->assertSame(['rules.chain_depth', 1], [RuleRun::query()->sole()->message, RuleRun::query()->sole()->depth]);
    }

    public function test_a_mail_goes_out_after_the_commit_and_a_failure_reaches_the_saving_person(): void
    {
        $document = $this->rule('mailen', ['events' => ['created']], [
            ['id' => 'mail', 'block' => 'command', 'command' => 'mail', 'to' => ['starter' => true, 'address' => 'kurs-{{kurs.titel}}@example.ch'],
                'subject' => ['de' => 'Neue Anmeldung {{name}}', 'en' => 'New enrolment {{name}}'], 'text' => 'Kurs {{kurs.titel}}'],
        ], phase: 'after');
        $this->defineRule($document);

        Mail::fake();
        $this->enrol();

        Mail::assertSent(ProcessMail::class, 2);
        Mail::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('kurs-Gitarre@example.ch') && $mail->mailSubject === 'Neue Anmeldung Anna' && $mail->text === 'Kurs Gitarre');

        Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP nicht erreichbar'));
        $this->enrol(['name' => 'Ben']);

        $this->assertNotNull($this->enrol(['name' => 'Cleo'])->id, 'Der Datensatz steht trotzdem.');
        $this->assertSame([trans_choice('processes.notifications.mails_failed_person', 2, ['count' => 2]), trans_choice('processes.notifications.mails_failed_person', 2, ['count' => 2])],
            $this->admin->notifications()->get()->map(static fn ($n): string => (string) $n->data['title'])->all());

        $errors = array_column(app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id, personal: true)->errors, 'code');
        $this->assertContains('rules.personal_steps', $errors, 'Persönlich nur eine Mitteilung in der Glocke.');
    }

    public function test_validator_checks_commands_after_saving_and_derives_their_effect(): void
    {
        $codes = function (array $steps): array {
            $result = app(ProcessValidator::class)->validate($this->rule('x', [], $steps, phase: 'after'), (int) $this->rulesTable()->app_id);

            return array_map(static fn (array $e): string => $e['path'].' '.$e['code'], $result->errors);
        };

        $this->assertContains('steps[0].unless_linked rules.unless_linked', $codes([['id' => 'a', 'block' => 'command', 'command' => 'record.create', 'table' => 'bestaetigungen', 'unless_linked' => 'text']]));
        $this->assertContains('steps[0].record rules.record_relation', $codes([['id' => 'a', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'verantwortlich', 'values' => ['titel' => "'x'"]]]));
        $this->assertContains('steps[0].to.user rules.to_user', $codes([['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['user' => 'name'], 'title' => 'x']]));
        $this->assertContains('steps[0].command rules.command', $codes([['id' => 'a', 'block' => 'command', 'command' => 'record.delete', 'table' => 'kurse']]));

        $document = $this->rule('x', [], [
            ['id' => 'a', 'block' => 'command', 'command' => 'record.create', 'table' => 'bestaetigungen', 'unless_linked' => 'anmeldung', 'values' => ['text' => 'kurs.titel']],
            ['id' => 'b', 'block' => 'command', 'command' => 'notify', 'to' => ['user' => 'verantwortlich'], 'title' => 'Neu: {{name}}'],
        ], phase: 'after');
        $result = app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id);

        $this->assertEqualsCanonicalizing([
            ['command' => 'record.create', 'table' => 'bestaetigungen'],
            ['command' => 'record.search', 'table' => 'kurse'],
            ['command' => 'notify', 'table' => null],
        ], $result->derivedEffect()->toArray());
    }
}
