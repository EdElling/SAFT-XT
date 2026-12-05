<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Models\CustomField;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Support\Translations;
use Illuminate\Support\Facades\DB;

/**
 * Einfache Texte der Wertelisten werden Objekte je Sprache (B-194 E1, I18N.md 5.4): Migration 108 für den Bestand,
 * Normalizer und Translations::clean für alles Neue. Läuft auch auf MySQL und MariaDB (phpunit.mysql.xml, phpunit.mariadb.xml).
 */
class PlainOptionLabelsTest extends DynamicDataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
    }

    private function rawOptions(CustomField $field): array
    {
        return (array) json_decode((string) DB::table('custom_fields')->where('id', $field->id)->value('options'), true);
    }

    public function test_migration_turns_plain_labels_into_the_default_language_and_keeps_objects(): void
    {
        $table = $this->service()->createTable(['name' => 'status_test'], [['name' => 'status', 'type' => 'select', 'options' => ['options' => ['offen', ['value' => 'zu', 'label' => ['en' => 'Closed']]]]]]);
        $field = $table->fields()->where('name', 'status')->sole();
        $options = $this->rawOptions($field);
        $options['options'][0]['label'] = 'Offen';
        $options['options'][] = ['value' => 'leer', 'label' => ''];
        DB::table('custom_fields')->where('id', $field->id)->update(['options' => json_encode($options)]);

        $settings = app(AppSettings::class);
        $settings->locale_default = 'en';
        $settings->save();

        (require database_path('migrations/0001_01_01_000108_translate_plain_option_labels.php'))->up();

        $labels = array_column($this->rawOptions($field)['options'], 'label');
        $this->assertSame([['en' => 'Offen'], ['en' => 'Closed'], []], $labels);

        // Ein zweiter Lauf ändert nichts mehr.
        (require database_path('migrations/0001_01_01_000108_translate_plain_option_labels.php'))->up();
        $this->assertSame($labels, array_column($this->rawOptions($field)['options'], 'label'));
    }

    public function test_normalizers_write_objects_only_and_a_change_of_the_default_keeps_the_meaning(): void
    {
        $table = $this->service()->createTable(['name' => 'objekt_test'], [
            ['name' => 'ohne_label', 'type' => 'string'],
            ['name' => 'status', 'type' => 'select', 'options' => ['options' => ['offen', ['value' => 'zu', 'label' => 'Geschlossen']]]],
        ]);

        $this->assertSame(['de' => 'ohne_label'], $table->fields()->where('name', 'ohne_label')->sole()->getTranslations('label'));
        $this->assertSame(['de' => 'objekt_test'], $table->getTranslations('label'));
        $status = $table->fields()->where('name', 'status')->sole();
        $this->assertSame([['de' => 'offen'], ['de' => 'Geschlossen']], array_column($this->rawOptions($status)['options'], 'label'));

        $settings = app(AppSettings::class);
        $settings->locale_default = 'en';
        $settings->save();
        $this->assertSame('en', AppLocale::default());

        // Der deutsche Text bleibt deutsch und erscheint auf Englisch über die Kette.
        app()->setLocale('en');
        $this->assertSame('Geschlossen', Translations::pick($this->rawOptions($status)['options'][1]['label']));
        $this->assertSame(['en' => 'New'], Translations::clean('New'));
        $this->assertSame([], Translations::clean('  '));
        $this->assertSame(['de' => 'Alt', 'en' => 'Old'], Translations::clean(['de' => ' Alt ', 'en' => 'Old', 'Deutsch' => 'Kein Sprachschlüssel', 'fr' => '']));
        $this->assertSame(['en' => 'Plain'], Translations::perLocale('Plain'));
        $this->assertSame('Plain', Translations::pick('Plain'), 'Ein einfacher Text gilt als der Text selbst.');
        $this->assertSame('-', Translations::pick([], '-'));
    }
}
