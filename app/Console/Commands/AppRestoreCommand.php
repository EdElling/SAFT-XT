<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Apps\Backup\AppRestores;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\WorkItem;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * App aus einer App-Sicherung „saft-appdata/1“ wiederherstellen (B-141 W2), für Server ohne Oberfläche und für den
 * Notfall nach einer gescheiterten Rücknahme (--recover). Treibt die Arbeit „app_restore“ selbst bis zum Ende.
 */
final class AppRestoreCommand extends Command
{
    protected $signature = 'app:restore
        {app : ID, Präfix oder uuid der App}
        {file : Name der Sicherung in storage/backups/apps/<uuid der App>}
        {--dry-run : nur prüfen und die Vorschau zeigen}
        {--recover : auch eine nach gescheiterter Rücknahme gesperrte App wiederherstellen}';

    protected $description = 'Stellt die Daten einer App aus einer App-Sicherung wieder her';

    public function handle(AppRestores $restores): int
    {
        $key = (string) $this->argument('app');
        $app = App::query()->where(static fn ($query) => $query->where('prefix', $key)->when(Str::isUuid($key), static fn ($q) => $q->orWhere('uuid', $key))->orWhere('prefix', $key.'_')
            ->when(ctype_digit($key), static fn ($q) => $q->orWhere('id', (int) $key)))->first();

        if ($app === null) {
            $this->components->error(__('apps.backups.app_missing'));

            return self::FAILURE;
        }

        try {
            $item = $restores->run($app, (string) $this->argument('file'), (bool) $this->option('dry-run'), (bool) $this->option('recover'));
        } catch (BusinessRuleException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if ($item->status !== WorkItem::DONE) {
            $this->components->error((string) $item->message);

            return self::FAILURE;
        }

        $this->components->info((string) $item->message);

        if ($this->option('dry-run')) {
            $result = (array) $item->result;
            $this->table(
                [__('apps.restore.columns.table'), __('apps.restore.columns.today'), __('apps.restore.columns.backup'), __('apps.restore.columns.update'), __('apps.restore.columns.insert'), __('apps.restore.columns.delete')],
                array_map(static fn (array $row): array => [$row['table'], $row['today'], $row['backup'], $row['update'], $row['insert'], $row['delete']], (array) ($result['tables'] ?? [])),
            );

            foreach ([...(array) ($result['obstacles'] ?? []), ...(array) ($result['notices'] ?? [])] as $line) {
                $this->line('- '.$line);
            }

            return ($result['obstacles'] ?? []) === [] ? self::SUCCESS : self::FAILURE;
        }

        return self::SUCCESS;
    }
}
