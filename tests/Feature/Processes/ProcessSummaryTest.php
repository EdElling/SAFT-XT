<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Processes\ProcessSummary;

/**
 * Zusammenfassung in Sätzen ohne Lücken (B-142 P5.3b): Angaben, die bisher fehlten, Bedingungen als „Genaue
 * Bedingung“, Verschachtelung über fünf Ebenen.
 */
class ProcessSummaryTest extends ProcessTestCase
{
    public function test_a_definition_without_a_record_trigger_says_how_it_starts_and_names_the_record_parameter(): void
    {
        $lines = $this->lines(['params' => [['name' => 'rechnung', 'label' => ['de' => 'Rechnung'], 'type' => 'record', 'table' => 'rechnungen']], 'schedule' => ['preview' => 'skip']]);

        $this->assertSame('Wird von Hand gestartet.', $lines[0]['text']);
        $this->assertNotContains('Wird von Hand gestartet.', array_column(app(ProcessSummary::class)->lines(['kind' => 'run'], manualStart: false), 'text'), 'Nicht im Startdialog und beim Vorschlag.');
        $this->assertContains('Parameter: „Rechnung“ (Datensatz aus „Rechnungen“).', array_column($lines, 'text'));
        $this->assertContains('Nach Zeitplan geht es ohne Bestätigung der Vorschau weiter.', array_column($lines, 'text'));
    }

    public function test_conditions_stand_below_the_sentence_and_nest_over_five_levels(): void
    {
        $inner = [['id' => 'ende', 'block' => 'end']];

        foreach (range(5, 1) as $level) {
            $inner = [['id' => 'wenn'.$level, 'block' => 'if', 'condition' => 'param(stufe) > '.$level, 'then' => $inner, 'else' => $level === 1 ? [['id' => 'sonst', 'block' => 'fail', 'message' => ['de' => 'Zu klein']]] : []]];
        }

        $document = ['kind' => 'process', 'steps' => [...$inner, ['id' => 'nochmal', 'block' => 'repeat', 'until' => 'param(stufe) > 9', 'max' => 3, 'steps' => [['id' => 'w', 'block' => 'wait', 'for' => ['days' => 1]]]]]];
        $lines = $this->lines($document);

        $this->assertContains(['depth' => 0, 'text' => 'Wenn die Bedingung zutrifft:', 'detail' => 'param(stufe) > 1'], $lines);
        $this->assertContains(['depth' => 4, 'text' => 'Wenn die Bedingung zutrifft:', 'detail' => 'param(stufe) > 5'], $lines);
        $this->assertContains(['depth' => 5, 'text' => 'Beendet den Prozess.'], $lines);
        $this->assertContains(['depth' => 1, 'text' => 'Bricht mit der Meldung „Zu klein“ ab.'], $lines);
        $this->assertContains(['depth' => 0, 'text' => 'Wiederholt, bis die Bedingung gilt (geprüft nach jedem Durchgang):', 'detail' => 'param(stufe) > 9'], $lines);

        // Das Protokoll hat keine „Genaue Bedingung“: Dort steht die Bedingung im Satz.
        $texts = app(ProcessSummary::class)->stepTexts($document);
        $this->assertSame('Wenn param(stufe) > 5:', $texts['wenn5']);
        $this->assertSame('Wiederholt, bis param(stufe) > 9 gilt (geprüft nach jedem Durchgang):', $texts['nochmal']);
    }

    public function test_messages_tasks_and_calls_name_title_entries_deadline_record_and_parameters(): void
    {
        $texts = array_column($this->lines([
            'kind' => 'process',
            'params' => [['name' => 'rechnung', 'label' => ['de' => 'Rechnung'], 'type' => 'record', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'a', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Bitte prüfen']],
                ['id' => 'b', 'block' => 'human', 'kind' => 'input', 'to' => ['role' => 'Buchhaltung'], 'title' => 'Aufschub', 'as' => 'antrag', 'timeout' => ['days' => 5],
                    'fields' => [['name' => 'tage', 'label' => ['de' => 'Tage Aufschub'], 'type' => 'number'], ['name' => 'grund', 'type' => 'text']]],
                ['id' => 'c', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => 'Nachfragen', 'timeout' => 'param(rechnung).faellig_am'],
                ['id' => 'd', 'block' => 'call', 'process' => 'gibt_es_nicht', 'record' => 'param(rechnung)', 'params' => ['tage' => '10'], 'on_error' => 'continue'],
                ['id' => 'e', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => 'param(rechnung).mahnstufe']],
                ['id' => 'f', 'block' => 'command', 'command' => 'record.delete', 'table' => 'rechnungen', 'record' => '@beleg'],
            ],
        ]), 'text');

        foreach ([
            'Benachrichtigt die startende Person: „Bitte prüfen“.',
            'Wartet, bis die Rolle „Buchhaltung“ „Aufschub“ ausfüllt. Angaben: „Tage Aufschub“, „grund“. Längstens 5 Tage. Das Ergebnis steht als „@antrag“ bereit.',
            'Legt für die startende Person die Aufgabe „Nachfragen“ an (Meine Aufgaben). Fällig bis „Fällig am“ von „Rechnung“.',
            'Startet den Prozess „gibt_es_nicht“ und wartet, bis er endet. Für den Datensatz „Rechnung“. Mit „tage“ auf 10. Scheitert er, geht es trotzdem weiter.',
            'Ändert in „Rechnungen“ den Datensatz „Rechnung“: „Mahnstufe“ auf „Mahnstufe“ von „Rechnung“.',
            'Löscht in „Rechnungen“ den Datensatz @beleg.',
        ] as $text) {
            $this->assertContains($text, $texts);
        }
    }

    public function test_runs_name_a_deviating_error_handling_and_a_preview_without_fields(): void
    {
        $document = $this->dunning();
        $document['steps'][1]['show'] = [];
        $document['steps'][2]['on_error'] = 'pause';
        $document['steps'][2]['do'][] = ['id' => 'weg', 'block' => 'command', 'command' => 'gibt.es.nicht'];
        $texts = array_column($this->lines($document), 'text');

        $this->assertContains('Zeigt eine Vorschau; erst nach dem Bestätigen geht es weiter.', $texts);
        $this->assertContains('Je Treffer (bei einem Fehler: anhalten):', $texts);
        $this->assertContains('Führt „gibt.es.nicht“ aus.', $texts);

        $document['steps'][2]['on_error'] = 'continue';
        $this->assertContains('Je Treffer:', array_column($this->lines($document), 'text'), 'Die Vorgabe steht nicht da.');
    }

    public function test_the_sentences_exist_in_every_language(): void
    {
        $document = $this->dunning();

        foreach (['en' => 'Is started by hand.', 'fr' => 'Est démarré à la main.', 'it' => 'Viene avviato a mano.'] as $locale => $first) {
            app()->setLocale($locale);
            $texts = array_column($this->lines($document), 'text');

            $this->assertSame($first, $texts[0]);
            $this->assertSame([], array_values(array_filter($texts, static fn (string $text): bool => str_contains($text, 'processes.summary'))), "Fehlender Text in {$locale}");
        }
    }

    /**
     * @param  array<string, mixed>  $document
     * @return list<array{depth: int, text: string, detail?: string}>
     */
    private function lines(array $document): array
    {
        return app(ProcessSummary::class)->lines($document);
    }
}
