<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\Apps\Concept\AppConcepts;
use App\Filament\Resources\Reports\Pages\ReportDesigner;
use App\Models\App;
use App\Models\AssistantSession;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Report;
use App\Models\User;
use App\Reports\Assistant\AssistantClient;
use App\Reports\Assistant\AssistantReply;
use App\Reports\Assistant\ProposalSchema;
use App\Reports\Assistant\ReportAssistant;
use App\Reports\Editor\DesignerState;
use App\Reports\Editor\FieldCatalog;
use App\Reports\ReportRunner;
use App\Services\DynamicSchemaService;
use App\Settings\AppSettings;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** KI-Assistent im Auswertungs-Editor (mit Modell-Attrappe, ohne Netz). */
class ReportAssistantTest extends DynamicDataTestCase
{
    private User $admin;

    private FakeAssistantClient $fake;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);

        $schema = app(DynamicSchemaService::class);
        $schema->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'ort', 'label' => 'Ort', 'type' => 'select', 'options' => ['options' => [['value' => 'ber', 'label' => 'Berlin'], ['value' => 'ham', 'label' => 'Hamburg']]]],
        ]);
        $schema->createTable(['name' => 'bestellungen', 'label' => 'Bestellungen'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
        ]);
        $acme = DynamicRecord::forTableName('kunden')->create(['name' => 'ACME Geheim AG', 'ort' => 'ber']);
        DynamicRecord::forTableName('bestellungen')->create(['nummer' => 'B-4711', 'kunde_id' => $acme->id, 'datum' => '2026-02-20', 'betrag' => '50.50']);

        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->ai_send_choices = true;
        $settings->save();

        $this->fake = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->fake);
    }

    private function table(string $name): int
    {
        return (int) CustomTable::query()->where('name', $name)->value('id');
    }

    private function fieldIdOf(string $qualified): int
    {
        [$table, $field] = explode('.', $qualified);

        return (int) CustomTable::query()->where('name', $table)->sole()->fields()->where('name', $field)->value('id');
    }

    /** @param  list<string>  $path */
    private function ref(string $field, array $path = []): string
    {
        return FieldCatalog::ref(array_map($this->fieldIdOf(...), $path), $this->fieldIdOf($field));
    }

    /** @return array<string, mixed> */
    private function proposal(array $overrides = []): array
    {
        return [...[
            'kind' => 'report',
            'question' => null,
            'title' => 'Umsatz je Monat 2026',
            'base' => $this->table('bestellungen'),
            'rows' => [['ref' => $this->ref('bestellungen.datum'), 'bucket' => 'month']],
            'columns' => [],
            'values' => [['agg' => 'sum', 'ref' => $this->ref('bestellungen.betrag')]],
            'filters' => [['ref' => $this->ref('bestellungen.datum'), 'op' => 'between', 'value' => '2026-01-01', 'value_to' => '2026-12-31', 'values' => []]],
            'sort' => null,
            'limit' => null,
            'visual' => 'bar',
        ], ...$overrides];
    }

    public function test_proposal_sorts_in_several_levels_and_still_accepts_a_single_one(): void
    {
        $levels = ProposalSchema::toState($this->proposal(['sort' => [
            ['target' => 'value', 'index' => 0, 'dir' => 'desc'],
            ['target' => 'row', 'index' => 0, 'dir' => 'asc'],
            ['target' => 'value', 'index' => 0, 'dir' => 'asc'],
        ]]))['sort'];
        $this->assertSame([['token' => 'value:0', 'dir' => 'desc'], ['token' => 'row:0', 'dir' => 'asc']], $levels, 'Jede Spalte höchstens einmal.');

        $this->assertSame([['token' => 'row:0', 'dir' => 'desc']], ProposalSchema::toState($this->proposal(['sort' => ['target' => 'row', 'index' => 0, 'dir' => 'desc']]))['sort']);
        $this->assertSame([], ProposalSchema::toState($this->proposal(['sort' => null]))['sort']);

        [$definition] = DesignerState::fromArray(ProposalSchema::toState($this->proposal(['sort' => $levels = [
            ['target' => 'value', 'index' => 0, 'dir' => 'desc'],
            ['target' => 'row', 'index' => 0, 'dir' => 'asc'],
        ]])))->toDefinition();
        $this->assertSame(['desc', 'asc'], array_column($definition->sort, 'dir'));
        $this->assertSame([$definition->measures[0]['key'], $definition->groups[0]], array_column($definition->sort, 'key'));
    }

    public function test_valid_proposal_fills_the_designer_and_is_logged(): void
    {
        $this->fake->push($this->proposal());

        Livewire::test(ReportDesigner::class)
            ->assertSeeHtml('data-assistant-dock="reports"')
            ->assertSee('Heute noch 50 Anfragen.')
            ->set('assistantPrompt', 'Umsatz pro Monat für 2026 als Balken')
            ->call('askAssistant')
            ->assertSet('state.base', $this->table('bestellungen'))
            ->assertSet('state.visual', 'bar')
            ->assertSet('state.values.0.agg', 'sum')
            ->assertSet('state.rows.0.bucket', 'month')
            ->assertSet('meta.name', 'Umsatz je Monat 2026')
            ->assertSeeHtml('data-assistant-dock-entry="applied"')
            ->assertSee('Summe Betrag je Monat (Datum)')
            ->assertSee('Vorschlag übernommen');

        // System: Anweisungen + Datenmodell (zwischengespeichert); Anfrage mit Text, Datum und aktuellem Stand.
        $request = $this->fake->requests[0];
        $this->assertTrue($request['system'][1]['cache']);
        $this->assertStringContainsString('"label":"Bestellungen"', $request['system'][1]['text']);
        $this->assertStringContainsString('Request: Umsatz pro Monat für 2026 als Balken', $request['messages'][0]['content']);
        $this->assertSame(ProposalSchema::schema(), $request['schema']);

        $log = Activity::query()->where('event', ReportAssistant::EVENT)->sole();
        $this->assertSame($this->admin->id, $log->causer_id);
        // assertEquals: MySQL speichert JSON mit sortierten Schlüsseln.
        $this->assertEquals(['anfrage' => 'Umsatz pro Monat für 2026 als Balken', 'ergebnis' => 'report', 'modell' => 'fake-model', 'tokens_ein' => 2000, 'tokens_aus' => 150, 'tokens_cache' => 800], $log->attribute_changes['attributes']);
    }

    public function test_values_of_child_records_are_proposed_as_a_list_column(): void
    {
        // Kunden mit den Nummern ihrer Bestellungen in einer Zelle (B-239): Referenz „~<via>:<feld>“.
        $child = '~'.$this->fieldIdOf('bestellungen.kunde_id').':'.$this->fieldIdOf('bestellungen.nummer');
        $this->fake->push($this->proposal([
            'base' => $this->table('kunden'),
            'rows' => [['ref' => $this->ref('kunden.name'), 'bucket' => null], ['ref' => $child, 'bucket' => null]],
            'values' => [],
            'filters' => [],
            'visual' => 'table',
        ]));

        Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Kunden mit ihren Bestellnummern')
            ->call('askAssistant')
            ->assertSet('state.rows.1.ref', $child)
            ->assertSee('Liste: Name und Bestellungen › Nummer (Liste)')
            ->assertSee('B-4711');

        $this->assertStringContainsString('~<via>/<path>:<field id>', $this->fake->requests[0]['system'][0]['text']);
        $this->assertCount(1, $this->fake->requests, 'ohne Korrekturrunde');
    }

    public function test_only_the_data_model_of_the_person_is_sent_never_records(): void
    {
        $user = $this->userWithPermissions(['reports.view', 'reports.create', 'reports.assistant', 'data.bestellungen.view']);
        $this->actingAs($user);
        $this->fake->push($this->proposal());
        app(ReportAssistant::class)->propose($user, 'Bestellungen je Monat', []);

        $sent = $this->fake->sentText();
        $this->assertStringContainsString('Bestellungen', $sent);
        $this->assertStringNotContainsString('"label":"Kunden"', $sent, 'Ohne Leserecht keine Tabelle.');
        $this->assertStringNotContainsString('Berlin', $sent);
        foreach (['ACME Geheim AG', 'B-4711', '50.50', '2026-02-20'] as $record) {
            $this->assertStringNotContainsString($record, $sent, 'Keine Datensätze.');
        }

        // Mit Leserecht auf Kunden: Auswahlwerte nur, solange sie übertragen werden dürfen.
        $this->fake->push($this->proposal());
        app(ReportAssistant::class)->propose($this->admin, 'x', []);
        $this->assertStringContainsString('"choices":[{"value":"ber","label":"Berlin"}', $this->fake->requests[1]['system'][1]['text']);
        // Verknüpfungsfelder nennen, was sie anzeigen (Anzeigefelder des verknüpften Datensatzes).
        $this->assertStringContainsString('"label":"Kunde","type":"relation","to":'.$this->table('kunden').',"shows":["Name"]', $this->fake->requests[1]['system'][1]['text']);
        $settings = app(AppSettings::class);
        $settings->ai_send_choices = false;
        $settings->save();
        $this->fake->push($this->proposal());
        app(ReportAssistant::class)->propose($this->admin, 'x', []);
        $this->assertStringNotContainsString('Berlin', $this->fake->requests[2]['system'][1]['text']);
    }

    public function test_the_business_concept_of_the_app_goes_along_only_for_who_may_read_it(): void
    {
        $app = App::query()->findOrFail((int) CustomTable::query()->where('name', 'bestellungen')->value('app_id'));
        $this->admin->forceFill(['current_app_id' => $app->id])->save();
        app(AppConcepts::class)->store($this->admin, 'A-01: Umsatz je Monat als Balken.', $app);

        $this->fake->push($this->proposal());
        app(ReportAssistant::class)->propose($this->admin, 'Erstelle A-01', []);
        $concept = $this->fake->requests[0]['system'][2];
        $this->assertTrue($concept['cache'], 'Zwischengespeichert wie das Datenmodell.');
        $this->assertStringContainsString('A-01: Umsatz je Monat als Balken.', $concept['text']);
        $this->assertStringContainsString('build the first one only', $concept['text']);
        Livewire::test(ReportDesigner::class)->assertSee('das Fachkonzept der App');

        // Ohne „App gestalten“ in der App bleibt das Konzept zu Hause.
        $user = $this->userWithPermissions(['reports.view', 'reports.create', 'reports.assistant', 'data.bestellungen.view']);
        $user->forceFill(['current_app_id' => $app->id])->save();
        $this->actingAs($user);
        $this->fake->push($this->proposal());
        app(ReportAssistant::class)->propose($user, 'Erstelle A-01', []);
        $this->assertCount(2, $this->fake->requests[1]['system']);
        $this->assertStringNotContainsString('A-01: Umsatz', json_encode($this->fake->requests[1], JSON_UNESCAPED_UNICODE));
    }

    public function test_invalid_proposal_gets_one_correction_round(): void
    {
        $this->fake->push($this->proposal(['values' => [['agg' => 'sum', 'ref' => ':999999']]]))
            ->push($this->proposal());

        $result = app(ReportAssistant::class)->propose($this->admin, 'Umsatz', []);

        $this->assertSame('report', $result->status);
        $this->assertCount(2, $this->fake->requests);
        $this->assertStringContainsString('Feld :999999 gibt es nicht', end($this->fake->requests[1]['messages'])['content']);

        // Zweimal ungültig: Meldung, kein Vorschlag.
        $this->fake->push($this->proposal(['visual' => 'pie', 'rows' => []]))->push($this->proposal(['visual' => 'pie', 'rows' => []]));
        Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Torte')
            ->call('askAssistant')
            ->assertSet('state.base', null)
            ->assertSeeHtml('data-assistant-dock-entry="error"')
            ->assertSee('Kein gültiger Vorschlag');
    }

    public function test_formulas_become_calculated_values_and_columns(): void
    {
        $betrag = $this->ref('bestellungen.betrag');
        $formula = static fn (?string $text, ?string $label = null, ?int $scale = null): array => ['formula' => $text, 'label' => $label, 'scale' => $scale];

        // Berechneter Wert; Text statt Zahl und unlesbare Formel gehen zur Korrektur zurück.
        $this->fake
            ->push($this->proposal(['values' => [['agg' => 'sum', 'ref' => null, ...$formula('['.$this->ref('bestellungen.nummer').'] * 2', 'X', 2)], ['agg' => 'sum', 'ref' => null, ...$formula('['.$betrag.'] * (', 'Y', 2)]]]))
            ->push($this->proposal(['values' => [['agg' => 'sum', 'ref' => null, ...$formula('['.$betrag.'] × 1.19', 'Brutto', 2)]]]));

        Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Bruttoumsatz je Monat')
            ->call('askAssistant')
            ->assertSeeHtml('data-assistant-dock-entry="applied"')
            ->assertSet('state.values.0.expr', ['op' => '*', 'left' => ['field' => $betrag], 'right' => ['num' => '1.19']])
            ->assertSet('state.values.0.label', 'Brutto')
            ->assertSee('Brutto')
            ->assertSeeHtml('[60.095]');

        $correction = end($this->fake->requests[1]['messages'])['content'];
        $this->assertStringContainsString('„Nummer“ ist keine Zahl', $correction);
        $this->assertStringContainsString('Formel nicht lesbar', $correction);

        // Berechnete Spalte nur in Listen; die aktuelle Formel geht als Text mit Referenzen an das Modell.
        $list = ['rows' => [['ref' => $this->ref('bestellungen.nummer'), 'bucket' => null, ...$formula(null)], ['ref' => '', 'bucket' => null, ...$formula('round(['.$betrag.'] / 3; 1)', 'Drittel', 1)]], 'values' => [], 'filters' => [], 'visual' => 'table'];
        $this->fake->push($this->proposal([...$list, 'values' => [['agg' => 'count', 'ref' => null, ...$formula(null)]]]))->push($this->proposal($list));

        $result = app(ReportAssistant::class)->propose($this->admin, 'Liste mit Drittel', []);
        $this->assertSame('report', $result->status);
        $this->assertStringContainsString('nur in Listen', end($this->fake->requests[3]['messages'])['content']);
        $this->assertSame(['Drittel', 1], [$result->state['rows'][1]['label'], $result->state['rows'][1]['scale']]);

        $this->fake->push($this->proposal($list));
        app(ReportAssistant::class)->propose($this->admin, 'sortiere absteigend', $result->state);
        $this->assertStringContainsString('"formula":"round(['.$betrag.'] ÷ 3; 1)"', end($this->fake->requests[4]['messages'])['content']);

        // Datumsfunktionen (B-184, B-167): eine Spalte mit Ergebnis Datum geht ohne Korrektur durch.
        $datum = $this->ref('bestellungen.datum');
        $due = ['rows' => [['ref' => $this->ref('bestellungen.nummer'), 'bucket' => null, ...$formula(null)], ['ref' => '', 'bucket' => null, ...$formula('add_days(['.$datum.']; 30)', 'Zahlbar bis', 0)]], 'values' => [], 'filters' => [], 'visual' => 'table'];
        $this->fake->push($this->proposal($due));

        $result = app(ReportAssistant::class)->propose($this->admin, 'Liste mit Zahlungsziel 30 Tage', []);
        $this->assertSame('report', $result->status);
        $this->assertSame(['call' => 'add_days', 'args' => [['field' => $datum], ['num' => '30']]], $result->state['rows'][1]['expr']);
        $this->assertCount(6, $this->fake->requests, 'Keine Korrekturrunde.');
        $this->assertStringContainsString('add_days(date; n)', (string) json_encode($this->fake->requests[5]['system']));
    }

    public function test_calculated_columns_can_be_filtered(): void
    {
        DynamicRecord::forTableName('bestellungen')->create(['nummer' => 'B-4712', 'datum' => now()->addDays(5)->toDateString(), 'betrag' => '10']);
        $datum = $this->ref('bestellungen.datum');
        $list = fn (string $formula, array ...$filters): array => $this->proposal([
            'rows' => [
                ['ref' => $this->ref('bestellungen.nummer'), 'bucket' => null, 'formula' => null, 'label' => null, 'scale' => null],
                ['ref' => '', 'bucket' => null, 'formula' => $formula, 'label' => 'Berechnet', 'scale' => 0],
            ],
            'values' => [],
            'filters' => array_map(static fn (array $f): array => [...['value' => null, 'value_to' => null, 'values' => []], ...$f], $filters),
            'visual' => 'table',
        ]);
        $numbers = function (array $state): array {
            [$definition] = DesignerState::fromArray($state)->toDefinition();

            return array_column(app(ReportRunner::class)->run($definition, $this->admin)->rows, 'f1');
        };

        // Überfällig (Zahl), fällig in den nächsten 14 Tagen (Zahl, zwischen), Zahlungsziel erreicht (Datum): ohne Korrektur.
        $cases = [
            [$list('days_between(['.$datum.']; today())', ['ref' => '#2', 'op' => 'gt', 'value' => '0']), ['op' => 'gt', 'value' => '0', 'value_to' => null], ['B-4711']],
            [$list('days_between(today(); ['.$datum.'])', ['ref' => '#2', 'op' => 'between', 'value' => '0', 'value_to' => '14']), ['op' => 'between', 'value' => '0', 'value_to' => '14'], ['B-4712']],
            [$list('add_days(['.$datum.']; 30)', ['ref' => '#2', 'op' => 'until_today']), ['op' => 'until_today', 'value' => null, 'value_to' => null], ['B-4711']],
        ];

        foreach ($cases as $i => [$proposal, $filter, $expected]) {
            $this->fake->push($proposal);
            $result = app(ReportAssistant::class)->propose($this->admin, 'Fall '.$i, []);

            $this->assertSame('report', $result->status);
            $this->assertCount($i + 1, $this->fake->requests, 'Keine Korrekturrunde.');
            $this->assertSame($filter, $result->state['rows'][1]['filter']);
            $this->assertSame([], $result->state['filters']);
            $this->assertSame($expected, $numbers($result->state));
        }

        // Folgeanfrage: Der Filter der berechneten Spalte geht als "#2" an das Modell (vorher ging er verloren).
        $this->fake->push($proposal);
        app(ReportAssistant::class)->propose($this->admin, 'sortiere', $result->state);
        $this->assertStringContainsString('{"ref":"#2","op":"until_today"', end($this->fake->requests[3]['messages'])['content']);
        $this->assertStringContainsString('{"ref": "#2", "op": "gt", "value": "0"}', $this->fake->requests[3]['system'][0]['text']);

        // Unpassend: Feldzeile, zweiter Filter, Operator und Wert, Datum statt Zahl, gruppierte Auswertung → Korrekturrunde.
        $overdue = 'days_between(['.$datum.']; today())';
        $wrong = [
            [$list($overdue, ['ref' => '#1', 'op' => 'gt', 'value' => '0']), 'Filter #1: Ein Filter mit #n'],
            [$list($overdue, ['ref' => '#2', 'op' => 'gt', 'value' => '0'], ['ref' => '#2', 'op' => 'lt', 'value' => '30']), 'Filter #2: Ein Filter mit #n'],
            [$list($overdue, ['ref' => '#2', 'op' => 'in', 'values' => ['1', '2']]), 'Dieser Filter passt nicht zum Feld „Berechnet“'],
            [$list($overdue, ['ref' => '#2', 'op' => 'last_days', 'value' => '7']), 'Dieser Filter passt nicht zum Feld „Berechnet“'],
            [$list($overdue, ['ref' => '#2', 'op' => 'gt', 'value' => '2026-01-01']), 'Der Filterwert für „Berechnet“ ist ungültig'],
            [$list('add_days(['.$datum.']; 30)', ['ref' => '#2', 'op' => 'gt', 'value' => 'heute']), 'Der Filterwert für „Berechnet“ ist ungültig'],
            [[...$list($overdue), 'rows' => [['ref' => $datum, 'bucket' => 'month', 'formula' => null, 'label' => null, 'scale' => null]], 'values' => [['agg' => 'count', 'ref' => null, 'formula' => null, 'label' => null, 'scale' => null]], 'filters' => [['ref' => '#1', 'op' => 'gt', 'value' => '0', 'value_to' => null, 'values' => []]]], 'Filter #1: Ein Filter mit #n'],
        ];

        foreach ($wrong as [$proposal, $message]) {
            $this->fake->push($proposal)->push($this->proposal());
            $before = count($this->fake->requests);

            $this->assertSame('report', app(ReportAssistant::class)->propose($this->admin, 'falsch', [])->status);
            $this->assertCount($before + 2, $this->fake->requests);
            $this->assertStringContainsString($message, end($this->fake->requests[$before + 1]['messages'])['content']);
        }
    }

    public function test_figures_from_values_refer_to_values_and_grouped_number_columns(): void
    {
        $betrag = $this->ref('bestellungen.betrag');
        $calc = static fn (string $formula, string $label): array => ['agg' => 'calc', 'ref' => null, 'formula' => $formula, 'label' => $label, 'scale' => 2];
        $plain = static fn (string $agg, ?string $ref): array => ['agg' => $agg, 'ref' => $ref, 'formula' => null, 'label' => null, 'scale' => null];
        $rows = [['ref' => $this->ref('bestellungen.kunde_id'), 'bucket' => null, 'formula' => null, 'label' => null, 'scale' => null], ['ref' => $betrag, 'bucket' => null, 'formula' => null, 'label' => null, 'scale' => null]];
        $values = [$plain('sum', $betrag), $plain('count', null)];

        // Verweis auf eine andere Kennzahl geht zur Korrektur zurück.
        $this->fake
            ->push($this->proposal(['rows' => $rows, 'values' => [...$values, $calc('[#1] / [#2]', 'Je Bestellung'), $calc('[#3] * 2', 'Doppelt')], 'filters' => [], 'visual' => 'table']))
            ->push($this->proposal(['rows' => $rows, 'values' => [...$values, $calc('[#1] / [#2]', 'Je Bestellung'), $calc('['.$betrag.'] * [#2]', 'Betrag mal Anzahl')], 'filters' => [], 'visual' => 'table']));

        $result = app(ReportAssistant::class)->propose($this->admin, 'Betrag je Bestellung', []);

        $this->assertSame('report', $result->status);
        $this->assertCount(2, $this->fake->requests);
        $this->assertStringContainsString('Unbekanntes Feld', end($this->fake->requests[1]['messages'])['content']);
        $this->assertSame(['op' => '/', 'left' => ['field' => 'm1'], 'right' => ['field' => 'm2']], $result->state['values'][2]['calc']);
        $this->assertSame(['op' => '*', 'left' => ['field' => '@'.$betrag], 'right' => ['field' => 'm2']], $result->state['values'][3]['calc']);

        [$definition] = DesignerState::fromArray($result->state)->toDefinition();
        $rowsOut = app(ReportRunner::class)->run($definition, $this->admin)->rows;
        $this->assertEqualsWithDelta(50.5, (float) $rowsOut[0]['m3'], 0.001);

        // Folgeanfrage: Die Kennzahl geht mit Positionen und Feldreferenz an das Modell.
        $this->fake->push($this->proposal(['rows' => $rows, 'values' => $values, 'filters' => [], 'visual' => 'table']));
        app(ReportAssistant::class)->propose($this->admin, 'sortiere', $result->state);
        $last = end($this->fake->requests[2]['messages'])['content'];
        $this->assertStringContainsString('"formula":"[#1] ÷ [#2]"', $last);
        $this->assertStringContainsString('"formula":"['.$betrag.'] × [#2]"', $last);
    }

    public function test_question_and_follow_up_keep_the_conversation(): void
    {
        $this->fake->push([...$this->proposal(), 'kind' => 'question', 'question' => 'Meinen Sie mit Umsatz den Betrag der Bestellungen?', 'base' => null, 'rows' => [], 'values' => [], 'filters' => [], 'visual' => 'table'])
            ->push($this->proposal())
            ->push($this->proposal(['visual' => 'line']));

        $designer = Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Umsatz')
            ->call('askAssistant')
            ->assertSet('assistantAwaitsAnswer', true)
            ->assertSee('Meinen Sie mit Umsatz den Betrag der Bestellungen?')
            ->assertSet('state.base', null)
            ->set('assistantPrompt', 'Ja, je Monat')
            ->call('askAssistant')
            ->assertSet('state.visual', 'bar')
            ->set('assistantPrompt', 'als Linie')
            ->call('askAssistant')
            ->assertSet('state.visual', 'line');

        // Die dritte Anfrage kennt den bisherigen Verlauf und den aktuellen Stand.
        $messages = $this->fake->requests[2]['messages'];
        $this->assertCount(5, $messages);
        $this->assertStringContainsString('"visual":"bar"', end($messages)['content']);

        $designer->call('resetAssistant')->assertSet('assistantHistory', []);
    }

    public function test_question_is_confirmed_with_the_button_or_an_empty_field(): void
    {
        $question = [...$this->proposal(), 'kind' => 'question', 'question' => 'Je Monat zählen?', 'base' => null, 'rows' => [], 'values' => [], 'filters' => [], 'visual' => 'table'];
        $this->fake->push($question)->push($this->proposal())->push($question)->push($this->proposal(['visual' => 'line']));

        $designer = Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Umsatz')->call('askAssistant')
            ->assertSet('assistantAwaitsAnswer', true)
            ->assertSee('Antworten')
            ->assertSeeHtml('data-assistant-confirm')
            // Knopf „Ja, so machen“: geht als Antwort der Person an das Modell und steht im Verlauf.
            ->call('confirmAssistant')
            ->assertSet('assistantAwaitsAnswer', false)
            ->assertSet('state.visual', 'bar')
            ->assertDontSeeHtml('data-assistant-confirm')
            ->assertSee('Ja, so machen.');
        $this->assertStringContainsString('Ja, so machen.', end($this->fake->requests[1]['messages'])['content']);

        // Leeres Feld nach einer Rückfrage: Zustimmung statt „Bitte zuerst beschreiben“.
        $designer->set('assistantPrompt', 'als Linie')->call('askAssistant')
            ->assertSet('assistantAwaitsAnswer', true)
            ->set('assistantPrompt', '')->call('askAssistant')
            ->assertSet('assistantError', null)
            ->assertSet('state.visual', 'line');
        $this->assertCount(4, $this->fake->requests);
        $this->assertStringContainsString('Ja, so machen.', end($this->fake->requests[3]['messages'])['content']);

        // Ohne offene Rückfrage tut der Knopf nichts.
        $designer->call('confirmAssistant');
        $this->assertCount(4, $this->fake->requests);
    }

    public function test_question_with_options_offers_buttons_that_answer_and_survive_a_reload(): void
    {
        $question = [...$this->proposal(), 'kind' => 'question', 'question' => 'Wie gruppieren?', 'options' => ['Je Monat', ' Je Kunde ', 'Je Monat', '', 'Je Jahr', 'Je Quartal', 'Je Woche'], 'base' => null, 'rows' => [], 'values' => [], 'filters' => [], 'visual' => 'table'];
        $this->fake->push($this->proposal(['title' => 'Umsatz je Monat']))->push($question)->push($this->proposal(['visual' => 'line']))->push($question)->push($this->proposal(['visual' => 'bar']));

        Livewire::test(ReportDesigner::class)->set('assistantPrompt', 'Umsatz je Monat')->call('askAssistant')->call('save');
        $report = Report::query()->where('name', 'Umsatz je Monat')->sole();

        // Leere und doppelte Antworten fallen weg, höchstens vier; „Ja, so machen“ nur ohne Auswahl.
        $designer = Livewire::test(ReportDesigner::class, ['record' => $report->id])
            ->set('assistantPrompt', 'anders gruppieren')->call('askAssistant')
            ->assertSet('assistantAwaitsAnswer', true)
            ->assertSeeHtml('data-assistant-dock-answer')
            ->assertSeeInOrder(['Je Monat', 'Je Kunde', 'Je Jahr', 'Je Quartal'])
            ->assertDontSee('Je Woche')
            ->assertDontSeeHtml('data-assistant-confirm')
            ->assertSee(__('assistant.chat.placeholder_option'));
        $this->assertSame(['Je Monat', 'Je Kunde', 'Je Jahr', 'Je Quartal'], AssistantSession::query()->sole()->messages()->get()->last()->blocks[0]['meta']['options']);

        // Nach dem Neuladen steht die Rückfrage mit ihren Knöpfen wieder da; ein Klick ist die Antwort an das Modell.
        Livewire::test(ReportDesigner::class, ['record' => $report->id])
            ->assertSet('assistantAwaitsAnswer', true)
            ->assertSeeHtml('data-assistant-dock-answer')
            ->call('answerAssistant', 'Je Kunde')
            ->assertSet('assistantAwaitsAnswer', false)
            ->assertSet('state.visual', 'line')
            ->assertDontSeeHtml('data-assistant-dock-answer');
        $this->assertStringContainsString('Je Kunde', $this->lastUserText(2));

        // Leeres Feld bei einer Rückfrage mit Auswahl: die erste Antwort (der Vorschlag).
        $designer->set('assistantPrompt', 'nochmals')->call('askAssistant')
            ->set('assistantPrompt', '')->call('askAssistant')
            ->assertSet('state.visual', 'bar');
        $this->assertStringContainsString('Je Monat', $this->lastUserText(4));
        $this->assertStringNotContainsString('Ja, so machen', $this->lastUserText(4));

        // Ohne offene Rückfrage tut ein Knopf nichts.
        $designer->call('answerAssistant', 'Je Kunde');
        $this->assertCount(5, $this->fake->requests);
    }

    private function lastUserText(int $request): string
    {
        return (string) end($this->fake->requests[$request]['messages'])['content'];
    }

    public function test_conversation_survives_a_reload_once_the_report_is_saved(): void
    {
        $this->fake->push($this->proposal(['title' => 'Umsatz je Monat']))->push($this->proposal(['visual' => 'line']));

        Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Umsatz je Monat')->call('askAssistant')
            ->call('save');
        $report = Report::query()->where('name', 'Umsatz je Monat')->sole();
        $session = AssistantSession::query()->sole();
        $this->assertEquals(['assistant' => 'reports', 'subject' => (string) $report->id], $session->context, 'Schlüssel in beliebiger Reihenfolge (JSON in MySQL).');
        $this->assertSame('design', $session->mode);

        // Neu geladen: Verlauf sichtbar, und die nächste Anfrage kennt ihn.
        Livewire::test(ReportDesigner::class, ['record' => $report->id])
            ->assertSee('Umsatz je Monat')
            ->assertSeeHtml('data-assistant-dock-entry="applied"')
            ->assertSet('assistantSessionId', $session->id)
            ->set('assistantPrompt', 'als Linie')->call('askAssistant')
            ->assertSet('state.visual', 'line');
        $this->assertCount(3, $this->fake->requests[1]['messages']);
        $this->assertSame(4, $session->messages()->count());

        // Ein neues Anlegen beginnt leer.
        Livewire::test(ReportDesigner::class)->assertSet('assistantSessionId', null)->assertSeeHtml('data-assistant-dock-intro');
    }

    public function test_undo_restores_the_state_before_the_proposal(): void
    {
        $this->fake->push($this->proposal(['title' => 'Umsatz je Monat']))->push($this->proposal(['visual' => 'line', 'title' => 'Als Linie']));

        Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Umsatz je Monat')->call('askAssistant')
            ->assertDispatched('saft-assistant-applied')
            ->set('assistantPrompt', 'als Linie')->call('askAssistant')
            ->assertSet('state.visual', 'line')
            ->assertSeeHtml('data-assistant-dock-undo')
            ->call('undoAssistant')
            ->assertSet('state.visual', 'bar')
            ->assertSet('meta.name', 'Umsatz je Monat')
            ->assertDontSeeHtml('data-assistant-dock-undo')
            ->assertSee('Rückgängig gemacht');
    }

    public function test_name_follows_the_assistant_until_edited_by_hand(): void
    {
        $this->fake->push($this->proposal(['title' => 'Umsatz je Monat']))
            ->push($this->proposal(['title' => 'Umsatz je Monat als Linie', 'visual' => 'line']))
            ->push($this->proposal(['title' => 'Bestellungen je Kunde']))
            ->push($this->proposal(['title' => 'Etwas anderes']));

        $designer = Livewire::test(ReportDesigner::class)
            ->set('assistantPrompt', 'Umsatz je Monat')->call('askAssistant')
            ->assertSet('meta.name', 'Umsatz je Monat')
            // Anpassung im Gespräch: neuer Name, solange niemand ihn geändert hat.
            ->set('assistantPrompt', 'als Linie')->call('askAssistant')
            ->assertSet('meta.name', 'Umsatz je Monat als Linie')
            // Neu beginnen leert den Namen, der nächste Vorschlag setzt ihn neu.
            ->call('resetAssistant')
            ->assertSet('meta.name', null)
            ->set('assistantPrompt', 'Bestellungen je Kunde')->call('askAssistant')
            ->assertSet('meta.name', 'Bestellungen je Kunde')
            // Von Hand geändert: bleibt, auch nach Neu beginnen.
            ->set('meta.name', 'Mein Bericht')
            ->call('resetAssistant')
            ->assertSet('meta.name', 'Mein Bericht')
            ->set('assistantPrompt', 'etwas anderes')->call('askAssistant')
            ->assertSet('meta.name', 'Mein Bericht');
    }

    public function test_refusal_limits_and_availability(): void
    {
        // Leere Eingabe (z. B. noch einmal senden nach einer Antwort): eigene Meldung, keine Anfrage.
        Livewire::test(ReportDesigner::class)->set('assistantPrompt', '  ')->call('askAssistant')
            ->assertSet('assistantError', 'Bitte zuerst beschreiben, was der Assistent tun soll.');
        $this->assertCount(0, $this->fake->requests);

        $this->fake->push(new AssistantReply(null, 'refusal'));
        Livewire::test(ReportDesigner::class)->set('assistantPrompt', 'x')->call('askAssistant')
            ->assertSeeHtml('data-assistant-dock-entry="error"')
            ->assertSee('hat diese Anfrage nicht bearbeitet');

        config(['ai.daily_limit' => 1]);
        Livewire::test(ReportDesigner::class)->set('assistantPrompt', 'x')->call('askAssistant')
            ->assertSet('assistantError', 'Das Tageslimit von 1 Anfragen ist erreicht. Morgen geht es weiter.');
        $this->assertCount(1, $this->fake->requests);

        // Ohne Recht, abgeschaltet oder ohne Anbieter: unsichtbar.
        $this->actingAs($this->userWithPermissions(['reports.view', 'reports.create']));
        Livewire::test(ReportDesigner::class)->assertDontSeeHtml('data-assistant-dock="reports"')->call('askAssistant')->assertForbidden();

        $this->actingAs($this->admin);
        config(['ai.provider' => 'none']);
        Livewire::test(ReportDesigner::class)->assertDontSeeHtml('data-assistant-dock="reports"');
        config(['ai.provider' => 'anthropic']);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = false;
        $settings->save();
        Livewire::test(ReportDesigner::class)->assertDontSeeHtml('data-assistant-dock="reports"');
    }

    public function test_schema_is_strict(): void
    {
        $check = function (array $node) use (&$check): void {
            if (($node['type'] ?? null) === 'object') {
                $this->assertFalse($node['additionalProperties']);
                $this->assertSame(array_keys($node['properties']), $node['required']);
            }

            foreach (['properties', 'items', 'anyOf'] as $key) {
                foreach ((array) ($node[$key] ?? []) as $child) {
                    if (is_array($child)) {
                        $check($child);
                    }
                }
            }
        };
        $check(ProposalSchema::schema());
        // Antworten einer Rückfrage (B-252): Pflicht-Array aus Texten, kein null.
        $this->assertSame(['type' => 'array', 'items' => ['type' => 'string']], ProposalSchema::schema()['properties']['options']);

        // Grenze des Anbieters: höchstens 16 Eigenschaften mit anyOf bzw. Typ-Liste, sonst 400 Bad Request.
        $unions = 0;
        $count = function (array $node) use (&$count, &$unions): void {
            foreach ((array) ($node['properties'] ?? []) as $property) {
                $unions += isset($property['anyOf']) || is_array($property['type'] ?? null) ? 1 : 0;
                $count($property);
            }

            if (is_array($node['items'] ?? null)) {
                $count($node['items']);
            }

            foreach ((array) ($node['anyOf'] ?? []) as $option) {
                $count($option);
            }
        };
        $count(ProposalSchema::schema());
        $this->assertLessThanOrEqual(ProposalSchema::MAX_UNIONS, $unions);

        $this->assertContains('last_days', ProposalSchema::operators());
        $this->assertContains('is_true', ProposalSchema::operators());

        // Filter auf berechnete Spalten (B-205) brauchen keine neue Eigenschaft: Grammatik des Anbieters ist knapp.
        $this->assertSame(['ref', 'op', 'value', 'value_to', 'values'], array_keys(ProposalSchema::schema()['properties']['filters']['items']['properties']));
    }
}
