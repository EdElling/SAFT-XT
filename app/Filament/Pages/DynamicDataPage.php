<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Apps\CurrentApp;
use App\DynamicData\Bulk\BulkChangeFilter;
use App\DynamicData\Cascade\CascadePath;
use App\DynamicData\Cascade\CascadeResolver;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataAccess;
use App\DynamicData\DataView;
use App\DynamicData\DetailRelations;
use App\DynamicData\DetailSource;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowAccess;
use App\DynamicData\Schema\FieldType;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\DynamicData\Selection\SelectionClass;
use App\DynamicData\Selection\SelectionFilter;
use App\DynamicData\Ui\BulkRecordActions;
use App\DynamicData\Ui\BulkUndoActions;
use App\DynamicData\Ui\DynamicRecordActions;
use App\DynamicData\Ui\DynamicTableBuilder;
use App\DynamicData\Ui\KeylessRow;
use App\DynamicData\Ui\ProcessStartActions;
use App\DynamicData\Ui\RecordEntries;
use App\DynamicData\Ui\RuleButtonActions;
use App\ExternalData\ExternalTableUnavailable;
use App\ExternalData\SchemaComparison;
use App\Filament\Concerns\HandlesStaleRecords;
use App\Filament\Concerns\PinsTableColumns;
use App\Filament\Concerns\RemembersTableColumns;
use App\Filament\Concerns\RemembersTableState;
use App\Livewire\DynamicDetailTable;
use App\Models\App;
use App\Models\AppTestData;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\User;
use App\Plugins\Api\DataAction;
use App\Plugins\PluginRegistry;
use App\Processes\ProcessHitsFilter;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Throwable;

/**
 * Datenpflege für Tabellen des Table-Designers mit Master-Detail-Kaskade:
 * /admin/data/{table}?view=<menü>&sel=<auswahlpfad>
 *
 * Klick auf eine Zeile wählt sie aus und blendet darunter ihre Details ein (Kurzanzeige
 * und konfigurierte Detailtabellen), bis zu CascadePath::MAX_LEVELS Ebenen. Alles ist
 * lesend; Bearbeiten, Verlauf und Löschen im Popup "Details".
 */
class DynamicDataPage extends Page implements HasTable
{
    use HandlesStaleRecords;
    use InteractsWithTable, PinsTableColumns, RemembersTableColumns {
        InteractsWithTable::resetTableColumnManager as private filamentResetTableColumnManager;
        PinsTableColumns::resetTableColumnManager insteadof InteractsWithTable;
        getTableRecordKey as private filamentTableRecordKey;
        resolveTableRecord as private filamentResolveTableRecord;
        removeTableFilters as private filamentRemoveTableFilters;
        removeTableFilter as private filamentRemoveTableFilter;
        RemembersTableColumns::loadTableColumnsFromSession insteadof InteractsWithTable;
        RemembersTableColumns::persistTableColumns insteadof InteractsWithTable;
    }
    use RemembersTableState;

    protected static ?string $slug = 'data/{table}';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public string $tableName = '';

    /**
     * Menüeintrag mit Spaltenauswahl und Formular (?view=<menu-id>); gilt nur, wenn die Person den Eintrag sieht
     * (DataView::resolve(), Nr. 103). Eine Ansicht, keine Berechtigung.
     */
    #[Url(as: 'view')]
    public ?int $viewId = null;

    /** Auswahlpfad der Kaskade (?sel=…), wird bei jeder Darstellung geprüft. */
    #[Url(as: 'sel')]
    public ?string $selection = null;

    /** Vorübergehende Ansicht der Datensätze einer Sammeländerung (?bulk=<Kopf>, B-170); geprüft beim Öffnen. */
    #[Url(as: 'bulk')]
    public ?int $bulkHead = null;

    /** Vorübergehende Ansicht einer Auswahl (?where=<Formel>, Sprunglink, ARCHITECTURE Nr. 52); geprüft beim Öffnen. */
    #[Url(as: 'where')]
    public ?string $where = null;

    /** Vorübergehende Ansicht der Treffer eines Laufs (?process=<uuid>, eingefrorene Trefferliste, Nr. 52); geprüft beim Öffnen. */
    #[Url(as: 'process')]
    public ?string $processInstance = null;

    /** Meldung, wenn die externe Datenbank einer angebundenen Tabelle nicht erreichbar ist. */
    #[Locked]
    public ?string $unavailable = null;

    private ?CustomTable $customTable = null;

    private ?DataView $dataView = null;

    /** Je Tabelle und Menüeintrag eigene Filter, Suche, Sortierung und Spaltenauswahl. */
    protected function rememberedTableIdentifier(): string
    {
        return 'data.'.$this->tableName.'.'.($this->viewId ?? 'default');
    }

    /** Routenname ohne Platzhalter: filament.admin.pages.data */
    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'data';
    }

    /**
     * @param  int|null  $bulk  Kopf einer Sammelaktion: öffnet die Liste als vorübergehende Ansicht mit ihren Datensätzen
     * @param  string|null  $where  Auswahl (Formel im Kontext „Auswahl“): öffnet die Liste als vorübergehende Ansicht mit
     *                              ihren Treffern (Sprunglink, Nr. 52)
     * @param  string|null  $process  Instanz eines Laufs (UUID): öffnet die Liste als vorübergehende Ansicht mit ihrer
     *                                eingefrorenen Trefferliste
     */
    public static function urlFor(string $table, int|string|null $record = null, ?int $viewId = null, ?int $bulk = null, ?string $where = null, ?string $process = null): string
    {
        $selection = $record === null ? null : CascadePath::formatKey($record);

        return static::getUrl(array_filter(['table' => $table, 'view' => $viewId, 'sel' => $selection, 'bulk' => $bulk, 'where' => $where, 'process' => $process], fn ($v) => $v !== null));
    }

    protected function rememberedTableUrl(): string
    {
        return static::urlFor($this->tableName, null, $this->viewId);
    }

    public function mount(string $table): void
    {
        $this->tableName = $table;
        $customTable = $this->customTable();

        abort_unless($customTable->is_active, 404);
        // App wird wiederhergestellt (B-141 W2): eigene Meldung statt „keine Berechtigung“.
        abort_if(App::isRestoringId($customTable->app_id), 423);
        abort_unless(DataAccess::current($customTable, 'view'), 403);
        // Link auf eine Tabelle einer anderen App: in diese App wechseln (B-107).
        app(CurrentApp::class)->follow(($user = auth()->user()) instanceof User ? $user : null, $customTable->app_id);
        $this->openTableView($customTable);

        if ($customTable->isExternal()) {
            $this->unavailable = $this->checkExternal($customTable);
        }

        // Datensatz über die Adresse (?sel=), der nicht vorhanden oder nicht sichtbar ist: 404, für beides gleich
        // (B-020 Z2b-d, ROW_ACCESS.md §6).
        abort_if($this->selection !== null && $this->unavailable === null && $this->resolvedPath()['missing'], 404);
    }

    /**
     * Gespeicherten Stand laden oder, mit ?bulk=<Kopf>, die Datensätze einer Sammelaktion als vorübergehende Ansicht
     * zeigen (B-170): nur dieser Filter, ohne Suche, nicht gespeichert. Ein unbekannter oder fremder Kopf wird gemeldet.
     */
    private function openTableView(CustomTable $customTable): void
    {
        if ($this->bulkHead === null) {
            $this->processInstance === null ? $this->openSelectionView($customTable) : $this->openProcessView($customTable);

            return;
        }

        $head = BulkChangeFilter::head($customTable, $this->bulkHead);

        if ($head === null) {
            $this->bulkHead = null;
            $this->restoreRememberedTableState();
            Notification::make()->warning()->title(__('data.bulk.view.missing'))->send();

            return;
        }

        $this->startTransientTableView(['filters' => BulkChangeFilter::state($head, $customTable)]);
    }

    /**
     * Mit ?where=<Formel> die Treffer einer Auswahl als vorübergehende Ansicht zeigen (Sprunglink, Nr. 52): nur dieser
     * Filter, nicht gespeichert. Eine ungültige Auswahl oder eine, die sich nicht ganz in der Datenbank filtern lässt,
     * wird gemeldet; dann gilt der gespeicherte Stand.
     */
    private function openSelectionView(CustomTable $customTable): void
    {
        if ($this->where === null || trim($this->where) === '') {
            $this->where = null;
            $this->restoreRememberedTableState();

            return;
        }

        try {
            $selection = app(SelectionAnalyzer::class)->analyze($customTable, $this->where);
        } catch (FormulaException $e) {
            $this->where = null;
            $this->restoreRememberedTableState();
            Notification::make()->warning()->title(__('data.selection.view.invalid'))->body($e->getMessage())->persistent()->send();

            return;
        }

        if ($selection->class() !== SelectionClass::Translatable) {
            $this->where = null;
            $this->restoreRememberedTableState();
            $note = $selection->notes[0] ?? ['term' => '', 'reason' => ''];
            Notification::make()->warning()->title(__('data.selection.view.not_translatable'))
                ->body(__('data.selection.view.not_translatable_body', $note))->persistent()->send();

            return;
        }

        $this->startTransientTableView(['filters' => SelectionFilter::state($selection->formula)]);
    }

    /**
     * Mit ?process=<uuid> die eingefrorene Trefferliste einer Instanz als vorübergehende Ansicht zeigen (Sprunglink für
     * gemischte und nur-PHP-Auswahlen, Nr. 52). Eine fremde, unbekannte oder nicht passende Instanz wird gemeldet.
     */
    private function openProcessView(CustomTable $customTable): void
    {
        $instance = ProcessHitsFilter::instance($customTable, (string) $this->processInstance);

        if ($instance === null) {
            $this->processInstance = null;
            $this->restoreRememberedTableState();
            Notification::make()->warning()->title(__('processes.ui.filter.missing'))->send();

            return;
        }

        $this->startTransientTableView(['filters' => ProcessHitsFilter::state($instance)]);
    }

    /** Das ✕ am Kärtchen der Sammeländerung oder der Auswahl beendet die vorübergehende Ansicht, statt den Filter nur zu leeren. */
    public function removeTableFilter(string $filterName, ?string $field = null, bool $isRemovingAllFilters = false): void
    {
        if ($this->transientTableView && in_array($filterName, [BulkChangeFilter::NAME, SelectionFilter::NAME, ProcessHitsFilter::NAME], true)) {
            $this->endTransientTableView();

            return;
        }

        $this->filamentRemoveTableFilter($filterName, $field, $isRemovingAllFilters);
    }

    /** „Alle Filter entfernen“ beendet eine vorübergehende Ansicht, statt ihren Filter nur zu leeren. */
    public function removeTableFilters(): void
    {
        if ($this->transientTableView) {
            $this->endTransientTableView();

            return;
        }

        $this->filamentRemoveTableFilters();
    }

    /** Verbindung einmal aufbauen: lieber eine klare Meldung als ein Fehler mitten in der Tabelle. */
    private function checkExternal(CustomTable $table): ?string
    {
        try {
            DynamicRecord::forTable($table)->getConnection()->getPdo();
            $difference = app(SchemaComparison::class)->compare($table);

            // Neue Spalten stören nicht; fehlende Spalten oder Tabellen würden die Abfrage scheitern lassen.
            return $difference->tableMissing || $difference->missing !== [] ? __('table_connector.schema.drift', ['table' => (string) $table->label]) : null;
        } catch (ExternalTableUnavailable $e) {
            return $e->getMessage();
        } catch (Throwable) {
            return __('table_connector.unreachable', ['connection' => (string) $table->databaseConnection?->name]);
        }
    }

    /** Auch bei jeder Livewire-Aktualisierung: entzogene Rechte/deaktivierte Tabelle greifen sofort. */
    public function hydrate(): void
    {
        $customTable = $this->customTable();

        abort_if(App::isRestoringId($customTable->app_id), 423);
        abort_unless($customTable->is_active && DataAccess::current($customTable, 'view'), 403);
    }

    /** Klick auf eine Zeile der Liste (Filament ruft die Methode mit dem Schlüssel auf). */
    public function selectRecord(int|string $key): void
    {
        $customTable = $this->customTable();

        if (! $customTable->hasSingleKey()) {
            return;
        }

        $key = DynamicRecord::forTable($customTable)->getKeyType() === 'int' ? (int) $key : (string) $key;
        $this->selection = CascadePath::parse($this->selection)->selectRoot($key)->toString();
    }

    /** Klick auf eine Zeile einer Detailtabelle. */
    #[On('cascade-select')]
    public function selectDetail(int $level, int $fieldId, int|string $recordId): void
    {
        $this->selection = CascadePath::parse($this->selection)->select($level, $fieldId, $recordId)->toString();
    }

    #[On(DynamicRecordActions::REFRESH_EVENT)]
    public function refreshCascade(?string $deletedFrom = null, ?int $deletedRecord = null): void
    {
        // Darstellung baut die Kaskade neu auf. Gelöschte Datensätze bleiben für Benutzer mit
        // Löschrecht sichtbar, daher die Auswahl des gerade gelöschten ausdrücklich aufheben.
        ['path' => $path, 'levels' => $levels] = $this->resolvedPath();

        foreach ($levels as $level => $entry) {
            if ($entry['table']->name === $deletedFrom && (int) $entry['record']->getKey() === $deletedRecord) {
                $this->selection = ($level === 0 ? $path->truncate(0) : $path->withoutRecordAt($level))->toString();

                return;
            }
        }
    }

    public function getTitle(): string|Htmlable
    {
        return $this->dataView()->label ?? $this->customTable()->label;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->customTable()->description;
    }

    /**
     * Hinweis „Eingeschränkte Ansicht (Rolle …)“ über der Liste (B-020 Z2d, ROW_ACCESS.md §8), damit niemand fehlende
     * Datensätze für einen Fehler hält. Aus den schon geladenen Einschränkungen, ohne weitere Abfrage.
     *
     * @return list<Component>
     */
    public static function restrictedHint(CustomTable $table): array
    {
        $access = app(RowAccess::class);
        $roles = $access->restrictingRoles($table);

        if ($roles === []) {
            return [];
        }

        $hint = [
            Text::make(self::restrictedText($roles))
                ->icon('heroicon-o-eye-slash')
                ->color('gray')
                ->size(TextSize::Small)
                ->tooltip(__('row_access.hint.restricted_help'))
                ->extraAttributes(['data-row-access-hint' => true]),
        ];

        // Ansicht als Rolle ohne Person: user() ist leer, die Liste darum leer (B-198).
        if ($access->userBlankWithoutPerson($table)) {
            $hint[] = Text::make(__('row_access.hint.no_person'))
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->size(TextSize::Small)
                ->extraAttributes(['data-row-access-no-person' => true]);
        }

        return $hint;
    }

    /**
     * Hinweis „Enthält N Testdatensätze aus App gestalten“ über der Liste (B-241, Nr. 75).
     *
     * @return list<Component>
     */
    public static function testDataHint(CustomTable $table): array
    {
        $count = AppTestData::countFor($table);

        return $count === 0 ? [] : [
            Text::make(trans_choice('app_design.testdata.list_hint', $count, ['count' => $count]))
                ->icon('heroicon-o-beaker')
                ->color('warning')
                ->size(TextSize::Small)
                ->extraAttributes(['data-testdata-hint' => $count]),
        ];
    }

    /** @param  list<string>  $roles */
    public static function restrictedText(array $roles): string
    {
        return trans_choice('row_access.hint.restricted', count($roles), ['roles' => implode(', ', array_map(static fn (string $role): string => __('role_simulation.quoted', ['role' => $role]), $roles))]);
    }

    /**
     * Für die Breitenregeln der Datenansicht (siehe AdminPanelProvider).
     *
     * @return array<string>
     */
    #[Unexposed]
    public function getPageClasses(): array
    {
        return ['saft-data-page'];
    }

    public function content(Schema $schema): Schema
    {
        if ($this->unavailable !== null) {
            return $schema->components([Callout::make(__('table_connector.unavailable_title'))->description($this->unavailable)->danger()]);
        }

        $cascade = $this->cascade();

        // Kurzanzeige der ersten Ebene gemeinsam mit der Tabelle darüber: gleiche Breite.
        return $schema->components([
            ...self::restrictedHint($this->customTable()),
            ...self::testDataHint($this->customTable()),
            self::withRecord(EmbeddedTable::make(), array_shift($cascade)),
            ...$cascade,
        ]);
    }

    public function table(Table $table): Table
    {
        $customTable = $this->customTable();
        $builder = app(DynamicTableBuilder::class);
        $view = $this->dataView();
        $columns = $view->columnNames($customTable);
        $selected = fn (): int|string|null => $this->resolvedPath()['path']->root;
        $external = $customTable->isExternal();
        $selectable = $customTable->hasSingleKey();
        $sort = $customTable->keyColumn() ?? $builder->tableFields($customTable, $columns)[0]->name ?? null;

        return $this->withPinnedColumns($table
            ->identifier($this->rememberedTableIdentifier())
            ->query(fn () => $builder->query($customTable, $columns, toggleable: true))
            ->columns($builder->columns($customTable, $columns, toggleable: true))
            // Reihenfolge per Drag-and-Drop im Spalten-Menü, je Person gespeichert (RemembersTableColumns).
            ->reorderableColumns()
            ->filters([
                ...$builder->filters($customTable),
                TrashedFilter::make()->visible(! $external && DataAccess::current($customTable, 'delete')),
                // B-170: Datensätze einer Sammelaktion, nur als vorübergehende Ansicht über ?bulk=<Kopf>.
                ...($external ? [] : [BulkChangeFilter::make($customTable)]),
                // Nr. 52: Treffer einer Auswahl, nur als vorübergehende Ansicht über ?where=<Formel> (Sprunglink).
                SelectionFilter::make($customTable),
                // Nr. 52: eingefrorene Treffer eines Laufs, nur als vorübergehende Ansicht über ?process=<uuid>.
                ...($external ? [] : [ProcessHitsFilter::make($customTable)]),
            ])
            // Zwei Spalten, Bezeichnung neben der Eingabe, Systemspalten eingeklappt am Ende; breiter als Filaments
            // grösste Stufe (86 statt 80 rem, Regel in PanelAppearance), damit auch zwei Datumsfelder nebeneinander passen.
            ->filtersFormColumns(2)
            ->filtersFormWidth('saft-filters-wide')
            ->filtersFormSchema(static fn (array $filters): array => DynamicTableBuilder::filtersFormSchema($filters))
            // Designer-Tabellen: neueste zuerst; externe Tabellen in Schlüsselreihenfolge.
            ->defaultSort($sort, $external ? 'asc' : 'desc')
            // Vorgabe 10 Zeilen; eine andere Wahl bleibt je Person gespeichert (RemembersTableState, B-027).
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->modelLabel(__('data.record'))
            ->pluralModelLabel($customTable->label)
            ->recordAction($selectable ? 'selectRecord' : null)
            ->recordClasses(fn (DynamicRecord $record): ?string => $selectable && (string) $record->getKey() === (string) $selected() ? 'saft-row-selected' : null)
            ->headerActions([
                // B-027: Filter, Suche, Sortierung und Zeilen pro Seite bleiben je Person gespeichert.
                $this->resetTableViewAction(),
                DynamicRecordActions::create($customTable, [], $view),
                DynamicRecordActions::export($customTable, $columns),
                // Eingeschränkte Ansicht (B-265): Vorlage, Import und Sammeländerung nur mit den änderbaren Feldern.
                ...($view->allowsCreate() ? [DynamicRecordActions::import($customTable, $view)] : []),
                // B-133 S3: letzte Sammeländerungen mit „Rückgängig“.
                BulkUndoActions::history($customTable, $view->lockedNames($customTable, false)),
                ...app(PluginRegistry::class)->dataActions($customTable, DataAction::TABLE),
            ])
            ->recordActions([
                // Zusammengesetzter Schlüssel: Details und Bearbeiten ja, Auswahl (Master-Detail) nein.
                // Knöpfe der Regeln (B-142 P2.4) wie Plugin-Aktionen je Zeile.
                ...DynamicRecordActions::rowActions($customTable, [], $customTable->hasKey() ? [...app(PluginRegistry::class)->dataActions($customTable, DataAction::RECORD), ...RuleButtonActions::record($customTable), ...ProcessStartActions::rowActions($customTable)] : [], $view),
            ])
            // Auswahl mehrerer Datensätze (B-133): Häkchen erscheinen nur, wenn eine Sammelaktion sichtbar ist. Gelöschte
            // Datensätze sind nur mit dem Papierkorb-Filter zu sehen; jede Aktion nimmt nur die passenden (Wiederherstellen
            // die gelöschten, die übrigen die nicht gelöschten).
            ->toolbarActions([
                // Eingeschränkte Ansicht (B-265): nur Felder, die dort zu ändern sind.
                BulkRecordActions::edit($customTable, $view->lockedNames($customTable, false)),
                DynamicRecordActions::exportSelected($customTable, $columns),
                DynamicRecordActions::documentBulk($customTable),
                BulkRecordActions::delete($customTable),
                BulkRecordActions::restore($customTable),
                // Sammelaktionen aus Plugins (B-133 S4b, DataAction::BULK).
                ...app(PluginRegistry::class)->dataActions($customTable, DataAction::BULK),
                // Knöpfe der Regeln für die ausgewählten Datensätze (B-142 P2.4).
                ...RuleButtonActions::bulk($customTable),
                // Workflow starten für die markierten Datensätze (B-272 W1).
                ...ProcessStartActions::bulkActions($customTable),
            ])
            ->emptyStateHeading(__('data.empty')));
    }

    /**
     * Bestätigung „Rückgängig“ einer Sammeländerung (B-133 S3): aus der Liste „Letzte Sammeländerungen“ und über die
     * Adresse ?action=undoBulkChange&actionArguments[head]=… (Erfolgsmeldung, Detailtabelle, Seite der Arbeit).
     */
    public function undoBulkChangeAction(): Action
    {
        return BulkUndoActions::undo($this->customTable(), $this->dataView()->lockedNames($this->customTable(), false));
    }

    /**
     * Zeilen ohne einzelnen Schlüssel (Views, Tabellen ohne Primärschlüssel) brauchen trotzdem
     * eine eindeutige Kennung für die Darstellung; sie sind weder auswählbar noch bearbeitbar.
     */
    public function getTableRecordKey(Model|array $record): string
    {
        $table = $this->customTable();

        if ($record instanceof Model && ! $table->hasSingleKey()) {
            return KeylessRow::key($table, $record);
        }

        return $this->filamentTableRecordKey($record);
    }

    /** Zeilen ohne einzelnen Schlüssel über die Werte in ihrer Kennung wiederfinden. */
    protected function resolveTableRecord(?string $key): Model|array|null
    {
        $table = $this->customTable();

        if ($key === null || $table->hasSingleKey()) {
            return $this->filamentResolveTableRecord($key);
        }

        $query = $this->applyFiltersToTableQuery($this->getTable()->getQuery(isResolvingRecord: true), isResolvingRecord: true);

        return KeylessRow::constrain($table, $query, $key)?->first();
    }

    /**
     * Kurzanzeige und Detailtabellen für jede ausgewählte Ebene.
     *
     * @return list<Component>
     */
    private function cascade(): array
    {
        ['path' => $path, 'levels' => $levels] = $this->resolvedPath();

        // Normalisierten Pfad zurückschreiben (ungültige Teile verschwinden aus der URL).
        $this->selection = $path->toString();

        if ($levels === []) {
            return [];
        }

        return $this->levelComponents($levels, $path, 0);
    }

    /**
     * @param  list<array{table: CustomTable, record: DynamicRecord, field: ?CustomField}>  $levels
     * @return list<Component>
     */
    private function levelComponents(array $levels, CascadePath $path, int $level): array
    {
        $current = $levels[$level] ?? null;

        if ($current === null) {
            return [];
        }

        // Testdatensatz aus „App gestalten“ (B-241, Nr. 75): am Datensatz erkennbar.
        $test = AppTestData::holds($current['table'], $current['record']->getKey());
        $components = [
            Section::make(RecordEntries::title($current['table'], $current['record']))
                ->compact()
                ->description($test ? __('app_design.testdata.record_hint') : null)
                ->extraAttributes($test ? ['data-testdata-record' => true] : [])
                // Oberste Ebene: dieselben Felder wie die sichtbaren Spalten der Liste (auch selbst eingeblendete).
                ->schema([RecordEntries::blocks($current['table'], $current['record'], compact: true, visible: $level === 0 ? $this->visibleColumnNames($current['table']) : null)]),
        ];

        if ($level + 1 >= CascadePath::MAX_LEVELS) {
            return $components;
        }

        $details = DetailRelations::configuredFor($current['table'])
            ->filter(fn (DetailSource $d): bool => DataAccess::current($d->child, 'view'))
            ->values();

        if ($details->isEmpty()) {
            return $components;
        }

        $activeField = $path->fieldAt($level + 1) ?? $details->first()->id;

        $panels = $details->map(fn (DetailSource $field): array => [
            'field' => $field,
            'schema' => [
                Livewire::make(DynamicDetailTable::class, [
                    'parentTable' => $current['table']->name,
                    'parentId' => $current['record']->getKey(),
                    'relationFieldId' => $field->id,
                    'level' => $level + 1,
                    'selectedId' => $field->id === $activeField ? $path->selectedAt($level + 1) : null,
                ])->key("cascade-{$level}-{$field->id}-{$current['record']->getKey()}")
                    // Nicht aktive Reiter erst laden, wenn sie sichtbar werden (B-151): Sonst rendert jeder Klick alle
                    // Detailtabellen, obwohl nur eine zu sehen ist (Lager-Demo: rund 100 ms und 520 kB je Klick).
                    ->lazy($field->id !== $activeField),
                // Nächste Ebene nur unter der Detailtabelle, in der ausgewählt wurde.
                ...($field->id === $activeField ? $this->levelComponents($levels, $path, $level + 1) : []),
            ],
        ])->map(fn (array $panel): array => [
            ...$panel,
            // Kurzanzeige der nächsten Ebene gemeinsam mit ihrer Detailtabelle: gleiche Breite.
            'schema' => [self::withRecord($panel['schema'][0], $panel['schema'][1] ?? null), ...array_slice($panel['schema'], 2)],
        ]);

        if ($panels->count() === 1) {
            return [...$components, Group::make($panels->first()['schema'])];
        }

        return [
            ...$components,
            Tabs::make('details-'.$level)
                // Eigener Schlüssel je Verknüpfung: Der aus dem Namen abgeleitete wäre bei zwei
                // Verknüpfungen auf dieselbe Tabelle gleich, die Reiter wären nicht umschaltbar.
                ->tabs($panels->map(fn (array $panel): Tab => Tab::make($panel['field']->label())
                    ->key('detail-'.$panel['field']->id)
                    ->schema($panel['schema']))->all())
                ->activeTab(max(1, $details->search(fn (DetailSource $d): bool => $d->id === $activeField) + 1)),
        ];
    }

    /**
     * Tabelle und ihre Kurzanzeige in einem Behälter, der nur so breit ist wie die Tabelle: Die Kurzanzeige
     * (Feldblöcke ohne eigene Breite) füllt ihn und ist damit genau so breit wie die Tabelle darüber.
     */
    private static function withRecord(Component $table, ?Component $record): Component
    {
        // Immer derselbe Behälter, auch ohne Auswahl: Änderte sich die Struktur um die (Detail-)Tabelle beim
        // Auswählen, baute Livewire sie neu auf und die Auswahl ginge verloren.
        return Group::make(array_values(array_filter([$table, $record])))->extraAttributes(['class' => 'saft-table-with-record']);
    }

    /**
     * @return array{path: CascadePath, levels: list<array{table: CustomTable, record: DynamicRecord, field: ?CustomField}>, missing: bool}
     */
    private function resolvedPath(): array
    {
        // Auswahl als genutzte Variable: Teil des once()-Schlüssels (ändert sich per Klick).
        $selection = $this->selection;

        return once(fn (): array => app(CascadeResolver::class)->resolve($this->customTable(), CascadePath::parse($selection)));
    }

    /** @return list<string> Felder, deren Spalte in der Liste gerade sichtbar ist (Spaltenauswahl der Person) */
    private function visibleColumnNames(CustomTable $table): array
    {
        return $table->fields
            // Verknüpfungsfelder heissen in der Liste „feld__label“ (DynamicTableBuilder::RELATION_SUFFIX).
            ->filter(fn (CustomField $f): bool => $f->is_active && ! $this->isTableColumnToggledHidden($f->type === FieldType::Relation ? $f->name.DynamicTableBuilder::RELATION_SUFFIX : $f->name))
            ->pluck('name')->values()->all();
    }

    private function dataView(): DataView
    {
        $user = auth()->user();

        return $this->dataView ??= DataView::resolve($user instanceof User ? $user : null, $this->customTable(), $this->viewId);
    }

    private function customTable(): CustomTable
    {
        return $this->customTable ??= app(CustomTableLookup::class)->byName($this->tableName)
            ?? throw (new ModelNotFoundException)->setModel(CustomTable::class, [$this->tableName]);
    }
}
