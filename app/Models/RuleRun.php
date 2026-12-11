<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\RuleRun as BaseRuleRun;
use App\Models\Concerns\BelongsToApp;

/**
 * Protokoll einer Regel (B-142 P2.1, RULES.md §7.5, ARCHITECTURE Nr. 78): je Ausführung, die etwas zu sagen hat, eine
 * Zeile mit Regel, Version, Datensatz, Auslöser und Ergebnis. Die Meldung ist ein Code, nie ein Wert eines Datensatzes.
 */
class RuleRun extends BaseRuleRun
{
    use BelongsToApp;

    /** Die Bedingung traf zu, die Regel hat Werte gesetzt (nur mit „Protokoll ausführlich“, P2.3). */
    public const string EXECUTED = 'executed';

    /** Die Regel hat das Speichern bzw. Löschen abgelehnt. */
    public const string REJECTED = 'rejected';

    /** Die Regel liess sich nicht ausführen (z. B. ein Wert passt nicht); die Änderung wurde zurückgerollt. */
    public const string ERROR = 'error';
}
