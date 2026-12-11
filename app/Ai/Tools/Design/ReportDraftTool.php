<?php

declare(strict_types=1);

namespace App\Ai\Tools\Design;

use App\Ai\Agent\AgentContext;
use App\Ai\Design\ReportsStep;
use App\Ai\Proposals\AppPartProposal;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Reports\Assistant\AssistantResult;
use App\Reports\Assistant\ReportAssistant;

/**
 * `report_draft`: der Auswertungs-Assistent als Werkzeug (B-051 P6b.1b, Nr. 71, Punkt 9; AI_AGENTS.md §13.7). Aus Titel
 * und Beschreibung baut er eine Auswertung gegen die Tabellen der App, geprüft wie im Editor (Fehler einmal zur
 * Korrektur zurück). Gleicher Titel im Entwurf: er baut sie ausgehend vom bisherigen Stand neu. Das Modell bekommt nur
 * eine Zusammenfassung (Grundtabelle, Anzahl Zeilen, Werte und Filter), nie Daten.
 */
final class ReportDraftTool extends DesignTool
{
    protected function step(): string
    {
        return ReportsStep::KEY;
    }

    public function name(): string
    {
        return 'report_draft';
    }

    public function description(): string
    {
        return 'Have the report assistant of SAFT build one report for the app from a title and a precise description, '
            .'and put it into the draft. With the title of a report already in the draft it rebuilds that one from its '
            .'current state (e.g. "also group by month"). Returns built, a summary, a question of the report assistant or '
            .'a problem, and the check of the whole draft. Pass a question on with ask_user and its options, if any.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['title', 'description'],
            'properties' => [
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                'description' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 1500],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $title = trim((string) $input['title']);
        $description = trim((string) $input['description']);
        $items = AppPartProposal::items($session);
        $index = null;

        foreach ($items as $i => $item) {
            if (mb_strtolower(trim((string) ($item['title'] ?? ''))) === mb_strtolower($title)) {
                $index = $i;
            }
        }

        if ($index === null && count($items) >= ReportsStep::MAX_ITEMS) {
            return new ToolOutcome(['built' => false, 'problem' => __('app_design.reports.errors.too_many', ['max' => ReportsStep::MAX_ITEMS])]);
        }

        try {
            // Das Recht des Schritts (reports.create, assistant.design) ist geprüft; reports.assistant braucht es nicht.
            $result = app(ReportAssistant::class)->propose($context->user, 'Title: '.$title."\nDescription: ".$description, $index === null ? [] : (array) ($items[$index]['state'] ?? []), checkPermission: false);
        } catch (BusinessRuleException $e) {
            return new ToolOutcome(['built' => false, 'problem' => $e->getMessage()]);
        }

        if ($result->status === AssistantResult::QUESTION) {
            // Antworten der Rückfrage gibt der Gestalten-Assistent an ask_user weiter (B-252).
            return new ToolOutcome(['built' => false, 'question' => (string) $result->message, ...($result->options === [] ? [] : ['options' => $result->options])]);
        }

        if ($result->status !== AssistantResult::REPORT || $result->state === null) {
            return new ToolOutcome(['built' => false, 'problem' => (string) ($result->message ?? __('app_designer.reports.failed'))]);
        }

        $item = ['title' => $title, 'description' => $description, 'state' => $result->state, 'summary' => self::summary($result->state)];

        if ($index === null) {
            $items[] = $item;
        } else {
            $items[$index] = $item;
        }

        return new ToolOutcome(['built' => true, 'title' => $title, 'summary' => $item['summary'], ...$this->save($session, $items, $context)]);
    }

    /**
     * Kurzbeschreibung für Modell und Seite: Grundtabelle, Zeilen, Werte, Filter, Darstellung.
     *
     * @param  array<string, mixed>  $state
     */
    public static function summary(array $state): string
    {
        $base = CustomTable::query()->whereKey((int) ($state['base'] ?? 0))->value('name');

        return trans('app_design.reports.summary', [
            'table' => (string) ($base ?? '?'),
            'rows' => count((array) ($state['rows'] ?? [])),
            'values' => count((array) ($state['values'] ?? [])),
            'filters' => count((array) ($state['filters'] ?? [])),
            'visual' => (string) ($state['visual'] ?? 'table'),
        ]);
    }
}
