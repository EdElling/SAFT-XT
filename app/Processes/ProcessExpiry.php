<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\WorkItem;
use App\Settings\AppSettings;
use App\Work\WorkService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ablauf wartender und angehaltener Instanzen (B-223, PROCESSES.md §8.4): Wer die Vorschau nicht bestätigt bzw. eine
 * angehaltene Instanz nicht fortsetzt, sperrt den Lauf nur bis `expires_at`. Die Wartezeit kommt aus `limits.expire_hours`
 * der Definition, sonst aus den Einstellungen (Vorgabe 24 Stunden). Abgelaufene Instanzen bricht die Aufgabenart
 * „Abgelaufene Läufe abbrechen“ ab; ohne Cron tun es der nächste Start, das Bestätigen, das Fortsetzen und die
 * Instanzseite. Bis dahin gilt eine abgelaufene Instanz schon nicht mehr als offen (ProcessDefinition::openInstance()).
 */
final class ProcessExpiry
{
    /** Pseudo-Block der Protokollzeile (kein gültiger Block-Schlüssel, ProcessFormat::ID_PATTERN). */
    public const string BLOCK = '~expired';

    public const string PREVIEW_EXPIRED = 'processes.preview_expired';

    public const string PAUSED_EXPIRED = 'processes.paused_expired';

    /** Pflichtgrenze „Start bis“ eines Vorschlags des Assistenten (PROCESSES.md §11, Frage 16). */
    public const int PROPOSAL_HOURS = 24;

    /** Vorschlag des Assistenten nicht binnen der Frist freigegeben (PROCESSES.md §11, „Start bis“). */
    public const string PROPOSAL_EXPIRED = 'processes.proposal_expired';

    public function __construct(private readonly WorkService $work) {}

    /** Wartezeit in Stunden: aus der Definition (`limits.expire_hours`), sonst die Vorgabe der Einstellungen. */
    public static function hours(ProcessInstance $instance): int
    {
        if ($instance->status === ProcessInstance::PROPOSED) {
            return self::PROPOSAL_HOURS;
        }

        $hours = ((array) ($instance->limits ?? []))['expire_hours'] ?? null;

        return is_int($hours) && $hours > 0 ? $hours : max(1, app(AppSettings::class)->process_expire_hours);
    }

    /**
     * Ablaufzeit für eine Instanz, die jetzt wartet bzw. anhält. Ein Prozess (B-142 P3.1, Nr. 86, Frage 44) verfällt
     * nicht: Er sperrt seine Definition nicht, und sein Stand ginge verloren.
     */
    public static function deadline(ProcessInstance $instance): ?CarbonImmutable
    {
        return $instance->isProcess() ? null : CarbonImmutable::now()->addHours(self::hours($instance));
    }

    /**
     * Abgelaufene Instanz abbrechen: Zustand „abgebrochen“, Protokollzeile mit eigenem Code, offene Arbeit abbrechen,
     * Mitteilungen. Unter Sperre der Zeile; eine Instanz, die inzwischen bestätigt oder fortgesetzt wurde, bleibt.
     *
     * @return bool ob die Instanz abgebrochen wurde
     */
    public function expire(ProcessInstance $instance): bool
    {
        $code = DB::transaction(function () use ($instance): ?string {
            $locked = ProcessInstance::query()->whereKey($instance->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->expired()) {
                return null;
            }

            $code = match ($locked->status) {
                ProcessInstance::PAUSED => self::PAUSED_EXPIRED,
                ProcessInstance::PROPOSED => self::PROPOSAL_EXPIRED,
                default => self::PREVIEW_EXPIRED,
            };
            $hours = self::hours($locked);

            $locked->update([
                'status' => ProcessInstance::CANCELLED,
                'finished_at' => now(),
                'message' => trans_choice('processes.messages.'.substr($code, strlen('processes.')), $hours, ['hours' => $hours]),
            ]);

            ProcessStep::query()->create([
                'process_instance_id' => $locked->id,
                'block' => self::BLOCK,
                'hit' => '',
                'command' => null,
                'status' => ProcessStep::SKIPPED,
                'output' => ['hours' => $hours],
                'error_code' => $code,
                'error_field' => null,
                'duration_ms' => 0,
                'created_at' => now(),
            ]);

            return $code;
        });

        if ($code === null) {
            return false;
        }

        $instance->refresh();
        $item = $instance->work_item_id === null ? null : WorkItem::query()->find($instance->work_item_id);

        if ($item !== null && $item->isOpen()) {
            $this->work->cancel($item);
        }

        // Ein verfallener Vorschlag braucht keine Mitteilung: Er hat nichts bewirkt, der Chat zeigt seinen Zustand.
        if ($code !== self::PROPOSAL_EXPIRED) {
            ProcessNotices::expired($instance, $code === self::PAUSED_EXPIRED);
        }

        return true;
    }

    /**
     * Abgelaufene Instanzen eines Laufs abbrechen (vor dem Start, ohne Cron).
     *
     * @return list<ProcessInstance>
     */
    public function expireFor(ProcessDefinition $definition): array
    {
        return $this->expireAll(ProcessInstance::query()->where('process_definition_id', $definition->id));
    }

    /**
     * Alle abgelaufenen Instanzen abbrechen (Aufgabenart).
     *
     * @param  Builder<ProcessInstance>|null  $query
     * @return list<ProcessInstance> die abgebrochenen
     */
    public function expireAll(?Builder $query = null): array
    {
        $expired = [];

        ($query ?? ProcessInstance::query())
            ->whereIn('status', [ProcessInstance::WAITING, ProcessInstance::PAUSED, ProcessInstance::PROPOSED])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->each(function (ProcessInstance $instance) use (&$expired): void {
                if ($this->expire($instance)) {
                    $expired[] = $instance;
                }
            });

        return $expired;
    }
}
