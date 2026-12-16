<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use App\Apps\GrantablePermissions;
use App\Apps\PermissionScopes;
use App\Apps\PluginApps;
use App\DynamicData\DataPermissions;
use App\Filament\Forms\Components\DataPermissionMatrix;
use App\Filament\Support\AppSelect;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\Role;
use App\Models\User;
use App\Plugins\PluginRegistry;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Permission;

class RoleForm
{
    /** Bereiche der Funktionsrechte; der Schlüssel der Sprachdatei ersetzt Punkte durch Unterstriche. */
    /** Bereiche der allgemeinen Rechte von SAFT selbst (ohne data.* und ohne Plugins). */
    /** Rechte der KI-Assistenten: einheitlich „KI-Assistent: …“, damit sie in der Liste beieinander stehen. */
    private const array AI_PERMISSIONS = ['assistant.data', 'assistant.design', 'assistant.formulas', 'processes.assistant', 'documents.assistant', 'custom_tables.assistant', 'reports.assistant', 'help.assistant', 'apps.design'];

    public const array RESOURCES = ['users', 'roles', 'menus', 'activity_log', 'identity_providers', 'settings.auth', 'settings.app', 'widgets', 'custom_tables', 'database_connections', 'table_connector', 'reports', 'report_links', 'documents', 'mail', 'tasks', 'work', 'plugins', 'apps', 'help', 'system_log', 'processes', 'assistant'];

    /**
     * Rolle (mit App) oder Profil (ohne App, Nr. 35). Seit B-220 entscheidet nicht mehr die App-Auswahl, was entsteht:
     * Rollen verlangen eine App, Profile haben keine Auswahl; gewechselt wird über ausdrückliche Aktionen
     * (CopyRoleAction::asProfile, ConvertProfileAction).
     */
    public static function configure(Schema $schema, bool $profile = false): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make($profile ? __('roles.profiles.model') : __('common.role'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('common.name'))
                            ->required()
                            ->maxLength(125)
                            ->alphaDash()
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web')),
                        Hidden::make('guard_name')
                            ->default('web'),
                        ...($profile ? [] : [self::appSelect()]),
                    ]),
                Text::make(__('roles.profiles.form_help'))
                    ->color('gray')
                    ->visible($profile),
                // Rolle mit Systemrechten aus älterer Zeit (B-187 A2): Systemrechte wirken nur über ein Profil und werden
                // beim Speichern entfernt (Role::removeSystemRightsFromAppRole).
                Callout::make(fn (?Role $record): string => __('roles.form.app_role_removes_system_rights', ['rights' => implode(', ', array_map(self::label(...), self::storedSystemRights($record)))]))
                    ->warning()
                    ->visible(fn (Get $get, ?Role $record): bool => filled($get('app_id')) && self::storedSystemRights($record) !== []),
                // Reiter statt Kacheln (B-175); der aktive Reiter steht in der Adresse (?tab=). Ein Speichern gilt für alle
                // Reiter. Prüffehler gibt es nur oben (Name, App) – sonst wechselt Filament zum Reiter mit dem Fehler.
                Tabs::make('role_tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make(__('common.permissions'))
                            ->key('rights')
                            ->icon('heroicon-o-key')
                            ->schema([
                                Text::make(__('roles.form.permissions_help'))->color('gray'),
                                // Zwei Gruppen (Abnahme P4.1, 13.12.2026): allgemeine Rechte, die es in jeder App gibt, und
                                // Rechte, die nur eine App kennt (Läufe, Regeln, Prozesse, Plugins). Beide schreiben in die
                                // Relation `permissions`; Filament entfernt beim Speichern nur Rechte der eigenen Abfrage.
                                self::permissionGroup('permissions', false),
                                self::permissionGroup('app_permissions', true),
                            ]),
                        Tab::make(__('roles.form.data_permissions'))
                            ->key('data-rights')
                            ->icon('heroicon-o-table-cells')
                            ->schema([
                                Text::make(__('roles.form.data_permissions_help'))->color('gray'),
                                // live: Der Reiter „Zeilenrechte“ zeigt die hier angehakten Tabellen.
                                DataPermissionMatrix::make('data_permissions')->hiddenLabel()->app(fn (Get $get): mixed => $get('app_id'))->live(),
                            ])
                            // Profile enthalten nur app-übergreifende Rechte (B-186).
                            ->visible(fn (Get $get): bool => filled($get('app_id')) && CustomTable::query()->exists()),
                        // Zeilenrechte (B-020 Z2d): je angehakter Tabelle „Nur Datensätze, für die gilt …“.
                        Tab::make(__('roles.form.row_permissions'))
                            ->key('row-rights')
                            ->icon('heroicon-o-funnel')
                            ->schema([
                                Text::make(__('roles.form.row_permissions_help'))->color('gray'),
                                ...RowRestrictionFields::section(),
                            ])
                            ->visible(fn (Get $get): bool => filled($get('app_id')) && CustomTable::query()->exists()),
                        // Freigegebene Tabellen anderer Apps (B-107, Schnittstellen): nur „Anzeigen“ – zum Öffnen der fremden
                        // Tabelle; die freigegebenen Felder in Verknüpfungen sieht man auch ohne dieses Recht.
                        Tab::make(__('roles.form.shared_permissions'))
                            ->key('shared-tables')
                            ->icon('heroicon-o-share')
                            ->schema([
                                Text::make(__('roles.form.shared_permissions_help'))->color('gray'),
                                DataPermissionMatrix::make('shared_permissions')->hiddenLabel()->shared()->app(fn (Get $get): mixed => $get('app_id')),
                            ])
                            ->visible(fn (Get $get): bool => filled($get('app_id'))
                                && CustomTable::query()->where('is_shared', true)->whereNotNull('app_id')->where('app_id', '!=', (int) $get('app_id'))->exists()),
                        Tab::make(__('roles.form.menu_entries'))
                            ->key('menu-entries')
                            ->icon('heroicon-o-bars-3')
                            ->schema([
                                Text::make(__('roles.form.menu_entries_help'))->color('gray'),
                                CheckboxList::make('visible_menus')
                                    ->hiddenLabel()
                                    ->options(fn (Get $get): array => self::dataMenuOptions(self::appId($get('app_id'))))
                                    ->columns(3)
                                    ->gridDirection('row')
                                    ->bulkToggleable()
                                    ->dehydrated(false)
                                    // Gespeichert wird nur das Ausblenden: Ohne Datensatz ist alles angehakt.
                                    ->default(fn (Get $get): array => array_map('strval', array_keys(self::dataMenuOptions(self::appId($get('app_id'))))))
                                    ->loadStateFromRelationshipsUsing(function (CheckboxList $component, ?Role $record): void {
                                        $hidden = $record?->hiddenMenus()->pluck('menus.id')->all() ?? [];
                                        $component->state(array_values(array_map('strval', array_diff(array_keys(self::dataMenuOptions($record?->app_id)), $hidden))));
                                    })
                                    ->saveRelationshipsUsing(function (CheckboxList $component, Role $record): void {
                                        // Nur Einträge der App der Rolle ändern; ausgeblendete anderer Apps bleiben.
                                        $offered = array_keys(self::dataMenuOptions($record->app_id));
                                        $visible = array_map('intval', (array) $component->getState());
                                        $others = $record->hiddenMenus()->pluck('menus.id')->map(static fn (mixed $id): int => (int) $id)->diff($offered)->all();
                                        $record->hiddenMenus()->sync(array_values([...$others, ...array_diff($offered, $visible)]));
                                    }),
                            ])
                            ->visible(fn (Get $get): bool => filled($get('app_id')) && self::dataMenuOptions(self::appId($get('app_id'))) !== []),
                        // Vorhandene Rechte ausserhalb der App der Rolle: Tabellen anderer Apps als Matrix (nur vorhandene Rechte,
                        // nur zum Entfernen), Plugins anderer Apps und gelöschte Tabellen als Liste – damit sich ältere Rollen
                        // bereinigen lassen. Letzter Reiter, damit es nach den übrigen Rechten gespeichert wird.
                        Tab::make(__('roles.form.other_permissions'))
                            ->key('outside')
                            ->icon('heroicon-o-exclamation-triangle')
                            ->schema([
                                Text::make(__('roles.form.other_permissions_help'))->color('gray'),
                                // Bei einem Profil nicht: Seine Datenrechte entfernt das Speichern ohnehin (Hinweis oben).
                                DataPermissionMatrix::make('other_data_permissions')->hiddenLabel()->outside()->app(fn (Get $get): mixed => $get('app_id'))
                                    ->visible(fn (DataPermissionMatrix $component, Get $get): bool => filled($get('app_id')) && $component->tables()->isNotEmpty()),
                                CheckboxList::make('other_permissions')
                                    ->hiddenLabel()
                                    ->options(fn (Get $get, ?Role $record): array => self::otherPermissionOptions($record, self::appId($get('app_id'))))
                                    ->columns(2)
                                    ->bulkToggleable()
                                    ->dehydrated(false)
                                    ->afterStateHydrated(fn (CheckboxList $component, Get $get, ?Role $record): mixed => $component->state(array_map('strval', array_keys(self::otherPermissionOptions($record, self::appId($get('app_id')))))))
                                    ->saveRelationshipsUsing(function (CheckboxList $component, Get $get, Role $record): void {
                                        $offered = array_keys(self::otherPermissionOptions($record, self::appId($get('app_id'))));
                                        $removed = array_diff($offered, array_map('intval', (array) $component->getState()));

                                        if ($removed !== []) {
                                            $record->permissions()->detach($removed);
                                        }
                                    }),
                            ])
                            ->visible(fn (Get $get, ?Role $record): bool => self::hasOutside($record, self::appId($get('app_id')))),
                    ]),
            ]);
    }

    /**
     * Gruppe der Funktionsrechte (ohne data.*): allgemeine bzw. die einer einzelnen App ($appSpecific, appSpecific()).
     * Ohne Rechte von Plugins anderer Apps: diese bleiben unberührt (eigener Reiter).
     */
    private static function permissionGroup(string $name, bool $appSpecific): Section
    {
        return Section::make(static fn (Get $get): string => __(match (true) {
            ! $appSpecific => 'roles.form.general_permissions',
            filled($get('app_id')) => 'roles.form.app_permissions',
            default => 'roles.form.app_permissions_any',
        }))
            ->description(__($appSpecific ? 'roles.form.app_permissions_help' : 'roles.form.general_permissions_help'))
            ->compact()
            ->secondary()
            ->extraAttributes(['data-role-permissions' => $appSpecific ? 'app' : 'general'])
            ->visible(static fn (Get $get): bool => ! $appSpecific || self::permissionOptions(self::appId($get('app_id')), true) !== [])
            ->schema([
                CheckboxList::make($name)
                    ->hiddenLabel()
                    ->relationship(
                        'permissions',
                        'name',
                        // Ohne data.*: Filament entfernt beim Speichern nur Rechte dieser Abfrage – die Datenrechte-Matrix
                        // und die andere Gruppe bleiben so unberührt.
                        modifyQueryUsing: static fn (Builder $query, Get $get): Builder => $query
                            ->where('guard_name', 'web')
                            ->whereIn('permissions.id', array_keys(self::permissionOptions(self::appId($get('app_id')), $appSpecific)))
                            ->orderBy('name'),
                    )
                    // Nach der angezeigten Bezeichnung sortiert (nicht nach dem technischen Namen): die Rechte eines
                    // Bereichs stehen beieinander, spaltenweise von oben nach unten.
                    ->options(static fn (Get $get): array => self::permissionOptions(self::appId($get('app_id')), $appSpecific))
                    ->columns(4)
                    ->bulkToggleable()
                    ->searchable(),
            ]);
    }

    /**
     * Recht, das es nur in einer App gibt: Lauf, Regel oder Prozess (processes.run.*), Gruppe (processes.group.*, B-273
     * W4) und Rechte von Plugins, die zu einer App gehören. Alles andere gibt es in jeder App bzw. app-übergreifend.
     */
    public static function appSpecific(string $permission): bool
    {
        if (str_starts_with($permission, ProcessDefinition::RUN_PERMISSION_PREFIX) || str_starts_with($permission, ProcessGroup::START_PERMISSION_PREFIX)) {
            return true;
        }

        $plugin = app(PluginRegistry::class)->forPermission($permission);

        return $plugin !== null && app(PluginApps::class)->appIdFor($plugin) !== null;
    }

    /**
     * App der Rolle (B-107): Pflicht, angeboten nur Apps mit „Rollen“ (B-187 A2); geprüft wird beim Speichern
     * (StoresInPermittedApp). Ein Profil entsteht nicht mehr über die Auswahl, sondern über „Als Profil kopieren“.
     */
    private static function appSelect(): Select
    {
        return AppSelect::make(required: true, permission: 'roles.*')
            ->helperText(__('roles.form.app_help'))
            // Rechte von Plugins der bisherigen App sind nun „ausserhalb“: aus der Liste nehmen (sie bleiben gespeichert
            // und erscheinen im eigenen Abschnitt).
            ->afterStateUpdated(function (Set $set, Get $get, mixed $state, ?Role $record): void {
                // Angebotene Rechte der neuen App: bisherige Auswahl plus gespeicherte Rechte der Rolle, die nun
                // dazugehören (z. B. eines Plugins der neuen App) – sonst gingen sie beim Speichern verloren.
                // Je Gruppe nur ihre Rechte (allgemeine bzw. die der App, Abnahme P4.1).
                $stored = $record?->permissions()->pluck('permissions.id')->map(static fn (mixed $id): string => (string) $id)->all() ?? [];
                $chosen = array_unique([...array_map('strval', (array) $get('permissions')), ...array_map('strval', (array) $get('app_permissions')), ...$stored]);

                foreach (['permissions' => false, 'app_permissions' => true] as $group => $appSpecific) {
                    $set($group, array_values(array_intersect(
                        $chosen,
                        array_map('strval', array_keys(self::permissionOptions(self::appId($state), $appSpecific))),
                    )));
                }
                // Was nun ausserhalb liegt, ist zunächst behalten (angehakt).
                $set('other_permissions', array_map('strval', array_keys(self::otherPermissionOptions($record, self::appId($state)))));
                // Menüeinträge der neuen App: sichtbar, ausser die Rolle blendet sie bereits aus.
                $hidden = $record?->hiddenMenus()->pluck('menus.id')->all() ?? [];
                $set('visible_menus', array_values(array_map('strval', array_diff(array_keys(self::dataMenuOptions(self::appId($state))), $hidden))));
            });
    }

    /**
     * Menüeinträge vom Typ Datentabelle, beschriftet mit dem übergeordneten Eintrag („Daten › Kunden“).
     *
     * @return array<int, string>
     */
    private static function dataMenuOptions(?int $appId): array
    {
        // Kein once(): Es unterscheidet nicht zuverlässig nach der App, die im Formular wechseln kann. Alle Einträge mit
        // eigenem Ziel (Datentabelle, Datenmodell, Auswertung, Seite, Link), auch auf der Hauptebene (B-112); keine Gruppen.
        return Menu::query()
            ->where(static fn ($q) => $q->whereNotNull('route')->orWhereNotNull('url'))
            ->where('app_id', $appId ?? 0)
            ->with('parent')
            ->get()
            ->sortBy([
                fn (Menu $a, Menu $b): int => [$a->parent?->sort_order ?? -1, mb_strtolower((string) $a->parent?->label)] <=> [$b->parent?->sort_order ?? -1, mb_strtolower((string) $b->parent?->label)],
                fn (Menu $a, Menu $b): int => [$a->sort_order, mb_strtolower((string) $a->label)] <=> [$b->sort_order, mb_strtolower((string) $b->label)],
            ])
            ->mapWithKeys(fn (Menu $menu): array => [
                (int) $menu->id => ($menu->parent ? $menu->parent->label.' › ' : '').$menu->label
                    .($menu->is_active ? '' : ' ('.__('roles.form.inactive_entry').')'),
            ])
            ->all();
    }

    private static function appId(mixed $value): ?int
    {
        return filled($value) ? (int) $value : null;
    }

    /** App-ID aus dem Formularzustand (für RowRestrictionFields). */
    public static function appIdOf(mixed $value): ?int
    {
        return self::appId($value);
    }

    /** Aktionen der Datenrechte (Spalten der Matrix). */
    /**
     * Funktionsrechte (ohne data.*) als id => Bezeichnung, alphabetisch in der aktuellen Sprache; $appSpecific wählt
     * eine der beiden Gruppen (appSpecific()), null beide.
     *
     * @return array<int, string>
     */
    public static function permissionOptions(?int $appId = null, ?bool $appSpecific = null): array
    {
        $options = Permission::query()
            ->where('guard_name', 'web')
            ->where('name', 'not like', DataPermissions::PREFIX.'%')
            ->whereNotIn('name', self::hiddenPermissions($appId))
            ->pluck('name', 'id')
            ->filter(static fn (string $name): bool => $appSpecific === null || self::appSpecific($name) === $appSpecific)
            ->map(fn (string $name): string => self::label($name))
            ->all();

        $collator = new \Collator(app()->getLocale());
        uasort($options, fn (string $a, string $b): int => (int) $collator->compare($a, $b));

        return $options;
    }

    /**
     * Funktionsrechte, die das Formular für die App nicht anbietet: Rechte von Plugins anderer Apps, bei einer Rolle mit
     * App zudem Systemrechte und – ohne zentrale Verwaltung – Rechte von Plugins ohne App (B-187 A2, GrantablePermissions).
     * Gespeicherte Rechte daraus bleiben unberührt; Systemrechte entfernt das Speichern einer Rolle mit App.
     *
     * @return list<string>
     */
    private static function hiddenPermissions(?int $appId): array
    {
        $hidden = self::otherAppPluginPermissions($appId);

        if ($appId === null) {
            return $hidden;
        }

        $user = auth()->user();
        $central = $user instanceof User && (GrantablePermissions::isCentral($user, 'update') || GrantablePermissions::isCentral($user, 'create'));
        $names = Permission::query()->where('guard_name', 'web')->where('name', 'not like', DataPermissions::PREFIX.'%')->whereNotIn('name', $hidden)->pluck('name')->all();

        return [...$hidden, ...array_values(array_diff($names, GrantablePermissions::filter($names, $appId, $central)))];
    }

    /**
     * Rechte von Plugins, die zu einer anderen App gehören (PluginApps); Plugins ohne App gelten überall.
     *
     * @return list<string>
     */
    public static function otherAppPluginPermissions(?int $appId): array
    {
        $apps = app(PluginApps::class);

        return array_merge([], ...array_values(array_map(
            static fn ($plugin): array => $apps->belongsTo($plugin, $appId) ? [] : $plugin->permissionNames(),
            app(PluginRegistry::class)->all(),
        )));
    }

    /**
     * Gespeicherte Systemrechte der Rolle (auch eines Profils, das gerade zur Rolle mit App wird), ohne Super-Admin.
     *
     * @return list<string>
     */
    private static function storedSystemRights(?Role $role): array
    {
        if ($role === null || ! $role->exists || $role->name === User::ROLE_SUPER_ADMIN) {
            return [];
        }

        return PermissionScopes::splitSystem($role->permissions()->pluck('name')->all())[1];
    }

    /**
     * Hat die Rolle Rechte ausserhalb der App (Tabellen anderer Apps, Plugins anderer Apps, gelöschte Tabellen)? Bei einem
     * Profil zählen nur Plugins: seine Datenrechte entfernt das Speichern (Hinweis oben im Formular).
     */
    private static function hasOutside(?Role $role, ?int $appId): bool
    {
        if ($role === null || ! $role->exists) {
            return false;
        }

        if ($appId === null) {
            return self::otherPermissionOptions($role, null) !== [];
        }

        $names = $role->permissions()->where('name', 'like', DataPermissions::PREFIX.'%')->pluck('name')->all();
        $tables = array_values(array_unique(array_map(static fn (string $name): string => Str::beforeLast(Str::after($name, DataPermissions::PREFIX), '.'), $names)));
        $foreign = $tables === [] ? collect() : CustomTable::query()->whereIn('name', $tables)
            ->where(static fn ($q) => $q->whereNull('app_id')->orWhere('app_id', '!=', $appId))
            ->get(['name', 'app_id', 'is_shared']);
        // Leserecht auf freigegebene Tabellen anderer Apps steht im eigenen Abschnitt (Schnittstellen), nicht hier.
        $foreignTables = $foreign->contains(static fn (CustomTable $table): bool => ! ($table->is_shared && $table->app_id !== null)
            || array_diff(array_filter($names, static fn (string $n): bool => str_starts_with($n, DataPermissions::PREFIX.$table->name.'.')), [DataPermissions::PREFIX.$table->name.'.view']) !== []);

        return $foreignTables || self::otherPermissionOptions($role, $appId) !== [];
    }

    /**
     * Rechte der Rolle ausserhalb ihrer App, die nicht in der Matrix stehen, als id => Bezeichnung: Rechte von Plugins
     * anderer Apps und Datenrechte gelöschter Tabellen.
     *
     * @return array<int, string>
     */
    public static function otherPermissionOptions(?Role $role, ?int $appId): array
    {
        if ($role === null || ! $role->exists) {
            return [];
        }

        $existingTables = CustomTable::query()->pluck('name')->all();
        $pluginPermissions = self::otherAppPluginPermissions($appId);
        $options = [];

        foreach ($role->permissions()->get(['permissions.id', 'permissions.name']) as $permission) {
            $name = (string) $permission->name;
            $foreign = str_starts_with($name, DataPermissions::PREFIX)
                ? ! in_array(Str::beforeLast(Str::after($name, DataPermissions::PREFIX), '.'), $existingTables, true)
                : in_array($name, $pluginPermissions, true);

            if ($foreign) {
                $options[(int) $permission->id] = self::label($name).self::appSuffix($name);
            }
        }

        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }

    /** „ (App Lager)“ bzw. „ (Tabelle gelöscht)“ hinter einem Recht ausserhalb der App. */
    private static function appSuffix(string $permission): string
    {
        if (($plugin = app(PluginRegistry::class)->forPermission($permission)) !== null) {
            $app = App::query()->find(app(PluginApps::class)->appIdFor($plugin));

            return $app === null ? '' : ' ('.$app->name.')';
        }

        $table = CustomTable::query()->where('name', Str::beforeLast(Str::after($permission, DataPermissions::PREFIX), '.'))->first();

        return $table === null ? ' ('.__('roles.form.table_deleted').')' : ' ('.($table->app?->name ?? __('apps.system')).')';
    }

    public static function label(string $permission): string
    {
        // Recht je Lauf (B-142 P1a.2): „Lauf starten: Mahnlauf“.
        if (str_starts_with($permission, ProcessDefinition::RUN_PERMISSION_PREFIX)) {
            $key = Str::after($permission, ProcessDefinition::RUN_PERMISSION_PREFIX);
            $names = once(static fn (): array => ProcessDefinition::query()->get(['key', 'name', 'kind'])
                ->mapWithKeys(static fn (ProcessDefinition $definition): array => [$definition->key => [$definition->displayName(), $definition->isRule(), $definition->isProcess()]])->all());

            // Knopf einer Regel (B-142 P2.4): „Regel ausführen: Lieferung erzeugen“.
            // Prozess (B-142 P3.1): „Prozess starten: Rechnung nachfassen“.
            return __(match (true) {
                $names[$key][1] ?? false => 'rules.ui.permission',
                $names[$key][2] ?? false => 'processes.ui.permissions.process',
                default => 'processes.ui.permissions.run',
            }, ['name' => $names[$key][0] ?? $key]);
        }

        // Startrecht je Gruppe (B-273 W4): „Gruppe starten: Fakturierung“.
        if (str_starts_with($permission, ProcessGroup::START_PERMISSION_PREFIX)) {
            $key = Str::after($permission, ProcessGroup::START_PERMISSION_PREFIX);
            $groups = once(static fn (): array => ProcessGroup::query()->get()
                ->mapWithKeys(static fn (ProcessGroup $group): array => [(string) $group->uuid => $group->displayName()])->all());

            return __('automation.groups.permission', ['name' => $groups[$key] ?? $key]);
        }

        if (in_array($permission, self::AI_PERMISSIONS, true)) {
            return __('roles.ai_assistant').': '.__('roles.ai_permissions.'.str_replace('.', '_', $permission));
        }

        if (($plugin = app(PluginRegistry::class)->forPermission($permission)) !== null) {
            return $plugin->label().': '.($plugin->permissions()[Str::after($permission, $plugin->id().'.')] ?? $permission);
        }

        $resource = Str::beforeLast($permission, '.');
        $action = Str::afterLast($permission, '.');

        return self::resourceLabel($resource).': '.(Lang::has($key = "roles.actions.{$action}") ? __($key) : $action);
    }

    /** data.<tabelle> -> "Daten: <Label der Designer-Tabelle>". */
    private static function resourceLabel(string $resource): string
    {
        if (str_starts_with($resource, DataPermissions::PREFIX)) {
            $table = Str::after($resource, DataPermissions::PREFIX);
            $labels = once(static fn (): array => CustomTable::labelOptions());

            return __('roles.data_resource', ['table' => $labels[$table] ?? $table]);
        }

        return in_array($resource, self::RESOURCES, true) ? __('roles.resources.'.str_replace('.', '_', $resource)) : $resource;
    }
}
