<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Concerns\AuditsRelationChanges;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\PermissionRegistrar;

class CreateRole extends CreateRecord
{
    use AuditsRelationChanges;
    use LimitsFormWidth;

    protected static string $resource = RoleResource::class;

    protected function auditedRelations(): array
    {
        return ['permissions' => 'name', 'hiddenMenus' => 'menus.label'];
    }

    /** Ein Profil (Rolle ohne App) behält keine Datenrechte, Zeilenrechte und ausgeblendeten Menüeinträge (B-186). */
    protected function beforeRelationsAudited(): void
    {
        $record = $this->getRecord();

        if ($record instanceof Role) {
            $record->removeAppRightsFromProfile();
        }
    }

    protected function afterRelationsAudited(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
