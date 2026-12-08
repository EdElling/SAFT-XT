<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Auth\RoleSimulation;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\DeleteGuard;
use App\DynamicData\History\LoggedChanges;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Livewire\DynamicDetailTable;
use App\Models\Activity;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Work\WorkService;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Tests\Fixtures\Work\VisibleRecordsWork;
use Tests\Support\CoversReadSite;

/**
 * Zeilenrechte in der Oberfläche (B-020 Z2b, ARCHITECTURE Nr. 37, ROW_ACCESS.md §6/§7): Sicherheitstests der
 * person-Lesestellen dieser Etappe – Liste (Anzahl, Seiten, alle auswählen), Papierkorb, Direktaufruf → 404,
 * Detailtabelle und Kaskade, Auswahl einer Verknüpfung, Bezeichnung nicht sichtbarer verknüpfter Datensätze (anzeigen,
 * nicht verlinken), Verlauf; dazu system-Stellen, die alle Datensätze sehen, und zwei Arbeiten im selben Prozess.
 */
#[CoversReadSite('app/DynamicData/Ui/DynamicTableBuilder.php')]
#[CoversReadSite('app/Livewire/DynamicDetailTable.php')]
#[CoversReadSite('app/DynamicData/Cascade/CascadeResolver.php')]
#[CoversReadSite('app/DynamicData/Ui/DynamicFormBuilder.php')]
class RowAccessScopeTest extends DynamicDataTestCase
{
    private CustomTable $kunden;

    private CustomTable $bestellungen;

    /** @var array<string, DynamicRecord> */
    private array $kunde = [];

    /** @var array<string, DynamicRecord> */
    private array $bestellung = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
        ]);
        $this->bestellungen = $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
        ]);
        $this->service()->updateTable($this->kunden, ['detail_field_ids' => [$this->fieldId('bestellungen', 'kunde_id')]]);

        $writer = app(RecordWriter::class);

        foreach (['Ost AG' => 'ost', 'Ost GmbH' => 'ost', 'West AG' => 'west', 'West GmbH' => 'west'] as $firma => $region) {
            $this->kunde[$firma] = $writer->create($this->kunden, ['firma' => $firma, 'region' => $region]);
        }

        foreach (['B-1' => 'Ost AG', 'B-2' => 'West AG', 'B-3' => 'Ost GmbH'] as $nummer => $firma) {
            $this->bestellung[$nummer] = $writer->create($this->bestellungen, ['nummer' => $nummer, 'kunde_id' => $this->kunde[$firma]->id]);
        }
    }

    /**
     * Rolle mit Rechten auf Kunden und Bestellungen und Einschränkungen (Formeltext, null = alle).
     *
     * @param  list<string>  $kundenActions
     */
    private function role(string $name, ?string $kunden, ?string $bestellungen = null, array $kundenActions = ['view']): Role
    {
        $role = Role::query()->create(['name' => $name, 'guard_name' => 'web']);
        $role->givePermissionTo([
            ...array_map(static fn (string $action): string => DataPermissions::name('kunden', $action), $kundenActions),
            ...array_map(static fn (string $action): string => DataPermissions::name('bestellungen', $action), ['view', 'create', 'update']),
        ]);

        foreach (['kunden' => $kunden, 'bestellungen' => $bestellungen] as $table => $formula) {
            if ($formula !== null) {
                $custom = app(CustomTableLookup::class)->byName($table);
                RowRestriction::query()->create([
                    'role_id' => $role->id,
                    'custom_table_id' => $custom->id,
                    'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $custom),
                ]);
            }
        }

        return $role;
    }

    private function person(Role ...$roles): User
    {
        $user = User::factory()->create();
        $user->assignRole($roles);
        $this->actingAs($user);

        return $user;
    }

    private function ost(?string $bestellungen = null, array $kundenActions = ['view']): User
    {
        return $this->person($this->role('Ost', "region = 'ost'", $bestellungen, $kundenActions));
    }

    /** @param  list<string>  $names */
    private function records(array $names): array
    {
        return array_map(fn (string $name): DynamicRecord => $this->kunde[$name], $names);
    }

    public function test_list_count_pages_and_select_all_cover_only_visible_records(): void
    {
        $this->ost();

        $page = Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->assertCanSeeTableRecords($this->records(['Ost AG', 'Ost GmbH']))
            ->assertCanNotSeeTableRecords($this->records(['West AG', 'West GmbH']))
            ->assertCountTableRecords(2);
        $ids = array_map('intval', $page->instance()->getAllSelectableTableRecordKeys());
        sort($ids);
        $this->assertSame([$this->kunde['Ost AG']->id, $this->kunde['Ost GmbH']->id], $ids, 'Alle auswählen: nur sichtbare.');
        $this->assertSame(2, $page->instance()->getAllTableRecordsCount());

        $paged = Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->set('tableRecordsPerPage', 1)->instance()->getTableRecords();
        $this->assertSame(2, $paged->total());
        $this->assertSame(2, $paged->lastPage());

        // Datensatz einer anderen Region lässt sich nicht über die Zeile ansprechen.
        $this->assertNull($page->instance()->getTableRecord((string) $this->kunde['West AG']->id));
    }

    public function test_super_admin_sees_all_and_the_simulated_role_is_restricted(): void
    {
        $role = $this->role('Ost', "region = 'ost'");
        $admin = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $this->actingAs($admin);

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(4);

        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id]));
        $this->assertSame(['Ost AG', 'Ost GmbH'], DynamicRecord::forTable($this->kunden)->newQuery()->orderBy('id')->pluck('firma')->all());
    }

    public function test_trash_shows_only_visible_deleted_records(): void
    {
        $writer = app(RecordWriter::class);
        $writer->delete($this->bestellung['B-3']);
        $writer->delete($this->kunde['Ost GmbH']);
        $writer->delete($this->kunde['West GmbH']);
        $this->ost(kundenActions: ['view', 'delete']);

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords($this->records(['Ost GmbH']))
            ->assertCanNotSeeTableRecords($this->records(['West GmbH']))
            ->assertCountTableRecords(1);
    }

    public function test_a_restriction_on_a_text_field_filters_eloquent_queries_without_recursion(): void
    {
        // Bis B-051 P6a.1b ging der Textvergleich über getConnection() am Eloquent-Builder und wendete den Scope endlos an.
        $this->person($this->role('Ohne West AG', "firma <> 'west ag'"));
        $query = static fn () => DynamicRecord::forTable(app(CustomTableLookup::class)->byName('kunden'))->newQuery();

        $this->assertFalse($query()->whereKey($this->kunde['West AG']->id)->exists());
        $this->assertSame(['Ost AG', 'Ost GmbH', 'West GmbH'], $query()->orderBy('firma')->pluck('firma')->all());
    }

    public function test_direct_call_of_a_hidden_or_missing_record_is_not_found(): void
    {
        $this->ost();
        $fk = $this->fieldId('bestellungen', 'kunde_id');

        $this->get(DynamicDataPage::urlFor('kunden', $this->kunde['Ost AG']->id))->assertOk()->assertSee('Kunden: Ost AG');
        $this->get(DynamicDataPage::urlFor('kunden', $this->kunde['West AG']->id))->assertNotFound();
        $this->get(DynamicDataPage::urlFor('kunden', 999999))->assertNotFound();
        // Auch eine Stufe tiefer: nicht vorhanden wie nicht sichtbar.
        $this->get(DynamicDataPage::urlFor('kunden', $this->kunde['Ost AG']->id)."%2C{$fk}%3A999999")->assertNotFound();
        // Ein vorhandener, aber nicht zugehöriger Datensatz bleibt wie bisher: Pfad gekürzt.
        $this->get(DynamicDataPage::urlFor('kunden', $this->kunde['Ost AG']->id)."%2C{$fk}%3A{$this->bestellung['B-2']->id}")->assertOk();
    }

    public function test_detail_table_and_cascade_follow_the_restriction_of_the_child_table(): void
    {
        $this->ost('master(kunde_id)');

        Livewire::test(DynamicDataPage::class, ['table' => 'bestellungen'])
            ->assertCanSeeTableRecords([$this->bestellung['B-1'], $this->bestellung['B-3']])
            ->assertCanNotSeeTableRecords([$this->bestellung['B-2']]);

        Livewire::test(DynamicDetailTable::class, [
            'parentTable' => 'kunden',
            'parentId' => $this->kunde['Ost AG']->id,
            'relationFieldId' => $this->fieldId('bestellungen', 'kunde_id'),
        ])->assertCanSeeTableRecords([$this->bestellung['B-1']])->assertCountTableRecords(1);

        // Ein Klick in der Kaskade auf einen nicht sichtbaren Datensatz wählt nichts aus.
        $fk = $this->fieldId('bestellungen', 'kunde_id');
        Livewire::withQueryParams(['sel' => (string) $this->kunde['Ost AG']->id])
            ->test(DynamicDataPage::class, ['table' => 'kunden'])
            ->call('selectDetail', 1, $fk, $this->bestellung['B-2']->id)
            ->assertDontSee('Bestellungen: B-2');
    }

    public function test_label_of_a_hidden_related_record_is_shown_but_not_linked(): void
    {
        $this->ost();

        Livewire::test(DynamicDataPage::class, ['table' => 'bestellungen'])
            ->assertSee('West AG')
            ->assertActionVisible(TestAction::make('preview_kunde_id')->table($this->bestellung['B-1']))
            ->assertActionHidden(TestAction::make('preview_kunde_id')->table($this->bestellung['B-2']));
    }

    public function test_relation_choice_offers_visible_records_and_keeps_the_label_of_a_hidden_value(): void
    {
        $this->ost();

        Livewire::test(DynamicDataPage::class, ['table' => 'bestellungen'])
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->assertFormFieldExists('kunde_id', 'mountedActionSchema0', fn (Select $field): bool => array_values($field->getOptions()) === ['Ost AG', 'Ost GmbH']);

        Livewire::test(DynamicDataPage::class, ['table' => 'bestellungen'])
            ->mountAction(TestAction::make('editRow')->table($this->bestellung['B-2']))
            ->assertFormFieldExists('kunde_id', 'mountedActionSchema0', fn (Select $field): bool => $field->getOptionLabel() === 'West AG');
    }

    public function test_history_names_hidden_related_records(): void
    {
        $this->ost();
        $activity = Activity::query()->where('log_name', 'dynamic.bestellungen')->where('subject_id', $this->bestellung['B-2']->id)->sole();

        $rows = app(LoggedChanges::class)->rows($activity);

        $this->assertContains('West AG', array_column((array) $rows, 'new'));
    }

    public function test_system_sites_see_hidden_records(): void
    {
        $this->ost('master(kunde_id)');
        $this->assertSame(0, DynamicRecord::forTable($this->bestellungen)->newQuery()->where('kunde_id', $this->kunde['West AG']->id)->count());

        // Löschsperre zählt auch die nicht sichtbare Bestellung von West AG.
        $this->expectException(BusinessRuleException::class);
        app(DeleteGuard::class)->assertDeletable($this->kunde['West AG']);
    }

    public function test_two_works_of_different_people_in_one_process_see_their_own_records(): void
    {
        config(['work.types' => [...(array) config('work.types'), VisibleRecordsWork::class]]);
        $ost = User::factory()->create()->assignRole($this->role('Ost', "region = 'ost'"));
        $west = User::factory()->create()->assignRole($this->role('West', "region = 'west'"));
        auth()->logout();
        $work = app(WorkService::class);
        $parameters = ['table' => 'kunden', 'column' => 'firma'];

        $first = $work->start(VisibleRecordsWork::KEY, $parameters, $ost);
        $second = $work->start(VisibleRecordsWork::KEY, $parameters, $west);
        $first = $work->drive($first);
        $second = $work->drive($second);

        $this->assertSame(['Ost AG', 'Ost GmbH'], $first->result['values']);
        $this->assertSame(['West AG', 'West GmbH'], $second->result['values']);
        $this->assertNull(auth()->user(), 'Nach den Arbeiten wieder ohne Person.');
        $this->assertCount(4, DynamicRecord::forTable($this->kunden)->newQuery()->get(), 'Ohne Person ungefiltert.');
    }

    public function test_work_started_under_view_as_role_and_person_sees_what_the_person_sees(): void
    {
        config(['work.types' => [...(array) config('work.types'), VisibleRecordsWork::class]]);
        $this->service()->addField($this->kunden->refresh(), ['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user']);
        $anna = User::factory()->create();
        app(RecordWriter::class)->update(DynamicRecord::forTable($this->kunden->refresh())->newQuery()->findOrFail($this->kunde['West AG']->id), ['betreuer' => $anna->id]);
        $role = $this->role('Betreut', 'betreuer = user()');
        $admin = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $this->actingAs($admin);

        $work = app(WorkService::class);
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $role->id], (int) $anna->id));
        $item = $work->start(VisibleRecordsWork::KEY, ['table' => 'kunden', 'column' => 'firma'], $admin);
        $this->assertSame([[$role->id], $anna->id], [$item->simulated_roles, $item->simulated_user_id]);

        // Wie im Scheduler: niemand angemeldet, keine Simulation im Prozess – die Arbeit bringt beides selbst mit.
        auth()->logout();
        app(RoleSimulation::class)->restore(null);
        $this->assertSame(['West AG'], $work->drive($item)->result['values'], 'Im Hintergrund gilt user() = Anna.');
        $this->assertNull(app(RoleSimulation::class)->person(), 'Danach ohne Simulation.');
    }

    public function test_without_view_right_on_the_table_the_scope_does_not_filter(): void
    {
        // Rolle sieht nur Bestellungen; die Auswahl des Kunden findet alle Kunden (Z2b-i).
        $role = Role::query()->create(['name' => 'Verkauf', 'guard_name' => 'web']);
        $role->givePermissionTo(DataPermissions::name('bestellungen', 'view'));
        $this->person($role);

        $this->assertCount(4, DynamicRecord::forTable($this->kunden)->newQuery()->get());
    }
}
