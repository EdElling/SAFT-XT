<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use Closure;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;

/**
 * Teil eines Formulars aus Bausteinen als eigener, eingeklappter Abschnitt mit Kurzangabe neben dem Titel, auch
 * eingeklappt lesbar (B-261, Nutzerentscheid 12.12.2026): „Ablauf“ der Läufe und „Wenn … und … dann“ der Regeln
 * (Abnahme P4.1, 13.12.2026). Der Aufbau bleibt auf einen Blick sichtbar, geöffnet wird nur, woran man arbeitet.
 */
final class FormPart
{
    /**
     * @param  Closure  $summary  Kurzangabe aus dem Zustand (Get, Livewire)
     * @param  list<Component>  $schema
     * @param  array<string, mixed>  $attributes  z. B. ['data-run-form-part' => 'params'] für Tests
     */
    public static function make(string $label, string $icon, Closure $summary, array $schema, array $attributes = []): Section
    {
        return Section::make($label)
            ->description($summary)
            ->icon($icon)
            ->collapsible()
            ->collapsed()
            ->compact()
            ->secondary()
            ->extraAttributes($attributes)
            ->schema($schema);
    }
}
