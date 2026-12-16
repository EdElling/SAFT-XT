<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\DynamicData\Schema\FieldType;
use App\Filament\Support\ParamInputs;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomField;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Nachricht an …“ (`notify`), geteilt von Regeln und Läufen (B-261, Nr. 84): Empfänger (auslösende Person,
 * Rolle der App, Person aus einem Benutzerfeld, bestimmte Personen, B-262), Titel und Text je Sprache mit Platzhaltern.
 */
final class NotifyFields
{
    /**
     * @param  Closure(Get): bool  $visible
     * @param  bool  $timeout  Baustein „Aufgabe an …“ (`task.create`, B-142 P3.3): dazu die Frist als Formel
     */
    public static function make(BlockHost $host, Closure $visible, bool $timeout = false): Group
    {
        $others = static fn (mixed $livewire): bool => ! $host->starterOnly($livewire);

        return Group::make(array_values(array_filter([
            Grid::make(3)->schema([
                Toggle::make('starter')->label($host->text('to_starter'))->helperText(static fn (): ?string => $host->starterHelp())->inline(false)->live()->afterStateUpdated($host->sync()),
                Select::make('role')
                    ->label($host->text('to_role'))
                    ->options(static fn (mixed $livewire): array => BlockTables::roles($host->appId($livewire)))
                    ->visible($others)
                    ->live()
                    ->afterStateUpdated($host->sync()),
                self::userSelect($host, $others),
            ]),
            self::peopleSelect($host, $others),
            TranslatableInputs::tabs([
                ['name' => 'title', 'label' => $host->text('notify_title'), 'maxLength' => 200, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())],
                ['name' => 'text', 'label' => $host->text('notify_text'), 'multiline' => true, 'maxLength' => 1000, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())],
            ]),
            Text::make($host->text('placeholders_help'))->color('gray'),
            $timeout ? TextInput::make('timeout')
                ->label($host->text('task_timeout'))
                ->helperText($host->text('task_timeout_help'))
                ->placeholder('add_days(today(), 7)')
                ->maxLength(500)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()) : null,
        ])))->visible($visible);
    }

    /**
     * Fest gewählte Personen (`to.users`, B-262): aktive Mitglieder der App, die die Tabelle des Bausteins sehen.
     *
     * @param  Closure(mixed): bool  $visible
     */
    public static function peopleSelect(BlockHost $host, Closure $visible): Select
    {
        return ParamInputs::peopleSelect('users', static fn (mixed $livewire, Component $component): array => [$host->appId($livewire), $host->base($livewire, $component)])
            ->label($host->text('to_users'))
            ->helperText($host->text('to_users_help'))
            ->visible($visible)
            ->live()
            ->afterStateUpdated($host->sync());
    }

    /**
     * Person aus einem Feld vom Typ Person oder einem Parameter „Person“. Gibt es keines, sagt die leere Auswahl das (Abnahme P4.1).
     *
     * @param  Closure(mixed): bool  $visible
     */
    public static function userSelect(BlockHost $host, Closure $visible): Select
    {
        // Felder vom Typ Person und Parameter „Person“ (B-272 W1).
        $options = static fn (mixed $livewire, ?Component $at = null): array => [
            ...BlockTables::fieldOptions($host->base($livewire, $at), static fn (CustomField $f): bool => $f->valueType() === FieldType::User),
            ...$host->personParams($livewire, $at),
        ];

        return Select::make('user')
            ->label($host->text('to_user'))
            ->options(static function (?string $state, mixed $livewire, Component $component) use ($options): array {
                $found = $options($livewire, $component);

                return filled($state) && ! isset($found[$state]) ? [...$found, $state => $state] : $found;
            })
            ->placeholder(static fn (mixed $livewire, Component $component): ?string => $options($livewire, $component) === [] ? $host->text('to_user_none') : null)
            ->disabled(static fn (?string $state, mixed $livewire, Component $component): bool => blank($state) && $options($livewire, $component) === [])
            ->visible($visible)
            ->live()
            ->afterStateUpdated($host->sync());
    }
}
