<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\AppPermissions;
use App\Auth\RoleSimulation;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rechte der Läufe (PROCESSES.md §8.5, Frage 7, ARCHITECTURE Nr. 60): *Prozesse: verwalten* (`processes.manage`) und je
 * Definition `processes.run.<key>`, beides App-Rechte. Das Recht je Definition legt SAFT beim Speichern an und entfernt
 * es mit der Definition; ein geänderter Schlüssel benennt es um (Rollen behalten es).
 */
final class ProcessPermissions
{
    public const string MANAGE = 'processes.manage';

    /** *Eigene Automatisierungen*: persönliche Läufe (Nr. 51). */
    public const string OWN = 'processes.own';

    public static function canManage(User $user, ?int $appId): bool
    {
        return AppPermissions::can($user, self::MANAGE, $appId);
    }

    public static function canOwn(User $user, ?int $appId): bool
    {
        return AppPermissions::can($user, self::OWN, $appId);
    }

    /**
     * Ist die Person Eigentümerin des persönlichen Laufs und darf sie ihn jetzt nutzen: Konto aktiv, Recht *Eigene
     * Automatisierungen* in der App, keine „Ansicht als Rolle“ (dann besitzt niemand etwas, wie bei Auswertungen).
     */
    public static function owns(User $user, ProcessDefinition $definition): bool
    {
        return $definition->owner_id !== null && $definition->owner_id === $user->id && $user->is_active
            && ! app(RoleSimulation::class)->isActive() && self::canOwn($user, $definition->app_id);
    }

    /**
     * Starten: Lauf für alle mit dem Recht je Definition oder verwalten; persönlicher Lauf nur seine Eigentümerin (Nr. 51),
     * auch nicht wer die Läufe der App verwaltet.
     */
    public static function canStart(User $user, ProcessDefinition $definition): bool
    {
        if ($definition->isPersonal()) {
            return self::owns($user, $definition);
        }

        return self::canManage($user, $definition->app_id) || AppPermissions::can($user, $definition->runPermission(), $definition->app_id);
    }

    /**
     * Sehen: Lauf für alle wer ihn starten darf; persönlicher Lauf die Eigentümerin und, für Support und um ihn
     * anzuhalten, wer die Läufe der App verwaltet (Entscheid 5 zu P1b.1).
     */
    public static function canView(User $user, ProcessDefinition $definition): bool
    {
        if ($definition->isPersonal()) {
            return $definition->owner_id === $user->id || self::canManage($user, $definition->app_id);
        }

        return self::canStart($user, $definition);
    }

    /**
     * Aktive Definitionen für alle, die die Person über das Recht je Definition starten darf (Liste „Läufe“ für Personen
     * ohne *verwalten*).
     *
     * @param  string  $kind  `run` (Liste „Läufe“) oder `process` (Liste „Prozesse“, B-142 P3.1)
     * @return list<int>
     */
    public static function startableIds(User $user, string $kind = ProcessFormat::RUN): array
    {
        return ProcessDefinition::query()->where('kind', $kind)->where('is_active', true)->whereNull('owner_id')->get(['id', 'app_id', 'key'])
            ->filter(static fn (ProcessDefinition $definition): bool => self::canStart($user, $definition))
            ->map(static fn (ProcessDefinition $definition): int => (int) $definition->id)
            ->values()->all();
    }

    /**
     * Sieht die Person die Liste „Läufe“: verwalten in einer App, *Eigene Automatisierungen*, eigene persönliche Läufe,
     * mindestens ein Lauf zum Starten oder eigene Läufe des Assistenten (B-051 P6a.1a; von dort „Läufe des Assistenten“).
     */
    public static function seesList(User $user): bool
    {
        return AppPermissions::anywhere($user, self::MANAGE) || AppPermissions::anywhere($user, self::OWN)
            || ProcessDefinition::query()->where('owner_id', $user->id)->exists() || self::startableIds($user) !== []
            || ProcessInstance::query()->where('user_id', $user->id)->where('origin', ProcessInstance::ASSISTANT)->exists();
    }

    /**
     * Sieht die Person die Liste „Prozesse“ (B-142 P3.1): verwalten in einer App oder mindestens ein Prozess zum Starten.
     * Persönliche Prozesse gibt es nicht.
     */
    public static function seesProcesses(User $user): bool
    {
        return AppPermissions::anywhere($user, self::MANAGE) || self::startableIds($user, ProcessFormat::PROCESS) !== [];
    }

    /**
     * Liste „Läufe“ bzw. „Prozesse“: alle Definitionen der Apps, deren Läufe die Person verwaltet (auch persönliche, Entscheid 5 zu
     * P1b.1), dazu die Läufe für alle, die sie starten darf, und ihre eigenen persönlichen.
     */
    public static function scope(Builder $query, User $user, string $kind = ProcessFormat::RUN): Builder
    {
        if (AppPermissions::can($user, self::MANAGE, null)) {
            return $query;
        }

        $apps = AppPermissions::appIds($user, self::MANAGE);
        $startable = self::startableIds($user, $kind);

        return $query->where(static fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('app_id'), $apps)
            ->orWhereIn($query->qualifyColumn('id'), $startable)
            ->orWhere($query->qualifyColumn('owner_id'), $user->id));
    }

    /**
     * Apps der App-Auswahl über den Listen „Läufe“ und „Läufe des Assistenten“ (Abnahme v0.16.0): alle mit *verwalten*
     * oder *Eigene Automatisierungen* über ein Profil; sonst die Apps mit einem der beiden Rechte und die Apps der Läufe,
     * die die Person in der Liste sieht.
     *
     * @param  Builder<covariant \Illuminate\Database\Eloquent\Model>  $visible  Liste, wie die Person sie sieht
     * @param  bool  $own  auch *Eigene Automatisierungen* (Läufe); die Liste „Prozesse“ kennt nichts Persönliches
     * @return list<int>|null Null: alle Apps
     */
    public static function listAppIds(User $user, Builder $visible, bool $own = true): ?array
    {
        if (AppPermissions::can($user, self::MANAGE, null) || ($own && AppPermissions::can($user, self::OWN, null))) {
            return null;
        }

        return collect(AppPermissions::appIds($user, self::MANAGE))
            ->merge($own ? AppPermissions::appIds($user, self::OWN) : [])
            ->merge($visible->whereNotNull($visible->qualifyColumn('app_id'))->distinct()->pluck($visible->qualifyColumn('app_id')))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()->values()->all();
    }

    /**
     * Persönliche Läufe und Regeln haben kein Recht je Definition: Starten darf nur die Eigentümerin bzw. niemand.
     * Ausgenommen ist der Knopf (Regel mit `manual`, B-142 P2.4): „Regel ausführen: Name“.
     */
    public static function sync(ProcessDefinition $definition): void
    {
        // Regeln (P2.1) startet niemand von Hand: kein Recht je Definition, ausser für den Knopf (P2.4).
        if ($definition->isPersonal() || ($definition->isRule() && ! $definition->isButton())) {
            self::remove($definition);

            return;
        }

        $previous = $definition->getOriginal('key');
        $name = $definition->runPermission();

        if (is_string($previous) && $previous !== $definition->key) {
            Permission::query()->where('name', ProcessDefinition::RUN_PERMISSION_PREFIX.$previous)->update(['name' => $name]);
        }

        Permission::findOrCreate($name, 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Knopf einer Regel ausführen (B-142 P2.4): wer die Prozesse der App verwaltet oder das Recht je Regel hat; dazu
     * prüft RuleButton das Recht *sehen* auf die Tabelle.
     */
    public static function canPress(User $user, ProcessDefinition $definition): bool
    {
        return $definition->isButton() && $user->is_active
            && (self::canManage($user, $definition->app_id) || AppPermissions::can($user, $definition->runPermission(), $definition->app_id));
    }

    /**
     * Sieht die Person die Liste „Regeln“: verwalten in einer App oder *Eigene Automatisierungen* (persönliche
     * Benachrichtigungen, P2.4) bzw. eigene persönliche Regeln.
     */
    public static function seesRules(User $user): bool
    {
        return AppPermissions::anywhere($user, self::MANAGE) || AppPermissions::anywhere($user, self::OWN)
            || ProcessDefinition::query()->rules()->where('owner_id', $user->id)->exists();
    }

    public static function remove(ProcessDefinition $definition): void
    {
        Permission::query()->where('name', $definition->runPermission())->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
