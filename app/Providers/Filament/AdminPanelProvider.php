<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Ai\Agent\DataAssistant;
use App\Apps\CurrentApp;
use App\Auth\IdleTimeout;
use App\Auth\RoleSimulation;
use App\Auth\SaftAppAuthentication;
use App\Filament\Actions\ChangePasswordAction;
use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Filament\Pages\Auth\ResetPassword;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\MySettingsPage;
use App\Filament\Pages\RoleSimulationPage;
use App\Filament\Resources\WorkItems\Pages\ListWorkItems;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Filament\Support\PanelAppearance;
use App\Help\HelpAssistant;
use App\Http\Middleware\LogoutWhenIdle;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SimulateRole;
use App\Models\User;
use App\Navigation\MenuNavigationBuilder;
use App\Plugins\PluginOrigin;
use App\Plugins\PluginRegistry;
use App\Support\Branding;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            // Routen immer registriert; Verfügbarkeit steuern die Seiten selbst (AuthSettings).
            ->passwordReset(RequestPasswordReset::class, ResetPassword::class)
            // Zwei-Faktor-Anmeldung mit Authenticator-App (B-057). Filament fragt bei der Anmeldung nach dem Code, wenn
            // die Person ihn eingerichtet hat; wer ihn einrichten muss, entscheidet RequireTwoFactor je Anfrage.
            // Kontoname in der App: ohne brandName() der Name aus den App-Einstellungen (beim Einrichten gelesen).
            ->multiFactorAuthentication([SaftAppAuthentication::make()->recoverable()], isRequired: true)
            ->multiFactorAuthenticationRequiredMiddlewareName(RequireTwoFactor::class)
            ->brandName(fn (): string => (string) config('app.name'))
            // Logo neben dem Namen (B-126): eigenes aus den Einstellungen oder der Safttropfen.
            ->brandLogo(fn (): Htmlable => Branding::brand())
            ->brandLogoHeight('2rem')
            // Symbol im Browser-Tab: Safttropfen (SVG) bzw. das eigene Logo; favicon.ico und apple-touch-icon.png für
            // ältere Browser und iOS.
            ->favicon(fn (): string => Branding::faviconUrl())
            // Farbschema aus den App-Einstellungen (für alle).
            ->colors(fn (): array => PanelAppearance::colors())
            ->spa()
            // SSO-Anmeldung und -Abmeldung leiten zum Identity Provider weiter (andere Domain): echter Seitenwechsel,
            // sonst lädt der SPA-Modus die Weiterleitung per JavaScript nach und der Browser blockiert sie. Ergebnisdateien
            // der Arbeiten und Sammeldateien der Läufe sind Downloads: per JavaScript nachgeladen, zeigte der Browser den
            // Inhalt der Datei als Seite.
            ->spaUrlExceptions(fn (): array => [url('/auth/sso/*'), url('/work/*/download'), url('/processes/*/files/*')])
            // Volle Fensterbreite statt Filaments Vorgabe von 80rem, damit breite Tabellen nicht unnötig scrollen.
            ->maxContentWidth(Width::Full)
            // Seitenleiste so breit wie der längste Menüeintrag der aktuellen Sprache, begrenzt (siehe STYLES_AFTER).
            ->sidebarWidth('max-content')
            // Komplett ein- und ausklappbar; Filament merkt sich den Zustand im Browser.
            ->sidebarFullyCollapsibleOnDesktop()
            ->databaseNotifications()
            // Eigene Stile und der persönliche Kontrastmodus (siehe PanelAppearance).
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn (): string => PanelAppearance::styles().PanelAppearance::themeScript().PanelAppearance::submenuScript())
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => PanelAppearance::headScript())
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => '<link rel="alternate icon" href="'.e(asset('favicon.ico')).'" sizes="16x16 32x32 48x48"><link rel="apple-touch-icon" href="'.e(asset('apple-touch-icon.png')).'">')
            // Umschalter der aktuellen App (B-107), nur bei mehr als einer zugänglichen App.
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_BEFORE, static function (): string {
                $user = auth()->user();
                $apps = app(CurrentApp::class)->accessible($user instanceof User ? $user : null);

                return $apps->count() > 1
                    ? view('filament.app-switcher', ['apps' => $apps, 'current' => app(CurrentApp::class)->get($user)])->render()
                    : '';
            })
            // Vorschau von Bildern und PDF aus Dateifeldern (B-021).
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => view('filament.file-preview')->render())
            // Fixierte Spalten der Datenansichten (B-257).
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => view('filament.tables.pinned-columns-script')->render())
            // Warnung vor dem Abmelden nach Inaktivität (B-162), nur angemeldet und mit Leerlauf-Grenze.
            ->renderHook(PanelsRenderHook::BODY_END, fn (): string => auth()->check() && app(IdleTimeout::class)->limitMinutes() !== null ? view('filament.idle-timeout')->render() : '')
            // Zwei Knöpfe (B-051 A1a, getrennt seit P6a.2a): „?“ für den Hilfe-Assistenten, nur wenn eingerichtet, eingeschaltet
            // und mit Recht; der Stern für „Assistent · Daten“ mit Recht in der aktuellen App.
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, static function (): string {
                $user = auth()->user();
                $user = $user instanceof User ? $user : null;
                $help = app(HelpAssistant::class)->availableFor($user);
                $data = app(DataAssistant::class)->availableFor($user);

                return $help || $data ? view('filament.help-assistant-button', ['help' => $help, 'data' => $data])->render() : '';
            })
            // Seiten aus Plugins: Hinweis „Plugin: …“ unter dem Titel (B-063).
            ->renderHook(PanelsRenderHook::PAGE_HEADER_HEADING_AFTER, fn (array $scopes): string => isset($scopes[0]) ? app(PluginOrigin::class)->badge((string) $scopes[0]) : '')
            // „Ansicht als Rolle“: Hinweisband mit „Beenden“ auf jeder Seite.
            ->renderHook(PanelsRenderHook::BODY_START, fn (): string => ($roles = app(RoleSimulation::class)->active()) === null ? '' : view('filament.role-simulation-banner', ['roles' => $roles, 'person' => app(RoleSimulation::class)->person()])->render())
            ->userMenuItems([
                Action::make('mySettings')
                    ->label(fn (): string => __('my_settings.title'))
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->url(fn (): string => MySettingsPage::getUrl()),
                // Eigene Arbeiten (Fundament 2, F3a); mit work.view_any dieselbe Seite im Reiter „Meine“.
                Action::make('myWork')
                    ->label(fn (): string => __('work.my_work'))
                    ->icon('heroicon-o-queue-list')
                    ->url(fn (): string => WorkItemResource::getUrl('index', ['tab' => ListWorkItems::MINE])),
                ChangePasswordAction::make(),
                Action::make('roleSimulation')
                    ->label(fn (): string => __('role_simulation.menu'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (): string => RoleSimulationPage::getUrl())
                    ->visible(fn (): bool => RoleSimulationPage::canAccess()),
            ])
            ->errorNotifications()
            ->registerErrorNotification(fn (): string => __('errors.titles.default'), fn (): string => __('errors.http.500'))
            ->registerErrorNotification(fn (): string => __('errors.titles.403'), fn (): string => __('errors.http.403'), 403)
            ->registerErrorNotification(fn (): string => __('errors.titles.404'), fn (): string => __('errors.http.404'), 404)
            ->registerErrorNotification(fn (): string => __('errors.titles.419'), fn (): string => __('errors.http.419'), 419)
            ->registerErrorNotification(fn (): string => __('errors.titles.429'), fn (): string => __('errors.http.429'), 429)
            ->registerErrorNotification(fn (): string => __('errors.titles.500'), fn (): string => __('errors.http.500'), 500)
            ->registerErrorNotification(fn (): string => __('errors.titles.503'), fn (): string => __('errors.http.503'), 503)
            // Einmal je Anfrage aufbauen: Filament ruft die Navigation mehrfach ab (u. a. nur um zu prüfen, ob es eine gibt),
            // und jeder Aufbau kostet Abfragen – bei einer entfernten Datenbank (Webspace) merklich (B-068).
            ->navigation(static fn (NavigationBuilder $builder): NavigationBuilder => MenuNavigationBuilder::cachedForRequest(
                $builder,
                ($user = auth()->user()) instanceof User ? $user : null,
            ))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            // Installierte Plugins (Composer-Pakete, siehe Entwicklerhandbuch).
            ->plugins(array_values(app(PluginRegistry::class)->all()))
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                SetLocale::class,
                // Abmelden nach Inaktivität (B-162). Livewire-Anfragen laufen über „web“ und haben sie dort.
                LogoutWhenIdle::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            // Auch für Livewire-Aktualisierungen: sonst gälten dort wieder die Super-Admin-Rechte.
            ->authMiddleware([SimulateRole::class], isPersistent: true);
    }
}
