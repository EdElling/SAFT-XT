<?php

declare(strict_types=1);

namespace App\Commands\Work;

use App\Commands\CommandContext;
use App\Commands\TrialMode;
use App\DynamicData\Write\WriteContext;
use App\Models\WorkItem;
use App\Work\WorkService;

/**
 * Gemeinsames der Befehle, die eine Arbeit starten (`export.start`, `import.start`, `work.start`; B-142 P4.3, PROCESSES.md
 * §5.2, Frage 25, ARCHITECTURE Nr. 93):
 *
 * - Die Arbeit entsteht in der Transaktion des Aufrufers (WorkService::open()); rollt sie zurück, gibt es die Arbeit
 *   nicht. Getrieben wird sie erst nach dem Commit (WorkService::kick()), nie über die Transaktion hinweg (Nr. 33).
 * - Der Befehl wartet nie selbst. Auf das Ende wartet eine Instanz an einem Wartepunkt (ProcessFlow, ProcessRunner).
 * - Probelauf: beschreibt nur, legt nichts an.
 */
trait StartsWork
{
    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    /** Nach dem Commit anstossen (im Probelauf nie). */
    protected static function kickAfterCommit(WorkItem $item, CommandContext $context): void
    {
        if ($context->trial) {
            return;
        }

        $id = (int) $item->id;
        WriteContext::afterCommit(static function () use ($id): void {
            $item = WorkItem::query()->find($id);

            if ($item !== null && $item->isOpen()) {
                app(WorkService::class)->kick($item);
            }
        });
    }

    /**
     * Ausgabe: Kennung, Zustand, Zahl und Datei (beim Start noch leer); `count` ist eine Anzahl (Stufe 1).
     *
     * @param  array<string, array<string, mixed>>  $more
     * @return array<string, mixed>
     */
    protected static function workOutput(array $more, bool $records = true): array
    {
        // Datensätze einer Tabelle zählen Export und Import; eine andere Arbeit zählt, was sie bearbeitet (ohne Tabelle,
        // darum ohne x-count, Nr. 61).
        $count = ['type' => 'integer', 'x-data-level' => 1, 'description' => 'Anzahl (Zeilen, Datensätze); beim Start erwartet bzw. 0'];

        return [
            'type' => 'object', 'additionalProperties' => false,
            'required' => ['work', 'status', 'count', 'file', ...array_keys($more)],
            'properties' => [
                ...$more,
                'work' => ['type' => ['string', 'null'], 'x-data-level' => 0, 'description' => 'Kennung (uuid) der Arbeit; leer im Probelauf'],
                'status' => ['type' => 'string', 'enum' => [...WorkItem::OPEN, WorkItem::DONE, WorkItem::FAILED, WorkItem::CANCELLED, 'trial'], 'x-data-level' => 0],
                'count' => $records ? [...$count, 'x-count' => true] : $count,
                'file' => ['type' => ['string', 'null'], 'x-data-level' => 0, 'description' => 'Name der Ergebnisdatei, sobald es sie gibt'],
            ],
        ];
    }

    /** @return array{work: string|null, status: string} */
    protected static function started(?WorkItem $item): array
    {
        return ['work' => $item?->uuid, 'status' => $item === null ? 'trial' : (string) $item->status];
    }
}
