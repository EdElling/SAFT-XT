<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Concerns;

use App\Ai\FormAssistant\LoopFormAssistant;
use App\Ai\FormAssistant\RuleFormAssistant;
use App\Filament\Concerns\AssistsWithAgentLoop;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\User;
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

    /** @return array<string, mixed> */
    protected function assistantSnapshot(): array
    {
        $state = $this->form->getRawState();

        return array_intersect_key($state, array_flip(['document', 'rule', 'rule_locked', 'name', 'description', 'key']));
    }

    protected function askLoop(User $user, ?AssistantSession $session, int $appId, string $prompt): AssistantSession
    {
        $state = $this->form->getRawState();

        return app(RuleFormAssistant::class)->ask(
            $user,
            $session,
            $appId,
            $this->assistantSubject(),
            $prompt,
            ProcessDefinitionForm::decode($state['document'] ?? null)['document'],
            array_filter((array) ($state['name'] ?? []), 'is_string'),
        );
    }

    protected function fillApplied(array $applied): void
    {
        $state = $this->form->getRawState();
        $fill = ['document' => ProcessDefinitionForm::encode($applied['document'])];
        $creating = $this->ruleRecord() === null;

        foreach (['name', 'description'] as $field) {
            if ($creating && $applied[$field] !== [] && array_filter((array) ($state[$field] ?? []), 'filled') === []) {
                $fill[$field] = [...(array) ($state[$field] ?? []), ...$applied[$field]];
            }
        }

        if ($creating && blank($state['key'] ?? null) && ($name = reset($applied['name'])) !== false) {
            $fill['key'] = self::ruleKey($name);
        }

        $this->form->fill([...$state, ...$fill]);
        // Formular „Wenn … dann“ aus dem JSON (gesperrt, wenn es die Regel nicht darstellen kann).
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
