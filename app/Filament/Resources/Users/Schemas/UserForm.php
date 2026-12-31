<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Schemas;

use App\Ai\AiConfig;
use App\Apps\AssignableRoles;
use App\Auth\AuthConfiguration;
use App\Filament\Support\PersonUsageHint;
use App\Models\Role;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('users.form.master_data'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('common.name'))
                            ->required()
                            ->maxLength(255),
                        // Unique inkl. gelöschter User, da der DB-Index sie ebenfalls umfasst.
                        TextInput::make('email')
                            ->label(__('common.email'))
                            ->email()
                            ->required()
                            ->maxLength(255)
                            // Gespeichert wird normalisiert, also auch so auf Dubletten prüfen.
                            ->mutateStateForValidationUsing(fn (?string $state): ?string => $state === null ? null : User::normalizeEmail($state))
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label(__('users.form.password'))
                            ->password()
                            ->revealable()
                            // Sonst trägt der Browser das gespeicherte Anmeldepasswort ein (nur hier, nicht in der
                            // Bestätigung) – und Speichern scheitert an „stimmt nicht überein“.
                            ->autocomplete('new-password')
                            ->rule(Password::defaults())
                            // Im reinen SSO-Modus optional: Benutzer ohne Passwort melden sich nur per SSO an.
                            ->required(fn (string $operation): bool => $operation === 'create' && app(AuthConfiguration::class)->allowsLocalLogin())
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->confirmed()
                            ->helperText(fn (string $operation): ?string => match (true) {
                                $operation === 'edit' => __('users.form.password_keep'),
                                ! app(AuthConfiguration::class)->allowsLocalLogin() => __('users.form.password_sso'),
                                default => null,
                            }),
                        TextInput::make('password_confirmation')
                            ->label(__('users.form.password_confirmation'))
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->requiredWith('password')
                            ->dehydrated(false),
                        Toggle::make('is_active')
                            ->label(__('common.active'))
                            ->default(true)
                            ->helperText(__('users.form.inactive_help'))
                            // Selbst-Aussperren verhindern.
                            ->disabled(fn (?User $record): bool => $record !== null && $record->is(auth()->user()))
                            ->live(),
                        // Vor dem Speichern: wo die Person fest als Empfänger genannt ist (B-292).
                        ...PersonUsageHint::whenDeactivating(),
                    ]),
                Section::make(__('common.permissions'))
                    ->schema([
                        // Nur Rollen, die die bearbeitende Person zuweisen darf (B-187 A3, AssignableRoles). Andere Rollen
                        // der Person bleiben beim Speichern unberührt (Filament entfernt nur Werte dieser Abfrage) und
                        // stehen darunter; geprüft wird auf dem Server (CreateUser/EditUser).
                        Select::make('roles')
                            ->label(__('common.roles'))
                            ->relationship(
                                'roles',
                                'name',
                                modifyQueryUsing: fn (Builder $query): Builder => self::editor() instanceof User
                                    ? AssignableRoles::scope($query, self::editor())
                                    : $query->whereKey([]),
                            )
                            // Gegliedert in Profile und Rollen mit App in Klammern (B-220); gesucht wird in der vorgeladenen
                            // Liste, damit die Gliederung auch beim Suchen bleibt.
                            ->options(fn (): array => self::editor() instanceof User
                                ? Role::groupedOptions(AssignableRoles::scope(Role::query(), self::editor())->get(), 'id')
                                : [])
                            ->getOptionLabelFromRecordUsing(fn (Role $record): string => $record->choiceLabel())
                            ->getSearchResultsUsing(null)
                            ->multiple()
                            ->preload()
                            ->searchable()
                            // Konfigurierte Standardrolle beim Anlegen vorauswählen, wenn die Person sie zuweisen darf.
                            ->default(fn (): array => self::defaultRoleIds()),
                        Text::make(fn (?User $record): string => __('users.form.other_roles', ['roles' => self::otherRoles($record)]))
                            ->color('gray')
                            ->visible(fn (?User $record): bool => self::otherRoles($record) !== ''),
                        // Nur wenn ein KI-Anbieter eingerichtet ist; leer = Standard, 0 = gesperrt.
                        TextInput::make('ai_daily_limit')
                            ->label(__('assistant.user_limit'))
                            ->helperText(fn (): string => __('assistant.user_limit_help', ['default' => app(AiConfig::class)->defaultDailyLimit()]))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10000)
                            ->visible(fn (): bool => app(AiConfig::class)->configured()),
                    ]),
            ]);
    }

    private static function editor(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /** @return list<int> */
    private static function defaultRoleIds(): array
    {
        $role = app(AuthConfiguration::class)->defaultRole();
        $editor = self::editor();

        return $role instanceof Role && $editor !== null && AssignableRoles::canAssign($editor, $role) ? [(int) $role->getKey()] : [];
    }

    /** Rollen der Person, die die bearbeitende Person nicht zuweisen darf (bleiben unverändert), gegliedert als Text. */
    private static function otherRoles(?User $record): string
    {
        $editor = self::editor();

        if ($record === null || ! $record->exists || $editor === null) {
            return '';
        }

        $roles = $record->roles()->get()
            ->filter(static fn (mixed $role): bool => $role instanceof Role && ! AssignableRoles::canAssign($editor, $role));

        return $roles->isEmpty() ? '' : Role::groupedText($roles);
    }
}
