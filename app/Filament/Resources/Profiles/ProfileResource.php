<?php

declare(strict_types=1);

namespace App\Filament\Resources\Profiles;

use App\Apps\AppPermissions;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Profiles\Pages\CreateProfile;
use App\Filament\Resources\Profiles\Pages\EditProfile;
use App\Filament\Resources\Profiles\Pages\ListProfiles;
use App\Filament\Resources\Profiles\Pages\ViewProfile;
use App\Filament\Resources\Profiles\Tables\ProfilesTable;
use App\Filament\Resources\Roles\Schemas\RoleForm;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\Role;
use App\Models\User;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Profile (Rollen ohne App, ARCHITECTURE Nr. 35) als eigener Eintrag neben „Rollen“ (B-220): eigene Liste, eigenes
 * Formular ohne App-Auswahl, nur für die zentrale Verwaltung („Rollen: anzeigen“ über ein Profil, Nr. 60). Gleiches
 * Model und gleiche Rechteprüfung wie RoleResource (RolePolicy, GrantablePermissions, StoresInPermittedApp).
 */
class ProfileResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = Role::class;

    protected static ?string $slug = 'profiles';

    protected static ?string $recordTitleAttribute = 'name';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && AppPermissions::can($user, 'roles.view', null);
    }

    /** Nur Rollen ohne App; ohne „Rollen: anzeigen“ über ein Profil leer (AppPermissions::scope). */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = AppPermissions::scope(parent::getEloquentQuery(), $user instanceof User ? $user : null, 'roles.view');

        return $query->whereNull($query->qualifyColumn('app_id'));
    }

    public static function getModelLabel(): string
    {
        return __('roles.profiles.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('roles.profiles.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return RoleForm::configure($schema, profile: true);
    }

    public static function table(Table $table): Table
    {
        return ProfilesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProfiles::route('/'),
            'create' => CreateProfile::route('/create'),
            'view' => ViewProfile::route('/{record}'),
            'edit' => EditProfile::route('/{record}/edit'),
        ];
    }
}
