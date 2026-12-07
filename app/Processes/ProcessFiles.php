<?php

declare(strict_types=1);

namespace App\Processes;

use App\Documents\DocumentBatch;
use App\Documents\DocumentGenerator;
use App\Models\DocumentTemplate;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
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

    /** Pfad einer Sammeldatei der Instanz relativ zur Platte, wenn es sie gibt. */
    public static function file(ProcessInstance $instance, int $index): ?string
    {
        $entry = ((array) ($instance->files ?? []))[$index] ?? null;
        $name = is_array($entry) ? basename((string) ($entry['name'] ?? '')) : '';
        $path = self::directory($instance).'/'.$name;

        return $name !== '' && self::disk()->exists($path) ? $path : null;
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
