<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Processes\ProcessFormat;

/** „Wiedervorlage an mich“: an einem Datum eine Mitteilung an die startende Person. */
final class FollowUpPattern extends ProcessPattern
{
    public function key(): string
    {
        return 'follow_up';
    }

    public function assignees(): array
    {
        return [];
    }

    protected function params(PatternSettings $settings): array
    {
        return [$this->date('remind_on', $settings), $this->note()];
    }

    protected function steps(PatternSettings $settings): array
    {
        return [
            ['id' => 'wait', 'block' => ProcessFormat::WAIT, 'until' => 'param(remind_on)'],
            $this->tellStarter('remind', $this->text('remind', $settings), '{{param(note)}}'),
        ];
    }
}
