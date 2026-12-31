<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles\RelationManagers;

use App\Apps\AppPermissions;
use App\Apps\AssignableRoles;
use App\Filament\Support\PersonUsageHint;
use App\Filament\Support\RowIcons;
use App\Models\IdentityProvider;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reiter „Mitglieder“ einer Rolle mit App (B-187 A3, APP_ADMIN.md §7): Personen der Rolle mit Name und E-Mail; „Person
 * hinzufügen“ sucht unter allen aktiven Personen, „Entfernen“ entzieht die Rolle (sich selbst mit eigener Rückfrage).
 * Sehen mit „Rollen: anzeigen“, ändern mit „Rollen: zuweisen“ in der App der Rolle (AssignableRoles). Profile und der
 * Super-Admin haben keinen Reiter; ihre Mitglieder pflegt die zentrale Verwaltung im Benutzerformular. Super-Admin-Konten
 * ändert nur ein Super-Admin (wie UserPolicy). Jede Änderung steht im Änderungsprotokoll der Person.
 */
class MembersRelationManager extends RelationManager
{
    protected static string $relationship = 'users';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('roles.members.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $ownerRecord instanceof Role
            && $ownerRecord->app_id !== null
            && $ownerRecord->name !== User::ROLE_SUPER_ADMIN
            && $user instanceof User
            && AppPermissions::can($user, 'roles.view', $ownerRecord->app_id);
    }

    /** Auch auf der Seite „Ansehen“ änderbar: Wer nur zuweisen darf, kommt nur dorthin. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            // Rollenabgleich per SSO überschreibt bei der nächsten Anmeldung, was hier geändert wird.
            Callout::make(fn (): string => __('roles.members.sso_managed', ['providers' => implode(', ', $this->ssoProviders())]))
                ->warning()
                ->visible(fn (): bool => $this->ssoProviders() !== []),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modelLabel(__('roles.members.model'))
            ->pluralModelLabel(__('roles.members.plural'))
            ->columns([
                TextColumn::make('name')->label(__('common.name'))->searchable()->sortable(),
                TextColumn::make('email')->label(__('common.email'))->searchable()->sortable(),
                IconColumn::make('is_active')->label(__('common.active'))->boolean(),
            ])
            ->defaultSort('name')
            ->headerActions([
                // Eigene Aktion statt AttachAction: deren Auswahl fragt „select distinct users.*“ ab, was PostgreSQL bei
                // JSON-Spalten ablehnt; so steht auch die Suche ganz in der Hand der Prüfung (candidates).
                Action::make('addMember')
                    ->label(__('roles.members.add'))
                    ->icon('heroicon-o-user-plus')
                    ->modalHeading(__('roles.members.add_heading'))
                    ->modalWidth(Width::Large)
                    ->schema([
                        Select::make('user_id')
                            ->label(__('roles.members.model'))
                            ->required()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => $this->candidates(User::query())
                                ->where(fn (Builder $query): Builder => $query
                                    ->whereLike('name', '%'.$search.'%')
                                    ->orWhereLike('email', '%'.$search.'%'))
                                ->orderBy('name')->limit(50)->get()
                                ->mapWithKeys(static fn (User $user): array => [$user->id => "{$user->name} ({$user->email})"])->all())
                            ->getOptionLabelUsing(static fn (mixed $value): ?string => ($user = User::query()->find($value)) instanceof User ? "{$user->name} ({$user->email})" : null),
                    ])
                    ->visible(fn (): bool => $this->canAssign())
                    ->authorize(fn (): bool => $this->canAssign())
                    ->action(function (array $data): void {
                        $person = $this->candidates(User::query())->whereKey($data['user_id'] ?? null)->first();
                        abort_unless($person instanceof User, 404);
                        $this->change($person, attach: true);
                        Notification::make()->success()->title(__('roles.members.added', ['name' => $person->name]))->send();
                    }),
            ])
            ->recordActions(RowIcons::of([
                DetachAction::make()
                    ->label(__('roles.members.remove'))
                    ->modalSubmitActionLabel(__('roles.members.remove'))
                    ->modalHeading(fn (User $record): string => __('roles.members.remove_heading', ['name' => $record->name]))
                    ->modalDescription(fn (User $record): string => $record->is(auth()->user())
                        ? __('roles.members.remove_self')
                        : __('roles.members.remove_confirm', ['name' => $record->name, 'role' => $this->role()->name]))
                    ->schema(fn (User $record): array => PersonUsageHint::withoutRole($record, $this->role()))
                    ->visible(fn (User $record): bool => $this->canAssign() && $this->mayChange($record))
                    ->authorize(fn (User $record): bool => $this->canAssign() && $this->mayChange($record))
                    ->action(function (User $record): void {
                        $this->change($record, attach: false);
                        Notification::make()->success()->title(__('roles.members.removed', ['name' => $record->name]))->send();
                    }),
            ]));
    }

    private function role(): Role
    {
        $role = $this->getOwnerRecord();
        abort_unless($role instanceof Role, 404);

        return $role;
    }

    private function editor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function canAssign(): bool
    {
        return AssignableRoles::canAssign($this->editor(), $this->role());
    }

    /** Super-Admin-Konten ändert nur ein Super-Admin (UserPolicy::canManage). */
    private function mayChange(User $person): bool
    {
        return ! $person->isSuperAdmin() || $this->editor()->isSuperAdmin();
    }

    /**
     * Wer hinzugefügt werden kann: aktive Personen (gelöschte schliesst SoftDeletes aus), ohne Super-Admin-Konten für
     * andere als Super-Admins.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    private function candidates(Builder $query): Builder
    {
        $query->where($query->qualifyColumn('is_active'), true)
            ->whereDoesntHave('roles', fn (Builder $roles): Builder => $roles->whereKey($this->role()->getKey()));

        if (! $this->editor()->isSuperAdmin()) {
            $query->whereDoesntHave('roles', static fn (Builder $roles): Builder => $roles->where('name', User::ROLE_SUPER_ADMIN));
        }

        return $query;
    }

    /** Zuweisen bzw. entziehen, auf dem Server geprüft, im Änderungsprotokoll der Person (auslösend: angemeldete Person). */
    private function change(User $person, bool $attach): void
    {
        $role = $this->role();
        abort_unless($this->canAssign() && $this->mayChange($person), 403);

        $before = $person->roles()->pluck('name')->all();

        if ($attach) {
            $person->assignRole($role);
        } else {
            $person->removeRole($role);
        }

        $person->logRelationChange('roles', $before, $person->roles()->pluck('name')->all());
    }

    /**
     * Identity Provider mit Rollenabgleich, deren Zuordnungen diese Rolle enthalten.
     *
     * @return list<string>
     */
    private function ssoProviders(): array
    {
        return IdentityProvider::query()
            ->where('is_enabled', true)
            ->whereHas('roleMappings', fn (Builder $query): Builder => $query->where('role_id', $this->role()->getKey()))
            ->get()
            ->filter(static fn (IdentityProvider $provider): bool => (bool) $provider->setting('role_sync'))
            ->map(static fn (IdentityProvider $provider): string => (string) $provider->name)
            ->values()
            ->all();
    }
}
