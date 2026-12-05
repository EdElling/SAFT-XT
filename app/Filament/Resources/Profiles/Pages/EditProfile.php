<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Resources\Profiles\Actions\ConvertProfileAction;
use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\Actions\CopyRoleAction;
use App\Filament\Resources\Roles\Pages\EditRole;
use Filament\Actions\DeleteAction;

/** Profil bearbeiten (B-220): Formular ohne App-Auswahl; zur Rolle einer App wird es nur über „Umwandeln“. */
class EditProfile extends EditRole
{
    protected static string $resource = ProfileResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return [...$data, 'app_id' => null];
    }

    protected function getHeaderActions(): array
    {
        return [
            CopyRoleAction::make(),
            ConvertProfileAction::make(),
            DeleteAction::make(),
        ];
    }
}
