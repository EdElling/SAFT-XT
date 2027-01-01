<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

use App\Apps\AppInterfaces;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Plugins\Api\FormulaFunction;
use App\Plugins\PluginRegistry;
use Closure;

/**
 * Was der Formeleditor an einer Stelle anbietet (B-209): Bausteine (Felder, Rechenzeichen, Funktionen des Kontexts,
 * Funktionen aus Plugins), die Prüfung mit Ergebnistyp und – in der Sammeländerung – das Ergebnis für einen
 * Beispiel-Datensatz. Die Stelle baut ihren Kontext; Felder einer Tabelle liefert tableGroups().
 *
 * Für die KI-Hilfe (B-267, FormulaGuide) trägt ein Feld-Baustein zusätzlich seinen Datentyp (`type`, wo `detail` fehlt), die
 * Feldbeschreibung und die gespeicherten Werte eines Auswahlfelds als eigene Angaben; die Anzeige nutzt sie nicht.
 *
 * @phpstan-type Item array{label: string, insert: string, title?: string, detail?: string, type?: string, description?: string, values?: list<string>}
 * @phpstan-type Group array{label: string, items: list<Item>, chips?: bool, open?: bool}
 * @phpstan-type Check array{state: 'ok'|'error'|'info', message: string}
 */
final readonly class FormulaContext
{
    /** Felder, die sich in Formeln vergleichen lassen (if(), and/or), aber nicht rechnen: Text, Auswahl, Datum, Ja/Nein. */
    public const array COMPARABLE = [FieldType::String, FieldType::Text, FieldType::Select, FieldType::Boolean, FieldType::Date, FieldType::DateTime];

    /** Schlüssel der Erklärungen für die Rechenzeichen (tables.formula.tips). */
    private const array TIP_KEYS = [
        '+' => 'plus', '-' => 'minus', '*' => 'times', '/' => 'divide', '(' => 'brackets', ')' => 'brackets', ',' => 'comma',
        '=' => 'equal', '<>' => 'not_equal', '<' => 'less', '<=' => 'less', '>' => 'greater', '>=' => 'greater', 'and' => 'and', 'or' => 'or',
        '−' => 'minus', '×' => 'times', '÷' => 'divide', ';' => 'comma',
    ];

    /** Zeilenrecht: eigene Erklärungen (row_access.form.tips). */
    private const array ROW_ACCESS_TIP_KEYS = [
        '=' => 'equal', '<>' => 'not_equal', '<' => 'less', '<=' => 'less_equal', '>' => 'greater', '>=' => 'greater_equal',
        'and' => 'and', 'or' => 'or', '(' => 'brackets', ')' => 'brackets',
    ];

    /**
     * @param  string  $subject  wofür die Formel ist, z. B. „Feld „Kundenrabatt““ (Titel des Editors)
     * @param  list<Group>  $groups  Felder
     * @param  Closure(string): Check  $check
     * @param  ?int  $appId  App der Tabelle: welche Plugin-Funktionen gelten (B-107)
     * @param  (Closure(string): ?string)|null  $sample  Ergebnis für einen Beispiel-Datensatz
     * @param  ?string  $help  Hilfe der Stelle, im Editor zugeklappt unter $helpSummary (sonst „Hilfe zu den Formeln“)
     */
    public function __construct(
        public FormulaContextKind $kind,
        public string $subject,
        public array $groups,
        public Closure $check,
        public ?int $appId = null,
        public ?Closure $sample = null,
        public ?string $help = null,
        public ?string $helpSummary = null,
    ) {}

    /** @return Check */
    public function check(string $formula): array
    {
        return ($this->check)($formula);
    }

    public function sample(string $formula): ?string
    {
        return $this->sample === null || trim($formula) === '' ? null : ($this->sample)($formula);
    }

    /**
     * Alle Bausteine für den Editor: Felder, Rechenzeichen, Funktionen des Kontexts, Funktionen aus Plugins. Offen
     * stehen anfangs nur Rechenzeichen und Funktionen, die Felder sind zugeklappt (Übersicht).
     *
     * @return list<Group>
     */
    public function blocks(): array
    {
        $plugins = ! $this->kind->offersPlugins() ? [] : array_values(array_map(static fn (FormulaFunction $f): array => [
            'label' => $f->name.'()',
            'insert' => $f->name.'(',
            'title' => ($f->description !== '' ? $f->description : $f->name)
                .' – '.__('plugins.origin.tooltip', ['plugin' => (string) app(PluginRegistry::class)->formulaFunctionPlugin($f->name)?->label()]),
        ], app(PluginRegistry::class)->formulaFunctions($this->appId)));

        return array_values(array_filter([
            ...$this->groups,
            ['label' => __('formula.editor.operators'), 'chips' => true, 'open' => true, 'items' => self::operatorItems($this->kind)],
            ['label' => __('formula.editor.functions'), 'chips' => true, 'open' => true, 'items' => $this->functionItems()],
            ['label' => __('tables.formula.picker_plugins'), 'chips' => true, 'items' => $this->kind->offersPlugins() ? $plugins : []],
        ], static fn (array $group): bool => $group['items'] !== []));
    }

    /**
     * Rechenzeichen und Vergleiche des Kontexts mit Erklärung.
     *
     * @return list<Item>
     */
    public static function operatorItems(FormulaContextKind $kind = FormulaContextKind::Field): array
    {
        $keys = $kind === FormulaContextKind::RowAccess ? self::ROW_ACCESS_TIP_KEYS : self::TIP_KEYS;

        return array_map(static fn (string $s): array => [
            'label' => $s,
            'insert' => in_array($s, [',', ';'], true) ? $s.' ' : ($s === '(' || $s === ')' ? $s : ' '.$s.' '),
            'title' => __($kind->tipPrefix().$keys[$s]),
        ], $kind->operators());
    }

    /**
     * Funktionen des Kontexts mit Erklärung; Funktionen ohne Angaben (today(), now(), user()) mit Klammern.
     *
     * @return list<Item>
     */
    public function functionItems(): array
    {
        $kind = $this->kind;

        return array_map(static fn (string $f): array => [
            'label' => $f,
            'insert' => $f.($kind->takesNoArguments($f) ? '()' : '('),
            'title' => __($kind->tipPrefix().$f),
        ], $kind->functions());
    }

    /**
     * Felder einer Tabelle als Bausteine: eigene Felder (ohne $self; $own ersetzt sie, z. B. beim Anlegen einer Tabelle),
     * je Verknüpfung die Felder des Haupt-Datensatzes als „verknüpfung.feld“ (B-166) und je Kind-Tabelle deren Felder
     * als „tabelle.feld“ plus count(tabelle). $masterAllowed schränkt die Felder des Haupt-Datensatzes weiter ein
     * (Sammeländerung: nur sichtbare Tabellen, keine Felder, die dieselbe Änderung ändert).
     *
     * @param  list<Item>|null  $own
     * @param  (Closure(CustomTable, CustomField): bool)|null  $masterAllowed
     * @return list<Group>
     */
    public static function tableGroups(?CustomTable $owner, FormulaContextKind $kind, string $self, ?array $own = null, ?Closure $masterAllowed = null): array
    {
        // Zum Rechnen Zahlen; Text, Auswahl, Datum und Ja/Nein für Vergleiche (if, contains …).
        $usable = static fn (CustomField $f): bool => in_array($f->valueType(), [FieldType::Integer, FieldType::Decimal, ...self::COMPARABLE], true)
            && ($kind->offersComputed() || $f->type !== FieldType::Computed);

        $own ??= $owner === null ? [] : $owner->fields()->get()
            ->filter(static fn (CustomField $f): bool => $f->is_active && $f->name !== $self && $usable($f))
            ->map(static fn (CustomField $f): array => self::fieldItem($f, $f->name))
            ->values()
            ->all();

        $groups = [['label' => __('tables.formula.picker_fields'), 'items' => $own]];

        if ($owner === null) {
            return $groups;
        }

        foreach ($kind->offersMasters() ? $owner->fields()->get() : [] as $relation) {
            if (! $relation->is_active || $relation->type !== FieldType::Relation) {
                continue;
            }

            $master = CustomTable::query()->with('fields')->where('name', (string) ($relation->optionsArray()['table'] ?? ''))->first();

            if ($master === null || $master->isExternal()) {
                continue;
            }

            $foreign = AppInterfaces::foreign($master, $owner->app_id);
            $fields = $master->fields
                ->filter(static fn (CustomField $f): bool => $f->is_active && $usable($f) && $f->type !== FieldType::Relation
                    && (! $foreign || AppInterfaces::fieldShared($master, $f->name))
                    && ! ($master->name === $owner->name && $f->type === FieldType::Computed)
                    && ($masterAllowed === null || $masterAllowed($master, $f)))
                ->map(static fn (CustomField $f): array => self::fieldItem($f, $relation->name.'.'.$f->name))
                ->values()
                ->all();

            if ($fields !== []) {
                // Nur ein berechnetes Feld wird nachgeführt; überall sonst gilt der Wert im Augenblick des Lesens.
                $groups[] = ['label' => __($kind === FormulaContextKind::Field ? 'tables.formula.picker_master_follows' : 'tables.formula.picker_master', ['relation' => (string) $relation->label, 'name' => $relation->name, 'table' => (string) $master->label]), 'items' => $fields];
            }
        }

        foreach ($kind->offersComputed() ? FormulaAnalyzer::children($owner->name) : [] as $childName => $child) {
            $fields = $child['table']->fields
                ->filter(static fn (CustomField $f): bool => $f->is_active && $usable($f))
                ->map(static fn (CustomField $f): array => self::fieldItem($f, $childName.'.'.$f->name))
                ->values()
                ->all();

            $groups[] = [
                'label' => __('tables.formula.picker_child', ['table' => (string) $child['table']->label, 'name' => $childName]),
                'items' => [['label' => 'count('.$childName.')', 'insert' => 'count('.$childName.')', 'title' => __('tables.formula.tips.count')], ...$fields],
            ];
        }

        return $groups;
    }

    /**
     * Baustein eines Felds: Bezeichnung mit technischem Namen, Datentyp als Zusatz; Erklärung mit den gespeicherten
     * Werten eines Auswahlfelds (Vergleiche brauchen sie, nicht die Bezeichnung).
     *
     * @return Item
     */
    public static function fieldItem(CustomField $field, string $insert): array
    {
        $type = $field->type;
        $values = $type === FieldType::Select
            ? collect((array) ($field->optionsArray()['options'] ?? []))->map(static fn (mixed $o): string => is_array($o) ? (string) ($o['value'] ?? '') : (string) $o)->all()
            : [];

        return [
            ...self::item($insert, (string) $field->label, self::typeLabel($type, $type === FieldType::Computed ? $field->valueType() : null), $values),
            ...array_diff_key(self::facts($field), ['type' => true, 'values' => true]),
        ];
    }

    /**
     * Angaben eines Felds für die KI-Hilfe (B-267): Datentyp, Feldbeschreibung (B-172) und gespeicherte Werte eines
     * Auswahlfelds; leere Angaben fehlen.
     *
     * @return array{type: string, description?: string, values?: list<string>}
     */
    public static function facts(CustomField $field): array
    {
        $values = $field->type === FieldType::Select
            ? array_values(array_filter(array_map(static fn (mixed $o): string => is_array($o) ? (string) ($o['value'] ?? '') : (string) $o, (array) ($field->optionsArray()['options'] ?? [])), static fn (string $v): bool => $v !== ''))
            : [];

        return array_filter([
            'type' => self::typeLabel($field->type, $field->type === FieldType::Computed ? $field->valueType() : null),
            'description' => trim((string) $field->description),
            'values' => $values,
        ], static fn (mixed $v): bool => $v !== '' && $v !== []);
    }

    /**
     * @param  list<string>  $values
     * @return Item
     */
    public static function item(string $insert, string $label, string $typeLabel, array $values = []): array
    {
        $title = $insert.' – '.$typeLabel;

        return [
            'label' => $label === '' || $label === $insert ? $insert : $label.' ('.$insert.')',
            'insert' => $insert,
            'detail' => $typeLabel,
            'title' => $values === [] ? $title : $title.' – '.__('tables.formula.picker_values', ['values' => implode(', ', array_map(static fn (string $v): string => "'".$v."'", $values))]),
            ...($values === [] ? [] : ['values' => array_values($values)]),
        ];
    }

    /** Datentyp eines Felds, bei berechneten mit der Ergebnisart. */
    public static function typeLabel(FieldType $type, ?FieldType $result = null): string
    {
        return $type->label().($result !== null ? ' ('.$result->label().')' : '');
    }
}
