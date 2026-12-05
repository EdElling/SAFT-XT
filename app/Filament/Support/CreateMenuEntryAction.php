<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Apps\AppPermissions;
use App\DynamicData\DataMenu;
use App\Models\CustomTable;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/** „Menüeintrag anlegen“ mit Wahl der Gruppe; auch ein weiterer Eintrag an anderer Stelle ist möglich. */
final class CreateMenuEntryAction
{
    public static function make(): Action
    {
        return Action::make('createMenuEntry')
            ->label(__('tables.actions.create_menu_entry'))
            ->icon('heroicon-o-bars-3')
            ->color('gray')
            // Der Eintrag gehört zur App der Tabelle (B-107): Recht in dieser App (B-187 A1).
            ->authorize(fn (CustomTable $record): bool => ($user = auth()->user()) instanceof User && AppPermissions::can($user, 'menus.create', $record->app_id))
            ->modalHeading(__('tables.actions.create_menu_entry'))
            ->modalWidth('md')
            ->modalSubmitActionLabel(__('filament-actions::create.single.modal.actions.create.label'))
            // Nur Gruppen der App der Tabelle (B-107): DataMenu::create() lehnt andere ab.
            ->schema([MenuGroupSelect::make(required: true, app: fn (CustomTable $record): ?int => $record->app_id)])
            ->action(function (CustomTable $record, array $data): void {
                app(DataMenu::class)->create($record, (string) $data['menu_group']);
                Notification::make()->title(__('tables.actions.menu_entry_created'))->success()->send();
            });
    }
}
