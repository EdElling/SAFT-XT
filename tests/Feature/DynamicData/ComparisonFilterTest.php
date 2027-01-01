<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\DynamicData\Ui\EmptyFilter;
use App\Filament\Pages\DynamicDataPage;
use App\Livewire\DynamicDetailTable;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\UserTableState;
use Carbon\CarbonImmutable;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;

/** B-208: Vergleichsoperatoren in den Zahlen- und Datumsfiltern der Datenansicht, Bedeutung wie in den Auswertungen. */
class ComparisonFilterTest extends DynamicDataTestCase
{
    private CustomTable $messungen;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        // Montag; die Woche reicht bis Sonntag, 21.06.2026.
        $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00'));
        $this->actingAs($this->superAdmin());

        $this->messungen = $this->service()->createTable(['name' => 'messungen', 'label' => 'Messungen'], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'menge', 'label' => 'Menge', 'type' => 'integer'],
            ['name' => 'preis', 'label' => 'Preis', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'doppelt', 'label' => 'Doppelt', 'type' => 'computed', 'options' => ['result' => 'decimal', 'precision' => 12, 'scale' => 2, 'formula' => 'preis * 2']],
            ['name' => 'tag', 'label' => 'Tag', 'type' => 'date'],
            ['name' => 'zeit', 'label' => 'Zeit', 'type' => 'datetime'],
        ]);
    }

    /** @param  array<string, mixed>  $state */
    private function titles(string $field, array $state): array
    {
        $page = $this->page()->filterTable($field, $state)->assertOk();

        return $page->instance()->getTableRecords()->pluck('titel')->sort()->values()->all();
    }

    private function page(): Testable
    {
        return Livewire::withQueryParams([])->test(DynamicDataPage::class, ['table' => 'messungen'])->resetTableFilters();
    }

    /** @param  list<array<string, mixed>>  $records */
    private function records(array ...$records): void
    {
        foreach ($records as $record) {
            DynamicRecord::forTable($this->messungen)->create($record);
        }
    }

    /** @return array<string, array{string, string, list<string>}> */
    public static function integerComparisons(): array
    {
        return [
            'gleich' => ['eq', '3', ['drei']],
            'ungleich zählt leere mit' => ['neq', '3', ['leer', 'vier', 'zwei']],
            'grösser als' => ['gt', '3', ['vier']],
            'mindestens' => ['gte', '3', ['drei', 'vier']],
            'kleiner als' => ['lt', '3', ['zwei']],
            'höchstens' => ['lte', '3', ['drei', 'zwei']],
            'gleich Bruch' => ['eq', '2.5', []],
            'ungleich Bruch' => ['neq', '2.5', ['drei', 'leer', 'vier', 'zwei']],
            'grösser als Bruch' => ['gt', '2.5', ['drei', 'vier']],
            'mindestens Bruch' => ['gte', '2.5', ['drei', 'vier']],
            'kleiner als Bruch' => ['lt', '2.5', ['zwei']],
            'höchstens Bruch' => ['lte', '2.5', ['zwei']],
            'gleich als Kommazahl' => ['eq', '3.0', ['drei']],
            'grösser als zu gross' => ['gt', '999999999999999999999999999999', []],
            'höchstens zu gross' => ['lte', '999999999999999999999999999999', ['drei', 'vier', 'zwei']],
            'mindestens zu klein' => ['gte', '-999999999999999999999999999999', ['drei', 'vier', 'zwei']],
            'kleiner als zu klein' => ['lt', '-999999999999999999999999999999', []],
        ];
    }

    /** @param  list<string>  $expected */
    #[DataProvider('integerComparisons')]
    public function test_integer_fields_compare_with_every_operator(string $op, string $value, array $expected): void
    {
        $this->records(['titel' => 'zwei', 'menge' => 2], ['titel' => 'drei', 'menge' => 3], ['titel' => 'vier', 'menge' => 4], ['titel' => 'leer']);

        $this->assertSame($expected, $this->titles('menge', [EmptyFilter::CONTENT => $op, 'value' => $value]));
    }

    public function test_decimal_and_calculated_fields_compare_exact_values(): void
    {
        $this->records(['titel' => 'a', 'preis' => '10.10'], ['titel' => 'b', 'preis' => '10.11'], ['titel' => 'leer']);

        $this->assertSame(['a'], $this->titles('preis', [EmptyFilter::CONTENT => 'eq', 'value' => '10.1']));
        $this->assertSame(['b', 'leer'], $this->titles('preis', [EmptyFilter::CONTENT => 'neq', 'value' => '10.1']));
        $this->assertSame(['a'], $this->titles('doppelt', [EmptyFilter::CONTENT => 'lt', 'value' => '20.22']));
        $this->assertSame(['leer'], $this->titles('doppelt', [EmptyFilter::CONTENT => EmptyFilter::EMPTY]));
    }

    public function test_date_and_time_compares_whole_days(): void
    {
        $this->records(
            ['titel' => 'vorher', 'zeit' => '2026-03-01 23:59:59'],
            ['titel' => 'morgens', 'zeit' => '2026-03-02 00:00:00'],
            ['titel' => 'abends', 'zeit' => '2026-03-02 23:59:59'],
            ['titel' => 'nachher', 'zeit' => '2026-03-03 00:00:00'],
            ['titel' => 'leer'],
        );
        $titles = fn (string $op): array => $this->titles('zeit', [EmptyFilter::CONTENT => $op, 'value' => '2026-03-02']);

        $this->assertSame(['abends', 'morgens'], $titles('eq'));
        $this->assertSame(['nachher'], $titles('gt'));
        $this->assertSame(['abends', 'morgens', 'nachher'], $titles('gte'));
        $this->assertSame(['vorher'], $titles('lt'));
        $this->assertSame(['abends', 'morgens', 'vorher'], $titles('lte'));
        $this->assertSame(['abends', 'morgens'], $this->titles('zeit', ['from' => '2026-03-02', 'until' => '2026-03-02']));
    }

    public function test_periods_relative_to_today_move_with_the_day(): void
    {
        $this->records(
            ['titel' => 'gestern', 'tag' => '2026-06-14'],
            ['titel' => 'heute', 'tag' => '2026-06-15'],
            ['titel' => 'sonntag', 'tag' => '2026-06-21'],
            ['titel' => 'montag', 'tag' => '2026-06-22'],
        );

        $this->assertSame(['heute'], $this->titles('tag', [EmptyFilter::CONTENT => 'today']));
        $this->assertSame(['gestern', 'heute'], $this->titles('tag', [EmptyFilter::CONTENT => 'until_today']));
        $this->assertSame(['heute', 'sonntag'], $this->titles('tag', [EmptyFilter::CONTENT => 'this_week']));
        $this->assertSame(['gestern', 'heute'], $this->titles('tag', [EmptyFilter::CONTENT => 'last_days', 'days' => '2']));
        $this->assertSame(['heute', 'sonntag'], $this->titles('tag', [EmptyFilter::CONTENT => 'next_days', 'days' => '7']));

        $this->travelTo(CarbonImmutable::parse('2026-06-22 08:00:00'));
        $this->assertSame(['montag'], $this->titles('tag', [EmptyFilter::CONTENT => 'this_week']));
    }

    public function test_created_at_offers_the_same_comparisons_without_empty(): void
    {
        $this->records(['titel' => 'neu']);

        $this->assertSame(['neu'], $this->titles('created_at', [EmptyFilter::CONTENT => 'today']));
        $this->assertSame([], $this->titles('created_at', [EmptyFilter::CONTENT => 'lt', 'value' => '2026-06-15']));

        $options = fn (string $filter): array => $this->page()->instance()->getTable()->getFilter($filter)->getFormSchema()[0]->getChildComponents()[0]->getOptions();
        $this->assertArrayHasKey('next_week', $options('created_at'));
        $this->assertArrayNotHasKey(EmptyFilter::EMPTY, $options('created_at'));
        $this->assertSame('ist leer', $options('menge')[EmptyFilter::EMPTY]);
        $this->assertSame('mindestens', $options('menge')['gte']);
    }

    public function test_unknown_operators_and_invalid_values_do_not_restrict(): void
    {
        $this->records(['titel' => 'a', 'menge' => 1, 'tag' => '2026-06-15']);

        foreach ([
            ['menge', ['content' => 'drop', 'value' => '5']],
            ['menge', ['content' => 'today']],
            ['menge', ['content' => 'gt', 'value' => 'abc']],
            ['menge', ['content' => 'gt', 'value' => '']],
            ['tag', ['content' => 'neq', 'value' => '2026-06-15']],
            ['tag', ['content' => 'gt', 'value' => '2026-02-31']],
            ['tag', ['content' => 'last_days', 'days' => '0']],
            ['tag', ['content' => 'next_days', 'days' => '999999999']],
        ] as [$field, $state]) {
            $this->assertSame(['a'], $this->titles($field, $state), $field.' '.json_encode($state));
        }
    }

    public function test_indicators_name_the_comparison_and_can_be_removed(): void
    {
        $labels = static fn (Testable $page): array => array_map(
            static fn ($indicator): string => (string) $indicator->getLabel(),
            array_values($page->instance()->getTable()->getFilterIndicators()),
        );
        $filtered = fn (string $field, array $state): array => $labels($this->page()->filterTable($field, $state));

        $this->assertSame(['Menge grösser als „10“'], $filtered('menge', ['content' => 'gt', 'value' => '10']));
        $this->assertSame(['Menge zwischen „1“ und „5“'], $filtered('menge', ['from' => '1', 'until' => '5']));
        $this->assertSame(['Menge mindestens „1“'], $filtered('menge', ['from' => '1']));
        $this->assertSame(['Menge: leer'], $filtered('menge', ['content' => EmptyFilter::EMPTY]));
        $this->assertSame(['Tag höchstens „01.03.2026“'], $filtered('tag', ['content' => 'lte', 'value' => '2026-03-01']));
        $this->assertSame(['Tag: nächste Woche'], $filtered('tag', ['content' => 'next_week']));
        $this->assertSame(['Tag in den letzten 7 Tagen'], $filtered('tag', ['content' => 'last_days', 'days' => '7']));

        $this->assertSame([], $labels($this->page()->filterTable('menge', ['content' => 'gt', 'value' => '10'])->call('removeTableFilter', 'menge')));
    }

    public function test_changing_the_operator_clears_inputs_it_does_not_show(): void
    {
        $page = $this->page()
            ->set('tableDeferredFilters.menge.from', '5')
            ->set('tableDeferredFilters.menge.content', 'gt')
            ->assertSet('tableDeferredFilters.menge.from', null)
            ->set('tableDeferredFilters.menge.value', '7')
            ->set('tableDeferredFilters.menge.content', 'lt')
            ->assertSet('tableDeferredFilters.menge.value', '7')
            ->set('tableDeferredFilters.menge.content', null);

        $this->assertNull($page->get('tableDeferredFilters.menge.value'));
    }

    /** Gespeicherter Stand von vor B-208: von/bis ohne Operator gilt als „zwischen“. */
    public function test_saved_range_without_operator_still_applies(): void
    {
        $this->records(['titel' => 'klein', 'menge' => 1], ['titel' => 'gross', 'menge' => 50]);
        $key = $this->page()->instance()->rememberedTableKey();
        $this->flushSession();
        UserTableState::remember((int) auth()->id(), $key, ['filters' => ['menge' => ['from' => '10', 'until' => null, 'content' => null]]]);

        $page = Livewire::withQueryParams([])->test(DynamicDataPage::class, ['table' => 'messungen'])->assertSet('tableDeferredFilters.menge.from', '10');

        $this->assertSame(['gross'], $page->instance()->getTableRecords()->pluck('titel')->all());
    }

    public function test_detail_tables_offer_the_same_filters(): void
    {
        $this->service()->createTable(['name' => 'posten', 'label' => 'Posten'], [
            ['name' => 'messung_id', 'label' => 'Messung', 'type' => 'relation', 'options' => ['table' => 'messungen', 'display_field' => 'titel']],
            ['name' => 'anzahl', 'label' => 'Anzahl', 'type' => 'integer'],
        ]);
        $this->service()->updateTable($this->messungen, ['detail_field_ids' => [$this->fieldId('posten', 'messung_id')]]);
        $parent = DynamicRecord::forTable($this->messungen)->create(['titel' => 'Haupt']);
        $few = DynamicRecord::forTableName('posten')->create(['messung_id' => $parent->getKey(), 'anzahl' => 1]);
        $many = DynamicRecord::forTableName('posten')->create(['messung_id' => $parent->getKey(), 'anzahl' => 9]);

        $this->detail($parent)->filterTable('anzahl', ['content' => 'gt', 'value' => '1'])
            ->assertCanSeeTableRecords([$many])
            ->assertCanNotSeeTableRecords([$few]);
    }

    private function detail(DynamicRecord $parent): Testable
    {
        return Livewire::test(DynamicDetailTable::class, ['parentTable' => 'messungen', 'parentId' => $parent->getKey(), 'relationFieldId' => $this->fieldId('posten', 'messung_id')]);
    }
}
