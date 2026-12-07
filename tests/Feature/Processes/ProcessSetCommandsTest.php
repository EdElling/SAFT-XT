<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Work\Types\UndoWork;
use App\Work\WorkService;
use Illuminate\Support\Collection;

/**
 * Befehle über Mengen in Läufen (B-142 P1b.2, PROCESSES.md §6.3, §8.3, Frage 25): `record.create_each` legt je
 * Kind-Datensatz des Treffers einen Datensatz an und markiert das Kind, `record.update_where` setzt Werte nach einer
 * Bedingung, `foreach` mit `as` nennt den Treffer; Obergrenze je Schritt, Wirkung, Rücknahme, persönliche Läufe.
 *
 * Daten: Kunden mit Lieferungen (Betrag, verrechnet), Belege mit Positionen je Lieferung.
 */
class ProcessSetCommandsTest extends ProcessTestCase
{
    /** @var array<string, int> */
    private array $customers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->service()->createTable(['name' => 'lieferungen', 'label' => 'Lieferungen'], [
            ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
            ['name' => 'verrechnet', 'label' => 'Verrechnet', 'type' => 'integer'],
            ['name' => 'geprueft', 'label' => 'Geprüft', 'type' => 'integer'],
        ]);
        $this->service()->createTable(['name' => 'belege', 'label' => 'Belege'], [
            ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']],
            ['name' => 'datum', 'label' => 'Datum', 'type' => 'date'],
        ]);
        $this->service()->createTable(['name' => 'positionen', 'label' => 'Positionen'], [
            ['name' => 'beleg', 'label' => 'Beleg', 'type' => 'relation', 'options' => ['table' => 'belege', 'display_field' => 'datum']],
            ['name' => 'lieferung', 'label' => 'Lieferung', 'type' => 'relation', 'options' => ['table' => 'lieferungen', 'display_field' => 'betrag']],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2], 'is_required' => true],
        ]);

        $writer = app(RecordWriter::class);

        foreach (['Anna' => [['120.00', 0], ['80.00', 0], ['50.00', 1]], 'Beat' => [['200.00', 0]], 'Cleo' => [['30.00', 1]]] as $name => $deliveries) {
            $this->customers[$name] = (int) $writer->create($this->named('kunden'), ['name' => $name])->getKey();

            foreach ($deliveries as [$amount, $billed]) {
                $writer->create($this->named('lieferungen'), ['kunde' => $this->customers[$name], 'betrag' => $amount, 'verrechnet' => $billed, 'geprueft' => 0]);
            }
        }
    }

    public function test_create_each_creates_a_line_per_open_child_marks_it_and_undo_takes_everything_back(): void
    {
        $instance = $this->confirm($this->start($this->define($this->billing())));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame(2, $this->recordsIn('belege'));
        // Anna: zwei offene Lieferungen, Beat: eine; Cleo hat keine offene und ist kein Treffer.
        $this->assertSame([2, 1], [$this->linesOf('Anna'), $this->linesOf('Beat')]);
        $this->assertSame(0, $this->recordsIn('lieferungen', 'verrechnet', 0));
        $this->assertSame(['80.00', '120.00', '200.00'], $this->rows('positionen')->pluck('betrag')->map(fn (mixed $v): string => (string) $v)->sort()->values()->all());

        $step = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'positionen')->orderBy('id')->firstOrFail();
        $this->assertSame(2, $step->output['count']);
        $this->assertCount(4, $step->output['records']);

        $item = $this->undo($instance);

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame([0, 0], [$this->recordsIn('belege'), $this->recordsIn('positionen')]);
        $this->assertSame(3, $this->recordsIn('lieferungen', 'verrechnet', 0));
        $this->assertSame(3, $this->rows('positionen', trashed: true)->count());
    }

    public function test_update_where_sets_values_by_condition_with_the_hit_as_variable_and_is_undone(): void
    {
        $document = $this->billing();
        $document['effect'][] = ['command' => 'record.search', 'table' => 'lieferungen'];
        $document['steps'][2]['do'][] = ['id' => 'pruefen', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'lieferungen',
            'where' => 'kunde = @kunde and betrag >= 100', 'values' => ['geprueft' => '1']];

        $instance = $this->confirm($this->start($this->define($document)));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        // Je Kunde nur seine Lieferungen ab 100: Anna 120, Beat 200 – nicht Annas 80 und 50.
        $this->assertSame(2, $this->recordsIn('lieferungen', 'geprueft', 1));
        $output = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', 'pruefen')->where('hit', (string) $this->customers['Anna'])->sole()->output;
        $this->assertSame([1, 1], [$output['count'], $output['changed']]);

        $this->undo($instance);

        $this->assertSame(0, $this->recordsIn('lieferungen', 'geprueft', 1));
    }

    public function test_a_step_over_the_upper_limit_writes_nothing_and_fails_the_hit(): void
    {
        config(['commands.set_max' => 1]);

        $instance = $this->confirm($this->start($this->define($this->billing())));

        // Anna hat zwei offene Lieferungen: ihr Treffer scheitert ganz (kein Beleg), Beat geht durch.
        $counters = array_intersect_key($instance->counter(), ['processed' => 0, 'failed' => 0]);
        ksort($counters);
        $this->assertSame(['failed' => 1, 'processed' => 1], $counters);
        $this->assertSame(1, $this->recordsIn('belege'));
        $this->assertSame('commands.set_too_many', ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)->sole()->error_code);
    }

    public function test_the_validator_checks_position_relation_condition_names_and_derives_the_effect(): void
    {
        $codes = fn (array $document): array => array_column(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id)->errors, 'code');

        $this->assertSame([], $codes($this->billing()));

        // Ohne Deklaration der Kinder: Lesen, Anlegen der Positionen und Markieren fehlen.
        $missing = $this->billing(['effect' => [['command' => 'record.search', 'table' => 'kunden'], ['command' => 'record.create', 'table' => 'belege']]]);
        $errors = app(ProcessValidator::class)->validate($missing, (int) $this->table()->app_id)->errors;
        $this->assertSame(['processes.effect_missing'], array_values(array_unique(array_column($errors, 'code'))));
        // Lesen der Lieferungen, Anlegen der Positionen, Markieren der Lieferungen.
        $this->assertCount(3, $errors);

        $document = $this->billing();
        $document['steps'][] = $document['steps'][2]['do'][1];
        $document['steps'][3]['id'] = 'oben';
        $this->assertContains('processes.create_each_position', $codes($document));

        $document = $this->billing();
        $document['steps'][2]['do'][1]['children'] = 'belege';
        $document['steps'][2]['do'][1]['via'] = 'datum';
        $this->assertContains('processes.children_relation', $codes($document));

        $document = $this->billing();
        $document['steps'][2]['as'] = 'treffer';
        $this->assertContains('processes.variable_duplicate', $codes($document));

        $document = $this->billing();
        $document['steps'][2]['do'][] = ['id' => 'alle', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'lieferungen', 'values' => ['geprueft' => '1']];
        $this->assertContains('processes.where_required', $codes($document));

        $lines = array_column(app(ProcessSummary::class)->lines($this->billing()), 'text');
        $this->assertContains('legt je Datensatz aus „Lieferungen“ des Treffers, der eine Bedingung erfüllt, einen Datensatz in „Positionen“ an („Beleg“ auf den Datensatz @beleg, „Lieferung“ auf den Datensatz selbst, „Betrag“ auf den Wert von „Betrag“). Danach setzt er dort jeweils „Verrechnet“ auf 1.', $lines);
    }

    public function test_a_personal_run_reads_children_with_the_row_access_of_the_owner_and_counts_every_write(): void
    {
        $owner = $this->person([ProcessPermissions::OWN, ...$this->rights()], 'Verkauf');
        $role = Role::query()->where('name', 'Verkauf')->sole();
        // Die Eigentümerin sieht nur Lieferungen ab 100: Anna 120 (nicht 80), Beat 200.
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->named('lieferungen')->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile('betrag >= 100', $this->named('lieferungen'))]);
        $document = $this->billing(['limits' => ['max_records' => 10]]);
        unset($document['effect']);
        $definition = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Verrechnen'], null, $document);
        $definition->update(['is_active' => true]);

        $instance = $this->confirm($this->start($definition->refresh(), ['stichtag' => '2026-12-06'], $owner), [], $owner);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([1, 1], [$this->linesOf('Anna'), $this->linesOf('Beat')]);
        // Je Kunde ein Beleg, je sichtbare Lieferung eine Position und ihre Markierung.
        $this->assertSame(6, $instance->counter()['records'] ?? null);

        // Mit einer Grenze von 4 hält der Lauf beim zweiten Kunden an; dessen Treffer bleibt offen.
        DynamicRecord::forTable($this->named('lieferungen'))->newQuery()->withoutRowAccess()->update(['verrechnet' => 0]);
        $document['limits'] = ['max_records' => 4];
        $copy = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Verrechnen 2'], null, ['key' => 'verrechnen_zwei', ...$document]);
        $copy->update(['is_active' => true]);
        $paused = $this->confirm($this->start($copy->refresh(), ['stichtag' => '2026-12-06'], $owner), [], $owner);

        $this->assertSame(ProcessInstance::PAUSED, $paused->status);
        $this->assertSame(3, $this->recordsIn('belege'));
    }

    /**
     * Verrechnen je Kunde: offene Lieferungen werden Positionen eines neuen Belegs und als verrechnet markiert.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function billing(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'key' => 'verrechnen',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'stichtag', 'type' => 'date', 'default' => 'today()']],
            'effect' => [
                ['command' => 'record.search', 'table' => 'kunden'],
                ['command' => 'record.search', 'table' => 'lieferungen'],
                ['command' => 'record.create', 'table' => 'belege'],
                ['command' => 'record.create', 'table' => 'positionen'],
                ['command' => 'record.update', 'table' => 'lieferungen'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'kunden', 'as' => 'treffer', 'where' => 'exists(lieferungen, verrechnet = 0)'],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@treffer', 'show' => ['name']],
                ['id' => 'je_kunde', 'block' => 'foreach', 'in' => '@treffer', 'as' => 'kunde', 'do' => [
                    ['id' => 'beleg', 'block' => 'command', 'command' => 'record.create', 'table' => 'belege', 'as' => 'beleg',
                        'values' => ['kunde' => 'id', 'datum' => 'param(stichtag)']],
                    ['id' => 'positionen', 'block' => 'command', 'command' => 'record.create_each', 'children' => 'lieferungen', 'where' => 'verrechnet = 0',
                        'table' => 'positionen', 'values' => ['beleg' => '@beleg', 'lieferung' => 'id', 'betrag' => 'betrag'], 'then' => ['verrechnet' => '1']],
                ]],
            ],
            ...$overrides,
        ];
    }

    /** @return list<string> Lesen und Ändern aller Tabellen des Tests, Anlegen von Belegen und Positionen */
    private function rights(): array
    {
        $rights = [];

        foreach (['kunden', 'lieferungen', 'belege', 'positionen'] as $table) {
            $rights[] = DataPermissions::name($table, 'view');
            $rights[] = DataPermissions::name($table, 'update');
            $rights[] = DataPermissions::name($table, 'create');
        }

        return $rights;
    }

    private function undo(ProcessInstance $instance): WorkItem
    {
        $this->actingAs($this->admin);

        return app(WorkService::class)->startAndDrive(UndoWork::KEY, ['source' => UndoWork::PROCESS, 'id' => $instance->id], $this->admin, $instance->app_id);
    }

    private function named(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    /** @return Collection<int, DynamicRecord> */
    private function rows(string $table, bool $trashed = false): Collection
    {
        $query = DynamicRecord::forTable($this->named($table))->newQuery()->withoutRowAccess();

        return ($trashed ? $query->onlyTrashed() : $query)->get();
    }

    private function recordsIn(string $table, ?string $field = null, mixed $value = null): int
    {
        $rows = $this->rows($table);

        return $field === null ? $rows->count() : $rows->filter(fn (DynamicRecord $row): bool => (int) $row->getAttribute($field) === $value)->count();
    }

    private function linesOf(string $customer): int
    {
        $receipts = $this->rows('belege')->filter(fn (DynamicRecord $row): bool => (int) $row->getAttribute('kunde') === $this->customers[$customer])->pluck('id')->all();

        return $this->rows('positionen')->filter(fn (DynamicRecord $row): bool => in_array((int) $row->getAttribute('beleg'), array_map('intval', $receipts), true))->count();
    }
}
