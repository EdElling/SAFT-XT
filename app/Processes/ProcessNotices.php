<?php

declare(strict_types=1);

namespace App\Processes;

use App\DynamicData\Write\WriteContext;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\Rules\RuleResource;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Support\Bell;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;

/**
 * Mitteilungen rund um persönliche Läufe und Läufe nach Zeitplan (B-142 P1b.1, Nr. 51): Greift jemand anders ein
 * (abbrechen, abschalten), erfährt die Eigentümerin, wer es war; wartet ein Lauf nach Zeitplan auf die Bestätigung der
 * Vorschau, erfahren es die Eigentümerin bzw. wer die Läufe der App verwaltet; verfällt eine Instanz (B-223), die
 * startende Person. Ein Antrag „für alle“ (Nr. 66) geht an die Verwaltung der App, die Entscheidung an die
 * Eigentümerin. Jeweils in der Sprache der Person.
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
            // Persönliche Regel (B-142 P2.4): eigener Text, sie ist kein Lauf.
            ->title(__($definition->isRule() ? 'rules.personal.deactivated' : 'processes.notifications.personal_'.$action, ['name' => $definition->displayName()]))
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
                ->body(trans_choice('processes.notifications.'.($paused ? 'expired_paused_body' : 'expired_preview_body'), $hours, ['hours' => $hours]))
                ->warning()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))
                        ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                ]));
        }
    }

    /**
     * Ein Prozess ist nach einem Wartepunkt stehen geblieben (B-142 P3.1, Nr. 86, Frage 44): fehlgeschlagen oder an
     * einer Grenze angehalten, ohne dass jemand zusieht. Die startende Person (falls aktiv), die Verwaltung der App und
     * alle mit *Prozesse: überwachen* in der App (Rest von Frage 44, Nr. 90) erfahren es, mit Pfad-Link auf die Instanz
     * (Nr. 64). Ist die startende Person nicht mehr aktiv, nur Verwaltung und Überwachung.
     */
    public static function stoppedUnattended(ProcessInstance $instance): void
    {
        $definition = $instance->process_definition;

        // Flüchtige Instanz (B-051 P6a.2a, Frage 31): ohne KI an die Person und die Verwaltung der App.
        if ($definition === null) {
            if ($instance->isAdHoc()) {
                self::adHocStopped($instance);
            }

            return;
        }

        // Von einer Regel oder vom Speichern gestartet (Nr. 87): Die auslösende Person hat nur gespeichert, sie erfährt
        // nichts von einem Prozess, den sie nicht kennt – nur Verwaltung und Überwachung.
        $recipients = collect(array_filter([$instance->triggered() ? null : $instance->user]))->merge(ProcessPermissions::overseers($definition));
        $failed = $instance->status === ProcessInstance::FAILED;

        foreach ($recipients->filter(static fn (User $user): bool => $user->is_active)->unique('id') as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(__('processes.notifications.'.($failed ? 'process_failed' : 'process_paused'), ['name' => $definition->displayName()]))
                ->body((string) $instance->message)
                ->{$failed ? 'danger' : 'warning'}()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))
                        ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                ]));
        }
    }

    /**
     * Ein Stück ist zu Ende, ohne dass die startende Person zugesehen hat (B-270, Nachtrag zu Nr. 86): Die Mitteilung
     * richtet sich nach dem Zustand der Instanz, nicht nach dem der Arbeit, und nennt den Namen. Null = keine Mitteilung:
     * an einem Wartepunkt eines Prozesses (Warten ist kein Ergebnis; eine Aufgabe meldet sich selbst), bei einer
     * Vorschau nach Zeitplan (waitingForConfirmation()), bei einem Halt des Assistenten (AdHocActor::notify()), bei
     * Abbruch und Verfall (eigene Mitteilungen) und bei Instanzen, die niemand wissentlich gestartet hat
     * (stoppedUnattended() entscheidet dort allein). In der Sprache der Person, die der Aufrufer gesetzt hat.
     */
    public static function pieceConcluded(ProcessInstance $instance): ?Notification
    {
        if ($instance->triggered() || $instance->origin === ProcessInstance::CALL) {
            return null;
        }

        $kind = $instance->isProcess() ? 'process' : 'run';
        $name = ['name' => $instance->displayName()];

        $notification = match (true) {
            $instance->status === ProcessInstance::DONE => Notification::make()
                ->title(__("processes.notifications.{$kind}_done", $name))->body((string) $instance->message)->success(),
            $instance->status === ProcessInstance::FAILED => Notification::make()
                ->title(__("processes.notifications.{$kind}_failed", $name))->body((string) $instance->message)->danger(),
            $instance->status === ProcessInstance::PAUSED && ! ($instance->isAdHoc() && $instance->isHeld()) => Notification::make()
                ->title(__("processes.notifications.{$kind}_paused", $name))->body((string) $instance->message)->warning(),
            $instance->status === ProcessInstance::WAITING && ! $instance->isProcess() && ! $instance->scheduled() && ! $instance->isHeld() => Notification::make()
                ->title(__('processes.notifications.scheduled_waiting', $name))
                ->body(trans_choice('processes.messages.preview_ready', count($instance->hitVersions()), ['count' => count($instance->hitVersions())])
                    .($instance->expires_at === null ? '' : ' '.__('processes.notifications.expires', ['date' => AppLocale::dateTime($instance->expires_at) ?? '–'])))
                ->info(),
            default => null,
        };

        return $notification?->actions([
            Action::make('open')->label(__('processes.notifications.open'))
                ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
        ]);
    }

    /**
     * Flüchtige Instanz nach einem Wartepunkt stehen geblieben (B-051 P6a.2a, Frage 31): Die Person (falls aktiv) und die
     * Verwaltung der App erfahren es ohne KI; der Assistent fasst erst zusammen, wenn die Person im Gespräch fragt.
     */
    private static function adHocStopped(ProcessInstance $instance): void
    {
        $failed = $instance->status === ProcessInstance::FAILED;
        $recipients = collect([$instance->user])->merge(User::query()->where('is_active', true)->get()
            ->filter(static fn (User $user): bool => ProcessPermissions::canManage($user, $instance->app_id)));

        foreach ($recipients->filter(static fn (?User $user): bool => $user !== null && $user->is_active)->unique('id') as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(__('processes.notifications.'.($failed ? 'process_failed' : 'process_paused'), ['name' => $instance->displayName()]))
                ->body((string) $instance->message)
                ->{$failed ? 'danger' : 'warning'}()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))
                        ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                ]));
        }
    }

    /**
     * Daten einer App wiederhergestellt (Nr. 87, Frage 29), während Prozesse offen sind: Sie laufen mit dem
     * wiederhergestellten Stand weiter. Die Verwaltung der App erfährt es und kann sie ansehen oder abbrechen.
     */
    public static function restored(int $appId): void
    {
        $count = ProcessInstance::query()->whereIn('status', ProcessInstance::OPEN)
            ->whereIn('process_definition_id', ProcessDefinition::query()->processes()->where('app_id', $appId)->select('id'))->count();

        // Der Abgleich schreibt am Writer vorbei (Nr. 34): alle Abonnements der App beim nächsten Durchgang prüfen.
        app(ProcessWaits::class)->touchApp($appId);

        if ($count === 0) {
            return;
        }

        $url = ProcessResource::getUrl('index', panel: 'admin');

        foreach (User::query()->where('is_active', true)->get()->filter(static fn (User $user): bool => ProcessPermissions::canManage($user, $appId)) as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(trans_choice('processes.notifications.restored', $count, ['count' => $count]))
                ->body(__('processes.notifications.restored_body'))
                ->warning()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))->url($url),
                ]));
        }
    }

    /**
     * Freigabe ungültig (Nr. 49, B-225 Nr. 83): an alle, die die Läufe der App verwalten, mit dem Grund, der Zahl
     * festgehaltener Instanzen und dem Link auf die Seite des Laufs bzw. der Regel (als Pfad, Nr. 64).
     */
    public static function invalidated(ProcessDefinition $definition, string $problem, int $held): void
    {
        $url = $definition->isRule()
            ? RuleResource::getUrl('edit', ['record' => $definition], panel: 'admin')
            : ProcessDefinitionResource::getUrl('view', ['record' => $definition], panel: 'admin');

        foreach (self::managers($definition) as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(__($definition->isRule() ? 'rules.notifications.invalidated' : 'processes.notifications.invalidated', ['name' => $definition->displayName()]))
                ->body(__('processes.approval.'.$problem)
                    .($held > 0 ? ' '.trans_choice('processes.notifications.invalidated_held', $held, ['count' => $held]) : '')
                    .' '.__('processes.notifications.invalidated_approve'))
                ->warning()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))->url($url),
                ]));
        }
    }

    /** Festgehaltene Instanz abgebrochen, weil eine andere Version freigegeben wurde: Die startende Person erfährt es. */
    public static function approvalReplaced(ProcessInstance $instance): void
    {
        $definition = $instance->process_definition;
        $user = $instance->user ?? ($definition?->isPersonal() ? $definition->owner : null);

        if ($definition === null || $user === null || ! $user->is_active) {
            return;
        }

        self::send($user, static fn (): Notification => Notification::make()
            ->title(__('processes.notifications.approval_replaced', ['name' => $definition->displayName()]))
            ->body(__('processes.messages.approval_replaced'))
            ->warning()
            ->actions([
                Action::make('open')->label(__('processes.notifications.open'))
                    ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
            ]));
    }

    /** Antrag „für alle“ gestellt (Nr. 66): an alle, die die Läufe der App verwalten, ausser der Eigentümerin selbst. */
    public static function requested(ProcessDefinition $definition, User $owner): void
    {
        foreach (self::managers($definition) as $user) {
            if ($user->id === $owner->id) {
                continue;
            }

            self::send($user, static fn (): Notification => Notification::make()
                ->title(__('processes.notifications.requested', ['name' => $definition->displayName()]))
                ->body(__('processes.notifications.request_by', ['user' => $owner->name]).($definition->request_note === null ? '' : ' '.$definition->request_note))
                ->info()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open_request'))
                        ->url(ProcessDefinitionResource::getUrl('view', ['record' => $definition], panel: 'admin')),
                ]));
        }
    }

    /** Antrag übernommen oder abgelehnt: Die Eigentümerin erfährt, von wem, und bei Ablehnung die Begründung. */
    public static function requestDecided(ProcessDefinition $definition, User $actor): void
    {
        $owner = $definition->owner;

        if ($owner === null || ! $owner->is_active || $owner->id === $actor->id) {
            return;
        }

        $accepted = $definition->request_status === ProcessDefinition::REQUEST_ACCEPTED;

        self::send($owner, static fn (): Notification => Notification::make()
            ->title(__('processes.notifications.request_'.($accepted ? 'accepted' : 'declined'), ['name' => $definition->displayName()]))
            ->body(__('processes.notifications.by', ['user' => $actor->name]).($accepted ? '' : ' '.__('processes.notifications.request_reason', ['reason' => (string) $definition->request_reply])))
            ->color($accepted ? 'success' : 'warning')
            ->icon($accepted ? 'heroicon-o-check-circle' : 'heroicon-o-x-circle')
            ->actions([
                Action::make('open')->label(__('processes.notifications.open'))
                    ->url(ProcessDefinitionResource::getUrl('edit', ['record' => $definition], panel: 'admin')),
            ]));
    }

    /**
     * E-Mails einer Instanz sind nach dem Commit nicht hinausgegangen (B-142 P4.1, Nr. 91): einmal je Instanz an die
     * startende Person (falls aktiv und nicht nur durch Speichern ausgelöst) und wer die Instanz verwaltet oder überwacht,
     * mit Pfad-Link auf die Instanz (Nr. 64). Ohne Adressen und ohne Fehlermeldung des Mailservers (die steht im
     * Fehlerprotokoll).
     */
    public static function mailsFailed(ProcessInstance $instance): void
    {
        $definition = $instance->process_definition;
        $name = $definition?->displayName() ?? __('processes.notifications.adhoc');
        $recipients = collect(array_filter([$instance->triggered() ? null : $instance->user]))
            ->merge($definition === null ? [] : ProcessPermissions::overseers($definition));

        foreach ($recipients->filter(static fn (User $user): bool => $user->is_active)->unique('id') as $user) {
            self::send($user, static fn (): Notification => Notification::make()
                ->title(__('processes.notifications.mails_failed', ['name' => $name]))
                ->body(__('processes.notifications.mails_failed_body'))
                ->danger()
                ->actions([
                    Action::make('open')->label(__('processes.notifications.open'))
                        ->url(ProcessInstanceResource::getUrl('view', ['record' => $instance], panel: 'admin')),
                ]));
        }
    }

    /** E-Mails einer Regel oder eines Aufrufs sind nach dem Commit nicht hinausgegangen (Nr. 91): an die Person. */
    public static function mailsFailedForPerson(User $user, int $count): void
    {
        if (! $user->is_active) {
            return;
        }

        self::send($user, static fn (): Notification => Notification::make()
            ->title(trans_choice('processes.notifications.mails_failed_person', $count, ['count' => $count]))
            ->body(__('processes.notifications.mails_failed_person_body'))
            ->danger());
    }

    /**
     * „Nachricht an …“ oder „E-Mail an …“ hat niemanden erreicht, weil alle fest gewählten Personen weggefallen sind oder
     * die Rolle leer ist (B-307, Nr. 115): nach dem Commit an die Verwaltung der Prozesse, je Baustein höchstens einmal in
     * 24 Stunden – sonst läutete es bei jedem Speichern. Ein leeres Feld (Person, Adresse) ist ein Fall der Daten und
     * meldet nichts.
     *
     * @param  array<string, mixed>  $block
     * @param  array<string, mixed>  $output  Ausgabe von `notify` bzw. `mail`
     */
    public static function withoutRecipient(ProcessDefinition $definition, array $block, array $output): void
    {
        $to = (array) ($block['to'] ?? []);

        if (! ProcessStepMessage::noRecipient($output) || (! isset($to['role']) && FixedRecipients::ids($to) === [])) {
            return;
        }

        WriteContext::afterCommit(static function () use ($definition, $block): void {
            if (! Cache::add('process-no-recipient:'.$definition->id.':'.($block['id'] ?? ''), true, now()->addDay())) {
                return;
            }

            $url = $definition->isRule()
                ? RuleResource::getUrl('edit', ['record' => $definition], panel: 'admin')
                : ProcessDefinitionResource::getUrl('view', ['record' => $definition], panel: 'admin');

            foreach (self::managers($definition) as $user) {
                self::send($user, static fn (): Notification => Notification::make()
                    ->title(__('processes.notifications.no_recipient', ['name' => $definition->displayName()]))
                    ->body(__('processes.notifications.no_recipient_body'))
                    ->warning()
                    ->actions([
                        Action::make('open')->label(__('processes.notifications.open'))->url($url),
                    ]));
            }
        });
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
