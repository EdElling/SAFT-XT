<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\CustomTables\CustomTableResource;
use App\Filament\Resources\CustomTables\Pages\CreateCustomTable;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Models\App;
use App\Models\CustomTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/** Table-Designer: Tabellen enden an ihrer App (B-187 A1). */
class CustomTableBoundaryTest extends AppBoundaryTestCase
{
    private int $counter = 0;

    protected function permissionPrefix(): string
    {
        return 'custom_tables';
    }

    protected function makeRecord(?App $app): Model
    {
        return $this->service()->createTable(['app_id' => $app?->id, 'name' => $this->tableName($app), 'label' => 'Tabelle']);
    }

    protected function listQuery(): Builder
    {
        return CustomTableResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return CustomTableResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return CustomTableResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        Livewire::test(CreateCustomTable::class)
            ->fillForm(['label' => ['de' => 'Neu'], 'name' => $this->tableName($app), 'menu_group' => null,
                'fields' => [['label' => ['de' => 'Titel'], 'name' => 'titel', 'type' => 'string']]])
            ->set('data.app_id', $app?->id)
            ->call('create');
    }

    protected function moveToApp(Model $record, App $target): void
    {
        Livewire::test(EditCustomTable::class, ['record' => $record->getKey()])
            ->set('data.app_id', $target->id)
            ->call('save');
    }

    protected function existsWithoutApp(): bool
    {
        return false;
    }

    protected function countIn(?App $app): int
    {
        return CustomTable::query()->designer()->inApp($app?->id)->count();
    }

    private function tableName(?App $app): string
    {
        return ($app === null ? 'ohne' : $app->tablePrefix().'t').'_'.(++$this->counter).substr(md5(uniqid()), 0, 5);
    }
}
