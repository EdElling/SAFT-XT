<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * App-Sicherung „saft-appdata/1“ auf der Konsole (B-141, W1): eine App (ID, Präfix oder uuid) oder alle. Treibt die
 * Arbeit „app_backup“ selbst bis zum Ende; die App ist währenddessen nur lesbar.
 */
final class AppBackupCommand extends Command
{
    protected $signature = 'app:backup
        {app? : ID, Präfix oder uuid der App; ohne Angabe alle aktiven Apps}
        {--without-files : Dateien aus Dateifeldern und Dokumente nicht mitsichern}';

    protected $description = 'Sichert die Daten einer App (oder aller Apps) nach storage/backups/apps';

    public function handle(AppBackups $backups): int
    {
        $key = $this->argument('app');
        $apps = $key === null
            ? App::query()->where('is_active', true)->orderBy('sort_order')->get()
            : App::query()->where(static fn ($query) => $query->where('prefix', (string) $key)->when(Str::isUuid((string) $key), static fn ($q) => $q->orWhere('uuid', (string) $key))->orWhere('prefix', $key.'_')
                ->when(ctype_digit((string) $key), static fn ($q) => $q->orWhere('id', (int) $key)))->get();

        if ($apps->isEmpty()) {
            $this->components->error(__('apps.backups.app_missing'));

            return self::FAILURE;
        }

        $result = self::SUCCESS;

        foreach ($apps as $app) {
            try {
                $item = $backups->run($app, AppBackupFormat::MANUAL, files: ! $this->option('without-files'));
                $this->components->twoColumnDetail($app->displayName(), (string) $item->message);
            } catch (BusinessRuleException $e) {
                $this->components->error($app->displayName().': '.$e->getMessage());
                $result = self::FAILURE;
            }
        }

        return $result;
    }
}
