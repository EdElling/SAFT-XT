<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Pages;

use App\Apps\AppPermissions;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Concerns\RunsOnce;
use App\Filament\Resources\ProcessDefinitions\Concerns\AssistsProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Concerns\SyncsRunDocument;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Support\Translations;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;

/**
 * Lauf anlegen: Definition und Version 1 in einer Transaktion. Die App prüft der Server gegen *Prozesse: verwalten*
 * (Nr. 60), nicht nur die Auswahl im Formular. Mit ?personal=1 ein persönlicher Lauf (B-142 P1b.1, Nr. 51): App gegen
 * *Eigene Automatisierungen*, Schlüssel aus dem Namen, gültige Version gilt sofort. Knopf „Assistent“ mit Andockfenster
 * (B-233); das Gespräch geht beim Anlegen auf den neuen Lauf über.
 */
class CreateProcessDefinition extends CreateRecord
{
    use AssistsProcessDefinition;
    use LimitsFormWidth;
    use RunsOnce;
    use SyncsRunDocument;

    protected static string $resource = ProcessDefinitionResource::class;

    /** Persönlicher Lauf (aus ?personal=1, danach fest). */
    #[Locked]
    public bool $personal = false;

    public function mount(): void
    {
        $this->personal = request()->boolean('personal');
        parent::mount();
        $this->loadAssistant();
    }

    protected function getHeaderActions(): array
    {
        return [$this->assistantToggleAction(), $this->runOnceAction()];
    }

    protected function processRecord(): ?ProcessDefinition
    {
        return null;
    }

    protected function processPersonal(): bool
    {
        return $this->personal;
    }

    protected function afterCreate(): void
    {
        $this->attachAssistantSession((int) $this->getRecord()->getKey());
    }

    /** Neuer Lauf für alle braucht *verwalten*, ein persönlicher *Eigene Automatisierungen* (statt Filaments „create“). */
    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->can($this->personal ? 'createPersonal' : 'create', ProcessDefinition::class), 403);
    }

    public function getTitle(): string
    {
        return $this->personal ? __('processes.ui.actions.create_personal') : parent::getTitle();
    }

    protected function afterFill(): void
    {
        $document = ProcessDefinitionForm::template($this->personal);
        $this->form->fill([...$this->form->getRawState(), 'document' => $document, ...ProcessDefinitionForm::formState($document)]);
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        $appId = is_numeric($data['app_id'] ?? null) ? (int) $data['app_id'] : null;
        AppPermissions::authorizeStore($user, $this->personal ? ProcessPermissions::OWN : ProcessPermissions::MANAGE, $appId);
        abort_if($appId === null, 403);
        $document = (array) ProcessDefinitionForm::decode($data['document'] ?? null)['document'];

        if ($this->personal) {
            $definition = app(PersonalProcesses::class)->create($user, $appId, Translations::clean($data['name'] ?? null, 120), Translations::clean($data['description'] ?? null, 2000) ?: null, $document);
            ProcessDefinitionForm::notifyPersonalSave($definition);

            return $definition;
        }

        return DB::transaction(static function () use ($data, $appId, $document, $user): ProcessDefinition {
            $definition = ProcessDefinition::query()->create([
                'app_id' => $appId,
                'key' => (string) $data['key'],
                'kind' => ProcessFormat::RUN,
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
        return ProcessDefinitionResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
