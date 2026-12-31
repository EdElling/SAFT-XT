<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\User;
use App\Processes\Rules\RuleButton;
use App\Processes\Rules\RuleRegistry;
use App\Processes\Rules\RuleSummary;
use App\Processes\SummaryText;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\HtmlString;

/**
 * Knöpfe der Regeln mit dem Ereignis `manual` in der Datenansicht und in Detailtabellen (B-142 P2.4, Nr. 82): je Regel,
 * die die Person ausführen darf, eine Aktion in der Zeile und eine Sammelaktion für die ausgewählten Datensätze. Vorher
 * fragt der SAFT-Dialog (Nr. 68) mit der Zusammenfassung der Regel und der Anzahl nach; danach meldet SAFT, für wie viele
 * Datensätze die Regel lief und wie viele übersprungen wurden. Nicht im Papierkorb.
 */
final class RuleButtonActions
{
    public const string ICON = 'heroicon-o-bolt';

    /** @return list<Action> */
    public static function record(CustomTable $table): array
    {
        if (! $table->hasSingleKey()) {
            return [];
        }

        return array_map(static fn (ProcessDefinition $rule): Action => Action::make('ruleButton'.$rule->id)
            ->label($rule->displayName())
            ->icon(self::ICON)
            ->hidden(static fn (DynamicRecord $record): bool => $record->hasSoftDeleteColumn() && $record->trashed())
            ->requiresConfirmation()
            ->modalIcon(self::ICON)
            ->modalHeading(self::question($rule, 1))
            ->modalDescription(static fn (): HtmlString => self::description($rule))
            ->action(static function (DynamicRecord $record, Action $action, mixed $livewire) use ($rule, $table): void {
                self::press($rule, $table, [$record->getKey()], $action);
                $livewire->dispatch(DynamicRecordActions::REFRESH_EVENT);
            }), self::rules($table));
    }

    /** @return list<BulkAction> */
    public static function bulk(CustomTable $table): array
    {
        if (! $table->hasSingleKey()) {
            return [];
        }

        return array_map(static fn (ProcessDefinition $rule): BulkAction => BulkAction::make('ruleBulk'.$rule->id)
            ->label($rule->displayName())
            ->icon(self::ICON)
            ->hidden(static function (HasTable $livewire): bool {
                $trashed = $livewire->getTableFilterState(TrashedFilter::class) ?? [];

                return filled($trashed['value'] ?? null);
            })
            ->requiresConfirmation()
            ->modalIcon(self::ICON)
            ->modalHeading(static fn (BulkAction $action): string => self::question($rule, count(self::keys($action))))
            ->modalDescription(static fn (): HtmlString => self::description($rule))
            ->deselectRecordsAfterCompletion()
            ->action(static function (BulkAction $action, mixed $livewire) use ($rule, $table): void {
                self::press($rule, $table, self::keys($action), $action);
                $livewire->dispatch(DynamicRecordActions::REFRESH_EVENT);
            }), self::rules($table));
    }

    /** @return list<ProcessDefinition> */
    private static function rules(CustomTable $table): array
    {
        $user = auth()->user();

        return RuleButton::available($table, $user instanceof User ? $user : null);
    }

    /**
     * @param  list<int|string>  $keys
     */
    private static function press(ProcessDefinition $rule, CustomTable $table, array $keys, Action $action): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        try {
            $counts = app(RuleButton::class)->press($rule, $table, $keys, $user);
        } catch (BusinessRuleException|AuthorizationException $e) {
            Notification::make()->danger()->title($rule->displayName())->body($e->getMessage())->persistent()->send();
            $action->halt();

            return;
        }

        // Für keinen Datensatz ausgeführt: keine Erfolgsmeldung, sondern der Grund (Abnahme B-142 P3.2).
        if ($counts['executed'] === 0) {
            Notification::make()->warning()
                ->title(__('rules.button.none', ['name' => $rule->displayName()]))
                ->body(implode('<br>', array_map('e', [
                    trans_choice('rules.button.none_body', $counts['skipped'], ['count' => $counts['skipped']]),
                    ...self::precondition($rule),
                ])))
                ->persistent()
                ->send();

            return;
        }

        Notification::make()->success()
            ->title(__('rules.button.done', ['name' => $rule->displayName()]))
            ->body(implode('<br>', array_map('e', [
                __('rules.button.result', $counts),
                ...($counts['skipped'] > 0 ? self::precondition($rule) : []),
            ])))
            ->send();
    }

    /**
     * Die Voraussetzung der Regel für die Meldung: ihre Beschreibung in Worten; nur ohne Beschreibung die Bedingung im
     * Wortlaut (Abnahme B-142 P3.2: beides zusammen ist doppelt).
     *
     * @return list<string>
     */
    private static function precondition(ProcessDefinition $rule): array
    {
        $description = trim((string) $rule->getTranslation('description', app()->getLocale()));
        $when = trim((string) ($rule->currentVersion()?->document()['trigger']['when'] ?? ''));

        if ($description !== '') {
            return [$description];
        }

        return $when === '' ? [] : [(string) __('rules.button.precondition', ['when' => $when])];
    }

    /** @return list<int|string> ausgewählte Datensätze ohne gelöschte */
    private static function keys(BulkAction $action): array
    {
        $query = $action->getSelectedRecordsQuery();
        $model = $query->getModel();

        if ($model instanceof DynamicRecord && $model->hasSoftDeleteColumn()) {
            $query->whereNull($model->qualifyColumn('deleted_at'));
        }

        return $query->reorder()->pluck($model->getQualifiedKeyName())->unique()->values()->all();
    }

    /** Ja/Nein-Frage mit Name der Regel und Anzahl (Nr. 68). */
    private static function question(ProcessDefinition $rule, int $count): string
    {
        return trans_choice('rules.button.confirm_heading', $count, ['name' => $rule->displayName(), 'count' => $count]);
    }

    /** Zusammenfassung der freigegebenen Fassung und Hinweis „alles oder nichts“. */
    private static function description(ProcessDefinition $rule): HtmlString
    {
        $document = collect(app(RuleRegistry::class)->buttons((int) $rule->custom_table_id))
            ->first(static fn (array $one): bool => $one['definition']->id === $rule->id)['document'] ?? [];
        $lines = array_map(static fn (array $line): string => str_repeat('&nbsp;&nbsp;&nbsp;', $line['depth']).e($line['depth'] > 0 ? SummaryText::inline($line) : $line['text']), app(RuleSummary::class)->lines($document));

        return new HtmlString(implode('<br>', [
            ...$lines,
            '',
            e(__('rules.button.confirm_note')),
        ]));
    }
}
