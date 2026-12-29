<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Documents\Templates\FieldValue;
use App\Filament\Pages\AppSettingsPage;
use App\Models\CustomTable;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Support\LocaleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\InteractsWithAdmin;
use Tests\TestCase;

/** Sprachen als App-Einstellung (B-194 E1, Architekturentscheidung Nr. 36). */
class LocaleSettingsTest extends TestCase
{
    use InteractsWithAdmin;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAdminStructure();
        app()->setLocale('de');
    }

    /** @param  list<string>  $active */
    private function activate(array $active, string $default = 'de', ?string $region = 'CH'): void
    {
        $settings = app(AppSettings::class);
        $settings->locales_active = $active;
        $settings->locale_default = $default;
        $settings->document_number_region = $region;
        $settings->save();
    }

    public function test_migration_activates_the_available_languages_with_app_locale_as_default(): void
    {
        $settings = app(AppSettings::class);

        $this->assertSame(['de', 'en', 'fr', 'it'], $settings->locales_active);
        $this->assertSame('de', $settings->locale_default);
        $this->assertSame('CH', $settings->document_number_region);
        $this->assertSame(AppLocale::available(), AppLocale::active());
        $this->assertSame('de', AppLocale::default());
        $this->assertSame('CH', AppLocale::documentRegion());
    }

    public function test_page_saves_active_languages_default_and_document_region(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(AppSettingsPage::class)
            ->fillForm(['locales_active' => ['en', 'de'], 'locale_default' => 'en', 'document_number_region' => 'lang'])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(AppSettings::class)->refresh();
        $this->assertSame(['de', 'en'], $settings->locales_active, 'In der Reihenfolge der Konfiguration.');
        $this->assertSame('en', $settings->locale_default);
        $this->assertNull($settings->document_number_region, '„Wie die Sprache“ wird null.');
        $this->assertSame(['de', 'en'], AppLocale::active());
        $this->assertSame('en', AppLocale::default());
        $this->assertNull(AppLocale::documentRegion());
        $this->assertSame('de', FieldValue::numberLocale('de'));
        $this->assertSame('de-DE', AppLocale::bcp47('de'));

        // Das Formular zeigt null als „wie die Sprache“.
        Livewire::test(AppSettingsPage::class)->assertFormSet(['document_number_region' => 'lang', 'locale_default' => 'en']);
    }

    public function test_default_must_be_active_and_the_list_not_empty(): void
    {
        $this->actingAs($this->superAdmin());

        Livewire::test(AppSettingsPage::class)
            ->fillForm(['locales_active' => ['de'], 'locale_default' => 'en'])
            ->call('save')
            ->assertHasFormErrors(['locale_default']);

        Livewire::test(AppSettingsPage::class)
            ->fillForm(['locales_active' => [], 'locale_default' => 'de'])
            ->call('save')
            ->assertHasFormErrors(['locales_active']);

        $this->assertSame(['de', 'en', 'fr', 'it'], app(AppSettings::class)->refresh()->locales_active);
    }

    public function test_inactive_language_of_a_person_falls_back_to_the_default_and_stays_stored(): void
    {
        $user = $this->superAdmin();
        $user->forceFill(['locale' => 'it'])->save();
        $this->activate(['de', 'en']);

        $this->assertSame('de', AppLocale::forUser($user));
        $this->assertSame('de', $user->preferredLocale());

        $response = $this->actingAs($user)->get('/admin');
        $this->assertSame(200, $response->status(), (string) $response->headers->get('Location'));
        $html = (string) $response->getContent();
        $this->assertStringContainsString('lang="de"', $html);
        $this->assertSame('it', $user->fresh()->locale, 'Der gespeicherte Wert bleibt.');

        // Kandidaten der Reihe nach: inaktive Sitzung übersprungen, aktives Cookie zählt.
        auth()->logout();
        $this->flushSession();
        $html = (string) $this->withSession(['locale' => 'it'])->withCookie(AppLocale::COOKIE, 'en')->get('/admin/login')->assertOk()->getContent();
        $this->assertStringContainsString('lang="en"', $html);

        $this->activate(['de', 'en', 'it']);
        $this->assertSame('it', AppLocale::forUser($user->fresh()));
    }

    public function test_switcher_and_translatable_inputs_offer_only_active_languages(): void
    {
        $this->activate(['de', 'fr']);

        $this->get('/admin/login')->assertOk()->assertSee('Français')->assertDontSee('Italiano')->assertDontSee('English');
        $this->assertSame(['de' => 'Deutsch', 'fr' => 'Français'], AppLocale::activeLabels());
        $this->assertSame(['de' => 'Deutsch', 'en' => 'English', 'fr' => 'Français', 'it' => 'Italiano'], AppLocale::labels(), 'Die Einstellungsseite zeigt alle verfügbaren.');
    }

    public function test_chain_follows_the_configured_fallback_then_the_default_then_any(): void
    {
        config(['locales.available.fr.fallback' => ['en']]);
        $this->activate(['de', 'en', 'fr', 'it'], 'de');

        $this->assertSame(['fr', 'en', 'de'], AppLocale::chain('fr'));
        $this->assertSame(['it', 'de'], AppLocale::chain('it'));
        $this->assertSame(['de'], AppLocale::chain('de'));
        $this->assertSame('E', AppLocale::pick(['de' => 'D', 'en' => 'E'], 'fr'));
        $this->assertSame('D', AppLocale::pick(['de' => 'D', 'en' => ''], 'fr'));
        $this->assertSame('I', AppLocale::pick(['it' => 'I'], 'fr'), 'Irgendeine vorhandene.');
        $this->assertNull(AppLocale::pick([], 'fr'));

        // Models mit HasTranslatedAttributes lesen über dieselbe Kette (statt der einen Rückfallsprache des Pakets).
        $table = CustomTable::query()->create(['name' => 'kette_test', 'label' => ['en' => 'Chain', 'de' => 'Kette']]);
        app()->setLocale('fr');
        $this->assertSame('Chain', $table->getTranslation('label', 'fr'));
        $this->assertSame('Chain', $table->label);
        $this->assertSame('Kette', $table->getTranslation('label', 'it'));
        $this->assertSame('', $table->getTranslation('label', 'fr', false), 'Ohne Rückfall kein Text.');

        $this->activate(['de', 'en', 'fr', 'it'], 'en');
        $this->assertSame(['it', 'en'], AppLocale::chain('it'));
        $this->assertSame('Chain', CustomTable::query()->where('name', 'kette_test')->sole()->getTranslation('label', 'it'));
    }

    public function test_without_settings_all_available_languages_apply(): void
    {
        $this->app->bind(AppSettings::class, static fn (): AppSettings => throw new RuntimeException('Tabelle settings fehlt.'));
        AppLocale::refresh();

        $this->assertSame(AppLocale::available(), AppLocale::active());
        $this->assertSame((string) config('locales.default'), AppLocale::default());
        $this->assertSame('CH', AppLocale::documentRegion());
        $this->assertInstanceOf(LocaleSettings::class, app(LocaleSettings::class));
    }

    public function test_mappings_come_from_the_configuration(): void
    {
        $this->assertSame('de-CH', AppLocale::bcp47('de'));
        $this->assertSame('en-GB', AppLocale::bcp47('en'), 'Englisch hat in der Schweiz keine eigene Variante.');
        $this->assertSame('de_CH', FieldValue::numberLocale('de'));
        $this->assertSame('German', AppLocale::english('de'));
        $this->assertSame('Swiss spelling: ss instead of ß; address the reader formally with "Sie"; names and quotations in „…“, never «…»', AppLocale::aiHint('de'));
        $this->assertSame('address the reader formally with "vous"; names and quotations in « … »', AppLocale::aiHint('fr'));
        $this->assertSame('names and quotations in “…”', AppLocale::aiHint('en'));

        app()->setLocale('fr');
        $this->assertSame('de', AppLocale::importNumberFormat(), 'Französisch: 1 234,50 wie Deutsch.');
        app()->setLocale('en');
        $this->assertSame('en', AppLocale::importNumberFormat());
        app()->setLocale('de');
        $this->actingAs(tap($this->superAdmin(), static fn ($user) => $user->forceFill(['number_format' => 'CH'])->save()));
        $this->assertSame('en', AppLocale::importNumberFormat(), 'Region CH der Person: 1234.50.');
    }
}
