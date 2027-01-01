<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\ProcessFormProfile;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Models\AssistantSession;
use App\Processes\ProcessFormat;
use App\Processes\ProcessSummary;
use App\Processes\SummaryText;
use App\Settings\AppSettings;
use App\Work\WorkService;
use Throwable;

/**
 * Formular-Assistent der Läufe (B-233, ARCHITECTURE Nr. 69): eine Sitzung im Modus Gestalten mit dem Kontext
 * `{assistant: processes, subject, personal}` in der App des Laufs. Anders als die übrigen Formular-Assistenten (Nr. 67)
 * arbeitet er mit der Werkzeugschleife (Nr. 57): Jede Runde ist die Arbeit AssistantTurnWork, die Seite fragt nach.
 * Der Entwurf ist der ganze Lauf aus dem Editor; „Übernehmen“ gibt ihn als Dokument für den Editor zurück.
 */
final class ProcessFormAssistant extends LoopFormAssistant
{
    public function __construct(AiConfig $config, AppSettings $settings, WorkService $work, private readonly RunProposal $proposal)
    {
        parent::__construct($config, $settings, $work);
    }

    protected function assistant(): string
    {
        return ProcessFormProfile::ASSISTANT;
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

    /** Ein persönlicher Lauf ohne Wirkung, ein Lauf für alle mit der abgeleiteten (Nr. 49). */
    protected function document(AssistantSession $session, array $definition): array
    {
        return $this->proposal->formDocument($definition, (int) $session->app_id, (bool) (((array) $session->context)['personal'] ?? false));
    }

    /**
     * Zeilen von SAFT unter dem wartenden Entwurf, mit den Rechten der Person: Prüfung, Treffer jetzt und der letzte
     * Probelauf dieses Stands, darunter die Zusammenfassung in Sätzen. Das Modell sieht davon nichts.
     *
     * @return list<string|array{text: string, depth: int}>
     */
    public function lines(AssistantSession $session): array
    {
        $definition = RunProposal::draft($session);
        $personal = (bool) (((array) $session->context)['personal'] ?? false);
        $appId = (int) $session->app_id;
        $errors = count($this->proposal->formCheck($definition, $appId, $personal, $session->user)->errors);
        $lines = [$errors === 0 ? __('processes.ui.form_assistant.lines.valid') : trans_choice('processes.ui.form_assistant.lines.errors', $errors, ['count' => $errors])];
        $select = collect((array) ($definition['steps'] ?? []))->first(static fn (mixed $b): bool => is_array($b) && ($b['block'] ?? null) === ProcessFormat::SELECT);

        // Gezählt nur ohne Parameter: Die Auswahl braucht sonst Werte aus dem Startdialog.
        if (is_array($select) && ($definition['params'] ?? []) === []) {
            try {
                $count = app(CommandExecutor::class)->run('record.count', ['table' => (string) ($select['table'] ?? ''), 'where' => (string) ($select['where'] ?? '')], CommandContext::person())->output;
                $number = (int) ($count['count'] ?? $count['at_most'] ?? 0);
                $lines[] = trans_choice('processes.ui.form_assistant.lines.hits', $number, ['count' => $number]);
            } catch (Throwable) {
                // Ungültige Auswahl: Das sagt die Prüfung.
            }
        }

        $trial = (array) (RunProposal::meta($session, 'trial') ?? []);

        if (($trial['hash'] ?? null) === RunProposal::hash($definition) && is_array($trial['trial'] ?? null)) {
            $lines[] = __('processes.ui.form_assistant.lines.trial', ['tried' => (int) ($trial['trial']['tried'] ?? 0), 'ok' => (int) ($trial['trial']['ok'] ?? 0), 'failed' => (int) ($trial['trial']['failed'] ?? 0)]);
        }

        // Zusammenfassung in Sätzen, eingerückt wie im Formular.
        foreach ($definition === [] ? [] : app(ProcessSummary::class)->lines($definition) as $line) {
            $lines[] = ['text' => SummaryText::inline($line), 'depth' => (int) $line['depth']];
        }

        return $lines;
    }
}
