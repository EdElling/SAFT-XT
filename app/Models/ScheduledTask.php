<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Base\ScheduledTask as BaseScheduledTask;
use App\Models\Concerns\BelongsToApp;
use App\Models\Concerns\HasAuditLog;
use App\Models\Concerns\HasStableKey;
use App\Tasks\TaskRegistry;
use App\Tasks\TaskSchedule;
use App\Tasks\TaskType;
use App\Tasks\Types\AppBackupTask;
use Collator;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Throwable;

/**
 * Geplante Aufgabe: Art (TaskType) + Parameter + Zeitplan. Der nächste Termin wird beim Speichern
 * neu berechnet, sobald sich Zeitplan oder Aktivierung ändern.
 */
class ScheduledTask extends BaseScheduledTask
{
    use BelongsToApp;
    use HasAuditLog;
    use HasStableKey;

    public const string SUCCESS = 'success';

    public const string FAILED = 'failed';

    public const string SKIPPED = 'skipped';

    /** @var array<string, mixed> Wie die Vorgaben der Datenbank, damit ein neues Model sie sofort kennt. */
    protected $attributes = ['at_time' => '00:00', 'is_active' => true, 'is_system' => false, 'consecutive_failures' => 0];

    /** @var list<string> Laufzeitwerte: ändern sich bei jedem Lauf, gehören nicht ins Änderungsprotokoll. */
    protected array $auditExcept = ['next_run_at', 'last_run_at', 'last_status', 'consecutive_failures'];

    protected static function booted(): void
    {
        static::saving(function (self $task): void {
            // Aufgaben zu einer Tabelle gehören zu deren App (B-107); andere wählen die App im Formular.
            $tableId = (int) (((array) ($task->parameters ?? []))['table_id'] ?? 0);

            if (! $task->is_system && $tableId > 0 && ($appId = CustomTable::query()->whereKey($tableId)->value('app_id')) !== null) {
                $task->app_id = (int) $appId;
            }

            // „App sichern“ für eine App (B-141) gehört zu dieser App und ruht, wenn sie deaktiviert ist.
            if (! $task->is_system && $task->type === AppBackupTask::KEY) {
                $app = (int) (((array) ($task->parameters ?? []))['app'] ?? 0);
                $task->app_id = $app > 0 ? $app : null;
            }

            if ($task->isDirty(['frequency', 'interval_hours', 'at_time', 'weekday', 'is_active']) || ($task->is_active && $task->next_run_at === null)) {
                $task->next_run_at = $task->is_active ? $task->schedule()->next(now()) : null;
            }
        });
    }

    /** @return HasMany<TaskRun, $this> */
    public function runs(): HasMany
    {
        return $this->hasMany(TaskRun::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function type(): TaskType
    {
        return app(TaskRegistry::class)->get($this->type);
    }

    public function schedule(): TaskSchedule
    {
        return TaskSchedule::for($this);
    }

    /** @return array<string, mixed> */
    public function parameterValues(): array
    {
        return (array) ($this->parameters ?? []);
    }

    /** Eigener Name oder die Bezeichnung der Art. */
    public function displayName(): string
    {
        return filled($this->name) ? (string) $this->name : $this->typeLabel();
    }

    /**
     * IDs aller Aufgaben, sortiert nach dem angezeigten Namen in der aktuellen Sprache (Collator: „Ä“ wie „A“, Zahlen
     * nach Wert). In PHP, weil mitgelieferte Aufgaben keinen gespeicherten Namen haben (Bezeichnung der Art aus lang/,
     * B-199).
     *
     * @return list<int>
     */
    public static function idsSortedByName(): array
    {
        $collator = new Collator(app()->getLocale());
        $collator->setAttribute(Collator::NUMERIC_COLLATION, Collator::ON);

        return self::query()->get()
            ->sortBy([static fn (self $a, self $b): int => (int) $collator->compare($a->displayName(), $b->displayName()) ?: $a->id <=> $b->id])
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * IDs der Aufgaben, deren angezeigter Name oder Beschreibung den Suchtext enthält, ohne Gross-/Kleinschreibung.
     *
     * @return list<int>
     */
    public static function idsMatching(string $search): array
    {
        $search = trim($search);

        return self::query()->get()
            ->filter(static fn (self $task): bool => $search === ''
                || mb_stripos($task->displayName(), $search) !== false
                || mb_stripos($task->description(), $search) !== false)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function typeLabel(): string
    {
        return app(TaskRegistry::class)->has($this->type) ? app(TaskRegistry::class)->labelOf($this->type()) : $this->type;
    }

    /** Was die Aufgabe betrifft, z. B. die Tabelle; leer, wenn die Art unbekannt ist. */
    public function description(): string
    {
        try {
            return $this->type()->describe($this->parameterValues());
        } catch (Throwable) {
            return '';
        }
    }
}
