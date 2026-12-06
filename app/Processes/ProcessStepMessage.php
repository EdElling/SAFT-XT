<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\CustomTable;
use Illuminate\Support\Facades\Lang;

/**
 * Meldung einer Zeile im Protokoll (process_steps) aus Code und Feld, ohne Werte (Nr. 53): Das Protokoll speichert nur
 * den Code, die Oberfläche übersetzt ihn in der Sprache der Person. Unbekannte Codes (z. B. eigene Codes aus Regeln)
 * erscheinen als allgemeiner Fehler mit Code.
 */
final class ProcessStepMessage
{
    public static function for(?string $code, ?string $field, ?CustomTable $table = null): ?string
    {
        if ($code === null || $code === '') {
            return null;
        }

        $label = $field === null ? null : ($table?->fields->firstWhere('name', $field)->label ?? $field);
        $key = 'processes.codes.'.str_replace('.', '_', $code);
        $text = Lang::has($key) ? __($key) : __('processes.codes.other', ['code' => $code]);

        return $label === null ? $text : __('processes.codes.with_field', ['message' => $text, 'field' => $label]);
    }
}
