<?php

declare(strict_types=1);

namespace App\DynamicData\Write;

use App\DynamicData\DataView;

/**
 * Optionen eines Schreibvorgangs (RecordWriter). Unveränderlich; abgeleitete Fassungen über with*().
 *
 * - origin: wer schreibt (kommt als „via“ in die Eigenschaften des Protokolleintrags)
 * - pluginEvents: RecordSaving/RecordSaved/RecordDeleting/RecordDeleted an Plugins senden
 * - log: Einträge im Änderungsprotokoll je Datensatz (der Import schreibt stattdessen einen Sammeleintrag)
 * - expectedVersion: Stand (RecordVersion), den das Formular gelesen hat; weicht der aktuelle ab → StaleRecordException
 * - overwriting: bewusstes Überschreiben nach einer Meldung („Trotzdem speichern“), kommt ins Protokoll
 * - run: Kennung zusammengehöriger Änderungen (z. B. „work:42“ für einen Lauf), kommt als „run“ ins Protokoll
 * - reverts: Protokolleintrag, den dieser Schreibvorgang zurücknimmt (B-173, Verlauf), kommt als „reverts“ ins Protokoll
 * - rowAccess: Phase „Zeilenrecht“ prüfen (B-020 Z3a); aus für Summen im Master, die Rücknahme eines Imports und die
 *   Plugin-API nach withoutAuthorization() (withoutRowAccessCheck()). System-Herkünfte prüfen nie (checksRowAccess()).
 * - rules: Regeln der App ausführen (B-142 P2.1, Nr. 78); aus für Demo-Daten und System-Herkünfte (runsRules()), im
 *   Import auf Wunsch (P2.3) und in der Rücknahme (P2.2, PROCESSES.md Frage 27).
 * - source: Definition, deren Befehl schreibt (B-142 P2.2: Art `rule`, ID, Schlüssel, Version), kommt als „rule“ ins
 *   Protokoll („durch Regel …“).
 * - view: eingeschränkte Ansicht der Datenseite, aus der eine Person schreibt (B-265, Nr. 103): Felder, die die Ansicht
 *   nicht zeigt oder nur lesbar zeigt, darf der Aufrufer nicht setzen (ViewWriteGuard). Verschachtelte Schreibvorgänge
 *   (nested(), Befehle der Regeln) tragen sie nicht.
 */
final readonly class WriteOptions
{
    public const string UI = 'ui';

    public const string PLUGIN = 'plugin';

    public const string IMPORT = 'import';

    public const string COPY = 'copy';

    public const string DOCUMENT = 'document';

    public const string RECOMPUTE = 'recompute';

    public const string SEED = 'seed';

    /** Nachnummerieren (B-135, N2): darf eine leere Nummer eines bestehenden Datensatzes füllen. */
    public const string NUMBERING = 'numbering';

    /** Sammeländerung (B-133): gleiche Prüfungen wie beim Bearbeiten, Kennung „bulk:<uuid>“ als run. */
    public const string BULK = 'bulk';

    /** Schritt einer Instanz (B-142 P1a.2, Nr. 47): Kennung „process:<uuid>“ als run. */
    public const string PROCESS = 'process';

    /** Schritt eines Laufs aus dem Assistenten (B-051 P6a.1a): als die freigebende Person, Kennung „assistant:<uuid>“. */
    public const string ASSISTANT = 'assistant';

    /** Testdaten aus „App gestalten“ (B-241, Nr. 75): im Namen der Person, Kennung „testdata:<uuid>“ als run. */
    public const string TEST_DATA = 'test_data';

    /** Schritt einer Arbeit (WritesRecords), sofern die Art keine eigenen Optionen mitgibt. */
    public const string WORK = 'work';

    /** Aufruf ohne ausdrückliche Optionen, z. B. $record->save() in eigenem Code. */
    public const string DIRECT = 'direct';

    /** Herkünfte, die SAFTs eigene Regeln umsetzen statt im Namen einer Person zu schreiben: ohne Zeilenrecht (Nr. 39). */
    public const array SYSTEM_ORIGINS = [self::RECOMPUTE, self::SEED, self::NUMBERING];

    public function __construct(
        public string $origin = self::DIRECT,
        public bool $pluginEvents = true,
        public bool $log = true,
        public ?string $expectedVersion = null,
        public bool $overwriting = false,
        public ?string $run = null,
        public ?int $reverts = null,
        public bool $rowAccess = true,
        public bool $rules = true,
        /** @var array{id: int, key: string, version: int}|null */
        public ?array $source = null,
        public ?DataView $view = null,
    ) {}

    public static function defaults(): self
    {
        return new self;
    }

    public static function ui(): self
    {
        return new self(origin: self::UI);
    }

    public static function plugin(): self
    {
        return new self(origin: self::PLUGIN);
    }

    /** Import in eine bestehende Tabelle: Plugins prüfen mit, das Protokoll bekommt einen Sammeleintrag. */
    public static function import(): self
    {
        return new self(origin: self::IMPORT, log: false);
    }

    /** Sammeländerung (B-133) mit der Kennung des Laufs. */
    public static function bulk(string $run): self
    {
        return new self(origin: self::BULK, run: $run);
    }

    /**
     * Schritt einer Instanz mit ihrer Kennung (Nr. 47, 50). Mit deklarierter Wirkung ohne Phase „Zeilenrecht“: Die
     * Freigabe der Definition ist die Rechteprüfung (Nr. 49, PROCESSES.md Frage 28); Prüfregeln gelten weiter.
     */
    public static function process(string $run, bool $declared): self
    {
        return new self(origin: self::PROCESS, run: $run, rowAccess: ! $declared);
    }

    /**
     * Schritt eines Laufs aus dem Assistenten (Nr. 65): handelt als die Person, die freigegeben hat, mit Zeilenrecht
     * (Nr. 39, 56); im Änderungsprotokoll „via assistant“.
     */
    public static function assistant(string $run): self
    {
        return new self(origin: self::ASSISTANT, run: $run);
    }

    /** Testdaten (Nr. 75): Plugins, Protokoll und Zeilenrecht wie beim Anlegen von Hand. */
    public static function testData(string $run): self
    {
        return new self(origin: self::TEST_DATA, run: $run);
    }

    /** Feste Datensätze (Demo-Daten): keine Geschäftsregeln von Plugins, kein Protokoll. */
    public static function seed(): self
    {
        return new self(origin: self::SEED, pluginEvents: false, log: false, rules: false);
    }

    public function withOrigin(string $origin): self
    {
        return $this->copy(origin: $origin);
    }

    public function withoutLog(): self
    {
        return $this->copy(log: false);
    }

    public function withoutPluginEvents(): self
    {
        return $this->copy(pluginEvents: false);
    }

    /** @param  bool  $overwriting  die Version ist die nach einer Meldung „inzwischen geändert“ neu gelesene */
    public function expecting(?string $version, bool $overwriting = false): self
    {
        return $this->copy(expectedVersion: $version, overwriting: $overwriting);
    }

    /**
     * Für verschachtelte Schreibvorgänge ohne eigene Optionen (Summen im Master, Plugins in Ereignissen): Herkunft,
     * Ereignisse, Protokoll und Kennung gelten weiter, die erwartete Version und die Rücknahme gehören aber nur zum
     * äusseren Datensatz.
     */
    public function nested(): self
    {
        return $this->copy(expectedVersion: null, overwriting: false, reverts: null, view: null);
    }

    /**
     * Aus einer Ansicht der Datenseite (B-265, Nr. 103): Der Schreibweg lehnt Felder ab, die sie nicht oder nur lesbar
     * zeigt. Eine Ansicht ohne Einschränkung des Formulars ändert nichts.
     */
    public function inView(?DataView $view): self
    {
        return $view === null || ! $view->restricted() ? $this : $this->copy(view: $view);
    }

    /** Kennung zusammengehöriger Änderungen im Protokoll, z. B. „work:42“ (Sammeländerung „bulk:<uuid>“). */
    public function withRun(string $run): self
    {
        return $this->copy(run: $run);
    }

    /** Rücknahme eines Eintrags im Verlauf (B-173): kommt als „reverts“ (Kennung des Eintrags) ins Protokoll. */
    public function reverting(int $entry): self
    {
        return $this->copy(reverts: $entry);
    }

    /**
     * Ohne Phase „Zeilenrecht“ (B-020 Z3a): für Schreibvorgänge, die SAFTs eigene Regeln umsetzen (Summen im Master,
     * Rücknahme eines Imports) und für die Plugin-API nach withoutAuthorization().
     */
    public function withoutRowAccessCheck(): self
    {
        return $this->copy(rowAccess: false);
    }

    /** Ohne Regeln (B-142 P2.1): z. B. die Übernahme von Altdaten im Import (P2.3). */
    public function withoutRules(): self
    {
        return $this->copy(rules: false);
    }

    /**
     * Befehl einer Regel nachher (B-142 P2.2, Nr. 79): Herkunft `process` mit deklarierter Wirkung (ohne Phase
     * „Zeilenrecht“), Kennung des auslösenden Schreibvorgangs (erbt run, PROCESSES.md Frage 27) und die Regel als Quelle.
     *
     * @param  array{id: int, key: string, version: int}  $source
     */
    public static function rule(?string $run, array $source): self
    {
        return new self(origin: self::PROCESS, run: $run, rowAccess: false, source: $source);
    }

    /** Kopie mit geänderten Feldern; `false` bei expectedVersion, reverts und view heisst „unverändert“ (null ist ein Wert). */
    private function copy(
        ?string $origin = null,
        ?bool $pluginEvents = null,
        ?bool $log = null,
        string|false|null $expectedVersion = false,
        ?bool $overwriting = null,
        ?string $run = null,
        int|false|null $reverts = false,
        ?bool $rowAccess = null,
        ?bool $rules = null,
        DataView|false|null $view = false,
    ): self {
        return new self(
            $origin ?? $this->origin,
            $pluginEvents ?? $this->pluginEvents,
            $log ?? $this->log,
            $expectedVersion === false ? $this->expectedVersion : $expectedVersion,
            $overwriting ?? $this->overwriting,
            $run ?? $this->run,
            $reverts === false ? $this->reverts : $reverts,
            $rowAccess ?? $this->rowAccess,
            $rules ?? $this->rules,
            $this->source,
            $view === false ? $this->view : $view,
        );
    }

    /** Laufen Regeln? Nicht für Demo-Daten und System-Herkünfte (Summen, Neuberechnung, Nummern). */
    public function runsRules(): bool
    {
        return $this->rules && ! in_array($this->origin, self::SYSTEM_ORIGINS, true);
    }

    /** Prüft der Schreibvorgang Zeilenrechte? Nur im Namen einer Person, nicht für System-Herkünfte. */
    public function checksRowAccess(): bool
    {
        return $this->rowAccess && ! in_array($this->origin, self::SYSTEM_ORIGINS, true);
    }
}
