<?php

declare(strict_types=1);

namespace App\DynamicData\RowAccess;

use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\RowRestriction;
use Illuminate\Support\Collection;

/**
 * Wo Felder und Tabellen in Einschränkungen vorkommen (B-020 Z2a, ARCHITECTURE Nr. 37/38): als Feld, als Glied eines
 * Pfads, in master(), als Verknüpfung oder Kind-Tabelle von exists(), auch aus anderen Tabellen. Ein verwendetes Feld
 * lässt sich nicht entfernen, deaktivieren oder im Typ ändern; Umbenennen ist frei, weil der Baum IDs nennt.
 */
final class RowRestrictionUsages
{
    /** @return Collection<int, RowRestriction> Einschränkungen, die das Feld nennen */
    public function usingField(CustomField $field): Collection
    {
        return $this->all()->filter(static fn (RowRestriction $r): bool => in_array((int) $field->id, self::fieldIds($r), true))->values();
    }

    /**
     * Einschränkungen anderer Tabellen, die diese Tabelle nennen (über ihre Felder oder als Kind-Tabelle von exists()),
     * und mit $others = false auch die Einschränkungen der Tabelle selbst.
     *
     * @param  bool  $others  nur Einschränkungen anderer Tabellen (die eigenen gehen mit der Tabelle)
     * @return Collection<int, RowRestriction>
     */
    public function usingTable(CustomTable $table, bool $others = true): Collection
    {
        $fieldIds = $table->fields()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        return $this->all()
            ->filter(static function (RowRestriction $r) use ($table, $fieldIds, $others): bool {
                if ((int) $r->custom_table_id === (int) $table->id) {
                    return ! $others;
                }

                return array_intersect($fieldIds, self::fieldIds($r)) !== [] || in_array((int) $table->id, self::tableIds($r), true);
            })
            ->values();
    }

    /** Für Meldungen: „Rolle › Tabelle“. */
    public static function describe(RowRestriction $restriction): string
    {
        return $restriction->role?->name.' › '.$restriction->custom_table?->name;
    }

    /** @return Collection<int, RowRestriction> */
    private function all(): Collection
    {
        return RowRestriction::query()->with(['role', 'custom_table'])->orderBy('id')->get();
    }

    /** @return list<int> */
    private static function fieldIds(RowRestriction $restriction): array
    {
        return array_merge([], ...array_map(RowFilterTree::fieldIds(...), self::trees($restriction)));
    }

    /** @return list<int> */
    private static function tableIds(RowRestriction $restriction): array
    {
        return array_merge([], ...array_map(RowFilterTree::tableIds(...), self::trees($restriction)));
    }

    /** @return list<array<string, mixed>> */
    private static function trees(RowRestriction $restriction): array
    {
        return array_values(array_filter([$restriction->view_filter, $restriction->change_filter], 'is_array'));
    }
}
