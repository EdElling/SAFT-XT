<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\DynamicData\Assistant\FormulaAssistant;
use App\DynamicData\Assistant\FormulaSuggestion;
use App\DynamicData\Formula\FormulaContext;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Formeleingabe (B-209): in der Maske kompakt in Festbreitenschrift, mit „Editor“ ein Dialog mit Platz – links die
 * Bausteine des Formelkontexts mit Suche, rechts die Formel, darunter laufend die Prüfung, ein Beispiel und die
 * Erklärung des Bausteins unter der Maus. „Übernehmen“ schreibt die Formel zurück und löst die Hooks des Felds aus
 * (Prüfung, Anpassen der Ergebnisart).
 *
 * KI-Hilfe (B-267, ARCHITECTURE Nr. 85), nur mit eingerichteter KI, Hauptschalter und Recht *KI-Assistent: Formeln*:
 * über der Formel eine Zeile „Beschreiben Sie, was die Formel tun soll“ mit „Vorschlagen“, unter der Prüfung
 * „Formel erklären“. Ein Vorschlag steht nur dann im Editor, wenn er die Prüfung der Stelle besteht; darunter ein Satz
 * in Worten, bis die Formel von Hand geändert wird. Die KI schreibt nur in den Dialog, nie in die Maske.
 */
class FormulaEditor extends Textarea
{
    protected FormulaContext|Closure|null $formulaContext = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rows(2)
            ->extraInputAttributes(['data-formula-input' => true, 'spellcheck' => 'false', 'style' => 'font-family: ui-monospace, monospace'])
            ->hintAction(static fn (FormulaEditor $component): Action => $component->editorAction());
    }

    public function context(FormulaContext|Closure|null $context): static
    {
        $this->formulaContext = $context;

        return $this;
    }

    public function getContext(): ?FormulaContext
    {
        $context = $this->evaluate($this->formulaContext);

        return $context instanceof FormulaContext ? $context : null;
    }

    protected function editorAction(): Action
    {
        return Action::make('formulaEditor')
            ->label(__('formula.editor.open'))
            ->icon(Heroicon::OutlinedArrowsPointingOut)
            ->visible(fn (): bool => ! $this->isDisabled() && $this->formulaContext !== null)
            ->modalHeading(fn (): string => __('formula.editor.heading', ['subject' => (string) $this->getContext()?->subject]))
            ->modalWidth(Width::SixExtraLarge)
            ->modalSubmitActionLabel(__('formula.editor.apply'))
            ->fillForm(fn (): array => ['formula' => (string) $this->getState()])
            ->schema(function (): array {
                $context = $this->getContext();

                if ($context === null) {
                    return [];
                }

                return [
                    Grid::make(['default' => 1, 'lg' => 5])->schema([
                        View::make('filament.forms.formula-editor-blocks')
                            ->viewData(['groups' => $context->blocks()])
                            ->columnSpan(['default' => 1, 'lg' => 2]),
                        Group::make([
                            ...$this->assistantLine($context),
                            Textarea::make('formula')
                                ->label(__('formula.editor.formula'))
                                ->rows(8)
                                ->autofocus()
                                ->live(debounce: 600)
                                ->extraInputAttributes(['data-formula-editor-input' => true, 'spellcheck' => 'false', 'style' => 'font-family: ui-monospace, monospace']),
                            View::make('filament.forms.formula-editor-check')
                                ->viewData(static fn (Get $get): array => [
                                    'check' => $context->check((string) $get('formula')),
                                    'sample' => $context->sample((string) $get('formula')),
                                ]),
                            ...$this->assistantNote($context),
                            View::make('filament.forms.formula-editor-explain')
                                ->viewData(['help' => $context->help, 'summary' => $context->helpSummary ?? __('tables.formula.help_toggle')]),
                        ])->columnSpan(['default' => 1, 'lg' => 3]),
                    ]),
                ];
            })
            ->action(function (array $data): void {
                $this->state((string) ($data['formula'] ?? ''));
                $this->callAfterStateUpdated();
            });
    }

    /** Steht die KI-Hilfe dieser Person an dieser Stelle zur Verfügung? */
    protected function assistantAvailable(FormulaContext $context): bool
    {
        $user = auth()->user();

        return $user instanceof User && app(FormulaAssistant::class)->availableFor($user, $context);
    }

    /**
     * Zeile „Beschreiben Sie, was die Formel tun soll“ mit Knopf; darunter Rückfrage oder Fehler der letzten Anfrage.
     * Die Eingabetaste löst den Knopf aus, nicht „Übernehmen“ des Dialogs.
     *
     * @return list<Component>
     */
    protected function assistantLine(FormulaContext $context): array
    {
        if (! $this->assistantAvailable($context)) {
            return [];
        }

        return [
            // Stand der KI-Hilfe im Dialog: Text und Art der letzten Antwort, die Formel, zu der sie gehört, und die davor.
            Hidden::make('ai_note'),
            Hidden::make('ai_kind'),
            Hidden::make('ai_formula'),
            Hidden::make('ai_previous'),
            Hidden::make('ai_undo'),
            TextInput::make('ai_prompt')
                ->label(__('formula.ai.prompt'))
                ->placeholder(__('formula.ai.placeholder'))
                ->maxLength(FormulaAssistant::MAX_PROMPT)
                ->extraInputAttributes([
                    'data-formula-ai-prompt' => true,
                    'x-on:keydown.enter.prevent.stop' => "\$el.closest('.fi-modal-window')?.querySelector('[data-formula-ai-suggest]')?.click()",
                ])
                ->suffixAction(
                    Action::make('formulaSuggest')
                        ->label(__('formula.ai.suggest'))
                        ->icon(Heroicon::OutlinedSparkles)
                        ->extraAttributes(['data-formula-ai-suggest' => true])
                        ->action(function (Get $get, Set $set) use ($context): void {
                            $current = (string) $get('formula');

                            $this->answer($set, $current, static fn (FormulaAssistant $assistant, User $user): FormulaSuggestion => $assistant->suggest($user, $context, (string) $get('ai_prompt'), $current));
                        }),
                ),
            View::make('filament.forms.formula-editor-ai')
                ->viewData(static fn (Get $get): array => [
                    'kind' => in_array($get('ai_kind'), [FormulaSuggestion::QUESTION, FormulaSuggestion::ERROR], true) ? (string) $get('ai_kind') : null,
                    'note' => (string) $get('ai_note'),
                ]),
        ];
    }

    /**
     * Unter Prüfung und Beispiel: der Satz in Worten zum Vorschlag bzw. die Erklärung, solange die Formel dieselbe ist;
     * dazu „Formel erklären“ und nach einem Vorschlag „Vorherige Formel“.
     *
     * @return list<Component>
     */
    protected function assistantNote(FormulaContext $context): array
    {
        if (! $this->assistantAvailable($context)) {
            return [];
        }

        $current = static fn (Get $get): bool => trim((string) $get('formula')) !== '' && trim((string) $get('formula')) === trim((string) $get('ai_formula'));

        return [
            View::make('filament.forms.formula-editor-ai')
                ->viewData(static fn (Get $get): array => [
                    'kind' => $current($get) && in_array($get('ai_kind'), [FormulaSuggestion::FORMULA, FormulaSuggestion::EXPLANATION], true) ? (string) $get('ai_kind') : null,
                    'note' => (string) $get('ai_note'),
                ]),
            Actions::make([
                Action::make('formulaExplain')
                    ->label(__('formula.ai.explain'))
                    ->icon(Heroicon::OutlinedSparkles)
                    ->link()
                    ->visible(static fn (Get $get): bool => trim((string) $get('formula')) !== '' && ! ($current($get) && $get('ai_kind') === FormulaSuggestion::EXPLANATION))
                    ->action(function (Get $get, Set $set) use ($context): void {
                        $formula = (string) $get('formula');

                        $this->answer($set, $formula, static fn (FormulaAssistant $assistant, User $user): FormulaSuggestion => $assistant->explain($user, $context, $formula));
                    }),
                Action::make('formulaRestore')
                    ->label(__('formula.ai.restore'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->link()
                    ->color('gray')
                    ->visible(static fn (Get $get): bool => (bool) $get('ai_undo') && $current($get))
                    ->action(function (Get $get, Set $set): void {
                        $set('formula', (string) $get('ai_previous'));
                        $set('ai_undo', false);
                        $set('ai_kind', null);
                        $set('ai_note', null);
                    }),
            ])->key('formulaAi'),
        ];
    }

    /**
     * Eine Anfrage an die KI-Hilfe ausführen und ihr Ergebnis in den Dialog setzen: Ein Vorschlag ersetzt die Formel
     * (die bisherige bleibt für „Vorherige Formel“), Rückfrage und Fehler lassen sie unverändert.
     *
     * @param  Closure(FormulaAssistant, User): FormulaSuggestion  $ask
     */
    protected function answer(Set $set, string $current, Closure $ask): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        try {
            $result = $ask(app(FormulaAssistant::class), $user);
        } catch (BusinessRuleException $e) {
            $result = new FormulaSuggestion(FormulaSuggestion::ERROR, $e->getMessage());
        }

        $set('ai_kind', $result->status);
        $set('ai_note', $result->text);

        if ($result->status === FormulaSuggestion::FORMULA) {
            $set('ai_previous', $current);
            $set('ai_undo', trim($current) !== '' && trim($current) !== $result->formula);
            $set('ai_formula', $result->formula);
            $set('formula', $result->formula);
            $set('ai_prompt', null);
        } elseif ($result->status === FormulaSuggestion::EXPLANATION) {
            $set('ai_formula', $current);
        }
    }
}
