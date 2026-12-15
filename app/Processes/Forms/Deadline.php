<?php

declare(strict_types=1);

namespace App\Processes\Forms;

use App\Processes\ProcessFormat;

/**
 * Frist (`timeout`) und Dauer (`for`) im Formular (B-142 P5.3a): eine Dauer `{ "days": 3 }` als Anzahl und Einheit, ein
 * Zeitpunkt als Formel. Im Zustand unter einem Präfix: `<p>_mode` (leer, `for`, `until`), `<p>_amount`, `<p>_unit`,
 * `<p>_until`.
 */
final class Deadline
{
    public const string DURATION = 'for';

    public const string MOMENT = 'until';

    /**
     * @return array<string, mixed>|null null, wenn die Angabe weder Dauer noch Formel ist
     */
    public static function state(string $prefix, mixed $value): ?array
    {
        $state = [$prefix.'_mode' => '', $prefix.'_amount' => null, $prefix.'_unit' => 'days', $prefix.'_until' => ''];

        if ($value === null) {
            return $state;
        }

        if (is_string($value)) {
            return [...$state, $prefix.'_mode' => self::MOMENT, $prefix.'_until' => $value];
        }

        $unit = is_array($value) && count($value) === 1 ? array_key_first($value) : null;

        if (! is_string($unit) || ! isset(ProcessFormat::WAIT_UNITS[$unit]) || ! is_int($value[$unit])) {
            return null;
        }

        return [...$state, $prefix.'_mode' => self::DURATION, $prefix.'_amount' => $value[$unit], $prefix.'_unit' => $unit];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return string|array<string, int>|null
     */
    public static function value(string $prefix, array $state): string|array|null
    {
        return match ($state[$prefix.'_mode'] ?? '') {
            self::MOMENT => trim((string) ($state[$prefix.'_until'] ?? '')),
            self::DURATION => self::duration($state[$prefix.'_amount'] ?? null, $state[$prefix.'_unit'] ?? null),
            default => null,
        };
    }

    /** @return array<string, int> */
    public static function duration(mixed $amount, mixed $unit): array
    {
        return [is_string($unit) && isset(ProcessFormat::WAIT_UNITS[$unit]) ? $unit : 'days' => is_numeric($amount) ? (int) $amount : 0];
    }
}
