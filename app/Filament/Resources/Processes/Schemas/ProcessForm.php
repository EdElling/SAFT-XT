<?php

declare(strict_types=1);

namespace App\Filament\Resources\Processes\Schemas;

use App\Filament\Resources\ProcessDefinitions\Schemas\ApprovalProblemSection;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Support\AppSelect;
use App\Filament\Support\TranslatableInputs;
use App\Models\ProcessDefinition;
use App\Processes\ProcessFormat;
use App\Processes\ProcessPermissions;
use Closure;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;

/**
 * Formular eines Prozesses (B-142 P3.1, PROCESSES.md §12): Angaben der Definition und das JSON `saft-process/1`,
 * darunter live Prüfergebnis, Zusammenfassung in Sätzen und deklarierte Wirkung (dieselben Ansichten wie bei den
 * Läufen). Ein Formular für den Ablauf gibt es bewusst noch nicht: Es folgt mit dem Blockeditor (P5) aus den
 * Bausteinen von Nr. 84. Ein ungültiger Entwurf lässt sich speichern; freigeben lässt sich nur ein gültiger.
 */
class ProcessForm
{
    private const int DEBOUNCE_MS = 800;

    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            ApprovalProblemSection::make(),
            Section::make(__('processes.ui.sections.definition'))->columns(2)->schema([
                AppSelect::make(permission: ProcessPermissions::MANAGE)
                    ->disabledOn('edit')->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('key')
                    ->label(__('processes.ui.fields.key'))
                    ->helperText(__('processes.flow.key_help'))
                    ->required()
                    ->maxLength(64)
                    ->regex(ProcessFormat::NAME_PATTERN)
                    ->rule(static fn (?ProcessDefinition $record) => Rule::unique('process_definitions', 'key')->ignore($record?->id))
                    ->disabledOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TranslatableInputs::tabs([
                    ['name' => 'name', 'label' => __('processes.ui.fields.name'), 'required' => true, 'maxLength' => 120],
                    ['name' => 'description', 'label' => __('processes.ui.fields.description'), 'multiline' => true, 'maxLength' => 2000],
                ])->columnSpanFull(),
                Toggle::make('is_active')
                    ->label(__('processes.ui.fields.is_active'))
                    ->helperText(__('processes.flow.is_active_help'))
                    // Aktiv geht nur mit freigegebener Version; die Freigabe schaltet selbst ein.
                    ->disabled(static fn (?ProcessDefinition $record): bool => $record?->current_version === null)
                    ->default(false),
            ]),
            Section::make(__('processes.flow.json_section'))
                ->extraAttributes(['data-process-json-section' => true])
                ->schema([
                    Text::make(__('processes.flow.json_help'))->color('gray'),
                    Text::make(static fn (?ProcessDefinition $record): string => ProcessDefinitionForm::versionsText($record))->color('gray'),
                    CodeEditor::make('document')
                        ->hiddenLabel()
                        ->language(Language::Json)
                        ->required()
                        ->live(debounce: self::DEBOUNCE_MS)
                        ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                            if (ProcessDefinitionForm::decode($value)['error'] !== null) {
                                $fail(__('processes.ui.check.json_invalid', ['message' => (string) ProcessDefinitionForm::decode($value)['error']]));
                            }
                        }),
                ]),
            Section::make(__('processes.ui.sections.check'))->schema([
                View::make('filament.processes.check')->viewData(static fn (Get $get, ?ProcessDefinition $record): array => ProcessDefinitionForm::check($get('document'), $record === null ? $get('app_id') : $record->app_id)),
            ]),
            Section::make(__('processes.ui.sections.summary'))->schema([
                View::make('filament.processes.summary')->viewData(static fn (Get $get): array => ['lines' => ProcessDefinitionForm::summary($get('document'), $get('description'))]),
            ]),
            Section::make(__('processes.ui.sections.effect'))->schema([
                Text::make(__('processes.flow.effect_help'))->color('gray'),
                View::make('filament.processes.effect')->viewData(static fn (Get $get): array => ['entries' => ProcessDefinitionForm::effect($get('document'))]),
            ]),
        ]);
    }

    /** Gerüst beim Anlegen: ein Wartepunkt als Beispiel, damit die Schreibweise sichtbar ist. */
    public static function template(): string
    {
        return ProcessDefinitionForm::encode([
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'trigger' => ['on' => 'manual'],
            'params' => [],
            'effect' => [],
            'steps' => [
                ['block' => ProcessFormat::WAIT, 'id' => 'warten', 'for' => ['days' => 1]],
            ],
        ]);
    }
}
