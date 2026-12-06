<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Assistent · Daten, Teil 2 (B-051 A1b): Schwelle für kleine Anzahlen bei personenbezogenen Tabellen (B-215,
 * ARCHITECTURE Nr. 61; Vorgabe 5, 0 = aus), Token-Budget je Sitzung (V11; 0 = ohne Grenze) und Modell je Assistent
 * (B-128; leer = das allgemeine Modell). Keine .env-Variablen.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('app.ai_personal_threshold', 5);
        $this->migrator->add('app.ai_session_token_budget', 200000);
        $this->migrator->add('app.ai_models', []);
    }

    public function down(): void
    {
        foreach (['ai_personal_threshold', 'ai_session_token_budget', 'ai_models'] as $key) {
            $this->migrator->delete('app.'.$key);
        }
    }
};
