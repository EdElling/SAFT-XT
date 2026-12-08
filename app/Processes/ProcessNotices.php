<?php

declare(strict_types=1);

namespace App\Processes;

use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Support\Bell;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;

/**
 * Mitteilungen rund um persönliche Läufe und Läufe nach Zeitplan (B-142 P1b.1, Nr. 51): Greift jemand anders ein
 * (abbrechen, abschalten), erfährt die Eigentümerin, wer es war; wartet ein Lauf nach Zeitplan auf die Bestätigung der
 * Vorschau, erfahren es die Eigentümerin bzw. wer die Läufe der App verwaltet; verfällt eine Instanz (B-223), die
 * startende Person. Jeweils in der Sprache der Person.
 */
final class ProcessNotices
{
    /** @param  'cancelled'|'deactivated'  $action */
    public static function interventionToOwner(ProcessDefinition $definition, User $actor, string $action): void
    {
        $owner = $definition->owner;

        if ($owner === null || $owner->id === $actor->id) {
            return;
        }

        self::send($owner, static fn (): Notification => Notification::make()
            ->title(__('processes.notifications.personal_'.$action, ['name' => $definition->displayName()]))
            ->body(__('processes.notifications.by', ['user' => $actor->name]))
            ->warning());
    }

    /** Lauf aus dem Assistenten von jemand anderem (Verwaltung der App) abgebrochen: Die Person erfährt, wer es war. */
    public static function assistantCancelled(ProcessInstance $instance, User $actor): void
    {
        $user = $instance->user;

        if ($user === null || ! $user->is_active) {
            return;
        }

        self::send($user, static fn (): Notification => Notification::make()
            ->title(__('processes.notifications.assistant_cancelled', ['name' => $instance->displayName()]))
            ->body(__('processes.notifications.by', ['user' => $actor->name]))
            ->warning()
            ->actions([
                Action::make('open')->label(__('processes.notifications.open'))
                    ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
            ]));
    }

    /** Lauf nach Zeitplan wartet auf die Bestätigung der Vorschau (`schedule.preview: wait`). */
    public static function waitingForConfirmation(ProcessInstance $instance): void
    {
        $definition = $instance->process_definition;

        if ($definition === null) {
            return;
        }

        $recipients = $definition->isPersonal() ? array_filter([$definition->owner]) : self::managers($definition);

        foreach ($recipients as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(__('processes.notifications.scheduled_waiting', ['name' => $definition->displayName()]))
                ->body(trans_choice('processes.notifications.scheduled_waiting_body', count($instance->hitVersions()), ['count' => count($instance->hitVersions())])
                    .($instance->expires_at === null ? '' : ' '.__('processes.notifications.expires', ['date' => AppLocale::dateTime($instance->expires_at) ?? '–'])))
                ->info()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))
                        ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                ]));
        }
    }

    /**
     * Instanz verfallen (B-223): Die startende Person erfährt es; ohne sie (Lauf für alle nach Zeitplan) die Verwaltung
     * der App, bei einem persönlichen Lauf dessen Eigentümerin. Mit der Einstellung „Auch die Verwaltung benachrichtigen“
     * zusätzlich immer die Verwaltung.
     */
    public static function expired(ProcessInstance $instance, bool $paused): void
    {
        $definition = $instance->process_definition;

        if ($definition === null) {
            return;
        }

        $recipients = collect(array_filter([$instance->user ?? ($definition->isPersonal() ? $definition->owner : null)]));

        if ($recipients->isEmpty() || app(AppSettings::class)->process_expire_notify_managers) {
            $recipients = $recipients->merge(self::managers($definition));
        }

        $hours = ProcessExpiry::hours($instance);

        foreach ($recipients->filter(static fn (User $user): bool => $user->is_active)->unique('id') as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(__('processes.notifications.expired', ['name' => $definition->displayName()]))
                ->body(__('processes.notifications.'.($paused ? 'expired_paused_body' : 'expired_preview_body'), ['hours' => $hours]))
                ->warning()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))
                        ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                ]));
        }
    }

    /** @return list<User> aktive Personen, die die Läufe der App verwalten */
    private static function managers(ProcessDefinition $definition): array
    {
        return User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => ProcessPermissions::canManage($user, $definition->app_id))->values()->all();
    }

    /** @param  \Closure(): Notification  $notification  in der Sprache der Person gebaut */
    private static function send(User $user, \Closure $notification): void
    {
        $previous = App::getLocale();

        try {
            App::setLocale(AppLocale::forUser($user));
            Bell::send($user, $notification());
        } finally {
            App::setLocale($previous);
        }
    }
}
