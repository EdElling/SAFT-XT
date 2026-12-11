<?php

declare(strict_types=1);

namespace App\Processes\Rules;

use App\Exceptions\BusinessRuleException;
use App\Models\DynamicRecord;
use Closure;
use Illuminate\Support\Str;

/**
 * Kette von Regeln (B-142 P2.2, RULES.md §7.2, ARCHITECTURE Nr. 79): Ein Befehl einer Regel nachher schreibt einen
 * Datensatz und löst damit wieder Regeln aus. Eine Kette beginnt mit dem Speichern eines Datensatzes, das nicht selbst
 * aus einer Regel kommt (Tiefe 0), und trägt eine Kennung für `rule_runs`.
 *
 * - **Tiefe:** Jeder Befehl einer Regel läuft eine Ebene tiefer; über `commands.rule_chain_max_depth` (5) bricht die
 *   Kette mit `rules.chain_depth` ab, und die ganze Änderung rollt zurück.
 * - **Kreis:** Dieselbe Regel läuft für denselben Datensatz je Kette nur einmal (seen()).
 *
 * Als „scoped“ gebunden; der RecordWriter setzt sie nach dem äussersten Schreibvorgang zurück.
 */
final class RuleChain
{
    private ?string $id = null;

    private int $depth = 0;

    /** Objekt des Datensatzes, mit dem die Kette begann. */
    private ?int $root = null;

    /** @var array<string, true> Regel|Tabelle|Schlüssel, die in dieser Kette schon liefen */
    private array $seen = [];

    public static function maxDepth(): int
    {
        return max(1, (int) config('commands.rule_chain_max_depth', 5));
    }

    /** Beim Ausführen von Regeln für $record: auf Tiefe 0 beginnt mit einem anderen Datensatz eine neue Kette. */
    public function begin(DynamicRecord $record): void
    {
        if ($this->depth === 0 && $this->root !== spl_object_id($record)) {
            $this->root = spl_object_id($record);
            $this->id = null;
            $this->seen = [];
        }
    }

    public function id(): string
    {
        return $this->id ??= (string) Str::uuid();
    }

    public function depth(): int
    {
        return $this->depth;
    }

    /** Lief die Regel in dieser Kette für den Datensatz schon? Sonst merken. */
    public function seen(int $definition, string $table, string $key): bool
    {
        $mark = $definition.'|'.$table.'|'.$key;

        if (isset($this->seen[$mark])) {
            return true;
        }

        $this->seen[$mark] = true;

        return false;
    }

    /**
     * Befehl einer Regel eine Ebene tiefer ausführen.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     *
     * @throws BusinessRuleException mit Code rules.chain_depth über der Höchsttiefe
     */
    public function descend(string $rule, Closure $callback): mixed
    {
        if ($this->depth >= self::maxDepth()) {
            throw new BusinessRuleException(__('rules.messages.chain_depth', ['rule' => $rule, 'max' => self::maxDepth()]), 'rules.chain_depth');
        }

        $this->depth++;

        try {
            return $callback();
        } finally {
            $this->depth--;
        }
    }

    public function reset(): void
    {
        $this->id = null;
        $this->depth = 0;
        $this->root = null;
        $this->seen = [];
    }
}
