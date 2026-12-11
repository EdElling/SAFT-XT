<?php

declare(strict_types=1);

namespace App\Filament\Resources\Rules\Actions;

use App\Ai\RecordChoices;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\RelationDisplay;
use App\DynamicData\Validation\RecordChecker;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\Rules\RuleFormat;
use App\Processes\Rules\RuleTrial;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * „Probelauf“ auf der Seite einer Regel (B-142 P2.2, RULES.md §10.1, ARCHITECTURE Nr. 79): Ereignis, ein Datensatz der
 * Grundtabelle, den die Person sieht, und bei „geändert“ Felder mit neuem Wert. Es gilt die Fassung im Editor, auch
 * ungespeichert; nichts wird gespeichert und nichts versandt (RuleTrial). Das Ergebnis steht als Liste in Worten in einer
 * Meldung, die stehen bleibt.
 */
final class RuleTrialAction
{
    public static function make(): Action
    {
        return Action::make('trial')
            ->label(__('rules.ui.trial.label'))
            ->icon('heroicon-o-beaker')
            ->color('gray')
            ->visible(static fn (ProcessDefinition $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->modalHeading(__('rules.ui.trial.heading'))
            ->modalDescription(__('rules.ui.trial.description'))
            ->modalSubmitActionLabel(__('rules.ui.trial.submit'))
            ->schema(static fn (mixed $livewire): array => self::schema(self::document($livewire)))
            ->action(static function (array $data, ProcessDefinition $record, Action $action, mixed $livewire): void {
                $user = auth()->user();
                abort_unless($user instanceof User, 403);
                $changes = [];

                foreach ((array) ($data['changes'] ?? []) as $row) {
                    if (is_string($row['field'] ?? null) && $row['field'] !== '') {
                        $value = $row['value'] ?? null;
                        $changes[$row['field']] = $value === '' ? null : $value;
                    }
                }

                try {
                    $lines = app(RuleTrial::class)->run($record, self::document($livewire), $user, (string) ($data['event'] ?? ''), $data['record'] ?? null, $changes);
                } catch (BusinessRuleException|AuthorizationException $e) {
                    Notification::make()->danger()->title($e->getMessage())->persistent()->send();
                    $action->halt();

                    return;
                }

                Notification::make()->info()->title(__('rules.ui.trial.result'))
                    ->body(view('filament.rules.trial', ['lines' => $lines])->render())
                    ->persistent()->send();
            });
    }

    /**
     * @param  array<string, mixed>  $document
     * @return list<mixed>
     */
    private static function schema(array $document): array
    {
        $table = app(CustomTableLookup::class)->byName((string) ($document['trigger']['table'] ?? ''));
        $events = array_values(array_intersect(RuleFormat::EVENTS, (array) ($document['trigger']['events'] ?? [])));

        if (! $table instanceof CustomTable || $events === []) {
            return [Select::make('event')->label(__('rules.ui.trial.event_label'))->options([])->helperText(__('rules.ui.trial.no_table'))->required()];
        }

        $table->loadMissing('fields');
        $options = ['table' => $table->name, 'display_fields' => RecordChoices::displayFields($table), 'separator' => ' '];
        // Lesestelle scope person (read-sites.json): Datensätze, die die Person sieht.
        $query = static fn () => DynamicRecord::forTable($table)->newQuery();
        $fields = collect(app(RecordChecker::class)->fields($table))->mapWithKeys(static fn (CustomField $f): array => [$f->name => $f->label])->all();

        return [
            Select::make('event')
                ->label(__('rules.ui.trial.event_label'))
                ->options(array_combine($events, array_map(static fn (string $event): string => __('rules.summary.events.'.$event), $events)))
                ->default($events[0])
                ->required()
                ->live(),
            Select::make('record')
                ->label(__('rules.ui.trial.record', ['table' => $table->label]))
                ->helperText(static fn (Get $get): string => __('rules.ui.trial.record_help.'.($get('event') ?? RuleFormat::UPDATED)))
                ->searchable()
                ->options(static fn (): array => RelationDisplay::options($query(), $options, 50))
                ->getSearchResultsUsing(static fn (string $search): array => RelationDisplay::options(RelationDisplay::search($query(), $options, $search), $options, 50))
                ->required(),
            Repeater::make('changes')
                ->label(__('rules.ui.trial.changes'))
                ->visible(static fn (Get $get): bool => $get('event') === RuleFormat::UPDATED)
                ->schema([
                    Select::make('field')->label(__('rules.ui.trial.field'))->options($fields)->required(),
                    TextInput::make('value')->label(__('rules.ui.trial.value')),
                ])
                ->columns(2)
                ->defaultItems(1)
                ->addActionLabel(__('rules.ui.trial.add_change')),
        ];
    }

    /** @return array<string, mixed> Fassung im Editor (ungespeichert), sonst leer */
    private static function document(mixed $livewire): array
    {
        $json = is_object($livewire) && property_exists($livewire, 'data') ? ($livewire->data['document'] ?? null) : null;

        return (array) (ProcessDefinitionForm::decode($json)['document'] ?? []);
    }
}
