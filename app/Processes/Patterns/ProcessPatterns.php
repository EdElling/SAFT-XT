<?php

declare(strict_types=1);

namespace App\Processes\Patterns;

use App\Apps\AppPermissions;
use App\Apps\GrantablePermissions;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessValidator;
use App\Support\Translations;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Mitgelieferte Muster (B-272 W2, ARCHITECTURE Nr. 106): Verzeichnis (`config/processes.php`, `patterns`) und
 * Einschalten je Tabelle. Einschalten legt eine Kopie als gewöhnlichen Prozess an (Version 1 mit dem Dokument des
 * Musters, abgeleiteter Wirkung und Herkunft in `pattern`/`pattern_version`), gibt auf Wunsch Rollen das Startrecht und
 * gibt über ProcessApproval frei. Eine neuere Fassung des Musters ändert keine Kopie (nur ein Hinweis).
 */
final readonly class ProcessPatterns
{
    public function __construct(private ProcessValidator $validator, private ProcessApproval $approval) {}

    /** @return array<string, ProcessPattern> */
    public function all(): array
    {
        $patterns = [];

        foreach ((array) config('processes.patterns', []) as $class) {
            $pattern = app((string) $class);

            if ($pattern instanceof ProcessPattern) {
                $patterns[$pattern->key()] = $pattern;
            }
        }

        return $patterns;
    }

    public function get(?string $key): ?ProcessPattern
    {
        return $key === null ? null : ($this->all()[$key] ?? null);
    }

    /**
     * Dokument der Kopie mit der Wirkung, die der Prüfer ableitet.
     *
     * @return array<string, mixed>
     */
    public function document(ProcessPattern $pattern, PatternSettings $settings, int $appId): array
    {
        $document = $pattern->document($settings);
        $document['effect'] = array_map(
            static fn (array $entry): array => array_filter($entry, static fn (mixed $value): bool => $value !== null),
            $this->validator->validate($document, $appId)->derivedEffect()->toArray(),
        );

        return $document;
    }

    /** Vorschlag für den fachlichen Schlüssel: `<muster>_<tabelle>`, bei Bedarf mit `_2`, `_3` …, höchstens 64 Zeichen. */
    public function suggestKey(ProcessPattern $pattern, CustomTable $table): string
    {
        $base = substr($pattern->key().'_'.$table->name, 0, 60);
        $key = $base;

        for ($n = 2; ProcessDefinition::query()->where('key', $key)->exists(); $n++) {
            $key = $base.'_'.$n;
        }

        return $key;
    }

    /**
     * Kopien des Musters für die Tabelle (für den Hinweis beim zweiten Einschalten).
     *
     * @return Collection<int, ProcessDefinition>
     */
    public function copies(ProcessPattern $pattern, CustomTable $table): Collection
    {
        return ProcessDefinition::query()
            ->where('app_id', $table->app_id)
            ->where('pattern', $pattern->key())
            ->orderBy('id')
            ->get()
            ->filter(static fn (ProcessDefinition $definition): bool => ($definition->latestVersion()?->document()['trigger']['table'] ?? null) === $table->name)
            ->values();
    }

    /**
     * Rollen der App, die die Person mit Startrecht versehen darf; Schlüssel ID, Wert Name.
     *
     * @return array<int, string>
     */
    public function grantableRoles(User $user, int $appId): array
    {
        if (! AppPermissions::can($user, 'roles.update', $appId)) {
            return [];
        }

        return Role::query()->where('app_id', $appId)->orderBy('name')->pluck('name', 'id')->map(static fn (mixed $name): string => (string) $name)->all();
    }

    /**
     * Rollen der App mit Leserecht auf die Tabelle (Vorauswahl für „Starten dürfen“).
     *
     * @return list<int>
     */
    public function readingRoles(CustomTable $table): array
    {
        return Role::query()->where('app_id', $table->app_id)
            ->whereHas('permissions', static fn ($query) => $query->where('name', 'data.'.$table->name.'.view'))
            ->pluck('id')->map(static fn (mixed $id): int => (int) $id)->values()->all();
    }

    /**
     * Muster für die Tabelle einschalten.
     *
     * @param  array<string, mixed>  $name  je Sprache
     * @param  array<string, mixed>|null  $description  je Sprache
     * @param  list<int>  $roles  Rollen der App, die das Startrecht bekommen
     *
     * @throws AuthorizationException ohne *Prozesse: verwalten* in der App
     * @throws BusinessRuleException Tabelle, Rolle, Schlüssel oder Name passen nicht
     */
    public function enable(User $user, ProcessPattern $pattern, PatternSettings $settings, string $key, array $name, ?array $description, array $roles, bool $approve): PatternResult
    {
        $table = $settings->table;
        $appId = (int) $table->app_id;

        if (! ProcessPermissions::canManage($user, $appId)) {
            throw new AuthorizationException(__('processes.errors.manage'));
        }

        if (! $table->is_active || $table->isExternal()) {
            throw new BusinessRuleException(__('process_patterns.errors.table'), 'process_patterns.table');
        }

        if (! in_array($settings->assignee, $pattern->assignees() === [] ? [PatternSettings::PERSON] : $pattern->assignees(), true)
            || ($settings->assignee === PatternSettings::ROLE && ! Role::query()->where('app_id', $appId)->where('name', (string) $settings->role)->exists())) {
            throw new BusinessRuleException(__('process_patterns.errors.role'), 'process_patterns.role');
        }

        if (preg_match(ProcessFormat::NAME_PATTERN, $key) !== 1 || ProcessDefinition::query()->where('key', $key)->exists()) {
            throw new BusinessRuleException(__('process_patterns.errors.key_taken', ['key' => $key]), 'process_patterns.key_taken');
        }

        $name = Translations::clean($name, 120);
        $taken = $this->copies($pattern, $table)->first(static fn (ProcessDefinition $copy): bool => array_intersect_assoc(array_map('mb_strtolower', $copy->getTranslations('name')), array_map('mb_strtolower', $name)) !== []);

        if ($name === [] || $taken !== null) {
            throw new BusinessRuleException(__('process_patterns.errors.name_taken', ['name' => Translations::pick($name)]), 'process_patterns.name_taken');
        }

        $document = $this->document($pattern, $settings, $appId);

        $definition = DB::transaction(function () use ($user, $pattern, $appId, $key, $name, $description, $roles, $document): ProcessDefinition {
            $definition = ProcessDefinition::query()->create([
                'app_id' => $appId,
                'key' => $key,
                'kind' => ProcessFormat::PROCESS,
                'name' => $name,
                'description' => Translations::clean($description, 2000) ?: null,
                'is_active' => false,
                'pattern' => $pattern->key(),
                'pattern_version' => $pattern->version(),
            ]);
            $definition->revise($document, (int) $user->id);
            $this->grant($user, $definition, $appId, $roles);

            return $definition;
        });

        if (! $approve) {
            return new PatternResult($definition, false, null);
        }

        $version = $definition->latestVersion();

        try {
            if ($version !== null) {
                $this->approval->approve($version, $user);
            }
        } catch (BusinessRuleException|AuthorizationException $e) {
            return new PatternResult($definition->refresh(), false, $e->getMessage());
        }

        return new PatternResult($definition->refresh(), true, null);
    }

    /** Fassung des Musters, wenn sie neuer ist als die der Kopie; sonst null. */
    public function newerVersion(ProcessDefinition $definition): ?int
    {
        $pattern = $this->get($definition->pattern);

        return $pattern !== null && $pattern->version() > (int) $definition->pattern_version ? $pattern->version() : null;
    }

    /** @param  list<int>  $roles */
    private function grant(User $user, ProcessDefinition $definition, int $appId, array $roles): void
    {
        $allowed = GrantablePermissions::filter([$definition->runPermission()], $appId, GrantablePermissions::isCentral($user, 'update'));
        $ids = array_intersect(array_map('intval', $roles), array_keys($this->grantableRoles($user, $appId)));

        if ($allowed === [] || $ids === []) {
            return;
        }

        foreach (Role::query()->whereKey($ids)->get() as $role) {
            /** @var Role $role */
            $role->givePermissionTo($allowed);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
