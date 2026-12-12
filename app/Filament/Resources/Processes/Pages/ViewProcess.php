<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\Processes\ProcessResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/** Prozess ansehen (wer nur starten darf): Beschreibung, Zusammenfassung, Starten und eigene Instanzen. */
class ViewProcess extends ViewRecord
{
    use LimitsFormWidth;

    protected static string $resource = ProcessResource::class;

    protected function getHeaderActions(): array
    {
        return [StartProcessAction::make(), EditAction::make()];
    }
}
