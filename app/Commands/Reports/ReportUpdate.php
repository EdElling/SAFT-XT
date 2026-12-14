<?php

declare(strict_types=1);

namespace App\Commands\Reports;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\Models\Report;
use App\Reports\InvalidReportException;

/**
 * `report.update` (B-142 P4.4, Nr. 94): Name, Beschreibung, „geteilt“ oder den ganzen Aufbau einer Auswertung der App
 * ändern, genannt über ihren festen Schlüssel. Nicht zurücknehmbar, darum heikel (CommandRisk, Frage 13). Für sich
 * allein nur eigene, nicht geteilte Auswertungen, und sie bleiben nicht geteilt.
 *
 * Wirkung für die Freigabe: `report.update` auf den Schlüssel der Auswertung.
 */
final readonly class ReportUpdate extends ReportStructureCommand
{
    public const string KEY = 'report.update';

    /** Was sich ändern lässt. */
    public const array CHANGES = ['name', 'description', 'shared', 'definition'];

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.report.update.label');
    }

    public function describe(array $input): string
    {
        return __('commands.report.update.describe', ['report' => $this->title((string) $input['report'])]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel einer Auswertung der App'],
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255],
                'description' => ['type' => ['string', 'null'], 'maxLength' => 2000],
                'shared' => ['type' => 'boolean'],
                'definition' => ['type' => 'object', 'description' => 'ganzer Aufbau wie im Editor'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report', 'title', 'changed'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => 'string', 'x-data-level' => 0],
                'title' => ['type' => 'string', 'x-data-level' => 0],
                'changed' => ['type' => 'array', 'x-data-level' => 0, 'description' => 'geänderte Eigenschaften', 'items' => ['type' => 'string', 'x-data-level' => 0]],
            ],
        ];
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $this->authorizeExisting($this->report((string) $input['report'], $context), 'update', $context);
        $this->shared(isset($input['shared']) ? (bool) $input['shared'] : null, $context);
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $report = $this->report((string) $input['report'], $context);
        $data = [];

        if (isset($input['name'])) {
            $data['name'] = trim((string) $input['name']);
        }

        if (array_key_exists('description', $input)) {
            $data['description'] = trim((string) $input['description']) === '' ? null : trim((string) $input['description']);
        }

        if (isset($input['shared'])) {
            $data['is_shared'] = (bool) $this->shared((bool) $input['shared'], $context);
        }

        if (isset($input['definition'])) {
            $data['definition'] = (array) $input['definition'];
            $this->base($data['definition'], $context);
        }

        $changed = array_values(array_intersect(self::CHANGES, array_map(static fn (string $key): string => $key === 'is_shared' ? 'shared' : $key, array_keys($data))));

        try {
            if ($context->trial) {
                if (isset($data['definition'])) {
                    $this->store->check($data['definition'], $this->checkAs($context), $context->declared());
                }
            } else {
                $this->store->update($report, $data, $this->checkAs($context), $context->declared());
            }
        } catch (InvalidReportException $e) {
            throw self::invalid($e);
        }

        return new CommandResult(
            ['report' => $report->uuid, 'title' => $context->trial ? $report->name : $report->refresh()->name, 'changed' => $changed],
            Card::report(__('commands.cards.report', ['report' => $report->name]), $report->uuid),
        );
    }

    private function title(string $key): string
    {
        return Report::query()->keyed($key)->value('name') ?? $key;
    }
}
