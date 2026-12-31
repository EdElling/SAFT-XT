<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Pages;

use App\Apps\AppPermissions;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Concerns\RunsOnce;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Concerns\AssistsProcess;
use App\Filament\Resources\Processes\Concerns\SyncsProcessDocument;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\Processes\Schemas\ProcessForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Support\Translations;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Prozess anlegen (B-142 P3.1): Definition und Version 1 in einer Transaktion. Die App prüft der Server gegen
 * *Prozesse: verwalten* (Nr. 60), nicht nur die Auswahl im Formular. Assistent im Andockfenster (B-051 P6b.2a, Nr. 100).
 */
class CreateProcess extends CreateRecord
{
    use AssistsProcess;
    use LimitsFormWidth;
    use RunsOnce;
    use SyncsProcessDocument;

    protected static string $resource = ProcessResource::class;

    protected function afterFill(): void
    {
        $document = ProcessForm::template();
        $this->form->fill([...$this->form->getRawState(), 'document' => $document, ...ProcessForm::formState($document)]);
        $this->loadAssistant();
    }

    protected function getHeaderActions(): array
    {
        return [$this->assistantToggleAction(), $this->runOnceAction()];
    }

    protected function afterCreate(): void
    {
        $this->attachAssistantSession((int) $this->getRecord()->getKey());
    }

    protected function processFormRecord(): ?ProcessDefinition
    {
        return null;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $appId = is_numeric($data['app_id'] ?? null) ? (int) $data['app_id'] : null;
        AppPermissions::authorizeStore($user, ProcessPermissions::MANAGE, $appId);
        abort_if($appId === null, 403);
        $document = (array) ProcessDefinitionForm::decode($data['document'] ?? null)['document'];

        return DB::transaction(static function () use ($data, $appId, $document, $user): ProcessDefinition {
            $definition = ProcessDefinition::query()->create([
                'app_id' => $appId,
                'key' => (string) $data['key'],
                'kind' => ProcessFormat::PROCESS,
                'name' => Translations::clean($data['name'] ?? null, 120),
                'description' => Translations::clean($data['description'] ?? null, 2000) ?: null,
                'is_active' => false,
                'process_group_id' => is_numeric($data['process_group_id'] ?? null) ? (int) $data['process_group_id'] : null,
            ]);
            $definition->revise($document, (int) $user->id);

            return $definition;
        });
    }

    protected function getRedirectUrl(): string
    {
        return ProcessResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
