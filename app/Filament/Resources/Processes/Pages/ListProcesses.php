<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Pages;

use App\Filament\Actions\CreateWithAssistantAction;
use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Concerns\RunListTabs;
use App\Filament\Resources\Processes\ProcessResource;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProcesses extends ListRecords
{
    use HasAppTabs;
    use HeaderActionsInTable;
    use RunListTabs;

    protected static string $resource = ProcessResource::class;

    /** Reiter „Prozesse | Vom Assistenten“ (B-051 P6a.2a). */
    protected function runListTab(): string
    {
        return 'processes';
    }

    public function mount(): void
    {
        parent::mount();
        // Ohne Cron (wie B-223): fällige Wartepunkte beim Öffnen der Liste wecken, damit sie den Stand zeigt.
        app(ProcessService::class)->wakeDue(deadline: microtime(true) + ProcessService::WAKE_ON_PAGE_SECONDS);
    }

    public function getSubheading(): ?string
    {
        return __('processes.flow.description');
    }

    /** Mehrere Rechte öffnen die Liste: Apps mit *verwalten* und die der Prozesse, die die Person starten darf. */
    protected function appTabsAppIds(): ?array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        return ProcessPermissions::listAppIds($user, static::getResource()::getEloquentQuery(), false);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(static fn (): bool => auth()->user()?->can('create', ProcessDefinition::class) ?? false),
            CreateWithAssistantAction::make(ProcessResource::class),
        ];
    }
}
