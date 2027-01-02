<?php

declare(strict_types=1);

namespace App\Apps\Definition;

use App\DynamicData\RowAccess\RowFilterTree;
use App\DynamicData\Schema\FieldType;
use App\Processes\ProcessFormat;
use Illuminate\Support\Arr;

/**
 * Kleinste SAFT-Fassung eines App-Pakets (`app.saft_min`, B-293, Nr. 109): eine Tabelle Bestandteil → Fassung, die ihn
 * einführte; `saft_min` ist die höchste Fassung der verwendeten Bestandteile. Einen Eintrag bekommt jeder Bestandteil
 * von `saft-app/1` oder `saft-process/1`, den eine ältere Fassung ablehnt oder missversteht; was beim Export wegfällt
 * (z. B. `to.users`, B-262), braucht keinen. Erkannt wird an der Struktur der fertigen Definition.
 */
final class SaftMinimum
{
    /** @var array<string, string> Bestandteil → Fassung */
    public const array SINCE = [
        // Benutzer-Felder und Einschränkungen der Zeilenrechte (B-020 Z1b-e, Z2d, Nr. 40).
        'user_fields' => '0.12.0',
        // Einschränkungen mit `me()` oder `has_role()` (B-020 Z4, Nr. 77).
        'person_tables' => '0.18.0',
        // Regeln, Läufe und Prozesse im Paket (B-142 P5.1, Nr. 97).
        'automations' => '0.18.0',
        // Start von Hand am Datensatz, Parameterart „Person“, Auswahlliste (B-272 W1, B-236, Nr. 104).
        'manual_start' => '0.19.0',
        'person_param' => '0.19.0',
        'param_options' => '0.19.0',
        // Aufgabenart „Bestätigen“ (B-272 W2, Nr. 106).
        'confirm_task' => '0.19.0',
        // Datensatz einer Aufgabe (`record` an `human` und `task.create`, B-298/E1, Nr. 110).
        'task_record' => '0.19.0',
        // Gruppen und Startrecht je Gruppe (B-273 W3/W4, Nr. 107, 108).
        'automation_groups' => '0.19.0',
        // Formular einer Ansicht mit „nur lesen“ am Menüeintrag (B-265, Nr. 103); älter verlöre „nur lesen“.
        'view_form' => '0.19.0',
        // Feldtyp URL (B-254, Nr. 123); älter lehnt den unbekannten Typ ab.
        'url_fields' => '0.20.0',
    ];

    /**
     * Höchste Fassung der Bestandteile, die die Definition verwendet; ohne solche `null`.
     *
     * @param  array<string, mixed>  $definition
     */
    public static function required(array $definition): ?string
    {
        return self::highest(array_map(static fn (string $feature): string => self::SINCE[$feature], self::features($definition)));
    }

    /** Höchste `app.saft_min`, die diese Installation versteht – auch bevor `saft.version` zum Release nachgeführt ist. */
    public static function understood(): string
    {
        return (string) self::highest([(string) config('saft.version'), ...array_values(self::SINCE)]);
    }

    /**
     * @param  array<string, mixed>  $definition
     * @return list<string>
     */
    public static function features(array $definition): array
    {
        $features = [];
        $roles = (array) ($definition['roles'] ?? []);
        $fields = collect((array) ($definition['tables'] ?? []))->flatMap(static fn (mixed $table): array => (array) (((array) $table)['fields'] ?? []));

        if ($fields->contains(static fn (mixed $field): bool => (((array) $field)['type'] ?? null) === FieldType::User->value)
            || collect($roles)->contains(static fn (mixed $role): bool => (((array) $role)['row_access'] ?? []) !== [])) {
            $features[] = 'user_fields';
        }

        if ($fields->contains(static fn (mixed $field): bool => (((array) $field)['type'] ?? null) === FieldType::Url->value)) {
            $features[] = 'url_fields';
        }

        if (collect($roles)->contains(static fn (mixed $role): bool => collect((array) (((array) $role)['row_access'] ?? []))->contains(
            static fn (mixed $access): bool => is_array($access) && collect(Arr::only($access, ['view', 'change']))->contains(static fn (mixed $tree): bool => is_array($tree) && self::usesPersonTables($tree)),
        ))) {
            $features[] = 'person_tables';
        }

        $automations = (array) ($definition['automations'] ?? []);

        if ($automations !== []) {
            $features[] = 'automations';
        }

        foreach ($automations as $automation) {
            $document = ((array) $automation)['document'] ?? null;
            $features = [...$features, ...(is_array($document) ? ProcessFormat::features($document) : [])];
        }

        if ((array) ($definition['automation_groups'] ?? []) !== []) {
            $features[] = 'automation_groups';
        }

        if (collect((array) ($definition['menus'] ?? []))->contains(static fn (mixed $menu): bool => array_key_exists('form', (array) (((array) $menu)['target'] ?? [])))) {
            $features[] = 'view_form';
        }

        return array_values(array_unique($features));
    }

    /** @param  list<string>  $versions */
    private static function highest(array $versions): ?string
    {
        return array_reduce($versions, static fn (?string $max, string $v): string => $max === null || version_compare($v, $max, '>') ? $v : $max);
    }

    /**
     * Nennt ein Baum mit Schlüsseln `me()` oder `has_role()` (Z4)?
     *
     * @param  array<string, mixed>  $tree
     */
    private static function usesPersonTables(array $tree): bool
    {
        $found = false;
        RowFilterTree::walk($tree, static function (array $node) use (&$found): void {
            $found = $found || isset($node['me']) || isset($node['role_key']);
        });

        return $found;
    }
}
