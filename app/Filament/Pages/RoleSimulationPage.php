<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Auth\RoleSimulation;
use App\DynamicData\UserChoices;
use App\Filament\Concerns\LimitsFormWidth;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

/**
 * „Ansicht als Rolle“ starten (nur Super-Admins, Benutzermenü). Danach gelten bis zum Beenden
 * ausschließlich die Rechte der gewählten Rolle (siehe RoleSimulation). Wahlweise mit einer Person, die in den
 * Zeilenrechten als user() gilt („Ansicht als Rolle und Person“, B-020 Z2d).
 */
class RoleSimulationPage extends Page
{
    use LimitsFormWidth;

    protected static ?string $slug = 'role-simulation';

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && ! app(RoleSimulation::class)->isActive() && app(RoleSimulation::class)->canSimulate($user);
    }

    public function getTitle(): string
    {
        return __('role_simulation.title');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make()
                    ->description(__('role_simulation.help'))
                    ->schema([
                        // Mehrere Rollen: so, wie eine Person sie tatsächlich hat (z. B. „benutzer“ + „forschung“). Gegliedert
                        // in Profile und Rollen (mit App in Klammern, B-220); gespeichert unter roles.profiles bzw. roles.roles.
                        Fieldset::make(__('role_simulation.roles'))->columns(1)->schema([
                            Text::make(__('role_simulation.roles_help'))->color('gray'),
                            ...array_map(static fn (array $group): CheckboxList => CheckboxList::make('roles.'.$group['key'])
                                ->label($group['label'])
                                ->options(collect($group['roles'])->mapWithKeys(static fn (Role $role): array => [(int) $role->getKey() => $role->choiceLabel()])->all())
                                ->default(collect($group['roles'])->filter(static fn (Role $role): bool => $role->name === User::ROLE_DEFAULT)->map(static fn (Role $role): int => (int) $role->getKey())->values()->all())
                                ->columns(3), self::roleGroups()),
                        ]),
                        // Person nur für user() in den Einschränkungen der Zeilenrechte; die Rechte bleiben die der Rollen.
                        Select::make('person')
                            ->label(__('role_simulation.person'))
                            ->helperText(__('role_simulation.person_help'))
                            ->options(fn (): array => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])
                                ->mapWithKeys(static fn (User $user): array => [(int) $user->id => UserChoices::label($user)])->all())
                            ->searchable()
                            ->nullable(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('start')
                ->footer([Actions::make([Action::make('start')->label(__('role_simulation.start'))->submit('start')])]),
        ]);
    }

    /** @return list<array{key: string, label: string, roles: list<Role>}> */
    private static function roleGroups(): array
    {
        return Role::groups(Role::query()->where('name', '!=', User::ROLE_SUPER_ADMIN)->get());
    }

    public function start(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $state = $this->form->getState();
        $ids = array_map('intval', array_merge([], ...array_values(array_map(static fn (mixed $ids): array => (array) $ids, (array) ($state['roles'] ?? [])))));

        if ($ids === []) {
            Notification::make()->danger()->title(__('role_simulation.roles_required'))->send();

            return;
        }

        $roles = Role::query()->whereKey($ids)->get();
        $person = filled($state['person'] ?? null) ? User::query()->where('is_active', true)->find((int) $state['person']) : null;

        app(RoleSimulation::class)->start($user, $roles, $person);

        $this->redirect(Dashboard::getUrl(), navigate: false);
    }
}
