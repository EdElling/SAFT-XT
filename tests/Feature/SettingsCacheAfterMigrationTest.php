<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Settings\AuthSettings;
use Error;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Spatie\LaravelSettings\SettingsContainer;
use Tests\TestCase;

/**
 * B-191: Nach einem Update hält der Cache die Einstellungen der alten Version; Settings-Migrationen schreiben am Cache
 * vorbei. „migrate“ verwirft die Einstellungen im Cache deshalb selbst.
 */
class SettingsCacheAfterMigrationTest extends TestCase
{
    use RefreshDatabase;

    private string $migrationDirectory;

    protected function setUp(): void
    {
        parent::setUp();

        // Wie in der Produktion mit SETTINGS_CACHE_ENABLED=true; die Bindungen halten die Cache-Fabrik vom Start fest.
        config(['settings.cache.enabled' => true, 'settings.cache.store' => 'array']);
        app(SettingsContainer::class)->registerBindings();

        $this->migrationDirectory = sys_get_temp_dir().'/saft-settings-cache-test-'.uniqid();
        File::ensureDirectoryExists($this->migrationDirectory);
        File::put($this->migrationDirectory.'/0001_01_01_000001_saft_settings_cache_test.php', <<<'PHP'
            <?php

            use Illuminate\Database\Migrations\Migration;

            return new class extends Migration
            {
                public function up(): void {}
            };
            PHP);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->migrationDirectory);
        parent::tearDown();
    }

    public function test_migrate_discards_settings_of_the_previous_version_from_the_cache(): void
    {
        $this->cacheSettingsWithout('remember_me_enabled');

        $this->artisan('migrate', ['--path' => $this->migrationDirectory, '--realpath' => true])->assertSuccessful();

        $this->assertTrue($this->freshAuthSettings()->remember_me_enabled);
    }

    public function test_without_migration_the_cached_settings_stay(): void
    {
        $this->cacheSettingsWithout('remember_me_enabled');

        $this->expectException(Error::class);
        $this->expectExceptionMessage('must not be accessed before initialization');

        $this->freshAuthSettings()->remember_me_enabled;
    }

    /** Legt die Einstellungen so in den Cache, wie eine Version ohne dieses Feld sie gespeichert hat. */
    private function cacheSettingsWithout(string $property): void
    {
        $values = $this->freshAuthSettings()->__serialize();
        unset($values[$property]);

        // serialize() eines Objekts mit __serialize(): O:<Länge>:"<Klasse>":<Anzahl>:{…}, Inhalt wie beim Array.
        $class = AuthSettings::class;
        $serialized = 'O:'.strlen($class).':"'.$class.'":'.substr(serialize($values), 2);

        Cache::store('array')->put('settings.'.AuthSettings::cacheKey(), $serialized);
    }

    private function freshAuthSettings(): AuthSettings
    {
        app()->forgetInstance(AuthSettings::class);
        app()->forgetScopedInstances();

        return app(AuthSettings::class);
    }
}
