<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Filament\Support\AutomationText;
use App\Filament\Support\PersonUsageHint;
use App\Models\App;
use App\Models\User;
use App\Processes\PersonUsage;
use App\Processes\ProcessFormat;
use App\Processes\ProcessUsages;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Reiter „Verwendet in“ am Benutzer (B-292, ARCHITECTURE Nr. 114): Regeln, Läufe und Prozesse, die die Person fest als
 * Empfänger nennen. Nur lesend, bei Bedarf erhoben (ProcessUsages). Abläufe, deren Prozesse die angemeldete Person weder
 * verwaltet noch überwacht, stehen als Anzahl je App.
 */
class PersonUsagesRelationManager extends RelationManager
{
    /** Formal nötig; die Zeilen liefert records(). */
    protected static string $relationship = 'roles';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('users.usages.title');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('view', $ownerRecord) ?? false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord instanceof User ? count(self::usages($ownerRecord)) : 0;

        return $count > 0 ? (string) $count : null;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->rows())
            ->description(__('users.usages.help'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('common.name'))
                    ->wrap()
                    ->description(static fn (array $record): ?string => $record['help'])
                    ->color(static fn (array $record): ?string => $record['url'] !== null ? 'primary' : null),
                TextColumn::make('app')->label(__('users.usages.app')),
                TextColumn::make('versions')->label(__('users.usages.versions'))->wrap()->placeholder('–'),
                TextColumn::make('receives')->label(__('users.usages.receives'))->placeholder('–'),
                TextColumn::make('state')
                    ->label(__('users.usages.state'))
                    ->badge()
                    ->color(static fn (string $state): string => $state === __('users.usages.sole') ? 'danger' : 'warning')
                    ->placeholder('–'),
            ])
            ->recordAction(null)
            ->recordUrl(static fn (array $record): ?string => $record['url'])
            ->emptyStateHeading(__('users.usages.empty'))
            ->emptyStateIcon('heroicon-o-link-slash')
            ->paginated(false);
    }

    /** @return array<string, array{name: string, app: string, versions: ?string, receives: ?string, state: list<string>, url: ?string, help: ?string}> */
    private function rows(): array
    {
        $owner = $this->getOwnerRecord();
        $apps = App::query()->get()->keyBy('id');
        $rows = [];
        $hidden = [];

        foreach ($owner instanceof User ? self::usages($owner) : [] as $usage) {
            $definition = $usage->usage->definition;

            if ($definition === null) {
                continue;
            }

            if (! PersonUsageHint::sees($definition)) {
                $hidden[(int) $definition->app_id] = ($hidden[(int) $definition->app_id] ?? 0) + 1;

                continue;
            }

            $commands = array_map(static fn (string $command): string => __('users.usages.commands.'.match ($command) {
                ProcessFormat::MAIL => 'mail',
                ProcessFormat::TASK, ProcessFormat::HUMAN => 'task',
                default => 'notify',
            }), $usage->commands());

            $rows['d'.$definition->id] = [
                'name' => $definition->displayName(),
                'app' => (string) $apps->get($definition->app_id)?->displayName(),
                'versions' => implode(' · ', [AutomationText::kind($usage->usage), ...AutomationText::state($usage->usage)]),
                'receives' => $commands === [] ? null : implode(', ', array_unique($commands)),
                'state' => array_values(array_filter([
                    $usage->sole() ? __('users.usages.sole') : null,
                    $usage->receives() ? null : __('users.usages.gone'),
                ])),
                'url' => AutomationText::link($usage->usage),
                'help' => null,
            ];
        }

        foreach ($hidden as $appId => $count) {
            $rows['a'.$appId] = [
                'name' => trans_choice('users.usages.hidden', $count, ['count' => $count]),
                'app' => (string) $apps->get($appId)?->displayName(),
                'versions' => null,
                'receives' => null,
                'state' => [],
                'url' => null,
                'help' => __('users.usages.hidden_help'),
            ];
        }

        return $rows;
    }

    /** @return list<PersonUsage> */
    private static function usages(User $person): array
    {
        return once(static fn (): array => app(ProcessUsages::class)->ofPeople([(int) $person->getKey()])[(int) $person->getKey()]);
    }
}
