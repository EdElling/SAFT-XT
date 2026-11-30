<?php

declare(strict_types=1);

namespace Tests\Support;

use Attribute;

/**
 * Markiert einen Sicherheitstest zu einer Lesestelle mit scope „person“ aus tests/Fixtures/read-sites.json (B-020 Z2c-j,
 * ROW_ACCESS.md §7): Der Test prüft mit einer eingeschränkten Rolle, dass die Stelle nur sichtbare Datensätze liest.
 * tests/Unit/ReadSiteCoverageTest.php verlangt zu jeder person-Datei mindestens ein Attribut (Klasse oder Methode) und
 * weist ein Attribut auf eine Datei zurück, die nicht person ist.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class CoversReadSite
{
    /** @param  string  $file  Pfad relativ zum Projekt, z. B. 'app/Work/Types/ExportWork.php' */
    public function __construct(public string $file) {}
}
