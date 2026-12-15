<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Concerns;

use App\Ai\FormAssistant\LoopFormAssistant;
use App\Ai\FormAssistant\RuleFormAssistant;
use App\Filament\Concerns\AssistsWithAgentLoop;
use App\Models\ProcessDefinition;
use App\Processes\ProcessFormat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Assistent im Andockfenster der Seiten einer Regel (B-258, ARCHITECTURE Nr. 81): anlegen und bearbeiten. Fenster,
 * Runden als Arbeit und Rückgängig aus AssistsWithAgentLoop. „Übernehmen“ setzt die Regel ins JSON; das Formular
 * „Wenn … und … dann“ folgt daraus (SyncsRuleDocument, Nr. 80). Beim Anlegen setzt der Assistent leere Felder Name,
 * Beschreibung und Schlüssel.
 */
trait AssistsRule
{
    use AssistsWithAgentLoop {
        assistantAvailable as loopAssistantAvailable;
    }

    abstract protected function ruleRecord(): ?ProcessDefinition;

    protected function assistantName(): string
    {
        return 'rules';
    }

    /** Persönliche Regeln ohne Assistent (B-142 P2.4): weder Fenster noch Runde noch Übernehmen. */
    protected function assistantAvailable(): bool
    {
        return ! $this->rulePersonal() && $this->loopAssistantAvailable();
    }

    protected function loopAssistant(): LoopFormAssistant
    {
        return app(RuleFormAssistant::class);
    }

    protected function loopRecord(): ?Model
    {
        return $this->ruleRecord();
    }

    protected function loopLang(): string
    {
        return 'rules.ui.form_assistant';
    }

    protected function loopSnapshotKeys(): array
    {
        return ['document', 'rule', 'rule_locked', 'name', 'description', 'key'];
    }

    /** Beim Anlegen ein freier Schlüssel aus dem Namen, wenn noch keiner gesetzt ist. */
    protected function loopCreateFill(array $applied, array $state): array
    {
        return blank($state['key'] ?? null) && ($name = reset($applied['name'])) !== false ? ['key' => self::ruleKey($name)] : [];
    }

    /** Formular „Wenn … dann“ aus dem JSON (gesperrt, wenn es die Regel nicht darstellen kann). */
    protected function loopDocumentChanged(): void
    {
        $this->ruleJsonChanged();
    }

    /** Freier Schlüssel aus dem Namen nach ProcessFormat::NAME_PATTERN, z. B. „Kurs voll“ → kurs_voll. */
    private static function ruleKey(string $name): string
    {
        $base = Str::limit(Str::slug($name, '_'), 56, '');
        $base = preg_match('/^[a-z]/', $base) === 1 ? $base : 'regel_'.$base;
        $base = rtrim(Str::limit($base, 56, ''), '_');
        $key = $base;

        for ($i = 2; ProcessDefinition::query()->where('key', $key)->exists(); $i++) {
            $key = $base.'_'.$i;
        }

        return preg_match(ProcessFormat::NAME_PATTERN, $key) === 1 ? $key : 'regel';
    }
}
