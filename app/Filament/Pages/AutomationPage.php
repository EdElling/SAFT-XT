<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Apps\CurrentApp;
use App\Filament\Resources\ProcessGroups\ProcessGroupResource;
use App\Models\App;
use App\Models\User;
use App\Processes\Overview\AutomationAttention;
use App\Processes\Overview\AutomationRights;
use App\Processes\ProcessPermissions;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * Automatisierung › Übersicht (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): Läufe und Prozesse der aktuellen App
 * als Kacheln in Gruppen. Zwei Sichten: „Starten“ (was die Person starten darf, dazu „Braucht mich“ und ihre eigenen
 * Automatisierungen) und „Handlungsbedarf“ (für wer verwaltet oder überwacht). Die Seite ordnet nur an; Kacheln und Sichten
 * sind eigene Bausteine mit eigener Rechteprüfung (`AutomationStartWidget`, `AutomationMonitor`; CONFIG_PERSPECTIVE.md
 * §8 Leitplanke 2), damit Dashboard und spätere Startseiten sie einbinden. Die Listen je Art bleiben.
 */
class AutomationPage extends Page
{
    public const string ROUTE = 'filament.admin.pages.automation';

    public const string START = 'start';

    public const string MONITOR = 'monitor';

    protected static ?string $slug = 'automation';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.automation';

    #[Url(as: 'view')]
    public string $view_mode = self::START;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ProcessPermissions::seesOverview($user);
    }

    public function getTitle(): string
    {
        $app = $this->app();

        return $app === null ? __('automation.title') : __('automation.title_app', ['app' => $app->displayName()]);
    }

    public function mount(): void
    {
        if ($this->view_mode !== self::MONITOR || ! $this->canMonitor()) {
            $this->view_mode = self::START;
        }
    }

    public function show(string $view): void
    {
        $this->view_mode = $view === self::MONITOR && $this->canMonitor() ? self::MONITOR : self::START;
    }

    public function canMonitor(): bool
    {
        $user = auth()->user();

        return $user instanceof User && AutomationAttention::canSee($user, $this->app());
    }

    protected function getHeaderActions(): array
    {
        return [
            // Matrix „Wer darf was“ (B-273 W4, Nr. 108): eigene Seite, nur zum Lesen.
            Action::make('rights')
                ->label(__('automation.rights.action'))
                ->icon('heroicon-o-table-cells')
                ->color('gray')
                ->visible(fn (): bool => ($user = auth()->user()) instanceof User && AutomationRights::canSee($user, $this->app()))
                ->url(fn (): string => AutomationRightsPage::getUrl()),
            Action::make('groups')
                ->label(__('automation.groups.manage'))
                ->icon('heroicon-o-rectangle-group')
                ->color('gray')
                ->visible(fn (): bool => ProcessGroupResource::canAccess())
                ->url(fn (): string => ProcessGroupResource::getUrl('index')),
        ];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        return ['app' => $this->app(), 'monitor' => $this->canMonitor()];
    }

    private function app(): ?App
    {
        $user = auth()->user();

        return $user instanceof User ? app(CurrentApp::class)->get($user) : null;
    }
}
