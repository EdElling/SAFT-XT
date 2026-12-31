<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Antrag „für alle“ (B-051 P6a.1b, ARCHITECTURE Nr. 66): die Eigentümerin beantragt bzw. zieht zurück; wer die Läufe der
 * App verwaltet, übernimmt (Kopie für alle als Entwurf, danach Wirkung und Freigabe wie gewohnt) oder lehnt mit Begründung
 * ab.
 */
final class ProcessRequestActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::request(), self::withdraw(), self::accept(), self::decline()];
    }

    public static function request(): Action
    {
        return Action::make('request')
            ->label(__('processes.ui.request.action'))
            ->icon('heroicon-o-paper-airplane')
            ->color('gray')
            ->visible(static fn (ProcessDefinition $record): bool => ($user = auth()->user()) instanceof User && ProcessPermissions::owns($user, $record)
                && ! $record->hasOpenRequest() && $record->current_version !== null)
            ->modalHeading(static fn (ProcessDefinition $record): string => __('processes.ui.request.heading', ['name' => $record->displayName()]))
            ->modalDescription(__('processes.ui.request.help'))
            ->modalSubmitActionLabel(__('processes.ui.request.submit'))
            ->schema([Textarea::make('note')->label(__('processes.ui.request.note'))->rows(3)->maxLength(ProcessRequests::MAX_TEXT)])
            ->action(static fn (array $data, ProcessDefinition $record) => self::run(
                static fn (User $user) => app(ProcessRequests::class)->request($record, $user, (string) ($data['note'] ?? '')),
                __('processes.ui.request.sent'),
            ));
    }

    public static function withdraw(): Action
    {
        return Action::make('request_withdraw')
            ->label(__('processes.ui.request.withdraw'))
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('gray')
            ->visible(static fn (ProcessDefinition $record): bool => $record->hasOpenRequest() && $record->owner_id === auth()->id())
            ->requiresConfirmation()
            ->modalHeading(__('processes.ui.request.withdraw_heading'))
            ->action(static fn (ProcessDefinition $record) => self::run(
                static fn (User $user) => app(ProcessRequests::class)->withdraw($record, $user),
                __('processes.ui.request.withdrawn'),
            ));
    }

    public static function accept(): Action
    {
        return Action::make('request_accept')
            ->label(__('processes.ui.request.accept'))
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(static fn (ProcessDefinition $record): bool => $record->hasOpenRequest() && ($user = auth()->user()) instanceof User && ProcessRequests::canDecide($user, $record))
            ->requiresConfirmation()
            ->modalHeading(__('processes.ui.request.accept_heading'))
            ->modalDescription(__('processes.ui.request.accept_help'))
            ->action(static function (ProcessDefinition $record, Action $action): void {
                $copy = self::run(static fn (User $user) => app(ProcessRequests::class)->accept($record, $user), __('processes.ui.request.accepted'));

                if ($copy instanceof ProcessDefinition) {
                    $action->redirect(ProcessDefinitionResource::getUrl('edit', ['record' => $copy]));
                }
            });
    }

    public static function decline(): Action
    {
        return Action::make('request_decline')
            ->label(__('processes.ui.request.decline'))
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->visible(static fn (ProcessDefinition $record): bool => $record->hasOpenRequest() && ($user = auth()->user()) instanceof User && ProcessRequests::canDecide($user, $record))
            ->modalSubmitActionLabel(__('processes.ui.request.decline'))
            // „Als Begründung verwenden“ im Prüf-Assistenten belegt den Text vor (B-051 P6b.2b); die Person ändert und bestätigt.
            ->fillForm(static fn (array $arguments): array => ['reply' => is_string($arguments['reply'] ?? null) ? $arguments['reply'] : null])
            ->schema([Textarea::make('reply')->label(__('processes.ui.request.reply'))->rows(3)->required()->maxLength(ProcessRequests::MAX_TEXT)])
            ->action(static fn (array $data, ProcessDefinition $record) => self::run(
                static fn (User $user) => app(ProcessRequests::class)->decline($record, $user, (string) ($data['reply'] ?? '')),
                __('processes.ui.request.declined'),
            ));
    }

    /** @param  \Closure(User): ProcessDefinition  $call */
    private static function run(\Closure $call, string $done): ?ProcessDefinition
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        try {
            $result = $call($user);
        } catch (AuthorizationException|BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return null;
        }

        Notification::make()->success()->title($done)->send();

        return $result;
    }
}
