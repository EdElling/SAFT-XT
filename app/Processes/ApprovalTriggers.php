<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Events\PermissionDetachedEvent;
use Spatie\Permission\Events\RoleDetachedEvent;
use Spatie\Permission\Models\Permission;

/**
 * Auslöser der sofortigen Prüfung der Freigabe (B-225, ARCHITECTURE Nr. 83): Was eine Freigabe ungültig machen kann,
 * meldet ApprovalWatch, wen bzw. was es betrifft; geprüft wird einmal nach der Antwort.
 *
 * - Rechte und Rollen über spatie (`events_enabled`): Recht entzogen (Rolle → ihre Mitglieder, Person → sie selbst),
 *   Rolle entzogen. Filament speichert Rechte bzw. Rollen im Formular per sync() an spatie vorbei; dafür melden
 *   EditRole bzw. EditUser nach dem Speichern (Architekturtest, Regel 12).
 * - Rolle bzw. Recht gelöscht: Mitglieder vor dem Löschen.
 * - Konto deaktiviert oder gelöscht, App deaktiviert.
 * - Datenmodell: Tabelle oder Feld deaktiviert, umbenannt, im Typ geändert oder gelöscht (nur über den
 *   DynamicSchemaService, Nr. 6) – alle Läufe und Regeln der App.
 *
 * Zugewiesene Rechte und Rollen machen keine Freigabe ungültig und lösen nichts aus.
 */
final class ApprovalTriggers
{
    public static function register(): void
    {
        Event::listen(PermissionDetachedEvent::class, static function (PermissionDetachedEvent $event): void {
            match (true) {
                $event->model instanceof Role => self::watch()->role($event->model),
                $event->model instanceof User => self::watch()->user($event->model),
                default => null,
            };
        });

        Event::listen(RoleDetachedEvent::class, static function (RoleDetachedEvent $event): void {
            if ($event->model instanceof User) {
                self::watch()->user($event->model);
            }
        });

        Event::listen('eloquent.deleting: '.Role::class, static fn (Role $role) => self::watch()->role($role));

        Event::listen('eloquent.deleting: '.Permission::class, static function (Permission $permission): void {
            foreach ($permission->roles()->get() as $role) {
                if ($role instanceof Role) {
                    self::watch()->role($role);
                }
            }

            self::watch()->users($permission->users()->pluck('users.id')->all());
        });

        Event::listen('eloquent.updated: '.User::class, static function (User $user): void {
            if ($user->wasChanged('is_active') && ! $user->is_active) {
                self::watch()->user($user);
            }
        });
        Event::listen('eloquent.deleted: '.User::class, static fn (User $user) => self::watch()->user($user));

        Event::listen('eloquent.updated: '.App::class, static function (App $app): void {
            if ($app->wasChanged('is_active') && ! $app->is_active) {
                self::watch()->app($app->id);
            }
        });

        Event::listen('eloquent.updated: '.CustomTable::class, static function (CustomTable $table): void {
            if ($table->wasChanged('is_active') && ! $table->is_active) {
                self::watch()->app($table->app_id);
            }
        });
        Event::listen('eloquent.deleted: '.CustomTable::class, static fn (CustomTable $table) => self::watch()->app($table->app_id));

        Event::listen('eloquent.updated: '.CustomField::class, static function (CustomField $field): void {
            if ($field->wasChanged(['name', 'type']) || ($field->wasChanged('is_active') && ! $field->is_active)) {
                self::watch()->app(self::appOf($field));
            }
        });
        Event::listen('eloquent.deleted: '.CustomField::class, static fn (CustomField $field) => self::watch()->app(self::appOf($field)));
    }

    private static function watch(): ApprovalWatch
    {
        return app(ApprovalWatch::class);
    }

    private static function appOf(CustomField $field): ?int
    {
        return CustomTable::query()->whereKey($field->custom_table_id)->value('app_id');
    }
}
