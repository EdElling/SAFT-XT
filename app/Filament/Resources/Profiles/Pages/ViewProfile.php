<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles\Pages;

use App\Filament\Resources\Profiles\ProfileResource;
use App\Filament\Resources\Roles\Pages\ViewRole;

/** Profil ansehen (B-220), für die zentrale Verwaltung ohne „Rollen: bearbeiten“. */
class ViewProfile extends ViewRole
{
    protected static string $resource = ProfileResource::class;
}
