<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Filament\Actions\Action;

/**
 * Knopf „Unterhaltung löschen“ der gemeinsamen Liste (livewire.partials.help-conversations) für Hilfe und
 * Assistent · Daten: fragt im Dialog von SAFT nach, nicht im Fenster des Browsers (B-230, Nr. 68). Die Komponente
 * löscht selbst in deleteConversation() und prüft dort den Besitz.
 */
trait ConfirmsConversationDelete
{
    abstract private function deleteConversation(int $id): void;

    public function deleteConversationAction(): Action
    {
        return Action::make('deleteConversation')
            ->label(__('help.delete'))
            ->tooltip(__('help.delete'))
            ->iconButton()
            ->icon('heroicon-m-trash')
            ->color('gray')
            ->size('xs')
            ->requiresConfirmation()
            ->modalHeading(__('help.delete_heading'))
            ->modalDescription(__('help.delete_confirm'))
            ->extraAttributes(fn (array $arguments): array => ['data-help-delete' => $arguments['id'] ?? null])
            ->modalIconColor('danger')
            ->modalSubmitAction(fn (Action $action): Action => $action->color('danger'))
            ->action(fn (array $arguments) => $this->deleteConversation((int) ($arguments['id'] ?? 0)));
    }
}
