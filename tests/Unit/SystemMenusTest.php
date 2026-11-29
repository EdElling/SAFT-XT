<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Navigation\SystemMenus;
use App\Support\AppLocale;
use Database\Seeders\MenuSeeder;
use Tests\TestCase;

/**
 * Systemmenüs (Nr. 36, I18N.md 6.1): Jede Kennung, die Seeder und Code vergeben, hat in jeder verfügbaren Sprache einen
 * Text in lang/<sprache>/menus.php; alle Sprachen kennen dieselben Kennungen. Die vollständige Prüfung aller
 * Sprachdateien (TranslationKeysTest) folgt mit E4.
 */
class SystemMenusTest extends TestCase
{
    /** @return list<string> */
    private function usedKeys(): array
    {
        return array_values(array_unique([...MenuSeeder::systemKeys(), SystemMenus::DATA, SystemMenus::DATA_MODEL, SystemMenus::REPORTS]));
    }

    public function test_every_used_key_has_a_text_in_every_available_language(): void
    {
        foreach ($this->usedKeys() as $key) {
            foreach (AppLocale::available() as $locale) {
                $this->assertNotNull(SystemMenus::text($key, $locale), "menus.system.{$key} fehlt in lang/{$locale}");
            }

            $this->assertTrue(SystemMenus::has($key));
        }
    }

    public function test_all_languages_know_the_same_keys(): void
    {
        $reference = array_keys((array) trans('menus.system', [], 'de'));
        sort($reference);
        $this->assertEqualsCanonicalizing($this->usedKeys(), $reference, 'lang/de kennt andere Kennungen als Seeder und Code.');

        foreach (AppLocale::available() as $locale) {
            $keys = array_keys((array) trans('menus.system', [], $locale));
            sort($keys);
            $this->assertSame($reference, $keys, "lang/{$locale}/menus.php: andere Kennungen als lang/de");
        }
    }

    public function test_texts_and_search(): void
    {
        $this->assertSame('Benutzer', SystemMenus::text('admin.access.users', 'de'));
        $this->assertSame('Users', SystemMenus::text('admin.access.users', 'en'));
        $this->assertNull(SystemMenus::text('unknown.key', 'de'));
        $this->assertSame(['de' => 'Daten', 'en' => 'Data', 'fr' => 'Données', 'it' => 'Dati'], SystemMenus::texts(SystemMenus::DATA));
        $this->assertSame(['admin.access', 'admin.access.users'], SystemMenus::keysMatching('benutz'));
        $this->assertContains('admin.access.users', SystemMenus::keysMatching('USERS'));
        $this->assertSame([], SystemMenus::keysMatching(' '));
    }
}
