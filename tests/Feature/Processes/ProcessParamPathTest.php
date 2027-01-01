<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\Formula\Parser;
use App\DynamicData\Formula\Printer;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\ProcessExpressions;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessScope;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use Carbon\CarbonImmutable;
use Tests\Support\CoversReadSite;

/**
 * Einem Feld eines Parameters „Datensatz“ folgen (B-234, Nachtrag zu ARCHITECTURE Nr. 63): `param(schueler).rechnung_an`,
 * auch über Verknüpfungen, einmal gelesen und als fester Teil eingesetzt; handelt eine Person, mit ihren Zeilenrechten,
 * sonst auf den als Lesen deklarierten Tabellen.
 *
 * Daten: Orte, Kontakte (mit Ort), Schüler (Rechnung an einen Kontakt), Belege an Kontaktpersonen.
 */
#[CoversReadSite('app/Processes/ProcessScope.php')]
class ProcessParamPathTest extends ProcessTestCase
{
    /** @var array<string, int> */
    private array $keys = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'orte', 'label' => 'Orte'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
        ]);
        $this->service()->createTable(['name' => 'kontakte', 'label' => 'Kontakte'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'ort', 'label' => 'Ort', 'type' => 'relation', 'options' => ['table' => 'orte', 'display_field' => 'name']],
            ['name' => 'ausweis', 'label' => 'Ausweis', 'type' => 'file', 'options' => ['kinds' => ['pdf'], 'max_files' => 1]],
        ]);
        $this->service()->createTable(['name' => 'schueler', 'label' => 'Schüler'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'rechnung_an', 'label' => 'Rechnung an', 'type' => 'relation', 'options' => ['table' => 'kontakte', 'display_field' => 'name']],
        ]);
        $this->service()->createTable(['name' => 'belege', 'label' => 'Belege'], [
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'string'],
            ['name' => 'kontaktperson', 'label' => 'Kontaktperson', 'type' => 'relation', 'options' => ['table' => 'kontakte', 'display_field' => 'name']],
            ['name' => 'notiz', 'label' => 'Notiz', 'type' => 'string'],
            ['name' => 'stufe', 'label' => 'Stufe', 'type' => 'integer'],
        ]);

        $writer = app(RecordWriter::class);

        foreach (['Bern', 'Thun'] as $name) {
            $this->keys[$name] = (int) $writer->create($this->named('orte'), ['name' => $name])->getKey();
        }

        foreach (['Claudia' => 'Bern', 'Peter' => 'Thun'] as $name => $place) {
            $this->keys[$name] = (int) $writer->create($this->named('kontakte'), ['name' => $name, 'ort' => $this->keys[$place]])->getKey();
        }

        $this->keys['Meier'] = (int) $writer->create($this->named('schueler'), ['name' => 'Meier', 'rechnung_an' => $this->keys['Claudia']])->getKey();
        $this->keys['Huber'] = (int) $writer->create($this->named('schueler'), ['name' => 'Huber'])->getKey();

        foreach (['B-1' => 'Claudia', 'B-2' => 'Peter', 'B-3' => 'Claudia'] as $number => $contact) {
            $this->keys[$number] = (int) $writer->create($this->named('belege'), ['nummer' => $number, 'kontaktperson' => $this->keys[$contact], 'notiz' => $number === 'B-2' ? 'Thun' : 'Bern', 'stufe' => 0])->getKey();
        }
    }

    public function test_a_link_field_of_the_parameter_record_selects_its_records_as_in_the_issue(): void
    {
        $user = $this->owner();

        $this->assertSame(['B-1', 'B-3'], $this->hits($this->propose($user, $this->document('kontaktperson = param(schueler).rechnung_an'), 'Meier')));
        // Über zwei Verknüpfungen bis zum Namen des Orts der Kontaktperson.
        $this->assertSame(['B-2'], $this->hits($this->propose($user, $this->document("notiz = 'Thun' and notiz <> param(schueler).rechnung_an.ort.name"), 'Meier')));
        // Leere Verknüpfung am Schüler: leerer Wert, nach der Leer-Regel trifft weder = noch <>.
        $this->assertSame([], $this->hits($this->propose($user, $this->document('kontaktperson = param(schueler).rechnung_an or kontaktperson <> param(schueler).rechnung_an'), 'Huber')));

        // Endet der Pfad auf einer Verknüpfung, ist der Schlüssel markiert: genau diese Kontaktperson (B-229).
        $contacts = $this->document('id = param(schueler).rechnung_an', 'kontakte');
        $this->assertSame([$this->keys['Claudia']], array_map('intval', array_keys($this->propose($user, $contacts, 'Meier')->hitVersions())));
    }

    public function test_values_conditions_and_placeholders_take_fields_of_the_parameter_record(): void
    {
        $user = $this->owner();
        $document = $this->document('kontaktperson = param(schueler).rechnung_an', do: [
            ['id' => 'notiz', 'block' => 'command', 'command' => 'record.update', 'values' => ['notiz' => 'param(schueler).rechnung_an.name']],
            ['id' => 'bern', 'block' => 'if', 'condition' => "param(schueler).rechnung_an.ort.name = 'Bern'", 'then' => [
                ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['stufe' => '9']],
            ]],
            ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Beleg {{nummer}} an {{param(schueler).rechnung_an.name}}']],
        ]);

        $instance = $this->drive(app(ProcessService::class)->approve($this->propose($user, $document, 'Meier'), $user));

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([['Claudia', 9], ['Thun', 0], ['Claudia', 9]], [$this->row('B-1'), $this->row('B-2'), $this->row('B-3')]);
        $titles = $user->notifications()->get()->map(fn ($n): string => (string) ($n->data['title'] ?? ''))->filter(fn (string $t): bool => str_starts_with($t, 'Beleg'))->values()->all();
        $this->assertEqualsCanonicalizing(['Beleg B-1 an Claudia', 'Beleg B-3 an Claudia'], $titles);
    }

    public function test_the_acting_person_must_see_every_record_along_the_path(): void
    {
        $user = $this->owner();
        $this->restrict($user, 'kontakte', "name <> 'Claudia'");

        // Nur der Schlüssel der Verknüpfung: Die Kontaktperson selbst wird nicht gelesen.
        $this->assertSame(['B-1', 'B-3'], $this->hits($this->propose($user, $this->document('kontaktperson = param(schueler).rechnung_an'), 'Meier')));

        try {
            $this->propose($user, $this->document('notiz = param(schueler).rechnung_an.name'), 'Meier');
            $this->fail('Den Namen einer nicht sichtbaren Kontaktperson liest der Vorschlag nicht.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString(__('processes.errors.param_path_record', ['path' => 'param(schueler).rechnung_an.name']), $e->getMessage());
            $this->assertStringNotContainsString('Claudia', $e->getMessage());
        }

        // Bei der Ausführung liest die freigebende Person noch einmal, mit ihren Zeilenrechten von dann.
        RowRestriction::query()->delete();
        $document = $this->document('kontaktperson = param(schueler).rechnung_an', do: [
            ['id' => 'notiz', 'block' => 'command', 'command' => 'record.update', 'values' => ['notiz' => 'param(schueler).rechnung_an.name']],
        ]);
        $instance = $this->propose($user, $document, 'Meier');
        $this->restrict($user, 'kontakte', "name <> 'Claudia'");

        $instance = $this->drive(app(ProcessService::class)->approve($instance->refresh(), $user));

        // Jeder Treffer scheitert für sich (Schrittprotokoll), nichts wird geschrieben.
        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertSame(2, ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)->count());
        $this->assertSame([['Bern', 0], ['Bern', 0]], [$this->row('B-1'), $this->row('B-3')]);
    }

    /** Ohne Recht *sehen* filtern die Zeilenrechte nicht; das Tabellenrecht muss die Lesestelle selbst prüfen (Nr. 119). */
    public function test_the_acting_person_must_be_allowed_to_see_every_table_along_the_path(): void
    {
        $user = $this->owner();
        $user->roles()->sole()->revokePermissionTo(DataPermissions::name('kontakte', 'view'));
        $user = User::query()->findOrFail($user->id);

        // Nur der Schlüssel der Verknüpfung: Die Kontaktperson wird nicht gelesen.
        $this->assertSame(['B-1', 'B-3'], $this->hits($this->propose($user, $this->document('kontaktperson = param(schueler).rechnung_an'), 'Meier')));

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage(__('processes.errors.link_table', ['link' => 'param(schueler).rechnung_an', 'path' => 'param(schueler).rechnung_an.name']));
        $this->propose($user, $this->document('notiz = param(schueler).rechnung_an.name'), 'Meier');
    }

    public function test_a_run_for_everyone_reads_the_path_without_row_access_on_declared_tables_only(): void
    {
        $document = [...$this->document('kontaktperson = param(schueler).rechnung_an', do: [
            ['id' => 'notiz', 'block' => 'command', 'command' => 'record.update', 'values' => ['notiz' => 'param(schueler).rechnung_an.ort.name']],
        ]), 'key' => 'notieren', 'trigger' => ['on' => 'manual'], 'effect' => [
            ['command' => 'record.search', 'table' => 'belege'],
            ['command' => 'record.update', 'table' => 'belege'],
        ]];
        $missing = array_column(array_filter(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id)->errors, static fn (array $e): bool => $e['code'] === 'processes.effect_missing'), 'message');

        $this->assertCount(3, $missing, 'Lesen der Schüler, Kontakte und Orte fehlt in der Wirkung.');

        $document['effect'] = [...$document['effect'], ...array_map(static fn (string $t): array => ['command' => 'record.search', 'table' => $t], ['schueler', 'kontakte', 'orte'])];
        $starter = $this->person([...$this->rights(), self::manage()], 'Leitung');
        $this->restrict($starter, 'kontakte', "name <> 'Claudia'");

        $instance = $this->start($this->define($document), ['schueler' => $this->keys['Meier']], $starter);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertSame([['Bern', 0], ['Bern', 0]], [$this->row('B-1'), $this->row('B-3')]);
    }

    public function test_wrong_paths_are_refused_with_the_path_as_written(): void
    {
        $scope = (new ProcessScope(placeholders: true))->withParam('schueler', 'record', null, 'schueler')->withParam('zahl', 'number', null);
        $expressions = app(ProcessExpressions::class);

        foreach ([
            'notiz = param(zahl).name' => __('processes.errors.param_path_type', ['path' => 'param(zahl).name']),
            'notiz = param(schueler).alter' => __('processes.errors.param_path_field', ['field' => 'alter', 'table' => 'Schüler', 'path' => 'param(schueler).alter']),
            'notiz = param(schueler).name.ort' => __('row_access.errors.not_relation', ['field' => 'name', 'path' => 'param(schueler).name.ort']),
            'notiz = param(schueler).rechnung_an.ausweis' => __('processes.errors.param_path_file', ['path' => 'param(schueler).rechnung_an.ausweis']),
            'notiz = param(schueler).rechnung_an.ort.name.a.b.c' => __('row_access.errors.depth', ['max' => RowFilterAnalyzer::MAX_DEPTH]),
            'notiz = today().name' => __('tables.formula.errors.call_field', ['function' => 'today']),
        ] as $where => $message) {
            try {
                $expressions->selection($this->named('belege'), $where, $scope, CarbonImmutable::now());
                $this->fail($where.' ist keine gültige Auswahl.');
            } catch (FormulaException $e) {
                $this->assertStringEndsWith($message, $e->getMessage(), $where);
            }
        }

        $this->assertSame('param(schueler).rechnung_an.name = 1', Printer::print(app(Parser::class)->parse('param(schueler).rechnung_an.name = 1')));

        $document = $this->document('kontaktperson = param(schueler).rechnung_an');
        $document['params'][] = ['name' => 'betreff', 'type' => 'text', 'default' => 'param(schueler).name'];
        $messages = array_column(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id, personal: true)->errors, 'message');

        $this->assertStringContainsString(__('processes.errors.param_path_default', ['path' => 'param(schueler).name']), implode(' ', $messages));
    }

    public function test_a_term_left_to_php_is_noted_as_written_not_with_the_value(): void
    {
        $this->actingAs($this->owner());
        $scope = (new ProcessScope(asPerson: true))->withParam('schueler', 'record', $this->keys['Meier'], 'schueler');

        $selection = app(ProcessExpressions::class)->selection($this->named('belege'), 'stufe * 2 > 1 or notiz = param(schueler).rechnung_an.name', $scope, CarbonImmutable::now());

        $this->assertSame('stufe * 2 > 1 or notiz = param(schueler).rechnung_an.name', $selection->notes[0]['term']);
    }

    /**
     * Vorschlag: Belege (bzw. $table) mit dem gewählten Schüler als Parameter, je Treffer die Schritte $do.
     *
     * @param  list<array<string, mixed>>  $do
     * @return array<string, mixed>
     */
    private function document(string $where, string $table = 'belege', array $do = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Belege des Schülers'],
            'params' => [['name' => 'schueler', 'type' => 'record', 'table' => 'schueler', 'required' => true]],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => $table, 'as' => 'treffer', 'where' => $where],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => $do === []
                    ? [['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => $table === 'belege' ? ['stufe' => '1'] : ['name' => 'name']]]
                    : $do],
            ],
        ];
    }

    private function propose(User $user, array $document, string $student): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $document, params: ['schueler' => $this->keys[$student]]);
    }

    /** @return list<string> Nummern der Treffer, aufsteigend */
    private function hits(ProcessInstance $instance): array
    {
        $numbers = DynamicRecord::forTable($this->named('belege'))->newQuery()->withoutRowAccess()->whereKey(array_keys($instance->hitVersions()))->pluck('nummer')->all();
        sort($numbers);

        return $numbers;
    }

    /** @return array{0: mixed, 1: int} Notiz und Stufe eines Belegs */
    private function row(string $number): array
    {
        $record = DynamicRecord::forTable($this->named('belege'))->newQuery()->withoutRowAccess()->findOrFail($this->keys[$number]);

        return [$record->getAttribute('notiz'), (int) $record->getAttribute('stufe')];
    }

    private function owner(): User
    {
        return $this->person([...$this->rights(), 'assistant.data', ProcessPermissions::OWN], 'Sekretariat');
    }

    /** @return list<string> */
    private function rights(): array
    {
        return [
            ...array_map(static fn (string $t): string => DataPermissions::name($t, 'view'), ['orte', 'kontakte', 'schueler', 'belege']),
            DataPermissions::name('belege', 'update'),
            DataPermissions::name('kontakte', 'update'),
        ];
    }

    private function restrict(User $user, string $table, string $filter): void
    {
        $role = $user->roles()->firstOrFail();
        RowRestriction::query()->where('role_id', $role->id)->where('custom_table_id', $this->named($table)->id)->delete();
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->named($table)->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile($filter, $this->named($table))]);
    }

    private function named(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }
}
