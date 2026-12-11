<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Pages;

use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Resources\Rules\RuleResource;
use App\Models\ProcessDefinition;
use App\Processes\ProcessPermissions;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRules extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;

    protected static string $resource = RuleResource::class;

    public function getSubheading(): ?string
    {
        return __('rules.ui.description');
    }

    /** App-Auswahl: die Apps, deren Prozesse die Person verwaltet. */
    protected function appTabsPermission(): ?string
    {
        return ProcessPermissions::MANAGE;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(static fn (): bool => auth()->user()?->can('create', ProcessDefinition::class) ?? false),
        ];
    }
}
