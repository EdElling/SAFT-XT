<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Schemas\MenuForm;
use App\Models\App;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/** Menüs enden an ihrer App; Systemmenüs (ohne App) nur über ein Profil (B-187 A1). */
class MenuBoundaryTest extends AppBoundaryTestCase
{
    protected function permissionPrefix(): string
    {
        return 'menus';
    }

    protected function makeRecord(?App $app): Model
    {
        return Menu::query()->create(['label' => ['de' => 'Gruppe'], 'app_id' => $app?->id, 'sort_order' => 90]);
    }

    protected function listQuery(): Builder
    {
        return MenuResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return MenuResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return MenuResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        $this->tryThroughUi(fn () => Livewire::test(CreateMenu::class)
            ->fillForm(['label' => ['de' => 'Neu'], 'type' => MenuForm::TYPE_GROUP])
            ->set('data.app_id', $app?->id)
            ->call('create'));
    }

    protected function moveToApp(Model $record, App $target): void
    {
        $this->tryThroughUi(fn () => Livewire::test(EditMenu::class, ['record' => $record->getKey()])
            ->set('data.app_id', $target->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return Menu::query()->inApp($app?->id)->where('label->de', 'Neu')->count();
    }

    public function test_a_child_entry_takes_the_app_of_its_group_and_is_checked_against_it(): void
    {
        $foreignGroup = $this->makeRecord($this->foreign);
        $this->actingAs($this->appAdmin());

        $this->tryThroughUi(fn () => Livewire::test(CreateMenu::class)
            ->fillForm(['label' => ['de' => 'Neu'], 'type' => MenuForm::TYPE_GROUP])
            ->set('data.parent_id', $foreignGroup->id)
            ->call('create'));

        $this->assertSame(0, Menu::query()->where('parent_id', $foreignGroup->id)->count(), 'Abgeleitete fremde App (Gruppe) beim Speichern geprüft');
    }
}
