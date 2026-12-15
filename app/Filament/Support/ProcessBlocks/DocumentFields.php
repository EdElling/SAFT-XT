<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use App\Processes\ProcessFormat;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Dokument erzeugen“ (`document.generate`, B-142 P5.3a; DocumentPart): Vorlage, Datensatz, Ablage im
 * Datensatz, Sammeldatei (nur in Läufen) und Versand an die Adresse der Vorlage (heikel, Nr. 91).
 */
final class DocumentFields
{
    /** @param  Closure(Get): bool  $visible */
    public static function make(RunHost $host, Closure $visible): Group
    {
        return Group::make([
            Grid::make(2)->schema([
                Select::make('template')
                    ->label($host->text('document_template'))
                    ->helperText($host->text('document_template_help'))
                    ->options(static function (?string $state, mixed $livewire) use ($host): array {
                        $options = $host->templates($livewire);

                        return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                    })
                    ->searchable()
                    ->live()
                    ->afterStateUpdated($host->sync()),
                Select::make('record')
                    ->label($host->text('record'))
                    ->helperText($host->text('document_record_help'))
                    ->placeholder($host->recordPlaceholder())
                    ->options(static function (?string $state, mixed $livewire, Component $component) use ($host): array {
                        $options = $host->recordTargets($livewire, $component);

                        return filled($state) && ! isset($options[$state]) ? [...$options, $state => $state] : $options;
                    })
                    ->live()
                    ->afterStateUpdated($host->sync()),
            ]),
            Grid::make(3)->schema([
                Toggle::make('store')
                    ->label($host->text('document_store'))
                    ->helperText($host->text('document_store_help'))
                    ->inline(false)
                    ->live()
                    ->afterStateUpdated($host->sync()),
                Select::make('collect')
                    ->label($host->text('document_collect'))
                    ->placeholder($host->text('document_collect_none'))
                    ->options(collect(ProcessFormat::COLLECT)->mapWithKeys(static fn (string $c): array => [$c => $host->text('document_collects.'.$c)])->all())
                    // Eine Sammeldatei gibt es nur im Lauf (Nr. 86).
                    ->visible(! $host instanceof FlowHost)
                    ->live()
                    ->afterStateUpdated($host->sync()),
                Toggle::make('send')
                    ->label($host->text('document_send'))
                    ->helperText($host->text('document_send_help'))
                    ->inline(false)
                    ->visible(static fn (mixed $livewire): bool => ! $host->starterOnly($livewire))
                    ->live()
                    ->afterStateUpdated($host->sync()),
            ]),
            Callout::make($host->text('mail_sensitive'))->warning()->visible(static fn (Get $get): bool => (bool) $get('send')),
        ])->visible($visible);
    }
}
