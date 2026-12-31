<?php

declare(strict_types=1);

namespace App\Processes\References;

use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\Models\CustomTable;
use App\Processes\FixedRecipients;
use App\Processes\ProcessScope;
use Closure;

/**
 * Verweise, die der Prüfer meldet (B-142 P5.2, ARCHITECTURE Nr. 98, CONFIG_PERSPECTIVE §8 Nr. 3): Der ProcessValidator
 * und der RuleValidator lösen jedes Feld in seinem Zusammenhang auf; während collect() melden sie hier, was sie dabei
 * finden – Formeln und Texte über ProcessExpressions bzw. RuleExpressions, Feldnamen an ihrem Pfad. Mit einem
 * Umbenennen entstehen dabei auch die Änderungen am Dokument (ReferenceSet::apply()).
 *
 * Ausserhalb von collect() tut die Klasse nichts (die Laufzeit prüft dieselben Formeln).
 */
final class ProcessReferences
{
    /** @var list<array{set: ReferenceSet, rename: ?array{0: string, 1: string, 2: string}}> */
    private array $frames = [];

    private int $quiet = 0;

    public function __construct(private readonly Parser $parser) {}

    /**
     * $work ausführen (eine Prüfung) und die Verweise dabei sammeln.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @param  array{0: string, 1: string, 2: string}|null  $rename  Tabelle, altes Feld, neues Feld
     * @return array{0: T, 1: ReferenceSet} Ergebnis von $work und die Verweise
     */
    public function collect(Closure $work, ?array $rename = null): array
    {
        $this->frames[] = ['set' => new ReferenceSet, 'rename' => $rename];

        try {
            $result = $work();
        } finally {
            $frame = array_pop($this->frames);
        }

        return [$result, $frame['set']];
    }

    public function active(): bool
    {
        return $this->frames !== [] && $this->quiet === 0;
    }

    /**
     * Ohne Melden ausführen: Platzhalter meldet der ganze Text, nicht jeder Teil.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function quietly(Closure $work): mixed
    {
        $this->quiet++;

        try {
            return $work();
        } finally {
            $this->quiet--;
        }
    }

    /** Eine Formel bzw. ein einfacher Wert mit seiner Grundtabelle. */
    public function formula(string $formula, ?CustomTable $base, ?ProcessScope $scope = null): void
    {
        if (! $this->active() || trim($formula) === '') {
            return;
        }

        $renamed = $this->walk($formula, $base, $scope);

        if ($renamed !== null) {
            $this->set()->text($formula, $renamed);
        }
    }

    /** Ein Text mit Platzhaltern {{…}}. */
    public function text(string $text, ?CustomTable $base, ?ProcessScope $scope = null): void
    {
        if (! $this->active() || ! str_contains($text, '{{')) {
            return;
        }

        $renamed = (string) preg_replace_callback('/\{\{(\s*)(.+?)(\s*)\}\}/u', function (array $m) use ($base, $scope): string {
            $inner = $this->walk($m[2], $base, $scope);

            return '{{'.$m[1].($inner ?? $m[2]).$m[3].'}}';
        }, $text);

        $this->set()->text($text, $renamed);
    }

    /**
     * Ein Feldname im Dokument, am Pfad des Prüfers.
     *
     * @param  bool  $key  der Name ist ein Schlüssel des Objekts am Pfad (`values`, `set`), sonst der Wert am Pfad
     */
    public function name(string $path, CustomTable $table, string $field, bool $key = false): void
    {
        if (! $this->active()) {
            return;
        }

        $this->set()->add((string) $table->name, $field);
        $rename = $this->rename();

        if ($rename !== null && $rename[0] === $table->name && $rename[1] === ltrim($field, '-')) {
            $this->set()->name($path, $rename[1], $rename[2], $key);
        }
    }

    /** Eine Tabelle, die die Definition nennt (Auslöser, Ziel eines Befehls, Auswahl). */
    public function table(string $table): void
    {
        if ($this->active()) {
            $this->set()->add($table);
        }
    }

    /**
     * Ein Baustein, der Personen fest als Empfänger nennt (`to.users`, B-292, ARCHITECTURE Nr. 114).
     *
     * @param  array<string, mixed>  $block
     */
    public function people(string $path, array $block, ?CustomTable $table): void
    {
        if ($this->active() && FixedRecipients::ids((array) ($block['to'] ?? [])) !== []) {
            $this->set()->people($path, $block, $table);
        }
    }

    /** Neuer Text, wenn das Umbenennen ihn ändert, sonst null. */
    private function walk(string $formula, ?CustomTable $base, ?ProcessScope $scope): ?string
    {
        try {
            $ast = $this->parser->parse($formula);
        } catch (FormulaException) {
            return null;
        }

        $changed = false;
        $rename = $this->rename();
        $set = $this->set();

        $mapped = FormulaReferences::walk($ast, $base, $scope, static function (string $table, ?string $field) use ($set, $rename, &$changed): ?string {
            $set->add($table, $field);

            if ($rename !== null && $field !== null && $rename[0] === $table && $rename[1] === $field) {
                $changed = true;

                return $rename[2];
            }

            return null;
        });

        return $changed ? Printer::print($mapped) : null;
    }

    private function set(): ReferenceSet
    {
        return $this->frames[array_key_last($this->frames)]['set'];
    }

    /** @return array{0: string, 1: string, 2: string}|null */
    private function rename(): ?array
    {
        return $this->frames[array_key_last($this->frames)]['rename'];
    }
}
