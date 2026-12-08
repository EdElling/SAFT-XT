<?php

declare(strict_types=1);

namespace Tests\Feature\Processes;

use App\Exceptions\BusinessRuleException;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessStep;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Models\User;
use App\Processes\ProcessExpiry;
use App\Processes\ProcessService;
use App\Processes\ProcessSummary;
use App\Processes\ProcessValidator;
use App\Settings\AppSettings;
use App\Tasks\TaskRunner;
use App\Tasks\Types\ProcessExpireTask;
use App\Tasks\Types\ProcessStartTask;

/**
 * Wartende Vorschau verfällt (B-223, PROCESSES.md §8.4): Wartezeit aus der Definition bzw. den Einstellungen, Abbruch
 * durch die Aufgabenart mit eigenem Code, ohne Cron beim nächsten Start bzw. beim Bestätigen und Fortsetzen,
 * Mitteilungen an die startende Person und auf Wunsch an die Verwaltung, Läufe nach Zeitplan.
 */
class ProcessExpiryTest extends ProcessTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        ScheduledTask::query()->update(['is_active' => false]);
    }

    public function test_the_task_cancels_an_expired_preview_with_its_own_code_and_tells_the_starter(): void
    {
        $definition = $this->define($this->dunning());
        $starter = $this->person([$definition->runPermission()], 'Sekretariat');
        $manager = $this->person([self::manage()], 'Verwaltung');
        $instance = $this->start($definition, user: $starter);

        $this->assertSame(ProcessInstance::WAITING, $instance->status);
        $this->assertEqualsWithDelta(now()->addHours(24)->getTimestamp(), $instance->expires_at?->getTimestamp(), 5);
        $this->assertTrue($definition->openInstance()?->is($instance));

        $this->travel(23)->hours();
        $this->assertSame(0, $this->expireTask()->result['expired'] ?? null);
        $this->assertSame(ProcessInstance::WAITING, $instance->refresh()->status);

        // Abgelaufen sperrt sie nicht mehr, auch bevor die Aufgabe sie abbricht.
        $this->travel(2)->hours();
        $this->assertNull($definition->openInstance());
        $this->assertSame([ProcessInstance::WAITING, ProcessInstance::EXPIRED], [$instance->refresh()->status, $instance->displayStatus()]);

        $run = $this->expireTask();

        $this->assertSame([ScheduledTask::SUCCESS, 1, [$instance->uuid]], [$run->status, $run->result['expired'] ?? null, $run->result['instances'] ?? null]);
        // Das Ergebnis nennt den Lauf und wer ihn gestartet hat.
        $this->assertStringContainsString('„'.$definition->displayName().'“ (gestartet von '.$starter->name, (string) $run->message);
        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $this->assertNotNull($instance->finished_at);
        $step = ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', ProcessExpiry::BLOCK)->sole();
        $this->assertSame([ProcessStep::SKIPPED, ProcessExpiry::PREVIEW_EXPIRED], [$step->status, $step->error_code]);
        $title = __('processes.notifications.expired', ['name' => $definition->displayName()]);
        $this->assertContains($title, $this->titles($starter));
        $this->assertNotContains($title, $this->titles($manager));
        // Der Link „Öffnen“ ist ein Pfad (B-221, Nr. 64), gilt also für die Adresse, unter der SAFT geöffnet ist.
        $this->assertContains('/admin/process-instances/'.$instance->getRouteKey(), $starter->notifications()->get()
            ->flatMap(static fn ($notification): array => array_column($notification->data['actions'], 'url'))->all());
        $this->assertSame([0, 2], [$this->value('R-1', 'mahnstufe'), $this->value('R-2', 'mahnstufe')]);

        // Ein zweiter Lauf der Aufgabe findet nichts mehr; der Lauf startet neu.
        $this->assertSame(0, $this->expireTask()->result['expired'] ?? null);
        $this->assertSame(ProcessInstance::WAITING, $this->start($definition, user: $starter)->status);
    }

    public function test_without_cron_the_next_start_cancels_the_expired_instance_and_confirming_is_refused(): void
    {
        $definition = $this->define($this->dunning(['limits' => ['expire_hours' => 2]]));
        $first = $this->start($definition);

        $this->assertEqualsWithDelta(now()->addHours(2)->getTimestamp(), $first->expires_at?->getTimestamp(), 5);

        try {
            $this->start($definition);
            $this->fail('Der Lauf ist noch offen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.already_running', $e->errorCode);
        }

        $this->travel(3)->hours();

        try {
            $this->confirm($first);
            $this->fail('Eine abgelaufene Vorschau lässt sich nicht bestätigen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.expired', $e->errorCode);
        }

        $this->assertSame(ProcessInstance::CANCELLED, $first->refresh()->status);
        $this->assertSame(0, $this->value('R-1', 'mahnstufe'));

        // Neuer Start nach einer weiteren abgelaufenen Instanz: der Start bricht sie selbst ab.
        $second = $this->start($definition);
        $this->travel(3)->hours();
        $third = $this->start($definition);

        $this->assertSame([ProcessInstance::CANCELLED, ProcessInstance::WAITING], [$second->refresh()->status, $third->status]);
        $this->assertSame(ProcessExpiry::PREVIEW_EXPIRED, ProcessStep::query()->where('process_instance_id', $second->id)->where('block', ProcessExpiry::BLOCK)->value('error_code'));

        // Bestätigt läuft die Instanz ohne Ablauf zu Ende.
        $done = $this->confirm($third);
        $this->assertSame([ProcessInstance::DONE, null], [$done->status, $done->expires_at]);
    }

    public function test_a_waiting_time_of_one_hour_reads_in_the_singular(): void
    {
        $definition = $this->define($this->dunning(['limits' => ['expire_hours' => 1]]));
        $first = $this->start($definition);
        $this->travel(2)->hours();

        try {
            $this->confirm($first);
            $this->fail('Eine abgelaufene Vorschau lässt sich nicht bestätigen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('Der Lauf ist verfallen (Wartezeit 1 Stunde) und wurde abgebrochen. Starten Sie ihn neu.', $e->getMessage());
        }

        $this->assertSame('Verfallen: Die Vorschau wurde nicht innerhalb einer Stunde bestätigt.', $first->refresh()->message);
        $this->assertStringStartsWith('Die Vorschau wurde nicht innerhalb einer Stunde bestätigt;', (string) $this->admin->notifications()->latest()->first()?->data['body']);

        // Ab zwei Stunden die Mehrzahl.
        $second = $this->start($this->define($this->dunning(['key' => 'mahnen_2', 'limits' => ['expire_hours' => 2]])));
        $this->travel(3)->hours();
        $this->expireTask();
        $this->assertSame('Verfallen: Die Vorschau wurde nicht innerhalb von 2 Stunden bestätigt.', $second->refresh()->message);
    }

    public function test_a_paused_instance_expires_and_can_no_longer_be_resumed(): void
    {
        $document = $this->dunning(['limits' => ['expire_hours' => 4]]);
        $document['steps'][2]['on_error'] = 'pause';
        $document['steps'][2]['do'][0]['values']['status'] = "'storniert'";
        $instance = $this->confirm($this->start($this->define($document)));

        $this->assertSame(ProcessInstance::PAUSED, $instance->status);
        $this->assertEqualsWithDelta(now()->addHours(4)->getTimestamp(), $instance->expires_at?->getTimestamp(), 5);

        $this->travel(5)->hours();

        try {
            app(ProcessService::class)->resume($instance, $this->admin);
            $this->fail('Eine abgelaufene angehaltene Instanz lässt sich nicht fortsetzen.');
        } catch (BusinessRuleException $e) {
            $this->assertSame('processes.expired', $e->errorCode);
        }

        $this->assertSame(ProcessInstance::CANCELLED, $instance->refresh()->status);
        $this->assertSame(ProcessExpiry::PAUSED_EXPIRED, ProcessStep::query()->where('process_instance_id', $instance->id)->where('block', ProcessExpiry::BLOCK)->value('error_code'));
    }

    public function test_the_settings_give_the_default_and_can_tell_the_managers_too(): void
    {
        $settings = app(AppSettings::class);
        $settings->process_expire_hours = 6;
        $settings->process_expire_notify_managers = true;
        $settings->save();
        $manager = $this->person([self::manage()], 'Verwaltung');
        $definition = $this->define($this->dunning());
        $instance = $this->start($definition);

        $this->assertEqualsWithDelta(now()->addHours(6)->getTimestamp(), $instance->expires_at?->getTimestamp(), 5);

        $this->travel(7)->hours();
        $this->expireTask();

        $title = __('processes.notifications.expired', ['name' => $definition->displayName()]);
        $this->assertContains($title, $this->titles($this->admin));
        $this->assertContains($title, $this->titles($manager));
    }

    public function test_a_scheduled_run_for_everyone_tells_the_managers_and_the_next_date_starts_again(): void
    {
        $manager = $this->person([self::manage()], 'Verwaltung');
        $definition = $this->define($this->dunning(['schedule' => ['preview' => 'wait']]));
        $task = ScheduledTask::query()->create([
            'type' => ProcessStartTask::KEY,
            'parameters' => [ProcessStartTask::PARAMETER => $definition->uuid],
            'frequency' => 'daily',
            'at_time' => '06:00',
        ]);

        $this->runTask($task);
        $first = $this->drive($this->latest($definition));
        $this->assertSame([ProcessInstance::WAITING, null], [$first->status, $first->user_id]);

        // Nächster Termin nach Ablauf, ohne dass die Aufgabe „abgelaufene Läufe“ lief: Der Start bricht die alte ab.
        $this->travel(25)->hours();
        $run = $this->runTask($task);

        $this->assertSame(ScheduledTask::SUCCESS, $run->status, (string) $run->message);
        $this->assertSame(ProcessInstance::CANCELLED, $first->refresh()->status);
        $this->assertContains(__('processes.notifications.expired', ['name' => $definition->displayName()]), $this->titles($manager));
        $this->assertSame(ProcessInstance::WAITING, $this->drive($this->latest($definition))->status);
    }

    public function test_the_validator_and_the_summary_know_expire_hours(): void
    {
        $paths = fn (array $limits): array => array_column(app(ProcessValidator::class)->validate($this->dunning(['limits' => $limits]), (int) $this->table()->app_id)->errors, 'path');

        $this->assertSame([], $paths(['expire_hours' => 1]));
        $this->assertSame([], $paths(['expire_hours' => 720]));
        $this->assertSame(['limits.expire_hours'], $paths(['expire_hours' => 0]));
        $this->assertSame(['limits.expire_hours'], $paths(['expire_hours' => 721]));
        $this->assertSame(['limits.expire_hours'], $paths(['expire_hours' => '24']));

        $lines = array_column(app(ProcessSummary::class)->lines($this->dunning(['limits' => ['expire_hours' => 48]])), 'text');
        $this->assertContains(__('processes.summary.limit.expire', ['limit' => 48]), $lines);
    }

    private function expireTask(): TaskRun
    {
        $task = ScheduledTask::query()->where('type', ProcessExpireTask::KEY)->where('is_system', true)->sole();

        return $this->runTask($task);
    }

    private function runTask(ScheduledTask $task): TaskRun
    {
        return app(TaskRunner::class)->run($task->refresh(), TaskRun::SCHEDULE);
    }

    private function latest(ProcessDefinition $definition): ProcessInstance
    {
        return $definition->instances()->latest('id')->firstOrFail();
    }

    /** @return list<string> */
    private function titles(User $user): array
    {
        return $user->notifications()->get()->map(static fn ($notification): string => (string) ($notification->data['title'] ?? ''))->all();
    }
}
