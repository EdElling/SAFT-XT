<?php

declare(strict_types=1);

namespace Database\Seeders\Acceptance;

use App\Apps\PermissionScopes;
use App\DynamicData\Write\RecordWriter;
use App\DynamicData\Write\WriteOptions;
use App\Models\AssistantSession;
use App\Models\DynamicRecord;
use App\Models\HumanTask;
use App\Models\ProcessDefinition;
use App\Models\ProcessGroup;
use App\Models\ProcessInstance;
use App\Models\ProcessVersion;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MusikschuleDemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Testdaten der Abnahme v0.19.0 (docs/test/ABNAHME_0.19.md) auf der Musikschule-Demo ab 1.18:
 *
 *   php artisan db:seed --class='Database\Seeders\Acceptance\Abnahme019Seeder'
 *
 * Bringt zuerst die Musikschule-Demo auf den Stand ihrer Datei (MusikschuleDemoSeeder: Update auf 1.19, Konto der
 * Schulleitung, Freigaben der mitgelieferten Automatisierungen). Danach wiederholbar zurücksetzen und einrichten:
 *
 * - Automatisierungen: Regeln, Läufe und Prozesse mit Schlüssel `abn_…` und Gruppen „Abnahme …“ der Anleitung weg,
 *   ebenso persönliche Läufe und Regeln der Testpersonen, Kopien aus Anträgen, Prozesse des Assistenten, Sitzungen und
 *   Mitteilungen der Testpersonen. Offene Instanzen der Musikschule abgebrochen (ihre Aufgaben entfallen), offene
 *   Aufgaben ohne Instanz abgebrochen. Mitgelieferte Läufe und Prozesse wieder in ihrer Gruppe aus dem Paket, die
 *   Startrechte der drei App-Rollen wie im Paket.
 * - Daten: Mahnfelder leer (der Mahnlauf findet neun Rechnungen), Import-Rechnungen im Papierkorb, eine frische
 *   Rechnung im Entwurf mit der Bemerkung „Abnahme 0.19“ (250 CHF, fällig in 30 Tagen), Anmeldungen der Anleitung in
 *   „Gitarre Lena“ und „Klavier Leo“ weg.
 * - Personen: wie in der Abnahme v0.16.0 (Verwaltung, Anna Bucher, Luca Moretti) und die Schulleitung, Passwörter aus
 *   DEMO_USER_PASSWORD. Die Rolle „Abnahme: Verwaltung“ verwaltet Prozesse mit Assistenten und gestaltet die App,
 *   darf aber keine Rollen bearbeiten (FAP-47).
 */
class Abnahme019Seeder extends Seeder
{
    public const string OFFICE_EMAIL = Abnahme016Seeder::OFFICE_EMAIL;

    public const string TEACHER_EMAIL = Abnahme016Seeder::TEACHER_EMAIL;

    public const string NO_ASSISTANT_EMAIL = Abnahme016Seeder::NO_ASSISTANT_EMAIL;

    public const string MANAGEMENT_EMAIL = MusikschuleDemoSeeder::MANAGEMENT_EMAIL;

    public const string OFFICE_ROLE = Abnahme016Seeder::OFFICE_ROLE;

    public const string TEACHER_ROLE = Abnahme016Seeder::TEACHER_ROLE;

    /** Rechte der Verwaltung in der Abnahme; bewusst ohne `roles.update` (Startrechte im Schritt „Automatisierung“). */
    public const array OFFICE_PERMISSIONS = ['processes.manage', 'processes.own', 'processes.assistant', 'assistant.data',
        'assistant.design', 'assistant.formulas', 'custom_tables.create', 'apps.view'];

    /** Schlüssel, mit dem die Anleitung alles beginnt, was die Testpersonen anlegen. */
    public const string KEY_PREFIX = 'abn_';

    /** Namen der Gruppen, die die Anleitung anlegt, beginnen so. */
    public const string GROUP_PREFIX = 'Abnahme';

    /** Bemerkung der Rechnung und der Zahlungen der Anleitung. */
    public const string MARKER = 'Abnahme 0.19';

    public const float INVOICE_AMOUNT = 250.0;

    /** Kurse der Regel „Kurs voll“ (REG-05): einer voll, einer mit einem freien Platz. */
    public const array COURSES = ['Gitarre Lena', 'Klavier Leo'];

    public function run(): void
    {
        $this->call(MusikschuleDemoSeeder::class);
        $app = MusikschuleDemoSeeder::installedApp();

        if ($app === null || version_compare((string) $app->version, '1.18', '<')) {
            throw new RuntimeException('Die Abnahme v0.19.0 braucht die Musikschule-Demo ab Version 1.18.');
        }

        $office = $this->officeUser();
        $people = User::query()->whereIn('email', [self::OFFICE_EMAIL, self::TEACHER_EMAIL, self::NO_ASSISTANT_EMAIL, self::MANAGEMENT_EMAIL])->pluck('id')->all();

        if (count($people) !== 4) {
            throw new RuntimeException('Es fehlen Benutzer der Demo (Anna Bucher, Luca Moretti, Schulleitung).');
        }

        $this->passwords($people);
        $admin = User::query()->orderBy('id')->get()->first(static fn (User $u): bool => $u->isSuperAdmin())
            ?? throw new RuntimeException('Kein Super-Admin vorhanden.');

        // Wie die Demo-Seeder ohne angemeldete Person: Zeilenrechte gelten nicht, Protokolleinträge ohne Verursacher.
        $previous = Auth::user();
        Auth::forgetUser();

        try {
            $this->resetAutomations($people, (int) $app->id);
            $this->resetRecords();
            $this->roles((int) $app->id, $office);
        } finally {
            if ($previous !== null) {
                Auth::setUser($previous);
            }
        }

        $this->command?->info('Abnahme v0.19.0: zurückgesetzt und eingerichtet (Anmeldung als Administrator: '.$admin->email.').');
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

    /** @param  list<int>  $people */
    private function resetAutomations(array $people, int $appId): void
    {
        $owned = ProcessDefinition::query()->whereIn('owner_id', $people)->get();
        $created = ProcessDefinition::query()->where('app_id', $appId)->where('key', 'like', self::KEY_PREFIX.'%')->get();
        // Kopien für alle aus Anträgen und aus „Kopieren“ der Testpersonen; Mitgeliefertes bleibt, auch wenn sie es ändern.
        $copies = ProcessDefinition::query()->whereNull('owner_id')->where('app_id', $appId)
            ->whereNotIn('key', $this->packagedKeys())
            ->where(static function ($query) use ($owned, $people): void {
                $query->whereIn('id', $owned->pluck('request_result_id')->filter()->all())
                    ->orWhereIn('id', ProcessVersion::query()->whereIn('created_by', $people)->select('process_definition_id'));
            })->get();

        foreach ($owned->merge($created)->merge($copies)->unique('id') as $definition) {
            ProcessInstance::query()->where('process_definition_id', $definition->id)->delete();
            $definition->delete();
        }

        ProcessInstance::query()->whereIn('user_id', $people)->whereNull('process_definition_id')->delete();
        AssistantSession::query()->whereIn('user_id', $people)->delete();
        DB::table('notifications')->where('notifiable_type', (new User)->getMorphClass())->whereIn('notifiable_id', $people)->delete();

        // Offene Instanzen der App abbrechen; das Modell schliesst dabei ihre Aufgaben (HumanTasks::closeFor()).
        $definitions = ProcessDefinition::query()->where('app_id', $appId)->pluck('id');

        foreach (ProcessInstance::query()->whereIn('process_definition_id', $definitions)->whereIn('status', ProcessInstance::OPEN)->orderByDesc('id')->get() as $instance) {
            $instance->update(['status' => ProcessInstance::CANCELLED, 'finished_at' => now(), 'message' => 'Abgebrochen für die Abnahme v0.19.0.', 'expires_at' => null]);
        }

        HumanTask::query()->where('app_id', $appId)->where('status', HumanTask::OPEN)
            ->update(['status' => HumanTask::CANCELLED, 'updated_at' => now()]);

        ProcessGroup::query()->where('app_id', $appId)->get()
            ->filter(static fn (ProcessGroup $group): bool => collect($group->getTranslations('name'))->contains(static fn ($name): bool => str_starts_with((string) $name, self::GROUP_PREFIX)))
            ->each(static fn (ProcessGroup $group): ?bool => $group->delete());

        $this->packagedGroups($appId);
    }

    /** Mitgelieferte Läufe und Prozesse wieder in der Gruppe aus dem Paket (PRZ-74 nimmt einen heraus). */
    private function packagedGroups(int $appId): void
    {
        $groups = ProcessGroup::query()->where('app_id', $appId)->pluck('id', 'uuid');

        foreach ((array) ($this->package()['automations'] ?? []) as $automation) {
            // Nur Gruppen, die es aus dem Paket gibt; ohne Gruppe im Paket bleibt die Zuordnung, wie sie ist.
            $group = isset($automation['group']) ? ($groups[$automation['group']] ?? null) : null;

            if ($group === null) {
                continue;
            }

            ProcessDefinition::query()->where('app_id', $appId)->whereNull('owner_id')->where('key', $automation['name'])
                ->where(static fn ($q) => $q->whereNull('process_group_id')->orWhere('process_group_id', '<>', $group))
                ->get()->each(static fn (ProcessDefinition $definition): bool => $definition->update(['process_group_id' => $group]));
        }
    }

    private function resetRecords(): void
    {
        $writer = app(RecordWriter::class);
        $options = new WriteOptions(origin: WriteOptions::SEED, pluginEvents: false);
        $invoices = DynamicRecord::forTableName('musikschule_rechnungen');
        $payments = DynamicRecord::forTableName('musikschule_zahlungen');
        $lines = DynamicRecord::forTableName('musikschule_rechnungspositionen');

        // Import-Rechnungen aus einem Lasttest: in den Papierkorb, ohne Protokoll je Datensatz.
        $invoices->newQuery()->where('rechnungsnummer', 'like', 'IMP-%')->update(['deleted_at' => now()]);

        foreach ($invoices->newQuery()->where('rechnungsnummer', 'like', 'R-%')
            ->where(static fn ($q) => $q->whereNotNull('mahnstufe')->orWhereNotNull('gemahnt_am')->orWhereNotNull('mahngebuehr'))->orderBy('id')->get() as $invoice) {
            $writer->update($invoice, ['mahnstufe' => null, 'gemahnt_am' => null, 'mahngebuehr' => null], $options);
        }

        foreach ($payments->newQuery()->where('bemerkung', self::MARKER)->orderBy('id')->get() as $payment) {
            $writer->delete($payment, $options);
        }

        // Die Rechnung der Anleitung: jede frühere in den Papierkorb (ihre Nummer bleibt vergeben), dann eine frische im Entwurf.
        foreach ($invoices->newQuery()->where('bemerkung', self::MARKER)->orderBy('id')->get() as $invoice) {
            foreach ($payments->newQuery()->where('rechnung', $invoice->getKey())->get() as $payment) {
                $writer->delete($payment, $options);
            }

            foreach ($lines->newQuery()->where('rechnung', $invoice->getKey())->get() as $line) {
                $writer->delete($line, $options);
            }

            $writer->delete($invoice, $options);
        }

        $student = DynamicRecord::forTableName('musikschule_schueler')->newQuery()->where('vorname', 'Lena')->where('nachname', 'Meier')->first()
            ?? throw new RuntimeException('Die Schülerin Lena Meier fehlt in der Musikschule-Demo.');
        $spring = DynamicRecord::forTableName('musikschule_semester')->newQuery()->where('bezeichnung', 'FS 2027')->value('id')
            ?? throw new RuntimeException('Das Semester „FS 2027“ fehlt in der Musikschule-Demo.');
        $invoice = $writer->create('musikschule_rechnungen', ['datum' => today()->toDateString(), 'faellig_am' => today()->addDays(30)->toDateString(),
            'status' => 'entwurf', 'bemerkung' => self::MARKER, 'schueler' => $student->getKey(), 'semester' => $spring], $options);
        $writer->create('musikschule_rechnungspositionen', ['rechnung' => $invoice->getKey(), 'art' => 'sonstiges', 'text' => self::MARKER,
            'menge' => 1, 'einzelpreis' => self::INVOICE_AMOUNT], $options);

        // Anmeldungen, die die Anleitung in den Kursen der Regel „Kurs voll“ anlegt (die der Demo haben keinen Verfasser).
        $courses = DynamicRecord::forTableName('musikschule_kurse')->newQuery()->whereIn('bezeichnung', self::COURSES)->pluck('id');

        foreach (DynamicRecord::forTableName('musikschule_anmeldungen')->newQuery()->whereIn('kurs', $courses)->whereNotNull('created_by')->orderBy('id')->get() as $enrolment) {
            $writer->delete($enrolment, $options);
        }
    }

    /** Rollen der Abnahme (nicht Teil der App-Definition), Startrechte der App-Rollen wie im Paket, Zuordnung der Personen. */
    private function roles(int $appId, User $office): void
    {
        $officeRole = $this->role(self::OFFICE_ROLE, $appId, self::OFFICE_PERMISSIONS);
        $teacherRole = $this->role(self::TEACHER_ROLE, $appId, ['processes.own', 'assistant.data']);

        foreach ((array) ($this->package()['roles'] ?? []) as $definition) {
            $role = Role::query()->where('app_id', $appId)->where('name', $definition['name'])->first();

            if ($role !== null) {
                $this->packageRights($role, (array) ($definition['permissions'] ?? []));
            }
        }

        $appOffice = Role::query()->where('app_id', $appId)->where('name', MusikschuleDemoSeeder::OFFICE_ROLE)->firstOrFail();
        $office->syncRoles([User::ROLE_DEFAULT, $appOffice, $officeRole]);
        $office->update(['current_app_id' => $appId]);

        $teacher = User::query()->where('email', self::TEACHER_EMAIL)->firstOrFail();
        $teacher->assignRole($teacherRole);
        $teacher->update(['current_app_id' => $appId]);

        foreach ([self::NO_ASSISTANT_EMAIL, self::MANAGEMENT_EMAIL] as $email) {
            $person = User::query()->where('email', $email)->firstOrFail();
            $person->removeRole($teacherRole);
            $person->removeRole($officeRole);
            $person->update(['current_app_id' => $appId, 'is_active' => true]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Fehlende Rechte des Pakets ergänzen (z. B. nach Tests von Hand entzogene) und Startrechte (`processes.run.…`,
     * `processes.group.…`), die das Paket der Rolle nicht gibt, entziehen. Andere Rechte bleiben.
     *
     * @param  list<string>  $names
     */
    private function packageRights(Role $role, array $names): void
    {
        $names = PermissionScopes::splitSystem($names)[0];
        $missing = Permission::query()->where('guard_name', 'web')->whereIn('name', $names)
            ->whereNotIn('id', $role->permissions()->pluck('permissions.id'))->get();
        $extra = $role->permissions()->pluck('name')->map(strval(...))->filter(static fn (string $name): bool => ! in_array($name, $names, true)
            && (str_starts_with($name, ProcessDefinition::RUN_PERMISSION_PREFIX) || str_starts_with($name, ProcessGroup::START_PERMISSION_PREFIX)))->values()->all();

        if ($missing->isNotEmpty()) {
            $role->givePermissionTo($missing);
        }

        if ($extra !== []) {
            $role->revokePermissionTo($extra);
        }

        if ($missing->isNotEmpty() || $extra !== []) {
            $this->command?->info("Rolle „{$role->name}“: {$missing->count()} Rechte aus dem Paket ergänzt, ".count($extra).' Startrechte entzogen.');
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

    /** @param  list<int>  $people */
    private function passwords(array $people): void
    {
        $password = (string) config('saft.demo_user_password');

        if ($password === '' || Validator::make(['password' => $password], ['password' => Password::defaults()])->fails()) {
            $this->command?->warn('DEMO_USER_PASSWORD fehlt oder genügt den Passwortregeln nicht – Passwörter der Testpersonen unverändert.');

            return;
        }

        User::query()->whereKey($people)->get()->each(static fn (User $user): bool => $user->update(['password' => $password]));
    }

    /** @return list<string> */
    private function packagedKeys(): array
    {
        return (new Collection((array) ($this->package()['automations'] ?? [])))->map(static fn (array $a): string => (string) $a['name'])->all();
    }

    /** @return array<string, mixed> */
    private function package(): array
    {
        return json_decode((string) file_get_contents(database_path(MusikschuleDemoSeeder::FILE)), true, 512, JSON_THROW_ON_ERROR);
    }
}
