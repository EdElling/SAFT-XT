<?php

declare(strict_types=1);

namespace App\Commands;

/** Wie sich die Wirkung eines Befehls zurücknehmen lässt (PROCESSES.md §5.1, ARCHITECTURE Nr. 50). */
enum UndoMode: string
{
    /** Über den Kopf je Kennung und die alten Werte im Änderungsprotokoll. */
    case ChangeSet = 'change_set';

    /** Angelegtes geht in den Papierkorb. */
    case Trash = 'trash';

    /**
     * Angelegtes Verwaltungsobjekt (Auswertung, Menüeintrag) wird gelöscht, solange es unverändert ist (B-142 P4.4,
     * PROCESSES.md Frage 13, ARCHITECTURE Nr. 94).
     */
    case Remove = 'remove';

    /** Nicht zurücknehmbar (oder nichts zurückzunehmen). */
    case None = 'none';
}
