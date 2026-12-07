<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Filament\Resources\ProcessDefinitions\Actions\StartProcessAction;
use App\Filament\Resources\ProcessDefinitions\Pages\ListProcessDefinitions;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\ProcessValidator;
use App\Tasks\TaskSkipped;
use App\Tasks\Types\ProcessStartTask;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use ReflectionMethod;
use Tests\Support\CoversReadSite;

/**
 * Parameter „Datensatz“ (B-142 P1b.2, PROCESSES.md §6.3): ein Datensatz einer Tabelle der App, gewählt im Startdialog
 * aus den Datensätzen, die die startende Person sieht; ohne Vorgabe, darum nach Zeitplan übersprungen.
 */
#[CoversReadSite('app/Filament/Resources/ProcessDefinitions/Actions/StartProcessAction.php')]
#[CoversReadSite('app/Processes/ProcessService.php')]
class ProcessRecordParamTest extends ProcessTestCase
{
    public function test_the_validator_wants_a_table_of_the_app_no_default_and_known_display_fields(): void
    {
        $codes = fn (array $param): array => array_column(app(ProcessValidator::class)->validate($this->withRecordParam($param), (int) $this->table()->app_id)->errors, 'code');

        $this->assertSame([], $codes([]));
        $this->assertContains('processes.unknown_table', $codes(['table' => 'gibt_es_nicht']));
        $this->assertContains('processes.param_record_default', $codes(['default' => '1']));
        $this->assertContains('processes.unknown_field', $codes(['display' => ['preis']]));
    }

    public function test_the_start_dialog_offers_and_accepts_only_records_the_person_sees(): void
    {
        $definition = $this->define($this->withRecordParam());
        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $this->table()->app_id]);
        $role->givePermissionTo([$definition->runPermission(), ...self::dataRights('view')]);
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile("status = 'offen'", $this->table())]);
        $person = User::factory()->create()->assignRole($role);
        $this->actingAs($person);

        $select = (new ReflectionMethod(StartProcessAction::class, 'recordSelect'))->invoke(null, $this->withRecordParam()['params'][2]);
        $this->assertInstanceOf(Select::class, $select);
        $this->assertSame(['R-1', 'R-2', 'R-4', 'R-5'], array_values($select->getOptions()), 'R-3 ist bezahlt und für die Person nicht sichtbar.');

        $start = fn (int $id) => Livewire::test(ListProcessDefinitions::class)
            ->callAction(TestAction::make('start')->table($definition), ['stichtag' => '2026-12-06', 'gebuehr' => '7', 'rechnung' => $id]);

        $start($this->invoices['R-3']);
        $this->assertSame(0, ProcessInstance::query()->count(), 'Ein nicht sichtbarer Datensatz ist kein gültiger Wert.');

        $start($this->invoices['R-1'])->assertHasNoActionErrors();
        $this->assertSame($this->invoices['R-1'], (int) ProcessInstance::query()->sole()->params['rechnung']);
    }

    public function test_a_scheduled_start_is_skipped(): void
    {
        $definition = $this->define($this->withRecordParam());

        $this->expectException(TaskSkipped::class);
        $this->expectExceptionMessage(__('tasks.results.process_record_param', ['name' => $definition->displayName(), 'param' => 'rechnung']));

        app(ProcessStartTask::class)->run([ProcessStartTask::PARAMETER => $definition->uuid]);
    }

    /**
     * Mahnlauf mit einem dritten Parameter „rechnung“ (Datensatz der Rechnungen).
     *
     * @param  array<string, mixed>  $param
     * @return array<string, mixed>
     */
    private function withRecordParam(array $param = []): array
    {
        $document = $this->dunning();
        $document['params'][] = ['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'display' => ['nummer'], ...$param];

        return $document;
    }
}
