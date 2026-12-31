<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Concerns\RunsOnce;
use App\Filament\Resources\ProcessDefinitions\Actions\ApproveVersionAction;
use App\Filament\Resources\ProcessDefinitions\Actions\CopyProcessAction;
use App\Filament\Resources\ProcessDefinitions\Actions\ProcessRequestActions;
use App\Filament\Resources\ProcessDefinitions\Actions\ScheduleProcessAction;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Concerns\AssistsProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Concerns\SyncsRunDocument;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Support\Translations;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Lauf bearbeiten: App und Schlüssel stehen fest; ein geändertes JSON wird eine neue Version (PROCESSES.md §7.5), die
 * freigegebene bleibt, bis die neue freigegeben ist. Kopfaktionen: Assistent (B-233), Freigeben, Starten, Löschen.
 */
class EditProcessDefinition extends EditRecord
{
    use AssistsProcessDefinition;
    use LimitsFormWidth;
    use RunsOnce;
    use SyncsRunDocument;

    protected static string $resource = ProcessDefinitionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->loadAssistant();
    }

    protected function processRecord(): ?ProcessDefinition
    {
        $record = $this->getRecord();

        return $record instanceof ProcessDefinition ? $record : null;
    }

    protected function processPersonal(): bool
    {
        return $this->processRecord()?->isPersonal() ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [$this->assistantToggleAction(), ApproveVersionAction::again(), ApproveVersionAction::make(), StartProcessAction::make(), $this->runOnceAction(), ScheduleProcessAction::make(), ...ProcessRequestActions::all(), CopyProcessAction::make(), DeleteAction::make()];
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $latest = $record instanceof ProcessDefinition ? $record->latestVersion() : null;

        $document = $latest === null ? ProcessDefinitionForm::template() : ProcessDefinitionForm::encode($latest->document());

        return [...$data, 'document' => $document, ...ProcessDefinitionForm::formState($document)];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $record instanceof ProcessDefinition && $user->can('update', $record), 403);
        $document = (array) ProcessDefinitionForm::decode($data['document'] ?? null)['document'];
        unset($data['document'], $data['app_id'], $data['key'], $data['run'], $data['run_locked']);
        $data['name'] = Translations::clean($data['name'] ?? null, 120);
        $data['description'] = Translations::clean($data['description'] ?? null, 2000) ?: null;

        if ($record->isPersonal()) {
            // Persönlicher Lauf (Nr. 51): eine gültige Version gilt sofort; aktiv nur mit geltender Version.
            DB::transaction(static function () use ($record, $data, $document, $user): void {
                $record->fill($data);
                $record->save();
                app(PersonalProcesses::class)->save($record, $document, $user);
                $record->refresh();

                if ($record->is_active && $record->current_version === null) {
                    $record->update(['is_active' => false]);
                }
            });
            ProcessDefinitionForm::notifyPersonalSave($record);

            return $record;
        }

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
        $this->redirect(ProcessDefinitionResource::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
