<?php

declare(strict_types=1);

namespace App\Apps\Backup;

use App\Exceptions\BusinessRuleException;
use App\Models\App;
use Closure;
use Illuminate\Support\Facades\File;
use ZipArchive;

/**
 * Liest eine App-Sicherung „saft-appdata/1“ (B-141 W2): prüft Format, App und Prüfsummen, entpackt Tabellen und
 * Datei-Angaben in den Ordner der Arbeit (ZIP-Ströme lassen sich nicht an einer Stelle fortsetzen) und liest die JSON
 * Lines in Blöcken ab einer Byte-Position weiter. Dateien kommen erst beim Einspielen einzeln aus dem ZIP.
 */
final class AppBackupReader
{
    /**
     * Manifest prüfen und Tabellen samt Datei-Angaben entpacken.
     *
     * @param  Closure(string): string  $path  Datei im Ordner der Arbeit
     * @return array<string, mixed> Manifest
     *
     * @throws BusinessRuleException
     */
    public static function extract(string $zipPath, App $app, Closure $path): array
    {
        $zip = self::open($zipPath);

        try {
            $manifest = json_decode((string) $zip->getFromName(AppBackupFormat::MANIFEST), true);

            if (! is_array($manifest) || ($manifest['format'] ?? null) !== AppBackupFormat::FORMAT) {
                throw new BusinessRuleException(__('apps.restore.errors.format', ['format' => AppBackupFormat::FORMAT]), 'apps.restore_format');
            }

            if (($manifest['app']['uuid'] ?? null) !== $app->uuid) {
                throw new BusinessRuleException(__('apps.restore.errors.other_app'), 'apps.restore_other_app');
            }

            foreach ((array) ($manifest['tables'] ?? []) as $table) {
                $target = $path(self::tableFile((string) $table['uuid']));
                self::copyEntry($zip, AppBackupFormat::tableEntry((string) $table['uuid']), $target);

                if (hash_file('sha256', $target) !== ($table['sha256'] ?? null)) {
                    throw new BusinessRuleException(__('apps.restore.errors.checksum', ['table' => (string) $table['name']]), 'apps.restore_checksum');
                }
            }

            self::copyEntry($zip, AppBackupFormat::RECORD_FILES, $path(AppBackupFormat::RECORD_FILES), optional: true);
        } finally {
            $zip->close();
        }

        return $manifest;
    }

    /** Name der entpackten Tabelle im Ordner der Arbeit. */
    public static function tableFile(string $uuid): string
    {
        return 'source-'.$uuid.'.jsonl';
    }

    /**
     * Bis zu $limit Zeilen ab Byte-Position $offset.
     *
     * @return array{0: list<array<string, mixed>>, 1: int, 2: bool} Zeilen, neue Position, Dateiende erreicht
     */
    public static function lines(string $file, int $offset, int $limit): array
    {
        $handle = fopen($file, 'r');

        if ($handle === false) {
            return [[], $offset, true];
        }

        try {
            fseek($handle, $offset);
            $rows = [];

            while (count($rows) < $limit && ($line = fgets($handle)) !== false) {
                if (trim($line) !== '') {
                    $rows[] = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
                }
            }

            $position = (int) ftell($handle);
            $end = fgets($handle) === false;

            return [$rows, $position, $end];
        } finally {
            fclose($handle);
        }
    }

    /**
     * Eine Datei aus der Sicherung als Strom (für das Kopieren auf die Disk); false, wenn sie nicht enthalten ist oder
     * $use false liefert.
     *
     * @param  Closure(resource): bool  $use
     */
    public static function withFile(string $zipPath, string $recordFileId, Closure $use): bool
    {
        $zip = self::open($zipPath);

        try {
            $stream = $zip->getStream(AppBackupFormat::fileEntry($recordFileId));

            if ($stream === false) {
                return false;
            }

            try {
                return $use($stream);
            } finally {
                fclose($stream);
            }
        } finally {
            $zip->close();
        }
    }

    private static function open(string $zipPath): ZipArchive
    {
        $zip = new ZipArchive;

        if (! File::exists($zipPath) || $zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            throw new BusinessRuleException(__('apps.restore.errors.unreadable', ['file' => basename($zipPath)]), 'apps.restore_unreadable');
        }

        return $zip;
    }

    private static function copyEntry(ZipArchive $zip, string $entry, string $target, bool $optional = false): void
    {
        $stream = $zip->getStream($entry);

        if ($stream === false) {
            if ($optional) {
                File::put($target, '');

                return;
            }

            throw new BusinessRuleException(__('apps.restore.errors.entry', ['entry' => $entry]), 'apps.restore_entry');
        }

        $out = fopen($target, 'w');

        try {
            if ($out === false || stream_copy_to_stream($stream, $out) === false) {
                throw new BusinessRuleException(__('apps.restore.errors.entry', ['entry' => $entry]), 'apps.restore_entry');
            }
        } finally {
            fclose($stream);

            if (is_resource($out)) {
                fclose($out);
            }
        }
    }
}
