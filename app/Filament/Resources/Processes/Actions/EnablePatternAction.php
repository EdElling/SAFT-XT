<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Actions;

use App\Apps\AppPermissions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Support\AppSelect;
use App\Filament\Support\TranslatableInputs;
use App\Models\CustomTable;
use App\Models\Role;
use App\Models\User;
use App\Processes\Patterns\PatternSettings;
use App\Processes\Patterns\ProcessPattern;
use App\Processes\Patterns\ProcessPatterns;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSummary;
use App\Support\Translations;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Muster einschalten“ (B-272 W2, ARCHITECTURE Nr. 106): ein Dialog unter Automatisierung › Prozesse (App und Tabelle
 * wählen) und im Table-Designer (Tabelle fest). Werte, die ein ausgeblendetes Feld trüge, leitet die Aktion selbst ab
 * (Tabelle aus dem Datensatz, Zuständig aus dem Muster), nicht aus dem Formular (Lehre aus W1).
 */
final class EnablePatternAction
{
    /** Unter Automatisierung › Prozesse: App und Tabelle wählen. */
    public static function make(): Action
    {
        return self::base('enablePattern', fixedTable: false)
            ->visible(static fn (): bool => ($user = auth()->user()) instanceof User && AppPermissions::appIds($user, ProcessPermissions::MANAGE) !== []);
    }

    /** Im Table-Designer: die Tabelle der Seite. */
    public static function forTable(): Action
    {
        return self::base('enablePatternForTable', fixedTable: true)
            ->visible(static fn (CustomTable $record): bool => ($user = auth()->user()) instanceof User && $record->is_active && ! $record->isExternal()
                && $record->app_id !== null && ProcessPermissions::canManage($user, (int) $record->app_id));
    }

    private static function base(string $name, bool $fixedTable): Action
    {
        $table = static fn (Get $get, mixed $livewire = null): ?CustomTable => $fixedTable
            ? self::pageTable($livewire)
            : (filled($get('table')) ? CustomTable::query()->where('name', (string) $get('table'))->where('app_id', (int) $get('app_id'))->first() : null);

        return Action::make($name)
            ->label(__('process_patterns.ui.action'))
            ->icon('heroicon-o-squares-plus')
            ->color('gray')
            ->modalHeading(__('process_patterns.ui.heading'))
            ->modalSubmitActionLabel(__('process_patterns.ui.submit'))
            ->modalWidth('2xl')
            ->schema(static fn (): array => [
                AppSelect::make(permission: ProcessPermissions::MANAGE)
                    ->visible(! $fixedTable)
                    ->afterStateUpdated(static fn (Set $set): mixed => $set('table', null)),
                Select::make('table')
                    ->label(__('process_patterns.ui.table'))
                    ->visible(! $fixedTable)
                    ->required(! $fixedTable)
                    ->options(static fn (Get $get): array => filled($get('app_id')) ? self::tables((int) $get('app_id')) : [])
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(static fn (Get $get, Set $set, mixed $livewire = null) => self::prefill($get, $set, $table($get, $livewire))),
                Select::make('pattern')
                    ->label(__('process_patterns.ui.pattern'))
                    ->options(static fn (): array => array_map(static fn (ProcessPattern $p): string => $p->name(), app(ProcessPatterns::class)->all()))
                    ->helperText(static fn (Get $get): ?string => self::pattern($get)?->description())
                    ->required()
                    ->native()
                    ->live()
                    ->afterStateUpdated(static fn (Get $get, Set $set, mixed $livewire = null) => self::prefill($get, $set, $table($get, $livewire))),
                Text::make(static fn (Get $get, mixed $livewire = null): string => self::existing($get, $table($get, $livewire)) ?? '')
                    ->color('warning')
                    ->visible(static fn (Get $get, mixed $livewire = null): bool => self::existing($get, $table($get, $livewire)) !== null),
                Radio::make('assignee')
                    ->label(__('process_patterns.ui.assignee'))
                    ->options([PatternSettings::PERSON => __('process_patterns.ui.assignee_person'), PatternSettings::ROLE => __('process_patterns.ui.assignee_role')])
                    ->default(PatternSettings::PERSON)
                    ->inline()
                    ->live()
                    ->visible(static fn (Get $get): bool => count(self::pattern($get)?->assignees() ?? []) > 1),
                Select::make('role')
                    ->label(__('process_patterns.ui.role'))
                    ->options(static fn (Get $get, mixed $livewire = null): array => self::roles($table($get, $livewire)))
                    ->native()
                    ->required(static fn (Get $get): bool => self::assignee($get) === PatternSettings::ROLE)
                    ->visible(static fn (Get $get): bool => self::assignee($get) === PatternSettings::ROLE)
                    ->live(),
                TextInput::make('days')
                    ->label(__('process_patterns.ui.days'))
                    ->helperText(__('process_patterns.ui.days_help'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(PatternSettings::MAX_DAYS)
                    ->default(PatternSettings::DAYS)
                    ->live(debounce: 600)
                    ->visible(static fn (Get $get): bool => self::pattern($get)?->usesDays() ?? false),
                Section::make()->compact()->schema([
                    TextInput::make('key')
                        ->label(__('process_patterns.ui.key'))
                        ->helperText(__('processes.flow.key_help'))
                        ->required()
                        ->maxLength(64)
                        ->regex(ProcessFormat::NAME_PATTERN),
                    TranslatableInputs::tabs([
                        ['name' => 'name', 'label' => __('process_patterns.ui.name'), 'required' => true, 'maxLength' => 120],
                        ['name' => 'description', 'label' => __('process_patterns.ui.description'), 'multiline' => true, 'maxLength' => 2000],
                    ]),
                ])->visible(static fn (Get $get): bool => self::pattern($get) !== null),
                CheckboxList::make('roles')
                    ->label(__('process_patterns.ui.roles'))
                    ->helperText(__('process_patterns.ui.roles_help'))
                    ->options(static fn (Get $get, mixed $livewire = null): array => self::grantable($table($get, $livewire)))
                    ->columns(2)
                    ->visible(static fn (Get $get, mixed $livewire = null): bool => self::pattern($get) !== null && self::grantable($table($get, $livewire)) !== []),
                Toggle::make('approve')
                    ->label(__('process_patterns.ui.approve'))
                    ->helperText(__('process_patterns.ui.approve_help'))
                    ->default(true),
                Section::make(__('process_patterns.ui.summary'))->compact()->schema([
                    View::make('filament.processes.summary')->viewData(static fn (Get $get, mixed $livewire = null): array => ['lines' => self::summary($get, $table($get, $livewire))]),
                ])->visible(static fn (Get $get, mixed $livewire = null): bool => self::pattern($get) !== null && $table($get, $livewire) !== null),
            ])
            ->mountUsing(static function (mixed $schema) use ($fixedTable): void {
                // Beim Öffnen im Table-Designer gleich die Vorschläge der Tabelle; das Muster wählt die Person.
                $schema?->fill(['approve' => true, 'assignee' => PatternSettings::PERSON, 'days' => PatternSettings::DAYS, 'app_id' => $fixedTable ? null : AppSelect::defaultId(ProcessPermissions::MANAGE)]);
            })
            ->action(static function (array $data, Action $action, mixed $livewire = null) use ($fixedTable): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);
                $patterns = app(ProcessPatterns::class);
                $pattern = $patterns->get(is_string($data['pattern'] ?? null) ? $data['pattern'] : null);
                $table = $fixedTable
                    ? self::pageTable($livewire)
                    : CustomTable::query()->where('name', (string) ($data['table'] ?? ''))->where('app_id', (int) ($data['app_id'] ?? 0))->first();

                if ($pattern === null || $table === null) {
                    Notification::make()->title(__($pattern === null ? 'process_patterns.errors.unknown' : 'process_patterns.errors.table'))->danger()->send();
                    $action->halt();

                    return;
                }

                $assignees = $pattern->assignees();
                $assignee = count($assignees) === 1 ? $assignees[0] : (($data['assignee'] ?? null) === PatternSettings::ROLE ? PatternSettings::ROLE : PatternSettings::PERSON);
                $days = $pattern->usesDays() ? max(1, min(PatternSettings::MAX_DAYS, (int) ($data['days'] ?? PatternSettings::DAYS))) : PatternSettings::DAYS;
                $settings = new PatternSettings($table, $assignee, $assignee === PatternSettings::ROLE ? (string) ($data['role'] ?? '') : null, $days);

                try {
                    $result = $patterns->enable(
                        $user,
                        $pattern,
                        $settings,
                        (string) ($data['key'] ?? ''),
                        (array) ($data['name'] ?? []),
                        is_array($data['description'] ?? null) ? $data['description'] : null,
                        array_map('intval', (array) ($data['roles'] ?? [])),
                        (bool) ($data['approve'] ?? false),
                    );
                } catch (BusinessRuleException|AuthorizationException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                    $action->halt();

                    return;
                }

                $name = $result->definition->displayName();
                $notification = $result->approved
                    ? Notification::make()->title(__('process_patterns.ui.enabled'))->body(__('process_patterns.ui.enabled_body', ['name' => $name]))->success()
                    : Notification::make()->title(__('process_patterns.ui.draft'))->body($result->problem === null ? __('process_patterns.ui.draft_body', ['name' => $name]) : __('process_patterns.ui.draft_problem', ['name' => $name, 'problem' => $result->problem]))->warning();

                $notification->actions([
                    Action::make('open')->label(__('human_tasks.notifications.open'))->url(ProcessResource::getUrl('edit', ['record' => $result->definition])),
                ])->send();
            });
    }

    /** Tabelle der Seite im Table-Designer. */
    private static function pageTable(mixed $livewire): ?CustomTable
    {
        $record = is_object($livewire) && method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null;

        return $record instanceof CustomTable ? $record : null;
    }

    private static function pattern(Get $get): ?ProcessPattern
    {
        return app(ProcessPatterns::class)->get(is_string($get('pattern')) ? $get('pattern') : null);
    }

    private static function assignee(Get $get): ?string
    {
        $assignees = self::pattern($get)?->assignees() ?? [];

        return match (true) {
            $assignees === [] => null,
            count($assignees) === 1 => $assignees[0],
            default => $get('assignee') === PatternSettings::ROLE ? PatternSettings::ROLE : PatternSettings::PERSON,
        };
    }

    /** Vorschläge für Schlüssel, Name, Beschreibung und Startrechte, wenn Muster oder Tabelle wechseln. */
    private static function prefill(Get $get, Set $set, ?CustomTable $table): void
    {
        $pattern = self::pattern($get);

        if ($pattern === null || $table === null) {
            return;
        }

        $patterns = app(ProcessPatterns::class);
        $set('key', $patterns->suggestKey($pattern, $table));
        $copies = $patterns->copies($pattern, $table)->count();
        $set('name', array_map(static fn (string $name): string => $copies === 0 ? $name : $name.' ('.($copies + 1).')', $pattern->names()));
        $set('description', $pattern->descriptions());
        $grantable = array_keys(self::grantable($table));
        $set('roles', array_values(array_intersect($patterns->readingRoles($table), $grantable)));
    }

    private static function existing(Get $get, ?CustomTable $table): ?string
    {
        $pattern = self::pattern($get);

        if ($pattern === null || $table === null) {
            return null;
        }

        $copies = app(ProcessPatterns::class)->copies($pattern, $table);

        return $copies->isEmpty() ? null : __('process_patterns.ui.existing', ['names' => $copies->map(static fn ($copy): string => '„'.$copy->displayName().'“')->implode(', ')]);
    }

    /** @return array<string, string> */
    private static function tables(int $appId): array
    {
        return CustomTable::labelOptions(activeOnly: true, designerOnly: true, appId: $appId);
    }

    /** @return array<string, string> Rollen der App, Name => Name */
    private static function roles(?CustomTable $table): array
    {
        return $table === null ? [] : Role::query()->where('app_id', $table->app_id)->orderBy('name')->pluck('name', 'name')->map(static fn (mixed $n): string => (string) $n)->all();
    }

    /** @return array<int, string> */
    private static function grantable(?CustomTable $table): array
    {
        $user = auth()->user();

        return $table === null || ! $user instanceof User ? [] : app(ProcessPatterns::class)->grantableRoles($user, (int) $table->app_id);
    }

    /** @return list<array{depth: int, text: string, detail?: string}> */
    private static function summary(Get $get, ?CustomTable $table): array
    {
        $pattern = self::pattern($get);
        $assignee = self::assignee($get) ?? PatternSettings::PERSON;

        if ($pattern === null || $table === null || ($assignee === PatternSettings::ROLE && ! filled($get('role')))) {
            return [];
        }

        $days = max(1, min(PatternSettings::MAX_DAYS, (int) ($get('days') ?: PatternSettings::DAYS)));
        $settings = new PatternSettings($table, $assignee, $assignee === PatternSettings::ROLE ? (string) $get('role') : null, $days);
        $name = Translations::pick(is_array($get('description')) ? $get('description') : null);

        return app(ProcessSummary::class)->lines($pattern->document($settings), $name !== '' ? $name : null);
    }
}
