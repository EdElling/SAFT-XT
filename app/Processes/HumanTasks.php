<?php

declare(strict_types=1);

namespace App\Processes;

use App\Ai\RecordChoices;
use App\Apps\AppLock;
use App\Apps\AppPermissions;
use App\Apps\CurrentApp;
use App\Commands\FieldRuleException;
use App\DynamicData\Write\WriteContext;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Models\CustomTable;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Support\AppLocale;
use App\Support\Bell;
use App\Support\Translations;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

/**
 * Aufgaben für Menschen (B-142 P3.3, ARCHITECTURE Nr. 88, PROCESSES.md §10): der einzige Weg, eine HumanTask anzulegen,
 * zu erledigen und zu schliessen.
 *
 * - **Zuweisung:** an eine Rolle der App (gilt für alle, die sie haben, auch für spätere) und bzw. oder an Personen
 *   (beim Anlegen aufgelöst). Findet sich niemand, entsteht sie trotzdem, und die Verwaltung der Prozesse erfährt es
 *   (B-307, Nr. 115); nur ein direkter Aufruf des Befehls scheitert mit `tasks.no_assignee`.
 * - **Sichtbar und erledigbar** für aktive Mitglieder der App, denen sie zugewiesen ist, und für die Verwaltung der
 *   Prozesse der App; hängt sie an einem Datensatz, nur mit Leserecht darauf (Tabelle und Zeilenrecht). Wer zuerst
 *   erledigt, erledigt für alle.
 * - **Erledigen** eines Schritts `human` weckt die Instanz; das nächste Stück läuft mit der deklarierten Wirkung und der
 *   erledigenden Person als `causer` (Nr. 88, Frage 34). Hält die Freigabe die Instanz fest oder ist die App gesperrt,
 *   läuft sie weiter, sobald das vorbei ist.
 * - **Glocke:** neue Aufgabe und Erinnerung an die Zugewiesenen; mit Datensatz ohne dessen Werte im Text.
 */
final class HumanTasks
{
    /** @var array<int, list<int>> Person => sichtbare offene Aufgaben (je Request) */
    private array $visible = [];

    public function __construct(private readonly RecordChoices $choices, private readonly RecipientSight $sight) {}

    /**
     * Ziel `to` (wie bei `notify`: `starter`, `role`, `user` als schon gerechneter Schlüssel) zu Rolle und Personen
     * auflösen. Nur aktive Personen.
     *
     * @param  array{starter?: bool, role?: string, users?: list<int>}  $to
     * @return array{0: int|null, 1: list<int>} Rolle, Personen
     *
     * @throws BusinessRuleException mit Code commands.unknown_role
     */
    public function resolve(array $to, ?int $appId, ?int $starterId): array
    {
        $roleId = null;

        if (isset($to['role'])) {
            $role = Role::query()->where('name', $to['role'])->where(static fn ($q) => $q->where('app_id', $appId)->orWhereNull('app_id'))->first()
                ?? throw new BusinessRuleException(__('commands.errors.unknown_role', ['role' => $to['role']]), 'commands.unknown_role');
            $roleId = (int) $role->id;
        }

        $ids = array_map('intval', (array) ($to['users'] ?? []));

        if (($to['starter'] ?? false) && $starterId !== null) {
            $ids[] = $starterId;
        }

        $users = $ids === [] ? [] : User::query()->whereIn('id', array_unique($ids))->where('is_active', true)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        return [$roleId, array_values($users)];
    }

    /**
     * Aufgabe anlegen und die Zugewiesenen benachrichtigen (nach dem Commit des Schreibvorgangs, falls einer läuft).
     *
     * @param  array<string, mixed>  $attributes  Spalten von human_tasks ohne Zustand
     * @param  list<int>  $userIds
     *
     * @throws BusinessRuleException mit Code tasks.no_assignee, wenn $assigneeRequired und niemand sie erledigen könnte
     */
    public function open(array $attributes, ?int $roleId, array $userIds, bool $assigneeRequired = false): HumanTask
    {
        $recipients = $this->recipients($roleId, $userIds, isset($attributes['app_id']) ? (int) $attributes['app_id'] : null);

        if ($recipients === [] && $assigneeRequired) {
            throw new BusinessRuleException(__('human_tasks.errors.no_assignee', ['title' => Translations::pick(is_array($attributes['title'] ?? null) ? $attributes['title'] : null, '–')]), 'tasks.no_assignee');
        }

        $task = HumanTask::query()->create([...$attributes, 'role_id' => $roleId, 'status' => HumanTask::OPEN]);
        $task->users()->sync($userIds);
        $this->forget();

        // Glocke nur für Zugewiesene mit Sicht auf den Datensatz (B-291); sieht ihn niemand oder ist niemand da (B-307),
        // erfährt es die Verwaltung.
        $seeing = $this->seeing($recipients, $task);
        $kind = match (true) {
            $recipients === [] => 'unassigned',
            $seeing === [] => 'unseen',
            default => 'new',
        };
        $notified = $seeing === [] ? $this->managers($task->app_id) : $seeing;

        WriteContext::afterCommit(static function () use ($task, $notified, $kind): void {
            foreach ($notified as $user) {
                self::bell($user, $task, $kind);
            }
        });

        return $task;
    }

    /**
     * Aufgabe erledigen. Freigeben: `approved` und `comment`; Eingeben: Felder nach der Beschreibung (geprüft wie die
     * Parameter eines Startdialogs); To-do: nichts.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException|BusinessRuleException|FieldRuleException
     */
    public function complete(HumanTask $task, User $user, array $data): HumanTask
    {
        if (! $task->isOpen()) {
            throw new BusinessRuleException(__('human_tasks.errors.not_open'), 'tasks.not_open');
        }

        if (! $this->canComplete($user, $task)) {
            throw new AuthorizationException(__('human_tasks.errors.not_allowed'));
        }

        app(AppLock::class)->assertUnlocked($task->app_id);
        $result = $this->result($task, $data);

        $done = DB::transaction(static function () use ($task, $user, $result): bool {
            $fresh = HumanTask::query()->whereKey($task->id)->lockForUpdate()->first();

            if ($fresh === null || ! $fresh->isOpen()) {
                return false;
            }

            $fresh->update(['status' => HumanTask::DONE, 'result' => $result, 'completed_by' => $user->id, 'completed_at' => now()]);

            return true;
        });

        if (! $done) {
            throw new BusinessRuleException(__('human_tasks.errors.not_open'), 'tasks.not_open');
        }

        $task->refresh();
        $this->forget();
        $instance = $task->process_instance;

        if ($instance !== null) {
            app(ProcessService::class)->continueAfterTask($instance, $task, $user);
        }

        return $task;
    }

    /** Offene Aufgaben einer Instanz schliessen, die nicht mehr wartet (beendet, abgebrochen, fehlgeschlagen). */
    public function closeFor(ProcessInstance $instance): void
    {
        HumanTask::query()->where('process_instance_id', $instance->id)->open()->update(['status' => HumanTask::CANCELLED, 'updated_at' => now()]);
    }

    /** Frist erreicht, der Zweig `on_timeout` läuft: Die Aufgabe ist „abgelaufen“. */
    public function expire(HumanTask $task): void
    {
        $task->update(['status' => HumanTask::EXPIRED]);
    }

    /**
     * Frist erreicht ohne `on_timeout`: einmal erinnern (Zugewiesene und Verwaltung der App); die Aufgabe bleibt offen.
     */
    public function remind(HumanTask $task): void
    {
        if ($task->reminded_at !== null || ! $task->isOpen()) {
            return;
        }

        $task->update(['reminded_at' => now()]);
        $assigned = $this->recipients($task->role_id, $task->users()->pluck('users.id')->map(static fn (mixed $id): int => (int) $id)->all(), $task->app_id);
        $recipients = collect([...$this->seeing($assigned, $task), ...$this->managers($task->app_id)]);

        WriteContext::afterCommit(static function () use ($task, $recipients): void {
            foreach ($recipients->unique('id') as $user) {
                self::bell($user, $task, 'reminder');
            }
        });
    }

    /**
     * To-dos aus `task.create` mit erreichter Frist (B-142 P3.3, Nr. 88): einmal erinnern, sie bleiben offen. Aufgaben
     * eines Blocks `human` erinnert der Prozess selbst über seine Weckzeit. Läuft mit „Prozesse fortsetzen“.
     *
     * @return int Zahl der Erinnerungen
     */
    public function remindDue(): int
    {
        $due = HumanTask::query()->open()->whereNull('process_instance_id')->whereNull('reminded_at')
            ->whereNotNull('due_at')->where('due_at', '<=', now())->orderBy('due_at')->orderBy('id')->limit(100)->get();

        foreach ($due as $task) {
            $this->remind($task);
        }

        return $due->count();
    }

    /**
     * Aufgaben, die die Person in „Meine Aufgaben“ sieht: offene, die ihr (bzw. ihrer Rolle) zugewiesen sind oder die
     * sie als Verwaltung erledigen darf und deren Datensatz sie lesen kann; dazu alle, die sie selbst erledigt hat.
     *
     * @return Builder<HumanTask>
     */
    public function visibleQuery(User $user): Builder
    {
        $open = $this->visibleOpenIds($user);

        return HumanTask::query()->where(static fn (Builder $query): Builder => $query->whereIn('id', $open === [] ? [0] : $open)
            ->orWhere('completed_by', $user->id));
    }

    /**
     * Schlüssel der offenen Aufgaben, die die Person erledigen darf (je Request einmal gerechnet).
     *
     * @return list<int>
     */
    public function visibleOpenIds(User $user): array
    {
        return $this->visible[$user->id] ??= HumanTask::query()->open()
            ->tap(fn (Builder $query) => $this->assigned($query, $user))
            ->orderBy('id')->get()
            ->filter(fn (HumanTask $task): bool => $this->readsRecord($task))
            ->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
    }

    public function canSee(User $user, HumanTask $task): bool
    {
        return $task->completed_by === $user->id || $this->assignedTo($user, $task) && $this->readsRecord($task);
    }

    public function canComplete(User $user, HumanTask $task): bool
    {
        return $task->isOpen() && $this->assignedTo($user, $task) && $this->readsRecord($task);
    }

    /** Bezeichnung des Datensatzes („Rechnungen: R-2026-014“), null ohne Datensatz bzw. ohne Leserecht. */
    public function recordLabel(HumanTask $task): ?string
    {
        $table = $task->record_table;

        if ($task->record_key === null || $table === null) {
            return null;
        }

        $label = $this->choices->labelOf((string) $table->name, $task->record_key);

        return $label === null ? null : $table->label.': '.$label;
    }

    /**
     * Ergebnis einer erledigten Aufgabe als Variable eines Prozesses (`as`): Freigeben → approved, comment; Eingeben →
     * die Felder.
     *
     * @return array<string, mixed>
     */
    public static function variable(HumanTask $task): array
    {
        return (array) ($task->result ?? []);
    }

    /** Nach dem Erledigen: Sichtbarkeit neu rechnen. */
    public function forget(): void
    {
        $this->visible = [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws FieldRuleException
     */
    private function result(HumanTask $task, array $data): array
    {
        return match ($task->kind) {
            HumanTask::APPROVE => [
                'approved' => (bool) ($data['approved'] ?? false),
                'comment' => mb_substr(trim((string) ($data['comment'] ?? '')), 0, 2000),
            ],
            HumanTask::CONFIRM => ['comment' => mb_substr(trim((string) ($data['comment'] ?? '')), 0, 2000)],
            HumanTask::INPUT => app(ProcessService::class)->params(
                array_values(array_filter((array) ($task->fields ?? []), 'is_array')),
                $data,
                CarbonImmutable::now(),
                $task->app_id,
                $task->record_table_id === null ? null : CustomTable::query()->find($task->record_table_id),
                $task->record_key === null ? [] : [$task->record_key],
            ),
            default => [],
        };
    }

    /** Ist die Aufgabe der Person zugewiesen (Person, Rolle) oder verwaltet sie die Prozesse der App? Und ist sie Mitglied? */
    private function assignedTo(User $user, HumanTask $task): bool
    {
        if (! $user->is_active || ! $this->member($user, $task->app_id)) {
            return false;
        }

        if (ProcessPermissions::canManage($user, $task->app_id)) {
            return true;
        }

        return ($task->role_id !== null && $user->roles->contains('id', $task->role_id))
            || $task->users()->where('users.id', $user->id)->exists();
    }

    /** @param  Builder<HumanTask>  $query */
    private function assigned(Builder $query, User $user): void
    {
        $apps = app(CurrentApp::class)->accessible($user)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $managed = AppPermissions::appIds($user, ProcessPermissions::MANAGE);
        $roles = $user->roles->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $query->where(static fn (Builder $query): Builder => $query->whereIn('app_id', $apps === [] ? [0] : $apps)->orWhereNull('app_id'))
            ->where(static fn (Builder $query): Builder => $query
                ->whereIn('app_id', $managed === [] ? [0] : $managed)
                ->orWhereIn('role_id', $roles === [] ? [0] : $roles)
                ->orWhereHas('users', static fn (Builder $users): Builder => $users->where('users.id', $user->id)));
    }

    private function member(User $user, ?int $appId): bool
    {
        return $appId === null || $user->isSuperAdmin() || app(CurrentApp::class)->accessible($user)->contains('id', $appId);
    }

    /** Hängt die Aufgabe an einem Datensatz, muss die angemeldete Person ihn lesen dürfen (Tabelle und Zeilenrecht). */
    private function readsRecord(HumanTask $task): bool
    {
        return $task->record_key === null || $task->record_table_id === null || $this->recordLabel($task) !== null;
    }

    /**
     * Aktive Personen, die die Aufgabe erledigen könnten: die genannten und die mit der Rolle, Mitglieder der App.
     *
     * @param  list<int>  $userIds
     * @return list<User>
     */
    private function recipients(?int $roleId, array $userIds, ?int $appId): array
    {
        $query = User::query()->where('is_active', true)->where(static fn (Builder $query): Builder => $query
            ->whereIn('id', $userIds === [] ? [0] : $userIds)
            ->when($roleId !== null, static fn (Builder $query): Builder => $query->orWhereHas('roles', static fn (Builder $roles): Builder => $roles->where('roles.id', $roleId))));

        return $query->get()->filter(fn (User $user): bool => $this->member($user, $appId))->values()->all();
    }

    /**
     * Personen, die den Datensatz der Aufgabe sehen (B-291); ohne Datensatz alle.
     *
     * @param  list<User>  $users
     * @return list<User>
     */
    private function seeing(array $users, HumanTask $task): array
    {
        $table = $task->record_table;

        return $task->record_key === null || $table === null ? $users : $this->sight->keep($users, [['table' => (string) $table->name, 'id' => $task->record_key]]);
    }

    /** @return list<User> aktive Personen, die die Prozesse der App verwalten */
    private function managers(?int $appId): array
    {
        return User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => ProcessPermissions::canManage($user, $appId))->values()->all();
    }

    /** @param  'new'|'reminder'|'unseen'|'unassigned'  $kind */
    private static function bell(User $user, HumanTask $task, string $kind): void
    {
        $previous = App::getLocale();

        try {
            App::setLocale(AppLocale::forUser($user));
            // Mit Datensatz ohne Titel: Er kann Werte enthalten, die die Person nicht sehen darf (Zeilenrechte gelten
            // erst beim Öffnen).
            $notification = Notification::make()
                ->title(__('human_tasks.notifications.'.$kind))
                ->actions([Action::make('open')->label(__('human_tasks.notifications.open'))->url(MyTaskResource::getUrl('view', ['record' => $task], panel: 'admin'))]);

            $body = array_filter([
                $task->record_key === null ? $task->displayTitle() : null,
                in_array($kind, ['unseen', 'unassigned'], true) ? __('human_tasks.notifications.'.$kind.'_body') : null,
            ]);

            if ($body !== []) {
                $notification->body(implode(' – ', $body));
            }

            Bell::send($user, $kind !== 'new' ? $notification->warning() : $notification->info());
        } finally {
            App::setLocale($previous);
        }
    }
}
