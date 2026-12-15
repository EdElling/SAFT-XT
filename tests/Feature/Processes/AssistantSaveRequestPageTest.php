<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\Pages\ViewProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessInstances\Actions\SaveForMeAction;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * Oberfläche von „für mich speichern“ und dem Antrag „für alle“ (B-051 P6a.1b Teil 3, Nr. 65, 66): Aktion auf der
 * Instanzseite mit Grenze, Vorschau und Antrag, Hinweis „Gespeichert als“, Aktionen zum Antrag auf der Seite des Laufs
 * für Eigentümerin und Verwaltung, Filter „Offene Anträge“.
 */
class AssistantSaveRequestPageTest extends ProcessTestCase
{
    public function test_the_owner_saves_a_run_from_its_page_with_limit_preview_and_request(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        $user = $this->owner();
        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user), $user));

        $page = Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])
            ->assertActionVisible(TestAction::make(SaveForMeAction::NAME))
            ->mountAction(TestAction::make(SaveForMeAction::NAME))
            ->assertSchemaStateSet(['name' => 'Mahnen', 'max_records' => 3, 'preview' => true, 'request' => false])
            ->fillForm(['name' => 'Meine Mahnung', 'max_records' => 7, 'preview' => true, 'request' => true, 'note' => 'Für alle nützlich'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $definition = ProcessDefinition::query()->where('source_instance_id', $instance->id)->sole();
        $page->assertRedirect(ProcessDefinitionResource::getUrl('edit', ['record' => $definition]));
        $this->assertSame(['Meine Mahnung', $user->id, ProcessDefinition::REQUEST_OPEN, 'Für alle nützlich'], [$definition->displayName(), $definition->owner_id, $definition->request_status, $definition->request_note]);
        $this->assertSame(['max_records' => 7], $definition->currentVersion()?->document()['limits']);
        $this->assertSame(1, $manager->notifications()->count());

        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])->assertSee('Meine Mahnung');
    }

    public function test_the_owner_turns_a_suggested_fixed_value_into_a_parameter_with_label_and_default(): void
    {
        $user = $this->owner();
        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user), $user));
        $rows = [
            ['name' => 'status', 'title' => 'Status · Text', 'places' => "Auswahl: status = 'offen'", 'chosen' => false, 'label' => 'Status', 'default' => "'offen'"],
            ['name' => 'mahnstufe', 'title' => 'Mahnstufe · Zahl', 'places' => 'Auswahl: mahnstufe < 3', 'chosen' => false, 'label' => 'Mahnstufe', 'default' => '3'],
        ];

        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])
            ->mountAction(TestAction::make(SaveForMeAction::NAME))
            ->assertSchemaStateSet(function (array $state) use ($rows): array {
                $this->assertSame($rows, array_values((array) $state['params']));

                return [];
            })
            ->fillForm(['name' => 'Mahnen bis Stufe', 'params' => [$rows[0], [...$rows[1], 'chosen' => true, 'label' => 'Bis Stufe', 'default' => '2']]])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $definition = ProcessDefinition::query()->where('source_instance_id', $instance->id)->sole();
        $document = $definition->currentVersion()?->document() ?? [];
        $this->assertSame("status = 'offen' and mahnstufe < param(mahnstufe)", $document['steps'][0]['where']);
        $this->assertSame([['name' => 'mahnstufe', 'type' => 'number', 'label' => ['de' => 'Bis Stufe'], 'default' => '2', 'required' => true]], $document['params']);

        $definition->update(['is_active' => true]);
        $this->assertEquals(['mahnstufe' => 2], (array) $this->start($definition, [], $user)->params);
    }

    public function test_save_is_offered_only_to_the_owner_with_own_automations(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user);

        $this->actingAs($this->person([...self::dataRights('view', 'update'), 'assistant.data'], 'Ohne'));
        $this->assertFalse(SaveForMeAction::allowed($instance, auth()->user()));

        $this->actingAs($this->person([self::manage(), ProcessPermissions::OWN], 'Verwaltung'));
        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])->assertActionHidden(TestAction::make(SaveForMeAction::NAME));

        $instance->update(['status' => ProcessInstance::REPLACED]);
        $this->assertFalse(SaveForMeAction::allowed($instance, $user));
    }

    public function test_owner_requests_and_withdraws_and_the_manager_accepts_or_declines_on_the_page(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        [$user, $definition] = $this->saved();

        $this->actingAs($user);
        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionHidden(TestAction::make('request_accept'))
            ->callAction(TestAction::make('request'), ['note' => 'Bitte'])
            ->assertHasNoActionErrors();
        $this->assertTrue($definition->refresh()->hasOpenRequest());

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionHidden(TestAction::make('request'))
            ->callAction(TestAction::make('request_withdraw'));
        $this->assertSame(ProcessDefinition::REQUEST_WITHDRAWN, $definition->refresh()->request_status);
        app(ProcessRequests::class)->request($definition, $user, null);

        $this->actingAs($manager);
        Livewire::test(ListProcessDefinitions::class)
            ->filterTable('requests')
            ->assertCanSeeTableRecords([$definition])
            ->assertSee(__('processes.ui.request.open_badge'));

        Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])
            ->assertActionHidden(TestAction::make('request'))
            ->assertSee(__('processes.ui.request.states.open'))
            ->callAction(TestAction::make('request_decline'), ['reply' => ''])
            ->assertHasActionErrors(['reply' => 'required']);

        $page = Livewire::test(ViewProcessDefinition::class, ['record' => $definition->uuid])->callAction(TestAction::make('request_accept'));
        $copy = ProcessDefinition::query()->whereKey($definition->refresh()->request_result_id)->sole();
        $page->assertRedirect(ProcessDefinitionResource::getUrl('edit', ['record' => $copy]));
        $this->assertNull($copy->owner_id);
        // Die Kopie für alle trägt die aus den Schritten abgeleitete Wirkung und ist damit ohne Prüffehler (B-051 P6b.2b).
        $document = $copy->latestVersion()?->document() ?? [];
        $this->assertEquals([['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']], $document['effect']);
        $this->assertSame([], app(ProcessValidator::class)->validate($document, $copy->app_id)->errors);
        $this->assertNull($copy->current_version, 'Freigegeben ist damit nichts.');
    }

    private function owner(): User
    {
        return $this->person([...self::dataRights('view', 'update'), 'assistant.data', ProcessPermissions::OWN], 'Sekretariat');
    }

    /** @return array{User, ProcessDefinition} */
    private function saved(): array
    {
        $user = $this->owner();

        return [$user, app(PersonalProcesses::class)->fromInstance($this->propose($user), $user, ['de' => 'Meine Mahnung'], null, 3, true)];
    }

    private function propose(User $user): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Mahnen'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "status = 'offen' and mahnstufe < 3"],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
                ]],
            ],
        ]);
    }
}
