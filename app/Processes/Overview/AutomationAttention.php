<?php

declare(strict_types=1);

namespace App\Processes\Overview;

use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\RuleRun;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Sicht „Handlungsbedarf“ einer App (B-273 W3, ARCHITECTURE Nr. 107, WORKFLOWS.md §5): was Aufmerksamkeit braucht. Für wen
 * die Läufe und Prozesse der App verwaltet oder überwacht; Rechte nur über `ProcessPermissions` (Leitplanke 7).
 * Fehlgeschlagene und angehaltene Instanzen aus `instanceScope` (wer nur überwacht, sieht nichts Persönliches),
 * ungültige Freigaben der Definitionen, die die Person sieht; offene Anträge und fehlgeschlagene Regeln nur, wer
 * verwaltet (nur sie sieht Regeln und entscheidet Anträge).
 */
final class AutomationAttention
{
    /** Zeitraum für fehlgeschlagene Instanzen und Regeln (Tage). */
    public const int DAYS = 7;

    /** Höchstzahl der Einträge je Abschnitt; die Zahl nennt alle. */
    public const int LIMIT = 5;

    public static function canSee(User $user, ?App $app): bool
    {
        return $app !== null && (ProcessPermissions::canManage($user, $app->id) || ProcessPermissions::canMonitor($user, $app->id));
    }

    /**
     * @return array{failed: array{count: int, items: Collection<int, ProcessInstance>}, held: array{count: int, items: Collection<int, ProcessInstance>}, approvals: EloquentCollection<int, ProcessDefinition>, requests: EloquentCollection<int, ProcessDefinition>|null, rules: list<array{definition: ProcessDefinition, count: int, message: ?string, at: ?Carbon}>|null}
     */
    public function sections(User $user, App $app): array
    {
        $manages = ProcessPermissions::canManage($user, $app->id);

        return [
            'failed' => $this->instances($user, $app, static fn (Builder $query): Builder => $query->where('status', ProcessInstance::FAILED)
                ->where('finished_at', '>=', now()->subDays(self::DAYS))),
            'held' => $this->instances($user, $app, static fn (Builder $query): Builder => $query->where(static fn (Builder $query): Builder => $query
                ->where('status', ProcessInstance::PAUSED)
                ->orWhere(static fn (Builder $query): Builder => $query->whereIn('status', ProcessInstance::OPEN)->whereNotNull('approval_hold')))),
            'approvals' => ProcessDefinition::query()->where('app_id', $app->id)->where('is_active', false)->whereNotNull('approval_problem')
                ->orderBy('sort_order')->orderBy('id')->get()
                ->filter(static fn (ProcessDefinition $definition): bool => ProcessPermissions::canView($user, $definition))->values(),
            'requests' => $manages ? ProcessDefinition::query()->where('app_id', $app->id)->where('request_status', ProcessDefinition::REQUEST_OPEN)
                ->with('owner')->orderBy('requested_at')->get() : null,
            'rules' => $manages ? $this->rules($app) : null,
        ];
    }

    /**
     * @param  callable(Builder<ProcessInstance>): Builder<ProcessInstance>  $where
     * @return array{count: int, items: Collection<int, ProcessInstance>}
     */
    private function instances(User $user, App $app, callable $where): array
    {
        $query = $where(ProcessPermissions::instanceScope(ProcessInstance::query(), $user)->where('app_id', $app->id));

        return [
            'count' => (clone $query)->count(),
            'items' => $query->with(['process_definition.owner', 'user'])->latest('id')->limit(self::LIMIT)->get(),
        ];
    }

    /** @return list<array{definition: ProcessDefinition, count: int, message: ?string, at: ?Carbon}> */
    private function rules(App $app): array
    {
        $runs = RuleRun::query()->where('app_id', $app->id)->where('outcome', RuleRun::ERROR)
            ->where('created_at', '>=', now()->subDays(self::DAYS))
            ->with('process_definition')->latest('id')->limit(1000)->get();

        return $runs->groupBy('process_definition_id')
            ->filter(static fn (Collection $group): bool => $group->first()?->process_definition?->kind === ProcessFormat::RULE)
            ->map(static fn (Collection $group): array => [
                'definition' => $group->first()->process_definition,
                'count' => $group->count(),
                'message' => $group->first()->message,
                'at' => $group->first()->created_at,
            ])
            ->values()->all();
    }
}
