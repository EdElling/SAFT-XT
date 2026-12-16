<?php

declare(strict_types=1);

namespace App\Processes\Overview;

use App\Filament\Resources\ProcessInstances\Pages\ListProcessInstances;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessTriggers;
use App\Tasks\Types\ProcessStartTask;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Kacheln der Läufe und Prozesse einer App für eine Person (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5,
 * CONFIG_PERSPECTIVE.md §8 Leitplanke 2): ein Baustein, den die Seite „Automatisierung“, das Dashboard und später eine
 * Startseite gleich nutzen. Rechte nur über `ProcessPermissions` (WORKFLOWS §9 Leitplanke 7): gezeigt wird, was die
 * Person starten darf, dazu ihre eigenen persönlichen Läufe; Zahlen und letzte Instanz nur aus Instanzen, die sie sieht.
 * Auf der Seite (`$withInactive`) sieht, wer die Automatisierung der App verwaltet, auch Inaktives und nicht Freigegebenes
 * als abgeblendete Kachel, sonst stünde eine frisch belegte Gruppe leer da; ebenso eigene persönliche Entwürfe.
 *
 * Feste Zahl von Abfragen, unabhängig von der Zahl der Definitionen: Definitionen mit Zahlen, freigegebene Versionen,
 * Instanzen, Gruppen, geplante Aufgaben, Aufgaben und Vorschauen.
 */
final class AutomationTiles
{
    public function __construct(private readonly HumanTasks $tasks) {}

    public function board(User $user, ?App $app, bool $withInactive = false): AutomationBoard
    {
        if ($app === null) {
            return new AutomationBoard(null, [], [], 0, []);
        }

        $definitions = $this->definitions($user, $app, $withInactive);
        $versions = $this->versions($definitions);
        $instances = $this->instances($definitions);
        $next = $this->schedules($definitions);
        $tables = $this->tables($app);
        $instancesLink = ListProcessInstances::canAccess();

        $tiles = $definitions->map(fn (ProcessDefinition $definition): AutomationTile => $this->tile(
            $user, $definition, $versions[$definition->id] ?? [], $instances, $next[(string) $definition->uuid] ?? null, $tables, $instancesLink,
        ));

        [$personal, $shared] = $tiles->partition(static fn (AutomationTile $tile): bool => $tile->personal);

        return new AutomationBoard($app, $this->sections($app, $shared), $personal->values()->all(), $this->openTasks($user, $app), $this->previews($user, $app));
    }

    /**
     * Aktive, freigegebene Läufe und Prozesse der App, die die Person starten darf, dazu ihre eigenen persönlichen
     * Läufe (mit `$withInactive` auch Inaktives für wer verwaltet bzw. besitzt); mit den Zahlen offener Instanzen, die
     * sie sieht, und der Kennung ihrer letzten bzw. der offenen Instanz.
     *
     * @return Collection<int, ProcessDefinition>
     */
    private function definitions(User $user, App $app, bool $withInactive): Collection
    {
        $visible = static fn (Builder $query): Builder => ProcessPermissions::instanceScope($query, $user);
        $manages = $withInactive && ProcessPermissions::canManage($user, $app->id);

        return ProcessDefinition::query()->where('app_id', $app->id)
            ->whereIn('kind', [ProcessFormat::RUN, ProcessFormat::PROCESS])
            ->when(! $withInactive, static fn (Builder $query): Builder => $query->where('is_active', true)->whereNotNull('current_version'))
            ->withCount([
                'instances as running_count' => static fn (Builder $query): Builder => $visible($query)->where('status', ProcessInstance::RUNNING),
                'instances as waiting_count' => static fn (Builder $query): Builder => $visible($query)->whereIn('status', [ProcessInstance::WAITING, ProcessInstance::PAUSED]),
            ])
            ->withMax(['instances as last_instance_id' => $visible], 'id')
            ->withMax(['instances as open_instance_id' => static fn (Builder $query): Builder => $query->whereIn('status', ProcessInstance::OPEN)
                ->where(static fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))], 'id')
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->filter(static fn (ProcessDefinition $definition): bool => match (true) {
                $definition->isPersonal() => ProcessPermissions::owns($user, $definition),
                ! self::startable($definition) => $manages,
                default => ProcessPermissions::canStart($user, $definition),
            })
            ->values();
    }

    private static function startable(ProcessDefinition $definition): bool
    {
        return $definition->is_active && $definition->current_version !== null;
    }

    /**
     * Dokument der freigegebenen Version je Definition (Auslöser), in einer Abfrage.
     *
     * @param  Collection<int, ProcessDefinition>  $definitions
     * @return array<int, array<string, mixed>>
     */
    private function versions(Collection $definitions): array
    {
        $definitions = $definitions->filter(static fn (ProcessDefinition $definition): bool => $definition->current_version !== null);

        if ($definitions->isEmpty()) {
            return [];
        }

        return ProcessVersion::query()
            ->where(static function (Builder $query) use ($definitions): void {
                foreach ($definitions as $definition) {
                    $query->orWhere(static fn (Builder $query): Builder => $query->where('process_definition_id', $definition->id)->where('version', $definition->current_version));
                }
            })
            ->get()
            ->mapWithKeys(static fn (ProcessVersion $version): array => [(int) $version->process_definition_id => $version->document()])
            ->all();
    }

    /**
     * @param  Collection<int, ProcessDefinition>  $definitions
     * @return Collection<int, ProcessInstance> nach Kennung
     */
    private function instances(Collection $definitions): Collection
    {
        $ids = $definitions->flatMap(static fn (ProcessDefinition $definition): array => [$definition->getAttribute('last_instance_id'), $definition->getAttribute('open_instance_id')])
            ->filter()->map(static fn (mixed $id): int => (int) $id)->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $byId = $definitions->keyBy('id');

        // Die Definition ist schon geladen; die Rechteprüfung an der Instanz fragt sie sonst je Kachel erneut ab.
        return ProcessInstance::query()->whereIn('id', $ids)->with('user')->get()
            ->each(static fn (ProcessInstance $instance) => $instance->setRelation('process_definition', $byId->get($instance->process_definition_id)))
            ->keyBy('id');
    }

    /**
     * Nächster Termin je Definition (UUID) aus den aktiven geplanten Aufgaben „Prozess starten“.
     *
     * @param  Collection<int, ProcessDefinition>  $definitions
     * @return array<string, CarbonInterface>
     */
    private function schedules(Collection $definitions): array
    {
        if ($definitions->isEmpty()) {
            return [];
        }

        $next = [];

        // Wenige Aufgaben je App; der Parameter wird in PHP verglichen (kein JSON-SQL, Nr. 9).
        foreach (ScheduledTask::query()->where('type', ProcessStartTask::KEY)->where('is_active', true)->whereNotNull('next_run_at')->get() as $task) {
            $uuid = $task->parameterValues()[ProcessStartTask::PARAMETER] ?? null;

            if (is_string($uuid) && $task->next_run_at !== null && (! isset($next[$uuid]) || $task->next_run_at->lt($next[$uuid]))) {
                $next[$uuid] = $task->next_run_at;
            }
        }

        return $next;
    }

    /** @return array<string, string> Tabellenname => Bezeichnung */
    private function tables(App $app): array
    {
        return CustomTable::query()->where('app_id', $app->id)->get()
            ->mapWithKeys(static fn (CustomTable $table): array => [(string) $table->name => (string) $table->label])->all();
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  Collection<int, ProcessInstance>  $instances
     * @param  array<string, string>  $tables
     */
    private function tile(User $user, ProcessDefinition $definition, array $document, Collection $instances, ?CarbonInterface $next, array $tables, bool $instancesLink): AutomationTile
    {
        $last = $instances->get((int) $definition->getAttribute('last_instance_id'));
        $open = $definition->isProcess() ? null : $instances->get((int) $definition->getAttribute('open_instance_id'));
        $table = ProcessTriggers::table($document);

        $active = self::startable($definition);

        $button = match (true) {
            ! $active => AutomationTile::INACTIVE,
            $table !== null => AutomationTile::NONE,
            $open !== null && $open->status === ProcessInstance::WAITING && ! $open->waitsAtWaitPoint() && ProcessPermissions::canControlInstance($user, $open) => AutomationTile::PREVIEW,
            $open !== null => AutomationTile::RUNNING,
            default => AutomationTile::START,
        };

        $shown = $open ?? $last;

        return new AutomationTile(
            definition: $definition,
            personal: $definition->isPersonal(),
            button: $button,
            last: $last,
            open: $open,
            running: (int) $definition->getAttribute('running_count'),
            waiting: (int) $definition->getAttribute('waiting_count'),
            next: $next,
            recordTable: $table === null ? null : ($tables[$table] ?? $table),
            recordTableName: $table,
            manualAtRecord: $table !== null && (($document['trigger'][ProcessFormat::MANUAL_START] ?? false) === true),
            instancesLink: $instancesLink && ! $definition->isPersonal(),
            viewInstance: $shown !== null && ProcessPermissions::canViewInstance($user, $shown),
            active: $active,
        );
    }

    /**
     * Gruppen in ihrer Reihenfolge, nur mit Kacheln; zuletzt „Weitere“ für Definitionen ohne Gruppe.
     *
     * @param  Collection<int, AutomationTile>  $tiles
     * @return list<array{group: ProcessGroup|null, tiles: list<AutomationTile>}>
     */
    private function sections(App $app, Collection $tiles): array
    {
        $byGroup = $tiles->groupBy(static fn (AutomationTile $tile): int => (int) $tile->definition->process_group_id);
        $sections = [];

        foreach (ProcessGroup::query()->where('app_id', $app->id)->ordered()->get() as $group) {
            if ($byGroup->has($group->id)) {
                $sections[] = ['group' => $group, 'tiles' => $byGroup->get($group->id)->values()->all()];
            }
        }

        $grouped = array_map(static fn (array $section): int => (int) $section['group']?->id, $sections);
        $rest = $tiles->reject(static fn (AutomationTile $tile): bool => in_array((int) $tile->definition->process_group_id, $grouped, true))->values();

        if ($rest->isNotEmpty()) {
            $sections[] = ['group' => null, 'tiles' => $rest->all()];
        }

        return $sections;
    }

    /** Offene Aufgaben der Person in der App (wie „Meine Aufgaben“). */
    private function openTasks(User $user, App $app): int
    {
        $ids = $this->tasks->visibleOpenIds($user);

        return $ids === [] ? 0 : HumanTask::query()->whereIn('id', $ids)->where('app_id', $app->id)->count();
    }

    /**
     * Vorschauen von Läufen der App, die auf die Person warten: von ihr gestartet, noch nicht verfallen.
     *
     * @return list<ProcessInstance>
     */
    private function previews(User $user, App $app): array
    {
        return ProcessInstance::query()->where('app_id', $app->id)->where('user_id', $user->id)
            ->where('status', ProcessInstance::WAITING)->whereNotNull('process_definition_id')
            ->where(static fn (Builder $query): Builder => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('process_definition')->orderBy('expires_at')->get()
            ->filter(static fn (ProcessInstance $instance): bool => $instance->process_definition?->kind === ProcessFormat::RUN && ! $instance->waitsAtWaitPoint())
            ->values()->all();
    }
}
