<?php

declare(strict_types=1);

namespace App\Processes;

use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessDefinition;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Antrag „für alle“ (B-051 P6a.1b, ARCHITECTURE Nr. 51, 66): Die Eigentümerin eines persönlichen Laufs beantragt, dass
 * er für alle gilt. Der Antrag friert die geltende Version ein; wer die Läufe der App verwaltet, erfährt es in der Glocke
 * und übernimmt ihn als Kopie für alle (inaktiv, ohne Wirkung; Wirkung und Freigabe folgen auf dem vorhandenen Weg,
 * Nr. 49) oder lehnt ihn mit Begründung ab. Der persönliche Lauf bleibt in jedem Fall unverändert. Geprüft
 * wird auf der Ansicht-Seite des Laufs, auf Wunsch im Gespräch mit dem Prüf-Assistenten (B-051 P6b.2b, Nr. 101); die
 * Entscheidung trifft immer die Person.
 */
final readonly class ProcessRequests
{
    public const int MAX_TEXT = 2000;

    public function __construct(private PersonalProcesses $personal) {}

    /**
     * Antrag stellen: nur die Eigentümerin, nur mit gültiger geltender Version, höchstens ein offener Antrag.
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function request(ProcessDefinition $definition, User $user, ?string $note): ProcessDefinition
    {
        if (! ProcessPermissions::owns($user, $definition)) {
            throw new AuthorizationException(__('processes.errors.request_owner'));
        }

        if ($definition->hasOpenRequest()) {
            throw new BusinessRuleException(__('processes.errors.request_open'), 'processes.request_open');
        }

        if ($definition->current_version === null) {
            throw new BusinessRuleException(__('processes.errors.request_invalid'), 'processes.request_invalid');
        }

        $note = self::text($note);

        DB::transaction(function () use ($definition, $user, $note): void {
            $definition->update([
                'request_status' => ProcessDefinition::REQUEST_OPEN,
                'request_version' => $definition->current_version,
                'request_note' => $note,
                'requested_at' => now(),
                'request_reply' => null,
                'request_decided_by' => null,
                'request_decided_at' => null,
                'request_result_id' => null,
            ]);
            $this->log($definition, $user, 'requested', ['version' => $definition->current_version]);
        });

        ProcessNotices::requested($definition, $user);

        return $definition->refresh();
    }

    /** @throws AuthorizationException|BusinessRuleException */
    public function withdraw(ProcessDefinition $definition, User $user): ProcessDefinition
    {
        if ($definition->owner_id !== $user->id) {
            throw new AuthorizationException(__('processes.errors.request_owner'));
        }

        $this->refuseClosed($definition);
        $definition->update(['request_status' => ProcessDefinition::REQUEST_WITHDRAWN, 'request_decided_by' => $user->id, 'request_decided_at' => now()]);
        $this->log($definition, $user, 'request_withdrawn', []);

        return $definition->refresh();
    }

    /**
     * Antrag übernehmen: Kopie der beantragten Version als Entwurf für alle (wie „Kopieren“, Entscheid zu P1b.1).
     *
     * @return ProcessDefinition die Kopie für alle
     *
     * @throws AuthorizationException|BusinessRuleException
     */
    public function accept(ProcessDefinition $definition, User $user): ProcessDefinition
    {
        $this->authorizeDecision($definition, $user);
        $this->refuseClosed($definition);

        $copy = DB::transaction(function () use ($definition, $user): ProcessDefinition {
            $copy = $this->personal->copy($definition, $user, personal: false, version: $definition->request_version);
            $definition->update([
                'request_status' => ProcessDefinition::REQUEST_ACCEPTED,
                'request_decided_by' => $user->id,
                'request_decided_at' => now(),
                'request_result_id' => $copy->id,
            ]);
            $this->log($definition, $user, 'request_accepted', ['copy' => $copy->uuid, 'key' => $copy->key]);

            return $copy;
        });

        ProcessNotices::requestDecided($definition->refresh(), $user);

        return $copy;
    }

    /** @throws AuthorizationException|BusinessRuleException */
    public function decline(ProcessDefinition $definition, User $user, ?string $reply): ProcessDefinition
    {
        $this->authorizeDecision($definition, $user);
        $this->refuseClosed($definition);
        $reply = self::text($reply) ?? throw new FieldRuleException(__('processes.errors.request_reply'), 'processes.request_reply', 'reply');

        DB::transaction(function () use ($definition, $user, $reply): void {
            $definition->update([
                'request_status' => ProcessDefinition::REQUEST_DECLINED,
                'request_reply' => $reply,
                'request_decided_by' => $user->id,
                'request_decided_at' => now(),
            ]);
            $this->log($definition, $user, 'request_declined', []);
        });

        ProcessNotices::requestDecided($definition->refresh(), $user);

        return $definition;
    }

    /** Darf die Person über den Antrag entscheiden (Läufe der App verwalten)? */
    public static function canDecide(User $user, ProcessDefinition $definition): bool
    {
        return $definition->isPersonal() && $user->is_active && ProcessPermissions::canManage($user, $definition->app_id);
    }

    /** @throws AuthorizationException */
    private function authorizeDecision(ProcessDefinition $definition, User $user): void
    {
        if (! self::canDecide($user, $definition)) {
            throw new AuthorizationException(__('processes.errors.request_decide'));
        }
    }

    /** @throws BusinessRuleException */
    private function refuseClosed(ProcessDefinition $definition): void
    {
        if (! $definition->refresh()->hasOpenRequest()) {
            throw new BusinessRuleException(__('processes.errors.request_closed'), 'processes.request_closed');
        }
    }

    /** @throws FieldRuleException */
    private static function text(?string $text): ?string
    {
        $text = trim((string) $text);

        if (mb_strlen($text) > self::MAX_TEXT) {
            throw new FieldRuleException(__('processes.errors.request_text', ['max' => self::MAX_TEXT]), 'processes.request_text', 'note');
        }

        return $text === '' ? null : $text;
    }

    /** @param  array<string, mixed>  $properties */
    private function log(ProcessDefinition $definition, User $user, string $event, array $properties): void
    {
        activity($definition->getActivitylogOptions()->logName)->performedOn($definition)->causedBy($user)->event($event)
            ->withProperties(['request' => $properties])->log($event);
    }
}
