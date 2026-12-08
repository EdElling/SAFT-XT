<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Commands\CommandContext;
use App\Commands\CommandExecutor;
use App\Exceptions\BusinessRuleException;
use App\Models\ProcessInstance;
use App\Plugins\Api\Saft;
use App\Processes\DeclaredEffect;
use App\Processes\ProcessBudget;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * `process.status` und `process.pause` (B-051 P6a.1a, Plugin-API 1.19): Zustand mit Zählungen und Fehlercodes ohne
 * Meldung, Anhalten einer laufenden Instanz; nur für Personen mit dem Recht der ProcessInstancePolicy, eine fremde
 * Instanz ist wie eine unbekannte.
 */
class ProcessInstanceCommandsTest extends ProcessTestCase
{
    public function test_status_counts_hits_and_errors_without_values(): void
    {
        $document = $this->dunning();
        $document['steps'][2]['do'][0]['values']['status'] = "'storniert'";
        $instance = $this->confirm($this->start($this->define($document)));

        $output = Saft::command('process.status', ['instance' => $instance->uuid]);
        ksort($output);

        $this->assertSame([
            'errors' => [['code' => 'commands.invalid_value', 'field' => 'status', 'count' => 2]],
            'failed' => 2,
            'hits' => 2,
            'processed' => 0,
            'skipped' => 0,
            'status' => ProcessInstance::DONE,
            'table' => 'rechnungen',
        ], $output);
    }

    public function test_pause_stops_a_running_instance_and_refuses_others(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));

        try {
            Saft::command('process.pause', ['instance' => $instance->uuid]);
            $this->fail('Eine fertige Instanz läuft nicht');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.not_running', $e->errorCode);
        }

        $instance->update(['status' => ProcessInstance::RUNNING]);
        $this->assertSame(['status' => ProcessInstance::PAUSED], Saft::command('process.pause', ['instance' => $instance->uuid]));
        $this->assertNotNull($instance->refresh()->expires_at);
    }

    public function test_a_foreign_or_unknown_instance_is_the_same_error_and_runs_cannot_call_it(): void
    {
        $instance = $this->confirm($this->start($this->define($this->dunning())));
        $this->actingAs($this->person(self::dataRights('view')));

        foreach ([$instance->uuid, 'gibt-es-nicht'] as $uuid) {
            try {
                Saft::command('process.status', ['instance' => $uuid]);
                $this->fail('Nicht erreichbar');
            } catch (BusinessRuleException $e) {
                $this->assertSame('commands.unknown_instance', $e->errorCode);
            }
        }

        $this->expectException(AuthorizationException::class);
        app(CommandExecutor::class)->run('process.status', ['instance' => $instance->uuid], CommandContext::forDeclaredEffect(
            $this->admin, (int) $instance->app_id, DeclaredEffect::fromArray([['command' => 'process.status', 'table' => null]]), 'process:x', CarbonImmutable::now(), new ProcessBudget,
        ));
    }
}
