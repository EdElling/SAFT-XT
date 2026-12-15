<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\Formula\FormulaAnalyzer;
use App\DynamicData\Formula\FormulaException;
use App\Models\App;
use App\Processes\ProcessValidation;
use App\Processes\ProcessValidator;

/**
 * ProcessValidator für Läufe (B-142 P1a.2, PROCESSES.md §6.5): Aufbau, Blöcke, Tabellen der App, Formeln im Kontext
 * `process`, Pflichtfelder, deklarierte Wirkung; Fehler mit Pfad und Code.
 */
class ProcessValidatorTest extends ProcessTestCase
{
    /** @param  array<string, mixed>  $document */
    private function validate(array $document): ProcessValidation
    {
        return app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id);
    }

    /** @return list<string> „Pfad Code“ */
    private static function errors(ProcessValidation $validation): array
    {
        return array_map(static fn (array $e): string => $e['path'].' '.$e['code'], $validation->errors);
    }

    public function test_the_dunning_run_is_valid_and_derives_its_effect(): void
    {
        $validation = $this->validate($this->dunning());

        $this->assertSame([], $validation->errors);
        $this->assertSame([], $validation->warnings);
        $this->assertSame([
            ['command' => 'notify', 'table' => null],
            ['command' => 'record.search', 'table' => 'rechnungen'],
            ['command' => 'record.update', 'table' => 'rechnungen'],
        ], $validation->derivedEffect()->toArray());
    }

    public function test_the_declared_effect_must_cover_the_blocks(): void
    {
        $validation = $this->validate($this->dunning(['effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.delete', 'table' => 'rechnungen']]]));

        $this->assertSame(['effect processes.effect_missing', 'effect processes.effect_missing'], self::errors($validation));
        $this->assertSame(['processes.effect_unused'], array_column($validation->warnings, 'code'));
    }

    public function test_structure_errors_name_path_and_code(): void
    {
        $document = $this->dunning(['kind' => 'process']);
        // Art „process“ (seit P3.4a mit Auswahl und „je Treffer“): keine Vorschau, „foreach“ direkt hinter seinem „select“.
        $this->assertSame(['steps[1].block processes.process_preview', 'steps[2] processes.process_foreach_position'], self::errors($this->validate($document)));

        $document = $this->dunning();
        $document['steps'][1]['id'] = 'auswahl';
        $document['steps'][2]['do'][] = ['id' => 'warten', 'block' => 'wait'];
        $document['steps'][2]['do'][] = ['id' => 'hook', 'block' => 'command', 'command' => 'webhook'];
        $document['steps'][] = ['id' => 'nochmal', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'x'];

        $this->assertSame([
            'steps[1].id processes.block_id_duplicate',
            'steps[2].do[2].block processes.block_process_only',
            'steps[2].do[3].command processes.command_unknown',
            'steps[3] processes.select_position',
        ], self::errors($this->validate($document)));
    }

    public function test_formulas_are_checked_in_the_process_context(): void
    {
        $document = $this->dunning();
        $document['steps'][0]['where'] = 'faellig_am < param(unbekannt)';
        $document['steps'][2]['do'][0]['values'] = ['mahnstufe' => "'drei'", 'gemahnt_am' => '@treffer.count', 'nummer' => '@niemand.nummer'];
        $document['steps'][2]['do'][1]['condition'] = 'mahnstufe >';

        $this->assertSame([
            'steps[0].where processes.invalid_selection',
            'steps[2].do[0].values.mahnstufe processes.invalid_value',
            'steps[2].do[0].values.gemahnt_am processes.invalid_value',
            'steps[2].do[0].values.nummer processes.invalid_value',
            'steps[2].do[1].condition processes.invalid_condition',
        ], self::errors($this->validate($document)));
    }

    public function test_tables_of_other_apps_and_missing_required_fields_are_errors(): void
    {
        $other = App::query()->create(['name' => ['de' => 'Fremd'], 'prefix' => 'fremd']);
        $this->service()->createTable(['name' => 'fremd_belege', 'label' => 'Belege', 'app_id' => $other->id], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
        ]);
        $this->service()->createTable(['name' => 'mahnungen', 'label' => 'Mahnungen', 'app_id' => $this->table()->app_id], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
        ]);

        $document = $this->dunning();
        $document['effect'][] = ['command' => 'record.create', 'table' => 'mahnungen'];
        $document['steps'][2]['do'][] = ['id' => 'beleg', 'block' => 'command', 'command' => 'record.create', 'table' => 'fremd_belege', 'values' => ['titel' => "'x'"]];
        $document['steps'][2]['do'][] = ['id' => 'mahnung', 'block' => 'command', 'command' => 'record.create', 'table' => 'mahnungen', 'values' => ['stufe' => 'mahnstufe + 1']];

        $this->assertSame([
            'steps[2].do[2].table processes.foreign_table',
            'steps[2].do[3].values processes.required_field',
        ], self::errors($this->validate($document)));
    }

    public function test_a_deactivated_table_of_the_app_is_reported_as_deactivated_and_not_as_foreign(): void
    {
        $this->table()->update(['is_active' => false]);

        $errors = $this->validate($this->dunning())->errors;

        $this->assertSame('steps[0].table processes.inactive_table', $errors[0]['path'].' '.$errors[0]['code']);
        $this->assertSame(__('processes.validation.inactive_table', ['table' => 'rechnungen']), $errors[0]['message']);
        $this->assertNotContains('processes.foreign_table', array_column($errors, 'code'));
    }

    public function test_a_run_that_does_not_mark_its_hits_gets_a_warning(): void
    {
        $document = $this->dunning();
        $document['steps'][2]['do'][0]['values'] = ['gebuehr' => 'gebuehr + 1'];

        $validation = $this->validate($document);

        $this->assertTrue($validation->ok());
        $this->assertSame(['processes.no_marker'], array_column($validation->warnings, 'code'));
    }

    public function test_variables_are_only_known_in_processes(): void
    {
        $this->expectException(FormulaException::class);
        $this->expectExceptionMessage('nur in Prozessen');

        app(FormulaAnalyzer::class)->compile('@rechnung.betrag + 1', [], '');
    }
}
