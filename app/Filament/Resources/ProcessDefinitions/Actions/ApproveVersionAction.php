<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Models\User;
use App\Processes\DeclaredEffect;
use App\Processes\EffectTargets;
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
 *
 * Gilt die Freigabe nicht mehr (B-225, Nr. 83), bietet again() „Version N neu freigeben“ für die bisher freigegebene
 * Version an, unabhängig von einem neueren Entwurf, der seinen eigenen Knopf behält.
 */
final class ApproveVersionAction
{
    /** Neueste Version, solange sie nicht freigegeben ist. */
    public static function make(): Action
    {
        return self::action('approve', static fn (ProcessDefinition $record): ?ProcessVersion => ($latest = $record->latestVersion()) !== null && ! $latest->isApproved() ? $latest : null, 'processes.ui.actions.approve');
    }

    /** Bisher freigegebene Version neu freigeben, wenn ihre Freigabe ungültig ist (B-225). */
    public static function again(): Action
    {
        return self::action('approve_again', static fn (ProcessDefinition $record): ?ProcessVersion => $record->approvalInvalid() ? $record->currentVersion() : null, 'processes.ui.actions.approve_again');
    }

    /** @param  \Closure(ProcessDefinition): ?ProcessVersion  $target */
    private static function action(string $name, \Closure $target, string $label): Action
    {
        return Action::make($name)
            ->label(static fn (ProcessDefinition $record): string => __($label, ['version' => $target($record)->version ?? '–']))
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(static fn (ProcessDefinition $record): bool => $target($record) !== null && (auth()->user()?->can('approve', $record) ?? false))
            ->requiresConfirmation()
            ->modalHeading(static fn (ProcessDefinition $record): string => __('processes.ui.approve.heading', ['name' => $record->displayName(), 'version' => $target($record)->version ?? '–']))
            // Regeln (B-142 P2.1) wirken beim Speichern, Läufe beim Start.
            ->modalDescription(static fn (ProcessDefinition $record): string => __(match (true) {
                $record->isRule() => 'rules.ui.approve.description',
                // Prozesse (B-142 P3.1) handeln nach einem Wartepunkt ohne Person.
                $record->isProcess() => 'processes.flow.approve_description',
                default => 'processes.ui.approve.description',
            }))
            ->modalContent(static fn (ProcessDefinition $record): View => view('filament.processes.approve', self::details($target($record), (int) $record->app_id)))
            ->modalSubmitActionLabel(__('processes.ui.actions.approve_confirm'))
            ->action(static function (ProcessDefinition $record, Action $action, mixed $livewire) use ($target): void {
                $user = auth()->user();
                $version = $target($record);
                abort_unless($user instanceof User && $version !== null, 403);

                try {
                    app(ProcessApproval::class)->approve($version, $user);
                } catch (BusinessRuleException|AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->persistent()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->success()->title(__(match (true) {
                    $record->isRule() => 'rules.ui.approve.done',
                    $record->isProcess() => 'processes.flow.approve_done',
                    default => 'processes.ui.approve.done',
                }, ['version' => $version->version]))->send();
                $resource = $livewire instanceof Page ? $livewire::getResource() : ProcessDefinitionResource::class;
                $action->redirect($resource::getUrl('edit', ['record' => $record]));
            });
    }

    /** @return array{entries: list<array{command: string, table: string|null}>, targets: EffectTargets, missing: list<string>} */
    private static function details(?ProcessVersion $version, int $appId): array
    {
        $user = auth()->user();
        $effect = DeclaredEffect::fromArray((array) ($version?->document()['effect'] ?? []));

        return [
            'entries' => $effect->toArray(),
            'targets' => new EffectTargets($appId),
            'missing' => $user instanceof User ? app(ProcessApproval::class)->missingRights($user, $effect, $appId, $version?->document() ?? []) : [],
        ];
    }
}
