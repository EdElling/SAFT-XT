<?php

declare(strict_types=1);

namespace App\Apps\Definition;

use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\Role;
use App\Processes\FixedRecipients;
use App\Processes\ProcessFormat;
use App\Processes\ProcessValidator;
use App\Tasks\Types\ProcessStartTask;
use Illuminate\Support\Collection;

/**
 * Regeln, Läufe und Prozesse im App-Paket (B-142 P5.1, Nr. 97): Teil `automations` von `saft-app/1`. Je Definition ihr
 * Schlüssel (UUID), ihr fachlicher Schlüssel als `name`, Art, Bezeichnung und Beschreibung je Sprache, Reihenfolge,
 * Protokoll und das Dokument `saft-process/1` der **freigegebenen** Version. Die Verweise im Dokument gelten in jeder
 * Installation: Tabellen und Felder per Name, Auswertungen und Menüs per Schlüssel, Rollen und Vorlagen per Name,
 * `call` und `process.start` per fachlichem Schlüssel. Installiert wird inaktiv und ohne Freigabe (Nr. 49). Fest gewählte
 * Personen (`to.users`, B-262) reisen nicht mit; beim Aktualisieren bleiben die der Installation je Block erhalten.
 */
final class DefinitionAutomations
{
    /** Verglichene Eigenschaften beim Aktualisieren (ChangePlanner). */
    public const array ATTRS = ['label', 'description', 'sort_order', 'log_verbose', 'group', 'document'];

    /** Verglichene Eigenschaften einer Gruppe (B-273 W3, Nr. 107). */
    public const array GROUP_ATTRS = ['name', 'description', 'sort_order'];

    public function __construct(private readonly ProcessValidator $validator) {}

    /**
     * Definitionen der App für alle (ohne Eigentümerin, nicht vom Assistenten), die zum Paket gehören können.
     *
     * @return Collection<int, ProcessDefinition>
     */
    public static function candidates(App $app): Collection
    {
        return ProcessDefinition::query()->where('app_id', $app->id)->whereNull('owner_id')->whereNull('source_instance_id')
            ->with('process_group')->orderBy('kind')->orderBy('sort_order')->orderBy('key')->get();
    }

    /**
     * Teil `automations`: nur Definitionen mit freigegebener Version (Nutzerentscheid 15.12.2026). Für den Vergleich
     * beim Aktualisieren ($latest) die neueste Version: Ein übernommener, noch nicht freigegebener Entwurf ist der Stand
     * in SAFT, keine eigene Änderung.
     *
     * @return list<array<string, mixed>>
     */
    public function export(App $app, bool $latest = false): array
    {
        return self::candidates($app)->map(static fn (ProcessDefinition $d): ?array => self::item($d, $latest))->filter()->values()->all();
    }

    /**
     * Definitionen ohne Freigabe, die der Export deshalb auslässt (Hinweis im Dialog).
     *
     * @return list<string>
     */
    public static function skipped(App $app): array
    {
        return self::candidates($app)->filter(static fn (ProcessDefinition $d): bool => $d->current_version === null)
            ->map(static fn (ProcessDefinition $d): string => $d->displayName())->values()->all();
    }

    /**
     * Definitionen, deren freigegebene Version fest gewählte Personen nennt (Hinweis im Dialog, B-262).
     *
     * @return list<string>
     */
    public static function withPeople(App $app): array
    {
        return self::candidates($app)->filter(static fn (ProcessDefinition $d): bool => FixedRecipients::present((array) $d->currentVersion()?->document()))
            ->map(static fn (ProcessDefinition $d): string => $d->displayName())->values()->all();
    }

    /** @return array<string, mixed>|null */
    public static function item(ProcessDefinition $definition, bool $latest = false): ?array
    {
        $document = ($latest ? $definition->latestVersion() : $definition->currentVersion())?->document();

        if ($document === null) {
            return null;
        }

        unset($document['key']);
        // Fest gewählte Personen gelten nur in dieser Installation (B-262): Sie reisen nicht mit.
        $document = FixedRecipients::strip($document);

        return [
            'key' => (string) $definition->uuid,
            'name' => (string) $definition->key,
            'kind' => (string) $definition->kind,
            'label' => $definition->getTranslations('name'),
            'description' => $definition->getTranslations('description') ?: null,
            'sort_order' => (int) $definition->sort_order,
            'log_verbose' => (bool) $definition->log_verbose,
            // Gruppe (B-273 W3, Nr. 107) über ihren Schlüssel; ohne Gruppe fehlt die Angabe.
            ...($definition->process_group !== null ? ['group' => (string) $definition->process_group->uuid] : []),
            'document' => $document,
        ];
    }

    /**
     * Teil `automation_groups` (B-273 W3, Nr. 107): Gruppen der App mit Schlüssel, Name und Beschreibung je Sprache
     * und Reihenfolge.
     *
     * @return list<array<string, mixed>>
     */
    public static function groups(App $app): array
    {
        return ProcessGroup::query()->where('app_id', $app->id)->ordered()->get()
            ->map(static fn (ProcessGroup $group): array => [
                'key' => (string) $group->uuid,
                'name' => $group->getTranslations('name'),
                'description' => $group->getTranslations('description') ?: null,
                'sort_order' => (int) $group->sort_order,
            ])->values()->all();
    }

    /**
     * Gruppe anlegen bzw. geänderte Eigenschaften übernehmen (Installieren, Aktualisieren).
     *
     * @param  array<string, mixed>  $item
     */
    public static function saveGroup(App $app, string $key, array $item, bool $partial = false): ProcessGroup
    {
        $values = array_intersect_key([
            'name' => (array) ($item['name'] ?? []),
            'description' => $item['description'] ?? null,
            'sort_order' => (int) ($item['sort_order'] ?? 0),
        ], $partial ? $item : array_flip(self::GROUP_ATTRS));

        $group = ProcessGroup::query()->where('uuid', $key)->first() ?? new ProcessGroup(['uuid' => $key, 'app_id' => $app->id]);
        $group->fill($values)->save();

        return $group;
    }

    /** Kennung der Gruppe mit diesem Schlüssel in der App, sonst null (ohne Gruppe). */
    private static function groupId(int $appId, mixed $key): ?int
    {
        if (! is_string($key) || $key === '') {
            return null;
        }

        $id = ProcessGroup::query()->where('app_id', $appId)->where('uuid', $key)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Rollennamen des Pakets → Namen in dieser Installation: vorhandene Rollen der App über ihren Schlüssel, neue mit
     * dem Namen, den der Installer vergibt (AppInstaller::roleName()).
     *
     * @param  array<int, mixed>  $roles  `roles` des Pakets
     * @return array<string, string>
     */
    public static function roleNames(array $roles, string $prefix, AppInstaller $installer): array
    {
        $names = [];

        foreach ($roles as $role) {
            $name = (string) (((array) $role)['name'] ?? '');
            $installed = Role::query()->where('uuid', (string) (((array) $role)['key'] ?? ''))->value('name');
            $names[$name] = is_string($installed) ? $installed : $installer->roleName($name, $prefix);
        }

        return array_filter($names, static fn (string $installed, string $name): bool => $installed !== $name, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Definition anlegen: inaktiv, ohne Freigabe, Version 1 mit dem Dokument des Pakets.
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, string>  $roleNames  Paket → Installation
     */
    public function create(App $app, array $item, array $roleNames, ?int $userId): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'uuid' => (string) $item['key'],
            'app_id' => $app->id,
            'key' => (string) $item['name'],
            'kind' => (string) $item['kind'],
            ...self::attributes($item),
            'process_group_id' => self::groupId((int) $app->id, $item['group'] ?? null),
            'is_active' => false,
        ]);
        $definition->revise(self::withRoles(FixedRecipients::strip((array) $item['document']), $roleNames), $userId);

        return $definition;
    }

    /**
     * Geänderte Eigenschaften übernehmen. Ein anderes Dokument wird eine neue Version (Entwurf); die freigegebene
     * Version läuft weiter, bis jemand den Entwurf freigibt.
     *
     * @param  array<string, mixed>  $values  Eigenschaften aus ATTRS
     * @param  array<string, string>  $roleNames
     */
    public function update(ProcessDefinition $definition, array $values, array $roleNames, ?int $userId): void
    {
        $definition->fill(self::attributes($values, partial: true));

        if (array_key_exists('group', $values)) {
            $definition->process_group_id = self::groupId((int) $definition->app_id, $values['group']);
        }

        $definition->save();

        // Personen der Installation bleiben je Block erhalten (B-262); ein Paket bringt keine.
        if (array_key_exists('document', $values)) {
            $document = FixedRecipients::restore(FixedRecipients::strip((array) $values['document']), $definition->latestVersion()?->document());
            $definition->revise(self::withRoles($document, $roleNames), $userId);
        }
    }

    /**
     * Prüfhinweise zum neuesten Stand gegen die App. Aufrufe von Prozessen des Pakets, die noch keine Freigabe haben,
     * zählen nicht als Fehler (sie werden gemeinsam freigegeben).
     *
     * @param  list<string>  $packaged  fachliche Schlüssel aus dem Paket
     * @return list<string>
     */
    public function check(ProcessDefinition $definition, array $packaged): array
    {
        $document = $definition->latestVersion()?->document();

        if ($document === null) {
            return [];
        }

        $errors = array_filter(
            $this->validator->validate($document, (int) $definition->app_id)->errors,
            static fn (array $e): bool => ! ($e['code'] === 'processes.call_process' && collect($packaged)->contains(static fn (string $key): bool => str_contains($e['message'], $key))),
        );

        return $errors === [] ? [] : [__('apps.install.warnings.automation', [
            'name' => $definition->displayName(),
            'errors' => implode(' · ', array_slice(array_map(static fn (array $e): string => $e['message'], $errors), 0, 3)),
        ])];
    }

    /**
     * Für eine Kopie: fachliche Schlüssel mit Präfix, Tabellen umbenannt, Schlüssel von Auswertungen und Menüs neu
     * (wie im übrigen Paket), Aufrufe und Starts anderer Prozesse der App nachgeführt.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  callable(?string): ?string  $table
     * @param  array<string, string>  $keyMap  alter Schlüssel → neuer
     * @return array{0: list<array<string, mixed>>, 1: array<string, string>} Definitionen, fachlicher Schlüssel alt → neu
     */
    public static function forCopy(array $items, callable $table, array $keyMap, string $prefix): array
    {
        $names = [];

        foreach ($items as $item) {
            $old = (string) ($item['name'] ?? '');
            $names[$old] = substr($prefix.'_'.$old, 0, 64);
        }

        $copy = static function (mixed $value, ?string $at = null) use (&$copy, $table, $keyMap, $names): mixed {
            if (is_string($value)) {
                return match (true) {
                    $at === 'table' => $table($value),
                    $at === 'process' => $names[$value] ?? $value,
                    default => $keyMap[$value] ?? $value,
                };
            }

            if (! is_array($value)) {
                return $value;
            }

            // Deklarierte Wirkung von process.start nennt den Prozess, nicht eine Tabelle.
            if (($value['command'] ?? null) === ProcessFormat::START && array_key_exists('table', $value) && ! array_key_exists('block', $value)) {
                return [...$value, 'table' => $names[(string) $value['table']] ?? $value['table']];
            }

            foreach ($value as $key => $item) {
                $value[$key] = $copy($item, is_string($key) ? $key : $at);
            }

            return $value;
        };

        return [array_map(static fn (array $item): array => [
            ...$item,
            'key' => $keyMap[(string) $item['key']] ?? $item['key'],
            'name' => $names[(string) $item['name']],
            ...(isset($item['group']) ? ['group' => $keyMap[(string) $item['group']] ?? $item['group']] : []),
            'document' => $copy((array) $item['document']),
        ], $items), $names];
    }

    /**
     * Startrechte und Zeitpläne der Kopie auf die neuen Schlüssel setzen.
     *
     * @param  array<string, mixed>  $definition  ganzes Paket
     * @param  array<string, string>  $names  fachlicher Schlüssel alt → neu
     * @param  array<string, string>  $keyMap
     * @return array<string, mixed>
     */
    public static function copyReferences(array $definition, array $names, array $keyMap): array
    {
        // Startrechte je Definition über den fachlichen Schlüssel, je Gruppe (B-273 W4) über den neuen Schlüssel der Gruppe.
        $rename = static fn (string $p): string => match (true) {
            str_starts_with($p, ProcessDefinition::RUN_PERMISSION_PREFIX) && isset($names[substr($p, strlen(ProcessDefinition::RUN_PERMISSION_PREFIX))]) => ProcessDefinition::RUN_PERMISSION_PREFIX.$names[substr($p, strlen(ProcessDefinition::RUN_PERMISSION_PREFIX))],
            str_starts_with($p, ProcessGroup::START_PERMISSION_PREFIX) && isset($keyMap[substr($p, strlen(ProcessGroup::START_PERMISSION_PREFIX))]) => ProcessGroup::START_PERMISSION_PREFIX.$keyMap[substr($p, strlen(ProcessGroup::START_PERMISSION_PREFIX))],
            default => $p,
        };
        $definition['roles'] = array_map(static function (array $role) use ($rename): array {
            $permissions = array_map($rename, (array) ($role['permissions'] ?? []));
            sort($permissions);

            return [...$role, 'permissions' => $permissions];
        }, (array) ($definition['roles'] ?? []));
        $definition['tasks'] = array_map(static fn (array $task): array => isset($task['parameters'][ProcessStartTask::PARAMETER])
            ? [...$task, 'parameters' => [...$task['parameters'], ProcessStartTask::PARAMETER => $keyMap[(string) $task['parameters'][ProcessStartTask::PARAMETER]] ?? $task['parameters'][ProcessStartTask::PARAMETER]]]
            : $task, (array) ($definition['tasks'] ?? []));

        return $definition;
    }

    /**
     * Rollen in den Dokumenten aller Definitionen auf die Namen dieser Installation setzen.
     *
     * @param  array<int, mixed>  $items
     * @param  array<string, string>  $roleNames
     * @return list<array<string, mixed>>
     */
    public static function mapRoles(array $items, array $roleNames): array
    {
        return array_values(array_map(static fn (mixed $item): array => is_array($item) && is_array($item['document'] ?? null)
            ? [...$item, 'document' => self::withRoles($item['document'], $roleNames)] : (array) $item, $items));
    }

    /**
     * Empfänger `to.role` (Aufgaben, Mitteilungen) auf umbenannte Rollen setzen.
     *
     * @param  array<string, mixed>  $document
     * @param  array<string, string>  $roleNames
     * @return array<string, mixed>
     */
    public static function withRoles(array $document, array $roleNames): array
    {
        if ($roleNames === []) {
            return $document;
        }

        $walk = static function (array $value) use (&$walk, $roleNames): array {
            foreach ($value as $key => $item) {
                if ($key === 'to' && is_array($item) && is_string($item['role'] ?? null) && isset($roleNames[$item['role']])) {
                    $item['role'] = $roleNames[$item['role']];
                }

                $value[$key] = is_array($item) ? $walk($item) : $item;
            }

            return $value;
        };

        return $walk($document);
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private static function attributes(array $item, bool $partial = false): array
    {
        $attributes = [
            'name' => (array) ($item['label'] ?? []),
            'description' => $item['description'] ?? null,
            'sort_order' => (int) ($item['sort_order'] ?? 0),
            'log_verbose' => (bool) ($item['log_verbose'] ?? false),
        ];

        if (! $partial) {
            return $attributes;
        }

        $map = ['label' => 'name', 'description' => 'description', 'sort_order' => 'sort_order', 'log_verbose' => 'log_verbose'];

        return array_intersect_key($attributes, array_flip(array_map(static fn (string $attr): string => $map[$attr], array_keys(array_intersect_key($item, $map)))));
    }
}
