<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\Filament\Support\TranslatableInputs;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Baustein „E-Mail an …“ (`mail`, B-142 P4.1, Nr. 91), geteilt von Regeln und Läufen wie NotifyFields: Empfänger
 * (auslösende Person, Rolle der App, Person aus einem Benutzerfeld, Adresse mit Platzhaltern), Betreff und Text je
 * Sprache, Antwortadresse. Ein Hinweis sagt, dass die E-Mail hinausgeht und nicht zurückzunehmen ist.
 */
final class MailFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function make(BlockHost $host, Closure $visible): Group
    {
        $others = static fn (mixed $livewire): bool => ! $host->starterOnly($livewire);

        return Group::make([
            Callout::make($host->text('mail_sensitive'))->warning(),
            Grid::make(2)->schema([
                Toggle::make('starter')->label($host->text('to_starter'))->helperText(static fn (): ?string => $host->starterHelp())->inline(false)->live()->afterStateUpdated($host->sync()),
                Select::make('role')
                    ->label($host->text('to_role'))
                    ->options(static fn (mixed $livewire): array => BlockTables::roles($host->appId($livewire)))
                    ->visible($others)
                    ->live()
                    ->afterStateUpdated($host->sync()),
                NotifyFields::userSelect($host, $others),
                NotifyFields::peopleSelect($host, $others),
                TextInput::make('address')
                    ->label($host->text('to_address'))
                    ->helperText($host->text('to_address_help'))
                    ->placeholder('{{email}}')
                    ->maxLength(500)
                    ->visible($others)
                    ->live(onBlur: true)
                    ->afterStateUpdated($host->sync()),
                // Hilfe zur Adresse (Abnahme P4.1): fügt den Platzhalter eines Felds mit E-Mail-Adresse ein, auch über
                // eine Verknüpfung (z. B. die Kontaktperson einer Rechnung). Wird selbst nicht gespeichert.
                Select::make('address_field')
                    ->label($host->text('to_address_field'))
                    ->helperText($host->text('to_address_field_help'))
                    ->placeholder(static fn (mixed $livewire, Component $component): ?string => BlockTables::mailFields($host->base($livewire, $component)) === [] ? $host->text('to_address_field_none') : null)
                    ->options(static fn (mixed $livewire, Component $component): array => BlockTables::mailFields($host->base($livewire, $component)))
                    ->disabled(static fn (mixed $livewire, Component $component): bool => BlockTables::mailFields($host->base($livewire, $component)) === [])
                    ->dehydrated(false)
                    ->visible($others)
                    ->live()
                    ->afterStateUpdated(static function (?string $state, Get $get, Set $set, mixed $livewire) use ($host): void {
                        if (blank($state)) {
                            return;
                        }

                        $address = trim((string) $get('address'));
                        $set('address', $address === '' ? $state : $address.', '.$state);
                        $set('address_field', null);
                        $host->sync()($livewire);
                    }),
            ]),
            TranslatableInputs::tabs([
                ['name' => 'subject', 'label' => $host->text('mail_subject'), 'maxLength' => 200, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())],
                ['name' => 'text', 'label' => $host->text('mail_text'), 'multiline' => true, 'maxLength' => 5000, 'configure' => static fn ($input) => $input->live(onBlur: true)->afterStateUpdated($host->sync())],
            ]),
            TextInput::make('reply_to')
                ->label($host->text('mail_reply_to'))
                ->helperText($host->text('mail_reply_to_help'))
                ->maxLength(500)
                ->live(onBlur: true)
                ->afterStateUpdated($host->sync()),
            // Anhänge (B-142 P4.2): Dateien von Auswertungen aus „Zuerst“, nur in Läufen.
            ...($host instanceof RunHost ? [Select::make('attach')
                ->label($host->text('mail_attach'))
                ->helperText(static fn (mixed $livewire, Component $component): string => $host->text($host->reportVariables($livewire, $component) === [] ? 'mail_attach_none' : 'mail_attach_help'))
                ->multiple()
                ->options(static fn (mixed $livewire, Component $component): array => $host->reportVariables($livewire, $component))
                ->live()
                ->afterStateUpdated($host->sync())] : []),
            Text::make($host->text('placeholders_help'))->color('gray'),
            // Kurze Hilfe zum Versand zum Aufklappen (Abnahme P4.1).
            Section::make($host->text('mail_help_title'))
                ->icon('heroicon-o-question-mark-circle')
                ->collapsible()
                ->collapsed()
                ->compact()
                ->secondary()
                ->schema(array_map(
                    static fn (string $key): Text => Text::make($host->text($key))->color('gray'),
                    ['mail_help_people', 'mail_help_address', 'mail_help_sending'],
                )),
        ])->visible($visible);
    }
}
