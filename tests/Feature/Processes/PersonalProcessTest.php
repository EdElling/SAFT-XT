<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Pages\ViewProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\Activity;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessUndo;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/**
 * Persönliche Läufe (B-142 P1b.1, ARCHITECTURE Nr. 51): Recht *Eigene Automatisierungen*, keine Freigabe, aber Grenze und
 * Mitteilungen nur an die Startende; Start, Ändern und Rücknahme nur die Eigentümerin, mit ihren Rechten und
 * Zeilenrechten; wer die Läufe der App verwaltet, sieht, bricht ab, schaltet ab und kopiert (Entscheide 5 und 6).
 */
class PersonalProcessTest extends ProcessTestCase
{
    public function test_the_owner_saves_and_starts_without_approval(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);

        $this->assertTrue($definition->isPersonal());
        $this->assertSame(1, $definition->current_version);
        $this->assertNull($definition->currentVersion()?->approved_at);

        $instance = $this->confirm($this->start($definition, ['stichtag' => '2026-12-06'], $owner), [], $owner);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_a_personal_version_needs_a_limit_and_notifies_only_the_starter(): void
    {
        $validator = app(ProcessValidator::class);
        $appId = (int) $this->table()->app_id;

        $codes = static fn (array $document): array => array_column($validator->validate($document, $appId, personal: true)->errors, 'code');

        $this->assertContains('processes.personal_limit', $codes($this->document(['limits' => []])));
        $document = $this->document();
        $document['steps'][2]['do'][1]['then'][0]['to'] = ['user' => 'admin@example.com'];
        $this->assertContains('processes.personal_notify', $codes($document));
        $this->assertSame([], $codes($this->document()));

        // Eine ungültige Fassung bleibt Entwurf, die bisherige gilt weiter.
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $this->assertFalse(app(PersonalProcesses::class)->save($definition, $this->document(['limits' => []]), $owner));
        $this->assertSame([1, 2], [$definition->refresh()->current_version, $definition->latestVersion()?->version]);
    }

    public function test_without_the_right_for_own_automations_no_personal_run(): void
    {
        $user = $this->person(self::dataRights('view', 'update'));

        $this->assertFalse($user->can('createPersonal', ProcessDefinition::class));
        $this->expectException(AuthorizationException::class);
        app(PersonalProcesses::class)->create($user, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $this->document());
    }

    public function test_only_the_owner_starts_edits_and_undoes_managers_see_cancel_and_deactivate(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $manager = User::factory()->create()->assignRole(
            Role::query()->create(['name' => 'Leitung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id])->givePermissionTo(self::manage()),
        );

        foreach ([$manager, $this->admin] as $other) {
            $this->assertTrue($other->can('view', $definition));
            $this->assertFalse($other->can('start', $definition));
            $this->assertFalse($other->can('update', $definition));
        }
        $this->assertTrue($owner->can('update', $definition));

        try {
            app(ProcessService::class)->start($definition, [], $manager);
            $this->fail('Wer verwaltet, startet keinen persönlichen Lauf.');
        } catch (AuthorizationException) {
        }

        // Abbrechen: wer verwaltet darf, die Eigentümerin erfährt es; bestätigen darf nur sie.
        $instance = $this->start($definition, ['stichtag' => '2026-12-06'], $owner);
        $this->assertFalse($manager->can('update', $instance));
        $this->assertTrue($manager->can('cancel', $instance));
        app(ProcessService::class)->cancel($instance, $manager);
        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $titles = static fn (): array => $owner->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
        $this->assertContains(__('processes.notifications.personal_cancelled', ['name' => $definition->displayName()]), $titles());

        // Rücknahme nur die Eigentümerin.
        $done = $this->confirm($this->start($definition, ['stichtag' => '2026-12-06'], $owner), [], $owner);
        $this->assertSame('not_allowed', (new ProcessUndo($done))->problem($manager));
        $this->assertNull((new ProcessUndo($done))->problem($owner));

        // Abschalten: wer verwaltet darf, die Eigentümerin erfährt es.
        app(ProcessService::class)->deactivate($definition, $manager);
        $this->assertFalse($definition->refresh()->is_active);
        $this->assertContains(__('processes.notifications.personal_deactivated', ['name' => $definition->displayName()]), $titles());
        $this->assertFalse($manager->can('deactivate', $this->define($this->dunning(['key' => 'fuer_alle']))));
    }

    public function test_without_the_right_the_owner_no_longer_starts(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $owner->roles()->sole()->revokePermissionTo(ProcessPermissions::OWN);
        $owner->refresh();

        $this->assertFalse($owner->can('start', $definition));
        $this->assertTrue($owner->can('view', $definition));
    }

    /** Der Lauf liest und schreibt mit den Zeilenrechten der Eigentümerin (Nr. 51), die Rücknahme ebenso. */
    #[CoversReadSite('app/Processes/ProcessRunner.php')]
    #[CoversReadSite('app/Processes/ProcessUndo.php')]
    public function test_the_run_and_its_undo_act_with_the_row_access_of_the_owner(): void
    {
        $owner = $this->owner();
        $role = Role::query()->where('name', 'Buchhaltung')->sole();
        // Die Eigentümerin sieht nur Rechnungen ab Mahnstufe 2: R-2 (2) und R-5 (3), nicht R-1 (0).
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 2', $this->table())]);
        $definition = $this->personal($owner);

        $instance = $this->confirm($this->start($definition, ['stichtag' => '2026-12-06'], $owner), [], $owner);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([0, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        $this->actingAs($owner);
        $item = app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $owner, $instance->app_id);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    /** Ohne Definition weiss SAFT nicht mehr, dass der Lauf persönlich war: Die Rücknahme bleibt bei den Zeilenrechten. */
    #[CoversReadSite('app/Processes/ProcessUndo.php')]
    public function test_the_undo_keeps_the_row_access_after_the_definition_is_deleted(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $instance = $this->confirm($this->start($definition, ['stichtag' => '2026-12-06'], $owner), [], $owner);
        $this->assertSame([1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        // Seither sieht die Eigentümerin nur noch Rechnungen ab Mahnstufe 2.
        $role = Role::query()->where('name', 'Buchhaltung')->sole();
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 2', $this->table())]);
        $definition->delete();
        $instance->refresh();
        $this->assertNull($instance->process_definition);

        $this->actingAs($owner);
        app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $owner, $instance->app_id);

        $this->assertSame([1, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_a_manager_copies_a_personal_run_as_a_draft_for_everyone(): void
    {
        $definition = $this->personal($this->owner());

        $copy = app(PersonalProcesses::class)->copy($definition, $this->admin, personal: false);

        $this->assertNull($copy->owner_id);
        $this->assertFalse($copy->is_active);
        $this->assertNull($copy->current_version);
        $this->assertSame('Kopie von Mahnen', $copy->getTranslation('name', 'de'));
        $this->assertSame($definition->currentVersion()?->document()['steps'], $copy->latestVersion()?->document()['steps']);

        $logged = Activity::query()->where('subject_type', $copy->getMorphClass())->where('subject_id', $copy->id)->where('event', 'copied')->sole();
        $from = (array) $logged->properties['copied_from'];
        ksort($from);
        $this->assertSame(['key' => $definition->key, 'owner_id' => $definition->owner_id, 'uuid' => $definition->uuid, 'version' => 1], $from);
    }

    public function test_a_manager_with_own_automations_copies_as_a_personal_run_an_owner_only_her_own(): void
    {
        $manager = $this->person([self::manage(), ProcessPermissions::OWN, ...self::dataRights('view', 'update')], 'Leitung');
        $shared = $this->define($this->document(['effect' => $this->dunning()['effect']]));

        $copy = app(PersonalProcesses::class)->copy($shared, $manager, personal: true);
        $this->assertSame([$manager->id, 1], [$copy->owner_id, $copy->current_version]);

        $owner = $this->owner();
        $own = app(PersonalProcesses::class)->copy($this->personal($owner), $owner, personal: true);
        $this->assertSame($owner->id, $own->owner_id);

        $this->expectException(AuthorizationException::class);
        app(PersonalProcesses::class)->copy($shared, $owner, personal: true);
    }

    public function test_an_inactive_personal_run_does_not_start(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $definition->update(['is_active' => false]);

        $this->expectException(BusinessRuleException::class);
        app(ProcessService::class)->start($definition, [], $owner);
    }

    public function test_the_pages_offer_personal_runs_by_right(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        Livewire::test(ListProcessDefinitions::class)
            ->assertActionVisible('create_personal')
            ->assertActionHidden('create');

        Livewire::withQueryParams(['personal' => 1])->test(CreateProcessDefinition::class)
            ->fillForm([
                'app_id' => $this->table()->app_id,
                'name' => ['de' => 'Meine Mahnungen'],
                'document' => ProcessDefinitionForm::encode($this->document()),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('owner_id', $owner->id)->sole();
        $this->assertSame(['meine_mahnungen', 1], [$definition->key, $definition->current_version]);
        $definition->update(['is_active' => true]);

        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionVisible('copy')
            ->assertActionVisible('deactivate');

        $this->actingAs($this->admin);
        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionHidden('start')
            ->assertActionHidden('edit')
            ->assertActionVisible('copy')
            ->assertActionVisible('deactivate');
    }

    /** Person mit *Eigene Automatisierungen* und Lesen/Ändern der Rechnungen. */
    private function owner(): User
    {
        return $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')]);
    }

    private function personal(User $owner): ProcessDefinition
    {
        $definition = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Mahnen'], null, $this->document());
        $definition->update(['is_active' => true]);

        return $definition->refresh();
    }

    /**
     * Mahnlauf als persönlicher Lauf: ohne Wirkung, mit Grenze.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function document(array $overrides = []): array
    {
        $document = $this->dunning(['limits' => ['max_records' => 100], ...$overrides]);

        if (! array_key_exists('effect', $overrides)) {
            unset($document['effect']);
        }

        return $document;
    }
}
