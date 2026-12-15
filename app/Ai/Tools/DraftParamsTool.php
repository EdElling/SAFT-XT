<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Proposals\RunProposal;
use App\Exceptions\BusinessRuleException;
use App\Processes\ProcessFormat;

/**
 * `draft_params` im Formular-Assistenten der Läufe (B-233): Parameter des Laufs setzen oder entfernen, die der Startdialog
 * abfragt (Datum, Zahl, Text, Ja/Nein, Datensatz). Was bei jedem Start anders ist, gehört in einen Parameter statt als
 * fester Wert in eine Bedingung; einen bestimmten Datensatz wählt die Person im Startdialog (Parameter „Datensatz“ ohne
 * Vorgabe, wie beim Speichern, B-228).
 */
final class DraftParamsTool extends DraftTool
{
    public function name(): string
    {
        return 'draft_params';
    }

    public function modes(): array
    {
        return [AgentMode::Design];
    }

    public function description(): string
    {
        return 'Set or remove one parameter of the run by its name; the start dialog asks the person for it. Use '
            .'param(name) in conditions and values, param(name).field for a field of a record parameter, and id = '
            .'param(name) for exactly the chosen record of the table of the run. Types: date, number, text, boolean and '
            .'record (with "table"; never a default: the person chooses the record when starting). A default is a '
            .'formula constant, e.g. today() or add_days(today(), -30) for dates. Returns the check result.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['action', 'name'],
            'additionalProperties' => false,
            'properties' => [
                'action' => ['type' => 'string', 'enum' => ['set', 'remove']],
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 64, 'description' => 'lower case letters, digits and _, e.g. stichtag'],
                'type' => ['type' => 'string', 'enum' => ProcessFormat::PARAM_TYPES],
                'label' => ['type' => 'string', 'maxLength' => 80, 'description' => 'label in the language of the person'],
                'table' => ['type' => 'string', 'description' => 'for type record: the table of the record'],
                'default' => ['type' => 'string', 'maxLength' => 200],
                'required' => ['type' => 'boolean'],
            ],
        ];
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $session = $this->session($context);
        $definition = RunProposal::draft($session);

        if ($definition === []) {
            throw new BusinessRuleException('There is no draft; start it with draft_select (a run) or draft_trigger (a process).', 'assistant.draft_missing');
        }

        $name = (string) $input['name'];
        $params = array_values(array_filter((array) ($definition['params'] ?? []), 'is_array'));
        $index = array_search($name, array_map(static fn (array $p): ?string => isset($p['name']) ? (string) $p['name'] : null, $params), true);

        if ($input['action'] === 'remove') {
            if ($index === false) {
                throw new BusinessRuleException("There is no parameter \"{$name}\".", 'assistant.param_unknown');
            }

            array_splice($params, $index, 1);
        } else {
            $type = (string) ($input['type'] ?? ($index === false ? '' : ($params[$index]['type'] ?? '')));

            if ($type === '') {
                throw new BusinessRuleException('"type" is missing.', 'assistant.param_type_missing');
            }

            $previous = $index === false ? [] : $params[$index];
            $param = [...$previous, 'name' => $name, 'type' => $type];
            $label = trim((string) ($input['label'] ?? ''));

            if ($label !== '') {
                $param['label'] = [...(is_array($previous['label'] ?? null) ? $previous['label'] : []), app()->getLocale() => $label];
            }

            foreach (['table', 'default', 'required'] as $key) {
                if (array_key_exists($key, $input)) {
                    $param[$key] = $input[$key];
                }
            }

            if ($type === ProcessFormat::RECORD_PARAM) {
                unset($param['default']);
                $param['required'] = true;
            } else {
                unset($param['table'], $param['display']);
            }

            $index === false ? $params[] = $param : $params[$index] = $param;
        }

        if ($params === []) {
            unset($definition['params']);
        } else {
            $definition['params'] = array_values($params);
        }

        RunProposal::store($session, $definition);

        return new ToolOutcome([...$this->checkedWhileBuilding($definition, $context), 'params' => array_column($params, 'name')]);
    }
}
