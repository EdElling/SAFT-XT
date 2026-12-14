<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Write\WriteContext;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessWait;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Abonnements wartender Instanzen auf Datensätze (`wait when`, B-142 P3.2, ARCHITECTURE Nr. 87, PROCESSES.md §7.3).
 *
 * - **Schreibweg:** WritePhases und RecordWriter::persist() melden jeden geänderten, gelöschten oder neu berechneten
 *   Datensatz (touched()). Hat seine Tabelle keine Abonnements, kostet das keine Abfrage: Die Liste der Tabellen mit
 *   Abonnements liegt im Cache und wird je Anfrage einmal gelesen. Sonst markiert der Writer die Abonnements des
 *   Datensatzes **in seiner Transaktion** (`touched_at`) und prüft die Instanzen nach dem Commit sofort.
 * - **Kein verlorenes Wecken:** Das Stück, das abonniert, sperrt den Datensatz, wertet aus und legt die Zeile in
 *   derselben Transaktion an; ein gleichzeitiger Schreibvorgang wartet auf die Sperre und findet die Zeile danach. Die
 *   Markierung überlebt einen Abbruch nach dem Commit: Die Aufgabenart „Prozesse fortsetzen“ (bzw. ohne Cron die
 *   Seiten) arbeitet markierte Abonnements nach und gleicht dabei die Liste im Cache mit der Datenbank ab (heal());
 *   Tabellen, die dabei neu dazukommen, werden einmal ganz geprüft. Bedingungen sind Zustände, keine Ereignisse: Eine
 *   Prüfung zu viel schadet nie.
 *
 * Seit P4.3 (Nr. 93) auch Abonnements auf eine Arbeit (`work_item_id`, ohne Datensatz): Endet sie, weckt workEnded()
 * die Instanz; was liegen bleibt, holt workDue() nach.
 *
 * Als „scoped“ gebunden: Liste und vorgemerkte Datensätze gelten je Anfrage bzw. Arbeit.
 */
final class ProcessWaits
{
    private const string CACHE_KEY = 'process_waits.tables';

    /** @var array<int, true>|null Tabellen mit Abonnements (id), je Anfrage einmal gelesen */
    private ?array $tables = null;

    /** @var array<string, array{0: int, 1: string}> im laufenden Schreibvorgang markierte Datensätze */
    private array $pending = [];

    /** Wird nach dem Commit schon geprüft (ein Durchgang je äusserstem Schreibvorgang)? */
    private bool $queued = false;

    /**
     * Abonnement anlegen bzw. die Markierung löschen, wenn die Instanz weiter wartet. In der Transaktion des Stücks, das
     * den Datensatz gesperrt hält.
     */
    public function subscribe(ProcessInstance $instance, string $block, CustomTable $table, int|string $key): void
    {
        ProcessWait::query()->updateOrInsert(
            ['process_instance_id' => $instance->id],
            ['block' => $block, 'custom_table_id' => $table->id, 'record_key' => (string) $key, 'touched_at' => null, 'created_at' => now()],
        );

        if (! isset($this->tableIds()[(int) $table->id])) {
            // Erst nach dem Commit sieht eine andere Anfrage die Zeile; vorher läse sie die alte Liste neu ein.
            $this->forget();
            DB::afterCommit(fn () => $this->forget());
        }
    }

    /**
     * Auf eine Arbeit warten (B-142 P4.3, Nr. 93): Abonnement ohne Datensatz, in der Transaktion des Stücks, das die
     * Arbeit angelegt hat. Endet die Arbeit, weckt workEnded() die Instanz.
     */
    public function subscribeWork(ProcessInstance $instance, string $block, WorkItem $item): void
    {
        ProcessWait::query()->updateOrInsert(
            ['process_instance_id' => $instance->id],
            ['block' => $block, 'custom_table_id' => null, 'record_key' => null, 'work_item_id' => $item->id, 'touched_at' => null, 'created_at' => now()],
        );
    }

    /**
     * Eine Arbeit ist zu Ende (WorkFinished): Wartet eine Instanz auf sie, läuft ihr nächstes Stück sofort. Ein Fehler
     * hier darf den Abschluss der Arbeit nicht stören; liegen gebliebene Abonnements holt workDue() nach.
     */
    public function workEnded(WorkItem $item): void
    {
        $instances = ProcessWait::query()->where('work_item_id', $item->id)->pluck('process_instance_id');

        foreach ($instances as $id) {
            $instance = ProcessInstance::query()->find($id);

            if ($instance === null) {
                continue;
            }

            try {
                app(ProcessService::class)->workEnded($instance, $item);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Abonnements auf Arbeiten, die nicht mehr offen sind (Aufgabenart „Prozesse fortsetzen“): Das Wecken nach dem Ende
     * ging verloren, z. B. weil der Prozess mittendrin abbrach.
     *
     * @return list<ProcessInstance> die Instanzen, die weiterliefen
     */
    public function workDue(?int $definitionId = null, ?float $deadline = null): array
    {
        $continued = [];
        $waits = ProcessWait::query()->whereNotNull('work_item_id')
            ->whereNotIn('work_item_id', WorkItem::query()->whereIn('status', WorkItem::OPEN)->select('id'))
            ->when($definitionId !== null, static fn ($query) => $query->whereIn('process_instance_id', ProcessInstance::query()->where('process_definition_id', $definitionId)->select('id')))
            ->orderBy('id')->get(['process_instance_id', 'work_item_id']);

        foreach ($waits as $wait) {
            if ($deadline !== null && microtime(true) >= $deadline) {
                break;
            }

            $instance = ProcessInstance::query()->find($wait->process_instance_id);
            $item = WorkItem::query()->find($wait->work_item_id);

            if ($instance === null || $item === null) {
                continue;
            }

            try {
                if (app(ProcessService::class)->workEnded($instance, $item)) {
                    $continued[] = $instance;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $continued;
    }

    /** Abonnement der Instanz beenden (Bedingung erfüllt, Frist, Abbruch, Ende). */
    public function release(ProcessInstance $instance): void
    {
        ProcessWait::query()->where('process_instance_id', $instance->id)->delete();
    }

    /** Markierung löschen: geprüft, die Instanz wartet weiter. */
    public function settle(ProcessInstance $instance): void
    {
        ProcessWait::query()->where('process_instance_id', $instance->id)->update(['touched_at' => null]);
    }

    /**
     * Vom Schreibweg: Dieser Datensatz wurde geändert, gelöscht oder neu berechnet. Ohne Abonnement auf der Tabelle keine
     * Abfrage; sonst die Abonnements des Datensatzes markieren und nach dem Commit prüfen.
     */
    public function touched(DynamicRecord $record): void
    {
        if ($this->tableIds() === [] || ! $record->hasSoftDeleteColumn()) {
            return;
        }

        $tableId = $record->customTable()?->id;
        $key = $record->getKey();

        if ($tableId === null || $key === null || ! isset($this->tableIds()[(int) $tableId])) {
            return;
        }

        $tableId = (int) $tableId;

        $marked = ProcessWait::query()->where('custom_table_id', $tableId)->where('record_key', (string) $key)->update(['touched_at' => now()]);

        if ($marked === 0) {
            return;
        }

        $this->pending[$tableId.'|'.$key] = [$tableId, (string) $key];

        if (! $this->queued) {
            $this->queued = true;
            WriteContext::afterCommit(function (): void {
                [$pending, $this->pending, $this->queued] = [$this->pending, [], false];

                foreach ($pending as [$tableId, $key]) {
                    $this->check(ProcessWait::query()->where('custom_table_id', $tableId)->where('record_key', $key)->whereNotNull('touched_at'));
                }
            });
        }
    }

    /**
     * Alle Abonnements einer App markieren (nach dem Wiederherstellen, Nr. 34: Der Abgleich schreibt am Writer vorbei).
     * Geprüft wird beim nächsten Durchgang der Aufgabe.
     *
     * @return int Zahl der markierten Abonnements
     */
    public function touchApp(int $appId): int
    {
        return ProcessWait::query()
            ->whereIn('custom_table_id', CustomTable::query()->where('app_id', $appId)->select('id'))
            ->update(['touched_at' => now()]);
    }

    /**
     * Markierte Abonnements nacharbeiten (Aufgabenart „Prozesse fortsetzen“, ohne Cron die Seiten) und vorher die Liste
     * im Cache mit der Datenbank abgleichen.
     *
     * @return list<ProcessInstance> die Instanzen, die weiterliefen
     */
    public function checkTouched(?int $definitionId = null, ?float $deadline = null): array
    {
        if ($definitionId === null) {
            $this->heal();
        }

        return $this->check(ProcessWait::query()->whereNotNull('touched_at')
            ->when($definitionId !== null, static fn ($query) => $query->whereIn('process_instance_id', ProcessInstance::query()->where('process_definition_id', $definitionId)->select('id'))), $deadline);
    }

    /**
     * Liste im Cache mit der Datenbank abgleichen; Abonnements auf Tabellen, die in der Liste fehlten, einmal ganz
     * markieren (ein Schreibvorgang mit veralteter Liste könnte sie übergangen haben).
     */
    public function heal(): void
    {
        // Abonnements von Instanzen, die nicht mehr offen sind (z. B. abgebrochen, weil eine andere Version freigegeben
        // wurde), halten sonst ihre Tabelle in der Liste.
        ProcessWait::query()->whereNotIn('process_instance_id', ProcessInstance::query()->whereIn('status', ProcessInstance::OPEN)->select('id'))->delete();

        $cached = Cache::get(self::CACHE_KEY);
        $actual = self::read();

        if ($cached === $actual) {
            return;
        }

        $added = array_values(array_diff($actual, is_array($cached) ? $cached : []));
        Cache::forever(self::CACHE_KEY, $actual);
        $this->tables = array_fill_keys($actual, true);

        if (is_array($cached) && $added !== []) {
            ProcessWait::query()->whereIn('custom_table_id', $added)->whereNull('touched_at')->update(['touched_at' => now()]);
        }
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->tables = null;
    }

    /**
     * @param  Builder<ProcessWait>  $waits
     * @return list<ProcessInstance>
     */
    private function check(Builder $waits, ?float $deadline = null): array
    {
        $continued = [];
        $service = app(ProcessService::class);

        foreach ($waits->orderBy('id')->pluck('process_instance_id') as $id) {
            if ($deadline !== null && microtime(true) >= $deadline) {
                break;
            }

            $instance = ProcessInstance::query()->find($id);

            if ($instance === null) {
                continue;
            }

            try {
                if ($service->recheck($instance)) {
                    $continued[] = $instance;
                }
            } catch (Throwable $e) {
                // Der auslösende Schreibvorgang ist committet: Ein Fehler hier darf ihn nicht scheitern lassen. Die
                // Markierung bleibt, die Aufgabe versucht es wieder.
                report($e);
            }
        }

        return $continued;
    }

    /** @return array<int, true> */
    private function tableIds(): array
    {
        if ($this->tables === null) {
            $ids = Cache::get(self::CACHE_KEY);

            if (! is_array($ids)) {
                $ids = self::read();
                Cache::forever(self::CACHE_KEY, $ids);
            }

            $this->tables = array_fill_keys(array_map('intval', $ids), true);
        }

        return $this->tables;
    }

    /** @return list<int> */
    private static function read(): array
    {
        return ProcessWait::query()->whereNotNull('custom_table_id')->distinct()->orderBy('custom_table_id')->pluck('custom_table_id')->map(static fn (mixed $id): int => (int) $id)->all();
    }
}
