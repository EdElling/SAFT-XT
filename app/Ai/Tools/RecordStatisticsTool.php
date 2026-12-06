<?php

declare(strict_types=1);

namespace App\Ai\Tools;

/**
 * `record_statistics`: Kennzahlen je Feld über die Datensätze einer Auswahl (Befehl `record.statistics`, Stufe 1;
 * Verteilung ab Stufe 2).
 */
final class RecordStatisticsTool extends CommandTool
{
    public function command(): string
    {
        return 'record.statistics';
    }

    public function description(): string
    {
        return 'Figures per field over the records of a table the person may see, optionally only those meeting a '
            .'selection condition ("where"; empty = all): how many records have a value ("filled"), how many '
            .'different values ("distinct"), smallest and largest value of number and date fields, and the count per '
            .'choice of a select field when allowed. Counts may be "fewer than n" and values of personal fields are '
            .'left out: say so, never guess. The condition must work in the database (no counts over child records).';
    }
}
