<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\App;
use App\Models\ProcessDefinition;
use App\Processes\ProcessPermissions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/** Läufe gehören zu einer App (B-142 P1a.2, Nr. 60); verwaltet werden sie mit *Prozesse: verwalten* in dieser App. */
class ProcessDefinitionBoundaryTest extends AppBoundaryTestCase
{
    protected function permissionPrefix(): string
    {
        return 'processes';
    }

    /** Nur *verwalten*: die Rechte je Lauf entstehen mit den Datensätzen des Tests. */
    protected function permissions(): array
    {
        return [ProcessPermissions::MANAGE];
    }

    protected function existsWithoutApp(): bool
    {
        return false;
    }

    protected function makeRecord(?App $app): Model
    {
        return ProcessDefinition::query()->create([
            'app_id' => $app?->id,
            'key' => 'lauf_'.uniqid(),
            'kind' => 'run',
            'name' => ['de' => 'Lauf'],
        ]);
    }

    protected function listQuery(): Builder
    {
        return ProcessDefinitionResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return ProcessDefinitionResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return ProcessDefinitionResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        $this->tryThroughUi(fn () => Livewire::test(CreateProcessDefinition::class)
            ->fillForm([
                'app_id' => $app?->id,
                'key' => 'neu_'.($app?->prefix ?? 'ohne'),
                'name' => ['de' => 'Neu'],
                'document' => ProcessDefinitionForm::template(),
            ])
            ->call('create'));
    }

    /** App steht nach dem Anlegen fest; ein manipuliertes app_id wird nicht übernommen. */
    protected function moveToApp(Model $record, App $target): void
    {
        $this->tryThroughUi(fn () => Livewire::test(EditProcessDefinition::class, ['record' => $record->getRouteKey()])
            ->set('data.app_id', $target->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return ProcessDefinition::query()->where('app_id', $app?->id)->where('key', 'like', 'neu_%')->count();
    }
}
