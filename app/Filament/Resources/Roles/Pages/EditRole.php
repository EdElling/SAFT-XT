<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Apps\GrantablePermissions;
use App\Filament\Concerns\AuditsRelationChanges;
use App\Filament\Concerns\DetectsConcurrentEdits;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Concerns\StoresInPermittedApp;
use App\Filament\Resources\Roles\Actions\CopyRoleAction;
use App\Filament\Resources\Roles\Pages\Concerns\OpensProfilesAsProfiles;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;
use App\Models\User;
use App\Processes\ApprovalWatch;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    use AuditsRelationChanges;
    use DetectsConcurrentEdits;
    use LimitsFormWidth;
    use OpensProfilesAsProfiles;
    use StoresInPermittedApp;

    protected static string $resource = RoleResource::class;

    protected function profilePage(): string
    {
        return 'edit';
    }

    protected function appPermissionPrefix(): string
    {
        return 'roles';
    }

    /**
     * Keine Rechteausweitung (B-187 A2): Jedes neu angehakte Funktionsrecht muss der Rolle in ihrer App gegeben werden
     * dürfen (GrantablePermissions); Datenrechte begrenzt die Matrix über die hier schon geprüfte App.
     */
    protected function authorizeRecordDetails(Model $record, User $user, string $action): void
    {
        $requested = Permission::query()->whereKey(array_map('intval', (array) ($this->data['permissions'] ?? [])))->pluck('name')->all();
        $existing = $record instanceof Role && $record->exists ? $record->permissions()->pluck('name')->all() : [];
        $appId = $record->getAttribute('app_id');

        GrantablePermissions::authorize($user, $appId === null ? null : (int) $appId, $requested, $existing, $action);
    }

    protected function auditedRelations(): array
    {
        return ['permissions' => 'name', 'hiddenMenus' => 'menus.label'];
    }

    /**
     * Ein Profil (Rolle ohne App) behält keine Datenrechte, Zeilenrechte und ausgeblendeten Menüeinträge (B-186), eine
     * Rolle mit App keine Systemrechte (B-187 A2).
     */
    protected function beforeRelationsAudited(): void
    {
        $record = $this->getRecord();

        if ($record instanceof Role) {
            $record->removeAppRightsFromProfile();
            $record->removeSystemRightsFromAppRole();
        }
    }

    // Filament synchronisiert Permissions direkt per Relation -> Spatie-Cache manuell leeren und, weil spatie dabei
    // keine Ereignisse auslöst, die Freigaben der Mitglieder prüfen lassen (B-225).
    protected function afterRelationsAudited(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (($record = $this->getRecord()) instanceof Role) {
            app(ApprovalWatch::class)->role($record);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            CopyRoleAction::make(),
            CopyRoleAction::asProfile(),
            DeleteAction::make(),
        ];
    }
}
