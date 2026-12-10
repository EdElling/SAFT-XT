<?php

declare(strict_types=1);

namespace App\Filament\Resources\Apps\Pages;

use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Pages\AppDesignPage;
use App\Filament\Resources\Apps\Actions\InstallAppAction;
use App\Filament\Resources\Apps\AppResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListApps extends ListRecords
{
    use HeaderActionsInTable;

    protected static string $resource = AppResource::class;

    public function getSubheading(): ?string
    {
        return __('apps.description_page');
    }

    protected function getHeaderActions(): array
    {
        return [
            // App gestalten (B-051 P6b.1a): neue App mit dem Assistenten · Gestalten.
            Action::make('designApp')
                ->label(__('app_design.action_new'))
                ->icon(Heroicon::OutlinedSparkles)
                ->visible(fn (): bool => auth()->user()?->can('apps.design') ?? false)
                ->url(AppDesignPage::getUrl()),
            InstallAppAction::make(),
            CreateAction::make(),
        ];
    }
}
