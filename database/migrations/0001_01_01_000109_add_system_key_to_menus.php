<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Systemmenüs bekommen eine Kennung (menus.system_key, Architekturentscheidung Nr. 36, I18N.md 5.4/6.1); ihre Texte
 * stehen seitdem in lang/<sprache>/menus.php, gespeicherte Bezeichnungen überschreiben sie. Die bestehenden
 * Systemmenüs werden über ihre Route bzw. – ein letztes Mal – über ihre deutsche Bezeichnung zugeordnet. Gespeicherte
 * Texte entfallen je Sprache nur, wenn sie dem Literal gleichen, das die alten Migrationen und der MenuSeeder
 * geschrieben haben (TEXTS); abweichende Texte bleiben als eigene Bezeichnung. Die alten Migrationen bleiben
 * unverändert (Nr. 16) und schreiben bei migrate:fresh weiter ihre Texte, die hier wieder entfallen.
 */
return new class extends Migration
{
    /** @var array<string, string> Route => Kennung */
    private const array ROUTE_KEYS = [
        'filament.admin.pages.dashboard' => 'dashboard',
        'filament.admin.pages.documentation' => 'documentation',
        'filament.admin.resources.reports.index' => 'reports',
        'filament.admin.resources.users.index' => 'admin.access.users',
        'filament.admin.resources.roles.index' => 'admin.access.roles',
        'filament.admin.pages.auth-settings' => 'admin.access.authentication',
        'filament.admin.resources.identity-providers.index' => 'admin.access.identity_providers',
        'filament.admin.resources.table-designer.index' => 'admin.database.table_designer',
        'filament.admin.resources.report-links.index' => 'admin.database.report_links',
        'filament.admin.resources.database-connections.index' => 'admin.database.connections',
        'filament.admin.resources.table-connector.index' => 'admin.database.table_connector',
        'filament.admin.resources.apps.index' => 'admin.application.apps',
        'filament.admin.resources.menus.index' => 'admin.application.menus',
        'filament.admin.pages.app-settings' => 'admin.application.settings',
        'filament.admin.pages.document-settings' => 'admin.application.letterhead',
        'filament.admin.resources.document-templates.index' => 'admin.application.document_templates',
        'filament.admin.pages.plugins' => 'admin.application.plugins',
        'filament.admin.resources.scheduled-tasks.index' => 'admin.operations.tasks',
        'filament.admin.resources.work-items.index' => 'admin.operations.work',
        'filament.admin.resources.activity-log.index' => 'admin.operations.activity_log',
        'filament.admin.pages.system-log' => 'admin.operations.system_log',
        'filament.admin.pages.data-model' => 'data.model',
    ];

    /** @var array<string, string> deutsche Bezeichnung der Untermenüs der Administration => Kennung */
    private const array ADMIN_SUBMENU_KEYS = [
        'Benutzer und Zugriff' => 'admin.access',
        'Datenbank' => 'admin.database',
        'Anwendung' => 'admin.application',
        'Betrieb' => 'admin.operations',
    ];

    /**
     * Literale der alten Migrationen und des MenuSeeder je Kennung und Sprache.
     *
     * @var array<string, array<string, string>>
     */
    private const array TEXTS = [
        'dashboard' => ['de' => 'Dashboard', 'en' => 'Dashboard', 'fr' => 'Tableau de bord', 'it' => 'Dashboard'],
        'documentation' => ['de' => 'Dokumentation', 'en' => 'Documentation', 'fr' => 'Documentation', 'it' => 'Documentazione'],
        'reports' => ['de' => 'Auswertungen', 'en' => 'Reports', 'fr' => 'Rapports', 'it' => 'Report'],
        'admin' => ['de' => 'Administration', 'en' => 'Administration', 'fr' => 'Administration', 'it' => 'Amministrazione'],
        'admin.access' => ['de' => 'Benutzer und Zugriff', 'en' => 'Users and access', 'fr' => 'Utilisateurs et accès', 'it' => 'Utenti e accesso'],
        'admin.access.users' => ['de' => 'Benutzer', 'en' => 'Users', 'fr' => 'Utilisateurs', 'it' => 'Utenti'],
        'admin.access.roles' => ['de' => 'Rollen', 'en' => 'Roles', 'fr' => 'Rôles', 'it' => 'Ruoli'],
        'admin.access.authentication' => ['de' => 'Authentifizierung', 'en' => 'Authentication', 'fr' => 'Authentification', 'it' => 'Autenticazione'],
        'admin.access.identity_providers' => ['de' => 'Identity Provider', 'en' => 'Identity providers', 'fr' => 'Fournisseurs d’identité', 'it' => 'Provider di identità'],
        'admin.database' => ['de' => 'Datenbank', 'en' => 'Database', 'fr' => 'Base de données', 'it' => 'Database'],
        'admin.database.table_designer' => ['de' => 'Table-Designer', 'en' => 'Table designer', 'fr' => 'Concepteur de tables', 'it' => 'Designer di tabelle'],
        'admin.database.report_links' => ['de' => 'Tabellenverknüpfungen', 'en' => 'Table links', 'fr' => 'Liaisons de tables', 'it' => 'Collegamenti tra tabelle'],
        'admin.database.connections' => ['de' => 'Datenbankverbindungen', 'en' => 'Database connections', 'fr' => 'Connexions aux bases de données', 'it' => 'Connessioni ai database'],
        'admin.database.table_connector' => ['de' => 'Table-Connector', 'en' => 'Table connector', 'fr' => 'Connecteur de tables', 'it' => 'Connettore di tabelle'],
        'admin.application' => ['de' => 'Anwendung', 'en' => 'Application', 'fr' => 'Application', 'it' => 'Applicazione'],
        'admin.application.apps' => ['de' => 'Apps', 'en' => 'Apps', 'fr' => 'Apps', 'it' => 'App'],
        'admin.application.menus' => ['de' => 'Menüs', 'en' => 'Menus', 'fr' => 'Menus', 'it' => 'Menu'],
        'admin.application.settings' => ['de' => 'Globale Einstellungen', 'en' => 'Global settings', 'fr' => 'Paramètres globaux', 'it' => 'Impostazioni globali'],
        'admin.application.letterhead' => ['de' => 'Briefpapier', 'en' => 'Letterhead', 'fr' => 'Papier à lettres', 'it' => 'Carta intestata'],
        'admin.application.document_templates' => ['de' => 'Dokumentvorlagen', 'en' => 'Document templates', 'fr' => 'Modèles de documents', 'it' => 'Modelli di documenti'],
        'admin.application.plugins' => ['de' => 'Plugins', 'en' => 'Plugins', 'fr' => 'Plugins', 'it' => 'Plugin'],
        'admin.operations' => ['de' => 'Betrieb', 'en' => 'Operations', 'fr' => 'Exploitation', 'it' => 'Esercizio'],
        'admin.operations.tasks' => ['de' => 'Geplante Aufgaben', 'en' => 'Scheduled tasks', 'fr' => 'Tâches planifiées', 'it' => 'Attività pianificate'],
        'admin.operations.work' => ['de' => 'Arbeiten', 'en' => 'Jobs', 'fr' => 'Travaux', 'it' => 'Lavori'],
        'admin.operations.activity_log' => ['de' => 'Änderungsprotokoll', 'en' => 'Activity log', 'fr' => 'Journal des modifications', 'it' => 'Registro modifiche'],
        'admin.operations.system_log' => ['de' => 'Systemprotokoll', 'en' => 'System log', 'fr' => 'Journal système', 'it' => 'Registro di sistema'],
        'data' => ['de' => 'Daten', 'en' => 'Data', 'fr' => 'Données', 'it' => 'Dati'],
        'data.model' => ['de' => 'Datenmodell', 'en' => 'Data model', 'fr' => 'Modèle de données', 'it' => 'Modello dati'],
    ];

    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table): void {
            $table->string('system_key', 100)->nullable()->after('parent_id');
            // Nur system_key: Ein Index mit app_id voran ersetzt in MySQL den Index des Fremdschlüssels und liesse sich nicht mehr entfernen.
            $table->index('system_key');
        });

        Schema::table('menus', function (Blueprint $table): void {
            $table->json('label')->nullable()->change();
        });

        $menus = DB::table('menus')->get(['id', 'app_id', 'parent_id', 'label', 'route', 'url'])->keyBy('id');
        $keys = [];

        // Einträge mit Route: über die Route, in jeder App (Datenmodell).
        foreach ($menus as $menu) {
            if ($menu->route !== null && isset(self::ROUTE_KEYS[$menu->route])) {
                $keys[$menu->id] = self::ROUTE_KEYS[$menu->route];
            }
        }

        // Gruppen: ein letztes Mal über die deutsche Bezeichnung.
        foreach ($menus as $menu) {
            if ($menu->route !== null || $menu->url !== null || isset($keys[$menu->id])) {
                continue;
            }

            $german = (string) (self::labels($menu)['de'] ?? '');
            $parent = $menu->parent_id === null ? null : $menus->get($menu->parent_id);

            if ($menu->parent_id === null && $menu->app_id === null && $german === self::TEXTS['admin']['de']) {
                $keys[$menu->id] = 'admin';
            } elseif ($menu->parent_id === null && $german === self::TEXTS['data']['de']) {
                $keys[$menu->id] = 'data';
            } elseif ($parent !== null && $parent->parent_id === null && $menu->app_id !== null && $german === self::TEXTS['reports']['de']) {
                // Untergruppe „Auswertungen“ direkt unter der Wurzelgruppe einer App (App-Designer, Demos).
                $keys[$menu->id] = 'reports';
            }
        }

        foreach ($menus as $menu) {
            if ($menu->route !== null || $menu->url !== null || $menu->parent_id === null || isset($keys[$menu->id]) || $menu->app_id !== null) {
                continue;
            }

            $german = (string) (self::labels($menu)['de'] ?? '');

            if (($keys[$menu->parent_id] ?? null) === 'admin' && isset(self::ADMIN_SUBMENU_KEYS[$german])) {
                $keys[$menu->id] = self::ADMIN_SUBMENU_KEYS[$german];
            }
        }

        foreach ($keys as $id => $key) {
            $labels = self::labels($menus->get($id));

            foreach (self::TEXTS[$key] as $locale => $text) {
                if (($labels[$locale] ?? null) === $text) {
                    unset($labels[$locale]);
                }
            }

            DB::table('menus')->where('id', $id)->update([
                'system_key' => $key,
                'label' => $labels === [] ? null : json_encode($labels, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('menus')->whereNotNull('system_key')->get(['id', 'system_key', 'label']) as $menu) {
            $labels = [...self::TEXTS[$menu->system_key] ?? [], ...self::labels($menu)];

            if ($labels === []) {
                $labels = ['de' => (string) $menu->system_key];
            }

            DB::table('menus')->where('id', $menu->id)->update(['label' => json_encode($labels, JSON_UNESCAPED_UNICODE)]);
        }

        Schema::table('menus', function (Blueprint $table): void {
            $table->json('label')->nullable(false)->change();
        });

        Schema::table('menus', function (Blueprint $table): void {
            $table->dropIndex(['system_key']);
            $table->dropColumn('system_key');
        });
    }

    /** @return array<string, string> */
    private static function labels(object $menu): array
    {
        $labels = $menu->label === null ? [] : json_decode((string) $menu->label, true);

        return is_array($labels) ? array_filter($labels, 'is_string') : [];
    }
};
