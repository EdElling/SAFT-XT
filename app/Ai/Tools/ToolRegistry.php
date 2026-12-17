<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Commands\DataLevel;

/**
 * Werkzeuge des Assistenten (AI_AGENTS.md V2, §13.2): gefiltert nach Modus, dann Recht (available()), dann Datenstufe.
 * Ein Werkzeug über der Höchststufe existiert für das Modell nicht (Nr. 55).
 */
final class ToolRegistry
{
    /** @var list<class-string<AgentTool>> */
    public const array TOOLS = [
        SchemaTool::class,
        PagesTool::class,
        ValidateTool::class,
        RecordCountTool::class,
        RecordStatisticsTool::class,
        ChooseRecordTool::class,
        AppObjectsTool::class,
        DraftSelectTool::class,
        DraftProcessTool::class,
        DraftTriggerTool::class,
        FormDraftSelectTool::class,
        DraftParamsTool::class,
        DraftStepTool::class,
        DraftCheckTool::class,
        Rules\RuleTriggerTool::class,
        Rules\RuleStepTool::class,
        Rules\RuleCheckTool::class,
        RequestReplyTool::class,
        ProposeProcessTool::class,
        ProcessStatusTool::class,
        ProcessPauseTool::class,
        Model\ModelAppTool::class,
        Model\ModelTableTool::class,
        Model\ModelFieldTool::class,
        Model\ModelCheckTool::class,
        Model\ProposeModelTool::class,
        Design\ReportDraftTool::class,
        Design\ReportRemoveTool::class,
        Design\MenuSetTool::class,
        Design\MenuRemoveTool::class,
        Design\RoleSetTool::class,
        Design\RoleRemoveTool::class,
        Design\PatternSetTool::class,
        Design\PatternRemoveTool::class,
        Design\GroupSetTool::class,
        Design\GroupRemoveTool::class,
        Design\AutomationOpenTool::class,
        Design\AutomationTakeTool::class,
        Design\AutomationRemoveTool::class,
        Design\StartRightSetTool::class,
        Design\StartRightRemoveTool::class,
        Design\TemplateDraftTool::class,
        Design\TemplateRemoveTool::class,
        Design\DesignCheckTool::class,
        Design\ProposeDesignTool::class,
        AskUserTool::class,
    ];

    /** @return array<string, AgentTool> Name => Werkzeug */
    public function for(AgentContext $context, DataLevel $maxLevel): array
    {
        $tools = [];

        foreach (self::TOOLS as $class) {
            $tool = app($class);

            if (in_array($context->mode, $tool->modes(), true) && $tool->dataLevel()->value <= $maxLevel->value && $tool->available($context)) {
                $tools[$tool->name()] = $tool;
            }
        }

        return $tools;
    }
}
