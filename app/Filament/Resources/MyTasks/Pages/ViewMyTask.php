<?php

declare(strict_types=1);

namespace App\Filament\Resources\MyTasks\Pages;

use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\ParamInputs;
use App\Models\CustomTable;
use App\Models\HumanTask;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessService;
use App\Support\AppLocale;
use App\Support\Translations;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\IconPosition;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Eine Aufgabe für Menschen (B-142 P3.3, ARCHITECTURE Nr. 88): Titel, Text, Datensatz, Prozess, Frist und Zuweisung;
 * erledigt über die Kopfaktionen – Freigeben und Ablehnen mit Kommentar, Eingeben mit den Feldern der Beschreibung
 * (ParamInputs, wie der Startdialog), Erledigt bei einem To-do. Danach zurück zur Liste.
 */
class ViewMyTask extends ViewRecord
{
    use LimitsFormWidth;

    protected static string $resource = MyTaskResource::class;

    public function getTitle(): string
    {
        $record = $this->getRecord();

        return $record instanceof HumanTask ? $record->displayTitle() : parent::getTitle();
    }

    /** @return list<Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('approve')
                ->label(__('human_tasks.actions.approve'))
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (): bool => $this->can(HumanTask::APPROVE))
                ->modalHeading(__('human_tasks.actions.approve_heading'))
                ->modalSubmitActionLabel(__('human_tasks.actions.approve'))
                ->schema([Textarea::make('comment')->label(__('human_tasks.fields.comment'))->rows(3)->maxLength(2000)])
                ->action(fn (array $data, Action $action) => $this->complete(['approved' => true, 'comment' => $data['comment'] ?? ''], $action)),
            Action::make('reject')
                ->label(__('human_tasks.actions.reject'))
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->visible(fn (): bool => $this->can(HumanTask::APPROVE))
                ->modalHeading(__('human_tasks.actions.reject_heading'))
                ->modalSubmitActionLabel(__('human_tasks.actions.reject'))
                ->schema([Textarea::make('comment')->label(__('human_tasks.fields.comment'))->rows(3)->maxLength(2000)])
                ->action(fn (array $data, Action $action) => $this->complete(['approved' => false, 'comment' => $data['comment'] ?? ''], $action)),
            Action::make('confirm')
                ->label(__('human_tasks.actions.confirm'))
                ->icon('heroicon-o-check')
                ->color('success')
                ->visible(fn (): bool => $this->can(HumanTask::CONFIRM))
                ->modalHeading(__('human_tasks.actions.confirm_heading'))
                ->modalSubmitActionLabel(__('human_tasks.actions.confirm'))
                ->schema([Textarea::make('comment')->label(__('human_tasks.fields.comment'))->rows(3)->maxLength(2000)])
                ->action(fn (array $data, Action $action) => $this->complete(['comment' => $data['comment'] ?? ''], $action)),
            Action::make('input')
                ->label(__('human_tasks.actions.input'))
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->visible(fn (): bool => $this->can(HumanTask::INPUT))
                ->modalHeading(fn (): string => $this->task()->displayTitle())
                ->modalSubmitActionLabel(__('human_tasks.actions.input_submit'))
                ->schema(fn (): array => ParamInputs::fields(
                    $this->specs(),
                    $this->task()->app_id,
                    $this->task()->record_table_id === null ? null : CustomTable::query()->find($this->task()->record_table_id),
                    $this->task()->record_key === null ? [] : [$this->task()->record_key],
                ))
                ->fillForm(fn (): array => app(ProcessService::class)->defaults($this->specs()))
                ->action(fn (array $data, Action $action) => $this->complete($data, $action)),
            Action::make('done')
                ->label(__('human_tasks.actions.done'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $this->can(HumanTask::TODO))
                ->requiresConfirmation()
                ->modalHeading(__('human_tasks.actions.done_heading'))
                ->modalDescription(fn (): string => $this->task()->displayTitle())
                ->action(fn (Action $action) => $this->complete([], $action)),
            Action::make('instance')
                ->label(__('human_tasks.actions.open_instance'))
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->color('gray')
                ->visible(fn (): bool => ($instance = $this->task()->process_instance) !== null && (auth()->user()?->can('view', $instance) ?? false))
                ->url(fn (): ?string => ($instance = $this->task()->process_instance) === null ? null : ProcessInstanceResource::getUrl('view', ['record' => $instance])),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(2)->schema([
                TextEntry::make('text')->label(__('human_tasks.fields.text'))->columnSpanFull()
                    ->state(fn (HumanTask $record): ?string => $record->displayText())
                    ->visible(fn (HumanTask $record): bool => $record->displayText() !== null),
                // Der Datensatz, an dem die Aufgabe hängt (B-298/E1): erkennbar als Link, in neuem Tab, damit die Aufgabe
                // zum Weitermachen offen bleibt.
                TextEntry::make('record_key')->label(__('human_tasks.fields.record'))->columnSpanFull()
                    ->state(fn (HumanTask $record): ?string => app(HumanTasks::class)->recordLabel($record))
                    ->url(fn (HumanTask $record): ?string => MyTaskResource::recordUrl($record), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->iconPosition(IconPosition::After)
                    ->weight(FontWeight::SemiBold)
                    ->visible(fn (HumanTask $record): bool => $record->record_key !== null),
                TextEntry::make('kind')->label(__('human_tasks.fields.kind'))
                    ->state(fn (HumanTask $record): string => __('human_tasks.kinds.'.$record->kind)),
                TextEntry::make('status')->label(__('human_tasks.fields.status'))->badge()
                    ->state(fn (HumanTask $record): string => __('human_tasks.status.'.$record->status))
                    ->color(fn (HumanTask $record): string => match ($record->status) {
                        HumanTask::OPEN => 'warning',
                        HumanTask::DONE => 'success',
                        default => 'gray',
                    }),
                TextEntry::make('process')->label(__('human_tasks.fields.process'))
                    ->state(fn (HumanTask $record): ?string => $record->process_instance?->displayName())
                    ->visible(fn (HumanTask $record): bool => $record->process_instance !== null),
                TextEntry::make('app.name')->label(__('human_tasks.fields.app'))->placeholder('–'),
                TextEntry::make('due_at')->label(__('human_tasks.fields.due'))
                    ->state(fn (HumanTask $record): ?string => AppLocale::dateTime($record->due_at))
                    ->color(fn (HumanTask $record): ?string => $record->overdue() ? 'danger' : null)
                    ->placeholder('–'),
                TextEntry::make('assigned')->label(__('human_tasks.fields.assigned'))
                    ->state(fn (HumanTask $record): string => self::assigned($record)),
                TextEntry::make('completed')->label(__('human_tasks.fields.completed'))
                    ->visible(fn (HumanTask $record): bool => $record->completed_at !== null)
                    ->state(fn (HumanTask $record): string => __('human_tasks.completed_by', ['user' => $record->completer->name ?? '–', 'date' => AppLocale::dateTime($record->completed_at) ?? '–'])),
                TextEntry::make('result')->label(__('human_tasks.fields.result'))->columnSpanFull()
                    ->visible(fn (HumanTask $record): bool => $record->status === HumanTask::DONE && $record->kind !== HumanTask::TODO)
                    ->state(fn (HumanTask $record): string => self::result($record)),
            ]),
        ]);
    }

    /** Darf die Person die offene Aufgabe dieser Art jetzt erledigen? */
    private function can(string $kind): bool
    {
        $user = auth()->user();
        $task = $this->task();

        return $task->kind === $kind && $user instanceof User && app(HumanTasks::class)->canComplete($user, $task);
    }

    /** @param  array<string, mixed>  $data */
    private function complete(array $data, Action $action): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        try {
            app(HumanTasks::class)->complete($this->task(), $user, $data);
        } catch (FieldRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $action->halt();

            return;
        } catch (BusinessRuleException|AuthorizationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__('human_tasks.notifications.completed'))->send();
        $this->redirect(MyTaskResource::getUrl('index'));
    }

    private function task(): HumanTask
    {
        $record = $this->getRecord();
        abort_unless($record instanceof HumanTask, 404);

        return $record;
    }

    /** @return list<array<string, mixed>> */
    private function specs(): array
    {
        return array_values(array_filter((array) ($this->task()->fields ?? []), 'is_array'));
    }

    private static function assigned(HumanTask $task): string
    {
        $names = array_filter([
            $task->role === null ? null : __('human_tasks.role', ['role' => $task->role->name]),
            ...$task->users()->orderBy('name')->pluck('name')->all(),
        ]);

        return $names === [] ? '–' : implode(', ', $names);
    }

    /** Ergebnis in Worten: freigegeben bzw. abgelehnt mit Kommentar, sonst die Eingaben mit Bezeichnung. */
    private static function result(HumanTask $task): string
    {
        $result = (array) ($task->result ?? []);

        if ($task->kind === HumanTask::APPROVE) {
            $comment = trim((string) ($result['comment'] ?? ''));

            return __(($result['approved'] ?? false) ? 'human_tasks.result.approved' : 'human_tasks.result.rejected').($comment === '' ? '' : ': '.$comment);
        }

        if ($task->kind === HumanTask::CONFIRM) {
            $comment = trim((string) ($result['comment'] ?? ''));

            return __('human_tasks.result.confirmed').($comment === '' ? '' : ': '.$comment);
        }

        $labels = collect((array) ($task->fields ?? []))->filter(static fn (mixed $field): bool => is_array($field))
            ->mapWithKeys(static fn (array $field): array => [(string) $field['name'] => Translations::pick(is_array($field['label'] ?? null) || is_string($field['label'] ?? null) ? $field['label'] : null, (string) $field['name'])]);

        return implode(' · ', array_map(static fn (string $name, mixed $value): string => ($labels[$name] ?? $name).': '.($value === null || $value === '' ? '–' : (is_scalar($value) ? (string) $value : '…')), array_keys($result), $result)) ?: '–';
    }
}
