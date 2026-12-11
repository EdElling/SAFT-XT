<?php

declare(strict_types=1);

namespace Tests\Feature\Documents;

use App\Documents\Assistant\TemplateAssistant;
use App\Filament\Resources\DocumentTemplates\Pages\CreateDocumentTemplate;
use App\Filament\Resources\DocumentTemplates\Pages\EditDocumentTemplate;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\Role;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use Database\Seeders\GitarrenshopDemoSeeder;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** KI-Assistent für Dokumentvorlagen (B-124, D2a) – mit Modell-Attrappe, ohne Netz. */
class TemplateAssistantTest extends DynamicDataTestCase
{
    private FakeAssistantClient $fake;

    private CustomTable $receipts;

    private DocumentTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        Storage::fake('local');
        $this->seed(GitarrenshopDemoSeeder::class);
        $this->receipts = CustomTable::query()->where('name', 'gitarren_belege')->sole();
        $this->template = DocumentTemplate::query()->where('uuid', GitarrenshopDemoSeeder::INVOICE_TEMPLATE)->sole();

        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->ai_send_choices = false;
        $settings->save();

        $this->fake = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->fake);
    }

    /** @return array<string, string> */
    private function proposal(string $body, array $overrides = []): array
    {
        return [...[
            'kind' => 'template', 'question' => '', 'name' => 'Mahnung', 'recipient' => "{{kunde_id}}\n{{kunde_id.ort}}",
            'body' => $body, 'file_name' => 'Mahnung-{{belegnummer}}', 'email_to' => '', 'email_subject' => '', 'email_body' => '',
            'note' => 'Mahnung mit offenen Positionen.',
        ], ...$overrides];
    }

    public function test_proposal_replaces_the_template_in_the_form_and_can_be_undone(): void
    {
        $this->actingAs($this->superAdmin());
        $this->fake->push($this->proposal("<h1>Mahnung {{belegnummer}}</h1>\n{{#gitarren_buchungen}}<p>{{artikel_id}}</p>{{/gitarren_buchungen}}"));
        $original = $this->template->body;

        $page = Livewire::test(EditDocumentTemplate::class, ['record' => $this->template->getKey()])
            ->assertSee(__('documents.assistant.title'))
            ->set('assistantPrompt', 'Mahnung statt Rechnung')
            ->call('askAssistant')
            // Eingerückt übernommen wie die Grundgerüste (B-260).
            ->assertSet('data.body', "<h1>Mahnung {{belegnummer}}</h1>\n{{#gitarren_buchungen}}\n    <p>{{artikel_id}}</p>\n{{/gitarren_buchungen}}\n")
            ->assertSet('data.recipient', "{{kunde_id}}\n{{kunde_id.ort}}")
            ->assertSet('data.file_name', 'Mahnung-{{belegnummer}}')
            ->assertSet('data.name', 'Rechnung')
            ->assertSee('Mahnung mit offenen Positionen.');

        $this->assertSame($original, $this->template->fresh()->body, 'Gespeichert wird erst mit Speichern.');

        // Nur Struktur und Vorlage gehen an die KI, nie Datensätze; Auswahlwerte nur mit der Einstellung.
        $sent = $this->fake->sentText();
        $this->assertStringContainsString('gitarren_buchungen', $sent);
        $this->assertStringContainsString('Mahnung statt Rechnung', $sent);
        $this->assertStringNotContainsString('V-2025-001', $sent);
        $this->assertStringNotContainsString('"choices"', $sent);

        $page->call('undoAssistant')->assertSet('data.body', $original)->assertSet('data.file_name', $this->template->file_name);

        // Neu geladen: das Gespräch zur Vorlage ist noch da, „Rückgängig“ nicht mehr.
        Livewire::test(EditDocumentTemplate::class, ['record' => $this->template->getKey()])
            ->assertSee('Mahnung mit offenen Positionen.')
            ->assertSee(__('assistant.chat.undone'))
            ->assertDontSeeHtml('data-assistant-dock-undo');

        $log = Activity::query()->where('event', 'assistant')->latest('id')->firstOrFail();
        $this->assertSame(['documents', 'Mahnung statt Rechnung', 'template'], [$log->log_name, $log->attribute_changes['attributes']['anfrage'], $log->attribute_changes['attributes']['ergebnis']]);
    }

    public function test_errors_and_pdf_warnings_go_back_once_for_correction(): void
    {
        $user = $this->superAdmin();
        $this->fake
            ->push($this->proposal('<div style="display: flex">{{gibtsnicht}}</div>'))
            ->push($this->proposal('<table><tr><td>{{belegnummer}}</td></tr></table>'));

        $result = app(TemplateAssistant::class)->propose($user, $this->receipts, 'Mahnung', []);

        $this->assertSame('template', $result->status);
        $correction = (string) end($this->fake->requests[1]['messages'])['content'];
        $this->assertStringContainsString('gibtsnicht', $correction);
        $this->assertStringContainsString('Flexbox', $correction);
    }

    public function test_question_and_new_template_with_name(): void
    {
        $this->actingAs($this->superAdmin());
        $this->fake
            ->push(['kind' => 'question', 'question' => 'Mit oder ohne Positionen?', 'options' => ['Ohne Positionen', 'Mit Positionen'], 'name' => '', 'recipient' => '', 'body' => '', 'file_name' => '', 'email_to' => '', 'email_subject' => '', 'email_body' => '', 'note' => ''])
            ->push($this->proposal('<p>{{belegnummer}}</p>'));

        // Ohne Grundtabelle: Hinweis statt Anfrage.
        $page = Livewire::test(CreateDocumentTemplate::class)
            ->fillForm(['app_id' => $this->receipts->app_id])
            ->assertSee(__('documents.assistant.choose_table'))
            ->set('assistantPrompt', 'Mahnung')
            ->call('askAssistant')
            ->assertSet('assistantError', __('documents.assistant.choose_table'));
        $this->assertCount(0, $this->fake->requests);

        $page->fillForm(['custom_table_id' => $this->receipts->id])
            ->set('assistantPrompt', 'Mahnung')
            ->call('askAssistant')
            ->assertSet('assistantAwaitsAnswer', true)
            ->assertSee('Mit oder ohne Positionen?')
            // Antworten als Knöpfe (B-252): ein Klick ist die Antwort an das Modell.
            ->assertSeeHtml('data-assistant-dock-answer')
            ->assertDontSeeHtml('data-assistant-confirm')
            ->call('answerAssistant', 'Ohne Positionen')
            ->assertSet('data.name', 'Mahnung')
            ->assertSet('data.body', "<p>{{belegnummer}}</p>\n");

        $this->assertCount(3, $this->fake->requests[1]['messages'], 'Anfrage, Rückfrage und Antwort im Verlauf.');
        $this->assertStringContainsString('Ohne Positionen', (string) end($this->fake->requests[1]['messages'])['content']);

        // Beim ersten Speichern gehört das Gespräch zur neuen Vorlage.
        $page->call('create')->assertHasNoFormErrors();
        $created = DocumentTemplate::query()->where('name', 'Mahnung')->sole();
        $this->assertEquals(['assistant' => 'templates', 'subject' => (string) $created->id], AssistantSession::query()->sole()->context, 'Schlüssel in beliebiger Reihenfolge (JSON in MySQL).');
    }

    public function test_email_parts_are_taken_over_only_when_proposed_and_checked_like_the_body(): void
    {
        $this->actingAs($this->superAdmin());
        $this->fake
            ->push($this->proposal('<p>{{belegnummer}}</p>'))
            ->push($this->proposal('<p>{{belegnummer}}</p>', ['email_subject' => 'Mahnung {{gibtsnicht}}']))
            ->push($this->proposal('<p>{{belegnummer}}</p>', ['email_subject' => 'Mahnung {{belegnummer}}', 'email_body' => 'Bitte zahlen Sie {{offen | CHF}}.']));
        $to = $this->template->email_to;

        $page = Livewire::test(EditDocumentTemplate::class, ['record' => $this->template->getKey()])
            ->set('assistantPrompt', 'Mahnung ohne E-Mail-Wunsch')
            ->call('askAssistant')
            ->assertSet('data.email_subject', $this->template->email_subject)
            ->set('assistantPrompt', 'Mahnung per E-Mail')
            ->call('askAssistant')
            ->assertSet('data.email_to', $to)
            ->assertSet('data.email_subject', 'Mahnung {{belegnummer}}')
            ->assertSet('data.email_body', 'Bitte zahlen Sie {{offen | CHF}}.');

        // Fehler im Betreff gehen zur Korrektur zurück; die E-Mail des Formulars geht als Stand mit.
        $this->assertStringContainsString('gibtsnicht', (string) end($this->fake->requests[2]['messages'])['content']);
        $this->assertStringContainsString('Rechnung {{belegnummer}}', (string) end($this->fake->requests[1]['messages'])['content']);

        $page->call('undoAssistant')->assertSet('data.email_subject', $this->template->email_subject)->assertSet('data.email_body', $this->template->email_body);
    }

    public function test_the_answer_schema_has_no_unions(): void
    {
        $unions = array_filter(TemplateAssistant::schema()['properties'], static fn (array $p): bool => is_array($p['type'] ?? null) || isset($p['anyOf']));

        $this->assertSame([], $unions, 'Grenze des Anbieters: ProposalSchema::MAX_UNIONS.');
        $this->assertSame(['type' => 'array', 'items' => ['type' => 'string']], TemplateAssistant::schema()['properties']['options']);
        $this->assertSame(array_keys(TemplateAssistant::schema()['properties']), TemplateAssistant::schema()['required']);
    }

    public function test_needs_its_own_app_permission_and_the_switched_on_assistant(): void
    {
        $role = Role::query()->create(['name' => 'vorlagen', 'guard_name' => 'web', 'app_id' => $this->receipts->app_id]);
        $role->givePermissionTo('documents.manage');
        $user = $this->userWithPermissions();
        $user->assignRole($role);

        $this->assertFalse(TemplateAssistant::availableFor($user->fresh(), $this->receipts->app_id), 'Verwalten allein genügt nicht.');

        $role->givePermissionTo(TemplateAssistant::PERMISSION);
        $this->assertTrue(TemplateAssistant::availableFor($user->fresh(), $this->receipts->app_id));
        $this->assertFalse(TemplateAssistant::availableFor($user->fresh(), $this->receipts->app_id + 999), 'Nur in der App der Rolle.');

        $this->actingAs($user->fresh());
        Livewire::test(EditDocumentTemplate::class, ['record' => $this->template->getKey()])->assertSee(__('documents.assistant.title'));

        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = false;
        $settings->save();
        $this->assertFalse(TemplateAssistant::availableFor($user->fresh(), $this->receipts->app_id));
    }
}
