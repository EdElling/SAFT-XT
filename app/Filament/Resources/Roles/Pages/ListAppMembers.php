<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\Pages;

use App\Apps\AppPermissions;
use App\Apps\CurrentApp;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Support\AppSelect;
use App\Models\Role;
use App\Models\User;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Übersicht „Personen der App“ (B-187 A3, APP_ADMIN.md §7): wer welche Rolle der App hat. Sie ersetzt für
 * App-Administratoren die Benutzerliste, die sie nicht sehen. Nur Apps, in denen die Person „Rollen: anzeigen“ hat;
 * nur lesend – zugewiesen wird im Reiter „Mitglieder“ der Rolle. Erreichbar aus der Rollenliste (mit A4 auch aus „Apps“).
 */
class ListAppMembers extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = RoleResource::class;

    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return $user instanceof User && AppPermissions::anywhere($user, 'roles.view');
    }

    public function getTitle(): string|Htmlable
    {
        return __('roles.app_members.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Text::make(__('roles.app_members.help'))->color('gray'),
            EmbeddedTable::make(),
        ]);
    }

    /** @return list<int> */
    private function allowedAppIds(): array
    {
        $user = auth()->user();

        return $user instanceof User ? AppPermissions::appIds($user, 'roles.view') : [];
    }

    /** @return list<int> gewählte App bzw. alle erlaubten */
    private function shownAppIds(): array
    {
        $allowed = $this->allowedAppIds();
        $selected = $this->tableFilters['app_id']['value'] ?? null;

        return filled($selected) ? array_values(array_intersect($allowed, [(int) $selected])) : $allowed;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => User::query()
                ->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('roles.app_id', $this->allowedAppIds()))
                ->with('roles.app'))
            ->columns([
                TextColumn::make('name')->label(__('common.name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('common.email'))->searchable()->sortable(),
                TextColumn::make('app_roles')
                    ->label(__('roles.app_members.roles'))
                    ->badge()
                    ->state(fn (User $record): array => $record->roles
                        ->filter(fn (mixed $role): bool => $role instanceof Role && in_array($role->app_id, $this->shownAppIds(), true))
                        ->map(fn (Role $role): string => count($this->shownAppIds()) === 1 ? $role->name : $role->labelWithApp())
                        ->sort()->values()->all()),
                IconColumn::make('is_active')->label(__('common.active'))->boolean(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('app_id')
                    ->label(__('apps.app'))
                    ->options(fn (): array => AppSelect::options('roles.view'))
                    ->default(function (): ?string {
                        $user = auth()->user();
                        $current = $user instanceof User ? app(CurrentApp::class)->id($user) : null;

                        return $current !== null && in_array($current, $this->allowedAppIds(), true) ? (string) $current : null;
                    })
                    ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                        ? $query
                        : $query->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('roles.app_id', $this->shownAppIds()))),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false);
    }
}
