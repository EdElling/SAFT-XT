<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Rules\TableRuleNormalizer;
use App\Settings\AppSettings;
use App\Support\Translations;

/**
 * Unbekannte und inaktive Sprachen bleiben beim Speichern (B-194 E3, I18N.md 5.2): Formulare zeigen nur die aktiven
 * Sprachen und schicken nur diese; alles Übrige bleibt aus dem alten Stand. Aktiv sind hier Deutsch und Englisch,
 * Französisch ist verfügbar, aber abgeschaltet, Spanisch kennt die Installation nicht.
 */
class KeptTranslationsTest extends DynamicDataTestCase
{
    private const array ALL = ['de' => 'Alt', 'en' => 'Old', 'fr' => 'Ancien', 'es' => 'Viejo'];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $settings = app(AppSettings::class);
        $settings->locales_active = ['de', 'en'];
        $settings->save();
    }

    public function test_clean_checks_the_form_of_the_key_not_the_list_of_languages(): void
    {
        $this->assertSame(
            ['de' => 'Alt', 'es' => 'Viejo', 'pt_BR' => 'Velho'],
            Translations::clean(['de' => ' Alt ', 'es' => 'Viejo', 'pt_BR' => 'Velho', 'fr' => '', 'Deutsch' => 'x', 'd' => 'x', 0 => 'x']),
        );
    }

    public function test_a_form_replaces_the_shown_languages_and_keeps_the_others(): void
    {
        $table = $this->service()->createTable(['name' => 'sprach_test', 'label' => self::ALL, 'description' => self::ALL], [['name' => 'titel', 'label' => self::ALL, 'type' => 'string']]);
        $this->assertEquals(self::ALL, $table->getTranslations('label'), 'Beim Anlegen bleibt jede Sprache.');

        // Das Formular schickt nur die aktiven Sprachen; eine geleerte ist gelöscht.
        $table = $this->service()->updateTable($table, ['label' => ['de' => 'Neu', 'en' => null], 'description' => ['de' => null, 'en' => null]]);
        $field = $this->service()->updateField($table->fields()->sole(), ['label' => ['de' => 'Neu', 'en' => 'New']]);

        $this->assertEquals(['de' => 'Neu', 'fr' => 'Ancien', 'es' => 'Viejo'], $table->refresh()->getTranslations('label'));
        $this->assertEquals(['fr' => 'Ancien', 'es' => 'Viejo'], $table->getTranslations('description'));
        $this->assertEquals(['de' => 'Neu', 'en' => 'New', 'fr' => 'Ancien', 'es' => 'Viejo'], $field->refresh()->getTranslations('label'));

        // Wer eine nicht gezeigte Sprache ausdrücklich nennt, ändert oder leert sie; null entfernt alle.
        $table->update(['label' => ['de' => 'Neu', 'es' => ''], 'description' => null]);
        $this->assertEquals(['de' => 'Neu', 'fr' => 'Ancien'], $table->refresh()->getTranslations('label'));
        $this->assertSame([], $table->getTranslations('description'));
    }

    public function test_choices_keep_the_other_languages_of_the_same_value(): void
    {
        $table = $this->service()->createTable(['name' => 'wahl_test'], [['name' => 'status', 'type' => 'select', 'options' => ['options' => [
            ['value' => 'offen', 'label' => self::ALL],
            ['value' => 'zu', 'label' => ['de' => 'Zu', 'es' => 'Cerrado']],
        ]]]]);

        // Reihenfolge getauscht, ein Wert neu: zugeordnet wird über den Wert, nicht über die Position.
        $field = $this->service()->updateField($table->fields()->sole(), ['options' => ['options' => [
            ['value' => 'neu', 'label' => ['de' => 'Neu', 'en' => null]],
            ['value' => 'zu', 'label' => ['de' => 'Geschlossen', 'en' => 'Closed']],
            ['value' => 'offen', 'label' => ['de' => 'Offen', 'en' => null]],
        ]]]);

        $labels = array_column($field->refresh()->optionsArray()['options'], 'label', 'value');
        $this->assertEquals(['de' => 'Neu'], $labels['neu']);
        $this->assertEquals(['de' => 'Geschlossen', 'en' => 'Closed', 'es' => 'Cerrado'], $labels['zu']);
        $this->assertEquals(['de' => 'Offen', 'fr' => 'Ancien', 'es' => 'Viejo'], $labels['offen']);
    }

    public function test_rule_messages_keep_the_other_languages_of_the_rule_they_come_from(): void
    {
        $table = $this->service()->createTable(['name' => 'regel_test'], [['name' => 'menge', 'type' => 'integer']]);
        $rule = ['left' => 'menge', 'operator' => '>', 'right_kind' => TableRuleNormalizer::KIND_VALUE, 'right_value' => '0', 'when_filled' => true];
        $table = $this->service()->updateTable($table, ['validation_rules' => [[...$rule, 'message' => self::ALL]]]);

        $rows = TableRuleNormalizer::toRows($table->refresh());
        $this->assertSame(0, $rows[0]['origin']);

        // Eine neue Regel davor, die alte mit geänderter Bedingung und nur den gezeigten Sprachen.
        $table = $this->service()->updateTable($table, ['validation_rules' => [
            [...$rule, 'operator' => '<', 'right_value' => '100', 'message' => ['de' => 'Höchstens 99.', 'en' => null]],
            [...$rows[0], 'operator' => '>=', 'right_value' => '1', 'message' => ['de' => 'Neu', 'en' => null]],
        ]]);

        $rules = $table->refresh()->tableRules();
        $this->assertEquals(['de' => 'Höchstens 99.'], $rules[0]->message);
        $this->assertEquals(['de' => 'Neu', 'fr' => 'Ancien', 'es' => 'Viejo'], $rules[1]->message);
        $this->assertSame('>=', $rules[1]->operator);
    }
}
