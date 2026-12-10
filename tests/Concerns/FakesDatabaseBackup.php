<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Sicherung vor dem Anwenden ohne echtes pg_dump/mysqldump/mariadb-dump: Prozess gefälscht, Speicherpfad in einem
 * Temp-Ordner, der am Ende des Tests gelöscht wird. Sonst landen echte Sicherungen in storage/backups, und auf
 * Rechnern ohne das passende Programm (MariaDB in der CI) scheitert die Arbeit.
 */
trait FakesDatabaseBackup
{
    /** @return string der Speicherpfad für den Test (darunter backups/ und backups/apps/) */
    protected function fakeDatabaseBackup(): string
    {
        Storage::fake('local');
        Process::fake(static function (PendingProcess $process) {
            foreach ((array) $process->command as $argument) {
                if (str_starts_with($argument, '--file=')) {
                    File::put(substr($argument, 7), 'dump');
                }
            }

            return Process::result(output: "-- dump\n");
        });
        $storage = sys_get_temp_dir().'/saft-backup-test-'.uniqid();
        $this->app->useStoragePath($storage);
        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($storage));

        return $storage;
    }
}
