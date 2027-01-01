<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Printer;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use ArrayObject;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Parameter und Variablen einer Instanz (PROCESSES.md §6.3, FORMULA_SPEC Abschnitt 17): `param(name)` und
 * `@name.feld` sind **feste Teile**. Vor jeder Prüfung und Auswertung setzt bind() sie als feste Werte in den Formelbaum
 * ein; danach prüfen und rechnen die vorhandenen Wege (SelectionAnalyzer, FormulaAnalyzer, Evaluator) wie gewohnt.
 *
 * Variablen: `select … as: name` (Menge, `@name.count`) und `command … as: name` (Datensatz, `@name` = Schlüssel,
 * `@name.feld` = Wert). Im Prüfer (placeholders) stehen Platzhalter des richtigen Typs statt der Werte.
 *
 * Felder eines Parameters „Datensatz“ (`param(schueler).rechnung_an`, auch über Verknüpfungen, B-234, Nachtrag zu
 * Nr. 63): einmal gelesen und wie jeder feste Teil eingesetzt. Gelesen wird mit den Zeilenrechten der handelnden Person
 * ($asPerson: Vorschlag, persönlicher Lauf), sonst ohne sie auf den Tabellen, die der Prüfer als Lesen ableitet
 * (readTables(), deklarierte Wirkung, Nr. 49). Eine Tabelle, die die Person nicht sehen darf, lehnt assertSees() ab
 * (B-259, Nr. 119): Ohne Tabellenrecht filtern die Zeilenrechte nicht. Endet der Pfad auf einer Verknüpfung, wird nur ihr Schlüssel eingesetzt,
 * markiert mit der Zieltabelle (RECORD_MARK).
 */
final class ProcessScope
{
    /** Platzhalter je Typ für die Prüfung. */
    private const array PLACEHOLDERS = [
        FormulaAnalyzer::NUMBER => '1',
        FormulaAnalyzer::DATE => '2000-01-01',
        FormulaAnalyzer::DATETIME => '2000-01-01 00:00:00',
        ProcessFormat::TEXT => 'x',
        ProcessFormat::KEY => '1',
    ];

    /** Markierung eines eingesetzten Parameters „Datensatz“ mit seiner Tabelle (B-229): nur so darf `id` verglichen werden. */
    public const string RECORD_MARK = 'record_param';

    /** @var array<string, array{type: string, value: mixed, table: ?string}> */
    private array $params = [];

    /** @var array<string, array{kind: string, table: CustomTable, id?: int|string|null, count?: int|null, record?: DynamicRecord|null}> */
    private array $variables = [];

    /** @var array<string, array{types: array<string, string>, values: array<string, mixed>}> Ergebnisse von Aufgaben */
    private array $tasks = [];

    /** @var array<string, array{path: string|null, file: string|null}> Ergebnisse von Auswertungen (B-142 P4.2) */
    private array $reports = [];

    /**
     * Tabellen, aus denen Felder von Parametern gelesen wurden, und die gelesenen Datensätze; geteilt mit den Kopien aus
     * fork(): Was ein Schritt je Treffer liest, zählt für den ganzen Lauf.
     *
     * @var ArrayObject<string, true>
     */
    private ArrayObject $reads;

    /** @var ArrayObject<string, DynamicRecord|null> */
    private ArrayObject $records;

    /**
     * @param  bool  $placeholders  für den Prüfer: Werte sind Platzhalter ihres Typs
     * @param  bool  $asPerson  Felder von Parameter- und Haupt-Datensätzen mit den Rechten der handelnden Person lesen
     * @param  User|null  $actor  mit $placeholders: Person, deren Recht *sehen* der Prüfer verlangt; ohne sie prüft er nur
     *                            den Aufbau (Nutzungen, Umbenennen). Beim Ausführen ist es die angemeldete Person.
     */
    public function __construct(public readonly bool $placeholders = false, public readonly bool $asPerson = false, private readonly ?User $actor = null)
    {
        $this->reads = new ArrayObject;
        $this->records = new ArrayObject;
    }

    /**
     * @param  string  $type  Art des Parameters (ProcessFormat::PARAM_TYPES)
     * @param  string|null  $table  Tabelle eines Parameters „Datensatz“ (`table` der Definition)
     */
    public function withParam(string $name, string $type, mixed $value, ?string $table = null): self
    {
        $this->params[$name] = ['type' => $type, 'value' => $value, 'table' => $type === ProcessFormat::RECORD_PARAM ? $table : null];

        return $this;
    }

    public function withHits(string $name, CustomTable $table, ?int $count): self
    {
        $this->variables[$name] = ['kind' => 'hits', 'table' => $table, 'count' => $count];

        return $this;
    }

    public function withRecord(string $name, CustomTable $table, int|string|null $id, ?DynamicRecord $record = null): self
    {
        $this->variables[$name] = ['kind' => 'record', 'table' => $table, 'id' => $id, 'record' => $record];

        return $this;
    }

    /**
     * Ergebnis einer Aufgabe für Menschen (`human` mit `as`, B-142 P3.3): `@name.feld` mit der Art je Feld (Arten der
     * Parameter); ohne Werte für den Prüfer.
     *
     * @param  array<string, string>  $types  Feld => Art (ProcessFormat::PARAM_TYPES)
     * @param  array<string, mixed>  $values
     */
    public function withTask(string $name, array $types, array $values = []): self
    {
        $this->tasks[$name] = ['types' => $types, 'values' => $values];

        return $this;
    }

    /**
     * Ergebnis einer Auswertung (`report.run` mit `as`, B-142 P4.2, Nr. 92): `@name.count` und `@name.file` wie das
     * Ergebnis einer Aufgabe; dazu der Pfad der Datei im Ordner der Instanz (`path`) für Anhänge, nicht in Formeln.
     *
     * @param  array{count?: int, file?: string|null, path?: string|null}  $values
     */
    public function withReport(string $name, array $values = []): self
    {
        $this->withTask($name, ProcessFormat::REPORT_RESULT, ['count' => $values['count'] ?? 0, 'file' => $values['file'] ?? '']);
        $this->reports[$name] = ['path' => $values['path'] ?? null, 'file' => $values['file'] ?? null];

        return $this;
    }

    /**
     * Ergebnis einer gestarteten Arbeit (`export.start`, `import.start`, `work.start` mit `as`, B-142 P4.3, Nr. 93):
     * `@name.done`, `@name.status`, `@name.count`, `@name.file`. Die Datei eines Exports steht wie die einer Auswertung
     * für Anhänge bereit ($file), darum zählt sie dann auch als Auswertung (isReport()).
     *
     * @param  array{done?: bool, status?: string, count?: int, file?: string|null, path?: string|null}  $values
     */
    public function withWork(string $name, array $values = [], bool $file = false): self
    {
        $this->withTask($name, ProcessFormat::WORK_RESULT, [
            'done' => $values['done'] ?? false, 'status' => $values['status'] ?? '', 'count' => $values['count'] ?? 0, 'file' => $values['file'] ?? '',
        ]);

        if ($file) {
            $this->reports[$name] = ['path' => $values['path'] ?? null, 'file' => $values['file'] ?? null];
        }

        return $this;
    }

    /** Ist @name das Ergebnis einer Auswertung oder eines Exports? */
    public function isReport(string $name): bool
    {
        return isset($this->reports[$name]);
    }

    /**
     * Datei des Ergebnisses einer Auswertung: Pfad im Ordner der Instanz und Dateiname; null ohne Datei.
     *
     * @return array{path: string, file: string}|null
     */
    public function reportFile(string $name): ?array
    {
        $report = $this->reports[$name] ?? null;

        return is_string($report['path'] ?? null) && $report['path'] !== '' ? ['path' => $report['path'], 'file' => (string) ($report['file'] ?? '')] : null;
    }

    /**
     * Was hier sichtbar ist, für den Formeleditor (B-142 P5.3a): Parameter mit Art und Tabelle, Datensätze und Mengen
     * mit ihrer Tabelle, Ergebnisse (Aufgaben, Unterprozesse, Auswertungen, Arbeiten) mit ihren Feldern.
     *
     * @return array{params: array<string, array{type: string, table: ?string}>, records: array<string, CustomTable>, hits: array<string, CustomTable>, results: array<string, list<string>>, files: list<string>}
     */
    public function describe(): array
    {
        $records = $hits = [];

        foreach ($this->variables as $name => $variable) {
            if ($variable['kind'] === 'hits') {
                $hits[$name] = $variable['table'];
            } else {
                $records[$name] = $variable['table'];
            }
        }

        return [
            'params' => array_map(static fn (array $param): array => ['type' => $param['type'], 'table' => $param['table']], $this->params),
            'records' => $records,
            'hits' => $hits,
            'results' => array_map(static fn (array $task): array => array_keys($task['types']), $this->tasks),
            'files' => array_keys($this->reports),
        ];
    }

    /** Kopie für die Schritte eines Treffers: Variablen darin gelten nur für ihn. */
    public function fork(): self
    {
        return clone $this;
    }

    /**
     * Gelesene Datensätze von Parametern und Variablen vergessen (B-142 P3.4a): Nach einem Befehl im Prozess lesen
     * spätere Blöcke und die Bedingung einer Wiederholung den neuen Stand.
     */
    public function forgetRecords(): void
    {
        $this->records->exchangeArray([]);

        foreach ($this->variables as $name => $variable) {
            if ($variable['kind'] === 'record' && ($variable['id'] ?? null) !== null) {
                $this->variables[$name]['record'] = null;
            }
        }
    }

    public function hasParam(string $name): bool
    {
        return isset($this->params[$name]);
    }

    public function hasVariable(string $name): bool
    {
        return isset($this->variables[$name]) || isset($this->tasks[$name]);
    }

    /**
     * Tabellen, deren Datensätze Felder von Parametern geliefert haben (param(x).feld): für das abgeleitete Lesen.
     *
     * @return list<string>
     */
    public function readTables(): array
    {
        return array_keys($this->reads->getArrayCopy());
    }

    /** Tabelle, die eine Formel liest (Haupt-Datensatz `verknüpfung.feld`, B-142 P2.2), für das abgeleitete Lesen. */
    public function noteRead(string $table): void
    {
        $this->reads[$table] = true;
    }

    /** Darf die handelnde Person die Tabelle sehen? Ja, wo keine Person handelt (Lauf für alle, Prüfung des Aufbaus). */
    public function sees(CustomTable $table): bool
    {
        if (! $this->asPerson || ($this->placeholders && $this->actor === null)) {
            return true;
        }

        return $this->placeholders ? DataAccess::allows($this->actor, $table, 'view') : DataAccess::current($table, 'view');
    }

    /**
     * Verlangt das Recht *sehen* auf die Tabelle hinter einer Verknüpfung (B-259, Nr. 119): beim Prüfen ein Fehler der
     * Formel, beim Ausführen ein fehlendes Recht.
     *
     * @param  string  $link  Verknüpfung wie geschrieben, z. B. `kunde` oder `param(schueler).rechnung_an`
     * @param  string  $path  ganzer Pfad, z. B. `kunde.name`
     *
     * @throws FormulaException|AuthorizationException
     */
    public function assertSees(CustomTable $table, string $link, string $path, int $pos = 1): void
    {
        if ($this->sees($table)) {
            return;
        }

        $message = (string) __('processes.errors.link_table', ['link' => $link, 'path' => $path]);

        throw $this->placeholders ? FormulaException::at($pos, $message) : new AuthorizationException($message);
    }

    /** Tabelle einer Variablen (Datensatz oder Menge), sonst null. */
    public function tableOf(string $name): ?CustomTable
    {
        return $this->variables[$name]['table'] ?? null;
    }

    /** Art eines Parameters (ProcessFormat::PARAM_TYPES), sonst null. */
    public function paramType(string $name): ?string
    {
        return $this->params[$name]['type'] ?? null;
    }

    /** Tabelle (Name) eines Parameters „Datensatz“, sonst null (Verweise, B-142 P5.2). */
    public function paramTable(string $name): ?string
    {
        return $this->params[$name]['table'] ?? null;
    }

    /**
     * Tabelle (Name) des Datensatzes hinter `@name` bzw. `param(x)` (Parameter „Datensatz“), sonst null: für
     * `wait when` mit `record` (B-142 P3.2).
     *
     * @param  array<string, mixed>  $node
     */
    public function recordTableOf(array $node): ?string
    {
        if (isset($node['var']) && ($node['var_field'] ?? null) === null) {
            $variable = $this->variables[(string) $node['var']] ?? null;

            return $variable !== null && $variable['kind'] === 'record' ? $variable['table']->name : null;
        }

        if (($node['call'] ?? null) === 'param' && ((array) ($node['param_path'] ?? [])) === []) {
            return $this->params[self::paramName($node)]['table'] ?? null;
        }

        return null;
    }

    /**
     * Datensatz hinter einem Platzhalter mit Feld (`@name.feld`, `param(x).feld`), sonst null: Wer ihn nicht sehen darf,
     * bekommt die Mitteilung nicht (B-291). Bei einem Pfad über Verknüpfungen zählt der erste Datensatz.
     *
     * @param  array<string, mixed>  $node
     * @return array{table: string, id: int|string}|null
     */
    public function recordBehind(array $node): ?array
    {
        if (isset($node['var'], $node['var_field'])) {
            $variable = $this->variables[(string) $node['var']] ?? null;
            $table = $variable !== null && $variable['kind'] === 'record' ? $variable['table']->name : null;
            $id = $variable['id'] ?? null;
        } elseif (($node['call'] ?? null) === 'param' && ((array) ($node['param_path'] ?? [])) !== []) {
            $param = $this->params[self::paramName($node)] ?? null;
            $table = $param['table'] ?? null;
            $id = $param['value'] ?? null;
        } else {
            return null;
        }

        return $table === null || (! is_int($id) && ! is_string($id)) || $id === '' ? null : ['table' => $table, 'id' => $id];
    }

    /**
     * Feste Teile einsetzen: param(name) und @name[.feld] werden zu Zahl, Datum oder Text. Ein Parameter „Datensatz“
     * trägt seine Tabelle als Markierung (RECORD_MARK): `id = param(x)` in einer Auswahl (B-229, Nachtrag zu Nr. 63).
     *
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     *
     * @throws FormulaException bei unbekanntem Parameter, unbekannter Variable oder unbekanntem Feld
     */
    public function bind(array $node): array
    {
        return Printer::map($node, function (array $node): array {
            $pos = (int) ($node['pos'] ?? 1);

            if (($node['call'] ?? null) === 'param') {
                [$type, $value, $table] = $this->param($node, $pos);
                $literal = $this->literal($type, $value, $pos);

                return $table === null ? $literal : [...$literal, self::RECORD_MARK => $table];
            }

            if (isset($node['var'])) {
                return $this->literal(...[...$this->variable((string) $node['var'], $node['var_field'] ?? null, $pos), $pos]);
            }

            return $node;
        });
    }

    /**
     * Wert eines festen Teils ohne Formel (Text- und Verknüpfungsfelder, Platzhalter in Texten): param(x), @name,
     *
     * @name.feld.
     *
     * @param  array<string, mixed>  $node
     *
     * @throws FormulaException
     */
    public function value(array $node): mixed
    {
        $pos = (int) ($node['pos'] ?? 1);

        if (($node['call'] ?? null) === 'param') {
            return $this->param($node, $pos)[1];
        }

        return $this->variable((string) $node['var'], $node['var_field'] ?? null, $pos)[1];
    }

    /**
     * Typ eines festen Teils (ProcessFormat::TEXT, FormulaAnalyzer::NUMBER, DATE, DATETIME bzw. ProcessFormat::KEY).
     *
     * @param  array<string, mixed>  $node
     *
     * @throws FormulaException
     */
    public function typeOf(array $node): string
    {
        $pos = (int) ($node['pos'] ?? 1);

        return ($node['call'] ?? null) === 'param'
            ? $this->param($node, $pos)[0]
            : $this->variable((string) $node['var'], $node['var_field'] ?? null, $pos)[0];
    }

    /**
     * Typ, Wert und Tabelle (nur bei einem Schlüssel eines Datensatzes, für RECORD_MARK) eines Parameters bzw. eines
     * Feldes davon.
     *
     * @param  array<string, mixed>  $node
     * @return array{0: string, 1: mixed, 2: ?string}
     */
    private function param(array $node, int $pos): array
    {
        $name = self::paramName($node);

        if ($name === '' || ! isset($this->params[$name])) {
            throw FormulaException::at($pos, __('processes.errors.unknown_param', ['name' => $name === '' ? '?' : $name]));
        }

        $path = array_map('strval', (array) ($node['param_path'] ?? []));

        if ($path !== []) {
            return $this->paramPath($name, $path, $pos);
        }

        $type = ProcessFormat::formulaType($this->params[$name]['type']);

        return [$type, $this->placeholders ? self::PLACEHOLDERS[$type] : $this->params[$name]['value'], $this->params[$name]['table']];
    }

    /**
     * Einem Feld eines Parameters „Datensatz“ folgen (B-234): jedes Glied ausser dem letzten eine Verknüpfung, höchstens
     * RowFilterAnalyzer::MAX_DEPTH Glieder, in derselben Verbindung. Eine leere Verknüpfung unterwegs ergibt einen
     * leeren Wert (Leer-Regel); ein Datensatz, den die handelnde Person nicht sieht oder den es nicht mehr gibt, ist ein
     * Fehler, der den Pfad wie geschrieben nennt, nie einen Wert.
     *
     * @param  non-empty-list<string>  $path
     * @return array{0: string, 1: mixed, 2: ?string}
     *
     * @throws FormulaException
     */
    private function paramPath(string $name, array $path, int $pos): array
    {
        $label = 'param('.$name.').'.implode('.', $path);
        $lookup = app(CustomTableLookup::class);
        $table = $this->params[$name]['table'] === null ? null : $lookup->byName($this->params[$name]['table']);

        if ($table === null) {
            throw FormulaException::at($pos, __('processes.errors.param_path_type', ['path' => $label]));
        }

        if (count($path) > RowFilterAnalyzer::MAX_DEPTH) {
            throw FormulaException::at($pos, __('row_access.errors.depth', ['max' => RowFilterAnalyzer::MAX_DEPTH]));
        }

        $key = $this->placeholders ? null : $this->params[$name]['value'];
        $last = array_pop($path);

        foreach ($path as $step) {
            $relation = $this->pathField($table, $step, $label, $pos);

            if ($relation->valueType() !== FieldType::Relation) {
                throw FormulaException::at($pos, __('row_access.errors.not_relation', ['field' => $step, 'path' => $label]));
            }

            $target = $this->pathTarget($lookup, $table, $relation, $label, $pos);
            $key = self::key($this->pathRecord($table, $key, $label, $pos)?->getAttribute($relation->name));
            $table = $target;
        }

        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $last && $f->is_active);

        // param(x).id und param(x).verknüpfung.id: der Schlüssel selbst, ohne zu lesen.
        if ($field === null && $last === 'id') {
            return [ProcessFormat::KEY, $this->placeholders ? self::PLACEHOLDERS[ProcessFormat::KEY] : $key, $table->name];
        }

        $field = $this->pathField($table, $last, $label, $pos);
        $valueType = $field->valueType();

        if ($valueType === FieldType::File) {
            throw FormulaException::at($pos, __('processes.errors.param_path_file', ['path' => $label]));
        }

        $target = $valueType === FieldType::Relation ? $this->pathTarget($lookup, $table, $field, $label, $pos) : null;
        $type = $target !== null ? ProcessFormat::KEY : (FormulaAnalyzer::targetOf($valueType) ?? ProcessFormat::TEXT);

        if ($this->placeholders) {
            $this->pathRecord($table, $key, $label, $pos);

            return [$type, self::PLACEHOLDERS[$type], $target?->name];
        }

        $value = $this->pathRecord($table, $key, $label, $pos)?->getAttribute($field->name);

        if ($value instanceof DateTimeInterface) {
            $value = $value->format($valueType === FieldType::Date ? 'Y-m-d' : 'Y-m-d H:i:s');
        }

        return [$type, $target !== null ? self::key($value) : $value, $target?->name];
    }

    private function pathField(CustomTable $table, string $name, string $label, int $pos): CustomField
    {
        return $table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active)
            ?? throw FormulaException::at($pos, __('processes.errors.param_path_field', ['field' => $name, 'table' => $table->label, 'path' => $label]));
    }

    private function pathTarget(CustomTableLookup $lookup, CustomTable $table, CustomField $relation, string $label, int $pos): CustomTable
    {
        $target = $lookup->byName((string) ($relation->optionsArray()['table'] ?? ''))
            ?? throw FormulaException::at($pos, __('processes.errors.param_path_field', ['field' => $relation->name, 'table' => $table->label, 'path' => $label]));

        if (RowFilterAnalyzer::connectionOf($target) !== RowFilterAnalyzer::connectionOf($table)) {
            throw FormulaException::at($pos, __('row_access.errors.other_connection', ['path' => $label]));
        }

        return $target;
    }

    /**
     * Datensatz eines Glieds, einmal je Lauf gelesen; null bei leerem Schlüssel und im Prüfer.
     *
     * @throws FormulaException wenn die handelnde Person ihn nicht sieht oder es ihn nicht mehr gibt
     * @throws AuthorizationException wenn sie beim Ausführen die Tabelle nicht sehen darf
     */
    private function pathRecord(CustomTable $table, int|string|null $key, string $label, int $pos): ?DynamicRecord
    {
        $this->reads[$table->name] = true;
        $this->assertSees($table, (string) preg_replace('/\.[^.]*$/', '', $label), $label, $pos);

        if ($this->placeholders || $key === null) {
            return null;
        }

        $cacheKey = $table->name.'#'.$key;

        if (! $this->records->offsetExists($cacheKey)) {
            // Handelt eine Person, liest sie mit ihren Zeilenrechten; ein Lauf für alle liest ohne sie, aber nur auf
            // Tabellen, die seine Wirkung als Lesen deklariert (ProcessValidator leitet sie aus readTables() ab).
            $record = $this->asPerson
                ? DynamicRecord::forTable($table)->newQuery()->find($key)
                : DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()->find($key);
            $this->records[$cacheKey] = $record;
        }

        return $this->records[$cacheKey] ?? throw FormulaException::at($pos, __('processes.errors.param_path_record', ['path' => $label]));
    }

    private static function key(mixed $value): int|string|null
    {
        return is_int($value) || (is_string($value) && $value !== '') ? $value : (is_numeric($value) ? (int) $value : null);
    }

    /** @param  array<string, mixed>  $node */
    private static function paramName(array $node): string
    {
        $args = (array) ($node['args'] ?? []);

        return count($args) === 1 ? (string) ($args[0]['field'] ?? $args[0]['str'] ?? '') : '';
    }

    /** @return array{0: string, 1: mixed} */
    private function variable(string $name, ?string $field, int $pos): array
    {
        if (isset($this->tasks[$name])) {
            return $this->taskValue($name, $field, $pos);
        }

        $variable = $this->variables[$name] ?? throw FormulaException::at($pos, __('processes.errors.unknown_variable', ['name' => '@'.$name]));

        if ($variable['kind'] === 'hits') {
            if ($field !== 'count') {
                throw FormulaException::at($pos, __('processes.errors.hits_field', ['name' => '@'.$name]));
            }

            return [FormulaAnalyzer::NUMBER, $this->placeholders ? 1 : $variable['count']];
        }

        if ($field === null || $field === 'id') {
            return [ProcessFormat::KEY, $this->placeholders ? 1 : $variable['id']];
        }

        $definition = $variable['table']->fields->firstWhere('name', $field);

        if ($definition === null || ! $definition->is_active) {
            throw FormulaException::at($pos, __('processes.errors.unknown_variable_field', ['name' => '@'.$name, 'field' => $field, 'table' => $variable['table']->label]));
        }

        $type = FormulaAnalyzer::targetOf($definition->valueType()) ?? ProcessFormat::TEXT;

        if ($this->placeholders) {
            return [$type, self::PLACEHOLDERS[$type]];
        }

        $record = $variable['record'] ?? null;

        if ($record === null && $variable['id'] !== null) {
            // Datensatz einer Variablen: angelegt oder geändert von diesem Prozess, darum ohne Zeilenrechte gelesen.
            $record = DynamicRecord::forTable($variable['table'])->newQuery()->withoutRowAccess()->find($variable['id']);
            $this->variables[$name]['record'] = $record;
        }

        $value = $record?->getAttribute($field);

        if ($value instanceof DateTimeInterface) {
            $value = $value->format($definition->valueType() === FieldType::Date ? 'Y-m-d' : 'Y-m-d H:i:s');
        }

        return [$type, $value];
    }

    /**
     * Feld eines Aufgabenergebnisses: Freigabe `approved` (1/0) und `comment`, Eingabe die Felder mit ihrer Art.
     *
     * @return array{0: string, 1: mixed}
     */
    private function taskValue(string $name, ?string $field, int $pos): array
    {
        $task = $this->tasks[$name];
        $type = $field === null ? null : ($task['types'][$field] ?? null);

        if ($type === null) {
            throw FormulaException::at($pos, __('processes.errors.unknown_task_field', ['name' => '@'.$name, 'fields' => implode(', ', array_keys($task['types']))]));
        }

        $formulaType = ProcessFormat::formulaType($type);

        if ($this->placeholders) {
            return [$formulaType, self::PLACEHOLDERS[$formulaType]];
        }

        $value = $task['values'][$field] ?? null;

        return [$formulaType, is_bool($value) ? (int) $value : $value];
    }

    /** @return array<string, mixed> */
    private function literal(string $type, mixed $value, int $pos): array
    {
        if ($value === null || $value === '') {
            return ['str' => '', 'pos' => $pos];
        }

        return match ($type) {
            FormulaAnalyzer::NUMBER, ProcessFormat::KEY => is_numeric($value) ? ['num' => (string) $value, 'pos' => $pos] : ['str' => (string) $value, 'pos' => $pos],
            FormulaAnalyzer::DATE, FormulaAnalyzer::DATETIME => ['str' => (string) $value, 'type' => $type, 'pos' => $pos],
            default => ['str' => (string) $value, 'pos' => $pos],
        };
    }
}
