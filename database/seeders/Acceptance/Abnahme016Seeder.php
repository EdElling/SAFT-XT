<?php

declare(strict_types=1);

namespace Database\Seeders\Acceptance;

use App\Apps\PermissionScopes;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Models\AssistantSession;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\ScheduledTask;
use App\Models\User;
use Database\Seeders\MusikschuleDemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Testdaten der Abnahme v0.16.0 (docs/test/ABNAHME_0.16.md) auf der Musikschule-Demo 1.12:
 *
 *   php artisan db:seed --class='Database\Seeders\Acceptance\Abnahme016Seeder'
 *
 * Wiederholbar: Zuerst setzt der Seeder zurück, was die drei Testpersonen angelegt haben (Läufe des Assistenten,
 * persönliche Läufe, Anträge und ihre Kopien für alle, Sitzungen, Mitteilungen) und stellt die Daten der Anleitung auf
 * einen festen Ausgangsstand; danach legt er Personen und Rollen an. Fremdes bleibt: Läufe anderer Personen, die
 * App-Rollen, die Definitionen von Mahn- und Rechnungslauf.
 *
 * - Personen: „Verwaltung Musikschule“ (verwaltung@musikschule.example, Rollen „Musikschule“ und „Abnahme:
 *   Verwaltung“), Anna Bucher (Lehrperson, dazu „Abnahme: Lehrperson KI“), Luca Moretti (nur Lehrperson, ohne
 *   Assistent). Passwort der neuen Person aus DEMO_USER_PASSWORD.
 * - Rechnungen: Import-Rechnungen (Nummer IMP-…) in den Papierkorb; Mahnfelder der Demo-Rechnungen leer, damit der
 *   Mahnlauf neun Rechnungen findet.
 * - FS 2027: Rechnungen aus Rechnungsläufen in den Papierkorb, Anmeldungen wieder unverrechnet, Kurs „Workshop
 *   Songwriting“ mit drei Anmeldungen (wie in einer frischen Demo).
 * - Präsenzen: die Bemerkung „Abnahme“ aus den Tests wieder leer.
 * - Läufe: offene Instanzen von Mahn- und Rechnungslauf abgebrochen, der Zeitplan des Mahnlaufs ruht.
 */
class Abnahme016Seeder extends Seeder
{
    public const string OFFICE_EMAIL = 'verwaltung@musikschule.example';

    public const string TEACHER_EMAIL = 'anna.bucher@musikschule.example';

    public const string NO_ASSISTANT_EMAIL = 'luca.moretti@musikschule.example';

    public const string OFFICE_ROLE = 'Abnahme: Verwaltung';

    public const string TEACHER_ROLE = 'Abnahme: Lehrperson KI';

    /** Text, den die Präsenz-Läufe der Anleitung in die Bemerkung schreiben. */
    public const string MARKER = 'Abnahme';

    public const string WORKSHOP = 'Workshop Songwriting';

    /** Anmeldungen im Workshop (wie MusikschuleDemoSeeder::seedInvoiceLinks()). */
    private const array WORKSHOP_STUDENTS = [['Lena', 'Meier'], ['Sarah', 'Fischer'], ['Kevin', 'Müller']];

    public function run(): void
    {
        $app = MusikschuleDemoSeeder::installedApp();

        // Ab 1.12 (Rechnungslauf); spätere Fassungen ändern daran nichts (1.13: Automatisierungen aus dem Paket).
        if ($app === null || version_compare((string) $app->version, '1.12', '<')) {
            throw new RuntimeException('Die Abnahme v0.16.0 braucht die Musikschule-Demo ab Version 1.12.');
        }

        $office = $this->officeUser();
        $people = User::query()->whereIn('email', [self::OFFICE_EMAIL, self::TEACHER_EMAIL, self::NO_ASSISTANT_EMAIL])->pluck('id')->all();

        if (count($people) !== 3) {
            throw new RuntimeException('Es fehlen Benutzer der Demo-Lehrpersonen (Anna Bucher, Luca Moretti).');
        }

        $this->passwords($people);

        // Wie die Demo-Seeder ohne angemeldete Person: Zeilenrechte gelten nicht, Protokolleinträge ohne Verursacher.
        $previous = Auth::user();
        Auth::forgetUser();

        try {
            $this->resetProcesses($people, (int) $app->id);
            $this->resetRecords();
            $this->roles((int) $app->id, $office);
        } finally {
            if ($previous !== null) {
                Auth::setUser($previous);
            }
        }

        $this->line('Abnahme v0.16.0: zurückgesetzt und eingerichtet.');
    }

    private function officeUser(): User
    {
        $user = User::withTrashed()->firstOrNew(['email' => self::OFFICE_EMAIL]);

        if ($user->trashed()) {
            $user->restore();
        }

        if (! $user->exists) {
            $user->fill(['name' => 'Verwaltung Musikschule', 'password' => Str::password(20), 'email_verified_at' => now()]);
        }

        $user->fill(['is_active' => true])->save();

        return $user;
    }

    /**
     * Läufe der Testpersonen entfernen, offene Instanzen von Mahn- und Rechnungslauf abbrechen, Zeitplan des Mahnlaufs
     * anhalten.
     *
     * @param  list<int>  $people
     */
    private function resetProcesses(array $people, int $appId): void
    {
        $owned = ProcessDefinition::query()->whereIn('owner_id', $people)->get();
        // Kopien für alle aus Anträgen und aus „Kopieren“; Mahn- und Rechnungslauf bleiben, auch wenn die Verwaltung sie ändert.
        $copies = ProcessDefinition::query()->whereNull('owner_id')
            ->whereNotIn('key', [MusikschuleDemoSeeder::DUNNING_RUN, MusikschuleDemoSeeder::INVOICE_RUN])
            ->where(static function ($query) use ($owned, $people): void {
                $query->whereIn('id', $owned->pluck('request_result_id')->filter()->all())
                    ->orWhereIn('id', ProcessVersion::query()->whereIn('created_by', $people)->select('process_definition_id'));
            })->get();

        foreach ($owned->merge($copies) as $definition) {
            ProcessInstance::query()->where('process_definition_id', $definition->id)->delete();
            $definition->delete();
        }

        ProcessInstance::query()->whereIn('user_id', $people)->whereNull('process_definition_id')->delete();
        AssistantSession::query()->whereIn('user_id', $people)->delete();
        DB::table('notifications')->where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $people)->delete();

        $runs = ProcessDefinition::query()->where('app_id', $appId)
            ->whereIn('key', [MusikschuleDemoSeeder::DUNNING_RUN, MusikschuleDemoSeeder::INVOICE_RUN])->get();

        ProcessInstance::query()->whereIn('process_definition_id', $runs->pluck('id')->all())
            ->whereIn('status', [ProcessInstance::RUNNING, ProcessInstance::WAITING, ProcessInstance::PAUSED])
            ->update(['status' => ProcessInstance::CANCELLED, 'finished_at' => now(), 'message' => 'Abgebrochen für die Abnahme v0.16.0.', 'expires_at' => null]);

        $dunning = $runs->firstWhere('key', MusikschuleDemoSeeder::DUNNING_RUN);

        if ($dunning !== null) {
            ScheduledTask::query()->where('type', 'process_start')->where('parameters->definition', $dunning->uuid)->update(['is_active' => false]);
        }
    }

    private function resetRecords(): void
    {
        $writer = app(RecordWriter::class);
        $options = new WriteOptions(origin: WriteOptions::SEED, pluginEvents: false);
        $invoices = DynamicRecord::forTableName('musikschule_rechnungen');

        // Import-Rechnungen aus einem Lasttest: in den Papierkorb, ohne Protokoll je Datensatz (über 30 000).
        $invoices->newQuery()->where('rechnungsnummer', 'like', 'IMP-%')->update(['deleted_at' => now()]);

        foreach ($invoices->newQuery()->where('rechnungsnummer', 'like', 'R-%')
            ->where(static fn ($q) => $q->whereNotNull('mahnstufe')->orWhereNotNull('gemahnt_am')->orWhereNotNull('mahngebuehr'))->orderBy('id')->get() as $invoice) {
            $writer->update($invoice, ['mahnstufe' => null, 'gemahnt_am' => null, 'mahngebuehr' => null], $options);
        }

        $spring = DynamicRecord::forTableName('musikschule_semester')->newQuery()->where('bezeichnung', 'FS 2027')->first();

        if ($spring === null) {
            throw new RuntimeException('Das Semester „FS 2027“ fehlt in der Musikschule-Demo.');
        }

        // Rechnungen aus Rechnungsläufen des FS 2027 (nicht der Entwurf der Demo): Anmeldungen lösen, dann in den Papierkorb.
        $billed = $invoices->newQuery()->where('semester', $spring->getKey())->where('status', '<>', 'entwurf')->orderBy('id')->get();
        $enrolments = DynamicRecord::forTableName('musikschule_anmeldungen');

        foreach ($enrolments->newQuery()->whereIn('rechnung', $billed->modelKeys())->orderBy('id')->get() as $enrolment) {
            $writer->update($enrolment, ['rechnung' => null], $options);
        }

        $lines = DynamicRecord::forTableName('musikschule_rechnungspositionen');

        foreach ($billed as $invoice) {
            foreach ($lines->newQuery()->where('rechnung', $invoice->getKey())->get() as $line) {
                $writer->delete($line, $options);
            }

            $writer->delete($invoice, $options);
        }

        $this->workshop($writer, $options, (int) $spring->getKey());

        foreach (DynamicRecord::forTableName('musikschule_praesenzen')->newQuery()->where('bemerkung', self::MARKER)->orderBy('id')->get() as $attendance) {
            $writer->update($attendance, ['bemerkung' => null], $options);
        }
    }

    /** Kurs „Workshop Songwriting“ im FS 2027 mit drei aktiven, unverrechneten Anmeldungen. */
    private function workshop(RecordWriter $writer, WriteOptions $options, int $spring): void
    {
        $courses = DynamicRecord::forTableName('musikschule_kurse');
        $course = $courses->newQuery()->where('bezeichnung', self::WORKSHOP)->first();

        if ($course === null) {
            $teacher = DynamicRecord::forTableName('musikschule_lehrpersonen')->newQuery()->where('nachname', 'Keller')->value('id');
            $subject = DynamicRecord::forTableName('musikschule_faecher')->newQuery()->where('bezeichnung', 'Gesang')->value('id');
            $kind = DynamicRecord::forTableName('musikschule_kursarten')->newQuery()->where('bezeichnung', 'Workshop')->value('id');
            $room = DynamicRecord::forTableName('musikschule_raeume')->newQuery()->where('bezeichnung', 'Bandraum')->value('id');
            $course = $writer->create('musikschule_kurse', ['bezeichnung' => self::WORKSHOP, 'fach' => $subject, 'kursart' => $kind, 'lehrperson' => $teacher,
                'raum' => $room, 'semester' => $spring, 'wochentag' => 'sa', 'uhrzeit' => '13:00', 'max_teilnehmer' => 8], $options);
        }

        $students = DynamicRecord::forTableName('musikschule_schueler')->newQuery()->get();
        $enrolments = DynamicRecord::forTableName('musikschule_anmeldungen');

        foreach (self::WORKSHOP_STUDENTS as [$first, $last]) {
            $student = $students->first(static fn (DynamicRecord $s): bool => $s->getAttribute('vorname') === $first && $s->getAttribute('nachname') === $last);

            if ($student === null) {
                throw new RuntimeException("Die Schülerin bzw. der Schüler {$first} {$last} fehlt in der Musikschule-Demo.");
            }

            $enrolment = $enrolments->newQuery()->where('kurs', $course->getKey())->where('schueler', $student->getKey())->first();

            if ($enrolment === null) {
                $writer->create('musikschule_anmeldungen', ['schueler' => $student->getKey(), 'kurs' => $course->getKey(), 'semester' => $spring,
                    'datum' => '2026-12-03', 'status' => 'aktiv'], $options);
            } elseif ($enrolment->getAttribute('status') !== 'aktiv' || $enrolment->getAttribute('rechnung') !== null || (int) $enrolment->getAttribute('semester') !== $spring) {
                $writer->update($enrolment, ['status' => 'aktiv', 'rechnung' => null, 'semester' => $spring], $options);
            }
        }
    }

    /** Lokale Rollen der Abnahme (nicht Teil der App-Definition) und Zuordnung der drei Personen. */
    private function roles(int $appId, User $office): void
    {
        $officeRole = $this->role(self::OFFICE_ROLE, $appId, ['processes.manage', 'processes.own', 'assistant.data']);
        $teacherRole = $this->role(self::TEACHER_ROLE, $appId, ['processes.own', 'assistant.data']);
        $appOffice = Role::query()->where('app_id', $appId)->where('name', MusikschuleDemoSeeder::OFFICE_ROLE)->firstOrFail();

        $this->restorePackageRights($appOffice);
        $office->syncRoles([User::ROLE_DEFAULT, $appOffice, $officeRole]);
        $office->update(['current_app_id' => $appId]);

        $teacher = User::query()->where('email', self::TEACHER_EMAIL)->firstOrFail();
        $teacher->assignRole($teacherRole);
        $teacher->update(['current_app_id' => $appId]);

        $other = User::query()->where('email', self::NO_ASSISTANT_EMAIL)->firstOrFail();
        $other->removeRole($teacherRole);
        $other->removeRole($officeRole);
        $other->update(['current_app_id' => $appId]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Die Rolle „Musikschule“ der Demo hat alle Rechte ihres App-Pakets; fehlende (z. B. nach früheren Tests von Hand
     * entzogene) kommen wieder dazu. Nur ergänzen, nie entziehen: Rechte von Läufen u. Ä. bleiben.
     */
    private function restorePackageRights(Role $role): void
    {
        $package = json_decode((string) file_get_contents(database_path(MusikschuleDemoSeeder::FILE)), true, 512, JSON_THROW_ON_ERROR);
        $names = collect((array) ($package['roles'] ?? []))->firstWhere('name', MusikschuleDemoSeeder::OFFICE_ROLE)['permissions'] ?? [];
        $missing = Permission::query()->where('guard_name', 'web')
            ->whereIn('name', PermissionScopes::splitSystem((array) $names)[0])
            ->whereNotIn('id', $role->permissions()->pluck('permissions.id'))
            ->get();

        if ($missing->isNotEmpty()) {
            $role->givePermissionTo($missing);
            $this->line('Rolle „'.MusikschuleDemoSeeder::OFFICE_ROLE.'“: '.$missing->count().' Rechte aus dem App-Paket ergänzt.');
        }
    }

    /** @param  list<string>  $permissions */
    private function role(string $name, int $appId, array $permissions): Role
    {
        $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web', 'app_id' => $appId]);
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $role->syncPermissions($permissions);

        return $role;
    }

    /**
     * Die Testpersonen melden sich mit DEMO_USER_PASSWORD an: bei jedem Lauf gesetzt, wenn es den Passwortregeln
     * genügt; sonst bleiben ihre Passwörter, und der Seeder warnt.
     *
     * @param  list<int>  $people
     */
    private function passwords(array $people): void
    {
        $password = (string) config('saft.demo_user_password');

        if ($password === '' || Validator::make(['password' => $password], ['password' => Password::defaults()])->fails()) {
            $this->command?->warn('DEMO_USER_PASSWORD fehlt oder genügt den Passwortregeln nicht – Passwörter der Testpersonen unverändert.');

            return;
        }

        User::query()->whereKey($people)->get()->each(static fn (User $user): bool => $user->update(['password' => $password]));
    }

    private function line(string $message): void
    {
        $this->command?->info($message);
    }
}
