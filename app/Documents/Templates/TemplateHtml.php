<?php

declare(strict_types=1);

namespace App\Documents\Templates;

/**
 * HTML einer Vorlage eingerückt darstellen (B-260), im Stil der Grundgerüste: Tabellen, Listen und Bereiche (`div` …)
 * als Gerüst über mehrere Zeilen, je Zeile, Absatz oder Überschrift eine Zeile, Abschnitte von Mustache ({{#…}}, {{^…}}, {{/…}})
 * zwischen Blöcken auf eigener Zeile, vier Leerzeichen je Ebene, vor Überschriften eine Leerzeile. Leerraum zwischen
 * Blöcken zählt in HTML nicht; `<pre>`, `<style>`, `<script>` und `<textarea>` bleiben wörtlich.
 */
final class TemplateHtml
{
    private const string INDENT = '    ';

    /** Gerüst: Kinder eingerückt auf eigenen Zeilen. */
    private const array CONTAINERS = ['table', 'thead', 'tbody', 'tfoot', 'ul', 'ol', 'dl', 'div', 'section', 'header', 'footer', 'blockquote', 'figure'];

    /** Eine Zeile je Element, Inhalt unverändert darin. */
    private const array LINES = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'tr', 'li', 'dt', 'dd', 'caption', 'address', 'figcaption'];

    /** Leere Elemente auf eigener Zeile. */
    private const array STANDALONE = ['hr'];

    private const array HEADINGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    private const string TOKENS = '~(<(pre|style|script|textarea)\b.*?</\2\s*>|<!--.*?-->|<[^>]*>|\{\{[#^/][^}]*\}\})~is';

    public static function format(string $html): string
    {
        $parts = preg_split(self::TOKENS, $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if ($parts === false) {
            return $html;
        }

        $lines = [];
        $line = '';
        $depth = 0;
        $open = 0;
        $flush = static function () use (&$lines, &$line, &$depth): void {
            if (trim($line) !== '') {
                $lines[] = str_repeat(self::INDENT, max(0, $depth)).trim($line);
            }

            $line = '';
        };

        foreach (self::tokens($parts) as $token) {
            [$kind, $name] = self::classify($token);

            if ($open > 0) {
                $line .= $token;

                if (in_array($name, self::LINES, true)) {
                    $open += $kind === 'open' ? 1 : ($kind === 'close' ? -1 : 0);
                }

                if ($open === 0) {
                    $flush();
                }

                continue;
            }

            if ($kind === 'text') {
                // Text zwischen Blöcken: Leerraum nur innerhalb laufender Zeile, als ein Leerzeichen.
                $line .= trim($token) === '' ? ($line === '' ? '' : ' ') : preg_replace('~\s+~', ' ', $token);

                continue;
            }

            if ($kind === 'section' || in_array($name, self::CONTAINERS, true) || in_array($name, self::STANDALONE, true) || $kind === 'raw') {
                $flush();
                $closing = $kind === 'close' || ($kind === 'section' && str_starts_with($token, '{{/'));
                $depth -= $closing && $name !== 'raw' && ! in_array($name, self::STANDALONE, true) ? 1 : 0;
                $line = $token;
                $flush();
                $depth += ! $closing && ($kind === 'section' || in_array($name, self::CONTAINERS, true)) && $kind !== 'void' ? 1 : 0;

                continue;
            }

            if ($kind === 'open' && in_array($name, self::LINES, true)) {
                $flush();

                if (in_array($name, self::HEADINGS, true) && $lines !== [] && end($lines) !== '') {
                    $lines[] = '';
                }

                $line = $token;
                $open = 1;

                continue;
            }

            // Inline-Tag zwischen Blöcken (z. B. <br>, <img>, <strong>): gehört zur laufenden Zeile.
            $line .= $token;
        }

        $flush();

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<string>  $parts
     * @return list<string> ohne die Gruppe des Tag-Namens, die preg_split zusätzlich liefert
     */
    private static function tokens(array $parts): array
    {
        $tokens = [];

        foreach ($parts as $part) {
            // Die innere Gruppe (pre|style|…) liefert preg_split als eigenes Stück direkt nach dem Treffer.
            if ($tokens !== [] && preg_match('~^(pre|style|script|textarea)$~i', $part) === 1 && preg_match('~^<'.$part.'\b~i', end($tokens)) === 1) {
                continue;
            }

            $tokens[] = $part;
        }

        return $tokens;
    }

    /** @return array{0: 'open'|'close'|'void'|'section'|'raw'|'text', 1: string} */
    private static function classify(string $token): array
    {
        if (str_starts_with($token, '{{')) {
            return ['section', ''];
        }

        if (preg_match('~^<(pre|style|script|textarea)\b~i', $token) === 1 || str_starts_with($token, '<!--')) {
            return ['raw', 'raw'];
        }

        if (preg_match('~^<(/?)([a-z][a-z0-9]*)\b[^>]*?(/?)>$~i', $token, $m) === 1) {
            $name = strtolower($m[2]);

            if ($m[1] === '/') {
                return ['close', $name];
            }

            return [$m[3] === '/' || in_array($name, ['br', 'hr', 'img', 'col', 'meta', 'link', 'input', 'wbr'], true) ? 'void' : 'open', $name];
        }

        return ['text', ''];
    }
}
