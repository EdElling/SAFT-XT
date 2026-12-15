<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Processes\ProcessApproval;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;

/**
 * Hinweis oben auf der Seite eines Laufs bzw. einer Regel, deren Freigabe nicht mehr gilt (B-225, ARCHITECTURE Nr. 83):
 * Grund, festgehaltene Instanzen und was zu tun ist (neu freigeben bzw. Rechte zurückgeben). Besteht der Grund nicht mehr,
 * steht das dabei (B-051 P6b.2b): Dann genügt die neue Freigabe.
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
        // Besteht der Grund inzwischen nicht mehr (z. B. Recht zurückgegeben, Tabelle wieder aktiv), sagt der Hinweis das:
        // Abgeschaltet bleibt die Definition trotzdem, bis jemand neu freigibt (Nr. 83).
        $current = $record->currentVersion();
        $resolved = $current !== null && app(ProcessApproval::class)->problem($current) === null;
        $text = __('processes.approval.'.$record->approval_problem).' '.match (true) {
            $resolved => __($record->isRule() ? 'rules.ui.approval_resolved' : 'processes.ui.approval_invalid.resolved', ['action' => __('processes.ui.actions.approve_again', ['version' => $current->version])]),
            $record->isRule() => __('rules.ui.approval_invalid'),
            default => __('processes.ui.approval_invalid.text'),
        };

        if ($record->isRule()) {
            return $text;
        }

        $held = $record->instances()->whereIn('status', ProcessInstance::OPEN)->whereNotNull('approval_hold')->count();

        return $held === 0 ? $text : $text.' '.trans_choice('processes.ui.approval_invalid.held', $held, ['count' => $held]);
    }
}
