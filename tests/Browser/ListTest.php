<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\User;
use App\Models\UserTableColumn;
use App\Services\DynamicSchemaService;
use Facebook\WebDriver\Exception\TimeoutException;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverKeys;
use Laravel\Dusk\Browser;
use Spatie\Permission\PermissionRegistrar;
use Tests\DuskTestCase;

/** Datentabelle: Liste (Bereich LIS). */
class ListTest extends DuskTestCase
{
    private const string ADMIN = 'admin@example.com';

    private const string PER_PAGE = '.fi-pagination-records-per-page-select:not(.fi-compact) select';

    private CustomTable $kunden;

    private CustomTable $orders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin();
        $schema = app(DynamicSchemaService::class);
        $this->kunden = $schema->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true, 'is_searchable' => true],
            ['name' => 'ort', 'label' => 'Ort', 'type' => 'string'],
        ]);
        $this->orders = $schema->createTable(['name' => 'auftraege', 'label' => 'Aufträge'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true, 'is_searchable' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'a_offen', 'label' => 'Offen'], ['value' => 'b_fertig', 'label' => 'Fertig']]]],
            ['name' => 'notiz', 'label' => 'Notiz', 'type' => 'text'],
        ]);

        app(DataMenu::class)->ensure($this->kunden);
        app(DataMenu::class)->ensure($this->orders);
    }

    /** Aufträge mit Reihenfolgen, die sich je Spalte unterscheiden. */
    private function seedOrders(): void
    {
        $zeta = DynamicRecord::forTable($this->kunden)->create(['firma' => 'Zeta GmbH', 'ort' => 'Köln']);
        $alpha = DynamicRecord::forTable($this->kunden)->create(['firma' => 'Alpha AG', 'ort' => 'Bonn']);
        $mitte = DynamicRecord::forTable($this->kunden)->create(['firma' => 'Müller KG', 'ort' => 'Köln']);

        foreach ([
            ['A-3', $zeta, 9, '2026-03-15', 'a_offen'],
            ['A-1', $mitte, 100, '2026-01-20', 'b_fertig'],
            ['A-2', $alpha, 10, '2025-12-31', 'a_offen'],
        ] as [$nummer, $kunde, $menge, $datum, $status]) {
            DynamicRecord::forTable($this->orders)->create([
                'nummer' => $nummer, 'kunde_id' => $kunde->id, 'menge' => $menge, 'datum' => $datum, 'status' => $status,
            ]);
        }
    }

    /**
     * Wartet auf die vollständige Reihenfolge: Die erste Zeile allein kann schon vor dem Sortieren stimmen.
     *
     * @param  list<string>  $expected
     */
    private function sortBy(Browser $browser, string $column, array $expected): void
    {
        $browser->click("th.fi-ta-header-cell-{$column} button")
            ->waitUsing(15, 100, fn (): bool => $this->firstColumn($browser) === $expected);

        $this->assertSame($expected, $this->firstColumn($browser));
    }

    /** LIS-01 */
    public function test_sorting_is_correct_for_each_column_type(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('A-1', 15);

            $this->sortBy($browser, 'nummer', ['A-1', 'A-2', 'A-3']);
            $this->sortBy($browser, 'nummer', ['A-3', 'A-2', 'A-1']);

            // Verknüpfung nach dem Anzeigenamen, nicht nach der ID.
            $this->sortBy($browser, 'kunde-id-label', ['A-2', 'A-1', 'A-3']);
            $this->sortBy($browser, 'kunde-id-label', ['A-3', 'A-1', 'A-2']);

            // Zahlen numerisch: 9 vor 10 vor 100.
            $this->sortBy($browser, 'menge', ['A-3', 'A-2', 'A-1']);
            $this->sortBy($browser, 'menge', ['A-1', 'A-2', 'A-3']);

            // Datum chronologisch, nicht nach deutscher Schreibweise.
            $this->sortBy($browser, 'datum', ['A-2', 'A-1', 'A-3']);
            $this->sortBy($browser, 'datum', ['A-3', 'A-1', 'A-2']);

            $browser->click('th.fi-ta-header-cell-status button')->waitUsing(15, 100, fn (): bool => ($this->firstColumn($browser)[2] ?? null) === 'A-1');
            $browser->click('th.fi-ta-header-cell-status button')->waitUsing(15, 100, fn (): bool => ($this->firstColumn($browser)[0] ?? null) === 'A-1');
        });
    }

    /** LIS-02 */
    public function test_filters_combine_show_indicators_and_can_be_reset(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('A-1', 15);

            $this->applyFilters($browser, function (Browser $b): void {
                $this->pickOption($b, 'tableFiltersForm.status.values', 'Offen');
                $b->type('input[id="tableFiltersForm.nummer.value"]', 'A-2');
            });
            $browser->waitUntilMissingText('A-3', 15)->assertSee('Nummer: A-2')->assertSee('Status: Offen');
            $this->assertSame(['A-2'], $this->firstColumn($browser));

            // Einen Filter entfernen: Der andere bleibt aktiv.
            $browser->clickAtXPath("//*[contains(@class, 'fi-ta-filter-indicators')]//*[contains(., 'Nummer: A-2')]//button")
                ->waitForText('A-3', 15)
                ->assertDontSee('A-1');
            $this->assertEqualsCanonicalizing(['A-2', 'A-3'], $this->firstColumn($browser));

            $this->resetFilters($browser)->waitForText('A-1', 15);
            $this->assertCount(3, $this->firstColumn($browser));
        });
    }

    /** LIS-03 */
    public function test_range_filter_includes_its_limits_and_ignores_empty_limits(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('A-1', 15);

            $this->applyFilters($browser, static function (Browser $b): void {
                $b->type('input[id="tableFiltersForm.menge.from"]', '10')->type('input[id="tableFiltersForm.menge.until"]', '10');
            });
            $browser->waitUntilMissingText('A-1', 15);
            $this->assertSame(['A-2'], $this->firstColumn($browser));

            $this->applyFilters($browser, function (Browser $b): void {
                $this->emptyField($b, 'input[id="tableFiltersForm.menge.until"]');
            });
            $browser->waitForText('A-1', 15);
            $this->assertEqualsCanonicalizing(['A-1', 'A-2'], $this->firstColumn($browser));

            $this->resetFilters($browser)->waitForText('A-3', 15);

            $this->applyFilters($browser, static function (Browser $b): void {
                $b->keys('input[id="tableFiltersForm.datum.from"]', '20012026')->keys('input[id="tableFiltersForm.datum.until"]', '20012026');
            });
            $browser->waitUntilMissingText('A-3', 15);
            $this->assertSame(['A-1'], $this->firstColumn($browser));
        });
    }

    /** LIS-27: Operator wählen, Eingaben wechseln ohne unsichtbaren Rest, Kärtchen (B-208). */
    public function test_number_and_date_filters_compare_with_an_operator(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('A-1', 15);

            $this->applyFilters($browser, static function (Browser $b): void {
                // Erst ein Bereich, der nichts träfe; der Wechsel des Operators verwirft ihn.
                $b->type('input[id="tableFiltersForm.menge.from"]', '5000')
                    ->select('select[id="tableFiltersForm.menge.content"]', 'gt')
                    ->waitFor('input[id="tableFiltersForm.menge.value"]', 15)
                    ->assertMissing('input[id="tableFiltersForm.menge.from"]')
                    ->type('input[id="tableFiltersForm.menge.value"]', '9');
            });
            $browser->waitUntilMissingText('A-3', 15)->assertSee('Menge grösser als „9“');
            $this->assertEqualsCanonicalizing(['A-1', 'A-2'], $this->firstColumn($browser));

            $this->applyFilters($browser, static function (Browser $b): void {
                $b->select('select[id="tableFiltersForm.datum.content"]', 'gte')
                    ->waitFor('input[id="tableFiltersForm.datum.value"]', 15)
                    ->keys('input[id="tableFiltersForm.datum.value"]', '20012026');
            });
            $browser->waitUntilMissingText('A-2', 15)->assertSee('Datum mindestens „20.01.2026“');
            $this->assertSame(['A-1'], $this->firstColumn($browser));

            // Kärtchen der Menge entfernen: Das Datum bleibt.
            $browser->clickAtXPath("//*[contains(@class, 'fi-ta-filter-indicators')]//*[contains(., 'Menge grösser als')]//button")
                ->waitForText('A-3', 15);
            $this->assertEqualsCanonicalizing(['A-1', 'A-3'], $this->firstColumn($browser));
        });
    }

    /** LIS-04 */
    public function test_search_ignores_case_handles_umlauts_and_uses_only_searchable_fields(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Müller KG', 15);

            $browser->type('.fi-ta-search-field input', 'müller')->waitUntilMissingText('Alpha AG', 15);
            $this->assertSame(['Müller KG'], $this->firstColumn($browser));

            $browser->clear('.fi-ta-search-field input')->type('.fi-ta-search-field input', 'MÜLL')->pause(1000)
                ->waitForText('Müller KG', 15);
            $this->assertSame(['Müller KG'], $this->firstColumn($browser));

            $browser->clear('.fi-ta-search-field input')->type('.fi-ta-search-field input', 'Bonn')
                ->waitUntilMissingText('Müller KG', 15);
            $this->assertSame([], $this->firstColumn($browser));
        });
    }

    /** LIS-05 */
    public function test_special_characters_in_search_and_filter_do_not_break_the_table(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Müller KG', 15);

            foreach (['%', '_', "'", '"', '\\', "'; DROP TABLE kunden; --"] as $term) {
                $browser->clear('.fi-ta-search-field input')->type('.fi-ta-search-field input', $term)->pause(900)
                    ->assertPresent('.fi-ta-table, .fi-ta-empty-state')
                    ->assertDontSee('Unerwarteter Fehler')
                    ->assertDontSee('Datenbankfehler');
            }

            $this->emptyField($browser, '.fi-ta-search-field input')->pause(900)->waitForText('Müller KG', 15);

            foreach (['%', "'", '\\'] as $term) {
                $this->applyFilters($browser, static function (Browser $b) use ($term): void {
                    $b->clear('input[id="tableFiltersForm.ort.value"]')->type('input[id="tableFiltersForm.ort.value"]', $term);
                });
                $browser->assertDontSee('Unerwarteter Fehler')->assertDontSee('Datenbankfehler');
            }

            $this->assertSame(3, DynamicRecord::forTable($this->kunden)->newQuery()->count());
        });
    }

    /** LIS-06 */
    public function test_paging_shows_every_record_exactly_once(): void
    {
        for ($number = 1; $number <= 30; $number++) {
            DynamicRecord::forTable($this->orders)->create(['nummer' => sprintf('P-%02d', $number)]);
        }

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('P-30', 15)
                ->select(self::PER_PAGE, '10')
                ->waitForTextIn('.fi-pagination-overview', '1 bis 10 von 30', 15);

            // Auch die schmale Tabelle (eine Spalte) blättert mit Seitenzahlen und Pfeilen, nicht mit „Vorherige/Nächste“.
            $browser->assertVisible('.fi-pagination-items')->assertMissing('.fi-pagination-next-btn');

            $seen = $this->firstColumn($browser);
            $this->assertCount(10, $seen);

            foreach (['11 bis 20', '21 bis 30'] as $range) {
                $this->clickVisible($browser, '[rel="next"]')->waitForTextIn('.fi-pagination-overview', $range, 15);
                $seen = [...$seen, ...$this->firstColumn($browser)];
            }

            $this->assertCount(30, array_unique($seen));

            $browser->select(self::PER_PAGE, '100')
                ->waitUsing(15, 100, fn (): bool => count($this->firstColumn($browser)) === 30);
            $this->assertCount(30, $this->firstColumn($browser));
        });
    }

    /** LIS-07 */
    public function test_filter_on_later_page_shows_the_matching_records(): void
    {
        for ($number = 1; $number <= 30; $number++) {
            DynamicRecord::forTable($this->orders)->create(['nummer' => sprintf('P-%02d', $number)]);
        }

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('P-30', 15);
            $this->clickVisible($browser, '[rel="next"]')->waitForTextIn('.fi-pagination-overview', '11 bis 20', 15);

            $this->applyFilters($browser, static function (Browser $b): void {
                $b->type('input[id="tableFiltersForm.nummer.value"]', 'P-07');
            });

            $browser->waitForText('P-07', 15)->assertDontSee('Noch keine Datensätze');
            $this->assertSame(['P-07'], $this->firstColumn($browser));
        });
    }

    /** LIS-08 */
    public function test_deleted_records_filter_exists_only_with_delete_right(): void
    {
        DynamicRecord::forTable($this->kunden)->create(['firma' => 'Bleibt GmbH']);
        DynamicRecord::forTable($this->kunden)->create(['firma' => 'Weg GmbH'])->delete();
        $this->activeUser('leser@example.com')->givePermissionTo(DataPermissions::name('kunden', 'view'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->browse(function (Browser $admin, Browser $reader): void {
            $this->login($admin, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Bleibt GmbH', 15)->assertDontSee('Weg GmbH');
            $this->applyFilters($admin, static function (Browser $b): void {
                $b->waitFor('select[id="tableFiltersForm.trashed.value"]', 15)->select('select[id="tableFiltersForm.trashed.value"]', '0');
            });
            $admin->waitForText('Weg GmbH', 15)->assertDontSee('Bleibt GmbH');

            $this->login($reader, 'leser@example.com')->visit('/admin/data/kunden')->waitForText('Bleibt GmbH', 15)
                ->click('button[aria-label="Filtern"]')->pause(500)
                ->assertMissing('select[id="tableFiltersForm.trashed.value"]')
                ->assertDontSee('Weg GmbH');
        });
    }

    /** LIS-09 */
    public function test_menu_entry_shows_chosen_columns_and_required_fields_only(): void
    {
        $this->seedOrders();
        $entry = Menu::query()->where('route_parameters->table', 'auftraege')->firstOrFail();
        Menu::create([
            'parent_id' => $entry->parent_id,
            'label' => 'Aufträge kurz',
            'route' => DataMenu::ROUTE,
            'route_parameters' => ['table' => 'auftraege'],
            'view_config' => ['columns' => [(int) $this->orders->fields()->where('name', 'menge')->value('id')]],
            'sort_order' => 990,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)
                ->clickAtXPath("//a[contains(@class, 'fi-sidebar-item-btn')][normalize-space(.)='Aufträge kurz']")
                ->waitFor('th.fi-ta-header-cell-menge', 15)
                ->assertPresent('th.fi-ta-header-cell-nummer')
                ->assertMissing('th.fi-ta-header-cell-datum')
                ->assertMissing('th.fi-ta-header-cell-status')
                ->assertSee('A-1');
        });
    }

    /** LIS-10 */
    public function test_empty_table_shows_hint_and_first_record_appears_without_reload(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Noch keine Datensätze', 15);

            $this->clickVisibleButton($browser, 'Neuer Datensatz')->waitFor('input[id="mountedActionSchema0.firma"]', 15);
            $browser->type('input[id="mountedActionSchema0.firma"]', 'Erste GmbH');
            $this->clickVisibleButton($browser, 'Erstellen')->waitForText('Erste GmbH', 15)->assertDontSee('Noch keine Datensätze');
        });
    }

    /** LIS-11 */
    public function test_wide_table_scrolls_and_details_stay_reachable(): void
    {
        $fields = [];

        foreach (range(1, 12) as $number) {
            $fields[] = ['name' => "spalte_{$number}", 'label' => "Lange Spaltenüberschrift {$number}", 'type' => 'string'];
        }

        $table = app(DynamicSchemaService::class)->createTable(['name' => 'breit', 'label' => 'Breit'], $fields);
        DynamicRecord::forTable($table)->create(['spalte_1' => 'Erste Spalte']);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/breit')->waitForText('Erste Spalte', 15);

            [$scrollable] = $browser->script(<<<'JS'
                const content = document.querySelector('.fi-ta-content-ctn');
                return content.scrollWidth > content.clientWidth;
            JS);
            $this->assertTrue($scrollable);

            // Die Tabelle bleibt im Inhaltsbereich; nur sie scrollt, nicht die ganze Seite.
            [$widths] = $browser->script(<<<'JS'
                return {
                    table: document.querySelector('.fi-ta').getBoundingClientRect().width,
                    content: document.querySelector('.fi-page-content').getBoundingClientRect().width,
                    pageScrolls: document.documentElement.scrollWidth > document.documentElement.clientWidth,
                };
            JS);
            $this->assertLessThanOrEqual($widths['content'] + 0.5, $widths['table']);
            $this->assertFalse($widths['pageScrolls']);

            $this->openDetails($browser, 'Erste Spalte')->assertSee('Bearbeiten');
        });
    }

    /** LIS-12 */
    public function test_long_text_is_cut_in_the_list_and_keeps_the_row_small(): void
    {
        $text = str_repeat("Langer Absatz mit viel Inhalt.\n", 80);
        DynamicRecord::forTable($this->orders)->create(['nummer' => 'L-1', 'notiz' => $text]);

        $this->browse(function (Browser $browser) use ($text): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('L-1', 15);

            $cell = $browser->driver->findElement(WebDriverBy::cssSelector('td.fi-ta-cell-notiz'));
            $this->assertLessThan(80, mb_strlen($cell->getText()));
            $this->assertLessThan(200, $browser->element('tr.fi-ta-row')->getSize()->getHeight());

            $this->openDetails($browser, 'L-1')->waitForText('Langer Absatz', 15);
            $this->assertSame($text, DynamicRecord::forTable($this->orders)->newQuery()->where('nummer', 'L-1')->value('notiz'));
        });
    }

    /** LIS-13 */
    public function test_number_filter_tolerates_extreme_and_fractional_values(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('A-1', 15);

            $this->applyFilters($browser, static function (Browser $b): void {
                $b->type('input[id="tableFiltersForm.menge.from"]', '999999999999999999999999999999');
            });
            $browser->waitUntilMissingText('A-1', 15)->assertDontSee('Datenbankfehler')->assertDontSee('Unerwarteter Fehler');
            $this->assertSame([], $this->firstColumn($browser));

            $this->applyFilters($browser, function (Browser $b): void {
                $this->emptyField($b, 'input[id="tableFiltersForm.menge.from"]');
                $b->type('input[id="tableFiltersForm.menge.until"]', '999999999999999999999999999999');
            });
            $browser->waitForText('A-1', 15);
            $this->assertCount(3, $this->firstColumn($browser));

            $this->applyFilters($browser, function (Browser $b): void {
                $this->emptyField($b, 'input[id="tableFiltersForm.menge.until"]');
                $b->type('input[id="tableFiltersForm.menge.from"]', '9.5');
            });
            $browser->waitUntilMissingText('A-3', 15)->assertDontSee('Datenbankfehler');
            $this->assertEqualsCanonicalizing(['A-1', 'A-2'], $this->firstColumn($browser));
        });
    }

    /** LIS-14 */
    public function test_narrow_table_is_only_as_wide_as_its_columns(): void
    {
        DynamicRecord::forTable($this->kunden)->create(['firma' => 'Schmal GmbH', 'ort' => 'Bern']);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Schmal GmbH', 15);

            [$layout] = $browser->script(<<<'JS'
                const card = document.querySelector('.fi-ta').getBoundingClientRect();
                // Letzter sichtbarer Knopf der Zeile (am Desktop Symbole; „Details“ nur in Smartphone-Breite).
                const details = [...document.querySelectorAll('tr.fi-ta-row button')].filter((b) => b.offsetParent !== null).at(-1).getBoundingClientRect();
                return {
                    card: card.width,
                    content: document.querySelector('.fi-page-content').getBoundingClientRect().width,
                    detailsGap: card.right - details.right,
                    scrolls: document.querySelector('.fi-ta-content-ctn').scrollWidth > document.querySelector('.fi-ta-content-ctn').clientWidth,
                };
            JS);

            // Zwei Spalten füllen nicht die ganze Breite; die Knöpfe stehen am Rand der Tabelle, nicht des Fensters.
            $this->assertLessThan($layout['content'] * 0.75, $layout['card']);
            $this->assertLessThan(60, $layout['detailsGap']);
            $this->assertFalse($layout['scrolls']);
            $browser->assertVisible('.fi-pagination-overview');
        });
    }

    /** LIS-19: Ansicht bleibt nach dem Abmelden erhalten und lässt sich zurücksetzen (B-027). */
    public function test_view_is_remembered_after_signing_out_and_can_be_reset(): void
    {
        $this->seedOrders();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Müller KG', 15)
                ->assertDontSee('Ansicht zurücksetzen');
            $browser->type('.fi-ta-search-field input', 'müller')->waitUntilMissingText('Alpha AG', 15)
                ->waitForText('Ansicht zurücksetzen', 15);

            $this->logout($browser);
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Müller KG', 15)
                ->assertInputValue('.fi-ta-search-field input', 'müller')
                ->assertDontSee('Alpha AG')
                ->waitForText('Ansicht zurücksetzen', 15);

            // Auf langsamen Runnern geht der erste Klick gelegentlich verloren, solange Livewire noch nicht bereit ist
            // (GitHub, PostgreSQL, 26.11.2026 trotz Pause): Klick wiederholen, bis die Liste zurückgesetzt ist.
            for ($attempt = 1; $attempt <= 3; $attempt++) {
                $browser->pause(1000)->press('Ansicht zurücksetzen');

                try {
                    $browser->waitForText('Alpha AG', 10);

                    break;
                } catch (TimeoutException $e) {
                    if ($attempt === 3) {
                        throw $e;
                    }
                }
            }

            $browser->assertInputValue('.fi-ta-search-field input', '')
                ->waitUntilMissingText('Ansicht zurücksetzen', 15);
        });
    }

    /** LIS-16 */
    public function test_column_choice_in_the_column_menu_is_remembered(): void
    {
        $this->seedOrders();
        $entry = Menu::query()->where('route_parameters->table', 'auftraege')->firstOrFail();
        Menu::create([
            'parent_id' => $entry->parent_id,
            'label' => 'Aufträge kurz',
            'route' => DataMenu::ROUTE,
            'route_parameters' => ['table' => 'auftraege'],
            'view_config' => ['columns' => [(int) $this->orders->fields()->where('name', 'menge')->value('id')]],
            'sort_order' => 990,
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)
                ->clickAtXPath("//a[contains(@class, 'fi-sidebar-item-btn')][normalize-space(.)='Aufträge kurz']")
                ->waitFor('th.fi-ta-header-cell-menge', 15)
                ->assertMissing('th.fi-ta-header-cell-datum');
            $url = $browser->driver->getCurrentURL();

            // Spalten-Menü: „Datum“ einschalten (ggf. mit „Anwenden“ bestätigen).
            $browser->click('.fi-ta-col-manager-dropdown .fi-dropdown-trigger button')
                ->waitFor('.fi-ta-col-manager-label', 10)
                ->clickAtXPath("//label[contains(@class, 'fi-ta-col-manager-label')][contains(normalize-space(.), 'Datum')]")
                ->pause(400);
            $browser->clickAtXPath("//div[contains(@class, 'fi-ta-col-manager')]//button[contains(normalize-space(.), 'Spalten anwenden')]")
                ->waitFor('th.fi-ta-header-cell-datum', 15);

            // Neu laden: die Auswahl bleibt (gespeichert je Benutzer, nicht nur in der Sitzung).
            $browser->visit($url)->waitFor('th.fi-ta-header-cell-menge', 15)->assertPresent('th.fi-ta-header-cell-datum');
            $this->assertSame(1, UserTableColumn::query()->count());
        });
    }

    /** LIS-21 (B-159): Systemspalten angelegt/geändert am und von – eingeblendet, sortiert, mit Namen. */
    public function test_system_columns_can_be_shown_sorted_and_show_the_person(): void
    {
        $admin = User::query()->where('email', self::ADMIN)->sole();
        auth()->login($admin);
        $this->travelTo('2026-01-10 08:00:00');
        DynamicRecord::forTable($this->kunden)->create(['firma' => 'Früh AG', 'ort' => 'Bern']);
        $this->travelTo('2026-05-20 08:00:00');
        DynamicRecord::forTable($this->kunden)->create(['firma' => 'Spät GmbH', 'ort' => 'Basel']);
        $this->travelBack();

        auth()->logout();

        $this->browse(function (Browser $browser) use ($admin): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kunden')->waitForText('Spät GmbH', 15)
                ->assertMissing('th.fi-ta-header-cell-created-at');

            $browser->click('.fi-ta-col-manager-dropdown .fi-dropdown-trigger button')
                ->waitFor('.fi-ta-col-manager-label', 10);
            foreach (['Angelegt am', 'Angelegt von'] as $label) {
                $browser->clickAtXPath("//label[contains(@class, 'fi-ta-col-manager-label')][contains(normalize-space(.), '{$label}')]")->pause(300);
            }
            $browser->clickAtXPath("//div[contains(@class, 'fi-ta-col-manager')]//button[contains(normalize-space(.), 'Spalten anwenden')]")
                ->waitFor('th.fi-ta-header-cell-created-at', 15)
                ->assertPresent('th.fi-ta-header-cell-created-by')
                ->assertSeeIn('td.fi-ta-cell-created-by', $admin->name);

            $this->sortBy($browser, 'created-at', ['Früh AG', 'Spät GmbH']);
            $this->sortBy($browser, 'created-at', ['Spät GmbH', 'Früh AG']);
        });
    }

    /** LIS-22 */
    public function test_filters_for_empty_and_filled_and_the_audit_section(): void
    {
        $this->seedOrders();
        DynamicRecord::forTable($this->orders)->newQuery()->where('nummer', 'A-1')->firstOrFail()->update(['notiz' => 'Eilt']);
        // Ein Auftrag ohne Kunde, Status und Notiz, als einziger von einer Person angelegt.
        auth()->login(User::query()->where('email', self::ADMIN)->sole());
        DynamicRecord::forTable($this->orders)->create(['nummer' => 'A-4']);
        auth()->logout();

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege')->waitForText('A-1', 15);

            $this->applyFilters($browser, function (Browser $b): void {
                // Pflichtfeld: nie leer, also ohne die Auswahl. Der Dialog ist breit (zwei Spalten, Bezeichnung links).
                $b->assertMissing('select[id="tableFiltersForm.nummer.content"]');
                $this->assertGreaterThan(900, $b->script('return document.querySelector(".fi-dropdown-panel.saft-filters-wide").getBoundingClientRect().width;')[0]);
                $b->select('select[id="tableFiltersForm.notiz.content"]', '__empty');
            });
            $browser->waitUntilMissingText('A-1', 15)->assertSee('Notiz: leer');
            $this->assertEqualsCanonicalizing(['A-2', 'A-3', 'A-4'], $this->firstColumn($browser));

            $this->applyFilters($browser, function (Browser $b): void {
                $this->pickOption($b, 'tableFiltersForm.status.values', '(leer)');
            });
            $browser->waitUntilMissingText('A-2', 15)->assertSee('Status: (leer)');
            $this->assertSame(['A-4'], $this->firstColumn($browser));

            $this->resetFilters($browser)->waitForText('A-1', 15);

            // Angelegt/geändert am und von: eingeklappt am Ende des Dialogs.
            $this->applyFilters($browser, function (Browser $b): void {
                $b->clickAtXPath("//*[contains(@class, 'fi-section-header')][contains(., 'Angelegt und geändert')]")->pause(500);
                $this->pickOption($b, 'tableFiltersForm.created_by.value', '(leer)');
            });
            $browser->waitUntilMissingText('A-4', 15)->assertSee('Angelegt von: (leer)');
            $this->assertEqualsCanonicalizing(['A-1', 'A-2', 'A-3'], $this->firstColumn($browser));
        });
    }

    /** LIS-23: Benutzer-Feld (B-020 Z1a) – Namen, gelöschter Benutzer, Filter „(ich)“ und Suche nach dem Namen. */
    public function test_user_field_shows_names_filters_by_me_and_searches_by_name(): void
    {
        $table = app(DynamicSchemaService::class)->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true, 'is_searchable' => true],
            ['name' => 'lehrperson', 'label' => 'Lehrperson', 'type' => 'user', 'is_searchable' => true],
        ]);
        app(DataMenu::class)->ensure($table);
        $admin = User::query()->where('email', self::ADMIN)->sole();
        $lea = User::factory()->create(['name' => 'Lea Lehrerin']);
        $gone = User::factory()->create(['name' => 'Gina Gelöscht']);
        DynamicRecord::forTable($table)->create(['titel' => 'Klavier', 'lehrperson' => $admin->id]);
        DynamicRecord::forTable($table)->create(['titel' => 'Geige', 'lehrperson' => $lea->id]);
        DynamicRecord::forTable($table)->create(['titel' => 'Floete', 'lehrperson' => $gone->id]);
        $goneId = $gone->id;
        $gone->delete();

        $this->browse(function (Browser $browser) use ($goneId): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/kurse')->waitForText('Geige', 15)
                ->assertSee('Lea Lehrerin')
                ->assertSee("gelöschter Benutzer (#{$goneId})");

            $this->applyFilters($browser, function (Browser $b): void {
                $this->pickOption($b, 'tableFiltersForm.lehrperson.value', '(ich)');
            });
            $browser->waitUntilMissingText('Geige', 15)->assertSee('Klavier')->assertDontSee('Floete');

            $this->resetFilters($browser)->waitForText('Geige', 15);
            $browser->type('.fi-ta-search-field input', 'lehrerin')->waitUntilMissingText('Klavier', 15)->assertSee('Geige');
        });
    }

    /** LIS-25: Sprunglink mit Auswahl (?where=, B-142 P1a.1). */
    public function test_selection_link_filters_the_list_until_its_chip_is_removed(): void
    {
        $this->seedOrders();
        $selection = "kunde_id.ort = 'Köln' and menge > 9";

        $this->browse(function (Browser $browser) use ($selection): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/auftraege?where='.rawurlencode($selection))
                ->waitForText('Auswahl: '.$selection, 15)
                ->assertSee('A-1')
                ->assertDontSee('A-2')
                ->assertDontSee('A-3');

            // Das ✕ am Kärtchen führt zur gespeicherten Ansicht zurück.
            $browser->clickAtXPath("//button[contains(@class, 'fi-badge-delete-btn')][@*[contains(., '_selection')]]")
                ->waitUntilMissingText('Auswahl: ', 20)
                ->waitForText('A-2', 15)
                ->assertSee('A-3');

            // Rechnen mit Feldern: Meldung mit dem Teil, die Liste bleibt ungefiltert.
            $browser->visit('/admin/data/auftraege?where='.rawurlencode('menge * 2 > 100'))
                ->waitForText('Diese Auswahl lässt sich nicht als Filter zeigen', 15)
                ->assertSee('Darin wird gerechnet')
                ->assertSee('A-1')
                ->assertSee('A-2');
        });
    }

    /** LIS-28: Spalten fixieren – Scrollen, Neuladen, schmales Fenster, Tastaturfokus, Zurücksetzen (B-257). */
    public function test_pinned_columns_stay_visible_while_scrolling(): void
    {
        $fields = [];

        foreach (range(1, 12) as $number) {
            $fields[] = ['name' => "spalte_{$number}", 'label' => "Angabe zum Vorhaben {$number}", 'type' => 'string'];
        }

        $table = app(DynamicSchemaService::class)->createTable(['name' => 'breit', 'label' => 'Breit'], $fields);
        DynamicRecord::forTable($table)->create(['spalte_1' => 'Erste Spalte', 'spalte_2' => 'Zweite Spalte']);

        $this->browse(function (Browser $browser): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/breit')->waitForText('Erste Spalte', 15)
                ->assertDontSee('Ansicht zurücksetzen');

            // Ohne Fixierung scrollt die erste Spalte mit weg.
            $this->assertSame([300, 300, 300], $this->scrolledColumns($browser));

            $browser->pause(500)->click('.fi-ta-col-manager-dropdown .fi-dropdown-trigger button')
                ->waitFor('[data-saft-pin-select]', 10)
                ->assertSeeIn('.saft-pin-choice', 'Fixieren bis Spalte')
                ->select('[data-saft-pin-select]', '2');
            $this->clickCentered($browser, "//div[contains(@class, 'saft-pin-choice')]//button[contains(normalize-space(.), 'Spalten anwenden')]")
                ->waitFor('.fi-ta-content-ctn[data-saft-pins]', 15)
                ->waitUntilMissing('[data-saft-pin-select]', 10)
                ->waitForText('Ansicht zurücksetzen', 15);
            $this->assertSame([0, 0, 300], $this->scrolledColumns($browser));

            // Neu laden: gespeichert je Person.
            $browser->visit('/admin/data/breit')->waitFor('.fi-ta-content-ctn[data-saft-pins]', 15);
            $this->assertSame([0, 0, 300], $this->scrolledColumns($browser));

            // Tastatur: Rückwärts durch die Kopfzeile liegt der Fokus nie hinter den fixierten Spalten.
            $browser->script(<<<'JS'
                const area = document.querySelector('.fi-ta-content-ctn');
                area.scrollLeft = area.scrollWidth;
                [...area.querySelectorAll('thead th button')].pop().focus();
            JS);

            foreach (range(1, 9) as $step) {
                $browser->driver->action()->keyDown(null, WebDriverKeys::SHIFT)->sendKeys(null, WebDriverKeys::TAB)->keyUp(null, WebDriverKeys::SHIFT)->perform();
                [$focus] = $browser->pause(80)->script(<<<'JS'
                    const area = document.querySelector('.fi-ta-content-ctn');
                    const cell = document.activeElement.closest('thead th');
                    return cell && {
                        pinned: cell.cellIndex < Number(area.dataset.saftPins),
                        hidden: area.getBoundingClientRect().left + parseFloat(area.style.getPropertyValue('--saft-pin-width')) - cell.getBoundingClientRect().left,
                    };
                JS);
                $this->assertNotNull($focus, "Schritt {$step}: Fokus nicht in der Kopfzeile");
                $this->assertFalse($focus['pinned'], "Schritt {$step}");
                $this->assertLessThan(1, $focus['hidden'], "Schritt {$step}: Zelle verdeckt");
            }

            // Schmales Fenster: nur die erste Spalte bleibt stehen, die Wahl bleibt gespeichert.
            $browser->resize(600, 900)
                ->waitUsing(10, 100, fn (): bool => $this->scrolledColumns($browser) === [0, 300, 300]);
            $browser->resize(1400, 1000)
                ->waitUsing(10, 100, fn (): bool => $this->scrolledColumns($browser) === [0, 0, 300]);

            $browser->pause(500)->press('Ansicht zurücksetzen')
                ->waitUntilMissing('.fi-ta-content-ctn[data-saft-pins]', 15)
                ->waitUntilMissingText('Ansicht zurücksetzen', 15);
            $this->assertSame([300, 300, 300], $this->scrolledColumns($browser));
        });
    }

    /** LIS-29: Webadressen als Link (B-254) – neuer Tab ohne Zeilenwahl, Linktext, Tooltip, unsicherer Altwert nur als Text. */
    public function test_web_addresses_open_in_a_new_tab_and_unsafe_values_stay_text(): void
    {
        $table = app(DynamicSchemaService::class)->createTable(['name' => 'vorhaben', 'label' => 'Vorhaben'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'seite', 'label' => 'Seite', 'type' => 'url'],
            ['name' => 'ordner', 'label' => 'Ordner', 'type' => 'url', 'options' => ['length' => 500, 'link_text' => ['de' => 'Ordner öffnen']]],
        ]);
        // Ziel ist die Anwendung selbst, der Test braucht kein Netz.
        $target = rtrim((string) config('app.url'), '/').'/up?'.str_repeat('lang', 30);
        DynamicRecord::forTable($table)->create(['titel' => 'Umbau', 'seite' => $target, 'ordner' => $target]);
        $old = DynamicRecord::forTable($table)->create(['titel' => 'Altwert']);
        $old->getConnection()->table($old->getTable())->where('id', $old->getKey())->update(['seite' => 'javascript:alert(1)', 'ordner' => 'javascript:alert(1)']);

        $this->browse(function (Browser $browser) use ($target): void {
            $this->login($browser, self::ADMIN)->visit('/admin/data/vorhaben')->waitForText('Umbau', 15)
                ->assertSee('Ordner öffnen')
                ->assertSee('javascript:alert(1)');
            $this->assertSame([], $browser->driver->findElements(WebDriverBy::cssSelector('a[href^="javascript:alert"]')));

            $this->clickRow($browser, 'Altwert')->waitUsing(15, 100, fn (): bool => str_contains(implode('|', $this->selectedRows($browser)), 'Altwert'));

            $link = WebDriverBy::xpath("//tr[contains(., 'Umbau')]//a[contains(., 'Ordner öffnen')]");
            $this->assertSame($target, $browser->driver->findElement($link)->getAttribute('href'));
            $browser->driver->action()->moveToElement($browser->driver->findElement(WebDriverBy::xpath("//tr[contains(., 'Umbau')]//a[contains(., 'Ordner öffnen')]//*[contains(@class, 'fi-ta-text-item')]")))->perform();
            $browser->waitForTextIn('.tippy-content', $target, 10);
            [$fits] = $browser->script("const box = document.querySelector('.tippy-content'); return box.scrollWidth <= box.clientWidth;");
            $this->assertTrue($fits, 'Die Adresse läuft aus dem Tooltip');

            $browser->driver->findElement($link)->click();
            $browser->waitUsing(15, 100, static fn (): bool => count($browser->driver->getWindowHandles()) === 2);
            [$first, $second] = $browser->driver->getWindowHandles();
            $browser->driver->switchTo()->window($second);

            try {
                $browser->waitUsing(15, 100, static fn (): bool => $browser->driver->getCurrentURL() === $target);
                $this->assertTrue($browser->driver->executeScript('return window.opener === null'));
            } finally {
                $browser->driver->close();
                $browser->driver->switchTo()->window($first);
            }

            $this->assertStringContainsString('Altwert', implode('|', $this->selectedRows($browser)));
        });
    }

    /**
     * Um wie viele Pixel die ersten drei Spalten wandern, wenn die Tabelle um 300 Pixel scrollt (0 = fixiert).
     *
     * @return list<int>
     */
    private function scrolledColumns(Browser $browser): array
    {
        [$moved] = $browser->script(<<<'JS'
            const area = document.querySelector('.fi-ta-content-ctn');
            const lefts = () => [1, 2, 3].map((number) => area.querySelector(`th.fi-ta-header-cell-spalte${number}`).getBoundingClientRect().left);
            area.scrollLeft = 0;
            const before = lefts();
            area.scrollLeft = 300;
            const moved = lefts().map((left, index) => Math.round(before[index] - left));
            area.scrollLeft = 0;
            return moved;
        JS);

        return $moved;
    }
}
