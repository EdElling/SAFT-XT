<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\AppLocale;
use Spatie\Translatable\HasTranslations;

/**
 * Übersetzbare Attribute (spatie/laravel-translatable) mit klarer Bedeutung beim Schreiben:
 * - Text: setzt die aktuelle Sprache, andere bleiben erhalten.
 * - Array je Sprache: ersetzt alle Sprachen; leere entfallen (dann greift der Ersatz); null entfernt alle.
 * Das Paket selbst würde ein Array nur ergänzen, geleerte Sprachen blieben stehen.
 *
 * Beim Lesen gilt die Rückfallkette von SAFT (AppLocale::chain, Nr. 36) statt der einen Rückfallsprache des Pakets:
 * Sprache, ihre Kette, Vorgabesprache, sonst irgendeine vorhandene.
 */
trait HasTranslatedAttributes
{
    use HasTranslations {
        setAttribute as private setTranslatableAttribute;
    }

    protected function normalizeLocale(string $key, string $locale, bool $useFallbackLocale): string
    {
        $translated = $this->getTranslatedLocales($key);

        if (! $useFallbackLocale || in_array($locale, $translated, true)) {
            return $locale;
        }

        foreach (AppLocale::chain($locale) as $candidate) {
            if (in_array($candidate, $translated, true)) {
                return $candidate;
            }
        }

        return $translated === [] ? $locale : (string) $translated[0];
    }

    public function setAttribute($key, $value)
    {
        if ($this->isTranslatableAttribute($key) && ($value === null || (is_array($value) && ! array_is_list($value)))) {
            // null: keine Übersetzung (Systemmenüs zeigen dann den Text ihrer Kennung, Nr. 36).
            $filled = array_filter(
                array_map(static fn (mixed $text): mixed => is_string($text) ? trim($text) : $text, $value ?? []),
                filled(...),
            );

            $this->attributes[$key] = $filled === [] ? null : $this->asJson($filled);

            return $this;
        }

        return $this->setTranslatableAttribute($key, $value);
    }
}
