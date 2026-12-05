<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Schema\FieldDefinitionNormalizer;
use App\Filament\Pages\DynamicDataPage;
use App\Models\CustomField;
use App\Models\DynamicRecord;
use App\Plugins\Context\SchemaExporter;
use App\Plugins\Context\SchemaImporter;
use App\Plugins\Context\SchemaMarkdown;
use App\Reports\Editor\FieldCatalog;
use App\Settings\AppSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Field;
use Livewire\Livewire;

/**
 * Feldbeschreibung (B-172, AI_AGENTS.md V15): optionaler Text je Sprache neben der Bezeichnung. Hilfetext im Formular
 * und Semantik im Datenmodell der Assistenten, im Entwickler-Kontext und in der App-Definition.
 */
class FieldDescriptionTest extends DynamicDataTestCase
{
    private const string PAID = 'Datum der Zahlung, nicht des Belegs';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $settings = app(AppSettings::class);
        $settings->locales_active = ['de', 'en'];
        $settings->save();
        $this->actingAs($this->superAdmin());
    }

    private function payments(): CustomField
    {
        $table = $this->service()->createTable(['app_id' => self::ensureTestApp()->id, 'name' => 'zahlungen', 'label' => 'Zahlungen'], [
            ['name' => 'datum', 'label' => 'Datum', 'description' => ['de' => self::PAID, 'en' => 'Date of payment', 'es' => 'Fecha del pago'], 'type' => 'date'],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal'],
            ['name' => 'doppelt', 'label' => 'Doppelt', 'description' => 'Betrag mal zwei', 'type' => 'computed', 'options' => ['formula' => 'betrag * 2']],
        ]);

        return $table->fields()->where('name', 'datum')->sole();
    }

    public function test_the_description_is_stored_per_language_and_a_form_keeps_the_languages_it_does_not_show(): void
    {
        $field = $this->payments();

        $this->assertEquals(['de' => self::PAID, 'en' => 'Date of payment', 'es' => 'Fecha del pago'], $field->getTranslations('description'));
        $this->assertSame([], $field->custom_table->fields()->where('name', 'betrag')->sole()->getTranslations('description'), 'Ohne Angabe keine Beschreibung.');

        // Andere Änderungen lassen die Beschreibung stehen.
        $field = $this->service()->updateField($field, ['label' => ['de' => 'Zahldatum']]);
        $this->assertSame(self::PAID, $field->refresh()->getTranslation('description', 'de'));

        // Das Formular schickt nur die aktiven Sprachen: Englisch geleert, Spanisch bleibt.
        $field = $this->service()->updateField($field, ['description' => ['de' => 'Tag der Zahlung', 'en' => '']]);
        $this->assertEquals(['de' => 'Tag der Zahlung', 'es' => 'Fecha del pago'], $field->refresh()->getTranslations('description'));

        // Alle aktiven Sprachen geleert: Die nicht gezeigte bleibt, im Formular steht kein Hilfetext mehr.
        $field = $this->service()->updateField($field, ['description' => ['de' => '', 'en' => '']]);
        $this->assertEquals(['es' => 'Fecha del pago'], $field->refresh()->getTranslations('description'));
    }

    public function test_the_description_is_cut_to_its_maximum_length(): void
    {
        $field = $this->service()->updateField($this->payments(), ['description' => ['de' => str_repeat('ä', FieldDefinitionNormalizer::MAX_DESCRIPTION_LENGTH + 20)]]);

        $this->assertSame(FieldDefinitionNormalizer::MAX_DESCRIPTION_LENGTH, mb_strlen($field->refresh()->getTranslation('description', 'de')));
    }

    /** Hilfetext eines Formularfelds, wie er unter dem Feld steht ('' = keiner). */
    private static function helperText(Field $field): string
    {
        return (string) $field->getChildSchema(Field::BELOW_CONTENT_SCHEMA_KEY)?->toHtml();
    }

    public function test_the_record_form_shows_the_description_below_the_field(): void
    {
        $this->payments();
        $record = DynamicRecord::forTableName('zahlungen')->create(['betrag' => 10]);

        Livewire::test(DynamicDataPage::class, ['table' => 'zahlungen'])
            ->mountAction(TestAction::make('editRow')->table($record))
            ->assertFormFieldExists('datum', 'mountedActionSchema0', static fn (Field $field): bool => str_contains(self::helperText($field), self::PAID))
            ->assertFormFieldExists('betrag', 'mountedActionSchema0', static fn (Field $field): bool => self::helperText($field) === '')
            // Berechnetes Feld: Beschreibung vor der Formel.
            ->assertFormFieldExists('doppelt', 'mountedActionSchema0', static fn (Field $field): bool => str_contains(self::helperText($field), 'Betrag mal zwei · = betrag * 2'));
    }

    public function test_schema_export_markdown_and_import_carry_the_description(): void
    {
        $this->payments();
        $schema = app(SchemaExporter::class)->export();
        $table = collect($schema['tables'])->firstWhere('name', 'zahlungen');
        $fields = collect($table['fields'])->keyBy('name');

        $this->assertEquals(['de' => self::PAID, 'en' => 'Date of payment', 'es' => 'Fecha del pago'], $fields['datum']['description']);
        $this->assertNull($fields['betrag']['description']);
        $this->assertStringContainsString(self::PAID, app(SchemaMarkdown::class)->tables($schema));

        // Dieselbe Definition unter anderem Namen anlegen (wie beim Installieren einer App).
        $copy = json_decode((string) json_encode([...$table, 'name' => 'zahlungen_kopie']), true);
        $created = app(SchemaImporter::class)->import(['format' => SchemaExporter::FORMAT, 'tables' => [$copy]], app: self::ensureTestApp());

        $this->assertEquals($fields['datum']['description'], $created['zahlungen_kopie']->fields()->where('name', 'datum')->sole()->getTranslations('description'));
        $this->assertSame('Betrag mal zwei', $created['zahlungen_kopie']->fields()->where('name', 'doppelt')->sole()->getTranslation('description', 'de'));
    }

    public function test_the_report_assistant_reads_the_description_and_the_editor_does_not(): void
    {
        $field = $this->payments();
        $fields = fn (bool $forAssistant): array => collect(collect(app(FieldCatalog::class)->structure(auth()->user(), $forAssistant))->firstWhere('label', 'Zahlungen')['fields'])->keyBy('id')->all();

        $this->assertSame(self::PAID, $fields(true)[$field->id]['description']);
        $this->assertArrayNotHasKey('description', $fields(true)[$this->fieldId('zahlungen', 'betrag')], 'Leere Beschreibungen gehen nicht mit.');
        $this->assertArrayNotHasKey('description', $fields(false)[$field->id]);
    }
}
