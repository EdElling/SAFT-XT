<?php

declare(strict_types=1);

namespace App\Commands;

use InvalidArgumentException;

/** Bekannte Befehle (config/commands.php; Befehle aus Plugins über SaftPlugin::commands() ab P7). */
final class CommandRegistry
{
    /** @var array<string, Command>|null */
    private ?array $commands = null;

    /** @return array<string, Command> */
    public function all(): array
    {
        if ($this->commands === null) {
            $this->commands = [];

            foreach ((array) config('commands.commands', []) as $class) {
                $command = app($class);

                if (! $command instanceof Command) {
                    throw new InvalidArgumentException("{$class} ist kein Befehl.");
                }

                $this->commands[$command->key()] = $command;
            }
        }

        return $this->commands;
    }

    public function has(string $key): bool
    {
        return isset($this->all()[$key]);
    }

    /** @throws InvalidArgumentException wenn es den Befehl nicht gibt */
    public function get(string $key): Command
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("Unbekannter Befehl: {$key}");
    }
}
