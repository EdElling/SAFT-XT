<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ProcessInstance as BaseProcessInstance;
use App\Models\Concerns\HasStableKey;
use App\Processes\ProcessFormat;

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

    /** Zustände, in denen die Instanz noch nicht zu Ende ist. */
    public const array OPEN = [self::RUNNING, self::WAITING, self::PAUSED];

    /** Herkunft: von Hand gestartet (Startdialog, Saft-Aufruf). */
    public const string MANUAL = 'manual';

    public function run(): string
    {
        return ProcessFormat::run($this->uuid);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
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
}
