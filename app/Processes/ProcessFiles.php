<?php

declare(strict_types=1);

namespace App\Processes;

use App\Documents\DocumentBatch;
use App\Documents\DocumentGenerator;
use App\Models\DocumentTemplate;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\WorkItem;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Sammeldateien einer Instanz (PROCESSES.md §8.2 Punkt 4, §8.3; B-142 P1b.2): Ein Block `document.generate` mit
 * `collect` legt jedes Dokument im Ordner der Instanz ab (processes/<uuid>/parts/<block>/<treffer>.pdf), in der
 * Transaktion seines Treffers nur als Datei. Massgeblich ist das Schrittprotokoll: Ein zurückgerollter Treffer hat keine
 * Zeile, seine Datei wird beim nächsten Versuch überschrieben bzw. beim Abschluss nicht genommen. Der Abschluss fügt
 * die Dokumente in der Reihenfolge des Laufs zu einem PDF oder ZIP zusammen (DocumentBatch::assemble()) und hält den
 * Eintrag an der Instanz fest (`files`). Aufgeräumt wird mit den Arbeiten (WorkPruneTask).
 */
final readonly class ProcessFiles
{
    public const string ROOT = 'processes';

    public function __construct(private DocumentBatch $batch) {}

    public static function disk(): Filesystem
    {
        return Storage::disk('local');
    }

    /** Ordner der Instanz, relativ zur Platte „local“. */
    public static function directory(ProcessInstance $instance): string
    {
        return self::ROOT.'/'.$instance->uuid;
    }

    /** Ein Dokument eines Treffers ablegen ('' = ausserhalb von foreach). */
    public function put(ProcessInstance $instance, string $block, string $hit, string $content): void
    {
        self::disk()->put(self::part($instance, $block, $hit), $content);
    }

    /**
     * Sammeldatei eines Blocks zusammenfügen und die Einzeldateien löschen; null, wenn der Block nichts erzeugt hat.
     *
     * @return array{block: string, format: string, name: string, count: int}|null
     */
    public function assemble(ProcessInstance $instance, string $block, string $templateName, string $format): ?array
    {
        $steps = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', $block)
            ->where('status', ProcessStep::DONE)->orderBy('id')->get(['hit', 'output']);
        $template = DocumentTemplate::query()->where('app_id', $instance->app_id)->where('name', $templateName)->first();
        $disk = self::disk();
        $documents = [];

        foreach ($steps as $step) {
            $path = self::part($instance, $block, (string) $step->hit);

            if (! $disk->exists($path)) {
                continue;
            }

            $name = DocumentGenerator::versionedName((string) (((array) $step->output)['name'] ?? 'Dokument.pdf'), array_column($documents, 'name'));
            $documents[] = ['name' => $name, 'path' => $disk->path($path)];
        }

        if ($documents === [] || $template === null) {
            $disk->deleteDirectory(self::directory($instance).'/parts/'.self::safe($block));

            return null;
        }

        $name = DocumentBatch::fileName($template, $format);
        $this->batch->assemble($template, $format, $documents, $disk->path(self::directory($instance).'/'.$name));
        $disk->deleteDirectory(self::directory($instance).'/parts/'.self::safe($block));

        return ['block' => $block, 'format' => $format, 'name' => $name, 'count' => count($documents)];
    }

    /**
     * Pfad einer Datei der Instanz relativ zur Platte, wenn es sie gibt: Sammeldatei im Ordner der Instanz, Ergebnis einer
     * Auswertung (`kind: report`) unter ihrem Pfad `reports/…`.
     */
    public static function file(ProcessInstance $instance, int $index): ?string
    {
        $entry = ((array) ($instance->files ?? []))[$index] ?? null;

        if (is_array($entry) && in_array($entry['kind'] ?? null, [self::REPORT, self::EXPORT], true)) {
            return self::inFolder(self::directory($instance), (string) ($entry['path'] ?? ''));
        }

        $name = is_array($entry) ? basename((string) ($entry['name'] ?? '')) : '';
        $path = self::directory($instance).'/'.$name;

        return $name !== '' && self::disk()->exists($path) ? $path : null;
    }

    /** Name beim Herunterladen: beim Ergebnis einer Auswertung ihr Titel mit Endung, sonst null (Dateiname). */
    public static function downloadName(ProcessInstance $instance, int $index): ?string
    {
        $entry = ((array) ($instance->files ?? []))[$index] ?? null;

        return is_array($entry) && in_array($entry['kind'] ?? null, [self::REPORT, self::EXPORT], true) && filled($entry['name'] ?? null) ? (string) $entry['name'] : null;
    }

    /** Art eines Eintrags in `files`: Datei eines abgewarteten Exports (`export.start`, B-142 P4.3, Nr. 93). */
    public const string EXPORT = 'export';

    /**
     * Ergebnisdatei einer abgewarteten Arbeit in den Ordner der Instanz kopieren (`works/<block>[_<treffer>].<endung>`):
     * Die Arbeit räumt ihre Datei nach `work.result_hours` weg, die Instanz behält sie für Anhänge und den Download.
     * Null ohne Datei.
     *
     * @return array{path: string, name: string}|null Pfad relativ zum Ordner der Instanz, Name der Datei der Arbeit
     */
    public static function adoptWork(ProcessInstance $instance, string $block, string $hit, WorkItem $item): ?array
    {
        $file = $item->resultFile();
        $source = $file === null ? null : $item->directory().'/'.$file;

        if ($source === null || ! self::disk()->exists($source)) {
            return null;
        }

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $relative = 'works/'.self::safe($block).($hit === '' ? '' : '_'.self::safe($hit)).'.'.$extension;
        self::disk()->delete(self::directory($instance).'/'.$relative);
        self::disk()->copy($source, self::directory($instance).'/'.$relative);

        return ['path' => $relative, 'name' => $file];
    }

    /** Art eines Eintrags in `files`: Ergebnis von `report.run` (B-142 P4.2, Nr. 92). */
    public const string REPORT = 'report';

    /**
     * Pfad des Ergebnisses einer Auswertung im Ordner der Instanz, je Block und Treffer ('' = ausserhalb von foreach).
     */
    public static function reportPath(string $block, string $hit, string $extension): string
    {
        return 'reports/'.self::safe($block).($hit === '' ? '' : '_'.self::safe($hit)).'.'.$extension;
    }

    /**
     * Datei im Ordner einer Instanz (B-142 P4.2): nur Ergebnisse von Auswertungen (`reports/<name>.xlsx|csv`) und
     * abgewarteter Exporte (`works/<name>.xlsx|csv`, B-142 P4.3), kein Weg hinaus; null, wenn der Name nicht passt oder die Datei fehlt. Für `file.attach` und `mail` mit Anhang.
     */
    public static function inFolder(?string $folder, string $relative): ?string
    {
        if ($folder === null || $folder === '' || preg_match('#^(reports|works)/[A-Za-z0-9_-]+\.(xlsx|csv)$#', $relative) !== 1) {
            return null;
        }

        $path = rtrim($folder, '/').'/'.$relative;

        return self::disk()->exists($path) ? $path : null;
    }

    private static function part(ProcessInstance $instance, string $block, string $hit): string
    {
        return self::directory($instance).'/parts/'.self::safe($block).'/'.($hit === '' ? '_' : self::safe($hit)).'.pdf';
    }

    private static function safe(string $name): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_-]/', '_', $name);
    }
}
