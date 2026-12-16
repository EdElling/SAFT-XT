<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Models\CustomTable;
use App\Support\AppLocale;

/**
 * Einstellungen beim Einschalten eines Musters (B-272 W2, Nr. 106): Tabelle, wer zuständig ist (Person beim Start oder
 * eine Rolle) und die Vorgabe der Frist in Tagen.
 */
final readonly class PatternSettings
{
    /** Zuständig ist eine Person, die beim Start gewählt wird (Parameter „Person“). */
    public const string PERSON = 'person';

    /** Zuständig ist eine Rolle der App, fest in der Kopie. */
    public const string ROLE = 'role';

    public const int DAYS = 5;

    public const int MAX_DAYS = 365;

    public function __construct(
        public CustomTable $table,
        public string $assignee = self::PERSON,
        public ?string $role = null,
        public int $days = self::DAYS,
    ) {}

    /**
     * Empfänger einer Aufgabe: der Parameter „Person“ bzw. die Rolle.
     *
     * @return array<string, string>
     */
    public function to(): array
    {
        return $this->assignee === self::ROLE ? ['role' => (string) $this->role] : ['user' => 'param('.ProcessPattern::ASSIGNEE.')'];
    }

    /**
     * Bezeichnung des Datensatzes in Texten je Sprache: Tabelle und erstes Text- oder Zahlenfeld als Platzhalter
     * (wie RecordChoices), z. B. „{{rechnungsnummer}} (Rechnungen)“.
     *
     * @param  list<string>  $display
     */
    public function record(string $locale, array $display): string
    {
        $label = trim((string) $this->table->getTranslation('label', $locale));
        $label = $label === '' ? $this->table->name : $label;

        return $display === [] ? $label : implode(' ', array_map(static fn (string $field): string => '{{'.$field.'}}', $display)).' ('.$label.')';
    }

    /** @return list<string> */
    public static function locales(): array
    {
        return AppLocale::available();
    }
}
