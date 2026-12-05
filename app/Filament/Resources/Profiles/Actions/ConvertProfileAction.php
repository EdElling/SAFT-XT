<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Actions;

use App\Apps\AppPermissions;
use App\Apps\PermissionScopes;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Support\AppSelect;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * „In Rolle der App … umwandeln“ (B-220): Ein Profil wird zur Rolle einer App – nur ausdrücklich, nicht mehr über die
 * App-Auswahl im Formular. Systemrechte wirken nur über ein Profil und werden entfernt (Role::removeSystemRightsFromAppRole,
 * B-187 A2); die Mitglieder behalten die Rolle, haben ihre Rechte danach aber nur noch in dieser App. Nur für die zentrale
 * Verwaltung (Policy „update“ auf ein Profil, AppPermissions::authorizeStore gegen die Ziel-App); nie der Super-Admin.
 */
final class ConvertProfileAction
{
    public static function make(): Action
    {
        return Action::make('convertProfile')
            ->label(__('roles.profiles.convert'))
            ->icon('heroicon-o-arrow-right-circle')
            ->color('gray')
            ->visible(fn (Role $record): bool => $record->isProfile() && $record->name !== User::ROLE_SUPER_ADMIN
                && (auth()->user()?->can('update', $record) ?? false) && AppSelect::options('roles.update') !== [])
            ->modalHeading(fn (Role $record): string => __('roles.profiles.convert_heading', ['name' => $record->name]))
            ->modalDescription(fn (Role $record): string => self::description($record))
            ->modalSubmitActionLabel(__('roles.profiles.convert_submit'))
            ->schema([
                AppSelect::make(required: true, permission: 'roles.update'),
            ])
            ->action(function (Role $record, array $data, Action $action): void {
                $user = auth()->user();
                abort_unless($user instanceof User && $record->isProfile() && $record->name !== User::ROLE_SUPER_ADMIN && $user->can('update', $record), 403);
                $appId = (int) $data['app_id'];
                AppPermissions::authorizeStore($user, 'roles.update', $appId, null, true);

                DB::transaction(static function () use ($record, $appId): void {
                    $before = $record->permissions()->pluck('name')->all();
                    $record->update(['app_id' => $appId]);
                    $record->removeSystemRightsFromAppRole();
                    $record->logRelationChange('permissions', $before, $record->permissions()->pluck('name')->all());
                });
                app(PermissionRegistrar::class)->forgetCachedPermissions();

                Notification::make()->success()->title(__('roles.profiles.converted', ['name' => $record->name]))->send();
                $action->redirect(RoleResource::getUrl('edit', ['record' => $record]));
            });
    }

    /** Was das Umwandeln bewirkt, mit den Systemrechten, die entfernt werden. */
    private static function description(Role $record): string
    {
        $system = PermissionScopes::splitSystem($record->permissions()->pluck('name')->all())[1];
        $text = __('roles.profiles.convert_description');

        return $system === [] ? $text : $text.' '.__('roles.profiles.convert_removes_system_rights', ['rights' => implode(', ', array_map(RoleForm::label(...), $system))]);
    }
}
