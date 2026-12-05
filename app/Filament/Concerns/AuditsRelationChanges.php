<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Für Create-/Edit-Pages: protokolliert Pivot-Änderungen (z. B. Rollen, Permissions),
 * die Filament per sync() schreibt und das Model-Audit daher nicht sieht.
 *
 * Die Page definiert auditedRelations(): ['relation' => 'titel_spalte'] (auch qualifiziert, z. B. 'menus.label'); der
 * Titel wird über das Model gelesen, damit Zugriffsmethoden greifen (z. B. der Text eines Systemmenüs aus lang/).
 */
trait AuditsRelationChanges
{
    /** @var array<string, list<string>> */
    private array $relationSnapshot = [];

    /**
     * @return array<string, string>
     */
    abstract protected function auditedRelations(): array;

    protected function beforeSave(): void
    {
        $this->relationSnapshot = $this->captureRelations($this->getRecord());
    }

    protected function afterSave(): void
    {
        $this->beforeRelationsAudited();
        $this->logRelationChanges($this->getRecord(), $this->relationSnapshot);
        $this->afterRelationsAudited();
    }

    protected function afterCreate(): void
    {
        $this->beforeRelationsAudited();
        $empty = array_fill_keys(array_keys($this->auditedRelations()), []);
        $this->logRelationChanges($this->getRecord(), $empty);
        $this->afterRelationsAudited();
    }

    /** Hook nach dem Speichern der Relationen, vor dem Protokoll, z. B. um Relationen zu bereinigen. */
    protected function beforeRelationsAudited(): void
    {
        //
    }

    /** Hook für Folgeaktionen, z. B. Cache leeren. */
    protected function afterRelationsAudited(): void
    {
        //
    }

    /**
     * @return array<string, list<string>>
     */
    private function captureRelations(Model $record): array
    {
        $snapshot = [];

        foreach ($this->auditedRelations() as $relation => $titleColumn) {
            /** @var list<string> $values */
            $attribute = Str::afterLast($titleColumn, '.');
            $values = $record->{$relation}()->get()->map(fn (Model $related): string => (string) $related->{$attribute})->values()->all();
            $snapshot[$relation] = $values;
        }

        return $snapshot;
    }

    /**
     * @param  array<string, list<string>>  $before
     */
    private function logRelationChanges(Model $record, array $before): void
    {
        if (! method_exists($record, 'logRelationChange')) {
            return;
        }

        foreach ($this->captureRelations($record) as $relation => $after) {
            $record->logRelationChange($relation, $before[$relation] ?? [], $after);
        }
    }
}
