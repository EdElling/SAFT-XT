<?php

declare(strict_types=1);

namespace App\Ai\Agent;

use App\Ai\Agent\Blocks\TextBlock;
use App\Ai\Agent\Blocks\ToolResultBlock;
use App\Ai\Agent\Blocks\ToolUseBlock;
use App\Ai\Tools\AgentTool;
use App\Ai\Tools\AskUserTool;
use App\Ai\Tools\ToolRegistry;
use App\Commands\Schema\SchemaValidator;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantMessage;
use App\Models\AssistantSession;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Die Werkzeugschleife des Assistenten (ARCHITECTURE Nr. 57, AI_AGENTS.md V1): SAFT treibt „Modell → Werkzeuge →
 * Modell“. Ein Schritt ist eine Anfrage an das Modell und die Ausführung seiner Werkzeugaufrufe; die Arbeit
 * (AssistantTurnWork) ruft Schritte, bis die Runde endet. Zwischen den Aufrufen: Eingabe gegen das Schema prüfen, Rechte
 * prüft das Werkzeug (Nr. 56), Grenzen zählen (V11). Jede Nachricht wird sofort gespeichert, damit eine unterbrochene
 * Runde mit dem nächsten Schritt weitergeht.
 */
final class AgentLoop
{
    public function __construct(
        private readonly AgentClient $client,
        private readonly ToolRegistry $registry,
        private readonly SchemaValidator $validator,
    ) {}

    public function model(): string
    {
        return $this->client->model();
    }

    /** @param  array{calls: int, tools: int, in: int, out: int, cache: int}  $state */
    public function step(AssistantSession $session, AgentContext $context, AgentProfile $profile, array $state): LoopStep
    {
        $maxCalls = (int) config('ai.agent.max_model_calls', 8);

        if ($state['calls'] >= $maxCalls) {
            return $this->fail($session, $state, __('assistant_chat.errors.limit'));
        }

        $tools = $this->registry->for($context, $profile->maxDataLevel($context));
        $system = $profile->system($context);

        if ($state['calls'] === $maxCalls - 1) {
            $system[] = ['text' => 'This is your last step in this turn: answer now from what you have, without calling tools.'];
        }

        try {
            $reply = $this->client->turn(
                $system,
                array_values(array_map(static fn (AgentTool $t): ToolDefinition => new ToolDefinition($t->name(), $t->description(), $t->inputSchema()), $tools)),
                $this->history($session),
            );
        } catch (BusinessRuleException $e) {
            return $this->fail($session, $state, $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('Assistent: Anfrage fehlgeschlagen', ['error' => $e->getMessage()]);

            return $this->fail($session, $state, __('assistant.errors.failed'));
        }

        $usage = $reply->usage();
        $session->addUsage($usage);
        $state = [
            'calls' => $state['calls'] + 1,
            'tools' => $state['tools'],
            'in' => $state['in'] + $usage['in'],
            'out' => $state['out'] + $usage['out'],
            'cache' => $state['cache'] + $usage['cache'],
        ];

        if ($reply->stopReason === AgentReply::REFUSAL) {
            return $this->fail($session, $state, __('assistant.errors.refused'));
        }

        if ($reply->stopReason === AgentReply::MAX_TOKENS) {
            return $this->fail($session, $state, __('assistant.errors.truncated'));
        }

        $uses = $reply->message->toolUses();

        if ($uses === [] && trim($reply->message->text()) === '') {
            return $this->fail($session, $state, __('assistant.errors.refused'));
        }

        $stored = $session->assistant_messages()->create([
            'role' => AgentMessage::ASSISTANT,
            'blocks' => $reply->message->toArray()['blocks'],
            'kind' => $uses === [] ? AssistantMessage::ANSWER : null,
            'model' => $this->client->model(),
            'tokens_in' => $usage['in'],
            'tokens_out' => $usage['out'],
            'tokens_cache' => $usage['cache'],
        ]);

        if ($uses === []) {
            return new LoopStep(true, $state, AssistantMessage::ANSWER, __('assistant_chat.work.answer'));
        }

        $results = [];
        $asked = false;

        foreach ($uses as $use) {
            $state['tools']++;
            $results[] = $this->run($use, $tools, $context, $state['tools']);
            $asked = $asked || ($use->name === AskUserTool::NAME && ! end($results)->isError);
        }

        $session->assistant_messages()->create([
            'role' => AgentMessage::USER,
            'blocks' => array_map(static fn (ToolResultBlock $r): array => $r->toArray(), $results),
        ]);

        if ($asked) {
            $stored->update(['kind' => AssistantMessage::QUESTION]);

            return new LoopStep(true, $state, AssistantMessage::QUESTION, __('assistant_chat.work.question'));
        }

        return new LoopStep(false, $state);
    }

    /** @param  array<string, AgentTool>  $tools */
    private function run(ToolUseBlock $use, array $tools, AgentContext $context, int $count): ToolResultBlock
    {
        $error = static fn (string $code, string $message): ToolResultBlock => new ToolResultBlock(
            $use->id,
            (string) json_encode(['error' => $code, 'message' => $message], JSON_UNESCAPED_UNICODE),
            true,
            $use->name,
        );

        if ($count > (int) config('ai.agent.max_tool_calls', 20)) {
            return $error('limit', 'Too many tool calls in this turn; answer with what you have.');
        }

        $tool = $tools[$use->name] ?? null;

        if ($tool === null) {
            return $error('unknown_tool', 'There is no tool "'.$use->name.'".');
        }

        $input = $this->validator->withDefaults($tool->inputSchema(), $use->input);
        $problems = $this->validator->validate($tool->inputSchema(), $input);

        if ($problems !== []) {
            return $error('invalid_input', implode('; ', $problems));
        }

        try {
            return new ToolResultBlock($use->id, $tool->run((array) $input, $context)->text(), false, $use->name);
        } catch (AuthorizationException $e) {
            return $error('forbidden', $e->getMessage());
        } catch (BusinessRuleException $e) {
            return $error($e->errorCode, $e->getMessage());
        } catch (Throwable $e) {
            Log::warning('Assistent: Werkzeug fehlgeschlagen', ['tool' => $use->name, 'error' => $e->getMessage()]);

            return $error('failed', 'The tool failed.');
        }
    }

    /**
     * Verlauf für das Modell: die letzten Fragen der Sitzung samt Werkzeugaufrufen und -ergebnissen; Fehlermeldungen von
     * SAFT gehen nicht mit. Beginnt immer bei einer Frage der Person, damit kein Werkzeugergebnis ohne Aufruf bleibt.
     *
     * @return list<AgentMessage>
     */
    private function history(AssistantSession $session): array
    {
        $messages = $session->messages()->where(static fn ($q) => $q->whereNull('kind')->orWhere('kind', '<>', AssistantMessage::ERROR))->get();
        $starts = [];

        foreach ($messages as $i => $message) {
            $blocks = (array) $message->blocks;

            if ($message->role === AgentMessage::USER && ($blocks[0]['type'] ?? null) === TextBlock::TYPE) {
                $starts[] = $i;
            }
        }

        $from = $starts === [] ? 0 : $starts[max(0, count($starts) - (int) config('ai.agent.history_turns', 10))];

        return $messages->slice($from)->map(static fn (AssistantMessage $m): AgentMessage => $m->toAgentMessage())->values()->all();
    }

    /** @param  array{calls: int, tools: int, in: int, out: int, cache: int}  $state */
    private function fail(AssistantSession $session, array $state, string $message): LoopStep
    {
        $session->assistant_messages()->create([
            'role' => AgentMessage::ASSISTANT,
            'blocks' => [(new TextBlock($message))->toArray()],
            'kind' => AssistantMessage::ERROR,
        ]);

        return new LoopStep(true, $state, AssistantMessage::ERROR, $message);
    }
}
