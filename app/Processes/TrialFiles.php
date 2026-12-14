<?php

declare(strict_types=1);

namespace App\Processes;

use Illuminate\Support\Facades\Storage;

/**
 * Dateien, die ein Probelauf auf die Platte schreibt (B-051 P6a.2b): `file.attach` legt im Probelauf echt ab (Probelauf
 * `real`), die Zeilen in `record_files` rollen zurück, die Dateien nicht. ProcessTrial löscht sie nach dem Zurückrollen.
 */
final class TrialFiles
{
    /** @var list<array{disk: string, path: string}> */
    private static array $files = [];

    public static function remember(string $disk, string $path): void
    {
        self::$files[] = ['disk' => $disk, 'path' => $path];
    }

    public static function forget(): void
    {
        foreach (self::$files as $file) {
            Storage::disk($file['disk'])->delete($file['path']);
        }

        self::$files = [];
    }
}
