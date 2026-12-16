<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Apps\Definition\DefinitionAutomations;
use App\DynamicData\DataPermissions;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Pages\CreateRule;
use App\Filament\Resources\Rules\Pages\EditRule;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use App\Processes\FixedRecipients;
use App\Processes\ProcessApproval;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleDocumentForm;
use App\Processes\Rules\RuleSummary;
use Livewire\Livewire;

/**
 * Empfänger „bestimmte Personen“ (`to.users`, B-262): Prüfung (Form als Fehler, weggefallene Personen als Hinweis),
 * Versand nur an aktive Mitglieder mit Sicht auf die Tabelle, Freigabe bleibt gültig, Namen in der Zusammenfassung,
 * Mehrfachauswahl im Formular, App-Paket ohne Personen.
 */
final class FixedRecipientsTest extends RuleTestCase
{
    private User $anna;

    private User $ben;

    protected function setUp(): void
    {
        parent::setUp();

        $this->anna = $this->member('Anna Muster', [DataPermissions::name('anmeldungen', 'view'), ...self::dataRights('view')]);
        $this->ben = $this->member('Ben Beispiel', [DataPermissions::name('anmeldungen', 'view'), ...self::dataRights('view')]);
    }

    /** @param  list<string>  $permissions */
    private function member(string $name, array $permissions): User
    {
        $role = Role::query()->create(['name' => 'Rolle '.$name, 'guard_name' => 'web', 'app_id' => $this->rulesTable()->app_id]);
        $role->givePermissionTo($permissions);

        return User::factory()->create(['name' => $name])->assignRole($role);
    }

    /**
     * @param  array<string, mixed>  $to
     * @return array<string, mixed>
     */
    private function notifyRule(array $to, string $command = 'notify'): array
    {
        $titleKey = $command === 'mail' ? 'subject' : 'title';

        return $this->rule('melden', ['events' => ['created']], [
            ['id' => 'info', 'block' => 'command', 'command' => $command, 'to' => $to, $titleKey => ['de' => 'Neue Anmeldung {{name}}']],
        ], phase: 'after');
    }

    private function enrol(): DynamicRecord
    {
        return $this->writer()->create($this->rulesTable(), ['name' => 'Zoe', 'kurs' => $this->course, 'status' => 'neu']);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($n): string => (string) ($n->data['title'] ?? ''))->all();
    }

    public function test_a_rule_notifies_the_chosen_people_and_skips_those_who_dropped_out(): void
    {
        $inactive = $this->member('Ines Inaktiv', [DataPermissions::name('anmeldungen', 'view')]);
        $noTable = $this->member('Nora Ohnetabelle', []);
        $stranger = User::factory()->create(['name' => 'Sven Fremd']);
        $definition = $this->defineRule($this->notifyRule(['role' => 'Rolle Ben Beispiel', 'users' => [$this->anna->id, $inactive->id, $noTable->id, $stranger->id]]));
        $inactive->update(['is_active' => false]);

        $result = app(ProcessValidator::class)->validate($definition->currentVersion()->document(), (int) $this->rulesTable()->app_id);
        $this->assertSame([], $result->errors);
        $warning = collect($result->warnings)->firstWhere('code', 'processes.recipient_gone');
        $this->assertSame('steps[0].to.users', $warning['path'] ?? null);
        $this->assertSame(__('processes.validation.recipient_gone', ['people' => 'Ines Inaktiv, Nora Ohnetabelle, Sven Fremd']), $warning['message']);
        // Eine weggefallene Person ist kein Fehler: Die Freigabe bleibt gültig (Nr. 83), die Regel läuft weiter.
        $this->assertNull(app(ProcessApproval::class)->problem($definition->currentVersion()));

        $this->enrol();

        $this->assertSame(['Neue Anmeldung Zoe'], $this->titles($this->anna));
        $this->assertSame(['Neue Anmeldung Zoe'], $this->titles($this->ben), 'Rolle und Personen zusammen.');
        $this->assertSame([], $this->titles($noTable));
        $this->assertSame([], $this->titles($stranger));
        $this->assertSame([], $this->titles($inactive));
    }

    public function test_the_validator_rejects_a_wrong_form_and_personal_rules_and_assistant_proposals(): void
    {
        $appId = (int) $this->rulesTable()->app_id;
        $codes = fn (mixed $users, string $command = 'notify'): array => array_column(app(ProcessValidator::class)->validate($this->notifyRule(['users' => $users], $command), $appId)->errors, 'code');

        foreach (['x', [], [$this->anna->id, $this->anna->id], ['1'], [0]] as $users) {
            $this->assertContains('processes.users_invalid', $codes($users), json_encode($users));
        }

        $this->assertContains('processes.users_max', $codes(range(1, FixedRecipients::MAX + 1)));
        $this->assertSame([], array_intersect(['processes.mail_to', 'processes.users_invalid'], $codes([$this->anna->id], 'mail')), 'auch bei E-Mails');

        $personal = $this->rule('mich', ['events' => ['created']], [
            ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['owner' => true, 'users' => [$this->anna->id]], 'title' => 'x'],
        ], phase: 'after');
        $this->assertContains('rules.personal_to', array_column(app(ProcessValidator::class)->validate($personal, $appId, personal: true)->errors, 'code'));

        // Läufe: im Schritt für alle erlaubt, im persönlichen Lauf nicht.
        $run = $this->dunning();
        $run['steps'][2]['do'][1]['then'][0]['to'] = ['users' => [$this->anna->id]];
        $this->assertSame([], app(ProcessValidator::class)->validate($run, (int) $this->table()->app_id)->errors);
        $this->assertContains('processes.personal_notify', array_column(app(ProcessValidator::class)->validate($run, (int) $this->table()->app_id, personal: true)->errors, 'code'));
    }

    public function test_a_run_and_a_human_step_reach_the_chosen_people_as_a_pool(): void
    {
        $definition = $this->define($this->dunning(['steps' => [
            ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
            ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['users' => [$this->anna->id, $this->ben->id]], 'title' => ['de' => 'Rechnung {{nummer}}']],
            ]],
        ]]));
        $this->ben->update(['is_active' => false]);

        $this->start($definition);

        $this->assertSame(['Rechnung R-1'], $this->titles($this->anna));
        $this->assertSame([], $this->titles($this->ben));

        $this->ben->update(['is_active' => true]);
        $outsider = User::factory()->create();
        $approval = [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'freigabe', 'trigger' => ['on' => 'manual'],
            'effect' => [],
            'steps' => [['id' => 'ok', 'block' => 'human', 'kind' => 'approve', 'to' => ['users' => [$this->anna->id, $this->ben->id, $outsider->id]], 'title' => ['de' => 'Freigeben']]],
        ];
        $process = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => 'freigabe', 'kind' => 'process', 'name' => ['de' => 'Freigabe']]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $process->id, 'version' => 1, 'definition' => $approval]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        $instance = $this->start($process->refresh(), []);

        $task = $instance->waitingTask();
        $this->assertInstanceOf(HumanTask::class, $task);
        $this->assertEqualsCanonicalizing([$this->anna->id, $this->ben->id], $task->users()->pluck('users.id')->map(static fn (mixed $id): int => (int) $id)->all());
    }

    public function test_the_summaries_name_the_people(): void
    {
        $document = $this->notifyRule(['role' => 'Rolle Ben Beispiel', 'users' => [$this->anna->id, $this->ben->id]]);
        $rule = implode(' ', array_column(app(RuleSummary::class)->lines($document), 'text'));
        $this->assertStringContainsString('Anna Muster, Ben Beispiel', $rule);

        $run = $this->dunning();
        $run['steps'][2]['do'][1]['then'][0]['to'] = ['users' => [$this->ben->id, $this->anna->id]];
        $process = implode(' ', array_column(app(ProcessSummary::class)->lines($run), 'text'));
        $this->assertStringContainsString('Ben Beispiel, Anna Muster', $process);
    }

    public function test_the_form_offers_members_and_writes_the_chosen_people_into_the_json(): void
    {
        $stranger = User::factory()->create(['name' => 'Sven Fremd']);

        // Neu angelegt, ohne vorgefülltes Feld „users“ im Schritt (Lehre aus W1).
        $page = Livewire::test(CreateRule::class)
            ->fillForm(['app_id' => $this->rulesTable()->app_id, 'key' => 'melden', 'name' => ['de' => 'Melden']])
            ->set('data.rule.table', 'anmeldungen')
            ->set('data.rule.events', ['created'])
            ->set('data.rule.phase', 'after')
            ->set('data.rule.steps', ['s' => ['type' => RuleDocumentForm::NOTIFY, 'title' => ['de' => 'Neu']]])
            ->assertFormFieldExists('rule.steps.s.users', function ($field) use ($stranger): bool {
                $options = $field->getOptions();

                return isset($options[$this->anna->id], $options[$this->ben->id]) && ! isset($options[$stranger->id]);
            })
            ->set('data.rule.steps.s.users', [(string) $this->anna->id, (string) $this->ben->id]);

        $document = (array) ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame(['users' => [$this->anna->id, $this->ben->id]], $document['steps'][0]['to']);

        $page->call('create')->assertHasNoFormErrors();
        $this->assertSame([$this->anna->id, $this->ben->id], ProcessDefinition::query()->where('key', 'melden')->sole()->latestVersion()->document()['steps'][0]['to']['users']);

        // Eine weggefallene Person bleibt sichtbar und gekennzeichnet, bis jemand sie entfernt.
        $this->ben->update(['is_active' => false]);
        $rule = $this->defineRule([...$this->notifyRule(['users' => [$this->anna->id, $this->ben->id]]), 'key' => 'melden2']);
        Livewire::test(EditRule::class, ['record' => $rule->uuid])
            ->assertSee(__('processes.ui.person_gone', ['name' => 'Ben Beispiel']));
    }

    public function test_people_do_not_travel_in_the_app_package_and_stay_on_update(): void
    {
        $definition = $this->defineRule($this->notifyRule(['role' => 'Rolle Ben Beispiel', 'users' => [$this->anna->id]]));
        $app = $definition->app;

        $item = DefinitionAutomations::item($definition);
        $this->assertSame(['role' => 'Rolle Ben Beispiel'], $item['document']['steps'][0]['to']);
        $this->assertSame([$definition->displayName()], DefinitionAutomations::withPeople($app));

        // Neues Dokument aus dem Paket (anderer Titel): die Person der Installation bleibt am Block.
        $document = $item['document'];
        $document['steps'][0]['title'] = ['de' => 'Anmeldung {{name}}'];
        app(DefinitionAutomations::class)->update($definition, ['document' => $document], [], $this->admin->id);

        $latest = $definition->refresh()->latestVersion()->document();
        $this->assertSame(['role' => 'Rolle Ben Beispiel', 'users' => [$this->anna->id]], $latest['steps'][0]['to']);
        $this->assertSame(['de' => 'Anmeldung {{name}}'], $latest['steps'][0]['title']);

        // Ein Paket, das Personen nennt, bringt sie nicht mit.
        $created = app(DefinitionAutomations::class)->create($app, [...$item, 'key' => fake()->uuid(), 'name' => 'kopie', 'document' => [...$document, 'steps' => [[...$document['steps'][0], 'to' => ['users' => [$this->ben->id]]]]]], [], $this->admin->id);
        $this->assertSame([], $created->latestVersion()->document()['steps'][0]['to']);
    }
}
