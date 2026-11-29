<?php

declare(strict_types=1);

namespace App\Support;

/** Texte, die als einfacher Text oder als Array je Sprache vorliegen (z. B. Auswahlwerte). */
final class Translations
{
    /**
     * Text nach der Rückfallkette der aktuellen Sprache (AppLocale::pick), sonst irgendein vorhandener. Ein einfacher
     * Text (ältere Daten, Definitionen von aussen) gilt als der Text selbst.
     *
     * @param  array<string, mixed>|string|null  $value
     */
    public static function pick(array|string|null $value, string $fallback = ''): string
    {
        if (! is_array($value)) {
            return filled($value) ? (string) $value : $fallback;
        }

        return AppLocale::pick($value) ?? $fallback;
    }

    /**
     * Für Formulare: ein einfacher Text (ältere Daten) gilt als Text der Vorgabesprache.
     *
     * @param  array<string, mixed>|string|null  $value
     * @return array<string, string>
     */
    public static function perLocale(array|string|null $value): array
    {
        if (is_array($value)) {
            return array_map('strval', array_filter($value, filled(...)));
        }

        return filled($value) ? [AppLocale::default() => (string) $value] : [];
    }

    /**
     * Leere Sprachen entfernen, Texte kürzen. Gespeichert wird immer ein Objekt je Sprache (Nr. 36): Ein einfacher
     * Text wird zum Text der Vorgabesprache, damit ein späterer Wechsel der Vorgabe keine Bedeutung ändert.
     *
     * @param  array<string, mixed>|string|null  $value
     * @return array<string, string>
     */
    public static function clean(array|string|null $value, int $maxLength = 255): array
    {
        if (! is_array($value)) {
            $text = mb_substr(trim((string) $value), 0, $maxLength);

            return $text === '' ? [] : [AppLocale::default() => $text];
        }

        $clean = [];

        foreach ($value as $locale => $text) {
            $text = mb_substr(trim((string) $text), 0, $maxLength);

            if ($text !== '' && AppLocale::isAvailable((string) $locale)) {
                $clean[(string) $locale] = $text;
            }
        }

        return $clean;
    }

    /**
     * @param  array<string, string>  $value
     */
    public static function isEmpty(array $value): bool
    {
        return $value === [];
    }
}
