<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;

/**
 * Rollen mit Zeilenrechten für Sicherheitstests (B-020 Z2c, ROW_ACCESS.md §7): Einschränkungen als Formeltext, über
 * RowFilterAnalyzer::compile() gespeichert wie später aus dem Rollenformular (Z2d).
 */
trait RestrictsRows
{
    /**
     * @param  array<string, string>  $restrictions  Tabelle => Einschränkung *sehen* als Formel
     * @param  array<string, list<string>>  $dataActions  Tabelle => Datenrechte (view, create, update, …)
     * @param  list<string>  $permissions  weitere Rechte
     */
    protected function restrictedRole(string $name, array $restrictions, array $dataActions, array $permissions = []): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
        $granted = $permissions;

        foreach ($dataActions as $table => $actions) {
            foreach ($actions as $action) {
                $granted[] = DataPermissions::name($table, $action);
            }
        }

        $role->givePermissionTo($granted);

        foreach ($restrictions as $table => $formula) {
            $custom = app(CustomTableLookup::class)->byName($table);
            RowRestriction::query()->create([
                'role_id' => $role->id,
                'custom_table_id' => $custom->id,
                'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $custom),
            ]);
        }

        return $role;
    }

    /**
     * Einschränkung *ändern* (B-020 Z3b) an die Rolle hängen, neben eine vorhandene Einschränkung *sehen*.
     *
     * @param  array<string, string>  $restrictions  Tabelle => Einschränkung *ändern* als Formel
     */
    protected function restrictChanges(Role $role, array $restrictions): Role
    {
        foreach ($restrictions as $table => $formula) {
            $custom = app(CustomTableLookup::class)->byName($table);
            RowRestriction::query()->updateOrCreate(
                ['role_id' => $role->id, 'custom_table_id' => $custom->id],
                ['change_filter' => app(RowFilterAnalyzer::class)->compile($formula, $custom)],
            );
        }

        return $role;
    }

    /** Person mit diesen Rollen anmelden. */
    protected function actingAsRestricted(Role ...$roles): User
    {
        $user = User::factory()->create();
        $user->assignRole($roles);
        $this->actingAs($user);

        return $user;
    }
}
