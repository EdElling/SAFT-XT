<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ProcessInstance;
use App\Processes\ProcessFiles;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sammeldatei oder Ergebnis einer Auswertung einer Instanz herunterladen (PROCESSES.md §8.3, B-142 P1b.2, P4.2): mit dem Recht `download` der
 * ProcessInstancePolicy, bis die Aufräumarbeit sie entfernt (danach 410). Immer als Download mit nosniff.
 */
class ProcessFileController extends Controller
{
    public function __invoke(string $uuid, int $index): StreamedResponse
    {
        $instance = ProcessInstance::query()->where('uuid', $uuid)->firstOrFail();
        abort_unless(request()->user()?->can('download', $instance) ?? false, 403);
        $path = ProcessFiles::file($instance, $index);

        abort_if($path === null, 410);

        return ProcessFiles::disk()->download($path, ProcessFiles::downloadName($instance, $index) ?? basename($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
