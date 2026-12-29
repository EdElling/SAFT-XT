<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Apps\CurrentApp;
use App\Models\App;
use App\Models\User;
use App\Processes\EffectTargets;
use App\Processes\Overview\AutomationRights;
use Filament\Actions\Action;
use Filament\Pages\Page;

/**
 * Automatisierung › Übersicht › Wer darf was (B-273 W4, ARCHITECTURE Nr. 108, WORKFLOWS.md §6 Punkt 3): Matrix der Läufe,
 * Prozesse und Regel-Knöpfe der aktuellen App mal ihre Rollen. Nur zum Lesen; ohne Menüeintrag, erreichbar über den Knopf
 * der Übersicht. Den Inhalt liefert der Baustein `AutomationRights`.
 */
class AutomationRightsPage extends Page
{
    protected static ?string $slug = 'automation/rights';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.automation-rights';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && AutomationRights::canSee($user, app(CurrentApp::class)->get($user));
    }

    public function getTitle(): string
    {
        $app = $this->app();

        return $app === null ? __('automation.rights.action') : __('automation.rights.title', ['app' => $app->displayName()]);
    }

    public function getSubheading(): string
    {
        return __('automation.rights.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('automation.rights.back'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn (): string => AutomationPage::getUrl()),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $app = $this->app();

        return ['matrix' => $app === null ? null : app(AutomationRights::class)->build($app), 'targets' => new EffectTargets($app?->id)];
    }

    private function app(): ?App
    {
        $user = auth()->user();

        return $user instanceof User ? app(CurrentApp::class)->get($user) : null;
    }
}
