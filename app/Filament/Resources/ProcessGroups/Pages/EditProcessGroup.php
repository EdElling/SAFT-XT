<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessGroups\Pages;

use App\Filament\Concerns\DetectsConcurrentEdits;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessGroups\ProcessGroupResource;
use App\Filament\Resources\ProcessGroups\Tables\ProcessGroupsTable;
use App\Models\ProcessGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/** Gruppe ändern; die App bleibt (das Formular sperrt sie, gespeichert wird sie nicht). */
class EditProcessGroup extends EditRecord
{
    use DetectsConcurrentEdits;
    use LimitsFormWidth;

    protected static string $resource = ProcessGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription(fn (): string => ($group = $this->getRecord()) instanceof ProcessGroup ? ProcessGroupsTable::deleteHint($group, $this->definitions()) : ''),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        unset($data['app_id']);
        $record->update($data);

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return ProcessGroupResource::getUrl('index');
    }

    private function definitions(): int
    {
        $record = $this->getRecord();

        return $record instanceof ProcessGroup ? $record->process_definitions()->count() : 0;
    }
}
