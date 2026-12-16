<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\HumanTask as BaseHumanTask;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Support\Translations;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aufgabe für Menschen (B-142 P3.3, ARCHITECTURE Nr. 88, PROCESSES.md §10): aus einem Block `human` eines Prozesses
 * (Freigeben, Eingeben; die Instanz wartet auf sie) oder aus dem Befehl `task.create` (To-do ohne Warten). Angelegt,
 * erledigt und geschlossen nur über App\Processes\HumanTasks; im Änderungsprotokoll mit der erledigenden Person.
 */
class HumanTask extends BaseHumanTask
{
    use HasAuditLog;
    use HasStableKey;

    /** Freigeben: ja oder nein, mit Kommentar. */
    public const string APPROVE = 'approve';

    /** Eingeben: Felder nach einer Beschreibung wie `params`. */
    public const string INPUT = 'input';

    /**
     * Bestätigen (B-272 W2, Nr. 106): nur „Zur Kenntnis genommen“, mit Bemerkung, ohne Ablehnen; zählt nicht als Freigabe.
     */
    public const string CONFIRM = 'confirm';

    /** To-do aus `task.create`: nur „Erledigt“, niemand wartet. */
    public const string TODO = 'todo';

    public const array KINDS = [self::APPROVE, self::INPUT, self::CONFIRM, self::TODO];

    public const string OPEN = 'open';

    public const string DONE = 'done';

    /** Frist erreicht, der Zweig `on_timeout` lief. */
    public const string EXPIRED = 'expired';

    /** Die Instanz endete, bevor jemand die Aufgabe erledigt hat. */
    public const string CANCELLED = 'cancelled';

    public const array STATUSES = [self::OPEN, self::DONE, self::EXPIRED, self::CANCELLED];

    /** Adressen der Oberfläche über die UUID, nicht über die fortlaufende ID. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isOpen(): bool
    {
        return $this->status === self::OPEN;
    }

    /** Frist vorbei, Aufgabe noch offen. */
    public function overdue(): bool
    {
        return $this->isOpen() && $this->due_at !== null && $this->due_at->isPast();
    }

    public function displayTitle(): string
    {
        return Translations::pick($this->title, '–');
    }

    public function displayText(): ?string
    {
        $text = $this->text === null ? '' : Translations::pick($this->text);

        return $text === '' ? null : $text;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::OPEN);
    }
}
