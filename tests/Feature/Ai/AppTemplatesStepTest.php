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
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Fakes\FakeAgentClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Assistent · Gestalten, Schritt Dokumentvorlagen (B-051 P6b.1b, APPS.md §7.1.3, Nr. 71): neue Vorlagen als Hülle –
 * Name, Grundtabelle, Grundgerüst, Dateiname, Ablagefeld, inaktiv; vorhandene Vorlagen bleiben.
 */
class AppTemplatesStepTest extends DynamicDataTestCase
{
    use FakesDatabaseBackup;

    private FakeAgentClient $fake;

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
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        $this->target = App::query()->findOrFail($this->projects()->app_id);
        $this->registrations = $this->service()->createTable(['app_id' => $this->target->id, 'name' => 'anmeldungen', 'label' => 'Anmeldungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true, 'is_unique' => true],
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'bestaetigung', 'label' => 'Bestätigung', 'type' => 'file', 'options' => ['kinds' => ['pdf'], 'max_files' => 1]],
            ['name' => 'foto', 'label' => 'Foto', 'type' => 'file', 'options' => ['kinds' => ['images'], 'max_files' => 1]],
        ]);
    }

    public function test_a_template_shell_is_created_inactive_with_skeleton_file_name_and_file_field(): void
    {
        DocumentTemplate::query()->create(['app_id' => $this->target->id, 'custom_table_id' => $this->registrations->id, 'name' => 'Datenblatt', 'body' => '<p>{{name}}</p>', 'is_active' => true]);
        $baselines = AppBaseline::query()->where('app_id', $this->target->id)->count();
        $designer = $this->designer();

        $this->fake
            ->tool('template_set', ['name' => 'Anmeldebestätigung', 'table' => 'anmeldungen', 'kind' => 'letter', 'file_field' => 'bestaetigung'])
            ->tool('design_check')
            ->tool('propose_design')
            ->text('Mit **Vorlagen anlegen** entsteht die Vorlage.');

        $this->actingAs($designer);
        $session = $this->turn(app(AppPartAssistant::class)->ask($designer, null, $this->target->id, 'templates', 'Eine Anmeldebestätigung als Brief'), $designer);

        $tools = $this->fake->toolNames(0);
        sort($tools);
        $this->assertSame(['ask_user', 'design_check', 'propose_design', 'template_remove', 'template_set'], $tools);
        $system = collect($this->fake->calls[0]['system'])->pluck('text')->implode("\n");
        $this->assertStringContainsString('"name":"Datenblatt","table":"anmeldungen","active":true', $system);
        $this->assertStringContainsString('"anmeldungen":["bestaetigung"]', $system);
        $this->assertStringContainsString('the button "Vorlagen anlegen"', $system);
        $this->assertTrue($this->toolResult(1)['valid'], implode(' ', $this->toolResult(1)['problems']));
        $this->assertTrue($this->toolResult(2)['proposed']);

        $plan = app(AppPartProposal::class)->compile(AppPartProposal::items($session->refresh()), AgentContext::of($session, $designer))['plan'];
        $this->assertSame([['document', ChangeStep::CREATE, 'Anmeldebestätigung']], array_map(static fn (ChangeStep $s): array => [$s->kind, $s->action, $s->label], $plan->steps));

        $item = $this->drive(app(AppPartAssistant::class)->apply($designer, $session), $designer);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('Angewendet: 1 Vorlage.', $item->message);

        $template = DocumentTemplate::query()->where('name', 'Anmeldebestätigung')->sole();
        $this->assertSame([$this->target->id, $this->registrations->id, false, 'bestaetigung', DocumentTemplate::FORMAT_PDF], [$template->app_id, $template->custom_table_id, $template->is_active, $template->file_field, $template->formats]);
        $this->assertStringContainsString('{{nummer}}', (string) $template->file_name);
        $this->assertNotSame('', (string) $template->body, 'Grundgerüst Brief wie im Formular.');
        $this->assertNull($template->email_to);
        $this->assertTrue(DocumentTemplate::query()->where('name', 'Datenblatt')->sole()->is_active, 'Vorhandene Vorlage bleibt.');
        $this->assertSame($baselines, AppBaseline::query()->where('app_id', $this->target->id)->count(), 'Lokale Anpassung.');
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

        $compiled = $this->compile([['name' => 'Neu', 'table' => 'anmeldungen']]);
        $this->assertSame([], $compiled['problems']);
        $new = collect($compiled['definition']['documents'])->firstWhere('name', 'Neu');
        $this->assertSame([TemplatesStep::EMPTY_BODY, false], [$new['body'], $new['is_active']], 'Leer ist die Vorgabe.');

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
