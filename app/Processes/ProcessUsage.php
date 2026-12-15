<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;

/**
 * Eine Regel, ein Lauf, ein Prozess oder eine flüchtige Instanz, die eine Tabelle nutzt (B-142 P5.2, Reiter „Verwendet
 * in“): welche Versionen in welcher Rolle (ProcessUsages::CURRENT, DRAFT, OPEN, ADHOC) und welche Felder.
 */
final readonly class ProcessUsage
{
    /**
     * @param  array<string, list<int>>  $roles  Rolle => Versionen
     * @param  array<int, int>  $open  Version => offene Instanzen
     * @param  list<string>  $fields
     */
    public function __construct(
        public ?ProcessDefinition $definition,
        public ?ProcessInstance $instance,
        public array $roles = [],
        public array $open = [],
        public array $fields = [],
    ) {}

    /** @param  list<string>  $fields */
    public function with(string $role, int $version, int $open, array $fields): self
    {
        $roles = $this->roles;
        $roles[$role][] = $version;
        $counts = $this->open;

        if ($role === ProcessUsages::OPEN) {
            $counts[$version] = $open;
        }

        return new self($this->definition, $this->instance, $roles, $counts, array_values(array_unique([...$this->fields, ...$fields])));
    }

    public function displayName(): string
    {
        return $this->instance?->displayName() ?? (string) $this->definition?->displayName();
    }
}
