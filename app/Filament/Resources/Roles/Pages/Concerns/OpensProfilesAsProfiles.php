<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages\Concerns;

use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\Role;

/**
 * Ein Profil unter der Adresse einer Rolle (alte Links, Lesezeichen) öffnet die Profilseite (B-220). Nur beim Aufruf der
 * Adresse einer Seite von RoleResource (die Profilseiten erben die Rollenseiten); die Rechteprüfung bleibt die der
 * Rollenseite, die Umleitung ist nur Darstellung.
 */
trait OpensProfilesAsProfiles
{
    public function mount(int|string $record): void
    {
        parent::mount($record);

        $role = $this->getRecord();

        if (request()->routeIs(RoleResource::getRouteBaseName().'.*') && $role instanceof Role && $role->isProfile()) {
            $page = $this->profilePage();
            $this->redirect(ProfileResource::getUrl($page === 'edit' && ! ProfileResource::canEdit($role) ? 'view' : $page, ['record' => $role]));
        }
    }

    abstract protected function profilePage(): string;
}
