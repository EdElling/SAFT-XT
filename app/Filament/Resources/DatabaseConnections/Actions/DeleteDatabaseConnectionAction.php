<?php

declare(strict_types=1);

namespace App\Filament\Resources\DatabaseConnections\Actions;

use App\Apps\AppPermissions;
use App\ExternalData\TableConnectorService;
use App\Models\CustomTable;
use App\Models\DatabaseConnection;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Collection;

/**
 * Löscht eine Datenbankverbindung. Sind Tabellen über sie angebunden, listet der Dialog sie auf und bietet an, die
 * Anbindungen ohne Verbindung und inaktiv zu behalten (Vorgabe, Recht table_connector.update) oder – mit Bestätigung
 * des Namens – mitzulöschen (Recht table_connector.delete).
 */
class DeleteDatabaseConnectionAction
{
    public const string KEEP = 'keep';

    public const string DELETE = 'delete';

    public static function make(?Closure $after = null): Action
    {
        return Action::make('delete')
            ->label(__('filament-actions::delete.single.label'))
            ->icon('heroicon-m-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->authorize(fn (DatabaseConnection $record): bool => auth()->user()?->can('delete', $record) ?? false)
            ->modalHeading(fn (DatabaseConnection $record): string => self::tables($record)->isEmpty()
                ? __('filament-actions::delete.single.modal.heading', ['label' => $record->name])
                : __('db_connections.delete.heading'))
            ->modalContent(fn (DatabaseConnection $record) => self::tables($record)->isEmpty() ? null : view('filament.db-connections.delete-tables', [
                'tables' => self::tables($record),
                'description' => trans_choice('db_connections.delete.description', self::tables($record)->count(), ['count' => self::tables($record)->count()]),
                'allowed' => self::mayKeep($record) || self::mayDisconnect($record),
            ]))
            ->modalWidth(fn (DatabaseConnection $record): string => self::tables($record)->isEmpty() ? 'md' : '3xl')
            // Mit angebundenen Tabellen eine Auswahl, keine Ja/Nein-Frage (Nr. 68): Der Knopf nennt die Tat.
            ->modalSubmitActionLabel(fn (DatabaseConnection $record): string => self::tables($record)->isEmpty() ? __('common.yes') : __('db_connections.delete.submit'))
            ->modalCancelActionLabel(fn (DatabaseConnection $record): string => self::tables($record)->isEmpty() ? __('common.no') : __('filament-actions::modal.actions.cancel.label'))
            ->modalSubmitAction(fn (Action $action, DatabaseConnection $record): Action => $action->disabled(self::tables($record)->isNotEmpty() && ! self::mayKeep($record) && ! self::mayDisconnect($record)))
            ->schema(fn (DatabaseConnection $record): array => self::tables($record)->isEmpty() ? [] : [
                Radio::make('tables')
                    ->label(__('db_connections.delete.tables'))
                    ->options(array_filter([
                        self::KEEP => self::mayKeep($record) ? __('db_connections.delete.keep') : null,
                        self::DELETE => self::mayDisconnect($record) ? __('db_connections.delete.drop') : null,
                    ]))
                    ->descriptions([self::KEEP => __('db_connections.delete.keep_help'), self::DELETE => __('db_connections.delete.drop_help')])
                    ->default(self::mayKeep($record) ? self::KEEP : self::DELETE)
                    ->required()
                    ->live(),
                TextInput::make('confirmation')
                    ->label(__('db_connections.delete.confirm', ['name' => $record->name]))
                    ->visible(fn (Get $get): bool => $get('tables') === self::DELETE)
                    ->required(fn (Get $get): bool => $get('tables') === self::DELETE),
            ])
            ->action(function (DatabaseConnection $record, array $data) use ($after): void {
                $keep = ($data['tables'] ?? null) === self::KEEP;

                if (self::tables($record)->isNotEmpty() && ! ($keep ? self::mayKeep($record) : self::mayDisconnect($record))) {
                    Notification::make()->title(__('db_connections.delete.not_allowed'))->danger()->send();

                    return;
                }

                $name = $record->name;
                $count = app(TableConnectorService::class)->deleteConnection($record, isset($data['confirmation']) ? (string) $data['confirmation'] : null, $keep);

                Notification::make()
                    ->title($keep
                        ? trans_choice('db_connections.delete.done_kept', $count, ['name' => $name, 'count' => $count])
                        : trans_choice('db_connections.delete.done', $count, ['name' => $name, 'count' => $count]))
                    ->success()
                    ->send();

                if ($after !== null) {
                    $after();
                }
            });
    }

    /** @return Collection<int, CustomTable> */
    private static function tables(DatabaseConnection $record): Collection
    {
        return $record->customTables()->orderBy('name')->get();
    }

    /** Anbindungen ohne Verbindung behalten: ändert die Tabellen, löscht sie nicht. */
    private static function mayKeep(DatabaseConnection $record): bool
    {
        return self::mayForAllTables($record, 'table_connector.update');
    }

    private static function mayDisconnect(DatabaseConnection $record): bool
    {
        return self::mayForAllTables($record, 'table_connector.delete');
    }

    /** Das Recht in der App jeder betroffenen Tabelle (B-187 A1, Nr. 60). */
    private static function mayForAllTables(DatabaseConnection $record, string $permission): bool
    {
        $user = auth()->user();

        return $user instanceof User && self::tables($record)->every(static fn (CustomTable $table): bool => AppPermissions::can($user, $permission, $table->app_id));
    }
}
