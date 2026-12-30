<?php

declare(strict_types=1);

namespace App\Auth;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * „Ansicht als Rolle“: Ein Super-Admin sieht SAFT mit genau den Rechten einer oder mehrerer Rollen
 * (z. B. „benutzer“ + „forschung“, wie eine Person sie tatsächlich hat). Die Wahl steht nur in der
 * Sitzung; je Anfrage ersetzt die Middleware die geladenen Rollen und direkten Rechte des Benutzers
 * im Speicher (die Datenbank bleibt unverändert). Damit greifen Spatie-Rechte, Policies und die
 * Super-Admin-Sonderregel (Gate::after) wie für die Rollen. Eigentümerschaft (eigene Auswertungen)
 * zählt währenddessen nicht – eine andere Person mit diesen Rollen hätte sie auch nicht.
 *
 * „Ansicht als Rolle und Person“ (B-020 Z2d, ROW_ACCESS.md §8): Zusätzlich lässt sich eine Person wählen. Sie
 * bestimmt nur `user()` in den Einschränkungen der Zeilenrechte; die Rechte bleiben die der gewählten Rollen. Ohne
 * Person ist `user()` leer (Z2a-g).
 *
 * Beenden gilt endgültig (B-070): Eine Anfrage, die beim Beenden noch läuft, schreibt am Ende die ganze Sitzung mit
 * ihrem alten Stand zurück. Jede Ansicht hat darum eine Kennung; beendete stehen im Cache und werden verworfen.
 */
final class RoleSimulation
{
    public const string SESSION_KEY = 'saft.simulated_roles';

    public const string SESSION_USER_KEY = 'saft.simulated_user';

    /** Kennung der laufenden Ansicht. */
    public const string SESSION_TOKEN_KEY = 'saft.simulation_token';

    /** @var Collection<int, Role>|null */
    private ?Collection $active = null;

    private ?User $person = null;

    /** Darf diese Person simulieren? Maßgeblich sind die echten Rollen in der Datenbank. */
    public function canSimulate(User $user): bool
    {
        return $user->roles()->where('name', User::ROLE_SUPER_ADMIN)->exists();
    }

    /** @param  iterable<Role>  $roles */
    public function start(User $user, iterable $roles, ?User $person = null): void
    {
        $roles = collect($roles);
        abort_unless($this->canSimulate($user) && $roles->isNotEmpty() && $roles->every(fn (Role $role): bool => $role->name !== User::ROLE_SUPER_ADMIN), 403);

        session()->put(self::SESSION_KEY, $roles->map(fn (Role $role): int => (int) $role->getKey())->values()->all());
        session()->put(self::SESSION_TOKEN_KEY, (string) Str::uuid());
        session()->forget(self::SESSION_USER_KEY);

        if ($person !== null) {
            session()->put(self::SESSION_USER_KEY, (int) $person->getKey());
        }

        activity('auth')->causedBy($user)->event('role_simulation_started')
            ->withProperties(array_filter(['rollen' => $roles->pluck('name')->all(), 'person' => $person?->name]))
            ->log('role_simulation_started');
    }

    public function stop(User $user): void
    {
        $roles = Role::query()->whereKey((array) session()->pull(self::SESSION_KEY, []))->pluck('name');
        $personId = session()->pull(self::SESSION_USER_KEY);
        $token = session()->pull(self::SESSION_TOKEN_KEY);

        if (is_string($token)) {
            // So lange, wie eine zurückgeschriebene Sitzung noch leben kann.
            Cache::put(self::endedKey($token), true, now()->addMinutes((int) config('session.lifetime') + 5));
        }

        if ($roles->isNotEmpty()) {
            $person = $personId === null ? null : User::query()->find((int) $personId);
            activity('auth')->causedBy($user)->event('role_simulation_stopped')
                ->withProperties(array_filter(['rollen' => $roles->all(), 'person' => $person?->name]))
                ->log('role_simulation_stopped');
        }

        // Ersetzte Rollen im Speicher verwerfen: Sie werden beim nächsten Zugriff neu geladen.
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');
        $this->active = null;
        $this->person = null;
    }

    /** Für die laufende Anfrage anwenden (Middleware); ungültige Wahl wird verworfen. */
    public function apply(User $user): void
    {
        $ids = session(self::SESSION_KEY);

        if ($ids === null) {
            return;
        }

        $personId = session(self::SESSION_USER_KEY);
        $token = session(self::SESSION_TOKEN_KEY);
        $ended = is_string($token) && Cache::has(self::endedKey($token));

        if ($ended || ! $this->applyRoles($user, array_map('intval', (array) $ids), $personId === null ? null : (int) $personId)) {
            session()->forget([self::SESSION_KEY, self::SESSION_USER_KEY, self::SESSION_TOKEN_KEY]);
        }
    }

    private static function endedKey(string $token): string
    {
        return 'saft.simulation_ended.'.$token;
    }

    /**
     * Die Rollen ohne Sitzung anwenden, z. B. für eine Arbeit, die unter „Ansicht als Rolle“ gestartet wurde und im
     * Hintergrund weiterläuft (Fundament 2, F3a). Ungültige Wahl → false, nichts angewendet. Eine Person, die es nicht
     * mehr gibt, wird stillschweigend weggelassen (user() dann leer).
     *
     * @param  list<int>  $roleIds
     */
    public function applyRoles(User $user, array $roleIds, ?int $personId = null): bool
    {
        $roles = Role::query()->with('permissions')->whereKey($roleIds)->orderBy('name')->get();

        if ($roles->isEmpty() || $roles->contains('name', User::ROLE_SUPER_ADMIN) || ! $this->canSimulate($user)) {
            return false;
        }

        $user->setRelation('roles', $roles);
        $user->setRelation('permissions', new Collection);
        $this->active = $roles;
        $this->person = $personId === null ? null : User::query()->find($personId);

        return true;
    }

    /**
     * Den Stand vor applyRoles() wiederherstellen (Arbeiten im Scheduler: die nächste Arbeit läuft ohne Simulation).
     *
     * @param  Collection<int, Role>|null  $active  der frühere Wert von active()
     * @param  User|null  $person  der frühere Wert von person()
     *
     * @internal
     */
    public function restore(?Collection $active, ?User $person = null): void
    {
        $this->active = $active;
        $this->person = $active === null ? null : $person;
    }

    /** @return Collection<int, Role>|null die simulierten Rollen oder null */
    public function active(): ?Collection
    {
        return $this->active;
    }

    public function isActive(): bool
    {
        return $this->active !== null;
    }

    /** Die gewählte Person („Ansicht als Rolle und Person“), nur während einer Ansicht. */
    public function person(): ?User
    {
        return $this->active === null ? null : $this->person;
    }
}
