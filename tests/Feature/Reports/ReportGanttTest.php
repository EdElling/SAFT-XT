<?php

declare(strict_types=1);

namespace Tests\Feature\Reports;

use App\DynamicData\Export\ExportFormat;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\Reports\Pages\ReportDesigner;
use App\Filament\Resources\Reports\Pages\ViewReport;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Widgets\ReportCardWidget;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Report;
use App\Models\User;
use App\Reports\Assistant\ProposalSchema;
use App\Reports\DefinitionResolver;
use App\Reports\Editor\FieldCatalog;
use App\Reports\Export\ReportExporter;
use App\Reports\GanttData;
use App\Reports\InvalidReportException;
use App\Reports\ReportDefinition;
use App\Reports\ReportRunner;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/** Darstellung Zeitstrahl (Gantt) für Listen (B-244). */
class ReportGanttTest extends DynamicDataTestCase
{
    private User $admin;

    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        CarbonImmutable::setTestNow('2026-03-15 10:00:00');
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);

        $this->service()->createTable(['name' => 'vorhaben', 'label' => 'Vorhaben'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string'],
            ['name' => 'beginn', 'label' => 'Beginn', 'type' => 'date'],
            ['name' => 'ende', 'label' => 'Ende', 'type' => 'date'],
            ['name' => 'termin', 'label' => 'Soll-Termin', 'type' => 'date'],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'select', 'options' => ['options' => [
                ['value' => 'hoch', 'label' => 'Hoch'], ['value' => 'mittel', 'label' => 'Mittel'], ['value' => 'tief', 'label' => 'Tief'],
            ]]],
        ]);

        foreach ([
            ['A', '2026-01-05', '2026-02-10', '2026-02-01', 'hoch'],
            ['B', '2026-03-02', null, null, 'mittel'],
            ['C', null, '2026-04-30', null, 'tief'],
            ['D', null, null, null, null],
            ['E', '2026-05-01', '2026-04-01', null, 'hoch'],
        ] as [$titel, $beginn, $ende, $termin, $stufe]) {
            $this->ids[$titel] = (int) DynamicRecord::forTableName('vorhaben')->create(['titel' => $titel, 'beginn' => $beginn, 'ende' => $ende, 'termin' => $termin, 'stufe' => $stufe])->id;
        }
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    /**
     * Liste mit Titel, sortiert nach Titel; Beginn, Ende, Soll-Termin und Stufe nur für den Zeitstrahl.
     *
     * @param  array<string, mixed>  $visual
     * @param  array<string, mixed>  $overrides
     */
    private function definition(array $visual = [], array $overrides = []): ReportDefinition
    {
        $field = fn (string $key, string $name): array => ['key' => $key, 'path' => [], 'field' => $this->fieldId('vorhaben', $name)];

        return ReportDefinition::fromArray([
            'base' => $this->table(),
            'fields' => [$field('f1', 'titel'), $field('f2', 'beginn'), $field('f3', 'ende'), $field('f4', 'termin'), $field('f5', 'stufe')],
            'show' => ['f1'],
            'sort' => [['key' => 'f1', 'dir' => 'asc']],
            'visual' => ['type' => 'gantt', 'start' => 'f2', 'end' => 'f3', 'marker' => 'f4', 'color' => 'f5', 'colors' => ['mittel' => '#991b1b'], 'scale' => 'month', ...$visual],
            ...$overrides,
        ]);
    }

    private function table(): int
    {
        return (int) CustomTable::query()->where('name', 'vorhaben')->value('id');
    }

    private function ref(string $field): string
    {
        return FieldCatalog::ref([], $this->fieldId('vorhaben', $field));
    }

    /** @return array<string, mixed> */
    private function gantt(ReportDefinition $definition, ?string $scale = null, ?string $from = null): array
    {
        $gantt = app(GanttData::class)->build(app(ReportRunner::class)->run($definition, $this->admin), $scale, $from, static fn (int|string $id): string => 'record/'.$id);
        $this->assertNotNull($gantt);

        return $gantt;
    }

    /** @return list<string> */
    private function errors(ReportDefinition $definition): array
    {
        try {
            app(DefinitionResolver::class)->resolve($definition);
        } catch (InvalidReportException $e) {
            return $e->errors;
        }

        return [];
    }

    public function test_timeline_needs_a_list_with_date_fields_and_palette_colours(): void
    {
        $this->assertSame([], $this->errors($this->definition()));

        $grouped = $this->definition(overrides: ['groups' => ['f5'], 'measures' => [['key' => 'm1', 'field' => null, 'agg' => 'count']], 'show' => null, 'sort' => []]);
        $this->assertSame(__('reports.visual_reasons.gantt'), DefinitionResolver::visualReason($grouped, 'gantt'));
        $this->assertNull(DefinitionResolver::visualReason($this->definition(), 'gantt'));

        $this->assertSame([__('reports.errors.gantt_missing', ['role' => 'Ende'])], $this->errors($this->definition(['end' => null])));
        $this->assertSame([__('reports.errors.gantt_date_field', ['label' => 'Titel', 'role' => 'Beginn'])], $this->errors($this->definition(['start' => 'f1'])));
        $this->assertSame([__('reports.errors.gantt_color_field', ['label' => 'Soll-Termin', 'role' => 'Farbe nach'])], $this->errors($this->definition(['color' => 'f4'])));
        $this->assertSame([__('reports.errors.gantt_field', ['role' => 'Marke', 'key' => 'f9'])], $this->errors($this->definition(['marker' => 'f9'])));
        $this->assertSame([__('reports.errors.gantt_compact', ['key' => 'f2'])], $this->errors($this->definition(['compact' => ['f2']])));
        $this->assertSame([__('reports.errors.gantt_palette', ['color' => '#123456'])], $this->errors($this->definition(['colors' => ['hoch' => '#123456']])));
    }

    public function test_bars_follow_the_sort_and_gaps_in_the_dates_are_shown_apart(): void
    {
        $gantt = $this->gantt($this->definition());

        // Ausschnitt Januar bis April (frühester Beginn bis spätestes Ende), 120 Tage; heute 15. März.
        $this->assertSame(['2026-01-01', '2026-04-30', 'month'], [$gantt['from'], $gantt['to'], $gantt['scale']]);
        $this->assertSame(['Jan 2026', 'Feb', 'Mär', 'Apr'], array_column($gantt['ticks'], 'label'));
        $this->assertEqualsWithDelta(73 / 120 * 100, $gantt['today'], 0.001);
        $this->assertSame([], $gantt['weekends']);

        $rows = collect($gantt['rows'])->keyBy('label');
        $this->assertSame(['A', 'B', 'C'], $rows->keys()->all(), 'Sortierung der Auswertung; ohne Termine bzw. Ende vor Beginn nicht im Diagramm.');

        // A: 5. Januar bis 10. Februar (einschliesslich), Soll-Termin 1. Februar überschritten.
        $this->assertEqualsWithDelta(4 / 120 * 100, $rows['A']['bar']['left'], 0.001);
        $this->assertEqualsWithDelta(37 / 120 * 100, $rows['A']['bar']['width'], 0.001);
        $this->assertTrue($rows['A']['overdue']);
        $this->assertEqualsWithDelta(31 / 120 * 100, $rows['A']['marker'], 0.001);
        $this->assertSame('record/'.$this->ids['A'], $rows['A']['url']);

        // B: nur Beginn – offener Balken bis heute.
        $this->assertTrue($rows['B']['bar']['open']);
        $this->assertEqualsWithDelta(14 / 120 * 100, $rows['B']['bar']['width'], 0.001);
        $this->assertFalse($rows['B']['overdue']);

        // C: nur Ende – Marke am Ende, kein Balken.
        $this->assertNull($rows['C']['bar']);
        $this->assertEqualsWithDelta(119 / 120 * 100, $rows['C']['end_mark'], 0.001);

        $this->assertSame([['D', false], ['E', true]], array_map(static fn (array $u): array => [$u['label'], $u['check']], $gantt['undated']));

        // Farbe: gewählt für „mittel“, sonst die nächsten freien der Palette in der Reihenfolge der Optionen.
        $this->assertSame([
            ['value' => 'hoch', 'label' => 'Hoch', 'color' => '#4f46e5'],
            ['value' => 'mittel', 'label' => 'Mittel', 'color' => '#991b1b'],
            ['value' => 'tief', 'label' => 'Tief', 'color' => '#0891b2'],
        ], $gantt['legend']);
        $this->assertSame('#991b1b', $rows['B']['color']);
    }

    public function test_scale_and_start_of_the_window_can_be_chosen(): void
    {
        $week = $this->gantt($this->definition(), 'week');
        $this->assertSame(['2026-01-05', '2026-05-03'], [$week['from'], $week['to']], 'Wochen von Montag bis Sonntag.');
        $this->assertStringStartsWith('KW 2 · 5. Jan', $week['ticks'][0]['label']);
        $this->assertCount(count($week['ticks']), $week['weekends'], 'Je Woche ein schattiertes Wochenende.');

        $quarter = $this->gantt($this->definition(['scale' => 'quarter']));
        $this->assertSame(['Q1 2026', 'Q2 2026'], array_column($quarter['ticks'], 'label'));

        // Anderer Beginn: A liegt davor (kein Balken), B beginnt am Rand.
        $from = $this->gantt($this->definition(), null, '2026-03-10');
        $this->assertSame(['2026-03-01', '2026-01-01'], [$from['from'], $from['auto_from']]);
        $rows = collect($from['rows'])->keyBy('label');
        $this->assertNull($rows['A']['bar']);
        $this->assertEqualsWithDelta(1 / 61 * 100, $rows['B']['bar']['left'], 0.001);
    }

    public function test_timeline_fields_are_read_but_are_no_columns_and_not_exported(): void
    {
        $result = app(ReportRunner::class)->run($this->definition(), $this->admin);

        $this->assertSame(['f1'], array_column($result->columns, 'key'));
        $this->assertSame(['f1' => 'A', 'f2' => '2026-01-05', 'f3' => '2026-02-10', 'f4' => '2026-02-01', 'f5' => 'hoch'], $result->rows[0]);
        $this->assertSame([$this->ids['A'], $this->ids['B'], $this->ids['C'], $this->ids['D'], $this->ids['E']], array_map('intval', $result->recordIds));

        $path = app(ReportExporter::class)->write($result, ExportFormat::Csv, 'Zeitstrahl');
        $header = strtok((string) file_get_contents($path), "\n");
        unlink($path);
        $this->assertStringContainsString('Titel', (string) $header);
        $this->assertStringNotContainsString('Beginn', (string) $header);
    }

    public function test_designer_sets_up_the_timeline_and_saves_it(): void
    {
        $designer = Livewire::test(ReportDesigner::class)
            ->call('setBase', $this->table())
            ->call('add', 'rows', $this->ref('titel'))
            ->call('add', 'rows', $this->ref('beginn'))
            ->call('add', 'rows', $this->ref('ende'))
            ->call('setVisual', 'gantt')
            // Beginn und Ende aus den ersten zwei Datumsfeldern der Liste.
            ->assertSet('state.gantt.start', $this->ref('beginn'))
            ->assertSet('state.gantt.end', $this->ref('ende'))
            ->assertSee('data-gantt-setup', false)
            ->call('setGanttField', 'marker', $this->ref('termin'))
            ->call('setGanttField', 'color', $this->ref('stufe'))
            ->call('setGanttColor', 'hoch', '#dc2626')
            ->call('setGanttColor', 'tief', '#nope')
            ->call('setGanttScale', 'quarter')
            // Spalten der Dashboard-Karte in der Reihenfolge der Liste; ein Feld ausserhalb der Liste zählt nicht.
            ->call('toggleGanttCompact', $this->ref('ende'))
            ->call('toggleGanttCompact', $this->ref('titel'))
            ->call('toggleGanttCompact', $this->ref('termin'))
            ->assertSet('state.gantt.compact', [$this->ref('titel'), $this->ref('ende')])
            ->assertSee('data-gantt-compact', false)
            ->assertSee('data-report-gantt', false)
            ->assertSee('data-gantt-colors', false)
            ->assertSee('Q1 2026');

        // In der Vorschau keine Links (der Editor bliebe ungespeichert zurück).
        $this->assertStringNotContainsString(DynamicDataPage::urlFor('vorhaben', $this->ids['A']), $designer->html());

        $designer->fillForm(['name' => 'Zeitstrahl'])->call('save')->assertHasNoFormErrors();

        $report = Report::query()->sole();
        $definition = $report->definitionObject();
        $gantt = $definition->gantt();
        $this->assertSame(['f1', 'f2', 'f3'], $definition->show);
        $this->assertSame([$this->fieldId('vorhaben', 'beginn'), $this->fieldId('vorhaben', 'ende'), $this->fieldId('vorhaben', 'termin'), $this->fieldId('vorhaben', 'stufe')], array_map(
            static fn (?string $key): int => $definition->field((string) $key)['field'] ?? 0,
            [$gantt['start'], $gantt['end'], $gantt['marker'], $gantt['color']],
        ));
        $this->assertSame([['hoch' => '#dc2626'], 'quarter', ['f1', 'f3']], [$gantt['colors'], $gantt['scale'], $gantt['compact']]);

        Livewire::test(ReportDesigner::class, ['record' => $report->id])
            ->assertSet('state.visual', 'gantt')
            ->assertSet('state.gantt.marker', $this->ref('termin'))
            ->assertSet('state.gantt.color', $this->ref('stufe'))
            ->assertSet('state.gantt.compact', [$this->ref('titel'), $this->ref('ende')])
            // Mit Werten passt der Zeitstrahl nicht mehr (Rückfall auf Balken).
            ->call('addCount')
            ->assertSet('state.visual', 'bar');
    }

    public function test_view_links_bars_and_rows_to_their_records_and_switches_the_scale(): void
    {
        $report = Report::query()->create(['name' => 'Zeitstrahl', 'owner_id' => $this->admin->id, 'definition' => $this->definition()->toArray()]);

        $this->get(ReportResource::getUrl('view', ['record' => $report]))
            ->assertOk()
            ->assertSee('data-report-gantt', false)
            ->assertSee('data-gantt-controls', false)
            ->assertSee('href="'.e(DynamicDataPage::urlFor('vorhaben', $this->ids['A'])).'"', false)
            ->assertSeeInOrder(['Stufe:', 'Hoch', 'Mittel', 'Tief', 'Soll-Termin', 'überfällig'])
            ->assertSeeInOrder(['Ohne Termine', 'D', 'E', 'Termine prüfen']);

        Livewire::test(ViewReport::class, ['record' => $report->getRouteKey()])
            ->set('ganttScale', 'week')
            ->assertSee('data-gantt-scale="week"', false)
            ->set('ganttFrom', '2026-03-10')
            ->assertSee('data-gantt-from="2026-03-09"', false)
            ->assertSee('data-gantt-reset', false);

        // Tabelle: Zeilen einer Liste öffnen ihren Datensatz.
        $report->update(['definition' => $this->definition(overrides: ['visual' => ['type' => 'table']])->toArray()]);
        $this->get(ReportResource::getUrl('view', ['record' => $report]))
            ->assertOk()
            ->assertSee('data-record-link', false)
            ->assertSee('href="'.e(DynamicDataPage::urlFor('vorhaben', $this->ids['B'])).'"', false);
    }

    public function test_dashboard_card_shows_a_compact_timeline(): void
    {
        $report = Report::query()->create(['name' => 'Zeitstrahl', 'owner_id' => $this->admin->id, 'definition' => $this->definition()->toArray()]);
        $this->admin->dashboardReports()->attach($report, ['sort_order' => 1]);

        $this->assertTrue(ReportCardWidget::prefersFullWidth($report));
        Livewire::test(ReportCardWidget::class, ['reportId' => $report->id])
            ->assertSee('saft-gantt compact', false)
            ->assertDontSee('data-gantt-controls', false)
            ->assertSee('2 Datensätze ohne Termine');

        // Gewählte Spalten statt der ersten.
        $report->update(['definition' => $this->definition(['compact' => ['f1', 'f2']], ['show' => ['f1', 'f2', 'f3']])->toArray()]);
        $card = Livewire::test(ReportCardWidget::class, ['reportId' => $report->id]);
        $card->assertSeeInOrder(['<th', 'Titel', '<th', 'Beginn', 'data-gantt-axis'], false);
        $this->assertStringNotContainsString('>Ende</th>', $card->html());
    }

    public function test_assistant_proposal_carries_the_timeline(): void
    {
        $state = ProposalSchema::toState(['base' => $this->table(), 'rows' => [['ref' => $this->ref('titel')]], 'visual' => 'gantt',
            'gantt' => ['start' => $this->ref('beginn'), 'end' => $this->ref('ende'), 'marker' => null, 'color' => $this->ref('stufe'), 'scale' => 'week']]);

        $this->assertSame(['start' => $this->ref('beginn'), 'end' => $this->ref('ende'), 'marker' => null, 'color' => $this->ref('stufe'), 'colors' => [], 'scale' => 'week', 'compact' => []], $state['gantt']);
        $this->assertSame([], ProposalSchema::toState(['visual' => 'table', 'gantt' => null])['gantt']);
        $this->assertContains('gantt', ProposalSchema::schema()['properties']['visual']['enum']);
    }
}
