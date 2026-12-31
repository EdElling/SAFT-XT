<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Concerns\RunsOnce;
use App\Filament\Resources\ProcessDefinitions\Actions\ApproveVersionAction;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Concerns\AssistsProcess;
use App\Filament\Resources\Processes\Concerns\SyncsProcessDocument;
use App\Filament\Resources\Processes\ProcessResource;
use App\Filament\Resources\Processes\Schemas\ProcessForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessService;
use App\Support\Translations;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Prozess bearbeiten (B-142 P3.1): App und Schlüssel stehen fest; ein geändertes JSON wird eine neue Version, die
 * freigegebene bleibt, bis die neue freigegeben ist; laufende Instanzen bleiben bei ihrer Version. Kopfaktionen:
 * Assistent (B-051 P6b.2a, Nr. 100), Freigeben, Starten, Löschen.
 */
class EditProcess extends EditRecord
{
    use AssistsProcess;
    use LimitsFormWidth;
    use RunsOnce;
    use SyncsProcessDocument;

    protected static string $resource = ProcessResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $definition = $this->getRecord();

        // Ohne Cron: fällige Wartepunkte dieses Prozesses beim Öffnen wecken.
        if ($definition instanceof ProcessDefinition) {
            app(ProcessService::class)->wakeDue($definition, microtime(true) + ProcessService::WAKE_ON_PAGE_SECONDS);
        }

        $this->loadAssistant();
    }

    protected function getHeaderActions(): array
    {
        return [$this->assistantToggleAction(), ApproveVersionAction::again(), ApproveVersionAction::make(), StartProcessAction::make(), $this->runOnceAction(), DeleteAction::make()];
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $latest = $record instanceof ProcessDefinition ? $record->latestVersion() : null;

        $document = $latest === null ? ProcessForm::template() : ProcessDefinitionForm::encode($latest->document());

        return [...$data, 'document' => $document, ...ProcessForm::formState($document)];
    }

    protected function processFormRecord(): ?ProcessDefinition
    {
        $record = $this->getRecord();

        return $record instanceof ProcessDefinition ? $record : null;
    }

    /** Der eigene Schlüssel: Ein Prozess ruft sich nicht selbst auf. */
    public function processFormKey(): ?string
    {
        return $this->processFormRecord()?->key;
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $record instanceof ProcessDefinition && $user->can('update', $record), 403);
        $document = (array) ProcessDefinitionForm::decode($data['document'] ?? null)['document'];
        unset($data['document'], $data['app_id'], $data['key'], $data['flow'], $data['flow_locked']);
        $data['name'] = Translations::clean($data['name'] ?? null, 120);
        $data['description'] = Translations::clean($data['description'] ?? null, 2000) ?: null;

        DB::transaction(static function () use ($record, $data, $document, $user): void {
            $record->fill($data);
            // Aktiv nur mit freigegebener Version (das Feld ist sonst gesperrt; ein manipulierter Zustand endet hier).
            $record->is_active = $record->is_active && $record->current_version !== null;
            $record->save();
            $record->revise($document, (int) $user->id);
        });

        return $record;
    }

    protected function afterSave(): void
    {
        // Versionstext und Kopfaktionen (Freigeben) zeigen die neue Version.
        $this->redirect(ProcessResource::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
