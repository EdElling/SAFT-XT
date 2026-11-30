<?php

declare(strict_types=1);

namespace Tests\Feature\DynamicData;

use App\Apps\Backup\AppBackupFormat;
use App\Apps\Backup\AppBackups;
use App\Apps\Backup\AppRestores;
use App\Apps\Definition\AppDefinition;
use App\Apps\Definition\AppDefinitionValidator;
use App\Apps\Definition\DefinitionParts;
use App\Documents\Templates\TemplateChecker;
use App\Documents\Templates\TemplateRenderer;
use App\DynamicData\Assistant\TableProposalSchema;
use App\DynamicData\Import\RecordImporter;
use App\DynamicData\Rules\MeDefault;
use App\DynamicData\Validation\RecordChecker;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Filament\Pages\DynamicDataPage;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\Report;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Plugins\Api\DataTable;
use App\Reports\Editor\FieldCatalog;
use App\Reports\ReportDefinition;
use App\Reports\ReportDescriber;
use App\Reports\ReportResult;
use App\Reports\ReportRunner;
use App\Reports\ValueFormatter;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * B-020 Z1b: das Benutzer-Feld in Import, Prüfung beim Schreiben, Auswertungen, Dokumenten, App-Definition, KI und
 * Sicherung (Nr. 31, Nr. 40).
 */
class UserFieldEverywhereTest extends DynamicDataTestCase
{
    private App $saftApp;

    private CustomTable $auftraege;

    private User $admin;

    private User $zoe;

    private User $anna;

    private User $fremd;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');

        $this->saftApp = self::ensureTestApp();
        $this->auftraege = $this->service()->createTable(['app_id' => $this->saftApp->id, 'name' => 'auftraege', 'label' => 'Aufträge', 'export_enabled' => true], [
            ['name' => 'titel', 'label' => 'Titel', 'type' => 'string', 'is_required' => true],
            ['name' => 'betrag', 'label' => 'Betrag', 'type' => 'decimal', 'options' => ['precision' => 12, 'scale' => 2]],
            ['name' => 'verantwortlich', 'label' => 'Verantwortlich', 'type' => 'user', 'is_required' => true, 'options' => [MeDefault::OPTION => true]],
        ]);

        $role = Role::query()->create(['name' => 'Team', 'guard_name' => 'web', 'app_id' => $this->saftApp->id]);
        $this->admin = $this->superAdmin();
        // Zoe hat die kleinere ID: Nach der ID sortiert stünde sie vor Anna.
        $this->zoe = User::factory()->create(['name' => 'Zoe Zimmer', 'email' => 'zoe@example.com'])->assignRole($role);
        $this->anna = User::factory()->create(['name' => 'Anna Admin', 'email' => 'anna@example.com'])->assignRole($role);
        $this->fremd = User::factory()->create(['name' => 'Fritz Fremd', 'email' => 'fritz@example.com']);
        $this->actingAs($this->admin);
    }

    private function create(string $titel, ?User $user, string $betrag = '10.00'): DynamicRecord
    {
        return app(RecordWriter::class)->create($this->auftraege->fresh(), ['titel' => $titel, 'betrag' => $betrag, 'verantwortlich' => $user?->id], WriteOptions::ui());
    }

    private function csv(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'saft-test-');
        file_put_contents($path, $content);

        return $path;
    }

    // --- Import (Z1b-a) ------------------------------------------------------------------

    public function test_import_finds_users_by_email_or_unique_name_of_the_app(): void
    {
        $twin = User::factory()->create(['name' => 'Zoe Zimmer', 'email' => 'zoe2@example.com'])->assignRole(Role::query()->where('name', 'Team')->sole());
        $path = $this->csv("Titel;Verantwortlich\nA;zoe@example.com\nB;anna admin\nC;Zoe Zimmer\nD;Fritz Fremd\nE;niemand@example.com\nF;\n");

        $analysis = app(RecordImporter::class)->analyze($this->auftraege, $path, 'auftraege.csv');
        $text = implode("\n", $analysis->messages);

        $this->assertSame(['Titel', 'Verantwortlich'], $analysis->columns);
        $this->assertSame([], $analysis->missingRequired, 'Pflichtfeld mit Vorbelegung füllt SAFT.');
        $this->assertSame(3, $analysis->errorCount, $text);
        $this->assertStringContainsString('Zeile 4', $text);
        $this->assertStringContainsString('„Zoe Zimmer“ passt auf mehrere Benutzer', $text);
        $this->assertStringContainsString('„Fritz Fremd“ hat keine Rolle in dieser App', $text);
        $this->assertStringContainsString('Keinen Benutzer „niemand@example.com“', $text);
        unset($twin);

        $item = $this->importRecords($this->auftraege, $this->csv("Titel;Verantwortlich\nA;ZOE@example.com\nB;Anna Admin\nF;\n"), 'auftraege.csv');
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame(
            ['A' => $this->zoe->id, 'B' => $this->anna->id, 'F' => $this->admin->id],
            DynamicRecord::forTable($this->auftraege)->newQuery()->orderBy('titel')->pluck('verantwortlich', 'titel')->map(static fn (mixed $id): int => (int) $id)->all(),
            'Leer mit Vorbelegung: die importierende Person.',
        );
    }

    public function test_an_export_can_be_imported_again(): void
    {
        Storage::fake('local');
        $this->create('Export', $this->anna);
        $download = Livewire::test(DynamicDataPage::class, ['table' => 'auftraege'])->callAction(TestAction::make('export_csv')->table())->effects['download'] ?? null;
        $this->assertNotNull($download);
        $path = $this->csv((string) base64_decode($download['content']));

        $this->assertStringContainsString('Anna Admin', (string) file_get_contents($path));
        DynamicRecord::forTable($this->auftraege)->newQuery()->delete();

        $item = $this->importRecords($this->auftraege, $path, 'auftraege.csv');
        $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
        $this->assertSame($this->anna->id, (int) DynamicRecord::forTable($this->auftraege)->newQuery()->value('verantwortlich'));
    }

    // --- Prüfung beim Schreiben (Z1b-b) --------------------------------------------------

    public function test_checker_requires_an_existing_user_only_for_a_changed_value(): void
    {
        $checker = app(RecordChecker::class);
        $record = $this->create('A', $this->zoe);
        $messages = fn (array $values, ?DynamicRecord $existing = null): array => array_column($checker->check($this->auftraege->fresh(), $values, $existing, references: true), 1);

        $this->assertSame([], $messages(['titel' => 'B', 'verantwortlich' => $this->fremd->id]), 'Die Rolle der App wird nicht erzwungen.');
        $this->assertSame(['Keinen Benutzer „999999“ gefunden (E-Mail oder Name).'], $messages(['titel' => 'B', 'verantwortlich' => 999999]));
        $this->assertNotSame([], $messages(['titel' => 'B', 'verantwortlich' => 'abc']));

        $this->zoe->delete();
        $checker = app()->make(RecordChecker::class);
        $this->assertSame([], array_column($checker->check($this->auftraege->fresh(), ['verantwortlich' => $record->getAttribute('verantwortlich')], $record->fresh(), references: true), 1), 'Unverändert bleibt gültig, auch gelöscht.');

        // Plugin-API: derselbe Weg.
        try {
            (new DataTable($this->auftraege->fresh()))->create(['titel' => 'Plugin', 'verantwortlich' => 999999]);
            $this->fail('Unbekannter Benutzer erwartet abgelehnt.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('999999', $e->getMessage());
        }
    }

    // --- Auswertungen (Nr. 31) -----------------------------------------------------------

    public function test_report_groups_by_name_filters_by_me_and_describes_in_words(): void
    {
        $this->create('Z1', $this->zoe, '10.00');
        $this->create('A1', $this->anna, '100.00');
        $this->create('A2', $this->anna, '50.00');
        $field = $this->fieldId('auftraege', 'verantwortlich');
        $definition = [
            'base' => $this->auftraege->id,
            'fields' => [$this->ref('wer', 'verantwortlich'), $this->ref('betrag', 'betrag')],
            'groups' => ['wer'],
            'measures' => [['key' => 'n', 'field' => null, 'agg' => 'count'], ['key' => 's', 'field' => 'betrag', 'agg' => 'sum']],
        ];
        $result = $this->report($definition);
        $names = fn (ReportResult $r): array => array_map(fn (array $row): string => app(ValueFormatter::class)->format($row['wer'], $r->column('wer')), $r->rows);

        $this->assertSame(['Anna Admin', 'Zoe Zimmer'], $names($result), 'Nach Namen, nicht nach Benutzer-ID.');
        $this->assertSame([2, 1], array_column($result->rows, 'n'));
        $this->assertSame([150.0, 10.0], array_column($result->rows, 's'));

        $titles = fn (string $op, mixed $value, User $as): array => array_column(app(ReportRunner::class)->run(ReportDefinition::fromArray([
            'base' => $this->auftraege->id,
            'fields' => [$this->ref('titel', 'titel'), $this->ref('wer', 'verantwortlich')],
            'show' => ['titel'],
            'filters' => [['field' => 'wer', 'op' => $op, 'value' => $value]],
            'sort' => [['key' => 'titel', 'dir' => 'asc']],
        ]), $as)->rows, 'titel');

        $this->assertSame(['A1', 'A2'], $titles('eq', $this->anna->id, $this->admin));
        $this->assertSame([], $titles('is_me', null, $this->admin));
        $this->zoe->givePermissionTo('data.auftraege.view');
        $this->assertSame(['Z1'], $titles('is_me', null, $this->zoe));

        $sentence = app(ReportDescriber::class)->describe(app(ReportRunner::class)->resolve(ReportDefinition::fromArray([
            'base' => $this->auftraege->id,
            'fields' => [$this->ref('titel', 'titel'), $this->ref('wer', 'verantwortlich')],
            'show' => ['titel'],
            'filters' => [['field' => 'wer', 'op' => 'eq', 'value' => $this->anna->id]],
        ]), $this->admin));
        $this->assertStringContainsString('Verantwortlich gleich „Anna Admin“', $sentence);

        // Im Katalog als Person; der KI-Assistent bekommt den Typ, nie Namen.
        $this->assertContains(':'.$field, array_column(app(FieldCatalog::class)->entries($this->auftraege->id, $this->admin), 'ref'));
        $structure = app(FieldCatalog::class)->structure($this->admin, true);
        $fields = collect(collect($structure)->firstWhere('label', 'Aufträge')['fields'])->keyBy('id');
        $this->assertSame('person', $fields[$field]['type']);
        $this->assertStringNotContainsString('Anna', (string) json_encode($structure));
    }

    // --- Dokumente (Z1b-c) ---------------------------------------------------------------

    public function test_document_shows_the_name_and_the_email(): void
    {
        $template = DocumentTemplate::query()->create([
            'app_id' => $this->saftApp->id,
            'custom_table_id' => $this->auftraege->id,
            'name' => 'Auftrag',
            'recipient' => '{{verantwortlich}}',
            'body' => '<p>{{titel}}: {{verantwortlich}} &lt;{{verantwortlich.email}}&gt;</p>',
            'file_name' => 'Auftrag-{{titel}}',
        ]);
        $check = app(TemplateChecker::class);

        $this->assertSame([], $check->check($this->auftraege, $template->body, $template->recipient, $template->file_name)['errors']);
        $this->assertNotSame([], $check->check($this->auftraege, '{{verantwortlich.name}}', '', '')['errors'], 'Hinter einem Benutzer-Feld nur .email.');

        $record = $this->create('A1', $this->anna);
        $this->assertStringContainsString('A1: Anna Admin &lt;anna@example.com&gt;', app(TemplateRenderer::class)->render($template, $record->fresh(), $this->admin)->html);

        $id = $this->anna->id;
        $this->anna->delete();
        app()->forgetScopedInstances();
        $this->assertStringContainsString('A1: '.__('data.users.deleted', ['id' => $id]).' &lt;&gt;', app(TemplateRenderer::class)->render($template, $record->fresh(), $this->admin)->html);
    }

    // --- App-Definition (Z1b-d, Z1b-e) ---------------------------------------------------

    public function test_app_definition_has_the_type_saft_min_and_no_user_ids(): void
    {
        $this->create('A1', $this->anna);
        $report = Report::create(['name' => 'Meine', 'owner_id' => $this->admin->id, 'app_id' => $this->saftApp->id, 'definition' => ReportDefinition::fromArray([
            'base' => $this->auftraege->id,
            'fields' => [$this->ref('titel', 'titel'), $this->ref('wer', 'verantwortlich')],
            'show' => ['titel'],
            'filters' => [
                ['field' => 'wer', 'op' => 'is_me', 'value' => null],
                ['field' => 'wer', 'op' => 'in', 'value' => [$this->anna->id]],
            ],
        ])->toArray()]);

        $this->assertSame(['is_me'], array_column(app(DefinitionParts::class)->report($report)['definition']['filters'], 'op'), 'Benutzer-IDs gehören nicht ins Paket.');

        $definition = app(AppDefinition::class)->build($this->saftApp->fresh(), user: $this->admin);
        $field = collect(collect($definition['tables'])->firstWhere('name', 'auftraege')['fields'])->firstWhere('name', 'verantwortlich');
        $this->assertSame('user', $field['type']);
        $this->assertSame([MeDefault::OPTION => true], $field['options']);
        $this->assertSame('0.12.0', $definition['app']['saft_min']);
        $this->assertStringNotContainsString('anna@example.com', (string) json_encode($definition));

        $validator = app(AppDefinitionValidator::class);
        $this->assertSame([], $validator->errors($definition), 'Eigene Definition ist gültig, auch bevor saft.version nachgeführt ist.');
        $definition['app']['saft_min'] = '99.0.0';
        $this->assertStringContainsString('braucht SAFT 99.0.0', implode(' ', app(AppDefinitionValidator::class)->errors($definition)));

        // Ohne Benutzer-Feld keine Mindestversion.
        $field = $this->service()->updateField($this->auftraege->fields()->where('name', 'verantwortlich')->sole(), ['is_active' => false]);
        $this->service()->dropField($field, 'verantwortlich');
        $this->assertArrayNotHasKey('saft_min', app(AppDefinition::class)->build($this->saftApp->fresh(), user: $this->admin)['app']);
    }

    // --- KI (Z1b.7) ----------------------------------------------------------------------

    public function test_assistant_may_propose_a_user_field_without_unique_or_sort(): void
    {
        $this->assertContains('user', TableProposalSchema::field()['properties']['type']['enum']);

        $form = TableProposalSchema::toFormField(['name' => 'leitung', 'label' => ['de' => 'Leitung'], 'type' => 'user', 'unique' => true, 'sortable' => true, 'searchable' => true]);
        $this->assertSame(['user', [], false, false, true], [$form['type'], $form['options'], $form['is_unique'], $form['is_sortable'], $form['is_searchable']]);
    }

    // --- Sicherung (Nr. 34) --------------------------------------------------------------

    public function test_backup_and_restore_keep_the_user_id_without_prefill(): void
    {
        $storage = sys_get_temp_dir().'/saft-user-restore-'.uniqid();
        $this->app->useStoragePath($storage);
        Storage::fake('local');

        try {
            $a = $this->create('A1', $this->anna);
            $b = $this->create('B1', $this->zoe);
            $file = (string) app(AppBackups::class)->run($this->saftApp, AppBackupFormat::MANUAL, $this->admin)->result['backup'];

            $this->assertContains(['name' => 'verantwortlich', 'field' => (string) $this->auftraege->fields()->where('name', 'verantwortlich')->value('uuid'), 'type' => 'user'], AppBackupFormat::columns($this->auftraege->fresh('fields')));

            app(RecordWriter::class)->update($a->fresh(), ['verantwortlich' => $this->zoe->id], WriteOptions::ui());
            app(RecordWriter::class)->delete($b->fresh());

            $item = app(AppRestores::class)->run($this->saftApp, $file, false, user: $this->admin);

            $this->assertSame(WorkItem::DONE, $item->status, (string) $item->message);
            $this->assertSame(
                ['A1' => $this->anna->id, 'B1' => $this->zoe->id],
                DynamicRecord::forTable($this->auftraege)->newQuery()->orderBy('titel')->pluck('verantwortlich', 'titel')->map(static fn (mixed $id): int => (int) $id)->all(),
                'Zurückgeholt mit dem Benutzer der Sicherung, nicht mit der wiederherstellenden Person.',
            );
        } finally {
            File::deleteDirectory($storage);
        }
    }

    // --- Hilfen --------------------------------------------------------------------------

    /** @param  array<string, mixed>  $definition */
    private function report(array $definition): ReportResult
    {
        return app(ReportRunner::class)->run(ReportDefinition::fromArray($definition), $this->admin);
    }

    /** @return array<string, mixed> */
    private function ref(string $key, string $field): array
    {
        return ['key' => $key, 'path' => [], 'field' => $this->fieldId('auftraege', $field), 'bucket' => null, 'label' => null];
    }
}
