<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\AiPurpose;
use App\Ai\FormAssistant\AppModelAssistant;
use App\Ai\Proposals\AppModelProposal;
use App\Apps\Concept\AppConcepts;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Assistent · Gestalten, Schritt Datenmodell (B-051 P6b.1a, APPS.md §7.1): eine neue App Tabelle für Tabelle entwerfen
 * und erzeugen, eine bestehende App nur ergänzen (Änderungsplan ohne neuen Ausgangsstand), Werkzeuge auf Stufe 0,
 * eingefrorener Vorschlag, Rechte.
 */
class AppModelAssistantTest extends DynamicDataTestCase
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

    public function test_a_new_app_is_designed_table_by_table_and_created_with_its_concept(): void
    {
        $assistant = app(AppModelAssistant::class);
        $session = $assistant->start($this->admin, null, 'Verein');
        app(AppConcepts::class)->store($this->admin, 'Ein Verein verwaltet Mitglieder und ihre Beiträge.', null, $session);

        $this->fake
            ->tool('model_app', ['name' => ['de' => 'Verein'], 'prefix' => 'verein', 'icon' => 'users'])
            ->tool('model_table', ['action' => 'add', 'table' => ['name' => 'verein_mitglieder', 'label' => ['de' => 'Mitglieder'], 'personal' => true, 'fields' => [
                ['name' => 'name', 'label' => ['de' => 'Name'], 'type' => 'string', 'required' => true],
            ]]])
            ->tool('model_table', ['action' => 'add', 'table' => ['name' => 'verein_beitraege', 'label' => ['de' => 'Beiträge'], 'fields' => [
                ['name' => 'mitglied', 'label' => ['de' => 'Mitglied'], 'type' => 'relation', 'relation_table' => 'verein_mitglieder', 'relation_display' => ['name']],
                ['name' => 'betrag', 'label' => ['de' => 'Betrag'], 'type' => 'decimal', 'precision' => 10, 'scale' => 2],
            ]]])
            ->tool('model_field', ['action' => 'add', 'table' => 'verein_mitglieder', 'field' => ['name' => 'total', 'label' => ['de' => 'Total'], 'type' => 'computed', 'formula' => 'sum(verein_beitraege.betrag)']])
            ->tool('model_check')
            ->tool('propose_model')
            ->text('Die App hat Mitglieder und Beiträge. Mit **App erzeugen** entsteht sie.');

        $session = $this->turn($assistant->ask($this->admin, $session, null, 'Eine App für unseren Verein'));

        // Modus Gestalten, Modell des App-Designers, nur die Werkzeuge des Datenmodells (ohne schema und validate).
        $this->assertSame(['design', 'app_model', 'datamodel'], [$session->mode, $session->context['assistant'], $session->context['step']]);
        $this->assertSame(AiPurpose::AppDesigner, $this->fake->purposes[0]);
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'model_app', 'model_check', 'model_field', 'model_table', 'propose_model'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('Ein Verein verwaltet Mitglieder', $system, 'Das Fachkonzept der Sitzung geht mit.');
        $this->assertStringContainsString('"existing_prefixes"', $system);
        $this->assertStringContainsString('the button "App erzeugen"', $system, 'Der Knopf heisst wie auf der Seite.');
        $this->assertStringContainsString('Reports, menus, roles and document templates are further', $system, 'Weitere Schritte auf der Seite, kein Anlass für Felder.');
        $this->assertStringContainsString(DesignStepProfile::REPORT_DIRECTION, $system, 'Keine Auswertung über Detailtabellen versprechen.');

        // Nach jedem Schritt das Prüfergebnis; der erste Schritt fehlt noch an Tabellen.
        $this->assertFalse($this->toolResult(0)['valid']);
        $this->assertSame(['verein_mitglieder', 'verein_beitraege'], $this->toolResult(3)['tables']);
        $this->assertTrue($this->toolResult(4)['valid'], implode(' ', $this->toolResult(4)['problems']));
        $this->assertTrue($this->toolResult(5)['proposed']);
        $this->assertTrue(AppModelProposal::pending($session->refresh()));

        $this->translator->push(['translations' => []]);
        $item = $this->drive($assistant->apply($this->admin, $session, prefix: 'verein'));
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);

        $app = App::query()->where('prefix', 'verein')->sole();
        $this->assertTrue($app->is_active);
        $this->assertSame(['verein_beitraege', 'verein_mitglieder'], CustomTable::query()->where('app_id', $app->id)->orderBy('name')->pluck('name')->all());
        $this->assertSame('Ein Verein verwaltet Mitglieder und ihre Beiträge.', app(AppConcepts::class)->current($app)?->content);
        $this->assertSame($app->id, AppModelProposal::meta($session->refresh(), 'created_app_id'));

        $this->expectException(BusinessRuleException::class);
        $assistant->ask($this->admin, $session, null, 'Noch eine Tabelle');
    }

    public function test_an_existing_app_is_only_extended_and_keeps_its_baseline(): void
    {
        $projects = $this->projects();
        $app = App::query()->findOrFail($projects->app_id);
        $baselines = AppBaseline::query()->where('app_id', $app->id)->count();
        $designer = $this->designer($app);
        $assistant = app(AppModelAssistant::class);

        $this->fake
            ->tool('model_table', ['action' => 'add', 'table' => ['name' => 'projekte', 'fields' => [['name' => 'x', 'type' => 'string']]]])
            ->tool('model_table', ['action' => 'add', 'table' => ['name' => 'aufgaben', 'label' => ['de' => 'Aufgaben'], 'fields' => [
                ['name' => 'projekt', 'label' => ['de' => 'Projekt'], 'type' => 'relation', 'relation_table' => 'projekte', 'relation_display' => ['titel']],
                ['name' => 'stunden', 'label' => ['de' => 'Stunden'], 'type' => 'decimal', 'precision' => 8, 'scale' => 2],
            ]]])
            ->tool('model_field', ['action' => 'add', 'table' => 'projekte', 'field' => ['name' => 'stunden_total', 'label' => ['de' => 'Stunden total'], 'type' => 'computed', 'formula' => 'sum(aufgaben.stunden)']])
            ->tool('model_field', ['action' => 'replace', 'table' => 'projekte', 'field' => ['name' => 'titel', 'type' => 'text']])
            ->tool('model_check')
            ->tool('propose_model')
            ->text('Neu: Aufgaben je Projekt und die Summe der Stunden.');

        $this->actingAs($designer);
        $session = $this->turn($assistant->ask($designer, null, $app->id, 'Aufgaben mit Stunden je Projekt'), $designer);

        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'model_check', 'model_field', 'model_table', 'propose_model', 'schema'], $tools, 'Beim Ergänzen kein model_app, dafür schema.');
        $this->assertStringContainsString('"name":"projekte"', collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n"), 'Der Stand der App geht mit.');

        // Vorhandenes ändert der Assistent nie.
        $this->assertSame('assistant.table_exists', json_decode($this->fake->results(1)[0]['content'], true)['error']);
        $this->assertSame('assistant.field_unknown', json_decode($this->fake->results(4)[0]['content'], true)['error']);
        $checked = $this->toolResult(4);
        $this->assertTrue($checked['valid'], implode(' ', $checked['problems']));
        $this->assertContains('field create: Projekte › stunden_total', $checked['steps']);
        $this->assertContains('table create: Aufgaben', $checked['steps']);
        $this->assertTrue($this->toolResult(5)['proposed']);

        $this->translator->push(['translations' => []]);
        $item = $this->drive($assistant->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('App ergänzt: 1 Tabelle, 1 Feld.', $item->message, 'Tabellen und Felder statt technischer Schritte.');

        $this->assertTrue(CustomTable::query()->where('app_id', $app->id)->where('name', 'aufgaben')->exists());
        $this->assertSame('computed', $projects->refresh()->fields()->where('name', 'stunden_total')->sole()->type->value);
        $this->assertSame('string', $projects->fields()->where('name', 'titel')->sole()->type->value);
        $this->assertSame($baselines, AppBaseline::query()->where('app_id', $app->id)->count(), 'Kein neuer Ausgangsstand: Ergänzungen sind lokale Anpassungen.');
        $this->assertFalse(AppModelProposal::pending($session->refresh()));
    }

    public function test_a_proposal_that_no_longer_fits_the_app_is_not_applied(): void
    {
        $projects = $this->projects();
        $session = app(AppModelAssistant::class)->start($this->admin, $projects->app_id);
        AppModelProposal::store($session, ['tables' => [['name' => 'notizen', 'label' => ['de' => 'Notizen'], 'fields' => [['name' => 'text', 'label' => ['de' => 'Text'], 'type' => 'text']]]]]);
        app(AppModelProposal::class)->propose(AppModelProposal::draft($session), AgentContext::of($session->refresh(), $this->admin));

        // Inzwischen legt jemand die Tabelle von Hand an.
        $this->service()->createTable(['name' => 'notizen', 'label' => 'Notizen', 'app_id' => $projects->app_id], [['name' => 'text', 'label' => 'Text', 'type' => 'text']]);

        $item = $this->drive(app(AppModelAssistant::class)->apply($this->admin, $session->refresh()));
        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('notizen', (string) $item->message);
    }

    public function test_who_may_design_new_and_existing_apps(): void
    {
        $assistant = app(AppModelAssistant::class);
        $app = App::query()->orderBy('id')->firstOrFail();

        $this->assertTrue($assistant->availableFor($this->admin, null));
        $this->assertTrue($assistant->availableFor($this->designer($app), $app->id));
        $this->assertFalse($assistant->availableFor($this->designer($app, ['assistant.design'], 'ohne_tabellen'), $app->id), 'Ergänzen braucht auch Tabellen anlegen.');
        $this->assertFalse($assistant->availableFor($this->designer($app, ['custom_tables.create'], 'ohne_gestalten'), $app->id));
        $this->assertFalse($assistant->availableFor($this->designer($app, role: 'zweite'), null), 'Eine neue App braucht den App-Designer (Profil).');

        $other = App::query()->create(['name' => ['de' => 'Andere'], 'prefix' => 'andere', 'sort_order' => 9]);
        $this->assertFalse($assistant->availableFor($this->designer($app, role: 'nur_eine'), $other->id));

        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = false;
        $settings->save();
        $this->assertFalse($assistant->availableFor($this->admin, null));
    }

    /** Runde als Arbeit bis zum Ende treiben. */
    private function turn(AssistantSession $session, ?User $user = null): AssistantSession
    {
        $this->drive(WorkItem::query()->findOrFail($session->work_item_id), $user);

        return $session->refresh();
    }

    private function drive(WorkItem $item, ?User $user = null): WorkItem
    {
        $this->actingAs($user ?? $this->admin);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $item;
    }

    /** @return array<string, mixed> Ergebnis des Werkzeugs, das die Anfrage $call beantwortet */
    private function toolResult(int $call): array
    {
        $result = $this->fake->results($call + 1)[0];
        $this->assertFalse($result['error'], $result['content']);

        return (array) json_decode($result['content'], true);
    }

    /** @param  list<string>  $permissions */
    private function designer(App $app, array $permissions = ['assistant.design', 'custom_tables.create', 'custom_tables.update', 'custom_tables.view'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $app->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $app->id]);
        $user->assignRole($role);

        return $user;
    }
}
