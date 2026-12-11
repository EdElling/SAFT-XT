<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Ai\Design\TestDataAssistant;
use App\Apps\TestData\TestDataPlanner;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AppTestData;
use App\Models\AppTestDataRecord;
use App\Models\User;
use App\Work\DescribesProgress;
use App\Work\LongSteps;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use App\Work\WritesRecords;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;

/**
 * Arbeit „Testdaten erzeugen“ (B-241, ARCHITECTURE Nr. 75): Tabellen in der Reihenfolge des TestDataPlanner, je Block
 * von höchstens TestDataPlanner::CHUNK Zeilen zwei Schritte – erst erfindet die KI die Werte (TestDataAssistant), dann
 * schreibt SAFT sie über den RecordWriter mit der Kennung des Laufs, setzt Verknüpfungen und Personen und merkt jeden
 * Datensatz als Testdatensatz. Ein Datensatz, den der Writer ablehnt (Regel eines Plugins, Zeilenrecht), wird
 * übersprungen und gemeldet; die übrigen bleiben.
 *
 * Parameter: test_data_id, tables (Liste {table, count} in der Reihenfolge des Planers).
 */
final readonly class TestDataWork implements DescribesProgress, LongSteps, WorkType, WritesRecords
{
    public const string KEY = 'test_data';

    /** Höchstens so viele übersprungene Zeilen im Ergebnis. */
    private const int MAX_SKIPPED = 50;

    public function __construct(
        private TestDataPlanner $planner,
        private TestDataAssistant $assistant,
        private RecordWriter $writer,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.test_data');
    }

    public function describe(array $parameters): string
    {
        $head = AppTestData::query()->with('app')->find((int) ($parameters['test_data_id'] ?? 0));

        return $head?->app === null ? '' : (string) $head->app->getTranslation('name', app()->getLocale());
    }

    public function stepSeconds(): int
    {
        return 2 * (int) config('ai.timeout', 120) + 60;
    }

    public function prepare(array $parameters): WorkPlan
    {
        return new WorkPlan(['index' => 0, 'offset' => 0, 'rows' => null, 'unique' => []], (int) array_sum(array_column((array) ($parameters['tables'] ?? []), 'count')));
    }

    public function progress(array $state, int $done, ?int $total): ?string
    {
        return null;
    }

    public function step(WorkStep $step): StepOutcome
    {
        $user = Auth::user();
        $head = AppTestData::query()->with('app')->find((int) ($step->parameters['test_data_id'] ?? 0));

        if (! $user instanceof User || $head === null || ! $head->app instanceof App) {
            throw new BusinessRuleException(__('app_design.testdata.errors.gone'));
        }

        $plan = array_values((array) ($step->parameters['tables'] ?? []));
        $state = $step->state;
        $index = (int) ($state['index'] ?? 0);

        if (! isset($plan[$index])) {
            return StepOutcome::finished(self::message($head), self::result($head));
        }

        $entry = collect($this->planner->tables($head->app, $user))->first(static fn (array $e): bool => $e['table']->name === (string) $plan[$index]['table']);
        $count = (int) $plan[$index]['count'];
        $offset = (int) ($state['offset'] ?? 0);

        // Rechte und „keine echten Daten“ gelten bei jedem Schritt (zwischen zwei Schritten kann sich beides ändern).
        if ($entry === null || $entry['reason'] !== null) {
            $label = $entry === null ? (string) $plan[$index]['table'] : (string) $entry['table']->label;
            self::note($head, $label, 0, [$label.': '.__('app_design.testdata.reasons.'.($entry['reason'] ?? TestDataPlanner::NO_RIGHT))]);

            return StepOutcome::continue([...$state, 'index' => $index + 1, 'offset' => 0, 'rows' => null], $count - $offset);
        }

        $table = $entry['table'];
        $size = min(TestDataPlanner::CHUNK, $count - $offset);

        // Schritt 1: die KI erfindet die Werte des Blocks.
        if (! is_array($state['rows'] ?? null)) {
            $unique = (array) ($state['unique'][$table->name] ?? []);

            try {
                $invented = $this->assistant->invent($user, $head->app, $table, $entry['fields'], $size, $offset, (string) $head->hint, $unique);
            } catch (BusinessRuleException $e) {
                $invented = ['rows' => [], 'skipped' => [$e->getMessage()]];
            }

            self::note($head, (string) $table->label, 0, array_map(static fn (string $m): string => $table->label.': '.$m, $invented['skipped']));

            return StepOutcome::continue([...$state, 'rows' => $invented['rows'], 'unique' => [...(array) ($state['unique'] ?? []), $table->name => $unique]]);
        }

        // Schritt 2: schreiben, Bezüge und Personen setzt SAFT.
        $options = WriteOptions::testData($head->run);
        $targets = [];

        foreach ($entry['relations'] as $relation) {
            $targets[$relation['field']->name] = $this->planner->targets($relation);
        }

        $created = 0;
        $skipped = [];

        foreach (array_values((array) $state['rows']) as $i => $values) {
            $position = $offset + $i;

            foreach ($targets as $field => $keys) {
                if ($keys !== []) {
                    $values[$field] = $keys[$position % count($keys)];
                }
            }

            foreach ($entry['users'] as $field) {
                $values[$field->name] = $user->id;
            }

            try {
                $record = $this->writer->savepoint(fn () => $this->writer->create($table, (array) $values, $options));
                AppTestDataRecord::query()->create(['app_test_data_id' => $head->id, 'custom_table_id' => $table->id, 'record_id' => (int) $record->getKey()]);
                $created++;
            } catch (BusinessRuleException $e) {
                $skipped[] = $table->label.' '.($position + 1).': '.$e->getMessage();
            } catch (QueryException $e) {
                report($e);
                $skipped[] = $table->label.' '.($position + 1).': '.__('work.bulk.database_error');
            }
        }

        self::note($head, (string) $table->label, $created, $skipped);
        $offset += $size;
        $next = $offset >= $count ? ['index' => $index + 1, 'offset' => 0] : ['index' => $index, 'offset' => $offset];

        return StepOutcome::continue([...$state, ...$next, 'rows' => null], $size);
    }

    /**
     * Zusammenfassung des Laufs nachführen: erzeugt je Tabelle, übersprungene Zeilen.
     *
     * @param  list<string>  $skipped
     */
    private static function note(AppTestData $head, string $table, int $created, array $skipped): void
    {
        $summary = (array) ($head->summary ?? []);
        $summary['created'][$table] = (int) ($summary['created'][$table] ?? 0) + $created;
        $summary['skipped'] = array_slice([...(array) ($summary['skipped'] ?? []), ...$skipped], 0, self::MAX_SKIPPED);
        $summary['skipped_count'] = (int) ($summary['skipped_count'] ?? 0) + count($skipped);
        $head->forceFill(['summary' => $summary])->save();
    }

    private static function message(AppTestData $head): string
    {
        $summary = (array) ($head->summary ?? []);
        $created = (int) array_sum((array) ($summary['created'] ?? []));
        $skipped = (int) ($summary['skipped_count'] ?? 0);

        return $skipped === 0
            ? trans_choice('app_design.testdata.done', $created, ['count' => $created])
            : trans_choice('app_design.testdata.done_skipped', $created, ['count' => $created, 'skipped' => $skipped]);
    }

    /** @return array<string, mixed> */
    private static function result(AppTestData $head): array
    {
        $summary = (array) ($head->summary ?? []);

        return ['app_id' => $head->app_id, 'created' => (array) ($summary['created'] ?? []), 'skipped' => (array) ($summary['skipped'] ?? [])];
    }
}
