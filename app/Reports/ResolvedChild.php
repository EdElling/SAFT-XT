<?php

declare(strict_types=1);

namespace App\Reports;

use App\Models\CustomField;
use App\Models\CustomTable;

/**
 * Herkunft eines Felds aus Kind-Datensätzen (B-239, ARCHITECTURE Nr. 74): Kind-Tabelle, ihr Verknüpfungsfeld zur
 * Grundtabelle und die Verknüpfungen ab der Kind-Tabelle – alles in einer eigenen Unterabfrage je Spalte, nie als Join
 * der Hauptabfrage (so vervielfachen sich keine Zeilen).
 */
final readonly class ResolvedChild
{
    /**
     * @param  string  $alias  Alias der Kind-Tabelle in der Unterabfrage
     * @param  list<array{alias: string, parent: string, relation: CustomField, table: CustomTable, key: string, display?: bool}>  $joins
     */
    public function __construct(
        public CustomTable $table,
        public CustomField $via,
        public string $alias,
        public array $joins,
    ) {}
}
