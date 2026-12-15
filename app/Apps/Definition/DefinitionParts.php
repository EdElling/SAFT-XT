<?php

declare(strict_types=1);

namespace App\Apps\Definition;

use App\DynamicData\DataMenu;
use App\DynamicData\DataView;
use App\DynamicData\RowAccess\RowFilterKeys;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Schema\SystemFields;
use App\DynamicData\Validation\FieldRuleCheck;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\CustomField;
use App\Models\Menu;
use App\Models\Report;
use App\Models\ReportLink;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Plugins\PluginRegistry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use ReflectionClass;

/**
 * Bausteine der App-Definition (B-107): Tabellenverknüpfungen, Auswertungen, Menüs und Rollen mit Verweisen als Namen
 * (References), benötigte Plugins und die von einer Auswertung verwendeten Tabellen. Hervorgegangen aus dem früheren
 * Konfigurationspaket („Konfiguration übertragen“, abgelöst durch Export und Installieren von Apps).
 */
final class DefinitionParts
{
    public function __construct(
        private readonly References $refs,
        private readonly PluginRegistry $plugins,
    ) {}

    /** Auswertungen, die exportiert werden dürfen: freigegebene und eigene. */
    public static function exportableReports(?User $user): Builder
    {
        return Report::query()->where(static fn ($q) => $q->where('is_shared', true)->orWhere('owner_id', $user?->id ?? 0));
    }

    /** @return array<string, mixed> */
    public function link(ReportLink $link): array
    {
        return [
            'label' => $link->getTranslations('label'),
            'source' => $this->refs->field((int) $link->source_field_id),
            'target_table' => $this->refs->table((int) $link->target_table_id),
            'target_field' => $link->target_field_id === null ? null : $this->refs->field((int) $link->target_field_id),
        ];
    }

    /** @return array<string, mixed> */
    public function report(Report $report): array
    {
        $definition = (array) ($report->definition ?? []);
        $definition['base'] = $this->refs->table((int) ($definition['base'] ?? 0));
        $definition['fields'] = array_map(fn (mixed $f): mixed => is_array($f) ? [
            ...$f,
            'path' => array_map(fn (mixed $step): ?string => (int) $step < 0 ? 'link:'.$this->refs->link(-(int) $step) : $this->refs->field((int) $step), (array) ($f['path'] ?? [])),
            'field' => $this->refs->field((int) ($f['field'] ?? 0)),
            // Kind-Tabelle (B-239): Verknüpfungsfeld als Referenz „tabelle.feld“.
            ...(isset($f['child']) ? ['child' => $this->refs->field((int) $f['child'])] : []),
        ] : $f, (array) ($definition['fields'] ?? []));

        // Filter auf bestimmte Personen (B-183, Benutzer-Felder B-020 Z1b-d) gelten nur in dieser Installation:
        // Benutzer-IDs gehören nicht ins Paket. „bin ich“, „leer“ und „nicht leer“ bleiben.
        $fieldIds = array_filter(array_map(static fn (mixed $f): int => is_array($f) ? (int) ($f['field'] ?? 0) : 0, (array) ($report->definition['fields'] ?? [])));
        $userFields = $fieldIds === [] ? [] : CustomField::query()->whereIn('id', $fieldIds)->where('type', FieldType::User->value)->pluck('id')->all();
        $persons = array_column(array_filter(
            (array) ($report->definition['fields'] ?? []),
            static fn (mixed $f): bool => is_array($f) && (in_array($f['system'] ?? null, SystemFields::PERSONS, true) || in_array((int) ($f['field'] ?? 0), $userFields, true)),
        ), 'key');
        $definition['filters'] = array_values(array_filter(
            (array) ($definition['filters'] ?? []),
            static fn (mixed $f): bool => ! (is_array($f) && in_array($f['field'] ?? null, $persons, true) && in_array($f['op'] ?? null, ['eq', 'neq', 'in'], true)),
        ));

        return [
            'name' => (string) $report->name,
            'description' => $report->description,
            'is_shared' => (bool) $report->is_shared,
            'definition' => $definition,
        ];
    }

    /**
     * Feld-IDs als stabile Schlüssel „tabelle.feld“; gelöschte Felder entfallen.
     *
     * @param  array<mixed>  $ids
     * @return list<string>
     */
    private function fieldKeys(array $ids): array
    {
        return array_values(array_filter(array_map(fn (mixed $id): ?string => $this->refs->field((int) $id), $ids)));
    }

    /** @return array<string, mixed> */
    public function menu(Menu $menu): array
    {
        $parameters = (array) ($menu->route_parameters ?? []);

        $target = match (true) {
            $menu->route === DataMenu::ROUTE => ['type' => 'data', 'table' => (string) ($parameters['table'] ?? ''),
                'columns' => $this->fieldKeys((array) (($menu->view_config ?? [])['columns'] ?? [])),
                // Formular der Ansicht (B-265, Nr. 103): nur bei einer eingeschränkten Ansicht, sonst bleibt der Vergleich gleich.
                ...(DataView::isRestricted($menu) ? [
                    'form' => $this->fieldKeys((array) ($menu->view_config[DataView::FORM] ?? [])),
                    'read_only' => $this->fieldKeys((array) ($menu->view_config[DataView::READ_ONLY] ?? [])),
                ] : [])],
            $menu->route === ReportResource::VIEW_ROUTE => ['type' => 'report', 'report' => Report::query()->whereKey($parameters['record'] ?? 0)->value('name')],
            // Parameter „menu“ (z. B. Datenmodell einer Menügruppe) zeigt auf einen Menüeintrag: als Pfad.
            $menu->route !== null => ['type' => 'route', 'route' => $menu->route, 'parameters' => isset($parameters['menu']) && is_numeric($parameters['menu'])
                ? [...$parameters, 'menu' => 'menu:'.$this->refs->menuPath((int) $parameters['menu'])] : $parameters],
            $menu->url !== null => ['type' => 'url', 'url' => $menu->url],
            default => ['type' => 'group'],
        };

        // Systemmenü: Kennung, als label die angezeigten Texte aller verfügbaren Sprachen – ältere Versionen brauchen einen
        // Text, neuere finden die Gruppe über die Kennung und speichern nur Abweichungen (I18N.md 8.2, Punkt 5).
        return [
            'path' => (string) $this->refs->menuPath((int) $menu->id),
            'parent' => $menu->parent_id === null ? null : $this->refs->menuPath((int) $menu->parent_id),
            ...($menu->system_key === null ? [] : ['system_key' => $menu->system_key]),
            'label' => $menu->system_key === null ? $menu->getTranslations('label') : $menu->displayTexts(),
            'icon' => $menu->icon,
            'permission_name' => $menu->permission_name,
            'sort_order' => (int) $menu->sort_order,
            'is_active' => (bool) $menu->is_active,
            'target' => $target,
        ];
    }

    /**
     * Rolle mit Rechten, ausgeblendeten Menüs und – nur wenn vorhanden – den Einschränkungen der Zeilenrechte
     * (B-020 Z2d-d, Nr. 40): je Tabelle ihr Schlüssel, die Bäume *sehen* (`view`) und *ändern* (`change`, Z3b) mit
     * Feldschlüsseln (RowFilterKeys), soweit gesetzt, und die Formeltexte nur zur Lesbarkeit.
     *
     * @return array<string, mixed>
     */
    public function role(Role $role): array
    {
        $restrictions = $role->rowRestrictions()->with('custom_table')->get()
            ->filter(static fn (RowRestriction $r): bool => (is_array($r->view_filter) || is_array($r->change_filter)) && $r->custom_table !== null)
            ->sortBy(static fn (RowRestriction $r): string => (string) $r->custom_table?->name)
            ->map(static fn (RowRestriction $r): array => [
                'table' => (string) $r->custom_table?->uuid,
                ...(is_array($r->view_filter) ? ['view' => RowFilterKeys::toKeys($r->view_filter), 'formula' => RowFilterTree::print($r->view_filter)] : []),
                // Einschränkung *ändern* (Z3b), ebenfalls mit Formeltext nur zur Lesbarkeit.
                ...(is_array($r->change_filter) ? ['change' => RowFilterKeys::toKeys($r->change_filter), 'change_formula' => RowFilterTree::print($r->change_filter)] : []),
            ])
            ->values()
            ->all();

        return [
            'name' => (string) $role->name,
            'permissions' => $role->permissions->pluck('name')->sort()->values()->all(),
            'hidden_menus' => $role->hiddenMenus->map(fn (Menu $m): ?string => $this->refs->menuPath((int) $m->id))->filter()->sort()->values()->all(),
            ...($restrictions === [] ? [] : ['row_access' => $restrictions]),
        ];
    }

    /**
     * Tabellen (Grundtabelle zuerst) und Verknüpfungen für Auswertungen, die eine Auswertung verwendet.
     *
     * @return array{tables: list<string>, links: list<int>}
     */
    public function reportUses(Report $report): array
    {
        $definition = (array) ($report->definition ?? []);
        $tables = [(string) $this->refs->table((int) ($definition['base'] ?? 0))];
        $links = [];

        foreach ((array) ($definition['fields'] ?? []) as $field) {
            foreach ([...(isset($field['child']) ? [$field['child']] : []), ...(array) ($field['path'] ?? []), $field['field'] ?? 0] as $step) {
                if ((int) $step < 0) {
                    $links[] = -(int) $step;
                } elseif (($reference = $this->refs->field((int) $step)) !== null) {
                    $tables[] = (string) strstr($reference, '.', true);
                }
            }
        }

        foreach (ReportLink::query()->whereIn('id', $links)->get() as $link) {
            $tables[] = (string) $this->refs->table((int) $link->source_table_id);
            $tables[] = (string) $this->refs->table((int) $link->target_table_id);
        }

        return ['tables' => array_values(array_unique(array_filter($tables))), 'links' => array_values(array_unique($links))];
    }

    /**
     * Plugins, ohne die Teile des Pakets nicht funktionieren: Rechte und Menürechte eines Plugins, Menüeinträge auf
     * Seiten eines Plugins, Prüfregeln und Formelfunktionen in Feldern.
     *
     * @param  array<string, mixed>  $package  braucht roles, menus und tables (auch App-Definition, B-107)
     * @return array<string, string> Kennung => installierte Version
     */
    public function requiredPlugins(array $package): array
    {
        $ids = [];
        $permissions = [...array_merge([], ...array_column($package['roles'], 'permissions')), ...array_filter(array_column($package['menus'], 'permission_name'))];

        foreach ($permissions as $permission) {
            if (($plugin = $this->plugins->forPermission((string) $permission)) !== null) {
                $ids[] = $plugin->id();
            }
        }

        foreach ($package['menus'] as $menu) {
            if (($menu['target']['type'] ?? null) === 'route' && ($id = $this->pluginOfRoute((string) $menu['target']['route'])) !== null) {
                $ids[] = $id;
            }
        }

        $functions = [];

        foreach ($this->plugins->all() as $id => $plugin) {
            foreach ($plugin->formulaFunctions() as $function) {
                $functions[$function->name] ??= $id;
            }
        }

        foreach ($package['tables'] as $table) {
            foreach ((array) $table['fields'] as $field) {
                foreach ((array) (($field['validation_rules'] ?? [])[FieldRuleCheck::OPTION] ?? []) as $check) {
                    $ids[] = (string) strstr((string) $check, '.', true);
                }

                if (($field['type'] ?? null) === 'computed') {
                    foreach ($functions as $name => $id) {
                        if (preg_match('/\b'.preg_quote($name, '/').'\s*\(/', (string) ($field['options']['formula'] ?? '')) === 1) {
                            $ids[] = $id;
                        }
                    }
                }
            }
        }

        $required = [];

        foreach (array_unique($ids) as $id) {
            $required[$id] = $this->plugins->has($id) ? $this->plugins->get($id)->version() : '';
        }

        ksort($required);

        return $required;
    }

    /** Kennung des Plugins, dessen Seite oder Ressource die Route bedient. */
    private function pluginOfRoute(string $name): ?string
    {
        $class = Route::getRoutes()->getByName($name)?->getAction('controller');

        if (! is_string($class)) {
            return null;
        }

        foreach ($this->plugins->all() as $id => $plugin) {
            if (str_starts_with($class, (new ReflectionClass($plugin))->getNamespaceName().'\\')) {
                return $id;
            }
        }

        return null;
    }
}
