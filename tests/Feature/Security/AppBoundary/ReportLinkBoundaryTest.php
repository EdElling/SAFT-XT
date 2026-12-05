<?php

declare(strict_types=1);

namespace Tests\Feature\Security\AppBoundary;

use App\Filament\Resources\ReportLinks\Pages\CreateReportLink;
use App\Filament\Resources\ReportLinks\Pages\EditReportLink;
use App\Filament\Resources\ReportLinks\ReportLinkResource;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\ReportLink;
use App\Reports\Links\ReportLinks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

/** Tabellenverknüpfungen gehören zur App ihrer Quelltabelle (B-187 A1); geprüft wird die abgeleitete App. */
class ReportLinkBoundaryTest extends AppBoundaryTestCase
{
    /** @var array<int, array{0: CustomTable, 1: CustomTable}> App => [Quelle, Ziel] */
    private array $tables = [];

    protected function permissionPrefix(): string
    {
        return 'report_links';
    }

    protected function existsWithoutApp(): bool
    {
        return false;
    }

    protected function makeRecord(?App $app): Model
    {
        [$source, $target] = $this->tablesOf($app);

        return ReportLink::query()->create([
            'label' => ['de' => 'Verknüpfung'],
            'source_table_id' => $source->id,
            'source_field_id' => $this->fieldId($source->name, 'ziel_nr'),
            'target_table_id' => $target->id,
            'target_field_id' => null,
        ]);
    }

    protected function listQuery(): Builder
    {
        return ReportLinkResource::getEloquentQuery();
    }

    protected function listUrl(): string
    {
        return ReportLinkResource::getUrl('index');
    }

    protected function recordUrl(Model $record): string
    {
        return ReportLinkResource::getUrl('edit', ['record' => $record]);
    }

    protected function storeInApp(?App $app): void
    {
        if ($app === null) {
            return;
        }

        [$source, $target] = $this->tablesOf($app);

        $this->tryThroughUi(fn () => Livewire::test(CreateReportLink::class)
            ->fillForm(['label' => ['de' => 'Neu'], 'source_table_id' => $source->id])
            ->fillForm(['source_field_id' => $this->fieldId($source->name, 'ziel_nr'), 'target_table_id' => $target->id])
            ->fillForm(['target_field' => ReportLinks::ID])
            ->call('create'));
    }

    /** Abgeleitete App: eine Quelltabelle der fremden App macht die Verknüpfung zu einer der fremden App. */
    protected function moveToApp(Model $record, App $target): void
    {
        [$source, $goal] = $this->tablesOf($target);

        $this->tryThroughUi(fn () => Livewire::test(EditReportLink::class, ['record' => $record->getKey()])
            ->set('data.source_table_id', $source->id)
            ->set('data.source_field_id', $this->fieldId($source->name, 'ziel_nr'))
            ->set('data.target_table_id', $goal->id)
            ->call('save'));
    }

    protected function countIn(?App $app): int
    {
        return ReportLink::query()->inApp($app?->id)->where('label->de', 'Neu')->count();
    }

    /** @return array{0: CustomTable, 1: CustomTable} */
    private function tablesOf(?App $app): array
    {
        return $this->tables[(int) $app?->id] ??= [
            $this->service()->createTable(['app_id' => $app?->id, 'name' => ($app?->tablePrefix() ?? '').'quelle', 'label' => 'Quelle'], [['label' => 'Ziel-Nr', 'name' => 'ziel_nr', 'type' => 'integer']]),
            $this->service()->createTable(['app_id' => $app?->id, 'name' => ($app?->tablePrefix() ?? '').'ziel', 'label' => 'Ziel'], [['label' => 'Name', 'name' => 'name', 'type' => 'string']]),
        ];
    }
}
