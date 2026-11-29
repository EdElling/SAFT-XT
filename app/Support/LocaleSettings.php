<?php

declare(strict_types=1);

namespace App\Support;

use App\Settings\AppSettings;
use Throwable;

/**
 * Sprach-Einstellungen der Installation, einmal je Request bzw. Arbeitsschritt gelesen (scoped im Container).
 *
 * Fehlt die Settings-Tabelle oder der Eintrag (Installation, migrate:fresh), gelten alle verfügbaren Sprachen,
 * APP_LOCALE und die Region CH; der Fehler wird hier einmal abgefangen, nicht je Aufruf (I18N.md 4.1).
 * Speichern der Einstellungen verwirft die Instanz (AppServiceProvider, SettingsSaved).
 */
final class LocaleSettings
{
    /** @var list<string> */
    public readonly array $active;

    public readonly string $default;

    /** Region des Zahlenformats in Dokumenten (z. B. „CH“) oder null = wie die Sprache. */
    public readonly ?string $documentRegion;

    public function __construct()
    {
        $available = AppLocale::available();
        $stored = $this->stored();

        $active = array_values(array_intersect(array_map('strval', (array) ($stored['locales_active'] ?? [])), $available));
        $this->active = $active === [] ? $available : $active;

        $candidates = [(string) ($stored['locale_default'] ?? ''), (string) config('locales.default'), $this->active[0]];
        $this->default = collect($candidates)->first(fn (string $locale): bool => in_array($locale, $this->active, true)) ?? $this->active[0];

        // null ist gespeichert „wie die Sprache“; nur ohne Einstellungen gilt die bisherige Schweiz.
        $region = array_key_exists('document_number_region', $stored) ? $stored['document_number_region'] : 'CH';
        $this->documentRegion = is_string($region) && array_key_exists($region, (array) config('locales.regions')) ? $region : null;
    }

    /** @return array<string, mixed> */
    private function stored(): array
    {
        try {
            $settings = app(AppSettings::class);

            return [
                'locales_active' => $settings->locales_active,
                'locale_default' => $settings->locale_default,
                'document_number_region' => $settings->document_number_region,
            ];
        } catch (Throwable) {
            return [];
        }
    }
}
