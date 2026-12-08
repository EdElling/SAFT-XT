<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Apps\CurrentApp;
use App\Models\App;
use App\Models\User;
use Livewire\Attributes\Locked;

/**
 * Livewire-Komponente bleibt bei der App ihrer Seite (Abnahme v0.16.0, Befund B8): Die aktuelle App gilt je Person, nicht
 * je Fenster. Hat die Person seit dem Laden der Seite anderswo die App gewechselt, nennt appChanged() den Grund, und die
 * Komponente fragt nicht in der fremden App, sondern bittet, die Seite neu zu laden. Aktuelle App je Fenster: B-232.
 */
trait PinsPageApp
{
    /** App der Seite beim Laden. */
    #[Locked]
    public ?int $appId = null;

    /** Livewire ruft mount<Trait> beim Laden der Seite. */
    public function mountPinsPageApp(): void
    {
        $user = auth()->user();
        $this->appId = $user instanceof User ? app(CurrentApp::class)->id($user) : null;
    }

    /** Hinweis, wenn die aktuelle App nicht mehr die der Seite ist; sonst null. */
    protected function appChanged(): ?string
    {
        $user = auth()->user();
        $current = $user instanceof User ? app(CurrentApp::class)->id($user) : null;

        if ($current === $this->appId) {
            return null;
        }

        // Seite von vor dem Update (Zustand ohne App) oder ohne App beim Laden: ohne Namen.
        if ($this->appId === null) {
            return __('assistant_chat.errors.app_changed_unknown');
        }

        $name = static fn (?int $id): string => ($app = $id === null ? null : App::query()->find($id)) === null ? '–' : $app->displayName();

        return __('assistant_chat.errors.app_changed', ['page' => $name($this->appId), 'current' => $name($current)]);
    }
}
