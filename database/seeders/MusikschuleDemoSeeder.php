<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Apps\Definition\AppInstaller;
use App\Apps\Update\ChangeExecutor;
use App\Apps\Update\ChangePlanner;
use App\Documents\Templates\TemplateFields;
use App\DynamicData\CustomTableLookup;
use App\Models\App;
use App\Models\CustomTable;
use App\Models\DocumentTemplate;
use App\Models\DynamicRecord;
use App\Models\ProcessDefinition;
use App\Models\Role;
use App\Models\User;
use App\Processes\ProcessApproval;
use App\Processes\ProcessFormat;
use Database\Seeders\Concerns\SeedsDemoTables;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Musikschule (Demo): eine mittelgrosse App mit 21 Tabellen, entworfen mit dem KI-App-Designer (B-107, Etappe 7) und
 * von Hand verbessert. Die App selbst kommt aus der App-Definition database/seeders/apps/musikschule.saft-app.json und
 * wird über den normalen Installer angelegt – derselbe Weg wie „App installieren“. Dazu Beispieldaten: ein Semester
 * mit Unterricht, Präsenzen, Rechnungen und Zahlungen, ein zweites begonnen.
 *
 *   php artisan db:seed --class=MusikschuleDemoSeeder
 *
 * Wiederholbar: Ist die App schon da (auch unter anderem Namen), ergänzt der Seeder nur fehlende Daten; ist die Demo
 * halb gefüllt (Beispieldaten vorhanden, aber eine Tabelle leer – z. B. nach einem abgebrochenen Lauf), lädt er alle
 * Demo-Daten neu. Fehlt ihr die Tabelle Ferien (App-Stand 1.0), wird sie zuerst aktualisiert – derselbe Weg wie
 * „Aktualisieren …“ auf der Seite Apps, nur mit den vorgewählten Schritten.
 *
 * Lehrpersonen (1.7, B-134): Jede Demo-Lehrperson bekommt einen Benutzer vorname.nachname@musikschule.example mit den
 * Rollen „benutzer“ und „Lehrperson“ (Zeilenrechte: nur eigene Kurse, Lektionen, Anmeldungen, Präsenzen, Schüler),
 * eingetragen im Feld „Benutzerkonto“. Passwort aus DEMO_USER_PASSWORD, sonst zufällig. Ab 1.8 (B-197) hat die Rolle
 * auch Stundenplan und Präsenz erfassen des Plugins „Musikschule: Planung“, die Rolle „Musikschule“ alle Plugin-Rechte.
 *
 * Feldbeschreibungen (1.9, B-172): Statuswerte, Datums- und Betragsfelder sagen in der App-Definition, was sie bedeuten.
 *
 * Mahnlauf (1.10, B-142 P1a.2): Die Rechnungen haben Mahnstufe, Gemahnt am und Mahngebühr; der Lauf „Mahnlauf“ selbst
 * ist Beispiel der Demo und kommt aus diesem Seeder, nicht aus der App-Definition (PROCESSES.md P5). Er wird einmal
 * angelegt und freigegeben, die Rolle „Musikschule“ darf ihn starten; eine vorhandene Definition bleibt unverändert.
 *
 * Personenbezogen (1.11, B-215, Nr. 62): Die Tabellen Schüler, Kontaktpersonen und Lehrpersonen sind gekennzeichnet
 * (gefahrloser Schritt beim Aktualisieren).
 *
 * Rechnungslauf (1.12, B-142 P1b.2, B-137): Anmeldungen haben die Felder Semester (aus dem Kurs übernommen) und
 * Rechnung (leer = noch nicht verrechnet),
 * Schüler das Feld Rechnung an (Kontaktperson), der Positionstext übernimmt die Kursbezeichnung. Der Lauf
 * „Rechnungslauf“ legt je Schülerin bzw. Schüler mit unverrechneten Anmeldungen eines Semesters eine Rechnung mit einer
 * Position je Anmeldung an, markiert die Anmeldungen, erzeugt die Semesterrechnung und fasst alle zu einem PDF zusammen.
 * Die Rechnungen des HS 2026 sind schon verrechnet, im FS 2027 warten drei Anmeldungen im Workshop Songwriting.
 *
 * Prozess „Rechnung nachfassen“ (B-142 P3.1): Beispiel für einen Wartepunkt auf Zeit, aus diesem Seeder wie die Läufe.
 * Er wartet bis einige Tage nach der Fälligkeit einer Rechnung und meldet sie der Rolle „Musikschule“, wenn dann noch
 * ein Betrag offen ist. Einmal angelegt und freigegeben; eine vorhandene Definition bleibt unverändert.
 *
 * Prozess „Zahlung überwachen“ (B-142 P3.2): Beispiel für einen Prozess, der für einen Datensatz läuft. Er startet, wenn
 * eine Rechnung auf „Versendet“ wechselt, wartet auf den Datensatz, bis nichts mehr offen ist, längstens bis zehn Tage
 * nach der Fälligkeit, und meldet der Rolle „Musikschule“ den Zahlungseingang bzw. die überschrittene Frist. Die Regel
 * mit Knopf „Zahlung überwachen“ startet ihn für gewählte, schon versendete Rechnungen (`process.start`).
 *
 * Prozess „Zahlungsaufschub“ (B-142 P3.3): Beispiel für Schritte mit Menschen. Wer ihn startet, gibt in „Meine Aufgaben“
 * Begründung und Tage ein; die Rolle „Musikschule“ gibt frei oder lehnt ab (Frist fünf Tage, danach eine Erinnerung).
 * Die startende Person erhält eine Mitteilung mit dem Ergebnis.
 *
 * Prozess „Offene Rechnungen überwachen“ (B-142 P3.4a): Beispiel für Auswahl und Unterprozesse. Er wählt die versendeten
 * Rechnungen mit offenem Betrag und startet für jede „Zahlung überwachen“, ohne zu warten; Rechnungen, die schon
 * überwacht werden, überspringt er.
 */
class MusikschuleDemoSeeder extends Seeder
{
    use SeedsDemoTables;

    /** Schlüssel der Demo-Vorlage „Semesterrechnung“ (B-124; aus der App-Definition, Teil „documents“). */
    public const string INVOICE_TEMPLATE = '8b6e2d94-1f3a-4c7e-a05d-6e9c3b7f2a81';

    public const string FILE = 'seeders/apps/musikschule.saft-app.json';

    /** Schlüssel des Demo-Laufs (1.10, B-142 P1a.2). */
    public const string DUNNING_RUN = 'mahnlauf';

    /** Schlüssel des Rechnungslaufs (1.12, B-142 P1b.2). */
    public const string INVOICE_RUN = 'rechnungslauf';

    /** Schlüssel des Demo-Prozesses „Rechnung nachfassen“ (B-142 P3.1). */
    public const string FOLLOW_UP_PROCESS = 'rechnung_nachfassen';

    /** Schlüssel des Demo-Prozesses „Zahlung überwachen“ (B-142 P3.2): startet beim Versenden einer Rechnung. */
    public const string PAYMENT_PROCESS = 'zahlung_ueberwachen';

    /** Schlüssel der Demo-Regel mit Knopf, die „Zahlung überwachen“ für gewählte Rechnungen startet (B-142 P3.2). */
    public const string PAYMENT_RULE = 'zahlung_ueberwachen_starten';

    /** Schlüssel des Demo-Prozesses „Zahlungsaufschub“ (B-142 P3.3): Eingabe und Freigabe durch Menschen. */
    public const string DEFERRAL_PROCESS = 'zahlungsaufschub';

    /** Schlüssel des Demo-Prozesses „Offene Rechnungen überwachen“ (B-142 P3.4a): ruft „Zahlung überwachen“ je Rechnung. */
    public const string WATCH_ALL_PROCESS = 'offene_rechnungen_ueberwachen';

    /** Rolle der Musikschul-Verwaltung aus der App-Definition, startet den Mahnlauf. */
    public const string OFFICE_ROLE = 'Musikschule';

    /** Rolle der Lehrpersonen aus der App-Definition (1.7, B-134). */
    public const string TEACHER_ROLE = 'Lehrperson';

    /** E-Mail-Domain der Demo-Lehrpersonen und ihrer Benutzer. */
    public const string TEACHER_DOMAIN = '@musikschule.example';

    /** Ferien und Feiertage der Beispieldaten (Kanton Zürich): Bezeichnung, von, bis */
    public const array HOLIDAYS = [
        ['Herbstferien', '2026-10-05', '2026-10-16'],
        ['Weihnachtsferien', '2026-12-21', '2027-01-01'],
        ['Sportferien', '2027-02-08', '2027-02-19'],
        ['Karfreitag und Ostern', '2027-03-26', '2027-03-29'],
        ['Frühlingsferien', '2027-04-19', '2027-04-30'],
        ['Auffahrt', '2027-05-06', '2027-05-07'],
        ['Pfingstmontag', '2027-05-17', '2027-05-17'],
        ['Sommerferien', '2027-07-12', '2027-08-13'],
    ];

    /** @var array<string, mixed>|null */
    private ?array $definitionCache = null;

    /** @return array<string, mixed> die App-Definition aus der Datei */
    public function appDefinition(): array
    {
        return $this->definitionCache ??= json_decode((string) file_get_contents(database_path(self::FILE)), true, 512, JSON_THROW_ON_ERROR);
    }

    public function demoAppDefinition(): array
    {
        $app = $this->appDefinition()['app'];

        return ['uuid' => $app['key'], 'name' => $app['name'], 'prefix' => $app['prefix'], 'icon' => $app['icon'], 'sort_order' => 560, 'manual' => 'musikschule'];
    }

    public function run(): void
    {
        $app = self::installedApp();

        if ($app === null) {
            $this->install();
        } elseif (! $this->demoInstalled() || version_compare((string) $app->version, (string) $this->appDefinition()['app']['version'], '<')) {
            // Ältere App (fehlende Tabellen oder ältere Version, z. B. 1.1 ohne Dokumentvorlage) aktualisieren.
            $this->update($app);
        }

        $empty = $this->emptyDemoTables();

        if (in_array('musikschule_faecher', $empty, true)) {
            $this->seedRecords();
        } elseif (array_diff($empty, ['musikschule_ferien']) !== [] && $this->hasDemoRecords()) {
            // Halb gefüllt, z. B. nach einem abgebrochenen Lauf: alle Demo-Daten neu laden (in einer Transaktion). Nur wenn
            // die ersten Beispieldaten von diesem Seeder stammen – eigene Daten in einer gleichen App bleiben unberührt.
            $this->command?->warn('Musikschule (Demo) unvollständig, leer: '.implode(', ', $empty).' – Demo-Daten werden neu geladen.');
            $this->resetDemoData();
        } elseif (in_array('musikschule_ferien', $empty, true)) {
            $this->seedHolidays();
        }

        $this->seedTeacherAccounts();
        $this->seedInvoiceLinks();
        $this->seedDunningRun();
        $this->seedInvoiceRun();
        $this->seedFollowUpProcess();
        $this->seedPaymentWatch();
        $this->seedDeferralProcess();
        $this->seedWatchAllProcess();
        $this->seedDemoManual();
        // Zahlungsempfänger der QR-Rechnung (1.4), nur wo im Briefpapier noch nichts steht; Beispiel-IBAN von SIX.
        $this->demoQrCreditor('musikschule_rechnungen', [
            'firma' => 'Musikschule Muster', 'strasse' => 'Notenweg 3', 'plz' => '3011', 'ort' => 'Bern', 'land' => 'CH',
            'iban' => 'CH93 0076 2011 6238 5295 7',
        ]);
    }

    /** @return list<string> Demo-Tabellen ohne Datensätze */
    private function emptyDemoTables(): array
    {
        return array_values(array_filter($this->demoTableNames(), static fn (string $table): bool => DynamicRecord::forTableName($table)->newQuery()->doesntExist()));
    }

    /** Stammen die ersten Beispieldaten von diesem Seeder (Fach „Musiktheorie“ und Semester „HS 2026“)? */
    private function hasDemoRecords(): bool
    {
        return DynamicRecord::forTableName('musikschule_faecher')->newQuery()->where('bezeichnung', 'Musiktheorie')->exists()
            && DynamicRecord::forTableName('musikschule_semester')->newQuery()->where('bezeichnung', 'HS 2026')->exists();
    }

    /** Aus der App-Definition installieren (wie „App installieren“) und aktivieren. */
    private function install(): void
    {
        $app = app(AppInstaller::class)->install($this->appDefinition(), null, $this->superAdmin());
        $app->forceFill(['is_active' => true, 'sort_order' => 560])->save();
    }

    /**
     * Ältere App (z. B. 1.0 ohne Ferien) auf den Stand der Datei bringen: Änderungsplan wie bei „Aktualisieren …“, nur
     * die vorgewählten Schritte (nichts Zerstörendes, keine Konflikte mit eigenen Änderungen), ohne die App umzubenennen.
     * Vorher wird gesichert.
     */
    private function update(App $app): void
    {
        $user = $this->superAdmin();
        $plan = app(ChangePlanner::class)->plan($app, $this->appDefinition(), $user);

        if (! $plan->canApply()) {
            throw new RuntimeException('Musikschule: Aktualisieren nicht möglich – '.implode(' ', $plan->blockers));
        }

        // Einen eigenen Namen der App behalten (z. B. „Musikschule“ statt „Musikschule (Demo)“).
        $selected = array_values(array_filter($plan->preselected(), static fn (string $id): bool => ! collect($plan->step($id)?->changes ?? [])
            ->contains(static fn (array $c): bool => $plan->step($id)?->kind === 'app' && $c['attr'] === 'name')));

        if ($selected !== []) {
            app(ChangeExecutor::class)->apply($app, $plan, $selected, false, $user);
        }

        // Von 1.1 an: Die Semesterrechnung legte dieser Seeder schon an (ohne Ablage, E-Mail und QR-Rechnung). Im
        // installierten Stand 1.1 fehlt sie, der Änderungsplan sieht Ablage (1.2), E-Mail (1.3) und QR-Rechnung (1.4)
        // deshalb als Konflikt – bei der Demo übernehmen, was noch leer ist.
        $package = collect($this->appDefinition()['documents'] ?? [])->firstWhere('key', self::INVOICE_TEMPLATE);
        $template = DocumentTemplate::query()->where('uuid', self::INVOICE_TEMPLATE)->first();

        if ($package !== null && $template !== null) {
            foreach (['file_field', 'email_to', 'email_subject', 'email_body', 'qr_bill'] as $attribute) {
                if (blank($template->{$attribute}) && filled($package[$attribute] ?? null)
                    && ($attribute !== 'file_field' || TemplateFields::field($template->customTable, (string) $package[$attribute]) !== null)) {
                    $template->{$attribute} = $package[$attribute];
                }
            }

            $template->save();
        }
    }

    private function superAdmin(): User
    {
        return User::query()->orderBy('id')->get()->first(static fn (User $u): bool => $u->isSuperAdmin())
            ?? throw new RuntimeException('Kein Super-Admin vorhanden – zuerst „php artisan db:seed“ ausführen.');
    }

    private function seedHolidays(): void
    {
        foreach (self::HOLIDAYS as [$name, $from, $to]) {
            DynamicRecord::forTableName('musikschule_ferien')->create(['bezeichnung' => $name, 'von' => $from, 'bis' => $to]);
        }
    }

    /**
     * Tabellen der Demo in Anlegereihenfolge: Verknüpfungsziele vor den Tabellen, die auf sie zeigen (für das
     * Zurücksetzen in umgekehrter Reihenfolge).
     *
     * @return list<array{name: string}>
     */
    private function definitions(): array
    {
        $targets = [];

        foreach ($this->appDefinition()['tables'] as $table) {
            $targets[$table['name']] = array_values(array_filter(array_map(
                static fn (array $f): ?string => ($f['type'] ?? null) === 'relation' && ($f['options']['table'] ?? null) !== $table['name'] ? (string) $f['options']['table'] : null,
                $table['fields'],
            )));
        }

        $ordered = [];
        $visit = function (string $name) use (&$visit, &$ordered, $targets): void {
            if (in_array($name, $ordered, true) || ! isset($targets[$name])) {
                return;
            }

            foreach ($targets[$name] as $target) {
                $visit($target);
            }

            $ordered[] = $name;
        };

        foreach (array_keys($targets) as $name) {
            $visit($name);
        }

        return array_map(static fn (string $name): array => ['name' => $name], $ordered);
    }

    protected function reseedDemoData(): void
    {
        $this->seedRecords();
        $this->seedTeacherAccounts();
        $this->seedInvoiceLinks();
    }

    /**
     * Benutzer der Demo-Lehrpersonen (B-134): fehlende anlegen, Rollen „benutzer“ und „Lehrperson“ zuweisen und im
     * leeren Feld „Benutzerkonto“ eintragen. Wiederholbar; ein eingetragener anderer Benutzer bleibt, ein gelöschter
     * Benutzer wird nicht zurückgeholt. Ohne die Rolle (Aktualisieren abgewählt) geschieht nichts.
     */
    private function seedTeacherAccounts(): void
    {
        $role = Role::query()->where('app_id', self::installedApp()?->id)->where('name', self::TEACHER_ROLE)->first();

        if ($role === null) {
            return;
        }

        $teachers = DynamicRecord::forTableName('musikschule_lehrpersonen')->newQuery()
            ->where('email', 'like', '%'.self::TEACHER_DOMAIN)->whereNull('benutzer')->orderBy('id')->get();
        $password = null;

        foreach ($teachers as $teacher) {
            $user = User::withTrashed()->firstOrNew(['email' => mb_strtolower((string) $teacher->getAttribute('email'))]);

            if ($user->trashed()) {
                continue;
            }

            if (! $user->exists) {
                $user->fill(['name' => $teacher->getAttribute('vorname').' '.$teacher->getAttribute('nachname'), 'password' => $password ??= $this->demoUserPassword(),
                    'email_verified_at' => now(), 'is_active' => true])->save();
            }

            $user->assignRole([User::ROLE_DEFAULT, $role]);
            $teacher->setAttribute('benutzer', $user->id)->save();
        }
    }

    /**
     * Felder des Rechnungslaufs (1.12) in den Demo-Daten füllen, nur wo sie leer sind: Semester der Anmeldungen aus
     * ihrem Kurs, „Rechnung an“ aus dem
     * Rechnungsempfänger der Kontakte, „Rechnung“ der Anmeldungen aus der Rechnung mit einer Position für ihren Kurs
     * (an die Schülerin bzw. den Schüler oder ihre Kontaktperson). Dazu drei unverrechnete Anmeldungen im Workshop
     * Songwriting des FS 2027, gleich mit dem Semester des Kurses (sonst fände sie der Rechnungslauf erst nach einem
     * zweiten Seeder-Lauf). Nur mit den Beispieldaten dieses Seeders; ohne die Felder geschieht nichts.
     */
    private function seedInvoiceLinks(): void
    {
        $lookup = app(CustomTableLookup::class);
        $lookup->forget();

        $enrolments = $lookup->byName('musikschule_anmeldungen');

        if ($enrolments?->fields->firstWhere('name', 'rechnung') === null || $enrolments->fields->firstWhere('name', 'semester') === null
            || $lookup->byName('musikschule_schueler')?->fields->firstWhere('name', 'rechnung_an') === null || ! $this->hasDemoRecords()) {
            return;
        }

        $students = DynamicRecord::forTableName('musikschule_schueler')->newQuery()->get()->keyBy('id');
        $courses = DynamicRecord::forTableName('musikschule_kurse')->newQuery()->get()->keyBy('id');

        foreach (DynamicRecord::forTableName('musikschule_anmeldungen')->newQuery()->whereNull('semester')->orderBy('id')->get() as $enrolment) {
            $semester = $courses->get($enrolment->getAttribute('kurs'))?->getAttribute('semester');

            if ($semester !== null) {
                $enrolment->setAttribute('semester', $semester)->save();
            }
        }

        foreach (DynamicRecord::forTableName('musikschule_schuelerkontakte')->newQuery()->where('rechnungsempfaenger', true)->orderBy('id')->get() as $contact) {
            $student = $students->get($contact->getAttribute('schueler'));

            if ($student !== null && $student->getAttribute('rechnung_an') === null) {
                $student->setAttribute('rechnung_an', $contact->getAttribute('kontaktperson'))->save();
            }
        }

        $invoices = DynamicRecord::forTableName('musikschule_rechnungen')->newQuery()->get()->keyBy('id');
        $lines = DynamicRecord::forTableName('musikschule_rechnungspositionen')->newQuery()->whereNotNull('kurs')->orderBy('id')->get();

        foreach (DynamicRecord::forTableName('musikschule_anmeldungen')->newQuery()->whereNull('rechnung')->where('status', 'aktiv')->orderBy('id')->get() as $enrolment) {
            $student = $students->get($enrolment->getAttribute('schueler'));
            $line = $lines->first(static function (DynamicRecord $line) use ($enrolment, $student, $invoices): bool {
                $invoice = $invoices->get($line->getAttribute('rechnung'));

                return $invoice !== null && (int) $line->getAttribute('kurs') === (int) $enrolment->getAttribute('kurs')
                    && ((int) $invoice->getAttribute('schueler') === (int) $enrolment->getAttribute('schueler')
                        || ($student?->getAttribute('rechnung_an') !== null && (int) $invoice->getAttribute('kontaktperson') === (int) $student->getAttribute('rechnung_an')));
            });

            if ($line !== null) {
                $enrolment->setAttribute('rechnung', $line->getAttribute('rechnung'))->save();
            }
        }

        $workshop = DynamicRecord::forTableName('musikschule_kurse')->newQuery()->where('bezeichnung', 'Workshop Songwriting')->first();

        if ($workshop === null || DynamicRecord::forTableName('musikschule_anmeldungen')->newQuery()->where('kurs', $workshop->getKey())->exists()) {
            return;
        }

        foreach ([['Lena', 'Meier'], ['Sarah', 'Fischer'], ['Kevin', 'Müller']] as [$first, $last]) {
            $student = $students->first(static fn (DynamicRecord $s): bool => $s->getAttribute('vorname') === $first && $s->getAttribute('nachname') === $last);

            if ($student !== null) {
                DynamicRecord::forTableName('musikschule_anmeldungen')->create(['schueler' => $student->getKey(), 'kurs' => $workshop->getKey(),
                    'semester' => $workshop->getAttribute('semester'), 'datum' => '2026-12-03', 'status' => 'aktiv']);
            }
        }
    }

    /**
     * Mahnlauf der Demo (B-142 P1a.2): einmal anlegen, freigeben und der Rolle „Musikschule“ zum Starten geben. Ohne die
     * Mahnfelder (Aktualisieren auf 1.10 abgewählt) oder mit vorhandener Definition geschieht nichts.
     */
    private function seedDunningRun(): void
    {
        $app = self::installedApp();
        $lookup = app(CustomTableLookup::class);
        $lookup->forget();
        $invoices = $lookup->byName('musikschule_rechnungen');

        if ($app === null || $invoices === null || $invoices->fields->firstWhere('name', 'mahnstufe') === null
            || ProcessDefinition::query()->where('app_id', $app->id)->where('key', self::DUNNING_RUN)->exists()) {
            return;
        }

        $admin = $this->superAdmin();
        $definition = ProcessDefinition::query()->create([
            'app_id' => $app->id,
            'key' => self::DUNNING_RUN,
            'kind' => ProcessFormat::RUN,
            'name' => ['de' => 'Mahnlauf', 'en' => 'Dunning run', 'fr' => 'Relance des factures', 'it' => 'Solleciti di pagamento'],
            'description' => [
                'de' => 'Mahnt versendete Rechnungen mit offenem Betrag, die am Stichtag seit mehr als 30 Tagen fällig und seit 30 Tagen nicht gemahnt sind – auch teilweise bezahlte. Je Rechnung steigt die Mahnstufe um 1 (höchstens 3), Gemahnt am wird der Stichtag, und die Mahngebühr kommt dazu. Vor der dritten Mahnung erhalten Sie eine Mitteilung.',
                'en' => 'Sends reminders for sent invoices with an open amount that have been due for more than 30 days on the reference date and not reminded in the last 30 days – including partly paid ones. For each invoice the reminder level rises by 1 (at most 3), Reminded on becomes the reference date, and the reminder fee is added. Before the third reminder you receive a notification.',
                'fr' => 'Relance les factures envoyées avec un montant ouvert, échues depuis plus de 30 jours à la date de référence et sans rappel depuis 30 jours – y compris celles payées en partie. Pour chaque facture, le niveau de rappel augmente de 1 (au plus 3), Rappel le prend la date de référence et les frais de rappel sont ajoutés. Avant le troisième rappel, vous recevez une notification.',
                'it' => 'Sollecita le fatture inviate con un importo aperto, scadute da più di 30 giorni alla data di riferimento e non sollecitate negli ultimi 30 giorni – anche quelle pagate in parte. Per ogni fattura il livello di sollecito aumenta di 1 (al massimo 3), Sollecitato il diventa la data di riferimento e si aggiungono le spese di sollecito. Prima del terzo sollecito ricevete una notifica.',
            ],
            'is_active' => false,
        ]);
        $version = $definition->revise(self::dunningRun(), (int) $admin->id);

        if ($version !== null) {
            app(ProcessApproval::class)->approve($version, $admin);
        }

        Role::query()->where('app_id', $app->id)->where('name', self::OFFICE_ROLE)->first()?->givePermissionTo($definition->runPermission());
    }

    /**
     * Rechnungslauf der Demo (1.12, B-142 P1b.2): wie der Mahnlauf einmal anlegen, freigeben und der Rolle „Musikschule“
     * zum Starten geben. Ohne das Feld Rechnung der Anmeldungen (Aktualisieren auf 1.12 abgewählt) geschieht nichts.
     */
    private function seedInvoiceRun(): void
    {
        $app = self::installedApp();
        $lookup = app(CustomTableLookup::class);
        $lookup->forget();
        $enrolments = $lookup->byName('musikschule_anmeldungen');

        if ($app === null || $enrolments === null || $enrolments->fields->firstWhere('name', 'rechnung') === null
            || $lookup->byName('musikschule_schueler')?->fields->firstWhere('name', 'rechnung_an') === null
            || ProcessDefinition::query()->where('app_id', $app->id)->where('key', self::INVOICE_RUN)->exists()) {
            return;
        }

        $admin = $this->superAdmin();
        $definition = ProcessDefinition::query()->create([
            'app_id' => $app->id,
            'key' => self::INVOICE_RUN,
            'kind' => ProcessFormat::RUN,
            'name' => ['de' => 'Rechnungslauf', 'en' => 'Invoice run', 'fr' => 'Facturation', 'it' => 'Fatturazione'],
            'description' => [
                'de' => 'Verrechnet die aktiven Anmeldungen eines Semesters, die noch auf keiner Rechnung stehen: je Schülerin bzw. Schüler eine Rechnung an die Person aus „Rechnung an“ (sonst an sie bzw. ihn selbst) mit einer Position je Anmeldung. Die Anmeldungen bekommen die Rechnung eingetragen, die Semesterrechnung wird erzeugt und an der Rechnung abgelegt; am Ende steht ein PDF mit allen Rechnungen zum Herunterladen bereit.',
                'en' => 'Bills the active enrolments of a semester that are not on an invoice yet: one invoice per student to the person in “Invoice to” (otherwise to the student), with one line per enrolment. The enrolments get the invoice entered, the semester invoice is generated and stored with the invoice; at the end one PDF with all invoices is ready to download.',
                'fr' => 'Facture les inscriptions actives d’un semestre qui ne figurent encore sur aucune facture : une facture par élève, adressée à la personne de « Facture à » (sinon à l’élève), avec une ligne par inscription. Les inscriptions reçoivent la facture, la facture semestrielle est générée et classée avec la facture ; à la fin, un PDF avec toutes les factures est prêt à télécharger.',
                'it' => 'Fattura le iscrizioni attive di un semestre che non figurano ancora su alcuna fattura: una fattura per allievo, alla persona indicata in «Fattura a» (altrimenti all’allievo), con una riga per iscrizione. Le iscrizioni ricevono la fattura, la fattura semestrale viene generata e archiviata con la fattura; alla fine un PDF con tutte le fatture è pronto da scaricare.',
            ],
            'is_active' => false,
        ]);
        $version = $definition->revise(self::invoiceRun(), (int) $admin->id);

        if ($version !== null) {
            app(ProcessApproval::class)->approve($version, $admin);
        }

        Role::query()->where('app_id', $app->id)->where('name', self::OFFICE_ROLE)->first()?->givePermissionTo($definition->runPermission());
    }

    /**
     * Prozess „Rechnung nachfassen“ der Demo (B-142 P3.1): einmal anlegen, freigeben und der Rolle „Musikschule“ zum
     * Starten geben. Anders als die Läufe hängt er an keiner App-Version: Er kommt bei jedem Lauf des Seeders nach.
     */
    private function seedFollowUpProcess(): void
    {
        $app = self::installedApp();
        $lookup = app(CustomTableLookup::class);
        $lookup->forget();

        if ($app === null || $lookup->byName('musikschule_rechnungen')?->fields->firstWhere('name', 'offen') === null
            || ProcessDefinition::query()->where('key', self::FOLLOW_UP_PROCESS)->exists()) {
            return;
        }

        $admin = $this->superAdmin();
        $definition = ProcessDefinition::query()->create([
            'app_id' => $app->id,
            'key' => self::FOLLOW_UP_PROCESS,
            'kind' => ProcessFormat::PROCESS,
            'name' => ['de' => 'Rechnung nachfassen', 'en' => 'Follow up invoice', 'fr' => 'Suivi de facture', 'it' => 'Seguito della fattura'],
            'description' => [
                'de' => 'Legt eine Rechnung auf Wiedervorlage: Der Prozess wartet bis zur gewählten Zahl Tage nach ihrer Fälligkeit. Ist dann noch ein Betrag offen, erhält die Musikschul-Verwaltung eine Mitteilung; ist sie bezahlt, endet er ohne Meldung.',
                'en' => 'Puts an invoice on follow-up: the process waits until the chosen number of days after its due date. If an amount is still open then, the music school office receives a notification; if it is paid, the process ends without a message.',
                'fr' => 'Met une facture en suivi : le processus attend jusqu’au nombre de jours choisi après son échéance. S’il reste alors un montant ouvert, l’administration de l’école de musique reçoit une notification ; si elle est payée, il se termine sans message.',
                'it' => 'Mette una fattura in seguito: il processo attende fino al numero di giorni scelto dopo la scadenza. Se allora resta un importo aperto, l’amministrazione della scuola di musica riceve una notifica; se è pagata, termina senza messaggio.',
            ],
            'is_active' => false,
        ]);
        $version = $definition->revise(self::followUpProcess(), (int) $admin->id);

        if ($version !== null) {
            app(ProcessApproval::class)->approve($version, $admin);
        }

        Role::query()->where('app_id', $app->id)->where('name', self::OFFICE_ROLE)->first()?->givePermissionTo($definition->runPermission());
    }

    /**
     * Prozess „Zahlung überwachen“ und die Regel mit Knopf dazu (B-142 P3.2): einmal anlegen und freigeben, erst der
     * Prozess, dann die Regel, die ihn startet. Vorhandene Definitionen bleiben unverändert.
     */
    private function seedPaymentWatch(): void
    {
        $app = self::installedApp();
        $lookup = app(CustomTableLookup::class);
        $lookup->forget();

        if ($app === null || $lookup->byName('musikschule_rechnungen')?->fields->firstWhere('name', 'offen') === null) {
            return;
        }

        $admin = $this->superAdmin();

        foreach ([
            [self::PAYMENT_PROCESS, ProcessFormat::PROCESS, self::paymentProcess(),
                ['de' => 'Zahlung überwachen', 'en' => 'Watch payment', 'fr' => 'Surveiller le paiement', 'it' => 'Sorvegliare il pagamento'],
                [
                    'de' => 'Startet von selbst, wenn eine Rechnung versendet wird, und wartet auf ihre Zahlung. Ist nichts mehr offen, erhält die Musikschul-Verwaltung eine Mitteilung; ist zehn Tage nach der Fälligkeit noch etwas offen, eine Erinnerung.',
                    'en' => 'Starts by itself when an invoice is sent and waits for its payment. Once nothing is open, the music school office receives a notification; if something is still open ten days after the due date, a reminder.',
                    'fr' => 'Démarre de lui-même lorsqu’une facture est envoyée et attend son paiement. Dès que plus rien n’est ouvert, l’administration de l’école de musique reçoit une notification ; s’il reste un montant ouvert dix jours après l’échéance, un rappel.',
                    'it' => 'Si avvia da solo quando una fattura viene inviata e ne attende il pagamento. Quando non resta più nulla di aperto, l’amministrazione della scuola di musica riceve una notifica; se dieci giorni dopo la scadenza resta un importo aperto, un promemoria.',
                ]],
            [self::PAYMENT_RULE, ProcessFormat::RULE, self::paymentRule(),
                ['de' => 'Zahlung überwachen', 'en' => 'Watch payment', 'fr' => 'Surveiller le paiement', 'it' => 'Sorvegliare il pagamento'],
                [
                    'de' => 'Nur für versendete Rechnungen mit offenem Betrag.',
                    'en' => 'Only for sent invoices with an open amount.',
                    'fr' => 'Uniquement pour les factures envoyées avec un montant ouvert.',
                    'it' => 'Solo per le fatture inviate con un importo aperto.',
                ]],
        ] as [$key, $kind, $document, $name, $description]) {
            if (ProcessDefinition::query()->where('key', $key)->exists()) {
                continue;
            }

            $definition = ProcessDefinition::query()->create([
                'app_id' => $app->id,
                'key' => $key,
                'kind' => $kind,
                'name' => $name,
                'description' => $description,
                'is_active' => false,
            ]);
            $version = $definition->revise($document, (int) $admin->id);

            if ($version !== null) {
                app(ProcessApproval::class)->approve($version, $admin);
            }
        }
    }

    /**
     * Prozess „Zahlungsaufschub“ der Demo (B-142 P3.3): einmal anlegen, freigeben und der Rolle „Musikschule“ zum Starten
     * geben. Eine vorhandene Definition bleibt unverändert.
     */
    private function seedDeferralProcess(): void
    {
        $app = self::installedApp();
        $lookup = app(CustomTableLookup::class);
        $lookup->forget();

        if ($app === null || $lookup->byName('musikschule_rechnungen')?->fields->firstWhere('name', 'offen') === null
            || ProcessDefinition::query()->where('key', self::DEFERRAL_PROCESS)->exists()) {
            return;
        }

        $admin = $this->superAdmin();
        $definition = ProcessDefinition::query()->create([
            'app_id' => $app->id,
            'key' => self::DEFERRAL_PROCESS,
            'kind' => ProcessFormat::PROCESS,
            'name' => ['de' => 'Zahlungsaufschub', 'en' => 'Payment deferral', 'fr' => 'Report de paiement', 'it' => 'Dilazione di pagamento'],
            'description' => [
                'de' => 'Beantragt einen Zahlungsaufschub für eine Rechnung: Sie geben in „Meine Aufgaben“ Begründung und Tage ein, die Musikschul-Verwaltung gibt frei oder lehnt ab. Sie erhalten eine Mitteilung mit dem Ergebnis.',
                'en' => 'Requests a payment deferral for an invoice: you enter the reason and days in “My tasks”, the music school office approves or rejects. You receive a notification with the result.',
                'fr' => 'Demande un report de paiement pour une facture : vous saisissez le motif et les jours dans « Mes tâches », l’administration de l’école de musique approuve ou refuse. Vous recevez une notification avec le résultat.',
                'it' => 'Richiede una dilazione di pagamento per una fattura: inserisci motivo e giorni in «I miei compiti», l’amministrazione della scuola di musica approva o respinge. Ricevi una notifica con il risultato.',
            ],
            'is_active' => false,
        ]);
        $version = $definition->revise(self::deferralProcess(), (int) $admin->id);

        if ($version !== null) {
            app(ProcessApproval::class)->approve($version, $admin);
        }

        Role::query()->where('app_id', $app->id)->where('name', self::OFFICE_ROLE)->first()?->givePermissionTo($definition->runPermission());
    }

    /**
     * Prozess „Offene Rechnungen überwachen“ der Demo (B-142 P3.4a): einmal anlegen, freigeben und der Rolle „Musikschule“
     * zum Starten geben, nach „Zahlung überwachen“, den er aufruft. Eine vorhandene Definition bleibt unverändert.
     */
    private function seedWatchAllProcess(): void
    {
        $app = self::installedApp();

        if ($app === null || ! ProcessDefinition::query()->where('key', self::PAYMENT_PROCESS)->exists()
            || ProcessDefinition::query()->where('key', self::WATCH_ALL_PROCESS)->exists()) {
            return;
        }

        $admin = $this->superAdmin();
        $definition = ProcessDefinition::query()->create([
            'app_id' => $app->id,
            'key' => self::WATCH_ALL_PROCESS,
            'kind' => ProcessFormat::PROCESS,
            'name' => ['de' => 'Offene Rechnungen überwachen', 'en' => 'Watch open invoices', 'fr' => 'Surveiller les factures ouvertes', 'it' => 'Sorvegliare le fatture aperte'],
            'description' => [
                'de' => 'Startet „Zahlung überwachen“ für jede versendete Rechnung mit offenem Betrag, die noch nicht überwacht wird. Er wartet nicht auf die Zahlungen.',
                'en' => 'Starts “Watch payment” for every sent invoice with an open amount that is not watched yet. It does not wait for the payments.',
                'fr' => 'Démarre « Surveiller le paiement » pour chaque facture envoyée avec un montant ouvert qui n’est pas encore surveillée. Il n’attend pas les paiements.',
                'it' => 'Avvia «Sorvegliare il pagamento» per ogni fattura inviata con un importo aperto non ancora sorvegliata. Non attende i pagamenti.',
            ],
            'is_active' => false,
        ]);
        $version = $definition->revise(self::watchAllProcess(), (int) $admin->id);

        if ($version !== null) {
            app(ProcessApproval::class)->approve($version, $admin);
        }

        Role::query()->where('app_id', $app->id)->where('name', self::OFFICE_ROLE)->first()?->givePermissionTo($definition->runPermission());
    }

    /**
     * Die Definition des Prozesses „Offene Rechnungen überwachen“ (saft-process/1, Art process): Auswahl, dann je Treffer
     * ein Unterprozess ohne Warten.
     *
     * @return array<string, mixed>
     */
    public static function watchAllProcess(): array
    {
        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'key' => self::WATCH_ALL_PROCESS,
            'trigger' => ['on' => 'manual'],
            'effect' => [
                ['command' => 'record.search', 'table' => 'musikschule_rechnungen'],
                ['command' => ProcessFormat::START, 'process' => self::PAYMENT_PROCESS],
            ],
            'steps' => [
                ['id' => 'offene', 'block' => ProcessFormat::SELECT, 'table' => 'musikschule_rechnungen', 'as' => 'offene',
                    'where' => "status = 'versendet' and offen > 0", 'order' => ['faellig_am']],
                ['id' => 'je_rechnung', 'block' => ProcessFormat::FOREACH, 'in' => '@offene', 'do' => [
                    ['id' => 'ueberwachen', 'block' => ProcessFormat::CALL, 'process' => self::PAYMENT_PROCESS, 'wait' => false],
                ]],
            ],
        ];
    }

    /**
     * Die Definition des Prozesses „Zahlungsaufschub“ (saft-process/1, Art process): eine Eingabe der startenden Person,
     * eine Freigabe durch die Rolle „Musikschule“ mit Frist, danach eine Mitteilung je nach Ergebnis.
     *
     * @return array<string, mixed>
     */
    public static function deferralProcess(): array
    {
        $number = '{{param(rechnung).rechnungsnummer}}';

        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'key' => self::DEFERRAL_PROCESS,
            'trigger' => ['on' => 'manual'],
            'params' => [
                ['name' => 'rechnung', 'type' => ProcessFormat::RECORD_PARAM, 'table' => 'musikschule_rechnungen', 'display' => ['rechnungsnummer'],
                    'label' => ['de' => 'Rechnung', 'en' => 'Invoice', 'fr' => 'Facture', 'it' => 'Fattura']],
            ],
            'effect' => [
                ['command' => 'record.search', 'table' => 'musikschule_rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'antrag', 'block' => ProcessFormat::HUMAN, 'kind' => 'input', 'to' => ['starter' => true], 'as' => 'antrag',
                    'title' => [
                        'de' => "Zahlungsaufschub für Rechnung {$number} begründen",
                        'en' => "Give reasons for deferring invoice {$number}",
                        'fr' => "Motiver le report de la facture {$number}",
                        'it' => "Motivare la dilazione della fattura {$number}",
                    ],
                    'fields' => [
                        ['name' => 'grund', 'type' => 'text', 'required' => true,
                            'label' => ['de' => 'Begründung', 'en' => 'Reason', 'fr' => 'Motif', 'it' => 'Motivo']],
                        ['name' => 'tage', 'type' => 'number', 'default' => '30', 'required' => true,
                            'label' => ['de' => 'Tage Aufschub', 'en' => 'Days of deferral', 'fr' => 'Jours de report', 'it' => 'Giorni di dilazione']],
                    ]],
                ['id' => 'freigabe', 'block' => ProcessFormat::HUMAN, 'kind' => 'approve', 'to' => ['role' => self::OFFICE_ROLE], 'as' => 'freigabe',
                    'timeout' => 'add_days(today(), 5)',
                    'title' => [
                        'de' => "Zahlungsaufschub für Rechnung {$number} um {{@antrag.tage}} Tage",
                        'en' => "Defer invoice {$number} by {{@antrag.tage}} days",
                        'fr' => "Reporter la facture {$number} de {{@antrag.tage}} jours",
                        'it' => "Dilazionare la fattura {$number} di {{@antrag.tage}} giorni",
                    ],
                    'text' => [
                        'de' => 'Begründung: {{@antrag.grund}}',
                        'en' => 'Reason: {{@antrag.grund}}',
                        'fr' => 'Motif : {{@antrag.grund}}',
                        'it' => 'Motivo: {{@antrag.grund}}',
                    ]],
                ['id' => 'ergebnis', 'block' => 'if', 'condition' => '@freigabe.approved', 'then' => [
                    ['id' => 'freigegeben', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true],
                        'title' => [
                            'de' => "Zahlungsaufschub für Rechnung {$number} freigegeben",
                            'en' => "Deferral of invoice {$number} approved",
                            'fr' => "Report de la facture {$number} approuvé",
                            'it' => "Dilazione della fattura {$number} approvata",
                        ]],
                ], 'else' => [
                    ['id' => 'abgelehnt', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true],
                        'title' => [
                            'de' => "Zahlungsaufschub für Rechnung {$number} abgelehnt",
                            'en' => "Deferral of invoice {$number} rejected",
                            'fr' => "Report de la facture {$number} refusé",
                            'it' => "Dilazione della fattura {$number} respinta",
                        ],
                        'text' => '{{@freigabe.comment}}'],
                ]],
            ],
        ];
    }

    /**
     * Die Definition des Prozesses „Zahlung überwachen“ (saft-process/1, Art process, für einen Datensatz): Wartepunkt
     * auf den Datensatz mit Frist; `offen` ist ein berechnetes Feld (Summe der Positionen minus Zahlungen).
     *
     * @return array<string, mixed>
     */
    public static function paymentProcess(): array
    {
        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'key' => self::PAYMENT_PROCESS,
            'trigger' => ['on' => ProcessFormat::ON_RECORD, 'table' => 'musikschule_rechnungen', 'events' => ['updated'], 'fields' => ['status'],
                'when' => "status = 'versendet' and offen > 0"],
            'effect' => [
                ['command' => 'record.search', 'table' => 'musikschule_rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'zahlung', 'block' => ProcessFormat::WAIT, 'when' => 'offen <= 0', 'timeout' => 'add_days(faellig_am, 10)', 'on_timeout' => [
                    ['id' => 'erinnern', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => self::OFFICE_ROLE],
                        'title' => [
                            'de' => 'Rechnung {{rechnungsnummer}} ist zehn Tage nach Fälligkeit noch offen',
                            'en' => 'Invoice {{rechnungsnummer}} is still open ten days after its due date',
                            'fr' => 'La facture {{rechnungsnummer}} est encore ouverte dix jours après l’échéance',
                            'it' => 'La fattura {{rechnungsnummer}} è ancora aperta dieci giorni dopo la scadenza',
                        ]],
                    ['id' => 'ende', 'block' => ProcessFormat::END],
                ]],
                ['id' => 'bezahlt', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => self::OFFICE_ROLE],
                    'title' => [
                        'de' => 'Rechnung {{rechnungsnummer}} ist bezahlt',
                        'en' => 'Invoice {{rechnungsnummer}} is paid',
                        'fr' => 'La facture {{rechnungsnummer}} est payée',
                        'it' => 'La fattura {{rechnungsnummer}} è pagata',
                    ]],
            ],
        ];
    }

    /**
     * Die Regel mit Knopf, die „Zahlung überwachen“ für gewählte Rechnungen startet (saft-process/1, Art rule).
     *
     * @return array<string, mixed>
     */
    public static function paymentRule(): array
    {
        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RULE,
            'key' => self::PAYMENT_RULE,
            'trigger' => ['on' => 'record', 'table' => 'musikschule_rechnungen', 'events' => ['manual'], 'when' => "status = 'versendet' and offen > 0"],
            'phase' => 'after',
            'effect' => [
                ['command' => ProcessFormat::START, 'process' => self::PAYMENT_PROCESS],
            ],
            'steps' => [
                ['id' => 'starten', 'block' => 'command', 'command' => ProcessFormat::START, 'process' => self::PAYMENT_PROCESS],
            ],
        ];
    }

    /**
     * Die Definition des Prozesses „Rechnung nachfassen“ (saft-process/1, Art process): ein Wartepunkt auf Zeit, danach
     * eine Bedingung auf den dann gelesenen Datensatz.
     *
     * @return array<string, mixed>
     */
    public static function followUpProcess(): array
    {
        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::PROCESS,
            'key' => self::FOLLOW_UP_PROCESS,
            'trigger' => ['on' => 'manual'],
            'params' => [
                ['name' => 'rechnung', 'type' => ProcessFormat::RECORD_PARAM, 'table' => 'musikschule_rechnungen', 'display' => ['rechnungsnummer'],
                    'label' => ['de' => 'Rechnung', 'en' => 'Invoice', 'fr' => 'Facture', 'it' => 'Fattura']],
                ['name' => 'tage', 'type' => 'number', 'default' => '10', 'required' => true,
                    'label' => ['de' => 'Tage nach Fälligkeit', 'en' => 'Days after due date', 'fr' => 'Jours après l’échéance', 'it' => 'Giorni dopo la scadenza']],
            ],
            'effect' => [
                ['command' => 'record.search', 'table' => 'musikschule_rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'warten', 'block' => ProcessFormat::WAIT, 'until' => 'add_days(param(rechnung).faellig_am, param(tage))'],
                ['id' => 'noch_offen', 'block' => 'if', 'condition' => 'param(rechnung).offen > 0', 'then' => [
                    ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['role' => self::OFFICE_ROLE],
                        'title' => [
                            'de' => 'Rechnung {{param(rechnung).rechnungsnummer}} ist noch offen',
                            'en' => 'Invoice {{param(rechnung).rechnungsnummer}} is still open',
                            'fr' => 'La facture {{param(rechnung).rechnungsnummer}} est encore ouverte',
                            'it' => 'La fattura {{param(rechnung).rechnungsnummer}} è ancora aperta',
                        ]],
                ]],
            ],
        ];
    }

    /**
     * Die Definition des Rechnungslaufs (saft-process/1): Benchmark für Mengen und Belege (B-137, PROCESSES.md §8.3).
     *
     * @return array<string, mixed>
     */
    public static function invoiceRun(): array
    {
        $open = "status = 'aktiv' and isblank(rechnung) and semester = param(semester)";

        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RUN,
            'key' => self::INVOICE_RUN,
            'trigger' => ['on' => 'manual'],
            'params' => [
                ['name' => 'semester', 'type' => ProcessFormat::RECORD_PARAM, 'table' => 'musikschule_semester', 'display' => ['bezeichnung'],
                    'label' => ['de' => 'Semester', 'en' => 'Semester', 'fr' => 'Semestre', 'it' => 'Semestre']],
                ['name' => 'datum', 'type' => 'date', 'default' => 'today()',
                    'label' => ['de' => 'Rechnungsdatum', 'en' => 'Invoice date', 'fr' => 'Date de facture', 'it' => 'Data della fattura']],
                ['name' => 'frist', 'type' => 'number', 'default' => '30',
                    'label' => ['de' => 'Zahlbar innert Tagen', 'en' => 'Payable within days', 'fr' => 'Payable sous jours', 'it' => 'Pagabile entro giorni']],
            ],
            'effect' => [
                ['command' => 'record.search', 'table' => 'musikschule_schueler'],
                ['command' => 'record.search', 'table' => 'musikschule_anmeldungen'],
                ['command' => 'record.create', 'table' => 'musikschule_rechnungen'],
                ['command' => 'record.create', 'table' => 'musikschule_rechnungspositionen'],
                ['command' => 'record.update', 'table' => 'musikschule_anmeldungen'],
                ['command' => 'document.generate', 'table' => 'musikschule_rechnungen'],
                ['command' => 'record.update', 'table' => 'musikschule_rechnungen'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'musikschule_schueler', 'as' => 'schueler', 'order' => ['nachname', 'vorname'],
                    'where' => 'exists(musikschule_anmeldungen, '.$open.')'],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@schueler', 'show' => ['vorname', 'nachname', 'rechnung_an']],
                ['id' => 'je_schueler', 'block' => 'foreach', 'in' => '@schueler', 'do' => [
                    ['id' => 'rechnung', 'block' => 'command', 'command' => 'record.create', 'table' => 'musikschule_rechnungen', 'as' => 'rechnung', 'values' => [
                        'datum' => 'param(datum)',
                        'faellig_am' => 'add_days(param(datum), param(frist))',
                        'status' => "'versendet'",
                        'semester' => 'param(semester)',
                        'schueler' => 'id',
                        'kontaktperson' => 'rechnung_an',
                    ]],
                    ['id' => 'positionen', 'block' => 'command', 'command' => ProcessFormat::CREATE_EACH, 'children' => 'musikschule_anmeldungen', 'where' => $open,
                        'table' => 'musikschule_rechnungspositionen', 'values' => [
                            'rechnung' => '@rechnung',
                            'art' => "'kurs'",
                            'menge' => '1',
                            'kurs' => 'kurs',
                            'rabatt_prozent' => 'rabatt_prozent',
                        ], 'then' => ['rechnung' => '@rechnung']],
                    ['id' => 'beleg', 'block' => 'command', 'command' => ProcessFormat::DOCUMENT, 'template' => 'Semesterrechnung', 'record' => '@rechnung',
                        'store' => true, 'collect' => 'pdf'],
                ]],
            ],
        ];
    }

    /**
     * Die Definition des Mahnlaufs (saft-process/1). Die dritte Mahnung wird vor dem Hochzählen erkannt, weil der Treffer
     * je Durchgang einmal gelesen wird.
     *
     * @return array<string, mixed>
     */
    public static function dunningRun(): array
    {
        return [
            'format' => ProcessFormat::FORMAT,
            'kind' => ProcessFormat::RUN,
            'key' => self::DUNNING_RUN,
            'trigger' => ['on' => 'manual'],
            'params' => [
                ['name' => 'stichtag', 'type' => 'date', 'default' => 'today()',
                    'label' => ['de' => 'Stichtag', 'en' => 'Reference date', 'fr' => 'Date de référence', 'it' => 'Data di riferimento']],
                ['name' => 'gebuehr', 'type' => 'number', 'default' => '10',
                    'label' => ['de' => 'Mahngebühr in CHF', 'en' => 'Reminder fee in CHF', 'fr' => 'Frais de rappel en CHF', 'it' => 'Spese di sollecito in CHF']],
            ],
            'effect' => [
                ['command' => 'record.search', 'table' => 'musikschule_rechnungen'],
                ['command' => 'record.update', 'table' => 'musikschule_rechnungen'],
                ['command' => 'notify'],
            ],
            'steps' => [
                ['id' => 'auswahl', 'block' => 'select', 'table' => 'musikschule_rechnungen', 'as' => 'rechnungen', 'order' => ['faellig_am'],
                    'where' => "status = 'versendet' and offen > 0 and (isblank(mahnstufe) or mahnstufe < 3)"
                        .' and faellig_am < add_days(param(stichtag), -30) and (isblank(gemahnt_am) or gemahnt_am < add_days(param(stichtag), -30))'],
                ['id' => 'vorschau', 'block' => 'preview', 'of' => '@rechnungen', 'show' => ['rechnungsnummer', 'faellig_am', 'offen', 'mahnstufe']],
                ['id' => 'je_rechnung', 'block' => 'foreach', 'in' => '@rechnungen', 'do' => [
                    ['id' => 'dritte_mahnung', 'block' => 'if', 'condition' => 'coalesce(mahnstufe, 0) = 2', 'then' => [
                        ['id' => 'melden', 'block' => 'command', 'command' => 'notify', 'to' => ['starter' => true],
                            'title' => [
                                'de' => 'Rechnung {{rechnungsnummer}}: dritte Mahnung',
                                'en' => 'Invoice {{rechnungsnummer}}: third reminder',
                                'fr' => 'Facture {{rechnungsnummer}} : troisième rappel',
                                'it' => 'Fattura {{rechnungsnummer}}: terzo sollecito',
                            ]],
                    ]],
                    ['id' => 'mahnen', 'block' => 'command', 'command' => 'record.update', 'values' => [
                        'mahnstufe' => 'coalesce(mahnstufe, 0) + 1',
                        'gemahnt_am' => 'param(stichtag)',
                        'mahngebuehr' => 'coalesce(mahngebuehr, 0) + param(gebuehr)',
                    ]],
                ]],
            ],
        ];
    }

    /** DEMO_USER_PASSWORD, wenn es den Passwortregeln genügt; sonst zufällig (Ansicht als Rolle und Person). */
    private function demoUserPassword(): string
    {
        $password = (string) config('saft.demo_user_password');

        if ($password !== '' && Validator::make(['password' => $password], ['password' => Password::defaults()])->fails()) {
            $this->command?->warn('DEMO_USER_PASSWORD genügt den Passwortregeln nicht – Demo-Benutzer erhalten ein zufälliges Passwort.');
            $password = '';
        }

        return $password === '' ? Str::password(20) : $password;
    }

    private function seedRecords(): void
    {
        $insert = fn (string $table, array $data): int => (int) DynamicRecord::forTableName('musikschule_'.$table)->create($data)->getKey();
        $this->seedHolidays();

        // Fächer, Kursarten, Semester, Räume
        $subjects = [];

        foreach (['Gitarre' => 'Akustische und klassische Gitarre', 'E-Gitarre' => 'Rock, Pop, Blues', 'Klavier' => 'Klassik und Pop', 'Gesang' => 'Stimmbildung und Repertoire',
            'Schlagzeug' => 'Drumset und Rhythmik', 'Violine' => null, 'Querflöte' => null, 'Musiktheorie' => 'Harmonielehre und Gehörbildung'] as $name => $text) {
            $subjects[$name] = $insert('faecher', ['bezeichnung' => $name, 'beschreibung' => $text]);
        }

        $kinds = [];

        foreach ([['Einzel 30', 'einzel', 30, '520.00'], ['Einzel 45', 'einzel', 45, '760.00'], ['Einzel 60', 'einzel', 60, '990.00'],
            ['Gruppenkurs', 'gruppe', 60, '380.00'], ['Workshop', 'workshop', 120, '120.00']] as [$name, $form, $minutes, $fee]) {
            $kinds[$name] = ['id' => $insert('kursarten', ['bezeichnung' => $name, 'form' => $form, 'dauer_minuten' => $minutes, 'tarif_semester' => $fee]), 'minutes' => $minutes];
        }

        $hs = $insert('semester', ['bezeichnung' => 'HS 2026', 'beginn' => '2026-08-17', 'ende' => '2027-01-29']);
        $fs = $insert('semester', ['bezeichnung' => 'FS 2027', 'beginn' => '2027-02-15', 'ende' => '2027-07-02']);

        $rooms = [];

        foreach ([['Saal', 40, 'Konzertflügel, Bühne, Beschallung'], ['Raum 1', 3, 'Flügel'], ['Raum 2', 4, 'Klavier, Notenständer'],
            ['Raum 3', 3, 'Drumset, schallgedämmt'], ['Bandraum', 8, 'Verstärker, Drumset, Gesangsanlage']] as [$name, $places, $equipment]) {
            $rooms[$name] = $insert('raeume', ['bezeichnung' => $name, 'plaetze' => $places, 'ausstattung' => $equipment]);
        }

        // Lehrpersonen mit Fächern
        $teachers = [];

        foreach ([
            ['Anna', 'Bucher', '105.00', 80, ['Gitarre', 'E-Gitarre']],
            ['Luca', 'Moretti', '110.00', 60, ['Klavier', 'Musiktheorie']],
            ['Sarah', 'Keller', '100.00', 50, ['Gesang']],
            ['Jonas', 'Frei', '95.00', 40, ['Schlagzeug']],
            ['Elena', 'Novak', '115.00', 50, ['Violine', 'Klavier']],
            ['Marc', 'Dubois', '100.00', 30, ['Querflöte', 'Musiktheorie']],
        ] as [$first, $last, $rate, $pensum, $teaches]) {
            $teachers[$last] = $insert('lehrpersonen', ['vorname' => $first, 'nachname' => $last, 'stundensatz' => $rate, 'pensum_prozent' => $pensum,
                'email' => strtolower($first.'.'.$last).'@musikschule.example', 'telefon' => '+41 44 555 '.(21 + count($teachers) * 7).' '.(30 + count($teachers) * 9)]);

            foreach ($teaches as $subject) {
                $insert('lehrfaecher', ['lehrperson' => $teachers[$last], 'fach' => $subjects[$subject]]);
            }
        }

        // Schülerinnen und Schüler; Minderjährige mit Kontaktpersonen (Geschwister teilen sie)
        $parents = [];

        foreach ([['Claudia', 'Meier'], ['Thomas', 'Meier'], ['Sandra', 'Huber'], ['Peter', 'Graf'], ['Nicole', 'Brunner'], ['Daniel', 'Weber'],
            ['Andrea', 'Schmid'], ['Marco', 'Rossi'], ['Fatma', 'Yilmaz'], ['Stefan', 'Baumann'], ['Ursula', 'Steiner'], ['Reto', 'Wyss']] as $i => [$first, $last]) {
            $parents[$i + 1] = $insert('kontaktpersonen', ['vorname' => $first, 'nachname' => $last, 'strasse' => ['Bahnhofstr.', 'Seeweg', 'Dorfstrasse', 'Hauptstr.'][$i % 4].' '.(3 + $i * 4),
                'plz' => (string) (8000 + $i * 13), 'ort' => ['Zürich', 'Winterthur', 'Uster', 'Dübendorf'][$i % 4], 'telefon' => '+41 79 555 '.(10 + $i).' '.(20 + $i),
                'email' => strtolower($first).'.'.strtolower($last).'@example.ch']);
        }

        // Vorname, Nachname, Geburtsdatum, Eintritt, Kontaktpersonen (erste = Rechnungsempfänger), Austritt
        $students = [];

        foreach ([
            ['Lena', 'Meier', '2014-03-12', '2022-08-15', [1, 2]], ['Noah', 'Meier', '2016-07-02', '2024-08-19', [1, 2]],
            ['Mia', 'Huber', '2013-11-23', '2021-08-16', [3]], ['Elias', 'Graf', '2012-05-30', '2020-08-17', [4]],
            ['Lara', 'Brunner', '2015-01-17', '2023-08-14', [5]], ['Ben', 'Weber', '2011-09-08', '2019-08-19', [6]],
            ['Sofia', 'Schmid', '2014-06-21', '2025-02-17', [7]], ['Luca', 'Rossi', '2010-12-04', '2020-02-17', [8]],
            ['Aylin', 'Yilmaz', '2013-04-15', '2024-02-19', [9]], ['Jan', 'Baumann', '2016-10-30', '2025-08-18', [10]],
            ['Emma', 'Steiner', '2012-08-11', '2022-02-14', [11]], ['Tim', 'Wyss', '2015-02-25', '2024-08-19', [12]],
            ['Nina', 'Wyss', '2017-06-09', '2026-08-17', [12]], ['Leo', 'Huber', '2016-03-03', '2025-08-18', [3]],
            ['Julia', 'Brunner', '2011-12-19', '2021-08-16', [5], '2026-01-31'],
        ] as $s) {
            [$first, $last, $born, $since, $contacts] = $s;
            $id = $insert('schueler', ['vorname' => $first, 'nachname' => $last, 'geburtsdatum' => $born, 'eintritt' => $since, 'austritt' => $s[5] ?? null,
                'ort' => ['Zürich', 'Winterthur', 'Uster', 'Dübendorf'][count($students) % 4]]);
            $students[$first.' '.$last] = ['id' => $id, 'payer' => ['kontaktperson' => $parents[$contacts[0]]]];

            foreach ($contacts as $n => $contact) {
                $insert('schuelerkontakte', ['schueler' => $id, 'kontaktperson' => $parents[$contact], 'beziehung' => $n === 0 ? 'mutter' : 'vater', 'rechnungsempfaenger' => $n === 0]);
            }
        }

        foreach ([['Sarah', 'Fischer', '2001-05-14'], ['Michael', 'Zimmermann', '1987-09-02'], ['Laura', 'Bianchi', '1995-12-20'], ['David', 'Kunz', '1978-03-08'],
            ['Petra', 'Lang', '1964-07-27'], ['Kevin', 'Müller', '2004-01-15'], ['Chiara', 'Ferrari', '1999-10-03'], ['Martin', 'Roth', '1972-04-22'],
            ['Isabel', 'Gerber', '1990-08-30'], ['Simon', 'Hofer', '1983-11-11'], ['Lea', 'Suter', '2006-02-09'], ['Andreas', 'Vogel', '1968-06-16'],
            ['Nadia', 'Ammann', '1993-03-25'], ['Patrick', 'Egli', '1980-12-01'], ['Eva', 'Marti', '1958-09-19']] as $i => [$first, $last, $born]) {
            $id = $insert('schueler', ['vorname' => $first, 'nachname' => $last, 'geburtsdatum' => $born, 'eintritt' => ['2023-08-14', '2024-02-19', '2025-08-18', '2026-08-17'][$i % 4],
                'strasse' => 'Musterweg '.(10 + $i), 'plz' => (string) (8400 + $i * 7), 'ort' => ['Winterthur', 'Zürich', 'Baden', 'Uster'][$i % 4],
                'email' => strtolower($first.'.'.$last).'@example.ch', 'telefon' => '+41 78 555 '.(30 + $i).' '.(40 + $i)]);
            $students[$first.' '.$last] = ['id' => $id, 'payer' => ['schueler' => $id]];
        }

        // Kurse im HS 2026: Bezeichnung, Fach, Kursart, Lehrperson, Raum, Wochentag, Uhrzeit, Teilnehmende (Rabatt in % für Geschwister)
        $courses = [];

        foreach ([
            ['Gitarre Lena', 'Gitarre', 'Einzel 45', 'Bucher', 'Raum 2', 'mo', '15:00', ['Lena Meier']],
            ['Gitarre Noah', 'Gitarre', 'Einzel 30', 'Bucher', 'Raum 2', 'mo', '15:45', [['Noah Meier', 10]]],
            ['Gitarre Erwachsene', 'Gitarre', 'Gruppenkurs', 'Bucher', 'Bandraum', 'mi', '19:00', ['Michael Zimmermann', 'David Kunz', 'Simon Hofer', 'Andreas Vogel', 'Patrick Egli']],
            ['E-Gitarre Elias', 'E-Gitarre', 'Einzel 45', 'Bucher', 'Bandraum', 'di', '16:30', ['Elias Graf']],
            ['E-Gitarre Kevin', 'E-Gitarre', 'Einzel 60', 'Bucher', 'Bandraum', 'do', '18:00', ['Kevin Müller']],
            ['Klavier Mia', 'Klavier', 'Einzel 45', 'Moretti', 'Raum 1', 'mo', '16:00', ['Mia Huber']],
            ['Klavier Leo', 'Klavier', 'Einzel 30', 'Moretti', 'Raum 1', 'mo', '16:45', [['Leo Huber', 10]]],
            ['Klavier Laura', 'Klavier', 'Einzel 60', 'Moretti', 'Raum 1', 'di', '19:00', ['Laura Bianchi']],
            ['Klavier Emma', 'Klavier', 'Einzel 45', 'Novak', 'Saal', 'do', '16:00', ['Emma Steiner']],
            ['Gesang Lara', 'Gesang', 'Einzel 45', 'Keller', 'Raum 2', 'di', '15:30', ['Lara Brunner']],
            ['Gesang Erwachsene', 'Gesang', 'Gruppenkurs', 'Keller', 'Saal', 'mo', '19:30', ['Sarah Fischer', 'Isabel Gerber', 'Nadia Ammann', 'Eva Marti', 'Chiara Ferrari', 'Petra Lang']],
            ['Gesang Chiara', 'Gesang', 'Einzel 60', 'Keller', 'Raum 2', 'mi', '17:00', ['Chiara Ferrari']],
            ['Schlagzeug Ben', 'Schlagzeug', 'Einzel 45', 'Frei', 'Raum 3', 'mi', '16:00', ['Ben Weber']],
            ['Schlagzeug Tim', 'Schlagzeug', 'Einzel 30', 'Frei', 'Raum 3', 'mi', '16:45', ['Tim Wyss']],
            ['Schlagzeug Martin', 'Schlagzeug', 'Einzel 45', 'Frei', 'Raum 3', 'do', '19:00', ['Martin Roth']],
            ['Violine Sofia', 'Violine', 'Einzel 45', 'Novak', 'Raum 1', 'fr', '15:00', ['Sofia Schmid']],
            ['Violine Aylin', 'Violine', 'Einzel 30', 'Novak', 'Raum 1', 'fr', '15:45', ['Aylin Yilmaz']],
            ['Querflöte Lea', 'Querflöte', 'Einzel 45', 'Dubois', 'Raum 2', 'do', '17:00', ['Lea Suter']],
            ['Musiktheorie', 'Musiktheorie', 'Gruppenkurs', 'Moretti', 'Saal', 'sa', '10:00', ['Luca Rossi', 'Emma Steiner', 'Elias Graf', 'Kevin Müller', 'Lea Suter', 'Mia Huber', 'Ben Weber', 'Laura Bianchi']],
            ['Kinderchor', 'Gesang', 'Gruppenkurs', 'Keller', 'Saal', 'mi', '14:00', ['Nina Wyss', 'Jan Baumann', 'Sofia Schmid', 'Lara Brunner', 'Tim Wyss', 'Noah Meier']],
        ] as [$name, $subject, $kind, $teacher, $room, $day, $time, $members]) {
            $max = $kind === 'Gruppenkurs' ? 8 : 1;
            $id = $insert('kurse', ['bezeichnung' => $name, 'fach' => $subjects[$subject], 'kursart' => $kinds[$kind]['id'], 'lehrperson' => $teachers[$teacher],
                'raum' => $rooms[$room], 'semester' => $hs, 'wochentag' => $day, 'uhrzeit' => $time, 'max_teilnehmer' => $max]);
            $courses[$name] = ['id' => $id, 'minutes' => $kinds[$kind]['minutes'], 'teacher' => $teachers[$teacher], 'members' => []];

            foreach ($members as $m) {
                [$student, $discount] = is_array($m) ? $m : [$m, null];
                $insert('anmeldungen', ['schueler' => $students[$student]['id'], 'kurs' => $id, 'datum' => '2026-06-15', 'status' => 'aktiv', 'rabatt_prozent' => $discount]);
                $courses[$name]['members'][] = [$student, $discount];
            }
        }

        // Warteliste und Abmeldung
        $insert('anmeldungen', ['schueler' => $students['Jan Baumann']['id'], 'kurs' => $courses['Klavier Mia']['id'], 'datum' => '2026-07-01', 'status' => 'warteliste']);
        $insert('anmeldungen', ['schueler' => $students['Julia Brunner']['id'], 'kurs' => $courses['Gesang Lara']['id'], 'datum' => '2026-06-10', 'status' => 'abgemeldet']);

        // Zehn Lektionen je Kurs ab Semesterbeginn, ohne Ferienwochen, mit Präsenzen (gleichmässig gestreut, ohne Zufall)
        $themes = ['Tonleitern', 'Neues Stück', 'Rhythmusübungen', 'Repertoire', 'Technik', 'Vorbereitung Vorspiel', 'Improvisation', 'Notenlesen', 'Wiederholung', 'Ensemblespiel'];
        $offset = ['mo' => 0, 'di' => 1, 'mi' => 2, 'do' => 3, 'fr' => 4, 'sa' => 5];
        $n = 0;

        foreach ($courses as $name => $course) {
            $day = DynamicRecord::forTableName('musikschule_kurse')->newQuery()->findOrFail($course['id'])->wochentag;

            for ($week = 0, $date = '2026-08-17'; $week < 10; $date = date('Y-m-d', strtotime($date.' +7 days'))) {
                $date = date('Y-m-d', strtotime('+'.$offset[$day].' days', (int) strtotime('monday this week', (int) strtotime($date))));

                if (self::inHolidays($date)) {
                    continue;
                }

                $lesson = $insert('lektionen', ['kurs' => $course['id'], 'lehrperson' => $course['teacher'], 'datum' => $date, 'dauer_minuten' => $course['minutes'], 'thema' => $themes[($week + $n) % 10]]);

                foreach ($course['members'] as $j => [$student]) {
                    $k = ($week * 7 + $j * 3 + $n) % 17;
                    $insert('praesenzen', ['lektion' => $lesson, 'schueler' => $students[$student]['id'], 'status' => $k === 0 ? 'unentschuldigt' : ($k < 3 ? 'entschuldigt' : 'anwesend')]);
                }

                $week++;
            }

            $n++;
        }

        // Instrumente und Mietverträge
        $instruments = [];

        foreach ([['I-001', 'Konzertgitarre 1/2', 'gut', '25.00'], ['I-002', 'Konzertgitarre 3/4', 'gut', '25.00'], ['I-003', 'Konzertgitarre 4/4', 'neu', '30.00'],
            ['I-004', 'Violine 1/2', 'gut', '35.00'], ['I-005', 'Violine 3/4', 'gebraucht', '35.00'], ['I-006', 'Querflöte', 'gut', '40.00'],
            ['I-007', 'Digitalpiano', 'neu', '45.00'], ['I-008', 'Übungs-Drumset', 'gebraucht', '40.00'], ['I-009', 'Konzertgitarre 1/2', 'reparatur', '25.00'],
            ['I-010', 'Violine 1/4', 'ausgemustert', null]] as [$no, $name, $state, $rent]) {
            $instruments[$no] = $insert('instrumente', ['inventarnummer' => $no, 'bezeichnung' => $name, 'zustand' => $state, 'mietpreis' => $rent]);
        }

        $rentals = [];

        foreach ([['M-2026-01', 'I-001', 'Noah Meier', '2024-08-19', null, '25.00', '200.00'], ['M-2026-02', 'I-004', 'Sofia Schmid', '2025-02-17', null, '35.00', '300.00'],
            ['M-2026-03', 'I-005', 'Aylin Yilmaz', '2024-02-19', null, '35.00', '300.00'], ['M-2026-04', 'I-006', 'Lea Suter', '2025-08-18', null, '40.00', '300.00'],
            ['M-2026-05', 'I-008', 'Tim Wyss', '2024-08-19', null, '40.00', '300.00'], ['M-2025-01', 'I-002', 'Julia Brunner', '2021-08-16', '2026-01-31', '25.00', '200.00']] as [$no, $instrument, $student, $from, $to, $rent, $deposit]) {
            $rentals[$student] = $insert('mietvertraege', ['vertragsnummer' => $no, 'instrument' => $instruments[$instrument], 'schueler' => $students[$student]['id'],
                'beginn' => $from, 'ende' => $to, 'mietpreis' => $rent, 'kaution' => $deposit, 'kaution_zurueck' => $to !== null]);
        }

        // Rechnungen HS 2026 je Rechnungsempfänger: Kurse (Preis aus dem Tarif des Kurses) und Miete (6 Monate)
        $bills = [];

        foreach ($courses as $name => $course) {
            foreach ($course['members'] as [$student, $discount]) {
                $payer = $students[$student]['payer'];
                $key = json_encode($payer);
                $bills[$key] ??= ['payer' => $payer, 'lines' => []];
                $bills[$key]['lines'][] = ['art' => 'kurs', 'text' => $name.' ('.$student.')', 'menge' => '1', 'kurs' => $course['id'], 'rabatt_prozent' => $discount];
            }
        }

        foreach ($rentals as $student => $rental) {
            if ($student === 'Julia Brunner') {
                continue;
            }

            $payer = $students[$student]['payer'];
            $bills[json_encode($payer)] ??= ['payer' => $payer, 'lines' => []];
            $bills[json_encode($payer)]['lines'][] = ['art' => 'miete', 'text' => 'Instrumentenmiete Aug.–Jan. ('.$student.')', 'menge' => '6', 'mietvertrag' => $rental,
                'einzelpreis' => (string) DynamicRecord::forTableName('musikschule_mietvertraege')->newQuery()->findOrFail($rental)->mietpreis];
        }

        $number = 0;

        foreach ($bills as $bill) {
            $number++;
            // Rechnungsnummer vergibt SAFT (Nummernkreis R-{YYYY}-{000} ab 1.5, ab 1.6 erst ausser im Entwurf) – in dieser Reihenfolge R-2026-001 …
            $id = $insert('rechnungen', ['datum' => '2026-09-01', 'faellig_am' => '2026-09-30',
                'status' => $number === 7 ? 'storniert' : 'versendet', 'semester' => $hs, ...$bill['payer']]);

            foreach ($bill['lines'] as $line) {
                $insert('rechnungspositionen', ['rechnung' => $id, ...$line]);
            }

            if ($number === 7) {
                continue;
            }

            // Zahlungen: meist vollständig, einige in Raten, ein paar noch offen.
            $total = (float) DynamicRecord::forTableName('musikschule_rechnungen')->newQuery()->findOrFail($id)->summe;

            if ($number % 6 === 0) {
                continue;
            }

            if ($number % 5 === 0) {
                $insert('zahlungen', ['rechnung' => $id, 'datum' => '2026-09-28', 'betrag' => number_format(round($total / 2, 2), 2, '.', ''), 'zahlungsart' => 'ueberweisung', 'bemerkung' => 'Rate 1/2']);

                continue;
            }

            $insert('zahlungen', ['rechnung' => $id, 'datum' => date('Y-m-d', strtotime('2026-09-05 +'.($number * 2).' days')), 'betrag' => number_format($total, 2, '.', ''),
                'zahlungsart' => ['ueberweisung', 'twint', 'karte', 'ueberweisung'][$number % 4]]);
        }

        // Konzerte und Vorspiele
        foreach ([
            ['Herbstvorspiel', 'vorspiel', '2026-11-14 16:00', 'Saal', [['Lena Meier', 'Romanze', 'Anonym', 'Gitarre'], ['Mia Huber', 'Für Elise', 'L. v. Beethoven', 'Klavier'], ['Sofia Schmid', 'Menuett', 'J. S. Bach', 'Violine'], ['Tim Wyss', 'Rock Groove', null, 'Schlagzeug']]],
            ['Weihnachtskonzert', 'konzert', '2026-12-13 17:00', 'Reformierte Kirche', [['Kinderchor', 'Stille Nacht', 'F. X. Gruber', 'Gesang'], ['Emma Steiner', 'Nocturne op. 9 Nr. 2', 'F. Chopin', 'Klavier'], ['Lea Suter', 'Syrinx', 'C. Debussy', 'Querflöte']]],
            ['Frühlingskonzert', 'konzert', '2027-05-08 18:00', 'Saal', []],
        ] as [$title, $kind, $date, $place, $acts]) {
            $event = $insert('veranstaltungen', ['titel' => $title, 'art' => $kind, 'datum' => $date.':00', 'ort' => $place]);

            foreach ($acts as $i => [$who, $piece, $composer, $instrument]) {
                $insert('auftritte', ['veranstaltung' => $event, 'schueler' => $students[$who]['id'] ?? $students['Nina Wyss']['id'], 'stueck' => $piece, 'komponist' => $composer,
                    'instrument' => $instrument, 'reihenfolge' => $i + 1]);
            }
        }

        // Ein begonnenes zweites Semester: zwei Kurse mit ersten Anmeldungen.
        $janCourse = $insert('kurse', ['bezeichnung' => 'Klavier Jan', 'fach' => $subjects['Klavier'], 'kursart' => $kinds['Einzel 30']['id'], 'lehrperson' => $teachers['Moretti'],
            'raum' => $rooms['Raum 1'], 'semester' => $fs, 'wochentag' => 'mo', 'uhrzeit' => '17:30', 'max_teilnehmer' => 1]);
        $insert('anmeldungen', ['schueler' => $students['Jan Baumann']['id'], 'datum' => '2026-12-01', 'status' => 'aktiv', 'kurs' => $janCourse]);

        // Rechnung fürs zweite Semester als Entwurf (1.6): ohne Nummer, nicht offen – die Nummer kommt mit „Versendet“.
        $draft = $insert('rechnungen', ['datum' => '2026-12-01', 'faellig_am' => '2027-02-28', 'status' => 'entwurf', 'semester' => $fs, ...$students['Jan Baumann']['payer']]);
        $insert('rechnungspositionen', ['rechnung' => $draft, 'art' => 'kurs', 'text' => 'Klavier Jan (Jan Baumann)', 'menge' => '1', 'kurs' => $janCourse]);
        $insert('kurse', ['bezeichnung' => 'Workshop Songwriting', 'fach' => $subjects['Gesang'], 'kursart' => $kinds['Workshop']['id'], 'lehrperson' => $teachers['Keller'],
            'raum' => $rooms['Bandraum'], 'semester' => $fs, 'wochentag' => 'sa', 'uhrzeit' => '13:00', 'max_teilnehmer' => 8]);
    }

    private static function inHolidays(string $date): bool
    {
        foreach (self::HOLIDAYS as [, $from, $to]) {
            if ($date >= $from && $date <= $to) {
                return true;
            }
        }

        return false;
    }

    /** Für Tests und Prüfungen: die App, falls installiert. */
    public static function installedApp(): ?App
    {
        return CustomTable::query()->where('name', 'musikschule_faecher')->first()?->app;
    }
}
