<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\RuleFormProfile;
use App\Ai\AiConfig;
use App\Ai\Proposals\RuleDraft;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\User;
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

    /**
     * Frage stellen; ohne Sitzung beginnt eine neue. Hat sich die Regel im Editor seit dem letzten Stand geändert, wird
     * sie der Entwurf (Änderungen von Hand und im Formular „Wenn … dann“ zählen). Startet die Runde als Arbeit.
     *
     * @param  array<string, mixed>|null  $editor  Regel im Editor (null = kein gültiges JSON)
     * @param  array<string, string>  $name  Name aus dem Formular {Sprache: Text}
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function ask(User $user, ?AssistantSession $session, int $appId, ?int $subject, string $prompt, ?array $editor, array $name = []): AssistantSession
    {
        $session = $this->begin($user, $session, $appId, $prompt, ['subject' => $subject === null ? null : (string) $subject]);

        if ($editor !== null && RuleDraft::hash($editor) !== RuleDraft::meta($session, 'editor')) {
            $names = array_filter($name, static fn (mixed $text): bool => is_string($text) && trim($text) !== '');
            $seeded = [...$editor, ...($names === [] ? [] : ['name' => $names])];
            RuleDraft::store($session, $seeded, ['editor' => RuleDraft::hash($editor), 'seeded' => RuleDraft::hash($seeded), 'applied' => null]);
        }

        return $this->startTurn($user, $session, $appId, $prompt);
    }

    /** Wartet ein Entwurf auf „Übernehmen“: vorhanden, nicht übernommen und anders als die Regel im Editor? */
    public function pending(?AssistantSession $session): bool
    {
        $definition = RuleDraft::draft($session);

        if ($definition === []) {
            return false;
        }

        $hash = RuleDraft::hash($definition);

        return $hash !== RuleDraft::meta($session, 'applied') && $hash !== RuleDraft::meta($session, 'seeded');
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

    /**
     * „Übernehmen“: der Entwurf als Dokument fürs JSON (ohne Name und Beschreibung, Wirkung abgeleitet), dazu Name und
     * Beschreibung des Entwurfs. Merkt sich den Stand, damit er nicht noch einmal wartet.
     *
     * @return array{document: array<string, mixed>, name: array<string, string>, description: array<string, string>}|null
     */
    public function apply(AssistantSession $session): ?array
    {
        $definition = RuleDraft::draft($session);

        if ($definition === [] || ! $this->pending($session)) {
            return null;
        }

        $document = $this->rules->formDocument($definition, (int) $session->app_id);
        RuleDraft::store($session, $definition, ['applied' => RuleDraft::hash($definition), 'seeded' => null, 'editor' => RuleDraft::hash($document)]);

        return [
            'document' => $document,
            'name' => array_map('strval', array_filter((array) ($definition['name'] ?? []), 'is_string')),
            'description' => array_map('strval', array_filter((array) ($definition['description'] ?? []), 'is_string')),
        ];
    }
}
