<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\Pages\CreateRole;

/** Profil anlegen (B-220): wie eine Rolle, aber ausdrücklich ohne App – sonst käme sie bei nur einer App zu dieser. */
class CreateProfile extends CreateRole
{
    protected static string $resource = ProfileResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return [...$data, 'app_id' => null];
    }
}
