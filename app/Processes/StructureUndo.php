<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\Menu;
use App\Models\ProcessStep;
use App\Models\Report;
use Illuminate\Support\Collection;

/**
 * Rücknahme der Strukturbefehle einer Instanz (B-142 P4.4, PROCESSES.md Frage 13, ARCHITECTURE Nr. 94): Angelegte
 * Auswertungen und Menüeinträge werden gelöscht, solange sie unverändert sind, rückwärts in der Reihenfolge des Anlegens
 * (ein Menüeintrag vor der Auswertung, auf die er zeigt). „Unverändert“ heisst: Der Fingerabdruck der Inhaltsfelder ist
 * derselbe wie beim Anlegen (Entscheid F4), die Sortierung zählt nicht mit, weil das Einsortieren anderer Einträge sie
 * verschiebt. Ein Menüeintrag, unter dem seither etwas hängt, gilt als geändert. Geänderte bleiben und werden genannt,
 * ebenso, was die Instanz geändert oder gelöscht hat (`undo: none`). Kein Papierkorb für Verwaltungsobjekte.
 */
final class StructureUndo
{
    /** Fingerabdruck der Inhaltsfelder einer Auswertung bzw. eines Menüeintrags. */
    public static function fingerprint(Report|Menu $object): string
    {
        $content = $object instanceof Report
            ? [$object->name, $object->description, (bool) $object->is_shared, $object->definition]
            : [$object->getTranslations('label'), $object->route, $object->route_parameters, $object->url, $object->icon, $object->parent_id, (bool) $object->is_active, $object->permission_name];

        return hash('sha256', (string) json_encode(self::sorted($content)));
    }

    /**
     * Protokollzeile eines Strukturbefehls: was angelegt wurde und sein Fingerabdruck.
     *
     * @param  array<string, mixed>  $output
     * @return array<string, mixed>
     */
    public static function journalOutput(string $command, array $output): array
    {
        $object = match ($command) {
            ProcessFormat::REPORT_CREATE => is_string($output['report'] ?? null) ? Report::query()->keyed($output['report'])->first() : null,
            ProcessFormat::MENU_CREATE => is_string($output['menu'] ?? null) ? Menu::query()->keyed($output['menu'])->first() : null,
            default => null,
        };

        return $object === null ? $output : [...$output, 'created' => $object instanceof Report ? 'report' : 'menu', 'fingerprint' => self::fingerprint($object)];
    }

    /**
     * Was die Rücknahme tun würde bzw. getan hat: angelegt (wird gelöscht, solange unverändert), geändert seither (bleibt),
     * geändert oder gelöscht durch die Instanz (bleibt).
     *
     * @param  list<int>  $instances
     * @return array{remove: int, changed: int, remain: int}
     */
    public static function preview(array $instances): array
    {
        $remove = 0;
        $changed = 0;

        foreach (self::created($instances) as [$object, $fingerprint]) {
            $object !== null && self::unchanged($object, $fingerprint) ? $remove++ : $changed++;
        }

        return ['remove' => $remove, 'changed' => $changed, 'remain' => self::remaining($instances)];
    }

    /**
     * Angelegtes löschen, solange unverändert.
     *
     * @param  list<int>  $instances
     * @return array{removed: int, changed: int, remain: int}
     */
    public static function undo(array $instances): array
    {
        $removed = 0;
        $changed = 0;

        foreach (self::created($instances) as [$object, $fingerprint]) {
            if ($object === null) {
                continue;
            }

            if (! self::unchanged($object, $fingerprint)) {
                $changed++;

                continue;
            }

            $object->delete();
            $removed++;
        }

        return ['removed' => $removed, 'changed' => $changed, 'remain' => self::remaining($instances)];
    }

    /**
     * Angelegte Objekte, das zuletzt angelegte zuerst; null = gibt es nicht mehr.
     *
     * @param  list<int>  $instances
     * @return Collection<int, array{0: Report|Menu|null, 1: string}>
     */
    private static function created(array $instances): Collection
    {
        return ProcessStep::query()->whereIn('process_instance_id', $instances)->where('status', ProcessStep::DONE)
            ->whereIn('command', [ProcessFormat::REPORT_CREATE, ProcessFormat::MENU_CREATE])
            ->orderByDesc('id')->get(['command', 'output'])
            ->map(static function (ProcessStep $step): ?array {
                $output = (array) $step->output;

                if (! isset($output['created'], $output['fingerprint'])) {
                    return null;
                }

                $object = $output['created'] === 'report'
                    ? Report::query()->keyed((string) ($output['report'] ?? ''))->first()
                    : Menu::query()->keyed((string) ($output['menu'] ?? ''))->first();

                return [$object, (string) $output['fingerprint']];
            })
            ->filter()->values();
    }

    private static function unchanged(Report|Menu $object, string $fingerprint): bool
    {
        if ($object instanceof Menu && Menu::query()->where('parent_id', $object->id)->exists()) {
            return false;
        }

        return hash_equals($fingerprint, self::fingerprint($object));
    }

    /** @param  list<int>  $instances */
    private static function remaining(array $instances): int
    {
        return ProcessStep::query()->whereIn('process_instance_id', $instances)->where('status', ProcessStep::DONE)
            ->whereIn('command', [ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE, ProcessFormat::MENU_UPDATE])->count();
    }

    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }
}
