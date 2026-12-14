<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Write\RecordWriter;
use App\Models\ProcessInstance;
use App\Models\User;

/**
 * Probelauf eines Vorschlags des Assistenten (B-051 P6a.1a, PROCESSES.md §11 „Zeigen“, AI_AGENTS.md §13.5): die Schritte
 * des Laufs für die ersten SAMPLE Treffer, wirklich geschrieben und danach auf beiden Verbindungen zurückgerollt
 * (RecordWriter::trial()), samt Schrittprotokoll und Zustand der Instanz. Mitteilungen und Dokumente beschreiben nur.
 * Das Ergebnis sind Zahlen und Fehler als Code und Feld, nie Werte (Nr. 53); daraus rechnet ProcessService die Grenze
 * „Höchstzahl Datensätze“ hoch.
 */
final readonly class ProcessTrial
{
    /** So viele Treffer prüft der Probelauf höchstens. */
    public const int SAMPLE = 20;

    public function __construct(private RecordWriter $writer) {}

    /** @return array{tried: int, ok: int, failed: int, records: int, stopped: bool, waiting: bool, errors: list<array{code: string, field: string|null, count: int}>, mails: int, files: list<array{block: string, kind: string, name: string, count: int}>} */
    public function run(ProcessInstance $instance): array
    {
        $runner = app(ProcessRunner::class);
        try {
            /** @var array{tried: int, ok: int, failed: int, records: int, stopped: bool, waiting: bool, errors: list<array{code: string, field: string|null, count: int}>, mails: int, files: list<array{block: string, kind: string, name: string, count: int}>} $result */
            $result = $this->writer->trial(static fn (): array => $runner->trial($instance, self::SAMPLE));
        } finally {
            TrialFiles::forget();
        }

        $instance->refresh();

        return $result;
    }

    /**
     * Probelauf eines Entwurfs (Werkzeug `draft_check`, AI_AGENTS.md §13.5): Auswahl und Schritte wie bei einem
     * Vorschlag, aber mit einer Instanz, die mit allem anderen zurückgerollt wird. Die Definition muss gültig sein
     * (Prüfer im Modus `proposal`).
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, int|string>  $params  gebundene Parameter „Datensatz“ (P6a.1b)
     * @return array{hits: int, trial: array{tried: int, ok: int, failed: int, records: int, stopped: bool, waiting: bool, errors: list<array{code: string, field: string|null, count: int}>, mails: int, files: list<array{block: string, kind: string, name: string, count: int}>}}
     */
    public function draft(User $user, int $appId, array $document, array $params = []): array
    {
        $runner = app(ProcessRunner::class);

        try {
            return $this->trialDraft($runner, $user, $appId, $document, $params);
        } finally {
            TrialFiles::forget();
        }
    }

    /**
     * @param  array<string, mixed>  $document
     * @param  array<string, int|string>  $params
     * @return array{hits: int, trial: array{tried: int, ok: int, failed: int, records: int, stopped: bool, waiting: bool, errors: list<array{code: string, field: string|null, count: int}>, mails: int, files: list<array{block: string, kind: string, name: string, count: int}>}}
     */
    private function trialDraft(ProcessRunner $runner, User $user, int $appId, array $document, array $params): array
    {
        /** @var array{hits: int, trial: array{tried: int, ok: int, failed: int, records: int, stopped: bool, waiting: bool, errors: list<array{code: string, field: string|null, count: int}>, mails: int, files: list<array{block: string, kind: string, name: string, count: int}>}} */
        return $this->writer->trial(static function () use ($runner, $user, $appId, $document, $params): array {
            $process = ($document['kind'] ?? null) === ProcessFormat::PROCESS;
            $instance = ProcessInstance::query()->create([
                'app_id' => $appId,
                'user_id' => $user->id,
                'origin' => ProcessInstance::ASSISTANT,
                'status' => ProcessInstance::PROPOSED,
                'definition' => $document,
                'position' => $process ? ['path' => [0]] : ['index' => 0, 'hit' => 0],
                'params' => $params,
                'limits' => [],
                'counters' => [],
                'started_at' => now(),
            ]);
            // Ein Prozess (B-051 P6a.2a) wählt erst unterwegs aus: kein Einfrieren, der Probelauf geht bis zum ersten Wartepunkt.
            if (! $process) {
                $runner->freeze($instance);
            }

            return ['hits' => count($instance->refresh()->hitVersions()), 'trial' => $runner->trial($instance, self::SAMPLE)];
        });
    }
}
