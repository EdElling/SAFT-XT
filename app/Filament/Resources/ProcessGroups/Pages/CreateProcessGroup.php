<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessGroups\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessGroups\ProcessGroupResource;
use App\Models\ProcessGroup;
use App\Models\User;
use App\Processes\ProcessPermissions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Gruppe anlegen: geprüft wird *Prozesse: verwalten* in der gewählten App (ein manipuliertes app_id endet in 403). */
class CreateProcessGroup extends CreateRecord
{
    use LimitsFormWidth;

    protected static string $resource = ProcessGroupResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User && ProcessPermissions::canManage($user, (int) ($data['app_id'] ?? 0)), 403);

        return ProcessGroup::query()->create($data);
    }

    protected function getRedirectUrl(): string
    {
        return ProcessGroupResource::getUrl('index');
    }
}
