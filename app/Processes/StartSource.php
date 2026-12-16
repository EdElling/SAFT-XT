<?php

declare(strict_types=1);

namespace App\Processes;

/** Woher ein Startrecht kommt (B-273 W4, ARCHITECTURE Nr. 108): für die Matrix „Wer darf was“ und `canStart`. */
enum StartSource: string
{
    /** *Prozesse: verwalten* in der App: darf alles starten. */
    case Manage = 'manage';

    /** Recht je Definition (`processes.run.<key>`). */
    case Direct = 'direct';

    /** Startrecht der Gruppe (`processes.group.<uuid>`). */
    case Group = 'group';
}
