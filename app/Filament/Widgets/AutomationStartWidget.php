<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Apps\CurrentApp;
use App\Filament\Pages\AutomationPage;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Tables\ProcessDefinitionsTable;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\Pages\ListProcessInstances;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\Overview\AutomationBoard;
use App\Processes\Overview\AutomationTile;
use App\Processes\Overview\AutomationTiles;
use App\Processes\ProcessPermissions;
use App\Support\AppLocale;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Widgets\Widget;
use Livewire\Attributes\Computed;

/**
 * Sicht „Starten“ (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): „Braucht mich“, Kacheln der Läufe und Prozesse
 * der aktuellen App in ihren Gruppen, „Weitere“ und „Meine Automatisierungen“. Eigener Baustein mit eigener
 * Rechteprüfung (CONFIG_PERSPECTIVE.md §8 Leitplanke 2): Die Seite „Automatisierung“ und das Dashboard binden ihn gleich
 * ein. Starten über den Startdialog der Läufe (`StartProcessAction`, Parameter aus `ParamInputs`); welche Definition,
 * prüft das Widget beim Klick erneut über `ProcessPermissions`.
 */
class AutomationStartWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected string $view = 'filament.widgets.automation-start';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 3;

    /** Auf der Seite „Automatisierung“ (ohne eigene Überschrift), sonst als Karte im Dashboard. */
    public bool $page = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ProcessPermissions::seesOverview($user);
    }

    #[Computed]
    public function board(): AutomationBoard
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return app(AutomationTiles::class)->board($user, app(CurrentApp::class)->get($user), withInactive: $this->page);
    }

    public function startAction(): Action
    {
        return StartProcessAction::make()
            ->record(fn (array $arguments): ProcessDefinition => $this->startable((string) ($arguments['definition'] ?? '')))
            ->button();
    }

    /** Link zur Definition (Lauf oder Prozess), nur wer sie sehen darf. */
    public function definitionUrl(AutomationTile $tile): ?string
    {
        $user = auth()->user();
        $definition = $tile->definition;

        if (! $user instanceof User || ! ProcessPermissions::canView($user, $definition)) {
            return null;
        }

        return ($definition->isProcess() ? ProcessResource::class : ProcessDefinitionResource::class)::getUrl('view', ['record' => $definition]);
    }

    /** Knopf „Bearbeiten“ einer inaktiven Kachel: Seite zum Bearbeiten, nur wer die Definition ändern darf. */
    public function editUrl(AutomationTile $tile): ?string
    {
        $resource = $tile->definition->isProcess() ? ProcessResource::class : ProcessDefinitionResource::class;

        return $resource::canEdit($tile->definition) ? $resource::getUrl('edit', ['record' => $tile->definition]) : null;
    }

    public function instanceUrl(?ProcessInstance $instance): ?string
    {
        return $instance === null ? null : ProcessInstanceResource::getUrl('view', ['record' => $instance]);
    }

    /** Liste „Überwachung“ mit den offenen Instanzen dieser Definition. */
    public function instancesUrl(AutomationTile $tile): string
    {
        return ProcessInstanceResource::getUrl('index', [
            'tab' => 'app-'.$tile->definition->app_id,
            'filters' => [
                'process_definition_id' => ['value' => $tile->definition->id],
                'status' => ['values' => [ProcessInstance::RUNNING, ProcessInstance::WAITING, ProcessInstance::PAUSED]],
            ],
        ]);
    }

    public function tableUrl(AutomationTile $tile): ?string
    {
        return $tile->recordTableName === null ? null : DynamicDataPage::urlFor($tile->recordTableName);
    }

    public function tasksUrl(): string
    {
        return MyTaskResource::getUrl('index');
    }

    public function overviewUrl(): string
    {
        return AutomationPage::getUrl();
    }

    public function statusLabel(ProcessInstance $instance): string
    {
        return __('processes.status.'.$instance->displayStatus(true));
    }

    public function statusColor(ProcessInstance $instance): string
    {
        return ProcessDefinitionsTable::color($instance->displayStatus(true));
    }

    public function dateTime(?\DateTimeInterface $value): string
    {
        return (string) (AppLocale::dateTime($value) ?? '');
    }

    public function monitors(): bool
    {
        return ListProcessInstances::canAccess();
    }

    /**
     * Definition für den Startdialog: in der aktuellen App, aktiv, und die Person darf sie starten (die Kennung kommt
     * aus dem Browser).
     */
    private function startable(string $uuid): ProcessDefinition
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $definition = ProcessDefinition::query()->where('uuid', $uuid)
            ->where('app_id', app(CurrentApp::class)->id($user) ?? 0)->first();
        abort_unless($definition instanceof ProcessDefinition && ProcessPermissions::canStart($user, $definition), 404);

        return $definition;
    }
}
