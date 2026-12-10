<?php

declare(strict_types=1);

namespace App\Ai\Tools\Model;

use App\Ai\Agent\AgentContext;
use App\Ai\Proposals\AppModelProposal;
use App\Ai\Tools\ToolOutcome;
use App\Exceptions\BusinessRuleException;

/** `model_app`: Name, Beschreibung, Präfix und Symbol einer neuen App setzen (B-051 P6b.1a). */
final class ModelAppTool extends ModelTool
{
    public function name(): string
    {
        return 'model_app';
    }

    public function description(): string
    {
        return 'Set name, description, prefix and icon of the new app; only given properties change. Only for a new app. '
            .'Returns the check result of the whole draft.';
    }

    public function available(AgentContext $context): bool
    {
        return parent::available($context) && $context->appId === null;
    }

    public function inputSchema(): array
    {
        return AppModelProposal::appSchema();
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        if ($context->appId !== null) {
            throw new BusinessRuleException('The app exists already; its name, prefix and icon are changed on the page of the app, not here.', 'assistant.app_exists');
        }

        $session = $this->session($context);
        $model = AppModelProposal::draft($session);
        $app = (array) ($model['app'] ?? []);

        foreach (['name', 'description'] as $key) {
            if (isset($input[$key])) {
                $app[$key] = [...(array) ($app[$key] ?? []), ...array_filter((array) $input[$key], static fn (mixed $v): bool => is_string($v) && trim($v) !== '')];
            }
        }

        foreach (['prefix', 'icon'] as $key) {
            if (isset($input[$key])) {
                $app[$key] = trim((string) $input[$key]);
            }
        }

        $model['app'] = $app;

        return new ToolOutcome($this->save($session, $model, $context));
    }
}
