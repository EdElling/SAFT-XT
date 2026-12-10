<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use DateTimeInterface;

/**
 * Sprachen der Oberfläche (Architekturentscheidung Nr. 36, I18N.md): verfügbar sind die Sprachen aus
 * config/locales.php, aktiv die von der Installation eingeschalteten (App-Einstellung), dazu die Vorgabesprache
 * und die Rückfallkette. Jede Stelle, die Sprachen aufzählt oder einen Text je Sprache auswählt, fragt hier.
 */
final class AppLocale
{
    /** Cookie mit der zuletzt gewählten Sprache; überlebt das Abmelden. */
    public const string COOKIE = 'saft_locale';

    /**
     * Verfügbare Sprachen: SAFT bringt ihre Texte mit. Für Werte aus Dateien und von aussen; die Oberfläche
     * zeigt active().
     *
     * @return list<string>
     */
    public static function available(): array
    {
        return array_keys((array) config('locales.available'));
    }

    public static function isAvailable(?string $locale): bool
    {
        return $locale !== null && array_key_exists($locale, (array) config('locales.available'));
    }

    /**
     * Aktive Sprachen der Installation (App-Einstellung), nie leer, in der Reihenfolge der Konfiguration.
     *
     * @return list<string>
     */
    public static function active(): array
    {
        return self::settings()->active;
    }

    public static function isActive(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::active(), true);
    }

    /** Vorgabesprache der Installation (App-Einstellung, Startwert APP_LOCALE); immer aktiv. */
    public static function default(): string
    {
        return self::settings()->default;
    }

    /**
     * Rückfallkette einer Sprache: sie selbst, ihre Kette aus der Konfiguration, die Vorgabesprache; ohne Doppelte.
     * Nicht aktive Sprachen bleiben in der Kette, denn ein vorhandener Text ist besser als keiner. Was danach noch
     * fehlt, nimmt pick() aus irgendeiner Sprache.
     *
     * @return list<string>
     */
    public static function chain(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        return array_values(array_unique([$locale, ...array_map('strval', (array) config("locales.available.{$locale}.fallback", [])), self::default()]));
    }

    /**
     * Text in der Sprache der Kette, sonst irgendein vorhandener, sonst null. Die eine Regel für Inhalte
     * (Translations::pick, HasTranslatedAttributes, AppLock, App-Handbücher).
     *
     * @param  array<string, mixed>  $texts  Sprache => Text
     */
    public static function pick(array $texts, ?string $locale = null): ?string
    {
        foreach (self::chain($locale) as $candidate) {
            if (filled($texts[$candidate] ?? null)) {
                return (string) $texts[$candidate];
            }
        }

        $any = array_filter($texts, filled(...));

        return $any === [] ? null : (string) reset($any);
    }

    /**
     * Sprache einer Person für Mails, Benachrichtigungen und Arbeiten: ihre gespeicherte, wenn aktiv, sonst die
     * Vorgabe. Der gespeicherte Wert bleibt, damit er nach dem Wiedereinschalten wieder gilt (E1-b).
     */
    public static function forUser(?User $user): string
    {
        $locale = $user?->locale;

        return is_string($locale) && self::isActive($locale) ? $locale : self::default();
    }

    /**
     * @return array<string, string> Sprachcode => Name in der eigenen Sprache, alle verfügbaren
     */
    public static function labels(): array
    {
        return array_map(static fn (array $locale): string => $locale['label'], (array) config('locales.available'));
    }

    /**
     * @return array<string, string> Sprachcode => Name in der eigenen Sprache, nur die aktiven
     */
    public static function activeLabels(): array
    {
        return array_intersect_key(self::labels(), array_flip(self::active()));
    }

    /** Name der Sprache auf Englisch (für die KI und Protokolle). */
    public static function english(string $locale): string
    {
        return (string) config("locales.available.{$locale}.english", 'English');
    }

    /** Hinweis für die KI zu Schreibweise und Anrede (z. B. Schweizer Rechtschreibung, „Sie“) oder null. */
    public static function aiHint(string $locale): ?string
    {
        $hint = config("locales.available.{$locale}.ai_hint");

        return is_string($hint) && $hint !== '' ? $hint : null;
    }

    /** Sprache für die Anweisungen an die KI: englischer Name, dahinter der Hinweis in Klammern (z. B. „German (…)“). */
    public static function aiLanguage(string $locale): string
    {
        $hint = self::aiHint($locale);

        return self::english($locale).($hint === null ? '' : " ({$hint})");
    }

    /** Sprache für DOCX (BCP 47), mit der Region der Dokumente, wenn diese eine eigene Variante hat (de-CH). */
    public static function bcp47(string $locale): string
    {
        $region = self::documentRegion();
        $regional = $region === null ? null : config("locales.regions.{$region}.bcp47.{$locale}");

        return (string) ($regional ?? config("locales.available.{$locale}.bcp47", $locale));
    }

    /** Schreibweise von Zahlen beim Import (ImportValueParser::FORMAT_*): Sprache der Oberfläche, Region der Person geht vor. */
    public static function importNumberFormat(): string
    {
        $region = self::region();
        $regional = $region === null ? null : config("locales.regions.{$region}.number_format");

        return (string) ($regional ?? config('locales.available.'.app()->getLocale().'.number_format', 'de'));
    }

    public static function setting(string $key): string
    {
        $available = (array) config('locales.available');
        $locale = $available[app()->getLocale()] ?? $available[array_key_first($available)];
        $overrides = (array) config('locales.regions.'.(self::region() ?? '-'), []);

        return (string) ($overrides[$key] ?? $locale[$key]);
    }

    /** Zahlenformat „wie die Sprache“ (gespeichert am Benutzer); leer = automatisch, sonst eine Region (z. B. „CH“). */
    public const string NUMBERS_BY_LANGUAGE = 'lang';

    /**
     * Region des Zahlenformats der angemeldeten Person (z. B. „CH“), sonst null = wie die Sprache. „Automatisch“ nimmt
     * die Region der bevorzugten Browsersprache (de-CH, fr-CH, it-CH …), wenn es dafür ein Zahlenformat gibt.
     * Für die Anzeige; Dokumente nehmen documentRegion().
     */
    public static function region(): ?string
    {
        $user = auth()->user();
        $choice = $user instanceof User ? $user->number_format : null;
        $regions = (array) config('locales.regions');

        if ($choice === self::NUMBERS_BY_LANGUAGE) {
            return null;
        }

        if (is_string($choice) && array_key_exists($choice, $regions)) {
            return $choice;
        }

        $request = app()->bound('request') ? request() : null;

        foreach ($request?->getLanguages() ?? [] as $language) {
            $region = strtoupper((string) (preg_split('/[-_]/', $language)[1] ?? ''));

            // Nur die bevorzugte Browsersprache zählt.
            return array_key_exists($region, $regions) ? $region : null;
        }

        return null;
    }

    /** Region des Zahlenformats in Dokumenten (App-Einstellung, z. B. „CH“) oder null = wie die Sprache. */
    public static function documentRegion(): ?string
    {
        return self::settings()->documentRegion;
    }

    /** Locale für Zahlen und lange Datumsangaben in Dokumenten: Sprache des Dokuments, ggf. mit Region (de_CH: 1'234.50). */
    public static function documentNumberLocale(string $locale): string
    {
        $region = self::documentRegion();

        return $locale.($region === null ? '' : '_'.$region);
    }

    /** Locale für Zahlen in der Anzeige: Sprache, ggf. mit Region der Person (de_CH: 1'234.50). */
    public static function numberLocale(): string
    {
        $region = self::region();

        return app()->getLocale().($region === null ? '' : '_'.$region);
    }

    public static function date(?DateTimeInterface $value): ?string
    {
        return $value?->format(self::setting('date'));
    }

    public static function dateTime(?DateTimeInterface $value): ?string
    {
        return $value?->format(self::setting('datetime'));
    }

    /** Einstellungen neu lesen (nach dem Speichern der App-Einstellungen, in Tests). */
    public static function refresh(): void
    {
        app()->forgetInstance(LocaleSettings::class);
    }

    private static function settings(): LocaleSettings
    {
        return app(LocaleSettings::class);
    }
}
