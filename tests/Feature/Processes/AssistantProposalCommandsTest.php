<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Tools\AppObjectsTool;
use App\Commands\FieldRuleException;
use App\Commands\Messages\Mail;
use App\DynamicData\Write\RecordWriter;
use App\Livewire\ProcessInstanceMonitor;
use App\Mail\ProcessMail;
use App\Models\AssistantSession;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\Report;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Processes\AdHocActor;
use App\Processes\HumanTasks;
use App\Processes\ProcessFiles;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use App\Reports\ReportUsages;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail as Mailer;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\Fixtures\Work\StartableWork;

/**
 * Befehle aus P4 in Vorschlägen des Assistenten (B-051 P6a.2b, PROCESSES.md §11): E-Mails nur an die Person, an Personen
 * und Adressen aus Feldern, Anhänge nur an die Person; Pflichtgrenze `max_mails` mit Vorgabe 0; der Probelauf versendet
 * nichts und behält keine Datei; fehlt nach einem Wartepunkt ein Recht für einen Schritt, hält SAFT fest.
 */
class AssistantProposalCommandsTest extends ProcessTestCase
{
    private Report $report;

    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
        Storage::fake('local');
        $this->service()->addField($this->table(), ['name' => 'email', 'label' => 'E-Mail', 'type' => 'string']);
        $writer = app(RecordWriter::class);
        $record = DynamicRecord::forTable($this->table()->refresh())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']);
        $record->setAttribute('email', 'kunde@example.ch');
        $writer->save($record);

        $table = $this->table()->loadMissing('fields');
        $this->report = Report::query()->create([
            'name' => 'Rechnungen je Status',
            'app_id' => $table->app_id,
            'owner_id' => $this->admin->id,
            'is_shared' => true,
            'definition' => [
                'base' => $table->id,
                'fields' => [['key' => 'status', 'path' => [], 'field' => (int) $table->fields->firstWhere('name', 'status')?->id]],
                'groups' => ['status'],
                'measures' => [['key' => 'anzahl', 'agg' => 'count']],
            ],
        ]);
    }

    public function test_the_validator_takes_mails_only_to_the_person_and_to_fields(): void
    {
        $mail = static fn (array $to, array $more = []): array => ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => $to, 'subject' => 'Mahnung {{param(rechnung).nummer}}', ...$more];

        $this->assertSame([], $this->codes($this->process([$mail(['starter' => true])])));
        $this->assertSame([], $this->codes($this->process([$mail(['address' => '{{param(rechnung).email}}'])])));
        $this->assertSame(['processes.proposal_mail_field'], $this->codes($this->process([$mail(['address' => 'fremd@example.ch'])])));
        $this->assertSame(['processes.proposal_mail_field'], $this->codes($this->process([$mail(['address' => "{{'fremd@example.ch'}}"])])));
        $this->assertSame(['processes.proposal_mail_field'], $this->codes($this->process([$mail(['user' => '5'])])));
        $this->assertContains('processes.proposal_mail_role', $this->codes($this->process([$mail(['role' => 'Buchhaltung'])])));
        $this->assertSame(['processes.proposal_mail_reply_to'], $this->codes($this->process([$mail(['starter' => true], ['reply_to' => 'x@example.ch'])])));

        $report = ['id' => 'liste', 'block' => 'command', 'command' => 'report.run', 'report' => $this->report->uuid, 'as' => 'liste'];
        $this->assertSame([], $this->codes($this->process([$report, $mail(['starter' => true], ['attach' => ['@liste']])])));
        $this->assertSame(['processes.proposal_mail_attach'], $this->codes($this->process([$report, $mail(['address' => '{{param(rechnung).email}}'], ['attach' => ['@liste']])])));

        // Arbeiten nur, wenn sie lesen; Menüeinträge nie.
        config(['work.types' => [...(array) config('work.types'), StartableWork::class]]);
        $work = ['id' => 'arbeit', 'block' => 'command', 'command' => 'work.start', 'type' => StartableWork::KEY, 'params' => ['total' => '3']];
        $this->assertContains('processes.proposal_work_effect', $this->codes($this->process([$work])));
        $this->assertContains('processes.structure_personal', $this->codes($this->process([['id' => 'menue', 'block' => 'command', 'command' => 'menu.create', 'label' => 'X']])));
    }

    public function test_a_document_with_send_is_allowed_in_a_proposal(): void
    {
        $this->template();
        $send = ['id' => 'beleg', 'block' => 'command', 'command' => 'document.generate', 'template' => 'Mahnung', 'record' => 'param(rechnung)', 'send' => true];

        $this->assertSame([], $this->codes($this->process([$send])));
    }

    public function test_max_mails_defaults_to_zero_and_the_approval_requires_it(): void
    {
        Mailer::fake();
        $user = $this->assistantUser([Mail::PERMISSION]);
        $instance = $this->propose($user, $this->process([
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => '{{param(rechnung).email}}'], 'subject' => 'Mahnung {{param(rechnung).nummer}}'],
        ]));

        // MySQL ordnet die Schlüssel in JSON-Spalten um: assertEquals vergleicht unabhängig von der Reihenfolge.
        $this->assertEquals(['max_records' => 1, 'max_mails' => 0], (array) $instance->limits);
        $this->assertSame(1, ((array) ((array) $instance->proposal)['trial'])['mails']);
        Mailer::assertNothingSent();

        try {
            app(ProcessService::class)->approve($instance, $user, confirmed: ['mailen']);
            $this->fail('Ohne Höchstzahl geht nichts hinaus.');
        } catch (FieldRuleException $e) {
            $this->assertSame(['processes.mails_zero', 'max_mails'], [$e->errorCode, $e->field]);
        }

        $instance = $this->drive(app(ProcessService::class)->approve($instance->refresh(), $user, ['max_mails' => 1], confirmed: ['mailen']));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(1, ((array) $instance->limits)['max_mails']);
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('kunde@example.ch'));
    }

    public function test_the_approval_needs_the_right_to_send(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->process([
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['starter' => true], 'subject' => 'Erinnerung'],
        ]));

        $this->expectException(AuthorizationException::class);
        app(ProcessService::class)->approve($instance, $user, ['max_mails' => 1], confirmed: ['mailen']);
    }

    public function test_without_the_right_to_send_after_a_wait_the_instance_is_held_and_continues_later(): void
    {
        Mailer::fake();
        $user = $this->assistantUser([Mail::PERMISSION]);
        $instance = $this->propose($user, $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
            ['id' => 'frage', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => 'Mahnen?', 'as' => 'ok'],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe + 1']],
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => '{{param(rechnung).email}}'], 'subject' => 'Mahnung'],
        ]));
        $instance = $this->drive(app(ProcessService::class)->approve($instance, $user, ['max_mails' => 1], confirmed: ['mailen']));
        $this->assertSame(ProcessInstance::WAITING, $instance->status, (string) $instance->message);

        $role = $user->roles()->firstOrFail();
        $role->revokePermissionTo(Mail::PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->travel(3)->days();
        app(ProcessService::class)->wakeDue();
        $this->actingAs($user = $user->fresh() ?? $user);
        app(HumanTasks::class)->complete($instance->refresh()->waitingTask(), $user, ['approved' => true]);
        $instance = $this->driveIfOpen($instance->refresh());

        $this->assertSame([ProcessInstance::PAUSED, AdHocActor::STEP_RIGHTS], [$instance->status, $instance->approval_hold], (string) $instance->message);
        $this->assertStringContainsString(__('processes.messages.adhoc_step', ['step' => 'mailen']), (string) $instance->message);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'), 'Das Stück ist zurückgerollt.');
        Mailer::assertNothingSent();

        $role->givePermissionTo(Mail::PERMISSION);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $user->fresh() ?? $user;
        $this->actingAs($user);
        app(ProcessService::class)->extend($instance, $user, CarbonImmutable::now()->addDays(3));
        $instance = $this->driveIfOpen($instance->refresh());

        $this->assertSame([ProcessInstance::DONE, null], [$instance->status, $instance->approval_hold], (string) $instance->message);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('kunde@example.ch'));
    }

    public function test_the_trial_lists_the_files_of_a_report_and_keeps_none(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->process([
            ['id' => 'liste', 'block' => 'command', 'command' => 'report.run', 'report' => $this->report->uuid, 'as' => 'liste'],
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['starter' => true], 'subject' => 'Liste', 'attach' => ['@liste']],
        ]));

        $trial = (array) ((array) $instance->proposal)['trial'];
        // MySQL ordnet die Schlüssel in JSON-Spalten um.
        $this->assertEquals([['block' => 'liste', 'kind' => ProcessFiles::REPORT, 'name' => 'Rechnungen je Status.xlsx', 'count' => 2]], $trial['files']);
        $this->assertSame([], ProcessFiles::disk()->allFiles(ProcessFiles::ROOT));

        Livewire::actingAs($user)->test(ProcessInstanceMonitor::class, ['instanceId' => $instance->id])
            ->assertSeeHtml('data-proposal-max-mails')
            ->assertSeeHtml('data-proposal-trial-file="liste"')
            ->assertSee(__('processes.ui.proposal.risky_mail', ['step' => 'mailen', 'subject' => 'Liste', 'to' => __('processes.ui.proposal.mail_to_you')]))
            ->set('maxMails', 0)
            ->set('confirmedRisky', ['mailen'])
            ->call('approve')
            ->assertHasErrors('maxMails');
    }

    public function test_an_open_instance_of_the_assistant_keeps_its_report(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 2]],
            ['id' => 'liste', 'block' => 'command', 'command' => 'report.run', 'report' => $this->report->uuid],
        ]));
        $this->assertSame([], ReportUsages::of($this->report));

        $this->drive(app(ProcessService::class)->approve($instance, $user));

        $this->assertCount(1, ReportUsages::of($this->report));
        $this->assertSame([], ReportUsages::of($this->report, exceptRun: $instance->refresh()->run()));
    }

    public function test_app_objects_lists_reports_templates_works_and_tables(): void
    {
        $this->template();
        config(['work.types' => [...(array) config('work.types'), StartableWork::class]]);
        $this->table()->forceFill(['export_enabled' => true])->save();
        $user = $this->assistantUser();
        $session = AssistantSession::query()->create(['user_id' => $user->id, 'app_id' => $this->appId(), 'mode' => AgentMode::Data->value, 'title' => 'Mahnen', 'language' => 'de']);

        $content = (array) app(AppObjectsTool::class)->run([], new AgentContext($user, $this->appId(), AgentMode::Data, sessionId: $session->id))->content;

        $this->assertSame([['key' => $this->report->uuid, 'name' => 'Rechnungen je Status', 'table' => 'rechnungen', 'own' => false]], $content['reports']);
        $this->assertSame([['name' => 'Mahnung', 'table' => 'rechnungen', 'can_send' => true]], $content['templates']);
        $this->assertContains(['type' => StartableWork::KEY, 'effect' => 'write'], array_map(static fn (array $w): array => ['type' => $w['type'], 'effect' => $w['effect']], $content['works']));
        $this->assertSame([['table' => 'rechnungen', 'export' => true, 'import' => false]], $content['tables']);
    }

    /**
     * Flüchtiger Prozess für eine Rechnung.
     *
     * @param  list<array<string, mixed>>  $steps
     * @return array<string, mixed>
     */
    private function process(array $steps): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'name' => ['de' => 'Mahnen', 'en' => 'Remind'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => $steps,
        ];
    }

    /** @return list<string> */
    private function codes(array $document): array
    {
        return array_column(app(ProcessValidator::class)->validate($document, $this->appId(), proposal: true)->errors, 'code');
    }

    private function appId(): int
    {
        return (int) $this->table()->app_id;
    }

    /** @param  list<string>  $more */
    private function assistantUser(array $more = []): User
    {
        return $this->person([...self::dataRights('view', 'update'), 'assistant.data', ...$more], 'Sekretariat');
    }

    private function propose(User $user, array $document): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, $this->appId(), $document, null, null, ['rechnung' => $this->invoices['R-1']]);
    }

    private function driveIfOpen(ProcessInstance $instance): ProcessInstance
    {
        return $instance->work_item_id !== null && $instance->status === ProcessInstance::RUNNING ? $this->drive($instance) : $instance;
    }

    private function template(): DocumentTemplate
    {
        return DocumentTemplate::query()->create([
            'app_id' => $this->appId(), 'custom_table_id' => $this->table()->id, 'name' => 'Mahnung', 'body' => '<p>{{nummer}}</p>',
            'email_to' => '{{email}}', 'email_subject' => 'Mahnung', 'is_active' => true,
        ]);
    }
}
