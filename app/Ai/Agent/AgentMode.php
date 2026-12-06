<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\AiPurpose;

/**
 * Modus des Assistenten (ARCHITECTURE Nr. 51, AI_AGENTS.md §13): eine Laufzeit, zwei Modi. Eine Sitzung hat genau einen
 * Modus und wechselt ihn nicht. Gestalten entsteht mit P6b.1.
 */
enum AgentMode: string
{
    /** Datensätze einer bestehenden App und persönliche Objekte; als die Person. */
    case Data = 'data';

    /** Was für alle wirkt: Tabellen, Rollen, Menüs, Vorlagen, Regeln (P6b). */
    case Design = 'design';

    /** Recht je App (Nr. 51). */
    public function permission(): string
    {
        return match ($this) {
            self::Data => 'assistant.data',
            self::Design => 'assistant.design',
        };
    }

    /** Zweck für die Wahl des Modells (B-128): Gestalten wie der App-Designer. */
    public function purpose(): AiPurpose
    {
        return match ($this) {
            self::Data => AiPurpose::Data,
            self::Design => AiPurpose::AppDesigner,
        };
    }
}
