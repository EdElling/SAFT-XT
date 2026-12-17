<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Ai\Proposals\AppPartProposal;
use App\Ai\Proposals\RuleDraft;
use App\Ai\Proposals\RunProposal;
use App\Apps\GrantablePermissions;
use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\Role;
use App\Models\User;
use App\Processes\FixedRecipients;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPatterns;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleSummary;
use App\Processes\StartRoles;
use Ramsey\Uuid\Uuid;
use Throwable;

/**
 * Schritt „Automatisierung“ (B-051 P6b.3a, EdElling/SAFT-XT-planung#305, APPS.md §7.1.3 Schritt 6): mitgelieferte
 * Muster je Tabelle als Kopie (gewöhnlicher Prozess, Nr. 106) und Gruppen der Läufe und Prozesse (Nr. 107). Neue
 * Definitionen entstehen über den Änderungsplan inaktiv und ohne Freigabe (Nr. 49, 97); vorhandene ändert der Schritt
 * nur in ihrer Gruppe. Dazu Regeln, Läufe und Prozesse aus Worten (P6b.3b, #306): Der Assistent baut sie Stück für
 * Stück mit den Entwurfswerkzeugen der Formular-Assistenten (Nr. 69, 81, 100) im offenen Stück der Sitzung (`piece`)
 * und übernimmt sie geprüft als Eintrag; ihr Inhalt prüft hier noch einmal derselbe ProcessValidator.
 *
 * Einträge des Entwurfs:
 * - `{type: pattern, pattern, table, assignee, role, days, group}`: Kopie eines Musters; `group` ist der Name einer
 *   vorhandenen oder im Entwurf neuen Gruppe.
 * - `{type: group, name, new_name, description, sort_order, automations}`: neue Gruppe bzw. vorhandene (gleicher Name)
 *   ändern; `automations` sind fachliche Schlüssel vorhandener Läufe und Prozesse, die in die Gruppe kommen.
 * - `{type: rule|run|process, name, definition, group}`: neue Definition aus Worten; `name` ist der fachliche Schlüssel,
 *   `definition` der Entwurf der Werkzeuge (mit Name und Beschreibung in der Sprache der Person).
 * - `{type: start_right, role, automation | group}`: Startrecht einer Rolle der App je Definition
 *   (`processes.run.<key>`, auch für eine neue im Entwurf) oder je Gruppe (`processes.group.<uuid>`). Nur hinzufügen,
 *   nur mit *Rollen: bearbeiten* und nur, was GrantablePermissions zulässt – beim Vorschlag und beim Anwenden (Nr. 60,
 *   108).
 */
final readonly class AutomationStep implements DesignsAutomations, DesignStep
{
    public const string KEY = 'automation';

    public const string PATTERN = 'pattern';

    public const string GROUP = 'group';

    public const string START_RIGHT = 'start_right';

    /** Höchstens so viele Einträge je Vorschlag. */
    public const int MAX_ITEMS = 12;

    /** Höchstens so viele Regeln, Läufe und Prozesse aus Worten je Vorschlag (P6b.3b). */
    public const int MAX_WORDS = 3;

    /** Offenes Stück im Entwurf der Sitzung: `{kind, entry, …Entwurf der Werkzeuge}`. */
    public const string PIECE = 'piece';

    /** Arten aus Worten. */
    public const array PIECE_KINDS = [ProcessFormat::RULE, ProcessFormat::RUN, ProcessFormat::PROCESS];

    /** Herkunft einer Kopie in der Definition, nur zwischen Einfügen und applied() (geht nicht ins Paket). */
    public const string ORIGIN = 'origin';

    /** Was der Schritt an vorhandenen Gruppen ändern darf. */
    private const array GROUP_ATTRS = ['name', 'description', 'sort_order'];

    public function __construct(
        private ProcessPatterns $patterns,
        private ProcessValidator $validator,
        private RunProposal $runs,
        private RuleDraft $rules,
    ) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function permission(): string
    {
        return ProcessPermissions::MANAGE;
    }

    public function merge(array $definition, array $items, App $app, User $user): array
    {
        if ($items === []) {
            return ['definition' => $definition, 'problems' => [__('app_design.automation.errors.empty')]];
        }

        $problems = [];

        if (count($items) > self::MAX_ITEMS) {
            $problems[] = __('app_design.automation.errors.too_many', ['max' => self::MAX_ITEMS]);
        }

        if (count(array_filter($items, static fn (array $item): bool => in_array($item['type'] ?? null, self::PIECE_KINDS, true))) > self::MAX_WORDS) {
            $problems[] = __('app_design.automation.errors.too_many_words', ['max' => self::MAX_WORDS]);
        }

        $locale = app()->getLocale();
        $definition['automation_groups'] = array_values((array) ($definition['automation_groups'] ?? []));
        $definition['automations'] = array_values((array) ($definition['automations'] ?? []));

        // Gruppen zuerst: Kopien nennen ihre Gruppe beim Namen.
        foreach ($items as $item) {
            if (($item['type'] ?? null) === self::GROUP) {
                $problems = [...$problems, ...$this->group($definition, $item, $app, $locale)];
            }
        }

        $tables = CustomTable::query()->designer()->where('app_id', $app->id)->where('is_active', true)->get()->keyBy('name');
        $roles = Role::query()->where('app_id', $app->id)->pluck('name')->map(static fn (mixed $n): string => (string) $n)->all();
        $taken = array_flip(array_map(static fn (mixed $a): string => (string) (((array) $a)['name'] ?? ''), $definition['automations']));
        $seen = [];

        foreach ($items as $item) {
            $type = $item['type'] ?? null;

            if ($type === self::GROUP) {
                continue;
            }

            if (in_array($type, self::PIECE_KINDS, true)) {
                $problems = [...$problems, ...$this->words($definition, $item, $app, $taken)];

                continue;
            }

            if ($type === self::START_RIGHT) {
                continue;
            }

            if ($type !== self::PATTERN) {
                $problems[] = __('app_design.automation.errors.type', ['type' => is_scalar($type) ? (string) $type : '?']);

                continue;
            }

            $problems = [...$problems, ...$this->pattern($definition, $item, $app, $tables->all(), $roles, $taken, $seen)];
        }

        // Startrechte zuletzt: Sie nennen Definitionen und Gruppen auch aus dem Entwurf.
        $rights = array_values(array_filter($items, static fn (array $item): bool => ($item['type'] ?? null) === self::START_RIGHT));

        if ($rights !== []) {
            $problems = [...$problems, ...$this->startRights($definition, $rights, $app, $user)];
        }

        return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
    }

    /**
     * Eng: neue Definitionen und Gruppen, die Gruppe vorhandener, Gruppen ändern und bei Rollen nur hinzugefügte
     * Startrechte (`processes.run.`, `processes.group.`) – nichts entfernen, keine Rolle anlegen, kein anderes Recht.
     */
    public function allows(ChangeStep $step): bool
    {
        $attrs = array_column($step->changes, 'attr');

        return match ($step->kind) {
            'automation' => $step->action === ChangeStep::CREATE || ($step->action === ChangeStep::UPDATE && $attrs !== [] && array_diff($attrs, ['group']) === []),
            'automation_group' => $step->action === ChangeStep::CREATE || ($step->action === ChangeStep::UPDATE && $attrs !== [] && array_diff($attrs, self::GROUP_ATTRS) === []),
            'role' => $step->action === ChangeStep::UPDATE && $attrs === ['permissions'] && self::onlyAddsStartRights($step->changes[0]),
            default => false,
        };
    }

    /**
     * Prozesse verwalten; für Startrechte dazu *Rollen: bearbeiten* und jedes neue Recht über GrantablePermissions,
     * ausser es gehört zu einer Definition oder Gruppe, die derselbe Plan anlegt (es gibt sie vorher noch nicht).
     */
    public function authorize(ChangePlan $plan, App $app, User $user): void
    {
        if (! ProcessPermissions::canManage($user, (int) $app->id)) {
            throw new BusinessRuleException(__('processes.errors.manage'), 'app_design.automation.manage');
        }

        $roles = array_filter($plan->steps, static fn (ChangeStep $s): bool => $s->kind === 'role');

        if ($roles === []) {
            return;
        }

        if (StartRoles::grantable($user, (int) $app->id) === []) {
            throw new BusinessRuleException(__('app_design.automation.errors.start_right_update'), 'app_design.automation.roles');
        }

        $created = [];

        foreach ($plan->steps as $step) {
            if ($step->action === ChangeStep::CREATE && $step->kind === 'automation') {
                $created[] = ProcessDefinition::RUN_PERMISSION_PREFIX.($step->target['name'] ?? '');
            } elseif ($step->action === ChangeStep::CREATE && $step->kind === 'automation_group') {
                $created[] = ProcessGroup::START_PERMISSION_PREFIX.$step->key;
            }
        }

        foreach ($roles as $step) {
            $change = $step->changes[0];
            $added = array_values(array_diff(array_diff((array) $change['to'], (array) $change['from']), $created));

            if (count(GrantablePermissions::filter($added, (int) $app->id, GrantablePermissions::isCentral($user, 'update'))) !== count($added)) {
                throw new BusinessRuleException(__('app_design.automation.errors.start_right_grant', ['role' => $step->label]), 'app_design.automation.grant');
            }
        }
    }

    /** @param  array{attr: string, from: mixed, to: mixed}  $change */
    private static function onlyAddsStartRights(array $change): bool
    {
        $from = (array) $change['from'];
        $to = (array) $change['to'];
        $added = array_diff($to, $from);

        return array_diff($from, $to) === [] && $added !== [] && array_filter($added, static fn (mixed $p): bool => ! is_string($p)
            || ! (str_starts_with($p, ProcessDefinition::RUN_PERMISSION_PREFIX) || str_starts_with($p, ProcessGroup::START_PERMISSION_PREFIX))) === [];
    }

    /**
     * Startrechte in die Rollen der Definition (sortiert, ohne Doppel; B-294). Ein Recht, das die Rolle schon hat,
     * ändert nichts (die Zeile sagt es).
     *
     * @param  array<string, mixed>  $definition
     * @param  list<array<string, mixed>>  $items
     * @return list<string>
     */
    private function startRights(array &$definition, array $items, App $app, User $user): array
    {
        if (StartRoles::grantable($user, (int) $app->id) === []) {
            return [__('app_design.automation.errors.start_right_update')];
        }

        $problems = [];
        $central = GrantablePermissions::isCentral($user, 'update');
        $existing = ProcessDefinition::query()->where('app_id', $app->id)->pluck('key')->flip()->all();
        $groups = ProcessGroup::query()->where('app_id', $app->id)->pluck('uuid')->flip()->all();
        $roles = Role::query()->where('app_id', $app->id)->pluck('uuid', 'name')->all();

        foreach ($items as $item) {
            $target = $this->startTarget($definition, $item);

            if (is_string($target)) {
                $problems[] = $target;

                continue;
            }

            $permission = $target['permission'];
            // Neu im Entwurf: gehört zu dieser App, GrantablePermissions kennt es erst nach dem Anlegen.
            $new = ! ($target['group'] ? isset($groups[$target['key']]) : isset($existing[$target['key']]));
            $roleName = trim((string) ($item['role'] ?? ''));
            $index = null;

            foreach ((array) ($definition['roles'] ?? []) as $i => $role) {
                if (($role['key'] ?? null) === ($roles[$roleName] ?? false)) {
                    $index = $i;
                }
            }

            if ($index === null) {
                $problems[] = __('app_design.automation.errors.start_right_role', ['role' => $roleName === '' ? '?' : $roleName]);

                continue;
            }

            if (! $new && GrantablePermissions::filter([$permission], (int) $app->id, $central) === []) {
                $problems[] = __('app_design.automation.errors.start_right_grant', ['role' => $roleName]);

                continue;
            }

            $permissions = array_values(array_unique([...array_map(strval(...), (array) ($definition['roles'][$index]['permissions'] ?? [])), $permission]));
            sort($permissions);
            $definition['roles'][$index]['permissions'] = $permissions;
        }

        return $problems;
    }

    /**
     * Ziel eines Startrechts: Recht, Schlüssel und ob es eine Gruppe ist; sonst das Problem als Text.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $item
     * @return array{permission: string, key: string, group: bool}|string
     */
    private function startTarget(array $definition, array $item): array|string
    {
        if (filled($item['group'] ?? null) === filled($item['automation'] ?? null)) {
            return __('app_design.automation.errors.start_right_target', ['role' => (string) ($item['role'] ?? '?')]);
        }

        if (filled($item['group'] ?? null)) {
            $index = self::groupIndex($definition, (string) $item['group']);

            return $index === null
                ? __('app_design.automation.errors.unknown_group', ['pattern' => (string) ($item['role'] ?? '?'), 'group' => (string) $item['group']])
                : ['permission' => ProcessGroup::START_PERMISSION_PREFIX.$definition['automation_groups'][$index]['key'], 'key' => (string) $definition['automation_groups'][$index]['key'], 'group' => true];
        }

        $key = (string) $item['automation'];

        foreach ((array) ($definition['automations'] ?? []) as $automation) {
            if (($automation['name'] ?? null) !== $key) {
                continue;
            }

            // Regeln haben ein Startrecht nur als Knopf (P2.4).
            if (($automation['kind'] ?? null) === ProcessFormat::RULE && ! in_array(RuleFormat::MANUAL, (array) ($automation['document']['trigger']['events'] ?? []), true)) {
                return __('app_design.automation.errors.start_right_rule', ['key' => $key]);
            }

            return ['permission' => ProcessDefinition::RUN_PERMISSION_PREFIX.$key, 'key' => $key, 'group' => false];
        }

        return __('app_design.automation.errors.unknown_automation', ['key' => $key]);
    }

    public function applied(App $app, array $definition, User $user): void
    {
        foreach ((array) ($definition['automations'] ?? []) as $automation) {
            $origin = (array) (((array) $automation)[self::ORIGIN] ?? []);

            if (($origin['pattern'] ?? null) !== null) {
                ProcessDefinition::query()->where('app_id', $app->id)->where('key', (string) $automation['name'])->whereNull('pattern')
                    ->update(['pattern' => (string) $origin['pattern'], 'pattern_version' => (int) ($origin['version'] ?? 1)]);
            }
        }
    }

    public function summary(array $items): string
    {
        $count = static fn (string $type): int => count(array_filter($items, static fn (array $item): bool => ($item['type'] ?? null) === $type));

        return implode(', ', array_filter([
            ($patterns = $count(self::PATTERN)) > 0 ? trans_choice('app_design.lines.patterns', $patterns, ['count' => $patterns]) : null,
            ($groups = $count(self::GROUP)) > 0 ? trans_choice('app_design.lines.groups', $groups, ['count' => $groups]) : null,
            ($rules = $count(ProcessFormat::RULE)) > 0 ? trans_choice('app_design.lines.rules', $rules, ['count' => $rules]) : null,
            ($runs = $count(ProcessFormat::RUN)) > 0 ? trans_choice('app_design.lines.runs', $runs, ['count' => $runs]) : null,
            ($processes = $count(ProcessFormat::PROCESS)) > 0 ? trans_choice('app_design.lines.processes', $processes, ['count' => $processes]) : null,
            ($rights = $count(self::START_RIGHT)) > 0 ? trans_choice('app_design.lines.start_rights', $rights, ['count' => $rights]) : null,
        ]));
    }

    /**
     * Ein Eintrag als Zeile der Seite: Titel, kurze Beschreibung, Eckdaten und bei Mustern die Schritte in Sätzen
     * (ProcessSummary, die eine Stelle für Klartext).
     *
     * @param  array<string, mixed>  $item
     * @return array{title: string, description: string, summary: string, steps: list<array{depth: int, text: string}>, steps_label?: string}
     */
    public function itemRow(array $item, App $app): array
    {
        if (in_array($item['type'] ?? null, self::PIECE_KINDS, true)) {
            return $this->wordsRow($item);
        }

        if (($item['type'] ?? null) === self::START_RIGHT) {
            return $this->startRightRow($item, $app);
        }

        if (($item['type'] ?? null) === self::GROUP) {
            $keys = array_values(array_filter(array_map(static fn (mixed $k): string => is_scalar($k) ? (string) $k : '', (array) ($item['automations'] ?? [])), filled(...)));
            $members = ProcessDefinition::query()->where('app_id', $app->id)->whereIn('key', $keys)->get()->keyBy('key');
            $named = array_map(static fn (string $key): string => isset($members[$key])
                ? __('app_design.automation.item.member', ['name' => $members[$key]->displayName(), 'kind' => __('automation.kinds.'.$members[$key]->kind)])
                : $key, $keys);

            return [
                'title' => __('app_design.automation.item.group', ['name' => (string) ($item['new_name'] ?? $item['name'] ?? '')]),
                'description' => implode(' · ', array_filter([
                    filled($item['new_name'] ?? null) ? __('app_design.automation.item.renamed', ['name' => (string) ($item['name'] ?? '')]) : null,
                    (string) ($item['description'] ?? ''),
                ], filled(...))),
                'summary' => $named === [] ? '' : __('app_design.automation.item.members', ['names' => implode(', ', $named)]),
                'steps' => [],
            ];
        }

        $pattern = $this->patterns->get(is_string($item['pattern'] ?? null) ? $item['pattern'] : null);
        $table = CustomTable::query()->where('app_id', $app->id)->where('name', (string) ($item['table'] ?? ''))->first();
        $tableLabel = $table === null ? (string) ($item['table'] ?? '') : (string) $table->label;
        $steps = [];

        if ($pattern !== null && $table !== null) {
            $allowed = $pattern->assignees() === [] ? [PatternSettings::PERSON] : $pattern->assignees();
            $assignee = in_array($item['assignee'] ?? null, $allowed, true) ? (string) $item['assignee'] : $allowed[0];
            $settings = new PatternSettings($table, $assignee, $assignee === PatternSettings::ROLE ? (string) ($item['role'] ?? '') : null, (int) ($item['days'] ?? PatternSettings::DAYS));
            $lines = app(ProcessSummary::class)->lines($pattern->document($settings));
            $steps = array_map(static fn (array $line): array => ['depth' => (int) $line['depth'], 'text' => (string) $line['text']], $lines);
        }

        return [
            'title' => __('app_design.automation.item.pattern', ['pattern' => $pattern?->name() ?? (string) ($item['pattern'] ?? ''), 'table' => $tableLabel]),
            'description' => filled($item['description'] ?? null) ? (string) $item['description'] : (string) $pattern?->description(),
            'summary' => implode(' · ', array_filter([
                __('automation.kinds.'.ProcessFormat::PROCESS),
                __('app_design.automation.item.start', ['table' => $tableLabel]),
                ($item['assignee'] ?? null) === PatternSettings::ROLE
                    ? __('app_design.automation.item.role', ['role' => (string) ($item['role'] ?? '')])
                    : (in_array(PatternSettings::PERSON, $pattern?->assignees() ?? [], true) ? __('app_design.automation.item.person') : null),
                $pattern?->usesDays() ? __('app_design.automation.item.days', ['days' => (int) ($item['days'] ?? PatternSettings::DAYS)]) : null,
                filled($item['group'] ?? null) ? __('app_design.automation.item.in_group', ['group' => (string) $item['group']]) : null,
                __('app_design.automation.item.inactive'),
            ], filled(...))),
            'steps' => $steps,
        ];
    }

    /**
     * Gruppe anlegen oder ändern, Läufe und Prozesse zuordnen.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $item
     * @return list<string>
     */
    private function group(array &$definition, array $item, App $app, string $locale): array
    {
        $name = trim((string) ($item['name'] ?? ''));

        if ($name === '' || mb_strlen($name) > 120) {
            return [__('app_design.automation.errors.group_name', ['group' => $name === '' ? '?' : $name])];
        }

        $index = self::groupIndex($definition, $name);
        $new = $index === null;
        $newName = trim((string) ($item['new_name'] ?? ''));

        if ($newName !== '' && (mb_strlen($newName) > 120 || self::groupIndex($definition, $newName) !== null)) {
            return [__('app_design.automation.errors.group_taken', ['group' => $newName])];
        }

        if ($new) {
            $definition['automation_groups'][] = [
                'key' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'saft-app:'.$app->uuid.':automation-group:'.mb_strtolower($name))->toString(),
                'name' => [$locale => $newName !== '' ? $newName : $name],
                'description' => null,
                'sort_order' => (int) collect($definition['automation_groups'])->max('sort_order') + 10,
            ];
            $index = array_key_last($definition['automation_groups']);
        } elseif ($newName !== '') {
            // Nur die Sprache der Person; die übrigen übersetzt das Anwenden.
            $definition['automation_groups'][$index]['name'] = [$locale => $newName];
        }

        if (filled($item['description'] ?? null)) {
            $definition['automation_groups'][$index]['description'] = [$locale => mb_substr(trim((string) $item['description']), 0, 1000)];
        }

        if (isset($item['sort_order']) && is_numeric($item['sort_order'])) {
            $definition['automation_groups'][$index]['sort_order'] = max(0, (int) $item['sort_order']);
        }

        $key = (string) $definition['automation_groups'][$index]['key'];
        $problems = [];

        foreach ((array) ($item['automations'] ?? []) as $member) {
            $member = is_scalar($member) ? trim((string) $member) : '';
            $found = false;

            foreach ($definition['automations'] as $i => $automation) {
                if (($automation['name'] ?? null) !== $member) {
                    continue;
                }

                $found = true;

                if (($automation['kind'] ?? null) === ProcessFormat::RULE) {
                    $problems[] = __('app_design.automation.errors.rule_group', ['key' => $member]);
                } else {
                    $definition['automations'][$i]['group'] = $key;
                }
            }

            if (! $found) {
                $problems[] = __('app_design.automation.errors.unknown_automation', ['key' => $member === '' ? '?' : $member]);
            }
        }

        return $problems;
    }

    /**
     * Kopie eines Musters einfügen.
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $item
     * @param  array<string, CustomTable>  $tables
     * @param  list<string>  $roles
     * @param  array<string, mixed>  $taken  fachliche Schlüssel der App und des Entwurfs
     * @param  array<string, true>  $seen  Muster und Tabelle im Entwurf
     * @return list<string>
     */
    private function pattern(array &$definition, array $item, App $app, array $tables, array $roles, array &$taken, array &$seen): array
    {
        $pattern = $this->patterns->get(is_string($item['pattern'] ?? null) ? $item['pattern'] : null);

        if ($pattern === null) {
            return [__('app_design.automation.errors.pattern', ['pattern' => is_scalar($item['pattern'] ?? null) ? (string) $item['pattern'] : '?'])];
        }

        $label = $pattern->name();
        $table = $tables[(string) ($item['table'] ?? '')] ?? null;

        if ($table === null || $table->isExternal()) {
            return [__('app_design.automation.errors.table', ['pattern' => $label, 'table' => (string) ($item['table'] ?? '')])];
        }

        if (isset($seen[$pattern->key().':'.$table->name])) {
            return [__('app_design.automation.errors.duplicate', ['pattern' => $label, 'table' => $table->name])];
        }

        $seen[$pattern->key().':'.$table->name] = true;
        $allowed = $pattern->assignees() === [] ? [PatternSettings::PERSON] : $pattern->assignees();
        $assignee = (string) ($item['assignee'] ?? $allowed[0]);
        $role = filled($item['role'] ?? null) ? (string) $item['role'] : null;

        if (! in_array($assignee, $allowed, true)) {
            return [__('app_design.automation.errors.assignee', ['pattern' => $label])];
        }

        if ($assignee === PatternSettings::ROLE && ($role === null || ! in_array($role, $roles, true))) {
            return [__('app_design.automation.errors.role', ['pattern' => $label, 'role' => (string) $role])];
        }

        $days = (int) ($item['days'] ?? PatternSettings::DAYS);

        if ($days < 1 || $days > PatternSettings::MAX_DAYS) {
            return [__('app_design.automation.errors.days', ['pattern' => $label, 'max' => PatternSettings::MAX_DAYS])];
        }

        $groupKey = null;

        if (filled($item['group'] ?? null)) {
            $index = self::groupIndex($definition, (string) $item['group']);

            if ($index === null) {
                return [__('app_design.automation.errors.unknown_group', ['pattern' => $label, 'group' => (string) $item['group']])];
            }

            $groupKey = (string) $definition['automation_groups'][$index]['key'];
        }

        $settings = new PatternSettings($table, $assignee, $assignee === PatternSettings::ROLE ? $role : null, $days);
        $document = $this->patterns->document($pattern, $settings, (int) $app->id);
        $errors = $this->validator->validate($document, (int) $app->id)->errors;

        if ($errors !== []) {
            return [__('app_design.automation.errors.check', ['pattern' => $label, 'errors' => implode(' · ', array_slice(array_column($errors, 'message'), 0, 3))])];
        }

        $key = self::freeKey(substr($pattern->key().'_'.$table->name, 0, 60), $taken);
        $taken[$key] = true;
        // Wie im Dialog: weitere Kopien für dieselbe Tabelle mit Nummer im Namen.
        $copies = $this->patterns->copies($pattern, $table)->count();
        $names = array_map(static fn (string $name): string => $copies === 0 ? $name : $name.' ('.($copies + 1).')', $pattern->names());

        $definition['automations'][] = array_filter([
            'key' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'saft-app:'.$app->uuid.':automation:'.$key)->toString(),
            'name' => $key,
            'kind' => ProcessFormat::PROCESS,
            'label' => $names,
            // Eine Beschreibung des Assistenten für diese App in der Sprache der Person; die übrigen übersetzt das Anwenden.
            'description' => filled($item['description'] ?? null) ? [app()->getLocale() => mb_substr(trim((string) $item['description']), 0, 1000)] : $pattern->descriptions(),
            'sort_order' => 0,
            'log_verbose' => false,
            'group' => $groupKey,
            'document' => $document,
            self::ORIGIN => ['pattern' => $pattern->key(), 'version' => $pattern->version()],
        ], static fn (mixed $value): bool => $value !== null);

        return [];
    }

    /**
     * Regel, Lauf oder Prozess aus Worten einfügen (P6b.3b): derselbe Prüfer wie auf der Seite der Definition, neu und
     * inaktiv, ohne fest gewählte Personen (sie reisen nicht, Nr. 105).
     *
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $taken  fachliche Schlüssel der App und des Entwurfs
     * @return list<string>
     */
    private function words(array &$definition, array $item, App $app, array &$taken): array
    {
        $kind = (string) $item['type'];
        $draft = (array) ($item['definition'] ?? []);
        $label = self::text($draft['name'] ?? null);
        $named = $label === '' ? (string) ($item['name'] ?? '?') : $label;
        $key = (string) ($item['name'] ?? '');

        if ($label === '') {
            return [__('app_design.automation.errors.words_name', ['kind' => __('automation.kinds.'.$kind)])];
        }

        // Schlüssel sind in der Installation eindeutig, auch über Apps hinweg.
        if (preg_match(ProcessFormat::NAME_PATTERN, $key) !== 1 || isset($taken[$key]) || ProcessDefinition::query()->where('key', $key)->exists()) {
            return [__('app_design.automation.errors.words_key', ['name' => $named, 'key' => $key])];
        }

        $taken[$key] = true;
        $groupKey = null;

        if (filled($item['group'] ?? null)) {
            if ($kind === ProcessFormat::RULE) {
                return [__('app_design.automation.errors.rule_group', ['key' => $named])];
            }

            $index = self::groupIndex($definition, (string) $item['group']);

            if ($index === null) {
                return [__('app_design.automation.errors.unknown_group', ['pattern' => $named, 'group' => (string) $item['group']])];
            }

            $groupKey = (string) $definition['automation_groups'][$index]['key'];
        }

        if (($draft['kind'] ?? $kind) !== $kind) {
            return [__('app_design.automation.errors.words_kind', ['name' => $named])];
        }

        $document = $kind === ProcessFormat::RULE ? $this->rules->formDocument($draft, (int) $app->id) : $this->runs->formDocument($draft, (int) $app->id, false);

        if (FixedRecipients::present($document)) {
            return [__('app_design.automation.errors.words_people', ['name' => $named])];
        }

        $errors = $this->validator->validate($document, (int) $app->id)->errors;

        if ($errors !== []) {
            return [__('app_design.automation.errors.check', ['pattern' => $named, 'errors' => implode(' · ', array_slice(array_column($errors, 'message'), 0, 3))])];
        }

        $description = array_filter((array) ($draft['description'] ?? []), static fn (mixed $text): bool => is_string($text) && filled($text));

        $definition['automations'][] = array_filter([
            'key' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'saft-app:'.$app->uuid.':automation:'.$key)->toString(),
            'name' => $key,
            'kind' => $kind,
            'label' => array_filter((array) $draft['name'], static fn (mixed $text): bool => is_string($text) && filled($text)),
            'description' => $description === [] ? null : $description,
            'sort_order' => 0,
            'log_verbose' => false,
            'group' => $groupKey,
            'document' => $document,
            self::ORIGIN => ['words' => $kind],
        ], static fn (mixed $value): bool => $value !== null);

        return [];
    }

    /**
     * Zeile einer Definition aus Worten: Art und Name, Beschreibung, Eckdaten, Schritte in Sätzen (ProcessSummary bzw.
     * RuleSummary, die eine Stelle für Klartext).
     *
     * @param  array<string, mixed>  $item
     * @return array{title: string, description: string, summary: string, steps: list<array{depth: int, text: string}>, steps_label: string}
     */
    private function wordsRow(array $item): array
    {
        $kind = (string) $item['type'];
        $draft = (array) ($item['definition'] ?? []);
        $document = $draft;
        unset($document['name'], $document['description']);
        $lines = [];

        try {
            $lines = $kind === ProcessFormat::RULE ? app(RuleSummary::class)->lines($document) : app(ProcessSummary::class)->lines($document);
        } catch (Throwable) {
            // Ein unfertiger Entwurf hat noch keine Sätze; die Prüfung nennt, was fehlt.
        }

        return [
            'title' => __('app_design.automation.item.words', ['kind' => __('automation.kinds.'.$kind), 'name' => self::text($draft['name'] ?? null) ?: (string) ($item['name'] ?? '')]),
            'description' => self::text($draft['description'] ?? null),
            'summary' => implode(' · ', array_filter([
                filled($item['group'] ?? null) ? __('app_design.automation.item.in_group', ['group' => (string) $item['group']]) : null,
                __('app_design.automation.item.inactive'),
            ], filled(...))),
            'steps' => array_map(static fn (array $line): array => ['depth' => (int) $line['depth'], 'text' => (string) $line['text']], $lines),
            'steps_label' => __('app_design.automation.item.steps_'.$kind),
        ];
    }

    /**
     * Zeile eines Startrechts; was nur am Zustand liegt (Recht schon da, Rolle ohne Mitglieder), steht als Hinweis da
     * und hält den Vorschlag nicht an (Lehre B-262).
     *
     * @param  array<string, mixed>  $item
     * @return array{title: string, description: string, summary: string, steps: list<array{depth: int, text: string}>}
     */
    private function startRightRow(array $item, App $app): array
    {
        $roleName = (string) ($item['role'] ?? '');
        $role = Role::query()->where('app_id', $app->id)->where('name', $roleName)->with('permissions')->withCount('users')->first();
        $group = filled($item['group'] ?? null);
        $key = (string) ($item['automation'] ?? '');
        $definition = $group ? null : ProcessDefinition::query()->where('app_id', $app->id)->where('key', $key)->first();
        $permission = $group
            ? (($uuid = ProcessGroup::query()->where('app_id', $app->id)->get()->first(fn (ProcessGroup $g): bool => self::sameName($g->getTranslations('name'), (string) $item['group']))?->uuid) === null ? null : ProcessGroup::START_PERMISSION_PREFIX.$uuid)
            : ProcessDefinition::RUN_PERMISSION_PREFIX.$key;

        return [
            'title' => __('app_design.automation.item.start_right', ['role' => $roleName]),
            'description' => $group
                ? __('app_design.automation.item.start_group', ['group' => (string) $item['group']])
                : __('app_design.automation.item.start_one', ['name' => $definition?->displayName() ?? $key]),
            'summary' => implode(' · ', array_filter([
                $role !== null && $permission !== null && $role->permissions->contains('name', $permission) ? __('app_design.automation.item.start_has') : null,
                $role !== null && (int) $role->users_count === 0 ? __('app_design.automation.item.start_no_members') : null,
            ])),
            'steps' => [],
        ];
    }

    /** @param  array<string, mixed>  $names */
    private static function sameName(array $names, string $name): bool
    {
        foreach ($names as $text) {
            if (is_scalar($text) && mb_strtolower(trim((string) $text)) === mb_strtolower(trim($name))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Offenes Stück der Sitzung, null ohne (P6b.3b).
     *
     * @return array<string, mixed>|null
     */
    public static function piece(?AssistantSession $session): ?array
    {
        $draft = (array) ($session->draft ?? []);

        if (($draft['type'] ?? null) !== AppPartProposal::KEY || ! is_array($draft[self::PIECE] ?? null)) {
            return null;
        }

        return in_array($draft[self::PIECE]['kind'] ?? null, self::PIECE_KINDS, true) ? $draft[self::PIECE] : null;
    }

    /**
     * Den Entwurf der Werkzeuge ins offene Stück schreiben; Art und Herkunft des Stücks bleiben.
     *
     * @param  array<string, mixed>  $slot
     */
    public static function storePiece(AssistantSession $session, array $slot): void
    {
        $piece = self::piece($session) ?? [];
        $draft = (array) $session->draft;
        $draft[self::PIECE] = [...$slot, 'kind' => $piece['kind'] ?? null, 'entry' => $piece['entry'] ?? null];
        $session->forceFill(['draft' => $draft])->saveQuietly();
    }

    /**
     * Stück öffnen (null: schliessen, ohne zu übernehmen).
     *
     * @param  array<string, mixed>|null  $piece
     */
    public static function openPiece(AssistantSession $session, ?array $piece): void
    {
        $draft = (array) $session->draft;

        if ($piece === null) {
            unset($draft[self::PIECE]);
        } else {
            $draft[self::PIECE] = $piece;
        }

        $session->forceFill(['draft' => [...$draft, 'type' => AppPartProposal::KEY, 'items' => array_values((array) ($draft['items'] ?? []))]])->saveQuietly();
    }

    /** Text in der Sprache der Person, sonst der erste vorhandene. */
    public static function text(mixed $value): string
    {
        if (is_string($value)) {
            return trim($value);
        }

        $value = array_filter((array) $value, static fn (mixed $text): bool => is_string($text) && filled($text));

        return trim((string) ($value[app()->getLocale()] ?? reset($value) ?: ''));
    }

    /**
     * Freier fachlicher Schlüssel: in der Installation und im Entwurf noch nicht vergeben, bei Bedarf mit `_2`, `_3` …
     *
     * @param  array<string, mixed>  $taken
     */
    public static function freeKey(string $base, array $taken): string
    {
        $key = $base;

        for ($n = 2; isset($taken[$key]) || ProcessDefinition::query()->where('key', $key)->exists(); $n++) {
            $key = $base.'_'.$n;
        }

        return $key;
    }

    /**
     * Index der Gruppe mit diesem Namen (in irgendeiner Sprache, ohne Gross- und Kleinschreibung), sonst null.
     *
     * @param  array<string, mixed>  $definition
     */
    private static function groupIndex(array $definition, string $name): ?int
    {
        $name = mb_strtolower(trim($name));

        foreach ((array) ($definition['automation_groups'] ?? []) as $i => $group) {
            foreach ((array) (((array) $group)['name'] ?? []) as $text) {
                if (is_scalar($text) && mb_strtolower(trim((string) $text)) === $name) {
                    return (int) $i;
                }
            }
        }

        return null;
    }
}
