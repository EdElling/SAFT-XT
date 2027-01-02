<?php

declare(strict_types=1);

namespace App\DynamicData\Ui;

use App\Apps\CurrentApp;
use App\DynamicData\Bulk\BulkCalc;
use App\DynamicData\Bulk\BulkChange;
use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\Bulk\BulkPreview;
use App\DynamicData\DataAccess;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Forms\Components\FormulaEditor;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\BulkChange as BulkChangeHead;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\BulkRecordsWork;
use App\Work\WorkService;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sammelaktionen der Datenansicht und der Detailtabellen (B-133, BULK_EDIT.md): „Ändern …“ (Sammeländerung als Arbeit
 * bulk_records), Löschen und Wiederherstellen der ausgewählten Datensätze. Ausgewählt heisst immer: geschnitten mit dem
 * aktuellen Filter (Filament bildet die Abfrage aus Auswahl und Filter).
 */
final class BulkRecordActions
{
    /** Zustand des Dialogs: changes.<feld>.on|op|<feld> */
    private const string STATE = 'changes';

    /**
     * Dialog „Ändern …“: je änderbarem Feld ein Häkchen, die Art (setzen/leeren) und das Eingabefeld des Feldtyps;
     * darunter die Vorschau. „N Datensätze ändern“ bzw. „Nur prüfen“ starten die Arbeit; kleine Mengen sind im Request
     * fertig, grössere leiten auf die Seite der Arbeit weiter.
     *
     * @param  list<string>  $locked  nicht änderbare Felder (Verknüpfung zur Haupttabelle in einer Detailtabelle)
     */
    public static function edit(CustomTable $table, array $locked = []): BulkAction
    {
        $ids = self::selectedIds($table);

        return BulkAction::make('bulkEdit')
            ->label(__('data.bulk.action'))
            ->icon('heroicon-o-pencil-square')
            ->visible(static fn (): bool => BulkChange::allowed($table) && BulkChange::editableFields($table, $locked) !== [])
            ->authorize(static fn (): bool => BulkChange::allowed($table))
            // Im Filter „nur gelöschte“ gibt es nichts zu ändern (wie Filaments Sammel-Löschen).
            ->hidden(static function (HasTable $livewire): bool {
                $trashed = $livewire->getTableFilterState(TrashedFilter::class) ?? [];

                return array_key_exists('value', $trashed) && ! $trashed['value'] && filled($trashed['value']);
            })
            ->modalHeading(__('data.bulk.heading'))
            ->modalDescription(static fn (BulkAction $action): string => trans_choice('data.bulk.selected', $count = count($ids($action)), ['count' => $count]))
            ->modalWidth('4xl')
            ->schema(static fn (BulkAction $action): array => [
                Section::make(__('data.bulk.fields'))
                    ->description(__('data.bulk.fields_help'))
                    ->schema(self::fieldRows($table, $locked, static fn (): array => $ids($action)))
                    ->compact(),
                View::make('filament.data.bulk-preview')
                    ->viewData(static fn (Get $get): array => self::previewData($table, $locked, (array) $get(self::STATE), $ids($action))),
            ])
            ->modalSubmitActionLabel(static fn (BulkAction $action): string => trans_choice('data.bulk.submit', $count = count($ids($action)), ['count' => $count]))
            ->extraModalFooterActions(static fn (BulkAction $action): array => [
                $action->makeModalSubmitAction('bulkCheck', ['dry_run' => true])->label(__('data.bulk.check'))->icon('heroicon-o-check-badge'),
            ])
            ->action(static function (array $data, array $arguments, BulkAction $action, mixed $livewire) use ($table, $locked, $ids): void {
                $dryRun = (bool) ($arguments['dry_run'] ?? false);
                $change = BulkChange::fromArray($table, self::changes($table, $locked, (array) ($data[self::STATE] ?? [])), $locked);
                $keys = $ids($action);

                try {
                    $change->validate();

                    if (BulkRecordsWork::max() > 0 && count($keys) > BulkRecordsWork::max()) {
                        throw new BusinessRuleException(__('data.bulk.errors.too_many', ['count' => count($keys), 'max' => BulkRecordsWork::max()]), 'bulk.too_many');
                    }
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    throw new Halt;
                }

                $user = auth()->user() instanceof User ? auth()->user() : null;
                $item = app(WorkService::class)->startAndAdvance(BulkRecordsWork::KEY, [
                    'table_id' => $table->id,
                    'changes' => $change->toArray(),
                    'locked' => $locked,
                    'record_ids' => $keys,
                    'dry_run' => $dryRun,
                ], $user, app(CurrentApp::class)->id($user));

                if ($item->isOpen()) {
                    $livewire->redirect(WorkItemResource::getUrl('view', ['record' => $item], panel: 'admin'));

                    return;
                }

                [$title, $body] = self::split((string) $item->message);
                $notification = Notification::make()->title($title)->body($body);

                if ($item->status !== WorkItem::DONE) {
                    $notification->danger()->persistent()->send();

                    // Dialog bleibt offen: Auswahl oder Werte anpassen.
                    throw new Halt;
                }

                // B-133 S3: „Rückgängig“ direkt aus der Meldung.
                if (! $dryRun && ($undo = BulkUndoActions::notificationAction(BulkChangeHead::query()->where('run', (string) ($item->result['run'] ?? ''))->first())) !== null) {
                    $notification->actions([$undo])->persistent();
                }

                $notification->success()->send();

                if ($dryRun) {
                    throw new Halt;
                }

                $livewire->dispatch(DynamicRecordActions::REFRESH_EVENT);
            })
            ->deselectRecordsAfterCompletion();
    }

    /** Löschen der ausgewählten Datensätze: gesperrte (Löschsperre) übersprungen und mit Grund gemeldet. */
    public static function delete(CustomTable $table): DeleteBulkAction
    {
        $head = null;

        return DeleteBulkAction::make()
            ->successNotification(static function (Notification $notification) use (&$head): Notification {
                $undo = BulkUndoActions::notificationAction($head);

                return $undo === null ? $notification : $notification->actions([$undo])->persistent();
            })
            ->visible(static fn (): bool => ! $table->isExternal() && DataAccess::current($table, 'delete'))
            ->authorize(static fn (): bool => DataAccess::current($table, 'delete'))
            ->before(static function (EloquentCollection|Collection $records): void {
                self::assertWithinLimit($records->count());
            })
            // Je Datensatz ein Schreibvorgang über den Writer (Löschsperre, Summen, Ereignisse, Transaktion), alle mit
            // derselben Kennung im Protokoll.
            ->using(static function (DeleteBulkAction $action, EloquentCollection|Collection $records) use ($table, &$head): void {
                $options = WriteOptions::bulk($run = BulkRecordsWork::RUN_PREFIX.Str::uuid());
                $done = [];

                foreach ($records as $record) {
                    /** @var DynamicRecord $record */
                    if ($record->trashed()) {
                        continue;
                    }

                    try {
                        app(RecordWriter::class)->delete($record, $options);
                        $done[] = $record->getKey();
                    } catch (BusinessRuleException $e) {
                        $action->reportBulkProcessingFailure('blocked', static fn (int $failureCount): string => trans_choice('data.bulk.delete_blocked', $failureCount, ['count' => $failureCount]));
                    } catch (\Throwable $e) {
                        report($e);
                        $action->reportBulkProcessingFailure();
                    }
                }

                // Kopf für „Letzte Sammeländerungen“ und „Rückgängig“ (S3).
                if ($done !== []) {
                    $head = BulkChangeHead::recordRun($run, $table, BulkChangeHead::DELETE, $done);
                }
            });
    }

    /** Wiederherstellen ausgewählter Datensätze aus dem Papierkorb (Filter „gelöschte“). */
    public static function restore(CustomTable $table): RestoreBulkAction
    {
        $head = null;

        return RestoreBulkAction::make()
            ->successNotification(static function (Notification $notification) use (&$head): Notification {
                $undo = BulkUndoActions::notificationAction($head);

                return $undo === null ? $notification : $notification->actions([$undo])->persistent();
            })
            ->visible(static fn (): bool => ! $table->isExternal() && DataAccess::current($table, 'delete'))
            ->authorize(static fn (): bool => DataAccess::current($table, 'delete'))
            ->before(static function (EloquentCollection|Collection $records): void {
                self::assertWithinLimit($records->count());
            })
            ->using(static function (RestoreBulkAction $action, EloquentCollection|Collection $records) use ($table, &$head): void {
                $options = WriteOptions::bulk($run = BulkRecordsWork::RUN_PREFIX.Str::uuid());
                $done = [];

                foreach ($records as $record) {
                    /** @var DynamicRecord $record */
                    if (! $record->trashed()) {
                        continue;
                    }

                    try {
                        app(RecordWriter::class)->restore($record, $options);
                        $done[] = $record->getKey();
                    } catch (BusinessRuleException $e) {
                        $action->reportBulkProcessingFailure('rejected', $e->getMessage());
                    } catch (\Throwable $e) {
                        report($e);
                        $action->reportBulkProcessingFailure();
                    }
                }

                if ($done !== []) {
                    $head = BulkChangeHead::recordRun($run, $table, BulkChangeHead::RESTORE, $done);
                }
            });
    }

    /**
     * Schlüssel der ausgewählten, nicht gelöschten Datensätze, geschnitten mit dem Filter; je Aktion einmal berechnet.
     *
     * @return \Closure(BulkAction): list<int|string>
     */
    private static function selectedIds(CustomTable $table): \Closure
    {
        $cache = new \WeakMap;

        return static function (BulkAction $action) use (&$cache): array {
            if (isset($cache[$action])) {
                return $cache[$action];
            }

            $query = $action->getSelectedRecordsQuery();
            $model = $query->getModel();

            if ($model instanceof DynamicRecord && $model->hasSoftDeleteColumn()) {
                $query->whereNull($model->qualifyColumn('deleted_at'));
            }

            return $cache[$action] = $query->reorder()->pluck($model->getQualifiedKeyName())->unique()->values()->all();
        };
    }

    /**
     * Je änderbarem Feld eine Zeile: Häkchen, Art und die Eingaben der Art (setzen: Eingabefeld des Feldtyps; rechnen:
     * Rechenart, Zahl bzw. Tage/Monate, Runden; ersetzen: Suchtext, Ersatz, zwei Häkchen; Formel: Formeltext).
     *
     * @param  list<string>  $locked
     * @param  \Closure(): list<int|string>  $selected  ausgewählte Datensätze (Beispiel im Formeleditor)
     * @return list<Group>
     */
    private static function fieldRows(CustomTable $table, array $locked, \Closure $selected): array
    {
        $builder = app(DynamicFormBuilder::class);
        $rows = [];

        foreach (BulkChange::editableFields($table, $locked) as $name => $field) {
            $ops = BulkChange::ops($field);
            $isOn = static fn (Get $get): bool => (bool) $get('on');
            $op = static fn (Get $get): string => (string) ($get('op') ?? $ops[0]);
            $shows = static fn (string $which): \Closure => static fn (Get $get): bool => $isOn($get) && $op($get) === $which;
            $text = in_array($field->type, [FieldType::String, FieldType::Url, FieldType::Text, FieldType::Integer, FieldType::Decimal], true);

            $rows[] = Group::make([
                Checkbox::make('on')->label($field->label)->live(),
                ToggleButtons::make('op')
                    ->hiddenLabel()
                    ->options(collect($ops)->mapWithKeys(static fn (string $o): array => [$o => __("data.bulk.ops.{$o}")])->all())
                    ->default($ops[0])
                    ->inline()
                    ->grouped()
                    ->live()
                    ->disabled(count($ops) === 1)
                    ->visible($isOn)
                    ->columnSpan(['default' => 1, 'md' => 2]),
                $builder->single($table, $field)
                    ->hiddenLabel()
                    // Vorschau: Auswahl, Datum, Ja/Nein sofort; Texteingaben beim Verlassen des Felds.
                    ->live(onBlur: $text)
                    ->visible($shows(BulkChange::SET))
                    ->columnSpanFull(),
                ...(BulkChange::canCalc($field) ? [self::calcInputs($field)->visible($shows(BulkChange::CALC))] : []),
                ...(BulkChange::canReplace($field) ? [self::replaceInputs()->visible($shows(BulkChange::REPLACE))] : []),
                ...(BulkChange::canFormula($field) ? [self::formulaInput($table, $field, $locked, $selected)->visible($shows(BulkChange::FORMULA))] : []),
            ])->statePath(self::STATE.'.'.$name)->columns(['default' => 1, 'md' => 3]);
        }

        return $rows;
    }

    /** Rechnen: Zahl + − × ÷ um % mit Runden; Datum ± Tage oder Monate. */
    private static function calcInputs(CustomField $field): Group
    {
        $date = BulkChange::isDate($field);
        $operators = $date ? BulkCalc::DATE_OPERATORS : BulkCalc::NUMBER_OPERATORS;
        $scale = BulkChange::scale($field);

        return Group::make([
            Select::make('operator')
                ->label(__('data.bulk.calc.operator'))
                ->options(collect($operators)->mapWithKeys(static fn (string $o): array => [$o => __("data.bulk.calc.operators.{$o}")])->all())
                ->default($operators[0])
                ->selectablePlaceholder(false)
                ->live(),
            TextInput::make('operand')
                ->label(static fn (Get $get): string => __($date ? 'data.bulk.calc.amount_'.(str_ends_with((string) $get('operator'), 'months') ? 'months' : 'days') : 'data.bulk.calc.operand'))
                ->suffix(static fn (Get $get): ?string => $get('operator') === 'percent' ? '%' : null)
                ->inputMode($date ? 'numeric' : 'decimal')
                ->live(onBlur: true),
            ...($date ? [] : [
                Select::make('round_direction')
                    ->label(__('data.bulk.calc.direction'))
                    ->options(collect(BulkCalc::ROUND_DIRECTIONS)->mapWithKeys(static fn (string $d): array => [$d => __("data.bulk.calc.directions.{$d}")])->all())
                    ->default(BulkCalc::ROUND_HALF)
                    ->selectablePlaceholder(false)
                    ->live(),
                Select::make('round_mode')
                    ->label(__('data.bulk.calc.round'))
                    ->options([
                        '' => trans_choice('data.bulk.calc.round_field', $scale, ['count' => $scale]),
                        BulkCalc::ROUND_DIGITS => __('data.bulk.calc.round_digits'),
                        BulkCalc::ROUND_MULTIPLE => __('data.bulk.calc.round_multiple'),
                    ])
                    ->default('')
                    ->selectablePlaceholder(false)
                    ->live(),
                TextInput::make('round_value')
                    ->label(static fn (Get $get): string => __($get('round_mode') === BulkCalc::ROUND_MULTIPLE ? 'data.bulk.calc.multiple' : 'data.bulk.calc.digits'))
                    ->placeholder(static fn (Get $get): string => $get('round_mode') === BulkCalc::ROUND_MULTIPLE ? '0.05' : (string) $scale)
                    ->helperText(static fn (Get $get): string => trans_choice($get('round_mode') === BulkCalc::ROUND_MULTIPLE ? 'data.bulk.calc.multiple_hint' : 'data.bulk.calc.digits_hint', $scale, ['max' => $scale]))
                    ->inputMode('decimal')
                    ->visible(static fn (Get $get): bool => filled($get('round_mode')))
                    ->live(onBlur: true),
            ]),
        ])->columns(['default' => 1, 'md' => $date ? 4 : 5])->columnSpanFull();
    }

    /** Ersetzen: Suchtext → Ersatz, „Gross-/Kleinschreibung beachten“, „nur ganzes Wort“, „Schreibweise übernehmen“. */
    private static function replaceInputs(): Group
    {
        return Group::make([
            TextInput::make('search')->label(__('data.bulk.replace.search'))->live(onBlur: true),
            TextInput::make('replace')->label(__('data.bulk.replace.replace'))->live(onBlur: true),
            Group::make([
                Checkbox::make('case')->label(__('data.bulk.replace.case'))->live(),
                Checkbox::make('word')->label(__('data.bulk.replace.word'))->live(),
                Checkbox::make('keep')->label(__('data.bulk.replace.keep'))->helperText(__('data.bulk.replace.keep_help'))->live(),
            ])->columnSpanFull()->columns(['default' => 1, 'md' => 3]),
        ])->columns(['default' => 1, 'md' => 2])->columnSpanFull();
    }

    /**
     * Formel im Formeleditor (B-209): geprüft beim Verlassen des Felds, Fehler mit Stelle darunter.
     *
     * @param  list<string>  $locked
     * @param  \Closure(): list<int|string>  $selected
     */
    private static function formulaInput(CustomTable $table, CustomField $field, array $locked, \Closure $selected): FormulaEditor
    {
        // Datumsfelder (B-167): Formel mit Ergebnis Datum, z. B. eine Frist um eine Woche verschieben.
        $date = BulkChange::isDate($field);

        return FormulaEditor::make('formula')
            ->label(__('data.bulk.formula.label'))
            ->placeholder($date ? 'add_days('.$field->name.', 7)' : $field->name.' * 1.05')
            ->helperText(static function (?string $state) use ($table, $field): string {
                if (blank($state)) {
                    return self::formulaHelp($table, $field);
                }

                try {
                    BulkFormula::compile($table, $state, target: $field);

                    return __('data.bulk.formula.ok');
                } catch (BusinessRuleException $e) {
                    return $e->getMessage();
                }
            })
            ->context(static fn (Get $get): FormulaContext => self::formulaContext($table, $field, $locked, $get, $selected))
            ->live(onBlur: true)
            ->columnSpanFull();
    }

    /** Hilfe unter einer leeren Formel: das Feld ist der bisherige Wert, Beispiel mit der ersten Verknüpfung (B-166 E2). */
    private static function formulaHelp(CustomTable $table, CustomField $field): string
    {
        $help = __(BulkChange::isDate($field) ? 'data.bulk.formula.help_date' : 'data.bulk.formula.help', ['field' => $field->name]);
        $relation = $table->fields->first(static fn (CustomField $f): bool => $f->type === FieldType::Relation && $f->is_active);

        return $relation === null ? $help : $help.' '.__('data.bulk.formula.help_master', ['relation' => $relation->name]);
    }

    /**
     * Formelkontext der Sammeländerung: alle Felder der Tabelle (das eigene ist der bisherige Wert), Felder des
     * Haupt-Datensatzes nur aus sichtbaren Tabellen und ohne Felder, die dieselbe Sammeländerung ändert (Nr. 45),
     * Kind-Tabellen; Prüfung wie beim Start und das Ergebnis für den ersten ausgewählten Datensatz.
     *
     * @param  list<string>  $locked
     * @param  \Closure(): list<int|string>  $selected
     */
    private static function formulaContext(CustomTable $table, CustomField $field, array $locked, Get $get, \Closure $selected): FormulaContext
    {
        $changing = array_values(array_filter(array_keys(BulkChange::editableFields($table, $locked)), static fn (string $name): bool => (bool) $get('../'.$name.'.on')));
        $visible = [];
        $masterAllowed = static function (CustomTable $master, CustomField $f) use ($table, $changing, &$visible): bool {
            $visible[$master->name] ??= DataAccess::current($master, 'view');

            return $visible[$master->name] && ! ($master->name === $table->name && in_array($f->name, $changing, true));
        };

        return new FormulaContext(
            FormulaContextKind::BulkChange,
            __('formula.editor.subject_bulk', ['field' => (string) $field->label]),
            FormulaContext::tableGroups($table, FormulaContextKind::BulkChange, '', masterAllowed: $masterAllowed),
            static function (string $formula) use ($table, $field, $changing): array {
                if (trim($formula) === '') {
                    return ['state' => 'info', 'message' => self::formulaHelp($table, $field)];
                }

                try {
                    $ast = BulkFormula::compile($table, $formula, target: $field, changing: $changing === [] ? null : $changing);

                    return ['state' => 'ok', 'message' => __('data.bulk.formula.ok')."\n".__('formula.editor.result', ['type' => __('tables.formula.types.'.FormulaAnalyzer::typeOf($ast))])];
                } catch (BusinessRuleException $e) {
                    return ['state' => 'error', 'message' => $e->getMessage()];
                }
            },
            appId: $table->app_id,
            sample: static fn (string $formula): ?string => self::formulaSample($table, $field, $locked, $formula, $selected()),
            help: __('tables.formula.help'),
        );
    }

    /**
     * Ergebnis der Formel für den ersten ausgewählten Datensatz (wie die erste Zeile der Vorschau), null bei einer
     * fehlerhaften Formel oder ohne Auswahl.
     *
     * @internal öffentlich nur für Tests
     *
     * @param  list<string>  $locked
     * @param  list<int|string>  $ids
     */
    public static function formulaSample(CustomTable $table, CustomField $field, array $locked, string $formula, array $ids): ?string
    {
        if ($ids === []) {
            return null;
        }

        sort($ids);
        $key = $ids[0];
        $change = BulkChange::fromArray($table, [$field->name => ['op' => BulkChange::FORMULA, 'formula' => $formula]], $locked);

        try {
            $change->validate();
        } catch (BusinessRuleException) {
            return null;
        }

        $preview = BulkPreview::for($change, [$key]);
        $example = $preview->examples[0] ?? null;

        return match (true) {
            $example === null && $preview->counts['skipped'] > 0 => __('formula.editor.sample_skipped', ['key' => $key]),
            $example === null => __('formula.editor.sample_unchanged', ['key' => $key]),
            isset($example['errors'][$field->name]) => __('formula.editor.sample_error', ['key' => $key, 'error' => $example['errors'][$field->name]]),
            default => __('formula.editor.sample', [
                'key' => $key,
                'before' => DynamicValueFormatter::display($field, $example['original']) ?? '—',
                'after' => DynamicValueFormatter::display($field, $example['record']) ?? '—',
            ]),
        };
    }

    /**
     * Aus dem Zustand des Dialogs die Änderungen im Format von BulkChange: nur angehakte Felder.
     *
     * @param  list<string>  $locked
     * @param  array<string, mixed>  $state
     * @return array<string, array<string, mixed>>
     */
    private static function changes(CustomTable $table, array $locked, array $state): array
    {
        $changes = [];

        foreach (BulkChange::editableFields($table, $locked) as $name => $field) {
            $row = (array) ($state[$name] ?? []);

            if (! ($row['on'] ?? false)) {
                continue;
            }

            $op = (string) ($row['op'] ?? BulkChange::ops($field)[0]);
            $changes[$name] = match ($op) {
                BulkChange::SET => ['op' => $op, 'value' => $row[$name] ?? null],
                BulkChange::CALC => ['op' => $op, 'operator' => $row['operator'] ?? (BulkChange::isDate($field) ? BulkCalc::DATE_OPERATORS[0] : BulkCalc::NUMBER_OPERATORS[0]),
                    'operand' => $row['operand'] ?? '', 'round_mode' => $row['round_mode'] ?? null, 'round_value' => $row['round_value'] ?? null, 'round_direction' => $row['round_direction'] ?? BulkCalc::ROUND_HALF],
                BulkChange::REPLACE => ['op' => $op, 'search' => $row['search'] ?? '', 'replace' => $row['replace'] ?? '', 'case' => (bool) ($row['case'] ?? false), 'word' => (bool) ($row['word'] ?? false), 'keep' => (bool) ($row['keep'] ?? false)],
                BulkChange::FORMULA => ['op' => $op, 'formula' => $row['formula'] ?? ''],
                default => ['op' => $op, 'value' => null],
            };
        }

        return $changes;
    }

    /**
     * Daten der Vorschau (resources/views/filament/data/bulk-preview.blade.php).
     *
     * @internal öffentlich nur für Tests
     *
     * @param  list<string>  $locked
     * @param  array<string, mixed>  $state
     * @param  list<int|string>  $ids
     * @return array<string, mixed>
     */
    public static function previewData(CustomTable $table, array $locked, array $state, array $ids): array
    {
        $changes = self::changes($table, $locked, $state);
        $max = BulkRecordsWork::max();
        $data = [
            'count' => count($ids),
            'tooMany' => $max > 0 && count($ids) > $max,
            'max' => $max,
            'background' => count($ids) > 2 * BulkRecordsWork::BLOCK,
            'columns' => [],
            'rows' => [],
            'hints' => [],
            'empty' => $changes === [],
            'invalid' => null,
            'counts' => ['changing' => 0, 'unchanged' => 0, 'skipped' => 0, 'failed' => 0],
            'partial' => false,
            'scan' => BulkPreview::SCAN,
        ];

        if ($changes === [] || $data['tooMany']) {
            return $data;
        }

        $change = BulkChange::fromArray($table, $changes, $locked);

        // Noch unvollständig (Zahl fehlt, Formel fehlerhaft): die Meldung statt der Beispiele.
        try {
            $change->validate();
        } catch (BusinessRuleException $e) {
            return [...$data, 'invalid' => $e->getMessage()];
        }

        $preview = BulkPreview::for($change, $ids);
        $fields = $table->fields->keyBy('name');
        $data['columns'] = array_map(static fn (string $name): string => (string) ($fields[$name]->label ?? $name), $change->fieldNames());
        $data['hints'] = $preview->hints;
        $data['counts'] = $preview->counts;
        $data['partial'] = $preview->partial;

        foreach ($preview->examples as $example) {
            $cells = [];

            foreach ($change->fieldNames() as $name) {
                /** @var CustomField $field */
                $field = $fields[$name];
                $cells[] = [
                    'before' => DynamicValueFormatter::display($field, $example['original']) ?? '—',
                    'after' => DynamicValueFormatter::display($field, $example['record']) ?? '—',
                    'error' => $example['errors'][$name] ?? null,
                ];
            }

            $data['rows'][] = ['key' => $example['record']->getKey(), 'cells' => $cells];
        }

        return $data;
    }

    private static function assertWithinLimit(int $count): void
    {
        if (BulkRecordsWork::max() > 0 && $count > BulkRecordsWork::max()) {
            Notification::make()->danger()->title(__('data.bulk.errors.too_many', ['count' => $count, 'max' => BulkRecordsWork::max()]))->send();

            throw new Halt;
        }
    }

    /** @return array{0: string, 1: string|null} erste Zeile als Titel, der Rest als Text */
    private static function split(string $message): array
    {
        $parts = explode("\n", $message, 2);

        return [$parts[0], isset($parts[1]) && trim($parts[1]) !== '' ? $parts[1] : null];
    }
}
