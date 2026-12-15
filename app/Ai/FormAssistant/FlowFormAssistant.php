<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\FlowFormProfile;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Models\AssistantSession;
use App\Processes\ProcessSummary;
use App\Processes\SummaryText;
use App\Settings\AppSettings;
use App\Work\WorkService;

/**
 * Formular-Assistent der Prozesse (B-051 P6b.2a, ARCHITECTURE Nr. 100): eine Sitzung im Modus Gestalten mit dem Kontext
 * `{assistant: flows, subject}` in der App des Prozesses, Runden als Arbeit wie bei Läufen und Regeln (Nr. 69, 81). Der
 * Entwurf ist der ganze Prozess aus dem Editor, gehalten wie der Entwurf eines Laufs (RunProposal); „Übernehmen“ gibt
 * ihn als Dokument fürs JSON zurück, mit abgeleiteter Wirkung, der Blockeditor folgt daraus (Nr. 99).
 */
final class FlowFormAssistant extends LoopFormAssistant
{
    public function __construct(AiConfig $config, AppSettings $settings, WorkService $work, private readonly RunProposal $proposal)
    {
        parent::__construct($config, $settings, $work);
    }

    protected function assistant(): string
    {
        return FlowFormProfile::ASSISTANT;
    }

    protected function draft(?AssistantSession $session): array
    {
        return RunProposal::draft($session);
    }

    protected function store(AssistantSession $session, array $definition, array $extra): void
    {
        RunProposal::store($session, $definition, extra: $extra);
    }

    protected function meta(?AssistantSession $session, string $key): mixed
    {
        return RunProposal::meta($session, $key);
    }

    protected function document(AssistantSession $session, array $definition): array
    {
        return $this->proposal->formDocument($definition, (int) $session->app_id, false);
    }

    /**
     * Zeilen von SAFT unter dem wartenden Entwurf: Prüfung und Warnungen, der letzte Probelauf dieses Stands (bis zum
     * ersten Wartepunkt), darunter die Zusammenfassung in Sätzen. Das Modell sieht davon nichts.
     *
     * @return list<string|array{text: string, depth: int}>
     */
    public function lines(AssistantSession $session): array
    {
        $definition = RunProposal::draft($session);
        $validation = $this->proposal->formCheck($definition, (int) $session->app_id, false);
        $errors = count($validation->errors);
        $warnings = count($validation->warnings);
        $lines = [$errors === 0 ? __('processes.ui.flow_form_assistant.lines.valid') : trans_choice('processes.ui.flow_form_assistant.lines.errors', $errors, ['count' => $errors])];

        if ($warnings > 0) {
            $lines[] = trans_choice('processes.ui.flow_form_assistant.lines.warnings', $warnings, ['count' => $warnings]);
        }

        $trial = (array) (RunProposal::meta($session, 'trial') ?? []);

        if (($trial['hash'] ?? null) === RunProposal::hash($definition) && is_array($trial['trial'] ?? null)) {
            $waiting = (bool) ($trial['trial']['waiting'] ?? false);
            // „stopped“ heisst nur: nicht bis zum Ende; an einem Wartepunkt ist das der gute Fall.
            $failed = (int) ($trial['trial']['failed'] ?? 0) > 0 || ((bool) ($trial['trial']['stopped'] ?? false) && ! $waiting);
            $lines[] = __('processes.ui.flow_form_assistant.lines.'.match (true) {
                $failed => 'trial_failed',
                $waiting => 'trial_waiting',
                default => 'trial_done',
            });
        }

        foreach ($definition === [] ? [] : app(ProcessSummary::class)->lines($definition) as $line) {
            $lines[] = ['text' => SummaryText::inline($line), 'depth' => (int) $line['depth']];
        }

        return $lines;
    }
}
