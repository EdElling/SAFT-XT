<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Apps\AppPermissions;
use App\Apps\DerivesAppId;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Anlegen und Bearbeiten von Objekten mit App (B-187 A1, ARCHITECTURE Nr. 60, APP_ADMIN.md §5.3): geprüft wird auf dem
 * Server gegen die resultierende App, auch wenn sie abgeleitet wird (DerivesAppId). Anlegen verlangt <präfix>.create,
 * Ändern <präfix>.update in der neuen App, ein Wechsel der App zusätzlich in der bisherigen. Ein manipuliertes app_id
 * im Formular endet so in 403.
 */
trait StoresInPermittedApp
{
    /** Präfix der Rechte, z. B. „menus“. */
    abstract protected function appPermissionPrefix(): string;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $record = new ($this->getModel())();
        $record->fill($data);
        $this->authorizeResultingApp($record, 'create');
        $record->save();

        return $record;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $record->fill($data);
        $this->authorizeResultingApp($record, 'update');
        $record->save();

        return $record;
    }

    private function authorizeResultingApp(Model $record, string $action): void
    {
        if ($record instanceof DerivesAppId) {
            $record->deriveAppId();
        }

        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $new = $record->getAttribute('app_id');
        $old = $record->getOriginal('app_id');

        AppPermissions::authorizeStore(
            $user,
            "{$this->appPermissionPrefix()}.{$action}",
            $new === null ? null : (int) $new,
            $old === null ? null : (int) $old,
            $record->exists,
        );

        $this->authorizeRecordDetails($record, $user, $action);
    }

    /** Weitere Prüfungen der Seite, z. B. Aufgabenarten, die nur über ein Profil eingerichtet werden. */
    protected function authorizeRecordDetails(Model $record, User $user, string $action): void {}
}
