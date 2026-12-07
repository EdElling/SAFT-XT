<?php

declare(strict_types=1);

namespace App\Commands;

use App\Apps\CurrentApp;
use App\DynamicData\Write\WriteOptions;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessBudget;
use Carbon\CarbonImmutable;
use Closure;

/**
 * Wer einen Befehl ausführt und woher der Aufruf kommt (ARCHITECTURE Nr. 47, 49, 56). Zwei Akteure:
 *
 * - **die Person** (ad hoc, Plugins, Assistent, persönliche Läufe als ihre Eigentümerin): ihre Tabellen- und Zeilenrechte
 * - **die deklarierte Wirkung** einer freigegebenen Definition ($effect): Befehle prüfen gegen die Deklaration, nicht
 *   gegen die Person, die startet; nur der ProcessRunner erzeugt diesen Akteur (Architekturtest)
 *
 * Dazu die Kennung `run` der Instanz, Probelauf und die Grenzen der Instanz, und für `document.generate` eine
 * Sammelstelle ($collect: Dateiname und Inhalt), die der ProcessRunner für Blöcke mit `collect` setzt (B-142 P1b.2).
 */
final readonly class CommandContext
{
    /** Herkunft: Aufruf aus einem Plugin über Saft::command(). */
    public const string ORIGIN_PLUGIN = 'plugin';

    /** Herkunft: Aufruf aus SAFT selbst (Oberfläche, Tests). */
    public const string ORIGIN_PERSON = 'person';

    /** Herkunft: Schritt einer Instanz (gespeicherte Definition). */
    public const string ORIGIN_PROCESS = 'process';

    public function __construct(
        public ?User $user,
        public ?int $appId,
        public string $origin,
        public CarbonImmutable $moment,
        public ?DeclaredEffect $effect = null,
        public ?string $run = null,
        public bool $trial = false,
        public ?ProcessBudget $budget = null,
        public ?Closure $collect = null,
    ) {}

    /** @param  Closure(string, string): void  $collect  Dateiname und Inhalt eines erzeugten Dokuments */
    public function withCollector(?Closure $collect): self
    {
        return new self($this->user, $this->appId, $this->origin, $this->moment, $this->effect, $this->run, $this->trial, $this->budget, $collect);
    }

    /** Im Namen der angemeldeten Person in ihrer aktuellen App. */
    public static function person(string $origin = self::ORIGIN_PERSON, bool $trial = false): self
    {
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;

        return new self($user, app(CurrentApp::class)->id($user), $origin, CarbonImmutable::now(), trial: $trial);
    }

    /**
     * Akteur „deklarierte Wirkung“ (Nr. 49). Nur für den ProcessRunner (Architekturtest); $user ist die Person, die
     * gestartet hat (für Protokoll und „an mich“), nicht der Massstab der Rechte.
     */
    public static function forDeclaredEffect(?User $user, int $appId, DeclaredEffect $effect, string $run, CarbonImmutable $moment, ProcessBudget $budget, bool $trial = false): self
    {
        return new self($user, $appId, self::ORIGIN_PROCESS, $moment, $effect, $run, $trial, $budget);
    }

    /**
     * Schritt eines persönlichen Laufs (Nr. 51): handelt als die Eigentümerin mit ihren Tabellen- und Zeilenrechten, mit
     * Kennung und Grenzen der Instanz.
     */
    public static function forPersonal(?User $owner, int $appId, string $run, CarbonImmutable $moment, ProcessBudget $budget): self
    {
        return new self($owner, $appId, self::ORIGIN_PROCESS, $moment, null, $run, false, $budget);
    }

    /** Handelt die deklarierte Wirkung statt der Person? */
    public function declared(): bool
    {
        return $this->effect !== null;
    }

    /** Optionen für den RecordWriter: Herkunft und Kennung; mit deklarierter Wirkung ohne Phase „Zeilenrecht“ (Nr. 39, 49). */
    public function writeOptions(): WriteOptions
    {
        if ($this->origin === self::ORIGIN_PROCESS) {
            return WriteOptions::process((string) $this->run, $this->declared());
        }

        $options = $this->origin === self::ORIGIN_PLUGIN ? WriteOptions::plugin() : WriteOptions::ui();

        return $this->run === null ? $options : $options->withRun($this->run);
    }
}
