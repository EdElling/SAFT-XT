<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Läufe (B-223): Vorgabe der Wartezeit, nach der eine wartende oder angehaltene Instanz verfällt (24 Stunden; ein Lauf
 * setzt eine eigene mit `limits.expire_hours`), und ob auch die Verwaltung der App vom Ablauf erfährt. Keine
 * .env-Variablen.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('app.process_expire_hours', 24);
        $this->migrator->add('app.process_expire_notify_managers', false);
    }

    public function down(): void
    {
        foreach (['process_expire_hours', 'process_expire_notify_managers'] as $key) {
            $this->migrator->delete('app.'.$key);
        }
    }
};
