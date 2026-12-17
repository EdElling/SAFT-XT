<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Design\AutomationStep;
use App\Ai\Proposals\AppPartProposal;
use App\Commands\DataLevel;
use App\Models\AssistantSession;
use App\Models\User;
use App\Processes\ProcessFormat;

/**
 * Wer mit dem Assistenten arbeitet, wo und woran (AI_AGENTS.md §13.8 Anforderung 1): Person, App, Modus und Gegenstand
 * (im Modus Gestalten z. B. Schritt „Datenmodell“ und eine Tabelle). Werkzeuge laufen als diese Person in dieser App
 * (Nr. 56).
 */
final readonly class AgentContext
{
    /** @param  array<string, mixed>  $subject */
    public function __construct(
        public User $user,
        public ?int $appId,
        public AgentMode $mode,
        public array $subject = [],
        public DataLevel $maxLevel = DataLevel::Metadata,
        public ?int $sessionId = null,
    ) {}

    /** Mit der Höchst-Datenstufe des Profils (Nr. 55); die Werkzeuge geben dem Modell nichts darüber. */
    public function withMaxLevel(DataLevel $level): self
    {
        return new self($this->user, $this->appId, $this->mode, $this->subject, $level, $this->sessionId);
    }

    /** Sitzung, in der die Werkzeuge laufen (Entwurf, Karten; B-051 P6a.1a); null ausserhalb einer Sitzung. */
    public function session(): ?AssistantSession
    {
        return $this->sessionId === null ? null : AssistantSession::query()->whereKey($this->sessionId)->where('user_id', $this->user->id)->first();
    }

    /** Formular-Assistent der Läufe (B-233): Sitzung im Modus Gestalten auf der Seite eines Laufs. */
    public function isProcessForm(): bool
    {
        return $this->mode === AgentMode::Design && ($this->subject['assistant'] ?? null) === ProcessFormProfile::ASSISTANT;
    }

    /** Formular-Assistent der Regeln (B-258): Sitzung im Modus Gestalten auf der Seite einer Regel. */
    public function isRuleForm(): bool
    {
        return $this->mode === AgentMode::Design && ($this->subject['assistant'] ?? null) === RuleFormProfile::ASSISTANT;
    }

    /** Formular-Assistent der Prozesse (B-051 P6b.2a): Sitzung im Modus Gestalten auf der Seite eines Prozesses. */
    public function isFlowForm(): bool
    {
        return $this->mode === AgentMode::Design && ($this->subject['assistant'] ?? null) === FlowFormProfile::ASSISTANT;
    }

    /** Prüf-Assistent für Anträge „für alle“ (B-051 P6b.2b): Sitzung auf der Ansicht-Seite des beantragten Laufs. */
    public function isProcessReview(): bool
    {
        return $this->mode === AgentMode::Design && ($this->subject['assistant'] ?? null) === ProcessReviewProfile::ASSISTANT;
    }

    /** Assistent · Gestalten, Schritt Datenmodell (B-051 P6b.1a): neue App (ohne App) oder eine bestehende ergänzen. */
    public function isAppModel(): bool
    {
        return $this->mode === AgentMode::Design && ($this->subject['assistant'] ?? null) === AppModelProfile::ASSISTANT;
    }

    /**
     * Assistent · Gestalten, ein Schritt nach dem Datenmodell (B-051 P6b.1b, APPS.md §7.1.3): `reports`, `menus`,
     * `roles` oder `templates`; null in jeder anderen Sitzung.
     */
    public function designStep(): ?string
    {
        if ($this->mode !== AgentMode::Design || ($this->subject['assistant'] ?? null) !== DesignStepProfile::ASSISTANT) {
            return null;
        }

        $step = $this->subject['step'] ?? null;

        return is_string($step) && $step !== '' ? $step : null;
    }

    /**
     * Art des Entwurfs, an dem die Entwurfswerkzeuge arbeiten (B-051 P6b.3b): `run`, `process` oder `rule` im
     * Formular-Assistenten der Läufe, Prozesse bzw. Regeln oder im offenen Stück des Schritts „Automatisierung“; sonst
     * null. Die Werkzeuge fragen diese eine Stelle.
     */
    public function draftKind(): ?string
    {
        return match (true) {
            $this->isProcessForm() => ProcessFormat::RUN,
            $this->isFlowForm() => ProcessFormat::PROCESS,
            $this->isRuleForm() => ProcessFormat::RULE,
            $this->designStep() === AutomationStep::KEY && in_array($this->subject[AutomationStep::PIECE] ?? null, AutomationStep::PIECE_KINDS, true) => (string) $this->subject[AutomationStep::PIECE],
            default => null,
        };
    }

    /** Persönlicher Lauf im Formular-Assistenten der Läufe. */
    public function personal(): bool
    {
        return (bool) ($this->subject['personal'] ?? false);
    }

    public static function of(AssistantSession $session, User $user): self
    {
        $subject = (array) ($session->context ?? []);
        // Offenes Stück des Schritts „Automatisierung“ (P6b.3b): seine Art bestimmt die Werkzeuge der nächsten Anfrage.
        $draft = (array) ($session->draft ?? []);

        if (($subject['step'] ?? null) === AutomationStep::KEY && ($draft['type'] ?? null) === AppPartProposal::KEY && isset($draft[AutomationStep::PIECE]['kind'])) {
            $subject[AutomationStep::PIECE] = (string) $draft[AutomationStep::PIECE]['kind'];
        }

        return new self($user, $session->app_id, $session->agentMode(), $subject, sessionId: $session->id);
    }
}
