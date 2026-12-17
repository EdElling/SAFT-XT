<?php

declare(strict_types=1);

namespace App\Ai\Design;

use App\Apps\Update\ChangePlan;
use App\Apps\Update\ChangeStep;
use App\Exceptions\BusinessRuleException;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPatterns;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use Ramsey\Uuid\Uuid;

/**
 * Schritt „Automatisierung“ (B-051 P6b.3a, EdElling/SAFT-XT-planung#305, APPS.md §7.1.3 Schritt 6): mitgelieferte
 * Muster je Tabelle als Kopie (gewöhnlicher Prozess, Nr. 106) und Gruppen der Läufe und Prozesse (Nr. 107). Neue
 * Definitionen entstehen über den Änderungsplan inaktiv und ohne Freigabe (Nr. 49, 97); vorhandene ändert der Schritt
 * nur in ihrer Gruppe. Startrechte und Regeln, Läufe und Prozesse aus Worten folgen mit P6b.3b.
 *
 * Einträge des Entwurfs:
 * - `{type: pattern, pattern, table, assignee, role, days, group}`: Kopie eines Musters; `group` ist der Name einer
 *   vorhandenen oder im Entwurf neuen Gruppe.
 * - `{type: group, name, new_name, description, sort_order, automations}`: neue Gruppe bzw. vorhandene (gleicher Name)
 *   ändern; `automations` sind fachliche Schlüssel vorhandener Läufe und Prozesse, die in die Gruppe kommen.
 */
final readonly class AutomationStep implements DesignsAutomations, DesignStep
{
    public const string KEY = 'automation';

    public const string PATTERN = 'pattern';

    public const string GROUP = 'group';

    /** Höchstens so viele Einträge je Vorschlag. */
    public const int MAX_ITEMS = 12;

    /** Herkunft einer Kopie in der Definition, nur zwischen Einfügen und applied() (geht nicht ins Paket). */
    public const string ORIGIN = 'origin';

    /** Was der Schritt an vorhandenen Gruppen ändern darf. */
    private const array GROUP_ATTRS = ['name', 'description', 'sort_order'];

    public function __construct(private ProcessPatterns $patterns, private ProcessValidator $validator) {}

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

            if ($type !== self::PATTERN) {
                $problems[] = __('app_design.automation.errors.type', ['type' => is_scalar($type) ? (string) $type : '?']);

                continue;
            }

            $problems = [...$problems, ...$this->pattern($definition, $item, $app, $tables->all(), $roles, $taken, $seen)];
        }

        return ['definition' => $definition, 'problems' => array_values(array_unique($problems))];
    }

    public function allows(ChangeStep $step): bool
    {
        $attrs = array_column($step->changes, 'attr');

        return match ($step->kind) {
            'automation' => $step->action === ChangeStep::CREATE || ($step->action === ChangeStep::UPDATE && $attrs !== [] && array_diff($attrs, ['group']) === []),
            'automation_group' => $step->action === ChangeStep::CREATE || ($step->action === ChangeStep::UPDATE && $attrs !== [] && array_diff($attrs, self::GROUP_ATTRS) === []),
            default => false,
        };
    }

    public function authorize(ChangePlan $plan, App $app, User $user): void
    {
        if (! ProcessPermissions::canManage($user, (int) $app->id)) {
            throw new BusinessRuleException(__('processes.errors.manage'), 'app_design.automation.manage');
        }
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
        ]));
    }

    /**
     * Ein Eintrag als Zeile der Seite: Titel, kurze Beschreibung, Eckdaten und bei Mustern die Schritte in Sätzen
     * (ProcessSummary, die eine Stelle für Klartext).
     *
     * @param  array<string, mixed>  $item
     * @return array{title: string, description: string, summary: string, steps: list<array{depth: int, text: string}>}
     */
    public function itemRow(array $item, App $app): array
    {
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
     * Freier fachlicher Schlüssel: in der Installation und im Entwurf noch nicht vergeben, bei Bedarf mit `_2`, `_3` …
     *
     * @param  array<string, mixed>  $taken
     */
    private static function freeKey(string $base, array $taken): string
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
