<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Apps\AssignableRoles;
use App\Auth\TwoFactor;
use App\Filament\Concerns\AuditsRelationChanges;
use App\Filament\Concerns\DetectsConcurrentEdits;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\PersonalAutomationHint;
use App\Filament\Support\PersonUsageHint;
use App\Models\User;
use App\Processes\ApprovalWatch;
use App\Processes\PersonUsage;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use AuditsRelationChanges {
        beforeSave as private captureAuditedRelations;
    }
    use DetectsConcurrentEdits;
    use LimitsFormWidth;

    protected static string $resource = UserResource::class;

    /** @var list<PersonUsage> Nutzungen als fester Empfänger vor dem Speichern (B-292) */
    private array $receivedBefore = [];

    /**
     * Filament speichert die Rollen gleich nach diesem Hook, noch vor handleRecordUpdate(): Nur hier gilt der Stand vor
     * dem Speichern, für die Rollenprüfung wie für die Nutzungen als fester Empfänger (B-292).
     */
    protected function beforeSave(): void
    {
        $this->authorizeRoles();
        $this->captureAuditedRelations();
        $this->receivedBefore = ($record = $this->getRecord()) instanceof User ? PersonUsageHint::received($record) : [];
    }

    /**
     * Rollen nur zuweisen und entziehen, soweit die Person sie zuweisen darf (B-187 A3): Ein manipulierter Wert in der
     * Auswahl endet in 403, bevor Filament die Rollen speichert.
     */
    private function authorizeRoles(): void
    {
        $editor = auth()->user();
        $record = $this->getRecord();
        abort_unless($editor instanceof User && $record instanceof User, 403);
        AssignableRoles::authorizeSelection($editor, $record->roles()->pluck('roles.id')->all(), (array) ($this->data['roles'] ?? []));
    }

    protected function auditedRelations(): array
    {
        return ['roles' => 'name'];
    }

    /**
     * Filament speichert die Rollen per sync() an spatie vorbei, ohne RoleDetachedEvent: Freigaben der Person prüfen
     * lassen (B-225); ohne entzogene Rolle findet die Prüfung nichts.
     */
    protected function afterRelationsAudited(): void
    {
        if (($record = $this->getRecord()) instanceof User) {
            app(ApprovalWatch::class)->user($record);

            // Rollen entzogen: Beim Deaktivieren stand der Hinweis schon vor dem Speichern im Formular.
            if ($record->is_active) {
                PersonUsageHint::notifyLost($record, $this->receivedBefore);
            }
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetTwoFactor')
                ->label(__('users.two_factor.reset'))
                ->icon('heroicon-o-device-phone-mobile')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading(__('users.two_factor.reset_heading'))
                ->modalDescription(__('users.two_factor.reset_confirm'))
                ->visible(fn (User $record): bool => app(TwoFactor::class)->isSetUp($record) && (auth()->user()?->can('update', $record) ?? false))
                ->action(function (User $record): void {
                    app(TwoFactor::class)->reset($record, ($user = auth()->user()) instanceof User ? $user : null);
                    Notification::make()->success()->title(__('users.two_factor.reset_done'))->send();
                }),
            DeleteAction::make()->modalDescription(fn (): string => __('users.delete.soft'))
                ->schema(static fn (User $record): array => [...PersonalAutomationHint::trashing([$record]), ...PersonUsageHint::leaving([$record])]),
            ForceDeleteAction::make()->modalDescription(fn (): string => __('users.delete.force'))
                ->schema(static fn (User $record): array => [...PersonalAutomationHint::erasing([$record]), ...PersonUsageHint::erasing([$record])]),
            RestoreAction::make()
                ->schema(static fn (User $record): array => PersonalAutomationHint::restoring([$record])),
        ];
    }
}
