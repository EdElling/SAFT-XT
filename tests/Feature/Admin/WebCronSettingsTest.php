<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Filament\Pages\AppSettingsPage;
use App\Filament\Resources\ScheduledTasks\Pages\ListScheduledTasks;
use App\Models\User;
use App\Settings\AppSettings;
use App\Tasks\WebCronConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Web-Cron in den globalen Einstellungen (B-218): Token erzeugen, erneuern und löschen, einmal sichtbar, verschlüsselt. */
class WebCronSettingsTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->seedAdminStructure();
        config(['tasks.web_cron.token' => '']);
    }

    public function test_generating_a_token_stores_it_encrypted_switches_on_and_shows_it_once(): void
    {
        $this->actingAs($this->superAdmin());

        $page = Livewire::test(AppSettingsPage::class)
            ->assertSee(__('settings.web_cron.status.none'))
            ->assertSee(__('settings.web_cron.last_call.never'))
            ->call('generateWebCronToken')
            ->assertNotified(__('settings.web_cron.generated'));

        $token = (string) app(AppSettings::class)->web_cron_token;
        $this->assertSame(48, strlen($token));
        $this->assertTrue(app(AppSettings::class)->web_cron_enabled);
        $page->assertSet('webCronTokenOnce', $token)->assertSee($token)->assertSee(__('settings.web_cron.status.settings'));

        $stored = (string) DB::table('settings')->where('group', 'app')->where('name', 'web_cron_token')->value('payload');
        $this->assertStringNotContainsString($token, $stored, 'Verschlüsselt gespeichert.');
        $this->assertStringNotContainsString($token, json_encode(Activity::query()->get()->toArray()), 'Im Protokoll maskiert.');
        $this->assertTrue(Activity::query()->where('log_name', 'settings.app')->exists());

        $this->get('/web-cron?token='.$token)->assertOk();

        // Nach dem Neuladen nie wieder sichtbar; Speichern des Formulars behält das Token.
        Livewire::test(AppSettingsPage::class)
            ->assertSet('webCronTokenOnce', null)
            ->assertDontSee($token)
            ->fillForm(['web_cron_budget' => 12, 'web_cron_min_interval' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$token, 12, null], [app(AppSettings::class)->web_cron_token, app(AppSettings::class)->web_cron_budget, app(AppSettings::class)->web_cron_min_interval]);
    }

    public function test_renewing_invalidates_the_old_token_and_removing_switches_off(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(AppSettingsPage::class)->call('generateWebCronToken');
        $old = (string) app(AppSettings::class)->web_cron_token;

        $page = Livewire::test(AppSettingsPage::class)->call('generateWebCronToken');
        $new = (string) app(AppSettings::class)->web_cron_token;

        $this->assertNotSame($old, $new);
        $this->get('/web-cron?token='.$old)->assertForbidden();

        $page->call('removeWebCronToken')->assertNotified(__('settings.web_cron.removed'))->assertSet('webCronTokenOnce', null);
        $this->assertNull(app(AppSettings::class)->web_cron_token);
        $this->assertFalse(app(AppSettings::class)->web_cron_enabled);
        $this->get('/web-cron?token='.$new)->assertNotFound();
    }

    public function test_switched_off_the_page_names_a_token_in_the_env_that_stays_valid(): void
    {
        $this->actingAs($this->superAdmin());
        config(['tasks.web_cron.token' => str_repeat('e', 40)]);

        Livewire::test(AppSettingsPage::class)
            ->assertSee(__('settings.web_cron.status.env'))
            ->assertSee(__('settings.web_cron.enabled_help_env'));
    }

    public function test_without_the_right_to_update_no_token_can_be_generated_or_removed(): void
    {
        $viewer = User::factory()->create();
        $viewer->givePermissionTo('settings.app.view');
        $this->actingAs($viewer);

        Livewire::test(AppSettingsPage::class)->call('generateWebCronToken')->assertForbidden();
        Livewire::test(AppSettingsPage::class)->call('removeWebCronToken')->assertForbidden();
        $this->assertNull(app(AppSettings::class)->web_cron_token);
    }

    public function test_the_last_call_and_its_result_are_shown_on_the_settings_page_and_the_task_list(): void
    {
        $this->actingAs($this->superAdmin());
        $this->travelTo(now()->setTimezone('Europe/Zurich')->setDate(2026, 12, 5)->setTime(5, 0));
        $config = app(WebCronConfig::class);
        $config->rememberCall();

        Livewire::test(AppSettingsPage::class)->assertSee(__('settings.web_cron.last_call.open', ['time' => '05.12.2026 05:00']));

        $config->rememberResult(['tasks' => 2, 'failed' => 1, 'work' => 3, 'seconds' => 4.5]);

        Livewire::test(AppSettingsPage::class)->assertSee('Zuletzt aufgerufen: 05.12.2026 05:00 · Aufgaben: 2, davon fehlgeschlagen: 1 · Arbeiten: 3 · Dauer: 4,5 s');
        Livewire::test(ListScheduledTasks::class)->assertSee('Web-Cron zuletzt aufgerufen: 05.12.2026 05:00');
    }
}
