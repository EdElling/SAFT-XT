<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * „Abschalten“ eines persönlichen Laufs (B-142 P1b.1, Entscheid 5): für wer die Läufe der App verwaltet und den Lauf
 * nicht bearbeiten darf; die Eigentümerin erfährt es. Wieder einschalten kann nur die Eigentümerin.
 */
final class DeactivateProcessAction
{
    public static function make(): Action
    {
        return Action::make('deactivate')
            ->label(__('processes.ui.actions.deactivate'))
            ->icon('heroicon-o-pause-circle')
            ->color('danger')
            ->visible(static fn (ProcessDefinition $record): bool => $record->is_active && (auth()->user()?->can('deactivate', $record) ?? false))
            ->requiresConfirmation()
            ->modalHeading(static fn (ProcessDefinition $record): string => __('processes.ui.actions.deactivate_heading', ['name' => $record->displayName()]))
            ->modalDescription(__('processes.ui.actions.deactivate_confirm'))
            ->action(static function (ProcessDefinition $record): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);
                app(ProcessService::class)->deactivate($record, $user);
                Notification::make()->success()->title(__('processes.ui.actions.deactivated'))->send();
            });
    }
}
