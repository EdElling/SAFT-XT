<?php

declare(strict_types=1);

namespace App\Filament\Resources\Menus\Schemas;

use App\Apps\AppPermissions;
use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\DynamicData\DataView;
use App\DynamicData\Schema\FieldType;
use App\Filament\Forms\Components\IconPicker;
use App\Filament\Pages\DataModelPage;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Support\AppSelect;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Menu;
use App\Models\Report;
use App\Models\User;
use App\Navigation\MenuTree;
use App\Navigation\SystemMenus;
use App\Support\AppLocale;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class MenuForm
{
    public const string TYPE_GROUP = 'group';

    public const string TYPE_ROUTE = 'route';

    public const string TYPE_URL = 'url';

    /** Tabelle des Table-Designers (Datenseite mit eigener Spaltenauswahl). */
    public const string TYPE_DATA = 'data';

    /** Grafische Übersicht der Datentabellen der Gruppe, in der der Eintrag steht. */
    public const string TYPE_DIAGRAM = 'diagram';

    /** Gespeicherte, geteilte Auswertung (Report-Engine). */
    public const string TYPE_REPORT = 'report';

    public static function configure(Schema $schema): Schema
    {
        // Einspaltig (B-265): Darstellung & Zugriff, darunter der Eintrag; Speichern und Änderungshistorie folgen.
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('menus.form.appearance'))
                    ->columns(2)
                    ->schema([
                        IconPicker::make('icon')
                            ->placeholder('heroicon-o-users')
                            ->helperText(__('menus.form.icon_help')),
                        Select::make('permission_name')
                            ->label(__('menus.form.permission'))
                            ->placeholder(__('menus.form.permission_all'))
                            ->options(fn (): array => Permission::query()->orderBy('name')->pluck('name', 'name')->all())
                            // Datentabellen: automatisch data.<tabelle>.view.
                            ->visible(fn (Get $get): bool => $get('type') !== self::TYPE_DATA)
                            ->searchable(),
                        TextInput::make('sort_order')
                            ->label(__('common.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('common.active'))
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make(__('menus.form.entry'))
                    ->columns(2)
                    ->schema([
                        // Systemmenü (Nr. 36): Text aus lang/ als Platzhalter, Pflicht nur ohne Kennung; gespeichert wird nur,
                        // was die Person eingibt, geleert gilt wieder der mitgelieferte Text.
                        TranslatableInputs::make('label', __('common.label'), required: true, configure: static function (TextInput $input, string $locale): void {
                            $fallback = $input->getPlaceholder();
                            $input
                                ->required(static fn (?Menu $record): bool => $locale === AppLocale::default() && $record?->system_key === null)
                                ->placeholder(static fn (?Menu $record): ?string => $record?->system_key === null
                                    ? $fallback
                                    : __('menus.form.system_placeholder', ['text' => (string) SystemMenus::text($record->system_key, $locale)]))
                                ->extraInputAttributes(static fn (?Menu $record): array => $record?->system_key === null ? [] : ['class' => TranslatableInputs::FALLBACK_CLASS], merge: true);
                        }),
                        Text::make(static fn (?Menu $record): string => __('menus.form.system_menu', ['key' => (string) $record?->system_key]))
                            ->color('gray')
                            ->visible(static fn (?Menu $record): bool => $record?->system_key !== null)
                            ->columnSpanFull(),
                        Select::make('parent_id')
                            ->label(__('menus.parent'))
                            ->placeholder(__('menus.root'))
                            ->options(fn (?Menu $record): array => self::permittedParents(MenuTree::fromDatabase()->parentOptions($record?->id)))
                            ->searchable()
                            ->rule(static fn (?Menu $record): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $parentId = filled($value) ? (int) $value : null;

                                if (! MenuTree::fromDatabase()->canAttach($record?->id, $parentId)) {
                                    $fail(__('menus.form.invalid_position', ['max' => MenuTree::MAX_DEPTH]));
                                }
                            }),
                        // App (B-107) nur für oberste Einträge; darunter gilt die App der Gruppe bzw. der Tabelle.
                        AppSelect::make(required: false, permission: 'menus.*')
                            ->placeholder(__('apps.system'))
                            ->helperText(__('menus.form.app_help'))
                            ->visible(fn (Get $get): bool => blank($get('parent_id'))),
                        ToggleButtons::make('type')
                            ->label(__('common.type'))
                            ->options([
                                self::TYPE_GROUP => __('menus.types.group'),
                                self::TYPE_ROUTE => __('menus.types.route'),
                                self::TYPE_URL => __('menus.types.url'),
                                self::TYPE_DATA => __('menus.types.data'),
                                self::TYPE_DIAGRAM => __('menus.types.diagram'),
                                self::TYPE_REPORT => __('menus.types.report'),
                            ])
                            ->helperText(fn (Get $get): ?string => $get('type') === self::TYPE_DIAGRAM ? __('menus.form.diagram_help') : null)
                            ->inline()
                            ->required()
                            ->live()
                            ->default(self::TYPE_ROUTE)
                            // Das Recht einer Datentabelle gehört zur Tabelle, nicht zum neuen Typ.
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?string $old): void {
                                $tableRight = DataPermissions::name((string) $get('data_table'), 'view');

                                if ($old === self::TYPE_DATA && $state !== self::TYPE_DATA && $get('permission_name') === $tableRight) {
                                    $set('permission_name', null);
                                }
                            })
                            ->afterStateHydrated(function (ToggleButtons $component, ?Menu $record): void {
                                if ($record !== null) {
                                    $component->state(self::typeOf($record));
                                }
                            })
                            ->columnSpanFull(),
                        Select::make('route')
                            ->label(__('menus.form.route'))
                            ->options(fn (): array => self::routeOptions())
                            ->searchable()
                            ->live()
                            ->required(fn (Get $get): bool => $get('type') === self::TYPE_ROUTE)
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_ROUTE)
                            ->columnSpanFull(),
                        KeyValue::make('route_parameters')
                            ->label(__('menus.form.route_parameters'))
                            ->keyLabel(__('menus.form.parameter'))
                            ->valueLabel(__('menus.form.value'))
                            ->helperText(fn (Get $get): string => __('menus.form.required_parameters', ['parameters' => implode(', ', self::routeParameterNames((string) $get('route'))) ?: __('menus.form.none')]))
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_ROUTE && self::routeParameterNames((string) $get('route')) !== [])
                            ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                $missing = array_diff(self::routeParameterNames((string) $get('route')), array_keys(array_filter((array) $value, 'filled')));

                                if ($missing !== []) {
                                    $fail(__('menus.form.missing_parameters', ['parameters' => implode(', ', $missing)]));
                                }
                            })
                            ->columnSpanFull(),
                        Select::make('report')
                            ->label(__('menus.types.report'))
                            ->helperText(__('menus.form.report_help'))
                            ->options(fn (): array => Report::query()->where('is_shared', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(fn (Get $get): bool => $get('type') === self::TYPE_REPORT)
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_REPORT)
                            ->afterStateHydrated(function (Select $component, ?Menu $record): void {
                                if ($record !== null && $record->route === ReportResource::VIEW_ROUTE) {
                                    $component->state($record->route_parameters['record'] ?? null);
                                }
                            })
                            ->columnSpanFull(),
                        Select::make('data_table')
                            ->label(__('menus.types.data'))
                            // Nur Tabellen der App der Gruppe bzw. der gewählten App (B-107).
                            ->options(fn (Get $get): array => CustomTable::labelOptions(activeOnly: true, appId: self::entryAppId($get)))
                            ->in(fn (Get $get): array => array_keys(CustomTable::labelOptions(activeOnly: true, appId: self::entryAppId($get))))
                            ->searchable()
                            ->live()
                            ->required(fn (Get $get): bool => $get('type') === self::TYPE_DATA)
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_DATA)
                            ->afterStateHydrated(function (Select $component, ?Menu $record): void {
                                if ($record !== null && $record->route === DataMenu::ROUTE) {
                                    $component->state($record->route_parameters['table'] ?? null);
                                }
                            })
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                $set('data_columns', self::defaultColumns($state));
                                $set('data_form', self::defaultForm($state));
                                $set('data_read_only', []);

                                $field = 'label.'.AppLocale::default();

                                if (blank($get($field)) && $state !== null) {
                                    $set($field, CustomTable::query()->where('name', $state)->first()?->getTranslation('label', AppLocale::default()));
                                }
                            })
                            ->helperText(__('menus.form.data_table_help'))
                            ->columnSpanFull(),
                        CheckboxList::make('data_columns')
                            ->label(__('menus.form.columns'))
                            // Pflichtfelder stehen nicht zur Wahl: sie werden immer angezeigt.
                            ->helperText(fn (Get $get): string => __('menus.form.columns_help', ['fields' => self::dataFields((string) $get('data_table'))->where('is_required', true)->pluck('label')->implode(', ') ?: '—']))
                            ->options(fn (Get $get): array => self::dataFields((string) $get('data_table'))
                                ->where('is_required', false)
                                ->mapWithKeys(fn (CustomField $f): array => [$f->id => $f->label])
                                ->all())
                            ->columns(3)
                            ->bulkToggleable()
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_DATA && filled($get('data_table')))
                            ->afterStateHydrated(function (CheckboxList $component, ?Menu $record): void {
                                if ($record !== null && $record->route === DataMenu::ROUTE) {
                                    $table = $record->route_parameters['table'] ?? null;
                                    $optional = self::dataFields($table)->where('is_required', false)->pluck('id')->all();
                                    $selected = array_intersect(array_map('intval', (array) ($record->view_config['columns'] ?? self::defaultColumns($table))), $optional);
                                    $component->state(array_map('strval', array_values($selected)));
                                }
                            })
                            ->columnSpanFull(),
                        // Formular der Ansicht (B-265, Nr. 103): eine Ansicht, keine Berechtigung.
                        Toggle::make('data_form_custom')
                            ->label(__('menus.form.form_custom'))
                            ->helperText(__('menus.form.form_custom_help'))
                            ->live()
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_DATA && filled($get('data_table')))
                            ->afterStateHydrated(function (Toggle $component, ?Menu $record): void {
                                $component->state($record !== null && $record->route === DataMenu::ROUTE && DataView::isRestricted($record));
                            })
                            ->columnSpanFull(),
                        CheckboxList::make('data_form')
                            ->label(__('menus.form.form_fields'))
                            ->helperText(fn (Get $get): string => __('menus.form.form_fields_help', ['fields' => self::dataFields((string) $get('data_table'))->where('is_required', true)->pluck('label')->implode(', ') ?: '—']))
                            ->options(fn (Get $get): array => self::formFields((string) $get('data_table'))
                                ->where('is_required', false)
                                ->mapWithKeys(fn (CustomField $f): array => [$f->id => $f->label])
                                ->all())
                            ->columns(3)
                            ->bulkToggleable()
                            ->live()
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_DATA && filled($get('data_table')) && (bool) $get('data_form_custom'))
                            ->afterStateHydrated(function (CheckboxList $component, ?Menu $record): void {
                                if ($record !== null && $record->route === DataMenu::ROUTE) {
                                    $table = $record->route_parameters['table'] ?? null;
                                    $config = (array) ($record->view_config ?? []);
                                    $optional = self::formFields($table)->where('is_required', false)->pluck('id')->all();
                                    $selected = array_intersect(array_map('intval', (array) ($config[DataView::FORM] ?? self::defaultForm($table))), $optional);
                                    $component->state(array_map('strval', array_values($selected)));
                                }
                            })
                            ->columnSpanFull(),
                        CheckboxList::make('data_read_only')
                            ->label(__('menus.form.read_only'))
                            ->helperText(__('menus.form.read_only_help'))
                            ->options(fn (Get $get): array => self::readOnlyOptions((string) $get('data_table'), (array) ($get('data_form') ?? [])))
                            ->columns(3)
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_DATA && filled($get('data_table')) && (bool) $get('data_form_custom'))
                            ->afterStateHydrated(function (CheckboxList $component, ?Menu $record): void {
                                if ($record !== null && $record->route === DataMenu::ROUTE) {
                                    $component->state(array_map('strval', array_map('intval', (array) (($record->view_config ?? [])[DataView::READ_ONLY] ?? []))));
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('url')
                            ->label(__('tables.fields.url'))
                            ->url()
                            ->maxLength(255)
                            ->required(fn (Get $get): bool => $get('type') === self::TYPE_URL)
                            ->visible(fn (Get $get): bool => $get('type') === self::TYPE_URL)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Bereinigt die Daten je nach Typ, damit ausgeblendete Felder keine Altwerte behalten.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    /**
     * Gespeicherte Bezeichnungen als Formularwerte, je Sprache ein Feld.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    /** App eines Eintrags im Formular: die seiner Gruppe, oben die gewählte; null = keine Einschränkung. */
    private static function entryAppId(Get $get): ?int
    {
        $parent = $get('parent_id');
        $appId = filled($parent) ? Menu::query()->whereKey((int) $parent)->value('app_id') : $get('app_id');

        return filled($appId) ? (int) $appId : null;
    }

    public static function fill(Menu $record, array $data): array
    {
        return [...$data, 'label' => $record->getTranslations('label')];
    }

    public static function normalize(array $data): array
    {
        $type = $data['type'] ?? self::TYPE_GROUP;
        $dataTable = $data['data_table'] ?? null;
        $dataColumns = (array) ($data['data_columns'] ?? []);
        $form = (bool) ($data['data_form_custom'] ?? false) ? [
            DataView::FORM => (array) ($data['data_form'] ?? []),
            DataView::READ_ONLY => (array) ($data['data_read_only'] ?? []),
        ] : null;
        $report = $data['report'] ?? null;
        unset($data['type'], $data['data_table'], $data['data_columns'], $data['data_form_custom'], $data['data_form'], $data['data_read_only'], $data['report']);

        if ($type === self::TYPE_REPORT) {
            // Sichtbar mit „Auswertungen: anzeigen“; ob sie ausführbar ist, prüft der Menübaum.
            return [...$data, 'route' => ReportResource::VIEW_ROUTE, 'route_parameters' => ['record' => (string) $report], 'url' => null, 'view_config' => null, 'permission_name' => 'reports.view'];
        }

        if ($type === self::TYPE_DATA) {
            return [
                ...$data,
                'route' => DataMenu::ROUTE,
                'route_parameters' => ['table' => (string) $dataTable],
                'url' => null,
                // Sichtbarkeit im Menü folgt dem Leserecht auf die Tabelle.
                'permission_name' => DataPermissions::name((string) $dataTable, 'view'),
                // Details sind Eigenschaft der Tabelle (Table-Designer), nicht des Menüeintrags.
                'view_config' => [
                    DataView::COLUMNS => self::withRequiredColumns((string) $dataTable, $dataColumns),
                    ...($form === null ? [] : self::viewForm((string) $dataTable, $form[DataView::FORM], $form[DataView::READ_ONLY])),
                ],
            ];
        }

        $data['view_config'] = null;

        if ($type === self::TYPE_DIAGRAM) {
            // Parameter {menu} = eigene ID; bei neuen Einträgen setzt ihn das Model nach dem Speichern. Einträge auf die
            // Systemseite tragen deren Kennung: ohne eigenen Text gilt der aus lang/ (Nr. 36).
            return [...$data, 'system_key' => SystemMenus::DATA_MODEL, 'route' => DataModelPage::ROUTE, 'route_parameters' => null, 'url' => null];
        }

        $data['route'] = $type === self::TYPE_ROUTE ? ($data['route'] ?? null) : null;
        $data['route_parameters'] = $type === self::TYPE_ROUTE && filled($data['route_parameters'] ?? null)
            ? array_intersect_key((array) $data['route_parameters'], array_flip(self::routeParameterNames((string) $data['route'])))
            : null;
        $data['url'] = $type === self::TYPE_URL ? ($data['url'] ?? null) : null;

        return $data;
    }

    public static function typeOf(Menu $menu): string
    {
        return match (true) {
            $menu->route === DataMenu::ROUTE => self::TYPE_DATA,
            $menu->route === DataModelPage::ROUTE => self::TYPE_DIAGRAM,
            $menu->route === ReportResource::VIEW_ROUTE => self::TYPE_REPORT,
            filled($menu->route) => self::TYPE_ROUTE,
            filled($menu->url) => self::TYPE_URL,
            default => self::TYPE_GROUP,
        };
    }

    /**
     * Aktive Felder einer Designer-Tabelle in Feldreihenfolge.
     *
     * @return Collection<int, CustomField>
     */
    public static function dataFields(?string $tableName): Collection
    {
        if (blank($tableName)) {
            return collect();
        }

        return once(fn () => CustomField::query()
            ->whereHas('custom_table', fn ($q) => $q->where('name', $tableName))
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get());
    }

    /**
     * Vorgabe der wählbaren Spalten: Designer-Einstellung "In Tabelle anzeigen" (ohne
     * Pflichtfelder – diese werden ohnehin immer angezeigt).
     *
     * @return list<string>
     */
    public static function defaultColumns(?string $tableName): array
    {
        return self::dataFields($tableName)
            ->filter(fn (CustomField $f): bool => $f->show_in_table && ! $f->is_required)
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all();
    }

    /**
     * Felder, die im Formular einer Ansicht stehen können: die Formularfelder des Designers (aktiv, „Im Formular“).
     *
     * @return Collection<int, CustomField>
     */
    public static function formFields(?string $tableName): Collection
    {
        return self::dataFields($tableName)->filter(fn (CustomField $f): bool => (bool) $f->show_in_form)->values();
    }

    /**
     * Vorgabe „Felder im Formular“: alle Formularfelder des Designers ohne Pflichtfelder (die stehen immer darin).
     *
     * @return list<string>
     */
    public static function defaultForm(?string $tableName): array
    {
        return self::formFields($tableName)->where('is_required', false)->pluck('id')->map(fn (mixed $id): string => (string) $id)->values()->all();
    }

    /**
     * Wählbar für „nur lesen“: Pflichtfelder und die gewählten Felder im Formular, ohne berechnete Felder und
     * Nummernkreise (die sind ohnehin nur lesbar).
     *
     * @param  list<int|string>  $form
     * @return array<int, string>
     */
    public static function readOnlyOptions(?string $tableName, array $form): array
    {
        $form = array_map('intval', $form);

        return self::formFields($tableName)
            ->filter(fn (CustomField $f): bool => ($f->is_required || in_array((int) $f->id, $form, true))
                && ! in_array($f->type, [FieldType::Computed, FieldType::Number], true))
            ->mapWithKeys(fn (CustomField $f): array => [$f->id => $f->label])
            ->all();
    }

    /**
     * Formular einer Ansicht bereinigt (nur Formularfelder; „nur lesen“ nur aus dem Formular) in Feldreihenfolge.
     *
     * @param  list<int|string>  $form
     * @param  list<int|string>  $readOnly
     * @return array{form: list<int>, read_only: list<int>}
     */
    public static function viewForm(string $tableName, array $form, array $readOnly): array
    {
        $form = self::formFields($tableName)->where('is_required', false)->pluck('id')->intersect(array_map('intval', $form))->map(fn (mixed $id): int => (int) $id)->values()->all();
        $readOnly = array_keys(array_intersect_key(self::readOnlyOptions($tableName, $form), array_flip(array_map('intval', $readOnly))));

        return [DataView::FORM => $form, DataView::READ_ONLY => array_values(array_map('intval', $readOnly))];
    }

    /**
     * Auswahl (Feld-IDs) bereinigt (nur existierende aktive Felder) und um Pflichtfelder
     * ergänzt, in Feldreihenfolge.
     *
     * @param  list<int|string>  $selected
     * @return list<int>
     */
    public static function withRequiredColumns(string $tableName, array $selected): array
    {
        $selected = array_map('intval', $selected);

        return self::dataFields($tableName)
            ->filter(fn (CustomField $f): bool => $f->is_required || in_array($f->id, $selected, true))
            ->pluck('id')
            ->values()
            ->all();
    }

    /**
     * @return list<string> Platzhalter der Route, z. B. ['table']
     */
    public static function routeParameterNames(string $routeName): array
    {
        $route = $routeName === '' ? null : Route::getRoutes()->getByName($routeName);

        return $route === null ? [] : array_values($route->parameterNames());
    }

    /**
     * GET-Routen des Admin-Panels (ohne Auth-, Datensatz- und Livewire-Interna).
     *
     * @return array<string, string>
     */
    public static function routeOptions(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route): bool => Str::startsWith((string) $route->getName(), 'filament.admin.')
                && in_array('GET', $route->methods(), true)
                // Datensatz-Seiten ({record}) sind kein sinnvolles Menüziel; Datentabellen und Datenmodell über eigenen Typ.
                && ! Str::contains($route->uri(), '{record}')
                && ! in_array($route->getName(), [DataMenu::ROUTE, DataModelPage::ROUTE], true)
                && ! Str::contains((string) $route->getName(), ['.auth.', '.logout']))
            ->mapWithKeys(fn (RoutingRoute $route): array => [(string) $route->getName() => "{$route->getName()}  (/{$route->uri()})"])
            ->sortKeys()
            ->all();
    }

    /**
     * Nur Gruppen, in deren App die Person Menüs bearbeiten darf (B-187 A1); die Prüfung beim Speichern bleibt massgeblich.
     *
     * @param  array<int|string, string>  $options
     * @return array<int|string, string>
     */
    private static function permittedParents(array $options): array
    {
        $user = auth()->user();
        $allowed = AppPermissions::scope(Menu::query(), $user instanceof User ? $user : null, 'menus.update')->pluck('id')->all();

        return array_intersect_key($options, array_flip($allowed));
    }
}
