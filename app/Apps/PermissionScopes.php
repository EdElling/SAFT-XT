<?php

declare(strict_types=1);

namespace App\Apps;

use App\DynamicData\DataPermissions;
use App\Plugins\PluginRegistry;

/**
 * Die eine Zuordnung der Rechte zu ihrer Klasse (B-187 A1, ARCHITECTURE Nr. 60, APP_ADMIN.md §4). Sie dient den
 * Prüfungen, dem Rollenformular, der Migration, dem Installer und dem Architekturtest. Ein Eintrag mit Punkt am Ende
 * steht für alle Rechte des Bereichs (`custom_tables.` = `custom_tables.*`). Ein neues Recht ohne Zuordnung lässt
 * PermissionScopesTest fehlschlagen. Datenrechte (`data.<tabelle>.*`) und Rechte von Plugins sind App-Rechte.
 */
final class PermissionScopes
{
    /** App-Rechte: in einer Rolle mit App nur für Objekte dieser App, in einem Profil überall. */
    public const array APP = [
        'custom_tables.',
        'table_connector.',
        'menus.',
        'roles.',
        'reports.',
        'report_links.',
        'documents.',
        'mail.',
        'tasks.',
        'work.view_any',
        'work.cancel_any',
        'work.details',
        'apps.view',
        'apps.manage',
        'apps.export',
        'apps.upgrade',
        'apps.backup',
        'processes.',
        'assistant.',
    ];

    /** Systemrechte: betreffen die Installation und wirken nur über ein Profil. */
    public const array SYSTEM = [
        'users.',
        'identity_providers.',
        'settings.auth.',
        'settings.app.',
        'database_connections.',
        'plugins.',
        'apps.install',
        'apps.design',
        'system_log.view',
        'activity_log.view',
        'widgets.idp_status',
        'widgets.login_activity',
        'widgets.users_overview',
        'widgets.recent_changes',
        'widgets.tasks',
    ];

    /** Persönliche Rechte: gelten für die Person, gleich ob über Rolle oder Profil. */
    public const array PERSONAL = [
        'widgets.last_login',
        'widgets.my_logins',
        'widgets.my_changes',
        'widgets.my_tasks',
        'widgets.account_changes',
        'widgets.reports',
        'help.assistant',
    ];

    /** Klasse eines Rechts; null, wenn es nicht zugeordnet ist (dann schlägt PermissionScopesTest fehl). */
    public static function of(string $permission): ?PermissionScope
    {
        return match (true) {
            str_starts_with($permission, DataPermissions::PREFIX), self::matches($permission, self::APP) => PermissionScope::App,
            self::matches($permission, self::SYSTEM) => PermissionScope::System,
            self::matches($permission, self::PERSONAL) => PermissionScope::Personal,
            app(PluginRegistry::class)->forPermission($permission) !== null => PermissionScope::App,
            default => null,
        };
    }

    public static function isApp(string $permission): bool
    {
        return self::of($permission) === PermissionScope::App;
    }

    public static function isSystem(string $permission): bool
    {
        return self::of($permission) === PermissionScope::System;
    }

    /**
     * Systemrechte abtrennen (B-187 A2): eine Rolle mit App enthält keine; Installer und Aktualisieren verwerfen sie.
     *
     * @param  iterable<string>  $permissions
     * @return array{0: list<string>, 1: list<string>} [übrige Rechte, Systemrechte]
     */
    public static function splitSystem(iterable $permissions): array
    {
        $kept = [];
        $system = [];

        foreach ($permissions as $permission) {
            if (self::isSystem((string) $permission)) {
                $system[] = (string) $permission;
            } else {
                $kept[] = (string) $permission;
            }
        }

        return [$kept, $system];
    }

    /** @param list<string> $entries */
    private static function matches(string $permission, array $entries): bool
    {
        foreach ($entries as $entry) {
            if (str_ends_with($entry, '.') ? str_starts_with($permission, $entry) : $permission === $entry) {
                return true;
            }
        }

        return false;
    }
}
