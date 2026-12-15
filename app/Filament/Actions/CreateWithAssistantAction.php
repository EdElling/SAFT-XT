<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use App\Ai\FormAssistant\ProcessFormAssistant;
use App\Models\ProcessDefinition;
use App\Models\User;
use Filament\Actions\Action;

/**
 * „Mit Assistent erstellen“ in den Listen Regeln, Läufe und Prozesse (B-051 P6b.2a, ARCHITECTURE Nr. 100): öffnet die
 * Seite „Erstellen“ mit offenem Andockfenster (`?assistant=1`). Sichtbar, wer für alle anlegen darf, in einer App das
 * Recht *KI-Assistent: Automatisierung* hat und eine eingerichtete KI vorfindet; die Seite prüft beides erneut.
 */
final class CreateWithAssistantAction
{
    /** @param  class-string  $resource  Resource mit der Seite `create` */
    public static function make(string $resource): Action
    {
        return Action::make('createWithAssistant')
            ->label(__('assistant.chat.create_with'))
            ->icon('heroicon-o-sparkles')
            ->color('gray')
            ->visible(static fn (): bool => ($user = auth()->user()) instanceof User
                && $user->can('create', ProcessDefinition::class)
                && app(ProcessFormAssistant::class)->availableFor($user, null))
            ->url($resource::getUrl('create', ['assistant' => 1]));
    }
}
