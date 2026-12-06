<?php

declare(strict_types=1);

namespace App\Ai;

use App\Models\User;
use App\Navigation\MenuNavigationBuilder;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationItem;

/**
 * Menü einer Person für die KI, wie es die Seitenleiste zeigt (Rechte, Rollen-Simulation, ausgeschaltete Plugins):
 * Adresse ohne Server => „Gruppe › Eintrag“. Für Hilfe-Assistent und Assistent (Werkzeug `pages`).
 */
final class PersonMenu
{
    /** @return array<string, string> */
    public function entries(User $user): array
    {
        $entries = [];
        $add = function (NavigationItem $item, string $prefix) use (&$add, &$entries): void {
            $label = trim($prefix.strip_tags((string) $item->getLabel()));

            // Unterpunkte zuerst: Ein Untermenü trägt die Adresse seiner ersten Seite, die so ihren vollen Pfad behält
            // („Administration › Benutzer und Zugriff › Benutzer“ statt nur des Untermenüs).
            foreach ($item->getChildItems() as $child) {
                $add($child, $label.' › ');
            }

            $url = $item->getUrl();

            if (is_string($url) && $url !== '') {
                $parts = parse_url($url);
                $path = ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '');
                $entries[$path] ??= $label;
            }
        };

        foreach (app(MenuNavigationBuilder::class)->build(new NavigationBuilder, $user)->getNavigation() as $group) {
            $prefix = filled($group->getLabel()) ? strip_tags((string) $group->getLabel()).' › ' : '';

            foreach ($group->getItems() as $item) {
                $add($item, $prefix);
            }
        }

        return $entries;
    }

    /** Kurze, stabile Kennung einer Seite (Adresse), unter der das Modell im Antworttext auf sie verweist. */
    public static function key(string $path): string
    {
        return substr(hash('sha256', $path), 0, 8);
    }
}
