<?php

declare(strict_types=1);

namespace App\Reports;

use App\Apps\AppInterfaces;
use App\DynamicData\DataAccess;
use App\DynamicData\DynamicDataNamespace;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\Report;
use App\Models\User;
use App\Reports\Dialects\QueryDialectResolver;
use Illuminate\Database\QueryException;

/**
 * Führt Auswertungen aus – immer mit den Datenrechten der aufrufenden Person: Sie braucht das
 * Leserecht auf jede beteiligte Tabelle, auch auf Tabellen, die nur im Filter vorkommen.
 * Wer eine Auswertung geteilt hat, spielt dafür keine Rolle.
 */
final class ReportRunner
{
    public function __construct(
        private readonly DefinitionResolver $resolver,
        private readonly ReportQuery $query,
        private readonly DynamicDataNamespace $namespace,
        private readonly QueryDialectResolver $dialects,
    ) {}

    /**
     * @param  int|null  $limit  z. B. für die Vorschau; nie mehr als reports.max_rows
     */
    public function run(Report|ReportDefinition $report, ?User $user, ?int $limit = null): ReportResult
    {
        return $this->execute($this->resolve($report, $user), $user, $limit, true);
    }

    /**
     * Auswertung mit deklarierter Wirkung (`report.run` in einem Lauf oder Prozess für alle, B-142 P4.2, Nr. 49, 92):
     * ohne Leserechte und Zeilenrechte einer Person; die Freigabe hat geprüft, dass die freigebende Person sie ausführen
     * darf (ProcessApproval). Schnittstellen anderer Apps nur, solange die App sie anbietet; $user ist die startende
     * Person für den Filter „bin ich“ (ohne Person leer).
     */
    public function runDeclared(Report $report, ?User $user, ?int $limit = null): ReportResult
    {
        $resolved = $this->resolver->resolve($report->definitionObject());
        $this->assertAvailable($resolved, null, false);

        return $this->execute($resolved, $user, $limit, false);
    }

    /**
     * Aufbau gültig ohne Leserechte einer Person (B-142 P4.4, Nr. 94): für Strukturbefehle mit deklarierter Wirkung, deren
     * Rechte die Freigabe geprüft hat.
     *
     * @throws InvalidReportException
     */
    public function resolveDeclared(Report|ReportDefinition $report): ResolvedReport
    {
        $resolved = $this->resolver->resolve($report instanceof Report ? $report->definitionObject() : $report);
        $this->assertAvailable($resolved, null, false);

        return $resolved;
    }

    private function execute(ResolvedReport $resolved, ?User $user, ?int $limit, bool $rowAccess): ReportResult
    {
        $max = (int) config('reports.max_rows', 5000);
        $limit = max(1, min($limit ?? $resolved->definition->limit ?? $max, $resolved->definition->limit ?? $max, $max));

        $connection = $this->namespace->connection();
        $dialect = $this->dialects->for($connection);

        try {
            $records = $dialect->withTimeout(
                $connection,
                (int) config('reports.timeout', 30),
                fn () => $this->query->build($resolved, $dialect, $user?->id, $rowAccess)->limit($limit + 1)->get()->all(),
            );
        } catch (QueryException $e) {
            if ($dialect->isTimeout($e)) {
                throw new BusinessRuleException(__('reports.errors.timeout', ['seconds' => config('reports.timeout', 30)]), 'report.timeout');
            }

            throw $e;
        }

        return ReportResult::from($resolved, array_slice($records, 0, $limit), count($records) > $limit);
    }

    /** Prüft Definition und Rechte, ohne auszuführen. */
    public function resolve(Report|ReportDefinition $report, ?User $user): ResolvedReport
    {
        $resolved = $this->resolver->resolve($report instanceof Report ? $report->definitionObject() : $report);
        $this->assertAvailable($resolved, $user, true);

        return $resolved;
    }

    /**
     * App in Wiederherstellung, Schnittstellen und (mit $checkRights) Leserechte der Person auf jede Tabelle.
     *
     * @throws InvalidReportException
     */
    private function assertAvailable(ResolvedReport $resolved, ?User $user, bool $checkRights): void
    {
        // App wird gerade wiederhergestellt (B-141 W2): für niemanden lesbar, mit eigener Meldung statt „fehlendes Leserecht“.
        $restoring = array_filter($resolved->tables, static fn (CustomTable $table): bool => App::isRestoringId($table->app_id));

        if ($restoring !== []) {
            $apps = App::query()->whereIn('id', array_unique(array_map(static fn (CustomTable $t): int => (int) $t->app_id, $restoring)))->get()
                ->map(static fn (App $app): string => $app->displayName())->implode(', ');

            throw new InvalidReportException([__('reports.errors.restoring', ['apps' => $apps])], 'report.restoring');
        }

        // Schnittstellen anderer Apps (B-107, Etappe 5b): freigegebene Felder ohne eigenes Leserecht, solange die App aktiv ist.
        $interfaces = array_filter($resolved->tables, fn (CustomTable $table): bool => in_array($table->id, $resolved->interfaces, true));
        $unavailable = array_filter($interfaces, fn (CustomTable $table): bool => AppInterfaces::unavailable($table, $user));

        if ($unavailable !== []) {
            throw new InvalidReportException([__('reports.errors.unavailable', [
                'tables' => implode(', ', array_map(fn (CustomTable $t): string => (string) $t->label, $unavailable)),
            ])], 'report.unavailable');
        }

        if (! $checkRights) {
            return;
        }

        $denied = array_filter(array_diff_key($resolved->tables, $interfaces), fn (CustomTable $table): bool => ! DataAccess::allows($user, $table, 'view'));

        if ($denied !== []) {
            throw new InvalidReportException([__('reports.errors.forbidden', [
                'tables' => implode(', ', array_map(fn (CustomTable $t): string => (string) $t->label, $denied)),
            ])], 'report.forbidden');
        }
    }

    /** Darf die Person die Auswertung ausführen (Definition gültig, alle Tabellen lesbar)? */
    public function canRun(Report|ReportDefinition $report, ?User $user): bool
    {
        try {
            $this->resolve($report, $user);

            return true;
        } catch (InvalidReportException) {
            return false;
        }
    }
}
