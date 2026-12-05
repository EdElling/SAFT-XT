<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Concerns\RemembersTableColumns;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoles extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;
    use RemembersTableColumns;

    protected function appTabsWithSystem(): bool
    {
        return true;
    }

    protected function appTabsPermission(): ?string
    {
        return 'roles.view';
    }

    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Wer hat welche Rolle der App (B-187 A3).
            Action::make('appMembers')
                ->label(__('roles.app_members.title'))
                ->icon('heroicon-o-user-group')
                ->color('gray')
                ->url(fn (): string => RoleResource::getUrl('members'))
                ->visible(fn (): bool => ListAppMembers::canAccess()),
            CreateAction::make(),
        ];
    }
}
