<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Pages;

use App\Apps\AppPermissions;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Concerns\AssistsRule;
use App\Filament\Resources\Rules\Concerns\SyncsRuleDocument;
use App\Filament\Resources\Rules\RuleResource;
use App\Filament\Resources\Rules\Schemas\RuleForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use App\Processes\Rules\PersonalRules;
use App\Support\Translations;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Regel anlegen: Definition und Version 1 in einer Transaktion, inaktiv bis zur Freigabe. Die App prüft der Server
 * gegen *Prozesse: verwalten* (Nr. 60), nicht nur die Auswahl im Formular. Knopf „Assistent“ mit Andockfenster (B-258);
 * das Gespräch geht beim Anlegen auf die neue Regel über.
 *
 * Mit ?personal=1 eine persönliche Regel (B-142 P2.4, Nr. 51): App mit *Eigene Automatisierungen*, Schlüssel
 * von SAFT, ohne Assistent; gilt sofort, wenn sie gültig ist (PersonalRules).
 */
class CreateRule extends CreateRecord
{
    use AssistsRule;
    use LimitsFormWidth;
    use SyncsRuleDocument;

    protected static string $resource = RuleResource::class;

    /** persönliche Regel anlegen (P2.4). */
    #[Url]
    public bool $personal = false;

    public function mount(): void
    {
        parent::mount();

        if (! $this->personal) {
            $this->loadAssistant();
        }
    }

    public function getTitle(): string
    {
        return $this->personal ? __('rules.personal.title') : parent::getTitle();
    }

    protected function getHeaderActions(): array
    {
        return $this->personal ? [] : [$this->assistantToggleAction()];
    }

    protected function ruleRecord(): ?ProcessDefinition
    {
        return null;
    }

    protected function afterCreate(): void
    {
        $this->attachAssistantSession((int) $this->getRecord()->getKey());
    }

    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->can($this->personal ? 'createPersonal' : 'create', ProcessDefinition::class) ?? false, 403);
    }

    protected function afterFill(): void
    {
        $template = $this->personal ? RuleForm::personalTemplate() : RuleForm::template();
        $this->form->fill([...$this->form->getRawState(), 'document' => $template, ...RuleForm::formState($template)]);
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
            $document['effect'] = [];
            $definition = app(PersonalRules::class)->create($user, $appId, Translations::clean($data['name'] ?? null, 120), $document, (bool) ($data['is_active'] ?? true));
            $definition->update(['description' => Translations::clean($data['description'] ?? null, 2000) ?: null]);

            return $definition;
        }

        return DB::transaction(static function () use ($data, $appId, $document, $user): ProcessDefinition {
            $definition = ProcessDefinition::query()->create([
                'app_id' => $appId,
                'key' => (string) $data['key'],
                'kind' => ProcessFormat::RULE,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'log_verbose' => (bool) ($data['log_verbose'] ?? false),
                'name' => Translations::clean($data['name'] ?? null, 120),
                'description' => Translations::clean($data['description'] ?? null, 2000) ?: null,
                'is_active' => false,
            ]);
            $definition->revise($document, (int) $user->id);

            return $definition;
        });
    }

    protected function getRedirectUrl(): string
    {
        return RuleResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
