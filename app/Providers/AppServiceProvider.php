<?php

declare(strict_types=1);

namespace App\Providers;

use App\Ai\Agent\AgentClient;
use App\Ai\Agent\AnthropicAgentClient;
use App\Ai\AnthropicChatClient;
use App\Ai\ChatClient;
use App\Apps\CurrentApp;
use App\Auth\RoleSimulation;
use App\Auth\Sso\Drivers\EntraDriver;
use App\Auth\Sso\Drivers\SamlDriver;
use App\Auth\Sso\IdentityProviderType;
use App\Auth\Sso\PendingSsoLogout;
use App\Auth\Sso\SsoDriverRegistry;
use App\Database\Migrations\NumberedMigrationCreator;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\History\LoggedChanges;
use App\DynamicData\RowAccess\ChangeableRecords;
use App\DynamicData\RowAccess\RowAccess;
use App\DynamicData\UserNames;
use App\Filament\Pages\DataModelPage;
use App\Http\Responses\LogoutResponse;
use App\Models\Activity as AppActivity;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DatabaseConnection;
use App\Models\IdentityProvider;
use App\Models\Menu;
use App\Models\ReportLink;
use App\Models\Role;
use App\Models\ScheduledTask;
use App\Models\SocialAccount;
use App\Models\User;
use App\Models\WorkItem;
use App\Plugins\PluginDependencies;
use App\Plugins\PluginListenerScope;
use App\Plugins\PluginPermissions;
use App\Plugins\PluginRegistry;
use App\Plugins\PluginStates;
use App\Policies\ActivityPolicy;
use App\Policies\CustomFieldPolicy;
use App\Policies\CustomTablePolicy;
use App\Policies\DatabaseConnectionPolicy;
use App\Policies\IdentityProviderPolicy;
use App\Policies\MenuPolicy;
use App\Policies\ReportLinkPolicy;
use App\Policies\RolePolicy;
use App\Policies\ScheduledTaskPolicy;
use App\Policies\SocialAccountPolicy;
use App\Policies\UserPolicy;
use App\Policies\WorkItemPolicy;
use App\Processes\ApprovalTriggers;
use App\Processes\ApprovalWatch;
use App\Processes\HumanTasks;
use App\Processes\ProcessGroupKeys;
use App\Processes\ProcessTriggers;
use App\Processes\ProcessWaits;
use App\Processes\References\ProcessReferences;
use App\Processes\Rules\PersonalRuleNotifier;
use App\Processes\Rules\RuleChain;
use App\Processes\Rules\RuleLog;
use App\Processes\Rules\RuleRegistry;
use App\Processes\Rules\RuleTrace;
use App\Processes\StartableDefinitions;
use App\Processes\TableDefinitions;
use App\Reports\Assistant\AnthropicAssistantClient;
use App\Reports\Assistant\AssistantClient;
use App\Support\AppLocale;
use App\Support\LocaleSettings;
use App\Tasks\TaskRegistry;
use App\Work\WorkFinished;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Schemas\Schema;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Filament\Tables\Table;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\LaravelSettings\Support\SettingsCacheFactory;
use Spatie\Translatable\Facades\Translatable;

use function Livewire\on;

class AppServiceProvider extends ServiceProvider
{
    /** Mindestlänge neuer Passwörter (Password::defaults()). */
    public const int PASSWORD_MIN_LENGTH = 12;

    public function register(): void
    {
        // Migrationen fortlaufend nummerieren statt datieren (Fundament 2, F0).
        $this->app->extend('migration.creator', static fn ($creator, $app): NumberedMigrationCreator => new NumberedMigrationCreator($app['files'], $app->basePath('stubs')));

        // pdo_sqlsrv übernimmt beim Laden die Locale des Systems (setlocale(LC_ALL, "")). Meldungen von
        // Datenbankbibliotheken (z. B. libpq, ausgewertet im ConnectionTester) und Zahlenformate
        // bleiben neutral; LC_CTYPE (UTF-8) braucht der SQL-Server-Treiber und bleibt.
        setlocale(LC_MESSAGES, 'C');
        setlocale(LC_NUMERIC, 'C');

        // SSO-Treiber je IdP-Typ.
        $this->app->singleton(SsoDriverRegistry::class, function ($app): SsoDriverRegistry {
            $registry = new SsoDriverRegistry($app);
            $registry->register(IdentityProviderType::Entra, EntraDriver::class);
            $registry->register(IdentityProviderType::Saml, SamlDriver::class);

            return $registry;
        });

        $this->app->scoped(PendingSsoLogout::class);
        $this->app->scoped(TaskRegistry::class);
        $this->app->bind(AssistantClient::class, AnthropicAssistantClient::class);
        // Hilfe-Assistent: heute Claude; ein lokal betriebenes Modell bekäme hier eine eigene Umsetzung.
        $this->app->bind(ChatClient::class, AnthropicChatClient::class);
        $this->app->bind(AgentClient::class, AnthropicAgentClient::class);
        $this->app->scoped(RoleSimulation::class);
        $this->app->scoped(CustomTableLookup::class);
        // Zeilenrechte (B-020): Einschränkungen je Person, simulierten Rollen und App, eine Abfrage je Schlüssel.
        $this->app->scoped(RowAccess::class);
        // Knöpfe je Zeile (B-020 Z3b): änderbare Datensätze einer Seite, eine Abfrage je Seite.
        $this->app->scoped(ChangeableRecords::class);
        // Namen für die Systemspalten angelegt/geändert von (B-159), einmal je Anfrage.
        $this->app->scoped(UserNames::class);
        // Lesbarer Verlauf (B-174): verknüpfte Datensätze einmal je Anzeige nachgeschlagen.
        $this->app->scoped(LoggedChanges::class);
        // Je Request einmal ermittelt (B-150): Navigation, Menüs und Tabellen fragen die aktuelle App vielfach ab.
        $this->app->scoped(CurrentApp::class);
        // Regeln (B-142 P2.1): je Anfrage bzw. Arbeit einmal gelesen; ihr Protokoll wartet bis nach der Transaktion.
        $this->app->scoped(RuleRegistry::class);
        // Regeln und Prozesse je Tabelle in einer Abfrage (B-272 W1, Abfragebudget).
        $this->app->scoped(TableDefinitions::class);
        $this->app->scoped(RuleLog::class);
        $this->app->scoped(RuleChain::class);
        // Persönliche Regeln (B-142 P2.4): Zähler der Meldungen je Regel und Anfrage bzw. Arbeit.
        $this->app->scoped(PersonalRuleNotifier::class);
        $this->app->scoped(RuleTrace::class);
        // Sofortige Prüfung der Freigabe (B-225): betroffene Personen und Apps je Anfrage bzw. Arbeit, geprüft danach.
        $this->app->scoped(ApprovalWatch::class);
        // Verweise der Prüfer (B-142 P5.2, Nr. 98): ein Sammler, an den ProcessExpressions und RuleExpressions melden.
        $this->app->scoped(ProcessReferences::class);
        // Prozesse mit Datensatz (B-142 P3.2): Auslöser je Tabelle, Starttiefe und Abonnements je Anfrage bzw. Arbeit.
        $this->app->scoped(ProcessTriggers::class);
        $this->app->scoped(ProcessWaits::class);
        $this->app->scoped(StartableDefinitions::class);
        $this->app->scoped(ProcessGroupKeys::class);
        // Sichtbare Aufgaben je Person einmal je Request (Liste, Widget; B-142 P3.3).
        $this->app->scoped(HumanTasks::class);
        // Plugins melden sich in ihren ServiceProvidern an (die vor diesem laufen, daher singletonIf).
        $this->app->singletonIf(PluginRegistry::class);
        $this->app->singleton(PluginDependencies::class);
        $this->app->scoped(PluginStates::class);
        // Welches Plugin gerade einen Listener ausführt; Hinweis bei gefiltertem Lesen einmal je Request (B-020 Z2c-i).
        $this->app->scoped(PluginListenerScope::class);
        // Aktive Sprachen, Vorgabe und Dokument-Region einmal je Request bzw. Arbeitsschritt (Nr. 36).
        $this->app->scoped(LocaleSettings::class);
    }

    public function boot(): void
    {
        // In Produktion keine zerstörerischen Befehle (migrate:fresh/refresh/reset, db:wipe).
        DB::prohibitDestructiveCommands($this->app->isProduction());

        // Livewire nimmt Uploads sonst nur bis 12 MB an – unabhängig von der Höchstgrösse eines Dateifelds (B-021).
        // Obergrenze wie im Table-Designer; die Grösse je Feld prüft das Formular.
        if (config('livewire.temporary_file_upload.rules') === null) {
            config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.((int) config('dynamic_data.files.limit_max_mb', 200) * 1024)]]);
        }

        // Passwörter: mindestens 12 Zeichen und – wenn eingeschaltet – nicht aus einem bekannten Datenleck. Gilt überall,
        // wo Password::defaults() greift: Benutzerformular, Passwort ändern, Passwort zurücksetzen, ADMIN_PASSWORD.
        Password::defaults(static function (): Password {
            $rule = Password::min(self::PASSWORD_MIN_LENGTH)->max(255);

            return config('saft.password_check_leaked') ? $rule->uncompromised() : $rule;
        });

        // Abhängigkeiten der Plugins neu prüfen, sobald sich Tabellen oder Felder ändern.
        foreach ([CustomTable::class, CustomField::class] as $model) {
            foreach (['saved', 'deleted'] as $event) {
                Event::listen("eloquent.{$event}: {$model}", static fn () => app(PluginDependencies::class)->flush());
            }
        }

        // Änderungen an Rollen, Rechten, Konten, Apps und am Datenmodell prüfen die Freigaben von Läufen und Regeln (B-225).
        ApprovalTriggers::register();

        // Endet eine Arbeit, läuft ein Prozess weiter, der auf sie wartet (B-142 P4.3, Nr. 93).
        Event::listen(WorkFinished::class, static fn (WorkFinished $event) => app(ProcessWaits::class)->workEnded($event->item));

        // Gespeicherte Sprach-Einstellungen gelten sofort, auch im selben Request (Tests, Einstellungsseite).
        Event::listen(SettingsSaved::class, static fn () => AppLocale::refresh());

        // Rechte neuer Plugins nach jedem „migrate“ anlegen. Die Einstellungen im Cache verwerfen: Settings-Migrationen
        // schreiben am Cache vorbei, ein Objekt der alten Version kennt neue Felder nicht (B-191).
        Event::listen(MigrationsEnded::class, static function (MigrationsEnded $event): void {
            if ($event->method === 'up') {
                app(PluginPermissions::class)->sync();
            }

            foreach (app(SettingsCacheFactory::class)->all() as $settingsCache) {
                if ($settingsCache->isEnabled()) {
                    $settingsCache->clear();
                }
            }
        });

        // Seiten, Ressourcen und Kacheln ausgeschalteter Plugins: „nicht gefunden“, auch bei direktem Aufruf der
        // Adresse oder einer Livewire-Anfrage einer noch offenen Seite.
        $blockDisabledPlugin = static function (object $component): void {
            abort_if(app(PluginStates::class)->blocks($component::class), 404);
        };
        on('mount', $blockDisabledPlugin);
        on('hydrate', $blockDisabledPlugin);

        // In boot(), damit Filaments eigene Bindung sicher überschrieben wird.
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);

        // Mermaid für die Seite „Datenmodell“: mitgeliefert (kein CDN), nur dort geladen.
        FilamentAsset::register([
            Js::make(DataModelPage::ASSET, resource_path('js/vendor/mermaid.min.js'))->loadedOnRequest(),
        ]);

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        // Beide Klassen: Abfragen über das Paket liefern Spatie-, über die App App-Instanzen.
        Gate::policy(Activity::class, ActivityPolicy::class);
        Gate::policy(AppActivity::class, ActivityPolicy::class);
        Gate::policy(IdentityProvider::class, IdentityProviderPolicy::class);
        Gate::policy(SocialAccount::class, SocialAccountPolicy::class);
        Gate::policy(CustomTable::class, CustomTablePolicy::class);
        Gate::policy(CustomField::class, CustomFieldPolicy::class);
        Gate::policy(DatabaseConnection::class, DatabaseConnectionPolicy::class);
        Gate::policy(WorkItem::class, WorkItemPolicy::class);
        Gate::policy(ReportLink::class, ReportLinkPolicy::class);
        Gate::policy(ScheduledTask::class, ScheduledTaskPolicy::class);

        // Super-Admins erhalten alles, was nicht explizit verboten ist. "after" statt
        // "before", damit harte Policy-Verbote (z. B. Super-Admin-Rolle löschen) greifen.
        Gate::after(static fn (mixed $user, string $ability, ?bool $result): ?bool => $result
            ?? ($user instanceof User && $user->isSuperAdmin() ? true : null));

        // Filaments Vorgabe ist unabhängig von der Sprache englisch (z. B. "Feb 1, 2026").
        Table::configureUsing(self::useLocaleDateFormats(...));

        // Filter, Suche und Sortierung bleiben für die Dauer der Sitzung erhalten (z. B. nach
        // „Bearbeiten“ und zurück). Dauerhaft je Person: Spaltenauswahl (RemembersTableColumns) und – in den
        // Datenansichten – Filter, Suche, Sortierung und Zeilen pro Seite (RemembersTableState).
        Table::configureUsing(static function (Table $table): void {
            $table->persistFiltersInSession()
                ->persistSearchInSession()
                ->persistColumnSearchesInSession()
                ->persistSortInSession();
        });
        Schema::configureUsing(self::useLocaleDateFormats(...));

        // Rückfall für Models mit HasTranslations ohne HasTranslatedAttributes; die eigenen Models nehmen die Kette
        // (HasTranslatedAttributes::normalizeLocale). Läuft beim Boot ohne Datenbank, darum der Startwert statt AppLocale::default().
        Translatable::fallback(fallbackLocale: (string) config('locales.default'), fallbackAny: true);

        self::confirmWithYesAndNo();

        LanguageSwitch::configureUsing(static function (LanguageSwitch $switch): void {
            $switch
                ->locales(AppLocale::active())
                ->labels(AppLocale::activeLabels())
                ->visible(outsidePanels: true)
                ->outsidePanelRoutes(['auth.login', 'auth.password-reset.request', 'auth.password-reset.reset']);
        });
    }

    /**
     * Rückfragen sind Ja/Nein-Fragen (Nr. 68): Jede Aktion mit requiresConfirmation() bekommt die Knöpfe „Ja“ und „Nein“,
     * auch in Plugins. Dialoge mit Eingabe behalten „Abbrechen“ und einen Knopf, der die Tat nennt.
     */
    private static function confirmWithYesAndNo(): void
    {
        $yes = static fn (Action $action): ?string => $action->isConfirmationRequired() ? __('common.yes') : null;
        $no = static fn (Action $action): ?string => $action->isConfirmationRequired() ? __('common.no') : null;

        Action::configureUsing(static function (Action $action) use ($yes, $no): void {
            $action->modalSubmitActionLabel($yes)->modalCancelActionLabel($no);
        });

        // Diese Klassen setzen ihren Knopf („Löschen“ …) in setUp(), also nach der Vorgabe für Action.
        foreach ([
            DeleteAction::class, DeleteBulkAction::class, ForceDeleteAction::class, ForceDeleteBulkAction::class,
            RestoreAction::class, RestoreBulkAction::class, DetachAction::class, DetachBulkAction::class,
            DissociateAction::class, DissociateBulkAction::class,
        ] as $class) {
            $class::configureUsing(static function (Action $action) use ($yes): void {
                $action->modalSubmitActionLabel($yes);
            });
        }
    }

    private static function useLocaleDateFormats(Table|Schema $component): void
    {
        $component
            ->defaultDateDisplayFormat(AppLocale::setting('date'))
            ->defaultDateTimeDisplayFormat(AppLocale::setting('datetime'))
            ->defaultTimeDisplayFormat(AppLocale::setting('time'))
            // Zahlen nach dem Zahlenformat der Person (Meine Einstellungen), z. B. de_CH: 1'234.50.
            ->defaultNumberLocale(static fn (): string => AppLocale::numberLocale());
    }
}
