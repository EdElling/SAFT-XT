<?php

declare(strict_types=1);

namespace App\DynamicData\Write;

use App\Apps\AppLock;
use App\DynamicData\DeleteGuard;
use App\DynamicData\Files\RecordFiles;
use App\DynamicData\Formula\Recalculator;
use App\DynamicData\Numbering\NumberAssigner;
use App\DynamicData\RowAccess\RowWriteGuard;
use App\DynamicData\Rules\CopySource;
use App\DynamicData\Rules\SequenceSuggester;
use App\Models\DynamicRecord;
use App\Plugins\Api\Events\RecordDeleted;
use App\Plugins\Api\Events\RecordDeleting;
use App\Plugins\Api\Events\RecordEvent;
use App\Plugins\Api\Events\RecordSaved;
use App\Plugins\Api\Events\RecordSaving;
use App\Processes\ProcessWaits;
use App\Processes\Rules\RuleEngine;
use App\Processes\Rules\RuleFormat;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use LogicException;

/**
 * Die Phasen eines Schreibvorgangs – früher die Model-Hooks in DynamicRecord::booted(). Die Reihenfolge ist Teil des
 * Vertrags mit Plugins und Formeln und bleibt deshalb genau so:
 *
 * Vorher (Speichern): nur lesbar? → Ansicht (nur lesen, nicht gezeigt; B-265, Nr. 103) → Zeilenrecht am gespeicherten Stand (Ändern, B-020 Z3a) → geschützte Dokumente → Vorgaben der Datenbank bzw. „Übernehmen aus“, „Mit der
 * anlegenden Person vorbelegen“ (Benutzer-Felder) und fortlaufende Nummern → Nummernkreise (vergeben bzw. schützen) → Regeln vorher (B-142 P2.1, Nr. 78: setzen oder ablehnen) → RecordSaving (Plugins setzen Werte) → Nummernkreise
 * mit „Vergeben, wenn“ (N3; Plugins sehen diese Nummer erst in RecordSaved) → berechnete Felder → created_by/updated_by.
 * Nachher (Speichern): Zeilenrecht am neuen Stand und Ziele geänderter Verknüpfungen (Z3a) → Summen in
 * Master-Datensätzen → Datensätze, die Felder dieses Datensatzes als Haupt-Datensatz lesen (B-166) → Dateien abgleichen →
 * Regeln nachher (B-142 P2.2, Nr. 79: Befehle in dieser Transaktion) → RecordSaved.
 * Vorher (Löschen): nur lesbar? → Zeilenrecht am gespeicherten Stand (Z3a) → Löschsperre → Regeln vorher (ablehnen) →
 * RecordDeleting. Nachher: Summen → Regeln nachher → RecordDeleted → Dateien (endgültig).
 */
final class WritePhases
{
    public function __construct(
        private readonly Recalculator $recalculator,
        private readonly RecordFiles $files,
        private readonly DeleteGuard $deleteGuard,
        private readonly NumberAssigner $numbers,
        private readonly AppLock $lock,
        private readonly RowWriteGuard $rowAccess,
        private readonly RuleEngine $rules,
        private readonly ViewWriteGuard $view,
    ) {}

    public function beforeSave(DynamicRecord $record, bool $creating, WriteOptions $options): void
    {
        $this->assertWritable($record);
        // Vor allem, was SAFT selbst setzt: geprüft wird nur, was der Aufrufer aus der Ansicht gesetzt hat.
        $this->view->assert($record, $creating, $options);

        if (! $creating) {
            $this->rowAccess->assertStored($record, 'update', $options);
        }

        $definition = $record->definition();

        if ($definition !== null && $definition->files !== [] && ($table = $record->customTable()) !== null) {
            $this->files->assertDocumentsKept($record, $table, $options);
        }

        if (! $record->hasSoftDeleteColumn()) {
            // Angebundene Tabelle.
            if ($creating) {
                // Leere Werte nicht als NULL schreiben, wo die Datenbank einen Vorgabewert hat (z. B. Status „geplant“).
                foreach ($definition->databaseDefaults ?? [] as $column) {
                    if ($record->getAttribute($column) === null) {
                        unset($record[$column]);
                    }
                }

                // MySQL meldet eine UUID-Vorgabe nicht zurück: Schlüssel selbst vergeben.
                if (($definition->uuidKey ?? false) && blank($record->getKey())) {
                    $record->setAttribute($record->getKeyName(), (string) Str::uuid());
                }
            } elseif ($record->isDirty($record->compositeKey() === [] ? $record->getKeyName() : $record->compositeKey())) {
                // Schlüssel angebundener Tabellen sind fest (sonst verlören Verknüpfungen und Protokoll ihren Bezug).
                throw new LogicException("Der Schlüssel von {$record->definitionName()} ist nicht änderbar.");
            }

            $this->event(RecordSaving::class, $record, $creating, $options);

            return;
        }

        if ($creating) {
            // Vorgaben aus dem Master-Datensatz für leere Felder (Kopie, z. B. Einzelpreis ← Artikel → Preis).
            foreach ($definition->copies ?? [] as $field => $copy) {
                if ($record->getAttribute($field) === null) {
                    $record->setAttribute($field, CopySource::lookup($copy['table'], $copy['source'], $record->getAttribute($copy['relation'])));
                }
            }

            // Benutzer-Felder mit „Mit der anlegenden Person vorbelegen“ (B-020 Z1a): leer → angemeldete Person, auch bei
            // Import, Kopieren und Plugins; nach „Übernehmen aus“, damit ein Wert aus dem Master Vorrang hat.
            foreach ($definition->prefillMe ?? [] as $field) {
                if ($record->getAttribute($field) === null && auth()->id() !== null) {
                    $record->setAttribute($field, auth()->id());
                }
            }

            // Fortlaufende Felder, die leer geblieben sind (z. B. nicht im Formular): höchster Wert + 1.
            foreach ($definition->sequences ?? [] as $field => $scope) {
                if ($record->getAttribute($field) === null) {
                    $next = SequenceSuggester::nextIn($record, $field, $scope, $scope === null ? null : $record->getAttribute($scope));

                    if ($next !== null) {
                        $record->setAttribute($field, $next);
                    }
                }
            }
        }

        // Nummernkreise (B-135): Plugins und Formeln sehen die Nummer schon; eine vergebene bleibt fest.
        $numbers = ($definition->numbers ?? []) === [] ? [] : $this->numbers->apply($record, $definition->numbers, $creating, $options);

        // Regeln vor den Plugins (RULES.md §7.3): Ein Plugin sieht die gesetzten Werte und kann noch ablehnen.
        $this->rules->before($record, $creating ? RuleFormat::CREATED : RuleFormat::UPDATED, $options);

        // Plugins vor den Formeln: Werte, die ein Listener setzt, fliessen in berechnete Felder ein.
        $this->event(RecordSaving::class, $record, $creating, $options);
        $this->numbers->assertKept($record, $numbers);

        // „Vergeben, wenn“ (N3): nach den Plugins, damit die Bedingung ihre Werte sieht; vor den Formeln.
        if (($definition->numbers ?? []) !== []) {
            $this->numbers->applyConditional($record, $definition->numbers, $creating, $options);
        }

        $record->recalculate();

        if ($creating) {
            $record->setAttribute('created_by', $record->getAttribute('created_by') ?? auth()->id());
            $record->setAttribute('updated_by', auth()->id() ?? $record->getAttribute('created_by'));
        } else {
            $record->setAttribute('updated_by', auth()->id() ?? $record->getAttribute('updated_by'));
        }
    }

    public function afterSave(DynamicRecord $record, bool $creating, WriteOptions $options): void
    {
        // Vor den Summen: ein abgelehnter Stand rollt zurück, bevor Master-Datensätze nachgeführt werden.
        $this->rowAccess->assertWritten($record, $creating, $options);
        $this->propagate($record);

        // Felder des Haupt-Datensatzes (B-166): wer geänderte Felder in Formeln liest, rechnet neu.
        if (! $creating && $record->hasSoftDeleteColumn() && ($followers = $record->definition()->followers ?? []) !== []) {
            $this->recalculator->follow($record, $followers, array_keys($record->getChanges()));
        }

        // Dateifelder (B-021): neue Dateien zuordnen, ersetzte und entfernte löschen.
        if (($record->definition()->files ?? []) !== [] && ($table = $record->customTable()) !== null) {
            $this->files->sync($record, $table, $options);
        }

        // Prozesse, die auf diesen Datensatz warten (Nr. 87): markieren, nach dem Commit prüfen. Ohne Abonnement auf
        // der Tabelle keine Abfrage.
        app(ProcessWaits::class)->touched($record);

        // Regeln nachher (RULES.md §4.2): Folgeaktionen sehen den gespeicherten Datensatz; Plugins sehen die Folgen.
        $this->rules->after($record, $creating ? RuleFormat::CREATED : RuleFormat::UPDATED, $options);

        $this->event(RecordSaved::class, $record, $creating, $options);
    }

    public function beforeDelete(DynamicRecord $record, WriteOptions $options): void
    {
        $this->assertWritable($record);
        $this->rowAccess->assertStored($record, 'delete', $options);
        // Löschsperre, solange aktive Detail-Datensätze per Verknüpfung auf diesen zeigen.
        $this->deleteGuard->assertDeletable($record);
        $this->rules->before($record, RuleFormat::DELETED, $options);
        $this->event(RecordDeleting::class, $record, false, $options);
    }

    /** @param  bool  $forced  endgültig gelöscht (nicht nur in den Papierkorb) */
    public function afterDelete(DynamicRecord $record, bool $forced, WriteOptions $options): void
    {
        $this->propagate($record);
        app(ProcessWaits::class)->touched($record);

        // „gelöscht“ heisst in den Papierkorb (RULES.md §4.1); endgültiges Löschen aus dem Papierkorb löst nichts aus.
        if (! $forced) {
            $this->rules->after($record, RuleFormat::DELETED, $options);
        }

        $this->event(RecordDeleted::class, $record, false, $options);

        // Im Papierkorb bleiben die Dateien, damit Wiederherstellen sie zurückbringt; endgültig gelöscht → Dateien weg.
        if ($forced && ($record->definition()->files ?? []) !== [] && ($table = $record->customTable()) !== null) {
            $this->files->deleteForRecord($table, (string) $record->getKey());
        }
    }

    /** Externe Tabellen sind nur beschreibbar, wenn der Table-Connector es erlaubt – auch ausserhalb der Oberfläche. */
    private function assertWritable(DynamicRecord $record): void
    {
        if (! $record->isWritable()) {
            throw new LogicException("Tabelle {$record->definitionName()} ist nur lesbar.");
        }

        // Gesperrte App (B-141): während einer Sicherung nur lesbar.
        $this->lock->assertRecordWritable($record);
    }

    /** Summen & Co. in Master-Datensätzen nachführen (berechnete Felder, Table-Designer). */
    private function propagate(DynamicRecord $record): void
    {
        if ($record->hasSoftDeleteColumn() && ($dependents = $record->definition()->dependents ?? []) !== []) {
            $this->recalculator->propagate($record, $dependents);
        }
    }

    /**
     * Ereignis der Programmierschnittstelle auslösen – nur wenn ein Plugin zuhört und die Optionen es erlauben.
     *
     * @param  class-string<RecordEvent>  $event
     */
    private function event(string $event, DynamicRecord $record, bool $creating, WriteOptions $options): void
    {
        if (! $options->pluginEvents || ! WriteContext::pluginEventsEnabled() || ! Event::hasListeners($event)) {
            return;
        }

        Event::dispatch(new $event($record->definitionName(), $record, $creating));
    }
}
