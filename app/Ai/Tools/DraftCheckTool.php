<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\AiConfig;
use App\Ai\Proposals\RunProposal;
use App\Commands\DataLevel;
use App\Commands\ModelView;
use App\Exceptions\BusinessRuleException;
use App\Processes\ProcessFormat;
use App\Processes\ProcessService;
use App\Processes\ProcessTrial;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * `draft_check`: der ganze Entwurf mit Prüfergebnis und, wenn er gültig ist, einem Probelauf über die ersten Treffer
 * (ProcessTrial, alles zurückgerollt). Das Modell sieht Anzahlen (mit Schwelle) und Fehler als Code, Feld und Anzahl, nie
 * Werte (Nr. 53, PROCESSES.md Frage 24). Im Formular-Assistenten der Läufe (B-233) gelten die Vorgaben der Parameter;
 * braucht ein Parameter einen Wert, den erst der Startdialog fragt (etwa „Datensatz“), entfällt der Probelauf
 * (`trial_skipped`). Das Ergebnis mit den genauen Zahlen hält SAFT im Entwurf für die Person, das Modell sieht Stufe 0.
 */
final class DraftCheckTool extends DraftTool
{
    public function __construct(
        RunProposal $proposal,
        private readonly ProcessTrial $trial,
        private readonly ModelView $view,
        private readonly AiConfig $config,
        private readonly ProcessService $service,
    ) {
        parent::__construct($proposal);
    }

    public function name(): string
    {
        return 'draft_check';
    }

    public function description(): string
    {
        return 'Check the whole draft and, when it is valid, make a trial run of its steps on the first hits; nothing is '
            .'kept and nobody is notified. A process is tried up to its first wait point ("waiting": true); what comes '
            .'after is only checked. Returns the draft, the check result, the number of hits and the trial result: '
            .'how many hits went through, how many failed, the errors as code, field and count, how many emails would go '
            .'out ("mails"; none is sent) and which files would be made ("files"; none is kept).';
    }

    public function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'properties' => []];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $definition = RunProposal::draft($this->session($context));

        if ($definition === []) {
            throw new BusinessRuleException('There is no draft; start it with draft_select or draft_process.', 'assistant.draft_missing');
        }

        $content = ['draft' => $definition, ...$this->checked($definition, $context)];

        if (! $content['valid']) {
            return new ToolOutcome($content);
        }

        // Für einen Datensatz gestartet (Nr. 87): Im Gespräch gibt es keinen Datensatz, also nur die Prüfung.
        if ($context->draftKind() === ProcessFormat::PROCESS && (($definition['trigger']['on'] ?? null) === ProcessFormat::ON_RECORD)) {
            return new ToolOutcome([...$content, 'trial_skipped' => 'The process starts for a record, and there is none here. The check above is complete; there is no trial run.']);
        }

        if ($context->draftKind() !== null) {
            try {
                $params = $this->service->params(array_values(array_filter((array) ($definition['params'] ?? []), 'is_array')), [], CarbonImmutable::now());
            } catch (Throwable) {
                return new ToolOutcome([...$content, 'trial_skipped' => 'A parameter has no default value; the start dialog asks for it. The check above is complete; there is no trial run.']);
            }

            // Eine Vorschau hielte den Probelauf an; sie wirkt nicht auf die Treffer.
            $tried = $definition;
            $tried['steps'] = array_values(array_filter((array) ($definition['steps'] ?? []), static fn (mixed $b): bool => ! is_array($b) || ($b['block'] ?? null) !== ProcessFormat::PREVIEW));
            $result = $this->trial->draft($context->user, (int) $context->appId, $tried, $params);
            RunProposal::store($this->session($context), $definition, extra: ['trial' => ['hash' => RunProposal::hash($definition), ...$result]]);
        } else {
            $result = $this->trial->draft($context->user, (int) $context->appId, $definition, RunProposal::boundParams($context));
        }

        $table = (string) ($definition['steps'][0]['table'] ?? '');
        // Personenbezogen auch über die Tabellen, aus denen die Bedingungen lesen (Nr. 62).
        $reads = $this->proposal->check($definition, $context)->derivedEffect()->tables();

        return new ToolOutcome([...$content, ...$this->view->projectWith(self::schema(), ['table' => $table, 'reads' => $reads, ...$result], $context->maxLevel, $this->config->personalThreshold())]);
    }

    /**
     * Ausgabeschema für den Projektor: Anzahlen Stufe 1 mit Schwelle, Codes Stufe 0.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        $count = ['type' => 'integer', DataLevel::KEYWORD => 1, ModelView::COUNT => true];
        $level0 = [DataLevel::KEYWORD => 0];

        return ['type' => 'object', 'properties' => [
            'table' => ['type' => 'string', ...$level0],
            'reads' => ['type' => 'array', ...$level0, 'items' => ['type' => 'string', ...$level0]],
            'hits' => $count,
            'trial' => ['type' => 'object', ...$level0, 'properties' => [
                'tried' => $count, 'ok' => $count, 'failed' => $count, 'records' => $count,
                'stopped' => ['type' => 'boolean', ...$level0],
                'waiting' => ['type' => 'boolean', ...$level0],
                // Was hinausginge und welche Dateien entstünden (B-051 P6a.2b): gezählt, nicht versandt, nicht behalten.
                // Adressen, keine Datensätze: ohne Schwelle für Personendaten.
                'mails' => ['type' => 'integer', DataLevel::KEYWORD => 1],
                'files' => ['type' => 'array', ...$level0, 'items' => ['type' => 'object', ...$level0, 'properties' => [
                    'block' => ['type' => 'string', ...$level0], 'kind' => ['type' => 'string', ...$level0], 'name' => ['type' => 'string', ...$level0], 'count' => $count,
                ]]],
                'errors' => ['type' => 'array', ...$level0, 'items' => ['type' => 'object', ...$level0, 'properties' => [
                    'code' => ['type' => 'string', ...$level0], 'field' => ['type' => ['string', 'null'], ...$level0], 'count' => $count,
                ]]],
            ]],
        ]];
    }
}
