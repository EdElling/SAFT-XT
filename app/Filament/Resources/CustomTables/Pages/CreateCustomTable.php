<?php

declare(strict_types=1);

namespace App\Filament\Resources\CustomTables\Pages;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Apps\AppPermissions;
use App\DynamicData\Assistant\TableAssistant;
use App\DynamicData\Assistant\TableAssistantResult;
use App\DynamicData\DataMenu;
use App\Filament\Concerns\ChatsWithAssistant;
use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\CustomTables\CustomTableResource;
use App\Filament\Resources\CustomTables\Schemas\FieldForm;
use App\Filament\Support\AppSelect;
use App\Models\User;
use App\Services\DynamicSchemaService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateCustomTable extends CreateRecord
{
    use ChatsWithAssistant;
    use LimitsFormWidth;

    protected static string $resource = CustomTableResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->assistantToggleAction()];
    }

    // --- KI-Assistent (Andockfenster, ChatsWithAssistant) ------------------------------

    protected function assistantName(): string
    {
        return 'tables';
    }

    /** Beim Anlegen gibt es noch keinen Gegenstand; „Tabelle anpassen“ ist ein eigener Assistent. */
    protected function assistantSubject(): ?int
    {
        return null;
    }

    protected function assistantAvailable(): bool
    {
        $user = auth()->user();

        return TableAssistant::availableFor($user instanceof User ? $user : null);
    }

    /** Ein gültiger Vorschlag füllt das Formular (angelegt wird erst mit „Erstellen“). */
    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        $result = app(TableAssistant::class)->proposeTable($user, $prompt, $this->form->getRawState(), $history);

        if ($result->status === TableAssistantResult::ERROR) {
            return FormAssistantTurn::error((string) $result->message);
        }

        if ($result->status === TableAssistantResult::QUESTION) {
            return new FormAssistantTurn(FormAssistantTurn::QUESTION, (string) $result->message, $result->history, options: $result->options);
        }

        // App aus dem Vorschlag (im Text genannt), sonst die gewählte (B-107); der Name bekommt ihr Präfix.
        $proposal = $result->proposal ?? [];
        $appId = $proposal['app_id'] ?? $this->form->getRawState()['app_id'] ?? null;
        $prefix = AppSelect::prefix($appId);

        if ($prefix !== '' && filled($proposal['name'] ?? null) && ! str_starts_with((string) $proposal['name'], $prefix)) {
            $proposal['name'] = mb_substr($prefix.$proposal['name'], 0, 63);
        }

        $this->form->fill([...$proposal, 'app_id' => $appId]);
        // Vorgeschlagene Felder eingeklappt zeigen (Kopfzeile: Bezeichnung · Typ · Eigenschaften); von Hand ergänzte bleiben offen.
        $this->js("window.dispatchEvent(new CustomEvent('repeater-collapse', { detail: 'data.fields' }))");

        return new FormAssistantTurn(FormAssistantTurn::PROPOSAL, __('tables_assistant.applied_form'), $result->history, applied: true);
    }

    protected function assistantSnapshot(): array
    {
        return $this->form->getRawState();
    }

    protected function restoreAssistantSnapshot(array $snapshot): void
    {
        $this->form->fill($snapshot);
    }

    protected function assistantTexts(): array
    {
        $user = auth()->user();

        return [
            'title' => __('tables_assistant.title'),
            'intro' => __('assistant.chat.intro'),
            'placeholder' => __('tables_assistant.placeholder'),
            'placeholder_followup' => __('tables_assistant.placeholder_followup'),
            'privacy' => __('tables_assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user instanceof User ? AiUsage::remainingToday($user) : 0,
        ];
    }

    /** Anlegen ausschließlich über den Service (Metadaten + physische Tabelle). */
    protected function handleRecordCreation(array $data): Model
    {
        // Gegen die gewählte App prüfen, nicht nur gegen die Auswahl im Formular (B-187 A1, Nr. 60).
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        AppPermissions::authorizeStore($user, 'custom_tables.create', filled($data['app_id'] ?? null) ? (int) $data['app_id'] : null);

        $table = app(DynamicSchemaService::class)->createTable(
            [
                ...Arr::only($data, ['app_id', 'name', 'label', 'description', 'icon', 'is_active', 'export_enabled', 'import_enabled', 'bulk_enabled']),
                // Nicht eingeschaltet: der Service entscheidet nach den Feldern (Typ „Benutzer“ → personenbezogen, Nr. 62).
                ...(($data['is_personal'] ?? false) ? ['is_personal' => true] : []),
            ],
            array_map(FieldForm::toServiceData(...), array_values((array) ($data['fields'] ?? []))),
        );

        if (filled($data['menu_group'] ?? null)) {
            app(DataMenu::class)->create($table, (string) $data['menu_group']);
        }

        return $table;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
