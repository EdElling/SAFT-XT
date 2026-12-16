<?php

declare(strict_types=1);

namespace App\Apps\Definition;

use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterKeys;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Schema\IdentifierValidator;
use App\Models\ProcessGroup;
use App\Processes\ProcessFormat;
use App\Support\AppLocale;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Prüft eine App-Definition „saft-app/1“ auf Aufbau und innere Stimmigkeit: Pflichtangaben, stabile Schlüssel
 * (UUID, eindeutig), bekannte Feldtypen und Verweise innerhalb der Definition (Verknüpfungen, Auswertungen, Menüs,
 * Rollen). Meldungen mit Pfad, z. B. „tables[2].fields[5].type: unbekannter Typ „foo““. Ob sich die App in einer
 * Installation anlegen lässt (Namenskonflikte, Plugins), prüft erst das Installieren (Etappe 4b).
 */
final class AppDefinitionValidator
{
    /** @var list<string> */
    private array $errors = [];

    /** @var array<string, true> */
    private array $keys = [];

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string> Meldungen; leer = in Ordnung
     */
    public function errors(array $definition): array
    {
        $this->errors = [];
        $this->keys = [];

        if (($definition['format'] ?? null) !== AppDefinition::FORMAT) {
            $this->fail('format', __('apps.definition.errors.format', ['format' => AppDefinition::FORMAT]));

            return $this->errors;
        }

        $app = $definition['app'] ?? null;

        if (! is_array($app)) {
            $this->fail('app', __('apps.definition.errors.missing'));

            return $this->errors;
        }

        // B-020 Z1b-e: Definition für eine neuere SAFT-Version ablehnen, statt Teile stillschweigend zu verlieren.
        $minimum = $app['saft_min'] ?? null;

        if ($minimum !== null && (! is_string($minimum) || preg_match('/^\d+\.\d+\.\d+$/', $minimum) !== 1
            || version_compare($minimum, AppDefinition::understoodVersion(), '>'))) {
            $this->fail('app.saft_min', __('apps.definition.errors.saft_min', ['version' => is_scalar($minimum) ? (string) $minimum : '', 'current' => (string) config('saft.version')]));

            return $this->errors;
        }

        $this->key('app.key', $app['key'] ?? null);
        // Der Name muss in einer Sprache vorhanden sein, nicht in der Vorgabesprache dieser Installation (I18N.md 8.2); angezeigt wird er über die Kette.
        if (! is_array($app['name'] ?? null) || blank(AppLocale::pick($app['name']))) {
            $this->fail('app.name.'.AppLocale::default(), __('apps.definition.errors.missing'));
        }

        foreach (['tables', 'external_tables', 'report_links', 'reports', 'menus', 'roles', 'tasks', 'documents', 'automations', 'automation_groups'] as $list) {
            if (! array_is_list((array) ($definition[$list] ?? []))) {
                $this->fail($list, __('apps.definition.errors.list'));
            }
        }

        $tables = $this->tables((array) ($definition['tables'] ?? []));
        $external = array_column((array) ($definition['external_tables'] ?? []), 'name');
        $known = [...$tables, ...array_map('strval', $external)];

        foreach ((array) ($definition['external_tables'] ?? []) as $i => $table) {
            $this->key("external_tables[{$i}].key", $table['key'] ?? null);

            if (blank(($table['source'] ?? [])['table'] ?? null)) {
                $this->fail("external_tables[{$i}].source.table", __('apps.definition.errors.missing'));
            }

            foreach ((array) ($table['fields'] ?? []) as $j => $field) {
                $this->key("external_tables[{$i}].fields[{$j}].key", $field['key'] ?? null);
            }
        }

        // Schnittstellen anderer Apps (Etappe 5b): Ziel von Verknüpfungen und Tabellenverknüpfungen, Leserechte von Rollen.
        $required = $this->requires($definition['requires'] ?? []);
        $reachable = [...$known, ...$required];

        $this->relations((array) ($definition['tables'] ?? []), $reachable);
        $reports = $this->reports((array) ($definition['reports'] ?? []), $known);
        $menus = $this->menus((array) ($definition['menus'] ?? []), $known, $reports);
        $this->links((array) ($definition['report_links'] ?? []), $known, $reachable);
        $this->roles((array) ($definition['roles'] ?? []), $reachable, $menus, (array) ($definition['tables'] ?? []),
            array_map('strval', array_filter(array_column((array) ($definition['automation_groups'] ?? []), 'key'), 'is_string')));

        // Dokumentvorlagen (B-124): Grundtabelle aus der Definition, Sprach- und Ablagefeld ihre Felder.
        $fieldsOf = collect((array) ($definition['tables'] ?? []))->mapWithKeys(static fn (mixed $t): array => is_array($t) ? [(string) ($t['name'] ?? '') => array_column((array) ($t['fields'] ?? []), 'name')] : [])->all();

        foreach ((array) ($definition['documents'] ?? []) as $i => $document) {
            $this->key("documents[{$i}].key", $document['key'] ?? null);

            foreach (['name', 'body'] as $attr) {
                if (blank($document[$attr] ?? null)) {
                    $this->fail("documents[{$i}].{$attr}", __('apps.definition.errors.missing'));
                }
            }

            $table = (string) ($document['table'] ?? '');

            if (! array_key_exists($table, $fieldsOf)) {
                $this->fail("documents[{$i}].table", __('apps.definition.errors.unknown_table', ['table' => $table]));

                continue;
            }

            foreach (['language_field', 'file_field'] as $attr) {
                if (filled($document[$attr] ?? null) && ! in_array($document[$attr], $fieldsOf[$table], true)) {
                    $this->fail("documents[{$i}].{$attr}", __('apps.definition.errors.unknown_field', ['field' => $table.'.'.$document[$attr]]));
                }
            }
        }

        // Gruppen der Läufe und Prozesse (B-273 W3, Nr. 107): Schlüssel und Name in einer Sprache.
        $groups = [];

        foreach ((array) ($definition['automation_groups'] ?? []) as $i => $group) {
            $group = (array) $group;
            $this->key("automation_groups[{$i}].key", $group['key'] ?? null);
            $groups[] = $group['key'] ?? null;

            if (! is_array($group['name'] ?? null) || blank(AppLocale::pick($group['name']))) {
                $this->fail("automation_groups[{$i}].name", __('apps.definition.errors.missing'));
            }
        }

        foreach ((array) ($definition['automations'] ?? []) as $i => $automation) {
            $group = ((array) $automation)['group'] ?? null;

            if ($group !== null && ! in_array($group, $groups, true)) {
                $this->fail("automations[{$i}].group", __('apps.definition.errors.automation_group', ['group' => is_scalar($group) ? (string) $group : '']));
            }
        }

        // Regeln, Läufe und Prozesse (B-142 P5.1): Schlüssel, fachlicher Schlüssel, bekannte Art und ein Dokument. Den Inhalt
        // prüft der ProcessValidator gegen die angelegte App (Hinweis, nicht Hinderungsgrund: installiert wird inaktiv).
        $names = [];

        foreach ((array) ($definition['automations'] ?? []) as $i => $automation) {
            $automation = (array) $automation;
            $this->key("automations[{$i}].key", $automation['key'] ?? null);
            $name = $automation['name'] ?? null;

            if (! is_string($name) || preg_match(ProcessFormat::NAME_PATTERN, $name) !== 1) {
                $this->fail("automations[{$i}].name", __('apps.definition.errors.name', ['name' => is_scalar($name) ? (string) $name : '']));
            } elseif (isset($names[$name])) {
                $this->fail("automations[{$i}].name", __('apps.definition.errors.duplicate', ['value' => $name]));
            } else {
                $names[$name] = true;
            }

            if (! in_array($automation['kind'] ?? null, ProcessFormat::KINDS, true)) {
                $this->fail("automations[{$i}].kind", __('apps.definition.errors.automation_kind', ['kind' => is_scalar($automation['kind'] ?? null) ? (string) $automation['kind'] : '']));
            }

            if (! is_array($automation['label'] ?? null) || blank(AppLocale::pick($automation['label']))) {
                $this->fail("automations[{$i}].label", __('apps.definition.errors.missing'));
            }

            if (! is_array($automation['document'] ?? null) || ($automation['document']['format'] ?? null) !== ProcessFormat::FORMAT
                || ($automation['document']['kind'] ?? null) !== ($automation['kind'] ?? null)) {
                $this->fail("automations[{$i}].document", __('apps.definition.errors.automation_document', ['format' => ProcessFormat::FORMAT]));
            }
        }

        foreach ((array) ($definition['tasks'] ?? []) as $i => $task) {
            $this->key("tasks[{$i}].key", $task['key'] ?? null);

            if (blank($task['type'] ?? null)) {
                $this->fail("tasks[{$i}].type", __('apps.definition.errors.missing'));
            }
        }

        return $this->errors;
    }

    /**
     * @param  array<int, mixed>  $tables
     * @return list<string> technische Namen
     */
    private function tables(array $tables): array
    {
        $names = [];
        $types = array_map(static fn (FieldType $t): string => $t->value, FieldType::cases());

        foreach ($tables as $i => $table) {
            $path = "tables[{$i}]";
            $this->key("{$path}.key", $table['key'] ?? null);
            $name = (string) ($table['name'] ?? '');

            if (preg_match(IdentifierValidator::PATTERN, $name) !== 1) {
                $this->fail("{$path}.name", __('apps.definition.errors.name', ['name' => $name]));
            } elseif (in_array($name, $names, true)) {
                $this->fail("{$path}.name", __('apps.definition.errors.duplicate', ['value' => $name]));
            }

            $names[] = $name;
            $fields = [];

            foreach ((array) ($table['fields'] ?? []) as $j => $field) {
                $this->key("{$path}.fields[{$j}].key", $field['key'] ?? null);
                $fieldName = (string) ($field['name'] ?? '');

                if (preg_match(IdentifierValidator::PATTERN, $fieldName) !== 1 || in_array($fieldName, $fields, true)) {
                    $this->fail("{$path}.fields[{$j}].name", __('apps.definition.errors.name', ['name' => $fieldName]));
                }

                $fields[] = $fieldName;

                if (! in_array($field['type'] ?? null, $types, true)) {
                    $this->fail("{$path}.fields[{$j}].type", __('apps.definition.errors.type', ['type' => (string) ($field['type'] ?? '')]));
                }
            }
        }

        return $names;
    }

    /**
     * Verknüpfungsfelder zeigen auf Tabellen der Definition (Verknüpfungen nur innerhalb einer App).
     *
     * @param  array<int, mixed>  $tables
     * @param  list<string>  $known
     */
    private function relations(array $tables, array $known): void
    {
        foreach ($tables as $i => $table) {
            foreach ((array) ($table['fields'] ?? []) as $j => $field) {
                $target = (string) (($field['options'] ?? [])['table'] ?? '');

                if (($field['type'] ?? null) === FieldType::Relation->value && ! in_array($target, $known, true)) {
                    $this->fail("tables[{$i}].fields[{$j}].options.table", __('apps.definition.errors.unknown_table', ['table' => $target]));
                }
            }
        }
    }

    /**
     * @param  array<int, mixed>  $reports
     * @param  list<string>  $known
     * @return list<string> Namen der Auswertungen
     */
    private function reports(array $reports, array $known): array
    {
        $names = [];

        foreach ($reports as $i => $report) {
            $this->key("reports[{$i}].key", $report['key'] ?? null);
            $base = (string) (($report['definition'] ?? [])['base'] ?? '');

            if (! in_array($base, $known, true)) {
                $this->fail("reports[{$i}].definition.base", __('apps.definition.errors.unknown_table', ['table' => $base]));
            }

            $names[] = (string) ($report['name'] ?? '');
        }

        return $names;
    }

    /**
     * @param  array<int, mixed>  $menus
     * @param  list<string>  $known
     * @param  list<string>  $reports
     * @return list<string> Menüpfade
     */
    private function menus(array $menus, array $known, array $reports): array
    {
        $paths = [];

        foreach ($menus as $i => $menu) {
            $this->key("menus[{$i}].key", $menu['key'] ?? null);

            // Kennung eines Systemmenüs (I18N.md 6.1), additiv seit v0.12.0; ohne Kennung braucht der Eintrag einen Text.
            if (isset($menu['system_key']) && (! is_string($menu['system_key']) || preg_match('/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)*$/', $menu['system_key']) !== 1)) {
                $this->fail("menus[{$i}].system_key", __('apps.definition.errors.name', ['name' => is_scalar($menu['system_key']) ? (string) $menu['system_key'] : '']));
            } elseif (! isset($menu['system_key']) && (! is_array($menu['label'] ?? null) || blank(AppLocale::pick($menu['label'])))) {
                $this->fail("menus[{$i}].label", __('apps.definition.errors.missing'));
            }

            // Die übergeordnete Gruppe darf ausserhalb der App liegen (z. B. eine Systemgruppe); das Installieren legt
            // fehlende Gruppen an.
            $target = (array) ($menu['target'] ?? []);

            if (($target['type'] ?? null) === 'data' && ! in_array((string) ($target['table'] ?? ''), $known, true)) {
                $this->fail("menus[{$i}].target.table", __('apps.definition.errors.unknown_table', ['table' => (string) ($target['table'] ?? '')]));
            }

            if (($target['type'] ?? null) === 'report' && ! in_array((string) ($target['report'] ?? ''), $reports, true)) {
                $this->fail("menus[{$i}].target.report", __('apps.definition.errors.unknown_report', ['report' => (string) ($target['report'] ?? '')]));
            }

            $paths[] = (string) ($menu['path'] ?? '');
        }

        return $paths;
    }

    /**
     * @param  array<int, mixed>  $links
     * @param  list<string>  $known  Tabellen der App (Quelle)
     * @param  list<string>  $reachable  dazu Schnittstellen anderer Apps (Ziel)
     */
    private function links(array $links, array $known, array $reachable): void
    {
        foreach ($links as $i => $link) {
            $this->key("report_links[{$i}].key", $link['key'] ?? null);

            foreach (['source' => [Str::before((string) ($link['source'] ?? ''), '.'), $known], 'target_table' => [(string) ($link['target_table'] ?? ''), $reachable]] as $part => [$table, $allowed]) {
                if (! in_array($table, $allowed, true)) {
                    $this->fail("report_links[{$i}].{$part}", __('apps.definition.errors.unknown_table', ['table' => $table]));
                }
            }
        }
    }

    /**
     * @param  array<int, mixed>  $roles
     * @param  list<string>  $known
     * @param  list<string>  $menus
     * @param  array<int, mixed>  $tables  Tabellen der Definition (Schlüssel der Tabellen und Felder für row_access)
     * @param  list<string>  $groups  Schlüssel der Gruppen (Startrecht je Gruppe, B-273 W4)
     */
    private function roles(array $roles, array $known, array $menus, array $tables, array $groups = []): void
    {
        $tableKeys = array_map('strval', array_filter(array_column($tables, 'key'), 'is_string'));
        $fieldKeys = [];

        foreach ($tables as $table) {
            foreach ((array) ($table['fields'] ?? []) as $field) {
                if (is_string($field['key'] ?? null)) {
                    $fieldKeys[] = $field['key'];
                }
            }
        }

        $roleKeys = array_map('strval', array_filter(array_column($roles, 'key'), 'is_string'));

        foreach ($roles as $i => $role) {
            $this->key("roles[{$i}].key", $role['key'] ?? null);

            if (blank($role['name'] ?? null)) {
                $this->fail("roles[{$i}].name", __('apps.definition.errors.missing'));
            }

            // Einschränkungen der Zeilenrechte (B-020 Z2d-d, Z3b): Tabelle und alle Felder beider Bäume (*sehen* `view`,
            // *ändern* `change`, mindestens einer) gehören zur Definition; die Bäume selbst prüft der Installer gegen die
            // angelegten Tabellen (RowFilterAnalyzer).
            foreach ((array) ($role['row_access'] ?? []) as $j => $restriction) {
                $path = "roles[{$i}].row_access[{$j}]";
                $restriction = (array) $restriction;
                $tableKey = (string) ($restriction['table'] ?? '');

                if (! in_array($tableKey, $tableKeys, true)) {
                    $this->fail("{$path}.table", __('apps.definition.errors.row_access_table', ['table' => $tableKey]));
                }

                $trees = array_filter(Arr::only($restriction, ['view', 'change']), static fn (mixed $tree): bool => $tree !== null);

                if ($trees === []) {
                    $this->fail("{$path}.view", __('apps.definition.errors.row_access_tree', ['table' => $tableKey]));
                }

                foreach ($trees as $kind => $tree) {
                    if (! is_array($tree) || $tree === []) {
                        $this->fail("{$path}.{$kind}", __('apps.definition.errors.row_access_tree', ['table' => $tableKey]));

                        continue;
                    }

                    foreach (array_diff(RowFilterKeys::fieldKeys($tree), $fieldKeys) as $missing) {
                        $this->fail("{$path}.{$kind}", __('apps.definition.errors.row_access_field', ['table' => $tableKey, 'field' => $missing]));
                    }

                    foreach (array_diff(RowFilterKeys::tableKeys($tree), $tableKeys) as $missing) {
                        $this->fail("{$path}.{$kind}", __('apps.definition.errors.row_access_table', ['table' => $missing]));
                    }

                    // has_role() (B-020 Z4): nur Rollen derselben Definition.
                    foreach (array_diff(RowFilterKeys::roleKeys($tree), $roleKeys) as $missing) {
                        $this->fail("{$path}.{$kind}", __('apps.definition.errors.row_access_role', ['table' => $tableKey, 'role' => $missing]));
                    }
                }
            }

            foreach ((array) ($role['permissions'] ?? []) as $j => $permission) {
                if (str_starts_with((string) $permission, DataPermissions::PREFIX)
                    && ! in_array(Str::beforeLast(Str::after((string) $permission, DataPermissions::PREFIX), '.'), $known, true)) {
                    $this->fail("roles[{$i}].permissions[{$j}]", __('apps.definition.errors.unknown_table', ['table' => (string) $permission]));
                }

                // Startrecht je Gruppe (B-273 W4, Nr. 108): nur Gruppen derselben Definition.
                if (str_starts_with((string) $permission, ProcessGroup::START_PERMISSION_PREFIX)
                    && ! in_array($group = Str::after((string) $permission, ProcessGroup::START_PERMISSION_PREFIX), $groups, true)) {
                    $this->fail("roles[{$i}].permissions[{$j}]", __('apps.definition.errors.automation_group', ['group' => $group]));
                }
            }

            foreach ((array) ($role['hidden_menus'] ?? []) as $j => $path) {
                if (! in_array((string) $path, $menus, true)) {
                    $this->fail("roles[{$i}].hidden_menus[{$j}]", __('apps.definition.errors.unknown_menu', ['menu' => (string) $path]));
                }
            }
        }
    }

    /**
     * Benötigte Schnittstellen anderer Apps: Liste von Apps mit Schlüssel und Tabellen mit Namen.
     *
     * @return list<string> Namen der benötigten Tabellen
     */
    private function requires(mixed $requires): array
    {
        if (! is_array($requires) || ! array_is_list($requires)) {
            $this->fail('requires', __('apps.definition.errors.list'));

            return [];
        }

        $names = [];

        foreach ($requires as $i => $entry) {
            foreach ((array) (is_array($entry) ? ($entry['tables'] ?? []) : []) as $j => $table) {
                $name = is_array($table) ? (string) ($table['name'] ?? '') : '';

                if ($name === '') {
                    $this->fail("requires[{$i}].tables[{$j}].name", __('apps.definition.errors.missing'));
                }

                $names[] = $name;
            }
        }

        return $names;
    }

    /** Stabiler Schlüssel: UUID, in der ganzen Definition eindeutig. */
    private function key(string $path, mixed $key): void
    {
        if (! is_string($key) || ! Str::isUuid($key)) {
            $this->fail($path, __('apps.definition.errors.key'));

            return;
        }

        if (isset($this->keys[$key])) {
            $this->fail($path, __('apps.definition.errors.duplicate', ['value' => $key]));
        }

        $this->keys[$key] = true;
    }

    private function fail(string $path, string $message): void
    {
        $this->errors[] = $path.': '.$message;
    }
}
