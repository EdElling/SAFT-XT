<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterSummary;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\RowAccess\RowFilterTypes;
use App\DynamicData\RowAccess\RowRestrictionProbe;
use App\DynamicData\UserChoices;
use App\Filament\Forms\Components\DataPermissionMatrix;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\TextSize;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

/**
 * Einschränkungen der Zeilenrechte im Rollenformular, Reiter „Zeilenrechte“ (B-020 Z2d, ROW_ACCESS.md §8): je Tabelle
 * mit einem Recht im Reiter „Tabellenrechte“ (Matrix live) eine Zeile „Nur Datensätze, für die gilt …“ mit Formeleingabe (wie im Table-Designer: Textarea mit Bausteinen,
 * Prüfung beim Tippen), Kurzwahl „wie Master-Tabelle“ (`master(verknüpfung)`), Zusammenfassung in Worten, Zähler zur
 * Probe und Hinweisen (Felder ohne Index, `activity_log.view`). Gespeichert wird der Baum (RowFilterAnalyzer::compile())
 * in RowRestriction; die Textarea selbst wird nicht dehydriert.
 */
final class RowRestrictionFields
{
    private const string STATE = 'row_access';

    private const string PROBE = 'row_access_probe';

    /**
     * Der Abschnitt im Reiter Datenrechte; die Tabellen folgen der App im Formular.
     *
     * @return list<Component>
     */
    public static function section(): array
    {
        return [
            Section::make(__('row_access.form.section'))
                ->key('row-access')
                ->description(__('row_access.form.help'))
                ->schema(fn (Get $get, ?Role $record): array => self::tables(RoleForm::appIdOf($get('app_id')), $record, $get('data_permissions'))),
            Text::make(__('row_access.form.no_tables'))
                ->color('gray')
                ->visible(fn (Get $get, ?Role $record): bool => self::selectedTables($record, $get('data_permissions')) === []),
            // Protokoll zeigt alles (ROW_ACCESS.md §7, Frage 4): Hinweis, wenn die Rolle beides hat.
            Callout::make(__('row_access.form.activity_log_hint'))
                ->key('row-access-activity-log')
                ->warning()
                ->visible(fn (Get $get): bool => self::hasActivityLogRight($get) && self::hasRestrictions($get)),
        ];
    }

    /**
     * Eine Zeile je Tabelle der App, die im Reiter Tabellenrechte ein Recht hat.
     *
     * @return list<Component>
     */
    private static function tables(?int $appId, ?Role $record, mixed $permissions): array
    {
        $selected = self::selectedTables($record, $permissions);

        if ($selected === []) {
            return [];
        }

        return CustomTable::query()->when($appId !== null, static fn ($q) => $q->where('app_id', $appId))->whereIn('name', $selected)->with('fields')->get()
            ->sortBy(static fn (CustomTable $table): string => mb_strtolower((string) $table->label))
            ->map(fn (CustomTable $table): Component => self::tableSection($table))
            ->values()
            ->all();
    }

    /**
     * Tabellen mit mindestens einem Recht: aus dem Zustand der Matrix (live), vor dem Laden des Formulars aus den
     * gespeicherten Rechten der Rolle – so bekommen die Formelfelder beim Öffnen ihren Text.
     *
     * @return list<string>
     */
    private static function selectedTables(?Role $record, mixed $permissions): array
    {
        $state = is_array($permissions) && $permissions !== [] ? $permissions : DataPermissionMatrix::grantedFor($record?->exists ? $record : null);

        return array_map(strval(...), array_keys(array_filter($state, static fn (mixed $actions): bool => (array) $actions !== [])));
    }

    /** Zeile einer Tabelle, anfangs zugeklappt; die Zusammenfassung steht in der Kopfzeile. */
    private static function tableSection(CustomTable $table): Component
    {
        $name = $table->name;
        $path = self::STATE.'.'.$name;

        return Section::make((string) $table->label)
            ->key('row-access-'.$name)
            ->description(fn (Get $get): string => self::summaryText($table, (string) $get($path)))
            ->compact()
            ->collapsible()
            ->collapsed()
            ->extraAttributes(['data-row-access-table' => $name])
            ->schema([
                Textarea::make($path)
                    ->label(__('row_access.form.formula'))
                    ->placeholder(__('row_access.form.placeholder'))
                    ->rows(2)
                    ->live(debounce: 600)
                    // Nach jeder Änderung neu prüfen: alter Fehler weg, neuer Fehler sofort sichtbar (wie im Table-Designer).
                    ->afterStateUpdated(static function (Textarea $component): void {
                        $component->getLivewire()->resetErrorBag($component->getStatePath());
                        $component->getLivewire()->validateOnly($component->getStatePath());
                    })
                    ->extraInputAttributes(['data-formula-input' => true, 'data-row-access-input' => $name, 'spellcheck' => 'false', 'style' => 'font-family: ui-monospace, monospace'])
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($table): void {
                        if (blank($value)) {
                            return;
                        }

                        try {
                            app(RowFilterAnalyzer::class)->compile((string) $value, $table);
                        } catch (FormulaException $e) {
                            $fail($e->getMessage());
                        }
                    })
                    ->helperText(fn (Get $get): ?string => self::indexHint($table, (string) $get($path)))
                    ->dehydrated(false)
                    ->loadStateFromRelationshipsUsing(static function (Textarea $component, ?Role $record) use ($table): void {
                        $tree = $record?->exists ? RowRestriction::query()->where('role_id', $record->id)->where('custom_table_id', $table->id)->value('view_filter') : null;
                        $component->state(is_array($tree) ? RowFilterTree::print($tree) : (is_string($tree) && $tree !== '' ? RowFilterTree::print((array) json_decode($tree, true)) : ''));
                    })
                    ->saveRelationshipsUsing(static function (Textarea $component, Role $record) use ($table): void {
                        self::save($record, $table, (string) $component->getState());
                    }),
                View::make('filament.components.formula-picker')
                    ->viewData(fn (): array => self::picker($table)),
                Select::make(self::PROBE.'.'.$name)
                    ->label(__('row_access.form.probe'))
                    ->helperText(__('row_access.form.probe_person_help'))
                    ->placeholder(__('row_access.form.probe_person'))
                    ->options(fn (?Role $record): array => self::probePersons($record, $table->app_id))
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    ->extraAttributes(['data-row-access-probe' => $name]),
                Text::make(fn (Get $get): string => self::probeText($table, (string) $get($path), $get(self::PROBE.'.'.$name)))
                    ->size(TextSize::Small)
                    ->color('gray')
                    ->extraAttributes(['data-row-access-probe-result' => $name]),
            ]);
    }

    /** Baum speichern bzw. die Einschränkung entfernen; RowRestriction leert RowAccess beim Speichern. */
    private static function save(Role $record, CustomTable $table, string $formula): void
    {
        $restriction = RowRestriction::query()->firstOrNew(['role_id' => $record->id, 'custom_table_id' => $table->id]);

        if (trim($formula) === '') {
            if ($restriction->exists) {
                $restriction->view_filter = null;
                $restriction->save();
            }

            return;
        }

        $restriction->view_filter = app(RowFilterAnalyzer::class)->compile($formula, $table);
        $restriction->save();
    }

    private static function summaryText(CustomTable $table, string $formula): string
    {
        if (trim($formula) === '') {
            return __('row_access.form.summary_all');
        }

        $tree = self::tree($table, $formula);

        return $tree === null ? __('row_access.form.summary_invalid') : app(RowFilterSummary::class)->sentence($table, $tree);
    }

    /** @return array<string, mixed>|null */
    private static function tree(CustomTable $table, string $formula): ?array
    {
        try {
            return app(RowFilterAnalyzer::class)->compile($formula, $table);
        } catch (FormulaException) {
            return null;
        }
    }

    /** Felder im Baum ohne Index (ROW_ACCESS.md §9): Verknüpfungen, Benutzer-Felder und sortierbare haben einen. */
    private static function indexHint(CustomTable $table, string $formula): ?string
    {
        $tree = trim($formula) === '' ? null : self::tree($table, $formula);

        if ($tree === null) {
            return null;
        }

        $ids = [];
        RowFilterTree::walk($tree, static function (array $node) use (&$ids): void {
            if (isset($node['field_id'])) {
                $ids[] = (int) $node['field_id'];
            }
        });
        $missing = CustomField::query()->whereKey(array_unique($ids))->get()
            ->reject(static fn (CustomField $field): bool => $field->needsIndex() || $field->is_unique)
            ->map(static fn (CustomField $field): string => __('row_access.summary.quoted', ['text' => (string) $field->label]))
            ->all();

        return $missing === [] ? null : __('row_access.form.index_hint', ['fields' => implode(', ', $missing)]);
    }

    private static function probeText(CustomTable $table, string $formula, mixed $personId): string
    {
        if (blank($personId)) {
            return __('row_access.form.probe_choose');
        }

        $person = User::query()->find((int) $personId);

        if (! $person instanceof User) {
            return __('row_access.form.probe_choose');
        }

        $tree = trim($formula) === '' ? [] : self::tree($table, $formula);

        if ($tree === null) {
            return __('row_access.form.probe_invalid');
        }

        try {
            $count = app(RowRestrictionProbe::class)->count($person, $table, $tree === [] ? ['num' => '1'] : $tree);
        } catch (FormulaException) {
            return __('row_access.form.probe_invalid');
        }

        return $tree === []
            ? __('row_access.form.probe_none', ['total' => $count['total']])
            : __('row_access.form.probe_result', ['person' => $person->name, 'visible' => $count['visible'], 'total' => $count['total'], 'table' => (string) $table->label]);
    }

    /**
     * Mitglieder der Rolle, sonst die aktiven Personen mit einer Rolle der App.
     *
     * @return array<int, string>
     */
    private static function probePersons(?Role $record, ?int $appId): array
    {
        return once(static function () use ($record, $appId): array {
            $members = $record?->exists ? $record->users()->where('is_active', true)->orderBy('name')->get() : collect();

            if ($members->isEmpty()) {
                $members = User::query()->where('is_active', true)
                    ->when($appId !== null, static fn ($q) => $q->whereHas('roles', static fn ($r) => $r->where('app_id', $appId)))
                    ->orderBy('name')->get();
            }

            return $members->mapWithKeys(static fn (User $user): array => [(int) $user->id => UserChoices::label($user)])->all();
        });
    }

    /**
     * Bausteine für die Formeleingabe: erlaubte Felder, Systemspalten, Pfade über Verknüpfungen (eine Ebene), Kind-Tabellen
     * für exists(), Kurzwahl „wie Master-Tabelle“ und die Funktionen und Vergleiche des Kontexts Zeilenrecht.
     *
     * @return array<string, mixed>
     */
    private static function picker(CustomTable $table): array
    {
        $lookup = app(CustomTableLookup::class);
        $item = static fn (string $insert, string $label, ?string $title = null): array => array_filter(['label' => $label === $insert ? $insert : $label.' ('.$insert.')', 'insert' => $insert, 'title' => $title], static fn (?string $v): bool => $v !== null);
        $usable = static fn (CustomField $f): bool => $f->is_active && RowFilterTypes::kind($f) !== null && RowFilterTypes::kind($f) !== RowFilterTypes::RELATION;
        $title = static fn (CustomField $f, string $insert): string => $insert.' – '.$f->type->label().($f->type->value === 'select'
            ? ' – '.__('tables.formula.picker_values', ['values' => implode(', ', array_map(static fn (string $v): string => "'".$v."'", array_map(static fn (mixed $o): string => is_array($o) ? (string) ($o['value'] ?? '') : (string) $o, (array) ($f->optionsArray()['options'] ?? []))))])
            : '');
        /** @var Collection<int, CustomField> $fields */
        $fields = $table->fields->filter(static fn (CustomField $f): bool => $f->is_active);
        $own = $fields->filter($usable)->map(fn (CustomField $f): array => $item($f->name, (string) $f->label, $title($f, $f->name)))->values()->all();
        $groups = [['label' => __('row_access.form.picker_fields'), 'items' => $own]];

        if (! $table->isExternal()) {
            $groups[] = ['label' => __('row_access.form.picker_system'), 'items' => array_map(static fn (string $name): array => $item($name, __('data.system.'.$name)), array_keys(RowFilterTypes::SYSTEM))];
        }

        $masters = [];

        foreach ($fields->filter(static fn (CustomField $f): bool => RowFilterTypes::kind($f) === RowFilterTypes::RELATION) as $relation) {
            $target = $lookup->byName((string) ($relation->optionsArray()['table'] ?? ''));

            if ($target === null || RowFilterAnalyzer::connectionOf($target) !== RowFilterAnalyzer::connectionOf($table)) {
                continue;
            }

            $target->loadMissing('fields');
            $items = $target->fields->filter($usable)->map(fn (CustomField $f): array => $item($relation->name.'.'.$f->name, (string) $f->label, $title($f, $relation->name.'.'.$f->name)))->values()->all();

            if (! $target->isExternal()) {
                $items = [...$items, ...array_map(static fn (string $name): array => $item($relation->name.'.'.$name, __('data.system.'.$name)), array_keys(RowFilterTypes::SYSTEM))];
            }

            $groups[] = ['label' => __('row_access.form.picker_paths', ['field' => (string) $relation->label, 'name' => $relation->name]), 'items' => $items];
            $masters[] = ['label' => __('row_access.form.picker_master_item', ['table' => (string) $target->label, 'field' => (string) $relation->label]), 'insert' => 'master('.$relation->name.')', 'title' => __('row_access.form.picker_master_title', ['name' => $relation->name, 'table' => (string) $target->label])];
        }

        if ($masters !== []) {
            // Kurzwahl vor den Pfaden: Für Detailtabellen ist sie der übliche Weg (ROW_ACCESS.md §4.2).
            array_splice($groups, 1, 0, [['label' => __('row_access.form.picker_master'), 'items' => $masters]]);
        }

        $children = $table->isExternal() ? [] : FormulaAnalyzer::children($table->name);

        if ($children !== []) {
            $groups[] = ['label' => __('row_access.form.picker_children'), 'items' => array_values(array_map(
                static fn (string $name, array $child): array => ['label' => __('row_access.form.picker_child_item', ['name' => $name, 'table' => (string) $child['table']->label]), 'insert' => 'exists('.$name.', '],
                array_keys($children),
                $children,
            ))];
        }

        $tip = static fn (string $key): string => __('row_access.form.tips.'.$key);

        return [
            'groups' => $groups,
            'buttonsLabel' => __('row_access.form.picker_functions'),
            'buttons' => [
                ['label' => 'user()', 'insert' => 'user()', 'title' => $tip('user')],
                ['label' => 'isblank(', 'insert' => 'isblank(', 'title' => $tip('isblank')],
                ['label' => 'exists(', 'insert' => 'exists(', 'title' => $tip('exists')],
                ['label' => 'master(', 'insert' => 'master(', 'title' => $tip('master')],
                ...array_map(static fn (string $op, string $key): array => ['label' => $op, 'insert' => ' '.$op.' ', 'title' => $tip($key)],
                    ['=', '<>', '<', '<=', '>', '>=', 'and', 'or'], ['equal', 'not_equal', 'less', 'less_equal', 'greater', 'greater_equal', 'and', 'or']),
                ['label' => '(', 'insert' => '(', 'title' => $tip('brackets')],
                ['label' => ')', 'insert' => ')', 'title' => $tip('brackets')],
            ],
            'empty' => __('row_access.form.picker_empty'),
        ];
    }

    private static function hasActivityLogRight(Get $get): bool
    {
        $id = once(static fn (): ?int => Permission::query()->where('guard_name', 'web')->where('name', 'activity_log.view')->value('id'));

        return $id !== null && in_array((string) $id, array_map('strval', (array) $get('permissions')), true);
    }

    private static function hasRestrictions(Get $get): bool
    {
        return collect((array) $get(self::STATE))->contains(static fn (mixed $formula): bool => is_string($formula) && trim($formula) !== '');
    }
}
