<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\CustomTable;

/**
 * Ergebnis des ProcessValidator: Fehler und Warnungen je Pfad mit Code (maschinenlesbar für den Assistenten,
 * PROCESSES.md Frage 32) und die aus den Blöcken abgeleitete Wirkung.
 */
final class ProcessValidation
{
    /** @var list<array{path: string, code: string, message: string}> */
    public array $errors = [];

    /** @var list<array{path: string, code: string, message: string}> */
    public array $warnings = [];

    /** @var array<string, array{command: string, table: string|null}> */
    private array $derived = [];

    /**
     * Stellen des Dokuments (B-142 P5.3a, Nr. 99): je Pfad eines Blocks (`steps[1].then[0]`) die Tabelle des Treffers
     * und was dort sichtbar ist (Parameter, Variablen), wie der Prüfer es beim Eintritt in den Block sieht. Der
     * Formeleditor des Blockeditors prüft damit an der Stelle wie der Prüfer, ohne den Geltungsbereich nachzubauen.
     *
     * @var array<string, array{hit: ?CustomTable, scope: ProcessScope}>
     */
    public array $places = [];

    public function place(string $path, ?CustomTable $hit, ProcessScope $scope): void
    {
        $this->places[$path] = ['hit' => $hit, 'scope' => $scope->fork()];
    }

    public function error(string $path, string $code, string $message): void
    {
        $this->errors[] = ['path' => $path, 'code' => $code, 'message' => $message];
    }

    public function warning(string $path, string $code, string $message): void
    {
        $this->warnings[] = ['path' => $path, 'code' => $code, 'message' => $message];
    }

    public function derive(string $command, ?string $table): void
    {
        $this->derived[$command.'|'.$table] = ['command' => $command, 'table' => $table];
    }

    public function ok(): bool
    {
        return $this->errors === [];
    }

    /** Wirkung, die die Blöcke brauchen (Lesen der Auswahl als record.search). */
    public function derivedEffect(): DeclaredEffect
    {
        return DeclaredEffect::fromArray(array_values($this->derived));
    }

    /** @return array{errors: list<array{path: string, code: string, message: string}>, warnings: list<array{path: string, code: string, message: string}>, effect: list<array{command: string, table: string|null}>} */
    public function toArray(): array
    {
        return ['errors' => $this->errors, 'warnings' => $this->warnings, 'effect' => $this->derivedEffect()->toArray()];
    }
}
