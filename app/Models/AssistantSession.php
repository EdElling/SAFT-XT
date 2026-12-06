<?php

declare(strict_types=1);

namespace App\Models;

use App\Ai\Agent\AgentMode;
use App\Models\Base\AssistantSession as BaseAssistantSession;
use App\Models\Concerns\HasAuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Sitzung des Assistenten (B-051 A1a, AI_AGENTS.md V4 und §13.8): gehört genau einer Person, nur sie sieht sie; ein
 * Modus, eine App, Kontext (Gegenstand, Schritt) und ein allgemeiner Entwurf. Anlegen und Löschen stehen im
 * Änderungsprotokoll, jede Runde zusätzlich als KI-Anfrage (AiUsage); Verbrauch und laufende Arbeit nicht.
 */
class AssistantSession extends BaseAssistantSession
{
    use HasAuditLog;

    /** @var list<string> */
    protected array $auditExcept = ['context', 'draft', 'work_item_id', 'tokens_in', 'tokens_out', 'tokens_cache'];

    public function agentMode(): AgentMode
    {
        return AgentMode::from($this->mode);
    }

    /** @return HasMany<AssistantMessage, $this> */
    public function messages(): HasMany
    {
        return $this->assistant_messages()->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeOwnedBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->getKey());
    }

    /** @param  array{in: int, out: int, cache: int}  $usage */
    public function addUsage(array $usage): void
    {
        $this->newQuery()->whereKey($this->getKey())->incrementEach([
            'tokens_in' => $usage['in'],
            'tokens_out' => $usage['out'],
            'tokens_cache' => $usage['cache'],
        ]);
    }
}
