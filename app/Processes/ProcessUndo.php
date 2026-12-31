<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\Backup\AppActivity;
use App\DynamicData\Undo\UndoLog;
use App\DynamicData\Undo\UndoSource;
use App\DynamicData\Write\WriteOptions;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rücknahme einer Instanz über den Kopf je Kennung (ARCHITECTURE Nr. 50, PROCESSES.md §7.6): Die Datensätze stehen im
 * Schrittprotokoll (process_steps mit Tabelle und Schlüssel in output), die alten Werte im Änderungsprotokoll unter der
 * Kennung `process:<uuid>`. Angelegte Datensätze gehen in den Papierkorb, geänderte bekommen ihre alten Werte, gelöschte
 * kommen zurück. Mitteilungen und versandte E-Mails (`undo: none`, Nr. 91) und vergebene Nummern (Nr. 26) bleiben und
 * werden gemeldet. Von `file.detach` gelöste Dateien (B-142 P4.2) kommen zurück: RecordFiles::sync() hat sie geparkt. Erzeugte
 * Dokumente (B-142 P1b.2) bleiben ebenso, wo sie sind (Sammeldatei, Download); ein im Datensatz abgelegtes wird gelöst
 * (die Änderung des Dateifelds geht zurück, RecordFiles::sync() entfernt die Datei).
 *
 * Änderungen, die Regeln nachher unter der Kennung des Laufs schrieben (B-142 P2.2, PROCESSES.md Frage 27), gehen mit
 * zurück; die Rücknahme selbst führt keine Regeln aus.
 *
 * Prozesse (B-142 P3.4b, ARCHITECTURE Nr. 90): Ein Gang nimmt die Instanz und alle ihre Unterprozesse zurück (über
 * `caller_id`, alle Ebenen, mit und ohne Warten), jede mit ihrer eigenen Kennung, rückwärts in der Reihenfolge des
 * Schreibens. Angeboten wird er nur an der obersten Instanz, wenn der ganze Baum beendet ist. Aufgaben, To-dos und über
 * `process.start` gestartete Prozesse bleiben und werden gemeldet.
 *
 * Strukturbefehle (B-142 P4.4, Nr. 94): Angelegte Auswertungen und Menüeinträge werden gelöscht, solange unverändert;
 * Geändertes und Gelöschtes bleibt und wird genannt (StructureUndo).
 *
 * Akteur wie beim Lauf (Entscheid 1 zu P1b.1): ein Lauf für alle mit der deklarierten Wirkung (ohne Zeilenrechte, nur
 * die Datensätze, die dieser Lauf geschrieben hat), ein persönlicher Lauf als seine Eigentümerin mit ihren Rechten.
 */
final readonly class ProcessUndo implements UndoSource
{
    /** Befehle, deren Wirkung die Rücknahme zurücknimmt. */
    public const array RECORD_COMMANDS = ['record.create', 'record.update', 'record.delete', 'record.restore', ProcessFormat::UPDATE_WHERE, ProcessFormat::CREATE_EACH, ProcessFormat::FILE_ATTACH, ProcessFormat::FILE_DETACH];

    /** So viele Datensätze ordnet die Vorschau ein (wie BulkUndo::SCAN). */
    public const int SCAN = 500;

    public function __construct(public ProcessInstance $instance) {}

    public function run(): string
    {
        return $this->instance->run();
    }

    /** Eine Kennung je Instanz; eine Folge aus dem Assistenten teilt sich die Kennung ihres ersten Laufs (Nr. 65). */
    public function runs(): array
    {
        if ($this->instance->isAdHoc()) {
            return [$this->run()];
        }

        return ProcessInstance::query()->whereKey($this->instances())->orderBy('id')->get()
            ->map(static fn (ProcessInstance $instance): string => $instance->run())->values()->all();
    }

    /**
     * Lauf für alle (deklarierte Wirkung) oder persönlicher Lauf (Eigentümerin). Ist die Definition gelöscht, weiss SAFT
     * nicht mehr, ob der Lauf persönlich war, und die Freigabe ist weg: Es gelten die Rechte der Person, die zurücknimmt.
     */
    public function declared(): bool
    {
        return $this->instance->process_definition !== null && ! $this->instance->actsAsPerson();
    }

    /**
     * Instanzen, deren Wirkung zurückgeht: bei einer Folge aus dem Assistenten (Stufe B) der erste Lauf und alle
     * freigegebenen Glieder unter derselben Kennung (Nr. 65), sonst die Instanz und alle ihre Unterprozesse (Nr. 90).
     *
     * @return list<int>
     */
    public function instances(): array
    {
        return $this->instance->isAdHoc() ? $this->instance->chainIds() : $this->instance->treeIds();
    }

    /** Zahl der Unterprozesse, die mit zurückgehen. */
    public function subprocesses(): int
    {
        return $this->instance->isAdHoc() ? 0 : count($this->instances()) - 1;
    }

    /**
     * Rückwärts in der Reihenfolge des Laufs (B-142 P1b.2): Was zuletzt geschrieben wurde, kommt zuerst zurück, die
     * Positionen also vor ihrer Rechnung. Ein Schritt nennt einen Datensatz (`table`, `id`) oder mehrere (`records`:
     * Schlüssel in `table` bei update_where, Paare aus Tabelle und Schlüssel bei create_each). Ein Datensatz, den mehrere
     * Schritte nennen (angelegt, dann ein Dokument abgelegt), zählt beim frühesten, damit die Kinder vor ihm kommen.
     */
    public function items(): array
    {
        $byTable = [];

        $steps = ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)
            ->whereIn('command', [...self::RECORD_COMMANDS, ProcessFormat::DOCUMENT])->orderByDesc('id')->get(['command', 'output']);

        $ordered = [];

        foreach ($steps as $step) {
            // Ein Dokument ändert den Datensatz nur, wenn es abgelegt wurde.
            if ($step->command === ProcessFormat::DOCUMENT && ! (bool) (((array) ($step->output ?? []))['stored'] ?? false)) {
                continue;
            }

            // Ein Datensatz steht dort, wo er zuerst geschrieben wurde (beim Anlegen), nicht bei einer späteren Ablage.
            foreach (array_reverse(self::records((array) ($step->output ?? []))) as [$table, $id]) {
                unset($ordered[$table."\0".$id]);
                $ordered[$table."\0".$id] = [$table, $id];
            }
        }

        // Folgeänderungen der Regeln unter dieser Kennung (B-142 P2.2, Frage 27) zuerst: Sie kamen nach ihrem Auslöser,
        // und ein angelegter Folgedatensatz verweist oft auf ihn (Löschsperre).
        // Ebenso, was ein Import des Laufs angelegt hat (B-142 P4.3): Es steht in keinem Schritt.
        $ordered = [...UndoLog::ruleFollowUps($this->runs()), ...UndoLog::imported($this->runs()), ...$ordered];

        foreach ($ordered as [$table, $id]) {
            $byTable[$table][(string) $id] = $id;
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
     * Datensätze eines Schritts als Paare aus Tabelle und Schlüssel.
     *
     * @param  array<string, mixed>  $output
     * @return list<array{0: string, 1: int|string}>
     */
    public static function records(array $output): array
    {
        $table = is_string($output['table'] ?? null) ? $output['table'] : null;

        if (! is_array($output['records'] ?? null)) {
            return $table !== null && (is_int($output['id'] ?? null) || is_string($output['id'] ?? null)) ? [[$table, $output['id']]] : [];
        }

        $pairs = [];

        foreach ($output['records'] as $record) {
            if (is_array($record) && is_string($record['table'] ?? null) && (is_int($record['id'] ?? null) || is_string($record['id'] ?? null))) {
                $pairs[] = [$record['table'], $record['id']];
            } elseif ($table !== null && (is_int($record) || is_string($record))) {
                $pairs[] = [$table, $record];
            }
        }

        return $pairs;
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
            ProcessInstance::query()->whereKey($this->instances())->whereIn('status', ProcessInstance::OPEN)->exists() => 'open',
            $this->instance->undone_at !== null && (int) (((array) ($this->instance->undo_result ?? []))['skipped'] ?? 0) === 0 => 'undone',
            ! (bool) config('activitylog.enabled', true) => 'no_log',
            $this->restoredSince() => 'restored',
            default => null,
        };
    }

    /** Ohne Regeln (B-142 P2.2, PROCESSES.md Frage 27): Die Rücknahme stellt einen früheren Stand her, auch den, den Regeln schrieben. */
    public function writeOptions(string $run): WriteOptions
    {
        return ($this->instance->fromAssistant() ? WriteOptions::assistant($run) : WriteOptions::process($run, $this->declared()))->withoutRules();
    }

    public function undoFields(CustomTable $table): array
    {
        return UndoLog::activeFields($table);
    }

    public function complete(string $run, array $result, array $reverted): void
    {
        $user = auth()->user();
        // Angelegte Auswertungen und Menüeinträge (B-142 P4.4, Frage 13): löschen, solange unverändert.
        $structure = StructureUndo::undo($this->instances());

        $this->instance->forceFill([
            'status' => ProcessInstance::UNDONE,
            'undone_at' => now(),
            'undone_by' => $user instanceof User ? $user->id : null,
            'undo_result' => [...$result, 'notifications' => $this->notifications(), 'mails' => $this->mails(), 'documents' => $this->documents(), 'files' => $this->files(), 'tasks' => $this->tasks(), 'started' => $this->started(), 'works' => $this->works(), 'subprocesses' => $this->subprocesses(), 'structure' => $structure],
        ])->save();

        // Glieder einer Folge gehen mit dem ersten Lauf zurück.
        ProcessInstance::query()->whereKey(array_diff($this->instances(), [$this->instance->id]))->update([
            'status' => ProcessInstance::UNDONE,
            'undone_at' => now(),
            'undone_by' => $user instanceof User ? $user->id : null,
        ]);
    }

    public function notes(): string
    {
        $notifications = $this->notifications();
        $documents = $this->documents();

        $tasks = $this->tasks();
        $started = $this->started();
        $works = $this->works();

        $mails = $this->mails();
        $files = $this->files();
        $structure = (array) (((array) ($this->instance->refresh()->undo_result ?? []))['structure'] ?? []);
        $removed = (int) ($structure['removed'] ?? 0);
        $changed = (int) ($structure['changed'] ?? 0);
        $remain = (int) ($structure['remain'] ?? 0);

        return ($removed === 0 ? '' : ' '.trans_choice('processes.undo.structure_removed', $removed, ['count' => $removed]))
            .($changed === 0 ? '' : ' '.trans_choice('processes.undo.structure_changed', $changed, ['count' => $changed]))
            .($remain === 0 ? '' : ' '.trans_choice('processes.undo.structure_remain', $remain, ['count' => $remain]))
            .($files === 0 ? '' : ' '.trans_choice('processes.undo.files_back', $files, ['count' => $files]))
            .($notifications === 0 ? '' : ' '.trans_choice('processes.undo.notifications_remain', $notifications, ['count' => $notifications]))
            .($mails === 0 ? '' : ' '.trans_choice('processes.undo.mails_remain', $mails, ['count' => $mails]))
            .($documents === 0 ? '' : ' '.trans_choice('processes.undo.documents_remain', $documents, ['count' => $documents]))
            .($tasks === 0 ? '' : ' '.trans_choice('processes.undo.tasks_remain', $tasks, ['count' => $tasks]))
            .($started === 0 ? '' : ' '.trans_choice('processes.undo.started_remain', $started, ['count' => $started]))
            .($works === 0 ? '' : ' '.trans_choice('processes.undo.works_remain', $works, ['count' => $works]));
    }

    public function undoRun(): string
    {
        return ProcessFormat::undoRun($this->instance->uuid);
    }

    public function describe(): string
    {
        return $this->instance->displayName().': '.__('work.bulk.undo.label');
    }

    /** Mitteilungen dieses Laufs: bleiben, weil sie versandt sind (UndoMode::None). */
    public function notifications(): int
    {
        return ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)->where('command', 'notify')->count();
    }

    /**
     * Versandte E-Mails (B-142 P4.1, Rest von Frage 9, Nr. 91): Schritte `mail` und versandte Dokumente. Sie sperren die
     * Rücknahme nicht, sie bleiben und werden gemeldet.
     */
    public function mails(): int
    {
        $steps = ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE);
        $sentDocuments = (clone $steps)->where('command', ProcessFormat::DOCUMENT)->get(['output'])
            ->filter(static fn (ProcessStep $step): bool => (int) (((array) $step->output)['sent'] ?? 0) > 0)->count();

        return (clone $steps)->where('command', ProcessFormat::MAIL)->count() + $sentDocuments;
    }

    /**
     * Gelöste Dateien (`file.detach`, B-142 P4.2, Nr. 92): geparkt unter der Kennung, die Rücknahme bringt sie zurück;
     * angehängte gehen mit dem alten Feldwert weg.
     */
    public function files(): int
    {
        return (int) ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)
            ->where('command', ProcessFormat::FILE_DETACH)->get(['output'])
            ->sum(static fn (ProcessStep $step): int => (int) (((array) $step->output)['detached'] ?? 0));
    }

    /** Dokumente dieses Laufs: bleiben, wo sie sind; abgelegte werden vom Datensatz gelöst. */
    public function documents(): int
    {
        return ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)->where('command', ProcessFormat::DOCUMENT)->count();
    }

    /** Aufgaben für Menschen und To-dos (`human`, `task.create`): bleiben, wie sie sind. */
    public function tasks(): int
    {
        return HumanTask::query()->whereIn('process_instance_id', $this->instances())->count()
            + ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)->where('command', ProcessFormat::TASK)->count();
    }

    /** Über `process.start` gestartete Prozesse: eigene Instanzen, sie laufen weiter und lassen sich selbst zurücknehmen. */
    public function started(): int
    {
        return ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)->where('command', ProcessFormat::START)->count();
    }

    /**
     * Gestartete Exporte und Arbeiten (`export.start`, `work.start`, B-142 P4.3, Nr. 93): Was sie getan haben, bleibt.
     * Ein Import (`import.start`) schreibt unter der Kennung des Laufs; seine Datensätze gehen mit der Rücknahme zurück.
     */
    public function works(): int
    {
        return ProcessStep::query()->whereIn('process_instance_id', $this->instances())->where('status', ProcessStep::DONE)
            ->whereIn('command', [ProcessFormat::EXPORT_START, ProcessFormat::WORK_START])->count();
    }

    /**
     * Vorschau für die Bestätigung: die ersten SCAN Datensätze einordnen, ohne zu schreiben; Zählungen je Einordnung
     * und je Tabelle; dazu die Felder, die nicht zurückgehen, weil es sie nicht mehr gibt oder sie inaktiv sind (B-284).
     *
     * @return array{counts: array<string, int>, tables: array<string, array{label: string, count: int}>, lost: list<string>, total: int, partial: bool, notifications: int, mails: int, documents: int, files: int, tasks: int, started: int, works: int, subprocesses: int, structure: array{remove: int, changed: int, remain: int}}
     */
    public function preview(): array
    {
        $items = $this->items();
        $counts = array_fill_keys(UndoSource::STATUSES, 0);
        $tables = [];
        $byTable = [];
        $lost = [];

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
            $logged = UndoLog::logged($table, $ids, $this->runs());
            $tables[$name] = ['label' => $table->label, 'count' => 0];

            foreach ($ids as $id) {
                [$status, $action] = $this->assess($table, $records->get($id), $logged[(string) $id] ?? null);
                $counts[$status]++;
                $lost = [...$lost, ...UndoLog::lost($logged[(string) $id] ?? null, $status, $action)];

                if ($status === UndoSource::REVERT) {
                    $tables[$name]['count']++;
                }
            }
        }

        ksort($lost);

        return ['counts' => $counts, 'tables' => $tables, 'lost' => UndoLog::lostNotes($lost), 'total' => count($items), 'partial' => count($items) > self::SCAN, 'notifications' => $this->notifications(), 'mails' => $this->mails(), 'documents' => $this->documents(), 'files' => $this->files(), 'tasks' => $this->tasks(), 'started' => $this->started(), 'works' => $this->works(), 'subprocesses' => $this->subprocesses(), 'structure' => StructureUndo::preview($this->instances())];
    }

    /** Wurde eine der Tabellen dieses Laufs nach seinem Ende wiederhergestellt (B-141 W2)? Dann gibt es den Stand nicht mehr. */
    private function restoredSince(): bool
    {
        $end = ProcessInstance::query()->whereKey($this->instances())->max('finished_at');
        $end = $end === null ? ($this->instance->finished_at ?? $this->instance->started_at) : Carbon::parse($end);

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
