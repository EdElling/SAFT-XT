<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\CustomTable;
use App\Models\User;

/**
 * Fest gewählte Personen als Empfänger (`to.users`, B-262): bei „Nachricht an …“, „E-Mail an …“, „Aufgabe an …“ und
 * Schritten für Menschen in Regeln, Läufen und Prozessen. Eine Liste von Personen-IDs, höchstens MAX, zusammen mit
 * `starter`, `role` und `user` (Vereinigung). Gültig ist eine Person nach PersonChoices ohne Datensatz: aktiv, Mitglied
 * der App, Leserecht auf die Tabelle, über der der Baustein rechnet (Zeilenrechte nicht, siehe B-291).
 *
 * Eine weggefallene Person ist kein Fehler der Definition, sondern ein Hinweis der Prüfung, und entfällt beim Versand:
 * Sonst machte der Austritt einer Person die Freigabe ungültig (ProcessApproval::problem(), Nr. 83). Personen reisen
 * nicht im App-Paket (IDs gelten nur in einer Installation); beim Aktualisieren bleiben die der Installation erhalten.
 */
final readonly class FixedRecipients
{
    /** Schlüssel im Empfängerobjekt `to`. */
    public const string KEY = 'users';

    /** Höchstens so viele Personen je Baustein. */
    public const int MAX = 20;

    public function __construct(private PersonChoices $choices) {}

    /** Hat der Wert die Form einer Liste von Personen-IDs (positiv, ohne Doppelte, nicht leer)? */
    public static function wellFormed(mixed $users): bool
    {
        if (! is_array($users) || $users === [] || ! array_is_list($users)) {
            return false;
        }

        foreach ($users as $id) {
            if (! is_int($id) || $id < 1) {
                return false;
            }
        }

        return count(array_unique($users)) === count($users);
    }

    /**
     * IDs aus dem Empfängerobjekt; leer ohne `users` oder bei falscher Form.
     *
     * @param  array<string, mixed>  $to
     * @return list<int>
     */
    public static function ids(array $to): array
    {
        $users = $to[self::KEY] ?? null;

        return self::wellFormed($users) ? array_values($users) : [];
    }

    /**
     * Personen, die beim Versand bekommen: in der Reihenfolge der Liste, ohne die weggefallenen.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    public function keep(array $ids, ?int $appId, ?CustomTable $table): array
    {
        if ($ids === [] || $appId === null) {
            return [];
        }

        $people = User::query()->whereIn('id', $ids)->whereNull('deleted_at')->get()->keyBy('id');

        return array_values(array_filter($ids, fn (int $id): bool => $people->has($id) && $this->choices->allows($people->get($id), $appId, $table, [])));
    }

    /**
     * Weggefallene Personen mit Namen (bzw. `#id`, wenn es sie nicht mehr gibt), für den Hinweis der Prüfung.
     *
     * @param  list<int>  $ids
     * @return list<string>
     */
    public function gone(array $ids, ?int $appId, ?CustomTable $table): array
    {
        $kept = $this->keep($ids, $appId, $table);
        $names = self::names(array_values(array_diff($ids, $kept)));

        return array_values(array_map(static fn (int $id): string => $names[$id] ?? '#'.$id, array_values(array_diff($ids, $kept))));
    }

    /**
     * Namen zu IDs in einer Abfrage (Zusammenfassung, Auswahl), auch von Konten im Papierkorb. Unbekannte fehlen.
     *
     * @param  list<int>  $ids
     * @return array<int, string>
     */
    public static function names(array $ids): array
    {
        return $ids === [] ? [] : User::query()->withTrashed()->whereIn('id', $ids)->pluck('name', 'id')->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])->all();
    }

    /**
     * Personen, die ein Entwurf gegenüber dem vorigen neu nennt. Ein Assistent darf fest gewählte Personen behalten oder
     * entfernen, aber keine setzen: Er kennt keine Namen (Datenstufe 0), und eine ID aus fremdem Text träfe irgendwen.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<int>
     */
    public static function added(array $before, array $after): array
    {
        return array_values(array_diff(self::all($after), self::all($before)));
    }

    /**
     * Alle fest gewählten Personen eines Dokuments, auch in falscher Form (dann die Ganzzahlen darin).
     *
     * @param  array<string, mixed>  $document
     * @return list<int>
     */
    public static function all(array $document): array
    {
        $ids = [];
        $walk = static function (array $value) use (&$walk, &$ids): void {
            foreach ($value as $key => $item) {
                if ($key === 'to' && is_array($item) && is_array($item[self::KEY] ?? null)) {
                    foreach ($item[self::KEY] as $id) {
                        $ids[] = is_numeric($id) ? (int) $id : 0;
                    }
                }

                if (is_array($item)) {
                    $walk($item);
                }
            }
        };
        $walk($document);

        return array_values(array_unique($ids));
    }

    /**
     * Dokument ohne fest gewählte Personen (Export, Vergleich und Kopie im App-Paket).
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public static function strip(array $document): array
    {
        $walk = static function (array $value) use (&$walk): array {
            foreach ($value as $key => $item) {
                if ($key === 'to' && is_array($item)) {
                    unset($item[self::KEY]);
                }

                $value[$key] = is_array($item) ? $walk($item) : $item;
            }

            return $value;
        };

        return $walk($document);
    }

    /**
     * Enthält das Dokument fest gewählte Personen?
     *
     * @param  array<string, mixed>  $document
     */
    public static function present(array $document): bool
    {
        return self::strip($document) !== $document;
    }

    /**
     * Personen der Installation in ein neues Dokument übernehmen (Aktualisieren aus dem Paket): je Block-ID (`id`) die
     * `users` des bisherigen Dokuments, sofern der Block im neuen noch Empfänger hat.
     *
     * @param  array<string, mixed>  $document  neues Dokument (aus dem Paket, ohne Personen)
     * @param  array<string, mixed>|null  $previous  bisheriges Dokument der Installation
     * @return array<string, mixed>
     */
    public static function restore(array $document, ?array $previous): array
    {
        if ($previous === null) {
            return $document;
        }

        $kept = [];
        $collect = static function (array $value) use (&$collect, &$kept): void {
            if (is_string($value['id'] ?? null) && is_array($value['to'] ?? null) && self::ids($value['to']) !== []) {
                $kept[$value['id']] = self::ids($value['to']);
            }

            foreach ($value as $item) {
                if (is_array($item)) {
                    $collect($item);
                }
            }
        };
        $collect($previous);

        if ($kept === []) {
            return $document;
        }

        $walk = static function (array $value) use (&$walk, $kept): array {
            if (is_string($value['id'] ?? null) && isset($kept[$value['id']]) && is_array($value['to'] ?? null) && ! isset($value['to'][self::KEY])) {
                $value['to'][self::KEY] = $kept[$value['id']];
            }

            foreach ($value as $key => $item) {
                $value[$key] = is_array($item) ? $walk($item) : $item;
            }

            return $value;
        };

        return $walk($document);
    }
}
