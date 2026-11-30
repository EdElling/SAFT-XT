<?php

declare(strict_types=1);

namespace App\DynamicData;

use App\Models\CustomTable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Wählbare Benutzer eines Benutzer-Felds (B-020 Z1a, Nachtrag zu Nr. 40): aktive Benutzer mit einer Rolle der App der
 * Tabelle (Nr. 5), dazu immer die angemeldete Person, weil der Schreibweg sie ohnehin vorbelegen kann. Ein gespeicherter
 * Wert ausserhalb (andere App, inaktiv, gelöscht) bleibt sichtbar, ist aber nicht neu wählbar. Tabellen ohne App
 * (nur in Tests) bieten alle aktiven Benutzer an.
 */
final class UserChoices
{
    public const int LIMIT = 50;

    /**
     * @return array<int, string> ID => „Name (E-Mail)“, nach Name sortiert
     */
    public function options(CustomTable $table, string $search = '', int $limit = self::LIMIT): array
    {
        $search = trim($search);

        return $this->query($table)
            ->when($search !== '', static fn (Builder $q) => $q->where(static fn (Builder $inner) => $inner
                ->whereLike('name', '%'.$search.'%')
                ->orWhereLike('email', '%'.$search.'%')))
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'email'])
            ->mapWithKeys(static fn (User $user): array => [(int) $user->id => self::label($user)])
            ->all();
    }

    /** Darf dieser Benutzer neu gewählt werden? */
    public function allows(CustomTable $table, mixed $id): bool
    {
        if (filter_var($id, FILTER_VALIDATE_INT) === false) {
            return false;
        }

        return $this->query($table)->whereKey((int) $id)->exists();
    }

    /**
     * Alle wählbaren Benutzer mit ID, Name und E-Mail, ohne Suche und Höchstzahl (Zuordnung beim Import, Z1b-a).
     *
     * @return list<array{id: int, name: string, email: string}>
     */
    public function candidates(CustomTable $table): array
    {
        return $this->query($table)->orderBy('name')->get(['id', 'name', 'email'])
            ->map(static fn (User $user): array => ['id' => (int) $user->id, 'name' => (string) $user->name, 'email' => (string) $user->email])
            ->values()
            ->all();
    }

    public static function label(User $user): string
    {
        return $user->name.' ('.$user->email.')';
    }

    /** @return Builder<User> */
    private function query(CustomTable $table): Builder
    {
        $me = auth()->id();
        $appId = $table->app_id;

        return User::query()->where(static fn (Builder $q) => $q
            ->where(static fn (Builder $active) => $active
                ->where('is_active', true)
                ->when($appId !== null, static fn (Builder $roles) => $roles->whereHas('roles', static fn (Builder $role) => $role->where('app_id', $appId))))
            ->when($me !== null, static fn (Builder $self) => $self->orWhereKey($me)));
    }
}
