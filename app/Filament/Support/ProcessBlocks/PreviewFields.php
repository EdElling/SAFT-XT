<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Baustein „Vorschau“ (`preview`, B-261, Nr. 84): ob die startende Person die Treffer vor dem Ausführen sieht und
 * abwählen kann, und mit welchen Spalten.
 */
final class PreviewFields
{
    public static function make(RunHost $host, string $statePath = 'preview'): Group
    {
        return Group::make()->statePath($statePath)->schema([
            Hidden::make('id'),
            Toggle::make('enabled')
                ->label($host->text('preview_enabled'))
                ->helperText($host->text('preview_help'))
                ->live()
                ->afterStateUpdated($host->sync()),
            Select::make('show')
                ->label($host->text('preview_show'))
                ->multiple()
                ->options(static fn (mixed $livewire): array => BlockTables::fieldOptions($host->base($livewire)))
                ->visible(static fn (Get $get): bool => (bool) $get('enabled'))
                ->live()
                ->afterStateUpdated($host->sync()),
        ]);
    }
}
