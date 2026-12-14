<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessInstance;
use App\Processes\ProcessFormat;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reiter „Läufe | Vom Assistenten“ bzw. „Prozesse | Vom Assistenten“ (B-051 P6a.1a, P6a.2a): Was der Assistent
 * zusammengestellt hat, steht gleichwertig neben den Läufen und Prozessen mit Definition, aber in eigener Liste, weil
 * eine Zeile dort eine Ausführung ist und hier eine Vorlage. Der zweite Reiter erscheint, sobald die Person solche
 * Instanzen der Art sieht, mit der Zahl offener Vorschläge; die Liste „Vom Assistenten“ ist dann auf die Art gefiltert
 * (`?from=runs|processes`), ihr erster Reiter führt zurück. Die gewählte App geht beim Wechsel mit.
 */
trait RunListTabs
{
    /** Läufe des Assistenten, die die Person sieht (ProcessInstanceResource::getEloquentQuery()). */
    public static function assistantRunsQuery(): Builder
    {
        return ProcessInstanceResource::getEloquentQuery()->whereNull('process_definition_id')->where('origin', ProcessInstance::ASSISTANT);
    }

    /** Nur Läufe bzw. nur Prozesse (Art der Definition auf der Instanz); null lässt alles. */
    public static function assistantKind(Builder $query, ?string $kind): Builder
    {
        return match ($kind) {
            ProcessFormat::PROCESS => $query->where('definition->kind', ProcessFormat::PROCESS),
            ProcessFormat::RUN => $query->where(static fn (Builder $q): Builder => $q->whereNull('definition->kind')->orWhere('definition->kind', '!=', ProcessFormat::PROCESS)),
            default => $query,
        };
    }

    /** Aktiver Reiter: runs, processes oder assistant. */
    abstract protected function runListTab(): string;

    /** Liste, von der aus „Vom Assistenten“ geöffnet ist: runs oder processes. */
    protected function runListOrigin(): string
    {
        return $this->runListTab();
    }

    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);

        return $content->components([
            View::make('filament.processes.run-list-tabs')->viewData(fn (): array => $this->runListTabsData()),
            ...$content->getComponents(),
        ]);
    }

    /** @return array{visible: bool, active: string, processes: bool, list: string, assistant: string, proposed: int} */
    private function runListTabsData(): array
    {
        $active = $this->runListTab();
        $processes = $this->runListOrigin() === 'processes';
        $tab = is_string($this->activeTab) ? ['tab' => $this->activeTab] : [];
        $query = static fn (): Builder => self::assistantKind(self::assistantRunsQuery(), $processes ? ProcessFormat::PROCESS : ProcessFormat::RUN);

        return [
            'visible' => $active === 'assistant' || $query()->exists(),
            'active' => $active,
            'processes' => $processes,
            'list' => $processes ? ProcessResource::getUrl('index', $tab) : ProcessDefinitionResource::getUrl('index', $tab),
            'assistant' => ProcessInstanceResource::getUrl('assistant', [...$tab, 'from' => $processes ? 'processes' : 'runs']),
            'proposed' => $query()->where('status', ProcessInstance::PROPOSED)->count(),
        ];
    }
}
