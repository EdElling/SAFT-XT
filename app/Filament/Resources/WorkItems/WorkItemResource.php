<?php

declare(strict_types=1);

namespace App\Filament\Resources\WorkItems;

use App\Apps\AppPermissions;
use App\Filament\Resources\WorkItems\Pages\ListWorkItems;
use App\Filament\Resources\WorkItems\Pages\ViewWorkItem;
use App\Filament\Resources\WorkItems\Schemas\WorkItemInfolist;
use App\Filament\Resources\WorkItems\Tables\WorkItemsTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\User;
use App\Models\WorkItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Seite „Arbeiten“ (Fundament 2, F3a): eigene Arbeiten für alle („Meine Arbeiten“ im Benutzermenü), alle mit
 * work.view_any (Administration › Betrieb › Arbeiten). Nur lesen, abbrechen und Ergebnisse herunterladen.
 */
class WorkItemResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = WorkItem::class;

    protected static ?string $slug = 'work-items';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('work.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('work.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return WorkItemInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WorkItemsTable::configure($table);
    }

    /**
     * Eigene Arbeiten immer; fremde mit work.view_any in deren App, Arbeiten ohne App nur über ein Profil
     * (B-187 A1, Nr. 60).
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $user = $user instanceof User ? $user : null;

        $query = parent::getEloquentQuery()->with(['user', 'app']);

        // Über ein Profil (oder direkt): alle Arbeiten, auch ohne App.
        if ($user !== null && AppPermissions::can($user, 'work.view_any', null)) {
            return $query;
        }

        $apps = $user === null ? [] : AppPermissions::appIds($user, 'work.view_any');

        return $query->where(static fn (Builder $query): Builder => $query->where('user_id', $user?->getAuthIdentifier())
            ->when($apps !== [], static fn (Builder $query): Builder => $query->orWhereIn('app_id', $apps)));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorkItems::route('/'),
            'view' => ViewWorkItem::route('/{record}'),
        ];
    }
}
