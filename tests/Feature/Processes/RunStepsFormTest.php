<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Pages\CreateProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Pages\EditProcessDefinition;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\ProcessDefinitions\Schemas\RunBlockHost;
use App\Filament\Resources\ProcessDefinitions\Schemas\RunFormulaContexts;
use App\Models\Menu;
use App\Models\ProcessDefinition;
use App\Models\Report;
use App\Navigation\SystemMenus;
use App\Processes\Forms\RunDocumentForm;
use App\Processes\ProcessPermissions;
use Livewire\Livewire;
use Tests\Fixtures\Work\StartableWork;

/**
 * Formular „Ablauf“ eines Laufs (B-261, Nr. 84): Formular und JSON im Gleichschritt, die Wirkung trägt das Formular
 * selbst ein, gespeichert wird nur das JSON; was das Formular nicht darstellen kann, sperrt es.
 */
final class RunStepsFormTest extends ProcessTestCase
{
    /** @return array<string, mixed> */
    private function jsonDocument(mixed $livewire): array
    {
        return (array) ProcessDefinitionForm::decode($livewire->get('data.document'))['document'];
    }

    public function test_the_form_writes_the_json_with_the_derived_effect_and_saves_only_the_json(): void
    {
        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'mahnen', 'name' => ['de' => 'Mahnen']])
            ->assertSet('data.run_locked', false)
            ->set('data.run.params', ['p' => ['name' => 'stichtag', 'type' => 'date', 'label' => ['de' => 'Stichtag'], 'default' => 'today()', 'required' => false]])
            ->set('data.run.select.table', 'rechnungen')
            ->set('data.run.select.where', "status = 'offen' and faellig_am < param(stichtag)")
            ->set('data.run.preview.show', ['nummer'])
            ->set('data.run.steps', ['s' => ['type' => 'update', 'id' => '', 'record' => '', 'table' => '', 'values' => ['v' => ['field' => 'mahnstufe', 'formula' => 'mahnstufe + 1']]]])
            ->call('runFormChanged');

        $document = $this->jsonDocument($page);

        $this->assertSame(['select', 'preview', 'foreach'], array_column($document['steps'], 'block'));
        $this->assertSame(['mahnstufe' => 'mahnstufe + 1'], $document['steps'][2]['do'][0]['values']);
        $this->assertEqualsCanonicalizing(
            [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            $document['effect'],
        );
        $this->assertSame([], ProcessDefinitionForm::check($page->get('data.document'), $this->table()->app_id)['errors']);

        $page->call('create')->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('key', 'mahnen')->firstOrFail();
        $this->assertEquals([...$document, 'key' => 'mahnen'], $definition->latestVersion()?->document());
        $this->assertArrayNotHasKey('run', $definition->getAttributes());
    }

    public function test_a_report_mailed_without_selection_is_built_in_the_form(): void
    {
        $table = $this->table()->loadMissing('fields');
        $report = Report::query()->create(['name' => 'Offene Rechnungen', 'is_shared' => true, 'owner_id' => $this->admin->id,
            'definition' => ['base' => $table->id, 'fields' => [['key' => 'nummer', 'path' => [], 'field' => $table->fields->firstWhere('name', 'nummer')?->id]]]]);

        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'bericht', 'name' => ['de' => 'Bericht']])
            ->set('data.run.select.enabled', false)
            ->set('data.run.first', [
                'a' => ['type' => 'report', 'id' => '', 'report' => $report->uuid, 'format' => 'xlsx', 'as' => 'bericht'],
                'b' => ['type' => 'mail', 'id' => '', 'starter' => false, 'address' => 'chef@example.ch', 'subject' => ['de' => 'Bericht'], 'text' => [], 'attach' => ['bericht']],
            ])
            ->call('runFormChanged')
            ->assertSee('Auswertung ausführen')
            ->assertSee('@bericht (Auswertung „Offene Rechnungen“)');

        $document = $this->jsonDocument($page);

        $this->assertSame(['report.run', 'mail'], array_column($document['steps'], 'command'));
        $this->assertSame(['@bericht'], $document['steps'][1]['attach']);
        $this->assertContains(['command' => 'report.run', 'report' => $report->uuid], $document['effect']);
        $this->assertSame([], ProcessDefinitionForm::check($page->get('data.document'), $this->table()->app_id)['errors']);
    }

    public function test_an_export_mailed_and_a_work_are_built_in_the_form(): void
    {
        config(['work.types' => [...(array) config('work.types'), StartableWork::class]]);
        $this->table()->update(['export_enabled' => true]);

        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'export', 'name' => ['de' => 'Export']])
            ->set('data.run.select.enabled', false)
            ->set('data.run.first', [
                'a' => ['type' => 'export', 'id' => '', 'table' => 'rechnungen', 'where' => "status = 'offen'", 'fields' => ['nummer'], 'format' => 'xlsx',
                    'wait' => true, 'as' => 'export', 'on_error' => 'fail'],
                'b' => ['type' => 'work', 'id' => '', 'work' => StartableWork::KEY, 'params' => ['total' => '3', 'bis' => ''],
                    'wait' => false, 'as' => '', 'on_error' => 'fail'],
                'c' => ['type' => 'mail', 'id' => '', 'starter' => false, 'address' => 'chef@example.ch', 'subject' => ['de' => 'Export'], 'text' => [], 'attach' => ['export']],
            ])
            ->call('runFormChanged')
            ->assertSee('Daten exportieren')
            ->assertSee('Arbeit starten')
            ->assertSee('@export (Export „Rechnungen“)');

        $document = $this->jsonDocument($page);

        $this->assertSame(['export.start', 'work.start', 'mail'], array_column($document['steps'], 'command'));
        $this->assertSame(['total' => '3'], $document['steps'][1]['params']);
        $this->assertArrayNotHasKey('wait', $document['steps'][1]);
        $this->assertContains(['command' => 'export.start', 'table' => 'rechnungen'], $document['effect']);
        $this->assertSame([], ProcessDefinitionForm::check($page->get('data.document'), $this->table()->app_id)['errors']);
    }

    public function test_a_report_copy_with_its_menu_entry_is_built_in_the_form(): void
    {
        $table = $this->table()->loadMissing('fields');
        $report = Report::query()->create(['name' => 'Offene Rechnungen', 'is_shared' => true, 'owner_id' => $this->admin->id, 'app_id' => $table->app_id,
            'definition' => ['base' => $table->id, 'fields' => [['key' => 'nummer', 'path' => [], 'field' => $table->fields->firstWhere('name', 'nummer')?->id]]]]);
        Menu::query()->create(['app_id' => $table->app_id, 'label' => 'Auswertungen', 'system_key' => SystemMenus::REPORTS, 'sort_order' => 10]);

        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $table->app_id, 'key' => 'kopie', 'name' => ['de' => 'Kopie']])
            ->set('data.run.select.enabled', false)
            ->set('data.run.first', [
                'a' => ['type' => 'report_create', 'id' => '', 'from' => $report->uuid, 'name' => 'Rechnungen Kopie', 'description' => '', 'as' => 'neu'],
                'b' => ['type' => 'menu_create', 'id' => '', 'label' => ['de' => '{{@neu.title}}'], 'target' => 'report', 'report' => '@neu', 'table' => null,
                    'parent' => null, 'icon' => '', 'position' => '1', 'as' => ''],
            ])
            ->call('runFormChanged')
            ->assertSee('Auswertung anlegen')
            ->assertSee('Menüeintrag anlegen')
            ->assertSee('@neu – neue Auswertung „Rechnungen Kopie“');

        $document = $this->jsonDocument($page);

        $this->assertSame([
            ['id' => 'report_create', 'block' => 'command', 'command' => 'report.create', 'from' => $report->uuid, 'name' => 'Rechnungen Kopie', 'as' => 'neu'],
            ['id' => 'menu_create', 'block' => 'command', 'command' => 'menu.create', 'label' => ['de' => '{{@neu.title}}'], 'report' => '@neu', 'position' => 1],
        ], $document['steps']);
        $this->assertEqualsCanonicalizing([['command' => 'report.create', 'table' => 'rechnungen'], ['command' => 'menu.create', 'table' => null]], $document['effect']);
        $this->assertSame([], ProcessDefinitionForm::check($page->get('data.document'), $table->app_id)['errors']);
    }

    public function test_the_json_fills_the_form_and_a_run_beyond_the_form_locks_it(): void
    {
        $definition = $this->define($this->dunning(), approve: false);
        $page = Livewire::test(EditProcessDefinition::class, ['record' => $definition->getRouteKey()])
            ->assertSet('data.run_locked', false)
            ->assertSet('data.run.select.table', 'rechnungen');

        $document = $this->dunning();
        $document['steps'][0]['where'] = "status = 'bezahlt'";
        $page->set('data.document', ProcessDefinitionForm::encode($document))
            ->assertSet('data.run.select.where', "status = 'bezahlt'")
            ->assertSet('data.run_locked', false);

        // Ein Befehl ohne Baustein sperrt nur seinen Schritt (P5.3a): Das Formular schreibt weiter, der Schritt bleibt im Wortlaut.
        $foreign = ['id' => 'weg', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen', 'where' => 'mahnstufe > 5', 'values' => ['mahnstufe' => '5']];
        $document['steps'][2]['do'][] = $foreign;
        $page->set('data.document', ProcessDefinitionForm::encode($document))
            ->assertSet('data.run_locked', false)
            ->assertSee(__('processes.ui.run_form.raw_locked'))
            ->set('data.run.select.where', "status = 'offen'")
            ->call('runFormChanged');
        $written = (array) ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertSame("status = 'offen'", $written['steps'][0]['where']);
        $this->assertSame($foreign, $written['steps'][2]['do'][2]);

        // Ein Lauf ohne die feste Form sperrt weiterhin das ganze Formular; eine Änderung schreibt dann nichts mehr.
        unset($document['steps'][2]);
        $json = ProcessDefinitionForm::encode($document);
        $page->set('data.document', $json)
            ->assertSet('data.run_locked', true)
            ->set('data.run.select.where', '')
            ->call('runFormChanged')
            ->assertSet('data.document', $json);
    }

    public function test_saving_keeps_what_the_form_does_not_edit(): void
    {
        $definition = $this->define($this->dunning(['schedule' => ['preview' => 'skip'], 'limits' => ['max_records' => 50]]), approve: false);

        $page = Livewire::test(EditProcessDefinition::class, ['record' => $definition->getRouteKey()])
            ->set('data.run.preview.enabled', false)
            ->call('runFormChanged');
        $document = $this->jsonDocument($page);

        $this->assertSame(['select', 'foreach'], array_column($document['steps'], 'block'));
        $this->assertSame(['preview' => 'skip'], $document['schedule']);
        $this->assertSame(['max_records' => 50], $document['limits']);
        $this->assertSame('mahnlauf', $document['key']);

        $page->call('save')->assertHasNoFormErrors();
        $this->assertEquals($document, $definition->refresh()->latestVersion()?->document());
    }

    public function test_a_personal_run_stays_without_effect_and_keeps_its_limit(): void
    {
        $user = $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')]);
        $this->actingAs($user);

        $page = Livewire::withQueryParams(['personal' => 1])->test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'name' => ['de' => 'Meine Mahnungen']])
            ->set('data.run.select.table', 'rechnungen')
            ->set('data.run.steps', ['s' => ['type' => 'update', 'id' => '', 'values' => ['v' => ['field' => 'mahnstufe', 'formula' => 'mahnstufe + 1']]]])
            ->call('runFormChanged');
        $document = $this->jsonDocument($page);

        $this->assertArrayNotHasKey('effect', $document);
        $this->assertSame(['max_records' => 100], $document['limits']);
        $this->assertSame(['rechnungen' => 'Rechnungen'], (new RunBlockHost)->tables($page->instance()));
        $this->assertTrue((new RunBlockHost)->starterOnly($page->instance()));
    }

    public function test_the_formula_editor_knows_parameters_fields_and_variables(): void
    {
        $run = (array) RunDocumentForm::state($this->dunning());
        $run['steps']['neu'] = ['type' => 'create', 'id' => '', 'table' => 'rechnungen', 'as' => 'kopie', 'values' => []];
        $table = $this->table();

        $selection = RunFormulaContexts::selection($table, $run, false);
        $this->assertSame('ok', $selection->check('faellig_am < add_days(param(stichtag), -30)')['state']);
        $this->assertSame('error', $selection->check('faellig_am < param(unbekannt)')['state']);
        $this->assertContains('param(stichtag)', array_column(array_merge(...array_column($selection->groups, 'items')), 'insert'));

        $condition = RunFormulaContexts::condition($table, $run, false);
        $this->assertSame('ok', $condition->check('mahnstufe >= 2 and gebuehr < param(gebuehr)')['state']);
        $this->assertSame('error', $condition->check('unbekannt = 1')['state']);
        $this->assertContains('@kopie', array_column(array_merge(...array_column($condition->groups, 'items')), 'insert'));

        $value = RunFormulaContexts::value($table, $run, false, $table->fields->firstWhere('name', 'gemahnt_am'));
        $this->assertSame('ok', $value->check('param(stichtag)')['state']);
        $this->assertSame('error', $value->check("'morgen'")['state']);

        $this->assertSame('ok', RunFormulaContexts::default('stichtag', 'date', $run, $table->app_id, false)->check('today()')['state']);
        $this->assertSame('error', RunFormulaContexts::default('stichtag', 'date', $run, $table->app_id, false)->check('mahnstufe')['state']);
    }

    public function test_change_and_delete_offer_the_hit_parents_and_created_records(): void
    {
        $page = Livewire::test(CreateProcessDefinition::class)
            ->fillForm(['app_id' => $this->table()->app_id])
            ->set('data.run.select.table', 'rechnungen')
            ->set('data.run.steps', ['s' => ['type' => 'create', 'id' => '', 'table' => 'rechnungen', 'as' => 'kopie', 'values' => []]]);
        $host = new RunBlockHost;

        $this->assertArrayHasKey('@kopie', $host->recordTargets($page->instance()));
        $this->assertSame('rechnungen', $host->recordTable($page->instance(), '@kopie'));
        $this->assertSame('', $host->recordTable($page->instance(), ''));
    }
}
