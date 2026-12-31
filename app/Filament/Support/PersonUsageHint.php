<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\App;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Processes\PersonChoices;
use App\Processes\PersonPlace;
use App\Processes\PersonUsage;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessUsages;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;

/**
 * Hinweis, bevor eine Person als fest gewählter Empfänger wegfällt (`to.users`, B-292, ARCHITECTURE Nr. 114): beim
 * Deaktivieren, Löschen und Entfernen aus einer Rolle, nach dem Speichern geänderter Rollen als Meldung. Er sperrt nichts.
 * Definitionen nennt er nur, wer ihre Prozesse verwaltet oder überwacht, sonst App und Anzahl.
 */
final class PersonUsageHint
{
    /** Höchstens so viele Namen je Satz. */
    private const int LIMIT = 5;

    /** @return list<Callout> Hinweis im Benutzerformular, sobald „Aktiv“ ausgeschaltet ist */
    public static function whenDeactivating(): array
    {
        $lines = static fn (?User $record, Get $get): array => $record?->exists && $record->is_active && ! $get('is_active')
            ? once(static fn (): array => self::lines([$record], self::receiving([$record])))
            : [];

        return [
            Callout::make(__('users.usages.hint.heading'))
                ->description(static fn (?User $record, Get $get): string => implode(' ', $lines($record, $get)))
                ->warning()
                ->columnSpanFull()
                ->visible(static fn (?User $record, Get $get): bool => $lines($record, $get) !== []),
        ];
    }

    /**
     * Konten in den Papierkorb.
     *
     * @param  iterable<array-key, Model>  $people
     * @return list<Callout>
     */
    public static function leaving(iterable $people): array
    {
        $people = self::persons($people);

        return self::callout(self::lines($people, self::receiving($people)));
    }

    /**
     * Endgültiges Löschen: auch Entwürfe und Abläufe, aus denen die Person schon nichts mehr bekommt.
     *
     * @param  iterable<array-key, Model>  $people
     * @return list<Callout>
     */
    public static function erasing(iterable $people): array
    {
        $people = self::persons($people);
        $usages = self::usages($people);

        return self::callout($usages === [] ? [] : [__('users.usages.hint.erasing', ['people' => self::people($people, $usages), 'list' => self::list($usages)])]);
    }

    /**
     * Entfernen aus einer Rolle: nur Abläufe der App dieser Rolle, und nur, wenn die Person danach wirklich wegfällt.
     *
     * @return list<Callout>
     */
    public static function withoutRole(User $person, Role $role): array
    {
        $without = User::query()->with('roles.permissions')->find($person->getKey());

        if ($role->app_id === null || $without === null) {
            return [];
        }

        $without->setRelation('roles', $without->roles->reject(static fn (mixed $other): bool => $role->is($other))->values());
        $choices = app(PersonChoices::class);
        $appId = (int) $role->app_id;

        $lost = self::filter(self::usages([$person], [$appId]), static fn (PersonPlace $place): bool => $place->live && $place->receives
            && ! $choices->allows($without, $appId, $place->table, []));

        return self::callout(self::lines([$person], $lost));
    }

    /** @return list<PersonUsage> woraus die Person heute bekommt */
    public static function received(User $person): array
    {
        return self::receiving([$person])[(int) $person->getKey()] ?? [];
    }

    /**
     * Meldung nach dem Speichern, wenn die Person durch geänderte Rollen wegfiel.
     *
     * @param  list<PersonUsage>  $before
     */
    public static function notifyLost(User $person, array $before): void
    {
        if ($before === []) {
            return;
        }

        $id = (int) $person->getKey();
        $now = [];

        foreach (self::received($person) as $usage) {
            $now[(int) $usage->usage->definition?->id] = count($usage->places);
        }

        $lost = array_values(array_filter($before, static fn (PersonUsage $usage): bool => ($now[(int) $usage->usage->definition?->id] ?? 0) < count($usage->places)));

        if ($lost !== []) {
            Notification::make()->warning()->persistent()
                ->title(__('users.usages.hint.lost', ['name' => $person->name]))
                ->body(e(implode(' ', self::lines([$person], [$id => $lost]))))
                ->send();
        }
    }

    /**
     * @param  iterable<array-key, Model>  $records
     * @return list<User>
     */
    private static function persons(iterable $records): array
    {
        $people = [];

        foreach ($records as $record) {
            if ($record instanceof User) {
                $people[] = $record;
            }
        }

        return $people;
    }

    /** Darf die angemeldete Person Namen und Link der Definition sehen? */
    public static function sees(ProcessDefinition $definition): bool
    {
        $user = auth()->user();

        return $user instanceof User && ProcessPermissions::seesPersonUsage($user, $definition);
    }

    /**
     * @param  list<User>  $people
     * @param  list<int>|null  $appIds
     * @return array<int, list<PersonUsage>> nur Personen mit Nutzungen
     */
    private static function usages(array $people, ?array $appIds = null): array
    {
        $ids = array_map(static fn (User $person): int => (int) $person->getKey(), $people);

        return array_filter(app(ProcessUsages::class)->ofPeople($ids, $appIds));
    }

    /**
     * @param  list<User>  $people
     * @return array<int, list<PersonUsage>>
     */
    private static function receiving(array $people): array
    {
        return self::filter(self::usages($people), static fn (PersonPlace $place): bool => $place->live && $place->receives);
    }

    /**
     * @param  array<int, list<PersonUsage>>  $usages
     * @param  callable(PersonPlace): bool  $keep
     * @return array<int, list<PersonUsage>>
     */
    private static function filter(array $usages, callable $keep): array
    {
        return array_filter(array_map(static fn (array $list): array => array_values(array_filter(array_map(
            static fn (PersonUsage $usage): ?PersonUsage => $usage->only($keep),
            $list,
        ))), $usages));
    }

    /**
     * @param  list<User>  $people
     * @param  array<int, list<PersonUsage>>  $usages
     * @return list<string>
     */
    private static function lines(array $people, array $usages): array
    {
        if ($usages === []) {
            return [];
        }

        $sole = self::filter($usages, static fn (PersonPlace $place): bool => $place->sole);
        $blocks = self::filter($usages, static fn (PersonPlace $place): bool => $place->blocksSaving);

        return array_values(array_filter([
            __('users.usages.hint.leaving', ['people' => self::people($people, $usages), 'list' => self::list($usages)]),
            $sole === [] ? null : __('users.usages.hint.sole', ['list' => self::list($sole)]),
            $blocks === [] ? null : __('users.usages.hint.blocks', ['list' => self::list($blocks)]),
        ]));
    }

    /**
     * @param  list<User>  $people
     * @param  array<int, list<PersonUsage>>  $usages
     */
    private static function people(array $people, array $usages): string
    {
        return self::shorten(array_values(array_map(static fn (User $person): string => (string) $person->name, array_filter($people, static fn (User $person): bool => isset($usages[(int) $person->getKey()])))));
    }

    /** @param  array<int, list<PersonUsage>>  $usages */
    private static function list(array $usages): string
    {
        $definitions = [];

        foreach ($usages as $list) {
            foreach ($list as $usage) {
                if ($usage->usage->definition !== null) {
                    $definitions[(int) $usage->usage->definition->id] = $usage->usage->definition;
                }
            }
        }

        $apps = App::query()->get()->keyBy('id');
        $name = static fn (int $appId): string => (string) $apps->get($appId)?->displayName();
        [$visible, $hidden] = collect($definitions)->partition(self::sees(...));

        return implode(', ', array_filter([
            self::shorten($visible->map(static fn (ProcessDefinition $d): string => __('users.usages.hint.item', ['name' => $d->displayName(), 'app' => $name((int) $d->app_id)]))->values()->all()),
            ...$hidden->countBy('app_id')->map(static fn (int $count, int|string $appId): string => trans_choice('users.usages.hint.hidden', $count, ['count' => $count, 'app' => $name((int) $appId)]))->values()->all(),
        ]));
    }

    /** @param  list<string>  $names */
    private static function shorten(array $names): string
    {
        $rest = count($names) - self::LIMIT;

        return implode(', ', $rest > 0 ? [...array_slice($names, 0, self::LIMIT), trans_choice('users.usages.hint.more', $rest, ['count' => $rest])] : $names);
    }

    /**
     * @param  list<string>  $lines
     * @return list<Callout>
     */
    private static function callout(array $lines): array
    {
        return $lines === [] ? [] : [Callout::make(__('users.usages.hint.heading'))->description(implode(' ', $lines))->warning()];
    }
}
