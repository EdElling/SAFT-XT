<?php

declare(strict_types=1);

namespace App\Commands\Processes;

use App\Commands\Command;
use App\Commands\CommandContext;
use App\Commands\TrialMode;
use App\Commands\UndoMode;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessInstance;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;

/**
 * Gemeinsames der Befehle über eine Instanz (`process.status`, `process.pause`; B-051 P6a.1a, PROCESSES.md §11
 * „Überwachen“ und „Eingreifen“): Eingabe ist die Kennung (UUID) der Instanz; handeln darf nur eine Person (nicht die
 * deklarierte Wirkung eines Laufs) mit dem Recht aus der ProcessInstancePolicy. Eine unbekannte und eine nicht erlaubte
 * Instanz sind derselbe Fehler, damit sich Kennungen nicht erraten lassen.
 */
abstract class InstanceCommand implements Command
{
    /** Recht der ProcessInstancePolicy, das der Befehl verlangt. */
    abstract protected function ability(): string;

    public function inputSchema(): array
    {
        return [
            'type' => 'object', 'required' => ['instance'], 'additionalProperties' => false,
            'properties' => ['instance' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64, 'description' => 'Kennung (UUID) der Instanz']],
        ];
    }

    public function trial(): TrialMode
    {
        return TrialMode::None;
    }

    public function undo(): UndoMode
    {
        return UndoMode::None;
    }

    public function authorize(array $input, CommandContext $context): void
    {
        if ($context->declared() || $context->user === null) {
            throw new AuthorizationException(__('commands.errors.not_declared', ['command' => $this->key(), 'table' => '–']));
        }

        $this->instance($input, $context);
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws BusinessRuleException
     */
    protected function instance(array $input, CommandContext $context): ProcessInstance
    {
        // Erst die Form prüfen: PostgreSQL lehnt eine ungültige UUID schon in der Abfrage ab.
        $uuid = (string) $input['instance'];
        $instance = Str::isUuid($uuid) ? ProcessInstance::query()->where('uuid', $uuid)->first() : null;

        if ($instance === null || $context->user === null || ! $context->user->can($this->ability(), $instance)) {
            throw new BusinessRuleException(__('commands.errors.unknown_instance'), 'commands.unknown_instance');
        }

        return $instance;
    }
}
