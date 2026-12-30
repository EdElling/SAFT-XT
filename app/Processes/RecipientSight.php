<?php

declare(strict_types=1);

namespace App\Processes;

use App\Auth\AsPerson;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\RowAccess\RowAccess;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Empfänger nur mit Sicht auf den Datensatz (B-291, ARCHITECTURE Nr. 113): Eine Mitteilung oder E-Mail aus einer Regel,
 * einem Lauf oder einem Prozess kann über Platzhalter Werte eines Datensatzes tragen. Sie geht darum nur an Personen,
 * die alle Datensätze sehen, um die es geht (CommandContext::$about): Leserecht auf die Tabelle und Zeilenrechte, geprüft
 * als diese Person. Gilt für jede Empfängerart, auch für die startende bzw. auslösende Person. Freie Adressen lassen sich
 * nicht prüfen.
 *
 * Eine Abfrage je Person und Datensatz fällt nur an, wenn ihre Rollen die Tabelle einschränken. Ein Datensatz im
 * Papierkorb zählt mit (Regel beim Löschen); einen endgültig gelöschten sieht nur, wer nicht eingeschränkt ist.
 */
final readonly class RecipientSight
{
    public function __construct(private AsPerson $as, private RowAccess $rows, private CustomTableLookup $lookup) {}

    /**
     * Personen, die alle Datensätze sehen; ohne Datensätze alle.
     *
     * @param  array<array-key, User>  $users
     * @param  list<array{table: string, id: int|string}>  $records
     * @return list<User>
     */
    public function keep(array $users, array $records): array
    {
        if ($users === [] || $records === []) {
            return array_values($users);
        }

        // Frisch geladen: Unter „Ansicht als Rolle“ trägt das Modell der angemeldeten Person die simulierten Rollen.
        $people = User::query()->with(['roles.permissions', 'permissions'])
            ->whereKey(array_values(array_map(static fn (User $user): int => (int) $user->getKey(), $users)))->get()->keyBy('id');

        return array_values(array_filter($users, function (User $user) use ($people, $records): bool {
            $person = $people->get($user->getKey());

            foreach ($records as $record) {
                if (! $person instanceof User || ! $this->sees($person, $this->lookup->byName($record['table']), $record['id'])) {
                    return false;
                }
            }

            return true;
        }));
    }

    private function sees(User $person, ?CustomTable $table, int|string $key): bool
    {
        if ($table === null) {
            return false;
        }

        // Lesestelle scope person (read-sites.json): als die Empfängerin, mit ihren Zeilenrechten.
        return $this->as->run($person, fn (): bool => DataAccess::allows($person, $table, 'view')
            && ($this->rows->restrictingRoles($table) === []
                || DynamicRecord::forTable($table)->newQuery()->withoutGlobalScope(SoftDeletingScope::class)->whereKey($key)->exists()));
    }
}
