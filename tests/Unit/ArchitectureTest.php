<?php

declare(strict_types=1);

namespace Tests\Unit;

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
 * 4. Jede Stelle, die Datensätze über DynamicRecord::forTable()/forTableName() liest, steht in tests/Fixtures/read-sites.json
 *    mit Begründung und Einordnung („person“: im Namen der Person, „system“: SAFTs eigene Regeln, „none“: keine Abfrage).
 *    Das ist die Inventur für den Zeilenrechte-Scope (ROW_ACCESS.md §7): eine vergessene Stelle wäre ein Datenleck.
 * 5. Rohes Schreiben in den Namensraum app_data (Query Builder auf einer mit qualify() benannten Tabelle: insert,
 *    update, delete …) nur im Schreibweg, in den Dialekten, den Seedern und an begründeten Ausnahmen. Die wichtigste
 *    ist die Wiederherstellung einer App (ARCHITECTURE Nr. 34): Abgleich am RecordWriter vorbei, ohne Phasen.
 *    Geprüft wird heuristisch: Zeilen mit Schreibmethoden in Dateien, die Tabellen über qualify() ansprechen.
 * 6. Kein Objekt wird über seine Bezeichnung in einer festen Sprache gefunden (`label->de`, Nr. 36, I18N.md 6.1):
 *    Systemmenüs über `menus.system_key` (SystemMenus), Gruppen ohne Kennung über Menu::matchesLabel(). Die Suche der
 *    Menüverwaltung über alle aktiven Sprachen (`label->{$locale}`) ist erlaubt. Alte Migrationen bleiben (Nr. 16).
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
        'app/Reports/ReportQuery.php' => [3, 'Ausdruck kommt aus dem Abfrage-Dialekt; nur der Alias wird über die Grammar angehängt'],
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
        'app/Apps/AppRemover.php' => [10, 'App entfernen: Tabellen und Systemzeilen der App werden abgebaut, keine fachliche Änderung'],
        'app/DynamicData/Import/DataImporter.php' => [2, 'Import in neu angelegte Tabellen (App-Designer, Datei-Import) vor jeder fachlichen Nutzung'],
        'app/DynamicData/Numbering/NumberConversion.php' => [1, 'Typwechsel zu Nummernkreis im Lock des DynamicSchemaService: Ganzzahlen umformatieren'],
        'app/DynamicData/Numbering/NumberSequences.php' => [3, 'Zählertabelle der Nummernkreise neben den Daten (Nr. 26), keine Designer-Tabelle'],
        'app/ExternalData/Snapshots/SnapshotService.php' => [11, 'Datenstände ds_* angebundener Tabellen, keine Designer-Tabellen'],
        'app/Models/DynamicRecord.php' => [2, 'Model selbst: leitet an den RecordWriter'],
        'app/Services/DynamicSchemaService.php' => [5, 'Strukturänderungen (Werte beim Typwechsel umsetzen) im Lock des DynamicSchemaService'],
    ];

    /** Bezeichnung in einer festen Sprache als Suchpfad, z. B. 'label->de'. */
    private const string FIXED_LANGUAGE_PATTERN = '/[\'"]label->[a-z]{2}[\'"]/';

    private const array FIXED_LANGUAGE_HOMES = ['database/migrations/'];

    private const string READ_SITE_PATTERN = '/(?:DynamicRecord|self|static)::forTable(?:Name)?\(/';

    /** Das Model selbst (forTableName, Morph) und die Demo-Seeder, die ihre Daten mit festen Tabellen anlegen. */
    private const array READ_SITE_HOMES = ['app/Models/DynamicRecord.php', 'database/seeders/'];

    private const string READ_SITES = __DIR__.'/../Fixtures/read-sites.json';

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

    public function test_every_read_site_is_listed_with_a_reason(): void
    {
        $sites = json_decode((string) file_get_contents(self::READ_SITES), true, flags: JSON_THROW_ON_ERROR);
        $this->assertIsArray($sites);
        unset($sites['_comment']);
        $exceptions = [];

        foreach ($sites as $file => $site) {
            $this->assertIsString($file);
            $this->assertIsArray($site, $file);
            $this->assertContains($site['scope'] ?? null, ['person', 'system', 'none'], "{$file}: scope muss person, system oder none sein");
            $this->assertIsInt($site['count'] ?? null, "{$file}: count fehlt");
            $this->assertNotSame('', trim((string) ($site['reason'] ?? '')), "{$file}: Begründung fehlt");
            $exceptions[$file] = [$site['count'], $site['reason']];
        }

        $this->assertRule(self::READ_SITE_PATTERN, self::READ_SITE_HOMES, $exceptions,
            'Lesestelle ohne Eintrag in tests/Fixtures/read-sites.json (Fundament 2, F5): mit Begründung und scope eintragen');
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
