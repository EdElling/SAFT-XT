<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\CustomTableLookup;
use App\Filament\Resources\CustomTables\Pages\EditCustomTable;
use App\Filament\Resources\CustomTables\RelationManagers\CustomFieldsRelationManager;
use App\Models\CustomTable;
use App\Plugins\Api\Saft;
use App\Plugins\Context\SchemaExporter;
use App\Plugins\Context\SchemaImporter;
use App\Plugins\Context\SchemaMarkdown;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * Kennzeichnung „personenbezogen“ je Tabelle (B-215, ARCHITECTURE Nr. 62): Vorbelegung bei einem Feld vom Typ
 * „Benutzer“, Schlüssel `personal` in saft-schema/1 hin und zurück, Plugin-API.
 */
class PersonalTablesTest extends DynamicDataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->superAdmin());
    }

    private function table(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return CustomTable::query()->where('name', $name)->sole();
    }

    public function test_a_user_field_marks_a_new_table_unless_stated_otherwise_and_the_flag_survives_updates(): void
    {
        $this->service()->createTable(['name' => 'kontakte', 'label' => 'Kontakte'], [['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user']]);
        $this->service()->createTable(['name' => 'konten', 'label' => 'Konten', 'personal' => false], [['name' => 'inhaber', 'label' => 'Inhaber', 'type' => 'user']]);
        $this->service()->createTable(['name' => 'raeume', 'label' => 'Räume'], [['name' => 'plaetze', 'label' => 'Plätze', 'type' => 'integer']]);

        $this->assertSame([true, false, false], array_map(fn (string $n): bool => $this->table($n)->isPersonal(), ['kontakte', 'konten', 'raeume']));

        $this->service()->updateTable($this->table('raeume'), ['is_personal' => true]);
        $this->service()->updateTable($this->table('raeume'), ['label' => ['de' => 'Zimmer']]);
        $this->assertTrue($this->table('raeume')->isPersonal(), 'Andere Änderungen behalten die Kennzeichnung.');
        $this->assertTrue(Saft::table('raeume')->isPersonal());

        $this->service()->updateTable($this->table('kontakte'), ['personal' => false]);
        $this->assertFalse(Saft::table('kontakte')->isPersonal());
    }

    public function test_the_first_user_field_added_in_the_designer_marks_the_table(): void
    {
        $this->service()->createTable(['name' => 'raeume', 'label' => 'Räume'], [['name' => 'plaetze', 'label' => 'Plätze', 'type' => 'integer']]);

        Livewire::test(CustomFieldsRelationManager::class, ['ownerRecord' => $this->table('raeume'), 'pageClass' => EditCustomTable::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['label' => ['de' => 'Verantwortlich'], 'name' => 'verantwortlich', 'type' => 'user'])
            ->assertHasNoFormErrors()
            ->assertNotified(__('tables.form.personal_switched_on'));

        $this->assertTrue($this->table('raeume')->isPersonal());
    }

    public function test_schema_export_and_import_carry_the_flag(): void
    {
        $this->service()->createTable(['name' => 'kontakte', 'label' => 'Kontakte', 'personal' => true], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $this->service()->createTable(['name' => 'konten', 'label' => 'Konten', 'personal' => false], [['name' => 'inhaber', 'label' => 'Inhaber', 'type' => 'user']]);
        $this->service()->createTable(['name' => 'raeume', 'label' => 'Räume'], [['name' => 'plaetze', 'label' => 'Plätze', 'type' => 'integer']]);

        $schema = app(SchemaExporter::class)->export(['kontakte', 'konten', 'raeume']);
        $tables = collect($schema['tables'])->keyBy('name');

        $this->assertTrue($tables['kontakte']['personal']);
        $this->assertFalse($tables['konten']['personal'], 'Tabelle mit Benutzer-Feld ohne Kennzeichnung ausdrücklich false');
        $this->assertArrayNotHasKey('personal', $tables['raeume'], 'nur wenn gesetzt');
        $this->assertStringContainsString('Personal data', app(SchemaMarkdown::class)->markdown($schema));

        // In eine andere App einlesen: Benutzer-Felder kommen erst in einem späteren Durchgang, die Angabe bleibt.
        $copy = $schema;
        $copy['tables'] = array_map(static fn (array $t): array => [...$t, 'name' => $t['name'].'_neu'], $schema['tables']);
        app(SchemaImporter::class)->import($copy);

        $this->assertSame([true, false, false], array_map(fn (string $n): bool => $this->table($n.'_neu')->isPersonal(), ['kontakte', 'konten', 'raeume']));
    }
}
