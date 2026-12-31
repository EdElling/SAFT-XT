<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Apps\PermissionScopes;
use PHPUnit\Framework\TestCase;

/**
 * Architekturregeln, die die Maschine prüft (Fundament 2, F0; Architektur-Review 4.5 und 4.8).
 *
 * 1. Raw-SQL nur in den Dialektklassen (DDL, Auswertungen), im Dumper und an begründeten Ausnahmen.
 * 2. Ob eine Person Super-Admin ist, entscheidet allein User::isSuperAdmin(); kein hasRole() oder
 *    Rollenvergleich am Namen anderswo – jede solche Stelle wäre eine Lücke in „Ansicht als Rolle“.
 * 3. Datensätze des Table-Designers schreibt nur der RecordWriter (App\DynamicData\Write): Transaktion, Phasen,
 *    Ereignisse. DynamicRecord::save()/delete() leiten zwar dorthin, doch App-Code ruft den Writer ausdrücklich, damit
 *    Optionen (Herkunft, Protokoll, Ereignisse, Version) sichtbar sind. Geprüft wird heuristisch: Aufrufketten auf
 *    DynamicRecord::forTable…() und Schreibmethoden auf Variablen, die Datensätze halten, in Dateien, die DynamicRecord
 *    verwenden.
 * 4. Jede Stelle, die Datensätze über DynamicRecord::forTable()/forTableName()/forMorphType() liest, steht in tests/Fixtures/read-sites.json
 *    mit Begründung und Einordnung („person“: im Namen der Person, „system“: SAFTs eigene Regeln, „none“: keine Abfrage).
 *    Das ist die Inventur für den Zeilenrechte-Scope (ROW_ACCESS.md §7): eine vergessene Stelle wäre ein Datenleck.
 *    Eine Datei kann mehrere Einordnungen haben („sites“, je mit Anzahl). „system“ ⇔ withoutRowAccess(): Die Zahl der
 *    Aufrufe von withoutRowAccess() in einer Datei ist genau die Summe ihrer „system“-Stellen (B-020 Z2b, Nr. 37);
 *    eine Datei nur mit „person“/„none“ ruft es nie auf, und jede Datei mit dem Aufruf steht in der Inventur.
 * 5. Rohes Schreiben in den Namensraum app_data (Query Builder auf einer mit qualify() benannten Tabelle: insert,
 *    update, delete …) nur im Schreibweg, in den Dialekten, den Seedern und an begründeten Ausnahmen. Die wichtigste
 *    ist die Wiederherstellung einer App (ARCHITECTURE Nr. 34): Abgleich am RecordWriter vorbei, ohne Phasen.
 *    Geprüft wird heuristisch: Zeilen mit Schreibmethoden in Dateien, die Tabellen über qualify() ansprechen.
 * 6. Kein Objekt wird über seine Bezeichnung in einer festen Sprache gefunden (`label->de`, Nr. 36, I18N.md 6.1):
 *    Systemmenüs über `menus.system_key` (SystemMenus), Gruppen ohne Kennung über Menu::matchesLabel(). Die Suche der
 *    Menüverwaltung über alle aktiven Sprachen (`label->{$locale}`) ist erlaubt. Alte Migrationen bleiben (Nr. 16).
 * 7. Kein withoutGlobalScopes() ohne Argument und kein newQueryWithoutScopes() (Nr. 37, ROW_ACCESS.md §7): Beide
 *    entfernen auch den Zeilenrechte-Scope. Erlaubt sind withoutGlobalScope(SoftDeletingScope::class), withTrashed()
 *    und withoutRowAccess(); den Scope über seinen Klassennamen entfernt nur der lokale Scope am Model.
 * 8. Lesestellen mit dem Query Builder auf app_data bzw. angebundenen Verbindungen ((connection()|$connection)->table(
 *    in Dateien, die Tabellen über qualify()/qualified() oder die ConnectionRegistry ansprechen) stehen im Teil
 *    „query_builder“ von read-sites.json (B-020 Z2c, Nr. 37). „person“ ⇔ RowFilter::apply(): Eine Datei mit
 *    person-Stellen ruft es auf, eine nur mit „system“/„none“ nie, und jede Datei mit dem Aufruf steht dort als person.
 *
 * 9. App-Rechte (PermissionScopes::APP, B-187 A1, Nr. 60) werden nie mit can()/cannot()/hasPermissionTo()/Gate::…/@can
 *    allein geprüft, sondern über AppPermissions gegen die App des Objekts – sonst gälte eine Rolle der App X in allen
 *    Apps. Erkannt wird ein Rechtname als Literal (auch mit Platzhalter, z. B. "tasks.{$x}"). Die Ausnahmen sind Stellen
 *    späterer Etappen (Seite „Apps“: A4; Rollen seit A2 ohne Ausnahme) und schrumpfen nur.
 *
 * 10. Den Akteur „deklarierte Wirkung“ (CommandContext::forDeclaredEffect(), Nr. 49) erzeugt nur der ProcessRunner aus
 *     einer freigegebenen Version, den einer Regel nachher (CommandContext::forRule(), Nr. 79) nur RuleActions. Jede
 *     andere Stelle könnte Befehle mit Rechten handeln lassen, die niemand freigegeben hat; der Assistent im Modus
 *     Daten erreicht ihn so nie (Nr. 51).
 *
 * 11. In die Glocke schreibt nur App\Support\Bell (Nr. 64): sofort, ohne Queue-Worker, und mit Links auf die eigene
 *     Adresse als Pfad. Ein direktes notifyNow()/toDatabase()/sendToDatabase() speicherte die Adresse aus APP_URL,
 *     die in Hintergrundarbeit falsch sein oder später nicht mehr stimmen kann (B-221). Plugins nutzen Saft::notify().
 *
 * 12. Rechte und Rollen ändern nur die Methoden von spatie (givePermissionTo, revokePermissionTo, syncPermissions,
 *     assignRole, removeRole, syncRoles), nie die Relationen roles()/permissions() direkt (B-225, Nr. 83): Nur so
 *     melden sich entzogene Rechte und Rollen, und die Freigaben von Läufen und Regeln werden sofort geprüft. Die
 *     Ausnahmen speichern im Rollenformular; EditRole meldet die Rolle danach selbst (ApprovalWatch).
 *
 * Eine neue Ausnahme braucht einen Grund in der Liste unten; der Zähler je Datei verhindert, dass
 * eine erlaubte Datei unbemerkt weitere Stellen bekommt.
 */
class ArchitectureTest extends TestCase
{
    private const string ROOT = __DIR__.'/../../';

    /** Verzeichnisse, in denen Raw-SQL zu Hause ist: Dialekte je Datenbank und der Dumper. */
    private const array RAW_SQL_HOMES = ['app/DynamicData/Ddl/', 'app/Reports/Dialects/', 'app/Database/'];

    /** @var array<string, array{0: int, 1: string}> Datei => [höchstens so viele Stellen, Grund] */
    private const array RAW_SQL_EXCEPTIONS = [
        'app/Reports/ReportQuery.php' => [4, 'Ausdruck kommt aus dem Abfrage-Dialekt bzw. der geprüften ReportExpression; nur der Alias wird über die Grammar angehängt, der Filter auf eine berechnete Spalte (B-184) vergleicht mit gebundenem Wert'],
        'app/Services/DynamicSchemaService.php' => [1, 'havingRaw(count(*) > 1): Standard-SQL, der Query Builder kennt kein having auf Aggregaten ohne Raw'],
        'app/Navigation/MenuNavigationBuilder.php' => [1, 'count(*) und max(updated_at) als ein Fingerabdruck in einer Abfrage; Standard-SQL'],
        'app/DynamicData/Eloquent/OptionalSoftDeletingScope.php' => [1, 'whereRaw(1 = 0): leere Menge, Standard-SQL'],
        'database/seeders/ExternalResearchDatabase.php' => [3, 'Testdatenbank für den Table-Connector: Schema und Tabellen je Dialekt'],
        'database/seeders/MySqlResearchDatabase.php' => [2, 'Testdatenbank für den Table-Connector (MySQL/MariaDB)'],
        'database/seeders/SqlServerResearchDatabase.php' => [6, 'Testdatenbank für den Table-Connector (SQL Server)'],
    ];

    private const string RAW_SQL_PATTERN = '/DB::(raw|statement|unprepared|select|selectOne|scalar|insert|update|delete|affectingStatement)\(|->(raw|statement|unprepared|affectingStatement|selectRaw|whereRaw|orWhereRaw|havingRaw|orHavingRaw|orderByRaw|groupByRaw|fromRaw|whereIntegerInRaw)\(/';

    /** Erkennung einer Person als Super-Admin über Rollennamen. */
    private const string SUPER_ADMIN_PATTERN = '/hasRole\(|hasAnyRole\(|hasAllRoles\(|hasExactRoles\(|roles\(\)->where\(|::role\(\s*User::ROLE_SUPER_ADMIN|[\'"]super-admin[\'"]/';

    /** Speichern einer Meldung in der Glocke an Bell vorbei (Nr. 64); Kommentare ohne Pfeil zählen nicht. */
    private const string BELL_PATTERN = '/->(?:notifyNow|toDatabase|sendToDatabase)\(/';

    private const string DECLARED_EFFECT_PATTERN = '/CommandContext::(?:forDeclaredEffect|forRule)\(/';

    /** @var array<string, array{0: int, 1: string}> */
    private const array DECLARED_EFFECT_EXCEPTIONS = [
        'app/Processes/ProcessRunner.php' => [1, 'Schritt einer Instanz mit der Wirkung ihrer freigegebenen Version (Nr. 49)'],
        'app/Processes/Rules/RuleActions.php' => [1, 'Befehl einer Regel nachher mit der Wirkung ihrer freigegebenen Version bzw. im Probelauf der geprüften Fassung (Nr. 79)'],
    ];

    /** @var array<string, array{0: int, 1: string}> */
    private const array SUPER_ADMIN_EXCEPTIONS = [
        'app/Models/User.php' => [2, 'Konstante ROLE_SUPER_ADMIN und isSuperAdmin() selbst'],
        'app/Auth/RoleSimulation.php' => [1, 'canSimulate() muss die echten Rollen in der Datenbank lesen, während die geladenen Rollen simuliert sind'],
    ];

    private const string RECORD_WRITE_PATTERN = '/DynamicRecord::forTable(?:Name)?\([^)]*\)(?:->fill\([^)]*\)|->forceFill\([^)]*\))*->(create|save|update|delete|forceDelete|restore)\(|\$(record|records|copy|parent|child|row|current|existing|model|entry)->(save|saveQuietly|update|updateQuietly|delete|deleteQuietly|forceDelete|restore)\(/';

    /** Seeder: feste Demo-Daten, Struktur (DDL) und Daten gemischt; das Model leitet ohnehin an den Writer weiter. */
    private const array RECORD_WRITE_HOMES = ['app/DynamicData/Write/', 'database/seeders/'];

    /** @var array<string, array{0: int, 1: string}> */
    private const array RECORD_WRITE_EXCEPTIONS = [];

    private const string RAW_WRITE_PATTERN = '/->(insert|insertGetId|insertOrIgnore|upsert|update|updateOrInsert|delete|truncate)\(/';

    /** Schreibweg (RecordWriter, persist), Dialekte und Seeder. */
    private const array RAW_WRITE_HOMES = ['app/DynamicData/Write/', 'app/DynamicData/Ddl/', 'database/seeders/'];

    /** @var array<string, array{0: int, 1: string}> */
    private const array RAW_WRITE_EXCEPTIONS = [
        'app/Apps/Backup/AppDataReconciler.php' => [8, 'Wiederherstellen einer App ohne Phasen (ARCHITECTURE Nr. 34), unter der Sperre „restore“'],
        'app/Apps/AppRemover.php' => [11, 'App entfernen: Tabellen und Systemzeilen der App werden abgebaut (auch Gruppen samt Startrecht, B-273 W4), keine fachliche Änderung'],
        'app/DynamicData/Import/DataImporter.php' => [2, 'Import in neu angelegte Tabellen (App-Designer, Datei-Import) vor jeder fachlichen Nutzung'],
        'app/DynamicData/Numbering/NumberConversion.php' => [1, 'Typwechsel zu Nummernkreis im Lock des DynamicSchemaService: Ganzzahlen umformatieren'],
        'app/DynamicData/Numbering/NumberSequences.php' => [3, 'Zählertabelle der Nummernkreise neben den Daten (Nr. 26), keine Designer-Tabelle'],
        'app/ExternalData/Snapshots/SnapshotService.php' => [11, 'Datenstände ds_* angebundener Tabellen, keine Designer-Tabellen'],
        'app/Models/DynamicRecord.php' => [2, 'Model selbst: leitet an den RecordWriter'],
        'app/Services/DynamicSchemaService.php' => [5, 'Strukturänderungen (Werte beim Typwechsel umsetzen) im Lock des DynamicSchemaService'],
    ];

    /** Pivot-Schreiben an spatie vorbei (Regel 12). */
    private const string PIVOT_PATTERN = '/(?:roles|permissions)\(\)\s*->\s*(?:attach|detach|sync|syncWithoutDetaching|toggle|updateExistingPivot)\(/';

    /** @var array<string, array{0: int, 1: string}> */
    private const array PIVOT_EXCEPTIONS = [
        'app/Filament/Forms/Components/DataPermissionMatrix.php' => [2, 'Datenrechte im Rollenformular; EditRole meldet die Rolle nach dem Speichern (ApprovalWatch)'],
        'app/Filament/Resources/Roles/Schemas/RoleForm.php' => [1, 'Rechte anderer Apps im Rollenformular entfernen; EditRole meldet die Rolle nach dem Speichern'],
    ];

    /** Bezeichnung in einer festen Sprache als Suchpfad, z. B. 'label->de'. */
    private const string FIXED_LANGUAGE_PATTERN = '/[\'"]label->[a-z]{2}[\'"]/';

    private const array FIXED_LANGUAGE_HOMES = ['database/migrations/'];

    private const string READ_SITE_PATTERN = '/(?:DynamicRecord|self|static)::for(?:Table(?:Name)?|MorphType)\(/';

    /** Das Model selbst (forTableName, Morph) und die Demo-Seeder, die ihre Daten mit festen Tabellen anlegen. */
    private const array READ_SITE_HOMES = ['app/Models/DynamicRecord.php', 'database/seeders/'];

    private const string READ_SITES = __DIR__.'/../Fixtures/read-sites.json';

    private const string WITHOUT_ROW_ACCESS_PATTERN = '/->withoutRowAccess\(/';

    private const string QUERY_BUILDER_READ_PATTERN = '/(?:connection\(\)|\$connection)->table\(/';

    /** Dialekte (DDL) und Seeder; die Unterabfragen der Einschränkung selbst baut der RowFilterCompiler mit from(). */
    private const array QUERY_BUILDER_READ_HOMES = ['app/DynamicData/Ddl/', 'app/DynamicData/RowAccess/', 'database/seeders/'];

    private const string ROW_FILTER_PATTERN = '/RowFilter::apply\(/';

    private const string ALL_SCOPES_PATTERN = '/->withoutGlobalScopes\(\s*\)|newQueryWithoutScopes\(|withoutGlobalScope\(\s*RowAccessScope::class/';

    /** Aufrufe, die ein Recht ohne App prüfen. */
    private const string PLAIN_CHECK = '(?:->can|->cannot|->canAny|hasPermissionTo|checkPermissionTo|hasAnyPermission|hasAllPermissions|Gate::(?:allows|denies|check|any|none|authorize|inspect)|@can|@cannot)\\(\\s*\\[?\\s*[\'"]';

    private const array APP_PERMISSION_HOMES = ['app/Apps/AppPermissions.php'];

    /** @var array<string, array{0: int, 1: string}> */
    private const array APP_PERMISSION_EXCEPTIONS = [
        'app/Filament/Pages/DocumentationPage.php' => [1, 'Handbuch-Vorschau der App: kommt mit A4 (Seite „Apps“ je App)'],
        'app/Filament/Pages/AppDataModelPage.php' => [1, 'Datenmodell je App: kommt mit A4'],
        'app/Filament/Resources/Apps/Actions/UpdateAppAction.php' => [2, 'Aktualisieren: kommt mit A4'],
        'app/Filament/Resources/Apps/Actions/ExportAppAction.php' => [1, 'Exportieren: kommt mit A4'],
        'app/Filament/Resources/Apps/Actions/AppManualAction.php' => [1, 'Handbuch hochladen: kommt mit A4'],
        'app/Filament/Resources/Apps/Pages/AppBackupsPage.php' => [1, 'Sicherungen: kommt mit A4'],
    ];

    /** Das Model: Versionsprüfung des Writers (Z2b-e) und der lokale Scope withoutRowAccess() selbst. */
    private const array ALL_SCOPES_HOMES = ['app/Models/DynamicRecord.php'];

    public function test_raw_sql_only_in_dialects_and_listed_exceptions(): void
    {
        $this->assertRule(self::RAW_SQL_PATTERN, self::RAW_SQL_HOMES, self::RAW_SQL_EXCEPTIONS,
            'Raw-SQL ausserhalb der Dialekte (CLAUDE.md: Datenbank-Portabilität). Query Builder nutzen oder Dialektklasse erweitern');
    }

    public function test_super_admin_is_only_detected_by_user_is_super_admin(): void
    {
        $this->assertRule(self::SUPER_ADMIN_PATTERN, [], self::SUPER_ADMIN_EXCEPTIONS,
            'Super-Admin-Erkennung über den Rollennamen: User::isSuperAdmin() bzw. User::superAdmins() nutzen');
    }

    public function test_only_the_process_runner_acts_with_a_declared_effect(): void
    {
        $this->assertRule(self::DECLARED_EFFECT_PATTERN, [], self::DECLARED_EFFECT_EXCEPTIONS,
            'Akteur „deklarierte Wirkung“ ausserhalb des ProcessRunner (Nr. 49, 51): Befehle im Namen der Person ausführen (CommandContext::person())');
    }

    public function test_notifications_reach_the_bell_only_through_bell(): void
    {
        $this->assertRule(self::BELL_PATTERN, ['app/Support/Bell.php'], [],
            'Meldung an Bell vorbei gespeichert (Nr. 64): Bell::send() bzw. in Plugins Saft::notify() nutzen, damit eigene Links als Pfad gespeichert werden');
    }

    public function test_the_assistant_never_bypasses_permissions(): void
    {
        $this->assertRule('/->(?:withoutAuthorization|withoutRowAccess)\(/', [], [],
            'Der Assistent handelt als die Person (Nr. 56): unter app/Ai weder withoutAuthorization() noch withoutRowAccess()',
            static fn (string $file, string $source): bool => str_starts_with($file, 'app/Ai/'));
    }

    public function test_records_are_only_written_through_the_record_writer(): void
    {
        $this->assertRule(self::RECORD_WRITE_PATTERN, self::RECORD_WRITE_HOMES, self::RECORD_WRITE_EXCEPTIONS,
            'Datensatz direkt geschrieben: RecordWriter (create/update/save/delete/restore/batch) mit WriteOptions nutzen',
            static fn (string $file, string $source): bool => str_contains($source, 'DynamicRecord'));
    }

    public function test_raw_writes_into_app_data_only_in_the_write_path_and_listed_exceptions(): void
    {
        $this->assertRule(self::RAW_WRITE_PATTERN, self::RAW_WRITE_HOMES, self::RAW_WRITE_EXCEPTIONS,
            'Rohes Schreiben in app_data ausserhalb des Schreibwegs: RecordWriter nutzen oder Ausnahme mit Grund eintragen (Nr. 34)',
            static fn (string $file, string $source): bool => str_contains($source, '->qualify('));
    }

    public function test_no_lookup_by_label_in_a_fixed_language(): void
    {
        $this->assertRule(self::FIXED_LANGUAGE_PATTERN, self::FIXED_LANGUAGE_HOMES, [],
            'Suche über die Bezeichnung in einer festen Sprache (Nr. 36): Systemmenüs über system_key (SystemMenus), andere Gruppen über Menu::matchesLabel()');
    }

    public function test_app_permissions_are_only_checked_through_app_permissions(): void
    {
        $names = array_map(static fn (string $entry): string => preg_quote($entry, '/').(str_ends_with($entry, '.') ? '' : '(?![a-z_])'), PermissionScopes::APP);
        $pattern = '/'.self::PLAIN_CHECK.'(?:'.implode('|', $names).')/';

        $this->assertRule($pattern, self::APP_PERMISSION_HOMES, self::APP_PERMISSION_EXCEPTIONS,
            'App-Recht mit can() allein geprüft (Nr. 60): AppPermissions::can()/anywhere()/scope() bzw. die Policy mit Datensatz nutzen');
        $this->assertSame([], $this->bladeHits($pattern), 'App-Recht mit @can in einer Ansicht (Nr. 60): Policy mit Datensatz nutzen');
    }

    public function test_roles_and_permissions_change_only_through_spatie(): void
    {
        $this->assertRule(self::PIVOT_PATTERN, [], self::PIVOT_EXCEPTIONS,
            'Rechte bzw. Rollen an spatie vorbei geschrieben (Nr. 83): revokePermissionTo()/removeRole() usw. nutzen, sonst prüft niemand die Freigaben');
    }

    public function test_views_confirm_in_the_saft_dialog(): void
    {
        $this->assertSame([], $this->bladeHits('/wire:confirm/', withPlugins: true),
            'Nachfrage im Fenster des Browsers (Nr. 68): Filament-Aktion mit requiresConfirmation() nutzen');
    }

    /** Rückfragen sind Ja/Nein-Fragen, die Knöpfe setzt der AppServiceProvider (Nr. 68, B-266). */
    public function test_confirmations_are_yes_no_questions(): void
    {
        // Mit angebundenen Tabellen eine Auswahl mit Eingabe: Der Knopf nennt dort die Tat.
        $withInput = ['app/Filament/Resources/DatabaseConnections/Actions/DeleteDatabaseConnectionAction.php'];
        $violations = [];
        $questions = 0;

        foreach (array_diff($this->phpFiles(), $withInput) as $file) {
            foreach (preg_split('/(?=\b\w*Action::make\()/', (string) file_get_contents(self::ROOT.$file)) ?: [] as $action) {
                $asks = str_contains($action, '->requiresConfirmation(');

                if (! $asks && preg_match('/^(?:Delete|ForceDelete|Restore|Detach|Dissociate)(?:Bulk)?Action::make/', $action) !== 1) {
                    continue;
                }

                $name = $file.': '.strtok($action, "\n");

                if (preg_match('/->modal(?:Submit|Cancel)ActionLabel\(/', $action) === 1) {
                    $violations[] = "{$name}: eigener Knopftext";
                }

                if (preg_match('/->modalHeading\((.*)$/m', $action, $heading) !== 1) {
                    // Die Klassen von Filament bringen ihre Frage mit (lang/vendor/filament-actions).
                    $violations = [...$violations, ...($asks ? ["{$name}: ohne Frage (modalHeading)"] : [])];

                    continue;
                }

                preg_match_all("/'((?:[a-z_]+\.)+[a-z_]+)'/", $heading[1], $keys);

                foreach ($keys[1] as $key) {
                    [$group, $item] = explode('.', $key, 2);

                    foreach (['de', 'en', 'fr', 'it'] as $locale) {
                        $text = data_get(require self::ROOT."lang/{$locale}/{$group}.php", $item);
                        $questions++;

                        if (! is_string($text) || ! str_ends_with($text, '?')) {
                            $violations[] = "{$name}: {$key} ({$locale}) ist keine Frage";
                        }
                    }
                }
            }
        }

        $this->assertSame([], $violations, 'Rückfrage ohne Ja/Nein-Frage (Nr. 68)');
        $this->assertGreaterThan(100, $questions, 'Die Prüfung findet die Überschriften nicht mehr');
    }

    public function test_every_read_site_is_listed_with_a_reason(): void
    {
        $exceptions = [];

        foreach ($this->readSites() as $file => $classifications) {
            $exceptions[$file] = [array_sum(array_column($classifications, 'count')), 'siehe read-sites.json'];
        }

        // Dateien, die nur über withoutRowAccess() lesen (ohne forTable), zählen beim Abgleich unten.
        $withoutForTable = array_filter($exceptions, fn (string $file): bool => $this->hits($file, self::READ_SITE_PATTERN) === [], ARRAY_FILTER_USE_KEY);

        $this->assertRule(self::READ_SITE_PATTERN, self::READ_SITE_HOMES, array_diff_key($exceptions, $withoutForTable),
            'Lesestelle ohne Eintrag in tests/Fixtures/read-sites.json (Fundament 2, F5): mit Begründung und scope eintragen');

        foreach (array_keys($withoutForTable) as $file) {
            $this->assertNotSame([], $this->hits($file, self::WITHOUT_ROW_ACCESS_PATTERN), "{$file}: Eintrag ohne Lesestelle – aus read-sites.json streichen");
        }
    }

    public function test_system_read_sites_and_only_those_skip_row_access(): void
    {
        $sites = $this->readSites();
        $violations = [];

        foreach ($this->phpFiles() as $file) {
            $calls = count($this->hits($file, self::WITHOUT_ROW_ACCESS_PATTERN));
            $system = array_sum(array_map(
                static fn (array $site): int => $site['scope'] === 'system' ? $site['count'] : 0,
                $sites[$file] ?? [],
            ));

            if ($calls !== $system) {
                $violations[] = "{$file}: {$calls} × withoutRowAccess(), {$system} Stellen mit scope system";
            }
        }

        $this->assertSame([], $violations,
            "„system“ ⇔ withoutRowAccess() (Nr. 37): eine Lesestelle für SAFTs eigene Regeln ruft withoutRowAccess() auf und steht mit scope system in tests/Fixtures/read-sites.json, eine im Namen der Person nie:\n- ".implode("\n- ", $violations));
    }

    public function test_row_access_is_not_removed_with_all_global_scopes(): void
    {
        $this->assertRule(self::ALL_SCOPES_PATTERN, self::ALL_SCOPES_HOMES, [],
            'withoutGlobalScopes() ohne Argument bzw. newQueryWithoutScopes() entfernt auch die Zeilenrechte (Nr. 37): withTrashed(), withoutGlobalScope(SoftDeletingScope::class) oder an einer system-Stelle withoutRowAccess() nutzen');
    }

    public function test_query_builder_read_sites_are_listed_and_person_sites_filter_rows(): void
    {
        $sites = $this->readSites('query_builder');
        $exceptions = array_map(static fn (array $classifications): array => [array_sum(array_column($classifications, 'count')), 'siehe read-sites.json'], $sites);

        $this->assertRule(self::QUERY_BUILDER_READ_PATTERN, self::QUERY_BUILDER_READ_HOMES, $exceptions,
            'Lesestelle mit dem Query Builder ohne Eintrag im Teil query_builder von tests/Fixtures/read-sites.json (Nr. 37): mit Begründung und scope eintragen',
            static fn (string $file, string $source): bool => str_contains($source, '->qualify(') || str_contains($source, '->qualified(') || str_contains($source, 'ConnectionRegistry'));

        $violations = [];

        foreach ($this->phpFiles() as $file) {
            if ($this->inHome($file, ['app/DynamicData/RowAccess/'])) {
                continue;
            }

            $calls = count($this->hits($file, self::ROW_FILTER_PATTERN));
            $person = array_sum(array_map(static fn (array $site): int => $site['scope'] === 'person' ? $site['count'] : 0, $sites[$file] ?? []));

            if (($calls > 0) !== ($person > 0)) {
                $violations[] = "{$file}: {$calls} × RowFilter::apply(), {$person} Stellen mit scope person";
            }
        }

        $this->assertSame([], $violations,
            "„person“ ⇔ RowFilter::apply() (Nr. 37): eine Query-Builder-Lesestelle im Namen der Person filtert je Tabelle bzw. Alias, eine für SAFTs eigene Regeln nie:\n- ".implode("\n- ", $violations));
    }

    /**
     * Die Inventur, je Datei als Liste von Einordnungen (Kurzform: eine Einordnung; Langform „sites“: mehrere).
     *
     * @param  string|null  $part  null: Eloquent-Lesestellen; „query_builder“: Lesestellen mit dem Query Builder
     * @return array<string, list<array{scope: string, count: int, reason: string}>>
     */
    private function readSites(?string $part = null): array
    {
        $entries = json_decode((string) file_get_contents(self::READ_SITES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($entries);
        $entries = $part === null ? $entries : ($entries[$part] ?? []);
        $this->assertIsArray($entries);
        unset($entries['_comment'], $entries['query_builder']);
        $sites = [];

        foreach ($entries as $file => $entry) {
            $this->assertIsString($file);
            $this->assertIsArray($entry, $file);
            $classifications = isset($entry['sites']) ? $entry['sites'] : [$entry];
            $this->assertIsArray($classifications, $file);

            if (isset($entry['sites'])) {
                $scopes = array_column($classifications, 'scope');
                $this->assertGreaterThan(1, count($classifications), "{$file}: „sites“ nur bei mehreren Einordnungen, sonst Kurzform");
                $this->assertSame(count($scopes), count(array_unique($scopes)), "{$file}: jeder scope höchstens einmal");
            }

            foreach ($classifications as $site) {
                $this->assertIsArray($site, $file);
                $this->assertContains($site['scope'] ?? null, ['person', 'system', 'none'], "{$file}: scope muss person, system oder none sein");
                $this->assertIsInt($site['count'] ?? null, "{$file}: count fehlt");
                $this->assertGreaterThan(0, $site['count'], "{$file}: count muss positiv sein");
                $this->assertNotSame('', trim((string) ($site['reason'] ?? '')), "{$file}: Begründung fehlt");
                $sites[$file][] = ['scope' => (string) $site['scope'], 'count' => (int) $site['count'], 'reason' => (string) $site['reason']];
            }
        }

        return $sites;
    }

    /**
     * @param  list<string>  $homes
     * @param  array<string, array{0: int, 1: string}>  $exceptions
     * @param  (\Closure(string, string): bool)|null  $onlyFiles  Datei (Pfad, Inhalt) prüfen?
     */
    private function assertRule(string $pattern, array $homes, array $exceptions, string $message, ?\Closure $onlyFiles = null): void
    {
        $violations = [];
        $unused = $exceptions;

        foreach ($this->phpFiles() as $file) {
            if ($onlyFiles !== null && ! $onlyFiles($file, (string) file_get_contents(self::ROOT.$file))) {
                continue;
            }

            $hits = $this->hits($file, $pattern);

            if ($hits === [] || $this->inHome($file, $homes)) {
                continue;
            }

            if (isset($exceptions[$file])) {
                unset($unused[$file]);

                if (count($hits) <= $exceptions[$file][0]) {
                    continue;
                }

                $violations[] = "{$file}: ".count($hits)." Stellen, erlaubt {$exceptions[$file][0]} – ".implode(', ', $hits);

                continue;
            }

            $violations[] = "{$file}: ".implode(', ', $hits);
        }

        $this->assertSame([], $violations, "{$message}:\n- ".implode("\n- ", $violations));
        $this->assertSame([], $unused, 'Ausnahmen ohne Treffer – aus der Liste streichen: '.implode(', ', array_keys($unused)));
    }

    /** @return list<string> Zeilennummern als „Zeile n“ */
    private function hits(string $file, string $pattern): array
    {
        $hits = [];

        foreach (file(self::ROOT.$file) ?: [] as $number => $line) {
            if (preg_match($pattern, $line) === 1) {
                $hits[] = 'Zeile '.($number + 1);
            }
        }

        return $hits;
    }

    /** @param  list<string>  $homes */
    private function inHome(string $file, array $homes): bool
    {
        return array_any($homes, static fn (string $home): bool => str_starts_with($file, $home));
    }

    /** @return list<string> Fundstellen in Blade-Ansichten, mit $withPlugins auch unter plugins/*\/resources/views */
    private function bladeHits(string $pattern, bool $withPlugins = false): array
    {
        $hits = [];
        $dirs = [self::ROOT.'resources/views', ...($withPlugins ? glob(self::ROOT.'plugins/*/resources/views') ?: [] : [])];

        foreach ($dirs as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));

            foreach ($iterator as $info) {
                if (str_ends_with($info->getFilename(), '.blade.php')) {
                    $file = substr($info->getPathname(), strlen(self::ROOT));

                    foreach ($this->hits($file, $pattern) as $hit) {
                        $hits[] = "{$file}: {$hit}";
                    }
                }
            }
        }

        return $hits;
    }

    /** @return list<string> Pfade relativ zum Projekt unter app/, database/ und plugins/*\/src */
    private function phpFiles(): array
    {
        $files = [];

        foreach (['app', 'database', ...glob(self::ROOT.'plugins/*/src') ?: []] as $dir) {
            $path = str_starts_with($dir, '/') ? $dir : self::ROOT.$dir;
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));

            foreach ($iterator as $info) {
                if ($info->getExtension() === 'php') {
                    $files[] = substr($info->getPathname(), strlen(self::ROOT));
                }
            }
        }

        sort($files);

        return $files;
    }
}
