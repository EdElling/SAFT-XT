<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessInstance;
use App\Models\WorkItem;
use App\Work\Types\UndoWork;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Einmalige Ausführungen nach ihrer Frist löschen (B-275/E2, WORKFLOWS.md Abschnitt 4): nie freigegebene und ausgeführte
 * mit je eigener Frist. Nur Instanzen mit eigener Definition; eine Instanz, deren Definition gelöscht wurde, bleibt.
 *
 * - Die Frist zählt ab dem Ende, nach einer Rücknahme ab der Rücknahme. Offenes und Vorschläge, die noch auf die Freigabe
 *   warten, bleiben, ebenso, woran gerade eine Rücknahme arbeitet.
 * - Eine Folge geht nur als Ganzes: Es zählt ihr spätestes Ende, und sobald ein Glied freigegeben war, die Frist der
 *   ausgeführten.
 * - Schritte, Wartepunkte und Aufgaben gehen über die Fremdschlüssel mit, der Ordner der Instanz gleich danach; von ihr
 *   gelöste Dateien räumt der FilePruner auf. Unterprozesse und To-dos bleiben, das Änderungsprotokoll ebenso.
 */
final readonly class OneOffPruner
{
    public function __construct(private StartableDefinitions $startable) {}

    /**
     * @param  Builder<ProcessInstance>|null  $query  Eingrenzung der ersten Läufe; null = alle
     * @return array{proposed: int, executed: int} gelöschte Instanzen, nie freigegebene und ausgeführte
     */
    public function prune(int $proposedDays, int $executedDays, ?Builder $query = null): array
    {
        $deleted = ['proposed' => 0, 'executed' => 0];
        $earliest = now()->subDays(max(1, min($proposedDays, $executedDays)));

        $heads = ($query ?? ProcessInstance::query())
            ->whereNotNull('definition')->whereNull('parent_id')
            ->whereNotIn('status', [...ProcessInstance::OPEN, ProcessInstance::PROPOSED])
            ->where(static fn (Builder $query): Builder => $query->whereNull('finished_at')->orWhere('finished_at', '<', $earliest))
            ->pluck('id');

        foreach ($heads as $id) {
            $chain = $this->delete((int) $id, max(1, $proposedDays), max(1, $executedDays));

            foreach ($chain as $instance) {
                ProcessFiles::disk()->deleteDirectory(ProcessFiles::directory($instance));
                $deleted[$instance->approved_at === null ? 'proposed' : 'executed']++;
            }
        }

        if (array_sum($deleted) > 0) {
            $this->startable->flush();
        }

        return $deleted;
    }

    /**
     * Folge unter Sperre erneut prüfen und löschen.
     *
     * @return Collection<int, ProcessInstance> die gelöschten; leer, wenn die Folge bleibt
     */
    private function delete(int $headId, int $proposedDays, int $executedDays): Collection
    {
        return DB::transaction(function () use ($headId, $proposedDays, $executedDays): Collection {
            $chain = ProcessInstance::query()
                ->where(static fn (Builder $query): Builder => $query->whereKey($headId)->orWhere('parent_id', $headId))
                ->orderBy('id')->lockForUpdate()->get();

            $days = $chain->contains(static fn (ProcessInstance $i): bool => $i->approved_at !== null) ? $executedDays : $proposedDays;
            $before = now()->subDays($days);

            $keep = $chain->contains(static fn (ProcessInstance $i): bool => $i->isOpen() || $i->isProposed() || ! self::ended($i)->lessThan($before));

            if ($keep || $this->undoing($chain)) {
                return new Collection;
            }

            // Zuerst die Glieder: Sie verweisen auf den ersten Lauf.
            ProcessInstance::query()->whereKey($chain->modelKeys())->where('parent_id', $headId)->delete();
            ProcessInstance::query()->whereKey($headId)->delete();

            return $chain;
        });
    }

    /** Ende der Instanz, nach einer Rücknahme deren Zeitpunkt. */
    private static function ended(ProcessInstance $instance): Carbon
    {
        $end = Carbon::parse($instance->finished_at ?? $instance->updated_at ?? now());

        return $instance->undone_at === null ? $end : $end->max($instance->undone_at);
    }

    /** @param  Collection<int, ProcessInstance>  $chain */
    private function undoing(Collection $chain): bool
    {
        return WorkItem::query()->where('type', UndoWork::KEY)->whereIn('status', WorkItem::OPEN)->get()
            ->contains(static fn (WorkItem $item): bool => ($item->parameterValues()['source'] ?? null) === UndoWork::PROCESS
                && $chain->contains('id', (int) ($item->parameterValues()['id'] ?? 0)));
    }
}
