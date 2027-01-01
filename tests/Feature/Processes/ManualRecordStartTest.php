<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Ui\ProcessStartActions;
use App\DynamicData\Ui\RecordWorkflows;
use App\Exceptions\BusinessRuleException;
use App\Filament\Pages\DynamicDataPage;
use App\Filament\Resources\ProcessDefinitions\Schemas\ProcessDefinitionForm;
use App\Filament\Resources\Processes\Pages\EditProcess;
use App\Filament\Resources\Processes\Schemas\ProcessBlockHost;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\Forms\ParamRows;
use App\Processes\HumanTasks;
use App\Processes\ParamOptions;
use App\Processes\PersonChoices;
use App\Processes\ProcessApproval;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Tasks\TaskSkipped;
use App\Tasks\Types\ProcessStartTask;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CoversReadSite;

/**
 * Start von Hand am Datensatz (B-272 W1, ARCHITECTURE Nr. 104): `trigger.manual`, Parameterart „Person“, Auswahlliste
 * (B-236), Abschnitt „Workflows“ mit Zurückziehen, mehrere Datensätze mit Obergrenze.
 */
#[CoversReadSite('app/Processes/PersonChoices.php')]
class ManualRecordStartTest extends ProcessTestCase
{
    public function test_the_validator_accepts_manual_start_person_and_choice_lists(): void
    {
        $result = app(ProcessValidator::class)->validate($this->document(), (int) $this->table()->app_id);

        $this->assertTrue($result->ok(), json_encode($result->errors, JSON_UNESCAPED_UNICODE) ?: '');
    }

    /** @param  array<string, mixed>  $overrides */
    #[DataProvider('invalidDocuments')]
    public function test_the_validator_rejects(array $overrides, string $code, string $path): void
    {
        $result = app(ProcessValidator::class)->validate($this->document($overrides), (int) $this->table()->app_id);

        $this->assertContains(['processes.'.$code, $path], array_map(static fn (array $error): array => [$error['code'], $error['path']], $result->errors));
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string, 2: string}> */
    public static function invalidDocuments(): array
    {
        $trigger = ['on' => 'record', 'table' => 'rechnungen'];

        return [
            'manual kein Ja/Nein' => [['trigger' => [...$trigger, 'manual' => 'ja']], 'trigger_manual', 'trigger.manual'],
            'Person mit Vorgabe' => [['params' => [['name' => 'pruefer', 'type' => 'person', 'default' => '1']]], 'param_person_default', 'params[0].default'],
            'Auswahl bei einer Zahl' => [['params' => [['name' => 'n', 'type' => 'number', 'options' => ['1']]]], 'param_options', 'params[0].options'],
            'doppelte Werte' => [['params' => [['name' => 'p', 'type' => 'text', 'options' => ['a', 'a']]]], 'param_options', 'params[0].options'],
            'beides' => [['params' => [['name' => 'p', 'type' => 'text', 'options' => ['a'], 'options_of' => ['table' => 'rechnungen', 'field' => 'status']]]], 'param_options', 'params[0].options'],
            'kein Auswahlfeld' => [['params' => [['name' => 'p', 'type' => 'text', 'options_of' => ['table' => 'rechnungen', 'field' => 'nummer']]]], 'param_options_of', 'params[0].options_of.field'],
            'Vorgabe ausserhalb' => [['params' => [['name' => 'p', 'type' => 'text', 'options' => ['hoch', 'normal'], 'default' => "'tief'"]]], 'param_option_default', 'params[0].default'],
        ];
    }

    public function test_a_person_starts_the_process_on_a_record_and_the_chosen_person_gets_the_task(): void
    {
        $definition = $this->process();
        $starter = $this->member([$definition->runPermission(), ...self::dataRights('view')]);
        $reviewer = $this->member(self::dataRights('view'));
        $this->actingAs($starter);

        $result = app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1']], ['pruefer' => $reviewer->id, 'prioritaet' => 'hoch'], $starter);

        $this->assertSame([1, 0, 0], [count($result['started']), $result['running'], $result['hidden']]);
        $instance = $result['started'][0]->refresh();
        $this->assertSame([ProcessInstance::MANUAL, $this->table()->id, (string) $this->invoices['R-1'], $starter->id], [$instance->origin, $instance->record_table_id, $instance->record_key, $instance->user_id]);
        $this->assertSame([$reviewer->id, 'hoch'], [$instance->params['pruefer'] ?? null, $instance->params['prioritaet'] ?? null]);

        $task = $instance->waitingTask();
        $this->assertNotNull($task);
        $this->assertSame([[$reviewer->id], 'R-1 freigeben für '.$reviewer->name], [$task->users()->pluck('users.id')->map(static fn (mixed $id): int => (int) $id)->all(), $task->displayTitle()]);
        $this->assertTrue(app(HumanTasks::class)->canSee($reviewer, $task));

        // Die startende Person darf zurückziehen, eine andere nicht.
        $this->assertTrue($starter->can('cancel', $instance));
        $this->assertFalse($reviewer->can('cancel', $instance));

        // Zum zweiten Mal: für diesen Datensatz läuft der Workflow schon.
        $again = app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1']], ['pruefer' => $reviewer->id], $starter);
        $this->assertSame([0, 1], [count($again['started']), $again['running']]);
    }

    public function test_the_start_needs_the_right_the_manual_flag_and_respects_the_limit(): void
    {
        $definition = $this->process();
        $reviewer = $this->member(self::dataRights('view'));
        $withoutRight = $this->member(self::dataRights('view'));

        $this->assertInstanceOf(AuthorizationException::class, $this->failure(fn () => app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1']], ['pruefer' => $reviewer->id], $withoutRight)));

        config(['processes.manual_start_max' => 2]);
        $tooMany = $this->failure(fn () => app(ProcessService::class)->startManually($definition, $this->table(), array_values($this->invoices), ['pruefer' => $reviewer->id], $this->admin));
        $this->assertInstanceOf(BusinessRuleException::class, $tooMany);
        $this->assertSame('processes.manual_too_many', $tooMany->errorCode);

        $plain = $this->process(['key' => 'ohne_hand', 'trigger' => ['on' => 'record', 'table' => 'rechnungen']]);
        $inactive = $this->failure(fn () => app(ProcessService::class)->startManually($plain, $this->table(), [$this->invoices['R-1']], ['pruefer' => $reviewer->id], $this->admin));
        $this->assertInstanceOf(BusinessRuleException::class, $inactive);
        $this->assertSame('processes.manual_inactive', $inactive->errorCode);
    }

    public function test_several_records_get_one_instance_each_and_hidden_ones_are_skipped(): void
    {
        $definition = $this->process();
        $starter = $this->member([$definition->runPermission(), ...self::dataRights('view')]);
        $reviewer = $this->member(self::dataRights('view'));
        $this->restrict($starter, "status = 'offen'");
        $this->actingAs($starter);

        $result = app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1'], $this->invoices['R-2'], $this->invoices['R-3']], ['pruefer' => $reviewer->id], $starter);

        // R-3 ist bezahlt und für die startende Person nicht sichtbar.
        $this->assertSame([2, 0, 1], [count($result['started']), $result['running'], $result['hidden']]);
        $this->assertEqualsCanonicalizing([(string) $this->invoices['R-1'], (string) $this->invoices['R-2']], array_map(static fn (ProcessInstance $i): string => (string) $i->record_key, $result['started']));
    }

    public function test_only_active_members_who_read_the_record_can_be_chosen(): void
    {
        $definition = $this->process();
        $reader = $this->member(self::dataRights('view'));
        $inactive = $this->member(self::dataRights('view'));
        $inactive->update(['is_active' => false]);
        $noTable = $this->member([]);
        $stranger = User::factory()->create();
        $restricted = $this->member(self::dataRights('view'), 'Nur bezahlt');
        $this->restrict($restricted, "status = 'bezahlt'");
        $choices = app(PersonChoices::class);
        $appId = (int) $this->table()->app_id;
        $keys = [$this->invoices['R-1']];

        $options = $choices->options($appId, $this->table(), $keys);
        $this->assertArrayHasKey($reader->id, $options);
        $this->assertArrayHasKey($this->admin->id, $options);

        foreach ([$inactive, $noTable, $stranger, $restricted] as $person) {
            $this->assertArrayNotHasKey($person->id, $options, (string) $person->name);
        }

        // Ein bezahlter Datensatz: Jetzt liest die eingeschränkte Person ihn.
        $this->assertTrue($choices->allows($restricted, $appId, $this->table(), [$this->invoices['R-3']]));
        $this->assertArrayHasKey($reader->id, $choices->options($appId, $this->table(), $keys, (string) $reader->name));
        $this->assertArrayNotHasKey($this->admin->id, $choices->options($appId, $this->table(), $keys, (string) $reader->name));

        // Der Start prüft dasselbe noch einmal.
        $error = $this->failure(fn () => app(ProcessService::class)->startManually($definition, $this->table(), $keys, ['pruefer' => $restricted->id], $this->admin));
        $this->assertInstanceOf(FieldRuleException::class, $error);
        $this->assertSame('pruefer', $error->field);
    }

    public function test_a_choice_list_accepts_only_its_values(): void
    {
        $definition = $this->process();
        $reviewer = $this->member(self::dataRights('view'));
        $start = fn (array $input) => app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-4']], ['pruefer' => $reviewer->id, ...$input], $this->admin);

        $wrong = $this->failure(fn () => $start(['prioritaet' => 'dringend']));
        $this->assertInstanceOf(FieldRuleException::class, $wrong);
        $this->assertSame('prioritaet', $wrong->field);
        $this->assertInstanceOf(FieldRuleException::class, $this->failure(fn () => $start(['status_neu' => 'storniert'])));

        $result = $start(['status_neu' => 'bezahlt']);
        // Die Vorgabe aus der Liste gilt, wenn nichts gewählt ist.
        $this->assertSame(['normal', 'bezahlt'], [$result['started'][0]->params['prioritaet'] ?? null, $result['started'][0]->params['status_neu'] ?? null]);

        // Bezeichnungen aus dem Auswahlfeld in der Sprache der Anwendung, sonst der Wert.
        $this->assertSame(['offen' => 'Noch offen', 'bezahlt' => 'bezahlt'], ParamOptions::choices(['options_of' => ['table' => 'rechnungen', 'field' => 'status']]));
        $this->assertSame(['hoch' => 'Hoch', 'normal' => 'normal'], ParamOptions::choices(['options' => [['value' => 'hoch', 'label' => ['de' => 'Hoch']], 'normal']]));
    }

    public function test_renaming_the_select_field_updates_options_of(): void
    {
        $definition = $this->process();

        $this->service()->updateField($this->table()->fields->firstWhere('name', 'status'), ['name' => 'zustand']);

        $params = collect((array) ($definition->refresh()->currentVersion()?->document()['params'] ?? []))->keyBy('name');
        $this->assertSame(['table' => 'rechnungen', 'field' => 'zustand'], [
            'table' => $params['status_neu']['options_of']['table'] ?? null,
            'field' => $params['status_neu']['options_of']['field'] ?? null,
        ]);
    }

    public function test_the_workflows_section_shows_running_and_finished_instances(): void
    {
        $definition = $this->process();
        $starter = $this->member([$definition->runPermission(), ...self::dataRights('view')]);
        $reviewer = $this->member(self::dataRights('view'));
        $reader = $this->member(self::dataRights('view'));
        $this->actingAs($starter);
        $first = app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1']], ['pruefer' => $reviewer->id], $starter)['started'][0];
        $this->actingAs($reviewer);
        app(HumanTasks::class)->complete($first->refresh()->waitingTask(), $reviewer, ['approved' => true, 'comment' => 'passt']);
        $this->actingAs($starter);
        app(ProcessService::class)->startManually($definition, $this->table(), [$this->invoices['R-1']], ['pruefer' => $reviewer->id], $starter);
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-1']);

        $rows = RecordWorkflows::rows($this->table(), $record);

        $this->assertSame([true, false], array_column($rows, 'open'));
        $this->assertSame([__('processes.status.waiting_task'), $reviewer->name, true], [$rows[0]['status'], $rows[0]['assigned'], $rows[0]['withdraw']]);
        $this->assertNotNull($rows[0]['url']);
        $this->assertSame(__('processes.status.done').' · '.__('processes.record.approved').': passt', $rows[1]['result']);

        // Wer den Datensatz nur liest, sieht die Workflows, aber ohne Links und ohne Zurückziehen.
        $this->actingAs($reader);
        $rows = RecordWorkflows::rows($this->table(), $record);
        $this->assertSame([[null, null, false]], [[$rows[0]['url'], $rows[0]['task'], $rows[0]['withdraw']]]);

        // Zurückziehen über den Dialog.
        $this->actingAs($starter);
        Livewire::test(DynamicDataPage::class, ['table' => 'rechnungen'])
            ->callTableAction('workflowsRow', $record)
            ->callAction([['name' => 'workflowsRow', 'context' => ['table' => true, 'recordKey' => (string) $record->getKey()]], ['name' => RecordWorkflows::WITHDRAW, 'arguments' => ['instance' => $rows[0]['id']]]]);

        $this->assertSame(ProcessInstance::CANCELLED, ProcessInstance::query()->findOrFail($rows[0]['id'])->status);
        $this->assertSame(HumanTask::CANCELLED, HumanTask::query()->where('process_instance_id', $rows[0]['id'])->sole()->status);
    }

    public function test_the_data_page_offers_the_start_with_the_parameter_dialog(): void
    {
        $definition = $this->process();
        $reviewer = $this->member(self::dataRights('view'));
        $record = DynamicRecord::forTable($this->table())->newQuery()->withoutRowAccess()->findOrFail($this->invoices['R-2']);
        $row = ['name' => 'workflowsRow', 'context' => ['table' => true, 'recordKey' => (string) $record->getKey()]];

        Livewire::test(DynamicDataPage::class, ['table' => 'rechnungen'])
            // Die Zeile hat nur „Workflows“; gestartet wird im Dialog.
            ->assertTableActionDoesNotExist('startWorkflow')
            ->mountAction([$row, ['name' => 'startWorkflowFromList']])
            ->set("mountedActions.1.data.p{$definition->id}.pruefer", $reviewer->id)
            ->set("mountedActions.1.data.p{$definition->id}.prioritaet", 'hoch')
            ->call('callMountedAction')
            ->assertHasNoErrors();

        $instance = ProcessInstance::query()->where('record_key', (string) $this->invoices['R-2'])->sole();
        $this->assertSame([ProcessInstance::MANUAL, $this->admin->id], [$instance->origin, $instance->user_id]);

        // Ohne Recht zeigt der Dialog den Stand, aber keinen Start.
        $this->actingAs($this->member(self::dataRights('view')));
        Livewire::test(DynamicDataPage::class, ['table' => 'rechnungen'])
            ->assertTableActionVisible('workflowsRow', $record);
        $this->assertNull(ProcessStartActions::record($this->table(), 'startWorkflowFromList'));
    }

    public function test_the_block_editor_fills_from_the_json_and_offers_the_person_parameter_as_assignee(): void
    {
        $definition = $this->process();
        $page = Livewire::test(EditProcess::class, ['record' => $definition->uuid]);

        $this->assertTrue((bool) $page->get('data.flow.trigger.manual'));
        $rows = array_values((array) $page->get('data.flow.params'));
        $this->assertSame(['person', ['hoch', 'normal'], ['rechnungen', 'status']], [$rows[0]['type'] ?? null, $rows[1]['options'] ?? null, [$rows[2]['options_table'] ?? null, $rows[2]['options_field'] ?? null]]);
        $this->assertSame(['param(pruefer)' => __('processes.ui.run_form.person_param', ['label' => 'pruefer'])], (new ProcessBlockHost)->personParams($page->instance()));

        // Zurück ins JSON: Start von Hand, Auswahllisten und Empfänger bleiben gleich.
        $page->call('processFormChanged');
        $document = (array) ProcessDefinitionForm::decode($page->get('data.document'))['document'];
        $this->assertEquals($this->document()['trigger'], $document['trigger']);
        $this->assertEquals($this->document()['params'], $document['params']);
        $this->assertSame(['user' => 'param(pruefer)'], $document['steps'][0]['to']);
    }

    public function test_a_schedule_skips_a_required_person_but_not_an_optional_one(): void
    {
        $run = fn (bool $required): array => $this->dunning(['params' => [
            ['name' => 'stichtag', 'type' => 'date', 'default' => 'today()'],
            ['name' => 'gebuehr', 'type' => 'number', 'default' => '5'],
            ['name' => 'zustaendig', 'type' => 'person', 'required' => $required],
        ], 'key' => $required ? 'mit_person' : 'ohne_person']);
        $required = $this->define($run(true));

        $skipped = $this->failure(fn () => app(ProcessStartTask::class)->run([ProcessStartTask::PARAMETER => $required->uuid]));
        $this->assertInstanceOf(TaskSkipped::class, $skipped);
        $this->assertSame(__('tasks.results.process_person_param', ['name' => $required->displayName(), 'param' => 'zustaendig']), $skipped->getMessage());

        $optional = $this->define($run(false));
        $this->assertNull($this->failure(fn () => app(ProcessStartTask::class)->run([ProcessStartTask::PARAMETER => $optional->uuid])));
    }

    public function test_param_rows_and_the_summary_carry_the_choice_list(): void
    {
        $params = $this->document()['params'];

        $this->assertSame($params, ParamRows::list(ParamRows::rows($params)));
        $lines = implode(' ', array_column(app(ProcessSummary::class)->lines($this->document()), 'text'));
        $this->assertStringContainsString(__('processes.summary.trigger_record_manual', ['table' => 'Rechnungen']), $lines);
        $this->assertStringContainsString(__('processes.summary.param_options', ['values' => 'hoch, normal']), $lines);
    }

    /**
     * Freigabe einholen: an die gewählte Person, mit Auswahlliste fest und aus dem Auswahlfeld.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function document(array $overrides = []): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'freigabe',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'manual' => true],
            'params' => [
                ['name' => 'pruefer', 'type' => 'person', 'required' => true],
                ['name' => 'prioritaet', 'type' => 'text', 'default' => "'normal'", 'options' => ['hoch', 'normal']],
                ['name' => 'status_neu', 'type' => 'text', 'options_of' => ['table' => 'rechnungen', 'field' => 'status']],
            ],
            'effect' => [
                ['command' => 'record.search', 'table' => 'rechnungen'],
                ['command' => 'record.update', 'table' => 'rechnungen'],
            ],
            'steps' => [
                ['id' => 'freigabe', 'block' => 'human', 'kind' => 'approve', 'to' => ['user' => 'param(pruefer)'], 'as' => 'ok',
                    'title' => '{{nummer}} freigeben für {{param(pruefer)}}'],
                ['id' => 'pruefen', 'block' => 'if', 'condition' => '@ok.approved',
                    'then' => [['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '9']]]],
            ],
            ...$overrides,
        ];
    }

    /** @param  array<string, mixed>  $overrides */
    private function process(array $overrides = []): ProcessDefinition
    {
        $document = $this->document($overrides);
        $definition = ProcessDefinition::query()->create([
            'app_id' => $this->table()->app_id,
            'key' => (string) $document['key'],
            'kind' => 'process',
            'name' => ['de' => 'Freigabe einholen', 'en' => 'Request approval'],
        ]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);
        app(ProcessApproval::class)->approve($version, $this->admin);

        return $definition->refresh();
    }

    /** @param  list<string>  $permissions */
    private function member(array $permissions, ?string $role = null): User
    {
        $role = $role === null ? Role::query()->create(['name' => 'Rolle '.uniqid(), 'guard_name' => 'web', 'app_id' => $this->table()->app_id]) : Role::query()->create(['name' => $role, 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo($permissions);

        return User::factory()->create()->assignRole($role);
    }

    /** Zeilenrecht für alle Rollen der Person auf die Rechnungen. */
    private function restrict(User $person, string $formula): void
    {
        $table = app(CustomTableLookup::class)->byName('rechnungen');

        foreach ($person->roles as $role) {
            RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $table->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile($formula, $table)]);
        }

        app(CustomTableLookup::class)->forget();
    }

    private function failure(callable $run): ?\Throwable
    {
        try {
            $run();
        } catch (\Throwable $e) {
            return $e;
        }

        return null;
    }
}
