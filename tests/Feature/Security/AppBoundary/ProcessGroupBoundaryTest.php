<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\ProcessGroups\Pages\CreateProcessGroup;
use App\Filament\Resources\ProcessGroups\Pages\EditProcessGroup;
use App\Filament\Resources\ProcessGroups\ProcessGroupResource;
use App\Models\App;
use App\Models\ProcessGroup;
use App\Processes\ProcessPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/** Gruppen der Läufe und Prozesse gehören zu einer App (B-273 W3, Nr. 107); gepflegt mit *Prozesse: verwalten* dort. */
class ProcessGroupBoundaryTest extends AppBoundaryTestCase
{
    protected function permissionPrefix(): string
    {
        return 'processes';
    }

    /** Nur *verwalten*: die Startrechte je Gruppe entstehen mit den Gruppen des Tests. */
    protected function permissions(): array
    {
        return [ProcessPermissions::MANAGE];
    }

    protected function existsWithoutApp(): bool
    {
        return false;
    }

    /** Die Policy hat kein eigenes Ansehen: Die Gruppe öffnet zum Bearbeiten. */
    protected function abilities(): array
    {
        return ['update', 'delete'];
    }

    protected function makeRecord(?App $app): Model
    {
        return ProcessGroup::query()->create(['app_id' => $app?->id, 'name' => ['de' => 'Gruppe '.uniqid()], 'sort_order' => 0]);
    }

    protected function listQuery(): Builder
    {
        return ProcessGroupResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return ProcessGroupResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return ProcessGroupResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        $this->tryThroughUi(fn () => Livewire::test(CreateProcessGroup::class)
            ->fillForm(['app_id' => $app?->id, 'name' => ['de' => 'Neu'], 'sort_order' => 0])
            ->call('create'));
    }

    /** Die App einer Gruppe steht nach dem Anlegen fest; ein manipuliertes app_id wird nicht übernommen. */
    protected function moveToApp(Model $record, App $target): void
    {
        $this->tryThroughUi(fn () => Livewire::test(EditProcessGroup::class, ['record' => $record->getRouteKey()])
            ->set('data.app_id', $target->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return ProcessGroup::query()->where('app_id', $app?->id)->get()->filter(static fn (ProcessGroup $g): bool => $g->getTranslation('name', 'de') === 'Neu')->count();
    }
}
