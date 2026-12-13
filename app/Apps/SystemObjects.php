<?php

declare(strict_types=1);

namespace App\Apps;

use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Models\User;
use App\Settings\AuthSettings;
use Database\Seeders\MenuSeeder;
use Throwable;

/**
 * Was zu keiner App gehört (B-107): Profile (Rollen ohne App, B-186) und Menüeinträge, die nur Seiten des Systems öffnen (Dashboard,
 * Dokumentation, Auswertungen, Automatisierung, Administration). Alles andere gehört zu genau einer App.
 */
final class SystemObjects
{
    /** @return list<string> Routen der System-Menüs */
    public static function routes(): array
    {
        $routes = ['filament.admin.pages.dashboard', MyTaskResource::INDEX_ROUTE, MenuSeeder::DOCUMENTATION_ROUTE, MenuSeeder::REPORTS_ROUTE];

        foreach (MenuSeeder::AUTOMATION_ENTRIES as $entry) {
            $routes[] = (string) $entry['route'];
        }

        foreach (MenuSeeder::ADMIN_SUBMENUS as $submenu) {
            foreach ($submenu['children'] as $entry) {
                $routes[] = (string) $entry['route'];
            }
        }

        return array_values(array_unique($routes));
    }

    public static function isSystemRoute(?string $route): bool
    {
        return $route !== null && $route !== '' && in_array($route, self::routes(), true);
    }

    /**
     * Namen der geschützten Rollen (B-186, Nr. 35): Super-Admin und die eingestellte Standardrolle. Sie lassen sich weder
     * löschen noch umbenennen. Ob eine Rolle zu keiner App gehört (Profil), entscheidet nicht der Name, sondern
     * `Role::isProfile()`.
     *
     * @return list<string>
     */
    public static function protectedRoles(): array
    {
        try {
            $configured = app(AuthSettings::class)->default_role;
        } catch (Throwable) {
            $configured = null;
        }

        return array_values(array_unique(array_filter([User::ROLE_SUPER_ADMIN, $configured])));
    }

    public static function isProtectedRole(?string $name): bool
    {
        return $name !== null && in_array($name, self::protectedRoles(), true);
    }
}
