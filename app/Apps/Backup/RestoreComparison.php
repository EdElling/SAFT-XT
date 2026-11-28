<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\DynamicData\DynamicDataNamespace;
use App\DynamicData\Schema\FieldType;
use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\File;

/**
 * Prüfphase der Wiederherstellung (B-141 W2, BACKUP_RESTORE.md §6, Entscheid 8): Abgleich im Strom, ohne zu schreiben.
 *
 * Die JSON Lines der Sicherung sind nach id sortiert. Je Block liest die Arbeit den heutigen Bereich derselben ids
 * (über der letzten id des vorigen Blocks bis zur letzten id dieses Blocks) und ordnet zu: einfügen, ändern, gleich,
 * löschen. Nach der letzten Zeile der Sicherung folgen die heutigen ids darüber („tail“, seit der Sicherung neu) in
 * Blöcken. Die zu löschenden ids kommen je Tabelle in eine Datei im Ordner der Arbeit, ebenso die Prüfwerte eindeutiger
 * Felder. Danach zählt refs() die Verweise von aussen auf die zu löschenden ids.
 *
 * Gelesen wird mit dem Query Builder für die ganze App (keine Lesestelle über DynamicRecord, keine Zeilenrechte).
 */
final readonly class RestoreComparison
{
    public const int BLOCK = 1000;

    public function __construct(private DynamicDataNamespace $namespace) {}

    /** Datei mit den zu löschenden ids einer Tabelle (eine id je Zeile, aufsteigend). */
    public static function deleteFile(string $mode, string $uuid): string
    {
        return $mode.'-delete-'.$uuid.'.txt';
    }

    /**
     * Anfangszustand der Prüfung je Tabelle: heutige Zeilen, Zähler.
     *
     * @param  list<array<string, mixed>>  $tables
     * @return list<array<string, mixed>>
     */
    public function begin(array $tables): array
    {
        foreach ($tables as $i => $table) {
            $tables[$i]['counts'] = [
                'today' => $table['name'] === null ? 0 : $this->query((string) $table['name'])->count(),
                'insert' => 0, 'update' => 0, 'same' => 0, 'delete' => 0,
            ];
        }

        return $tables;
    }

    /**
     * Prüfen, bis alle Tabellen verglichen sind ($state['phase'] wird „refs“) oder die Zeit um ist.
     *
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @param  Closure(): bool  $more
     * @return array<string, mixed>
     */
    public function compare(array $state, Closure $path, Closure $more): array
    {
        do {
            $index = (int) $state['t'];

            if ($index >= count($state['tables'])) {
                $state['phase'] = 'refs';
                $state['t'] = 0;
                $state['offset'] = 0;

                return $state;
            }

            $table = $state['tables'][$index];

            if ($table['name'] === null) {
                $state = self::nextTable($state);

                continue;
            }

            $state = ($state['tail'] ?? false) ? $this->tailBlock($state, $table, $path) : $this->block($state, $table, $path);
        } while ($more());

        return $state;
    }

    /**
     * Verweise von aussen (andere Apps und seither neue Tabellen dieser App) auf zu löschende ids zählen.
     *
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @param  Closure(): bool  $more
     * @return array<string, mixed>
     */
    public function refs(array $state, App $app, Closure $path, Closure $more): array
    {
        do {
            $index = (int) $state['t'];

            if ($index >= count($state['tables'])) {
                $state['phase'] = 'checked';

                return $state;
            }

            $table = $state['tables'][$index];
            $file = $path(self::deleteFile((string) $state['mode'], (string) $table['uuid']));

            if ($table['name'] === null || ! File::exists($file)) {
                $state['t']++;
                $state['offset'] = 0;

                continue;
            }

            [$ids, $offset, $end] = self::ids($file, (int) $state['offset'], self::BLOCK);

            foreach ($this->referencesTo($state, (string) $table['name'], $ids) as $key => $reference) {
                $state['references'][$key] ??= $reference + ['count' => 0];
                $state['references'][$key]['count'] += $reference['count'];
            }

            $state['offset'] = $offset;

            if ($end) {
                $state['t']++;
                $state['offset'] = 0;
            }
        } while ($more());

        return $state;
    }

    /**
     * Verweise von aussen auf die ids einer Tabelle: Schlüssel „Tabelle.Feld“ => Bezeichnungen und Anzahl.
     *
     * @param  array<string, mixed>  $state
     * @param  list<int>  $ids
     * @return array<string, array{app: string, table: string, field: string, count: int}>
     */
    public function referencesTo(array $state, string $target, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $restored = array_filter(array_column($state['tables'], 'name'));
        $found = [];

        foreach (self::referencingFields($target) as $field) {
            /** @var CustomField $field */
            $owner = $field->customTable;

            if ($owner === null || in_array($owner->name, $restored, true)) {
                continue;
            }

            $count = $this->query((string) $owner->name)->whereIn($field->name, $ids)->count();

            if ($count > 0) {
                $found[$owner->name.'.'.$field->name] = [
                    'app' => (string) ($owner->app_id === null ? '' : App::query()->find($owner->app_id)?->displayName()),
                    'table' => (string) $owner->label,
                    'field' => (string) $field->label,
                    'count' => $count,
                ];
            }
        }

        return $found;
    }

    /**
     * Hindernisse aus dem Zustand nach der Prüfung, als Texte.
     *
     * @param  array<string, mixed>  $state
     * @return list<string>
     */
    public static function obstacles(array $state): array
    {
        $obstacles = [];

        foreach ((array) ($state['references'] ?? []) as $reference) {
            $obstacles[] = trans_choice('apps.restore.obstacles.reference', (int) $reference['count'], $reference);
        }

        foreach ($state['tables'] as $table) {
            if (($table['required_new'] ?? []) !== [] && (int) ($table['counts']['insert'] ?? 0) > 0) {
                $obstacles[] = __('apps.restore.obstacles.required_new', ['table' => (string) $table['label'], 'fields' => implode(', ', $table['required_new']), 'count' => (int) $table['counts']['insert']]);
            }
        }

        foreach ((array) ($state['type_errors'] ?? []) as $error) {
            $obstacles[] = trans_choice('apps.restore.obstacles.type', (int) $error['count'], ['table' => $error['table'], 'field' => $error['field'], 'count' => (int) $error['count'], 'examples' => implode(', ', $error['examples'])]);
        }

        foreach ((array) ($state['duplicates'] ?? []) as $duplicate) {
            $obstacles[] = trans_choice('apps.restore.obstacles.unique', (int) $duplicate['count'], $duplicate);
        }

        return $obstacles;
    }

    /**
     * Ein Block der Sicherung gegen den heutigen Bereich derselben ids.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $table
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    private function block(array $state, array $table, Closure $path): array
    {
        $index = (int) $state['t'];
        [$rows, $offset, $end] = AppBackupReader::lines($path(AppBackupReader::tableFile((string) $table['uuid'])), (int) $state['offset'], self::BLOCK);
        $previous = (int) ($state['previous'] ?? 0);
        $last = $rows === [] ? $previous : (int) end($rows)['id'];
        $columns = $table['columns'];

        $current = $this->query((string) $table['name'])
            ->where('id', '>', $previous)->where('id', '<=', $last)
            ->get(array_values(array_unique(array_column($columns, 'column'))))
            ->keyBy(static fn (object $row): int => (int) $row->id);
        $counts = $table['counts'];
        $byId = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $byId[$id] = true;
            $state = $this->checkValues($state, $table, $row, $path);
            $existing = $current->get($id);

            if ($existing === null) {
                $counts['insert']++;
            } elseif (self::differs($existing, $row, $columns)) {
                $counts['update']++;
            } else {
                $counts['same']++;
            }
        }

        $delete = $current->keys()->reject(static fn (int $id): bool => isset($byId[$id]))->values()->all();
        $counts['delete'] += count($delete);
        self::appendIds($path(self::deleteFile((string) $state['mode'], (string) $table['uuid'])), $delete);
        $state = $this->outgoing($state, $table, $rows);

        $state['tables'][$index]['counts'] = $counts;
        $state['offset'] = $offset;
        $state['previous'] = $last;

        if ($end) {
            $state['tail'] = true;
        }

        return $state;
    }

    /**
     * Heutige ids über der letzten id der Sicherung: seit der Sicherung neu, werden gelöscht.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $table
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    private function tailBlock(array $state, array $table, Closure $path): array
    {
        $ids = $this->query((string) $table['name'])->where('id', '>', (int) $state['previous'])->orderBy('id')->limit(self::BLOCK)
            ->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        self::appendIds($path(self::deleteFile((string) $state['mode'], (string) $table['uuid'])), $ids);
        $state['tables'][(int) $state['t']]['counts']['delete'] += count($ids);

        if (count($ids) < self::BLOCK) {
            return $this->finishTable($state, $table, $path);
        }

        $state['previous'] = (int) end($ids);

        return $state;
    }

    /**
     * Ende einer Tabelle: eindeutige Felder auf Doppel prüfen, weiter zur nächsten.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $table
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    private function finishTable(array $state, array $table, Closure $path): array
    {
        foreach ($table['columns'] as $column) {
            $file = $path($state['mode'].'-unique-'.$table['uuid'].'-'.$column['column'].'.txt');

            if (! $column['unique'] || ! File::exists($file)) {
                continue;
            }

            $doubles = array_filter(array_count_values(array_filter(explode("\n", (string) File::get($file)))), static fn (int $n): bool => $n > 1);

            if ($doubles !== []) {
                $state['duplicates'][] = ['table' => (string) $table['label'], 'field' => (string) $column['label'], 'count' => count($doubles)];
            }
        }

        return self::nextTable($state);
    }

    /**
     * Typ, Länge und eindeutige Werte einer Zeile der Sicherung nach heutigem Aufbau.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $table
     * @param  array<string, mixed>  $row
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    private function checkValues(array $state, array $table, array $row, Closure $path): array
    {
        foreach ($table['columns'] as $name => $column) {
            if ($column['field_id'] === null) {
                continue;
            }

            $value = $row[$name] ?? null;

            if (! RestorePlan::fits($value, $column)) {
                $key = $table['uuid'].'.'.$column['column'];
                $state['type_errors'][$key] ??= ['table' => (string) $table['label'], 'field' => (string) $column['label'], 'count' => 0, 'examples' => []];
                $state['type_errors'][$key]['count']++;

                if (count($state['type_errors'][$key]['examples']) < RestorePlan::EXAMPLES) {
                    $state['type_errors'][$key]['examples'][] = '#'.$row['id'].': '.mb_strimwidth(is_scalar($value) ? (string) $value : (string) json_encode($value), 0, 40, '…');
                }
            }

            if ($column['unique'] && $value !== null && $value !== '' && ($row['deleted_at'] ?? null) === null) {
                File::append($path($state['mode'].'-unique-'.$table['uuid'].'-'.$column['column'].'.txt'), md5((string) json_encode(RestorePlan::normalized($value, (string) $column['type'])))."\n");
            }
        }

        return $state;
    }

    /**
     * Verweise nach aussen auf Datensätze, die es nicht mehr gibt (werden beim Einspielen geleert): zählen.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $table
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function outgoing(array $state, array $table, array $rows): array
    {
        foreach ($table['columns'] as $name => $column) {
            if ($column['relation'] === null || $column['intra']) {
                continue;
            }

            $missing = $this->missingTargets((string) $column['relation'], array_column($rows, $name));
            $count = count(array_filter($rows, static fn (array $row): bool => isset($missing[(int) ($row[$name] ?? 0)])));

            if ($count > 0) {
                $key = $table['uuid'].'.'.$column['column'];
                $state['emptied'][$key] ??= ['table' => (string) $table['label'], 'field' => (string) $column['label'], 'count' => 0];
                $state['emptied'][$key]['count'] += $count;
            }
        }

        return $state;
    }

    /**
     * Ziel-ids, die es in der Tabelle nicht (mehr) gibt.
     *
     * @param  list<mixed>  $values
     * @return array<int, true>
     */
    public function missingTargets(string $target, array $values): array
    {
        $ids = array_values(array_unique(array_map('intval', array_filter($values, static fn (mixed $v): bool => $v !== null && $v !== ''))));

        if ($ids === []) {
            return [];
        }

        $existing = CustomTable::query()->where('name', $target)->exists()
            ? $this->query($target)->whereIn('id', $ids)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all()
            : [];

        return array_fill_keys(array_diff($ids, $existing), true);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, array<string, mixed>>  $columns
     */
    public static function differs(object $existing, array $row, array $columns): bool
    {
        foreach ($columns as $name => $column) {
            if ($name === 'id') {
                continue;
            }

            $now = AppBackupFormat::value($existing->{$column['column']} ?? null, (string) $column['type']);

            if (! RestorePlan::same($now, RestorePlan::normalized($row[$name] ?? null, (string) $column['type']))) {
                return true;
            }
        }

        return false;
    }

    /** @return iterable<CustomField> Verknüpfungsfelder aller Designer-Tabellen, die auf $target zeigen */
    public static function referencingFields(string $target): iterable
    {
        return CustomField::query()->with('customTable')->where('type', FieldType::Relation->value)->get()
            ->filter(static fn (CustomField $field): bool => ($field->optionsArray()['table'] ?? null) === $target
                && $field->customTable !== null && ! $field->customTable->isExternal());
    }

    /**
     * Bis zu $limit ids ab Byte-Position $offset.
     *
     * @return array{0: list<int>, 1: int, 2: bool}
     */
    public static function ids(string $file, int $offset, int $limit): array
    {
        $handle = fopen($file, 'r');

        if ($handle === false) {
            return [[], $offset, true];
        }

        try {
            fseek($handle, $offset);
            $ids = [];

            while (count($ids) < $limit && ($line = fgets($handle)) !== false) {
                if (trim($line) !== '') {
                    $ids[] = (int) trim($line);
                }
            }

            $position = (int) ftell($handle);

            return [$ids, $position, fgets($handle) === false];
        } finally {
            fclose($handle);
        }
    }

    /** @param  list<int>  $ids */
    private static function appendIds(string $file, array $ids): void
    {
        File::append($file, $ids === [] ? '' : implode("\n", $ids)."\n");
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function nextTable(array $state): array
    {
        $state['t']++;
        $state['offset'] = 0;
        $state['previous'] = 0;
        $state['tail'] = false;

        return $state;
    }

    private function query(string $table): Builder
    {
        return $this->namespace->connection()->table($this->namespace->qualify($table));
    }
}
