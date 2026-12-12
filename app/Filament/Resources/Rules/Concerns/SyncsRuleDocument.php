<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Concerns;

use App\DynamicData\CustomTableLookup;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Rules\Schemas\RuleForm;
use App\Models\CustomTable;
use App\Models\ProcessDefinition;
use App\Processes\ProcessValidator;
use App\Processes\Rules\RuleDocumentForm;
use App\Processes\Rules\RuleFormat;
use Filament\Actions\Action;

/**
 * Formular „Wenn … und … dann“ und JSON einer Regel im Gleichschritt (B-142 P2.3, Nr. 80): Eine Änderung im Formular
 * schreibt das JSON neu, mit der Wirkung, die der Prüfer daraus ableitet; ein gültiges JSON füllt das Formular neu.
 * Kann das Formular ein Dokument nicht darstellen, ist es gesperrt (`rule_locked`), und es gilt nur das JSON.
 *
 * Gespeichert wird nur das JSON (`document`); der Zustand des Formulars (`rule`) geht nie in die Definition.
 *
 * @property array<string, mixed>|null $data
 */
trait SyncsRuleDocument
{
    /** Das Formular hat sich geändert: JSON neu schreiben. */
    public function ruleFormChanged(): void
    {
        if (($this->data['rule_locked'] ?? false) === true || ! is_array($this->data['rule'] ?? null)) {
            return;
        }

        $base = ProcessDefinitionForm::decode($this->data['document'] ?? null)['document']
            ?? (array) ProcessDefinitionForm::decode(RuleForm::template())['document'];
        $document = RuleDocumentForm::document($this->data['rule'], $base);
        $appId = $this->ruleAppId();

        if ($this->rulePersonal()) {
            // Persönlich (P2.4): keine Wirkung, sie läuft als ihre Eigentümerin.
            $document['effect'] = [];
        } elseif ($appId !== null) {
            // Die Wirkung leitet der Prüfer ab; mit Fehlern im Rest bleibt sie, was sich schon ableiten lässt.
            $document['effect'] = app(ProcessValidator::class)->validate($document, $appId)->derivedEffect()->toArray();
        }

        $this->data['document'] = ProcessDefinitionForm::encode($document);
    }

    /** Das JSON hat sich geändert: Formular neu füllen, wenn es das Dokument darstellen kann. */
    public function ruleJsonChanged(): void
    {
        $document = ProcessDefinitionForm::decode($this->data['document'] ?? null)['document'];

        if ($document === null) {
            // Ungültiges JSON: Das Formular bleibt, wie es ist, bis das JSON wieder gilt.
            return;
        }

        $state = RuleDocumentForm::state($document);
        $this->data['rule_locked'] = $state === null;

        if ($state !== null) {
            $this->data['rule'] = $state;
        }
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
