<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Bulk\BulkChange;
use App\DynamicData\Bulk\BulkFormula;
use App\DynamicData\Bulk\BulkPreview;
use App\DynamicData\DataPermissions;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Models\WorkItem;
use App\Work\Types\BulkRecordsWork;
use App\Work\WorkService;
use Tests\Support\CoversReadSite;

/**
 * Felder des Haupt-Datensatzes in der Formel einer Sammeländerung (B-166 E2, FORMULA_SPEC Abschnitt 15, BULK_EDIT.md
 * §12 Frage 7): gelesen im Namen der Person, ein nicht sichtbarer Haupt-Datensatz ist leer, im Baum kein Feld, das die
 * Sammeländerung ändert.
 */
#[CoversReadSite('app/DynamicData/Bulk/BulkFormula.php')]
class BulkMasterFieldTest extends DynamicDataTestCase
{
    private CustomTable $courses;

    /** @var array<string, int> */
    private array $kinds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin());

        $this->service()->createTable(['name' => 'kursarten', 'label' => 'Kursarten'], [
            ['name' => 'bezeichnung', 'label' => 'Bezeichnung', 'type' => 'string'],
            ['name' => 'tarif', 'label' => 'Tarif', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->courses = $this->service()->createTable(['name' => 'kurse', 'label' => 'Kurse'], [
            ['name' => 'bezeichnung', 'label' => 'Bezeichnung', 'type' => 'string', 'show_in_table' => true],
            ['name' => 'kursart', 'label' => 'Kursart', 'type' => 'relation', 'options' => ['table' => 'kursarten', 'display_field' => 'bezeichnung']],
            ['name' => 'lektionen', 'label' => 'Lektionen', 'type' => 'integer'],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);

        foreach (['Einzel' => 100, 'Gruppe' => 200] as $name => $tarif) {
            $this->kinds[$name] = (int) DynamicRecord::forTableName('kursarten')->create(['bezeichnung' => $name, 'tarif' => $tarif])->getKey();
        }
    }

    /** @return list<int> */
    private function seedCourses(array $kinds): array
    {
        return array_map(fn (?string $kind): int => (int) DynamicRecord::forTableName('kurse')->create([
            'bezeichnung' => 'Kurs '.($kind ?? 'ohne'),
            'kursart' => $kind === null ? null : $this->kinds[$kind],
            'lektionen' => 3,
        ])->getKey(), $kinds);
    }

    /** @param  list<int>  $ids */
    private function bulk(CustomTable $table, array $changes, array $ids): WorkItem
    {
        return app(WorkService::class)->startAndDrive(BulkRecordsWork::KEY, [
            'table_id' => $table->id, 'changes' => $changes, 'locked' => [], 'record_ids' => $ids, 'dry_run' => false,
        ], auth()->user());
    }

    /** @return array<int, string|null> */
    private function amounts(): array
    {
        return DynamicRecord::forTableName('kurse')->newQuery()->withoutRowAccess()->orderBy('id')->pluck('betrag', 'id')
            ->map(static fn (mixed $v): ?string => $v === null ? null : (string) $v)->all();
    }

    public function test_formula_reads_fields_of_the_master_record_and_skips_an_empty_link(): void
    {
        $ids = $this->seedCourses(['Einzel', 'Gruppe', null]);
        $changes = ['betrag' => ['op' => 'formula', 'formula' => 'kursart.tarif * lektionen']];

        $preview = BulkPreview::for(BulkChange::fromArray($this->courses, $changes), $ids);
        $this->assertSame(['changing' => 2, 'unchanged' => 0, 'skipped' => 1, 'failed' => 0], $preview->counts);
        $this->assertSame(['betrag' => '300.00'], $preview->examples[0]['after']);

        $item = $this->bulk($this->courses, $changes, $ids);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(['300.00', '600.00', null], array_values($this->amounts()));
    }

    public function test_a_master_record_the_person_does_not_see_counts_as_empty(): void
    {
        $ids = $this->seedCourses(['Einzel', 'Gruppe']);
        $role = Role::query()->create(['name' => 'Kurse', 'guard_name' => 'web']);
        $role->givePermissionTo([DataPermissions::name('kurse', 'view'), DataPermissions::name('kurse', 'update'), DataPermissions::name('kursarten', 'view')]);
        $kinds = CustomTable::query()->where('name', 'kursarten')->firstOrFail();
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $kinds->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('tarif < 150', $kinds->fresh('fields'))]);
        $person = User::factory()->create();
        $person->assignRole($role);
        $this->actingAs($person->fresh());

        $item = $this->bulk($this->courses, ['betrag' => ['op' => 'formula', 'formula' => 'kursart.tarif * lektionen']], $ids);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(['300.00', null], array_values($this->amounts()), 'Die Gruppe sieht die Person nicht: übersprungen.');
    }

    public function test_a_table_the_person_may_not_view_is_rejected(): void
    {
        $ids = $this->seedCourses(['Einzel']);
        $this->actingAs($this->userWithPermissions(['data.kurse.view', 'data.kurse.update']));

        $item = $this->bulk($this->courses, ['betrag' => ['op' => 'formula', 'formula' => 'kursart.tarif * lektionen']], $ids);

        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('„kursart.tarif“: Sie dürfen die Tabelle dieser Verknüpfung nicht sehen.', (string) $item->message);
        $this->assertSame([null], array_values($this->amounts()));
    }

    public function test_a_tree_may_not_read_a_field_the_bulk_edit_changes(): void
    {
        $staff = $this->service()->createTable(['name' => 'mitarbeitende', 'label' => 'Mitarbeitende'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string', 'show_in_table' => true],
            ['name' => 'vorgesetzt', 'label' => 'Vorgesetzt', 'type' => 'relation', 'options' => ['table' => 'mitarbeitende', 'display_field' => 'name']],
            ['name' => 'lohn', 'label' => 'Lohn', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'bonus', 'label' => 'Bonus', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $boss = DynamicRecord::forTableName('mitarbeitende')->create(['name' => 'Chefin', 'lohn' => 9000]);
        $worker = DynamicRecord::forTableName('mitarbeitende')->create(['name' => 'Mitarbeiter', 'vorgesetzt' => $boss->getKey(), 'lohn' => 5000]);
        $ids = [(int) $boss->getKey(), (int) $worker->getKey()];

        // Der Wert des Haupt-Datensatzes hinge von der Reihenfolge ab, in der die Sammeländerung schreibt.
        $item = $this->bulk($staff, ['lohn' => ['op' => 'formula', 'formula' => 'coalesce(vorgesetzt.lohn, lohn) * 1']], $ids);
        $this->assertSame(WorkItem::FAILED, $item->status);
        $this->assertStringContainsString('„vorgesetzt.lohn“ liest ein Feld, das diese Sammeländerung ändert', (string) $item->message);

        // Ein anderes Feld des Vorgesetzten zu lesen ist erlaubt.
        $item = $this->bulk($staff, ['bonus' => ['op' => 'formula', 'formula' => 'vorgesetzt.lohn * 0.1']], $ids);
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([null, '900.00'], DynamicRecord::forTableName('mitarbeitende')->newQuery()->orderBy('id')->pluck('bonus')->map(static fn (mixed $v): ?string => $v === null ? null : (string) $v)->all());

        // Ändert ein anderes Feld derselben Sammeländerung das gelesene, gilt dasselbe.
        $this->expectException(FormulaException::class);
        BulkFormula::compile($staff->fresh('fields'), 'vorgesetzt.lohn * 0.1', changing: ['bonus', 'lohn']);
    }
}
