<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\RuleFormProfile;
use App\Ai\AiConfig;
use App\Ai\Proposals\RuleDraft;
use App\Models\AssistantSession;
use App\Processes\Rules\RuleSummary;
use App\Processes\SummaryText;
use App\Settings\AppSettings;
use App\Work\WorkService;

/**
 * Formular-Assistent der Regeln (B-258, ARCHITECTURE Nr. 81): eine Sitzung im Modus Gestalten mit dem Kontext
 * `{assistant: rules, subject}` in der App der Regel, Runden als Arbeit wie bei den Läufen (Nr. 69). Der Entwurf ist die
 * ganze Regel aus dem Editor; „Übernehmen“ gibt sie als Dokument fürs JSON zurück, mit abgeleiteter Wirkung.
 */
final class RuleFormAssistant extends LoopFormAssistant
{
    public function __construct(AiConfig $config, AppSettings $settings, WorkService $work, private readonly RuleDraft $rules)
    {
        parent::__construct($config, $settings, $work);
    }

    protected function assistant(): string
    {
        return RuleFormProfile::ASSISTANT;
    }

    protected function draft(?AssistantSession $session): array
    {
        return RuleDraft::draft($session);
    }

    protected function store(AssistantSession $session, array $definition, array $extra): void
    {
        RuleDraft::store($session, $definition, $extra);
    }

    protected function meta(?AssistantSession $session, string $key): mixed
    {
        return RuleDraft::meta($session, $key);
    }

    protected function document(AssistantSession $session, array $definition): array
    {
        return $this->rules->formDocument($definition, (int) $session->app_id);
    }

    /**
     * Zeilen von SAFT unter dem wartenden Entwurf: Prüfung und Warnungen, darunter die Zusammenfassung in Sätzen (ohne KI).
     *
     * @return list<string|array{text: string, depth: int}>
     */
    public function lines(AssistantSession $session): array
    {
        $definition = RuleDraft::draft($session);
        $validation = $this->rules->formCheck($definition, (int) $session->app_id);
        $errors = count($validation->errors);
        $warnings = count($validation->warnings);
        $lines = [$errors === 0 ? __('rules.ui.form_assistant.lines.valid') : trans_choice('rules.ui.form_assistant.lines.errors', $errors, ['count' => $errors])];

        if ($warnings > 0) {
            $lines[] = trans_choice('rules.ui.form_assistant.lines.warnings', $warnings, ['count' => $warnings]);
        }

        foreach ($definition === [] ? [] : app(RuleSummary::class)->lines($definition) as $line) {
            $lines[] = ['text' => SummaryText::inline($line), 'depth' => (int) $line['depth']];
        }

        return $lines;
    }
}
