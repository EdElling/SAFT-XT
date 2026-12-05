<?php

declare(strict_types=1);

namespace App\Plugins;

/**
 * Vorschlag eines Plugins für einen Menüeintrag. Die Administration übernimmt ihn auf der Seite „Plugins“;
 * danach ist er ein gewöhnlicher Menüeintrag (verschieben, umbenennen, Rollen zuweisen).
 */
final readonly class MenuSuggestion
{
    /**
     * @param  string  $route  Name der Route, z. B. „filament.admin.pages.lager-umbuchung“
     * @param  array<string, string>  $label  Bezeichnung je Sprache (Sprache => Text, z. B. de, en; jede Sprache ist zulässig)
     * @param  array<string, string>|null  $group  Menügruppe je Sprache; gefunden über die Bezeichnung in irgendeiner Sprache,
     *                                             sonst neu angelegt; null = oberste Ebene
     * @param  string|null  $permission  vollständiger Name des Rechts, das den Eintrag sichtbar macht
     * @param  array<string, string>|null  $subgroup  Untermenü innerhalb der Gruppe je Sprache (seit API 1.7), z. B.
     *                                                „Lager führen“; gefunden über die Bezeichnung in irgendeiner Sprache, sonst neu
     *                                                angelegt; null = direkt in der Gruppe. Nur zusammen mit $group.
     * @param  string|null  $groupKey  Kennung einer Systemgruppe (seit API 1.14), z. B. „admin“ oder „admin.operations“:
     *                                 Die Gruppe wird über die Kennung gefunden, unabhängig von Sprache und eigener
     *                                 Bezeichnung. Gibt es sie nicht, gilt $group (Text in irgendeiner Sprache, sonst neu
     *                                 angelegt); ohne $group kommt der Eintrag auf die oberste Ebene.
     * @param  string|null  $subgroupKey  Kennung des Untermenüs innerhalb der Gruppe (seit API 1.14), sonst $subgroup
     */
    public function __construct(
        public string $route,
        public array $label,
        public ?string $icon = null,
        public ?string $permission = null,
        public ?array $group = null,
        public int $sortOrder = 100,
        public ?array $subgroup = null,
        public ?string $groupKey = null,
        public ?string $subgroupKey = null,
    ) {}
}
