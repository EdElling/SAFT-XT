<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\CommandRisk;
use App\Commands\Messages\Mail;
use App\Commands\Messages\MailFailures;
use App\Exceptions\BusinessRuleException;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Mail\ProcessMail;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use App\Processes\ProcessSummary;
use App\Processes\ProcessUndo;
use App\Processes\ProcessValidator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Mail as Mailer;

/**
 * Befehl `mail` und Haltepunkte (B-142 P4.1, ARCHITECTURE Nr. 91, PROCESSES.md §5.2, §6.5): je Empfängerin eine E-Mail
 * in ihrer Sprache nach dem Commit, Grenze „E-Mails“, kein Versand im Probelauf, Recht *E-Mails: versenden*, ein
 * Fehlschlag nach dem Commit markiert den Schritt und meldet sich einmal, Warnungen an heiklen Befehlen ohne Freigabe.
 */
class MailCommandTest extends ProcessTestCase
{
    public function test_a_run_mails_each_hit_after_commit_in_the_language_of_each_recipient(): void
    {
        Mailer::fake();
        $this->admin->forceFill(['locale' => 'en'])->save();

        $instance = $this->confirm($this->start($this->define($this->mailing())));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        Mailer::assertSentCount(4);
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('rechnung-R-1@example.ch') && $mail->mailSubject === 'Mahnung R-1');
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('rechnung-R-2@example.ch') && $mail->mailSubject === 'Mahnung R-2');
        Mailer::assertSent(ProcessMail::class, fn (ProcessMail $mail): bool => $mail->hasTo($this->admin->email) && $mail->mailSubject === 'Reminder R-1');

        $outputs = ProcessStep::query()->where('process_instance_id', $instance->id)->where('command', Mail::KEY)->pluck('output')->all();
        $this->assertSame([[2, true], [2, true]], array_map(static fn (mixed $output): array => [((array) $output)['recipients'] ?? null, ((array) $output)['sent'] ?? null], $outputs));
        $this->assertSame(2, (new ProcessUndo($instance))->mails(), 'Versandte E-Mails bleiben und werden bei der Rücknahme genannt.');
    }

    public function test_the_mail_limit_pauses_the_run(): void
    {
        Mailer::fake();

        $instance = $this->confirm($this->start($this->define($this->mailing(['limits' => ['max_mails' => 3]]))));

        $this->assertSame(ProcessInstance::PAUSED, $instance->status);
        $this->assertStringContainsString('höchstens 3 E-Mails', (string) $instance->message);
        Mailer::assertSentCount(2);
    }

    public function test_a_trial_counts_the_recipients_without_sending(): void
    {
        Mailer::fake();
        $context = new CommandContext($this->admin, (int) $this->table()->app_id, CommandContext::ORIGIN_PROCESS, now()->toImmutable(),
            DeclaredEffect::fromArray([['command' => Mail::KEY]]), 'process:test', true);

        $result = app(CommandExecutor::class)->run(Mail::KEY, ['to' => ['addresses' => ['a@example.ch', 'b@example.ch']], 'subject' => 'X'], $context);

        $this->assertSame(['recipients' => 2, 'sent' => false], $result->output);
        Mailer::assertNothingSent();
    }

    public function test_a_person_needs_the_app_right_and_a_valid_address(): void
    {
        Mailer::fake();
        $input = ['to' => ['addresses' => ['kunde@example.ch']], 'subject' => 'Hallo', 'text' => ['de' => 'Text', 'en' => 'Text']];
        $context = fn (User $user): CommandContext => new CommandContext($user, (int) $this->table()->app_id, CommandContext::ORIGIN_PERSON, now()->toImmutable());

        try {
            app(CommandExecutor::class)->run(Mail::KEY, $input, $context($this->person([])));
            $this->fail('Ohne „E-Mails: versenden“ kein Versand.');
        } catch (AuthorizationException) {
            Mailer::assertNothingSent();
        }

        $sender = $this->person([Mail::PERMISSION], 'Versand');
        $this->assertSame(['recipients' => 1, 'sent' => true], app(CommandExecutor::class)->run(Mail::KEY, $input, $context($sender))->output);
        Mailer::assertSent(ProcessMail::class, static fn (ProcessMail $mail): bool => $mail->hasTo('kunde@example.ch') && $mail->text === 'Text');

        try {
            app(CommandExecutor::class)->run(Mail::KEY, ['to' => ['addresses' => ['keine-adresse']], 'subject' => 'X'], $context($sender));
            $this->fail('Eine ungültige Adresse ist ein fachlicher Fehler.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.mail_no_address', $e->errorCode);
        }
    }

    public function test_a_failure_after_commit_marks_the_step_and_notifies_once_without_resending(): void
    {
        Mailer::shouldReceive('to')->andThrow(new \RuntimeException('SMTP nicht erreichbar'));

        $instance = $this->confirm($this->start($this->define($this->mailing())));

        $this->assertSame(ProcessInstance::DONE, $instance->status, 'Die Datensätze stehen schon; der Lauf endet.');
        $steps = ProcessStep::query()->where('process_instance_id', $instance->id)->where('command', Mail::KEY)->get();
        $this->assertSame([ProcessStep::DONE, ProcessStep::DONE], $steps->pluck('status')->all());
        $this->assertSame([MailFailures::CODE, MailFailures::CODE], $steps->pluck('error_code')->all());

        $titles = $this->admin->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
        $this->assertCount(1, array_filter($titles, static fn (string $title): bool => str_contains($title, 'E-Mail')), implode(' | ', $titles));
    }

    public function test_approval_needs_the_send_rights_of_the_app(): void
    {
        $appId = (int) $this->table()->app_id;
        $approval = app(ProcessApproval::class);
        $effect = DeclaredEffect::fromArray([['command' => Mail::KEY], ['command' => 'document.send', 'table' => 'rechnungen']]);

        $missing = $approval->missingRights($this->person([]), $effect, $appId);
        sort($missing);
        $this->assertSame(['document.send: rechnungen', 'mail'], $missing);
        $this->assertSame([], $approval->missingRights($this->person([Mail::PERMISSION, 'documents.send'], 'Versand'), $effect, $appId));
    }

    public function test_validator_checks_recipients_personal_and_proposal_runs(): void
    {
        $appId = (int) $this->table()->app_id;
        $codes = static fn (array $document, bool $personal = false, bool $proposal = false): array => array_column(app(ProcessValidator::class)->validate($document, $appId, $personal, $proposal)->errors, 'code');

        $this->assertSame([], $codes($this->mailing()));
        $this->assertContains('processes.mail_to', $codes($this->mailing(mail: ['to' => ['team' => true]])));
        $this->assertContains('processes.unknown_role', $codes($this->mailing(mail: ['to' => ['role' => 'Gibt es nicht']])));
        $this->assertContains('processes.text', $codes($this->mailing(mail: ['subject' => ''])));
        $this->assertContains('processes.personal_mail', $codes($this->mailing(), personal: true));
        $this->assertSame([], $codes($this->mailing(['limits' => ['max_records' => 10]], ['to' => ['starter' => true]]), personal: true), 'Persönlich nur an sich selbst.');
        $this->assertContains('processes.proposal_mail', $codes($this->mailing(), proposal: true));
        $this->assertContains('processes.effect_missing', $codes($this->mailing(['effect' => $this->dunning()['effect']])));
    }

    public function test_hold_points_warn_where_a_sensitive_command_has_no_approval_before_it(): void
    {
        $appId = (int) $this->table()->app_id;
        $warnings = static fn (array $document): array => array_column(app(ProcessValidator::class)->validate($document, $appId)->warnings, 'code', 'path');
        $mail = ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'buchhaltung@example.ch'], 'subject' => 'Erledigt'];
        $wait = ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]];
        $approve = ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['starter' => true], 'title' => 'Freigeben', 'as' => 'ok'];

        $this->assertSame([], $warnings($this->process([$mail])), 'Von Hand gestartet, vor dem ersten Wartepunkt: die Person hat es ausgelöst.');
        $this->assertSame(['steps[1]' => 'processes.hold_point'], $warnings($this->process([$wait, $mail])));
        $this->assertSame([], $warnings($this->process([$approve, $wait, $mail])));
        $this->assertSame(['steps[0]' => 'processes.hold_point'], $warnings($this->process([$mail], ['on' => 'record', 'table' => 'rechnungen', 'events' => ['created']])));
        $this->assertSame([], $warnings($this->process([['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'X'], $wait])), 'Die Glocke ist nicht heikel.');

        // Lauf: die Vorschau ist der Haltepunkt.
        $this->assertNotContains('processes.hold_point_run', array_column(app(ProcessValidator::class)->validate($this->mailing(), $appId)->warnings, 'code'));
        $this->assertContains('processes.hold_point_run', array_column(app(ProcessValidator::class)->validate($this->mailing(['schedule' => ['cron' => '0 6 * * 1', 'preview' => 'skip']]), $appId)->warnings, 'code'));

        $this->assertTrue(app(CommandRisk::class)->sensitive('mail'));
        $this->assertFalse(app(CommandRisk::class)->sensitive('notify'));
        $this->assertFalse(app(CommandRisk::class)->sensitive('document.generate', ['send' => false]));
        $this->assertTrue(app(CommandRisk::class)->sensitive('document.generate', ['send' => true]));
    }

    public function test_the_summary_names_recipients_and_marks_the_mail_as_sensitive(): void
    {
        $lines = implode(' ', array_column(app(ProcessSummary::class)->lines($this->mailing()), 'text'));

        $this->assertStringContainsString('die E-Mail „Mahnung {{nummer}}“', $lines);
        $this->assertStringContainsString(__('processes.summary.sensitive'), $lines);
    }

    public function test_address_from_field_offers_mail_fields_directly_and_through_a_link(): void
    {
        $this->service()->createTable(['name' => 'kontakte', 'label' => 'Kontakte'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'email', 'label' => 'E-Mail', 'type' => 'string'],
        ]);
        $this->service()->addField($this->table(), ['name' => 'kontakt', 'label' => 'Kontakt', 'type' => 'relation', 'options' => ['table' => 'kontakte', 'display_field' => 'name']]);
        $this->service()->addField($this->table(), ['name' => 'versand', 'label' => 'Versandadresse', 'type' => 'string', 'validation_rules' => ['email' => true]]);

        $this->assertSame(['{{kontakt.email}}' => 'Kontakt › E-Mail', '{{versand}}' => 'Versandadresse'], BlockTables::mailFields($this->table()->loadMissing('fields')));
        $this->assertSame([], BlockTables::mailFields(null));
    }

    /**
     * Mahnlauf, der je Treffer der startenden Person und einer Adresse aus dem Datensatz schreibt.
     *
     * @param  array<string, mixed>  $overrides
     * @param  array<string, mixed>  $mail  ergänzt bzw. ersetzt Angaben des Blocks mail
     * @return array<string, mixed>
     */
    private function mailing(array $overrides = [], array $mail = []): array
    {
        return $this->dunning([
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'mail'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'order' => ['faellig_am'],
                    'where' => "status = 'offen' and mahnstufe < 3 and faellig_am < add_days(param(stichtag), -30)"],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer', 'show' => ['nummer']],
                ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'mailen', 'block' => 'command', 'command' => 'mail',
                        'to' => ['starter' => true, 'address' => 'rechnung-{{nummer}}@example.ch'],
                        'subject' => ['de' => 'Mahnung {{nummer}}', 'en' => 'Reminder {{nummer}}'],
                        'text' => ['de' => 'Bitte bezahlen.', 'en' => 'Please pay.'], ...$mail],
                ]],
            ],
            ...$overrides,
        ]);
    }

    /**
     * Prozess mit E-Mail.
     *
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>  $trigger
     * @return array<string, mixed>
     */
    private function process(array $steps, array $trigger = ['on' => 'manual']): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'meldung',
            'trigger' => $trigger,
            'effect' => array_values(array_map(static fn (string $command): array => ['command' => $command], array_unique(array_column($steps, 'command')))),
            'steps' => $steps,
        ];
    }
}
