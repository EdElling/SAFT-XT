<?php

declare(strict_types=1);

namespace App\Filament\Forms\Components;

use App\DynamicData\Formula\FormulaContext;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Formeleingabe (B-209): in der Maske kompakt in Festbreitenschrift, mit „Editor“ ein Dialog mit Platz – links die
 * Bausteine des Formelkontexts mit Suche, rechts die Formel, darunter laufend die Prüfung, ein Beispiel und die
 * Erklärung des Bausteins unter der Maus. „Übernehmen“ schreibt die Formel zurück und löst die Hooks des Felds aus
 * (Prüfung, Anpassen der Ergebnisart).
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
}
