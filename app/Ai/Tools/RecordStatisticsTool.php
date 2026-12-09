<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\Schema\FieldType;

/**
 * `record_statistics`: Kennzahlen je Feld über die Datensätze einer Auswahl (Befehl `record.statistics`, Stufe 1;
 * Verteilung ab Stufe 2). Die Karte zeigt der Person die Anzahl und je Zahlenfeld Summe und Durchschnitt genau (B-227),
 * auch wenn das Modell sie bei personenbezogenen Daten nicht sieht (Nr. 62).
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
            .'different values ("distinct"), smallest and largest value of number and date fields, the total ("sum") '
            .'and the average ("avg") of number fields, and the count per choice of a select field when allowed. Use '
            .'it for questions like "how much in total", "what is the sum" or "how much on average". Counts may be '
            .'"fewer than n", and values of fields (min, max, sum, avg) are left out when the data concern persons: '
            .'say so, never guess, and refer to the card. Put the card into your answer as [[card:ID]] on a line of '
            .'its own: it shows the person the exact figures and a link to these records. The condition must work in '
            .'the database (no counts over child records).';
    }

    protected function number(array $output): array
    {
        return [is_int($output['count'] ?? null) ? $output['count'] : null, true];
    }

    protected function figures(array $output): array
    {
        $table = app(CustomTableLookup::class)->byName((string) ($output['table'] ?? ''));
        $figures = [];

        foreach ((array) ($output['fields'] ?? []) as $name => $statistics) {
            $field = $table?->fields->firstWhere('name', (string) $name);

            if ($field === null || ! is_array($statistics) || ! array_key_exists('sum', $statistics)) {
                continue;
            }

            $scale = $field->valueType() === FieldType::Integer ? 0 : (int) ($field->optionsArray()['scale'] ?? 2);
            $figures[] = ['label' => __('assistant_chat.cards.sum', ['field' => $field->label]), 'value' => $statistics['sum'], 'precision' => $scale];

            if (is_int($statistics['avg'] ?? null) || is_float($statistics['avg'] ?? null)) {
                $figures[] = ['label' => __('assistant_chat.cards.avg', ['field' => $field->label]), 'value' => $statistics['avg'], 'precision' => max($scale, 2)];
            }
        }

        return $figures;
    }
}
