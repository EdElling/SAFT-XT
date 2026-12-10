<?php

declare(strict_types=1);

namespace App\Ai\Tools;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\PersonSchema;
use App\Commands\DataLevel;

/**
 * `schema`: Tabellen und Felder der App, die die Person sehen darf (Stufe 0; Auswahlwerte nach der Einstellung, Stufe 2),
 * auf Wunsch nur bestimmte Tabellen. Nie Datensätze.
 */
final readonly class SchemaTool implements AgentTool
{
    public function __construct(private PersonSchema $schema) {}

    public function name(): string
    {
        return 'schema';
    }

    public function description(): string
    {
        return 'Data model of the current app as the person may see it: tables (name, label, description), fields (name, '
            .'label, type, description, choices if allowed) and links between tables. Never records. Call it before '
            .'naming tables or fields; pass "tables" to get only some tables.';
    }

    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'tables' => ['type' => 'array', 'items' => ['type' => 'string', 'minLength' => 1], 'maxItems' => 20, 'description' => 'technical names or labels of tables; omit for all tables'],
            ],
        ];
    }

    public function dataLevel(): DataLevel
    {
        return DataLevel::Metadata;
    }

    public function modes(): array
    {
        // Auch im Formular-Assistenten der Läufe (B-233): Tabellen, Felder und Formeln sind Stufe 0.
        return [AgentMode::Data, AgentMode::Design];
    }

    public function available(AgentContext $context): bool
    {
        // Eine neue App (Assistent · Gestalten) hat noch keine Tabellen; ihr Kontext steht im Profil.
        // Die Schritte nach dem Datenmodell haben die Tabellen der App im Profil (B-051 P6b.1b): kleine Werkzeugliste.
        return ! ($context->isAppModel() && $context->appId === null) && $context->designStep() === null;
    }

    public function run(array $input, AgentContext $context): ToolOutcome
    {
        $tables = $this->schema->tables($context->user, $context->appId);

        if ($tables === []) {
            return new ToolOutcome('No tables visible to this person in this app.');
        }

        if (! isset($input['tables'])) {
            return new ToolOutcome($this->schema->markdown($context->user, $context->appId));
        }

        // Namen oder Bezeichnungen (in jeder Sprache), ohne Gross-/Kleinschreibung.
        $wanted = array_map(static fn (mixed $t): string => mb_strtolower(trim((string) $t)), (array) $input['tables']);
        $only = [];

        foreach ($tables as $table) {
            $names = [(string) $table['name'], ...array_map('strval', array_values((array) $table['label']))];

            if (array_intersect(array_map('mb_strtolower', $names), $wanted) !== []) {
                $only[] = (string) $table['name'];
            }
        }

        if ($only === []) {
            return new ToolOutcome('No table matches '.json_encode($input['tables'], JSON_UNESCAPED_UNICODE).'. Tables of this app (name: label): '
                .implode('; ', array_map(static fn (array $t): string => $t['name'].': '.implode(' / ', array_map('strval', array_values((array) $t['label']))), $tables)));
        }

        return new ToolOutcome($this->schema->markdown($context->user, $context->appId, $only));
    }
}
