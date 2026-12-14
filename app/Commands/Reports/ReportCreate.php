<?php

declare(strict_types=1);

namespace App\Commands\Reports;

use App\Commands\Card;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;
use App\Models\Report;
use App\Models\User;
use App\Reports\InvalidReportException;

/**
 * `report.create` (B-142 P4.4, Nr. 94): eine Auswertung der App anlegen, als Kopie des Aufbaus einer vorhandenen
 * (`from`, Schlüssel) oder aus einem ganzen Aufbau (`definition`, wie der Editor ihn speichert). Für alle geteilt und
 * der freigebenden Person gehörend, für sich allein nicht geteilt und der Person gehörend. Die Rücknahme löscht sie,
 * solange sie unverändert ist (Frage 13).
 *
 * Wirkung für die Freigabe: `report.create` auf die Grundtabelle.
 */
final readonly class ReportCreate extends ReportStructureCommand
{
    public const string KEY = 'report.create';

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.report.create.label');
    }

    public function describe(array $input): string
    {
        return __('commands.report.create.describe', ['report' => (string) $input['name']]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['name'], 'additionalProperties' => false,
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255],
                'description' => ['type' => ['string', 'null'], 'maxLength' => 2000],
                'shared' => ['type' => 'boolean', 'description' => 'geteilt; für alle immer, für sich allein nie'],
                'from' => ['type' => 'string', 'minLength' => 1, 'description' => 'Schlüssel einer Auswertung der App, deren Aufbau kopiert wird'],
                'definition' => ['type' => 'object', 'description' => 'ganzer Aufbau wie im Editor (statt from)'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['report', 'title', 'table', 'shared'], 'additionalProperties' => false,
            'properties' => [
                'report' => ['type' => ['string', 'null'], 'x-data-level' => 0, 'description' => 'Schlüssel der neuen Auswertung; im Probelauf null'],
                'title' => ['type' => 'string', 'x-data-level' => 0],
                'table' => ['type' => 'string', 'x-data-level' => 0, 'description' => 'technischer Name der Grundtabelle'],
                'shared' => ['type' => 'boolean', 'x-data-level' => 0],
            ],
        ];
    }

    public function undo(): UndoMode
    {
        return UndoMode::Remove;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $this->mayCreate($context, $this->base($this->definition($input, $context), $context));
        $this->shared(isset($input['shared']) ? (bool) $input['shared'] : null, $context);
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $definition = $this->definition($input, $context);
        $base = $this->base($definition, $context);
        $shared = $this->shared(isset($input['shared']) ? (bool) $input['shared'] : null, $context) ?? $context->declared();
        $name = trim((string) $input['name']);
        $output = ['report' => null, 'title' => $name, 'table' => $base->name, 'shared' => $shared];

        if ($context->trial) {
            try {
                $this->store->check($definition, $this->checkAs($context), $context->declared());
            } catch (InvalidReportException $e) {
                throw self::invalid($e);
            }

            return new CommandResult($output);
        }

        $owner = $context->declared() ? ($context->approver === null ? null : User::query()->find($context->approver)) : $context->user;

        try {
            $report = $this->store->create([
                'name' => $name,
                'description' => isset($input['description']) && trim((string) $input['description']) !== '' ? trim((string) $input['description']) : null,
                'is_shared' => $shared,
                'definition' => $definition,
            ], $owner, $this->checkAs($context), $context->declared());
        } catch (InvalidReportException $e) {
            throw self::invalid($e);
        }

        return new CommandResult([...$output, 'report' => $report->uuid], Card::report(__('commands.cards.report', ['report' => $report->name]), $report->uuid));
    }

    /**
     * Aufbau aus `from` (Kopie) oder `definition`; genau eines von beiden.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException
     */
    private function definition(array $input, CommandContext $context): array
    {
        if (isset($input['from']) === isset($input['definition'])) {
            throw new BusinessRuleException(__('commands.errors.report_source'), 'commands.report_source');
        }

        if (isset($input['definition'])) {
            return (array) $input['definition'];
        }

        $source = $this->report((string) $input['from'], $context);

        // Die Person kopiert nur, was sie sehen darf (wie „Duplizieren“ in der Liste).
        if (! $context->declared() && ($context->user === null || ! Report::query()->visibleTo($context->user)->whereKey($source->id)->exists())) {
            throw new BusinessRuleException(__('commands.errors.unknown_report_key', ['report' => (string) $input['from']]), 'commands.unknown_report');
        }

        return (array) $source->definition;
    }
}
