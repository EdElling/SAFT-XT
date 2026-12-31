<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Pages\CreateProcess;
use App\Filament\Resources\Processes\Pages\EditProcess;
use App\Filament\Resources\Processes\Schemas\ProcessBlockHost;
use App\Filament\Support\ProcessBlocks\StepFields;
use App\Models\ProcessDefinition;
use App\Models\ProcessVersion;
use App\Processes\Forms\RawPart;
use App\Processes\ProcessUsage;
use App\Processes\ProcessUsages;
use Livewire\Livewire;

/**
 * Formular „Ablauf“ eines Prozesses auf der Seite (B-142 P5.3a, Nr. 99): Formular und JSON im Gleichschritt, gespeichert
 * wird nur das JSON, die Wirkung leitet der Prüfer ab, ein Schritt ohne Baustein ist allein gesperrt, und was im
 * Formular gebaut ist, meldet der Prüfer wie jedes andere Dokument (CONFIG_PERSPECTIVE §8 Nr. 3).
 */
final class ProcessStepsFormTest extends ProcessTestCase
{
    /** @return array<string, mixed> */
    private function jsonDocument(mixed $livewire): array
    {
        return (array) ProcessDefinitionForm::decode($livewire->get('data.document'))['document'];
    }

    /** @return array<string, array<string, mixed>> */
    private function builtSteps(): array
    {
        return [
            'a' => ['type' => 'wait', 'id' => '', 'mode' => 'when', 'when' => "status = 'bezahlt'", 'record' => '', 'timeout_mode' => 'for', 'timeout_amount' => 14, 'timeout_unit' => 'days',
                'on_timeout' => ['x' => ['type' => 'update', 'id' => '', 'record' => '', 'table' => '', 'values' => ['v' => ['field' => 'mahnstufe', 'formula' => 'mahnstufe + 1']]]]],
            'b' => ['type' => 'if', 'id' => '', 'condition' => 'mahnstufe > 2', 'then' => [
                'y' => ['type' => 'if', 'id' => '', 'condition' => 'gebuehr > 0', 'then' => ['z' => ['type' => 'notify', 'id' => '', 'starter' => true, 'title' => ['de' => 'Rechnung {{nummer}}']]], 'else' => []],
            ], 'else' => []],
        ];
    }

    public function test_the_form_writes_the_json_with_the_derived_effect_and_the_process_shows_up_in_the_usages(): void
    {
        $page = Livewire::test(CreateProcess::class)
            ->fillForm(['app_id' => $this->table()->app_id, 'key' => 'ueberwachen', 'name' => ['de' => 'Zahlung überwachen']])
            ->assertSet('data.flow_locked', false)
            ->assertSee(__('processes.ui.flow_form.title'))
            ->set('data.flow.trigger', ['on' => 'record', 'table' => 'rechnungen', 'events' => [], 'fields' => [], 'when' => ''])
            ->set('data.flow.steps', $this->builtSteps())
            ->call('processFormChanged');

        $document = $this->jsonDocument($page);

        $this->assertSame(['on' => 'record', 'table' => 'rechnungen'], $document['trigger']);
        $this->assertSame(['wait', 'if'], array_column($document['steps'], 'block'));
        $this->assertSame(['days' => 14], $document['steps'][0]['timeout']);
        $this->assertSame('if', $document['steps'][1]['then'][0]['block']);
        $this->assertEqualsCanonicalizing(
            [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen'], ['command' => 'notify', 'table' => null]],
            $document['effect'],
        );
        $this->assertSame([], ProcessDefinitionForm::check($page->get('data.document'), $this->table()->app_id)['errors']);

        $page->call('create')->assertHasNoFormErrors();

        $definition = ProcessDefinition::query()->where('key', 'ueberwachen')->sole();
        $this->assertEquals([...$document, 'key' => 'ueberwachen'], $definition->latestVersion()?->document());
        $this->assertArrayNotHasKey('flow', $definition->getAttributes());

        // Der Prüfer meldet die Verweise: Der im Formular gebaute Prozess steht in „Verwendet in“ mit seinen Feldern.
        $usage = collect(app(ProcessUsages::class)->of($this->table()))->first(static fn (ProcessUsage $usage): bool => $usage->definition?->is($definition) ?? false);
        $this->assertNotNull($usage);
        $this->assertEqualsCanonicalizing(['status', 'mahnstufe', 'gebuehr', 'nummer'], $usage->fields);
    }

    public function test_the_json_fills_the_form_and_a_step_without_a_part_is_locked_alone(): void
    {
        $definition = $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
        ]);

        $page = Livewire::test(EditProcess::class, ['record' => $definition->uuid])
            ->assertSet('data.flow_locked', false)
            ->assertSet('data.flow.trigger.table', 'rechnungen');
        $this->assertSame(['wait', 'update'], array_column(array_values($page->get('data.flow.steps')), 'type'));

        $document = $this->jsonDocument($page);
        $document['steps'][] = ['id' => 'alle', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen', 'where' => "status = 'offen'", 'values' => ['gebuehr' => '0']];
        $page->set('data.document', ProcessDefinitionForm::encode($document))
            ->assertSet('data.flow_locked', false)
            ->assertSee(__('processes.ui.run_form.raw_locked'));
        $steps = array_values($page->get('data.flow.steps'));
        $this->assertSame(['wait', 'update', RawPart::TYPE], array_column($steps, 'type'));

        // Das Formular schreibt weiter; der gesperrte Schritt bleibt im Wortlaut.
        $state = $page->get('data.flow.steps');
        $state[array_key_first($state)]['amount'] = 5;
        $page->set('data.flow.steps', $state)->call('processFormChanged');
        $written = $this->jsonDocument($page);
        $this->assertSame(['days' => 5], $written['steps'][0]['for']);
        $this->assertSame($document['steps'][2], $written['steps'][2]);

        // Ein Dokument, das kein Prozess ist, sperrt das ganze Formular.
        $page->set('data.document', ProcessDefinitionForm::encode([...$document, 'steps' => 'x']))
            ->assertSet('data.flow_locked', true)
            ->assertSee(__('processes.ui.flow_form.locked'));
    }

    public function test_the_page_draws_every_part_at_every_depth(): void
    {
        $this->process([['id' => 'x', 'block' => 'end']], ['on' => 'manual'], 'unterprozess');
        $definition = $this->process([
            ['id' => 'frist', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'bis', 'block' => 'wait', 'until' => 'add_days(faellig_am, 10)'],
            ['id' => 'bezahlt', 'block' => 'wait', 'when' => "status = 'bezahlt'", 'timeout' => ['days' => 14], 'on_timeout' => [
                ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
            ]],
            ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['role' => 'Buchhaltung'], 'title' => ['de' => 'Aufschub {{nummer}}'], 'as' => 'entscheid',
                'timeout' => 'add_days(today(), 2)', 'on_timeout' => [['id' => 'zu_spaet', 'block' => 'fail', 'message' => ['de' => 'Niemand hat entschieden']]]],
            ['id' => 'angaben', 'block' => 'human', 'kind' => 'input', 'to' => ['starter' => true], 'title' => ['de' => 'Neuer Termin'], 'as' => 'termin',
                'fields' => [['name' => 'bis', 'type' => 'date', 'label' => ['de' => 'Zahlbar bis'], 'required' => true]]],
            ['id' => 'wenn', 'block' => 'if', 'condition' => '@entscheid.approved', 'then' => [
                ['id' => 'tiefer', 'block' => 'if', 'condition' => 'mahnstufe > 1', 'then' => [
                    ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Aufschub']],
                    ['id' => 'mailen', 'block' => 'command', 'command' => 'mail', 'to' => ['address' => 'buchhaltung@example.ch'], 'subject' => ['de' => 'Aufschub {{nummer}}'], 'text' => ['de' => 'Bewilligt.']],
                ], 'else' => [['id' => 'schluss', 'block' => 'end']]],
            ]],
            ['id' => 'nochmal', 'block' => 'repeat', 'max' => 3, 'until' => "status = 'bezahlt'", 'steps' => [
                ['id' => 'pause', 'block' => 'wait', 'for' => ['hours' => 12]],
            ], 'on_max' => [['id' => 'aufgeben', 'block' => 'fail', 'message' => ['de' => 'Nicht bezahlt']]]],
            ['id' => 'offene', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'offene', 'where' => "status = 'offen'"],
            ['id' => 'je', 'block' => 'foreach', 'in' => '@offene', 'do' => [
                ['id' => 'unter', 'block' => 'call', 'process' => 'unterprozess', 'wait' => false],
                ['id' => 'neu', 'block' => 'command', 'command' => 'record.create', 'table' => 'rechnungen', 'as' => 'kopie', 'values' => ['nummer' => "'K'"]],
            ]],
            ['id' => 'fremd', 'block' => 'command', 'command' => 'record.restore', 'table' => 'rechnungen'],
        ]);

        $page = Livewire::test(EditProcess::class, ['record' => $definition->uuid])
            ->assertOk()
            ->assertSet('data.flow_locked', false)
            ->assertSee(__('processes.ui.flow_form.steps'))
            ->assertSee(__('processes.ui.flow_form.types.human'))
            ->assertSee(__('processes.ui.run_form.raw_locked'))
            ->assertDontSee('processes.ui.')
            ->assertDontSee('rules.ui.');

        $this->assertSame(
            ['wait', 'wait', 'wait', 'human', 'human', 'if', 'repeat', 'select', 'foreach', RawPart::TYPE],
            array_column(array_values($page->get('data.flow.steps')), 'type'),
        );

        // Ohne Änderung schreibt das Formular dasselbe Dokument zurück.
        $before = $this->jsonDocument($page);
        $page->call('processFormChanged');
        $this->assertEquals($before['steps'], $this->jsonDocument($page)['steps']);
    }

    /** Eingeklappt nennt ein Schritt, was in ihm steckt, und eine Nachricht ihren Empfänger. */
    public function test_collapsed_steps_name_their_content_and_recipients(): void
    {
        $definition = $this->process([
            ['id' => 'warten', 'block' => 'wait', 'for' => ['days' => 3]],
            ['id' => 'offen', 'block' => 'if', 'condition' => 'mahnstufe > 0', 'then' => [
                ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => 'Buchhaltung'], 'title' => ['de' => 'Noch offen']],
            ], 'else' => [
                ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '1']],
                ['id' => 'schluss', 'block' => 'end'],
            ]],
        ]);

        Livewire::test(EditProcess::class, ['record' => $definition->uuid])
            ->assertSee('5 Schritte, davon 3 verschachtelt')
            ->assertSee('Bedingung: mahnstufe > 0 · Dann: Nachricht an die Rolle „Buchhaltung“ · Sonst: 2 Schritte')
            ->assertSee('Nachricht an die Rolle „Buchhaltung“: Noch offen');

        // Reste einer früheren Art zählen nicht; ohne Empfänger bleibt die Art stehen.
        $this->assertSame('1 Schritt', StepFields::countLabel([['type' => 'end', 'then' => [['type' => 'end']]], ['type' => null]]));
        $this->assertSame('Nachricht an …: Hallo', StepFields::label(new ProcessBlockHost, ['type' => 'notify', 'title' => ['de' => 'Hallo']]));
        app()->setLocale('fr');
        $this->assertStringStartsWith('Message au rôle « Buchhaltung »', StepFields::label(new ProcessBlockHost, ['type' => 'notify', 'role' => 'Buchhaltung', 'title' => []]));
    }

    public function test_the_host_maps_a_field_of_the_form_to_the_place_of_its_block_in_the_document(): void
    {
        $flow = ['steps' => [
            'a' => ['type' => 'select'],
            'leer' => ['type' => null],
            'b' => ['type' => 'foreach', 'steps' => ['c' => ['type' => 'if', 'then' => ['d' => ['type' => 'update']], 'else' => ['e' => ['type' => 'notify']]]]],
            'f' => ['type' => 'repeat', 'steps' => ['g' => ['type' => 'wait', 'on_timeout' => ['h' => ['type' => 'fail']]]], 'on_max' => ['i' => ['type' => 'end']]],
        ]];
        $host = new ProcessBlockHost;

        foreach ([
            'data.flow.steps.a.where' => 'steps[0]',
            'data.flow.steps.b.steps.c.condition' => 'steps[1].do[0]',
            'data.flow.steps.b.steps.c.then.d.values.x.formula' => 'steps[1].do[0].then[0]',
            'data.flow.steps.b.steps.c.else.e.title' => 'steps[1].do[0].else[0]',
            'data.flow.steps.f.until' => 'steps[2]',
            'data.flow.steps.f.steps.g.on_timeout.h.message' => 'steps[2].steps[0].on_timeout[0]',
            'data.flow.steps.f.on_max.i.id' => 'steps[2].on_max[0]',
            'data.flow.trigger.when' => null,
        ] as $statePath => $documentPath) {
            $this->assertSame($documentPath, $host->documentPath($flow, $statePath), $statePath);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     * @param  array<string, mixed>  $trigger
     */
    private function process(array $steps, array $trigger = ['on' => 'record', 'table' => 'rechnungen'], string $key = 'nachfassen'): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => $key,
            'kind' => 'process',
            'name' => ['de' => 'Rechnung nachfassen', 'en' => 'Follow up invoice'],
        ]);
        ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => $key,
            'trigger' => $trigger,
            'params' => [],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            'steps' => $steps,
        ]]);

        return $definition->refresh();
    }
}
