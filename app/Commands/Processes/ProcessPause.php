<?php

declare(strict_types=1);

namespace App\Commands\Processes;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Processes\ProcessService;

/**
 * `process.pause` (PROCESSES.md §7.7, §11 „Eingreifen“): eine laufende Instanz anhalten; wirkt vor dem nächsten Treffer
 * und ist ungefährlich, darum darf es auch der Assistent ohne Freigabe. Fortsetzen, Abbrechen und Zurücknehmen bleiben
 * der Person. Anhalten darf, wer die Instanz abbrechen darf.
 */
final class ProcessPause extends InstanceCommand
{
    public function __construct(private readonly ProcessService $service) {}

    public function key(): string
    {
        return 'process.pause';
    }

    public function label(): string
    {
        return __('commands.process.pause.label');
    }

    public function describe(array $input): string
    {
        return __('commands.process.pause.describe');
    }

    protected function ability(): string
    {
        return 'cancel';
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['status'], 'additionalProperties' => false,
            'properties' => ['status' => ['type' => 'string', DataLevel::KEYWORD => 0, 'description' => 'Zustand danach']],
        ];
    }

    public function effect(): Effect
    {
        return Effect::Write;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $instance = $this->service->pause($this->instance($input, $context), $context->user ?? throw new \LogicException('Person fehlt'));

        return new CommandResult(['status' => $instance->status], Card::instance($instance->displayName(), $instance->uuid));
    }
}
