<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Processes\Forms\BlockParts;
use App\Processes\Forms\ProcessDocumentForm;
use App\Processes\Forms\RawPart;
use App\Processes\ProcessValidator;
use App\Support\AppLocale;
use Database\Seeders\MusikschuleDemoSeeder;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Formular „Ablauf“ eines Prozesses als Ansicht des JSON (B-142 P5.3a, Nr. 99): jeder Block von P3 hat einen Baustein,
 * Reihenfolge und Verschachtelung sind frei, und was ein Baustein nicht zeigen kann, sperrt nur seinen Schritt.
 */
final class ProcessDocumentFormTest extends ProcessTestCase
{
    /** @return array<string, array{string}> */
    public static function demoProcesses(): array
    {
        return [
            'Rechnung nachfassen' => [MusikschuleDemoSeeder::FOLLOW_UP_PROCESS],
            'Zahlung überwachen' => [MusikschuleDemoSeeder::PAYMENT_PROCESS],
            'Zahlungsaufschub' => [MusikschuleDemoSeeder::DEFERRAL_PROCESS],
            'Offene Rechnungen überwachen' => [MusikschuleDemoSeeder::WATCH_ALL_PROCESS],
        ];
    }

    #[DataProvider('demoProcesses')]
    public function test_the_demo_processes_fit_the_form_without_a_locked_step(string $key): void
    {
        $document = MusikschuleDemoSeeder::automationDocument($key);
        $state = ProcessDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertFalse($state['params_locked']);
        $this->assertFalse($state['trigger_locked']);
        $this->assertNotContains(RawPart::TYPE, $this->types($state['steps']));

        // Ein Text ohne Sprache wird zum Text der Vorgabesprache (PartValues::localized); sonst bleibt das Dokument gleich.
        $written = ProcessDocumentForm::document($state, $document);
        $this->assertEquals($this->localized($document), $written);
        $this->assertEquals($written, ProcessDocumentForm::document((array) ProcessDocumentForm::state($written), $written));
    }

    public function test_every_block_of_a_process_survives_the_way_to_the_form_and_back(): void
    {
        $document = $this->process(['steps' => [
            ['id' => 'frist', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'bis', 'block' => 'wait', 'until' => 'add_days(faellig_am, 10)'],
            ['id' => 'bezahlt', 'block' => 'wait', 'when' => "status = 'bezahlt'", 'timeout' => ['days' => 14], 'on_timeout' => [
                ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
            ]],
            ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Buchhaltung'], 'title' => ['de' => 'Aufschub {{nummer}}'], 'as' => 'entscheid',
                'timeout' => 'add_days(today(), 2)', 'on_timeout' => [['id' => 'zu_spaet', 'block' => 'fail', 'message' => ['de' => 'Niemand hat entschieden']]]],
            ['id' => 'angaben', 'block' => 'human', 'kind' => 'input', 'to' => ['starter' => true], 'title' => ['de' => 'Neuer Termin'], 'as' => 'termin', 'record' => '@offene',
                'fields' => [['name' => 'bis', 'type' => 'date', 'label' => ['de' => 'Zahlbar bis'], 'required' => true]]],
            ['id' => 'wenn', 'block' => 'if', 'condition' => '@entscheid.approved', 'then' => [
                ['id' => 'tiefer', 'block' => 'if', 'condition' => 'mahnstufe > 1', 'then' => [
                    ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Aufschub']],
                ], 'else' => [['id' => 'schluss', 'block' => 'end']]],
            ]],
            ['id' => 'nochmal', 'block' => 'repeat', 'max' => 3, 'until' => "status = 'bezahlt'", 'steps' => [
                ['id' => 'pause', 'block' => 'wait', 'for' => ['hours' => 12]],
            ], 'on_max' => [['id' => 'aufgeben', 'block' => 'fail', 'message' => ['de' => 'Nicht bezahlt', 'en' => 'Not paid']]]],
            ['id' => 'offene', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => "status = 'offen'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                ['id' => 'unter', 'block' => 'call', 'process' => 'nachfassen', 'wait' => false],
                ['id' => 'anrufen', 'block' => 'command', 'command' => 'task.create', 'to' => ['starter' => true], 'title' => ['de' => 'Anrufen'], 'record' => 'param(rechnung)'],
            ]],
        ]]);
        $state = ProcessDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame(['wait', 'wait', 'wait', 'human', 'human', 'if', 'repeat', 'select', 'foreach'], $this->types($state['steps']));
        $this->assertSame(['call', 'task'], $this->types(array_values($state['steps'])[8]['steps']), 'task.create mit Datensatz bleibt ein Baustein (B-298/E1).');
        $this->assertEquals($document, ProcessDocumentForm::document($state, $document));
    }

    public function test_a_step_without_a_part_is_locked_alone_and_keeps_its_wording_at_every_depth(): void
    {
        $foreign = ['id' => 'alle', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen', 'where' => '1 = 1', 'values' => ['gebuehr' => '0']];
        $document = $this->process(['steps' => [
            ['id' => 'frist', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'wenn', 'block' => 'if', 'condition' => 'mahnstufe > 1', 'then' => [$foreign]],
            ['id' => 'seltsam', 'block' => 'wait', 'for' => ['days' => 3], 'extra' => true],
        ]]);
        $state = (array) ProcessDocumentForm::state($document);

        $this->assertSame(['wait', 'if', RawPart::TYPE], $this->types($state['steps']));
        $this->assertSame([RawPart::TYPE], $this->types(array_values($state['steps'])[1]['then']));
        $this->assertEquals($document, ProcessDocumentForm::document($state, $document));

        // Verschieben und Löschen gehen auch mit einem gesperrten Schritt.
        $state['steps'] = array_reverse($state['steps'], true);
        $this->assertSame(['seltsam', 'wenn', 'frist'], array_column(ProcessDocumentForm::document($state, $document)['steps'], 'id'));
    }

    public function test_deeper_than_the_form_reaches_becomes_a_locked_step(): void
    {
        $block = ['id' => 'kern', 'block' => 'end'];

        for ($level = BlockParts::MAX_DEPTH + 1; $level >= 0; $level--) {
            $block = ['id' => 'wenn_'.$level, 'block' => 'if', 'condition' => 'mahnstufe > '.$level, 'then' => [$block]];
        }

        $document = $this->process(['steps' => [$block]]);
        $state = (array) ProcessDocumentForm::state($document);
        $types = [];

        for ($steps = $state['steps']; $steps !== []; $steps = (array) ($step['then'] ?? [])) {
            $step = array_values($steps)[0];
            $types[] = $step['type'];
        }

        $this->assertSame(RawPart::TYPE, end($types));
        $this->assertLessThanOrEqual(BlockParts::MAX_DEPTH + 1, count($types));
        $this->assertEquals($document, ProcessDocumentForm::document($state, $document));
    }

    public function test_the_trigger_is_a_part_with_kinds_and_a_foreign_one_locks_only_itself(): void
    {
        $record = $this->process(['trigger' => ['on' => 'record', 'table' => 'rechnungen', 'events' => ['updated'], 'fields' => ['status'], 'when' => "status = 'offen'"]]);
        $state = (array) ProcessDocumentForm::state($record);

        $this->assertSame('record', $state['trigger']['on']);
        $this->assertFalse($state['trigger_locked']);
        $this->assertEquals($record, ProcessDocumentForm::document($state, $record));

        $foreign = $this->process(['trigger' => ['on' => 'webhook', 'secret' => 'x'], 'params' => [['name' => 'a', 'type' => 'date', 'ref' => 'x']]]);
        $state = (array) ProcessDocumentForm::state($foreign);

        $this->assertTrue($state['trigger_locked']);
        $this->assertTrue($state['params_locked']);
        $state['steps'] = [];
        $written = ProcessDocumentForm::document($state, $foreign);
        $this->assertSame($foreign['trigger'], $written['trigger']);
        $this->assertSame($foreign['params'], $written['params']);
        $this->assertSame([], $written['steps']);
    }

    public function test_new_steps_get_ids_that_do_not_collide_with_those_inside_locked_steps(): void
    {
        $document = $this->process(['steps' => [
            ['id' => 'wait', 'block' => 'wait', 'for' => ['days' => 1], 'extra' => true],
        ]]);
        $state = (array) ProcessDocumentForm::state($document);
        $state['steps']['neu'] = ['type' => 'wait', 'id' => '', 'mode' => 'for', 'amount' => 2, 'unit' => 'days'];
        $written = ProcessDocumentForm::document($state, $document);

        $this->assertSame(['wait', 'wait_2'], array_column($written['steps'], 'id'));
        $this->assertSame(['days' => 2], $written['steps'][1]['for']);
    }

    public function test_the_form_offers_at_each_place_only_what_the_validator_allows_there(): void
    {
        $this->assertContains('wait', ProcessDocumentForm::types());
        $this->assertContains('select', ProcessDocumentForm::types());
        $this->assertSame([], array_intersect(['wait', 'human', 'repeat', 'select', 'foreach', 'fail', 'end'], ProcessDocumentForm::types(each: true)));
        $this->assertContains('call', ProcessDocumentForm::types(each: true));
        $this->assertSame([], array_intersect(['select', 'foreach'], ProcessDocumentForm::types(repeat: true)));
        $this->assertContains('wait', ProcessDocumentForm::types(repeat: true));
        $this->assertNotContains(RawPart::TYPE, ProcessDocumentForm::types());
    }

    public function test_the_validator_reports_the_scope_of_every_place(): void
    {
        $validation = app(ProcessValidator::class)->validate($this->process(['steps' => [
            ['id' => 'offene', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => "status = 'offen'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
            ]],
            ['id' => 'nochmal', 'block' => 'repeat', 'max' => 2, 'until' => '1 = 1', 'steps' => [['id' => 'pause', 'block' => 'wait', 'for' => ['hours' => 1]]]],
        ], 'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']]]), $this->table()->app_id);

        $this->assertSame([], $validation->errors);
        // Am Anfang und vor der Auswahl gilt der Datensatz des Prozesses, je Treffer der Treffer.
        $this->assertSame('rechnungen', $validation->places['']['hit']?->name);
        $this->assertSame('rechnungen', $validation->places['steps[1].do[0]']['hit']?->name);
        $this->assertArrayHasKey('steps[2].until', $validation->places);
        $this->assertArrayHasKey('steps[2].steps[0]', $validation->places);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function process(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'nachfassen',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen'],
            'params' => [],
            'effect' => [['command' => 'record.update', 'table' => 'rechnungen']],
            'steps' => [],
            ...$overrides,
        ];
    }

    /**
     * Dokument, in dem Titel und Texte ohne Sprache als Text der Vorgabesprache stehen.
     *
     * @param  array<array-key, mixed>  $node
     * @return array<array-key, mixed>
     */
    private function localized(array $node): array
    {
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->localized($value);
            } elseif (in_array($key, ['title', 'text'], true) && is_string($value) && isset($node['block'])) {
                $node[$key] = [AppLocale::default() => $value];
            }
        }

        return $node;
    }

    /**
     * @param  array<string, array<string, mixed>>  $steps
     * @return list<string>
     */
    private function types(array $steps): array
    {
        return array_column(array_values($steps), 'type');
    }
}
