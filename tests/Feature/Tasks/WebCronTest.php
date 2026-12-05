<?php

declare(strict_types=1);

namespace Tests\Feature\Tasks;

use App\Http\Controllers\WebCronController;
use App\Models\ScheduledTask;
use App\Models\TaskRun;
use App\Settings\AppSettings;
use App\Tasks\TaskRegistry;
use App\Tasks\TaskResult;
use App\Tasks\TaskRunner;
use App\Tasks\TaskType;
use App\Tasks\WebCronConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Web-Cron (B-117): Adresse mit Token, die fällige Aufgaben und offene Arbeiten ohne Cron-Dienst ausführt. */
class WebCronTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    private const string TOKEN = 'web-cron-test-token-0123456789abcdef';

    private const string SETTINGS_TOKEN = 'web-cron-settings-token-0123456789abcdef';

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

    /** B-218: Das Token der Oberfläche geht vor der .env; ausgeschaltet gilt wieder die .env als Vorgabe. */
    public function test_a_token_from_the_settings_takes_precedence_over_the_env_while_switched_on(): void
    {
        $settings = app(AppSettings::class);
        $settings->web_cron_token = self::SETTINGS_TOKEN;
        $settings->web_cron_enabled = true;
        $settings->save();

        $this->assertSame(WebCronConfig::SOURCE_SETTINGS, app(WebCronConfig::class)->source());
        $this->get('/web-cron?token='.self::TOKEN)->assertForbidden();
        $this->get('/web-cron?token='.self::SETTINGS_TOKEN)->assertOk();

        $settings->web_cron_enabled = false;
        $settings->save();
        $this->travel(2)->minutes();

        $this->assertSame(WebCronConfig::SOURCE_ENV, app(WebCronConfig::class)->source());
        $this->get('/web-cron?token='.self::SETTINGS_TOKEN)->assertForbidden();
        $this->get('/web-cron?token='.self::TOKEN)->assertOk();

        config(['tasks.web_cron.token' => '']);
        $this->assertNull(app(WebCronConfig::class)->source());
        $this->get('/web-cron?token='.self::SETTINGS_TOKEN)->assertNotFound();
    }

    public function test_budget_and_minimum_interval_come_from_the_settings_and_fall_back_to_the_env(): void
    {
        config(['tasks.web_cron.budget' => 25, 'tasks.web_cron.min_interval' => 55]);
        $this->assertSame([25, 55], [app(WebCronConfig::class)->budget(), app(WebCronConfig::class)->minInterval()]);

        $settings = app(AppSettings::class);
        $settings->web_cron_budget = 10;
        $settings->web_cron_min_interval = 300;
        $settings->save();
        $this->assertSame([10, 300], [app(WebCronConfig::class)->budget(), app(WebCronConfig::class)->minInterval()]);

        $this->get('/web-cron?token='.self::TOKEN)->assertOk();
        $this->travel(2)->minutes();
        $this->get('/web-cron?token='.self::TOKEN)->assertStatus(429)->assertHeader('Retry-After', '180');
    }

    public function test_the_result_of_the_last_call_is_kept_for_the_settings_page(): void
    {
        $this->assertNull(WebCronConfig::lastResult());
        $this->dueTask();

        $this->get('/web-cron?token='.self::TOKEN)->assertOk();

        $result = WebCronConfig::lastResult();
        $this->assertNotNull($result);
        $this->assertSame([1, 0, 0], [$result['tasks'], $result['failed'], $result['work']]);

        // Ein neuer Aufruf verwirft das alte Ergebnis sofort: Bricht er ab, bleibt keines stehen.
        app(WebCronConfig::class)->rememberCall();
        $this->assertNull(WebCronConfig::lastResult());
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
