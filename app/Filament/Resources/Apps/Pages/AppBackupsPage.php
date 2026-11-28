<?php

declare(strict_types=1);

namespace App\Filament\Resources\Apps\Pages;

use App\Apps\AppLock;
use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Apps\Backup\AppRestores;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\Apps\AppResource;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Filament\Support\RowIcons;
use App\Models\App;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\AppRestoreWork;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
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
 *
 * Wiederherstellen (W2, nur Super-Admin): „Wiederherstellen …“ startet den Probelauf (Arbeit app_restore mit dry_run);
 * ist er im Request fertig, öffnet sich die Vorschau „confirmRestore“, sonst die Seite der Arbeit, die nach dem Ende
 * hierher zurückführt (?work=<uuid>). Bestätigt wird in zwei Schritten: Vorschau, dann Name der App eintippen.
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

        // Rückweg von der Seite der Arbeit: Vorschau des fertigen Probelaufs öffnen.
        if (self::superAdmin() && filled($work = request()->query('work'))) {
            $this->defaultAction = 'confirmRestore';
            $this->defaultActionArguments = ['work' => (string) $work];
        }
    }

    /** URL der Seite, die die Vorschau eines Probelaufs öffnet. */
    public static function previewUrl(WorkItem $item): string
    {
        return self::getUrl(['record' => (int) $item->app_id, 'work' => $item->uuid]);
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
            Callout::make(__('apps.backups.locked_titles.'.($lock['kind'] ?? AppLock::BACKUP)))
                ->description(__('apps.backups.locked_since.'.($lock['kind'] ?? AppLock::BACKUP), ['time' => $lock === null ? '' : $lock['at']->format('d.m.Y H:i')]))
                ->color(($lock['kind'] ?? null) === AppLock::RESTORE_FAILED ? 'danger' : 'warning')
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

    /** Vorschau eines fertigen Probelaufs und Bestätigung (Super-Admin). */
    public function confirmRestoreAction(): Action
    {
        $preview = fn (array $arguments): ?WorkItem => WorkItem::query()
            ->where('uuid', (string) ($arguments['work'] ?? ''))->where('type', AppRestoreWork::KEY)
            ->where('app_id', $this->app()->id)->where('status', WorkItem::DONE)->first();
        $result = static fn (?WorkItem $item): array => (array) ($item->result ?? []);
        $blocked = static fn (?WorkItem $item): bool => $item === null || ($result($item)['obstacles'] ?? []) !== [];
        $name = $this->app()->displayName();

        return Action::make('confirmRestore')
            ->authorize(fn (): bool => self::superAdmin())
            ->modalHeading(fn (): string => __('apps.restore.heading', ['name' => $name]))
            ->modalIcon('heroicon-o-arrow-path')
            ->modalIconColor('warning')
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel(__('apps.restore.submit'))
            ->modalSubmitAction(fn (Action $action, array $arguments): Action|false => $blocked($preview($arguments)) ? false : $action)
            ->modalCancelActionLabel(fn (array $arguments): string => $blocked($preview($arguments)) ? __('apps.restore.close') : __('filament-actions::modal.actions.cancel.label'))
            ->steps(fn (array $arguments): array => $blocked($preview($arguments)) ? [
                Step::make(__('apps.restore.step_preview'))->schema([
                    View::make('filament.apps.restore-preview')->viewData(['result' => $result($preview($arguments)) ?: ['obstacles' => [__('apps.restore.errors.preview_missing')]]]),
                ]),
            ] : [
                Step::make(__('apps.restore.step_preview'))->schema([
                    View::make('filament.apps.restore-preview')->viewData(['result' => $result($preview($arguments))]),
                    Checkbox::make('understood')->label(__('apps.restore.understood'))->accepted(),
                ]),
                Step::make(__('apps.restore.step_confirm'))->schema([
                    View::make('filament.apps.restore-confirm')->viewData(['recent' => app(AppRestores::class)->recentWriters($this->app())]),
                    TextInput::make('confirmation')
                        ->label(__('apps.restore.type_name', ['name' => $name]))
                        ->required()
                        ->in([$name])
                        ->validationMessages(['in' => __('apps.restore.confirmation_mismatch', ['name' => $name])])
                        ->autocomplete('off'),
                ]),
            ])
            ->action(function (array $arguments) use ($preview): void {
                $item = $preview($arguments);

                if ($item === null) {
                    return;
                }

                try {
                    $item = app(AppRestores::class)->start($this->app(), (string) ($item->result['backup'] ?? ''), $this->user());
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->persistent()->send();

                    return;
                }

                if ($item->isOpen()) {
                    $this->redirect(WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin'));

                    return;
                }

                $notification = Notification::make()->title((string) $item->message);
                $item->status === WorkItem::DONE ? $notification->success()->send() : $notification->danger()->persistent()->send();
                $this->resetTable();
            });
    }

    private function user(): User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : abort(403);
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
                Action::make('restore')
                    ->label(__('apps.restore.action'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (): bool => self::superAdmin())
                    ->authorize(fn (): bool => self::superAdmin())
                    ->action(function (array $record): void {
                        try {
                            $item = app(AppRestores::class)->preview($this->app(), (string) $record['file'], $this->user());
                        } catch (BusinessRuleException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();

                            return;
                        }

                        if ($item->isOpen()) {
                            $this->redirect(WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin'));

                            return;
                        }

                        $this->replaceMountedAction('confirmRestore', ['work' => $item->uuid]);
                    }),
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
