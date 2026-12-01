<?php

declare(strict_types=1);

namespace App\Auth;

use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Authenticator-App von Filament mit korrigierter Pflicht bei der Anmeldung: Filament macht das Codefeld zur Pflicht,
 * solange das Feld für den Wiederherstellungscode leer ist – beim Anzeigen also immer. Der Browser verweigert dann das
 * Absenden eines Wiederherstellungscodes („Fülle dieses Feld aus“). Hier gilt: Code oder – nach „Stattdessen einen
 * Wiederherstellungscode verwenden“ – Wiederherstellungscode ist Pflicht. Leer absenden geht nie durch, und jeder
 * eingegebene Wert wird weiterhin von Filament geprüft. Der Cursor steht beim Erscheinen gleich im ersten Codefeld, bei
 * der Anmeldung wie beim Einrichten.
 */
class SaftAppAuthentication extends AppAuthentication
{
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        $components = parent::getChallengeFormComponents($user);
        $recoverable = $this->isRecoverable();

        foreach ($components as $component) {
            if ($component instanceof OneTimeCodeInput && $component->getName() === 'code') {
                $component->required(fn (Get $get): bool => ! $recoverable || ! $get('useRecoveryCode'))
                    // Fokus ins erste Codefeld: Die Abfrage ersetzt das Anmeldeformular per Livewire, dabei wirkt das
                    // HTML-Attribut autofocus nicht – Alpine setzt den Fokus, sobald das Feld erscheint.
                    ->autofocus()
                    ->extraInputAttributes(['x-init' => '$nextTick(() => $el.focus())']);
            }

            if ($component instanceof TextInput && $component->getName() === 'recoveryCode') {
                $component->required(fn (Get $get): bool => $recoverable && (bool) $get('useRecoveryCode') && blank($get('code')));
            }
        }

        return $components;
    }

    /**
     * Einrichten: Der Dialog lässt sich nicht mit Escape schliessen, darum gibt Filament den Anfangsfokus dem Fenster.
     * Hier bekommt ihn das erste Codefeld, damit der Code aus der App ohne Klick eingetippt werden kann.
     *
     * @return array<Action>
     */
    public function getActions(): array
    {
        return array_map(static fn (Action $action): Action => $action->getName() !== 'setUpAppAuthentication' ? $action : $action
            ->extraModalWindowAttributes(['autofocus' => false])
            ->modifyWizardUsing(static function (Wizard $wizard): Wizard {
                self::autofocusCode($wizard->getDefaultChildComponents());

                // Wie in Filament: ein Schritt, ohne Kopfzeile.
                return $wizard->hiddenHeader();
            }), parent::getActions());
    }

    /** @param  array<mixed>|mixed  $components */
    private static function autofocusCode(mixed $components): void
    {
        foreach (is_array($components) ? $components : [] as $component) {
            if ($component instanceof OneTimeCodeInput) {
                $component->autofocus()->extraInputAttributes(['x-init' => '$nextTick(() => $el.focus())']);
            } elseif ($component instanceof Component) {
                self::autofocusCode($component->getDefaultChildComponents());
            }
        }
    }
}
