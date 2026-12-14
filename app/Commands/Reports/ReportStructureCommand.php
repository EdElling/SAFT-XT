<?php

declare(strict_types=1);

namespace App\Commands\Reports;

use App\Apps\AppPermissions;
use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\DataLevel;
use App\Commands\Effect;
use App\Commands\TrialMode;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\Report;
use App\Models\User;
use App\Reports\InvalidReportException;
use App\Reports\ReportStore;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Gemeinsames der Strukturbefehle für Auswertungen (`report.create`, `report.update`, `report.delete`; B-142 P4.4,
 * ARCHITECTURE Nr. 94, PROCESSES.md §5.2). Geschrieben wird nur über den ReportStore (derselbe Weg wie im Editor).
 *
 * Drei Akteure:
 * - **deklarierte Wirkung** (Lauf oder Prozess für alle, Modus Gestalten): Eintrag in der Wirkung, die Freigabe hat die
 *   Rechte geprüft; angelegte Auswertungen sind geteilt und gehören der freigebenden Person
 * - **für sich allein** (persönlicher Lauf, Lauf aus dem Assistenten; Nr. 51): nur eigene, nicht geteilte Auswertungen
 * - **die Person** (Oberfläche, Plugin über Saft::command()): wie im Editor nach der ReportPolicy
 *
 * Probelauf: beschreibt nur (TrialMode::Describe), angelegt, geändert oder gelöscht wird nichts.
 */
abstract readonly class ReportStructureCommand implements Command
{
    public function __construct(protected ReportStore $store) {}

    public function effect(): Effect
    {
        return Effect::Structure;
    }

    public function trial(): TrialMode
    {
        return TrialMode::Describe;
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    /**
     * Auswertung der App per Schlüssel.
     *
     * @throws BusinessRuleException mit Code commands.unknown_report
     */
    protected function report(string $key, CommandContext $context): Report
    {
        $report = Report::query()->keyed($key)->where('app_id', $context->appId)->first();

        return $report ?? throw new BusinessRuleException(__('commands.errors.unknown_report_key', ['report' => $key]), 'commands.unknown_report');
    }

    /**
     * Darf der Akteur die vorhandene Auswertung ändern bzw. löschen ($ability: update, delete)?
     *
     * @throws AuthorizationException
     * @throws BusinessRuleException
     */
    protected function authorizeExisting(Report $report, string $ability, CommandContext $context): void
    {
        if ($context->declared()) {
            if (! $context->effect?->covers($this->key(), $report->uuid)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => $report->name]));
            }

            return;
        }

        $user = $context->user;

        if ($context->personal() && ($user === null || $report->owner_id !== $user->id || $report->is_shared)) {
            throw new BusinessRuleException(__('commands.errors.personal_report', ['report' => $report->name]), 'commands.personal_structure');
        }

        if ($user === null || ! $user->can($ability, $report)) {
            throw new AuthorizationException(__('commands.errors.report_structure_forbidden', ['report' => $report->name]));
        }
    }

    /**
     * Darf der Akteur in der App Auswertungen anlegen?
     *
     * @throws AuthorizationException
     */
    protected function mayCreate(CommandContext $context, CustomTable $base): void
    {
        if ($context->declared()) {
            if (! $context->effect?->covers($this->key(), $base->name)) {
                throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => $base->name]));
            }

            return;
        }

        $user = $context->user;

        if ($user === null || ! AppPermissions::can($user, 'reports.create', (int) $context->appId)) {
            throw new AuthorizationException(__('commands.errors.report_create_forbidden'));
        }
    }

    /**
     * Geteilt oder nicht nach Akteur: für alle immer geteilt, für sich allein nie, die Person nach Angabe.
     *
     * @throws BusinessRuleException mit Code commands.personal_structure bzw. commands.report_must_share
     */
    protected function shared(?bool $requested, CommandContext $context): ?bool
    {
        if ($context->declared()) {
            if ($requested === false) {
                throw new BusinessRuleException(__('commands.errors.report_must_share'), 'commands.report_must_share');
            }

            return $requested;
        }

        if ($context->personal() && $requested === true) {
            throw new BusinessRuleException(__('commands.errors.personal_share'), 'commands.personal_structure');
        }

        return $requested;
    }

    /** Wessen Rechte gelten beim Prüfen des Aufbaus: keine mit deklarierter Wirkung, sonst die der Person. */
    protected function checkAs(CommandContext $context): ?User
    {
        return $context->declared() ? null : $context->user;
    }

    /**
     * Grundtabelle eines Aufbaus, nur aus der eigenen App (WORKFLOWS.md §9, Punkt 11).
     *
     * @param  array<string, mixed>  $definition
     *
     * @throws BusinessRuleException mit Code commands.report_other_app
     */
    protected function base(array $definition, CommandContext $context): CustomTable
    {
        $table = CustomTable::query()->find((int) ($definition['base'] ?? 0));

        if ($table === null || $table->app_id !== $context->appId) {
            throw new BusinessRuleException(__('commands.errors.report_other_app'), 'commands.report_other_app');
        }

        return $table;
    }

    /** @throws BusinessRuleException mit Code commands.report_invalid */
    protected static function invalid(InvalidReportException $e): BusinessRuleException
    {
        return new BusinessRuleException(implode(' ', $e->errors), 'commands.report_invalid');
    }
}
