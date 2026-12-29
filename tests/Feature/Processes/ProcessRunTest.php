<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\FieldRuleException;
use App\DynamicData\RowAccess\RowFilterAnalyzer;
use App\DynamicData\Write\RecordWriter;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\DynamicRecord;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\Role;
use App\Models\RowRestriction;
use App\Processes\ProcessApproval;
use App\Processes\ProcessRunner;
use App\Processes\ProcessService;
use App\Work\WorkStep;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\CoversReadSite;

/**
 * Ein Lauf von Anfang bis Ende (B-142 P1a.2, ARCHITECTURE Nr. 48–50, PROCESSES.md §7, §8): Auswahl mit Parametern,
 * Vorschau mit Abwahl, je Treffer eine Transaktion mit Herkunft „process“ und Kennung, Mitteilung nach dem Commit,
 * Protokoll ohne Werte, Idempotenz, Grenzen, optimistische Sperre, Freigabe bei jedem Start.
 */
#[CoversReadSite('app/Processes/ProcessRunner.php')]
#[CoversReadSite('app/Processes/ProcessService.php')]
class ProcessRunTest extends ProcessTestCase
{
    public function test_dunning_run_selects_waits_for_the_preview_and_processes_each_hit(): void
    {
        $instance = $this->start($this->define($this->dunning()));

        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertSame([(string) $this->invoices['R-1'], (string) $this->invoices['R-2']], array_map('strval', array_keys($instance->hitVersions())));
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));

        $instance = $this->confirm($instance);

        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertSame([1, '2026-12-06', '5.00'], [$this->value('R-1', 'mahnstufe'), $this->value('R-1', 'gemahnt_am')?->format('Y-m-d'), (string) $this->value('R-1', 'gebuehr')]);
        $this->assertSame(3, $this->value('R-2', 'mahnstufe'));
        $this->assertSame(0, $this->value('R-4', 'mahnstufe'));
        // JSON-Spalte: MySQL ordnet die Schlüssel um, darum sortiert vergleichen.
        $counters = array_intersect_key($instance->counter(), array_flip(['processed', 'records', 'notifications']));
        ksort($counters);
        $this->assertSame(['notifications' => 1, 'processed' => 2, 'records' => 2], $counters);

        $notifications = $this->admin->notifications()->get();
        $this->assertCount(1, $notifications->filter(fn ($n): bool => ($n->data['title'] ?? '') === 'Rechnung R-2: dritte Mahnung'));

        $logged = Activity::query()->where('subject_id', $this->invoices['R-1'])->where('event', 'updated')->latest('id')->first();
        $this->assertSame(['process', $instance->run()], [$logged?->properties['via'] ?? null, $logged?->properties['run'] ?? null]);
    }

    public function test_the_protocol_holds_codes_and_keys_but_no_record_values(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));

        $steps = ProcessStep::query()->where('process_instance_id', $instance->id)->get();
        $this->assertSame(['auswahl', 'je_rechnung', 'mahnen', 'melden'], $steps->pluck('block')->unique()->sort()->values()->all());
        $this->assertStringNotContainsString('R-1', $steps->toJson());
        $output = (array) $steps->firstWhere('block', 'auswahl')->output;
        ksort($output);
        $this->assertSame(['count' => 2, 'hidden' => 0], $output);
    }

    /** B-305: Zählungen nur, wenn es Treffer gab. */
    public function test_the_final_message_counts_only_when_there_were_hits(): void
    {
        $this->assertSame('Fertig: 2 verarbeitet, 0 mit Fehler, 0 abgewählt.', $this->confirm($this->start($this->define($this->dunning())))->message);

        $steps = $this->dunning()['steps'];
        unset($steps[1]);
        $none = $this->start($this->define($this->dunning(['key' => 'ohne_vorschau', 'steps' => array_values($steps)])), ['stichtag' => '2000-01-01']);
        $this->assertSame([ProcessInstance::DONE, 'Fertig: Die Auswahl ergab keine Treffer.'], [$none->status, $none->message]);

        $plain = $this->start($this->define($this->dunning(['key' => 'nur_melden', 'params' => [], 'effect' => [['command' => 'notify']], 'steps' => [
            ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => 'Hallo'],
        ]])), []);
        $this->assertSame([ProcessInstance::DONE, 'Fertig.'], [$plain->status, $plain->message]);
    }

    public function test_deselected_hits_are_skipped(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())), [$this->invoices['R-1']]);

        $this->assertSame([0, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertSame([1, 1], [$instance->counter()['processed'], $instance->counter()['skipped']]);
    }

    public function test_a_hit_changed_after_the_preview_fails_and_the_others_continue(): void
    {
        $instance = $this->start($this->define($this->dunning()));
        $record = DynamicRecord::forTable($this->table())->newQuery()->find($this->invoices['R-1']);
        app(RecordWriter::class)->update($record, ['gebuehr' => '1']);

        $instance = $this->confirm($instance);

        $this->assertSame(ProcessInstance::DONE, $instance->status);
        $this->assertSame([0, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $failed = ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)->sole();
        $this->assertSame([(string) $this->invoices['R-1'], 'processes.hit_changed'], [$failed->hit, $failed->error_code]);
    }

    public function test_a_failing_rule_rolls_back_the_hit_and_records_code_and_field(): void
    {
        $document = $this->dunning();
        $document['steps'][2]['on_error'] = 'pause';
        $document['steps'][2]['do'][0]['values']['status'] = "'storniert'";
        $instance = $this->confirm($this->start($this->define($document)));

        $this->assertSame(ProcessInstance::PAUSED, $instance->status);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));
        $failed = ProcessStep::query()->where('process_instance_id', $instance->id)->where('status', ProcessStep::FAILED)->sole();
        $this->assertSame(['commands.invalid_value', 'status'], [$failed->error_code, $failed->error_field]);
    }

    public function test_the_record_limit_pauses_and_a_repeated_piece_skips_finished_hits(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning(['limits' => ['max_records' => 1]]))));

        $this->assertSame(ProcessInstance::PAUSED, $instance->status);
        $this->assertSame([1, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        // Wiederholung des Stücks ab Anfang des foreach: der fertige Treffer bleibt, wie er ist (Journal).
        $instance->update(['status' => ProcessInstance::RUNNING, 'limits' => [], 'position' => ['index' => 2, 'hit' => 0]]);
        app(ProcessRunner::class)->advance($instance, new WorkStep(['instance' => $instance->id], [], microtime(true) + 30, 'work/test'));

        $this->assertSame([1, 3], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
    }

    public function test_a_definition_runs_at_most_once_at_a_time(): void
    {
        $definition = $this->define($this->dunning());
        $this->start($definition);

        try {
            app(ProcessService::class)->start($definition, [], $this->admin);
            $this->fail('Zweiter Start, während der erste wartet');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.already_running', $e->errorCode);
        }
    }

    public function test_a_person_with_the_run_right_starts_and_sees_only_visible_hits_in_the_preview(): void
    {
        $definition = $this->define($this->dunning());
        $user = $this->person([$definition->runPermission(), ...self::dataRights('view')]);
        $role = Role::query()->where('name', 'Buchhaltung')->sole();
        RowRestriction::query()->create(['role_id' => $role->id, 'custom_table_id' => $this->table()->id, 'view_filter' => app(RowFilterAnalyzer::class)->compile('mahnstufe = 2', $this->table())]);

        $instance = $this->start($definition, ['stichtag' => '2026-12-06'], $user);

        $this->assertSame(1, $instance->hidden_hits);

        // R-1 sieht sie nicht: abwählen geht nicht, der Lauf ändert R-1 trotzdem (deklarierte Wirkung, Nr. 49).
        $instance = $this->confirm($instance, [$this->invoices['R-1'], $this->invoices['R-2']], $user);

        $this->assertSame([(string) $this->invoices['R-2']], $instance->deselectedIds());
        $this->assertSame([1, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);
    }

    public function test_a_person_without_rights_cannot_start(): void
    {
        $definition = $this->define($this->dunning());
        $user = $this->person(self::dataRights('view', 'update'));

        $this->expectException(AuthorizationException::class);
        app(ProcessService::class)->start($definition, [], $user);
    }

    public function test_an_approval_that_lost_its_rights_deactivates_the_definition_and_tells_the_managers(): void
    {
        $approver = $this->person([self::manage(), ...self::dataRights('view', 'update')]);
        $definition = $this->define($this->dunning(), approve: false);
        app(ProcessApproval::class)->approve($definition->latestVersion(), $approver);
        $this->assertTrue($definition->refresh()->is_active);

        Role::query()->where('name', 'Buchhaltung')->sole()->revokePermissionTo(self::dataRights('update'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        try {
            app(ProcessService::class)->start($definition, [], $this->admin);
            $this->fail('Start trotz ungültiger Freigabe');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.approval_invalid', $e->errorCode);
        }

        $this->assertFalse($definition->refresh()->is_active);
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_approving_needs_every_right_of_the_declared_effect(): void
    {
        $approver = $this->person([self::manage(), ...self::dataRights('view')]);
        $definition = $this->define($this->dunning(), approve: false);

        try {
            app(ProcessApproval::class)->approve($definition->latestVersion(), $approver);
            $this->fail('Freigabe ohne Recht „ändern“');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.approver_rights', $e->errorCode);
        }

        $this->assertFalse($definition->refresh()->is_active);
    }

    public function test_parameters_take_their_defaults_and_are_checked(): void
    {
        $service = app(ProcessService::class);
        $specs = $this->dunning()['params'];
        $moment = CarbonImmutable::parse('2026-12-06 10:00');

        $this->assertSame(['stichtag' => '2026-12-06', 'gebuehr' => '5'], $service->params($specs, [], $moment));
        $this->assertSame(['stichtag' => '2026-11-30', 'gebuehr' => '7.5'], $service->params($specs, ['stichtag' => '2026-11-30', 'gebuehr' => '7.5'], $moment));

        $this->expectException(FieldRuleException::class);
        $service->params($specs, ['stichtag' => '30.11.2026'], $moment);
    }
}
