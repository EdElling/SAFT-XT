<?php

declare(strict_types=1);

namespace App\Models;

use App\Apps\DerivesAppId;
use App\Apps\SystemObjects;
use App\DynamicData\DataMenu;
use App\Filament\Pages\DataModelPage;
use App\Models\Base\Menu as BaseMenu;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Models\Concerns\HasTranslatedAttributes;
use App\Navigation\MenuNavigationBuilder;
use App\Navigation\SystemMenus;
use App\Support\AppLocale;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Menu extends BaseMenu implements DerivesAppId
{
    use BelongsToApp;
    use HasAuditLog;
    use HasStableKey;
    use HasTranslatedAttributes {
        getTranslation as private storedTranslation;
    }

    /** Bezeichnung je Sprache; fehlt sie, erscheint eine vorhandene (siehe AppServiceProvider). */
    public array $translatable = ['label'];

    /**
     * Bezeichnung in der Sprache. Systemmenü (system_key, Nr. 36): die gespeicherte Bezeichnung dieser Sprache, sonst der
     * Text aus lang/ derselben Sprache; erst eine unbekannte Kennung (App aus einer neueren Version) fällt auf die Kette
     * der gespeicherten Texte zurück. getTranslations() liefert weiter nur das Gespeicherte (Formular, Export).
     */
    public function getTranslation(string $key, string $locale, bool $useFallbackLocale = true): mixed
    {
        if ($key !== 'label' || $this->system_key === null) {
            return $this->storedTranslation($key, $locale, $useFallbackLocale);
        }

        $stored = $this->storedTranslation($key, $locale, false);

        if (filled($stored)) {
            return $stored;
        }

        return SystemMenus::text($this->system_key, $locale)
            ?? ($useFallbackLocale ? AppLocale::pick($this->getTranslations($key), $locale) : null)
            ?? ($useFallbackLocale ? $this->system_key : '');
    }

    /**
     * Angezeigte Bezeichnung in allen verfügbaren Sprachen (Export, Vergleich mit Vorschlägen).
     *
     * @return array<string, string>
     */
    public function displayTexts(): array
    {
        $texts = [];

        foreach (AppLocale::available() as $locale) {
            // Ohne Rückfall: nur, was in dieser Sprache gespeichert ist oder aus lang/ kommt.
            $texts[$locale] = (string) $this->getTranslation('label', $locale, false);
        }

        return array_filter($texts, filled(...));
    }

    /**
     * Passt die Bezeichnung (je Sprache) zu diesem Eintrag? Ja, wenn beide in irgendeiner gemeinsamen Sprache denselben
     * Text haben – für Gruppen ohne Kennung (Plugins, Demos, Verschieben), ohne eine Sprache zu bevorzugen.
     *
     * @param  array<string, string>  $label
     */
    public function matchesLabel(array $label): bool
    {
        return array_intersect_assoc($this->displayTexts(), array_filter($label, 'is_string')) !== [];
    }

    /**
     * Sortiert Einträge nach Reihenfolge, bei gleicher Reihenfolge nach der angezeigten Bezeichnung in der aktuellen
     * Sprache. In PHP, weil Systemmenüs keinen gespeicherten Text haben und JSON-Pfade je Datenbank anders sortieren
     * (I18N.md 10); Collator folgt mit E4.
     *
     * @param  Collection<int, Menu>  $menus
     * @return Collection<int, Menu>
     */
    public static function sortByLabel(Collection $menus): Collection
    {
        return $menus->sortBy([static fn (Menu $a, Menu $b): int => $a->sort_order <=> $b->sort_order ?: strnatcasecmp((string) $a->label, (string) $b->label)])->values();
    }

    /** Spiegelt die DB-Defaults, damit das Audit-Log keine Phantom-Änderungen erzeugt. */
    protected $attributes = [
        'sort_order' => 0,
        'is_active' => true,
    ];

    /** Während der Grundausstattung (MenuSeeder) entstehen System-Menüs ohne App. */
    private static bool $systemMenus = false;

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function asSystemMenus(callable $callback): mixed
    {
        $previous = self::$systemMenus;
        self::$systemMenus = true;

        try {
            return $callback();
        } finally {
            self::$systemMenus = $previous;
        }
    }

    /**
     * App des Eintrags (B-107): Dateneinträge gehören zur App ihrer Tabelle, andere Einträge zur App ihrer Gruppe; nur
     * oberste Gruppen wählen sie selbst. System-Menüs haben keine.
     */
    public function deriveAppId(): void
    {
        $table = $this->route === DataMenu::ROUTE ? (string) (($this->route_parameters ?? [])['table'] ?? '') : '';
        $appId = $table !== '' ? CustomTable::query()->where('name', $table)->value('app_id') : null;

        if ($appId === null && $this->parent_id !== null) {
            $appId = self::query()->whereKey($this->parent_id)->value('app_id');
        }

        if ($appId !== null) {
            $this->app_id = (int) $appId;
        } elseif (! $this->exists && $this->app_id === null && $this->parent_id === null && ! self::$systemMenus && ! SystemObjects::isSystemRoute($this->route)) {
            // Neue oberste Einträge: bei genau einer App gehören sie zu ihr.
            $this->app_id = App::onlyId();
        }
    }

    protected static function booted(): void
    {
        // Fingerabdruck der Menüs für die Navigation (MenuNavigationBuilder::cachedForRequest) neu ermitteln.
        $forget = static fn () => request()->attributes->remove(MenuNavigationBuilder::FINGERPRINT);
        static::saved($forget);
        static::deleted($forget);

        // App eines Eintrags (B-107), siehe deriveAppId().
        static::saving(static fn (self $menu) => $menu->deriveAppId());

        // Datenmodell-Einträge verweisen auf sich selbst; die Seite ermittelt daraus ihre Gruppe.
        // Neue App einer Gruppe (z. B. im Menüformular): Untergruppen und Einträge darunter ziehen mit – ausser
        // Dateneinträgen, die immer zur App ihrer Tabelle gehören (B-107).
        static::saved(static function (self $menu): void {
            if ($menu->route !== null || ! $menu->wasChanged('app_id')) {
                return;
            }

            $queue = [(int) $menu->id];

            while ($queue !== []) {
                $children = self::query()->whereIn('parent_id', $queue)->get(['id', 'route']);
                $ids = $children->filter(static fn (self $c): bool => $c->route !== DataMenu::ROUTE)->pluck('id')->all();

                if ($ids !== []) {
                    self::query()->whereKey($ids)->update(['app_id' => $menu->app_id]);
                }

                $queue = $children->whereNull('route')->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            }
        });

        static::saved(static function (self $menu): void {
            $own = ['menu' => (int) $menu->id];

            if ($menu->route === DataModelPage::ROUTE && ($menu->route_parameters ?? []) !== $own) {
                // Direkt schreiben: im saved-Ereignis ist das Original noch der Stand vor dem Speichern,
                // ein erneutes save() hielte den Wert womöglich für unverändert.
                $menu->newQuery()->whereKey($menu->id)->update(['route_parameters' => json_encode($own)]);
                $menu->route_parameters = $own;
                $menu->syncOriginalAttribute('route_parameters');
            }
        });
    }

    /** @return BelongsTo<Menu, $this> */
    public function parent(): BelongsTo
    {
        return $this->menu();
    }

    /** @return HasMany<Menu, $this> */
    public function children(): HasMany
    {
        return $this->menus()->orderBy('sort_order');
    }

    /** @return BelongsToMany<Role, $this> Rollen, die diesen Eintrag ausblenden. */
    public function hiddenForRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'menu_role_hidden');
    }

    /**
     * @param  Builder<self>  $query
     */
    /**
     * Eintrag über seinen stabilen Schlüssel (B-142 P4.4, wie Report::keyed()): Ein Wert, der keine UUID ist, trifft
     * keinen, statt die Abfrage auf einer UUID-Spalte (PostgreSQL) scheitern zu lassen.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function keyed(Builder $query, mixed $uuid): void
    {
        if (is_string($uuid) && Str::isUuid($uuid)) {
            $query->where('uuid', $uuid);
        } else {
            $query->whereIn($this->getKeyName(), []);
        }
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function roots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * Einträge, die der User sehen darf: ohne Permission oder mit einer Permission,
     * die der User (direkt oder über Rollen) besitzt. Super-Admins sehen alles.
     *
     * Datentabellen-Einträge entfallen zusätzlich, wenn jede Rolle des Users, die das Leserecht
     * gibt, den Eintrag ausblendet. Das ist nur Darstellung, keine Rechtegrenze.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleFor(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $permissions = $user->getAllPermissions()->pluck('name')->all();

        $query->where(function (Builder $q) use ($permissions): void {
            $q->whereNull('permission_name')
                ->orWhereIn('permission_name', $permissions);
        });

        $hidden = self::hiddenDataEntriesFor($user);

        if ($hidden !== []) {
            $query->whereKeyNot($hidden);
        }
    }

    /**
     * Dieselbe Regel wie visibleFor(), auf bereits geladene Einträge angewandt – ohne weitere Abfrage für die Rechte
     * (Abfragebudget der Datenseite, B-150).
     *
     * @param  Collection<int, self>  $menus
     * @return Collection<int, self>
     */
    public static function visibleAmong(Collection $menus, User $user): Collection
    {
        if ($menus->isEmpty() || $user->isSuperAdmin()) {
            return $menus;
        }

        $permissions = $user->getAllPermissions()->pluck('name')->all();
        $hidden = self::hiddenDataEntriesFor($user);

        return $menus
            ->filter(static fn (self $menu): bool => ($menu->permission_name === null || in_array($menu->permission_name, $permissions, true))
                && ! in_array((int) $menu->id, $hidden, true))
            ->values();
    }

    /**
     * Additiv wie die Rechte: Sichtbar bleibt ein Eintrag, wenn ein direktes Recht oder mindestens
     * eine Rolle mit dem Leserecht ihn nicht ausblendet.
     *
     * @return list<int>
     */
    public static function hiddenDataEntriesFor(User $user): array
    {
        // Geladene Rollen statt neuer Abfrage: Die „Ansicht als Rolle“ ersetzt sie im Speicher.
        $roles = $user->roles->loadMissing(['permissions:id,name', 'hiddenMenus:id']);
        $candidates = $roles->flatMap(fn (Role $role) => $role->hiddenMenus->modelKeys())->unique()->values()->all();

        if ($candidates === []) {
            return [];
        }

        $direct = $user->getDirectPermissions()->pluck('name')->all();

        return self::query()
            ->whereKey($candidates)
            ->get(['id', 'route', 'permission_name', 'app_id'])
            ->filter(function (self $menu) use ($roles, $direct): bool {
                // Datentabellen (mit Leserecht): zählen die Rollen, die das Recht geben.
                if ($menu->route === DataMenu::ROUTE) {
                    if ($menu->permission_name === null || in_array($menu->permission_name, $direct, true)) {
                        return false;
                    }

                    $granting = $roles->filter(fn (Role $role): bool => $role->permissions->contains('name', $menu->permission_name));

                    return $granting->isNotEmpty()
                        && $granting->every(fn (Role $role): bool => $role->hiddenMenus->contains('id', $menu->id));
                }

                // Andere Einträge (Datenmodell, Auswertung, Seite, Link; B-112): ausgeblendet, wenn alle Rollen der Person
                // aus der App des Eintrags ihn ausblenden.
                $own = $roles->filter(fn (Role $role): bool => $menu->app_id !== null && $role->app_id === $menu->app_id);

                return $own->isNotEmpty() && $own->every(fn (Role $role): bool => $role->hiddenMenus->contains('id', $menu->id));
            })
            ->map(fn (self $menu): int => (int) $menu->id)
            ->values()
            ->all();
    }
}
