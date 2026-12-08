<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessInstances\Actions\UndoProcessAction;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Livewire\ProcessInstanceMonitor;
use App\Livewire\ProcessStepsTable;
use App\Models\ProcessInstance;
use App\Support\AppLocale;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Eine Instanz: Zustand, Fortschritt und Vorschau (ProcessInstanceMonitor), Protokoll, Angaben. */
class ViewProcessInstance extends ViewRecord
{
    use LimitsFormWidth;

    protected static string $resource = ProcessInstanceResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof ProcessInstance ? __('processes.ui.instance_title', ['name' => $record->displayName()]) : parent::getTitle();
    }

    /**
     * Rücknahme (auch für Läufe des Assistenten, dort nur am ersten Lauf einer Folge), Sprung zur Definition bzw. bei
     * einem Lauf des Assistenten zum ersten Lauf der Folge und zur Liste seiner Läufe.
     *
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        $instance = $this->getRecord();

        if (! $instance instanceof ProcessInstance) {
            return [];
        }

        $definition = $instance->process_definition;

        if ($definition === null) {
            return [
                UndoProcessAction::make($instance),
                Action::make('head')
                    ->label(__('processes.ui.actions.open_head'))
                    ->icon('heroicon-o-arrow-up')
                    ->color('gray')
                    ->visible($instance->parent_id !== null)
                    ->url(fn (): string => ProcessInstanceResource::getUrl('view', ['record' => $instance->head()])),
                Action::make('assistant_runs')
                    ->label(__('processes.ui.assistant_runs.title'))
                    ->icon('heroicon-o-sparkles')
                    ->color('gray')
                    ->url(ProcessInstanceResource::getUrl('assistant')),
            ];
        }

        return [
            UndoProcessAction::make($instance),
            Action::make('definition')
                ->label(__('processes.ui.actions.open_definition'))
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->visible(auth()->user()?->can('view', $definition) ?? false)
                ->url(ProcessDefinitionResource::getUrl(auth()->user()?->can('update', $definition) ? 'edit' : 'view', ['record' => $definition])),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Livewire::make(ProcessInstanceMonitor::class, fn (ProcessInstance $record): array => ['instanceId' => $record->id])->key(fn (ProcessInstance $record): string => 'process-monitor-'.$record->id),
            Section::make(__('processes.ui.sections.protocol'))->schema([
                Livewire::make(ProcessStepsTable::class, fn (ProcessInstance $record): array => ['instanceId' => $record->id])->key(fn (ProcessInstance $record): string => 'process-steps-'.$record->id),
            ]),
            Section::make(__('processes.ui.sections.details'))->columns(2)->collapsible()->schema([
                TextEntry::make('user.name')->label(__('processes.ui.fields.user'))
                    ->placeholder(static fn (ProcessInstance $record): string => $record->scheduled() ? __('processes.ui.by_schedule') : '–'),
                TextEntry::make('process_version.version')->label(__('processes.ui.fields.version'))->placeholder('–')
                    ->visible(fn (ProcessInstance $record): bool => ! $record->isAdHoc()),
                TextEntry::make('origin')->label(__('processes.ui.fields.origin'))
                    ->visible(fn (ProcessInstance $record): bool => $record->isAdHoc())
                    ->state(fn (ProcessInstance $record): string => $record->parent_id === null ? __('processes.ui.origin_assistant') : __('processes.ui.origin_assistant_follow')),
                TextEntry::make('approved_at')->label(__('processes.ui.fields.approved'))
                    ->visible(fn (ProcessInstance $record): bool => $record->isAdHoc())
                    ->state(fn (ProcessInstance $record): ?string => AppLocale::dateTime($record->approved_at))->placeholder('–'),
                TextEntry::make('started_at')->label(__('processes.ui.fields.started'))
                    ->state(fn (ProcessInstance $record): ?string => AppLocale::dateTime($record->started_at))->placeholder('–'),
                TextEntry::make('finished_at')->label(__('processes.ui.fields.finished'))
                    ->state(fn (ProcessInstance $record): ?string => AppLocale::dateTime($record->finished_at))->placeholder('–'),
                TextEntry::make('undone_at')->label(__('processes.ui.fields.undone'))->columnSpanFull()
                    ->visible(fn (ProcessInstance $record): bool => $record->undone_at !== null)
                    ->state(fn (ProcessInstance $record): string => __('processes.undo.state', ['when' => AppLocale::dateTime($record->undone_at) ?? '–', 'who' => $record->undoneBy->name ?? '–'])),
                TextEntry::make('params')->label(__('processes.ui.fields.params'))->columnSpanFull()
                    ->state(fn (ProcessInstance $record): string => self::params($record))->placeholder('–'),
            ]),
        ]);
    }

    private static function params(ProcessInstance $record): string
    {
        $params = (array) ($record->params ?? []);

        return implode(' · ', array_map(static fn (string $name, mixed $value): string => $name.': '.($value === null || $value === '' ? '–' : (is_scalar($value) ? (string) $value : '…')), array_keys($params), $params));
    }
}
