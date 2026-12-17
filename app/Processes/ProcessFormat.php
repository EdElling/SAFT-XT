<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\CustomTable;

/**
 * Format `saft-process/1` (ARCHITECTURE Nr. 48, PROCESSES.md §6): Namen, Arten, Blöcke und Parametertypen an einer
 * Stelle. P1a.2 baut die Art `run` mit den Blöcken select, preview, foreach, command und if; die übrigen Arten und
 * Blöcke lehnt der ProcessValidator mit Hinweis auf ihre Etappe ab.
 */
final class ProcessFormat
{
    public const string FORMAT = 'saft-process/1';

    public const string RUN = 'run';

    /** Regel (B-142 P2.1, RULES.md, ARCHITECTURE Nr. 78): sofort beim Speichern, ohne Instanz; Format in Rules\RuleFormat. */
    public const string RULE = 'rule';

    /**
     * Prozess (B-142 P3.1, ARCHITECTURE Nr. 86): Ablauf mit Wartepunkten, in Stücken von Wartepunkt zu Wartepunkt
     * (ProcessFlow); mehrere offene Instanzen je Definition.
     */
    public const string PROCESS = 'process';

    /** Arten nach PROCESSES.md §6.1. */
    public const array KINDS = [self::RULE, self::RUN, self::PROCESS];

    public const string SELECT = 'select';

    public const string PREVIEW = 'preview';

    public const string FOREACH = 'foreach';

    public const string COMMAND = 'command';

    public const string IF = 'if';

    /** Blöcke, die P1a.2 ausführt. */
    public const array BLOCKS = [self::SELECT, self::PREVIEW, self::FOREACH, self::COMMAND, self::IF];

    /** Wartepunkt auf Zeit (`until` oder `for`, B-142 P3.1); nur in der Art „process“. */
    public const string WAIT = 'wait';

    /** Abbruch mit Meldung (`message`): Die Instanz endet „fehlgeschlagen“; was das Stück bis dahin tat, bleibt. */
    public const string FAIL = 'fail';

    /** Vorzeitiges Ende: Die Instanz endet „erledigt“. */
    public const string END = 'end';

    /**
     * Aufgabe für Menschen (B-142 P3.3, ARCHITECTURE Nr. 88): Freigeben oder Eingeben; die Instanz wartet, bis jemand sie
     * erledigt hat. Nur in der Art „process“, nicht in Regeln und Läufen (Frage 26).
     */
    public const string HUMAN = 'human';

    /**
     * Schritte wiederholen, bis `until` gilt (B-142 P3.4a): geprüft nach jedem Durchgang, höchstens `max` Mal, danach
     * `on_max` bzw. fehlgeschlagen. Nur in der Art „process“; Wartepunkte darin sind erlaubt.
     */
    public const string REPEAT = 'repeat';

    /**
     * Unterprozess (B-142 P3.4a): einen anderen Prozess derselben App starten und, mit `wait`, auf sein Ende warten. Nur
     * in der Art „process“; in `foreach` nur ohne Warten (Frage 26).
     */
    public const string CALL = 'call';

    /** Blöcke der Art „process“ (P3.1, dazu P3.3 `human`, P3.4a `repeat`, `call`, `select`, `foreach`), in jeder Tiefe. */
    public const array PROCESS_BLOCKS = [self::COMMAND, self::IF, self::WAIT, self::HUMAN, self::FAIL, self::END, self::REPEAT, self::CALL, self::SELECT, self::FOREACH];

    /** Blöcke, die es nur in der Art „process“ gibt. */
    public const array PROCESS_ONLY = [self::WAIT, self::HUMAN, self::FAIL, self::END, self::REPEAT, self::CALL];

    /** Blöcke späterer Etappen (Meldung statt „unbekannt“). */
    public const array LATER_BLOCKS = [];

    /** Schlüssel eines Blocks `repeat`. */
    public const array REPEAT_KEYS = ['id', 'block', 'steps', 'until', 'max', 'on_max'];

    /** Vorgabe und Obergrenze der Durchgänge eines Blocks `repeat`. */
    public const int REPEAT_MAX = 10;

    public const int REPEAT_LIMIT = 100;

    /** Schlüssel eines Blocks `call`. */
    public const array CALL_KEYS = ['id', 'block', 'process', 'params', 'record', 'wait', 'as', 'on_error'];

    /** Fehlerverhalten eines Blocks `call` mit Warten: Scheitert das Kind, scheitert der Aufrufer (`fail`) oder nicht. */
    public const array CALL_ON_ERROR = ['fail', 'continue'];

    /** Ergebnis eines Unterprozesses als Variable (`@name.done`, `@name.status`, `@name.started`). */
    public const array CALL_RESULT = ['done' => 'boolean', 'status' => 'text', 'started' => 'boolean'];

    /**
     * Schlüssel eines Blocks `human`; `kind` ist `approve`, `input` (dann mit `fields` wie `params`) oder `confirm`
     * (B-272 W2: zur Kenntnis nehmen ohne Ablehnen).
     */
    public const array HUMAN_KEYS = ['id', 'block', 'kind', 'to', 'title', 'text', 'fields', 'record', 'timeout', 'on_timeout', 'as'];

    public const array HUMAN_KINDS = ['approve', 'input', 'confirm'];

    /** Ergebnis einer Freigabe als Variable (`@name.approved`, `@name.comment`). */
    public const array APPROVE_RESULT = ['approved' => 'boolean', 'comment' => 'text'];

    /** Ergebnis einer Bestätigung als Variable (`@name.comment`); eine Bestätigung ist keine Freigabe (Nr. 106). */
    public const array CONFIRM_RESULT = ['comment' => 'text'];

    /**
     * To-do für Menschen ohne Warten (B-142 P3.3, Frage 26): legt eine Aufgabe in „Meine Aufgaben“ an; in Regeln
     * (nachher), Läufen und Prozessen.
     */
    public const string TASK = 'task.create';

    /** Schlüssel eines Befehlsblocks `task.create`. */
    public const array TASK_KEYS = ['id', 'block', 'command', 'to', 'title', 'text', 'record', 'timeout'];

    /** Einheiten von `wait for` mit ihrer Obergrenze (zusammen höchstens ein Jahr). */
    public const array WAIT_UNITS = ['minutes' => 525_600, 'hours' => 8_760, 'days' => 365];

    /** Angaben an `wait`, die es noch nicht gibt: `on` (Ereignis ohne Bedingung); `when` deckt es. */
    public const array WAIT_LATER = ['on'];

    /** Schlüssel eines Blocks `wait` (P3.1: `until`, `for`; P3.2: `when` mit `record`, `timeout`, `on_timeout`). */
    public const array WAIT_KEYS = ['id', 'block', 'until', 'for', 'when', 'record', 'timeout', 'on_timeout'];

    /**
     * Auslöser eines Prozesses mit Datensatz (B-142 P3.2, Nr. 87): Mit `events` startet er sich beim Speichern selbst
     * (Kurzform einer Regel), ohne `events` startet ihn nur `process.start` einer Regel derselben Tabelle.
     */
    public const string ON_RECORD = 'record';

    public const array TRIGGER_KEYS = ['on', 'table', 'events', 'fields', 'when', 'manual'];

    /**
     * Angabe am Auslöser eines Prozesses mit Datensatz (B-272 W1, WORKFLOWS.md §3.2): `manual: true` lässt ihn von Hand am
     * Datensatz starten, mit dem Dialog seiner Parameter; zusätzlich zu `events` oder ohne.
     */
    public const string MANUAL_START = 'manual';

    /** Ereignisse, die einen Prozess starten; „gelöscht“ nicht (der Datensatz läge im Papierkorb). */
    public const array TRIGGER_EVENTS = ['created', 'updated'];

    /** Name der Variablen für den Datensatz des Prozesses (`@record`, `@record.feld`). */
    public const string RECORD_VARIABLE = 'record';

    /** Block einer Regel nachher bzw. Eintrag der Wirkung: einen Prozess für den auslösenden Datensatz starten. */
    public const string START = 'process.start';

    /**
     * Je Kind-Datensatz des Treffers ein record.create, danach ein record.update am Kind (`then`); zusammengesetzt im
     * ProcessRunner, kein eigener Befehl im Katalog (PROCESSES.md §8.3, B-142 P1b.2).
     */
    public const string CREATE_EACH = 'record.create_each';

    public const string UPDATE_WHERE = 'record.update_where';

    public const string DOCUMENT = 'document.generate';

    /** Eintrag der Wirkung für den Versand eines Dokuments (`send`, B-142 P4.1, Nr. 91); kein eigener Befehl. */
    public const string DOCUMENT_SEND = 'document.send';

    /** E-Mail nach aussen (B-142 P4.1, Nr. 91). */
    public const string MAIL = 'mail';

    /**
     * Angaben eines Blocks `mail`: Empfänger wie `notify` und Adressen (`to.address`), Betreff, Text, Antwortadresse,
     * Anhänge (`attach`: Variablen aus `report.run`, B-142 P4.2).
     */
    public const array MAIL_KEYS = ['id', 'block', 'command', 'to', 'subject', 'text', 'reply_to', 'attach'];

    /** Datei an ein Dateifeld hängen bzw. daraus lösen (B-142 P4.2, Nr. 92). */
    public const string FILE_ATTACH = 'file.attach';

    public const string FILE_DETACH = 'file.detach';

    /** Angaben eines Blocks `file.attach`: Ziel, genau eine Quelle (`report` = Variable, `from` = Dateifeld), ersetzen. */
    public const array FILE_ATTACH_KEYS = ['id', 'block', 'command', 'table', 'record', 'field', 'report', 'from', 'replace'];

    /** Quelle `from` eines Blocks `file.attach`: Tabelle, Datensatz (einfacher Wert), Dateifeld, Name. */
    public const array FILE_FROM_KEYS = ['table', 'record', 'field', 'name'];

    public const array FILE_DETACH_KEYS = ['id', 'block', 'command', 'table', 'record', 'field', 'name'];

    /** Gespeicherte Auswertung ausführen (B-142 P4.2, Nr. 92); Eintrag der Wirkung mit dem Schlüssel unter `report`. */
    public const string REPORT_RUN = 'report.run';

    public const array REPORT_KEYS = ['id', 'block', 'command', 'report', 'format', 'as'];

    /** Ergebnis von `report.run` mit `as`: `@name.count` (Zeilen) und `@name.file` (Dateiname). */
    public const array REPORT_RESULT = ['count' => 'number', 'file' => 'text'];

    /**
     * Arbeiten starten (B-142 P4.3, Nr. 93, Frage 25): Export, Import und Arbeiten mit beschriebenen Parametern. Mit
     * `wait` (Vorgabe, wo erlaubt) wartet die Instanz auf das Ende; mit `as` steht das Ergebnis als `@name` bereit.
     */
    public const string EXPORT_START = 'export.start';

    public const string IMPORT_START = 'import.start';

    public const string WORK_START = 'work.start';

    /** Befehle, die eine Arbeit starten. */
    public const array WORK_COMMANDS = [self::EXPORT_START, self::IMPORT_START, self::WORK_START];

    public const array EXPORT_KEYS = ['id', 'block', 'command', 'table', 'where', 'fields', 'format', 'wait', 'as', 'on_error'];

    /** Quelle `from` wie bei `file.attach`: Tabelle, Datensatz (einfacher Wert), Dateifeld, Name. */
    public const array IMPORT_KEYS = ['id', 'block', 'command', 'table', 'from', 'wait', 'as', 'on_error'];

    /** `type` = Kennung der Art, `params` = Formeln je Parameter (wie bei `call`). */
    public const array WORK_KEYS = ['id', 'block', 'command', 'type', 'params', 'wait', 'as', 'on_error'];

    /** Fehlerverhalten nach dem Warten: Scheitert die Arbeit, scheitert der Schritt (`fail`) oder nicht. */
    public const array WORK_ON_ERROR = ['fail', 'continue'];

    /** Ergebnis einer abgewarteten Arbeit als Variable (`@name.done`, `.status`, `.count`, `.file`). */
    public const array WORK_RESULT = ['done' => 'boolean', 'status' => 'text', 'count' => 'number', 'file' => 'text'];

    /**
     * Strukturbefehle (B-142 P4.4, Nr. 94, PROCESSES.md §5.2, Frage 13): Auswertungen und Menüeinträge der App anlegen,
     * ändern bzw. löschen. Für alle nur über die Freigabe; persönlich nur eigene, nicht geteilte Auswertungen (Nr. 51).
     * Anlegen nimmt die Rücknahme zurück, solange das Objekt unverändert ist; Ändern und Löschen sind heikel.
     */
    public const string REPORT_CREATE = 'report.create';

    public const string REPORT_UPDATE = 'report.update';

    public const string REPORT_DELETE = 'report.delete';

    public const string MENU_CREATE = 'menu.create';

    public const string MENU_UPDATE = 'menu.update';

    /** Alle Strukturbefehle. */
    public const array STRUCTURE_COMMANDS = [self::REPORT_CREATE, self::REPORT_UPDATE, self::REPORT_DELETE, self::MENU_CREATE, self::MENU_UPDATE];

    /** Strukturbefehle, die ein persönlicher Lauf auf eigene, nicht geteilte Auswertungen anwenden darf (Nr. 51). */
    public const array PERSONAL_STRUCTURE = [self::REPORT_CREATE, self::REPORT_UPDATE, self::REPORT_DELETE];

    /** `from` = Schlüssel einer Auswertung der App (Kopie ihres Aufbaus) oder `definition` = ganzer Aufbau; `name` mit Platzhaltern. */
    public const array REPORT_CREATE_KEYS = ['id', 'block', 'command', 'name', 'description', 'shared', 'from', 'definition', 'as'];

    /** `report` = fester Schlüssel einer Auswertung der App. */
    public const array REPORT_UPDATE_KEYS = ['id', 'block', 'command', 'report', 'name', 'description', 'shared', 'definition'];

    public const array REPORT_DELETE_KEYS = ['id', 'block', 'command', 'report'];

    /**
     * `label` Text oder je Sprache (mit Platzhaltern), `parent` Schlüssel einer Gruppe der App (ohne Angabe die Gruppe
     * „Auswertungen“ der App), Ziel `report` (Schlüssel oder `@name` aus `report.create`) oder `table` oder keines (Gruppe).
     */
    public const array MENU_CREATE_KEYS = ['id', 'block', 'command', 'label', 'parent', 'report', 'table', 'icon', 'position', 'as'];

    /** `menu` = fester Schlüssel eines Eintrags der App; Ziel und Recht bleiben (wie Nr. 71, Punkt 6). */
    public const array MENU_UPDATE_KEYS = ['id', 'block', 'command', 'menu', 'label', 'parent', 'icon', 'position'];

    /** Ergebnis von `report.create` mit `as` (`@name.report` = Schlüssel, `@name.title`). */
    public const array REPORT_CREATED_RESULT = ['report' => 'text', 'title' => 'text'];

    /** Ergebnis von `menu.create` mit `as` (`@name.menu` = Schlüssel). */
    public const array MENU_CREATED_RESULT = ['menu' => 'text'];

    /** Empfänger eines Blocks `mail`; `users` sind fest gewählte Personen (B-262, FixedRecipients). */
    public const array MAIL_TO = ['starter', 'role', 'user', 'users', 'address'];

    /** Empfänger von `notify`, `task.create` und `human`; `users` sind fest gewählte Personen (B-262, FixedRecipients). */
    public const array TO = ['starter', 'role', 'user', 'users'];

    /**
     * Befehle, die ein Lauf nutzen kann (P1a.2, dazu P1b.2: update_where, create_each und document.generate; P4.1: mail;
     * P4.2: Dateien und Auswertungen; P4.3: Arbeiten starten; P4.4: Strukturbefehle).
     */
    public const array COMMANDS = ['record.create', 'record.update', 'record.delete', 'record.restore', self::UPDATE_WHERE, self::CREATE_EACH, self::DOCUMENT, 'notify', self::MAIL, self::TASK, self::FILE_ATTACH, self::FILE_DETACH, self::REPORT_RUN, self::EXPORT_START, self::IMPORT_START, self::WORK_START, ...self::STRUCTURE_COMMANDS];

    /**
     * Befehle, die ein Prozess nutzen kann (P3.1): ohne `record.create_each` (nur je Treffer); `document.generate` ohne
     * Sammeldatei.
     */
    public const array PROCESS_COMMANDS = ['record.create', 'record.update', 'record.delete', 'record.restore', self::UPDATE_WHERE, self::DOCUMENT, 'notify', self::MAIL, self::TASK, self::FILE_ATTACH, self::FILE_DETACH, self::REPORT_RUN, self::EXPORT_START, self::IMPORT_START, self::WORK_START, ...self::STRUCTURE_COMMANDS];

    /** Sammeldatei eines Blocks document.generate (`collect`): ein PDF mit allen Dokumenten oder ein ZIP. */
    public const array COLLECT = ['pdf', 'zip'];

    /** Lesen der Auswahl: steht in der deklarierten Wirkung als record.search auf der Tabelle (Nr. 49). */
    public const string READ = 'record.search';

    public const array ON_ERROR = ['continue', 'pause', 'fail'];

    /** Vorschau nach Zeitplan (`schedule.preview`): warten auf Bestätigung oder ohne Bestätigung weiter. */
    public const string PREVIEW_WAIT = 'wait';

    public const string PREVIEW_SKIP = 'skip';

    public const array SCHEDULE_PREVIEW = [self::PREVIEW_WAIT, self::PREVIEW_SKIP];

    /**
     * Arten von Parametern im Startdialog; `record` ist ein Datensatz einer Tabelle der App (`table`, B-142 P1b.2),
     * `person` ein aktives Mitglied der App, das den Datensatz des Prozesses lesen darf (B-272 W1, Wert: ID der Person).
     */
    public const array PARAM_TYPES = ['date', 'number', 'text', 'boolean', self::RECORD_PARAM, self::PERSON_PARAM];

    public const string RECORD_PARAM = 'record';

    public const string PERSON_PARAM = 'person';

    /**
     * Auswahlliste eines Parameters `text` (B-236, B-272 W1): feste Werte (`options`: Texte oder {value, label je
     * Sprache}) oder die Optionen eines Auswahlfelds (`options_of`: "tabelle.feld").
     */
    public const string OPTIONS = 'options';

    public const string OPTIONS_OF = 'options_of';

    /** Typ eines festen Teils, der nur in Vergleichen und Textfeldern steht. */
    public const string TEXT = 'text';

    /** Schlüssel eines Datensatzes (@name): für Verknüpfungsfelder. */
    public const string KEY = 'key';

    /** Name von Parametern, Variablen und Blockschlüsseln. */
    public const string NAME_PATTERN = '/^[a-z][a-z0-9_]{0,63}$/';

    public const string ID_PATTERN = '/^[A-Za-z0-9_-]{1,64}$/';

    /**
     * Verknüpfung der Kind-Tabelle auf die Tabelle der Treffer (create_each): die genannte (`via`) oder die einzige;
     * null, wenn es keine bzw. mehrere ohne Angabe gibt.
     */
    public static function childRelation(CustomTable $children, CustomTable $parent, mixed $via): ?string
    {
        $relations = $children->fields->filter(static fn (CustomField $field): bool => $field->is_active
            && $field->valueType() === FieldType::Relation
            && ($field->optionsArray()['table'] ?? null) === $parent->name);

        if (is_string($via)) {
            return $relations->firstWhere('name', $via)?->name;
        }

        return $relations->count() === 1 ? (string) $relations->first()?->name : null;
    }

    /**
     * Alle Befehlsblöcke $command in den Schritten, auch in foreach und if.
     *
     * @param  array<mixed>  $steps
     * @return list<array<string, mixed>>
     */
    public static function blocksOf(array $steps, string $command): array
    {
        return array_values(array_filter(self::allBlocks($steps), static fn (array $block): bool => ($block['block'] ?? null) === self::COMMAND && ($block['command'] ?? null) === $command));
    }

    /**
     * Rollen, die in einer Aufgabe (`human … to.role`) zuständig sind, auch in verschachtelten Blöcken (B-273 W4, Matrix
     * „Wer darf was“). `to` wird nur gelesen (WORKFLOWS.md §9 Leitplanke 12).
     *
     * @param  array<mixed>  $steps
     * @return list<string>
     */
    public static function taskRoles(array $steps): array
    {
        $roles = [];

        foreach (self::allBlocks($steps) as $block) {
            if (($block['block'] ?? null) === self::HUMAN && is_array($block['to'] ?? null) && is_string($block['to']['role'] ?? null) && $block['to']['role'] !== '') {
                $roles[] = $block['to']['role'];
            }
        }

        return array_values(array_unique($roles));
    }

    /**
     * Bestandteile des Dokuments, die erst eine bestimmte SAFT-Fassung kennt (B-293, Nr. 109); die Fassungen stehen in
     * `SaftMinimum::SINCE`. Erkannt wird an der Struktur, auch in verschachtelten Blöcken und Eingaben einer Aufgabe.
     *
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    public static function features(array $document): array
    {
        $features = [];
        $steps = is_array($document['steps'] ?? null) ? $document['steps'] : [];
        $blocks = self::allBlocks($steps);
        $params = is_array($document['params'] ?? null) ? $document['params'] : [];

        foreach ($blocks as $block) {
            if (($block['block'] ?? null) === self::HUMAN && is_array($block['fields'] ?? null)) {
                $params = [...$params, ...$block['fields']];
            }
        }

        if (is_array($document['trigger'] ?? null) && ! empty($document['trigger'][self::MANUAL_START])) {
            $features[] = 'manual_start';
        }

        foreach ($params as $param) {
            if (! is_array($param)) {
                continue;
            }

            if (($param['type'] ?? null) === self::PERSON_PARAM) {
                $features[] = 'person_param';
            }

            if (array_key_exists(self::OPTIONS, $param) || array_key_exists(self::OPTIONS_OF, $param)) {
                $features[] = 'param_options';
            }
        }

        foreach ($blocks as $block) {
            if (($block['block'] ?? null) === self::HUMAN && ($block['kind'] ?? null) === 'confirm') {
                $features[] = 'confirm_task';
            }

            // Datensatz einer Aufgabe (B-298/E1, Nr. 110): v0.18.0 lehnt `record` an `human` und `task.create` ab.
            if (array_key_exists('record', $block) && (($block['block'] ?? null) === self::HUMAN || ($block['command'] ?? null) === self::TASK)) {
                $features[] = 'task_record';
            }
        }

        return array_values(array_unique($features));
    }

    /**
     * Alle Blöcke der Schritte in Dokumentreihenfolge, auch in foreach, if, repeat und den Fristen von wait und human.
     *
     * @param  array<mixed>  $steps
     * @return list<array<string, mixed>>
     */
    public static function allBlocks(array $steps): array
    {
        $found = [];

        foreach ($steps as $block) {
            if (! is_array($block)) {
                continue;
            }

            $found[] = $block;
            $nested = match ($block['block'] ?? null) {
                self::FOREACH => [$block['do'] ?? []],
                self::IF => [$block['then'] ?? [], $block['else'] ?? []],
                self::REPEAT => [$block['steps'] ?? [], $block['on_max'] ?? []],
                self::WAIT, self::HUMAN => [$block['on_timeout'] ?? []],
                default => [],
            };

            foreach ($nested as $branch) {
                $found = [...$found, ...self::allBlocks(is_array($branch) ? $branch : [])];
            }
        }

        return $found;
    }

    /**
     * Kennungen der Blöcke `document.generate` mit `send` (B-051 P6a.2b).
     *
     * @param  array<mixed>  $steps
     * @return list<string>
     */
    public static function sendingDocuments(array $steps): array
    {
        return array_values(array_map(static fn (array $block): string => (string) ($block['id'] ?? ''),
            array_filter(self::blocksOf($steps, self::DOCUMENT), static fn (array $block): bool => ($block['send'] ?? false) === true)));
    }

    /**
     * Versendet die Definition E-Mails (`mail` oder `document.generate` mit `send`)? Dann braucht ein Vorschlag die
     * Grenze `max_mails` (B-051 P6a.2b).
     *
     * @param  array<mixed>  $steps
     */
    public static function sends(array $steps): bool
    {
        return self::blocksOf($steps, self::MAIL) !== [] || self::sendingDocuments($steps) !== [];
    }

    /** Listen von Blöcken innerhalb eines Blocks (Zweige, Schritte je Treffer, Wiederholung, Frist). */
    public const array NESTED = ['then', 'else', 'do', 'steps', 'on_max', 'on_timeout'];

    /**
     * Schlüssel der Prozesse, die die Schritte mit `call` aufrufen, in jeder Tiefe (B-142 P3.4a).
     *
     * @param  array<mixed>  $steps
     * @return list<string>
     */
    public static function callsOf(array $steps): array
    {
        $found = [];

        foreach ($steps as $block) {
            if (! is_array($block)) {
                continue;
            }

            if (($block['block'] ?? null) === self::CALL && is_string($block['process'] ?? null)) {
                $found[] = $block['process'];
            }

            foreach (self::NESTED as $key) {
                if (is_array($block[$key] ?? null)) {
                    $found = [...$found, ...self::callsOf($block[$key])];
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * Art des Blocks mit dem Schlüssel $id (`command`, `foreach`, …), in jeder Tiefe; null, wenn es ihn nicht gibt.
     *
     * @param  array<mixed>  $document  Dokument oder Liste von Blöcken
     */
    public static function blockKind(array $document, string $id): ?string
    {
        foreach (array_is_list($document) ? $document : (array) ($document['steps'] ?? []) as $block) {
            if (! is_array($block)) {
                continue;
            }

            if ((string) ($block['id'] ?? '') === $id && $id !== '') {
                return is_string($block['block'] ?? null) ? $block['block'] : null;
            }

            foreach (self::NESTED as $key) {
                if (is_array($block[$key] ?? null) && ($kind = self::blockKind(array_values($block[$key]), $id)) !== null) {
                    return $kind;
                }
            }
        }

        return null;
    }

    /** @param  array<mixed>  $steps */
    public static function uses(array $steps, string $command): bool
    {
        return self::blocksOf($steps, $command) !== [];
    }

    /** Typ eines Parameters in Formeln. */
    public static function formulaType(string $paramType): string
    {
        return match ($paramType) {
            'date' => FormulaAnalyzer::DATE,
            'number', 'boolean', self::PERSON_PARAM => FormulaAnalyzer::NUMBER,
            self::RECORD_PARAM => self::KEY,
            default => self::TEXT,
        };
    }

    /** Kennung im Protokoll und in WriteOptions::$run. */
    public static function run(string $uuid): string
    {
        return 'process:'.$uuid;
    }

    /**
     * Kennung eines Laufs aus dem Assistenten (B-051 P6a.1a, PROCESSES.md §11): `assistant:<uuid>` des ersten Laufs
     * einer Folge (Stufe B); alle Glieder schreiben unter ihr.
     */
    public static function assistantRun(string $uuid): string
    {
        return 'assistant:'.$uuid;
    }

    /** Kennung der Rücknahme einer Instanz im Protokoll (Nr. 50). */
    public static function undoRun(string $uuid): string
    {
        return 'undo:'.$uuid;
    }
}
