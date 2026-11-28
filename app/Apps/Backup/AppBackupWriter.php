<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\Apps\Definition\AppDefinition;
use App\DynamicData\DynamicDataNamespace;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\User;
use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Schreibt eine App-Sicherung „saft-appdata/1“ in Schritten (B-141): von der Arbeit „App sichern“ und als Sicherung
 * „vor Wiederherstellen“ von der Arbeit „App wiederherstellen“ (W2). Die Sperre der App verwaltet der Aufrufer.
 *
 * - begin(): Tabellen der App in Reihenfolge und ihre Zeilen (für den Fortschritt).
 * - advance(): Phase „tables“ (Blöcke nach id als JSON Lines), Phase „files“ (Datei-Angaben; Dateien auf lokalen
 *   Disks werden erst beim Packen gelesen, andere vorher kopiert); kehrt zurück, wenn die Zeit um ist oder „pack“ dran ist.
 * - pack(): Definition, Manifest, ZIP (Dateien ungepackt), nach storage/backups/apps, Seitendatei, Aufräumen, Protokoll.
 *   ZipArchive schreibt erst beim Schliessen, darum wird nur einmal gepackt.
 *
 * Gelesen wird mit dem Query Builder (Rohwerte, keine Lesestelle über DynamicRecord, keine Zeilenrechte).
 */
final readonly class AppBackupWriter
{
    public const int BLOCK = 1000;

    public const int FILE_BLOCK = 200;

    public function __construct(
        private AppBackups $backups,
        private DynamicDataNamespace $namespace,
    ) {}

    /**
     * Anfangszustand und Anzahl Zeilen.
     *
     * @return array{0: array<string, mixed>, 1: int}
     */
    public function begin(App $app): array
    {
        $list = [];
        $total = 0;

        foreach (CustomTable::query()->designer()->where('app_id', $app->id)->orderBy('id')->get() as $table) {
            $rows = $this->query($table)->count();
            $list[] = ['id' => $table->id, 'uuid' => (string) $table->uuid, 'name' => (string) $table->name, 'rows' => $rows];
            $total += $rows;
        }

        return [[
            'phase' => 'tables',
            'tables' => $list,
            't' => 0,
            'after' => 0,
            'max' => [],
            'files_after' => '',
            'file_count' => 0,
            'missing' => 0,
            'started_at' => now()->toIso8601String(),
        ], $total];
    }

    /**
     * Weiter bis „pack“ oder bis $more() false liefert.
     *
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path  Datei im Ordner der Arbeit
     * @param  Closure(): bool  $more  noch Zeit für einen Block?
     * @return array{0: array<string, mixed>, 1: int} Zustand, geschriebene Zeilen
     */
    public function advance(array $state, Closure $path, Closure $more, bool $withFiles): array
    {
        $done = 0;

        while ($state['phase'] !== 'pack') {
            if ($state['phase'] === 'tables') {
                [$state, $rows] = $this->tableBlock($state, $path);
                $done += $rows;
            } else {
                $state = $this->fileBlock($state, $path, $withFiles);
            }

            if (! $more()) {
                break;
            }
        }

        return [$state, $done];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @param  array{keep?: int|null, days?: int|null, protect?: list<string>}  $retention  keep/days nur für „scheduled“;
     *                                                                                      protect: nicht löschen (die Quelle einer Wiederherstellung)
     * @return array{backup: string, rows: int, files: int, missing: int}
     */
    public function pack(array $state, Closure $path, App $app, string $kind, bool $withFiles, ?User $user, array $retention = []): array
    {
        $zipPath = $path('backup.zip');
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Die ZIP-Datei der App-Sicherung lässt sich nicht anlegen.');
        }

        $tables = [];
        $rows = 0;

        foreach ($state['tables'] as $entry) {
            $file = $path('table-'.$entry['uuid'].'.jsonl');
            File::append($file, '');
            $table = CustomTable::query()->with('fields')->find($entry['id']);
            $count = self::lineCount($file);
            $rows += $count;
            $tables[] = [
                'uuid' => $entry['uuid'],
                'name' => $entry['name'],
                'rows' => $count,
                'max_id' => $state['max'][$entry['uuid']] ?? null,
                'sha256' => hash_file('sha256', $file),
                'columns' => $table === null ? [] : AppBackupFormat::columns($table),
            ];
            $zip->addFile($file, AppBackupFormat::tableEntry((string) $entry['uuid']));
        }

        $recordFiles = $path('record_files.jsonl');
        File::append($recordFiles, '');
        $zip->addFile($recordFiles, AppBackupFormat::RECORD_FILES);

        $pack = $path('pack.jsonl');
        File::append($pack, '');

        foreach (File::lines($pack) as $line) {
            if ($line === '') {
                continue;
            }

            $file = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $zip->addFile($file['path'], $file['entry']);
            $zip->setCompressionName($file['entry'], ZipArchive::CM_STORE);
        }

        $manifest = [
            'format' => AppBackupFormat::FORMAT,
            'saft_version' => (string) config('saft.version'),
            'migration' => DB::table('migrations')->orderByDesc('id')->value('migration'),
            'database' => $this->namespace->connection()->getDriverName(),
            'kind' => $kind,
            'started_at' => $state['started_at'],
            'finished_at' => now()->toIso8601String(),
            'user' => $user instanceof User ? ['id' => $user->id, 'name' => $user->name] : null,
            'app' => [
                'uuid' => $app->uuid,
                'name' => $app->name,
                'prefix' => $app->prefix,
                'version' => $app->version,
                'interface_version' => $app->interface_version,
            ],
            'rows' => $rows,
            'tables' => $tables,
            'files' => ['included' => $withFiles, 'count' => (int) $state['file_count'], 'missing' => (int) $state['missing']],
        ];

        $definition = app(AppDefinition::class)->build($app, [], $user);
        $zip->addFromString('definition.json', json_encode($definition, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $zip->addFromString(AppBackupFormat::MANIFEST, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        if (! $zip->close()) {
            throw new RuntimeException('Die ZIP-Datei der App-Sicherung konnte nicht geschrieben werden.');
        }

        $name = $this->backups->store($app, $zipPath, $manifest);
        $this->prune($app, $kind, $retention);

        activity('apps')->causedBy($user)->performedOn($app)->event('backed_up')
            ->withProperties(['backup' => $name, 'kind' => $kind, 'rows' => $rows, 'files' => (int) $state['file_count']])
            ->log(__('apps.backups.log', ['name' => $app->displayName(), 'backup' => $name]));

        return ['backup' => $name, 'rows' => $rows, 'files' => (int) $state['file_count'], 'missing' => (int) $state['missing']];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array{0: array<string, mixed>, 1: int}
     */
    private function tableBlock(array $state, Closure $path): array
    {
        if ($state['t'] >= count($state['tables'])) {
            $state['phase'] = 'files';

            return [$state, 0];
        }

        $entry = $state['tables'][$state['t']];
        $table = CustomTable::query()->with('fields')->findOrFail($entry['id']);
        $columns = AppBackupFormat::columns($table);
        $rows = $this->query($table)->where('id', '>', (int) $state['after'])->orderBy('id')->limit(self::BLOCK)
            ->get(array_column($columns, 'name'));

        $lines = '';

        foreach ($rows as $row) {
            $lines .= json_encode(AppBackupFormat::row($row, $columns), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        }

        File::append($path('table-'.$entry['uuid'].'.jsonl'), $lines);

        if ($rows->isNotEmpty()) {
            $state['after'] = (int) $rows->last()->id;
            $state['max'][$entry['uuid']] = $state['after'];
        }

        if ($rows->count() < self::BLOCK) {
            $state['t']++;
            $state['after'] = 0;
        }

        return [$state, $rows->count()];
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    private function fileBlock(array $state, Closure $path, bool $withFiles): array
    {
        $uuids = array_column($state['tables'], 'uuid', 'id');
        $rows = DB::table('record_files')->whereIn('custom_table_id', array_keys($uuids))->whereNotNull('record_id')
            ->when($state['files_after'] !== '', static fn ($query) => $query->where('id', '>', (string) $state['files_after']))->orderBy('id')->limit(self::FILE_BLOCK)->get();
        $lines = '';
        $pack = '';

        foreach ($rows as $row) {
            $values = (array) $row;
            $values['custom_table'] = $uuids[$row->custom_table_id] ?? null;
            unset($values['custom_table_id']);
            $lines .= json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";

            if ($withFiles && ($source = $this->fileSource($path, $row)) !== null) {
                $pack .= json_encode(['entry' => AppBackupFormat::fileEntry((string) $row->id), 'path' => $source], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
            } elseif ($withFiles) {
                $state['missing']++;
            }
        }

        File::append($path('record_files.jsonl'), $lines);
        File::append($path('pack.jsonl'), $pack);
        $state['file_count'] += $rows->count();

        if ($rows->isNotEmpty()) {
            $state['files_after'] = (string) $rows->last()->id;
        }

        if ($rows->count() < self::FILE_BLOCK) {
            $state['phase'] = 'pack';
        }

        return $state;
    }

    /**
     * Pfad, aus dem beim Packen gelesen wird; null, wenn die Datei fehlt.
     *
     * @param  Closure(string): string  $path
     */
    private function fileSource(Closure $path, object $row): ?string
    {
        $disk = Storage::disk((string) $row->disk);

        if (! $disk->exists((string) $row->path)) {
            return null;
        }

        if (config('filesystems.disks.'.$row->disk.'.driver') === 'local') {
            return $disk->path((string) $row->path);
        }

        $target = $path('blob-'.$row->id);
        $stream = $disk->readStream((string) $row->path);
        $out = fopen($target, 'w');

        try {
            if (! is_resource($stream) || $out === false || stream_copy_to_stream($stream, $out) === false) {
                throw new RuntimeException('Datei der Sicherung nicht kopiert: '.$row->path);
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }

            if (is_resource($out)) {
                fclose($out);
            }
        }

        return $target;
    }

    /** @param  array{keep?: int|null, days?: int|null, protect?: list<string>}  $retention */
    private function prune(App $app, string $kind, array $retention): void
    {
        $protect = $retention['protect'] ?? [];

        if ($kind === AppBackupFormat::SCHEDULED) {
            $this->backups->prune($app, [AppBackupFormat::SCHEDULED], (int) ($retention['keep'] ?? AppBackups::DEFAULT_KEEP), (int) ($retention['days'] ?? AppBackups::DEFAULT_DAYS), $protect);

            return;
        }

        $others = array_values(array_diff(AppBackupFormat::KINDS, [AppBackupFormat::SCHEDULED]));
        $this->backups->prune($app, $others, AppBackups::DEFAULT_KEEP, AppBackups::DEFAULT_DAYS, $protect);
    }

    public static function lineCount(string $file): int
    {
        $count = 0;
        $handle = fopen($file, 'r');

        while ($handle !== false && ($line = fgets($handle)) !== false) {
            $count += trim($line) === '' ? 0 : 1;
        }

        if ($handle !== false) {
            fclose($handle);
        }

        return $count;
    }

    private function query(CustomTable $table): Builder
    {
        return $this->namespace->connection()->table($this->namespace->qualify((string) $table->name));
    }
}
