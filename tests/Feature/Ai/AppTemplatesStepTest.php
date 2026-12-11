<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\Design\TemplatesStep;
use App\Ai\FormAssistant\AppPartAssistant;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\Update\ChangeStep;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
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
 * Assistent · Gestalten, Schritt Dokumentvorlagen (B-051 P6b.1b, APPS.md §7.1.3, Nr. 71 und 76): neue Vorlagen, deren
 * Inhalt der Vorlagen-Assistent schreibt (B-245), inaktiv; vorhandene Vorlagen bleiben.
 */
class AppTemplatesStepTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

    private FakeAssistantClient $writer;

    private User $admin;

    private App $target;

    private CustomTable $registrations;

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
        $this->writer = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->writer);
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->target = App::query()->findOrFail($this->projects()->app_id);
        $this->registrations = $this->service()->createTable(['app_id' => $this->target->id, 'name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true, 'is_unique' => true],
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'email', 'label' => 'E-Mail', 'type' => 'string'],
            ['name' => 'bestaetigung', 'label' => 'Bestätigung', 'type' => 'file', 'options' => ['kinds' => ['pdf'], 'max_files' => 1]],
            ['name' => 'foto', 'label' => 'Foto', 'type' => 'file', 'options' => ['kinds' => ['images'], 'max_files' => 1]],
        ]);
    }

    public function test_the_template_assistant_writes_the_content_and_the_template_is_created_inactive(): void
    {
        DocumentTemplate::query()->create(['app_id' => $this->target->id, 'custom_table_id' => $this->registrations->id, 'name' => 'Datenblatt', 'body' => '<p>{{name}}</p>', 'is_active' => true]);
        $baselines = AppBaseline::query()->where('app_id', $this->target->id)->count();
        $designer = $this->designer();
        $body = '<h1>Anmeldung {{nummer}}</h1><p>Guten Tag {{name}}, wir bestätigen Ihre Anmeldung. GEHEIMER-TEXT</p>';

        $this->fake
            ->tool('template_draft', ['name' => 'Anmeldebestätigung', 'table' => 'anmeldungen', 'description' => 'Brief an die angemeldete Person, per E-Mail.', 'file_field' => 'bestaetigung'])
            ->tool('design_check')
            ->tool('propose_design')
            ->text('Mit **Vorlagen anlegen** entsteht die Vorlage.');
        $this->writer->push($this->written($body, ['email_to' => '{{email}}', 'email_subject' => 'Anmeldung {{nummer}}', 'email_body' => "Guten Tag {{name}}\nIm Anhang die Bestätigung."]));

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, 'templates', 'Eine Anmeldebestätigung als Brief'), $designer);

        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'design_check', 'propose_design', 'template_draft', 'template_remove'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('"name":"Datenblatt","table":"anmeldungen","active":true', $system);
        $this->assertStringContainsString('"anmeldungen":["bestaetigung"]', $system);
        $this->assertStringContainsString('the button "Vorlagen anlegen"', $system);

        // Der Vorlagen-Assistent bekommt Name und Beschreibung; das Modell nur eine Zusammenfassung, nie den Inhalt.
        $this->assertStringContainsString("Name: Anmeldebestätigung\nDescription: Brief an die angemeldete Person, per E-Mail.", (string) end($this->writer->requests[0]['messages'])['content']);
        $built = $this->toolResult(0);
        $this->assertTrue($built['built']);
        $this->assertTrue($built['valid'], implode(' ', $built['problems']));
        $this->assertSame('Ohne Empfänger · 2 Platzhalter · E-Mail an {{email}}', $built['summary']);
        $this->assertSame('Bestätigung als Brief.', $built['note']);
        $this->assertTrue($this->toolResult(2)['proposed']);
        $this->assertStringNotContainsString('GEHEIMER-TEXT', json_encode($this->fake->calls, JSON_UNESCAPED_UNICODE));

        $plan = app(AppPartProposal::class)->compile(AppPartProposal::items($session->refresh()), AgentContext::of($session, $designer))['plan'];
        $this->assertSame([['document', ChangeStep::CREATE, 'Anmeldebestätigung']], array_map(static fn (ChangeStep $s): array => [$s->kind, $s->action, $s->label], $plan->steps));

        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Angewendet: 1 Vorlage.', $item->message);

        $template = DocumentTemplate::query()->where('name', 'Anmeldebestätigung')->sole();
        $this->assertSame([$this->target->id, $this->registrations->id, false, 'bestaetigung', DocumentTemplate::FORMAT_PDF], [$template->app_id, $template->custom_table_id, $template->is_active, $template->file_field, $template->formats]);
        // Eingerückt übernommen wie die Grundgerüste (B-260): je Block eine Zeile.
        $this->assertSame([str_replace('</h1>', "</h1>\n", $body)."\n", 'Anmeldung-{{nummer}}', null], [$template->body, $template->file_name, $template->recipient]);
        $this->assertSame(['{{email}}', 'Anmeldung {{nummer}}', "Guten Tag {{name}}\nIm Anhang die Bestätigung."], [$template->email_to, $template->email_subject, $template->email_body]);
        $this->assertTrue(DocumentTemplate::query()->where('name', 'Datenblatt')->sole()->is_active, 'Vorhandene Vorlage bleibt.');
        $this->assertSame($baselines, AppBaseline::query()->where('app_id', $this->target->id)->count(), 'Lokale Anpassung.');
    }

    public function test_questions_problems_and_rebuilding_go_through_the_template_assistant(): void
    {
        $designer = $this->designer();
        $this->fake
            ->tool('template_draft', ['name' => 'Kasse', 'table' => 'kassen', 'description' => 'x'])
            ->tool('template_draft', ['name' => 'Bestätigung', 'table' => 'anmeldungen', 'description' => 'Bestätigung'])
            ->tool('template_draft', ['name' => 'Bestätigung', 'table' => 'anmeldungen', 'description' => 'Brief an die Person'])
            ->tool('template_draft', ['name' => 'bestätigung', 'table' => 'anmeldungen', 'description' => 'Auch die Nummer im Titel'])
            ->text('Fertig.');
        $this->writer
            ->push(['kind' => 'question', 'question' => 'Als Brief oder als Datenblatt?', 'options' => ['Als Brief', 'Als Datenblatt'], 'name' => '', 'recipient' => '', 'body' => '', 'file_name' => '', 'email_to' => '', 'email_subject' => '', 'email_body' => '', 'note' => ''])
            ->push($this->written('<p>{{name}}</p>'))
            ->push($this->written('<h1>{{nummer}}</h1><p>{{name}}</p>'));

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, 'templates', 'Bestätigung'), $designer);

        $this->assertStringContainsString('keine aktive Tabelle der App', $this->toolResult(0)['problem']);
        $this->assertSame('Als Brief oder als Datenblatt?', $this->toolResult(1)['question']);
        // Antworten gibt der Gestalten-Assistent an ask_user weiter (B-252).
        $this->assertSame(['Als Brief', 'Als Datenblatt'], $this->toolResult(1)['options']);
        $this->assertTrue($this->toolResult(2)['built']);
        $this->assertTrue($this->toolResult(3)['built']);
        $this->assertStringContainsString('<p>{{name}}<\/p>', (string) end($this->writer->requests[2]['messages'])['content'], 'Neu bauen geht vom bisherigen Stand aus.');

        $items = AppPartProposal::items($session->refresh());
        $this->assertCount(1, $items);
        $this->assertSame(['bestätigung', "<h1>{{nummer}}</h1>\n<p>{{name}}</p>\n"], [$items[0]['name'], $items[0]['body']]);
        $draft = collect($this->fake->calls[4]['system'])->pluck('text')->implode("\n").json_encode($this->fake->calls[4]['messages'], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('<h1>', $draft, 'Der Entwurf geht ohne Inhalt an das Modell.');
    }

    public function test_only_new_inactive_shells_pass(): void
    {
        $other = App::query()->create(['name' => ['de' => 'Shop'], 'prefix' => 'shop', 'sort_order' => 5]);
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'kassen', 'label' => 'Kassen'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        DocumentTemplate::query()->create(['app_id' => $this->target->id, 'custom_table_id' => $this->registrations->id, 'name' => 'Datenblatt', 'body' => '<p>{{name}}</p>']);
        $problems = fn (array $item): string => implode(' ', $this->compile([['name' => 'Neu', 'table' => 'anmeldungen', ...$item]])['problems']);

        $this->assertStringContainsString('gibt es in der App schon', implode(' ', $this->compile([['name' => 'datenblatt', 'table' => 'anmeldungen']])['problems']));
        $this->assertStringContainsString('keine aktive Tabelle der App', $problems(['table' => 'kassen']));
        $this->assertStringContainsString('kein Dateifeld', $problems(['file_field' => 'foto']));
        $this->assertStringContainsString('unbekanntes Grundgerüst', $problems(['kind' => 'plakat']));
        $this->assertStringContainsString('„Neu“:', $problems(['file_name' => 'x-{{gibtsnicht}}']));

        $this->assertStringContainsString('„Neu“:', $problems(['body' => '<p>{{gibtsnicht}}</p>']));
        $this->assertStringContainsString('Betreff:', $problems(['body' => '<p>{{name}}</p>', 'email_subject' => '{{gibtsnicht}}']));
        $this->assertStringContainsString('länger als', $problems(['body' => str_repeat('x', TemplatesStep::MAX_BODY + 1)]));

        // Positionen sind nur Abschnitte von Kind-Tabellen; ein Abschnitt eines Felds ist eine Bedingung.
        $this->service()->createTable(['app_id' => $this->target->id, 'name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'anmeldung', 'label' => 'Anmeldung', 'type' => 'relation', 'options' => ['table' => 'anmeldungen', 'display_field' => 'nummer']],
        ]);
        $this->assertSame('Ohne Empfänger · 1 Platzhalter · Positionen aus kurse', TemplatesStep::contentSummary(['table' => 'anmeldungen', 'body' => '{{#name}}{{nummer}}{{/name}}{{#kurse}}x{{/kurse}}']));

        $compiled = $this->compile([['name' => 'Neu', 'table' => 'anmeldungen']]);
        $this->assertSame([], $compiled['problems']);
        $new = collect($compiled['definition']['documents'])->firstWhere('name', 'Neu');
        $this->assertSame([TemplatesStep::EMPTY_BODY, false], [$new['body'], $new['is_active']], 'Einträge ohne Inhalt (vor B-245): leer ist die Vorgabe.');

        $step = app(TemplatesStep::class);
        $this->assertTrue($step->allows(new ChangeStep('document:x', 'document', ChangeStep::CREATE, 'x', 'x', target: ['is_active' => false])));
        $this->assertFalse($step->allows(new ChangeStep('document:x', 'document', ChangeStep::CREATE, 'x', 'x', target: ['is_active' => true])));
        $this->assertFalse($step->allows(new ChangeStep('document:x', 'document', ChangeStep::UPDATE, 'x', 'x', [['attr' => 'body', 'from' => '', 'to' => 'x']])));
        $this->assertFalse($step->allows(new ChangeStep('document:x:delete', 'document', ChangeStep::DELETE, 'x', 'x')));
    }

    public function test_who_may_use_the_step(): void
    {
        $assistant = app(AppPartAssistant::class);

        $this->assertTrue($assistant->availableFor($this->designer(), $this->target->id, 'templates'));
        $this->assertFalse($assistant->availableFor($this->designer(['assistant.design', 'documents.generate'], 'ohne_verwalten'), $this->target->id, 'templates'), 'Braucht das Recht wie von Hand.');
        $this->assertFalse($assistant->availableFor($this->designer(['documents.manage'], 'ohne_gestalten'), $this->target->id, 'templates'));
    }

    /**
     * Antwort des Vorlagen-Assistenten.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function written(string $body, array $overrides = []): array
    {
        return [...[
            'kind' => 'template', 'question' => '', 'name' => 'Bestätigung', 'recipient' => '', 'body' => $body,
            'file_name' => 'Anmeldung-{{nummer}}', 'email_to' => '', 'email_subject' => '', 'email_body' => '', 'note' => 'Bestätigung als Brief.',
        ], ...$overrides];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array{definition: array<string, mixed>|null, problems: list<string>}
     */
    private function compile(array $items): array
    {
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $this->target->id, 'mode' => AgentMode::Design->value, 'title' => 'Vorlagen', 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => 'templates', 'subject' => (string) $this->target->id],
        ]);

        return app(AppPartProposal::class)->compile($items, AgentContext::of($session, $this->admin));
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
    private function designer(array $permissions = ['assistant.design', 'documents.manage'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
