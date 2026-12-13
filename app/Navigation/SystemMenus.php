<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Support\AppLocale;

/**
 * Systemmenüs (Architekturentscheidung Nr. 36, I18N.md 6.1): Menüeinträge, die SAFT mitbringt, tragen eine Kennung
 * (menus.system_key) und werden darüber gefunden; ihre Texte stehen in lang/<sprache>/menus.php unter `system`.
 * Die Kennungen enthalten Punkte (admin.access.users), darum liest nur diese Klasse das Array – nie `__('menus.system.…')`.
 */
final class SystemMenus
{
    /** Gruppe „Daten“ einer App (oberste Ebene). */
    public const string DATA = 'data';

    /** Eintrag „Datenmodell“ (Seite DataModelPage) in einer Gruppe. */
    public const string DATA_MODEL = 'data.model';

    /** Hauptpunkt „Auswertungen“ (ohne App) bzw. Untergruppe „Auswertungen“ einer App. */
    public const string REPORTS = 'reports';

    public const string ADMIN = 'admin';

    public const string DASHBOARD = 'dashboard';

    public const string DOCUMENTATION = 'documentation';

    /** Meine Aufgaben (B-142 P3.3, Migration 157): für jede angemeldete Person, gleich nach dem Dashboard. */
    public const string MY_TASKS = 'my_tasks';

    /** Hauptpunkt „Automatisierung“ (ohne App) mit „Läufe“ (B-142 P1a.2), später Regeln und Prozesse. */
    public const string AUTOMATION = 'automation';

    public static function has(string $key): bool
    {
        return isset(self::all(AppLocale::default())[$key]);
    }

    /** Text der Kennung in der Sprache (Vorgabe: aktuelle), sonst null (unbekannte Kennung, z. B. aus einer neueren App). */
    public static function text(string $key, ?string $locale = null): ?string
    {
        $text = self::all($locale ?? app()->getLocale())[$key] ?? null;

        return is_string($text) && $text !== '' ? $text : null;
    }

    /**
     * Texte der Kennung in allen verfügbaren Sprachen (Export, App-Definition).
     *
     * @return array<string, string>
     */
    public static function texts(string $key): array
    {
        $texts = [];

        foreach (AppLocale::available() as $locale) {
            if (($text = self::text($key, $locale)) !== null) {
                $texts[$locale] = $text;
            }
        }

        return $texts;
    }

    /**
     * Kennungen, deren Text in einer aktiven Sprache den Suchbegriff enthält (Suche in der Menüverwaltung).
     *
     * @return list<string>
     */
    public static function keysMatching(string $search): array
    {
        $search = mb_strtolower(trim($search));

        if ($search === '') {
            return [];
        }

        $keys = [];

        foreach (AppLocale::active() as $locale) {
            foreach (self::all($locale) as $key => $text) {
                if (is_string($text) && str_contains(mb_strtolower($text), $search)) {
                    $keys[$key] = true;
                }
            }
        }

        return array_keys($keys);
    }

    /** @return array<string, mixed> */
    private static function all(string $locale): array
    {
        $texts = trans('menus.system', [], $locale);

        return is_array($texts) ? $texts : [];
    }
}
