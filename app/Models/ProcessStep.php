<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessStep as BaseProcessStep;

/**
 * Protokoll je Schritt einer Instanz (Nr. 53): Block, Treffer, Befehl, Zählungen bzw. angelegte Schlüssel, Code und
 * Feld eines Fehlers – keine Datensatzwerte. Eine Zeile je Instanz, Block, Treffer und Versuch (`attempt`, „Schritt
 * wiederholen“, B-142 P3.4b); sie ist zugleich das Journal für die Idempotenz (ProcessRunner).
 */
class ProcessStep extends BaseProcessStep
{
    public const string DONE = 'done';

    public const string FAILED = 'failed';

    public const string SKIPPED = 'skipped';
}
