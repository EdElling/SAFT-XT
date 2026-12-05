<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/**
 * B-187 A1 (ARCHITECTURE Nr. 60, APP_ADMIN.md §9): Systemrechte wirken nur über ein Profil. Enthält eine Rolle mit App
 * Systemrechte, entsteht je Rolle ein Profil `<rolle>-system` mit diesen Rechten, denselben Mitgliedern und denselben
 * SSO-Zuordnungen; die Rolle verliert die Systemrechte. Für die Personen ändert sich nichts.
 *
 * App-Rechte in Rollen mit App gelten ab jetzt nur noch in deren App. Gibt es mehrere Apps, ist das eine Einengung: Die
 * betroffenen Rollen stehen im Systemprotokoll.
 *
 * Die Liste der Systemrechte steht hier fest (wie PermissionScopes::SYSTEM am 05.12.2026), damit die Migration auch
 * nach späteren Änderungen dasselbe tut (Nr. 16). Ohne Rückweg: Die Aufteilung ist gleichwertig, ein Zusammenführen
 * könnte inzwischen geänderte Profile treffen.
 */
return new class extends Migration
{
    /** Systemrechte; ein Eintrag mit Punkt am Ende steht für alle Rechte des Bereichs. */
    private const array SYSTEM = [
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

    /** App-Rechte, deren Reichweite sich bei mehreren Apps einengt (nur für den Hinweis im Systemprotokoll). */
    private const array APP = [
        'custom_tables.', 'table_connector.', 'menus.', 'roles.', 'reports.', 'report_links.', 'documents.', 'tasks.',
        'work.view_any', 'work.cancel_any', 'work.details', 'apps.view', 'apps.manage', 'apps.export', 'apps.upgrade', 'apps.backup',
    ];

    public function up(): void
    {
        $permissions = DB::table('permissions')->get(['id', 'name']);
        $system = $permissions->filter(fn (object $p): bool => $this->matches((string) $p->name, self::SYSTEM))->pluck('id')->all();
        $app = $permissions->filter(fn (object $p): bool => $this->matches((string) $p->name, self::APP))->pluck('id')->all();
        $narrowed = [];

        foreach (DB::table('roles')->whereNotNull('app_id')->orderBy('id')->get(['id', 'name', 'guard_name']) as $role) {
            $rights = DB::table('role_has_permissions')->where('role_id', $role->id)->whereIn('permission_id', $system)->pluck('permission_id')->all();

            if ($rights !== []) {
                $this->split($role, $rights);
            }

            if (DB::table('role_has_permissions')->where('role_id', $role->id)->whereIn('permission_id', $app)->exists()) {
                $narrowed[] = (string) $role->name;
            }
        }

        if ($narrowed !== [] && DB::table('apps')->count() > 1) {
            Log::warning('B-187: Verwaltungsrechte dieser Rollen gelten nur noch in ihrer App (Release-Notes 0.15.0). Wer die bisherige Reichweite braucht, kopiert die Rolle als Profil.', ['rollen' => $narrowed]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Ohne Rückweg, siehe oben.
    }

    /** @param  list<int|string>  $rights */
    private function split(object $role, array $rights): void
    {
        $name = $this->freeName($role->name.'-system', (string) $role->guard_name);
        $now = now();
        $profile = DB::table('roles')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'app_id' => null,
            'name' => $name,
            'guard_name' => $role->guard_name,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('role_has_permissions')->insert(array_map(static fn (int|string $id): array => ['permission_id' => $id, 'role_id' => $profile], $rights));

        foreach (DB::table('model_has_roles')->where('role_id', $role->id)->get(['model_type', 'model_id']) as $member) {
            DB::table('model_has_roles')->insert(['role_id' => $profile, 'model_type' => $member->model_type, 'model_id' => $member->model_id]);
        }

        foreach (DB::table('identity_provider_role_mappings')->where('role_id', $role->id)->get(['identity_provider_id', 'external_value']) as $mapping) {
            DB::table('identity_provider_role_mappings')->insert([
                'identity_provider_id' => $mapping->identity_provider_id,
                'external_value' => $mapping->external_value,
                'role_id' => $profile,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('role_has_permissions')->where('role_id', $role->id)->whereIn('permission_id', $rights)->delete();
        Log::info("B-187: Systemrechte der Rolle „{$role->name}“ in das Profil „{$name}“ verschoben (dieselben Mitglieder).", ['rechte' => count($rights)]);
    }

    private function freeName(string $base, string $guard): string
    {
        $name = $base;

        for ($i = 2; DB::table('roles')->where('name', $name)->where('guard_name', $guard)->exists(); $i++) {
            $name = "{$base}-{$i}";
        }

        return $name;
    }

    /** @param  list<string>  $entries */
    private function matches(string $permission, array $entries): bool
    {
        foreach ($entries as $entry) {
            if (str_ends_with($entry, '.') ? str_starts_with($permission, $entry) : $permission === $entry) {
                return true;
            }
        }

        return false;
    }
};
