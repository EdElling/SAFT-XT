<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\ScheduledTasks\Pages\CreateScheduledTask;
use App\Filament\Resources\ScheduledTasks\Pages\EditScheduledTask;
use App\Filament\Resources\ScheduledTasks\ScheduledTaskResource;
use App\Models\App;
use App\Models\ScheduledTask;
use App\Tasks\Types\AppBackupTask;
use App\Tasks\Types\SnapshotConnectionRefreshTask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/**
 * Aufgaben enden an ihrer App; System-Aufgaben und „App sichern“ für alle Apps (ohne App) nur über ein Profil
 * (B-187 A1, APP_ADMIN.md §4). Die App von „App sichern“ ergibt sich aus dem Parameter.
 */
class ScheduledTaskBoundaryTest extends AppBoundaryTestCase
{
    protected function permissionPrefix(): string
    {
        return 'tasks';
    }

    protected function makeRecord(?App $app): Model
    {
        return ScheduledTask::query()->create(['type' => AppBackupTask::KEY, 'name' => 'Sichern', 'parameters' => ['app' => $app?->id, 'keep' => 7], 'frequency' => 'daily', 'at_time' => '02:00']);
    }

    protected function listQuery(): Builder
    {
        return ScheduledTaskResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return ScheduledTaskResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return ScheduledTaskResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        $this->tryThroughUi(fn () => Livewire::test(CreateScheduledTask::class)
            ->fillForm(['type' => AppBackupTask::KEY])
            ->fillForm(['name' => 'Neu', 'parameters.app' => $app?->id, 'frequency' => 'daily', 'at_time' => '03:00'])
            ->set('data.parameters.app', $app?->id)
            ->call('create'));
    }

    protected function moveToApp(Model $record, App $target): void
    {
        $this->tryThroughUi(fn () => Livewire::test(EditScheduledTask::class, ['record' => $record->getKey()])
            ->set('data.parameters.app', $target->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return ScheduledTask::query()->inApp($app?->id)->where('name', 'Neu')->count();
    }

    public function test_task_types_without_app_need_a_profile(): void
    {
        $this->actingAs($this->appAdmin());
        Livewire::test(CreateScheduledTask::class)->assertFormFieldExists('type', fn ($field): bool => ! array_key_exists(SnapshotConnectionRefreshTask::KEY, $field->getOptions())
            && array_key_exists(AppBackupTask::KEY, $field->getOptions()));

        $this->actingAs($this->centralAdmin());
        Livewire::test(CreateScheduledTask::class)->assertFormFieldExists('type', fn ($field): bool => array_key_exists(SnapshotConnectionRefreshTask::KEY, $field->getOptions()));
    }
}
