<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\Roles\Pages\Concerns\OpensProfilesAsProfiles;
use App\Filament\Resources\Roles\RoleResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * Rolle ansehen (B-187 A3): das Rollenformular nur lesend, darunter die Reiter „Mitglieder“ und „Änderungsprotokoll“.
 * Wer Rollen der App nur anzeigen und zuweisen darf, aber nicht bearbeiten, pflegt hier die Mitglieder.
 */
class ViewRole extends ViewRecord
{
    use LimitsFormWidth;
    use OpensProfilesAsProfiles;

    protected static string $resource = RoleResource::class;

    protected function profilePage(): string
    {
        return 'view';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
