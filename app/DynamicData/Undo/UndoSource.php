<?php

declare(strict_types=1);

namespace App\DynamicData\Undo;

use App\DynamicData\Write\WriteOptions;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Ein Kopf je Kennung, den die Arbeit „Rücknahme“ (UndoWork, ARCHITECTURE Nr. 28, 50) zurücknimmt: der Kopf einer
 * Sammeländerung (BulkUndo) oder eine Instanz eines Laufs (ProcessUndo). Die Arbeit ist gemeinsam: Prüfphase im
 * Probelauf, Schreiben in Blöcken mit Journal, Abbruch über das Journal. Die Quelle sagt, welche Datensätze betroffen
 * sind, wie jeder eingeordnet wird, wer handelt und was am Ende festgehalten wird.
 */
interface UndoSource
{
    /** Zurücknehmen: alte Werte zurück, löschen oder wiederherstellen. */
    public const string REVERT = 'revert';

    /** Steht schon wie vorher. */
    public const string ALREADY = 'already';

    /** Seither geändert: bleibt stehen und wird gemeldet. */
    public const string CHANGED = 'changed';

    /** Kein Eintrag mit der Kennung im Änderungsprotokoll. */
    public const string NOT_LOGGED = 'not_logged';

    /** Datensatz gibt es nicht mehr (endgültig gelöscht). */
    public const string GONE = 'gone';

    /** Einordnungen in der Reihenfolge der Meldungen. */
    public const array STATUSES = [self::REVERT, self::ALREADY, self::CHANGED, self::NOT_LOGGED, self::GONE];

    /** Was die Rücknahme mit einem Datensatz tut. */
    public const string UPDATE = 'update';

    public const string DELETE = 'delete';

    public const string RESTORE = 'restore';

    /**
     * Kennungen der zurückzunehmenden Änderungen im Änderungsprotokoll: eine, bei einem Prozess samt Unterprozessen eine
     * je Instanz (B-142 P3.4b).
     *
     * @return list<string>
     */
    public function runs(): array;

    /**
     * Betroffene Datensätze in der Reihenfolge der Rücknahme.
     *
     * @return list<array{table: string, id: int|string}>
     */
    public function items(): array;

    /**
     * Datensätze eines Blocks einer Tabelle laden (mit Papierkorb), mit den Leserechten des Akteurs.
     *
     * @param  list<int|string>  $ids
     * @return Collection<int|string, DynamicRecord>
     */
    public function load(CustomTable $table, array $ids): Collection;

    /**
     * Einordnung, Handlung und (bei Ändern) die alten Werte in der Form der Datenbank.
     *
     * @param  array{old: array<string, mixed>, new: array<string, mixed>, events: list<string>}|null  $logged
     * @return array{0: string, 1: string|null, 2: array<string, mixed>}
     */
    public function assess(CustomTable $table, ?DynamicRecord $record, ?array $logged): array;

    /** Darf die Person jetzt zurücknehmen? */
    public function allows(?User $user): bool;

    /** Optionen des RecordWriters für die Rücknahme (Herkunft, Kennung der Rücknahme, Akteur). */
    public function writeOptions(string $run): WriteOptions;

    /**
     * Felder, die in die Rücknahme eingehen (für Journal und Abbruch).
     *
     * @return list<string>
     */
    public function undoFields(CustomTable $table): array;

    /**
     * Ende der Rücknahme festhalten (Kopf der Rücknahme, Vermerk an der Instanz).
     *
     * @param  array<string, mixed>  $result  Zählungen, dazu `lost_fields` (Tabelle.Feld => Grund), wenn Felder nicht zurückgingen
     * @param  array<string, list<int|string>>  $reverted  zurückgenommene Schlüssel je Tabelle
     */
    public function complete(string $run, array $result, array $reverted): void;

    /** Zusätze zur Ergebnismeldung (z. B. weggefallene Felder, Mitteilungen, die bleiben). */
    public function notes(): string;

    /** Kennung der Rücknahme selbst (eigene Kennung im Protokoll). */
    public function undoRun(): string;

    /** Kurzbeschreibung für die Liste der Arbeiten. */
    public function describe(): string;
}
