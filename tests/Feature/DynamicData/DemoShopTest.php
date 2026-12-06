<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\DataMenu;
use App\DynamicData\DynamicDataNamespace;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\AppManual;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Report;
use App\Navigation\SystemMenus;
use App\Reports\ChartData;
use App\Reports\ReportRunner;
use App\Services\DynamicSchemaService;
use Database\Seeders\DemoDataSeeder;

/** Demo „Shop (Demo)“: Menügruppe, Umbenennung älterer Installationen, Beispiel-Auswertung. */
class DemoShopTest extends DynamicDataTestCase
{
    public function test_demo_tables_report_and_menu_entry_are_in_the_shop_group(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $shop = Menu::query()->whereNull('parent_id')->where('label->de', 'Shop (Demo)')->sole();
        // Handbuch der Shop-App in vier Sprachen (B-107), auch nach wiederholtem Einspielen nur einmal.
        $this->assertEqualsCanonicalizing(['de', 'en', 'fr', 'it'], AppManual::query()->where('app_id', app(DemoDataSeeder::class)->demoApp()->id)->pluck('locale')->all());
        $this->assertSame(DemoDataSeeder::SHOP_GROUP, $shop->getTranslations('label'));
        $this->assertEqualsCanonicalizing(
            ['artikel', 'kunden', 'bestellungen', 'bestellpositionen'],
            Menu::query()->where('parent_id', $shop->id)->where('route', DataMenu::ROUTE)->get()->map(fn (Menu $m): string => $m->route_parameters['table'])->all(),
        );
        $this->assertSame(0, Menu::query()->whereNull('parent_id')->where('system_key', SystemMenus::DATA)->count(), 'Keine leere Gruppe „Daten“.');

        $report = Report::query()->where('name', DemoDataSeeder::REPORT_NAME)->sole();
        $this->assertTrue($report->is_shared);
        $entry = Menu::query()->where('route', ReportResource::VIEW_ROUTE)->sole();
        $this->assertSame([$shop->id, ['record' => (string) $report->id]], [$entry->parent_id, $entry->route_parameters]);

        // Die Auswertung läuft und ergibt ein Balkendiagramm mit einer Reihe je Kategorie.
        $result = app(ReportRunner::class)->run($report, $this->superAdmin());
        $this->assertNotEmpty($result->rows);
        $chart = app(ChartData::class)->build($result, 'bar');
        $this->assertNotEmpty($chart['labels']);
        $this->assertContains('Hardware', array_column($chart['datasets'], 'label'));

        // Stornierte Bestellungen zählen nicht mit.
        $total = array_sum(array_map(fn (array $row): float => (float) $row['umsatz'], $result->rows));
        $this->assertEqualsWithDelta($this->revenueWithoutCancelled(), $total, 0.01);

        // Neue Tabellen landen weiterhin in „Daten“ (wird bei Bedarf angelegt).
        $table = app(DynamicSchemaService::class)->createTable(['app_id' => self::ensureTestApp()->id, 'name' => 'notizen', 'label' => 'Notizen']);
        $parent = app(DataMenu::class)->ensure($table)->parent;
        $this->assertSame([SystemMenus::DATA, 'Daten', []], [$parent->system_key, $parent->getTranslation('label', 'de'), $parent->getTranslations('label')], 'Systemgruppe ohne gespeicherten Text.');
    }

    public function test_older_installation_renames_its_data_group(): void
    {
        // Zustand wie früher: Demo-Tabellen in der Gruppe „Daten“.
        $this->seed(DemoDataSeeder::class);
        $group = Menu::query()->whereNull('parent_id')->where('label->de', 'Shop (Demo)')->sole();
        $group->update(['system_key' => SystemMenus::DATA, 'label' => null]);

        $this->seed(DemoDataSeeder::class);

        $this->assertSame(['Shop (Demo)', null], [$group->fresh()->getTranslation('label', 'de'), $group->fresh()->system_key]);
        $this->assertSame(4, Menu::query()->where('parent_id', $group->id)->where('route', DataMenu::ROUTE)->count());
        $this->assertSame(1, Menu::query()->whereNull('parent_id')->whereNull('route')->whereNull('url')->whereNull('system_key')->count(), 'Neben den Systemgruppen (Administration, Automatisierung) nur die Shop-Gruppe.');
    }

    private function revenueWithoutCancelled(): float
    {
        $positions = CustomTable::query()->where('name', 'bestellpositionen')->sole();
        $connection = app(DynamicDataNamespace::class);

        return (float) $connection->connection()->table($connection->qualify($positions->name).' as p')
            ->join($connection->qualify('bestellungen').' as b', 'b.id', '=', 'p.bestellung_id')
            ->whereNull('p.deleted_at')
            ->whereNull('b.deleted_at')
            ->where(fn ($q) => $q->where('b.status', '<>', 'storniert')->orWhereNull('b.status'))
            ->sum('p.betrag');
    }
}
