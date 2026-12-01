<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomTable;
use App\Models\DynamicRecord;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Model;

/**
 * Knöpfe je Zeile (B-020 Z3b, ROW_ACCESS.md §6): Bearbeiten, Löschen und Wiederherstellen nur bei Datensätzen, die die
 * Regel der Aktion erfüllen (RowAccess::forWrite(), *sehen* ∧ *ändern*). Eine Abfrage je Seite mit den änderbaren IDs
 * der Seite, keine je Datensatz; keine, wenn die Regel „alle“ ist oder alles Sichtbare umfasst
 * (RowAccess::changesAllVisible(): keine Rolle mit Bedingung *ändern*, jede Rolle mit *sehen* hat auch das Recht). Haben dieselben Rollen das Recht für Ändern und
 * Löschen, teilen sich beide die Abfrage (RowAccess::writeSignature()).
 *
 * Die Seite sind die Datensätze, die die Tabelle der Livewire-Komponente in diesem Request schon geladen hat; in einem
 * Request ohne geladene Liste (Aufruf einer Aktion) nur der eine Datensatz. Ob gespeichert werden darf, entscheidet
 * weiter der RecordWriter (RowWriteGuard); hier geht es nur darum, keine Knöpfe zu zeigen, die sicher scheitern. Die
 * Abfrage liest ohne den Scope (`system` in read-sites.json) und hängt die Regel selbst an.
 */
final class ChangeableRecords
{
    /** @var array<string, array<string, true>> Signatur|Schlüssel der Seite => änderbare Schlüssel */
    private array $pages = [];

    public function __construct(private readonly RowAccess $access) {}

    /**
     * @param  'update'|'delete'  $action  Wiederherstellen fragt mit `update` (Z3a-a)
     */
    public function allows(CustomTable $table, string $action, ?Model $record, mixed $livewire = null): bool
    {
        if (! $record instanceof DynamicRecord) {
            return true;
        }

        $rule = $this->access->forWrite($table, $action);

        if ($rule->isAll()) {
            return true;
        }

        // Ohne eindeutigen Schlüssel lehnt der Writer ab (Z3a-d); zusammengesetzte Schlüssel entscheidet er (Z3b-e).
        if ($rule->isNone() || ! $record->hasUniqueKey()) {
            return false;
        }

        // Die Liste zeigt nur, was die Person sieht: Umfasst die Regel der Aktion *sehen*, ist jede Zeile änderbar.
        if ($this->access->changesAllVisible($table, $action) || ! $table->hasSingleKey()) {
            return true;
        }

        $key = (string) $record->getKey();
        $keys = $this->pageKeys($livewire);

        if (! in_array($key, $keys, true)) {
            $keys = [$key];
        }

        $memo = $this->access->writeSignature($table, $action).'|'.implode(',', $keys);

        if (! isset($this->pages[$memo])) {
            $model = DynamicRecord::forTable($table);
            $query = $model->newQuery()->withoutRowAccess()->withTrashed()->whereKey($keys);
            $rule->apply($query, $model->getTable(), $model->getKeyName());
            $this->pages[$memo] = array_fill_keys(array_map(strval(...), $query->pluck($model->getQualifiedKeyName())->all()), true);
        }

        return isset($this->pages[$memo][$key]);
    }

    /**
     * Schlüssel der Datensätze, die die Tabelle der Komponente in diesem Request schon geladen hat, sortiert.
     *
     * @return list<string>
     */
    private function pageKeys(mixed $livewire): array
    {
        if (! is_object($livewire) || ! property_exists($livewire, 'cachedTableRecords')) {
            return [];
        }

        // Nur lesen, nicht laden: getTableRecords() hielte sonst eine Liste fest, die die Aktion gleich ändert.
        $records = (fn (): mixed => $this->cachedTableRecords)->call($livewire);
        $items = match (true) {
            $records instanceof Paginator, $records instanceof CursorPaginator => $records->items(),
            is_iterable($records) => $records,
            default => [],
        };
        $keys = [];

        foreach ($items as $item) {
            if ($item instanceof Model) {
                $keys[] = (string) $item->getKey();
            }
        }

        sort($keys);

        return $keys;
    }
}
