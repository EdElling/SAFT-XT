<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Commands\DataLevel;

/**
 * Profil eines Modus (AI_AGENTS.md §13.1): Systemprompt mit Wissensquellen, Höchst-Datenstufe und Grenzen. Die Werkzeuge
 * wählt das ToolRegistry nach Modus, Recht und Stufe.
 */
interface AgentProfile
{
    public function mode(): AgentMode;

    /** @return list<array{text: string, cache?: bool}> unveränderliche Teile zuerst */
    public function system(AgentContext $context): array;

    public function maxDataLevel(AgentContext $context): DataLevel;
}
