<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\AppTestData as BaseAppTestData;
use App\Models\Concerns\HasAuditLog;

/**
 * Ein Lauf des Schritts „Testdaten“ einer App (B-241, ARCHITECTURE Nr. 75): Kennung `testdata:<uuid>` im
 * Änderungsprotokoll, Hinweis an die KI, Zusammenfassung (erzeugt und übersprungen je Tabelle) und die erzeugten
 * Datensätze (AppTestDataRecord).
 */
class AppTestData extends BaseAppTestData
{
    use HasAuditLog;

    /** Präfix der Kennung im Änderungsprotokoll. */
    public const string RUN_PREFIX = 'testdata:';

    /** Wie viele Testdatensätze die Tabelle hat (für den Hinweis über der Liste). */
    public static function countFor(CustomTable $table): int
    {
        return AppTestDataRecord::query()->where('custom_table_id', $table->id)->count();
    }

    /** Ist der Datensatz ein Testdatensatz? */
    public static function holds(CustomTable $table, int|string $recordId): bool
    {
        return AppTestDataRecord::query()->where('custom_table_id', $table->id)->where('record_id', (int) $recordId)->exists();
    }
}
