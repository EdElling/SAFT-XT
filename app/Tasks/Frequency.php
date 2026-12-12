<?php

declare(strict_types=1);

namespace App\Tasks;

/** Intervall einer geplanten Aufgabe. */
enum Frequency: string
{
    /** Alle MINUTES Minuten: nur für System-Aufgaben (B-142 P3.1, „Prozesse fortsetzen“), nicht wählbar. */
    case EveryMinutes = 'every_minutes';

    case Hourly = 'hourly';
    case EveryHours = 'every_hours';
    case Daily = 'daily';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';

    /** Erlaubte N bei „alle N Stunden“ (Teiler von 24: jeden Tag dieselben Uhrzeiten). */
    public const array INTERVALS = [2, 3, 4, 6, 8, 12];

    /** Abstand bei „alle N Minuten“ (Teiler von 60). */
    public const int MINUTES = 5;

    public function label(): string
    {
        return __('tasks.frequency.'.$this->value, ['minutes' => self::MINUTES]);
    }

    /**
     * Wählbare Intervalle; „alle N Minuten“ nur mit $system (für eine System-Aufgabe, die es schon hat).
     *
     * @return array<string, string>
     */
    public static function options(bool $system = false): array
    {
        return collect(self::cases())
            ->filter(fn (self $f): bool => $system || $f !== self::EveryMinutes)
            ->mapWithKeys(fn (self $f): array => [$f->value => $f->label()])->all();
    }
}
