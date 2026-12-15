<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Processes\Forms\BlockIds;
use App\Processes\Forms\BlockParts;
use App\Processes\Forms\CreatePart;
use App\Processes\Forms\DocumentPart;
use App\Processes\Forms\IfPart;
use App\Processes\Forms\NotifyPart;
use App\Processes\Forms\RawPart;
use App\Processes\Forms\RunDocumentForm;
use App\Processes\Forms\UpdatePart;
use App\Processes\Forms\WorkStartPart;
use App\Processes\ProcessValidator;
use Database\Seeders\MusikschuleDemoSeeder;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fixtures\Work\StartableWork;

/**
 * Formular „Ablauf“ als Ansicht des JSON (B-261, Nr. 84): Dokument → Zustand → Dokument ergibt dasselbe Dokument, und
 * was die Bausteine nicht darstellen, sperrt das Formular.
 */
final class RunDocumentFormTest extends ProcessTestCase
{
    public function test_the_dunning_run_survives_the_way_to_the_form_and_back(): void
    {
        $document = $this->dunning();
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame('rechnungen', $state['select']['table']);
        $this->assertTrue($state['preview']['enabled']);
        $this->assertSame(['update', 'if'], array_column($state['steps'], 'type'));
        $this->assertEquals($document, RunDocumentForm::document($state, $document));
        $this->assertSame([], app(ProcessValidator::class)->validate(RunDocumentForm::document($state, $document), $this->table()->app_id)->errors);
    }

    public function test_the_demo_runs_fit_the_form_and_a_command_without_a_part_is_a_locked_step(): void
    {
        $dunning = MusikschuleDemoSeeder::dunningRun();
        $this->assertEquals($dunning, RunDocumentForm::document((array) RunDocumentForm::state($dunning), $dunning));

        // record.create_each hat keinen Baustein und bleibt ein gesperrter Schritt, document.generate hat einen (P5.3a).
        $invoice = MusikschuleDemoSeeder::invoiceRun();
        $state = RunDocumentForm::state($invoice);

        $this->assertNotNull($state);
        $types = array_column($state['steps'], 'type');
        $this->assertContains(RawPart::TYPE, $types);
        $this->assertContains(DocumentPart::TYPE, $types);
        $this->assertEquals($invoice, RunDocumentForm::document($state, $invoice));
    }

    public function test_a_mail_survives_the_way_to_the_form_and_back(): void
    {
        $document = $this->dunning();
        $document['effect'][] = ['command' => 'mail'];
        $document['steps'][2]['do'][] = ['id' => 'mailen', 'block' => 'command', 'command' => 'mail',
            'to' => ['starter' => true, 'role' => 'Buchhaltung', 'address' => 'rechnung-{{nummer}}@example.ch'],
            'subject' => ['de' => 'Mahnung {{nummer}}', 'en' => 'Reminder {{nummer}}'], 'text' => ['de' => 'Bitte bezahlen.'], 'reply_to' => 'buchhaltung@example.ch'];
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame(['update', 'if', 'mail'], array_column($state['steps'], 'type'));
        $this->assertEquals($document, RunDocumentForm::document($state, $document));
    }

    public function test_first_steps_files_and_attachments_survive_the_way_to_the_form_and_back(): void
    {
        $document = $this->dunning();
        array_unshift($document['steps'], ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => '00000000-0000-4000-8000-000000000001', 'format' => 'csv', 'as' => 'bericht']);
        $document['steps'][3]['do'][] = ['id' => 'anhaengen', 'block' => 'command', 'command' => 'file.attach', 'field' => 'beleg', 'report' => '@bericht', 'replace' => true];
        $document['steps'][3]['do'][] = ['id' => 'kopieren', 'block' => 'command', 'command' => 'file.attach', 'field' => 'beleg',
            'from' => ['table' => 'rechnungen', 'record' => 'param(vorlage)', 'field' => 'beleg', 'name' => 'agb.pdf']];
        $document['steps'][3]['do'][] = ['id' => 'entfernen', 'block' => 'command', 'command' => 'file.detach', 'field' => 'beleg', 'name' => 'alt.pdf'];
        $document['steps'][3]['do'][] = ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'a@example.ch'], 'subject' => ['de' => 'X'], 'attach' => ['@bericht']];
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame(['report'], array_column($state['first'], 'type'));
        $this->assertSame(['update', 'if', 'attach', 'attach', 'detach', 'mail'], array_column($state['steps'], 'type'));
        $this->assertSame(['bericht'], $state['steps']['b5']['attach']);
        $this->assertEquals($document, RunDocumentForm::document($state, $document));
    }

    public function test_export_import_and_work_starts_survive_the_way_to_the_form_and_back(): void
    {
        config(['work.types' => [...(array) config('work.types'), StartableWork::class]]);
        $document = $this->dunning(['steps' => [
            ['id' => 'export', 'block' => 'command', 'command' => 'export.start', 'table' => 'rechnungen', 'where' => "status = 'offen'",
                'fields' => ['nummer'], 'format' => 'csv', 'wait' => true, 'as' => 'export'],
            ['id' => 'import', 'block' => 'command', 'command' => 'import.start', 'table' => 'rechnungen',
                'from' => ['table' => 'rechnungen', 'record' => 'param(vorlage)', 'field' => 'beleg', 'name' => 'neu.csv'], 'wait' => true, 'on_error' => 'continue'],
            ['id' => 'arbeit', 'block' => 'command', 'command' => 'work.start', 'type' => StartableWork::KEY,
                'params' => ['total' => '3', 'bis' => 'add_days(today(), 1)'], 'as' => 'arbeit'],
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'chef@example.ch'], 'subject' => ['de' => 'Export'], 'attach' => ['@export']],
        ]]);
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame(['export', 'import', 'work', 'mail'], array_column($state['first'], 'type'));
        $work = array_values($state['first'])[2];
        $this->assertSame(['total' => '3', 'bis' => 'add_days(today(), 1)'], $work['params'], 'Zahl als fester Wert, Datum als Formel.');
        $this->assertEquals($document, RunDocumentForm::document($state, $document));

        // Ein Text aus dem Formular wird ein fester Wert der Formel; Verweise bleiben Formeln.
        $this->assertSame("'lieferanten'", WorkStartPart::formula('lieferanten', 'text'));
        $this->assertSame('@export.file', WorkStartPart::formula('@export.file', 'text'));
        $this->assertSame('param(tabelle)', WorkStartPart::formula('param(tabelle)', 'text'));
    }

    public function test_structure_commands_survive_the_way_to_the_form_and_back(): void
    {
        $report = '00000000-0000-4000-8000-000000000001';
        $menu = '00000000-0000-4000-8000-000000000002';
        $document = $this->dunning(['steps' => [
            ['id' => 'kopie', 'block' => 'command', 'command' => 'report.create', 'from' => $report, 'name' => 'Rechnungen {{param(stichtag)}}', 'description' => 'Stand', 'as' => 'neu'],
            ['id' => 'eintrag', 'block' => 'command', 'command' => 'menu.create', 'label' => ['de' => '{{@neu.title}}', 'en' => 'Invoices'], 'report' => '@neu', 'parent' => $menu, 'icon' => 'heroicon-o-chart-bar', 'position' => 1, 'as' => 'eintrag'],
            ['id' => 'gruppe', 'block' => 'command', 'command' => 'menu.create', 'label' => ['de' => 'Archiv']],
            ['id' => 'daten', 'block' => 'command', 'command' => 'menu.create', 'label' => ['de' => 'Rechnungen'], 'table' => 'rechnungen'],
            ['id' => 'umbenennen', 'block' => 'command', 'command' => 'report.update', 'report' => $report, 'name' => 'Alt'],
            ['id' => 'verschieben', 'block' => 'command', 'command' => 'menu.update', 'menu' => $menu, 'position' => 2],
            ['id' => 'weg', 'block' => 'command', 'command' => 'report.delete', 'report' => $report],
        ]]);
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame(['report_create', 'menu_create', 'menu_create', 'menu_create', 'report_update', 'menu_update', 'report_delete'], array_column($state['first'], 'type'));
        $this->assertSame(['report', 'group', 'table'], array_column(array_slice(array_values($state['first']), 1, 3), 'target'));
        $this->assertEquals($document, RunDocumentForm::document($state, $document));

        // Ein ganzer Aufbau und `shared` bleiben beim JSON (F2): je ein gesperrter Schritt, der Rest bleibt Formular.
        foreach ([
            ['id' => 'x', 'block' => 'command', 'command' => 'report.create', 'name' => 'X', 'definition' => ['base' => 1]],
            ['id' => 'x', 'block' => 'command', 'command' => 'report.update', 'report' => $report, 'shared' => true],
        ] as $block) {
            $foreign = $this->dunning(['steps' => [$block]]);
            $state = RunDocumentForm::state($foreign);

            $this->assertNotNull($state);
            $this->assertSame([RawPart::TYPE], array_column($state['first'], 'type'));
            $this->assertEquals($foreign, RunDocumentForm::document($state, $foreign));
        }
    }

    public function test_a_run_without_selection_consists_of_its_first_steps(): void
    {
        $document = $this->dunning(['steps' => [
            ['id' => 'bericht', 'block' => 'command', 'command' => 'report.run', 'report' => '00000000-0000-4000-8000-000000000001', 'as' => 'bericht'],
            ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'chef@example.ch'], 'subject' => ['de' => 'Bericht'], 'attach' => ['@bericht']],
        ]]);
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertFalse($state['select']['enabled']);
        $this->assertSame(['report', 'mail'], array_column($state['first'], 'type'));
        $this->assertEquals($document, RunDocumentForm::document($state, $document));
        $this->assertSame([], RunDocumentForm::document([...$state, 'first' => []], $document)['steps'], 'Ohne Auswahl entfallen Vorschau und Schleife.');
    }

    public function test_schedule_limits_and_effect_pass_through_untouched(): void
    {
        $document = $this->dunning(['schedule' => ['preview' => 'skip'], 'limits' => ['max_records' => 50], 'name' => ['de' => 'Mahnlauf']]);
        $state = (array) RunDocumentForm::state($document);
        $state['select']['where'] = "status = 'offen'";
        $written = RunDocumentForm::document($state, $document);

        $this->assertSame(['preview' => 'skip'], $written['schedule']);
        $this->assertSame(['max_records' => 50], $written['limits']);
        $this->assertSame($document['effect'], $written['effect']);
        $this->assertSame("status = 'offen'", $written['steps'][0]['where']);
    }

    public function test_an_empty_run_starts_with_a_preview_and_gets_stable_ids(): void
    {
        $base = ['format' => 'saft-process/1', 'kind' => 'run', 'trigger' => ['on' => 'manual'], 'params' => [], 'effect' => [], 'steps' => []];
        $state = (array) RunDocumentForm::state($base);
        $state['select']['table'] = 'rechnungen';
        $state['params'] = ['p' => ['name' => 'stichtag', 'type' => 'date', 'label' => ['de' => 'Stichtag', 'en' => ''], 'default' => 'today()', 'required' => true]];
        $state['steps'] = [
            'a' => ['type' => 'update', 'id' => '', 'values' => ['v' => ['field' => 'mahnstufe', 'formula' => 'mahnstufe + 1']]],
            'b' => ['type' => 'update', 'id' => 'update', 'values' => []],
            'c' => ['type' => 'if', 'id' => '', 'condition' => 'mahnstufe > 2', 'then' => ['x' => ['type' => 'notify', 'id' => '', 'starter' => true, 'title' => ['de' => 'Hallo']]], 'else' => []],
        ];
        $written = RunDocumentForm::document($state, $base);

        $this->assertSame([['name' => 'stichtag', 'type' => 'date', 'default' => 'today()', 'required' => true, 'label' => ['de' => 'Stichtag']]], $written['params']);
        $this->assertSame(['select', 'preview', 'foreach'], array_column($written['steps'], 'block'));
        $this->assertSame('@treffer', $written['steps'][1]['of']);
        $this->assertSame('@treffer', $written['steps'][2]['in']);
        $this->assertSame(['update', 'update_2', 'if'], array_column($written['steps'][2]['do'], 'id'));
        $this->assertSame(['id' => 'notify', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Hallo']], $written['steps'][2]['do'][2]['then'][0]);
        $this->assertArrayNotHasKey('else', $written['steps'][2]['do'][2]);
        // Der Rückweg ergibt denselben Lauf.
        $this->assertEquals($written, RunDocumentForm::document((array) RunDocumentForm::state($written), $written));
    }

    /** @return array<string, array{callable(array<string, mixed>): array<string, mixed>}> */
    public static function locking(): array
    {
        return [
            'anderer Auslöser' => [static fn (array $d): array => [...$d, 'trigger' => ['on' => 'record']]],
            'unbekannter Schlüssel im Block' => [static function (array $d): array {
                $d['steps'][0]['limit'] = 5;

                return $d;
            }],
            'Vorschau über eine andere Menge' => [static function (array $d): array {
                $d['steps'][1]['of'] = '@andere';

                return $d;
            }],
            'ohne Schleife' => [static function (array $d): array {
                unset($d['steps'][2]);

                return $d;
            }],
            'Parameter mit unbekannter Angabe' => [static function (array $d): array {
                $d['params'][0]['ref'] = 'x';

                return $d;
            }],
        ];
    }

    /** @param  callable(array<string, mixed>): array<string, mixed>  $change */
    #[DataProvider('locking')]
    public function test_what_the_form_cannot_show_locks_it(callable $change): void
    {
        $this->assertNull(RunDocumentForm::state($change($this->dunning())));
    }

    /** @return array<string, array{callable(array<string, mixed>): array<string, mixed>, list<string>}> */
    public static function lockedSteps(): array
    {
        return [
            'Befehl ohne Baustein' => [static function (array $d): array {
                $d['steps'][2]['do'][] = ['id' => 'x', 'block' => 'command', 'command' => 'record.restore'];

                return $d;
            }, ['update', 'if', RawPart::TYPE]],
            'Werte als Liste' => [static function (array $d): array {
                $d['steps'][2]['do'][0]['values'] = ['mahnstufe + 1'];

                return $d;
            }, [RawPart::TYPE, 'if']],
            'unbekannter Schlüssel im Schritt' => [static function (array $d): array {
                $d['steps'][2]['do'][0]['limit'] = 5;

                return $d;
            }, [RawPart::TYPE, 'if']],
        ];
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     * @param  list<string>  $types
     */
    #[DataProvider('lockedSteps')]
    public function test_what_one_step_cannot_show_locks_only_this_step(callable $change, array $types): void
    {
        $document = $change($this->dunning());
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $this->assertSame($types, array_column($state['steps'], 'type'));
        $this->assertEquals($document, RunDocumentForm::document($state, $document));
    }

    public function test_a_condition_in_a_condition_and_unknown_root_keys_stay_in_the_form(): void
    {
        $document = [...$this->dunning(), 'extra' => 1];
        $document['steps'][2]['do'][1]['then'][] = ['id' => 'x', 'block' => 'if', 'condition' => '1 = 1', 'then' => []];
        $state = RunDocumentForm::state($document);

        $this->assertNotNull($state);
        $inner = array_values(array_values($state['steps'])[1]['then']);
        $this->assertSame('if', end($inner)['type']);
        $this->assertEquals($document, RunDocumentForm::document($state, $document));
    }

    public function test_a_locked_step_can_be_moved_and_deleted_and_keeps_its_wording(): void
    {
        $document = $this->dunning();
        $foreign = ['id' => 'x', 'block' => 'command', 'command' => 'record.restore', 'anything' => ['a' => 1]];
        $document['steps'][2]['do'][] = $foreign;
        $state = (array) RunDocumentForm::state($document);

        $state['steps'] = array_reverse($state['steps'], true);
        $moved = RunDocumentForm::document($state, $document);
        $this->assertSame($foreign, $moved['steps'][2]['do'][0]);

        $state['steps'] = array_filter($state['steps'], static fn (array $step): bool => $step['type'] !== RawPart::TYPE);
        $this->assertNotContains('x', array_column(RunDocumentForm::document($state, $document)['steps'][2]['do'], 'id'));
    }

    public function test_the_mapping_itself_carries_any_depth_for_the_block_editor(): void
    {
        // Ein Register, das sich selbst in den Zweigen nimmt (P5): Bedingung in Bedingung.
        $parts = new BlockParts(new UpdatePart(targetOptional: true), new CreatePart(as: true), new NotifyPart, new IfPart);
        $blocks = [['id' => 'a', 'block' => 'if', 'condition' => 'x > 1', 'then' => [
            ['id' => 'b', 'block' => 'if', 'condition' => 'y > 1', 'then' => [['id' => 'c', 'block' => 'command', 'command' => 'record.update', 'values' => ['z' => '1']]],
                'else' => [['id' => 'd', 'block' => 'command', 'command' => 'record.create', 'table' => 't', 'as' => 'neu', 'values' => []]]],
        ]]];

        $this->assertEquals($blocks, $parts->blocks($parts->states($blocks), new BlockIds));
    }
}
