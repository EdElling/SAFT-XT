<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;

/**
 * Hinweis oben auf der Seite eines Laufs bzw. einer Regel, deren Freigabe nicht mehr gilt (B-225, ARCHITECTURE Nr. 83):
 * Grund, festgehaltene Instanzen und was zu tun ist (neu freigeben bzw. Rechte zurückgeben).
 */
final class ApprovalProblemSection
{
    public static function make(): Section
    {
        return Section::make(__('processes.ui.approval_invalid.heading'))
            ->icon('heroicon-o-exclamation-triangle')
            ->iconColor('danger')
            ->visible(static fn (?ProcessDefinition $record): bool => $record?->approvalInvalid() ?? false)
            ->schema([
                Text::make(static fn (?ProcessDefinition $record): string => $record === null ? '' : self::text($record)),
            ]);
    }

    private static function text(ProcessDefinition $record): string
    {
        $text = __('processes.approval.'.$record->approval_problem).' '.__($record->isRule() ? 'rules.ui.approval_invalid' : 'processes.ui.approval_invalid.text');

        if ($record->isRule()) {
            return $text;
        }

        $held = $record->instances()->whereIn('status', ProcessInstance::OPEN)->whereNotNull('approval_hold')->count();

        return $held === 0 ? $text : $text.' '.trans_choice('processes.ui.approval_invalid.held', $held, ['count' => $held]);
    }
}
