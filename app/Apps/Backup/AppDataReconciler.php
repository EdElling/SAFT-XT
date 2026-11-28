<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\Numbering\NumberPattern;
use App\DynamicData\Numbering\NumberSequences;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomField;
use App\Models\User;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Schreibphasen der Wiederherstellung (B-141 W2, ARCHITECTURE Nr. 34): Abgleich am RecordWriter vorbei, ohne Phasen.
 * Rohwerte mit dem Query Builder (insert, update je id, whereIn('id')->delete()) in der Transaktion des Schritts;
 * keine Vorgaben, keine Nummernvergabe, keine Plugin-Ereignisse, keine E-Mails, kein Protokoll je Datensatz. Die Sperre
 * „restore“ der App schliesst aus, dass währenddessen fachlich geschrieben wird.
 *
 * Reihenfolge (BACKUP_RESTORE.md §6, angepasst):
 * 1. delete: was heute da ist und in der Sicherung fehlt (seit der Sicherung neu), zuerst – so ist ein eindeutiger
 *    Wert frei, bevor ein zurückkommender Datensatz ihn braucht. Verweise von aussen werden je Block erneut gezählt.
 * 2. upsert: einfügen und ändern, Verknüpfungen innerhalb der App noch ohne Wert bzw. unverändert; Verweise nach
 *    aussen auf Datensätze, die es nicht mehr gibt, werden geleert. Danach id-Zähler und Nummernkreise anheben.
 * 3. relations: Verknüpfungen innerhalb der App setzen (Kreise und Verweise auf sich selbst gehen so).
 * 4. files, files_prune: Datei-Angaben (record_files, Hauptverbindung) abgleichen, fehlende Dateien aus der Sicherung
 *    auf die Disk kopieren. Verwaiste Dateien räumt später „Dateien aufräumen“ weg.
 */
final readonly class AppDataReconciler
{
    public const int BLOCK = 500;

    public const int INSERT_CHUNK = 100;

    public const int FILE_BLOCK = 200;

    public function __construct(
        private DynamicDataNamespace $namespace,
        private RestoreComparison $comparison,
        private NumberSequences $sequences,
    ) {}

    /**
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array<string, mixed> Zustand; ['t' => count] = fertig
     */
    public function delete(array $state, Closure $path, bool $checkReferences): array
    {
        $tables = array_reverse($state['tables']);
        $table = $tables[(int) $state['t']] ?? null;

        if ($table === null) {
            return self::phaseDone($state);
        }

        $file = $path(RestoreComparison::deleteFile((string) $state['mode'], (string) $table['uuid']));

        if ($table['name'] === null || ! File::exists($file)) {
            return self::nextTable($state);
        }

        [$ids, $offset, $end] = RestoreComparison::ids($file, (int) $state['offset'], self::BLOCK);

        if ($checkReferences && ($references = $this->comparison->referencesTo($state, (string) $table['name'], $ids)) !== []) {
            throw new BusinessRuleException(implode(' ', RestoreComparison::obstacles(['references' => $references, 'tables' => []])), 'apps.restore_obstacle');
        }

        if ($ids !== []) {
            $this->query((string) $table['name'])->whereIn('id', $ids)->delete();
            $state['report'][$table['uuid']]['delete'] = (int) ($state['report'][$table['uuid']]['delete'] ?? 0) + count($ids);
        }

        $state['offset'] = $offset;

        return $end ? self::nextTable($state) : $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    public function upsert(array $state, Closure $path): array
    {
        $table = $state['tables'][(int) $state['t']] ?? null;

        if ($table === null) {
            return self::phaseDone($state);
        }

        if ($table['name'] === null) {
            return self::nextTable($state);
        }

        [$rows, $offset, $end] = AppBackupReader::lines($path(AppBackupReader::tableFile((string) $table['uuid'])), (int) $state['offset'], self::BLOCK);
        $columns = array_filter($table['columns'], static fn (array $column): bool => ! $column['intra']);
        $missing = $this->missing($table, $columns, $rows, $state);
        $state = $missing['state'];
        $current = $this->query((string) $table['name'])->whereIn('id', array_column($rows, 'id'))
            ->get(array_values(array_unique(array_column($columns, 'column'))))
            ->keyBy(static fn (object $row): int => (int) $row->id);
        $inserts = [];
        $written = [];
        $report = $state['report'][$table['uuid']] ?? [];

        foreach ($rows as $row) {
            $values = self::values($row, $columns, $missing['ids']);
            $existing = $current->get((int) $row['id']);

            if ($existing === null) {
                $inserts[] = $values;
                $written[] = $row;
                $report['insert'] = (int) ($report['insert'] ?? 0) + 1;
            } elseif (RestoreComparison::differs($existing, self::emptied($row, $columns, $missing['ids']), $columns)) {
                unset($values['id']);
                $this->query((string) $table['name'])->where('id', (int) $row['id'])->update($values);
                $written[] = $row;
                $report['update'] = (int) ($report['update'] ?? 0) + 1;
            }
        }

        foreach (array_chunk($inserts, self::INSERT_CHUNK) as $chunk) {
            $this->query((string) $table['name'])->insert($chunk);
        }

        $this->raiseNumbers($columns, $written);
        $state['report'][$table['uuid']] = $report;
        $state['max'] = max((int) ($state['max'] ?? 0), $rows === [] ? 0 : (int) end($rows)['id']);
        $state['offset'] = $offset;

        if (! $end) {
            return $state;
        }

        if ((int) $state['max'] > 0) {
            $this->namespace->dialect()->ensureIdentityAtLeast($this->namespace->connection(), $this->namespace->qualify((string) $table['name']), (int) $state['max']);
        }

        return self::nextTable($state);
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    public function relations(array $state, Closure $path): array
    {
        $table = $state['tables'][(int) $state['t']] ?? null;

        if ($table === null) {
            return self::phaseDone($state);
        }

        $columns = array_filter($table['columns'], static fn (array $column): bool => $column['intra']);

        if ($table['name'] === null || $columns === []) {
            return self::nextTable($state);
        }

        [$rows, $offset, $end] = AppBackupReader::lines($path(AppBackupReader::tableFile((string) $table['uuid'])), (int) $state['offset'], self::BLOCK);
        $missing = $this->missing($table, $columns, $rows, $state);
        $state = $missing['state'];
        $current = $this->query((string) $table['name'])->whereIn('id', array_column($rows, 'id'))
            ->get(['id', ...array_values(array_column($columns, 'column'))])
            ->keyBy(static fn (object $row): int => (int) $row->id);

        foreach ($rows as $row) {
            $existing = $current->get((int) $row['id']);

            if ($existing !== null && RestoreComparison::differs($existing, self::emptied($row, $columns, $missing['ids']), $columns)) {
                $this->query((string) $table['name'])->where('id', (int) $row['id'])->update(self::values($row, $columns, $missing['ids']));
            }
        }

        $state['offset'] = $offset;

        return $end ? self::nextTable($state) : $state;
    }

    /**
     * Datei-Angaben der Sicherung einspielen und fehlende Dateien kopieren.
     *
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    public function files(array $state, Closure $path, string $zipPath, bool $withFiles): array
    {
        $tableIds = array_column(array_filter($state['tables'], static fn (array $t): bool => $t['id'] !== null), 'id', 'uuid');
        [$rows, $offset, $end] = AppBackupReader::lines($path(AppBackupFormat::RECORD_FILES), (int) $state['offset'], self::FILE_BLOCK);
        $columns = Schema::getColumnListing('record_files');
        $current = DB::table('record_files')->whereIn('id', array_column($rows, 'id'))->get()->keyBy('id');
        $users = User::query()->whereIn('id', array_filter(array_column($rows, 'uploaded_by')))->pluck('id')->all();
        $kept = '';

        foreach ($rows as $row) {
            if (! isset($tableIds[$row['custom_table'] ?? ''])) {
                continue;
            }

            $values = array_intersect_key(['custom_table_id' => $tableIds[$row['custom_table']]] + $row, array_flip($columns));

            if (($values['uploaded_by'] ?? null) !== null && ! in_array($values['uploaded_by'], $users, false)) {
                $values['uploaded_by'] = null;
            }

            $existing = $current->get((string) $row['id']);

            if ($existing === null) {
                DB::table('record_files')->insert($values);
            } elseif (array_diff_assoc(array_map(static fn (mixed $v): string => (string) $v, $values), array_map(static fn (mixed $v): string => (string) $v, array_intersect_key((array) $existing, $values))) !== []) {
                DB::table('record_files')->where('id', (string) $row['id'])->update($values);
            }

            $kept .= $row['id']."\n";

            if ($withFiles) {
                $state['files_copied'] = (int) ($state['files_copied'] ?? 0) + (int) $this->copyFile($zipPath, $row);
            }
        }

        File::append($path($state['mode'].'-kept-files.txt'), $kept);
        $state['offset'] = $offset;

        if ($end) {
            $state['phase_done'] = true;
            $state['offset'] = 0;
            $state['files_after'] = '';
        }

        return $state;
    }

    /**
     * Heutige Datei-Angaben der Tabellen, die nicht in der Sicherung sind, löschen.
     *
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    public function pruneFiles(array $state, Closure $path): array
    {
        $tableIds = array_values(array_filter(array_column($state['tables'], 'id')));
        $kept = array_flip(array_filter(explode("\n", (string) File::get($path($state['mode'].'-kept-files.txt')))));
        $ids = DB::table('record_files')->whereIn('custom_table_id', $tableIds)->whereNotNull('record_id')
            ->when(($state['files_after'] ?? '') !== '', static fn ($query) => $query->where('id', '>', (string) $state['files_after']))
            ->orderBy('id')->limit(self::BLOCK)->pluck('id')->map(static fn (mixed $id): string => (string) $id)->all();
        $gone = array_values(array_filter($ids, static fn (string $id): bool => ! isset($kept[$id])));

        if ($gone !== []) {
            DB::table('record_files')->whereIn('id', $gone)->delete();
        }

        if (count($ids) < self::BLOCK) {
            $state['phase_done'] = true;

            return $state;
        }

        $state['files_after'] = (string) end($ids);

        return $state;
    }

    /**
     * Verweise nach aussen (und innerhalb der App) auf Datensätze, die es nicht gibt: ids je Spalte, im Bericht gezählt.
     *
     * @param  array<string, mixed>  $table
     * @param  array<string, array<string, mixed>>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $state
     * @return array{ids: array<string, array<int, true>>, state: array<string, mixed>}
     */
    private function missing(array $table, array $columns, array $rows, array $state): array
    {
        $missing = [];

        foreach ($columns as $name => $column) {
            if ($column['relation'] === null) {
                continue;
            }

            $missing[$name] = $this->comparison->missingTargets((string) $column['relation'], array_column($rows, $name));
            $count = count(array_filter($rows, static fn (array $row): bool => isset($missing[$name][(int) ($row[$name] ?? 0)])));

            if ($count > 0) {
                $key = $table['uuid'].'.'.$column['column'];
                $state['report_emptied'][$key] ??= ['table' => (string) $table['label'], 'field' => (string) $column['label'], 'count' => 0];
                $state['report_emptied'][$key]['count'] += $count;
            }
        }

        return ['ids' => $missing, 'state' => $state];
    }

    /**
     * Werte einer Zeile der Sicherung für die Datenbank (heutige Spaltennamen), fehlende Ziele geleert.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, array<string, mixed>>  $columns
     * @param  array<string, array<int, true>>  $missing
     * @return array<string, mixed>
     */
    private static function values(array $row, array $columns, array $missing): array
    {
        $values = [];

        foreach (self::emptied($row, $columns, $missing) as $name => $value) {
            if (isset($columns[$name])) {
                $values[$columns[$name]['column']] = AppBackupFormat::decode($value, (string) $columns[$name]['type']);
            }
        }

        return $values;
    }

    /**
     * Zeile der Sicherung mit geleerten Verweisen auf fehlende Ziele.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, array<string, mixed>>  $columns
     * @param  array<string, array<int, true>>  $missing
     * @return array<string, mixed>
     */
    private static function emptied(array $row, array $columns, array $missing): array
    {
        foreach ($missing as $name => $ids) {
            if (isset($ids[(int) ($row[$name] ?? 0)])) {
                $row[$name] = null;
            }
        }

        return array_intersect_key($row, $columns) + array_fill_keys(array_keys($columns), null);
    }

    /**
     * Liegt eine eingespielte Nummer über dem Zähler (Zähler seither von Hand gesenkt), wird er angehoben – wie beim
     * Import (Nr. 26). Zurück geht ein Zähler nie.
     *
     * @param  array<string, array<string, mixed>>  $columns
     * @param  list<array<string, mixed>>  $rows
     */
    private function raiseNumbers(array $columns, array $rows): void
    {
        foreach ($columns as $name => $column) {
            if (! $column['number'] || $rows === [] || ($field = CustomField::query()->find($column['field_id'])) === null) {
                continue;
            }

            $pattern = NumberPattern::fromOptions($field->optionsArray());
            $highest = [];

            foreach ($rows as $row) {
                $parsed = filled($row[$name] ?? null) ? $pattern->parse((string) $row[$name]) : null;

                if ($parsed !== null) {
                    $key = $parsed['group']."\0".$parsed['key'];
                    $highest[$key] = max($highest[$key] ?? 0, $parsed['number']);
                }
            }

            foreach ($highest as $key => $number) {
                [$group, $period] = explode("\0", (string) $key, 2);
                $this->sequences->raise((int) $field->id, $period, $number, $pattern->start, $group);
            }
        }
    }

    /** @param  array<string, mixed>  $row */
    private function copyFile(string $zipPath, array $row): bool
    {
        if (config('filesystems.disks.'.$row['disk']) === null) {
            return false;
        }

        $disk = Storage::disk((string) $row['disk']);

        if ($disk->exists((string) $row['path'])) {
            return false;
        }

        try {
            return AppBackupReader::withFile($zipPath, (string) $row['id'], static fn ($stream): bool => $disk->writeStream((string) $row['path'], $stream));
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function nextTable(array $state): array
    {
        $state['t']++;
        $state['offset'] = 0;
        $state['max'] = 0;

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function phaseDone(array $state): array
    {
        $state['phase_done'] = true;

        return $state;
    }

    private function query(string $table): Builder
    {
        return $this->namespace->connection()->table($this->namespace->qualify($table));
    }
}
