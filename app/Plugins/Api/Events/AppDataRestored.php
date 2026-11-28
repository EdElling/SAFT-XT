<?php

declare(strict_types=1);

namespace App\Plugins\Api\Events;

/**
 * Die Daten einer App wurden aus einer App-Sicherung wiederhergestellt (B-141 W2, seit API 1.12). Ausgelöst nach dem
 * Commit, einmal je Wiederherstellung. Die Wiederherstellung schreibt ohne RecordSaving/RecordSaved (ARCHITECTURE Nr. 34):
 * Plugins, die eigene Zwischenspeicher zu Datensätzen führen, leeren sie hier.
 *
 * @api
 */
final readonly class AppDataRestored
{
    /**
     * @param  list<string>  $tables  interne Namen der wiederhergestellten Tabellen
     */
    public function __construct(
        /** uuid der App. */
        public string $app,
        /** Name der Sicherung, z. B. „lager_20261128_020000.saftapp.zip“. */
        public string $backup,
        public array $tables,
    ) {}
}
