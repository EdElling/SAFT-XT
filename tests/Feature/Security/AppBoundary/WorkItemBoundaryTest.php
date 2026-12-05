<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\App;
use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Arbeiten anderer Personen: sehen, abbrechen und Fehlerdetails nur in der App der Arbeit, Arbeiten ohne App nur über
 * ein Profil (B-187 A1). Eigene Arbeiten sieht jede Person; angelegt und geändert werden Arbeiten nie von Hand.
 */
class WorkItemBoundaryTest extends AppBoundaryTestCase
{
    protected function permissionPrefix(): string
    {
        return 'work';
    }

    protected function abilities(): array
    {
        return ['view', 'cancel', 'details'];
    }

    protected function makeRecord(?App $app): Model
    {
        return WorkItem::query()->create([
            'type' => 'recompute',
            'app_id' => $app?->id,
            'user_id' => User::factory()->create()->id,
            'status' => 'queued',
            'error_detail' => ['reference' => 'X1'],
        ]);
    }

    protected function listQuery(): Builder
    {
        return WorkItemResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return WorkItemResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return WorkItemResource::getUrl('view', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void {}

    protected function moveToApp(Model $record, App $target): void {}

    protected function countIn(?App $app): int
    {
        return 0;
    }

    /** Arbeiten legt nur SAFT selbst an: für niemanden über die Oberfläche. */
    public function test_create_only_in_own_app(): void
    {
        $this->assertFalse($this->appAdmin()->can('create', WorkItem::class));
        $this->assertFalse($this->centralAdmin()->can('create', WorkItem::class));
    }

    /** Geändert werden Arbeiten nie von Hand, also auch nicht in eine andere App. */
    public function test_update_cannot_move_an_object_into_a_foreign_app(): void
    {
        $own = $this->makeRecord($this->own);

        $this->assertFalse($this->appAdmin()->can('update', $own));
        $this->assertFalse($this->centralAdmin()->can('update', $own));
    }

    public function test_own_work_stays_visible_without_any_right(): void
    {
        $person = User::factory()->create();
        $item = $this->makeRecord($this->foreign);
        $item->update(['user_id' => $person->id]);

        $this->actingAs($person);
        $this->assertContains($item->id, $this->listQuery()->pluck('work_items.id')->all());
        $this->assertTrue($person->can('view', $item));
    }
}
