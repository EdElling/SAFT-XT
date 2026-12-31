<?php

declare(strict_types=1);

namespace App\Tasks\Types;

use App\Processes\OneOffPruner;
use App\Tasks\TaskResult;
use App\Tasks\TaskType;
use Filament\Forms\Components\TextInput;

/**
 * System-Aufgabe „Einmalige Ausführungen aufräumen“ (B-275/E2), täglich: löscht einmalige Läufe und Prozesse samt
 * Protokoll nach ihrer Frist, nie freigegebene (Vorgabe 30 Tage) und ausgeführte (365). Was genau, sagt der OneOffPruner.
 */
final readonly class ProcessPruneTask implements TaskType
{
    public const string KEY = 'process_prune';

    public const int DEFAULT_DAYS = 365;

    public const int DEFAULT_PROPOSED_DAYS = 30;

    public function __construct(private OneOffPruner $pruner) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('tasks.types.process_prune');
    }

    public function creatable(): bool
    {
        return false;
    }

    public function parameterFields(): array
    {
        return [
            self::field('days', self::DEFAULT_DAYS),
            self::field('proposed_days', self::DEFAULT_PROPOSED_DAYS),
        ];
    }

    public function describe(array $parameters): string
    {
        return __('tasks.describe_type.process_prune', ['days' => self::days($parameters, 'days', self::DEFAULT_DAYS), 'proposed_days' => self::days($parameters, 'proposed_days', self::DEFAULT_PROPOSED_DAYS)]);
    }

    public function run(array $parameters): TaskResult
    {
        $deleted = $this->pruner->prune(self::days($parameters, 'proposed_days', self::DEFAULT_PROPOSED_DAYS), self::days($parameters, 'days', self::DEFAULT_DAYS));

        return new TaskResult(__('tasks.results.process_prune', $deleted), $deleted);
    }

    private static function field(string $name, int $default): TextInput
    {
        return TextInput::make($name)
            ->label(__('tasks.fields.process_'.$name))
            ->helperText(__('tasks.fields.process_'.$name.'_help'))
            ->integer()
            ->minValue(1)
            ->maxValue(3650)
            ->default($default)
            ->required();
    }

    /** @param  array<string, mixed>  $parameters */
    private static function days(array $parameters, string $name, int $default): int
    {
        $days = $parameters[$name] ?? $default;

        return is_numeric($days) ? max(1, (int) $days) : $default;
    }
}
