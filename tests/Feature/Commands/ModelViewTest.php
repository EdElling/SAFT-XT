<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Commands\CommandRegistry;
use App\Commands\DataLevel;
use App\Commands\ModelView;
use App\DynamicData\CustomTableLookup;
use App\Models\CustomTable;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Projektor der Modell-Sicht (ARCHITECTURE Nr. 53, 55, 62): Höchststufe, Schwelle für kleine Anzahlen und Feldwerte
 * als Stufe 3, wenn die Tabelle oder eine gelesene Tabelle personenbezogen ist.
 */
class ModelViewTest extends DynamicDataTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $app = self::ensureTestApp();
        $this->service()->createTable(['app_id' => $app->id, 'name' => 'schueler', 'label' => 'Schüler', 'personal' => true], [
            ['name' => 'nachname', 'label' => 'Nachname', 'type' => 'string'],
            ['name' => 'geburtsdatum', 'label' => 'Geburtsdatum', 'type' => 'date'],
            ['name' => 'eintritt', 'label' => 'Eintritt', 'type' => 'date'],
        ]);
        $this->service()->createTable(['app_id' => $app->id, 'name' => 'raeume', 'label' => 'Räume'], [
            ['name' => 'plaetze', 'label' => 'Plätze', 'type' => 'integer'],
        ]);
    }

    /** @param  array<string, mixed>  $output */
    private function project(string $command, array $output, DataLevel $max = DataLevel::Statistics, int $threshold = 5): array
    {
        return app(ModelView::class)->project(app(CommandRegistry::class)->get($command), $output, $max, $threshold);
    }

    /** @return array<string, mixed> */
    private static function counted(string $table, ?int $count, int $atMost, array $reads = []): array
    {
        return ['table' => $table, 'reads' => $reads, 'count' => $count, 'at_most' => $atMost, 'exact' => $count !== null, 'class' => 'translatable', 'notes' => []];
    }

    public function test_small_counts_of_a_personal_table_become_fewer_than_the_threshold(): void
    {
        $this->assertSame(0, $this->project('record.count', self::counted('schueler', 0, 0))['count'], '0 bleibt genau');
        $this->assertSame('fewer than 5', $this->project('record.count', self::counted('schueler', 1, 1))['count']);
        $this->assertSame(['fewer than 5', 'fewer than 5'], array_values(array_intersect_key($this->project('record.count', self::counted('schueler', 4, 4)), ['count' => 1, 'at_most' => 1])));
        $this->assertSame(5, $this->project('record.count', self::counted('schueler', 5, 5))['count'], 'ab der Schwelle genau');
        $this->assertSame(1, $this->project('record.count', self::counted('schueler', 1, 1), threshold: 0)['count'], 'Schwelle 0 = aus');
        $this->assertSame(1, $this->project('record.count', self::counted('raeume', 1, 1))['count'], 'nicht personenbezogen');
        $this->assertSame('fewer than 5', $this->project('record.count', self::counted('unbekannt', 2, 2))['count'], 'unbekannte Tabelle wie personenbezogen');

    }

    public function test_a_condition_reading_a_personal_table_applies_the_threshold_to_another_table(): void
    {
        $this->assertSame('fewer than 5', $this->project('record.count', self::counted('raeume', 1, 1, ['schueler']))['count']);
        $this->assertSame('fewer than 5', $this->project('record.count', self::counted('raeume', 1, 1, ['unbekannt']))['count'], 'unbekannte gelesene Tabelle');

        CustomTable::query()->where('name', 'schueler')->update(['is_personal' => false]);
        app(CustomTableLookup::class)->forget();
        $this->assertSame(1, $this->project('record.count', self::counted('raeume', 1, 1, ['schueler']))['count']);
    }

    public function test_statistics_hide_values_of_personal_fields_and_levels_above_the_maximum(): void
    {
        $output = [
            'table' => 'schueler',
            'reads' => [],
            'count' => 12,
            'fields' => [
                'geburtsdatum' => ['filled' => 12, 'distinct' => 3, 'min' => '2010-01-01', 'max' => '2015-12-31'],
                'eintritt' => ['filled' => 2, 'distinct' => 2, 'min' => '2020-08-01', 'max' => '2024-08-01'],
            ],
            'unbekannt' => 'nie',
        ];

        $view = $this->project('record.statistics', $output);

        $this->assertSame(['table', 'reads', 'count', 'fields'], array_keys($view), 'Eigenschaft ohne Schema fällt weg');
        $this->assertSame(['filled' => 12, 'distinct' => 'fewer than 5'], $view['fields']['geburtsdatum'], 'min/max einer personenbezogenen Tabelle sind Stufe 3');
        $this->assertSame(['filled' => 'fewer than 5', 'distinct' => 'fewer than 5'], $view['fields']['eintritt'], 'für alle Felder der Tabelle');
        $this->assertSame(['table' => 'schueler', 'reads' => []], $this->project('record.statistics', $output, DataLevel::Metadata), 'Stufe 0: nur die Tabellen');

        $rooms = ['table' => 'raeume', 'reads' => [], 'count' => 12, 'fields' => ['plaetze' => ['filled' => 12, 'distinct' => 6, 'min' => 2, 'max' => 30]]];
        $this->assertSame(30, $this->project('record.statistics', $rooms)['fields']['plaetze']['max'], 'nicht personenbezogen: Min/Max sichtbar');
        $this->assertArrayNotHasKey('max', $this->project('record.statistics', [...$rooms, 'reads' => ['schueler']])['fields']['plaetze'], 'Bedingung liest Schüler');

        $choices = ['table' => 'raeume', 'reads' => [], 'count' => 3, 'fields' => ['plaetze' => ['filled' => 3, 'distinct' => 2, 'distribution' => ['a' => 1]]]];
        $this->assertArrayNotHasKey('distribution', $this->project('record.statistics', $choices)['fields']['plaetze'], 'Verteilung ist Stufe 2');
        $this->assertSame(['a' => 1], $this->project('record.statistics', $choices, DataLevel::ChoiceValues)['fields']['plaetze']['distribution']);
    }

    public function test_sum_and_average_are_hidden_for_personal_data_whatever_the_count(): void
    {
        $sums = ['filled' => 12, 'distinct' => 6, 'min' => 2, 'max' => 30, 'sum' => 180, 'avg' => 15.0];
        $rooms = ['table' => 'raeume', 'reads' => [], 'count' => 12, 'fields' => ['plaetze' => $sums]];

        $this->assertSame(['sum' => 180, 'avg' => 15.0], array_intersect_key($this->project('record.statistics', $rooms)['fields']['plaetze'], ['sum' => 1, 'avg' => 1]), 'nicht personenbezogen: Stufe 1');
        $this->assertSame(['filled', 'distinct'], array_keys($this->project('record.statistics', [...$rooms, 'reads' => ['schueler']])['fields']['plaetze']), 'Bedingung liest Schüler');

        foreach ([1, 4, 12] as $count) {
            $view = $this->project('record.statistics', ['table' => 'schueler', 'reads' => [], 'count' => $count, 'fields' => ['beitrag' => [...$sums, 'filled' => $count]]]);
            $this->assertSame(['filled', 'distinct'], array_keys($view['fields']['beitrag']), "personenbezogen bei {$count} Datensätzen: Stufe 3");
        }
    }
}
