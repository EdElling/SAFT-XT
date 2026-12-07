<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Kopieren“ eines Laufs (B-142 P1b.1): wer die Läufe der App verwaltet, kopiert jeden Lauf, auch einen persönlichen,
 * als Entwurf für alle (braucht Wirkung und Freigabe) oder, mit *Eigene Automatisierungen*, als eigenen persönlichen
 * Lauf; die Eigentümerin kopiert ihren eigenen als persönlichen. Die Kopie ist inaktiv, ohne Zeitplan und Instanzen.
 */
final class CopyProcessAction
{
    public const string SHARED = 'shared';

    public const string PERSONAL = 'personal';

    public static function make(): Action
    {
        return Action::make('copy')
            ->label(__('processes.ui.actions.copy'))
            ->icon('heroicon-o-document-duplicate')
            ->color('gray')
            ->visible(static fn (ProcessDefinition $record): bool => self::targets($record) !== [])
            ->modalHeading(static fn (ProcessDefinition $record): string => __('processes.ui.copy.heading', ['name' => $record->displayName()]))
            ->modalDescription(__('processes.ui.copy.help'))
            ->modalSubmitActionLabel(__('processes.ui.actions.copy'))
            ->schema(static fn (ProcessDefinition $record): array => [
                Radio::make('target')
                    ->label(__('processes.ui.copy.target'))
                    ->options(self::targets($record))
                    ->default(array_key_first(self::targets($record)))
                    ->required(),
            ])
            ->action(static function (array $data, ProcessDefinition $record, Action $action): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);

                try {
                    $copy = app(PersonalProcesses::class)->copy($record, $user, ($data['target'] ?? null) === self::PERSONAL);
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title(__('processes.ui.copy.done', ['name' => $copy->displayName()]))->send();
                $action->redirect(ProcessDefinitionResource::getUrl('edit', ['record' => $copy]));
            });
    }

    /** @return array<string, string> Ziele, die die angemeldete Person wählen darf */
    public static function targets(ProcessDefinition $definition): array
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->can('copy', $definition)) {
            return [];
        }

        return array_filter([
            self::SHARED => ProcessPermissions::canManage($user, $definition->app_id) ? __('processes.ui.copy.shared') : null,
            self::PERSONAL => ProcessPermissions::canOwn($user, $definition->app_id) ? __('processes.ui.copy.personal') : null,
        ]);
    }
}
