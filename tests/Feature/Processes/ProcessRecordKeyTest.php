<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\DynamicData\Formula\FormulaException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Selection\SelectionAnalyzer;
use App\Models\ProcessInstance;
use App\Models\RowRestriction;
use App\Models\User;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessExpressions;
use App\Processes\ProcessPermissions;
use App\Processes\ProcessScope;
use App\Processes\ProcessService;
use App\Processes\ProcessValidator;
use Carbon\CarbonImmutable;
use Tests\Support\CoversReadSite;

/**
 * Der Datensatz selbst in einer Auswahl (B-229, Nachtrag zu ARCHITECTURE Nr. 63): `id = param(x)` bzw. `id <> param(x)`,
 * nur mit einem Parameter „Datensatz“ derselben Tabelle; ein frei geschriebener Schlüssel ist kein gültiges Glied (Nr. 53).
 */
#[CoversReadSite('app/Processes/ProcessService.php')]
class ProcessRecordKeyTest extends ProcessTestCase
{
    public function test_id_equal_to_a_record_parameter_selects_exactly_that_record(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user, $this->cancel(), ['rechnung' => $this->invoices['R-2']]);

        $this->assertSame([$this->invoices['R-2']], $this->hits($instance));

        $this->drive(app(ProcessService::class)->approve($instance, $user));
        $this->assertSame([9, 0, 0], [(int) $this->value('R-2', 'mahnstufe'), (int) $this->value('R-1', 'mahnstufe'), (int) $this->value('R-4', 'mahnstufe')]);
    }

    public function test_id_unequal_selects_all_others_within_the_row_access_of_the_person(): void
    {
        $user = $this->owner();
        $this->restrict($user, "status = 'offen'");

        $instance = $this->propose($user, $this->cancel('id <> param(rechnung)'), ['rechnung' => $this->invoices['R-2']]);

        $this->assertSame([$this->invoices['R-1'], $this->invoices['R-4'], $this->invoices['R-5']], $this->hits($instance), 'R-3 ist bezahlt und für die Person nicht sichtbar.');
    }

    public function test_the_bound_record_must_be_visible_on_proposal_and_on_approval(): void
    {
        $user = $this->owner();
        $this->restrict($user, "status = 'offen'");

        try {
            $this->propose($user, $this->cancel(), ['rechnung' => $this->invoices['R-3']]);
            $this->fail('Ein nicht sichtbarer Datensatz lässt sich nicht binden.');
        } catch (FieldRuleException $e) {
            $this->assertSame('processes.param_invalid', $e->errorCode);
        }

        $instance = $this->propose($user, $this->cancel(), ['rechnung' => $this->invoices['R-1']]);
        $this->restrict($user, "nummer <> 'R-1'");

        $this->expectException(FieldRuleException::class);
        app(ProcessService::class)->approve($instance->refresh(), $user);
    }

    public function test_a_written_key_a_foreign_or_plain_parameter_and_other_operators_are_refused(): void
    {
        $scope = (new ProcessScope)
            ->withParam('rechnung', 'record', $this->invoices['R-1'], 'rechnungen')
            ->withParam('kunde', 'record', 7, 'kunden')
            ->withParam('nummer', 'number', '3');
        $label = $this->table()->label;

        foreach ([
            'id = 5' => __('row_access.errors.record_key', ['table' => $label]),
            "id = '5'" => __('row_access.errors.record_key', ['table' => $label]),
            'id = param(nummer)' => __('row_access.errors.record_key', ['table' => $label]),
            'id < param(rechnung)' => __('row_access.errors.record_key', ['table' => $label]),
            "status = 'offen' or id = 5" => __('row_access.errors.record_key', ['table' => $label]),
            'id = param(kunde)' => __('row_access.errors.record_key_table', ['other' => 'kunden', 'table' => $label]),
        ] as $where => $message) {
            try {
                app(ProcessExpressions::class)->selection($this->table(), $where, $scope, CarbonImmutable::now());
                $this->fail($where.' ist keine gültige Auswahl.');
            } catch (FormulaException $e) {
                $this->assertStringStartsWith(__('data.selection.errors.term', ['term' => $where, 'message' => '']), $e->getMessage(), 'Das Glied steht wie geschrieben, ohne eingesetzten Schlüssel.');
                $this->assertStringEndsWith($message, $e->getMessage());
            }
        }

        // Ohne Lauf (Datenansicht, Befehle) gibt es keinen Parameter, im Zeilenrecht kein id.
        try {
            app(SelectionAnalyzer::class)->analyze($this->table(), 'id = '.$this->invoices['R-1']);
            $this->fail('Ein frei geschriebener Schlüssel ist keine Auswahl.');
        } catch (FormulaException $e) {
            $this->assertStringContainsString(__('row_access.errors.record_key', ['table' => $label]), $e->getMessage());
        }

        $this->expectException(FormulaException::class);
        app(RowFilterAnalyzer::class)->compile('id = 1', $this->table());
    }

    public function test_the_validator_accepts_id_in_select_and_refuses_it_in_update_where(): void
    {
        $codes = fn (array $document): array => array_column(app(ProcessValidator::class)->validate($document, (int) $this->table()->app_id, proposal: true)->errors, 'code');

        $this->assertSame([], $codes($this->cancel()));

        $document = $this->cancel();
        $document['steps'][1]['do'][] = ['id' => 'andere', 'block' => 'command', 'command' => 'record.update_where', 'table' => 'rechnungen',
            'where' => 'id = param(rechnung)', 'values' => ['gemahnt_am' => 'today()']];
        $this->assertContains('processes.record_key_update_where', $codes($document));
    }

    public function test_a_personal_run_saved_from_the_proposal_asks_for_the_record_again(): void
    {
        $user = $this->owner();
        $instance = $this->propose($user, $this->cancel(), ['rechnung' => $this->invoices['R-1']]);
        $definition = app(PersonalProcesses::class)->fromInstance($instance, $user, ['de' => 'Rechnung stornieren'], null, 1, preview: false);
        $definition->update(['is_active' => true]);

        try {
            app(ProcessService::class)->start($definition, [], $user);
            $this->fail('Ohne Datensatz startet der Lauf nicht.');
        } catch (FieldRuleException $e) {
            $this->assertSame('processes.param_required', $e->errorCode);
        }

        $run = $this->start($definition, ['rechnung' => $this->invoices['R-4']], $user);

        $this->assertSame([$this->invoices['R-4']], $this->hits($run));
        $this->assertSame(ProcessInstance::DONE, $run->status);
        $this->assertSame([9, 0], [(int) $this->value('R-4', 'mahnstufe'), (int) $this->value('R-1', 'mahnstufe')]);
    }

    private function owner(): User
    {
        return $this->person([...self::dataRights('view', 'update'), 'assistant.data', ProcessPermissions::OWN], 'Sekretariat');
    }

    private function restrict(User $user, string $filter): void
    {
        RowRestriction::query()->where('role_id', $user->roles()->firstOrFail()->id)->delete();
        RowRestriction::query()->create(['role_id' => $user->roles()->firstOrFail()->id, 'custom_table_id' => $this->table()->id,
            'view_filter' => app(RowFilterAnalyzer::class)->compile($filter, $this->table())]);
    }

    /**
     * Vorschlag „Rechnung stornieren“: genau die gewählte Rechnung, Mahnstufe 9 als Zeichen.
     *
     * @return array<string, mixed>
     */
    private function cancel(string $where = 'id = param(rechnung)'): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'run',
            'name' => ['de' => 'Rechnung stornieren'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'rechnungen', 'as' => 'treffer', 'where' => $where],
                ['id' => 'je', 'block' => 'foreach', 'in' => '@treffer', 'do' => [
                    ['id' => 'setzen', 'block' => 'command', 'command' => 'record.update', 'values' => ['mahnstufe' => '9']],
                ]],
            ],
        ];
    }

    /** @return list<int> Schlüssel der Treffer, aufsteigend */
    private function hits(ProcessInstance $instance): array
    {
        $keys = array_map('intval', array_keys($instance->hitVersions()));
        sort($keys);

        return $keys;
    }

    /** @param  array<string, int|string>  $params */
    private function propose(User $user, array $document, array $params): ProcessInstance
    {
        $this->actingAs($user);

        return app(ProcessService::class)->propose($user, (int) $this->table()->app_id, $document, params: $params);
    }
}
