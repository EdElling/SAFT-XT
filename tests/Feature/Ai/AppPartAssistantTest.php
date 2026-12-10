<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\AiPurpose;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\Concept\AppConcepts;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\AssistantSession;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Navigation\SystemMenus;
use App\Reports\Assistant\AssistantClient;
use App\Reports\Assistant\ReportAssistant;
use App\Reports\Editor\FieldCatalog;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Assistent · Gestalten, Schritt Auswertungen (B-051 P6b.1b, APPS.md §7.1.3, Nr. 71): der Auswertungs-Assistent als
 * Werkzeug, eingefrorener Vorschlag, Anwenden über den Änderungsplan als lokale Anpassung, nur Hinzufügen, Rechte.
 */
class AppPartAssistantTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

    /** Antworten des Auswertungs-Assistenten und der Übersetzung. */
    private FakeAssistantClient $assistant;

    private User $admin;

    private CustomTable $projects;

    private App $target;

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
        $this->assistant = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->assistant);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->projects = $this->projects();
        $this->target = App::query()->findOrFail($this->projects->app_id);

        if (! Menu::query()->where('app_id', $this->target->id)->whereNull('parent_id')->exists()) {
            Menu::query()->create(['app_id' => $this->target->id, 'label' => ['de' => 'Projektarbeit'], 'sort_order' => 10, 'is_active' => true]);
        }
    }

    public function test_reports_are_built_by_the_report_assistant_and_created_shared_in_the_app_menu(): void
    {
        app(AppConcepts::class)->store($this->admin, 'Die Leitung will sehen, wie viele Projekte je Status laufen.', $this->target);
        $baselines = AppBaseline::query()->where('app_id', $this->target->id)->count();
        $designer = $this->designer();

        $this->fake
            ->tool('report_draft', ['title' => 'Projekte je Status', 'description' => 'Anzahl Projekte je Status, als Balken.'])
            ->tool('design_check')
            ->tool('propose_design')
            ->text('Vorgeschlagen: **Projekte je Status**. Mit **Auswertungen anlegen** entsteht sie.');
        $this->assistant->push($this->report(['status'], 'bar'));

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, 'reports', 'Wie viele Projekte je Status?'), $designer);

        // Eigene, kleine Werkzeugliste; Fachkonzept und Knopf im Auftrag; Modell des App-Designers für die Schleife.
        $this->assertSame(['design', DesignStepProfile::ASSISTANT, 'reports'], [$session->mode, $session->context['assistant'], $session->context['step']]);
        $this->assertSame(AiPurpose::AppDesigner, $this->fake->purposes[0]);
        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'design_check', 'propose_design', 'report_draft', 'report_remove'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('wie viele Projekte je Status', $system, 'Das Fachkonzept der App geht mit.');
        $this->assertStringContainsString('the button "Auswertungen anlegen"', $system);
        $this->assertStringContainsString('"name":"projekte"', $system, 'Der Stand der App geht mit.');

        // Der Auswertungs-Assistent baut die Auswertung gegen die Tabellen der App; das Modell sieht nur eine Zusammenfassung.
        $built = $this->toolResult(0);
        $this->assertTrue($built['built']);
        $this->assertTrue($built['valid'], implode(' ', $built['problems']));
        $this->assertStringContainsString('Grundtabelle projekte', $built['summary']);
        $this->assertStringContainsString('Title: Projekte je Status', (string) end($this->assistant->requests[0]['messages'])['content']);
        $this->assertTrue($this->toolResult(2)['proposed']);
        $this->assertTrue(AppPartProposal::pending($session->refresh()));

        $this->assistant->push(fn (array $messages): array => $this->translated($messages));
        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Angewendet: 1 Auswertung.', $item->message);

        $report = Report::query()->where('name', 'Projekte je Status')->sole();
        $this->assertTrue($report->is_shared);
        $this->assertSame([$this->target->id, $designer->id], [$report->app_id, $report->owner_id]);
        $group = Menu::query()->where('app_id', $this->target->id)->where('system_key', SystemMenus::REPORTS)->sole();
        $entry = Menu::query()->where('parent_id', $group->id)->sole();
        $this->assertSame(['Projekte je Status', 'EN Projekte je Status'], [$entry->getTranslation('label', 'de'), $entry->getTranslation('label', 'en')]);
        $this->assertSame('reports.view', $entry->permission_name);
        $this->assertSame($baselines, AppBaseline::query()->where('app_id', $this->target->id)->count(), 'Lokale Anpassung, kein neuer Ausgangsstand.');
        $this->assertFalse(AppPartProposal::pending($session->refresh()));
        $this->assertSame([], AppPartProposal::items($session));
    }

    public function test_only_new_reports_of_this_app_and_questions_go_back_to_the_model(): void
    {
        Report::query()->create(['name' => 'Budget', 'is_shared' => true, 'owner_id' => $this->admin->id, 'definition' => ['base' => $this->projects->id, 'fields' => [], 'rows' => [], 'columns' => [], 'values' => [], 'filters' => []]]);
        $other = App::query()->create(['name' => ['de' => 'Andere'], 'prefix' => 'andere', 'sort_order' => 9]);
        $foreign = $this->service()->createTable(['name' => 'andere_notizen', 'label' => 'Notizen', 'app_id' => $other->id], [['name' => 'text', 'label' => 'Text', 'type' => 'string']]);

        $this->fake
            ->tool('report_draft', ['title' => 'Budget', 'description' => 'Budget je Projekt'])
            ->tool('report_draft', ['title' => 'Zeitraum', 'description' => 'Projekte im Zeitraum'])
            ->tool('report_draft', ['title' => 'Notizen', 'description' => 'Notizen zählen'])
            ->tool('propose_design')
            ->text('Bitte geben Sie den Zeitraum an.');
        $this->assistant
            ->push($this->report(['titel'], 'table'))
            ->push(['kind' => 'question', 'question' => 'Welcher Zeitraum?', 'title' => '', 'base' => null, 'rows' => [], 'columns' => [], 'values' => [], 'filters' => [], 'sort' => null, 'limit' => null, 'visual' => 'table'])
            ->push([...$this->report([], 'table'), 'base' => $foreign->id, 'rows' => [], 'values' => [['agg' => 'count', 'ref' => null]]]);

        $session = $this->turn(app(AppPartAssistant::class)->ask($this->admin, null, $this->target->id, 'reports', 'Budget, Zeitraum und Notizen'));

        $this->assertFalse($this->toolResult(0)['valid']);
        $this->assertContains('Eine Auswertung „Budget“ gibt es schon.', $this->toolResult(0)['problems']);
        $this->assertSame(['built' => false, 'question' => 'Welcher Zeitraum?'], $this->toolResult(1));
        $this->assertFalse($this->toolResult(2)['built'] ?? false, 'Der Auswertungs-Assistent kennt nur die Tabellen der App.');
        $this->assertFalse($this->toolResult(3)['proposed']);
        $this->assertFalse(AppPartProposal::pending($session->refresh()));
    }

    public function test_the_report_assistant_knows_child_tables_and_the_direction_of_paths(): void
    {
        $tasks = $this->service()->createTable(['name' => 'aufgaben', 'label' => 'Aufgaben', 'app_id' => $this->target->id], [
            ['name' => 'projekt', 'label' => 'Projekt', 'type' => 'relation', 'options' => ['table' => 'projekte', 'display_field' => 'titel']],
            ['name' => 'text', 'label' => 'Text', 'type' => 'string'],
        ]);
        $via = (int) $tasks->fields()->where('name', 'projekt')->value('id');

        $structure = collect(app(FieldCatalog::class)->structure($this->admin, false))->keyBy('id');
        $this->assertSame([['table' => $tasks->id, 'via' => $via]], $structure[$this->projects->id]['children']);
        $this->assertArrayNotHasKey('children', $structure[$tasks->id]);

        $this->assistant->push($this->report(['status'], 'bar'));
        app(ReportAssistant::class)->propose($this->admin, 'Projekte mit ihren Aufgaben', [], checkPermission: false);
        $system = collect($this->assistant->requests[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('never from a', $system, 'Richtung der Pfade.');
        $this->assertStringContainsString('"children":[{"table":'.$tasks->id.',"via":'.$via.'}]', $system);

        $this->fake->text('Gern.');
        $this->turn(app(AppPartAssistant::class)->ask($this->admin, null, $this->target->id, 'reports', 'Hallo'));
        $this->assertStringContainsString(DesignStepProfile::REPORT_DIRECTION, collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n"));
    }

    public function test_a_proposal_that_no_longer_fits_is_not_applied(): void
    {
        $session = $this->proposed('Projekte je Status');
        Report::query()->create(['name' => 'Projekte je Status', 'is_shared' => true, 'owner_id' => $this->admin->id, 'definition' => ['base' => $this->projects->id, 'fields' => [], 'rows' => [], 'columns' => [], 'values' => [], 'filters' => []]]);

        $item = $this->drive(app(AppPartAssistant::class)->apply($this->admin, $session->refresh()));

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('Projekte je Status', (string) $item->message);
        $this->assertSame(1, Report::query()->where('name', 'Projekte je Status')->count());
    }

    public function test_who_may_use_the_step(): void
    {
        $assistant = app(AppPartAssistant::class);

        $this->assertTrue($assistant->availableFor($this->admin, $this->target->id, 'reports'));
        $this->assertFalse($assistant->availableFor($this->admin, null, 'reports'), 'Nur an einer erzeugten App.');
        $this->assertFalse($assistant->availableFor($this->admin, $this->target->id, 'unbekannt'));
        $this->assertTrue($assistant->availableFor($this->designer(), $this->target->id, 'reports'));
        $this->assertFalse($assistant->availableFor($this->designer(['assistant.design'], 'ohne_auswertungen'), $this->target->id, 'reports'), 'Braucht das Recht wie von Hand.');
        $this->assertFalse($assistant->availableFor($this->designer(['reports.create', 'reports.view'], 'ohne_gestalten'), $this->target->id, 'reports'));
    }

    /** Sitzung mit eingefrorenem Vorschlag, ohne Gespräch. */
    private function proposed(string $title): AssistantSession
    {
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $this->target->id, 'mode' => AgentMode::Design->value, 'title' => $title, 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'reports', 'subject' => (string) $this->target->id],
        ]);
        AppPartProposal::store($session, [['title' => $title, 'description' => '', 'state' => $this->state(['status'])]]);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));

        return $session->refresh();
    }

    /**
     * Zustand des Editors wie vom Auswertungs-Assistenten (ProposalSchema::toState()).
     *
     * @param  list<string>  $rows
     * @return array<string, mixed>
     */
    private function state(array $rows): array
    {
        $this->assistant->push($this->report($rows, 'bar'));

        return app(ReportAssistant::class)->propose($this->admin, 'x', [], checkPermission: false)->state ?? [];
    }

    /**
     * Antwort des Auswertungs-Assistenten: Projekte gezählt je Feld.
     *
     * @param  list<string>  $rows
     * @return array<string, mixed>
     */
    private function report(array $rows, string $visual): array
    {
        $ref = fn (string $name): string => ':'.(int) CustomField::query()->where('custom_table_id', $this->projects->id)->where('name', $name)->value('id');

        return [
            'kind' => 'report', 'question' => null, 'title' => 'Auswertung', 'base' => $this->projects->id,
            'rows' => array_map(static fn (string $f): array => ['ref' => $ref($f), 'bucket' => null], $rows),
            'columns' => [], 'values' => [['agg' => 'count', 'ref' => null]],
            'filters' => [], 'sort' => null, 'limit' => null, 'visual' => $visual,
        ];
    }

    /**
     * Übersetzung durch die Attrappe: „EN …“, „FR …“, „IT …“.
     *
     * @param  list<array{role: string, content: string}>  $messages
     * @return array<string, mixed>
     */
    private function translated(array $messages): array
    {
        $content = (string) end($messages)['content'];
        $texts = json_decode(substr($content, strpos($content, 'Texts: ') + 7), true);

        return ['translations' => array_map(static fn (string $id, array $entry): array => ['id' => $id, 'de' => $entry['text'], 'en' => 'EN '.$entry['text'], 'fr' => 'FR '.$entry['text'], 'it' => 'IT '.$entry['text']], array_keys($texts), $texts)];
    }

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
    private function designer(array $permissions = ['assistant.design', 'reports.create', 'reports.view', 'custom_tables.view', 'data.projekte.view'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
