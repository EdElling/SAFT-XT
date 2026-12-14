<?php

declare(strict_types=1);

namespace App\Processes;

use App\Exceptions\BusinessRuleException;

/**
 * Grenzen einer Instanz (PROCESSES.md §5.3, §6.1): höchstens so viele geschriebene Datensätze, Mitteilungen und E-Mails. Der
 * Ausführer zählt je Befehl; ist eine Grenze erreicht, wirft er und die Instanz geht auf „angehalten“. null = ohne
 * Grenze. Probeläufe zählen nicht.
 */
final class ProcessBudget
{
    public const string RECORDS = 'records';

    public const string NOTIFICATIONS = 'notifications';

    /** E-Mails nach aussen (B-142 P4.1, Nr. 91): gezählt je Adresse. */
    public const string MAILS = 'mails';

    /**
     * @param  array<string, int|null>  $limits  Art => höchstens
     * @param  array<string, int>  $used  Art => bisher
     */
    public function __construct(private readonly array $limits = [], private array $used = []) {}

    /**
     * Aus den Grenzen der Definition (`limits`: max_records, max_notifications, max_mails).
     *
     * @param  array<string, mixed>  $limits
     * @param  array<string, int>  $used
     */
    public static function fromLimits(array $limits, array $used = []): self
    {
        return new self([
            self::RECORDS => isset($limits['max_records']) ? (int) $limits['max_records'] : null,
            self::NOTIFICATIONS => isset($limits['max_notifications']) ? (int) $limits['max_notifications'] : null,
            self::MAILS => isset($limits['max_mails']) ? (int) $limits['max_mails'] : null,
        ], $used);
    }

    /** @throws BusinessRuleException mit Code processes.limit_reached */
    public function charge(string $kind, int $amount = 1): void
    {
        $limit = $this->limits[$kind] ?? null;
        $used = ($this->used[$kind] ?? 0) + $amount;

        if ($limit !== null && $used > $limit) {
            throw new BusinessRuleException(__('processes.errors.limit_reached.'.$kind, ['limit' => $limit]), 'processes.limit_reached');
        }

        $this->used[$kind] = $used;
    }

    /** Wie viele noch gehen (B-142 P4.3, `import.start`); null = ohne Grenze. */
    public function remaining(string $kind): ?int
    {
        $limit = $this->limits[$kind] ?? null;

        return $limit === null ? null : max(0, $limit - ($this->used[$kind] ?? 0));
    }

    /**
     * Ist eine Grenze ausgeschöpft? Dann hielte ein Fortsetzen sofort wieder an. Eine Grenze 0 (E-Mails in Vorschlägen
     * ohne Versand, B-051 P6a.2b) ist kein Grund zum Anhalten, solange nichts versucht wurde.
     */
    public function exhausted(): bool
    {
        foreach ($this->limits as $kind => $limit) {
            if ($limit !== null && $limit > 0 && ($this->used[$kind] ?? 0) >= $limit) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, int> */
    public function used(): array
    {
        return $this->used;
    }

    /** @param  array<string, int>  $used */
    public function reset(array $used): void
    {
        $this->used = $used;
    }
}
