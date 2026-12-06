<?php

declare(strict_types=1);

namespace App\Ai\Tools;

/** `record_count`: Anzahl der Datensätze einer Auswahl (Befehl `record.count`, Stufe 1); Karte Trefferliste. */
final class RecordCountTool extends CommandTool
{
    public function command(): string
    {
        return 'record.count';
    }

    public function description(): string
    {
        return 'Count the records of a table the person may see, optionally only those meeting a selection condition '
            .'("where", same language as for "validate"; empty = all). Returns the count and a card id. A count may be '
            .'"fewer than n" when the table holds personal data: say so, never guess the exact number. "count" is null '
            .'when only an upper bound ("at_most") is known. Put the card into your answer as [[card:ID]] on a line '
            .'of its own: it shows the person the exact number and a link to these records.';
    }

    protected function number(array $output): array
    {
        $exact = is_int($output['count'] ?? null);

        return [$exact ? (int) $output['count'] : (int) ($output['at_most'] ?? 0), $exact];
    }
}
