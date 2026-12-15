<?php

declare(strict_types=1);

namespace App\Work;

use App\Models\WorkItem;
use Filament\Notifications\Notification;

/**
 * Optional für eine Art von Arbeit, deren Ende nicht das Ende des Vorgangs ist (B-270, Nachtrag zu Nr. 86): Sie
 * entscheidet selbst, ob und womit die startende Person benachrichtigt wird. Aufgerufen in der Sprache der Person,
 * nur wenn sie nicht zugesehen hat; gesendet wird über die Glocke (`App\Support\Bell`).
 */
interface ConcludesItself
{
    /** Mitteilung zum Ende der Arbeit; null = keine. */
    public function conclusion(WorkItem $item): ?Notification;
}
