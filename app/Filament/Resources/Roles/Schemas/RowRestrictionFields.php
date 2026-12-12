<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Schemas;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\RowAccess\RowFilterSummary;
use App\DynamicData\RowAccess\RowFilterTextCheck;
use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\RowAccess\RowFilterTypes;
use App\DynamicData\RowAccess\RowRestrictionProbe;
use App\DynamicData\UserChoices;
use App\Filament\Forms\Components\DataPermissionMatrix;
use App\Filament\Forms\Components\FormulaEditor;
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
use Filament\Support\Enums\TextSize;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

/**
 * Einschränkungen der Zeilenrechte im Rollenformular, Reiter „Zeilenrechte“ (B-020 Z2d, ROW_ACCESS.md §8): je Tabelle
 * mit einem Recht im Reiter „Tabellenrechte“ (Matrix live) eine Zeile „Nur Datensätze, für die gilt …“ mit Formeleingabe (FormulaEditor: Bausteine im Editor,
 * Prüfung beim Tippen), Kurzwahl „wie Master-Tabelle“ (`master(verknüpfung)`), Zusammenfassung in Worten, Zähler zur
 * Probe und Hinweisen (Felder ohne Index, `activity_log.view`). Gespeichert wird der Baum (RowFilterAnalyzer::compile())
 * in RowRestriction; die Textarea selbst wird nicht dehydriert.
 *
 * Darunter die zweite Bedingung „Ändern und Löschen nur, wenn …“ (Z3b, `change_filter`), nur sichtbar, wenn die Tabelle
 * ein Recht anlegen, ändern oder löschen hat; ohne ein solches Recht wird sie beim Speichern entfernt. Beide Bedingungen
 * speichert das erste Formelfeld in einem Zug.
 */
final class RowRestrictionFields
{
    private const string STATE = 'row_access';

    private const string CHANGE = 'row_access_change';

    private const string PROBE = 'row_access_probe';

    /** Rechte, für die die Bedingung *ändern* gilt (RowAccess::CHANGING). */
    private const array CHANGING = ['create', 'update', 'delete'];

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

    /** Hat die Tabelle im Reiter Tabellenrechte ein Recht anlegen, ändern oder löschen? */
    private static function changing(?Role $record, mixed $permissions, string $name): bool
    {
        $state = is_array($permissions) && $permissions !== [] ? $permissions : DataPermissionMatrix::grantedFor($record?->exists ? $record : null);

        return array_intersect(self::CHANGING, (array) ($state[$name] ?? [])) !== [];
    }

    /** Zeile einer Tabelle, anfangs zugeklappt; die Zusammenfassung steht in der Kopfzeile. */
    private static function tableSection(CustomTable $table): Component
    {
        $name = $table->name;
        $path = self::STATE.'.'.$name;
        $changePath = self::CHANGE.'.'.$name;
        // Bedingung *ändern*, soweit sie gilt: leer ohne Recht anlegen, ändern oder löschen.
        $change = static fn (Get $get, ?Role $record): string => self::changing($record, $get('data_permissions'), $name) ? (string) $get($changePath) : '';

        return Section::make((string) $table->label)
            ->key('row-access-'.$name)
            ->description(fn (Get $get, ?Role $record): string => self::summaryText($table, (string) $get($path), $change($get, $record)))
            ->compact()
            ->collapsible()
            ->collapsed()
            ->extraAttributes(['data-row-access-table' => $name])
            ->schema([
                FormulaEditor::make($path)
                    ->label(__('row_access.form.formula'))
                    ->placeholder(__('row_access.form.placeholder'))
                    ->context(static fn (): FormulaContext => self::context($table, false))
                    ->live(debounce: 600)
                    // Nach jeder Änderung neu prüfen: alter Fehler weg, neuer Fehler sofort sichtbar (wie im Table-Designer).
                    ->afterStateUpdated(static function (Textarea $component): void {
                        $component->getLivewire()->resetErrorBag($component->getStatePath());
                        $component->getLivewire()->validateOnly($component->getStatePath());
                    })
                    ->extraInputAttributes(['data-row-access-input' => $name], merge: true)
                    ->rule(self::formulaRule($table))
                    ->helperText(fn (Get $get): ?string => self::indexHint($table, (string) $get($path)))
                    ->dehydrated(false)
                    ->loadStateFromRelationshipsUsing(static function (Textarea $component, ?Role $record) use ($table): void {
                        $component->state(self::stored($record, $table, 'view_filter'));
                    })
                    ->saveRelationshipsUsing(static function (Textarea $component, Role $record, Get $get) use ($table, $change): void {
                        self::save($record, $table, (string) $component->getState(), $change($get, $record));
                    }),
                FormulaEditor::make($changePath)
                    ->label(__('row_access.form.change_formula'))
                    ->placeholder(__('row_access.form.change_placeholder'))
                    ->context(static fn (): FormulaContext => self::context($table, true))
                    ->live(debounce: 600)
                    ->afterStateUpdated(static function (Textarea $component): void {
                        $component->getLivewire()->resetErrorBag($component->getStatePath());
                        $component->getLivewire()->validateOnly($component->getStatePath());
                    })
                    ->extraInputAttributes(['data-row-access-change-input' => $name], merge: true)
                    ->rule(self::formulaRule($table))
                    ->helperText(fn (Get $get): string => trim(__('row_access.form.change_help').' '.(self::indexHint($table, (string) $get($changePath)) ?? '')))
                    ->visible(fn (Get $get, ?Role $record): bool => self::changing($record, $get('data_permissions'), $name))
                    ->dehydrated(false)
                    // Gespeichert vom ersten Formelfeld (save()), auch wenn dieses Feld ausgeblendet ist.
                    ->loadStateFromRelationshipsUsing(static function (Textarea $component, ?Role $record) use ($table): void {
                        $component->state(self::stored($record, $table, 'change_filter'));
                    }),
                Select::make(self::PROBE.'.'.$name)
                    ->label(__('row_access.form.probe'))
                    ->helperText(__('row_access.form.probe_person_help'))
                    ->placeholder(__('row_access.form.probe_person'))
                    ->options(fn (?Role $record): array => self::probePersons($record, $table->app_id))
                    ->searchable()
                    ->live()
                    ->dehydrated(false)
                    ->extraAttributes(['data-row-access-probe' => $name]),
                Text::make(fn (Get $get, ?Role $record): string => self::probeText($table, (string) $get($path), $change($get, $record), $get(self::PROBE.'.'.$name)))
                    ->size(TextSize::Small)
                    ->color('gray')
                    ->extraAttributes(['data-row-access-probe-result' => $name]),
            ]);
    }

    /** Prüfung beim Tippen und beim Speichern: die Formel lässt sich als Einschränkung übersetzen. */
    private static function formulaRule(CustomTable $table): Closure
    {
        return static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($table): void {
            if (blank($value)) {
                return;
            }

            try {
                app(RowFilterAnalyzer::class)->compile((string) $value, $table);
            } catch (FormulaException $e) {
                $fail($e->getMessage());
            }
        };
    }

    /**
     * Gespeicherte Bedingung als Formeltext.
     *
     * @param  'view_filter'|'change_filter'  $column
     */
    private static function stored(?Role $record, CustomTable $table, string $column): string
    {
        $tree = $record?->exists ? RowRestriction::query()->where('role_id', $record->id)->where('custom_table_id', $table->id)->value($column) : null;

        return is_array($tree) ? RowFilterTree::print($tree) : (is_string($tree) && $tree !== '' ? RowFilterTree::print((array) json_decode($tree, true)) : '');
    }

    /**
     * Beide Bäume speichern bzw. entfernen; sind beide leer, löscht sich RowRestriction. RowRestriction leert RowAccess
     * beim Speichern.
     */
    private static function save(Role $record, CustomTable $table, string $view, string $change): void
    {
        $restriction = RowRestriction::query()->firstOrNew(['role_id' => $record->id, 'custom_table_id' => $table->id]);
        $restriction->view_filter = trim($view) === '' ? null : app(RowFilterAnalyzer::class)->compile($view, $table);
        $restriction->change_filter = trim($change) === '' ? null : app(RowFilterAnalyzer::class)->compile($change, $table);

        if ($restriction->exists || $restriction->view_filter !== null || $restriction->change_filter !== null) {
            $restriction->save();
        }
    }

    private static function summaryText(CustomTable $table, string $formula, string $change = ''): string
    {
        if (trim($formula) === '') {
            $text = __('row_access.form.summary_all');
        } else {
            $tree = self::tree($table, $formula);
            $text = $tree === null ? __('row_access.form.summary_invalid') : app(RowFilterSummary::class)->sentence($table, $tree);
        }

        if (trim($change) === '') {
            return $text;
        }

        $changeTree = self::tree($table, $change);

        return $text.' '.($changeTree === null
            ? __('row_access.form.summary_change_invalid')
            : __('row_access.form.summary_change', ['condition' => app(RowFilterSummary::class)->condition($changeTree)]));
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

    /**
     * Hinweise unter einer Bedingung: Felder im Baum ohne Index (ROW_ACCESS.md §9; Verknüpfungen, Benutzer-Felder und
     * sortierbare haben einen), Textvergleiche (nutzen keinen Index) und Textwerte ohne Treffer (Z3c).
     */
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
        $fields = CustomField::query()->whereKey(array_unique($ids))->get();
        $isText = static fn (CustomField $field): bool => RowFilterTypes::kind($field) === RowFilterTypes::TEXT;
        $missing = $fields->reject(static fn (CustomField $field): bool => $isText($field) || $field->needsIndex() || $field->is_unique)
            ->map(static fn (CustomField $field): string => __('row_access.summary.quoted', ['text' => (string) $field->label]))
            ->all();
        $hints = $missing === [] ? [] : [__('row_access.form.index_hint', ['fields' => implode(', ', $missing)])];

        if ($fields->contains($isText)) {
            $hints[] = __('row_access.form.text_index_hint');

            foreach (app(RowFilterTextCheck::class)->unmatched($tree) as $unmatched) {
                $hints[] = __('row_access.form.text_no_match', ['table' => $unmatched['table'], 'field' => __('row_access.summary.quoted', ['text' => $unmatched['field']]), 'value' => $unmatched['value']]);
            }
        }

        return $hints === [] ? null : implode(' ', $hints);
    }

    private static function probeText(CustomTable $table, string $formula, string $change, mixed $personId): string
    {
        if (blank($personId)) {
            return __('row_access.form.probe_choose');
        }

        $person = User::query()->find((int) $personId);

        if (! $person instanceof User) {
            return __('row_access.form.probe_choose');
        }

        $tree = trim($formula) === '' ? [] : self::tree($table, $formula);

        $changeTree = trim($change) === '' ? null : self::tree($table, $change);

        if ($tree === null || (trim($change) !== '' && $changeTree === null)) {
            return __('row_access.form.probe_invalid');
        }

        try {
            $count = app(RowRestrictionProbe::class)->count($person, $table, $tree === [] ? ['num' => '1'] : $tree, $changeTree);
        } catch (FormulaException) {
            return __('row_access.form.probe_invalid');
        }

        $text = $tree === []
            ? __('row_access.form.probe_none', ['total' => $count['total']])
            : __('row_access.form.probe_result', ['person' => $person->name, 'visible' => $count['visible'], 'total' => $count['total'], 'table' => (string) $table->label]);

        return $count['changeable'] === null ? $text : $text.' '.__('row_access.form.probe_changeable', ['changeable' => $count['changeable']]);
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
     * Formeleditor (B-209 E2) einer Bedingung: Bausteine, Prüfung mit der Zusammenfassung in Worten, Hilfe.
     */
    private static function context(CustomTable $table, bool $change): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::RowAccess,
            __($change ? 'formula.editor.subject_row_change' : 'formula.editor.subject_row_view', ['table' => (string) $table->label]),
            self::blocks($table),
            static fn (string $formula): array => self::check($table, $formula, $change),
            help: __('row_access.form.help'),
            helpSummary: __('formula.editor.help_condition'),
        );
    }

    /**
     * @return array{state: 'ok'|'error'|'info', message: string}
     */
    private static function check(CustomTable $table, string $formula, bool $change): array
    {
        if (trim($formula) === '') {
            return ['state' => 'info', 'message' => $change ? __('row_access.form.change_placeholder') : __('row_access.form.summary_all')];
        }

        try {
            $tree = app(RowFilterAnalyzer::class)->compile($formula, $table);
        } catch (FormulaException $e) {
            return ['state' => 'error', 'message' => $e->getMessage()];
        }

        return ['state' => 'ok', 'message' => $change
            ? __('row_access.form.summary_change', ['condition' => app(RowFilterSummary::class)->condition($tree)])
            : app(RowFilterSummary::class)->sentence($table, $tree)];
    }

    /**
     * Bausteine: erlaubte Felder, Kurzwahl „wie Master-Tabelle“, Systemspalten, Pfade über Verknüpfungen (eine Ebene)
     * und Kind-Tabellen für exists(); Funktionen und Vergleiche ergänzt der Kontext Zeilenrecht.
     *
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    private static function blocks(CustomTable $table): array
    {
        $lookup = app(CustomTableLookup::class);
        // Mit Feld trägt der Baustein dessen Angaben für die KI-Hilfe (B-267): Typ, Beschreibung, Auswahlwerte.
        $item = static fn (string $insert, string $label, ?string $title = null, ?CustomField $field = null): array => [
            ...array_filter(['label' => $label === $insert ? $insert : $label.' ('.$insert.')', 'insert' => $insert, 'title' => $title], static fn (?string $v): bool => $v !== null),
            ...($field === null ? [] : FormulaContext::facts($field)),
        ];
        $usable = static fn (CustomField $f): bool => $f->is_active && RowFilterTypes::kind($f) !== null && RowFilterTypes::kind($f) !== RowFilterTypes::RELATION;
        $title = static fn (CustomField $f, string $insert): string => $insert.' – '.$f->type->label().($f->type->value === 'select'
            ? ' – '.__('tables.formula.picker_values', ['values' => implode(', ', array_map(static fn (string $v): string => "'".$v."'", array_map(static fn (mixed $o): string => is_array($o) ? (string) ($o['value'] ?? '') : (string) $o, (array) ($f->optionsArray()['options'] ?? []))))])
            : '');
        /** @var Collection<int, CustomField> $fields */
        $fields = $table->fields->filter(static fn (CustomField $f): bool => $f->is_active);
        $own = $fields->filter($usable)->map(fn (CustomField $f): array => $item($f->name, (string) $f->label, $title($f, $f->name), $f))->values()->all();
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
            $items = $target->fields->filter($usable)->map(fn (CustomField $f): array => $item($relation->name.'.'.$f->name, (string) $f->label, $title($f, $relation->name.'.'.$f->name), $f))->values()->all();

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

        return [...$groups, ...self::personBlocks($table, $item, $usable, $title)];
    }

    /**
     * Bausteine der Personen-Tabellen (B-020 Z4): je Tabelle der App mit Benutzer-Feld `me('tabelle')` – der eigene
     * Datensatz, nur wenn diese Tabelle eine Verknüpfung darauf hat – und `me('tabelle').feld`; dazu `has_role()` je
     * Rolle der App.
     *
     * @param  Closure(string, string, ?string=, ?CustomField=): array<string, mixed>  $item
     * @param  Closure(CustomField): bool  $usable
     * @param  Closure(CustomField, string): string  $title
     * @return list<array{label: string, items: list<array<string, mixed>>}>
     */
    private static function personBlocks(CustomTable $table, Closure $item, Closure $usable, Closure $title): array
    {
        if ($table->app_id === null) {
            return [];
        }

        $targets = $table->fields->filter(static fn (CustomField $f): bool => $f->is_active && RowFilterTypes::kind($f) === RowFilterTypes::RELATION)
            ->map(static fn (CustomField $f): string => (string) ($f->optionsArray()['table'] ?? ''))->all();
        $items = [];

        foreach (CustomTable::query()->where('app_id', $table->app_id)->where('source', CustomTable::SOURCE_DESIGNER)->with('fields')->orderBy('name')->get() as $own) {
            $users = $own->fields->filter(static fn (CustomField $f): bool => $f->is_active && RowFilterTypes::kind($f) === RowFilterTypes::PERSON)->values();

            if ($users->isEmpty()) {
                continue;
            }

            foreach ($users as $user) {
                $call = $users->count() === 1 ? "me('".$own->name."')" : "me('".$own->name."', '".$user->name."')";

                if (in_array($own->name, $targets, true)) {
                    $items[] = ['label' => __('row_access.form.picker_me_record', ['table' => (string) $own->label]).' ('.$call.')', 'insert' => $call, 'title' => __('row_access.form.picker_me_title', ['table' => (string) $own->label, 'field' => (string) $user->label])];
                }

                foreach ($own->fields->filter(static fn (CustomField $f): bool => (int) $f->id !== (int) $user->id && ($usable($f) || RowFilterTypes::kind($f) === RowFilterTypes::RELATION)) as $field) {
                    $items[] = $item($call.'.'.$field->name, (string) $own->label.' › '.(string) $field->label, $title($field, $call.'.'.$field->name), $field);
                }
            }
        }

        $groups = $items === [] ? [] : [['label' => __('row_access.form.picker_me'), 'items' => $items]];
        $roles = Role::query()->where('app_id', $table->app_id)->orderBy('name')->pluck('name')->all();

        if ($roles !== []) {
            $groups[] = ['label' => __('row_access.form.picker_roles'), 'items' => array_map(static fn (mixed $name): array => ['label' => (string) $name, 'insert' => "has_role('".str_replace("'", "''", (string) $name)."')"], $roles)];
        }

        return $groups;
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
