<?php

declare(strict_types=1);

namespace App\Commands;

use App\Commands\Schema\SchemaValidator;
use App\Exceptions\BusinessRuleException;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use LogicException;

/**
 * Führt jeden Befehl aus, gleich woher der Aufruf kommt (ARCHITECTURE Nr. 47, PROCESSES.md §5.3): Eingabe gegen das
 * Eingabeschema prüfen und Vorgaben einsetzen, Rechte prüfen (im Befehl, Nr. 56), ausführen, Ausgabe gegen das
 * Ausgabeschema prüfen. Schreiben über den RecordWriter, Herkunft, Idempotenz und Grenzen kommen mit P1a.2.
 */
final class CommandExecutor
{
    public function __construct(private readonly CommandRegistry $registry, private readonly SchemaValidator $validator) {}

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidArgumentException wenn es den Befehl nicht gibt
     * @throws CommandInputException wenn die Eingabe das Schema verletzt
     * @throws AuthorizationException ohne die nötigen Rechte
     * @throws BusinessRuleException bei fachlichen Fehlern des Befehls
     */
    public function run(string $key, array $input, ?CommandContext $context = null): CommandResult
    {
        $command = $this->registry->get($key);
        $context ??= CommandContext::person();
        $schema = $command->inputSchema();
        $input = (array) $this->validator->withDefaults($schema, $input);
        $errors = $this->validator->validate($schema, $input);

        if ($errors !== []) {
            throw new CommandInputException($key, $errors);
        }

        $command->authorize($input, $context);
        $result = $command->run($input, $context);
        $errors = $this->validator->validate($command->outputSchema(), $result->output);

        if ($errors !== []) {
            throw new LogicException("Ausgabe von {$key} verletzt das Ausgabeschema: ".implode('; ', $errors));
        }

        return $result;
    }
}
