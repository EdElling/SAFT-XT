<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\Apps\AppLock;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\AppBackupWork;
use App\Work\Types\AppRestoreWork;
use App\Work\WorkService;

/**
 * App aus einer Sicherung wiederherstellen (B-141 W2): Probelauf für die Vorschau, Start nach der Bestätigung, Start auf
 * der Konsole. Nur der Super-Admin (BACKUP_RESTORE.md §11 Entscheid 1); App-Admins erst mit B-187.
 */
final readonly class AppRestores
{
    public function __construct(
        private AppBackups $backups,
        private WorkService $work,
    ) {}

    /**
     * Probelauf (ohne Sperre, ohne Schreiben) starten und im Request mitarbeiten; das Ergebnis ist die Vorschau.
     *
     * @throws BusinessRuleException
     */
    public function preview(App $app, string $file, User $user): WorkItem
    {
        $this->authorize($user);
        $this->assertStartable($app, $file);

        return $this->work->startAndAdvance(AppRestoreWork::KEY, self::parameters($app, $file, dryRun: true), $user, $app->id);
    }

    /**
     * Wiederherstellen nach der Bestätigung; kleine Apps sind danach fertig, sonst leitet der Aufrufer auf die Seite der Arbeit.
     *
     * @throws BusinessRuleException
     */
    public function start(App $app, string $file, User $user): WorkItem
    {
        $this->authorize($user);
        $this->assertStartable($app, $file);

        return $this->work->startAndAdvance(AppRestoreWork::KEY, self::parameters($app, $file), $user, $app->id);
    }

    /**
     * Bis zum Ende ausführen (Konsole, Tests).
     *
     * @throws BusinessRuleException
     */
    public function run(App $app, string $file, bool $dryRun = false, bool $recover = false, ?User $user = null): WorkItem
    {
        if ($user !== null) {
            $this->authorize($user);
        }

        $this->assertStartable($app, $file, $recover);

        return $this->work->startAndDrive(AppRestoreWork::KEY, self::parameters($app, $file, $dryRun, $recover), $user, $app->id);
    }

    /**
     * Wer in den letzten Minuten in der App geschrieben hat (Bestätigung).
     *
     * @return list<array{who: string, table: string, count: int, last: string}>
     */
    public function recentWriters(App $app): array
    {
        return AppActivity::recent(CustomTable::query()->designer()->where('app_id', $app->id)->pluck('name')->map(static fn (mixed $n): string => (string) $n)->all());
    }

    /** @throws BusinessRuleException */
    private function authorize(User $user): void
    {
        if (! $user->isSuperAdmin()) {
            throw new BusinessRuleException(__('apps.restore.errors.super_admin'), 'apps.restore_forbidden');
        }
    }

    /** @throws BusinessRuleException */
    private function assertStartable(App $app, string $file, bool $recover = false): void
    {
        $this->backups->path($app, $file);

        if (! $recover && (app(AppLock::class)->state($app->id)['kind'] ?? null) === AppLock::RESTORE_FAILED) {
            throw new BusinessRuleException(__('apps.restore.errors.held', ['name' => $app->displayName()]), AppLock::ERROR_CODE);
        }

        if (WorkItem::query()->whereIn('type', [AppBackupWork::KEY, AppRestoreWork::KEY])->where('app_id', $app->id)->whereIn('status', WorkItem::OPEN)->exists()) {
            throw new BusinessRuleException(__('apps.restore.errors.running', ['name' => $app->displayName()]), 'apps.restore_running');
        }
    }

    /** @return array{app: int, file: string, dry_run: bool, files: bool, recover: bool} */
    private static function parameters(App $app, string $file, bool $dryRun = false, bool $recover = false): array
    {
        return ['app' => $app->id, 'file' => basename($file), 'dry_run' => $dryRun, 'files' => true, 'recover' => $recover];
    }
}
