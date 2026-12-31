<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Filament\Resources\Rules\Pages\CreateRule;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\ProcessValidator;
use App\Processes\Rules\PersonalRuleNotifier;
use App\Processes\Rules\PersonalRules;
use App\Processes\Rules\RuleRegistry;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/** Persönliche Benachrichtigung (B-142 P2.4, RULES.md §4.1, ARCHITECTURE Nr. 51, 82). */
#[CoversReadSite('app/Processes/Rules/PersonalRuleNotifier.php')]
final class PersonalRuleTest extends RuleTestCase
{
    private Role $role;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->role = Role::query()->create(['name' => 'sekretariat', 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $this->role->givePermissionTo(['processes.own', 'data.anmeldungen.view', 'data.anmeldungen.update']);
        $this->owner = User::factory()->create(['current_app_id' => $this->rulesTable()->app_id]);
        $this->owner->assignRole($this->role);
    }

    /** @return array<string, mixed> */
    private function document(string $when = "status = 'bestaetigt'", array $events = ['created', 'updated'], ?array $to = null, mixed $title = 'Bestätigt: {{name}}'): array
    {
        return [
            'format' => 'saft-process/1', 'kind' => 'rule',
            'trigger' => ['on' => 'record', 'table' => 'anmeldungen', 'events' => $events, 'when' => $when],
            'phase' => 'after', 'effect' => [],
            'steps' => [['id' => 'mich', 'block' => 'command', 'command' => 'notify', 'to' => $to ?? ['owner' => true], 'title' => $title]],
        ];
    }

    private function create(?array $document = null): ProcessDefinition
    {
        return app(PersonalRules::class)->create($this->owner, (int) $this->rulesTable()->app_id, ['de' => 'Bestätigte Anmeldungen'], $document ?? $this->document());
    }

    private function enrol(string $name, string $status = 'bestaetigt'): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => $name, 'kurs' => $this->course, 'status' => $status]);
    }

    /** @return list<string> */
    private function titles(): array
    {
        return DatabaseNotification::query()->where('notifiable_id', $this->owner->id)->orderBy('created_at')->orderBy('id')->get()
            ->map(static fn (DatabaseNotification $n): string => (string) ($n->data['title'] ?? ''))->all();
    }

    /** @return list<string> */
    private function codes(array $document): array
    {
        return array_column(app(ProcessValidator::class)->validate($document, (int) $this->rulesTable()->app_id, personal: true)->toArray()['errors'], 'code');
    }

    public function test_the_owner_creates_it_on_the_page_and_it_notifies_at_once(): void
    {
        $this->actingAs($this->owner);

        // Die App ist vorbelegt, auch ohne *Prozesse: verwalten* (nur eine Auswahl auf `app_id`).
        Livewire::withQueryParams(['personal' => 1])->test(CreateRule::class)
            ->assertSet('data.app_id', (int) $this->rulesTable()->app_id)
            // Gilt nach dem Speichern: Der Schalter steht an und lässt sich bedienen (Abnahme 0.19, B1).
            ->assertSet('data.is_active', true)
            ->assertFormFieldIsEnabled('is_active')
            ->fillForm(['name' => ['de' => 'Bestätigte Anmeldungen']])
            ->set('data.rule.table', 'anmeldungen')
            ->set('data.rule.when', "status = 'bestaetigt'")
            ->set('data.rule.steps.b0.title.de', 'Bestätigt: {{name}}')
            ->call('create')
            ->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('owner_id', $this->owner->id)->sole();
        $this->assertTrue($definition->isPersonal());
        $this->assertNotNull($definition->current_version, 'Persönliches gilt ohne Freigabe.');
        $this->assertSame([], $definition->currentVersion()?->document()['effect']);

        $this->actingAs(User::factory()->create());
        $this->enrol('Anna');
        $this->assertSame(['Bestätigt: Anna'], $this->titles());
    }

    public function test_switched_off_on_creation_it_stays_off(): void
    {
        $this->actingAs($this->owner);

        Livewire::withQueryParams(['personal' => 1])->test(CreateRule::class)
            ->fillForm(['name' => ['de' => 'Später'], 'is_active' => false])
            ->set('data.rule.table', 'anmeldungen')
            ->set('data.rule.when', "status = 'bestaetigt'")
            ->set('data.rule.steps.b0.title.de', 'Bestätigt: {{name}}')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertFalse(ProcessDefinition::query()->where('owner_id', $this->owner->id)->sole()->is_active);

        $this->actingAs(User::factory()->create());
        $this->enrol('Anna');
        $this->assertSame([], $this->titles());
    }

    public function test_validator_allows_only_notify_me_on_own_fields(): void
    {
        $this->assertSame([], $this->codes($this->document()));
        $this->assertContains('rules.personal_events', $this->codes($this->document(events: ['deleted'])));
        $this->assertContains('rules.personal_to', $this->codes($this->document(to: ['starter' => true])));
        $this->assertContains('rules.personal_reads', $this->codes($this->document('kurs.plaetze > 1')));
        $this->assertContains('rules.personal_reads', $this->codes($this->document(title: '{{kurs.titel}}')));
        $this->assertContains('rules.owner_personal', array_column(app(ProcessValidator::class)->validate($this->document(), (int) $this->rulesTable()->app_id)->toArray()['errors'], 'code'));
    }

    public function test_it_is_effective_on_saving_and_notifies_the_owner_with_a_path_link(): void
    {
        $rule = $this->create();
        $this->assertNotNull($rule->current_version);
        $this->assertSame($this->rulesTable()->id, $rule->custom_table_id);

        $this->enrol('Neu', 'neu');
        $anna = $this->enrol('Anna');

        $notification = DatabaseNotification::query()->where('notifiable_id', $this->owner->id)->sole();
        $this->assertSame('Bestätigt: Anna', $notification->data['title']);
        $this->assertStringStartsWith('/', (string) $notification->data['actions'][0]['url']);
        $this->assertStringContainsString('/data/anmeldungen?sel=', (string) $notification->data['actions'][0]['url']);
        $this->assertNotNull($anna->id);
    }

    public function test_own_changes_and_invisible_records_are_not_reported(): void
    {
        $this->create();
        RowRestriction::query()->create(['role_id' => $this->role->id, 'custom_table_id' => $this->rulesTable()->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("name <> 'Geheim'", $this->rulesTable())]);

        $this->enrol('Geheim');
        $this->actingAs($this->owner);
        $this->enrol('Selbst');

        $this->assertSame([], $this->titles());
    }

    public function test_it_rests_without_the_right_and_goes_with_the_account(): void
    {
        $rule = $this->create();
        $this->role->revokePermissionTo('processes.own');
        $this->owner = $this->owner->fresh();

        $this->assertSame(PersonalRules::RIGHT, PersonalRules::dormant($rule->fresh()));
        $this->enrol('Anna');
        $this->assertSame([], $this->titles());

        $this->role->givePermissionTo('processes.own');
        $this->owner->fresh()->delete();
        $this->assertSame(PersonalRules::INACTIVE, PersonalRules::dormant($rule->fresh()));
        $this->enrol('Berta');
        $this->assertSame([], $this->titles(), 'Im Papierkorb ruht sie (B-308).');

        User::withTrashed()->findOrFail($this->owner->id)->restore();
        app(RuleRegistry::class)->flush();
        $this->enrol('Carla');
        $this->assertSame(['Bestätigt: Carla'], $this->titles());

        User::query()->findOrFail($this->owner->id)->forceDelete();
        $this->assertNull(ProcessDefinition::query()->find($rule->id));
    }

    public function test_many_hits_end_in_one_summary(): void
    {
        $this->create();

        for ($i = 1; $i <= PersonalRuleNotifier::MAX_SINGLE + 3; $i++) {
            $this->enrol('Person '.$i);
        }

        $titles = $this->titles();
        $this->assertCount(PersonalRuleNotifier::MAX_SINGLE + 1, $titles);
        $this->assertContains('Bestätigt: Person 1', $titles);
        $this->assertNotContains('Bestätigt: Person '.(PersonalRuleNotifier::MAX_SINGLE + 1), $titles);
        $this->assertCount(1, array_filter($titles, static fn (string $t): bool => str_contains($t, 'Bestätigte Anmeldungen')));
    }
}
