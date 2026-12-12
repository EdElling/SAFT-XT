<?php

declare(strict_types=1);

namespace App\Ai;

/**
 * Wofür ein Modell gefragt wird (B-128, AI_AGENTS.md §13.4): Je Assistent bzw. Modus lässt sich in den KI-Einstellungen
 * ein eigenes Modell eintragen; ohne Eintrag gilt das allgemeine. Kette: Assistent bzw. Modus → Installation (die App
 * kommt später dazwischen, Nr. 51).
 */
enum AiPurpose: string
{
    case Help = 'help';
    case Reports = 'reports';
    case Tables = 'tables';
    case Templates = 'templates';
    case AppDesigner = 'app_designer';
    case Data = 'data';
    case Processes = 'processes';

    /** KI-Hilfe im Formeleditor (B-267). */
    case Formulas = 'formulas';

    public function label(): string
    {
        return __('assistant.settings.purposes.'.$this->value);
    }
}
