<?php

declare(strict_types=1);

namespace App\Filament\Resources\DocumentTemplates\Concerns;

use App\Ai\AiConfig;
use App\Ai\AiUsage;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Documents\Assistant\TemplateAssistant;
use App\Documents\Assistant\TemplateAssistantResult;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\ChatsWithAssistant;
use App\Models\CustomTable;
use App\Models\User;
use Filament\Resources\Pages\EditRecord;

/**
 * KI-Assistent auf den Seiten einer Dokumentvorlage (B-124, D2a; als Chat im Andockfenster seit B-211): Ein gültiger
 * Vorschlag ersetzt Empfänger, Inhalt und Dateiname im Formular, die E-Mail-Teile nur, wenn er sie vorschlägt (B-245;
 * gespeichert wird erst mit „Speichern“); „Rückgängig“
 * stellt den Stand davor wieder her. Den Namen setzt der Assistent nur, solange er leer ist oder noch vom Assistenten
 * stammt.
 */
trait AssistsDocumentTemplate
{
    use ChatsWithAssistant;

    /** Zuletzt vom Assistenten gesetzter Name. */
    public ?string $assistantSetName = null;

    private const array ASSISTANT_FIELDS = ['name', 'recipient', 'body', 'file_name', 'email_to', 'email_subject', 'email_body'];

    protected function assistantName(): string
    {
        return 'templates';
    }

    /** Beim Bearbeiten die Vorlage; beim Anlegen keine, bis zum ersten Speichern (attachAssistantSession). */
    protected function assistantSubject(): ?int
    {
        return $this instanceof EditRecord ? (int) $this->getRecord()->getKey() : null;
    }

    protected function assistantAvailable(): bool
    {
        $user = auth()->user();
        $data = (array) $this->data;

        return TemplateAssistant::availableFor($user instanceof User ? $user : null, filled($data['app_id'] ?? null) ? (int) $data['app_id'] : null);
    }

    private function assistantTable(): ?CustomTable
    {
        $data = (array) $this->data;

        return filled($data['custom_table_id'] ?? null) ? CustomTable::query()->find((int) $data['custom_table_id']) : null;
    }

    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        $data = (array) $this->data;
        $table = $this->assistantTable() ?? throw new BusinessRuleException(__('documents.assistant.choose_table'));
        $result = app(TemplateAssistant::class)->propose($user, $table, $prompt, $data, $history);

        if ($result->status === TemplateAssistantResult::ERROR) {
            return FormAssistantTurn::error((string) $result->message);
        }

        if ($result->status === TemplateAssistantResult::QUESTION || $result->template === null) {
            return new FormAssistantTurn(FormAssistantTurn::QUESTION, (string) $result->message, $result->history, options: $result->options);
        }

        $proposal = $result->template;
        $name = $data['name'] ?? null;

        if (filled($proposal['name']) && (blank($name) || $name === $this->assistantSetName)) {
            $this->data['name'] = $proposal['name'];
            $this->assistantSetName = $proposal['name'];
        }

        $this->data['recipient'] = $proposal['recipient'];
        $this->data['body'] = $proposal['body'];

        if (filled($proposal['file_name'])) {
            $this->data['file_name'] = $proposal['file_name'];
        }

        // E-Mail-Teile nur, wenn der Assistent sie vorschlägt (B-245); sonst bleiben die eigenen.
        foreach (['email_to', 'email_subject', 'email_body'] as $part) {
            if (filled($proposal[$part])) {
                $this->data[$part] = $proposal[$part];
            }
        }

        $this->refreshPreview();

        return new FormAssistantTurn(FormAssistantTurn::PROPOSAL, trim(__('documents.assistant.applied').' '.(string) $result->message), $result->history, applied: true);
    }

    protected function assistantSnapshot(): array
    {
        $data = (array) $this->data;

        return array_map(static fn (mixed $v): string => (string) $v, array_intersect_key($data + array_fill_keys(self::ASSISTANT_FIELDS, ''), array_flip(self::ASSISTANT_FIELDS)));
    }

    protected function restoreAssistantSnapshot(array $snapshot): void
    {
        foreach ($snapshot as $field => $value) {
            $this->data[$field] = $value;
        }

        $this->refreshPreview();
    }

    protected function afterAssistantReset(): void
    {
        $this->assistantSetName = null;
    }

    protected function assistantTexts(): array
    {
        $user = auth()->user();

        return [
            'title' => __('documents.assistant.title'),
            'intro' => $this->assistantTable() === null ? __('documents.assistant.choose_table') : __('assistant.chat.intro'),
            'placeholder' => __('documents.assistant.placeholder'),
            'placeholder_followup' => __('documents.assistant.placeholder_followup'),
            'privacy' => __('documents.assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user instanceof User ? AiUsage::remainingToday($user) : 0,
        ];
    }
}
