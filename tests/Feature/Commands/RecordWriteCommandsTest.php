<?php

declare(strict_types=1);

namespace Tests\Feature\Commands;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Commands\FieldRuleException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\DynamicRecord;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Plugins\Api\Saft;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessBudget;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Feature\Processes\ProcessTestCase;
use Tests\Support\CoversReadSite;

/**
 * Schreibende Befehle record.create/update/delete/restore und notify (B-142 P1a.2, ARCHITECTURE Nr. 47, 49): Rechte der
 * Person bzw. deklarierte Wirkung, Prüfregeln der Zieltabelle, Probelauf über Saft::command() und Grenzen.
 */
#[CoversReadSite('app/Commands/Records/RecordWriteCommand.php')]
class RecordWriteCommandsTest extends ProcessTestCase
{
    /** @param  array<string, mixed>  $input */
    private function execute(string $key, array $input, ?CommandContext $context = null): array
    {
        return app(CommandExecutor::class)->run($key, ['table' => 'rechnungen', ...$input], $context)->output;
    }

    private function declared(array $entries, ?ProcessBudget $budget = null, ?int $appId = null): CommandContext
    {
        return new CommandContext(null, $appId ?? $this->table()->app_id, CommandContext::ORIGIN_PROCESS, CarbonImmutable::now(), DeclaredEffect::fromArray($entries), 'process:test', false, $budget ?? new ProcessBudget);
    }

    public function test_create_update_delete_and_restore_write_through_the_writer(): void
    {
        $id = $this->execute('record.create', ['values' => ['nummer' => 'R-9', 'status' => 'offen']])['id'];
        $this->assertSame(['changed' => true], array_intersect_key($this->execute('record.update', ['id' => $id, 'values' => ['mahnstufe' => 1]]), ['changed' => 1]));
        $this->assertFalse($this->execute('record.update', ['id' => $id, 'values' => ['mahnstufe' => 1]])['changed']);

        $this->execute('record.delete', ['id' => $id]);
        $this->assertNull(DynamicRecord::forTable($this->table())->newQuery()->find($id));

        $this->assertTrue($this->execute('record.restore', ['id' => $id])['changed']);
        $this->assertSame(1, DynamicRecord::forTable($this->table())->newQuery()->find($id)?->getAttribute('mahnstufe'));
    }

    public function test_the_person_needs_the_table_right_and_sees_only_her_records(): void
    {
        $user = $this->person(self::dataRights('view', 'update'));
        RowRestriction::query()->create(['role_id' => Role::query()->where('name', 'Buchhaltung')->sole()->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe = 2', $this->table())]);
        $this->actingAs($user);

        $this->assertTrue($this->execute('record.update', ['id' => $this->invoices['R-2'], 'values' => ['gebuehr' => '3']])['changed']);

        try {
            $this->execute('record.update', ['id' => $this->invoices['R-1'], 'values' => ['gebuehr' => '3']]);
            $this->fail('Nicht sichtbarer Datensatz geändert');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.record_not_found', $e->errorCode);
        }

        $this->expectException(AuthorizationException::class);
        $this->execute('record.create', ['values' => ['nummer' => 'R-9']]);
    }

    public function test_update_where_changes_the_records_of_the_condition_the_person_sees_within_the_upper_limit(): void
    {
        $user = $this->person(self::dataRights('view', 'update'));
        RowRestriction::query()->create(['role_id' => Role::query()->where('name', 'Buchhaltung')->sole()->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe >= 2', $this->table())]);
        $this->actingAs($user);

        // Offen sind R-1, R-2, R-4 und R-5; die Person sieht davon R-2 und R-5.
        $output = $this->execute('record.update_where', ['where' => "status = 'offen'", 'values' => ['gebuehr' => '7']]);

        $this->assertSame([2, 2], [$output['count'], $output['changed']]);
        $this->assertEqualsCanonicalizing([$this->invoices['R-2'], $this->invoices['R-5']], $output['records']);
        $this->assertSame(['0.00', '7.00'], [(string) $this->value('R-1', 'gebuehr'), (string) $this->value('R-2', 'gebuehr')]);

        // Über der Obergrenze schreibt der Befehl nichts.
        config(['commands.set_max' => 1]);

        try {
            $this->execute('record.update_where', ['where' => "status = 'offen'", 'values' => ['gebuehr' => '9']]);
            $this->fail('Obergrenze nicht beachtet');
        } catch (BusinessRuleException $e) {
            $this->assertSame('commands.set_too_many', $e->errorCode);
        }

        $this->assertSame('7.00', (string) $this->value('R-2', 'gebuehr'));
    }

    public function test_update_where_with_the_declared_effect_needs_update_and_search(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->execute('record.update_where', ['where' => "status = 'offen'", 'values' => ['gebuehr' => '7']], $this->declared([['command' => 'record.update', 'table' => 'rechnungen']]));
    }

    public function test_rules_of_the_target_table_apply_with_code_and_field(): void
    {
        try {
            $this->execute('record.update', ['id' => $this->invoices['R-1'], 'values' => ['status' => 'storniert']]);
            $this->fail('Ungültiger Auswahlwert gespeichert');
        } catch (FieldRuleException $e) {
            $this->assertSame(['commands.invalid_value', 'status'], [$e->errorCode, $e->field]);
        }

        try {
            $this->execute('record.update', ['id' => $this->invoices['R-1'], 'values' => ['unbekannt' => 1]]);
            $this->fail('Unbekanntes Feld gespeichert');
        } catch (FieldRuleException $e) {
            $this->assertSame(['commands.field_not_writable', 'unbekannt'], [$e->errorCode, $e->field]);
        }
    }

    public function test_the_declared_effect_replaces_the_rights_of_the_person_but_not_the_app_boundary(): void
    {
        // Person ohne jedes Recht: die Deklaration entscheidet, Zeilenrechte gelten nicht (Nr. 49).
        $this->actingAs($this->person([]));
        $context = $this->declared([['command' => 'record.update', 'table' => 'rechnungen']]);

        $this->assertTrue($this->execute('record.update', ['id' => $this->invoices['R-1'], 'values' => ['mahnstufe' => 2]], $context)['changed']);
        $logged = Activity::query()->where('subject_id', $this->invoices['R-1'])->latest('id')->first();
        $this->assertSame(['process', 'process:test'], [$logged?->properties['via'] ?? null, $logged?->properties['run'] ?? null]);

        foreach ([['record.delete', $context], ['record.update', $this->declared([['command' => 'record.update', 'table' => 'rechnungen']], appId: 999999)]] as [$key, $other]) {
            try {
                $this->execute($key, ['id' => $this->invoices['R-1'], ...($key === 'record.update' ? ['values' => ['mahnstufe' => 3]] : [])], $other);
                $this->fail("{$key} ausserhalb der Deklaration");
            } catch (AuthorizationException) {
                // erwartet
            }
        }
    }

    public function test_the_budget_stops_at_its_limit(): void
    {
        $context = $this->declared([['command' => 'record.update', 'table' => 'rechnungen']], new ProcessBudget([ProcessBudget::RECORDS => 1]));
        $this->execute('record.update', ['id' => $this->invoices['R-1'], 'values' => ['mahnstufe' => 2]], $context);

        $this->expectExceptionMessage('höchstens 1');
        $this->execute('record.update', ['id' => $this->invoices['R-2'], 'values' => ['mahnstufe' => 3]], $context);
    }

    public function test_saft_command_trial_writes_nothing_and_sends_nothing(): void
    {
        $output = Saft::command('record.update', ['table' => 'rechnungen', 'id' => $this->invoices['R-1'], 'values' => ['mahnstufe' => 2]], trial: true);

        $this->assertTrue($output['changed']);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));

        $this->assertSame(['recipients' => 1, 'sent' => false], Saft::command('notify', ['to' => ['starter' => true], 'title' => 'Probe'], trial: true));
        $this->assertSame(0, $this->admin->notifications()->count());

        $this->assertSame(['recipients' => 1, 'sent' => true], Saft::command('notify', ['to' => ['starter' => true], 'title' => ['de' => 'Echt', 'en' => 'Real']]));
        $this->assertSame('Echt', $this->admin->notifications()->sole()->data['title']);
    }
}
