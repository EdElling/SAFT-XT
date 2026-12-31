<?php

declare(strict_types=1);

namespace App\Processes;

use App\Ai\Agent\AgentMode;
use App\Apps\AppPermissions;
use App\Auth\RoleSimulation;
use App\DynamicData\DataAccess;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rechte der Läufe (PROCESSES.md §8.5, Frage 7, ARCHITECTURE Nr. 60): *Prozesse: verwalten* (`processes.manage`) und je
 * Definition `processes.run.<key>`, beides App-Rechte. Das Recht je Definition legt SAFT beim Speichern an und entfernt
 * es mit der Definition; ein geänderter Schlüssel benennt es um (Rollen behalten es). Dazu je Gruppe
 * `processes.group.<uuid>` (B-273 W4, Nr. 108), das alle Läufe und Prozesse der Gruppe starten lässt.
 */
final class ProcessPermissions
{
    public const string MANAGE = 'processes.manage';

    /** *Eigene Automatisierungen*: persönliche Läufe (Nr. 51). */
    public const string OWN = 'processes.own';

    /**
     * *Prozesse: überwachen* (B-142 P3.4b, Nr. 90, PROCESSES.md §7.7): Instanzen der Läufe und Prozesse für alle sehen
     * und steuern, ohne die Definitionen zu ändern.
     */
    public const string MONITOR = 'processes.monitor';

    public static function canManage(User $user, ?int $appId): bool
    {
        return AppPermissions::can($user, self::MANAGE, $appId);
    }

    public static function canMonitor(User $user, ?int $appId): bool
    {
        return AppPermissions::can($user, self::MONITOR, $appId);
    }

    /**
     * Darf die Person eine flüchtige Instanz (B-051 P6a.2a, Frage 34) freigeben und weiterführen? Sie handelt nach jedem
     * Wartepunkt mit ihren Rechten und braucht dafür weiter das Recht, mit dem sie begonnen hat, je nach Herkunft.
     */
    public static function canActAdHoc(User $user, ProcessInstance $instance): bool
    {
        return $user->is_active && ($instance->fromAssistant() ? self::canPropose($user, (int) $instance->app_id) : self::canRunOnce($user, (int) $instance->app_id));
    }

    /** Vorschlag des Assistenten (Nr. 65): *KI-Assistent: Daten bearbeiten* in der App. */
    public static function canPropose(User $user, int $appId): bool
    {
        return AppPermissions::can($user, AgentMode::Data->permission(), $appId);
    }

    /**
     * „Einmal ausführen“ aus dem Editor (B-275, Nr. 117): *Eigene Automatisierungen* in der App. *Prozesse: verwalten*
     * allein genügt nicht: Die Ausführung handelt als die Person, wie ein persönlicher Lauf.
     */
    public static function canRunOnce(User $user, int $appId): bool
    {
        return $user->is_active && self::canOwn($user, $appId);
    }

    /**
     * Hat die Person die Instanz wissentlich gestartet? Wer nur gespeichert hat (beim Speichern, aus einer Regel) oder
     * wessen Stück einen Unterprozess aufrief, zählt nicht als startende Person (Nr. 87, Nr. 90).
     */
    public static function started(User $user, ProcessInstance $instance): bool
    {
        return $instance->user_id === $user->id && ! $instance->triggered() && $instance->origin !== ProcessInstance::CALL;
    }

    /** Überwacht die Person diese Instanz: nur Instanzen von Definitionen für alle, nie persönliche oder flüchtige. */
    private static function monitors(User $user, ProcessInstance $instance): bool
    {
        return ! $instance->isAdHoc() && ! $instance->isPersonal() && self::canMonitor($user, $instance->app_id);
    }

    /** Instanz sehen: die Person an der Instanz, wer die Läufe der App verwaltet und wer sie überwacht. */
    public static function canViewInstance(User $user, ProcessInstance $instance): bool
    {
        return $instance->user_id === $user->id || self::canManage($user, $instance->app_id) || self::monitors($user, $instance);
    }

    /**
     * Instanz steuern (bestätigen, fortsetzen, §7.7): die startende Person, wer verwaltet und wer überwacht. Eine
     * einmalige Ausführung (Nr. 65, 117) nur die Person, die sie freigibt; ein persönlicher Lauf nur die Eigentümerin, weil das
     * Stück danach als sie läuft (Entscheid 5 zu P1b.1).
     */
    public static function canControlInstance(User $user, ProcessInstance $instance): bool
    {
        if ($instance->isAdHoc()) {
            return $instance->user_id === $user->id;
        }

        if ($instance->isPersonal()) {
            return $instance->process_definition?->owner_id === $user->id;
        }

        return self::started($user, $instance) || self::canManage($user, $instance->app_id) || self::monitors($user, $instance);
    }

    /** Abbrechen und anhalten: wer steuern darf und, auch bei persönlichen und flüchtigen Läufen, wer verwaltet. */
    public static function canCancelInstance(User $user, ProcessInstance $instance): bool
    {
        return self::canControlInstance($user, $instance) || self::canManage($user, $instance->app_id);
    }

    /** „Schritt wiederholen“ (Nr. 90): nur Prozesse, wer sie steuern darf. Ob der Stand es zulässt, sagt die Instanz. */
    public static function canRetryInstance(User $user, ProcessInstance $instance): bool
    {
        return $instance->isProcess() && self::canControlInstance($user, $instance);
    }

    /**
     * Zurücknehmen (Nr. 50, Nr. 90): wer die Instanz steuern darf; die Rücknahme handelt wie der Lauf. Eine Folge aus
     * dem Assistenten nur als Ganzes am ersten Lauf, ein Prozess samt Unterprozessen nur an der obersten Instanz, ein
     * persönlicher Lauf nur seine Eigentümerin mit ihren heutigen Rechten.
     */
    public static function canUndoInstance(User $user, ProcessInstance $instance): bool
    {
        if ($instance->isAdHoc()) {
            return $instance->parent_id === null && $instance->user_id === $user->id;
        }

        if ($instance->caller_id !== null) {
            return false;
        }

        $definition = $instance->process_definition;

        return $definition !== null && $definition->isPersonal() ? self::owns($user, $definition) : self::canControlInstance($user, $instance);
    }

    /** Sieht die Person die Liste „Überwachung“: verwalten oder überwachen in mindestens einer App. */
    public static function seesMonitoring(User $user): bool
    {
        return AppPermissions::anywhere($user, self::MANAGE) || AppPermissions::anywhere($user, self::MONITOR);
    }

    /**
     * Apps der App-Auswahl über der Liste „Überwachung“: die Apps, in denen die Person verwaltet oder überwacht.
     *
     * @return list<int>|null Null: alle Apps
     */
    public static function monitoringAppIds(User $user): ?array
    {
        if (self::canManage($user, null) || self::canMonitor($user, null)) {
            return null;
        }

        return array_values(array_unique([...AppPermissions::appIds($user, self::MANAGE), ...AppPermissions::appIds($user, self::MONITOR)]));
    }

    /**
     * Instanzen, die die Person sieht: die eigenen, alle der Apps, die sie verwaltet, und die der Definitionen für alle
     * in den Apps, die sie überwacht.
     *
     * @param  Builder<ProcessInstance>  $query
     * @return Builder<ProcessInstance>
     */
    public static function instanceScope(Builder $query, User $user): Builder
    {
        if (self::canManage($user, null)) {
            return $query;
        }

        $managed = AppPermissions::appIds($user, self::MANAGE);
        $monitored = self::canMonitor($user, null) ? null : AppPermissions::appIds($user, self::MONITOR);

        return $query->where(static fn (Builder $query): Builder => $query
            ->where($query->qualifyColumn('user_id'), $user->id)
            ->orWhereIn($query->qualifyColumn('app_id'), $managed)
            ->orWhere(static fn (Builder $query): Builder => $query
                ->when($monitored !== null, static fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('app_id'), $monitored))
                ->whereHas('process_definition', static fn (Builder $definition): Builder => $definition->whereNull('owner_id'))));
    }

    /**
     * Aktive Personen, die über ein stehen gebliebenes Stück der Definition zu benachrichtigen sind (Frage 44): wer die
     * Läufe der App verwaltet oder überwacht.
     *
     * @return list<User>
     */
    public static function overseers(ProcessDefinition $definition): array
    {
        return User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => self::canManage($user, $definition->app_id)
                || (! $definition->isPersonal() && self::canMonitor($user, $definition->app_id)))->values()->all();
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
     * Starten: Lauf für alle mit dem Recht je Definition, dem Recht ihrer Gruppe oder verwalten; persönlicher Lauf nur
     * seine Eigentümerin (Nr. 51), auch nicht wer die Läufe der App verwaltet. Das Recht der Gruppe (B-273 W4, Nr. 108)
     * kommt hinzu, es entzieht nichts (WORKFLOWS.md Frage 5); das Recht je Definition bleibt als Ausnahme.
     */
    public static function canStart(User $user, ProcessDefinition $definition): bool
    {
        if ($definition->isPersonal()) {
            return self::owns($user, $definition);
        }

        return self::startSource($user, $definition) !== null;
    }

    /** Woher das Startrecht kommt: verwalten, direkt (Recht je Definition), über die Gruppe; null ohne Startrecht. */
    public static function startSource(User $user, ProcessDefinition $definition): ?StartSource
    {
        return match (true) {
            self::canManage($user, $definition->app_id) => StartSource::Manage,
            AppPermissions::can($user, $definition->runPermission(), $definition->app_id) => StartSource::Direct,
            ($group = $definition->groupPermission()) !== null && AppPermissions::can($user, $group, $definition->app_id) => StartSource::Group,
            default => null,
        };
    }

    /**
     * Prozess von Hand am Datensatz starten (B-272 W1): wer ihn starten darf (Recht je Definition oder verwalten), aktiv
     * ist und die Tabelle sieht; die Datensätze prüft der Start (nur sichtbare). Das Startrecht je Gruppe (W4) kommt über
     * `canStart` dazu.
     */
    public static function canStartForRecord(User $user, ProcessDefinition $definition, CustomTable $table): bool
    {
        return $user->is_active && $definition->isProcess() && ! $table->isExternal()
            && self::canStart($user, $definition) && DataAccess::allows($user, $table, 'view');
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

        // Wer überwacht (Nr. 90), liest die Definitionen für alle, ohne sie zu ändern oder zu starten.
        return self::canStart($user, $definition) || (! $definition->isRule() && self::canMonitor($user, $definition->app_id));
    }

    /**
     * Name und Link einer Definition in den Nutzungen einer Person (B-292, Nr. 114): wer die Prozesse der App verwaltet,
     * bei Läufen und Prozessen auch, wer sie überwacht. Alle anderen erfahren nur App und Anzahl.
     */
    public static function seesPersonUsage(User $user, ProcessDefinition $definition): bool
    {
        return self::canManage($user, $definition->app_id) || (! $definition->isRule() && self::canMonitor($user, $definition->app_id));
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
        return app(StartableDefinitions::class)->ofKind($kind)
            ->filter(static fn (ProcessDefinition $definition): bool => self::canStart($user, $definition))
            ->map(static fn (ProcessDefinition $definition): int => (int) $definition->id)
            ->values()->all();
    }

    /**
     * Sieht die Person die Liste „Läufe“: verwalten in einer App, *Eigene Automatisierungen*, eigene persönliche Läufe,
     * mindestens ein Lauf zum Starten oder eigene einmalige Ausführungen (von dort der Reiter „Einmalig“).
     */
    public static function seesList(User $user): bool
    {
        return app(StartableDefinitions::class)->remember('list', (int) $user->id, static fn (): bool => AppPermissions::anywhere($user, self::MANAGE)
            || AppPermissions::anywhere($user, self::OWN) || AppPermissions::anywhere($user, self::MONITOR)
            || ProcessDefinition::query()->where('owner_id', $user->id)->exists() || self::startableIds($user) !== []
            || ProcessInstance::query()->where('user_id', $user->id)->whereNotNull('definition')->exists());
    }

    /**
     * Sieht die Person die Liste „Prozesse“ (B-142 P3.1): verwalten in einer App oder mindestens ein Prozess zum Starten.
     * Persönliche Prozesse gibt es nicht.
     */
    public static function seesProcesses(User $user): bool
    {
        return app(StartableDefinitions::class)->remember('processes', (int) $user->id, static fn (): bool => AppPermissions::anywhere($user, self::MANAGE)
            || AppPermissions::anywhere($user, self::MONITOR) || self::startableIds($user, ProcessFormat::PROCESS) !== []);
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
        // Wer überwacht (Nr. 90), liest die Definitionen für alle seiner Apps.
        $monitored = self::canMonitor($user, null) ? null : AppPermissions::appIds($user, self::MONITOR);

        return $query->where(static fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('app_id'), $apps)
            ->orWhereIn($query->qualifyColumn('id'), $startable)
            ->orWhere($query->qualifyColumn('owner_id'), $user->id)
            ->orWhere(static fn (Builder $query): Builder => $query->whereNull($query->qualifyColumn('owner_id'))
                ->when($monitored !== null, static fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('app_id'), $monitored))));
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
            ->merge(AppPermissions::appIds($user, self::MONITOR))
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
     * Sieht die Person die Seite „Automatisierung“ (B-273 W3, Nr. 107): wer die Liste „Läufe“ oder „Prozesse“ sieht.
     * Was darauf steht, entscheiden je Kachel `canStart`/`owns` und für die Sicht „Handlungsbedarf“ verwalten bzw. überwachen.
     */
    public static function seesOverview(User $user): bool
    {
        return self::seesList($user) || self::seesProcesses($user);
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
