<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Sprachen als App-Einstellung (B-194 E1, Architekturentscheidung Nr. 36): aktive Sprachen einmalig mit den damals
 * verfügbaren gefüllt (eine spätere Sprache wird ausdrücklich eingeschaltet), Vorgabesprache aus APP_LOCALE,
 * Zahlenformat in Dokumenten wie bisher Schweiz.
 */
return new class extends SettingsMigration
{
    private const array LOCALES = ['de', 'en', 'fr', 'it'];

    public function up(): void
    {
        $default = (string) config('locales.default', 'de');

        $this->migrator->add('app.locales_active', self::LOCALES);
        $this->migrator->add('app.locale_default', in_array($default, self::LOCALES, true) ? $default : 'de');
        $this->migrator->add('app.document_number_region', 'CH');
    }

    public function down(): void
    {
        foreach (['locales_active', 'locale_default', 'document_number_region'] as $key) {
            $this->migrator->delete('app.'.$key);
        }
    }
};
