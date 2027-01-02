<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Adressen des Feldtyps URL (B-254, Nr. 123): die eine Stelle, die entscheidet, was gespeichert und was als Link
 * ausgegeben werden darf. Erlaubt sind nur http und https. Die Ausgabe prüft jeden Wert noch einmal (href()), weil
 * gespeicherte Werte an der Prüfung vorbei entstanden sein können (Sicherung, direkter Zugriff auf die Datenbank).
 */
final class WebAddress
{
    public const array SCHEMES = ['http', 'https'];

    /** Adresse für ein href-Attribut oder null, wenn der Wert kein sicherer Link ist. */
    public static function href(mixed $value): ?string
    {
        return is_string($value) && $value !== '' && self::problem($value) === null ? $value : null;
    }

    /** Meldung in der aktuellen Sprache oder null, wenn die Adresse gültig ist. */
    public static function message(mixed $value): ?string
    {
        $problem = is_string($value) ? self::problem($value) : 'invalid';

        return $problem === null ? null : __('tables.url.errors.'.$problem);
    }

    /** @return 'local'|'scheme'|'spaces'|'credentials'|'invalid'|null */
    public static function problem(string $value): ?string
    {
        return match (true) {
            // Netzlaufwerke und lokale Pfade: Browser öffnen sie von einer Webseite aus nicht.
            preg_match('~^(file:|\\\\\\\\|//|[a-z]:[\\\\/])~i', $value) === 1 => 'local',
            preg_match('~^('.implode('|', self::SCHEMES).')://~i', $value) !== 1 => 'scheme',
            // Ungültiges UTF-8 ergibt false und zählt damit auch.
            preg_match('/[\s\p{C}\p{Z}]/u', $value) !== 0 => 'spaces',
            // „https://firma.ch@fremd.ch“ täuscht über das Ziel, und ein Passwort sähe jede Person mit Leserecht.
            str_contains((string) preg_replace('~^[a-z]+://([^/?#]*).*$~is', '$1', $value), '@') => 'credentials',
            ! Str::isUrl($value, self::SCHEMES) => 'invalid',
            default => null,
        };
    }
}
