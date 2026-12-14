<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\AssistantSession;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\RowRestriction;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessExpiry;
use App\Processes\ProcessService;
use App\Processes\ProcessUndo;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Support\CoversReadSite;

/**
 * Vorschläge des Assistenten (B-051 P6a.1a, ARCHITECTURE Nr. 65, PROCESSES.md §11): Instanz ohne Definition im Zustand
 * „vorgeschlagen“ mit eingefrorener Auswahl, Probelauf und Pflichtgrenzen; Freigabe nur durch die Person, Ausführung als
 * sie mit Kennung `assistant:<uuid>`; Verwerfen, Ersetzen, Verfallen, Anhalten und Folgen der Stufe B mit gemeinsamer
 * Rücknahme.
 */
class AssistantProposalTest extends ProcessTestCase
{
    public function test_a_proposal_freezes_the_hits_tries_them_and_suggests_limits_without_writing(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user);

        $this->assertSame([ProcessInstance::PROPOSED, ProcessInstance::ASSISTANT, $user->id], [$instance->status, $instance->origin, $instance->user_id]);
        $this->assertNull($instance->process_definition_id);
        $this->assertSame('Mahnen', $instance->displayName());
        $this->assertEqualsCanonicalizing([$this->invoices['R-1'], $this->invoices['R-2'], $this->invoices['R-4']], array_map('intval', array_keys($instance->hitVersions())));
        $this->assertEquals(['index' => 1, 'hit' => 0], (array) $instance->position, 'Schlüssel in beliebiger Reihenfolge (JSON in MySQL).');
        $this->assertSame(['max_records' => 3], (array) $instance->limits);
        $this->assertTrue($instance->expires_at?->between(now()->addHours(23), now()->addHours(25)));

        $trial = (array) ((array) $instance->proposal)['trial'];
        ksort($trial);
        $this->assertSame(['errors' => [], 'failed' => 0, 'files' => [], 'mails' => 0, 'ok' => 3, 'records' => 3, 'stopped' => false, 'tried' => 3, 'waiting' => false], $trial);

        // Der Probelauf ist zurückgerollt: nichts geschrieben, im Protokoll nur die Auswahl.
        $this->assertSame([0, 2, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
        $this->assertSame(['auswahl'], ProcessStep::query()->where('process_instance_id', $instance->id)->pluck('block')->all());
        $this->assertSame(ProcessInstance::PROPOSED, $instance->refresh()->status);
    }

    #[CoversReadSite('app/Processes/ProcessRunner.php')]
    public function test_the_proposal_sees_only_what_the_person_sees_never_the_declared_effect(): void
    {
        $user = $this->assistantUser();
        RowRestriction::query()->create(['role_id' => $user->roles()->firstOrFail()->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 2', $this->table())]);

        $instance = $this->approve($this->propose($user), $user);

        // Nur R-2 ist für die Person sichtbar; R-1 und R-4 bleiben, wie sie sind (Zeilenrechte, Nr. 56).
        $this->assertSame([(string) $this->invoices['R-2']], array_map('strval', array_keys($instance->hitVersions())));
        $this->assertSame([0, 3, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
    }

    public function test_the_trial_reports_errors_as_code_and_field_without_values(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user, $this->document(values: ['status' => "'storniert'"]));

        $trial = (array) ((array) $instance->proposal)['trial'];
        $this->assertSame([3, 0, 3], [$trial['tried'], $trial['ok'], $trial['failed']]);
        $this->assertSame([['code' => 'commands.invalid_value', 'count' => 3, 'field' => 'status']], array_map(static function (array $error): array {
            ksort($error);

            return $error;
        }, $trial['errors']));
        $this->assertStringNotContainsString('storniert', (string) json_encode($trial));
    }

    public function test_a_proposal_has_no_preview_effect_or_limits_only_record_params_and_starts_with_select(): void
    {
        $validator = app(ProcessValidator::class);
        $appId = (int) $this->table()->app_id;
        $codes = static fn (array $document): array => array_column($validator->validate($document, $appId, proposal: true)->errors, 'code');

        $this->assertSame([], $codes($this->document()));
        $this->assertContains('processes.proposal_key', $codes([...$this->document(), 'limits' => ['max_records' => 5]]));
        $this->assertContains('processes.proposal_param', $codes([...$this->document(), 'params' => [['name' => 'stichtag', 'type' => 'date']]]));
        $this->assertSame([], $codes([...$this->document(), 'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]]]));

        $withPreview = $this->document();
        array_splice($withPreview['steps'], 1, 0, [['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer']]);
        $this->assertContains('processes.proposal_preview', $codes($withPreview));

        $notFirst = $this->document();
        array_unshift($notFirst['steps'], ['id' => 'vorher', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'Start']);
        $this->assertContains('processes.proposal_select_first', $codes($notFirst));

        // Mitteilungen wie beim persönlichen Lauf nur an die Person selbst (eigener Code seit B-051 P6a.2a).
        $foreign = $this->document();
        $foreign['steps'][1]['do'][] = ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Buchhaltung'], 'title' => 'X'];
        $this->assertContains('processes.proposal_to', $codes($foreign));
    }

    public function test_only_people_with_the_data_assistant_propose(): void
    {
        $user = $this->person(self::dataRights('view', 'update'));

        $this->expectException(AuthorizationException::class);
        app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $this->document());
    }

    public function test_approval_runs_as_the_person_under_the_assistant_run_with_her_limits_and_deselection(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user);

        $instance = $this->approve($instance, $user, ['max_records' => 2], [$this->invoices['R-4']]);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertNotNull($instance->approved_at);
        $this->assertSame([1, 3, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
        $this->assertSame(['max_records' => 2], (array) $instance->limits);

        $logged = Activity::query()->where('properties->run', 'assistant:'.$instance->uuid)->get();
        $this->assertCount(2, $logged);
        $this->assertSame(['assistant', $user->id], [$logged->first()?->properties['via'] ?? null, $logged->first()?->causer_id]);
    }

    public function test_the_limit_from_the_approval_pauses_the_run(): void
    {
        $user = $this->assistantUser();
        $instance = $this->approve($this->propose($user), $user, ['max_records' => 1]);

        $this->assertSame(ProcessInstance::PAUSED, $instance->status);
        $this->assertTrue($instance->stoppedByLimit());
    }

    public function test_only_the_person_approves_and_risky_steps_need_a_confirmation(): void
    {
        $manager = $this->person([self::manage(), 'assistant.data'], 'Verwaltung');
        $deleting = $this->document();
        $deleting['steps'][1]['do'] = [['id' => 'loeschen', 'block' => 'command', 'command' => 'record.delete']];
        $instance = $this->propose($this->person([...self::dataRights('view', 'delete'), 'assistant.data'], 'Löschen'), $deleting);
        $this->assertSame([['id' => 'loeschen', 'command' => 'record.delete']], ((array) $instance->proposal)['risky']);

        $this->assertTrue($manager->can('view', $instance));
        $this->assertFalse($manager->can('update', $instance));

        try {
            app(ProcessService::class)->approve($instance, $instance->user, [], [], []);
            $this->fail('Ohne Bestätigung des heiklen Schritts');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.risky_unconfirmed', $e->errorCode);
        }

        $this->expectException(AuthorizationException::class);
        app(ProcessService::class)->approve($instance, $manager, [], [], ['loeschen']);
    }

    public function test_rejected_and_replaced_proposals_cannot_be_approved(): void
    {
        $user = $this->assistantUser();
        $session = $this->assistantSession($user);
        $first = $this->propose($user, session: $session);
        $second = $this->propose($user, session: $session);

        $this->assertSame(ProcessInstance::REPLACED, $first->refresh()->status);
        $this->assertSame(ProcessInstance::REJECTED, app(ProcessService::class)->reject($second, $user)->status);

        foreach ([$first, $second] as $instance) {
            try {
                app(ProcessService::class)->approve($instance, $user);
                $this->fail('Nicht mehr vorgeschlagen');
            } catch (BusinessRuleException $e) {
                $this->assertSame('processes.not_proposed', $e->errorCode);
            }
        }
    }

    public function test_a_proposal_not_approved_within_24_hours_expires_without_notification(): void
    {
        $user = $this->assistantUser();
        $instance = $this->propose($user);

        $this->travel(25)->hours();
        $this->assertSame(ProcessInstance::EXPIRED, $instance->refresh()->displayStatus());
        $this->assertCount(1, app(ProcessExpiry::class)->expireAll());

        $instance->refresh();
        $this->assertSame(ProcessInstance::CANCELLED, $instance->status);
        $this->assertSame(ProcessExpiry::PROPOSAL_EXPIRED, ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', ProcessExpiry::BLOCK)->value('error_code'));
        $this->assertSame(0, DatabaseNotification::query()->where('notifiable_id', $user->id)->count());
    }

    public function test_pause_stops_before_the_next_hit_and_resume_continues(): void
    {
        $user = $this->assistantUser();
        $service = app(ProcessService::class);
        $instance = $this->propose($user);
        $this->actingAs($user);
        $instance = $service->approve($instance, $user);

        $service->pause($instance, $user);
        $instance = $this->drive($instance);

        $this->assertSame(ProcessInstance::PAUSED, $instance->status);
        $this->assertNotNull($instance->expires_at);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));

        $instance = $this->drive($service->resume($instance, $user));
        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(1, $this->value('R-1', 'mahnstufe'));

        $this->expectException(BusinessRuleException::class);
        $service->pause($instance, $user);
    }

    public function test_a_manager_cancelling_an_assistant_run_tells_the_person(): void
    {
        $user = $this->assistantUser();
        $manager = $this->person([self::manage()], 'Verwaltung');
        $instance = $this->propose($user);
        $this->actingAs($user);
        $instance = app(ProcessService::class)->approve($instance, $user);

        $this->actingAs($manager);
        app(ProcessService::class)->cancel($instance, $manager);

        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $this->assertSame(1, DatabaseNotification::query()->where('notifiable_id', $user->id)->count());
    }

    public function test_a_follow_up_step_shares_the_run_and_is_undone_with_the_first(): void
    {
        $user = $this->assistantUser();
        $session = $this->assistantSession($user);
        $first = $this->approve($this->propose($user, session: $session), $user);
        $this->assertSame(ProcessInstance::DONE, $first->status, (string) $first->message);

        $fee = $this->document(where: "status = 'offen' and mahnstufe >= 1", values: ['gebuehr' => 'gebuehr + 5']);
        $second = app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $fee, $session, $first);
        $this->assertSame([$first->id, 'assistant:'.$first->uuid], [$second->parent_id, $second->run()]);
        $second = $this->approve($second, $user);
        $this->assertSame(ProcessInstance::DONE, $second->status, (string) $second->message);
        $this->assertSame('5.00', (string) $this->value('R-1', 'gebuehr'));

        // Beide Glieder schreiben unter der Kennung des ersten Laufs: 3 Mahnungen, 4 Gebühren (R-5 hatte schon Stufe 3).
        $this->assertSame(7, Activity::query()->where('properties->run', 'assistant:'.$first->uuid)->count());

        // Zurück nur als Ganzes am ersten Lauf.
        $this->assertFalse($user->can('undo', $second));
        $this->assertNull((new ProcessUndo($first->refresh()))->problem($user));
        $item = app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $first->id], $user, $first->app_id);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2, 0], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe'), $this->value('R-4', 'mahnstufe')]);
        $this->assertSame('0.00', (string) $this->value('R-1', 'gebuehr'));
        $this->assertSame([ProcessInstance::UNDONE, ProcessInstance::UNDONE], [$first->refresh()->status, $second->refresh()->status]);
    }

    public function test_a_follow_up_needs_a_finished_run_of_the_same_session(): void
    {
        $user = $this->assistantUser();
        $session = $this->assistantSession($user);
        $open = $this->propose($user, session: $session);

        $this->expectException(BusinessRuleException::class);
        app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $this->document(), $session, $open);
    }

    private function assistantUser(): User
    {
        return $this->person([...self::dataRights('view', 'update'), 'assistant.data'], 'Sekretariat');
    }

    private function assistantSession(User $user): AssistantSession
    {
        return AssistantSession::query()->create([
            'user_id' => $user->id,
            'app_id' => $this->table()->app_id,
            'mode' => 'data',
            'title' => 'Mahnen',
            'language' => 'de',
        ]);
    }

    /**
     * Vorschlag „Mahnen“: offene Rechnungen unter Stufe 3, je Treffer die Werte $values.
     *
     * @param  array<string, string>  $values
     * @return array<string, mixed>
     */
    private function document(string $where = "status = 'offen' and mahnstufe < 3", array $values = ['mahnstufe' => 'mahnstufe + 1']): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Mahnen', 'en' => 'Dunning'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => $where],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => $values],
                ]],
            ],
        ];
    }

    /** @param  array<string, mixed>|null  $document */
    private function propose(User $user, ?array $document = null, ?AssistantSession $session = null): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $document ?? $this->document(), $session);
    }

    /**
     * @param  array{max_records?: int}  $limits
     * @param  list<int>  $deselected
     */
    private function approve(ProcessInstance $instance, User $user, array $limits = [], array $deselected = []): ProcessInstance
    {
        $this->actingAs($user);

        return $this->drive(app(ProcessService::class)->approve($instance, $user, $limits, $deselected));
    }
}
