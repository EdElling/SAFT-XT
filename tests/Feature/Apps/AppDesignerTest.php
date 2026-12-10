<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Apps\Definition\AppInstaller;
use App\Apps\Designer\DraftCompiler;
use App\Apps\Designer\DraftReports;
use App\Apps\Designer\DraftTranslator;
use App\Filament\Resources\Reports\ReportResource;
use App\Models\App;
use App\Models\AppDraft;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\Menu;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Navigation\SystemMenus;
use App\Reports\Assistant\AssistantClient;
use App\Settings\AppSettings;
use App\Work\Types\AppDesignerReportsWork;
use App\Work\WorkRunner;
use App\Work\WorkService;
use Illuminate\Support\Str;
use Tests\Fakes\FakeAssistantClient;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Bausteine des App-Designers (B-107, Etappe 7a), die „App gestalten“ (B-051 P6b.1a) weiter nutzt: Prüfung des Entwurfs
 * (DraftCompiler), Übersetzung der Bezeichnungen (DraftTranslator) und Auswertungen nach dem Erzeugen (DraftReports).
 */
class AppDesignerTest extends DynamicDataTestCase
{
    private User $admin;

    private FakeAssistantClient $fake;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->admin = $this->superAdmin();
        $this->actingAs($this->admin);

        config(['ai.provider' => 'anthropic', 'ai.daily_limit' => 50]);
        $settings = app(AppSettings::class);
        $settings->ai_assistant_enabled = true;
        $settings->save();

        $this->fake = new FakeAssistantClient;
        $this->app->instance(AssistantClient::class, $this->fake);
    }

    protected function tearDown(): void
    {
        DraftTranslator::$chunk = 120;
        parent::tearDown();
    }

    /**
     * Entwurf prüfen und als aktive App installieren (wie AppModelApplyWork); die Auswertungswünsche warten danach in
     * einem erzeugten Entwurf auf DraftReports (Etappe 7c).
     *
     * @param  array<string, mixed>  $proposal
     * @param  array<string, array<string, string>>  $reportLabels
     */
    private function installDraft(array $proposal, ?array $definition = null, array $reportLabels = []): AppDraft
    {
        $compiled = app(DraftCompiler::class)->compile($proposal);
        $this->assertSame([], $compiled['problems']);
        $app = app(AppInstaller::class)->install($definition ?? $compiled['definition'], null, $this->admin);
        $app->forceFill(['is_active' => true])->save();

        return AppDraft::query()->create([
            'user_id' => $this->admin->id, 'title' => 'Kursverwaltung', 'proposal' => $proposal, 'definition' => $compiled['definition'],
            'status' => AppDraft::CREATED, 'app_id' => $app->id, 'reports' => DraftReports::fromProposal($proposal, true, $reportLabels),
        ]);
    }

    /** @return array<string, string> */
    private function t(string $de, ?string $en = null): array
    {
        return ['de' => $de, 'en' => $en ?? $de, 'fr' => $en ?? $de, 'it' => $en ?? $de];
    }

    /** @return array<string, mixed> */
    private function field(string $name, string $type, array $overrides = []): array
    {
        return [...[
            'name' => $name, 'label' => $this->t(ucfirst($name)), 'type' => $type,
            'required' => false, 'unique' => false, 'searchable' => false, 'sortable' => false,
            'length' => 0, 'precision' => 0, 'scale' => 0, 'choices' => [], 'relation_table' => '', 'relation_display' => [],
            'file_kinds' => [], 'max_mb' => 0, 'max_files' => 0, 'rules' => '', 'formula' => '',
        ], ...$overrides];
    }

    /** Kursverwaltung: Kurse, Teilnehmende, Anmeldungen (Kind von beiden), Summen und eine Regel. */
    private function courses(array $overrides = []): array
    {
        return [...[
            'kind' => 'app', 'question' => '',
            'app' => ['name' => $this->t('Kurse', 'Courses'), 'description' => $this->t('Kurse und Anmeldungen'), 'prefix' => 'kurse', 'icon' => 'academic-cap'],
            'tables' => [
                ['name' => 'kurse_teilnehmende', 'label' => $this->t('Teilnehmende'), 'description' => $this->t(''), 'icon' => 'users', 'rules' => [], 'fields' => [
                    $this->field('name', 'string', ['required' => true, 'searchable' => true]),
                    $this->field('email', 'string', ['rules' => 'email']),
                ]],
                ['name' => 'kurse_kurse', 'label' => $this->t('Kurse'), 'description' => $this->t(''), 'icon' => 'academic-cap', 'rules' => ['preis >= 0'], 'fields' => [
                    $this->field('titel', 'string', ['required' => true]),
                    $this->field('preis', 'decimal', ['precision' => 10, 'scale' => 2]),
                    // Summen über die Kind-Tabelle des Entwurfs, die es noch nicht gibt.
                    $this->field('anmeldungen', 'computed', ['formula' => 'count(kurse_anmeldungen)', 'precision' => 6, 'scale' => 0]),
                    $this->field('einnahmen', 'computed', ['formula' => 'sum(if(kurse_anmeldungen.bezahlt, kurse_anmeldungen.betrag, 0))', 'precision' => 12, 'scale' => 2]),
                ]],
                ['name' => 'kurse_anmeldungen', 'label' => $this->t('Anmeldungen'), 'description' => $this->t(''), 'icon' => 'clipboard-document-list', 'rules' => [], 'fields' => [
                    $this->field('kurs_id', 'relation', ['relation_table' => 'kurse_kurse', 'relation_display' => ['titel'], 'required' => true]),
                    $this->field('person_id', 'relation', ['relation_table' => 'kurse_teilnehmende', 'relation_display' => ['name'], 'required' => true]),
                    $this->field('betrag', 'decimal', ['precision' => 10, 'scale' => 2]),
                    $this->field('bezahlt', 'boolean'),
                ]],
            ],
            'menus' => [
                ['label' => $this->t('Kursbetrieb'), 'icon' => 'calendar', 'tables' => ['kurse_kurse', 'kurse_anmeldungen']],
                ['label' => $this->t('Stammdaten'), 'icon' => 'archive-box', 'tables' => ['kurse_teilnehmende']],
            ],
            'reports' => [
                ['title' => 'Einnahmen je Kurs', 'description' => 'Kurse mit der Summe der bezahlten Einnahmen, als Balken.'],
                ['title' => 'Anmeldungen je Kurs', 'description' => 'Anzahl Anmeldungen je Kurs.'],
            ],
        ], ...$overrides];
    }

    public function test_the_compiler_finds_problems_before_anyone_sees_the_draft(): void
    {
        $compiler = app(DraftCompiler::class);
        $this->service()->createTable(['name' => 'kurse_kurse', 'label' => 'Schon da'], [['name' => 'x', 'label' => 'X', 'type' => 'string']]);

        $draft = $this->courses();
        $draft['tables'][0]['name'] = 'teilnehmende';
        $draft['menus'][1]['tables'][] = 'kurse_fehlt';
        $draft['tables'][2]['fields'][1]['relation_table'] = 'gibt_es_nicht';
        $problems = implode("\n", $compiler->compile($draft)['problems']);

        foreach ([
            'Die Tabelle „teilnehmende“ muss mit dem Präfix „kurse_“ beginnen.',
            '„kurse_kurse“ ist schon vergeben',
            'Die Menügruppe nennt die Tabelle „kurse_fehlt“',
            'gibt_es_nicht',
        ] as $expected) {
            $this->assertStringContainsString($expected, $problems);
        }

        App::query()->create(['uuid' => (string) Str::uuid(), 'name' => ['de' => 'Andere'], 'prefix' => 'kurse', 'sort_order' => 5]);
        $this->assertStringContainsString('Das Präfix „kurse“ verwendet schon eine andere App.', implode(' ', $compiler->compile($this->courses())['problems']));
    }

    public function test_the_compiler_keeps_a_user_field_b020(): void
    {
        $draft = $this->courses();
        $draft['tables'][1]['fields'][] = $this->field('leitung', 'user', ['searchable' => true, 'sortable' => true]);
        $compiled = app(DraftCompiler::class)->compile($draft);

        $this->assertSame([], $compiled['problems']);
        $field = collect(collect($compiled['definition']['tables'])->firstWhere('name', 'kurse_kurse')['fields'])->firstWhere('name', 'leitung');
        $this->assertSame(['user', true, false], [$field['type'], $field['is_searchable'], $field['is_sortable']]);
    }

    public function test_computed_fields_with_a_date_result_are_checked_and_installed_b206(): void
    {
        $draft = $this->courses();
        $draft['tables'][2]['fields'][] = $this->field('angemeldet_am', 'date');
        $draft['tables'][2]['fields'][] = $this->field('zahlbar_bis', 'computed_date', ['formula' => 'add_days(angemeldet_am, 30)']);
        // Datum über die Kind-Tabelle des Entwurfs, auch über deren berechnetes Datum.
        $draft['tables'][1]['fields'][] = $this->field('erste_anmeldung', 'computed_date', ['formula' => 'min(kurse_anmeldungen.angemeldet_am)']);
        $draft['tables'][1]['fields'][] = $this->field('letzte_frist', 'computed_date', ['formula' => 'max(kurse_anmeldungen.zahlbar_bis)']);

        $wrong = $draft;
        $wrong['tables'][1]['fields'][4]['type'] = 'computed';
        $wrong['tables'][2]['fields'][5]['formula'] = 'add_days(today(), 30)';
        $problems = implode("\n", app(DraftCompiler::class)->compile($wrong)['problems']);
        $this->assertStringContainsString('erste_anmeldung', $problems, 'Ein Datum passt nicht in eine Zahl.');
        $this->assertStringContainsString('zahlbar_bis', $problems, 'today() ist im berechneten Feld gesperrt.');

        $this->installDraft($draft);
        $fields = CustomTable::query()->where('name', 'kurse_kurse')->sole()->fields->keyBy('name');
        $this->assertSame(['date', 'date'], [$fields['erste_anmeldung']->optionsArray()['result'], $fields['letzte_frist']->optionsArray()['result']]);

        $course = DynamicRecord::forTableName('kurse_kurse')->create(['titel' => 'Gitarre', 'preis' => '120.00']);
        $person = DynamicRecord::forTableName('kurse_teilnehmende')->create(['name' => 'Lena']);
        DynamicRecord::forTableName('kurse_anmeldungen')->create(['kurs_id' => $course->id, 'person_id' => $person->id, 'angemeldet_am' => '2026-12-04']);
        $course = DynamicRecord::forTableName('kurse_kurse')->newQuery()->findOrFail($course->id);
        $this->assertSame(['2026-12-04', '2027-01-03'], [substr((string) $course->getRawOriginal('erste_anmeldung'), 0, 10), substr((string) $course->getRawOriginal('letzte_frist'), 0, 10)]);
    }

    public function test_a_compiled_draft_installs_with_menus_role_and_working_formulas(): void
    {
        $app = App::query()->findOrFail($this->installDraft($this->courses())->app_id);

        $courses = CustomTable::query()->where('name', 'kurse_kurse')->sole();
        $this->assertSame($app->id, $courses->app_id);
        $this->assertCount(1, $courses->tableRules());

        // Menü: Gruppe der App, zwei Untergruppen, Datenmodell; Fachrolle mit allen Rechten.
        $root = Menu::query()->whereNull('parent_id')->where('app_id', $app->id)->sole();
        $this->assertSame(['Kursbetrieb', 'Stammdaten', 'Datenmodell'], Menu::query()->where('parent_id', $root->id)->orderBy('sort_order')->get()->map(fn (Menu $m): string => $m->getTranslation('label', 'de'))->all());
        $role = Role::query()->where('app_id', $app->id)->sole();
        $this->assertTrue($role->hasPermissionTo('data.kurse_anmeldungen.delete') && $role->hasPermissionTo('reports.view'));

        // Berechnete Felder über die Kind-Tabelle rechnen.
        $course = DynamicRecord::forTableName('kurse_kurse')->create(['titel' => 'Gitarre für Anfänger', 'preis' => '120.00']);
        $person = DynamicRecord::forTableName('kurse_teilnehmende')->create(['name' => 'Lena']);
        DynamicRecord::forTableName('kurse_anmeldungen')->create(['kurs_id' => $course->id, 'person_id' => $person->id, 'betrag' => '120.00', 'bezahlt' => true]);
        DynamicRecord::forTableName('kurse_anmeldungen')->create(['kurs_id' => $course->id, 'person_id' => $person->id, 'betrag' => '120.00', 'bezahlt' => false]);
        $course = DynamicRecord::forTableName('kurse_kurse')->newQuery()->findOrFail($course->id);
        $this->assertSame([2, '120.00'], [(int) $course->anmeldungen, (string) $course->einnahmen]);
    }

    /** Antwort des Auswertungsassistenten für die erzeugte App (echte IDs). */
    private function report(string $title, string $base, array $rows, array $values, string $visual = 'bar'): array
    {
        $ref = static fn (string $qualified): string => ':'.(int) CustomField::query()->whereHas('custom_table', fn ($q) => $q->where('name', explode('.', $qualified)[0]))->where('name', explode('.', $qualified)[1])->value('id');

        return [
            'kind' => 'report', 'question' => null, 'title' => $title,
            'base' => (int) CustomTable::query()->where('name', $base)->value('id'),
            'rows' => array_map(static fn (string $f): array => ['ref' => $ref($f), 'bucket' => null], $rows),
            'columns' => [],
            'values' => array_map(static fn (array $v): array => ['agg' => $v[0], 'ref' => $v[1] === null ? null : $ref($v[1])], $values),
            'filters' => [], 'sort' => null, 'limit' => null, 'visual' => $visual,
        ];
    }

    public function test_reports_are_created_one_by_one_after_the_app(): void
    {
        $draft = $this->installDraft($this->courses());
        $this->assertSame([DraftReports::PENDING, DraftReports::PENDING], array_column($draft->reports, 'status'));
        $work = app(WorkService::class)->start(AppDesignerReportsWork::KEY, ['draft_id' => $draft->id], $this->admin, $draft->app_id);

        // Je Schritt (langer Schritt: genau einer je Aufruf) eine Auswertung: die erste gelingt, die zweite kommt als Rückfrage zurück.
        $runner = app(WorkRunner::class);
        $this->fake->push($this->report('Einnahmen je Kurs', 'kurse_anmeldungen', ['kurse_anmeldungen.kurs_id'], [['sum', 'kurse_anmeldungen.betrag']]));
        $work = $runner->advance($work, 30);
        $this->assertSame([WorkItem::RUNNING, 1, 2], [$work->status, $work->done, $work->total]);
        $this->fake->push(['kind' => 'question', 'question' => 'Welcher Zeitraum?', 'title' => '', 'base' => null, 'rows' => [], 'columns' => [], 'values' => [], 'filters' => [], 'sort' => null, 'limit' => null, 'visual' => 'table']);
        $work = $runner->advance($work, 30);
        $this->assertSame([WorkItem::DONE, '1 Auswertung angelegt. 1 nicht möglich.'], [$work->status, $work->message]);

        $draft->refresh();
        $this->assertSame([DraftReports::CREATED, DraftReports::FAILED], array_column($draft->reports, 'status'));
        $this->assertSame('Welcher Zeitraum?', $draft->reports[1]['message']);
        $report = Report::query()->findOrFail($draft->reports[0]['report_id']);
        $this->assertTrue($report->is_shared);
        $this->assertSame($draft->app_id, $report->app_id, 'Gehört zur neuen App.');
        $group = Menu::query()->where('app_id', $draft->app_id)->where('system_key', SystemMenus::REPORTS)->sole();
        $this->assertSame('Auswertungen', $group->getTranslation('label', 'de'), 'Text der Kennung aus lang/.');
        $this->assertSame(['Einnahmen je Kurs'], Menu::query()->where('parent_id', $group->id)->get()->map(fn (Menu $m): string => $m->getTranslation('label', 'de'))->all());

        // Nicht möglich: erneut versuchen startet eine neue Arbeit, danach gelingt sie.
        app(DraftReports::class)->retry($this->admin, $draft, 1);
        $retry = app(WorkService::class)->start(AppDesignerReportsWork::KEY, ['draft_id' => $draft->id], $this->admin, $draft->app_id);
        $this->fake->push($this->report('Anmeldungen je Kurs', 'kurse_anmeldungen', ['kurse_anmeldungen.kurs_id'], [['count', null]], 'table'));
        $this->assertSame(WorkItem::DONE, $runner->advance($retry, 30)->status);
        $this->assertSame([DraftReports::CREATED, DraftReports::CREATED], array_column($draft->refresh()->reports, 'status'));
        $this->assertSame(2, Report::query()->where('app_id', $draft->app_id)->count());
    }

    /** Vorschlag nur in der Sprache der Person (wie im Gespräch): alle anderen Sprachen leer. */
    private function german(array $value): array
    {
        if (array_keys($value) === ['de', 'en', 'fr', 'it']) {
            return ['de' => $value['de'], 'en' => '', 'fr' => '', 'it' => ''];
        }

        return array_map(fn (mixed $v): mixed => is_array($v) ? $this->german($v) : $v, $value);
    }

    /** Übersetzung durch die Attrappe: „EN …“, „FR …“, „IT …“ je Text der Anfrage. */
    private function translation(): \Closure
    {
        return static function (array $messages): array {
            $texts = json_decode(substr((string) end($messages)['content'], strpos((string) end($messages)['content'], 'Texts: ') + 7), true);

            // Je Text seine Art und der Text (B-130).
            return ['translations' => array_map(static fn (string $id, array $entry): array => ['id' => $id, 'de' => $entry['text'], 'en' => 'EN '.$entry['text'], 'fr' => 'FR '.$entry['text'], 'it' => 'IT '.$entry['text']], array_keys($texts), $texts)];
        };
    }

    public function test_labels_drafted_in_one_language_are_translated_in_chunks(): void
    {
        DraftTranslator::$chunk = 10;
        $definition = app(DraftCompiler::class)->compile($this->german($this->courses()))['definition'];
        $this->assertSame('', $definition['tables'][1]['label']['en'] ?? '', 'Im Entwurf nur Deutsch.');

        // In Teilen zu höchstens 10 Texten übersetzt (gleiche Texte einmal).
        foreach (range(1, 5) as $i) {
            $this->fake->push($this->translation());
        }
        $translated = app(DraftTranslator::class)->translate($this->admin, $definition);
        $this->assertGreaterThan(1, count($this->fake->requests), 'Mehrere Teile.');
        $this->assertNull($translated['warning']);

        $app = App::query()->findOrFail($this->installDraft($this->german($this->courses()), $translated['definition'])->app_id);
        $courses = CustomTable::query()->where('name', 'kurse_kurse')->sole();
        $this->assertSame(['Kurse', 'EN Kurse', 'IT Kurse'], [$courses->getTranslation('label', 'de'), $courses->getTranslation('label', 'en'), $courses->getTranslation('label', 'it')]);
        $this->assertSame('FR Titel', $courses->fields()->where('name', 'titel')->sole()->getTranslation('label', 'fr'));
        $this->assertSame('EN Kurse', $app->getTranslation('name', 'en'));
        $this->assertSame('IT Kursbetrieb', Menu::query()->where('app_id', $app->id)->where('label->de', 'Kursbetrieb')->sole()->getTranslation('label', 'it'));
    }

    public function test_texts_in_a_language_unknown_here_are_kept_and_translated_into_the_active_ones(): void
    {
        // Eine Übersetzung erkennt man an der Form der Schlüssel (B-194 E3): Spanisch ist hier Quelle, nicht Fremdkörper.
        $this->fake->push($this->translation());
        $definition = ['app' => ['name' => ['es' => 'Ventas'], 'icon' => ['name' => 'kein-text']], 'tables' => [], 'menus' => []];

        $result = app(DraftTranslator::class)->translate($this->admin, $definition);

        $this->assertNull($result['warning']);
        $this->assertSame(['es' => 'Ventas', 'de' => 'Ventas', 'en' => 'EN Ventas', 'fr' => 'FR Ventas', 'it' => 'IT Ventas'], $result['definition']['app']['name']);
    }

    public function test_report_menu_entries_are_translated_and_groups_apart_from_tables_b130(): void
    {
        // Gruppe und Tabelle heissen beide „Kurse“: je Art ein eigener Text an die KI, eigene Übersetzung.
        $proposal = $this->german($this->courses(['menus' => [
            ['label' => $this->t('Kurse'), 'icon' => 'calendar', 'tables' => ['kurse_kurse', 'kurse_anmeldungen']],
            ['label' => $this->t('Stammdaten'), 'icon' => 'archive-box', 'tables' => ['kurse_teilnehmende']],
        ]]));
        $this->fake->push(static function (array $messages): array {
            $content = (string) end($messages)['content'];
            $texts = json_decode(substr($content, strpos($content, 'Texts: ') + 7), true);

            return ['translations' => array_map(static function (string $id, array $entry): array {
                $en = ($entry['kind'] === 'menu group' ? 'EN Bereich ' : 'EN ').$entry['text'];

                return ['id' => $id, 'de' => $entry['text'], 'en' => $en, 'fr' => 'FR '.$entry['text'], 'it' => 'IT '.$entry['text']];
            }, array_keys($texts), $texts)];
        });
        $translated = app(DraftTranslator::class)->translate($this->admin, app(DraftCompiler::class)->compile($proposal)['definition'], array_column(DraftReports::fromProposal($proposal), 'title'));
        $this->assertNull($translated['warning']);
        $draft = $this->installDraft($proposal, $translated['definition'], $translated['report_labels']);

        $sent = (string) end($this->fake->requests[0]['messages'])['content'];
        $this->assertStringContainsString('{"kind":"table","text":"Kurse"}', $sent);
        $this->assertStringContainsString('{"kind":"menu group","text":"Kurse"}', $sent);
        $this->assertStringContainsString('{"kind":"report","text":"Einnahmen je Kurs"}', $sent, 'Titel der Auswertungen in derselben Anfrage.');
        $this->assertCount(1, $this->fake->requests, 'Kein eigener Aufruf für die Auswertungen.');

        $appId = (int) $draft->app_id;
        $this->assertSame('EN Kurse', CustomTable::query()->where('name', 'kurse_kurse')->sole()->getTranslation('label', 'en'));
        $this->assertSame('EN Bereich Kurse', Menu::query()->where('app_id', $appId)->whereNull('parent_id')->where('label->de', 'Kurse')->sole()->getTranslation('label', 'en'));

        // Die Auswertung entsteht nach dem Installieren; ihr Menüeintrag trägt die Übersetzungen.
        $this->fake->push($this->report('Einnahmen je Kurs', 'kurse_anmeldungen', ['kurse_anmeldungen.kurs_id'], [['sum', 'kurse_anmeldungen.betrag']]));
        app(DraftReports::class)->next($this->admin, $draft->refresh());
        $entry = Menu::query()->where('app_id', $appId)->where('route', ReportResource::VIEW_ROUTE)->sole();
        $this->assertSame(['Einnahmen je Kurs', 'EN Einnahmen je Kurs', 'FR Einnahmen je Kurs', 'IT Einnahmen je Kurs'], array_map(fn (string $l): string => $entry->getTranslation('label', $l), ['de', 'en', 'fr', 'it']));
    }

    public function test_translation_failure_leaves_the_definition_untranslated_with_a_warning(): void
    {
        // Zweimal unvollständig: kein weiterer Versuch, die Definition kommt unübersetzt zurück.
        $this->fake->push(['translations' => []])->push(['translations' => []]);
        $translated = app(DraftTranslator::class)->translate($this->admin, app(DraftCompiler::class)->compile($this->german($this->courses()))['definition']);
        $app = App::query()->findOrFail($this->installDraft($this->german($this->courses()), $translated['definition'])->app_id);

        $this->assertStringStartsWith('Die Bezeichnungen konnten nicht übersetzt werden', (string) $translated['warning']);
        $this->assertTrue($app->is_active);
        $this->assertSame('Kurse', CustomTable::query()->where('name', 'kurse_kurse')->sole()->getTranslation('label', 'en'), 'Ohne Übersetzung gilt die Vorgabesprache.');
    }
}
