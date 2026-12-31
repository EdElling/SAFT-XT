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
 * $rolledBack: Der Aufrufer rollt den ganzen Probelauf zurück, ein Befehl muss es nicht selbst tun (B-051 P6a.1a).
 */
final readonly class CommandContext
{
    /** Herkunft: Aufruf aus einem Plugin über Saft::command(). */
    public const string ORIGIN_PLUGIN = 'plugin';

    /** Herkunft: Aufruf aus SAFT selbst (Oberfläche, Tests). */
    public const string ORIGIN_PERSON = 'person';

    /** Herkunft: Schritt einer Instanz (gespeicherte Definition). */
    public const string ORIGIN_PROCESS = 'process';

    /** Herkunft: Schritt eines Laufs aus dem Assistenten (B-051 P6a.1a), als die freigebende Person. */
    public const string ORIGIN_ASSISTANT = 'assistant';

    /** Herkunft: Befehl einer Regel nachher (B-142 P2.2), mit deklarierter Wirkung im Schreibvorgang des Auslösers. */
    public const string ORIGIN_RULE = 'rule';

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
        public bool $rolledBack = false,
        /** @var array{id: int, key: string, version: int}|null Regel, deren Befehl läuft (ORIGIN_RULE) */
        public ?array $source = null,
        /** @var Closure(int): void|null Versand nach dem Commit gescheitert (Anzahl Adressen); setzt der ProcessRunner je Schritt */
        public ?Closure $mailFailed = null,
        /**
         * Ordner der Instanz auf der Platte „local“ (B-142 P4.2, Nr. 92): Dateien aus `report.run` liegen dort, und nur
         * daraus nehmen `file.attach` (`process_file`) und `mail` (`attach`) Dateien; ohne Instanz null.
         */
        public ?string $folder = null,
        /**
         * Person, die die Definition freigegeben hat (deklarierte Wirkung): Eigentümerin einer Auswertung, die ein
         * Strukturbefehl anlegt (B-142 P4.4, Nr. 94); sonst null.
         */
        public ?int $approver = null,
        /**
         * Datensätze, um die es in einer Mitteilung oder E-Mail geht (B-291, Nr. 113): Empfänger ohne Sicht auf einen davon
         * entfallen (RecipientSight). Setzen ProcessRunner und RuleActions; sonst leer.
         *
         * @var list<array{table: string, id: int|string}>
         */
        public array $about = [],
    ) {}

    /** @param  list<array{table: string, id: int|string}>  $about  Datensätze hinter Titel und Text */
    public function withAbout(array $about): self
    {
        return new self($this->user, $this->appId, $this->origin, $this->moment, $this->effect, $this->run, $this->trial, $this->budget, $this->collect, $this->rolledBack, $this->source, $this->mailFailed, $this->folder, $this->approver, $about);
    }

    /** Ordner der Instanz für Dateien aus Auswertungen (ProcessRunner). */
    public function withFolder(?string $folder): self
    {
        return new self($this->user, $this->appId, $this->origin, $this->moment, $this->effect, $this->run, $this->trial, $this->budget, $this->collect, $this->rolledBack, $this->source, $this->mailFailed, $folder, $this->approver, $this->about);
    }

    /** @param  Closure(string, string): void  $collect  Dateiname und Inhalt eines erzeugten Dokuments */
    public function withCollector(?Closure $collect): self
    {
        return new self($this->user, $this->appId, $this->origin, $this->moment, $this->effect, $this->run, $this->trial, $this->budget, $collect, $this->rolledBack, $this->source, $this->mailFailed, $this->folder, $this->approver, $this->about);
    }

    /**
     * Wohin ein Versand meldet, der nach dem Commit scheitert (B-142 P4.1, Nr. 91): die Protokollzeile des Schritts.
     *
     * @param  Closure(int): void  $mailFailed  Anzahl Adressen
     */
    public function withMailFailure(?Closure $mailFailed): self
    {
        return new self($this->user, $this->appId, $this->origin, $this->moment, $this->effect, $this->run, $this->trial, $this->budget, $this->collect, $this->rolledBack, $this->source, $mailFailed, $this->folder, $this->approver, $this->about);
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
    public static function forDeclaredEffect(?User $user, int $appId, DeclaredEffect $effect, string $run, CarbonImmutable $moment, ProcessBudget $budget, bool $trial = false, ?int $approver = null): self
    {
        return new self($user, $appId, self::ORIGIN_PROCESS, $moment, $effect, $run, $trial, $budget, approver: $approver);
    }

    /**
     * Akteur „deklarierte Wirkung“ einer Regel nachher (B-142 P2.2, Nr. 79). Nur für die Regeln (Architekturtest);
     * $user ist die Person, die gespeichert hat (`user()`, „an die auslösende Person“), $run die Kennung des auslösenden
     * Schreibvorgangs (geerbt, PROCESSES.md Frage 27). Ohne Grenzen: Die Kette begrenzt die Tiefe (RuleChain).
     *
     * @param  array{id: int, key: string, version: int}  $source
     */
    public static function forRule(?User $user, int $appId, DeclaredEffect $effect, ?string $run, CarbonImmutable $moment, array $source): self
    {
        return new self($user, $appId, self::ORIGIN_RULE, $moment, $effect, $run, source: $source);
    }

    /**
     * Schritt eines persönlichen Laufs (Nr. 51) oder einer einmaligen Ausführung aus dem Editor (B-275, Nr. 117): handelt
     * als die Eigentümerin bzw. freigebende Person mit ihren Tabellen- und Zeilenrechten, mit Kennung und Grenzen der
     * Instanz. $trial wie bei forAssistant(): Der Aufrufer rollt alles zurück.
     */
    public static function forPersonal(?User $owner, int $appId, string $run, CarbonImmutable $moment, ProcessBudget $budget, bool $trial = false): self
    {
        return new self($owner, $appId, self::ORIGIN_PROCESS, $moment, null, $run, $trial, $budget, rolledBack: $trial);
    }

    /**
     * Schritt eines Laufs aus dem Assistenten (Nr. 65, PROCESSES.md §11): handelt als die Person, die freigegeben hat,
     * mit ihren Tabellen- und Zeilenrechten, mit Kennung und Grenzen der Instanz. Im Probelauf ($trial) rollt der
     * Aufrufer alles zurück (ProcessTrial): Datensatz-Befehle schreiben darum ohne eigenes Zurückrollen, damit spätere
     * Schritte eines Treffers ihre Wirkung sehen; Mitteilungen und Dokumente beschreiben nur.
     */
    public static function forAssistant(?User $user, int $appId, string $run, CarbonImmutable $moment, ProcessBudget $budget, bool $trial = false): self
    {
        return new self($user, $appId, self::ORIGIN_ASSISTANT, $moment, null, $run, $trial, $budget, rolledBack: $trial);
    }

    /**
     * Handelt eine Person für sich allein (persönlicher Lauf als Eigentümerin oder Lauf aus dem Assistenten, Nr. 51)? Dann
     * nur persönliche Objekte, keine Strukturänderungen für alle (B-142 P4.4).
     */
    public function personal(): bool
    {
        return $this->effect === null && in_array($this->origin, [self::ORIGIN_PROCESS, self::ORIGIN_ASSISTANT], true);
    }

    /**
     * Aufruf aus einem Plugin oder aus SAFT selbst statt aus einer Regel, einem Lauf oder einem Prozess? Dort bleibt ein
     * Befehl ohne Empfänger ein Fehler; in Abläufen hielte er das Speichern oder die Instanz auf (B-307, Nr. 115).
     */
    public function direct(): bool
    {
        return in_array($this->origin, [self::ORIGIN_PLUGIN, self::ORIGIN_PERSON], true);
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

        if ($this->origin === self::ORIGIN_RULE) {
            return WriteOptions::rule($this->run, (array) $this->source);
        }

        if ($this->origin === self::ORIGIN_ASSISTANT) {
            return WriteOptions::assistant((string) $this->run);
        }

        $options = $this->origin === self::ORIGIN_PLUGIN ? WriteOptions::plugin() : WriteOptions::ui();

        return $this->run === null ? $options : $options->withRun($this->run);
    }
}
