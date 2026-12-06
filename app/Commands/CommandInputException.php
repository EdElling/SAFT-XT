<?php

declare(strict_types=1);

namespace App\Commands;

use App\Exceptions\BusinessRuleException;

/** Eingabe eines Befehls verletzt sein Eingabeschema (Code `commands.invalid_input`). */
final class CommandInputException extends BusinessRuleException
{
    /** @param  list<string>  $errors  je Verstoss „Pfad: Grund“ */
    public function __construct(public readonly string $command, public readonly array $errors)
    {
        parent::__construct(__('commands.errors.invalid_input', ['command' => $command, 'errors' => implode('; ', $errors)]), 'commands.invalid_input');
    }
}
