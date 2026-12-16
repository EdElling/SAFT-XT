<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProcessDefinitions\Actions;

use App\Commands\FieldRuleException;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessInstances\ProcessInstanceResource;
use App\Filament\Support\ParamInputs;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Startdialog eines Laufs (PROCESSES.md §8.5): ein Feld je Parameter der freigegebenen Version, vorbelegt mit den
 * Vorgaben (ProcessService::defaults()), Start über ProcessService::start(); danach die Instanzseite. Bezeichnung eines
 * Parameters aus `label` (Text oder {Sprache: Text}), sonst sein Name. Oben steht, was der Lauf tut: Beschreibung und
 * Zusammenfassung der freigegebenen Version (ProcessSummary). Ein Parameter „Datensatz“ ist eine Auswahl mit Suche aus
 * den Datensätzen seiner Tabelle, die die Person sieht (B-142 P1b.2).
 */
final class StartProcessAction
{
    public static function make(): Action
    {
        return Action::make('start')
            ->label(__('processes.ui.actions.start'))
            ->icon('heroicon-o-play')
            ->color('primary')
            // Ein Prozess für einen Datensatz (B-142 P3.2, Nr. 87) startet beim Speichern oder aus einer Regel, nie von Hand.
            ->visible(static fn (ProcessDefinition $record): bool => $record->is_active && $record->current_version !== null
                && ! $record->startsForRecord()
                && (auth()->user()?->can('start', $record) ?? false))
            // Eine offene Instanz sperrt den Start (§8.4): Knopf gesperrt, der Tooltip nennt sie, die Spalte „Letzte Instanz“
            // führt zu ihr (Abnahme v0.16.0, Befund B5). Gesperrt ist nur der Knopf: Startet jemand, während der Dialog offen
            // ist, meldet ProcessService::start() beim Absenden „läuft schon“ mit Link, statt dass Filament still schliesst.
            // Ein Prozess (B-142 P3.1) läuft mehrmals gleichzeitig: nie gesperrt.
            ->disabled(static fn (ProcessDefinition $record, Action $action): bool => ! $record->isProcess() && $action->getNestingIndex() === null && $record->openInstance() !== null)
            ->tooltip(static fn (ProcessDefinition $record): string => $record->isProcess() || ($open = $record->openInstance()) === null
                ? __('processes.ui.actions.start')
                : __('processes.ui.start.blocked', ['open' => $open->startedBy()]))
            ->modalHeading(static fn (ProcessDefinition $record): string => __($record->isProcess() ? 'processes.flow.start_heading' : 'processes.ui.start.heading', ['name' => $record->displayName()]))
            ->modalSubmitActionLabel(__('processes.ui.actions.start'))
            ->schema(static fn (ProcessDefinition $record): array => self::fields($record))
            ->fillForm(static fn (ProcessDefinition $record): array => app(ProcessService::class)->defaults(self::specs($record)))
            ->action(static function (array $data, ProcessDefinition $record, Action $action): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);

                try {
                    $instance = app(ProcessService::class)->start($record, $data, $user);
                } catch (FieldRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                    $action->halt();

                    return;
                } catch (BusinessRuleException|AuthorizationException $e) {
                    $open = $e instanceof BusinessRuleException && $e->errorCode === 'processes.already_running' ? $record->openInstance() : null;

                    Notification::make()->danger()->title($e->getMessage())->persistent()
                        ->actions($open !== null && $user->can('view', $open) ? [
                            Action::make('open_instance')->label(__('processes.ui.actions.open_instance'))
                                ->url(ProcessInstanceResource::getUrl('view', ['record' => $open])),
                        ] : [])
                        ->send();

                    return;
                }

                $action->redirect(ProcessInstanceResource::getUrl('view', ['record' => $instance]));
            });
    }

    /** @return list<array<string, mixed>> */
    private static function specs(ProcessDefinition $definition): array
    {
        return array_values(array_filter((array) ($definition->currentVersion()?->document()['params'] ?? []), 'is_array'));
    }

    /** @return list<Component|Field|Text> */
    private static function fields(ProcessDefinition $definition): array
    {
        $what = Section::make(__($definition->isProcess() ? 'processes.flow.start_what' : 'processes.ui.start.what'))->compact()->schema([
            View::make('filament.processes.summary')->viewData([
                'lines' => app(ProcessSummary::class)->lines(
                    $definition->currentVersion()?->document() ?? [],
                    $definition->getTranslation('description', app()->getLocale()) ?: null,
                    manualStart: false,
                ),
            ]),
        ]);
        $specs = self::specs($definition);

        if ($specs === []) {
            return [$what, Text::make(__($definition->isProcess() ? 'processes.flow.start_no_params' : 'processes.ui.start.no_params'))->color('gray')];
        }

        return [$what, ...ParamInputs::fields($specs, $definition->app_id)];
    }
}
