<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessGroups\Schemas;

use App\Filament\Support\AppSelect;
use App\Filament\Support\TranslatableInputs;
use App\Processes\ProcessPermissions;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Formular einer Gruppe (B-273 W3, Nr. 107): App, Name und Beschreibung je Sprache, Reihenfolge. */
final class ProcessGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                AppSelect::make(permission: ProcessPermissions::MANAGE)
                    // Die App einer Gruppe bleibt: Ihre Definitionen gehören zu dieser App.
                    ->disabled(static fn (?string $operation): bool => $operation === 'edit'),
                TextInput::make('sort_order')
                    ->label(__('automation.groups.sort_order'))
                    ->helperText(__('automation.groups.sort_order_help'))
                    ->numeric()->integer()->default(0)->required(),
                TranslatableInputs::tabs([
                    ['name' => 'name', 'label' => __('automation.groups.name'), 'required' => true, 'maxLength' => 120],
                    ['name' => 'description', 'label' => __('automation.groups.description'), 'multiline' => true, 'maxLength' => 1000],
                ])->columnSpanFull(),
            ]),
        ]);
    }
}
