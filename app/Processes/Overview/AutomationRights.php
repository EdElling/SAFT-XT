<?php

declare(strict_types=1);

namespace App\Processes\Overview;

use App\Apps\AppPermissions;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\StartSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

/**
 * Matrix „Wer darf was“ je App (B-273 W4, ARCHITECTURE Nr. 108, WORKFLOWS.md §6 Punkt 3): Läufe und Prozesse für alle,
 * nach Gruppen geordnet, dazu die Knöpfe von Regeln; je Rolle der App, woher sie starten darf (verwalten, direkt, über
 * die Gruppe) und ob sie in einer Aufgabe der freigegebenen Version zuständig ist (`human … to.role`); daneben die
 * deklarierte Wirkung. Nur zum Lesen, mit fester Zahl von Abfragen. Profile und direkt vergebene Rechte stehen nicht
 * darin; geprüft wird weiter über „Ansicht als Rolle“.
 */
final class AutomationRights
{
    /** Wer die Matrix sieht: verwalten, überwachen oder *Rollen: ansehen* in der App. */
    public static function canSee(User $user, ?App $app): bool
    {
        return $app !== null && (ProcessPermissions::canManage($user, $app->id) || ProcessPermissions::canMonitor($user, $app->id)
            || AppPermissions::can($user, 'roles.view', $app->id));
    }

    /**
     * @return array{roles: list<array{name: string, manages: bool}>, sections: list<array{title: string, rows: list<array{definition: ProcessDefinition, kind: string, active: bool, approved: bool, effect: list<array{command: string, table: string|null}>, cells: list<array{start: list<StartSource>, task: bool}>}>}>}
     */
    public function build(App $app): array
    {
        $roles = Role::query()->where('app_id', $app->id)->with('permissions:id,name')->orderBy('name')->get()
            ->map(static fn (Role $role): array => ['name' => (string) $role->name, 'permissions' => $role->permissions->pluck('name')->flip()->all()])
            ->all();
        $buttons = Permission::query()->where('name', 'like', ProcessDefinition::RUN_PERMISSION_PREFIX.'%')->pluck('name')->flip()->all();
        $definitions = ProcessDefinition::query()->where('app_id', $app->id)->whereNull('owner_id')
            ->whereIn('kind', [ProcessFormat::RUN, ProcessFormat::PROCESS, ProcessFormat::RULE])
            ->orderBy('sort_order')->orderBy('id')->get()
            // Regeln nur mit Knopf: Nur sie haben ein Recht je Definition (ProcessPermissions::sync).
            ->filter(static fn (ProcessDefinition $definition): bool => ! $definition->isRule() || isset($buttons[$definition->runPermission()]))
            ->values();
        $groups = ProcessGroup::query()->where('app_id', $app->id)->ordered()->get();
        $documents = $this->documents($definitions);
        $row = fn (ProcessDefinition $definition, ?ProcessGroup $group): array => $this->row($definition, $group, $roles, $documents[(int) $definition->id] ?? null);
        $sections = [];

        foreach ($groups as $group) {
            $rows = $definitions->filter(static fn (ProcessDefinition $d): bool => ! $d->isRule() && $d->process_group_id === $group->id)
                ->map(static fn (ProcessDefinition $d): array => $row($d, $group))->values()->all();

            if ($rows !== []) {
                $sections[] = ['title' => $group->displayName(), 'rows' => $rows];
            }
        }

        $sections[] = ['title' => __('automation.other'), 'rows' => $definitions
            ->filter(static fn (ProcessDefinition $d): bool => ! $d->isRule() && ! $groups->contains('id', $d->process_group_id))
            ->map(static fn (ProcessDefinition $d): array => $row($d, null))->values()->all()];
        $sections[] = ['title' => __('automation.rights.buttons'), 'rows' => $definitions->filter(static fn (ProcessDefinition $d): bool => $d->isRule())
            ->map(static fn (ProcessDefinition $d): array => $row($d, null))->values()->all()];

        return [
            'roles' => array_map(static fn (array $role): array => ['name' => $role['name'], 'manages' => isset($role['permissions'][ProcessPermissions::MANAGE])], $roles),
            'sections' => array_values(array_filter($sections, static fn (array $section): bool => $section['rows'] !== [])),
        ];
    }

    /**
     * @param  list<array{name: string, permissions: array<string, int>}>  $roles
     * @param  array<string, mixed>|null  $document  freigegebene Version
     * @return array{definition: ProcessDefinition, kind: string, active: bool, approved: bool, effect: list<array{command: string, table: string|null}>, cells: list<array{start: list<StartSource>, task: bool}>}
     */
    private function row(ProcessDefinition $definition, ?ProcessGroup $group, array $roles, ?array $document): array
    {
        $tasks = $document === null ? [] : ProcessFormat::taskRoles((array) ($document['steps'] ?? []));
        $groupPermission = $group?->startPermission();

        return [
            'definition' => $definition,
            'kind' => (string) $definition->kind,
            'active' => (bool) $definition->is_active,
            'approved' => $document !== null,
            'effect' => $document === null ? [] : DeclaredEffect::fromArray((array) ($document['effect'] ?? []))->toArray(),
            'cells' => array_map(static fn (array $role): array => [
                'start' => match (true) {
                    isset($role['permissions'][ProcessPermissions::MANAGE]) => [StartSource::Manage],
                    default => array_values(array_filter([
                        isset($role['permissions'][$definition->runPermission()]) ? StartSource::Direct : null,
                        $groupPermission !== null && isset($role['permissions'][$groupPermission]) ? StartSource::Group : null,
                    ])),
                },
                'task' => in_array($role['name'], $tasks, true),
            ], $roles),
        ];
    }

    /**
     * Dokument der freigegebenen Version je Definition, in einer Abfrage.
     *
     * @param  Collection<int, ProcessDefinition>  $definitions
     * @return array<int, array<string, mixed>>
     */
    private function documents(Collection $definitions): array
    {
        $approved = $definitions->filter(static fn (ProcessDefinition $definition): bool => $definition->current_version !== null);

        if ($approved->isEmpty()) {
            return [];
        }

        return ProcessVersion::query()
            ->where(static function (Builder $query) use ($approved): void {
                foreach ($approved as $definition) {
                    $query->orWhere(static fn (Builder $query): Builder => $query->where('process_definition_id', $definition->id)->where('version', $definition->current_version));
                }
            })
            ->get()
            ->mapWithKeys(static fn (ProcessVersion $version): array => [(int) $version->process_definition_id => $version->document()])
            ->all();
    }
}
