<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\DesignStepProfile;
use App\Ai\Design\AutomationStep;
use App\Ai\FormAssistant\AppModelAssistant;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Proposals\AppPartProposal;
use App\Apps\Concept\AppConcepts;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Models\App;
use App\Models\AppConcept;
use App\Models\AppTestData;
use App\Models\AppTestDataRecord;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\Role;
use App\Models\User;
use App\Processes\Patterns\PatternSettings;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * App gestalten (Bereich FAP, B-051 P6b.1a und P6b.1b, B-241). Die KI-Antwort lässt sich im Dusk-Server nicht fälschen: Gespräch und
 * Vorschlag entstehen als KI-Attrappe aus gespeicherten Nachrichten und einem eingefrorenen Entwurf, wie ihn
 * `propose_model` hinterlässt. Alle Bezeichnungen sind in den vier Sprachen gesetzt, damit das Anwenden nichts zu
 * übersetzen hat und keine Anfrage an den Anbieter geht. Das Gespräch mit dem Modell prüfen die Feature-Tests.
 */
class AppDesignTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // Eingerichtet heisst nur „Anbieter gewählt“; ohne Frage geht keine Anfrage hinaus.
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();

        $this->admin = $this->superAdmin(self::ADMIN);
    }

    /** FAP-19: Neue App: Vorschau des Vorschlags, „App erzeugen“, danach auf der Seite der neuen App. */
    public function test_a_proposed_new_app_is_previewed_and_created(): void
    {
        $session = $this->proposedSession(null, 'Kursverwaltung mit Anmeldungen', [
            'app' => ['name' => self::label('Kurse'), 'description' => self::label('Kurse und Anmeldungen'), 'prefix' => 'kurse', 'icon' => 'academic-cap'],
            'tables' => [
                ['name' => 'kurse_kurse', 'label' => self::label('Kurse'), 'icon' => 'academic-cap', 'fields' => [
                    ['name' => 'titel', 'label' => self::label('Titel'), 'type' => 'string', 'required' => true],
                    ['name' => 'summe', 'label' => self::label('Summe'), 'type' => 'computed', 'formula' => 'sum(kurse_anmeldungen.betrag)', 'precision' => 12, 'scale' => 2],
                ]],
                ['name' => 'kurse_anmeldungen', 'label' => self::label('Anmeldungen'), 'icon' => 'users', 'fields' => [
                    ['name' => 'kurs_id', 'label' => self::label('Kurs'), 'type' => 'relation', 'relation_table' => 'kurse_kurse', 'relation_display' => ['titel'], 'required' => true],
                    ['name' => 'betrag', 'label' => self::label('Betrag'), 'type' => 'decimal', 'precision' => 10, 'scale' => 2],
                ]],
            ],
        ], 'Die App „Kurse“ hat zwei Tabellen. Mit „App erzeugen“ auf der Seite entsteht sie.');

        $this->browse(function (Browser $browser) use ($session): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/apps')->waitForText('Neue App gestalten', 15)
                ->clickLink('Neue App gestalten')
                ->waitFor('[data-app-design="new"]', 15)
                ->assertSee('Neue App gestalten')
                // Die Seite beginnt mit einem leeren Gespräch; der Entwurf wird aus der Liste geöffnet (B-278).
                ->click('[data-design-draft="'.$session->id.'"]')
                ->waitFor('[data-design-step="datamodel"][data-state="proposed"]', 15)
                // Die Schritte nach dem Datenmodell gibt es erst an der erzeugten App (P6b.1b), auch „Automatisierung“ (P6b.3a).
                ->assertAttribute('[data-design-step="reports"]', 'data-state', 'after_create')
                ->assertAttribute('[data-design-step="automation"]', 'data-state', 'after_create')
                ->assertSeeIn('[data-design-drafts]', 'Kursverwaltung mit Anmeldungen')
                ->assertSeeIn('[data-design-app-name]', 'Kurse')
                ->assertSeeIn('[data-design-app-name]', 'kurse')
                ->assertPresent('[data-design-pending]')
                ->assertSeeIn('[data-design-table="kurse_kurse"]', 'sum(kurse_anmeldungen.betrag)')
                ->waitFor('[data-design-preview] .saft-data-model svg', 20)
                // Das Gespräch im Andockfenster: Antwort mit den Zeilen von SAFT und dem Knopf wie auf der Seite.
                ->waitFor('[data-assistant-dock-panel]', 10)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Mit „App erzeugen“ auf der Seite entsteht sie.')
                ->assertSeeIn('[data-assistant-dock-lines]', '2 Tabellen, 4 Felder')
                ->assertSeeIn('[data-assistant-apply]', 'App erzeugen');

            $this->clickVisibleButton($browser, 'App erzeugen');
            $browser->waitFor('.fi-modal-window input[id$="prefix"]', 15)
                ->assertInputValue('.fi-modal-window input[id$="prefix"]', 'kurse');
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('App erzeugen'));
            $browser->waitForText('App „Kurse“ erzeugt.', 60)
                ->waitFor('[data-app-design]:not([data-app-design="new"])', 30)
                ->assertSee('App gestalten: Kurse')
                ->assertAttribute('[data-design-step="datamodel"]', 'data-state', 'done');
        });

        $app = App::query()->where('prefix', 'like', 'kurse%')->sole();
        $this->assertTrue($app->is_active);
        $this->assertSame(['kurse_anmeldungen', 'kurse_kurse'], CustomTable::query()->where('app_id', $app->id)->orderBy('name')->pluck('name')->all());
        $this->assertSame($app->id, AppModelProposal::meta($session->refresh(), 'created_app_id'));
    }

    /** FAP-30: Fachkonzept einer neuen App aus einer Datei, danach als Text ersetzt: zwei Fassungen; „Vergrössern“. */
    public function test_a_business_concept_is_uploaded_and_replaced(): void
    {
        $path = storage_path('framework/testing/verein-konzept.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, "# Vereinsverwaltung\n\nDer Verein verwaltet **Mitglieder** und ihre Beiträge.\n");

        $this->browse(function (Browser $browser) use ($path): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/app-design')
                ->waitFor('[data-app-design="new"]', 15)
                ->assertPresent('[data-design-concept-empty]')
                ->assertSeeIn('[data-design-drafts]', 'Noch keine Entwürfe.');

            $this->clickVisibleButton($browser, 'Fachkonzept hinterlegen');
            $browser->waitFor('.fi-modal-window .filepond--root', 15)
                ->attach('.fi-modal-window .filepond--root input[type="file"]', $path)
                // Die Datei füllt das Textfeld; gespeichert wird der Text.
                ->waitUntil("[...document.querySelectorAll('.fi-modal-window textarea')].some(t => t.value.includes('Mitglieder'))", 30)
                ->waitUntil("document.querySelectorAll('.filepond--item[data-filepond-item-state=\"idle\"], .filepond--item[data-filepond-item-state=\"processing-complete\"]').length >= 1", 30);
            $this->saveConcept($browser);
            $browser->waitForText('Fachkonzept gespeichert.', 15)
                ->waitFor('[data-design-concept-version="1"]', 15)
                ->assertSeeIn('[data-design-concept-version="1"]', 'verein-konzept.md')
                ->assertSeeIn('[data-design-concept]', 'Vereinsverwaltung')
                // Das Konzept einer neuen App beginnt einen Entwurf.
                ->assertPresent('[data-design-drafts] [data-design-draft]');

            $this->clickVisibleButton($browser, 'Fachkonzept ersetzen');
            // Das Textfeld ist mit der geltenden Fassung vorbelegt; ersetzt wird es durch einen anderen Text.
            $visible = "[...document.querySelectorAll('.fi-modal-window textarea')].filter(t => t.offsetParent !== null).pop()";
            $browser->waitUntil("({$visible})?.value.includes('Vereinsverwaltung')", 15)
                ->script("const t = {$visible}; t.value = 'Mitglieder, Beiträge und Anlässe.'; t.dispatchEvent(new Event('input', {bubbles: true}));");
            $this->saveConcept($browser);
            $browser->waitFor('[data-design-concept-version="2"]', 15)
                ->assertSeeIn('[data-design-concept]', 'Anlässe')
                ->assertSeeIn('[data-design-concept-versions]', '2 Fassungen')
                // „Vergrössern“: bildschirmfüllend, mit eigenem Scrollbereich.
                ->click('[data-design-concept-enlarge]')
                ->waitFor('[data-design-concept-full]', 15)
                ->assertSeeIn('[data-design-concept-full]', 'Anlässe')
                ->assertScript("getComputedStyle(document.querySelector('[data-design-concept-full]')).overflowY", 'auto')
                ->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Schliessen'))
                ->waitUntilMissing('[data-design-concept-full]', 15);
        });

        $concepts = AppConcept::query()->orderBy('version')->get();
        $this->assertSame([1, 2], $concepts->pluck('version')->all());
        $this->assertNull($concepts[0]->app_id, 'Bei einer neuen App gehört das Konzept zuerst dem Entwurf.');
        $this->assertNotNull($concepts[0]->assistant_session_id);
        $this->assertTrue(Storage::disk('local')->exists((string) $concepts[0]->source_path), 'Die Originaldatei liegt unter documents/concepts.');
        $this->assertStringStartsWith(AppConcepts::DIRECTORY.'/', (string) $concepts[0]->source_path);
    }

    /** FAP-31: Zeilenaktion „Gestalten“; eine bestehende App wird um eine Tabelle und ein Feld ergänzt. */
    public function test_an_existing_app_is_extended_from_the_row_action(): void
    {
        $app = App::query()->orderBy('id')->firstOrFail();
        $name = $app->getTranslation('name', 'de');
        $vereine = app(DynamicSchemaService::class)->createTable(['app_id' => $app->id, 'name' => 'vereine', 'label' => 'Vereine'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->proposedSession($app->id, 'Anlässe der Vereine', [
            'tables' => [['name' => 'anlaesse', 'label' => self::label('Anlässe'), 'icon' => 'calendar', 'fields' => [
                ['name' => 'verein_id', 'label' => self::label('Verein'), 'type' => 'relation', 'relation_table' => 'vereine', 'relation_display' => ['name'], 'required' => true],
                ['name' => 'datum', 'label' => self::label('Datum'), 'type' => 'date'],
            ]]],
            'fields' => ['vereine' => [['name' => 'ort', 'label' => self::label('Ort'), 'type' => 'string']]],
        ], 'Neu sind die Tabelle „Anlässe“ und das Feld „Ort“. Mit „Ergänzungen anwenden“ auf der Seite kommen sie dazu.');

        $this->browse(function (Browser $browser) use ($app, $name): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/apps')->waitForText($name, 15)
                ->clickAtXPath("//tr[contains(@class, 'fi-ta-row')][contains(., '{$name}')]//*[contains(@class, 'fi-dropdown-trigger')]//button")
                ->pause(400)
                ->clickLink('Gestalten')
                ->waitFor('[data-app-design="'.$app->id.'"]', 15)
                ->assertSee('App gestalten: '.$name)
                ->assertMissing('[data-design-drafts]')
                ->assertAttribute('[data-design-step="datamodel"]', 'data-state', 'proposed')
                // Nur das Neue: die neue Tabelle und das neue Feld der vorhandenen, dazu die geplanten Schritte.
                ->assertSeeIn('[data-design-table="anlaesse"]', 'neue Tabelle')
                ->assertSeeIn('[data-design-table="vereine"]', 'neue Felder')
                ->assertSeeIn('[data-design-table="vereine"]', 'Ort')
                ->assertDontSeeIn('[data-design-table="vereine"]', '(name)')
                ->assertPresent('[data-design-plan-step="table:create"]')
                ->assertPresent('[data-design-plan-step="field:create"]')
                ->assertMissing('[data-design-diagram]');

            $this->clickVisibleButton($browser, 'Ergänzungen anwenden');
            $browser->waitForText('lokale Anpassung', 15);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Ergänzungen anwenden'));
            $browser->waitForText('App ergänzt: 1 Tabelle, 1 Feld.', 60)
                ->waitFor('[data-design-no-preview]', 15)
                ->assertSee('Noch keine Ergänzungen.');
        });

        $this->assertSame($app->id, CustomTable::query()->where('name', 'anlaesse')->value('app_id'));
        $this->assertTrue(CustomField::query()->where('custom_table_id', $vereine->id)->where('name', 'ort')->exists());
    }

    /** FAP-32: Ein Entwurf einer neuen App wird mit Gespräch und Fachkonzept gelöscht; die anderen bleiben. */
    public function test_a_draft_is_deleted_with_its_concept(): void
    {
        $assistant = app(AppModelAssistant::class);
        $keep = $assistant->start($this->admin, null, 'Fuhrpark');
        $drop = $assistant->start($this->admin, null, 'Bibliothek');
        $drop->touch();
        app(AppConcepts::class)->store($this->admin, '# Bibliothek', null, $drop);

        $this->browse(function (Browser $browser) use ($keep, $drop): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/app-design')
                ->waitFor('[data-app-design="new"]', 15)
                ->assertSeeIn('[data-design-drafts]', 'Fuhrpark')
                ->assertSeeIn('[data-design-drafts]', 'Bibliothek')
                // Ein Entwurf wird aus der Liste geöffnet, mit seinem Fachkonzept (B-278).
                ->click('[data-design-draft="'.$drop->id.'"]')
                ->waitForTextIn('[data-design-concept]', 'Bibliothek', 15)
                ->click('[data-design-draft-delete="'.$drop->id.'"]')
                ->waitForText('Entwurf löschen?', 10);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Bestätigen'));
            $browser->waitUntilMissing('[data-design-draft="'.$drop->id.'"]', 15)
                ->assertPresent('[data-design-draft="'.$keep->id.'"]')
                ->assertPresent('[data-design-concept-empty]');
        });

        $this->assertNull(AssistantSession::query()->find($drop->id));
        $this->assertNotNull(AssistantSession::query()->find($keep->id));
        $this->assertSame(0, AppConcept::query()->count());
    }

    /**
     * FAP-37: Schritte Rollen und Dokumentvorlagen mit vorbereiteten Vorschlägen: Vorschau, „Rollen anlegen“ bzw.
     * „Vorlagen anlegen“, danach „Zuletzt angewendet“ – bei Vorlagen mit Link in den Vorlagen-Editor (B-051 P6b.1b).
     * Die Vorlage hat Inhalt vom Vorlagen-Assistenten: Zusammenfassung, Notiz, „Inhalt ansehen“ (B-245).
     */
    public function test_roles_and_templates_with_content_are_applied_and_stay_visible_as_last_applied(): void
    {
        $app = App::query()->orderBy('id')->firstOrFail();
        app(DynamicSchemaService::class)->createTable(['app_id' => $app->id, 'name' => 'vereine', 'label' => 'Vereine'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'aktiv', 'label' => 'Aktiv', 'type' => 'boolean'],
        ]);
        $this->partSession($app, 'roles', [['name' => 'Vereinsvorstand', 'tables' => ['vereine' => ['view', 'update']], 'permissions' => ['reports.view'], 'row_access' => [['table' => 'vereine', 'view' => 'aktiv']]]]);
        $this->partSession($app, 'templates', [[
            'name' => 'Vereinsblatt', 'table' => 'vereine', 'description' => 'Ein Blatt je Verein, per E-Mail.',
            'body' => "<h1>{{name}}</h1>\n{{#aktiv}}<p>Aktiver Verein</p>{{/aktiv}}\n", 'file_name' => 'Verein-{{name}}',
            'email_to' => 'vorstand@example.test', 'email_subject' => 'Vereinsblatt {{name}}', 'note' => 'Blatt mit Name und Status.',
        ]]);

        $this->browse(function (Browser $browser) use ($app): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/app-design?app='.$app->id.'&step=roles')
                ->waitFor('[data-design-step="roles"][data-state="proposed"]', 15)
                ->assertPresent('[data-design-item="Vereinsvorstand"]')
                ->assertPresent('[data-design-role-part="row_access"]')
                ->assertPresent('[data-design-roles-members]')
                ->assertPresent('[data-design-plan-step="role:create"]');

            $this->clickVisibleButton($browser, 'Rollen anlegen');
            $browser->waitForText('ohne Mitglieder', 15);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Rollen anlegen'));
            $browser->waitForText('Angewendet: 1 Rolle.', 60)
                ->waitFor('[data-design-last-applied]', 15)
                ->assertSeeIn('[data-design-last-applied]', 'Zuletzt angewendet am')
                ->assertPresent('[data-design-item="Vereinsvorstand"]')
                ->assertMissing('[data-design-plan-step="role:create"]');

            $browser->visit('/admin/app-design?app='.$app->id.'&step=templates')
                ->waitFor('[data-design-step="templates"][data-state="proposed"]', 15)
                ->assertPresent('[data-design-item="Vereinsblatt"]')
                ->assertSeeIn('[data-design-item-summary]', 'Ohne Empfänger · 1 Platzhalter · E-Mail an vorstand@example.test')
                ->assertSeeIn('[data-design-item-note]', 'Blatt mit Name und Status.')
                ->assertDontSee('Aktiver Verein')
                ->click('[data-design-item-source] summary')
                ->waitForText('Aktiver Verein', 5)
                ->assertSeeIn('[data-design-item-source]', 'Vereinsblatt {{name}}')
                ->assertPresent('[data-design-plan-step="document:create"]');

            $this->clickVisibleButton($browser, 'Vorlagen anlegen');
            $browser->waitForText('inaktiv angelegt (vorher wird gesichert)', 15);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Vorlagen anlegen'));
            $browser->waitForText('Angewendet: 1 Vorlage.', 60)
                ->waitFor('[data-design-item-link]', 15)
                ->assertSeeIn('[data-design-last-applied]', 'Zuletzt angewendet am')
                ->click('[data-design-item-link]')
                ->waitForLocation('/admin/document-templates/'.DocumentTemplate::query()->where('name', 'Vereinsblatt')->value('id').'/edit', 15);
        });

        $role = Role::query()->where('name', 'Vereinsvorstand')->firstOrFail();
        $this->assertSame($app->id, $role->app_id);
        $this->assertSame(0, $role->users()->count());
        $template = DocumentTemplate::query()->where('name', 'Vereinsblatt')->firstOrFail();
        $this->assertFalse($template->is_active);
        $this->assertSame(['Verein-{{name}}', 'vorstand@example.test'], [$template->file_name, $template->email_to]);
    }

    /**
     * FAP-42: Schritt Automatisierung (B-051 P6b.3a) mit vorbereitetem Vorschlag: Kopie eines Musters und neue Gruppe in
     * der Vorschau mit Art, Eckdaten und aufklappbaren Schritten, Plan, „Automatisierung anlegen“, danach „Zuletzt
     * angewendet“; die Kopie ist inaktiv und ohne Freigabe, mit Herkunft.
     */
    public function test_automation_step_creates_a_pattern_copy_and_a_group_inactive(): void
    {
        $app = App::query()->orderBy('id')->firstOrFail();
        app(DynamicSchemaService::class)->createTable(['app_id' => $app->id, 'name' => 'au_antraege', 'label' => 'Anträge'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
        ]);
        Role::query()->create(['name' => 'Antragsleitung', 'guard_name' => 'web', 'app_id' => $app->id]);
        $this->partSession($app, AutomationStep::KEY, [
            ['type' => AutomationStep::GROUP, 'name' => 'Freigaben', 'description' => 'Alles, was jemand freigibt'],
            ['type' => AutomationStep::PATTERN, 'pattern' => 'approval', 'table' => 'au_antraege', 'assignee' => PatternSettings::ROLE, 'role' => 'Antragsleitung', 'days' => 3, 'group' => 'Freigaben', 'description' => 'Die Leitung gibt neue Anträge frei.'],
        ]);

        $this->browse(function (Browser $browser) use ($app): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/app-design?app='.$app->id.'&step=automation')
                ->waitFor('[data-design-step="automation"][data-state="proposed"]', 15)
                ->assertSee('Der Vorschlag ist geprüft und bereit: „Automatisierung anlegen“.')
                ->assertPresent('[data-design-item="Gruppe „Freigaben“"]')
                ->assertPresent('[data-design-item="Freigabe einholen für Anträge"]')
                ->assertSee('Die Leitung gibt neue Anträge frei.')
                ->assertSee('Prozess · Start von Hand an einem Datensatz von „Anträge“ · Zuständig: Rolle „Antragsleitung“ · Frist 3 Tage · Gruppe „Freigaben“ · inaktiv, ohne Freigabe')
                ->click('[data-design-item-steps] summary')
                ->waitForText('Was der Prozess tut', 5)
                ->assertPresent('[data-design-item-steps][open] li')
                ->assertPresent('[data-design-plan-step="automation_group:create"]')
                ->assertPresent('[data-design-plan-step="automation:create"]');

            $this->clickVisibleButton($browser, 'Automatisierung anlegen');
            $browser->waitForText('inaktiv und ohne Freigabe angelegt', 15);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Automatisierung anlegen'));
            $browser->waitForText('Angewendet: 1 Muster, 1 Gruppe.', 60)
                ->waitFor('[data-design-last-applied]', 15)
                ->assertSeeIn('[data-design-last-applied]', 'Zuletzt angewendet am')
                ->assertMissing('[data-design-plan-step="automation:create"]');
        });

        $copy = ProcessDefinition::query()->where('key', 'approval_au_antraege')->firstOrFail();
        $group = ProcessGroup::query()->where('app_id', $app->id)->firstOrFail();
        $this->assertSame([false, null, 'approval', $group->id], [$copy->is_active, $copy->current_version, $copy->pattern, $copy->process_group_id]);
        $this->assertSame('Die Leitung gibt neue Anträge frei.', $copy->getTranslation('description', 'de'));
    }

    /**
     * FAP-45: Schritt Automatisierung (B-051 P6b.3b) mit vorbereitetem Vorschlag: ein Prozess aus Worten und ein
     * Startrecht für eine Rolle; Vorschau mit Art, Name, aufklappbaren Schritten und Startrecht, Plan mit Rollenschritt,
     * „Automatisierung anlegen“. Der Prozess ist inaktiv und ohne Freigabe, die Rolle hat das Startrecht.
     */
    public function test_automation_step_creates_a_process_from_words_and_a_start_right(): void
    {
        $app = App::query()->orderBy('id')->firstOrFail();
        app(DynamicSchemaService::class)->createTable(['app_id' => $app->id, 'name' => 'aw_antraege', 'label' => 'Anträge'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
        ]);
        $role = Role::query()->create(['name' => 'Antragsleitung', 'guard_name' => 'web', 'app_id' => $app->id]);
        $process = ['name' => self::label('Antrag prüfen'), 'description' => self::label('Die Leitung prüft einen Antrag.'), 'kind' => 'process', 'format' => 'saft-process/1',
            'trigger' => ['on' => 'record', 'table' => 'aw_antraege', 'manual' => true],
            'steps' => [['id' => 'ok', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Antragsleitung'], 'title' => 'Antrag prüfen', 'as' => 'ok']]];
        $this->partSession($app, AutomationStep::KEY, [
            ['type' => 'process', 'name' => 'antrag_pruefen', 'definition' => $process],
            ['type' => AutomationStep::START_RIGHT, 'role' => 'Antragsleitung', 'automation' => 'antrag_pruefen'],
        ]);

        $this->browse(function (Browser $browser) use ($app): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/app-design?app='.$app->id.'&step=automation')
                ->waitFor('[data-design-step="automation"][data-state="proposed"]', 15)
                ->assertSee('Der Vorschlag ist geprüft und bereit: „Automatisierung anlegen“.')
                ->assertSee('Antrag prüfen')
                ->assertSee('Die Leitung prüft einen Antrag.')
                ->assertSee('Startrecht für Rolle „Antragsleitung“')
                ->assertSee('darf „antrag_pruefen“ starten')
                ->assertSee('Hinweis: Die Rolle hat noch keine Mitglieder')
                ->click('[data-design-item-steps] summary')
                ->waitForText('Was der Prozess tut', 5)
                ->assertPresent('[data-design-item-steps][open] li')
                ->assertPresent('[data-design-plan-step="automation:create"]')
                ->assertPresent('[data-design-plan-step="role:update"]');

            $this->clickVisibleButton($browser, 'Automatisierung anlegen');
            $browser->waitForText('inaktiv und ohne Freigabe angelegt', 15);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Automatisierung anlegen'));
            $browser->waitForText('Angewendet:', 60)
                ->waitFor('[data-design-last-applied]', 15)
                ->assertSeeIn('[data-design-last-applied]', 'Zuletzt angewendet am')
                ->assertMissing('[data-design-plan-step="role:update"]');
        });

        $created = ProcessDefinition::query()->where('key', 'antrag_pruefen')->firstOrFail();
        $this->assertSame([false, null], [$created->is_active, $created->current_version]);
        $this->assertTrue($role->refresh()->hasPermissionTo('processes.run.antrag_pruefen'));
    }

    /**
     * FAP-38: Schritt Testdaten (B-241): Tabellen in der Reihenfolge der Verknüpfungen, eine Tabelle mit Daten gesperrt,
     * Prüfung der Auswahl, Hinweis über der Liste und am Datensatz, „Testdaten entfernen“ mit Rückfrage. Erzeugen fragt
     * die KI und lässt sich im Dusk-Server nicht fälschen: Die Testdaten entstehen hier wie aus der Arbeit, über den
     * RecordWriter mit Kennung; das Erzeugen prüfen die Feature-Tests.
     */
    public function test_test_data_step_marks_and_removes_test_data(): void
    {
        $app = App::query()->orderBy('id')->firstOrFail();
        $schema = app(DynamicSchemaService::class);
        $schema->createTable(['app_id' => $app->id, 'name' => 'td_status', 'label' => 'Status'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $schema->createTable(['app_id' => $app->id, 'name' => 'td_vereine', 'label' => 'Vereine'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string', 'is_required' => true],
            ['name' => 'status_id', 'label' => 'Status', 'type' => 'relation', 'options' => ['table' => 'td_status', 'display_field' => 'name']],
        ]);
        $writer = app(RecordWriter::class);
        $writer->create('td_status', ['name' => 'Aktiv'], WriteOptions::seed());
        $head = AppTestData::query()->create(['app_id' => $app->id, 'run' => AppTestData::RUN_PREFIX.'fap-38', 'created_by' => $this->admin->id, 'summary' => ['created' => ['Vereine' => 1], 'skipped' => [], 'skipped_count' => 0]]);
        $verein = $writer->create('td_vereine', ['name' => 'Testverein'], WriteOptions::testData($head->run));
        AppTestDataRecord::query()->create(['app_test_data_id' => $head->id, 'custom_table_id' => CustomTable::query()->where('name', 'td_vereine')->value('id'), 'record_id' => $verein->id]);

        $this->browse(function (Browser $browser) use ($app, $verein): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/app-design?app='.$app->id.'&step=testdata')
                ->waitFor('[data-testdata-tables]', 15)
                ->assertAttribute('[data-design-step="testdata"]', 'data-state', 'done')
                ->assertMissing('[data-assistant-dock]')
                ->assertSeeIn('[data-testdata-reason="td_status"]', 'Enthält Datensätze')
                ->assertSeeIn('[data-testdata-table="td_vereine"]', 'SAFT verknüpft über: Status')
                ->assertSeeIn('[data-testdata-existing]', '1 Testdatensatz')
                ->assertSeeIn('[data-testdata-latest]', 'Zuletzt erzeugt am');
            // Ziele zuerst: Status vor Vereine.
            $this->assertTrue((bool) $browser->script("const r = [...document.querySelectorAll('[data-testdata-table]')].map(e => e.dataset.testdataTable); return r.indexOf('td_status') < r.indexOf('td_vereine');")[0]);

            // Ohne Auswahl prüft SAFT, bevor eine Anfrage an die KI geht.
            $browser->click('[data-testdata-create]')->waitForText('Wählen Sie mindestens eine Tabelle.', 15);

            $browser->visit('/admin/data/td_vereine')
                ->waitFor('[data-testdata-hint]', 15)
                ->assertSeeIn('[data-testdata-hint]', 'Enthält 1 Testdatensatz aus „App gestalten“.');
            $browser->visit('/admin/data/td_vereine?sel='.$verein->id)
                ->waitFor('[data-testdata-record]', 15)
                ->assertSeeIn('[data-testdata-record]', 'Testdatensatz aus „App gestalten“');

            $browser->visit('/admin/app-design?app='.$app->id.'&step=testdata')->waitFor('[data-testdata-remove]', 15)
                ->click('[data-testdata-remove]')
                ->waitForText('endgültig gelöscht', 15);
            $browser->within('.fi-modal-window', fn (Browser $modal) => $modal->press('Testdaten entfernen'));
            $browser->waitForText('1 Testdatensatz entfernt.', 60)
                ->waitFor('[data-testdata-none]', 15)
                ->assertAttribute('[data-design-step="testdata"]', 'data-state', 'open');
        });

        $this->assertSame(0, DynamicRecord::forTableName('td_vereine')->newQuery()->withoutRowAccess()->withTrashed()->count());
        $this->assertSame(1, DynamicRecord::forTableName('td_status')->newQuery()->withoutRowAccess()->count(), 'Stammdaten bleiben.');
        $this->assertSame(0, AppTestData::query()->count());
    }

    /** „Speichern“ im Dialog des Fachkonzepts (der Knopf trägt zusätzlich den versteckten Text der Upload-Anzeige). */
    private function saveConcept(Browser $browser): void
    {
        $browser->script("const b = [...document.querySelectorAll('.fi-modal-window button[type=submit]')].filter(b => b.offsetParent !== null && b.textContent.trim().startsWith('Speichern')).pop(); b.scrollIntoView({block: 'center'}); b.click();");
    }

    /**
     * Sitzung wie nach einer Runde mit `propose_model`: Frage, Antwort und eingefrorener Entwurf.
     *
     * @param  array<string, mixed>  $model
     */
    private function proposedSession(?int $appId, string $prompt, array $model, string $answer): AssistantSession
    {
        $session = app(AppModelAssistant::class)->start($this->admin, $appId, $prompt);
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'kind' => null, 'blocks' => [['type' => 'text', 'text' => $prompt]]]);
        $session->assistant_messages()->create(['role' => AgentMessage::ASSISTANT, 'kind' => AssistantMessage::ANSWER, 'blocks' => [['type' => 'text', 'text' => $answer]]]);
        AppModelProposal::store($session, $model);
        app(AppModelProposal::class)->propose(AppModelProposal::draft($session->refresh()), AgentContext::of($session, $this->admin));
        $this->assertTrue(AppModelProposal::pending($session->refresh()));

        return $session;
    }

    /**
     * Sitzung eines Schritts nach dem Datenmodell wie nach `propose_design`: Einträge, eingefroren mit Plan.
     *
     * @param  list<array<string, mixed>>  $items
     */
    private function partSession(App $app, string $step, array $items): AssistantSession
    {
        $session = AssistantSession::query()->create([
            'user_id' => $this->admin->id, 'app_id' => $app->id, 'mode' => 'design', 'title' => $step, 'language' => 'de',
            'context' => ['assistant' => DesignStepProfile::ASSISTANT, 'step' => $step, 'subject' => (string) $app->id],
        ]);
        AppPartProposal::store($session, $items);
        app(AppPartProposal::class)->propose(['items' => AppPartProposal::items($session->refresh())], AgentContext::of($session, $this->admin));
        $this->assertTrue(AppPartProposal::pending($session->refresh()));

        return $session;
    }

    /** @return array<string, string> Bezeichnung in allen vier Sprachen (nichts zu übersetzen) */
    private static function label(string $text): array
    {
        return ['de' => $text, 'en' => $text, 'fr' => $text, 'it' => $text];
    }
}
