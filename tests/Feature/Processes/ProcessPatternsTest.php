<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Filament\Resources\MyTasks\Pages\ViewMyTask;
use App\Filament\Resources\Processes\Pages\ListProcesses;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\Patterns\AcknowledgePattern;
use App\Processes\Patterns\ApprovalPattern;
use App\Processes\Patterns\FollowUpPattern;
use App\Processes\Patterns\InputPattern;
use App\Processes\Patterns\PatternResult;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPattern;
use App\Processes\Patterns\ProcessPatterns;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Einschalten je Tabelle als gewöhnlicher Prozess, Durchlauf
 * jedes Musters, zweites Einschalten, Rechte, Aufgabenart `confirm`.
 */
class ProcessPatternsTest extends ProcessTestCase
{
    private Role $office;

    protected function setUp(): void
    {
        parent::setUp();
        $this->office = Role::query()->create(['name' => 'Sekretariat', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $this->office->givePermissionTo(self::dataRights('view'));
    }

    /** @return array<string, array{0: class-string<ProcessPattern>, 1: string}> */
    public static function patternsWithAssignee(): array
    {
        return [
            'Freigabe, Person' => [ApprovalPattern::class, PatternSettings::PERSON],
            'Freigabe, Rolle' => [ApprovalPattern::class, PatternSettings::ROLE],
            'Angabe, Person' => [InputPattern::class, PatternSettings::PERSON],
            'Angabe, Rolle' => [InputPattern::class, PatternSettings::ROLE],
            'Wiedervorlage' => [FollowUpPattern::class, PatternSettings::PERSON],
            'Zur Kenntnis' => [AcknowledgePattern::class, PatternSettings::ROLE],
        ];
    }

    /** @param  class-string<ProcessPattern>  $class */
    #[DataProvider('patternsWithAssignee')]
    public function test_every_pattern_builds_a_valid_manual_process_for_the_table(string $class, string $assignee): void
    {
        $pattern = app($class);
        $document = app(ProcessPatterns::class)->document($pattern, $this->settings($assignee), (int) $this->table()->app_id);
        $result = app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id);

        $this->assertTrue($result->ok(), json_encode($result->errors, JSON_UNESCAPED_UNICODE) ?: '');
        $this->assertSame([], $result->warnings, json_encode($result->warnings, JSON_UNESCAPED_UNICODE) ?: '');
        $this->assertSame(['on' => 'record', 'table' => 'rechnungen', 'manual' => true], $document['trigger']);
        $this->assertEqualsCanonicalizing(['de', 'en', 'fr', 'it'], array_keys($pattern->names()));
    }

    public function test_enabling_creates_an_approved_copy_with_origin_and_start_rights(): void
    {
        $result = $this->enable(new ApprovalPattern, roles: [$this->office->id]);
        $definition = $result->definition;

        $this->assertTrue($result->approved);
        $this->assertSame(['approval_rechnungen', 'process', true, 'approval', 1, $this->table()->id], [$definition->key, $definition->kind, $definition->is_active, $definition->pattern, $definition->pattern_version, $definition->custom_table_id]);
        $this->assertSame(1, $definition->current_version);
        $this->assertTrue($this->office->refresh()->hasPermissionTo($definition->runPermission()));
        $this->assertNull(app(ProcessPatterns::class)->newerVersion($definition));
    }

    public function test_request_approval_runs_from_the_task_to_the_starter(): void
    {
        $definition = $this->enable(new ApprovalPattern, roles: [$this->office->id])->definition;
        $starter = User::factory()->create()->assignRole($this->office);
        $approver = User::factory()->create()->assignRole($this->office);

        $instance = $this->startOn($definition, $starter, ['assignee' => $approver->id, 'due' => '2026-12-31', 'note' => 'Bitte bis Monatsende']);
        $task = $instance->waitingTask();
        $this->assertNotNull($task);
        $this->assertSame([HumanTask::APPROVE, 'Bitte freigeben: R-1 (Rechnungen)', 'Bitte bis Monatsende', '2026-12-31'], [$task->kind, $task->displayTitle(), $task->displayText(), $task->due_at?->toDateString()]);

        $this->actingAs($approver);
        app(HumanTasks::class)->complete($task, $approver, ['approved' => false, 'comment' => 'Betrag fehlt']);

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(['Abgelehnt: R-1 (Rechnungen)', 'Betrag fehlt'], $this->lastNotice($starter));
    }

    public function test_request_information_asks_the_role_and_reports_the_answer(): void
    {
        $definition = $this->enable(new InputPattern, assignee: PatternSettings::ROLE, roles: [$this->office->id])->definition;
        $starter = User::factory()->create()->assignRole($this->office);
        $member = User::factory()->create()->assignRole($this->office);

        $instance = $this->startOn($definition, $starter, ['question' => 'Welche Kostenstelle?']);
        $task = $instance->waitingTask();
        $this->assertNotNull($task);
        $this->assertSame([HumanTask::INPUT, 'Welche Kostenstelle?'], [$task->kind, $task->displayText()]);
        $this->assertTrue(app(HumanTasks::class)->canSee($member, $task));

        $this->actingAs($member);
        app(HumanTasks::class)->complete($task, $member, ['answer' => '4711']);

        $this->assertSame(['Angabe erhalten: R-1 (Rechnungen)', '4711'], $this->lastNotice($starter));
    }

    public function test_remind_me_waits_until_the_date_and_notifies_the_starter(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 09:00:00', (string) config('app.timezone')));
        $definition = $this->enable(new FollowUpPattern, roles: [$this->office->id])->definition;
        $starter = User::factory()->create()->assignRole($this->office);

        $instance = $this->startOn($definition, $starter, ['remind_on' => '2026-12-20', 'note' => 'Zahlung prüfen']);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertSame([], $this->notices($starter));

        $this->travelTo(CarbonImmutable::parse('2026-12-20 09:00:00', (string) config('app.timezone')));
        foreach (app(ProcessService::class)->wakeDue() as $due) {
            $this->drive($due);
        }

        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(['Wiedervorlage: R-1 (Rechnungen)', 'Zahlung prüfen'], $this->lastNotice($starter));
    }

    public function test_acknowledge_is_a_confirmation_without_rejecting(): void
    {
        $definition = $this->enable(new AcknowledgePattern, assignee: PatternSettings::ROLE, roles: [$this->office->id])->definition;
        $starter = User::factory()->create()->assignRole($this->office);
        $member = User::factory()->create()->assignRole($this->office);

        $instance = $this->startOn($definition, $starter, ['note' => 'Neue Bankverbindung']);
        $task = $instance->waitingTask();
        $this->assertNotNull($task);
        $this->assertSame(HumanTask::CONFIRM, $task->kind);

        $this->actingAs($member);
        // Nur „Zur Kenntnis genommen“, kein Freigeben oder Ablehnen; die Bemerkung geht mit.
        Livewire::test(ViewMyTask::class, ['record' => $task->uuid])
            ->assertActionHidden('approve')
            ->assertActionHidden('reject')
            ->assertActionHidden('input')
            ->callAction('confirm', ['comment' => 'gesehen'])
            ->assertNotified(__('human_tasks.notifications.completed'));

        $this->assertSame(['comment' => 'gesehen'], (array) $task->refresh()->result);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame(['Zur Kenntnis genommen: R-1 (Rechnungen)', 'gesehen'], $this->lastNotice($starter));
    }

    public function test_a_confirmation_does_not_count_as_approval_before_a_held_command(): void
    {
        $document = fn (string $kind): array => [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'kenntnis',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'manual' => true],
            'effect' => [['command' => 'mail']],
            'steps' => [
                ['id' => 'k', 'block' => 'human', 'kind' => $kind, 'to' => ['starter' => true], 'title' => 'Kenntnis'],
                ['id' => 'm', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'kasse@example.org'], 'subject' => 'Gesehen', 'text' => 'Gesehen'],
            ],
        ];
        $codes = fn (string $kind): array => array_column(app(ProcessValidator::class)->validate($document($kind), (int) $this->table()->app_id)->warnings, 'code');

        $this->assertContains('processes.hold_point', $codes('confirm'));
        $this->assertNotContains('processes.hold_point', $codes('approve'));
    }

    public function test_a_second_copy_for_the_same_table_needs_another_name_and_gets_its_own_key(): void
    {
        $this->enable(new ApprovalPattern);

        $taken = $this->failure(fn () => $this->enable(new ApprovalPattern, key: 'approval_rechnungen_2'));
        $this->assertInstanceOf(BusinessRuleException::class, $taken);
        $this->assertSame('process_patterns.name_taken', $taken->errorCode);

        $patterns = app(ProcessPatterns::class);
        $this->assertSame('approval_rechnungen_2', $patterns->suggestKey(new ApprovalPattern, $this->table()));
        $second = $this->enable(new ApprovalPattern, assignee: PatternSettings::ROLE, key: 'approval_rechnungen_2', name: ['de' => 'Freigabe durch Sekretariat']);
        $this->assertTrue($second->approved);
        $this->assertCount(2, $patterns->copies(new ApprovalPattern, $this->table()));
    }

    public function test_enabling_needs_the_manage_right_and_without_rights_for_the_effect_stays_a_draft(): void
    {
        $nobody = User::factory()->create();
        $this->assertInstanceOf(AuthorizationException::class, $this->failure(fn () => $this->enable(new ApprovalPattern, user: $nobody)));

        // Verwalten ja, aber ohne Leserecht auf die Tabelle: Die Kopie entsteht, die Freigabe geht nicht.
        $manager = $this->person([ProcessPermissions::MANAGE], 'Ablauf');
        $result = $this->enable(new ApprovalPattern, user: $manager);

        $this->assertFalse($result->approved);
        $this->assertNotNull($result->problem);
        $this->assertSame([false, null], [$result->definition->is_active, $result->definition->current_version]);
        $this->assertNotNull(ProcessDefinition::query()->where('key', 'approval_rechnungen')->first());
    }

    public function test_a_role_pattern_without_a_role_of_the_app_is_refused(): void
    {
        $failure = $this->failure(fn () => $this->enable(new AcknowledgePattern, assignee: PatternSettings::ROLE, role: 'Gibt es nicht'));

        $this->assertInstanceOf(BusinessRuleException::class, $failure);
        $this->assertSame('process_patterns.role', $failure->errorCode);
    }

    public function test_a_newer_version_of_the_pattern_is_only_a_hint(): void
    {
        $definition = $this->enable(new ApprovalPattern)->definition;
        $definition->update(['pattern_version' => 0]);

        $this->assertSame(1, app(ProcessPatterns::class)->newerVersion($definition->refresh()));
        $this->assertSame(1, $definition->latestVersion()?->version);
    }

    public function test_the_dialog_in_the_table_designer_enables_a_pattern_with_suggested_key_name_and_roles(): void
    {
        $role = Role::query()->where('name', 'Sekretariat')->sole();

        Livewire::test(EditCustomTable::class, ['record' => $this->table()->getKey()])
            ->mountAction('enablePatternForTable')
            ->fillForm(['pattern' => 'acknowledge'])
            ->fillForm(['role' => 'Sekretariat'])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('key', 'acknowledge_rechnungen')->sole();
        $this->assertSame([true, 'acknowledge', 'Zur Kenntnis mit Bestätigung'], [$definition->is_active, $definition->pattern, $definition->getTranslation('name', 'de')]);
        $this->assertSame(['role' => 'Sekretariat'], $definition->currentVersion()?->document()['steps'][0]['to'] ?? null);
        $this->assertTrue($role->refresh()->hasPermissionTo($definition->runPermission()));
    }

    public function test_the_dialog_in_the_process_list_takes_app_and_table_and_keeps_a_draft_without_approval(): void
    {
        Livewire::test(ListProcesses::class)
            ->mountAction('enablePattern')
            ->fillForm(['app_id' => $this->table()->app_id])
            ->fillForm(['table' => 'rechnungen'])
            ->fillForm(['pattern' => 'follow_up', 'approve' => false])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('key', 'follow_up_rechnungen')->sole();
        $this->assertSame([false, null, 'follow_up'], [$definition->is_active, $definition->current_version, $definition->pattern]);
        $this->assertSame('add_days(today(), 5)', $definition->latestVersion()?->document()['params'][0]['default'] ?? null);
    }

    private function settings(string $assignee = PatternSettings::PERSON, string $role = 'Sekretariat'): PatternSettings
    {
        return new PatternSettings($this->table(), $assignee, $assignee === PatternSettings::ROLE ? $role : null);
    }

    /**
     * @param  list<int>  $roles
     * @param  array<string, string>|null  $name
     */
    private function enable(ProcessPattern $pattern, string $assignee = PatternSettings::PERSON, array $roles = [], ?string $key = null, ?array $name = null, ?User $user = null, string $role = 'Sekretariat'): PatternResult
    {
        $settings = $this->settings($pattern->assignees() === [PatternSettings::ROLE] ? PatternSettings::ROLE : $assignee, $role);

        return app(ProcessPatterns::class)->enable($user ?? $this->admin, $pattern, $settings, $key ?? $pattern->key().'_rechnungen', $name ?? $pattern->names(), $pattern->descriptions(), $roles, true);
    }

    /** @param  array<string, mixed>  $params */
    private function startOn(ProcessDefinition $definition, User $starter, array $params): ProcessInstance
    {
        $this->actingAs($starter);
        $result = app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1']], $params, $starter);
        $this->assertCount(1, $result['started']);

        return $result['started'][0]->refresh();
    }

    /** @return list<array{0: string, 1: string}> */
    private function notices(User $user): array
    {
        return $user->notifications()->orderBy('created_at')->get()
            ->map(static fn ($n): array => [(string) ($n->data['title'] ?? ''), (string) ($n->data['body'] ?? '')])
            ->filter(static fn (array $n): bool => $n[0] !== __('human_tasks.notifications.new'))->values()->all();
    }

    /** @return array{0: string, 1: string} */
    private function lastNotice(User $user): array
    {
        $notices = $this->notices($user);

        return end($notices) ?: ['', ''];
    }

    private function failure(callable $run): ?\Throwable
    {
        try {
            $run();
        } catch (\Throwable $e) {
            return $e;
        }

        return null;
    }
}
