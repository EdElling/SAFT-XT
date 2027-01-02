<?php

declare(strict_types=1);

namespace App\Apps\Update;

use App\Apps\AppInterfaces;
use App\Apps\Definition\AppDefinition;
use App\Apps\Definition\AppDefinitionValidator;
use App\Apps\Definition\AppInstaller;
use App\Apps\Definition\DefinitionAutomations;
use App\Apps\Definition\References;
use App\Apps\PermissionScopes;
use App\DynamicData\Numbering\NumberConversion;
use App\DynamicData\Numbering\NumberPattern;
use App\DynamicData\Schema\FieldType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\RecordFile;
use App\Models\Report;
use App\Models\ReportLink;
use App\Models\Role;
use App\Models\User;
use App\Plugins\Context\SchemaExporter;
use App\Plugins\PluginRegistry;
use App\Services\DynamicSchemaService;
use App\Tasks\TaskRegistry;
use Throwable;

/**
 * Änderungsplan (B-107, Etappe 6): vergleicht über die stabilen Schlüssel drei Stände – Ausgangsstand (zuletzt
 * installiert bzw. aktualisiert), aktuellen Stand (aus der Datenbank) und Paket. Was nur das Paket ändert, wird
 * übernommen; was nur lokal geändert wurde, bleibt; was beide verschieden ändern, ist ein Konflikt (Vorauswahl
 * „behalten“). Ohne Ausgangsstand ist jede Abweichung ein Konflikt; Neues aus dem Paket wird trotzdem angelegt.
 *
 * Einstufung: sicher, heikel (Daten betroffen, z. B. Typ, Pflicht, technischer Name, Formel), zerstörend (Feld oder
 * Tabelle mit Daten löschen). Mit Daten wird beim Entfernen zuerst nur deaktiviert; Löschen ist ein eigener Schritt.
 */
final class ChangePlanner
{
    private const array APP_ATTRS = ['name', 'description', 'icon'];

    private const array TABLE_ATTRS = ['label', 'description', 'icon', 'is_active', 'personal', 'export_enabled', 'import_enabled', 'bulk_enabled', 'rules', 'details', 'is_shared', 'shared_fields'];

    private const array FIELD_ATTRS = ['name', 'label', 'description', 'type', 'options', 'validation_rules', 'is_required', 'is_unique', 'is_searchable', 'is_sortable', 'show_in_table', 'show_in_form', 'is_active', 'sort_order'];

    /** Weitere Teile: Liste in der Definition => [Objektart, verglichene Eigenschaften] */
    private const array OBJECTS = [
        'external_tables' => ['external_table', ['label', 'description', 'icon', 'connection', 'source', 'key_columns', 'allow', 'export_enabled', 'personal', 'fields']],
        'report_links' => ['report_link', ['label', 'source', 'target_table', 'target_field']],
        'reports' => ['report', ['name', 'description', 'is_shared', 'definition']],
        // Systemkennung (z. B. „Auswertungen“): Ein Paket kann sie einer Gruppe nachtragen (Abnahme 0.19, B5).
        'menus' => ['menu', ['label', 'icon', 'parent', 'permission_name', 'sort_order', 'is_active', 'target', 'system_key']],
        'roles' => ['role', ['name', 'permissions', 'hidden_menus', 'row_access']],
        'tasks' => ['task', ['name', 'type', 'parameters', 'frequency', 'interval_hours', 'at_time', 'weekday', 'is_active']],
        'documents' => ['document', ['name', 'table', 'recipient', 'body', 'file_name', 'language_field', 'file_field', 'email_to', 'email_subject', 'email_body', 'email_reply_to', 'qr_bill', 'formats', 'is_active', 'sort_order']],
        // Gruppen der Läufe und Prozesse (B-273 W3, Nr. 107): mit dem Teil „automations“.
        'automation_groups' => ['automation_group', DefinitionAutomations::GROUP_ATTRS],
        // Regeln, Läufe und Prozesse (B-142 P5.1): verglichen wird die freigegebene Version.
        'automations' => ['automation', DefinitionAutomations::ATTRS],
    ];

    public function __construct(
        private readonly AppDefinition $definitions,
        private readonly AppDefinitionValidator $validator,
        private readonly AppInstaller $installer,
        private readonly AppInterfaces $interfaces,
        private readonly PluginRegistry $plugins,
        private readonly DynamicSchemaService $service,
        private readonly TaskRegistry $tasks,
        private readonly DefinitionAutomations $automations,
    ) {}

    /** @var list<string> Tabellen und Felder, die es nur in SAFT gibt (seit dem Ausgangsstand angelegt; bleiben) */
    private array $local = [];

    /** @var list<string> Schlüssel lokaler Objekte, die ein Übernehmen-Schritt übernimmt (B-217; nicht entfernen) */
    private array $adopted = [];

    /** Gleichnamiges Objekt in SAFT passt nicht zum Paket (B-217): Das Aktualisieren ist gesperrt. */
    private bool $clash = false;

    /** Präfix der App (Namen neuer Rollen) */
    private string $prefix = '';

    /**
     * @param  array<string, mixed>  $target
     * @param  bool  $fromCurrent  Ergänzen durch den Assistenten · Gestalten (B-051 P6b.3a): der Stand von heute ist der
     *                             Ausgangsstand, jede Abweichung des Ziels ist gewollt. Sonst gälte ein lokal geänderter
     *                             Wert, den die Person auf den Wert des Pakets zurücksetzt, als zu bewahrende Anpassung.
     */
    public function plan(App $app, array $target, ?User $user = null, bool $fromCurrent = false): ChangePlan
    {
        $this->local = [];
        $this->adopted = [];
        $this->clash = false;
        $this->prefix = (string) ($app->prefix ?? '');
        $blockers = array_slice($this->validator->errors($target), 0, 20);

        if ($blockers !== []) {
            return new ChangePlan([], $blockers, [], $target);
        }

        if ((string) ($target['app']['key'] ?? '') !== (string) $app->uuid) {
            return new ChangePlan([], [__('apps.update.errors.other_app', ['app' => References::defaultLabel($target['app']['name'] ?? []), 'current' => (string) $app->name])], [], $target);
        }

        // Systemrechte wirken nur über ein Profil (B-187 A2, Nr. 60): aus Rollen des Pakets verworfen, als Hinweis genannt.
        $dropped = [];
        $target['roles'] = array_map(static function (array $role) use (&$dropped): array {
            [$kept, $system] = PermissionScopes::splitSystem((array) ($role['permissions'] ?? []));

            if ($system !== []) {
                $dropped[] = AppInstaller::systemRightsWarning((string) ($role['name'] ?? ''), $system);
            }

            return [...$role, 'permissions' => $kept];
        }, (array) ($target['roles'] ?? []));

        // Rollen in Regeln, Läufen und Prozessen mit den Namen in SAFT (B-142 P5.1); so steht es auch im Ausgangsstand.
        $target['automations'] = DefinitionAutomations::mapRoles((array) ($target['automations'] ?? []), DefinitionAutomations::roleNames($target['roles'], $this->prefix, $this->installer));
        $current = $this->definitions->build($app, AppDefinition::PARTS, $user);
        $current['automations'] = $this->automations->export($app, latest: true);
        $baseline = AppBaseline::query()->where('app_id', $app->id)->latest('id')->first();
        $base = $fromCurrent ? $current : ($baseline === null ? null : (array) $baseline->definition);
        [$requires, $missing, $notes] = $this->installer->requirements((array) ($target['requires'] ?? []));
        $warnings = [...$notes, ...$dropped];

        if ($base === null) {
            $warnings[] = __('apps.update.warnings.no_baseline');
        }

        $from = (string) ($app->version ?? '');
        $to = (string) ($target['app']['version'] ?? '');

        if ($to === '') {
            $warnings[] = __('apps.update.warnings.version_missing');
        } elseif ($from !== '' && version_compare($to, $from, '<=')) {
            $warnings[] = __('apps.update.warnings.version', ['from' => $from, 'to' => $to]);
        }

        foreach (array_keys((array) ($target['plugins'] ?? [])) as $plugin) {
            if (! $this->plugins->has((string) $plugin)) {
                $warnings[] = __('apps.install.warnings.plugin', ['plugin' => (string) $plugin]);
            }
        }

        $steps = [
            ...$this->appSteps($base['app'] ?? null, $current['app'], $target['app'], $base !== null),
            ...$this->tableSteps($base === null ? null : (array) ($base['tables'] ?? []), $current['tables'], (array) $target['tables']),
            ...$this->laterSteps($base, $current, $target),
        ];

        return new ChangePlan($steps, [...$missing, ...$this->clashBlockers()], $warnings, $target, $from !== '' ? $from : null, $baseline?->version, $base !== null, $requires, $this->local);
    }

    // --- App ---------------------------------------------------------------------------------------------------

    /**
     * @param  array<string, mixed>|null  $base
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $target
     * @return list<ChangeStep>
     */
    private function appSteps(?array $base, array $current, array $target, bool $hasBase): array
    {
        [$package, $conflicts] = $this->attrDiff($hasBase ? $base : null, $current, $target, self::APP_ATTRS, static fn (array $o, string $a): mixed => $o[$a] ?? null);
        $label = References::defaultLabel($target['name'] ?? []);

        return $this->split('app', ChangeStep::UPDATE, (string) $target['key'], $label, $package, $conflicts, $target);
    }

    // --- Tabellen und Felder -----------------------------------------------------------------------------------

    /**
     * @param  list<array<string, mixed>>|null  $base
     * @param  list<array<string, mixed>>  $current
     * @param  list<array<string, mixed>>  $target
     * @return list<ChangeStep>
     */
    private function tableSteps(?array $base, array $current, array $target): array
    {
        $bas = $base === null ? null : self::byKey($base);
        $cur = self::byKey($current);
        $tgt = self::byKey($target);
        $named = array_column($current, null, 'name');
        $steps = [];

        foreach ($tgt as $key => $table) {
            $label = self::label($table);

            if (! isset($cur[$key])) {
                // Gleichnamige Tabelle der App ohne Schlüssel des Pakets: übernehmen (B-217); sonst ist der Name vergeben.
                if (($local = $this->unbound($named[(string) $table['name']] ?? null, $tgt)) !== null) {
                    $steps = [...$steps, ...$this->adoptTable($key, $label, $table, $local)];

                    continue;
                }

                if (($taken = $this->tableTaken((string) $table['name'])) !== null) {
                    $steps[] = new ChangeStep('table:'.$key.':adopt', 'table', ChangeStep::ADOPT, $key, $label, conflict: true, target: $table, blocked: $taken);

                    continue;
                }

                // Lokal entfernt, im Paket noch da: nur bei Änderungen im Paket als Konflikt anbieten.
                if ($bas !== null && isset($bas[$key])) {
                    if (! self::same($bas[$key], $table)) {
                        $steps[] = new ChangeStep('table:'.$key, 'table', ChangeStep::CREATE, $key, $label, conflict: true, notes: [__('apps.update.notes.removed_locally')], target: $table);
                    }

                    continue;
                }

                $steps[] = new ChangeStep('table:'.$key, 'table', ChangeStep::CREATE, $key, $label, notes: [trans_choice('apps.update.notes.fields', count((array) $table['fields']), ['count' => count((array) $table['fields'])])], target: $table);

                continue;
            }

            $model = CustomTable::query()->where('name', (string) $cur[$key]['name'])->with('fields')->first();
            [$package, $conflicts] = $this->attrDiff($bas[$key] ?? null, $cur[$key], $table, self::TABLE_ATTRS, self::tableValue(...));

            foreach ([[$package, false], [$conflicts, true]] as [$changes, $conflict]) {
                if ($changes !== []) {
                    [$level, $notes, $blocked] = $this->tableRisk($changes, $model);
                    $steps[] = new ChangeStep('table:'.$key.($conflict ? ':conflict' : ''), 'table', ChangeStep::UPDATE, $key, $label, $changes, $level, $conflict, $notes, $table, blocked: $blocked);
                }
            }

            $steps = [...$steps, ...$this->fieldSteps($bas === null ? null : self::byKey((array) ($bas[$key]['fields'] ?? [])), self::byKey((array) $cur[$key]['fields']), self::byKey((array) $table['fields']), $key, $label, $model, $bas !== null && isset($bas[$key]))];
        }

        foreach ($cur as $key => $table) {
            if (isset($tgt[$key]) || in_array($key, $this->adopted, true)) {
                continue;
            }

            if ($bas !== null && ! isset($bas[$key])) {
                // Seit dem Ausgangsstand in SAFT angelegt: bleibt (nur als Hinweis).
                $this->local[] = __('apps.update.kind.table').' · '.self::label($table).' ('.trans_choice('apps.update.notes.rows', $rows = $this->count((string) $table['name']), ['count' => $rows]).')';

                continue;
            }

            $model = CustomTable::query()->where('name', (string) $table['name'])->with('fields')->first();
            $rows = $model === null ? 0 : $this->count($model->name);
            $conflict = $bas === null || ! self::same($bas[$key], $table);
            $blocked = $model !== null && $this->interfaces->usages($model) !== [] ? __('apps.update.notes.interface_used', ['usages' => implode(', ', $this->interfaces->usages($model))]) : null;
            $steps = [...$steps, ...$this->removal('table', $key, self::label($table), $rows, (bool) ($table['is_active'] ?? true), $conflict, $blocked, null)];
        }

        return $steps;
    }

    /**
     * @param  array<string, array<string, mixed>>|null  $bas
     * @param  array<string, array<string, mixed>>  $cur
     * @param  array<string, array<string, mixed>>  $tgt
     * @return list<ChangeStep>
     */
    private function fieldSteps(?array $bas, array $cur, array $tgt, string $tableKey, string $tableLabel, ?CustomTable $model, bool $tableInBase): array
    {
        $steps = [];
        $rows = $model === null ? 0 : $this->count($model->name);
        $named = array_column(array_values($cur), null, 'name');

        foreach ($tgt as $key => $field) {
            $label = $tableLabel.' › '.$field['name'];

            if (! isset($cur[$key])) {
                // Gleichnamiges Feld ohne Schlüssel des Pakets (B-217): übernehmen bzw. bei anderem Typ sperren.
                if (($local = $this->unbound($named[(string) $field['name']] ?? null, $tgt)) !== null) {
                    $steps = [...$steps, ...$this->adoptField($key, $label, $field, $local, $tableKey, $model)];

                    continue;
                }

                if ($bas !== null && isset($bas[$key])) {
                    if (! self::same($bas[$key], $field)) {
                        $steps[] = new ChangeStep('field:'.$key, 'field', ChangeStep::CREATE, $key, $label, conflict: true, notes: [__('apps.update.notes.removed_locally')], target: $field, table: $tableKey);
                    }

                    continue;
                }

                $required = ! empty($field['is_required']) && $rows > 0;
                $steps[] = new ChangeStep('field:'.$key, 'field', ChangeStep::CREATE, $key, $label, level: $required ? ChangeStep::RISKY : ChangeStep::SAFE,
                    notes: $required ? [__('apps.update.notes.required_new', ['count' => $rows])] : [], target: $field, table: $tableKey);

                continue;
            }

            [$package, $conflicts] = $this->attrDiff($bas[$key] ?? null, $cur[$key], $field, self::FIELD_ATTRS, self::fieldValue(...));

            foreach ([[$package, false], [$conflicts, true]] as [$changes, $conflict]) {
                if ($changes !== []) {
                    [$level, $notes, $blocked] = $this->fieldRisk($changes, $cur[$key], $model);
                    $steps[] = new ChangeStep('field:'.$key.($conflict ? ':conflict' : ''), 'field', ChangeStep::UPDATE, $key, $label, $changes, $level, $conflict, $notes, $field, $tableKey, $blocked);
                }
            }
        }

        foreach ($cur as $key => $field) {
            if (isset($tgt[$key]) || in_array($key, $this->adopted, true)) {
                continue;
            }

            if ($tableInBase && $bas !== null && ! isset($bas[$key])) {
                $values = $model === null ? 0 : $this->count($model->name, (string) $field['name']);
                $this->local[] = __('apps.update.kind.field').' · '.$tableLabel.' › '.$field['name'].' ('.trans_choice('apps.update.notes.values', $values, ['count' => $values]).')';

                continue;
            }

            $values = $model === null ? 0 : $this->count($model->name, (string) $field['name']);
            $conflict = $bas === null || ! isset($bas[$key]) || ! self::same($bas[$key], $field);
            $usages = $model === null ? [] : $this->interfaces->usages($model, (string) $field['name']);
            $blocked = $usages !== [] ? __('apps.update.notes.interface_used', ['usages' => implode(', ', $usages)]) : null;
            $steps = [...$steps, ...$this->removal('field', $key, $tableLabel.' › '.$field['name'], $values, (bool) ($field['is_active'] ?? true), $conflict, $blocked, $tableKey)];
        }

        return $steps;
    }

    // --- Gleichnamige lokale Objekte (B-217) -------------------------------------------------------------------

    /** Tabellenname schon vergeben (installationsweit eindeutig): Grund wie beim Installieren; sperrt das Aktualisieren. */
    private function tableTaken(string $name): ?string
    {
        $owner = CustomTable::query()->where('name', $name)->first();

        if ($owner === null) {
            return null;
        }

        $this->clash = true;
        $app = $owner->app_id === null ? null : App::query()->find($owner->app_id);

        return __('apps.install.errors.table_exists', ['table' => $name, 'app' => $app instanceof App ? $app->displayName() : __('apps.system')]);
    }

    /** @return list<string> Hinderungsgrund, wenn ein gleichnamiges Objekt nicht zum Paket passt */
    private function clashBlockers(): array
    {
        return $this->clash ? [__('apps.update.errors.adopt_blocked')] : [];
    }

    /**
     * Lokales Objekt gleichen Namens, das noch keinem Objekt des Pakets zugeordnet ist (sein Schlüssel steht nicht im
     * Paket und es wird nicht schon übernommen).
     *
     * @param  array<string, mixed>|null  $object
     * @param  array<string, array<string, mixed>>  $tgt
     * @return array<string, mixed>|null
     */
    private function unbound(?array $object, array $tgt): ?array
    {
        $key = (string) ($object['key'] ?? '');

        return $object === null || isset($tgt[$key]) || in_array($key, $this->adopted, true) ? null : $object;
    }

    /**
     * Tabelle übernehmen: Schlüssel zuordnen, Abweichungen als Konflikt, Felder über ihren Namen abgleichen. Felder nur in
     * SAFT bleiben (wie eigene Anpassungen).
     *
     * @param  array<string, mixed>  $table
     * @param  array<string, mixed>  $local
     * @return list<ChangeStep>
     */
    private function adoptTable(string $key, string $label, array $table, array $local): array
    {
        $this->adopted[] = (string) $local['key'];
        $model = CustomTable::query()->where('name', (string) $local['name'])->with('fields')->first();
        $rows = $model === null ? 0 : $this->count($model->name);
        $steps = [new ChangeStep('table:'.$key.':adopt', 'table', ChangeStep::ADOPT, $key, $label,
            notes: [trans_choice('apps.update.notes.rows', $rows, ['count' => $rows]), __('apps.update.notes.adopt')], target: $table, local: (string) $local['key'])];
        [, $conflicts] = $this->attrDiff(null, $local, $table, self::TABLE_ATTRS, self::tableValue(...));

        if ($conflicts !== []) {
            [$level, $notes, $blocked] = $this->tableRisk($conflicts, $model);
            $steps[] = new ChangeStep('table:'.$key.':conflict', 'table', ChangeStep::UPDATE, $key, $label, $conflicts, $level, true, $notes, $table, blocked: $blocked);
        }

        return [...$steps, ...$this->fieldSteps([], self::byKey((array) ($local['fields'] ?? [])), self::byKey((array) $table['fields']), $key, $label, $model, true)];
    }

    /**
     * Feld übernehmen: gleicher Typ (und verträgliche Optionen) bekommt den Schlüssel des Pakets, weitere Abweichungen
     * sind ein Konflikt (Vorauswahl „behalten“); sonst ein gesperrter Schritt, der das Aktualisieren sperrt.
     *
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $local
     * @return list<ChangeStep>
     */
    private function adoptField(string $key, string $label, array $field, array $local, string $tableKey, ?CustomTable $model): array
    {
        $this->adopted[] = (string) $local['key'];
        $values = $model === null ? 0 : $this->count($model->name, (string) $local['name']);
        $note = trans_choice('apps.update.notes.values', $values, ['count' => $values]);
        $mismatch = $this->fieldMismatch($local, $field, $model);

        if ($mismatch !== null) {
            $this->clash = true;

            return [new ChangeStep('field:'.$key.':adopt', 'field', ChangeStep::ADOPT, $key, $label, level: ChangeStep::RISKY, conflict: true, notes: [$note],
                target: $field, table: $tableKey, blocked: $mismatch.' '.__('apps.update.notes.adopt_rename'), local: (string) $local['key'])];
        }

        $steps = [new ChangeStep('field:'.$key.':adopt', 'field', ChangeStep::ADOPT, $key, $label, notes: [$note, __('apps.update.notes.adopt')],
            target: $field, table: $tableKey, local: (string) $local['key'])];
        [, $conflicts] = $this->attrDiff(null, $local, $field, self::FIELD_ATTRS, self::fieldValue(...));

        if ($conflicts !== []) {
            [$level, $notes, $blocked] = $this->fieldRisk($conflicts, $local, $model);
            $steps[] = new ChangeStep('field:'.$key.':conflict', 'field', ChangeStep::UPDATE, $key, $label, $conflicts, $level, true, $notes, $field, $tableKey, $blocked);
        }

        return $steps;
    }

    /**
     * Passt das Feld des Pakets zum gleichnamigen Feld in SAFT? Nein bei anderem Typ, anderer Zieltabelle einer
     * Verknüpfung oder Einstellungen, die die Spalte mit ihren Daten nicht verträgt (Länge, Nachkommastellen, Muster –
     * dieselbe Prüfung wie im Table-Designer). Alles Übrige ist ein Konflikt.
     *
     * @param  array<string, mixed>  $local
     * @param  array<string, mixed>  $field
     */
    private function fieldMismatch(array $local, array $field, ?CustomTable $model): ?string
    {
        $name = (string) $field['name'];
        [$from, $to] = [(string) ($local['type'] ?? ''), (string) ($field['type'] ?? '')];
        $type = static fn (string $t): string => FieldType::tryFrom($t)?->label() ?? $t;

        if ($from !== $to) {
            return __('apps.update.notes.adopt_type', ['name' => $name, 'local' => $type($from), 'package' => $type($to)]);
        }

        [$options, $target] = [(array) self::fieldValue($local, 'options'), (array) self::fieldValue($field, 'options')];

        if ($to === FieldType::Relation->value && ($options['table'] ?? null) !== ($target['table'] ?? null)) {
            return __('apps.update.notes.adopt_relation', ['name' => $name, 'local' => (string) ($options['table'] ?? '–'), 'package' => (string) ($target['table'] ?? '–')]);
        }

        $column = $model?->fields->firstWhere('name', (string) $local['name']);

        if ($column instanceof CustomField && in_array($to, [FieldType::String->value, FieldType::Url->value, FieldType::Decimal->value, FieldType::Number->value], true) && ! self::same($options, $target)) {
            $problem = $this->service->fieldChangeProblem($column, ['options' => $target]);

            if ($problem !== null) {
                return __('apps.update.notes.adopt_options', ['name' => $name, 'problem' => $problem]);
            }
        }

        return null;
    }

    /**
     * Rolle bzw. Menü übernehmen (gleicher Name bzw. Pfad in der App): Schlüssel zuordnen, Abweichungen als Konflikt.
     *
     * @param  list<string>  $attrs
     * @param  array<string, mixed>  $object
     * @param  array<string, mixed>  $local
     * @param  callable(array<string, mixed>, string): mixed  $value
     * @return list<ChangeStep>
     */
    private function adoptObject(string $kind, string $key, string $label, array $object, array $local, array $attrs, callable $value): array
    {
        $this->adopted[] = (string) $local['key'];
        $steps = [new ChangeStep("{$kind}:{$key}:adopt", $kind, ChangeStep::ADOPT, $key, $label, notes: [__('apps.update.notes.adopt')], target: $object, local: (string) $local['key'])];
        // Gleicher Pfad heisst gleiche Gruppe; ihr Schlüssel kann noch der lokale sein.
        [, $conflicts] = $this->attrDiff(null, $local, $object, $kind === 'menu' ? array_values(array_diff($attrs, ['parent'])) : $attrs, $value);

        if ($conflicts !== []) {
            [$level, $notes] = $this->objectRisk($kind, $conflicts, (string) $local['key']);
            $steps[] = new ChangeStep("{$kind}:{$key}:conflict", $kind, ChangeStep::UPDATE, $key, $label, $conflicts, $level, true, $notes, $object);
        }

        return $steps;
    }

    /**
     * Entfernen: mit Daten zuerst deaktivieren (heikel, vorgewählt) und Löschen als eigener, zerstörender Schritt; ohne
     * Daten nur Löschen (heikel).
     *
     * @return list<ChangeStep>
     */
    private function removal(string $kind, string $key, string $label, int $count, bool $active, bool $conflict, ?string $blocked, ?string $table): array
    {
        $note = $kind === 'table'
            ? trans_choice('apps.update.notes.rows', $count, ['count' => $count])
            : trans_choice('apps.update.notes.values', $count, ['count' => $count]);
        $steps = [];

        if ($count > 0 && $active) {
            $steps[] = new ChangeStep("{$kind}:{$key}:deactivate", $kind, ChangeStep::DEACTIVATE, $key, $label, level: ChangeStep::RISKY, conflict: $conflict, notes: [$note, __('apps.update.notes.data_kept')], table: $table, blocked: $blocked);
        }

        $steps[] = new ChangeStep("{$kind}:{$key}:delete", $kind, ChangeStep::DELETE, $key, $label, level: $count > 0 ? ChangeStep::DESTRUCTIVE : ChangeStep::RISKY, conflict: $conflict, notes: [$note], table: $table, blocked: $blocked);

        return $steps;
    }

    // --- Einstufung --------------------------------------------------------------------------------------------

    /**
     * @param  list<array{attr: string, from: mixed, to: mixed}>  $changes
     * @return array{0: string, 1: list<string>, 2: string|null}
     */
    private function tableRisk(array $changes, ?CustomTable $model): array
    {
        $level = ChangeStep::SAFE;
        $notes = [];
        $blocked = null;

        foreach ($changes as ['attr' => $attr, 'from' => $from, 'to' => $to]) {
            if ($attr === 'rules') {
                $level = ChangeStep::RISKY;
                $notes[] = __('apps.update.notes.rules');
            } elseif ($attr === 'is_active' && $to === false) {
                $level = ChangeStep::RISKY;
                $notes[] = __('apps.update.notes.deactivate');
            } elseif (in_array($attr, ['is_shared', 'shared_fields'], true)) {
                $removed = $attr === 'is_shared' ? ($to === false ? ['*'] : []) : array_values(array_diff((array) $from, (array) $to));

                if ($removed !== [] && $model !== null) {
                    $used = $removed === ['*'] ? $this->interfaces->usages($model) : array_merge(...array_map(fn (string $f): array => $this->interfaces->usages($model, $f), $removed));
                    $blocked = $used !== [] ? __('apps.update.notes.interface_used', ['usages' => implode(', ', array_unique($used))]) : $blocked;
                    $level = ChangeStep::RISKY;
                    $notes[] = __('apps.update.notes.interface_version');
                }
            }
        }

        if ($blocked === null && $model !== null && collect($changes)->contains(static fn (array $c): bool => $c['attr'] === 'is_active' && $c['to'] === false) && $this->interfaces->usages($model) !== []) {
            $blocked = __('apps.update.notes.interface_used', ['usages' => implode(', ', $this->interfaces->usages($model))]);
        }

        return [$level, array_values(array_unique($notes)), $blocked];
    }

    /**
     * @param  list<array{attr: string, from: mixed, to: mixed}>  $changes
     * @param  array<string, mixed>  $current
     * @return array{0: string, 1: list<string>, 2: string|null}
     */
    private function fieldRisk(array $changes, array $current, ?CustomTable $model): array
    {
        $level = ChangeStep::SAFE;
        $notes = [];
        $column = (string) $current['name'];
        $structural = false;

        foreach ($changes as ['attr' => $attr, 'from' => $from, 'to' => $to]) {
            $risky = match ($attr) {
                'name' => __('apps.update.notes.rename', ['from' => (string) $from, 'to' => (string) $to]),
                'type' => trans_choice('apps.update.notes.type', $values = $this->count((string) $model?->name, $column), ['count' => $values]),
                'is_required' => $to === true && ($empty = $this->count((string) $model?->name) - $this->count((string) $model?->name, $column)) > 0
                    ? trans_choice('apps.update.notes.required', $empty, ['count' => $empty]) : null,
                'is_unique' => $to === true && $this->duplicates((string) $model?->name, $column) ? __('apps.update.notes.duplicates') : null,
                'is_active' => $to === false ? __('apps.update.notes.deactivate') : null,
                'validation_rules' => ($broken = $this->ruleViolations((string) $model?->name, $column, (array) $to)) > 0
                    ? trans_choice('apps.update.notes.field_rules', $broken, ['count' => $broken]) : null,
                'options' => $this->optionsRisk((array) $from, (array) $to, (string) ($current['type'] ?? '')),
                default => null,
            };

            if ($risky !== null) {
                $level = ChangeStep::RISKY;
                $notes[] = $risky;
            }

            $structural = $structural || in_array($attr, ['name', 'type'], true) || ($attr === 'is_active' && $to === false);
        }

        // Umstellen auf Nummernkreis (B-135, N2): dieselbe Analyse wie die Vorschau im Feldformular.
        $note = $this->numberConversionNote($changes, $current, $model);

        if ($note !== null) {
            $notes[] = $note;
        }

        $usages = $structural && $model !== null ? $this->interfaces->usages($model, $column) : [];

        if ($usages !== []) {
            return [$level, $notes, __('apps.update.notes.interface_used', ['usages' => implode(', ', $usages)])];
        }

        // Typ bzw. Optionen: geht das mit den vorhandenen Daten (wie im Table-Designer)?
        $field = $model?->fields->firstWhere('name', $column);
        $data = array_column(array_values(array_filter($changes, static fn (array $c): bool => in_array($c['attr'], ['type', 'options'], true))), 'to', 'attr');

        return [$level, $notes, $field !== null && $data !== [] ? $this->service->fieldChangeProblem($field, $data) : null];
    }

    /**
     * @param  list<array{attr: string, from: mixed, to: mixed}>  $changes
     * @param  array<string, mixed>  $current
     */
    private function numberConversionNote(array $changes, array $current, ?CustomTable $model): ?string
    {
        $to = array_column($changes, 'to', 'attr');
        $field = $model?->fields->firstWhere('name', (string) $current['name']);

        if (($to['type'] ?? null) !== FieldType::Number->value || ! $field instanceof CustomField || $field->type === FieldType::Number) {
            return null;
        }

        try {
            $pattern = NumberPattern::fromOptions((array) ($to['options'] ?? $current['options'] ?? []));
            $analysis = app(NumberConversion::class)->analyze($model, $field->name, $pattern, $field->type);
        } catch (BusinessRuleException) {
            return null; // ungültiges Muster: meldet fieldChangeProblem
        }

        return __('apps.update.notes.number_conversion', ['summary' => $analysis->summary()]);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return array<int|string, mixed>
     */
    private static function sorted(array $values): array
    {
        ksort($values);

        return $values;
    }

    /**
     * @param  array<string, mixed>  $from
     * @param  array<string, mixed>  $to
     */
    private function optionsRisk(array $from, array $to, string $type): ?string
    {
        if ($type === FieldType::Relation->value && ($from['table'] ?? null) !== ($to['table'] ?? null)) {
            return __('apps.update.notes.relation_target', ['table' => (string) ($to['table'] ?? '–')]);
        }

        if ($type === FieldType::Computed->value && ($from['formula'] ?? null) !== ($to['formula'] ?? null)) {
            return __('apps.update.notes.formula');
        }

        // Nummernkreis (B-135): vorhandene Nummern bleiben, neue erscheinen nach dem neuen Muster.
        if ($type === FieldType::Number->value && [$from['pattern'] ?? null, $from['reset'] ?? null] !== [$to['pattern'] ?? null, $to['reset'] ?? null]) {
            return __('apps.update.notes.number_pattern', ['pattern' => (string) ($to['pattern'] ?? '–')]);
        }

        // Gruppe bzw. Kurzzeichen geändert (N4): neue Nummern zählen je neuem Kurzzeichen, vorhandene bleiben.
        $group = static fn (array $o): array => [$o[NumberPattern::GROUP_FIELD] ?? null, self::sorted((array) ($o[NumberPattern::GROUP_CODES] ?? []))];

        if ($type === FieldType::Number->value && $group($from) !== $group($to)) {
            return __('apps.update.notes.number_group', ['field' => (string) ($to[NumberPattern::GROUP_FIELD] ?? '–')]);
        }

        $values = static fn (array $o): array => array_map(static fn (mixed $c): string => (string) (is_array($c) ? ($c['value'] ?? '') : $c), (array) ($o['options'] ?? []));
        $removed = array_diff($values($from), $values($to));

        return $type === FieldType::Select->value && $removed !== [] ? __('apps.update.notes.choices_removed', ['values' => implode(', ', $removed)]) : null;
    }

    /** Anzahl Datensätze bzw. Werte (nicht leer) einer Spalte; 0, wenn die Tabelle fehlt. */
    private function count(string $table, ?string $column = null): int
    {
        if ($table === '') {
            return 0;
        }

        try {
            $query = DynamicRecord::forTableName($table)->newQuery()->withoutRowAccess();

            return $column === null ? $query->count() : $query->whereNotNull($column)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * Wie viele vorhandene Werte verletzen die (neuen) Feldregeln – min/max, Länge, E-Mail, URL? Geprüft in PHP (keine
     * Datenbankfunktionen), seitenweise.
     *
     * @param  array<string, mixed>  $rules
     */
    private function ruleViolations(string $table, string $column, array $rules): int
    {
        $rules = array_intersect_key($rules, array_flip(['min', 'max', 'min_length', 'max_length', 'email', 'url']));

        if ($table === '' || $rules === []) {
            return 0;
        }

        $broken = 0;

        try {
            foreach (DynamicRecord::forTableName($table)->newQuery()->withoutRowAccess()->whereNotNull($column)->orderBy('id')->select(['id', $column])->lazy(1000) as $record) {
                $value = $record->getAttribute($column);
                $text = (string) $value;
                $length = mb_strlen($text);
                $broken += (int) (
                    (isset($rules['min']) && is_numeric($value) && $value < $rules['min'])
                    || (isset($rules['max']) && is_numeric($value) && $value > $rules['max'])
                    || (isset($rules['min_length']) && $length < (int) $rules['min_length'])
                    || (isset($rules['max_length']) && $length > (int) $rules['max_length'])
                    || (! empty($rules['email']) && $text !== '' && filter_var($text, FILTER_VALIDATE_EMAIL) === false)
                    || (! empty($rules['url']) && $text !== '' && filter_var($text, FILTER_VALIDATE_URL) === false)
                );
            }
        } catch (Throwable) {
            return 0;
        }

        return $broken;
    }

    private function duplicates(string $table, string $column): bool
    {
        try {
            $query = DynamicRecord::forTableName($table)->newQuery()->withoutRowAccess()->whereNotNull($column);

            return $query->clone()->count() > $query->clone()->distinct()->count($column);
        } catch (Throwable) {
            return false;
        }
    }

    // --- Weitere Teile: Verknüpfungen, Auswertungen, Menüs, Rollen, Aufgaben, angebundene Tabellen, Handbuch ------

    /**
     * Je Objekt und Eigenschaft wie bei Tabellen und Feldern. Teile, die das Paket nicht enthält (ältere Dateien ohne
     * „parts“: leere Liste), bleiben unberührt.
     *
     * @param  array<string, mixed>|null  $base
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $target
     * @return list<ChangeStep>
     */
    private function laterSteps(?array $base, array $current, array $target): array
    {
        $parts = (array) ($target['parts'] ?? []);
        $steps = [];

        foreach (self::OBJECTS as $list => [$kind, $attrs]) {
            $optional = in_array($list, ['reports', 'roles', 'tasks', 'documents', 'automations', 'automation_groups'], true);
            $part = $list === 'automation_groups' ? 'automations' : $list;

            if ($optional && ! in_array($part, $parts, true) && (array) ($target[$list] ?? []) === []) {
                continue;
            }

            // Menüs: Elterngruppe über ihren Schlüssel vergleichen – eine umbenannte Gruppe verschiebt ihre Einträge nicht.
            // Rollen: ausgeblendete Menüs ebenso über Schlüssel – ein umbenanntes Menü ändert die Rolle nicht (Nr. 71);
            // Rechte und ausgeblendete Menüs als Menge, unabhängig von der Reihenfolge im Paket (B-294).
            // Dokumentvorlagen: ältere Definitionen ohne „formats“ (vor D4b) gelten als PDF.
            $objects = static fn (?array $definition): array => match ($list) {
                'menus' => self::withParentKeys((array) ($definition[$list] ?? [])),
                'roles' => self::canonicalRoles((array) ($definition[$list] ?? []), (array) ($definition['menus'] ?? [])),
                'documents' => array_map(static fn (mixed $d): mixed => is_array($d) ? ['formats' => 'pdf', ...$d] : $d, (array) ($definition[$list] ?? [])),
                default => (array) ($definition[$list] ?? []),
            };

            $steps = [...$steps, ...$this->objectSteps(
                $kind,
                $attrs,
                $base === null ? null : self::byKey($objects($base)),
                self::byKey($objects($current)),
                self::byKey($objects($target)),
                $target,
                $base,
            )];
        }

        // Handbuch je Sprache (Schlüssel = Sprache).
        $manual = static fn (?array $d): array => collect((array) (($d['app'] ?? [])['manual'] ?? []))
            ->mapWithKeys(static fn (mixed $content, string|int $locale): array => [(string) $locale => ['key' => (string) $locale, 'content' => $content]])->all();

        if (in_array('manual', $parts, true) || $manual($target) !== []) {
            $steps = [...$steps, ...$this->objectSteps('manual', ['content'], $base === null ? null : $manual($base), $manual($current), $manual($target), $target, $base)];
        }

        return $steps;
    }

    /**
     * Rollen zum Vergleich: Rechte als Menge (eindeutig, sortiert; B-294) und die Schlüssel der ausgeblendeten Menüs
     * („hidden_menu_keys“, sortiert; ausserhalb der App: der Pfad).
     *
     * @param  list<array<string, mixed>>  $roles
     * @param  list<array<string, mixed>>  $menus
     * @return list<array<string, mixed>>
     */
    private static function canonicalRoles(array $roles, array $menus): array
    {
        $keys = array_column($menus, 'key', 'path');

        return array_map(static function (mixed $role) use ($keys): mixed {
            if (! is_array($role)) {
                return $role;
            }

            $hidden = array_map(static fn (mixed $path): string => (string) ($keys[(string) $path] ?? $path), (array) ($role['hidden_menus'] ?? []));
            sort($hidden);
            $permissions = array_values(array_unique(array_map(strval(...), (array) ($role['permissions'] ?? []))));
            sort($permissions);

            return [...$role, 'permissions' => $permissions, 'hidden_menu_keys' => $hidden];
        }, $roles);
    }

    /**
     * Menüs mit dem Schlüssel ihrer Elterngruppe („parent_key“; ausserhalb der App: der Pfad).
     *
     * @param  list<array<string, mixed>>  $menus
     * @return list<array<string, mixed>>
     */
    private static function withParentKeys(array $menus): array
    {
        $keys = array_column($menus, 'key', 'path');

        return array_map(static fn (array $m): array => [...$m, 'parent_key' => $m['parent'] === null ? null : ($keys[$m['parent']] ?? $m['parent'])], $menus);
    }

    /**
     * @param  list<string>  $attrs
     * @param  array<string, array<string, mixed>>|null  $bas
     * @param  array<string, array<string, mixed>>  $cur
     * @param  array<string, array<string, mixed>>  $tgt
     * @param  array<string, mixed>  $target  ganze Definition des Pakets
     * @param  array<string, mixed>|null  $base  ganzer Ausgangsstand
     * @return list<ChangeStep>
     */
    private function objectSteps(string $kind, array $attrs, ?array $bas, array $cur, array $tgt, array $target, ?array $base): array
    {
        $steps = [];
        // Elterngruppe über den Schlüssel vergleichen, anzeigen und ausführen über den Pfad.
        // Ausgeblendete Menüs einer Rolle ebenso über die Schlüssel der Menüs.
        $value = static fn (array $o, string $a): mixed => match (true) {
            $a === 'parent' && array_key_exists('parent_key', $o) => $o['parent_key'],
            $a === 'hidden_menus' && array_key_exists('hidden_menu_keys', $o) => $o['hidden_menu_keys'],
            default => $o[$a] ?? null,
        };

        // Rollen und Automatisierungen über den Namen (fachlicher Schlüssel), Menüs über den Pfad (B-217).
        $named = match ($kind) {
            'role', 'automation' => array_column(array_values($cur), null, 'name'),
            'menu' => array_column(array_values($cur), null, 'path'),
            default => [],
        };

        foreach ($tgt as $key => $object) {
            $label = self::objectLabel($kind, $object);

            if (! isset($cur[$key])) {
                // Nur Rollen, Automatisierungen und Menüs haben einen Namen bzw. Pfad zum Übernehmen (bei Gruppen ist name je Sprache).
                $lookup = $named === [] ? null : ($kind === 'menu' ? (string) ($object['path'] ?? '') : (string) ($object['name'] ?? ''));

                if (($local = $this->unbound($lookup === null ? null : ($named[$lookup] ?? null), $tgt)) !== null) {
                    $steps = [...$steps, ...$this->adoptObject($kind, $key, $label, $object, $local, $attrs, $value)];

                    continue;
                }

                if ($bas !== null && isset($bas[$key])) {
                    if (! self::same($bas[$key], $object)) {
                        $steps[] = new ChangeStep("{$kind}:{$key}", $kind, ChangeStep::CREATE, $key, $label, conflict: true, notes: [__('apps.update.notes.removed_locally')], target: $object);
                    }

                    continue;
                }

                // Name ausserhalb der App vergeben: Die Rolle bekommt das Präfix der App (wie beim Installieren).
                $taken = $kind === 'role' && Role::query()->where('name', (string) ($object['name'] ?? ''))->exists()
                    ? [__('apps.update.notes.role_taken', ['role' => (string) $object['name'], 'new' => $this->installer->roleName((string) $object['name'], $this->prefix)])] : [];
                $steps[] = new ChangeStep("{$kind}:{$key}", $kind, ChangeStep::CREATE, $key, $label, notes: $taken, target: $object, blocked: $this->createBlocked($kind, $object));

                continue;
            }

            [$package, $conflicts] = $this->attrDiff($bas[$key] ?? null, $cur[$key], $object, $attrs, $value);
            $paths = static fn (array $changes): array => array_map(static fn (array $c): array => in_array($c['attr'], ['parent', 'hidden_menus'], true)
                ? [...$c, 'from' => $cur[$key][$c['attr']] ?? null, 'to' => $object[$c['attr']] ?? null] : $c, $changes);

            foreach ([[$paths($package), false], [$paths($conflicts), true]] as [$changes, $conflict]) {
                if ($changes !== []) {
                    [$level, $notes] = $this->objectRisk($kind, $changes, $key);
                    $steps[] = new ChangeStep("{$kind}:{$key}".($conflict ? ':conflict' : ''), $kind, ChangeStep::UPDATE, $key, $label, $changes, $level, $conflict, $notes, $object);
                }
            }
        }

        foreach ($cur as $key => $object) {
            if (isset($tgt[$key]) || in_array($key, $this->adopted, true)) {
                continue;
            }

            if ($bas !== null && ! isset($bas[$key])) {
                $this->local[] = __('apps.update.kind.'.$kind).' · '.self::objectLabel($kind, $object);

                continue;
            }

            [$notes, $blocked, $level] = [...$this->objectRemoval($kind, $key, $object, $target, $base), ChangeStep::RISKY];

            // Rolle mit Mitgliedern: Personen verlieren den Zugang – wie Löschen mit Daten nur auf ausdrückliche Wahl.
            if ($kind === 'role' && ($members = $this->members($key)) > 0) {
                $level = ChangeStep::DESTRUCTIVE;
                $notes[] = trans_choice('apps.update.notes.role_members', $members, ['count' => $members]);
            }

            // Automatisierung: deaktivieren (vorgewählt), Löschen als eigener Schritt nur ohne offene Instanzen (B-142 P5.1).
            if ($kind === 'automation') {
                $steps = [...$steps, ...$this->automationRemoval($key, $object, $bas === null || ! self::same($bas[$key], $object))];

                continue;
            }

            // Angebundene Tabelle: nur deaktivieren; die Anbindung entfernt man im Table-Connector.
            $action = $kind === 'external_table' ? ChangeStep::DEACTIVATE : ChangeStep::DELETE;
            $steps[] = new ChangeStep("{$kind}:{$key}:".($action === ChangeStep::DELETE ? 'delete' : 'deactivate'), $kind, $action, $key, self::objectLabel($kind, $object), level: $level,
                conflict: $bas === null || ! self::same($bas[$key], $object), notes: $kind === 'external_table' ? [...$notes, __('apps.update.notes.external_kept')] : $notes, blocked: $blocked);
        }

        return $steps;
    }

    /**
     * @param  list<array{attr: string, from: mixed, to: mixed}>  $changes
     * @return array{0: string, 1: list<string>}
     */
    private function objectRisk(string $kind, array $changes, string $key = ''): array
    {
        $notes = [];

        foreach ($changes as ['attr' => $attr, 'from' => $from, 'to' => $to]) {
            $note = match (true) {
                $kind === 'report_link' && in_array($attr, ['source', 'target_table', 'target_field'], true) => __('apps.update.notes.link_target'),
                $kind === 'menu' && $attr === 'parent' => __('apps.update.notes.menu_moved', ['from' => (string) ($from ?? '–'), 'to' => (string) ($to ?? '–')]),
                // Rechte entziehen: Mitglieder verlieren Zugriff.
                $kind === 'role' && $attr === 'permissions' && array_diff((array) $from, (array) $to) !== [] => trans_choice('apps.update.notes.role_revoked', $members = $this->members($key), ['count' => $members]),
                $kind === 'role' && $attr === 'name' => __('apps.update.notes.role_renamed'),
                // Neues Dokument: eine neue Version als Entwurf, die freigegebene läuft weiter (B-142 P5.1).
                $kind === 'automation' && $attr === 'document' => __('apps.update.notes.automation_draft'),
                // Einschränkungen der Zeilenrechte ändern sich: heikel (B-020 Z2d, Nr. 40).
                $kind === 'role' && $attr === 'row_access' => trans_choice('apps.update.notes.row_access', $members = $this->members($key), ['count' => $members]),
                // Schreiben auf eine angebundene Tabelle einschalten.
                $kind === 'external_table' && $attr === 'allow' && collect((array) $to)->contains(static fn (mixed $on, string $right): bool => (bool) $on && empty(((array) $from)[$right])) => __('apps.update.notes.external_write'),
                // Quelle, Verbindung, Schlüssel: ändert das Aktualisieren nicht.
                $kind === 'external_table' && in_array($attr, ['connection', 'source', 'key_columns'], true) => __('apps.update.notes.external_source'),
                default => null,
            };

            if ($note !== null) {
                $notes[] = $note;
            }
        }

        return [$notes === [] ? ChangeStep::SAFE : ChangeStep::RISKY, array_values(array_unique($notes))];
    }

    /** Anzahl Personen mit der Rolle (Schlüssel). */
    private function members(string $key): int
    {
        $role = Role::query()->where('uuid', $key)->first();

        return $role === null ? 0 : $role->users()->count();
    }

    /**
     * Automatisierung, die das Paket nicht mehr enthält: deaktivieren (heikel, vorgewählt); Löschen zerstörend und nur
     * ohne offene Instanzen. Instanzen und ihr Protokoll bleiben beim Löschen ohne Definition erhalten.
     *
     * @param  array<string, mixed>  $object
     * @return list<ChangeStep>
     */
    private function automationRemoval(string $key, array $object, bool $conflict): array
    {
        $definition = ProcessDefinition::query()->where('uuid', $key)->first();
        $label = self::objectLabel('automation', $object);
        $steps = [];

        if ($definition?->is_active) {
            $steps[] = new ChangeStep("automation:{$key}:deactivate", 'automation', ChangeStep::DEACTIVATE, $key, $label, level: ChangeStep::RISKY, conflict: $conflict,
                notes: [__('apps.update.notes.automation_deactivate')]);
        }

        $open = $definition === null ? 0 : $definition->instances()->whereIn('status', ProcessInstance::OPEN)->count();
        $steps[] = new ChangeStep("automation:{$key}:delete", 'automation', ChangeStep::DELETE, $key, $label, level: ChangeStep::DESTRUCTIVE, conflict: $conflict,
            blocked: $open > 0 ? trans_choice('apps.update.notes.automation_open', $open, ['count' => $open]) : null);

        return $steps;
    }

    /** Neues Objekt, das sich nicht anlegen lässt: Aufgabe einer unbekannten Art oder mit fehlendem Ziel. */
    private function createBlocked(string $kind, array $object): ?string
    {
        // Fachlicher Schlüssel einer Automatisierung ist installationsweit eindeutig (wie beim Installieren).
        if ($kind === 'automation' && ($owner = ProcessDefinition::query()->where('key', (string) ($object['name'] ?? ''))->first()) !== null) {
            return __('apps.install.errors.automation_exists', ['name' => (string) $object['name'], 'app' => $owner->app->displayName()]);
        }

        // Tabellennamen sind installationsweit eindeutig (B-217): wie beim Installieren sperren.
        if ($kind === 'external_table' && ($taken = $this->tableTaken((string) ($object['name'] ?? ''))) !== null) {
            return $taken;
        }

        if ($kind !== 'task') {
            return null;
        }

        if (! $this->tasks->has((string) ($object['type'] ?? ''))) {
            return __('apps.install.warnings.task_type', ['task' => (string) ($object['name'] ?? $object['type'] ?? '')]);
        }

        return $this->installer->taskParameters((array) ($object['parameters'] ?? [])) === null ? __('apps.update.notes.task_target') : null;
    }

    /**
     * Gründe und Sperre beim Entfernen: Verknüpfung, die eine bleibende Auswertung nutzt; Menügruppe mit bleibenden
     * Einträgen; Menüeinträge auf eine Auswertung.
     *
     * @param  array<string, mixed>  $object
     * @param  array<string, mixed>  $target
     * @param  array<string, mixed>|null  $base
     * @return array{0: list<string>, 1: string|null}
     */
    private function objectRemoval(string $kind, string $key, array $object, array $target, ?array $base): array
    {
        if ($kind === 'report_link') {
            $link = ReportLink::query()->where('uuid', $key)->first();
            $reference = 'link:'.$object['source'].'>'.$object['target_table'];
            $targetReports = self::byKey((array) ($target['reports'] ?? []));
            $baseReports = $base === null ? [] : self::byKey((array) ($base['reports'] ?? []));
            $users = $link === null ? collect() : Report::query()->get()->filter(static fn (Report $r): bool => collect((array) (($r->definition ?? [])['fields'] ?? []))
                ->contains(static fn (mixed $f): bool => is_array($f) && in_array(-$link->id, array_map('intval', (array) ($f['path'] ?? [])), true)));
            $staying = $users->filter(static function (Report $r) use ($targetReports, $baseReports, $reference): bool {
                $packaged = $targetReports[(string) $r->uuid] ?? null;

                // Im Paket: bleibt die Auswertung bei dieser Verknüpfung? Sonst eigene Auswertung in SAFT (bleibt).
                return $packaged !== null
                    ? collect((array) (($packaged['definition'] ?? [])['fields'] ?? []))->contains(static fn (mixed $f): bool => is_array($f) && in_array($reference, (array) ($f['path'] ?? []), true))
                    : ! isset($baseReports[(string) $r->uuid]);
            });

            return [[], $staying->isEmpty() ? null : __('apps.update.notes.link_used', ['reports' => $staying->pluck('name')->implode(', ')])];
        }

        if ($kind === 'menu') {
            $menu = Menu::query()->where('uuid', $key)->first();
            $packaged = self::byKey((array) ($target['menus'] ?? []));
            $based = $base === null ? [] : self::byKey((array) ($base['menus'] ?? []));
            // Einträge darunter, die bleiben (im Paket oder nur in SAFT), sperren das Entfernen der Gruppe.
            $staying = $menu === null ? collect() : Menu::query()->where('parent_id', $menu->id)->get()
                ->filter(static fn (Menu $m): bool => isset($packaged[(string) $m->uuid]) || ! isset($based[(string) $m->uuid]));

            return [[], $staying->isEmpty() ? null
                : __('apps.update.notes.menu_children', ['menus' => $staying->map(static fn (Menu $m): string => References::defaultLabel($m->getTranslations('label')))->implode(', ')])];
        }

        if ($kind === 'document') {
            // Erzeugte Dokumente bleiben; sie verlieren nur den Verweis auf die Vorlage (Prüfwert bleibt).
            $template = DocumentTemplate::query()->where('uuid', $key)->first();
            $files = $template === null ? 0 : RecordFile::query()->where('document_template_id', $template->id)->count();

            return [$files > 0 ? [trans_choice('apps.update.notes.document_files', $files, ['count' => $files])] : [], null];
        }

        if ($kind === 'report') {
            $report = Report::query()->where('uuid', $key)->first();
            $menus = $report === null ? 0 : Menu::query()->where('route', ReportResource::VIEW_ROUTE)->where('route_parameters->record', (string) $report->id)->count();

            return [$menus > 0 ? [trans_choice('apps.update.notes.report_menus', $menus, ['count' => $menus])] : [], null];
        }

        return [[], null];
    }

    // --- Vergleich ---------------------------------------------------------------------------------------------

    /**
     * Drei-Wege-Vergleich je Eigenschaft: nur im Paket geändert → übernehmen; nur lokal → behalten; beide verschieden →
     * Konflikt. Ohne Ausgangsobjekt ist jede Abweichung ein Konflikt.
     *
     * @param  array<string, mixed>|null  $base
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $target
     * @param  list<string>  $attrs
     * @param  callable(array<string, mixed>, string): mixed  $value
     * @return array{0: list<array{attr: string, from: mixed, to: mixed}>, 1: list<array{attr: string, from: mixed, to: mixed}>}
     */
    private function attrDiff(?array $base, array $current, array $target, array $attrs, callable $value): array
    {
        $package = [];
        $conflicts = [];

        foreach ($attrs as $attr) {
            [$c, $t] = [$value($current, $attr), $value($target, $attr)];

            if (self::same($c, $t)) {
                continue;
            }

            $change = ['attr' => $attr, 'from' => $c, 'to' => $t];

            if ($base === null) {
                $conflicts[] = $change;
            } elseif (self::same($value($base, $attr), $c)) {
                $package[] = $change;
            } elseif (! self::same($value($base, $attr), $t)) {
                $conflicts[] = $change;
            }
        }

        return [$package, $conflicts];
    }

    /**
     * @param  list<array{attr: string, from: mixed, to: mixed}>  $package
     * @param  list<array{attr: string, from: mixed, to: mixed}>  $conflicts
     * @param  array<string, mixed>  $target
     * @return list<ChangeStep>
     */
    private function split(string $kind, string $action, string $key, string $label, array $package, array $conflicts, array $target): array
    {
        $steps = [];

        if ($package !== []) {
            $steps[] = new ChangeStep("{$kind}:{$key}", $kind, $action, $key, $label, $package, target: $target);
        }

        if ($conflicts !== []) {
            $steps[] = new ChangeStep("{$kind}:{$key}:conflict", $kind, $action, $key, $label, $conflicts, conflict: true, target: $target);
        }

        return $steps;
    }

    /** @param  array<string, mixed>  $table */
    private static function tableValue(array $table, string $attr): mixed
    {
        return match ($attr) {
            'is_shared' => (bool) ($table['is_shared'] ?? false),
            'is_active' => (bool) ($table['is_active'] ?? true),
            'export_enabled', 'import_enabled' => (bool) ($table[$attr] ?? false),
            'bulk_enabled' => (bool) ($table[$attr] ?? true),
            'personal' => SchemaExporter::personalValue($table),
            'shared_fields' => collect((array) ($table['fields'] ?? []))->filter(static fn (array $f): bool => ! empty($f['is_shared']))->pluck('name')->sort()->values()->all(),
            default => $table[$attr] ?? null,
        };
    }

    /** @param  array<string, mixed>  $field */
    private static function fieldValue(array $field, string $attr): mixed
    {
        return match ($attr) {
            // Der Syntaxbaum einer Formel entsteht aus dem Text.
            'options' => array_diff_key((array) ($field['options'] ?? []), ['ast' => true]),
            'is_active', 'show_in_table', 'show_in_form' => (bool) ($field[$attr] ?? true),
            'is_required', 'is_unique', 'is_searchable', 'is_sortable' => (bool) ($field[$attr] ?? false),
            'sort_order' => (int) ($field[$attr] ?? 0),
            default => $field[$attr] ?? null,
        };
    }

    /** Gleich bis auf Reihenfolge der Schlüssel und leere Werte (null, '', []). */
    public static function same(mixed $a, mixed $b): bool
    {
        return json_encode(self::canon($a)) === json_encode(self::canon($b));
    }

    private static function canon(mixed $value): mixed
    {
        if ($value === '' || $value === []) {
            return null;
        }

        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
            $value = array_filter(array_map(self::canon(...), $value), static fn (mixed $v): bool => $v !== null);

            return $value === [] ? null : $value;
        }

        return array_map(self::canon(...), $value);
    }

    /**
     * @param  list<array<string, mixed>>  $objects
     * @return array<string, array<string, mixed>>
     */
    private static function byKey(array $objects): array
    {
        $keyed = [];

        foreach ($objects as $object) {
            if (is_array($object) && filled($object['key'] ?? null)) {
                $keyed[(string) $object['key']] = $object;
            }
        }

        return $keyed;
    }

    /** @param  array<string, mixed>  $table */
    private static function label(array $table): string
    {
        return References::defaultLabel($table['label'] ?? []) ?: (string) ($table['name'] ?? '');
    }

    /** @param  array<string, mixed>  $object */
    private static function objectLabel(string $kind, array $object): string
    {
        return match ($kind) {
            'menu' => (string) ($object['path'] ?? ''),
            'report_link' => References::defaultLabel($object['label'] ?? []) ?: (string) ($object['source'] ?? ''),
            'external_table' => self::label($object),
            'manual' => strtoupper((string) ($object['key'] ?? '')),
            'automation' => References::defaultLabel($object['label'] ?? []) ?: (string) ($object['name'] ?? ''),
            'automation_group' => References::defaultLabel($object['name'] ?? []),
            default => (string) ($object['name'] ?? ''),
        };
    }
}
