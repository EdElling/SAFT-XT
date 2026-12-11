<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Apps\TestData\TestDataPlanner;
use App\DynamicData\DataAccess;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AppTestData;
use App\Models\AppTestDataRecord;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use App\Work\WritesRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

/**
 * Arbeit „Testdaten entfernen“ (B-241, ARCHITECTURE Nr. 75): löscht genau die gemerkten Testdatensätze einer App
 * endgültig, auch aus dem Papierkorb und auch, wenn sie seither bearbeitet wurden; abhängige Tabellen zuerst. Ein
 * Testdatensatz, auf den inzwischen ein echter Datensatz zeigt, bleibt stehen und wird gemeldet (DeleteGuard). Keine
 * Rücknahme über UndoWork: die setzt auf den Stand vor der Änderung zurück (Papierkorb, geänderte bleiben) und braucht
 * das Änderungsprotokoll.
 *
 * Parameter: app_id.
 */
final readonly class TestDataRemoveWork implements WorkType, WritesRecords
{
    public const string KEY = 'test_data_remove';

    /** Datensätze je Schritt. */
    public const int BLOCK = 100;

    public function __construct(private TestDataPlanner $planner, private RecordWriter $writer) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.test_data_remove');
    }

    public function describe(array $parameters): string
    {
        $app = App::query()->find((int) ($parameters['app_id'] ?? 0));

        return $app === null ? '' : (string) $app->getTranslation('name', app()->getLocale());
    }

    public function prepare(array $parameters): WorkPlan
    {
        $app = App::query()->find((int) ($parameters['app_id'] ?? 0));
        $user = Auth::user();

        if ($app === null || ! $user instanceof User) {
            throw new BusinessRuleException(__('app_design.testdata.errors.gone'));
        }

        // Abhängige Tabellen zuerst: umgekehrte Reihenfolge des Erzeugens.
        $tables = array_reverse(array_map(static fn (array $e): int => $e['table']->id, $this->planner->tables($app, $user)));
        // Dazu Tabellen, die inzwischen inaktiv sind.
        $tables = [...$tables, ...array_values(array_diff(self::records($app->id)->distinct()->pluck('custom_table_id')->map(static fn ($id): int => (int) $id)->all(), $tables))];

        return new WorkPlan(['tables' => $tables, 'index' => 0, 'kept' => [], 'removed' => 0, 'messages' => []], self::records($app->id)->count());
    }

    public function step(WorkStep $step): StepOutcome
    {
        $user = Auth::user();
        $appId = (int) ($step->parameters['app_id'] ?? 0);
        $state = $step->state;
        $tables = array_values((array) ($state['tables'] ?? []));
        $index = (int) ($state['index'] ?? 0);

        if (! $user instanceof User) {
            throw new BusinessRuleException(__('app_design.testdata.errors.gone'));
        }

        if (! isset($tables[$index])) {
            // Läufe ohne verbliebene Datensätze verschwinden; mit verbliebenen bleiben sie sichtbar.
            AppTestData::query()->where('app_id', $appId)->whereDoesntHave('app_test_data_records')->get()->each->delete();
            $kept = count((array) ($state['kept'] ?? []));
            $removed = (int) ($state['removed'] ?? 0);

            return StepOutcome::finished(
                $kept === 0 ? trans_choice('app_design.testdata.removed', $removed, ['count' => $removed])
                    : trans_choice('app_design.testdata.removed_kept', $removed, ['count' => $removed, 'kept' => $kept]),
                ['app_id' => $appId, 'removed' => $removed, 'kept' => (array) ($state['messages'] ?? [])],
            );
        }

        $table = CustomTable::query()->with('fields')->find((int) $tables[$index]);
        $kept = array_map('intval', (array) ($state['kept'] ?? []));
        $next = [...$state, 'index' => $index + 1];

        if ($table === null) {
            return StepOutcome::continue($next);
        }

        $mappings = self::records($appId)->with('app_test_data')->where('custom_table_id', $table->id)
            ->whereNotIn('id', $kept)->orderByDesc('record_id')->limit(self::BLOCK)->get();

        if ($mappings->isEmpty()) {
            return StepOutcome::continue($next);
        }

        $messages = (array) ($state['messages'] ?? []);

        if (! DataAccess::allows($user, $table, 'delete')) {
            $messages[] = $table->label.': '.__('app_design.testdata.reasons.no_delete');

            return StepOutcome::continue([...$next, 'kept' => [...$kept, ...self::records($appId)->where('custom_table_id', $table->id)->pluck('id')->all()], 'messages' => $messages], $mappings->count());
        }

        // Testdaten markiert SAFT selbst; das Recht „löschen“ der Tabelle ist geprüft, das Zeilenrecht nicht.
        $records = DynamicRecord::forTable($table)->newQuery()->withoutRowAccess()->withTrashed()->whereKey($mappings->pluck('record_id')->all())->get()->keyBy(static fn (DynamicRecord $r): int => (int) $r->getKey());
        $removed = (int) ($state['removed'] ?? 0);

        foreach ($mappings as $mapping) {
            $record = $records->get($mapping->record_id);

            if ($record === null) {
                $mapping->delete();

                continue;
            }

            try {
                $this->writer->savepoint(fn () => $this->writer->forceDelete($record, WriteOptions::testData($mapping->app_test_data->run)->withoutRowAccessCheck()));
                $mapping->delete();
                $removed++;
            } catch (BusinessRuleException $e) {
                $kept[] = $mapping->id;
                $messages[] = $table->label.' #'.$mapping->record_id.': '.$e->getMessage();
            } catch (QueryException $e) {
                report($e);
                $kept[] = $mapping->id;
                $messages[] = $table->label.' #'.$mapping->record_id.': '.__('work.bulk.database_error');
            }
        }

        // Dieselbe Tabelle, bis kein Block mehr kommt.
        return StepOutcome::continue([...$state, 'kept' => $kept, 'removed' => $removed, 'messages' => array_slice($messages, 0, 50)], $mappings->count());
    }

    /** @return Builder<AppTestDataRecord> */
    private static function records(int $appId): Builder
    {
        return AppTestDataRecord::query()->whereHas('app_test_data', static fn ($q) => $q->where('app_id', $appId));
    }
}
