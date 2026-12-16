<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\Filament\Resources\MyTasks\MyTaskResource;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Processes\HumanTasks;
use App\Processes\ProcessService;
use App\Processes\ProcessTriggers;
use App\Support\AppLocale;
use App\Support\Translations;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Abschnitt „Workflows“ am Datensatz (B-272 W1, WORKFLOWS.md §3.2 Nr. 3, ARCHITECTURE Nr. 104): Instanzen über
 * `record_table_id`/`record_key` (Leitplanke 4), nicht über ein Statusfeld. Laufende mit Zustand, Zuständigen und Link
 * zur Aufgabe, abgeschlossene (die letzten zehn) mit Ergebnis; „Zurückziehen“, wo die Person abbrechen darf (startende
 * Person oder Verwaltung, ProcessPermissions::canCancelInstance()). Sichtbar für alle, die den Datensatz lesen, wie der
 * Verlauf; Instanz und Aufgabe verlinkt nur mit dem Recht darauf. Gelesen erst beim Öffnen (Abfragebudget).
 */
final class RecordWorkflows
{
    public const string ICON = 'heroicon-o-arrow-path-rounded-square';

    public const string WITHDRAW = 'withdrawWorkflow';

    /** Abgeschlossene Instanzen höchstens. */
    public const int FINISHED = 10;

    public static function action(CustomTable $table, string $name = 'workflows'): Action
    {
        return Action::make($name)
            ->label(__('processes.record.label'))
            ->icon(self::ICON)
            ->color('gray')
            ->visible(static fn (): bool => self::available($table))
            ->modalHeading(static fn (DynamicRecord $record): string => __('processes.record.heading', ['record' => RecordEntries::title($table, $record)]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('common.close'))
            ->modalWidth(Width::FiveExtraLarge)
            ->modalAutofocus(false)
            // Bei jeder Antwort neu: Nach „Zurückziehen“ oder einem Start steht der neue Stand gleich darin.
            ->modalContent(static fn (DynamicRecord $record) => view('filament.data.record-workflows', [
                'rows' => self::rows($table, $record),
                'action' => self::WITHDRAW,
            ]))
            ->registerModalActions([self::withdraw($table)])
            ->extraModalFooterActions(static fn (DynamicRecord $record): array => array_values(array_filter([
                ProcessStartActions::record($table, 'startWorkflowFromList')?->record($record),
            ])));
    }

    /** Hat die Tabelle Prozesse für einen Datensatz? Sonst gibt es nichts zu zeigen. */
    public static function available(CustomTable $table): bool
    {
        return $table->hasSingleKey() && ! $table->isExternal() && app(ProcessTriggers::class)->hasRecordProcesses((int) $table->id);
    }

    /**
     * Zeilen des Dialogs: offene zuerst (neueste oben), dann die letzten abgeschlossenen.
     *
     * @return list<array{id: int, name: string, open: bool, status: string, since: string, assigned: string, started: string, result: ?string, url: ?string, task: ?string, withdraw: bool}>
     */
    public static function rows(CustomTable $table, DynamicRecord $record): array
    {
        $user = auth()->user();
        $base = ProcessInstance::query()->with(['process_definition', 'user', 'human_tasks.role', 'human_tasks.users'])
            ->where('record_table_id', $table->id)->where('record_key', (string) $record->getKey())
            ->orderByDesc('started_at')->orderByDesc('id');
        $instances = (clone $base)->whereIn('status', ProcessInstance::OPEN)->get()
            ->concat((clone $base)->whereNotIn('status', [...ProcessInstance::OPEN, ProcessInstance::PROPOSED, ProcessInstance::REJECTED, ProcessInstance::REPLACED])->limit(self::FINISHED)->get());

        return $instances->map(static function (ProcessInstance $instance) use ($user): array {
            $open = $instance->isOpen();
            $task = $open ? $instance->human_tasks->first(static fn (HumanTask $task): bool => $task->isOpen()) : null;

            return [
                'id' => (int) $instance->id,
                'name' => $instance->displayName(),
                'open' => $open,
                'status' => (string) __('processes.status.'.$instance->displayStatus(hold: true)),
                'since' => (string) ($task !== null ? $task->created_at : ($instance->updated_at ?? $instance->started_at))?->locale(app()->getLocale())->diffForHumans(),
                'assigned' => $task === null ? '' : self::assigned($task),
                'started' => (string) __('processes.record.started', ['user' => $instance->user->name ?? '–', 'date' => AppLocale::dateTime($instance->started_at) ?? '–']),
                'result' => $open ? null : self::result($instance),
                'url' => $user instanceof User && $user->can('view', $instance) ? ProcessInstanceResource::getUrl('view', ['record' => $instance]) : null,
                'task' => $task !== null && $user instanceof User && app(HumanTasks::class)->canSee($user, $task) ? MyTaskResource::getUrl('view', ['record' => $task]) : null,
                'withdraw' => $open && $user instanceof User && $user->can('cancel', $instance),
            ];
        })->values()->all();
    }

    /** Zurückziehen = abbrechen (ProcessService::cancel()), mit Nachfrage im SAFT-Dialog. */
    public static function withdraw(CustomTable $table): Action
    {
        $find = static fn (array $arguments, ?DynamicRecord $record): ?ProcessInstance => $record === null ? null : ProcessInstance::query()
            ->whereKey((int) ($arguments['instance'] ?? 0))
            ->where('record_table_id', $table->id)->where('record_key', (string) $record->getKey())
            ->first();

        return Action::make(self::WITHDRAW)
            ->label(__('processes.record.withdraw'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('processes.record.withdraw_heading'))
            ->modalDescription(static fn (array $arguments, ?DynamicRecord $record): ?string => ($instance = $find($arguments, $record)) === null ? null
                : __('processes.record.withdraw_confirm', ['name' => $instance->displayName()]))
            ->modalSubmitActionLabel(__('processes.record.withdraw'))
            ->action(static function (array $arguments, ?DynamicRecord $record, Action $action) use ($find): void {
                $user = auth()->user();
                $instance = $find($arguments, $record);

                try {
                    abort_unless($user instanceof User && $instance !== null, 404);
                    app(ProcessService::class)->cancel($instance, $user);
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();

                    return;
                }

                Notification::make()->success()->title(__('processes.record.withdrawn', ['name' => $instance->displayName()]))->send();
            });
    }

    private static function assigned(HumanTask $task): string
    {
        return collect([$task->role?->name, ...$task->users->pluck('name')->all()])->filter()->implode(', ');
    }

    /** Ergebnis einer abgeschlossenen Instanz: der Zustand, bei einer Freigabe die Entscheidung mit Bemerkung. */
    private static function result(ProcessInstance $instance): string
    {
        $approval = $instance->human_tasks->filter(static fn (HumanTask $task): bool => in_array($task->kind, [HumanTask::APPROVE, HumanTask::CONFIRM], true) && $task->status === HumanTask::DONE)->sortByDesc('completed_at')->first();
        $text = (string) __('processes.status.'.$instance->displayStatus());

        if ($approval !== null) {
            $result = (array) ($approval->result ?? []);
            $text .= ' · '.__($approval->kind === HumanTask::CONFIRM ? 'processes.record.confirmed' : (($result['approved'] ?? false) ? 'processes.record.approved' : 'processes.record.rejected'));
            $comment = trim((string) ($result['comment'] ?? ''));
            $text .= $comment === '' ? '' : ': '.$comment;
        }

        $message = trim(Translations::pick(is_string($instance->message) ? $instance->message : null));

        return $instance->status === ProcessInstance::FAILED && $message !== '' ? $text.' · '.$message : $text;
    }
}
