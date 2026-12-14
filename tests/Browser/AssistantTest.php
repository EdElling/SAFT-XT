<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Ai\Agent\AgentMode;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use Laravel\Dusk\Browser;
use Spatie\Permission\PermissionRegistrar;
use Tests\DuskTestCase;

/**
 * Fenster hinter „?“ mit den Reitern Hilfe und Assistent · Daten (B-051 A1a) und das Andockfenster der
 * Formular-Assistenten (B-211), Bereich KIA. Die KI-Antwort lässt sich im Dusk-Server nicht fälschen: Gespräche entstehen
 * hier aus gespeicherten Nachrichten, die Anfrage an den Anbieter prüfen die Feature-Tests.
 */
class AssistantTest extends DuskTestCase
{
    private const string WITH_DATA = 'daten@example.com';

    private const string HELP_ONLY = 'hilfe@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        // Eingerichtet heisst nur „Anbieter gewählt“; ohne Frage geht keine Anfrage hinaus.
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->ai_help_enabled = true;
        $settings->save();

        $app = App::query()->firstOrFail();
        $profile = Role::create(['name' => 'hilfe', 'guard_name' => 'web', 'app_id' => null]);
        $profile->givePermissionTo('help.assistant');
        $dataRole = Role::create(['name' => 'assistent-daten', 'guard_name' => 'web', 'app_id' => $app->id]);
        $dataRole->givePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->person(self::WITH_DATA, $app)->assignRole($profile, $dataRole);
        $this->person(self::HELP_ONLY, $app)->assignRole($profile);
    }

    private function person(string $email, App $app): User
    {
        $user = $this->activeUser($email);
        $user->forceFill(['current_app_id' => $app->id])->save();

        return $user;
    }

    private function openPanel(Browser $browser): Browser
    {
        return $browser->waitFor('[data-help-button]', 15)
            ->click('[data-help-button]')
            ->waitFor('[data-help-assistant]', 15);
    }

    /** KIA-19: Hilfe und Assistent · Daten haben je einen Knopf und ein Fenster (P6a.2a). */
    public function test_help_and_the_data_assistant_have_their_own_buttons(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->openPanel($this->login($browser, self::WITH_DATA))
                ->assertSee('Hilfe-Assistent')
                ->assertVisible('[data-help-input]')
                ->assertMissing('[data-assistant-intro]')
                ->assertMissing('[data-assistant-tabs]')
                ->refresh()
                ->waitFor('[data-assistant-button]', 15)
                ->click('[data-assistant-button]')
                ->waitFor('[data-assistant-intro]', 15)
                ->assertVisible('[data-assistant-input]')
                ->assertVisible('[data-assistant-sessions]')
                ->assertMissing('[data-help-input]');
        });
    }

    /** KIA-19 */
    public function test_without_the_app_permission_there_is_no_data_assistant_button(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->openPanel($this->login($browser, self::HELP_ONLY))
                ->assertVisible('[data-help-input]')
                ->assertMissing('[data-assistant-button]')
                ->assertMissing('[data-assistant-chat]');
        });
    }

    /** KIA-24: Das Fenster steht neben dem Editor, der bedienbar bleibt; schmal liegt es darüber. */
    public function test_the_report_assistant_sits_next_to_the_editor(): void
    {
        $this->superAdmin();
        $overlap = 'const d = document.querySelector("[data-assistant-dock-panel]").getBoundingClientRect();'
            .' const e = document.querySelector("[data-report-designer]").getBoundingClientRect(); return Math.round(e.right - d.left);';

        $this->browse(function (Browser $browser) use ($overlap): void {
            $this->login($browser, 'admin@example.com')->script('localStorage.clear()');
            $browser->visit('/admin/reports/create')
                // Beim Anlegen offen, mit Einführung und „Vorschlagen“.
                ->waitFor('[data-assistant-dock-panel]', 15)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Auswertung beschreiben (KI-Assistent)')
                ->assertVisible('[data-assistant-dock-intro]')
                ->assertSeeIn('[data-assistant-dock-submit]', 'Vorschlagen');
            $this->assertLessThanOrEqual(0, $browser->script($overlap)[0], 'Editor und Fenster überlappen nicht.');

            // Der Editor bleibt bedienbar, während das Fenster offen ist.
            $browser->type('input[id="form.name"]', 'Neben dem Assistenten')
                ->click('[data-assistant-dock-close]')
                ->waitUntilMissing('[data-assistant-dock-panel]', 5)
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5);

            // Schmal: das Fenster liegt über dem Editor.
            $browser->resize(900, 1000)->pause(300);
            $this->assertGreaterThan(0, $browser->script($overlap)[0]);
            $browser->resize(1400, 1000);
        });
    }

    /** KIA-25: Eine offene Rückfrage aus einem gespeicherten Gespräch: „Ja, so machen“ und „Antworten“. */
    public function test_a_stored_question_offers_to_confirm(): void
    {
        $admin = $this->superAdmin();
        app(DynamicSchemaService::class)->createTable(['name' => 'kurse', 'label' => 'Kurse'], [['name' => 'titel', 'label' => 'Titel', 'type' => 'string']]);
        $report = Report::create(['name' => 'Kurse', 'owner_id' => $admin->id, 'definition' => [
            'base' => (int) CustomTable::query()->where('name', 'kurse')->value('id'),
            'fields' => [['key' => 't', 'path' => [], 'field' => (int) CustomTable::query()->where('name', 'kurse')->sole()->fields()->value('id')]],
            'groups' => [], 'measures' => [], 'columns' => ['t'], 'visual' => ['type' => 'table'],
        ]]);
        $this->storedConversation($admin, 'reports', $report->id, [
            ['user', 'Anzahl Kurse je Lehrperson mit mehr als drei Kursen', null, []],
            ['assistant', 'Einen Filter auf die Anzahl gibt es nicht. Soll ich alle Lehrpersonen mit ihrer Anzahl absteigend zeigen?', 'question', []],
        ]);

        $this->browse(function (Browser $browser) use ($report): void {
            $this->login($browser, 'admin@example.com')->script('localStorage.clear()');
            $browser->visit("/admin/reports/{$report->id}/edit")
                ->waitForText('Kurse', 15)
                // Beim Bearbeiten zu, der Knopf öffnet es mit dem Gespräch.
                ->assertMissing('[data-assistant-dock-panel]')
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-entry="user"]', 'Anzahl Kurse je Lehrperson')
                ->assertSeeIn('[data-assistant-dock-entry="question"]', 'absteigend zeigen?')
                ->assertSeeIn('[data-assistant-confirm]', 'Ja, so machen')
                ->assertSeeIn('[data-assistant-dock-submit]', 'Antworten')
                ->assertAttribute('[data-assistant-dock-input]', 'placeholder', 'Antwort eingeben – leer lassen heisst „Ja, so machen“')
                ->click('[data-assistant-dock-reset]')
                ->waitFor('[data-assistant-dock-intro]', 5)
                ->assertMissing('[data-assistant-confirm]')
                ->assertSeeIn('[data-assistant-dock-submit]', 'Vorschlagen');
        });
    }

    /** KIA-34: Eine Rückfrage mit Antworten zeigt sie als Knöpfe statt „Ja, so machen“ (B-252). */
    public function test_a_stored_question_with_answers_offers_buttons(): void
    {
        $admin = $this->superAdmin();
        app(DynamicSchemaService::class)->createTable(['name' => 'kurse', 'label' => 'Kurse'], [['name' => 'titel', 'label' => 'Titel', 'type' => 'string']]);
        $report = Report::create(['name' => 'Kurse', 'owner_id' => $admin->id, 'definition' => [
            'base' => (int) CustomTable::query()->where('name', 'kurse')->value('id'),
            'fields' => [['key' => 't', 'path' => [], 'field' => (int) CustomTable::query()->where('name', 'kurse')->sole()->fields()->value('id')]],
            'groups' => [], 'measures' => [], 'columns' => ['t'], 'visual' => ['type' => 'table'],
        ]]);
        $this->storedConversation($admin, 'reports', $report->id, [
            ['user', 'Kurse übersichtlicher', null, []],
            ['assistant', 'Wie sollen die Kurse gruppiert werden?', 'question', ['options' => ['Je Titel', 'Je Monat']]],
        ]);

        // Ein Klick ginge an den Anbieter; dass er als Antwort ankommt, prüfen die Feature-Tests (ReportAssistantTest).
        $this->browse(function (Browser $browser) use ($report): void {
            $this->login($browser, 'admin@example.com')->script('localStorage.clear()');
            $browser->visit("/admin/reports/{$report->id}/edit")
                ->waitForText('Kurse', 15)
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-entry="question"]', 'Wie sollen die Kurse gruppiert werden?')
                ->assertSeeIn('[data-assistant-dock-entry="question"] .saft-help-options', 'Je Titel')
                ->assertSeeIn('[data-assistant-dock-entry="question"] .saft-help-options', 'Je Monat')
                ->assertMissing('[data-assistant-confirm]')
                ->assertSeeIn('[data-assistant-dock-submit]', 'Antworten')
                ->assertAttribute('[data-assistant-dock-input]', 'placeholder', 'Antwort wählen oder eingeben – leer lassen heisst die erste Antwort');
        });
    }

    /** KIA-26: Tabelle anpassen: Ein wartender Vorschlag übersteht das Neuladen und wird mit „Übernehmen“ ausgeführt. */
    public function test_a_waiting_table_proposal_is_applied(): void
    {
        $admin = $this->superAdmin();
        app(DynamicSchemaService::class)->createTable(['name' => 'vereine', 'label' => 'Vereine'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $table = CustomTable::query()->where('name', 'vereine')->sole();
        $session = $this->storedConversation($admin, 'tables_edit', $table->id, [
            ['user', 'Bitte ein Fahnen-Symbol', null, []],
            ['assistant', __('tables_assistant.conversation.proposal'), 'answer', ['lines' => ['Symbol „flag“'], 'pending' => true]],
        ]);
        $session->forceFill(['draft' => ['history' => [], 'pending' => ['icon' => 'heroicon-o-flag', 'add' => [], 'change' => []]]])->save();

        $this->browse(function (Browser $browser) use ($table): void {
            $this->login($browser, 'admin@example.com')->script('localStorage.clear()');
            $browser->visit("/admin/table-designer/{$table->id}/edit")
                ->waitForText('Vereine', 15)
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Mit KI anpassen: Vereine')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Symbol „flag“')
                ->click('[data-assistant-apply]')
                ->waitForText('Alle Änderungen übernommen.', 15)
                // Nach dem Neuladen bleibt das Fenster offen (der Browser merkt es sich) und zeigt das Gespräch weiter.
                ->waitFor('[data-assistant-dock-panel]', 10)
                ->waitForTextIn('[data-assistant-dock-panel]', 'Übernommen.', 10)
                ->assertMissing('[data-assistant-apply]');
        });

        $this->assertSame('heroicon-o-flag', $table->fresh()?->icon);
    }

    /**
     * Gespräch eines Formular-Assistenten wie aus dem Chat gespeichert (FormAssistantSessions).
     *
     * @param  list<array{0: string, 1: string, 2: string|null, 3: array<string, mixed>}>  $messages
     */
    private function storedConversation(User $user, string $assistant, int $subject, array $messages): AssistantSession
    {
        $session = AssistantSession::query()->create([
            'user_id' => $user->id, 'app_id' => App::query()->value('id'), 'mode' => AgentMode::Design->value,
            'context' => ['assistant' => $assistant, 'subject' => (string) $subject],
            'title' => $messages[0][1], 'language' => 'de',
        ]);

        foreach ($messages as [$role, $text, $kind, $meta]) {
            $session->assistant_messages()->create([
                'role' => $role, 'kind' => $kind,
                'blocks' => [$meta === [] ? ['type' => 'text', 'text' => $text] : ['type' => 'text', 'text' => $text, 'meta' => $meta]],
            ]);
        }

        return $session;
    }
}
