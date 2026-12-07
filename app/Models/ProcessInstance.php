<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessInstance as BaseProcessInstance;
use App\Models\Concerns\HasStableKey;
use App\Processes\ProcessBudget;
use App\Processes\ProcessFormat;
use App\Support\AppLocale;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eine Ausführung einer Definition (ARCHITECTURE Nr. 48, 50, PROCESSES.md §7.1): Zustand, Position, Parameter,
 * Variablen, Grenzen und Zähler, die eingefrorene Trefferliste mit Version je Treffer und die in der Vorschau
 * abgewählten. Kennung `process:<uuid>` im Änderungsprotokoll. Ohne eigenes Änderungsprotokoll: Die Instanz ist selbst
 * das Protokoll (process_steps).
 */
class ProcessInstance extends BaseProcessInstance
{
    use HasStableKey;

    public const string RUNNING = 'running';

    public const string WAITING = 'waiting';

    public const string PAUSED = 'paused';

    public const string DONE = 'done';

    public const string FAILED = 'failed';

    public const string CANCELLED = 'cancelled';

    /** Über den Kopf zurückgenommen (ganz oder teilweise, Nr. 50). */
    public const string UNDONE = 'undone';

    /** Nur zur Anzeige (displayStatus()): abgelaufen, aber noch nicht abgebrochen; gespeichert wird es nie. */
    public const string EXPIRED = 'expired';

    /** Zustände, in denen die Instanz noch nicht zu Ende ist. */
    public const array OPEN = [self::RUNNING, self::WAITING, self::PAUSED];

    /** Herkunft: von Hand gestartet (Startdialog, Saft-Aufruf). */
    public const string MANUAL = 'manual';

    /** Herkunft: von der Aufgabenart „Prozess starten“ (Zeitplan, B-142 P1b.1). */
    public const string SCHEDULE = 'schedule';

    /** Adressen der Oberfläche über die UUID (Resource mit recordRouteKeyName uuid), nicht über die fortlaufende ID. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<User, $this> */
    public function undoneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'undone_by');
    }

    /** Instanz eines persönlichen Laufs: handelt als dessen Eigentümerin (Nr. 51). */
    public function isPersonal(): bool
    {
        return $this->process_definition?->owner_id !== null;
    }

    public function run(): string
    {
        return ProcessFormat::run($this->uuid);
    }

    public function scheduled(): bool
    {
        return $this->origin === self::SCHEDULE;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /**
     * Wartet bzw. ist angehalten und hat ihre Wartezeit überschritten (B-223): gilt nicht mehr als offen und wird beim
     * nächsten Anlass abgebrochen (ProcessExpiry).
     */
    public function expired(): bool
    {
        return in_array($this->status, [self::WAITING, self::PAUSED], true) && $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Zustand für die Anzeige: Eine abgelaufene, noch nicht abgebrochene Instanz sperrt nicht mehr (B-223) und heisst
     * „Verfallen“ statt „Wartet“ bzw. „Angehalten“ (Übersicht der Läufe, Instanzen eines Laufs).
     */
    public function displayStatus(): string
    {
        return $this->expired() ? self::EXPIRED : $this->status;
    }

    /** @return array<string, string> Schlüssel => Version aus der Vorschau */
    public function hitVersions(): array
    {
        return array_map('strval', (array) ($this->hits ?? []));
    }

    /** @return list<string> */
    public function deselectedIds(): array
    {
        return array_map('strval', array_values((array) ($this->deselected ?? [])));
    }

    /** Wird der Treffer verarbeitet (nicht abgewählt)? */
    public function includes(string $id): bool
    {
        return ! in_array($id, $this->deselectedIds(), true);
    }

    /** @return array<string, int> */
    public function counter(): array
    {
        return array_map('intval', (array) ($this->counters ?? []));
    }

    /** Angehalten, weil eine Grenze ausgeschöpft ist: Fortsetzen hielte sofort wieder an (abbrechen, neu starten). */
    public function stoppedByLimit(): bool
    {
        $usage = array_intersect_key($this->counter(), array_flip([ProcessBudget::RECORDS, ProcessBudget::NOTIFICATIONS]));

        return $this->status === self::PAUSED && ProcessBudget::fromLimits((array) ($this->limits ?? []), $usage)->exhausted();
    }

    /**
     * Wer die Instanz wann gestartet hat und ihr Zustand, für Hinweise an alle, die den Lauf starten dürfen (§8.4): Name,
     * Zeit und Zustand, nicht Parameter oder Treffer.
     */
    public function startedBy(): string
    {
        $text = (string) __('processes.ui.open_by', [
            'user' => $this->user->name ?? '–',
            'date' => AppLocale::dateTime($this->started_at) ?? '–',
            'status' => __('processes.status.'.$this->status),
        ]);

        return $this->expires_at === null ? $text : (string) __('processes.ui.open_by_expires', ['open' => $text, 'date' => AppLocale::dateTime($this->expires_at) ?? '–']);
    }

    /** Tabelle der Auswahl (Name), sobald select gelaufen ist. */
    public function hitTable(): ?string
    {
        $name = ((array) ($this->variables ?? []))['_table'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }
}
