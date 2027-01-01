<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessDefinitions\Schemas\RunFormulaContexts;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use Tests\Support\CoversReadSite;

/**
 * Felder des Haupt-Datensatzes in Läufen (B-142 P2.2, Rest von PROCESSES.md Frage 28, Nr. 79): in einem Lauf für alle
 * mit der deklarierten Wirkung, als Lesen abgeleitet. Handelt eine Person (persönlicher Lauf, einmalige Ausführung,
 * B-259, Nr. 119), mit ihrem Tabellen- und Zeilenrecht; dazu der Nachfilter einer Auswahl für beide.
 */
final class ProcessMasterFieldsTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->service()->createTable(['name' => 'kunden', 'label' => 'Kunden'], [
            ['name' => 'name', 'label' => 'Name', 'type' => 'string'],
            ['name' => 'gebuehr', 'label' => 'Gebühr', 'type' => 'decimal', 'options' => ['precision' => 10, 'scale' => 2]],
        ]);
        $this->service()->addField($this->table(), ['name' => 'kunde', 'label' => 'Kunde', 'type' => 'relation', 'options' => ['table' => 'kunden', 'display_field' => 'name']]);
        $customer = $this->writer()->create('kunden', ['name' => 'Muster AG', 'gebuehr' => '7.5']);
        $this->writer()->update($this->record('R-1'), ['kunde' => $customer->id]);
    }

    private function writer(): RecordWriter
    {
        return app(RecordWriter::class);
    }

    private function record(string $nummer): DynamicRecord
    {
        return DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices[$nummer]);
    }

    /** @return array<string, mixed> */
    private function document(): array
    {
        return $this->dunning([
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.search', 'table' => 'kunden'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => "nummer = 'R-1'"],
                ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'gebuehr', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => 'gebuehr + kunde.gebuehr']],
                    ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'Gebühr für {{kunde.name}}'],
                ]],
            ],
        ]);
    }

    public function test_a_run_for_everyone_reads_master_fields_and_derives_reading_their_table(): void
    {
        $result = app(ProcessValidator::class)->validate($this->document(), (int) $this->table()->app_id);

        $this->assertSame([], $result->errors);
        $this->assertContains(['command' => 'record.search', 'table' => 'kunden'], $result->derivedEffect()->toArray());

        $instance = $this->start($this->define($this->document()));

        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertEquals(7.5, (float) $this->value('R-1', 'gebuehr'));
        $this->assertContains('Gebühr für Muster AG', $this->admin->notifications()->get()->map(static fn ($n): string => (string) $n->data['title'])->all());
    }

    public function test_a_personal_run_reads_master_fields_as_its_owner(): void
    {
        $owner = $this->owner();

        $instance = $this->start($this->personal($owner), [], $owner);

        $this->assertSame(ProcessInstance::DONE, $instance->status, (string) $instance->message);
        $this->assertEquals(7.5, (float) $this->value('R-1', 'gebuehr'));
        $this->assertContains('Gebühr für Muster AG', $this->titles($owner));
    }

    /** Als leer gelesen würde das Feld geleert bzw. `else` ausgeführt; stattdessen scheitert der Treffer (Nr. 119). */
    #[CoversReadSite('app/DynamicData/Bulk/BulkFormula.php')]
    public function test_a_hidden_master_record_fails_the_hit_and_writes_nothing(): void
    {
        $owner = $this->owner();
        $this->restrict($owner, "name <> 'Muster AG'");

        foreach ([
            ['id' => 'wert', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => 'coalesce(kunde.gebuehr, 1)']],
            ['id' => 'text', 'block' => 'command', 'command' => 'record.update', 'values' => ['nummer' => 'kunde.name']],
            ['id' => 'wenn', 'block' => 'if', 'condition' => 'kunde.gebuehr > 100', 'then' => [
                ['id' => 'dann', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '8']],
            ], 'else' => [
                ['id' => 'sonst', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '9']],
            ]],
            ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'Gebühr für {{kunde.name}}'],
        ] as $step) {
            $instance = $this->start($this->personal($owner, [$step]), [], $owner);
            $failed = ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)->get();

            $this->assertSame(ProcessInstance::DONE, $instance->status, $step['id']);
            $this->assertSame(['processes.link_record'], $failed->pluck('error_code')->all(), $step['id']);
        }

        $this->assertSame([0.0, 0, 'R-1'], [(float) $this->value('R-1', 'gebuehr'), $this->value('R-1', 'mahnstufe'), $this->value('R-1', 'nummer')]);
        $this->assertSame([], array_filter($this->titles($owner), static fn (string $title): bool => str_starts_with($title, 'Gebühr')));
    }

    public function test_an_empty_link_reads_as_empty_not_as_an_error(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner, [
            ['id' => 'wert', 'block' => 'command', 'command' => 'record.update', 'values' => ['gebuehr' => 'coalesce(kunde.gebuehr, 1)']],
        ], "nummer = 'R-2'");

        $this->assertSame(ProcessInstance::DONE, $this->start($definition, [], $owner)->status);
        $this->assertEquals(1, (float) $this->value('R-2', 'gebuehr'));
    }

    public function test_without_the_right_to_see_the_linked_table_the_run_is_refused_at_every_stage(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $message = __('processes.errors.link_table', ['link' => 'kunde', 'path' => 'kunde.gebuehr']);
        $owner->roles()->sole()->revokePermissionTo(DataPermissions::name('kunden', 'view'));
        $owner = User::query()->findOrFail($owner->id);
        $validate = fn (?User $actor): array => array_column(app(ProcessValidator::class)->validate($this->personalDocument(), (int) $this->table()->app_id, personal: true, actor: $actor)->errors, 'message');

        $this->assertStringContainsString($message, implode("\n", $validate($owner)));
        // Ohne handelnde Person nur der Aufbau: Nutzungen und Umbenennen hängen nicht an den Rechten der Verwaltung.
        $this->assertSame([], $validate(null));

        // Beim Start und nach Zeitplan (ohne angemeldete Person) zählen die Rechte der Eigentümerin.
        foreach ([fn (): ProcessInstance => app(ProcessService::class)->start($definition->refresh(), [], $owner), fn (): ProcessInstance => app(ProcessService::class)->startScheduled($definition->refresh())] as $start) {
            try {
                $start();
                $this->fail('Ohne Recht auf die verknüpfte Tabelle startet der Lauf nicht.');
            } catch (BusinessRuleException $e) {
                $this->assertSame('processes.invalid_definition', $e->errorCode);
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }

        $this->assertSame(0, ProcessInstance::query()->count());
    }

    public function test_a_right_lost_after_the_start_fails_the_hit(): void
    {
        $owner = $this->owner();
        $definition = $this->personal($owner);
        $this->actingAs($owner);
        config(['work.driver' => 'queue']);
        $instance = app(ProcessService::class)->start($definition, [], $owner);
        $owner->roles()->sole()->revokePermissionTo(DataPermissions::name('kunden', 'view'));
        $this->actingAs(User::query()->findOrFail($owner->id));

        $this->drive($instance);

        $this->assertSame(['authorization'], ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)->pluck('error_code')->all());
        $this->assertEquals(0, (float) $this->value('R-1', 'gebuehr'));
    }

    public function test_a_one_time_execution_reads_as_the_person_and_checks_again_at_the_approval(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);
        $document = $this->personalDocument();
        unset($document['limits'], $document['key'], $document['trigger']);
        $document['name'] = ['de' => 'Gebühren'];
        $service = app(ProcessService::class);

        $done = $this->drive($service->approve($service->proposeOnce($owner, (int) $this->table()->app_id, $document), $owner));
        $this->assertSame(ProcessInstance::DONE, $done->status, (string) $done->message);
        $this->assertEquals(7.5, (float) $this->value('R-1', 'gebuehr'));

        $proposed = $service->proposeOnce($owner, (int) $this->table()->app_id, $document);
        $owner->roles()->sole()->revokePermissionTo(DataPermissions::name('kunden', 'view'));
        $owner = User::query()->findOrFail($owner->id);
        $this->actingAs($owner);

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage(__('processes.errors.link_table', ['link' => 'kunde', 'path' => 'kunde.gebuehr']));
        $service->approve($proposed, $owner);
    }

    public function test_the_post_filter_reads_as_the_person_or_with_the_declared_effect(): void
    {
        $where = "contains(kunde.name, 'muster')";
        $steps = [['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']]];
        $owner = $this->owner();

        $this->assertCount(1, $this->start($this->personal($owner, $steps, $where), [], $owner)->hitVersions());

        // Nicht sichtbar gilt in der Auswahl als leer, wie im Vorfilter: kein Treffer, kein Fehler.
        $this->restrict($owner, "name <> 'Muster AG'");
        $this->assertCount(0, $this->start($this->personal($owner, $steps, $where), [], $owner)->hitVersions());

        // Für alle: Das Lesen der Kunden gehört in die Wirkung, die Zeilenrechte der startenden Person zählen nicht.
        $document = $this->personalDocument($steps, $where);
        $document['effect'] = [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']];
        $this->assertContains('processes.effect_missing', array_column(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id)->errors, 'code'));

        $document['effect'][] = ['command' => 'record.search', 'table' => 'kunden'];
        $starter = $this->person([ProcessPermissions::MANAGE, ...self::dataRights('view', 'update'), DataPermissions::name('kunden', 'view')], 'Leitung');
        $this->restrict($starter, "name <> 'Muster AG'");
        $this->assertCount(1, $this->start($this->define($document), [], $starter)->hitVersions());
    }

    public function test_a_personal_selection_reports_at_the_check_what_the_person_may_not_read(): void
    {
        $owner = $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')], 'Ohne Kunden');
        $steps = [['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '1']]];

        foreach (["kunde.name = 'Muster AG'", "contains(kunde.name, 'muster')"] as $where) {
            $errors = app(ProcessValidator::class)->validate($this->personalDocument($steps, $where), (int) $this->table()->app_id, personal: true, actor: $owner)->errors;

            $this->assertSame(['processes.invalid_selection'], array_column($errors, 'code'), $where);
            $this->assertStringContainsString(__('data.selection.errors.hidden_table', ['table' => 'Kunden']), $errors[0]['message']);
        }
    }

    /** Die Übersetzung ist gemerkt, Lesen und Rechte nicht: Der zweite Lauf mit derselben Formel nennt die Tabelle auch. */
    public function test_checking_the_same_formula_twice_names_the_linked_table_each_time(): void
    {
        $this->travelTo(now()->startOfSecond());
        $validator = app(ProcessValidator::class);

        foreach ([1, 2] as $pass) {
            $this->assertContains('kunden', $validator->validate($this->personalDocument(), (int) $this->table()->app_id, proposal: true)->derivedEffect()->tables(), 'Prüfung '.$pass);
        }
    }

    public function test_the_formula_editor_offers_only_linked_tables_the_person_may_see(): void
    {
        $inserts = function (User $user): array {
            $this->actingAs($user);

            return collect(RunFormulaContexts::condition($this->table(), [], true)->groups)->flatMap(static fn (array $group): array => array_column($group['items'], 'insert'))->all();
        };

        $this->assertContains('kunde.name', $inserts($this->owner()));
        // Ein Lauf liest den Wert einmal; „folgt dessen Änderungen“ gilt nur für berechnete Felder.
        $labels = implode('|', array_column(RunFormulaContexts::condition($this->table(), [], true)->groups, 'label'));
        $this->assertStringContainsString('(kunde → Kunden)', $labels);
        $this->assertStringNotContainsString('folgt dessen', $labels);
        $this->assertNotContains('kunde.name', $inserts($this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update')], 'Ohne Kunden')));
    }

    private function owner(): User
    {
        return $this->person([ProcessPermissions::OWN, ...self::dataRights('view', 'update'), DataPermissions::name('kunden', 'view')], 'Sekretariat');
    }

    /** @param  list<array<string, mixed>>|null  $steps */
    private function personal(User $owner, ?array $steps = null, string $where = "nummer = 'R-1'"): ProcessDefinition
    {
        $definition = app(PersonalProcesses::class)->create($owner, (int) $this->table()->app_id, ['de' => 'Gebühren'], null, $this->personalDocument($steps, $where));
        $this->assertSame(1, $definition->current_version, 'Der persönliche Lauf ist gültig.');
        $definition->update(['is_active' => true]);

        return $definition->refresh();
    }

    /**
     * @param  list<array<string, mixed>>|null  $steps
     * @return array<string, mixed>
     */
    private function personalDocument(?array $steps = null, string $where = "nummer = 'R-1'"): array
    {
        $document = $this->document();
        unset($document['effect'], $document['params']);
        $document['limits'] = ['max_records' => 10];
        $document['steps'][0]['where'] = $where;
        $document['steps'][1]['do'] = $steps ?? $document['steps'][1]['do'];

        return $document;
    }

    private function restrict(User $user, string $filter): void
    {
        $table = app(CustomTableLookup::class)->byName('kunden');
        RowRestriction::query()->create(['role_id' => $user->roles()->firstOrFail()->id, 'custom_table_id' => $table->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile($filter, $table)]);
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($n): string => (string) ($n->data['title'] ?? ''))->values()->all();
    }
}
