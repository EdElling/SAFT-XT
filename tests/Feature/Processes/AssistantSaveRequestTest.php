<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\DataPermissions;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Filament\Resources\ProcessInstances\Actions\SaveForMeAction;
use App\Filament\Resources\ProcessInstances\Pages\ViewProcessInstance;
use App\Models\Activity;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessRequests;
use App\Processes\ProcessService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Livewire;
use Tests\Support\CoversReadSite;

/**
 * B-051 P6a.1b (ARCHITECTURE Nr. 51, 53, 65, 66): Parameter „Datensatz“ im Vorschlag (gebunden beim Vorschlagen, bei der
 * Freigabe erneut geprüft), „für mich speichern“ aus einem Lauf des Assistenten und der Antrag „für alle“.
 */
#[CoversReadSite('app/Processes/ProcessService.php')]
class AssistantSaveRequestTest extends ProcessTestCase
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
            ['name' => 'geprueft', 'label' => 'Geprüft', 'type' => 'integer'],
        ]);
        $writer = app(RecordWriter::class);

        foreach (['Anna' => 2, 'Beat' => 1] as $name => $count) {
            $this->customers[$name] = (int) $writer->create($this->named('kunden'), ['name' => $name])->getKey();

            for ($i = 0; $i < $count; $i++) {
                $writer->create($this->named('lieferungen'), ['kunde' => $this->customers[$name], 'geprueft' => 0]);
            }
        }
    }

    public function test_a_record_parameter_is_bound_on_proposal_and_selects_by_that_record(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user, $this->withRecord(), ['kunde' => $this->customers['Anna']]);

        $this->assertSame(['kunde' => $this->customers['Anna']], (array) $instance->params);
        $this->assertCount(2, $instance->hitVersions());
        $this->assertArrayNotHasKey('default', $instance->document()['params'][0], 'Die Definition enthält keinen Schlüssel.');

        $this->drive(app(ProcessService::class)->approve($instance, $user));
        $this->assertSame(2, DynamicRecord::forTable($this->named('lieferungen'))->newQuery()->withoutRowAccess()->where('geprueft', 1)->count());
    }

    public function test_the_save_dialog_says_that_a_record_parameter_keeps_the_run_off_the_schedule(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user, $this->withRecord(), ['kunde' => $this->customers['Anna']]);

        Livewire::test(ViewProcessInstance::class, ['record' => $instance->uuid])
            ->mountAction(TestAction::make(SaveForMeAction::NAME))
            ->assertMountedActionModalSee('Nach dem Parameter „Datensatz“ (kunde) fragt der Lauf bei jedem Start; nach Zeitplan startet er darum nicht.');
    }

    public function test_a_record_parameter_needs_a_visible_record_on_proposal_and_on_approval(): void
    {
        $user = $this->owner();

        try {
            $this->propose($user, $this->withRecord(), []);
            $this->fail('Ohne gebundenen Datensatz gibt es keinen Vorschlag.');
        } catch (FieldRuleException $e) {
            $this->assertSame('processes.param_required', $e->errorCode);
        }

        $instance = $this->propose($user, $this->withRecord(), ['kunde' => $this->customers['Anna']]);
        RowRestriction::query()->create(['role_id' => $user->roles()->firstOrFail()->id, 'custom_table_id' => $this->named('kunden')->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("name <> 'Anna'", $this->named('kunden'))]);

        $this->expectException(FieldRuleException::class);
        app(ProcessService::class)->approve($instance->refresh(), $user);
    }

    public function test_save_for_me_makes_a_valid_personal_run_with_limit_preview_parameter_and_origin(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user, $this->withRecord(), ['kunde' => $this->customers['Anna']]);

        $definition = app(PersonalProcesses::class)->fromInstance($instance, $user, ['de' => 'Lieferungen prüfen'], ['de' => 'Die Lieferungen eines Kunden prüfen'], 5, preview: true);

        $this->assertSame([$user->id, false, 1, $instance->id], [$definition->owner_id, $definition->is_active, $definition->current_version, $definition->source_instance_id]);
        $this->assertSame('Lieferungen prüfen', $definition->displayName());
        $document = $definition->currentVersion()?->document() ?? [];
        $this->assertSame(['max_records' => 5], $document['limits']);
        $this->assertSame(['auswahl', PersonalProcesses::PREVIEW_ID, 'je'], array_column($document['steps'], 'id'));
        $this->assertSame(['name' => 'kunde', 'type' => 'record', 'table' => 'kunden', 'required' => true], $document['params'][0]);

        $log = Activity::query()->where('subject_type', $definition->getMorphClass())->where('subject_id', $definition->id)->where('event', 'saved_from')->sole();
        $this->assertSame($instance->uuid, $log->properties['saved_from']['instance']);

        $plain = app(PersonalProcesses::class)->fromInstance($instance, $user, ['de' => 'Ohne Vorschau'], null, 5, preview: false);
        $this->assertSame(['auswahl', 'je'], array_column($plain->currentVersion()?->document()['steps'] ?? [], 'id'));
    }

    public function test_only_the_person_with_own_automations_saves_and_never_a_replaced_proposal(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user);
        $save = static fn (ProcessInstance $instance, User $user) => app(PersonalProcesses::class)->fromInstance($instance, $user, ['de' => 'X'], null, 3, true);

        foreach ([$this->person([...self::dataRights('view', 'update'), 'assistant.data', ProcessPermissions::OWN], 'Andere'), $this->person(['assistant.data', ...self::dataRights('view', 'update')], 'Ohne')] as $other) {
            try {
                $save($instance, $other);
                $this->fail('Nur die eigene Instanz.');
            } catch (AuthorizationException) {
            }
        }

        $instance->update(['status' => ProcessInstance::REPLACED]);
        $this->expectException(BusinessRuleException::class);
        $save($instance, $user);
    }

    public function test_a_request_freezes_the_version_and_tells_the_managers_but_not_the_owner(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        [$user, $definition] = $this->saved();

        $definition = app(ProcessRequests::class)->request($definition, $user, 'Bitte für alle');

        $this->assertSame([ProcessDefinition::REQUEST_OPEN, 1, 'Bitte für alle'], [$definition->request_status, $definition->request_version, $definition->request_note]);
        $this->assertSame(1, DatabaseNotification::query()->where('notifiable_id', $manager->id)->count());
        $this->assertSame(0, DatabaseNotification::query()->where('notifiable_id', $user->id)->count());

        $this->expectException(BusinessRuleException::class);
        app(ProcessRequests::class)->request($definition, $user, null);
    }

    public function test_only_the_owner_requests(): void
    {
        [, $definition] = $this->saved();

        $this->expectException(AuthorizationException::class);
        app(ProcessRequests::class)->request($definition, $this->person([self::manage()], 'Verwaltung'), null);
    }

    public function test_accepting_copies_the_requested_version_for_everyone_and_tells_the_owner(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        [$user, $definition] = $this->saved();
        app(ProcessRequests::class)->request($definition, $user, null);
        $requested = $definition->currentVersion()?->document();

        // Ändert die Eigentümerin ihren Lauf danach, gilt der Antrag weiter für die eingereichte Version.
        app(PersonalProcesses::class)->save($definition, [...(array) $requested, 'limits' => ['max_records' => 9]], $user);
        $this->assertSame(2, $definition->refresh()->current_version);

        $copy = app(ProcessRequests::class)->accept($definition, $manager);

        $this->assertSame([null, false, null], [$copy->owner_id, $copy->is_active, $copy->current_version]);
        $this->assertSame((array) $requested['limits'], (array) $copy->latestVersion()?->document()['limits']);
        $this->assertSame([ProcessDefinition::REQUEST_ACCEPTED, $copy->id, $manager->id], [$definition->refresh()->request_status, $definition->request_result_id, $definition->request_decided_by]);
        $this->assertSame(1, DatabaseNotification::query()->where('notifiable_id', $user->id)->count());

        $this->expectException(BusinessRuleException::class);
        app(ProcessRequests::class)->accept($definition, $manager);
    }

    public function test_declining_needs_a_reason_and_only_managers_decide(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        [$user, $definition] = $this->saved();
        app(ProcessRequests::class)->request($definition, $user, null);

        try {
            app(ProcessRequests::class)->decline($definition, $user, 'Selbst');
            $this->fail('Die Eigentümerin entscheidet nicht selbst.');
        } catch (AuthorizationException) {
        }

        try {
            app(ProcessRequests::class)->decline($definition, $manager, '  ');
            $this->fail('Ohne Begründung keine Ablehnung.');
        } catch (FieldRuleException) {
        }

        app(ProcessRequests::class)->decline($definition, $manager, 'Gibt es schon als Mahnlauf.');

        $this->assertSame([ProcessDefinition::REQUEST_DECLINED, 'Gibt es schon als Mahnlauf.'], [$definition->refresh()->request_status, $definition->request_reply]);
        $this->assertStringContainsString('Gibt es schon als Mahnlauf.', (string) json_encode(DatabaseNotification::query()->where('notifiable_id', $user->id)->sole()->data));
        $this->assertSame(1, ProcessDefinition::query()->count(), 'Keine Kopie.');
    }

    public function test_the_owner_withdraws_an_open_request(): void
    {
        [$user, $definition] = $this->saved();
        app(ProcessRequests::class)->request($definition, $user, null);

        $this->assertSame(ProcessDefinition::REQUEST_WITHDRAWN, app(ProcessRequests::class)->withdraw($definition, $user)->request_status);
        $this->assertSame(ProcessDefinition::REQUEST_OPEN, app(ProcessRequests::class)->request($definition, $user, null)->request_status, 'Danach ist ein neuer Antrag möglich.');
    }

    private function owner(): User
    {
        return $this->person([...self::dataRights('view', 'update'), DataPermissions::name('lieferungen', 'view'), DataPermissions::name('lieferungen', 'update'),
            DataPermissions::name('kunden', 'view'), 'assistant.data', ProcessPermissions::OWN], 'Sekretariat');
    }

    /** @return array{User, ProcessDefinition} Person und ihr gespeicherter Lauf aus einem Vorschlag */
    private function saved(): array
    {
        $user = $this->owner();

        return [$user, app(PersonalProcesses::class)->fromInstance($this->propose($user), $user, ['de' => 'Meine Mahnung'], null, 3, true)];
    }

    /**
     * Vorschlag „Mahnen“ wie in AssistantProposalTest, mit $params als Parameter „Datensatz“.
     *
     * @return array<string, mixed>
     */
    private function document(string $where = "status = 'offen' and mahnstufe < 3"): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Mahnen'],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => $where],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => 'mahnstufe + 1']],
                ]],
            ],
        ];
    }

    /** @return array<string, mixed> Vorschlag „Lieferungen des gewählten Kunden prüfen“ mit dem Parameter „Datensatz“ */
    private function withRecord(): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Lieferungen prüfen'],
            'params' => [['name' => 'kunde', 'type' => 'record', 'table' => 'kunden', 'required' => true]],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'lieferungen', 'as' => 'treffer', 'where' => 'kunde = param(kunde) and geprueft = 0'],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['geprueft' => '1']],
                ]],
            ],
        ];
    }

    private function named(string $name): CustomTable
    {
        app(CustomTableLookup::class)->forget();

        return app(CustomTableLookup::class)->byName($name);
    }

    /**
     * @param  array<string, mixed>|null  $document
     * @param  array<string, int|string>  $params
     */
    private function propose(User $user, ?array $document = null, array $params = []): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $document ?? $this->document(), params: $params);
    }
}
