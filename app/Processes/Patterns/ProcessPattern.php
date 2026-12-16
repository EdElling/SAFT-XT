<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Ai\RecordChoices;
use App\Processes\ProcessFormat;

/**
 * Mitgeliefertes Muster (B-272 W2, ARCHITECTURE Nr. 106, WORKFLOWS.md §3.6): baut für eine Tabelle ein gewöhnliches
 * Dokument `saft-process/1` der Art `process` mit `trigger.manual`. Kein eigener Mechanismus: Die Kopie wird geprüft,
 * freigegeben und gestartet wie jeder Prozess. Texte kommen aus `lang/<sprache>/process_patterns.php` und stehen in
 * der Kopie je verfügbarer Sprache.
 */
abstract class ProcessPattern
{
    /** Parameter „Person“ für die zuständige Person. */
    public const string ASSIGNEE = 'assignee';

    /** Schlüssel des Musters (Teil des fachlichen Schlüssels der Kopie und der Spalte `pattern`). */
    abstract public function key(): string;

    /** Fassung des Musters; steigt, wenn sich das Dokument ändert (Hinweis an Kopien älterer Fassung). */
    public function version(): int
    {
        return 1;
    }

    /**
     * Wer zuständig sein kann: PatternSettings::PERSON und/oder ::ROLE; leer = niemand ausser der startenden Person.
     *
     * @return list<string>
     */
    abstract public function assignees(): array;

    /** Fragt das Einschalten nach einer Frist in Tagen (Vorgabe eines Datumsparameters)? */
    public function usesDays(): bool
    {
        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    abstract protected function params(PatternSettings $settings): array;

    /**
     * @return list<array<string, mixed>>
     */
    abstract protected function steps(PatternSettings $settings): array;

    public function name(?string $locale = null): string
    {
        return (string) __("process_patterns.{$this->key()}.name", [], $locale);
    }

    public function description(?string $locale = null): string
    {
        return (string) __("process_patterns.{$this->key()}.description", [], $locale);
    }

    /** @return array<string, string> */
    public function names(): array
    {
        return $this->each(fn (string $locale): string => $this->name($locale));
    }

    /** @return array<string, string> */
    public function descriptions(): array
    {
        return $this->each(fn (string $locale): string => $this->description($locale));
    }

    /**
     * Dokument der Kopie ohne `effect` (die Wirkung leitet ProcessPatterns aus der Prüfung ab).
     *
     * @return array<string, mixed>
     */
    public function document(PatternSettings $settings): array
    {
        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'trigger' => ['on' => ProcessFormat::ON_RECORD, 'table' => $settings->table->name, ProcessFormat::MANUAL_START => true],
            'params' => $this->params($settings),
            'effect' => [],
            'steps' => $this->steps($settings),
        ];
    }

    /**
     * Text des Musters je Sprache; `:record` wird die Bezeichnung des Datensatzes mit Platzhalter.
     *
     * @return array<string, string>
     */
    protected function text(string $key, PatternSettings $settings): array
    {
        $display = RecordChoices::displayFields($settings->table);

        return $this->each(fn (string $locale): string => (string) __("process_patterns.{$this->key()}.{$key}", ['record' => $settings->record($locale, $display)], $locale));
    }

    /** @return array<string, string> */
    protected function label(string $param): array
    {
        return $this->each(static fn (string $locale): string => (string) __("process_patterns.params.{$param}", [], $locale));
    }

    /**
     * Parameter für die zuständige Person, wenn sie beim Start gewählt wird.
     *
     * @return list<array<string, mixed>>
     */
    protected function assignee(PatternSettings $settings): array
    {
        return $settings->assignee === PatternSettings::PERSON
            ? [['name' => self::ASSIGNEE, 'type' => ProcessFormat::PERSON_PARAM, 'required' => true, 'label' => $this->label(self::ASSIGNEE)]]
            : [];
    }

    /**
     * Datum mit Vorgabe „heute plus Tage aus dem Einschalten“.
     *
     * @return array<string, mixed>
     */
    protected function date(string $name, PatternSettings $settings): array
    {
        return ['name' => $name, 'type' => 'date', 'required' => true, 'default' => "add_days(today(), {$settings->days})", 'label' => $this->label($name)];
    }

    /** @return array<string, mixed> */
    protected function note(string $name = 'note', bool $required = false): array
    {
        return array_filter(['name' => $name, 'type' => 'text', 'required' => $required ?: null, 'label' => $this->label($name)], static fn (mixed $v): bool => $v !== null);
    }

    /**
     * Mitteilung an die startende Person.
     *
     * @return array<string, mixed>
     */
    protected function tellStarter(string $id, array $title, string $text): array
    {
        return ['id' => $id, 'block' => ProcessFormat::COMMAND, 'command' => 'notify', 'to' => ['starter' => true], 'title' => $title, 'text' => $text];
    }

    /**
     * @param  callable(string): string  $text
     * @return array<string, string>
     */
    private function each(callable $text): array
    {
        $texts = [];

        foreach (PatternSettings::locales() as $locale) {
            $texts[$locale] = $text($locale);
        }

        return $texts;
    }
}
