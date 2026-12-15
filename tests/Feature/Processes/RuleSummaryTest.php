<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Processes\Rules\RuleSummary;

/** Zusammenfassung einer Regel mit Werten im Klartext wie bei Läufen und Prozessen (B-142 P5.3b). */
class RuleSummaryTest extends RuleTestCase
{
    public function test_set_and_commands_show_fields_in_quotes_and_values_in_plain_text(): void
    {
        $lines = app(RuleSummary::class)->lines($this->rule('folgen', ['events' => ['updated'], 'fields' => ['status']], [
            ['id' => 'neu', 'block' => 'command', 'command' => 'record.create', 'table' => 'anmeldungen', 'values' => ['status' => "'neu'", 'name' => 'name']],
            ['id' => 'kurs', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'kurs', 'values' => ['plaetze' => '0']],
            ['id' => 'todo', 'block' => 'command', 'command' => 'task.create', 'to' => ['user' => 'verantwortlich'], 'title' => 'Prüfen', 'timeout' => ['days' => 2]],
            ['id' => 'start', 'block' => 'command', 'command' => 'process.start', 'process' => 'gibt_es_nicht', 'params' => ['tage' => 'today()']],
        ], phase: 'after'));
        $texts = array_column($lines, 'text');

        $this->assertSame('Wenn in „Anmeldungen“ ein Datensatz geändert wird (nur bei Änderung von „Status“)', $texts[0]);

        foreach ([
            'lege in „Anmeldungen“ einen Datensatz an („Status“ auf „neu“, „Name“ auf den Wert von „Name“)',
            'ändere im verknüpften Datensatz „Kurs“ (Kurse) „Plätze“ auf 0',
            'lege für die Person in „Verantwortlich“ die Aufgabe „Prüfen“ an (Meine Aufgaben; lässt sich nicht zurücknehmen) (fällig in 2 Tagen)',
            'startet den Prozess „gibt_es_nicht“ für diesen Datensatz (mit „tage“ auf heute)',
        ] as $text) {
            $this->assertContains($text, $texts);
        }
    }

    public function test_set_before_saving_names_the_value_and_children_get_an_exact_condition(): void
    {
        $before = array_column(app(RuleSummary::class)->lines($this->rule('datum', ['events' => ['created']], [
            ['id' => 'setzen', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()', 'status' => "'bestaetigt'"]],
        ])), 'text');

        $this->assertContains('setze „Bestätigt am“ auf heute', $before);
        $this->assertContains('setze „Status“ auf „bestaetigt“', $before);

        $rule = $this->rule('kinder', ['table' => 'kurse', 'events' => ['updated']], [
            ['id' => 'alle', 'block' => 'command', 'command' => 'record.update', 'children' => 'anmeldungen', 'where' => "status = 'neu'", 'values' => ['bemerkung' => "'Kurs geändert'"]],
        ], phase: 'after');

        $this->assertContains(
            ['depth' => 1, 'text' => 'ändere in den Kind-Datensätzen „Anmeldungen“ „Bemerkung“ auf „Kurs geändert“ (nur, wo die Bedingung zutrifft)', 'detail' => "status = 'neu'"],
            app(RuleSummary::class)->lines($rule),
        );
    }
}
