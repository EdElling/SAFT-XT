<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessInstance;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reiter „Läufe | Läufe des Assistenten“ über beiden Listen (B-051 P6a.1a): Läufe des Assistenten stehen gleichwertig
 * neben den Läufen mit Definition, aber in eigener Liste, weil eine Zeile dort eine Ausführung ist und hier eine
 * Vorlage. Der zweite Reiter erscheint, sobald die Person Läufe des Assistenten sieht, mit der Zahl offener Vorschläge;
 * die gewählte App geht beim Wechsel mit.
 */
trait RunListTabs
{
    /** Läufe des Assistenten, die die Person sieht (ProcessInstanceResource::getEloquentQuery()). */
    public static function assistantRunsQuery(): Builder
    {
        return ProcessInstanceResource::getEloquentQuery()->whereNull('process_definition_id')->where('origin', ProcessInstance::ASSISTANT);
    }

    abstract protected function runListTab(): string;

    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);

        return $content->components([
            View::make('filament.processes.run-list-tabs')->viewData(fn (): array => $this->runListTabsData()),
            ...$content->getComponents(),
        ]);
    }

    /** @return array{visible: bool, active: string, runs: string, assistant: string, proposed: int} */
    private function runListTabsData(): array
    {
        $active = $this->runListTab();
        $tab = is_string($this->activeTab) ? ['tab' => $this->activeTab] : [];

        return [
            'visible' => $active === 'assistant' || self::assistantRunsQuery()->exists(),
            'active' => $active,
            'runs' => ProcessDefinitionResource::getUrl('index', $tab),
            'assistant' => ProcessInstanceResource::getUrl('assistant', $tab),
            'proposed' => self::assistantRunsQuery()->where('status', ProcessInstance::PROPOSED)->count(),
        ];
    }
}
