<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\FixedRecipients;
use App\Support\AppLocale;

/**
 * Gemeinsames der Bausteine (B-261): Prüfungen, ob ein Block darstellbar ist, Werte als Zeilen aus Feld und Formel und
 * Texte je Sprache. Ein Text ohne Sprache gilt als Text der Vorgabesprache.
 *
 * @phpstan-type Value array{field: string, formula: string}
 */
final class PartValues
{
    /**
     * Hat der Block nur diese Schlüssel?
     *
     * @param  array<string, mixed>  $block
     * @param  list<string>  $keys
     */
    public static function only(array $block, array $keys): bool
    {
        return array_diff(array_keys($block), $keys) === [];
    }

    /**
     * Sind die genannten Schlüssel Text oder fehlen sie?
     *
     * @param  array<string, mixed>  $array
     * @param  list<string>  $keys
     */
    public static function texts(array $array, array $keys): bool
    {
        foreach ($keys as $key) {
            if (isset($array[$key]) && ! is_string($array[$key])) {
                return false;
            }
        }

        return true;
    }

    /** Liste von Namen? */
    public static function names(mixed $list): bool
    {
        return is_array($list) && array_is_list($list) && array_filter($list, 'is_string') === $list;
    }

    /** Werte als Feld => Formel? */
    public static function values(mixed $values): bool
    {
        return is_array($values) && ($values === [] || ! array_is_list($values)) && array_filter($values, 'is_string') === $values;
    }

    /** Text oder Text je Sprache? */
    public static function translatable(mixed $text): bool
    {
        return is_string($text) || (is_array($text) && ($text === [] || ! array_is_list($text)) && array_filter($text, 'is_string') === $text);
    }

    /**
     * @param  array<string, string>  $values
     * @return array<string, Value>
     */
    public static function valueRows(array $values): array
    {
        $rows = [];

        foreach ($values as $field => $formula) {
            $rows['v-'.$field] = ['field' => (string) $field, 'formula' => $formula];
        }

        return $rows;
    }

    /** @return array<string, string> */
    public static function valueMap(mixed $rows): array
    {
        $values = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && filled($row['field'] ?? null)) {
                $values[(string) $row['field']] = trim((string) ($row['formula'] ?? ''));
            }
        }

        return $values;
    }

    /**
     * Text je Sprache; ein Text ohne Sprache gilt für die Vorgabesprache.
     *
     * @param  string|array<string, string>  $text
     * @return array<string, string>
     */
    public static function localized(string|array $text): array
    {
        return is_string($text) ? ($text === '' ? [] : [AppLocale::default() => $text]) : $text;
    }

    /**
     * Texte je Sprache ohne leere.
     *
     * @return array<string, string>
     */
    public static function cleanTexts(mixed $texts): array
    {
        return array_filter(array_map(static fn (mixed $t): string => trim((string) $t), is_array($texts) ? $texts : []), static fn (string $t): bool => $t !== '');
    }

    /** Fest gewählte Personen (`to.users`, B-262) fehlen oder haben die richtige Form. */
    public static function users(array $to): bool
    {
        return ! array_key_exists(FixedRecipients::KEY, $to) || FixedRecipients::wellFormed($to[FixedRecipients::KEY]);
    }

    /**
     * Personen-IDs aus der Mehrfachauswahl, in ihrer Reihenfolge, ohne Doppelte; null, wenn keine.
     *
     * @return list<int>|null
     */
    public static function userIds(mixed $state): ?array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', is_array($state) ? array_values($state) : []), static fn (int $id): bool => $id > 0)));

        return $ids === [] ? null : $ids;
    }

    /** Text oder null, wenn leer. */
    public static function filled(mixed $value): ?string
    {
        return filled($value) ? trim((string) $value) : null;
    }
}
