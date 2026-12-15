<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Schemas;

use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Formula\FormulaException;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Processes\ProcessExpressions;
use App\Processes\ProcessScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Formelkontexte für das Formular „Ablauf“ eines Prozesses (B-142 P5.3a, Nr. 99). Anders als beim Lauf
 * (RunFormulaContexts) hängt vom Schritt ab, was sichtbar ist; darum kommen Treffer-Tabelle und Geltungsbereich vom
 * Prüfer selbst (ProcessValidation::$places) und werden hier nicht nachgebaut. Geprüft wird mit denselben Aufrufen von
 * ProcessExpressions wie im ProcessValidator; Beispielwerte gibt es keine. Kein neuer Funktionsumfang.
 */
final class ProcessFormulaContexts
{
    public static function condition(?CustomTable $hit, ProcessScope $scope, ?int $appId): FormulaContext
    {
        return self::context(self::text('subject_condition'), self::groups($hit, $scope), self::text('condition_help'), $appId,
            static function (string $formula) use ($hit, $scope): void {
                app(ProcessExpressions::class)->condition($formula, $hit, $scope->fork(), CarbonImmutable::now());
            });
    }

    public static function value(?CustomTable $hit, ProcessScope $scope, ?int $appId, ?CustomField $target): FormulaContext
    {
        $subject = (string) __('processes.ui.run_form.subject_value', ['field' => (string) ($target->label ?? '–')]);

        if ($target === null) {
            return new FormulaContext(FormulaContextKind::BulkChange, $subject, self::groups($hit, $scope),
                static fn (string $formula): array => ['state' => 'info', 'message' => __('processes.ui.run_form.value_help')], appId: $appId, help: self::text('formula_help'));
        }

        return self::context($subject, self::groups($hit, $scope), (string) __('processes.ui.run_form.value_help'), $appId,
            static function (string $formula) use ($hit, $scope, $target): void {
                app(ProcessExpressions::class)->value($formula, $target, $hit, $scope->fork(), CarbonImmutable::now());
            });
    }

    /** Zeitpunkt: `wait until` und Fristen. */
    public static function moment(?CustomTable $hit, ProcessScope $scope, ?int $appId): FormulaContext
    {
        return self::context(self::text('subject_moment'), self::groups($hit, $scope), self::text('moment_help'), $appId,
            static function (string $formula) use ($hit, $scope): void {
                app(ProcessExpressions::class)->moment($formula, $scope->fork(), CarbonImmutable::now(), $hit);
            });
    }

    /** Bedingung eines Wartepunkts: liest nur Felder des Datensatzes, auf den er wartet (Frage 29). */
    public static function wait(CustomTable $table, ProcessScope $scope): FormulaContext
    {
        return self::context((string) __('processes.ui.flow_form.subject_wait', ['table' => (string) $table->label]),
            [...FormulaContext::tableGroups($table, FormulaContextKind::BulkChange, '', masterAllowed: static fn (): bool => false)],
            self::text('wait_when_help'), $table->app_id,
            static function (string $formula) use ($table, $scope): void {
                $expressions = app(ProcessExpressions::class);

                if (! $expressions->ownFieldsOnly($formula)) {
                    throw FormulaException::general(__('processes.validation.wait_when_fields'));
                }

                $expressions->condition($formula, $table, $scope->fork(), CarbonImmutable::now());
            });
    }

    /** Filter einer Auswahl bzw. eines Exports im Kontext Auswahl. */
    public static function selection(CustomTable $table, ProcessScope $scope): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::Selection,
            (string) __('processes.ui.run_form.subject_where', ['table' => (string) $table->label]),
            [...FormulaContext::tableGroups($table, FormulaContextKind::Selection, ''), self::paramGroup($scope)],
            self::check((string) __('processes.ui.run_form.where_help'), static function (string $formula) use ($table, $scope): void {
                app(ProcessExpressions::class)->selection($table, $formula, $scope->fork(), CarbonImmutable::now());
            }),
            appId: $table->app_id,
            help: self::text('formula_help'),
        );
    }

    /** Wert eines Parameters eines Unterprozesses. */
    public static function param(string $label, string $type, ?CustomTable $hit, ProcessScope $scope, ?int $appId): FormulaContext
    {
        return self::context((string) __('processes.ui.flow_form.subject_param', ['name' => $label]), self::groups($hit, $scope), self::text('call_param_help'), $appId,
            static function (string $formula) use ($type, $hit, $scope): void {
                app(ProcessExpressions::class)->param($formula, $type, $hit, $scope->fork(), CarbonImmutable::now());
            });
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     * @param  Closure(string): void  $check
     */
    private static function context(string $subject, array $groups, string $empty, ?int $appId, Closure $check): FormulaContext
    {
        return new FormulaContext(FormulaContextKind::BulkChange, $subject, $groups, self::check($empty, $check), appId: $appId, help: self::text('formula_help'));
    }

    /**
     * Felder des Datensatzes der Stelle, Parameter und Variablen.
     *
     * @return list<array<string, mixed>>
     */
    private static function groups(?CustomTable $hit, ProcessScope $scope): array
    {
        $seen = $scope->describe();
        $variables = [];

        foreach ($seen['records'] as $name => $table) {
            $variables[] = FormulaContext::item('@'.$name, '@'.$name, (string) $table->label);

            foreach ($table->fields->where('is_active', true)->sortBy('sort_order') as $field) {
                $variables[] = FormulaContext::item('@'.$name.'.'.$field->name, '@'.$name.' › '.$field->label, FormulaContext::typeLabel($field->type));
            }
        }

        foreach ($seen['results'] as $name => $fields) {
            foreach ($fields as $field) {
                $variables[] = FormulaContext::item('@'.$name.'.'.$field, '@'.$name.'.'.$field, self::text('group_result'));
            }
        }

        return [
            ...($hit === null ? [] : FormulaContext::tableGroups($hit, FormulaContextKind::BulkChange, '')),
            self::paramGroup($scope),
            ['label' => (string) __('processes.ui.run_form.group_variables'), 'items' => $variables],
        ];
    }

    /** @return array{label: string, items: list<array<string, mixed>>} */
    private static function paramGroup(ProcessScope $scope): array
    {
        $items = [];

        foreach ($scope->describe()['params'] as $name => $param) {
            $items[] = FormulaContext::item('param('.$name.')', (string) $name, (string) __('processes.ui.run_form.param_types.'.$param['type']));
        }

        return ['label' => (string) __('processes.ui.run_form.group_params'), 'items' => $items];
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

    private static function text(string $key): string
    {
        return (string) __('processes.ui.flow_form.'.$key);
    }
}
