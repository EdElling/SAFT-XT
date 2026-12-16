<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessGroups\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Resources\ProcessGroups\ProcessGroupResource;
use App\Processes\ProcessPermissions;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProcessGroups extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;

    protected static string $resource = ProcessGroupResource::class;

    public function getSubheading(): ?string
    {
        return __('automation.groups.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }

    protected function appTabsPermission(): ?string
    {
        return ProcessPermissions::MANAGE;
    }
}
