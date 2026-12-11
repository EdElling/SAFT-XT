<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Services\DynamicSchemaService;
use Illuminate\Support\Facades\File;
use Laravel\Dusk\Browser;
use Spatie\Permission\PermissionRegistrar;
use Tests\DuskTestCase;

/**
 * Zeilenrechte in der Oberfläche (B-020 Z2d–Z4, Bereich ROL): Rollenformular, Hinweis, Ansicht als Rolle und Person,
 * Schreiben, Ändern und Löschen nur bei bestimmten Datensätzen, Textvergleich.
 */
class RowAccessTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string ANNA = 'anna@example.com';

    private CustomTable $kunden;

    private Role $role;

    private User $anna;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin();
        $schema = app(DynamicSchemaService::class);
        $this->kunden = $schema->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost', 'label' => ['de' => 'Osten']], ['value' => 'west', 'label' => ['de' => 'Westen']]]]],
            ['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user'],
        ]);
        $bestellungen = $schema->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
        ]);
        $schema->updateTable($this->kunden, ['detail_field_ids' => [$bestellungen->fields()->where('name', 'kunde_id')->value('id')]]);
        app(DataMenu::class)->ensure($this->kunden);
        app(DataMenu::class)->ensure($bestellungen);

        $schema->createTable(['name' => 'artikel', 'label' => 'Artikel'], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $this->role = Role::create(['name' => 'vertrieb', 'guard_name' => 'web']);
        $this->role->givePermissionTo([DataPermissions::name('kunden', 'view'), DataPermissions::name('bestellungen', 'view')]);
        $this->anna = $this->activeUser(self::ANNA);
        $this->anna->forceFill(['name' => 'Anna Muster'])->save();
        $this->anna->assignRole($this->role, User::ROLE_DEFAULT);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $writer = app(RecordWriter::class);
        $ost = $writer->create($this->kunden, ['firma' => 'Ost AG', 'region' => 'ost', 'betreuer' => $this->anna->id]);
        $writer->create($this->kunden, ['firma' => 'Ost GmbH', 'region' => 'ost']);
        $writer->create($this->kunden, ['firma' => 'West AG', 'region' => 'west']);
        $writer->create($bestellungen, ['nummer' => 'B-1', 'kunde_id' => $ost->id]);
    }

    private function restrict(string $formula): void
    {
        RowRestriction::query()->create([
            'role_id' => $this->role->id,
            'custom_table_id' => $this->kunden->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $this->kunden),
        ]);
    }

    /** Einschränkung *ändern* zur bestehenden Einschränkung der Rolle auf „kunden“ (Z3b). */
    private function restrictChanges(string $formula): void
    {
        RowRestriction::query()->where('role_id', $this->role->id)->where('custom_table_id', $this->kunden->id)->sole()
            ->update(['change_filter' => app(RowFilterAnalyzer::class)->compile($formula, $this->kunden)]);
    }

    /** Anzahl der Knöpfe mit dieser Beschriftung in der Zeile des Kunden. */
    private function buttonsInRow(Browser $browser, string $firma, string $label): int
    {
        $xpath = "//tr[contains(@class, 'fi-ta-row')][contains(., '{$firma}')]//button[normalize-space(.)='{$label}' or @aria-label='{$label}']";

        return (int) $browser->script('return document.evaluate('.json_encode($xpath).', document, null, XPathResult.ORDERED_NODE_SNAPSHOT_TYPE, null).snapshotLength;')[0];
    }

    /** Der Rolle weitere Datenrechte auf „kunden“ geben (Z3a). */
    private function grant(string ...$actions): void
    {
        $this->role->givePermissionTo(array_map(static fn (string $action): string => DataPermissions::name('kunden', $action), $actions));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** @return array<string, string> Firma => Region aller Kunden, ohne Zeilenrechte */
    private function regions(): array
    {
        return DynamicRecord::forTable($this->kunden)->newQuery()->withoutRowAccess()->orderBy('id')->pluck('region', 'firma')->all();
    }

    /** Formeleditor (B-209 E2) der Bedingung *sehen* einer Tabelle öffnen. */
    private function openEditor(Browser $browser, string $table): void
    {
        $browser->script("Array.from(document.querySelector('textarea[data-row-access-input=\"{$table}\"]').closest('.fi-fo-field').querySelectorAll('button')).find((b) => b.textContent.trim() === 'Editor').click()");
        $browser->waitFor('textarea[data-formula-editor-input]', 15);
    }

    /** ROL-27 */
    public function test_restriction_is_entered_in_the_role_form_with_summary_probe_and_hints(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$this->role->id}/edit?tab=row-rights")
                ->waitForText('Nur Datensätze, für die gilt …', 15)
                ->assertSee('Keine Einschränkung: alle Datensätze.')
                ->assertSee('Kunden')
                ->assertDontSee('Artikel');

            // Zeile „Kunden“ aufklappen, Bedingung per Hand eingeben.
            $browser->script("document.querySelector('[data-row-access-table=\"kunden\"] button').click()");
            $browser->pause(400)
                ->type('textarea[data-row-access-input="kunden"]', "region = 'nord'")
                ->waitForText('ist kein Wert der Auswahl', 15);

            // Formeleditor (B-209 E2): Bausteine des Zeilenrechts, Prüfung mit der Zusammenfassung in Worten.
            $this->openEditor($browser, 'kunden');
            $browser->waitFor('textarea[data-formula-editor-input]', 15)->clear('textarea[data-formula-editor-input]');
            $this->insertFormulaBlock($browser, 'Felder dieser Tabelle', 'Region (region)');
            $browser->keys('textarea[data-formula-editor-input]', " = 'ost'");
            $this->insertFormulaBlock($browser, 'Rechenzeichen und Vergleiche', 'or');
            $this->insertFormulaBlock($browser, 'Felder dieser Tabelle', 'Betreuer (betreuer)');
            $this->insertFormulaBlock($browser, 'Rechenzeichen und Vergleiche', '=');
            $this->insertFormulaBlock($browser, 'Funktionen', 'user');
            $browser->assertInputValue('textarea[data-formula-editor-input]', "region = 'ost' or betreuer = user()")
                ->waitForTextIn('[data-formula-check]', 'Nur Kunden, bei denen „Region“ „Osten“ ist oder „Betreuer“ die angemeldete Person ist.', 15)
                ->screenshot('rol-27-formula-editor');
            $this->clickVisibleButton($browser, 'Übernehmen');
            $browser->waitUntilMissing('textarea[data-formula-editor-input]', 15)
                ->assertInputValue('textarea[data-row-access-input="kunden"]', "region = 'ost' or betreuer = user()")
                ->waitForText('Nur Kunden, bei denen „Region“ „Osten“ ist oder „Betreuer“ die angemeldete Person ist.', 15)
                ->assertSee('Ohne Index: „Region“');

            // Zähler zur Probe für Anna (Mitglied der Rolle).
            // Zähler zur Probe: Person wählen (nur die sichtbare Liste; jede Tabelle hat ihre eigene).
            $browser->click('[data-row-access-probe="kunden"] button')->pause(700);
            $browser->script("Array.from(document.querySelectorAll('.fi-select-input-option')).find((o) => o.offsetParent !== null && o.textContent.includes('Anna Muster'))?.click()");
            $browser->waitForText('Für Anna Muster wären 2 von 3 Datensätzen in „Kunden“ sichtbar.', 15);

            $browser->press('Speichern')->waitForText('Gespeichert', 15);
            $this->assertSame('or', RowRestriction::query()->where('role_id', $this->role->id)->sole()->view_filter['op']);

            // Beim erneuten Öffnen sind die Zeilen zugeklappt, die Kopfzeile zeigt die Zusammenfassung, die Formel steht im Feld;
            // die Kurzwahl für Bestellungen schreibt master(kunde_id).
            $browser->visit("/admin/roles/{$this->role->id}/edit?tab=row-rights")->waitFor('[data-row-access-table="kunden"]', 15)
                ->assertSee('Nur Kunden, bei denen „Region“ „Osten“ ist oder „Betreuer“ die angemeldete Person ist.');
            $browser->script("document.querySelector('[data-row-access-table=\"kunden\"] button').click()");
            $browser->waitFor('textarea[data-row-access-input="kunden"]', 15)
                ->assertInputValue('textarea[data-row-access-input="kunden"]', "region = 'ost' or betreuer = user()");
            $browser->script("document.querySelector('[data-row-access-table=\"bestellungen\"] button').click()");
            $browser->pause(400);
            $this->openEditor($browser, 'bestellungen');
            $this->insertFormulaBlock($browser, 'Kurzwahl „wie Master-Tabelle“', 'wie „Kunden“ über „Kunde“');
            $this->clickVisibleButton($browser, 'Übernehmen');
            $browser->waitUntilMissing('textarea[data-formula-editor-input]', 15)
                ->waitForText('Nur Bestellungen, bei denen der verknüpfte Datensatz in „Kunde“ sichtbar ist.', 15)
                ->press('Speichern')->waitForText('Gespeichert', 15);
            $this->assertSame(2, RowRestriction::query()->where('role_id', $this->role->id)->count());
        });
    }

    /** ROL-45 */
    public function test_person_table_and_role_are_used_in_a_restriction(): void
    {
        $schema = app(DynamicSchemaService::class);
        $mitarbeitende = $schema->createTable(['name' => 'mitarbeitende', 'label' => 'Mitarbeitende'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'benutzer', 'label' => 'Benutzer', 'type' => 'user'],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
        ]);
        app(RecordWriter::class)->create($mitarbeitende, ['name' => 'Anna', 'benutzer' => $this->anna->id, 'region' => 'ost']);
        Role::create(['name' => 'leitung', 'guard_name' => 'web']);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$this->role->id}/edit?tab=row-rights")
                ->waitFor('[data-row-access-table="kunden"]', 15);
            $browser->script("document.querySelector('[data-row-access-table=\"kunden\"] button').click()");
            $browser->pause(400);

            // Formeleditor: Gruppen „Eigener Datensatz“ und „Rollen der App“ (B-020 Z4).
            $this->openEditor($browser, 'kunden');
            $browser->clear('textarea[data-formula-editor-input]')
                ->assertSee('Eigener Datensatz')
                ->keys('textarea[data-formula-editor-input]', "region = me('mitarbeitende').region or ");
            $this->insertFormulaBlock($browser, 'Rollen der App', 'leitung');
            $browser->assertInputValue('textarea[data-formula-editor-input]', "region = me('mitarbeitende').region or has_role('leitung')")
                ->waitForTextIn('[data-formula-check]', 'Nur Kunden, bei denen „Region“ gleich „Region“ des eigenen Datensatzes in „Mitarbeitende“ ist oder die Person die Rolle „leitung“ hat.', 15)
                ->screenshot('rol-45-formula-editor');
            $this->clickVisibleButton($browser, 'Übernehmen');
            $browser->waitUntilMissing('textarea[data-formula-editor-input]', 15);

            // Zähler zur Probe: Anna hat einen eigenen Datensatz in der Region „ost“, die Rolle „leitung“ nicht.
            $browser->click('[data-row-access-probe="kunden"] button')->pause(700);
            $browser->script("Array.from(document.querySelectorAll('.fi-select-input-option')).find((o) => o.offsetParent !== null && o.textContent.includes('Anna Muster'))?.click()");
            $browser->waitForText('Für Anna Muster wären 2 von 3 Datensätzen in „Kunden“ sichtbar.', 15);

            $browser->press('Speichern')->waitForText('Gespeichert', 15);
            $this->assertSame('or', RowRestriction::query()->where('role_id', $this->role->id)->sole()->view_filter['op']);

            // Anna sieht die Kunden ihrer Region (neue Seite: die Meldung „Gespeichert“ verdeckt sonst das Benutzermenü).
            $browser->visit('/admin')->waitFor('.fi-user-menu-trigger', 15);
            $this->logout($browser);
            $this->login($browser, self::ANNA)->visit('/admin/data/kunden')
                ->waitForText('Ost GmbH', 15)
                ->assertSee('Ost AG')
                ->assertDontSee('West AG');
        });
    }

    /** ROL-28 */
    public function test_restricted_person_sees_only_her_records_with_a_hint(): void
    {
        $this->restrict("region = 'ost'");

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ANNA)->visit('/admin/data/kunden')
                ->waitForText('Eingeschränkte Ansicht (Rolle „vertrieb“)', 15)
                ->assertSee('Ost AG')
                ->assertSee('Ost GmbH')
                ->assertDontSee('West AG');
        });
    }

    /** ROL-29; ohne Person der Satz, dass user() leer ist (B-198) */
    public function test_super_admin_views_saft_as_role_and_person(): void
    {
        $this->restrict('betreuer = user()');

        $this->browse(function (Browser $browser): void {
            // Erst ohne Person: keine Kunden, dafür der Satz zur fehlenden Person.
            $this->login($browser, self::ADMIN)->visit('/admin/role-simulation')->waitForText('Rollen', 15)
                ->check('input[type="checkbox"][value="'.$this->role->id.'"]')
                ->press('Ansicht starten')
                ->waitFor('[data-role-simulation-banner]', 15)
                ->visit('/admin/data/kunden')
                ->waitFor('[data-row-access-no-person]', 15)
                ->assertSeeIn('[data-row-access-no-person]', 'Ohne gewählte Person ist „angemeldete Person“ leer')
                ->assertDontSee('Ost AG')
                ->pause(500)
                ->click('[data-role-simulation-banner] button[type="submit"]')
                ->waitUntilMissing('[data-role-simulation-banner]', 15);

            $browser->visit('/admin/role-simulation')->waitForText('Rollen', 15)
                ->check('input[type="checkbox"][value="'.$this->role->id.'"]');
            $this->pickOption($browser, 'form.person', 'Anna Muster');
            $browser->press('Ansicht starten')
                ->waitFor('[data-role-simulation-banner]', 15)
                ->assertSeeIn('[data-role-simulation-banner]', 'Ansicht als Rollen „benutzer“, „vertrieb“, als Anna Muster.')
                ->visit('/admin/data/kunden')
                ->waitForText('Eingeschränkte Ansicht (Rolle „vertrieb“)', 15)
                ->assertSee('Ost AG')
                ->assertDontSee('Ost GmbH')
                ->assertDontSee('West AG')
                ->assertMissing('[data-row-access-no-person]');

            $browser->pause(500)
                ->click('[data-role-simulation-banner] button[type="submit"]')
                ->waitUntilMissing('[data-role-simulation-banner]', 15)
                ->visit('/admin/data/kunden')->waitForText('West AG', 15)
                ->assertDontSee('Eingeschränkte Ansicht');
        });
    }

    /** ROL-30: Wer nur Kunden der Region Ost bearbeitet, kann einem Kunden nicht die Region West geben (Z3a). */
    public function test_editing_a_record_out_of_ones_own_view_is_refused(): void
    {
        $this->restrict("region = 'ost'");
        $this->grant('update');

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ANNA)->visit('/admin/data/kunden')->waitForText('Ost GmbH', 15);
            $browser->clickAtXPath("//tr[contains(@class, 'fi-ta-row')][contains(., 'Ost GmbH')]//button[normalize-space(.)='Bearbeiten' or @aria-label='Bearbeiten']")
                ->waitFor('select[id$=".region"]', 15)
                ->select('select[id$=".region"]', 'west')->pause(300);
            $this->clickVisibleButton($browser, 'Speichern')
                ->waitForText('Nach dieser Änderung dürften Sie den Datensatz nicht mehr bearbeiten.', 15)
                ->assertSee('Aktion nicht möglich');
        });

        $this->assertSame(['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west'], $this->regions());
    }

    /** ROL-31: Ein Import ausserhalb der Zeilenrechte scheitert mit der Zeile und legt nichts an (Z3a). */
    public function test_import_outside_ones_rows_names_the_row_and_creates_nothing(): void
    {
        $this->restrict("region = 'ost'");
        $this->grant('create', 'import');
        app(DynamicSchemaService::class)->updateTable($this->kunden, ['import_enabled' => true]);
        $directory = sys_get_temp_dir().'/saft-row-import-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($directory);
        file_put_contents($path = $directory.'/kunden.csv', "Firma;Region\nNord AG;ost\nSüd AG;west\n");

        $this->browse(function (Browser $browser) use ($path): void {
            $this->login($browser, self::ANNA)->visit('/admin/data/kunden')->waitForText('Ost GmbH', 15);
            $browser->clickAtXPath("//button[contains(., 'Importieren')]")->pause(300);
            $this->clickVisibleButton($browser, 'Datei importieren …');
            $browser->waitForText('Daten importieren: Kunden', 15)
                ->waitUntil('document.querySelector(\'.filepond--root input[type="file"]\') !== null', 15)->pause(300)
                ->attach('.filepond--root input[type="file"]', $path)
                ->waitFor('.filepond--item[data-filepond-item-state="processing-complete"]', 30);
            $this->clickVisibleButton($browser, 'Weiter')->waitForText('Die Datei ist in Ordnung', 30);
            $this->clickVisibleButton($browser, 'Importieren')
                ->waitForText('Zeile 3: Diesen Datensatz dürfen Sie so nicht anlegen; er liegt ausserhalb Ihrer Zeilenrechte.', 30);
        });

        File::deleteDirectory($directory);
        $this->assertSame(['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west'], $this->regions(), 'Auch „Nord AG“ ist zurückgenommen.');
    }

    /** ROL-32: Die Prüfung der Sammeländerung meldet Datensätze, die aus der eigenen Sicht fielen (Z3a). */
    public function test_bulk_edit_check_reports_records_that_would_leave_the_view(): void
    {
        $this->restrict("region = 'ost'");
        $this->grant('update');
        app(DynamicSchemaService::class)->updateTable($this->kunden, ['bulk_enabled' => true]);
        $ids = DynamicRecord::forTable($this->kunden)->newQuery()->withoutRowAccess()->where('region', 'ost')->pluck('id')->all();

        $this->browse(function (Browser $browser) use ($ids): void {
            $this->login($browser, self::ANNA)->visit('/admin/data/kunden')->waitForText('Ost GmbH', 15);

            foreach ($ids as $id) {
                $browser->clickAtXPath("(//input[contains(@class, 'fi-ta-record-checkbox')][@value='{$id}'])[1]")->pause(300);
            }

            $browser->clickAtXPath("//button[contains(normalize-space(.), 'Ändern …')]")->waitFor('[data-bulk-preview]', 15)->pause(300)
                ->click('input[id="mountedActionSchema0.changes.region.on"]')->pause(800)
                ->select('select[id="mountedActionSchema0.changes.region.region"]', 'west')->pause(800);
            $this->clickVisibleButton($browser, 'Nur prüfen')
                ->waitForText('Nichts geändert: 2 Datensätze bestehen die Prüfungen nicht.', 20)
                ->assertSee('Nach dieser Änderung dürften Sie den Datensatz nicht mehr bearbeiten.');
        });

        $this->assertSame(['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west'], $this->regions());
    }

    /** ROL-33: Zweite Bedingung „Ändern und Löschen nur, wenn …“ mit Textvergleich, Hinweisen und Zähler (Z3b, Z3c). */
    public function test_change_restriction_with_text_comparison_is_entered_in_the_role_form(): void
    {
        $this->restrict("region = 'ost'");
        $this->grant('update');

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit("/admin/roles/{$this->role->id}/edit?tab=row-rights")
                ->waitFor('[data-row-access-table="kunden"]', 15);
            $browser->script("document.querySelector('[data-row-access-table=\"kunden\"] button').click()");
            $browser->waitFor('textarea[data-row-access-change-input="kunden"]', 15)
                ->type('textarea[data-row-access-change-input="kunden"]', "firma = 'Nord AG'")
                ->waitForText('Kein Datensatz in „Kunden“ hat „Firma“ = „Nord AG“ – Schreibweise prüfen.', 15)
                ->assertSee('Textvergleiche nutzen keinen Index.')
                // Gross-/Kleinschreibung zählt nicht: „ost ag“ trifft „Ost AG“.
                ->type('textarea[data-row-access-change-input="kunden"]', "firma = 'ost ag'")
                ->waitForText('Ändern und Löschen nur, wenn „Firma“ „ost ag“ ist.', 15)
                ->assertDontSee('Schreibweise prüfen');

            $browser->click('[data-row-access-probe="kunden"] button')->pause(700);
            $browser->script("Array.from(document.querySelectorAll('.fi-select-input-option')).find((o) => o.offsetParent !== null && o.textContent.includes('Anna Muster'))?.click()");
            $browser->waitForText('Für Anna Muster wären 2 von 3 Datensätzen in „Kunden“ sichtbar. Davon änderbar: 1.', 15);

            $browser->press('Speichern')->waitForText('Gespeichert', 15);
        });

        $restriction = RowRestriction::query()->where('role_id', $this->role->id)->sole();
        $this->assertSame('=', $restriction->view_filter['op']);
        $this->assertSame(['str' => 'ost ag'], $restriction->change_filter['right']);
    }

    /** ROL-34: Bearbeiten und Löschen stehen nur bei Datensätzen, die die Person ändern darf; ansehen geht bei allen (Z3b). */
    public function test_edit_and_delete_buttons_only_on_changeable_records(): void
    {
        $this->restrict("region = 'ost'");
        $this->restrictChanges("firma = 'ost ag'");
        $this->grant('update', 'delete');

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ANNA)->visit('/admin/data/kunden')->waitForText('Ost GmbH', 15)->pause(500);

            $this->assertSame(1, $this->buttonsInRow($browser, 'Ost AG', 'Bearbeiten'), 'Bearbeiten bei Ost AG');
            $this->assertSame(1, $this->buttonsInRow($browser, 'Ost AG', 'Löschen'), 'Löschen bei Ost AG');
            $this->assertSame(0, $this->buttonsInRow($browser, 'Ost GmbH', 'Bearbeiten'), 'kein Bearbeiten bei Ost GmbH');
            $this->assertSame(0, $this->buttonsInRow($browser, 'Ost GmbH', 'Löschen'), 'kein Löschen bei Ost GmbH');
            $this->assertSame(1, $this->buttonsInRow($browser, 'Ost GmbH', 'Ansehen'), 'Ansehen bei Ost GmbH');
        });
    }
}
