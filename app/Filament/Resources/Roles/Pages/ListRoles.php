<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Concerns\RemembersTableColumns;
use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rollen der Apps (B-220): nur Rollen mit App, Auswahl je App und „Alle“ ohne „System“. Profile (Rollen ohne App) stehen
 * unter „Profile“ (ProfileResource); der frühere Link ?tab=system führt dorthin.
 */
class ListRoles extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;
    use RemembersTableColumns;

    protected static string $resource = RoleResource::class;

    public function mount(): void
    {
        if ($this->activeTab === self::SYSTEM_TAB) {
            $this->redirect(ProfileResource::getUrl());

            return;
        }

        parent::mount();
    }

    protected function appTabsPermission(): ?string
    {
        return 'roles.view';
    }

    protected function appTabsQuery(): Builder
    {
        return self::withoutProfiles(RoleResource::getEloquentQuery());
    }

    protected function getTableQuery(): Builder
    {
        return self::withoutProfiles(RoleResource::getEloquentQuery());
    }

    private static function withoutProfiles(Builder $query): Builder
    {
        return $query->whereNotNull($query->qualifyColumn('app_id'));
    }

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
