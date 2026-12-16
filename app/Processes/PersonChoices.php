<?php

declare(strict_types=1);

namespace App\Processes;

use App\Apps\CurrentApp;
use App\Auth\AsPerson;
use App\DynamicData\DataAccess;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Parameterart „Person“ (B-272 W1, WORKFLOWS.md §3.2 Nr. 2): wählbar sind nur aktive Mitglieder der App (wie bei
 * Aufgaben, Nr. 88), die die Tabelle sehen und die Datensätze des Starts nach ihren Zeilenrechten lesen. Sonst entstünde
 * eine Aufgabe, die niemand sieht. Startdialog (Auswahl) und Start (ProcessService::params()) fragen beide hier.
 */
final readonly class PersonChoices
{
    /** Höchstens so viele Treffer in der Auswahl. */
    public const int LIMIT = 50;

    /** Höchstens so viele Personen je Suche geprüft (jede Prüfung kostet Abfragen). */
    private const int SCAN = 500;

    public function __construct(private AsPerson $as, private CurrentApp $apps) {}

    /**
     * Wählbare Personen, nach Name, mit Suche im Namen.
     *
     * @param  list<int|string>  $keys  Datensätze des Starts (leer: Prozess ohne Datensatz)
     * @return array<int, string> ID => Name
     */
    public function options(int $appId, ?CustomTable $table, array $keys, string $search = ''): array
    {
        $options = [];
        $people = User::query()->where('is_active', true)
            ->when(trim($search) !== '', static fn (Builder $query): Builder => $query->whereLike('name', '%'.trim($search).'%'))
            ->orderBy('name')->orderBy('id')
            ->limit(self::SCAN)
            ->get();

        foreach ($people as $person) {
            if ($this->allows($person, $appId, $table, $keys)) {
                $options[(int) $person->id] = (string) $person->name;
            }

            if (count($options) >= self::LIMIT) {
                break;
            }
        }

        return $options;
    }

    /**
     * Darf die Person gewählt werden?
     *
     * @param  list<int|string>  $keys
     */
    public function allows(User|int|null $person, int $appId, ?CustomTable $table, array $keys): bool
    {
        $person = is_int($person) ? User::query()->find($person) : $person;

        if (! $person instanceof User || ! $person->is_active || ! $this->member($person, $appId)) {
            return false;
        }

        if ($table === null) {
            return true;
        }

        if (! DataAccess::allows($person, $table, 'view')) {
            return false;
        }

        $keys = array_values(array_unique($keys));

        // Lesestelle scope person (read-sites.json): als die gewählte Person, mit ihren Zeilenrechten.
        return $keys === [] || $this->as->run($person, static fn (): bool => DynamicRecord::forTable($table)->newQuery()->whereKey($keys)->count() === count($keys));
    }

    private function member(User $person, int $appId): bool
    {
        return $person->isSuperAdmin() || $this->apps->accessible($person)->contains('id', $appId);
    }
}
