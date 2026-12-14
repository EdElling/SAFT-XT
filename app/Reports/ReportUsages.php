<?php

declare(strict_types=1);

namespace App\Reports;

use App\Filament\Resources\Reports\ReportResource;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\Report;
use App\Processes\ProcessFormat;

/**
 * Wo eine Auswertung gebraucht wird (B-142 P4.4, Nr. 94, Entscheid F3): Menüeinträge, die auf sie zeigen, und aktive
 * Läufe und Prozesse der App, deren aktuelle Version sie mit `report.run` ausführt oder mit `menu.create` verlinkt.
 * Dazu offene flüchtige Instanzen (B-051 P6a.2b). `report.delete` lehnt dann ab; Karten auf dem Dashboard gehen beim Löschen mit (wie von Hand).
 */
final class ReportUsages
{
    /**
     * Namen der Stellen, leer = nicht in Gebrauch.
     *
     * @return list<string>
     */
    public static function of(Report $report, ?int $exceptDefinition = null, ?string $exceptRun = null): array
    {
        $uses = Menu::query()->where('route', ReportResource::VIEW_ROUTE)->get()
            ->filter(static fn (Menu $menu): bool => (string) (((array) $menu->route_parameters)['record'] ?? '') === (string) $report->id)
            ->map(static fn (Menu $menu): string => __('commands.usages.menu', ['menu' => (string) $menu->getTranslation('label', app()->getLocale())]))
            ->values()->all();

        $definitions = ProcessDefinition::query()->where('app_id', $report->app_id)->where('is_active', true)
            ->when($exceptDefinition !== null, static fn ($q) => $q->whereKeyNot($exceptDefinition))->get();

        foreach ($definitions as $definition) {
            $document = (array) ($definition->currentVersion()->definition ?? []);

            if (self::mentions($document, $report->uuid)) {
                $uses[] = __('commands.usages.definition', ['definition' => $definition->displayName()]);
            }
        }

        // Offene, freigegebene flüchtige Instanzen (B-051 P6a.2b, CONFIG_PERSPECTIVE §8 Leitplanke 3): ihre Definition
        // steht an der Instanz; die eigene Instanz darf die Auswertung löschen, die sie selbst nennt.
        $instances = ProcessInstance::query()->where('app_id', $report->app_id)->whereIn('status', ProcessInstance::OPEN)
            ->whereNull('process_version_id')->whereNotNull('definition')->whereNotNull('approved_at')->orderBy('id')->get();

        foreach ($instances as $instance) {
            if ($instance->run() !== $exceptRun && self::mentions($instance->document(), $report->uuid)) {
                $uses[] = __('commands.usages.definition', ['definition' => $instance->displayName()]);
            }
        }

        return $uses;
    }

    /** Nennt ein Block irgendwo im Dokument die Auswertung mit `report.run` oder `menu.create`? */
    private static function mentions(mixed $node, string $uuid): bool
    {
        if (! is_array($node)) {
            return false;
        }

        if (in_array($node['command'] ?? null, [ProcessFormat::REPORT_RUN, ProcessFormat::MENU_CREATE], true) && ($node['report'] ?? null) === $uuid) {
            return true;
        }

        foreach ($node as $child) {
            if (is_array($child) && self::mentions($child, $uuid)) {
                return true;
            }
        }

        return false;
    }
}
