<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\DataMenu;
use App\DynamicData\DataPermissions;
use App\DynamicData\DataView;
use App\DynamicData\History\HistoryUndo;
use App\DynamicData\Import\RecordImporter;
use App\DynamicData\Ui\BulkUndoActions;
use App\DynamicData\Ui\HistoryUndoActions;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\ViewWriteGuard;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Schemas\MenuForm;
use App\Models\Activity;
use App\Models\BulkChange as BulkChangeHead;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\BulkRecordsWork;
use App\Work\Types\RecordImportWork;
use App\Work\WorkService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Spatie\Permission\Models\Permission;

/**
 * Ansicht eines Menüeintrags mit Feldern im Formular und „nur lesen“ (B-265, ARCHITECTURE Nr. 103): Auflösung je
 * Person, Formular, Sammeländerung, Import und Durchsetzung im Schreibweg.
 */
class DataViewTest extends DynamicDataTestCase
{
    private CustomTable $table;

    private Role $role;

    private User $user;

    private Menu $restricted;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->table = $this->projects();
        // Fortlaufend, füllt SAFT selbst: auch ausserhalb der Ansicht nie abgelehnt.
        $this->service()->addField($this->table->refresh(), ['name' => 'lauf', 'label' => 'Lauf', 'type' => 'integer', 'options' => ['suggest_next' => true]]);
        $this->table = $this->table->refresh();

        $this->role = Role::query()->create(['name' => 'erfasser', 'guard_name' => 'web']);
        $this->role->givePermissionTo(array_map(fn (string $a): string => DataPermissions::name('projekte', $a), ['view', 'create', 'update']));
        $this->user = User::factory()->create();
        $this->user->assignRole($this->role);

        // Formular: Titel (Pflicht, immer), Budget nur lesen, Status änderbar; Anzahl, Aktiv, Start nicht gezeigt.
        $this->restricted = $this->entry('Projekte (Erfassung)', ['budget', 'status'], ['budget']);
    }

    /**
     * @param  list<string>|null  $form
     * @param  list<string>  $readOnly
     */
    private function entry(string $label, ?array $form, array $readOnly = []): Menu
    {
        $ids = fn (array $names): array => array_map(fn (string $n): int => $this->fieldId('projekte', $n), $names);

        return Menu::create([
            'label' => $label, 'route' => DataMenu::ROUTE, 'route_parameters' => ['table' => 'projekte'],
            'permission_name' => DataPermissions::name('projekte', 'view'), 'is_active' => true,
            'view_config' => ['columns' => $ids(['titel'])] + ($form === null ? [] : ['form' => $ids($form), 'read_only' => $ids($readOnly)]),
        ]);
    }

    private function record(): DynamicRecord
    {
        return app(RecordWriter::class)->create($this->table, ['titel' => 'Alpha', 'budget' => '100.00', 'anzahl' => 1, 'status' => 'offen'], WriteOptions::seed());
    }

    private function resolve(?int $requested = null, ?User $user = null): DataView
    {
        return DataView::resolve($user ?? $this->user, $this->table->refresh(), $requested);
    }

    public function test_requested_view_counts_only_if_the_person_sees_the_entry(): void
    {
        Permission::findOrCreate('fremd.recht', 'web');
        $foreign = $this->entry('Fremd', ['status']);
        $foreign->update(['permission_name' => 'fremd.recht']);
        $hidden = $this->entry('Ausgeblendet', ['anzahl', 'status']);
        $this->role->hiddenMenus()->attach($hidden->id);

        $this->assertSame($this->restricted->id, $this->resolve($this->restricted->id)->menuId);

        // Fremdes Recht oder in der Rolle ausgeblendet: übergangen, es gilt die eigene Ansicht der Person.
        foreach ([$foreign, $hidden] as $menu) {
            $view = $this->resolve($menu->id);
            $this->assertNull($view->menuId);
            $this->assertEqualsCanonicalizing([$this->fieldId('projekte', 'budget'), $this->fieldId('projekte', 'status')], $view->formIds);
        }

        $this->actingAs($this->user);
        Livewire::withQueryParams(['view' => $foreign->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->assertSuccessful()
            ->assertDontSee('Fremd');
    }

    public function test_without_a_view_the_person_gets_the_union_of_her_allowed_views_or_reads_only(): void
    {
        $second = $this->entry('Projekte (Planung)', ['anzahl', 'budget'], []);

        // Budget ist in der zweiten Ansicht änderbar: in der Vereinigung änderbar; Status nur in der ersten, änderbar.
        $union = $this->resolve();
        $this->assertNull($union->menuId);
        $this->assertEqualsCanonicalizing(array_map(fn (string $n): int => $this->fieldId('projekte', $n), ['budget', 'status', 'anzahl']), $union->formIds);
        $this->assertSame([], $union->readOnlyIds);

        // Nur lesbares Pflichtfeld (steht nicht in „form“) bleibt in der Vereinigung nur lesbar, solange keine Ansicht es
        // änderbar zeigt.
        $titel = $this->fieldId('projekte', 'titel');
        $this->restricted->update(['view_config' => [...$this->restricted->view_config, 'read_only' => [$titel]]]);
        $second->update(['view_config' => [...$second->view_config, 'read_only' => [$titel]]]);
        $this->assertSame([$titel], $this->resolve()->readOnlyIds);
        $second->update(['view_config' => [...$second->view_config, 'read_only' => []]]);
        $this->assertSame([], $this->resolve()->readOnlyIds);

        // Ein erlaubter Eintrag ohne Einschränkung: Vorgabe des Designers.
        $full = $this->entry('Projekte', null);
        $this->assertFalse($this->resolve()->restricted());

        // Kein erlaubter Eintrag, aber eingeschränkte Ansichten: alles nur lesen.
        $this->role->hiddenMenus()->attach([$this->restricted->id, $second->id, $full->id]);
        $this->user->refresh();
        $none = $this->resolve();
        $this->assertTrue($none->allReadOnly);
        $this->assertFalse($none->allowsCreate());

        // Ohne eingeschränkte Ansicht der Tabelle bleibt alles wie bisher.
        Menu::query()->whereKey([$this->restricted->id, $second->id])->delete();
        $this->assertFalse($this->resolve()->restricted());
    }

    public function test_super_admin_and_table_admins_always_get_the_full_form(): void
    {
        $admin = $this->superAdmin();
        $designer = $this->userWithPermissions([DataPermissions::name('projekte', 'view'), 'custom_tables.update']);

        foreach ([$admin, $designer] as $user) {
            $view = $this->resolve($this->restricted->id, $user);
            $this->assertSame($this->restricted->id, $view->menuId, 'Bezeichnung und Spalten der Ansicht gelten.');
            $this->assertFalse($view->restricted());
        }
    }

    public function test_form_shows_the_fields_of_the_view_and_locks_read_only_ones(): void
    {
        $record = $this->record();
        $this->actingAs($this->user);

        Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->mountAction(TestAction::make('editRow')->table($record))
            ->assertSchemaComponentExists('titel', 'mountedActionSchema0')
            ->assertSchemaComponentExists('status', 'mountedActionSchema0')
            ->assertSchemaComponentDoesNotExist('anzahl', 'mountedActionSchema0')
            ->assertSchemaComponentDoesNotExist('aktiv', 'mountedActionSchema0')
            ->assertFormFieldDisabled('budget', 'mountedActionSchema0')
            ->assertFormFieldEnabled('status', 'mountedActionSchema0')
            ->setActionData(['status' => 'erledigt', 'budget' => '999.00'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $record->refresh();
        $this->assertSame(['erledigt', '100.00', 1], [$record->status, (string) $record->budget, (int) $record->anzahl], 'Nur lesen und nicht gezeigt bleiben unverändert.');
    }

    public function test_read_only_required_field_is_entered_when_creating_and_fixed_afterwards(): void
    {
        $this->restricted->update(['view_config' => [...$this->restricted->view_config, 'read_only' => [$this->fieldId('projekte', 'titel'), $this->fieldId('projekte', 'budget')]]]);
        $this->actingAs($this->user);
        $page = Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte']);

        $page->mountAction(TestAction::make('create')->table())
            ->assertFormFieldEnabled('titel', 'mountedActionSchema0')
            ->assertFormFieldDisabled('budget', 'mountedActionSchema0')
            ->setActionData(['titel' => 'Neu', 'status' => 'offen'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $created = DynamicRecord::forTableName('projekte')->newQuery()->where('titel', 'Neu')->sole();
        $this->assertSame(1, (int) $created->lauf, 'Fortlaufendes Feld füllt SAFT, obwohl die Ansicht es nicht zeigt.');

        $page->mountAction(TestAction::make('editRow')->table($created))
            ->assertFormFieldDisabled('titel', 'mountedActionSchema0');
    }

    public function test_writer_rejects_fields_the_view_hides_or_shows_read_only(): void
    {
        $record = $this->record();
        $this->actingAs($this->user);
        $view = $this->resolve($this->restricted->id);
        $options = WriteOptions::ui()->inView($view);

        foreach ([['budget' => '5.00'], ['anzahl' => 7]] as $values) {
            try {
                app(RecordWriter::class)->update($record->refresh(), $values, $options);
                $this->fail('Abgelehnt erwartet: '.json_encode($values));
            } catch (BusinessRuleException $e) {
                $this->assertSame(ViewWriteGuard::CODE, $e->errorCode);
                $this->assertStringContainsString('Projekte (Erfassung)', $e->getMessage());
            }
        }

        try {
            app(RecordWriter::class)->create($this->table, ['titel' => 'X', 'aktiv' => true], $options);
            $this->fail('Anlegen mit nicht gezeigtem Feld abgelehnt erwartet.');
        } catch (BusinessRuleException $e) {
            $this->assertSame(ViewWriteGuard::CODE, $e->errorCode);
        }

        // Änderbares Feld, unveränderter Wert eines nur lesbaren Felds und leere Werte beim Anlegen sind erlaubt.
        app(RecordWriter::class)->update($record->refresh(), ['status' => 'erledigt', 'budget' => '100.00'], $options);
        app(RecordWriter::class)->create($this->table, ['titel' => 'Y', 'anzahl' => null], $options);
        $this->assertSame('erledigt', $record->refresh()->status);

        // Ohne Ansicht (Plugins, Läufe, Prozesse) und verschachtelt gilt sie nicht.
        app(RecordWriter::class)->update($record->refresh(), ['budget' => '5.00'], WriteOptions::ui());
        $this->assertNull($options->nested()->view);
        $this->assertNull(WriteOptions::ui()->inView($this->resolve(null, $this->superAdmin()))->view, 'Volle Ansicht: keine Prüfung.');
    }

    public function test_copy_in_a_view_takes_only_its_editable_fields(): void
    {
        $record = $this->record();
        $this->actingAs($this->user);

        Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->mountAction(TestAction::make('copyRow')->table($record))
            ->assertSchemaStateSet(['titel' => 'Alpha', 'status' => 'offen'])
            ->setActionData(['titel' => 'Alpha (2)'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $copy = DynamicRecord::forTableName('projekte')->newQuery()->where('titel', 'Alpha (2)')->sole();
        $this->assertSame(['offen', null, null], [$copy->status, $copy->budget, $copy->anzahl]);
    }

    public function test_history_undo_in_a_view_treats_fields_it_cannot_change_as_read_only(): void
    {
        $record = $this->record();
        app(RecordWriter::class)->update($record->refresh(), ['budget' => '200.00', 'status' => 'erledigt'], WriteOptions::ui());
        $entry = Activity::query()->where('subject_type', 'dynamic:projekte')->where('subject_id', $record->getKey())->where('event', 'updated')->orderByDesc('id')->firstOrFail();
        $view = $this->resolve($this->restricted->id);

        $undo = HistoryUndo::of((int) $entry->getKey(), $this->table, $record->refresh(), $view);
        $this->assertSame(['budget' => HistoryUndo::FIXED, 'status' => HistoryUndo::SELECT], array_column($undo->fields(), 'status', 'name'));
        $this->assertSame('read_only', collect($undo->fields())->firstWhere('name', 'budget')['reason']);

        $this->actingAs($this->user);
        Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->mountAction(TestAction::make('historyRow')->table($record))
            ->mountAction(TestAction::make(HistoryUndoActions::UNDO)->arguments(['entry' => $entry->getKey()]))
            ->assertActionDataSet(['fields' => ['status']])
            ->setActionData(['fields' => ['status']])
            ->callMountedAction()
            ->assertHasNoErrors()
            ->assertNotified('1 Feld zurückgenommen');

        $record->refresh();
        $this->assertSame(['offen', '200.00'], [$record->status, (string) $record->budget], 'Nur das änderbare Feld geht zurück.');
    }

    public function test_all_read_only_view_offers_no_create_copy_edit_bulk_or_import(): void
    {
        $record = $this->record();
        $this->role->hiddenMenus()->attach($this->restricted->id);
        $this->actingAs($this->user);

        Livewire::test(DynamicDataPage::class, ['table' => 'projekte'])
            ->assertActionHidden(TestAction::make('create')->table())
            ->assertActionHidden(TestAction::make('copyRow')->table($record))
            ->assertActionHidden(TestAction::make('editRow')->table($record))
            ->assertActionHidden(TestAction::make('bulkEdit')->table()->bulk())
            ->assertActionDoesNotExist(TestAction::make('import_file')->table())
            ->assertActionVisible(TestAction::make('viewRow')->table($record));
    }

    public function test_bulk_edit_in_a_view_offers_and_accepts_only_its_editable_fields(): void
    {
        $record = $this->record();
        $this->actingAs($this->user);
        $bulk = TestAction::make('bulkEdit')->table()->bulk();

        Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->selectTableRecords([$record->getKey()])
            ->mountAction($bulk)
            ->assertSchemaComponentExists('changes.status.on', 'mountedActionSchema0')
            ->assertSchemaComponentDoesNotExist('changes.budget.on', 'mountedActionSchema0')
            ->assertSchemaComponentDoesNotExist('changes.anzahl.on', 'mountedActionSchema0')
            ->fillForm(['changes' => ['status' => ['on' => true, 'op' => 'set', 'status' => 'erledigt']]])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('1 Datensatz geändert.');

        $record->refresh();
        $this->assertSame('erledigt', $record->status);
        $work = WorkItem::query()->where('type', BulkRecordsWork::KEY)->sole();
        $this->assertContains('budget', $work->parameters['locked'], 'Die Arbeit kennt die gesperrten Felder.');

        // Auch eine selbst gebaute Änderung eines gesperrten Felds lehnt die Arbeit ab.
        $forged = app(WorkService::class)->startAndDrive(BulkRecordsWork::KEY, [
            'table_id' => $this->table->id, 'changes' => ['budget' => ['op' => 'set', 'value' => '1.00']],
            'locked' => $work->parameters['locked'], 'record_ids' => [$record->getKey()], 'dry_run' => false,
        ], $this->user);
        $this->assertNotSame(WorkItem::DONE, $forged->status);
        $this->assertSame('100.00', (string) $record->refresh()->budget);
    }

    public function test_bulk_undo_in_a_view_refuses_changes_of_fields_it_cannot_change(): void
    {
        $record = $this->record();
        $this->actingAs($this->user);
        $run = fn (array $changes): BulkChangeHead => BulkChangeHead::query()->where('run', (string) app(WorkService::class)->startAndDrive(BulkRecordsWork::KEY, [
            'table_id' => $this->table->id, 'changes' => $changes, 'locked' => [], 'record_ids' => [$record->getKey()], 'dry_run' => false,
        ], $this->user)->result['run'])->sole();

        $budget = $run(['budget' => ['op' => 'set', 'value' => '5.00']]);
        $status = $run(['status' => ['op' => 'set', 'value' => 'erledigt']]);
        $locked = $this->resolve($this->restricted->id)->lockedNames($this->table, false);

        $this->assertFalse(BulkUndoActions::fitsView($budget, $this->table, $locked));
        $this->assertTrue(BulkUndoActions::fitsView($status, $this->table, $locked));
        $this->assertTrue(BulkUndoActions::fitsView($budget, $this->table, []), 'Ohne Einschränkung wie bisher.');

        Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->assertActionHidden(TestAction::make(BulkUndoActions::UNDO)->arguments(['head' => $budget->id]))
            ->assertActionVisible(TestAction::make(BulkUndoActions::UNDO)->arguments(['head' => $status->id]));
    }

    public function test_import_in_a_view_takes_only_its_editable_fields(): void
    {
        $this->table->update(['import_enabled' => true]);
        $this->role->givePermissionTo(DataPermissions::name('projekte', 'import'));
        $this->actingAs($this->user->refresh());
        $locked = $this->resolve($this->restricted->id)->lockedNames($this->table->refresh(), true);

        $path = app(RecordImporter::class)->template($this->table, $locked);
        $reader = new Reader;
        $reader->open($path);
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $this->assertSame(['Titel *', 'Status'], array_map(fn ($c) => $c->getValue(), $row->getCells()));

                break 2;
            }
        }
        $reader->close();
        unlink($path);

        $upload = UploadedFile::fake()->createWithContent('projekte.csv', "Titel;Budget;Status\nBeta;5;offen\n");
        Livewire::withQueryParams(['view' => $this->restricted->id])->test(DynamicDataPage::class, ['table' => 'projekte'])
            ->mountAction(TestAction::make('import_file')->table())
            ->fillForm(['file' => $upload])
            ->goToNextWizardStep()
            ->assertActionDataSet(['summary' => ['rows' => 1, 'columns' => ['Titel', 'Status'], 'ignored' => ['Budget'], 'checked' => true]])
            ->callMountedAction()
            ->assertNotified('1 Datensatz importiert.');

        $created = DynamicRecord::forTable($this->table)->where('titel', 'Beta')->sole();
        $this->assertNull($created->budget, 'Die Spalte des nur lesbaren Felds bleibt übergangen.');
        $this->assertSame($locked, WorkItem::query()->where('type', RecordImportWork::KEY)->sole()->parameters['locked']);
    }

    public function test_menu_editor_saves_and_loads_the_form_of_the_view(): void
    {
        $this->actingAs($this->superAdmin());
        $id = fn (string $n): string => (string) $this->fieldId('projekte', $n);

        Livewire::test(CreateMenu::class)
            ->fillForm(['type' => 'data', 'data_table' => 'projekte'])
            ->assertFormSet(['data_form_custom' => false])
            ->fillForm(['label.de' => 'Projekte (Team)', 'data_form_custom' => true])
            ->assertFormSet(['data_form' => [$id('budget'), $id('anzahl'), $id('aktiv'), $id('start'), $id('status'), $id('lauf')]])
            ->fillForm(['data_form' => [$id('budget'), $id('status')], 'data_read_only' => [$id('titel'), $id('budget')]])
            ->call('create')
            ->assertHasNoFormErrors();

        $menu = Menu::query()->where('label->de', 'Projekte (Team)')->sole();
        $this->assertSame([(int) $id('budget'), (int) $id('status')], $menu->view_config['form']);
        $this->assertSame([(int) $id('titel'), (int) $id('budget')], $menu->view_config['read_only']);

        Livewire::test(EditMenu::class, ['record' => $menu->getRouteKey()])
            ->assertFormSet(['data_form_custom' => true, 'data_form' => [$id('budget'), $id('status')], 'data_read_only' => [$id('titel'), $id('budget')]])
            ->fillForm(['data_form_custom' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertArrayNotHasKey('form', $menu->refresh()->view_config, 'Aus: wieder die Vorgabe des Designers.');

        // „nur lesen“ nur aus dem Formular: ein abgewähltes Feld fällt heraus.
        $this->assertSame(['form' => [(int) $id('status')], 'read_only' => [(int) $id('titel')]], MenuForm::viewForm('projekte', [$id('status')], [$id('titel'), $id('budget')]));
    }
}
