<?php

declare(strict_types=1);

namespace App\Livewire;

use App\DynamicData\CustomTableLookup;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomTable;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Processes\ProcessStepMessage;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Protokoll einer Instanz (process_steps, ARCHITECTURE Nr. 53): je Block und Treffer Status, Befehl, Code und Feld, die
 * Meldung aus dem Code übersetzt (ProcessStepMessage) – keine Datensatzwerte. Der Treffer verweist auf den Datensatz;
 * ob die Person ihn sieht, entscheidet die Datenansicht.
 */
class ProcessStepsTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public int $instanceId;

    public function mount(int $instanceId): void
    {
        $this->instanceId = $instanceId;
        $this->authorize('view', ProcessInstance::query()->findOrFail($instanceId));
    }

    /** Nach Bestätigen, Abbrechen oder Fortsetzen neu zeichnen. */
    #[On('process-changed')]
    public function refreshSteps(): void {}

    public function table(Table $table): Table
    {
        $hitTable = $this->hitTable();

        return $table
            ->query(ProcessStep::query()->where('process_instance_id', $this->instanceId))
            ->defaultSort('id')
            ->poll(fn (): ?string => ProcessInstance::query()->whereKey($this->instanceId)->value('status') === ProcessInstance::RUNNING ? '3s' : null)
            ->columns([
                TextColumn::make('block')->label(__('processes.ui.steps.block')),
                TextColumn::make('hit')
                    ->label(__('processes.ui.steps.hit'))
                    ->placeholder('–')
                    ->url(static fn (ProcessStep $record): ?string => $record->hit === '' || $hitTable === null ? null : DynamicDataPage::urlFor($hitTable->name, $record->hit)),
                TextColumn::make('command')->label(__('processes.ui.steps.command'))->placeholder('–'),
                TextColumn::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->badge()
                    ->formatStateUsing(static fn (string $state): string => __('processes.ui.steps.status.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        ProcessStep::DONE => 'success',
                        ProcessStep::FAILED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('error_code')
                    ->label(__('processes.ui.fields.message'))
                    ->state(static fn (ProcessStep $record): ?string => ProcessStepMessage::for($record->error_code, $record->error_field, $hitTable))
                    ->description(static fn (ProcessStep $record): ?string => $record->error_code)
                    ->placeholder('–')
                    ->wrap(),
                TextColumn::make('duration_ms')->label(__('processes.ui.steps.duration'))->numeric()->suffix(' ms')->alignEnd()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->options(collect([ProcessStep::DONE, ProcessStep::FAILED, ProcessStep::SKIPPED])
                        ->mapWithKeys(static fn (string $status): array => [$status => __('processes.ui.steps.status.'.$status)])->all()),
            ])
            ->paginated([25, 50, 100]);
    }

    private function hitTable(): ?CustomTable
    {
        $name = ProcessInstance::query()->find($this->instanceId)?->hitTable();

        return $name === null ? null : app(CustomTableLookup::class)->byName($name);
    }

    public function render(): View
    {
        return view('livewire.process-steps-table');
    }
}
