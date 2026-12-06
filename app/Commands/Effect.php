<?php

declare(strict_types=1);

namespace App\Commands;

/** Wirkungsklasse eines Befehls (ARCHITECTURE Nr. 47, PROCESSES.md §5.1). */
enum Effect: string
{
    /** Liest nur. */
    case Read = 'read';

    /** Schreibt Datensätze über den RecordWriter. */
    case Write = 'write';

    /** Ändert Struktur (Auswertungen, Menüs, Vorlagen) über Models mit Policies. */
    case Structure = 'structure';

    /** Wirkt nach aussen (Mitteilung, E-Mail, Webhook), erst nach dem Commit. */
    case External = 'external';
}
