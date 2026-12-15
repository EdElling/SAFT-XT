<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Pages;

use App\Filament\Actions\CreateWithAssistantAction;
use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Concerns\RunListTabs;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProcessDefinitions extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;
    use RunListTabs;

    protected static string $resource = ProcessDefinitionResource::class;

    public function getSubheading(): ?string
    {
        return __('processes.ui.description');
    }

    /** Mehrere Rechte öffnen die Liste: Apps nach ProcessPermissions::listAppIds(). */
    protected function appTabsAppIds(): ?array
    {
        $user = auth()->user();

        return $user instanceof User ? ProcessPermissions::listAppIds($user, static::getResource()::getEloquentQuery()) : [];
    }

    protected function runListTab(): string
    {
        return 'runs';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(static fn (): bool => auth()->user()?->can('create', ProcessDefinition::class) ?? false),
            CreateWithAssistantAction::make(ProcessDefinitionResource::class),
            // Persönlicher Lauf (Nr. 51): dasselbe Formular, als Eigentümerin, ohne Freigabe.
            Action::make('create_personal')
                ->label(__('processes.ui.actions.create_personal'))
                ->icon('heroicon-o-user')
                ->color('gray')
                ->visible(static fn (): bool => auth()->user()?->can('createPersonal', ProcessDefinition::class) ?? false)
                ->url(ProcessDefinitionResource::getUrl('create', ['personal' => 1])),
        ];
    }
}
