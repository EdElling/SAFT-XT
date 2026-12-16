<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Schema\FieldType;
use App\Filament\Resources\ProcessDefinitions\Concerns\SyncsRunDocument;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Filament\Support\ProcessBlocks\RunHost;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Report;
use App\Models\User;
use App\Processes\Forms\CreatePart;
use App\Processes\ProcessFormat;
use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Der Lauf als Stelle der Bausteine (B-261, Nr. 84): Texte aus `processes.ui.run_form`, Formeln über dem Treffer
 * (RunFormulaContexts). „Ändern“ und „löschen“ treffen den Treffer, einen Haupt-Datensatz über eine Verknüpfung oder
 * einen Datensatz, den ein Schritt angelegt hat (`@name`). Ein persönlicher Lauf (Nr. 51) sieht nur Tabellen, die die
 * Person sehen darf, und benachrichtigt nur sie.
 */
final class RunBlockHost implements RunHost
{
    /** @param  bool  $first  Schritte „Zuerst“ (B-142 P4.2): vor der Auswahl, ohne Treffer */
    public function __construct(private readonly bool $first = false) {}

    public function text(string $key): string
    {
        return (string) __('processes.ui.run_form.'.$key);
    }

    public function sync(): Closure
    {
        return static function (mixed $livewire): void {
            if (in_array(SyncsRunDocument::class, class_uses_recursive($livewire), true)) {
                $livewire->runFormChanged();
            }
        };
    }

    public function appId(mixed $livewire): ?int
    {
        return is_object($livewire) && method_exists($livewire, 'runAppId') ? $livewire->runAppId() : null;
    }

    public function base(mixed $livewire, ?Component $at = null): ?CustomTable
    {
        $select = (array) ($this->run($livewire)['select'] ?? []);

        if ($this->first || ($select['enabled'] ?? true) === false) {
            return null;
        }

        return BlockTables::appTable($this->appId($livewire), $select['table'] ?? null);
    }

    public function tables(mixed $livewire): array
    {
        $appId = $this->appId($livewire);
        $user = auth()->user();

        if ($appId === null || ! $this->starterOnly($livewire)) {
            return BlockTables::appTables($appId);
        }

        return ! $user instanceof User ? [] : BlockTables::designerTables($appId)
            ->filter(static fn (CustomTable $t): bool => DataAccess::allows($user, $t, 'view'))
            ->mapWithKeys(static fn (CustomTable $t): array => [$t->name => (string) $t->label])->all();
    }

    /** Die gewählte Tabelle des Schritts; „ändern“ ohne Tabelle trifft den Treffer. */
    public function valueTarget(Get $get, mixed $livewire, ?Component $at = null): ?CustomTable
    {
        $table = BlockTables::table($get('../../table'));

        return $table ?? ($get('../../type') === CreatePart::TYPE ? null : $this->base($livewire));
    }

    public function valueContext(mixed $livewire, ?CustomField $target, ?Component $at = null): ?FormulaContext
    {
        $hit = $this->base($livewire);

        return $hit === null ? null : RunFormulaContexts::value($hit, $this->run($livewire), $this->starterOnly($livewire), $target);
    }

    public function conditionContext(mixed $livewire, ?Component $at = null): ?FormulaContext
    {
        $hit = $this->base($livewire);

        return $hit === null ? null : RunFormulaContexts::condition($hit, $this->run($livewire), $this->starterOnly($livewire));
    }

    public function selectionContext(mixed $livewire): ?FormulaContext
    {
        $table = $this->base($livewire);

        return $table === null ? null : RunFormulaContexts::selection($table, $this->run($livewire), $this->starterOnly($livewire));
    }

    public function defaultContext(mixed $livewire, string $name, string $type): FormulaContext
    {
        return RunFormulaContexts::default($name, $type, $this->run($livewire), $this->appId($livewire), $this->starterOnly($livewire));
    }

    public function recordTargets(mixed $livewire, ?Component $at = null): array
    {
        $targets = [];

        foreach ($this->relations($livewire) as $field => $table) {
            $targets[$field] = (string) __('processes.ui.run_form.record_relation', ['field' => $field, 'table' => (string) $table->label]);
        }

        foreach ($this->first ? [] : RunFormulaContexts::variables($this->run($livewire), $this->appId($livewire)) as $name => $table) {
            $targets['@'.$name] = (string) __('processes.ui.run_form.record_variable', ['name' => $name, 'table' => (string) $table->label]);
        }

        // Parameter „Datensatz“ (B-229): auch vor der Auswahl ein bestimmter Datensatz (B-142 P4.2).
        foreach (RunFormulaContexts::params($this->run($livewire)) as $param) {
            $table = $param['type'] === ProcessFormat::RECORD_PARAM ? BlockTables::appTable($this->appId($livewire), $param['table']) : null;

            if ($table !== null) {
                $targets['param('.$param['name'].')'] = (string) __('processes.ui.run_form.record_param', ['label' => $param['label'], 'table' => (string) $table->label]);
            }
        }

        return $targets;
    }

    public function personParams(mixed $livewire, ?Component $at = null): array
    {
        $targets = [];

        foreach (RunFormulaContexts::params($this->run($livewire)) as $param) {
            if ($param['type'] === ProcessFormat::PERSON_PARAM) {
                $targets['param('.$param['name'].')'] = (string) __('processes.ui.run_form.person_param', ['label' => $param['label']]);
            }
        }

        return $targets;
    }

    /** Leer beim Treffer; sonst die Tabelle der Verknüpfung, der Variablen bzw. des Parameters „Datensatz“. */
    public function recordTable(mixed $livewire, ?string $record, ?Component $at = null): string
    {
        $record = trim((string) $record);

        if ($record === '') {
            return '';
        }

        if (str_starts_with($record, '@')) {
            return (string) (RunFormulaContexts::variables($this->run($livewire), $this->appId($livewire))[substr($record, 1)]->name ?? '');
        }

        if (preg_match('/^param\(\s*([a-z][a-z0-9_]*)\s*\)$/', $record, $m) === 1) {
            foreach (RunFormulaContexts::params($this->run($livewire)) as $param) {
                if ($param['name'] === $m[1]) {
                    return (string) $param['table'];
                }
            }
        }

        return (string) (($this->relations($livewire)[$record] ?? null)->name ?? '');
    }

    public function recordPlaceholder(): ?string
    {
        return $this->first ? null : $this->text('record_hit');
    }

    public function reports(mixed $livewire): array
    {
        $appId = $this->appId($livewire);
        $user = auth()->user();

        if ($appId === null) {
            return [];
        }

        // Ein Lauf für alle führt nur geteilte Auswertungen aus (Freigabe); ein persönlicher, was die Person sieht.
        $query = Report::query()->where('app_id', $appId)->orderBy('name');
        $query = $this->starterOnly($livewire) && $user instanceof User ? $query->visibleTo($user) : $query->where('is_shared', true);

        return $query->pluck('name', 'uuid')->map(static fn (mixed $name): string => (string) $name)->all();
    }

    public function templates(mixed $livewire): array
    {
        return BlockTables::templates($this->appId($livewire));
    }

    public function reportVariables(mixed $livewire, ?Component $at = null): array
    {
        $reports = $this->reports($livewire);
        $variables = [];

        foreach (RunFormulaContexts::reports($this->run($livewire)) as $name => $report) {
            $variables[$name] = (string) __('processes.ui.run_form.report_variable', ['name' => $name, 'report' => $reports[$report] ?? $report]);
        }

        // Datei eines abgewarteten Exports (B-142 P4.3).
        foreach (RunFormulaContexts::works($this->run($livewire)) as $name => $work) {
            if ($work['file']) {
                $variables[$name] = (string) __('processes.ui.run_form.export_variable', ['name' => $name, 'table' => (string) (BlockTables::table($work['table'])->label ?? $work['table'])]);
            }
        }

        return $variables;
    }

    public function createdReports(mixed $livewire): array
    {
        $reports = [];

        foreach (RunFormulaContexts::createdReports($this->run($livewire)) as $name => $title) {
            $reports['@'.$name] = (string) __('processes.ui.run_form.report_created_variable', ['name' => $name, 'report' => $title]);
        }

        return $reports;
    }

    public function tableSelectionContext(mixed $livewire, ?CustomTable $table, ?Component $at = null): ?FormulaContext
    {
        return $table === null ? null : RunFormulaContexts::selection($table, $this->run($livewire), $this->starterOnly($livewire));
    }

    public function starterHelp(): ?string
    {
        return null;
    }

    public function starterOnly(mixed $livewire): bool
    {
        return is_object($livewire) && method_exists($livewire, 'runPersonal') && $livewire->runPersonal();
    }

    /** @return array<string, mixed> Zustand des Formulars */
    private function run(mixed $livewire): array
    {
        return is_object($livewire) && method_exists($livewire, 'runState') ? $livewire->runState() : [];
    }

    /** @return array<string, CustomTable> Verknüpfungsfelder des Treffers auf Tabellen der App */
    private function relations(mixed $livewire): array
    {
        $relations = [];

        foreach ($this->base($livewire)->fields ?? [] as $field) {
            $table = $field->is_active && $field->valueType() === FieldType::Relation ? BlockTables::appTable($this->appId($livewire), $field->optionsArray()['table'] ?? null) : null;

            if ($table !== null) {
                $relations[$field->name] = $table;
            }
        }

        return $relations;
    }
}
