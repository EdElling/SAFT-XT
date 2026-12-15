<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Processes\Forms\RawPart;
use App\Processes\Rules\RuleDocumentForm;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Formular „Wenn … und … dann“ (B-142 P2.3, Nr. 80): Formular und JSON ergeben dasselbe Dokument. Ein Dokument in der
 * Form, die das Formular schreibt, kommt unverändert zurück; was das Formular nicht darstellen kann, bleibt beim JSON.
 */
class RuleDocumentFormTest extends TestCase
{
    /** @return array<string, array{0: array<string, mixed>}> */
    public static function documents(): array
    {
        $rule = static fn (string $phase, array $trigger, array $steps): array => [
            'format' => 'saft-process/1', 'kind' => 'rule', 'key' => 'r',
            'trigger' => ['on' => 'record', 'table' => 'anmeldungen', ...$trigger],
            'phase' => $phase,
            'effect' => [['command' => 'record.update', 'table' => 'anmeldungen']],
            'steps' => $steps,
        ];

        return [
            'vorher' => [$rule('before', ['events' => ['created', 'updated'], 'fields' => ['status'], 'when' => "changed(status) and status = 'bestaetigt'"], [
                ['id' => 'heute', 'block' => 'set', 'values' => ['bestaetigt_am' => 'today()', 'bemerkung' => "'ok'"]],
                ['id' => 'voll', 'block' => 'reject', 'message' => ['de' => 'Voll: {{kurs.titel}}', 'en' => 'Full']],
            ])],
            'nachher' => [$rule('after', ['events' => ['updated', 'deleted']], [
                ['id' => 'lieferung', 'block' => 'command', 'command' => 'record.create', 'table' => 'lieferungen', 'unless_linked' => 'auftrag', 'values' => ['status' => "'offen'"]],
                ['id' => 'kurs', 'block' => 'command', 'command' => 'record.update', 'table' => 'kurse', 'record' => 'kurs', 'values' => ['titel' => "'x'"]],
                ['id' => 'pos', 'block' => 'command', 'command' => 'record.update', 'children' => 'positionen', 'via' => 'auftrag', 'where' => "status = 'offen'", 'values' => ['status' => "'storniert'"]],
                ['id' => 'info', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true, 'role' => 'Versand'], 'title' => ['de' => 'Neu {{name}}'], 'text' => ['de' => 'Bitte liefern']],
            ])],
            // Prozess starten (B-142 P3.2), mit und ohne Parameter.
            'Prozess starten' => [$rule('after', ['events' => ['updated']], [
                ['id' => 'start', 'block' => 'command', 'command' => 'process.start', 'process' => 'begruessen', 'params' => ['hinweis' => "'Willkommen'", 'kurs' => 'kurs']],
                ['id' => 'noch', 'block' => 'command', 'command' => 'process.start', 'process' => 'nachfassen'],
            ])],
            'leer' => [$rule('before', ['events' => ['created']], [])],
        ];
    }

    /** @param  array<string, mixed>  $document */
    #[DataProvider('documents')]
    public function test_form_and_json_give_the_same_document(array $document): void
    {
        $state = RuleDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame($document, RuleDocumentForm::document($state, $document));
        $this->assertSame($state, RuleDocumentForm::state(RuleDocumentForm::document($state, $document)));
    }

    public function test_the_form_fills_in_ids_drops_empty_parts_and_keeps_the_event_order(): void
    {
        $base = ['format' => 'saft-process/1', 'kind' => 'rule', 'key' => 'r', 'effect' => []];
        $document = RuleDocumentForm::document([
            'table' => 'anmeldungen', 'phase' => 'before', 'events' => ['deleted', 'created'], 'fields' => ['status'], 'when' => '  ',
            'steps' => [
                'a' => ['type' => 'set', 'id' => '', 'values' => ['x' => ['field' => 'bemerkung', 'formula' => " 'a' "], 'y' => ['field' => '', 'formula' => '1']]],
                'b' => ['type' => 'set', 'id' => null, 'values' => []],
                'c' => ['type' => 'notify', 'id' => 'falsche_phase'],
            ],
        ], $base);

        $this->assertSame(['on' => 'record', 'table' => 'anmeldungen', 'events' => ['created', 'deleted']], $document['trigger'], 'fields nur mit „geändert“, leere Bedingung fällt weg.');
        $this->assertSame([['id' => 'set', 'block' => 'set', 'values' => ['bemerkung' => "'a'"]], ['id' => 'set_2', 'block' => 'set', 'values' => []]], $document['steps']);
    }

    public function test_a_text_without_language_counts_for_the_default_language(): void
    {
        $state = RuleDocumentForm::state(['trigger' => ['table' => 't', 'events' => ['created']], 'phase' => 'before', 'steps' => [['id' => 'n', 'block' => 'reject', 'message' => 'Nein']]]);

        $this->assertSame(['de' => 'Nein'], $state['steps']['b0']['message']);
    }

    /** @return array<string, array{0: array<string, mixed>}> */
    public static function lockedSteps(): array
    {
        return [
            'unbekannter Schlüssel' => [['id' => 'a', 'block' => 'set', 'values' => [], 'extra' => 1]],
            'Wert nicht als Text' => [['id' => 'a', 'block' => 'set', 'values' => ['x' => 1]]],
            'Befehl vorher' => [['id' => 'a', 'block' => 'command', 'command' => 'notify']],
            'Kinder mit Tabelle' => [['id' => 'a', 'block' => 'command', 'command' => 'record.update', 'children' => 'k', 'table' => 'x', 'values' => ['a' => '1']]],
        ];
    }

    /** @param  array<string, mixed>  $block */
    #[DataProvider('lockedSteps')]
    public function test_a_step_the_form_cannot_show_is_locked_alone_and_keeps_its_wording(array $block): void
    {
        $document = ['format' => 'saft-process/1', 'kind' => 'rule', 'key' => 'r', 'effect' => [], 'trigger' => ['on' => 'record', 'table' => 't', 'events' => ['created']], 'phase' => 'before',
            'steps' => [['id' => 'vorher', 'block' => 'set', 'values' => ['x' => '1']], $block]];
        $state = RuleDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame(['set', RawPart::TYPE], array_column(array_values($state['steps']), 'type'));
        $this->assertSame($document['steps'], RuleDocumentForm::document($state, $document)['steps']);
    }

    public function test_a_document_that_is_no_rule_of_the_form_stays_with_the_json(): void
    {
        $this->assertNull(RuleDocumentForm::state(['trigger' => ['on' => 'manual', 'table' => 't'], 'phase' => 'before', 'steps' => []]));
    }

    public function test_template_field_switches_to_value(): void
    {
        $this->assertSame("changed(status) and status = 'bestätigt'", RuleDocumentForm::switchesTo('status', 'bestätigt'));
        $this->assertSame("changed(name) and name = 'O''Brien'", RuleDocumentForm::switchesTo('name', "O'Brien"));
        $this->assertSame('changed(bezahlt) and bezahlt = 1', RuleDocumentForm::switchesTo('bezahlt', true));
    }
}
