<?php

declare(strict_types=1);

namespace App\Commands\Documents;

use App\Commands\Card;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\CommandResult;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\Documents\DocumentGenerator;
use App\DynamicData\DataAccess;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Processes\ProcessBudget;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `document.generate` (PROCESSES.md §5.2, §8.2, §8.3; B-142 P1b.2): ein Dokument aus einer Vorlage der App für einen
 * Datensatz ihrer Grundtabelle, auf Wunsch abgelegt im Dateifeld der Vorlage (wie „Dokument erstellen“, B-124 D1c).
 * Die Vorlage heisst wie in der App (Name je App eindeutig). Versand gibt es hier nicht (P4).
 *
 * Akteur Person: Recht *Dokumente: erzeugen*, Leserecht und für die Ablage das Recht zu bearbeiten. Akteur deklarierte
 * Wirkung: `document.generate` und für die Ablage `record.update` auf der Grundtabelle; gerendert ohne Person und ohne
 * Zeilenrechte (was die Vorlage erreichen kann, hat die freigebende Person lesen dürfen, ProcessApproval).
 *
 * Die Ablage ist eine Änderung des Datensatzes mit der Kennung des Aufrufers: Die Rücknahme löst sie (Nr. 50); das
 * Dokument selbst bleibt, wo es schon ist (Sammeldatei, Download). Probelauf: beschreiben. Eine Sammelstelle im Kontext
 * ($context->collect, Block mit `collect`) bekommt Dateiname und Inhalt.
 */
final readonly class DocumentGenerate implements Command
{
    public const string KEY = 'document.generate';

    public function __construct(private DocumentGenerator $generator) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('commands.document.generate.label');
    }

    public function describe(array $input): string
    {
        return __('commands.document.generate.describe', ['template' => (string) $input['template']]);
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['template', 'id'], 'additionalProperties' => false,
            'properties' => [
                'template' => ['type' => 'string', 'minLength' => 1, 'description' => 'Name der Dokumentvorlage in der App'],
                'id' => ['type' => ['integer', 'string'], 'description' => 'Schlüssel des Datensatzes der Grundtabelle'],
                'store' => ['type' => 'boolean', 'default' => false, 'description' => 'im Dateifeld der Vorlage ablegen'],
            ],
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['template', 'table', 'id', 'name', 'stored'], 'additionalProperties' => false,
            'properties' => [
                'template' => ['type' => 'string', 'x-data-level' => 0],
                'table' => ['type' => 'string', 'x-data-level' => 0],
                'id' => ['type' => ['integer', 'string'], 'x-data-level' => 3],
                'name' => ['type' => 'string', 'x-data-level' => 3, 'description' => 'Dateiname des Dokuments (kann Werte enthalten)'],
                'stored' => ['type' => 'boolean', 'x-data-level' => 1, 'description' => 'im Dateifeld abgelegt'],
            ],
        ];
    }

    public function effect(): Effect
    {
        return Effect::Write;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function undo(): UndoMode
    {
        return UndoMode::ChangeSet;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        $template = $this->template($input, $context);
        $table = $this->table($template);
        $store = (bool) ($input['store'] ?? false);

        if ($context->effect === null) {
            if (! $this->generator->templatesFor($table, $context->user)->contains('id', $template->id)) {
                throw new AuthorizationException(__('documents.generate.not_allowed'));
            }

            if ($store && ! DataAccess::allows($context->user, $table, 'update')) {
                throw new AuthorizationException(__('documents.generate.store_not_allowed'));
            }

            return;
        }

        foreach ([self::KEY, ...($store ? ['record.update'] : [])] as $command) {
            if (! $context->effect->covers($command, $table->name)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $command, 'table' => $table->label]));
            }
        }

        if ($table->app_id !== $context->appId || ! $table->is_active) {
            throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $table->label]));
        }
    }

    public function run(array $input, CommandContext $context): CommandResult
    {
        $template = $this->template($input, $context);
        $table = $this->table($template);
        $record = $this->record($table, $input['id'], $context);
        $store = (bool) ($input['store'] ?? false);

        if ($context->trial) {
            return new CommandResult(['template' => $template->name, 'table' => $table->name, 'id' => $record->getKey(), 'name' => '', 'stored' => false], self::card($table, $record));
        }

        if ($store) {
            $context->budget?->charge(ProcessBudget::RECORDS);
        }

        $result = $this->generator->generate($template, $record, $context->user, $store, DocumentTemplate::FORMAT_PDF, $context->writeOptions(), $context->declared());
        $name = $result['file']->name ?? $result['document']->fileName;

        if ($context->collect !== null) {
            ($context->collect)($name, $result['document']->content());
        }

        return new CommandResult(['template' => $template->name, 'table' => $table->name, 'id' => $record->getKey(), 'name' => $name, 'stored' => $result['file'] !== null], self::card($table, $record));
    }

    /**
     * Aktive Vorlage der App per Name.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws BusinessRuleException mit Code commands.unknown_template
     */
    private function template(array $input, CommandContext $context): DocumentTemplate
    {
        $template = DocumentTemplate::query()->with('customTable')->where('app_id', $context->appId)->where('name', (string) $input['template'])->where('is_active', true)->first();

        return $template ?? throw new BusinessRuleException(__('commands.errors.unknown_template', ['template' => (string) $input['template']]), 'commands.unknown_template');
    }

    private function table(DocumentTemplate $template): CustomTable
    {
        return ($template->customTable ?? CustomTable::query()->findOrFail($template->custom_table_id))->loadMissing('fields');
    }

    /**
     * Datensatz der Grundtabelle: für die Person nur ein sichtbarer, für die deklarierte Wirkung jeder.
     *
     * @throws BusinessRuleException mit Code commands.record_not_found
     */
    private function record(CustomTable $table, int|string $id, CommandContext $context): DynamicRecord
    {
        $model = DynamicRecord::forTable($table);
        $query = $context->declared() ? $model->newQuery()->withoutRowAccess() : $model->newQuery();
        $found = ($model->getKeyType() === 'int' && ! (is_int($id) || ctype_digit($id))) ? null : $query->find($id);

        return $found instanceof DynamicRecord ? $found : throw new BusinessRuleException(__('commands.errors.record_not_found', ['table' => $table->label]), 'commands.record_not_found');
    }

    private static function card(CustomTable $table, DynamicRecord $record): Card
    {
        return Card::record(__('commands.cards.record', ['table' => $table->label]), $table->name, $record->getKey());
    }
}
