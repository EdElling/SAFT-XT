<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Schemas;

use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Schema\FieldType;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\ProcessDefinitions\Schemas\RunFormulaContexts;
use App\Filament\Resources\Processes\Concerns\SyncsProcessDocument;
use App\Filament\Resources\Rules\Schemas\RuleFormulaContexts;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Filament\Support\ProcessBlocks\FlowHost;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Processes\Forms\CreatePart;
use App\Processes\Forms\ForeachPart;
use App\Processes\Forms\RepeatPart;
use App\Processes\Forms\ReportCreatePart;
use App\Processes\ProcessFormat;
use App\Processes\ProcessScope;
use App\Processes\ProcessValidation;
use App\Processes\ProcessValidator;
use App\Support\Translations;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Lang;

/**
 * Der Prozess als Stelle der Bausteine (B-142 P5.3a, Nr. 99). Texte aus `processes.ui.flow_form`, sonst die der Läufe
 * (`processes.ui.run_form`): Die Bausteine der Befehle sind dieselben.
 *
 * Was ein Schritt sieht, hängt von seiner Stelle ab: in „Je Treffer“ die Tabelle der Auswahl, sonst der Datensatz des
 * Prozesses; Variablen nur aus früheren Schritten. Der Host baut das nicht nach, sondern fragt den Prüfer
 * (ProcessValidation::$places): Aus dem Zustandspfad des fragenden Felds ($at) wird der Pfad des Blocks im Dokument
 * (`steps[1].then[0]`), und der Prüfer nennt dafür Treffer-Tabelle und Geltungsbereich. Das Dokument ist das JSON der
 * Seite, das jede Eingabe im Formular sofort nachführt.
 */
final class ProcessBlockHost implements FlowHost
{
    /** Listen von Schritten im Zustand eines Schritts => Schlüssel im Dokument (ForeachPart nennt `do` im Zustand `steps`). */
    private const array LISTS = ['then', 'else', 'on_timeout', 'on_max', 'steps'];

    /** @var array<string, ProcessValidation> Prüfergebnis je Dokument, für die Dauer der Anfrage */
    private static array $validations = [];

    public function text(string $key): string
    {
        return (string) __(Lang::has('processes.ui.flow_form.'.$key) ? 'processes.ui.flow_form.'.$key : 'processes.ui.run_form.'.$key);
    }

    public function sync(): Closure
    {
        return static function (mixed $livewire): void {
            if (is_object($livewire) && in_array(SyncsProcessDocument::class, class_uses_recursive($livewire), true)) {
                $livewire->processFormChanged();
            }
        };
    }

    public function appId(mixed $livewire): ?int
    {
        return is_object($livewire) && method_exists($livewire, 'processFormAppId') ? $livewire->processFormAppId() : null;
    }

    public function base(mixed $livewire, ?Component $at = null): ?CustomTable
    {
        return $this->place($livewire, $at)['hit'] ?? null;
    }

    public function tables(mixed $livewire): array
    {
        return BlockTables::appTables($this->appId($livewire));
    }

    /** Die gewählte Tabelle des Schritts; „ändern“ ohne Tabelle trifft den Datensatz der Stelle. */
    public function valueTarget(Get $get, mixed $livewire, ?Component $at = null): ?CustomTable
    {
        $table = BlockTables::table($get('../../table'));

        return $table ?? ($get('../../type') === CreatePart::TYPE ? null : $this->base($livewire, $at));
    }

    public function valueContext(mixed $livewire, ?CustomField $target, ?Component $at = null): ?FormulaContext
    {
        $place = $this->place($livewire, $at);

        return $place === null ? null : ProcessFormulaContexts::value($place['hit'], $place['scope'], $this->appId($livewire), $target);
    }

    public function conditionContext(mixed $livewire, ?Component $at = null): ?FormulaContext
    {
        $place = $this->place($livewire, $at);

        return $place === null ? null : ProcessFormulaContexts::condition($place['hit'], $place['scope'], $this->appId($livewire));
    }

    public function untilContext(mixed $livewire, ?Component $at = null): ?FormulaContext
    {
        $place = $this->place($livewire, $at, '.until') ?? $this->place($livewire, $at);

        return $place === null ? null : ProcessFormulaContexts::condition($place['hit'], $place['scope'], $this->appId($livewire));
    }

    public function momentContext(mixed $livewire, ?Component $at = null): ?FormulaContext
    {
        $place = $this->place($livewire, $at);

        return $place === null ? null : ProcessFormulaContexts::moment($place['hit'], $place['scope'], $this->appId($livewire));
    }

    public function waitContext(mixed $livewire, ?string $record, ?Component $at = null): ?FormulaContext
    {
        $place = $this->place($livewire, $at);
        $table = blank($record) ? ($place['hit'] ?? null) : BlockTables::appTable($this->appId($livewire), $this->recordTable($livewire, $record, $at));

        return $place === null || $table === null ? null : ProcessFormulaContexts::wait($table, $place['scope']);
    }

    public function triggerContext(mixed $livewire): ?FormulaContext
    {
        $trigger = (array) ($this->flow($livewire)['trigger'] ?? []);
        $table = BlockTables::appTable($this->appId($livewire), $trigger['table'] ?? null);

        return $table === null ? null : RuleFormulaContexts::condition($table, array_values(array_filter((array) ($trigger['events'] ?? []), 'is_string')));
    }

    /** Der Filter einer Auswahl steht an seinem Schritt (tableSelectionContext); einen Teil „Auswahl“ gibt es nicht. */
    public function selectionContext(mixed $livewire): ?FormulaContext
    {
        return null;
    }

    public function tableSelectionContext(mixed $livewire, ?CustomTable $table, ?Component $at = null): ?FormulaContext
    {
        $place = $this->place($livewire, $at);

        return $table === null || $place === null ? null : ProcessFormulaContexts::selection($table, $place['scope']);
    }

    public function defaultContext(mixed $livewire, string $name, string $type): FormulaContext
    {
        return RunFormulaContexts::default($name, $type, ['params' => $this->flow($livewire)['params'] ?? []], $this->appId($livewire), false);
    }

    /** Aus dem Teil „Parameter“ des Formulars, nicht aus dem Prüfergebnis: Parameter gelten im ganzen Prozess. */
    public function personParams(mixed $livewire, ?Component $at = null): array
    {
        $targets = [];

        foreach (array_filter((array) ($this->flow($livewire)['params'] ?? []), 'is_array') as $row) {
            $name = trim((string) ($row['name'] ?? ''));

            if (($row['type'] ?? null) === ProcessFormat::PERSON_PARAM && preg_match(ProcessFormat::NAME_PATTERN, $name) === 1) {
                $targets['param('.$name.')'] = (string) __('processes.ui.run_form.person_param', ['label' => $name]);
            }
        }

        return $targets;
    }

    public function recordTargets(mixed $livewire, ?Component $at = null): array
    {
        $place = $this->place($livewire, $at);
        $targets = [];

        foreach ($this->relations($place['hit'] ?? null, $livewire) as $field => $table) {
            $targets[$field] = (string) __('processes.ui.run_form.record_relation', ['field' => $field, 'table' => (string) $table->label]);
        }

        $seen = $place === null ? ['records' => [], 'params' => []] : $place['scope']->describe();

        foreach ($seen['records'] as $name => $table) {
            $targets['@'.$name] = (string) __('processes.ui.run_form.record_variable', ['name' => $name, 'table' => (string) $table->label]);
        }

        foreach ($seen['params'] as $name => $param) {
            $table = $param['type'] === ProcessFormat::RECORD_PARAM ? BlockTables::appTable($this->appId($livewire), $param['table']) : null;

            if ($table !== null) {
                $targets['param('.$name.')'] = (string) __('processes.ui.run_form.record_param', ['label' => $name, 'table' => (string) $table->label]);
            }
        }

        return $targets;
    }

    public function recordTable(mixed $livewire, ?string $record, ?Component $at = null): string
    {
        $record = trim((string) $record);
        $place = $this->place($livewire, $at);

        if ($record === '' || $place === null) {
            return '';
        }

        $seen = $place['scope']->describe();

        if (str_starts_with($record, '@')) {
            return (string) (($seen['records'][substr($record, 1)] ?? null)->name ?? '');
        }

        if (preg_match('/^param\(\s*([a-z][a-z0-9_]*)\s*\)$/', $record, $m) === 1) {
            return (string) ($seen['params'][$m[1]]['table'] ?? '');
        }

        return (string) (($this->relations($place['hit'], $livewire)[$record] ?? null)->name ?? '');
    }

    public function recordPlaceholder(): string
    {
        return $this->text('record_hit');
    }

    public function sets(mixed $livewire, ?Component $at = null): array
    {
        $sets = [];

        foreach (($this->place($livewire, $at)['scope'] ?? null)?->describe()['hits'] ?? [] as $name => $table) {
            $sets[$name] = '@'.$name.' ('.$table->label.')';
        }

        return $sets;
    }

    public function processes(mixed $livewire): array
    {
        $appId = $this->appId($livewire);
        $own = is_object($livewire) && method_exists($livewire, 'processFormKey') ? $livewire->processFormKey() : null;

        return $appId === null ? [] : ProcessDefinition::query()->processes()->whereNull('owner_id')->where('app_id', $appId)
            ->whereNotNull('current_version')->when($own !== null, static fn ($query) => $query->where('key', '!=', $own))->get()
            ->sortBy(static fn (ProcessDefinition $d): string => mb_strtolower($d->displayName()))
            ->mapWithKeys(static fn (ProcessDefinition $d): array => [$d->key => $d->displayName()])->all();
    }

    public function calleeParams(mixed $livewire, ?string $key): array
    {
        $params = [];

        foreach ((array) (ProcessDefinition::startTarget($this->appId($livewire), $key)?->currentVersion()?->document()['params'] ?? []) as $param) {
            if (is_array($param) && is_string($param['name'] ?? null)) {
                $label = $param['label'] ?? null;
                $params[$param['name']] = Translations::pick(is_array($label) || is_string($label) ? $label : null, $param['name']).' ('.$param['name'].')';
            }
        }

        return $params;
    }

    public function reports(mixed $livewire): array
    {
        $appId = $this->appId($livewire);

        // Ein Prozess für alle führt nur geteilte Auswertungen aus (Freigabe, Nr. 92).
        return $appId === null ? [] : Report::query()->where('app_id', $appId)->where('is_shared', true)->orderBy('name')
            ->pluck('name', 'uuid')->map(static fn (mixed $name): string => (string) $name)->all();
    }

    public function templates(mixed $livewire): array
    {
        return BlockTables::templates($this->appId($livewire));
    }

    public function reportVariables(mixed $livewire, ?Component $at = null): array
    {
        $variables = [];

        foreach (($this->place($livewire, $at)['scope'] ?? null)?->describe()['files'] ?? [] as $name) {
            $variables[$name] = '@'.$name;
        }

        return $variables;
    }

    public function createdReports(mixed $livewire): array
    {
        $reports = [];
        $walk = static function (mixed $steps) use (&$walk, &$reports): void {
            foreach (is_array($steps) ? array_filter($steps, 'is_array') : [] as $step) {
                if (($step['type'] ?? null) === ReportCreatePart::TYPE && is_string($step['as'] ?? null) && $step['as'] !== '') {
                    $reports['@'.$step['as']] = (string) __('processes.ui.run_form.report_created_variable', ['name' => $step['as'], 'report' => (string) ($step['name'] ?? '')]);
                }

                foreach (self::LISTS as $list) {
                    $walk($step[$list] ?? []);
                }
            }
        };
        $walk($this->flow($livewire)['steps'] ?? []);

        return $reports;
    }

    public function starterHelp(): ?string
    {
        return null;
    }

    public function starterOnly(mixed $livewire): bool
    {
        return false;
    }

    /** @return array<string, mixed> Zustand des Formulars */
    private function flow(mixed $livewire): array
    {
        return is_object($livewire) && method_exists($livewire, 'processFlowState') ? $livewire->processFlowState() : [];
    }

    /**
     * Die Stelle des Schritts, in dem $at steht, wie der Prüfer sie sieht; ohne $at oder ausserhalb der Schritte der
     * Anfang des Prozesses. Null, solange das JSON nicht lesbar ist oder die App fehlt.
     *
     * @return array{hit: ?CustomTable, scope: ProcessScope}|null
     */
    private function place(mixed $livewire, ?Component $at, string $suffix = ''): ?array
    {
        $appId = $this->appId($livewire);
        $json = is_object($livewire) && method_exists($livewire, 'processFlowDocument') ? $livewire->processFlowDocument() : null;
        $document = ProcessDefinitionForm::decode($json)['document'];

        if ($appId === null || $document === null) {
            return null;
        }

        $places = (self::$validations[$appId.'|'.md5((string) $json)] ??= app(ProcessValidator::class)->validate($document, $appId))->places;
        $path = $at === null ? null : $this->documentPath($this->flow($livewire), $at->getStatePath());

        if ($path === null) {
            return $places[''] ?? null;
        }

        if ($suffix !== '') {
            return $places[$path.$suffix] ?? null;
        }

        // Ein Schritt, den der Prüfer nicht erreicht hat (noch ohne Art, in einem ungültigen Block): die Stelle des
        // Schritts davor in derselben Liste, sonst der Anfang.
        for ($probe = $path; preg_match('/^(.*)\[(\d+)\]$/', $probe, $m) === 1; $probe = $m[1].'['.((int) $m[2] - 1).']') {
            if (isset($places[$probe])) {
                return $places[$probe];
            }

            if ((int) $m[2] === 0) {
                break;
            }
        }

        return $places[''] ?? null;
    }

    /**
     * Pfad des Blocks im Dokument zum Zustandspfad eines Felds: `…flow.steps.<k>.then.<k>.values…` → `steps[2].then[0]`.
     * Die Nummer ist die Stelle unter den Schritten mit Art (nur sie werden Blöcke).
     *
     * @param  array<string, mixed>  $flow
     */
    public function documentPath(array $flow, string $statePath): ?string
    {
        $segments = explode('.', $statePath);
        $start = array_search('flow', $segments, true);

        if ($start === false || ($segments[$start + 1] ?? null) !== 'steps') {
            return null;
        }

        $segments = array_slice($segments, $start + 1);
        $node = $flow;
        $path = '';
        $name = 'steps';

        for ($i = 0; isset($segments[$i + 1]); $i += 2) {
            $list = $segments[$i];
            $key = $segments[$i + 1];
            $items = is_array($node[$list] ?? null) ? $node[$list] : [];

            if (! in_array($list, self::LISTS, true) || ! is_array($items[$key] ?? null)) {
                break;
            }

            $index = 0;

            foreach ($items as $k => $step) {
                if ((string) $k === $key) {
                    break;
                }

                $index += is_array($step) && filled($step['type'] ?? null) ? 1 : 0;
            }

            $path .= ($path === '' ? '' : '.').$name.'['.$index.']';
            $node = $items[$key];
            $next = $segments[$i + 2] ?? null;
            $name = $next === 'steps' && ($node['type'] ?? null) === ForeachPart::TYPE ? 'do' : (string) $next;

            if ($next === 'steps' && ! in_array($node['type'] ?? null, [ForeachPart::TYPE, RepeatPart::TYPE], true)) {
                break;
            }
        }

        return $path === '' ? null : $path;
    }

    /** @return array<string, CustomTable> Verknüpfungsfelder des Datensatzes der Stelle auf Tabellen der App */
    private function relations(?CustomTable $hit, mixed $livewire): array
    {
        $relations = [];

        foreach ($hit->fields ?? [] as $field) {
            $table = $field->is_active && $field->valueType() === FieldType::Relation ? BlockTables::appTable($this->appId($livewire), $field->optionsArray()['table'] ?? null) : null;

            if ($table !== null) {
                $relations[$field->name] = $table;
            }
        }

        return $relations;
    }
}
