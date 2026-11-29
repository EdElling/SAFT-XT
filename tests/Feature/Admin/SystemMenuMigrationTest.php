<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\App;
use App\Models\Menu;
use App\Navigation\SystemMenus;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/**
 * Migration 109 (B-194 E2, I18N.md 5.4): bestehende Systemmenüs bekommen ihre Kennung über Route bzw. ein letztes Mal
 * über die deutsche Bezeichnung; gespeicherte Texte entfallen nur, wo sie dem Literal der alten Migrationen und des
 * MenuSeeder gleichen. Läuft auch mit phpunit.mysql.xml und phpunit.mariadb.xml.
 */
class SystemMenuMigrationTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private const string MIGRATION = 'migrations/0001_01_01_000109_add_system_key_to_menus.php';

    /** @return array<string, string>|null */
    private function rawLabel(int $id): ?array
    {
        $raw = DB::table('menus')->where('id', $id)->value('label');

        return $raw === null ? null : json_decode((string) $raw, true);
    }

    public function test_populated_database_gets_keys_and_loses_only_standard_texts(): void
    {
        $this->seedAdminStructure();
        $migration = require database_path(self::MIGRATION);

        // Zustand vor der Migration: Texte wie aus den alten Migrationen und dem Seeder, dazu eigene Bezeichnungen.
        $migration->down();
        $this->assertFalse(DB::getSchemaBuilder()->hasColumn('menus', 'system_key'));
        $users = DB::table('menus')->where('route', 'filament.admin.resources.users.index')->sole();
        $this->assertSame(['de' => 'Benutzer', 'en' => 'Users', 'fr' => 'Utilisateurs', 'it' => 'Utenti'], json_decode((string) $users->label, true), 'down() schreibt die Texte zurück.');
        DB::table('menus')->where('id', $users->id)->update(['label' => json_encode(['de' => 'Personen', 'en' => 'Users', 'fr' => 'Utilisateurs', 'it' => 'Utenti'])]);
        $roles = DB::table('menus')->where('route', 'filament.admin.resources.roles.index')->value('id');
        $admin = DB::table('menus')->whereNull('parent_id')->whereNull('route')->where('label->de', 'Administration')->value('id');
        $access = DB::table('menus')->where('parent_id', $admin)->where('label->de', 'Benutzer und Zugriff')->value('id');
        DB::table('menus')->where('id', $access)->update(['label' => json_encode(['de' => 'Zugang', 'en' => 'Users and access'])]);

        $app = App::query()->create(['name' => ['de' => 'Lager'], 'prefix' => 'lager', 'sort_order' => 1]);
        $other = App::query()->create(['name' => ['de' => 'Zweite'], 'prefix' => 'zw', 'sort_order' => 2]);
        $insert = static fn (array $row): int => (int) DB::table('menus')->insertGetId([
            'uuid' => fake()->uuid(), 'sort_order' => 10, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ...$row, 'label' => json_encode($row['label'], JSON_UNESCAPED_UNICODE),
        ]);
        $data = $insert(['app_id' => $app->id, 'label' => ['de' => 'Daten', 'en' => 'Data', 'fr' => 'Données', 'it' => 'Dati']]);
        $root = $insert(['app_id' => $other->id, 'label' => ['de' => 'Zweite']]);
        $reports = $insert(['app_id' => $other->id, 'parent_id' => $root, 'label' => ['de' => 'Auswertungen', 'en' => 'Reports', 'fr' => 'Rapports', 'it' => 'Report']]);
        $ownReports = $insert(['app_id' => $other->id, 'parent_id' => $root, 'label' => ['de' => 'Auswertungen', 'en' => 'Statistics']]);
        $deeper = $insert(['app_id' => $other->id, 'parent_id' => $reports, 'label' => ['de' => 'Auswertungen']]);
        $model1 = $insert(['app_id' => $app->id, 'parent_id' => $data, 'route' => 'filament.admin.pages.data-model', 'label' => ['de' => 'Datenmodell', 'en' => 'Data model', 'fr' => 'Modèle de données', 'it' => 'Modello dati']]);
        $model2 = $insert(['app_id' => $other->id, 'parent_id' => $root, 'route' => 'filament.admin.pages.data-model', 'label' => ['de' => 'Übersicht']]);
        $appAdmin = $insert(['app_id' => $other->id, 'label' => ['de' => 'Administration']]);
        $plain = $insert(['app_id' => $other->id, 'parent_id' => $root, 'url' => 'https://example.com', 'label' => ['de' => 'Daten']]);

        $migration->up();

        $key = static fn (int $id): ?string => DB::table('menus')->where('id', $id)->value('system_key');
        $this->assertSame('admin.access.users', $key((int) $users->id));
        $this->assertSame(['de' => 'Personen'], $this->rawLabel((int) $users->id), 'Nur die eigene Bezeichnung bleibt.');
        $this->assertSame(['admin.access.roles', null], [$key((int) $roles), $this->rawLabel((int) $roles)]);
        $this->assertSame(['admin', null], [$key((int) $admin), $this->rawLabel((int) $admin)]);
        $this->assertSame([null, ['de' => 'Zugang', 'en' => 'Users and access']], [$key((int) $access), $this->rawLabel((int) $access)], 'Umbenanntes Untermenü bleibt eine gewöhnliche Gruppe.');
        $this->assertSame(['data', null], [$key($data), $this->rawLabel($data)]);
        $this->assertSame(['reports', null], [$key($reports), $this->rawLabel($reports)]);
        $this->assertSame(['reports', ['en' => 'Statistics']], [$key($ownReports), $this->rawLabel($ownReports)]);
        $this->assertSame([null, ['de' => 'Auswertungen']], [$key($deeper), $this->rawLabel($deeper)], 'Nur direkt unter der Wurzelgruppe.');
        $this->assertSame(['data.model', null], [$key($model1), $this->rawLabel($model1)]);
        $this->assertSame(['data.model', ['de' => 'Übersicht']], [$key($model2), $this->rawLabel($model2)]);
        $this->assertSame([null, ['de' => 'Administration']], [$key($appAdmin), $this->rawLabel($appAdmin)], 'Gruppe einer App ist kein Systemmenü.');
        $this->assertSame([null, null], [$key($root), $key($plain)]);
        $this->assertSame(['de' => 'Daten'], $this->rawLabel($plain), 'Eintrag mit URL bleibt unberührt.');

        // Anzeige danach: eigener Text in seiner Sprache, sonst der Text aus lang/.
        $menu = Menu::query()->findOrFail((int) $users->id);
        $this->assertSame(['Personen', 'Users', 'Utilisateurs'], [$menu->getTranslation('label', 'de'), $menu->getTranslation('label', 'en'), $menu->getTranslation('label', 'fr')]);

        // Der Seeder läuft danach ohne Doppelte und setzt eigene Bezeichnungen der Systemmenüs zurück.
        $this->seed(MenuSeeder::class);
        $this->assertSame(1, Menu::query()->where('system_key', SystemMenus::ADMIN)->count());
        $this->assertSame(5, Menu::query()->where('parent_id', $admin)->whereNull('route')->count(), 'Vier Untermenüs mit Kennung, dazu das umbenannte ohne.');
        $this->assertSame(1, Menu::query()->where('system_key', 'admin.access')->count());
        $this->assertSame((int) $access, Menu::query()->findOrFail((int) $users->id)->parent_id, 'Einträge im umbenannten Untermenü bleiben dort, mit ihrem Text.');
        $this->assertSame(['de' => 'Personen'], $this->rawLabel((int) $users->id));
    }
}
