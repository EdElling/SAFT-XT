<?php

declare(strict_types=1);

namespace App\DynamicData;

use App\Models\User;

/**
 * Namen der Benutzer für die Systemspalten „angelegt von“ / „geändert von“ (B-159) und Benutzer-Felder (B-020 Z1a). Die Benutzer liegen auf der
 * Hauptverbindung, die Datensätze in app_data; eine Unterabfrage über beide wäre nicht portabel. Deshalb einmal je
 * Anfrage alle Namen laden (kleine Installationen: wenige hundert Benutzer), erst wenn eine Spalte sie braucht.
 * Scoped im Container: je Anfrage bzw. Arbeitsschritt neu.
 */
final class UserNames
{
    /** @var array<int, string>|null */
    private ?array $names = null;

    /** Name zur ID; ein gelöschter Benutzer als „gelöschter Benutzer (#5)“ (Z1-b), ohne ID null. */
    public function name(mixed $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }

        return $this->all()[(int) $id] ?? __('data.users.deleted', ['id' => (int) $id]);
    }

    /**
     * IDs der Benutzer, deren Name den Suchtext enthält (Suche in der Liste über ein Benutzer-Feld). Aus den geladenen
     * Namen, ohne weitere Abfrage; Gross- und Kleinschreibung zählt nicht.
     *
     * @return list<int>
     */
    public function idsMatching(string $search): array
    {
        $search = mb_strtolower(trim($search));

        if ($search === '') {
            return [];
        }

        return array_keys(array_filter($this->all(), static fn (string $name): bool => str_contains(mb_strtolower($name), $search)));
    }

    /** @return array<int, string> ID => Name, nach Name sortiert (Auswahl im Filter) */
    public function all(): array
    {
        if ($this->names === null) {
            $this->names = User::query()->orderBy('name')->pluck('name', 'id')->map(static fn (mixed $name): string => (string) $name)->all();
        }

        return $this->names;
    }
}
