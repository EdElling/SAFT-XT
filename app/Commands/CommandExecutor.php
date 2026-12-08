<?php

declare(strict_types=1);

namespace App\Commands;

use App\Commands\Schema\SchemaValidator;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;
use LogicException;

/**
 * Führt jeden Befehl aus, gleich woher der Aufruf kommt (ARCHITECTURE Nr. 47, PROCESSES.md §5.3): Eingabe gegen das
 * Eingabeschema prüfen und Vorgaben einsetzen, Rechte prüfen (im Befehl, Nr. 56), ausführen, Ausgabe gegen das
 * Ausgabeschema prüfen.
 *
 * Probelauf ($context->trial): Befehle mit TrialMode::Real laufen in RecordWriter::trial() – wirklich geschrieben und
 * zurückgerollt, afterCommit-Wirkungen verfallen –, Befehle mit TrialMode::Describe beschreiben nur (sie lesen
 * $context->trial selbst). Grenzen zählt der Befehl über $context->budget; Idempotenz je Treffer hält der ProcessRunner
 * (process_steps).
 */
final class CommandExecutor
{
    public function __construct(
        private readonly CommandRegistry $registry,
        private readonly SchemaValidator $validator,
        private readonly RecordWriter $writer,
    ) {}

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
        $execute = static fn (): CommandResult => $command->run($input, $context);
        $result = $context->trial && ! $context->rolledBack && $command->trial() === TrialMode::Real ? $this->writer->trial($execute) : $execute();
        $errors = $this->validator->validate($command->outputSchema(), $result->output);

        if ($errors !== []) {
            throw new LogicException("Ausgabe von {$key} verletzt das Ausgabeschema: ".implode('; ', $errors));
        }

        return $result;
    }
}
