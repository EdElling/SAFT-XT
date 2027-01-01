<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Schemas;

use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Formula\FormulaException;
use App\Filament\Support\ProcessBlocks\BlockTables;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\User;
use App\Processes\Forms\CreatePart;
use App\Processes\Forms\ExportStartPart;
use App\Processes\Forms\ImportStartPart;
use App\Processes\Forms\ReportCreatePart;
use App\Processes\Forms\ReportRunPart;
use App\Processes\Forms\SelectPart;
use App\Processes\Forms\WorkStartPart;
use App\Processes\ProcessExpressions;
use App\Processes\ProcessFormat;
use App\Processes\ProcessScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Formelkontexte für das Formular „Ablauf“ eines Laufs (B-261, FORMULA_SPEC Abschnitt 16 und 17): der Filter der
 * Auswahl im Kontext Auswahl, Bedingungen und Werte je Treffer mit den Funktionen der Sammeländerung (Feld mit today()
 * und now(), kein eigener Funktionsumfang), dazu `param(name)` und `@name`; Vorgaben der Parameter ohne Felder. Geprüft
 * wird wie im ProcessValidator, mit Platzhaltern statt Werten; Beispielwerte gibt es keine.
 *
 * $run ist der Zustand des Formulars (RunDocumentForm).
 */
final class RunFormulaContexts
{
    /** @param  array<string, mixed>  $run */
    public static function selection(CustomTable $table, array $run, bool $personal): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::Selection,
            __('processes.ui.run_form.subject_where', ['table' => (string) $table->label]),
            [...FormulaContext::tableGroups($table, FormulaContextKind::Selection, '', masterAllowed: self::visibleMasters($personal)), self::paramGroup($run)],
            self::check(__('processes.ui.run_form.where_help'), static function (string $formula) use ($table, $run, $personal): void {
                app(ProcessExpressions::class)->selection($table, $formula, self::scope($run, $table->app_id, $personal), CarbonImmutable::now());
            }),
            appId: $table->app_id,
            help: __('processes.ui.run_form.formula_help'),
        );
    }

    /** @param  array<string, mixed>  $run */
    public static function condition(CustomTable $hit, array $run, bool $personal): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::BulkChange,
            __('processes.ui.run_form.subject_condition'),
            self::hitGroups($hit, $run, $personal),
            self::check(__('processes.ui.run_form.condition_help'), static function (string $formula) use ($hit, $run, $personal): void {
                app(ProcessExpressions::class)->condition($formula, $hit, self::scope($run, $hit->app_id, $personal), CarbonImmutable::now());
            }),
            appId: $hit->app_id,
            help: __('processes.ui.run_form.formula_help'),
        );
    }

    /** @param  array<string, mixed>  $run */
    public static function value(CustomTable $hit, array $run, bool $personal, ?CustomField $target): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::BulkChange,
            __('processes.ui.run_form.subject_value', ['field' => (string) ($target->label ?? '–')]),
            self::hitGroups($hit, $run, $personal),
            $target === null
                ? static fn (string $formula): array => ['state' => 'info', 'message' => __('processes.ui.run_form.value_help')]
                : self::check(__('processes.ui.run_form.value_help'), static function (string $formula) use ($hit, $run, $personal, $target): void {
                    app(ProcessExpressions::class)->value($formula, $target, $hit, self::scope($run, $hit->app_id, $personal), CarbonImmutable::now());
                }),
            appId: $hit->app_id,
            help: __('processes.ui.run_form.formula_help'),
        );
    }

    /** @param  array<string, mixed>  $run */
    public static function default(string $name, string $type, array $run, ?int $appId, bool $personal): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::BulkChange,
            __('processes.ui.run_form.subject_default', ['name' => $name === '' ? '–' : $name]),
            [],
            self::check(__('processes.ui.run_form.default_help'), static function (string $formula) use ($type, $run, $appId, $personal): void {
                app(ProcessExpressions::class)->constant($formula, $type, self::scope($run, $appId, $personal), CarbonImmutable::now());
            }),
            appId: $appId,
            help: __('processes.ui.run_form.default_help'),
        );
    }

    /**
     * Parameter, Menge und Variablen des Formulars als Platzhalter, wie sie der Prüfer aufbaut.
     *
     * @param  array<string, mixed>  $run
     */
    public static function scope(array $run, ?int $appId, bool $personal): ProcessScope
    {
        $user = auth()->user();
        $scope = new ProcessScope(placeholders: true, asPerson: $personal, actor: $personal && $user instanceof User ? $user : null);

        foreach (self::params($run) as $param) {
            $scope->withParam($param['name'], $param['type'], null, $param['table']);
        }

        $select = is_array($run['select'] ?? null) ? $run['select'] : [];
        $hit = ($select['enabled'] ?? true) === false ? null : BlockTables::appTable($appId, $select['table'] ?? null);

        if ($hit !== null) {
            $scope->withHits(SelectPart::variable($select), $hit, null);
        }

        foreach (self::variables($run, $appId) as $name => $table) {
            $scope->withRecord($name, $table, null);
        }

        // Ergebnisse von Auswertungen (B-142 P4.2): @name.count und @name.file.
        foreach (array_keys(self::reports($run)) as $name) {
            $scope->withReport($name);
        }

        // Gestartete Arbeiten (B-142 P4.3): @name.done, @name.status, @name.count, @name.file.
        foreach (self::works($run) as $name => $work) {
            $scope->withWork($name, [], $work['file']);
        }

        return $scope;
    }

    /**
     * Datensätze als Variable: der Treffer (`as` der Schleife) und angelegte Datensätze (`as` eines Schritts „anlegen“).
     *
     * @param  array<string, mixed>  $run
     * @return array<string, CustomTable>
     */
    public static function variables(array $run, ?int $appId): array
    {
        $variables = [];
        $each = is_array($run['each'] ?? null) ? ($run['each']['as'] ?? null) : null;
        $hit = BlockTables::appTable($appId, is_array($run['select'] ?? null) ? ($run['select']['table'] ?? null) : null);

        if ($hit !== null && self::isName($each)) {
            $variables[(string) $each] = $hit;
        }

        $walk = static function (mixed $steps) use (&$walk, &$variables, $appId): void {
            foreach (is_array($steps) ? array_filter($steps, 'is_array') : [] as $step) {
                $table = ($step['type'] ?? null) === CreatePart::TYPE && self::isName($step['as'] ?? null) ? BlockTables::appTable($appId, $step['table'] ?? null) : null;

                if ($table !== null) {
                    $variables[(string) $step['as']] = $table;
                }

                $walk($step['then'] ?? []);
                $walk($step['else'] ?? []);
            }
        };
        $walk($run['steps'] ?? []);

        return $variables;
    }

    /**
     * Variablen aus `report.run` (B-142 P4.2): in „Zuerst“, auch in den Zweigen einer Bedingung.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, string> Name => uuid der Auswertung
     */
    public static function reports(array $run): array
    {
        $reports = [];
        $walk = static function (mixed $steps) use (&$walk, &$reports): void {
            foreach (is_array($steps) ? array_filter($steps, 'is_array') : [] as $step) {
                if (($step['type'] ?? null) === ReportRunPart::TYPE && self::isName($step['as'] ?? null)) {
                    $reports[(string) $step['as']] = (string) ($step['report'] ?? '');
                }

                $walk($step['then'] ?? []);
                $walk($step['else'] ?? []);
            }
        };
        $walk($run['first'] ?? []);

        return $reports;
    }

    /**
     * Variablen aus „Auswertung anlegen“ (`report.create`, B-142 P4.4) in „Zuerst“: Ziel eines späteren „Menüeintrag
     * anlegen“.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, string> Name => Name der neuen Auswertung
     */
    public static function createdReports(array $run): array
    {
        $reports = [];

        foreach (is_array($run['first'] ?? null) ? array_filter($run['first'], 'is_array') : [] as $step) {
            if (($step['type'] ?? null) === ReportCreatePart::TYPE && self::isName($step['as'] ?? null)) {
                $reports[(string) $step['as']] = (string) ($step['name'] ?? '');
            }
        }

        return $reports;
    }

    /**
     * Variablen aus Bausteinen, die eine Arbeit starten (B-142 P4.3), in „Zuerst“; `file`: ein abgewarteter Export, dessen
     * Datei für Anhänge bereitsteht.
     *
     * @param  array<string, mixed>  $run
     * @return array<string, array{table: string|null, file: bool}>
     */
    public static function works(array $run): array
    {
        $works = [];

        foreach (is_array($run['first'] ?? null) ? array_filter($run['first'], 'is_array') : [] as $step) {
            if (in_array($step['type'] ?? null, [ExportStartPart::TYPE, ImportStartPart::TYPE, WorkStartPart::TYPE], true) && self::isName($step['as'] ?? null)) {
                $works[(string) $step['as']] = [
                    'table' => is_string($step['table'] ?? null) ? $step['table'] : null,
                    'file' => ($step['type'] ?? null) === ExportStartPart::TYPE && (bool) ($step['wait'] ?? false),
                ];
            }
        }

        return $works;
    }

    /**
     * @param  array<string, mixed>  $run
     * @return list<array{name: string, type: string, table: string|null, label: string}>
     */
    public static function params(array $run): array
    {
        $params = [];

        foreach (is_array($run['params'] ?? null) ? array_filter($run['params'], 'is_array') : [] as $row) {
            if (self::isName($row['name'] ?? null) && in_array($row['type'] ?? null, ProcessFormat::PARAM_TYPES, true)) {
                $label = array_filter((array) ($row['label'] ?? []), 'filled');
                $params[] = [
                    'name' => (string) $row['name'],
                    'type' => (string) $row['type'],
                    'table' => is_string($row['table'] ?? null) ? $row['table'] : null,
                    'label' => (string) ($label[app()->getLocale()] ?? reset($label) ?: $row['name']),
                ];
            }
        }

        return $params;
    }

    /**
     * @param  array<string, mixed>  $run
     * @return array{label: string, items: list<array<string, mixed>>}
     */
    private static function paramGroup(array $run): array
    {
        return [
            'label' => (string) __('processes.ui.run_form.group_params'),
            'items' => array_map(static fn (array $param): array => FormulaContext::item('param('.$param['name'].')', $param['label'], __('processes.ui.run_form.param_types.'.$param['type'])), self::params($run)),
        ];
    }

    /**
     * Felder des Treffers und seiner Haupt-Datensätze (FORMULA_SPEC Abschnitt 17), Parameter, Variablen.
     *
     * @param  array<string, mixed>  $run
     * @return list<array<string, mixed>>
     */
    private static function hitGroups(CustomTable $hit, array $run, bool $personal): array
    {
        $variables = [];

        foreach (self::variables($run, $hit->app_id) as $name => $table) {
            $variables[] = FormulaContext::item('@'.$name, '@'.$name, (string) $table->label);
        }

        return [
            ...FormulaContext::tableGroups($hit, FormulaContextKind::BulkChange, '', masterAllowed: self::visibleMasters($personal)),
            self::paramGroup($run),
            ['label' => __('processes.ui.run_form.group_variables'), 'items' => $variables],
        ];
    }

    /**
     * @param  Closure(string): void  $check  wirft FormulaException
     * @return Closure(string): array{state: 'ok'|'error'|'info', message: string}
     */
    private static function check(string $empty, Closure $check): Closure
    {
        return static function (string $formula) use ($empty, $check): array {
            if (trim($formula) === '') {
                return ['state' => 'info', 'message' => $empty];
            }

            try {
                $check($formula);

                return ['state' => 'ok', 'message' => __('processes.ui.run_form.formula_ok')];
            } catch (FormulaException $e) {
                return ['state' => 'error', 'message' => $e->getMessage()];
            }
        };
    }

    /**
     * Haupt-Datensätze, deren Felder der Editor anbietet: in einem persönlichen Lauf nur aus Tabellen, die die Person sehen
     * darf (B-259, Nr. 119); in einem Lauf für alle jede.
     *
     * @return (Closure(CustomTable, CustomField): bool)|null
     */
    private static function visibleMasters(bool $personal): ?Closure
    {
        return $personal ? static fn (CustomTable $master): bool => DataAccess::current($master, 'view') : null;
    }

    private static function isName(mixed $name): bool
    {
        return is_string($name) && preg_match(ProcessFormat::NAME_PATTERN, $name) === 1;
    }
}
