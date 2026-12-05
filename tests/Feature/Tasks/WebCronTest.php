<?php

declare(strict_types=1);

namespace Tests\Feature\Tasks;

use App\Http\Controllers\WebCronController;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Tasks\TaskRegistry;
use App\Tasks\TaskResult;
use App\Tasks\TaskRunner;
use App\Tasks\TaskType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Web-Cron (B-117): Adresse mit Token, die fällige Aufgaben und offene Arbeiten ohne Cron-Dienst ausführt. */
class WebCronTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private const string TOKEN = 'web-cron-test-token-0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->seedAdminStructure();
        config(['tasks.types' => [...config('tasks.types'), WebCronFakeTask::class], 'tasks.web_cron.token' => self::TOKEN]);
        app()->forgetInstance(TaskRegistry::class);
        $this->travelTo(now()->setTimezone('Europe/Zurich')->setDate(2026, 12, 5)->setTime(5, 0));
        ScheduledTask::query()->update(['is_active' => false]);
    }

    private function dueTask(): ScheduledTask
    {
        $task = ScheduledTask::create(['type' => 'web_cron_fake', 'frequency' => 'daily', 'at_time' => '06:00']);
        $task->forceFill(['next_run_at' => now()->subMinute()])->saveQuietly();

        return $task;
    }

    public function test_the_address_does_not_exist_without_a_token_of_sufficient_length(): void
    {
        config(['tasks.web_cron.token' => '']);
        $this->get('/web-cron')->assertNotFound();

        config(['tasks.web_cron.token' => 'zu-kurz']);
        $this->get('/web-cron?token=zu-kurz')->assertNotFound();
    }

    public function test_a_missing_or_wrong_token_is_refused_and_runs_nothing(): void
    {
        $task = $this->dueTask();

        $this->get('/web-cron')->assertForbidden();
        $this->get('/web-cron?token='.self::TOKEN.'x')->assertForbidden();
        $this->withToken('falsch')->post('/web-cron')->assertForbidden();

        $this->assertSame(0, $task->runs()->count());
        $this->assertNull(WebCronController::lastCall());
    }

    public function test_a_call_with_the_token_runs_due_tasks_and_counts_as_the_scheduler(): void
    {
        $task = $this->dueTask();
        $this->assertFalse(app(TaskRunner::class)->schedulerAlive());

        $this->get('/web-cron?token='.self::TOKEN)
            ->assertOk()
            ->assertExactJson(['tasks' => 1, 'failed' => 0, 'work' => 0])
            ->assertCookieMissing((string) config('session.cookie'));

        $this->assertSame(ScheduledTask::SUCCESS, $task->refresh()->last_status);
        $this->assertSame(TaskRun::SCHEDULE, $task->runs()->sole()->trigger);
        $this->assertTrue($task->next_run_at->isFuture());
        $this->assertTrue(app(TaskRunner::class)->schedulerAlive());
        $this->assertNotNull(WebCronController::lastCall());
        $this->artisan('tasks:list')->expectsOutputToContain('Web-Cron zuletzt aufgerufen: 05.12.2026 05:00');
    }

    public function test_the_token_is_accepted_as_bearer_header_with_post(): void
    {
        $this->dueTask();

        $this->withToken(self::TOKEN)->post('/web-cron')->assertOk()->assertJsonPath('tasks', 1);
    }

    public function test_a_call_before_the_minimum_interval_is_refused(): void
    {
        $this->get('/web-cron?token='.self::TOKEN)->assertOk();
        $task = $this->dueTask();

        $this->travel(20)->seconds();
        $this->get('/web-cron?token='.self::TOKEN)->assertStatus(429)->assertHeader('Retry-After', '35');
        $this->assertSame(0, $task->runs()->count());

        $this->travel(40)->seconds();
        $this->get('/web-cron?token='.self::TOKEN)->assertOk()->assertJsonPath('tasks', 1);
    }

    public function test_after_the_deadline_no_further_task_starts_and_the_rest_stays_due(): void
    {
        $first = $this->dueTask();
        $second = $this->dueTask();

        $this->assertSame([], app(TaskRunner::class)->runDue(microtime(true) - 1));
        $this->assertTrue($first->refresh()->next_run_at->isPast());

        $this->assertCount(2, app(TaskRunner::class)->runDue(microtime(true) + 30));
        $this->assertTrue($second->refresh()->next_run_at->isFuture());
    }
}

final class WebCronFakeTask implements TaskType
{
    public function key(): string
    {
        return 'web_cron_fake';
    }

    public function label(): string
    {
        return 'Test';
    }

    public function creatable(): bool
    {
        return true;
    }

    public function parameterFields(): array
    {
        return [];
    }

    public function describe(array $parameters): string
    {
        return 'Testaufgabe';
    }

    public function run(array $parameters): TaskResult
    {
        return new TaskResult('Fertig');
    }
}
