<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\Backup\AppActivity;
use App\DynamicData\Undo\UndoLog;
use App\DynamicData\Undo\UndoSource;
use App\DynamicData\Write\WriteOptions;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Rücknahme einer Instanz über den Kopf je Kennung (ARCHITECTURE Nr. 50, PROCESSES.md §7.6): Die Datensätze stehen im
 * Schrittprotokoll (process_steps mit Tabelle und Schlüssel in output), die alten Werte im Änderungsprotokoll unter der
 * Kennung `process:<uuid>`. Angelegte Datensätze gehen in den Papierkorb, geänderte bekommen ihre alten Werte, gelöschte
 * kommen zurück. Mitteilungen (`undo: none`) und vergebene Nummern (Nr. 26) bleiben und werden gemeldet.
 *
 * Akteur wie beim Lauf (Entscheid 1 zu P1b.1): ein Lauf für alle mit der deklarierten Wirkung (ohne Zeilenrechte, nur
 * die Datensätze, die dieser Lauf geschrieben hat), ein persönlicher Lauf als seine Eigentümerin mit ihren Rechten.
 */
final readonly class ProcessUndo implements UndoSource
{
    /** Befehle, deren Wirkung die Rücknahme zurücknimmt. */
    public const array RECORD_COMMANDS = ['record.create', 'record.update', 'record.delete', 'record.restore'];

    /** So viele Datensätze ordnet die Vorschau ein (wie BulkUndo::SCAN). */
    public const int SCAN = 500;

    public function __construct(public ProcessInstance $instance) {}

    public function run(): string
    {
        return $this->instance->run();
    }

    /** Lauf für alle (deklarierte Wirkung) oder persönlicher Lauf (Eigentümerin). */
    public function declared(): bool
    {
        return $this->instance->process_definition?->owner_id === null;
    }

    public function items(): array
    {
        $byTable = [];

        $steps = ProcessStep::query()->where('process_instance_id', $this->instance->id)->where('status', ProcessStep::DONE)
            ->whereIn('command', self::RECORD_COMMANDS)->orderBy('id')->get(['output']);

        foreach ($steps as $step) {
            $output = (array) ($step->output ?? []);

            if (! isset($output['table'], $output['id']) || ! is_string($output['table'])) {
                continue;
            }

            $byTable[$output['table']][(string) $output['id']] = $output['id'];
        }

        $items = [];

        foreach ($byTable as $table => $ids) {
            foreach ($ids as $id) {
                $items[] = ['table' => (string) $table, 'id' => $id];
            }
        }

        return $items;
    }

    /**
     * Lauf für alle: nur Datensätze, die dieser Lauf geschrieben hat (items()), ohne Zeilenrechte (Nr. 49, 50);
     * persönlicher Lauf: mit den Zeilenrechten der Eigentümerin, die zurücknimmt (Nr. 51).
     */
    public function load(CustomTable $table, array $ids): Collection
    {
        $query = $this->declared()
            ? DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()
            : DynamicRecord::forTable($table)->newQuery();

        return $query->withTrashed()->whereKey($ids)->get()->keyBy(static fn (DynamicRecord $record): int|string => $record->getKey());
    }

    public function assess(CustomTable $table, ?DynamicRecord $record, ?array $logged): array
    {
        return UndoLog::classify($table, $record, $logged);
    }

    public function allows(?User $user): bool
    {
        return $this->problem($user) === null;
    }

    /**
     * Grund, warum die Person jetzt nicht zurücknehmen darf, als Code; null = darf.
     *
     * - Recht: wer die Instanz steuern darf (ProcessInstancePolicy); bei persönlichen Läufen nur die Eigentümerin
     * - Zustand: beendet, noch nicht (vollständig) zurückgenommen
     * - Änderungsprotokoll eingeschaltet, App seither nicht wiederhergestellt
     */
    public function problem(?User $user): ?string
    {
        return match (true) {
            $user === null || ! $user->can('undo', $this->instance) => 'not_allowed',
            $this->instance->isOpen() => 'open',
            $this->instance->undone_at !== null && (int) (((array) ($this->instance->undo_result ?? []))['skipped'] ?? 0) === 0 => 'undone',
            ! (bool) config('activitylog.enabled', true) => 'no_log',
            $this->restoredSince() => 'restored',
            default => null,
        };
    }

    public function writeOptions(string $run): WriteOptions
    {
        return WriteOptions::process($run, $this->declared());
    }

    public function undoFields(CustomTable $table): array
    {
        return UndoLog::activeFields($table);
    }

    public function complete(string $run, array $result, array $reverted): void
    {
        $user = auth()->user();

        $this->instance->forceFill([
            'status' => ProcessInstance::UNDONE,
            'undone_at' => now(),
            'undone_by' => $user instanceof User ? $user->id : null,
            'undo_result' => [...$result, 'notifications' => $this->notifications()],
        ])->save();
    }

    public function notes(): string
    {
        $notifications = $this->notifications();

        return $notifications === 0 ? '' : ' '.trans_choice('processes.undo.notifications_remain', $notifications, ['count' => $notifications]);
    }

    public function undoRun(): string
    {
        return ProcessFormat::undoRun($this->instance->uuid);
    }

    public function describe(): string
    {
        return ($this->instance->process_definition?->displayName() ?? '–').': '.__('work.bulk.undo.label');
    }

    /** Mitteilungen dieses Laufs: bleiben, weil sie versandt sind (UndoMode::None). */
    public function notifications(): int
    {
        return ProcessStep::query()->where('process_instance_id', $this->instance->id)->where('status', ProcessStep::DONE)->where('command', 'notify')->count();
    }

    /**
     * Vorschau für die Bestätigung: die ersten SCAN Datensätze einordnen, ohne zu schreiben; Zählungen je Einordnung
     * und je Tabelle.
     *
     * @return array{counts: array<string, int>, tables: array<string, array{label: string, count: int}>, total: int, partial: bool, notifications: int}
     */
    public function preview(): array
    {
        $items = $this->items();
        $counts = array_fill_keys(UndoSource::STATUSES, 0);
        $tables = [];
        $byTable = [];

        foreach (array_slice($items, 0, self::SCAN) as $item) {
            $byTable[$item['table']][] = $item['id'];
        }

        foreach ($byTable as $name => $ids) {
            $table = CustomTable::query()->with('fields')->where('name', $name)->first();

            if ($table === null) {
                $counts[UndoSource::GONE] += count($ids);

                continue;
            }

            $records = $this->load($table, $ids);
            $logged = UndoLog::logged($table, $ids, $this->run());
            $tables[$name] = ['label' => $table->label, 'count' => 0];

            foreach ($ids as $id) {
                [$status] = $this->assess($table, $records->get($id), $logged[(string) $id] ?? null);
                $counts[$status]++;

                if ($status === UndoSource::REVERT) {
                    $tables[$name]['count']++;
                }
            }
        }

        return ['counts' => $counts, 'tables' => $tables, 'total' => count($items), 'partial' => count($items) > self::SCAN, 'notifications' => $this->notifications()];
    }

    /** Wurde eine der Tabellen dieses Laufs nach seinem Ende wiederhergestellt (B-141 W2)? Dann gibt es den Stand nicht mehr. */
    private function restoredSince(): bool
    {
        $end = $this->instance->finished_at ?? $this->instance->started_at;

        foreach (array_unique(array_column($this->items(), 'table')) as $name) {
            $table = CustomTable::query()->where('name', $name)->first();
            $restored = $table === null ? null : AppActivity::lastRestore($table);

            if ($restored !== null && $end !== null && $end->lessThanOrEqualTo($restored)) {
                return true;
            }
        }

        return false;
    }
}
