<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Processes\ProcessFormat;

/**
 * „Zur Kenntnis mit Bestätigung“: eine Rolle nimmt zur Kenntnis (Aufgabe der Art `confirm`, ohne Ablehnen), die
 * startende Person erfährt es.
 */
final class AcknowledgePattern extends ProcessPattern
{
    public function key(): string
    {
        return 'acknowledge';
    }

    public function assignees(): array
    {
        return [PatternSettings::ROLE];
    }

    public function usesDays(): bool
    {
        return false;
    }

    protected function params(PatternSettings $settings): array
    {
        return [$this->note()];
    }

    protected function steps(PatternSettings $settings): array
    {
        return [
            ['id' => 'acknowledge', 'block' => ProcessFormat::HUMAN, 'kind' => 'confirm', 'to' => $settings->to(), 'title' => $this->text('task', $settings), 'text' => '{{param(note)}}', 'as' => 'acknowledge'],
            $this->tellStarter('confirmed', $this->text('confirmed', $settings), '{{@acknowledge.comment}}'),
        ];
    }
}
