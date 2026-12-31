<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Commands\CommandRegistry;
use App\DynamicData\CustomTableLookup;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Processes\ProcessExpiry;
use App\Processes\ProcessStepMessage;
use App\Processes\ProcessSummary;
use App\Work\Types\BulkRecordsWork;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Protokoll einer Instanz (process_steps, ARCHITECTURE Nr. 53): je Schritt und Datensatz Status, Befehl, Code und Feld,
 * die Meldung aus dem Code übersetzt (ProcessStepMessage). Gespeichert sind keine Datensatzwerte; für die Anzeige
 * (B-142 P1b.1) steht der Schritt im Klartext der Zusammenfassung, der Befehl in Worten und der Datensatz mit seiner
 * Kurzbezeichnung, gelesen mit dem Zeilenrecht der Person, die hinschaut (sonst nur „#Schlüssel“). Die Zeilen, mit
 * denen eine Schleife einen fertigen Treffer vermerkt (Journal), blendet der Filter „Interne Vermerke ausblenden“ aus
 * (Vorgabe ein).
 */
class ProcessStepsTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use InteractsWithTable;

    #[Locked]
    public int $instanceId;

    /** @var array<string, string> Kurzbezeichnungen je Schlüssel, nur für diese Anfrage */
    protected array $titles = [];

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
        $document = ProcessInstance::query()->find($this->instanceId)?->document() ?? [];
        $texts = app(ProcessSummary::class)->stepTexts($document);
        $loops = ProcessSummary::loopIds($document);
        $commands = app(CommandRegistry::class);

        return $table
            ->query(ProcessStep::query()->where('process_instance_id', $this->instanceId))
            ->defaultSort('id')
            ->poll(fn (): ?string => ProcessInstance::query()->whereKey($this->instanceId)->value('status') === ProcessInstance::RUNNING ? '3s' : null)
            ->columns([
                TextColumn::make('block')
                    ->label(__('processes.ui.steps.step'))
                    ->state(static fn (ProcessStep $record): string => match (true) {
                        $record->block === ProcessExpiry::BLOCK => __('processes.ui.steps.expired'),
                        in_array($record->block, $loops, true) && $record->status === ProcessStep::SKIPPED => __('processes.ui.steps.deselected'),
                        in_array($record->block, $loops, true) => __('processes.ui.steps.hit_done'),
                        default => ($texts[$record->block] ?? '') !== '' ? $texts[$record->block] : $record->block,
                    })
                    // Nach „Schritt wiederholen“ (B-142 P3.4b) nennt die Zeile ihren Versuch.
                    ->description(static fn (ProcessStep $record): string => $record->block.($record->attempt > 0 ? ' · '.__('processes.flow.attempt', ['number' => $record->attempt + 1]) : ''))
                    ->wrap(),
                TextColumn::make('hit')
                    ->label(__('processes.ui.steps.record'))
                    ->state(fn (ProcessStep $record): ?string => $record->hit === '' ? null : $this->title($hitTable, $record->hit))
                    ->placeholder('–')
                    ->url(static fn (ProcessStep $record): ?string => $record->hit === '' || $hitTable === null ? null : DynamicDataPage::urlFor($hitTable->name, $record->hit)),
                TextColumn::make('command')
                    ->label(__('processes.ui.steps.command'))
                    ->state(static fn (ProcessStep $record): ?string => $record->command === null ? null : ($commands->has($record->command) ? $commands->get($record->command)->label() : $record->command))
                    ->tooltip(static fn (ProcessStep $record): ?string => $record->command)
                    ->placeholder('–'),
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
                    ->state(static fn (ProcessStep $record): ?string => ProcessStepMessage::for($record->error_code, $record->error_field, $hitTable)
                        ?? ProcessStepMessage::taskOutcome((array) ($record->output ?? []))
                        ?? ProcessStepMessage::withheld((array) ($record->output ?? []))
                        ?? (ProcessStepMessage::noRecipient((array) ($record->output ?? [])) ? __('processes.ui.steps.no_recipient') : null))
                    ->tooltip(static fn (ProcessStep $record): ?string => $record->error_code)
                    ->placeholder('–')
                    ->wrap(),
                TextColumn::make('duration_ms')->label(__('processes.ui.steps.duration'))->numeric()->suffix(' ms')->alignEnd()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('processes.ui.fields.status'))
                    ->options(collect([ProcessStep::DONE, ProcessStep::FAILED, ProcessStep::SKIPPED])
                        ->mapWithKeys(static fn (string $status): array => [$status => __('processes.ui.steps.status.'.$status)])->all()),
                Filter::make('hide_internal')
                    ->label(__('processes.ui.steps.hide_internal'))
                    ->toggle()
                    ->default()
                    ->query(static fn (Builder $query): Builder => $loops === [] ? $query : $query->where(static fn (Builder $query): Builder => $query->whereNotIn('block', $loops)->orWhere('status', '!=', ProcessStep::DONE))),
            ])
            ->emptyStateHeading(__('processes.ui.steps.empty'))
            ->emptyStateDescription(__('processes.ui.steps.empty_hint'))
            ->paginated([25, 50, 100]);
    }

    /**
     * Kurzbezeichnung eines Datensatzes (Schlüssel und erstes Textfeld der Liste), gelesen mit dem Zeilenrecht der
     * Person; sieht sie ihn nicht, nur der Schlüssel.
     */
    private function title(?CustomTable $table, string $key): string
    {
        if ($table === null) {
            return '#'.$key;
        }

        if (! array_key_exists($key, $this->titles)) {
            $record = DynamicRecord::forTable($table)->newQuery()->withTrashed()->find($key);
            $this->titles[$key] = $record === null ? '#'.$key : BulkRecordsWork::title($table, $record);
        }

        return $this->titles[$key];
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
