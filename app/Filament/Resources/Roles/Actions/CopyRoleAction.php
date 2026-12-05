<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Actions;

use App\Apps\AppPermissions;
use App\Apps\GrantablePermissions;
use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Support\AppSelect;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Validation\Rules\Unique;

/**
 * Rolle als Vorlage für eine neue kopieren (B-107): Rechte und ausgeblendete Menüeinträge, ohne Mitglieder. Eine Rolle
 * wird in eine App kopiert, in der die Person Rollen anlegen darf (B-187 A2), ein Profil bleibt ein Profil. Aus einer
 * Rolle ein Profil machen geht nur ausdrücklich über „Als Profil kopieren“ (B-220) und nur über ein Profil. Die Kopie
 * erhält nur Rechte, die in die Ziel-App gehören (GrantablePermissions).
 */
final class CopyRoleAction
{
    public static function make(): Action
    {
        return Action::make('copyRole')
            ->label(__('roles.copy.action'))
            ->icon('heroicon-o-document-duplicate')
            ->visible(fn (Role $record): bool => auth()->user()?->can('replicate', $record) ?? false)
            ->modalHeading(fn (Role $record): string => __($record->isProfile() ? 'roles.profiles.copy_heading' : 'roles.copy.heading', ['name' => $record->name]))
            ->modalDescription(fn (Role $record): string => __($record->isProfile() ? 'roles.profiles.copy_description' : 'roles.copy.description'))
            ->fillForm(fn (Role $record): array => ['name' => $record->name.'-kopie', 'app_id' => $record->app_id])
            ->schema(fn (Role $record): array => [
                self::nameInput(),
                // Ein Profil bleibt ein Profil; eine Rolle kommt in eine App (keine Auswahl „Keine“, B-220).
                ...($record->isProfile() ? [] : [AppSelect::make(required: true, permission: 'roles.create')]),
            ])
            ->action(function (Role $record, array $data, Action $action): void {
                $appId = $record->isProfile() ? null : (filled($data['app_id'] ?? null) ? (int) $data['app_id'] : null);
                self::copy($record, (string) $data['name'], $appId, $action);
            });
    }

    /**
     * „Als Profil kopieren“ (B-220): Kopie einer Rolle mit App als Profil, nur mit den Funktionsrechten (Nr. 35). Nur
     * für die zentrale Verwaltung („Rollen: anlegen“ über ein Profil); die Rolle selbst bleibt unverändert.
     */
    public static function asProfile(): Action
    {
        return Action::make('copyAsProfile')
            ->label(__('roles.profiles.copy_as_profile'))
            ->icon('heroicon-o-identification')
            ->color('gray')
            ->visible(fn (Role $record): bool => ! $record->isProfile() && self::mayCreateProfile($record))
            ->modalHeading(fn (Role $record): string => __('roles.profiles.copy_as_profile_heading', ['name' => $record->name]))
            ->modalDescription(__('roles.profiles.copy_as_profile_description'))
            ->fillForm(fn (Role $record): array => ['name' => $record->name.'-profil'])
            ->schema([self::nameInput()])
            ->action(fn (Role $record, array $data, Action $action) => self::copy($record, (string) $data['name'], null, $action));
    }

    private static function nameInput(): TextInput
    {
        return TextInput::make('name')
            ->label(__('common.name'))
            ->required()
            ->maxLength(125)
            ->alphaDash()
            ->unique('roles', 'name', modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('guard_name', 'web'));
    }

    private static function mayCreateProfile(Role $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('replicate', $record) && AppPermissions::can($user, 'roles.create', null);
    }

    private static function copy(Role $record, string $name, ?int $appId, Action $action): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->can('replicate', $record), 403);
        AppPermissions::authorizeStore($user, 'roles.create', $appId);
        $copy = $record->copyAs($name, $appId, GrantablePermissions::isCentral($user, 'create'));
        Notification::make()->success()->title(__('roles.copy.done', ['name' => $copy->name]))->send();
        $action->redirect(($copy->isProfile() ? ProfileResource::class : RoleResource::class)::getUrl('edit', ['record' => $copy]));
    }
}
