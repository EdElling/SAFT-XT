<?php

declare(strict_types=1);

namespace App\Ai\Proposals;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\ProposalType;
use App\Apps\Designer\DraftCompiler;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangePlanner;
use App\Apps\Update\ChangeStep;
use App\Commands\Card;
use App\Commands\CardKind;
use App\DynamicData\Assistant\TableProposalSchema;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AssistantSession;

/**
 * Vorschlagstyp „Datenmodell“ des Assistenten · Gestalten (B-051 P6b.1a, AI_AGENTS.md §13.8 Anforderung 2,
 * ARCHITECTURE Nr. 54): Der Entwurf in der Sitzung ist das knappe Format des App-Designers (`app`, `tables`, dazu
 * `fields` je vorhandener Tabelle beim Ergänzen). Der `DraftCompiler` prüft ihn vollständig; beim Ergänzen rechnet der
 * Änderungsplan den Weg vom Stand der App dorthin und lässt nur Hinzufügen zu (APPS.md §7.1.4). Vorschlagen friert
 * Entwurf, Definition und Schritte des Plans in der Sitzung ein; angewendet wird erst, wenn die Person auf der Seite
 * „App gestalten“ erzeugt bzw. ergänzt, und nur, wenn der Plan dann noch derselbe ist.
 */
final readonly class AppModelProposal implements ProposalType
{
    public const string KEY = 'app_model';

    public function __construct(private DraftCompiler $compiler, private ChangePlanner $planner) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function mode(): AgentMode
    {
        return AgentMode::Design;
    }

    public function schema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'app' => self::appSchema(),
                'tables' => ['type' => 'array', 'items' => self::tableSchema()],
                'fields' => ['type' => 'object'],
            ],
        ];
    }

    public function validate(array $definition, AgentContext $context): array
    {
        return $this->compile($definition, $context)['problems'];
    }

    /**
     * Entwurf prüfen: neue App über den Compiler samt Installationsanalyse, Ergänzung über den Compiler und den
     * Änderungsplan (nur Hinzufügen).
     *
     * @param  array<string, mixed>  $model
     * @return array{definition: array<string, mixed>|null, problems: list<string>, warnings: list<string>, plan: ChangePlan|null}
     */
    public function compile(array $model, AgentContext $context): array
    {
        $app = $context->appId === null ? null : App::query()->find($context->appId);

        if ($app === null) {
            return [...$this->compiler->compile(['app' => (array) ($model['app'] ?? []), 'tables' => (array) ($model['tables'] ?? []), 'menus' => []]), 'plan' => null];
        }

        $compiled = $this->compiler->compileExtension($app, ['tables' => (array) ($model['tables'] ?? []), 'fields' => (array) ($model['fields'] ?? [])], $context->user);

        if ($compiled['definition'] === null) {
            return [...$compiled, 'plan' => null];
        }

        $plan = $this->planner->plan($app, $compiled['definition'], $context->user);
        $problems = $plan->blockers;

        foreach ($plan->steps as $step) {
            if (! self::isAddition($step)) {
                $problems[] = __('app_designer.errors.only_additions', ['step' => $step->label]);
            } elseif ($step->blocked !== null) {
                $problems[] = $step->label.': '.$step->blocked;
            }
        }

        return ['definition' => $compiled['definition'], 'problems' => array_values(array_unique($problems)), 'warnings' => [], 'plan' => $plan];
    }

    /**
     * Erlaubt beim Ergänzen: Anlegen, und an vorhandenen Tabellen nur neue Detailverweise (eine neue Kind-Tabelle). Ohne
     * Ausgangsstand meldet der Plan jede Abweichung als Konflikt; das ändert nichts daran, dass nur hinzukommt.
     */
    public static function isAddition(ChangeStep $step): bool
    {
        if ($step->action === ChangeStep::CREATE) {
            return true;
        }

        if ($step->kind !== 'table' || $step->action !== ChangeStep::UPDATE) {
            return false;
        }

        foreach ($step->changes as $change) {
            if ($change['attr'] !== 'details' || array_diff((array) $change['from'], (array) $change['to']) !== []) {
                return false;
            }
        }

        return $step->changes !== [];
    }

    public function card(array $definition, AgentContext $context): Card
    {
        return new Card(CardKind::ChangePlan, __('app_designer.model.card'), ['proposal' => self::hash($definition)]);
    }

    /**
     * Den geprüften Entwurf einfrieren (Nr. 54): Entwurf, Hash und die Schritte des Plans in der Sitzung.
     *
     * @throws BusinessRuleException mit den Problemen, wenn der Entwurf nicht gültig ist
     */
    public function propose(array $definition, AgentContext $context, array $options = []): Card
    {
        $session = $context->session() ?? throw new BusinessRuleException('There is no session.', 'assistant.no_session');
        $compiled = $this->compile($definition, $context);

        if ($compiled['problems'] !== [] || $compiled['definition'] === null) {
            throw new BusinessRuleException(implode(' ', $compiled['problems']), 'assistant.draft_invalid');
        }

        self::store($session, $definition, ['proposed' => [
            'hash' => self::hash($definition),
            'steps' => self::signature($compiled['plan']),
            'at' => now()->toIso8601String(),
        ]]);

        return $this->card($definition, $context);
    }

    /**
     * Schritte eines Plans als Vergleichswert: Art, Aktion und Bezeichnung (Schlüssel neuer Objekte sind je Prüfung neu).
     *
     * @return list<string>
     */
    public static function signature(?ChangePlan $plan): array
    {
        return $plan === null ? [] : array_map(static fn (ChangeStep $s): string => $s->kind.':'.$s->action.':'.$s->label, $plan->steps);
    }

    /** @return array<string, mixed> Entwurf der Sitzung: app, tables, fields */
    public static function draft(?AssistantSession $session): array
    {
        $draft = (array) ($session->draft ?? []);

        return ($draft['type'] ?? null) === self::KEY ? (array) ($draft['model'] ?? []) : [];
    }

    /**
     * @param  array<string, mixed>  $model
     * @param  array<string, mixed>  $extra  weitere Angaben (proposed, applied); bleiben sonst erhalten
     */
    public static function store(AssistantSession $session, array $model, array $extra = []): void
    {
        $draft = (array) ($session->draft ?? []);
        $keep = ($draft['type'] ?? null) === self::KEY ? array_diff_key($draft, array_flip(['type', 'model'])) : [];
        $session->forceFill(['draft' => [...$keep, ...$extra, 'type' => self::KEY, 'model' => $model]])->saveQuietly();
    }

    public static function meta(?AssistantSession $session, string $key): mixed
    {
        $draft = (array) ($session->draft ?? []);

        return ($draft['type'] ?? null) === self::KEY ? ($draft[$key] ?? null) : null;
    }

    /** @param  array<string, mixed>  $model */
    public static function hash(array $model): string
    {
        return hash('sha256', (string) json_encode(self::sorted($model), JSON_UNESCAPED_UNICODE));
    }

    /** Offener Vorschlag: eingefroren und seither weder geändert noch angewendet. */
    public static function pending(?AssistantSession $session): bool
    {
        $proposed = (array) (self::meta($session, 'proposed') ?? []);

        return ($proposed['hash'] ?? null) !== null
            && $proposed['hash'] === self::hash(self::draft($session))
            && $proposed['hash'] !== self::meta($session, 'applied');
    }

    /** @return array<string, mixed> Eingabe für App-Angaben (nur eine neue App) */
    public static function appSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'name' => self::translations(),
                'description' => self::translations(),
                'prefix' => ['type' => 'string', 'maxLength' => 20],
                'icon' => ['type' => 'string'],
            ],
        ];
    }

    /** @return array<string, mixed> Eingabe einer Tabelle (wie im App-Designer, nur Name und Felder Pflicht) */
    public static function tableSchema(): array
    {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['name', 'fields'],
            'properties' => [
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 63],
                'label' => self::translations(),
                'description' => self::translations(),
                'icon' => ['type' => 'string'],
                'personal' => ['type' => 'boolean'],
                'fields' => ['type' => 'array', 'items' => self::fieldSchema(), 'maxItems' => 60],
                'rules' => ['type' => 'array', 'items' => ['type' => 'string'], 'maxItems' => 20],
            ],
        ];
    }

    /** @return array<string, mixed> Eingabe eines Felds: das Feld des Tabellen-Assistenten, Pflicht nur Name und Typ */
    public static function fieldSchema(): array
    {
        return [...self::relaxed(TableProposalSchema::field()), 'required' => ['name', 'type']];
    }

    /** @return array<string, mixed> */
    private static function translations(): array
    {
        return self::relaxed(TableProposalSchema::translations());
    }

    /**
     * Strenges Antwortschema (alle Eigenschaften Pflicht, wegen der Grammatik) als Eingabe: nichts Pflicht.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private static function relaxed(array $schema): array
    {
        if (($schema['type'] ?? null) === 'object') {
            $schema['required'] = [];
            $schema['properties'] = array_map(self::relaxed(...), (array) ($schema['properties'] ?? []));
        }

        if (($schema['type'] ?? null) === 'array' && is_array($schema['items'] ?? null)) {
            $schema['items'] = self::relaxed($schema['items']);
        }

        return $schema;
    }

    /** Für den Hash: Schlüssel sortiert, Listen in ihrer Reihenfolge. */
    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }
}
