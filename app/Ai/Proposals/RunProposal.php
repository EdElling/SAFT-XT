<?php

declare(strict_types=1);

namespace App\Ai\Proposals;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\ProposalType;
use App\Ai\Design\AutomationStep;
use App\Ai\Tools\RecordReference;
use App\Commands\Card;
use App\Exceptions\BusinessRuleException;
use App\Models\AssistantSession;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessService;
use App\Processes\ProcessValidation;
use App\Processes\ProcessValidator;

/**
 * Vorschlagstyp „Lauf“ (B-051 P6a.1a, ARCHITECTURE Nr. 54, 65, PROCESSES.md §11): eine Definition `saft-process/1` der
 * Art `run` (seit P6a.2a auch `process`, begonnen mit `draft_process`) ohne Vorschau, Parameter, Wirkung und Grenzen, entstanden als **Entwurf in Schritten** in der Sitzung
 * (AI_AGENTS.md §13.5). Der Entwurf steht in `assistant_sessions.draft`: eine Auswahl (Block `select` „auswahl“) und ein
 * Block `foreach` („je_treffer“), dessen Schritte das Modell einzeln setzt. Vorgeschlagen wird über
 * ProcessService::propose(): eine Instanz im Zustand „vorgeschlagen“, die die Person freigibt.
 *
 * Im Formular-Assistenten der Läufe (B-233, Modus Gestalten) ist der Entwurf der ganze Lauf aus dem Editor in jeder Form;
 * die Werkzeuge ändern Blöcke über ihre Kennung an jeder Stelle, „Übernehmen“ setzt ihn als formDocument() in den Editor.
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

    /** Zweige, die die Gliederung mit Namen nennt (`<id>.else`); die übrigen heissen nur `<id>`. */
    private const array SIDE_BRANCHES = ['else', 'on_max', 'on_timeout'];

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
                'kind' => ['type' => 'string', 'enum' => [ProcessFormat::RUN, ProcessFormat::PROCESS]],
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
        // Formular-Assistent (B-233): geprüft wie auf der Seite; Assistent · Daten: als Vorschlag (Nr. 65).
        if ($context->mode === AgentMode::Design) {
            return $this->formCheck($definition, (int) $context->appId, $context->personal(), $context->user);
        }

        return $this->validator->validate($definition, (int) $context->appId, proposal: true, actor: $context->user);
    }

    public function card(array $definition, AgentContext $context): Card
    {
        $select = (array) ($definition['steps'][0] ?? []);

        return Card::hits(__('commands.cards.hits', ['table' => (string) ($select['table'] ?? '')]), (string) ($select['table'] ?? ''), (string) ($select['where'] ?? ''));
    }

    /**
     * @param  array{after?: string|null, params?: array<string, int|string>}  $options  `after`: UUID des fertigen
     *                                                                                   Vorgängers (Stufe B); `params`:
     *                                                                                   gebundene Parameter „Datensatz“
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

        $instance = $this->service->propose($context->user, (int) $context->appId, $definition, $session, $after, (array) ($options['params'] ?? []));

        return Card::instance($instance->displayName(), $instance->uuid);
    }

    /**
     * Entwurf der Sitzung als Definition; leer, solange keine Auswahl gesetzt ist.
     *
     * @return array<string, mixed>
     */
    public static function draft(?AssistantSession $session): array
    {
        $draft = self::slot($session);

        return ($draft['type'] ?? null) === self::KEY ? (array) ($draft['definition'] ?? []) : [];
    }

    /**
     * Entwurf speichern; $bindings (Parameter => Verweis „r1“ einer Auswahlkarte, Nr. 53) ersetzt die bisherigen, null
     * behält sie. Die Definition selbst enthält nie einen Schlüssel. Weitere Angaben des Entwurfs (Probelauf, Stand des
     * Editors im Formular-Assistenten, B-233) bleiben; $extra ergänzt oder ersetzt sie.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, string>|null  $bindings
     * @param  array<string, mixed>  $extra
     */
    public static function store(AssistantSession $session, array $definition, ?array $bindings = null, array $extra = []): void
    {
        $bindings ??= self::bindings($session);
        $draft = self::slot($session);
        $keep = ($draft['type'] ?? null) === self::KEY ? array_diff_key($draft, array_flip(['type', 'definition', 'bindings'])) : [];
        $slot = [...$keep, ...$extra, 'type' => self::KEY, 'definition' => $definition, 'bindings' => $bindings];

        if (AutomationStep::piece($session) !== null) {
            AutomationStep::storePiece($session, $slot);

            return;
        }

        $session->forceFill(['draft' => $slot])->saveQuietly();
    }

    /**
     * Ort des Entwurfs: die Sitzung selbst oder, im Schritt „Automatisierung“ (B-051 P6b.3b), das offene Stück eines
     * Laufs oder Prozesses. So arbeiten dieselben Werkzeuge an beiden Orten.
     *
     * @return array<string, mixed>
     */
    private static function slot(?AssistantSession $session): array
    {
        $piece = AutomationStep::piece($session);

        if ($piece !== null) {
            return in_array($piece['kind'] ?? null, [ProcessFormat::RUN, ProcessFormat::PROCESS], true) ? $piece : [];
        }

        return (array) ($session->draft ?? []);
    }

    /** Weitere Angabe des Entwurfs (z. B. `trial`, `editor`, `applied`); null, wenn es keinen Entwurf gibt. */
    public static function meta(?AssistantSession $session, string $key): mixed
    {
        $draft = self::slot($session);

        return ($draft['type'] ?? null) === self::KEY ? ($draft[$key] ?? null) : null;
    }

    /** @return array<string, string> Parameter => Verweis des Entwurfs */
    public static function bindings(?AssistantSession $session): array
    {
        $draft = self::slot($session);

        return ($draft['type'] ?? null) === self::KEY ? array_filter((array) ($draft['bindings'] ?? []), 'is_string') : [];
    }

    /**
     * Werte der Parameter „Datensatz“: jeder Verweis des Entwurfs aufgelöst zum Schlüssel, den die Person gewählt hat.
     *
     * @return array<string, int|string>
     *
     * @throws BusinessRuleException unbekannter Verweis
     */
    public static function boundParams(AgentContext $context): array
    {
        return array_map(static fn (string $ref): int|string => RecordReference::resolve($context, $ref)['key'], self::bindings($context->session()));
    }

    /** Fingerabdruck einer Definition, um Stände zu vergleichen (Editor, übernommen, Probelauf). */
    public static function hash(array $definition): string
    {
        return md5((string) json_encode(self::sorted($definition), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Auswahl setzen: Name, Beschreibung, Tabelle, Bedingung, Sortierung und Verhalten bei Fehlern. Gibt es schon eine
     * Auswahl, ändert sich nur sie und der Block „Je Treffer“ über ihren Treffern; alles andere des Laufs bleibt (B-233).
     * Die Schritte je Treffer bleiben, solange die Tabelle dieselbe ist. Ohne Auswahl entsteht das Gerüst aus Auswahl und
     * „Je Treffer“.
     *
     * @param  array<string, mixed>  $current  bisheriger Entwurf
     * @param  array<string, mixed>  $input  Eingabe von `draft_select`
     * @param  list<array<string, mixed>>|null  $params  Parameter „Datensatz“ aus den Auswahlkarten; null lässt die
     *                                                   Parameter unverändert (Formular-Assistent, `draft_params`)
     * @return array<string, mixed>
     */
    public static function withSelection(array $current, array $input, ?array $params = []): array
    {
        $locale = app()->getLocale();
        $steps = array_values(array_filter((array) ($current['steps'] ?? []), 'is_array'));
        $at = null;

        foreach ($steps as $i => $block) {
            if (($block['block'] ?? null) === ProcessFormat::SELECT) {
                $at = $i;
                break;
            }
        }

        $previous = $at === null ? [] : $steps[$at];
        $sameTable = ($previous['table'] ?? null) === $input['table'];
        $select = [...$previous, 'id' => (string) ($previous['id'] ?? self::SELECT_ID), 'block' => ProcessFormat::SELECT, 'table' => (string) $input['table'], 'as' => (string) ($previous['as'] ?? self::HITS)];
        unset($select['where'], $select['order']);

        if (trim((string) ($input['where'] ?? '')) !== '') {
            $select['where'] = trim((string) $input['where']);
        }

        if (($input['order'] ?? []) !== []) {
            $select['order'] = array_values((array) $input['order']);
        }

        if ($at === null) {
            $steps = [$select, ['id' => self::FOREACH_ID, 'block' => ProcessFormat::FOREACH, 'in' => '@'.$select['as'], 'on_error' => (string) ($input['on_error'] ?? 'continue'), 'do' => []]];
        } else {
            $steps[$at] = $select;
            $loop = null;

            foreach ($steps as $i => $block) {
                if (($block['block'] ?? null) === ProcessFormat::FOREACH && ($block['in'] ?? null) === '@'.$select['as']) {
                    $loop = $i;
                    break;
                }
            }

            if ($loop === null) {
                $steps[] = ['id' => self::FOREACH_ID, 'block' => ProcessFormat::FOREACH, 'in' => '@'.$select['as'], 'on_error' => (string) ($input['on_error'] ?? 'continue'), 'do' => []];
            } else {
                $steps[$loop]['on_error'] = (string) ($input['on_error'] ?? $steps[$loop]['on_error'] ?? 'continue');

                if (! $sameTable) {
                    $steps[$loop]['do'] = [];
                }
            }
        }

        $definition = [...$current, 'format' => ProcessFormat::FORMAT, 'kind' => ProcessFormat::RUN, 'steps' => array_values($steps)];

        if (trim((string) ($input['name'] ?? '')) !== '') {
            $definition['name'] = [...(is_array($current['name'] ?? null) ? $current['name'] : []), $locale => trim((string) $input['name'])];
        }

        if (trim((string) ($input['description'] ?? '')) !== '') {
            $definition['description'] = [...(is_array($current['description'] ?? null) ? $current['description'] : []), $locale => trim((string) $input['description'])];
        }

        if ($params !== null) {
            unset($definition['params']);

            if ($params !== []) {
                $definition['params'] = $params;
            }
        }

        return $definition;
    }

    /**
     * Einen Block hinzufügen (am Ende oder vor `before`), ersetzen oder entfernen, jeweils über die Kennung. Ersetzen und
     * Entfernen finden den Block überall im Lauf; Hinzufügen geht in `parent`: einen Block „Je Treffer“ (`do`), eine
     * Entscheidung (`then` bzw. mit `branch` `else`) oder `top` (oberste Ebene). Ohne `parent` in den ersten Block „Je
     * Treffer“, wie im Entwurf des Assistenten · Daten.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $input  Eingabe von `draft_step`
     * @return array<string, mixed>
     *
     * @throws BusinessRuleException mit Code für das Modell
     */
    public static function withStep(array $definition, array $input): array
    {
        $id = (string) $input['id'];

        // Ein Prozess (B-051 P6a.2a) hat kein „Je Treffer“ vorne: ohne `parent` auf die oberste Ebene.
        if (($definition['kind'] ?? null) === ProcessFormat::PROCESS && ! isset($input['parent'])) {
            $input['parent'] = 'top';
        }

        $all = self::blocksWithPaths((array) ($definition['steps'] ?? []), ['steps']);
        $found = collect($all)->first(static fn (array $entry): bool => ($entry['block']['id'] ?? null) === $id);
        $block = isset($input['block']) ? [...(array) $input['block'], 'id' => $id] : null;

        if (in_array($input['action'], ['remove', 'replace'], true)) {
            if ($found === null) {
                throw new BusinessRuleException("There is no step \"{$id}\".", 'assistant.step_unknown');
            }

            $list = array_values((array) data_get($definition, array_slice($found['path'], 0, -1)));
            $index = (int) end($found['path']);

            if ($input['action'] === 'remove') {
                array_splice($list, $index, 1);
            } else {
                $list[$index] = $block ?? throw new BusinessRuleException('"block" is missing.', 'assistant.block_missing');
            }

            data_set($definition, array_slice($found['path'], 0, -1), $list);

            return $definition;
        }

        if ($found !== null) {
            throw new BusinessRuleException("The step \"{$id}\" exists already; use replace.", 'assistant.step_exists');
        }

        $block ?? throw new BusinessRuleException('"block" is missing.', 'assistant.block_missing');
        $container = self::container($all, $input);
        $list = array_values((array) (data_get($definition, $container) ?? []));
        $before = isset($input['before']) ? array_search((string) $input['before'], array_map(static fn (mixed $b): ?string => is_array($b) ? ($b['id'] ?? null) : null, $list), true) : false;

        if ($before === false) {
            $list[] = $block;
        } else {
            array_splice($list, $before, 0, [$block]);
        }

        data_set($definition, $container, $list);

        return $definition;
    }

    /**
     * Gliederung des Laufs für das Modell: je Block Kennung, Art und wo er steht (`top`, `<id>` bzw. `<id>.else`).
     *
     * @param  array<string, mixed>  $definition
     * @return list<array{id: string, block: string, in: string}>
     */
    public static function outline(array $definition): array
    {
        $outline = [];

        foreach (self::blocksWithPaths((array) ($definition['steps'] ?? []), ['steps']) as $entry) {
            $parent = array_slice($entry['path'], 0, -1);
            $in = 'top';

            if (count($parent) > 1) {
                $owner = (array) data_get($definition, array_slice($parent, 0, -1));
                $branch = (string) end($parent);
                $in = (string) ($owner['id'] ?? '?').(in_array($branch, self::SIDE_BRANCHES, true) ? '.'.$branch : '');
            }

            $outline[] = ['id' => (string) ($entry['block']['id'] ?? ''), 'block' => (string) ($entry['block']['block'] ?? ''), 'in' => $in];
        }

        return $outline;
    }

    /**
     * Der Entwurf, wie er in den Editor des Formulars kommt (B-233): ohne Name und Beschreibung (die stehen in den Feldern
     * des Formulars); ein persönlicher Lauf ohne Wirkung, ein Lauf für alle mit der abgeleiteten Wirkung (Nr. 49), die
     * die Freigabe bestätigt.
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, mixed>
     */
    public function formDocument(array $definition, int $appId, bool $personal): array
    {
        unset($definition['name'], $definition['description']);

        if ($personal) {
            unset($definition['effect']);

            return $definition;
        }

        $derived = $this->validator->validate([...$definition, 'effect' => []], $appId)->derivedEffect()->toArray();
        $definition['effect'] = array_map(static fn (array $entry): array => array_filter($entry, static fn (mixed $v): bool => $v !== null), $derived);

        return $definition;
    }

    /** Prüfung im Formular-Assistenten: wie die Seite den Lauf prüft (persönlich bzw. für alle mit abgeleiteter Wirkung). */
    public function formCheck(array $definition, int $appId, bool $personal, ?User $actor = null): ProcessValidation
    {
        return $this->validator->validate($this->formDocument($definition, $appId, $personal), $appId, $personal, actor: $actor);
    }

    /**
     * Stelle, an der `draft_step` einen neuen Block einfügt.
     *
     * @param  list<array{path: list<int|string>, block: array<string, mixed>}>  $all
     * @param  array<string, mixed>  $input
     * @return list<int|string>
     *
     * @throws BusinessRuleException
     */
    private static function container(array $all, array $input): array
    {
        $parent = isset($input['parent']) ? (string) $input['parent'] : null;

        if ($parent === 'top') {
            return ['steps'];
        }

        $owner = $parent === null
            ? collect($all)->first(static fn (array $entry): bool => ($entry['block']['block'] ?? null) === ProcessFormat::FOREACH)
            : collect($all)->first(static fn (array $entry): bool => ($entry['block']['id'] ?? null) === $parent);

        if ($owner === null) {
            throw $parent === null
                ? new BusinessRuleException('Set the selection with draft_select first.', 'assistant.draft_missing')
                : new BusinessRuleException('There is no block "'.$parent.'" to add to.', 'assistant.parent_unknown');
        }

        $branch = (string) ($input['branch'] ?? '');
        $branches = self::branches((string) ($owner['block']['block'] ?? ''));

        if ($branches === []) {
            throw new BusinessRuleException('Blocks can only be added to a foreach, if, repeat, wait or human block, or "top".', 'assistant.parent_invalid');
        }

        if ($branch !== '' && ! in_array($branch, $branches, true)) {
            throw new BusinessRuleException('This block has the branches '.implode(', ', $branches).'.', 'assistant.branch_invalid');
        }

        return [...$owner['path'], $branch === '' ? $branches[0] : $branch];
    }

    /**
     * Listen von Blöcken in einem Block, die erste ist die Vorgabe beim Hinzufügen (B-051 P6a.2a: auch `repeat` mit
     * `on_max`, `wait` und `human` mit `on_timeout`).
     *
     * @return list<string>
     */
    private static function branches(string $block): array
    {
        return match ($block) {
            ProcessFormat::FOREACH => ['do'],
            ProcessFormat::IF => ['then', 'else'],
            ProcessFormat::REPEAT => ['steps', 'on_max'],
            ProcessFormat::WAIT, ProcessFormat::HUMAN => ['on_timeout'],
            default => [],
        };
    }

    /**
     * Alle Blöcke mit ihrem Pfad im Lauf, auch in „Je Treffer“ und in den Zweigen einer Entscheidung.
     *
     * @param  array<mixed>  $blocks
     * @param  list<int|string>  $prefix
     * @return list<array{path: list<int|string>, block: array<string, mixed>}>
     */
    private static function blocksWithPaths(array $blocks, array $prefix): array
    {
        $all = [];

        foreach (array_values($blocks) as $i => $block) {
            if (! is_array($block)) {
                continue;
            }

            $path = [...$prefix, $i];
            $all[] = ['path' => $path, 'block' => $block];
            $children = self::branches((string) ($block['block'] ?? ''));

            foreach ($children as $key) {
                if (is_array($block[$key] ?? null)) {
                    $all = [...$all, ...self::blocksWithPaths($block[$key], [...$path, $key])];
                }
            }
        }

        return $all;
    }

    /** Schlüssel von Objekten sortiert, Listen in ihrer Reihenfolge (für den Fingerabdruck). */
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
