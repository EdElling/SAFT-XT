<?php

declare(strict_types=1);

namespace App\DynamicData\Formula;

/**
 * Liest eine Formel wie `round(menge * einzelpreis, 2)`, `sum(positionen.betrag)` oder
 * `if(typ = 'Ausgabe', -betrag, betrag)` in einen JSON-fähigen Baum:
 *   ['num' => '1.5'] · ['str' => 'Ausgabe'] · ['field' => 'menge'] · ['op' => '+', 'left' => …, 'right' => …]
 *   ['neg' => …] · ['call' => 'round', 'args' => […]] · ['path' => ['positionen', 'betrag']]
 * Vergleiche (= <> < <= > >=) und and/or sind ebenfalls 'op'-Knoten.
 *
 * Grammatik: expr = and ('or' and)* · and = compare ('and' compare)* · compare = sum [vergleich sum] ·
 * sum = term (('+'|'-') term)* · term = unary (('*'|'/') unary)* · unary = '-' unary | primary ·
 * primary = Zahl | 'Text' | Name ('.' Name)* | Name '(' [expr (',' expr)*] ')' ['.' Name ('.' Name)*] | '(' expr ')' |
 *           '@' Name ['.' Name]
 * Variablen eines Prozesses (`@rechnung`, `@rechnung.betrag`, B-142 P1a.2) werden zu ['var' => …, 'var_field' => …];
 * ein Feld eines Parameters „Datensatz“ (`param(schueler).rechnung_an`, B-234) zu ['call' => 'param', 'args' => …,
 * 'param_path' => ['rechnung_an']], ein Feld des eigenen Datensatzes (`me('mitarbeitende').region`, B-020 Z4) zu
 * ['call' => 'me', 'args' => …, 'me_path' => ['region']]; einen Punkt nach einer anderen Funktion gibt es nicht.
 * erlaubt sind sie nur dort, wo ein Prozess sie vorher durch feste Werte ersetzt (App\Processes\ProcessScope).
 * Werte in Funktionen trennt ein Komma; ein Semikolon gilt ebenso (wie in den Formeln der Auswertungen).
 */
final class Parser
{
    /** Vergleichszeichen; die zweistelligen zuerst, damit „<=“ nicht als „<“ gelesen wird. */
    public const array COMPARISONS = ['<=', '>=', '<>', '=', '<', '>'];

    /** @var list<array{type: string, value: string, pos: int}> */
    private array $tokens = [];

    private int $index = 0;

    /**
     * @return array<string, mixed>
     */
    public function parse(string $formula): array
    {
        if (trim($formula) === '') {
            throw FormulaException::general(__('tables.formula.errors.empty'));
        }

        $this->tokens = $this->tokenize($formula);
        $this->index = 0;
        $node = $this->expression();

        if ($this->peek()['type'] !== 'end') {
            throw FormulaException::at($this->peek()['pos'], __('tables.formula.errors.unexpected', ['token' => $this->peek()['value']]));
        }

        return $node;
    }

    /**
     * Zeichen statt Bytes: Positionen zählen Zeichen (ein „ü“ in einem Text ist eines), ein unerlaubtes Zeichen wird
     * ganz genannt („×“, nicht sein erstes Byte – sonst wäre die Meldung kein gültiges UTF-8).
     *
     * @return list<array{type: string, value: string, pos: int}>
     */
    private function tokenize(string $formula): array
    {
        $tokens = [];
        $length = strlen($formula);
        $at = static fn (int $i): int => mb_strlen(substr($formula, 0, $i), 'UTF-8') + 1;

        for ($i = 0; $i < $length;) {
            $char = $formula[$i];

            if (ctype_space($char)) {
                $i++;

                continue;
            }

            if (preg_match('/\G(\d+(?:\.\d+)?)/', $formula, $m, 0, $i) === 1) {
                $tokens[] = ['type' => 'num', 'value' => $m[1], 'pos' => $at($i)];
                $i += strlen($m[1]);
            } elseif (preg_match('/\G([A-Za-z_][A-Za-z0-9_]*)/', $formula, $m, 0, $i) === 1) {
                $tokens[] = ['type' => 'name', 'value' => strtolower($m[1]), 'pos' => $at($i)];
                $i += strlen($m[1]);
            } elseif ($char === '@' && preg_match('/\G@([A-Za-z_][A-Za-z0-9_]*)(?:\.([A-Za-z_][A-Za-z0-9_]*))?/', $formula, $m, 0, $i) === 1) {
                $tokens[] = ['type' => 'var', 'value' => strtolower($m[1]).(isset($m[2]) ? '.'.strtolower($m[2]) : ''), 'pos' => $at($i)];
                $i += strlen($m[0]);
            } elseif ($char === "'") {
                // Text in einfachen Anführungszeichen; ein Anführungszeichen im Text wird verdoppelt ('l''Ourson').
                if (preg_match("/\\G'((?:[^']|'')*)'/", $formula, $m, 0, $i) !== 1) {
                    throw FormulaException::at($at($i), __('tables.formula.errors.unterminated_text'));
                }

                $tokens[] = ['type' => 'str', 'value' => str_replace("''", "'", $m[1]), 'pos' => $at($i)];
                $i += strlen($m[0]);
            } elseif (($comparison = $this->comparisonAt($formula, $i)) !== null) {
                $tokens[] = ['type' => 'cmp', 'value' => $comparison, 'pos' => $at($i)];
                $i += strlen($comparison);
            } elseif (str_contains('+-*/(),.;', $char)) {
                $tokens[] = ['type' => $char === ';' ? ',' : $char, 'value' => $char, 'pos' => $at($i)];
                $i++;
            } else {
                $whole = mb_substr(substr($formula, $i), 0, 1, 'UTF-8');

                throw FormulaException::at($at($i), __('tables.formula.errors.character', ['char' => mb_check_encoding($whole, 'UTF-8') ? $whole : '?']));
            }
        }

        $tokens[] = ['type' => 'end', 'value' => '', 'pos' => $at($length)];

        return $tokens;
    }

    private function comparisonAt(string $formula, int $i): ?string
    {
        foreach (self::COMPARISONS as $comparison) {
            if (substr($formula, $i, strlen($comparison)) === $comparison) {
                return $comparison;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function expression(): array
    {
        $node = $this->conjunction();

        while ($this->acceptKeyword('or')) {
            $node = ['op' => 'or', 'left' => $node, 'right' => $this->conjunction()];
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private function conjunction(): array
    {
        $node = $this->comparison();

        while ($this->acceptKeyword('and')) {
            $node = ['op' => 'and', 'left' => $node, 'right' => $this->comparison()];
        }

        return $node;
    }

    /**
     * Höchstens ein Vergleich je Stufe: „a < b < c“ ist ein Fehler, „a < b and b < c“ richtig.
     *
     * @return array<string, mixed>
     */
    private function comparison(): array
    {
        $node = $this->sum();

        if ($this->peek()['type'] === 'cmp') {
            $token = $this->next();
            $node = ['op' => $token['value'], 'left' => $node, 'right' => $this->sum(), 'pos' => $token['pos']];
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private function sum(): array
    {
        $node = $this->term();

        while (in_array($this->peek()['type'], ['+', '-'], true)) {
            $op = $this->next()['type'];
            $node = ['op' => $op, 'left' => $node, 'right' => $this->term()];
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private function term(): array
    {
        $node = $this->unary();

        while (in_array($this->peek()['type'], ['*', '/'], true)) {
            $op = $this->next()['type'];
            $node = ['op' => $op, 'left' => $node, 'right' => $this->unary()];
        }

        return $node;
    }

    /**
     * @return array<string, mixed>
     */
    private function unary(): array
    {
        if ($this->peek()['type'] === '-') {
            $this->next();

            return ['neg' => $this->unary()];
        }

        return $this->primary();
    }

    /**
     * @return array<string, mixed>
     */
    private function primary(): array
    {
        $token = $this->next();

        return match ($token['type']) {
            'num' => ['num' => $token['value'], 'pos' => $token['pos']],
            'str' => ['str' => $token['value'], 'pos' => $token['pos']],
            'name' => $this->name($token),
            'var' => self::variable($token),
            '(' => $this->group(),
            default => throw FormulaException::at($token['pos'], $token['type'] === 'end'
                ? __('tables.formula.errors.incomplete')
                : __('tables.formula.errors.unexpected', ['token' => $token['value']])),
        };
    }

    /**
     * @param  array{type: string, value: string, pos: int}  $token
     * @return array<string, mixed>
     */
    private function name(array $token): array
    {
        if ($this->peek()['type'] === '(') {
            $this->next();
            $args = [];

            if ($this->peek()['type'] !== ')') {
                do {
                    $args[] = $this->expression();
                } while ($this->accept(','));
            }

            $this->expect(')');
            $call = ['call' => $token['value'], 'args' => $args, 'pos' => $token['pos']];

            if ($this->peek()['type'] !== '.') {
                return $call;
            }

            // Feld eines Parameters „Datensatz“ (B-234); einlösen kann es nur ein Lauf (App\Processes\ProcessScope).
            // Feld des eigenen Datensatzes me('tabelle').feld (B-020 Z4); erlaubt nur im Zeilenrecht (RowFilterAnalyzer).
            return match ($token['value']) {
                'param' => [...$call, 'param_path' => $this->fields()],
                'me' => [...$call, 'me_path' => $this->fields()],
                default => throw FormulaException::at($this->peek()['pos'], __('tables.formula.errors.call_field', ['function' => $token['value']])),
            };
        }

        // Pfade über mehrere Ebenen (kurs.lehrperson.benutzer, B-020 Z2a); wo sie erlaubt sind, entscheidet der Kontext.
        $path = [$token['value'], ...$this->fields()];

        if (count($path) > 1) {
            return ['path' => $path, 'pos' => $token['pos']];
        }

        return ['field' => $token['value'], 'pos' => $token['pos']];
    }

    /**
     * Feldnamen nach je einem Punkt (keine, wenn kein Punkt folgt).
     *
     * @return list<string>
     */
    private function fields(): array
    {
        $names = [];

        while ($this->accept('.')) {
            $field = $this->next();

            if ($field['type'] !== 'name') {
                throw FormulaException::at($field['pos'], __('tables.formula.errors.field_expected'));
            }

            $names[] = $field['value'];
        }

        return $names;
    }

    /**
     * @param  array{type: string, value: string, pos: int}  $token
     * @return array<string, mixed>
     */
    private static function variable(array $token): array
    {
        [$name, $field] = array_pad(explode('.', $token['value'], 2), 2, null);

        return ['var' => $name, 'var_field' => $field, 'pos' => $token['pos']];
    }

    /**
     * @return array<string, mixed>
     */
    private function group(): array
    {
        $node = $this->expression();
        $this->expect(')');

        return $node;
    }

    /**
     * @return array{type: string, value: string, pos: int}
     */
    private function peek(): array
    {
        return $this->tokens[$this->index];
    }

    /**
     * @return array{type: string, value: string, pos: int}
     */
    private function next(): array
    {
        $token = $this->tokens[$this->index];

        if ($token['type'] !== 'end') {
            $this->index++;
        }

        return $token;
    }

    /** and/or: Namen, die nur an der Stelle eines Rechenzeichens als Verknüpfung gelten. */
    private function acceptKeyword(string $keyword): bool
    {
        if ($this->peek()['type'] !== 'name' || $this->peek()['value'] !== $keyword) {
            return false;
        }

        $this->next();

        return true;
    }

    private function accept(string $type): bool
    {
        if ($this->peek()['type'] !== $type) {
            return false;
        }

        $this->next();

        return true;
    }

    private function expect(string $type): void
    {
        if (! $this->accept($type)) {
            throw FormulaException::at($this->peek()['pos'], __('tables.formula.errors.expected', ['token' => $type]));
        }
    }
}
