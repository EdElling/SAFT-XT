<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\ProcessInstances\Pages\ListAssistantRuns;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Navigation\MenuNavigationBuilder;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use Filament\Actions\Action;
use Filament\Actions\Testing\TestAction;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

/**
 * Oberfläche „Läufe“ (B-142 P1a.2 Teil 2): Anlegen und Ändern mit Versionen, Prüfergebnis, Freigeben mit deklarierter
 * Wirkung, Liste und Startdialog nach Recht, Rechte im Rollenformular.
 */
class ProcessDefinitionResourceTest extends ProcessTestCase
{
    public function test_creating_a_run_stores_version_one_and_the_run_permission(): void
    {
        Livewire::test(CreateProcessDefinition::class)
            ->fillForm([
                'app_id' => $this->table()->app_id,
                'key' => 'mahnlauf',
                'name' => ['de' => 'Mahnlauf'],
                'document' => ProcessDefinitionForm::encode($this->dunning(['key' => 'anders'])),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('key', 'mahnlauf')->sole();
        $this->assertFalse($definition->is_active);
        $this->assertNull($definition->current_version);
        $this->assertSame([1], $definition->versions()->pluck('version')->all());
        $this->assertSame('mahnlauf', $definition->latestVersion()?->document()['key'], 'Der Schlüssel im JSON folgt dem der Definition.');
        $this->assertTrue(Permission::query()->where('name', 'processes.run.mahnlauf')->exists());
    }

    public function test_invalid_json_is_not_saved(): void
    {
        $definition = $this->define($this->dunning());

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->fillForm(['document' => '{"format": '])
            ->call('save')
            ->assertHasFormErrors(['document']);

        $this->assertSame(1, $definition->versions()->count());
    }

    public function test_a_changed_json_becomes_a_new_version_and_the_approved_one_stays(): void
    {
        $definition = $this->define($this->dunning());
        $approved = $definition->currentVersion()?->document();

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->fillForm(['document' => ProcessDefinitionForm::encode($this->dunning(['limits' => ['max_records' => 10]]))])
            ->call('save')
            ->assertHasNoFormErrors();

        $definition->refresh();
        $this->assertSame([1, 2], $definition->versions()->pluck('version')->all());
        $this->assertSame(1, $definition->current_version, 'Gestartet wird weiter mit der freigegebenen Version.');
        $this->assertSame($approved, $definition->currentVersion()?->document());
        $this->assertFalse($definition->latestVersion()?->isApproved());

        // Dieselbe Definition mit anderer Reihenfolge der Schlüssel ist keine Änderung.
        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->fillForm(['document' => ProcessDefinitionForm::encode(array_reverse($this->dunning(['limits' => ['max_records' => 10]]), true))])
            ->call('save');

        $this->assertSame(2, $definition->versions()->count());
    }

    public function test_the_check_lists_errors_and_warnings_with_their_path(): void
    {
        $definition = $this->define($this->dunning());

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->fillForm(['document' => ProcessDefinitionForm::encode($this->dunning(['unbekannt' => 1, 'effect' => [...$this->dunning()['effect'], ['command' => 'record.delete', 'table' => 'rechnungen']]]))])
            ->assertSeeHtml('data-check-error data-path="unbekannt"')
            ->assertSeeHtml('data-check-warning data-path="effect"')
            ->fillForm(['document' => '[1, 2]'])
            ->assertSee(__('processes.ui.check.json_invalid', ['message' => __('processes.ui.check.json_object')]));
    }

    public function test_the_summary_describes_the_blocks_in_plain_text(): void
    {
        $document = $this->dunning();
        $document['params'][0]['label'] = ['de' => 'Stichtag', 'en' => 'Cut-off date'];
        $document['steps'][2]['do'][0]['values']['status'] = "'offen'";
        $document['steps'][2]['do'][0]['values']['gebuehr'] = '7.5';

        $lines = app(ProcessSummary::class)->lines($document, 'Mahnt überfällige Rechnungen.');
        $texts = array_column($lines, 'text');

        $this->assertSame('Mahnt überfällige Rechnungen.', $texts[0], 'Zuerst steht die Beschreibung.');
        $this->assertContains('Parameter: „Stichtag“ (Datum, Vorgabe heute), „gebuehr“ (Zahl, Vorgabe 5).', $texts);
        $this->assertContains(['depth' => 0, 'text' => 'Wählt Datensätze aus „Rechnungen“ nach einer Bedingung. Sortiert nach „Fällig am“.', 'detail' => $document['steps'][0]['where']], $lines);
        $this->assertContains('Setzt „Mahnstufe“ auf das Ergebnis von mahnstufe + 1, „Gemahnt am“ auf den Wert von „Stichtag“, „Gebühr“ auf 7.5, „Status“ auf „Noch offen“.', $texts);
        $this->assertContains('Benachrichtigt die startende Person: „Rechnung {{nummer}}: dritte Mahnung“.', $texts);
    }

    public function test_approving_shows_the_declared_effect_and_activates_the_run(): void
    {
        $definition = $this->define($this->dunning(), approve: false);

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->mountAction('approve')
            ->assertMountedActionModalSee('Datensätze ändern: Rechnungen (record.update)')
            ->assertMountedActionModalDontSeeHtml('data-approve-missing')
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $definition->refresh();
        $this->assertSame(1, $definition->current_version);
        $this->assertTrue($definition->is_active);
    }

    public function test_approving_needs_the_rights_of_the_declared_effect(): void
    {
        $definition = $this->define($this->dunning(), approve: false);
        $this->actingAs($this->person([self::manage(), ...self::dataRights('view')]));

        Livewire::test(EditProcessDefinition::class, ['record' => $definition->uuid])
            ->mountAction('approve')
            ->assertMountedActionModalSeeHtml('data-approve-missing')
            ->assertMountedActionModalSee('record.update: rechnungen')
            ->callMountedAction();

        $this->assertNull($definition->refresh()->current_version);
    }

    public function test_a_person_who_may_only_start_sees_active_runs_and_cannot_edit(): void
    {
        $definition = $this->define($this->dunning());
        $inactive = $this->define($this->dunning(['key' => 'entwurf']), approve: false);
        $user = $this->person([$definition->runPermission(), $inactive->runPermission()]);
        $this->actingAs($user);

        Livewire::test(ListProcessDefinitions::class)
            ->assertCanSeeTableRecords([$definition])
            ->assertCanNotSeeTableRecords([$inactive]);
        $this->get(ProcessDefinitionResource::getUrl('view', ['record' => $definition]))->assertOk();
        $this->get(ProcessDefinitionResource::getUrl('edit', ['record' => $definition]))->assertForbidden();

        $this->actingAs($this->person(self::dataRights('view'), 'Ohne'));
        $this->get(ProcessDefinitionResource::getUrl('index'))->assertForbidden();
    }

    /** Abnahme v0.16.0, A0.2: Die App-Auswahl über den Läufen zeigt nur Apps, in denen die Person Läufe hat oder sieht. */
    public function test_the_app_select_of_the_run_lists_offers_only_apps_of_the_persons_runs(): void
    {
        $definition = $this->define($this->dunning());
        $other = App::query()->create(['name' => ['de' => 'Andere'], 'sort_order' => 99, 'is_active' => true]);
        $own = 'app-'.$this->table()->app_id;

        $this->actingAs($this->person([self::manage(), ProcessPermissions::OWN], 'Verwaltung'));
        $this->assertSame([$own, 'all'], array_keys(Livewire::test(ListProcessDefinitions::class)->instance()->getTabs()));
        $this->assertSame([$own, 'all'], array_keys(Livewire::test(ListAssistantRuns::class)->instance()->getTabs()));

        $this->actingAs($this->person([$definition->runPermission()], 'Starten'));
        $this->assertSame([$own, 'all'], array_keys(Livewire::test(ListProcessDefinitions::class)->instance()->getTabs()));

        $this->actingAs($this->admin);
        $this->assertContains('app-'.$other->id, array_keys(Livewire::test(ListProcessDefinitions::class)->instance()->getTabs()));
    }

    public function test_the_menu_entry_needs_a_run_to_start_or_the_manage_right(): void
    {
        $definition = $this->define($this->dunning());
        $labels = static fn (User $user): array => collect(app(MenuNavigationBuilder::class)->build(new NavigationBuilder, $user)->getNavigation())
            ->filter(static fn (NavigationGroup $group): bool => $group->getLabel() === 'Automatisierung')
            ->flatMap(static fn (NavigationGroup $group): array => collect($group->getItems())->map(static fn (NavigationItem $item): string => (string) $item->getLabel())->all())
            ->values()->all();

        $this->assertSame(['Übersicht', 'Läufe'], $labels($this->person([$definition->runPermission()], 'Starten')));
        $this->assertSame(['Übersicht', 'Regeln', 'Läufe', 'Prozesse', 'Überwachung'], $labels($this->person([self::manage()], 'Verwalten')));
        // Prozesse (B-142 P3.1): eigener Eintrag, sichtbar mit einem Prozess zum Starten.
        $process = ProcessDefinition::query()->create(['app_id' => $this->table()->app_id, 'key' => 'nachfassen', 'kind' => 'process', 'name' => ['de' => 'Nachfassen'], 'is_active' => true]);
        $this->assertSame(['Übersicht', 'Prozesse'], $labels($this->person([$process->runPermission()], 'Prozess')));
        $this->assertSame([], $labels($this->person(self::dataRights('view'), 'Lesen')));
    }

    public function test_the_start_dialog_starts_with_the_parameters_and_opens_the_instance(): void
    {
        $definition = $this->define($this->dunning());

        $page = Livewire::test(ListProcessDefinitions::class)
            ->mountAction(TestAction::make('start')->table($definition))
            ->assertMountedActionModalSee(__('processes.ui.start.what'))
            ->assertMountedActionModalSee('Wählt Datensätze aus „Rechnungen“ nach einer Bedingung.')
            ->setActionData(['stichtag' => '2026-12-06', 'gebuehr' => '7'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $instance = ProcessInstance::query()->sole();
        $page->assertRedirect(ProcessInstanceResource::getUrl('view', ['record' => $instance]));
        // JSON-Spalte: MySQL ordnet die Schlüssel um, darum sortiert vergleichen.
        $params = (array) $instance->params;
        ksort($params);
        $this->assertSame(['gebuehr' => '7', 'stichtag' => '2026-12-06'], $params);
        $this->assertSame(ProcessInstance::RUNNING, $instance->status);
    }

    public function test_a_second_start_names_who_started_the_open_instance(): void
    {
        $this->travelTo('2026-12-06 12:24');
        $definition = $this->define($this->dunning());
        $open = $this->start($definition);
        $url = ProcessInstanceResource::getUrl('view', ['record' => $open]);
        $message = __('processes.errors.already_running', ['name' => 'Mahnlauf', 'open' => $open->startedBy()]);
        $this->assertStringContainsString($this->admin->name, $message);
        $this->assertStringContainsString(__('processes.status.waiting'), $message);

        // Knopf gesperrt, Tooltip nennt die offene Instanz, „Letzte Instanz“ verlinkt sie (Abnahme v0.16.0, Befund B5).
        Livewire::test(ListProcessDefinitions::class)
            ->assertSeeHtml('href="'.$url.'"')
            ->assertActionExists(TestAction::make('start')->table($definition), static fn (Action $action): bool => str_contains((string) $action->getTooltip(), __('processes.ui.start.blocked', ['open' => $open->startedBy()])));

        $this->assertTrue(StartProcessAction::make()->record($definition)->isDisabled(), 'Knopf in der Liste gesperrt.');

        // Eine Kollegin, die nur starten darf: sieht Person und Zeit, aber keinen Link zur fremden Instanz. Startet
        // jemand, während ihr Dialog offen ist, meldet das Absenden „läuft schon“.
        $starter = $this->person([$definition->runPermission()], 'Starten');
        $this->actingAs($starter);
        Livewire::test(ListProcessDefinitions::class)
            ->assertSee($this->admin->name)
            ->assertDontSeeHtml('href="'.$url.'"');
        $open->update(['status' => ProcessInstance::CANCELLED]);

        $list = Livewire::test(ListProcessDefinitions::class)
            ->mountAction(TestAction::make('start')->table($definition))
            ->fillForm(['stichtag' => '2026-12-06', 'gebuehr' => '7']);
        $this->assertFalse(StartProcessAction::make()->record($definition)->isDisabled(), 'Ohne offene Instanz frei.');
        $second = $this->start($definition);
        $this->actingAs($starter);
        $list->callMountedAction()
            ->assertNotified(Notification::make()->danger()->title(__('processes.errors.already_running', ['name' => 'Mahnlauf', 'open' => $second->startedBy()]))->persistent());

        $this->assertSame(1, ProcessInstance::query()->where('status', '!=', ProcessInstance::CANCELLED)->count());
    }

    public function test_the_start_dialog_offers_the_defaults_of_the_parameters(): void
    {
        $this->travelTo('2026-12-06 10:00');

        $defaults = app(ProcessService::class)->defaults($this->dunning()['params']);

        $this->assertEquals(['stichtag' => '2026-12-06', 'gebuehr' => 5], $defaults);
    }

    public function test_the_role_form_offers_runs_of_its_app_with_their_name(): void
    {
        $definition = $this->define($this->dunning());
        $other = App::query()->create(['name' => ['de' => 'Lager'], 'prefix' => 'lag', 'sort_order' => 20, 'is_active' => true]);
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'lag_artikel', 'label' => 'Artikel'], [['name' => 'menge', 'label' => 'Menge', 'type' => 'integer']]);
        ProcessDefinition::query()->create(['app_id' => $other->id, 'key' => 'inventur', 'kind' => 'run', 'name' => ['de' => 'Inventur']]);

        $options = RoleForm::permissionOptions((int) $definition->app_id);

        $this->assertContains('Lauf starten: Mahnlauf', $options);
        $this->assertContains('Prozesse: verwalten', $options);
        $this->assertNotContains('Lauf starten: Inventur', $options, 'Läufe einer anderen App bietet die Rolle nicht an.');

        // Zwei Gruppen (Abnahme P4.1): allgemeine Rechte und die Rechte dieser App.
        $this->assertSame([false, true], [
            in_array('Lauf starten: Mahnlauf', RoleForm::permissionOptions((int) $definition->app_id, false), true),
            in_array('Lauf starten: Mahnlauf', RoleForm::permissionOptions((int) $definition->app_id, true), true),
        ]);
        $this->assertNotContains('Prozesse: verwalten', RoleForm::permissionOptions((int) $definition->app_id, true));

        // Speichert die eine Gruppe, bleibt die andere unberührt.
        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $definition->app_id]);
        $role->givePermissionTo([$definition->runPermission(), 'reports.view']);
        Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
            ->assertSchemaStateSet(['app_permissions' => [(string) Permission::findByName($definition->runPermission())->id]])
            ->fillForm(['permissions' => [(string) Permission::findByName('processes.manage')->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        $names = $role->refresh()->permissions->pluck('name')->sort()->values()->all();
        $this->assertSame(['processes.manage', $definition->runPermission()], $names);
    }
}
