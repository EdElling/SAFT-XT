<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ProcessVersion;
use App\Models\WorkItem;
use App\Work\WorkService;
use Illuminate\Support\Facades\DB;

/**
 * Halt offener Instanzen, solange die Freigabe ihres Laufs nicht gilt (B-225, ARCHITECTURE Nr. 83): Eine laufende
 * Instanz geht auf „angehalten“, eine wartende bleibt vor der Vorschau, eine angehaltene bleibt angehalten; alle tragen
 * den Grund in `approval_hold`, und Bestätigen bzw. Fortsetzen lehnt ProcessService ab. Die Wartefrist (B-223) läuft
 * weiter. Wird dieselbe Version neu freigegeben, entfällt der Halt (fortgesetzt wird von Hand); wird eine andere Version
 * freigegeben, werden die festgehaltenen Instanzen abgebrochen.
 */
final class ApprovalHold
{
    /**
     * Pseudo-Block der Protokollzeile (wie ProcessExpiry::BLOCK, kein gültiger Block-Schlüssel); als Treffer die laufende
     * Nummer, weil eine Instanz mehrmals festgehalten werden kann (eindeutig je Instanz, Block, Treffer).
     */
    public const string BLOCK = '~approval';

    /** Code im Protokoll der Instanz und im Regelprotokoll. */
    public const string INVALID = 'processes.approval_invalid';

    /** Code, wenn eine andere Version freigegeben wurde und die festgehaltene Instanz abbricht. */
    public const string REPLACED = 'processes.approval_replaced';

    public function __construct(private readonly WorkService $work) {}

    /**
     * Offene Instanzen der Definition festhalten.
     *
     * @return int Anzahl festgehaltener Instanzen
     */
    public function holdOpen(ProcessDefinition $definition, string $problem): int
    {
        $count = 0;

        foreach ($definition->instances()->whereIn('status', ProcessInstance::OPEN)->whereNull('approval_hold')->get() as $instance) {
            $count += $this->hold($instance, $problem) ? 1 : 0;
        }

        return $count;
    }

    /** Eine Instanz festhalten; false, wenn sie inzwischen nicht mehr offen oder schon festgehalten ist. */
    public function hold(ProcessInstance $instance, string $problem): bool
    {
        $held = DB::transaction(function () use ($instance, $problem): bool {
            $locked = ProcessInstance::query()->whereKey($instance->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->isOpen() || $locked->approval_hold !== null) {
                return false;
            }

            $message = __('processes.messages.approval_hold', ['reason' => __('processes.approval.'.$problem)]);
            $values = ['approval_hold' => $problem, 'message' => $message];

            if ($locked->status === ProcessInstance::RUNNING) {
                // Die Arbeit hört beim nächsten Stück auf (ProcessRunner::advance() sieht „angehalten“).
                $values += ['status' => ProcessInstance::PAUSED, 'expires_at' => ProcessExpiry::deadline($locked)];
            }

            $locked->update($values);
            $this->journal($locked, self::INVALID, ['reason' => $problem]);

            return true;
        });

        $instance->refresh();

        return $held;
    }

    /**
     * Nach einer neuen Freigabe: Instanzen derselben Version sind wieder frei (sie bleiben angehalten bzw. wartend, bis
     * jemand fortsetzt bzw. bestätigt), Instanzen einer anderen Version werden abgebrochen.
     *
     * @return array{released: int, cancelled: int}
     */
    public function release(ProcessDefinition $definition, ProcessVersion $approved): array
    {
        $result = ['released' => 0, 'cancelled' => 0];

        foreach ($definition->instances()->whereIn('status', ProcessInstance::OPEN)->whereNotNull('approval_hold')->get() as $instance) {
            if ($instance->process_version_id === $approved->id) {
                $instance->update(['approval_hold' => null, 'message' => __('processes.messages.approval_released')]);
                $result['released']++;

                continue;
            }

            if ($this->cancel($instance)) {
                $result['cancelled']++;
            }
        }

        return $result;
    }

    private function cancel(ProcessInstance $instance): bool
    {
        $cancelled = DB::transaction(function () use ($instance): bool {
            $locked = ProcessInstance::query()->whereKey($instance->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->isOpen()) {
                return false;
            }

            $locked->update(['status' => ProcessInstance::CANCELLED, 'finished_at' => now(), 'message' => __('processes.messages.approval_replaced')]);
            $this->journal($locked, self::REPLACED, []);

            return true;
        });

        if (! $cancelled) {
            return false;
        }

        $instance->refresh();
        $item = $instance->work_item_id === null ? null : WorkItem::query()->find($instance->work_item_id);

        if ($item !== null && $item->isOpen()) {
            $this->work->cancel($item);
        }

        ProcessNotices::approvalReplaced($instance);

        return true;
    }

    /** @param  array<string, mixed>  $output */
    private function journal(ProcessInstance $instance, string $code, array $output): void
    {
        ProcessStep::query()->create([
            'process_instance_id' => $instance->id,
            'block' => self::BLOCK,
            'hit' => (string) (ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', self::BLOCK)->count() + 1),
            'command' => null,
            'status' => ProcessStep::SKIPPED,
            'output' => $output === [] ? null : $output,
            'error_code' => $code,
            'error_field' => null,
            'duration_ms' => 0,
            'created_at' => now(),
        ]);
    }
}
