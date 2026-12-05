<?php

declare(strict_types=1);

namespace App\Tasks\Types;

use App\Apps\AppLock;
use App\Apps\AppPermissions;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\User;
use App\Tasks\TaskResult;
use App\Tasks\TaskSkipped;
use App\Tasks\TaskType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

/**
 * Aufgabe „App sichern“ (B-141, W1): eine App oder alle aktiven Apps als „saft-appdata/1“, je App eine Arbeit
 * „app_backup“, auf die der Lauf wartet. Ist eine App gerade gesperrt oder läuft dort eine schreibende Arbeit, wird
 * sie übersprungen; sind es alle, gilt der Lauf als übersprungen. Ab Werk eine Aufgabe für alle Apps, täglich.
 */
final readonly class AppBackupTask implements TaskType
{
    public const string KEY = 'app_backup';

    public const int DEFAULT_KEEP = 7;

    public const int DEFAULT_DAYS = 30;

    public function __construct(private AppBackups $backups) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function label(): string
    {
        return __('tasks.types.app_backup');
    }

    public function creatable(): bool
    {
        return true;
    }

    public function parameterFields(): array
    {
        return [
            Select::make('app')
                ->label(__('tasks.fields.backup_app'))
                ->placeholder(__('tasks.fields.backup_app_all'))
                ->helperText(__('tasks.fields.backup_app_help'))
                // App-Administratoren nur die eigenen Apps, nicht „alle Apps“ (B-187 A1, APP_ADMIN.md §4); geprüft wird
                // beim Speichern (die Aufgabe gehört zur gewählten App, ohne App nur über ein Profil).
                ->selectablePlaceholder(static fn (): bool => ($user = auth()->user()) instanceof User
                    && (AppPermissions::can($user, 'tasks.create', null) || AppPermissions::can($user, 'tasks.update', null)))
                ->options(fn (): array => App::query()->orderBy('sort_order')
                    ->when(($user = auth()->user()) instanceof User, static fn ($query) => $query->whereKey([
                        ...AppPermissions::appIds($user, 'tasks.create'), ...AppPermissions::appIds($user, 'tasks.update'),
                    ]))
                    ->get()->mapWithKeys(static fn (App $app): array => [$app->id => $app->displayName()])->all()),
            Toggle::make('files')
                ->label(__('tasks.fields.backup_files'))
                ->helperText(__('tasks.fields.app_backup_files_help'))
                ->default(true),
            TextInput::make('keep')
                ->label(__('tasks.fields.backup_keep'))
                ->helperText(__('tasks.fields.app_backup_keep_help'))
                ->integer()
                ->minValue(1)
                ->maxValue(1000)
                ->default(self::DEFAULT_KEEP)
                ->required(),
            TextInput::make('days')
                ->label(__('tasks.fields.backup_days'))
                ->helperText(__('tasks.fields.backup_days_help'))
                ->integer()
                ->minValue(1)
                ->maxValue(3650)
                ->default(self::DEFAULT_DAYS)
                ->required(),
        ];
    }

    public function describe(array $parameters): string
    {
        $app = filled($parameters['app'] ?? null) ? App::query()->find((int) $parameters['app']) : null;

        return filled($parameters['app'] ?? null)
            ? __('tasks.describe_type.app_backup_one', ['app' => ($app?->displayName() ?? __('apps.backups.app_missing'))])
            : __('tasks.describe_type.app_backup_all');
    }

    public function run(array $parameters): TaskResult
    {
        $apps = filled($parameters['app'] ?? null)
            ? App::query()->whereKey((int) $parameters['app'])->get()
            : App::query()->where('is_active', true)->orderBy('sort_order')->get();

        if ($apps->isEmpty()) {
            throw new TaskSkipped(__('tasks.results.app_backup_none'));
        }

        $done = [];
        $skipped = [];
        $failed = [];

        foreach ($apps as $app) {
            try {
                $item = $this->backups->run($app, AppBackupFormat::SCHEDULED, files: (bool) ($parameters['files'] ?? true), retention: [
                    'keep' => (int) ($parameters['keep'] ?? self::DEFAULT_KEEP),
                    'days' => (int) ($parameters['days'] ?? self::DEFAULT_DAYS),
                ]);
                $done[] = ['app' => $app->displayName(), 'backup' => $item->result['backup'] ?? null, 'rows' => $item->result['rows'] ?? 0];
            } catch (BusinessRuleException $e) {
                if (in_array($e->errorCode, [AppLock::ERROR_CODE, 'apps.backup_running'], true)) {
                    $skipped[] = $app->displayName().': '.$e->getMessage();
                } else {
                    $failed[] = $app->displayName().': '.$e->getMessage();
                }
            }
        }

        if ($failed !== []) {
            throw new BusinessRuleException(implode(' ', [...$failed, ...$skipped]));
        }

        if ($done === []) {
            throw new TaskSkipped(implode(' ', $skipped));
        }

        $message = trans_choice('tasks.results.app_backup', count($done), ['count' => count($done)]);

        if ($skipped !== []) {
            $message .= ' '.__('tasks.results.app_backup_skipped', ['apps' => implode(' ', $skipped)]);
        }

        return new TaskResult($message, ['backups' => $done, 'skipped' => $skipped]);
    }
}
