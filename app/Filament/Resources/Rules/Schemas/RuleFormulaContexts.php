<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Schemas;

use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Processes\Rules\RuleExpressions;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleScope;
use Carbon\CarbonImmutable;

/**
 * Formelkontexte des Formulars „Wenn … und … dann“ (B-142 P2.3): Bedingung und Werte im Kontext Regel über der
 * Grundtabelle (Felder, verknüpfung.feld, Kind-Tabellen, changed/old/isblank/user/has_role), `where` der Kinder im
 * Kontext Auswahl der Kind-Tabelle. Geprüft wird wie im RuleValidator; Beispielwerte gibt es keine (eine Regel hat
 * keinen Datensatz, bevor sie läuft – dafür ist der Probelauf da).
 */
final class RuleFormulaContexts
{
    /**
     * @param  list<string>  $events
     * @param  bool  $ownFieldsOnly  persönliche Regel (P2.4): nur Felder dieses Datensatzes
     */
    public static function condition(CustomTable $base, array $events, bool $ownFieldsOnly = false): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::Rule,
            __('rules.ui.form.subject_when'),
            FormulaContext::tableGroups($base, FormulaContextKind::Rule, ''),
            static function (string $formula) use ($base, $events, $ownFieldsOnly): array {
                if (trim($formula) === '') {
                    return ['state' => 'info', 'message' => __('rules.ui.form.when_help')];
                }

                try {
                    app(RuleExpressions::class)->condition($formula, self::scope($base, $events), CarbonImmutable::now());

                    if ($ownFieldsOnly && app(RuleExpressions::class)->readTables($formula, self::scope($base, $events), CarbonImmutable::now()) !== []) {
                        return ['state' => 'error', 'message' => __('rules.validation.personal_reads')];
                    }

                    return ['state' => 'ok', 'message' => __('rules.ui.form.formula_ok')];
                } catch (FormulaException $e) {
                    return ['state' => 'error', 'message' => $e->getMessage()];
                }
            },
            appId: $base->app_id,
            help: __('rules.ui.form.formula_help'),
        );
    }

    /**
     * Wert für ein Feld der Zieltabelle, gerechnet über dem auslösenden Datensatz.
     *
     * @param  list<string>  $events
     */
    public static function value(CustomTable $base, array $events, ?CustomField $target): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::Rule,
            __('rules.ui.form.subject_value', ['field' => (string) ($target->label ?? '–')]),
            FormulaContext::tableGroups($base, FormulaContextKind::Rule, ''),
            static function (string $formula) use ($base, $events, $target): array {
                if (trim($formula) === '' || $target === null) {
                    return ['state' => 'info', 'message' => __('rules.ui.form.value_help')];
                }

                try {
                    app(RuleExpressions::class)->value($formula, $target, self::scope($base, $events), CarbonImmutable::now());

                    return ['state' => 'ok', 'message' => __('rules.ui.form.formula_ok')];
                } catch (FormulaException $e) {
                    return ['state' => 'error', 'message' => $e->getMessage()];
                }
            },
            appId: $base->app_id,
            help: __('rules.ui.form.formula_help'),
        );
    }

    /** Bedingung `where` der Kind-Datensätze (Kontext Auswahl der Kind-Tabelle). */
    public static function where(CustomTable $children): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::Selection,
            __('rules.ui.form.subject_where', ['table' => (string) $children->label]),
            FormulaContext::tableGroups($children, FormulaContextKind::Selection, ''),
            static function (string $formula) use ($children): array {
                if (trim($formula) === '') {
                    return ['state' => 'info', 'message' => __('rules.ui.form.where_help')];
                }

                try {
                    app(SelectionAnalyzer::class)->analyze($children, $formula, false, CarbonImmutable::now());

                    return ['state' => 'ok', 'message' => __('rules.ui.form.formula_ok')];
                } catch (FormulaException $e) {
                    return ['state' => 'error', 'message' => $e->getMessage()];
                }
            },
            appId: $children->app_id,
        );
    }

    /** @param  list<string>  $events */
    private static function scope(CustomTable $base, array $events): RuleScope
    {
        return RuleScope::placeholders($base, in_array(RuleFormat::UPDATED, $events, true) ? RuleFormat::UPDATED : ($events[0] ?? RuleFormat::UPDATED));
    }
}
