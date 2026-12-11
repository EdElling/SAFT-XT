<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules;

use App\Apps\AppPermissions;
use App\Filament\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Rules\Pages\CreateRule;
use App\Filament\Resources\Rules\Pages\EditRule;
use App\Filament\Resources\Rules\Pages\ListRules;
use App\Filament\Resources\Rules\RelationManagers\RuleRunsRelationManager;
use App\Filament\Resources\Rules\Schemas\RuleForm;
use App\Filament\Resources\Rules\Tables\RulesTable;
use App\Filament\Support\LocalizedTitleCase;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Automatisierung › Regeln (B-142 P2.1, RULES.md §10.1, PROCESSES.md §12): Definitionen `saft-process/1` der Art
 * „rule“ je App. Wer die Prozesse einer App verwaltet, legt an, bearbeitet das JSON (jede Änderung eine neue Version),
 * gibt frei und schaltet aktiv; eine Regel wirkt bei jedem Speichern jeder Person und hat darum keine Ansicht für
 * Anwenderinnen. Seit P2.3 mit Formular „Wenn … und … dann“ und den letzten Ausführungen. Im Menü über die
 * menus-Tabelle (automation.rules).
 */
class RuleResource extends Resource
{
    use LocalizedTitleCase;

    protected static ?string $model = ProcessDefinition::class;

    protected static ?string $slug = 'rules';

    protected static ?string $recordRouteKeyName = 'uuid';

    protected static bool $shouldRegisterNavigation = false;

    /** Ziel des Systemmenüs automation.rules (Migration 145, MenuSeeder::AUTOMATION_ENTRIES). */
    public const string INDEX_ROUTE = 'filament.admin.resources.rules.index';

    public static function getModelLabel(): string
    {
        return __('rules.ui.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('rules.ui.plural');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof ProcessDefinition ? $record->displayName() : '';
    }

    /** Nur wer die Prozesse mindestens einer App verwaltet. */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && AppPermissions::anywhere($user, ProcessPermissions::MANAGE);
    }

    /**
     * Regeln der Apps, deren Prozesse die Person verwaltet.
     *
     * @return Builder<ProcessDefinition>
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = ProcessDefinition::query()->rules()->with(['app', 'customTable']);

        if (! $user instanceof User) {
            return $query->whereKey([]);
        }

        return AppPermissions::can($user, ProcessPermissions::MANAGE, null)
            ? $query
            : $query->whereIn($query->qualifyColumn('app_id'), AppPermissions::appIds($user, ProcessPermissions::MANAGE));
    }

    public static function form(Schema $schema): Schema
    {
        return RuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RulesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [RuleRunsRelationManager::class, ActivitiesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRules::route('/'),
            'create' => CreateRule::route('/create'),
            'edit' => EditRule::route('/{record}/edit'),
        ];
    }
}
