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

    /** Form eines Sprachschlüssels (de, gsw, pt_BR); ob die Sprache angeboten wird, spielt beim Speichern keine Rolle. */
    public const string LOCALE_PATTERN = '/^[a-z]{2,3}(_[A-Z]{2})?$/';

    public static function isLocaleKey(mixed $key): bool
    {
        return is_string($key) && preg_match(self::LOCALE_PATTERN, $key) === 1;
    }

    /**
     * Leere Sprachen entfernen, Texte kürzen. Gespeichert wird immer ein Objekt je Sprache (Nr. 36): Ein einfacher
     * Text wird zum Text der Vorgabesprache, damit ein späterer Wechsel der Vorgabe keine Bedeutung ändert. Geprüft
     * wird nur die Form des Schlüssels: Texte in Sprachen, die diese Installation nicht anbietet, bleiben erhalten.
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

            if ($text !== '' && self::isLocaleKey($locale)) {
                $clean[$locale] = $text;
            }
        }

        return $clean;
    }

    /**
     * Die eine Regel beim Speichern übersetzbarer Werte (Nr. 36, I18N.md 5.2): Was $new nennt, gilt (leer = gelöscht).
     * Was es nicht nennt, bleibt aus dem alten Stand, wenn es keine aktive Sprache ist: Formulare zeigen nur die
     * aktiven Sprachen, und eine fehlende aktive Sprache heisst dort „geleert“. Für Spalten wendet
     * HasTranslatedAttributes die Regel an, für Teilbäume in JSON (Wertelisten, Regeln) der Aufrufer mit dem alten
     * Stand desselben Eintrags.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return array<string, mixed>
     */
    public static function merge(array $old, array $new): array
    {
        $kept = array_diff_key($old, array_flip(AppLocale::active()), $new);

        return array_filter([...$new, ...$kept], filled(...));
    }

    /**
     * @param  array<string, string>  $value
     */
    public static function isEmpty(array $value): bool
    {
        return $value === [];
    }
}
