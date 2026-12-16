<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Apps\CurrentApp;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Rules\RuleResource;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\Overview\AutomationAttention;
use App\Support\AppLocale;
use DateTimeInterface;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Sicht „Handlungsbedarf“ (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): fehlgeschlagene und angehaltene Instanzen,
 * ungültige Freigaben, offene Anträge und fehlgeschlagene Regeln der aktuellen App, je mit Zahl, den letzten Einträgen
 * und einem Link auf die gefilterte Liste. Eigener Baustein mit eigener Rechteprüfung (`AutomationAttention::canSee`).
 */
class AutomationMonitor extends Component
{
    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $app = app(CurrentApp::class)->get($user);
        abort_unless(AutomationAttention::canSee($user, $app), 403);
        /** @var App $app */

        return view('livewire.automation-monitor', [
            'sections' => app(AutomationAttention::class)->sections($user, $app),
            'app' => $app,
            'days' => AutomationAttention::DAYS,
        ]);
    }

    /** @param  list<string>  $statuses */
    public function instancesUrl(App $app, array $statuses): string
    {
        return ProcessInstanceResource::getUrl('index', ['tab' => 'app-'.$app->id, 'filters' => ['status' => ['values' => $statuses]]]);
    }

    public function instanceUrl(ProcessInstance $instance): string
    {
        return ProcessInstanceResource::getUrl('view', ['record' => $instance]);
    }

    public function definitionUrl(ProcessDefinition $definition): string
    {
        return match (true) {
            $definition->isRule() => RuleResource::getUrl('edit', ['record' => $definition]),
            $definition->isProcess() => ProcessResource::getUrl('view', ['record' => $definition]),
            default => ProcessDefinitionResource::getUrl('view', ['record' => $definition]),
        };
    }

    public function requestsUrl(App $app): string
    {
        return ProcessDefinitionResource::getUrl('index', ['tab' => 'app-'.$app->id, 'filters' => ['requests' => ['isActive' => true]]]);
    }

    public function statusLabel(ProcessInstance $instance): string
    {
        return __('processes.status.'.$instance->displayStatus(true));
    }

    public function statusColor(ProcessInstance $instance): string
    {
        return ProcessDefinitionsTable::color($instance->displayStatus(true));
    }

    public function dateTime(?DateTimeInterface $value): string
    {
        return (string) (AppLocale::dateTime($value) ?? '');
    }
}
