<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\CommandRisk;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Export\ExportFormat;
use App\DynamicData\Schema\FieldType;
use App\Models\CustomField;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Support\Translations;
use App\Work\WorkRegistry;

/**
 * Zusammenfassung einer Definition in Sätzen, ohne KI (PROCESSES.md §12): je Block ein Satz, eingerückt nach
 * Verschachtelung. Läuft auch auf ungültigen Entwürfen; was sich nicht lesen lässt, fällt weg. Zuerst steht die
 * Beschreibung der Definition; die Bedingung der Auswahl folgt nur als eingeklappte „Genaue Bedingung“ (`detail`).
 * Feste Werte erscheinen im Klartext (Auswahlwerte mit Bezeichnung, Parameter mit ihrer Bezeichnung, today() als
 * „heute“), andere Formeln, wie sie geschrieben sind.
 */
final class ProcessSummary
{
    /** @var array<string, string> Name => Bezeichnung der Parameter der gerade beschriebenen Definition */
    private array $params = [];

    public function __construct(private readonly CustomTableLookup $lookup) {}

    /**
     * @param  array<string, mixed>  $document
     * @return list<array{depth: int, text: string, detail?: string}>
     */
    public function lines(array $document, ?string $description = null): array
    {
        $lines = [];
        $params = array_values(array_filter((array) ($document['params'] ?? []), 'is_array'));
        $this->params = [];

        foreach ($params as $param) {
            if (is_string($param['name'] ?? null)) {
                $this->params[$param['name']] = Translations::pick(is_array($param['label'] ?? null) || is_string($param['label'] ?? null) ? $param['label'] : null, $param['name']);
            }
        }

        if (filled($description)) {
            $lines[] = ['depth' => 0, 'text' => trim((string) $description)];
        }

        // Prozess, der für einen Datensatz läuft (B-142 P3.2, Nr. 87): zuerst, wodurch er startet.
        $trigger = is_array($document['trigger'] ?? null) ? $document['trigger'] : [];
        $recordTable = ($trigger['on'] ?? null) === ProcessFormat::ON_RECORD && is_string($trigger['table'] ?? null) ? $trigger['table'] : null;

        if ($recordTable !== null) {
            $lines[] = $this->trigger($trigger, $recordTable);
        }

        if ($params !== []) {
            $lines[] = ['depth' => 0, 'text' => __('processes.summary.params', ['params' => implode(', ', array_map($this->param(...), $params))])];
        }

        $this->blocks((array) ($document['steps'] ?? []), 0, $recordTable, $lines);
        $limits = (array) ($document['limits'] ?? []);

        foreach (['max_records' => 'records', 'max_notifications' => 'notifications', 'max_mails' => 'mails', 'expire_hours' => 'expire'] as $key => $kind) {
            if (isset($limits[$key]) && is_numeric($limits[$key])) {
                $lines[] = ['depth' => 0, 'text' => __('processes.summary.limit.'.$kind, ['limit' => (int) $limits[$key]])];
            }
        }

        return $lines;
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
        $walk = function (array $blocks, ?string $hitTable) use (&$walk, &$texts): void {
            foreach ($blocks as $block) {
                if (! is_array($block)) {
                    continue;
                }

                if (is_string($block['id'] ?? null)) {
                    $texts[$block['id']] = (string) $this->sentence($block, $hitTable);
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
        $walk((array) ($document['steps'] ?? []), null);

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
     * @param  array<mixed>  $blocks
     * @param  list<array{depth: int, text: string, detail?: string}>  $lines
     */
    private function blocks(array $blocks, int $depth, ?string $hitTable, array &$lines): void
    {
        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $text = $this->sentence($block, $hitTable);

            if ($text === null) {
                continue;
            }

            $where = trim((string) ($block['where'] ?? ''));
            $withDetail = ($block['block'] ?? null) === ProcessFormat::SELECT
                || in_array($block['command'] ?? null, [ProcessFormat::UPDATE_WHERE, ProcessFormat::CREATE_EACH], true);
            // Wartepunkt auf einen Datensatz: die Bedingung im Wortlaut als „Genaue Bedingung“.
            if (($block['block'] ?? null) === ProcessFormat::WAIT && is_string($block['when'] ?? null)) {
                [$withDetail, $where] = [true, trim($block['when'])];
            }

            $lines[] = $withDetail && $where !== ''
                ? ['depth' => $depth, 'text' => $text, 'detail' => $where]
                : ['depth' => $depth, 'text' => $text];

            if (($block['block'] ?? null) === ProcessFormat::SELECT && is_string($block['table'] ?? null)) {
                $hitTable = $block['table'];
            }

            if (($block['block'] ?? null) === ProcessFormat::FOREACH) {
                $this->blocks((array) ($block['do'] ?? []), $depth + 1, $hitTable, $lines);
            }

            // Aufgabe für Menschen (B-142 P3.3): bei Fristablauf der Zweig, ohne Zweig eine Erinnerung.
            if (($block['block'] ?? null) === ProcessFormat::HUMAN && isset($block['timeout'])) {
                if (is_array($block['on_timeout'] ?? null) && $block['on_timeout'] !== []) {
                    $lines[] = ['depth' => $depth, 'text' => (string) __('processes.summary.on_timeout')];
                    $this->blocks($block['on_timeout'], $depth + 1, $hitTable, $lines);
                } else {
                    $lines[] = ['depth' => $depth, 'text' => (string) __('processes.summary.human_reminder')];
                }
            }

            // Frist eines Wartepunkts auf einen Datensatz (B-142 P3.2): was dann geschieht, eingerückt darunter.
            if (($block['block'] ?? null) === ProcessFormat::WAIT && isset($block['when'])) {
                if (is_array($block['on_timeout'] ?? null) && $block['on_timeout'] !== []) {
                    $lines[] = ['depth' => $depth, 'text' => (string) __('processes.summary.on_timeout')];
                    $this->blocks($block['on_timeout'], $depth + 1, $hitTable, $lines);
                } elseif (isset($block['timeout'])) {
                    $lines[] = ['depth' => $depth, 'text' => (string) __('processes.summary.timeout_fails')];
                }
            }

            // Wiederholung (B-142 P3.4a): die Schritte eingerückt, danach was bei erreichter Höchstzahl geschieht.
            if (($block['block'] ?? null) === ProcessFormat::REPEAT) {
                $this->blocks((array) ($block['steps'] ?? []), $depth + 1, $hitTable, $lines);
                $max = is_int($block['max'] ?? null) ? $block['max'] : ProcessFormat::REPEAT_MAX;

                if (is_array($block['on_max'] ?? null) && $block['on_max'] !== []) {
                    $lines[] = ['depth' => $depth, 'text' => trans_choice('processes.summary.on_max', $max, ['max' => $max])];
                    $this->blocks($block['on_max'], $depth + 1, $hitTable, $lines);
                } else {
                    $lines[] = ['depth' => $depth, 'text' => trans_choice('processes.summary.repeat_fails', $max, ['max' => $max])];
                }
            }

            if (($block['block'] ?? null) === ProcessFormat::IF) {
                $this->blocks((array) ($block['then'] ?? []), $depth + 1, $hitTable, $lines);

                if (is_array($block['else'] ?? null) && $block['else'] !== []) {
                    $lines[] = ['depth' => $depth, 'text' => (string) __('processes.summary.else')];
                    $this->blocks($block['else'], $depth + 1, $hitTable, $lines);
                }
            }
        }
    }

    /** @param  array<mixed>  $block */
    private function sentence(array $block, ?string $hitTable): ?string
    {
        return match ($block['block'] ?? null) {
            ProcessFormat::SELECT => $this->select($block),
            ProcessFormat::PREVIEW => (string) __('processes.summary.preview', ['fields' => $this->fields($block['show'] ?? [], $hitTable)]),
            ProcessFormat::FOREACH => (string) __('processes.summary.foreach'),
            ProcessFormat::IF => (string) __('processes.summary.if', ['condition' => (string) ($block['condition'] ?? '')]),
            ProcessFormat::COMMAND => $this->command($block, $hitTable),
            // Prozesse (B-142 P3.1).
            ProcessFormat::WAIT => $this->wait($block, $hitTable),
            ProcessFormat::HUMAN => $this->human($block),
            ProcessFormat::FAIL => (string) __('processes.summary.fail', ['message' => is_string($block['message'] ?? null) ? $block['message'] : '']),
            ProcessFormat::END => (string) __('processes.summary.end'),
            // B-142 P3.4a.
            ProcessFormat::REPEAT => (string) __('processes.summary.repeat', ['until' => (string) ($block['until'] ?? '')]),
            ProcessFormat::CALL => $this->call($block),
            default => null,
        };
    }

    /**
     * „Wartet, bis Rolle „Einkauf“ freigibt (Aufgabe „…“), längstens bis …“ (B-142 P3.3); bei `as` mit dem Namen des
     * Ergebnisses.
     *
     * @param  array<mixed>  $block
     */
    private function human(array $block): string
    {
        $title = $block['title'] ?? '';
        $text = __('processes.summary.human_'.(($block['kind'] ?? null) === 'input' ? 'input' : 'approve'), [
            'to' => $this->recipients((array) ($block['to'] ?? [])),
            'title' => is_array($title) ? Translations::pick($title) : (string) $title,
        ]);
        $timeout = $block['timeout'] ?? null;

        if (is_string($timeout)) {
            $text .= ' '.__('processes.summary.timeout_until', ['until' => $timeout]);
        } elseif (is_array($timeout) && is_string($unit = array_key_first($timeout)) && isset(ProcessFormat::WAIT_UNITS[$unit]) && is_int($timeout[$unit])) {
            $text .= ' '.trans_choice('processes.summary.timeout_'.$unit, $timeout[$unit], ['count' => $timeout[$unit]]);
        }

        return is_string($block['as'] ?? null) ? $text.' '.__('processes.summary.human_as', ['name' => '@'.$block['as']]) : $text;
    }

    /**
     * „Startet den Prozess „Zahlung überwachen“ und wartet, bis er endet.“ (B-142 P3.4a); bei `as` mit dem Ergebnis.
     *
     * @param  array<mixed>  $block
     */
    private function call(array $block): string
    {
        $key = is_string($block['process'] ?? null) ? $block['process'] : '';
        $name = $key === '' ? '–' : (ProcessDefinition::startTarget(null, $key)?->displayName() ?? $key);
        $text = __(($block['wait'] ?? true) ? 'processes.summary.call_wait' : 'processes.summary.call', ['process' => $name]);

        return is_string($block['as'] ?? null) ? $text.' '.__('processes.summary.human_as', ['name' => '@'.$block['as']]) : $text;
    }

    /** @param  array<mixed>  $to */
    private function recipients(array $to): string
    {
        return implode(', ', array_filter([
            ($to['starter'] ?? false) ? __('processes.summary.to.starter') : null,
            isset($to['role']) ? __('processes.summary.to.role', ['role' => (string) $to['role']]) : null,
            isset($to['user']) ? __('processes.summary.to.user', ['user' => (string) $to['user']]) : null,
            isset($to['address']) ? __('processes.summary.to.address', ['address' => (string) $to['address']]) : null,
        ])) ?: '–';
    }

    /**
     * „Wartet 10 Tage.“ bzw. „Wartet bis add_days(param(rechnung).faellig_am, 10).“ (die Formel im Wortlaut).
     *
     * @param  array<mixed>  $block
     */
    private function wait(array $block, ?string $hitTable = null): string
    {
        // Wartepunkt auf einen Datensatz (B-142 P3.2): „Wartet, bis „Rechnungen“ die Bedingung erfüllt, längstens bis …“
        if (isset($block['when'])) {
            $table = is_string($block['table'] ?? null) ? $block['table'] : $hitTable;
            $text = isset($block['record'])
                ? __('processes.summary.wait_when_other', ['table' => $this->table($table), 'record' => $this->value((string) (is_scalar($block['record']) ? $block['record'] : ''), null)])
                : __('processes.summary.wait_when', ['table' => $this->table($table)]);
            $timeout = $block['timeout'] ?? null;

            if (is_string($timeout)) {
                return $text.' '.__('processes.summary.timeout_until', ['until' => $timeout]);
            }

            if (is_array($timeout) && is_string($unit = array_key_first($timeout)) && isset(ProcessFormat::WAIT_UNITS[$unit]) && is_int($timeout[$unit])) {
                return $text.' '.trans_choice('processes.summary.timeout_'.$unit, $timeout[$unit], ['count' => $timeout[$unit]]);
            }

            return $text;
        }

        $for = is_array($block['for'] ?? null) ? $block['for'] : [];
        $unit = array_key_first($for);

        if (is_string($unit) && isset(ProcessFormat::WAIT_UNITS[$unit]) && is_int($for[$unit])) {
            return trans_choice('processes.summary.wait_'.$unit, $for[$unit], ['count' => $for[$unit]]);
        }

        return (string) __('processes.summary.wait_until', ['until' => is_string($block['until'] ?? null) ? $block['until'] : '…']);
    }

    /**
     * „Startet für einen Datensatz von „Rechnungen“, wenn er angelegt oder geändert wird (bei Änderung von „Status“)
     * und die Bedingung gilt.“ Ohne Ereignisse: „… wenn eine Regel ihn startet.“
     *
     * @param  array<mixed>  $trigger
     * @return array{depth: int, text: string, detail?: string}
     */
    private function trigger(array $trigger, string $table): array
    {
        $events = array_values(array_intersect(ProcessFormat::TRIGGER_EVENTS, (array) ($trigger['events'] ?? [])));
        $when = trim(is_string($trigger['when'] ?? null) ? $trigger['when'] : '');

        if ($events === []) {
            return ['depth' => 0, 'text' => (string) __('processes.summary.trigger_rule', ['table' => $this->table($table)])];
        }

        $fields = array_values(array_filter((array) ($trigger['fields'] ?? []), 'is_string'));
        $text = __('processes.summary.trigger', [
            'table' => $this->table($table),
            'events' => implode(' '.__('processes.summary.or').' ', array_map(static fn (string $event): string => (string) __('processes.summary.trigger_events.'.$event), $events)),
        ]).($fields === [] ? '' : ' '.__('processes.summary.trigger_fields', ['fields' => $this->fields($fields, $table)]))
            .($when === '' ? '' : ' '.__('processes.summary.trigger_when'));

        return $when === '' ? ['depth' => 0, 'text' => $text] : ['depth' => 0, 'text' => $text, 'detail' => $when];
    }

    /** @param  array<string, mixed>  $block */
    private function select(array $block): string
    {
        $table = $this->table($block['table'] ?? null);
        $where = trim((string) ($block['where'] ?? ''));
        $text = __($where === '' ? 'processes.summary.select_all' : 'processes.summary.select', ['table' => $table]);
        $order = array_filter((array) ($block['order'] ?? []), 'is_string');

        return $order === [] ? $text : $text.' '.__('processes.summary.order', ['fields' => $this->fields($order, is_string($block['table'] ?? null) ? $block['table'] : null)]);
    }

    /** @param  array<string, mixed>  $block */
    private function command(array $block, ?string $hitTable): ?string
    {
        $command = $block['command'] ?? null;

        if (! is_string($command)) {
            return null;
        }

        if ($command === 'notify') {
            return __('processes.summary.notify', ['to' => $this->recipients((array) ($block['to'] ?? []))]);
        }

        // E-Mail nach aussen (B-142 P4.1, Nr. 91): heikel, darum mit Hinweis.
        if ($command === ProcessFormat::MAIL) {
            $subject = $block['subject'] ?? '';

            $attach = array_values(array_filter((array) ($block['attach'] ?? []), 'is_string'));

            return __('processes.summary.mail', ['to' => $this->recipients((array) ($block['to'] ?? [])), 'subject' => is_array($subject) ? Translations::pick($subject) : (string) $subject])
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

        // To-do in „Meine Aufgaben“ (B-142 P3.3).
        if ($command === ProcessFormat::TASK) {
            $title = $block['title'] ?? '';

            return __('processes.summary.task', ['to' => $this->recipients((array) ($block['to'] ?? [])), 'title' => is_array($title) ? Translations::pick($title) : (string) $title]);
        }

        $table = is_string($block['table'] ?? null) ? $block['table'] : null;
        $onHit = $command !== 'record.create' && ($table === null || $table === $hitTable) && ! isset($block['record']);
        $values = is_array($block['values'] ?? null) ? $block['values'] : [];
        $key = $onHit ? 'hit' : 'other';

        return match ($command) {
            'record.create' => __('processes.summary.create', ['table' => $this->table($table), 'fields' => $this->values($values, $table, $hitTable)]),
            'record.update' => __('processes.summary.update.'.$key, ['table' => $this->table($table), 'fields' => $this->values($values, $table ?? $hitTable, $hitTable)]),
            'record.delete' => __('processes.summary.delete.'.$key, ['table' => $this->table($table)]),
            'record.restore' => __('processes.summary.restore.'.$key, ['table' => $this->table($table)]),
            ProcessFormat::UPDATE_WHERE => __('processes.summary.update_where', ['table' => $this->table($table), 'fields' => $this->values($values, $table, $hitTable)]),
            ProcessFormat::CREATE_EACH => $this->createEach($block, $table, $values),
            ProcessFormat::DOCUMENT => $this->document($block),
            default => __('processes.summary.command', ['command' => $command]),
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
        $field = $this->fields([$block['field'] ?? ''], $table ?? $hitTable);

        if ($command === ProcessFormat::FILE_DETACH) {
            $files = is_string($block['name'] ?? null) ? __('processes.summary.file_named', ['name' => $block['name']]) : __('processes.summary.file_all');

            return __('processes.summary.file_detach.'.$key, ['files' => $files, 'field' => $field, 'table' => $this->table($table)]);
        }

        $from = is_array($block['from'] ?? null) ? $block['from'] : null;
        $source = match (true) {
            $from !== null && is_string($from['name'] ?? null) => __('processes.summary.file_source.from_name', ['name' => $from['name'], 'field' => $this->fields([$from['field'] ?? ''], $from['table'] ?? $hitTable), 'table' => $this->table($from['table'] ?? $hitTable)]),
            $from !== null => __('processes.summary.file_source.from', ['field' => $this->fields([$from['field'] ?? ''], $from['table'] ?? $hitTable), 'table' => $this->table($from['table'] ?? $hitTable)]),
            default => __('processes.summary.file_source.report', ['name' => (string) ($block['report'] ?? '?')]),
        };
        $text = __('processes.summary.file_attach.'.$key, ['source' => $source, 'field' => $field, 'table' => $this->table($table)]);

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
                'table' => $this->table($block['table'] ?? null),
                'format' => ExportFormat::tryFrom((string) ($block['format'] ?? 'xlsx'))?->label() ?? (string) $block['format'],
            ]),
            ProcessFormat::IMPORT_START => __('processes.summary.import_start', [
                'table' => $this->table($block['table'] ?? null),
                'field' => $this->fields([((array) ($block['from'] ?? []))['field'] ?? ''], ((array) ($block['from'] ?? []))['table'] ?? $hitTable),
                'source' => $this->table(((array) ($block['from'] ?? []))['table'] ?? $hitTable),
            ]),
            default => __('processes.summary.work_start', ['work' => $this->workLabel($block['type'] ?? null)]),
        };

        if (($block['wait'] ?? false) === true) {
            $text = rtrim($text, '.').' '.__('processes.summary.work_wait');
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
     * Menüeintrag „Berichte“. (Ändert die Struktur der App, lässt sich nicht zurücknehmen.)“
     *
     * @param  array<string, mixed>  $block
     */
    private function structure(array $block, string $command): string
    {
        $report = static fn (mixed $key): string => (is_string($key) && ! str_starts_with($key, '@') ? Report::query()->keyed($key)->value('name') : null) ?? (is_scalar($key) ? (string) $key : '?');
        $label = static function (mixed $label): string {
            return is_array($label) ? Translations::pick($label) : (string) $label;
        };
        $menu = static fn (mixed $key): string => (string) ((is_string($key) ? Menu::query()->keyed($key)->first()?->getTranslation('label', app()->getLocale()) : null) ?? (is_scalar($key) ? $key : '?'));

        $text = match ($command) {
            ProcessFormat::REPORT_CREATE => __(isset($block['from']) ? 'processes.summary.report_create_from' : 'processes.summary.report_create', ['report' => (string) ($block['name'] ?? '?'), 'from' => $report($block['from'] ?? null)]),
            ProcessFormat::REPORT_UPDATE => __('processes.summary.report_update', ['report' => $report($block['report'] ?? null)]),
            ProcessFormat::REPORT_DELETE => __('processes.summary.report_delete', ['report' => $report($block['report'] ?? null)]),
            ProcessFormat::MENU_CREATE => __(isset($block['report']) ? 'processes.summary.menu_create_report' : (isset($block['table']) ? 'processes.summary.menu_create_table' : 'processes.summary.menu_create'), [
                'menu' => $label($block['label'] ?? '?'), 'report' => $report($block['report'] ?? null), 'table' => $this->table($block['table'] ?? null),
            ]),
            default => __('processes.summary.menu_update', ['menu' => $menu($block['menu'] ?? null)]),
        };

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
            'children' => $this->table($children),
            'table' => $this->table($table),
            'fields' => $this->values($values, $table, $children),
        ]);
        $then = is_array($block['then'] ?? null) ? $block['then'] : [];

        return $then === [] ? $text : $text.' '.__('processes.summary.create_each_then', ['fields' => $this->values($then, $children, $children)]);
    }

    /**
     * „Erzeugt das Dokument „Rechnung“ für den Treffer; legt es im Datensatz ab; fasst alle zu einem PDF zusammen.“
     *
     * @param  array<string, mixed>  $block
     */
    private function document(array $block): string
    {
        $template = is_string($block['template'] ?? null) ? $block['template'] : '?';
        $record = is_string($block['record'] ?? null) ? trim($block['record']) : null;
        $text = $record === null
            ? __('processes.summary.document.hit', ['template' => $template])
            : __('processes.summary.document.other', ['template' => $template, 'record' => $this->value($record, null)]);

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
        $text = '„'.($this->params[$name] ?? $name).'“ ('.(in_array($type, ProcessFormat::PARAM_TYPES, true) ? __('processes.ui.param_types.'.$type) : $type);
        $default = $param['default'] ?? null;

        return $text.(is_scalar($default) ? ', '.__('processes.summary.default', ['default' => $this->value((string) $default, null)]) : '').')';
    }

    /**
     * Feld und Wert je Eintrag von `values`: „Status“ auf „In Bearbeitung“.
     *
     * @param  array<mixed>  $values  Feld => Formel
     */
    private function values(array $values, ?string $table, ?string $context = null): string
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
     * Formel als Klartext, wenn sie ein fester Wert ist: Text (bei Auswahlfeldern die Bezeichnung), Zahl, ja/nein, leer,
     * Parameter, heute/jetzt. Sonst die Formel selbst.
     */
    private function value(string $formula, ?CustomField $field, ?string $context = null): string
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
            return '„'.$this->choice(str_replace("''", "'", $m[1]), $field).'“';
        }

        if (preg_match('/^param\(\s*([A-Za-z_][A-Za-z0-9_]*)\s*\)$/', $formula, $m) === 1) {
            return __('processes.summary.param_value', ['param' => $this->params[$m[1]] ?? $m[1]]);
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

    /** Bezeichnung eines Auswahlwerts, sonst der Wert. */
    private function choice(string $value, ?CustomField $field): string
    {
        if ($field === null || $field->type !== FieldType::Select) {
            return $value;
        }

        foreach ((array) ($field->optionsArray()['options'] ?? []) as $option) {
            if (is_array($option) && (string) ($option['value'] ?? '') === $value) {
                $label = $option['label'] ?? null;

                return Translations::pick(is_array($label) || is_string($label) ? $label : null, $value);
            }
        }

        return $value;
    }

    private function field(?string $table, string $name): ?CustomField
    {
        return $table === null ? null : $this->lookup->byName($table)?->fields->firstWhere('name', $name);
    }

    private function table(mixed $name): string
    {
        if (! is_string($name) || $name === '') {
            return '–';
        }

        return $this->lookup->byName($name)->label ?? $name;
    }

    /** Bezeichnungen der Felder, sonst ihre Namen. */
    private function fields(mixed $names, ?string $table): string
    {
        $names = array_values(array_filter((array) $names, 'is_string'));

        if ($names === []) {
            return '–';
        }

        $labels = $table === null ? [] : ($this->lookup->byName($table)?->fields->pluck('label', 'name')->all() ?? []);

        return implode(', ', array_map(static fn (string $name): string => '„'.($labels[ltrim($name, '-')] ?? $name).'“', $names));
    }
}
