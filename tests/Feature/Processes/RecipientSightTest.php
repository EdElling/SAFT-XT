<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Auth\RoleSimulation;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Mail\ProcessMail;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessStepMessage;
use App\Processes\Rules\RuleTrace;
use Illuminate\Support\Facades\Mail;
use Tests\Support\CoversReadSite;

/**
 * Empfänger nur mit Sicht auf den Datensatz (B-291, ARCHITECTURE Nr. 113): Leserecht und Zeilenrechte jeder Empfängerin,
 * für jede Empfängerart, in Regeln, Läufen und Aufgaben; auch für Datensätze, die nur der Text nennt.
 */
#[CoversReadSite('app/Processes/RecipientSight.php')]
final class RecipientSightTest extends RuleTestCase
{
    private Role $team;

    private User $anna;

    private User $ben;

    /** Anna und Ben haben dieselbe Rolle; sie sehen nur Anmeldungen, für die sie verantwortlich sind. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->team = Role::query()->create(['name' => 'Team', 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $this->team->givePermissionTo([DataPermissions::name('anmeldungen', 'view'), DataPermissions::name('rechnungen', 'view')]);
        $this->restrict($this->rulesTable(), 'verantwortlich = user()');
        $this->restrict($this->table(), "nummer = 'R-1'");
        $this->anna = User::factory()->create(['name' => 'Anna'])->assignRole($this->team);
        $this->ben = User::factory()->create(['name' => 'Ben'])->assignRole($this->team);
    }

    private function restrict(CustomTable $table, string $view): void
    {
        RowRestriction::query()->create(['role_id' => $this->team->id, 'custom_table_id' => $table->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($view, $table)]);
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  list<string>  $events
     */
    private function after(array $block, array $events = ['created']): void
    {
        $this->defineRule($this->rule('melden', ['events' => $events], [['id' => 'info', 'block' => 'command', ...$block]], phase: 'after'));
    }

    private function enrol(?User $responsible): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => 'Zoe', 'kurs' => $this->course, 'status' => 'neu', 'verantwortlich' => $responsible?->id]);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($n): string => (string) ($n->data['title'] ?? ''))->all();
    }

    public function test_a_rule_notifies_only_those_who_see_the_record_whatever_kind_of_recipient(): void
    {
        $noTable = User::factory()->create()->assignRole(Role::query()->create(['name' => 'Ohne Recht', 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]));
        $this->after(['command' => 'notify', 'to' => ['starter' => true, 'role' => 'Team', 'user' => 'verantwortlich', 'users' => [$this->ben->id]], 'title' => ['de' => 'Neu: {{name}}']]);

        $trace = app(RuleTrace::class);
        $trace->start();
        $this->enrol($this->anna);

        $this->assertContains(trans_choice('rules.trace.withheld', 1, ['count' => 1]), array_column($trace->stop(), 'text'));
        $this->assertSame(['Neu: Zoe'], $this->titles($this->anna));
        $this->assertSame([], $this->titles($this->ben), 'Rolle und feste Wahl: ohne Sicht auf den Datensatz nichts.');
        $this->assertSame(['Neu: Zoe'], $this->titles($this->admin), 'Auslösende Person mit Sicht.');

        // Auch ein Personenfeld erreicht niemanden ohne Recht auf die Tabelle.
        $this->enrol($noTable);
        $this->assertSame([], $this->titles($noTable));
    }

    public function test_the_triggering_person_counts_with_their_own_roles_under_view_as_role(): void
    {
        $this->after(['command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Neu: {{name}}']]);
        app(RoleSimulation::class)->applyRoles($this->admin, [$this->team->id]);
        $this->team->givePermissionTo([DataPermissions::name('anmeldungen', 'create'), DataPermissions::name('anmeldungen', 'update')]);

        $this->writer()->create($this->rulesTable(), ['name' => 'Zoe', 'kurs' => $this->course, 'status' => 'neu']);

        $this->assertSame(['Neu: Zoe'], $this->titles($this->admin));
        $this->assertTrue(app(RoleSimulation::class)->isActive(), 'Die Ansicht als Rolle gilt danach weiter.');
    }

    public function test_deleting_still_reaches_those_who_saw_the_record(): void
    {
        $this->after(['command' => 'notify', 'to' => ['role' => 'Team'], 'title' => ['de' => 'Weg: {{name}}']], ['deleted']);

        $this->writer()->delete($this->enrol($this->anna));

        $this->assertSame(['Weg: Zoe'], $this->titles($this->anna));
        $this->assertSame([], $this->titles($this->ben));
    }

    public function test_a_mail_nobody_may_receive_does_not_stop_saving_and_addresses_still_get_it(): void
    {
        Mail::fake();
        $this->after(['command' => 'mail', 'to' => ['role' => 'Team'], 'subject' => ['de' => 'Neu: {{name}}']]);

        $this->assertTrue($this->enrol(null)->exists);
        Mail::assertNothingSent();

        $this->enrol($this->anna);
        Mail::assertSentCount(1);
        Mail::assertSent(ProcessMail::class, fn (ProcessMail $mail): bool => $mail->hasTo($this->anna->email));
    }

    public function test_a_run_checks_each_hit_and_the_log_names_only_the_number(): void
    {
        $instance = $this->start($this->define($this->dunning(['effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'notify']], 'steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'order' => ['nummer'], 'where' => "nummer = 'R-1' or nummer = 'R-2'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Team'], 'title' => ['de' => 'Rechnung {{nummer}}']],
            ]],
        ]])));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(['Rechnung R-1'], $this->titles($this->anna));
        $outputs = ProcessStep::query()->where('process_instance_id', $instance->id)->where('command', 'notify')->orderBy('id')->get()->map(static fn (ProcessStep $step): array => (array) $step->output)->all();
        $this->assertEquals([['recipients' => 2, 'sent' => true], ['recipients' => 0, 'sent' => true, 'withheld' => 2]], $outputs);
        $this->assertNull(ProcessStepMessage::withheld($outputs[0]));
        $this->assertSame('Nicht versandt, 2 Personen ausgelassen: Sie dürfen den Datensatz nicht sehen', ProcessStepMessage::withheld($outputs[1]));
    }

    public function test_a_record_named_only_in_the_text_counts_too(): void
    {
        $definition = $this->define($this->dunning([
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen']],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'notify']],
            'steps' => [
                ['id' => 'ohne', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Team'], 'title' => ['de' => 'Lauf fertig']],
                ['id' => 'mit', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Team'], 'title' => ['de' => 'Offen'], 'text' => ['de' => 'Nummer {{param(rechnung).nummer}}']],
            ],
        ]));

        $instance = $this->start($definition, ['rechnung' => $this->invoices['R-2']]);
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(['Lauf fertig'], $this->titles($this->anna));

        $this->start($definition, ['rechnung' => $this->invoices['R-1']]);
        $this->assertEqualsCanonicalizing(['Lauf fertig', 'Lauf fertig', 'Offen'], $this->titles($this->anna));
    }

    public function test_a_task_rings_only_for_those_who_see_its_record_and_for_managers_when_nobody_does(): void
    {
        $this->after(['command' => 'task.create', 'to' => ['role' => 'Team'], 'title' => ['de' => 'Prüfen']]);

        $this->enrol($this->anna);
        $this->assertSame([__('human_tasks.notifications.new')], $this->titles($this->anna));
        $this->assertSame([], $this->titles($this->ben));
        $this->assertSame([], $this->titles($this->admin));

        $this->enrol(null);
        $this->assertSame(2, HumanTask::query()->open()->count(), 'Die Aufgabe entsteht trotzdem.');
        $this->assertCount(1, $this->titles($this->anna));
        $this->assertSame([__('human_tasks.notifications.unseen')], $this->titles($this->admin));

        // Auch die Erinnerung geht nur an Zugewiesene mit Sicht und an die Verwaltung.
        app(HumanTasks::class)->remind(HumanTask::query()->orderBy('id')->firstOrFail());
        $this->assertContains(__('human_tasks.notifications.reminder'), $this->titles($this->anna));
        $this->assertSame([], $this->titles($this->ben));
    }
}
