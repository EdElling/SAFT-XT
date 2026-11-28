<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\AppBackupWork;
use App\Work\WorkService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Die App-Sicherungen einer Installation (B-141, W1): je App ein Ordner storage/backups/apps/<uuid der App> mit den
 * ZIP-Dateien und daneben je einer Seitendatei mit dem Manifest, damit die Liste kein ZIP öffnen muss. Keine
 * Systemtabelle: Massgeblich ist, was im Ordner liegt.
 */
final readonly class AppBackups
{
    /** Aufbewahrung von Sicherungen von Hand und vor Aktualisieren/Entfernen (die Aufgabe hat eigene Werte). */
    public const int DEFAULT_KEEP = 5;

    public const int DEFAULT_DAYS = 90;

    public function __construct(private WorkService $work) {}

    public function root(): string
    {
        return storage_path('backups/apps');
    }

    public function directory(App|string $app): string
    {
        return $this->root().'/'.($app instanceof App ? $app->uuid : basename($app));
    }

    /**
     * Sicherungen der App, neueste zuerst.
     *
     * @return list<array<string, mixed>> Manifest mit „file“ (Name der ZIP-Datei) und „size“ (Bytes)
     */
    public function list(App $app): array
    {
        $backups = [];

        foreach (File::glob($this->directory($app).'/*'.AppBackupFormat::SIDECAR) ?: [] as $sidecar) {
            $manifest = json_decode((string) File::get($sidecar), true);
            $zip = substr($sidecar, 0, -strlen(AppBackupFormat::SIDECAR)).AppBackupFormat::EXTENSION;

            if (! is_array($manifest) || ! File::exists($zip)) {
                continue;
            }

            $backups[] = $manifest + ['file' => basename($zip), 'size' => File::size($zip)];
        }

        usort($backups, static fn (array $a, array $b): int => strcmp((string) $b['file'], (string) $a['file']));

        return $backups;
    }

    /** Pfad einer Sicherung der App; nur Namen aus dem Ordner der App. */
    public function path(App $app, string $file): string
    {
        $path = $this->directory($app).'/'.basename($file);

        if (! str_ends_with($path, AppBackupFormat::EXTENSION) || ! File::exists($path)) {
            throw new BusinessRuleException(__('apps.backups.missing', ['file' => basename($file)]));
        }

        return $path;
    }

    public function delete(App $app, string $file): void
    {
        $path = $this->path($app, $file);
        File::delete([$path, substr($path, 0, -strlen(AppBackupFormat::EXTENSION)).AppBackupFormat::SIDECAR]);
    }

    /**
     * Fertige Sicherung aus dem Ordner der Arbeit übernehmen (Rechte 0600) und die Seitendatei schreiben.
     *
     * @param  array<string, mixed>  $manifest
     * @return string Name der Sicherung
     */
    public function store(App $app, string $zip, array $manifest): string
    {
        $directory = $this->directory($app);
        File::ensureDirectoryExists($directory, 0700);
        $slug = filled($app->prefix) ? rtrim((string) $app->prefix, '_') : str($app->displayName())->slug()->toString();
        $base = $slug.'_'.Carbon::parse((string) $manifest['finished_at'])->format('Ymd_His');
        $name = $base;

        for ($n = 2; File::exists($directory.'/'.$name.AppBackupFormat::EXTENSION); $n++) {
            $name = $base.'_'.$n;
        }

        File::move($zip, $directory.'/'.$name.AppBackupFormat::EXTENSION);
        File::chmod($directory.'/'.$name.AppBackupFormat::EXTENSION, 0600);
        File::put($directory.'/'.$name.AppBackupFormat::SIDECAR, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        File::chmod($directory.'/'.$name.AppBackupFormat::SIDECAR, 0600);

        return $name.AppBackupFormat::EXTENSION;
    }

    /**
     * Alte Sicherungen löschen: von den Sicherungen der genannten Arten bleiben die neuesten $keep immer, von den
     * übrigen werden alle gelöscht, die älter als $days Tage sind.
     *
     * @param  list<string>  $kinds
     * @param  list<string>  $protect  Dateien, die bleiben (Quelle einer laufenden Wiederherstellung)
     * @return list<string> gelöschte Dateien
     */
    public function prune(App $app, array $kinds, int $keep, int $days, array $protect = []): array
    {
        $candidates = array_values(array_filter($this->list($app), static fn (array $b): bool => in_array($b['kind'] ?? null, $kinds, true)));
        $deleted = [];

        foreach (array_slice($candidates, max(0, $keep)) as $backup) {
            if (in_array($backup['file'], $protect, true) || ($days > 0 && Carbon::parse((string) $backup['finished_at'])->greaterThan(now()->subDays($days)))) {
                continue;
            }

            $this->delete($app, (string) $backup['file']);
            $deleted[] = (string) $backup['file'];
        }

        return $deleted;
    }

    /**
     * Sicherung starten und im Request mitarbeiten („Jetzt sichern“); kleine Apps sind danach fertig.
     *
     * @throws BusinessRuleException wenn die App gesperrt ist oder eine schreibende Arbeit läuft
     */
    public function start(App $app, User $user, bool $files = true): WorkItem
    {
        $this->assertStartable($app);

        return $this->work->startAndAdvance(AppBackupWork::KEY, self::parameters($app, AppBackupFormat::MANUAL, $files), $user, $app->id);
    }

    /**
     * Sicherung bis zum Ende ausführen (Aufgabe, Konsole, vor Aktualisieren und Entfernen).
     *
     * @param  array{keep?: int|null, days?: int|null}  $retention
     *
     * @throws BusinessRuleException wenn sie nicht gelingt
     */
    public function run(App $app, string $kind, ?User $user = null, bool $files = true, array $retention = []): WorkItem
    {
        $this->assertStartable($app);
        $item = $this->work->startAndDrive(AppBackupWork::KEY, self::parameters($app, $kind, $files) + $retention, $user, $app->id);

        if ($item->status !== WorkItem::DONE) {
            throw new BusinessRuleException(__('apps.backups.failed', ['name' => $app->displayName(), 'error' => (string) $item->message]));
        }

        return $item;
    }

    /**
     * Eine laufende Sicherung oder eine schreibende Arbeit verhindert den Start, bevor eine Arbeit angelegt ist.
     *
     * @throws BusinessRuleException
     */
    private function assertStartable(App $app): void
    {
        if (WorkItem::query()->where('type', AppBackupWork::KEY)->where('app_id', $app->id)->whereIn('status', WorkItem::OPEN)->exists()) {
            throw new BusinessRuleException(__('apps.backups.running', ['name' => $app->displayName()]), 'apps.backup_running');
        }
    }

    /** @return array{app: int, kind: string, files: bool} */
    private static function parameters(App $app, string $kind, bool $files): array
    {
        return ['app' => $app->id, 'kind' => $kind, 'files' => $files];
    }
}
