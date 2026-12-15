<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\RuleRun;
use App\Models\User;
use App\Processes\ApprovalHold;
use App\Processes\ApprovalWatch;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sofortige Prüfung der Freigabe (B-225, ARCHITECTURE Nr. 83): Auslöser, Wirkung auf Definition und offene Instanzen,
 * Prüfung vor jedem Stück, Lösen nach neuer Freigabe, Regeln, persönliche Definitionen.
 */
class ApprovalWatchTest extends RuleTestCase
{
    private User $approver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->approver = $this->person([self::manage(), ...self::dataRights('view', 'update')]);
    }

    /** Mahnlauf, freigegeben von der Person mit Rolle „Buchhaltung“. */
    private function approvedRun(): ProcessDefinition
    {
        $definition = $this->define($this->dunning(), approve: false);
        app(ProcessApproval::class)->approve($definition->latestVersion(), $this->approver);

        return $definition->refresh();
    }

    private function revokeUpdate(): void
    {
        Role::query()->where('name', 'Buchhaltung')->sole()->revokePermissionTo(self::dataRights('update'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return list<int> */
    private function flush(): array
    {
        return app(ApprovalWatch::class)->flush();
    }

    public function test_a_revoked_right_deactivates_the_run_holds_its_waiting_instance_and_tells_the_managers(): void
    {
        $definition = $this->approvedRun();
        $instance = $this->start($definition);
        $this->assertSame(ProcessInstance::WAITING, $instance->status);

        $before = $this->admin->notifications()->count();
        $this->revokeUpdate();
        $this->assertTrue(app(ApprovalWatch::class)->pending());
        $this->assertSame([$definition->id], $this->flush());

        $definition->refresh();
        $instance->refresh();
        $this->assertFalse($definition->is_active);
        $this->assertSame('approver_rights', $definition->approval_problem);
        $this->assertTrue($definition->approvalInvalid());
        $this->assertSame([ProcessInstance::WAITING, 'approver_rights'], [$instance->status, $instance->approval_hold]);
        $this->assertSame(ProcessInstance::HELD_WAITING, $instance->displayStatus(true));
        $this->assertSame(ProcessInstance::WAITING, $instance->displayStatus());
        $this->assertTrue(ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', ApprovalHold::BLOCK)->where('error_code', ApprovalHold::INVALID)->exists());

        $this->assertSame($before + 1, $this->admin->notifications()->count());
        $notification = $this->admin->notifications()->get()->first(static fn ($n): bool => str_contains((string) $n->data['title'], 'nicht mehr freigegeben'));
        $this->assertNotNull($notification);
        $this->assertStringStartsWith('/', (string) ($notification->data['actions'][0]['url'] ?? ''));
        $this->assertStringContainsString($definition->uuid, (string) $notification->data['actions'][0]['url']);

        try {
            app(ProcessService::class)->confirm($instance, [], $this->admin);
            $this->fail('Bestätigt trotz Halt');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.approval_hold', $e->errorCode);
        }

        // Ein späterer Start meldet dieselbe ungültige Freigabe nicht noch einmal.
        $this->assertSame([], $this->flush());
        $this->assertSame($before + 1, $this->admin->notifications()->count());
    }

    public function test_approving_the_same_version_again_releases_the_instance_for_manual_continuation(): void
    {
        $definition = $this->approvedRun();
        $instance = $this->start($definition);
        $this->revokeUpdate();
        $this->flush();

        app(ProcessApproval::class)->approve($definition->currentVersion(), $this->admin);

        $instance->refresh();
        $this->assertTrue($definition->refresh()->is_active);
        $this->assertNull($definition->approval_problem);
        $this->assertSame([ProcessInstance::WAITING, null], [$instance->status, $instance->approval_hold]);

        $instance = $this->confirm($instance);
        $this->assertSame(ProcessInstance::DONE, $instance->status);
    }

    public function test_approving_another_version_cancels_held_instances_of_the_old_one(): void
    {
        $definition = $this->approvedRun();
        $instance = $this->start($definition);
        $this->revokeUpdate();
        $this->flush();

        $version = $definition->revise($this->dunning(['params' => [['name' => 'stichtag', 'type' => 'date', 'default' => 'today()'], ['name' => 'gebuehr', 'type' => 'number', 'default' => '7']]]), $this->admin->id);
        $this->assertInstanceOf(ProcessVersion::class, $version);
        app(ProcessApproval::class)->approve($version, $this->admin);

        $instance->refresh();
        $this->assertSame(ProcessInstance::CANCELLED, $instance->status);
        $this->assertTrue(ProcessStep::query()->where('process_instance_id', $instance->id)->where('error_code', ApprovalHold::REPLACED)->exists());
    }

    public function test_the_runner_checks_the_approval_before_each_piece(): void
    {
        $definition = $this->approvedRun();
        $instance = $this->start($definition);
        // Bestätigt, die Arbeit wartet; dann verliert die Person das Recht, ohne dass die Prüfung schon lief.
        app(ProcessService::class)->confirm($instance, [], $this->admin);
        $this->revokeUpdate();

        $instance = $this->drive($instance);

        $this->assertSame([ProcessInstance::PAUSED, 'approver_rights'], [$instance->status, $instance->approval_hold]);
        $this->assertFalse($definition->refresh()->is_active);
        $this->assertSame(0, (int) $this->value('R-1', 'mahnstufe'));

        try {
            app(ProcessService::class)->resume($instance, $this->admin);
            $this->fail('Fortgesetzt trotz Halt');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.approval_hold', $e->errorCode);
        }
    }

    public function test_a_deactivated_or_deleted_account_invalidates_its_approvals(): void
    {
        $definition = $this->approvedRun();

        $this->approver->update(['is_active' => false]);
        $this->flush();

        $this->assertSame('approver_inactive', $definition->refresh()->approval_problem);
    }

    public function test_a_deleted_role_invalidates_the_approvals_of_its_members(): void
    {
        $definition = $this->approvedRun();

        Role::query()->where('name', 'Buchhaltung')->sole()->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flush();

        $this->assertSame('approver_rights', $definition->refresh()->approval_problem);
    }

    public function test_a_removed_role_invalidates_the_approvals_of_the_person(): void
    {
        $definition = $this->approvedRun();

        $this->approver->removeRole('Buchhaltung');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flush();

        $this->assertSame('approver_rights', $definition->refresh()->approval_problem);
    }

    public function test_a_deactivated_app_invalidates_approvals_through_its_roles(): void
    {
        $definition = $this->approvedRun();

        App::query()->whereKey($definition->app_id)->sole()->update(['is_active' => false]);
        $this->flush();

        $this->assertFalse($definition->refresh()->is_active);
    }

    public function test_a_deactivated_field_invalidates_the_runs_that_use_it(): void
    {
        $definition = $this->define($this->dunning());

        $this->service()->updateField($this->table()->fields()->where('name', 'gemahnt_am')->sole(), ['is_active' => false]);
        $this->flush();

        $this->assertSame('invalid_definition', $definition->refresh()->approval_problem);
    }

    public function test_a_change_that_keeps_the_rights_changes_nothing(): void
    {
        $definition = $this->approvedRun();

        Role::query()->where('name', 'Buchhaltung')->sole()->revokePermissionTo(self::dataRights('view'));
        Role::query()->where('name', 'Buchhaltung')->sole()->givePermissionTo(self::dataRights('view'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->assertSame([], $this->flush());
        $this->assertTrue($definition->refresh()->is_active);
        $this->assertSame(0, $this->admin->notifications()->count());
    }

    public function test_a_rule_is_switched_off_and_protocolled(): void
    {
        $approver = $this->person([self::manage(), 'data.anmeldungen.view', 'data.anmeldungen.update'], 'Sekretariat');
        $rule = $this->defineRule($this->rule('bestaetigen', ['events' => ['updated'], 'when' => "status = 'bestaetigt'"], [
            ['id' => 'datum', 'block' => 'set', 'values' => ['bemerkung' => "'bestätigt'"]],
        ]), approver: $approver);
        $this->assertTrue($rule->is_active);

        Role::query()->where('name', 'Sekretariat')->sole()->revokePermissionTo('data.anmeldungen.update');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flush();

        $this->assertSame('approver_rights', $rule->refresh()->approval_problem);
        $run = RuleRun::query()->where('process_definition_id', $rule->id)->sole();
        $this->assertSame([RuleRun::INVALIDATED, RuleRun::APPROVAL, 'processes.approval.approver_rights', 'anmeldungen'], [$run->outcome, $run->trigger, $run->message, $run->table]);
    }

    public function test_personal_definitions_have_no_approval_and_stay_untouched(): void
    {
        $definition = $this->define($this->dunning(['key' => 'eigener']), approve: false);
        $version = $definition->latestVersion();
        $version->update(['approved_by' => $this->approver->id, 'approved_at' => now()]);
        $definition->update(['owner_id' => $this->approver->id, 'current_version' => $version->version, 'is_active' => true]);

        $this->revokeUpdate();
        $this->flush();

        $this->assertTrue($definition->refresh()->is_active);
        $this->assertNull($definition->approval_problem);
    }

    public function test_the_role_form_saves_permissions_past_spatie_and_still_triggers_the_check(): void
    {
        $definition = $this->approvedRun();
        $role = Role::query()->where('name', 'Buchhaltung')->sole();

        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->fillForm(['data_permissions' => ['rechnungen' => ['view']]])
            ->call('save')
            ->assertHasNoFormErrors();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flush();

        $this->assertSame('approver_rights', $definition->refresh()->approval_problem);
    }

    public function test_the_user_form_saves_roles_past_spatie_and_still_triggers_the_check(): void
    {
        $definition = $this->approvedRun();

        Livewire::test(EditUser::class, ['record' => $this->approver->getRouteKey()])
            ->fillForm(['roles' => []])
            ->call('save')
            ->assertHasNoFormErrors();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flush();

        $this->assertSame('approver_rights', $definition->refresh()->approval_problem);
    }

    public function test_the_hint_says_when_the_reason_no_longer_applies_but_the_run_stays_inactive(): void
    {
        $definition = $this->approvedRun();
        $this->revokeUpdate();
        $this->flush();
        $this->actingAs($this->admin);
        $resolved = __('processes.ui.approval_invalid.resolved', ['action' => 'Version 1 neu freigeben']);

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->assertSee(__('processes.ui.approval_invalid.text'))
            ->assertDontSee($resolved);

        // Das Recht ist zurück: Die Freigabe wäre wieder gültig, abgeschaltet bleibt der Lauf bis zur neuen Freigabe.
        Role::query()->where('name', 'Buchhaltung')->sole()->givePermissionTo(self::dataRights('update'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->flush();

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->assertSee($resolved)
            ->assertDontSee(__('processes.ui.approval_invalid.text'));
        $this->assertSame([false, 'approver_rights'], [$definition->refresh()->is_active, $definition->approval_problem]);
    }

    public function test_an_invalid_approval_offers_to_approve_the_same_version_again_beside_a_newer_draft(): void
    {
        $definition = $this->approvedRun();
        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])->assertActionHidden('approve_again');

        $definition->revise($this->dunning(['params' => [['name' => 'stichtag', 'type' => 'date', 'default' => 'today()'], ['name' => 'gebuehr', 'type' => 'number', 'default' => '7']]]), $this->admin->id);
        $this->revokeUpdate();
        $this->flush();
        $this->actingAs($this->admin);

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionVisible('approve_again')
            ->assertActionHasLabel('approve_again', 'Version 1 neu freigeben')
            ->assertActionVisible('approve')
            ->assertActionHasLabel('approve', 'Version 2 freigeben')
            ->callAction('approve_again');

        $definition->refresh();
        $this->assertSame([true, null, 1], [$definition->is_active, $definition->approval_problem, $definition->current_version]);
        $this->assertFalse($definition->latestVersion()->isApproved());
    }
}
