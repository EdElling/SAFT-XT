<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandContext;
use App\Commands\FieldRuleException;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Support\AppLocale;
use App\Support\Translations;
use App\Work\StepOutcome;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Gang durch einen Prozess (Art „process“, B-142 P3.1, ARCHITECTURE Nr. 86, PROCESSES.md §6.2, §7.3, §7.4): führt **ein
 * Stück** aus, von der Position bis zum nächsten Wartepunkt oder zum Ende.
 *
 * - **Ein Stück, eine Transaktion** auf beiden Verbindungen (RecordWriter::batch()): Befehle, Schrittprotokoll und der
 *   neue Zustand der Instanz entstehen zusammen. Scheitert ein Befehl, ist das ganze Stück zurückgerollt; die Instanz
 *   endet „fehlgeschlagen“ an der Position, an der das Stück begann.
 * - **Position als Pfad** im Baum der Blöcke (`[2, "else", 0]`: dritter Block, Zweig „sonst“, erster Block darin), damit
 *   ein Wartepunkt auch in einem Zweig stehen kann.
 * - **`wait`** (`until`, `for`): Die Instanz geht auf „wartet“ mit `wake_at`; geweckt wird sie von der Aufgabenart
 *   „Prozesse fortsetzen“ (ProcessService::wake()). Eine Zeit in der Vergangenheit hält nicht an.
 * - Den Akteur (deklarierte Wirkung) und den Bereich der Variablen liefert der ProcessRunner, der auch die Befehle
 *   ausführt; hier steht nur der Gang.
 */
final class ProcessFlow
{
    /** Code der Protokollzeile eines Wartepunkts, dessen Zeit schon vorbei war. */
    public const string WAIT_ELAPSED = 'processes.wait_elapsed';

    /** Code der Protokollzeile eines Blocks `fail`. */
    public const string FAILED_BY_BLOCK = 'processes.failed_by_block';

    public function __construct(
        private readonly ProcessExpressions $expressions,
        private readonly RecordWriter $writer,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     */
    public function advance(ProcessRunner $runner, ProcessInstance $instance, array $document, ProcessScope $scope, CommandContext $context, ProcessBudget $budget): StepOutcome
    {
        $steps = array_values((array) ($document['steps'] ?? []));
        $position = (array) $instance->position;
        $start = array_values((array) ($position['path'] ?? [0]));
        $current = null;

        try {
            return $this->writer->batch(function () use ($runner, $instance, $steps, $position, $start, $scope, $context, $budget, &$current): StepOutcome {
                $path = $start;
                // Die Instanz wurde an diesem Wartepunkt geweckt: Er ist erledigt.
                $woken = is_string($position['woken'] ?? null) ? $position['woken'] : null;
                $variables = (array) ($instance->variables ?? []);
                $end = null;

                while ($end === null) {
                    $list = self::listAt($steps, $path);
                    $index = (int) $path[count($path) - 1];

                    if ($index >= count($list)) {
                        // Ende der Liste: fertig, oder zurück in die Liste darüber, hinter das `if`.
                        if (count($path) === 1) {
                            $end = [ProcessInstance::DONE, __('processes.messages.process_done'), null];

                            break;
                        }

                        $path = array_slice($path, 0, -2);
                        $path[count($path) - 1]++;

                        continue;
                    }

                    $block = (array) $list[$index];
                    $id = (string) $block['id'];
                    $current = $block;
                    $started = microtime(true);

                    switch ($block['block']) {
                        case ProcessFormat::IF:
                            $branch = $this->expressions->condition((string) $block['condition'], null, $scope, $context->moment) ? 'then' : 'else';
                            $this->journal($instance, $id, null, ProcessStep::DONE, ['branch' => $branch], $started);

                            if (((array) ($block[$branch] ?? [])) !== []) {
                                $path = [...$path, $branch, 0];

                                continue 2;
                            }

                            break;

                        case ProcessFormat::WAIT:
                            if ($woken !== null) {
                                $this->journal($instance, $id, null, ProcessStep::DONE, ['woken' => $woken, 'at' => $position['wake'] ?? null]);
                                $woken = null;

                                break;
                            }

                            $wake = $this->wakeAt($block, $scope, $context->moment);

                            if ($wake === null || ! $wake->isFuture()) {
                                $this->journal($instance, $id, null, ProcessStep::SKIPPED, null, $started, self::WAIT_ELAPSED);

                                break;
                            }

                            $end = [ProcessInstance::WAITING, __('processes.messages.waiting_until', ['date' => AppLocale::dateTime($wake) ?? '–']), $wake];

                            break 2;

                        case ProcessFormat::FAIL:
                            $message = $this->expressions->interpolate(Translations::pick(is_array($block['message']) || is_string($block['message']) ? $block['message'] : null), null, $scope);
                            $this->journal($instance, $id, null, ProcessStep::FAILED, null, $started, self::FAILED_BY_BLOCK);
                            $end = [ProcessInstance::FAILED, $message, null];

                            break 2;

                        case ProcessFormat::END:
                            $this->journal($instance, $id, null, ProcessStep::DONE, null, $started);
                            $end = [ProcessInstance::DONE, __('processes.messages.process_done'), null];

                            break 2;

                        default:
                            $output = $runner->runBlock($block, $instance, $scope, $context);

                            // Ein angelegter Datensatz (`as`) bleibt über Wartepunkte als Variable erhalten.
                            if (isset($block['as'], $output['id'])) {
                                $variables[(string) $block['as']] = ['kind' => 'record', 'table' => (string) $block['table'], 'id' => $output['id']];
                            }
                    }

                    $path[count($path) - 1]++;
                }

                [$status, $message, $wake] = $end;
                $waiting = $status === ProcessInstance::WAITING;
                $instance->update([
                    'status' => $status,
                    'message' => $message,
                    'position' => $waiting ? ['path' => $path, 'wake' => $wake?->toIso8601String()] : ['path' => $path],
                    'wake_at' => $wake,
                    'variables' => $variables,
                    'counters' => [...$instance->counter(), ...$budget->used()],
                    'finished_at' => $waiting ? null : now(),
                    'expires_at' => null,
                ]);

                return StepOutcome::finished((string) $message);
            }, $context->writeOptions());
        } catch (Throwable $e) {
            // Das Stück ist zurückgerollt, das Model im Speicher nicht.
            $instance->refresh();
            [$code, $field] = self::classify($e);
            $limit = $code === 'processes.limit_reached';
            $block = is_array($current) ? (string) ($current['id'] ?? '') : '';

            if ($block !== '' && ! ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', $block)->where('hit', '')->exists()) {
                $this->journal($instance, $block, is_array($current) ? ($current['command'] ?? null) : null, ProcessStep::FAILED, null, null, $code, $field);
            }

            $instance->update([
                'status' => $limit ? ProcessInstance::PAUSED : ProcessInstance::FAILED,
                'message' => $e->getMessage(),
                'finished_at' => $limit ? null : now(),
                'expires_at' => null,
            ]);

            // Niemand sieht zu (geweckt von der Aufgabe, die Arbeit läuft ohne Person): Mitteilung in die Glocke.
            if (! auth()->check()) {
                ProcessNotices::stoppedUnattended($instance);
            }

            return StepOutcome::finished($e->getMessage());
        }
    }

    /**
     * Weckzeit eines Blocks `wait`: `until` als Formel, `for` ab jetzt.
     *
     * @param  array<string, mixed>  $block
     *
     * @throws FormulaException
     */
    private function wakeAt(array $block, ProcessScope $scope, CarbonImmutable $moment): ?CarbonImmutable
    {
        if (isset($block['until'])) {
            return $this->expressions->moment((string) $block['until'], $scope, $moment);
        }

        $for = (array) ($block['for'] ?? []);
        $unit = (string) array_key_first($for);
        $amount = (int) ($for[$unit] ?? 0);

        return match ($unit) {
            'minutes' => $moment->addMinutes($amount),
            'hours' => $moment->addHours($amount),
            'days' => $moment->addDays($amount),
            default => throw new BusinessRuleException(__('processes.validation.wait_for'), 'processes.wait_for'),
        };
    }

    /**
     * Liste der Blöcke, in der der letzte Index des Pfads zählt.
     *
     * @param  list<mixed>  $steps
     * @param  list<int|string>  $path
     * @return list<mixed>
     */
    private static function listAt(array $steps, array $path): array
    {
        $list = $steps;

        for ($i = 0; $i + 2 < count($path); $i += 2) {
            $block = (array) ($list[(int) $path[$i]] ?? []);
            $list = array_values((array) ($block[(string) $path[$i + 1]] ?? []));
        }

        return $list;
    }

    /** @param  array<string, mixed>|null  $output */
    private function journal(ProcessInstance $instance, string $block, ?string $command, string $status, ?array $output, ?float $started = null, ?string $code = null, ?string $field = null): void
    {
        ProcessStep::query()->create([
            'process_instance_id' => $instance->id,
            'block' => $block,
            'hit' => '',
            'command' => $command,
            'status' => $status,
            'output' => $output,
            'error_code' => $code === null ? null : mb_substr($code, 0, 64),
            'error_field' => $field === null || $field === '' ? null : mb_substr($field, 0, 64),
            'duration_ms' => $started === null ? 0 : (int) round((microtime(true) - $started) * 1000),
            'created_at' => now(),
        ]);
    }

    /**
     * Code und Feld eines Fehlers für das Protokoll (ohne Werte, Nr. 53); unerwartete Fehler gehen weiter und lassen die
     * Arbeit scheitern.
     *
     * @return array{0: string, 1: string|null}
     *
     * @throws Throwable
     */
    private static function classify(Throwable $e): array
    {
        return match (true) {
            $e instanceof FieldRuleException => [$e->errorCode, $e->field],
            $e instanceof BusinessRuleException => [$e->errorCode, null],
            $e instanceof ValidationException => ['validation', (string) array_key_first($e->errors())],
            $e instanceof AuthorizationException => ['authorization', null],
            $e instanceof FormulaException => ['formula', null],
            $e instanceof QueryException => ['database', null],
            default => throw $e,
        };
    }
}
