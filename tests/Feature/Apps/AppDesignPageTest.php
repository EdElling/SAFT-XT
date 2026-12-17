<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\FormAssistant\AppModelAssistant;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Proposals\AppPartProposal;
use App\DynamicData\DataMenu;
use App\Filament\Pages\AppDesignPage;
use App\Filament\Resources\Apps\Pages\ListApps;
use App\Filament\Resources\DocumentTemplates\DocumentTemplateResource;
use App\Models\App;
use App\Models\AppConcept;
use App\Models\AssistantSession;
use App\Models\DocumentTemplate;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** Seite „App gestalten“ (B-051 P6b.1a): neue App und bestehende App, Fachkonzept, Vorschlag anwenden, Rechte. */
class AppDesignPageTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

    private FakeAssistantClient $translator;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeDatabaseBackup();
        app()->setLocale('de');
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50, 'ai.agent.max_model_calls' => 12]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->fake = new FakeAgentClient;
        $this->app->instance(AgentClient::class, $this->fake);
        $this->translator = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->translator);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
    }

    public function test_a_new_app_is_designed_on_the_page_and_created(): void
    {
        Livewire::test(ListApps::class)->assertActionVisible('designApp');

        $this->fake
            ->tool('model_app', ['name' => ['de' => 'Verein'], 'prefix' => 'verein', 'icon' => 'users'])
            ->tool('model_table', ['action' => 'add', 'table' => ['name' => 'verein_mitglieder', 'label' => ['de' => 'Mitglieder'], 'fields' => [
                ['name' => 'name', 'label' => ['de' => 'Name'], 'type' => 'string', 'required' => true],
            ]]])
            ->tool('propose_model')
            ->text('Bereit.');

        $page = Livewire::test(AppDesignPage::class)
            ->assertSee('Neue App gestalten')
            ->assertSeeHtml('data-design-no-preview')
            ->assertSeeHtml('data-design-step="reports" data-state="after_create"')
            ->assertSeeHtml('data-design-step="roles" data-state="after_create"')
            ->assertSeeHtml('data-design-step="templates" data-state="after_create"')
            ->assertSeeHtml('data-design-step="automation" data-state="after_create"')
            ->assertActionHidden('applyModel')
            ->set('assistantPrompt', 'Eine App für unseren Verein')
            ->call('askAssistant')
            ->assertSet('assistantPrompt', '');
        $this->drive(WorkItem::query()->where('type', 'assistant_turn')->sole());

        $page->call('pollAssistant')
            ->assertSee('verein_mitglieder')
            ->assertSee('1 Tabelle, 1 Feld')
            ->assertSeeHtml('data-design-step="datamodel" data-state="proposed"')
            ->assertActionVisible('applyModel');

        $this->translator->push(['translations' => []]);
        $page->mountAction('applyModel')
            ->assertSchemaStateSet(['name' => 'Verein', 'prefix' => 'verein'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSeeHtml('data-design-applying');
        $this->drive(WorkItem::query()->where('type', 'app_model_apply')->sole());

        $app = App::query()->where('prefix', 'verein')->sole();
        $page->call('pollApply')
            ->assertSet('applyWorkId', null)
            ->assertRedirect(AppDesignPage::getUrl(['app' => $app->id]));
        $this->assertTrue($app->is_active);

        // Das angewendete Datenmodell bleibt zur Ansicht, mit Diagramm.
        Livewire::test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-last-applied')
            ->assertSee('Zuletzt angewendet am')
            ->assertSeeHtml('data-design-table="verein_mitglieder"')
            ->assertSeeHtml('data-design-diagram');
    }

    /** „Neue App gestalten“ beginnt mit einem leeren Gespräch; ein früherer Entwurf bleibt in der Liste und lässt sich öffnen. */
    public function test_a_new_app_starts_with_an_empty_chat_and_earlier_drafts_stay_in_the_list(): void
    {
        $this->fake->text('Welche Tabellen braucht der Verein?');
        Livewire::test(AppDesignPage::class)
            ->set('assistantPrompt', 'Entferne die Tabelle Personen wieder')
            ->call('askAssistant');
        $this->drive(WorkItem::query()->where('type', 'assistant_turn')->sole());
        $draft = AssistantSession::query()->sole();

        Livewire::test(AppDesignPage::class)
            ->assertSet('assistantSessionId', null)
            ->assertDontSee('Welche Tabellen braucht der Verein?')
            ->assertSeeHtml('data-design-draft="'.$draft->id.'"')
            ->call('openDraft', $draft->id)
            ->assertSet('assistantSessionId', $draft->id)
            ->assertSee('Welche Tabellen braucht der Verein?');
    }

    public function test_the_concept_is_stored_in_versions_and_a_draft_is_deleted_with_it(): void
    {
        $page = Livewire::test(AppDesignPage::class)
            ->assertSeeHtml('data-design-concept-empty')
            ->callAction('concept', ['content' => "# Verein\n\nMitglieder und Beiträge."])
            ->assertHasNoActionErrors()
            ->assertSee('Fassung 1');
        $session = AssistantSession::query()->sole();
        $this->assertSame($session->id, $page->get('assistantSessionId'), 'Das Konzept einer neuen App startet den Entwurf.');

        $page->callAction('concept', ['content' => 'Mitglieder, Beiträge und Anlässe.'])->assertSee('Fassung 2')->assertSee('Anlässe');
        $this->assertSame(2, AppConcept::query()->where('assistant_session_id', $session->id)->count());

        $page->mountAction(TestAction::make('deleteDraft')->arguments(['id' => $session->id]))->callMountedAction();
        $this->assertSame(0, AssistantSession::query()->count());
        $this->assertSame(0, AppConcept::query()->count());
    }

    public function test_an_existing_app_shows_only_the_additions_and_the_planned_steps(): void
    {
        $projects = $this->projects();
        $app = App::query()->findOrFail($projects->app_id);
        $session = app(AppModelAssistant::class)->start($this->admin, $app->id);
        AppModelProposal::store($session, [
            'tables' => [['name' => 'aufgaben', 'label' => ['de' => 'Aufgaben'], 'fields' => [['name' => 'stunden', 'label' => ['de' => 'Stunden'], 'type' => 'decimal', 'precision' => 8, 'scale' => 2]]]],
            'fields' => ['projekte' => [['name' => 'stunden_soll', 'label' => ['de' => 'Stunden Soll'], 'type' => 'decimal', 'precision' => 10, 'scale' => 2]]],
        ]);
        app(AppModelProposal::class)->propose(AppModelProposal::draft($session->refresh()), AgentContext::of($session, $this->admin));

        Livewire::test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-table="aufgaben"')
            ->assertSeeHtml('data-design-table="projekte"')
            ->assertSee('Stunden Soll')
            ->assertDontSee('(titel)')
            ->assertSeeHtml('data-design-plan-step="table:create"')
            ->assertDontSeeHtml('data-design-drafts')
            ->assertActionVisible('applyModel')
            ->assertActionVisible('concept');

        // Nach dem Anwenden: nur das Neue bleibt zur Ansicht, ohne Plan und Knopf.
        $this->translator->push(['translations' => []]);
        $this->assertSame(WorkItem::DONE, $this->drive(app(AppModelAssistant::class)->apply($this->admin, $session->refresh()))->status);

        Livewire::test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-last-applied')
            ->assertSeeHtml('data-design-table="aufgaben"')
            ->assertSeeHtml('data-design-table="projekte"')
            ->assertSee('Stunden Soll')
            ->assertDontSee('(titel)')
            ->assertDontSeeHtml('data-design-plan')
            ->assertDontSeeHtml('data-design-diagram')
            ->assertActionHidden('applyModel');
    }

    public function test_who_may_open_the_page(): void
    {
        $app = App::query()->findOrFail($this->projects()->app_id);
        $role = Role::query()->create(['name' => 'gestalten', 'guard_name' => 'web', 'app_id' => $app->id]);
        $role->givePermissionTo(['assistant.design', 'custom_tables.create', 'custom_tables.view']);
        $designer = User::factory()->create(['current_app_id' => $app->id]);
        $designer->assignRole($role);

        $this->actingAs($designer);
        $this->get(AppDesignPage::getUrl(['app' => $app->id]))->assertOk();
        $this->get(AppDesignPage::getUrl())->assertForbidden();

        $this->actingAs($this->userWithPermissions(['apps.view']));
        Livewire::test(ListApps::class)->assertActionHidden('designApp');
        $this->get(AppDesignPage::getUrl())->assertForbidden();

        $this->actingAs(User::factory()->create());
        $this->get(AppDesignPage::getUrl(['app' => $app->id]))->assertForbidden();
    }

    public function test_the_reports_step_is_chosen_on_the_page_of_an_existing_app_b051_p6b1b(): void
    {
        $app = App::query()->findOrFail($this->projects()->app_id);
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $app->id, 'mode' => 'design', 'title' => 'Auswertungen', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'reports', 'subject' => (string) $app->id],
        ]);
        AppPartProposal::store($session, [['title' => 'Projekte je Status', 'description' => 'Anzahl je Status', 'summary' => 'Grundtabelle projekte']]);

        Livewire::test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-step="reports" data-state="draft"')
            ->assertSeeHtml('data-design-step="automation" data-state="open"')
            ->call('openStep', 'reports')
            ->assertSet('step', 'reports')
            ->assertSet('assistantSessionId', $session->id)
            ->assertSeeHtml('data-design-step-heading')
            ->assertSeeHtml('data-design-item="Projekte je Status"')
            ->assertSee('Anzahl je Status')
            ->assertActionHidden('applyModel')
            ->call('openStep', 'datamodel')
            ->assertSet('step', 'datamodel')
            ->assertDontSeeHtml('data-design-step-heading');

        // Ohne App gibt es nur das Datenmodell.
        Livewire::withQueryParams(['step' => 'reports'])->test(AppDesignPage::class)->assertSet('step', 'datamodel');
    }

    public function test_the_menus_step_shows_the_menu_tree_before_and_after_b051_p6b1b(): void
    {
        $app = App::query()->findOrFail($this->projects()->app_id);
        Menu::query()->where('app_id', $app->id)->delete();
        $root = Menu::query()->create(['app_id' => $app->id, 'label' => ['de' => 'Projektarbeit'], 'sort_order' => 10, 'is_active' => true]);
        Menu::query()->create(['app_id' => $app->id, 'label' => ['de' => 'Projekte'], 'parent_id' => $root->id, 'sort_order' => 10, 'is_active' => true, 'route' => DataMenu::ROUTE, 'route_parameters' => ['table' => 'projekte']]);
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $app->id, 'mode' => 'design', 'title' => 'Menüs', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'menus', 'subject' => (string) $app->id],
        ]);

        // Ohne Entwurf: der Menübaum von heute.
        Livewire::test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-step="menus" data-state="open"')
            ->call('openStep', 'menus')
            ->assertSeeHtml('data-design-menu-tree-side="before"')
            ->assertDontSeeHtml('data-design-menu-tree-side="after"')
            ->assertSee('Noch keine Menüänderungen im Entwurf.');

        AppPartProposal::store($session, [['label' => 'Stammdaten', 'parent' => 'Projektarbeit'], ['entry' => 'Projektarbeit › Projekte', 'parent' => 'Stammdaten']]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));

        Livewire::withQueryParams(['step' => 'menus'])->test(AppDesignPage::class, ['app' => $app->id])
            ->assertSet('step', 'menus')
            ->assertSeeHtml('data-design-menu-tree-side="after"')
            ->assertSeeHtml('data-menu-mark="new"')
            ->assertSeeHtml('data-menu-mark="moved"')
            ->assertSee('verschieben nach „Stammdaten“')
            ->assertSeeHtml('data-design-plan-level="risky"')
            ->assertSee('Der Vorschlag ist geprüft und bereit: „Menüs anwenden“.')
            ->assertActionVisible('applyModel')
            ->assertActionHasLabel('applyModel', 'Menüs anwenden');
    }

    public function test_the_roles_step_shows_each_new_role_with_its_rights_b051_p6b1b(): void
    {
        $app = App::query()->findOrFail($this->projects()->app_id);
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $app->id, 'mode' => 'design', 'title' => 'Rollen', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'roles', 'subject' => (string) $app->id],
        ]);
        AppPartProposal::store($session, [['name' => 'Mitarbeitende', 'tables' => ['projekte' => ['view', 'update']], 'permissions' => ['reports.view'], 'row_access' => [['table' => 'projekte', 'view' => 'aktiv']]]]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));

        Livewire::withQueryParams(['step' => 'roles'])->test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-step="roles" data-state="proposed"')
            ->assertSeeHtml('data-design-item="Mitarbeitende"')
            ->assertSeeHtml('data-design-role-action="update"')
            ->assertDontSeeHtml('data-design-role-action="delete"')
            ->assertSeeHtml('data-design-role-part="permissions"')
            ->assertSeeHtml('data-design-role-part="row_access"')
            ->assertSeeHtml('data-design-roles-members')
            ->assertSeeHtml('data-design-plan-step="role:create"')
            ->assertSee('Der Vorschlag ist geprüft und bereit: „Rollen anlegen“.')
            ->assertActionVisible('applyModel')
            ->assertActionHasLabel('applyModel', 'Rollen anlegen');

        // Angewendet: Der Entwurf ist leer, die Rolle bleibt zur Ansicht.
        AppPartProposal::store($session->refresh(), [], ['proposed' => null, 'last' => ['at' => '2026-12-10T10:00:00+00:00', 'items' => AppPartProposal::items($session)]]);

        Livewire::withQueryParams(['step' => 'roles'])->test(AppDesignPage::class, ['app' => $app->id])
            ->assertSee('Noch keine Rollen im Entwurf.')
            ->assertSeeHtml('data-design-last-applied')
            ->assertSeeHtml('data-design-item="Mitarbeitende"')
            ->assertSeeHtml('data-design-role-action="update"')
            ->assertDontSeeHtml('data-design-plan')
            ->assertActionHidden('applyModel');
    }

    public function test_the_templates_step_shows_the_written_content_and_links_to_the_editor_after_applying_b245(): void
    {
        $projects = $this->projects();
        $app = App::query()->findOrFail($projects->app_id);
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $app->id, 'mode' => 'design', 'title' => 'Vorlagen', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'templates', 'subject' => (string) $app->id],
        ]);
        AppPartProposal::store($session, [[
            'name' => 'Projektblatt', 'table' => 'projekte', 'description' => 'Ein Blatt je Projekt', 'body' => "<h1>{{titel}}</h1>\n<script>alert(1)</script>\n",
            'file_name' => 'Projekt-{{titel}}', 'email_subject' => 'Projekt {{titel}}', 'note' => 'Blatt mit dem Titel.',
        ]]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));

        Livewire::withQueryParams(['step' => 'templates'])->test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-step="templates" data-state="proposed"')
            ->assertSeeHtml('data-design-item="Projektblatt"')
            ->assertSee('Grundtabelle „Projekte“ · Datei „Projekt-{{titel}}“')
            ->assertSee('Ohne Empfänger · 1 Platzhalter')
            ->assertSee('Blatt mit dem Titel.')
            ->assertSeeHtml('data-design-item-source')
            ->assertSee('— Betreff —')
            ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
            ->assertDontSeeHtml('<script>alert(1)')
            ->assertSeeHtml('data-design-plan-step="document:create"')
            ->assertActionHasLabel('applyModel', 'Vorlagen anlegen');

        // Angewendet: Die Hülle bleibt zur Ansicht, mit Link in den Vorlagen-Editor.
        $template = DocumentTemplate::query()->create(['app_id' => $app->id, 'custom_table_id' => $projects->id, 'name' => 'Projektblatt', 'body' => '<p>{{titel}}</p>', 'is_active' => false]);
        AppPartProposal::store($session->refresh(), [], ['proposed' => null, 'last' => ['at' => '2026-12-10T10:00:00+00:00', 'items' => AppPartProposal::items($session)]]);

        Livewire::withQueryParams(['step' => 'templates'])->test(AppDesignPage::class, ['app' => $app->id])
            ->assertSeeHtml('data-design-last-applied')
            ->assertSeeHtml('data-design-item-link')
            ->assertSeeHtml(DocumentTemplateResource::getUrl('edit', ['record' => $template->id]));
    }

    public function test_the_old_report_work_ends_and_app_drafts_are_gone_b051_p6b1b(): void
    {
        $work = WorkItem::query()->create(['type' => 'app_designer_reports', 'status' => WorkItem::QUEUED, 'user_id' => $this->admin->id, 'parameters' => []]);

        (require database_path('migrations/0001_01_01_000141_drop_app_drafts_table.php'))->up();

        $this->assertFalse(Schema::hasTable('app_drafts'));
        $this->assertSame([WorkItem::FAILED, __('app_design.reports.migrated_work')], [$work->refresh()->status, $work->message]);
    }

    private function drive(WorkItem $item): WorkItem
    {
        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $item;
    }
}
