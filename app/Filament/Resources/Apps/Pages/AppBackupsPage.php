<?php

declare(strict_types=1);

namespace App\Filament\Resources\Apps\Pages;

use App\Apps\AppLock;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Apps\AppResource;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Filament\Support\RowIcons;
use App\Models\App;
use App\Models\User;
use App\Models\WorkItem;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sicherungen einer App (B-141, W1): Liste aus storage/backups/apps, „Jetzt sichern“ (Recht apps.backup),
 * Herunterladen und Löschen nur für den Super-Admin – die Sicherungen enthalten alle Personendaten der App.
 */
class AppBackupsPage extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = AppResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(self::canView(), 403);
    }

    public static function canView(): bool
    {
        return auth()->user()?->can('apps.backup') ?? false;
    }

    private static function superAdmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    private function app(): App
    {
        /** @var App $app */
        $app = $this->getRecord();

        return $app;
    }

    public function getTitle(): string|Htmlable
    {
        return __('apps.backups.heading', ['name' => $this->app()->displayName()]);
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [AppResource::getUrl('index') => AppResource::getBreadcrumb(), '' => __('apps.backups.action')];
    }

    public function content(Schema $schema): Schema
    {
        $lock = app(AppLock::class)->state($this->app()->id);

        return $schema->components([
            Text::make(__('apps.backups.intro')),
            Callout::make(__('apps.backups.locked_title'))
                ->description(__('apps.backups.locked_since', ['time' => $lock === null ? '' : $lock['at']->format('d.m.Y H:i')]))
                ->warning()
                ->visible($lock !== null),
            EmbeddedTable::make(),
        ]);
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backupNow')
                ->label(__('apps.backups.now'))
                ->icon('heroicon-o-archive-box-arrow-down')
                ->requiresConfirmation()
                ->modalHeading(__('apps.backups.now_heading', ['name' => $this->app()->displayName()]))
                ->modalDescription(__('apps.backups.now_help'))
                ->modalSubmitActionLabel(__('apps.backups.now_submit'))
                ->authorize(fn (): bool => self::canView())
                ->action(function (): void {
                    $user = auth()->user();

                    try {
                        $item = app(AppBackups::class)->start($this->app(), $user instanceof User ? $user : abort(403));
                    } catch (BusinessRuleException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    if ($item->isOpen()) {
                        $this->redirect(WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin'));

                        return;
                    }

                    $notification = Notification::make()->title((string) $item->message);
                    $item->status === WorkItem::DONE ? $notification->success()->send() : $notification->danger()->persistent()->send();
                    $this->resetTable();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => collect(app(AppBackups::class)->list($this->app()))->keyBy('file')->all())
            ->paginated(false)
            ->emptyStateHeading(__('apps.backups.empty'))
            ->columns([
                TextColumn::make('finished_at')
                    ->label(__('apps.backups.fields.time'))
                    ->formatStateUsing(fn (?string $state): string => $state === null ? '–' : Carbon::parse($state)->timezone(config('app.timezone'))->format('d.m.Y H:i:s'))
                    ->description(fn (array $record): string => (string) $record['file']),
                TextColumn::make('kind')
                    ->label(__('apps.backups.fields.kind'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => in_array($state, AppBackupFormat::KINDS, true) ? __('apps.backups.kinds.'.$state) : (string) $state),
                TextColumn::make('rows')
                    ->label(__('apps.backups.fields.rows'))
                    ->numeric(thousandsSeparator: '\''),
                TextColumn::make('files.count')
                    ->label(__('apps.backups.fields.files'))
                    ->state(fn (array $record): string => ($record['files']['included'] ?? true)
                        ? (string) ($record['files']['count'] ?? 0)
                        : __('apps.backups.without_files')),
                TextColumn::make('size')
                    ->label(__('apps.backups.fields.size'))
                    ->formatStateUsing(fn (int $state): string => Number::fileSize($state, precision: 1)),
                TextColumn::make('saft_version')->label(__('apps.backups.fields.version')),
                TextColumn::make('user.name')
                    ->label(__('apps.backups.fields.user'))
                    ->state(fn (array $record): string => (string) ($record['user']['name'] ?? __('apps.backups.by_task'))),
            ])
            ->recordActions(RowIcons::of([
                Action::make('download')
                    ->label(__('apps.backups.download'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (): bool => self::superAdmin())
                    ->authorize(fn (): bool => self::superAdmin())
                    ->action(function (array $record): BinaryFileResponse {
                        $path = app(AppBackups::class)->path($this->app(), (string) $record['file']);

                        activity('apps')->causedBy(auth()->user())->performedOn($this->app())->event('backup_downloaded')
                            ->withProperties(['backup' => $record['file']])
                            ->log(__('apps.backups.log_downloaded', ['name' => $this->app()->displayName(), 'backup' => $record['file']]));

                        return response()->download($path, (string) $record['file'], ['Content-Type' => 'application/zip']);
                    }),
                Action::make('delete')
                    ->label(__('apps.backups.delete'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(fn (array $record): string => __('apps.backups.delete_confirm', ['file' => $record['file']]))
                    ->visible(fn (): bool => self::superAdmin())
                    ->authorize(fn (): bool => self::superAdmin())
                    ->action(function (array $record): void {
                        app(AppBackups::class)->delete($this->app(), (string) $record['file']);

                        activity('apps')->causedBy(auth()->user())->performedOn($this->app())->event('backup_deleted')
                            ->withProperties(['backup' => $record['file']])
                            ->log(__('apps.backups.log_deleted', ['name' => $this->app()->displayName(), 'backup' => $record['file']]));

                        Notification::make()->success()->title(__('apps.backups.deleted'))->send();
                        $this->resetTable();
                    }),
            ]));
    }
}
