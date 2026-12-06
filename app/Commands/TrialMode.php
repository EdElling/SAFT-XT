<?php

declare(strict_types=1);

namespace App\Commands;

/** Wie ein Befehl im Probelauf wirkt (PROCESSES.md §5.1). */
enum TrialMode: string
{
    /** Echt ausführen und zurückrollen (RecordWriter::trial()). */
    case Real = 'real';

    /** Nur beschreiben, was geschähe. */
    case Describe = 'describe';

    /** Kein Probelauf nötig oder möglich (lesende Befehle). */
    case None = 'none';
}
