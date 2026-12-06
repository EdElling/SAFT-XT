<?php

declare(strict_types=1);

namespace Tests\Browser;

use App\Models\App;
use App\Models\Role;
use App\Models\User;
use App\Settings\AppSettings;
use Laravel\Dusk\Browser;
use Spatie\Permission\PermissionRegistrar;
use Tests\DuskTestCase;

/** Fenster hinter „?“ mit den Reitern Hilfe und Assistent · Daten (B-051 A1a, Bereich KIA). */
class AssistantTest extends DuskTestCase
{
    private const string WITH_DATA = 'daten@example.com';

    private const string HELP_ONLY = 'hilfe@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        // Eingerichtet heisst nur „Anbieter gewählt“; ohne Frage geht keine Anfrage hinaus.
        $settings = app(AppSettings::class);
        $settings->ai_provider = 'anthropic';
        $settings->ai_assistant_enabled = true;
        $settings->ai_help_enabled = true;
        $settings->save();

        $app = App::query()->firstOrFail();
        $profile = Role::create(['name' => 'hilfe', 'guard_name' => 'web', 'app_id' => null]);
        $profile->givePermissionTo('help.assistant');
        $dataRole = Role::create(['name' => 'assistent-daten', 'guard_name' => 'web', 'app_id' => $app->id]);
        $dataRole->givePermissionTo('assistant.data');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->person(self::WITH_DATA, $app)->assignRole($profile, $dataRole);
        $this->person(self::HELP_ONLY, $app)->assignRole($profile);
    }

    private function person(string $email, App $app): User
    {
        $user = $this->activeUser($email);
        $user->forceFill(['current_app_id' => $app->id])->save();

        return $user;
    }

    private function openPanel(Browser $browser): Browser
    {
        return $browser->waitFor('[data-help-button]', 15)
            ->click('[data-help-button]')
            ->waitFor('[data-help-assistant]', 15);
    }

    /** KIA-19 */
    public function test_tabs_switch_between_help_and_the_data_assistant(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->openPanel($this->login($browser, self::WITH_DATA))
                ->assertSee('Hilfe und Assistent')
                ->assertVisible('[data-assistant-tabs]')
                ->assertVisible('[data-help-input]')
                ->assertMissing('[data-assistant-intro]')
                ->click('[data-tab-data]')
                ->waitFor('[data-assistant-intro]', 5)
                ->assertVisible('[data-assistant-input]')
                ->assertMissing('[data-help-input]')
                ->assertVisible('[data-assistant-sessions]')
                ->click('[data-tab-help]')
                ->waitFor('[data-help-input]', 5)
                ->assertMissing('[data-assistant-intro]');
        });
    }

    /** KIA-19 */
    public function test_without_the_app_permission_there_are_no_tabs(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->openPanel($this->login($browser, self::HELP_ONLY))
                ->assertVisible('[data-help-input]')
                ->assertMissing('[data-assistant-tabs]')
                ->assertMissing('[data-assistant-chat]');
        });
    }
}
