<?php

declare(strict_types=1);

namespace Tests\Feature\Acceptance;

use App\Apps\Definition\AppInstaller;
use App\Apps\Update\ChangeExecutor;
use App\Apps\Update\ChangePlanner;
use App\Apps\Update\ChangeStep;
use App\DynamicData\Write\RecordWriter;
use App\Models\App;
use App\Models\CustomField;
use App\Models\CustomTable;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\PersonalProcesses;
use App\Processes\ProcessFormat;
use App\Processes\ProcessService;
use App\Work\WorkService;
use Database\Seeders\Acceptance\Abnahme016Seeder;
use Database\Seeders\MusikschuleDemoSeeder;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Testdaten der Abnahme v0.16.0 (docs/test/ABNAHME_0.16.md): Der Seeder richtet Personen und Daten ein und setzt
 * zurück, was die Testpersonen angelegt haben; die Vorlagen unter docs/test/abnahme-0.16 sind gültig.
 */
class Abnahme016SeederTest extends DynamicDataTestCase
{
    private const string FILES = 'docs/test/abnahme-0.16/';

    public function test_the_seeder_sets_up_people_and_data_and_resets_what_the_testers_created(): void
    {
        $this->superAdmin();
        $this->seed(MusikschuleDemoSeeder::class);
        $app = MusikschuleDemoSeeder::installedApp();
        $rows = static fn (string $table) => DynamicRecord::forTableName('musikschule_'.$table)->newQuery()->withoutRowAccess()->orderBy('id')->get();
        $writer = app(RecordWriter::class);
        $writer->update($rows('rechnungen')->firstWhere('status', 'versendet'), ['mahnstufe' => 2, 'mahngebuehr' => 20]);

        // Rechte, die der Rolle „Musikschule“ von Hand entzogen wurden, ergänzt der Seeder aus dem App-Paket.
        $appOffice = Role::query()->where('app_id', $app->id)->where('name', MusikschuleDemoSeeder::OFFICE_ROLE)->sole();
        $appOffice->revokePermissionTo(['data.musikschule_rechnungen.view', 'data.musikschule_schueler.update']);

        config(['saft.demo_user_password' => 'zu-kurz']);
        $this->seed(Abnahme016Seeder::class);
        $office = User::query()->where('email', Abnahme016Seeder::OFFICE_EMAIL)->sole();
        $this->assertFalse(Hash::check('zu-kurz', $office->password), 'Ein Passwort gegen die Regeln bleibt ungesetzt.');

        config(['saft.demo_user_password' => 'Abnahme-Passwort-016']);
        $this->seed(Abnahme016Seeder::class);

        $office = User::query()->where('email', Abnahme016Seeder::OFFICE_EMAIL)->sole();
        $anna = User::query()->where('email', Abnahme016Seeder::TEACHER_EMAIL)->sole();
        $luca = User::query()->where('email', Abnahme016Seeder::NO_ASSISTANT_EMAIL)->sole();

        foreach ([$office, $anna, $luca] as $person) {
            $this->assertTrue(Hash::check('Abnahme-Passwort-016', $person->password), $person->email);
        }

        $this->assertEqualsCanonicalizing([User::ROLE_DEFAULT, Abnahme016Seeder::OFFICE_ROLE, MusikschuleDemoSeeder::OFFICE_ROLE], $office->roles->pluck('name')->all());

        // Den Mahnlauf startet das Sekretariat über das Recht seiner Gruppe (B-273 W4, Nr. 108), nicht je Definition.
        $dunningGroup = ProcessDefinition::query()->where('key', MusikschuleDemoSeeder::DUNNING_RUN)->sole()->process_group;
        $this->assertNotNull($dunningGroup);

        foreach (['processes.manage', 'processes.own', 'assistant.data', $dunningGroup->startPermission(), 'data.musikschule_rechnungen.view', 'data.musikschule_schueler.update'] as $permission) {
            $this->assertTrue($office->hasPermissionTo($permission), $permission);
        }

        $this->assertTrue($anna->hasPermissionTo('assistant.data') && $anna->hasPermissionTo('processes.own'));
        $this->assertFalse($anna->hasPermissionTo('processes.manage'));
        $this->assertFalse($luca->hasPermissionTo('assistant.data'));
        $this->assertSame([$app->id, $app->id], [$office->current_app_id, $anna->refresh()->current_app_id]);

        $this->assertSame(0, $rows('rechnungen')->filter(static fn (DynamicRecord $r): bool => $r->mahnstufe !== null || $r->mahngebuehr !== null)->count());
        $spring = (int) $rows('semester')->firstWhere('bezeichnung', 'FS 2027')->id;
        $workshop = (int) $rows('kurse')->firstWhere('bezeichnung', Abnahme016Seeder::WORKSHOP)->id;
        $this->assertSame(3, $rows('anmeldungen')->filter(static fn (DynamicRecord $a): bool => (int) $a->kurs === $workshop && $a->status === 'aktiv'
            && $a->rechnung === null && (int) $a->semester === $spring)->count());

        // Persönlicher Lauf der Anleitung: gültig, sieht nur die Präsenzen der eigenen Lektionen (Zeilenrecht).
        $date = '2026-11-04';
        $definition = app(PersonalProcesses::class)->create($anna, (int) $app->id, ['de' => 'Präsenzen vermerken'], null,
            json_decode((string) file_get_contents(base_path(self::FILES.'persoenlicher-lauf-praesenzen.json')), true, 512, JSON_THROW_ON_ERROR));
        $this->assertSame(1, $definition->refresh()->current_version, 'Die Vorlage ist gültig.');
        $definition->update(['is_active' => true]);
        $teacher = (int) $rows('lehrpersonen')->firstWhere('nachname', 'Bucher')->id;
        $lessons = $rows('lektionen')->filter(static fn (DynamicRecord $l): bool => substr((string) $l->datum, 0, 10) === $date);
        $own = $rows('praesenzen')->filter(static fn (DynamicRecord $p): bool => in_array((int) $p->lektion, $lessons->where('lehrperson', $teacher)->modelKeys(), true));
        $all = $rows('praesenzen')->filter(static fn (DynamicRecord $p): bool => in_array((int) $p->lektion, $lessons->modelKeys(), true));
        $this->assertGreaterThan($own->count(), $all->count(), 'Am Stichtag unterrichten auch andere.');

        $this->actingAs($anna);
        $instance = app(ProcessService::class)->start($definition, ['datum' => $date], $anna);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $this->assertSame([ProcessInstance::WAITING, $own->count()], [$instance->refresh()->status, count($instance->hits)]);
        $instance = app(ProcessService::class)->confirm($instance, [], $anna);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($instance->refresh()->work_item_id));
        $this->assertSame(ProcessInstance::DONE, $instance->refresh()->status);
        $this->assertSame($own->count(), $rows('praesenzen')->where('bemerkung', Abnahme016Seeder::MARKER)->count());

        // Was die Verwaltung daraus macht, geht beim Zurücksetzen mit; Mahn- und Rechnungslauf bleiben.
        $copy = app(PersonalProcesses::class)->copy($definition, $office, personal: false);
        $dunning = ProcessDefinition::query()->where('key', MusikschuleDemoSeeder::DUNNING_RUN)->sole();
        $waiting = app(ProcessService::class)->start($dunning, ['stichtag' => '2026-12-06', 'gebuehr' => '10'], $office);
        $this->assertNotSame(ProcessInstance::CANCELLED, $waiting->refresh()->status);

        $this->seed(Abnahme016Seeder::class);

        $this->assertNull(ProcessDefinition::query()->find($definition->id));
        $this->assertNull(ProcessDefinition::query()->find($copy->id));
        $this->assertNull(ProcessInstance::query()->find($instance->id));
        $this->assertSame(ProcessInstance::CANCELLED, $waiting->refresh()->status, 'Die offene Instanz sperrt den Mahnlauf nicht mehr.');
        $this->assertSame(2, ProcessDefinition::query()->where('app_id', $app->id)->where('kind', ProcessFormat::RUN)->whereNull('owner_id')->count());
        $this->assertSame(0, $rows('praesenzen')->where('bemerkung', Abnahme016Seeder::MARKER)->count());
        $this->assertSame(1, User::query()->where('email', Abnahme016Seeder::OFFICE_EMAIL)->count());
    }

    public function test_the_b217_packages_block_on_a_type_conflict_and_adopt_a_field_of_the_same_name(): void
    {
        Storage::fake('local');
        $storage = sys_get_temp_dir().'/saft-abnahme-'.uniqid();
        $this->app->useStoragePath($storage);
        Process::fake(static function (PendingProcess $process) {
            foreach ((array) $process->command as $argument) {
                if (str_starts_with($argument, '--file=')) {
                    File::put(substr($argument, 7), 'dump');
                }
            }

            return Process::result(output: "-- dump\n");
        });
        $admin = $this->superAdmin();
        $this->actingAs($admin);
        $installer = app(AppInstaller::class);

        $app = $installer->install($installer->read(base_path(self::FILES.'abnahme-b217-1.0.saft-app.json')), null, $admin);
        $this->assertSame('1.0', $app->version);
        $table = CustomTable::query()->where('name', 'abn_aufgaben')->sole();
        $this->service()->addField($table, ['name' => 'bemerkung', 'label' => 'Bemerkung', 'type' => 'string']);
        $other = $this->service()->addField($table->refresh(), ['name' => 'prioritaet', 'label' => 'Priorität', 'type' => 'string']);
        DynamicRecord::forTableName('abn_aufgaben')->create(['titel' => 'Belege prüfen', 'bemerkung' => 'bis Freitag', 'prioritaet' => 'hoch']);
        $package = $installer->read(base_path(self::FILES.'abnahme-b217-1.1.saft-app.json'));

        $plan = app(ChangePlanner::class)->plan($app->refresh(), $package, $admin);
        $this->assertFalse($plan->canApply());
        $this->assertStringContainsString('prioritaet', implode(' ', array_filter(array_column($plan->steps, 'blocked'))));

        $this->service()->updateField($other, ['name' => 'prioritaet_alt']);
        $plan = app(ChangePlanner::class)->plan($app->refresh(), $package, $admin);
        $this->assertTrue($plan->canApply());
        $adopt = collect($plan->steps)->first(static fn (ChangeStep $s): bool => $s->action === ChangeStep::ADOPT);
        $this->assertNotNull($adopt);
        app(ChangeExecutor::class)->apply($app, $plan, $plan->preselected(), false, $admin);

        $this->assertSame('1.1', App::query()->findOrFail($app->id)->version);
        $this->assertSame('integer', CustomField::query()->where('custom_table_id', $table->id)->where('name', 'prioritaet')->sole()->type->value);
        $record = DynamicRecord::forTableName('abn_aufgaben')->newQuery()->withoutRowAccess()->sole();
        $this->assertSame(['bis Freitag', 'hoch'], [$record->bemerkung, $record->prioritaet_alt]);
        File::deleteDirectory($storage);
    }
}
