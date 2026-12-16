<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Processes\ProcessFormat;

/** „Freigabe einholen“: Freigabe an eine Person oder Rolle mit Frist, das Ergebnis an die startende Person. */
final class ApprovalPattern extends ProcessPattern
{
    public function key(): string
    {
        return 'approval';
    }

    public function assignees(): array
    {
        return [PatternSettings::PERSON, PatternSettings::ROLE];
    }

    protected function params(PatternSettings $settings): array
    {
        return [...$this->assignee($settings), $this->date('due', $settings), $this->note()];
    }

    protected function steps(PatternSettings $settings): array
    {
        return [
            ['id' => 'approval', 'block' => ProcessFormat::HUMAN, 'kind' => 'approve', 'to' => $settings->to(), 'title' => $this->text('task', $settings), 'text' => '{{param(note)}}', 'timeout' => 'param(due)', 'as' => 'approval'],
            ['id' => 'result', 'block' => ProcessFormat::IF, 'condition' => '@approval.approved',
                'then' => [$this->tellStarter('approved', $this->text('approved', $settings), '{{@approval.comment}}')],
                'else' => [$this->tellStarter('rejected', $this->text('rejected', $settings), '{{@approval.comment}}')]],
        ];
    }
}
