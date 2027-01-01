<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandRegistry;
use App\Commands\CommandRisk;
use App\DynamicData\Export\ExportFormat;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Work\WorkRegistry;

/**
 * Zusammenfassung einer Definition in Sätzen, ohne KI (PROCESSES.md §12): je Block ein Satz, eingerückt nach
 * Verschachtelung. Läuft auch auf ungültigen Entwürfen; was sich nicht lesen lässt, fällt weg. Zuerst steht die
 * Beschreibung der Definition; die Bedingung der Auswahl folgt nur als eingeklappte „Genaue Bedingung“ (`detail`).
 * Feste Werte erscheinen im Klartext (Auswahlwerte mit Bezeichnung, Parameter mit ihrer Bezeichnung, today() als
 * „heute“), andere Formeln, wie sie geschrieben sind (SummaryText, geteilt mit RuleSummary). Bedingungen von `if` und
 * `repeat` stehen wie die der Auswahl als „Genaue Bedingung“ darunter; im Protokoll (stepTexts) im Satz selbst.
 * Jede Zeile beginnt gross (B-142 P5.3b).
 */
final class ProcessSummary
{
    public function __construct(private readonly SummaryText $text) {}

    /**
     * @param  array<string, mixed>  $document
     * @param  bool  $manualStart  den Satz zum Start von Hand zeigen
     * @param  bool  $paths  je Zeile die Stelle im Dokument (`steps[1].then[0]`), um Fehler des Prüfers zuzuordnen
     * @return list<array{depth: int, text: string, detail?: string, path?: string}>
     */
    public function lines(array $document, ?string $description = null, bool $manualStart = true, bool $paths = false): array
    {
        $lines = [];
        $params = array_values(array_filter((array) ($document['params'] ?? []), 'is_array'));
        $this->text->useParams($params);

        if (filled($description)) {
            $lines[] = ['depth' => 0, 'text' => trim((string) $description)];
        }

        // Zuerst, wodurch die Definition startet (B-142 P3.2, Nr. 87; P5.3b: auch von Hand).
        $recordTable = self::recordTable($document);

        // „Wird von Hand gestartet“ entfällt, wo die Person gerade selbst startet (Startdialog, Vorschlag des Assistenten).
        if ($recordTable !== null || $manualStart) {
            $lines[] = [...$this->trigger($document), 'path' => 'trigger'];
        }

        if ($params !== []) {
            $lines[] = ['depth' => 0, 'text' => __('processes.summary.params', ['params' => implode(', ', array_map($this->param(...), $params))]), 'path' => 'params'];
        }

        self::flatten($this->nodes((array) ($document['steps'] ?? []), $recordTable, 'steps'), 0, $lines);

        // Nach Zeitplan ohne Bestätigung (B-142 P1b.1); der Zeitplan selbst steht nicht im Dokument.
        if ((((array) ($document['schedule'] ?? []))['preview'] ?? null) === ProcessFormat::PREVIEW_SKIP) {
            $lines[] = ['depth' => 0, 'text' => (string) __('processes.summary.schedule_skip')];
        }

        $limits = (array) ($document['limits'] ?? []);

        foreach (['max_records' => 'records', 'max_notifications' => 'notifications', 'max_mails' => 'mails', 'expire_hours' => 'expire'] as $key => $kind) {
            if (isset($limits[$key]) && is_numeric($limits[$key])) {
                $lines[] = ['depth' => 0, 'text' => __('processes.summary.limit.'.$kind, ['limit' => (int) $limits[$key]])];
            }
        }

        if (! $paths) {
            $lines = array_map(static function (array $line): array {
                unset($line['path']);

                return $line;
            }, $lines);
        }

        return SummaryText::contractLines($lines);
    }

    /**
     * Satz je Block-Schlüssel, für das Protokoll einer Instanz (Klartext statt `je_rechnung`, `mahnen`).
     *
     * @param  array<string, mixed>  $document
     * @return array<string, string>
     */
    public function stepTexts(array $document): array
    {
        $texts = [];
        $this->text->useParams((array) ($document['params'] ?? []));
        $walk = function (array $blocks, ?string $hitTable) use (&$walk, &$texts): void {
            foreach ($blocks as $block) {
                if (! is_array($block)) {
                    continue;
                }

                if (is_string($block['id'] ?? null)) {
                    $texts[$block['id']] = (string) $this->sentence($block, $hitTable, true);
                }

                if (($block['block'] ?? null) === ProcessFormat::SELECT && is_string($block['table'] ?? null)) {
                    $hitTable = $block['table'];
                }

                foreach (['do', 'then', 'else', 'on_timeout', 'steps', 'on_max'] as $branch) {
                    if (is_array($block[$branch] ?? null)) {
                        $walk($block[$branch], $hitTable);
                    }
                }
            }
        };
        $walk((array) ($document['steps'] ?? []), self::recordTable($document));

        return $texts;
    }

    /**
     * Schlüssel der foreach-Blöcke: Ihre Zeilen im Protokoll vermerken nur, dass ein Treffer fertig ist (Journal).
     *
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    public static function loopIds(array $document): array
    {
        $ids = [];
        $walk = static function (array $blocks) use (&$walk, &$ids): void {
            foreach ($blocks as $block) {
                if (! is_array($block)) {
                    continue;
                }

                if (($block['block'] ?? null) === ProcessFormat::FOREACH && is_string($block['id'] ?? null)) {
                    $ids[] = $block['id'];
                }

                foreach (['do', 'then', 'else', 'steps', 'on_max', 'on_timeout'] as $branch) {
                    if (is_array($block[$branch] ?? null)) {
                        $walk($block[$branch]);
                    }
                }
            }
        };
        $walk((array) ($document['steps'] ?? []));

        return $ids;
    }

    /**
     * Blockbaum mit denselben Sätzen wie lines(), für das Ablaufbild (B-287, ARCHITECTURE Nr. 120): zuerst der Auslöser,
     * dann je Block ein Knoten mit seinen Zweigen.
     *
     * @param  array<string, mixed>  $document
     * @return array{trigger: array{text: string, detail?: string}, nodes: list<array<string, mixed>>}
     */
    public function tree(array $document): array
    {
        $this->text->useParams(array_values(array_filter((array) ($document['params'] ?? []), 'is_array')));
        $trigger = SummaryText::contractLines([$this->trigger($document)])[0];
        unset($trigger['depth']);

        return [
            'trigger' => $trigger,
            'nodes' => self::contract($this->nodes((array) ($document['steps'] ?? []), self::recordTable($document), 'steps')),
        ];
    }

    /**
     * Ein Knoten je lesbarem Block. Ein Zweig hat eine Überschrift, wenn die Zusammenfassung dafür einen eigenen Satz hat
     * („Sonst:“, „Nach Ablauf der Frist:“); ohne Schritte ist er nur dieser Satz.
     *
     * @param  array<mixed>  $blocks
     * @param  string  $path  Stelle der Liste im Dokument
     * @return list<array<string, mixed>>
     */
    private function nodes(array $blocks, ?string $hitTable, string $path): array
    {
        $nodes = [];

        foreach ($blocks as $i => $block) {
            if (! is_array($block) || ($text = $this->sentence($block, $hitTable)) === null) {
                continue;
            }

            $at = "{$path}[{$i}]";
            $type = (string) $block['block'];

            if ($type === ProcessFormat::SELECT && is_string($block['table'] ?? null)) {
                $hitTable = $block['table'];
            }

            $branch = fn (string $key, ?string $label = null): array => ['key' => $key, 'label' => $label,
                'nodes' => $this->nodes((array) ($block[$key] ?? []), $hitTable, "{$at}.{$key}")];
            $filled = static fn (string $key): bool => is_array($block[$key] ?? null) && $block[$key] !== [];
            $note = static fn (string $key, string $label): array => ['key' => $key, 'label' => $label, 'nodes' => []];
            $max = is_int($block['max'] ?? null) ? $block['max'] : ProcessFormat::REPEAT_MAX;

            $branches = match (true) {
                $type === ProcessFormat::FOREACH => [$branch('do')],
                $type === ProcessFormat::IF => [$branch('then'), ...($filled('else') ? [$branch('else', (string) __('processes.summary.else'))] : [])],
                // Wiederholung (B-142 P3.4a): die Schritte, danach was bei erreichter Höchstzahl geschieht.
                $type === ProcessFormat::REPEAT => [$branch('steps'), $filled('on_max')
                    ? $branch('on_max', trans_choice('processes.summary.on_max', $max, ['max' => $max]))
                    : $note('on_max', trans_choice('processes.summary.repeat_fails', $max, ['max' => $max]))],
                // Frist einer Aufgabe (B-142 P3.3) bzw. eines Wartepunkts auf einen Datensatz (P3.2): was dann geschieht.
                $type === ProcessFormat::HUMAN && isset($block['timeout']), $type === ProcessFormat::WAIT && isset($block['when']) => match (true) {
                    $filled('on_timeout') => [$branch('on_timeout', (string) __('processes.summary.on_timeout'))],
                    $type === ProcessFormat::HUMAN => [$note('on_timeout', (string) __('processes.summary.human_reminder'))],
                    isset($block['timeout']) => [$note('on_timeout', (string) __('processes.summary.timeout_fails'))],
                    default => [],
                },
                default => [],
            };

            $nodes[] = [
                'path' => $at,
                'id' => is_string($block['id'] ?? null) ? $block['id'] : null,
                'block' => $type,
                'command' => is_string($block['command'] ?? null) ? $block['command'] : null,
                'text' => $text,
                'detail' => self::detail($block),
                'branches' => $branches,
            ];
        }

        return $nodes;
    }

    /**
     * Knoten als eingerückte Zeilen: Überschriften der Zweige stehen auf der Höhe ihres Blocks, die Schritte darunter.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @param  list<array{depth: int, text: string, detail?: string, path?: string}>  $lines
     */
    private static function flatten(array $nodes, int $depth, array &$lines): void
    {
        foreach ($nodes as $node) {
            $line = ['depth' => $depth, 'text' => (string) $node['text']];

            if ($node['detail'] !== null) {
                $line['detail'] = (string) $node['detail'];
            }

            $lines[] = [...$line, 'path' => (string) $node['path']];

            foreach ($node['branches'] as $branch) {
                if ($branch['label'] !== null) {
                    $lines[] = ['depth' => $depth, 'text' => (string) $branch['label']];
                }

                self::flatten($branch['nodes'], $depth + 1, $lines);
            }
        }
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array<string, mixed>>
     */
    private static function contract(array $nodes): array
    {
        $text = static fn (?string $value): ?string => $value === null ? null : SummaryText::contractLines([['depth' => 0, 'text' => $value]])[0]['text'];

        return array_map(static fn (array $node): array => [...$node, 'text' => $text($node['text']), 'branches' => array_map(
            static fn (array $branch): array => [...$branch, 'label' => $text($branch['label']), 'nodes' => self::contract($branch['nodes'])],
            $node['branches'],
        )], $nodes);
    }

    /**
     * Tabelle des Datensatzes, für den die Definition läuft (`trigger.on: record`), sonst null.
     *
     * @param  array<string, mixed>  $document
     */
    private static function recordTable(array $document): ?string
    {
        $trigger = is_array($document['trigger'] ?? null) ? $document['trigger'] : [];

        return ($trigger['on'] ?? null) === ProcessFormat::ON_RECORD && is_string($trigger['table'] ?? null) ? $trigger['table'] : null;
    }

    /**
     * Bedingung eines Blocks im Wortlaut, als eingeklappte „Genaue Bedingung“ unter seinem Satz.
     *
     * @param  array<mixed>  $block
     */
    private static function detail(array $block): ?string
    {
        $formula = match ($block['block'] ?? null) {
            ProcessFormat::SELECT => $block['where'] ?? null,
            ProcessFormat::WAIT => $block['when'] ?? null,
            ProcessFormat::IF => $block['condition'] ?? null,
            ProcessFormat::REPEAT => $block['until'] ?? null,
            ProcessFormat::COMMAND => in_array($block['command'] ?? null, [ProcessFormat::UPDATE_WHERE, ProcessFormat::CREATE_EACH, ProcessFormat::EXPORT_START], true) ? ($block['where'] ?? null) : null,
            default => null,
        };

        return is_string($formula) && trim($formula) !== '' ? trim($formula) : null;
    }

    /**
     * Satz eines Blocks, gross begonnen. Im Protokoll ($protocol) stehen die Bedingungen von `if` und `repeat` im Satz,
     * weil es dort keine „Genaue Bedingung“ gibt.
     *
     * @param  array<mixed>  $block
     */
    private function sentence(array $block, ?string $hitTable, bool $protocol = false): ?string
    {
        $text = match ($block['block'] ?? null) {
            ProcessFormat::SELECT => $this->select($block),
            ProcessFormat::PREVIEW => array_filter((array) ($block['show'] ?? []), 'is_string') === []
                ? (string) __('processes.summary.preview_plain')
                : (string) __('processes.summary.preview', ['fields' => $this->text->fields($block['show'] ?? [], $hitTable)]),
            // Die Vorgabe „weiter mit dem nächsten Treffer“ steht nicht da, nur die Abweichung.
            ProcessFormat::FOREACH => in_array($block['on_error'] ?? null, ['pause', 'fail'], true)
                ? (string) __('processes.summary.foreach_on_error', ['action' => __('processes.summary.on_error.'.$block['on_error'])])
                : (string) __('processes.summary.foreach'),
            ProcessFormat::IF => $protocol
                ? (string) __('processes.summary.if', ['condition' => (string) ($block['condition'] ?? '')])
                : (string) __('processes.summary.if_detail'),
            ProcessFormat::COMMAND => $this->command($block, $hitTable),
            // Prozesse (B-142 P3.1).
            ProcessFormat::WAIT => $this->wait($block, $hitTable),
            ProcessFormat::HUMAN => $this->human($block, $hitTable),
            ProcessFormat::FAIL => (string) __('processes.summary.fail', ['message' => SummaryText::text($block['message'] ?? null)]),
            ProcessFormat::END => (string) __('processes.summary.end'),
            // B-142 P3.4a.
            ProcessFormat::REPEAT => $protocol
                ? (string) __('processes.summary.repeat', ['until' => (string) ($block['until'] ?? '')])
                : (string) __('processes.summary.repeat_detail'),
            ProcessFormat::CALL => $this->call($block, $hitTable),
            default => null,
        };

        return $text === null ? null : mb_ucfirst($text);
    }

    /**
     * „Wartet, bis Rolle „Einkauf“ „…“ freigibt oder ablehnt. Längstens bis …“ (B-142 P3.3); beim Eingeben mit den
     * Angaben, bei `as` mit dem Namen des Ergebnisses.
     *
     * @param  array<mixed>  $block
     */
    private function human(array $block, ?string $hitTable): string
    {
        $input = ($block['kind'] ?? null) === 'input';
        $kind = in_array($block['kind'] ?? null, ProcessFormat::HUMAN_KINDS, true) ? (string) $block['kind'] : 'approve';
        $text = __('processes.summary.human_'.$kind, [
            'to' => $this->recipients((array) ($block['to'] ?? []), $hitTable),
            'title' => SummaryText::text($block['title'] ?? null),
        ]);

        $fields = array_values(array_filter(array_map(
            static fn (mixed $field): ?string => is_array($field) && is_string($field['name'] ?? null) ? SummaryText::quote(SummaryText::text($field['label'] ?? null, $field['name'])) : null,
            $input ? (array) ($block['fields'] ?? []) : [],
        )));

        if ($fields !== []) {
            $text .= ' '.__('processes.summary.human_fields', ['fields' => implode(', ', $fields)]);
        }

        $text .= $this->taskRecord($block, $hitTable).$this->deadline($block['timeout'] ?? null, 'timeout', $hitTable);

        return is_string($block['as'] ?? null) ? $text.' '.__('processes.summary.report_as', ['as' => $block['as']]) : $text;
    }

    /**
     * Datensatz einer Aufgabe als Zusatz (B-298/E1): „ Zum Datensatz „Rechnung“ (Parameter).“; ohne `record` nichts.
     *
     * @param  array<mixed>  $block
     */
    private function taskRecord(array $block, ?string $hitTable): string
    {
        return is_string($block['record'] ?? null) && trim($block['record']) !== ''
            ? ' '.__('processes.summary.task_record', ['record' => $this->text->record($block['record'], $hitTable)])
            : '';
    }

    /**
     * Frist als Zusatz: „ Längstens bis „Fällig am“.“ bzw. „ Längstens 5 Tage.“ ($key `timeout`), „ Fällig bis …“
     * ($key `due`). Leer, wenn es keine gibt.
     */
    private function deadline(mixed $timeout, string $key, ?string $hitTable): string
    {
        if (is_string($timeout)) {
            return ' '.__("processes.summary.{$key}_until", ['until' => $this->text->term($timeout, $hitTable)]);
        }

        if (is_array($timeout) && is_string($unit = array_key_first($timeout)) && isset(ProcessFormat::WAIT_UNITS[$unit]) && is_int($timeout[$unit])) {
            return ' '.trans_choice("processes.summary.{$key}_{$unit}", $timeout[$unit], ['count' => $timeout[$unit]]);
        }

        return '';
    }

    /**
     * „Startet den Prozess „Zahlung überwachen“ und wartet, bis er endet. Für den Datensatz „Rechnung“. Mit „Tage“ auf
     * 10.“ (B-142 P3.4a); bei `as` mit dem Ergebnis, bei `on_error: continue` mit dem Hinweis.
     *
     * @param  array<mixed>  $block
     */
    private function call(array $block, ?string $hitTable): string
    {
        $key = is_string($block['process'] ?? null) ? $block['process'] : '';
        $target = ProcessDefinition::startTarget(null, $key);
        $waits = (bool) ($block['wait'] ?? true);
        $text = __($waits ? 'processes.summary.call_wait' : 'processes.summary.call', ['process' => $key === '' ? '–' : ($target?->displayName() ?? $key)]);

        if (isset($block['record'])) {
            $text .= ' '.__('processes.summary.call_record', ['record' => $this->text->record($block['record'], $hitTable)]);
        }

        if (is_array($block['params'] ?? null) && $block['params'] !== []) {
            $declared = (array) (($target?->currentVersion() ?? $target?->latestVersion())?->document()['params'] ?? []);
            $text .= ' '.__('processes.summary.call_params', ['params' => $this->text->arguments($block['params'], $declared, $hitTable)]);
        }

        if ($waits && ($block['on_error'] ?? null) === 'continue') {
            $text .= ' '.__('processes.summary.call_continue');
        }

        return is_string($block['as'] ?? null) ? $text.' '.__('processes.summary.report_as', ['as' => $block['as']]) : $text;
    }

    /**
     * Fest gewählte Personen (B-262) mit Namen, in der Reihenfolge der Liste; eine unbekannte als `#id`. Nur für die
     * Oberfläche: Die Zusammenfassung geht nicht an ein Modell.
     *
     * @param  array<mixed>  $to
     */
    public static function people(array $to): ?string
    {
        $ids = FixedRecipients::ids($to);
        $names = FixedRecipients::names($ids);

        return $ids === [] ? null : implode(', ', array_map(static fn (int $id): string => $names[$id] ?? '#'.$id, $ids));
    }

    /**
     * Empfänger in Worten; `user` ist eine Formel, meist ein Benutzerfeld des Treffers (dann mit seiner Bezeichnung).
     *
     * @param  array<mixed>  $to
     */
    private function recipients(array $to, ?string $hitTable = null): string
    {
        return implode(', ', array_filter([
            ($to['starter'] ?? false) ? __('processes.summary.to.starter') : null,
            isset($to['role']) ? __('processes.summary.to.role', ['role' => (string) $to['role']]) : null,
            isset($to['user']) ? __('processes.summary.to.user', ['user' => $this->text->term((string) $to['user'], $hitTable)]) : null,
            self::people($to) !== null ? __('processes.summary.to.users', ['people' => self::people($to)]) : null,
            isset($to['address']) ? __('processes.summary.to.address', ['address' => (string) $to['address']]) : null,
        ])) ?: '–';
    }

    /**
     * „Wartet 10 Tage.“ bzw. „Wartet bis „Stichtag“.“; eine gerechnete Formel im Wortlaut.
     *
     * @param  array<mixed>  $block
     */
    private function wait(array $block, ?string $hitTable = null): string
    {
        // Wartepunkt auf einen Datensatz (B-142 P3.2): „Wartet, bis „Rechnungen“ die Bedingung erfüllt, längstens bis …“
        if (isset($block['when'])) {
            $table = is_string($block['table'] ?? null) ? $block['table'] : $hitTable;
            $text = isset($block['record'])
                ? __('processes.summary.wait_when_other', ['record' => $this->text->record($block['record'], $hitTable)])
                : __('processes.summary.wait_when', ['table' => $this->text->table($table)]);

            return $text.$this->deadline($block['timeout'] ?? null, 'timeout', $table);
        }

        $for = is_array($block['for'] ?? null) ? $block['for'] : [];
        $unit = array_key_first($for);

        if (is_string($unit) && isset(ProcessFormat::WAIT_UNITS[$unit]) && is_int($for[$unit])) {
            return trans_choice('processes.summary.wait_'.$unit, $for[$unit], ['count' => $for[$unit]]);
        }

        return (string) __('processes.summary.wait_until', ['until' => is_string($block['until'] ?? null) ? $this->text->term($block['until'], $hitTable) : '…']);
    }

    /**
     * Auslöser als eigener Baustein mit Arten (WORKFLOWS.md §9 Nr. 1): für einen Datensatz beim Speichern („Startet
     * für einen Datensatz von „Rechnungen“, wenn er angelegt oder geändert wird (bei Änderung von „Status“) und die
     * Bedingung gilt.“), für einen Datensatz aus einer Regel, sonst von Hand. Der Zeitplan steht nicht im Dokument.
     *
     * @param  array<string, mixed>  $document
     * @return array{depth: int, text: string, detail?: string}
     */
    private function trigger(array $document): array
    {
        $table = self::recordTable($document);

        if ($table === null) {
            return ['depth' => 0, 'text' => (string) __('processes.summary.trigger_manual')];
        }

        $trigger = (array) $document['trigger'];
        $events = array_values(array_intersect(ProcessFormat::TRIGGER_EVENTS, (array) ($trigger['events'] ?? [])));
        $when = trim(is_string($trigger['when'] ?? null) ? $trigger['when'] : '');

        // Start von Hand am Datensatz (B-272 W1): als eigener Satz hinter dem Auslöser.
        $manual = ($trigger[ProcessFormat::MANUAL_START] ?? false) === true ? ' '.__('processes.summary.trigger_manual_record') : '';

        if ($events === []) {
            return ['depth' => 0, 'text' => (string) __($manual === '' ? 'processes.summary.trigger_rule' : 'processes.summary.trigger_record_manual', ['table' => $this->text->table($table)])];
        }

        $fields = array_values(array_filter((array) ($trigger['fields'] ?? []), 'is_string'));
        $text = __('processes.summary.trigger', [
            'table' => $this->text->table($table),
            'events' => implode(' '.__('processes.summary.or').' ', array_map(static fn (string $event): string => (string) __('processes.summary.trigger_events.'.$event), $events)),
        ]).($fields === [] ? '' : ' '.__('processes.summary.trigger_fields', ['fields' => $this->text->fields($fields, $table)]))
            .($when === '' ? '' : ' '.__('processes.summary.trigger_when'))
            .$manual;

        return $when === '' ? ['depth' => 0, 'text' => $text] : ['depth' => 0, 'text' => $text, 'detail' => $when];
    }

    /** @param  array<string, mixed>  $block */
    private function select(array $block): string
    {
        $table = $this->text->table($block['table'] ?? null);
        $where = trim((string) ($block['where'] ?? ''));
        $text = __($where === '' ? 'processes.summary.select_all' : 'processes.summary.select', ['table' => $table]);
        $order = array_filter((array) ($block['order'] ?? []), 'is_string');

        return $order === [] ? $text : $text.' '.__('processes.summary.order', ['fields' => $this->text->fields($order, is_string($block['table'] ?? null) ? $block['table'] : null)]);
    }

    /** @param  array<string, mixed>  $block */
    private function command(array $block, ?string $hitTable): ?string
    {
        $command = $block['command'] ?? null;

        if (! is_string($command)) {
            return null;
        }

        if ($command === 'notify') {
            $title = SummaryText::text($block['title'] ?? null);

            return __($title === '' ? 'processes.summary.notify' : 'processes.summary.notify_title', ['to' => $this->recipients((array) ($block['to'] ?? []), $hitTable), 'title' => $title]);
        }

        // E-Mail nach aussen (B-142 P4.1, Nr. 91): heikel, darum mit Hinweis.
        if ($command === ProcessFormat::MAIL) {
            $attach = array_values(array_filter((array) ($block['attach'] ?? []), 'is_string'));

            return __('processes.summary.mail', ['to' => $this->recipients((array) ($block['to'] ?? []), $hitTable), 'subject' => SummaryText::text($block['subject'] ?? null)])
                .($attach === [] ? '' : ' '.__('processes.summary.mail_attach', ['files' => implode(', ', $attach)]))
                .' '.__('processes.summary.sensitive');
        }

        // Dateien und Auswertungen (B-142 P4.2, Nr. 92).
        if ($command === ProcessFormat::REPORT_RUN) {
            $report = is_string($block['report'] ?? null) ? Report::query()->keyed($block['report'])->value('name') : null;
            $text = __('processes.summary.report_run', ['report' => $report ?? (string) ($block['report'] ?? '?')]);

            return is_string($block['as'] ?? null) ? $text.' '.__('processes.summary.report_as', ['as' => $block['as']]) : $text;
        }

        if ($command === ProcessFormat::FILE_ATTACH || $command === ProcessFormat::FILE_DETACH) {
            return $this->file($block, $command, $hitTable);
        }

        // Arbeiten starten (B-142 P4.3, Nr. 93).
        if (in_array($command, ProcessFormat::WORK_COMMANDS, true)) {
            return $this->work($block, $command, $hitTable);
        }

        // Strukturbefehle (B-142 P4.4, Nr. 94): Ändern und Löschen sind heikel.
        if (in_array($command, ProcessFormat::STRUCTURE_COMMANDS, true)) {
            return $this->structure($block, $command);
        }

        // To-do in „Meine Aufgaben“ (B-142 P3.3), mit Frist.
        if ($command === ProcessFormat::TASK) {
            return __('processes.summary.task', ['to' => $this->recipients((array) ($block['to'] ?? []), $hitTable), 'title' => SummaryText::text($block['title'] ?? null)])
                .$this->taskRecord($block, $hitTable).$this->deadline($block['timeout'] ?? null, 'due', $hitTable);
        }

        $table = is_string($block['table'] ?? null) ? $block['table'] : null;
        $onHit = $command !== 'record.create' && ($table === null || $table === $hitTable) && ! isset($block['record']);
        $values = is_array($block['values'] ?? null) ? $block['values'] : [];
        // Welcher Datensatz (B-142 P5.3b): der Treffer, der genannte (`record`) oder einer der Tabelle.
        $key = $onHit ? 'hit' : (isset($block['record']) ? 'record' : 'other');
        $target = ['table' => $this->text->table($table ?? $hitTable), 'record' => $this->text->record($block['record'] ?? null, $hitTable)];

        return match ($command) {
            'record.create' => __('processes.summary.create', ['table' => $this->text->table($table), 'fields' => $this->text->values($values, $table, $hitTable)]),
            'record.update' => __('processes.summary.update.'.$key, [...$target, 'fields' => $this->text->values($values, $table ?? $hitTable, $hitTable)]),
            'record.delete' => __('processes.summary.delete.'.$key, $target),
            'record.restore' => __('processes.summary.restore.'.$key, $target),
            ProcessFormat::UPDATE_WHERE => __('processes.summary.update_where', ['table' => $this->text->table($table), 'fields' => $this->text->values($values, $table, $hitTable)]),
            ProcessFormat::CREATE_EACH => $this->createEach($block, $table, $values),
            ProcessFormat::DOCUMENT => $this->document($block, $hitTable),
            // Rückfall: die Bezeichnung des Befehls aus der Registry, sonst sein Schlüssel.
            default => __('processes.summary.command', ['command' => app(CommandRegistry::class)->has($command) ? app(CommandRegistry::class)->get($command)->label() : $command]),
        };
    }

    /**
     * „hängt an „Belege“ des Treffers das Ergebnis von @bericht an.“ bzw. „löst alle Dateien aus „Belege“ in „Rechnungen“.“
     *
     * @param  array<string, mixed>  $block
     */
    private function file(array $block, string $command, ?string $hitTable): string
    {
        $table = is_string($block['table'] ?? null) ? $block['table'] : null;
        $key = ($table === null || $table === $hitTable) && ! isset($block['record']) ? 'hit' : 'other';
        $field = $this->text->fields([$block['field'] ?? ''], $table ?? $hitTable);
        $record = isset($block['record']) ? ' '.__('processes.summary.file_record', ['record' => $this->text->record($block['record'], $hitTable)]) : '';

        if ($command === ProcessFormat::FILE_DETACH) {
            $files = is_string($block['name'] ?? null) ? __('processes.summary.file_named', ['name' => $block['name']]) : __('processes.summary.file_all');

            return __('processes.summary.file_detach.'.$key, ['files' => $files, 'field' => $field, 'table' => $this->text->table($table ?? $hitTable)]).$record;
        }

        $from = is_array($block['from'] ?? null) ? $block['from'] : null;
        $source = match (true) {
            $from !== null && is_string($from['name'] ?? null) => __('processes.summary.file_source.from_name', ['name' => $from['name'], 'field' => $this->text->fields([$from['field'] ?? ''], $from['table'] ?? $hitTable), 'table' => $this->text->table($from['table'] ?? $hitTable)]),
            $from !== null => __('processes.summary.file_source.from', ['field' => $this->text->fields([$from['field'] ?? ''], $from['table'] ?? $hitTable), 'table' => $this->text->table($from['table'] ?? $hitTable)]),
            default => __('processes.summary.file_source.report', ['name' => (string) ($block['report'] ?? '?')]),
        };
        $text = __('processes.summary.file_attach.'.$key, ['source' => $source, 'field' => $field, 'table' => $this->text->table($table ?? $hitTable)]).$record;

        return ($block['replace'] ?? false) === true ? $text.' '.__('processes.summary.file_replace') : $text;
    }

    /**
     * „exportiert „Kunden“ (nach einer Bedingung) als Excel und wartet darauf; Ergebnis als @export.“
     *
     * @param  array<string, mixed>  $block
     */
    private function work(array $block, string $command, ?string $hitTable): string
    {
        $text = match ($command) {
            ProcessFormat::EXPORT_START => __(trim((string) ($block['where'] ?? '')) === '' ? 'processes.summary.export_start' : 'processes.summary.export_start_where', [
                'table' => $this->text->table($block['table'] ?? null),
                'format' => ExportFormat::tryFrom((string) ($block['format'] ?? 'xlsx'))?->label() ?? (string) $block['format'],
            ]),
            ProcessFormat::IMPORT_START => __('processes.summary.import_start', [
                'table' => $this->text->table($block['table'] ?? null),
                'field' => $this->text->fields([((array) ($block['from'] ?? []))['field'] ?? ''], ((array) ($block['from'] ?? []))['table'] ?? $hitTable),
                'source' => $this->text->table(((array) ($block['from'] ?? []))['table'] ?? $hitTable),
            ]),
            default => __('processes.summary.work_start', ['work' => $this->workLabel($block['type'] ?? null)]),
        };

        if (($block['wait'] ?? false) === true) {
            $text = rtrim($text, '.').' '.__('processes.summary.work_wait');

            if (($block['on_error'] ?? null) === 'continue') {
                $text .= ' '.__('processes.summary.work_continue');
            }
        }

        // Felder des Exports (B-142 P5.3b); ohne Angabe alle.
        if ($command === ProcessFormat::EXPORT_START && array_filter((array) ($block['fields'] ?? []), 'is_string') !== []) {
            $text .= ' '.__('processes.summary.export_fields', ['fields' => $this->text->fields($block['fields'], is_string($block['table'] ?? null) ? $block['table'] : null)]);
        }

        if (is_string($block['as'] ?? null)) {
            $text .= ' '.__('processes.summary.report_as', ['as' => $block['as']]);
        }

        if ($command === ProcessFormat::WORK_START && app(CommandRisk::class)->sensitive($command, $block)) {
            $text .= ' '.__('processes.summary.sensitive');
        }

        return $text;
    }

    /**
     * „legt die Auswertung „Präsenz {{param(semester)}}“ an (Kopie von „Präsenz“); Ergebnis als @neu.“ bzw. „ändert den
     * Menüeintrag „Berichte“. Ändert: Bezeichnung. (Ändert die Struktur der App, lässt sich nicht zurücknehmen.)“
     *
     * @param  array<string, mixed>  $block
     */
    private function structure(array $block, string $command): string
    {
        $report = static fn (mixed $key): string => (is_string($key) && ! str_starts_with($key, '@') ? Report::query()->keyed($key)->value('name') : null) ?? (is_scalar($key) ? (string) $key : '?');
        $menu = static fn (mixed $key): string => (string) ((is_string($key) ? Menu::query()->keyed($key)->first()?->getTranslation('label', app()->getLocale()) : null) ?? (is_scalar($key) ? $key : '?'));

        $text = match ($command) {
            ProcessFormat::REPORT_CREATE => __(isset($block['from']) ? 'processes.summary.report_create_from' : 'processes.summary.report_create', ['report' => (string) ($block['name'] ?? '?'), 'from' => $report($block['from'] ?? null)]),
            ProcessFormat::REPORT_UPDATE => __('processes.summary.report_update', ['report' => $report($block['report'] ?? null)]),
            ProcessFormat::REPORT_DELETE => __('processes.summary.report_delete', ['report' => $report($block['report'] ?? null)]),
            ProcessFormat::MENU_CREATE => __(isset($block['report']) ? 'processes.summary.menu_create_report' : (isset($block['table']) ? 'processes.summary.menu_create_table' : 'processes.summary.menu_create'), [
                'menu' => SummaryText::text($block['label'] ?? null, '?'), 'report' => $report($block['report'] ?? null), 'table' => $this->text->table($block['table'] ?? null),
            ]),
            default => __('processes.summary.menu_update', ['menu' => $menu($block['menu'] ?? null)]),
        };

        // Was sich ändert (B-142 P5.3b): die Angaben des Blocks ausser seinem Ziel.
        if ($command === ProcessFormat::REPORT_UPDATE || $command === ProcessFormat::MENU_UPDATE) {
            $changes = array_values(array_intersect(['name', 'label', 'description', 'shared', 'definition', 'parent', 'icon', 'position'], array_keys($block)));

            if ($changes !== []) {
                $text .= ' '.__('processes.summary.changes', ['what' => implode(', ', array_map(static fn (string $key): string => (string) __('processes.summary.change.'.$key), $changes))]);
            }
        }

        if (is_string($block['as'] ?? null)) {
            $text .= ' '.__('processes.summary.report_as', ['as' => $block['as']]);
        }

        if (app(CommandRisk::class)->sensitive($command, $block)) {
            $text .= ' '.__('processes.summary.structure_sensitive');
        }

        return $text;
    }

    private function workLabel(mixed $key): string
    {
        $registry = app(WorkRegistry::class);

        return is_string($key) && $registry->has($key) ? $registry->labelOf($registry->get($key)) : (is_scalar($key) ? (string) $key : '?');
    }

    /**
     * „Je „Lieferungen“ des Treffers (nach einer Bedingung) legt in „Positionen“ einen Datensatz an (…); setzt danach
     * am Kind …“
     *
     * @param  array<string, mixed>  $block
     * @param  array<mixed>  $values
     */
    private function createEach(array $block, ?string $table, array $values): string
    {
        $children = is_string($block['children'] ?? null) ? $block['children'] : null;
        $text = __(trim((string) ($block['where'] ?? '')) === '' ? 'processes.summary.create_each' : 'processes.summary.create_each_where', [
            'children' => $this->text->table($children),
            'table' => $this->text->table($table),
            'fields' => $this->text->values($values, $table, $children),
        ]);
        $then = is_array($block['then'] ?? null) ? $block['then'] : [];

        return $then === [] ? $text : $text.' '.__('processes.summary.create_each_then', ['fields' => $this->text->values($then, $children, $children)]);
    }

    /**
     * „Erzeugt das Dokument „Rechnung“ für den Treffer; legt es im Datensatz ab; fasst alle zu einem PDF zusammen.“
     *
     * @param  array<string, mixed>  $block
     */
    private function document(array $block, ?string $hitTable): string
    {
        $template = is_string($block['template'] ?? null) ? $block['template'] : '?';
        $record = is_string($block['record'] ?? null) ? trim($block['record']) : null;
        $text = $record === null
            ? __('processes.summary.document.hit', ['template' => $template])
            : __('processes.summary.document.other', ['template' => $template, 'record' => $this->text->record($record, $hitTable)]);

        if (($block['store'] ?? false) === true) {
            $text .= ' '.__('processes.summary.document.store');
        }

        if (is_string($block['collect'] ?? null) && in_array($block['collect'], ProcessFormat::COLLECT, true)) {
            $text .= ' '.__('processes.summary.document.collect_'.$block['collect']);
        }

        // Versand an die Adresse der Vorlage (B-142 P4.1, Nr. 91): heikel.
        if (($block['send'] ?? false) === true) {
            $text .= ' '.__('processes.summary.document.send').' '.__('processes.summary.sensitive');
        }

        return $text;
    }

    /** @param  array<string, mixed>  $param */
    private function param(array $param): string
    {
        $type = (string) ($param['type'] ?? '');
        $name = (string) ($param['name'] ?? '?');
        $kind = match (true) {
            $type === ProcessFormat::RECORD_PARAM && is_string($param['table'] ?? null) => __('processes.summary.param_record', ['table' => $this->text->table($param['table'])]),
            in_array($type, ProcessFormat::PARAM_TYPES, true) => __('processes.ui.param_types.'.$type),
            default => $type,
        };
        // Auswahlliste (B-236, B-272 W1): die Werte bzw. das Auswahlfeld.
        $source = $param[ProcessFormat::OPTIONS_OF] ?? null;
        $choices = ParamOptions::choices($param);
        $kind .= match (true) {
            is_array($source) => ', '.__('processes.summary.param_options_of', ['field' => $this->text->fields([(string) ($source['field'] ?? '')], is_string($source['table'] ?? null) ? $source['table'] : null)]),
            $choices !== null => ', '.__('processes.summary.param_options', ['values' => implode(', ', $choices)]),
            default => '',
        };
        $default = $param['default'] ?? null;

        return SummaryText::quote($this->text->paramLabel($name)).' ('.$kind.(is_scalar($default) ? ', '.__('processes.summary.default', ['default' => $this->text->value((string) $default)]) : '').')';
    }
}
