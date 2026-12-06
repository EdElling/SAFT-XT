<?php

declare(strict_types=1);

namespace App\Commands\Records;

use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\Selection;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Selection\SelectionQuery;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gemeinsames der lesenden Datensatz-Befehle (PROCESSES.md §5.2, Familie „Datensätze lesen“): Tabelle per Name,
 * Leserecht der Person, Auswahl nach ARCHITECTURE Nr. 52 im Namen der Person, Felder und Werte. Gelesen wird immer
 * über den Zeilen-Scope der angemeldeten Person (scope person in read-sites.json).
 */
abstract class RecordCommand implements Command
{
    public function __construct(
        protected readonly CustomTableLookup $lookup,
        protected readonly SelectionAnalyzer $analyzer,
        protected readonly SelectionQuery $selections,
    ) {}

    public function effect(): Effect
    {
        return Effect::Read;
    }

    public function trial(): TrialMode
    {
        return TrialMode::None;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    /** @param  array<string, mixed>  $input */
    public function authorize(array $input, CommandContext $context): void
    {
        $table = $this->table($input);

        if (! DataAccess::current($table, 'view')) {
            throw new AuthorizationException(__('commands.errors.forbidden', ['table' => $table->label]));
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
     * Auswahl im Namen der Person; null ohne Bedingung (alle sichtbaren Datensätze).
     *
     * @throws BusinessRuleException mit Code commands.invalid_selection
     */
    protected function selection(CustomTable $table, string $where, CommandContext $context): ?Selection
    {
        if (trim($where) === '') {
            return null;
        }

        try {
            return $this->analyzer->analyze($table, $where, true, $context->moment);
        } catch (FormulaException $e) {
            throw new BusinessRuleException($e->getMessage(), 'commands.invalid_selection', previous: $e);
        }
    }

    /**
     * Abfrage über die Datensätze der Auswahl (Vorfilter) bzw. alle sichtbaren Datensätze.
     *
     * @return Builder<DynamicRecord>
     */
    protected function query(CustomTable $table, ?Selection $selection): Builder
    {
        try {
            return $selection === null ? DynamicRecord::forTable($table)->newQuery() : $this->selections->query($selection);
        } catch (FormulaException $e) {
            throw new BusinessRuleException($e->getMessage(), 'commands.invalid_selection', previous: $e);
        }
    }

    /** Datensatz per Schlüssel, nur wenn die Person ihn sieht. */
    protected function find(CustomTable $table, int|string $id): ?DynamicRecord
    {
        $model = DynamicRecord::forTable($table);

        // Ganzzahliger Schlüssel und ein Text, der keine Zahl ist: nicht vorhanden statt Datenbankfehler (PostgreSQL).
        if ($model->getKeyType() === 'int' && ! (is_int($id) || ctype_digit($id))) {
            return null;
        }

        return $model->newQuery()->find($id);
    }

    /**
     * Aktive Felder per Name; ohne Angabe alle in ihrer Reihenfolge.
     *
     * @param  list<string>|null  $names
     * @return array<string, CustomField>
     *
     * @throws BusinessRuleException mit Code commands.unknown_field
     */
    protected function fields(CustomTable $table, ?array $names): array
    {
        $active = $table->fields->where('is_active', true)->sortBy('sort_order')->keyBy('name');

        if ($names === null) {
            return $active->all();
        }

        $fields = [];

        foreach ($names as $name) {
            $field = $active->get($name) ?? throw new BusinessRuleException(__('commands.errors.unknown_field', ['field' => $name, 'table' => $table->label]), 'commands.unknown_field');
            $fields[$name] = $field;
        }

        return $fields;
    }

    /**
     * Werte eines Datensatzes als JSON-fähige Zeile: Schlüssel `id`, dann die Felder mit gespeichertem Wert (Datum als
     * „Y-m-d“, Datum und Uhrzeit als „Y-m-d H:i:s“).
     *
     * @param  array<string, CustomField>  $fields
     * @return array<string, mixed>
     */
    protected function row(DynamicRecord $record, array $fields): array
    {
        $row = ['id' => $record->getKey()];

        foreach ($fields as $name => $field) {
            $value = $record->getAttribute($name);

            if ($value instanceof DateTimeInterface) {
                $value = $value->format($field->valueType() === FieldType::Date ? 'Y-m-d' : 'Y-m-d H:i:s');
            }

            $row[$name] = $value;
        }

        return $row;
    }

    /** Bedingung oder „alle“ für Sätze in describe(). */
    protected static function whereText(string $where): string
    {
        return trim($where) === '' ? __('commands.describe.all') : trim($where);
    }

    /**
     * Notizen der Auswahl (Glied und Grund je Nachfilter) für die Ausgabe.
     *
     * @return list<array{term: string, reason: string}>
     */
    protected static function notes(?Selection $selection): array
    {
        return $selection === null ? [] : array_values($selection->notes);
    }

    /**
     * Weitere Tabellen, aus denen die Bedingung liest (Pfade, exists(), Haupt-Datensatz), nach technischem Namen.
     *
     * @return list<string>
     */
    protected function reads(?Selection $selection): array
    {
        if ($selection === null) {
            return [];
        }

        $names = array_map(static fn (CustomTable $t): string => $t->name, $this->analyzer->touchedTables($selection));
        sort($names);

        return $names;
    }

    /**
     * Schema der Ausgabe „reads“: weitere gelesene Tabellen; der Projektor wendet die Schwelle an, wenn eine davon
     * personenbezogen ist (Nr. 62).
     *
     * @return array<string, mixed>
     */
    protected static function readsSchema(): array
    {
        return [
            'type' => 'array', 'x-data-level' => 0, 'description' => 'weitere Tabellen, aus denen die Bedingung liest',
            'items' => ['type' => 'string', 'x-data-level' => 0],
        ];
    }

    /**
     * Schema der Eingabe „table“ und „where“, gemeinsam für alle Befehle.
     *
     * @return array<string, array<string, mixed>>
     */
    protected static function tableAndWhere(): array
    {
        return [
            'table' => ['type' => 'string', 'minLength' => 1, 'description' => 'Technischer Name der Tabelle'],
            'where' => ['type' => 'string', 'default' => '', 'description' => 'Auswahl: Formelbedingung im Kontext „Auswahl“ (ARCHITECTURE Nr. 52); leer = alle'],
        ];
    }

    /**
     * Schema der Notizen in der Ausgabe.
     *
     * @return array<string, mixed>
     */
    protected static function notesSchema(): array
    {
        return [
            'type' => 'array', 'x-data-level' => 0, 'description' => 'Glieder im Nachfilter mit Grund',
            'items' => [
                'type' => 'object', 'x-data-level' => 0,
                'properties' => ['term' => ['type' => 'string', 'x-data-level' => 0], 'reason' => ['type' => 'string', 'x-data-level' => 0]],
            ],
        ];
    }
}
