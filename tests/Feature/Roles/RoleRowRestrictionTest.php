<?php

declare(strict_types=1);

namespace Tests\Feature\Roles;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterSummary;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\RowAccess\RowRestrictionProbe;
use App\DynamicData\Write\RecordWriter;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Einschränkungen der Zeilenrechte im Rollenformular (B-020 Z2d, ROW_ACCESS.md §8): speichern als Baum, Fehler mit
 * Position, Zusammenfassung in Worten, Zähler zur Probe, Hinweise, Kurzwahl, Kopieren einer Rolle.
 */
class RoleRowRestrictionTest extends DynamicDataTestCase
{
    private App $saftApp;

    private CustomTable $kunden;

    private CustomTable $bestellungen;

    private Role $role;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->actingAs($this->superAdmin());
        $this->saftApp = self::ensureTestApp();

        $this->kunden = $this->service()->createTable(['app_id' => $this->saftApp->id, 'name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost', 'label' => ['de' => 'Osten']], ['value' => 'west', 'label' => ['de' => 'Westen']]]]],
            ['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user'],
        ]);
        $this->bestellungen = $this->service()->createTable(['app_id' => $this->saftApp->id, 'name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
        ]);

        $this->role = Role::query()->create(['name' => 'vertrieb', 'guard_name' => 'web', 'app_id' => $this->saftApp->id]);
        $this->role->givePermissionTo([DataPermissions::name('kunden', 'view'), DataPermissions::name('bestellungen', 'view')]);
    }

    private function restriction(string $table): ?RowRestriction
    {
        return RowRestriction::query()->where('role_id', $this->role->id)->where('custom_table_id', app(CustomTableLookup::class)->byName($table)?->id)->first();
    }

    public function test_form_saves_the_tree_shows_it_as_formula_and_removes_it_when_emptied(): void
    {
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertSchemaComponentVisible('row-rights.row-access')
            ->assertSchemaComponentVisible('row-rights.row-access.row-access-kunden')
            ->assertFormSet(['row_access.kunden' => ''])
            ->fillForm(['row_access.kunden' => "region = 'ost' or betreuer = user()", 'row_access.bestellungen' => 'master(kunde_id)'])
            ->call('save')
            ->assertHasNoFormErrors();

        $kunden = $this->restriction('kunden');
        $this->assertNotNull($kunden);
        $this->assertSame(['op' => 'or'], array_intersect_key((array) $kunden->view_filter, ['op' => 1]), 'Gespeichert wird der Baum, kein Text.');
        $this->assertSame(['master_id' => $this->fieldId('bestellungen', 'kunde_id')], $this->restriction('bestellungen')?->view_filter);
        $this->assertNull($kunden->change_filter);

        // Beim Laden steht der Text wieder in der Eingabe (aus dem Baum erzeugt); Leeren entfernt die Einschränkung.
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertFormSet(['row_access.kunden' => "region = 'ost' or betreuer = user()", 'row_access.bestellungen' => 'master(kunde_id)'])
            ->fillForm(['row_access.kunden' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($this->restriction('kunden'));
        $this->assertNotNull($this->restriction('bestellungen'));
    }

    public function test_change_condition_is_saved_beside_the_view_condition_and_only_with_a_changing_right(): void
    {
        // Nur *sehen*: keine zweite Bedingung; ein Haken bei „ändern“ bringt sie (live).
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertDontSeeHtml('data-row-access-change-input="kunden"')
            ->fillForm(['data_permissions' => ['kunden' => ['view', 'update'], 'bestellungen' => ['view']]])
            ->assertSeeHtml('data-row-access-change-input="kunden"')
            ->assertDontSeeHtml('data-row-access-change-input="bestellungen"')
            ->fillForm(['row_access.kunden' => "region = 'ost'", 'row_access_change.kunden' => 'betreuer = user()'])
            ->assertSee('Ändern und Löschen nur, wenn „Betreuer“ die angemeldete Person ist.')
            ->call('save')
            ->assertHasNoFormErrors();

        $kunden = $this->restriction('kunden');
        $this->assertSame(['op' => '=', 'left' => ['field_id' => $this->fieldId('kunden', 'betreuer')], 'right' => ['call' => 'user']], $kunden?->change_filter);
        $this->assertNotNull($kunden->view_filter);

        // Nur *ändern* ohne *sehen*: bleibt; ungültig: Fehler am Feld.
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertFormSet(['row_access.kunden' => "region = 'ost'", 'row_access_change.kunden' => 'betreuer = user()'])
            ->fillForm(['row_access.kunden' => '', 'row_access_change.kunden' => "region = 'nord'"])
            ->call('save')
            ->assertHasFormErrors(['row_access_change.kunden'])
            ->fillForm(['row_access_change.kunden' => "region = 'west'"])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNull($this->restriction('kunden')?->view_filter);
        $this->assertNotNull($this->restriction('kunden')?->change_filter);

        // Ohne Recht anlegen, ändern oder löschen gilt sie nicht mehr und wird entfernt (mit ihr die ganze Zeile).
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['data_permissions' => ['kunden' => ['view'], 'bestellungen' => ['view']]])
            ->assertDontSeeHtml('data-row-access-change-input="kunden"')
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNull($this->restriction('kunden'));
    }

    public function test_row_permissions_tab_lists_only_the_tables_ticked_in_the_table_permissions_tab(): void
    {
        $this->role->revokePermissionTo(DataPermissions::name('bestellungen', 'view'));

        $component = Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertSchemaComponentVisible('row-rights')
            ->assertSchemaComponentVisible('row-rights.row-access.row-access-kunden')
            ->assertSchemaComponentDoesNotExist('row-rights.row-access.row-access-bestellungen');

        // Ein Haken in der Matrix (live) bringt die Zeile; ohne Haken bleibt nur der Hinweis.
        $component->fillForm(['data_permissions' => ['kunden' => ['view'], 'bestellungen' => ['create']]])
            ->assertSchemaComponentVisible('row-rights.row-access.row-access-bestellungen')
            ->fillForm(['data_permissions' => ['kunden' => [], 'bestellungen' => []]])
            ->assertSchemaComponentDoesNotExist('row-rights.row-access.row-access-kunden')
            ->assertSee('Im Reiter „Tabellenrechte“ ist noch keine Tabelle angehakt.');

        // Systemrolle und Rolle ohne App: kein Reiter.
        Livewire::test(EditRole::class, ['record' => Role::findByName(User::ROLE_DEFAULT)->getRouteKey()])
            ->assertSchemaComponentHidden('row-rights');
    }

    public function test_invalid_formula_is_an_error_at_the_field_with_position_and_nothing_is_saved(): void
    {
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['row_access.kunden' => "firma < 'Ost AG'"])
            ->call('save')
            ->assertHasFormErrors(['row_access.kunden']);

        $this->assertNull($this->restriction('kunden'));

        $errors = Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['row_access.kunden' => "region = 'nord'"])
            ->call('save')
            ->errors()->get('data.row_access.kunden');
        $this->assertStringContainsString('Zeichen 10', implode(' ', $errors));
        $this->assertStringContainsString('„nord“ ist kein Wert der Auswahl „region“', implode(' ', $errors));
    }

    public function test_new_role_saves_restrictions_together_with_its_rights(): void
    {
        Livewire::test(CreateRole::class)
            ->fillForm(['name' => 'ost', 'app_id' => $this->saftApp->id, 'data_permissions' => ['kunden' => ['view']], 'row_access' => ['kunden' => "region = 'ost'"]])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::findByName('ost');
        $this->assertTrue($role->hasPermissionTo(DataPermissions::name('kunden', 'view')));
        $this->assertSame(['op' => '=', 'left' => ['field_id' => $this->fieldId('kunden', 'region')], 'right' => ['str' => 'ost']], $role->rowRestrictions()->sole()->view_filter);
    }

    public function test_summary_in_words_in_two_languages(): void
    {
        $analyzer = app(RowFilterAnalyzer::class);
        $summary = app(RowFilterSummary::class);
        $kunden = app(CustomTableLookup::class)->byName('kunden');
        $bestellungen = app(CustomTableLookup::class)->byName('bestellungen');

        $this->assertSame('Nur Kunden, bei denen „Region“ „Osten“ ist oder „Betreuer“ die angemeldete Person ist.', $summary->sentence($kunden, $analyzer->compile("region = 'ost' or betreuer = user()", $kunden)));
        $this->assertSame('Nur Bestellungen, bei denen der verknüpfte Datensatz in „Kunde“ sichtbar ist.', $summary->sentence($bestellungen, $analyzer->compile('master(kunde_id)', $bestellungen)));
        $this->assertSame('Nur Bestellungen, bei denen („Kunde › Region“ nicht „Westen“ ist oder „Kunde › Betreuer“ leer ist) und „Angelegt von“ die angemeldete Person ist.', $summary->sentence($bestellungen, $analyzer->compile("(kunde_id.region <> 'west' or isblank(kunde_id.betreuer)) and created_by = user()", $bestellungen)));
        $this->assertSame('Nur Kunden, bei denen es Bestellungen gibt, bei denen „Angelegt von“ die angemeldete Person ist.', $summary->sentence($kunden, $analyzer->compile('exists(bestellungen, created_by = user())', $kunden)));

        app()->setLocale('en');
        $this->assertSame('Only Kunden where “Region” is “Osten” or “Betreuer” is the signed-in person.', $summary->sentence($kunden, $analyzer->compile("region = 'ost' or betreuer = user()", $kunden)));
        $this->assertSame('Only Kunden where there are Bestellungen where “Created by” is the signed-in person.', $summary->sentence($kunden, $analyzer->compile('exists(bestellungen, created_by = user())', $kunden)));

        // Die Zusammenfassung steht als Beschreibung der Zeile im Formular.
        app()->setLocale('de');
        $this->restrict('kunden', "region = 'ost'");
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertSee('Nur Kunden, bei denen „Region“ „Osten“ ist.')
            ->assertSee('Keine Einschränkung: alle Datensätze.');
    }

    private function restrict(string $table, string $formula): void
    {
        $custom = app(CustomTableLookup::class)->byName($table);
        RowRestriction::query()->create(['role_id' => $this->role->id, 'custom_table_id' => $custom->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $custom)]);
    }

    public function test_probe_counts_for_a_chosen_person_without_changing_the_login(): void
    {
        $anna = User::factory()->create(['name' => 'Anna Muster'])->assignRole($this->role);
        $writer = app(RecordWriter::class);
        $writer->create($this->kunden, ['firma' => 'Ost AG', 'region' => 'ost', 'betreuer' => $anna->id]);
        $writer->create($this->kunden, ['firma' => 'Ost GmbH', 'region' => 'ost']);
        $writer->create($this->kunden, ['firma' => 'West AG', 'region' => 'west']);
        $kunden = app(CustomTableLookup::class)->byName('kunden');
        $tree = app(RowFilterAnalyzer::class)->compile('betreuer = user()', $kunden);

        $this->assertSame(['visible' => 1, 'total' => 3, 'changeable' => null], app(RowRestrictionProbe::class)->count($anna, $kunden, $tree));
        $this->assertSame(['visible' => 2, 'total' => 3, 'changeable' => null], app(RowRestrictionProbe::class)->count($anna, $kunden, app(RowFilterAnalyzer::class)->compile("region = 'ost'", $kunden)));
        $this->assertTrue(auth()->user()->isSuperAdmin(), 'Die Anmeldung bleibt.');

        // Im Formular: Person wählen, Text mit Zahlen; Mitglieder der Rolle stehen zur Wahl.
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['row_access.kunden' => 'betreuer = user()', 'row_access_probe.kunden' => $anna->id])
            ->assertSee('Für Anna Muster wären 1 von 3 Datensätzen in „Kunden“ sichtbar.')
            ->assertDontSee('Davon änderbar');

        // Mit Bedingung *ändern* (Z3b): davon änderbar, *sehen* ∧ *ändern*.
        $this->assertSame(['visible' => 2, 'total' => 3, 'changeable' => 1], app(RowRestrictionProbe::class)->count($anna, $kunden, app(RowFilterAnalyzer::class)->compile("region = 'ost'", $kunden), $tree));
        $this->role->givePermissionTo(DataPermissions::name('kunden', 'update'));
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['row_access.kunden' => "region = 'ost'", 'row_access_change.kunden' => 'betreuer = user()', 'row_access_probe.kunden' => $anna->id])
            ->assertSee('Für Anna Muster wären 2 von 3 Datensätzen in „Kunden“ sichtbar. Davon änderbar: 1.');
    }

    public function test_hints_for_fields_without_index_and_for_the_activity_log_right(): void
    {
        $this->assertFalse($this->kunden->fields->firstWhere('name', 'region')->needsIndex());

        $component = Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertSchemaComponentHidden('row-rights.row-access-activity-log')
            ->fillForm(['row_access.kunden' => "region = 'ost'"])
            ->assertSee('Ohne Index: „Region“')
            ->assertSchemaComponentHidden('row-rights.row-access-activity-log');

        $component->fillForm(['permissions' => [(string) Permission::findByName('activity_log.view')->id]])
            ->assertSchemaComponentVisible('row-rights.row-access-activity-log');
    }

    public function test_text_comparison_hints_at_the_missing_index_and_at_values_without_a_match(): void
    {
        app(RecordWriter::class)->create($this->kunden, ['firma' => 'Ost AG', 'region' => 'ost']);

        // Gross-/Kleinschreibung egal: Treffer, nur der Index-Hinweis für Text (nicht „Ohne Index“).
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['row_access.kunden' => "firma = 'ost ag'", 'row_access.bestellungen' => "kunde_id.firma = 'Ost-AG'"])
            ->assertSee('Textvergleiche nutzen keinen Index.')
            ->assertDontSee('Ohne Index: „Firma“')
            ->assertDontSee('Kein Datensatz in „Kunden“ hat „Firma“ = „ost ag“')
            // Über den Pfad: geprüft in der Tabelle am Ende des Pfads.
            ->assertSee('Kein Datensatz in „Kunden“ hat „Firma“ = „Ost-AG“ – Schreibweise prüfen.')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['op' => '=', 'left' => ['field_id' => $this->fieldId('kunden', 'firma')], 'right' => ['str' => 'ost ag']], $this->restriction('kunden')?->view_filter, 'Hinweis, kein Fehler.');
    }

    public function test_formula_editor_offers_fields_paths_the_master_shortcut_and_the_summary(): void
    {
        // Die Bedingung steht im Reiter Zeilenrechte, je Tabelle in einem eigenen Abschnitt.
        $editor = static fn (string $table): TestAction => TestAction::make('formulaEditor')
            ->schemaComponent("row-rights.row-access.row-access-{$table}.row_access.{$table}", schema: 'form');

        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->assertSeeHtml('data-row-access-input="kunden"')
            ->mountAction($editor('bestellungen'))
            ->assertMountedActionModalSee('Formel bearbeiten – Zeilenrechte „Bestellungen“ – sehen')
            ->assertMountedActionModalSeeHtml('data-formula-block="master(kunde_id)"')
            ->assertMountedActionModalSeeHtml('data-formula-block="kunde_id.region"')
            ->assertMountedActionModalSeeHtml('data-formula-block="user()"')
            // Das Zeilenrecht rechnet nicht: keine Rechenzeichen, keine Funktionen der Formeln.
            ->assertMountedActionModalDontSeeHtml('data-formula-block=" + "')
            ->assertMountedActionModalDontSeeHtml('data-formula-block="round("')
            ->assertMountedActionModalSee('Keine Einschränkung: alle Datensätze.')
            ->fillForm(['formula' => 'master(kunde_id)'])
            ->assertMountedActionModalSeeHtml('data-formula-check="ok"')
            ->fillForm(['formula' => 'kunde_id.unbekannt = 1'])
            ->assertMountedActionModalSeeHtml('data-formula-check="error"')
            ->fillForm(['formula' => 'master(kunde_id)'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertSchemaStateSet(['row_access.bestellungen' => 'master(kunde_id)'])
            ->mountAction($editor('kunden'))
            ->assertMountedActionModalSeeHtml('data-formula-block="exists(bestellungen, "');
    }

    public function test_person_tables_and_roles_are_offered_counted_and_summarised(): void
    {
        $this->service()->createTable(['app_id' => $this->saftApp->id, 'name' => 'mitarbeitende', 'label' => 'Mitarbeitende'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'benutzer', 'label' => 'Benutzer', 'type' => 'user'],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
        ]);
        $this->service()->addField($this->kunden, ['name' => 'betreuung', 'label' => 'Betreuung', 'type' => 'relation', 'options' => ['table' => 'mitarbeitende', 'display_field' => 'name']]);
        $anna = User::factory()->create(['name' => 'Anna Muster'])->assignRole($this->role);
        $writer = app(RecordWriter::class);
        $writer->create(app(CustomTableLookup::class)->byName('mitarbeitende'), ['name' => 'Anna', 'benutzer' => $anna->id, 'region' => 'west']);
        $writer->create($this->kunden, ['firma' => 'Ost AG', 'region' => 'ost']);
        $writer->create($this->kunden, ['firma' => 'West AG', 'region' => 'west']);
        $editor = static fn (string $table): TestAction => TestAction::make('formulaEditor')
            ->schemaComponent("row-rights.row-access.row-access-{$table}.row_access.{$table}", schema: 'form');

        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->mountAction($editor('kunden'))
            ->assertMountedActionModalSee('Eigener Datensatz')
            ->assertMountedActionModalSeeHtml('data-formula-block="me(&#039;mitarbeitende&#039;).region"')
            ->assertMountedActionModalSeeHtml('data-formula-block="me(&#039;mitarbeitende&#039;)"')
            ->assertMountedActionModalSeeHtml('data-formula-block="has_role(&#039;vertrieb&#039;)"')
            ->assertMountedActionModalDontSeeHtml('data-formula-block="me(&#039;mitarbeitende&#039;).benutzer"')
            ->fillForm(['formula' => "region = me('mitarbeitende').region or has_role('vertrieb')"])
            ->assertMountedActionModalSeeHtml('data-formula-check="ok"');

        // Bestellungen haben keine Verknüpfung auf Mitarbeitende: kein Baustein für den Datensatz selbst.
        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->mountAction($editor('bestellungen'))
            ->assertMountedActionModalSeeHtml('data-formula-block="me(&#039;mitarbeitende&#039;).region"')
            ->assertMountedActionModalDontSeeHtml('data-formula-block="me(&#039;mitarbeitende&#039;)"');

        Livewire::test(EditRole::class, ['record' => $this->role->getRouteKey()])
            ->fillForm(['row_access.kunden' => "region = me('mitarbeitende').region", 'row_access_probe.kunden' => $anna->id])
            ->assertSee('Nur Kunden, bei denen „Region“ gleich „Region“ des eigenen Datensatzes in „Mitarbeitende“ ist.')
            ->assertSee('Für Anna Muster wären 1 von 2 Datensätzen in „Kunden“ sichtbar.')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame("region = me('mitarbeitende').region", RowFilterTree::print((array) $this->restriction('kunden')?->view_filter));
    }

    public function test_copying_a_role_takes_the_restrictions_of_the_target_app_along(): void
    {
        $this->restrict('kunden', "region = 'ost'");
        $other = App::query()->create(['name' => ['de' => 'Personal'], 'prefix' => 'hr', 'sort_order' => 2]);
        $this->service()->createTable(['app_id' => $other->id, 'name' => 'hr_personen', 'label' => 'Personen'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $this->role->givePermissionTo(DataPermissions::name('hr_personen', 'view'));
        RowRestriction::query()->create(['role_id' => $this->role->id, 'custom_table_id' => app(CustomTableLookup::class)->byName('hr_personen')->id, 'view_filter' => ['system' => 'created_by', 'op' => '=', 'left' => ['system' => 'created_by'], 'right' => ['call' => 'user']]]);

        $copy = $this->role->copyAs('vertrieb-kopie', $this->saftApp->id);

        $this->assertSame(['kunden'], $copy->rowRestrictions()->with('custom_table')->get()->map(static fn (RowRestriction $r): string => (string) $r->custom_table?->name)->all());
        $this->assertSame($this->restriction('kunden')?->view_filter, $copy->rowRestrictions()->sole()->view_filter);
    }
}
