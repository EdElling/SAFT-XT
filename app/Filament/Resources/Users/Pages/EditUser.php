<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Apps\AssignableRoles;
use App\Auth\TwoFactor;
use App\Filament\Concerns\AuditsRelationChanges;
use App\Filament\Concerns\DetectsConcurrentEdits;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Processes\ApprovalWatch;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    use AuditsRelationChanges;
    use DetectsConcurrentEdits;
    use LimitsFormWidth;

    protected static string $resource = UserResource::class;

    protected function auditedRelations(): array
    {
        return ['roles' => 'name'];
    }

    /**
     * Rollen nur zuweisen und entziehen, soweit die Person sie zuweisen darf (B-187 A3): Ein manipulierter Wert in der
     * Auswahl endet in 403, bevor Filament die Rollen speichert.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $editor = auth()->user();
        abort_unless($editor instanceof User && $record instanceof User, 403);
        AssignableRoles::authorizeSelection($editor, $record->roles()->pluck('roles.id')->all(), (array) ($this->data['roles'] ?? []));

        return parent::handleRecordUpdate($record, $data);
    }

    /**
     * Filament speichert die Rollen per sync() an spatie vorbei, ohne RoleDetachedEvent: Freigaben der Person prüfen
     * lassen (B-225); ohne entzogene Rolle findet die Prüfung nichts.
     */
    protected function afterRelationsAudited(): void
    {
        if (($record = $this->getRecord()) instanceof User) {
            app(ApprovalWatch::class)->user($record);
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
                ->modalDescription(__('users.two_factor.reset_confirm'))
                ->visible(fn (User $record): bool => app(TwoFactor::class)->isSetUp($record) && (auth()->user()?->can('update', $record) ?? false))
                ->action(function (User $record): void {
                    app(TwoFactor::class)->reset($record, ($user = auth()->user()) instanceof User ? $user : null);
                    Notification::make()->success()->title(__('users.two_factor.reset_done'))->send();
                }),
            DeleteAction::make()->modalDescription(fn (): string => __('users.delete.soft')),
            ForceDeleteAction::make()->modalDescription(fn (): string => __('users.delete.force')),
            RestoreAction::make(),
        ];
    }
}
