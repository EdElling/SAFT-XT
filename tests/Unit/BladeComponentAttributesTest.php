<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Blade übersetzt Direktiven wie @js() nicht in den Attributen eines Komponenten-Tags (<x-…>): Der Browser bekäme
 * z. B. wire:click="choose(@js($id))" wörtlich, und der Klick täte nichts (Abnahme v0.16.0, Befund B9). In Attributen
 * {{ \Illuminate\Support\Js::from(…) }} nehmen.
 */
class BladeComponentAttributesTest extends TestCase
{
    private const string VIEWS = __DIR__.'/../../resources/views';

    public function test_component_tags_contain_no_blade_directives_in_their_attributes(): void
    {
        $found = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(self::VIEWS));

        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());
            preg_match_all('/<x-[\w:.\-]+(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/s', $source, $tags, PREG_OFFSET_CAPTURE);

            foreach ($tags[0] as [$tag, $offset]) {
                if (preg_match('/@(js|json)\(/', $tag) === 1) {
                    $found[] = substr($file->getPathname(), strlen(self::VIEWS) + 1).':'.(substr_count(substr($source, 0, $offset), "\n") + 1);
                }
            }
        }

        $this->assertSame([], $found, 'Direktive im Attribut eines Komponenten-Tags.');
    }
}
