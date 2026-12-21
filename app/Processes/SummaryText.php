<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Support\Translations;

/**
 * Klartext für die Zusammenfassungen in Sätzen (PROCESSES.md §12, B-142 P5.3b): Bezeichnungen statt Bezeichner für
 * Tabellen, Felder, Parameter und feste Werte. Geteilt von ProcessSummary (Läufe, Prozesse) und RuleSummary (Regeln),
 * damit beide dieselben Werte gleich benennen. Was kein fester Wert ist, bleibt die Formel im Wortlaut.
 */
final class SummaryText
{
    /** @var array<string, array{label: string, table: ?string}> Parameter der gerade beschriebenen Definition */
    private array $params = [];

    public function __construct(private readonly CustomTableLookup $lookup) {}

    /**
     * Parameter (bzw. Angaben einer Aufgabe) der Definition merken: Name => Bezeichnung und, beim Typ Datensatz, Tabelle.
     *
     * @param  array<mixed>  $params
     */
    public function useParams(array $params): void
    {
        $this->params = [];

        foreach ($params as $param) {
            if (is_array($param) && is_string($param['name'] ?? null)) {
                $this->params[$param['name']] = [
                    'label' => self::text($param['label'] ?? null, $param['name']),
                    'table' => is_string($param['table'] ?? null) ? $param['table'] : null,
                ];
            }
        }
    }

    public function paramLabel(string $name): string
    {
        return $this->params[$name]['label'] ?? $name;
    }

    /**
     * Zeile für Stellen ohne aufklappbare „Genaue Bedingung“ (Andockfenster der Assistenten, Dialog eines Knopfs): die
     * Bedingung im Wortlaut hinter dem Satz.
     *
     * @param  array{depth: int, text: string, detail?: string}  $line
     */
    public static function inline(array $line): string
    {
        return isset($line['detail']) ? $line['text'].' '.__('processes.summary.detail_inline', ['detail' => $line['detail']]) : $line['text'];
    }

    /** Text oder Text je Sprache. */
    /**
     * Zusammengezogene Präpositionen, wo ein Satzbaustein mit Artikel auf eine Präposition trifft (Abnahme 0.19, B7):
     * französisch „à le“ → „au“, italienisch „a il“ → „al“ usw. Namen in «…» bleiben unberührt.
     */
    private const array CONTRACTIONS = [
        'fr' => ['à le' => 'au', 'à les' => 'aux', 'de le' => 'du', 'de les' => 'des'],
        'it' => [
            'a il' => 'al', 'a lo' => 'allo', 'a la' => 'alla', "a l'" => "all'", 'a l’' => 'all’', 'a i' => 'ai', 'a gli' => 'agli', 'a le' => 'alle',
            'di il' => 'del', 'di lo' => 'dello', 'di la' => 'della', "di l'" => "dell'", 'di l’' => 'dell’', 'di i' => 'dei', 'di gli' => 'degli', 'di le' => 'delle',
            'da il' => 'dal', 'in il' => 'nel', 'su il' => 'sul',
        ],
    ];

    /**
     * @param  list<array{depth: int, text: string, detail?: string}>  $lines
     * @return list<array{depth: int, text: string, detail?: string}>
     */
    public static function contractLines(array $lines): array
    {
        $rules = self::CONTRACTIONS[app()->getLocale()] ?? null;

        if ($rules === null) {
            return $lines;
        }

        $pattern = '/(?<![\p{L}\'’])('.implode('|', array_map(static fn (string $from): string => preg_quote($from, '/'), array_keys($rules))).')(?:(?<=[\'’])|(?=\s))/u';
        $contract = static function (string $text) use ($rules, $pattern): string {
            // Nur ausserhalb von Namen in «…» ersetzen.
            $parts = preg_split('/(«[^»]*»)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

            return implode('', array_map(static fn (string $part): string => str_starts_with($part, '«') ? $part
                : (string) preg_replace_callback($pattern, static fn (array $m): string => $rules[$m[1]], $part), $parts));
        };

        return array_map(static fn (array $line): array => [...$line, 'text' => $contract($line['text'])], $lines);
    }

    /** Name in den Anführungszeichen der aktuellen Sprache („…“, “…”, « … », «…»). */
    public static function quote(string $text): string
    {
        return __('processes.summary.quoted', ['text' => $text]);
    }

    public static function text(mixed $value, string $fallback = ''): string
    {
        return Translations::pick(is_array($value) || is_string($value) ? $value : null, $fallback);
    }

    /**
     * Formel als Klartext hinter „auf“, wenn sie ein fester Wert ist: Text (bei Auswahlfeldern die Bezeichnung), Zahl,
     * ja/nein, leer, Parameter, heute/jetzt, Variable, Feld des Datensatzes im Kontext. Sonst die Formel selbst.
     */
    public function value(string $formula, ?CustomField $field = null, ?string $context = null): string
    {
        $formula = trim($formula);

        // Variable (@beleg, @kunde.name), der Datensatz selbst (id) und ein Feld des Datensatzes, in dessen Kontext der
        // Wert gerechnet wird (Treffer bzw. Kind bei create_each).
        if (preg_match('/^@([a-z][a-z0-9_]*)(?:\.([a-z][a-z0-9_]*))?$/', $formula, $m) === 1) {
            return isset($m[2]) && $m[2] !== 'id'
                ? __('processes.summary.variable_field', ['field' => $m[2], 'name' => '@'.$m[1]])
                : __('processes.summary.variable', ['name' => '@'.$m[1]]);
        }

        if ($context !== null && $formula === 'id') {
            return (string) __('processes.summary.self');
        }

        if ($context !== null && preg_match('/^[a-z][a-z0-9_]*$/', $formula) === 1 && ($source = $this->field($context, $formula)) !== null) {
            return __('processes.summary.field_value', ['field' => $source->label]);
        }

        if (preg_match("/^'((?:[^']|'')*)'$/s", $formula, $m) === 1) {
            return self::quote($this->choice(str_replace("''", "'", $m[1]), $field));
        }

        if (($param = $this->paramPath($formula)) !== null) {
            return $param[1] === null
                ? __('processes.summary.param_value', ['param' => $param[0]])
                : __('processes.summary.param_field', ['field' => $param[1], 'param' => $param[0]]);
        }

        return match (strtolower($formula)) {
            '' , 'null' => (string) __('processes.summary.empty'),
            'true' => (string) __('processes.summary.yes'),
            'false' => (string) __('processes.summary.no'),
            'today()' => (string) __('processes.summary.today'),
            'now()' => (string) __('processes.summary.now'),
            default => is_numeric($formula) ? $formula : __('processes.summary.formula', ['formula' => $formula]),
        };
    }

    /**
     * Formel als Benennung ohne Artikel, für Zeitpunkte und Fristen („Wartet bis …“): heute, jetzt, „Stichtag“,
     * „Fällig am“ von „Rechnung“, „Fällig am“. Sonst die Formel im Wortlaut.
     */
    public function term(string $formula, ?string $context = null): string
    {
        $formula = trim($formula);

        if (($param = $this->paramPath($formula)) !== null) {
            return $param[1] === null ? self::quote($param[0]) : __('processes.summary.param_field', ['field' => $param[1], 'param' => $param[0]]);
        }

        if (preg_match('/^@([a-z][a-z0-9_]*)\.([a-z][a-z0-9_]*)$/', $formula, $m) === 1) {
            return __('processes.summary.variable_field', ['field' => $m[2], 'name' => '@'.$m[1]]);
        }

        if ($context !== null && preg_match('/^[a-z][a-z0-9_]*$/', $formula) === 1 && ($source = $this->field($context, $formula)) !== null) {
            return self::quote((string) $source->label);
        }

        return match (strtolower($formula)) {
            'today()' => (string) __('processes.summary.today'),
            'now()' => (string) __('processes.summary.now'),
            default => $formula,
        };
    }

    /**
     * Benennung eines Datensatzes hinter „den Datensatz“: „Rechnung“ (Parameter), @rechnung (Variable), „Kunde“
     * (Verknüpfung des Datensatzes im Kontext). Sonst die Formel im Wortlaut.
     */
    public function record(mixed $formula, ?string $context = null): string
    {
        $formula = is_scalar($formula) ? trim((string) $formula) : '';

        if (preg_match('/^@[a-z][a-z0-9_]*$/', $formula) === 1) {
            return $formula;
        }

        return $formula === '' ? '–' : $this->term($formula, $context);
    }

    /**
     * Feld und Wert je Eintrag von `values`: „Status“ auf „In Bearbeitung“.
     *
     * @param  array<mixed>  $values  Feld => Formel
     */
    public function values(array $values, ?string $table, ?string $context = null): string
    {
        $parts = [];

        foreach ($values as $name => $formula) {
            $field = $this->fields([(string) $name], $table);
            $parts[] = is_scalar($formula) || $formula === null
                ? __('processes.summary.value', ['field' => $field, 'value' => $this->value((string) $formula, $this->field($table, (string) $name), $context)])
                : $field;
        }

        return $parts === [] ? '–' : implode(', ', $parts);
    }

    /**
     * Parameter und Wert je Eintrag von `params` eines Aufrufs: „Tage“ auf 10. Die Bezeichnungen kommen von den
     * Parametern des Ziels, sonst steht der Name.
     *
     * @param  array<mixed>  $given  Name => Formel
     * @param  array<mixed>  $declared  Parameter des Ziels
     */
    public function arguments(array $given, array $declared, ?string $context = null): string
    {
        $labels = [];

        foreach ($declared as $param) {
            if (is_array($param) && is_string($param['name'] ?? null)) {
                $labels[$param['name']] = self::text($param['label'] ?? null, $param['name']);
            }
        }

        $parts = [];

        foreach ($given as $name => $formula) {
            $parts[] = __('processes.summary.value', [
                'field' => self::quote((string) ($labels[(string) $name] ?? $name)),
                'value' => $this->value(is_scalar($formula) ? (string) $formula : '', null, $context),
            ]);
        }

        return implode(', ', $parts);
    }

    public function field(?string $table, string $name): ?CustomField
    {
        return $table === null ? null : $this->lookup->byName($table)?->fields->firstWhere('name', $name);
    }

    public function table(mixed $name): string
    {
        if (! is_string($name) || $name === '') {
            return '–';
        }

        return $this->lookup->byName($name)->label ?? $name;
    }

    /** Bezeichnungen der Felder in Anführungszeichen, sonst ihre Namen. */
    public function fields(mixed $names, ?string $table): string
    {
        $names = array_values(array_filter((array) $names, 'is_string'));

        if ($names === []) {
            return '–';
        }

        $labels = $table === null ? [] : ($this->lookup->byName($table)?->fields->pluck('label', 'name')->all() ?? []);

        return implode(', ', array_map(static fn (string $name): string => self::quote((string) ($labels[ltrim($name, '-')] ?? $name)), $names));
    }

    /**
     * `param(x)` bzw. `param(x).feld` als [Bezeichnung des Parameters, Bezeichnung des Felds oder null]; null, wenn die
     * Formel etwas anderes ist.
     *
     * @return array{0: string, 1: ?string}|null
     */
    private function paramPath(string $formula): ?array
    {
        if (preg_match('/^param\(\s*([A-Za-z_][A-Za-z0-9_]*)\s*\)(?:\.([a-z][a-z0-9_]*))?$/', $formula, $m) !== 1) {
            return null;
        }

        if (! isset($m[2])) {
            return [$this->paramLabel($m[1]), null];
        }

        return [$this->paramLabel($m[1]), (string) ($this->field($this->params[$m[1]]['table'] ?? null, $m[2])->label ?? $m[2])];
    }

    /** Bezeichnung eines Auswahlwerts, sonst der Wert. */
    private function choice(string $value, ?CustomField $field): string
    {
        if ($field === null || $field->type !== FieldType::Select) {
            return $value;
        }

        foreach ((array) ($field->optionsArray()['options'] ?? []) as $option) {
            if (is_array($option) && (string) ($option['value'] ?? '') === $value) {
                return self::text($option['label'] ?? null, $value);
            }
        }

        return $value;
    }
}
