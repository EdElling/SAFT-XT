<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Ai\Design\TestDataAssistant;
use App\Apps\Concept\AppConcepts;
use App\Apps\TestData\TestDataPlanner;
use App\Apps\TestData\TestDataService;
use App\DynamicData\Numbering\NumberPattern;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\AppDesignPage;
use App\Filament\Pages\DynamicDataPage;
use App\Models\App;
use App\Models\AppTestData;
use App\Models\AppTestDataRecord;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Reports\Assistant\AssistantClient;
use App\Reports\Assistant\ProposalSchema;
use App\Settings\AppSettings;
use App\Work\WorkRunner;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\RestrictsRows;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;
use Tests\Support\CoversReadSite;

/**
 * Schritt „Testdaten“ der Seite „App gestalten“ (B-241, ARCHITECTURE Nr. 75): Reihenfolge und Gründe rechnet SAFT, die
 * KI erfindet nur Werte (Stufe 0, Schema ohne Unions), Korrekturrunde, Schreiben über den RecordWriter mit Kennung,
 * Bezüge, Personen und Nummernkreis von SAFT, Kennzeichnung und Entfernen.
 */
#[CoversReadSite('app/Apps/TestData/TestDataPlanner.php')]
class AppTestDataTest extends DynamicDataTestCase
{
    use RestrictsRows;

    private FakeAssistantClient $assistant;

    private App $target;

    private User $designer;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->assistant = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->assistant);
        $this->actingAs($this->superAdmin());

        $other = App::query()->create(['name' => ['de' => 'Stammdaten'], 'prefix' => 'sd', 'sort_order' => 8]);
        $this->service()->createTable(['name' => 'sd_orte', 'label' => 'Orte', 'app_id' => $other->id], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        self::share('sd_orte');
        app(RecordWriter::class)->create('sd_orte', ['name' => 'GEHEIM-Ort-4711'], WriteOptions::seed());

        $this->target = App::query()->create(['name' => ['de' => 'Projektliste'], 'prefix' => 'td', 'sort_order' => 9]);
        // Absichtlich in umgekehrter Reihenfolge angelegt: SAFT ordnet nach den Verknüpfungen.
        $this->service()->createTable(['name' => 'td_kunden', 'label' => 'Kunden', 'app_id' => $this->target->id], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string', 'is_required' => true, 'is_unique' => true],
            ['name' => 'ort_id', 'label' => 'Ort', 'type' => 'relation', 'options' => ['table' => 'sd_orte', 'display_field' => 'name']],
        ]);
        $this->service()->createTable(['name' => 'td_projekte', 'label' => 'Projekte', 'app_id' => $this->target->id], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'start', 'label' => 'Start', 'type' => 'date'],
            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['options' => [['value' => 'offen', 'label' => ['de' => 'Offen']], ['value' => 'erledigt', 'label' => ['de' => 'Erledigt']]]]],
            ['name' => 'budget', 'label' => 'Budget', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'kunde_id', 'label' => 'Kunde', 'type' => 'relation', 'is_required' => true, 'options' => ['table' => 'td_kunden', 'display_field' => 'name']],
            ['name' => 'leitung', 'label' => 'Leitung', 'type' => 'user'],
            ['name' => 'nummer', 'label' => 'Nummer', 'type' => 'number', 'options' => [NumberPattern::PATTERN => 'P-{000}', NumberPattern::RESET => 'never']],
        ]);
        $this->service()->createTable(['name' => 'td_notizen', 'label' => 'Notizen', 'app_id' => $this->target->id], [
            ['name' => 'text', 'label' => 'Text', 'type' => 'text', 'is_required' => true],
            ['name' => 'projekt_id', 'label' => 'Projekt', 'type' => 'relation', 'is_required' => true, 'options' => ['table' => 'td_projekte', 'display_field' => 'titel']],
        ]);
        app(AppConcepts::class)->store(User::query()->firstOrFail(), 'Projekte für Kunden, mit Notizen. Status offen oder erledigt.', $this->target);
        $this->designer = $this->designer();
    }

    public function test_tables_are_ordered_by_their_links_and_blocked_with_a_reason(): void
    {
        $this->service()->createTable(['name' => 'td_alt', 'label' => 'Alt', 'app_id' => $this->target->id], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        app(RecordWriter::class)->create('td_alt', ['name' => 'echt'], WriteOptions::seed());
        $this->service()->createTable(['name' => 'sd_leer', 'label' => 'Leer', 'app_id' => App::query()->where('prefix', 'sd')->value('id')], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        self::share('sd_leer');
        $this->service()->createTable(['name' => 'td_extern', 'label' => 'Extern', 'app_id' => $this->target->id], [
            ['name' => 'leer_id', 'label' => 'Leer', 'type' => 'relation', 'is_required' => true, 'options' => ['table' => 'sd_leer', 'display_field' => 'name']],
        ]);

        // Super-Admin: alle Rechte, damit die übrigen Gründe sichtbar werden.
        $tables = collect(app(TestDataPlanner::class)->tables($this->target, $this->superAdmin()))
            ->mapWithKeys(static fn (array $e): array => [$e['table']->name => $e['reason']])->all();

        $order = array_keys($tables);
        $this->assertLessThan(array_search('td_projekte', $order, true), array_search('td_kunden', $order, true));
        $this->assertLessThan(array_search('td_notizen', $order, true), array_search('td_projekte', $order, true));
        $this->assertSame(TestDataPlanner::HAS_RECORDS, $tables['td_alt']);
        $this->assertSame(TestDataPlanner::NO_TARGET, $tables['td_extern']);
        $this->assertNull($tables['td_kunden']);

        // Ohne „anlegen“ nicht wählbar.
        $limited = $this->designer(['assistant.design', 'data.td_kunden.create'], 'eingeschraenkt');
        $reasons = collect(app(TestDataPlanner::class)->tables($this->target, $limited))->mapWithKeys(static fn (array $e): array => [$e['table']->name => $e['reason']]);
        $this->assertSame(TestDataPlanner::NO_RIGHT, $reasons['td_projekte']);

        // Felder für die KI: ohne Verknüpfung, Person und Nummernkreis.
        $fields = collect(app(TestDataPlanner::class)->tables($this->target, $this->designer))->firstWhere(fn (array $e): bool => $e['table']->name === 'td_projekte')['fields'];
        $this->assertSame(['titel', 'start', 'status', 'budget'], array_map(static fn ($f): string => $f->name, $fields));
    }

    public function test_test_data_are_created_linked_numbered_logged_and_marked(): void
    {
        $this->pushRows(3);
        $item = $this->drive(app(TestDataService::class)->start($this->designer, $this->target, ['td_notizen' => 4, 'td_kunden' => 3, 'td_projekte' => 5], 'Projekte aus 2026'));

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('12 Testdatensätze erzeugt.', $item->message);
        $head = AppTestData::query()->sole();
        $this->assertStringStartsWith(AppTestData::RUN_PREFIX, $head->run);
        $this->assertEquals(['Kunden' => 3, 'Projekte' => 5, 'Notizen' => 4], $head->summary['created']);

        $kunden = DynamicRecord::forTableName('td_kunden')->newQuery()->pluck('id')->all();
        $projekte = DynamicRecord::forTableName('td_projekte')->newQuery()->orderBy('id')->get();
        $notizen = DynamicRecord::forTableName('td_notizen')->newQuery()->get();
        $this->assertCount(3, $kunden);
        $this->assertCount(5, $projekte);
        $this->assertCount(4, $notizen);
        $this->assertEqualsCanonicalizing($kunden, $projekte->pluck('kunde_id')->unique()->values()->all(), 'Bezüge auf alle Kunden verteilt.');
        $this->assertCount(4, $notizen->pluck('projekt_id')->unique(), 'Notizen auf die Projekte verteilt.');
        $this->assertSame(['P-001', 'P-002', 'P-003', 'P-004', 'P-005'], $projekte->pluck('nummer')->all(), 'Nummernkreis vergibt der Writer.');
        $this->assertSame([$this->designer->id], $projekte->pluck('leitung')->map(static fn ($v): int => (int) $v)->unique()->values()->all(), 'Personen setzt SAFT.');
        $ort = (int) DynamicRecord::forTableName('sd_orte')->newQuery()->value('id');
        $this->assertSame([$ort], DynamicRecord::forTableName('td_kunden')->newQuery()->pluck('ort_id')->map(static fn ($v): int => (int) $v)->unique()->values()->all(), 'Ziel ausserhalb der App: vorhandener Datensatz, den die Person sieht.');
        $this->assertSame(12, AppTestDataRecord::query()->count());

        $logged = Activity::query()->where('properties->run', $head->run)->get();
        $this->assertCount(12, $logged);
        $this->assertSame([WriteOptions::TEST_DATA], $logged->pluck('properties.via')->unique()->values()->all());

        // Stufe 0: kein Wert eines Datensatzes in einer Anfrage, Fachkonzept und Hinweis gehen mit; Schema ohne Unions.
        $sent = json_encode($this->assistant->requests, JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('GEHEIM', $sent);
        $this->assertStringContainsString('Status offen oder erledigt', $sent);
        $this->assertStringContainsString('Projekte aus 2026', $sent);
        $this->assertStringNotContainsString('kunde_id', json_encode($this->assistant->requests[1]['schema']), 'Verknüpfungen füllt nur SAFT.');
        $this->assertSame(0, self::unions($this->assistant->requests[1]['schema']));
        $this->assertLessThanOrEqual(ProposalSchema::MAX_UNIONS, self::unions(TestDataAssistant::schema(app(TestDataPlanner::class)->aiFields(CustomTable::query()->where('name', 'td_projekte')->sole()))));

        // Erkennbar in der Liste und am Datensatz.
        $this->assertSame(5, AppTestData::countFor(CustomTable::query()->where('name', 'td_projekte')->sole()));
        $this->assertTrue(AppTestData::holds(CustomTable::query()->where('name', 'td_projekte')->sole(), $projekte->first()->id));
        $this->actingAs($this->superAdmin());
        Livewire::test(DynamicDataPage::class, ['table' => 'td_projekte'])->assertSee('Enthält 5 Testdatensätze aus „App gestalten“.');
    }

    public function test_invalid_rows_go_back_once_for_correction_and_the_rest_is_skipped(): void
    {
        $bad = ['rows' => [['values' => [['field' => 'name', 'value' => 'Muster AG']]], ['values' => []]]];
        $this->assistant->push($bad)->push($bad);

        $item = $this->drive(app(TestDataService::class)->start($this->designer, $this->target, ['td_kunden' => 2], ''));

        $this->assertSame('1 Testdatensatz erzeugt, 1 übersprungen.', $item->message);
        $this->assertCount(2, $this->assistant->requests, 'Eine Korrekturrunde.');
        $correction = (string) end($this->assistant->requests[1]['messages'])['content'];
        $this->assertStringContainsString('Zeile 2', $correction);
        $this->assertStringContainsString('Name', $correction);
        $this->assertSame(['Muster AG'], DynamicRecord::forTableName('td_kunden')->newQuery()->pluck('name')->all());
        $this->assertSame(1, AppTestData::query()->sole()->summary['skipped_count']);
    }

    public function test_a_selection_is_checked_before_the_work_starts(): void
    {
        $service = app(TestDataService::class);
        $this->expectProblem(fn () => $service->start($this->designer, $this->target, ['td_notizen' => 3], ''), 'Testdaten in Projekte: diese Tabelle auch wählen');
        $this->expectProblem(fn () => $service->start($this->designer, $this->target, ['td_kunden' => 51], ''), 'höchstens 50');
        $this->expectProblem(fn () => $service->start($this->designer, $this->target, [], ''), 'mindestens eine Tabelle');

        $outsider = User::factory()->create();
        $this->expectProblem(fn () => $service->start($outsider, $this->target, ['td_kunden' => 1], ''), 'nicht zur Verfügung');

        // App-Grenze (Nr. 60): Das Recht „App gestalten“ einer anderen App reicht nicht.
        $elsewhere = App::query()->create(['name' => ['de' => 'Andere'], 'prefix' => 'an', 'sort_order' => 10]);
        $role = Role::query()->create(['name' => 'gestalten-andere', 'guard_name' => 'web', 'app_id' => $elsewhere->id]);
        $role->givePermissionTo('assistant.design');
        $foreign = User::factory()->create(['current_app_id' => $elsewhere->id]);
        $foreign->assignRole($role);
        $this->expectProblem(fn () => $service->start($foreign, $this->target, ['td_kunden' => 1], ''), 'nicht zur Verfügung');
        $this->assertSame(0, WorkItem::query()->count());
        $this->assertSame([], $this->assistant->requests);
    }

    public function test_remove_deletes_only_test_data_permanently_and_keeps_those_in_use(): void
    {
        $this->pushRows(3);
        $this->drive(app(TestDataService::class)->start($this->designer, $this->target, ['td_kunden' => 2, 'td_projekte' => 2, 'td_notizen' => 2], ''));
        $writer = app(RecordWriter::class);
        $projekte = DynamicRecord::forTableName('td_projekte')->newQuery()->orderBy('id')->get();
        // Bearbeitet, im Papierkorb, und ein echter Datensatz, der auf ein Testprojekt zeigt.
        $writer->update($projekte[1], ['titel' => 'Von Hand geändert']);
        $writer->delete(DynamicRecord::forTableName('td_notizen')->newQuery()->firstOrFail());
        $real = $writer->create('td_notizen', ['text' => 'Echte Notiz', 'projekt_id' => $projekte[0]->id]);

        $item = $this->drive(app(TestDataService::class)->remove($this->designer, $this->target));

        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame('4 Testdatensätze entfernt, 2 bleiben (verwendet).', $item->message);
        $this->assertSame([$real->id], DynamicRecord::forTableName('td_notizen')->newQuery()->withTrashed()->pluck('id')->all(), 'Auch aus dem Papierkorb; der echte Datensatz bleibt.');
        $this->assertSame([$projekte[0]->id], DynamicRecord::forTableName('td_projekte')->newQuery()->withTrashed()->pluck('id')->all());
        $this->assertSame(1, DynamicRecord::forTableName('td_kunden')->newQuery()->withTrashed()->count(), 'Der Kunde des verbliebenen Projekts bleibt.');
        $this->assertSame(2, AppTestDataRecord::query()->count());
        $this->assertSame(1, AppTestData::query()->count(), 'Der Lauf mit verbliebenen Datensätzen bleibt sichtbar.');
    }

    public function test_existing_master_data_of_the_app_serve_as_link_targets_and_stay(): void
    {
        $this->service()->createTable(['name' => 'td_status', 'label' => 'Status', 'app_id' => $this->target->id], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $writer = app(RecordWriter::class);
        $offen = $writer->create('td_status', ['name' => 'Offen'], WriteOptions::seed());
        $fertig = $writer->create('td_status', ['name' => 'Fertig'], WriteOptions::seed());
        $this->service()->createTable(['name' => 'td_aufgaben', 'label' => 'Aufgaben', 'app_id' => $this->target->id], [
            ['name' => 'text', 'label' => 'Text', 'type' => 'text', 'is_required' => true],
            ['name' => 'status_id', 'label' => 'Status', 'type' => 'relation', 'is_required' => true, 'options' => ['table' => 'td_status', 'display_field' => 'name']],
        ]);
        $user = $this->superAdmin();
        $reasons = collect(app(TestDataPlanner::class)->tables($this->target, $user))->mapWithKeys(static fn (array $e): array => [$e['table']->name => $e['reason']]);
        $this->assertSame(TestDataPlanner::HAS_RECORDS, $reasons['td_status'], 'Stammdaten werden nicht gefüllt …');
        $this->assertNull($reasons['td_aufgaben'], '… dienen aber als Ziel einer Pflicht-Verknüpfung.');

        $this->pushRows(1);
        $this->designer = $user;
        $item = $this->drive(app(TestDataService::class)->start($user, $this->target, ['td_aufgaben' => 4], ''));

        $this->assertSame('4 Testdatensätze erzeugt.', $item->message);
        $this->assertEqualsCanonicalizing([$offen->id, $fertig->id], DynamicRecord::forTableName('td_aufgaben')->newQuery()->pluck('status_id')->map(static fn ($v): int => (int) $v)->unique()->values()->all());
        $this->assertStringNotContainsString('Fertig', json_encode($this->assistant->requests, JSON_UNESCAPED_UNICODE), 'Die KI sieht die Stammdaten nicht.');

        $this->drive(app(TestDataService::class)->remove($user, $this->target));
        $this->assertSame(0, DynamicRecord::forTableName('td_aufgaben')->newQuery()->withTrashed()->count());
        $this->assertSame(2, DynamicRecord::forTableName('td_status')->newQuery()->count(), 'Stammdaten bleiben.');
    }

    public function test_link_targets_are_only_records_the_person_sees(): void
    {
        $this->service()->createTable(['name' => 'td_status', 'label' => 'Status', 'app_id' => $this->target->id], [['name' => 'name', 'label' => 'Name', 'type' => 'string']]);
        $writer = app(RecordWriter::class);
        $offen = $writer->create('td_status', ['name' => 'Offen'], WriteOptions::seed());
        $writer->create('td_status', ['name' => 'Geheim'], WriteOptions::seed());
        $this->service()->createTable(['name' => 'td_aufgaben', 'label' => 'Aufgaben', 'app_id' => $this->target->id], [
            ['name' => 'status_id', 'label' => 'Status', 'type' => 'relation', 'options' => ['table' => 'td_status', 'display_field' => 'name']],
        ]);
        $field = CustomField::query()->where('name', 'status_id')->sole();

        // Zeilenrecht (Nr. 37): Die Person sieht nur „Offen“; nur dieser Schlüssel wird Ziel einer Verknüpfung.
        $this->actingAsRestricted($this->restrictedRole('Nur offen', ['td_status' => "name = 'Offen'"], ['td_status' => ['view'], 'td_aufgaben' => ['view', 'create']]));
        $this->assertSame([$offen->id], array_map('intval', app(TestDataPlanner::class)->targets(['field' => $field, 'target' => 'td_status', 'in_app' => true])));
    }

    public function test_the_page_shows_the_step_and_starts_the_work(): void
    {
        $this->actingAs($this->designer);

        Livewire::test(AppDesignPage::class, ['app' => $this->target->id, 'step' => TestDataService::STEP])
            ->assertSee('Testdaten erzeugen')
            ->assertSee('SAFT verknüpft über: Kunde')
            ->assertSet('testData.td_kunden.count', TestDataPlanner::DEFAULT_COUNT)
            ->set('testData.td_kunden.on', true)
            ->set('testData.td_kunden.count', 2)
            ->call('createTestData')
            ->assertNotSet('testDataWorkId', null);

        $this->assertEquals([['table' => 'td_kunden', 'count' => 2]], WorkItem::query()->sole()->parameters['tables']);
    }

    /** Antworten der KI: je Anfrage so viele Zeilen wie verlangt, mit gültigen Werten. */
    private function pushRows(int $requests): void
    {
        for ($i = 0; $i < $requests; $i++) {
            $this->assistant->push(static function (array $messages): array {
                $content = (string) $messages[0]['content'];
                preg_match('/"name":"(td_[a-z]+)"/', $content, $table);
                preg_match('/rows (\d+) to (\d+)/', $content, $range);
                $rows = [];

                foreach (range((int) $range[1], (int) $range[2]) as $n) {
                    $rows[] = ['values' => match ($table[1]) {
                        'td_kunden' => [['field' => 'name', 'value' => "Kunde {$n} AG"]],
                        'td_projekte' => [['field' => 'titel', 'value' => "Projekt {$n}"], ['field' => 'start', 'value' => '2026-0'.(1 + $n % 9).'-15'], ['field' => 'status', 'value' => $n % 2 === 0 ? 'Erledigt' : 'offen'], ['field' => 'budget', 'value' => '1250.50']],
                        default => [['field' => 'text', 'value' => "Notiz {$n}"]],
                    }];
                }

                return ['rows' => $rows];
            });
        }
    }

    private function drive(WorkItem $item): WorkItem
    {
        $this->actingAs($this->designer);

        while ($item->isOpen()) {
            $item = app(WorkRunner::class)->advance($item, 60);
        }

        return $item;
    }

    private function expectProblem(\Closure $call, string $text): void
    {
        try {
            $call();
            $this->fail('Keine Meldung: '.$text);
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString($text, $e->getMessage());
        }
    }

    /** @param  array<string, mixed>  $schema */
    private static function unions(array $schema): int
    {
        $count = (is_array($schema['type'] ?? null) || isset($schema['anyOf'])) ? 1 : 0;

        foreach (['properties', 'items'] as $key) {
            foreach ($key === 'items' ? [$schema['items'] ?? []] : (array) ($schema['properties'] ?? []) as $child) {
                $count += is_array($child) && $child !== [] ? self::unions($child) : 0;
            }
        }

        return $count;
    }

    /** Tabelle einer anderen App mit ihren Feldern freigeben. */
    private static function share(string $table): void
    {
        $model = CustomTable::query()->where('name', $table)->sole();
        $model->forceFill(['is_shared' => true])->save();
        $model->fields()->update(['is_shared' => true]);
    }

    /** @param  list<string>  $permissions */
    private function designer(array $permissions = ['assistant.design', 'data.td_kunden.create', 'data.td_projekte.create', 'data.td_notizen.create', 'data.td_kunden.delete', 'data.td_projekte.delete', 'data.td_notizen.delete', 'data.td_kunden.view', 'data.td_projekte.view', 'data.td_notizen.view', 'data.sd_orte.view'], string $role = 'gestalten'): User
    {
        $role = Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->target->id]);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create(['current_app_id' => $this->target->id]);
        $user->assignRole($role);

        return $user;
    }
}
