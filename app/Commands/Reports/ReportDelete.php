<?php

declare(strict_types=1);

namespace App\Commands\Reports;

use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessInstance;
use App\Models\Report;
use App\Reports\ReportUsages;

/**
 * `report.delete` (B-142 P4.4, Nr. 94): eine Auswertung der App löschen, genannt über ihren festen Schlüssel. Nicht
 * zurücknehmbar, darum heikel (Frage 13). Abgelehnt, solange ein Menüeintrag auf sie zeigt oder ein anderer aktiver
 * Lauf oder Prozess sie braucht (ReportUsages, Entscheid F3); Karten auf dem Dashboard gehen mit.
 *
 * Wirkung für die Freigabe: `report.delete` auf den Schlüssel der Auswertung.
 */
final readonly class ReportDelete extends ReportStructureCommand
{
    public const string KEY = 'report.delete';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.report.delete.label');
    }

    public function describe(array $input): string
    {
        return __('commands.report.delete.describe', ['report' => Report::query()->keyed((string) $input['report'])->value('name') ?? (string) $input['report']]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel einer Auswertung der App'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report', 'title'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => 'string', 'x-data-level' => 0],
                'title' => ['type' => 'string', 'x-data-level' => 0],
            ],
        ];
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $this->authorizeExisting($this->report((string) $input['report'], $context), 'delete', $context);
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $report = $this->report((string) $input['report'], $context);
        $uses = ReportUsages::of($report, $this->ownDefinition($context), $context->run);

        if ($uses !== []) {
            throw new BusinessRuleException(__('commands.errors.report_in_use', ['report' => $report->name, 'uses' => implode(', ', $uses)]), 'commands.report_in_use');
        }

        if (! $context->trial) {
            $this->store->delete($report);
        }

        return new CommandResult(['report' => $report->uuid, 'title' => $report->name]);
    }

    /** Die Definition, die gerade läuft, zählt nicht als Nutzung (sie darf ihre eigene Auswertung erst ausführen, dann löschen). */
    private function ownDefinition(CommandContext $context): ?int
    {
        if ($context->run === null || ! str_starts_with($context->run, 'process:')) {
            return null;
        }

        $id = ProcessInstance::query()->where('uuid', substr($context->run, 8))->value('process_definition_id');

        return $id === null ? null : (int) $id;
    }
}
