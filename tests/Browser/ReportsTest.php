<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Apps\CurrentApp;
use App\Dashboard\DashboardLayout;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Report;
use App\Models\User;
use App\Services\DynamicSchemaService;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/** Auswertungen (Bereich RPT). */
class ReportsTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string MODAL = 'mountedActionSchema0.';

    /** Chart.js-Instanz über Filaments Alpine-Komponente (Chart.js ist nicht global). */
    private const string CHART = 'const el = document.querySelector("[data-chart-type=bar]"); const chart = el && window.Alpine ? window.Alpine.$data(el).getChart() : null;';

    protected function setUp(): void
    {
        parent::setUp();
        $this->superAdmin();

        $schema = app(DynamicSchemaService::class);
        $schema->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $schema->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
        ]);

        $acme = DynamicRecord::forTableName('kunden')->create(['name' => 'ACME']);
        $beta = DynamicRecord::forTableName('kunden')->create(['name' => 'Beta']);

        foreach ([['B-1', $acme, '100.00'], ['B-2', $acme, '50.50'], ['B-3', $beta, '1200.00']] as [$nr, $kunde, $betrag]) {
            DynamicRecord::forTableName('bestellungen')->create(['nummer' => $nr, 'kunde_id' => $kunde->id, 'betrag' => $betrag]);
        }
    }

    /** RPT-01 */
    public function test_designer_with_plus_menu_drag_and_drop_and_live_preview(): void
    {
        $ref = fn (string $table, string $field, array $path = []): string => implode('/', $path).':'.$this->fieldIdOf($table, $field);
        $relation = $this->fieldIdOf('bestellungen', 'kunde_id');

        $this->browse(function (Browser $browser) use ($ref, $relation): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-filter]', 5)
                ->type('[data-base-filter]', 'bestell')
                ->pause(300)
                ->assertVisible('[data-base-option="'.CustomTable::query()->where('name', 'bestellungen')->value('id').'"][data-kind="internal"]')
                ->assertMissing('[data-base-option="'.CustomTable::query()->where('name', 'kunden')->value('id').'"]')
                ->click('[data-base-option="'.CustomTable::query()->where('name', 'bestellungen')->value('id').'"]')
                ->waitFor('[data-zone="catalog"]', 15)
                ->assertSeeIn('[data-base-selected]', 'Bestellungen');

            // Über das ＋-Menü (Tastatur/Screenreader): Kunde › Name unter „Zeilen“.
            $kunde = $ref('kunden', 'name', [$relation]);
            $browser->click("[data-zone=\"catalog\"] [data-ref=\"{$kunde}\"] button")->pause(400);
            $this->clickVisibleButton($browser, 'Spalten der Liste')->waitForText('Liste: Kunde › Name', 15);

            // Ziehen und Ablegen: Betrag in „Werte“ – die Vorschau gruppiert und summiert sofort.
            $browser->drag("[data-zone=\"catalog\"] [data-ref=\"{$ref('bestellungen', 'betrag')}\"]", '[data-zone="values"]')
                ->waitForText('Summe Betrag je Kunde › Name', 15)
                ->assertSeeIn('[data-report-table]', '150,50')
                ->assertSeeIn('[data-report-table]', '1.200,00');

            $browser->click('[data-visual="bar"]')->waitFor('[data-chart-type="bar"] canvas', 15);

            $browser->type('input[id="form.name"]', 'Umsatz je Kunde');
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser->pause(300), 'Speichern')
                ->waitForText('Summe Betrag je Kunde › Name', 15)
                ->assertPathBeginsWith('/admin/reports/')
                ->waitFor('[data-chart-type="bar"] canvas', 15);
        });

        $this->assertSame('bar', Report::query()->where('name', 'Umsatz je Kunde')->sole()->definition['visual']['type']);
    }

    /** RPT-26: mehrstufige Sortierung (B-185) – Bereich „Sortierung“, Umschalt+Klick, Stufen verschieben. */
    public function test_sorting_in_several_levels(): void
    {
        $ref = fn (string $table, string $field, array $path = []): string => implode('/', $path).':'.$this->fieldIdOf($table, $field);
        $relation = $this->fieldIdOf('bestellungen', 'kunde_id');
        $numbers = 'return [...document.querySelectorAll("[data-report-table] tbody tr")].map(tr => tr.cells[0].innerText.trim()).join(",");';

        $this->browse(function (Browser $browser) use ($ref, $relation, $numbers): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-filter]', 5)
                ->click('[data-base-option="'.CustomTable::query()->where('name', 'bestellungen')->value('id').'"]')
                ->waitFor('[data-zone="catalog"]', 15);

            foreach ([[$ref('bestellungen', 'nummer'), 'Liste: Nummer'], [$ref('kunden', 'name', [$relation]), 'Kunde › Name'], [$ref('bestellungen', 'betrag'), 'und Betrag']] as [$field, $text]) {
                $browser->click("[data-zone=\"catalog\"] [data-ref=\"{$field}\"] button")->pause(400);
                $this->clickVisibleButton($browser, 'Spalten der Liste')->waitForText($text, 15);
            }

            // Bereich „Sortierung“: zwei Stufen, die erste absteigend.
            $browser->assertSeeIn('[data-sort-add]', 'Sortierstufe hinzufügen')
                ->select('[data-sort-add]', 'row:1')
                ->waitForText('sortiert nach Kunde › Name aufsteigend', 15)
                ->select('[data-sort-zone] li:nth-child(1) select', 'desc')
                ->waitForText('sortiert nach Kunde › Name absteigend', 15)
                ->select('[data-sort-add]', 'row:2')
                ->waitForText('sortiert nach Kunde › Name absteigend, dann Betrag aufsteigend', 15)
                ->assertPresent('[data-report-table] [data-sort-level="2"]');
            $this->assertSame('B-3,B-2,B-1', $browser->script($numbers)[0]);

            // Stufen verschieben: Betrag wird die erste Stufe.
            $browser->drag('[data-sort-zone] li:nth-child(2) [data-handle]', '[data-sort-zone] li:nth-child(1)')
                ->waitForText('sortiert nach Betrag aufsteigend, dann Kunde › Name absteigend', 15);
            $this->assertSame('B-2,B-1,B-3', $browser->script($numbers)[0]);

            // Klick auf den Spaltenkopf ersetzt die Sortierung, Umschalt+Klick fügt eine Stufe hinzu.
            $browser->click('[data-report-table] thead th:nth-child(1) button')
                ->waitForText('sortiert nach Nummer aufsteigend', 15)
                ->assertMissing('[data-sort-zone] li:nth-child(2)');
            $browser->script('document.querySelector("[data-report-table] thead th:nth-child(3) button").dispatchEvent(new MouseEvent("click", { bubbles: true, shiftKey: true }));');
            $browser->waitForText('sortiert nach Nummer aufsteigend, dann Betrag aufsteigend', 15);

            $browser->type('input[id="form.name"]', 'Bestellungen sortiert');
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser->pause(300), 'Speichern')
                ->waitForText('sortiert nach Nummer aufsteigend, dann Betrag aufsteigend', 15)
                ->assertPathBeginsWith('/admin/reports/');
        });

        $this->assertSame(['asc', 'asc'], array_column(Report::query()->where('name', 'Bestellungen sortiert')->sole()->definition['sort'], 'dir'));
    }

    /** RPT-22: berechnete Spalte mit Datum (B-184) – Datumsfelder im Formeleditor, today(), Filter auf die Spalte. */
    public function test_calculated_date_column_with_filter(): void
    {
        $orders = CustomTable::query()->where('name', 'bestellungen')->sole();
        app(DynamicSchemaService::class)->addField($orders, ['name' => 'faellig', 'label' => 'Fällig', 'type' => 'date']);
        DynamicRecord::forTableName('bestellungen')->where('nummer', 'B-1')->update(['faellig' => now()->subDays(5)->toDateString()]);
        DynamicRecord::forTableName('bestellungen')->where('nummer', 'B-2')->update(['faellig' => now()->addDays(3)->toDateString()]);
        $nummer = ':'.$this->fieldIdOf('bestellungen', 'nummer');

        $this->browse(function (Browser $browser) use ($orders, $nummer): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-filter]', 5)
                ->click('[data-base-option="'.$orders->id.'"]')
                ->waitFor('[data-zone="catalog"]', 15)
                ->click("[data-zone=\"catalog\"] [data-ref=\"{$nummer}\"] button")->pause(400);
            $this->clickVisibleButton($browser, 'Spalten der Liste')->waitForText('Liste: Nummer', 15);
            $browser->assertSeeIn('[data-report-table]', 'B-3');

            // Formeleditor (B-209 E2): Datumsfelder als eigene Gruppe, Bausteine days_between und today.
            $this->clickVisibleButton($browser, 'Berechnete Spalte')->waitFor('textarea[data-formula-input]', 15);
            $this->clickVisibleButton($browser, 'Editor');
            $browser->waitFor('textarea[data-formula-editor-input]', 15);
            $this->insertFormulaBlock($browser, 'Funktionen', 'days_between');
            $this->insertFormulaBlock($browser, 'Datumsfelder – für days_between(a; b)', 'Fällig');
            $this->insertFormulaBlock($browser, 'Rechenzeichen', ';');
            $this->insertFormulaBlock($browser, 'Funktionen', 'today');
            $browser->keys('textarea[data-formula-editor-input]', ')')
                ->assertInputValue('textarea[data-formula-editor-input]', 'days_between([Fällig]; today())')
                ->waitForTextIn('[data-formula-check]', 'Formel ist gültig.', 15)
                ->screenshot('rpt-22-formula-editor');
            $this->clickVisibleButton($browser, 'Übernehmen');
            $browser->waitUntilMissing('textarea[data-formula-editor-input]', 15)
                ->assertInputValue('textarea[data-formula-input]', 'days_between([Fällig]; today())')
                ->waitForText('Formel ist gültig.', 15)
                ->type('input[id="'.self::MODAL.'label"]', 'Überfällig')
                ->select('select[id="'.self::MODAL.'filter_op"]', 'gt')
                ->waitFor('input[id="'.self::MODAL.'filter_value"]', 15)
                ->type('input[id="'.self::MODAL.'filter_value"]', '0');
            $this->clickVisibleButton($browser, 'Absenden')
                ->waitForText('Filter auf diese Spalte: grösser als 0', 15)
                ->waitUsing(15, 200, fn (): bool => ! str_contains($browser->text('[data-report-table]'), 'B-3'))
                ->assertSeeIn('[data-report-table]', 'B-1')
                ->assertDontSeeIn('[data-report-table]', 'B-2');

            $browser->type('input[id="form.name"]', 'Überfällige Bestellungen');
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser->pause(300), 'Speichern')
                ->waitForText('Überfällig grösser als 0', 15)
                ->assertPathBeginsWith('/admin/reports/');
        });

        $definition = Report::query()->where('name', 'Überfällige Bestellungen')->sole()->definition;
        $this->assertSame('gt', $definition['filters'][0]['op']);
    }

    /** RPT-23: berechnete Spalte mit Ergebnis Datum (B-167) – Anzeige als Datum, Filter „bis heute“ ohne Wert. */
    public function test_calculated_column_with_date_result_and_until_today(): void
    {
        $orders = CustomTable::query()->where('name', 'bestellungen')->sole();
        app(DynamicSchemaService::class)->addField($orders, ['name' => 'faellig', 'label' => 'Fällig', 'type' => 'date']);
        DynamicRecord::forTableName('bestellungen')->where('nummer', 'B-1')->update(['faellig' => now()->subDays(5)->toDateString()]);
        DynamicRecord::forTableName('bestellungen')->where('nummer', 'B-2')->update(['faellig' => now()->addDays(3)->toDateString()]);
        $nummer = ':'.$this->fieldIdOf('bestellungen', 'nummer');
        $reminder = now()->subDays(3)->format('d.m.Y');

        $this->browse(function (Browser $browser) use ($orders, $nummer, $reminder): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-filter]', 5)
                ->click('[data-base-option="'.$orders->id.'"]')
                ->waitFor('[data-zone="catalog"]', 15)
                ->click("[data-zone=\"catalog\"] [data-ref=\"{$nummer}\"] button")->pause(400);
            $this->clickVisibleButton($browser, 'Spalten der Liste')->waitForText('Liste: Nummer', 15);

            $this->clickVisibleButton($browser, 'Berechnete Spalte')->waitFor('textarea[data-formula-input]', 15);
            $this->clickVisibleButton($browser, 'Editor');
            $browser->waitFor('textarea[data-formula-editor-input]', 15);
            $this->insertFormulaBlock($browser, 'Funktionen', 'add_days');
            $this->insertFormulaBlock($browser, 'Datumsfelder – für days_between(a; b)', 'Fällig');
            $browser->keys('textarea[data-formula-editor-input]', '; 2)')
                ->assertInputValue('textarea[data-formula-editor-input]', 'add_days([Fällig]; 2)');
            $this->clickVisibleButton($browser, 'Übernehmen');
            $browser->waitUntilMissing('textarea[data-formula-editor-input]', 15)
                ->assertInputValue('textarea[data-formula-input]', 'add_days([Fällig]; 2)')
                ->waitForText('Formel ist gültig.', 15)
                ->type('input[id="'.self::MODAL.'label"]', 'Erinnerung')
                // Ergebnis Datum: die Filter eines Datumsfelds, „bis heute“ ohne Wert.
                ->waitUsing(15, 200, fn (): bool => str_contains($browser->text('select[id="'.self::MODAL.'filter_op"]'), 'bis heute'))
                ->select('select[id="'.self::MODAL.'filter_op"]', 'until_today')
                ->pause(500)
                ->assertMissing('input[id="'.self::MODAL.'filter_value"]');
            $this->clickVisibleButton($browser, 'Absenden')
                ->waitForText('Filter auf diese Spalte: bis heute', 15)
                ->waitUsing(15, 200, fn (): bool => ! str_contains($browser->text('[data-report-table]'), 'B-3'))
                ->assertSeeIn('[data-report-table]', 'B-1')
                ->assertSeeIn('[data-report-table]', $reminder)
                ->assertDontSeeIn('[data-report-table]', 'B-2');
        });
    }

    /** RPT-20 */
    public function test_system_fields_group_by_person_with_names(): void
    {
        $admin = User::query()->where('email', self::ADMIN)->sole();
        auth()->login($admin);
        DynamicRecord::forTableName('bestellungen')->create(['nummer' => 'B-9', 'betrag' => '7.00']);
        auth()->logout();

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-filter]', 5)
                ->click('[data-base-option="'.CustomTable::query()->where('name', 'bestellungen')->value('id').'"]')
                ->waitFor('[data-zone="catalog"]', 15)
                // Systemspalten stehen je Tabelle am Ende der Feldliste, auch bei der verknüpften Tabelle.
                ->assertPresent('[data-zone="catalog"] [data-ref=":created_at"]')
                ->assertPresent('[data-zone="catalog"] [data-ref="'.$this->fieldIdOf('bestellungen', 'kunde_id').':updated_by"]');

            $browser->click('[data-zone="catalog"] [data-ref=":created_by"] button')->pause(400);
            $this->clickVisibleButton($browser, 'Spalten der Liste')->waitForText('Liste: Angelegt von', 15);

            $browser->drag('[data-zone="catalog"] [data-ref=":'.$this->fieldIdOf('bestellungen', 'betrag').'"]', '[data-zone="values"]')
                ->waitForText('Summe Betrag je Angelegt von', 15)
                ->assertSeeIn('[data-report-table]', $admin->name)
                ->assertSeeIn('[data-report-table]', '7,00')
                ->assertSeeIn('[data-report-table]', '1.350,50');
        });
    }

    /** RPT-15 */
    public function test_picker_greys_out_unlinked_tables_until_the_selection_is_cleared(): void
    {
        app(DynamicSchemaService::class)->createTable(['name' => 'notizen', 'label' => 'Notizen'], [['name' => 'text', 'label' => 'Text', 'type' => 'string']]);
        $id = fn (string $name): int => (int) CustomTable::query()->where('name', $name)->value('id');

        $this->browse(function (Browser $browser) use ($id): void {
            $open = fn (): Browser => $browser->click('[data-base-picker] > button')->waitFor('[data-base-filter]', 5);

            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')->waitFor('[data-report-designer]', 15);
            $open()->assertMissing('[data-base-reset]')
                ->click('[data-base-option="'.$id('bestellungen').'"]')
                ->waitFor('[data-zone="catalog"]', 15);

            $open()->assertSee('NICHT VERKNÜPFT MIT „BESTELLUNGEN“')
                ->assertAttribute('[data-base-option="'.$id('notizen').'"]', 'disabled', 'true')
                ->assertEnabled('[data-base-option="'.$id('kunden').'"]')
                ->click('[data-base-option="'.$id('notizen').'"]')
                ->pause(400)
                ->assertSeeIn('[data-base-selected]', 'Bestellungen')
                ->click('[data-base-reset]')
                ->waitUntilMissing('[data-zone="catalog"]', 15);

            $open()->assertEnabled('[data-base-option="'.$id('notizen').'"]')
                ->click('[data-base-option="'.$id('notizen').'"]')
                ->waitFor('[data-zone="catalog"]', 15)
                ->assertSeeIn('[data-base-selected]', 'Notizen');
        });
    }

    /** RPT-02 */
    public function test_bar_chart_is_drawn(): void
    {
        $field = fn (string $table, string $name): int => (int) CustomTable::query()->where('name', $table)->sole()->fields()->where('name', $name)->value('id');
        $report = Report::create([
            'name' => 'Umsatz je Kunde',
            'owner_id' => 1,
            'definition' => [
                'base' => (int) CustomTable::query()->where('name', 'bestellungen')->value('id'),
                'fields' => [
                    ['key' => 'k', 'path' => [$field('bestellungen', 'kunde_id')], 'field' => $field('kunden', 'name')],
                    ['key' => 'b', 'path' => [], 'field' => $field('bestellungen', 'betrag')],
                ],
                'groups' => ['k'],
                'measures' => [['key' => 's', 'field' => 'b', 'agg' => 'sum']],
                'visual' => ['type' => 'bar'],
            ],
        ]);

        $this->browse(function (Browser $browser) use ($report): void {
            $this->login($browser, self::ADMIN)->visit("/admin/reports/{$report->id}")
                ->waitForText('Umsatz je Kunde', 15)
                ->waitFor('[data-chart-type="bar"] canvas', 15)
                ->waitUsing(15, 200, fn (): bool => (bool) $browser->script(self::CHART.' return !!chart;')[0]);

            $labels = $browser->script(self::CHART.' return chart.data.labels;')[0];
            $this->assertSame(['ACME', 'Beta'], $labels);
        });
    }

    /** RPT-10 */
    public function test_pin_report_to_my_dashboard(): void
    {
        $field = fn (string $table, string $name): int => $this->fieldIdOf($table, $name);
        $report = Report::create([
            'name' => 'Umsatz je Kunde',
            'owner_id' => 1,
            'definition' => [
                'base' => (int) CustomTable::query()->where('name', 'bestellungen')->value('id'),
                'fields' => [
                    ['key' => 'k', 'path' => [$field('bestellungen', 'kunde_id')], 'field' => $field('kunden', 'name')],
                    ['key' => 'b', 'path' => [], 'field' => $field('bestellungen', 'betrag')],
                ],
                'groups' => ['k'],
                'measures' => [['key' => 's', 'field' => 'b', 'agg' => 'sum']],
                'visual' => ['type' => 'pie'],
            ],
        ]);

        $this->browse(function (Browser $browser) use ($report): void {
            $this->login($browser, self::ADMIN)->visit("/admin/reports/{$report->id}")
                ->waitForText('Umsatz je Kunde', 15);
            $this->clickVisibleButton($browser, 'Auf mein Dashboard')->waitForText('Auf dem Dashboard', 15);

            // Widgets weiter unten lädt Filament erst, wenn sie ins Bild scrollen.
            $browser->visit('/admin')->waitFor('[data-dashboard-column]', 15)->pause(500);
            $browser->script('window.scrollTo(0, document.body.scrollHeight);');
            $browser->pause(800)->script('window.scrollTo(0, document.body.scrollHeight);');
            $browser->waitFor('[data-dashboard-report]', 20)
                ->assertSeeIn('[data-dashboard-report]', 'Umsatz je Kunde')
                ->waitFor('[data-dashboard-report] [data-chart-type="pie"] canvas', 15)
                ->waitUsing(15, 200, fn (): bool => (bool) $browser->script('const el = document.querySelector("[data-dashboard-report] [data-chart-type=pie]"); return !!(el && window.Alpine && window.Alpine.$data(el).getChart());')[0]);

            // Diagramm standardmäßig halb breit; in den breiten Bereich gezogen wird es breit (DSH-11).
            $key = 'report:'.$report->id;
            $browser->assertPresent('[data-dashboard-column="left"] [data-dashboard-card="'.$key.'"], [data-dashboard-column="right"] [data-dashboard-card="'.$key.'"]');
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser->pause(300), 'Dashboard anpassen')->waitFor('[data-dashboard-editor]', 15);
            $this->dragInSteps($browser, '[data-dashboard-card="'.$key.'"] [data-dashboard-handle]', '[data-dashboard-column="full"] [data-dashboard-card="RecentChangesWidget"]');
            $stored = static function (): array {
                $admin = User::query()->where('email', self::ADMIN)->sole();

                return (array) DashboardLayout::forApp($admin->dashboard_layout, (string) (app(CurrentApp::class)->id($admin) ?? 'none'));
            };
            $browser->waitUsing(15, 200, fn (): bool => in_array($key, (array) ($stored()['full'] ?? []), true))
                ->assertPresent('[data-dashboard-column="full"] [data-dashboard-card="'.$key.'"]');
        });
    }

    /** Tabelle mit Terminen für den Zeitstrahl (B-244). */
    private function projects(): int
    {
        app(DynamicSchemaService::class)->createTable(['name' => 'projekte', 'label' => 'Projekte'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'start', 'label' => 'Start', 'type' => 'date'],
            ['name' => 'ende', 'label' => 'Ende', 'type' => 'date'],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'select', 'options' => ['options' => [['value' => 'hoch', 'label' => 'Hoch'], ['value' => 'tief', 'label' => 'Tief']]]],
        ]);

        foreach ([['Alpha', '2026-01-05', '2026-03-20', 'hoch'], ['Beta', '2026-02-01', '2026-06-30', 'tief'], ['Gamma', null, null, null]] as [$titel, $start, $ende, $stufe]) {
            DynamicRecord::forTableName('projekte')->create(['titel' => $titel, 'start' => $start, 'ende' => $ende, 'stufe' => $stufe]);
        }

        return (int) CustomTable::query()->where('name', 'projekte')->value('id');
    }

    /** RPT-27: Zeitstrahl (Gantt) im Editor einrichten, ansehen, Raster umschalten, Balken öffnet den Datensatz (B-244). */
    public function test_timeline_is_set_up_in_the_editor_and_bars_open_their_record(): void
    {
        $table = $this->projects();
        $ref = fn (string $field): string => ':'.$this->fieldIdOf('projekte', $field);

        $this->browse(function (Browser $browser) use ($table, $ref): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-option="'.$table.'"]', 5)
                ->click('[data-base-option="'.$table.'"]')
                ->waitFor('[data-zone="catalog"]', 15);

            foreach (['titel', 'start', 'ende'] as $field) {
                $browser->click("[data-zone=\"catalog\"] [data-ref=\"{$ref($field)}\"] button")->pause(400);
                $this->clickVisibleButton($browser, 'Spalten der Liste')->pause(600);
            }

            // Beginn und Ende sind vorbelegt; Farbe nach Stufe, Hoch rot.
            $browser->waitFor('[data-report-table]', 15)
                ->click('[data-visual="gantt"]')
                ->waitFor('[data-gantt-setup]', 15)
                ->waitFor('[data-report-gantt] [data-gantt-bar]', 15)
                ->assertSelected('[data-gantt-field="start"]', $ref('start'))
                ->assertSelected('[data-gantt-field="end"]', $ref('ende'))
                ->select('[data-gantt-field="color"]', $ref('stufe'))
                ->waitFor('[data-gantt-color-value="hoch"]', 15)
                ->click('[data-gantt-color-value="hoch"] [data-swatch="#dc2626"]')
                ->waitFor('[data-gantt-color-value="hoch"] [data-swatch="#dc2626"][aria-pressed="true"]', 15)
                ->assertSeeIn('[data-gantt-undated]', 'Gamma')
                // In der Vorschau keine Links.
                ->assertMissing('[data-report-gantt] a[data-gantt-bar]');

            $browser->type('input[id="form.name"]', 'Projekte im Zeitstrahl');
            $browser->script('window.scrollTo(0, 0);');
            $this->clickVisibleButton($browser->pause(300), 'Speichern')
                ->waitFor('[data-report-gantt][data-gantt-scale="month"]', 15)
                ->assertPathBeginsWith('/admin/reports/')
                ->assertSeeIn('[data-gantt-legend]', 'Hoch')
                ->assertPresent('[data-gantt-today], [data-gantt-axis]');

            // Raster Woche: Wochenenden schattiert, Raster in der Adresse.
            $browser->click('[data-gantt-scale-option="week"]')
                ->waitFor('[data-report-gantt][data-gantt-scale="week"]', 15)
                ->assertPresent('[data-report-gantt] .weekend')
                ->assertQueryStringHas('scale', 'week');

            // Klick auf den Balken öffnet den Datensatz in der Datenansicht.
            $browser->click('[data-gantt-row] a[data-gantt-bar]')
                ->waitUsing(15, 200, fn (): bool => str_contains((string) $browser->driver->getCurrentURL(), '/admin/data/projekte'))
                ->assertQueryStringHas('sel');
        });

        $visual = Report::query()->where('name', 'Projekte im Zeitstrahl')->sole()->definition['visual'];
        $this->assertSame(['gantt', ['hoch' => '#dc2626']], [$visual['type'], $visual['colors']]);
    }

    /** RPT-28: Zeilen einer Liste öffnen ihren Datensatz (B-244). */
    public function test_list_rows_open_their_record(): void
    {
        $table = $this->projects();
        $report = Report::create([
            'name' => 'Projektliste',
            'owner_id' => 1,
            'definition' => [
                'base' => $table,
                'fields' => [['key' => 't', 'path' => [], 'field' => $this->fieldIdOf('projekte', 'titel')], ['key' => 's', 'path' => [], 'field' => $this->fieldIdOf('projekte', 'start')]],
                'show' => ['t', 's'],
                'visual' => ['type' => 'table'],
            ],
        ]);

        $this->browse(function (Browser $browser) use ($report): void {
            $this->login($browser, self::ADMIN)->visit("/admin/reports/{$report->id}")
                ->waitFor('[data-report-table] tr[data-record-link]', 15)
                // Klick in die zweite Zelle der Zeile „Beta“.
                ->click('[data-report-table] tbody tr:nth-child(2) td:nth-child(2)')
                ->waitUsing(15, 200, fn (): bool => str_contains((string) $browser->driver->getCurrentURL(), '/admin/data/projekte'))
                ->assertQueryStringHas('sel');
        });
    }

    /** RPT-29: Werte der Kind-Datensätze als Liste in einer Spalte (B-239) – eingeklappter Abschnitt, nur „Spalten der Liste“. */
    public function test_values_of_child_records_as_a_list_column(): void
    {
        $customers = (int) CustomTable::query()->where('name', 'kunden')->value('id');
        $child = '~'.$this->fieldIdOf('bestellungen', 'kunde_id').':'.$this->fieldIdOf('bestellungen', 'nummer');

        $this->browse(function (Browser $browser) use ($customers, $child): void {
            $this->login($browser, self::ADMIN)->visit('/admin/reports/create')
                ->waitFor('[data-report-designer]', 15)
                ->click('[data-base-picker] > button')
                ->waitFor('[data-base-option="'.$customers.'"]', 5)
                ->click('[data-base-option="'.$customers.'"]')
                ->waitFor('[data-zone="catalog"]', 15)
                ->assertPresent('.child-divider')
                // Eingeklappt: das Feld der Kind-Tabelle ist erst nach dem Aufklappen zu sehen.
                ->assertMissing("[data-ref=\"{$child}\"]")
                ->click('[data-child-group] button')
                ->waitFor("[data-zone=\"catalog\"] [data-ref=\"{$child}\"]", 5);

            $kunde = ':'.$this->fieldIdOf('kunden', 'name');
            $browser->click("[data-zone=\"catalog\"] [data-ref=\"{$kunde}\"] button")->pause(400);
            $this->clickVisibleButton($browser, 'Spalten der Liste')->waitForText('Liste: Name', 15);

            // Das ＋-Menü eines Kind-Felds bietet nur „Spalten der Liste“.
            $browser->click("[data-zone=\"catalog\"] [data-ref=\"{$child}\"] button")->pause(400);
            $this->assertSame(0, (int) $browser->script('return [...document.querySelectorAll(".fi-dropdown-list-item")].filter((el) => el.offsetParent !== null && el.textContent.trim() === "Werte").length;')[0]);
            $this->clickVisibleButton($browser, 'Spalten der Liste')
                ->waitForText('Liste: Name und Bestellungen › Nummer (Liste)', 15)
                ->assertSeeIn('[data-report-table]', 'B-1, B-2')
                ->assertSeeIn('[data-report-table]', 'B-3');

            // Ziehen in „Werte“ wird abgewiesen.
            $browser->drag("[data-zone=\"catalog\"] [data-ref=\"{$child}\"]", '[data-zone="values"]')
                ->waitForText('Werte aus Kind-Datensätzen gehen nur als Spalte einer Liste', 15)
                ->assertMissing('[data-zone="values"] [data-item]');
        });
    }

    private function fieldIdOf(string $table, string $field): int
    {
        return (int) CustomTable::query()->where('name', $table)->sole()->fields()->where('name', $field)->value('id');
    }

    /** Option eines nach Tabellen gruppierten Auswahlfelds (nicht der Gruppen-Container). */
    private function pickGroupedOption(Browser $browser, string $buttonId, string $text): void
    {
        $option = "//button[@id='{$buttonId}']/ancestor::*[contains(@class, 'fi-select-input-ctn')][1]"
            ."//*[contains(concat(' ', normalize-space(@class), ' '), ' fi-select-input-option ')][normalize-space(.)='{$text}']";

        $browser->click("button[id=\"{$buttonId}\"]")->pause(400);
        $browser->driver->executeScript('document.evaluate(arguments[0], document, null, 9, null).singleNodeValue?.scrollIntoView({block: "center"});', [$option]);
        $browser->clickAtXPath($option)->pause(600);
    }

    /** ID des Auswahlfelds in der zuletzt hinzugefügten Repeater-Zeile. */
    private function lastRepeaterField(Browser $browser, string $repeater, string $field): string
    {
        return (string) $browser->script(
            'const all = document.querySelectorAll(\'button[id^="form.'.$repeater.'."][id$=".'.$field.'"]\'); return all[all.length - 1].id;',
        )[0];
    }
}
