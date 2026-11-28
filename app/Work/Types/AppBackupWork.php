<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Apps\AppLock;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackupWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\User;
use App\Work\CleansUp;
use App\Work\DescribesProgress;
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use Throwable;

/**
 * Arbeit „App sichern“ (B-141, W1, BACKUP_RESTORE.md §4): die Daten einer App als „saft-appdata/1“.
 *
 * - prepare() sperrt die App (nur lesbar, AppLock) und zählt die Zeilen; jeder Schritt verlängert die Sperre. Ist sie
 *   abgelaufen (Arbeit lag zu lange), scheitert die Sicherung, statt einen gemischten Stand zu liefern.
 * - Phasen „tables“, „files“ und „pack“ schreibt AppBackupWriter (auch für die Sicherung vor einer Wiederherstellung);
 *   nach dem Packen wird entsperrt.
 *
 * Parameter: app (ID), kind (AppBackupFormat::KINDS), files (mit Dateien), keep/days (Aufbewahrung, nur „scheduled“).
 */
final readonly class AppBackupWork implements CleansUp, DescribesProgress, WorkType
{
    public const string KEY = 'app_backup';

    public function __construct(
        private AppLock $lock,
        private AppBackupWriter $writer,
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
        $token = $this->lock->acquire($app, AppLock::BACKUP);

        try {
            [$state, $total] = $this->writer->begin($app);
        } catch (Throwable $e) {
            $this->lock->release($app->id, $token);

            throw $e;
        }

        return new WorkPlan(['token' => $token, ...$state], $total);
    }

    public function step(WorkStep $step): StepOutcome
    {
        $state = $step->state;
        $app = $this->app($step->parameters);
        $withFiles = (bool) ($step->parameters['files'] ?? true);

        if (! $this->lock->renew($app->id, (string) $state['token'])) {
            throw new BusinessRuleException(__('apps.backups.lock_lost'));
        }

        $path = static fn (string $file): string => $step->path($file);

        if ($state['phase'] !== 'pack') {
            [$state, $done] = $this->writer->advance($state, $path, static fn (): bool => $step->remaining() > 1, $withFiles);

            return StepOutcome::continue($state, $done);
        }

        $user = auth()->user();
        $kind = (string) ($step->parameters['kind'] ?? AppBackupFormat::MANUAL);
        $result = $this->writer->pack($state, $path, $app, $kind, $withFiles, $user instanceof User ? $user : null, [
            'keep' => isset($step->parameters['keep']) ? (int) $step->parameters['keep'] : null,
            'days' => isset($step->parameters['days']) ? (int) $step->parameters['days'] : null,
        ]);
        $this->lock->release($app->id, (string) $state['token']);

        return StepOutcome::finished(
            __('apps.backups.done', ['backup' => $result['backup'], 'rows' => number_format($result['rows'], 0, '.', '\'')]),
            $result,
        );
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

    /** @param  array<string, mixed>  $parameters */
    private function app(array $parameters): App
    {
        return App::query()->find((int) ($parameters['app'] ?? 0)) ?? throw new BusinessRuleException(__('apps.backups.app_missing'));
    }
}
