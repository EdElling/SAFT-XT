<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reports\Pages;

use App\Ai\AiConfig;
use App\Ai\FormAssistant\FormAssistantTurn;
use App\Apps\CurrentApp;
use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaContext;
use App\DynamicData\Formula\FormulaContextKind;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Schema\SystemFields;
use App\DynamicData\UserNames;
use App\Exceptions\BusinessRuleException;
use App\ExternalData\Snapshots\SnapshotService;
use App\Filament\Concerns\ChatsWithAssistant;
use App\Filament\Forms\Components\FormulaEditor;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\WorkItems\WorkItemResource;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\Report;
use App\Models\User;
use App\Models\WorkItem;
use App\Reports\Assistant\AssistantResult;
use App\Reports\Assistant\ReportAssistant;
use App\Reports\ChartData;
use App\Reports\DefinitionResolver;
use App\Reports\Editor\DesignerState;
use App\Reports\Editor\FieldCatalog;
use App\Reports\InvalidReportException;
use App\Reports\ReportDefinition;
use App\Reports\ReportDescriber;
use App\Reports\ReportExpression;
use App\Reports\ReportPresenter;
use App\Reports\ReportRunner;
use App\Support\Translations;
use App\Tasks\SnapshotSchedules;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * Editor einer Auswertung wie eine Pivot-Tabelle: links die Felder (auch aus übergeordneten Tabellen),
 * rechts die Bereiche Zeilen, Spalten, Werte und Filter, in der Mitte die Live-Vorschau. Felder lassen
 * sich ziehen oder über „＋“ zuordnen (Tastatur, Screenreader). Gespeichert wird die Definition.
 */
class ReportDesigner extends Page
{
    use ChatsWithAssistant;

    protected static string $resource = ReportResource::class;

    protected string $view = 'filament.reports.designer';

    public const array ZONES = ['rows', 'columns', 'values', 'filters'];

    public ?int $recordId = null;

    /** @var array<string, mixed> DesignerState als Array */
    public array $state = [];

    /** @var array<string, mixed>|null Name, Beschreibung, geteilt */
    public ?array $meta = [];

    public string $search = '';

    /** Grundtabelle, die nach dem Dialog „Datenstand erneuern?“ gesetzt wird */
    public ?int $pendingBase = null;

    /** Gewünschte Grundtabelle (0 = Auswahl aufheben), die nach „Aufbau leeren?“ gesetzt wird */
    public ?int $pendingChange = null;

    /** Zuletzt vom Assistenten gesetzter Name: Solange das Feld ihn noch zeigt, folgt der Name dem Assistenten. */
    public ?string $assistantTitle = null;

    public function mount(int|string|null $record = null): void
    {
        $user = $this->user();

        if ($record !== null) {
            $report = Report::query()->when($user !== null, fn ($q) => $q->visibleTo($user))->findOrFail($record);
            abort_unless($user?->can('update', $report) ?? false, 403);
            // Bearbeiten über einen Link: in die App der Auswertung wechseln (B-107).
            app(CurrentApp::class)->follow($user, $report->app_id);
            $this->recordId = $report->id;
            $this->state = DesignerState::fromDefinition($report->definitionObject())->toArray();
            $this->form->fill(['name' => $report->name, 'description' => $report->description, 'is_shared' => $report->is_shared]);
        } else {
            abort_unless($user?->can('create', Report::class) ?? false, 403);
            $this->state = (new DesignerState)->toArray();
            $this->form->fill(['is_shared' => false]);
        }

        $this->loadAssistant();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->recordId === null ? __('reports.ui.create_title') : (string) ($this->meta['name'] ?? __('reports.ui.model'));
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [ReportResource::getUrl('index') => ReportResource::getBreadcrumb(), '' => (string) $this->getTitle()];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('meta')
            ->components([
                Grid::make(['default' => 1, 'md' => 4])->schema([
                    TextInput::make('name')->label(__('reports.ui.name'))->required()->maxLength(255)->columnSpan(['md' => 2]),
                    Textarea::make('description')->label(__('reports.ui.description'))->rows(1)->maxLength(2000)->columnSpan(['md' => 1]),
                    Toggle::make('is_shared')->label(__('reports.ui.shared'))->helperText(__('reports.ui.shared_help'))->inline(false),
                ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->assistantToggleAction(),
            Action::make('cancel')
                ->label(__('filament-panels::resources/pages/edit-record.form.actions.cancel.label'))
                ->color('gray')
                ->url(fn (): string => $this->recordId === null ? ReportResource::getUrl('index') : ReportResource::getUrl('view', ['record' => $this->recordId])),
            Action::make('save')
                ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
                ->keyBindings(['mod+s'])
                ->action(fn () => $this->save()),
        ];
    }

    // --- Bereiche bearbeiten ------------------------------------------------------------

    /**
     * Grundtabelle wählen. Angebundene Tabellen (und die über Verknüpfungen erreichbaren) brauchen einen
     * Datenstand: fehlt er, wird er erzeugt; ist er älter als reports.snapshot_stale_hours, fragt ein Dialog.
     * Erzeugen darf jede Person mit Leserecht auf die Tabelle.
     */
    public function setBase(mixed $base): void
    {
        $this->changeBase(filled($base) ? (int) $base : null, confirmed: false, inAction: false);
    }

    /**
     * Ist schon eine Grundtabelle gewählt, sind nur die über Verknüpfungen erreichbaren wählbar; neu anfangen
     * geht über „Auswahl aufheben“. Hat die Auswertung schon Felder, wird vor dem Leeren gefragt.
     */
    private function changeBase(?int $id, bool $confirmed, bool $inAction): void
    {
        $current = $this->state['base'] ?? null;

        if ($id === $current) {
            return;
        }

        if ($id !== null && ! $this->selectable($id)) {
            return;
        }

        if (! $confirmed && $this->hasFields()) {
            $this->pendingChange = $id ?? 0;
            $this->openAction('confirmBaseChange', $inAction);

            return;
        }

        $table = $id === null ? null : CustomTable::query()->find($id);

        if ($table === null) {
            $this->applyBase(null);

            return;
        }

        if ($this->staleTables($table) !== []) {
            $this->pendingBase = $table->id;
            $this->openAction('refreshSnapshots', $inAction);

            return;
        }

        $this->useSnapshots($table, refreshStale: false);
    }

    /** Lesbar und – wenn schon eine Grundtabelle gewählt ist – mit ihr über Verknüpfungen verbunden. */
    private function selectable(int $id): bool
    {
        $current = $this->state['base'] ?? null;

        return array_key_exists($id, $this->catalog()->baseTables($this->user()))
            && ($current === null || in_array($id, $this->catalog()->reachableFrom((int) $current, $this->user()), true));
    }

    private function hasFields(): bool
    {
        return collect(self::ZONES)->contains(fn (string $zone): bool => ($this->state[$zone] ?? []) !== []);
    }

    /** Aus einem laufenden Dialog heraus den nächsten Dialog an dessen Stelle setzen. */
    private function openAction(string $name, bool $inAction): void
    {
        $inAction ? $this->replaceMountedAction($name) : $this->mountAction($name);
    }

    public function confirmBaseChangeAction(): Action
    {
        return Action::make('confirmBaseChange')
            ->requiresConfirmation()
            ->modalHeading(fn (): string => $this->pendingChange === 0 ? __('reports.ui.clear_base_heading') : __('reports.ui.change_base_heading'))
            ->modalDescription(__('reports.ui.change_base_description'))
            ->modalSubmitActionLabel(__('reports.ui.change_base_confirm'))
            ->color('warning')
            ->action(function (): void {
                $id = $this->pendingChange;
                $this->pendingChange = null;

                if ($id !== null) {
                    $this->changeBase($id === 0 ? null : $id, confirmed: true, inAction: true);
                }
            });
    }

    private function applyBase(?int $base): void
    {
        $this->state = (new DesignerState(base: $base))->toArray();
    }

    /** Fehlende Stände erzeugen (auf Wunsch auch veraltete erneuern), dann die Tabelle setzen. */
    private function useSnapshots(CustomTable $base, bool $refreshStale): void
    {
        $user = $this->user();
        $stale = array_map(fn (CustomTable $t): int => $t->id, $this->staleTables($base));
        $created = [];

        foreach ($this->catalog()->externalTablesFor($base, $user) as $table) {
            $missing = $this->catalog()->snapshotAt($table) === null;

            if (! $missing && ! ($refreshStale && in_array($table->id, $stale, true))) {
                continue;
            }

            // Als Arbeit (Fundament 2, F3b): kleine Tabellen sind nach der Mitarbeit im Request fertig; grosse laufen im
            // Hintergrund weiter – dann Hinweis mit Link statt Auswertung, die Tabelle lässt sich danach wählen.
            try {
                $item = app(SnapshotService::class)->start($table, $user);
            } catch (BusinessRuleException $e) {
                Notification::make()->danger()->persistent()
                    ->title(__('reports.ui.snapshot_failed', ['table' => $table->label]))
                    ->body($e->getMessage())
                    ->send();

                continue;
            }

            if ($item->status === WorkItem::DONE) {
                $created[] = (string) $table->label;
            } elseif ($item->isOpen()) {
                Notification::make()->info()->persistent()
                    ->title(__('reports.ui.snapshot_pending', ['table' => $table->label]))
                    ->actions([Action::make('open')->label(__('work.notifications.open'))->url(WorkItemResource::getUrl('view', ['record' => $item]))])
                    ->send();
            } else {
                Notification::make()->danger()->persistent()
                    ->title(__('reports.ui.snapshot_failed', ['table' => $table->label]))
                    ->body((string) $item->message)
                    ->send();
            }
        }

        $this->catalog()->forgetSnapshots();

        if ($created !== []) {
            Notification::make()->success()->title(__('reports.ui.snapshot_created', ['tables' => implode(', ', $created)]))->send();
        }

        // Ohne eigenen Stand ist die Tabelle nicht auswertbar; bei verknüpften fehlen nur deren Felder.
        if ($base->isExternal() && $this->catalog()->snapshotAt($base) === null) {
            return;
        }

        $this->applyBase($base->id);
    }

    /**
     * Angebundene Tabellen mit veraltetem Datenstand: älter als reports.snapshot_stale_hours, mit Zeitplan älter als
     * zwei Intervalle (der Zeitplan greift dann offenbar nicht).
     *
     * @return list<CustomTable>
     */
    private function staleTables(CustomTable $base): array
    {
        $schedules = app(SnapshotSchedules::class);

        return array_values(array_filter(
            $this->catalog()->externalTablesFor($base, $this->user()),
            fn (CustomTable $t): bool => $this->catalog()->snapshotAt($t)?->lt(now()->subHours($schedules->staleHours($t))) ?? false,
        ));
    }

    public function refreshSnapshotsAction(): Action
    {
        $base = fn (): ?CustomTable => $this->pendingBase === null ? null : CustomTable::query()->find($this->pendingBase);
        $finish = function (bool $refresh) use ($base): void {
            $table = $base();
            $this->pendingBase = null;

            if ($table !== null) {
                $this->useSnapshots($table, $refresh);
            }
        };

        return Action::make('refreshSnapshots')
            ->modalHeading(__('reports.ui.stale_heading'))
            ->modalDescription(function () use ($base): HtmlString {
                $table = $base();
                $scheduled = false;
                $items = $table === null ? [] : array_map(
                    function (CustomTable $t) use (&$scheduled): string {
                        $time = $this->catalog()->snapshotAt($t)?->timezone(config('app.timezone'))->format('d.m.Y H:i');
                        $task = app(SnapshotSchedules::class)->for($t)->first();
                        $scheduled = $scheduled || $task !== null;

                        return '<li>'.e($task === null
                            ? __('reports.ui.stale_item', ['table' => $t->label, 'time' => $time])
                            : __('reports.ui.stale_item_scheduled', ['table' => $t->label, 'time' => $time, 'schedule' => $task->schedule()->describe()])).'</li>';
                    },
                    $this->staleTables($table),
                );

                return new HtmlString(e($scheduled
                    ? __('reports.ui.stale_description_scheduled')
                    : __('reports.ui.stale_description', ['hours' => (int) config('reports.snapshot_stale_hours', 24)]))
                    .'<ul style="list-style: disc; padding-inline-start: 1.25rem; text-align: start">'.implode('', $items).'</ul>');
            })
            ->modalIcon('heroicon-o-arrow-path')
            ->modalSubmitActionLabel(__('reports.ui.refresh_snapshots'))
            ->extraModalFooterActions([
                Action::make('useExisting')
                    ->label(__('reports.ui.use_existing'))
                    ->color('gray')
                    ->cancelParentActions()
                    ->action(fn () => $finish(false)),
            ])
            ->action(fn () => $finish(true));
    }

    public function add(string $zone, string $ref, ?int $index = null): void
    {
        $field = $this->catalog()->field($this->state['base'] ?? null, $this->user(), $ref);

        if (! in_array($zone, self::ZONES, true) || $field === null) {
            return;
        }

        // Werte der Kind-Datensätze (B-239) nur als Spalte einer Liste.
        if (FieldCatalog::isChild($ref) && ($zone !== 'rows' || DesignerState::fromArray($this->state)->isGrouped())) {
            Notification::make()->title(__('reports.ui.child_only_list'))->warning()->send();

            return;
        }

        $item = match ($zone) {
            'values' => ['id' => DesignerState::newValueId(), 'agg' => $this->defaultAggregate($field), 'ref' => $ref, 'label' => null],
            'filters' => ['ref' => $ref, 'op' => $this->defaultOperator($field), 'value' => null, 'value_to' => null, 'values' => []],
            default => ['ref' => $ref, 'bucket' => null, 'label' => null],
        };

        if ($zone === 'columns') {
            $this->state['columns'] = [$item];
        } else {
            $list = $this->state[$zone];
            array_splice($list, $index === null ? count($list) : max(0, min($index, count($list))), 0, [$item]);
            $this->state[$zone] = $list;
        }

        $this->afterChange();

        // Ein Filter ohne Wert filtert nicht: gleich nach dem Wert fragen.
        if ($zone === 'filters' && ! in_array($item['op'], ['is_true', 'is_me', 'is_empty', 'not_empty', 'this_year'], true)) {
            $this->mountAction('filter', ['index' => $index ?? count($this->state['filters']) - 1]);
        }
    }

    /** Wert „Anzahl Datensätze“ (ohne Feld). */
    public function addCount(): void
    {
        $this->state['values'][] = ['id' => DesignerState::newValueId(), 'agg' => 'count', 'ref' => null, 'label' => null];
        $this->afterChange();
    }

    public function remove(string $zone, int $index): void
    {
        if (in_array($zone, self::ZONES, true) && isset($this->state[$zone][$index])) {
            array_splice($this->state[$zone], $index, 1);
            $this->state[$zone] = array_values($this->state[$zone]);
            $this->state['sort'] = [];
            $this->afterChange();
        }
    }

    public function move(string $zone, int $from, int $to): void
    {
        $this->moveBetween($zone, $from, $zone, $to);
    }

    /** Ziehen zwischen Bereichen: ein Feld behält Referenz und Bezeichnung. */
    public function moveBetween(string $fromZone, int $from, string $toZone, int $to): void
    {
        if (! in_array($fromZone, self::ZONES, true) || ! in_array($toZone, self::ZONES, true) || ! isset($this->state[$fromZone][$from])) {
            return;
        }

        $item = $this->state[$fromZone][$from];

        // Werte der Kind-Datensätze (B-239) bleiben in der Liste.
        if ($fromZone !== $toZone && FieldCatalog::isChild($item['ref'] ?? null)) {
            Notification::make()->title(__('reports.ui.child_only_list'))->warning()->send();

            return;
        }

        array_splice($this->state[$fromZone], $from, 1);
        $this->state[$fromZone] = array_values($this->state[$fromZone]);

        if ($fromZone === $toZone) {
            array_splice($this->state[$toZone], max(0, min($to, count($this->state[$toZone]))), 0, [$item]);
            $this->state['sort'] = [];
            $this->afterChange();

            return;
        }

        if (($item['ref'] ?? null) === null) {
            $this->afterChange();

            return;
        }

        $this->add($toZone, (string) $item['ref'], $to);
    }

    public function setBucket(string $zone, int $index, ?string $bucket): void
    {
        if (in_array($zone, ['rows', 'columns'], true) && isset($this->state[$zone][$index])) {
            $this->state[$zone][$index]['bucket'] = in_array($bucket, ReportDefinition::BUCKETS, true) ? $bucket : null;
            $this->afterChange();
        }
    }

    public function setAggregate(int $index, string $agg): void
    {
        $allowed = match (true) {
            ($this->state['values'][$index]['agg'] ?? null) === ReportDefinition::CALC => [],
            is_array($this->state['values'][$index]['expr'] ?? null) => ['sum', 'avg', 'min', 'max'],
            default => ReportDefinition::AGGREGATES,
        };

        if (isset($this->state['values'][$index]) && in_array($agg, $allowed, true)) {
            $this->state['values'][$index]['agg'] = $agg;
            $this->afterChange();
        }
    }

    public function setVisual(string $visual): void
    {
        $this->state['visual'] = $visual;

        if ($visual === 'gantt') {
            $this->prefillGantt();
        }

        $this->afterChange();
    }

    /** Zeitstrahl (B-244): Feld für Beginn, Ende, Marke oder Farbe (leer = keines). */
    public function setGanttField(string $role, ?string $ref): void
    {
        if (! in_array($role, ReportDefinition::GANTT_ROLES, true)) {
            return;
        }

        $gantt = DesignerState::ganttState($this->state['gantt'] ?? []);
        $gantt[$role] = filled($ref) ? $ref : null;

        if ($role === 'color') {
            $gantt['colors'] = [];
        }

        $this->state['gantt'] = $gantt;
    }

    /** Zeitstrahl: Farbe aus der Palette für einen Wert des Farbfelds. */
    public function setGanttColor(string $value, string $color): void
    {
        if (in_array($color, ChartData::PALETTE, true)) {
            $gantt = DesignerState::ganttState($this->state['gantt'] ?? []);
            $gantt['colors'][$value] = $color;
            $this->state['gantt'] = $gantt;
        }
    }

    /** Zeitstrahl: Spalte der Liste für die Dashboard-Karte ein- oder ausschliessen (in der Reihenfolge der Liste). */
    public function toggleGanttCompact(string $ref): void
    {
        $gantt = DesignerState::ganttState($this->state['gantt'] ?? []);
        $refs = array_values(array_filter(array_map(static fn (array $row): ?string => is_string($row['ref'] ?? null) ? $row['ref'] : null, (array) ($this->state['rows'] ?? []))));

        if (! in_array($ref, $refs, true)) {
            return;
        }

        $chosen = in_array($ref, $gantt['compact'], true) ? array_diff($gantt['compact'], [$ref]) : [...$gantt['compact'], $ref];
        $gantt['compact'] = array_values(array_intersect($refs, $chosen));
        $this->state['gantt'] = $gantt;
    }

    /** Zeitstrahl: Vorgabe des Rasters; die Vorschau folgt ihr. */
    public function setGanttScale(string $scale): void
    {
        if (in_array($scale, ReportDefinition::GANTT_SCALES, true)) {
            $gantt = DesignerState::ganttState($this->state['gantt'] ?? []);
            $gantt['scale'] = $scale;
            $this->state['gantt'] = $gantt;
        }
    }

    /** Beginn und Ende mit den ersten zwei Datumsfeldern der Liste vorbelegen, wenn sie noch fehlen. */
    private function prefillGantt(): void
    {
        $gantt = DesignerState::ganttState($this->state['gantt'] ?? []);
        $kinds = $this->ganttFieldOptions();
        $dates = array_values(array_filter(
            array_map(static fn (array $row): ?string => is_string($row['ref'] ?? null) && blank($row['bucket'] ?? null) ? $row['ref'] : null, (array) ($this->state['rows'] ?? [])),
            static fn (?string $ref): bool => $ref !== null && isset($kinds['date'][$ref]),
        ));

        $gantt['start'] ??= $dates[0] ?? null;
        $gantt['end'] ??= array_values(array_diff($dates, [$gantt['start']]))[0] ?? null;
        $this->state['gantt'] = $gantt;
    }

    /**
     * Felder, die zum Zeitstrahl passen: Datumsfelder (Beginn, Ende, Marke) und Farbfelder (Auswahl, Zahl, ja/nein, Text).
     *
     * @return array{date: array<string, string>, color: array<string, string>}
     */
    public function ganttFieldOptions(): array
    {
        $options = ['date' => [], 'color' => []];

        foreach ($this->plainEntries() as $entry) {
            $kind = DefinitionResolver::kindOfField($entry['field']);

            if ($kind === 'date') {
                $options['date'][$entry['ref']] = $entry['label'];
            } elseif (in_array($kind, ['text', 'number', 'boolean'], true)) {
                $options['color'][$entry['ref']] = $entry['label'];
            }
        }

        return $options;
    }

    /**
     * Klick auf einen Spaltenkopf der Vorschau: aufsteigend, absteigend, keine. Ohne $add ersetzt eine neue Spalte
     * die bisherige Sortierung; mit $add (Umschalt+Klick) kommt sie als weitere Stufe dazu (B-185).
     */
    public function sortBy(string $token, bool $add = false): void
    {
        $levels = $this->sortLevels();
        $index = array_search($token, array_column($levels, 'token'), true);

        if ($index === false) {
            $levels = [...($add ? $levels : []), ['token' => $token, 'dir' => 'asc']];
        } elseif ($levels[$index]['dir'] === 'asc') {
            $levels[$index]['dir'] = 'desc';
        } else {
            array_splice($levels, $index, 1);
        }

        $this->state['sort'] = DesignerState::sortLevels($levels);
    }

    /** Bereich „Sortierung“: eine Spalte als weitere Stufe anfügen. */
    public function addSort(string $token): void
    {
        $this->state['sort'] = DesignerState::sortLevels([...$this->sortLevels(), ['token' => $token, 'dir' => 'asc']]);
    }

    public function setSortDirection(int $index, string $dir): void
    {
        $levels = $this->sortLevels();

        if (isset($levels[$index])) {
            $levels[$index]['dir'] = $dir === 'desc' ? 'desc' : 'asc';
            $this->state['sort'] = $levels;
        }
    }

    public function removeSort(int $index): void
    {
        $levels = $this->sortLevels();
        array_splice($levels, $index, 1);
        $this->state['sort'] = $levels;
    }

    public function moveSort(int $from, int $to): void
    {
        $levels = $this->sortLevels();

        if (isset($levels[$from])) {
            $level = array_splice($levels, $from, 1);
            array_splice($levels, max(0, min($to, count($levels))), 0, $level);
            $this->state['sort'] = $levels;
        }
    }

    /** @return list<array{token: string, dir: string}> */
    private function sortLevels(): array
    {
        return DesignerState::sortLevels($this->state['sort'] ?? null, $this->state['sortDir'] ?? null);
    }

    public function updatedState(mixed $value, string $key): void
    {
        if ($key !== 'limit') {
            return;
        }

        $limit = (int) ($this->state['limit'] ?? 0);
        $this->state['limit'] = $limit > 0 ? min($limit, (int) config('reports.max_rows')) : null;
    }

    // --- Dialoge -------------------------------------------------------------------------

    public function filterAction(): Action
    {
        return Action::make('filter')
            ->modalHeading(fn (array $arguments): string => __('reports.ui.filter_heading', ['field' => $this->fieldLabel($this->state['filters'][$arguments['index']]['ref'] ?? '')]))
            ->modalWidth('lg')
            ->fillForm(fn (array $arguments): array => $this->state['filters'][$arguments['index']] ?? [])
            ->schema(function (array $arguments): array {
                $field = $this->catalog()->field($this->state['base'] ?? null, $this->user(), (string) ($this->state['filters'][$arguments['index']]['ref'] ?? ''));

                return $field === null ? [] : $this->filterComponents($field);
            })
            ->action(function (array $data, array $arguments): void {
                $index = (int) $arguments['index'];

                if (isset($this->state['filters'][$index])) {
                    $this->state['filters'][$index] = [...$this->state['filters'][$index], ...$data];
                    $this->afterChange();
                }
            });
    }

    public function labelAction(): Action
    {
        return Action::make('label')
            ->modalHeading(__('reports.ui.label'))
            ->modalWidth('md')
            ->fillForm(fn (array $arguments): array => ['label' => $this->state[$arguments['zone']][$arguments['index']]['label'] ?? null])
            ->schema([TextInput::make('label')->label(__('reports.ui.label'))->placeholder(__('reports.ui.label_placeholder'))->maxLength(100)])
            ->action(function (array $data, array $arguments): void {
                if (in_array($arguments['zone'], ['rows', 'values'], true) && isset($this->state[$arguments['zone']][$arguments['index']])) {
                    $this->state[$arguments['zone']][$arguments['index']]['label'] = filled($data['label']) ? $data['label'] : null;
                    $this->afterChange();
                }
            });
    }

    /**
     * Berechneter Wert (zone values) bzw. berechnete Listenspalte (zone rows): Formel mit Feldern in eckigen
     * Klammern; ein Klick in der Feldliste fügt ein Feld an der Schreibmarke ein.
     */
    public function formulaAction(): Action
    {
        return Action::make('formula')
            ->modalHeading(fn (array $arguments): string => __(($arguments['zone'] ?? '') === 'values' ? 'reports.ui.formula.value' : 'reports.ui.formula.column'))
            ->modalWidth('3xl')
            ->fillForm(function (array $arguments): array {
                $item = isset($arguments['index']) ? ($this->state[$arguments['zone']][$arguments['index']] ?? []) : [];

                $formula = is_array($item['expr'] ?? null) ? ReportExpression::text($item['expr'], fn (string $ref): string => $this->fieldLabel($ref)) : '';
                // Ergebnis Datum (B-167): der Filterwert steht in den Datumsfeldern des Dialogs.
                $dated = $this->formulaIsDate($formula) && in_array($item['filter']['op'] ?? null, self::DATE_VALUE_OPERATORS, true);

                return [
                    'formula' => $formula,
                    'agg' => $item['agg'] ?? 'sum',
                    'label' => $item['label'] ?? null,
                    'scale' => $item['scale'] ?? 2,
                    'filter_op' => $item['filter']['op'] ?? null,
                    'filter_value' => $dated ? null : ($item['filter']['value'] ?? null),
                    'filter_value_to' => $dated ? null : ($item['filter']['value_to'] ?? null),
                    'filter_date' => $dated ? ($item['filter']['value'] ?? null) : null,
                    'filter_date_to' => $dated ? ($item['filter']['value_to'] ?? null) : null,
                ];
            })
            ->schema(fn (array $arguments): array => [
                FormulaEditor::make('formula')
                    ->label(__('reports.ui.formula.formula'))
                    ->placeholder('[Menge] × [Artikel › Preis]')
                    ->required()
                    ->live(debounce: 600)
                    // Nach jeder Änderung neu prüfen: alter Fehler weg, neuer Fehler sofort sichtbar.
                    ->afterStateUpdated(function (Textarea $component): void {
                        $this->resetErrorBag($component->getStatePath());
                        $this->validateOnly($component->getStatePath());
                    })
                    ->helperText(__('reports.ui.formula.help'))
                    ->hint(fn (?string $state): ?string => blank($state) ? null : ($this->formulaProblems((string) $state)[0] ?? __('reports.ui.formula.ok')))
                    ->hintColor(fn (?string $state): string => blank($state) || $this->formulaProblems((string) $state) === [] ? 'success' : 'danger')
                    ->context(fn (): FormulaContext => $this->formulaContext(($arguments['zone'] ?? '') === 'values' ? 'reports.ui.formula.value' : 'reports.ui.formula.column'))
                    ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        foreach ($this->formulaProblems((string) $value) as $message) {
                            $fail($message);
                        }
                    }]),
                Grid::make(3)->schema([
                    Select::make('agg')
                        ->label(__('reports.ui.aggregate'))
                        ->options(collect(['sum', 'avg', 'min', 'max'])->mapWithKeys(fn (string $a): array => [$a => __('reports.aggregates.'.$a)])->all())
                        ->selectablePlaceholder(false)
                        ->required()
                        ->visible(($arguments['zone'] ?? '') === 'values'),
                    TextInput::make('label')
                        ->label(__('reports.ui.label'))
                        ->placeholder(__('reports.ui.formula.label_placeholder'))
                        ->maxLength(100),
                    TextInput::make('scale')
                        ->label(__('reports.ui.formula.scale'))
                        ->integer()
                        ->minValue(0)
                        ->maxValue(ReportExpression::MAX_SCALE)
                        ->required(),
                ]),
                // Filter auf die berechnete Spalte einer Liste (B-184), z. B. überfällig: days_between([Termin]; today()) > 0;
                // mit Ergebnis Datum (B-167) wie bei einem Datumsfeld, z. B. add_days([Rechnungsdatum]; 30) vor heute.
                Grid::make(3)->schema([
                    Select::make('filter_op')
                        ->label(__('reports.ui.formula.filter'))
                        ->placeholder(__('reports.ui.formula.no_filter'))
                        ->options(fn (Get $get): array => collect($this->formulaIsDate((string) $get('formula')) ? [...DefinitionResolver::OPERATORS['date'], 'is_empty', 'not_empty'] : DefinitionResolver::EXPRESSION_OPERATORS)
                            ->mapWithKeys(fn (string $op): array => [$op => __('reports.operators.'.$op)])->all())
                        ->live(),
                    TextInput::make('filter_value')
                        ->label(fn (Get $get): string => in_array($get('filter_op'), DefinitionResolver::DAYS_OPERATORS, true) ? __('reports.ui.days') : __('reports.ui.value'))
                        ->numeric()
                        ->required()
                        ->visible(fn (Get $get): bool => $this->formulaIsDate((string) $get('formula'))
                            ? in_array($get('filter_op'), DefinitionResolver::DAYS_OPERATORS, true)
                            : filled($get('filter_op')) && ! in_array($get('filter_op'), ['is_empty', 'not_empty'], true)),
                    TextInput::make('filter_value_to')
                        ->label(__('reports.ui.value_to'))
                        ->numeric()
                        ->required()
                        ->visible(fn (Get $get): bool => $get('filter_op') === 'between' && ! $this->formulaIsDate((string) $get('formula'))),
                    DatePicker::make('filter_date')
                        ->label(__('reports.ui.value'))
                        ->required()
                        ->visible(fn (Get $get): bool => in_array($get('filter_op'), self::DATE_VALUE_OPERATORS, true) && $this->formulaIsDate((string) $get('formula'))),
                    DatePicker::make('filter_date_to')
                        ->label(__('reports.ui.value_to'))
                        ->required()
                        ->visible(fn (Get $get): bool => $get('filter_op') === 'between' && $this->formulaIsDate((string) $get('formula'))),
                ])->visible(fn (): bool => ($arguments['zone'] ?? '') === 'rows' && ! DesignerState::fromArray($this->state)->isGrouped()),
            ])
            ->action(function (array $data, array $arguments): void {
                $zone = in_array($arguments['zone'] ?? null, ['rows', 'values'], true) ? $arguments['zone'] : null;

                if ($zone === null) {
                    return;
                }

                $item = [
                    'ref' => null,
                    'expr' => $this->parseFormula((string) $data['formula']),
                    'label' => filled($data['label'] ?? null) ? trim((string) $data['label']) : null,
                    'scale' => max(0, min(ReportExpression::MAX_SCALE, (int) $data['scale'])),
                    ...($zone === 'values'
                        ? ['id' => $this->state['values'][$arguments['index'] ?? -1]['id'] ?? DesignerState::newValueId(), 'agg' => (string) $data['agg']]
                        : ['bucket' => null, 'filter' => filled($data['filter_op'] ?? null) ? [
                            'op' => (string) $data['filter_op'],
                            ...($this->formulaIsDate((string) $data['formula']) && in_array($data['filter_op'], self::DATE_VALUE_OPERATORS, true)
                                ? ['value' => $data['filter_date'] ?? null, 'value_to' => $data['filter_date_to'] ?? null]
                                : ['value' => $data['filter_value'] ?? null, 'value_to' => $data['filter_value_to'] ?? null]),
                        ] : null]),
                ];

                if (isset($arguments['index']) && isset($this->state[$zone][$arguments['index']])) {
                    $this->state[$zone][$arguments['index']] = $item;
                } else {
                    $this->state[$zone][] = $item;
                }

                $this->afterChange();
            });
    }

    /**
     * Kennzahl aus Werten: Formel über die übrigen Werte derselben Zeile, z. B. [Budget] ÷ [Anzahl]. Die Knöpfe fügen
     * die Bezeichnungen der Werte ein; gespeichert wird die Formel mit deren fester Kennung.
     */
    public function calcAction(): Action
    {
        return Action::make('calc')
            ->modalHeading(__('reports.ui.calc.title'))
            ->modalDescription(__('reports.ui.calc.description'))
            ->modalWidth('3xl')
            ->mountUsing(function (): void {
                $this->ensureValueIds();
            })
            ->fillForm(function (array $arguments): array {
                $item = isset($arguments['index']) ? ($this->state['values'][$arguments['index']] ?? []) : [];
                $labels = $this->valueLabels();

                return [
                    'formula' => is_array($item['calc'] ?? null) ? ReportExpression::text($item['calc'], fn (string $id): string => $labels[$id] ?? $id) : '',
                    'label' => $item['label'] ?? null,
                    'scale' => $item['scale'] ?? 2,
                ];
            })
            ->schema(fn (array $arguments): array => [
                FormulaEditor::make('formula')
                    ->label(__('reports.ui.formula.formula'))
                    ->placeholder(__('reports.ui.calc.placeholder'))
                    ->required()
                    ->live(debounce: 600)
                    // Nach jeder Änderung neu prüfen: alter Fehler weg, neuer Fehler sofort sichtbar.
                    ->afterStateUpdated(function (Textarea $component): void {
                        $this->resetErrorBag($component->getStatePath());
                        $this->validateOnly($component->getStatePath());
                    })
                    ->helperText(__('reports.ui.calc.help'))
                    ->hint(fn (?string $state): ?string => blank($state) ? null : ($this->calcProblems((string) $state, $arguments['index'] ?? null)[0] ?? __('reports.ui.formula.ok')))
                    ->hintColor(fn (?string $state): string => blank($state) || $this->calcProblems((string) $state, $arguments['index'] ?? null) === [] ? 'success' : 'danger')
                    ->context(fn (): FormulaContext => $this->calcContext($arguments['index'] ?? null))
                    ->rules([fn (): Closure => function (string $attribute, mixed $value, Closure $fail) use ($arguments): void {
                        foreach ($this->calcProblems((string) $value, $arguments['index'] ?? null) as $message) {
                            $fail($message);
                        }
                    }]),
                Grid::make(2)->schema([
                    TextInput::make('label')
                        ->label(__('reports.ui.label'))
                        ->placeholder(__('reports.ui.formula.label_placeholder'))
                        ->maxLength(100),
                    TextInput::make('scale')
                        ->label(__('reports.ui.formula.scale'))
                        ->integer()
                        ->minValue(0)
                        ->maxValue(ReportExpression::MAX_SCALE)
                        ->required(),
                ]),
            ])
            ->action(function (array $data, array $arguments): void {
                $index = $arguments['index'] ?? null;
                $item = [
                    'id' => $this->state['values'][$index ?? -1]['id'] ?? DesignerState::newValueId(),
                    'agg' => ReportDefinition::CALC,
                    'ref' => null,
                    'calc' => $this->parseCalc((string) $data['formula'], $index),
                    'label' => filled($data['label'] ?? null) ? trim((string) $data['label']) : null,
                    'scale' => max(0, min(ReportExpression::MAX_SCALE, (int) $data['scale'])),
                ];

                if ($index !== null && isset($this->state['values'][$index])) {
                    $this->state['values'][$index] = $item;
                } else {
                    $this->state['values'][] = $item;
                }

                $this->afterChange();
            });
    }

    /**
     * Formeleditor (B-209 E2) für einen berechneten Wert bzw. eine berechnete Spalte: Zahlen- und Datumsfelder als
     * [Bezeichnung], Rechenzeichen und Funktionen der Auswertungen; Prüfung wie beim Speichern.
     */
    private function formulaContext(string $subject): FormulaContext
    {
        $items = static fn (array $labels): array => array_map(static fn (string $label): array => ['label' => $label, 'insert' => '['.$label.']', 'title' => '['.$label.']'], $labels);

        return new FormulaContext(
            FormulaContextKind::Report,
            __($subject),
            [
                ['label' => __('reports.ui.formula.fields'), 'items' => $items($this->numericFieldLabels())],
                ['label' => __('reports.ui.formula.date_fields'), 'items' => $items($this->numericFieldLabels('date'))],
            ],
            fn (string $formula): array => $this->formulaCheck($this->formulaProblems($formula), $formula),
            help: __('reports.ui.formula.help'),
        );
    }

    /** Formeleditor für eine Kennzahl aus Werten: die übrigen Werte als [Bezeichnung], nur Rechenfunktionen. */
    private function calcContext(?int $index): FormulaContext
    {
        return new FormulaContext(
            FormulaContextKind::ReportCalc,
            __('reports.ui.calc.title'),
            [[
                'label' => __('reports.ui.calc.values'),
                'items' => array_values(array_map(static fn (string $label): array => ['label' => $label, 'insert' => '['.$label.']', 'title' => '['.$label.']'], $this->calcSources($index))),
            ]],
            fn (string $formula): array => $this->formulaCheck($this->calcProblems($formula, $index), $formula),
            help: __('reports.ui.calc.help'),
        );
    }

    /**
     * @param  list<string>  $problems
     * @return array{state: 'ok'|'error'|'info', message: string}
     */
    private function formulaCheck(array $problems, string $formula): array
    {
        return match (true) {
            blank($formula) => ['state' => 'info', 'message' => __('formula.editor.empty')],
            $problems !== [] => ['state' => 'error', 'message' => $problems[0]],
            default => ['state' => 'ok', 'message' => __('reports.ui.formula.ok')],
        };
    }

    /** Werte ohne feste Kennung (z. B. aus einem Vorschlag des Assistenten) bekommen eine. */
    private function ensureValueIds(): void
    {
        foreach ($this->state['values'] ?? [] as $i => $value) {
            if (! is_string($value['id'] ?? null)) {
                $this->state['values'][$i]['id'] = DesignerState::newValueId();
            }
        }
    }

    /** @return array<string, string> Kennung => Bezeichnung jedes Werts und jeder gruppierten Spalte („@<Feldreferenz>“) */
    public function valueLabels(): array
    {
        $labels = [];

        foreach ($this->state['rows'] ?? [] as $row) {
            if (filled($row['ref'] ?? null)) {
                $labels['@'.$row['ref']] ??= $row['label'] ?? $this->fieldLabel((string) $row['ref']);
            }
        }

        foreach ($this->state['values'] ?? [] as $value) {
            if (! is_string($value['id'] ?? null) || ($value['agg'] ?? null) === ReportDefinition::CALC) {
                continue;
            }

            $labels[$value['id']] = $value['label'] ?? match (true) {
                is_array($value['expr'] ?? null) => __('reports.measure_label', ['agg' => __('reports.aggregates.'.$value['agg']), 'field' => $this->formulaText($value['expr'])]),
                blank($value['ref'] ?? null) => __('reports.describe.records'),
                default => __('reports.measure_label', ['agg' => __('reports.aggregates.'.$value['agg']), 'field' => $this->fieldLabel((string) $value['ref'])]),
            };
        }

        foreach ($this->state['values'] ?? [] as $value) {
            if (is_string($value['id'] ?? null) && ($value['agg'] ?? null) === ReportDefinition::CALC) {
                $labels[$value['id']] = $value['label'] ?? ReportExpression::text((array) ($value['calc'] ?? []), fn (string $id): string => $labels[$id] ?? $id);
            }
        }

        // In Formeln stehen Bezeichnungen in eckigen Klammern; eigene Klammern würden sie zerlegen.
        return array_map(fn (string $label): string => str_replace(['[', ']'], ['(', ')'], $label), $labels);
    }

    /**
     * Worauf eine Kennzahl aus Werten verweisen darf: gruppierte Zahlenspalten ohne Stufe (je Zeile ein Wert) und die
     * übrigen gewöhnlichen Werte.
     *
     * @return array<string, string> Kennung => Bezeichnung
     */
    private function calcSources(?int $except): array
    {
        $sources = [];
        $kinds = $this->fieldKinds();

        foreach ($this->state['rows'] ?? [] as $row) {
            if (filled($row['ref'] ?? null) && blank($row['bucket'] ?? null) && ($kinds[$row['ref']] ?? null) === 'number') {
                $sources['@'.$row['ref']] = $this->valueLabels()['@'.$row['ref']];
            }
        }

        foreach ($this->state['values'] ?? [] as $i => $value) {
            if ($i !== $except && is_string($value['id'] ?? null) && ($value['agg'] ?? null) !== ReportDefinition::CALC) {
                $sources[$value['id']] = $this->valueLabels()[$value['id']];
            }
        }

        return $sources;
    }

    /** @return array<string, mixed> Formelbaum mit den Kennungen der Werte */
    private function parseCalc(string $text, ?int $except): array
    {
        return ReportExpression::parse($text, array_flip($this->calcSources($except)));
    }

    /** @return list<string> */
    private function calcProblems(string $text, ?int $except): array
    {
        if (blank($text)) {
            return [];
        }

        try {
            $tree = $this->parseCalc($text, $except);
        } catch (InvalidReportException $e) {
            return $e->errors;
        }

        $kinds = $this->fieldKinds();
        $numeric = array_map(fn (): bool => true, $this->calcSources($except));

        foreach ($this->state['values'] ?? [] as $value) {
            if (is_string($value['id'] ?? null)) {
                $numeric[$value['id']] = is_array($value['expr'] ?? null)
                    || in_array($value['agg'] ?? null, ['count', 'count_distinct', 'sum', 'avg'], true)
                    || ($kinds[$value['ref'] ?? ''] ?? null) === 'number';
            }
        }

        return ReportExpression::problems($tree, fn (string $id): ?bool => $numeric[$id] ?? null, fn (string $id): string => $this->valueLabels()[$id] ?? $id, as: ReportExpression::AS_NUMBER);
    }

    /** @return array<string, string> Feldreferenz => Art (number, text, date …) */
    private function fieldKinds(): array
    {
        return collect($this->catalog()->entries($this->state['base'] ?? null, $this->user()))
            ->mapWithKeys(fn (array $e): array => [$e['ref'] => DefinitionResolver::kindOfField($e['field'])])
            ->all();
    }

    /** @return array<string, mixed> Formelbaum mit Feldreferenzen */
    private function parseFormula(string $text): array
    {
        $keys = [];

        foreach ($this->plainEntries() as $entry) {
            $keys[$entry['label']] ??= $entry['ref'];
        }

        return ReportExpression::parse($text, $keys);
    }

    /** @return list<string> */
    private function formulaProblems(string $text): array
    {
        if (blank($text)) {
            return [];
        }

        try {
            $tree = $this->parseFormula($text);
        } catch (InvalidReportException $e) {
            return $e->errors;
        }

        $kinds = collect($this->plainEntries())
            ->mapWithKeys(fn (array $e): array => [$e['ref'] => DefinitionResolver::kindOfField($e['field'])]);

        return ReportExpression::problems(
            $tree,
            fn (string $ref): ?bool => $kinds->has($ref) ? $kinds[$ref] === 'number' : null,
            fn (string $ref): string => $this->fieldLabel($ref),
            $this->formulaDateTypes(),
        );
    }

    /** Filtervergleiche einer berechneten Spalte mit Ergebnis Datum, die ein Datum als Wert brauchen (B-167). */
    private const array DATE_VALUE_OPERATORS = ['eq', 'gt', 'gte', 'lt', 'lte', 'between'];

    /** Ergibt die Formel ein Datum (B-167)? Eine ungültige Formel zählt als Zahl. */
    private function formulaIsDate(string $text): bool
    {
        if (blank($text)) {
            return false;
        }

        try {
            return ReportExpression::type($this->parseFormula($text), $this->formulaDateTypes()) !== FormulaAnalyzer::NUMBER;
        } catch (InvalidReportException) {
            return false;
        }
    }

    /**
     * Feldreferenz → 'date', 'datetime' oder null (Datumsfelder in Formeln, B-167).
     *
     * @return Closure(string): (string|null)
     */
    private function formulaDateTypes(): Closure
    {
        $types = collect($this->catalog()->entries($this->state['base'] ?? null, $this->user()))
            ->mapWithKeys(fn (array $e): array => [$e['ref'] => match ($e['field']->valueType()) {
                FieldType::Date => 'date',
                FieldType::DateTime => 'datetime',
                default => null,
            }]);

        return static fn (string $ref): ?string => $types[$ref] ?? null;
    }

    /** @return list<string> Bezeichnungen der erreichbaren Zahlen- bzw. Datumsfelder (für die Feldliste im Formeldialog) */
    private function numericFieldLabels(string $kind = 'number'): array
    {
        return collect($this->plainEntries())
            ->filter(fn (array $e): bool => $e['field']->type !== FieldType::Relation && DefinitionResolver::kindOfField($e['field']) === $kind)
            ->map(fn (array $e): string => $e['label'])
            ->unique()
            ->values()
            ->all();
    }

    /** Bezeichnung einer berechneten Zeile bzw. eines berechneten Werts im Aufbau. */
    public function formulaText(array $expr): string
    {
        return ReportExpression::text($expr, fn (string $ref): string => $this->fieldLabel($ref));
    }

    // --- Speichern -----------------------------------------------------------------------

    public function save(): void
    {
        $meta = $this->form->getState();
        [$definition] = DesignerState::fromArray($this->state)->toDefinition();

        try {
            app(ReportRunner::class)->resolve($definition, $this->user());
        } catch (InvalidReportException $e) {
            Notification::make()
                ->title(__('reports.ui.invalid'))
                ->body('<ul style="list-style: disc; padding-inline-start: 1.25rem">'.collect($e->errors)->map(fn (string $m): string => '<li>'.e($m).'</li>')->implode('').'</ul>')
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $data = ['name' => $meta['name'], 'description' => $meta['description'] ?? null, 'is_shared' => (bool) ($meta['is_shared'] ?? false), 'definition' => $definition->toArray()];
        $report = $this->recordId === null
            ? Report::create([...$data, 'owner_id' => $this->user()?->id])
            : tap(Report::query()->findOrFail($this->recordId))->update($data);
        $this->attachAssistantSession($report->id);

        Notification::make()->title(__('filament-panels::resources/pages/edit-record.notifications.saved.title'))->success()->send();
        $this->redirect(ReportResource::getUrl('view', ['record' => $report]));
    }

    // --- KI-Assistent (Andockfenster, ChatsWithAssistant) ------------------------------

    protected function assistantName(): string
    {
        return 'reports';
    }

    protected function assistantSubject(): ?int
    {
        return $this->recordId;
    }

    protected function assistantAvailable(): bool
    {
        return ReportAssistant::availableFor($this->user());
    }

    /** Ein gültiger Vorschlag ersetzt den Aufbau im Editor (gespeichert wird erst mit „Speichern“). */
    protected function assistantTurn(User $user, string $prompt, array $history): FormAssistantTurn
    {
        $result = app(ReportAssistant::class)->propose($user, $prompt, $this->state, $history);

        if ($result->status === AssistantResult::ERROR) {
            return FormAssistantTurn::error((string) $result->message);
        }

        if ($result->status === AssistantResult::QUESTION) {
            return new FormAssistantTurn(FormAssistantTurn::QUESTION, (string) $result->message, $result->history, options: $result->options);
        }

        $this->state = DesignerState::fromArray($result->state ?? [])->toArray();
        $this->afterChange();

        // Der Name folgt dem Assistenten, solange niemand ihn von Hand eingetragen oder geändert hat.
        if (filled($result->title) && $this->nameFollowsAssistant()) {
            $this->meta['name'] = $result->title;
            $this->assistantTitle = $result->title;
        }

        return new FormAssistantTurn(FormAssistantTurn::PROPOSAL, __('assistant.applied'), $result->history, applied: true);
    }

    protected function assistantSnapshot(): array
    {
        return ['state' => $this->state, 'name' => $this->meta['name'] ?? null, 'title' => $this->assistantTitle];
    }

    protected function restoreAssistantSnapshot(array $snapshot): void
    {
        $this->state = (array) $snapshot['state'];
        $this->meta['name'] = $snapshot['name'];
        $this->assistantTitle = $snapshot['title'];
        $this->afterChange();
    }

    /** Neu beginnen: einen vom Assistenten gesetzten Namen leeren, der nächste Vorschlag setzt ihn neu. */
    protected function afterAssistantReset(): void
    {
        if ($this->assistantTitle !== null && ($this->meta['name'] ?? null) === $this->assistantTitle) {
            $this->meta['name'] = null;
        }

        $this->assistantTitle = null;
    }

    protected function assistantTexts(): array
    {
        $user = $this->user();

        return [
            'title' => __('assistant.title'),
            'intro' => __('assistant.chat.intro'),
            'placeholder' => __('assistant.placeholder'),
            'placeholder_followup' => __('assistant.placeholder_followup'),
            'privacy' => __($user !== null && ReportAssistant::concept($user) !== null ? 'assistant.privacy_concept' : 'assistant.privacy', ['provider' => app(AiConfig::class)->providerLabel()]),
            'remaining' => $user === null ? 0 : ReportAssistant::remainingToday($user),
        ];
    }

    private function nameFollowsAssistant(): bool
    {
        $name = $this->meta['name'] ?? null;

        return blank($name) || ($this->assistantTitle !== null && $name === $this->assistantTitle);
    }

    // --- Ansicht -------------------------------------------------------------------------

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $state = DesignerState::fromArray($this->state);
        [$definition, $tokens] = $state->toDefinition();
        $user = $this->user();
        $hasContent = $state->base !== null && ($state->rows !== [] || $state->values !== []);
        $view = $hasContent
            ? app(ReportPresenter::class)->present($definition, $user, (int) config('reports.preview_rows', 100))
            : ['result' => null, 'problems' => [], 'visual' => $state->visual, 'formatter' => null, 'chart' => null, 'gantt' => null, 'links' => []];

        // Personenspalten einer Liste sind nicht sortierbar (die Datenbank kennt nur die Benutzer-ID, B-183).
        $sortTokens = $state->isGrouped() ? $tokens : array_filter(
            $tokens,
            static fn (string $key): bool => ! in_array($definition->field($key)['system'] ?? null, SystemFields::PERSONS, true),
            ARRAY_FILTER_USE_KEY,
        );
        $describer = app(ReportDescriber::class);
        $report = $view['result']?->report;

        return [
            ...$view,
            'baseTables' => $this->catalog()->baseTableOptions($user),
            'reachable' => $state->base === null ? null : $this->catalog()->reachableFrom($state->base, $user),
            'catalog' => $this->catalogGroups(),
            'labels' => collect($this->catalog()->entries($state->base, $user))->mapWithKeys(fn (array $e): array => [$e['ref'] => $e['label']])->all(),
            'kinds' => collect($this->catalog()->entries($state->base, $user))->mapWithKeys(fn (array $e): array => [$e['ref'] => DefinitionResolver::kindOfField($e['field'])])->all(),
            'visuals' => collect(ReportDefinition::VISUALS)->mapWithKeys(fn (string $t): array => [$t => DefinitionResolver::visualReason($definition, $t)])->all(),
            'sentence' => $report !== null ? $describer->describe($report) : null,
            'sortTokens' => $sortTokens,
            'sortLevels' => $state->sort,
            // Bereich „Sortierung“ (B-185): Token => Bezeichnung der sortierbaren Spalten, in der Reihenfolge der Ausgabe.
            'sortOptions' => $report === null ? [] : collect($sortTokens)
                ->mapWithKeys(static fn (string $token, string $key): array => [$token => $describer->outputLabel($report, $key)])
                ->all(),
            'hasContent' => $hasContent,
            'grouped' => $state->isGrouped(),
            'assistant' => $this->assistantView(),
            // Zeitstrahl (B-244): Leiste über der Vorschau (Raster als Vorgabe); Zeilen und Balken der Vorschau ohne Links,
            // der Editor bliebe sonst ungespeichert zurück.
            'ganttState' => DesignerState::ganttState($this->state['gantt'] ?? []),
            'ganttFields' => $state->visual === 'gantt' ? $this->ganttFieldOptions() : ['date' => [], 'color' => []],
            'linkRows' => false,
        ];
    }

    /**
     * Felder gruppiert nach Pfad, gefiltert nach Suchtext.
     *
     * @return array<string, list<array{ref: string, label: string, name: string, kind: string, depth: int, child: bool}>>
     */
    private function catalogGroups(): array
    {
        $groups = [];
        $search = mb_strtolower(trim($this->search));

        foreach ($this->catalog()->entries($this->state['base'] ?? null, $this->user()) as $entry) {
            $name = (string) $entry['field']->label;

            if ($search !== '' && ! str_contains(mb_strtolower($entry['label']), $search)) {
                continue;
            }

            $groups[$entry['group']][] = [
                'ref' => $entry['ref'],
                'label' => $entry['label'],
                'name' => $name,
                'kind' => DefinitionResolver::kindOfField($entry['field']),
                'depth' => count($entry['path']),
                'child' => $entry['child'] !== null,
            ];
        }

        return $groups;
    }

    /** Darstellung zurücksetzen, wenn sie nach einer Änderung nicht mehr passt. */
    private function afterChange(): void
    {
        [$definition] = DesignerState::fromArray($this->state)->toDefinition();

        if (DefinitionResolver::visualReason($definition, (string) $this->state['visual']) !== null) {
            $this->state['visual'] = DefinitionResolver::visualReason($definition, 'bar') === null && ($this->state['visual'] ?? '') !== 'table' ? 'bar' : 'table';
        }
    }

    private function defaultAggregate(CustomField $field): string
    {
        return match (DefinitionResolver::kindOfField($field)) {
            'number' => 'sum',
            'relation', 'person' => 'count_distinct',
            default => 'count',
        };
    }

    private function defaultOperator(CustomField $field): string
    {
        return match (DefinitionResolver::kindOfField($field)) {
            'boolean' => 'is_true',
            'person' => 'is_me',
            'date' => 'this_year',
            'text' => $field->type === FieldType::Select ? 'eq' : 'contains',
            default => 'eq',
        };
    }

    /** @return list<Component|Field> */
    private function filterComponents(CustomField $field): array
    {
        $kind = DefinitionResolver::kindOfField($field);
        // Personen (angelegt/geändert von): Auswahl der Benutzer wie im Filter der Datenansicht.
        $options = $kind === 'person' ? app(UserNames::class)->all() : ($field->type === FieldType::Select
            ? collect((array) ($field->optionsArray()['options'] ?? []))->filter(fn ($o): bool => is_array($o) && isset($o['value']))
                ->mapWithKeys(fn (array $o): array => [(string) $o['value'] => Translations::pick($o['label'] ?? null, (string) $o['value'])])->all()
            : []);
        $needsValue = fn (Get $get): bool => in_array($get('op'), ['eq', 'neq', 'gt', 'gte', 'lt', 'lte', 'between', 'contains', 'starts_with'], true);
        $date = $kind === 'date';
        $select = $options !== [];

        return [
            Select::make('op')
                ->label(__('reports.ui.operator'))
                ->options(collect([...DefinitionResolver::OPERATORS[$kind], ...DefinitionResolver::ANY_OPERATORS])->mapWithKeys(fn (string $op): array => [$op => __('reports.operators.'.$op)])->all())
                ->selectablePlaceholder(false)
                ->required()
                ->live(),
            Select::make('value')->label(__('reports.ui.value'))->options($options)
                ->visible(fn (Get $get): bool => $select && in_array($get('op'), ['eq', 'neq'], true))->required(),
            DatePicker::make('value')->label(__('reports.ui.value'))
                ->visible(fn (Get $get): bool => $date && $needsValue($get))->required(),
            TextInput::make('value')
                ->label(fn (Get $get): string => in_array($get('op'), DefinitionResolver::DAYS_OPERATORS, true) ? __('reports.ui.days') : __('reports.ui.value'))
                ->numeric(fn (Get $get): bool => in_array($kind, ['number', 'relation'], true) || in_array($get('op'), DefinitionResolver::DAYS_OPERATORS, true))
                ->visible(fn (Get $get): bool => in_array($get('op'), DefinitionResolver::DAYS_OPERATORS, true) || ($needsValue($get) && ! $date && ! ($select && in_array($get('op'), ['eq', 'neq'], true))))
                ->required(),
            DatePicker::make('value_to')->label(__('reports.ui.value_to'))->visible(fn (Get $get): bool => $date && $get('op') === 'between')->required(),
            TextInput::make('value_to')->label(__('reports.ui.value_to'))->numeric()->visible(fn (Get $get): bool => ! $date && $get('op') === 'between')->required(),
            Select::make('values')->label(__('reports.ui.values'))->multiple()->options($options)->visible(fn (Get $get): bool => $select && $get('op') === 'in')->required(),
            TagsInput::make('values')->label(__('reports.ui.values'))->visible(fn (Get $get): bool => ! $select && $get('op') === 'in')->required(),
        ];
    }

    private function fieldLabel(string $ref): string
    {
        foreach ($this->catalog()->entries($this->state['base'] ?? null, $this->user()) as $entry) {
            if ($entry['ref'] === $ref) {
                return $entry['label'];
            }
        }

        return __('reports.ui.unknown_field');
    }

    /**
     * Felder ohne die aus Kind-Datensätzen (B-239): nur diese gehen in Formeln und den Zeitstrahl.
     *
     * @return list<array{ref: string, path: list<int>, field: CustomField, group: string, label: string, child: int|null}>
     */
    private function plainEntries(): array
    {
        return array_values(array_filter(
            $this->catalog()->entries($this->state['base'] ?? null, $this->user()),
            static fn (array $entry): bool => $entry['child'] === null,
        ));
    }

    private function catalog(): FieldCatalog
    {
        return once(fn (): FieldCatalog => app(FieldCatalog::class));
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
