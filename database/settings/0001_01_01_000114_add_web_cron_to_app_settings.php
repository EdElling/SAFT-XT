<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Web-Cron in der Oberfläche (B-218): ausgeschaltet und ohne Token; die .env (WEB_CRON_*) gilt weiter als Vorgabe.
 * Leeres Zeitbudget und leerer Mindestabstand heissen „Wert aus der .env“.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('app.web_cron_enabled', false);
        $this->migrator->addEncrypted('app.web_cron_token', null);
        $this->migrator->add('app.web_cron_budget', null);
        $this->migrator->add('app.web_cron_min_interval', null);
    }

    public function down(): void
    {
        foreach (['web_cron_enabled', 'web_cron_token', 'web_cron_budget', 'web_cron_min_interval'] as $key) {
            $this->migrator->delete('app.'.$key);
        }
    }
};
