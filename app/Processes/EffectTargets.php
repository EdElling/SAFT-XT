<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\CustomTableLookup;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Work\WorkRegistry;

/**
 * Namen der Ziele einer deklarierten Wirkung (Nr. 49) für die Anzeige: Tabelle, Prozess, Auswertung, Menüeintrag oder
 * Art einer Arbeit, gesucht in der App; nicht gefunden bleibt der Schlüssel. Je Art höchstens eine Abfrage, deshalb eine
 * Instanz für alle Einträge einer Ansicht verwenden („Wer darf was“, Nr. 108: feste Zahl von Abfragen).
 */
final class EffectTargets
{
    /** @var array<string, string>|null */
    private ?array $processes = null;

    /** @var array<string, string>|null */
    private ?array $reports = null;

    /** @var array<string, string>|null */
    private ?array $menus = null;

    public function __construct(private readonly ?int $appId) {}

    /** @param  array{command: string, table: string|null}  $entry  aus DeclaredEffect::toArray() */
    public function name(array $entry): ?string
    {
        $target = $entry['table'];

        if ($target === null) {
            return null;
        }

        return match ($entry['command']) {
            ProcessFormat::START => $this->processes()[$target] ?? $target,
            ProcessFormat::REPORT_RUN, ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE => $this->reports()[$target] ?? $target,
            ProcessFormat::MENU_UPDATE => $this->menus()[$target] ?? $target,
            ProcessFormat::WORK_START => (app(WorkRegistry::class)->startable()[$target] ?? null)?->label() ?? $target,
            default => app(CustomTableLookup::class)->byName($target)->label ?? $target,
        };
    }

    /** @return array<string, string> Schlüssel => Name */
    private function processes(): array
    {
        return $this->processes ??= $this->appId === null ? [] : ProcessDefinition::query()->processes()->whereNull('owner_id')
            ->where('app_id', $this->appId)->get()
            ->mapWithKeys(static fn (ProcessDefinition $process): array => [(string) $process->key => $process->displayName()])->all();
    }

    /** @return array<string, string> uuid => Name */
    private function reports(): array
    {
        return $this->reports ??= $this->appId === null ? [] : Report::query()->where('app_id', $this->appId)->pluck('name', 'uuid')
            ->map(static fn (mixed $name): string => (string) $name)->all();
    }

    /** @return array<string, string> uuid => Bezeichnung */
    private function menus(): array
    {
        return $this->menus ??= $this->appId === null ? [] : Menu::query()->where('app_id', $this->appId)->get()
            ->mapWithKeys(static fn (Menu $menu): array => [(string) $menu->uuid => (string) $menu->getTranslation('label', app()->getLocale())])->all();
    }
}
