<?php

declare(strict_types=1);

namespace App\Models;

use App\DynamicData\Write\WriteContext;
use App\Models\Base\ProcessInstance as BaseProcessInstance;
use App\Models\Concerns\HasStableKey;
use App\Processes\HumanTasks;
use App\Processes\ProcessBudget;
use App\Processes\ProcessFormat;
use App\Processes\ProcessService;
use App\Processes\StartableDefinitions;
use App\Support\AppLocale;
use App\Support\Translations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Eine Ausführung einer Definition (ARCHITECTURE Nr. 48, 50, PROCESSES.md §7.1): Zustand, Position, Parameter,
 * Variablen, Grenzen und Zähler, die eingefrorene Trefferliste mit Version je Treffer und die in der Vorschau
 * abgewählten. Kennung `process:<uuid>` im Änderungsprotokoll. Ohne eigenes Änderungsprotokoll: Die Instanz ist selbst
 * das Protokoll (process_steps).
 */
class ProcessInstance extends BaseProcessInstance
{
    use HasStableKey;

    public const string RUNNING = 'running';

    public const string WAITING = 'waiting';

    public const string PAUSED = 'paused';

    public const string DONE = 'done';

    public const string FAILED = 'failed';

    public const string CANCELLED = 'cancelled';

    /** Über den Kopf zurückgenommen (ganz oder teilweise, Nr. 50). */
    public const string UNDONE = 'undone';

    /** Nur zur Anzeige (displayStatus()): abgelaufen, aber noch nicht abgebrochen; gespeichert wird es nie. */
    public const string EXPIRED = 'expired';

    /** Nur zur Anzeige (displayStatus(true)): angehalten, bis der Lauf neu freigegeben ist (B-225, Nr. 83). */
    public const string HELD = 'held';

    /** Nur zur Anzeige: wartet auf die Vorschau, bestätigt werden kann erst nach neuer Freigabe (B-225). */
    public const string HELD_WAITING = 'held_waiting';

    /** Nur zur Anzeige: flüchtige Instanz festgehalten, bis die Person verlängert bzw. fortführt (B-051 P6a.2a, AdHocActor). */
    public const string HELD_ADHOC = 'held_adhoc';

    /** Nur zur Anzeige: wartet an einem Wartepunkt auf Zeit (B-142 P3.1), nicht auf die Vorschau. */
    public const string WAITING_TIME = 'waiting_time';

    /** Einmalige Ausführung (Vorschlag des Assistenten oder aus dem Editor), wartet auf die Freigabe der Person (PROCESSES.md §11). */
    public const string PROPOSED = 'proposed';

    /** Vorschlag, den die Person verworfen hat. */
    public const string REJECTED = 'rejected';

    /** Vorschlag, den ein neuerer Vorschlag derselben Sitzung ersetzt hat (PROCESSES.md Frage 37). */
    public const string REPLACED = 'replaced';

    /** Zustände, in denen die Instanz noch nicht zu Ende ist. */
    public const array OPEN = [self::RUNNING, self::WAITING, self::PAUSED];

    /** Herkunft: von Hand gestartet (Startdialog, Saft-Aufruf). */
    public const string MANUAL = 'manual';

    /** Herkunft: von der Aufgabenart „Prozess starten“ (Zeitplan, B-142 P1b.1). */
    public const string SCHEDULE = 'schedule';

    /** Herkunft: Vorschlag des Assistenten, ohne Definition, handelt als die freigebende Person (Nr. 65). */
    public const string ASSISTANT = 'assistant';

    /** Nur zur Anzeige: wartet an einem Wartepunkt auf einen Datensatz (`wait when`, B-142 P3.2). */
    public const string WAITING_RECORD = 'waiting_record';

    /** Herkunft: von einer Regel gestartet (`process.start`, B-142 P3.2, Nr. 87). */
    public const string RULE = 'rule';

    /** Herkunft: beim Speichern eines Datensatzes gestartet (`trigger.on: record` mit `events`). */
    public const string RECORD = 'record';

    /** Nur zur Anzeige: wartet auf eine Aufgabe für Menschen (`human`, B-142 P3.3, Nr. 88). */
    public const string WAITING_TASK = 'waiting_task';

    /** Herkunft: von einem anderen Prozess aufgerufen (`call`, B-142 P3.4a); der Aufrufer steht in `caller_id`. */
    public const string CALL = 'call';

    /** Nur zur Anzeige: wartet auf das Ende eines Unterprozesses (`call` mit `wait`, B-142 P3.4a). */
    public const string WAITING_CALL = 'waiting_call';

    /** Nur zur Anzeige: wartet auf das Ende einer Arbeit (Export, Import, `work.start`, B-142 P4.3). */
    public const string WAITING_WORK = 'waiting_work';

    /** Herkünfte einer Instanz (Filter „Herkunft“; neue Auslöser kommen hier dazu, WORKFLOWS.md §9 Leitplanke 1). */
    public const array ORIGINS = [self::MANUAL, self::SCHEDULE, self::RECORD, self::RULE, self::CALL, self::ASSISTANT];

    /** Endet die Instanz, sind ihre offenen Aufgaben für Menschen hinfällig (B-142 P3.3), gleich auf welchem Weg. */
    protected static function booted(): void
    {
        // Eine einmalige Instanz zeigt die Liste „Läufe“ (ProcessPermissions::seesList).
        static::created(static fn () => app(StartableDefinitions::class)->flush());

        static::updated(static function (self $instance): void {
            if ($instance->wasChanged('status') && ! $instance->isOpen()) {
                app(HumanTasks::class)->closeFor($instance);

                // Ein Unterprozess ist zu Ende (B-142 P3.4a): Wartet sein Aufrufer auf ihn, läuft dieser nach dem Commit
                // weiter; ein zurückgerolltes Ende weckt niemanden.
                if ($instance->caller_id !== null) {
                    $id = (int) $instance->id;
                    WriteContext::afterCommit(static fn () => app(ProcessService::class)->calledEnded($id));
                }
            }
        });
    }

    /** Adressen der Oberfläche über die UUID (Resource mit recordRouteKeyName uuid), nicht über die fortlaufende ID. */
    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /** @return BelongsTo<User, $this> */
    public function undoneBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'undone_by');
    }

    /** Instanz eines persönlichen Laufs: handelt als dessen Eigentümerin (Nr. 51). */
    public function isPersonal(): bool
    {
        return $this->process_definition?->owner_id !== null;
    }

    /**
     * Geltung „einmalig“ (flüchtig, B-275, Nr. 117): Die eingefrorene Definition steht in der Instanz selbst, gleich ob der
     * Assistent sie vorschlug oder eine Person sie im Editor einmal ausführt. Eine Instanz, deren Definition gelöscht
     * wurde, zählt nicht dazu: Sie hat keine eigene.
     */
    public function isAdHoc(): bool
    {
        return $this->definition !== null;
    }

    /**
     * Herkunft Assistent (Nr. 65), unabhängig von der Geltung (WORKFLOWS.md Leitplanke 10): bestimmt Kennung, „via“ im
     * Änderungsprotokoll, das nötige Recht und die Texte.
     */
    public function fromAssistant(): bool
    {
        return $this->origin === self::ASSISTANT;
    }

    /** Instanz eines Prozesses (B-142 P3.1): läuft in Stücken von Wartepunkt zu Wartepunkt und verfällt nicht. */
    public function isProcess(): bool
    {
        return ($this->document()['kind'] ?? null) === ProcessFormat::PROCESS;
    }

    /** Steht an einem Wartepunkt auf Zeit (`wait until`/`for`): Zur Weckzeit läuft sie weiter. */
    public function waitsForTime(): bool
    {
        return $this->status === self::WAITING && $this->wake_at !== null;
    }

    /** Steht an einem Wartepunkt auf einen Datensatz (`wait when`); `wake_at` ist dann die Frist, falls es eine gibt. */
    public function waitsForRecord(): bool
    {
        return $this->status === self::WAITING && (((array) $this->position)['wait'] ?? null) === 'record';
    }

    /** Wartet auf eine Aufgabe für Menschen (`human`); `wake_at` ist dann die Frist, falls es eine gibt. */
    public function waitsForTask(): bool
    {
        return $this->status === self::WAITING && (((array) $this->position)['wait'] ?? null) === 'task';
    }

    /** Wartet auf das Ende eines Unterprozesses (`call` mit `wait`, B-142 P3.4a). */
    public function waitsForCall(): bool
    {
        return $this->status === self::WAITING && (((array) $this->position)['wait'] ?? null) === 'call';
    }

    /** Wartet auf das Ende einer Arbeit (Export, Import, `work.start` mit `wait`, B-142 P4.3), auch ein Lauf unter „Zuerst“. */
    public function waitsForWork(): bool
    {
        return $this->status === self::WAITING && (((array) $this->position)['wait'] ?? null) === 'work';
    }

    /** Arbeit, auf deren Ende die Instanz wartet. */
    public function waitingWork(): ?WorkItem
    {
        $id = ((array) $this->position)['work'] ?? null;

        return $this->waitsForWork() && $id !== null ? WorkItem::query()->find((int) $id) : null;
    }

    /** Steht an einem Wartepunkt eines Prozesses (Zeit, Datensatz, Aufgabe, Unterprozess, Arbeit), nicht vor der Vorschau eines Laufs. */
    public function waitsAtWaitPoint(): bool
    {
        return $this->waitsForTime() || $this->waitsForRecord() || $this->waitsForTask() || $this->waitsForCall() || $this->waitsForWork();
    }

    /** Unterprozess, auf dessen Ende die Instanz wartet. */
    public function waitingCall(): ?self
    {
        $id = ((array) $this->position)['instance'] ?? null;

        return $this->waitsForCall() && $id !== null ? self::query()->find((int) $id) : null;
    }

    /** @return BelongsTo<self, $this> Aufrufer eines Unterprozesses (B-142 P3.4a) */
    public function caller(): BelongsTo
    {
        return $this->belongsTo(self::class, 'caller_id');
    }

    /** @return HasMany<self, $this> Unterprozesse, die diese Instanz aufgerufen hat */
    public function callees(): HasMany
    {
        return $this->hasMany(self::class, 'caller_id')->orderBy('id');
    }

    /** Offene Aufgabe für Menschen, auf die die Instanz wartet. */
    public function waitingTask(): ?HumanTask
    {
        $id = ((array) $this->position)['task'] ?? null;

        return $this->waitsForTask() && $id !== null ? HumanTask::query()->find((int) $id) : null;
    }

    /** Beim Speichern bzw. aus einer Regel gestartet: Niemand hat sie wissentlich gestartet. */
    public function triggered(): bool
    {
        return in_array($this->origin, [self::RULE, self::RECORD], true);
    }

    /**
     * Tabelle des Datensatzes, an dem der Prozess hängt (`@record`).
     *
     * @return BelongsTo<CustomTable, $this>
     */
    public function recordTable(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'record_table_id');
    }

    /** Weckzeit erreicht. */
    public function wakeDue(): bool
    {
        return $this->waitsForTime() && ! $this->wake_at->isFuture();
    }

    /** Handelt als eine Person mit ihren Rechten (persönlich oder einmalig), nicht mit einer Deklaration. */
    public function actsAsPerson(): bool
    {
        return $this->isAdHoc() || $this->isPersonal();
    }

    /** @return array<string, mixed> die Definition, nach der die Instanz läuft: eigene (einmalig) oder die der Version */
    public function document(): array
    {
        return $this->definition !== null ? (array) $this->definition : ($this->process_version?->document() ?? []);
    }

    /** Name für die Anzeige: der der Definition, bei einer einmaligen Instanz der aus ihrer eigenen; ist die Definition gelöscht, kennt ihn SAFT nicht mehr. */
    public function displayName(): string
    {
        if ($this->process_definition !== null) {
            return $this->process_definition->displayName();
        }

        return $this->isAdHoc() ? self::onceName($this->document()['name'] ?? null) : (string) __('processes.ui.deleted_run');
    }

    private static function onceName(mixed $name): string
    {
        $name = is_array($name) || is_string($name) ? Translations::pick($name) : '';

        return $name !== '' ? $name : (string) __('processes.ui.once_run');
    }

    /**
     * Instanzen, deren angezeigter Name (displayName()) den Suchtext enthält (Listen „Überwachung“ und „Einmalig“). Verglichen
     * wird in PHP: Der Name steht je Sprache als JSON in der Definition bzw. in der einmaligen Instanz.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public static function whereNameContains(Builder $query, string $search): Builder
    {
        $matches = static fn (string $name): bool => mb_stripos($name, trim($search)) !== false;
        $definitions = ProcessDefinition::query()->get(['id', 'name'])->filter(static fn (ProcessDefinition $definition): bool => $matches($definition->displayName()))->modelKeys();
        $once = [];

        foreach (self::query()->whereNotNull('definition')->toBase()->select(['id', 'definition->name as name'])->cursor() as $row) {
            if ($matches(self::onceName(is_string($row->name) ? (json_decode($row->name, true) ?? $row->name) : null))) {
                $once[] = (int) $row->id;
            }
        }

        return $query->where(static fn (Builder $query): Builder => $query->whereIn($query->qualifyColumn('process_definition_id'), $definitions)
            ->orWhereIn($query->qualifyColumn('id'), $once)
            ->when($matches((string) __('processes.ui.deleted_run')), static fn (Builder $query): Builder => $query
                ->orWhere(static fn (Builder $query): Builder => $query->whereNull($query->qualifyColumn('definition'))->whereNull($query->qualifyColumn('process_definition_id')))));
    }

    /** @return BelongsTo<self, $this> erster Lauf einer Folge (Stufe B) */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> weitere Glieder einer Folge, in ihrer Reihenfolge */
    public function followers(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('id');
    }

    /** Erster Lauf der Folge (diese Instanz, wenn sie keinen Vorgänger hat). */
    public function head(): self
    {
        return $this->parent ?? $this;
    }

    /**
     * Instanzen der Folge, deren Wirkung zusammen zurückgenommen wird: der erste Lauf und die freigegebenen Glieder.
     *
     * @return list<int>
     */
    public function chainIds(): array
    {
        $head = $this->head();

        return [$head->id, ...$head->followers()->whereNotNull('approved_at')->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all()];
    }

    /** Kennung im Änderungsprotokoll: `process:<uuid>`, beim Assistenten `assistant:<uuid>` des ersten Laufs der Folge. */
    public function run(): string
    {
        return $this->fromAssistant() ? ProcessFormat::assistantRun($this->head()->uuid) : ProcessFormat::run($this->uuid);
    }

    /** Vorschlag, der noch auf die Freigabe wartet (und nicht abgelaufen ist). */
    public function isProposed(): bool
    {
        return $this->status === self::PROPOSED;
    }

    public function scheduled(): bool
    {
        return $this->origin === self::SCHEDULE;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    /**
     * Wartet bzw. ist angehalten und hat ihre Wartezeit überschritten (B-223): gilt nicht mehr als offen und wird beim
     * nächsten Anlass abgebrochen (ProcessExpiry).
     */
    public function expired(): bool
    {
        return in_array($this->status, [self::WAITING, self::PAUSED, self::PROPOSED], true) && $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Zustand für die Anzeige: Eine abgelaufene, noch nicht abgebrochene Instanz sperrt nicht mehr (B-223) und heisst
     * „Verfallen“ statt „Wartet“ bzw. „Angehalten“ (Übersicht der Läufe, Instanzen eines Laufs). Mit $hold zeigt die
     * Oberfläche eine festgehaltene Instanz (B-225) als „Angehalten: Freigabe ungültig“ bzw. „Wartet (Freigabe
     * ungültig)“; Befehle und Assistent sehen den gespeicherten Zustand.
     */
    public function displayStatus(bool $hold = false): string
    {
        return match (true) {
            $this->expired() => self::EXPIRED,
            $hold && $this->isHeld() && $this->isAdHoc() => self::HELD_ADHOC,
            $hold && $this->isHeld() => $this->status === self::WAITING ? self::HELD_WAITING : self::HELD,
            $this->waitsForRecord() => self::WAITING_RECORD,
            $this->waitsForTask() => self::WAITING_TASK,
            $this->waitsForCall() => self::WAITING_CALL,
            $this->waitsForWork() => self::WAITING_WORK,
            $this->waitsForTime() => self::WAITING_TIME,
            default => $this->status,
        };
    }

    /** Festgehalten, bis der Lauf neu freigegeben ist (B-225, ApprovalHold). */
    public function isHeld(): bool
    {
        return $this->approval_hold !== null && $this->isOpen();
    }

    /** @return array<string, string> Schlüssel => Version aus der Vorschau */
    public function hitVersions(): array
    {
        return array_map('strval', (array) ($this->hits ?? []));
    }

    /** @return list<string> */
    public function deselectedIds(): array
    {
        return array_map('strval', array_values((array) ($this->deselected ?? [])));
    }

    /** Wird der Treffer verarbeitet (nicht abgewählt)? */
    public function includes(string $id): bool
    {
        return ! in_array($id, $this->deselectedIds(), true);
    }

    /** @return array<string, int> */
    public function counter(): array
    {
        return array_map('intval', (array) ($this->counters ?? []));
    }

    /** Zähler der Wiederholungen („Schritt wiederholen“, B-142 P3.4b). */
    public const string RETRIES = 'retries';

    /** Fehlercodes, nach denen ein Wiederholen nichts ändert: Die Definition selbst beendet den Prozess so. */
    public const array FINAL_ERRORS = ['processes.failed_by_block'];

    /** Nummer des laufenden Versuchs im Protokoll (process_steps.attempt): 0, solange kein Schritt wiederholt wurde. */
    public function attempt(): int
    {
        return $this->counter()[self::RETRIES] ?? 0;
    }

    /**
     * Grund, warum sich an dieser Instanz kein Schritt wiederholen lässt, als Code; null = möglich (B-142 P3.4b,
     * ARCHITECTURE Nr. 90, PROCESSES.md §7.7). Wiederholen lässt sich ein Prozess, der an einem Fehler in einem Schritt
     * oder an einem gescheiterten Unterprozess fehlgeschlagen ist – nicht einer, den die Definition so beendet hat
     * (`fail`, Frist ohne `on_timeout`, Wiederholung ohne `on_max`), und nicht nach einer Rücknahme. Hat ein Aufrufer
     * auf diese Instanz gewartet, wird an ihm wiederholt: Er hat das Scheitern schon verarbeitet.
     */
    public function retryProblem(): ?string
    {
        if (! $this->isProcess() || $this->status !== self::FAILED || $this->undone_at !== null) {
            return 'not_failed';
        }

        $failed = ProcessStep::query()->where('process_instance_id', $this->id)->where('status', ProcessStep::FAILED)
            ->where('attempt', $this->attempt())->orderByDesc('id')->first(['error_code']);

        if ($failed === null || in_array($failed->error_code, self::FINAL_ERRORS, true)) {
            return 'final';
        }

        return $this->caller_id !== null && $this->awaitedByCaller() ? 'at_caller' : null;
    }

    /** Hat der Aufrufer auf das Ende dieser Instanz gewartet (`call` mit `wait`) bzw. wartet er noch? */
    public function awaitedByCaller(): bool
    {
        $caller = $this->caller;

        if ($caller === null) {
            return false;
        }

        if ($caller->waitsForCall() && (int) (((array) $caller->position)['instance'] ?? 0) === (int) $this->id) {
            return true;
        }

        return ProcessStep::query()->where('process_instance_id', $caller->id)
            ->where('output->woken', 'call')->where('output->instance', $this->uuid)->exists();
    }

    /**
     * Diese Instanz und alle ihre Unterprozesse über alle Ebenen (`caller_id`, mit und ohne Warten), sie selbst zuerst.
     * Die Tiefe ist durch die Starttiefe begrenzt (Nr. 87); die Schleife endet auch bei einem unerwarteten Kreis.
     *
     * @return list<int>
     */
    public function treeIds(): array
    {
        $ids = [(int) $this->id];
        $level = $ids;

        while ($level !== []) {
            $level = array_values(array_diff(
                self::query()->whereIn('caller_id', $level)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all(),
                $ids,
            ));
            $ids = [...$ids, ...$level];
        }

        return $ids;
    }

    /** Angehalten, weil eine Grenze ausgeschöpft ist: Fortsetzen hielte sofort wieder an (abbrechen, neu starten). */
    public function stoppedByLimit(): bool
    {
        $usage = array_intersect_key($this->counter(), array_flip([ProcessBudget::RECORDS, ProcessBudget::NOTIFICATIONS, ProcessBudget::MAILS]));

        return $this->status === self::PAUSED && ProcessBudget::fromLimits((array) ($this->limits ?? []), $usage)->exhausted();
    }

    /**
     * Wer die Instanz wann gestartet hat und ihr Zustand, für Hinweise an alle, die den Lauf starten dürfen (§8.4): Name,
     * Zeit und Zustand, nicht Parameter oder Treffer.
     */
    public function startedBy(): string
    {
        $text = (string) __('processes.ui.open_by', [
            'user' => $this->user->name ?? '–',
            'date' => AppLocale::dateTime($this->started_at) ?? '–',
            'status' => __('processes.status.'.$this->status),
        ]);

        return $this->expires_at === null ? $text : (string) __('processes.ui.open_by_expires', ['open' => $text, 'date' => AppLocale::dateTime($this->expires_at) ?? '–']);
    }

    /** Tabelle der Auswahl (Name), sobald select gelaufen ist. */
    public function hitTable(): ?string
    {
        $name = ((array) ($this->variables ?? []))['_table'] ?? null;

        return is_string($name) && $name !== '' ? $name : null;
    }
}
