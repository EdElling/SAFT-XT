<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandRegistry;
use App\Commands\CommandRisk;
use App\Commands\Reports\ReportRun;
use App\Commands\Schema\SchemaValidator;
use App\Commands\Work\WorkStart;
use App\Documents\DocumentGenerator;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Export\ExportFormat;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Validation\RecordChecker;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Navigation\SystemMenus;
use App\Processes\Forms\PartValues;
use App\Processes\References\ProcessReferences;
use App\Processes\Rules\RuleExpressions;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleScope;
use App\Processes\Rules\RuleValidator;
use App\Reports\InvalidReportException;
use App\Reports\ReportStore;
use App\Work\DescribesParameters;
use App\Work\WorkRegistry;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Prüft eine Definition `saft-process/1` vollständig gegen das Datenmodell (ARCHITECTURE Nr. 48, PROCESSES.md §6.5),
 * bevor sie gespeichert, freigegeben oder gestartet wird. P1a.2 prüft die Art `run`; Regeln (`rule`, P2.1) gehen an den
 * RuleValidator:
 *
 * - Aufbau, Arten, Blöcke mit eindeutigem Schlüssel `id`; genau ein `select` und ein `foreach` oben, `preview` dazwischen
 * - Tabellen der eigenen App, keine angebundene als Schreibziel; Felder vorhanden und beschreibbar; Pflichtfelder bei
 *   `record.create` belegt
 * - Formeln gültig im Kontext `process` (Auswahl, Bedingungen, Werte, Vorgaben), Ergebnistyp passt zum Zielfeld
 * - die **deklarierte Wirkung** deckt alle Befehle und das Lesen der Auswahl (Nr. 49); Unbenutztes ist eine Warnung
 * - Warnung, wenn der Lauf kein Feld seiner Auswahl setzt (Schutz vor Doppelverarbeitung, §8.4)
 *
 * Fehler und Warnungen tragen Pfad und Code. Geprüft wird mit Platzhaltern statt Werten (ProcessScope).
 */
final class ProcessValidator
{
    public const array ROOT_KEYS = ['format', 'kind', 'key', 'name', 'description', 'trigger', 'schedule', 'params', 'effect', 'limits', 'steps'];

    private ProcessValidation $result;

    private int $appId;

    private CarbonImmutable $moment;

    /** @var array<string, true> */
    private array $ids = [];

    private ?CustomTable $selectTable = null;

    private ?string $selectVariable = null;

    /** @var list<string> Felder der Grundtabelle, die die Auswahl liest */
    private array $selectFields = [];

    /** @var list<string> Felder der Treffer, die der Lauf setzt */
    private array $markedFields = [];

    private bool $deletesHits = false;

    private bool $previewSeen = false;

    private bool $foreachSeen = false;

    /** Schlüssel des geprüften Prozesses (Kreise über `call`, B-142 P3.4a). */
    private string $processKey = '';

    /** Prüfung läuft in den Schritten eines `foreach` eines Prozesses (nur `command`, `if`, `call` ohne Warten). */
    private bool $inForeach = false;

    /** Tiefe der Wiederholungen (`repeat`) um den geprüften Block. */
    private int $inRepeat = 0;

    public function __construct(
        private readonly CustomTableLookup $lookup,
        private readonly ProcessExpressions $expressions,
        private readonly RecordChecker $checker,
        private readonly CommandRegistry $commands,
        private readonly Parser $parser,
        private readonly SelectionAnalyzer $selections,
        private readonly DocumentGenerator $documents,
        private readonly RuleValidator $rules,
        private readonly RuleExpressions $ruleExpressions,
        private readonly CommandRisk $risk,
    ) {}

    /**
     * Feldpfad in einem Platzhalter oder einer Formel ohne Rechnung: Feld, Verknüpfung.Feld, param(x).feld, @name.feld
     * (B-051 P6a.2b). Ein Literal wie 'a@b.ch' passt nicht.
     */
    private const string FIELD_PATH = '/^\s*(param\([a-z][a-z0-9_]*\)|@?[a-z][a-z0-9_]*)(\.[a-z][a-z0-9_]*)*\s*$/i';

    private bool $personal = false;

    /** Art „process“ (B-142 P3.1): eigene Blöcke und Befehle. */
    private bool $process = false;

    private bool $proposal = false;

    /** Vorschlag, den eine Person aus dem Editor einmal ausführt (B-275), nicht der Assistent. */
    private bool $once = false;

    /** Person, als die ein persönlicher Lauf oder Vorschlag handelt (B-259); null: nur der Aufbau wird geprüft. */
    private ?User $actor = null;

    /**
     * Steht der Befehl, den command() gerade prüft, an einer Stelle, an der die Instanz auf eine Arbeit warten kann
     * (B-142 P4.3, Nr. 93)? In einem Lauf direkt in den Schritten ausserhalb von foreach und if, in einem Prozess
     * überall ausser in foreach.
     */
    private bool $mayWait = false;

    /** Variablen aus `report.create` mit `as` (B-142 P4.4): `menu.create` darf mit `report: "@name"` auf sie zeigen. */
    private array $createdReports = [];

    /**
     * @param  array<string, mixed>  $document
     * @param  bool  $personal  persönlicher Lauf (Nr. 51): ohne deklarierte Wirkung, Mitteilungen nur an die
     *                          Eigentümerin, Höchstzahl Datensätze ist Pflicht
     * @param  bool  $proposal  Vorschlag des Assistenten (Nr. 65, PROCESSES.md §11): wie persönlich, dazu zuerst `select`,
     *                          ohne `preview` (die Freigabe ist die Vorschau, Frage 36), ohne `schedule`, Parameter nur
     *                          der Art „Datensatz“ (P6a.1b),
     *                          `effect` und `limits` (die Grenzen setzt SAFT bei der Freigabe)
     * @param  bool  $once  mit $proposal: Eine Person führt den Stand ihres Editors einmal aus (B-275, Nr. 117). Gleiche
     *                      Grenzen, aber jede Parameterart, weil sie die Werte selbst eingibt.
     * @param  User|null  $actor  bei $personal und $proposal: die Person, als die gehandelt wird. Sie muss jede Tabelle sehen
     *                            dürfen, aus der Formeln über eine Verknüpfung lesen (B-259, Nr. 119). Ohne sie prüft
     *                            SAFT nur den Aufbau (Nutzungen, Umbenennen, Einsicht durch die Verwaltung).
     */
    public function validate(array $document, int $appId, bool $personal = false, bool $proposal = false, bool $once = false, ?User $actor = null): ProcessValidation
    {
        $personal = $personal || $proposal;
        $this->result = new ProcessValidation;
        $this->personal = $personal;
        $this->proposal = $proposal;
        $this->once = $proposal && $once;
        $this->actor = $personal ? $actor : null;
        $this->appId = $appId;
        $this->moment = CarbonImmutable::now();
        $this->ids = [];
        $this->selectTable = null;
        $this->selectVariable = null;
        $this->selectFields = [];
        $this->markedFields = [];
        $this->deletesHits = false;
        $this->previewSeen = false;
        $this->foreachSeen = false;
        $this->createdReports = [];

        foreach (array_diff(array_keys($document), self::ROOT_KEYS) as $unknown) {
            $this->error((string) $unknown, 'unknown_key', ['key' => $unknown]);
        }

        if (($document['format'] ?? null) !== ProcessFormat::FORMAT) {
            $this->error('format', 'format', ['format' => ProcessFormat::FORMAT]);
        }

        $kind = $document['kind'] ?? null;

        // Regeln (B-142 P2.1) prüft ein eigener Prüfer; persönlich nur als Benachrichtigung (P2.4, Nr. 51), als
        // Vorschlag des Assistenten gar nicht.
        if ($kind === ProcessFormat::RULE && ! $proposal) {
            return $this->rules->validate($document, $appId, $personal);
        }

        // Prozess (B-142 P3.1, Nr. 86): für alle und als Vorschlag des Assistenten (B-051 P6a.2a); persönlich später.
        if ($kind === ProcessFormat::PROCESS && (! $personal || $proposal)) {
            return $this->process($document);
        }

        if ($kind !== ProcessFormat::RUN) {
            $this->error('kind', in_array($kind, ProcessFormat::KINDS, true) ? 'kind_later' : 'kind', ['kind' => is_scalar($kind) ? (string) $kind : '?']);

            return $this->result;
        }

        if ($proposal) {
            $this->proposalKeys($document);

            $first = is_array($document['steps'] ?? null) ? ($document['steps'][0] ?? null) : null;

            if (is_array($first) && ($first['block'] ?? null) !== ProcessFormat::SELECT) {
                $this->error('steps[0]', 'proposal_select_first', []);
            }
        }

        $trigger = $document['trigger'] ?? ['on' => 'manual'];

        if (! is_array($trigger) || ($trigger['on'] ?? null) !== 'manual') {
            $this->error('trigger', 'trigger', []);
        }

        $this->schedule($document['schedule'] ?? []);

        $scope = new ProcessScope(placeholders: true, asPerson: $personal, actor: $this->actor);
        $this->params($document['params'] ?? [], $scope);
        $this->limits($document['limits'] ?? []);

        if ($personal && ! $proposal && ! isset(((array) ($document['limits'] ?? []))['max_records'])) {
            $this->error('limits.max_records', 'personal_limit', []);
        }

        if (! is_array($document['steps'] ?? null) || ! array_is_list($document['steps']) || $document['steps'] === []) {
            $this->error('steps', 'steps', []);
        } else {
            $this->blocks($document['steps'], 'steps', $scope, null, true);

            // Ein Lauf ohne Menge (B-142 P4.2, Nr. 92) besteht nur aus Befehlen, die einmal laufen, etwa eine
            // Auswertung per E-Mail; wer eine Menge auswählt, bearbeitet sie auch je Treffer.
            if ($this->selectTable !== null && ! $this->foreachSeen) {
                $this->error('steps', 'foreach_missing', []);
            }

            // Felder von Parameter-Datensätzen (param(x).feld, B-234) lesen deren Tabellen: als Lesen ableiten (Nr. 49).
            foreach ($scope->readTables() as $name) {
                $other = $this->lookup->byName($name);

                if ($other !== null && $other->app_id !== $this->appId) {
                    $this->error('steps', 'foreign_table', ['table' => $name]);
                }

                $this->result->derive(ProcessFormat::READ, $name);
            }
        }

        // Ein persönlicher Lauf handelt mit den Rechten seiner Eigentümerin, nicht mit einer Deklaration.
        if (! $personal) {
            $this->effect($document['effect'] ?? []);
        }

        if ($this->selectTable !== null && ! $this->deletesHits && array_intersect($this->selectFields, $this->markedFields) === []) {
            $this->result->warning('steps', 'processes.no_marker', __('processes.validation.no_marker'));
        }

        if (! $proposal && is_array($document['steps'] ?? null)) {
            $this->runHoldPoint($document);
        }

        return $this->result;
    }

    /**
     * Art „process“ (B-142 P3.1, PROCESSES.md §6, ARCHITECTURE Nr. 86): Start von Hand mit Parametern; Blöcke `command`,
     * `if`, `wait` (`until` oder `for`), `fail` und `end` in jeder Tiefe; kein Zeitplan, keine Auswahl. Die Wirkung wird
     * wie beim Lauf abgeleitet und mit der deklarierten verglichen. Seit P3.2 (Nr. 87) auch `trigger.on: record` (der
     * Prozess hängt an einem Datensatz: Felder ohne Vorsatz und `@record`) und `wait when`.
     *
     * @param  array<string, mixed>  $document
     */
    private function process(array $document): ProcessValidation
    {
        $this->process = true;
        $this->processKey = is_string($document['key'] ?? null) ? $document['key'] : '';
        $this->inForeach = false;
        $this->inRepeat = 0;

        try {
            $trigger = $document['trigger'] ?? ['on' => 'manual'];
            $record = null;
            $starts = false;

            if ($this->proposal) {
                // Ein Vorschlag startet von Hand, mit der Freigabe (B-051 P6a.2a); einen Datensatz bringt ein Parameter.
                $this->proposalKeys($document);

                if (! is_array($trigger) || ($trigger['on'] ?? null) !== 'manual') {
                    $this->error('trigger', 'proposal_trigger', []);
                }
            } elseif (is_array($trigger) && ($trigger['on'] ?? null) === ProcessFormat::ON_RECORD) {
                [$record, $starts] = $this->recordTrigger($trigger);
            } elseif (! is_array($trigger) || ($trigger['on'] ?? null) !== 'manual') {
                $this->error('trigger', 'process_trigger', []);
            }

            if (! $this->proposal && array_key_exists('schedule', $document)) {
                $this->error('schedule', 'process_schedule', []);
            }

            $scope = new ProcessScope(placeholders: true, asPerson: $this->proposal, actor: $this->actor);
            $this->params($document['params'] ?? [], $scope);

            // Startet der Prozess sich selbst, fragt niemand nach Parametern: Pflichtparameter brauchen eine Vorgabe.
            foreach ($starts && is_array($document['params'] ?? null) ? $document['params'] : [] as $i => $param) {
                if (is_array($param) && ($param['required'] ?? false) && ! isset($param['default'])) {
                    $this->error("params[{$i}]", 'trigger_param_default', ['name' => is_string($param['name'] ?? null) ? $param['name'] : '?']);
                }
            }

            if ($record !== null) {
                // Der Datensatz des Prozesses: gelesen ohne Zeilenrechte, also als Lesen deklariert (Nr. 49).
                $this->result->derive(ProcessFormat::READ, $record->name);

                $scope->withRecord(ProcessFormat::RECORD_VARIABLE, $record, null);
            }
            // Der Anfang des Prozesses als Stelle für den Formeleditor des Blockeditors (B-142 P5.3a).
            $this->result->place('', $record, $scope);
            $limits = $document['limits'] ?? [];
            $this->limits($limits);

            // Ein Prozess verfällt nicht (Frage 44): Fristen sind Weckzeiten.
            if (is_array($limits) && array_key_exists('expire_hours', $limits)) {
                $this->error('limits.expire_hours', 'process_expire', []);
            }

            if (! is_array($document['steps'] ?? null) || ! array_is_list($document['steps']) || $document['steps'] === []) {
                $this->error('steps', 'steps', []);
            } else {
                $this->blocks($document['steps'], 'steps', $scope, $record, true);

                foreach ($scope->readTables() as $name) {
                    $other = $this->lookup->byName($name);

                    if ($other !== null && $other->app_id !== $this->appId) {
                        $this->error('steps', 'foreign_table', ['table' => $name]);
                    }

                    $this->result->derive(ProcessFormat::READ, $name);
                }
            }

            // Ein Vorschlag handelt mit den Rechten der Person, nicht mit einer Deklaration (Nr. 65).
            if (! $this->proposal) {
                $this->effect($document['effect'] ?? []);
            }

            // Schreibt der Prozess in die Tabelle, die ihn auslöst, kann er sich selbst erneut starten (Nr. 87): Hinweis.
            if (is_array($document['steps'] ?? null) && array_is_list($document['steps'])) {
                $this->holdPoints($document['steps'], 'steps', false, false, ! $starts && $record === null);
            }

            if ($record !== null && $starts && $this->result->ok()) {
                $events = (array) ($trigger['events'] ?? []);
                $derived = $this->result->derivedEffect();

                if ((in_array(RuleFormat::UPDATED, $events, true) && ($derived->covers('record.update', $record->name) || $derived->covers(ProcessFormat::UPDATE_WHERE, $record->name)))
                    || (in_array(RuleFormat::CREATED, $events, true) && $derived->covers('record.create', $record->name))) {
                    $this->result->warning('trigger', 'processes.trigger_self', __('processes.validation.trigger_self', ['table' => $record->label]));
                }
            }
        } finally {
            $this->process = false;
        }

        return $this->result;
    }

    /**
     * Auslöser `record` eines Prozesses (B-142 P3.2, Nr. 87): Designer-Tabelle der eigenen App; mit `events`
     * (`created`, `updated`, dazu `fields` und `when` wie bei Regeln) startet der Prozess sich selbst, ohne `events`
     * startet ihn nur `process.start` einer Regel derselben Tabelle. Angebundene Tabellen sind abgelehnt (Frage 18):
     * Änderungen in der fremden Datenbank lösen nichts aus.
     *
     * @param  array<string, mixed>  $trigger
     * @return array{0: ?CustomTable, 1: bool} Tabelle und „startet sich selbst“
     */
    private function recordTrigger(array $trigger): array
    {
        foreach (array_diff(array_keys($trigger), ProcessFormat::TRIGGER_KEYS) as $unknown) {
            $this->error('trigger.'.$unknown, 'unknown_key', ['key' => $unknown]);
        }

        $table = $this->ownTable($trigger['table'] ?? null, 'trigger.table', false);

        if ($table !== null && $table->isExternal()) {
            $this->error('trigger.table', 'trigger_external', ['table' => $table->name]);
            $table = null;
        }

        // Start von Hand am Datensatz (B-272 W1): Ja/Nein, zusätzlich zu `events` oder ohne.
        if (array_key_exists(ProcessFormat::MANUAL_START, $trigger) && ! is_bool($trigger[ProcessFormat::MANUAL_START])) {
            $this->error('trigger.'.ProcessFormat::MANUAL_START, 'trigger_manual', []);
        }

        $events = $trigger['events'] ?? [];

        if (! is_array($events) || ! array_is_list($events) || array_diff($events, ProcessFormat::TRIGGER_EVENTS) !== [] || count(array_unique($events)) !== count($events)) {
            $this->error('trigger.events', 'trigger_events', ['events' => implode(', ', ProcessFormat::TRIGGER_EVENTS)]);
            $events = [];
        }

        if ($events === [] && (isset($trigger['fields']) || isset($trigger['when']))) {
            $this->error('trigger.events', 'trigger_events_required', []);
        }

        if ($table === null) {
            return [null, $events !== []];
        }

        if (isset($trigger['fields'])) {
            $fields = $trigger['fields'];

            if (! is_array($fields) || ! array_is_list($fields) || ($fields !== [] && ! in_array(RuleFormat::UPDATED, $events, true))) {
                $this->error('trigger.fields', 'trigger_fields', []);
            } else {
                foreach ($fields as $i => $field) {
                    if (! is_string($field) || $this->field($table, $field, "trigger.fields[{$i}]") === null) {
                        $this->error("trigger.fields[{$i}]", 'unknown_field', ['field' => is_scalar($field) ? (string) $field : '?', 'table' => $table->name]);
                    }
                }
            }
        }

        if (isset($trigger['when'])) {
            $when = is_string($trigger['when']) ? trim($trigger['when']) : '';
            $scope = RuleScope::placeholders($table, in_array(RuleFormat::UPDATED, $events, true) ? RuleFormat::UPDATED : RuleFormat::CREATED);

            try {
                if ($when === '') {
                    throw FormulaException::general(__('processes.validation.trigger_when'));
                }

                $this->ruleExpressions->condition($when, $scope, $this->moment);

                foreach ($this->ruleExpressions->readTables($when, $scope, $this->moment) as $name) {
                    $other = $this->lookup->byName($name);

                    if ($other !== null && $other->app_id !== $this->appId) {
                        $this->error('trigger.when', 'foreign_table', ['table' => $name]);
                    }

                    $this->result->derive(ProcessFormat::READ, $name);
                }
            } catch (FormulaException $e) {
                $this->error('trigger.when', 'invalid_condition', ['message' => $e->getMessage()]);
            }
        }

        return [$table, $events !== []];
    }

    /**
     * `wait`: genau eine Angabe. `until` (Formel mit Ergebnis Datum oder Datum mit Zeit) oder `for` (`minutes`, `hours`
     * oder `days` als ganze Zahl) warten auf Zeit (P3.1). `when` (P3.2, Nr. 87) wartet auf eine Bedingung an einem
     * Datensatz: dem des Prozesses oder, mit `record`, dem einer Variablen bzw. eines Parameters „Datensatz“; dazu
     * `timeout` (Formel wie `until` oder Objekt wie `for`) und der Zweig `on_timeout`. Die Bedingung liest nur Felder
     * dieses Datensatzes, auch berechnete: Nur seine Änderung weckt (Frage 29). Angebundene Tabellen sind abgelehnt
     * (Frage 18).
     *
     * @param  array<string, mixed>  $block
     */
    private function wait(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        foreach (array_intersect(ProcessFormat::WAIT_LATER, array_keys($block)) as $later) {
            $this->error("{$at}.{$later}", 'wait_later', ['key' => $later]);
        }

        foreach (array_diff(array_keys($block), [...ProcessFormat::WAIT_KEYS, ...ProcessFormat::WAIT_LATER]) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        if (count(array_intersect(['until', 'for', 'when'], array_keys($block))) !== 1) {
            $this->error($at, 'wait_one', []);

            return;
        }

        if (isset($block['when'])) {
            $this->waitWhen($block, $at, $scope, $hit);

            return;
        }

        foreach (array_intersect(['record', 'timeout', 'on_timeout'], array_keys($block)) as $key) {
            $this->error("{$at}.{$key}", 'wait_when_only', ['key' => $key]);
        }

        if (isset($block['until'])) {
            try {
                $this->expressions->moment(is_string($block['until']) ? $block['until'] : '', $scope, $this->moment, $hit);
            } catch (FormulaException $e) {
                $this->error($at.'.until', 'invalid_value', ['message' => $e->getMessage()]);
            }

            return;
        }

        $this->duration($block['for'], $at.'.for');
    }

    /** Dauer `{ "minutes" | "hours" | "days": n }` von `wait for` bzw. `timeout`. */
    private function duration(mixed $for, string $at): void
    {
        $unit = is_array($for) && count($for) === 1 ? array_key_first($for) : null;
        $maximum = is_string($unit) ? (ProcessFormat::WAIT_UNITS[$unit] ?? null) : null;

        if ($maximum === null || ! is_int($for[$unit]) || $for[$unit] < 1 || $for[$unit] > $maximum) {
            $this->error($at, 'wait_for', []);
        }
    }

    /** @param  array<string, mixed>  $block */
    private function waitWhen(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $table = $hit;

        if (isset($block['record'])) {
            $table = null;

            try {
                [$name] = $this->expressions->recordOf(is_string($block['record']) ? $block['record'] : '', $scope);
                $table = $name === null ? null : $this->lookup->byName($name)?->loadMissing('fields');
            } catch (FormulaException $e) {
                $this->error($at.'.record', 'invalid_value', ['message' => $e->getMessage()]);
            }
        } elseif ($table === null) {
            $this->error($at.'.record', 'wait_record_required', []);
        }

        if ($table !== null && $table->isExternal()) {
            $this->error($at.(isset($block['record']) ? '.record' : '.when'), 'wait_external', ['table' => $table->name]);
            $table = null;
        }

        if ($table !== null) {
            $when = is_string($block['when']) ? trim($block['when']) : '';
            $this->result->derive(ProcessFormat::READ, $table->name);

            try {
                if ($when === '') {
                    throw FormulaException::general(__('processes.validation.trigger_when'));
                }

                if (! $this->expressions->ownFieldsOnly($when)) {
                    $this->error($at.'.when', 'wait_when_fields', []);
                } else {
                    $this->expressions->condition($when, $table, $scope, $this->moment);
                }
            } catch (FormulaException $e) {
                $this->error($at.'.when', 'invalid_condition', ['message' => $e->getMessage()]);
            }
        }

        if (! array_key_exists('timeout', $block)) {
            $this->result->warning($at, 'processes.wait_no_timeout', __('processes.validation.wait_no_timeout'));

            if (array_key_exists('on_timeout', $block)) {
                $this->error($at.'.on_timeout', 'wait_on_timeout', []);
            }

            return;
        }

        if (is_string($block['timeout'])) {
            try {
                $this->expressions->moment($block['timeout'], $scope, $this->moment, $hit);
            } catch (FormulaException $e) {
                $this->error($at.'.timeout', 'invalid_value', ['message' => $e->getMessage()]);
            }
        } else {
            $this->duration($block['timeout'], $at.'.timeout');
        }

        if (array_key_exists('on_timeout', $block)) {
            $steps = $block['on_timeout'];

            if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
                $this->error($at.'.on_timeout', 'steps', []);
            } else {
                $this->blocks($steps, $at.'.on_timeout', $scope->fork(), $hit, false);
            }
        }
    }

    /**
     * `fail` (P3.1): Meldung als Text oder {Sprache: Text}, mit Platzhaltern wie in Mitteilungen.
     *
     * @param  array<string, mixed>  $block
     */
    private function fail(array $block, string $at, ProcessScope $scope, ?CustomTable $hit = null): void
    {
        $text = $block['message'] ?? null;
        $texts = is_string($text) && $text !== '' ? [$text] : (is_array($text) && $text !== [] && ! array_is_list($text) ? $text : null);

        if ($texts === null) {
            $this->error($at.'.message', 'text', []);

            return;
        }

        foreach ($texts as $locale => $one) {
            try {
                $this->expressions->interpolate((string) $one, $hit, $scope);
            } catch (FormulaException $e) {
                $this->error($at.'.message'.(is_string($locale) ? ".{$locale}" : ''), 'invalid_value', ['message' => $e->getMessage()]);
            }
        }
    }

    private function params(mixed $params, ProcessScope $scope, string $at = 'params'): void
    {
        if (! is_array($params) || ! array_is_list($params)) {
            $this->error($at, 'params', []);

            return;
        }

        foreach ($params as $i => $param) {
            $path = "{$at}[{$i}]";
            $name = is_array($param) ? ($param['name'] ?? null) : null;
            $type = is_array($param) ? ($param['type'] ?? null) : null;

            if (! is_string($name) || preg_match(ProcessFormat::NAME_PATTERN, $name) !== 1) {
                $this->error($path.'.name', 'name', []);

                continue;
            }

            if ($scope->hasParam($name)) {
                $this->error($path.'.name', 'param_duplicate', ['name' => $name]);
            }

            if (! in_array($type, ProcessFormat::PARAM_TYPES, true)) {
                $this->error($path.'.type', 'param_type', ['types' => implode(', ', ProcessFormat::PARAM_TYPES)]);

                continue;
            }

            $this->paramOptions($param, (string) $type, $path);

            // Person (B-272 W1): gewählt im Startdialog unter den Mitgliedern der App; ohne Vorgabe (eine ID reist nicht
            // mit der App-Definition, CONFIG_PERSPECTIVE §8 Nr. 4).
            if ($type === ProcessFormat::PERSON_PARAM) {
                if (isset($param['default'])) {
                    $this->error($path.'.default', 'param_person_default', []);
                }

                $scope->withParam($name, $type, null);

                continue;
            }

            // Datensatz (B-142 P1b.2): Tabelle der eigenen App, gewählt im Startdialog; ohne Vorgabe, darum mit Zeitplan
            // übersprungen (ProcessStartTask). `display` nennt die Felder der Auswahl.
            if ($type === ProcessFormat::RECORD_PARAM) {
                $table = $this->ownTable($param['table'] ?? null, $path.'.table', false);

                if (isset($param['default'])) {
                    $this->error($path.'.default', 'param_record_default', []);
                }

                foreach ($table === null ? [] : (array) ($param['display'] ?? []) as $k => $field) {
                    if (! is_string($field) || $this->field($table, $field, "{$path}.display[{$k}]") === null) {
                        $this->error($path.'.display', 'unknown_field', ['field' => is_scalar($field) ? (string) $field : '?', 'table' => $table->name]);
                    }
                }

                $scope->withParam($name, $type, null, $table?->name);

                continue;
            }

            if (isset($param['default'])) {
                try {
                    $default = $this->expressions->constant((string) $param['default'], $type, $scope, $this->moment);

                    if (($values = $this->optionValues($param)) !== null && ! in_array((string) $default, $values, true)) {
                        $this->error($path.'.default', 'param_option_default', ['values' => implode(', ', $values)]);
                    }
                } catch (FormulaException $e) {
                    $this->error($path.'.default', 'invalid_value', ['message' => $e->getMessage()]);
                }
            }

            $scope->withParam($name, $type, null);
        }
    }

    /**
     * Auswahlliste eines Parameters `text` (B-236, B-272 W1): `options` (Liste aus Texten oder {value, label}, Werte
     * eindeutig, Bezeichnung je Sprache) oder `options_of` ({table, field}: aktives Auswahlfeld einer Tabelle der eigenen
     * App, gemeldet an die Nutzungen), nicht beides.
     *
     * @param  array<string, mixed>  $param
     */
    private function paramOptions(array $param, string $type, string $path): void
    {
        $has = array_intersect([ProcessFormat::OPTIONS, ProcessFormat::OPTIONS_OF], array_keys($param));

        if ($has === []) {
            return;
        }

        if ($type !== ProcessFormat::TEXT || count($has) > 1) {
            $this->error($path.'.'.reset($has), 'param_options', []);

            return;
        }

        if (isset($param[ProcessFormat::OPTIONS])) {
            $options = $param[ProcessFormat::OPTIONS];
            $values = is_array($options) && array_is_list($options) ? array_map(static fn (mixed $option): mixed => is_array($option) ? ($option['value'] ?? null) : $option, $options) : [];
            $valid = $values !== [] && count(array_filter($values, static fn (mixed $value): bool => is_string($value) && trim($value) !== '')) === count($values)
                && count(array_unique($values)) === count($values)
                && array_filter($options, static fn (mixed $option): bool => is_array($option) && (array_diff(array_keys($option), ['value', 'label']) !== [] || ! PartValues::translatable($option['label'] ?? ''))) === [];

            if (! $valid) {
                $this->error($path.'.'.ProcessFormat::OPTIONS, 'param_options', []);
            }

            return;
        }

        $source = $param[ProcessFormat::OPTIONS_OF];
        $at = $path.'.'.ProcessFormat::OPTIONS_OF;

        if (! is_array($source) || array_diff(array_keys($source), ['table', 'field']) !== [] || ! is_string($source['field'] ?? null)) {
            $this->error($at, 'param_options_of', []);

            return;
        }

        $table = $this->ownTable($source['table'] ?? null, $at.'.table', false);
        $field = $table === null ? null : $this->field($table, $source['field'], $at.'.field');

        if ($table !== null && ($field === null || $field->valueType() !== FieldType::Select)) {
            $this->error($at.'.field', 'param_options_of', []);
        }
    }

    /**
     * Werte der Auswahlliste eines Parameters, null ohne Liste.
     *
     * @param  array<string, mixed>  $param
     * @return list<string>|null
     */
    private function optionValues(array $param): ?array
    {
        return ParamOptions::values($param, $this->lookup);
    }

    /** Verhalten nach Zeitplan (B-142 P1b.1): `preview` wartet auf Bestätigung (`wait`, Vorgabe) oder entfällt (`skip`). */
    private function schedule(mixed $schedule): void
    {
        if (! is_array($schedule) || ($schedule !== [] && array_is_list($schedule))) {
            $this->error('schedule', 'schedule', []);

            return;
        }

        foreach ($schedule as $key => $value) {
            if ($key !== 'preview' || ! in_array($value, ProcessFormat::SCHEDULE_PREVIEW, true)) {
                $this->error("schedule.{$key}", 'schedule', []);
            }
        }
    }

    private function limits(mixed $limits): void
    {
        if (! is_array($limits)) {
            $this->error('limits', 'limits', []);

            return;
        }

        foreach ($limits as $key => $value) {
            // expire_hours (B-223): Wartezeit, nach der eine wartende bzw. angehaltene Instanz verfällt, höchstens 30 Tage.
            [$minimum, $maximum] = ['max_records' => [1, PHP_INT_MAX], 'max_notifications' => [0, PHP_INT_MAX], 'max_mails' => [0, PHP_INT_MAX], 'expire_hours' => [1, 720]][$key] ?? [null, null];

            if ($minimum === null || ! is_int($value) || $value < $minimum || $value > $maximum) {
                $this->error("limits.{$key}", 'limits', []);
            }
        }
    }

    /** @param  list<mixed>  $blocks */
    private function blocks(array $blocks, string $path, ProcessScope $scope, ?CustomTable $hit, bool $top): void
    {
        foreach ($blocks as $i => $block) {
            $at = "{$path}[{$i}]";
            // Die Stelle für den Formeleditor des Blockeditors (B-142 P5.3a).
            $this->result->place($at, $hit, $scope);

            if (! is_array($block) || ! is_string($block['block'] ?? null)) {
                $this->error($at, 'block_invalid', []);

                continue;
            }

            $id = $block['id'] ?? null;

            if (! is_string($id) || preg_match(ProcessFormat::ID_PATTERN, $id) !== 1) {
                $this->error($at.'.id', 'block_id', []);
            } elseif (isset($this->ids[$id])) {
                $this->error($at.'.id', 'block_id_duplicate', ['id' => $id]);
            } else {
                $this->ids[$id] = true;
            }

            // Prozess (P3.1): eigene Blöcke; seit P3.4a auch `repeat`, `call` und `select`/`foreach`. In den Schritten je
            // Treffer nur Befehle, Entscheidungen und Unterprozesse ohne Warten (Frage 26, §7.4).
            if ($this->process) {
                if ($this->inForeach && ! in_array($block['block'], [ProcessFormat::COMMAND, ProcessFormat::IF, ProcessFormat::CALL], true)) {
                    $this->error($at.'.block', in_array($block['block'], ProcessFormat::PROCESS_BLOCKS, true) ? 'foreach_block' : 'block_unknown', ['block' => $block['block']]);

                    continue;
                }

                // Auswahl und Schleife je Treffer protokollieren je Treffer einmal: nicht in einer Wiederholung.
                if ($this->inRepeat > 0 && in_array($block['block'], [ProcessFormat::SELECT, ProcessFormat::FOREACH], true)) {
                    $this->error($at.'.block', 'repeat_block', ['block' => $block['block']]);

                    continue;
                }

                $previous = $i > 0 && is_array($blocks[$i - 1] ?? null) ? $blocks[$i - 1] : null;
                $this->mayWait = ! $this->inForeach;

                match (true) {
                    $block['block'] === ProcessFormat::COMMAND => $this->command($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::IF => $this->condition($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::WAIT => $this->wait($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::HUMAN => $this->human($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::FAIL => $this->fail($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::END => null,
                    $block['block'] === ProcessFormat::REPEAT => $this->repeat($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::CALL => $this->call($block, $at, $scope, $hit),
                    $block['block'] === ProcessFormat::SELECT => $this->select($block, $at, $scope, true, true),
                    $block['block'] === ProcessFormat::FOREACH => $this->processForeach($block, $at, $scope, $previous),
                    $block['block'] === ProcessFormat::PREVIEW => $this->error($at.'.block', 'process_preview', []),
                    default => $this->error($at.'.block', 'block_unknown', ['block' => $block['block']]),
                };

                continue;
            }

            if (in_array($block['block'], ProcessFormat::PROCESS_ONLY, true)) {
                $this->error($at.'.block', 'block_process_only', ['block' => $block['block']]);

                continue;
            }

            $this->mayWait = $top;

            match ($block['block']) {
                ProcessFormat::SELECT => $this->select($block, $at, $scope, $top),
                ProcessFormat::PREVIEW => $this->preview($block, $at, $top),
                ProcessFormat::FOREACH => $this->foreach($block, $at, $scope, $top),
                ProcessFormat::COMMAND => $this->command($block, $at, $scope, $hit),
                ProcessFormat::IF => $this->condition($block, $at, $scope, $hit),
                default => $this->error($at.'.block', 'block_unknown', ['block' => $block['block']]),
            };
        }
    }

    /**
     * @param  array<string, mixed>  $block
     * @param  bool  $process  in einem Prozess (P3.4a): an jeder Stelle ausser in `foreach`, mehrfach; die Menge gilt für
     *                         das `foreach` direkt dahinter
     */
    private function select(array $block, string $at, ProcessScope $scope, bool $top, bool $process = false): void
    {
        if (! $process && (! $top || $this->selectTable !== null || $this->foreachSeen)) {
            $this->error($at, 'select_position', []);

            return;
        }

        $table = $this->ownTable($block['table'] ?? null, $at.'.table', false);
        $name = $block['as'] ?? null;

        if (! is_string($name) || preg_match(ProcessFormat::NAME_PATTERN, $name) !== 1) {
            $this->error($at.'.as', 'name', []);
        }

        if ($table === null) {
            return;
        }

        $this->selectTable = $table;
        $this->selectVariable = is_string($name) ? $name : null;
        $this->result->derive(ProcessFormat::READ, $table->name);
        $where = trim((string) ($block['where'] ?? ''));

        if ($where !== '') {
            try {
                $selection = $this->expressions->selection($table, $where, $scope, $this->moment);
                $this->selectFields = self::fieldsOf($this->parser->parse($where));

                foreach ($this->selections->readTables($selection) as $other) {
                    if ($other->app_id !== $this->appId) {
                        $this->error($at.'.where', 'foreign_table', ['table' => $other->name]);
                    }

                    $this->result->derive(ProcessFormat::READ, $other->name);
                }
            } catch (FormulaException $e) {
                $this->error($at.'.where', 'invalid_selection', ['message' => $e->getMessage()]);
            }
        }

        if (isset($block['order'])) {
            foreach ((array) $block['order'] as $j => $order) {
                if (! is_string($order) || $this->field($table, ltrim($order, '-'), "{$at}.order[{$j}]") === null) {
                    $this->error("{$at}.order[{$j}]", 'unknown_field', ['field' => is_string($order) ? $order : '?', 'table' => $table->name]);
                }
            }
        }

        if ($this->selectVariable !== null) {
            $scope->withHits($this->selectVariable, $table, null);
        }
    }

    /** @param  array<string, mixed>  $block */
    private function preview(array $block, string $at, bool $top): void
    {
        if ($this->proposal) {
            $this->error($at, 'proposal_preview', []);

            return;
        }

        if (! $top || $this->selectTable === null || $this->foreachSeen || $this->previewSeen) {
            $this->error($at, 'preview_position', []);

            return;
        }

        $this->previewSeen = true;

        if (($block['of'] ?? null) !== '@'.$this->selectVariable) {
            $this->error($at.'.of', 'variable_of_select', ['name' => '@'.$this->selectVariable]);
        }

        foreach ((array) ($block['show'] ?? []) as $j => $field) {
            if (! is_string($field) || $this->field($this->selectTable, $field, "{$at}.show[{$j}]") === null) {
                $this->error("{$at}.show[{$j}]", 'unknown_field', ['field' => is_string($field) ? $field : '?', 'table' => $this->selectTable->name]);
            }
        }
    }

    /** @param  array<string, mixed>  $block */
    private function foreach(array $block, string $at, ProcessScope $scope, bool $top): void
    {
        if (! $top || $this->selectTable === null || $this->foreachSeen) {
            $this->error($at, 'foreach_position', []);

            return;
        }

        $this->foreachSeen = true;

        if (($block['in'] ?? null) !== '@'.$this->selectVariable) {
            $this->error($at.'.in', 'variable_of_select', ['name' => '@'.$this->selectVariable]);
        }

        if (isset($block['on_error']) && ! in_array($block['on_error'], ProcessFormat::ON_ERROR, true)) {
            $this->error($at.'.on_error', 'on_error', ['values' => implode(', ', ProcessFormat::ON_ERROR)]);
        }

        if (! is_array($block['do'] ?? null) || ! array_is_list($block['do']) || $block['do'] === []) {
            $this->error($at.'.do', 'steps', []);

            return;
        }

        $hitScope = $scope->fork();

        // `as`: der aktuelle Treffer als Datensatz-Variable (@name, @name.feld; B-142 P1b.2).
        if (isset($block['as'])) {
            if (! is_string($block['as']) || preg_match(ProcessFormat::NAME_PATTERN, $block['as']) !== 1) {
                $this->error($at.'.as', 'name', []);
            } elseif ($scope->hasVariable($block['as'])) {
                $this->error($at.'.as', 'variable_duplicate', ['name' => '@'.$block['as']]);
            } else {
                $hitScope->withRecord($block['as'], $this->selectTable, null);
            }
        }

        $this->blocks($block['do'], $at.'.do', $hitScope, $this->selectTable, false);
    }

    /**
     * `foreach` in einem Prozess (B-142 P3.4a, §7.4): direkt hinter seinem `select` in derselben Liste, über dessen Menge;
     * je Treffer eine Transaktion. In `do` nur `command`, `if` und `call` ohne Warten (Frage 26).
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>|null  $previous  Block davor in derselben Liste
     */
    private function processForeach(array $block, string $at, ProcessScope $scope, ?array $previous): void
    {
        $table = ($previous['block'] ?? null) === ProcessFormat::SELECT && is_string($previous['as'] ?? null) ? $scope->tableOf($previous['as']) : null;

        if ($table === null) {
            $this->error($at, 'process_foreach_position', []);

            return;
        }

        if (($block['in'] ?? null) !== '@'.$previous['as']) {
            $this->error($at.'.in', 'variable_of_select', ['name' => '@'.$previous['as']]);
        }

        if (isset($block['on_error']) && ! in_array($block['on_error'], ProcessFormat::ON_ERROR, true)) {
            $this->error($at.'.on_error', 'on_error', ['values' => implode(', ', ProcessFormat::ON_ERROR)]);
        }

        if (! is_array($block['do'] ?? null) || ! array_is_list($block['do']) || $block['do'] === []) {
            $this->error($at.'.do', 'steps', []);

            return;
        }

        $hitScope = $scope->fork();

        if (isset($block['as'])) {
            if (! is_string($block['as']) || preg_match(ProcessFormat::NAME_PATTERN, $block['as']) !== 1 || $block['as'] === ProcessFormat::RECORD_VARIABLE) {
                $this->error($at.'.as', 'name', []);
            } elseif ($scope->hasVariable($block['as']) || $scope->hasParam($block['as'])) {
                $this->error($at.'.as', 'variable_duplicate', ['name' => '@'.$block['as']]);
            } else {
                $hitScope->withRecord($block['as'], $table, null);
            }
        }

        $this->inForeach = true;

        try {
            $this->blocks($block['do'], $at.'.do', $hitScope, $table, false);
        } finally {
            $this->inForeach = false;
        }
    }

    /**
     * `repeat` (B-142 P3.4a): `steps` wiederholen, bis `until` gilt (geprüft nach jedem Durchgang), höchstens `max` Mal
     * (Vorgabe 10, höchstens 100), danach `on_max` bzw. fehlgeschlagen. Variablen der Schritte sind in `until` und danach
     * lesbar.
     *
     * @param  array<string, mixed>  $block
     */
    private function repeat(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        foreach (array_diff(array_keys($block), ProcessFormat::REPEAT_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        if (array_key_exists('max', $block) && (! is_int($block['max']) || $block['max'] < 1 || $block['max'] > ProcessFormat::REPEAT_LIMIT)) {
            $this->error($at.'.max', 'repeat_max', ['max' => ProcessFormat::REPEAT_LIMIT]);
        }

        if (! is_array($block['steps'] ?? null) || ! array_is_list($block['steps']) || $block['steps'] === []) {
            $this->error($at.'.steps', 'steps', []);
        } else {
            $this->inRepeat++;

            try {
                $this->blocks($block['steps'], $at.'.steps', $scope, $hit, false);
            } finally {
                $this->inRepeat--;
            }
        }

        $until = is_string($block['until'] ?? null) ? trim($block['until']) : '';
        // `until` sieht auch die Variablen der Schritte.
        $this->result->place($at.'.until', $hit, $scope);

        if ($until === '') {
            $this->error($at.'.until', 'repeat_until', []);
        } else {
            try {
                $this->expressions->condition($until, $hit, $scope, $this->moment);
            } catch (FormulaException $e) {
                $this->error($at.'.until', 'invalid_condition', ['message' => $e->getMessage()]);
            }
        }

        if (array_key_exists('on_max', $block)) {
            $steps = $block['on_max'];

            if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
                $this->error($at.'.on_max', 'steps', []);
            } else {
                $this->blocks($steps, $at.'.on_max', $scope->fork(), $hit, false);
            }
        }
    }

    /**
     * `call` (B-142 P3.4a): ein Prozess derselben App, für alle, mit aktueller Version. Hängt er an einem Datensatz,
     * nennt `record` ihn (`@name`, `param(x)`); ohne Angabe der Treffer bzw. der Datensatz des Prozesses, wenn die
     * Tabelle passt. `params` als Formeln über Treffer und Variablen; `wait` (Vorgabe wahr) ist in `foreach` verboten.
     * Wirkung `process.start` mit dem Schlüssel (wie Nr. 87); ein Kreis über Aufrufe ist abgelehnt.
     *
     * @param  array<string, mixed>  $block
     */
    private function call(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        foreach (array_diff(array_keys($block), ProcessFormat::CALL_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        $wait = $block['wait'] ?? true;

        if (! is_bool($wait)) {
            $this->error($at.'.wait', 'call_wait', []);
            $wait = true;
        }

        if ($wait && $this->inForeach) {
            $this->error($at.'.wait', 'call_wait_foreach', []);
        }

        if (isset($block['on_error']) && ! in_array($block['on_error'], ProcessFormat::CALL_ON_ERROR, true)) {
            $this->error($at.'.on_error', 'on_error', ['values' => implode(', ', ProcessFormat::CALL_ON_ERROR)]);
        }

        if (array_key_exists('as', $block)) {
            $name = $block['as'];

            if (! is_string($name) || preg_match(ProcessFormat::NAME_PATTERN, $name) !== 1 || $name === ProcessFormat::RECORD_VARIABLE) {
                $this->error($at.'.as', 'name', []);
            } elseif ($scope->hasVariable($name) || $scope->hasParam($name)) {
                $this->error($at.'.as', 'variable_duplicate', ['name' => $name]);
            } else {
                $scope->withTask($name, ProcessFormat::CALL_RESULT);
            }
        }

        $key = $block['process'] ?? null;
        $callee = ProcessDefinition::startTarget($this->appId, $key);
        $document = $callee?->currentVersion()?->document();

        if ($callee === null || $document === null) {
            $this->error($at.'.process', 'call_process', ['process' => is_scalar($key) ? (string) $key : '?']);

            return;
        }

        if ($callee->key === $this->processKey || $this->callsBack($document, [$callee->key => true])) {
            $this->error($at.'.process', 'call_cycle', ['process' => $callee->displayName()]);

            return;
        }

        $this->result->derive(ProcessFormat::START, $callee->key);
        $table = ProcessTriggers::table($document);

        if ($table === null && array_key_exists('record', $block)) {
            $this->error($at.'.record', 'call_record_manual', ['process' => $callee->displayName()]);
        } elseif ($table !== null && array_key_exists('record', $block)) {
            try {
                [$name] = $this->expressions->recordOf(is_string($block['record']) ? $block['record'] : '', $scope);

                if ($name !== $table) {
                    $this->error($at.'.record', 'call_record_table', ['process' => $callee->displayName(), 'table' => $table]);
                }
            } catch (FormulaException $e) {
                $this->error($at.'.record', 'invalid_value', ['message' => $e->getMessage()]);
            }
        } elseif ($table !== null && $hit?->name !== $table) {
            $this->error($at.'.record', 'call_record_required', ['process' => $callee->displayName(), 'table' => $table]);
        }

        $given = $block['params'] ?? [];

        if (! is_array($given) || ($given !== [] && array_is_list($given))) {
            $this->error($at.'.params', 'start_params', []);

            return;
        }

        $specs = collect((array) ($document['params'] ?? []))->filter(static fn (mixed $spec): bool => is_array($spec) && is_string($spec['name'] ?? null))->keyBy('name');

        foreach ($given as $name => $expression) {
            $spec = $specs->get($name);

            if ($spec === null) {
                $this->error("{$at}.params.{$name}", 'start_param_unknown', ['name' => (string) $name, 'process' => $callee->displayName()]);

                continue;
            }

            try {
                $this->expressions->param(is_string($expression) ? $expression : '', (string) ($spec['type'] ?? ''), $hit, $scope, $this->moment);
            } catch (FormulaException $e) {
                $this->error("{$at}.params.{$name}", 'invalid_value', ['message' => $e->getMessage()]);
            }
        }

        foreach ($specs as $name => $spec) {
            if (($spec['required'] ?? false) && ! isset($spec['default']) && ! array_key_exists($name, $given)) {
                $this->error($at.'.params', 'start_param_required', ['name' => (string) $name, 'process' => $callee->displayName()]);
            }
        }
    }

    /**
     * Ruft die Definition (über ihre aktuellen Versionen) diesen Prozess wieder auf?
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, true>  $seen
     */
    private function callsBack(array $document, array $seen): bool
    {
        foreach (ProcessFormat::callsOf((array) ($document['steps'] ?? [])) as $key) {
            if ($key === $this->processKey) {
                return true;
            }

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $next = ProcessDefinition::startTarget($this->appId, $key)?->currentVersion()?->document();

            if ($next !== null && $this->callsBack($next, $seen)) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<string, mixed>  $block */
    private function condition(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        try {
            $this->expressions->condition((string) ($block['condition'] ?? ''), $hit, $scope, $this->moment);
        } catch (FormulaException $e) {
            $this->error($at.'.condition', 'invalid_condition', ['message' => $e->getMessage()]);
        }

        foreach (['then', 'else'] as $branch) {
            $steps = $block[$branch] ?? ($branch === 'else' ? [] : null);

            if (! is_array($steps) || ! array_is_list($steps) || ($branch === 'then' && $steps === [])) {
                $this->error("{$at}.{$branch}", 'steps', []);

                continue;
            }

            $this->blocks($steps, "{$at}.{$branch}", $scope->fork(), $hit, false);
        }
    }

    /** @param  array<string, mixed>  $block */
    private function command(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $key = $block['command'] ?? null;

        if (! is_string($key) || ! in_array($key, $this->process ? ProcessFormat::PROCESS_COMMANDS : ProcessFormat::COMMANDS, true)) {
            $this->error($at.'.command', $this->known(is_string($key) ? $key : '') ? 'command_not_allowed' : 'command_unknown', ['command' => is_string($key) ? $key : '?']);

            return;
        }

        if ($key === 'notify') {
            $this->notify($block, $at, $scope, $hit);

            return;
        }

        if ($key === ProcessFormat::MAIL) {
            $this->mail($block, $at, $scope, $hit);

            return;
        }

        if ($key === ProcessFormat::TASK) {
            $this->task($block, $at, $scope, $hit);

            return;
        }

        if ($key === ProcessFormat::CREATE_EACH) {
            $this->createEach($block, $at, $scope, $hit);

            return;
        }

        if ($key === ProcessFormat::UPDATE_WHERE) {
            $this->updateWhere($block, $at, $scope, $hit);

            return;
        }

        if ($key === ProcessFormat::DOCUMENT) {
            $this->document($block, $at, $scope, $hit);

            return;
        }

        if ($key === ProcessFormat::REPORT_RUN) {
            $this->reportRun($block, $at, $scope);

            return;
        }

        if ($key === ProcessFormat::FILE_ATTACH || $key === ProcessFormat::FILE_DETACH) {
            $this->file($block, $at, $scope, $hit, $key);

            return;
        }

        if (in_array($key, ProcessFormat::WORK_COMMANDS, true)) {
            $this->work($block, $at, $scope, $hit, $key);

            return;
        }

        if (in_array($key, ProcessFormat::STRUCTURE_COMMANDS, true)) {
            $this->structure($block, $at, $scope, $hit, $key);

            return;
        }

        $explicit = $block['table'] ?? null;
        $table = $explicit === null && $key !== 'record.create' ? $hit : $this->ownTable($explicit, $at.'.table', true);

        if ($table === null) {
            if ($explicit === null) {
                $this->error($at.'.table', 'table_required', []);
            }

            return;
        }

        // Schlüssel des Datensatzes: „record“ (einfacher Wert, z. B. @rechnung); ohne Angabe im foreach der Treffer.
        $onHit = $hit !== null && $table->id === $hit->id && ! isset($block['record']);

        if ($key !== 'record.create' && ! $onHit) {
            try {
                $this->expressions->simple((string) ($block['record'] ?? ''), $hit, $scope);
            } catch (FormulaException $e) {
                $this->error($at.'.record', 'invalid_value', ['message' => $e->getMessage()]);
            }
        }

        if ($table->isExternal()) {
            $this->error($at.'.table', 'external_table', ['table' => $table->name]);
        }

        $this->result->derive($key, $table->name);

        if (in_array($key, ['record.create', 'record.update'], true)) {
            $this->values($block, $at, $table, $scope, $hit, $key === 'record.create');

            if ($onHit) {
                $this->markedFields = [...$this->markedFields, ...array_keys((array) ($block['values'] ?? []))];
            }
        } elseif (isset($block['values'])) {
            $this->error($at.'.values', 'unknown_key', ['key' => 'values']);
        }

        $this->deletesHits = $this->deletesHits || ($onHit && $key === 'record.delete');

        if (isset($block['as'])) {
            if (! is_string($block['as']) || preg_match(ProcessFormat::NAME_PATTERN, $block['as']) !== 1) {
                $this->error($at.'.as', 'name', []);
            } elseif ($this->process && $block['as'] === ProcessFormat::RECORD_VARIABLE && $hit !== null) {
                // `@record` ist der Datensatz des Prozesses (P3.2).
                $this->error($at.'.as', 'variable_duplicate', ['name' => '@'.$block['as']]);
            } else {
                $scope->withRecord($block['as'], $table, null);
            }
        }
    }

    /**
     * `record.create_each` (§8.3): nur je Treffer; Kind-Tabelle mit Verknüpfung auf die Treffer, Bedingung im Kontext
     * „Auswahl“, Werte der Zieltabelle im Kontext des Kinds, `then` am Kind. Wirkung: Lesen der Kinder (und der Tabellen
     * ihrer Bedingung), Anlegen in der Zieltabelle, Ändern der Kinder.
     *
     * @param  array<string, mixed>  $block
     */
    private function createEach(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        if ($hit === null) {
            $this->error($at, 'create_each_position', []);

            return;
        }

        $children = $this->ownTable($block['children'] ?? null, $at.'.children', false);
        $target = $this->ownTable($block['table'] ?? null, $at.'.table', true);

        if ($children === null || $target === null) {
            return;
        }

        if (ProcessFormat::childRelation($children, $hit, $block['via'] ?? null) === null) {
            $this->error($at.(isset($block['via']) ? '.via' : '.children'), 'children_relation', ['children' => $children->name, 'table' => $hit->name]);

            return;
        }

        $this->result->derive(ProcessFormat::READ, $children->name);
        $this->readSelection($children, $block['where'] ?? null, $at.'.where', $scope);
        $this->result->derive('record.create', $target->name);
        $this->values($block, $at, $target, $scope, $children, true);

        if (isset($block['then'])) {
            if ($children->isExternal()) {
                $this->error($at.'.children', 'external_table', ['table' => $children->name]);

                return;
            }

            $this->result->derive('record.update', $children->name);
            $this->values($block, $at, $children, $scope, $children, false, 'then');
            $this->markedFields = [...$this->markedFields, ...array_map('strval', array_keys((array) $block['then']))];
        }
    }

    /**
     * `record.update_where`: Tabelle der eigenen App, Bedingung im Kontext „Auswahl“ (Pflicht), feste Werte im Kontext
     * des Treffers. Wirkung: Ändern und Lesen der Tabelle, Lesen der Tabellen der Bedingung.
     *
     * @param  array<string, mixed>  $block
     */
    private function updateWhere(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $table = $this->ownTable($block['table'] ?? null, $at.'.table', true);

        if ($table === null) {
            return;
        }

        if (trim((string) ($block['where'] ?? '')) === '') {
            $this->error($at.'.where', 'where_required', []);
        } elseif ($this->recordKeyIn($table, (string) $block['where'])) {
            $this->error($at.'.where', 'record_key_update_where', []);
        } else {
            $this->readSelection($table, $block['where'], $at.'.where', $scope);
        }

        $this->result->derive('record.update', $table->name);
        $this->result->derive(ProcessFormat::READ, $table->name);
        $this->values($block, $at, $table, $scope, $hit, false);

        if ($this->selectTable !== null && $table->id === $this->selectTable->id) {
            $this->markedFields = [...$this->markedFields, ...array_map('strval', array_keys((array) ($block['values'] ?? [])))];
        }
    }

    /**
     * `document.generate` (§8.3): aktive Vorlage der App; Datensatz `record` oder der Treffer derselben Tabelle; Ablage
     * nur mit Dateifeld der Vorlage; Sammeldatei `collect` als PDF oder ZIP. Wirkung: document.generate auf der
     * Grundtabelle, mit Ablage auch record.update. Was die Vorlage sonst liest, prüft die Freigabe (ProcessApproval).
     *
     * @param  array<string, mixed>  $block
     */
    private function document(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $name = $block['template'] ?? null;
        $template = is_string($name) && $name !== ''
            ? DocumentTemplate::query()->where('app_id', $this->appId)->where('name', $name)->where('is_active', true)->first()
            : null;

        if ($template === null) {
            $this->error($at.'.template', 'unknown_template', ['template' => is_scalar($name) ? (string) $name : '?']);

            return;
        }

        $table = $this->lookup->byId($template->custom_table_id);

        if ($table === null || $table->app_id !== $this->appId || ! $table->is_active) {
            $this->error($at.'.template', 'unknown_template', ['template' => $template->name]);

            return;
        }

        $table->loadMissing('fields');

        if (isset($block['record'])) {
            try {
                $this->expressions->simple((string) $block['record'], $hit, $scope);
            } catch (FormulaException $e) {
                $this->error($at.'.record', 'invalid_value', ['message' => $e->getMessage()]);
            }
        } elseif ($hit === null || $hit->id !== $table->id) {
            $this->error($at.'.record', 'document_record', ['table' => $table->name]);
        }

        $store = $block['store'] ?? false;

        if (! is_bool($store)) {
            $this->error($at.'.store', 'document_store', []);
        } elseif ($store && $this->documents->storageField($template, $table) === null) {
            $this->error($at.'.store', 'document_no_field', ['template' => $template->name]);
        } elseif ($store && $table->isExternal()) {
            $this->error($at.'.store', 'external_table', ['table' => $table->name]);
        }

        if (isset($block['collect']) && $this->process) {
            $this->error($at.'.collect', 'process_collect', []);
        } elseif (isset($block['collect']) && ! in_array($block['collect'], ProcessFormat::COLLECT, true)) {
            $this->error($at.'.collect', 'document_collect', ['formats' => implode(', ', ProcessFormat::COLLECT)]);
        }

        $this->result->derive(ProcessFormat::DOCUMENT, $table->name);

        if ($store === true) {
            $this->result->derive('record.update', $table->name);
        }

        // Versand (B-142 P4.1, Nr. 91): an die Adresse der Vorlage; nicht in persönlichen Definitionen (Obergrenze nach
        // aussen 0, Nr. 51). Ein Vorschlag des Assistenten darf versenden (B-051 P6a.2b): Die Adresse pflegt die
        // Verwaltung in der Vorlage, die Person setzt bei der Freigabe die Höchstzahl E-Mails.
        $send = $block['send'] ?? false;

        if (! is_bool($send)) {
            $this->error($at.'.send', 'document_send', []);
        } elseif ($send && $this->personal && ! $this->proposal) {
            $this->error($at.'.send', 'personal_send', []);
        } elseif ($send && blank($template->email_to)) {
            $this->error($at.'.send', 'document_no_mail', ['template' => $template->name]);
        } elseif ($send) {
            $this->result->derive(ProcessFormat::DOCUMENT_SEND, $table->name);
        }
    }

    /**
     * `report.run` (B-142 P4.2, Nr. 92): eine Auswertung der App über ihren Schlüssel; in Definitionen für alle nur eine
     * geteilte (die Besitzerin einer privaten könnte nach der Freigabe ändern, was der Lauf liest). Mit `as` steht das
     * Ergebnis als `@name.count` und `@name.file` bereit und lässt sich an `mail` und `file.attach` hängen.
     *
     * @param  array<string, mixed>  $block
     */
    private function reportRun(array $block, string $at, ProcessScope $scope): void
    {
        foreach (array_diff(array_keys($block), ProcessFormat::REPORT_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        $key = $block['report'] ?? null;
        $report = is_string($key) && $key !== '' ? Report::query()->keyed($key)->where('app_id', $this->appId)->first() : null;

        if ($report === null) {
            $this->error($at.'.report', 'unknown_report', ['report' => is_scalar($key) ? (string) $key : '?']);
        } elseif (! $this->personal && ! $report->is_shared) {
            $this->error($at.'.report', 'report_not_shared', ['report' => $report->name]);
        } else {
            $this->result->derive(ProcessFormat::REPORT_RUN, $report->uuid);
        }

        if (isset($block['format']) && ! in_array($block['format'], ReportRun::FORMATS, true)) {
            $this->error($at.'.format', 'report_format', ['formats' => implode(', ', ReportRun::FORMATS)]);
        }

        if (isset($block['as'])) {
            if (! is_string($block['as']) || preg_match(ProcessFormat::NAME_PATTERN, $block['as']) !== 1) {
                $this->error($at.'.as', 'name', []);
            } elseif ($scope->hasVariable($block['as']) || $block['as'] === ProcessFormat::RECORD_VARIABLE) {
                $this->error($at.'.as', 'variable_duplicate', ['name' => '@'.$block['as']]);
            } else {
                $scope->withReport($block['as']);
            }
        }
    }

    /**
     * Strukturbefehle (B-142 P4.4, Nr. 94): Auswertungen und Menüeinträge der App. Für alle (deklarierte Wirkung) nur
     * geteilte Auswertungen; persönlich bzw. als Vorschlag des Assistenten (Modus Daten, Nr. 51) nur `report.*` ohne
     * Teilen und keine Menüs. Vorhandene Objekte nennt die Definition mit festem Schlüssel; nur `menu.create` darf mit
     * `report: "@name"` auf eine Auswertung zeigen, die ein `report.create` davor anlegt.
     *
     * @param  array<string, mixed>  $block
     */
    private function structure(array $block, string $at, ProcessScope $scope, ?CustomTable $hit, string $key): void
    {
        $keys = match ($key) {
            ProcessFormat::REPORT_CREATE => ProcessFormat::REPORT_CREATE_KEYS,
            ProcessFormat::REPORT_UPDATE => ProcessFormat::REPORT_UPDATE_KEYS,
            ProcessFormat::REPORT_DELETE => ProcessFormat::REPORT_DELETE_KEYS,
            ProcessFormat::MENU_CREATE => ProcessFormat::MENU_CREATE_KEYS,
            default => ProcessFormat::MENU_UPDATE_KEYS,
        };

        foreach (array_diff(array_keys($block), $keys) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        if ($this->personal && ! in_array($key, ProcessFormat::PERSONAL_STRUCTURE, true)) {
            $this->error($at.'.command', 'structure_personal', ['command' => $key]);

            return;
        }

        if (isset($block['shared'])) {
            if (! is_bool($block['shared'])) {
                $this->error($at.'.shared', 'structure_bool', ['key' => 'shared']);
            } elseif ($this->personal && $block['shared']) {
                $this->error($at.'.shared', 'structure_personal_share', []);
            } elseif (! $this->personal && ! $block['shared']) {
                $this->error($at.'.shared', 'structure_must_share', []);
            }
        }

        if (in_array($key, [ProcessFormat::REPORT_CREATE, ProcessFormat::REPORT_UPDATE], true)) {
            $this->texts($block, 'name', $key === ProcessFormat::REPORT_CREATE, $at, $scope, $hit, false);

            if (isset($block['description']) && ! is_string($block['description'])) {
                $this->error($at.'.description', 'text', []);
            }
        }

        match ($key) {
            ProcessFormat::REPORT_CREATE => $this->reportCreate($block, $at, $scope),
            ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE => $this->reportExisting($block, $at, $key),
            ProcessFormat::MENU_CREATE => $this->menuCreate($block, $at, $scope, $hit),
            default => $this->menuUpdate($block, $at, $scope, $hit),
        };
    }

    /** @param  array<string, mixed>  $block */
    private function reportCreate(array $block, string $at, ProcessScope $scope): void
    {
        if (isset($block['from']) === isset($block['definition'])) {
            $this->error($at, 'report_source', []);

            return;
        }

        $definition = null;

        if (isset($block['from'])) {
            $source = is_string($block['from']) ? Report::query()->keyed($block['from'])->where('app_id', $this->appId)->first() : null;

            if ($source === null) {
                $this->error($at.'.from', 'unknown_report', ['report' => is_scalar($block['from']) ? (string) $block['from'] : '?']);
            } else {
                $definition = (array) $source->definition;
            }
        } elseif (! is_array($block['definition']) || array_is_list($block['definition'])) {
            $this->error($at.'.definition', 'report_definition', ['message' => '']);
        } else {
            $definition = $block['definition'];
        }

        if ($definition !== null) {
            $base = CustomTable::query()->find((int) ($definition['base'] ?? 0));

            if ($base === null || $base->app_id !== $this->appId) {
                $this->error($at.(isset($block['from']) ? '.from' : '.definition'), 'report_other_app', []);
            } else {
                try {
                    app(ReportStore::class)->check($definition, null, true);
                    $this->result->derive(ProcessFormat::REPORT_CREATE, $base->name);
                } catch (InvalidReportException $e) {
                    $this->error($at.'.definition', 'report_definition', ['message' => implode(' ', $e->errors)]);
                }
            }
        }

        $this->structureVariable($block, $at, $scope, ProcessFormat::REPORT_CREATED_RESULT, true);
    }

    /** `report.update` und `report.delete`: Auswertung der App mit festem Schlüssel. */
    private function reportExisting(array $block, string $at, string $key): void
    {
        $uuid = $block['report'] ?? null;
        $report = is_string($uuid) && $uuid !== '' && ! str_starts_with($uuid, '@') ? Report::query()->keyed($uuid)->where('app_id', $this->appId)->first() : null;

        if ($report === null) {
            $this->error($at.'.report', is_string($uuid) && str_starts_with($uuid, '@') ? 'structure_fixed_key' : 'unknown_report', ['report' => is_scalar($uuid) ? (string) $uuid : '?', 'key' => is_scalar($uuid) ? (string) $uuid : '?']);

            return;
        }

        if (! $this->personal && $key === ProcessFormat::REPORT_UPDATE && ! $report->is_shared && ! isset($block['shared'])) {
            $this->error($at.'.report', 'report_not_shared', ['report' => $report->name]);
        }

        if ($key === ProcessFormat::REPORT_UPDATE && isset($block['definition'])) {
            $base = is_array($block['definition']) ? CustomTable::query()->find((int) ($block['definition']['base'] ?? 0)) : null;

            if ($base === null || $base->app_id !== $this->appId) {
                $this->error($at.'.definition', 'report_other_app', []);
            } else {
                try {
                    app(ReportStore::class)->check((array) $block['definition'], null, true);
                } catch (InvalidReportException $e) {
                    $this->error($at.'.definition', 'report_definition', ['message' => implode(' ', $e->errors)]);
                }
            }
        }

        $this->result->derive($key, $report->uuid);
    }

    /** @param  array<string, mixed>  $block */
    private function menuCreate(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $this->texts($block, 'label', true, $at, $scope, $hit);
        $this->menuPlacement($block, $at, true);

        if (isset($block['report'], $block['table'])) {
            $this->error($at, 'menu_target', []);
        } elseif (isset($block['report'])) {
            $target = $block['report'];

            if (is_string($target) && str_starts_with($target, '@')) {
                if (! in_array(substr($target, 1), $this->createdReports, true)) {
                    $this->error($at.'.report', 'menu_report_variable', ['name' => $target]);
                }
            } elseif (! is_string($target) || Report::query()->keyed($target)->where('app_id', $this->appId)->doesntExist()) {
                $this->error($at.'.report', 'unknown_report', ['report' => is_scalar($target) ? (string) $target : '?']);
            }
        } elseif (isset($block['table'])) {
            $this->ownTable($block['table'], $at.'.table', false);
        }

        $this->result->derive(ProcessFormat::MENU_CREATE, null);
        $this->structureVariable($block, $at, $scope, ProcessFormat::MENU_CREATED_RESULT, false);
    }

    /** @param  array<string, mixed>  $block */
    private function menuUpdate(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $uuid = $block['menu'] ?? null;
        $menu = is_string($uuid) && $uuid !== '' ? Menu::query()->keyed($uuid)->where('app_id', $this->appId)->first() : null;

        if ($menu === null) {
            $this->error($at.'.menu', is_string($uuid) && str_starts_with($uuid, '@') ? 'structure_fixed_key' : 'unknown_menu', ['menu' => is_scalar($uuid) ? (string) $uuid : '?', 'key' => is_scalar($uuid) ? (string) $uuid : '?']);
        } else {
            $this->result->derive(ProcessFormat::MENU_UPDATE, $menu->uuid);
        }

        if (isset($block['label'])) {
            $this->texts($block, 'label', true, $at, $scope, $hit);
        }

        $this->menuPlacement($block, $at, false);
    }

    /** Gruppe, Symbol und Position eines Menüeintrags. */
    private function menuPlacement(array $block, string $at, bool $create): void
    {
        if (isset($block['parent'])) {
            $parent = is_string($block['parent']) ? Menu::query()->keyed($block['parent'])->where('app_id', $this->appId)->whereNull('route')->whereNull('url')->first() : null;

            if ($parent === null) {
                $this->error($at.'.parent', 'menu_parent', ['menu' => is_scalar($block['parent']) ? (string) $block['parent'] : '?']);
            }
        } elseif ($create && Menu::query()->where('app_id', $this->appId)->where('system_key', SystemMenus::REPORTS)->doesntExist()) {
            $this->error($at.'.parent', 'menu_no_reports_group', []);
        }

        if (isset($block['icon']) && ! is_string($block['icon'])) {
            $this->error($at.'.icon', 'text', []);
        }

        if (isset($block['position']) && (! is_int($block['position']) || $block['position'] < 1)) {
            $this->error($at.'.position', 'menu_position', []);
        }
    }

    /**
     * `as` eines Strukturbefehls: Ergebnis wie das einer Aufgabe (`@name.report`, `@name.title` bzw. `@name.menu`).
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, string>  $types
     */
    private function structureVariable(array $block, string $at, ProcessScope $scope, array $types, bool $report): void
    {
        if (! isset($block['as'])) {
            return;
        }

        if (! is_string($block['as']) || preg_match(ProcessFormat::NAME_PATTERN, $block['as']) !== 1) {
            $this->error($at.'.as', 'name', []);
        } elseif ($scope->hasVariable($block['as']) || $block['as'] === ProcessFormat::RECORD_VARIABLE) {
            $this->error($at.'.as', 'variable_duplicate', ['name' => '@'.$block['as']]);
        } else {
            $scope->withTask($block['as'], $types);

            if ($report) {
                $this->createdReports[] = $block['as'];
            }
        }
    }

    /**
     * `file.attach` und `file.detach` (B-142 P4.2, Nr. 92): Ziel wie `record.update` (Tabelle der eigenen App, ohne Angabe
     * der Treffer, Datensatz als einfacher Wert), dazu ein aktives Dateifeld. `file.attach` braucht genau eine Quelle:
     * `report` (Variable aus `report.run`) oder `from` (Dateifeld eines Datensatzes der App; Wirkung: Lesen der Tabelle).
     *
     * @param  array<string, mixed>  $block
     */
    private function file(array $block, string $at, ProcessScope $scope, ?CustomTable $hit, string $key): void
    {
        $attach = $key === ProcessFormat::FILE_ATTACH;

        foreach (array_diff(array_keys($block), $attach ? ProcessFormat::FILE_ATTACH_KEYS : ProcessFormat::FILE_DETACH_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        $table = $this->fileTarget($block, $at, $scope, $hit, true);

        if ($table !== null) {
            $this->result->derive($key, $table->name);
        }

        if (! $attach) {
            if (isset($block['name']) && ! is_string($block['name'])) {
                $this->error($at.'.name', 'text', []);
            }

            return;
        }

        if (isset($block['replace']) && ! is_bool($block['replace'])) {
            $this->error($at.'.replace', 'file_replace', []);
        }

        if (isset($block['report']) === isset($block['from'])) {
            $this->error($at, 'file_source', []);

            return;
        }

        if (isset($block['report'])) {
            $name = is_string($block['report']) ? ltrim($block['report'], '@') : '';

            if (! is_string($block['report']) || ! str_starts_with($block['report'], '@') || ! $scope->isReport($name)) {
                $this->error($at.'.report', 'report_variable', ['name' => is_scalar($block['report']) ? (string) $block['report'] : '?']);
            }

            return;
        }

        $from = $block['from'];

        if (! is_array($from) || array_diff(array_keys($from), ProcessFormat::FILE_FROM_KEYS) !== [] || ! isset($from['table'], $from['record'])) {
            $this->error($at.'.from', 'file_from', []);

            return;
        }

        $source = $this->fileTarget($from, $at.'.from', $scope, $hit, false);

        if ($source !== null) {
            $this->result->derive(ProcessFormat::READ, $source->name);
        }

        if (isset($from['name']) && ! is_string($from['name'])) {
            $this->error($at.'.from.name', 'text', []);
        }
    }

    /**
     * Arbeiten starten (B-142 P4.3, Nr. 93): `export.start` (Tabelle der App mit freigegebenem Export, Bedingung im
     * Kontext „Auswahl“, Felder, Format), `import.start` (Tabelle der App mit freigegebenem Import, Quelle ein Dateifeld
     * wie `file.attach` mit `from`) und `work.start` (startbare Art, Parameter als Formeln nach ihrem Schema). Dazu für
     * alle `wait` (nur, wo die Instanz warten kann), `as` und `on_error`.
     *
     * @param  array<string, mixed>  $block
     */
    private function work(array $block, string $at, ProcessScope $scope, ?CustomTable $hit, string $key): void
    {
        $keys = match ($key) {
            ProcessFormat::EXPORT_START => ProcessFormat::EXPORT_KEYS,
            ProcessFormat::IMPORT_START => ProcessFormat::IMPORT_KEYS,
            default => ProcessFormat::WORK_KEYS,
        };

        foreach (array_diff(array_keys($block), $keys) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        match ($key) {
            ProcessFormat::EXPORT_START => $this->exportStart($block, $at, $scope),
            ProcessFormat::IMPORT_START => $this->importStart($block, $at, $scope, $hit),
            default => $this->workStart($block, $at, $scope, $hit),
        };

        if (isset($block['wait'])) {
            if (! is_bool($block['wait'])) {
                $this->error($at.'.wait', 'work_wait_bool', []);
            } elseif ($block['wait'] && ! $this->mayWait) {
                $this->error($at.'.wait', $this->process ? 'work_wait_foreach' : 'work_wait_position', []);
            }
        }

        if (isset($block['on_error']) && ! in_array($block['on_error'], ProcessFormat::WORK_ON_ERROR, true)) {
            $this->error($at.'.on_error', 'work_on_error', ['values' => implode(', ', ProcessFormat::WORK_ON_ERROR)]);
        }

        if (isset($block['as'])) {
            if (! is_string($block['as']) || preg_match(ProcessFormat::NAME_PATTERN, $block['as']) !== 1) {
                $this->error($at.'.as', 'name', []);
            } elseif ($scope->hasVariable($block['as']) || $block['as'] === ProcessFormat::RECORD_VARIABLE) {
                $this->error($at.'.as', 'variable_duplicate', ['name' => '@'.$block['as']]);
            } else {
                $scope->withWork($block['as'], [], $key === ProcessFormat::EXPORT_START);
            }
        }
    }

    /** @param  array<string, mixed>  $block */
    private function exportStart(array $block, string $at, ProcessScope $scope): void
    {
        $table = $this->ownTable($block['table'] ?? null, $at.'.table', false);

        if ($table === null) {
            return;
        }

        if (! $table->export_enabled) {
            $this->error($at.'.table', 'export_disabled', ['table' => $table->name]);
        }

        $this->result->derive(ProcessFormat::EXPORT_START, $table->name);

        // Felder der Bedingung lesen, was die Bedingung braucht (wie bei einer Auswahl).
        if (isset($block['where']) && ! is_string($block['where'])) {
            $this->error($at.'.where', 'invalid_selection', ['message' => '–']);
        } else {
            $this->readSelection($table, $block['where'] ?? '', $at.'.where', $scope);
        }

        if (isset($block['fields'])) {
            if (! is_array($block['fields']) || ! array_is_list($block['fields']) || $block['fields'] === []) {
                $this->error($at.'.fields', 'export_fields', []);
            } else {
                foreach ($block['fields'] as $i => $name) {
                    if (! is_string($name) || $this->field($table, $name, "{$at}.fields[{$i}]") === null) {
                        $this->error("{$at}.fields[{$i}]", 'unknown_field', ['field' => is_scalar($name) ? (string) $name : '?', 'table' => $table->name]);
                    }
                }
            }
        }

        $formats = array_column(ExportFormat::cases(), 'value');

        if (isset($block['format']) && ! in_array($block['format'], $formats, true)) {
            $this->error($at.'.format', 'report_format', ['formats' => implode(', ', $formats)]);
        }
    }

    /** @param  array<string, mixed>  $block */
    private function importStart(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $table = $this->ownTable($block['table'] ?? null, $at.'.table', true);

        if ($table !== null) {
            if (! $table->import_enabled || $table->isExternal()) {
                $this->error($at.'.table', 'import_disabled', ['table' => $table->name]);
            }

            $this->result->derive(ProcessFormat::IMPORT_START, $table->name);
        }

        $from = $block['from'] ?? null;

        if (! is_array($from) || array_diff(array_keys($from), ProcessFormat::FILE_FROM_KEYS) !== [] || ! isset($from['table'], $from['record'])) {
            $this->error($at.'.from', 'file_from', []);

            return;
        }

        $source = $this->fileTarget($from, $at.'.from', $scope, $hit, false);

        if ($source !== null) {
            $this->result->derive(ProcessFormat::READ, $source->name);
        }

        if (isset($from['name']) && ! is_string($from['name'])) {
            $this->error($at.'.from.name', 'text', []);
        }
    }

    /** @param  array<string, mixed>  $block */
    private function workStart(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $key = $block['type'] ?? null;
        $type = is_string($key) ? (app(WorkRegistry::class)->startable()[$key] ?? null) : null;

        if (! $type instanceof DescribesParameters) {
            $this->error($at.'.type', 'work_type', ['type' => is_scalar($key) ? (string) $key : '?']);

            return;
        }

        $this->result->derive(ProcessFormat::WORK_START, (string) $key);

        // Im Vorschlag nur Arten, die nur lesen (B-051 P6a.2b, F3): Die Rücknahme nimmt Arbeiten nicht zurück, und was
        // eine Art ohne Angabe tut, sieht SAFT nicht.
        if ($this->proposal && WorkStart::effectOf($type) !== 'read') {
            $this->error($at.'.type', 'proposal_work_effect', ['type' => (string) $key]);
        }

        $params = $block['params'] ?? [];

        if (! is_array($params) || ($params !== [] && array_is_list($params))) {
            $this->error($at.'.params', 'work_params', []);

            return;
        }

        $specs = array_column(WorkParams::specs($type), null, 'name');
        $properties = (array) ($type->parameterSchema()['properties'] ?? []);
        $schemas = app(SchemaValidator::class);

        foreach ($specs as $name => $spec) {
            if ($spec['required'] && ! array_key_exists('default', $spec) && ! array_key_exists($name, $params)) {
                $this->error("{$at}.params.{$name}", 'work_param_required', ['param' => $spec['label']]);
            }
        }

        foreach ($params as $name => $formula) {
            $spec = $specs[$name] ?? null;

            if ($spec === null) {
                $this->error("{$at}.params.{$name}", 'work_param_unknown', ['param' => (string) $name]);

                continue;
            }

            if (! is_string($formula) || trim($formula) === '') {
                $this->error("{$at}.params.{$name}", 'work_param_empty', ['param' => $spec['label']]);

                continue;
            }

            try {
                $this->expressions->param($formula, $spec['type'], $hit, $scope, $this->moment);
            } catch (FormulaException $e) {
                $this->error("{$at}.params.{$name}", 'invalid_value', ['message' => $e->getMessage()]);

                continue;
            }

            // Feste Werte gleich gegen das Schema prüfen (Auswahl, Grenzen, Datum); was erst der Lauf kennt, nicht.
            $literal = app(WorkParams::class)->literals(['params' => [$name => $formula]], $type);

            if (array_key_exists($name, $literal)) {
                foreach ($schemas->validate((array) $properties[$name], $literal[$name], $name) as $message) {
                    $this->error("{$at}.params.{$name}", 'invalid_value', ['message' => $message]);
                }
            }
        }
    }

    /**
     * Tabelle, Datensatz und Dateifeld eines Blocks `file.*` bzw. seiner Quelle `from`.
     *
     * @param  array<string, mixed>  $block
     */
    private function fileTarget(array $block, string $at, ProcessScope $scope, ?CustomTable $hit, bool $write): ?CustomTable
    {
        $explicit = $block['table'] ?? null;
        $table = $explicit === null ? $hit : $this->ownTable($explicit, $at.'.table', $write);

        if ($table === null) {
            if ($explicit === null) {
                $this->error($at.'.table', 'table_required', []);
            }

            return null;
        }

        // Ohne `record` im foreach der Treffer; sonst ein einfacher Wert (z. B. @rechnung).
        if ($hit === null || $table->id !== $hit->id || isset($block['record'])) {
            try {
                $this->expressions->simple((string) ($block['record'] ?? ''), $hit, $scope);
            } catch (FormulaException $e) {
                $this->error($at.'.record', 'invalid_value', ['message' => $e->getMessage()]);
            }
        }

        $name = $block['field'] ?? null;
        $field = is_string($name) ? $this->field($table, $name, $at.'.field') : null;

        if ($field === null || $field->type !== FieldType::File) {
            $this->error($at.'.field', 'not_a_file_field', ['field' => is_scalar($name) ? (string) $name : '?', 'table' => $table->name]);
        }

        return $table;
    }

    /** `id = param(x)` gibt es nur in Auswahlen, die SAFT selbst prüft (B-229), nicht in record.update_where. */
    private function recordKeyIn(CustomTable $table, string $where): bool
    {
        try {
            return $this->expressions->comparesRecordKey($table->loadMissing('fields'), $where);
        } catch (FormulaException) {
            return false;
        }
    }

    /** Bedingung im Kontext „Auswahl“ auf $table prüfen und das Lesen ihrer Tabellen ableiten (leer = keine). */
    private function readSelection(CustomTable $table, mixed $where, string $path, ProcessScope $scope): void
    {
        $where = trim(is_string($where) ? $where : '');

        if ($where === '') {
            return;
        }

        try {
            $selection = $this->expressions->selection($table, $where, $scope, $this->moment);

            foreach ($this->selections->readTables($selection) as $other) {
                if ($other->app_id !== $this->appId) {
                    $this->error($path, 'foreign_table', ['table' => $other->name]);
                }

                $this->result->derive(ProcessFormat::READ, $other->name);
            }
        } catch (FormulaException $e) {
            $this->error($path, 'invalid_selection', ['message' => $e->getMessage()]);
        }
    }

    /** @param  array<string, mixed>  $block */
    private function values(array $block, string $at, CustomTable $table, ProcessScope $scope, ?CustomTable $hit, bool $creating, string $key = 'values'): void
    {
        $values = $block[$key] ?? null;
        $at .= '.'.$key;

        if (! is_array($values) || ($values === [] && ! $creating) || array_is_list($values) && $values !== []) {
            $this->error($at, 'values', []);

            return;
        }

        $writable = collect($this->checker->fields($table))->keyBy('name');

        foreach ($values as $name => $expression) {
            $field = $writable->get($name);

            if (! $field instanceof CustomField) {
                $this->error("{$at}.{$name}", 'field_not_writable', ['field' => $name, 'table' => $table->name]);

                continue;
            }

            $this->references()->name($at, $table, (string) $name, key: true);

            try {
                $this->expressions->value((string) $expression, $field, $hit, $scope, $this->moment);
            } catch (FormulaException $e) {
                $this->error("{$at}.{$name}", 'invalid_value', ['message' => $e->getMessage()]);
            }
        }

        if ($creating) {
            foreach ($writable as $field) {
                if ($field->is_required && ! array_key_exists($field->name, $values) && ! $this->checker->hasDefault($table, $field)) {
                    $this->error($at, 'required_field', ['field' => $field->name]);
                }
            }
        }
    }

    /** @param  array<string, mixed>  $block */
    private function notify(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        $this->result->derive('notify', null);
        $this->addressed($block, $at, $scope, $hit, 'notify_to', 'personal_notify');
    }

    /**
     * Befehl `mail` (B-142 P4.1, Nr. 91): Empfänger wie `notify` und Adressen (`to.address`, Text mit Platzhaltern),
     * Betreff (Pflicht), Text und Antwortadresse mit Platzhaltern. In persönlichen Definitionen nur an die Eigentümerin
     * (Obergrenze nach aussen 0, Nr. 51), in Vorschlägen des Assistenten gar nicht (P6a.2).
     *
     * @param  array<string, mixed>  $block
     */
    private function mail(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        foreach (array_diff(array_keys($block), ProcessFormat::MAIL_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        $this->result->derive(ProcessFormat::MAIL, null);
        $to = $block['to'] ?? null;

        if ($this->proposal) {
            $this->proposalMail($block, $at);
        }

        if (! is_array($to) || $to === [] || array_diff(array_keys($to), ProcessFormat::MAIL_TO) !== []) {
            $this->error($at.'.to', 'mail_to', []);
        } elseif ($this->personal && ! $this->proposal && $to !== ['starter' => true]) {
            $this->error($at.'.to', 'personal_mail', []);
        } else {
            $this->fixedRecipients($to, $at, $hit);
            $this->references()->people($at, $block, $hit);
            if (isset($to['role']) && ! Role::query()->where('name', $to['role'])->where(fn ($q) => $q->where('app_id', $this->appId)->orWhereNull('app_id'))->exists()) {
                $this->error($at.'.to.role', 'unknown_role', ['role' => (string) $to['role']]);
            }

            if (isset($to['user'])) {
                try {
                    $this->expressions->simple((string) $to['user'], $hit, $scope);
                } catch (FormulaException $e) {
                    $this->error($at.'.to.user', 'invalid_value', ['message' => $e->getMessage()]);
                }
            }

            if (array_key_exists('address', $to)) {
                $this->texts(['address' => $to['address']], 'address', true, $at.'.to', $scope, $hit, false);
            }
        }

        $this->texts($block, 'subject', true, $at, $scope, $hit);
        $this->texts($block, 'text', false, $at, $scope, $hit);

        if (array_key_exists('reply_to', $block)) {
            $this->texts($block, 'reply_to', true, $at, $scope, $hit, false);
        }

        // Anhänge (B-142 P4.2, Nr. 92): Ergebnisse von Auswertungen davor, als @name.
        if (array_key_exists('attach', $block)) {
            $attach = $block['attach'];

            if (! is_array($attach) || ! array_is_list($attach) || $attach === []) {
                $this->error($at.'.attach', 'mail_attach', []);
            } else {
                foreach ($attach as $i => $name) {
                    if (! is_string($name) || ! str_starts_with($name, '@') || ! $scope->isReport(substr($name, 1))) {
                        $this->error("{$at}.attach[{$i}]", 'report_variable', ['name' => is_scalar($name) ? (string) $name : '?']);
                    }
                }
            }
        }
    }

    /**
     * `mail` in einem Vorschlag des Assistenten (B-051 P6a.2b, F1): an die Person selbst, an Personen aus einem Feld und an
     * Adressen nur aus Feldern. Eine Adresse oder Person, die das Modell selbst schreibt, könnte aus fremdem Text stammen
     * (Frage 33); eine Adresse aus einem Feld stammt aus den Daten der App. Keine Rolle, keine Antwortadresse. Anhänge
     * (Auswertungen mit Daten vieler Datensätze) nur an die Person selbst.
     *
     * @param  array<string, mixed>  $block
     */
    private function proposalMail(array $block, string $at): void
    {
        $to = is_array($block['to'] ?? null) ? $block['to'] : [];

        if (array_key_exists('role', $to)) {
            $this->error($at.'.to.role', 'proposal_mail_role', []);
        }

        // Fest gewählte Personen wählt nur die Person im Formular (B-262).
        if (array_key_exists(FixedRecipients::KEY, $to)) {
            $this->error($at.'.to.users', $this->once ? 'proposal_mail_users' : 'users_assistant', []);
        }

        if (array_key_exists('user', $to) && (! is_string($to['user']) || preg_match(self::FIELD_PATH, $to['user']) !== 1)) {
            $this->error($at.'.to.user', 'proposal_mail_field', []);
        }

        if (array_key_exists('address', $to)) {
            $rest = is_string($to['address']) ? (string) preg_replace_callback('/\{\{(.*?)\}\}/', static fn (array $m): string => preg_match(self::FIELD_PATH, $m[1]) === 1 ? '' : 'x', $to['address']) : 'x';

            if (! is_string($to['address']) || ! str_contains($to['address'], '{{') || trim($rest, " ,;\t\n") !== '') {
                $this->error($at.'.to.address', 'proposal_mail_field', []);
            }
        }

        if (array_key_exists('reply_to', $block)) {
            $this->error($at.'.reply_to', 'proposal_mail_reply_to', []);
        }

        if (array_key_exists('attach', $block) && $to !== ['starter' => true]) {
            $this->error($at.'.attach', 'proposal_mail_attach', []);
        }
    }

    /**
     * Text mit Platzhaltern, auf Wunsch je Sprache.
     *
     * @param  array<string, mixed>  $block
     */
    private function texts(array $block, string $key, bool $required, string $at, ProcessScope $scope, ?CustomTable $hit, bool $translatable = true): void
    {
        $text = $block[$key] ?? null;

        if ($text === null && ! $required) {
            return;
        }

        $texts = is_string($text) && trim($text) !== '' ? [$text] : ($translatable && is_array($text) && $text !== [] && ! array_is_list($text) ? $text : null);

        if ($texts === null) {
            $this->error("{$at}.{$key}", 'text', []);

            return;
        }

        foreach ($texts as $locale => $one) {
            try {
                $this->expressions->interpolate((string) $one, $hit, $scope);
            } catch (FormulaException $e) {
                $this->error("{$at}.{$key}".(is_string($locale) ? ".{$locale}" : ''), 'invalid_value', ['message' => $e->getMessage()]);
            }
        }
    }

    /**
     * Haltepunkte (PROCESSES.md §6.5, B-142 P4.1, Nr. 91): ein heikler Befehl (CommandRisk) in einem Prozess, dem auf
     * seinem Weg keine Freigabe durch einen Menschen (`human` der Art `approve`) vorausgeht, bekommt eine Warnung.
     * Ausgenommen ist, was ein von Hand gestarteter Prozess vor seinem ersten Wartepunkt tut: Das hat die Person mit dem
     * Start selbst ausgelöst. Eine Freigabe in einem Zweig gilt nur in diesem Zweig. SAFT fügt nichts selbst ein.
     *
     * @param  list<mixed>  $blocks
     * @return array{0: bool, 1: bool} freigegeben, gewartet
     */
    private function holdPoints(array $blocks, string $path, bool $approved, bool $waited, bool $manual): array
    {
        foreach ($blocks as $i => $block) {
            if (! is_array($block)) {
                continue;
            }

            $at = "{$path}[{$i}]";
            $type = $block['block'] ?? null;

            if ($type === ProcessFormat::COMMAND && is_string($block['command'] ?? null) && $this->heldCommand($block['command'], $block)
                && ! $approved && ! ($manual && ! $waited)) {
                // In einem Vorschlag Pflicht (B-051 P6a.2a, PROCESSES.md §6.5): Nach einem Wartepunkt hat die Person den
                // Schritt nicht mehr vor Augen; das Häkchen der Freigabe deckt nur, was gleich geschieht.
                if ($this->proposal) {
                    $this->error($at, 'proposal_hold_point', ['command' => $block['command']]);
                } else {
                    $this->result->warning($at, 'processes.hold_point', __('processes.validation.hold_point', ['command' => $block['command']]));
                }
            }

            foreach (ProcessFormat::NESTED as $key) {
                if (is_array($block[$key] ?? null) && array_is_list($block[$key])) {
                    $this->holdPoints($block[$key], "{$at}.{$key}", $approved, $waited || $type === ProcessFormat::HUMAN, $manual);
                }
            }

            if ($type === ProcessFormat::HUMAN) {
                $waited = true;
                $approved = $approved || ($block['kind'] ?? null) === 'approve';
            } elseif ($type === ProcessFormat::WAIT || ($type === ProcessFormat::CALL && ($block['wait'] ?? false) === true)) {
                $waited = true;
            }
        }

        return [$approved, $waited];
    }

    /**
     * Braucht der Befehl einen Haltepunkt? Heikel nach CommandRisk; in einem Vorschlag dazu die Befehle, deren Schritte
     * die Person bei der Freigabe einzeln bestätigt (ProcessService::RISKY, Nr. 65).
     *
     * @param  array<string, mixed>  $block
     */
    private function heldCommand(string $command, array $block): bool
    {
        return $this->risk->sensitive($command, $block) || ($this->proposal && in_array($command, ProcessService::RISKY, true));
    }

    /**
     * Was ein Vorschlag des Assistenten nicht enthält (Nr. 65): Zeitplan, deklarierte Wirkung und Grenzen (die setzt SAFT
     * bei der Freigabe); Parameter nur der Art „Datensatz“ aus einer Auswahlkarte (P6a.1b, Nr. 53).
     *
     * @param  array<string, mixed>  $document
     */
    private function proposalKeys(array $document): void
    {
        foreach (['schedule', 'effect', 'limits'] as $key) {
            if (array_key_exists($key, $document)) {
                $this->error($key, 'proposal_key', ['key' => $key]);
            }
        }

        foreach (is_array($document['params'] ?? null) ? $document['params'] : [] as $i => $param) {
            if (! $this->once && is_array($param) && ($param['type'] ?? null) !== ProcessFormat::RECORD_PARAM) {
                $this->error("params[{$i}].type", 'proposal_param', []);
            }
        }
    }

    /**
     * Haltepunkt eines Laufs (Nr. 91): Die Vorschau ist der Haltepunkt. Ohne Block `preview` oder mit Zeitplan ohne
     * Bestätigung (`schedule.preview: skip`) gehen heikle Befehle ohne Blick der Person hinaus: Warnung.
     *
     * @param  array<string, mixed>  $document
     */
    private function runHoldPoint(array $document): void
    {
        $steps = (array) ($document['steps'] ?? []);
        $unattended = ! $this->previewSeen || (((array) ($document['schedule'] ?? []))['preview'] ?? null) === ProcessFormat::PREVIEW_SKIP;

        if (! $unattended) {
            return;
        }

        foreach ([ProcessFormat::MAIL, ProcessFormat::DOCUMENT, ProcessFormat::WORK_START] as $command) {
            foreach (ProcessFormat::blocksOf($steps, $command) as $block) {
                if ($this->risk->sensitive($command, $block)) {
                    $this->result->warning('steps', 'processes.hold_point_run', __('processes.validation.hold_point_run'));

                    return;
                }
            }
        }
    }

    /**
     * Befehl `task.create` (B-142 P3.3, Frage 26): To-do in „Meine Aufgaben“, ohne zu warten; Empfänger und Texte wie
     * `notify`, dazu eine Frist (`timeout`, nur Anzeige und Erinnerung).
     *
     * @param  array<string, mixed>  $block
     */
    private function task(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        foreach (array_diff(array_keys($block), ProcessFormat::TASK_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        $this->result->derive(ProcessFormat::TASK, null);
        $this->addressed($block, $at, $scope, $hit, 'task_to', 'personal_task', $this->taskRecord($block, $at, $scope));

        if (array_key_exists('timeout', $block)) {
            $this->timeout($block['timeout'], $at.'.timeout', $scope, $hit);
        }
    }

    /**
     * Block `human` (B-142 P3.3, ARCHITECTURE Nr. 88): Aufgabe für Menschen, auf die der Prozess wartet. `approve`
     * (Ergebnis `@name.approved`, `@name.comment`) oder `input` mit `fields` wie `params`; Empfänger und Texte wie
     * `notify`; `timeout` mit `on_timeout` wie `wait when`, ohne `on_timeout` erinnert SAFT einmal.
     *
     * @param  array<string, mixed>  $block
     */
    private function human(array $block, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        foreach (array_diff(array_keys($block), ProcessFormat::HUMAN_KEYS) as $unknown) {
            $this->error("{$at}.{$unknown}", 'unknown_key', ['key' => $unknown]);
        }

        $kind = $block['kind'] ?? null;

        if (! in_array($kind, ProcessFormat::HUMAN_KINDS, true)) {
            $this->error($at.'.kind', 'human_kind', ['kinds' => implode(', ', ProcessFormat::HUMAN_KINDS)]);
        }

        $this->addressed($block, $at, $scope, $hit, 'human_to', 'human_to', $this->taskRecord($block, $at, $scope));
        $types = [];

        if ($kind === 'input') {
            $fields = $block['fields'] ?? null;

            if (! is_array($fields) || ! array_is_list($fields) || $fields === []) {
                $this->error($at.'.fields', 'human_fields', []);
            } else {
                $inputs = new ProcessScope(placeholders: true);
                $this->params($fields, $inputs, $at.'.fields');

                foreach ($fields as $field) {
                    if (is_array($field) && is_string($field['name'] ?? null) && in_array($field['type'] ?? null, ProcessFormat::PARAM_TYPES, true)) {
                        $types[$field['name']] = (string) $field['type'];
                    }
                }
            }
        } elseif (array_key_exists('fields', $block)) {
            $this->error($at.'.fields', 'human_fields_input', []);
        }

        if ($kind === 'approve') {
            $types = ProcessFormat::APPROVE_RESULT;
        } elseif ($kind === 'confirm') {
            $types = ProcessFormat::CONFIRM_RESULT;
        }

        if (array_key_exists('timeout', $block)) {
            $this->timeout($block['timeout'], $at.'.timeout', $scope, $hit);

            if (array_key_exists('on_timeout', $block)) {
                $steps = $block['on_timeout'];

                if (! is_array($steps) || ! array_is_list($steps) || $steps === []) {
                    $this->error($at.'.on_timeout', 'steps', []);
                } else {
                    $this->blocks($steps, $at.'.on_timeout', $scope->fork(), $hit, false);
                }
            }
        } elseif (array_key_exists('on_timeout', $block)) {
            $this->error($at.'.on_timeout', 'wait_on_timeout', []);
        }

        if (array_key_exists('as', $block)) {
            $name = $block['as'];

            if (! is_string($name) || preg_match(ProcessFormat::NAME_PATTERN, $name) !== 1 || $name === ProcessFormat::RECORD_VARIABLE) {
                $this->error($at.'.as', 'name', []);
            } elseif ($scope->hasVariable($name) || $scope->hasParam($name)) {
                $this->error($at.'.as', 'variable_duplicate', ['name' => $name]);
            } else {
                $scope->withTask($name, $types);
            }
        }
    }

    /**
     * Datensatz einer Aufgabe (`record` an `human` und `task.create`, B-298/E1, Nr. 110): `param(x)` oder `@name` wie bei
     * `wait` und `call`; die Tabelle ergibt sich aus dem Ausdruck. Ohne Angabe gilt der Treffer bzw. der Datensatz des
     * Prozesses (null).
     *
     * @param  array<string, mixed>  $block
     */
    private function taskRecord(array $block, string $at, ProcessScope $scope): ?CustomTable
    {
        if (! array_key_exists('record', $block)) {
            return null;
        }

        try {
            [$name] = $this->expressions->recordOf(is_string($block['record']) ? $block['record'] : '', $scope);

            return $name === null ? null : $this->lookup->byName($name);
        } catch (FormulaException $e) {
            $this->error($at.'.record', 'invalid_value', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /** Frist (`timeout`): Formel mit Ergebnis Datum oder Zeitpunkt, oder eine Dauer wie bei `wait for`. */
    private function timeout(mixed $timeout, string $at, ProcessScope $scope, ?CustomTable $hit): void
    {
        if (! is_string($timeout)) {
            $this->duration($timeout, $at);

            return;
        }

        try {
            $this->expressions->moment($timeout, $scope, $this->moment, $hit);
        } catch (FormulaException $e) {
            $this->error($at, 'invalid_value', ['message' => $e->getMessage()]);
        }
    }

    /**
     * Empfänger (`to`: `starter`, `role`, `user` als Formel) und Texte (`title` Pflicht, `text`) von `notify`,
     * `task.create` und `human`.
     *
     * @param  array<string, mixed>  $block
     */
    private function addressed(array $block, string $at, ProcessScope $scope, ?CustomTable $hit, string $toCode, string $personalCode, ?CustomTable $taskTable = null): void
    {
        $to = $block['to'] ?? null;

        if (! is_array($to) || array_diff(array_keys($to), ProcessFormat::TO) !== [] || $to === []) {
            $this->error($at.'.to', $toCode, []);
        } elseif ($this->personal && $to !== ['starter' => true]) {
            // Mitteilungen nach aussen nur bis zur Obergrenze je App, Vorgabe 0 (Nr. 51): nur an die Eigentümerin; ein
            // Vorschlag des Assistenten nur an die Person selbst, auch Schritte für Menschen (B-051 P6a.2a).
            $this->error($at.'.to', $this->proposal ? 'proposal_to' : $personalCode, []);
        } else {
            $this->fixedRecipients($to, $at, $taskTable ?? $hit);
            $this->references()->people($at, $block, $taskTable ?? $hit);
            if (isset($to['role']) && ! Role::query()->where('name', $to['role'])->where(fn ($q) => $q->where('app_id', $this->appId)->orWhereNull('app_id'))->exists()) {
                $this->error($at.'.to.role', 'unknown_role', ['role' => (string) $to['role']]);
            }

            if (isset($to['user'])) {
                try {
                    $this->expressions->simple((string) $to['user'], $hit, $scope);
                } catch (FormulaException $e) {
                    $this->error($at.'.to.user', 'invalid_value', ['message' => $e->getMessage()]);
                }
            }
        }

        foreach (['title' => true, 'text' => false] as $key => $required) {
            $text = $block[$key] ?? null;

            if ($text === null && ! $required) {
                continue;
            }

            $texts = is_string($text) ? [$text] : (is_array($text) && $text !== [] && ! array_is_list($text) ? $text : null);

            if ($texts === null) {
                $this->error("{$at}.{$key}", 'text', []);

                continue;
            }

            foreach ($texts as $locale => $one) {
                try {
                    $this->expressions->interpolate((string) $one, $hit, $scope);
                } catch (FormulaException $e) {
                    $this->error("{$at}.{$key}".(is_string($locale) ? ".{$locale}" : ''), 'invalid_value', ['message' => $e->getMessage()]);
                }
            }
        }
    }

    private function effect(mixed $declared): void
    {
        if (! is_array($declared) || ! array_is_list($declared)) {
            $this->error('effect', 'effect', []);

            return;
        }

        foreach ($declared as $i => $entry) {
            $command = is_array($entry) ? ($entry['command'] ?? null) : null;

            if (! is_string($command) || ! in_array($command, [...ProcessFormat::COMMANDS, ProcessFormat::READ, ProcessFormat::DOCUMENT_SEND, ...($this->process ? [ProcessFormat::START] : [])], true)) {
                $this->error("effect[{$i}].command", 'command_not_allowed', ['command' => is_string($command) ? $command : '?']);
            }
        }

        $effect = DeclaredEffect::fromArray($declared);
        $derived = $this->result->derivedEffect();

        foreach ($derived->missingIn($effect)->toArray() as $entry) {
            $this->error('effect', 'effect_missing', ['command' => $entry['command'], 'table' => $entry['table'] ?? '–']);
        }

        foreach ($effect->missingIn($derived)->toArray() as $entry) {
            $this->result->warning('effect', 'processes.effect_unused', __('processes.validation.effect_unused', ['command' => $entry['command'], 'table' => $entry['table'] ?? '–']));
        }
    }

    /** Tabelle der eigenen App per Name; als Schreibziel nicht angebunden. */
    private function ownTable(mixed $name, string $path, bool $write): ?CustomTable
    {
        $table = is_string($name) ? $this->lookup->byName($name) : null;

        if ($table === null) {
            $this->error($path, 'unknown_table', ['table' => is_scalar($name) ? (string) $name : '?']);

            return null;
        }

        if ($table->app_id !== $this->appId) {
            $this->error($path, 'foreign_table', ['table' => $table->name]);

            return null;
        }

        // Eine deaktivierte Tabelle der App ist nicht fremd: eigene Meldung, damit die Ursache sichtbar ist.
        if (! $table->is_active) {
            $this->error($path, 'inactive_table', ['table' => $table->name]);

            return null;
        }

        $this->references()->table((string) $table->name);

        if ($write && $table->isExternal()) {
            $this->error($path, 'external_table', ['table' => $table->name]);

            return null;
        }

        return $table->loadMissing('fields');
    }

    /** Sammler der Verweise (B-142 P5.2, Nr. 98); meldet nur während ProcessReferences::collect(). */
    private function references(): ProcessReferences
    {
        return app(ProcessReferences::class);
    }

    /**
     * Aktives Feld; mit $path meldet SAFT den Namen dort als Verweis (B-142 P5.2, Nr. 98).
     */
    private function field(CustomTable $table, string $name, ?string $path = null): ?CustomField
    {
        $field = $table->fields->first(static fn (CustomField $f): bool => $f->name === $name && $f->is_active);

        if ($field !== null && $path !== null) {
            $this->references()->name($path, $table, $name);
        }

        return $field;
    }

    private function known(string $key): bool
    {
        try {
            $this->commands->get($key);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Felder des Datensatzes, die eine Formel liest (ohne Pfade).
     *
     * @param  array<string, mixed>  $node
     * @return list<string>
     */
    private static function fieldsOf(array $node): array
    {
        $found = isset($node['field']) ? [(string) $node['field']] : [];

        foreach ([$node['left'] ?? null, $node['right'] ?? null, $node['neg'] ?? null, ...(array) ($node['args'] ?? [])] as $child) {
            if (is_array($child)) {
                $found = [...$found, ...self::fieldsOf($child)];
            }
        }

        return array_values(array_unique($found));
    }

    /** @param  array<string, scalar>  $parameters */
    /**
     * Fest gewählte Personen (`to.users`, B-262): Form als Fehler, weggefallene Personen als Hinweis. Geprüft wird gegen
     * die Tabelle, über der der Baustein rechnet (wie beim Versand).
     *
     * @param  array<string, mixed>  $to
     */
    private function fixedRecipients(array $to, string $at, ?CustomTable $hit): void
    {
        if (! array_key_exists(FixedRecipients::KEY, $to)) {
            return;
        }

        $users = $to[FixedRecipients::KEY];

        if (! FixedRecipients::wellFormed($users)) {
            $this->error($at.'.to.users', 'users_invalid', []);
        } elseif (count($users) > FixedRecipients::MAX) {
            $this->error($at.'.to.users', 'users_max', ['max' => FixedRecipients::MAX]);
        } elseif (($gone = app(FixedRecipients::class)->gone($users, $this->appId, $hit)) !== []) {
            $this->result->warning($at.'.to.users', 'processes.recipient_gone', __('processes.validation.recipient_gone', ['people' => implode(', ', $gone)]));
        }
    }

    private function error(string $path, string $code, array $parameters): void
    {
        $this->result->error($path, 'processes.'.$code, __('processes.validation.'.$code, $parameters));
    }
}
