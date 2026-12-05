<?php

declare(strict_types=1);

namespace App\Models;

use App\Apps\GrantablePermissions;
use App\Apps\PermissionScopes;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowAccess;
use App\Exceptions\BusinessRuleException;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Settings\AuthSettings;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Paket-Model (kein reliese-Base): erweitert Spatie um die zentrale Audit-Pflicht
 * und schützt systemrelevante Rollen.
 *
 * @property int|null $app_id leer bei einem Profil (B-186)
 * @property-read App|null $app
 */
class Role extends SpatieRole
{
    use BelongsToApp;
    use HasAuditLog;
    use HasStableKey;

    /** Explizit, da logFillable() sonst bei $guarded = [] nichts protokolliert. */
    protected $fillable = ['name', 'guard_name', 'uuid', 'app_id'];

    protected $casts = ['app_id' => 'int'];

    /**
     * Kopie als Vorlage für eine neue Rolle (B-107): Funktionsrechte, Datenrechte und Einschränkungen der Zeilenrechte auf
     * Tabellen der Ziel-App und ausgeblendete Menüeinträge – ohne Mitglieder. Ohne Ziel-App entsteht ein Profil (B-186):
     * nur die Funktionsrechte.
     */
    public function copyAs(string $name, ?int $appId, bool $central = true): self
    {
        $tables = $appId === null ? [] : CustomTable::query()->where('app_id', $appId)->pluck('name')->all();
        // Funktionsrechte nur, soweit sie in die Ziel-App gehören (B-187 A2): keine Systemrechte in einer Rolle mit App,
        // keine Rechte von Plugins anderer Apps, von Plugins ohne App nur bei zentraler Verwaltung.
        $general = GrantablePermissions::filter(
            $this->permissions->pluck('name')->reject(static fn (string $name): bool => str_starts_with($name, DataPermissions::PREFIX)),
            $appId,
            $central,
        );
        $permissions = $this->permissions->filter(static function ($permission) use ($tables, $general): bool {
            if (! str_starts_with($permission->name, DataPermissions::PREFIX)) {
                return in_array($permission->name, $general, true);
            }

            $table = explode('.', substr($permission->name, strlen(DataPermissions::PREFIX)))[0];

            return in_array($table, $tables, true);
        });

        $copy = self::query()->create(['name' => $name, 'guard_name' => $this->guard_name, 'app_id' => $appId]);
        $copy->syncPermissions($permissions);
        $copy->hiddenMenus()->sync($appId === null ? [] : $this->hiddenMenus()->pluck('menus.id')->all());

        // Einschränkungen der Zeilenrechte (B-020 Z2d) für Tabellen der Ziel-App, wie die Datenrechte.
        foreach ($this->rowRestrictions()->with('custom_table')->get() as $restriction) {
            if ($restriction->custom_table !== null && in_array($restriction->custom_table->name, $tables, true)) {
                $copy->rowRestrictions()->create(['custom_table_id' => $restriction->custom_table_id, 'view_filter' => $restriction->view_filter, 'change_filter' => $restriction->change_filter]);
            }
        }

        return $copy;
    }

    /**
     * Rolle ohne App (B-186, Nr. 35): gilt in allen Apps und enthält nur app-übergreifende Rechte – keine Datenrechte,
     * keine Einschränkungen der Zeilenrechte, keine ausgeblendeten Menüeinträge.
     */
    public function isProfile(): bool
    {
        return $this->app_id === null;
    }

    /** Name mit App für Auswahlen (B-186), z. B. „lagerist (Lager)“ oder „benutzer (System)“. */
    public function labelWithApp(): string
    {
        $app = $this->app;

        return $this->name.' ('.($app instanceof App ? $app->displayName() : __('apps.system')).')';
    }

    /**
     * Rollen gegliedert (B-220): „Profile“ (Schlüssel `profiles`, nach Namen) und „Rollen“ (Schlüssel `roles`, Rollen mit
     * App, nach App-Name und Rollenname). Leere Gruppen entfallen.
     *
     * @param  iterable<self>  $roles
     * @return list<array{key: string, label: string, roles: list<self>}>
     */
    public static function groups(iterable $roles): array
    {
        $collator = new \Collator(app()->getLocale());
        $roles = (new EloquentCollection(collect($roles)->all()))->loadMissing('app');
        $profiles = $roles->filter(static fn (self $role): bool => $role->isProfile())->values()->all();
        $appRoles = $roles->reject(static fn (self $role): bool => $role->isProfile())->values()->all();
        usort($profiles, static fn (self $a, self $b): int => (int) $collator->compare((string) $a->name, (string) $b->name));
        usort($appRoles, static fn (self $a, self $b): int => (int) $collator->compare((string) $a->app?->displayName(), (string) $b->app?->displayName())
            ?: (int) $collator->compare((string) $a->name, (string) $b->name));

        return array_values(array_filter([
            ['key' => 'profiles', 'label' => __('roles.profiles.plural'), 'roles' => $profiles],
            ['key' => 'roles', 'label' => __('roles.plural'), 'roles' => $appRoles],
        ], static fn (array $group): bool => $group['roles'] !== []));
    }

    /** Beschriftung in gegliederten Auswahlen: Profil mit Namen, Rolle mit App in Klammern („lagerist (Lager)“). */
    public function choiceLabel(): string
    {
        return $this->isProfile() ? (string) $this->name : $this->labelWithApp();
    }

    /**
     * Gegliederte Auswahl für Select-Felder (optgroups): Gruppe => [Schlüssel => Beschriftung], Schlüssel Name oder ID.
     *
     * @param  iterable<self>  $roles
     * @return array<string, array<int|string, string>>
     */
    public static function groupedOptions(iterable $roles, string $key = 'name'): array
    {
        $options = [];

        foreach (self::groups($roles) as $group) {
            foreach ($group['roles'] as $role) {
                $options[$group['label']][$key === 'name' ? (string) $role->name : (int) $role->getKey()] = $role->choiceLabel();
            }
        }

        return $options;
    }

    /**
     * Gegliederte Auswahl aller Rollen ausser dem Super-Admin (Standardrolle, SSO-Zuordnung).
     *
     * @return array<string, array<int|string, string>>
     */
    public static function groupedChoices(string $key = 'name'): array
    {
        return self::groupedOptions(self::query()->where('guard_name', 'web')->where('name', '!=', User::ROLE_SUPER_ADMIN)->get(), $key);
    }

    /**
     * Rollen gegliedert als Text, z. B. „Profile: benutzer · Rollen: lagerist (Lager)“.
     *
     * @param  iterable<self>  $roles
     */
    public static function groupedText(iterable $roles): string
    {
        return implode(' · ', array_map(
            static fn (array $group): string => $group['label'].': '.implode(', ', array_map(static fn (self $role): string => $role->choiceLabel(), $group['roles'])),
            self::groups($roles),
        ));
    }

    /**
     * Entfernt, was ein Profil nicht haben darf (B-186): Datenrechte, Einschränkungen der Zeilenrechte und ausgeblendete
     * Menüeinträge. Sonst gälten Datenrechte, die für eine App vergeben wurden, in allen Apps. Ohne Wirkung bei einer
     * Rolle mit App und beim Super-Admin.
     */
    public function removeAppRightsFromProfile(): void
    {
        if (! $this->isProfile() || $this->name === User::ROLE_SUPER_ADMIN) {
            return;
        }

        $data = $this->permissions()->where('name', 'like', DataPermissions::PREFIX.'%')->pluck('name')->all();

        if ($data !== []) {
            $this->revokePermissionTo($data);
        }

        // Einzeln löschen, damit das Protokoll jede Einschränkung sieht.
        $this->rowRestrictions()->get()->each->delete();
        $this->hiddenMenus()->detach();
        app(RowAccess::class)->flush();
    }

    /**
     * Systemrechte einer Rolle mit App (B-187 A2, Nr. 60) – Spiegelbild zu removeAppRightsFromProfile(): Sie wirken nur
     * über ein Profil. Ohne Wirkung bei einem Profil und beim Super-Admin.
     */
    public function removeSystemRightsFromAppRole(): void
    {
        $system = $this->systemRights();

        if ($system !== []) {
            $this->revokePermissionTo($system);
        }
    }

    /**
     * Systemrechte, die eine Rolle mit App nicht behalten darf (leer bei Profil und Super-Admin).
     *
     * @return list<string>
     */
    public function systemRights(): array
    {
        if ($this->isProfile() || $this->name === User::ROLE_SUPER_ADMIN) {
            return [];
        }

        return PermissionScopes::splitSystem($this->permissions()->pluck('name')->all())[1];
    }

    /** @return HasMany<RowRestriction, $this> Einschränkungen der Zeilenrechte je Tabelle (B-020) */
    public function rowRestrictions(): HasMany
    {
        return $this->hasMany(RowRestriction::class);
    }

    /** @return BelongsToMany<Menu, $this> Menüeinträge, die diese Rolle ausblendet (siehe Menu::visibleFor). */
    public function hiddenMenus(): BelongsToMany
    {
        return $this->belongsToMany(Menu::class, 'menu_role_hidden');
    }

    /**
     * Schutz auf Model-Ebene (zusätzlich zur Policy): greift auch außerhalb der UI.
     */
    protected static function booted(): void
    {
        // Gibt es genau eine App, gehören neue Rollen ohne Angabe zu ihr (B-107). Wer ausdrücklich keine App angibt
        // ('app_id' => null, so Formular und Kopieren), legt ein Profil an (B-186); Super-Admin und `benutzer` aus dem
        // Seeder sind immer Profile.
        static::creating(static function (self $role): void {
            if (! array_key_exists('app_id', $role->getAttributes()) && ! in_array($role->name, [User::ROLE_SUPER_ADMIN, User::ROLE_DEFAULT], true)) {
                $role->app_id = App::onlyId();
            }
        });

        // Zeilenrechte (B-020) hängen an Rollen und ihren Rechten.
        static::saved(static fn () => app(RowAccess::class)->flush());
        static::deleted(static fn () => app(RowAccess::class)->flush());

        static::deleting(static function (self $role): void {
            $role->assertNotProtected();
        });

        static::updating(static function (self $role): void {
            if ($role->isDirty('name')) {
                $role->assertNotProtected();
            }
        });
    }

    /** Super-Admin-Rolle und konfigurierte Standardrolle dürfen weder gelöscht noch umbenannt werden. */
    private function assertNotProtected(): void
    {
        $name = $this->getOriginal('name');

        if ($name === User::ROLE_SUPER_ADMIN) {
            throw new BusinessRuleException(__('errors.rules.super_admin_role_protected'), 'role.protected');
        }

        if ($name === app(AuthSettings::class)->default_role) {
            throw new BusinessRuleException(__('errors.rules.default_role_protected'), 'role.default_protected');
        }
    }
}
