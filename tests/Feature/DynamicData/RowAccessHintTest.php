<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Auth\RoleSimulation;
use App\DynamicData\DataPermissions;
use App\DynamicData\Write\RecordWriter;
use App\Filament\Pages\DynamicDataPage;
use App\Livewire\DynamicDetailTable;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\RestrictsRows;

/**
 * Hinweis „Eingeschränkte Ansicht (Rolle …)“ in Liste und Detailtabellen (B-020 Z2d, ROW_ACCESS.md §8): nur für
 * Personen, deren Rollen die Tabelle einschränken, ohne zusätzliche Abfrage auf row_restrictions. Unter „Ansicht als
 * Rolle“ ohne Person zusätzlich der Satz, dass user() leer ist, wenn die Einschränkung daran hängt (B-198).
 */
class RowAccessHintTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private CustomTable $kunden;

    private DynamicRecord $ost;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'firma', 'label' => 'Firma', 'type' => 'string', 'is_required' => true],
            ['name' => 'region', 'label' => 'Region', 'type' => 'select', 'options' => ['options' => [['value' => 'ost'], ['value' => 'west']]]],
        ]);
        $bestellungen = $this->service()->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string', 'is_required' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'firma']],
        ]);
        $this->service()->updateTable($this->kunden, ['detail_field_ids' => [$this->fieldId('bestellungen', 'kunde_id')]]);

        $writer = app(RecordWriter::class);
        $this->ost = $writer->create($this->kunden, ['firma' => 'Ost AG', 'region' => 'ost']);
        $writer->create($this->kunden, ['firma' => 'West AG', 'region' => 'west']);
        $writer->create($bestellungen, ['nummer' => 'B-1', 'kunde_id' => $this->ost->id]);
    }

    public function test_list_and_detail_table_name_the_restricting_roles(): void
    {
        $ost = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'", 'bestellungen' => 'master(kunde_id)'], ['kunden' => ['view'], 'bestellungen' => ['view']]);
        $this->actingAsRestricted($ost);

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])
            ->assertCountTableRecords(1)
            ->assertSee('Eingeschränkte Ansicht (Rolle „Ost“)')
            ->assertSeeHtml('data-row-access-hint');

        Livewire::test(DynamicDetailTable::class, ['parentTable' => 'kunden', 'parentId' => $this->ost->id, 'relationFieldId' => $this->fieldId('bestellungen', 'kunde_id')])
            ->assertSee('Eingeschränkte Ansicht (Rolle „Ost“)');
    }

    public function test_no_hint_without_restriction_for_the_super_admin_or_when_a_role_allows_all(): void
    {
        $this->actingAs($this->superAdmin());
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(2)->assertDontSee('Eingeschränkte Ansicht');

        $plain = Role::query()->create(['name' => 'Alle', 'guard_name' => 'web']);
        $plain->givePermissionTo(DataPermissions::name('kunden', 'view'));
        $this->actingAsRestricted($plain);
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(2)->assertDontSee('Eingeschränkte Ansicht');

        // Eine zweite Rolle ohne Einschränkung lässt alles zu: kein Hinweis.
        $ost = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'"], ['kunden' => ['view']]);
        $this->actingAsRestricted($ost, $plain);
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(2)->assertDontSee('Eingeschränkte Ansicht');

        // Zwei einschränkende Rollen: beide genannt, alphabetisch.
        $west = $this->restrictedRole('West', ['kunden' => "region = 'west'"], ['kunden' => ['view']]);
        $this->actingAsRestricted($west, $ost);
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(2)->assertSee('Eingeschränkte Ansicht (Rollen „Ost“, „West“)');
    }

    public function test_hint_costs_no_additional_query_and_appears_under_view_as_role(): void
    {
        $ost = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'"], ['kunden' => ['view']]);
        $this->actingAsRestricted($ost);
        $this->get('/admin/data/kunden')->assertOk();
        app()->forgetScopedInstances();
        DynamicRecord::forget();

        $count = 0;
        DB::listen(static function (QueryExecuted $query) use (&$count): void {
            if (str_contains($query->sql, 'row_restrictions')) {
                $count++;
            }
        });
        $this->get('/admin/data/kunden')->assertOk()->assertSee('Eingeschränkte Ansicht (Rolle „Ost“)');
        $this->assertSame(1, $count, 'Der Hinweis kommt aus den geladenen Einschränkungen.');

        $admin = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $this->actingAs($admin);
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $ost->id]));
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(1)->assertSee('Eingeschränkte Ansicht (Rolle „Ost“)');
    }

    public function test_view_as_role_without_person_says_that_user_is_blank_where_the_restriction_needs_it(): void
    {
        $this->service()->addField($this->kunden->refresh(), ['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user']);
        $anna = User::factory()->create();
        app(RecordWriter::class)->update(DynamicRecord::forTable($this->kunden->refresh())->newQuery()->findOrFail($this->ost->id), ['betreuer' => $anna->id]);
        $betreut = $this->restrictedRole('Betreut', ['kunden' => 'betreuer = user()', 'bestellungen' => 'master(kunde_id)'], ['kunden' => ['view'], 'bestellungen' => ['view']]);
        $admin = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $this->actingAs($admin);

        // Ohne Person: direkt und über master() der Satz.
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $betreut->id]));
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(0)->assertSee('Ohne gewählte Person')->assertSeeHtml('data-row-access-no-person');
        Livewire::test(DynamicDataPage::class, ['table' => 'bestellungen'])->assertCountTableRecords(0)->assertSee('Ohne gewählte Person');

        // Mit Person: Hinweis ja, Satz nein.
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $betreut->id], (int) $anna->id));
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(1)->assertSee('Eingeschränkte Ansicht (Rolle „Betreut“)')->assertDontSee('Ohne gewählte Person');

        // Ohne Ansicht als Rolle: eine echte Person, kein Satz.
        $this->actingAsRestricted($betreut);
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertSee('Eingeschränkte Ansicht (Rolle „Betreut“)')->assertDontSee('Ohne gewählte Person');
    }

    public function test_sentence_only_for_tables_whose_restriction_needs_user_also_in_detail_tables(): void
    {
        $this->service()->addField(CustomTable::query()->where('name', 'bestellungen')->firstOrFail(), ['name' => 'bearbeiter', 'label' => 'Bearbeiter', 'type' => 'user']);
        $ost = $this->restrictedRole('Ost', ['kunden' => "region = 'ost'", 'bestellungen' => 'bearbeiter = user()'], ['kunden' => ['view'], 'bestellungen' => ['view']]);
        $admin = User::factory()->create()->assignRole(User::ROLE_SUPER_ADMIN);
        $this->actingAs($admin);
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $ost->id]));

        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(1)->assertSee('Eingeschränkte Ansicht (Rolle „Ost“)')->assertDontSee('Ohne gewählte Person');
        Livewire::test(DynamicDetailTable::class, ['parentTable' => 'kunden', 'parentId' => $this->ost->id, 'relationFieldId' => $this->fieldId('bestellungen', 'kunde_id')])
            ->assertSee('Eingeschränkte Ansicht (Rolle „Ost“)')
            ->assertSee('Ohne gewählte Person');

        // user() in exists(): auch dann der Satz.
        $kunden = $this->restrictedRole('Bearbeitet', ['kunden' => 'exists(bestellungen, bearbeiter = user())'], ['kunden' => ['view']]);
        $this->assertTrue(app(RoleSimulation::class)->applyRoles($admin, [(int) $kunden->id]));
        Livewire::test(DynamicDataPage::class, ['table' => 'kunden'])->assertCountTableRecords(0)->assertSee('Ohne gewählte Person');
    }
}
