<?php

declare(strict_types=1);

namespace App\Work\Types;

use App\Apps\AppLock;
use App\Apps\Backup\AppActivity;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackupReader;
use App\Apps\Backup\AppBackups;
use App\Apps\Backup\AppBackupWriter;
use App\Apps\Backup\AppDataReconciler;
use App\Apps\Backup\RestoreComparison;
use App\Apps\Backup\RestorePlan;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\User;
use App\Plugins\Api\Events\AppDataRestored;
use App\Processes\ProcessNotices;
use App\Support\Bell;
use App\Work\CleansUp;
use App\Work\DescribesProgress;
use App\Work\StepOutcome;
use App\Work\TimeLimit;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;
use App\Work\WritesRecords;
use Closure;
use Filament\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Arbeit „App wiederherstellen“ (B-141 W2, BACKUP_RESTORE.md §6, ARCHITECTURE Nr. 34): die Daten einer App auf den
 * Stand einer Sicherung „saft-appdata/1“ zurücksetzen, ohne die übrigen Apps anzufassen.
 *
 * Phasen: lock → extract → compare → refs → checked → backup → delete → upsert → relations → files → files_prune →
 * finish → recompute. Mit dry_run (Vorschau) ohne Sperre und nur bis „checked“; das Ergebnis ist die Vorschau.
 *
 * - lock: App ganz sperren (AppLock „restore“); läuft noch eine schreibende Arbeit der App, wird bis zu WAIT_MINUTES
 *   gewartet. Geprüft wird danach bei festem Stand – die Vorschau kann einige Minuten alt sein.
 * - extract/compare/refs/checked: RestorePlan, RestoreComparison; ein Hindernis beendet die Arbeit vor dem ersten
 *   Schreiben (die Sperre hebt abort() auf).
 * - backup: Sicherung des aktuellen Stands (Art „vor Wiederherstellen“) mit AppBackupWriter in dieser Arbeit.
 * - delete … files_prune: AppDataReconciler, je Schritt in einem Sicherungspunkt der Transaktion des Schritts.
 * - finish: Protokoll je Tabelle (Kennung „restore:<uuid>“) und für die App, Ereignis AppDataRestored nach dem Commit.
 * - recompute: berechnete Felder der Tabellen direkt in den Schritten (eine Arbeit „recompute“ dürfte bei gesperrter
 *   App nicht starten); danach entsperren.
 *
 * Rücknahme: Scheitert ein schreibender Schritt, schaltet die Arbeit auf mode „rollback“ und spielt die Sicherung
 * „vor Wiederherstellen“ mit demselben Verfahren in Schritten wieder ein; danach endet sie als fehlgeschlagen. Bei
 * Abbruch durch die Person (oder wiederholt abgebrochenem Prozess) nimmt abort() in einem Zug zurück. Scheitert auch
 * das, bleibt die App mit „restore_failed“ gesperrt, die Super-Admins erhalten eine Nachricht, und app:restore mit
 * --recover spielt eine Sicherung erneut ein.
 *
 * Parameter: app (ID), file (Name der Sicherung), dry_run, files (Sicherung vorher mit Dateien), recover.
 */
final readonly class AppRestoreWork implements CleansUp, DescribesProgress, WorkType, WritesRecords
{
    public const string KEY = 'app_restore';

    /** Ereignis im Änderungsprotokoll je Tabelle und für die App. */
    public const string LOG_EVENT = 'data_restored';

    public const string ROLLBACK_EVENT = 'restore_rolled_back';

    /** So lange wartet die Sperre auf laufende schreibende Arbeiten der App. */
    public const int WAIT_MINUTES = 10;

    /** Phasen, die in die Tabellen der App schreiben (ein Fehler darin löst die Rücknahme aus). */
    private const array WRITING = ['delete', 'upsert', 'relations', 'files', 'files_prune', 'finish', 'recompute'];

    private const array NEXT = [
        'extract' => 'compare',
        'delete' => 'upsert',
        'upsert' => 'relations',
        'relations' => 'files',
        'files' => 'files_prune',
        'files_prune' => 'finish',
    ];

    public function __construct(
        private AppLock $lock,
        private AppBackups $backups,
        private AppBackupWriter $backupWriter,
        private RestoreComparison $comparison,
        private AppDataReconciler $reconciler,
        private RecordWriter $writer,
        private Recalculator $recalculator,
        private TimeLimit $timeLimit,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('work.types.app_restore');
    }

    public function describe(array $parameters): string
    {
        $app = App::query()->find((int) ($parameters['app'] ?? 0))?->displayName() ?? __('apps.backups.app_missing');

        return ($parameters['dry_run'] ?? false)
            ? __('apps.restore.describe_dry', ['app' => $app, 'file' => (string) ($parameters['file'] ?? '')])
            : __('apps.restore.describe', ['app' => $app, 'file' => (string) ($parameters['file'] ?? '')]);
    }

    public function prepare(array $parameters): WorkPlan
    {
        $app = $this->app($parameters);
        $this->backups->path($app, (string) ($parameters['file'] ?? ''));
        $dry = (bool) ($parameters['dry_run'] ?? false);

        return new WorkPlan(self::reset([
            'mode' => 'restore',
            'dry_run' => $dry,
            'phase' => $dry ? 'extract' : 'lock',
            'run' => 'restore:'.Str::uuid(),
            'waiting_since' => now()->toIso8601String(),
            'tables' => [],
            'report' => [],
        ]));
    }

    public function step(WorkStep $step): StepOutcome
    {
        $state = $step->state;
        $app = $this->app($step->parameters);

        if (isset($state['token']) && ! in_array($state['phase'], ['rolled_back'], true) && ! $this->lock->renew($app->id, (string) $state['token'])) {
            throw new BusinessRuleException(__('apps.restore.errors.lock_lost'), 'apps.restore_lock_lost');
        }

        if ($state['phase'] === 'rolled_back') {
            throw new BusinessRuleException(__('apps.restore.rolled_back', ['error' => (string) ($state['error'] ?? '')]), 'apps.restore_rolled_back');
        }

        $path = static fn (string $file): string => $step->path($file);
        $more = static fn (): bool => $step->remaining() > 1;
        $phase = $state['phase'];

        try {
            $state = $this->writer->savepoint(function () use (&$state, &$phase, $app, $step, $path, $more): array {
                return $this->advance($state, $phase, $app, $step->parameters, $path, $more);
            });
        } catch (Throwable $e) {
            if ($state['mode'] !== 'restore' || ! in_array($phase, self::WRITING, true)) {
                throw $e;
            }

            Log::warning('Wiederherstellung fehlgeschlagen, Rücknahme beginnt', ['app' => $app->id, 'phase' => $phase, 'exception' => $e]);
            $state = self::rollback($step->state, $e);
        }

        if (isset($state['result'])) {
            return StepOutcome::finished((string) $state['message'], (array) $state['result']);
        }

        return StepOutcome::continue($state, (int) ($state['step_done'] ?? 0));
    }

    public function abort(WorkStep $step, string $status, string $message): void
    {
        $state = $step->state;

        if (($state['dry_run'] ?? true) || ! isset($state['token'])) {
            return;
        }

        $appId = (int) ($step->parameters['app'] ?? 0);
        $phase = (string) ($state['phase'] ?? '');
        $writing = in_array($phase, self::WRITING, true) || ($state['mode'] ?? '') === 'rollback';

        if (! $writing || $phase === 'rolled_back') {
            $this->lock->release($appId, (string) $state['token']);

            return;
        }

        // Abbruch oder Fehler mitten im Schreiben: in einem Zug zurücknehmen.
        try {
            $this->timeLimit->extend(3600);
            $app = $this->app($step->parameters);
            $state = ($state['mode'] ?? '') === 'rollback' ? $state : self::rollback($state, $message);
            $path = static fn (string $file): string => $step->path($file);

            while ($state['phase'] !== 'rolled_back') {
                $phase = $state['phase'];
                $state = $this->writer->batch(fn (): array => $this->advance($state, $phase, $app, $step->parameters, $path, static fn (): bool => true));
            }
        } catch (Throwable $e) {
            Log::error('Rücknahme der Wiederherstellung fehlgeschlagen', ['app' => $appId, 'exception' => $e]);
            $this->lock->hold($appId, (string) $state['token']);
            $this->notifyFailed($appId, (string) ($state['before'] ?? ''));
        }
    }

    public function progress(array $state, int $done, ?int $total): ?string
    {
        $table = (string) ($state['tables'][$state['t'] ?? 0]['label'] ?? '');
        $text = match ($state['phase'] ?? null) {
            'lock' => __('apps.restore.progress.lock'),
            'extract' => __('apps.restore.progress.extract'),
            'compare', 'refs' => __('apps.restore.progress.compare', ['table' => $table]),
            'backup' => __('apps.restore.progress.backup'),
            'delete', 'upsert', 'relations' => __('apps.restore.progress.write', ['table' => $table]),
            'files', 'files_prune' => __('apps.restore.progress.files'),
            'finish', 'recompute' => __('apps.restore.progress.recompute'),
            default => null,
        };

        return $text !== null && ($state['mode'] ?? '') === 'rollback' ? __('apps.restore.progress.rollback', ['step' => $text]) : $text;
    }

    /**
     * Phasen vorantreiben, solange Zeit ist. $phase hält die Phase, in der gerade gearbeitet wird (für die Rücknahme).
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @param  Closure(string): string  $path
     * @param  Closure(): bool  $more
     * @return array<string, mixed>
     */
    private function advance(array $state, string &$phase, App $app, array $parameters, Closure $path, Closure $more): array
    {
        $state['step_done'] = 0;

        do {
            $phase = (string) $state['phase'];
            $state = match ($phase) {
                'lock' => $this->lockApp($state, $app, $parameters),
                'extract' => $this->extract($state, $app, $parameters, $path),
                'compare' => $this->comparison->compare($state, $path, $more),
                'refs' => $state['mode'] === 'rollback' ? self::enter($state, 'delete') : $this->comparison->refs($state, $app, $path, $more),
                'checked' => $this->checked($state, $app, $parameters),
                'backup' => $this->backup($state, $app, $parameters, $path, $more),
                'delete' => $this->reconciler->delete($state, $path, $state['mode'] === 'restore'),
                'upsert' => $this->reconciler->upsert($state, $path),
                'relations' => $this->reconciler->relations($state, $path),
                'files' => $this->reconciler->files($state, $path, $this->source($state, $app, $parameters), (bool) ($state['files_included'] ?? false)),
                'files_prune' => $this->reconciler->pruneFiles($state, $path),
                'finish' => $this->finish($state, $app, $parameters),
                'recompute' => $this->recompute($state, $app, $parameters),
                default => throw new BusinessRuleException('Unbekannte Phase '.$phase),
            };

            if (($state['phase_done'] ?? false) && isset(self::NEXT[$state['phase']])) {
                $state = self::enter($state, self::NEXT[$state['phase']]);
            }

            if (($state['wait'] ?? false) || isset($state['result']) || $state['phase'] === 'rolled_back') {
                break;
            }
        } while ($more());

        unset($state['wait']);

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function lockApp(array $state, App $app, array $parameters): array
    {
        try {
            $state['token'] = $this->lock->acquire($app, AppLock::RESTORE, (bool) ($parameters['recover'] ?? false));
        } catch (BusinessRuleException $e) {
            if ($e->errorCode !== AppLock::ERROR_CODE || Carbon::parse((string) $state['waiting_since'])->addMinutes(self::WAIT_MINUTES)->isPast()) {
                throw $e;
            }

            usleep(1_000_000);
            $state['wait'] = true;

            return $state;
        }

        return self::enter($state, 'extract');
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @param  Closure(string): string  $path
     * @return array<string, mixed>
     */
    private function extract(array $state, App $app, array $parameters, Closure $path): array
    {
        $manifest = AppBackupReader::extract($this->source($state, $app, $parameters), $app, $path);
        $plan = RestorePlan::build($app, $manifest);
        $state['tables'] = $this->comparison->begin($plan['tables']);
        $state['notices'] = $plan['notices'];
        $state['files_included'] = (bool) ($manifest['files']['included'] ?? false);
        $state['backup_at'] = (string) ($manifest['started_at'] ?? '');
        $state['references'] = [];
        $state['type_errors'] = [];
        $state['duplicates'] = [];
        $state['emptied'] = [];
        $state['phase_done'] = true;

        return $state;
    }

    /**
     * Ende der Prüfung: Vorschau (dry_run), Hindernis oder weiter mit der Sicherung des aktuellen Stands.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function checked(array $state, App $app, array $parameters): array
    {
        $obstacles = RestoreComparison::obstacles($state);

        if ($state['dry_run']) {
            $state['message'] = $obstacles === [] ? __('apps.restore.preview_ready') : __('apps.restore.preview_obstacles', ['count' => count($obstacles)]);
            $state['result'] = $this->preview($state, $app, $parameters, $obstacles);

            return $state;
        }

        if ($obstacles !== []) {
            throw new BusinessRuleException(__('apps.restore.errors.obstacles', ['list' => implode(' ', $obstacles)]), 'apps.restore_obstacle');
        }

        [$backup] = $this->backupWriter->begin($app);
        $state = self::enter($state, 'backup');
        $state['backup'] = $backup;

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @param  Closure(string): string  $path
     * @param  Closure(): bool  $more
     * @return array<string, mixed>
     */
    private function backup(array $state, App $app, array $parameters, Closure $path, Closure $more): array
    {
        $prefixed = static fn (string $file): string => $path('bk-'.$file);
        $withFiles = (bool) ($parameters['files'] ?? true);

        if ($state['backup']['phase'] !== 'pack') {
            [$state['backup']] = $this->backupWriter->advance($state['backup'], $prefixed, $more, $withFiles);

            return $state;
        }

        $user = auth()->user();
        $result = $this->backupWriter->pack($state['backup'], $prefixed, $app, AppBackupFormat::BEFORE_RESTORE, $withFiles, $user instanceof User ? $user : null, [
            'protect' => [(string) ($parameters['file'] ?? '')],
        ]);
        unset($state['backup']);
        $state['before'] = $result['backup'];

        // Schreiben beginnt in einem neuen Schritt: Dessen Anfangszustand kennt die Sicherung für die Rücknahme.
        return [...self::enter($state, 'delete'), 'wait' => true];
    }

    /**
     * Protokoll und Ereignis; danach Neuberechnung.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function finish(array $state, App $app, array $parameters): array
    {
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;
        $file = $state['mode'] === 'rollback' ? (string) $state['before'] : (string) ($parameters['file'] ?? '');
        $event = $state['mode'] === 'rollback' ? self::ROLLBACK_EVENT : self::LOG_EVENT;
        $tables = [];

        foreach ($state['tables'] as $table) {
            if ($table['id'] === null || ($model = CustomTable::query()->find($table['id'])) === null) {
                continue;
            }

            $counts = ['insert' => 0, 'update' => 0, 'delete' => 0, ...(array) ($state['report'][$table['uuid']] ?? [])];
            $tables[(string) $table['name']] = $counts;

            activity('apps')->causedBy($user)->performedOn($model)->event($event)
                ->withProperties(['backup' => $file, 'backup_at' => $state['backup_at'], 'run' => $state['run'], ...$counts])
                ->log(__('apps.restore.log_table', ['table' => (string) $table['label'], 'backup' => $file, ...$counts]));
        }

        activity('apps')->causedBy($user)->performedOn($app)->event($event)
            ->withProperties(['backup' => $file, 'backup_at' => $state['backup_at'], 'run' => $state['run'], 'before' => $state['before'] ?? null,
                'tables' => $tables, 'emptied' => array_values((array) ($state['report_emptied'] ?? []))])
            ->log(__($state['mode'] === 'rollback' ? 'apps.restore.log_rolled_back' : 'apps.restore.log', ['name' => $app->displayName(), 'backup' => $file]));

        if ($state['mode'] === 'restore' && Event::hasListeners(AppDataRestored::class)) {
            $uuid = (string) $app->uuid;
            $names = array_keys($tables);
            WriteContext::afterCommit(static fn () => Event::dispatch(new AppDataRestored($uuid, $file, $names)));
        }

        $order = $tables === [] ? [] : $this->recalculator->recomputeOrder(RecomputeWork::tables(array_keys($tables)));
        $state = self::enter($state, 'recompute');
        $state['recompute'] = array_map(static fn (CustomTable $table): string => (string) $table->name, $order);

        return $state;
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function recompute(array $state, App $app, array $parameters): array
    {
        $name = $state['recompute'][(int) $state['t']] ?? null;

        if ($name !== null) {
            $table = CustomTable::query()->designer()->with('fields')->where('name', $name)->first();
            $block = $table === null ? ['count' => 0, 'last_id' => 0] : $this->recalculator->recomputeBlock($table, (int) $state['offset']);
            $state['offset'] = $block['last_id'];

            if ($block['count'] < Recalculator::BLOCK) {
                $state['t']++;
                $state['offset'] = 0;
            }

            return $state;
        }

        $this->lock->release($app->id, (string) $state['token']);

        // Offene Prozesse laufen mit dem wiederhergestellten Stand weiter (Nr. 87, Frage 29): Abonnements neu prüfen,
        // Mitteilung an die Verwaltung.
        ProcessNotices::restored((int) $app->id);

        if ($state['mode'] === 'rollback') {
            $state['phase'] = 'rolled_back';

            return $state;
        }

        $report = [];

        foreach ($state['tables'] as $table) {
            if ($table['id'] !== null) {
                $report[] = ['table' => (string) $table['label'], 'insert' => 0, 'update' => 0, 'delete' => 0, ...(array) ($state['report'][$table['uuid']] ?? [])];
            }
        }

        $state['message'] = __('apps.restore.done', [
            'backup' => (string) ($parameters['file'] ?? ''),
            'insert' => array_sum(array_column($report, 'insert')),
            'update' => array_sum(array_column($report, 'update')),
            'delete' => array_sum(array_column($report, 'delete')),
        ]);
        $state['result'] = [
            'backup' => (string) ($parameters['file'] ?? ''),
            'before' => (string) $state['before'],
            'tables' => $report,
            'emptied' => array_values((array) ($state['report_emptied'] ?? [])),
            'files' => (int) ($state['files_copied'] ?? 0),
            'notices' => $state['notices'] ?? [],
        ];

        return $state;
    }

    /**
     * Ergebnis des Probelaufs für den Dialog.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $parameters
     * @param  list<string>  $obstacles
     * @return array<string, mixed>
     */
    private function preview(array $state, App $app, array $parameters, array $obstacles): array
    {
        $tables = [];
        $names = [];

        foreach ($state['tables'] as $table) {
            $tables[] = ['table' => (string) $table['label'], 'removed' => $table['id'] === null, 'today' => (int) $table['counts']['today'], 'backup' => (int) $table['rows'],
                'update' => (int) $table['counts']['update'], 'insert' => (int) $table['counts']['insert'], 'delete' => (int) $table['counts']['delete']];

            if ($table['name'] !== null) {
                $names[] = (string) $table['name'];
            }
        }

        $notices = $state['notices'];

        if (! $state['files_included']) {
            $notices[] = __('apps.restore.notices.without_files');
        }

        return [
            'backup' => (string) ($parameters['file'] ?? ''),
            'backup_at' => $state['backup_at'],
            'tables' => $tables,
            'obstacles' => $obstacles,
            'notices' => $notices,
            'emptied' => array_values((array) $state['emptied']),
            'changes' => $state['backup_at'] === '' ? [] : AppActivity::since($names, Carbon::parse($state['backup_at'])),
        ];
    }

    /**
     * Auf Rücknahme umschalten: die Sicherung „vor Wiederherstellen“ mit demselben Verfahren einspielen.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function rollback(array $state, Throwable|string $error): array
    {
        $state = self::reset($state);
        $state['mode'] = 'rollback';
        $state['phase'] = 'extract';
        $state['error'] = $error instanceof BusinessRuleException ? $error->getMessage() : ($error instanceof Throwable ? __('apps.restore.errors.write_failed') : $error);
        $state['report'] = [];
        unset($state['report_emptied'], $state['files_copied']);

        return $state;
    }

    /** Zip der Quelle: die gewählte Sicherung bzw. bei der Rücknahme die Sicherung „vor Wiederherstellen“. */
    private function source(array $state, App $app, array $parameters): string
    {
        return $this->backups->path($app, $state['mode'] === 'rollback' ? (string) $state['before'] : (string) ($parameters['file'] ?? ''));
    }

    private function notifyFailed(int $appId, string $before): void
    {
        $name = (string) App::query()->find($appId)?->displayName();

        foreach (User::superAdmins()->get() as $admin) {
            Bell::send($admin, Notification::make()->danger()->persistent()
                ->title(__('apps.restore.failed_title', ['name' => $name]))
                ->body(__('apps.restore.failed_body', ['name' => $name, 'backup' => $before])));
        }
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function enter(array $state, string $phase): array
    {
        return [...self::reset($state), 'phase' => $phase];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private static function reset(array $state): array
    {
        return [...$state, 't' => 0, 'offset' => 0, 'previous' => 0, 'tail' => false, 'max' => 0, 'phase_done' => false, 'files_after' => ''];
    }

    /** @param  array<string, mixed>  $parameters */
    private function app(array $parameters): App
    {
        return App::query()->find((int) ($parameters['app'] ?? 0)) ?? throw new BusinessRuleException(__('apps.backups.app_missing'));
    }
}
