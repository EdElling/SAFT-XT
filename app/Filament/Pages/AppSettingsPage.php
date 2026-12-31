<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Ai\AiConfig;
use App\Ai\AiConnectionTester;
use App\Ai\AiPurpose;
use App\Filament\Concerns\LimitsFormWidth;
use App\Settings\AppSettings;
use App\Support\AppLocale;
use App\Support\Branding;
use App\Support\ColorScheme;
use App\Support\MailConnectionTester;
use App\Support\MailSettings;
use App\Tasks\WebCronConfig;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

/**
 * Allgemeine Einstellungen der Anwendung. Sammelort für Einstellungen ohne eigenen
 * fachlichen Dialog – weitere Abschnitte kommen hier dazu.
 */
class AppSettingsPage extends SettingsPage
{
    use LimitsFormWidth;

    protected static string $settings = AppSettings::class;

    protected static ?string $slug = 'app-settings';

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.app.view') ?? false;
    }

    public function canEdit(): bool
    {
        return auth()->user()?->can('settings.app.update') ?? false;
    }

    public function getTitle(): string
    {
        return __('settings.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->disabled(fn (): bool => ! $this->canEdit())
            ->components([
                // Reiter (B-219): gliedern nur, „Änderungen speichern“ speichert alle. Der Reiter steht in der Adresse
                // (?tab=…) und wird für das Neuladen nach dem Speichern in $tab mitgeführt, ohne eigenen Request.
                Tabs::make(__('settings.title'))
                    ->contained(false)
                    ->persistTabInQueryString(self::TAB_QUERY)
                    ->extraAlpineAttributes(['x-effect' => 'if (tab) { $wire.tab = tab }'])
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('settings.tabs.general'))->key('general')->schema($this->generalTab()),
                        Tab::make(__('settings.tabs.languages'))->key('languages')->schema($this->languagesTab()),
                        Tab::make(__('settings.tabs.ai'))->key('ai')->schema($this->aiTab()),
                        Tab::make(__('settings.tabs.mail'))->key('mail')->schema($this->mailTab()),
                        Tab::make(__('settings.tabs.web_cron'))->key('web-cron')->schema($this->webCronTab()),
                    ]),
            ]);
    }

    /** @return array<int, Section> */
    private function generalTab(): array
    {
        return [
            Section::make(__('settings.branding'))
                ->schema([
                    TextInput::make('app_name')
                        ->label(__('settings.app_name'))
                        ->helperText(__('settings.app_name_help'))
                        ->required()
                        ->maxLength(60),
                    // Eigenes Logo (B-126): privat gespeichert, ausgeliefert über /branding/logo; ohne Logo der Safttropfen.
                    FileUpload::make('logo_path')
                        ->label(__('settings.logo'))
                        ->helperText(__('settings.logo_help'))
                        ->disk('local')
                        ->directory(Branding::DIRECTORY)
                        ->visibility('private')
                        ->image()
                        ->acceptedFileTypes(Branding::MIMES)
                        ->maxSize(1024)
                        ->imagePreviewHeight('80'),
                    Toggle::make('logo_as_favicon')
                        ->label(__('settings.logo_as_favicon'))
                        ->helperText(__('settings.logo_as_favicon_help')),
                ]),
            Section::make(__('settings.appearance'))
                ->schema([
                    Radio::make('color_scheme')
                        ->label(__('settings.color_scheme'))
                        ->helperText(__('settings.color_scheme_help'))
                        ->options(ColorScheme::options())
                        ->descriptions(array_map(self::swatches(...), array_combine(array_column(ColorScheme::cases(), 'value'), ColorScheme::cases())))
                        ->in(array_column(ColorScheme::cases(), 'value'))
                        ->required(),
                ]),
            // Läufe (B-223): Wartezeit, nach der eine wartende bzw. angehaltene Instanz verfällt.
            Section::make(__('settings.processes.title'))
                ->description(__('settings.processes.description'))
                ->columns(2)
                ->schema([
                    TextInput::make('process_expire_hours')
                        ->label(__('settings.processes.expire_hours'))
                        ->helperText(__('settings.processes.expire_hours_help'))
                        ->integer()->minValue(1)->maxValue(720)->required(),
                    Toggle::make('process_expire_notify_managers')
                        ->label(__('settings.processes.notify_managers'))
                        ->helperText(__('settings.processes.notify_managers_help')),
                ]),
        ];
    }

    /** @return array<int, Section> */
    private function languagesTab(): array
    {
        return [
            // Sprachen (B-194 E1, Nr. 36): aktive Sprachen, Vorgabesprache und Zahlenformat in Dokumenten.
            Section::make()
                ->description(__('settings.locales.description'))
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    CheckboxList::make('locales_active')
                        ->label(__('settings.locales.active'))
                        ->helperText(__('settings.locales.active_help'))
                        ->options(AppLocale::labels())
                        ->in(AppLocale::available())
                        ->required()
                        ->live()
                        ->columnSpanFull(),
                    Select::make('locale_default')
                        ->label(__('settings.locales.default'))
                        ->helperText(__('settings.locales.default_help'))
                        ->options(AppLocale::labels())
                        ->required()
                        ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if (! in_array($value, (array) $get('locales_active'), true)) {
                                $fail(__('settings.locales.default_inactive'));
                            }
                        }),
                    Select::make('document_number_region')
                        ->label(__('settings.locales.document_region'))
                        ->helperText(__('settings.locales.document_region_help'))
                        ->options([
                            self::REGION_BY_LANGUAGE => __('settings.locales.document_regions.lang'),
                            ...collect(array_keys((array) config('locales.regions')))->mapWithKeys(static fn (string $region): array => [$region => __('settings.locales.document_regions.'.$region)])->all(),
                        ])
                        ->required(),
                ]),
        ];
    }

    /** @return array<int, Section> */
    private function aiTab(): array
    {
        return [
            Section::make()
                ->description(__('assistant.settings.description'))
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Text::make(fn (): string => $this->aiStatus())->columnSpanFull(),
                    Toggle::make('ai_assistant_enabled')
                        ->label(__('assistant.settings.enabled'))
                        ->helperText(__('assistant.settings.enabled_help'))
                        ->disabled(fn (Get $get): bool => ! app(AiConfig::class)->configured() && ! in_array($get('ai_provider'), AiConfig::PROVIDERS, true)),
                    Toggle::make('ai_send_choices')
                        ->label(__('assistant.settings.send_choices'))
                        ->helperText(__('assistant.settings.send_choices_help')),
                    Toggle::make('ai_help_enabled')
                        ->label(__('assistant.settings.help_enabled'))
                        ->helperText(__('assistant.settings.help_enabled_help'))
                        ->disabled(fn (Get $get): bool => ! app(AiConfig::class)->configured() && ! in_array($get('ai_provider'), AiConfig::PROVIDERS, true)),
                    Toggle::make('ai_help_schema')
                        ->label(__('assistant.settings.help_schema'))
                        ->helperText(__('assistant.settings.help_schema_help')),
                    Select::make('ai_provider')
                        ->label(__('assistant.settings.provider'))
                        ->options(['anthropic' => __('assistant.providers.anthropic'), 'bedrock' => __('assistant.providers.bedrock'), 'vertex' => __('assistant.providers.vertex'), 'none' => __('assistant.settings.provider_off')])
                        ->placeholder(__('assistant.settings.from_env', ['value' => __('assistant.providers.'.(in_array(config('ai.provider'), AiConfig::PROVIDERS, true) ? config('ai.provider') : 'none'))]))
                        ->live(),
                    TextInput::make('ai_model')
                        ->label(__('assistant.settings.model'))
                        ->placeholder((string) config('ai.model'))
                        ->datalist(fn (): array => (array) Cache::get(self::MODELS_CACHE, []))
                        ->maxLength(100),
                    Select::make('ai_effort')
                        ->label(__('assistant.settings.effort'))
                        ->helperText(__('assistant.settings.effort_help'))
                        ->options(collect(AiConfig::EFFORTS)->mapWithKeys(fn (string $e): array => [$e => __('assistant.settings.efforts.'.$e)])->all())
                        ->placeholder(__('assistant.settings.efforts.'.config('ai.effort', 'medium'))),
                    TextInput::make('ai_daily_limit')
                        ->label(__('assistant.settings.daily_limit'))
                        ->helperText(__('assistant.settings.daily_limit_help'))
                        ->integer()
                        ->minValue(0)
                        ->maxValue(10000)
                        ->placeholder((string) config('ai.daily_limit', 50)),
                    TextInput::make('ai_api_key_new')
                        ->label(__('assistant.settings.api_key'))
                        ->password()
                        ->autocomplete('new-password')
                        ->placeholder(fn (): ?string => app(AiConfig::class)->hasStoredApiKey() ? __('assistant.settings.api_key_stored') : (filled(config('ai.anthropic.api_key')) ? __('assistant.settings.api_key_env') : null))
                        ->helperText(__('assistant.settings.api_key_help'))
                        ->visible(fn (Get $get): bool => $this->formProvider($get) === 'anthropic'),
                    Toggle::make('ai_api_key_remove')
                        ->label(__('assistant.settings.api_key_remove'))
                        ->visible(fn (Get $get): bool => $this->formProvider($get) === 'anthropic' && app(AiConfig::class)->hasStoredApiKey()),
                    TextInput::make('ai_inference_geo')
                        ->label(__('assistant.settings.inference_geo'))
                        ->helperText(__('assistant.settings.inference_geo_help'))
                        ->maxLength(20)
                        ->visible(fn (Get $get): bool => $this->formProvider($get) === 'anthropic'),
                    TextInput::make('ai_bedrock_region')
                        ->label(__('assistant.settings.bedrock_region'))
                        ->placeholder('eu-central-1')
                        ->maxLength(40)
                        ->visible(fn (Get $get): bool => $this->formProvider($get) === 'bedrock'),
                    TextInput::make('ai_vertex_project')
                        ->label(__('assistant.settings.vertex_project'))
                        ->maxLength(100)
                        ->visible(fn (Get $get): bool => $this->formProvider($get) === 'vertex'),
                    TextInput::make('ai_vertex_location')
                        ->label(__('assistant.settings.vertex_location'))
                        ->placeholder('europe-west1')
                        ->maxLength(40)
                        ->visible(fn (Get $get): bool => $this->formProvider($get) === 'vertex'),
                    Actions::make([
                        Action::make('testAi')
                            ->label(__('assistant.settings.test.button'))
                            ->icon('heroicon-o-signal')
                            ->color('gray')
                            ->action(fn () => $this->testAi()),
                    ])->columnSpanFull(),
                ]),
            // Assistent · Daten (B-051 A1b): Schwelle für kleine Anzahlen (B-215, Nr. 61) und Token-Budget je Sitzung (V11).
            Section::make(__('assistant.settings.agent.title'))
                ->description(__('assistant.settings.agent.description'))
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('ai_personal_threshold')
                        ->label(__('assistant.settings.agent.threshold'))
                        ->helperText(__('assistant.settings.agent.threshold_help'))
                        ->integer()->minValue(0)->maxValue(1000)->required(),
                    TextInput::make('ai_session_token_budget')
                        ->label(__('assistant.settings.agent.budget'))
                        ->helperText(__('assistant.settings.agent.budget_help'))
                        ->integer()->minValue(0)->maxValue(100000000)->step(1000)->required(),
                ]),
            // Modell je Assistent (B-128): leer = das allgemeine Modell.
            Section::make(__('assistant.settings.models.title'))
                ->description(__('assistant.settings.models.description'))
                ->columnSpanFull()
                ->columns(3)
                ->collapsible()
                ->schema(array_map(fn (AiPurpose $purpose): TextInput => TextInput::make('ai_models.'.$purpose->value)
                    ->label($purpose->label())
                    ->placeholder(fn (Get $get): string => filled($get('ai_model')) ? (string) $get('ai_model') : (string) config('ai.model'))
                    ->datalist(fn (): array => (array) Cache::get(self::MODELS_CACHE, []))
                    ->maxLength(100), AiPurpose::cases())),
        ];
    }

    /** @return array<int, Section> */
    private function mailTab(): array
    {
        return [
            // E-Mail-Versand (B-124, D3b): SMTP-Server statt nur .env; leere Felder = .env.
            Section::make()
                ->description(__('settings.mail.description'))
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Text::make(fn (): string => MailSettings::status().' · '.__('settings.mail.source.'.MailSettings::source(app(AppSettings::class))))->columnSpanFull(),
                    TextInput::make('mail_host')->label(__('settings.mail.host'))->placeholder((string) config('mail.mailers.smtp.host'))
                        ->helperText(__('settings.mail.host_help'))->maxLength(200),
                    TextInput::make('mail_port')->label(__('settings.mail.port'))->integer()->minValue(1)->maxValue(65535)->placeholder('587'),
                    Select::make('mail_encryption')->label(__('settings.mail.encryption'))
                        ->options(collect(MailSettings::ENCRYPTIONS)->mapWithKeys(fn (string $e): array => [$e => __('settings.mail.encryptions.'.$e)])->all())
                        ->placeholder(__('settings.mail.encryptions.auto')),
                    TextInput::make('mail_username')->label(__('settings.mail.username'))->maxLength(200)->autocomplete('off'),
                    TextInput::make('mail_password_new')->label(__('settings.mail.password'))->password()->autocomplete('new-password')
                        ->placeholder(fn (): ?string => filled(app(AppSettings::class)->mail_password) ? __('assistant.settings.api_key_stored') : null)
                        ->helperText(__('settings.mail.password_help')),
                    Toggle::make('mail_password_remove')->label(__('settings.mail.password_remove'))
                        ->visible(fn (): bool => filled(app(AppSettings::class)->mail_password)),
                    TextInput::make('mail_from_address')->label(__('settings.mail.from_address'))->email()->maxLength(200)
                        ->placeholder((string) config('mail.from.address'))->helperText(__('settings.mail.from_address_help')),
                    TextInput::make('mail_from_name')->label(__('settings.mail.from_name'))->maxLength(100)
                        ->placeholder((string) config('app.name'))->helperText(__('settings.mail.from_name_help')),
                    Actions::make([
                        Action::make('checkMail')
                            ->label(__('settings.mail.check.button'))
                            ->icon('heroicon-o-signal')
                            ->color('gray')
                            ->action(fn () => $this->checkMail()),
                    ])->columnSpanFull(),
                ]),
        ];
    }

    /** @return array<int, Section> */
    private function webCronTab(): array
    {
        return [
            // Web-Cron (B-218): Token, Adresse, Zeitbudget und Mindestabstand ohne Zugang zur .env.
            Section::make()
                ->description(__('settings.web_cron.description'))
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Text::make(fn (): string => $this->webCronStatus())->columnSpanFull(),
                    Text::make(fn (): string => $this->webCronLastCall())->columnSpanFull(),
                    Toggle::make('web_cron_enabled')->label(__('settings.web_cron.enabled'))
                        ->helperText(fn (): string => __('settings.web_cron.'.(app(WebCronConfig::class)->hasEnvToken() ? 'enabled_help_env' : 'enabled_help')))
                        ->columnSpanFull(),
                    TextInput::make('web_cron_budget')->label(__('settings.web_cron.budget'))->integer()->minValue(1)->maxValue(600)
                        ->placeholder((string) config('tasks.web_cron.budget'))->helperText(__('settings.web_cron.budget_help')),
                    TextInput::make('web_cron_min_interval')->label(__('settings.web_cron.min_interval'))->integer()->minValue(0)->maxValue(86400)
                        ->placeholder((string) config('tasks.web_cron.min_interval'))->helperText(__('settings.web_cron.min_interval_help')),
                    Text::make(fn (): string => __('settings.web_cron.address', ['url' => route('web-cron')]))
                        ->copyable()->copyableState(fn (): string => route('web-cron'))->columnSpanFull(),
                    Text::make(__('settings.web_cron.address_help'))->color('gray')->columnSpanFull(),
                    Section::make(__('settings.web_cron.once.heading'))
                        ->description(__('settings.web_cron.once.description'))
                        ->icon('heroicon-o-key')
                        ->iconColor('warning')
                        ->visible(fn (): bool => $this->webCronTokenOnce !== null)
                        ->columnSpanFull()
                        ->extraAttributes(['data-web-cron-token-once' => true])
                        ->schema([
                            Text::make(fn (): string => (string) $this->webCronTokenOnce)
                                ->fontFamily(FontFamily::Mono)->copyable()->copyableState(fn (): string => (string) $this->webCronTokenOnce),
                            Text::make(fn (): string => route('web-cron', ['token' => $this->webCronTokenOnce]))
                                ->fontFamily(FontFamily::Mono)->copyable()->copyableState(fn (): string => route('web-cron', ['token' => $this->webCronTokenOnce])),
                        ]),
                    Actions::make([
                        // Zwei Aktionen: Schon eine Beschreibung öffnet in Filament einen Dialog, auch ohne Rückfrage.
                        Action::make('generateWebCronToken')
                            ->label(__('settings.web_cron.generate'))
                            ->icon('heroicon-o-key')
                            ->color('gray')
                            ->visible(fn (): bool => $this->canEdit() && ! $this->hasWebCronToken())
                            ->action(fn () => $this->generateWebCronToken()),
                        Action::make('renewWebCronToken')
                            ->label(__('settings.web_cron.renew'))
                            ->icon('heroicon-o-key')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalHeading(__('settings.web_cron.renew_heading'))
                            ->modalDescription(__('settings.web_cron.renew_confirm'))
                            ->visible(fn (): bool => $this->canEdit() && $this->hasWebCronToken())
                            ->action(fn () => $this->generateWebCronToken()),
                        Action::make('removeWebCronToken')
                            ->label(__('settings.web_cron.remove'))
                            ->icon('heroicon-o-trash')
                            ->color('danger')
                            ->requiresConfirmation()
                            ->modalHeading(__('settings.web_cron.remove_heading'))
                            ->modalDescription(__('settings.web_cron.remove_confirm'))
                            ->visible(fn (): bool => $this->canEdit() && $this->hasWebCronToken())
                            ->action(fn () => $this->removeWebCronToken()),
                    ])->columnSpanFull(),
                ]),
        ];
    }

    /** Reiter der Seite (Schlüssel in der Adresse, ?tab=…). */
    public const array TABS = ['general', 'languages', 'ai', 'mail', 'web-cron'];

    private const string TAB_QUERY = 'tab';

    /** Gewählter Reiter; das Neuladen nach dem Speichern öffnet ihn wieder. */
    public ?string $tab = null;

    public function mount(): void
    {
        parent::mount();
        $tab = request()->query(self::TAB_QUERY);
        $this->tab = is_string($tab) && in_array($tab, self::TABS, true) ? $tab : null;
    }

    /** Frisch erzeugtes Token des Web-Cron: nur bis zum nächsten Laden der Seite sichtbar, danach nie wieder. */
    #[Locked]
    public ?string $webCronTokenOnce = null;

    private function hasWebCronToken(): bool
    {
        return filled(app(AppSettings::class)->web_cron_token);
    }

    private function webCronStatus(): string
    {
        return __('settings.web_cron.status.'.(app(WebCronConfig::class)->source() ?? 'none'));
    }

    private function webCronLastCall(): string
    {
        $last = WebCronConfig::lastCall();

        if ($last === null) {
            return __('settings.web_cron.last_call.never');
        }

        $time = $last->setTimezone((string) config('app.timezone'))->format('d.m.Y H:i');
        $result = WebCronConfig::lastResult();

        return $result === null
            ? __('settings.web_cron.last_call.open', ['time' => $time])
            : __('settings.web_cron.last_call.result', [
                'time' => $time,
                'tasks' => $result['tasks'],
                'failed' => $result['failed'],
                'work' => $result['work'],
                'seconds' => Number::format((float) $result['seconds'], 1, locale: app()->getLocale()),
            ]);
    }

    /** Token erzeugen oder erneuern: sofort gespeichert und eingeschaltet, hier einmal sichtbar; das alte gilt nicht mehr. */
    public function generateWebCronToken(): void
    {
        abort_unless($this->canEdit(), 403);
        $token = Str::random(48);
        $settings = app(AppSettings::class);
        $settings->web_cron_token = $token;
        $settings->web_cron_enabled = true;
        $settings->save();

        $this->data['web_cron_enabled'] = true;
        $this->webCronTokenOnce = $token;

        Notification::make()->title(__('settings.web_cron.generated'))->success()->send();
    }

    public function removeWebCronToken(): void
    {
        abort_unless($this->canEdit(), 403);
        $settings = app(AppSettings::class);
        $settings->web_cron_token = null;
        $settings->web_cron_enabled = false;
        $settings->save();

        $this->data['web_cron_enabled'] = false;
        $this->webCronTokenOnce = null;

        Notification::make()->title(__('settings.web_cron.removed'))->success()->send();
    }

    /** Verbindung zum SMTP-Server mit den Werten im Formular prüfen (noch nicht gespeichert) – ohne etwas zu versenden. */
    public function checkMail(): void
    {
        abort_unless($this->canEdit(), 403);
        $settings = clone app(AppSettings::class);

        foreach (['mail_host', 'mail_encryption', 'mail_username', 'mail_from_address', 'mail_from_name'] as $property) {
            $settings->{$property} = filled($this->data[$property] ?? null) ? trim((string) $this->data[$property]) : null;
        }

        $settings->mail_port = filled($this->data['mail_port'] ?? null) ? (int) $this->data['mail_port'] : null;
        $password = filled($this->data['mail_password_new'] ?? null) ? (string) $this->data['mail_password_new'] : null;
        $result = app(MailConnectionTester::class)->test($settings, $password);

        Notification::make()
            ->title($result['message'])
            ->body($result['detail'])
            ->status($result['ok'] ? 'success' : ($result['kind'] === MailConnectionTester::NO_SMTP ? 'warning' : 'danger'))
            ->persistent(! $result['ok'])
            ->send();
    }

    private const string MODELS_CACHE = 'ai:models';

    /** Zahlenformat in Dokumenten „wie die Sprache“ im Formular; gespeichert als null. */
    private const string REGION_BY_LANGUAGE = 'lang';

    /** Anbieter laut Formular (leer = aus der .env). */
    private function formProvider(Get $get): string
    {
        return filled($get('ai_provider')) ? (string) $get('ai_provider') : (string) config('ai.provider');
    }

    private function aiStatus(): string
    {
        $config = app(AiConfig::class);

        return $config->configured()
            ? __('assistant.settings.status', ['provider' => $config->providerLabel(), 'model' => $config->model()]).' · '.__('assistant.settings.source.'.$config->source())
            : __('assistant.settings.not_configured');
    }

    /** Verbindung mit den Werten im Formular prüfen (noch nicht gespeichert). */
    public function testAi(): void
    {
        abort_unless($this->canEdit(), 403);
        $settings = clone app(AppSettings::class);

        foreach (['ai_provider', 'ai_model', 'ai_effort', 'ai_inference_geo', 'ai_bedrock_region', 'ai_vertex_project', 'ai_vertex_location'] as $property) {
            $settings->{$property} = filled($this->data[$property] ?? null) ? (string) $this->data[$property] : null;
        }

        $key = filled($this->data['ai_api_key_new'] ?? null) ? (string) $this->data['ai_api_key_new'] : null;
        $result = app(AiConnectionTester::class)->test(new AiConfig($settings), $key);

        if ($result['models'] !== []) {
            Cache::put(self::MODELS_CACHE, $result['models'], now()->addDay());
        }

        Notification::make()->title($result['message'])->status($result['ok'] ? 'success' : 'danger')->send();
    }

    /** Der gespeicherte API-Schlüssel gelangt nie ins Formular. */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        unset($data['ai_api_key'], $data['mail_password'], $data['web_cron_token']);
        $data['document_number_region'] ??= self::REGION_BY_LANGUAGE;

        return [...$data, 'ai_api_key_new' => null, 'ai_api_key_remove' => false, 'mail_password_new' => null, 'mail_password_remove' => false];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $stored = app(AppSettings::class)->ai_api_key;
        $data['ai_api_key'] = filled($data['ai_api_key_new'] ?? null)
            ? trim((string) $data['ai_api_key_new'])
            : (($data['ai_api_key_remove'] ?? false) ? null : $stored);
        unset($data['ai_api_key_new'], $data['ai_api_key_remove']);

        foreach (['ai_provider', 'ai_model', 'ai_effort', 'ai_inference_geo', 'ai_bedrock_region', 'ai_vertex_project', 'ai_vertex_location'] as $property) {
            $data[$property] = filled($data[$property] ?? null) ? trim((string) $data[$property]) : null;
        }

        $data['ai_daily_limit'] = filled($data['ai_daily_limit'] ?? null) ? (int) $data['ai_daily_limit'] : null;
        $data['ai_personal_threshold'] = max(0, (int) ($data['ai_personal_threshold'] ?? 5));
        $data['ai_session_token_budget'] = max(0, (int) ($data['ai_session_token_budget'] ?? 0));
        $data['process_expire_hours'] = min(720, max(1, (int) ($data['process_expire_hours'] ?? 24)));
        $data['process_expire_notify_managers'] = (bool) ($data['process_expire_notify_managers'] ?? false);
        // Nur eingetragene Modelle bekannter Zwecke; ohne Eintrag gilt das allgemeine.
        $data['ai_models'] = array_filter(array_map(static fn (mixed $m): string => trim((string) $m), array_intersect_key((array) ($data['ai_models'] ?? []), array_flip(array_column(AiPurpose::cases(), 'value')))), static fn (string $m): bool => $m !== '');

        // E-Mail-Versand: Passwort nur ersetzen, wenn ein neues eingegeben oder das gespeicherte entfernt wird.
        $storedPassword = app(AppSettings::class)->mail_password;
        $data['mail_password'] = filled($data['mail_password_new'] ?? null)
            ? (string) $data['mail_password_new']
            : (($data['mail_password_remove'] ?? false) ? null : $storedPassword);
        unset($data['mail_password_new'], $data['mail_password_remove']);

        foreach (['mail_host', 'mail_encryption', 'mail_username', 'mail_from_address', 'mail_from_name'] as $property) {
            $data[$property] = filled($data[$property] ?? null) ? trim((string) $data[$property]) : null;
        }

        $data['mail_port'] = filled($data['mail_port'] ?? null) ? (int) $data['mail_port'] : null;

        // Web-Cron: Das Token ändern nur die Aktionen; leeres Budget und leerer Abstand heissen „aus der .env“.
        $data['web_cron_token'] = app(AppSettings::class)->web_cron_token;
        $data['web_cron_budget'] = filled($data['web_cron_budget'] ?? null) ? (int) $data['web_cron_budget'] : null;
        $data['web_cron_min_interval'] = filled($data['web_cron_min_interval'] ?? null) ? (int) $data['web_cron_min_interval'] : null;

        // Sprachen: in der Reihenfolge der Konfiguration, Vorgabe immer dabei; „wie die Sprache“ wird null.
        $data['locales_active'] = array_values(array_intersect(AppLocale::available(), [...(array) ($data['locales_active'] ?? []), (string) $data['locale_default']]));
        $data['document_number_region'] = ($data['document_number_region'] ?? self::REGION_BY_LANGUAGE) === self::REGION_BY_LANGUAGE ? null : (string) $data['document_number_region'];

        // Ersetztes oder entferntes Logo: die alte Datei löschen.
        $data['logo_path'] = filled($data['logo_path'] ?? null) ? (string) $data['logo_path'] : null;
        $oldLogo = app(AppSettings::class)->logo_path;

        if (filled($oldLogo) && $oldLogo !== $data['logo_path']) {
            Storage::disk('local')->delete($oldLogo);
        }

        return $data;
    }

    /** Farbmuster: Schaltfläche und Markierung der ausgewählten Zeile. */
    private static function swatches(ColorScheme $scheme): HtmlString
    {
        $box = static fn (string $color, string $title): string => '<span title="'.e($title).'" style="display:inline-block;width:2.25rem;height:1rem;border-radius:.25rem;margin-inline-end:.375rem;vertical-align:middle;background:'.e($color).'"></span>';

        return new HtmlString($box($scheme->swatch(), __('settings.swatch_button')).$box($scheme->highlight() ?? $scheme->swatch(), __('settings.swatch_highlight')));
    }

    protected function afterSave(): void
    {
        // Sofort wirksam, nicht erst beim nächsten Request.
        config(['app.name' => app(AppSettings::class)->app_name, 'mail.from.name' => app(AppSettings::class)->app_name]);

        // Vollständig neu laden (kein SPA-Wechsel), damit Kopfzeile, Titel und Farben überall gelten.
        $this->redirect(static::getUrl(in_array($this->tab, self::TABS, true) ? [self::TAB_QUERY => $this->tab] : []), navigate: false);
    }

    public function getRedirectUrl(): ?string
    {
        // Siehe afterSave(): vollständig neu laden statt SPA-Wechsel.
        return null;
    }
}
