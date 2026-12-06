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

    /** Nicht zurücknehmbar (oder nichts zurückzunehmen). */
    case None = 'none';
}
