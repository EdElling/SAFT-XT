<?php

declare(strict_types=1);

namespace Tests\Feature\Acceptance;

use App\DynamicData\Write\RecordWriter;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkItem;
use App\Processes\ProcessService;
use App\Work\WorkService;
use Database\Seeders\Acceptance\Abnahme019Seeder;
use Database\Seeders\MusikschuleDemoSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Feature\DynamicData\DynamicDataTestCase;

/**
 * Testdaten der Abnahme v0.19.0 (docs/test/ABNAHME_0.19.md): Der Seeder richtet Personen und Daten ein und setzt
 * zurück, was die Anleitung anlegt (Schlüssel `abn_…`, Gruppen „Abnahme …“, Instanzen, Aufgaben, Startrechte).
 */
class Abnahme019SeederTest extends DynamicDataTestCase
{
    public function test_the_seeder_sets_up_people_and_data_and_resets_what_the_testers_created(): void
    {
        $this->superAdmin();
        $this->seed(MusikschuleDemoSeeder::class);
        $app = MusikschuleDemoSeeder::installedApp();
        config(['saft.demo_user_password' => 'Abnahme-Passwort-019']);
        $this->seed(Abnahme019Seeder::class);

        $office = User::query()->where('email', Abnahme019Seeder::OFFICE_EMAIL)->sole();
        $management = User::query()->where('email', Abnahme019Seeder::MANAGEMENT_EMAIL)->sole();
        $this->assertTrue(Hash::check('Abnahme-Passwort-019', $management->password));
        $this->assertTrue(Hash::check('Abnahme-Passwort-019', $office->password));

        // Die Verwaltung gestaltet und verwaltet Prozesse, darf aber keine Rollen bearbeiten (FAP-47).
        foreach (Abnahme019Seeder::OFFICE_PERMISSIONS as $permission) {
            $this->assertTrue($office->hasPermissionTo($permission), $permission);
        }

        $this->assertFalse($office->hasPermissionTo('roles.update'));
        $this->assertTrue($management->hasRole(MusikschuleDemoSeeder::MANAGEMENT_ROLE));

        $rows = static fn (string $table) => DynamicRecord::forTableName('musikschule_'.$table)->newQuery()->withoutRowAccess()->orderBy('id')->get();
        $invoice = $rows('rechnungen')->where('bemerkung', Abnahme019Seeder::MARKER)->sole();
        $this->assertSame(['entwurf', null], [$invoice->status, $invoice->rechnungsnummer]);
        $this->assertEqualsWithDelta(Abnahme019Seeder::INVOICE_AMOUNT, (float) $invoice->summe, 0.001);

        // Was die Anleitung anlegt bzw. ändert …
        $this->actingAs($office);
        $writer = app(RecordWriter::class);
        $writer->update($invoice, ['status' => 'versendet']);
        $writer->create('musikschule_zahlungen', ['rechnung' => $invoice->id, 'datum' => today()->toDateString(), 'betrag' => 100, 'bemerkung' => Abnahme019Seeder::MARKER]);
        $full = (int) $rows('kurse')->firstWhere('bezeichnung', Abnahme019Seeder::COURSES[1])->id;
        $lena = (int) $rows('schueler')->firstWhere('vorname', 'Lena')->id;
        $enrolment = $writer->create('musikschule_anmeldungen', ['schueler' => $lena, 'kurs' => $full, 'datum' => today()->toDateString(), 'status' => 'aktiv']);

        $payment = ProcessDefinition::query()->where('key', MusikschuleDemoSeeder::PAYMENT_PROCESS)->sole();
        $watching = ProcessInstance::query()->where('process_definition_id', $payment->id)->whereIn('status', ProcessInstance::OPEN)->sole();
        $deferral = ProcessDefinition::query()->where('key', MusikschuleDemoSeeder::DEFERRAL_PROCESS)->sole();
        $asking = app(ProcessService::class)->start($deferral, ['rechnung' => $invoice->id], $office);
        app(WorkService::class)->drive(WorkItem::query()->findOrFail($asking->refresh()->work_item_id));
        $this->assertSame(1, HumanTask::query()->where('process_instance_id', $asking->id)->where('status', HumanTask::OPEN)->count());

        $group = ProcessGroup::query()->create(['app_id' => $app->id, 'name' => ['de' => 'Abnahme Mahnwesen'], 'sort_order' => 9]);
        $dunning = ProcessDefinition::query()->where('key', MusikschuleDemoSeeder::DUNNING_RUN)->sole();
        $packagedGroup = $dunning->process_group_id;
        $dunning->update(['process_group_id' => $group->id]);
        $copy = $deferral->replicate(['uuid'])->fill(['key' => Abnahme019Seeder::KEY_PREFIX.'kopie', 'uuid' => (string) Str::uuid()]);
        $copy->save();
        $schoolLead = Role::query()->where('app_id', $app->id)->where('name', MusikschuleDemoSeeder::MANAGEMENT_ROLE)->sole();
        $schoolLead->givePermissionTo(ProcessGroup::query()->findOrFail($packagedGroup)->startPermission());

        // … setzt ein zweiter Lauf zurück.
        $this->seed(Abnahme019Seeder::class);

        $this->assertSame(ProcessInstance::CANCELLED, $watching->refresh()->status);
        $this->assertSame(ProcessInstance::CANCELLED, $asking->refresh()->status);
        $this->assertSame(0, HumanTask::query()->where('app_id', $app->id)->where('status', HumanTask::OPEN)->count());
        $this->assertNull(ProcessGroup::query()->find($group->id));
        $this->assertNull(ProcessDefinition::query()->find($copy->id));
        $this->assertSame($packagedGroup, $dunning->refresh()->process_group_id);
        $this->assertFalse($schoolLead->refresh()->permissions->contains(static fn ($p): bool => str_starts_with($p->name, ProcessGroup::START_PERMISSION_PREFIX)));
        $this->assertNull(DynamicRecord::forTableName('musikschule_anmeldungen')->newQuery()->withoutRowAccess()->find($enrolment->id));
        $this->assertSame(0, $rows('zahlungen')->where('bemerkung', Abnahme019Seeder::MARKER)->count());

        $fresh = $rows('rechnungen')->where('bemerkung', Abnahme019Seeder::MARKER)->sole();
        $this->assertNotSame($invoice->id, $fresh->id, 'Die versendete Rechnung liegt im Papierkorb, eine neue im Entwurf.');
        $this->assertSame('entwurf', $fresh->status);
    }
}
