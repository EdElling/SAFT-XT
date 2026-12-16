<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\StartRoles;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;

/**
 * Feld „Starten dürfen: Rollen“ in den Formularen „Lauf“, „Prozess“ und „Gruppe“ (B-273 W4, ARCHITECTURE Nr. 108,
 * WORKFLOWS.md §6 Punkt 2): schreibt nach dem Speichern dasselbe Recht wie das Rollenformular, über `StartRoles`. Wer
 * die Rollen der App nicht bearbeiten darf, sieht statt der Auswahl eine Zeile mit den Rollen.
 */
final class StartRolesField
{
    /**
     * Gruppe einer Definition für den Hinweis „Über die Gruppe … dürfen ausserdem starten“.
     *
     * @return array{group: string, permission: string}|null
     */
    public static function groupOf(?Model $record): ?array
    {
        $group = $record instanceof ProcessDefinition && ! $record->isPersonal() ? $record->process_group : null;

        return $group === null ? null : ['group' => $group->displayName(), 'permission' => $group->startPermission()];
    }

    /**
     * @param  \Closure(Model): ?string  $permission  Startrecht des gespeicherten Datensatzes
     * @param  \Closure(mixed, ?Model): bool|null  $hidden
     * @param  \Closure(?Model): ?array{group: string, permission: string}|null  $group  Gruppe der Definition (Hinweis)
     * @return list<CheckboxList|Text>
     */
    public static function make(\Closure $permission, string $help, ?\Closure $hidden = null, ?\Closure $group = null): array
    {
        $appId = static fn (Get $get, ?Model $record): ?int => filled($id = $record?->getAttribute('app_id') ?? $get('app_id')) ? (int) $id : null;
        $grantable = static fn (Get $get, ?Model $record): array => ($user = auth()->user()) instanceof User && ($id = $appId($get, $record)) !== null
            ? StartRoles::grantable($user, $id) : [];
        $holders = static fn (Get $get, ?Model $record): array => $record !== null && $record->exists && ($name = $permission($record)) !== null && ($id = $appId($get, $record)) !== null
            ? StartRoles::holders($name, $id) : [];
        $isHidden = static fn (mixed $livewire, ?Model $record): bool => $hidden !== null && $hidden($livewire, $record);

        return [
            CheckboxList::make('start_roles')
                ->label(__('automation.start_roles.label'))
                ->helperText($help)
                ->options($grantable)
                ->columns(3)
                ->columnSpanFull()
                ->dehydrated(false)
                ->afterStateHydrated(static fn (CheckboxList $component, Get $get, ?Model $record): mixed => $component->state(array_map('strval', array_keys($holders($get, $record)))))
                ->saveRelationshipsUsing(static function (CheckboxList $component, Model $record) use ($permission): void {
                    $user = auth()->user();
                    $name = $permission($record);

                    if ($user instanceof User && $name !== null && filled($record->getAttribute('app_id'))) {
                        StartRoles::sync($user, $name, (int) $record->getAttribute('app_id'), (array) $component->getState());
                    }
                })
                ->hidden(static fn (Get $get, mixed $livewire, ?Model $record): bool => $isHidden($livewire, $record) || $grantable($get, $record) === []),
            // Ohne *Rollen: bearbeiten*: nur lesen.
            Text::make(static fn (Get $get, ?Model $record): string => __('automation.start_roles.read_only', [
                'roles' => implode(', ', $holders($get, $record)) ?: __('automation.start_roles.none'),
            ]))
                ->color('gray')
                ->columnSpanFull()
                ->visible(static fn (Get $get, mixed $livewire, ?Model $record): bool => ! $isHidden($livewire, $record) && $record?->exists === true && $grantable($get, $record) === []),
            // Definition in einer Gruppe: wer über die Gruppe zusätzlich starten darf (additiv, Frage 5).
            Text::make(static function (Get $get, ?Model $record) use ($group, $appId): string {
                $info = $group === null ? null : $group($record);
                $id = $appId($get, $record);

                return $info === null || $id === null ? '' : __('automation.start_roles.via_group', [
                    'group' => $info['group'],
                    'roles' => implode(', ', StartRoles::holders($info['permission'], $id)) ?: __('automation.start_roles.none'),
                ]);
            })
                ->color('gray')
                ->columnSpanFull()
                ->visible(static fn (mixed $livewire, ?Model $record): bool => $group !== null && ! $isHidden($livewire, $record) && $group($record) !== null),
        ];
    }
}
