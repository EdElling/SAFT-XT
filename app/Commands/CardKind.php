<?php

declare(strict_types=1);

namespace App\Commands;

/**
 * Geschlossener Satz der Kartenarten (ARCHITECTURE Nr. 53): SAFT rendert sie, das Modell schreibt nie HTML, Plugin-Befehle
 * verwenden diese Arten.
 */
enum CardKind: string
{
    case Number = 'number';
    case Hits = 'hits';
    case Record = 'record';
    case Selection = 'selection';
    case Preview = 'preview';
    case ChangePlan = 'change_plan';
    case Report = 'report';
    case File = 'file';
    case Guide = 'guide';
    case Instance = 'instance';
    case Error = 'error';
}
