<?php

declare(strict_types=1);

namespace App\Ai\Proposals;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\ProposalType;
use App\Commands\Card;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\ProcessInstance;
use App\Processes\ProcessFormat;
use App\Processes\ProcessService;
use App\Processes\ProcessValidation;
use App\Processes\ProcessValidator;

/**
 * Vorschlagstyp „Lauf“ (B-051 P6a.1a, ARCHITECTURE Nr. 54, 65, PROCESSES.md §11): eine Definition `saft-process/1` der
 * Art `run` ohne Vorschau, Parameter, Wirkung und Grenzen, entstanden als **Entwurf in Schritten** in der Sitzung
 * (AI_AGENTS.md §13.5). Der Entwurf steht in `assistant_sessions.draft`: eine Auswahl (Block `select` „auswahl“) und ein
 * Block `foreach` („je_treffer“), dessen Schritte das Modell einzeln setzt. Vorgeschlagen wird über
 * ProcessService::propose(): eine Instanz im Zustand „vorgeschlagen“, die die Person freigibt.
 */
final readonly class RunProposal implements ProposalType
{
    public const string KEY = 'process.run';

    /** Kennung des Blocks der Auswahl im Entwurf. */
    public const string SELECT_ID = 'auswahl';

    /** Kennung des Blocks „Je Treffer“ im Entwurf. */
    public const string FOREACH_ID = 'je_treffer';

    /** Name der Treffermenge im Entwurf. */
    public const string HITS = 'treffer';

    public function __construct(private ProcessValidator $validator, private ProcessService $service) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function mode(): AgentMode
    {
        return AgentMode::Data;
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'required' => ['format', 'kind', 'steps'],
            'properties' => [
                'format' => ['type' => 'string', 'enum' => [ProcessFormat::FORMAT]],
                'kind' => ['type' => 'string', 'enum' => [ProcessFormat::RUN]],
                'name' => ['type' => 'object'],
                'description' => ['type' => 'object'],
                'steps' => ['type' => 'array'],
            ],
        ];
    }

    public function validate(array $definition, AgentContext $context): array
    {
        return array_map(static fn (array $error): string => $error['path'].' ['.$error['code'].']: '.$error['message'], $this->check($definition, $context)->errors);
    }

    /** Prüfergebnis mit Pfad und Code je Fehler (für die Werkzeuge des Entwurfs). */
    public function check(array $definition, AgentContext $context): ProcessValidation
    {
        return $this->validator->validate($definition, (int) $context->appId, proposal: true);
    }

    public function card(array $definition, AgentContext $context): Card
    {
        $select = (array) ($definition['steps'][0] ?? []);

        return Card::hits(__('commands.cards.hits', ['table' => (string) ($select['table'] ?? '')]), (string) ($select['table'] ?? ''), (string) ($select['where'] ?? ''));
    }

    /**
     * @param  array{after?: string|null}  $options  `after`: UUID des fertigen Vorgängers (Stufe B)
     *
     * @throws BusinessRuleException
     */
    public function propose(array $definition, AgentContext $context, array $options = []): Card
    {
        $after = isset($options['after']) ? ProcessInstance::query()->where('uuid', (string) $options['after'])->first() : null;
        $session = $context->session();

        if (isset($options['after']) && $after === null) {
            throw new BusinessRuleException(__('processes.errors.after_invalid'), 'processes.after_invalid');
        }

        $instance = $this->service->propose($context->user, (int) $context->appId, $definition, $session, $after);

        return Card::instance($instance->displayName(), $instance->uuid);
    }

    /**
     * Entwurf der Sitzung als Definition; leer, solange keine Auswahl gesetzt ist.
     *
     * @return array<string, mixed>
     */
    public static function draft(?AssistantSession $session): array
    {
        $draft = (array) ($session->draft ?? []);

        return ($draft['type'] ?? null) === self::KEY ? (array) ($draft['definition'] ?? []) : [];
    }

    /** @param  array<string, mixed>  $definition */
    public static function store(AssistantSession $session, array $definition): void
    {
        $session->forceFill(['draft' => ['type' => self::KEY, 'definition' => $definition]])->saveQuietly();
    }

    /**
     * Auswahl setzen: Name, Beschreibung, Tabelle, Bedingung, Sortierung und Verhalten bei Fehlern. Die Schritte je Treffer
     * bleiben, solange die Tabelle dieselbe ist.
     *
     * @param  array<string, mixed>  $current  bisheriger Entwurf
     * @param  array<string, mixed>  $input  Eingabe von `draft_select`
     * @return array<string, mixed>
     */
    public static function withSelection(array $current, array $input): array
    {
        $locale = app()->getLocale();
        $previous = (array) ($current['steps'][0] ?? []);
        $do = ($previous['table'] ?? null) === $input['table'] ? (array) (($current['steps'][1] ?? [])['do'] ?? []) : [];
        $select = ['id' => self::SELECT_ID, 'block' => ProcessFormat::SELECT, 'table' => (string) $input['table'], 'as' => self::HITS];

        if (trim((string) ($input['where'] ?? '')) !== '') {
            $select['where'] = trim((string) $input['where']);
        }

        if (($input['order'] ?? []) !== []) {
            $select['order'] = array_values((array) $input['order']);
        }

        $definition = [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RUN,
            'name' => [$locale => (string) $input['name']],
            'steps' => [
                $select,
                ['id' => self::FOREACH_ID, 'block' => ProcessFormat::FOREACH, 'in' => '@'.self::HITS, 'on_error' => (string) ($input['on_error'] ?? 'continue'), 'do' => $do],
            ],
        ];

        if (trim((string) ($input['description'] ?? '')) !== '') {
            $definition['description'] = [$locale => trim((string) $input['description'])];
        }

        return $definition;
    }

    /**
     * Einen Schritt je Treffer hinzufügen (am Ende oder vor `before`), ersetzen oder entfernen, jeweils über die Kennung.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $input  Eingabe von `draft_step`
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException mit Code für das Modell
     */
    public static function withStep(array $definition, array $input): array
    {
        if (! isset($definition['steps'][1]) || ($definition['steps'][1]['block'] ?? null) !== ProcessFormat::FOREACH) {
            throw new BusinessRuleException('Set the selection with draft_select first.', 'assistant.draft_missing');
        }

        $do = array_values((array) ($definition['steps'][1]['do'] ?? []));
        $id = (string) $input['id'];
        $index = array_search($id, array_map(static fn (mixed $block): ?string => is_array($block) ? ($block['id'] ?? null) : null, $do), true);
        $block = isset($input['block']) ? [...(array) $input['block'], 'id' => $id] : null;

        switch ($input['action']) {
            case 'remove':
            case 'replace':
                if ($index === false) {
                    throw new BusinessRuleException("There is no step \"{$id}\".", 'assistant.step_unknown');
                }

                if ($input['action'] === 'remove') {
                    array_splice($do, $index, 1);
                } else {
                    $do[$index] = $block ?? throw new BusinessRuleException('"block" is missing.', 'assistant.block_missing');
                }

                break;

            default:
                if ($index !== false) {
                    throw new BusinessRuleException("The step \"{$id}\" exists already; use replace.", 'assistant.step_exists');
                }

                $block ?? throw new BusinessRuleException('"block" is missing.', 'assistant.block_missing');
                $before = isset($input['before']) ? array_search((string) $input['before'], array_column($do, 'id'), true) : false;

                if ($before === false) {
                    $do[] = $block;
                } else {
                    array_splice($do, $before, 0, [$block]);
                }
        }

        $definition['steps'][1]['do'] = $do;

        return $definition;
    }
}
