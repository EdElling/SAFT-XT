<?php

declare(strict_types=1);

namespace App\Apps;

use App\DynamicData\DataPermissions;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\User;
use App\Plugins\PluginRegistry;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Was eine Person einer Rolle geben darf (B-187 A2, ARCHITECTURE Nr. 60, APP_ADMIN.md §6): keine Rechteausweitung über
 * die App hinaus. Die Grenze ist die App, nicht das einzelne Recht – wer Rollen der App X verwaltet, darf jedes Recht von
 * X vergeben, auch der eigenen Rolle.
 *
 * - Profil (Rolle ohne App): nur die zentrale Verwaltung (Recht über ein Profil), keine Datenrechte (Nr. 35).
 * - Rolle der App X: App-Rechte und persönliche Rechte, Rechte von Plugins der App X (von Plugins ohne App nur zentral,
 *   weil Plugins ihre Rechte plattformweit prüfen), Datenrechte auf Tabellen von X, auf freigegebene Tabellen anderer
 *   Apps nur „Anzeigen“, das Recht je Lauf (processes.run.<key>) nur für Läufe von X, das Startrecht je Gruppe
 *   (processes.group.<uuid>) nur für Gruppen von X. Nie Systemrechte – auch nicht
 *   zentral; sie wirken nur über ein Profil.
 *
 * Rollenformular, Prüfung beim Speichern und Kopieren nutzen diese Klasse; Entfernen ist immer erlaubt.
 */
final class GrantablePermissions
{
    /** Verwaltet die Person Rollen zentral (Recht über ein Profil, direkt oder Super-Admin)? */
    public static function isCentral(User $editor, string $action): bool
    {
        return AppPermissions::can($editor, "roles.{$action}", null);
    }

    /**
     * Die Rechte aus $permissions, die einer Rolle der App $appId (null: Profil) gegeben werden dürfen.
     *
     * @param  iterable<string>  $permissions
     * @return list<string>
     */
    public static function filter(iterable $permissions, ?int $appId, bool $central): array
    {
        $tables = null;
        $allowed = [];

        foreach ($permissions as $permission) {
            if (str_starts_with($permission, DataPermissions::PREFIX)) {
                $tables ??= CustomTable::query()->get(['name', 'app_id', 'is_shared'])->keyBy('name');
            }

            if (self::allows($permission, $appId, $central, $tables)) {
                $allowed[] = $permission;
            }
        }

        return $allowed;
    }

    /**
     * Neu hinzugefügte Rechte prüfen (Speichern der Rolle): Was die Rolle schon hat, bleibt unberührt; jedes neue Recht
     * muss vergebbar sein, sonst 403. Das Formular bietet nichts anderes an – ein manipulierter Zustand endet hier.
     *
     * @param  iterable<string>  $requested
     * @param  iterable<string>  $existing
     */
    public static function authorize(User $editor, ?int $appId, iterable $requested, iterable $existing, string $action): void
    {
        $added = array_values(array_diff([...$requested], [...$existing]));

        abort_unless(count(self::filter($added, $appId, self::isCentral($editor, $action))) === count($added), 403);
    }

    /** @param  Collection<string, CustomTable>|null  $tables */
    private static function allows(string $permission, ?int $appId, bool $central, ?Collection $tables): bool
    {
        if (str_starts_with($permission, DataPermissions::PREFIX)) {
            $table = $appId === null ? null : $tables?->get(Str::beforeLast(Str::after($permission, DataPermissions::PREFIX), '.'));

            return $table !== null && ($table->app_id === $appId
                || ($table->is_shared && $table->app_id !== null && str_ends_with($permission, '.view')));
        }

        if ($appId === null) {
            return $central;
        }

        if (($plugin = app(PluginRegistry::class)->forPermission($permission)) !== null) {
            $own = app(PluginApps::class)->appIdFor($plugin);

            return $own === $appId || ($own === null && $central);
        }

        // Recht je Lauf (B-142 P1a.2): nur für Läufe dieser App.
        if (str_starts_with($permission, ProcessDefinition::RUN_PERMISSION_PREFIX)) {
            $own = ProcessDefinition::query()->where('key', Str::after($permission, ProcessDefinition::RUN_PERMISSION_PREFIX))->value('app_id');

            return $own !== null && (int) $own === $appId;
        }

        // Startrecht je Gruppe (B-273 W4, Nr. 108): nur für Gruppen dieser App.
        if (str_starts_with($permission, ProcessGroup::START_PERMISSION_PREFIX)) {
            $own = ProcessGroup::query()->where('uuid', Str::after($permission, ProcessGroup::START_PERMISSION_PREFIX))->value('app_id');

            return $own !== null && (int) $own === $appId;
        }

        return in_array(PermissionScopes::of($permission), [PermissionScope::App, PermissionScope::Personal], true);
    }
}
