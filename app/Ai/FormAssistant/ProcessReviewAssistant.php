<?php

declare(strict_types=1);

namespace App\Ai\FormAssistant;

use App\Ai\Agent\ProcessReviewProfile;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\AssistantSession;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\EffectTargets;
use App\Processes\ProcessFormat;
use App\Processes\ProcessRequests;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\SummaryText;
use App\Settings\AppSettings;
use App\Work\WorkService;
use Illuminate\Support\Facades\Lang;
use Throwable;

/**
 * Prüf-Assistent für Anträge „für alle“ (B-051 P6b.2b, ARCHITECTURE Nr. 101): eine Sitzung im Modus Gestalten mit dem
 * Kontext `{assistant: process_review, subject, version}` in der App des beantragten Laufs, Runden als Arbeit wie bei
 * den Formular-Assistenten (Nr. 69, 100). Es gibt keinen Entwurf und kein „Übernehmen“ in einen Editor: Gegenstand ist
 * die eingefrorene Version des Antrags, das Profil liest sie bei jeder Runde neu. In der Sitzung steht nur die
 * vorgeschlagene Begründung. Fragen darf, wer über den Antrag entscheiden darf (ProcessRequests::canDecide) und das
 * Recht *KI-Assistent: Automatisierung* in der App hat; entschieden wird mit den Knöpfen der Seite (Nr. 66).
 */
final class ProcessReviewAssistant extends LoopFormAssistant
{
    /** Art des Entwurfs der Sitzung: nur die vorgeschlagene Begründung. */
    private const string DRAFT = 'process_review';

    public function __construct(AiConfig $config, AppSettings $settings, WorkService $work, private readonly RunProposal $proposal)
    {
        parent::__construct($config, $settings, $work);
    }

    /** Darf die Person diesen Antrag im Gespräch prüfen? */
    public function allowed(?User $user, ProcessDefinition $definition): bool
    {
        return $user instanceof User && $definition->request_version !== null
            && ProcessRequests::canDecide($user, $definition) && $this->availableFor($user, (int) $definition->app_id);
    }

    /**
     * Frage zum Antrag; ohne Sitzung beginnt eine neue. Nach der Entscheidung bleibt das Gespräch lesbar, neue Fragen
     * gehen nicht mehr.
     *
     * @throws BusinessRuleException mit einer Meldung für die Anzeige
     */
    public function review(User $user, ?AssistantSession $session, ProcessDefinition $definition, string $prompt): AssistantSession
    {
        if (! $this->allowed($user, $definition)) {
            throw new BusinessRuleException(__('assistant.errors.not_available'));
        }

        if (! $definition->hasOpenRequest()) {
            throw new BusinessRuleException(__('processes.ui.review_assistant.closed'));
        }

        $appId = (int) $definition->app_id;
        $session = $this->begin($user, $session, $appId, $prompt, ['subject' => (string) $definition->id, 'version' => (string) $definition->request_version]);

        return $this->startTurn($user, $session, $appId, $prompt);
    }

    /** Letztes Gespräch der Person zu diesem Antrag (ein neuer Antrag mit anderer Version beginnt ein neues). */
    public function latestFor(User $user, ProcessDefinition $definition): ?AssistantSession
    {
        return $this->query($user)->where('context->subject', (string) $definition->id)
            ->where('context->version', (string) $definition->request_version)->latest('updated_at')->latest('id')->first();
    }

    /** Vom Assistenten vorgeschlagene Begründung fürs Ablehnen; null ohne Vorschlag. */
    public function reply(?AssistantSession $session): ?string
    {
        $draft = (array) ($session->draft ?? []);
        $reply = ($draft['type'] ?? null) === self::DRAFT ? ($draft['reply'] ?? null) : null;

        return is_string($reply) && $reply !== '' ? $reply : null;
    }

    /** Begründung hinterlegen (Werkzeug `request_reply`). */
    public static function storeReply(AssistantSession $session, string $reply): void
    {
        $session->forceFill(['draft' => ['type' => self::DRAFT, 'reply' => mb_substr($reply, 0, ProcessRequests::MAX_TEXT)]])->saveQuietly();
    }

    /**
     * Zeilen von SAFT unter der Antwort, mit den Rechten der prüfenden Person: Prüfung als Lauf für alle, die
     * abgeleitete Wirkung, heikle Schritte, Treffer jetzt, die Grenze und die Zusammenfassung in Sätzen. Das Modell
     * sieht davon nichts.
     *
     * @return list<string|array{text: string, depth: int}>
     */
    public function requestLines(ProcessDefinition $definition): array
    {
        $document = $definition->versions()->where('version', $definition->request_version)->first()?->document() ?? [];

        if ($document === []) {
            return [];
        }

        $lang = 'processes.ui.review_assistant.lines.';
        $appId = (int) $definition->app_id;
        $errors = count($this->proposal->formCheck($document, $appId, false)->errors);
        $lines = [$errors === 0 ? __($lang.'valid') : trans_choice($lang.'errors', $errors, ['count' => $errors])];

        $targets = new EffectTargets($appId);
        $effect = array_map(static fn (array $entry): string => ProcessDefinitionForm::effectLabel($entry, $targets), (array) ($this->proposal->formDocument($document, $appId, false)['effect'] ?? []));

        if ($effect !== []) {
            $lines[] = __($lang.'effect', ['effect' => implode('; ', $effect)]);
        }

        $risky = array_values(array_unique(array_map(static function (array $step): string {
            $key = 'processes.ui.commands.'.str_replace('.', '_', $step['command']);

            return Lang::has($key) ? (string) __($key) : $step['command'];
        }, app(ProcessService::class)->risky($document))));

        if ($risky !== []) {
            $lines[] = __($lang.'risky', ['steps' => implode(', ', $risky)]);
        }

        $select = collect((array) ($document['steps'] ?? []))->first(static fn (mixed $b): bool => is_array($b) && ($b['block'] ?? null) === ProcessFormat::SELECT);

        // Gezählt nur ohne Parameter: Die Auswahl braucht sonst Werte aus dem Startdialog.
        if (is_array($select) && ($document['params'] ?? []) === []) {
            try {
                $count = app(CommandExecutor::class)->run('record.count', ['table' => (string) ($select['table'] ?? ''), 'where' => (string) ($select['where'] ?? '')], CommandContext::person())->output;
                $number = (int) ($count['count'] ?? $count['at_most'] ?? 0);
                $lines[] = trans_choice($lang.'hits', $number, ['count' => $number]);
            } catch (Throwable) {
                // Ungültige Auswahl oder kein Recht an der Tabelle: Das sagt die Prüfung.
            }
        }

        if (($limit = ((array) ($document['limits'] ?? []))['max_records'] ?? null) !== null) {
            $lines[] = trans_choice($lang.'limit', (int) $limit, ['count' => (int) $limit]);
        }

        foreach (app(ProcessSummary::class)->lines($document) as $line) {
            $lines[] = ['text' => SummaryText::inline($line), 'depth' => (int) $line['depth']];
        }

        return $lines;
    }

    protected function assistant(): string
    {
        return ProcessReviewProfile::ASSISTANT;
    }

    /** Kein Entwurf: nichts wartet auf „Übernehmen“. */
    protected function draft(?AssistantSession $session): array
    {
        return [];
    }

    protected function store(AssistantSession $session, array $definition, array $extra): void {}

    protected function meta(?AssistantSession $session, string $key): mixed
    {
        return null;
    }

    protected function document(AssistantSession $session, array $definition): array
    {
        return $definition;
    }

    public function lines(AssistantSession $session): array
    {
        return [];
    }
}
