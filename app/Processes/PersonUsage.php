<?php

declare(strict_types=1);

namespace App\Processes;

/** Eine Regel, ein Lauf oder ein Prozess, der eine Person fest als Empfänger nennt (B-292, ARCHITECTURE Nr. 114). */
final readonly class PersonUsage
{
    /** @param  list<PersonPlace>  $places */
    public function __construct(public ProcessUsage $usage, public array $places = []) {}

    /** @param  list<PersonPlace>  $places */
    public function with(string $role, int $version, int $open, array $places): self
    {
        return new self($this->usage->with($role, $version, $open, []), [...$this->places, ...$places]);
    }

    public function receives(): bool
    {
        return array_any($this->places, static fn (PersonPlace $place): bool => $place->receives);
    }

    public function sole(): bool
    {
        return array_any($this->places, static fn (PersonPlace $place): bool => $place->sole);
    }

    public function blocksSaving(): bool
    {
        return array_any($this->places, static fn (PersonPlace $place): bool => $place->blocksSaving);
    }

    /** @return list<string> Befehle ohne Doppelte */
    public function commands(): array
    {
        return array_values(array_unique(array_filter(array_map(static fn (PersonPlace $place): string => $place->command, $this->places))));
    }

    /** Nur die Stellen, die $keep behält; null, wenn keine bleibt. */
    public function only(callable $keep): ?self
    {
        $places = array_values(array_filter($this->places, $keep));

        return $places === [] ? null : new self($this->usage, $places);
    }
}
