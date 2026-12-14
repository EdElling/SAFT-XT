<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\Filament\Forms\Components\IconPicker;
use App\Filament\Support\TranslatableInputs;
use App\Models\Menu;
use App\Models\Report;
use App\Processes\Forms\MenuCreatePart;
use Closure;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Bausteine der Strukturbefehle (B-142 P4.4, Nr. 94) unter „Zuerst“: Auswertung anlegen (als Kopie), ändern und
 * löschen, Menüeintrag anlegen und ändern. Ein Wert, den die Stelle nicht anbietet (aus dem JSON), bleibt wählbar.
 */
final class StructureFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function reportCreate(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            Grid::make(2)->schema([
                self::reportSelect($host, 'from', 'structure_from', 'structure_from_help'),
                TextInput::make('name')
                    ->label($host->text('structure_name'))
                    ->helperText($host->text('structure_name_help'))
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]),
            Textarea::make('description')
                ->label($host->text('structure_description'))
                ->rows(2)
                ->maxLength(2000)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            TextInput::make('as')
                ->label($host->text('report_as'))
                ->helperText($host->text('structure_report_as_help'))
                ->maxLength(64)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            Text::make(static fn (mixed $livewire): string => $host->text($host->starterOnly($livewire) ? 'structure_personal' : 'structure_shared'))->color('gray'),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function reportUpdate(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            Grid::make(2)->schema([
                self::reportSelect($host, 'report', 'structure_report', null, true),
                TextInput::make('name')
                    ->label($host->text('structure_new_name'))
                    ->helperText($host->text('structure_name_help'))
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
            ]),
            Textarea::make('description')
                ->label($host->text('structure_new_description'))
                ->rows(2)
                ->maxLength(2000)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            Text::make($host->text('structure_update_help'))->color('gray'),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function reportDelete(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            self::reportSelect($host, 'report', 'structure_report', 'structure_delete_help', true),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function menuCreate(RunHost $host, Closure $visible): Group
    {
        $target = static fn (string $kind): Closure => static fn (Get $get): bool => ($get('target') ?? 'report') === $kind;

        return Group::make([
            self::labels($host, true),
            Radio::make('target')
                ->label($host->text('menu_target'))
                ->options(collect(MenuCreatePart::TARGETS)->mapWithKeys(static fn (string $t): array => [$t => $host->text('menu_targets.'.$t)])->all())
                ->default('report')
                ->inline()
                ->live()
                ->afterStateUpdated($host->sync()),
            Select::make('report')
                ->label($host->text('structure_report'))
                ->helperText($host->text('menu_report_help'))
                ->options(static function (?string $state, mixed $livewire) use ($host): array {
                    $options = [...$host->createdReports($livewire), ...$host->reports($livewire)];

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->searchable()
                ->required()
                ->visible($target('report'))
                ->live()
                ->afterStateUpdated($host->sync()),
            Select::make('table')
                ->label($host->text('menu_table'))
                ->options(static function (?string $state, mixed $livewire) use ($host): array {
                    $options = $host->tables($livewire);

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->searchable()
                ->required()
                ->visible($target('table'))
                ->live()
                ->afterStateUpdated($host->sync()),
            self::placement($host, $host->text('menu_parent_default')),
            TextInput::make('as')
                ->label($host->text('report_as'))
                ->helperText($host->text('menu_as_help'))
                ->maxLength(64)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
        ])->visible($visible);
    }

    /** @param  Closure(Get): bool  $visible */
    public static function menuUpdate(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            Select::make('menu')
                ->label($host->text('menu_entry'))
                ->options(static function (?string $state, mixed $livewire) use ($host): array {
                    $options = self::menus($host->appId($livewire), false);

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->searchable()
                ->required()
                ->live()
                ->afterStateUpdated($host->sync()),
            self::labels($host, false),
            self::placement($host, $host->text('menu_parent_keep')),
            Text::make($host->text('structure_update_help'))->color('gray'),
        ])->visible($visible);
    }

    /**
     * Einträge der App, je mit der Gruppe davor; nur Gruppen (ohne Ziel) für die Auswahl „In Gruppe“.
     *
     * @return array<string, string> uuid => Bezeichnung
     */
    public static function menus(?int $appId, bool $groups): array
    {
        if ($appId === null) {
            return [];
        }

        $menus = Menu::query()->where('app_id', $appId)->orderBy('sort_order')->orderBy('id')->get();
        $byId = $menus->keyBy('id');

        return $menus
            ->when($groups, static fn ($all) => $all->filter(static fn (Menu $m): bool => blank($m->route) && blank($m->url)))
            ->mapWithKeys(static function (Menu $m) use ($byId): array {
                $parent = $m->parent_id === null ? null : $byId->get($m->parent_id);

                return [(string) $m->uuid => ($parent instanceof Menu ? $parent->label.' › ' : '').$m->label];
            })
            ->all();
    }

    /** Bezeichnung je Sprache mit Platzhaltern. */
    private static function labels(RunHost $host, bool $required): Group
    {
        return Group::make([
            TranslatableInputs::tabs([
                ['name' => 'label', 'label' => $host->text('menu_label'), 'maxLength' => 255, 'required' => $required, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())],
            ]),
            Text::make($host->text($required ? 'menu_label_help' : 'menu_label_keep'))->color('gray'),
        ]);
    }

    /** Gruppe, Symbol und Position. */
    private static function placement(RunHost $host, string $parentPlaceholder): Grid
    {
        return Grid::make(3)->schema([
            Select::make('parent')
                ->label($host->text('menu_parent'))
                ->placeholder($parentPlaceholder)
                ->options(static function (?string $state, mixed $livewire) use ($host): array {
                    $options = self::menus($host->appId($livewire), true);

                    return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                })
                ->searchable()
                ->live()
                ->afterStateUpdated($host->sync()),
            IconPicker::make('icon')
                ->label($host->text('menu_icon'))
                ->placeholder('heroicon-o-chart-bar')
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            TextInput::make('position')
                ->label($host->text('menu_position'))
                ->helperText($host->text('menu_position_help'))
                ->integer()
                ->minValue(1)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
        ]);
    }

    /** @param  bool  $own  ändern oder löschen: ein persönlicher Lauf nur eigene, nicht geteilte Auswertungen (Nr. 51) */
    private static function reportSelect(RunHost $host, string $name, string $label, ?string $help, bool $own = false): Select
    {
        return Select::make($name)
            ->label($host->text($label))
            ->helperText($help === null ? null : $host->text($help))
            ->options(static function (?string $state, mixed $livewire) use ($host, $own): array {
                $options = $host->reports($livewire);

                if ($own && $host->starterOnly($livewire)) {
                    $mine = Report::query()->whereIn('uuid', array_keys($options))->where('owner_id', auth()->id())->where('is_shared', false)->pluck('uuid')->all();
                    $options = array_intersect_key($options, array_flip(array_map('strval', $mine)));
                }

                return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
            })
            ->searchable()
            ->required()
            ->live()
            ->afterStateUpdated($host->sync());
    }
}
