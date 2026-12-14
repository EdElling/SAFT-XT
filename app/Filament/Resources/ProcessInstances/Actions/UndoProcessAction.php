<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessInstances\Actions;

use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\ProcessInstance;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessUndo;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;

/**
 * „Zurücknehmen“ einer beendeten Instanz (B-142 P1b.1, ARCHITECTURE Nr. 50): Bestätigung mit Vorschau (Zählungen je
 * Einordnung und je Tabelle, Mitteilungen bleiben), dann die gemeinsame Arbeit „Rücknahme“. Sichtbar, wenn die Person
 * zurücknehmen darf und der Stand es zulässt (ProcessUndo::problem()).
 */
final class UndoProcessAction
{
    public static function make(ProcessInstance $instance): Action
    {
        // Vorschau einmal je Anfrage (Inhalt und Knopf fragen sie ab).
        $cache = null;
        $preview = static function () use ($instance, &$cache): array {
            return $cache ??= (new ProcessUndo($instance))->preview();
        };

        return Action::make('undo')
            ->label(__($instance->isProcess() ? 'processes.undo.action_process' : 'processes.undo.action'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->visible(static fn (): bool => (new ProcessUndo($instance->refresh()))->allows(self::user()))
            ->modalIcon('heroicon-o-arrow-uturn-left')
            ->modalHeading(__($instance->isProcess() ? 'processes.undo.heading_process' : 'processes.undo.heading'))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalContent(static fn () => view('filament.processes.undo-confirm', [
                'preview' => $preview(),
                'scan' => ProcessUndo::SCAN,
                'again' => $instance->undone_at !== null,
                'process' => $instance->isProcess(),
            ]))
            ->modalSubmitActionLabel(static function () use ($preview): string {
                $data = $preview();
                $count = $data['partial'] ? $data['total'] : $data['counts']['revert'];

                // Ohne Datensätze, aber mit angelegten Auswertungen oder Menüeinträgen (B-142 P4.4).
                return $count === 0 && self::structure($data) > 0
                    ? __('processes.undo.submit_structure')
                    : trans_choice('processes.undo.submit', $count, ['count' => $count]);
            })
            ->modalSubmitAction(static function (Action $action) use ($preview): Action {
                $data = $preview();

                return $action->disabled(! $data['partial'] && $data['counts']['revert'] === 0 && self::structure($data) === 0);
            })
            ->action(static function (mixed $livewire) use ($instance): void {
                $user = self::user();
                $problem = (new ProcessUndo($instance->refresh()))->problem($user);

                if ($problem !== null) {
                    Notification::make()->danger()->title(__('processes.undo.'.($instance->isProcess() ? 'process_errors.' : 'errors.').$problem))->send();

                    return;
                }

                $item = app(WorkService::class)->startAndAdvance(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $user, $instance->app_id);

                if ($item->isOpen()) {
                    $livewire->redirect(WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin'));

                    return;
                }

                $lines = explode("\n", (string) $item->message, 2);
                $notification = Notification::make()->title($lines[0])->body($lines[1] ?? null)->persistent();
                $item->status === WorkItem::DONE
                    ? $notification->{($item->result['skipped'] ?? 0) > 0 ? 'warning' : 'success'}()->send()
                    : $notification->danger()->send();

                $livewire->redirect(ProcessInstanceResource::getUrl('view', ['record' => $instance]));
            });
    }

    /**
     * Angelegte Auswertungen und Menüeinträge, die die Rücknahme löscht.
     *
     * @param  array<string, mixed>  $preview
     */
    private static function structure(array $preview): int
    {
        return (int) (((array) ($preview['structure'] ?? []))['remove'] ?? 0);
    }

    private static function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
