<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Meta-Test zu den Zeilenrechten (B-020 Z2c-j, ARCHITECTURE Nr. 37, ROW_ACCESS.md §7): Jede Lesestelle mit scope
 * „person“ in tests/Fixtures/read-sites.json (Eloquent und Query Builder) hat einen Sicherheitstest mit einer
 * eingeschränkten Rolle, markiert mit #[CoversReadSite('app/…')] (tests/Support/CoversReadSite.php) an der Testklasse
 * oder -methode in tests/Feature. Ein Attribut auf eine Datei, die nicht „person“ ist, ist ein Fehler: Entweder die
 * Einordnung in der Inventur stimmt nicht, oder der Test prüft etwas anderes. Gesucht wird als Text, damit der Test
 * ohne Laravel läuft und die Klassen nicht laden muss.
 */
class ReadSiteCoverageTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../';

    private const string READ_SITES = __DIR__.'/../Fixtures/read-sites.json';

    private const string ATTRIBUTE_PATTERN = '/#\[(?:\\\\?Tests\\\\Support\\\\)?CoversReadSite\(\s*[\'"]([^\'"]+)[\'"]\s*\)\]/';

    public function test_every_person_read_site_has_a_security_test_and_no_test_claims_another_site(): void
    {
        $person = $this->personFiles();
        $covered = $this->coveredFiles();

        $missing = array_values(array_diff($person, array_keys($covered)));
        $this->assertSame([], $missing, "Lesestellen mit scope person ohne Sicherheitstest (Nr. 37): einen Test mit einer eingeschränkten Rolle schreiben und mit #[CoversReadSite('<datei>')] markieren:\n- ".implode("\n- ", $missing));

        $wrong = [];

        foreach ($covered as $file => $tests) {
            if (! in_array($file, $person, true)) {
                $wrong[] = "{$file} (in ".implode(', ', $tests).')';
            }
        }

        $this->assertSame([], $wrong, "#[CoversReadSite] auf einer Datei, die in read-sites.json nicht als person steht:\n- ".implode("\n- ", $wrong));
    }

    /** @return list<string> Dateien mit mindestens einer person-Stelle, aus beiden Teilen der Inventur */
    private function personFiles(): array
    {
        $entries = json_decode((string) file_get_contents(self::READ_SITES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($entries);
        $files = [];

        foreach ([$entries, $entries['query_builder'] ?? []] as $part) {
            $this->assertIsArray($part);

            foreach ($part as $file => $entry) {
                if ($file === '_comment' || $file === 'query_builder' || ! is_array($entry)) {
                    continue;
                }

                foreach (isset($entry['sites']) ? $entry['sites'] : [$entry] as $site) {
                    if (($site['scope'] ?? null) === 'person') {
                        $files[] = (string) $file;
                    }
                }
            }
        }

        return array_values(array_unique($files));
    }

    /** @return array<string, list<string>> Datei => Tests, die sie abdecken */
    private function coveredFiles(): array
    {
        $covered = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT.'tests/Feature', \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $info) {
            if ($info->getExtension() !== 'php') {
                continue;
            }

            preg_match_all(self::ATTRIBUTE_PATTERN, (string) file_get_contents($info->getPathname()), $matches);

            foreach (array_unique($matches[1]) as $file) {
                $covered[$file][] = substr($info->getPathname(), strlen(self::ROOT));
            }
        }

        ksort($covered);

        return $covered;
    }
}
