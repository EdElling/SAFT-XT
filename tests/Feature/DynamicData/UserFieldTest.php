<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Documents\Templates\TemplateFields;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Import\RecordImporter;
use App\DynamicData\RecordCopier;
use App\DynamicData\Rules\MeDefault;
use App\DynamicData\UserChoices;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\User;
use App\Reports\Editor\FieldCatalog;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** B-020 Z1a: Feldtyp „Benutzer“ (Nr. 40) – Spalte, Feld-Dialog, Auswahl, Vorbelegung im Schreibweg, Liste, Filter. */
class UserFieldTest extends DynamicDataTestCase
{
    private CustomTable $kunden;

    private CustomTable $auftraege;

    private User $lehrerin;

    private User $fremd;

    private User $inaktiv;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');

        $this->kunden = $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string', 'is_required' => true],
            ['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user'],
        ]);
        $this->auftraege = $this->service()->createTable(['name' => 'auftraege', 'label' => 'Aufträge', 'export_enabled' => true], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true, 'is_searchable' => true],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']],
            ['name' => 'verantwortlich', 'label' => 'Verantwortlich', 'type' => 'user', 'is_searchable' => true, 'options' => [MeDefault::OPTION => true]],
            ['name' => 'betreuer', 'label' => 'Betreuer', 'type' => 'user', 'options' => ['copy_from' => 'kunde_id.betreuer']],
        ]);

        $role = Role::query()->create(['name' => 'Lehrpersonen', 'guard_name' => 'web', 'app_id' => $this->auftraege->app_id]);
        $other = Role::query()->create(['name' => 'Andere App', 'guard_name' => 'web', 'app_id' => null]);
        $this->lehrerin = User::factory()->create(['name' => 'Lea Lehrerin', 'email' => 'lea@example.com'])->assignRole($role);
        $this->fremd = User::factory()->create(['name' => 'Fritz Fremd']);
        $this->inaktiv = User::factory()->create(['name' => 'Ida Inaktiv', 'is_active' => false])->assignRole($role);
        unset($other);
    }

    private function field(CustomTable $table, string $name): CustomField
    {
        return $table->fields()->where('name', $name)->sole();
    }

    private function page(): Testable
    {
        return Livewire::test(DynamicDataPage::class, ['table' => 'auftraege']);
    }

    public function test_column_is_an_indexed_integer_without_foreign_key(): void
    {
        $qualified = $this->qualified('auftraege');
        $column = collect($this->appSchema()->getColumns($qualified))->firstWhere('name', 'verantwortlich');
        $field = $this->field($this->auftraege, 'verantwortlich');

        $this->assertNotNull($column);
        $this->assertStringContainsString('int', strtolower((string) $column['type_name']));
        $this->assertTrue($column['nullable']);
        $this->assertContains($field->indexName('idx'), array_column($this->appSchema()->getIndexes($qualified), 'name'));
        $this->assertSame(['cf_'.$this->field($this->auftraege, 'kunde_id')->id.'_fk'], array_column($this->appSchema()->getForeignKeys($qualified), 'name'), 'Nur die Verknüpfung hat einen Fremdschlüssel.');
    }

    public function test_options_never_unique_or_sortable_and_type_cannot_change_to_or_from_user(): void
    {
        $field = $this->service()->updateField($this->field($this->auftraege, 'verantwortlich'), ['is_unique' => true, 'is_sortable' => true, 'is_required' => true]);
        $this->assertFalse($field->is_unique);
        $this->assertFalse($field->is_sortable);
        $this->assertTrue($field->is_searchable);
        $this->assertTrue($field->is_required);
        $this->assertSame([MeDefault::OPTION => true], $field->optionsArray());

        foreach ([[$field, 'integer'], [$this->field($this->auftraege, 'titel'), 'user']] as [$changed, $type]) {
            try {
                $this->service()->updateField($changed, ['type' => $type]);
                $this->fail('Typwechsel zu oder von „Benutzer“ erwartet abgelehnt.');
            } catch (BusinessRuleException $e) {
                $this->assertStringContainsString('Benutzer', $e->getMessage());
            }
        }

        $this->expectException(BusinessRuleException::class);
        $this->service()->updateField($this->field($this->auftraege, 'betreuer'), ['options' => ['copy_from' => 'kunde_id.betreuer', MeDefault::OPTION => true]]);
    }

    public function test_write_path_prefills_the_creating_person_for_every_origin(): void
    {
        $writer = app(RecordWriter::class);
        $this->actingAs($this->lehrerin);

        $ui = $writer->create($this->auftraege, ['titel' => 'UI'], WriteOptions::ui());
        $plugin = $writer->create($this->auftraege, ['titel' => 'Plugin'], WriteOptions::plugin());
        $import = $writer->batch(fn (): DynamicRecord => DynamicRecord::forTable($this->auftraege)->create(['titel' => 'Import']), WriteOptions::import());
        $given = $writer->create($this->auftraege, ['titel' => 'Gesetzt', 'verantwortlich' => $this->fremd->id], WriteOptions::ui());

        foreach ([$ui, $plugin, $import] as $record) {
            $this->assertSame($this->lehrerin->id, $record->fresh()->getAttribute('verantwortlich'));
        }
        $this->assertSame($this->fremd->id, $given->fresh()->getAttribute('verantwortlich'), 'Ein gesetzter Wert bleibt.');
        $this->assertNull($ui->fresh()->getAttribute('betreuer'), 'Ohne Option keine Vorbelegung.');

        // Kopieren übernimmt die ID (das Feld ist nicht leer).
        $copy = app(RecordCopier::class)->copy($this->auftraege->fresh('fields'), $given->fresh(), ['titel' => 'Kopie', ...RecordCopier::values($this->auftraege->fresh('fields'), $given->fresh())])['record'];
        $this->assertSame($this->fremd->id, $copy->fresh()->getAttribute('verantwortlich'));

        // Beim Ändern wird nicht vorbelegt.
        $writer->update($ui->fresh(), ['verantwortlich' => null], WriteOptions::ui());
        $this->assertNull($ui->fresh()->getAttribute('verantwortlich'));

        // Ohne angemeldete Person bleibt das Feld leer.
        auth()->logout();
        $seed = $writer->create($this->auftraege, ['titel' => 'Seed'], WriteOptions::seed());
        $this->assertNull($seed->fresh()->getAttribute('verantwortlich'));
    }

    public function test_copy_from_master_takes_the_user_of_the_customer(): void
    {
        $this->actingAs($this->lehrerin);
        $kunde = app(RecordWriter::class)->create($this->kunden, ['name' => 'Muster AG', 'betreuer' => $this->fremd->id], WriteOptions::ui());
        $auftrag = app(RecordWriter::class)->create($this->auftraege, ['titel' => 'A', 'kunde_id' => $kunde->id], WriteOptions::ui());

        $this->assertSame($this->fremd->id, $auftrag->fresh()->getAttribute('betreuer'));
    }

    public function test_choices_are_active_users_with_a_role_of_the_app_and_the_signed_in_person(): void
    {
        $choices = app(UserChoices::class);
        $this->assertSame([$this->lehrerin->id => 'Lea Lehrerin (lea@example.com)'], $choices->options($this->auftraege));
        $this->assertSame([], $choices->options($this->auftraege, 'fritz'));
        $this->assertSame([$this->lehrerin->id], array_keys($choices->options($this->auftraege, 'LEA@')), 'Suche über die E-Mail.');

        $admin = $this->superAdmin();
        $this->actingAs($admin);
        $this->assertEqualsCanonicalizing([$this->lehrerin->id, $admin->id], array_keys($choices->options($this->auftraege)), 'Die eigene Person ist immer wählbar.');
        $this->assertTrue($choices->allows($this->auftraege, $this->lehrerin->id));
        $this->assertFalse($choices->allows($this->auftraege, $this->fremd->id), 'Ohne Rolle der App');
        $this->assertFalse($choices->allows($this->auftraege, $this->inaktiv->id), 'Inaktiv');
    }

    public function test_new_record_dialog_prefills_me_and_rejects_users_outside_the_choice(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin);

        $this->page()
            ->mountAction(TestAction::make(CreateAction::class)->table())
            ->assertSchemaStateSet(['verantwortlich' => $admin->id, 'betreuer' => null], 'mountedActionSchema0')
            ->setActionData(['titel' => 'Fremd', 'betreuer' => $this->fremd->id])
            ->callMountedAction()
            ->assertHasActionErrors(['betreuer']);

        $this->page()
            ->callAction(TestAction::make(CreateAction::class)->table(), ['titel' => 'Lea', 'verantwortlich' => $this->lehrerin->id])
            ->assertHasNoActionErrors();
        $this->assertSame($this->lehrerin->id, DynamicRecord::forTable($this->auftraege)->newQuery()->where('titel', 'Lea')->value('verantwortlich'));

        // Ein gespeicherter Wert ausserhalb der Auswahl bleibt beim Bearbeiten erhalten.
        $record = app(RecordWriter::class)->create($this->auftraege, ['titel' => 'Alt', 'betreuer' => $this->fremd->id], WriteOptions::ui());
        $this->page()
            ->callAction(TestAction::make('editRow')->table($record), ['titel' => 'Alt (geändert)'])
            ->assertHasNoActionErrors();
        $this->assertSame($this->fremd->id, $record->fresh()->getAttribute('betreuer'));
    }

    public function test_list_shows_names_and_deleted_users_filters_and_searches(): void
    {
        $writer = app(RecordWriter::class);
        $this->actingAs($this->lehrerin);
        $theirs = $writer->create($this->auftraege, ['titel' => 'Fremder', 'verantwortlich' => $this->fremd->id], WriteOptions::ui());
        $gone = User::factory()->create(['name' => 'Gina Gelöscht']);
        $deleted = $writer->create($this->auftraege, ['titel' => 'Weg', 'verantwortlich' => $gone->id], WriteOptions::ui());
        $goneId = $gone->id;
        $gone->delete();

        $admin = $this->superAdmin();
        $this->actingAs($admin);
        $mine = $writer->create($this->auftraege, ['titel' => 'Meiner'], WriteOptions::ui());
        $empty = $writer->create($this->auftraege, ['titel' => 'Leer'], WriteOptions::ui());
        $writer->update($empty->fresh(), ['verantwortlich' => null], WriteOptions::ui());

        $this->page()
            ->assertTableColumnFormattedStateSet('verantwortlich', $admin->name, $mine)
            ->assertTableColumnFormattedStateSet('verantwortlich', 'Fritz Fremd', $theirs)
            ->assertTableColumnFormattedStateSet('verantwortlich', "gelöschter Benutzer (#{$goneId})", $deleted);
        $this->assertFalse($this->page()->instance()->getTable()->getColumn('verantwortlich')->isSortable());

        $this->page()->resetTableFilters()->filterTable('verantwortlich', '__me')
            ->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs, $empty, $deleted]);
        $this->page()->resetTableFilters()->filterTable('verantwortlich', $this->fremd->id)
            ->assertCanSeeTableRecords([$theirs])->assertCanNotSeeTableRecords([$mine, $empty]);
        $this->page()->resetTableFilters()->filterTable('verantwortlich', '__empty')
            ->assertCanSeeTableRecords([$empty])->assertCanNotSeeTableRecords([$mine, $theirs]);
        $this->page()->resetTableFilters()->filterTable('verantwortlich', '__filled')
            ->assertCanSeeTableRecords([$mine, $theirs, $deleted])->assertCanNotSeeTableRecords([$empty]);
        $this->page()->resetTableFilters()->filterTable('created_by', '__me')
            ->assertCanSeeTableRecords([$mine, $empty])->assertCanNotSeeTableRecords([$theirs, $deleted]);

        $this->page()->resetTableFilters()->searchTable('fritz')
            ->assertCanSeeTableRecords([$theirs])->assertCanNotSeeTableRecords([$mine, $empty]);
        $this->page()->resetTableFilters()->searchTable('Meiner')->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
    }

    public function test_export_shows_names(): void
    {
        Storage::fake('local');
        $this->actingAs($this->lehrerin);
        app(RecordWriter::class)->create($this->auftraege, ['titel' => 'Export'], WriteOptions::ui());
        $this->actingAs($this->superAdmin());

        $download = $this->page()->callAction(TestAction::make('export_csv')->table())->effects['download'] ?? null;
        $this->assertNotNull($download);
        $this->assertStringContainsString('Lea Lehrerin', base64_decode($download['content']));
    }

    public function test_formulas_reject_user_fields(): void
    {
        $this->expectException(FormulaException::class);
        $this->expectExceptionMessage('Benutzer-Feld');

        $this->service()->addField($this->auftraege, ['name' => 'meins', 'label' => 'Meins', 'type' => 'computed', 'options' => ['result' => 'integer', 'formula' => 'if(verantwortlich = 1, 1, 0)']]);
    }

    public function test_import_reports_and_documents_leave_user_fields_out_until_z1b(): void
    {
        $names = static fn (iterable $fields): array => collect($fields)->map(static fn (CustomField $f): string => $f->name)->values()->all();

        $this->assertNotContains('verantwortlich', $names(app(RecordImporter::class)->fields($this->auftraege)));
        $this->assertNotContains('verantwortlich', $names(TemplateFields::fields($this->auftraege)));

        $admin = $this->superAdmin();
        $labels = array_column(app(FieldCatalog::class)->entries($this->auftraege->id, $admin), 'field');
        $this->assertNotContains('verantwortlich', $names($labels));
        $this->assertContains('titel', $names($labels));
    }
}
