<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessApproval;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;

/**
 * „Freigeben“ der neuesten Version (ARCHITECTURE Nr. 49, PROCESSES.md Frage 17): Der Dialog zeigt die deklarierte
 * Wirkung, mit der der Lauf später ohne die Rechte der startenden Person schreibt, und die Rechte daraus, die der
 * freigebenden Person fehlen. Freigegeben wird über ProcessApproval::approve(); danach ist die Definition aktiv.
 */
final class ApproveVersionAction
{
    public static function make(): Action
    {
        return Action::make('approve')
            ->label(static fn (ProcessDefinition $record): string => __('processes.ui.actions.approve', ['version' => $record->latestVersion()->version ?? '–']))
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(static function (ProcessDefinition $record): bool {
                $latest = $record->latestVersion();

                return $latest !== null && ! $latest->isApproved() && (auth()->user()?->can('approve', $record) ?? false);
            })
            ->requiresConfirmation()
            ->modalHeading(static fn (ProcessDefinition $record): string => __('processes.ui.approve.heading', ['name' => $record->displayName(), 'version' => $record->latestVersion()->version ?? '–']))
            // Regeln (B-142 P2.1) wirken beim Speichern, Läufe beim Start.
            ->modalDescription(static fn (ProcessDefinition $record): string => __($record->isRule() ? 'rules.ui.approve.description' : 'processes.ui.approve.description'))
            ->modalContent(static fn (ProcessDefinition $record): View => view('filament.processes.approve', self::details($record)))
            ->modalSubmitActionLabel(__('processes.ui.actions.approve_confirm'))
            ->action(static function (ProcessDefinition $record, Action $action, mixed $livewire): void {
                $user = auth()->user();
                $version = $record->latestVersion();
                abort_unless($user instanceof User && $version !== null, 403);

                try {
                    app(ProcessApproval::class)->approve($version, $user);
                } catch (BusinessRuleException|AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->persistent()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->success()->title(__($record->isRule() ? 'rules.ui.approve.done' : 'processes.ui.approve.done', ['version' => $version->version]))->send();
                $resource = $livewire instanceof Page ? $livewire::getResource() : ProcessDefinitionResource::class;
                $action->redirect($resource::getUrl('edit', ['record' => $record]));
            });
    }

    /** @return array{entries: list<array{command: string, table: string|null}>, missing: list<string>} */
    private static function details(ProcessDefinition $record): array
    {
        $user = auth()->user();
        $effect = DeclaredEffect::fromArray((array) ($record->latestVersion()?->document()['effect'] ?? []));

        return [
            'entries' => $effect->toArray(),
            'missing' => $user instanceof User ? app(ProcessApproval::class)->missingRights($user, $effect, (int) $record->app_id) : [],
        ];
    }
}
