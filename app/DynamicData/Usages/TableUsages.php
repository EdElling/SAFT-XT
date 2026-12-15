<?php

declare(strict_types=1);

namespace App\DynamicData\Usages;

use App\DynamicData\DataPermissions;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\Parser;
use App\DynamicData\RowAccess\RowRestrictionUsages;
use App\DynamicData\Rules\CopySource;
use App\DynamicData\Schema\FieldType;
use App\Filament\Pages\PluginsPage;
use App\Filament\Resources\CustomTables\CustomTableResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\ReportLinks\ReportLinkResource;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Rules\RuleResource;
use App\Filament\Resources\ScheduledTasks\ScheduledTaskResource;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Report;
use App\Models\ReportLink;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\ScheduledTask;
use App\Plugins\Api\DataAction;
use App\Plugins\Api\RecordListener;
use App\Plugins\PluginRegistry;
use App\Processes\ProcessUsage;
use App\Processes\ProcessUsages;
use App\Tasks\Types\SnapshotRefreshTask;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Wo eine Tabelle verwendet wird: Plugins, Auswertungen, Verknüpfungen von Auswertungen, Menüs, Regeln, Läufe und
 * Prozesse (B-142 P5.2), Verknüpfungen,
 * Formeln und Übernahmen anderer Tabellen, Rollen, Einschränkungen der Zeilenrechte und geplante Aufgaben. Nur zur Information (Reiter „Verwendet in“,
 * Warnung beim Löschen); Links nur, wo die angemeldete Person das Ziel öffnen darf.
 */
final readonly class TableUsages
{
    public function __construct(private PluginRegistry $plugins, private Parser $parser) {}

    /** @return list<TableUsage> nach Bereich (TableUsage::AREAS) */
    public function of(CustomTable $table): array
    {
        return [
            ...$this->plugins($table),
            ...$this->reports($table),
            ...$this->reportLinks($table),
            ...$this->menus($table),
            ...$this->automations($table),
            ...$this->relations($table),
            ...$this->formulas($table),
            ...$this->copies($table),
            ...$this->roles($table),
            ...$this->rowRestrictions($table),
            ...$this->tasks($table),
        ];
    }

    /** @return array<string, int> Bereich => Anzahl (nur Bereiche mit Verwendungen) */
    public function counts(CustomTable $table): array
    {
        $counts = [];

        foreach ($this->of($table) as $usage) {
            $counts[$usage->area] = ($counts[$usage->area] ?? 0) + 1;
        }

        return $counts;
    }

    /** @return list<TableUsage> */
    private function plugins(CustomTable $table): array
    {
        $usages = [];

        foreach ($this->plugins->all() as $plugin) {
            $parts = [];

            if (array_key_exists($table->name, $plugin->requiredTables())) {
                $fields = $plugin->requiredTables()[$table->name];
                $parts[] = $fields === [] ? __('tables.usages.plugin_requires_table') : __('tables.usages.plugin_requires', ['fields' => implode(', ', $fields)]);
            }

            if (array_filter($plugin->recordListeners(), static fn (RecordListener $l): bool => $l->table === $table->name) !== []) {
                $parts[] = __('tables.usages.plugin_listens');
            }

            if (array_filter($plugin->dataActions(), static fn (DataAction $a): bool => $a->table === $table->name) !== []) {
                $parts[] = __('tables.usages.plugin_actions');
            }

            if ($parts !== []) {
                $usages[] = new TableUsage(TableUsage::PLUGIN, $plugin->label(), implode(' · ', $parts), PluginsPage::canAccess() ? PluginsPage::getUrl() : null);
            }
        }

        return $usages;
    }

    /** @return list<TableUsage> */
    private function reports(CustomTable $table): array
    {
        $fieldIds = $table->fields()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $usages = [];

        foreach (Report::query()->orderBy('name')->get() as $report) {
            $definition = (array) ($report->definition ?? []);
            $base = (int) ($definition['base'] ?? 0) === (int) $table->id;
            // Auch als Kind-Tabelle (B-239): ihr Verknüpfungsfeld steht in child.
            $used = collect((array) ($definition['fields'] ?? []))
                ->filter(static fn (mixed $f): bool => is_array($f))
                ->flatMap(static fn (array $f): array => [(int) ($f['field'] ?? 0), (int) ($f['child'] ?? 0)])
                ->all();
            $joined = ! $base && array_intersect($fieldIds, $used) !== [];

            if ($base || $joined) {
                $usages[] = new TableUsage(
                    TableUsage::REPORT,
                    (string) $report->name,
                    __($base ? 'tables.usages.report_base' : 'tables.usages.report_joined'),
                    $this->link($report, ReportResource::class, 'view'),
                );
            }
        }

        return $usages;
    }

    /** @return list<TableUsage> */
    private function reportLinks(CustomTable $table): array
    {
        return ReportLink::query()
            ->where(static fn ($q) => $q->where('source_table_id', $table->id)->orWhere('target_table_id', $table->id))
            ->orderBy('id')
            ->get()
            ->map(fn (ReportLink $link): TableUsage => new TableUsage(
                TableUsage::REPORT_LINK,
                (string) $link->label,
                __((int) $link->source_table_id === (int) $table->id ? 'tables.usages.link_source' : 'tables.usages.link_target'),
                $this->link($link, ReportLinkResource::class),
            ))
            ->all();
    }

    /** @return list<TableUsage> */
    private function menus(CustomTable $table): array
    {
        $usages = [];

        foreach (Menu::query()->whereNotNull('route_parameters')->orderBy('sort_order')->get() as $menu) {
            if ((((array) $menu->route_parameters)['table'] ?? null) !== $table->name) {
                continue;
            }

            $usages[] = new TableUsage(TableUsage::MENU, $this->menuPath($menu), __($menu->is_active ? 'tables.usages.menu_active' : 'tables.usages.menu_inactive'), $this->link($menu, MenuResource::class));
        }

        return $usages;
    }

    private function menuPath(Menu $menu): string
    {
        $labels = [(string) $menu->label];
        $parent = $menu->parent;

        for ($depth = 0; $parent instanceof Menu && $depth < 10; $depth++) {
            array_unshift($labels, (string) $parent->label);
            $parent = $parent->parent;
        }

        return implode(' › ', $labels);
    }

    /**
     * Regeln, Läufe und Prozesse der App und offene flüchtige Instanzen (B-142 P5.2, Nr. 98): Art, Versionen und die
     * Felder dieser Tabelle, die sie nutzen.
     *
     * @return list<TableUsage>
     */
    private function automations(CustomTable $table): array
    {
        return array_map(function (ProcessUsage $usage) use ($table): TableUsage {
            $definition = $usage->definition;
            $kind = $usage->instance !== null ? 'adhoc' : match (true) {
                $definition?->isRule() => 'rule',
                $definition?->isProcess() => 'process',
                default => 'run',
            };
            $parts = [__('tables.usages.automation_kinds.'.$kind)];

            if ($definition?->isPersonal()) {
                $parts[] = __('tables.usages.automation_personal', ['owner' => (string) $definition->owner?->name]);
            } elseif ($definition !== null && ! $definition->is_active) {
                $parts[] = __('tables.usages.automation_inactive');
            }

            foreach ($usage->roles[ProcessUsages::CURRENT] ?? [] as $version) {
                $parts[] = __('tables.usages.automation_current', ['version' => $version]);
            }

            foreach ($usage->roles[ProcessUsages::DRAFT] ?? [] as $version) {
                $parts[] = __('tables.usages.automation_draft', ['version' => $version]);
            }

            foreach ($usage->open as $version => $count) {
                $parts[] = trans_choice('tables.usages.automation_open', $count, ['version' => $version, 'count' => $count]);
            }

            if ($usage->fields !== []) {
                // In der Reihenfolge der Tabelle.
                $labels = $table->fields->sortBy('sort_order')->whereIn('name', $usage->fields)->map(static fn (CustomField $f): string => (string) $f->label)->values()->all();
                $parts[] = __('tables.usages.automation_fields', ['fields' => implode(', ', $labels)]);
            }

            return new TableUsage(TableUsage::AUTOMATION, $usage->displayName(), implode(' · ', $parts), $this->automationLink($usage));
        }, app(ProcessUsages::class)->of($table->loadMissing('fields')));
    }

    private function automationLink(ProcessUsage $usage): ?string
    {
        if ($usage->instance !== null) {
            return $this->link($usage->instance, ProcessInstanceResource::class, 'view');
        }

        $definition = $usage->definition;

        return match (true) {
            $definition === null => null,
            $definition->isRule() => $this->link($definition, RuleResource::class),
            $definition->isProcess() => $this->link($definition, ProcessResource::class, 'view'),
            default => $this->link($definition, ProcessDefinitionResource::class, 'view'),
        };
    }

    /** @return list<TableUsage> Felder anderer Tabellen, die auf diese Tabelle verweisen */
    private function relations(CustomTable $table): array
    {
        return $this->otherFields($table)
            ->filter(static fn (CustomField $f): bool => $f->type === FieldType::Relation && ($f->optionsArray()['table'] ?? null) === $table->name)
            ->map(fn (CustomField $f): TableUsage => $this->fieldUsage(TableUsage::RELATION, $f, __('tables.usages.relation', ['label' => (string) $f->label])))
            ->values()
            ->all();
    }

    /** @return list<TableUsage> berechnete Felder anderer Tabellen, die über diese als Kind-Tabelle zusammenfassen */
    private function formulas(CustomTable $table): array
    {
        $usages = [];

        foreach ($this->otherFields($table)->filter(static fn (CustomField $f): bool => $f->type === FieldType::Computed) as $field) {
            $formula = (string) ($field->optionsArray()['formula'] ?? '');

            try {
                $uses = $formula !== '' && self::aggregatesOver($this->parser->parse($formula), $table->name);
            } catch (Throwable) {
                $uses = false;
            }

            if ($uses) {
                $usages[] = $this->fieldUsage(TableUsage::FORMULA, $field, $formula);
            }
        }

        return $usages;
    }

    /** @param  array<mixed>  $node */
    private static function aggregatesOver(array $node, string $table): bool
    {
        if (isset($node['path']) && ($node['path'][0] ?? null) === $table) {
            return true;
        }

        // count(tabelle)
        if (in_array($node['call'] ?? null, FormulaAnalyzer::AGGREGATES, true) && (($node['args'][0]['field'] ?? null) === $table)) {
            return true;
        }

        foreach ($node as $child) {
            if (is_array($child) && self::aggregatesOver($child, $table)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<TableUsage> Felder anderer Tabellen, die einen Wert aus dieser Tabelle übernehmen */
    private function copies(CustomTable $table): array
    {
        $usages = [];

        foreach ($this->otherFields($table) as $field) {
            [$relation, $source] = CopySource::of($field) ?? [null, null];

            if ($relation === null) {
                continue;
            }

            $via = $field->custom_table?->fields->firstWhere('name', $relation);

            if ($via instanceof CustomField && ($via->optionsArray()['table'] ?? null) === $table->name) {
                $usages[] = $this->fieldUsage(TableUsage::COPY, $field, __('tables.usages.copy', ['field' => $source]));
            }
        }

        return $usages;
    }

    /** @return list<TableUsage> */
    private function roles(CustomTable $table): array
    {
        $names = DataPermissions::names($table->name);

        return Role::query()
            ->whereHas('permissions', static fn ($q) => $q->whereIn('name', $names))
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): TableUsage => new TableUsage(
                TableUsage::ROLE,
                (string) $role->name,
                implode(', ', $role->permissions->pluck('name')->intersect($names)
                    ->map(static fn (string $p): string => __('roles.actions.'.substr($p, strrpos($p, '.') + 1)))->values()->all()),
                $this->link($role, RoleResource::class),
            ))
            ->all();
    }

    /**
     * Einschränkungen der Zeilenrechte: die eigenen und die anderer Tabellen, die Felder dieser Tabelle über Pfade,
     * master() oder exists() nennen (B-020 Z2a).
     *
     * @return list<TableUsage>
     */
    private function rowRestrictions(CustomTable $table): array
    {
        return app(RowRestrictionUsages::class)->usingTable($table, others: false)
            ->map(fn (RowRestriction $restriction): TableUsage => new TableUsage(
                TableUsage::ROW_RESTRICTION,
                RowRestrictionUsages::describe($restriction),
                __((int) $restriction->custom_table_id === (int) $table->id ? 'tables.usages.row_restriction_own' : 'tables.usages.row_restriction_other'),
                $restriction->role === null ? null : $this->link($restriction->role, RoleResource::class),
            ))
            ->all();
    }

    /** @return list<TableUsage> */
    private function tasks(CustomTable $table): array
    {
        return ScheduledTask::query()->where('type', SnapshotRefreshTask::KEY)->orderBy('name')->get()
            ->filter(static fn (ScheduledTask $task): bool => (int) (((array) $task->parameters)['table_id'] ?? 0) === (int) $table->id)
            ->map(fn (ScheduledTask $task): TableUsage => new TableUsage(
                TableUsage::TASK,
                (string) $task->name,
                __('tasks.types.snapshot_refresh'),
                $this->link($task, ScheduledTaskResource::class),
            ))
            ->values()
            ->all();
    }

    /** @return Collection<int, CustomField> Felder aller anderen Tabellen (mit ihrer Tabelle) */
    private function otherFields(CustomTable $table): Collection
    {
        return CustomField::query()->with('custom_table.fields')->where('custom_table_id', '!=', $table->id)
            ->orderBy('custom_table_id')->orderBy('sort_order')->get();
    }

    private function fieldUsage(string $area, CustomField $field, string $detail): TableUsage
    {
        $owner = $field->custom_table;

        return new TableUsage($area, $owner?->label.' › '.$field->label.' ('.$owner?->name.'.'.$field->name.')', $detail, $owner === null ? null : $this->link($owner, CustomTableResource::class));
    }

    /** Link auf die Seite des Eintrags, wenn die Person sie öffnen darf. */
    private function link(Model $record, string $resource, string $page = 'edit'): ?string
    {
        try {
            $allowed = $page === 'view' ? $resource::canView($record) : $resource::canEdit($record);

            return $allowed ? $resource::getUrl($page, ['record' => $record]) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
