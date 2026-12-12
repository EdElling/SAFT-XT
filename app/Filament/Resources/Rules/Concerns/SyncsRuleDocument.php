<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Concerns;

use App\DynamicData\CustomTableLookup;
use App\Filament\Resources\Rules\Schemas\RuleForm;
use App\Filament\Support\ProcessBlocks\SyncsDocumentForm;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Processes\Rules\RuleDocumentForm;
use App\Processes\Rules\RuleFormat;
use Filament\Actions\Action;

/**
 * Formular „Wenn … und … dann“ und JSON einer Regel im Gleichschritt (B-142 P2.3, Nr. 80; der gemeinsame Weg steht
 * seit B-261 in SyncsDocumentForm): Zustand `rule`, Sperre `rule_locked`.
 *
 * @property array<string, mixed>|null $data
 */
trait SyncsRuleDocument
{
    use SyncsDocumentForm;

    /** Das Formular hat sich geändert: JSON neu schreiben. */
    public function ruleFormChanged(): void
    {
        $personal = $this->rulePersonal();

        // Persönlich (P2.4): keine Wirkung, sie läuft als ihre Eigentümerin.
        $this->writeDocumentFromForm('rule', 'rule_locked', static fn (array $state, array $base): array => $personal
            ? [...RuleDocumentForm::document($state, $base), 'effect' => []]
            : RuleDocumentForm::document($state, $base), RuleForm::template(), $this->ruleAppId(), ! $personal);
    }

    /** Das JSON hat sich geändert: Formular neu füllen, wenn es das Dokument darstellen kann. */
    public function ruleJsonChanged(): void
    {
        $this->fillFormFromDocument('rule', 'rule_locked', RuleDocumentForm::state(...));
    }

    /**
     * Zeitpunkt wechseln, wenn schon Aktionen da sind: Sie passen zum anderen Zeitpunkt nicht und werden nach der
     * Rückfrage entfernt.
     */
    public function changeRulePhaseAction(): Action
    {
        return Action::make('changeRulePhase')
            ->requiresConfirmation()
            ->modalHeading(__('rules.ui.form.phase_change.heading'))
            ->modalDescription(__('rules.ui.form.phase_change.description'))
            ->modalSubmitActionLabel(__('rules.ui.form.phase_change.submit'))
            ->action(function (array $arguments): void {
                $phase = ($arguments['phase'] ?? null) === RuleFormat::AFTER ? RuleFormat::AFTER : RuleFormat::BEFORE;
                $this->data['rule']['phase'] = $phase;
                $this->data['rule']['steps'] = [];
                $this->ruleFormChanged();
            });
    }

    /** Grundtabelle aus dem Formular (Designer-Tabelle der App), sonst null. */
    public function ruleBaseTable(): ?CustomTable
    {
        $name = $this->data['rule']['table'] ?? null;
        $table = is_string($name) && $name !== '' ? app(CustomTableLookup::class)->byName($name) : null;

        return $table !== null && ! $table->isExternal() && $table->app_id === $this->ruleAppId() ? $table->loadMissing('fields') : null;
    }

    /** @return list<string> */
    public function ruleEvents(): array
    {
        return array_values(array_filter((array) ($this->data['rule']['events'] ?? []), 'is_string'));
    }

    /** Persönliche Regel (B-142 P2.4): beim Anlegen über ?personal=1, sonst nach der Regel. */
    public function rulePersonal(): bool
    {
        $record = $this->record ?? null;

        if ($record instanceof ProcessDefinition) {
            return $record->isPersonal();
        }

        return property_exists($this, 'personal') && $this->personal === true;
    }

    public function ruleAppId(): ?int
    {
        $record = $this->record;

        if ($record instanceof ProcessDefinition) {
            return (int) $record->app_id;
        }

        return is_numeric($this->data['app_id'] ?? null) ? (int) $this->data['app_id'] : null;
    }
}
