<?php

declare(strict_types=1);

namespace App\Processes;

use App\Models\CustomTable;
use App\Models\User;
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

    /**
     * Mitteilung oder E-Mail, bei der Personen ohne Sicht auf den Datensatz entfielen (B-291): nur die Anzahl.
     *
     * @param  array<string, mixed>  $output
     */
    public static function withheld(array $output): ?string
    {
        $count = (int) ($output['withheld'] ?? 0);

        return $count < 1 ? null : trans_choice(($output['recipients'] ?? 0) > 0 ? 'processes.ui.steps.withheld' : 'processes.ui.steps.withheld_all', $count, ['count' => $count]);
    }

    /**
     * Mitteilung oder E-Mail ganz ohne Empfänger (B-307, Nr. 115): weggefallene Personen, leere Rolle oder leeres Feld.
     *
     * @param  array<string, mixed>  $output
     */
    public static function noRecipient(array $output): bool
    {
        return array_key_exists('recipients', $output) && (int) $output['recipients'] === 0 && (int) ($output['withheld'] ?? 0) === 0;
    }

    /**
     * Zeile eines erledigten Schritts für Menschen (`human`, B-142 P3.3, Nr. 88): wer wie entschieden hat, ohne Werte.
     *
     * @param  array<string, mixed>  $output
     */
    public static function taskOutcome(array $output): ?string
    {
        if (($output['woken'] ?? null) !== 'task' || ! in_array($output['outcome'] ?? null, ['approved', 'rejected', 'entered'], true)) {
            return null;
        }

        $user = isset($output['by']) ? User::query()->find((int) $output['by']) : null;

        return __('processes.ui.steps.task_outcome.'.$output['outcome'], ['user' => $user === null ? '–' : $user->name]);
    }
}
