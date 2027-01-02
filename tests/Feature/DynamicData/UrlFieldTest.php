<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Apps\Definition\AppDefinition;
use App\DynamicData\DataMenu;
use App\DynamicData\Ui\UrlLink;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\Reports\Pages\ViewReport;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Report;
use App\Models\WorkItem;
use App\Plugins\Api\Saft;
use App\Work\Types\BulkRecordsWork;
use App\Work\WorkService;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** Feldtyp URL (B-254): geprüft beim Speichern, als Link angezeigt, unsichere Werte nie als Link. */
class UrlFieldTest extends DynamicDataTestCase
{
    private const string LONG = 'https://firma.example/sites/projekte/2027/umbau-nord/unterlagen';

    private CustomTable $vorhaben;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->vorhaben = $this->service()->createTable(['name' => 'vorhaben', 'label' => 'Vorhaben', 'bulk_edit_enabled' => true], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'ordner', 'label' => 'Ordner', 'type' => 'url', 'is_searchable' => true, 'is_sortable' => true],
            ['name' => 'alt', 'label' => 'Alte Adresse', 'type' => 'string', 'options' => ['length' => 500], 'validation_rules' => ['url' => true]],
        ]);
        $this->actingAs($this->superAdmin());
    }

    private function field(string $name = 'ordner'): CustomField
    {
        return $this->vorhaben->fields()->where('name', $name)->sole();
    }

    /** Datensatz an jeder Prüfung vorbei, wie ein Altwert in der Datenbank. */
    private function stored(string $column, ?string $value, string $title = 'Umbau'): DynamicRecord
    {
        $record = DynamicRecord::forTable($this->vorhaben)->create(['titel' => $title]);
        $table = $record->getConnection()->table($record->getTable());
        $table->where('id', $record->getKey())->update([$column => $value]);

        return $record->refresh();
    }

    private function page(): Testable
    {
        return Livewire::test(DynamicDataPage::class, ['table' => 'vorhaben']);
    }

    /** @param  list<string>  $fields */
    private function report(array $fields): Testable
    {
        $report = Report::query()->create(['name' => 'Ordner', 'owner_id' => auth()->id(), 'definition' => [
            'base' => $this->vorhaben->id,
            'fields' => array_map(fn (string $name, int $i): array => ['key' => 'f'.$i, 'path' => [], 'field' => $this->field($name)->id], $fields, array_keys($fields)),
        ]]);

        return Livewire::test(ViewReport::class, ['record' => $report->id]);
    }

    public function test_type_has_its_own_default_length_and_behaves_like_text(): void
    {
        $this->assertSame(['length' => 500], $this->field()->optionsArray());
        $this->assertTrue($this->field()->is_searchable);
        $this->assertTrue($this->field()->is_sortable);

        $a = $this->stored('ordner', self::LONG, 'Nord');
        $this->stored('ordner', 'https://andere.example', 'Süd');
        $this->stored('ordner', null, 'Leer');

        $this->page()->searchTable('umbau-nord')->assertCanSeeTableRecords([$a])->assertCountTableRecords(1);
        $this->page()->searchTable('')->filterTable('ordner', ['value' => 'ANDERE'])->assertCountTableRecords(1);
        $this->page()->filterTable('ordner', ['content' => '__empty'])->assertCountTableRecords(1);
    }

    public function test_form_rejects_unsafe_addresses_with_a_message_and_stores_valid_ones(): void
    {
        $form = $this->page()->mountAction(TestAction::make(CreateAction::class)->table());

        $form->setActionData(['titel' => 'A', 'ordner' => 'javascript://x/%0aalert(1)'])->callMountedAction()
            ->assertHasActionErrors(['ordner']);
        $this->assertSame('Die Adresse muss mit https:// oder http:// beginnen.', $form->errors()->first());
        $form->setActionData(['ordner' => '\\\\server\\akten'])->callMountedAction()->assertHasActionErrors(['ordner']);
        $this->assertSame(0, DynamicRecord::forTable($this->vorhaben)->newQuery()->count());

        $form->setActionData(['ordner' => ' '.self::LONG.' '])->callMountedAction()->assertHasNoActionErrors();
        $this->assertSame(self::LONG, DynamicRecord::forTable($this->vorhaben)->newQuery()->sole()->getAttribute('ordner'));
    }

    public function test_plugins_import_and_bulk_edit_use_the_same_check(): void
    {
        try {
            Saft::table('vorhaben')->create(['titel' => 'Plugin', 'ordner' => 'file:///srv']);
            $this->fail('Ohne Meldung gespeichert.');
        } catch (ValidationException|BusinessRuleException $e) {
            $this->assertStringContainsString('Textfeld', $e->getMessage());
        }

        $path = (string) tempnam(sys_get_temp_dir(), 'saft-test-');
        file_put_contents($path, "Titel;Ordner\nImport;www.example.com\n");
        $this->importRecords($this->vorhaben, $path, 'a.csv');
        $this->assertSame(0, DynamicRecord::forTable($this->vorhaben)->newQuery()->count());

        file_put_contents($path, "Titel;Ordner\nImport;https://example.com/a\n");
        $this->assertSame(WorkItem::DONE, $this->importRecords($this->vorhaben, $path, 'a.csv')->status);
        unlink($path);
        $record = DynamicRecord::forTable($this->vorhaben)->newQuery()->sole();

        $bulk = fn (string $replace): WorkItem => app(WorkService::class)->startAndDrive(BulkRecordsWork::KEY, [
            'table_id' => $this->vorhaben->id, 'changes' => ['ordner' => ['op' => 'replace', 'search' => 'https', 'replace' => $replace]],
            'locked' => [], 'record_ids' => [$record->getKey()], 'dry_run' => false,
        ], auth()->user());

        $bulk('ftp');
        $this->assertSame('https://example.com/a', $record->refresh()->getAttribute('ordner'));
        $bulk('http');
        $this->assertSame('http://example.com/a', $record->refresh()->getAttribute('ordner'));
    }

    public function test_list_and_details_show_the_address_as_link_in_a_new_tab(): void
    {
        $record = $this->stored('ordner', self::LONG);

        $this->page()
            ->assertSeeHtml('href="'.self::LONG.'" target="_blank"')
            ->assertSee('https://firma.example/sites/projekte/20…')
            ->mountAction(TestAction::make('details')->table($record))
            ->assertMountedActionModalSeeHtml('<a href="'.self::LONG.'" target="_blank" rel="noopener noreferrer" class="saft-url-link">'.self::LONG.'</a>');
    }

    public function test_link_text_replaces_the_address_in_the_language_of_the_person(): void
    {
        $this->service()->updateField($this->field(), ['options' => ['length' => 500, UrlLink::TEXT_OPTION => ['de' => 'Ordner <b>öffnen</b>', 'en' => 'Open folder', 'rm' => 'Avrir']]]);
        $field = $this->field();
        $this->assertSame('Ordner <b>öffnen</b>', UrlLink::text($field, self::LONG));
        $this->assertStringContainsString('title="'.self::LONG.'">Ordner &lt;b&gt;öffnen&lt;/b&gt;</a>', (string) UrlLink::html($field, self::LONG));
        $this->assertSame('javascript:alert(1)', UrlLink::text($field, 'javascript:alert(1)'), 'Linktext nur bei einem Link.');

        app()->setLocale('en');
        $this->assertSame('Open folder', UrlLink::text($field, self::LONG));

        $this->service()->updateField($field, ['options' => ['length' => 500, UrlLink::TEXT_OPTION => ['de' => 'Öffnen']]]);
        $text = $this->field()->optionsArray()[UrlLink::TEXT_OPTION];
        $this->assertSame('Öffnen', $text['de']);
        $this->assertSame('Avrir', $text['rm'], 'Sprachen, die das Formular nicht zeigt, bleiben.');
        $this->assertArrayNotHasKey('en', $text);
    }

    public function test_unsafe_stored_values_are_text_everywhere(): void
    {
        $unsafe = 'javascript://x/%0aalert(1)';
        $record = $this->stored('ordner', $unsafe);

        $this->page()->assertSee($unsafe)->assertDontSeeHtml('href="javascript')
            ->mountAction(TestAction::make('details')->table($record))
            ->assertMountedActionModalSee($unsafe)->assertMountedActionModalDontSeeHtml('href="javascript');
        $this->page()->mountAction(TestAction::make('editRow')->table($record))->assertSchemaStateSet(['ordner' => $unsafe], 'mountedActionSchema0')->assertDontSeeHtml('href="javascript');
        $this->report(['titel', 'ordner'])->assertSee($unsafe)->assertDontSeeHtml('href="javascript');
    }

    public function test_preview_of_a_linked_record_shows_the_link(): void
    {
        $record = $this->stored('ordner', self::LONG);
        $this->service()->createTable(['name' => 'schritte', 'label' => 'Schritte'], [
            ['name' => 'vorhaben_id', 'label' => 'Vorhaben', 'type' => 'relation', 'options' => ['table' => 'vorhaben', 'display_field' => 'titel']],
        ]);
        $step = DynamicRecord::forTableName('schritte')->create(['vorhaben_id' => $record->getKey()]);
        (new DataMenu)->ensure($this->vorhaben);

        Livewire::test(DynamicDataPage::class, ['table' => 'schritte'])
            ->mountAction(TestAction::make('preview_vorhaben_id')->table($step))
            ->assertMountedActionModalSeeHtml('<a href="'.self::LONG.'" target="_blank" rel="noopener noreferrer"');
    }

    public function test_report_links_the_address_and_keeps_the_link_to_the_record(): void
    {
        $record = $this->stored('ordner', self::LONG);
        $link = 'href="'.e(DynamicDataPage::urlFor('vorhaben', $record->getKey())).'" class="record-link"';

        $this->report(['ordner', 'titel'])->assertSeeHtml('<a href="'.self::LONG.'" target="_blank" rel="noopener noreferrer"')->assertSeeHtml($link.'>Umbau</a>');
        $this->report(['ordner'])->assertSeeHtml('<a href="'.self::LONG.'" target="_blank"')->assertSeeHtml($link.' title="Datensatz öffnen"');
    }

    public function test_text_becomes_url_only_when_all_values_are_valid_and_back_at_any_time(): void
    {
        $bad = $this->stored('alt', 'www.example.com');
        $good = $this->stored('alt', self::LONG);

        try {
            $this->service()->updateField($this->field('alt'), ['type' => 'url']);
            $this->fail('Trotz ungültiger Adresse umgestellt.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('1 Wert ist keine gültige Webadresse (Datensatz #'.$bad->getKey().')', $e->getMessage());
        }
        $this->assertSame('string', $this->field('alt')->type->value);

        $bad->delete();
        $this->service()->updateField($this->field('alt'), ['type' => 'url']);
        $this->assertSame(self::LONG, $good->refresh()->getAttribute('alt'));
        $this->assertSame([], (array) $this->field('alt')->validation_rules);

        DB::connection('app_data')->table($good->getTable())->where('id', $good->getKey())->update(['alt' => 'kein Link']);
        $this->service()->updateField($this->field('alt'), ['type' => 'string']);
        $this->assertSame('kein Link', $good->refresh()->getAttribute('alt'));
    }

    public function test_app_package_carries_type_and_link_text_and_names_the_minimum_version(): void
    {
        $this->service()->updateField($this->field(), ['options' => ['length' => 300, UrlLink::TEXT_OPTION => ['de' => 'Öffnen']]]);
        $definition = app(AppDefinition::class)->build($this->vorhaben->refresh()->app, AppDefinition::PARTS, auth()->user());

        $field = collect($definition['tables'])->firstWhere('name', 'vorhaben')['fields'];
        $field = collect($field)->firstWhere('name', 'ordner');
        $this->assertSame('url', $field['type']);
        $this->assertEquals(['length' => 300, UrlLink::TEXT_OPTION => ['de' => 'Öffnen']], $field['options']);
        $this->assertSame('0.20.0', $definition['app']['saft_min']);
    }
}
