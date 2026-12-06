<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Card;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\FieldRuleException;
use App\Commands\TrialMode;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Processes\ProcessBudget;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Gemeinsames der schreibenden Datensatz-Befehle (PROCESSES.md §5.2, Familie „Datensätze schreiben“): Tabelle per Name,
 * Rechte des Akteurs, Prüfregeln der Zieltabelle (immer, Nr. 49), Schreiben nur über den RecordWriter mit Herkunft und
 * Kennung des Kontexts (Nr. 11, 47). Probelauf `real`.
 *
 * Akteur Person: Tabellenrecht der Aktion, Zeilenrechte über den Scope und die Phase im Writer. Akteur deklarierte
 * Wirkung: Befehl und Tabelle stehen in der Deklaration, die Tabelle gehört zur App der Definition und ist keine
 * angebundene; gelesen wird der Datensatz dann ohne Zeilenrechte (scope system in read-sites.json).
 */
abstract class RecordWriteCommand implements Command
{
    public function __construct(
        protected readonly CustomTableLookup $lookup,
        protected readonly RecordWriter $writer,
        protected readonly RecordChecker $checker,
    ) {}

    /** Recht der Person auf die Tabelle (DataPermissions::ACTIONS). */
    abstract protected function action(): string;

    public function effect(): Effect
    {
        return Effect::Write;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Real;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    /** @param  array<string, mixed>  $input */
    public function authorize(array $input, CommandContext $context): void
    {
        $table = $this->table($input);

        if ($context->effect === null) {
            if (! DataAccess::current($table, $this->action())) {
                throw new AuthorizationException(__('commands.errors.forbidden_write', ['table' => $table->label]));
            }

            return;
        }

        if (! $context->effect->covers($this->key(), $table->name)) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => $table->label]));
        }

        if ($table->app_id !== $context->appId || $table->isExternal() || ! $table->is_active) {
            throw new AuthorizationException(__('commands.errors.foreign_table', ['table' => $table->label]));
        }
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws BusinessRuleException wenn es die Tabelle nicht gibt
     */
    protected function table(array $input): CustomTable
    {
        $table = $this->lookup->byName((string) ($input['table'] ?? ''));

        if ($table === null) {
            throw new BusinessRuleException(__('commands.errors.unknown_table', ['table' => (string) ($input['table'] ?? '')]), 'commands.unknown_table');
        }

        return $table->loadMissing('fields');
    }

    /**
     * Datensatz per Schlüssel: für die Person nur ein sichtbarer, für die deklarierte Wirkung jeder; mit Papierkorb nur
     * für „wiederherstellen“.
     *
     * @throws BusinessRuleException mit Code commands.record_not_found
     */
    protected function record(CustomTable $table, int|string $id, CommandContext $context, bool $trashed = false): DynamicRecord
    {
        $model = DynamicRecord::forTable($table);
        $query = $context->declared() ? $model->newQuery()->withoutRowAccess() : $model->newQuery();

        if ($trashed && $model->hasSoftDeleteColumn()) {
            $query->withTrashed();
        }

        $found = ($model->getKeyType() === 'int' && ! (is_int($id) || ctype_digit($id))) ? null : $query->find($id);

        return $found instanceof DynamicRecord ? $found : throw new BusinessRuleException(__('commands.errors.record_not_found', ['table' => $table->label]), 'commands.record_not_found');
    }

    /**
     * Prüfregeln der Zieltabelle wie beim Erfassen (Pflicht, Format, Auswahlwerte, Verknüpfungen, eindeutig, Regeln);
     * nur beschreibbare Felder.
     *
     * @param  array<string, mixed>  $values
     *
     * @throws FieldRuleException beim ersten Fehler
     */
    protected function check(CustomTable $table, array $values, ?DynamicRecord $existing = null): void
    {
        $writable = array_map(static fn (CustomField $f): string => $f->name, $this->checker->fields($table));

        foreach (array_diff(array_keys($values), $writable) as $unknown) {
            throw new FieldRuleException(__('commands.errors.field_not_writable', ['field' => $unknown, 'table' => $table->label]), 'commands.field_not_writable', (string) $unknown);
        }

        foreach ($this->checker->check($table, $values, $existing, complete: true, references: true) as [$field, $message]) {
            throw new FieldRuleException($field === null ? $message : $field->label.': '.$message, 'commands.invalid_value', $field->name ?? '');
        }
    }

    protected static function charge(CommandContext $context): void
    {
        if (! $context->trial) {
            $context->budget?->charge(ProcessBudget::RECORDS);
        }
    }

    protected static function card(CustomTable $table, int|string $id): Card
    {
        return Card::record(__('commands.cards.record', ['table' => $table->label]), $table->name, $id);
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    protected static function input(array $properties, array $required): array
    {
        return [
            'type' => 'object', 'required' => ['table', ...$required], 'additionalProperties' => false,
            'properties' => ['table' => ['type' => 'string', 'minLength' => 1, 'description' => 'Technischer Name der Tabelle'], ...$properties],
        ];
    }

    /** @return array<string, mixed> */
    protected static function idSchema(): array
    {
        return ['type' => ['integer', 'string'], 'description' => 'Schlüssel des Datensatzes'];
    }

    /** @return array<string, mixed> */
    protected static function valuesSchema(): array
    {
        return ['type' => 'object', 'description' => 'Feldname => Wert, wie gespeichert (Datum JJJJ-MM-TT)'];
    }

    /** @return array<string, mixed> */
    protected static function versionSchema(): array
    {
        return ['type' => 'string', 'description' => 'Version, die gelesen wurde (optimistische Sperre); ohne Angabe keine Prüfung'];
    }

    /**
     * Ausgabe: Schlüssel (Stufe 3) und Tabelle (Stufe 0).
     *
     * @param  array<string, array<string, mixed>>  $more
     * @return array<string, mixed>
     */
    protected static function output(array $more = []): array
    {
        return [
            'type' => 'object', 'required' => ['table', 'id', ...array_keys($more)], 'additionalProperties' => false,
            'properties' => [
                'table' => ['type' => 'string', 'x-data-level' => 0],
                'id' => ['type' => ['integer', 'string'], 'x-data-level' => 3],
                ...$more,
            ],
        ];
    }
}
