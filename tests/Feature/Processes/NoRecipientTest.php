<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\DynamicData\DataPermissions;
use App\Exceptions\BusinessRuleException;
use App\Mail\ProcessMail;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\Role;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessStepMessage;
use App\Processes\Rules\RuleTrial;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Kein Empfänger mehr (B-307, ARCHITECTURE Nr. 115): Nachrichten und E-Mails entfallen, Aufgaben entstehen trotzdem, das
 * Speichern gelingt, und die Verwaltung der Prozesse erfährt es.
 */
final class NoRecipientTest extends RuleTestCase
{
    private Role $team;

    private User $anna;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->team = Role::query()->create(['name' => 'Team', 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $this->team->givePermissionTo(DataPermissions::name('anmeldungen', 'view'));
        $this->anna = User::factory()->create(['name' => 'Anna'])->assignRole($this->team);
        $this->manager = $this->person([self::manage(), DataPermissions::name('anmeldungen', 'view')], 'Verwaltung');
    }

    /**
     * @param  array<string, mixed>  $to
     * @return array<string, mixed>
     */
    private function document(string $command, array $to): array
    {
        return $this->rule('melden', ['events' => ['created']], [
            ['id' => 'info', 'block' => 'command', 'command' => $command, 'to' => $to, ($command === 'mail' ? 'subject' : 'title') => ['de' => 'Neu {{name}}']],
        ], phase: 'after');
    }

    /** @param  array<string, mixed>  $values */
    private function enrol(array $values = []): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => 'Zoe', 'kurs' => $this->course, 'status' => 'neu', ...$values]);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($n): string => (string) ($n->data['title'] ?? ''))->all();
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function messages(): array
    {
        return [
            'E-Mail, feste Person' => ['mail', true],
            'E-Mail, leere Rolle' => ['mail', false],
            'Nachricht, feste Person' => ['notify', true],
            'Nachricht, leere Rolle' => ['notify', false],
        ];
    }

    #[DataProvider('messages')]
    public function test_a_rule_saves_and_tells_the_management_once_a_day(string $command, bool $fixed): void
    {
        $rule = $this->defineRule($this->document($command, $fixed ? ['users' => [$this->anna->id]] : ['role' => 'Team']));
        $this->anna->update(['is_active' => false]);
        $notice = __('processes.notifications.no_recipient', ['name' => $rule->displayName()]);

        $this->assertTrue($this->enrol()->exists);
        $this->enrol();

        Mail::assertNothingSent();
        $this->assertSame([$notice], $this->titles($this->manager));
        $this->assertSame([], $this->titles($this->anna));

        $this->travel(25)->hours();
        $this->enrol();
        $this->assertSame([$notice, $notice], $this->titles($this->manager));
    }

    public function test_an_empty_field_is_normal_data_and_stays_quiet(): void
    {
        $this->defineRule($this->document('mail', ['address' => '{{bemerkung}}']));

        $this->assertTrue($this->enrol()->exists);
        Mail::assertNothingSent();
        $this->assertSame([], $this->titles($this->manager));

        $this->enrol(['bemerkung' => 'zoe@example.org']);
        Mail::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('zoe@example.org'));

        // Eine falsche Adresse ist ein Fehler der Eingabe, den die Person beheben kann.
        $this->expectException(BusinessRuleException::class);
        $this->enrol(['bemerkung' => 'keine-adresse']);
    }

    public function test_the_trial_says_so_and_notifies_nobody(): void
    {
        $record = $this->enrol();
        $rule = $this->defineRule($this->document('mail', ['users' => [$this->anna->id]]));
        $this->anna->update(['is_active' => false]);

        $document = $this->document('mail', ['users' => [$this->anna->id]]);
        $document['trigger']['events'] = ['updated'];
        $lines = app(RuleTrial::class)->run($rule, [...$document, 'effect' => [['command' => 'mail']]], $this->admin, 'updated', $record->getKey(), ['bemerkung' => 'x']);

        $this->assertStringContainsString(__('rules.trace.mailed_nobody'), (string) json_encode($lines, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->assertSame([], $this->titles($this->manager));
    }

    public function test_a_task_is_created_and_the_management_can_complete_it(): void
    {
        $this->defineRule($this->document('task.create', ['users' => [$this->anna->id]]));
        $this->anna->update(['is_active' => false]);

        $this->assertTrue($this->enrol()->exists);

        $task = HumanTask::query()->sole();
        $this->assertSame([__('human_tasks.notifications.unassigned')], $this->titles($this->manager));
        $this->assertSame(__('human_tasks.notifications.unassigned_body'), $this->manager->notifications()->sole()->data['body'] ?? null);
        $this->actingAs($this->manager);
        app(HumanTasks::class)->complete($task, $this->manager, []);
        $this->assertSame(HumanTask::DONE, $task->refresh()->status);
    }

    public function test_a_run_goes_on_and_its_log_names_the_reason_but_an_empty_address_alone_fails_the_hit(): void
    {
        $run = fn (array $to): array => $this->dunning(['key' => 'l'.count($to).array_key_first($to), 'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'mail']], 'steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1' or nummer = 'R-2'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => $to, 'subject' => ['de' => 'Rechnung']],
            ]],
        ]]);
        $this->anna->update(['is_active' => false]);
        $steps = static fn (ProcessInstance $instance) => ProcessStep::query()->where('process_instance_id', $instance->id)->where('command', 'mail')->get();

        $definition = $this->define($run(['role' => 'Team']));
        $done = $this->start($definition);

        $this->assertSame(ProcessInstance::DONE, $done->status, (string) $done->message);
        $this->assertSame([ProcessStep::DONE, ProcessStep::DONE], $steps($done)->pluck('status')->all());
        $this->assertTrue(ProcessStepMessage::noRecipient((array) $steps($done)->first()->output));
        $this->assertSame([__('processes.notifications.no_recipient', ['name' => $definition->displayName()])], $this->titles($this->manager), 'Einmal, nicht je Treffer.');

        $failed = $this->start($this->define($run(['address' => '{{gemahnt_am}}'])));
        $this->assertSame(2, $failed->counter()['failed'] ?? 0);
        $this->assertSame(['commands.mail_no_address'], ProcessStep::query()->where('process_instance_id', $failed->id)->where('status', ProcessStep::FAILED)->pluck('error_code')->unique()->values()->all());
    }

    public function test_a_direct_call_keeps_the_error(): void
    {
        $this->anna->update(['is_active' => false]);
        $context = new CommandContext($this->admin, (int) $this->rulesTable()->app_id, CommandContext::ORIGIN_PLUGIN, now()->toImmutable());

        foreach (['mail' => ['subject', 'commands.mail_no_address'], 'task.create' => ['title', 'tasks.no_assignee']] as $command => [$text, $code]) {
            try {
                app(CommandExecutor::class)->run($command, ['to' => ['users' => [$this->anna->id]], $text => 'X'], $context);
                $this->fail($command.' ohne Empfänger ist im direkten Aufruf ein Fehler.');
            } catch (BusinessRuleException $e) {
                $this->assertSame($code, $e->errorCode);
            }
        }
    }
}
