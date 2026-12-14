<?php

declare(strict_types=1);

namespace App\Processes;

/**
 * Deklarierte Wirkung einer gespeicherten Definition (ARCHITECTURE Nr. 49, PROCESSES.md §5.4, §6.1): Liste aus Befehl
 * und Tabelle, z. B. record.update auf musikschule_rechnungen. Lesen der Auswahl steht als record.search darin. Zur
 * Laufzeit prüft jeder Befehl gegen diese Liste, nicht gegen die Person, die startet.
 */
final readonly class DeclaredEffect
{
    /** Befehle, deren Ziel keine Tabelle ist (Prozess, Auswertung, Art einer Arbeit, Menüeintrag). */
    private const array NOT_TABLES = [ProcessFormat::START, ProcessFormat::REPORT_RUN, ProcessFormat::WORK_START, ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE, ProcessFormat::MENU_CREATE, ProcessFormat::MENU_UPDATE];

    /** @param  list<array{command: string, table: string|null}>  $entries */
    private function __construct(public array $entries) {}

    /** @param  iterable<mixed>  $entries  aus JSON: [{command, table?}] */
    public static function fromArray(iterable $entries): self
    {
        $normalized = [];

        foreach ($entries as $entry) {
            if (! is_array($entry) || ! is_string($entry['command'] ?? null)) {
                continue;
            }

            // `process.start` (B-142 P3.2) nennt statt einer Tabelle den Schlüssel des Prozesses (`process`), `report.run`
            // (P4.2) den Schlüssel der Auswertung (`report`), `work.start` (P4.3) die Kennung der Art (`work`);
            // `report.update`/`report.delete` den Schlüssel der Auswertung, `menu.update` den des Eintrags (P4.4).
            $target = match ($entry['command']) {
                ProcessFormat::START => $entry['process'] ?? $entry['table'] ?? null,
                ProcessFormat::REPORT_RUN, ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE => $entry['report'] ?? $entry['table'] ?? null,
                ProcessFormat::MENU_UPDATE => $entry['menu'] ?? $entry['table'] ?? null,
                ProcessFormat::WORK_START => $entry['work'] ?? $entry['table'] ?? null,
                default => $entry['table'] ?? null,
            };
            $table = is_string($target) && $target !== '' ? $target : null;
            $normalized[$entry['command'].'|'.$table] = ['command' => $entry['command'], 'table' => $table];
        }

        ksort($normalized);

        return new self(array_values($normalized));
    }

    public function covers(string $command, ?string $table): bool
    {
        foreach ($this->entries as $entry) {
            if ($entry['command'] === $command && $entry['table'] === $table) {
                return true;
            }
        }

        return false;
    }

    /** Einträge, die $other nicht deckt. */
    public function missingIn(self $other): self
    {
        return new self(array_values(array_filter($this->entries, static fn (array $e): bool => ! $other->covers($e['command'], $e['table']))));
    }

    public function isEmpty(): bool
    {
        return $this->entries === [];
    }

    public function equals(self $other): bool
    {
        return $this->entries === $other->entries;
    }

    /** @return list<string> Tabellen der Einträge */
    public function tables(): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (array $entry): ?string => in_array($entry['command'], self::NOT_TABLES, true) ? null : $entry['table'],
            $this->entries,
        ))));
    }

    /**
     * Schlüssel der Prozesse, die die Definition starten darf (`process.start`).
     *
     * @return list<string>
     */
    public function processes(): array
    {
        return array_values(array_filter(array_map(
            static fn (array $entry): ?string => $entry['command'] === ProcessFormat::START ? $entry['table'] : null,
            $this->entries,
        )));
    }

    /**
     * Schlüssel der Auswertungen, die die Definition ausführen darf (`report.run`, B-142 P4.2).
     *
     * @return list<string>
     */
    public function reports(): array
    {
        return array_values(array_filter(array_map(
            static fn (array $entry): ?string => $entry['command'] === ProcessFormat::REPORT_RUN ? $entry['table'] : null,
            $this->entries,
        )));
    }

    /**
     * Kennungen der Arten von Arbeiten, die die Definition starten darf (`work.start`, B-142 P4.3).
     *
     * @return list<string>
     */
    public function works(): array
    {
        return array_values(array_filter(array_map(
            static fn (array $entry): ?string => $entry['command'] === ProcessFormat::WORK_START ? $entry['table'] : null,
            $this->entries,
        )));
    }

    /** @return list<array{command: string, table: string|null}> */
    public function toArray(): array
    {
        return $this->entries;
    }

    /**
     * Schreibweise im Dokument: `process.start` nennt den Prozess unter `process` (B-142 P3.2), `report.run` die
     * Auswertung unter `report` (P4.2, ebenso `report.update`/`report.delete`, P4.4), `menu.update` den Eintrag unter
     * `menu`, `work.start` die Art unter `work` (P4.3), alles andere wie toArray().
     * fromArray() liest beides.
     *
     * @return list<array<string, string|null>>
     */
    public function toDocument(): array
    {
        return array_map(
            static fn (array $entry): array => match ($entry['command']) {
                ProcessFormat::START => ['command' => $entry['command'], 'process' => $entry['table']],
                ProcessFormat::REPORT_RUN, ProcessFormat::REPORT_UPDATE, ProcessFormat::REPORT_DELETE => ['command' => $entry['command'], 'report' => $entry['table']],
                ProcessFormat::MENU_UPDATE => ['command' => $entry['command'], 'menu' => $entry['table']],
                ProcessFormat::WORK_START => ['command' => $entry['command'], 'work' => $entry['table']],
                default => $entry,
            },
            $this->entries,
        );
    }
}
