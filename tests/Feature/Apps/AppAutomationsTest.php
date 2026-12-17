<?php

declare(strict_types=1);

namespace Tests\Feature\Apps;

use App\Apps\Definition\AppDefinition;
use App\Apps\Definition\AppDefinitionValidator;
use App\Apps\Definition\AppInstaller;
use App\Apps\Definition\DefinitionAutomations;
use App\Apps\Update\ChangeExecutor;
use App\Apps\Update\ChangePlanner;
use App\Apps\Update\ChangeStep;
use App\DynamicData\CustomTableLookup;
use App\DynamicData\Write\RecordWriter;
use App\Models\App;
use App\Models\AppBaseline;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Processes\ProcessApproval;
use Illuminate\Support\Str;
use Tests\Concerns\FakesDatabaseBackup;
use Tests\Feature\Processes\ProcessTestCase;

/**
 * Regeln, Läufe und Prozesse im App-Paket (B-142 P5.1, ARCHITECTURE Nr. 97): Export nur der freigegebenen Version,
 * Installieren inaktiv und ohne Freigabe (auch als Kopie mit umgeschriebenen Schlüsseln, Tabellen, Aufrufen, Rollen und
 * Startrechten), vergebener Schlüssel als Hinderungsgrund, Aktualisieren als Entwurf, Entfernen nur ohne offene Instanzen.
 */
class AppAutomationsTest extends ProcessTestCase
{
    use FakesDatabaseBackup;

    private App $salesApp;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('de');
        $this->salesApp = App::query()->findOrFail($this->table()->app_id);
        $this->salesApp->update(['prefix' => 'rg', 'version' => '1.0']);

        $role = Role::query()->create(['name' => 'Buchhaltung', 'guard_name' => 'web', 'app_id' => $this->salesApp->id]);
        $dunning = $this->define($this->dunning(['steps' => $this->dunningSteps()]));
        $this->automation($this->checker());
        $this->automation($this->caller());
        $this->automation([...$this->checker(), 'key' => 'entwurf'], approve: false);
        $role->givePermissionTo($dunning->runPermission());
    }

    public function test_the_export_holds_the_approved_version_of_each_definition_and_names_the_others(): void
    {
        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);

        $this->assertSame([], app(AppDefinitionValidator::class)->errors($definition));
        $this->assertEqualsCanonicalizing(['mahnlauf', 'pruefen', 'aufrufer'], array_column($definition['automations'], 'name'));
        $this->assertSame('0.18.0', $definition['app']['saft_min']);
        $this->assertSame(['entwurf'], DefinitionAutomations::skipped($this->salesApp));

        $mahnlauf = collect($definition['automations'])->firstWhere('name', 'mahnlauf');
        $definitionModel = ProcessDefinition::query()->where('key', 'mahnlauf')->sole();
        $this->assertSame([(string) $definitionModel->uuid, 'run', ['de' => 'Mahnlauf', 'en' => 'Dunning run']], [$mahnlauf['key'], $mahnlauf['kind'], $mahnlauf['label']]);
        $this->assertArrayNotHasKey('key', $mahnlauf['document'], 'Der fachliche Schlüssel steht als name, nicht im Dokument.');

        // Ein neuer Entwurf ändert den Export nicht: Ins Paket geht die freigegebene Version.
        $definitionModel->revise($this->dunning(['steps' => $this->dunningSteps(), 'params' => [['name' => 'stichtag', 'type' => 'date', 'default' => 'today()']]]), $this->admin->id);
        $again = collect(app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin)['automations'])->firstWhere('name', 'mahnlauf');
        $this->assertCount(2, $again['document']['params']);

        // Ohne den Teil keine Automatisierungen und kein saft_min dafür.
        $without = app(AppDefinition::class)->build($this->salesApp, AppDefinition::designParts(), $this->admin);
        $this->assertSame([], $without['automations']);
    }

    public function test_a_copy_installs_them_inactive_with_prefixed_keys_tables_calls_roles_and_rights(): void
    {
        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);
        $installer = app(AppInstaller::class);
        $analysis = $installer->analyze($definition, ['name' => 'Kopie', 'prefix' => 'neu']);
        $this->assertSame([], $analysis->blockers);
        $this->assertSame(3, $analysis->counts['automations']);

        $copy = $installer->install($definition, ['name' => 'Kopie', 'prefix' => 'neu'], $this->admin);
        $created = ProcessDefinition::query()->where('app_id', $copy->id)->get()->keyBy('key');

        $this->assertEqualsCanonicalizing(['neu_mahnlauf', 'neu_pruefen', 'neu_aufrufer'], $created->keys()->all());
        $this->assertTrue($created->every(static fn (ProcessDefinition $d): bool => ! $d->is_active && $d->current_version === null && $d->versions()->count() === 1));
        $this->assertNotContains((string) ProcessDefinition::query()->where('key', 'mahnlauf')->value('uuid'), $created->pluck('uuid')->all(), 'Neue Schlüssel.');

        $run = $created['neu_mahnlauf']->latestVersion()?->document() ?? [];
        $this->assertSame(['neu_mahnlauf', 'neu_rechnungen'], [$run['key'], $run['steps'][0]['table']]);
        $this->assertSame(['role' => 'Buchhaltung-neu'], $run['steps'][2]['do'][1]['then'][0]['to'], 'Rollen folgen dem vergebenen Namen.');
        $this->assertSame('neu_pruefen', ($created['neu_aufrufer']->latestVersion()?->document() ?? [])['steps'][0]['process']);

        $role = Role::query()->where('app_id', $copy->id)->sole();
        $this->assertSame('Buchhaltung-neu', $role->name);
        $this->assertTrue($role->hasPermissionTo('processes.run.neu_mahnlauf'), 'Das Startrecht entsteht vor der Rolle.');
        $this->assertSame([], $installer->notes());

        // Die Dokumente sind in der Kopie gültig: Freigeben gelingt, auch der Aufruf des Prozesses der Kopie.
        foreach (['neu_pruefen', 'neu_aufrufer', 'neu_mahnlauf'] as $key) {
            app(ProcessApproval::class)->approve($created[$key]->latestVersion(), $this->admin);
        }

        $this->assertSame(1, $created['neu_aufrufer']->refresh()->current_version);
    }

    public function test_a_key_taken_by_another_app_blocks_the_installation(): void
    {
        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);
        $definition['app']['key'] = (string) Str::uuid();

        $blockers = app(AppInstaller::class)->analyze($definition)->blockers;

        $this->assertContains(__('apps.install.errors.automation_exists', ['name' => 'mahnlauf', 'app' => $this->salesApp->displayName()]), $blockers);
    }

    public function test_an_update_takes_a_new_document_as_draft_and_removes_only_without_open_instances(): void
    {
        $this->fakeDatabaseBackup();
        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);
        $copy = app(AppInstaller::class)->install($definition, ['name' => 'Kopie', 'prefix' => 'neu'], $this->admin);
        $copy->update(['is_active' => true]);
        $created = ProcessDefinition::query()->where('app_id', $copy->id)->get()->keyBy('key');

        foreach (['neu_pruefen', 'neu_mahnlauf'] as $key) {
            app(ProcessApproval::class)->approve($created[$key]->latestVersion(), $this->admin);
        }

        // Offene Instanz von „pruefen“ (wartet eine Stunde) sperrt das Löschen.
        app(CustomTableLookup::class)->forget();
        $invoice = app(RecordWriter::class)->create(app(CustomTableLookup::class)->byName('neu_rechnungen'), ['nummer' => 'K-1', 'mahnstufe' => 0]);
        $open = $this->start($created['neu_pruefen']->refresh(), ['rechnung' => (int) $invoice->id]);
        $this->assertContains($open->status, ProcessInstance::OPEN);

        // Paket 1.1: Mahnlauf mit anderer Gebühr, „pruefen“ entfernt; „aufrufer“ unverändert, aber lokal umbenannt.
        $package = (array) AppBaseline::query()->where('app_id', $copy->id)->latest('id')->firstOrFail()->definition;
        $package['app']['version'] = '1.1';
        $package['automations'] = array_values(array_filter(array_map(static function (array $a): array {
            if ($a['name'] === 'neu_mahnlauf') {
                $a['document']['params'][1]['default'] = '7';
            }

            return $a;
        }, $package['automations']), static fn (array $a): bool => $a['name'] !== 'neu_pruefen'));
        $created['neu_aufrufer']->update(['name' => ['de' => 'Aufrufer (eigener Name)']]);

        $plan = app(ChangePlanner::class)->plan($copy, $package, $this->admin);
        $steps = collect($plan->steps)->where('kind', 'automation');
        $update = $steps->firstWhere('id', 'automation:'.$created['neu_mahnlauf']->uuid);
        $this->assertNotNull($update);
        $this->assertContains(__('apps.update.notes.automation_draft'), $update->notes);
        $this->assertTrue($update->preselected());
        $this->assertNull($steps->firstWhere('key', (string) $created['neu_aufrufer']->uuid), 'Nur lokal geändert: bleibt ohne Schritt.');

        $deactivate = $steps->firstWhere('id', 'automation:'.$created['neu_pruefen']->uuid.':deactivate');
        $delete = $steps->firstWhere('id', 'automation:'.$created['neu_pruefen']->uuid.':delete');
        $this->assertSame([ChangeStep::DEACTIVATE, true], [$deactivate?->action, $deactivate?->preselected()]);
        $this->assertSame(trans_choice('apps.update.notes.automation_open', 1, ['count' => 1]), $delete?->blocked);

        app(ChangeExecutor::class)->apply($copy, $plan, $plan->preselected(), false, $this->admin);

        $mahnlauf = $created['neu_mahnlauf']->refresh();
        $this->assertSame([1, 2, true], [$mahnlauf->current_version, $mahnlauf->latestVersion()?->version, $mahnlauf->is_active], 'Entwurf, die freigegebene läuft weiter.');
        $this->assertSame('7', ($mahnlauf->latestVersion()?->document() ?? [])['params'][1]['default']);
        $this->assertFalse($created['neu_pruefen']->refresh()->is_active);
        $this->assertSame('Aufrufer (eigener Name)', $created['neu_aufrufer']->refresh()->getTranslation('name', 'de'));

        // Derselbe Stand noch einmal: Der übernommene Entwurf ist keine eigene Änderung.
        $again = app(ChangePlanner::class)->plan($copy->refresh(), $package, $this->admin);
        $this->assertNull(collect($again->steps)->firstWhere('id', 'automation:'.$mahnlauf->uuid));
        $this->assertNull(collect($again->steps)->firstWhere('id', 'automation:'.$mahnlauf->uuid.':conflict'));
    }

    /** Ein Bestandteil aus v0.19.0 im Dokument hebt saft_min (B-293, Nr. 109); erkannt an der freigegebenen Version. */
    public function test_a_manual_start_in_an_approved_document_raises_saft_min(): void
    {
        $this->automation([
            'format' => 'saft-process/1', 'kind' => 'process', 'key' => 'freigabe',
            'trigger' => ['on' => 'record', 'table' => 'rechnungen', 'manual' => true],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'notify']],
            'steps' => [['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true], 'title' => ['de' => 'Hallo']]],
        ]);

        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);

        $this->assertContains('freigabe', array_column($definition['automations'], 'name'));
        $this->assertSame('0.19.0', $definition['app']['saft_min']);
        $this->assertSame([], app(AppDefinitionValidator::class)->errors($definition), 'Die eigene Fassung versteht ihr Paket.');
    }

    /** Gruppen der Läufe und Prozesse im Paket (B-273 W3, Nr. 107): Export, Prüfung, Kopie mit neuen Schlüsseln. */
    public function test_groups_travel_with_the_automations_and_get_new_keys_in_a_copy(): void
    {
        $group = ProcessGroup::query()->create(['app_id' => $this->salesApp->id, 'name' => ['de' => 'Fakturierung', 'en' => 'Billing'], 'sort_order' => 3]);
        ProcessDefinition::query()->where('key', 'mahnlauf')->sole()->update(['process_group_id' => $group->id]);

        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);

        $this->assertSame([], app(AppDefinitionValidator::class)->errors($definition));
        $this->assertSame([['key' => (string) $group->uuid, 'name' => ['de' => 'Fakturierung', 'en' => 'Billing'], 'description' => null, 'sort_order' => 3]], $definition['automation_groups']);
        $this->assertSame((string) $group->uuid, collect($definition['automations'])->firstWhere('name', 'mahnlauf')['group']);
        $this->assertArrayNotHasKey('group', collect($definition['automations'])->firstWhere('name', 'pruefen'), 'Ohne Gruppe keine Angabe.');
        $this->assertSame('0.19.0', $definition['app']['saft_min']);
        $this->assertArrayNotHasKey('automation_groups', app(AppDefinition::class)->build($this->salesApp, AppDefinition::designParts(), $this->admin));

        $broken = $definition;
        $broken['automations'][0]['group'] = (string) Str::uuid();
        $this->assertNotSame([], app(AppDefinitionValidator::class)->errors($broken), 'Eine unbekannte Gruppe lehnt die Prüfung ab.');

        $copy = app(AppInstaller::class)->install($definition, ['name' => 'Kopie', 'prefix' => 'neu'], $this->admin);
        $copied = ProcessGroup::query()->where('app_id', $copy->id)->sole();

        $this->assertNotSame((string) $group->uuid, (string) $copied->uuid);
        $this->assertSame(['Fakturierung', 3], [$copied->getTranslation('name', 'de'), $copied->sort_order]);
        $this->assertSame($copied->id, ProcessDefinition::query()->where('key', 'neu_mahnlauf')->value('process_group_id'));
        $this->assertNull(ProcessDefinition::query()->where('key', 'neu_pruefen')->value('process_group_id'));
    }

    public function test_group_start_rights_travel_with_the_roles_and_follow_the_group_in_a_copy(): void
    {
        $group = ProcessGroup::query()->create(['app_id' => $this->salesApp->id, 'name' => ['de' => 'Fakturierung'], 'sort_order' => 1]);
        Role::query()->where('app_id', $this->salesApp->id)->sole()->givePermissionTo($group->startPermission());

        $definition = app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin);
        $permissions = $definition['roles'][0]['permissions'];

        $this->assertSame([], app(AppDefinitionValidator::class)->errors($definition));
        $this->assertContains($group->startPermission(), $permissions);
        $sorted = $permissions;
        sort($sorted);
        $this->assertSame($sorted, $permissions, 'Rechte sortiert.');
        $without = app(AppDefinition::class)->build($this->salesApp, array_values(array_diff(AppDefinition::PARTS, ['automations'])), $this->admin);
        $this->assertNotContains($group->startPermission(), $without['roles'][0]['permissions'], 'Ohne Gruppen kein Gruppenrecht.');

        $broken = $definition;
        $broken['roles'][0]['permissions'][] = ProcessGroup::START_PERMISSION_PREFIX.Str::uuid();
        $this->assertNotSame([], app(AppDefinitionValidator::class)->errors($broken), 'Recht einer unbekannten Gruppe lehnt die Prüfung ab.');

        $copy = app(AppInstaller::class)->install($definition, ['name' => 'Kopie', 'prefix' => 'neu'], $this->admin);
        $copied = ProcessGroup::query()->where('app_id', $copy->id)->sole();
        $role = Role::query()->where('app_id', $copy->id)->sole();

        $this->assertTrue($role->hasPermissionTo($copied->startPermission()), 'Das Gruppenrecht folgt dem neuen Schlüssel.');
        $this->assertFalse($role->hasPermissionTo($group->startPermission()));
    }

    public function test_an_update_creates_changes_and_removes_groups_and_moves_definitions(): void
    {
        $this->fakeDatabaseBackup();
        $group = ProcessGroup::query()->create(['app_id' => $this->salesApp->id, 'name' => ['de' => 'Fakturierung'], 'sort_order' => 1]);
        ProcessDefinition::query()->where('key', 'mahnlauf')->sole()->update(['process_group_id' => $group->id]);
        $copy = app(AppInstaller::class)->install(app(AppDefinition::class)->build($this->salesApp, AppDefinition::PARTS, $this->admin), ['name' => 'Kopie', 'prefix' => 'neu'], $this->admin);
        $copy->update(['is_active' => true]);
        $old = ProcessGroup::query()->where('app_id', $copy->id)->sole();

        // Paket 1.1: Gruppe umbenannt und durch eine neue ersetzt, „pruefen“ in die neue Gruppe.
        $package = (array) AppBaseline::query()->where('app_id', $copy->id)->latest('id')->firstOrFail()->definition;
        $package['app']['version'] = '1.1';
        $new = (string) Str::uuid();
        $package['automation_groups'] = [['key' => $new, 'name' => ['de' => 'Prüfungen'], 'description' => ['de' => 'Kontrollen'], 'sort_order' => 2]];
        $package['automations'] = array_map(static function (array $a) use ($new): array {
            unset($a['group']);

            return $a['name'] === 'neu_pruefen' ? [...$a, 'group' => $new] : $a;
        }, $package['automations']);

        // Die Rolle bekommt das Startrecht der neuen Gruppe (B-273 W4): Gruppen entstehen vor den Rollen.
        $package['roles'][0]['permissions'][] = ProcessGroup::START_PERMISSION_PREFIX.$new;
        sort($package['roles'][0]['permissions']);

        $plan = app(ChangePlanner::class)->plan($copy, $package, $this->admin);
        $steps = collect($plan->steps);
        $this->assertSame(ChangeStep::CREATE, $steps->firstWhere('id', 'automation_group:'.$new)?->action);
        $this->assertSame(ChangeStep::DELETE, $steps->firstWhere('id', 'automation_group:'.$old->uuid.':delete')?->action);
        $this->assertTrue($steps->firstWhere('id', 'automation_group:'.$old->uuid.':delete')?->preselected());

        app(ChangeExecutor::class)->apply($copy, $plan, $plan->preselected(), false, $this->admin);

        $this->assertNull(ProcessGroup::query()->find($old->id));
        $created = ProcessGroup::query()->where('uuid', $new)->sole();
        $this->assertSame([$copy->id, 'Kontrollen'], [$created->app_id, $created->getTranslation('description', 'de')]);
        $this->assertSame($created->id, ProcessDefinition::query()->where('key', 'neu_pruefen')->value('process_group_id'));
        $this->assertNull(ProcessDefinition::query()->where('key', 'neu_mahnlauf')->value('process_group_id'));
        $this->assertTrue(Role::query()->where('app_id', $copy->id)->sole()->hasPermissionTo($created->startPermission()));

        // Derselbe Stand noch einmal: keine Schritte für Gruppen.
        $again = app(ChangePlanner::class)->plan($copy->refresh(), $package, $this->admin);
        $this->assertSame([], collect($again->steps)->whereIn('kind', ['automation_group', 'automation'])->pluck('id')->all());
    }

    /** @return list<array<string, mixed>> Mahnlauf mit Mitteilung an die Rolle statt an die startende Person */
    private function dunningSteps(): array
    {
        $steps = $this->dunning()['steps'];
        $steps[2]['do'][1]['then'][0]['to'] = ['role' => 'Buchhaltung'];

        return $steps;
    }

    /** @return array<string, mixed> Prozess „pruefen“: wartet eine Stunde, setzt dann die Mahnstufe */
    private function checker(): array
    {
        return [
            'format' => 'saft-process/1',
            'kind' => 'process',
            'key' => 'pruefen',
            'trigger' => ['on' => 'manual'],
            'params' => [['name' => 'rechnung', 'type' => 'record', 'table' => 'rechnungen', 'required' => true]],
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'record.update', 'table' => 'rechnungen']],
            'steps' => [
                ['id' => 'warten', 'block' => 'wait', 'for' => ['hours' => 1]],
                ['id' => 'stufe', 'block' => 'command', 'command' => 'record.update', 'table' => 'rechnungen', 'record' => 'param(rechnung)', 'values' => ['mahnstufe' => '1']],
            ],
        ];
    }

    /** @return array<string, mixed> Prozess „aufrufer“: ruft „pruefen“ auf */
    private function caller(): array
    {
        return [
            ...$this->checker(),
            'key' => 'aufrufer',
            'effect' => [['command' => 'record.search', 'table' => 'rechnungen'], ['command' => 'process.start', 'process' => 'pruefen']],
            'steps' => [['id' => 'pruefen', 'block' => 'call', 'process' => 'pruefen', 'params' => ['rechnung' => 'param(rechnung)']]],
        ];
    }

    /** @param  array<string, mixed>  $document */
    private function automation(array $document, bool $approve = true): ProcessDefinition
    {
        $definition = ProcessDefinition::query()->create(['app_id' => $this->salesApp->id, 'key' => (string) $document['key'], 'kind' => 'process', 'name' => ['de' => (string) $document['key']]]);
        $version = ProcessVersion::query()->create(['process_definition_id' => $definition->id, 'version' => 1, 'definition' => $document]);

        if ($approve) {
            app(ProcessApproval::class)->approve($version, $this->admin);
        }

        return $definition->refresh();
    }
}
