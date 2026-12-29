<?php

declare(strict_types=1);

namespace Tests\Feature\Ai;

use App\Ai\Agent\AgentContext;
use App\Ai\Agent\AgentMode;
use App\Ai\Agent\DataProfile;
use App\Apps\Designer\DraftTranslator;
use App\DynamicData\Assistant\TableAssistant;
use App\Models\User;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Sprachhinweis an die KI (B-246): Schreibweise und Anrede je Sprache aus config/locales.php, über
 * AppLocale::aiLanguage() in den Anweisungen der Assistenten und als Hinweis je Zielsprache beim Übersetzen.
 */
class AiLanguageHintTest extends DynamicDataTestCase
{
    private User $admin;

    private FakeAssistantClient $fake;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);
        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();
        $this->fake = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->fake);
    }

    /** @return array<string, array{string, string, ?string}> */
    public static function languages(): array
    {
        return [
            'Deutsch' => ['de', 'German', '"Sie"'],
            'Französisch' => ['fr', 'French', '"vous"'],
            'Italienisch' => ['it', 'Italian', '"Lei"'],
            'Englisch' => ['en', 'English', null],
        ];
    }

    #[DataProvider('languages')]
    public function test_instructions_name_the_language_with_its_form_of_address(string $locale, string $english, ?string $address): void
    {
        app()->setLocale($locale);
        $language = AppLocale::aiLanguage($locale);
        $this->assertStringStartsWith($english, $language);

        $agent = implode("\n", array_column(app(DataProfile::class)->system(new AgentContext($this->admin, null, AgentMode::Data)), 'text'));
        $this->fake->push(['kind' => 'question', 'question' => '?', 'app' => null, 'name' => '', 'label' => ['de' => '', 'en' => '', 'fr' => '', 'it' => ''], 'description' => null, 'menu_group' => null, 'fields' => []]);
        app(TableAssistant::class)->proposeTable($this->admin, 'Eine Tabelle Vereine', []);
        $request = (string) end($this->fake->requests[0]['messages'])['content'];

        foreach (['Daten' => $agent, 'Tabellen' => $request] as $assistant => $text) {
            $this->assertStringContainsString($language, $text, $assistant);
            if ($address === null) {
                $this->assertStringNotContainsString('formally', $text, $assistant);
            } else {
                $this->assertStringContainsString('address the reader formally with '.$address, $text, $assistant);
            }
        }
    }

    public function test_translation_gets_the_notes_of_the_target_languages(): void
    {
        app()->setLocale('de');
        config(['locales.available.en.ai_hint' => null]);
        $this->fake->push(static fn (): array => ['translations' => []]);

        app(DraftTranslator::class)->translate($this->admin, ['app' => ['name' => ['de' => 'Verkauf']], 'tables' => [], 'menus' => []]);

        $request = (string) $this->fake->requests[0]['messages'][0]['content'];
        $this->assertStringContainsString('Language notes: de: Swiss spelling: ss instead of ß; address the reader formally with "Sie"; names and quotations in „…“, never «…»; fr: address the reader formally with "vous"; names and quotations in « … »; it: address the reader formally with "Lei"; names and quotations in «…».', $request);
        $this->assertStringNotContainsString('en: ', $request, 'Eine Sprache ohne Hinweis fehlt.');
    }
}
