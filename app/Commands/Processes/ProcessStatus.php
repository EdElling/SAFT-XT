<?php

declare(strict_types=1);

namespace App\Commands\Processes;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\ModelView;
use App\Models\ProcessStep;

/**
 * `process.status` (PROCESSES.md §11 „Überwachen“, Stufe 1): Zustand einer Instanz mit Zählungen und Fehlern als Code,
 * Feld und Anzahl, nie Werte und nie die Meldung (sie kann Werte enthalten, Nr. 53). Karte: Instanz. Lesen darf, wer die
 * Instanz sehen darf.
 */
final class ProcessStatus extends InstanceCommand
{
    public function key(): string
    {
        return 'process.status';
    }

    public function label(): string
    {
        return __('commands.process.status.label');
    }

    public function describe(array $input): string
    {
        return __('commands.process.status.describe');
    }

    protected function ability(): string
    {
        return 'view';
    }

    public function outputSchema(): array
    {
        $count = ['type' => 'integer', DataLevel::KEYWORD => 1, ModelView::COUNT => true];

        return [
            'type' => 'object',
            'required' => ['table', 'status', 'hits', 'processed', 'failed', 'skipped', 'errors'],
            'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => ['string', 'null'], DataLevel::KEYWORD => 0, 'description' => 'Tabelle der Auswahl, solange sie gelaufen ist'],
                'status' => ['type' => 'string', DataLevel::KEYWORD => 0, 'description' => 'Zustand der Instanz'],
                'hits' => [...$count, 'description' => 'Treffer der Auswahl'],
                'processed' => [...$count, 'description' => 'verarbeitet'],
                'failed' => [...$count, 'description' => 'mit Fehler'],
                'skipped' => [...$count, 'description' => 'abgewählt'],
                'errors' => [
                    'type' => 'array', DataLevel::KEYWORD => 0,
                    'items' => [
                        'type' => 'object', DataLevel::KEYWORD => 0, 'additionalProperties' => false, 'required' => ['code', 'field', 'count'],
                        'properties' => [
                            'code' => ['type' => 'string', DataLevel::KEYWORD => 0],
                            'field' => ['type' => ['string', 'null'], DataLevel::KEYWORD => 0],
                            'count' => $count,
                        ],
                    ],
                ],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::Read;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $instance = $this->instance($input, $context);
        $counters = $instance->counter();
        $errors = [];

        $failed = ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)
            ->get(['error_code', 'error_field']);

        foreach ($failed as $step) {
            $id = $step->error_code."\0".$step->error_field;
            $errors[$id] ??= ['code' => (string) $step->error_code, 'field' => $step->error_field, 'count' => 0];
            $errors[$id]['count']++;
        }

        return new CommandResult([
            'table' => $instance->hitTable(),
            'status' => $instance->displayStatus(),
            'hits' => count($instance->hitVersions()),
            'processed' => (int) ($counters['processed'] ?? 0),
            'failed' => (int) ($counters['failed'] ?? 0),
            'skipped' => (int) ($counters['skipped'] ?? 0),
            'errors' => array_values($errors),
        ], Card::instance($instance->displayName(), $instance->uuid));
    }
}
