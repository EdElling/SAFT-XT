<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Concerns\RemembersTableColumns;
use App\Filament\Resources\Profiles\ProfileResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProfiles extends ListRecords
{
    use HeaderActionsInTable;
    use RemembersTableColumns;

    protected static string $resource = ProfileResource::class;

    public function getSubheading(): string
    {
        return __('roles.profiles.list_help');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
