<?php

declare(strict_types=1);

namespace App\Processes;

use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\User;
use App\Support\AppLocale;
use App\Support\Bell;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

/**
 * Wer eine flüchtige Instanz weiterführt (B-051 P6a.2a, PROCESSES.md §11, Frage 34): Eine Instanz mit eigener Definition
 * (`isAdHoc()`, etwa ein Vorschlag des Assistenten; unabhängig von der Herkunft, WORKFLOWS.md Leitplanke 10) handelt auch
 * nach einem Wartepunkt als ihre Person, mit deren Rechten und Zeilenrechten zur Zeit des Stücks. Vor jedem Stück gilt:
 * Konto aktiv, das Recht ihrer Herkunft in der App (Assistent: *KI-Assistent: Daten bearbeiten*, Editor: *Eigene
 * Automatisierungen*; ProcessPermissions::canActAdHoc()) und „Laufzeit bis“ nicht erreicht.
 * Sonst hält SAFT die Instanz über `approval_hold` fest: Sie bleibt an ihrem Wartepunkt bzw. geht auf „angehalten“; die
 * Person und die Verwaltung der App erfahren es. Die Person verlängert die Laufzeit bzw. führt fort, sobald ihr Recht
 * wieder gilt (ProcessService::extend()); abbrechen geht immer.
 */
final readonly class AdHocActor
{
    /** Pflichtgrenze „Laufzeit bis“: Vorgabe und Höchstwert in Tagen ab Freigabe bzw. Verlängerung (§11, Frage 16). */
    public const int MAX_DAYS = 30;

    /** Gründe des Halts (Texte unter processes.approval.*). */
    public const string RUN_UNTIL = 'run_until';

    public const string INACTIVE = 'actor_inactive';

    public const string RIGHTS = 'actor_rights';

    /** Einmal aus dem Editor ausgeführt (B-275): Es fehlt *Eigene Automatisierungen*. */
    public const string OWN_RIGHTS = 'actor_own_rights';

    /** Für einen Schritt nach einem Wartepunkt fehlte der Person ein Recht, etwa E-Mails versenden (B-051 P6a.2b). */
    public const string STEP_RIGHTS = 'actor_step_rights';

    public const array REASONS = [self::RUN_UNTIL, self::INACTIVE, self::RIGHTS, self::OWN_RIGHTS];

    /** Code der Protokollzeile (Pseudo-Block ApprovalHold::BLOCK). */
    public const string HELD = 'processes.adhoc_held';

    /** Code der Protokollzeile, wenn die Person verlängert bzw. fortgeführt hat. */
    public const string EXTENDED = 'processes.adhoc_extended';

    /** Was einer freigegebenen flüchtigen Instanz fehlt, um weiterzulaufen; null, wenn nichts. */
    public static function problem(ProcessInstance $instance): ?string
    {
        if (! $instance->isAdHoc() || $instance->approved_at === null) {
            return null;
        }

        $user = $instance->user;

        if ($user === null || ! $user->is_active) {
            return self::INACTIVE;
        }

        if (! ProcessPermissions::canActAdHoc($user, $instance)) {
            return $instance->fromAssistant() ? self::RIGHTS : self::OWN_RIGHTS;
        }

        if ($instance->run_until !== null && $instance->run_until->lte(now())) {
            return self::RUN_UNTIL;
        }

        return null;
    }

    /**
     * Hat die Instanz schon an einem Wartepunkt gewartet (B-051 P6a.2b)? Das Stück begann geweckt, oder das Protokoll
     * hat einen geweckten Wartepunkt.
     */
    public static function waited(ProcessInstance $instance): bool
    {
        if (is_string(((array) ($instance->position ?? []))['woken'] ?? null)) {
            return true;
        }

        return ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::DONE)->whereNotNull('output')
            ->get(['output'])->contains(static fn (ProcessStep $step): bool => isset(((array) $step->output)['woken']));
    }

    /** Ende der Laufzeit, wenn die Person keines wählt: 30 Tage ab jetzt. */
    public static function defaultRunUntil(): CarbonImmutable
    {
        return CarbonImmutable::now()->addDays(self::MAX_DAYS);
    }

    /** Ist $until als „Laufzeit bis“ erlaubt (in der Zukunft, höchstens 30 Tage ab jetzt)? */
    public static function allowed(CarbonImmutable $until): bool
    {
        return $until->isFuture() && $until->lte(CarbonImmutable::now()->addDays(self::MAX_DAYS)->endOfDay());
    }

    /**
     * Instanz festhalten; false, wenn sie nicht mehr offen oder schon festgehalten ist. Eine laufende Instanz geht auf
     * „angehalten“ (die Arbeit hört beim nächsten Stück auf), eine wartende bleibt an ihrem Wartepunkt.
     */
    public static function hold(ProcessInstance $instance, string $reason): bool
    {
        $held = DB::transaction(static function () use ($instance, $reason): bool {
            $locked = ProcessInstance::query()->whereKey($instance->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->isOpen() || $locked->approval_hold !== null) {
                return false;
            }

            $values = ['approval_hold' => $reason, 'message' => __('processes.messages.adhoc_hold', ['reason' => __('processes.approval.'.$reason)])];

            if ($locked->status === ProcessInstance::RUNNING) {
                $values += ['status' => ProcessInstance::PAUSED, 'expires_at' => ProcessExpiry::deadline($locked)];
            }

            $locked->update($values);
            self::journal($locked, self::HELD, ['reason' => $reason]);

            return true;
        });

        $instance->refresh();

        if ($held) {
            self::notify($instance, $reason);
        }

        return $held;
    }

    /** Halt aufheben (nach Verlängerung bzw. wenn das Recht wieder gilt) und im Protokoll vermerken. */
    public static function release(ProcessInstance $instance, CarbonImmutable $until): void
    {
        $instance->update(['approval_hold' => null, 'run_until' => $until, 'message' => null]);
        self::journal($instance, self::EXTENDED, ['until' => $until->toIso8601String()]);
    }

    /**
     * Alle offenen flüchtigen Instanzen festhalten, deren Laufzeit abgelaufen ist (Aufgabenart „Prozesse fortsetzen“;
     * ohne Cron die Seiten, die auch wecken).
     *
     * @return int Anzahl festgehaltener Instanzen
     */
    public static function holdExpired(): int
    {
        $count = 0;

        ProcessInstance::query()->whereIn('status', ProcessInstance::OPEN)->whereNotNull('run_until')->where('run_until', '<=', now())
            ->whereNull('approval_hold')->orderBy('id')
            ->each(static function (ProcessInstance $instance) use (&$count): void {
                $count += self::hold($instance, self::RUN_UNTIL) ? 1 : 0;
            });

        return $count;
    }

    /**
     * Die Person (falls aktiv) und die Verwaltung der App erfahren den Halt, mit Pfad-Link auf die Instanz (Nr. 64).
     * Einmalige Instanzen bleiben bei Person und Verwaltung (Nr. 90): keine Mitteilung an die Überwachung.
     */
    public static function notify(ProcessInstance $instance, string $reason): void
    {
        $recipients = collect([$instance->user])->merge(self::managers((int) $instance->app_id))
            ->filter(static fn (?User $user): bool => $user !== null && $user->is_active)->unique('id');

        foreach ($recipients as $user) {
            $previous = App::getLocale();

            try {
                App::setLocale(AppLocale::forUser($user));
                Bell::send($user, Notification::make()
                    ->title(__('processes.notifications.adhoc_held', ['name' => $instance->displayName()]))
                    ->body(__('processes.approval.'.$reason).' '.__($user->id === $instance->user_id ? 'processes.notifications.adhoc_held_person' : 'processes.notifications.adhoc_held_manager'))
                    ->warning()
                    ->actions([
                        Action::make('open')->label(__('processes.notifications.open'))
                            ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                    ]));
            } finally {
                App::setLocale($previous);
            }
        }
    }

    /** @return list<User> */
    private static function managers(int $appId): array
    {
        return User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => ProcessPermissions::canManage($user, $appId))->values()->all();
    }

    /** @param  array<string, mixed>  $output */
    private static function journal(ProcessInstance $instance, string $code, array $output): void
    {
        ProcessStep::query()->create([
            'process_instance_id' => $instance->id,
            'block' => ApprovalHold::BLOCK,
            'hit' => (string) (ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', ApprovalHold::BLOCK)->count() + 1),
            'command' => null,
            'status' => ProcessStep::SKIPPED,
            'output' => $output,
            'error_code' => $code,
            'error_field' => null,
            'duration_ms' => 0,
            'created_at' => now(),
        ]);
    }
}
