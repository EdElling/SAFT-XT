<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Pages;

use App\Filament\Concerns\LimitsFormWidth;
use App\Filament\Resources\ProcessDefinitions\Actions\CopyProcessAction;
use App\Filament\Resources\ProcessDefinitions\Actions\DeactivateProcessAction;
use App\Filament\Resources\ProcessDefinitions\Actions\ProcessRequestActions;
use App\Filament\Resources\ProcessDefinitions\Actions\ScheduleProcessAction;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Concerns\ReviewsProcessRequest;
use App\Filament\Resources\ProcessDefinitions\ProcessDefinitionResource;
use App\Models\ProcessDefinition;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * Lauf ansehen (wer nur starten darf): Beschreibung, Zusammenfassung, Parameter, Starten und eigene Instanzen. Einen
 * persönlichen Lauf sieht hier auch, wer die Läufe der App verwaltet: mit JSON, Kopieren und Abschalten (Entscheid 5).
 * Einen Antrag „für alle“ prüft die Verwaltung hier, auf Wunsch im Gespräch mit dem Assistenten (B-051 P6b.2b, Nr. 101).
 */
class ViewProcessDefinition extends ViewRecord
{
    use LimitsFormWidth;
    use ReviewsProcessRequest;

    protected static string $resource = ProcessDefinitionResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->loadAssistant();
    }

    protected function reviewRecord(): ?ProcessDefinition
    {
        $record = $this->getRecord();

        return $record instanceof ProcessDefinition ? $record : null;
    }

    protected function getHeaderActions(): array
    {
        return [$this->assistantToggleAction(), StartProcessAction::make(), EditAction::make(), ScheduleProcessAction::make(), ...ProcessRequestActions::all(), CopyProcessAction::make(), DeactivateProcessAction::make()];
    }
}
