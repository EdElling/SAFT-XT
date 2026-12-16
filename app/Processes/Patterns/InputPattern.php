<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Processes\ProcessFormat;

/** „Angabe einholen“: eine Frage an eine Person oder Rolle mit Frist, die Antwort an die startende Person. */
final class InputPattern extends ProcessPattern
{
    public function key(): string
    {
        return 'input';
    }

    public function assignees(): array
    {
        return [PatternSettings::PERSON, PatternSettings::ROLE];
    }

    protected function params(PatternSettings $settings): array
    {
        return [...$this->assignee($settings), $this->note('question', required: true), $this->date('due', $settings)];
    }

    protected function steps(PatternSettings $settings): array
    {
        return [
            ['id' => 'input', 'block' => ProcessFormat::HUMAN, 'kind' => 'input', 'to' => $settings->to(), 'title' => $this->text('task', $settings), 'text' => '{{param(question)}}',
                'fields' => [['name' => 'answer', 'type' => 'text', 'required' => true, 'label' => $this->label('answer')]], 'timeout' => 'param(due)', 'as' => 'input'],
            $this->tellStarter('answered', $this->text('answered', $settings), '{{@input.answer}}'),
        ];
    }
}
