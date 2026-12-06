<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Lauf ansehen (wer nur starten darf): Beschreibung, Zusammenfassung, Parameter, Starten und eigene Instanzen. */
class ViewProcessDefinition extends ViewRecord
{
    use LimitsFormWidth;

    protected static string $resource = ProcessDefinitionResource::class;

    protected function getHeaderActions(): array
    {
        return [StartProcessAction::make(), EditAction::make()];
    }
}
