<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProcessDefinitions extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;

    protected static string $resource = ProcessDefinitionResource::class;

    public function getSubheading(): ?string
    {
        return __('processes.ui.description');
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
