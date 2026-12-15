<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Pages;

use App\Apps\AppPermissions;
use App\Filament\Actions\CreateWithAssistantAction;
use App\Filament\Concerns\HasAppTabs;
use App\Filament\Concerns\HeaderActionsInTable;
use App\Filament\Resources\Rules\RuleResource;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Actions\Action;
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

    /**
     * App-Auswahl: die Apps, deren Prozesse die Person verwaltet, und seit P2.4 die mit *Eigene Automatisierungen*
     * (persönliche Regeln).
     *
     * @return list<int>|null
     */
    protected function appTabsAppIds(): ?array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        if (AppPermissions::can($user, ProcessPermissions::MANAGE, null) || AppPermissions::can($user, ProcessPermissions::OWN, null)) {
            return null;
        }

        return array_values(array_unique([
            ...AppPermissions::appIds($user, ProcessPermissions::MANAGE),
            ...AppPermissions::appIds($user, ProcessPermissions::OWN),
            ...ProcessDefinition::query()->rules()->where('owner_id', $user->id)->pluck('app_id')->map(static fn (mixed $id): int => (int) $id)->all(),
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->visible(static fn (): bool => auth()->user()?->can('create', ProcessDefinition::class) ?? false),
            CreateWithAssistantAction::make(RuleResource::class),
            // persönliche Regel (B-142 P2.4, Nr. 51): mit *Eigene Automatisierungen*.
            Action::make('createPersonal')
                ->label(__('rules.personal.create'))
                ->icon('heroicon-o-bell-alert')
                ->color('gray')
                ->visible(static fn (): bool => auth()->user()?->can('createPersonal', ProcessDefinition::class) ?? false)
                ->url(RuleResource::getUrl('create', ['personal' => 1])),
        ];
    }
}
