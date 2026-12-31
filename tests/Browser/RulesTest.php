<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Ai\Agent\AgentMessage;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\RuleFormProfile;
use App\Ai\Proposals\RuleDraft;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\RuleRun;
use App\Models\User;
use App\Processes\ProcessApproval;
use App\Processes\ProcessPermissions;
use App\Processes\Rules\PersonalRules;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Support\Facades\File;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Regeln (Bereich REG, B-142 P2.1, ARCHITECTURE Nr. 78): Menü und Liste getrennt von den Läufen, Prüfergebnis,
 * Zusammenfassung und Freigabe, Ablehnung beim Speichern in der Datenansicht mit dem Namen der Regel, Wert gesetzt.
 * P2.2 (Nr. 79): Regel nachher legt einen Datensatz an, „(durch Regel …)“ im Verlauf, Probelauf im Editor.
 * P2.3 (Nr. 80): Formular „Wenn … und … dann“ mit Vorlage, letzte Ausführungen, Import-Schalter, Pflichtfeld durch Regel.
 * B-258 (Nr. 81): Assistent auf der Seite einer Regel, „Wenn … dann“ und JSON eingeklappt.
 * P2.4 (Nr. 82): Knopf einer Regel als Sammelaktion, persönliche Regel „Nachricht an mich“, Verwaltung schaltet ab.
 * B-225 (Nr. 83): Konto der freigebenden Person deaktiviert, Regel sofort abgeschaltet, Hinweis und Protokoll.
 * P3.2 (Nr. 87): Aktion „Prozess starten“ in Zusammenfassung und Formular, Start beim Speichern in der Datenansicht;
 * der Knopf einer Regel nennt den Grund, wenn er für keinen Datensatz lief.
 * P4.1 (Nr. 91): Aktion „E-Mail an …“ mit Adresse aus Feld; „Wenn … und … dann“ in eingeklappten Teilen.
 * P5.2 (Nr. 98): Reiter „Verwendet in“ nennt die Regel, Umbenennen eines Felds schreibt sie um, Freigabe bleibt.
 * B-262 (Nr. 105): „Nachricht an …“ an bestimmte Personen; eine ausgetretene Person ist ein Hinweis und bekommt nichts.
 * B-292 (Nr. 114): Reiter „Verwendet in“ am Benutzer, Hinweise beim Deaktivieren, Löschen und Entfernen aus einer Rolle.
 * B-308 (Nr. 116): Persönliche Regel beim Löschen, Wiederherstellen und endgültigen Löschen des Kontos.
 */
class RulesTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string OWNER = 'eva@example.com';

    private const string MODAL = 'mountedActionSchema0.';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->superAdmin(self::ADMIN);

        $table = app(DynamicSchemaService::class)->createTable(['name' => 'spesen', 'label' => 'Spesen'], [
            ['name' => 'zweck', 'label' => 'Zweck', 'type' => 'string'],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string'],
            ['name' => 'erfasst_am', 'label' => 'Erfasst am', 'type' => 'date'],
            ['name' => 'bezahlt', 'label' => 'Bezahlt', 'type' => 'boolean'],
        ]);
        app(DataMenu::class)->ensure($table);

        $checks = app(DynamicSchemaService::class)->createTable(['name' => 'pruefungen', 'label' => 'Prüfungen'], [
            ['name' => 'text', 'label' => 'Text', 'type' => 'string'],
            ['name' => 'spese', 'label' => 'Spese', 'type' => 'relation', 'options' => ['table' => 'spesen', 'display_field' => 'zweck']],
        ]);
        app(DataMenu::class)->ensure($checks);
    }

    private function table(): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName('spesen');
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array<string, string>>  $effect
     */
    private function rule(string $key, string $name, string $when, array $steps, array $effect, bool $approve = true, string $phase = 'before', array $events = ['created', 'updated']): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id, 'key' => $key, 'kind' => 'rule', 'name' => ['de' => $name],
            'description' => ['de' => 'Prüft Spesen beim Speichern.'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1', 'kind' => 'rule', 'key' => $key,
            'trigger' => ['on' => 'record', 'table' => 'spesen', 'events' => $events, 'when' => $when],
            'phase' => $phase, 'effect' => $effect, 'steps' => $steps,
        ]]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }

    private function receiptRule(bool $approve = true): ProcessDefinition
    {
        return $this->rule('beleg_pflicht', 'Beleg ab 1000', 'betrag > 1000 and isblank(bemerkung)', [
            ['id' => 'ablehnen', 'block' => 'reject', 'message' => ['de' => 'Spesen über 1000 ({{betrag}}) brauchen eine Bemerkung.']],
        ], [], $approve);
    }

    private function dateRule(bool $approve = true): ProcessDefinition
    {
        return $this->rule('heute', 'Erfassungsdatum', 'isblank(erfasst_am)', [
            ['id' => 'setzen', 'block' => 'set', 'values' => ['erfasst_am' => 'today()']],
        ], [['command' => 'record.update', 'table' => 'spesen']], $approve);
    }

    /** Regel nachher: ab 500 eine Prüfung anlegen, höchstens eine je Spese. */
    private function checkRule(bool $approve = true, array $events = ['created', 'updated']): ProcessDefinition
    {
        return $this->rule('pruefung', 'Prüfung anlegen', 'betrag > 500', [
            ['id' => 'anlegen', 'block' => 'command', 'command' => 'record.create', 'table' => 'pruefungen', 'unless_linked' => 'spese', 'values' => ['text' => "'Beleg prüfen'"]],
        ], [['command' => 'record.create', 'table' => 'pruefungen'], ['command' => 'record.search', 'table' => 'pruefungen']], $approve, 'after', $events);
    }

    private function newExpense(Browser $browser, string $purpose, string $amount, ?string $remark = null): Browser
    {
        $this->clickVisibleButton($browser, 'Neuer Datensatz')->waitFor('input[id="'.self::MODAL.'zweck"]', 15)
            ->type('input[id="'.self::MODAL.'zweck"]', $purpose)
            ->type('input[id="'.self::MODAL.'betrag"]', $amount);

        if ($remark !== null) {
            $browser->type('input[id="'.self::MODAL.'bemerkung"]', $remark);
        }

        return $this->clickVisibleButton($browser, 'Erstellen');
    }

    /** REG-01 */
    public function test_menu_and_list_keep_rules_apart_from_runs(): void
    {
        $this->receiptRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)
                ->assertSeeIn(self::SELECTOR_SIDEBAR, 'Regeln')
                ->visit('/admin/rules')
                ->waitForText('Beleg ab 1000', 15)
                ->assertSee('beleg_pflicht')
                ->assertSee('Spesen')
                ->visit('/admin/process-definitions')
                ->waitForText('Läufe', 15)
                ->assertDontSee('Beleg ab 1000');
        });
    }

    /** REG-02 */
    public function test_check_summary_and_approval(): void
    {
        $definition = $this->dateRule(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules')->waitForText('Erfassungsdatum', 15);
            $this->clickRow($browser, 'Erfassungsdatum')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Prüft Spesen beim Speichern.')
                ->assertSeeIn('[data-process-summary]', 'Wenn in „Spesen“ ein Datensatz angelegt oder geändert wird')
                ->assertSeeIn('[data-process-summary]', 'setze „Erfasst am“ auf heute');

            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Version 1 freigeben')
                ->waitForText('Datensätze ändern: Spesen (record.update)', 10)
                ->pause(600);
            $this->clickVisibleButton($browser, 'Freigeben')
                ->waitForText(__('rules.ui.approve.done', ['version' => 1]), 15);

            $this->assertSame(1, $definition->refresh()->current_version);
            $this->assertTrue($definition->is_active);
            $this->assertSame($this->table()->id, $definition->custom_table_id);
        });
    }

    /** REG-03 */
    public function test_rejection_in_the_data_view_names_the_rule_and_saves_nothing(): void
    {
        $this->receiptRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Hotel', '1200')
                ->waitForText('brauchen eine Bemerkung. (Regel „Beleg ab 1000“)', 15)
                ->assertSee('1200');
            $this->assertSame(0, DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->count());

            $browser->type('input[id="'.self::MODAL.'bemerkung"]', 'Kongress');
            $this->clickVisibleButton($browser, 'Erstellen')->waitForText('Hotel', 15);
            $this->assertSame(1, DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->count());
        });
    }

    /** REG-04 */
    public function test_a_rule_sets_an_empty_date(): void
    {
        $this->dateRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Zug', '80')
                ->waitForText(now()->format('d.m.Y'), 15);
        });

        $this->assertSame(now()->toDateString(), substr((string) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->sole()->getAttribute('erfasst_am'), 0, 10));
    }

    /** REG-06: Konto der Person, die freigegeben hat, in der Benutzerverwaltung deaktiviert; die Regel ist sofort aus. */
    public function test_deactivating_the_approver_switches_the_rule_off_at_once(): void
    {
        $role = Role::query()->create(['name' => 'Kasse', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([ProcessPermissions::MANAGE, DataPermissions::name('spesen', 'view'), DataPermissions::name('spesen', 'update')]);
        $approver = $this->activeUser('paula@example.com')->assignRole($role);
        $definition = $this->receiptRule(approve: false);
        app(ProcessApproval::class)->approve($definition->latestVersion(), $approver);
        $this->assertTrue($definition->refresh()->is_active);

        $this->browse(function (Browser $browser) use ($approver, $definition): void {
            $this->login($browser, self::ADMIN)
                ->visit("/admin/users/{$approver->id}/edit")
                ->waitFor('[id="form.is_active"]', 15)
                ->click('[id="form.is_active"]')
                ->press('Speichern')
                ->waitForText('Gespeichert', 15)
                // Die Prüfung läuft nach der Antwort (defer).
                ->waitUsing(15, 300, static fn (): bool => ! $definition->refresh()->is_active);

            $browser->visit('/admin/rules/'.$definition->uuid.'/edit')
                ->waitForText('Freigabe ungültig', 15)
                ->assertSee('Die Person, die freigegeben hat, gibt es nicht mehr oder ihr Konto ist deaktiviert.')
                ->assertSee('Die Regel ist darum inaktiv und läuft beim Speichern nicht.')
                ->assertSee('Version 1 neu freigeben')
                // Die Liste unter dem Formular lädt erst, wenn sie im Bild ist.
                ->script('window.scrollTo(0, document.body.scrollHeight);');
            $browser->waitForText('Abgeschaltet', 15);

            $browser->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Hotel', '1200')->waitForText('Hotel', 15);
        });

        $this->assertSame('approver_inactive', $definition->refresh()->approval_problem);
        $this->assertSame(1, RuleRun::query()->where('outcome', RuleRun::INVALIDATED)->count());
        $this->assertContains(__('rules.notifications.invalidated', ['name' => 'Beleg ab 1000']), $this->titles($this->admin));
        $this->assertSame(1, DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->count(), 'Ohne die Regel gespeichert.');
    }

    /** REG-07 */
    public function test_a_rule_after_saving_creates_a_record_and_the_history_names_it(): void
    {
        $this->checkRule();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Flug', '800')->waitForText('Flug', 15);

            $browser->visit('/admin/data/pruefungen')->waitForText('Beleg prüfen', 15)
                ->assertSee('Flug')
                ->clickAtXPath("//tr[contains(@class, 'fi-ta-row')][contains(., 'Beleg prüfen')]//button[@aria-label='Verlauf']")
                ->waitFor('.saft-history', 15)
                ->assertSeeIn('.saft-history', 'durch Regel „Prüfung anlegen“');
        });

        $this->assertSame(1, DynamicRecord::forTable(app(CustomTableLookup::class)->byName('pruefungen'))->newQuery()->withoutRowAccess()->count());
    }

    /** REG-08 */
    public function test_trial_runs_the_editor_version_and_keeps_nothing(): void
    {
        $this->checkRule(approve: false, events: ['updated']);
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Taxi', 'betrag' => 40], WriteOptions::ui());

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules')->waitForText('Prüfung anlegen', 15);
            $this->clickRow($browser, 'Prüfung anlegen')->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'dann nach dem Speichern:');
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser, 'Probelauf')->waitForText('Probelauf der Regel', 15)->pause(400);
            $this->pickOption($browser, self::MODAL.'record', 'Taxi');
            // Feld ist eine native Auswahl (nicht durchsuchbar), Schlüssel des Wiederholungseintrags unbekannt.
            $field = (string) $browser->driver->executeScript("return [...document.querySelectorAll('select[id^=\"".self::MODAL."changes.\"][id$=\".field\"]')].find(s => s.offsetParent !== null)?.id ?? '';");
            $browser->select('select[id="'.$field.'"]', 'betrag')
                ->type('input[id="'.substr($field, 0, -strlen('field')).'value"]', '900');
            $this->clickVisibleButton($browser, 'Probelauf starten')
                ->waitForText('Probelauf: nichts gespeichert', 15)
                ->assertSee('Regel „Prüfung anlegen“: Bedingung erfüllt')
                ->assertSee('würde in „Prüfungen“ einen Datensatz anlegen');
        });

        $this->assertSame(0, DynamicRecord::forTable(app(CustomTableLookup::class)->byName('pruefungen'))->newQuery()->withoutRowAccess()->count());
        $this->assertSame('40.00', (string) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->sole()->getAttribute('betrag'));
    }

    /** REG-10 */
    public function test_the_form_template_writes_condition_and_events_into_the_json(): void
    {
        $definition = $this->dateRule(approve: false);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules/'.$definition->uuid.'/edit')
                ->waitForText('Wenn … und … dann', 15);
            // Eingeklappt seit B-258: erst aufklappen.
            // Wenn, Und und Dann sind eingeklappte Teile mit Kurzangabe (P4.1).
            $this->expandSection($browser, 'data-rule-form-section')
                ->waitForTextIn('[data-rule-form-part="then"]', '1 Aktion', 15)
                ->assertSeeIn('[data-rule-form-part="and"]', 'isblank(erfasst_am)');
            $this->expandSection($browser, 'data-rule-form-part="then"')
                ->waitForTextIn('[data-rule-form-part="then"]', 'Felder dieses Datensatzes setzen: erfasst_am', 15);
            $this->expandSection($browser, 'data-rule-form-part="and"');
            $this->clickVisibleButton($browser, 'Vorlage: Feld wechselt auf Wert')->waitForText('Die bisherige Bedingung wird ersetzt.', 15)->pause(400);
            // Native Auswahlen (nicht durchsuchbar).
            $browser->select('select[id="'.self::MODAL.'field"]', 'bezahlt')
                ->waitFor('select[id="'.self::MODAL.'value"] option[value="1"]', 15)->pause(600)
                ->select('select[id="'.self::MODAL.'value"]', '1')->pause(600);
            $this->clickVisibleButton($browser, 'Übernehmen')->pause(1000);
            // Das JSON ist eingeklappt (B-258): aufklappen, dann steht die Bedingung darin.
            $this->expandSection($browser, 'data-rule-json-section')
                ->waitForText('changed(bezahlt) and bezahlt = 1', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $trigger = $definition->refresh()->latestVersion()?->document()['trigger'];
        $this->assertSame('changed(bezahlt) and bezahlt = 1', $trigger['when']);
        $this->assertSame(['created', 'updated'], $trigger['events']);
        $this->assertSame(['bezahlt'], $trigger['fields']);
    }

    /** REG-11 */
    public function test_last_runs_show_outcome_and_record_but_no_values(): void
    {
        $definition = $this->receiptRule();
        $definition->forceFill(['log_verbose' => true])->save();
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Taxi', 'betrag' => 40], WriteOptions::ui());

        try {
            app(RecordWriter::class)->create($this->table(), ['zweck' => 'Hotel', 'betrag' => 1500], WriteOptions::ui());
            $this->fail('Die Regel lehnt ab.');
        } catch (BusinessRuleException) {
        }

        $this->assertSame(2, RuleRun::query()->count());

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules/'.$definition->uuid.'/edit')
                ->waitForText('Letzte Ausführungen', 15)
                // Die Liste unter dem Formular lädt erst, wenn sie im Bild ist.
                ->script('window.scrollTo(0, document.body.scrollHeight);');
            $browser->waitForText('Bedingung falsch', 15)
                ->assertSee('Abgelehnt')
                ->assertSee('Spesen #')
                ->assertDontSee('1500')
                ->assertDontSee('Taxi');
        });
    }

    /** REG-12 */
    public function test_import_without_rules_takes_over_what_a_rule_would_reject(): void
    {
        $this->receiptRule();
        app(DynamicSchemaService::class)->updateTable($this->table(), ['import_enabled' => true]);
        $directory = sys_get_temp_dir().'/saft-rules-import-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($directory);
        file_put_contents($directory.'/spesen.csv', "Zweck;Betrag\nAltlast;2500\n");

        try {
            $this->browse(function (Browser $browser) use ($directory): void {
                $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
                $browser->clickAtXPath("//button[contains(., 'Importieren')]")->pause(300);
                $this->clickVisibleButton($browser, 'Datei importieren …');
                $browser->waitForText('Daten importieren: Spesen', 15)
                    ->waitUntil('document.querySelector(\'.filepond--root input[type="file"]\') !== null', 15)->pause(300)
                    ->attach('.filepond--root input[type="file"]', $directory.'/spesen.csv')
                    ->waitFor('.filepond--item[data-filepond-item-state="processing-complete"]', 30);
                $this->clickVisibleButton($browser, 'Weiter')
                    ->waitForText('Die Datei ist in Ordnung: 1 neuer Datensatz wird angelegt.', 30)
                    ->assertSee('Regeln nicht ausführen')
                    ->click('button[id="'.self::MODAL.'without_rules"]')->pause(400);
                $this->clickVisibleButton($browser, 'Importieren')
                    ->waitForText('1 Datensatz importiert.', 30)
                    ->waitForText('Altlast', 15);
            });
        } finally {
            File::deleteDirectory($directory);
        }

        $this->assertSame(0, RuleRun::query()->count(), 'Ohne Regeln kein Eintrag im Regelprotokoll.');
    }

    /** REG-13 */
    public function test_a_required_field_set_by_a_rule_has_no_asterisk_and_is_filled_on_saving(): void
    {
        $field = $this->table()->fields->firstWhere('name', 'erfasst_am');
        app(DynamicSchemaService::class)->updateField($field, ['is_required' => true]);
        $this->rule('heute', 'Erfassungsdatum', '', [
            ['id' => 'setzen', 'block' => 'set', 'values' => ['erfasst_am' => 'today()']],
        ], [['command' => 'record.update', 'table' => 'spesen']], events: ['created']);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->clickVisibleButton($browser, 'Neuer Datensatz')
                ->waitForText('Setzt die Regel „Erfassungsdatum“ beim Speichern', 15)
                ->type('input[id="'.self::MODAL.'zweck"]', 'Bus')
                ->type('input[id="'.self::MODAL.'betrag"]', '12');
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitForText(now()->format('d.m.Y'), 15);
        });

        $this->assertSame(now()->toDateString(), substr((string) DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->sole()->getAttribute('erfasst_am'), 0, 10));
    }

    /** REG-14: Assistent auf der Seite einer Regel; der Entwurf kommt mit „Übernehmen“ ins JSON, gespeichert ist nichts. */
    public function test_the_rule_assistant_puts_its_draft_into_json_and_form_and_undo_restores_it(): void
    {
        $definition = $this->receiptRule(approve: false);
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->save();
        // Gespräch wie nach einer Runde gespeichert (RuleFormAssistant): Grenze 2000 statt 1000, Meldung angepasst.
        $session = AssistantSession::query()->create(['user_id' => $this->admin->id, 'app_id' => $this->table()->app_id, 'mode' => AgentMode::Design->value,
            'context' => ['assistant' => RuleFormProfile::ASSISTANT, 'subject' => (string) $definition->id],
            'title' => 'Grenze auf 2000', 'language' => 'de']);
        $session->assistant_messages()->create(['role' => AgentMessage::USER, 'kind' => null, 'blocks' => [['type' => 'text', 'text' => 'Grenze auf 2000']]]);
        $session->assistant_messages()->create(['role' => AgentMessage::ASSISTANT, 'kind' => AssistantMessage::ANSWER, 'blocks' => [['type' => 'text', 'text' => 'Die Regel verlangt die Bemerkung jetzt erst ab 2000.']]]);
        $draft = (array) $definition->latestVersion()?->document();
        $draft['trigger']['when'] = 'betrag > 2000 and isblank(bemerkung)';
        $draft['steps'][0]['message'] = ['de' => 'Spesen über 2000 brauchen eine Bemerkung.'];
        RuleDraft::store($session, [...$draft, 'name' => ['de' => 'Beleg ab 2000']]);

        $this->browse(function (Browser $browser) use ($definition): void {
            $this->login($browser, self::ADMIN)->script('localStorage.clear()');
            $browser->visit('/admin/rules/'.$definition->uuid.'/edit')
                ->waitForText('Wenn … und … dann', 15)
                // Formular und JSON eingeklappt, Zusammenfassung offen.
                ->assertPresent('[data-rule-form-section] section.fi-collapsed')
                ->assertPresent('[data-rule-json-section] section.fi-collapsed')
                ->assertSeeIn('[data-process-summary]', 'Spesen über 1000')
                ->press('Assistent')
                ->waitFor('[data-assistant-dock-panel]', 5)
                ->assertSeeIn('[data-assistant-dock-panel]', 'Die Regel verlangt die Bemerkung jetzt erst ab 2000.')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Prüfung: ohne Fehler')
                ->assertSeeIn('[data-assistant-dock-lines]', 'Spesen über 2000 brauchen eine Bemerkung.')
                ->click('[data-assistant-apply]')
                ->waitForTextIn('[data-assistant-dock-panel]', 'Übernommen: Die Regel steht im Formular.', 15)
                ->waitForTextIn('[data-process-summary]', 'Spesen über 2000 brauchen eine Bemerkung.', 15)
                ->assertMissing('[data-assistant-apply]')
                ->click('[data-assistant-dock-undo]')
                ->waitForTextIn('[data-assistant-dock-panel]', 'Rückgängig gemacht', 15)
                ->waitForTextIn('[data-process-summary]', 'Spesen über 1000', 15);
        });

        // Übernehmen schreibt nur ins Formular; gespeichert wird erst mit „Speichern“.
        $this->assertSame(1, $definition->refresh()->versions()->count());
    }

    /** Person mit *Eigene Automatisierungen* und Sicht auf die Spesen (P2.4). */
    private function owner(): User
    {
        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([ProcessPermissions::OWN, DataPermissions::name('spesen', 'view')]);
        $owner = $this->activeUser(self::OWNER)->assignRole($role);
        $owner->update(['name' => 'Eva Eigen']);

        return $owner;
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }

    /** REG-15: Knopf einer Regel als Sammelaktion; Voraussetzung je Datensatz, Nachfrage mit Anzahl, Ergebnis in Zahlen. */
    public function test_the_button_of_a_rule_runs_for_the_selected_records(): void
    {
        $this->rule('pruefung_knopf', 'Prüfung erzeugen', 'betrag > 500', [
            ['id' => 'anlegen', 'block' => 'command', 'command' => 'record.create', 'table' => 'pruefungen', 'unless_linked' => 'spese', 'values' => ['text' => "'Beleg prüfen'"]],
        ], [['command' => 'record.create', 'table' => 'pruefungen'], ['command' => 'record.search', 'table' => 'pruefungen']], phase: 'after', events: ['manual']);
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Flug', 'betrag' => 800], WriteOptions::ui());
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Taxi', 'betrag' => 40], WriteOptions::ui());
        $this->assertSame(0, DynamicRecord::forTable(app(CustomTableLookup::class)->byName('pruefungen'))->newQuery()->withoutRowAccess()->count(), 'Speichern löst den Knopf nicht aus.');

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Taxi', 15);
            $browser->clickAtXPath("(//input[contains(@class, 'fi-ta-page-checkbox')])[1]")->pause(500);
            // Die Sammelaktion über der Tabelle, nicht der gleichnamige Knopf einer Zeile.
            $browser->clickAtXPath("//button[contains(., 'Prüfung erzeugen')][not(ancestor::tr)][not(ancestor::*[contains(@class, 'fi-modal')])]")
                ->waitForText('Für 2 Datensätze ausführen?', 15)
                ->assertSee('Scheitert ein Datensatz, wird nichts geändert.')
                ->assertSee('Spesen');
            $this->clickVisibleButton($browser, 'Ausführen')
                ->waitForText('Ausgeführt für 1, übersprungen 1', 15);
        });

        $this->assertSame(1, DynamicRecord::forTable(app(CustomTableLookup::class)->byName('pruefungen'))->newQuery()->withoutRowAccess()->count());
        $this->assertSame(['executed', 'skipped'], RuleRun::query()->orderBy('id')->pluck('outcome')->all());
    }

    /** REG-18: Aktion „Prozess starten“: Zusammenfassung und Formular nennen den Prozess; das Speichern in der Datenansicht startet ihn für den Datensatz. */
    public function test_a_rule_starts_a_process_for_the_saved_record(): void
    {
        $process = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id, 'key' => 'erstattung', 'kind' => 'process', 'name' => ['de' => 'Erstattung überwachen'],
        ]);
        app(ProcessApproval::class)->approve(ProcessVersion::query()->create(['process_definition_id' => $process->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'erstattung',
            'trigger' => ['on' => 'record', 'table' => 'spesen'],
            'effect' => [['command' => 'record.search', 'table' => 'spesen'], ['command' => 'record.update', 'table' => 'spesen']],
            'steps' => [
                ['id' => 'zahlung', 'block' => 'wait', 'when' => 'bezahlt = 1', 'timeout' => ['days' => 5]],
                ['id' => 'vermerk', 'block' => 'command', 'command' => 'record.update', 'values' => ['bemerkung' => "'erstattet'"]],
            ],
        ]]), $this->admin);
        $rule = $this->rule('erstattung_starten', 'Erstattung starten', 'betrag > 500', [
            ['id' => 'start', 'block' => 'command', 'command' => 'process.start', 'process' => 'erstattung'],
        ], [['command' => 'process.start', 'process' => 'erstattung']], phase: 'after', events: ['created']);

        $this->browse(function (Browser $browser) use ($rule, $process): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules/'.$rule->uuid.'/edit')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'startet den Prozess „Erstattung überwachen“ für diesen Datensatz');
            $this->expandSection($browser, 'data-rule-form-section');
            $this->expandSection($browser, 'data-rule-form-part="then"')
                ->waitForTextIn('[data-rule-form-part="then"]', 'Prozess starten', 15);

            $browser->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Taxi', '40')->waitForText('Taxi', 15);
            $this->assertSame(0, $process->instances()->count(), 'Die Bedingung der Regel trifft nicht zu.');
            $this->newExpense($browser, 'Flug', '800')->waitForText('Flug', 15)->pause(1000);

            $instance = $process->instances()->sole();
            $this->assertSame(ProcessInstance::WAITING_RECORD, $instance->displayStatus());

            $browser->visit('/admin/process-instances/'.$instance->uuid)
                ->waitFor('[data-process-wait-record]', 20)
                ->assertSeeIn('[data-process-wait-record]', 'Wartet auf Spesen: Flug')
                ->assertSee('Gestartet durch')
                ->assertSee('eine Regel');
        });
    }

    /** REG-20: „E-Mail an …“ in der Regel: heikel in der Zusammenfassung, Adresse aus einem Feld, Teile mit Kurzangabe. */
    public function test_a_mail_action_takes_its_address_from_a_field(): void
    {
        app(DynamicSchemaService::class)->addField($this->table(), ['name' => 'email', 'label' => 'E-Mail', 'type' => 'string']);
        $rule = $this->rule('spesen_melden', 'Spesen melden', 'betrag > 500', [
            ['id' => 'mail', 'block' => 'command', 'command' => 'mail', 'to' => ['starter' => true], 'subject' => ['de' => 'Neue Spese {{zweck}}']],
        ], [['command' => 'mail']], approve: false, phase: 'after', events: ['created']);

        $this->browse(function (Browser $browser) use ($rule): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules/'.$rule->uuid.'/edit')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Geht nach aussen, lässt sich nicht zurücknehmen.');
            $this->expandSection($browser, 'data-rule-form-section')
                ->waitForTextIn('[data-rule-form-part="when"]', 'Spesen · angelegt · nach dem Speichern', 15)
                ->assertSeeIn('[data-rule-form-part="and"]', 'betrag > 500')
                ->assertSeeIn('[data-rule-form-part="then"]', '1 Aktion');
            $this->expandSection($browser, 'data-rule-form-part="then"')
                ->waitForTextIn('[data-rule-form-part="then"]', 'E-Mail an …: Neue Spese {{zweck}}', 15);
            // Eintrag aufklappen: Klick auf den Kopf des eingeklappten Eintrags.
            $browser->script("document.querySelector('[data-rule-form-part=\"then\"] .fi-fo-repeater-item-header').click()");
            $browser->waitForText('Hilfe zum E-Mail-Versand', 15)->pause(400);
            $field = (string) $browser->driver->executeScript("return document.querySelector('[data-rule-form-part=\"then\"] select[id$=\".address_field\"]')?.id ?? '';");
            $this->assertNotSame('', $field);
            $browser->select('select[id="'.$field.'"]', '{{email}}')->pause(1000);
            $this->expandSection($browser, 'data-rule-json-section')
                ->waitForText('"address": "{{email}}"', 15);
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $steps = $rule->refresh()->latestVersion()?->document()['steps'];
        $this->assertSame('{{email}}', $steps[0]['to']['address'] ?? null);
        $this->assertTrue($steps[0]['to']['starter'] ?? false);
    }

    /**
     * REG-22: „Nachricht an …“ an bestimmte Personen (B-262, Nr. 105): Zusammenfassung mit Namen, eine ausgetretene
     * Person als Hinweis im Prüfergebnis und „(nicht mehr wählbar)“ in der Auswahl; gemeldet wird nur die aktive.
     */
    public function test_a_message_to_specific_people_skips_a_person_who_dropped_out(): void
    {
        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo(DataPermissions::name('spesen', 'view'));
        $anna = User::factory()->create(['name' => 'Anna Muster'])->assignRole($role);
        $ben = User::factory()->create(['name' => 'Ben Beispiel'])->assignRole($role);
        $rule = $this->rule('spesen_info', 'Spesen melden', 'betrag > 500', [
            ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['users' => [$anna->id, $ben->id]], 'title' => ['de' => 'Neue Spese {{zweck}}']],
        ], [['command' => 'notify']], phase: 'after', events: ['created']);
        $ben->update(['is_active' => false]);

        $this->browse(function (Browser $browser) use ($rule): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules/'.$rule->uuid.'/edit')
                ->waitFor('[data-process-summary]', 15)
                ->assertSeeIn('[data-process-summary]', 'Anna Muster, Ben Beispiel')
                ->assertSeeIn('[data-process-check]', 'Nicht mehr aktiv, nicht mehr in der App oder ohne Sicht auf die Tabelle: Ben Beispiel.');
            $this->expandSection($browser, 'data-rule-form-section');
            $this->expandSection($browser, 'data-rule-form-part="then"')
                ->waitForTextIn('[data-rule-form-part="then"]', 'Nachricht an …: Neue Spese {{zweck}}', 15);
            $browser->script("document.querySelector('[data-rule-form-part=\"then\"] .fi-fo-repeater-item-header').click()");
            $browser->waitForText('Bestimmte Personen', 15)
                ->waitForText('Ben Beispiel (nicht mehr wählbar)', 15)
                ->assertSee('Anna Muster');

            $browser->visit('/admin/data/spesen')->waitForText('Neuer Datensatz', 15);
            $this->newExpense($browser, 'Flug', '800')->waitForText('Flug', 15);
        });

        $this->assertSame(['Neue Spese Flug'], $anna->notifications()->get()->map(static fn ($n): string => (string) ($n->data['title'] ?? ''))->all());
        $this->assertSame(0, $ben->notifications()->count());
    }

    /** Rolle mit Leserecht auf Spesen und einem Mitglied. */
    private function memberOf(string $role, string $name, string $email): User
    {
        $created = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $created->givePermissionTo(DataPermissions::name('spesen', 'view'));

        return User::factory()->create(['name' => $name, 'email' => $email])->assignRole($created);
    }

    /** REG-27: Reiter „Verwendet in“ am Benutzer und Hinweis, sobald „Aktiv“ ausgeschaltet ist (B-292, Nr. 114). */
    public function test_a_person_shows_where_they_are_a_recipient_and_deactivating_warns(): void
    {
        $anna = $this->memberOf('Buchhaltung', 'Anna Muster', 'anna@example.com');
        $this->rule('spesen_mail', 'Spesen mailen', 'betrag > 500', [
            ['id' => 'info', 'block' => 'command', 'command' => 'mail', 'to' => ['users' => [$anna->id]], 'subject' => ['de' => 'Neue Spese {{zweck}}'], 'text' => ['de' => 'Bitte prüfen.']],
        ], [['command' => 'mail']], phase: 'after', events: ['created']);

        $this->browse(function (Browser $browser) use ($anna): void {
            $this->login($browser, self::ADMIN)->visit("/admin/users/{$anna->id}/edit")->waitFor('[id="form.is_active"]', 15)
                ->assertDontSee('Fest gewählter Empfänger');
            $browser->clickAtXPath("//*[@role='tab'][contains(., 'Verwendet in')]")
                ->waitForText('Spesen mailen', 15)
                ->assertSee('einziger Empfänger')
                ->assertSee('E-Mail');

            $browser->script("document.getElementById('form.is_active').click()");
            $browser->waitForText('Fest gewählter Empfänger', 15)
                ->assertSee('Anna Muster: bekommt danach nichts mehr aus „Spesen mailen“')
                ->assertSee('Aufgaben gehen an die Verwaltung der Prozesse')
                ->assertDontSee('nicht mehr speichern');
            $this->clickVisibleButton($browser, 'Speichern')->waitForText('Gespeichert', 15);
        });

        $this->assertFalse($anna->fresh()->is_active);
    }

    /** REG-28: Hinweis im Dialog beim Entfernen aus der Rolle und beim Löschen, ohne Sperre (B-292, Nr. 114). */
    public function test_removing_from_the_role_and_deleting_name_the_rules_of_a_recipient(): void
    {
        $anna = $this->memberOf('Buchhaltung', 'Anna Muster', 'anna@example.com');
        $ben = $this->memberOf('Einkauf', 'Ben Beispiel', 'ben@example.com');
        $this->rule('spesen_info', 'Spesen melden', 'betrag > 500', [
            ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['users' => [$anna->id, $ben->id]], 'title' => ['de' => 'Neue Spese {{zweck}}']],
        ], [['command' => 'notify']], phase: 'after', events: ['created']);
        $role = Role::findByName('Buchhaltung', 'web');

        $this->browse(function (Browser $browser) use ($anna, $role): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$role->id}/edit")->waitForText('Mitglieder', 15)
                ->script('window.scrollTo(0, document.body.scrollHeight);');
            // Der Reiter lädt erst, wenn er sichtbar wird.
            $browser->waitForText('anna@example.com', 15);
            $this->rowAction($browser, 'Anna Muster', 'Entfernen')->waitForText('verliert die Rolle', 15)
                ->assertSee('Anna Muster: bekommt danach nichts mehr aus „Spesen melden“')
                ->assertDontSee('Danach bleibt kein Empfänger');
            $browser->clickAtXPath("//*[contains(@class, 'fi-modal-window')]//button[normalize-space(.)='Entfernen']")
                ->waitUsing(15, 100, static fn (): bool => ! $anna->fresh()->hasRole($role));

            $browser->visit('/admin/users')->waitForText('ben@example.com', 15);
            $this->rowAction($browser, 'ben@example.com', 'Löschen')->waitForText('in den Papierkorb verschoben', 15)
                ->assertSee('Ben Beispiel: bekommt danach nichts mehr aus „Spesen melden“')
                ->assertSee('Danach bleibt kein Empfänger in „Spesen melden“')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Löschen')->waitUntilMissingText('ben@example.com', 15);
        });

        $this->assertSoftDeleted($ben);
    }

    /** REG-19: Lief der Knopf für keinen Datensatz, nennt die Meldung den Grund aus der Beschreibung der Regel. */
    public function test_the_button_names_the_reason_when_it_ran_for_no_record(): void
    {
        $this->rule('pruefung_knopf', 'Prüfung erzeugen', 'betrag > 500', [
            ['id' => 'anlegen', 'block' => 'command', 'command' => 'record.create', 'table' => 'pruefungen', 'unless_linked' => 'spese', 'values' => ['text' => "'Beleg prüfen'"]],
        ], [['command' => 'record.create', 'table' => 'pruefungen'], ['command' => 'record.search', 'table' => 'pruefungen']], phase: 'after', events: ['manual']);
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Taxi', 'betrag' => 40], WriteOptions::ui());

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/spesen')->waitForText('Taxi', 15);
            $browser->clickAtXPath("(//input[contains(@class, 'fi-ta-page-checkbox')])[1]")->pause(500);
            $browser->clickAtXPath("//button[contains(., 'Prüfung erzeugen')][not(ancestor::tr)][not(ancestor::*[contains(@class, 'fi-modal')])]")
                ->waitForText('Scheitert ein Datensatz, wird nichts geändert.', 15)->pause(400);
            $this->clickVisibleButton($browser, 'Ausführen')
                ->waitForText('Regel „Prüfung erzeugen“ nicht ausgeführt', 15)
                ->assertSee('Die Voraussetzung trifft für diesen Datensatz nicht zu.')
                ->assertSee('Prüft Spesen beim Speichern.')
                ->assertDontSee('Voraussetzung: betrag > 500');
        });

        $this->assertSame(0, DynamicRecord::forTable(app(CustomTableLookup::class)->byName('pruefungen'))->newQuery()->withoutRowAccess()->count());
    }

    /** REG-16: Persönliche Regel über „Persönliche Regel …“ anlegen; sie gilt sofort und meldet Änderungen anderer. */
    public function test_a_person_creates_a_personal_rule_that_notifies_her(): void
    {
        $owner = $this->owner();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::OWNER)->visit('/admin/rules')->waitForText('Persönliche Regel …', 15)
                ->assertDontSee('Erstellen')
                ->clickLink('Persönliche Regel …')
                ->waitForText('Persönliche Regel anlegen', 15)
                ->assertSee('Dann: Nachricht an mich')
                ->assertSee('Ihre eigenen Änderungen lösen keine Nachricht aus')
                ->assertDontSee('Protokoll ausführlich')
                ->assertMissing('[data-assistant-dock]');
            // Name und Formular über Livewire setzen (Formeleditor); die App ist vorbelegt, das JSON folgt.
            $browser->script("const page = Livewire.find(document.querySelector('.fi-page').getAttribute('wire:id')); page.set('data.name.de', 'Grosse Spesen'); page.set('data.rule.table', 'spesen');");
            $browser->pause(800)->script("const page = Livewire.find(document.querySelector('.fi-page').getAttribute('wire:id')); page.set('data.rule.when', 'betrag > 500'); page.set('data.rule.steps.b0.title.de', 'Spese {{zweck}}');");
            $browser->pause(800);
            $this->clickVisibleButton($browser, 'Erstellen')
                ->waitUsing(15, 300, static fn (): bool => ProcessDefinition::query()->whereNotNull('owner_id')->whereNotNull('current_version')->exists())
                ->visit('/admin/rules')
                ->waitForText('Grosse Spesen', 15)
                ->assertSee('Persönlich · Eva Eigen');
        });

        // Gespeichert von jemand anderem (hier ohne angemeldete Person): die Eigentümerin erhält die Nachricht.
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Flug', 'betrag' => 800], WriteOptions::ui());
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Taxi', 'betrag' => 40], WriteOptions::ui());
        $this->assertSame(['Spese Flug'], $this->titles($owner));
    }

    /** REG-17: Die Verwaltung sieht eine fremde persönliche Regel, ändert sie nicht, schaltet sie ab; die Eigentümerin erfährt es. */
    public function test_the_administration_views_and_switches_off_a_personal_rule(): void
    {
        $owner = $this->owner();
        app(PersonalRules::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Grosse Spesen'], [
            'format' => 'saft-process/1', 'kind' => 'rule',
            'trigger' => ['on' => 'record', 'table' => 'spesen', 'events' => ['created'], 'when' => 'betrag > 500'],
            'phase' => 'after', 'effect' => [],
            'steps' => [['id' => 'mich', 'block' => 'command', 'command' => 'notify', 'to' => ['owner' => true], 'title' => ['de' => 'Spese {{zweck}}']]],
        ]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/rules')->waitForText('Grosse Spesen', 15)
                ->assertSee('Persönlich · Eva Eigen');
            $this->rowAction($browser, 'Grosse Spesen', 'Ansehen')
                ->waitForText('sende eine Nachricht an mich', 15);
            $browser->driver->getKeyboard()->sendKeys(WebDriverKeys::ESCAPE);
            $browser->pause(600);
            $this->rowAction($browser, 'Grosse Spesen', 'Abschalten')->waitForText('wieder einschalten', 10)->pause(400);
            $this->clickVisibleButton($browser, 'Bestätigen')->waitUsing(15, 300, static fn (): bool => ! ProcessDefinition::query()->whereNotNull('owner_id')->sole()->is_active);
        });

        $this->assertContains(__('rules.personal.deactivated', ['name' => 'Grosse Spesen']), $this->titles($owner));
        app(RecordWriter::class)->create($this->table(), ['zweck' => 'Flug', 'betrag' => 800], WriteOptions::ui());
        $this->assertNotContains('Spese Flug', $this->titles($owner), 'Abgeschaltet meldet sie nichts.');
    }

    /** REG-32: Die persönliche Regel ruht im Papierkorb, gilt nach dem Wiederherstellen und geht mit dem endgültigen Löschen (B-308, Nr. 116). */
    public function test_a_personal_rule_rests_in_the_trash_and_goes_with_permanent_deletion(): void
    {
        $owner = $this->owner();
        app(PersonalRules::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Grosse Spesen'], [
            'format' => 'saft-process/1', 'kind' => 'rule',
            'trigger' => ['on' => 'record', 'table' => 'spesen', 'events' => ['created'], 'when' => 'betrag > 500'],
            'phase' => 'after', 'effect' => [],
            'steps' => [['id' => 'mich', 'block' => 'command', 'command' => 'notify', 'to' => ['owner' => true], 'title' => ['de' => 'Spese {{zweck}}']]],
        ]);
        $trashed = static fn (string $view): string => '/admin/users?'.http_build_query(['filters' => ['trashed' => ['value' => $view]]]);

        $this->browse(function (Browser $browser) use ($owner, $trashed): void {
            $this->login($browser, self::ADMIN)->visit('/admin/users')->waitForText(self::OWNER, 15);
            $this->rowAction($browser, self::OWNER, 'Löschen')->waitForText('Persönliche Automatisierungen', 15)
                ->assertSee('Persönlich angelegt: 1 Regel. Alles davon ruht')
                ->assertDontSee('Grosse Spesen')
                ->pause(300);
            $this->clickVisibleButton($browser, 'Löschen')->waitUntilMissingText(self::OWNER, 15);
            $this->assertSoftDeleted($owner);

            $browser->visit('/admin/rules')->waitForText('Grosse Spesen', 15)
                ->assertSee('Persönlich · Eva Eigen (gelöscht)')
                ->assertSee('ruht: Konto inaktiv oder gelöscht');
            app(RecordWriter::class)->create($this->table(), ['zweck' => 'Flug', 'betrag' => 800], WriteOptions::ui());
            $this->assertSame([], $this->titles($owner), 'Im Papierkorb meldet sie nichts.');

            $browser->visit($trashed('0'))->waitForText(self::OWNER, 15);
            $this->rowAction($browser, self::OWNER, 'Wiederherstellen')->waitForText('Alles davon gilt danach wieder', 15)->pause(300);
            $this->clickVisibleButton($browser, 'Wiederherstellen')->waitForText('wiederhergestellt', 15);
            // Eine neue Anfrage: Die Regeln samt Eigentümerin sind je Anfrage geladen (scoped).
            app()->forgetScopedInstances();
            app(RecordWriter::class)->create($this->table(), ['zweck' => 'Hotel', 'betrag' => 900], WriteOptions::ui());
            $this->assertSame(['Spese Hotel'], $this->titles($owner));

            $owner->fresh()->delete();
            $browser->visit($trashed('0'))->waitForText(self::OWNER, 15);
            $this->rowAction($browser, self::OWNER, 'Endgültig löschen')->waitForText('Alles davon wird mitgelöscht', 15)->pause(300);
            $this->clickVisibleButton($browser, 'Löschen')->waitUntilMissingText(self::OWNER, 15);
            $browser->visit('/admin/rules')->waitFor('.fi-page', 15)->assertDontSee('Grosse Spesen');
        });

        $this->assertNull(User::withTrashed()->find($owner->id));
        $this->assertSame(0, ProcessDefinition::query()->rules()->count());
    }

    /** REG-21 */
    public function test_the_usages_tab_names_the_rule_and_renaming_a_field_rewrites_it(): void
    {
        $rule = $this->receiptRule();
        $table = $this->table();

        $this->browse(function (Browser $browser) use ($table): void {
            $this->openFieldList($this->login($browser, self::ADMIN)->visit("/admin/table-designer/{$table->id}/edit"));
            $browser->clickAtXPath("//*[contains(@class, 'fi-tabs-item')][contains(., 'Verwendet in')]")
                ->waitForText('Beleg ab 1000', 15)
                ->assertSee('Regel, Lauf, Prozess')
                ->assertSee('Version 1')
                ->assertSee('Felder: Betrag, Bemerkung');

            $browser->clickAtXPath("//*[contains(@class, 'fi-tabs-item')][contains(., 'Felder')]")->waitForText('Feld hinzufügen', 15);
            $this->rowAction($browser, 'bemerkung', 'Bearbeiten')->waitFor('[id="'.self::MODAL.'name"]', 15);
            $browser->clear('[id="'.self::MODAL.'name"]')->type('[id="'.self::MODAL.'name"]', 'notiz');
            $this->clickVisibleButton($browser, 'Speichern')->waitUntilMissing('[id="'.self::MODAL.'name"]', 15);
        });

        $version = $rule->refresh()->currentVersion();
        $this->assertNotNull($version);
        $this->assertSame('betrag > 1000 and isblank(notiz)', $version->definition['trigger']['when']);
        $this->assertNotNull($version->approved_at, 'Umbenennen lässt die Freigabe stehen.');

        try {
            app(RecordWriter::class)->create($this->table(), ['zweck' => 'Flug', 'betrag' => 1500], WriteOptions::ui());
            $this->fail('Die umbenannte Regel lehnt weiter ab.');
        } catch (BusinessRuleException) {
            $this->addToAssertionCount(1);
        }
    }

    /** Eingeklappten Abschnitt (Attribut $marker) aufklappen, wie ein Klick auf seine Überschrift. */
    private function expandSection(Browser $browser, string $marker): Browser
    {
        $browser->script("const el = document.querySelector('[{$marker}]'); window.dispatchEvent(new CustomEvent('expand-section', {detail: {id: el.id}}));");

        return $browser->pause(400);
    }
}
