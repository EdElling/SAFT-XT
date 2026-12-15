<?php

declare(strict_types=1);

namespace App\Filament\Support\ProcessBlocks;

use Closure;

/**
 * Welche Arten von Schritten eine Liste anbietet, und welche die Listen darin (B-142 P5.3a, Nr. 99): in den Zweigen
 * einer Bedingung bzw. bei Fristablauf (branch()), je Treffer (each()) und in einer Wiederholung (repeat()). Ohne
 * eigene Angabe gilt darin dieselbe Stelle, so verschachtelt das Formular beliebig.
 */
final class StepPlace
{
    /**
     * @param  list<string>  $types  Arten dieser Liste (BlockPart::type())
     * @param  (Closure(): self)|null  $branch
     * @param  (Closure(): self)|null  $each
     * @param  (Closure(): self)|null  $repeat
     */
    public function __construct(
        public readonly array $types,
        private readonly ?Closure $branch = null,
        private readonly ?Closure $each = null,
        private readonly ?Closure $repeat = null,
    ) {}

    public function branch(): self
    {
        return $this->branch === null ? $this : ($this->branch)();
    }

    public function each(): self
    {
        return $this->each === null ? $this : ($this->each)();
    }

    public function repeat(): self
    {
        return $this->repeat === null ? $this : ($this->repeat)();
    }

    public function has(string ...$any): bool
    {
        return array_intersect($any, $this->types) !== [];
    }
}
