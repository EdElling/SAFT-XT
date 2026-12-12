<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessDefinitions\Actions\ApproveVersionAction;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Actions\RuleTrialAction;
use App\Filament\Resources\Rules\Concerns\AssistsRule;
use App\Filament\Resources\Rules\Concerns\SyncsRuleDocument;
use App\Filament\Resources\Rules\RuleResource;
use App\Filament\Resources\Rules\Schemas\RuleForm;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\Rules\PersonalRules;
use App\Support\Translations;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Regel bearbeiten: App und Schlüssel stehen fest; ein geändertes JSON wird eine neue Version (PROCESSES.md §7.5), die
 * freigegebene wirkt weiter, bis die neue freigegeben ist. Kopfaktionen: Assistent (B-258), Probelauf (P2.2), Freigeben, Löschen.
 * Persönliche Regel (B-142 P2.4): nur die Eigentümerin; eine gültige Fassung gilt sofort, ohne Freigabe,
 * Assistent und Probelauf.
 */
class EditRule extends EditRecord
{
    use AssistsRule;
    use LimitsFormWidth;
    use SyncsRuleDocument;

    protected static string $resource = RuleResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if (! $this->rulePersonal()) {
            $this->loadAssistant();
        }
    }

    protected function ruleRecord(): ?ProcessDefinition
    {
        $record = $this->getRecord();

        return $record instanceof ProcessDefinition ? $record : null;
    }

    protected function getHeaderActions(): array
    {
        return $this->rulePersonal()
            ? [DeleteAction::make()]
            : [$this->assistantToggleAction(), RuleTrialAction::make(), ApproveVersionAction::again(), ApproveVersionAction::make(), DeleteAction::make()];
    }

    /** @param  array<string, mixed>  $data */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $latest = $record instanceof ProcessDefinition ? $record->latestVersion() : null;

        $document = $latest === null ? RuleForm::template() : ProcessDefinitionForm::encode($latest->document());

        return [...$data, 'document' => $document, ...RuleForm::formState($document)];
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $record instanceof ProcessDefinition && $record->isRule() && $user->can('update', $record), 403);
        $document = (array) ProcessDefinitionForm::decode($data['document'] ?? null)['document'];
        unset($data['document'], $data['app_id'], $data['key'], $data['rule'], $data['rule_locked']);
        $data['name'] = Translations::clean($data['name'] ?? null, 120);
        $data['description'] = Translations::clean($data['description'] ?? null, 2000) ?: null;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['log_verbose'] = (bool) ($data['log_verbose'] ?? false);

        if ($record->isPersonal()) {
            $document['effect'] = [];
            $data = ['name' => $data['name'], 'description' => $data['description'], 'is_active' => (bool) ($data['is_active'] ?? false)];
            $valid = DB::transaction(static function () use ($record, $data, $document, $user): bool {
                $record->fill($data)->save();

                return app(PersonalRules::class)->save($record, $document, $user);
            });

            if (! $valid) {
                Notification::make()->warning()->title(__('rules.personal.saved_invalid', ['version' => $record->current_version ?? '–']))->send();
            }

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
        $this->redirect(RuleResource::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
