<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\CustomTables\CustomTableResource;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Filament\Resources\CustomTables\RelationManagers\CustomFieldsRelationManager;
use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/** Felder erben die App ihrer Tabelle (B-187 A1). */
class CustomFieldBoundaryTest extends AppBoundaryTestCase
{
    /** @var array<int, CustomTable> App => Tabelle */
    private array $tables = [];

    protected function permissionPrefix(): string
    {
        return 'custom_tables';
    }

    protected function existsWithoutApp(): bool
    {
        return false;
    }

    protected function makeRecord(?App $app): Model
    {
        return $this->service()->addField($this->tableOf($app), ['label' => 'Feld', 'name' => 'feld_'.substr(md5(uniqid()), 0, 6), 'type' => 'string']);
    }

    protected function appIdOf(Model $record): ?int
    {
        /** @var CustomField $record */
        $appId = $record->fresh()?->custom_table?->app_id;

        return $appId === null ? null : (int) $appId;
    }

    protected function listQuery(): Builder
    {
        return CustomField::query()->whereIn('custom_table_id', CustomTableResource::getEloquentQuery()->select('id'));
    }

    protected function listUrl(): string
    {
        return CustomTableResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        /** @var CustomField $record */
        return CustomTableResource::getUrl('edit', ['record' => $record->custom_table_id]);
    }

    protected function storeInApp(?App $app): void
    {
        if ($app === null) {
            return;
        }

        $this->tryThroughUi(fn () => Livewire::test(CustomFieldsRelationManager::class, ['ownerRecord' => $this->tableOf($app), 'pageClass' => EditCustomTable::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['label' => ['de' => 'Neu'], 'name' => 'neu', 'type' => 'string']));
    }

    /** Felder wechseln die Tabelle nicht; geprüft wird, dass ein Feld der fremden App nicht zu ändern ist. */
    protected function moveToApp(Model $record, App $target): void
    {
        $foreign = $this->makeRecord($target);

        $this->tryThroughUi(fn () => Livewire::test(CustomFieldsRelationManager::class, ['ownerRecord' => $this->tableOf($target), 'pageClass' => EditCustomTable::class])
            ->callAction(TestAction::make(EditAction::class)->table($foreign), ['label' => ['de' => 'Geändert']]));

        $this->assertSame('Feld', (string) $foreign->fresh()?->label);
    }

    protected function countIn(?App $app): int
    {
        return CustomField::query()->where('name', 'neu')->whereHas('custom_table', static fn (Builder $q): Builder => $q->inApp($app?->id))->count();
    }

    private function tableOf(?App $app): CustomTable
    {
        return $this->tables[(int) $app?->id] ??= $this->service()->createTable(['app_id' => $app?->id, 'name' => ($app?->tablePrefix() ?? '').'tab', 'label' => 'Tabelle']);
    }
}
