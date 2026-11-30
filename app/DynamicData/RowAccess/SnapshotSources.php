<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\DynamicData\DynamicDataNamespace;
use App\ExternalData\Snapshots\SnapshotService;
use App\Models\CustomTable;
use App\Models\DataSnapshot;

/**
 * Angebundene Tabellen aus ihren Datenständen lesen (B-020 Z2c-c): Eine Abfrage auf `app_data` (Auswertung) kann die
 * lebende Tabelle nicht erreichen, sie liegt auf einer anderen Verbindung. Die Einschränkung einer angebundenen Tabelle
 * wirkt dann auf die Kopie über deren eigene Spalten; Pfade und `master()` gehen auf den Datenstand des Masters –
 * denselben wie in der Auswertung, sonst seinen neuesten. Ohne Datenstand ist die Bedingung nicht erfüllt.
 */
final class SnapshotSources
{
    /** @var array<int, DataSnapshot|null> Tabellen-ID => Datenstand (null: keiner) */
    private array $snapshots;

    /** @var array<int, list<string>> */
    private array $columns = [];

    /**
     * @param  array<int, DataSnapshot>  $snapshots  verwendeter Datenstand je Tabellen-ID
     */
    public function __construct(array $snapshots)
    {
        $this->snapshots = $snapshots;
    }

    /** Datenstand der Tabelle: der vorgegebene, sonst der neueste; null ohne Datenstand. */
    public function snapshot(CustomTable $table): ?DataSnapshot
    {
        if (! array_key_exists((int) $table->id, $this->snapshots)) {
            $this->snapshots[(int) $table->id] = $table->latestSnapshot();
        }

        return $this->snapshots[(int) $table->id];
    }

    /** Hat die Kopie diese Spalte? Neue Felder fehlen in älteren Ständen. */
    public function hasColumn(CustomTable $table, string $column): bool
    {
        $this->columns[(int) $table->id] ??= app(DynamicDataNamespace::class)->connection()->getSchemaBuilder()
            ->getColumnListing(app(SnapshotService::class)->qualified($table));

        return in_array($column, $this->columns[(int) $table->id], true);
    }

    /** Schlüssel für zwischengespeicherte Regeln: die vorgegebenen Stände. */
    public function key(): string
    {
        $ids = array_map(static fn (?DataSnapshot $snapshot): int => (int) $snapshot?->id, $this->snapshots);
        ksort($ids);

        return 'ds:'.implode(',', array_map(static fn (int $table, int $snapshot): string => $table.'='.$snapshot, array_keys($ids), $ids));
    }
}
