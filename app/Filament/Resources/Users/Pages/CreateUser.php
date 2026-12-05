<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Apps\AssignableRoles;
use App\Filament\Concerns\AuditsRelationChanges;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    use AuditsRelationChanges;
    use LimitsFormWidth;

    protected static string $resource = UserResource::class;

    /**
     * Nur Rollen zuweisen, die die Person zuweisen darf (B-187 A3); ein manipulierter Wert endet in 403, bevor das Konto
     * entsteht.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $editor = auth()->user();
        abort_unless($editor instanceof User, 403);
        AssignableRoles::authorizeSelection($editor, [], (array) ($this->data['roles'] ?? []));

        return parent::handleRecordCreation($data);
    }

    protected function auditedRelations(): array
    {
        return ['roles' => 'name'];
    }
}
