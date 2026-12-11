<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Models\RuleRun;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Protokoll der Regeln (`rule_runs`, RULES.md §7.5): Eine Ablehnung rollt die Transaktion des Speicherns zurück und mit
 * ihr alles, was darin geschrieben wurde. Die Zeilen warten darum hier und gehen erst hinaus, wenn die äusserste
 * Transaktion des RecordWriter beendet ist – committet oder zurückgerollt. Ein Probelauf verwirft seine Zeilen.
 */
final class RuleLog
{
    /** @var list<array<string, mixed>> */
    private array $pending = [];

    /** Laufende Probeläufe (B-142 P2.2): solange schreibt flush() nichts, auch nicht nach einer Ablehnung darin. */
    private int $trials = 0;

    /** @param  array<string, mixed>  $row */
    public function add(array $row): void
    {
        $this->pending[] = [...$row, 'created_at' => now()];
    }

    /** Stand vor einem Probelauf, für discardSince(). */
    public function mark(): int
    {
        return count($this->pending);
    }

    public function discardSince(int $mark): void
    {
        $this->pending = array_slice($this->pending, 0, $mark);
    }

    public function holdForTrial(): void
    {
        $this->trials++;
    }

    public function releaseTrial(): void
    {
        $this->trials = max(0, $this->trials - 1);
    }

    /** Wartende Zeilen schreiben; ein Fehler dabei darf die Meldung an die Person nicht verdecken. */
    public function flush(): void
    {
        if ($this->pending === [] || $this->trials > 0) {
            return;
        }

        [$rows, $this->pending] = [$this->pending, []];

        try {
            RuleRun::query()->insert($rows);
        } catch (Throwable $e) {
            Log::warning('Regelprotokoll nicht geschrieben.', ['error' => $e->getMessage(), 'rows' => count($rows)]);
        }
    }
}
