<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Apps\AppLock;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Apps\Definition\AppDefinition;
use App\DynamicData\DynamicDataNamespace;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\User;
use App\Work\CleansUp;
use App\Work\DescribesProgress;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Arbeit „App sichern“ (B-141, W1, BACKUP_RESTORE.md §4): die Daten einer App als „saft-appdata/1“.
 *
 * - prepare() sperrt die App (nur lesbar, AppLock) und zählt die Zeilen; jeder Schritt verlängert die Sperre. Ist sie
 *   abgelaufen (Arbeit lag zu lange), scheitert die Sicherung, statt einen gemischten Stand zu liefern.
 * - Phase „tables“: je Designer-Tabelle Blöcke nach id mit dem Query Builder (Rohwerte, keine Lesestelle über
 *   DynamicRecord, keine Zeilenrechte), als JSON Lines in den Ordner der Arbeit.
 * - Phase „files“: Datei-Angaben (record_files) in Blöcken; Dateien auf lokalen Disks werden erst beim Packen gelesen,
 *   andere (S3) vorher in den Ordner der Arbeit kopiert.
 * - Phase „pack“: Definition, Manifest, ZIP (Dateien ungepackt), nach storage/backups/apps, Seitendatei, entsperren,
 *   aufräumen, Protokoll. ZipArchive schreibt erst beim Schliessen, darum wird nur einmal gepackt.
 *
 * Parameter: app (ID), kind (AppBackupFormat::KINDS), files (mit Dateien), keep/days (Aufbewahrung, nur „scheduled“).
 */
final readonly class AppBackupWork implements CleansUp, DescribesProgress, WorkType
{
    public const string KEY = 'app_backup';

    public const int BLOCK = 1000;

    public const int FILE_BLOCK = 200;

    public function __construct(
        private AppLock $lock,
        private AppBackups $backups,
        private DynamicDataNamespace $namespace,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.app_backup');
    }

    public function describe(array $parameters): string
    {
        return App::query()->find((int) ($parameters['app'] ?? 0))?->displayName() ?? __('apps.backups.app_missing');
    }

    public function prepare(array $parameters): WorkPlan
    {
        $app = $this->app($parameters);
        $tables = CustomTable::query()->designer()->where('app_id', $app->id)->orderBy('id')->get();
        $token = $this->lock->acquire($app, AppLock::BACKUP);

        try {
            $list = [];
            $total = 0;

            foreach ($tables as $table) {
                $rows = $this->query($table)->count();
                $list[] = ['id' => $table->id, 'uuid' => (string) $table->uuid, 'name' => (string) $table->name, 'rows' => $rows];
                $total += $rows;
            }
        } catch (Throwable $e) {
            $this->lock->release($app->id, $token);

            throw $e;
        }

        return new WorkPlan([
            'token' => $token,
            'phase' => 'tables',
            'tables' => $list,
            't' => 0,
            'after' => 0,
            'max' => [],
            'files_after' => '',
            'file_count' => 0,
            'missing' => 0,
            'started_at' => now()->toIso8601String(),
        ], $total);
    }

    public function step(WorkStep $step): StepOutcome
    {
        $state = $step->state;
        $app = $this->app($step->parameters);

        if (! $this->lock->renew($app->id, (string) $state['token'])) {
            throw new BusinessRuleException(__('apps.backups.lock_lost'));
        }

        return match ($state['phase']) {
            'tables' => $this->tables($step, $state),
            'files' => $this->files($step, $state, (bool) ($step->parameters['files'] ?? true)),
            default => $this->pack($step, $state, $app),
        };
    }

    public function abort(WorkStep $step, string $status, string $message): void
    {
        if (isset($step->state['token'])) {
            $this->lock->release((int) ($step->parameters['app'] ?? 0), (string) $step->state['token']);
        }
    }

    public function progress(array $state, int $done, ?int $total): ?string
    {
        return match ($state['phase'] ?? null) {
            'tables' => __('apps.backups.progress.tables', ['table' => (string) ($state['tables'][$state['t']]['name'] ?? '')]),
            'files' => __('apps.backups.progress.files', ['count' => (int) ($state['file_count'] ?? 0)]),
            'pack' => __('apps.backups.progress.pack'),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function tables(WorkStep $step, array $state): StepOutcome
    {
        $done = 0;

        do {
            if ($state['t'] >= count($state['tables'])) {
                $state['phase'] = 'files';

                break;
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

            File::append($step->path('table-'.$entry['uuid'].'.jsonl'), $lines);
            $done += $rows->count();

            if ($rows->isNotEmpty()) {
                $state['after'] = (int) $rows->last()->id;
                $state['max'][$entry['uuid']] = $state['after'];
            }

            if ($rows->count() < self::BLOCK) {
                $state['t']++;
                $state['after'] = 0;
            }
        } while ($step->remaining() > 1);

        return StepOutcome::continue($state, $done);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function files(WorkStep $step, array $state, bool $withFiles): StepOutcome
    {
        $uuids = array_column($state['tables'], 'uuid', 'id');

        do {
            $rows = DB::table('record_files')->whereIn('custom_table_id', array_keys($uuids))->whereNotNull('record_id')
                ->when($state['files_after'] !== '', static fn ($query) => $query->where('id', '>', (string) $state['files_after']))->orderBy('id')->limit(self::FILE_BLOCK)->get();
            $lines = '';
            $pack = '';

            foreach ($rows as $row) {
                $values = (array) $row;
                $values['custom_table'] = $uuids[$row->custom_table_id] ?? null;
                unset($values['custom_table_id']);
                $lines .= json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";

                if ($withFiles && ($source = $this->fileSource($step, $row)) !== null) {
                    $pack .= json_encode(['entry' => AppBackupFormat::fileEntry((string) $row->id), 'path' => $source], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
                } elseif ($withFiles) {
                    $state['missing']++;
                }
            }

            File::append($step->path('record_files.jsonl'), $lines);
            File::append($step->path('pack.jsonl'), $pack);
            $state['file_count'] += $rows->count();

            if ($rows->isNotEmpty()) {
                $state['files_after'] = (string) $rows->last()->id;
            }

            if ($rows->count() < self::FILE_BLOCK) {
                $state['phase'] = 'pack';

                break;
            }
        } while ($step->remaining() > 1);

        return StepOutcome::continue($state);
    }

    /** Pfad, aus dem beim Packen gelesen wird; null, wenn die Datei fehlt. */
    private function fileSource(WorkStep $step, object $row): ?string
    {
        $disk = Storage::disk((string) $row->disk);

        if (! $disk->exists((string) $row->path)) {
            return null;
        }

        if (config('filesystems.disks.'.$row->disk.'.driver') === 'local') {
            return $disk->path((string) $row->path);
        }

        $target = $step->path('blob-'.$row->id);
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

    /**
     * @param  array<string, mixed>  $state
     */
    private function pack(WorkStep $step, array $state, App $app): StepOutcome
    {
        $user = auth()->user();
        $kind = (string) ($step->parameters['kind'] ?? AppBackupFormat::MANUAL);
        $withFiles = (bool) ($step->parameters['files'] ?? true);
        $zipPath = $step->path('backup.zip');
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Die ZIP-Datei der App-Sicherung lässt sich nicht anlegen.');
        }

        $tables = [];
        $rows = 0;

        foreach ($state['tables'] as $entry) {
            $file = $step->path('table-'.$entry['uuid'].'.jsonl');
            File::append($file, '');
            $table = CustomTable::query()->with('fields')->find($entry['id']);
            $count = (int) $this->lineCount($file);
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

        $recordFiles = $step->path('record_files.jsonl');
        File::append($recordFiles, '');
        $zip->addFile($recordFiles, 'record_files.jsonl');

        foreach (File::lines($step->path('pack.jsonl')) as $line) {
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

        $definition = app(AppDefinition::class)->build($app, [], $user instanceof User ? $user : null);
        $zip->addFromString('definition.json', json_encode($definition, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        if (! $zip->close()) {
            throw new RuntimeException('Die ZIP-Datei der App-Sicherung konnte nicht geschrieben werden.');
        }

        $name = $this->backups->store($app, $zipPath, $manifest);
        $this->lock->release($app->id, (string) $state['token']);

        $this->prune($app, $kind, $step->parameters);

        activity('apps')->causedBy($user)->performedOn($app)->event('backed_up')
            ->withProperties(['backup' => $name, 'kind' => $kind, 'rows' => $rows, 'files' => (int) $state['file_count']])
            ->log(__('apps.backups.log', ['name' => $app->displayName(), 'backup' => $name]));

        return StepOutcome::finished(
            __('apps.backups.done', ['backup' => $name, 'rows' => number_format($rows, 0, '.', '\'')]),
            ['backup' => $name, 'rows' => $rows, 'files' => (int) $state['file_count'], 'missing' => (int) $state['missing']],
        );
    }

    /** @param  array<string, mixed>  $parameters */
    private function prune(App $app, string $kind, array $parameters): void
    {
        if ($kind === AppBackupFormat::SCHEDULED) {
            $this->backups->prune($app, [AppBackupFormat::SCHEDULED], (int) ($parameters['keep'] ?? AppBackups::DEFAULT_KEEP), (int) ($parameters['days'] ?? AppBackups::DEFAULT_DAYS));

            return;
        }

        $others = array_values(array_diff(AppBackupFormat::KINDS, [AppBackupFormat::SCHEDULED]));
        $this->backups->prune($app, $others, AppBackups::DEFAULT_KEEP, AppBackups::DEFAULT_DAYS);
    }

    private function lineCount(string $file): int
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

    /** @return Builder */
    private function query(CustomTable $table)
    {
        return $this->namespace->connection()->table($this->namespace->qualify((string) $table->name));
    }

    /** @param  array<string, mixed>  $parameters */
    private function app(array $parameters): App
    {
        return App::query()->find((int) ($parameters['app'] ?? 0)) ?? throw new BusinessRuleException(__('apps.backups.app_missing'));
    }
}
