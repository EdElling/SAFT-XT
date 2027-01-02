# SAFT XT – Architektur

[English](ARCHITECTURE.md) · **Deutsch**

Stand: 21.12.2026 (Abnahme 0.19: Ende-Meldung nach einem Wartepunkt an die Person der Instanz, Nachtrag zu Nr. 86), 16.12.2026 (B-272/W1 Start von Hand am Datensatz mit Dialog, Parameterarten „Person“ und Auswahlliste, Abschnitt „Workflows“ am Datensatz: Nr. 104), 15.12.2026 (B-265/E1 und E2 Formular einer Ansicht am Menüeintrag, „nur lesen“ im Schreibweg, Ansicht je Person, Sammeländerung und Import mit den änderbaren Feldern: Nr. 103), 15.12.2026 (B-284 Rücknahme nach Umbenennen eines Felds, Zuordnung über die Feldgeschichte: Nr. 102, Nachtrag zu Nr. 28, 50 und 98), 15.12.2026 (B-270 Mitteilung zum Ende eines Stücks nach dem Zustand der Instanz, keine an Wartepunkten: Nachtrag zu Nr. 86), 15.12.2026 (B-288 Knopf „Mit Assistent erstellen“ entfällt: Nachtrag zu Nr. 100), 15.12.2026 (B-051 P6b.2b Anträge im Gespräch prüfen, Erklären bei Läufen, Kopie für alle mit abgeleiteter Wirkung: Nr. 101, Nachtrag zu Nr. 66, 69 und 83), 15.12.2026 (B-051 P6b.2a Assistent für Prozesse, gemeinsamer Unterbau der Formular-Assistenten, „Mit Assistent erstellen“: Nr. 100, Nachtrag zu Nr. 69, 81 und 99), 15.12.2026 (B-142 P5.1 Regeln, Läufe und Prozesse im App-Paket, nur die freigegebene Version: Nr. 97), 14.12.2026 (B-051 P6a.2b Befehle aus P4 im Vorschlag, E-Mails mit Grenze 0, Rechte je Schritt: Nr. 96, Nachtrag zu Nr. 91 bis 95), 14.12.2026 (B-051 P6a.2a Prozesse aus Worten, Akteur nach Wartepunkten, „Laufzeit bis“: Nr. 95, Nachtrag zu Nr. 53, 65, 66, 83, 86, 88, 90 und 91), 14.12.2026 (B-142 P4.4 Strukturbefehle für Auswertungen und Menüeinträge, `ReportStore`, Rücknahme des Angelegten: Nr. 94, Nachtrag zu Nr. 49, 50, 51, 71, 84, 91 und 92), 14.12.2026 (B-142 P4.3 Arbeiten starten mit `export.start`, `import.start`, `work.start`, Warten auf eine Arbeit, `DescribesParameters`: Nr. 93, Nachtrag zu Nr. 33, 49, 50, 53, 61, 84, 86, 91 und 92), 14.12.2026 (B-142 P4.2 Dateien und Auswertungen als Befehle `file.attach`, `file.detach`, `report.run`, Anhänge an `mail`, Lauf ohne Auswahl: Nr. 92, Nachtrag zu Nr. 50, 52, 53, 84 und 91), 13.12.2026 (B-142 P4.1 E-Mails als Befehl `mail`, Dokumente versenden, heikle Befehle an einer Stelle, Haltepunkte: Nr. 91, Nachtrag zu Nr. 50, 51, 53 und 84), 13.12.2026 (B-142 P3.4b Kontrolle der Prozesse, Recht *Prozesse: überwachen*, Schritt wiederholen, Rücknahme samt Unterprozessen, Schutz laufender Versionen: Nr. 90, Nachtrag zu Nr. 50, 60, 83 und 86–89), 13.12.2026 (B-142 P3.4a Wiederholen, Unterprozesse, Mengen und Zeitplan in Prozessen: Nr. 89, Nachtrag zu Nr. 86 und 87), 13.12.2026 (B-142 P3.3 Menschen im Prozess, Block `human`, „Meine Aufgaben“, `task.create`: Nr. 88, Nachtrag zu Nr. 51, 53, 64, 83 und 86), 12.12.2026 (B-142 P3.1 Prozesse als dritte Art, Warten auf Zeit, Aufgabenart „Prozesse fortsetzen“: Nr. 86, Nachtrag zu Nr. 48, 49 und 83), 12.12.2026 (B-261 Formulare aus Bausteinen je Blockart, Formular „Ablauf“ der Läufe: Nr. 84, Nachtrag zu Nr. 69 und 80), 12.12.2026 (B-225 sofortige Prüfung der Freigabe, angehaltene Instanzen: Nr. 83, Nachtrag zu Nr. 49), 12.12.2026 (B-142 P2.4 Knopf einer Regel und persönliche Regel: Nr. 82, Nachtrag zu Nr. 51, 78–81), 11.12.2026 (B-258 Assistent für Regeln im Editor der Regel, Prüfer strenger bei reject/set: Nr. 81, Nachtrag zu Nr. 69, 78, 80), 11.12.2026 (B-020 Z4 Personen-Tabellen `me()` und `has_role()` in Einschränkungen: Nr. 77, Nachtrag zu Nr. 38 und 40), 11.12.2026 (B-245 Inhalt der Dokumentvorlagen vom Vorlagen-Assistenten in „App gestalten“: Nr. 76, Nachtrag zu Nr. 71), 11.12.2026 (B-241 Schritt Testdaten in „App gestalten“: Nr. 75, Nachtrag zu Nr. 71), 11.12.2026 (B-239 Werte der Kind-Datensätze als Liste in einer Spalte: Nr. 74), 11.12.2026 (B-242 leere Werte beim Sortieren zuletzt: Nr. 73), 10.12.2026 (B-244 Zeitstrahl in Auswertungen, Zeilen verlinken auf den Datensatz: Nr. 72), 10.12.2026 (B-051 P6b.1b Schritte nach dem Datenmodell im Modus Gestalten: Nr. 71, Nachtrag zu Nr. 70), 10.12.2026 (B-051 P6b.1a Fachkonzept und Datenmodell im Modus Gestalten: Nr. 70, Nachträge zu Nr. 51, 53, 54, 57), 09.12.2026 (B-234 Feld eines Parameter-Datensatzes, param(x).feld: Nachtrag zu Nr. 63), 09.12.2026 (B-227 Summe und Durchschnitt im Assistent · Daten: Nachträge zu Nr. 53, 62), 08.12.2026 (B-051 P6a.1a Läufe des Assistenten: Nr. 65, Nachträge zu Nr. 50, 51, 53, 54, 57), 06.12.2026 (B-051 A1b Assistent · Daten: Nachträge zu Nr. 53, 55, 57, 61, Nr. 62 „personenbezogen“ je Tabelle; B-215: Nr. 61; B-142 P1a.2 Läufe: Nachträge zu Nr. 39, 47–49, 52, 53; Entscheidungen bis Nr. 62) · Für: Entwicklung am Kern, Plugin-Entwicklung, KI-Agenten

Dieses Dokument beschreibt, wie SAFT XT gebaut ist und warum. Es nennt die Schichten, die zwei Datenbankverbindungen,
den einen Schreibweg, das Rechte-Modell, die Erweiterungspunkte und die Hintergrundarbeit, und hält am Ende die
Architekturentscheidungen fest, nummeriert, mit Datum und Begründung. Was Anwender und Administration brauchen,
steht in den [Handbüchern](manual/README.de.md); wie man ein Plugin schreibt, im
[Entwicklerhandbuch](manual/DEVELOPER_GUIDE.de.md). Grössere Vorhaben haben ein Konzept unter `docs/concept/`; die
Entscheidungen hier fassen deren Ergebnisse zusammen.

## Inhalt

- [1. Grundsätze](#1-grundsätze)
- [2. Schichten und Verzeichnisse](#2-schichten-und-verzeichnisse)
- [3. Die zwei Verbindungen](#3-die-zwei-verbindungen)
- [4. Metadaten und Datensätze](#4-metadaten-und-datensätze)
- [5. Der Schreibweg](#5-der-schreibweg)
- [6. Lesen und Rechte](#6-lesen-und-rechte)
- [7. Erweiterungspunkte](#7-erweiterungspunkte)
- [8. Hintergrundarbeit](#8-hintergrundarbeit)
- [9. Portabilität und Qualitätssicherung](#9-portabilität-und-qualitätssicherung)
- [10. Entscheidungen](#10-entscheidungen)

## 1. Grundsätze

SAFT XT ist ein metadatenbasiertes Datenbank-Applikations-Framework auf Laravel 13, FilamentPHP v5 (Livewire 4) und
PHP 8.4. Fachanwendungen entstehen durch Konfigurieren statt Programmieren: Tabellen, Felder, Formeln, Prüfregeln,
Menüs, Rollen, Auswertungen, Dokumentvorlagen und Aufgaben sind Daten. Programmiert wird nur, was sich nicht
konfigurieren lässt, und zwar als Plugin gegen eine versionierte API.

Fünf Grundsätze ziehen sich durch den Code:

1. **Eine Wahrheit.** Die Datenbank ist massgeblich; Definitionen (`saft-app/1`, `saft-schema/1`) werden aus ihr
   erzeugt, nie umgekehrt gepflegt.
2. **Ein Weg je Aufgabe.** Strukturänderungen laufen nur über `DynamicSchemaService`, Datensätze werden nur über den
   `RecordWriter` geschrieben, Hintergrundarbeit nur als Arbeit (`WorkType`). Architekturtests halten das fest.
3. **Portabel.** PostgreSQL, MySQL und MariaDB sind gleichwertig; dialektabhängiges SQL steht nur in Dialektklassen.
4. **Betrieb ohne Sonderausstattung.** Webspace mit Cron genügt; Queue-Worker und Redis sind optional.
5. **Prüfbar durch die Maschine.** Was sich als Regel formulieren lässt, prüft ein Test oder die statische Analyse,
   weil bei KI-gestützter Entwicklung das Prüfen der Engpass ist, nicht das Schreiben.

## 2. Schichten und Verzeichnisse

Von aussen nach innen: Oberfläche (Filament, Livewire) → Fachlogik je Thema (eigene Namensräume unter `app/`) →
Models (Eloquent) → Datenbank. Fachlogik hängt nie von der Oberfläche ab; Filament-Klassen rufen Dienste und
enthalten selbst keine Regeln. Die wichtigsten Namensräume:

| Verzeichnis | Inhalt |
|---|---|
| `app/Models`, `app/Models/Base` | Systemtabellen als Eloquent-Models im Base-Model-Muster: `Base/*` wird mit Reliese aus dem Schema erzeugt und enthält nur Spalten, Casts und Relationen; `Models/*` erbt davon und trägt Geschäftslogik, Traits (`HasAuditLog`, `BelongsToApp`, `HasStableKey`, `HasTranslatedAttributes`) und Scopes. `DynamicRecord` ist das generische Model für Daten des Table-Designers und angebundener Tabellen |
| `app/DynamicData` | Table-Designer und Datensätze: Schema (`Schema`, `Ddl`, `TableDefinition`, `SchemaVerifier`), Schreibweg (`Write`), Formeln (`Formula`), Prüf- und Tabellenregeln (`Rules`, `Validation`), Dateien (`Files`), Import und Export, Kopieren, Kaskade, Löschsperre, Rechte (`DataAccess`, `DataPermissions`), Oberflächen-Bausteine (`Ui`: Formular-, Tabellen- und Aktionsbauer) |
| `app/Services/DynamicSchemaService.php` | der einzige Änderungsweg für die Struktur von Designer-Tabellen: Metadaten und DDL mit Sperre je Tabelle und Angleich nach Fehlern |
| `app/ExternalData` | Table-Connector: externe Verbindungen zur Laufzeit (`ConnectionRegistry`, `ext_<id>`), Schema-Inspektion und -Vergleich, Typabbildung, Datenstände (`Snapshots`) |
| `app/Reports` | Auswertungen: Definition, Auflösung, Abfragebau (`ReportQuery`, `ReportExpression`), Abfrage-Dialekte, Darstellung, Export, Verknüpfungen |
| `app/Apps` | Apps (fachliche Klammer): aktuelle App, Rechte je App, Schnittstellen zwischen Apps, Definition und Änderungsplan (`Definition`, `Update`), KI-App-Designer (`Designer`), Verschieben, Entfernen |
| `app/Documents` | Dokumentvorlagen: Rendern (PDF, DOCX), Briefpapier, QR-Rechnung, Zusammenführen, Versand, Bausteine für Sammelläufe |
| `app/Plugins` | Plugin-Register, Lebenszyklus, Abhängigkeiten, Rechte und Menüs der Plugins, Entwickler-Kontext; `Plugins/Api` ist die zugesicherte API (`Saft`, `DataTable`, Ereignisse, `ApiManifest`) |
| `app/Work`, `app/Jobs` | Arbeiten (Hintergrundarbeit in Schritten): Vertrag, Runner, Dienst, Treiber; `Jobs/AdvanceWork` ist der Treiber Queue |
| `app/Tasks` | geplante Aufgaben: Vertrag `TaskType`, Register, Runner, Zeitplan, System-Aufgaben unter `Types` |
| `app/Auth` | Anmeldung: Betriebsarten lokal/SSO/hybrid, SSO-Treiber (OIDC, SAML), Rollenabgleich, Zwei-Faktor, „Ansicht als Rolle“ (`RoleSimulation`) |
| `app/Policies` | Laravel-Policies der Systemressourcen, abgebildet auf Rechte `<präfix>.<aktion>` |
| `app/Navigation` | Menübaum aus der Tabelle `menus`, nach Rechten gefiltert |
| `app/Filament`, `app/Livewire` | Oberfläche: Ressourcen, Seiten, Widgets, Aktionen; eigene Livewire-Komponenten (Detailtabelle, Fortschritt einer Arbeit, KI-Hilfe) |
| `app/Ai`, `app/Help`, `app/Documentation` | KI-Anbindung (Anthropic), KI-Hilfe mit Wissensquellen, Online-Hilfe aus den Handbüchern |
| `app/Database` | Sicherung und Dumper (hier ist Raw-SQL zu Hause), Migrations-Erzeuger mit Nummern |
| `app/Exceptions` | `BusinessRuleException` (fachlich, mit Code), Einordnung von Datenbankfehlern, Darstellung für die Oberfläche |
| `plugins/*` | mitgelieferte Plugins als Composer-Pakete mit eigenen Tests (Testsuite `Plugins`) |
| `database/migrations`, `database/settings` | eine Nummernfolge `0001_01_01_0000NN_…` über beide Verzeichnisse |
| `docs/concept`, `docs/manual` | Konzepte je Vorhaben; Handbücher, die auch die Online-Hilfe sind |

Übersetzungen liegen unter `lang/<sprache>/` für jede verfügbare Sprache aus `config/locales.php` (heute de, en, fr,
it); jede Zeichenkette der Oberfläche hat einen Schlüssel. Welche davon eine Installation anbietet und welche die
Vorgabe ist, sind App-Einstellungen (Nr. 36). Die Handbücher für Anwender, FAQ und Administration gibt es in den vier
Pflichtsprachen, die technischen in Deutsch und Englisch.

## 3. Die zwei Verbindungen

SAFT arbeitet immer mit mindestens zwei Datenbankverbindungen, auch wenn beide auf denselben Server zeigen:

| Verbindung | Inhalt | Konfiguration |
|---|---|---|
| **Hauptverbindung** (`DB_CONNECTION`) | Systemtabellen: Benutzer, Rollen, Rechte, Menüs, Metadaten des Table-Designers (`custom_tables`, `custom_fields`), Auswertungen, Apps, Dokumentvorlagen, Aufgaben, Arbeiten, Änderungsprotokoll (`activity_log`), Benachrichtigungen, Systemtabellen der Plugins | Laravel-Standard |
| **`app_data`** | die physischen Tabellen des Table-Designers, die Kopien der Datenstände (`ds_…`) und die Zähler der Nummernkreise (`saft_number_sequences`); PostgreSQL: Schema `app_data`, MySQL/MariaDB: eigene Datenbank `<name>_app_data` | `config/dynamic_data.php`; eigener Benutzer, Host und Passwort möglich (`DB_APP_DATA_*`), empfohlen für Produktion |
| **`ext_<id>`** | angebundene externe Tabellen (Table-Connector), je Verbindung zur Laufzeit konfiguriert, Zugangsdaten verschlüsselt, „nur lesen“ auf Datenbankebene erzwungen | Tabelle `database_connections`, `ConnectionRegistry` |

`DynamicDataNamespace` ist der Zugang zum Namensraum: Verbindung, DDL-Dialekt und Qualifizierung von Tabellennamen.
Tabellennamen sind global eindeutig (ein Namensraum für alle Apps); der Table-Designer schlägt das Präfix der App vor.

Folgen: Es gibt **keine verteilte Transaktion** zwischen Hauptverbindung und `app_data` (verschiedene Server sind
erlaubt). Der Schreibweg öffnet darum auf beiden Verbindungen je eine Transaktion und committet die Daten zuerst
(Abschnitt 5). DDL ist auf MySQL/MariaDB nicht transaktional; `DynamicSchemaService` gleicht nach einem Fehler an,
und `app-data:verify` prüft Metadaten gegen die physischen Tabellen.

## 4. Metadaten und Datensätze

Eine Designer-Tabelle existiert zweimal: als Metadaten (`CustomTable` mit `CustomField`s auf der Hauptverbindung:
Name, Bezeichnungen je Sprache, Feldtypen, Optionen, Formeln, Feld- und Tabellenregeln, App) und als physische
Tabelle in `app_data` mit `id`, Fachspalten, `created_at`/`updated_at`, `created_by`/`updated_by` und `deleted_at`
(Papierkorb). Angebundene Tabellen haben nur Metadaten; ihre Struktur kommt aus der externen Datenbank
(`SchemaInspector`, `ExternalTypeMapper`).

`DynamicRecord` ist **ein** Eloquent-Model für alle diese Tabellen. Es wird über `forTable(CustomTable)` bzw.
`forTableName()` an eine Definition gebunden (Register je Prozess: `$fillable`, Casts, Verbindung, Schlüsseltyp,
Soft-Deletes nur, wo die Spalte existiert). Eloquent erzeugt intern laufend neue Instanzen; das Register sorgt dafür,
dass sie konfiguriert bleiben. Jede Stelle, die über dieses Model **liest**, steht in `tests/Fixtures/read-sites.json`
mit Begründung (Abschnitt 6).

Feldtypen (`FieldType`) legen fest, wie ein Wert gespeichert, geprüft, angezeigt, importiert, exportiert und in
Auswertungen behandelt wird; Formeln (`Formula/Parser`, `Evaluator`) werden in PHP mit Dezimalarithmetik ausgewertet
und für Auswertungen in SQL übersetzt. Die Formelsprache ist in [`FORMULA_SPEC.md`](concept/FORMULA_SPEC.md)
spezifiziert; eine Konformitätstabelle läuft gegen beide Auswertungswege auf allen drei Datenbanken.

## 5. Der Schreibweg

Datensätze werden ausschliesslich über `App\DynamicData\Write\RecordWriter` geschrieben (`create`, `update`, `save`,
`delete`, `forceDelete`, `restore`, `batch`). Jeder äusserste Aufruf:

1. öffnet eine Transaktion auf der Verbindung der Daten (`app_data` oder `ext_<id>`) und eine auf der Hauptverbindung;
2. prüft bei Änderungen die **Version** (`WriteOptions::expectedVersion`, `RecordVersion` aus `updated_at` bzw. den
   gelesenen Originalwerten bei angebundenen Tabellen ohne Zeitstempel) mit `lockForUpdate()` und wirft
   `StaleRecordException`, wenn jemand inzwischen gespeichert hat;
3. durchläuft die **Vorher-Phase** (`WritePhases`): nur lesbar? → Ansicht (`ViewWriteGuard`, Nr. 103) → geschützte Dokumente → Vorgaben der Datenbank bzw.
   „Übernehmen aus“, anlegende Person in Benutzer-Feldern (Nr. 40) und fortlaufende Nummern → Nummernkreise vergeben bzw. schützen → **Regeln vorher**
   (`RuleEngine`, Nr. 78) → Plugin-Ereignis `RecordSaving` (danach dürfen Nummern nicht anders sein) → berechnete
   Felder → `created_by`/`updated_by`; beim Löschen Löschsperre → Regeln vorher → `RecordDeleting`;
4. schreibt den Datensatz;
5. durchläuft die **Nachher-Phase**: Summen in Master-Datensätzen → Dateien abgleichen → **Regeln nachher** (Befehle,
   Nr. 79) → `RecordSaved`; beim Löschen Löschsperre vorher, Summen, Regeln nachher und `RecordDeleted` nachher;
6. protokolliert auf der Hauptverbindung (`activity_log`, mit `causer` und Herkunft `via` aus `WriteOptions::origin`);
7. committet die Daten, dann die Hauptverbindung. Scheitert eine Phase, rollen beide zurück, auch Protokoll,
   Benachrichtigungen und Systemtabellen der Plugins.

Verschachtelte Aufrufe (Summen, Plugins in Ereignissen, `batch()`) laufen in derselben Transaktion; `WriteContext`
hält die aktiven Optionen je Prozess. **Wirkungen nach aussen** (E-Mail, Webhooks, Benachrichtigungen an Personen)
werden mit `WriteContext::afterCommit()` bzw. `Saft::afterCommit()` angemeldet und laufen erst nach dem Commit des
äussersten Vorgangs; ein zurückgerollter Vorgang hinterlässt keine E-Mail.

`WriteOptions` sagt, wer schreibt (`ui`, `plugin`, `import`, `copy`, `document`, `recompute`, `seed`, `numbering`,
`bulk`, `work`, `direct`), ob Plugin-Ereignisse und Protokolleinträge je Datensatz gewünscht sind, welche Version erwartet wird und ob
bewusst überschrieben wird („Trotzdem speichern“, steht im Protokoll). `DynamicRecord::save()`/`delete()` ausserhalb
des Writers **leiten an ihn weiter**, damit alter Code, Seeder und Plugins die Transaktion trotzdem bekommen; App-Code
ruft den Writer aber ausdrücklich, weil nur so Optionen sichtbar sind (Architekturtest 3).

**Ausnahme Wiederherstellen** (Nr. 34): Die Arbeit „App wiederherstellen“ gleicht die Tabellen einer App mit einer
App-Sicherung ab und schreibt dabei Rohwerte mit dem Query Builder, ohne Phasen, in der Transaktion ihres Schritts.
Rohes Schreiben in `app_data` ausserhalb des Writers prüft Architekturtest 5 mit einer Liste begründeter Ausnahmen.

Strukturänderungen gehen denselben Gedanken auf der Metadaten-Ebene: `DynamicSchemaService` ist der einzige Weg,
Tabellen und Felder anzulegen, zu ändern und zu entfernen; er nimmt eine Sperre je Tabelle, prüft vorhandene Werte
(Pflichtfeld, Typwechsel, Eindeutigkeit, Tabellenregeln), schreibt Metadaten und DDL über den Dialekt und legt die
Rechte `data.<tabelle>.<aktion>` mit an.

## 6. Lesen und Rechte

**Rechte** sind Spatie-Permissions, Rollen bündeln sie. Es gibt drei Familien:

| Familie | Muster | Vergabe |
|---|---|---|
| Systemressourcen | `<präfix>.<aktion>` mit den Aktionen `view_any`, `view`, `create`, `update`, `delete` und weiteren, z. B. `users.update`, `work.view_any` | Migrationen; Policies unter `app/Policies` bilden Filament-Abilities darauf ab |
| Datensätze einer Designer-Tabelle | `data.<tabelle>.<aktion>` mit den Aktionen `view`, `create`, `update`, `delete`, `export`, `import` | mit der Tabelle angelegt und entfernt (`DataPermissions`); geprüft über `DataAccess::allows()` |
| Plugins | `<plugin-id>.<aktion>` | vom Plugin gemeldet (`SaftPlugin::permissions()`) |

Der **Super-Admin** ist die Systemrolle `super-admin`; ob eine Person sie hat, entscheidet allein
`User::isSuperAdmin()` (Abfragen: `User::superAdmins()`). Sie erhält alle Rechte über `Gate::after`; eine Policy, die
ausdrücklich `false` liefert, gilt auch für sie. Ein Architekturtest verbietet jede andere Erkennung über den
Rollennamen, weil „Ansicht als Rolle“ (`RoleSimulation`) sonst Lücken hätte: Dort sieht eine Administratorin die
Oberfläche mit den Rechten einer Rolle, und alle Prüfungen müssen die simulierten Rollen sehen, auch im Hintergrund.

**Apps** sind die fachliche Klammer (Konzept [`APPS.md`](concept/APPS.md)): Jede Tabelle, jedes Menü, jede
Auswertung, Rolle und Aufgabe gehört zu genau einer App. Die App bestimmt, was eine Person sieht (Navigation,
Dashboard, Listen, KI-Kontext); den Zugriff regeln weiterhin die Rechte. Rollen gehören einer App, ausser den
Systemrollen `super-admin` und `benutzer`; wer eine Rolle einer App hat, sieht die App (`CurrentApp`). Verweise
zwischen Apps gibt es nur über **ausdrücklich freigegebene Schnittstellen** (`AppInterfaces`): einzelne Tabellen
mit ausgewählten Feldern, nur lesend, und solange eine andere App sie nutzt, ein Vertrag (nicht löschen, umbenennen,
zurücknehmen). Eine App lässt sich als Definition `saft-app/1` exportieren, als Paket installieren und über einen
Änderungsplan (Drei-Wege-Vergleich, Einstufung sicher/heikel/zerstörend) aktualisieren.

**Rechte enden an der App** (B-187 A1, Nr. 60, Konzept [`APP_ADMIN.md`](concept/APP_ADMIN.md)): Jedes Recht gehört zu
einer von drei Klassen in `App\Apps\PermissionScopes` – **App-Rechte** (Table-Designer, Table-Connector, Menüs,
Rollen, Auswertungen, Tabellenverknüpfungen, Dokumente, Aufgaben, Arbeiten, Teile von „Apps“, Datenrechte, Rechte von
Plugins), **Systemrechte** (Benutzer, Anmeldung, Einstellungen, Datenbankverbindungen, Plugins, Installieren,
Protokolle) und **persönliche Rechte** (eigene Widgets, KI-Hilfe). App-Rechte prüft `AppPermissions` gegen die App des
Objekts: Eine Rolle mit App gibt sie nur für Objekte ihrer (aktiven) App, ein Profil (Rolle ohne App, Nr. 35) und ein
direkt vergebenes Recht für alle Apps und für Objekte ohne App. Policies nutzen den Trait `ChecksAppPermissions`,
Listen `AppPermissions::scope()`, Formularseiten `StoresInPermittedApp` (Prüfung gegen die resultierende, auch
abgeleitete App, `DerivesAppId`). Systemrechte wirken nur über ein Profil. Ein Architekturtest verbietet
`can('<App-Recht>')`; die Inventur `tests/Fixtures/app-scoped-models.json` verlangt je Model mit App die
Sicherheitsfälle aus `AppBoundaryTestCase`. Was eine Person einer Rolle geben darf, entscheidet
`GrantablePermissions` (B-187 A2): in einer Rolle der App nur Rechte dieser App, nie Systemrechte; Installer und
Aktualisieren verwerfen Systemrechte aus Rollen eines Pakets. Welche Rollen eine Person anderen zuweisen und entziehen
darf, entscheidet `AssignableRoles` (B-187 A3) über das App-Recht `roles.assign` in der App der Rolle: Profile nur
zentral, *super-admin* nur der Super-Admin; Reiter „Mitglieder“ und Benutzerformular prüfen jede Änderung auf dem Server.

**Lesen** von Datensätzen ist auf der Ebene Tabelle und Aktion geschützt (`data.<tabelle>.view`) und je Rolle auf
Zeilen einschränkbar: Zeilenrechte (Konzept [`ROW_ACCESS.md`](concept/ROW_ACCESS.md), B-020, Nr. 37–41, seit v0.12.0)
wirken als globaler Scope `RowAccessScope` auf `DynamicRecord` und über `RowFilter::apply()` an Lesestellen mit dem
Query Builder. Dafür steht jede Lesestelle in `tests/Fixtures/read-sites.json` mit einer Einordnung: `person` liest im
Namen der angemeldeten Person (Datenansicht, Detailtabellen, Auswahl von Verknüpfungen, Dokumente, Export, Dateien,
Plugin-API mit Rechteprüfung), `system` setzt SAFTs eigene Regeln um und muss alle Datensätze sehen (Summen,
Eindeutigkeit, fortlaufende Nummern, Löschsperre, Datenstände, Nachberechnung), `none` liest nicht. Ein
Architekturtest hält die Liste vollständig.

## 7. Erweiterungspunkte

Alles, was eine Installation ergänzt, hängt an einem benannten Vertrag und wird in einer Konfigurationsliste oder vom
Plugin angemeldet. Die Kernklassen werden über den Container erzeugt.

| Erweiterung | Vertrag | Anmeldung |
|---|---|---|
| **Plugin** | `App\Plugins\SaftPlugin` (Rechte, Menüvorschläge, benötigte Tabellen, Seiten, Ressourcen, Widgets, Handbücher) | Composer-Paket unter `plugins/` oder aus eigenem Repository mit `PluginServiceProvider`; ruht, wenn Abhängigkeiten fehlen |
| **Plugin-API** | `App\Plugins\Api\*` (`Saft`, `DataTable`, Ereignisse, `RecordListener`, `DataAction`, `FormulaFunction`, `FieldRule`, `DashboardWidget`, `Manual`) und die als `@api` markierten Verträge | `ApiManifest` listet die zugesicherten Klassen; `PluginApiContractTest` vergleicht Signaturen mit `plugin-api.json`; eigene Versionsnummer (1.13), Plugins nennen die verlangte Version |
| **Art einer geplanten Aufgabe** | `App\Tasks\TaskType` (`key`, Parameterfelder, `run()` ohne Person) | `config/tasks.php` oder `SaftPlugin::taskTypes()` |
| **Art einer Arbeit** | `App\Work\WorkType` (`prepare()`, `step()`), optional `WritesRecords`, `CleansUp`, `LongSteps`, `DescribesProgress` | `config/work.php` oder `SaftPlugin::workTypes()`; gestartet mit `WorkService` bzw. `Saft::startWork()` |
| **Formelfunktion** | `App\Plugins\Api\FormulaFunction` (Name, Argumente, Auswertung in PHP; für SQL gesperrt, wenn nicht übersetzbar) | `SaftPlugin::formulaFunctions()` |
| **Prüfregel für Felder** | `App\Plugins\Api\FieldRule` | `SaftPlugin::fieldRules()` |
| **Aktion in der Datenansicht** | `App\Plugins\Api\DataAction` | `SaftPlugin::dataActions()` |
| **Reaktion auf Änderungen** | `RecordListener` für `RecordSaving`/`RecordSaved`/`RecordDeleting`/`RecordDeleted`, innerhalb der Transaktion; `RecordRejected` lehnt ab | `SaftPlugin::recordListeners()` |
| **Datenbank-Dialekt** | `App\DynamicData\Ddl\DdlDialect` (Struktur) und `App\Reports\Dialects\QueryDialect` (Auswertungen) | `config/dynamic_data.php` `dialects`, `QueryDialectResolver` |
| **Externe Datenbank** | `App\ExternalData\ConnectionDriver` mit Schema-Inspektion und Typabbildung (PostgreSQL, MySQL/MariaDB, SQL Server) | `ConnectionRegistry` |
| **SSO** | `App\Auth\Sso\SsoDriver` (OIDC, SAML) | `SsoDriverRegistry` |
| **KI-Anbieter** | `App\Ai\ChatClient` | `AiConfig` |

Plugins verwenden nur die API: Datensätze über `Saft::table()` (`DataTable`, mit Rechteprüfung, `withoutAuthorization()`
für Hintergrundarbeit), Schreiben läuft über den Writer. Rechte, Routen und Übersetzungen eines Plugins tragen seine
`id` als Präfix. Der **Entwickler-Kontext** (`saft:plugin-context`) erzeugt für eine Installation `AGENTS.md`,
`api-reference.md`, `schema.md` und `schema.json`, damit externe Entwickler und KI-Agenten gegen die passende API und
die Fachtabellen arbeiten.

## 8. Hintergrundarbeit

SAFT kennt zwei Formen von Arbeit ausserhalb eines Requests, beide ohne Pflicht zu einem Queue-Worker:

**Geplante Aufgaben** (`ScheduledTask`, `TaskRunner`) laufen zu Zeitpunkten: `tasks:run-due` im Cron jede Minute
(ohne Cron-Dienst der Web-Cron, Nr. 58) führt fällige Aufgaben aus, protokolliert jeden Lauf, verhindert doppelte Läufe und benachrichtigt die Super-Admins bei
Fehlschlag und Erholung. System-Aufgaben (Sicherung, Aufräumen von Dateien, Datenständen, Läufen, Arbeiten, Sitzungen
und Änderungsprotokoll, Demo-Reset) kommen ab Werk; Plugins steuern Arten bei.

**Arbeiten** (`work_items`, Konzept [`FOUNDATION_2.md`](concept/FOUNDATION_2.md) §6) sind lange Vorgänge einer
Person, zerlegt in **wiederaufnehmbare Schritte**: `prepare()` bestimmt im ersten Schritt Zustand und Menge, danach
ruft ein Treiber `step()`, bis die Art „fertig“ meldet. Zwischen zwei Schritten kann der Prozess wechseln; alles, was
der nächste Schritt braucht, steht im Zustand (JSON) oder im Ordner der Arbeit (`storage/app/private/work/<uuid>`).
Jeder Schritt läuft als die startende Person in ihrer App, mit den simulierten Rollen, falls unter „Ansicht als Rolle“
gestartet. Drei Treiber rufen denselben `WorkRunner::advance()` mit einem Zeitbudget und einer Cache-Sperre je Arbeit:

| Treiber | Wann | Budget |
|---|---|---|
| Browser (`WorkProgress`, Polling alle 2 s) | solange die startende Person die Seite offen hat; `startAndAdvance()` erledigt kleine Mengen schon im Request | `WORK_BROWSER_BUDGET`, `WORK_INLINE_BUDGET` |
| Scheduler (`work:run`, Cron jede Minute) | immer; übernimmt verlassene Arbeiten anhand des Heartbeats | `WORK_SCHEDULER_BUDGET` |
| Queue (`AdvanceWork`) | nur mit `WORK_DRIVER=queue` und einer Queue-Verbindung ausser `sync`; der Job reiht sich mit 2 s Pause wieder ein | `WORK_QUEUE_BUDGET` |

Zusätze zum Vertrag: `WritesRecords` führt Schritt und Fortschritt in einer `RecordWriter::batch()`-Transaktion
(Daten und Cursor sind eine Einheit), `LongSteps` erlaubt genau einen unteilbar langen Schritt je Aufruf (KI-Anfragen),
`CleansUp` räumt bei Fehlschlag oder Abbruch auf (Import nimmt angelegte Datensätze zurück, Datenstand verwirft die
Kopie), `DescribesProgress` liefert den Fortschrittstext. Ergebnisse (Dateien) stehen 24 h zum Download; die
System-Aufgabe `work_prune` räumt stündlich. Als Arbeiten laufen heute Export, Datenimport, Dokumente, Datenstände,
Nachberechnung berechneter Felder, Nachnummerieren, Sammeländerung, App-Sicherung und der KI-App-Designer.

## 9. Portabilität und Qualitätssicherung

- **Drei Datenbanken gleichwertig:** PostgreSQL 16, MySQL 8, MariaDB; CI führt die Feature-Tests auf allen dreien aus,
  die Browser-Tests vor einem Release. Kein dialektspezifisches Raw-SQL ausserhalb von `DynamicData/Ddl`,
  `Reports/Dialects` und `Database` (Architekturtest 1 mit begründeter Ausnahmeliste).
- **Sprachen:** Verfügbare Sprachen und ihre Formate nur über `AppLocale` bzw. `config/locales.php`; aktive Sprachen,
  Vorgabesprache und Zahlenformat in Dokumenten sind App-Einstellungen (`AppLocale::active()/default()`), fehlende
  Texte folgen einer Rückfallkette (`AppLocale::chain()/pick()`); Texte in `lang/`, übersetzbare Werte immer als
  `{sprache: text}`; Leitplanken für die weiteren Etappen in Nr. 36.
- **Statische Analyse:** Larastan Level 5 (`composer analyse`), Baseline für den Bestand, die nur kleiner werden darf
  (`StaticAnalysisBaselineTest`); eigener CI-Job vor den Tests. Ziel Level 7 bis 1.0.
- **Architekturtests** (`tests/Unit/ArchitectureTest.php`): Raw-SQL, Super-Admin-Erkennung, Schreibweg,
  Lesestellen, rohes Schreiben in `app_data`, keine Suche über eine Bezeichnung in fester Sprache (`label->de`,
  Nr. 6), App-Rechte nie mit `can()` allein (Nr. 60), kein `wire:confirm` in Views (Nr. 68). Dazu `AppScopedModelsTest` (Inventur der Models mit App und
  ihrer Sicherheitsfälle), `MigrationNamingTest` (eine lückenlose Nummernfolge über `database/migrations` und
  `database/settings`), `PluginApiContractTest` (API-Vertrag), `FormulaSpecTest` und `FormulaConformanceTest`
  (Formelsprache), `ManualStructureTest` (Handbücher und dieses Dokument: Sprungmarken, gleiche Gliederung je Sprache).
- **Code-Stil:** Pint mit Preset `laravel` und `declare_strict_types`; nach `code:models` Pint laufen lassen, weil
  Reliese keine eigene Vorlage erlaubt.
- **Tests:** Suiten `Unit`, `Feature`, `Plugins` (PHPUnit, Konfigurationen je Datenbank), Browser-Tests mit Dusk gegen
  eine eigene Datenbank (`SAFT2_dusk`), Testliste `docs/test/SAFT_Manuelle_Testfaelle.xlsx`. Ein `TestDatabaseGuard`
  verhindert Läufe gegen die Entwicklungsdatenbank.
- **Sicherheit:** Sicherheits-Header, 2FA, HIBP-Abgleich, verschlüsselte Zugangsdaten mit maskiertem Protokoll,
  SAML-Replay-Schutz, Host- und Namensmuster gegen DSN-Injection, „nur lesen“ auf Datenbankebene; Meldungen über
  `SECURITY.md`.

## 10. Entscheidungen

Nummerierte Architekturentscheidungen mit Datum, Entscheidung, Begründung und Folgen. Was vor dem Architektur-Review
vom 23.11.2026 galt, ist mit „seit Beginn“ (November 2026) bezeichnet; die Konzepte unter `docs/concept/` enthalten
die Diskussion. Neue Entscheidungen werden hier angehängt, nicht umgeschrieben; eine überholte wird als „abgelöst
durch Nr. n“ markiert.

1. **Metadaten und Daten getrennt** (seit Beginn). Systemtabellen und Metadaten des Table-Designers liegen auf der
   Hauptverbindung, die physischen Tabellen im Namensraum `app_data` mit eigener Verbindung. *Warum:* ein eigener
   Datenbankbenutzer mit Rechten nur auf `app_data`, Sicherung und Verifikation je Namensraum, bei Hostern getrennte
   Datenbanken möglich. *Folge:* keine verteilte Transaktion (Nr. 10).
2. **Base-Model-Muster** (seit Beginn). Systemtabellen als `Models/Base/*` (Reliese, aus dem Schema erzeugt) und
   `Models/*` (Geschäftslogik). Designer-Tabellen haben kein eigenes Model, sondern das generische `DynamicRecord` mit
   Register. *Warum:* Schema-Updates überschreiben nie Logik; Tabellen entstehen zur Laufzeit.
3. **Portabilität über Dialektklassen** (seit Beginn, Test seit 23.11.2026). Eloquent und Query Builder überall;
   dialektspezifisches SQL nur in `DynamicData/Ddl`, `Reports/Dialects`, `Database`. *Warum:* drei gleichwertige
   Datenbanken, CI auf allen; metadatenbasierte Systeme vertragen keinen schleichenden Dialekt.
4. **Betrieb ohne Queue-Worker als Normalfall** (seit Beginn; Arbeiten 24.11.2026). Webspace mit Cron genügt;
   Worker und Redis sind optional. *Warum:* Zielgruppe sind kleine Installationen. *Folge:* Hintergrundarbeit als
   wiederaufnehmbare Schritte mit austauschbaren Treibern (Nr. 19).
5. **Apps als fachliche Klammer** (B-107). Jedes Objekt gehört zu genau einer App; Rollen je App; Zugang aus den
   Rollen; Verweise zwischen Apps nur über freigegebene Schnittstellen, nur lesend; Tabellennamen bleiben global
   eindeutig. *Warum:* mehrere Fachanwendungen in einer Installation ohne gegenseitige Störung; Pakete und KI
   brauchen eine klare Grenze.
6. **Datenbank ist massgeblich, Definition wird erzeugt** (B-107). `saft-app/1` und `saft-schema/1` sind Export,
   nicht Quelle; Aktualisieren läuft über einen Änderungsplan mit Drei-Wege-Vergleich und Einstufung statt
   Überschreiben. *Warum:* keine zweite Wahrheit; zerstörende Änderungen sichtbar machen.
   *Nachtrag (07.12.2026, B-217, EdElling/SAFT-XT-planung#167):* Fehlt ein Objekt des Pakets über seinen Schlüssel,
   gleicht der Plan über den Namen ab (Tabelle, Feld, Rolle der App; Menü über den Pfad). Ein ungebundenes
   gleichnamiges Objekt wird übernommen (Schritt „adopt“: Schlüssel zuordnen, Daten und Bezüge bleiben, Abweichungen
   als Konflikt). Passt es nicht (anderer Typ, andere Zieltabelle, Optionen gegen die Daten) oder gehört ein
   Tabellenname einer anderen App, ist der Plan gesperrt und es wird nichts ausgeführt. Rollennamen ausserhalb der App
   erhalten weiter das Präfix. Neuinstallation unverändert.
7. **Plugin-API als Vertrag** (seit Beginn). Zugesicherte Klassen im `ApiManifest`, Vertragstest gegen
   `plugin-api.json`, eigene Versionsnummer, Pflicht-Tabellen als Vertrag, Plugins ruhen bei fehlenden
   Abhängigkeiten. *Warum:* Plugins externer Entwickler und KI-Agenten müssen sich auf Signaturen verlassen können.
8. **Berechtigungsnamen am Tabellennamen** (23.11.2026). `data.<tabelle>.<aktion>` bleibt; Umbenennen von Tabellen
   bleibt ausgeschlossen. *Warum:* lesbar im Protokoll, Plugins nennen Tabellen beim Namen (`requiredTables`); eine
   Migration auf stabile Schlüssel brächte Aufwand ohne Nutzen, solange Umbenennen nicht erlaubt ist.
9. **Super-Admin nur über `User::isSuperAdmin()`** (23.11.2026). Kein `hasRole()` und kein Rollenvergleich am
   Namen anderswo; begründete Ausnahme `RoleSimulation::canSimulate()`. *Warum:* „Ansicht als Rolle“ muss überall
   greifen; Architekturtest 2.
10. **Je eine Transaktion auf beiden Verbindungen, Daten zuerst** (23.11.2026). Der Writer öffnet Transaktionen auf
    der Datenverbindung und der Hauptverbindung, committet die Daten, dann die Hauptverbindung; scheitert eine
    Phase, rollen beide zurück. *Warum:* Protokoll, Benachrichtigungen und Plugin-Systemtabellen gehören zum Vorgang;
    eine verteilte Transaktion gibt es nicht. *Restrisiko (hingenommen):* Daten committet, Commit der Hauptverbindung
    scheitert, Protokolleintrag fehlt.
11. **`RecordWriter` als einziger Schreibweg** (23.11.2026). Oberfläche, Import, Plugin-API, Kopieren, Dokumente,
    Arbeiten rufen ihn mit `WriteOptions`; `DynamicRecord::save()`/`delete()` leiten weiter statt zu werfen.
    *Warum:* Regel-Engine (B-142), Zeilenrechte (B-020) und Nummernkreise (B-135) setzen eine atomare Schreibeinheit
    voraus; Weiterleiten statt Werfen hält bestehenden Code, Seeder und Plugins lauffähig. Architekturtest 3.
12. **Änderungsprotokoll bleibt auf der Hauptverbindung** (23.11.2026). Keine zweite Protokolltabelle in `app_data`.
    *Warum:* ein Protokoll für System und Daten, Spatie-Standard; die Transaktion aus Nr. 10 deckt es ab.
13. **Optimistische Sperre** (23.11.2026). Version aus `updated_at` (Designer-Tabellen) bzw. den gelesenen
    Originalwerten (angebundene Tabellen ohne Zeitstempel), geprüft mit `lockForUpdate()` im Writer; Meldung
    „inzwischen geändert von …“ mit „Neu laden“ und „Trotzdem speichern“ (Überschreiben steht im Protokoll); auch
    für die Edit-Seiten der Verwaltung. *Warum:* keine pessimistischen Sperren auf Webspace ohne Redis; beide Knöpfe,
    weil Anwender die Wahl brauchen.
14. **Formelsprache als Spezifikation mit Konformitätstabelle** (23.11.2026). `FORMULA_SPEC.md`, Konformitätsfälle
    als JSON gegen PHP-Auswertung und SQL-Übersetzung auf drei Datenbanken; PHP ist die Referenz, abweichendes SQL
    wird angepasst oder die Funktion für SQL gesperrt. *Warum:* dieselbe Formel als Feld und als Auswertungsspalte
    muss dasselbe ergeben; Zeilenrechte werden ein dritter Auswertungsweg.
15. **Larastan Level 5 mit schrumpfender Baseline** (23.11.2026). Start Level 5, Baseline für den Bestand, Test
    prüft, dass sie nur kleiner wird; Ziel Level 7 bis 1.0. *Warum:* bei KI-gestützter Entwicklung ist das Prüfen der
    Engpass; Level 6 hätte zu Beginn eine zu grosse Baseline erzeugt.
16. **Migrationen fortlaufend nummeriert, nicht zusammengefasst** (23.11.2026). `0001_01_01_0000NN_<name>.php`,
    eine Nummernfolge über `database/migrations` und `database/settings`; `make:migration` vergibt die Nummer. *Warum:*
    Datumspräfixe aus der Zukunft brachen die Reihenfolge; Zusammenfassen hätte bei drei Datenbanken und
    Daten-Migrationen mehr Risiko als Nutzen. *Folge:* Installationen vor 0.6.0 werden neu aufgesetzt (keine produktiven).
17. **`strict_types` über Pint** (23.11.2026). Regel `declare_strict_types` in `pint.json`, auch für die Base-Models.
    *Warum:* Reliese 1.x erlaubt keine eigene Vorlage.
18. **Änderungsprotokoll kürzen als Aufgabe, Löschkonzept eigenes Vorhaben** (23.11.2026). Aufgabenart
    `activity_prune` (Tage je Protokollname, Vorgabe 365, Anmeldungen 90), ab Werk inaktiv mit Hinweis auf dem
    Dashboard. *Warum:* das Protokoll wuchs unbegrenzt; Aufbewahrung je Tabelle braucht fachliche Entscheidungen je App.
19. **Arbeiten: eine Systemtabelle, wiederaufnehmbare Schritte, drei Treiber** (24.11.2026). `work_items` mit
    Parametern, Zustand (Cursor), Fortschritt, Heartbeat und Abbruchmarke; `prepare()` im ersten Schritt; das Budget
    gehört dem Treiber, der Schritt sieht `remaining()`; kein Status „hängt“ (der nächste Treiber übernimmt anhand des
    Heartbeats, ab drei Übernahmen ohne Fortschritt gilt die Arbeit als fehlgeschlagen); jeder Schritt läuft als die
    startende Person mit ihren simulierten Rollen. *Warum:* ein Modell statt je Feature ein eigenes; Export, Import,
    Dokumente, Datenstände, Designer und spätere Läufe, Postausgang und Sicherung bauen darauf.
20. **Schreibende Arbeiten: Schritt und Fortschritt in einer Transaktion** (24.11.2026). `WritesRecords` führt den
    Schritt in `RecordWriter::batch()` aus und speichert den Cursor in derselben Transaktion der Hauptverbindung.
    *Warum:* nach einem Abbruch darf kein Block doppelt oder halb geschrieben sein. *Restrisiko* wie Nr. 10: der Block
    läuft noch einmal.
21. **Import in Blöcken mit Rücknahme** (24.11.2026). Prüfphase über die ganze Datei, dann Blöcke mit eigener
    Transaktion; angelegte IDs werden festgehalten, `CleansUp::abort()` nimmt sie bei Fehler oder Abbruch zurück.
    *Warum:* eine Transaktion über alles hielte auf MySQL lange Sperren, eine Staging-Tabelle wäre mehr Aufwand;
    Verhalten bleibt „alles oder nichts“.
22. **Grenzen mit Vorgabe statt Verbot** (24.11.2026). Export 500'000 Zeilen, Import 100'000, Dokumente ohne
    Grenze, Datenstände 1'000'000; `0` hebt eine Grenze auf. *Warum:* Speicherplatz unter `storage/app/private/work`
    schützen, ohne Installationen mit eigenem Server zu beschränken.
23. **Treiber Queue nur auf Wunsch** (24.11.2026). Job `AdvanceWork` ist aktiv mit `WORK_DRIVER=queue` und einer
    Queue-Verbindung ausser `sync`; sonst treiben Browser und Scheduler. *Warum:* ein versehentlich konfigurierter
    Worker darf das Verhalten nicht ändern; wer einen Worker hat, bekommt kürzere Pausen und entlastet den Browser.
24. **Lesestellen-Inventur** (24.11.2026). Jede Lesestelle über `DynamicRecord::forTable()`/`forTableName()` steht in
    `tests/Fixtures/read-sites.json` mit Begründung und Einordnung `person`/`system`/`none`; Architekturtest 4.
    *Warum:* der Zeilenrechte-Scope (B-020) muss wissen, wo er greift und wo er ausdrücklich abgeschaltet wird; eine
    vergessene Stelle wäre ein Datenleck.
25. **Metadaten je Request einmal, Abfragebudget im Test** (26.11.2026). Tabellen samt Feldern, Details einer Tabelle,
    abhängige berechnete Felder, Dokumentvorlagen und die Spaltenauswahl der Person liest der Kern über den scoped
    Dienst `CustomTableLookup` (`byName()`, `remember()`); Speichern oder Löschen von `CustomTable`, `CustomField`,
    `ReportLink` oder `DocumentTemplate` leert ihn. Auch `CurrentApp` ist scoped. `QueryBudgetTest` legt eine
    Obergrenze der Abfragen für Seite und Klick der Master-Detail-Ansicht fest (Lager-Demo). *Warum:* auf dem Webspace
    kostet jede Abfrage eine Rundreise zum Datenbankrechner (Strato rund 2,2 ms); die Kaskade fragte dieselben
    Metadaten je Detailtabelle neu ab (B-150: Klick 58 → 32, Seite 101 → 47 Abfragen). *Folge:* wer Metadaten am
    Model vorbei schreibt (Query Builder), muss `CustomTableLookup::forget()` aufrufen; Datensätze werden bewusst
    nicht zwischengespeichert.
26. **Zähler der Nummernkreise neben den Daten** (26.11.2026, B-135). Feldtyp „Nummernkreis“: die Nummer vergibt die
    Vorher-Phase des `RecordWriter` beim Anlegen aus der Tabelle `saft_number_sequences` (Feld, Periode, Gruppe,
    letzter Wert; Primärschlüssel über die drei Spalten) im Namensraum `app_data`, gesperrt in derselben Transaktion
    wie der Datensatz; eine vergebene Nummer ändert kein Schreibweg mehr (Herkunft `import` und `seed` dürfen Nummern
    mitbringen und heben den Zähler an). Die Tabelle legt `NumberSequences::ensureTable()` mit dem ersten Feld dieses
    Typs an; das Präfix `saft_` ist für Designer-Tabellen gesperrt, `app-data:verify` übergeht es. *Warum:* auf der
    Hauptverbindung könnte ein Fehler zwischen den beiden Commits (Nr. 10) einen Datensatz mit Nummer, aber ohne
    erhöhten Zähler hinterlassen; danach scheiterte jede Vergabe an der Eindeutigkeit. Eine Migration ginge bei
    `migrate:fresh` mit dem Namensraum verloren. Eine fehlende Zählerzeile wird per Upsert angelegt statt nach einem
    `SELECT … FOR UPDATE`: dessen Lückensperre führte auf MySQL bei gleichzeitigem Anlegen zu Deadlocks.
    *Folge:* kein Fremdschlüssel auf `custom_fields`, `DynamicSchemaService` und das Zurücksetzen der Demo-Daten
    löschen Zähler selbst; `NumberSequenceConcurrencyTest` prüft parallele Prozesse auf allen drei Datenbanken.
    *Nachtrag N3 (26.11.2026):* Mit „Vergeben, wenn“ (`assign_when`, eine Formel ohne berechnete Felder und Summen)
    vergibt dieselbe Vorher-Phase die Nummer erst **nach** `RecordSaving` und vor den Formeln, beim ersten Speichern
    mit erfüllter Bedingung, auch beim Ändern – gleiche Sperre, gleiche Transaktion. Ein geändertes Muster hebt die
    Zähler auf die höchste vorhandene passende Nummer.
    *Nachtrag N4 (26.11.2026):* Mit einer Gruppe (`group_field`, ein aktives Pflichtfeld vom Typ Auswahl, und
    `group_codes`, Wert → Kurzzeichen) zählt die Zählerzeile je **Kurzzeichen** (Spalte `grp`), nicht je Wert: So kommt
    die Gruppe beim Zurücklesen aus der Nummer selbst (Import, Umstellen, Zählerstände), Wahlen mit gleichem Kurzzeichen
    teilen bewusst einen Zähler, und Doppel sind ausgeschlossen. Massgeblich ist die Gruppe zum Zeitpunkt der Vergabe;
    eine spätere Änderung lässt die Nummer stehen. Kurzzeichen entfernter Wahlen bleiben in den Optionen.
27. **Sammeländerung: Probelauf statt Sperre, Journal statt einer Transaktion** (27.11.2026, B-133). Die Arbeit
    `bulk_records` prüft zuerst alle ausgewählten Datensätze, indem sie sie je Block über `RecordWriter::trial()`
    wirklich speichert (alle Phasen, Plugin-Listener, Nummernkreise, Protokoll) und auf beiden Verbindungen
    zurückrollt (Sicherungspunkte; `afterCommit()`-Wirkungen verfallen). Erst wenn alle bestehen, schreibt sie in
    Blöcken mit eigener Transaktion, je Datensatz mit der Version aus der Prüfphase (optimistische Sperre, Nr. 13), und
    hält die alten Werte vor dem Commit im Journal im Ordner der Arbeit fest; scheitert ein Block oder bricht die
    Person ab, schreibt `CleansUp::abort()` die alten Werte der fertigen Blöcke ohne Plugin-Ereignisse zurück.
    Herkunft `bulk`, Kennung `run` = `bulk:<uuid>`. *Warum:* „alles oder nichts“ wie beim Import (Nr. 21), ohne eine
    Transaktion über tausende Datensätze mit langen Sperren auf MySQL; der Probelauf prüft auch Plugin-Regeln, die
    `RecordChecker` nicht kennt, und eine Sammeländerung bleibt kein Weg an den Regeln vorbei. *Restrisiko:* Wer
    zwischen Schreiben und Rücknahme einen Datensatz ändert, behält seinen Stand (Eintrag im Systemprotokoll); eine in
    der Schreibphase über „Vergeben, wenn“ vergebene Nummer bleibt (Lücke wie beim Löschen).
28. **Rückgängig: Kopf als Verzeichnis, Werte aus dem Protokoll, Rohwerte im Protokoll** (27.11.2026, B-133 S3). Jede
    erfolgreiche Sammelaktion (ändern, löschen, wiederherstellen, Rücknahme) legt in derselben Transaktion wie ihr
    letzter Block einen Kopf in `bulk_changes` an: Kennung `run`, App, Tabelle, Person, Art und Angaben je Feld,
    Schlüssel der geänderten Datensätze. Die alten Werte stehen nicht dort, sondern im Änderungsprotokoll (Nr. 12); die
    Rücknahme liest sie je Block über den Index `(subject_type, subject_id)` und filtert nach `run`. Sie ist selbst eine
    Arbeit `bulk_records` mit allen Prüfungen und Plugin-Ereignissen; Datensätze, bei denen ein Feld der Sammeländerung
    seither anders ist oder die eine Prüfung nicht mehr bestehen, bleiben und werden gemeldet (kein „alles oder
    nichts“). `DynamicRecord` protokolliert dafür **Rohwerte** wie in der Datenbank, alt und neu in derselben Form;
    Spatie gab neue Datumswerte bisher in UTC weiter. Die Aufgabe `activity_prune` löscht Köpfe mit derselben Frist.
    Fremde Sammelaktionen nimmt zurück, wer `activity_log.view` hat. *Warum:* Art und Angaben einer Sammeländerung
    stehen nicht im Protokoll und `work_items` werden aufgeräumt; eine Gruppierung über `properties->run` ginge ohne
    Index und sähe gescheiterte Läufe; eine Kopie der alten Werte wäre eine zweite Wahrheit. *Folge:* Ohne
    Änderungsprotokoll (`ACTIVITYLOG_ENABLED=false`) gibt es keine Rücknahme; Einträge von vor 0.8.1 mit UTC-Datum
    rechnet `LoggedValue` in die Zeitzone der Anwendung um (Voraussetzung: `APP_TIMEZONE` unverändert).

    *Nachtrag (15.12.2026, B-284, EdElling/SAFT-XT-planung#278):* Der Kopf und das Protokoll nennen Felder beim Namen
    von damals. Die Rücknahme ordnet sie über die Feldgeschichte dem heutigen Feld zu; ein umbenanntes Feld geht
    zurück, ein gelöschtes oder inaktives wird mit Grund genannt (Nr. 102).

29. **Sammelaktionen aus Plugins ohne Kopf, angebundene Tabellen ohne Sammeländerung** (27.11.2026, B-133 S4).
    `DataAction::BULK` (Plugin-API 1.11) ist eine Filament-`BulkAction` mit den ausgewählten Datensätzen; SAFT gibt nur
    den Rahmen vor (einfacher Schlüssel, nicht im Papierkorb-Filter, Obergrenze `APP_DATA_BULK_MAX`, Auswahl danach
    aufheben). Sie schreibt mit Herkunft `plugin`, ohne Kennung `run`, ohne Kopf in `bulk_changes` und ohne
    „Rückgängig“; Fachvorgänge über viele Datensätze laufen als Plugin-Arbeit (`Saft::startWork()`). Angebundene Tabellen
    bekommen keine Sammeländerung, wohl aber „Auswahl exportieren“. *Warum:* Plugin-Läufe schreiben in andere Tabellen,
    legen an und versenden; `bulk_changes` hängt an einer Tabelle und nimmt nur Feldwerte zurück. Den allgemeinen Kopf je
    Kennung mit Rücknahme entwirft das Laufprotokoll der Regel-Engine (B-142 R3b, RULES.md §8.7, AI_AGENTS.md V7); eine
    eigene Lösung wäre eine zweite. Bei angebundenen Tabellen rollt der Probelauf (Nr. 27) ohne Transaktionen (MyISAM)
    oder bei Triggern mit Wirkung nach aussen nicht zurück, Löschen ist endgültig, und Trigger verfälschen den Vergleich
    der Rücknahme. *Folge:* Plugin-Sammelaktionen sind nicht über „Letzte Sammeländerungen“ rücknehmbar (Handbücher);
    `DataTable::updateMany()` (B-179) und angebundene Tabellen (B-180) bleiben im Backlog.

30. **Verlauf lesbar, Protokoll technisch; Rückgängig je Eintrag als gewöhnliches Bearbeiten** (28.11.2026, B-174,
    B-173, HISTORY.md). Verlauf, Widgets und Änderungsprotokoll zeigen Einträge von Datensätzen mit Feldbezeichnungen und
    Werten wie in der Anwendung (`LoggedChanges`, verknüpfte Datensätze mit heutigem Namen, eine Abfrage je Zieltabelle,
    Lesestelle `scope: person`); gespeichert bleiben Rohwerte (Nr. 28). Ein Eintrag „geändert“ lässt sich je Feld
    zurücknehmen (`HistoryUndo`): wählbar sind aktive Formularfelder ohne berechnete, Nummernkreise, Dateien, nur lesbare
    und Schlüssel angebundener Tabellen; seither geänderte Felder sind nicht angehakt, schon zurückgesetzte grau
    (Vergleich mit `LoggedValue::same()`). Geschrieben wird mit `RecordChecker`, `RecordWriter`, Herkunft `ui`, der
    Version beim Öffnen und `WriteOptions::reverting()` → `properties.reverts`; ohne Kennung `run` und ohne Kopf. Recht:
    *Bearbeiten*, auch für Einträge anderer, angebundene Tabellen eingeschlossen. *Warum:* Eine Rücknahme ist fachlich
    ein Bearbeiten mit bekannten Werten; wer bearbeiten darf, könnte sie von Hand eintragen. Ein eigener Schreibweg oder
    ein Kopf wie bei der Sammeländerung brächte nichts, was die Prüfungen und die Version nicht schon sichern. *Folge:*
    Zurücknehmen lassen sich nur die letzten 25 Einträge im Verlauf; hat jemand inzwischen gespeichert, meldet SAFT es
    ohne „Trotzdem speichern“.

31. **Systemspalten mit Namen statt Feld-ID; Personen als ID in der Abfrage, Namen danach; ein Begriff von „leer“**
    (28.11.2026, B-158, B-183, EMPTY_FILTER_SYSTEM_FIELDS.md). Angelegt/geändert am und von sind keine Felder des
    Table-Designers. In der Definition einer Auswertung steht eine Systemspalte als `field: 0` mit `system:
    "created_at"` (Editor-Referenz `":created_at"`, App-Definition `field: null` mit `system`); es gibt sie an jeder
    Designer-Tabelle der Auswertung, nicht an angebundenen Tabellen und nicht hinter einer Schnittstelle. Die Abfrage
    liest, gruppiert und filtert bei „von“ die **Benutzer-ID**; die Namen setzt `ReportResult` danach über `UserNames`
    ein (einmal je Anfrage), in dieselbe Zuordnung Schlüssel → Anzeige wie bei Verknüpfungsfeldern. Gruppiert sortiert
    PHP ein vollständiges Ergebnis nach dem Namen, in einer Liste ist die Spalte nicht sortierbar. Filter der Art
    `person`: bestimmte Benutzer, leer, nicht leer und `is_me` (die ausführende Person); der App-Export lässt Filter mit
    Benutzer-IDs weg. „Leer“ bedeutet in den Filtern der Datenansicht (`EmptyFilter`) dasselbe wie `is_empty` der
    Auswertungen: NULL, bei Text, Nummernkreis und Auswahl auch Leertext; Pflichtfelder von Designer-Tabellen haben den
    Filter nicht. *Warum:* Die Benutzer liegen auf der Hauptverbindung, die Daten in `app_data` (Nr. 1, verschiedene
    Server erlaubt); eine Verknüpfung in der Abfrage wäre nicht portabel. Eine erfundene Feld-ID wäre an jeder Stelle,
    die Feld-IDs liest, ein Sonderfall ohne Namen. Dieselbe Bedeutung von „leer“ macht aus der Filterdefinition für
    Sprunglinks (AI_AGENTS.md V5) später einen reinen Übersetzer. *Folge:* Namen von Benutzern gehen nicht an den
    KI-Assistenten der Auswertungen; keine neue Lesestelle (Auswertungen lesen mit dem Query Builder), keine Migration,
    Plugin-API unverändert.

32. **Abgelaufene Sitzungen räumt eine System-Aufgabe auf, nicht Laravels Lotterie** (28.11.2026, B-177). Die
    Lotterie in `config/session.php` steht auf `[0, 100]`; die System-Aufgabe `sessions_prune` (stündlich, ab Werk
    eingeschaltet) löscht nach `SESSION_LIFETIME`. Beim Treiber `database` liest sie die IDs abgelaufener Sitzungen in
    Blöcken zu 500 und löscht über den Primärschlüssel (`id IN … AND last_activity <= ?`); ein Block mit Deadlock
    (`DatabaseErrorType::Concurrency`) wird bis zu dreimal wiederholt. Beim Treiber `file` ruft sie Laravels
    Aufräumen der Dateien auf; Treiber, deren Sitzungen selbst ablaufen (redis, memcached, cookie, array), melden
    „übersprungen“. *Warum:* Das Aufräumen der Lotterie (`DELETE … WHERE last_activity <= ?`) sperrt über den Index
    `last_activity` erst einen Bereich, das Schreiben einer Sitzung erst die Zeile; mit dieser umgekehrten Reihenfolge
    meldete MySQL/MariaDB gelegentlich einen Deadlock (SQLSTATE 40001), und eine beliebige Anfrage endete mit Fehler
    500 – abfangen liesse sich das nur in der aufräumenden, nicht in der schreibenden Anfrage. Gelöscht über den
    Primärschlüssel entsteht keine Bereichssperre, und abgelaufene Sitzungen schreibt niemand mehr. *Folge:* Ohne Cron
    bleiben abgelaufene Sitzungen liegen (harmlos, Laravel liest sie nicht mehr); keine neue `.env`-Variable, keine
    Lesestelle, Plugin-API unverändert. Ein Test mit parallelen Prozessen fehlt bewusst: Der Fehler trat zufällig auf,
    ein solcher Test wäre auch mit dem alten Weg meist grün.

33. **Sperre einer App im Schreibweg, mit Kennzeichen und Ablaufzeit** (28.11.2026, B-141 W1, BACKUP_RESTORE.md §4.2).
    Während einer App-Sicherung (Arbeit `app_backup`, Format `saft-appdata/1`) ist die App nur lesbar: `AppLock` setzt
    `apps.locked_kind`, `lock_token`, `locked_at` und `locked_until` mit dem Query Builder, aber erst, wenn keine Arbeit
    der App offen ist, die in ihre Tabellen schreibt (`WritesRecords`, ohne Datenstände). Die Vorher-Phase des
    `RecordWriter` liest die Sperre einmal je äusserstem Schreibvorgang mit `sharedLock()` auf der App-Zeile
    (`WriteContext::once()`); das Setzen ändert dieselbe Zeile und wartet so, bis laufende Schreibvorgänge committet
    sind. Abgelehnt wird mit `BusinessRuleException` (Code `apps.locked`), ebenso Strukturänderungen über
    `DynamicSchemaService`, neue schreibende Arbeiten in `WorkService` und Aufgaben der App (übersprungen). Das
    Kennzeichen steht im Zustand der Arbeit; jeder Schritt verlängert die Sperre um 10 Minuten, `CleansUp` hebt sie bei
    Fehler oder Abbruch auf, ohne Verlängerung verfällt sie, und die Sicherung scheitert dann, statt einen gemischten
    Stand zu liefern. *Warum:* Eine Arbeit läuft in Schritten verschiedener Prozesse, eine Lese-Transaktion über alle
    Schritte gibt es nicht (Nr. 19); eine Sperre nur in der Oberfläche liesse Plugins, Arbeiten und die Plugin-API durch;
    eine Bindung an die ID der Arbeit ginge nicht, weil `WorkStep` (Plugin-API) seine Arbeit nicht kennt, und eine
    Sperre ohne Ablauf bliebe nach einem abgebrochenen Prozess stehen. *Folge:* eine Abfrage mehr je Schreibvorgang
    (nicht je Lesen, `QueryBudgetTest` unberührt); Nachberechnen berechneter Felder (`RecordWriter::persist()`) prüft die
    Sperre nicht, berechnete Felder gehören nicht in die Sicherung; Plugin-API unverändert, Plugins sehen die Ablehnung
    als `BusinessRuleException`. Die Wiederherstellung (W2) erweitert die Sperre um „ganz gesperrt“.

34. **Wiederherstellen einer App gleicht ab, am RecordWriter vorbei, ohne Phasen** (28.11.2026, B-141 W2,
    BACKUP_RESTORE.md §6). Die Arbeit `app_restore` sperrt die App ganz (`AppLock` Art `restore`, auch Lesen:
    `DataAccess` und Auswertungen melden „Wiederherstellung läuft“), prüft bei festem Stand, sichert den aktuellen Stand
    (Art `before_restore`) und gleicht dann im Strom ab: die nach `id` sortierten JSON Lines der Sicherung gegen die nach
    `id` sortierte Tabelle, Felder über ihre uuid. `AppDataReconciler` schreibt Rohwerte mit dem Query Builder (`insert`,
    `update` je `id`, `whereIn('id')->delete()`) in der Transaktion, die der Runner für `WritesRecords` über
    `RecordWriter::batch()` öffnet, je Schritt in einem Sicherungspunkt: zuerst löschen (seit der Sicherung neu, damit
    eindeutige Werte frei sind), dann einfügen und ändern, dann Verknüpfungen innerhalb der App, dann `record_files`.
    Keine Vorgaben, keine Nummernvergabe, keine Plugin-Ereignisse, keine E-Mails, kein Protokoll je Datensatz; danach
    ein Eintrag je Tabelle (`data_restored`, Kennung `restore:<uuid>`), berechnete Felder neu berechnet, id-Zähler
    (`DdlDialect::ensureIdentityAtLeast()`) und Nummernkreise nur angehoben, Ereignis `AppDataRestored` nach dem
    Commit. Scheitert ein schreibender Schritt, spielt dieselbe Arbeit die Sicherung „vor Wiederherstellen“ mit
    demselben Verfahren wieder ein; scheitert auch das, bleibt die App gesperrt (`restore_failed`, `app:restore
    --recover`). *Warum:* Der Stand der Sicherung hat alle Prüfungen schon bestanden; Phasen würden Werte verändern
    (Vorgaben, Nummernkreise, Übernehmen) und Regeln und Benachrichtigungen auslösen, die auf den Zustand von damals
    schon reagiert haben. Abgleichen statt Ersetzen, weil `nullOnDelete` beim Löschen und Neuanlegen die Verweise
    anderer Apps leeren würde; Verweise von aussen auf Datensätze, die gelöscht würden, sind ein Hindernis, Verweise
    nach aussen auf fehlende Datensätze werden geleert. Keine Arbeitstabellen und kein Tausch per DDL (Entscheid 8 des
    Konzepts). *Folge:* Herkunft „Wiederherstellen“ ist der einzige Schreibweg ohne Phasen; Architekturtest 5 erlaubt
    rohes Schreiben in `app_data` nur im Schreibweg, in den Dialekten, den Seedern und an begründeten Ausnahmen
    (darunter `AppDataReconciler`); Rückgängig im Verlauf (Nr. 30) und bei Sammeländerungen (Nr. 28) ist für Einträge
    vor einer Wiederherstellung gesperrt; keine neue Lesestelle (gelesen wird mit dem Query Builder); Plugin-API 1.12;
    keine Migration.
35. **Rollen ohne App sind Profile; geschützt sind Super-Admin und Standardrolle** (05.12.2026, B-186,
    EdElling/SAFT-XT-planung#12; präzisiert Nr. 5). Eine Rolle gehört zu einer App oder zu keiner. Ohne App
    (`app_id` leer, `Role::isProfile()`) ist sie ein Profil: Sie gilt in allen Apps (`CurrentApp`, `AppPermissions`)
    und enthält nur app-übergreifende Rechte und Rechte von Plugins ohne App, keine Datenrechte, keine Einschränkungen
    der Zeilenrechte, keine ausgeblendeten Menüeinträge. Das Formular entfernt sie beim Speichern eines Profils
    (`Role::removeAppRightsFromProfile()`, mit Warnhinweis), Kopieren ohne Ziel-App übernimmt nur die Funktionsrechte.
    Ob eine Rolle Profil ist, entscheidet die App, nicht der Name; geschützt (nicht löschen, nicht umbenennen) sind nur
    `super-admin` und die eingestellte Standardrolle (`SystemObjects::protectedRoles()`), jede Rolle ist als
    Standardrolle wählbar. Im Model kommt eine Rolle ohne Angabe der App wie bisher zur einzigen App (Seeder, Plugins);
    wer ausdrücklich `app_id = null` übergibt (Formular, Kopieren), legt ein Profil an. *Warum:* mehrere
    Benutzerprofile neben `benutzer` (Dashboard, Widgets, Hilfe) ohne Umweg über eine App; Datenrechte in einem Profil
    gälten in jeder App und wären eine Rechteausweitung. *Folge:* `SystemObjects::roles()`/`isSystemRole()` entfallen;
    Auswahlen der Standardrolle und der SSO-Zuordnung zeigen die App hinter dem Namen; keine Migration, Plugin-API
    unverändert.
    *Nachtrag (05.12.2026, B-220, EdElling/SAFT-XT-planung#173):* In der Oberfläche getrennt: `RoleResource` zeigt nur
    Rollen mit App (App Pflicht, Auswahl ohne „System“), `ProfileResource` die Profile (Formular ohne App-Auswahl, nur
    zentrale Verwaltung, Menüeintrag `admin.access.profiles`). Ein Wechsel geht nur ausdrücklich: „Als Profil kopieren“
    (`copyAs($name, null)`) und „In Rolle einer App umwandeln“ (entfernt Systemrechte). Auswahlen von Rollen
    (Benutzerformular, Standardrolle, SSO-Zuordnung, „Ansicht als Rolle“) gliedern in „Profile“ und „Rollen“, diese mit
    der App in Klammern (`Role::groupedOptions()`). Datenmodell und Rechteprüfung unverändert.
36. **Sprachen aus einer Liste, eine Rückfallkette, offene Speicherung** (29.11.2026, EdElling/SAFT-XT-planung#78,
    I18N.md). Verfügbare Sprachen bringt ein SAFT-Release mit: Eintrag in `config/locales.php` (Formate, `bcp47`,
    Zahlenschreibweise beim Import, Name und Hinweis für die KI, Rückfall) und vollständige Texte in `lang/`, geprüft
    durch einen Test. Aktive Sprachen und Vorgabesprache sind App-Einstellungen. Fehlt ein Inhalt, gilt die Kette der
    Sprache, dann die Vorgabe, dann irgendeine (`AppLocale::chain()`); für Inhalte, Handbücher und KI dieselbe Regel,
    Oberflächentexte brauchen dank Vollständigkeit keine Kette. Übersetzbare Werte sind `{sprache: text}`; Sprachen,
    die eine Installation nicht kennt, bleiben erhalten. Systemmenüs werden über `menus.system_key` gefunden, ihre
    Texte stehen in `lang/*/menus.php`, gespeicherte Bezeichnungen überschreiben sie. Auswertungen werden übersetzbar,
    Rollen und Aufgaben bleiben einsprachig, Dokumentvorlagen je Sprache sind ein eigenes Vorhaben. Pflichtsprachen
    der Handbücher bleiben de, en, fr, it bzw. de, en; eine neue Sprache darf ohne Handbuch kommen. „Sprache ergänzen“
    übersetzt Inhalte mit KI als Vorschlag mit Durchsicht. Sortiert nach Sprache wird in PHP (`Collator`), nicht in der
    Datenbank. *Warum:* Eine neue Sprache soll ohne Code, Migration und Datenstruktur auskommen; heute gibt es drei
    Rückfallregeln, Sprachlisten in Konstanten und Menüs, die über ihren deutschen Text gefunden werden. *Folge:* Ab
    sofort keine neue Sprachliste im Code (immer `AppLocale`), keine Konstanten mit Übersetzungen, keine Suche über
    `label->de` (bestehende Systemmenüs bis E2 ausgenommen), neue übersetzbare Werte als `{sprache: text}` ohne Spalte
    und Formularfeld je Sprache, neue Menüs in Migrationen bis E2 mit Texten in allen verfügbaren Sprachen; diese
    Leitplanken stehen nur hier, andere Dokumente verweisen auf Nr. 36. Plugin-API 1.13 nennt keine feste Liste
    (`Saft::locales()`, `Manual::LANGUAGES` veraltet); `saft-app/1` bleibt, der Name genügt in einer Sprache. Etappen
    E1–E6 als Sub-Issues von #78.
    *Nachtrag (29.11.2026, Planung v0.12.0):* Plugin-API 1.13 geht an die Zeilenrechte (B-020 Z2, Nr. 37); die
    Verträge dieser Entscheidung (E3) kommen mit **1.14**.
    *Nachtrag (29.11.2026, Review I18N.md 13.2):* Einfache Texte (Wertelisten, Regelmeldungen, angebundene Tabellen)
    stellt E1 einmalig auf `{vorgabe: text}` um, bevor die Vorgabesprache änderbar wird; danach werden nur noch
    Objekte geschrieben, und ein Wechsel der Vorgabe ändert keine Bedeutung. `locales_active` wird einmalig mit den
    verfügbaren Sprachen gefüllt und ist nie leer; eine neue Sprache eines Releases wird ausdrücklich eingeschaltet.
    Die Sprache einer Person bestimmt an einem Ort `AppLocale::forUser()` (Mails, Benachrichtigungen, Arbeiten);
    `SetLocale` überspringt inaktive Kandidaten. Beim Speichern übersetzbarer Werte gilt eine Regel
    (`HasTranslatedAttributes`, `Translations::merge()`): gezeigte Sprachen ersetzen, nicht gezeigte bleiben (E3).
    *Nachtrag (05.12.2026, E3 umgesetzt, EdElling/SAFT-XT-planung#81):* `Translations::clean()` prüft nur die Form
    des Schlüssels (`Translations::LOCALE_PATTERN`), unbekannte Sprachen bleiben beim Speichern, Installieren und
    Exportieren (`app.source_locale` als Hinweis). Die Speicherregel gilt an zwei Orten und nirgends sonst:
    `HasTranslatedAttributes::setAttribute()` für Spalten, `Translations::merge()` für Teilbäume in JSON (Wertelisten
    über den Wert, Regelmeldungen über die Position der gespeicherten Regel). Plugin-API **1.14**: `Saft::locales()`,
    `defaultLocale()`, `localeChain()`, `MenuSuggestion::$groupKey`/`$subgroupKey`, `Manual::LANGUAGES` veraltet.
    Online-Hilfe und Plugin-Handbücher wählen die Datei über `AppLocale::chain()`. Leitplanke neu: Wer übersetzbare
    Werte speichert, ruft `Translations::clean()` und überlässt das Zusammenführen dem Trait bzw.
    `Translations::merge()`; kein Filter auf verfügbare oder aktive Sprachen beim Speichern.
    *Nachtrag (29.11.2026, E1 umgesetzt, EdElling/SAFT-XT-planung#79):* Aktive Sprachen (`locales_active`),
    Vorgabesprache (`locale_default`) und Zahlenformat in Dokumenten (`document_number_region`, null = wie die Sprache)
    sind App-Einstellungen; der scoped Halter `LocaleSettings` liest sie einmal je Request und fängt eine fehlende
    Tabelle ab. Die eine Regel „Kette, dann irgendeine“ ist `AppLocale::pick()`; `HasTranslatedAttributes` hängt sie
    über `normalizeLocale()` ein. Nur Wertelisten hatten einfache Texte (Migration 108). Der App-Name muss in einer
    Sprache vorhanden sein (aus E3 vorgezogen). `regions.CH` trägt `bcp47` und `number_format`, damit DOCX und Import
    ohne Abbildungen im Code auskommen.
    *Nachtrag (29.11.2026, E2 umgesetzt, EdElling/SAFT-XT-planung#80):* Systemmenüs tragen `menus.system_key`
    (`SystemMenus`, Texte in `lang/*/menus.php` unter `system`, Migration 109 ordnet den Bestand über Route bzw. ein
    letztes Mal über `label->de` zu und entfernt nur Texte, die den Literalen der alten Migrationen gleichen). Angezeigt
    wird je Sprache der gespeicherte Text, sonst der aus `lang/`; eine eigene Bezeichnung gilt nur in ihrer Sprache.
    Gruppen ohne Kennung (Plugins, Demos) findet `Menu::matchesLabel()` über eine Übereinstimmung in irgendeiner
    Sprache; sortiert wird in PHP (`Menu::sortByLabel()`). `saft-app/1` bekommt additiv `menus[].system_key`, der
    Export gibt die Texte aller verfügbaren Sprachen mit, der Installer behält nur Abweichungen. *Folge:* Neue Menüs in
    Migrationen nur mit `system_key` und ohne Texte (Text in `lang/*/menus.php`, `SystemMenusTest`); die Ausnahme
    „bestehende Systemmenüs bis E2“ entfällt, Architekturtest 6 prüft `label->de` in `app/` und `database/seeders`.
37. **Zeilenrechte als voreingestellter Scope, Ausnahmen aus der Inventur der Lesestellen** (29.11.2026, B-020,
    EdElling/SAFT-XT-planung#23, ROW_ACCESS.md). Einschränkungen je Rolle und Tabelle (Systemtabelle
    `row_restrictions`, *sehen* und *ändern*) liest der scoped Dienst `RowAccess` einmal je Request; mehrere Rollen
    verknüpft er mit Oder, eine Rolle mit Recht und ohne Einschränkung lässt alle zu. Durchgesetzt wird für Eloquent
    über den globalen Scope `RowAccessScope` an `DynamicRecord`, für Lesestellen mit dem Query Builder über
    `RowFilter::apply()` je Tabelle bzw. Alias (Auswertungen: Basis im `WHERE`, Joins in der `ON`-Bedingung). Aktiv
    ist er, sobald eine Person angemeldet ist, auch in Schritten ihrer Arbeiten und in Plugin-Listenern. Ausnahmen
    (`withoutRowAccess()`) sind genau die Lesestellen mit `scope: system` in `read-sites.json`; die Inventur bekommt
    einen Teil für Query-Builder-Lesestellen auf `app_data` und angebundenen Verbindungen, Architekturtest 4 prüft
    `system` ⇔ Ausnahme. Eine Einschränkung, die sich nicht übersetzen lässt, lässt nichts durch; ein Feld, das eine
    verwendet, ist nicht entfernbar. Pfade nur innerhalb einer Verbindung. `activity_log.view` bleibt das Recht auf
    das ganze Protokoll; freigegebene Tabellen lesen andere Apps bis Z5 ungefiltert; die Bezeichnung eines nicht
    sichtbaren verknüpften Datensatzes wird angezeigt, nicht verlinkt. *Warum:* Eine Einschränkung, die man an jeder
    Stelle einschalten muss, wird irgendwo vergessen; voreingestellt muss die Ausnahme begründet werden, und die
    Inventur aus Nr. 24 ist schon die Liste der Ausnahmen. Auswertungen lesen am Model vorbei (Nr. 31), ein Scope
    allein liesse sie offen. Filtern in PHP verfälschte Anzahl, Seiten und Summen. `activity_log` liegt auf der
    Hauptverbindung (Nr. 12) und lässt sich nicht nach Sichtbarkeit in `app_data` filtern. *Folge:* +1 Abfrage je
    Request (`QueryBudgetTest`); Plugin-API 1.13: `DataTable::query()`/`find()` gefiltert, solange `authorizing` an
    ist, auch direkte Abfragen über `DynamicRecord`; Fachlogik, die alle Datensätze braucht, nutzt
    `withoutAuthorization()`. Sicherheitstest je `person`-Lesestelle (Meta-Test), auf allen drei Datenbanken.
    „Ansicht als Rolle“ bekommt eine Person (`work_items.simulated_user_id`). Hingenommen und im Admin-Handbuch: Summen
    im Master, „Wert schon vergeben“ und die Löschsperre sehen auch nicht sichtbare Datensätze.
    *Nachtrag (29.11.2026, Review):* `withoutGlobalScopes()` ohne Argument entfernt auch den Zeilen-Scope und ist an
    `DynamicRecord`-Abfragen verboten (Architekturtest); erlaubt sind `withoutGlobalScope(SoftDeletingScope::class)` und
    `withoutRowAccess()`. `RowAccess` hält die Einschränkungen je Schlüssel aus Person, simulierten Rollen,
    simulierter Person und App, nicht einfach je Request; `WorkRunner::within()` wechselt den Schlüssel mit. Liest ein
    Plugin-Listener auf eine für die Person eingeschränkte Tabelle, steht einmal je Request, Plugin und Tabelle ein
    Hinweis im Systemprotokoll: Das gefilterte Ergebnis ist die sichere Voreinstellung, aber ein falsches Ergebnis
    statt einer Meldung, wenn Fachlogik alle Datensätze braucht (`withoutAuthorization()`). `read-sites.json` erlaubt
    mehrere Einordnungen je Datei mit Anzahl je `scope` (Liste `person`, Bezeichnung nicht sichtbarer verknüpfter
    Datensätze `system`).
    *Nachtrag (30.11.2026, Z2b umgesetzt, EdElling/SAFT-XT-planung#89):* `withoutRowAccess()` ist ein lokaler Scope am
    Model (typisiert für Larastan). Ohne Recht *sehen* auf die Tabelle filtert der Scope nicht (`RowAccess::forScope()`,
    Z2b-i): Das Tabellenrecht prüfen wie bisher die Einstiegsstellen, Zeilenrechte schränken nur Rollen mit dem Recht ein
    – sonst fände z. B. die Auswahl einer Verknüpfung nichts mehr, wenn die Rolle die Zieltabelle nicht sehen darf;
    `master()` bleibt streng. Architekturtest 4 vergleicht je Datei die Aufrufe von `withoutRowAccess()` mit der Summe
    der `system`-Stellen, Architekturtest 7 verbietet zusätzlich `newQueryWithoutScopes()` ausserhalb des Models (dort
    nur die Versionsprüfung des Writers, die Phase in Z3a prüft das Recht selbst). Angebundene Tabellen ohne Schlüssel
    können eingeschränkt werden („keine“ wird zu `0 = 1` über irgendeine Spalte, Z2b-a′). Ein nicht vorhandener oder
    nicht sichtbarer Datensatz in `?sel=` ergibt beim Aufruf über die Adresse 404, beides gleich (Z2b-d). Die +1
    Abfrage je Request gilt für jede Person mit Rollen, auch ohne Einschränkung; der Messfall mit 50 000 Datensätzen
    und zwei Rollen mit Pfaden kostet auf allen drei Datenbanken rund 20–25 ms, `whereExists` je Rolle ist nicht nötig.
    *Nachtrag (30.11.2026, Z2c Teil A umgesetzt, EdElling/SAFT-XT-planung#90):* `RowFilter::apply($query, $table,
    $alias)` ist das Gegenstück zum Scope für den Query Builder, mit derselben Regel (`forScope()`). Auswertungen rufen
    es in `ReportQuery::current()` je Alias auf (Basis im `WHERE`, Joins in der `ON`-Bedingung); ausgenommen sind
    Tabellen hinter einer Schnittstelle (bis Z5 ungefiltert) und der Join, der nur die Bezeichnung eines
    Verknüpfungsfelds holt – er ist jetzt immer ein eigener Join, damit die Bezeichnung wie in der Liste bleibt.
    **Abweichung vom Entscheid 29.11. zu Datenständen:** Pfade und `master()` in der Einschränkung einer angebundenen
    Tabelle gehen nicht auf den lebenden Master, sondern auf seinen Datenstand (derselbe wie in der Auswertung, sonst
    der neueste; ohne Stand nicht erfüllt), weil der Master auf einer anderen Verbindung liegt als die Kopie in
    `app_data` (`SnapshotSources`, Z2c-c). Fehlt eine Spalte im Datenstand, lässt die Einschränkung für ihre Rolle nichts
    durch (Z2c-d). `read-sites.json` hat einen Teil `query_builder`; Architekturtest 8 prüft `person` ⇔
    `RowFilter::apply()`, Architekturtest 4 zählt auch `forMorphType()` (Subjekt eines Protokolleintrags, `person`).
    *Nachtrag (30.11.2026, Z2c umgesetzt, EdElling/SAFT-XT-planung#90):* Plugin-API 1.13: `DataTable::records()` ist
    die eine Lesestelle der Plugin-API (gefiltert, solange die Rechteprüfung an ist, sonst `withoutRowAccess()`); ein
    nicht sichtbarer Schlüssel ist für `update`, `delete`, `version` und die Dateimethoden „nicht gefunden“. Der Hinweis
    bei Listenern kommt aus dem scoped `PluginListenerScope` (Stapel der Plugin-IDs, `PluginRegistry::listen()`), den
    `RowAccessScope` fragt, wenn die Regel nicht „alle“ ist – einmal je Plugin und Tabelle, ohne weitere Abfrage. Der
    Meta-Test ist eine eigene Unit-Klasse (`ReadSiteCoverageTest`, Attribut `#[CoversReadSite]`), kein Architekturtest:
    Architekturtests prüfen den App-Code, der Meta-Test die Tests. Alle `person`-Lesestellen waren nach Z2b schon
    gefiltert; Teil B brachte nur ihre Sicherheitstests. Die Seiten des Beispiel-Plugins Musikschule-Planung lesen bis
    EdElling/SAFT-XT-planung#138 weiter ohne Zeilenrechte (Kommentar im Code).
    *Nachtrag (30.11.2026, Z2d umgesetzt, EdElling/SAFT-XT-planung#91):* Die Einschränkung *sehen* ist im
    Rollenformular je Tabelle der App formulierbar (`RowRestrictionFields`: Formeleingabe wie im Table-Designer, Kurzwahl
    `master(…)`, Zusammenfassung in Worten aus `RowFilterSummary`, Zähler zur Probe aus `RowRestrictionProbe` über
    `RowAccess::ruleForPerson()` – die eine Regel für eine andere Person, zwei `system`-Lesestellen –, Hinweise bei
    Feldern ohne Index und bei `activity_log.view`). Die Datenansicht und jede eingeschränkte Detailtabelle zeigen
    „Eingeschränkte Ansicht (Rolle …)“ aus `RowAccess::restrictingRoles()` ohne weitere Abfrage. „Ansicht als Rolle
    und Person“: `RoleSimulation` trägt die Person (`saft.simulated_user`, `work_items.simulated_user_id`, Migration
    111) durch Request und Arbeiten; der Schlüssel von `RowAccess` hat sie als dritten Teil, `user()` ist unter der
    Ansicht die gewählte Person, sonst leer. `Role::copyAs()` kopiert die Einschränkungen mit. Plugin-API bleibt 1.13.
38. **Einschränkung als dritter Auswertungsweg der Formelsprache** (29.11.2026, B-020, ROW_ACCESS.md §4.2). Der
    `RowFilterCompiler` übersetzt den JSON-Baum einer Formel in Aufrufe des Query Builders: Felder, Systemspalten,
    Vergleiche, `and`/`or`, leer, Pfade über mehrere Ebenen als `whereIn(fk, Unterabfrage)`, `exists()` als
    `whereExists`; Werte der Person (`user()`, später `me()`, Knotenlisten) als feste Werte. Kein Raw-SQL, kein
    Dialekt-Code. FORMULA_SPEC bekommt den Kontext „Zeilenrecht“ in der Funktionsmatrix mit Leer-Regel und
    Konformitätsfällen auf drei Datenbanken; der `FormulaCheck` lässt nur diese Teilmenge zu. `user()` gibt es nur im
    Kontext Zeilenrecht (später Regel), nicht in berechneten Feldern. Der Parser lernt Pfade über mehrere Ebenen,
    erlaubt vorerst nur in diesem Kontext. *Warum:* dieselbe Sprache wie Formeln, Regeln und Nummernkreise (Nr. 14);
    der Query Builder hält die Übersetzung portabel; ein gespeicherter berechneter Wert darf nicht davon abhängen, wer
    gespeichert hat. *Folge:* Summen, Textfunktionen mit Dialektunterschieden, Plugin-Funktionen und Pfade über
    Verbindungen sind in Einschränkungen nicht erlaubt.
    *Nachtrag (29.11.2026, Review):* Der JSON-Baum einer Einschränkung verweist auf Felder über ihre ID; den
    Formeltext erzeugt der `Printer` beim Anzeigen. Umbenennen kostet damit nichts, auch über Pfade und `exists`;
    Typwechsel und Deaktivieren eines verwendeten Feldes sind gesperrt wie das Entfernen. Unterabfragen in Pfaden lesen
    mit Papierkorb (die Zuordnung besteht weiter), nur die gefilterte Tabelle beachtet `deleted_at`. Neu „wie
    Master-Tabelle“: Eine Detailtabelle übernimmt die Einschränkung ihres Masters über die Verknüpfung
    (`whereIn(fk, gefilterter Master)`), statt den Pfad als eigene Formel zu wiederholen.
    *Nachtrag (30.11.2026, Z2a umgesetzt, EdElling/SAFT-XT-planung#88):* `row_restrictions` (Migration 110) mit
    `view_filter`/`change_filter` (nicht `view`, reserviertes Wort in MySQL), Model `RowRestriction` mit Protokoll; ein
    leerer Baum heisst keine Einschränkung, sind beide leer, entfällt die Zeile. `RowFilterAnalyzer` prüft die
    Teilmenge (FORMULA_SPEC Abschnitt 13), `RowFilterTree` hält den Baum mit Feld-IDs, `RowFilterCompiler::prepare()`
    löst ihn gegen die Metadaten auf und liefert eine Bedingung für den Query Builder. Gegenüber dem Konzept: **keine
    Nummernkreise** (Text, Kollation), **keine festen IDs** von Benutzern und Datensätzen (gelten nur in einer
    Installation; Personen nur mit `user()`, Verknüpfungen nur als Pfad, `master()` oder `isblank()`), **kein Feld gegen
    Feld**, Leer nur als `isblank(x)` (`= ''` ist nach der Leer-Regel immer 0), Auswahlwerte gleich geschrieben wie
    gespeichert, Datumswerte als `'JJJJ-MM-TT'`. `exists(kind, bedingung[, verknüpfung])` mit der Verknüpfung als
    drittem Wert. Kreise über `master()` zählen auch über `exists()` (die Kind-Datensätze entscheiden über die
    Sichtbarkeit). `RowAccess` (scoped) liefert die `RowRule` je Tabelle und Aktion; der Schlüssel aus Person,
    simulierten Rollen, simulierter Person und App wird bei jedem Aufruf aus dem Zustand gebildet, darum wechselt er mit
    `WorkRunner::within()` ohne Änderung dort. Ohne Person alle (Scope aus), direkte Rechte am Benutzer wie eine Rolle
    ohne Einschränkung, eine ungültige Einschränkung sperrt nur ihre Rolle. Geleert beim Speichern einer Rolle, einer
    Einschränkung und mit `CustomTableLookup::forget()`. `RowRestrictionUsages` sperrt Entfernen, Deaktivieren,
    Typwechsel und das Ziel einer Verknüpfung verwendeter Felder sowie das Löschen einer Tabelle, die eine andere in
    `exists()` nennt; Reiter „Verwendet in“ mit Bereich „Einschränkung“. Benutzer-Felder bleiben in Feldformeln
    gesperrt. Noch ohne Wirkung auf Lesestellen und Schreibweg; keine neue Lesestelle, Plugin-API unverändert.
39. **Ändern, Anlegen und Löschen prüft eine Phase im RecordWriter** (29.11.2026, B-020 Z3, ROW_ACCESS.md §6.1). Die
    Phase „Zeilenrecht“ prüft vorher (Ändern, Löschen, Wiederherstellen, direkt nach „nur lesbar?“ und der
    App-Sperre) den gespeicherten Stand und nachher (Anlegen, Ändern, direkt nach dem Schreiben, vor den Summen) den
    neuen Stand, je mit einer Abfrage `whereKey(id)` und der Einschränkung in der Transaktion; geänderte
    Verknüpfungen müssen auf sichtbare Datensätze zeigen. Ablehnung als `BusinessRuleException` (Codes
    `row_access.denied`, `row_access.left_view`). Die Phase gilt für Herkunft im Namen einer Person; ausgenommen sind
    verschachtelte Schreibvorgänge der Phasen, System-Herkünfte und `WriteOptions::withoutRowAccess()` (Plugin-API
    nach `withoutAuthorization()`). *Warum:* Der Writer ist der einzige Schreibweg (Nr. 11); Import, Sammeländerung
    (Probelauf), Rückgängig und Plugins bekommen die Prüfung ohne eigenen Mechanismus. Die Abfrage prüft genau das,
    was auch das Lesen filtert, statt die Formel ein zweites Mal in PHP auszuwerten. Eine Person kann einen Datensatz
    nicht aus ihrer Sicht schieben; Übergaben macht eine Rolle ohne Einschränkung. *Folge:* +1–2 Abfragen je
    Schreibvorgang, +1 je geänderter Verknüpfung; Import scheitert blockweise mit Rücknahme (Nr. 21); Plugin-API ohne
    neue Signatur.
    *Nachtrag (29.11.2026, Review):* Klammerung: Je Rolle gilt *sehen* ∧ *ändern*; verknüpft mit Oder werden nur
    die Rollen mit dem jeweiligen Recht, getrennt für `update` und `delete`. Test in Z3a.
    *Nachtrag (30.11.2026, Z3a umgesetzt, EdElling/SAFT-XT-planung#92):* Die Phase ist `RowWriteGuard`, die Regel
    `RowAccess::forWrite()`: Hat die Person das Recht der Aktion gar nicht, filtert die Phase nicht – wie beim Lesen
    (Z2b-i) prüfen das Tabellenrecht die Einstiegsstellen, nicht der Writer. Wiederherstellen prüft wie Ändern,
    endgültiges Löschen wie Löschen. Das Verknüpfungsziel folgt der Sicht der Auswahl (`forScope()` der Zieltabelle,
    Code `row_access.target_hidden`), beim Kopieren nicht (die Kopie übernimmt die ID des Originals). Ohne eindeutigen
    Schlüssel und mit Einschränkung wird abgelehnt. Geprüft wird jede Herkunft mit angemeldeter Person ausser
    `recompute`, `seed` und `numbering`; die Option heisst `WriteOptions::withoutRowAccessCheck()` (nicht
    `withoutRowAccess()`, das Architekturtest 4 als Lesestelle zählt) und wird über `nested()` vererbt. Gesetzt wird sie
    für Summen im Master, die Rücknahme eines Imports und `DataTable` nach `withoutAuthorization()`. Ist die Regel
    „alle“, kostet die Phase keine Abfrage.
    *Nachtrag (01.12.2026, Z3b umgesetzt, EdElling/SAFT-XT-planung#93):* Die Einschränkung *ändern* steht im
    Rollenformular als zweites Feld „Ändern und Löschen nur, wenn …“ je Tabelle mit einem Recht *Anlegen*,
    *Bearbeiten* oder *Löschen*; Zusammenfassung und Zähler zur Probe („Davon änderbar“) decken beide Bäume ab, die
    App-Definition trägt sie als `row_access[].change`. Die Knöpfe Bearbeiten, Löschen und Wiederherstellen zeigt
    `ChangeableRecords` nur bei Datensätzen der Regel `forWrite()`: ohne Abfrage, wenn die Regel „alle“ ist oder
    `RowAccess::changesAllVisible()` gilt (jede Rolle mit *sehen* hat das Recht der Aktion ohne Einschränkung
    *ändern* – die Liste zeigt dann nur Änderbares); sonst **eine** Abfrage je Seite über die Schlüssel der geladenen
    Seite, gemerkt je `writeSignature()`, damit Bearbeiten und Löschen sie teilen, wenn dieselben Rollen beide Rechte
    haben. *Warum:* Ein Knopf, der nach dem Klick nur eine Ablehnung bringt, verwirrt; die Phase bleibt die Prüfung,
    die Knöpfe sind Komfort. Eine Abfrage je Zeile wäre bei 100 Zeilen nicht tragbar. *Folge:* +1 Abfrage je Seite nur
    mit Einschränkung *ändern* (`RowAccessButtonsTest`), eine Lesestelle `system`.
    *Nachtrag P1a.2* (06.12.2026, B-142, EdElling/SAFT-XT-planung#176): Ein freigegebener Lauf schreibt mit der
    Herkunft `process` als Akteur **deklarierte Wirkung** (Nr. 49). `WriteOptions::process($lauf, true)` schaltet für
    ihn die Phase Zeilenrecht ab, weil die Rechte aus der Freigabe kommen und nicht von der startenden Person;
    Tabellenrecht und Freigabe prüft der Befehl gegen die Deklaration. Nur der `ProcessRunner` darf so handeln
    (`ArchitectureTest::test_only_the_process_runner_acts_with_a_declared_effect`). Handelt ein Befehl ad hoc im Namen
    einer Person (`Saft::command()`, später der Assistent), gilt die Phase unverändert. Prüfregeln, Pflichtfelder und
    Plugin-Ereignisse gelten auch für Läufe.
40. **Feldtyp „Benutzer“ wie die Personen-Systemspalten; Mindestversion in der App-Definition** (29.11.2026, B-020
    Z1, ROW_ACCESS.md §4.3, §10). Ein Benutzer-Feld speichert die Benutzer-ID als Ganzzahl mit Index, ohne
    Fremdschlüssel und ohne Join; Namen setzt `UserNames` nach der Abfrage ein (Nr. 31), Import über die E-Mail,
    Export mit dem Namen, Vorgabe „ich“, Filter wie bei den Systemspalten. `created_by`/`updated_by` bleiben
    unveränderlich und sagen, wer geschrieben hat; das Benutzer-Feld sagt, wem der Datensatz gehört. `saft-app/1`
    bleibt und wird additiv: Feldtyp `user` (nie Werte), `roles[].row_access` mit Feldern über ihre uuid,
    `app.saft_min` als kleinste SAFT-Version; eine geänderte Einschränkung gilt beim Aktualisieren als heikel.
    *Warum:* `users` liegt auf der Hauptverbindung, die Daten in `app_data` (Nr. 1). Die Systemspalten taugen nicht
    zur Zuordnung: Kurse legt das Sekretariat an, Verantwortliche wechseln, Import und Sammeländerung setzen die
    ausführende Person ein. Ohne Mindestversion verlöre eine ältere Installation die Einschränkungen einer Definition
    stillschweigend. *Folge:* Wird ein Benutzer gelöscht, bleibt die ID („gelöschter Benutzer“); ab 0.12 lehnt der
    Validator Definitionen mit höherer `saft_min` ab. Bäume (Z6) speichern den Knoten ebenso in einer eigenen Spalte je
    Baum, nicht in JSON.
    *Nachtrag (29.11.2026, Review):* Zur Auswahl stehen nur aktive Benutzer mit einer Rolle der App der Tabelle
    (Nr. 5); ein gespeicherter Wert ausserhalb wird weiter angezeigt. Der Filter der Systemspalten bleibt wie bisher.
    *Nachtrag (29.11.2026, Z1a umgesetzt, EdElling/SAFT-XT-planung#86):* Feldtyp `user` als `unsignedBigInteger` mit
    Index `cf_<id>_idx` über `CustomField::needsIndex()`, nie eindeutig, nicht sortierbar, durchsuchbar über die Namen
    (`UserNames::idsMatching()`); kein Typwechsel zu oder von `user`, auch nicht bei leerer Spalte. Die Vorbelegung
    „ich“ (`prefill_me`, `MeDefault`) setzt `WritePhases` beim Anlegen nach „Übernehmen aus“ in ein leeres Feld, für
    jede Herkunft mit angemeldeter Person; das Formular zeigt sie vor. „Übernehmen aus“ geht nur aus einem anderen
    Benutzer-Feld und schliesst `prefill_me` aus. Wählbar (`UserChoices`) sind die aktiven Benutzer mit einer Rolle der
    App **und die angemeldete Person**, weil der Schreibweg sie ohnehin einsetzt; Prüfung im Formular, im Schreibweg
    erst mit Z1b. `UserNames::name()` zeigt Gelöschte als „gelöschter Benutzer (#5)“, auch bei den Systemspalten. Der
    Eintrag „(ich)“ (`EmptyFilter::ME`) gilt in den Filtern der Benutzer-Felder **und** der Systemspalten „angelegt/
    geändert von“. Excel- und CSV-Export zeigen schon den Namen; Import-Zuordnung, Auswertungen und Dokumentfelder
    lassen Benutzer-Felder bis Z1b aus, Formeln lehnen sie ab (bis Z2a). Keine Migration, keine neue Lesestelle,
    Plugin-API unverändert (`FieldType` steht nicht im `ApiManifest`).
    *Nachtrag (30.11.2026, Z1b umgesetzt, EdElling/SAFT-XT-planung#87):* Ein Begriff „Person“:
    `SystemFields::isPerson()` gilt für die Systemspalten und Benutzer-Felder; Auswertungen (Art `person`, Namen nach der
    Abfrage, Gruppen nach Namen, Listen nicht danach sortierbar, Filter bestimmte/`is_me`/leer), Export und Beschreibung
    gehen denselben Weg, der KI-Assistent bekommt den Typ, nie Namen. Import über die E-Mail, sonst „Name (E-Mail)“ oder
    den eindeutigen Namen, nur unter den wählbaren Benutzern des Formulars (`UserChoices::candidates()`); ein Export
    lässt sich so wieder importieren, ein inaktiver oder gelöschter Benutzer nicht. `RecordChecker` verlangt mit
    `references` (Plugin-API, Sammeländerung, Rückgängig) für einen geänderten Wert einen vorhandenen Benutzer, ohne Rolle
    der App; `hasDefault()` kennt `prefill_me` bei angemeldeter Person. Dokumente: `{{feld}}` Name, `{{feld.email}}`
    E-Mail (`UserValue`). App-Definition: Filter auf bestimmte Benutzer entfallen, `app.saft_min = 0.12.0` nur mit
    Benutzer-Feldern; der Validator vergleicht mit `max(saft.version, AppDefinition::SAFT_MIN_USER_FIELDS)`, damit eigene
    Exporte vor dem Nachführen von `saft.version` gültig sind. KI: Typ `user` im Vorschlagsschema ohne Vorbelegung (keine
    weitere Eigenschaft wegen der Grenze der Grammatik). Sicherung: `user` als Ganzzahl; Wiederherstellen ohne
    Vorbelegung (Nr. 34). Keine Migration, keine neue Lesestelle, Plugin-API unverändert.
    *Nachtrag (30.11.2026, Z2d umgesetzt, EdElling/SAFT-XT-planung#91):* `roles[].row_access = [{table, view,
    formula}]` in `saft-app/1`: Tabelle über ihre uuid, der Baum *sehen* mit `field_key`, `path_keys`, `master_key`,
    `exists.table_key`/`via_key` statt IDs (`RowFilterKeys`), der Formeltext nur zur Lesbarkeit; `app.saft_min =
    0.12.0`, sobald eine Rolle Einschränkungen hat. Der Validator prüft die Schlüssel gegen die Definition,
    `AppInstaller::rowRestrictions()` übersetzt sie in IDs und kompiliert den Baum gegen die angelegte Tabelle neu – ein
    ungültiger Baum bricht die Installation ab, sonst sähe die Rolle stillschweigend alles; eine Kopie setzt die
    Schlüssel über die Abbildung aus `newKeys()` um. Im Änderungsplan ist ein geändertes `row_access` heikel, der
    Ausführer ersetzt den Stand der Rolle.
41. **Text in Einschränkungen ohne Gross-/Kleinschreibung, über den Dialekt** (01.12.2026, B-020 Z3c,
    EdElling/SAFT-XT-planung#139, ROW_ACCESS.md §4.2, FORMULA_SPEC §13). Einzeiliger Text und Nummernkreis sind in
    Einschränkungen erlaubt, nur mit `=` und `<>`. Verglichen wird ohne Unterscheidung von Gross- und
    Kleinschreibung, sonst genau (Akzente, Leerzeichen am Ende, ß ≠ ss), auf allen Datenbanken gleich:
    `QueryDialect::whereTextEquals()` – PostgreSQL `lower()` auf beiden Seiten, MySQL und MariaDB `LOWER()` und
    Vergleich als Bytes, weil die Kollation der Spalte sonst Akzente und Leerzeichen am Ende übergeht. Ein leerer Text
    gilt wie bei Auswahlfeldern als leer. Das ersetzt „keine Text- und Nummernkreisfelder“ aus dem Nachtrag zu Nr. 38
    (Z2a-a, Z2a-a′). *Warum:* Einschränkungen nennen oft die Bezeichnung einer Schlüsseltabelle
    (`kursart.bezeichnung = 'Einzel 45'`); ohne Text müsste man auf die Verknüpfung über feste IDs ausweichen, die
    Z2a-k ausschliesst. Ohne Gross-/Kleinschreibung trifft die Bedingung, was Anwender erwarten; genau im Übrigen,
    damit PostgreSQL, MySQL und MariaDB dieselben Datensätze liefern. *Folge:* Raw-SQL für den Vergleich steht in
    `Reports/Dialects` (Nr. 3); ein neuer Dialekt muss `whereTextEquals()` liefern und die Konformitätsfälle bestehen.
    In Feld-, Auswertungs- und Sammeländerungskontext bleibt `=` auf Text genau – Konformitätsfälle, die sich nur in
    der Schreibweise unterscheiden, laufen nur im Kontext `row`. Textvergleiche nutzen keinen Index (Hinweis im
    Rollenformular); ein Wert, den kein Datensatz hat, ergibt den Hinweis „Schreibweise prüfen“ (`RowFilterTextCheck`,
    Lesestelle `system`), keinen Fehler, weil eine App bei der Installation noch keine Daten hat.
42. **Heute kommt aus PHP, nie aus der Datenbank** (01.12.2026, B-184, EdElling/SAFT-XT-planung#17, FORMULA_SPEC §14).
    `today()` ist das Datum in der Zeitzone der Anwendung (`APP_TIMEZONE`). Auswertungen setzen es je Ausführung als
    festes Literal in die Abfrage (`QueryDialect::dateLiteral()`), nie `CURRENT_DATE`; die Sammeländerung legt es beim
    Start in den Parametern der Arbeit fest. `days_between(a, b)` zählt Kalendertage (nur das Datum), in SQL über
    `QueryDialect::daysBetween()` (PostgreSQL Differenz zweier `date`, MySQL und MariaDB `DATEDIFF`). In berechneten
    Feldern und in der Bedingung eines Nummernkreises ist `today()` gesperrt, `days_between` erlaubt. Eine berechnete
    Listenspalte einer Auswertung lässt sich filtern (Zahl-Vergleiche auf den gerundeten Wert). *Warum:* Die
    Sitzungszeitzone der Datenbank weicht oft von der Anwendung ab (UTC beim Webhoster); Datums- und Zeitfelder sind ohne
    Zeitzone in der Zeit der Anwendung gespeichert, mit `CURRENT_DATE` gälte nach Mitternacht das falsche Datum, und
    Tests könnten die Uhr nicht anhalten. Ein gespeichertes Ergebnis mit `today()` stimmte ab dem nächsten Tag nicht mehr;
    eine nächtliche Nachberechnung schriebe jede Nacht Versionen und Protokolleinträge und wäre bis zum Lauf trotzdem
    veraltet. *Folge:* Neue Dialekte liefern `dateLiteral()` und `daysBetween()` und bestehen die Datumsfälle der
    Konformitätstabelle; wer `now()` baut (B-167), folgt derselben Regel. „Überfällig“ ist eine Auswertung mit gefilterter
    berechneter Spalte, kein gespeichertes Feld. Keine Migration, keine neue Lesestelle, Plugin-API unverändert (die Namen
    `days_between` und `today` sind für Plugin-Funktionen gesperrt).
43. **Formeln haben einen Ergebnistyp: Zahl oder Datum** (01.12.2026, B-167, EdElling/SAFT-XT-planung#69,
    FORMULA_SPEC §4 und §14). Der `FormulaAnalyzer` bestimmt für jede Formel den Typ *Zahl*, *Datum* oder *Datum und
    Uhrzeit* und vermerkt ihn im gespeicherten Baum (`'type'` an Knoten mit Datumswert); `ReportExpression::type()` tut
    dasselbe für Auswertungen. Ein Datum ist in PHP Text `JJJJ-MM-TT[ HH:MM:SS]` und vergleicht sich als Text. Neu sind
    `add_days(datum, n)` (n kaufmännisch gerundet, Uhrzeit bleibt, leer ausserhalb 1000–9999) und `now()`, das wie
    `today()` nach Nr. 42 aus PHP kommt; `min`, `max`, `coalesce` und `if` nehmen Werte eines Typs, Zusammenfassungen
    `min`/`max` gehen über Datumsfelder. Das Ziel bestimmt, was passt: Ergebnisart eines berechneten Felds (neu *Datum*,
    *Datum und Uhrzeit*), Feldtyp in der Sammeländerung, Zahl in der Kennzahl aus Werten und in der Bedingung eines
    Nummernkreises; eine Formel mit Uhrzeit in ein Datum ist ein Fehler, kein Abschneiden. Wechselt die Ergebnisart eines
    berechneten Felds zwischen Zahl und Datum, legt `DynamicSchemaService` die Spalte neu an und rechnet neu. Auswertungen
    filtern eine Spalte mit Ergebnis Datum wie ein Datumsfeld; Zeiträume relativ zu heute (bis/ab heute, Wochen, nächster
    Monat/nächstes Jahr, nächste N Tage) sind Filter, die bei jeder Ausführung aus PHP gelten. *Warum:* Fälligkeiten,
    Fristen und „erste bis letzte Lektion“ sind Datumsrechnungen; ohne Typ wäre jede Stelle (Speichern, SQL, Anzeige,
    Filter) auf Raten angewiesen, und ein still abgeschnittenes Datum oder ein fest eingesetztes Tagesdatum in einer
    gespeicherten Auswertung wäre ein unsichtbarer Fehler. *Folge:* Neue Dialekte liefern zusätzlich `dateTimeLiteral()`
    und `addDays()` und bestehen die Fälle mit `type` der Konformitätstabelle. Text als Ergebnis (B-203) baut auf dem
    Typvermerk auf. Keine Migration (die Ergebnisart steht in den Optionen), keine neue Lesestelle, Plugin-API
    unverändert (die Namen `add_days` und `now` sind für Plugin-Funktionen gesperrt).
    *Nachtrag (04.12.2026, B-206, EdElling/SAFT-XT-planung#154):* Tabellen-Assistent und KI-App-Designer schlagen
    berechnete Felder mit Ergebnis Datum vor. Im Vorschlagsschema ist die Ergebnisart keine neue Eigenschaft (Grenze
    der Grammatik des Anbieters, wie Nr. 40 Nachtrag Z1b), sondern zwei weitere Werte des Typs, `computed_date` und
    `computed_datetime`; `TableProposalSchema::toFormField()` macht daraus den Typ *Berechnet* mit `result`. Die
    Anleitung nennt `days_between`, `add_days`, `min`/`max` über Kind-Daten und die Sperre von `today()`/`now()` (Nr. 42).
    `FormulaCheck` prüft jetzt jeden Vorschlag mit `FormulaAnalyzer::assertResult` gegen seine Ergebnisart; ein Datum in
    einer Zahl oder umgekehrt geht in die Korrekturrunde statt erst beim Anlegen zu scheitern.
    *Nachtrag (04.12.2026, B-205, EdElling/SAFT-XT-planung#153):* Der Assistent der Auswertungen schlägt Filter auf
    berechnete Listenspalten vor (Nr. 42, B-184), ebenfalls ohne neue Eigenschaft im Schema: Ein Eintrag der Liste
    `filters` mit `ref` `#n` zeigt auf die n-te Zeile; `ProposalSchema::toState()` hängt ihn als `filter` an diese
    Zeile wie der Designer. Passt er nicht (keine berechnete Zeile, zweiter Filter, Wert oder Kennzahl, gruppierte
    Auswertung), bleibt er stehen und geht in die Korrekturrunde; Operator und Wert prüft wie im Designer
    `DefinitionResolver::checkExpressionFilter()` (Zahl: `EXPRESSION_OPERATORS`, Datum: Operatoren eines Datumsfelds).
    Im aktuellen Stand an das Modell steht der Filter wieder als `#n`, so bleibt er bei Nachfragen erhalten.
44. **Felder des Haupt-Datensatzes in Formeln: eine Ebene, nachgeführt im Schreibweg** (03.12.2026, B-166 E1,
    EdElling/SAFT-XT-planung#147, FORMULA_SPEC §15). Ein berechnetes Feld liest mit `verknüpfung.feld` ein Feld des
    verknüpften Haupt-Datensatzes; der erste Teil ist das Verknüpfungsfeld, gespeichert wird der Knoten mit Namen
    (`master`, `master_field`, `master_table`). Nur eine Ebene; mehrere über ein berechnetes Feld in der Zwischentabelle.
    Nur Designer-Tabellen als Haupt-Datensatz, in einer anderen App nur freigegebene Felder, im Baum keine berechneten
    Felder; Kreise prüft `FormulaAnalyzer` über alle Tabellen. Gelesen wird ohne Zeilenrecht, mit Papierkorb. Ändert sich
    ein gelesenes Feld, führt der `Recalculator` nach dem Speichern die Datensätze nach, die auf den Haupt-Datensatz
    zeigen (`TableDefinition::$followers`): bis 500 sofort über den `RecordWriter` (protokolliert wie Summen), darüber als
    Arbeit „Berechnete Felder neu berechnen“ nach dem Commit (ohne Protokoll, wie nach einer Formeländerung). Die Arbeit
    rechnet nach einer Formeländerung auch die Tabellen nach, die Felder der geänderten Tabelle lesen. *Warum:* Werte wie
    der Tarif der Kursart im Kurs sollen filterbar in der Datenansicht stehen und dem Haupt-Datensatz folgen; „Übernehmen
    aus“ kopiert nur einmal. Pfade über mehrere Ebenen müssten bei jeder Änderung rückwärts über Ketten aufgelöst werden;
    die Kette über berechnete Felder nutzt dieselbe Nachführung je Stufe. Die Grenze von 500 hält einen Request kurz,
    ohne kleine Änderungen auf einen Queue-Worker warten zu lassen. *Folge:* Sammeländerung und Auswertungen (E2, als Join)
    und Regeln (B-142) übernehmen die Schreibweise. Neue Lesestelle im `Recalculator` (Scope `system`), keine Migration,
    Plugin-API unverändert.
45. **Felder des Haupt-Datensatzes in Sammeländerung und Auswertungen: mit dem Zeilenrecht der Person** (04.12.2026,
    B-166 E2, EdElling/SAFT-XT-planung#148, FORMULA_SPEC §15). Die Formel einer Sammeländerung liest `verknüpfung.feld`
    im Namen der startenden Person: Ohne Recht *sehen* auf die Tabelle des Haupt-Datensatzes lehnt die Prüfung die
    Formel ab, einen ausgeblendeten Haupt-Datensatz liest sie als leer (Datensatz unverändert, „ohne Wert“). Bei einer
    Verknüpfung auf die eigene Tabelle ist ein Feld, das dieselbe Sammeländerung ändert, ein Fehler. Auswertungen
    bekommen keine eigene Schreibweise: Ein Feld des Haupt-Datensatzes ist ein Feld mit Pfad (LEFT JOIN) und folgt wie
    jede Spalte dem Zeilenrecht (Nr. 37). *Warum:* Anders als ein berechnetes Feld, das ein Verwalter anlegt und das
    eine Eigenschaft des Datensatzes ist (Nr. 44, ohne Zeilenrecht), schreibt die Formel einer Sammeländerung oder
    Auswertung die Person selbst; ohne Zeilenrecht könnte sie Werte nicht sichtbarer Datensätze in sichtbare Felder
    kopieren. Im Baum hinge das Ergebnis von der Reihenfolge der Blöcke ab, entgegen „alle Formeln sehen die Werte vor
    der Änderung“ (BULK_EDIT §12 Frage 7). *Folge:* Neue Lesestelle in `BulkFormula` (Scope `person`), Haupt-Datensätze
    je Block vorab (`BulkChange::prepare()`); Aggregate über Kind-Tabellen lesen in der Sammeländerung weiter ohne
    Zeilenrecht. Keine Migration, Plugin-API unverändert. Die Auswahlhilfe im Dialog kommt mit dem Formeleditor
    (B-209).
46. **Eine Komponente für Formeleingaben, Funktionen aus der Matrix je Stelle** (04.12.2026, B-209 E1,
    EdElling/SAFT-XT-planung#158, FORMULA_SPEC §1). Formeln werden im `FormulaEditor` eingegeben: kompakt im Formular,
    mit „Editor“ ein Dialog mit Bausteinen (Suche, Gruppen, Erklärung), laufender Prüfung mit Ergebnistyp und in der
    Sammeländerung dem Ergebnis für den ersten ausgewählten Datensatz. Was angeboten wird, beschreibt je Stelle ein
    `FormulaContext`; die Funktionen folgen aus `FormulaContextKind::functions()`, das `FormulaSpecTest` mit der
    Funktionsmatrix vergleicht. Der Editor schreibt nur in die Formel; geprüft und gespeichert wird wie bisher an der
    Stelle. *Warum:* Die Masken stellten Bausteine, Knöpfe und Prüfung je Stelle selbst zusammen, die Sammeländerung
    hatte keine Auswahlhilfe, und eine neue Funktion musste an jeder Stelle von Hand ergänzt werden – mit dem Risiko,
    sie dort anzubieten, wo die Matrix sie verbietet. Ein Dialog statt der Bausteine unter dem Feld hält die Masken
    schmal. *Folge:* E1 stellt berechnete Felder und die Sammeländerung um; E2 (#159) Auswertungen (Schreibweise `[…]`
    bleibt), Zeilenrecht und „Vergeben, wenn“ und entfernt `formula-picker.blade.php`. Keine neue JS-Abhängigkeit,
    keine Migration, Plugin-API unverändert. *Nachtrag E2* (04.12.2026, #159): umgesetzt wie geplant, mit drei neuen
    Arten `Report`, `ReportCalc` (ohne Datumsfunktionen) und `RowAccess`; Rechenzeichen und Herkunft der Erklärungen
    je Art (`operators()`, `tipPrefix()`), Plugin-Funktionen nur, wo PHP rechnet. Im Zeilenrecht hat jede der beiden
    Bedingungen ihren eigenen Editor, die Prüfung zeigt die Bedingung in Worten; die Erklärungen der Funktionen in
    Auswertungen sind die der berechneten Felder.
    *Nachtrag B-267* (12.12.2026, EdElling/SAFT-XT-planung#248): Der Dialog hat eine KI-Hilfe („Formel aus Worten“,
    „Formel erklären“), die ihre Anleitung aus dem `FormulaContext` bezieht (Nr. 85).


47. **Ein Befehlskatalog für Regeln, Prozesse, Agent, Plugins und API** (04.12.2026, B-142,
    EdElling/SAFT-XT-planung#146, PROCESSES.md §5; umgesetzt ab P1a). Was Regeln, Prozesse, der KI-Agent, Plugins und
    später REST und MCP in der Fachanwendung tun, ist ein **Befehl** aus einem Register (`config/commands.php`,
    `SaftPlugin::commands()`): Schlüssel, Eingabe- und Ausgabeschema, Wirkungsklasse (lesen, Daten schreiben, Struktur,
    nach aussen), Rechteprüfung, Probelauf, Rücknahme, Datenstufe. Ein Ausführer führt alle aus: Datensätze über den
    `RecordWriter` (Nr. 11), Struktur über Models mit Policies; Wirkungen nach aussen nach dem Commit. Die KI löst
    Vorgänge nur über eine geprüfte Prozessdefinition aus, nie über einen einzelnen schreibenden Befehl. *Warum:* Die
    Aktionen der Regeln und die Werkzeuge des Agenten waren zwei Kataloge derselben Fähigkeiten; jeder weitere Aufrufer
    hätte einen dritten gebracht. Rechte, Zeilenrechte, Probelauf und Rücknahme an einer Stelle. *Folge:* Herkünfte
    `process` und `assistant` in `WriteOptions`; die Werkzeugschicht aus AI_AGENTS.md V2 wird aus dem Katalog
    abgeleitet; Plugin-API Minor für `Saft::command()` (P1a) und `commands()` (P7).
    *Nachtrag P1a.1* (06.12.2026, EdElling/SAFT-XT-planung#175, Teil 2): Vertrag `App\Commands\Command`, Register
    `config/commands.php` (`CommandRegistry`), `CommandExecutor` (Eingabe prüfen mit Vorgaben, `authorize()`, `run()`,
    Ausgabe gegen das Ausgabeschema prüfen), Enums `Effect`, `TrialMode`, `UndoMode`, `DataLevel`, lesende Befehle
    `record.search`, `record.get`, `record.count`, `record.statistics` auf der Auswahl (Nr. 52) und `Saft::command()`
    (API 1.15). Schemata prüft ein eigener `SchemaValidator` für eine Teilmenge von JSON-Schema, ohne neue Abhängigkeit;
    andere Schlüsselwörter sind ein Fehler. Drei Abweichungen: (1) `authorize(array $input, CommandContext)` statt
    `authorize(Actor, …)`; bis P1a.2 handelt nur die angemeldete Person (`CommandContext::person()`), den Akteur
    „deklarierte Wirkung“ bringen die Läufe. (2) `record.statistics` nimmt nur eine *ganz übersetzbare* Auswahl
    (`commands.selection_not_translatable`), weil es in der Datenbank rechnet; Kennzahlen über einen Nachfilter kommen
    mit einer Arbeit. (3) `Saft::command()` hat noch keinen Probelauf-Parameter und liefert die Ausgabe als Array, nicht
    `CommandResult`; der Parameter kommt als optionaler Minor-Parameter mit den schreibenden Befehlen (P1a.2).
    `record.search` prüft im Nachfilter höchstens `APP_DATA_BULK_MAX` Kandidaten (0 = ohne Grenze), darüber ist die
    Gesamtzahl `null` und `at_most` die Obergrenze, wie bei `record.count`.
    *Nachtrag P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Schreibende Befehle `record.create`, `record.update`,
    `record.delete`, `record.restore` und `notify` über den `RecordWriter` bzw. nach dem Commit,
    `Saft::command($befehl, $eingabe, trial:)` mit Probelauf (API 1.16). Zwei Abweichungen: (1) Ein Befehlsschlüssel
    darf ohne Familie stehen (`notify`), wie in PROCESSES.md §5.2 aufgeführt; die Familie ist eine Gliederung, kein
    Muss. (2) Kennzahlen über einen Nachfilter als Arbeit sind zurückgestellt (B-224, EdElling/SAFT-XT-planung#179);
    `record.statistics` bleibt bei ganz übersetzbaren Auswahlen. *Warum:* Ein künstlicher Familienname
    (`message.notify`) hätte nur den Schlüssel verlängert. Die Arbeit für Kennzahlen braucht eine Antwort, wie der
    Assistent auf das Ergebnis wartet; das gehört zu A1.
    *Nachtrag P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): Neue Befehle `record.update_where` (feste Werte in
    allen Datensätzen einer Auswahl) und `document.generate` (Dokument aus einer Vorlage der App, auf Wunsch im
    Dateifeld abgelegt), auch über `Saft::command()` (API 1.18). Abweichungen: (1) `record.create_each` ist kein Befehl
    des Katalogs, sondern ein Schritt des Runners, der je Kind `record.create` und für `then` `record.update` ausführt;
    jeder geschriebene Datensatz steht so mit einem bekannten Befehl im Journal und in der Rücknahme. (2) Mengenbefehle
    haben eine harte Obergrenze `PROCESS_SET_MAX` (Vorgabe 200), geprüft vor dem ersten Schreiben; darüber scheitert
    der Treffer, ohne zu schreiben (PROCESSES.md Frage 25). (3) `document.generate` versendet nicht; Versand folgt mit
    den Mitteilungen nach aussen (P4). *Warum:* Ein eigener Befehl für `create_each` hätte Werte je Kind aus einem
    zweiten Kontext rechnen und eigene Rücknahme-Regeln tragen müssen. Ein Mengenbefehl läuft in der Transaktion
    eines Treffers; ohne Grenze hielte er sie beliebig lange.

48. **Prozesse sind Daten aus Blöcken; die Instanz wartet, die Arbeit führt ein Stück aus** (04.12.2026, B-142,
    EdElling/SAFT-XT-planung#146, PROCESSES.md §6–7; umgesetzt ab P1a). Regeln, Läufe und Prozesse sind Definitionen
    `saft-process/1` (Art `rule`, `run`, `process`) aus Blöcken (Befehl, Entscheidung, Auswahl, je Treffer,
    Vorschau, Mensch, Warten, Unterprozess) mit Bedingungen und Werten in der Formelsprache, versioniert in
    Systemtabellen und vor jedem Speichern, Installieren, Vorschlagen und Ausführen vom `ProcessValidator` geprüft.
    Jede Ausführung ist eine **Instanz** mit Zustand, Variablen, Position und Schrittprotokoll; sie hängt an ihrer
    Version. Ein Stück bis zum nächsten Wartepunkt läuft als Arbeit (Nr. 19); gewartet wird in der Instanz, geweckt
    über die Aufgabenart „Prozesse fortsetzen“, über Abonnements im Writer oder durch einen erledigten Schritt in „Meine
    Aufgaben“. Regeln laufen sofort in der Transaktion des Speicherns und haben keine Instanz. *Warum:* Abläufe müssen
    gespeichert, geprüft, von der KI erzeugt und in einem Formular bearbeitet werden können; als Code (Durable
    Workflow) ginge das nicht, als BPMN wäre es zu gross. Ein Wartezustand in `WorkItem` hielte Arbeiten offen, die
    nichts tun, und brauchte einen zweiten Mechanismus. *Folge:* Kein Queue-Worker nötig (Nr. 23); Zeitpläne und
    Weckzeiten ohne offene Seite brauchen Cron oder den Web-Cron (B-117).
    *Nachtrag P2.1* (11.12.2026, EdElling/SAFT-XT-planung#235): Die Art `rule` ist umgesetzt, zunächst nur die Phase
    vorher mit `reject` und `set` (Nr. 78); Regeln liegen in denselben Systemtabellen, haben aber weder Instanz noch
    Startrecht.
    *Nachtrag P2.2* (11.12.2026, EdElling/SAFT-XT-planung#237): Phase nachher mit Befehlen, Ketten und Probelauf
    (Nr. 79).
    *Nachtrag P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Umgesetzt ist die Art `run` mit den Blöcken `select`,
    `preview`, `foreach`, `command` und `if`, Systemtabellen `process_definitions`, `process_versions`,
    `process_instances` und `process_steps` (Migrationen 118–121), `ProcessValidator`, `ProcessService`,
    `ProcessRunner` und die Arbeit `ProcessWork` (in der Oberfläche „Lauf“). Eine neue Version entsteht nur, wenn sich
    das JSON geändert hat (`ProcessDefinition::revise()`); der Schlüssel ist nach dem Anlegen fest, weil das Recht
    `processes.run.<key>` an ihm hängt. Eine Definition hat höchstens **eine offene Instanz** (wartend, laufend,
    angehalten); die Ausnahme ist allein die spätere Art `process` (PROCESSES.md §8.4). Abweichungen: (1) Felder des
    Haupt-Datensatzes (`verknüpfung.feld`) sind in Prozessformeln abgelehnt, weil sie nach Nr. 45 mit dem Zeilenrecht
    einer Person läsen, ein Lauf aber mit deklarierter Wirkung handelt; sie kommen, wenn Nr. 49 für Lesen über
    Verknüpfungen umgesetzt ist (P2). (4) Der Schlüssel eines anderen Datensatzes in einem Befehl heisst `record`,
    weil `id` der Schlüssel des Blocks ist. (6) Ein Datenbankfehler bei einem Treffer (z. B. doppelter Wert) ist ein
    Trefferfehler mit Code `database`, kein Abbruch des Laufs. (7) Bei erreichter Grenze (`limits`) bleibt der Treffer
    offen und die Instanz „angehalten“; „Fortsetzen“ ist dann verborgen (`ProcessInstance::stoppedByLimit()`), weil es
    sofort wieder anhielte. (9) Die Läufe stehen im Systemmenü „Automatisierung › Läufe“ auf oberster Ebene
    (`automation`, `automation.runs`, Migration 123), nicht unter Administration, weil auch Anwenderinnen mit „Lauf
    starten“ sie brauchen; der Ort „Automatisierung“ aus Nr. 51 ist damit angelegt. (10) Ein Parameter hat ein
    optionales `label` je Sprache für den Startdialog und die Zusammenfassung. *Warum:* Eine zweite offene Instanz
    verarbeitete dieselben Treffer doppelt; die Sperre je Definition ist einfacher als Sperren je Treffer. Ein
    Datenbankfehler betrifft meist einen Datensatz, nicht den Lauf. Warten ohne Frist bleibt vorerst (B-223,
    EdElling/SAFT-XT-planung#178; umgesetzt, siehe Nachtrag B-223).
    *Nachtrag P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): `as` am `foreach` nennt den Treffer (`@name`), wie
    `as` an `record.create` den angelegten Datensatz. Ein Parameter vom Typ `record` ist ein Datensatz einer Tabelle
    der App, ausgewählt im Startdialog aus dem, was die startende Person sieht, und in Formeln sein Schlüssel; er hat
    keine Vorgabe, darum überspringt der Zeitplan einen solchen Lauf. Ein Block `document.generate` mit `collect`
    (`pdf`, `zip`) legt jedes Dokument im Ordner der Instanz ab und fasst die Teile der erledigten Schritte vor
    *Erledigt* zu einer Sammeldatei zusammen (`process_instances.files`, Migration 131); aufgeräumt wird mit den
    Arbeiten. *Warum:* Die Instanz ist der Kopf der Ausführung (Nr. 50); ihre Ergebnisse gehören zu ihr und nicht in
    eine Arbeit, deren Ergebnisdatei nach 24 Stunden geht.
    *Nachtrag B-223* (07.12.2026, EdElling/SAFT-XT-planung#178): Eine wartende (Vorschau) oder angehaltene Instanz
    verfällt. Beim Eintritt in `waiting` bzw. `paused` setzt der Runner `process_instances.expires_at` (Migration 132)
    aus `limits.expire_hours` (1–720) oder der Vorgabe der App-Einstellungen (24 Stunden, Settings-Migration 134);
    bestehende wartende Instanzen bekamen beim Update „jetzt + 24 Stunden“. Danach zählt sie nicht mehr als offen
    (`openInstance()`), heisst in den Listen „Verfallen“ und wird abgebrochen: von der System-Aufgabe „Abgelaufene Läufe
    abbrechen“ (`process_expire`, stündlich, Migration 133), ohne Cron beim nächsten Start, beim Öffnen der Instanzseite
    oder beim Versuch, sie zu bestätigen bzw. fortzusetzen (abgelehnt mit `processes.expired`). Der Abbruch schreibt
    eine Protokollzeile mit eigenem Code (`processes.preview_expired`, `processes.paused_expired`) und meldet es der
    startenden Person, ohne sie (Lauf für alle nach Zeitplan) der Verwaltung, auf Wunsch (Einstellung) immer auch der
    Verwaltung. Keine Erinnerung vor dem Ablauf (Entscheid 07.12.2026). *Warum:* Eine vergessene Vorschau sperrte den
    Lauf für alle unbegrenzt; nur abbrechen konnten die startende Person und die Verwaltung. Eine wartende Vorschau hat
    noch nichts verarbeitet, ein Neustart verliert nichts; eine angehaltene Instanz nach Tagen fortzusetzen, arbeitete
    mit veralteten Versionen aus der Vorschau. Die Sperre je Definition (oben) bleibt; nur „offen“ hat eine Frist.
    *Nachtrag P3.1* (12.12.2026, EdElling/SAFT-XT-planung#250): Die Art `process` ist umgesetzt, zunächst mit den
    Blöcken `command`, `if`, `wait` (`until`, `for`), `fail` und `end` in beliebiger Tiefe und dem Start von Hand
    (Nr. 86). Die Instanz wartet mit `wake_at`, geweckt von der Aufgabenart „Prozesse fortsetzen“; die Sperre je
    Definition und der Verfall (B-223) gelten für Prozesse nicht. `process_waits` und `human_tasks` folgen mit P3.2
    und P3.3.

49. **Gespeicherte Definitionen handeln mit deklarierter Wirkung und Freigabe, ad hoc handelt die Person**
    (04.12.2026, B-142, EdElling/SAFT-XT-planung#146, PROCESSES.md §5.4; umgesetzt ab P1a, Lesestellen ab P2).
    Ad hoc (von Hand, Vorschlag des Agenten) prüft jeder Befehl die Tabellen- und Zeilenrechte der Person. Eine
    gespeicherte Regel oder ein gespeicherter Prozess deklariert ihre Wirkung (Befehl je Tabelle); wer sie freigibt,
    muss diese Rechte selbst haben, und zur Laufzeit wird gegen die Deklaration geprüft, nicht gegen die auslösende
    Person. Bedingungen und Auswahlen gespeicherter Definitionen lesen ohne die Zeilenrechte der auslösenden Person,
    aber nur auf den deklarierten Tabellen; diese Lesestellen stehen mit `scope: system` in `read-sites.json` (Nr. 37).
    Prüfregeln der Zieltabelle gelten immer; geschrieben wird nur in Tabellen der eigenen App. *Warum:* Mit den
    Rechten der auslösenden Person wären Folgeaktionen meist unbrauchbar (Verkauf ohne Schreibrecht auf Lieferungen),
    pauschal ohne Prüfung (`withoutAuthorization()`) liefe jede Definition mit unbegrenzten Rechten. Die Freigabe
    macht die Wirkung zu einer bewussten, protokollierten Entscheidung. *Folge:* `user()` ist die auslösende Person,
    ohne Person leer; `has_role()` und `me()` eine Umsetzung mit Z4 für Zeilenrechte und Prozesse. Freigaben werden
    bei Änderungen an Rollen, Rechten und Konten und bei jedem Start geprüft; eine ungültige macht die Definition
    inaktiv und hält laufende Instanzen an, bis neu freigegeben ist.
    *Nachtrag P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Freigabe (`ProcessApproval::approve()`) verlangt
    *Prozesse: verwalten* (App-Recht `processes.manage`, Migration 122) und jedes Recht der deklarierten Wirkung;
    geprüft wird bei **jedem Start** (`problem()`: Person aktiv, Rechte, Wirkung, Datenmodell). Eine ungültige
    Freigabe macht den Lauf inaktiv und benachrichtigt die Verwalter. Abweichung von Nr. 49: Geprüft wird bisher nur
    beim Start, nicht schon bei Änderungen an Rollen, Rechten und Konten, und eine bereits laufende Instanz läuft zu
    Ende. Starten darf, wer *Prozesse: verwalten* oder das Recht je Definition *Lauf starten: <Name>* hat
    (`processes.run.<key>`, im Rollenformular in der Rechteliste der App). Abweichungen: (2) `user()` und `has_role()`
    gibt es im Kontext Prozess noch nicht (mit Z4 bzw. P2). (5) Lesen ist in der Wirkung als `record.search` je
    Tabelle deklariert, auch für Tabellen in Pfaden und `exists()` der Auswahl; der Prüfer leitet das ab und verlangt
    die Deklaration. Die Vorschau zeigt der startenden Person nur Treffer, die sie nach ihren Zeilenrechten sieht; die
    übrigen stehen als Anzahl da, werden verarbeitet und lassen sich nicht abwählen (Entscheid 06.12.2026). *Warum:*
    Die deklarierte Wirkung ist auch fürs Lesen die Grenze dessen, was ein Lauf anfassen darf. Treffer, die die Person
    nicht sieht, abwählbar zu machen, hiesse ihre Werte zu zeigen; sie zu verschweigen, hiesse etwas zu tun, das die
    Person nicht weiss.
    *Nachtrag P1b.1* (07.12.2026, EdElling/SAFT-XT-planung#193): Ein Lauf für alle startet auch nach Zeitplan
    (Aufgabenart `process_start`, Herkunft `schedule`) mit der deklarierten Wirkung und ohne Person; die Freigabe wird
    wie bei jedem Start geprüft. Abweichung von PROCESSES.md §8.5: Die Vorschau wird nach Zeitplan nicht zu einem
    `human`-Schritt „Freigeben“ (der kommt mit P3), sondern `schedule.preview` entscheidet: `wait` (Vorgabe) hält die
    Instanz an und meldet es der Verwaltung, `skip` läuft ohne Bestätigung durch. Bestätigen darf, wer die Instanz
    steuern darf. *Warum:* Ohne `human` gibt es keinen anderen Wartepunkt; die Instanz ist schon der Ort, an dem
    bestätigt wird.
    *Nachtrag P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): `document.generate` rendert mit deklarierter Wirkung
    ohne Person und ohne Zeilenrechte (`RecordContext` im Systemmodus); die Freigabe verlangt darum *Dokumente:
    erzeugen* und das Leserecht auf jeder Tabelle, die die Vorlage erreichen kann (`TemplateFields::reachable()`).
    Die Sammeldatei herunterladen darf, wer die Läufe der App verwaltet, und die startende Person nur, wenn ihr kein
    Treffer verborgen war (Policy `download`). *Warum:* Die Dokumente enthalten, was die Wirkung lesen darf; die Datei
    an eine Person zu geben, der Treffer verborgen waren, hiesse ihr deren Werte zu zeigen.
    *Nachtrag B-223* (07.12.2026, EdElling/SAFT-XT-planung#178): Mit `schedule.preview: wait` gilt dieselbe Wartezeit
    (Nr. 48); die Mitteilung „wartet auf die Bestätigung“ nennt das Datum, an dem die Instanz verfällt, und vom Verfallen
    erfahren dieselben Personen. Der nächste Termin bricht eine verfallene Instanz selbst ab und startet neu; ist die
    Wartezeit länger als der Abstand der Termine, überspringt er den Start, solange sie noch wartet. *Warum:* Ohne Frist
    blockierte ein nicht bestätigter Lauf nach Zeitplan alle folgenden Termine.
    *Nachtrag B-225* (12.12.2026, EdElling/SAFT-XT-planung#180): Die Abweichung aus P1a.2 ist behoben. Freigaben
    werden gleich nach Änderungen an Rollen, Rechten, Konten, Apps und am Datenmodell geprüft, offene Instanzen werden
    angehalten, bis neu freigegeben ist, und der ProcessRunner prüft vor jedem Stück (Nr. 83).
    *Nachtrag P3.1* (12.12.2026, EdElling/SAFT-XT-planung#250): Ein Prozess für alle handelt wie ein Lauf mit der
    deklarierten Wirkung. Nach einem Wartepunkt läuft das Stück **ohne Person**, gleich wer geweckt hat (Aufgabe,
    Seite ohne Cron, „Jetzt fortsetzen“); im Änderungsprotokoll steht dann kein `causer` (Nr. 86 Punkt 5). Für
    Ad-hoc-Instanzen bleibt Frage 34 bis P6a.2 offen.

50. **Die Instanz ist der Kopf je Kennung; eine Rücknahme-Arbeit für alle** (04.12.2026, B-142,
    EdElling/SAFT-XT-planung#146, PROCESSES.md §7.6; umgesetzt in P1b). Jede Instanz trägt die Kennung `run`
    (`process:<uuid>`, `assistant:<uuid>`) und ist der Kopf für Protokoll und Rücknahme über mehrere Tabellen: alte
    Werte aus dem Änderungsprotokoll wie bei der Sammeländerung (Nr. 28), angelegte Datensätze in den Papierkorb,
    angehängte Dateien gelöst, erzeugte Dokumente und vergebene Nummern (Nr. 26) bleiben mit Hinweis, Befehle ohne
    Rücknahme werden gemeldet. `bulk_changes` bleibt der Kopf der Sammeländerung (Nr. 28, 29); die Rücknahme-Arbeit
    ist gemeinsam. *Warum:* Nr. 29 hat den allgemeinen Kopf je Kennung dem Laufprotokoll von B-142 zugewiesen; eine
    eigene Tabelle neben der Instanz wäre eine zweite Wahrheit über dieselbe Ausführung.
    *Nachtrag P1b.1* (07.12.2026, EdElling/SAFT-XT-planung#193): Die Rücknahme ist eine gemeinsame **Arbeit**
    `UndoWork` mit den Quellen `BulkUndo` und `ProcessUndo` (`UndoSource`, `UndoLog`), keine eigene Instanz: Die
    Instanz des Laufs trägt das Ergebnis (`undone_at`, `undone_by`, `undo_result`, Zustand `undone`, Migration 129) und
    lässt sich erneut zurücknehmen, wenn Datensätze stehen blieben. Die Rücknahme handelt wie der Lauf (deklarierte
    Wirkung bzw. Eigentümerin). Ergänzung zu P1a.2: Das Protokoll der Instanz zeigt jede Zeile im Klartext aus der
    Zusammenfassung (`ProcessSummary::stepTexts()`, `ProcessStepsTable`); gespeichert bleiben Code und Feld, nie Werte.
    *Warum:* Eine Rücknahme-Instanz bräuchte Definition und Version, die es nicht gibt; die Arbeit hat Fortschritt,
    Abbruch und Neustart schon.
    *Nachtrag P1b.2* (07.12.2026, EdElling/SAFT-XT-planung#194): Erzeugte Dokumente bleiben, wo sie sind (Sammeldatei,
    Download), mit Hinweis; ein im Datensatz abgelegtes wird gelöst, weil die Ablage eine Änderung des Dateifelds mit
    der Kennung des Laufs ist. Die Rücknahme ordnet die Datensätze nach ihrem frühesten Schritt, damit mit
    `record.create_each` angelegte Kinder vor ihrem Haupt-Datensatz zurückgehen. `UndoLog` übergeht berechnete Felder
    – auch für die Sammeländerung –, weil sie sich mit jeder Änderung eines Kinds ändern und sonst jeden
    Haupt-Datensatz als „seither geändert“ stehen liessen.
    *Nachtrag P6a.1a* (08.12.2026, EdElling/SAFT-XT-planung#196): Für Läufe des Assistenten (Nr. 65) ist die Kennung
    `assistant:<uuid>` die des ersten Laufs einer Folge; jeder nächste Schritt (Stufe B, Nr. 51) schreibt unter ihr.
    `ProcessUndo` nimmt am ersten Lauf alle Glieder zusammen zurück (`ProcessInstance::chainIds()`); ein späteres Glied
    hat keine eigene Rücknahme. *Warum:* Ein Glied allein zurückzunehmen liesse Folgeschritte stehen, die auf seinen
    Werten aufbauen; der Kopf je Kennung ist genau die Klammer dafür.

    *Nachtrag (15.12.2026, B-284, EdElling/SAFT-XT-planung#278):* Felder, die seit dem Lauf umbenannt wurden, gehen
    unter ihrem heutigen Namen zurück; was es nicht mehr gibt oder inaktiv ist, nennen Nachfrage, Meldung und
    `undo_result.lost_fields`. Die Datensätze einer gelöschten Tabelle zählen als „gibt es nicht mehr“ (Nr. 102).
    *Nachtrag (31.12.2026, B-275/E1, EdElling/SAFT-XT-planung#260):* Fehlt der Instanz die Definition, weil jemand sie gelöscht hat, gilt
    keine deklarierte Wirkung mehr: Die Rücknahme eines persönlichen Laufs arbeitet auch dann mit den Zeilenrechten der
    Person. Vorher setzte sie Datensätze zurück, die die Person nicht mehr sehen darf.

51. **Ein Assistent, zwei Modi: Daten und Gestalten; persönliche Objekte gehören der Person** (04.12.2026, B-051,
    B-142, AI_AGENTS.md §13, PROCESSES.md §5.4 und §11; umgesetzt ab P6). Der KI-Agent hat **eine Laufzeit**
    (Anbieter-Vertrag, Werkzeugschleife, Sitzung mit Runden als Arbeit, Budget, Audit, Prüfer, Vorschlag als Daten)
    und in der Oberfläche einen Namen, „Assistent“, mit sichtbarem Modus. Der Modus **Daten** arbeitet an Datensätzen
    einer bestehenden App und an **persönlichen Objekten** der Person: eigene Auswertung (auch auf dem Dashboard),
    eigener Lauf oder Prozess mit Zeitplan, eigene Benachrichtigung. Der Modus **Gestalten** arbeitet an dem, was für
    alle wirkt: Tabellen, Felder, Rollen mit Zeilenrechten, Menüs, geteilte Auswertungen, Dokumentvorlagen,
    gespeicherte Regeln, Läufe und Prozesse mit deklarierter Wirkung (Nr. 49); er schreibt keine Datensätze und
    arbeitet auf Datenstufe 0. Die Grenze ist also nicht Inhalt gegen Struktur, sondern „wirkt für mich“ gegen „wirkt
    für alle“. Je App gibt es zwei Rechte, vergeben über die Rollen (*Assistent: Daten bearbeiten*, *Assistent: App
    gestalten*); das Recht entscheidet, ob ein Modus zur Verfügung steht, der **Ort** entscheidet, welcher gilt
    (Fachanwendung bzw. Table-Designer, Rollenformular, Editoren, „Automatisierung“, App-Designer). Eine Sitzung hat
    genau einen Modus; ihre Werkzeuge sind hart getrennt, Befehle der Wirkungsklasse `structure` gibt es im Modus Daten
    nicht, auch nicht für Personen, die sie von Hand ausführen dürften. Eine **persönliche Definition** ist der dritte
    Fall neben Nr. 49: gespeichert, mit Eigentümerin (wie `reports.owner_id`), sie läuft **als ihre Eigentümerin** mit
    deren Tabellen- und Zeilenrechten zur Laufzeit (`scope: person`), auch nach Zeitplan, ohne deklarierte Wirkung; die
    Pflichtgrenzen eines Agenten-Vorschlags gelten bei jedem Lauf, Mitteilungen nach aussen nur bis zu einer Obergrenze
    je App (Vorgabe 0), `user()` ist die Eigentümerin, bei deaktiviertem Konto ruht sie. „Für alle bereitstellen“ ist
    ein **Antrag**, den die Verwaltung der App im Modus Gestalten prüft und freigibt. Regeln entstehen aus dem Modus
    Daten nur als Antrag; ausgenommen ist die **persönliche Benachrichtigung** (Ereignis, Bedingung, „mich
    benachrichtigen“), die keine Daten ändert und nur meldet, was die Eigentümerin nach ihren Zeilenrechten sehen darf.
    Modell und Anbieter werden in einer Kette gewählt, die genaueste Angabe gewinnt: Werkzeug bzw. Assistent → Modus →
    App (später) → Installation; die Höchst-Datenstufe folgt dem gewählten Anbieter. Ein Vorschlag entsteht als
    **Entwurf in Schritten**, den SAFT in der Sitzung hält und nach jedem Schritt prüft. Ausgeführt wird nach
    vollständiger Freigabe (Stufe A) oder Schritt für Schritt mit Freigabe je schreibendem Schritt (Stufe B); ein
    freigegebener Rahmen, in dem der Agent selbstständig arbeitet (Stufe C), ist zurückgestellt. Die vorhandenen
    Assistenten (Tabellen, Auswertungen, Dokumentvorlagen, App-Designer, Hilfe) bleiben als Formulare mit ihren eigenen
    Rechten bestehen und werden mit ihrer Etappe zusätzlich Werkzeuge des Modus Gestalten; der App-Designer wird dessen
    oberste Ebene und bearbeitet die Bereiche einer App nacheinander (APPS.md §7.1). *Warum:* Die beiden Tätigkeiten
    unterscheiden sich in Gegenstand, Schreibweg, Akteur, Freigabe und Rücknahme (Daten über die Kennung, Nr. 50;
    Struktur meist nicht). Ein gemeinsamer Agent hätte eine grosse Werkzeugliste mit schlechterer Trefferquote, und eine
    Anwender-Sitzung könnte durch Missverständnis oder eingeschleusten Text Strukturänderungen vorschlagen. Ohne die
    persönliche Definition bliebe „Routineaufgaben automatisch ablaufen lassen“ der Administration vorbehalten; mit
    deklarierter Wirkung in Anwenderhand wäre Speichern eine Rechteausweitung. Eine Regel wirkt bei jedem Speichern
    jeder Person, eine „persönliche“ Regel wäre Gestaltung für alle oder ein je Person verschiedenes Verhalten der
    Tabelle. Schlanke Modelle haben sich für einzelne Assistenten bewährt, für den App-Designer nicht; die Wahl gehört
    darum an das Werkzeug, nicht an die Installation. Der Entwurf in Schritten braucht kein Gesamtschema als Grammatik
    und gibt dem Modell je Baustein eine prüfbare Rückmeldung. *Folge:* Das Werkzeugregister filtert nach Modus, dann
    nach Recht, Datenstufe und Fähigkeitsprofil; der `ProcessValidator` lehnt `structure`-Befehle in Vorschlägen des
    Modus Daten ab; ein Architekturtest sichert, dass dieser Modus den Akteur „deklarierte Wirkung“ nicht erreicht. Die
    Aufgabenart „Prozess starten“ startet persönliche Definitionen als Arbeit der Eigentümerin (Nr. 19); `TaskType`
    bleibt ohne Person. `process_definitions` bekommt Eigentümerin und „geteilt“ nach dem Muster der Auswertungen. Wer
    keinen Modus des Agenten hat, arbeitet mit den Formularen wie heute. Ein Modus „System“ (Benutzer, Rollen,
    Sicherung) bleibt zurückgestellt; persönliche Dokumentvorlagen sind ein eigenes Thema (B-212,
    EdElling/SAFT-XT-planung#162).
    *Nachtrag A1a* (06.12.2026, EdElling/SAFT-XT-planung#189): Gebaut ist der Modus Daten. Das Recht `assistant.data`
    (*Assistent: Daten bearbeiten*) gilt je App (Präfix `assistant.` in `PermissionScopes::APP`, Bereich „Assistent“ im
    Rollenformular, Migration 126); `assistant.design` folgt mit dem Modus Gestalten. Sitzungen (`assistant_sessions`,
    `assistant_messages`) gehören Person und App, ein anderer Modus oder eine andere App öffnet sie nicht
    (`app-scoped-models.json`, Stufe `person`). Der Chat ist ein zweiter Reiter im Fenster hinter **?** neben der Hilfe
    und übernimmt damit das Seitenfenster aus B-211 (EdElling/SAFT-XT-planung#161); die Assistenten der drei Formulare
    folgen in v0.16.0. Zusätzlich zum Recht gilt der Hauptschalter der KI. Abweichung: Alte Sitzungen löscht keine
    eigene Aufgabe, sondern die System-Aufgabe der Hilfe-Unterhaltungen mit derselben Frist (umbenannt in
    „Hilfe-Unterhaltungen und Assistent-Sitzungen aufräumen“).
    *Nachtrag P1b.1* (07.12.2026, EdElling/SAFT-XT-planung#193): Umgesetzt sind persönliche Läufe, noch ohne
    Assistenten: Recht `processes.own` (*Prozesse: eigene Automatisierungen*, Migration 130), `PersonalProcesses`
    (anlegen, speichern, kopieren), Prüfer im Modus `personal` (Grenze `max_records` Pflicht, `notify` nur an
    `starter`, keine Wirkung), Runner und Rücknahme mit `CommandContext::forPersonal()`, Zeitplan über
    `ProcessSchedule` (Aktion „Zeitplan“ der Eigentümerin ohne `tasks.*`; ruht beim Abschalten, geht mit dem Lauf).
    Abweichungen: (1) Das Speichern einer flüchtigen Definition als persönliche („für mich speichern“) folgt erst mit
    dem Assistenten (P6a.1); der Speicherweg `PersonalProcesses` ist vorhanden. (2) Mitteilungen nach aussen gibt es
    noch nicht; `notify` geht nur an die startende Person. (3) Entscheid 5 (07.12.2026): Wer die Läufe der App
    verwaltet, sieht persönliche Läufe (JSON, Instanzen, Protokoll), darf sie abbrechen, abschalten und kopieren, und
    die Eigentümerin erfährt es (`ProcessNotices`); ändern, starten, bestätigen und zurücknehmen darf nur sie. Ist ihr
    Konto deaktiviert oder fehlt ihr das Recht, wird der Start nach Zeitplan mit Begründung übersprungen. *Warum:*
    Support und Notbremse brauchen Sicht und Abschalten; Ändern hiesse, im Namen der Eigentümerin zu handeln.
    *Nachtrag P6a.1a* (08.12.2026, EdElling/SAFT-XT-planung#196): Der Modus Daten schlägt Läufe vor (Nr. 65). Der
    **Entwurf in Schritten** liegt in `assistant_sessions.draft` (Auswahl und ein `foreach` mit den Schritten je
    Treffer), gesetzt über die Werkzeuge `draft_select`, `draft_step` und `draft_check` und vorgeschlagen mit
    `propose_process`; nach jedem Schritt antwortet der Prüfer mit Pfad und Code. Gebaut sind Stufe A (planen, einmal
    freigeben) und Stufe B (`after`: nächster Schritt nach einem fertigen Lauf derselben Sitzung, mit eigener Freigabe,
    erst nach dem Ende des vorigen); Stufe C bleibt zurückgestellt. Der `ProcessValidator` prüft im Vorschlagsmodus wie
    für persönliche Läufe (keine Wirkung, `notify` nur an die Person) und verlangt zusätzlich `select` zuerst, ohne
    `schedule`, `params`, `effect`, `limits` und `preview`. Nötig ist nur `assistant.data`; `processes.own` braucht erst
    das Speichern. Abweichungen: (1) „Für mich speichern“, Antrag und Auswahlkarte folgen mit P6a.1b
    (EdElling/SAFT-XT-planung#197); einen erledigten Lauf als Lauf zu speichern ist B-228 (#199, später). (2)
    Mitteilungen nach aussen gibt es in Vorschlägen nicht; die Grenze dafür (PROCESSES.md §11) entfällt bis dahin.
    (3) Der Assistent darf nur anhalten (`process_pause`); fortsetzen, abbrechen und zurücknehmen tut die Person auf
    der Instanzseite.
    *Nachtrag P6a.1b* (08.12.2026, EdElling/SAFT-XT-planung#197): **Für mich speichern** ist ein Knopf der Person auf
    der Seite eines eigenen Laufs des Assistenten, kein Werkzeug des Modells und nicht auf der Karte im Chat
    (Nutzerentscheid 08.12.2026). `PersonalProcesses::fromInstance()` macht aus der Definition der Instanz einen
    persönlichen Lauf: Name und Beschreibung aus dem Dialog, Grenze `max_records` als Pflicht (Vorgabe: die
    freigegebene bzw. vorgeschlagene), auf Wunsch ein Block `preview` nach der Auswahl, Parameter „Datensatz“ als
    Pflicht ohne Vorgabe (der Startdialog fragt danach), Herkunft in `source_instance_id` und im Änderungsprotokoll
    (`saved_from`). Ein ersetzter Vorschlag lässt sich nicht speichern, aus einer Folge nur der eine Schritt; nötig ist
    *Eigene Automatisierungen*. Aus dem persönlichen Lauf stellt die Eigentümerin den **Antrag für alle** (Nr. 66),
    auf Wunsch gleich beim Speichern. Damit ist B-228 (EdElling/SAFT-XT-planung#199) in #197 aufgegangen; offen
    bleibt, beim Speichern Parameter vorzuschlagen (#199, später).
    *Nachtrag B-211* (08.12.2026, EdElling/SAFT-XT-planung#161): Die Assistenten der drei Formulare sprechen jetzt im
    Andockfenster neben dem Editor, ihr Gespräch ist eine Sitzung im Modus `design` (Nr. 67).
    *Nachtrag B-228* (09.12.2026, EdElling/SAFT-XT-planung#199): Beim **Speichern schlägt SAFT feste Werte als
    Parameter vor**, ohne KI aus der Definition (`ParamSuggestions`). Kandidaten sind Vergleiche genau eines Felds (auch
    über eine Verknüpfung oder in einer Funktion wie `coalesce(mahnstufe, 0)`) mit einem festen Wert in der Auswahl und
    in Bedingungen von `if` sowie Werte von `record.create`/`record.update`, die ganz aus einem Literal bestehen; die
    Art folgt dem Feld (Datum, Zahl, Ja/Nein, Text für Text- und Auswahlfelder). Nie: Schlüssel, `id`, Verknüpfungen,
    Benutzer- und Dateifelder, Literale in Rechnungen, Platzhalter, die Bedingungen von `record.update_where` und
    `record.create_each`. Dasselbe Feld mit demselben Wert wird ein Parameter. Ein **festes Datum wird relativ** zum
    Start der Instanz (`started_at`, Nr. 48), an dem auch `today()` des Vorschlags gemessen wurde: aus `'2026-11-09'`
    bei Start am 09.12.2026 die Vorgabe `add_days(today(), -30)`; nur feste Datumswerte sind vorgewählt. Die Person
    wählt im Dialog, gibt Bezeichnung und Vorgabe (Formel ohne Felder, geprüft vor dem Speichern); SAFT setzt
    `param(name)` an Ort und Stelle ein, der Rest der Formel bleibt. Gewählte Parameter sind Pflicht ausser Ja/Nein
    und tragen ihre Vorgabe, nach Zeitplan gilt sie. Ein **Parameter „Datensatz“ bekommt keine Vorgabe** aus dem
    Gespräch, weil die Definition sonst einen Schlüssel enthielte (Nr. 53); ein solcher Lauf startet weiter nicht nach
    Zeitplan, der Dialog sagt das. Ein Antrag (Nr. 66) übernimmt die Parameter mit der Version. *Warum:* Ein
    gespeicherter Lauf mit festem Stichtag ist beim nächsten Start falsch, und Werte wie Betrag oder Status liessen sich
    nur im JSON ändern. Ohne KI geht es auf jeder Datenstufe, ist prüfbar und braucht kein Gespräch; alles Nötige steht
    in der Definition. Eine Auswahlliste für Parameter zu Auswahlfeldern ist B-236 (EdElling/SAFT-XT-planung#210).
    *Folge:* `PersonalProcesses::fromInstance(…, $params)`, `saved_from` nennt die Namen der Parameter. Keine
    Migration, kein neues Format, Plugin-API unverändert 1.19.
    *Nachtrag B-233* (09.12.2026, EdElling/SAFT-XT-planung#204): Der Modus **Gestalten** hat seinen ersten Assistenten
    mit Werkzeugen, den Assistenten für Läufe auf den Seiten eines Laufs (Nr. 69). Er gestaltet den Lauf im Editor;
    persönlich bleibt ein persönlicher Lauf mit seiner Grenze, ein Lauf für alle braucht wie jeder andere die Freigabe.
    *Nachtrag P6b.1a* (10.12.2026, EdElling/SAFT-XT-planung#208): Gebaut ist die oberste Ebene des Modus Gestalten,
    die Seite **App gestalten** mit dem Schritt Datenmodell (Nr. 70); sie ersetzt den App-Designer „Mit KI entwerfen“.
    Das Recht `assistant.design` (*KI-Assistent: App gestalten*) gilt je App (Migration 139); eine neue App braucht
    weiter `apps.design`. Das Fachkonzept der App ist Wissensquelle jedes Schritts des Modus Gestalten und des
    Assistenten der Auswertungen. Abweichung: Der App-Designer bearbeitet die Bereiche einer App nicht über die
    Formulare der anderen Assistenten als Werkzeuge, sondern hat eigene Werkzeuge je Schritt (`model_*`).

52. **Eine Auswahlsprache: die Formelbedingung, Vorfilter in der Datenbank, Nachfilter in PHP** (04.12.2026, B-142,
    PROCESSES.md Frage 22, FORMULA_SPEC §16; umgesetzt in P1a). Wo eine **Menge** von Datensätzen bestimmt wird
    (`select` in Läufen und Prozessen, die Befehle `record.count`, `record.search`, `record.update_where`,
    Sprunglinks), ist die Bedingung eine Formel im neuen Kontext „Auswahl“. Zählen, Vorschau, Ausführung und Sprunglink
    nehmen dieselbe Bedingung; der Agent zählt nicht über eine `ReportDefinition`. Die Bedingung wird an ihren
    obersten `and`-Gliedern geteilt: Übersetzbare Glieder gehen über den Query Builder in die Abfrage (Vorfilter), die
    übrigen rechnet der `Evaluator` auf der vorgefilterten Menge (Nachfilter). PHP bleibt die Referenz (Nr. 14); der
    Vorfilter darf nie einen Datensatz ausschliessen, den PHP träfe, und ein Konformitätstest prüft auf allen drei
    Datenbanken, dass der gemischte Weg dasselbe ergibt wie reines PHP. Jede Auswahl hat eine **Klasse**, die Prüfer
    und Oberfläche zeigen: *ganz übersetzbar* (Zählen in einer Abfrage, Sprunglink in die gefilterte Datenansicht),
    *gemischt* (sofort „höchstens n“, genau als Arbeit) oder *nur PHP* (als Arbeit); für die beiden letzten zeigt der
    Sprunglink die eingefrorene Trefferliste der Instanz. Übersetzbar ist die Teilmenge des Zeilenrechts (Nr. 38)
    und dazu: feste Teile werden vorab ausgerechnet (`param()`, `today()`, `now()`, `add_days()` auf festen Werten,
    `@name.feld`), berechnete Felder gelten als Spalten, Feld gegen Feld für Zahl und Datum. Rechnen, `if`, Aggregate
    mit Vergleich, Text- und Plugin-Funktionen bleiben Nachfilter. **Text** wird in allen Bedingungskontexten
    (Zeilenrecht, Auswahl, Regel, Prozess) ohne Unterscheidung von Gross- und Kleinschreibung verglichen, sonst genau
    (Nr. 41); berechnete Felder, Sammeländerung und Auswertungen bleiben genau. Handelt eine Person (ad hoc,
    persönliche Definition, Nr. 51), filtern auch Pfade und `exists` der Bedingung nach ihren Zeilenrechten; bei
    Definitionen für alle gilt `scope: system` auf den deklarierten Tabellen (Nr. 49). Aggregate im Nachfilter sind
    für Personen gesperrt, bis B-210 (EdElling/SAFT-XT-planung#160) dasselbe für die Sammeländerung löst. Der
    **Sprunglink** ist ein vorübergehender Filter „Auswahl“ der Datenansicht nach dem Muster von `BulkChangeFilter`
    (`?bulk=`), mit der Bedingung in Worten; die Bedingung wird nicht in den Filament-Zustand je Feld übersetzt.
    Bedingungen an **einem** Datensatz (`if`, `wait when`, Regeln) rechnet weiter der `Evaluator`. *Warum:* Es gab
    vier Darstellungen einer Auswahl (Formel, Baum des Zeilenrechts, Filter der Auswertungen, Filter der
    Datenansicht) mit verschiedener Bedeutung: `<>` mit leerer Seite ist in der Formel falsch, der Filter „ungleich“
    der Auswertungen schliesst leere Werte ein; Textgleichheit war genau, ohne Gross-/Kleinschreibung oder nach
    Kollation. „Der Agent zählt 27“ und „die Vorschau zeigt 27“ müssen dasselbe sein. Nur PHP wäre ein Vollscan und
    liesse weder Zählen im Gespräch noch Sprunglinks zu; die ganze Sprache nach SQL brauchte Raw-SQL je Dialekt für
    Vergleiche, `if` und Rundung, und Plugin-Funktionen gingen nie; die Filter der Auswertungen kennen weder `or` noch
    `exists`. Ohne Zeilenrechte in Pfaden liesse sich über Zählungen auf nicht sichtbare Datensätze schliessen. Mit
    einer Textregel urteilen `select` und `if` im selben Prozess gleich. *Folge:* FORMULA_SPEC bekommt den Kontext
    „Auswahl“ mit Matrixspalte und Konformitätsfällen, bevor gebaut wird; der Übersetzer entsteht aus dem
    `RowFilterCompiler`, dessen Fälle `row` dabei bestehen bleiben, mit sofortigem Feature-Lauf auf drei Datenbanken.
    Der Prüfer nennt das nicht übersetzbare Glied und, wo möglich, die Umformung (`faellig_am <
    add_days(param(stichtag), -30)` statt `days_between(…) > 30`; ein berechnetes Feld statt eines Aggregats). Neue
    Lesestellen mit `scope: person` bzw. `system`. Die Filter der Auswertungen bleiben, wie sie sind. Die
    Filterdefinition aus AI_AGENTS.md V5 entfällt; ein „Erweiterter Filter“ für Anwenderinnen auf demselben Filter ist
    ein eigenes Thema (B-213, EdElling/SAFT-XT-planung#163).
    *Nachtrag P1a.1* (06.12.2026, EdElling/SAFT-XT-planung#175): Auswahl gebaut wie geplant (`SelectionAnalyzer`,
    `SelectionQuery`, `SelectionFilter` unter `app/DynamicData/Selection`, Modus „Auswahl“ in `RowFilterAnalyzer` und
    `RowFilterCompiler`), mit fünf Abweichungen. (1) `isblank()`, `exists()`, `user()` und Pfade über mehr als eine
    Stufe gibt es **nur im Vorfilter**; steht einer davon in einem Glied, das PHP rechnet, ist die Auswahl ungültig.
    Der `Evaluator` lernt sie nicht: `user()` ginge in PHP ohnehin nicht, weil Benutzerfelder in Formeln gesperrt sind;
    Referenz dieser Bausteine bleiben die Fälle `row`. (2) Werte eines **Auswahlfeldes** vergleicht die Auswahl ohne
    Gross-/Kleinschreibung und setzt sie auf die gespeicherte Schreibweise (`status = 'OFFEN'` filtert `offen`); sonst
    fiele eine solche Bedingung in den Nachfilter und der Sprunglink ginge nicht. Im Zeilenrecht bleibt der Wert genau.
    (3) Der **Sprunglink** trägt die Formel in der Adresse (`?where=<Formel>`, `DynamicDataPage::urlFor(…, where:)`),
    ohne Migration. Er öffnet nur *ganz übersetzbare* Auswahlen; für die übrigen meldet die Seite Glied und Grund und
    zeigt den gespeicherten Stand, bis es eingefrorene Trefferlisten der Instanz gibt (P1a.2). (4) **Zählen** mit
    Nachfilter ist sofort genau, solange der Vorfilter höchstens `APP_DATA_BULK_MAX` Datensätze liefert, darüber
    „höchstens n“. (5) `param()` und `@name.feld` kommen mit den Läufen (P1a.2). Glieder mit Rechnen nennen als Grund
    das Rechnen (vorher irreführend der Typ des Feldes auf der anderen Seite, auch im Zeilenrecht).
    *Nachtrag P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): `param()` und `@name.feld` sind feste Teile und gehen
    in den Vorfilter. `select` friert die Treffer mit ihrer Version in der Instanz ein (genau gezählt, auch mit
    Nachfilter; mehr als `APP_DATA_BULK_MAX` lehnt der Lauf ab). Der Sprunglink für eingefrorene Treffer ist
    `?process=<uuid>` (`ProcessHitsFilter`, `DynamicDataPage::urlFor(…, process:)`), ein vorübergehender Filter wie
    `?bulk=`, mit den Zeilenrechten der Person. Abweichung (11): Eine Karte mit Instanz führt immer auf die
    eingefrorene Liste, auch bei ganz übersetzbarer Auswahl, weil die Bedingung nach der Verarbeitung andere
    Datensätze träfe (beim Mahnlauf nicht mehr die eben gemahnten). Neue Felder ohne Wert vergleicht die Auswahl wie
    jede Formel als leer (`isblank(feld) or …`). Die Musikschule-Demo zeigt das mit ihrem Mahnlauf (App 1.10,
    `MusikschuleDemoSeeder::dunningRun()`).
    *Nachtrag B-226* (06.12.2026, EdElling/SAFT-XT-planung#190): Verneinung nur als `notexists(kind, bedingung[,
    verknüpfung])` (`whereNotExists`, sonst wie `exists()`), kein allgemeines `not()`: In SQL fiele `NOT (betrag > 5)`
    bei leerem Betrag weg, nach der Leer-Regel wäre es wahr; ein `not()` bräuchte leer-sichere Übersetzung jedes
    Vergleichs und eine PHP-Seite für den Nachfilter. `isblank(dateifeld)` heisst „keine Datei angehängt“ (`whereNull`,
    leere Dateifelder stehen als `NULL`, wie im Filter „Ohne Dateien“); jeder andere Gebrauch eines Dateifelds ist ein
    Fehler, auch im Nachfilter (Code `FormulaException::FINAL`). Beides nur in der Auswahl, nicht im Zeilenrecht:
    Sichtbarkeit nach dem Fehlen von Dateien oder Kind-Datensätzen ist nicht verlangt. Der Assistent · Daten kennt
    beides; die Meldung bei `count(kind)` nennt `exists`/`notexists` als Ausweg.

53. **Ein Ergebnis, zentral abgeleitete Sichten; die Karte ist ein Verweis** (04.12.2026, B-142, B-051, PROCESSES.md
    §5.1 und Fragen 23, 24, AI_AGENTS.md §5.2; Vertrag ab P1a, Projektor und Karten im Chat ab P6a). Ein Befehl
    (Nr. 47) liefert **ein** vollständiges Ergebnis nach seinem Ausgabeschema und filtert nie selbst. Daraus leitet
    SAFT an einer Stelle die Sichten ab: **Prozess** (alles, für Variablen und den nächsten Schritt), **Modell** (nur
    Eigenschaften bis zur Höchst-Datenstufe), **Person** (eine Karte) und **Protokoll** (Zählungen, Codes, Verweise,
    keine Werte; `process_steps` und Sitzung). Die **Datenstufe steht je Eigenschaft im Ausgabeschema**; ein zentraler
    Projektor erzeugt die Modell-Sicht. Eine Eigenschaft ohne Angabe gilt als Stufe 3, ein Test verlangt die Angabe
    für jeden Befehl; Schlüssel von Datensätzen sind Stufe 3. Die Datenstufe eines Befehls ist die kleinste Stufe, ab
    der er dem Modell überhaupt etwas liefert. Eine **Karte** besteht aus Art, Titel und einem **Verweis** (Auswahl
    nach Nr. 52, Datensatz, Instanz, Auswertungsdefinition, Datei einer Arbeit); SAFT löst ihn beim Anzeigen mit den
    aktuellen Rechten und Zeilenrechten der Person auf, Aktionen auf der Karte (in der Datenansicht öffnen,
    exportieren, als Auswertung speichern) führt SAFT mit den Rechten der Person aus. Die Kartenarten sind ein
    **geschlossener Satz**, von SAFT gerendert: Zahl, Trefferliste, Datensatz, Auswahl, Vorschau vorher → nachher,
    Auswertung, Datei, Anleitung mit Links, Instanz, Fehler; das Modell schreibt nie HTML, Plugin-Befehle verwenden
    diese Arten. Dieselben Karten zeigen die Vorschau eines Laufs und die Instanzseite. Im Chat bekommt jedes
    Werkzeugergebnis eine **Kennung**; das Modell verweist im Antworttext darauf, SAFT setzt die Karte ein, eine
    unbekannte Kennung fällt weg (wie `HelpAssistant::checkLinks()`), Zwischenschritte bleiben in der Schrittanzeige.
    Wählt die Person auf einer Auswahlkarte einen Datensatz, erfährt das Modell nur, dass gewählt wurde, und bekommt
    einen **undurchsichtigen Verweis**, den es als Parameter der Art „Datensatz“ in die Definition setzt; SAFT bindet
    ihn bei der Freigabe an den Schlüssel. **Fehler** folgen demselben Vertrag: Die Person sieht die Meldungen je
    Treffer, das Modell Code der `BusinessRuleException`, Feldname und Anzahl. Nach aussen gilt **MCP als
    Modell-Kanal** (Projektor mit Datenstufe), **REST als Programm der Person** (volle Ausgabe mit ihren Rechten).
    *Warum:* „Treffer sieht nur die Person“ war ein Grundsatz ohne Vertrag. Eine Stufe je Befehl ist zu grob:
    `record.search` liefert Anzahl und Zeilen, auf Stufe 1 gäbe es den Befehl für das Modell gar nicht, obwohl die
    Person die Liste sehen soll. Filtert jeder Befehl selbst, wird es bei einem neuen oder einem Plugin-Befehl
    vergessen; ohne Angabe Stufe 3 macht das Vergessen ungefährlich. Eine Kopie der Treffer im Verlauf zeigte später
    gelöschte oder nicht mehr erlaubte Datensätze und brauchte schon auf Stufe 1 eine Aufbewahrungsfrist. Freie
    Darstellung durch das Modell hiesse, dass die Daten durch das Modell müssen. Mit dem undurchsichtigen Verweis
    bleibt „die Definition enthält keine Schlüssel“ wahr, und „die Rechnung von Müller“ geht trotzdem auf Stufe 1; mit
    Fehlercodes kann der Agent einen gescheiterten Vorschlag nachbessern. *Folge:* `CommandResult` trägt die Ausgabe
    nach Schema und die Beschreibung der Karte; `outputSchema()` nennt die Stufe je Eigenschaft. Sitzung und
    Schrittprotokoll enthalten bis Stufe 2 keine Datensatzwerte, die Aufbewahrungsfrist für Sitzungen betrifft nur
    Stufe 3. Ein alter Chat zeigt bei Karten den heutigen Stand; Zahlen bleiben die von damals. Die Schwelle für
    kleine Anzahlen (AI_AGENTS.md Frage 1) hat ihren einen Ort im Projektor. Eigene Kartenarten für Plugins und
    „Schreiben nur über einen Vorschlag“ für externe Agenten (PROCESSES.md Frage 30) bleiben offen bis P7.
    *Nachtrag (04.12.2026):* Zum geschlossenen Satz der Kartenarten gehört der **Änderungsplan** für
    Strukturänderungen im Modus Gestalten (sicher, heikel, zerstörend, Nr. 6), nicht nur „vorher → nachher“ für
    Datensätze. Die Laufzeit aus A1 trägt beide Modi; die Anforderungen des Modus Gestalten stehen in AI_AGENTS.md
    §13.8.
    *Nachtrag P1a.1* (06.12.2026, EdElling/SAFT-XT-planung#175, Teil 2): Das Ausgabeschema nennt die Stufe unter
    `x-data-level` an **jeder** Eigenschaft, auch in `items` und `additionalProperties`; `dataLevel()` ist die
    kleinste Stufe darin, und `CommandOutputSchemaTest` prüft beides für jeden eingetragenen Befehl (statt „ohne Angabe
    Stufe 3“ zur Laufzeit gilt so schon beim Bauen: keine Eigenschaft ohne Angabe). `CommandResult` trägt Ausgabe und
    Karte; die Karte (`Card`, `CardKind` mit dem ganzen geschlossenen Satz) ist ein Wertobjekt ohne Oberfläche,
    `Card::url()` löst den Verweis mit den aktuellen Rechten auf: Sprunglink `?where=` nur für eine ganz übersetzbare
    Auswahl, sonst `null` bis zur eingefrorenen Trefferliste (P1a.2). `record.search` und `record.count` liefern die
    Karte Trefferliste, `record.get` die Karte Datensatz, `record.statistics` keine. Projektor und Schwelle für kleine
    Anzahlen kommen wie vorgesehen mit A1 bzw. B-215 (entschieden in Nr. 61, umgesetzt mit A1 Teil 2).
    *Nachtrag P1a.2* (06.12.2026, EdElling/SAFT-XT-planung#176): Karten `Card::preview()` und `Card::instance()`;
    `Card::url()` führt auf die Instanzseite bzw. mit Auswahl auf `?process=` (Nr. 52, Abweichung 11). Die Sicht
    **Protokoll** ist `process_steps`: je Treffer und Block Befehl, Zustand, Dauer und bei Fehlern Code und Feld,
    **nie Werte** (Entscheid 06.12.2026); die Meldung für die Person leitet `ProcessStepMessage` aus dem Code ab. Die
    **Zusammenfassung** eines Laufs in Sätzen (`ProcessSummary`) ist eine weitere Sicht derselben Definition:
    Beschreibung vorn, Auswahl „nach einer Bedingung“ mit eingeklappter genauer Bedingung, feste Werte und Parameter
    mit ihrer Bezeichnung; dieselben Sätze zeigt der Startdialog. Bedingungen ganz in Worten sind B-222
    (EdElling/SAFT-XT-planung#177). Abweichung (8): `ProcessDefinition` stand in Teil 1 mit einer Testmethode in
    `app-scoped-models.json`; seit Teil 2 prüft `ProcessDefinitionBoundaryTest` sie über die Resource (Nr. 60).
    *Nachtrag A1a* (06.12.2026, EdElling/SAFT-XT-planung#189): Der Projektor ist noch nicht gebaut. Die Werkzeuge der
    ersten Etappe (`schema`, `pages`, `validate`, `ask_user`) sind keine Befehle des Katalogs, sondern Sichten für das
    Modell auf Datenmodell, Menü und Prüfergebnis; sie liefern keine Datensatzwerte und stehen deshalb ausserhalb des
    `ApiManifest`. Die einzige Verweisform in der Antwort ist bisher der Seitenlink `[Text](page:KEY)`: `KEY` ist der
    Kurzschlüssel eines Menüeintrags der Person (`PersonMenu::key`), `DataAssistant::html()` setzt Pfad und Bezeichnung
    ein, unbekannte Schlüssel und Links nach aussen werden Text. Karten über Kennungen, Sprunglinks und die Schwelle aus
    Nr. 61 kommen mit A1b.
    *Nachtrag A1b* (06.12.2026, EdElling/SAFT-XT-planung#191): Der Projektor ist `App\Commands\ModelView` und gilt für
    jedes Werkzeug, das einen Befehl des Katalogs aufruft (`CommandTool`; heute `record_count` und `record_statistics`,
    mit `_`, weil der Anbieter keine Punkte in Werkzeugnamen erlaubt). Eigenschaften ohne Schema fallen weg. **Karten
    über Kennungen:** SAFT gibt jedem Werkzeugergebnis mit Karte eine Kennung (`c1`, `c2`, … je Sitzung), schreibt sie
    vorn in das Ergebnis für das Modell und hält die Karte mit der genauen Zahl in den Metadaten des Ergebnisblocks, die
    nie an den Anbieter gehen. Das Modell setzt `[[card:c1]]` in die Antwort; `DataAssistant::html()` zeigt die Karte
    mit `Card::url()` und den Rechten beim Anzeigen, eine unbekannte Kennung fällt weg. Den Sprunglink `?where=` gibt es
    nur für eine ganz übersetzbare Auswahl, sonst steht auf der Karte ein Hinweis ohne Link; `?process=` löst
    `Card::url()` seit P1a.2 auf, Karten aus Läufen entstehen im Assistenten erst, wenn er Läufe vorschlägt (P6a).
    `record.search` und `record.get` bietet der Assistent dem Modell noch nicht an, ihre Zeilen sind Stufe 3.
    *Nachtrag P6a.1a* (08.12.2026, EdElling/SAFT-XT-planung#196): Karten der Art **Instanz** entstehen jetzt im Chat:
    `propose_process` und `process_status` liefern eine Karte, die SAFT mit dem heutigen Zustand als Badge und dem Link
    „Ansehen und freigeben“ bzw. „Lauf öffnen“ zeigt. Das Modell spricht einen Lauf nur über die Kennung seiner Karte an
    (`RunReference` löst `c1`, `c2`, … in der Sitzung auf), nie über die UUID – der undurchsichtige Verweis dieser
    Entscheidung. Fehler aus Probelauf und `process.status` erreichen das Modell als Code, Feld und Anzahl (PROCESSES.md
    Frage 24); die Meldung je Treffer sieht nur die Person, weil sie Werte enthalten kann. Anzahlen gehen durch den
    Projektor mit der Schwelle (Nr. 61, 62). Endet eine Runde an einer Grenze, stehen ihre Karten unter der Meldung
    (Nachtrag zu Nr. 57).
    *Nachtrag P6a.1b* (08.12.2026, EdElling/SAFT-XT-planung#197): Neue Kartenart **Auswahl** (`Card::selection()`) aus
    dem Werkzeug `choose_record` (Tabelle, Bedingung, Frage; Stufe 1, das Modell erfährt nur die Anzahl über den
    Projektor). Das Werkzeug beendet die Runde wie eine Rückfrage (`AgentLoop::ENDS_TURN`). Die Karte zeigt höchstens
    20 Treffer (`RecordChoices::LIMIT`) mit derselben Bezeichnung wie die Auswahl „Datensatz“ im Startdialog, gelesen
    mit den Rechten der Person beim Anzeigen; gewählt wird nur auf der Karte, mit der die letzte Runde endete, und nur
    ein Treffer, den die Karte jetzt zeigt. Die Wahl wird eine Nachricht der Person mit dem undurchsichtigen Verweis
    **`rN`** (`RecordReference`, je Sitzung fortlaufend); Tabelle und Schlüssel stehen in `TextBlock::$meta`, das nie
    an den Anbieter geht. **Rückfluss als Parameter:** `draft_select` setzt einen Verweis als Parameter der Art
    `record` (`params: [{name, label, ref}]`, höchstens drei), die Bedingung vergleicht ein Verknüpfungsfeld mit
    `param(name)`. Die Definition enthält keinen Schlüssel; die Bindung Parameter → Verweis liegt im Entwurf, gebunden
    wird beim Vorschlagen (Nachtrag zu Nr. 65). Abweichung: Der Parameter vergleicht nur Verknüpfungen (Nr. 63);
    „genau diesen einen Datensatz“ (Vergleich mit `id`) kennt die Auswahlsprache nicht.
    *Nachtrag B-227* (09.12.2026, EdElling/SAFT-XT-planung#198): `record.statistics` gibt jetzt eine Karte
    **Trefferliste** aus (Titel „Kennzahlen in …“, Sprunglink wie bei `record.count`). Eine Karte kann neben der Zahl
    **genaue Kennzahlen** tragen (`ToolOutcome::$figures`, Bezeichnung, Wert, Nachkommastellen; im Verlauf der Sitzung
    gespeichert wie die Zahl); `record_statistics` zeigt die Anzahl und je Zahlenfeld Summe und Durchschnitt. Wie die
    Zahl gehen die Kennzahlen nie an das Modell.
    *Nachtrag P6b.1a* (10.12.2026, EdElling/SAFT-XT-planung#208): Die Karte **Änderungsplan** (`CardKind::ChangePlan`)
    entsteht mit `propose_model` (Nr. 70). Unter dem Vorschlag zeigt SAFT, was entsteht („2 Tabellen, 5 Felder“); die
    Seite zeigt bei einer bestehenden App die geplanten Schritte, die nur Hinzufügen sein dürfen.

54. **Das Modell übersetzt, SAFT führt aus; freigegeben wird ein eingefrorenes Objekt** (04.12.2026, B-051,
    AI_AGENTS.md §5.1 und §9 Vorschläge 1 und 5; gilt für die bestehenden Assistenten schon heute, für den Agenten ab
    A1). Sprachmodelle erzeugen **Definitionen in SAFTs geschlossenen Sprachen**: Formel, Auswahl (Nr. 52),
    Prozessdefinition (Nr. 48), Struktur- und Auswertungsdefinition (`saft-schema/1`, `saft-app/1`,
    `ReportDefinition`, Dokumentvorlage). SAFT prüft jede Definition vollständig gegen das Datenmodell, löst sie mit
    den Rechten des Akteurs auf und führt sie über die bestehenden Wege aus (Nr. 11, `DynamicSchemaService`). Nichts
    wird ausgeführt, weil das Modell es sagt: Lesende Befehle ruft der Agent direkt, alles Verändernde entsteht nur
    aus einer geprüften Definition (Nr. 47). Was die Person freigibt, ist ein **eingefrorenes Objekt** mit Definition,
    Grenzen und Prüfergebnis: im Modus Daten die Instanz im Zustand `proposed` (Nr. 50), im Modus Gestalten der
    Vorschlag im Formular bzw. der Änderungsplan (Nr. 6). Aus dem Gesprächsverlauf wird nie ausgeführt; jede Änderung
    ist ein neuer Vorschlag mit neuer Freigabe. *Warum:* Eine geschlossene, prüfbare Sprache ersetzt das Vertrauen in
    die Ausgabe eines Modells; aus demselben Grund erzeugt der Auswertungs-Assistent kein SQL. „Erst vorschlagen, dann
    handeln“ wird so eine Eigenschaft der Architektur, nicht des Prompts. Audit, Rücknahme, Freigabe durch Dritte und
    externe Agenten brauchen ein Objekt, das sich nach der Freigabe nicht mehr ändert. *Folge:* Was die Sprachen nicht
    ausdrücken, entsteht nicht im Gespräch, sondern als Befehl des Kerns oder eines Plugins (PROCESSES.md Frage 43).
    Kein Werkzeug nimmt SQL, Eloquent-Aufrufe oder Code entgegen.
    *Nachtrag P6a.1a* (08.12.2026, EdElling/SAFT-XT-planung#196): Das eingefrorene Objekt im Modus Daten ist die
    Instanz im Zustand `proposed` (Nr. 65) mit Definition, eingefrorenen Treffern, Grenze und Prüfergebnis samt
    Probelauf. Eine Nachbesserung im Gespräch ist ein neuer Vorschlag; der offene derselben Sitzung wird `replaced`.
    Heikle Befehle (`record.delete`, `record.update_where`) bestätigt die Person je Schritt einzeln, `max_records` ist
    Pflicht. Abweichung: Die Methode des Vorschlagsvertrags heisst `ProposalType::propose()` statt `apply()`. Sie legt
    nur das eingefrorene Objekt an und gibt die Karte zurück; angewendet wird erst mit der Freigabe durch die Person
    (`ProcessService::approve()`). *Warum:* `apply()` legte nahe, dass der Vorschlagstyp etwas ausführt – genau das
    schliesst diese Entscheidung aus.
    *Nachtrag P6b.1a* (10.12.2026, EdElling/SAFT-XT-planung#208): Das eingefrorene Objekt des Schritts Datenmodell ist
    der **Vorschlag in der Sitzung** (`AppModelProposal`): Entwurf, Hash und die Signatur des Änderungsplans (Art,
    Aktion, Bezeichnung je Schritt). Angewendet wird nur, solange der Hash zum Entwurf passt; beim Ergänzen wird der
    Plan vor dem Anwenden neu berechnet und mit der Signatur verglichen, eine Abweichung („veraltet“) bricht ab. Die
    Person wendet ihn mit **App erzeugen** bzw. **Ergänzungen anwenden** als Arbeit an (Nr. 70).

55. **Datenstufen: was ein Modell sehen darf** (04.12.2026, B-051, AI_AGENTS.md §5.2 und §9 Vorschlag 2; umgesetzt
    ab P1a.1 im Ausgabeschema, ab A1 im Projektor). Vier Stufen: **0** Metadaten (Schema, Regeln, Rechte, Menü,
    Handbücher, Definitionen), **1** dazu Statistik (Anzahlen, Füllgrade, Wertebereiche, Verteilungen, Ergebnis einer
    Vorschau als Zahlen), **2** dazu Auswahlwerte und Beispielformate, **3** Datensätze und Dateien. Die Vorgabe ist
    Stufe 1; Stufe 2 ist die bestehende Einstellung „Werte von Auswahlfeldern übertragen“ (`ai_send_choices`); Stufe 3
    ist ab Werk aus. Die **Höchststufe gehört zum Anbieter-Eintrag**, begrenzt durch eine Obergrenze je Installation;
    je App folgt sie später der Kette aus Nr. 51. Stufe 3 gibt es in der Vorgabe nur bei einem als lokal
    gekennzeichneten Anbieter; ein Super-Admin kann sie für einen Cloud-Anbieter ausdrücklich freischalten, mit
    Hinweis auf Anbieter und Region (`ai_inference_geo`) und mit einer Aufbewahrungsfrist für Sitzungen. Durchgesetzt
    wird die Stufe an einer Stelle: je Eigenschaft im Ausgabeschema eines Befehls und im Projektor (Nr. 53); ein
    Befehl oberhalb der Höchststufe existiert für das Modell nicht. Der Modus Gestalten arbeitet auf Stufe 0
    (Nr. 51). *Warum:* Die Zusage „nie Datensätze an das Modell“ bleibt die Vorgabe, ohne Stufe 3 für ein lokales
    Modell zu verbauen; eine Werkzeugschicht mit Stufen statt zwei Architekturen „mit“ und „ohne“ Daten. Am Anbieter
    statt an der Installation, weil der Modus Daten mit einem lokalen Modell auf Stufe 3 und der Modus Gestalten in
    der Cloud auf Stufe 0 nebeneinander möglich sein sollen. Eine Freischaltung statt eines Verbots, weil manche
    Organisationen einen Cloud-Anbieter vertraglich abgesichert haben; die Entscheidung soll dann bewusst und sichtbar
    fallen. *Folge:* Bis Stufe 2 enthalten Sitzungen keine Datensatzwerte (Nr. 53); Prompt-Caching wirkt voll, die
    Fläche für eingeschleusten Text bleibt klein. Unscharfe Suche in Freitext, das Erklären eines Datensatzes und das
    Lesen von Dokumenten brauchen Stufe 3. Die Schwelle für kleine Anzahlen auf Stufe 1 braucht eine Kennzeichnung
    „personenbezogen“ (B-215, EdElling/SAFT-XT-planung#165; entschieden in Nr. 61). Neue Einstellungen kommen in die
    Tabelle des Sysadmin-Handbuchs.
    *Nachtrag A1b* (06.12.2026, EdElling/SAFT-XT-planung#191): Die Höchststufe des Modus Daten ist bis zur
    Höchststufe je Anbieter-Eintrag (B-052) 1, mit `ai_send_choices` 2 (`DataProfile`). `record.statistics` liefert
    auf Stufe 0 nur die Tabellen; `min`/`max` sind Feldwerte (`x-field-value`), Verteilungen Stufe 2. Die Schwelle ist
    die Einstellung `ai_personal_threshold` (Vorgabe 5) unter den KI-Einstellungen, in der Datenbank wie alle
    Einstellungen der Assistenten; gekennzeichnet wird nach Nr. 62 je Tabelle.

56. **Der Assistent handelt als die Person; Rechte prüft der Befehl** (04.12.2026, B-051, AI_AGENTS.md §9
    Vorschlag 3; umgesetzt ab A1). Jeder Befehl, den der Assistent aufruft, läuft als die bedienende Person in ihrer
    App, mit ihren Tabellen- und Zeilenrechten (Nr. 37, 39) und mit den simulierten Rollen unter „Ansicht als Rolle“.
    Das Modell hat keine eigenen Rechte; kein Prompt ändert, was erlaubt ist. Geprüft wird im Befehl (`authorize()`,
    Nr. 47), nie in der Werkzeugschleife und nie durch eine Anweisung an das Modell. `withoutAuthorization()` und
    `withoutRowAccess()` sind unter `app/Ai` verboten (Architekturtest). Für den **Super-Admin** gibt es keine
    Sonderregel: Der Assistent handelt als die Person, bei einem Super-Admin also mit allen Rechten, wie von Hand; wer
    das nicht will, arbeitet unter „Ansicht als Rolle“. *Warum:* Rechte dürfen nicht von der Formulierung eines
    Prompts abhängen. Eine eigene Regel für Super-Admins wäre eine zweite Stelle, die die Rolle erkennt (Nr. 9), und
    eine Abweichung von „handelt als die Person“, die an jeder Lesestelle neu begründet werden müsste. *Folge:* Die
    Lesestellen der vom Assistenten aufgerufenen Befehle stehen mit `scope: person` in `read-sites.json` (Nr. 24). Der
    Akteur „deklarierte Wirkung“ (Nr. 49) ist dem Modus Daten verschlossen (Nr. 51). Jeder Aufruf steht mit Person,
    Befehl und Ergebnis in Kurzform im Protokoll der Sitzung.
    *Nachtrag A1a* (06.12.2026, EdElling/SAFT-XT-planung#189): Die Werkzeuge lesen mit den Rechten der Person, auch in
    der Rollen-Simulation: Tabellen über `DataAccess::current` und `PersonSchema`, das Menü über `PersonMenu` (beide aus
    dem Hilfe-Assistenten herausgelöst und dort weiter genutzt); eine Tabelle ohne Leserecht ist für das Modell
    `unknown_table`. `ArchitectureTest::test_the_assistant_never_bypasses_permissions` verbietet unter `app/Ai` das
    Abschalten von Rechten oder Zeilenrechten. Das Protokoll der Sitzung sind die Blöcke in `assistant_messages`
    (Werkzeugaufruf und Ergebnis); die Oberfläche zeigt daraus die Schritte. Neue Lesestellen über `DynamicRecord` gibt
    es in A1a nicht.

57. **SAFT treibt die Werkzeugschleife; der Anbieter steht hinter einem neutralen Vertrag** (04.12.2026, B-051,
    AI_AGENTS.md §5.6, §7, V1 und §9 Vorschlag 9 zum Teil; umgesetzt ab A1). Die Schleife „Modell → Werkzeuge →
    Modell“ läuft in SAFT (`app/Ai`), nicht beim Anbieter: Zwischen den Aufrufen werden Rechte geprüft (Nr. 56),
    Grenzen gezählt (Runden, Werkzeugaufrufe, Tokens) und Ergebnisse projiziert (Nr. 53). Ein gehosteter Agentendienst
    eines Anbieters, der Werkzeuge selbst ausführt, wird nicht verwendet. Der Anbieter ist eine Umsetzung des
    Vertrags `AgentClient` mit einem **anbieterneutralen Nachrichtenmodell**: Blöcke für Text, Werkzeugaufruf,
    Werkzeugergebnis, Dokument und Bild gehören von Anfang an dazu, auch wenn die erste Umsetzung die beiden letzten
    nicht nutzt. Jede Runde ist eine Arbeit (Nr. 19, `LongSteps`); die Sitzung wartet, nicht die Arbeit. *Warum:*
    Rechte, Transaktion, Protokoll, Datenstufe und Freigabe liegen in SAFT; wer die Schleife nicht treibt, kann sie
    nicht durchsetzen. Installationen laufen über verschiedene Zugänge (direkt, Bedrock, Vertex) und später lokal; ein
    Dienst eines Anbieters bände alle an ihn. Dokument- und Bildblöcke im Vertrag kosten jetzt nichts und ersparen
    später den Umbau für Stufe 3 (Nr. 55). *Folge:* Ein zweiter Treiber für lokale Modelle (OpenAI-kompatibel),
    Fähigkeitsprofil je Modell und Eignungstest sind damit möglich, aber noch nicht entschieden; sie gehören zu B-052
    (EdElling/SAFT-XT-planung#48). Ebenso offen bleibt die lokale Verarbeitung von Dokumenten (AI_AGENTS.md §9
    Vorschlag 8). Die Schleife muss mit einer Textantwort statt eines Werkzeugaufrufs umgehen können; Eingaben jedes
    Werkzeugaufrufs werden gegen das Schema geprüft, bevor der Befehl läuft.
    *Nachtrag A1a* (06.12.2026, EdElling/SAFT-XT-planung#189): Gebaut wie beschrieben in `App\Ai\Agent`: Blöcke,
    `AgentMessage`, `AgentReply`, Vertrag `AgentClient` mit `AnthropicAgentClient` (direkt, Bedrock, Vertex). Eine Runde
    ist die Arbeit `AssistantTurnWork` (`assistant_turn`); jeder Schritt ist ein Modellaufruf mit den Werkzeugen danach
    (`AgentLoop::step`). Grenzen in `config/ai.php` unter `agent`: höchstens 8 Modellaufrufe und 20 Werkzeugaufrufe je
    Runde, als Verlauf die letzten 10 Fragen; ohne `.env`-Variable. Eingaben prüft der `SchemaValidator`; Fehler gehen
    als Werkzeugergebnis mit Code an das Modell (`invalid_input`, `unknown_tool`, `forbidden`, Code der
    `BusinessRuleException`). Eine Textantwort beendet die Runde, `ask_user` ebenso mit einer Rückfrage; Verweigerung,
    abgeschnittene Antwort und Anbieterfehler werden eine Fehlermeldung in der Sitzung, die nicht in den Verlauf geht.
    Das Tageslimit zählt eine Runde als eine Anfrage; Tokenbudget je Sitzung und Modell je Werkzeug folgen mit A1b.
    *Nachtrag A1b* (06.12.2026, EdElling/SAFT-XT-planung#191): **Tokenbudget je Sitzung** `ai_session_token_budget`
    (Vorgabe 200 000, Eingabe und Ausgabe zusammen, 0 = ohne Grenze), geprüft vor jeder Frage und vor jedem
    Modellaufruf (`AgentLoop::overBudget()`); danach beginnt die Person eine neue Sitzung. Statt eines Modells je
    Werkzeug gibt es ein **Modell je Assistent** (B-128, EdElling/SAFT-XT-planung#34): `AiPurpose` (Hilfe,
    Auswertungen, Tabellen, Dokumentvorlagen, App-Designer, Daten), Einstellung `ai_models`, leer = das allgemeine
    Modell; jeder Client bekommt seinen Zweck über `withPurpose()`. Ein Modell je Werkzeug hätte innerhalb einer Runde
    den Zwischenspeicher des Anbieters verworfen. Das Änderungsprotokoll nennt je Runde Modell, Tokens und die Zahl der
    Werkzeugaufrufe (`werkzeuge`); jedes Werkzeugergebnis trägt seine Dauer in den Metadaten.
    *Nachtrag P6a.1a* (08.12.2026, EdElling/SAFT-XT-planung#196): Die Grenze liegt bei **12 Modellaufrufen** je Runde
    (`agent.max_model_calls`, keine `.env`-Variable), die Werkzeugaufrufe bleiben bei 20. Der letzte erlaubte Aufruf
    geht mit `AgentClient::turn(…, answer: true)`: Das Modell muss antworten und darf kein Werkzeug rufen (beim
    Anthropic-Client `tool_choice: none`); die Werkzeuge gehen trotzdem mit, weil der Verlauf Aufrufe enthält und der
    Zwischenspeicher sie braucht. Endet eine Runde dennoch an einer Grenze, zeigt der Chat die Meldung und darunter die
    Karten der Runde; die Person fragt im selben Gespräch weiter. *Warum:* In einer Live-Probe (08.12.2026) reichten
    8 Aufrufe für Entwurf, Prüfung und Vorschlag eines Laufs nicht, und eine an der Grenze beendete Runde liess die
    Person ohne Antwort, obwohl schon Karten entstanden waren.
    *Nachtrag B-233* (09.12.2026, EdElling/SAFT-XT-planung#204): Die Schleife läuft für jedes Profil gleich; das Profil
    nennt seinen Zweck (`AgentProfile::purpose()`, für Modell und Protokoll), der Assistent für Läufe hat
    `AiPurpose::Processes`. `ToolRegistry` wählt nach Modus und `available()` des Werkzeugs.
    *Nachtrag P6b.1a* (10.12.2026, EdElling/SAFT-XT-planung#208): Das Profil `AppModelProfile` (Zweck
    `AiPurpose::AppDesigner`) schickt höchstens zwei gecachte Systemblöcke (Anweisungen; Kontext mit Stand der App und
    Fachkonzept) und den Entwurf ungecacht, damit mit den Werkzeugen die Grenze des Anbieters für Cache-Marken hält.
    Das Anwenden ist eine eigene Arbeit (`app_model_apply`, `LongSteps`), nicht Teil der Runde; ihr langer Schritt
    rechnet mit `AI_DESIGNER_TIMEOUT` je Übersetzungsanfrage.

58. **Der Web-Cron ist ein weiterer Auslöser, kein eigener Mechanismus** (05.12.2026, B-117). Für Hosting ohne
    Cron-Dienst ruft ein externer Dienst `/web-cron` auf. Die Adresse tut dasselbe wie der Cron-Eintrag:
    `TaskRunner::runDue()`, dann `work:run` – mit einem Zeitbudget unter `max_execution_time` (`TimeLimit`), nach dem
    keine weitere Aufgabe beginnt. Sie läuft ohne Session, ist durch ein Token aus der `.env` geschützt (ohne Token
    gibt es sie nicht), nimmt Aufrufe nur im Mindestabstand an und antwortet nur mit Zahlen. *Warum:* Zeitpläne
    und Weckzeiten (Nr. 48) sollen auch auf einem Webspace ohne Cron gelten; ein zweiter Ablauf neben `TaskRunner` und
    `WorkRunner` hätte eigene Sperren, ein eigenes Protokoll und einen eigenen Herzschlag gebraucht. *Folge:* Ein
    Aufruf zählt als Lauf des Schedulers (Herzschlag). Aufgaben bleiben unteilbar: Eine Aufgabe, die länger dauert
    als das Zeitlimit des Webservers, gehört in eine Arbeit (Nr. 19) oder auf die Konsole. Neue Aufgabenarten dürfen
    sich nicht darauf verlassen, im Cron-Prozess ohne Zeitlimit zu laufen.
59. **Der Web-Cron lässt sich in der Oberfläche einrichten; die `.env` bleibt Vorgabe** (05.12.2026, B-218, ergänzt
    Nr. 58). Token, Zeitbudget und Mindestabstand stehen in den globalen Einstellungen (`AppSettings`, das Token
    verschlüsselt); `App\Tasks\WebCronConfig` ist die eine Stelle, die den wirksamen Wert bestimmt: eingeschaltet und
    mit Token gilt das Token der Oberfläche, sonst `WEB_CRON_TOKEN`; leere Werte fallen auf `WEB_CRON_BUDGET` und
    `WEB_CRON_MIN_INTERVAL` zurück. Das Token entsteht nur über die Aktion „Token erzeugen“ (48 zufällige Zeichen),
    ist danach einmal sichtbar und gelangt nie wieder ins Formular. Es gilt das Recht der globalen Einstellungen
    (`settings.app.update`), kein eigenes. *Warum:* Ein Webspace ohne Cron hat oft auch keinen SSH-Zugang, also
    keinen bequemen Weg zur `.env`; ein eigenes Recht oder „nur Super-Admin“ wäre eine Sonderregel neben SMTP-Passwort
    und KI-Schlüssel, die derselbe Personenkreis schon setzt. *Folge:* „Aus“ in der Oberfläche schaltet nur das Token
    der Oberfläche ab; ein `WEB_CRON_TOKEN` in der `.env` gilt dann weiter, und die Seite sagt das. Änderungen stehen
    im Änderungsprotokoll der Einstellungen, das Token maskiert. Zeitpunkt und Ergebnis des letzten Aufrufs liegen
    im Cache (wie der Herzschlag), nicht in der Datenbank.
60. **Eine Rolle wirkt in ihrer App; Systemrechte nur im Profil** (05.12.2026, B-187 A1, EdElling/SAFT-XT-planung#170,
    APP_ADMIN.md §3–§5 und §9; ergänzt Nr. 5 und Nr. 35). Jedes Recht gehört zu einer von drei Klassen (App, System,
    persönlich), festgehalten in `App\Apps\PermissionScopes`; ein Recht ohne Zuordnung lässt einen Test fehlschlagen.
    App-Rechte werden nie mit `can()` allein geprüft, sondern über `AppPermissions` gegen die App des Objekts: Eine
    Rolle mit App gibt sie nur für Objekte ihrer App, solange diese aktiv ist, ein Profil für alle Apps (auch
    inaktive) und für Objekte ohne App, ein direkt vergebenes Recht überall. Durchgesetzt wird an drei Stellen je
    Objektart: Policy (Trait `ChecksAppPermissions`, abhängige Objekte erben die App ihres Elternobjekts),
    Listenabfrage (`AppPermissions::scope()`, ein fremdes Objekt endet in 404) und Speichern gegen die resultierende,
    auch abgeleitete App (`StoresInPermittedApp`, `DerivesAppId`); ein Wechsel der App verlangt das Recht in beiden
    Apps, ebenso „In andere App verschieben“. Systemrechte wirken nur über ein Profil und stehen in keiner Rolle mit
    App; die Umstellung (Migration 115) teilt bestehende Rollen in Rolle und Profil `<rolle>-system` mit denselben
    Mitgliedern und SSO-Zuordnungen. Wer Rollen einer App verwaltet, bearbeitet und vergibt nur, was zu dieser App
    gehört; die Grenze ist die App, nicht das einzelne Recht (A2). Benutzerkonten bleiben zentral, zugewiesen werden
    Rollen mit dem App-Recht `roles.assign` (A3). Tabellen anbinden braucht bis zur Freigabe von Verbindungen je App
    (A6) zusätzlich das Systemrecht `database_connections.view`. *Warum:* Verwaltung an die Fachabteilung abgeben,
    ohne Rechteausweitung; heute zählte Spatie jedes Recht jeder Rolle in allen Apps. *Folge:* Architekturtest gegen
    `can('<App-Recht>')` mit schrumpfender Ausnahmeliste (Rollen bis A2, Seite „Apps“ bis A4), Inventur
    `tests/Fixtures/app-scoped-models.json` mit Meta-Test und Sicherheitsfällen (`AppBoundaryTestCase`), App-Rechte
    gelten bei mehreren Apps nur noch in der App der Rolle (Hinweis im Systemprotokoll und in den Release-Notes);
    Plugin-API unverändert.

61. **„Personenbezogen“ je Feld; die Schwelle für kleine Anzahlen sitzt im Projektor** (06.12.2026, B-215,
    EdElling/SAFT-XT-planung#165, AI_AGENTS.md §5.2 und Frage 1; ergänzt Nr. 53 und 55; umgesetzt mit A1 Teil 2,
    v0.15.0). Gekennzeichnet wird **je Feld** (`custom_fields.is_personal`), auch bei angebundenen Tabellen; eine
    Tabelle gilt als **personenbezogen**, wenn mindestens eines ihrer aktiven Felder es ist. Die Systemspalten
    (erstellt/geändert von) zählen nicht mit. Es kennzeichnet, wer die Struktur der Tabelle bearbeiten darf, im
    Table-Designer neben der Feldbeschreibung (B-172); der Tabellen-Assistent und der App-Designer schlagen die
    Kennzeichnung vor, Felder vom Typ „Benutzer“ sind beim Anlegen vorbelegt, die Demo-Apps sind gekennzeichnet. In
    `saft-schema/1` und `saft-app/1` steht sie als optionaler Schlüssel `personal: true` je Feld (additiv; ältere
    Fassungen ignorieren ihn). Durchgesetzt wird sie an **einer** Stelle, im Projektor der Modell-Sicht (Nr. 53):
    (1) Bei einer personenbezogenen Tabelle sieht das Modell eine Anzahl von 1 bis unter der **Schwelle** als
    „weniger als n“; 0 und Anzahlen ab der Schwelle bleiben genau. Das gilt für jede Anzahl von Datensätzen, also
    auch für Füllgrad, Anzahl verschiedener Werte und Verteilung in `record.statistics` und für die Zahlen einer
    Vorschau. (2) Wertebereiche (`min`, `max`) eines personenbezogenen Felds gelten für das Modell als Stufe 3 und
    fallen unterhalb davon weg. Die Schwelle ist eine **Einstellung** bei den KI-Einstellungen (Datenbank, keine
    `.env`), Vorgabe 5, 0 schaltet sie aus. Die Person sieht auf ihrer Karte immer die genaue Zahl. Das
    Ausgabeschema eines Befehls kennzeichnet Anzahlen mit `x-count` und Feldwerte mit `x-field-value`; der Befehl
    nennt die Tabelle im Ergebnis und filtert weiterhin nie selbst. *Warum:* Je Tabelle wäre zu grob, denn der
    kleinste Wert eines Geburtsdatums verrät eine Person auch bei vielen Datensätzen; nur je Feld liesse offen, wann
    Anzahlen geschützt werden. Eine Quelle (das Feld) statt zweier Kennzeichnungen vermeidet Widersprüche. 0 bleibt
    genau, weil „keine Buchung ohne Beleg“ die häufigste nützliche Antwort ist. Eine Einstellung statt eines festen
    Werts, weil Organisationen unterschiedliche Vorgaben haben. *Folge:* Die Schwelle mindert das Risiko, sie
    anonymisiert nicht: Über Differenzen mehrerer Zählungen lassen sich Einzelwerte weiterhin erschliessen; das
    steht im Administrator- und Sysadmin-Handbuch. `x-count` und `x-field-value` gehören zum Befehlsvertrag, die
    Plugin-API bekommt mit der Umsetzung eine neue Version. Migration für `custom_fields.is_personal`. Die
    Kennzeichnung ist Grundlage für ein späteres Löschkonzept (Nr. 18) und für Hinweise beim Export und im Portal;
    beides ist nicht Teil dieses Entscheids.
    *Nachtrag* (06.12.2026, EdElling/SAFT-XT-planung#191): Vor der Veröffentlichung geändert: Gekennzeichnet wird je
    Tabelle, und eine Bedingung, die eine gekennzeichnete Tabelle liest, zählt mit (Nr. 62). Schwelle, Ort im Projektor,
    `x-count`, `x-field-value` und die *Folge* zur Anonymisierung gelten weiter.

62. **„Personenbezogen“ je Tabelle; die Bedingung zählt mit** (06.12.2026, B-215, EdElling/SAFT-XT-planung#165 und
    #191; ersetzt die Kennzeichnung je Feld aus Nr. 61, Schwelle und Projektor bleiben; umgesetzt mit A1b, v0.15.0).
    Gekennzeichnet wird **die Tabelle** (`custom_tables.is_personal`), im Table-Designer bei den Angaben zur Tabelle und
    bei angebundenen Tabellen im Formular der Anbindung. Eine neue Tabelle mit einem Feld vom Typ „Benutzer“ ist ohne
    andere Angabe gekennzeichnet; fügt jemand im Table-Designer das erste solche Feld hinzu, schaltet SAFT die
    Kennzeichnung mit einem Hinweis ein (abschalten bleibt möglich). Einlesen, App-Aktualisierung und Assistenten setzen
    sie nur ausdrücklich. In `saft-schema/1` und `saft-app/1` ist sie der optionale Schlüssel `personal` der Tabelle;
    `false` steht nur bei einer Tabelle mit Feld vom Typ „Benutzer“, damit die Vorbelegung sie beim Einlesen nicht
    einschaltet. Der Tabellen-Assistent schlägt sie beim Anlegen vor, der App-Designer je Tabelle; bei einer bestehenden
    Tabelle ändert die Person sie im Formular (das Schema der Änderungen liegt an der Grammatik-Grenze des Anbieters).
    Der Projektor (Nr. 53) behandelt eine Ausgabe als personenbezogen, wenn ihre Tabelle (`table`) **oder eine
    Tabelle, aus der die Bedingung liest** (`reads`: Ziele von Pfaden, `exists()`/`notexists()`, Felder des
    Haupt-Datensatzes und Zusammenfassungen im Nachfilter), gekennzeichnet oder unbekannt ist. Dann wird jede Anzahl
    (`x-count`) von 1 bis unter der Schwelle zu „weniger als n“, und **jeder** Feldwert (`x-field-value`) gilt als
    Stufe 3. *Warum:* Eine Personentabelle besteht fast nur aus personenbezogenen Feldern (Namen, Adressen,
    AHV-Nummer, Geburtsdatum); sie Feld für Feld zu kennzeichnen ist aufwändig, und ein vergessenes Feld öffnet eine
    Lücke, die niemand bemerkt. Was die Kennzeichnung je Feld feiner erlaubte, etwa Min/Max eines unbedenklichen Felds
    wie „Eintritt“, braucht das Modell nicht: Die Person sieht die Zahlen auf ihrer Karte. Ohne `reads` umginge eine
    Bedingung die Schwelle: „Anmeldungen, deren Schüler Meier heisst“ zählt in einer unbedenklichen Tabelle, verrät aber
    so viel wie eine Anzahl von Schülern. *Folge:* `record.count`, `record.search` und `record.statistics` geben
    `reads` aus (Stufe 0, `SelectionAnalyzer::touchedTables()`); ein Befehl, der Datensätze einer Tabelle zählt, muss sie in
    `table` oder `reads` nennen; eine Ausgabe ohne `table` gilt als personenbezogen. Die
    Plugin-API 1.17 hat `DataTable::isPersonal()`, keine Liste je Feld. Migration 127 legt `custom_tables.is_personal`
    an; Nr. 61 war nicht veröffentlicht, eine Übernahme von Feldern gibt es nicht. Die Schwelle mindert weiterhin nur
    das Risiko (Nr. 61, *Folge*).
    *Nachtrag B-227* (09.12.2026, EdElling/SAFT-XT-planung#198): `record.statistics` liefert für Ganzzahl- und
    Dezimalfelder Summe (`sum`) und Durchschnitt (`avg`) der gefüllten Werte, Stufe 1 und `x-field-value` wie
    `min`/`max`. Bei personenbezogener Ausgabe (Tabelle oder `reads`) sieht das Modell sie darum **nie**, auch nicht ab
    der Schwelle: Eine Summe über wenige Datensätze verrät Einzelwerte, und eine Regel „ab der Schwelle sichtbar“
    bräuchte ein neues Schlüsselwort im Befehlsvertrag (neue Plugin-API). Die Person sieht die Werte auf der Karte.
    Gerechnet wird wie Min/Max mit dem Query Builder auf der Auswahl der Person, nicht über den `ReportRunner`.

63. **Eine Verknüpfung darf in einer Auswahl mit einem festen Schlüssel verglichen werden** (07.12.2026, B-142 P1b.2,
    EdElling/SAFT-XT-planung#194, FORMULA_SPEC §16). Im Kontext „Auswahl“ (Nr. 52) ist `verknüpfung = wert` und
    `verknüpfung <> wert` erlaubt, wenn der Wert ein fester Schlüssel ist: eine Zahl, ein nicht leerer Text oder ein
    Ausdruck, der vorab zu einem solchen wird (`param(semester)` eines Parameters `record`, `@rechnung`). Übersetzt wird
    er in den Vorfilter wie ein Vergleich auf die Spalte der Verknüpfung; im Zeilenrecht und in berechneten Feldern
    bleibt ein solcher Vergleich abgelehnt. *Warum:* Läufe arbeiten mit „den Anmeldungen dieses Semesters“ oder „den
    Rechnungen dieses Kunden“; über ein Feld des Haupt-Datensatzes (Nr. 44) oder eine Hilfsspalte zu gehen wäre
    umständlich und für `@name` unmöglich. Im Zeilenrecht ist der Schlüssel einer anderen Tabelle kein stabiles
    Merkmal einer Rolle; dort bleibt es beim Vergleich über Felder. *Folge:* `RowFilterAnalyzer` und
    `RowFilterCompiler` kennen die Art Verknüpfung nur im Auswahlmodus; über `Saft::command()` gilt das ab API 1.18.
    Keine Migration.
    *Nachtrag B-229* (09.12.2026, EdElling/SAFT-XT-planung#200): Auch **der Datensatz selbst** lässt sich in einer
    Auswahl festlegen: `id = param(x)` bzw. `id <> param(x)`, aber **nur mit einem Parameter „Datensatz“ derselben
    Tabelle**; einen frei geschriebenen Schlüssel (`id = 5`) gibt es nicht, auch nicht in der Datenansicht, in Befehlen
    oder im Zeilenrecht. `ProcessScope::bind()` markiert den eingesetzten Wert eines solchen Parameters mit seiner
    Tabelle (`ProcessScope::RECORD_MARK`); `RowFilterAnalyzer` nimmt `id` nur mit dieser Markierung an, jeder andere
    Gebrauch ist ein endgültiger Fehler (kein Nachfilter). `RowFilterCompiler` vergleicht die Schlüsselspalte der
    Tabelle (`keyColumn()`), innerhalb von `exists()` die der Kind-Tabelle. In der Bedingung von `record.update_where`
    geht es nicht, weil sie als Text an den Befehl geht (`processes.record_key_update_where`). Meldungen nennen ein Glied
    wie geschrieben, nie mit eingesetztem Schlüssel. *Warum:* Eine Routine für genau einen Datensatz („diese Rechnung
    stornieren“) liess sich weder vorschlagen noch speichern. Der Schlüssel bleibt undurchsichtig (Nr. 53): Er kommt
    nur aus einer Wahl der Person im Startdialog oder auf einer Auswahlkarte, deren Sichtbarkeit SAFT bei Start bzw.
    Freigabe prüft. *Folge:* Keine Migration, Plugin-API unverändert 1.19.

    *Nachtrag B-234* (09.12.2026, EdElling/SAFT-XT-planung#205): Ein fester Teil ist auch **ein Feld eines Parameters
    „Datensatz“**, über Verknüpfungen auch mehrstufig: `param(schueler).rechnung_an`, `param(schueler).rechnung_an.ort.name`
    (höchstens 5 Glieder, jedes ausser dem letzten eine Verknüpfung, in derselben Verbindung, kein Dateifeld). Er gilt
    überall, wo `param(x)` gilt: Auswahl, `if`, Werte von Befehlen, Platzhalter `{{param(x).feld}}`; nicht in Vorgaben
    von Parametern. `ProcessScope` liest den Pfad einmal je Lauf und setzt den Wert wie `param(x)` ein, keine
    Unterabfrage; die Auswahl bleibt ganz übersetzbar. Endet der Pfad auf einer Verknüpfung, wird nur ihr Schlüssel
    eingesetzt, markiert mit der Zieltabelle (`RECORD_MARK`): `kontaktperson = param(schueler).rechnung_an` nach Nr. 63,
    `id = param(schueler).rechnung_an` auf der Tabelle der Kontaktpersonen. `param(x).id` ist dasselbe wie `param(x)`.
    **Rechte:** Handelt eine Person (Vorschlag, Freigabe und Ausführung eines Vorschlags, persönlicher Lauf, Nr. 56),
    liest SAFT jeden Datensatz entlang des Pfads mit ihren Zeilenrechten; einen, den sie nicht sieht, meldet der Lauf als
    Fehler mit dem Pfad wie geschrieben (beim Vorschlag für den Lauf, bei der Ausführung für jeden Treffer). Ein Lauf für
    alle liest ohne Zeilenrechte, aber der Prüfer leitet das Lesen (`record.search`) der Tabelle des Parameters und jeder
    gelesenen Tabelle des Pfads ab, die Wirkung muss es deklarieren (Nr. 49). **Leer:** Eine leere Verknüpfung unterwegs
    oder ein leeres Feld ergibt einen leeren Wert; ein Vergleich damit ist nie erfüllt, auch `<>` (FORMULA_SPEC
    Abschnitt 5). Dafür zählt im `Evaluator` ein leerer Text `''` als leer; vorher war `verknüpfung <> param(x)` mit
    leerem Parameter im Nachfilter für jeden Datensatz wahr. Hinweise auf Glieder im Nachfilter nennen sie wie
    geschrieben, nie mit dem gelesenen Wert. *Warum:* Der Assistent fand die Empfängerin am gewählten Schüler, konnte sie
    aber nicht ansprechen und liess sie ein zweites Mal wählen. Einmal lesen statt Unterabfrage hält einen Weg für alle
    Stellen (Nr. 52, feste Teile) und braucht kein neues SQL; die Zeilenrechte folgen derselben Regel wie die Auswahl
    selbst (Nr. 52). Ein nicht sichtbarer Datensatz als „leer“ täuschte 0 Treffer vor oder leerte bei Werten ein Feld.
    *Folge:* Neue Lesestelle in `ProcessScope` mit `scope: person` und `system`. Keine Migration, Plugin-API unverändert
    1.19.

    *Nachtrag B-259* (01.01.2027, Nr. 119): Handelt eine Person, braucht sie für jede Tabelle des Pfads auch das Recht
    *sehen*. Bisher prüfte SAFT nur die Zeilenrechte, und die filtern ohne Tabellenrecht nicht.

64. **In die Glocke schreibt nur `Bell`, eigene Links als Pfad** (07.12.2026, B-221, EdElling/SAFT-XT-planung#174).
    Meldungen in der Glocke speichert allein `App\Support\Bell::send()`: sofort, ohne Queue-Worker, und jeder Link
    einer Aktion, der auf die eigene Adresse zeigt (Host aus `APP_URL` bzw. der laufenden Anfrage), wird ohne Schema
    und Host gespeichert, mit vollem Pfad. Fremde Adressen bleiben. Plugins gehen über `Saft::notify()`, das `Bell`
    nutzt. *Warum:* Arbeiten, Aufgaben und Läufe bilden ihre Adressen ausserhalb einer Browser-Anfrage aus `APP_URL`.
    Ist sie falsch oder ändert sich die Adresse später, führt ein gespeicherter absoluter Link ins Leere (Strato-Demo,
    05.12.2026). Ein Pfad gilt für die Adresse, unter der SAFT gerade geöffnet ist. `getUrl(isAbsolute: false)` je
    Stelle genügte nicht: Plugins bilden ihre Links selbst, und Laravel entfernt ein Unterverzeichnis nur in einer
    Anfrage. *Folge:* Architekturregel 11 (`tests/Unit/ArchitectureTest.php`) erlaubt `notifyNow()`, `toDatabase()`
    und `sendToDatabase()` nur in `Bell`. E-Mails bilden ihre Adressen weiter aus `APP_URL`; sie muss genau die
    öffentliche Adresse sein (Sysadmin-Handbuch). Bereits gespeicherte Meldungen bleiben unverändert. Die Plugin-API
    bleibt 1.18 (Signatur von `Saft::notify()` unverändert). Keine Migration.

65. **Ein Vorschlag des Assistenten ist eine Instanz ohne Definition** (08.12.2026, B-051 P6a.1a,
    EdElling/SAFT-XT-planung#196, PROCESSES.md §11 und Fragen 35–37; ergänzt Nr. 48, 50, 51 und 54). Was der Assistent
    im Modus Daten als Lauf vorschlägt, wird keine Definition mit Version, sondern eine **Instanz, die ihre geprüfte
    Definition selbst trägt**: Migration 135 ergänzt `process_instances` um `definition`, `assistant_session_id`,
    `parent_id` (erster Lauf einer Folge), `proposal` (Prüfergebnis, Probelauf, heikle Schritte) und `approved_at`. Die
    Instanz beginnt im Zustand `proposed` mit eingefrorenen Treffern und vorgeschlagener Grenze `max_records`; neu sind
    die Endzustände `rejected` (verworfen) und `replaced` (durch einen neueren Vorschlag derselben Sitzung ersetzt),
    dazu die Herkunft `assistant` mit der Kennung `assistant:<uuid>`. Der Vorschlag hat keine Parameter, keinen
    Zeitplan, keine Vorschau und keine deklarierte Wirkung; die Freigabe mit Abwahl ist die Vorschau (PROCESSES.md
    Frage 36). Ohne Freigabe verfällt er nach 24 Stunden. Freigeben, verwerfen, fortsetzen und zurücknehmen darf nur
    die Person, der er gilt, und die Instanz läuft als sie (Nr. 56); wer die Läufe der App verwaltet, sieht sie, hält
    sie an und bricht sie ab. Ein nächster Schritt (Stufe B) zeigt mit `parent_id` auf den ersten Lauf der Folge,
    schreibt unter dessen Kennung und wird nur mit ihm als Ganzes zurückgenommen. *Warum:* Eine Definition hat Name,
    Versionen, Freigabe mit deklarierter Wirkung, ein Startrecht und einen Platz in der Liste; für einen einmaligen
    Lauf aus einem Gespräch wäre das alles leer oder irreführend, und jede Nachbesserung im Chat erzeugte eine Version.
    Die Instanz hat Treffer, Zähler, Protokoll, Kopf für die Rücknahme (Nr. 50) und Verfall (Nachtrag zu Nr. 48)
    schon; der Runner liest die Definition nur aus der Instanz statt aus der Version. Eigene Zustände für Verworfen und
    Ersetzt halten die Listen ehrlich, ohne Vorschläge zu löschen, die zum Nachvollziehen gebraucht werden
    (PROCESSES.md Frage 37). *Folge:* `ProcessInstance::isAdHoc()` unterscheidet die Fälle; Policy, Runner, Rücknahme
    und Verfall fragen danach. Die Oberfläche zeigt diese Läufe im Reiter „Läufe des Assistenten“ neben den Läufen mit
    Definition; „Anhalten“ gilt für jede laufende Instanz. Ein gelungener Lauf lässt sich noch nicht als Definition
    speichern („für mich speichern“ in P6a.1b, EdElling/SAFT-XT-planung#197; „Als Lauf speichern“ B-228, #199).
    Plugin-API 1.19 mit den Befehlen `process.status` und `process.pause`.
    *Nachtrag P6a.1b* (08.12.2026, EdElling/SAFT-XT-planung#197): Ein Vorschlag hat jetzt doch Parameter, aber nur der
    Art „Datensatz“ aus einer Auswahlkarte (Nachtrag zu Nr. 53; andere lehnt der Prüfer mit `proposal_param` ab).
    `draft_check` und `propose_process` lösen die Verweise des Entwurfs zu Schlüsseln auf; `ProcessService::propose()`
    prüft sie wie im Startdialog und speichert sie in `params` der Instanz, deren Seite sie mit der heutigen
    Bezeichnung zeigt. Die **Freigabe prüft jeden gebundenen Datensatz erneut** mit den Rechten der Person; sieht sie
    ihn nicht mehr, lehnt SAFT mit `processes.param_invalid` ab. Ein gelungener Lauf lässt sich als persönlicher Lauf
    speichern (Nachtrag zu Nr. 51); die Seite der Instanz nennt dann „Gespeichert als“. Plugin-API bleibt 1.19.
    *Nachtrag B-229* (09.12.2026, EdElling/SAFT-XT-planung#200): Gilt der Lauf genau dem gewählten Datensatz, wählt der
    Assistent ihn auf der Tabelle des Laufs und schreibt `id = param(x)` (Nachtrag zu Nr. 63); für Datensätze, die auf
    ihn zeigen, bleibt es bei der Verknüpfung. Prompt und Beschreibung von `draft_select` sagen das.
    *Nachtrag (31.12.2026, B-275/E1, EdElling/SAFT-XT-planung#260):* Eine Instanz ohne Definition stammt nicht mehr nur vom Assistenten; Recht und Kennung folgen der Herkunft. Siehe Nr. 117.

66. **Ein Antrag macht aus einem persönlichen Lauf eine Kopie für alle; keine eigene Tabelle** (08.12.2026, B-051
    P6a.1b, EdElling/SAFT-XT-planung#197, PROCESSES.md §11; ergänzt Nr. 49 und 51). Die Eigentümerin eines
    persönlichen Laufs beantragt, dass er für alle gilt (`ProcessRequests::request()`, Aktion „Für alle beantragen“
    oder gleich beim Speichern aus einem Lauf des Assistenten). Der Antrag steht **an der Definition**: Migration 136
    ergänzt `process_definitions` um `request_status` (`open`, `accepted`, `declined`, `withdrawn`), `request_version`
    (die beim Stellen geltende Version, **eingefroren**), `request_note`, `requested_at`, `request_reply`,
    `request_decided_by`, `request_decided_at` und `request_result_id`, dazu `source_instance_id` für die Herkunft aus
    einem Lauf des Assistenten. Je Lauf ist höchstens ein Antrag offen; beantragt wird nur eine gültige Version. Wer die
    Läufe der App verwaltet, erfährt es in der Glocke und entscheidet: **Übernehmen** legt eine Kopie der beantragten
    Version als Entwurf für alle an (`PersonalProcesses::copy(…, personal: false, version: …)`, inaktiv, ohne
    Wirkung, wie „Kopieren“ aus P1b.1); Wirkung und Freigabe folgen auf dem vorhandenen Weg (Nr. 49). **Ablehnen**
    verlangt eine Begründung. Die Eigentümerin erfährt die Entscheidung in der Glocke und kann den Antrag bis dahin
    zurückziehen. Der persönliche Lauf bleibt in jedem Fall unverändert. Jeder Schritt steht im Änderungsprotokoll der
    Definition (`requested`, `request_withdrawn`, `request_accepted`, `request_declined`). *Warum:* Ein Antrag ist ein
    Zustand eines Laufs, keine Sache mit eigenem Leben; eine Tabelle `process_requests` brächte Rechte, Liste und
    Aufräumen für höchstens einen offenen Eintrag je Lauf, die Geschichte steht ohnehin im Protokoll. Die eingefrorene
    Version verhindert, dass sich nach dem Antrag ändert, was die Verwaltung prüft. Eine Kopie statt einer Umwandlung
    lässt der Eigentümerin ihren Lauf und verlangt für den Lauf für alle die volle Freigabe mit deklarierter Wirkung,
    die ein persönlicher Lauf nie hatte. *Folge:* `ProcessRequests` (stellen, zurückziehen, übernehmen, ablehnen),
    Abschnitt „Herkunft und Antrag“ auf der Seite des Laufs, Filter „Offene Anträge“ in der Liste, Mitteilungen über
    `ProcessNotices` und `Bell` (Nr. 64). Bis zum Modus Gestalten (P6b.2) prüft die Verwaltung von Hand im Formular.
    Plugin-API unverändert 1.19.
    *Nachtrag B-229* (09.12.2026, EdElling/SAFT-XT-planung#200): Ein gespeicherter Lauf mit `id = param(x)` behält den
    Parameter ohne Schlüssel und fragt bei jedem Start nach dem Datensatz; ein Antrag übernimmt ihn so, der Lauf für alle
    fragt im Startdialog.
    *Nachtrag P6b.2b* (15.12.2026, EdElling/SAFT-XT-planung#284): Die Kopie für alle entsteht nicht mehr ohne
    Wirkung. `PersonalProcesses::copy()` leitet für eine Kopie für alle (Übernehmen eines Antrags und „Kopieren als
    Entwurf für alle“) die Wirkung aus den Schritten ab, wenn das Dokument keine deklariert, so wie es das Formular
    „Ablauf“ und die Formular-Assistenten tun (Nr. 69, 84). *Warum:* Ein persönlicher Lauf deklariert keine Wirkung;
    die Kopie stand darum mit zwei Prüffehlern da, die niemand verschuldet hatte, während der Prüf-Assistent den Lauf
    „als Lauf für alle ohne Fehler“ meldete. Die Freigabe bestätigt die Wirkung wie bisher (Nr. 49); freigegeben und
    aktiv ist die Kopie damit nicht. Geprüft wird der Antrag auf Wunsch im Gespräch (Nr. 101).

67. **Die Formular-Assistenten sprechen in einem Andockfenster neben dem Editor; ihr Gespräch ist eine Sitzung im
    Modus Gestalten** (08.12.2026, B-211, EdElling/SAFT-XT-planung#161; Nachtrag zu Nr. 51). Die Assistenten für
    Auswertungen, Tabellen (anlegen und anpassen) und Dokumentvorlagen zeigen ihr Gespräch als Chat in einem Fenster
    rechts neben dem Editor, nicht im Fenster hinter **?**: Der Vorschlag landet im Editor der Seite, der daneben
    sichtbar und bedienbar bleibt. Das Fenster gehört zur Seite (Trait `ChatsWithAssistant`), weil nur sie den
    Editor-Zustand hält und einen Vorschlag übernehmen kann; Knopf **Assistent** in der Kopfzeile, ab 1280 px neben dem
    Inhalt, darunter überlagernd und nach einem übernommenen Vorschlag geschlossen. Hilfe und Assistent · Daten hinter
    **?** legen sich modal darüber, das Fenster bleibt offen. Nach einer Rückfrage gilt **Ja, so machen** oder ein
    leeres Feld als Zustimmung; der Sendeknopf heisst dann **Antworten**. Im Assistenten · Daten gilt das nur für
    Rückfragen ohne vorgegebene Antworten. Das Gespräch ist eine `AssistantSession` im Modus `design` mit dem Kontext
    `{assistant, subject}` (Nr. 51, AI_AGENTS.md §13.8 Anforderung 1), ohne Migration; der Verlauf für das Modell und
    ein noch nicht übernommener Vorschlag stehen im Entwurf. Zu einem gespeicherten Gegenstand lädt die Seite das
    letzte Gespräch der Person wieder; beim Anlegen beginnt es neu und geht beim ersten Speichern auf den neuen
    Gegenstand über (Auswertung, Vorlage). *Warum:* Im Formular war der Dialog nicht als Verlauf erkennbar, nach einer
    Rückfrage fehlten Anfrage und frühere Schritte, und ein leeres „Anpassen“ zur Zustimmung ergab eine Fehlermeldung
    (Test 04.12.2026). Das modale Fenster hinter **?** hätte den Editor gesperrt, und eine fremde Komponente hätte den
    Zustand der Seite über Ereignisse lesen und ändern müssen. Die Sitzung im Modus Gestalten erspart einen eigenen
    Speicher und macht das Gespräch nach dem Neuladen und in Browser-Tests aus gespeicherten Nachrichten verfügbar.
    *Folge:* Die Assistenten selbst (`ReportAssistant`, `TableAssistant`, `TemplateAssistant`) und ihre Rechte bleiben
    unverändert; sie laufen weiter ohne Werkzeugschleife (Nr. 57) und werden erst mit ihrer Etappe Werkzeuge des
    Modus Gestalten. Sitzungen im Modus `design` erscheinen in keiner Sitzungsliste; das Aufräumen übernimmt die
    System-Aufgabe der Hilfe-Unterhaltungen. Plugin-API unverändert 1.19.
    *Nachtrag B-233* (09.12.2026, EdElling/SAFT-XT-planung#204): Der Assistent für Läufe nutzt dasselbe Fenster
    (Trait `AssistsProcessDefinition` über `ChatsWithAssistant`), aber mit Werkzeugschleife als Arbeit; das Fenster
    fragt alle 2 Sekunden nach, solange eine Runde läuft. Kontext der Sitzung `{assistant, subject, personal}` (Nr. 69).
    *Nachtrag B-252* (11.12.2026, EdElling/SAFT-XT-planung#229): Rückfragen bieten auch in den Formular-Assistenten
    **Antwortknöpfe** wie im Chat. Die Antwortschemas von `ReportAssistant`, `TableAssistant` (beide) und
    `TemplateAssistant` haben `options` als Pflicht-Array aus Texten (kein `null`, damit `ProposalSchema::MAX_UNIONS`
    hält); `AiConversation::options()` bereinigt sie (höchstens 4, die erste ist der Vorschlag), die Anweisung
    `AiConversation::OPTIONS_INSTRUCTION` verlangt sie statt „(a) … oder (b) …“ im Text. Die Antworten gehen über
    `FormAssistantTurn::$options` in `meta.options` der Nachricht und stehen damit nach dem Neuladen wieder da; die
    Antworten von `ask_user` (Läufe, App gestalten) liegen ebenso dort. Unter der offenen Rückfrage zeigt das Fenster sie
    als Knöpfe (`answerAssistant()`), **Ja, so machen** nur ohne Antworten; ein leeres Feld gilt dann als die erste
    Antwort. `report_draft` und `template_draft` geben die Antworten an den Gestalten-Assistenten weiter, der sie mit
    `ask_user` stellt. *Warum:* Bei gleichwertigen Wegen konnte „Ja, so machen“ nicht wählen, und das Modell fragte
    dasselbe noch einmal (Abnahme von #213). Plugin-API unverändert.
    *Nachtrag B-267* (12.12.2026, EdElling/SAFT-XT-planung#248): Die KI-Hilfe im Formeleditor ist bewusst kein
    Andockfenster, sondern eine Eingabezeile im Dialog des Editors, ohne Sitzung (Nr. 85).


68. **Nachfragen vor einer Wirkung stellt der Dialog von SAFT, nie das Fenster des Browsers** (09.12.2026, B-230,
    EdElling/SAFT-XT-planung#201). Ein Knopf, der vor dem Löschen, Abbrechen oder Verwerfen nachfragt, ist eine
    Filament-Aktion mit `requiresConfirmation()`: Überschrift als Frage (`modalHeading`), die Folge in einem Satz
    (`modalDescription`), Texte in allen Sprachen. Livewire-Komponenten ausserhalb einer Filament-Seite binden dafür
    `HasActions`/`HasSchemas` ein und setzen `<x-filament-actions::modals />` in ihre View; eine Aktion je Zeile einer
    Liste bekommt die Zeile als Argument (`($this->deleteDraftAction)(['id' => …])`). Die Methode, die wirkt, ist
    privat, damit kein Aufruf an der Nachfrage vorbei geht. `wire:confirm` ist in `resources/views` und in den Views
    der Plugins verboten (Architekturtest). *Warum:* Das Fenster des Browsers zeigt die Adresse des Servers als Titel
    (z. B. „localhost:8000“), Knöpfe in der Sprache des Browsers statt der Person und sieht anders aus als jeder
    andere Dialog; zweimal in der Abnahme v0.16.0 bemängelt (Befund B4, Läufe 4d6f4e2, dann #201). *Folge:* Umgestellt
    sind Arbeit abbrechen (`WorkProgress`), Unterhaltung löschen in Hilfe und Assistent · Daten (gemeinsame Aktion
    `ConfirmsConversationDelete`) und Entwurf löschen im App-Designer. Plugin-API unverändert 1.19.
    *Nachtrag B-266* (31.12.2026, EdElling/SAFT-XT-planung#247): Jede reine Nachfrage ist eine Ja/Nein-Frage. Die
    Überschrift lautet „Soll … werden?“ (en “Do you want to …?”, fr « Voulez-vous … ? », it «Vuole …?»), die Knöpfe
    heissen **Ja** und **Nein**. Die Knöpfe setzt `AppServiceProvider::confirmWithYesAndNo()` zentral für jede Aktion mit
    `requiresConfirmation()`, auch für Löschen, Wiederherstellen und Lösen von Filament und für Plugins; deren Fragen
    stehen in `lang/vendor/filament-actions`. Dialoge mit Eingabe, Auswahl oder Vorschau (Zurücknehmen, App entfernen,
    Verbindung mit Tabellen löschen) sind keine Frage: Überschrift ohne Fragezeichen, der Knopf nennt die Tat, daneben
    „Abbrechen“. Den Knopf am Lauf nennt SAFT weiter „Abbrechen“. *Warum:* Im Dialog „Lauf abbrechen?“ standen
    „Abbrechen“ und „Bestätigen“ nebeneinander, und „Abbrechen“ hiess dort das Gegenteil des Knopfs, der ihn öffnet.
    *Folge:* `ArchitectureTest::test_confirmations_are_yes_no_questions` verlangt zu `requiresConfirmation()` eine eigene
    Überschrift. Plugin-API unverändert.

69. **Der Assistent für Läufe arbeitet im Editor des Laufs: Modus Gestalten, Datenstufe 0, Übernehmen statt
    Vorschlag** (09.12.2026, B-233, EdElling/SAFT-XT-planung#204; Nachtrag zu Nr. 51, 57 und 67). Auf „Lauf erstellen“,
    „Neuer persönlicher Lauf“ und „Lauf bearbeiten“ steht der Knopf **Assistent** mit dem Fenster aus Nr. 67. Er
    braucht das neue Recht `processes.assistant` je App (**KI-Assistent: Läufe**, Migration 137), das Recht der Seite
    und den Hauptschalter; einen fremden persönlichen Lauf ändert niemand. Jede Runde ist die Arbeit `assistant_turn`
    (Nr. 57) mit dem Profil `ProcessFormProfile` (Modus `design`, Zweck `AiPurpose::Processes`) und denselben
    Entwurfswerkzeugen wie im Assistenten · Daten (`draft_select`, `draft_step`, `draft_check`, `schema`, `validate`,
    `ask_user`), dazu `draft_params`. Der Entwurf beginnt mit dem Lauf, wie er im Editor steht, und lässt sich
    **ganz** bearbeiten: Schritte werden über ihre Kennung gefunden, auch in Bedingungen und deren Zweig „sonst“
    (`parent`, `branch`), Parameter über ihren Namen. Das Modell sieht nur **Datenstufe 0**: Namen von Tabellen und
    Feldern, die die Person sehen darf, Auswahlwerte nach der Einstellung wie im Assistenten · Daten, keine
    Datensätze und keine Anzahlen. Treffer und Probelauf zeigt SAFT der Person unter dem Entwurf; ohne Wert für einen
    Parameter gibt es keinen Probelauf (`trial_skipped`). **Übernehmen** setzt den Entwurf in den Editor; gespeichert
    wird mit **Erstellen** bzw. **Speichern**, ein Lauf für alle braucht danach die Freigabe der neuen Version (Nr. 49).
    Ein Lauf für alle bekommt die Wirkung abgeleitet, ein persönlicher bleibt ohne Wirkung und behält seine Grenze.
    **Rückgängig** stellt den Editor vor dem Übernehmen wieder her. Ändert die Person den Lauf im Editor, beginnt die
    nächste Frage mit diesem Stand. *Warum:* Läufe zu bauen heisst bisher JSON schreiben; der Assistent · Daten schlägt
    nur einmalige Läufe vor. Im Editor bleibt der bewährte Weg (Prüfung, Version, Freigabe) unverändert, der Assistent
    ist nur ein weiterer Weg, den Inhalt des Editors zu füllen. Datenstufe 0 reicht zum Gestalten und hält Personendaten
    vom Anbieter fern. *Folge:* Neue Klassen `ProcessFormAssistant`, `ProcessFormProfile`, `DraftParamsTool`,
    `FormDraftSelectTool`, Trait `AssistsProcessDefinition`; `RunProposal` prüft im Modus Gestalten wie das Formular.
    Plugin-API unverändert 1.19.
    *Nachtrag P6b.2b* (15.12.2026, EdElling/SAFT-XT-planung#284): Der Assistent für Läufe erklärt den Lauf auf
    Wunsch in Worten und ändert dabei nichts (kein Werkzeug des Entwurfs, nichts wartet auf „Übernehmen“), wie die
    Assistenten für Regeln (Nr. 81) und Prozesse (Nr. 100 Punkt 7). Nur der Systemtext von `ProcessFormProfile` und
    die Einleitungen im Fenster sind ergänzt.

70. **Fachkonzept und Datenmodell im Modus Gestalten: Seite „App gestalten“, Vorschlag eingefroren, beim Ergänzen nur
    Hinzufügen** (10.12.2026, B-051 P6b.1a, EdElling/SAFT-XT-planung#208, APPS.md §7.1; Nachtrag zu Nr. 51, 53, 54 und
    57). Die Seite **App gestalten** (`app-design`) ersetzt „Mit KI entwerfen“. Sie ist die oberste Ebene des Modus
    Gestalten (Nr. 51) für eine **neue App** (Knopf „Neue App gestalten“ auf der Seite Apps, Recht `apps.design`) und
    für eine **bestehende App** (Zeilenaktion „Gestalten“, neues App-Recht `assistant.design`, *KI-Assistent: App
    gestalten*, dazu Tabellen anlegen in der App). Sie zeigt die Schritte (heute nur „Datenmodell“; Auswertungen,
    Rollen, Menüs und Dokumentvorlagen folgen mit P6b.1b), das Fachkonzept, bei einer neuen App die Entwürfe, die
    Vorschau bzw. die geplanten Schritte und das Gespräch im Andockfenster (Nr. 67). Entschieden am 10.12.2026:
    1. Das **Fachkonzept** ist Text in Markdown, eingegeben oder aus einer Datei `.md`, `.txt` oder `.docx` umgewandelt,
       höchstens 60 000 Zeichen (darüber Ablehnung, kein stilles Kürzen). Jedes Speichern ist eine neue **Fassung**
       (`app_concepts`, Migration 138); die Originaldatei liegt unter `documents/concepts` und ist damit Teil der
       Sicherung. Bei einer neuen App gehört es der Sitzung und geht beim Erzeugen an die App. PDF folgt später.
    2. Das Fachkonzept gehört **nicht** in `saft-app/1`; es bleibt in der Installation, in der die App gestaltet wird.
    3. Das Fachkonzept geht als **gecachter Block** in jeden Schritt des Modus Gestalten (heute Datenmodell und
       Assistent für Läufe, mit P6b.1b Auswertungen, Rollen, Menüs und Vorlagen) und in den **Assistenten der
       Auswertungen**, dort nur, wenn die Person in der aktuellen App `assistant.design` hat. Umgesetzt wird es nur auf
       Wunsch, eine Auswertung je Auftrag; der Stand der Datenbank gilt, wo beide abweichen.
    4. Schritt 1 kennt **keine Auswertungswünsche** mehr; neue Tabellen kommen automatisch in die Menügruppe der App.
       Fragt die Person nach Auswertungen, Rollen oder Menüs, verweist der Assistent auf den späteren Schritt und den
       Assistenten der Auswertungen und ändert den Entwurf nicht ungefragt. `DraftReports` und `AppDesignerReportsWork`
       bleiben ohne Auslöser bis P6b.1b.
    5. Migration 140 macht aus offenen Entwürfen in `app_drafts` Sitzungen; leere Entwürfe entfallen, erzeugte bleiben
       für ihre Auswertungen, offene Arbeiten der entfernten Arten werden mit Hinweis beendet.
    6. Eine **Sitzung** sieht nur ihre Person; das **Fachkonzept gehört zur App** und ist für alle mit
       `assistant.design` in dieser App lesbar und ersetzbar.
    7. Beim **Ergänzen nur Hinzufügen**: neue Tabellen (Verknüpfungen auch auf vorhandene Tabellen der App) und neue
       Felder an vorhandenen Tabellen. Ändern und Entfernen bleiben im Table-Designer. Die Ergänzungen sind lokale
       Anpassungen (`ChangeExecutor`, `package: false`, kein neuer Ausgangsstand); ein späteres Update der App behält
       sie. Die Meldung nennt, was neu ist („App ergänzt: 2 Tabellen, 1 Feld.“), nicht die technischen Schritte.
    8. Migration 139 gibt `assistant.design` allen App-Rollen, die `custom_tables.assistant` haben. Für eine neue App
       braucht es weiter `apps.design`.
    Das Modell arbeitet auf **Datenstufe 0** mit den Werkzeugen `model_app`, `model_table`, `model_field`,
    `model_check` und `propose_model` (Profil `AppModelProfile`, Zweck `AiPurpose::AppDesigner`), Tabelle für Tabelle
    statt in einer grossen Antwort; nach jedem Werkzeug antwortet der Prüfer (`DraftCompiler`, beim Ergänzen
    `compileExtension` und `ChangePlanner`) mit den Problemen. `propose_model` friert den geprüften Entwurf ein
    (`AppModelProposal`: Entwurf, Hash und Signatur des Änderungsplans in `assistant_sessions.draft`); ändert sich der
    Entwurf oder die App danach, ist der Vorschlag nicht mehr offen bzw. „veraltet“ und wird nicht angewendet.
    **App erzeugen** bzw. **Ergänzungen anwenden** startet die Arbeit `app_model_apply` (`AppModelApplyWork`): zuerst
    neu prüfen und übersetzen (nur neue Bezeichnungen, `AI_DESIGNER_TIMEOUT` gilt je Anfrage), dann installieren bzw.
    den Plan ausführen (mit Sicherung vorher). Die neue App ist aktiv, hat eine Fachrolle mit allen Rechten, und die
    Person wechselt hinein; scheitert die Übersetzung, entsteht sie unübersetzt mit Hinweis. Der Assistent nennt den
    Knopf im Gespräch so wie auf der Seite. *Warum:* Der App-Designer schrieb die ganze App in einer Antwort neu
    (bis 32 000 Tokens, Minuten je Runde, Schema zu gross für eine Grammatik); Schritte mit prüfbaren Bausteinen sind
    schneller und geben dem Modell je Baustein eine Rückmeldung. Das Fachkonzept beschreibt die Absicht einmal für alle
    Schritte, statt sie in jedem Gespräch neu zu erklären; als gecachter Block kostet es in Folgerunden wenig. Nur
    Hinzufügen braucht weder Konflikte noch Datenprüfung; Ändern und Entfernen hat mit dem Table-Designer schon einen
    Weg mit Rückfragen. Lokale Anpassungen statt neuem Ausgangsstand, weil die Ergänzungen nicht aus einem Paket
    kommen. Das Konzept im Assistenten der Auswertungen nur mit `assistant.design`, weil es sonst über die KI an
    Personen ginge, die es auf der Seite nicht lesen dürften. *Folge:* Entfernt sind `AppDesignerPage`, `AppDesigner`,
    `AppDesignerTurnWork`, `AppDesignerCreateWork`, `DesignerSchema` und `DesignerResult`; `DraftCompiler`,
    `DraftTranslator` und `DraftReports` bleiben. Neue Klassen `AppConcepts`, `ConceptImporter`, `AppModelProfile`,
    `AppModelAssistant`, `AppModelProposal`, `AppModelApplyWork`, die Werkzeuge unter `App\Ai\Tools\Model` und
    `AppDesignPage`; `app_concepts` steht in `app-scoped-models.json`. Migrationen 138 bis 140, Plugin-API unverändert
    1.19. Offen: PDF als Fachkonzept (B-237, EdElling/SAFT-XT-planung#211) und das Fachkonzept im App-Paket (B-238, #212),
    beide später; die Schritte 2 bis 5 (P6b.1b, #209).
    *Nachtrag P6b.1b* (10.12.2026, EdElling/SAFT-XT-planung#209): Die Schritte 2 bis 5 sind umgesetzt (Nr. 71);
    Punkt 4 gilt nur noch für den Schritt Datenmodell, `DraftReports` und `AppDesignerReportsWork` sind entfernt
    (Migration 141). Der `ChangePlanner` vergleicht die ausgeblendeten Menüs der Rollen über die Schlüssel der Menüs:
    eine umbenannte oder verschobene Gruppe ändert keine Rolle, auch nicht beim Update aus einem Paket.

71. **Schritte nach dem Datenmodell im Modus Gestalten: Auswertungen, Menüs, Rollen und Dokumentvorlagen als Einträge
    in die Definition der App, nur zugelassene Planschritte** (10.12.2026, B-051 P6b.1b, EdElling/SAFT-XT-planung#209,
    APPS.md §7.1.3; Nachtrag zu Nr. 54, 60 und 70). Die Seite **App gestalten** (Nr. 70) hat nach dem Datenmodell die
    Schritte *Auswertungen*, *Menüs*, *Rollen* und *Dokumentvorlagen*. Entschieden am 10.12.2026:
    1. **Reihenfolge:** Datenmodell zuerst; die übrigen Schritte sind frei wählbar, sobald die App besteht, auch bei
       installierten oder von Hand gebauten Apps (vor dem Erzeugen einer neuen App „nach dem Erzeugen“). Schritt 6
       *Aktionen* (Läufe) folgt mit P6b.3 (v0.19.0, bis 13.12.2026 Teil von P6b.2) und steht als „folgt“ auf der Seite (`DesignSteps::LATER`).
       *Nachtrag* (17.12.2026, Nr. 111): Er heisst *Automatisierung*, steht nach den Rollen, `DesignSteps::LATER` entfällt.
    2. **Profil je Schritt** (`DesignSteps::PROFILES`) mit eigener, kleiner Werkzeugliste: `report_draft`/
       `report_remove`, `menu_set`/`menu_remove`, `role_set`/`role_remove`, `template_set`/`template_remove`, dazu je
       `design_check` und `propose_design`. Gemeinsame Grundlage `DesignStepProfile`: Modus Gestalten, **Datenstufe 0**,
       Zweck `AiPurpose::AppDesigner`, ein gecachter Wissensblock aus App, Beschreibung, Tabellen, Fachkonzept und dem
       Wissen des Schritts (`stepKnowledge` mit dem `AgentContext`, z. B. den vergebbaren Rechten der Person); der
       Entwurf geht ungecacht mit.
    3. **Sitzung** je Person, App und Schritt, Kontext `{assistant: app_design, step, subject}`; die Seite öffnet die
       letzte. Jede Runde ist die Arbeit `assistant_turn` (Nr. 57). Kein neues Recht: `assistant.design` und dazu das
       Recht, das der Schritt von Hand verlangt (`DesignStep::permission()`: `reports.create`, `menus.update`,
       `roles.create`, `documents.manage`).
    4. **Anwenden** ist die Arbeit `app_model_apply` mit dem Parameter `step` (`AppPartAssistant`): neu prüfen, den Plan
       mit dem eingefrorenen vergleichen, neue und umbenannte Menüeinträge übersetzen, dann `DesignStep::authorize()`
       und den Plan mit Sicherung als **lokale Anpassung** ausführen (`package: false`, wie Nr. 70, Punkt 7).
    5. **Ein Vorschlagstyp** `AppPartProposal` für alle Schritte: Der Entwurf ist eine Liste von Einträgen; der Schritt
       (`DesignStep`) fügt sie mit `merge()` in die aus der Datenbank erzeugte Definition `saft-app/1`
       (`AppDefinition::build`) ein und meldet Probleme; der `ChangePlanner` rechnet den Weg dorthin, und jeder
       Planschritt muss `allows()` des Schritts bestehen. `summary()` nennt, was entsteht („2 Auswertungen“).
       Eingefroren werden Einträge, Hash und Signatur des Plans (Nr. 54); passt der Plan nach einer Änderung der App
       nicht mehr, wird nicht angewendet.
    6. **Menüs:** neue Gruppen (nur mit `menus.create`), Einträge der App verschieben (im Plan als heikel markiert),
       umsortieren, umbenennen und Symbol ändern. Nicht: löschen, deaktivieren, Ziel oder Recht ändern, Menüs anderer
       Apps. Systemmenüs wie „Auswertungen“ nur verschieben und umsortieren. Einsortiert wird in eine **Lücke** zwischen
       den Nachbarn; nur ohne Lücke werden die Geschwister neu nummeriert. Höchstens drei Ebenen, keine leere neue
       Gruppe. Ausgeblendete Menüs der Rollen bekommen die neuen Pfade.
    7. **Rollen:** nur **neue** Rollen und **nie Mitglieder**, mit Rechten je Tabelle, Fachrechten aus der Positivliste
       `RolesStep::FUNCTIONAL` (dazu die Rechte der Läufe und Plugins der App), ausgeblendeten Menüs und Zeilenrechten
       zum Sehen und Ändern (geprüft wie im Rollenformular). Jedes Recht geht durch `GrantablePermissions` (Nr. 60),
       beim Vorschlag und noch einmal beim Anwenden (`RolesStep::authorize`). Ein in der Installation vergebener Name
       ist ein Problem, kein stilles Präfix. Ein Leserecht auf eine freigegebene Tabelle einer anderen App schreibt
       `merge()` unter `requires`. Rechte zum Gestalten und Verwalten und Änderungen an vorhandenen Rollen bleiben dem
       Rollenformular, Personen der Mitgliederverwaltung.
    8. **Nichts ungefragt:** Aus dem Fachkonzept baut der Assistent nichts, worum die Person nicht bittet; bei einer
       allgemeinen Frage („Welche Rollen braucht die App?“) schlägt er zuerst vor und lässt wählen.
    9. **Auswertungen:** `report_draft` lässt jede Auswertung vom Auswertungs-Assistenten bauen und prüfen wie im
       Editor; das Modell bekommt nur eine Zusammenfassung. Höchstens fünf je Vorschlag, geteilt angelegt, mit Eintrag
       im Untermenü „Auswertungen“ der App (angelegt, wenn es fehlt). Nur Hinzufügen; vorhandene bleiben unverändert.
    10. Migration 141 entfernt `app_drafts`; `DraftReports` und `AppDesignerReportsWork` entfallen, offene Arbeiten
        „Auswertungen der App anlegen“ werden mit Hinweis beendet.
    11. **Reichweite der Auswertungen:** Eine Auswertung folgt Verknüpfungen nur zum einen Datensatz (n:1). Kind-Tabellen
        stehen als `children` im `FieldCatalog`; der Hinweis `DesignStepProfile::REPORT_DIRECTION` gilt auch für das
        Datenmodell, damit kein Assistent Auswertungen über Detailtabellen verspricht.
    12. **Dokumentvorlagen** nur als **inaktive Hülle**: Name, Grundtabelle, Grundgerüst aus `TemplateSkeletons` (leer,
        Brief, Rechnung, Datenblatt wie im Formular), Dateiname und Ablagefeld; Empfänger aus dem Grundgerüst, E-Mail
        leer. Ein leeres Grundgerüst bekommt `<p></p>`, weil die Definition Inhalt verlangt. Text und Aktivieren macht
        die Person im Vorlagen-Editor, auf Wunsch mit dessen Assistenten.
    13. **Zuletzt angewendet:** Beim Anwenden bleibt der Vorschlag mit Zeitpunkt in der Sitzung (`last`); ohne Entwurf
        zeigt die Vorschau ihn zur Ansicht, ohne Plan und Knopf (Vorlagen mit Link in den Editor). Der Schritt Menüs
        zeigt stattdessen den Menübaum von heute.
    *Warum:* Ein Vorschlagstyp mit der Definition als gemeinsamer Sprache nutzt den bewährten Weg aus Update und
    Ergänzen (Plan, Sicherung, lokale Anpassung) statt eines eigenen Schreibwegs je Schritt; `allows()` begrenzt, was
    die KI verändern darf, an einer Stelle, die sich testen lässt. Rollen ohne Mitglieder und Vorlagen inaktiv, weil
    Zugriff und Versand die Person bewusst freigeben soll. Vorlagen nur als Hülle, weil der Inhalt im Editor mit
    Vorschau und eigenem Assistenten besser entsteht. Die Rechte doppelt geprüft, weil zwischen Vorschlag und Anwenden
    Rechte wegfallen können. *Folge:* Neue Klassen `DesignStep`, `DesignSteps`, `ReportsStep`, `MenusStep`,
    `RolesStep`, `TemplatesStep`, `DesignStepProfile` mit `AppReportsProfile`, `AppMenusProfile`, `AppRolesProfile`,
    `AppTemplatesProfile`, `AppPartProposal`, `AppPartAssistant` und die Werkzeuge unter `App\Ai\Tools\Design`.
    Migration 141, Plugin-API unverändert 1.19. Offen: eine Liste der Kind-Werte in einer Zelle (B-239,
    EdElling/SAFT-XT-planung#213), ein Schritt Testdaten (B-241, #215, umgesetzt in Nr. 75) und der Inhalt der Vorlage vom
    Vorlagen-Assistenten (B-245, #219, umgesetzt in Nr. 76, ersetzt Punkt 12 und `template_set` in Punkt 2).

72. **Zeitstrahl (Gantt) als eigene Darstellung in HTML/CSS, nur für Listen; Zeilen einer Liste verlinken auf ihren
    Datensatz** (10.12.2026, B-244, EdElling/SAFT-XT-planung#218).
    1. **Darstellung:** `gantt` in `ReportDefinition::VISUALS`. Die Lage der Balken (Anfang und Breite in % des
       Ausschnitts, Teilstriche, Wochenenden, heute) rechnet `GanttData` in PHP, das Blade zeichnet nur; hell, dunkel und
       Drucken über CSS. Keine neue npm- oder Composer-Abhängigkeit, kein Chart.js.
    2. **Definition:** in `visual` die Feldschlüssel `start`, `end` (Pflicht), `marker`, `color`, dazu `colors`
       (Wert → Farbe aus `ChartData::PALETTE`, die dafür Dunkelrot `#991b1b` als elfte Farbe bekommt), `scale`
       (`week`, `month`, `quarter`) und `compact` (Spalten der Dashboard-Karte, leer = die erste). Die Felder müssen keine
       angezeigten Spalten sein; sie stehen in `fields`, nicht in `show`. `ReportQuery` liest sie zusätzlich, `ReportResult`
       legt sie in die Zeilen, aber nicht in die Spalten: Tabelle und Export bleiben die Liste.
    3. **Prüfung:** `visualReason()` lässt `gantt` nur für Listen zu (ohne Gruppen, Werte und Kreuztabelle);
       `checkGantt()` verlangt Beginn und Ende, Datumsfelder ohne Stufe für Beginn, Ende und Marke, für die Farbe ein
       Auswahl-, Zahl-, Ja/Nein- oder Textfeld, Farben aus der Palette und `compact` aus den angezeigten Spalten.
    4. **Lücken:** ohne Beginn und Ende sowie Ende vor Beginn in die Liste unter dem Diagramm („Termine prüfen“); nur
       Beginn ergibt einen offenen Balken bis heute (liegt der Beginn nach heute, bis zum Ende des Ausschnitts), nur Ende
       eine Marke. Endet ein Balken nach der Marke, ist er überfällig. Datum/Zeit wird tageweise gezeigt.
    5. **Ansicht:** Raster und Beginn umschaltbar (`ViewReport::$ganttScale`/`$ganttFrom`, in der Adresse als `scale`
       und `from`); die Dashboard-Karte ist kompakt (gewählte Spalten, Balken, keine Schalter, voll breit). Grenze bleibt
       `reports.max_rows`.
    6. **Link auf den Datensatz:** Die Abfrage einer Liste liest `t0.id`; `ReportResult::$recordIds` hält die ID je Zeile
       getrennt von den Zeilen, damit Export und Assistenten sie nicht bekommen. `ReportPresenter` baut daraus den Link
       über `DynamicDataPage::urlFor()` für Balken und Tabellenzeilen. Nicht bei gruppierten Tabellen, nicht bei
       Grundtabellen aus einem Datenstand und nicht in der Vorschau des Editors.
    7. Editor (`DesignerState::$gantt` mit Feldreferenzen, Leiste „Zeitstrahl“), Auswertungs-Assistent (`ProposalSchema`
       `gantt`) und damit auch App gestalten; im App-Paket `saft-app/1` reist der Zeitstrahl unverändert, weil er auf
       Feldschlüssel der Auswertung und nicht auf IDs verweist.
    *Warum:* Chart.js aus Filament reicht nur JSON-Optionen durch; eine Zeitachse bräuchte einen Datums-Adapter (neue
    Abhängigkeit) und JS-Callbacks, Farbe je Wert und Links wären umständlich, Mermaid ist zu wenig steuerbar. Eine
    Rechnung in PHP lässt sich ohne Browser testen. Die ID getrennt von den Zeilen, weil Zeilen an Export und KI gehen.
    *Folge:* Neue Klasse `GanttData`, keine Migration, Plugin-API unverändert 1.19. Später bei Bedarf: Bahnen, Feiertage
    aus einer Tabelle, Beginn plus Dauer, Export als PDF oder Bild.

73. **Leere Werte sortieren immer zuletzt, auf- wie absteigend, in Auswertungen und Listen** (11.12.2026, B-242,
    EdElling/SAFT-XT-planung#216).
    1. **Regel:** NULL steht in jeder Sortierung am Ende, unabhängig von der Richtung und der Datenbank. Eine Wahl je
       Spalte („leere zuerst/zuletzt“) gibt es nicht.
    2. **Dialekt:** `QueryDialect::orderByEmptyLast()`; PostgreSQL `spalte ASC|DESC NULLS LAST`, MySQL/MariaDB
       `spalte IS NULL` vor `spalte ASC|DESC`. Die Spalte darf ein Alias der Ausgabe sein: PostgreSQL erlaubt Aliase in
       ORDER BY nur allein, deshalb kein portabler Ausdruck `CASE WHEN … IS NULL` vor dem Wert.
    3. **Stellen:** `ReportQuery::orderBy()` (Sortierstufen, Vorgabe bei Gruppen, Anzeigespalten von Verknüpfungen),
       `ReportResult::sortByPersonNames()` (Gruppe ohne Person zuletzt), die sortierbaren Spalten des
       `DynamicTableBuilder` (auch die Vorgabe-Sortierung und Verknüpfungen über `feld__label`); die Kreuztabelle stellte
       leere Werte schon zuletzt. Angebundene Tabellen ohne Abfrage-Dialekt (SQL Server) behalten die Reihenfolge der
       Datenbank (`QueryDialectResolver::tryFor()`).
    *Warum:* MySQL/MariaDB stellen NULL aufsteigend zuerst, PostgreSQL zuletzt; dieselbe Auswertung sah je Datenbank
    anders aus (Abnahme #209, „ohne Start“ oben). Leere Werte am Ende lesen sich in beiden Richtungen am besten; eine
    Wahl je Spalte bräuchte Definition, Editor, Assistent und Liste ohne erkannten Bedarf.
    *Folge:* Sichtbar geändert: PostgreSQL absteigend und MySQL/MariaDB aufsteigend. Keine Migration, Plugin-API
    unverändert (`QueryDialect` ist nicht im Manifest). Neue Sortierstellen nutzen `orderByEmptyLast()`.

74. **Werte der Kind-Datensätze als Liste in einer Spalte: je Spalte eine Unterabfrage, nur in Listen** (11.12.2026,
    B-239, EdElling/SAFT-XT-planung#213).
    1. **Definition:** Ein Feld der Auswertung mit `child` (aktives Verknüpfungsfeld einer Kind-Tabelle, das auf die
       Grundtabelle zeigt); `path` führt dann ab der Kind-Tabelle vorwärts wie jeder Pfad, Kindschritt und Pfad zusammen
       höchstens drei Stufen. Im Editor `~<child>/<pfad>:<feld>`, im App-Paket `child` als `tabelle.feld`.
    2. **Grenzen:** Kind-Tabelle ist eine aktive Designer-Tabelle derselben App (keine angebundene Tabelle, keine
       Schnittstelle), der Rückweg nur über Verknüpfungsfelder (nicht `report_links`). Nur als Spalte einer Liste – nicht
       in Gruppen, Werten, Kreuztabellen, Filtern, Formeln oder dem Zeitstrahl; höchstens fünf solche Spalten. Filter
       „hat ein Kind mit …“ (#226 B-249), gruppierte Auswertungen (#227 B-250) und die übrigen Quellen (#228 B-251) sind
       eigene Themen.
    3. **Abfrage:** je Spalte eine korrelierte Unterabfrage (`selectSub`) auf die Kind-Tabelle mit eigenen Aliasen, kein
       Join der Hauptabfrage – so vervielfachen sich weder Zeilen noch Summen, auch nicht bei mehreren Kind-Tabellen.
       Kind-Tabelle und Tabellen ihres Pfads ohne Gelöschte und mit `RowFilter::apply()` der Person; Bezeichnungen eines
       Verknüpfungsfelds wie in Nr. 37 ohne Zeilenrechte.
    4. **Dialekt:** `QueryDialect::listAggregate()` (PostgreSQL `string_agg`, MySQL/MariaDB `GROUP_CONCAT` mit
       `group_concat_max_len` 1 MiB während der Auswertung) sortiert nach dem gespeicherten Wert, lässt leere Werte weg und
       trennt mit dem Steuerzeichen U+001F; `listParts()` setzt Anzeigefelder mit U+001E zusammen.
    5. **Anzeige:** `ReportResult` trennt, formatiert jeden Wert wie in einer Spalte (Zahl, Datum, Auswahl, Ja/Nein,
       Person, Anzeigefelder), entfernt Wiederholungen und kappt auf `reports.list_values` (20) mit „… (+n)“; die Zelle
       ist Text mit „, “. Ohne Kinder ist sie leer und sortiert nach Nr. 73 zuletzt.
    *Warum:* Eine Liste je übergeordnetem Datensatz mit den Werten seiner Kinder („OE: Finanzen, Bau“) ging bisher nur
    über die Kind-Tabelle als Grundtabelle (eine Zeile je Kind). Ein Join hätte Zeilen und Summen vervielfacht; eine
    Unterabfrage je Spalte bleibt portabel und begrenzt die Wirkung auf die Zelle. Wiederholungen entfernt PHP, weil
    `DISTINCT` in `string_agg` die Sortierung an den Text bindet (Zahlen sortierten dann als Text).
    *Folge:* Keine Migration, Plugin-API unverändert (`QueryDialect` ist nicht im Manifest). Ein neuer Abfrage-Dialekt
    liefert `listAggregate()` und `listParts()`. Zweite Lesestelle von `ReportQuery` in `tests/Fixtures/read-sites.json`.
    Der Auswertungs-Assistent kennt die Referenz `~`; sein Antwortschema hält die Grenze des Anbieters von 16
    Eigenschaften mit Unions (`ProposalSchema::MAX_UNIONS`, der Zeitstrahl nutzt dafür leere Texte statt null).

75. **Testdaten im Schritt „Testdaten“ von „App gestalten“: eigener Weg neben dem Änderungsplan, SAFT rechnet
    Reihenfolge und Bezüge, die KI erfindet nur Werte, gekennzeichnet und endgültig entfernbar** (11.12.2026, B-241,
    EdElling/SAFT-XT-planung#215, APPS.md §7.1.3; Nachtrag zu Nr. 71). Entschieden am 11.12.2026:
    1. **Eigener Weg:** Datensätze gehören nicht zur Definition `saft-app/1`; der Schritt ist kein `DesignStep` und geht
       nicht über `ChangePlanner`/`ChangeExecutor`. Auf der Seite steht er nach *Dokumentvorlagen*
       (`TestDataService::STEP`), als **Formular** ohne Gespräch: Tabellen mit Häkchen und Anzahl, ein Hinweis an die KI.
    2. **Reihenfolge und Gründe rechnet SAFT** (`App\Apps\TestData\TestDataPlanner`): Ziele von Verknüpfungen zuerst;
       bleibt ein Kreis, zählen nur Pflicht-Verknüpfungen, ein Kreis aus ihnen sperrt (`CYCLE`). Gesperrt ist eine
       Tabelle ohne Recht *anlegen* (`NO_RIGHT`), mit anderen Datensätzen als Testdaten, auch im Papierkorb
       (`HAS_RECORDS`), oder mit einer Pflicht-Verknüpfung ohne Ziel (`NO_TARGET`). Ein Kennzeichen „Entwurfs-App“ gibt
       es nicht.
    3. **Bezüge setzt SAFT:** Verknüpfungen zeigen auf Testdaten des Ziels, sonst auf vorhandene Datensätze, die die
       Person sieht (Stammdaten einer Nachschlagetabelle, Tabellen anderer Apps), gleichmässig verteilt; Personenfelder
       bekommen die startende Person, Nummernkreise vergibt der `RecordWriter`, berechnete Felder und Dateien bleiben
       leer.
    4. **Datenstufe 0:** Die KI (`App\Ai\Design\TestDataAssistant`, Zweck `AppDesigner`) sieht App, Tabellen, Felder mit
       Pflicht, Grenzen und Auswahlwerten, Tabellenregeln, Fachkonzept und den Hinweis – nie Datensätze, auch nicht die
       Ziele der Verknüpfungen. Antwortschema ohne Unions: `{rows: [{values: [{field, value}]}]}`, `field` als `enum`,
       `value` immer Text; SAFT wandelt um und prüft wie beim Import (`RecordImporter::convert`, `RecordChecker`). Eine
       Korrekturrunde; danach bleiben die gültigen Zeilen, die übrigen werden übersprungen und gemeldet.
    5. **Ein Schreibweg:** Arbeit `test_data` (`TestDataWork`), je Block von höchstens 25 Zeilen zwei Schritte (KI, dann
       Schreiben), jeder Datensatz in einem Sicherungspunkt über `RecordWriter::create()` mit
       `WriteOptions::testData($run)`: Herkunft `test_data`, Kennung `testdata:<uuid>`, Plugins, Änderungsprotokoll und
       Zeilenrecht wie von Hand. Grenzen: Vorgabe 10, höchstens 50 je Tabelle und 300 je Durchgang.
    6. **Kennung:** `app_test_data` (Lauf mit Hinweis und Zusammenfassung) und `app_test_data_records` (Tabelle,
       Schlüssel), Migration 142. Die Liste einer Tabelle und der Datensatz zeigen den Hinweis „Testdaten“.
    7. **Entfernen:** Arbeit `test_data_remove` (`TestDataRemoveWork`) löscht die gemerkten Testdatensätze der App
       **endgültig** (`forceDelete`, auch aus dem Papierkorb und auch bearbeitete), abhängige Tabellen zuerst; zeigt ein
       echter Datensatz auf einen Testdatensatz, hält ihn der `DeleteGuard`, und er wird gemeldet. Stammdaten, auf die
       verknüpft wurde, bleiben unberührt. Keine `UndoWork`: Sie setzt auf den Stand vor der Änderung zurück (Papierkorb,
       geänderte bleiben) und braucht das Änderungsprotokoll.
    8. **Rechte:** `assistant.design` in der App und *anlegen* je Tabelle (beim Start und in jedem Schritt geprüft);
       Entfernen mit *löschen* je Tabelle, auch ohne KI. Kein neues Recht.
    *Warum:* Testdaten machen Auswertungen, Vorlagen und Läufe einer neuen App prüfbar, ohne echte Daten preiszugeben
    oder zu vermischen. Reihenfolge, Bezüge und Mengen sind Regeln, die SAFT sicher rechnet; ein Gespräch hätte nur
    Kosten gebracht. Stammdaten als Ziele, weil Nachschlagetabellen fast immer echte Werte haben. Endgültig löschen,
    weil Testdaten keinen Papierkorb brauchen und bearbeitete sonst stehen blieben.
    *Folge:* Neue Klassen `TestDataPlanner`, `TestDataService` (unter `app/Apps`, weil der Planer alle Datensätze zählt
    und `withoutRowAccess()` unter `app/Ai` verboten ist), `TestDataAssistant`, `TestDataWork`, `TestDataRemoveWork`,
    Modelle `AppTestData`, `AppTestDataRecord`; zwei Lesestellen in `tests/Fixtures/read-sites.json`. Plugin-API
    unverändert 1.19 (`WriteOptions` ist nicht im Manifest). Ein Symbol „Testdaten“ je Zeile der Liste ist ein eigenes
    Thema.

76. **Dokumentvorlagen im Schritt „Dokumentvorlagen“ von „App gestalten“ mit Inhalt vom Vorlagen-Assistenten, weiter
    inaktiv; das Gestalten-Modell sieht nur eine Zusammenfassung** (11.12.2026, B-245, EdElling/SAFT-XT-planung#219,
    APPS.md §7.1.3; Nachtrag zu Nr. 71, ersetzt dort Punkt 12 und `template_set` in Punkt 2). Entschieden am 11.12.2026:
    1. **Werkzeug `template_draft`** statt `template_set`: Name, Grundtabelle, Beschreibung (bis 1500 Zeichen) und
       optional das Ablagefeld. Es ruft `TemplateAssistant::propose()` mit `checkPermission: false` (das Recht des
       Schritts, `documents.manage` und `assistant.design`, ist geprüft); gleicher Name im Entwurf baut ausgehend vom
       bisherigen Stand neu. Rückfrage und Problem gehen an das Modell zurück wie bei `report_draft` (Nr. 71, Punkt 9).
       Das Fachkonzept fasst das Gestalten-Modell in die Beschreibung; der Vorlagen-Assistent sieht nur Beschreibung und
       Platzhalter-Katalog (Datenstufe 0).
    2. **E-Mail-Teile:** Das Antwortschema des Vorlagen-Assistenten hat `email_to`, `email_subject`, `email_body` als
       Text (`""` = keine E-Mail; keine Unions, `ProposalSchema::MAX_UNIONS`), gefüllt nur auf Wunsch eines Versands
       und mit dem `TemplateChecker` geprüft. Auch im Vorlagen-Editor übernimmt das Formular nicht-leere E-Mail-Teile;
       „Rückgängig“ stellt sie wieder her. `email_reply_to` und die QR-Rechnung bleiben dem Editor.
    3. **Eintrag des Entwurfs** `{name, table, description, file_field, recipient, body, file_name, email_*, note}`,
       Inhalt höchstens `TemplatesStep::MAX_BODY` (20 000) Zeichen. `merge()` prüft Inhalt und E-Mail noch einmal mit dem
       `TemplateChecker`; Einträge ohne `body` (ältere Entwürfe) bekommen wie bisher das Grundgerüst.
    4. **Nie der Inhalt an das Gestalten-Modell:** Werkzeug und `draftText()` geben nur `contentSummary()` (Empfänger,
       Anzahl Platzhalter, Abschnitte, E-Mail) und die Notiz des Vorlagen-Assistenten weiter.
    5. **Vorlagen bleiben inaktiv** (`allows()` unverändert); geprüft und aktiviert wird im Editor mit einem
       Beispieldatensatz. Die Seite zeigt je Vorlage Zusammenfassung, Notiz und den Quelltext zum Aufklappen, keine
       PDF-Vorschau, weil eine neue App oft noch keine Datensätze hat.
    6. **Kosten:** eine Anfrage des Vorlagen-Assistenten je `template_draft` (intern höchstens eine Korrektur), im
       Protokoll unter „documents“ und im gemeinsamen Tageslimit.
    *Warum:* Der bewährte Vorlagen-Assistent mit Prüfung und Korrekturrunde schreibt den Inhalt besser als ein zweiter
    Weg im Gestalten-Modell; der Inhalt bleibt aus dessen Kontext, damit jede Runde klein und günstig bleibt. Inaktiv,
    weil Versand und Wirkung erst nach der Prüfung mit echtem Datensatz freigegeben werden sollen. Leitplanken der
    Masken (MASKS.md §11) eingehalten: Schritt nach dem Muster `DesignStep`, Definition `saft-app/1` unverändert, nur
    Hinzufügen.
    *Folge:* Neue Klasse `TemplateDraftTool`, `TemplateSetTool` entfällt; Ansicht `filament.partials.app-design-item`.
    Plugin-API unverändert 1.19.

77. **Personen-Tabellen in Einschränkungen: `me('tabelle')` und `has_role('Name')` als feste Werte je Person, nur im
    Kontext Zeilenrecht** (11.12.2026, B-020 Z4, EdElling/SAFT-XT-planung#142, ROW_ACCESS.md §4.2, §4.3; Nachtrag zu
    Nr. 38 und Nr. 40). Entschieden am 11.12.2026:
    1. **`me('tabelle'[, 'benutzerfeld'])[.feld]`** steht nur rechts in einem Vergleich, mit `=` oder `<>`. Die Tabelle
       ist eine Designer-Tabelle derselben App wie die eingeschränkte Tabelle; hat sie mehrere Benutzer-Felder, ist das
       zweite Argument Pflicht. Mit Feld vergleicht es ein Feld gleicher Art (Verknüpfungen auf dieselbe Tabelle,
       Personen gegen Personen), ohne Feld den Datensatz selbst mit einer Verknüpfung auf die Personen-Tabelle. Nach
       `me()` steht höchstens ein Feld (vorerst keine Pfade).
    2. **Auflösung als feste Liste:** Je Person und Bezug eine Abfrage (`PersonRecords`, Lesestelle `scope: system`,
       ohne Papierkorb), gehalten in `RowAccess` wie die Regeln und mit ihnen geleert. `=` wird `whereIn`, `<>`
       `whereNotIn` mit gesetztem Wert; Text ohne Gross-/Kleinschreibung über den Dialekt (Nr. 41). Mehrere eigene
       Datensätze gelten mit Oder; kein Datensatz, leerer Wert oder keine Person (Ansicht als Rolle ohne Person,
       Konsole) → nicht erfüllt. Der Hinweis „ohne Person leer“ (B-198) gilt auch für `me()`.
    3. **`has_role('Name')`** ist eine Bedingung über die Rollen der Person bzw. unter „Ansicht als Rolle“ die
       simulierten. Erlaubt sind Rollen der App der Tabelle; der Baum nennt die **Rollen-ID** (Umbenennen frei), eine
       gelöschte Rolle macht die Einschränkung ungültig (zu, Nr. 37). Übersetzt als `whereNotIn(x, [])` bzw.
       `whereIn(x, [])` (1 = 1 bzw. 0 = 1), damit `or` stimmt, ohne Raw-SQL.
    4. **Nicht in der Auswahl** (Nr. 52) und nicht in Feld- und Auswertungskontexten; `has_role()` in Regeln folgt mit
       P2 (RULES.md) auf derselben Grundlage. *Nachtrag 11.12.2026 (P2.1, Nr. 78):* In Regeln ist `has_role('Name')`
       ein fester Wert je Ausführung aus den Rollen der schreibenden Person in der App der Tabelle; die Regel nennt die
       Rolle beim Namen (ohne Gross-/Kleinschreibung), eine unbekannte Rolle ist ein Prüffehler.
    5. **App-Definition:** `me.table_key`, `user_field_key`, `field_key` und `role_key`; der Validator verlangt Rollen
       derselben Definition; Installer und Aktualisieren legen zuerst alle Rollen an und dann die Einschränkungen;
       `app.saft_min` ist `0.18.0` (`AppDefinition::SAFT_MIN_PERSON_TABLES`), sobald eine Einschränkung eines davon nennt.
    6. **Personenmerkmale aus dem SSO** (ROW_ACCESS.md §13 Frage 5): nicht jetzt; `me()` deckt sie mit App-Daten ab.
    *Warum:* Region, Abteilung oder Filiale sind Fachdaten der App und gehören in deren Tabellen, nicht in die
    Benutzerverwaltung. Als feste Werte bleibt die Abfrage der Liste eine einzige und der Index des Felds nutzbar; die
    Personen-Tabelle muss die Rolle dafür nicht sehen dürfen. Rollen über ihre ID wie Felder (Nr. 38). Leitplanken der
    Masken (MASKS.md §11): nichts an Feld oder Tabelle, `saft-app/1` nur ergänzt.
    *Folge:* Neue Klasse `PersonRecords`, Bausteine „Eigener Datensatz“ und „Rollen der App“ im Rollenformular,
    `RowFilterAnalyzer::ROW_ONLY`; `me` und `has_role` nicht mehr reserviert; Konformitätsfälle mit eigenem Datensatz
    und Rollen. Keine Migration; Plugin-API unverändert.
78. **Regeln vorher laufen im Schreibweg nach den Nummern und vor den Plugins; ihre Funktionen werden vor dem Übersetzen
    der Formel zu festen Werten** (11.12.2026, B-142 P2.1, EdElling/SAFT-XT-planung#235, RULES.md §4, §5, §7;
    Nachtrag zu Nr. 48, Nr. 49 und Nr. 77). Entschieden am 11.12.2026:
    1. **Definition:** Eine Regel ist eine Definition `saft-process/1` mit `kind: rule` in `process_definitions` (neu
       `custom_table_id` und `sort_order`, Migration 143). Den `ProcessValidator` übernimmt für sie der
       `RuleValidator`: Auslöser `on: record` mit `table` (Designer-Tabelle der eigenen App), `events` aus `created`,
       `updated`, `deleted`, `fields` nur mit `updated`, Bedingung `when`; `phase` ist `before` (`after` folgt mit
       P2.2); Blöcke `reject` (Meldung, auch je Sprache, mit `{{…}}`) und `set` (schreibbare Felder, nicht beim
       Löschen). Die Wirkung ist `record.update` auf der Grundtabelle (für `set`) und `record.search` auf jeder gelesenen
       Tabelle; Tabellen anderer Apps liest eine Regel in P2.1 nicht. Die Freigabe setzt `custom_table_id`. Regeln
       haben kein Startrecht und keine Instanz; `ProcessService` lehnt einen Start ab, Listen, Zeitpläne und Rollen
       sehen nur Läufe (`ProcessDefinition::runs()`).
    2. **Ort im Writer:** `WritePhases` ruft die `RuleEngine` nach Vorgaben, „Übernehmen aus“, fortlaufenden Nummern
       und Nummernkreisen und vor `RecordSaving` und den Formeln; beim Löschen nach der Löschsperre und vor
       `RecordDeleting`. Hat die Tabelle Regeln, rechnet SAFT die berechneten Felder vorab (Antwort auf PROCESSES.md
       Frage 28, erster Teil): Bedingungen sehen aktuelle Werte, `changed()` gilt auch für berechnete Felder. Regeln
       laufen vor den Plugins, ein Plugin sieht also gesetzte Werte und kann noch ablehnen.
    3. **Formelkontext Regel:** `changed(feld)`, `old(feld)`, `isblank(feld)`, `user()` und `has_role('Name')` ersetzt
       `RuleScope` vor dem Übersetzen durch feste Werte; Benutzer-Felder des Datensatzes werden zu ihrem Schlüssel als
       Zahl, damit `verantwortlich = user()` geht. Danach rechnet der gewöhnliche Weg der berechneten Felder bzw. der
       Sammeländerung (`today()` und `now()` erlaubt, weil ein gesetzter Wert einmalig ist). `verknüpfung.feld` und
       Aggregate liest der `Recalculator` ohne Zeilenrecht wie bei berechneten Feldern (Nr. 45); eine neue Lesestelle
       entsteht nicht, die gelesenen Tabellen stehen in der deklarierten Wirkung.
    4. **Ausführung:** je Tabelle in der Reihenfolge `sort_order`, dann Schlüssel; Blöcke nacheinander, gesetzte Werte
       sehen spätere Blöcke und Regeln. `reject` wirft `BusinessRuleException` mit Code `rules.rejected` und dem Namen
       der Regel, ein Formelfehler zur Laufzeit `rules.failed`; beides rollt die ganze Änderung zurück. Die Regeln je
       Tabelle hält `RuleRegistry` (scoped, geleert beim Speichern einer Definition).
    5. **Freigabe:** Ob die Freigabe noch gilt (`ProcessApproval::problem()`), prüft die Engine bei der ersten
       Ausführung je Anfrage; gilt sie nicht, wird die Regel inaktiv und die Verwaltung der App bekommt eine Meldung,
       die Änderung läuft ohne die Regel weiter. Die sofortige Prüfung bei Änderungen an Rollen und Konten ist B-225
       (Frage 17).
    6. **Protokoll `rule_runs`** (Migration 144, `app_id`): in P2.1 nur „abgelehnt“ und „Fehler“. `RuleLog` (scoped)
       sammelt die Zeilen und schreibt sie nach der äussersten Transaktion des Writers, auch nach einem Zurückrollen;
       ein Probelauf (`trial`) verwirft sie. Eine eigene Transaktion des Aufrufers um den Writer rollt auch sie zurück.
    7. **Ohne Regeln:** `WriteOptions::$rules` bzw. `withoutRules()`; die Herkünfte `seed`, `recompute` und
       `numbering` führen nie Regeln aus. Angebundene Tabellen haben keine Regeln.
    *Warum:* Vor den Plugins und Formeln steht eine Regel dort, wo eine Vorgabe auch steht: Ihr Wert zählt für alles
    Weitere, und eine Ablehnung kostet nichts. Feste Werte statt neuer Knoten halten Analyzer, Evaluator und Übersetzer
    der Formeln unverändert. Das Protokoll ausserhalb der Transaktion zeigt gerade die Ablehnungen, die sonst spurlos
    verschwänden.
    *Folge:* Neue Klassen unter `App\Processes\Rules`, Model `RuleRun`, Resource „Automatisierung › Regeln“ (Menü,
    Migration 145) mit Editor, Prüfergebnis, Zusammenfassung und Freigabe wie bei den Läufen. Keine neue Lesestelle;
    Plugin-API unverändert. Phase nachher, Ketten, Probelauf und Regelgraph folgen mit P2.2, das Formular „Wenn … dann“
    mit P2.3.

79. **Regeln nachher führen Befehle des Katalogs in der Transaktion des Speicherns aus; Folgen erben die Kennung des
    auslösenden Schreibvorgangs, Ketten enden nach fünf Ebenen** (11.12.2026, B-142 P2.2, EdElling/SAFT-XT-planung#237,
    RULES.md §6, §7, §10.1; Nachtrag zu Nr. 47, Nr. 49, Nr. 63 und Nr. 78, PROCESSES.md Fragen 27 und 28).
    Entschieden am 11.12.2026:
    1. **Phase nachher:** `phase: after` mit Blöcken `command`: `record.create` (Zieltabelle der eigenen App, Werte
       als Formeln, optional `unless_linked: <verknüpfung>` – angelegt wird nur, wenn noch kein Datensatz der
       Zieltabelle auf diesen zeigt; die Verknüpfung wird gesetzt), `record.update` auf den **Haupt-Datensatz** über
       ein Verknüpfungsfeld (`record`) oder auf **Kinder** über eine Verknüpfung (`children`, `via`, optional
       `where`; intern `record.update_where`, Grenze `commands.set_max`) und `notify` (an `starter`, eine Rolle oder
       ein Benutzer-Feld, Platzhalter `{{…}}`). `reject` und `set` gibt es nachher nicht, Befehle nicht vorher;
       `record.delete` und Mengen über Abfragen bleiben in Regeln ausgeschlossen. Die Wirkung nennt `record.create`,
       `record.update`, `notify` und `record.search` der gelesenen Tabellen.
    2. **Ort im Writer:** `WritePhases` ruft `RuleEngine::after()` nach den Summen und dem Abgleich der Dateien und vor
       `RecordSaved` bzw. nach dem Nachführen beim Löschen und vor `RecordDeleted` (nicht beim endgültigen Löschen).
       Die Befehle laufen über den `CommandExecutor` mit dem Kontext `CommandContext::forRule()` (Akteur „deklarierte
       Wirkung“, Nr. 49; im Architekturtest nur in `RuleActions`): Rechte aus der freigegebenen Wirkung, keine
       Zeilenrechte der Person (`WriteOptions::rule()`, Antwort auf Frage 28, zweiter Teil), Prüfregeln der Zieltabelle
       immer. Scheitert ein Befehl, rollt die ganze Änderung zurück (`rules.failed` mit dem Namen der Regel);
       Mitteilungen gehen nach dem Commit hinaus.
    3. **Ketten:** `RuleChain` (scoped) zählt die Tiefe je äusserstem Schreibvorgang; die Höchsttiefe steht fest in
       `config/commands.php` (`rule_chain_max_depth`, 5, keine Umgebungsvariable). Darüber bricht die Engine mit
       `rules.chain_depth` ab und rollt zurück. Dieselbe Regel läuft für denselben Datensatz in einer Kette nur einmal
       (Kreis). `rule_runs` bekommt `chain_id` und `depth`. Der **Regelgraph** (`RuleGraph`) warnt beim Prüfen, wenn
       andere aktive Regeln nachher über ihre Schreibziele zur Grundtabelle zurückführen; verboten ist das nicht.
    4. **Lesen über Verknüpfungen in Läufen** (Rest von Frage 28): `verknüpfung.feld` in Werten, Bedingungen und
       Platzhaltern von Läufen für alle liest der `Recalculator` ohne Zeilenrecht; die Tabelle steht als
       `record.search` in der deklarierten Wirkung. Persönliche Läufe, Vorschläge des Assistenten und der Nachfilter
       einer Auswahl lehnten das zunächst ab; entschieden ist es für sie mit Nr. 119 (B-259).
    5. **Rücknahme** (Frage 27): Änderungen durch Regeln erben `run` des auslösenden Schreibvorgangs und tragen im
       Protokoll `rule` (Definition, Schlüssel, Version). `ProcessUndo` und `BulkUndo` nehmen diese Folgen mit
       (`UndoLog::ruleFollowUps()`), vor den eigenen Einträgen; die Rücknahme selbst läuft ohne Regeln. „Rückgängig“
       im Verlauf eines Datensatzes (B-173) ist ein gewöhnliches Speichern und führt Regeln aus. Mitteilungen lassen
       sich nicht zurücknehmen; die Zusammenfassung sagt das.
    6. **Protokoll:** Der Verlauf zeigt bei solchen Einträgen „(durch Regel „Name“)“; Läufe bleiben ohne Markierung.
    7. **Probelauf:** `RuleTrial` führt die Fassung im Editor (auch unfreigegeben, `RuleRegistry::trying()`) mit einem
       Datensatz, den die Person sieht, in `RecordWriter::trial()` aus – „angelegt“ als Kopie, „geändert“ mit Feld und
       Wert, „gelöscht“; alle Regeln der Kette laufen mit, am Ende wird alles zurückgerollt. Nur mit *Prozesse:
       verwalten* und den deklarierten Rechten (wie beim Freigeben). Das Ergebnis ist eine Spur in Worten
       (`RuleTrace`) ohne Werte von Datensätzen; `rule_runs` bekommt nichts, Mitteilungen gehen nicht hinaus.
    *Warum:* Eine Folgeänderung in derselben Transaktion kann nie halb stehen bleiben; der Katalog bringt Prüfung,
    Rechte und Protokoll schon mit. Eine feste Tiefe und die Kreiserkennung halten Ketten endlich, ohne fachlich
    sinnvolle Kreise zu verbieten. Erbt die Folge `run`, ist eine Rücknahme vollständig.
    *Folge:* Neue Klassen `RuleActions`, `RuleChain`, `RuleGraph`, `RuleTrace`, `RuleTrial`, Aktion „Probelauf“ im
    Editor; `WriteOptions::$source`, `CommandContext::ORIGIN_RULE`, `UndoLog::ruleFollowUps()`; Lesestellen in
    `RuleActions` (system), `RuleTrial` und der Aktion (person). Keine Migration; Plugin-API unverändert. Das Formular
    „Wenn … dann“ und die letzten Ausführungen folgen mit P2.3, der Auslöser `manual` mit P2.4.

80. **Das Formular „Wenn … und … dann“ ist eine Ansicht des JSON-Dokuments; Pflichtfelder, die eine Regel setzt,
    prüft der Schreibweg nach den Regeln; „Letzte Ausführungen“ zeigen `rule_runs` ohne Werte** (11.12.2026, B-142
    P2.3, EdElling/SAFT-XT-planung#239, RULES.md §4.1, §7.5, §7.6, §10.1; Nachtrag zu Nr. 78 und Nr. 79).
    Entschieden am 11.12.2026:
    1. **Formular als Ansicht:** `RuleDocumentForm` bildet ein Dokument `kind: rule` auf den Zustand des Formulars ab
       (`state()`) und zurück (`document()`); beide Wege ergeben dasselbe Dokument. Wenn: Tabelle, Phase, Ereignisse,
       Felder; Und: Bedingung im Formeleditor (Kontext `FormulaContextKind::Rule` mit `changed`, `old`, `isblank`,
       `user`, `has_role` und den Aggregaten); Dann: vorher `reject` und `set`, nachher `record.create` (mit
       `unless_linked`), `record.update` auf Haupt-Datensatz oder Kinder (`via`, `where`) und `notify`. Vorlage „Feld
       wechselt auf Wert“ (`switchesTo()`: `changed(f) and f = 'v'`). Jede Eingabe schreibt über `SyncsRuleDocument`
       das JSON neu, die Wirkung leitet der `ProcessValidator` ab; eine Eingabe im JSON füllt das Formular. Was das
       Formular nicht abbilden kann (unbekannte Schlüssel oder Blöcke, Blöcke der anderen Phase, Werte falschen Typs),
       sperrt es; dann gilt nur das JSON. Der Wechsel der Phase mit Schritten fragt nach, weil die Schritte entfallen. Die
       Zusammenfassung bleibt unverändert.
    2. **Pflichtfelder nach den Regeln:** `RuleRegistry::setsOnCreate()` nennt die Felder, die eine aktive Regel
       vorher beim Anlegen mit `set` setzt. Das Formular verlangt sie beim Anlegen nicht (Hinweis „Setzt die Regel …
       beim Speichern“), `RecordChecker::hasDefault()` und `check()` behandeln sie wie vorbelegt (Import, Befehle,
       Plugin-API). Nach den Regeln vorher prüft `RuleEngine` die Pflichtfelder und lehnt leere mit `rules.required`
       ab. Ohne Regeln (`WriteOptions::withoutRules()`) gelten die Pflichtfelder wie bisher. Der Prüfer warnt mit
       `rules.required_set`, wenn die Regel beim Anlegen nicht läuft, und mit `rules.required_set_condition`, wenn
       eine Bedingung das Setzen auslassen kann.
    3. **Protokoll ausführlich:** `process_definitions.log_verbose` (Migration 146) schreibt zusätzlich `executed` und
       `skipped` (Bedingung falsch) nach `rule_runs`. Beim Anlegen trägt `RuleLog` den Schlüssel nach dem Einfügen
       nach. „Letzte Ausführungen“ (`RuleRunsRelationManager`, für alle mit Recht zum Bearbeiten der Regel) zeigt
       Ergebnis, Auslöser, Datensatz (verlinkt nur mit Leserecht auf die Tabelle), Person, Zeit, Kette, Fassung, Dauer
       und Meldung, nie Werte von Datensätzen. Die System-Aufgabe `rule_runs_prune` (Migration 147, täglich 03:35, 30
       Tage) kürzt das Protokoll.
    4. **Import ohne Regeln:** Der Import-Dialog bietet „Regeln nicht ausführen“, wenn die Tabelle aktive Regeln hat
       und die Person *Prozesse: verwalten* der App hat; die Arbeit `record_import` liest dann `rules: false` und
       schreibt mit `WriteOptions::import()->withoutRules()`. Die Prüfung der Pflichtfelder folgt dem Schalter.
    *Warum:* Ein Dokument als einzige Wahrheit hält Prüfer, Freigabe, Fassungen und Assistent unverändert; das
    Formular macht nur das Häufige einfach. Erst nach den Regeln weiss der Schreibweg, ob ein Pflichtfeld wirklich leer
    bleibt. Das Protokoll ohne Werte zeigt, dass und warum eine Regel lief, ohne Personendaten zu streuen.
    *Folge:* Neue Klassen `RuleDocumentForm`, `RuleWhenThenForm`, `RuleFormulaContexts`, `SyncsRuleDocument`,
    `RuleRunsRelationManager`, `RuleRunsPruneTask`; `FormulaContextKind::Rule`, `RuleRun::SKIPPED`. Migrationen 146
    und 147. Keine neue Lesestelle; Plugin-API unverändert. Der Auslöser `manual` folgt mit P2.4.

81. **Der Assistent für Regeln arbeitet im Editor der Regel wie der für Läufe: Modus Gestalten, Datenstufe 0, eine
    Regel je Seite, Übernehmen ins JSON** (11.12.2026, B-258, EdElling/SAFT-XT-planung#236, RULES.md §10.2; Nachtrag zu
    Nr. 69, 78 und 80). Entschieden am 11.12.2026:
    1. **Knopf und Recht:** Auf „Regel erstellen“ und „Regel bearbeiten“ steht der Knopf **Assistent** mit dem Fenster
       aus Nr. 67 und den Antwortknöpfen (B-252). Er braucht dasselbe Recht wie bei den Läufen, `processes.assistant`,
       jetzt **KI-Assistent: Automatisierung** (für Läufe und Regeln; keine Migration), dazu das Recht der Seite und den
       Hauptschalter. Das Modell in den KI-Einstellungen heisst ebenso „Automatisierung“ (`AiPurpose::Processes`).
    2. **Runde und Werkzeuge:** Jede Runde ist die Arbeit `assistant_turn` (Nr. 57) mit dem Profil `RuleFormProfile`
       (Kontext `{assistant: rules, subject}`). Werkzeuge: `rule_trigger` (Tabelle, Ereignisse, Felder, Bedingung,
       Phase, Name, Beschreibung; ein Wechsel der Phase entfernt die Blöcke der anderen Phase), `rule_step` (Block über
       seine Kennung hinzufügen, ersetzen, entfernen) und `rule_check`, dazu `schema`, `validate` und `ask_user`. Jedes
       Werkzeug gibt das Prüfergebnis des `RuleValidator` mit Pfad und Code zurück; einen Fehler korrigiert das Modell
       einmal, bleibt er, nennt es ihn der Person. Das Modell sieht nur **Datenstufe 0**, keinen Datensatz und keinen
       Probelauf (der braucht einen Datensatz; ihn macht die Person auf der Seite).
    3. **Eine Regel je Seite:** Der Entwurf (`assistant_sessions.draft`, Typ `process.rule`, `RuleDraft`) beginnt mit der
       Regel im Editor; Änderungen von Hand und im Formular „Wenn … dann“ zählen. Braucht ein Block eine andere
       Bedingung als die Regel, beschreibt der Assistent die zweite Regel und verweist auf „Erstellen“ in der Liste,
       statt sie hier zu bauen (sie ersetzte die erste).
    4. **Übernehmen:** setzt die Regel ins JSON, ohne Name und Beschreibung und mit der abgeleiteten Wirkung; das
       Formular „Wenn … dann“ folgt daraus (Nr. 80). Beim Anlegen setzt es leere Felder Name, Beschreibung und Schlüssel
       (aus dem Namen). **Rückgängig** stellt JSON, Formular, Name, Beschreibung und Schlüssel wieder her. Unter dem
       Entwurf zeigt SAFT Prüfung, Warnungen und die Zusammenfassung ohne KI. Gespeichert wird mit **Erstellen** bzw.
       **Speichern**, wirksam wird die Regel erst nach der Freigabe; die KI speichert und gibt nie frei.
    5. **Erklären:** Auf Wunsch erklärt der Assistent die Regel ausführlicher und ändert nichts; die Zusammenfassung
       bleibt ohne KI (RULES.md §10.1).
    6. **Eingeklappt:** „Wenn … und … dann“ und „JSON“ sind auf den Seiten einer Regel eingeklappt, auch beim Anlegen.
    7. **Prüfer strenger (Nachtrag zu Nr. 78):** Blöcke `reject` und `set` kennen nur `id`, `block` und `message` bzw.
       `values` (`RuleFormat::REJECT_KEYS`, `SET_KEYS`); eine weitere Angabe, etwa eine Bedingung je Block, ist der
       Fehler `processes.unknown_key`. Vorher ging sie still durch und wirkte nicht (gefunden mit der KI-Probe).
    *Warum:* Regeln aus Worten sind der häufigste Wunsch an die Automatisierung; im Editor bleiben Prüfung, Fassung und
    Freigabe unverändert, der Assistent füllt nur das Dokument. Ein Recht für Läufe und Regeln, weil beide
    Prozessdefinitionen sind und dieselbe Seite *Prozesse: verwalten* verlangt. Der strengere Prüfer verhindert, dass
    eine Regel anders wirkt, als sie aussieht.
    *Folge:* Neue Klassen `RuleFormAssistant`, `RuleFormProfile`, `RuleDraft`, `RuleTriggerTool`, `RuleStepTool`,
    `RuleCheckTool`, Trait `AssistsRule`; das Gemeinsame mit den Läufen steht in `LoopFormAssistant` und
    `AssistsWithAgentLoop` (`ProcessFormAssistant` und `AssistsProcessDefinition` bauen darauf). Beide Profile nennen
    den Knopf „Übernehmen“ in der Sprache der Person. Keine Migration, keine neue Lesestelle; Plugin-API unverändert.

82. **Der Knopf einer Regel ist eine Regel ohne Speichern; die persönliche Regel sendet nur „Nachricht an mich“**
    (12.12.2026, B-142 P2.4, EdElling/SAFT-XT-planung#242, RULES.md §4.1, §10, PROCESSES.md Frage 40; Nachtrag zu
    Nr. 51, 78–81). Entschieden am 11.12.2026, Bezeichnungen nach der Abnahme am 12.12.2026:
    1. **Auslöser `manual` (Frage 40):** Ein Knopf ist eine Regel mit `trigger.events: ["manual"]`, nicht ein Lauf ohne
       Vorschau (Hintergrund, Instanz, Transaktion je Treffer) und nicht ein Prozess mit `@record` (braucht Wartepunkte).
       `manual` steht allein, ohne `fields`, mit `phase: after` und denselben Befehlen wie nachher; `when` ist die
       Voraussetzung je Datensatz (`changed()` falsch, `old()` der gespeicherte Wert, `user()` wer klickt). Ein Lauf mit
       Parameter „Datensatz“ aus der Zeile bleibt ein eigenes Thema.
    2. **Ausführung (`RuleButton`):** ein Klick ist eine Transaktion des Writers über alle gewählten Datensätze, alles
       oder nichts (`rules.failed` mit dem Namen der Regel), höchstens `APP_DATA_BULK_MAX` Datensätze, geladen mit den
       Zeilenrechten der Person (Lesestelle `scope: person`); verborgene Zeilen laufen nicht mit. Je Klick eine Kennung
       `rule:<uuid>` als `run`, die die Folgen erben; der Knopf ist Ebene 1 der Kette. `rule_runs` hält bei `manual`
       immer „ausgeführt“ und „übersprungen“ fest. Eine Rücknahme je Klick gibt es noch nicht (Folge-Issue).
    3. **Recht und Ort:** Recht je Regel `processes.run.<key>` wie bei Läufen („Regel ausführen: Name“ im
       Rollenformular), angelegt von `ProcessPermissions::sync()` für freigegebene Knopf-Regeln. Den Knopf sieht, wer
       verwalten darf oder das Recht hat und die Tabelle sieht: als Zeilenaktion und Sammelaktion in der Datenansicht
       und in Detailtabellen (`RuleButtonActions`), nicht im Papierkorb, mit Nachfrage im SAFT-Dialog (Nr. 68) samt
       Zusammenfassung und Anzahl. Der Probelauf kennt den Modus „Knopf“; Formular und Assistent kennen das Ereignis.
    4. **Persönliche Regel (Nr. 51):** eine Regel mit `owner_id`, Ereignisse `created`/`updated` mit `fields` und
       `when`, Phase nachher, genau ein Block `notify` an `{"owner": true}`, ohne Wirkung und ohne Freigabe. Der Prüfer im
       Modus `personal` lässt nur diese Form zu; Bedingung und Platzhalter lesen nur Felder des Datensatzes selbst.
       `PersonalRules` speichert wie `PersonalProcesses`: Recht *Eigene Automatisierungen* (`processes.own`) und *sehen*
       auf die Tabelle, jede gültige Fassung gilt sofort, höchstens 20 je Person und App
       (`commands.personal_rules_max`).
    5. **Ausführung der persönlichen Regel:** `RuleEngine::after()` rechnet die Bedingung mit der Eigentümerin als
       `user()`, schreibt nichts, zählt nicht zur Kette und blockiert das Speichern nie (ein Fehler kommt nach
       `rule_runs`). Nach dem Commit prüft `PersonalRuleNotifier` als Eigentümerin (Wechsel der Person wie
       `WorkRunner::within`): Konto aktiv, Recht, Tabelle und Zeile sichtbar (Lesestelle `scope: person`), dann
       `Bell::send` mit Pfad-Link (Nr. 64). Eigene Änderungen der Eigentümerin melden nichts. Je Regel höchstens 5
       einzelne Meldungen, dann eine Sammelmeldung mit Link auf die Tabelle; gezählt wird je Anfrage bzw. Arbeit, nicht
       je äusserstem Schreibvorgang (jeder Datensatz eines Imports ist ein eigener). Kein Probelauf, keine Demo-Daten,
       kein `withoutRules()`.
    6. **Ruhen und Löschen:** Ohne Recht, ohne Sicht auf die Tabelle oder mit inaktivem Konto ruht die Regel; die Liste
       nennt den Grund. Wird das Konto gelöscht, löscht SAFT seine persönlichen Regeln (sonst wäre `owner_id` null und
       die Regel eine für alle). *Abgelöst durch Nr. 116:* erst beim endgültigen Löschen.
    7. **Oberfläche:** „Automatisierung › Regeln“ ist auch mit *Eigene Automatisierungen* sichtbar; die Eigentümerin
       sieht ihre persönlichen Regeln, die Verwaltung alle ihrer Apps mit Abzeichen und Filter und darf fremde ansehen
       und abschalten, ändern darf nur die Eigentümerin. Der Knopf heisst **„Persönliche Regel …“**, die Aktion
       **„Nachricht an mich“** mit dem Hinweis, dass eigene Änderungen und nicht sichtbare Datensätze nichts melden; in
       Regeln für alle heisst die Aktion **„Nachricht an …“**. Der Regel-Assistent erscheint auf persönlichen Regeln
       nicht; er kennt die Rollen der App und verweist bei „mich“ auf die persönliche Regel. Persönliche Regeln werden
       nicht exportiert.
    *Warum:* Der Knopf braucht weder Vorschau noch Hintergrund, aber Freigabe, Recht und Kette wie jede Regel; eine
    Transaktion je Klick ist für die Person verständlich. Die persönliche Regel gilt ohne Freigabe und muss deshalb
    eng sein: nichts ändern, nur der Eigentümerin melden, nur, was sie sehen darf. Nach der Abnahme zeigte sich, dass
    „Mich benachrichtigen“ als Name mehr verspricht, als die Regel hält (eigene Änderungen); darum dieselben Begriffe
    wie in Regeln für alle und der Hinweis an der Aktion. Erinnerungen nach Datum sind Läufe mit Zeitplan, keine Regeln.
    *Folge:* Neue Klassen `RuleButton`, `RuleButtonActions`, `PersonalRules`, `PersonalRuleNotifier`; `RuleFormat::MANUAL`,
    `OWNER`; `RuleValidator` mit Modus `personal`; zwei neue Lesestellen mit `scope: person`. Keine Migration;
    Plugin-API unverändert. Folge-Issues: Rücknahme je Klick, Vorschlag im Modus Daten und Probelauf für persönliche
    Regeln, Nachricht an bestimmte Personen (B-262, EdElling/SAFT-XT-planung#243).

83. **Freigaben werden gleich nach einer Änderung geprüft; offene Instanzen warten auf die neue Freigabe**
    (12.12.2026, B-225, EdElling/SAFT-XT-planung#180, PROCESSES.md Frage 17, RULES.md §7.4; Nachtrag zu Nr. 49).
    1. **Auslöser (`ApprovalTriggers`):** Recht einer Rolle bzw. Person entzogen, Rolle entzogen (spatie-Ereignisse,
       `permission.events_enabled`), Rolle bzw. Recht gelöscht (Mitglieder vor dem Löschen), Konto deaktiviert oder
       gelöscht, App deaktiviert, Tabelle bzw. Feld deaktiviert, umbenannt, im Typ geändert oder gelöscht. Zugewiesene
       Rechte und Rollen lösen nichts aus. Rechte und Rollen ändern nur die Methoden von spatie; die Formulare für
       Rollen und Personen, die per `sync()` an spatie vorbei speichern, melden nach dem Speichern selbst
       (Architekturtest, Regel 12).
    2. **Prüfung (`ApprovalWatch`, scoped):** Die Auslöser melden Personen und Apps; nach der Antwort (`defer()`, auch
       bei einem Fehler) prüft der Sammler die betroffenen Läufe und Regeln für alle (aktiv, freigegebene Version, ohne
       `owner_id`) je Definition einmal mit `ProcessApproval::problem()`. Betroffen sind bei Personen die Definitionen,
       deren aktuelle Version sie freigegeben haben, in allen Apps; bei Apps und dem Datenmodell alle der App.
    3. **Wirkung (`ProcessApproval::invalidate()`):** nur beim Wechsel von aktiv auf inaktiv, unter Sperre der Zeile:
       Grund in `process_definitions.approval_problem`, offene Instanzen festhalten, bei Regeln eine Zeile in `rule_runs`
       (Ergebnis `invalidated`, Auslöser `approval`, Grund als Meldung), Mitteilung an die Verwaltung der App über
       `Bell::send` mit Pfad-Link (Nr. 64) und Zahl der angehaltenen Instanzen. Spätere Prüfungen (Start, RuleEngine,
       Runner) melden dieselbe Freigabe nicht noch einmal.
    4. **Halt (`ApprovalHold`, `process_instances.approval_hold`, Migration 148):** Eine laufende Instanz geht auf
       „angehalten“, eine wartende bleibt vor der Vorschau, eine angehaltene bleibt angehalten; Protokollzeile
       `~approval` mit Code `processes.approval_invalid`. Bestätigen und Fortsetzen lehnt `ProcessService` ab
       (`processes.approval_hold`); Abbrechen geht. Die Wartefrist (B-223) läuft weiter. Der `ProcessRunner` prüft vor
       jedem Stück und hält fest, auch ohne Auslöser (z. B. Rechte über ein Plugin).
    5. **Neue Freigabe:** Wird dieselbe Version neu freigegeben, entfällt der Halt; fortgesetzt bzw. bestätigt wird
       von Hand. Wird eine andere Version freigegeben, werden festgehaltene Instanzen der alten Version abgebrochen
       (`processes.approval_replaced`, Mitteilung an die startende Person).
    6. **Abgrenzung:** Persönliche Läufe und Regeln (Nr. 51) haben keine Freigabe und ruhen wie bisher; Läufe des
       Assistenten (Nr. 65) handeln als die freigebende Person und werden nicht berührt.
    7. **Oberfläche:** Spalte „Aktiv“ mit Warnzeichen und Grund, Abschnitt „Freigabe ungültig“ auf der Seite des Laufs
       bzw. der Regel, Zustände „Angehalten: Freigabe ungültig“ und „Wartet (Freigabe ungültig)“ an der Instanz.
    *Warum:* Ein Lauf, dessen Freigabe niemand mehr verantwortet, soll nicht bis zum nächsten Start weiterlaufen. Die
    Prüfung nach der Antwort hält die Person nicht auf: Eine App hat einige bis einige Dutzend Definitionen, eine
    Änderung betrifft meist wenige freigebende Personen; eine Arbeit (`WorkType`) wäre zu viel, weil Start, RuleEngine
    und Runner den Fall ohnehin fangen, wenn die Prüfung ausfällt. Von Hand fortsetzen, weil zwischen Halt und Freigabe
    Zeit vergeht und sich Daten ändern.
    *Folge:* Neue Klassen `ApprovalWatch`, `ApprovalTriggers`, `ApprovalHold`; Migration 148; `RuleRun::INVALIDATED`,
    `RuleRun::APPROVAL`; `ProcessInstance::HELD`/`HELD_WAITING` nur zur Anzeige; Architekturtest Regel 12. Keine neuen
    Rechte; Plugin-API unverändert.
    *Nachtrag P3.1* (12.12.2026, EdElling/SAFT-XT-planung#250): Eine Instanz, die an einem Wartepunkt auf Zeit
    festgehalten ist, wird nicht geweckt; `wake_at` bleibt stehen. Wird dieselbe Version neu freigegeben, läuft sie
    beim nächsten Durchgang der Aufgabe **von selbst** weiter, sobald die Zeit um ist (Abweichung von Punkt 5: An
    einem Wartepunkt auf Zeit gibt es niemanden, der fortsetzt). Angehaltene Instanzen setzt weiter eine Person fort
    (Nr. 86 Punkt 7).
    *Nachtrag P6b.2b* (15.12.2026, EdElling/SAFT-XT-planung#284): Der Hinweis „Freigabe ungültig“
    (`ApprovalProblemSection`) prüft die Freigabe der geltenden Version beim Anzeigen noch einmal
    (`ProcessApproval::problem()`). Besteht der Grund nicht mehr (Recht zurückgegeben, Tabelle wieder aktiv), steht
    statt „Prüfen Sie die Rechte …“: „Der Grund besteht inzwischen nicht mehr: Mit ‚Version N neu freigeben‘ gilt die
    Freigabe wieder.“ Abgeschaltet bleibt die Definition trotzdem, bis eine Person neu freigibt (Punkt 5 unverändert);
    `approval_problem` bleibt der Grund der Abschaltung.

84. **Formulare für Regeln und Läufe bestehen aus Bausteinen je Blockart; das Formular „Ablauf“ eines Laufs ist eine
    Ansicht des JSON** (12.12.2026, B-261, EdElling/SAFT-XT-planung#241, PROCESSES.md §12, RULES.md §10.1; Nachtrag zu
    Nr. 69 und Nr. 80). Entschieden am 12.12.2026:
    1. **Ein Baustein je Blockart, in zwei Schichten.** `App\Processes\Forms` bildet Blöcke von `saft-process/1` auf
       den Zustand eines Formulars ab und zurück (`BlockPart`: `SelectPart`, `PreviewPart`, `ForeachPart`, `IfPart`,
       `CreatePart`, `UpdatePart`, `ChildrenPart`, `DeletePart`, `NotifyPart`, `SetPart`, `RejectPart`); das Register
       `BlockParts` bildet Listen von Blöcken in jeder Tiefe ab, `BlockIds` hält Kennungen stabil und eindeutig.
       `App\Filament\Support\ProcessBlocks` enthält je Baustein die Felder; sie kennen nur die Stelle (`BlockHost`,
       `RunHost`), nicht Regel oder Lauf.
    2. **Regeln und Läufe teilen Anlegen, Ändern, Benachrichtigen und die Werte.** Was sich unterscheidet, ist eine
       Option des Bausteins: `unless_linked` gegenüber `as`, Tabelle und Datensatz immer oder wahlweise, die Empfänger.
       `RuleDocumentForm` und `RuleWhenThenForm` sind darauf umgestellt, mit unverändertem Zustand, Dokument und
       Verhalten.
    3. **Formular „Ablauf“** (`RunDocumentForm`, `RunStepsForm`, `SyncsRunDocument`) für Läufe für alle und persönliche:
       Parameter → Auswahl (Tabelle, Filter, Sortierung) → Vorschau → je Treffer ändern, anlegen, löschen,
       benachrichtigen, dazu `if` mit Befehlen in „dann“ und „sonst“. Jede Eingabe schreibt das JSON neu, die Wirkung
       leitet der `ProcessValidator` ab (persönlich: keine); eine Eingabe im JSON und „Übernehmen“ des Assistenten
       füllen das Formular. `key`, `name`, `description`, `trigger`, `schedule`, `limits` reicht es unverändert durch.
    4. **Sperre fürs ganze Formular:** unbekannte Schlüssel an Wurzel, Parameter oder Block, eine andere Form als
       `select` → [`preview`] → `foreach`, Befehle ohne Baustein (`record.create_each`, `record.update_where`,
       `document.generate`, `record.restore`), `if` in `if`, Vorschau oder Schleife über eine andere Menge. Dann gilt
       das JSON. Die Abbildung selbst trägt jede Tiefe; die Grenze setzt nur das Formular.
    5. **Formeleditor:** Filter im Kontext Auswahl, Bedingungen und Werte mit den Funktionen der Sammeländerung, dazu
       die Gruppen „Parameter“ (`param(x)`) und „Variablen“ (`@name`); geprüft mit `ProcessExpressions` und einem
       `ProcessScope` aus dem Formular wie im Prüfer. Kein neuer `FormulaContextKind`, kein neuer Funktionsumfang.
    6. **Anzeige:** Der Abschnitt und seine vier Teile sind eingeklappt und tragen eine Kurzangabe; Schritte und
       Parameter sind eingeklappt und nennen das Wesentliche, ein neuer Eintrag ist offen.
    *Warum:* Der Blockeditor von P5 braucht genau diese Bausteine; gebaut je Blockart statt als fester Satz, entsteht
    mit dem Formular kein Mehraufwand, P5 ergänzt Verschachtelung, freie Reihenfolge und die Blöcke von P3. Das
    Dokument als einzige Wahrheit hält Format, Versionen, Prüfer, Freigabe (Nr. 49, 83), Zusammenfassung und Assistent
    (Nr. 69) unverändert. Eine Sperre fürs ganze Formular ist eindeutig; Schritt für Schritt zu sperren gehört zu P5.
    *Folge:* Neue Klassen unter `App\Processes\Forms` und `App\Filament\Support\ProcessBlocks`, `RunBlockHost`,
    `RuleBlockHost`, `RunFormulaContexts`, `RunStepsForm`, Traits `SyncsDocumentForm` und `SyncsRunDocument`;
    `ProcessValidator::ROOT_KEYS` ist öffentlich. Keine Migration, kein neues Recht, keine neue Lesestelle; Plugin-API
    unverändert.

85. **Die KI-Hilfe für Formeln sitzt im Formeleditor: eine Eingabezeile im Dialog, eine Anleitung aus dem
    Formelkontext, Datenstufe 0** (12.12.2026, B-267, EdElling/SAFT-XT-planung#248, FORMULA_SPEC.md §1, AI_AGENTS.md
    §13.7; Nachtrag zu Nr. 46 und Nr. 67). Entschieden am 12.12.2026:
    1. **Ort:** „Formel aus Worten“ und „Formel erklären“ gehören zum `FormulaEditor` (Nr. 46), nicht zu einem weiteren
       Assistenten. Sie gelten damit an jeder Stelle, die den Editor benutzt (berechnetes Feld, „Vergeben, wenn“,
       Zeilenrecht, Auswertungen, Sammeländerung, „Wenn … und … dann“ der Regeln, „Ablauf“ der Läufe), ohne Änderung an
       den Aufrufstellen.
    2. **Form (Abweichung von Nr. 67):** eine Zeile „Beschreiben Sie, was die Formel tun soll“ mit Knopf
       **Vorschlagen** im Dialog des Editors, kein Andockfenster. Der Editor ist selbst ein Dialog (in der
       Sammeländerung ein Dialog im Dialog); das Andockfenster gehört zur Seite und läge darunter. Die Hilfe ist eine
       Frage mit einer Antwort, kein Gespräch: keine `AssistantSession`, kein Verlauf; die bisherige Formel geht mit,
       damit „ändere sie so, dass …“ geht.
    3. **Ablauf:** im Request, nicht als Arbeit. Es gibt keine Werkzeugschleife (Nr. 57 betrifft sie), sondern einen
       Aufruf mit fester JSON-Antwort über `AiConversation` und höchstens **einer Korrekturrunde**: Geprüft wird mit
       `FormulaContext::check()` der Stelle, die Fehlermeldung geht einmal zurück. Gezeigt wird nur eine Formel, die
       die Prüfung besteht; sonst bleibt die Formel im Editor unverändert und die Person sieht den Grund. Eine
       Rückfrage des Modells (fehlendes Feld, unklare Angabe) erscheint als Text unter der Zeile. Zeitgrenze
       `AI_TIMEOUT`, Beschreibung höchstens 1000 Zeichen, Tageslimit der Person; jede Anfrage steht im
       Änderungsprotokoll (Ereignis `assistant`, Bereich `formulas`).
    4. **Die KI speichert nie:** Der Vorschlag steht im Dialog, darunter wie bisher Prüfung und Beispiel und ein Satz
       in Worten, solange die Formel dieselbe ist. **Vorherige Formel** stellt den Stand vor dem Vorschlag wieder her.
       In die Maske kommt die Formel erst mit „Übernehmen“, gespeichert wird an der Stelle wie bisher.
    5. **Anleitung aus dem Kontext:** `App\DynamicData\Formula\FormulaGuide` baut die Anleitung fürs Modell aus dem
       `FormulaContext`: Schreibweise je Art (`syntax()`), Rechenzeichen und Funktionen aus
       `FormulaContextKind::operators()`/`functions()` mit den Erklärungen der Knöpfe in Englisch (`functions()`) und
       die Bausteine der Stelle, wie sie einzufügen sind (`blocks()`). Auswertungen bekommen damit `[Bezeichnung]` und
       „;“, das Zeilenrecht seine Teilmenge, Läufe `param(x)` und `@name`; eine Stelle ohne Felder sagt das. Die Teile
       sind so geschnitten, dass Tabellen-, Auswertungs- und Regel-Assistent sie später statt ihrer eigenen Texte
       beziehen können; umgestellt sind sie nicht.
    6. **Datenstufe 0:** Das Modell sieht Namen, Beschriftungen, Datentypen und Feldbeschreibungen (B-172), die
       bisherige Formel und die Beschreibung der Person, dazu den festen Hinweistext der leeren Stelle. Nie
       Datensätze, nie das Beispiel der Stelle. Gespeicherte Werte von Auswahlfeldern nur mit der Einstellung „Werte
       von Auswahlfeldern übertragen“; die Bausteine tragen sie und die Feldbeschreibung dafür als eigene Angaben
       (`FormulaContext::facts()`).
    7. **Recht und Modell:** App-Recht `assistant.formulas` (**KI-Assistent: Formeln**, Migration 149), geprüft in
       der App der Stelle (`FormulaContext::$appId`), ohne diese in der aktuellen App; dazu KI eingerichtet und
       Hauptschalter. Fehlt eines, fehlen Zeile und „Formel erklären“, der Editor sieht aus wie bisher. Zweck
       `AiPurpose::Formulas` („Formeln“ unter „Modell je Assistent“). Sprache und Anrede über
       `AppLocale::aiLanguage` (B-246).
    *Warum:* Formeln verlangen technisches Verständnis an jeder Stelle; Sammeländerung, Zeilenrecht und „Vergeben,
    wenn“ hatten keinen Assistenten, an den sich eine Hilfe hängen liesse. Im Editor genügt eine Umsetzung für alle
    Stellen, und die Prüfung der Stelle ist schon da. Ein eigenes Recht, weil diese Stellen kein gemeinsames
    Assistenten-Recht haben. Eine Anleitung aus der Funktionsmatrix statt von Hand geschriebener Texte je Assistent
    hält Modell und Prüfer beisammen: Eine neue Funktion erscheint mit ihrem Eintrag auch in der Anleitung.
    *Folge:* Neue Klassen `FormulaGuide`, `App\DynamicData\Assistant\FormulaAssistant`, `FormulaSuggestion`, Ansicht
    `formula-editor-ai`; `FormulaContext`-Bausteine mit `type`, `description`, `values`. Keine neue `.env`-Variable,
    keine neue Lesestelle; Plugin-API unverändert. Offen: Sammeländerung aus einem Satz im Assistenten · Daten und die
    Umstellung der vorhandenen Assistenten auf `FormulaGuide`.

86. **Prozesse sind die dritte Art von Definitionen; ein Wartepunkt auf Zeit ist eine Weckzeit an der Instanz,
    geweckt wird ohne Person** (12.12.2026, B-142 P3.1, EdElling/SAFT-XT-planung#250, PROCESSES.md §6.2, §7.3, §7.4,
    §15, Fragen 34 und 44; Nachtrag zu Nr. 48, 49 und 83). P3 ist in vier Etappen geschnitten (P3.1 Zeit, P3.2
    Ereignisse, P3.3 Menschen, P3.4 Wiederholen, Unterprozess, Kontrolle); entschieden für P3.1 am 12.12.2026:
    1. **Art `process`:** Blöcke `command`, `if`, `wait`, `fail`, `end` in beliebiger Tiefe, Start von Hand mit
       Parametern (`trigger.on: manual`). Der Datensatz des Prozesses ist ein Parameter der Art `record`
       (`param(x).feld`, B-234). `select`, `foreach`, `preview`, `human`, `repeat`, `call`, Zeitplan und
       `limits.expire_hours` lehnt der Prüfer mit Hinweis auf ihre Etappe ab; `wait` in Regeln und Läufen bleibt
       abgelehnt, ebenso `record.create_each` und `document.generate` mit `collect` in Prozessen. Persönliche Prozesse
       und Prozesse des Assistenten gibt es nicht (P6a.2, P6b.2).
    2. **`wait`:** genau eine Angabe. `until` ist eine Formel mit Ergebnis Datum oder Zeitpunkt (ein Datum weckt um
       00:00 Uhr), `for` ist `{ "minutes" | "hours" | "days": n }` ab dem Erreichen des Wartepunkts. Liegt die Zeit
       nicht in der Zukunft, hält der Wartepunkt nicht an (Protokollzeile `processes.wait_elapsed`). `when`, `on`,
       `timeout` kommen mit P3.2.
    3. **Ein Stück, eine Transaktion:** `App\Processes\ProcessFlow` führt von der Position bis zum nächsten
       Wartepunkt oder zum Ende, über `RecordWriter::batch()` auf beiden Verbindungen; Befehle, Schrittprotokoll und
       der neue Zustand der Instanz entstehen zusammen. Scheitert ein Befehl, ist das Stück zurückgerollt und die
       Instanz „fehlgeschlagen“. Die **Position ist ein Pfad** im Baum (`[2, "else", 0]`), damit ein Wartepunkt in
       einem Zweig stehen kann. `today()` und `now()` gelten je Stück, nicht ab dem Start. Variablen (`as`) bleiben
       über Wartepunkte erhalten. Die Befehle führt weiter der `ProcessRunner` aus (`runBlock()`), der allein den
       Akteur erzeugt (Architekturtest Regel 10); Träger bleibt `ProcessWork`, kein neuer `WorkType`.
    4. **Wecken:** `process_instances.wake_at` (Migration 150), keine eigene Tabelle. Die System-Aufgabe **Prozesse
       fortsetzen** (`process_resume`, Migration 152) läuft alle 5 Minuten (`Frequency::EveryMinutes`, nur für
       System-Aufgaben, nicht wählbar) und führt je fälliger Instanz das nächste Stück sofort aus
       (`ProcessService::wakeDue()`). Ohne Cron übernimmt der Web-Cron (#54); ohne beides wecken die Liste der
       Prozesse, die Seite eines Prozesses und die Instanzseite beim Öffnen, höchstens
       `ProcessService::WAKE_ON_PAGE_SECONDS` lang. Nicht geweckt wird, solange die App gesperrt ist (Nr. 33) oder die
       Freigabe nicht gilt (Nr. 83). **Jetzt fortsetzen** überspringt die restliche Wartezeit, nur mit *Prozesse:
       verwalten*, mit Nachfrage im SAFT-Dialog (Nr. 68).
    5. **Wer handelt (Frage 34, Teil gespeicherte Definitionen):** die deklarierte Wirkung; nach einem Wartepunkt
       ohne Person, gleich wer weckt. Das Ergebnis hängt nicht davon ab, ob die Aufgabe, eine Seite oder die
       Verwaltung geweckt hat. `user()` und `has_role()` gibt es im Formelkontext der Läufe und Prozesse nicht; die
       Wirkung zeigt sich allein am fehlenden `causer` im Änderungsprotokoll.
    6. **Mehrere Instanzen, kein Verfall (Frage 44):** Ein Prozess läuft mehrfach nebeneinander; die Sperre „läuft
       schon“ (Nr. 48) gilt nur für Läufe. Ein Wartepunkt setzt kein `expires_at`, und auch eine angehaltene Instanz
       eines Prozesses verfällt nicht. Bleibt ein Stück stehen, ohne dass jemand zusieht (fehlgeschlagen oder an
       einer Grenze angehalten), bekommen die startende Person, falls aktiv, und die Verwaltung der App eine
       Mitteilung mit Pfad-Link (`ProcessNotices::stoppedUnattended()`, Nr. 64).
    7. **Freigabe (Nr. 83):** Eine wartende Instanz wird festgehalten und nicht geweckt. Dieselbe Version neu
       freigegeben: Sie läuft von selbst weiter, sobald die Zeit um ist. Eine andere Version: abgebrochen wie bisher.
       Ohne Halt läuft eine Instanz mit ihrer Version zu Ende (PROCESSES.md §7.5).
    8. **Oberfläche:** eigener Eintrag **Automatisierung › Prozesse** (`ProcessResource`, Systemmenü
       `automation.processes`, Migration 151) mit Liste (Spalte „Offene Instanzen“), Formular (JSON mit Prüfergebnis,
       Zusammenfassung in Sätzen und Wirkung), Freigabe und Start. Kein Formular „Ablauf“ (Nr. 84 bleibt den Läufen
       vorbehalten; die Bausteine für `wait` baut der Blockeditor von P5). Die Instanzseite ist die der Läufe: „Wartet
       bis …“, keine Zähler, keine Rücknahme (`ProcessInstancePolicy::undo` ist für Prozesse falsch, bis P3.4).
       Kein neues Recht: *Prozesse: verwalten* und je Definition `processes.run.<key>`, im Rollenformular „Prozess
       starten: Name“.
    *Warum:* Warten auf Zeit braucht kein Abonnement, nur eine Weckzeit; `process_waits` jetzt anzulegen, legte P3.2
    fest, bevor dessen Fragen (18, 29) entschieden sind. Eine Aufgabenart statt eines eigenen Aufrufs hält die
    Hintergrundarbeit bei einem Mechanismus; fünf Minuten, weil „stündlich“ für `for: 2 hours` zu grob wäre. Ohne
    Person nach dem Wartepunkt, weil sonst der Zufall bestimmt, mit wessen Rechten ein Stück läuft. Kein Verfall,
    weil der Verfall Läufe vor der Sperre je Definition schützt, die es hier nicht gibt, und ein Prozess nach Wochen
    seinen Stand verlöre. Nur JSON, weil ein Prozess Verschachtelung und freie Reihenfolge braucht, also den
    Blockeditor von P5.
    *Folge:* Neue Klassen `ProcessFlow`, `App\Tasks\Types\ProcessResumeTask`, `App\Filament\Resources\Processes\*`;
    `ProcessService::wake()`/`wakeDue()`, `ProcessInstance::WAITING_TIME` (nur Anzeige), `ProcessFormat::PROCESS`;
    Migrationen 150 bis 152. Beispiel „Rechnung nachfassen“ im Seeder der Musikschule. `RecordChoices::labelOf()`
    zeigt ohne Leserecht den Schlüssel statt eines 403 auf der Instanzseite (galt auch für Läufe). Keine neue
    `.env`-Variable, kein neues Recht, keine neue Lesestelle; Plugin-API unverändert. Offen: P3.2 bis P3.4.    *Nachtrag B-270* (15.12.2026, EdElling/SAFT-XT-planung#254, PROCESSES.md §7.3, §15): Die Arbeit eines Stücks
    endet immer als „fertig“, gleich wie die Instanz steht; die Glocke meldete darum „‚Lauf‘ ist fertig“ auch an
    einem Wartepunkt, vor der Vorschau und nach einem Fehlschlag (nur wenn das Stück ohne Browser endet: Queue oder
    Scheduler). Jetzt entscheidet die Art der Arbeit über die Mitteilung: optionales Interface
    `App\Work\ConcludesItself` (`conclusion(WorkItem): ?Notification`, nicht im `ApiManifest`), das `ProcessWork` an
    `ProcessNotices::pieceConcluded()` weitergibt; der `WorkNotifier` sendet weiter über `Bell` (Nr. 64), nur an die
    startende Person und nur, wenn sie nicht zugesehen hat. Nach dem Zustand der Instanz, mit Namen und Link auf die
    Instanz: fertig, fehlgeschlagen, angehalten („Prozess ‚…‘ ist …“ bzw. „Lauf ‚…‘ ist …“); ein Lauf vor der Vorschau
    meldet „wartet auf die Bestätigung der Vorschau“ mit Trefferzahl und Verfall. **Keine Mitteilung:** an einem
    Wartepunkt eines Prozesses (Zeit, Datensatz, Aufgabe, Arbeit, Unterprozess; auch flüchtige Instanzen), bei einer
    Vorschau nach Zeitplan (`waitingForConfirmation()`), bei einem Halt des Assistenten (`AdHocActor::notify()`), bei
    Abbruch und Verfall und bei Instanzen, die niemand wissentlich gestartet hat (beim Speichern, aus einer Regel, als
    Unterprozess; dort entscheidet `stoppedUnattended()` allein, Punkt 6 und Nr. 90 unverändert). Die Art heisst in
    der Liste „Arbeiten“ „Lauf oder Prozess“. *Warum:* Warten ist kein Ergebnis, und je Stück eine Meldung wäre bei
    `repeat` Lärm; eine Aufgabe meldet sich selbst. Keine Migration, kein neues Recht, Plugin-API unverändert.
    *Nachtrag Abnahme 0.19* (21.12.2026, Befund B3): Nach einem Wartepunkt kam die Meldung nie an. Das Stück läuft dort
    ohne Person (Nr. 86 Punkt 4) und gleich im Request (`ProcessService::reopen()` → `startAndAdvance()`, „zugesehen“),
    der `WorkNotifier` fand also weder Empfänger noch Anlass. Jetzt nennt `ConcludesItself::recipient(WorkItem)` den
    Empfänger – bei `ProcessWork` die Person der Instanz, nicht die der Arbeit –, und `reopen()` meldet ein Stück, das
    im Request endet, wie unter dem Scheduler: niemand sieht nach einem Wartepunkt zu, auch nicht, wer die Aufgabe
    erledigt oder den Datensatz geschrieben hat. Hat das letzte Stück eines Prozesses der Person schon selbst etwas in
    die Glocke gelegt („Wiedervorlage: …“, „Zahlungsaufschub freigegeben“), entfällt „ist fertig“; fehlgeschlagen,
    angehalten und das Ergebnis eines Laufs kommen immer. Plugin-API unverändert (Interface nicht im `ApiManifest`).

87. **Ein Prozess kann für einen Datensatz laufen: Start beim Speichern oder aus einer Regel nach dem Commit, Warten
    auf einen Datensatz über ein Abonnement, das der Schreibweg markiert** (12.12.2026, B-142 P3.2,
    EdElling/SAFT-XT-planung#251, PROCESSES.md §6.2, §7.3, §15, Fragen 18 und 29, RULES.md §5; Nachtrag zu Nr. 33, 34,
    48, 79, 82, 83 und 86). Entschieden am 12.12.2026:
    1. **Prozess für einen Datensatz:** `trigger: { "on": "record", "table": … }` auf einer Designer-Tabelle der
       eigenen App. Der Datensatz steht in jedem Stück frisch gelesen als `@record` bereit und ist der Treffer der
       Befehle ohne `table`/`record`; `as: record` ist abgelehnt. Die Instanz trägt ihn (`record_table_id`,
       `record_key`, Migration 154). Gibt es ihn nicht mehr (gelöscht, Papierkorb), endet die Instanz „abgebrochen“
       (`processes.record_gone`). Von Hand lässt sich ein solcher Prozess nicht starten.
    2. **Start beim Speichern (Kurzform):** mit `events` (`created`, `updated`), dazu `fields` und `when` wie bei
       Regeln (`changed()`, `old()`); `deleted` ist abgelehnt. `App\Processes\ProcessTriggers` wertet in der Phase
       nachher aus, nach den Regeln; ein Fehler in der Bedingung rollt das Speichern zurück und nennt den Prozess
       (`processes.trigger_failed`). Pflichtparameter brauchen eine Vorgabe, weil niemand sie eingibt.
    3. **Start aus einer Regel:** Befehl `process.start` in der Phase nachher (`process`, `params` als Formeln über
       dem auslösenden Datensatz), nur für einen freigegebenen Prozess derselben App, der an der Tabelle der Regel
       hängt; nicht beim Löschen, nicht in persönlichen Regeln. Die Wirkung der Regel nennt ihn als
       `{ "command": "process.start", "process": "<schlüssel>" }` (`DeclaredEffect::toDocument()`); wer freigibt,
       braucht *Prozesse: verwalten*. Ein nicht aktiver Prozess wird übersprungen, das Speichern gelingt. Auch der
       Knopf einer Regel (`manual`, Nr. 82) kann so starten. Der Regel-Assistent schlägt `process.start` nicht vor.
    4. **Nach dem Commit:** Beide Wege merken den Start über `WriteContext::afterCommit()` vor
       (`ProcessService::startForRecord()`); rollt der Schreibvorgang zurück oder ist es ein Probelauf, startet
       nichts. Das erste Stück läuft sofort, auch innerhalb einer laufenden Arbeit (Import, Sammeländerung, Lauf),
       mit der deklarierten Wirkung des Prozesses; `causer` ist die Person, die gespeichert hat, ein Startrecht
       braucht sie nicht. Nach dem ersten Wartepunkt handelt niemand (Nr. 86 Punkt 5). Ein Fehler beim Start lässt
       den schon committeten Schreibvorgang nicht scheitern.
    5. **Höchstens eine offene Instanz je Prozess und Datensatz;** ein weiterer Start entfällt still. **Tiefe:** Ein
       Start aus einem Stück einer Instanz liegt eine Stufe tiefer (`process_instances.depth`); über
       `commands.rule_chain_max_depth` (5) scheitert der auslösende Schreibvorgang mit `processes.start_depth`, wie
       eine zu tiefe Regelkette (Nr. 79). Der Prüfer warnt, wenn ein Prozess die Tabelle ändert, an der er hängt
       (`processes.trigger_self`).
    6. **`wait when`:** Bedingung an einen Datensatz – den des Prozesses oder `record` (`@name`, `param(x)`). Sie
       liest nur Felder dieses Datensatzes, auch berechnete (Summen über Kind-Datensätze); Pfade, `count()` und
       `exists()` sind abgelehnt, denn nur Änderungen an diesem einen Datensatz wecken. `timeout` (Formel oder Dauer)
       ist freigestellt, ohne warnt der Prüfer; mit `on_timeout` läuft bei erreichter Frist dessen Zweig, ohne
       schlägt die Instanz fehl, und die Verwaltung erhält eine Mitteilung. Gilt die Bedingung schon, hält der
       Wartepunkt nicht an (`processes.wait_met`). **Jetzt fortsetzen** läuft weiter, als wäre sie erfüllt.
    7. **Abonnement und Wecken:** Tabelle `process_waits` (Migration 153), eine Zeile je wartender Instanz mit
       Tabelle und Schlüssel. `WritePhases::afterSave()`/`afterDelete()` und `RecordWriter::persist()` (neu
       berechnete Werte) melden jeden geschriebenen Datensatz an `App\Processes\ProcessWaits`. Die Liste der Tabellen
       mit Abonnements liegt im Cache: Ohne Abonnement auf der Tabelle kostet das Schreiben keine Abfrage, sonst ein
       UPDATE (`touched_at`) je Datensatz in der Transaktion des Schreibvorgangs; nach dem Commit wird die Bedingung
       sofort neu geprüft (`ProcessService::recheck()`). Das Stück, das abonniert, sperrt den Datensatz und legt die
       Zeile in derselben Transaktion an; weil die zwei Verbindungen nacheinander committen, prüft der
       `ProcessRunner` nach einem neuen Abonnement einmal nach. Die Aufgabe „Prozesse fortsetzen“ arbeitet markierte
       Abonnements nach, gleicht die Liste ab und räumt Abonnements beendeter Instanzen weg (`heal()`): Bedingungen
       sind Zustände, eine Prüfung zu viel schadet nie. Die Frist steht in `wake_at` und weckt wie ein Wartepunkt
       auf Zeit.
    8. **Angebundene Tabellen (Frage 18):** `trigger.on: record` und `wait when` auf Tabellen des Table-Connectors
       lehnt der Prüfer ab; Änderungen in der fremden Datenbank bemerkt SAFT nicht. Stattdessen auf Zeit warten und
       danach mit `if` prüfen.
    9. **Sperre, Wiederherstellen, Update (Frage 29):** Solange eine App gesperrt ist, startet und weckt nichts
       (Nr. 33); wird sie zwischen Commit und Start gesperrt, entfällt die Instanz. Nach dem Wiederherstellen
       (Nr. 34) bleiben offene Instanzen bestehen und laufen mit dem wiederhergestellten Stand weiter: Alle
       Abonnements der App werden markiert und neu geprüft, die Verwaltung erhält eine Mitteilung
       (`ProcessNotices::restored()`). Änderungen am Datenmodell behandelt Nr. 83 unverändert.
    10. **Mitteilungen:** Bleibt eine vom Speichern oder aus einer Regel gestartete Instanz stehen, erfährt es nur
        die Verwaltung der App, nicht die Person, die gespeichert hat.
    11. **Oberfläche:** Zusammenfassung mit Auslöser, Wartepunkt, Frist und Zweig der Frist; an einem Prozess für
        einen Datensatz kein „Prozess starten“, Spalte „Datensatz“ in den Instanzen; Instanzseite mit „Wartet auf …,
        längstens bis …“, „Datensatz“ und „Gestartet durch“ (seit Nr. 118 „Herkunft“); Zustand „Wartet auf Datensatz“ (nur Anzeige). Im
        Formular der Regeln der Baustein „Prozess starten“ (`StartPart`, `StartFields`, Nr. 84).
    12. **Knopf einer Regel (Nachtrag Nr. 82):** Lief die Regel für keinen Datensatz, zeigt SAFT statt der
        Erfolgsmeldung eine Warnung mit dem Grund: die Beschreibung der Regel, nur ohne Beschreibung die Bedingung im
        Wortlaut; bei teilweiser Ausführung ergänzt derselbe Grund die Erfolgsmeldung.
    *Warum:* Ein Start in der Transaktion des Speicherns liesse einen Prozess für einen Datensatz laufen, den es nach
    einem Rollback nicht gibt, und verlängerte jedes Speichern um ein Stück. Ein Abonnement je Datensatz statt einer
    Prüfung aller Wartenden bei jedem Schreiben hält den Schreibweg billig; die Einschränkung auf Felder des einen
    Datensatzes macht „wer weckt“ entscheidbar, und berechnete Felder decken Summen über Kinder ab. Eine Instanz je
    Datensatz verhindert, dass wiederholtes Speichern Instanzen stapelt. Die Markierung in der Transaktion des
    Schreibvorgangs überlebt einen Abbruch nach dem Commit.
    *Folge:* Neue Klassen `ProcessTriggers`, `ProcessWaits`, `ProcessWait`, `App\Processes\Forms\StartPart`,
    `App\Filament\Support\ProcessBlocks\StartFields`; `ProcessService::startForRecord()`/`recheck()`,
    `ProcessInstance::WAITING_RECORD`, `RULE`, `RECORD`; Migrationen 153 und 154. Zwei Lesestellen in `ProcessFlow`
    (scope system, `tests/Fixtures/read-sites.json`). Beispiel „Zahlung überwachen“ mit Regel samt Knopf im Seeder
    der Musikschule. Keine neue `.env`-Variable, kein neues Recht; Plugin-API unverändert. Offen: P3.3 und P3.4.
88. **Ein Prozess kann auf Menschen warten: Block `human` mit einer Aufgabe in „Meine Aufgaben“; danach handelt der
    Prozess mit seiner Wirkung, `causer` ist, wer erledigt hat; To-dos ohne Warten über `task.create`** (13.12.2026,
    B-142 P3.3, EdElling/SAFT-XT-planung#253, PROCESSES.md §6.2, §6.4, §7.2, §7.3, §7.7, §10, §15, Fragen 26 und 34;
    Nachtrag zu Nr. 51, 53, 64, 83 und 86). Entschieden am 12.12.2026, umgesetzt am 13.12.2026:
    1. **Block `human`** (nur in der Art `process`, beliebige Tiefe): `kind` `approve` (freigeben oder ablehnen mit
       Kommentar) oder `input` (`fields` mit dem Schema von `params`: Name, Art, Bezeichnung je Sprache, Pflicht,
       Vorgabe, `table`/`display` bei „Datensatz“). `to` wie bei `notify`: `starter`, `role` (Rolle der App) und
       `user` (Formel mit Ergebnis Personen-ID, etwa ein Feld vom Typ „Benutzer“ am Datensatz des Prozesses, Nr. 40);
       `title` (Pflicht) und `text` je Sprache mit Platzhaltern, beim Anlegen eingesetzt. `timeout` und `on_timeout`
       wie bei `wait when` (Formel oder Dauer, derselbe Prüfer); `due` aus dem ersten Entwurf von §6.4 entfällt.
       Regeln und Läufe lehnen `human` weiter ab.
    2. **Ergebnis als Variable:** mit `as` sind `@name.approved` (wahr/falsch) und `@name.comment` lesbar, bei
       `input` `@name.<feld>` mit der Art des Felds (Variablenart `task` im `ProcessScope`); sie bleibt über
       Wartepunkte erhalten wie `as` bei Befehlen.
    3. **Zuweisung:** Eine Rolle bleibt dynamisch (wer sie in der App hat, sieht die Aufgabe, auch wer sie später
       bekommt); `starter` und `user` werden beim Anlegen zu Personen aufgelöst (Tabelle `human_task_users`).
       Sichtbar und erledigbar nur für aktive Mitglieder der App (Nr. 60) und, wenn die Aufgabe an einem Datensatz
       hängt, nur mit Leserecht darauf (Tabelle und Zeilenrecht über `RecordChoices::labelOf()`); eine nicht
       sichtbare Aufgabe antwortet mit 404. Die Verwaltung der App (*Prozesse: verwalten*) sieht und erledigt jede
       offene Aufgabe. Wer zuerst erledigt, erledigt für alle (Sperre der Zeile). Findet sich niemand, schlägt das
       Stück fehl (`tasks.no_assignee`) mit Mitteilung nach Nr. 86 Punkt 6 (abgelöst durch Nr. 115: Die Aufgabe entsteht
       trotzdem). Den Datensatz trägt eine Aufgabe nur in
       einem Prozess für einen Datensatz (Nr. 87); ein Parameter „Datensatz“ steht nur im Text.
    4. **Frist:** Gespeichert als `wake_at` der Instanz und `due_at` der Aufgabe. Mit `on_timeout` wird die Aufgabe
       „abgelaufen“, der Zweig läuft, danach geht es hinter dem Block weiter. Ohne `on_timeout` schlägt die Instanz
       **nicht** fehl: Die Zugewiesenen und die Verwaltung (Personen mit *Prozesse: verwalten*, nicht pauschal der
       Super-Admin) erhalten einmal eine Erinnerung, die Aufgabe bleibt offen und steht als überfällig in der Liste;
       die Instanz wartet ohne Frist weiter. Ohne `timeout` warnt der Prüfer nicht.
    5. **Wer handelt nach dem Schritt (Frage 34, Nachtrag zu Nr. 86 Punkt 5):** Das Erledigen startet das nächste
       Stück sofort, mit der deklarierten Wirkung des Prozesses; `causer` ist die Person, die erledigt hat, wie beim
       Start aus dem Speichern (Nr. 87 Punkt 4). Nach dem nächsten Wartepunkt handelt wieder niemand. Die Person
       bestimmt über die Eingabe, nicht über die Rechte; das Ergebnis hängt weiterhin nicht davon ab, wer weckt.
       Erledigt die Verwaltung an Stelle der Zugewiesenen, ist sie `causer`. `notify` mit `to.starter` meldet an die
       Person, die die Instanz gestartet hat, auch wenn das Stück ohne Person oder durch eine andere läuft (vorher ging
       die Mitteilung nach einem Wartepunkt an niemanden). Für Ad-hoc-Instanzen bleibt Frage 34 bis P6a.2 offen.
    6. **Frage 26:** (a) `human` und `wait` bleiben in `foreach` verboten; ein Wartepunkt je Treffer wäre ein
       Unterprozess (`call`, P3.4). (b) Befehl **`task.create`** ohne Warten: Art „To-do“ (nur „Erledigt“), `to`,
       `title`, `text` wie bei `notify`, Bezug zum Treffer bzw. Datensatz des Prozesses, `timeout` als Frist (bei
       Erreichen einmal eine Erinnerung über „Prozesse fortsetzen“, `HumanTasks::remindDue()`). In Regeln (nur nachher),
       Läufen (je Treffer) und Prozessen; in der Wirkung deklariert wie `notify`, zählt gegen
       `limits.max_notifications`, im Probelauf entsteht nichts, nicht zurücknehmbar; in persönlichen Definitionen nur
       an die Eigentümerin (Nr. 51). Die Assistenten schlagen ihn noch nicht vor (P6a.2).
    7. **Kontrolle:** Endet eine Instanz (abgebrochen, fehlgeschlagen, beendet), werden ihre offenen Aufgaben
       „abgebrochen“. **Jetzt fortsetzen** gibt es an einer Aufgabe nicht; die Verwaltung erledigt sie stattdessen.
       Erledigen in einer gesperrten App ist abgelehnt (Nr. 33). Ist die Freigabe ungültig (Nr. 83), speichert das
       Erledigen das Ergebnis, und die Instanz läuft nach der neuen Freigabe derselben Version mit fälliger Weckzeit
       von selbst weiter.
    8. **Oberfläche:** Systemmenü **Meine Aufgaben** nach dem Dashboard (`my_tasks`, Migration 157, ohne Recht am
       Eintrag, ohne Zähler, in `SystemObjects::routes()`), Liste über alle Apps mit Filter offen/erledigt, Titel, App,
       Datensatz, Frist (überfällig rot) und Zuweisung; Seite je Aufgabe mit Text, Datensatz, Prozess und den Knöpfen
       „Freigeben“/„Ablehnen“ mit Kommentar, den Feldern der Beschreibung oder „Erledigt“. Die Felder baut
       `App\Filament\Support\ParamInputs` aus derselben Beschreibung wie den Startdialog (MASKS.md §11 Leitplanke 4).
       **Widget „Meine Aufgaben“** (höchstens 10 offene nach Frist, Anzahl im Kopf), persönliches Recht
       `widgets.my_tasks`, per Migration 158 an alle Rollen und Profile mit `widgets.my_changes`. Instanzseite:
       Zustand „Wartet auf Aufgabe“ (nur Anzeige), „Wartet auf: Titel, an …, Frist …“ mit Link, Protokollzeile
       „freigegeben/abgelehnt/eingegeben durch …“ ohne Werte (Nr. 53). Im Formular der Regeln und Läufe der Baustein
       „Aufgabe an …“.
    9. **Glocke (Nachtrag Nr. 64):** „Neue Aufgabe“ an alle, die sie in dem Moment erledigen könnten, nach dem Commit;
       „Frist erreicht“ bei der Erinnerung; Titel allgemein, der Titel der Aufgabe steht im Text nur, wenn sie keinen
       Datensatz trägt (die Glocke prüft kein Zeilenrecht); Pfad-Link auf die Seite der Aufgabe. Beim Erledigen keine
       Mitteilung.
    10. **Änderungsprotokoll:** `HumanTask` mit `LogsActivity`; das Ergebnis wird mitprotokolliert, es ist der Beleg
        der Entscheidung; Verursacher ist die erledigende Person.
    *Warum:* Ein Wortschatz für Fristen (`timeout`/`on_timeout`) hält Prüfer und Formular einfach. Eine Entscheidung
    soll nicht verloren gehen, nur weil sie spät kommt; deshalb ohne `on_timeout` eine Erinnerung statt Fehlschlag. Mit
    der Wirkung des Prozesses nach dem Schritt bleiben die Rechte vorhersehbar, der `causer` zeigt trotzdem, wer
    entschieden hat. `task.create` jetzt, weil Tabelle, Seite, Widget und Glocke dieselben sind und Beispiel 3.1 aus
    AI_AGENTS.md ohne App-Tabelle möglich wird. 404 statt 403, damit eine fremde Aufgabe ihr Dasein nicht verrät.
    *Folge:* Neue Tabellen `human_tasks` und `human_task_users` (Migrationen 155, 156), Modell `HumanTask`
    (Base-Model-Muster), Dienst `App\Processes\HumanTasks`, Befehl `App\Commands\Tasks\TaskCreate`,
    `App\Filament\Resources\MyTasks\*`, `App\Filament\Widgets\MyTasksWidget`, `ParamInputs` (aus
    `StartProcessAction` herausgelöst, Lesestelle dorthin verschoben); `ProcessInstance::WAITING_TASK`,
    `ProcessService::continueAfterTask()`, `ProcessFlow::deadline()`; Migrationen 157 und 158. Beispiel
    „Zahlungsaufschub“ (Eingabe durch die startende Person, Freigabe durch die Rolle „Musikschule“ mit Frist; seit Musikschule 1.17 durch die
    Rolle „Schulleitung“, B-299) im Seeder der Musikschule. Neues persönliches Recht `widgets.my_tasks`, keine neue `.env`-Variable; Plugin-API
    unverändert. Offen: P3.4. Die Meldung „ist fertig“ an Wartepunkten ist mit B-270 behoben (Nachtrag zu Nr. 86).
    *Nachtrag (17.12.2026, B-298/E1, EdElling/SAFT-XT-planung#302):* Punkt 3 „Den Datensatz trägt eine Aufgabe nur in
    einem Prozess für einen Datensatz“ gilt nicht mehr: `human` und `task.create` nennen ihren Datensatz mit `record`
    (Nr. 110).
89. **Prozesse wiederholen Schritte (`repeat`), rufen Unterprozesse auf (`call`), arbeiten Mengen ab
    (`select`/`foreach`) und starten nach Zeitplan** (13.12.2026, B-142 P3.4a, EdElling/SAFT-XT-planung#256,
    PROCESSES.md §6.2, §6.5, §7.2, §7.3, §7.4, §7.7, §15, Frage 28; Nachtrag zu Nr. 86 und 87). Entschieden und
    umgesetzt am 13.12.2026:
    1. **`repeat`** (nur in der Art `process`, beliebige Tiefe): `steps`, `until` (Bedingung, Pflicht), `max`
       (Vorgabe 10, höchstens 100), `on_max`. `until` wird **nach** jedem Durchgang geprüft, es gibt also mindestens
       einen. Ist `max` erreicht, läuft `on_max` und danach der Block hinter `repeat`; ohne `on_max` schlägt die
       Instanz fehl (`processes.repeat_max`) mit Mitteilung nach Nr. 86 Punkt 6. Wartepunkte im Durchgang sind
       erlaubt; der laufende Durchgang steht in der Position (`loops`). Jeder Durchgang protokolliert seine Blöcke
       eigens: `process_steps.hit` trägt die Durchgänge der umgebenden Wiederholungen (`mahnen:2`); darum stehen
       `select` und `foreach` nicht in einer Wiederholung (`processes.repeat_block`).
    2. **Gelesene Datensätze nach einem Befehl neu lesen:** Nach jedem Befehl im Stück vergisst der `ProcessScope` die
       gelesenen Datensätze von Parametern und Variablen (`forgetRecords()`); spätere Blöcke und `until` sehen den
       neuen Stand wie bei `@record` (Nr. 87). Sonst sähe eine Wiederholung ohne Wartepunkt ihre eigenen Änderungen
       nie.
    3. **`call`:** startet einen für alle gespeicherten Prozess derselben App (`process`, Schlüssel), mit `params` als
       Formeln wie `process.start` (Nr. 87) und bei einem Prozess für einen Datensatz mit `record` (ohne `record` der
       Treffer bzw. Datensatz des Aufrufers derselben Tabelle). `wait` (Vorgabe wahr) lässt den Aufrufer warten, bis
       der Unterprozess endet; `as` liefert `@name.done`, `@name.status` und `@name.started`, keine Variablen des
       Unterprozesses. Endet ein abgewarteter Unterprozess nicht mit „beendet“, schlägt der Aufrufer fehl
       (`processes.call_failed`), ausser mit `on_error: continue`. Der Prüfer verlangt die aufgerufene Definition mit
       aktueller Version, lehnt Kreise über die aktuellen Versionen ab (`call_cycle`) und leitet `process.start` in
       die Wirkung ab; die Freigabe braucht damit *Prozesse: verwalten* wie bei Regeln.
    4. **Unterprozess als Instanz:** Herkunft `call`, `caller_id` (Migration 159), Tiefe des Aufrufers plus 1 mit der
       Grenze aus Nr. 87 (`processes.start_depth`), Person des Aufrufers. Er wird in der Transaktion des Aufrufers
       angelegt und läuft nach dem Commit (`ProcessService::driveCalled()`) mit **seiner** deklarierten Wirkung und
       seinen Grenzen (Teil `call` von Frage 28; persönliche Prozesse gibt es noch nicht). Ein Fehler dort lässt das
       Stück des Aufrufers bestehen. Endet der Unterprozess, weckt das Modell den wartenden Aufrufer sofort
       (`calledEnded()`); kann er nicht laufen (App gesperrt, Freigabe ungültig), bekommt er eine fällige Weckzeit.
       Läuft für den Datensatz schon eine offene Instanz, startet `call` keine zweite: Protokoll „läuft schon“
       (`processes.call_running`), `started` falsch, kein Warten.
    5. **Abbrechen:** Wer den Aufrufer abbricht, bricht den Unterprozess ab, auf den er wartet, mit dessen eigenen
       Abonnements und Aufgaben (`processes.messages.caller_cancelled`). Nicht abgewartete Unterprozesse laufen
       weiter. **Jetzt fortsetzen** gibt es am Warten auf einen Unterprozess nicht.
    6. **`select`/`foreach` in Prozessen:** `foreach` steht direkt hinter seinem `select` in derselben Liste (sonst
       `process_foreach_position`); in `do` nur `command`, `if` und `call` ohne Warten (Frage 26, `foreach_block`,
       `call_wait_foreach`). Beide laufen als eigene Abschnitte ausserhalb der Transaktion des Stücks: `select`
       speichert die Treffer in `hits`, `foreach` hat je Treffer eine Transaktion wie die Läufe (`on_error`,
       Zähler „verarbeitet“/„fehlgeschlagen“, Fortsetzen nach Zeitgrenze an der Position `hit`). Keine Vorschau.
    7. **Zeitplan:** Die Aufgabenart „Prozess starten“ startet auch Prozesse (Herkunft `schedule`, ohne Person).
       Sie überspringt nur, solange eine vom Zeitplan gestartete Instanz offen ist; von Hand gestartete zählen nicht.
       Prozesse für einen Datensatz haben keinen Zeitplan (`tasks.results.process_record`).
    8. **Oberfläche:** Zustand „Wartet auf Unterprozess“ mit Link „Zum Unterprozess“; unter Angaben „Aufgerufen von“
       bzw. „Unterprozesse“; die Zeile „Je Treffer: … verarbeitet · … mit Fehler“ nach einem `foreach`; der
       Zeitplan auf der Seite eines Prozesses ohne Datensatz; die Zusammenfassung beschreibt `repeat` und `call`.
    *Warum:* `until` nach dem Durchgang entspricht „nochmals, bis …“ in der Fachsprache und braucht keinen leeren
    ersten Durchgang. Das Ergebnis eines Unterprozesses als Zustand hält die Grenze zwischen den Definitionen klar;
    Werte tauschen beide über Datensätze. Der Unterprozess in der Transaktion des Aufrufers macht die Verbindung
    beider atomar; sein erstes Stück nach dem Commit hält Fehler des einen vom anderen fern. Eine Transaktion je
    Treffer wie bei den Läufen, damit ein Fehler nicht die ganze Menge zurückrollt.
    *Folge:* `ProcessFormat::REPEAT`/`CALL`, `App\Processes\ProcessCalls`, `ProcessExpressions::param()`,
    `ProcessScope::forgetRecords()`, `ProcessRunner::selectInProcess()`/`foreachInProcess()`, `ProcessFlow::segment()`;
    `ProcessDefinition::startTarget()` als einzige Suche nach dem Ziel von `call` und `process.start` (WORKFLOWS.md §9
    Leitplanke 11; ein Unterprozess für einen Datensatz trägt ihn mit, Leitplanke 4); `ProcessInstance::CALL`, `WAITING_CALL`, `caller()`, `callees()`; Migration 159. Beispiel „Offene Rechnungen
    überwachen“ (Auswahl, je Rechnung „Zahlung überwachen“ ohne Warten) im Seeder der Musikschule. Keine neue
    Lesestelle, kein neues Recht, keine neue `.env`-Variable; Plugin-API unverändert. Offen: P3.4b (*Prozesse:
    überwachen*, Schritt wiederholen, Rücknahme für Prozesse samt Unterprozessen, Nutzungen der Versionen, Rest von
    Frage 44).

90. **Kontrolle der Prozesse: Recht *Prozesse: überwachen*, Schritt wiederholen, Rücknahme samt Unterprozessen,
    Schutz laufender Versionen** (13.12.2026, B-142 P3.4b, EdElling/SAFT-XT-planung#264, PROCESSES.md §7.5, §7.6,
    §7.7, §12, §15, Frage 44; Nachtrag zu Nr. 50, 60, 83 und 86–89). Entschieden und umgesetzt am 13.12.2026:
    1. **Recht *Prozesse: überwachen*** (`processes.monitor`, App-Recht, Migration 160): Wer es hat, sieht in der App
       die Instanzen aller Läufe und Prozesse für alle, hält sie an, setzt sie fort, bricht sie ab, wiederholt einen
       Schritt und nimmt sie zurück; die Definitionen liest er, ohne sie zu ändern, freizugeben oder zu starten.
       Nicht dazu gehören **Jetzt fortsetzen** an einem Wartepunkt (überspringt, was die Definition verlangt; bleibt
       bei *verwalten*), das Erledigen fremder Aufgaben und die Sammeldatei eines Laufs (Dokumente ohne Zeilenrechte).
       Persönliche Läufe und Läufe des Assistenten bleiben bei Eigentümerin und Verwaltung.
    2. **Rechte an einer Stelle** (WORKFLOWS.md §9 Leitplanke 7): Sehen, Steuern, Abbrechen, Wiederholen und
       Zurücknehmen einer Instanz entscheidet `ProcessPermissions` (`canViewInstance()`, `canControlInstance()`,
       `canCancelInstance()`, `canRetryInstance()`, `canUndoInstance()`, `instanceScope()`); `ProcessInstancePolicy`,
       Seiten und Dienste fragen nur dort. Die Policy bleibt bewusst ohne `viewAny`, damit die Seite der eigenen
       Instanz allen offen steht, die sie sehen.
    3. **Wer nur gespeichert hat, steuert nicht:** Bei der Herkunft `record`, `rule` oder `call` zählt die auslösende
       Person nicht als startende Person (`ProcessPermissions::started()`); sie sieht die Instanz, steuern
       Verwaltung und Überwachung. Die Herkünfte stehen als Liste am Modell (`ProcessInstance::ORIGINS`, Leitplanke 1).
    4. **Liste „Überwachung“** (*Automatisierung › Überwachung*, Systemmenü `automation.monitoring`, Migration 162):
       Instanzen der Apps, in denen die Person verwaltet oder überwacht, mit App-Auswahl und den Filtern Zustand
       (Vorgabe: offen und fehlgeschlagen), Art, Herkunft und Person; keine Reiter je Art (Leitplanke 8).
    5. **Schritt wiederholen** (`ProcessService::retry()`), nur Art `process`: wenn die Instanz an einem Fehler in
       einem Schritt (Befehl, Formel, Regel, Datenbank) oder an einem gescheiterten Unterprozess fehlgeschlagen ist.
       Nicht nach `fail` (`ProcessInstance::FINAL_ERRORS`), einer Frist ohne `on_timeout`, einer Wiederholung ohne
       `on_max`, einem gelöschten Datensatz, einem Abbruch oder einer Rücknahme. Das gescheiterte Stück war
       zurückgerollt; es läuft ab dem letzten Wartepunkt noch einmal, in einem `foreach` ab dem gescheiterten Treffer.
       Es handelt mit der deklarierten Wirkung, `causer` ist, wer wiederholt (wie Frage 34). App gesperrt oder
       Freigabe ungültig: abgelehnt. Die gescheiterte Protokollzeile bleibt; der neue Versuch protokolliert unter
       `process_steps.attempt` (Migration 161, im eindeutigen Schlüssel; Zähler `retries` der Instanz). Hat ein
       Aufrufer auf den gescheiterten Unterprozess gewartet, wird am Aufrufer wiederholt, der einen neuen
       Unterprozess startet (`processes.retry_at_caller`). Läufe haben den Knopf nicht: Fortsetzen nach
       `on_error: pause` gibt es, und ein neuer Start verarbeitet nichts doppelt.
    6. **Rücknahme für Prozesse** (Nachtrag zu Nr. 50): an einer beendeten, fehlgeschlagenen oder abgebrochenen
       Instanz, wenn auch alle ihre Unterprozesse zu Ende sind. Ein Gang nimmt die Instanz und alle Unterprozesse
       zurück (`ProcessInstance::treeIds()` über `caller_id`, alle Ebenen, mit und ohne Warten), jede mit ihrer
       Kennung (`UndoSource::runs()`, `UndoLog::logged()` mit mehreren Kennungen), rückwärts in der Reihenfolge des
       Schreibens. Angeboten nur an der obersten Instanz. Akteur ist die deklarierte Wirkung. Stehen bleiben und
       werden gemeldet: Mitteilungen, Dokumente, vergebene Nummern, Aufgaben und To-dos, über `process.start`
       gestartete Prozesse (eigene Instanzen, selbst zurücknehmbar).
    7. **Schutz laufender Versionen** (PROCESSES.md §7.5, `ProcessVersionUsages`, seit Nr. 98 `ProcessUsages`): Ein Feld oder eine Tabelle lässt
       sich nicht löschen, solange eine Version mit offenen Instanzen sie nutzt, auch eine ältere als die aktuelle
       (`tables.errors.used_by_open_instances`). Gelöscht wird nur Deaktiviertes, und das Deaktivieren macht die
       Freigabe schon ungültig (Nr. 83). Darum fragt die Prüfung den `ProcessValidator`: Die Version ist jetzt
       ungültig und wäre gültig, wäre das Feld bzw. die Tabelle aktiv (`CustomTableLookup::pretending()`, ohne zu
       speichern). Deaktivieren, Typwechsel und Umbenennen bleiben bei Nr. 83.
    8. **Mitteilung** (Rest von Frage 44, Nachtrag zu Nr. 86 Punkt 6): Über ein unbeobachtet gescheitertes oder
       angehaltenes Stück erfahren zusätzlich alle aktiven Personen mit *überwachen* in der App
       (`ProcessPermissions::overseers()`); ist die startende Person nicht mehr aktiv, nur Verwaltung und Überwachung.
    *Warum:* Wer Abläufe im Betrieb betreut, soll eingreifen können, ohne Definitionen ändern zu dürfen; die
    Trennung von *verwalten* hält die Freigabe (Nr. 49) bei wenigen. Wiederholen ab dem letzten Wartepunkt ist
    möglich, weil ein Stück eine Transaktion ist: Nichts ist halb geschehen. Der Versuch im Schlüssel des Protokolls
    hält die Geschichte des Fehlers, statt sie zu überschreiben. Die Rücknahme am obersten Aufrufer verhindert einen
    halben Stand zwischen Aufrufer und Unterprozess. Das Löschen ist nicht umkehrbar, das Deaktivieren schon; darum
    sperrt nur das Löschen.
    *Folge:* `ProcessPermissions::MONITOR`, `ProcessService::retry()`, `ProcessInstance::retryProblem()`,
    `attempt()`, `awaitedByCaller()`, `treeIds()`, `ProcessFormat::blockKind()`, `ProcessUndo::runs()`,
    `App\Processes\ProcessVersionUsages` (seit Nr. 98 `ProcessUsages`), `ListProcessInstances`; Migrationen 160–162; das Recht im
    `RolesAndPermissionsSeeder`, der Eintrag im `MenuSeeder`. Die Rücknahme liest die App je Instanz (Leitplanke 11),
    Ausnahmen für flüchtige Instanzen hängen an `isAdHoc()` (Leitplanke 10). Keine neue Lesestelle, kein neues
    Modell, keine neue `.env`-Variable; Plugin-API unverändert. Offen: die allgemeinen Nutzungen im Table-Designer
    (Umbenennen führt nach, Reiter „Verwendet in“) mit P5; die Steuerung durch den Agenten über Befehle mit P6a.2.

91. **E-Mails als Befehl `mail`, Dokumente versenden, heikle Befehle an einer Stelle, Haltepunkte** (13.12.2026,
    B-142 P4.1, EdElling/SAFT-XT-planung#268, PROCESSES.md §5.1, §5.2, §6.5, §15, Fragen 5, 9, 25; Nachtrag zu Nr. 50,
    51, 53 und 84). Entschieden und umgesetzt am 13.12.2026:
    1. **Befehl `mail`** (`App\Commands\Messages\Mail`, Wirkung `external`, Probelauf `describe`, Rücknahme `none`):
       an die startende bzw. speichernde Person, eine Rolle der App, Personen aus einem Feld vom Typ Person und an
       Adressen (`to.address`, Text mit Platzhaltern, mehrere mit Komma, z. B. `{{kontaktperson.email}}`). Betreff
       und Text als ein Text oder je Sprache; Personen bekommen ihre Sprache, Adressen die Vorgabesprache der
       Installation (`AppLocale::pick()`). Reiner Text (`App\Mail\ProcessMail`), Absender aus den Einstellungen, Name
       aus dem Briefpapier der App, optional Antwortadresse. Versandt wird nach dem Commit
       (`WriteContext::afterCommit()`), im Probelauf nicht. Keine gültige Adresse ist ein Fehler des Treffers
       (`commands.mail_no_address`; ohne Empfänger siehe Nr. 115). Ausgabe `recipients` (Stufe 1) und `sent` (Stufe 0), keine Adressen.
    2. **`document.generate` mit `send: true`:** das Dokument als Anhang an die Adresse der Vorlage, mit Betreff und
       Text der Vorlage, über `DocumentMailer` (kein zweiter Versandweg; mit deklarierter Wirkung ohne die Prüfung der
       Person). Fehlt der Vorlage die Adresse, lehnt der Prüfer ab (`document_no_mail`). Ausgabe `sent`.
    3. **Rechte:** neues App-Recht *E-Mails: versenden* (`mail.send`, Migration 163, Seeder, Rollenvorschläge von „App
       gestalten“); für Dokumente das vorhandene *Dokumente: versenden*. Deklarierte Wirkung `mail` (ohne Tabelle)
       bzw. `document.send` (Grundtabelle der Vorlage); die freigebende Person braucht das Recht
       (`ProcessApproval::missingRights()`), sonst wird die Freigabe ungültig (Nr. 83).
    4. **Grenzen:** `limits.max_mails` je Instanz zählt Adressen (`ProcessBudget::MAILS`); erreicht, hält die Instanz
       an. Persönliche Läufe und Prozesse schicken `mail` nur an die Eigentümerin und versenden keine Dokumente
       (Nr. 51); persönliche Regeln kennen weiter nur ein `notify`. Vorschläge des Assistenten enthalten weder `mail`
       noch `send` (`proposal_mail`), bis P6a.2 die Pflichtgrenze bringt.
    5. **Heikel an einer Stelle:** `App\Commands\CommandRisk::sensitive()`: Wirkung `external` oder `structure` ohne
       Rücknahme, ausser `notify` (bleibt in SAFT); `document.generate` nur mit `send`. Daraus folgen die Häkchen in
       Vorschlägen (`ProcessService::risky()`), der Zusatz „Geht nach aussen, lässt sich nicht zurücknehmen“ in der
       Zusammenfassung und die Haltepunkte.
    6. **Haltepunkte im Prüfer** (Warnungen, SAFT fügt nichts ein): in einem Prozess an einem heiklen Befehl, dem auf
       seinem Weg kein `human` der Art `approve` vorausgeht (`processes.hold_point`), ausser vor dem ersten
       Wartepunkt eines von Hand gestarteten Prozesses; in einem Lauf, wenn er ohne Vorschau oder nach Zeitplan ohne
       Bestätigung heikel versendet (`processes.hold_point_run`). Regeln bekommen keine Warnung.
    7. **Fehlschlag nach dem Commit:** Die Datensätze stehen; nichts wird nochmals versandt. Im Lauf oder Prozess
       bekommt die Protokollzeile den Code `commands.mail_failed` (Zustand bleibt erledigt, damit ein Fortsetzen nicht
       nochmals sendet), und die Glocke meldet es einmal je Instanz der startenden Person und der Überwachung
       (`ProcessNotices::mailsFailed()`). Bei einer Regel geht die Meldung an die Person, die gespeichert hat
       (`MailFailures`, `ProcessNotices::mailsFailedForPerson()`).
    8. **Rücknahme** (Rest von Frage 9, Nachtrag zu Nr. 50): Versandte E-Mails und Dokumente sperren nicht; sie
       bleiben und werden in Nachfrage und Ergebnis gezählt (`ProcessUndo::mails()`).
    9. **Oberfläche** (Nachtrag zu Nr. 84): Baustein „E-Mail an …“ (`MailPart`, `MailFields`) in „Ablauf“ und „Wenn …
       und … dann“ mit „Adresse aus Feld“ (Felder mit E-Mail-Adresse, auch über eine Verknüpfung,
       `BlockTables::mailFields()`) und einer Hilfe zum Aufklappen. „Wenn … und … dann“ ist wie „Ablauf“ in
       eingeklappte Teile mit Kurzangabe gegliedert (`FormPart`). Im Rollen-Dialog stehen die Funktionsrechte in zwei
       Gruppen: allgemeine Rechte und Rechte dieser App (Läufe, Regeln, Prozesse, Plugins einer App,
       `RoleForm::appSpecific()`). `document.generate` mit `send` bleibt im JSON.
    *Warum:* Was hinausgeht, lässt sich nicht zurückholen; darum entscheidet eine Stelle, was heikel ist, und alle
    Oberflächen und Prüfungen fragen dort. Der Versand nach dem Commit verhindert E-Mails über Änderungen, die nie
    gespeichert wurden. Ein Fehlschlag danach wird gemeldet und nicht wiederholt, weil ein erneuter Versand an die
    übrigen Empfänger doppelt wäre.
    *Folge:* `Mail`, `ProcessMail`, `MailFailures`, `CommandRisk`, `CommandContext::withMailFailure()`,
    `ProcessFormat::MAIL`/`DOCUMENT_SEND`, `RuleFormat::MAIL`, `MailPart`, `MailFields`, `FormPart`; Migration 163;
    das Recht im `RolesAndPermissionsSeeder`. Plugin-API 1.20 (`mail` und `document.generate` mit `send` über
    `Saft::command()`). Keine neue Lesestelle, kein neues Modell, keine neue `.env`-Variable. Abweichungen vom Plan:
    keine Warnung des Prüfers ohne Mailserver (der Fehlschlag wird zur Laufzeit gemeldet), bei Regeln keine Zeile in
    `rule_runs`. Offen: Dateien und Auswertungen (P4.2), Arbeiten starten (P4.3, Frage 25), Strukturbefehle (P4.4).

92. **Dateien und Auswertungen in Läufen und Prozessen, Lauf ohne Auswahl** (14.12.2026, B-142 P4.2,
    EdElling/SAFT-XT-planung#269, PROCESSES.md §5.2, §6.3, §7.6, §8.2, §15, Frage 45; Nachtrag zu Nr. 50, 52, 53, 84
    und 91). Entschieden und umgesetzt am 14.12.2026:
    1. **`report.run`** (`App\Commands\Reports\ReportRun`, Wirkung `read`, ohne Probelauf und Rücknahme): eine
       gespeicherte Auswertung der App über ihren stabilen Schlüssel (`uuid`, Scope `Report::keyed()`, ein Wert, der
       keine UUID ist, trifft keine), wahlweise `format` (`xlsx` als Vorgabe, `csv`, `none`) und `limit`. Ausgabe:
       Spalten mit Datenstufe, Zeilen mit Namen statt Schlüsseln, Anzahl, `truncated` und in einem Lauf oder Prozess
       eine Datei wie der Export der Ergebnisseite (`ReportExporter`) im Ordner der Instanz
       (`processes/<uuid>/reports/<Block>.<format>`, `ProcessFiles::REPORT`; heruntergeladen und angehängt unter dem
       Titel der Auswertung). Mit `as: name` wird das Ergebnis die
       Variable `@name` mit `@name.count` und `@name.file` (`ProcessScope::withReport()`); der Pfad bleibt intern und
       übersteht das Warten auf die Bestätigung der Vorschau. Die Instanzseite bietet die Datei zum Herunterladen an,
       mit den Rechten der Sammeldateien (Nr. 63). Karte „Auswertung“ (`Card::report()`).
    2. **Rechte von `report.run`:** Eine Person führt eine Auswertung aus, die sie sieht und ausführen darf, mit ihren
       Zeilenrechten. Mit deklarierter Wirkung (Eintrag `report.run` mit dem Schlüssel unter `report`) nur
       **geteilte** Auswertungen der App, ohne Zeilenrechte (`ReportRunner::runDeclared()`, `ReportQuery` mit
       `rowAccess: false`, wie Nr. 49); die freigebende Person muss sie ausführen dürfen (`ProcessApproval`). Ist die
       Auswertung beim Start weg oder nicht mehr geteilt, scheitert der Schritt (`commands.unknown_report`); der Prüfer
       lehnt eine nicht geteilte ab (`report_not_shared`).
    3. **Datenstufe je Spalte** (Nachtrag zu Nr. 53, 62): neues Schlüsselwort `x-column-levels` im Ausgabeschema;
       der Projektor (`ModelView`) lässt Zellen nach der Stufe ihrer Spalte stehen oder wegfallen. Anzahl und
       Kennzahlen (Summe, Durchschnitt, Kleinst-, Grösstwert) Stufe 1, Kennzahlen bei Personendaten als Feldwert,
       Gruppenwert eines Auswahlfelds oder einer Datumsstufe Stufe 2, alles andere Stufe 3. Personenbezogen ist das
       Ergebnis, wenn eine beteiligte Tabelle es ist (`reads`). Das Protokoll speichert nur Anzahl und Dateinamen.
    4. **`file.attach`** (`App\Commands\Files\FileAttach`, Wirkung `write`, Probelauf `real`, Rücknahme
       `change_set`): an das Dateifeld eines Datensatzes, aus genau einer Quelle: `report: "@name"` (Datei einer
       Auswertung aus dem Ordner der laufenden Instanz) oder `from: {table, record, field, name?}` (Dateien eines
       anderen Datensatzes der App, kopiert; die Kopie eines Belegs ist eine gewöhnliche Datei). Bis `max_files`; mit
       `replace: true` ersetzen die neuen Dateien die vorhandenen, sonst ist ein volles Feld ein Fehler
       (`commands.file_field_full`). Dateiarten und Grösse nach den Optionen des Felds.
    5. **`file.detach`** (`FileDetach`, gleich): alle hochgeladenen Dateien eines Felds oder die mit `name`. Erzeugte
       Belege (B-124) bleiben und werden als `kept` gezählt.
    6. **Rechte von `file.*`** wie `record.update`: Recht auf die Tabelle und Zeilenrechte bzw. Eintrag der
       deklarierten Wirkung je Tabelle; für `from` dazu das Lesen der Quelle. Ziel und Quelle nur in der eigenen App
       (WORKFLOWS.md §9 Leitplanke 11). Geschrieben wird als Änderung des Dateifelds über den `RecordWriter`.
    7. **Gelöste Dateien parken** (Nachtrag zu Nr. 50): Entfernt eine Änderung mit Herkunft `process` oder
       `assistant`, die keine Rücknahme ist, eine Datei aus einem Dateifeld, löscht `RecordFiles::sync()` sie nicht,
       sondern hält sie mit der Kennung in `record_files.detached_run` (Migration 164); das gilt auch für
       `record.update`, das ein Dateifeld leert. Die Rücknahme stellt den Feldwert wieder her und ordnet die geparkte
       Datei wieder zu; Nachfrage und Ergebnis nennen sie („kommen zurück“, `ProcessUndo::files()`). `FilePruner`
       lässt geparkte Dateien stehen, solange es die Instanz gibt. Oberfläche, Import und Sammeländerung löschen wie
       bisher.
    8. **`mail` mit Anhängen** (Nachtrag zu Nr. 91): `attach: ["@name", …]`, nur Dateien von Auswertungen aus dem
       Ordner der laufenden Instanz, gelesen nach dem Commit. Zusammen höchstens `commands.mail_attach_max_mb` (10,
       bewusst ohne `.env`-Variable); darüber scheitert der Schritt vor dem Versand
       (`commands.mail_attachment_too_large`).
    9. **Wo:** in Läufen und Prozessen, auch persönlichen (dort `mail` weiter nur an die Eigentümerin). Nicht in
       Regeln: Es gibt dort keine Instanz für die Datei; der Prüfer der Regeln kennt die Befehle nicht.
    10. **Lauf ohne Auswahl, Schritte „Zuerst“** (Nachtrag zu Nr. 52, 84): Blöcke vor dem ersten `select` laufen
        einmal vor der Auswahl (Auswertung, E-Mail, Mitteilung, Aufgabe, Datei anhängen an einen Datensatz aus einem
        Parameter, Bedingung). Ein Lauf darf ganz ohne `select` sein; dann besteht er nur aus diesen Blöcken, etwa
        „jeden Montag eine Auswertung per E-Mail an die Leitung“. Hat ein Lauf eine Auswahl, braucht er weiter ein
        `foreach` (`foreach_missing`); `select_missing` entfällt.
    11. **Oberfläche** (Nachtrag zu Nr. 84): im Formular „Ablauf“ der Teil „Zuerst“ (`RunDocumentForm::first()`,
        `RunBlockHost` mit `first`), der Schalter „Datensätze auswählen und je Treffer bearbeiten“ in „Auswahl“
        (blendet „Vorschau“ und „Je Treffer“ aus), die Bausteine „Auswertung ausführen“ (`ReportRunPart`,
        `ReportFields`), „Datei anhängen“ (`FileAttachPart`), „Datei entfernen“ (`FileDetachPart`, `FileFields`) und
        „Anhänge“ im Baustein „E-Mail an …“. Variablen von Auswertungen stehen in Formeln und Platzhaltern
        (`{{@name.count}}`) bereit (`RunFormulaContexts::reports()`). Prozesse nutzen das JSON bis P5.
    *Warum:* Eine Auswertung ist die eine Beschreibung einer Liste (MASKS.md §11 Leitplanke 9); als Befehl braucht sie
    keinen zweiten Export und keinen eigenen Versand, der Anhang geht über `mail` und `afterCommit()`. Ohne Zeilenrechte
    liest nur die deklarierte Wirkung, und nur geteilte Auswertungen, die die freigebende Person selbst ausführen darf.
    Dateien zu parken statt zu löschen, hält die Rücknahme vollständig, ohne die übrigen Schreibwege zu ändern.
    *Folge:* `ReportRun`, `FileCommand`, `FileAttach`, `FileDetach`, `RecordFiles::copyTo()`/`storeFrom()`,
    `Report::keyed()`, `ProcessFiles::REPORT`, `ProcessFormat::REPORT_RUN`/`FILE_ATTACH`/`FILE_DETACH`,
    `LoggedValue::writable()` (die Rücknahme schrieb Werte von JSON-Feldern doppelt kodiert zurück, auch aus dem
    Verlauf eines Datensatzes; behoben); Migration 164. Plugin-API 1.21 (`report.run`, `file.attach`, `file.detach`
    über `Saft::command()`). Keine neue Lesestelle, kein neues Modell, kein neues Recht, keine neue `.env`-Variable.
    Abweichungen vom Plan: Die Grenze „Befehle“ gibt es nicht, `report.run` zählt darum gegen keine; Anhänge an
    `mail` nur aus der laufenden Instanz, nicht über `Saft::command()` ausserhalb „Zuerst“ und der Lauf ohne Auswahl sind dazugekommen. Offen: Parameter
    oder ein Zusatzfilter für `report.run` (Frage 45), Werte einer Auswertung im Text einer E-Mail, Nutzungen der
    Auswertung im Table-Designer (P5), das Werkzeug des Assistenten (P6a.2).
93. **Arbeiten starten in Läufen und Prozessen** (14.12.2026, B-142 P4.3, EdElling/SAFT-XT-planung#270,
    PROCESSES.md §5.2, §6.2, §7.2–§7.4, §7.6, §8.2, §15, Frage 25, AI_AGENTS.md V14; Nachtrag zu Nr. 33, 49, 50, 53,
    61, 84, 86, 91 und 92). Entschieden und umgesetzt am 14.12.2026:
    1. **Drei Befehle, ein Muster** (`App\Commands\Work\StartsWork`): `export.start` (`App\Commands\Data\ExportStart`,
       Tabelle, Bedingung `where`, Felder, Format xlsx/csv), `import.start` (`ImportStart`, Zieltabelle und Datei aus
       dem Dateifeld eines Datensatzes der App, `from: {table, record, field, name?}`) und `work.start` (`WorkStart`,
       Kennung der Art und `params`). Die Arbeit entsteht in der Transaktion des Aufrufers (`WorkService::open()`) und
       wird erst nach dem Commit angestossen (`WorkService::kick()` über `WriteContext::afterCommit()`), nie über die
       Transaktion hinweg (Nr. 33). Der Befehl wartet nie selbst; Ausgabe Kennung, Zustand, Anzahl (beim Export die
       erwarteten Zeilen) und Datei. Probelauf `describe`: Der Export zählt, nichts wird angelegt. Kein eigener
       Mechanismus: Export (`ExportWork`), Import (`RecordImportWork`) und „Datenstand ziehen“
       (`SnapshotRefreshWork`) sind die bestehenden Arten.
    2. **Parameter beschreiben** (`App\Work\DescribesParameters`, Plugin-API 1.22): `parameterSchema()` (JSON-Schema
       in der Teilmenge des Befehlskatalogs, `format: date` für ein Datum) und `authorizeStart(User, appId,
       parameters)`. Nur Arten mit diesem Interface sind startbar (`WorkRegistry::startable()`); andere starten nur über
       ihre eigene Oberfläche bzw. `Saft::startWork()` (`commands.work_not_startable`). `x-effect` auf der obersten
       Ebene sagt `read`, `write` oder `external`; ohne Angabe gilt `external`, und `work.start` ist dann heikel
       (`CommandRisk`, Nachtrag zu Nr. 91). `App\Work\OpensItself` (intern) für Arten des Kerns, die ihre Arbeit selbst
       anlegen. `WorkParams` übersetzt das Schema in Parameter-Typen des Formulars und prüft feste Werte.
    3. **Rechte** (Nachtrag zu Nr. 49): Als Person wie von Hand: Export freigegeben in den Stammdaten und
       `DataAccess::canExport()` mit den Zeilenrechten der Person; Import freigegeben, Tabelle nicht angebunden,
       `canImport()` und Lesen der Quelle; Arbeit über `authorizeStart()`. Mit deklarierter Wirkung je Eintrag
       (`export.start`/`import.start` mit der Tabelle, `read` für die Quelle des Imports, `work.start` mit der Kennung
       der Art unter `work`), nur Tabellen der eigenen App; der Export liest dann ohne Zeilenrechte (wie Nr. 92). Die
       freigebende Person braucht die Rechte wie von Hand bzw. besteht `authorizeStart()` mit den Parametern, die in
       der Definition feste Werte sind (`ProcessApproval::missingRights()` mit dem Dokument). Ein in den Stammdaten
       nicht freigegebener Export ist ein Rechtefehler, keine fachliche Regel.
    4. **Warten auf eine Arbeit** (Nachtrag zu Nr. 86): Mit `wait: true` wird die Instanz `waiting` an einem
       Wartepunkt `{wait: 'work', work: id}` mit einem Abonnement `process_waits.work_item_id` (Migration 165). Das
       Ende jeder Arbeit löst `App\Work\WorkFinished` aus (`WorkRunner`); `ProcessWaits::workEnded()` weckt die
       Instanz wie ein Unterprozess (`ProcessService::workEnded()`, getrieben als Arbeit „Prozess“ in der Arbeit). In
       einem Lauf nur direkt unter „Zuerst“ (`work_wait_position`), in einem Prozess überall ausser je Treffer einer
       Menge (`work_wait_foreach`). Abbrechen der Instanz bricht die abgewartete Arbeit ab. `wakeDue()` braucht eine
       Abfrage mehr.
    5. **Ergebnis** (Nachtrag zu Nr. 92): Mit `as: name` die Variable `@name` mit `done`, `status`, `count` und
       `file` (`ProcessScope::withWork()`). Ohne Warten ist `done` falsch und `count` der Stand beim Start. Ein
       abgewarteter Export wird in den Ordner der Instanz kopiert (`processes/<uuid>/works/<Block>[_<Treffer>].<ext>`,
       `ProcessFiles::EXPORT`); `mail` hängt ihn an, `file.attach` legt ihn in ein Dateifeld, die Instanzseite bietet
       ihn zum Herunterladen an. Scheitert die Arbeit, scheitert der Schritt (`processes.work_failed`), ausser mit
       `on_error: continue`.
    6. **Import und Rücknahme** (Nachtrag zu Nr. 50): Ein Import aus einem Lauf oder Prozess schreibt mit Herkunft
       `import`, der Kennung der Instanz und Protokoll (`WriteOptions` mit `run`, Zeilenrechte nur als Person); die
       Prüfregeln laufen immer. Die Rücknahme findet die angelegten Datensätze über die Kennung im Protokoll
       (`UndoLog::imported()`) und legt sie in den Papierkorb. Ein Import zählt gegen die Grenze „Datensätze“ der
       Definition: Die Arbeit erhält den Rest als `max_rows`, eine grössere Datei scheitert vor dem ersten Schreiben
       (`import_too_large`), die Anzahl wird nach dem Ende angerechnet. Exporte und andere Arbeiten nimmt die
       Rücknahme nicht zurück; Nachfrage und Ergebnis nennen sie („bleiben, wie sie sind“).
    7. **Wo:** in Läufen (persönlichen und gemeinsamen) und Prozessen; nicht in Regeln, die im Schreibweg laufen und
       keine Instanz zum Warten haben. Der Assistent bekommt `work.start` mit P6a.2.
    8. **Oberfläche** (Nachtrag zu Nr. 84): Bausteine „Daten exportieren“ (`ExportStartPart`), „Daten importieren“
       (`ImportStartPart`) und „Arbeit starten“ (`WorkStartPart`) mit `WorkFields`, nur direkt im Teil „Zuerst“.
       Parameter einer Arbeit erscheinen je nach Typ: Text und Zahl als Wert, Datum und Ja/Nein als Formel (die
       Formelsprache hat keine Datums- oder Wahrheitswerte als Literal). Die Instanzseite zeigt „Wartet auf Arbeit“ mit
       Link zur Arbeit; die Glocke meldet wie bisher auch „… ist fertig“ (`WorkNotifier`).
    *Warum:* Was länger als ein Request dauert, ist eine Arbeit (Grundsatz); ein Lauf startet sie, statt selbst zu
    exportieren oder zu importieren, und wartet wie auf einen Unterprozess. Die Art beschreibt ihre Parameter und
    entscheidet selbst über den Start, damit Plugins dazukommen, ohne dass der Kern ihre Rechte kennt. Ohne Angabe
    gilt eine Arbeit als „nach aussen“, weil der Kern nicht sehen kann, was sie tut.
    *Folge:* `DescribesParameters` (`@api`), `OpensItself`, `WorkFinished`, `WorkRegistry::startable()`,
    `WorkService::open()`/`kick()`, `WorkParams`, `ProcessFormat::EXPORT_START`/`IMPORT_START`/`WORK_START`,
    `ProcessBudget::remaining()`, `UndoLog::imported()`, `ProcessFiles::EXPORT`, `SnapshotService::open()`; Migration
    165. Zwei neue Lesestellen (`ExportStart` und `ExportWork`, je Person und System). Plugin-API 1.22. Kein neues
    Modell, kein neues Recht, keine neue `.env`-Variable. Ablage: Dateien zum Import und Exporte zum Aufbewahren
    liegen per Konvention in einer Tabelle der App mit Dateifeld (z. B. „Importdateien“); benannte Ablageorte und
    Schnittstellen nach aussen im Gesamtzusammenhang mit REST sind B-282 (EdElling/SAFT-XT-planung#271).
    Abweichungen vom Plan: Die Rücknahme eines Imports geht über das Protokoll statt über eine eigene Liste; die
    Bausteine stehen nur direkt unter „Zuerst“; die Anzahl von `work.start` ist keine Anzahl von Datensätzen (ohne
    `x-count`, Nr. 61). Offen: Arbeiten im Werkzeug des Assistenten (P6a.2), Zeitplan einer Arbeit ohne Lauf,
    benannte Ablageorte (B-282).
94. **Strukturbefehle für Auswertungen und Menüeinträge** (14.12.2026, B-142 P4.4, EdElling/SAFT-XT-planung#272,
    PROCESSES.md §5.2, §6, §15, Frage 13; Nachtrag zu Nr. 49, 50, 51, 71, 84, 91 und 92). Entschieden und umgesetzt am
    14.12.2026:
    1. **Fünf Befehle, Wirkung `structure`:** `report.create` (`App\Commands\Reports\ReportCreate`: als Kopie einer
       Auswertung der App `from` oder mit ganzem Aufbau `definition`, Name, Beschreibung, `shared`), `report.update`
       (Name, Beschreibung, `shared`, Aufbau), `report.delete`, `menu.create` (`App\Commands\Menus\MenuCreate`:
       Bezeichnung als Text oder je Sprache, Ziel Auswertung, Tabelle oder keins für eine Gruppe, Gruppe, Symbol,
       Position; ohne Gruppe die Gruppe „Auswertungen“ der App) und `menu.update` (Bezeichnung, Gruppe, Symbol,
       Position). Probelauf `describe`; Datenstufe 0. Vorlagen und geplante Aufgaben sind zurückgestellt (Entscheid
       F1 a, B-283, EdElling/SAFT-XT-planung#273; Schlüssel dann `schedule.*`, weil `task.create` belegt ist).
    2. **Ein Schreibweg je Objekt** (kein zweiter Weg): `App\Reports\ReportStore` (`check()`, `create()`, `update()`,
       `delete()`, `duplicate()`) nutzen Editor, „Duplizieren“ und die Befehle; der Aufbau wird vor dem Speichern
       aufgelöst, mit einer Person samt ihren Leserechten, mit deklarierter Wirkung nur auf Gültigkeit
       (`ReportRunner::resolveDeclared()`). Menüeinträge schreiben über `MenuForm::normalize()` wie das Formular; die
       Einordnung (`App\Navigation\MenuSort`: Lücke zwischen Nachbarn, sonst Geschwister neu nummerieren, höchstens drei
       Ebenen, keine Zyklen) teilt der Befehl mit dem Schritt „Menüs“ von „App gestalten“. „App gestalten“ legt seine
       Auswertungen weiter als Teil eines Änderungsplans an (Nr. 71).
    3. **Wer darf was** (Nachtrag zu Nr. 49 und 51): Als Person nach Policy bzw. App-Recht (*Auswertungen: anlegen*,
       Rechte an der Auswertung, *Menüs: anlegen* bzw. *bearbeiten*). Ein persönlicher Lauf und der Assistent im Modus
       Daten (`CommandContext::personal()`) kennen nur `report.*`, legen nie geteilte Auswertungen an und ändern bzw.
       löschen nur eigene, nicht geteilte (`commands.personal_structure`); Menüs nie. Mit deklarierter Wirkung nur
       Einträge der Wirkung (`report.create` mit der Grundtabelle, `report.update`/`report.delete` mit der Auswertung,
       `menu.create` ohne Ziel, `menu.update` mit dem Eintrag), nur Objekte der eigenen App; angelegte Auswertungen
       sind dann immer geteilt und gehören der freigebenden Person (`CommandContext::$approver`). Die Freigabe verlangt
       deren Rechte (`ProcessApproval::missingRights()`). Nicht in Regeln.
    4. **Löschen bei Gebrauch** (Entscheid F3 a): `report.delete` lehnt mit `commands.report_in_use` ab, solange ein
       Menüeintrag auf die Auswertung zeigt oder ein anderer aktiver Lauf bzw. Prozess der App sie mit `report.run`
       oder `menu.create` nennt (`App\Reports\ReportUsages`); Karten auf dem Dashboard gehen mit (Cascade).
    5. **Rücknahme** (Frage 13, Entscheid F4 a, Nachtrag zu Nr. 50): neuer Modus `UndoMode::Remove`. Das
       Schrittprotokoll hält zum Angelegten einen Fingerabdruck der Inhaltsfelder (`App\Processes\StructureUndo`,
       ohne Sortierung, die das Einsortieren anderer verschiebt). Die Rücknahme löscht, was unverändert ist, rückwärts
       (der Menüeintrag vor seiner Auswertung); Geändertes und ein Menüeintrag mit Kindern bleiben und werden genannt,
       ebenso was die Instanz geändert oder gelöscht hat. Ändern und Löschen haben `undo: none` und sind heikel
       (`CommandRisk`, Nr. 91): Warnung der Prüfung, Satz in der Zusammenfassung. Kein Papierkorb für
       Verwaltungsobjekte. Nebenbei: Eine Rücknahme ohne Datensätze schliesst sofort ab (`UndoWork::advance()`).
    6. **Variablen:** `report.create` mit `as` gibt `@name.report` (Schlüssel) und `@name.title`, `menu.create`
       `@name.menu`; `menu.create` kann mit `report: '@name'` auf eine eben angelegte Auswertung zeigen. Platzhalter in
       Name, Beschreibung und Bezeichnung; Schlüssel vorhandener Objekte sind fest (`structure_fixed_key`).
    7. **Oberfläche** (Entscheid F2 a, Nachtrag zu Nr. 84): Bausteine unter „Zuerst“: „Auswertung anlegen“ (als
       Kopie), „Auswertung ändern“ (Name, Beschreibung), „Auswertung löschen“, „Menüeintrag anlegen“ und „Menüeintrag
       ändern“ (`ReportCreatePart` … `MenuUpdatePart`, `StructureFields`). Ein ganzer Aufbau und `shared` bleiben beim
       JSON bzw. dem Assistenten und sperren das Formular. Ein persönlicher Lauf bietet keine Menü-Bausteine an.
    *Warum:* Der Befehlskatalog soll die ganze Fachanwendung steuern (PROCESSES.md §1, Ziel 1); Assistent (P6a.2),
    Plugins und später MCP und REST (P7) brauchen Auswertungen und Menüs über denselben geprüften Weg mit Rechten,
    Probelauf und Rücknahme. Ein gemeinsamer Schreibweg verhindert, dass Editor und Befehl auseinanderlaufen. Der
    Fingerabdruck macht „unverändert“ prüfbar, ohne Verwaltungsobjekte zu versionieren.
    *Folge:* `ReportStore`, `ReportUsages`, `MenuSort`, `StructureUndo`, `ReportStructureCommand`,
    `MenuStructureCommand`, `UndoMode::Remove`, `CommandContext::personal()`/`$approver`, `Menu::keyed()`,
    `ProcessFormat::STRUCTURE_COMMANDS`/`PERSONAL_STRUCTURE`. Plugin-API 1.23 (die fünf Befehle über
    `Saft::command()`). Keine Migration, kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable.
    Abweichungen vom Plan: nur Auswertungen und Menüs (F1 a); ohne Haltepunkt als Pflicht, die Prüfung warnt wie bei
    `mail` (Nr. 91). Offen: Vorlagen und geplante Aufgaben (B-283), das Werkzeug des Assistenten (P6a.2), Nutzungen
    im Table-Designer (P5).
95. **Prozesse aus Worten: Warten, Schritte für Menschen und Fristen in Vorschlägen des Assistenten, Akteur nach
    Wartepunkten, „Laufzeit bis“** (14.12.2026, B-051 P6a.2a, EdElling/SAFT-XT-planung#274, PROCESSES.md §6.5, §11,
    §15, Fragen 31 und 34; AI_AGENTS.md §13.3, §13.5; Nachtrag zu Nr. 53, 65, 66, 83, 86, 88, 90 und 91). Entschieden und
    umgesetzt am 14.12.2026:
    1. **Prozesse als Vorschlag:** Der Assistent im Modus Daten schlägt neben Läufen auch Prozesse vor (`propose_process`
       mit Art `process`; neues Werkzeug `draft_process` mit Name, Beschreibung und Parametern aus gewählten
       Datensätzen, `draft_step` mit den Zweigen `then`, `else`, `steps`, `on_max`, `on_timeout`). Erlaubt sind
       `wait` (Zeit, Datensatz mit Frist), `human` und `task.create` nur an die Person selbst, Befehle auf Datensätze,
       `notify` an die Person, `call`, `repeat`, `fail`, `end`. Der Prüfer prüft im Modus `proposal` wie ein Prozess:
       nur von Hand (`proposal_trigger`), ohne Zeitplan und deklarierte Wirkung, Empfänger nur die Person
       (`proposal_to`). Der Probelauf (`ProcessTrial`) führt das erste Stück bis zum ersten Wartepunkt aus und rollt
       zurück (`waiting` im Ergebnis); die Treffer werden nicht eingefroren. Die Instanz ist flüchtig (Definition auf
       der Instanz, `isAdHoc()`), wie bei Läufen des Assistenten (Nr. 65).
    2. **Haltepunkte Pflicht** (Frage 31 teils, Nachtrag zu Nr. 91): Ein heikler Schritt (`CommandRisk::sensitive()`
       oder `record.delete`/`update_where`) nach einem Wartepunkt braucht in einem Vorschlag vorher einen Schritt
       `human` mit `approve` an die Person (`proposal_hold_point`, Fehler statt Warnung). Was vor dem ersten
       Wartepunkt läuft, deckt die Freigabe mit ihren Häkchen.
    3. **Akteur nach Wartepunkten** (Frage 34, Entscheid F1): Eine flüchtige Instanz handelt nach jedem Wartepunkt
       weiter als ihre Person, mit deren Rechten und Zeilenrechten zur Zeit des Stücks, wer sie auch weckt
       (`ProcessService::reopen()`). Vor jedem Stück prüft `App\Processes\AdHocActor::problem()`: Konto aktiv, Recht
       *KI-Assistent: Daten bearbeiten* in der App (`ProcessPermissions::canActAdHoc()`), „Laufzeit bis“ nicht erreicht.
    4. **Festhalten statt Scheitern** (Entscheid F2, Nachtrag zu Nr. 83 und 86): Fehlt etwas, hält SAFT die Instanz über
       `approval_hold` fest (Gründe `run_until`, `actor_inactive`, `actor_rights`): Eine wartende bleibt an ihrem
       Wartepunkt, eine laufende geht auf „angehalten“. Die Person und die Verwaltung der App erfahren es in der Glocke
       (`Bell`, Pfad-Link); die Aufgabenart „Prozesse fortsetzen“ hält Instanzen mit abgelaufener Laufzeit fest
       (`AdHocActor::holdExpired()`), ohne Cron die Instanzseite beim Öffnen. Anzeige „Angehalten: Laufzeit oder
       Recht“ (`ProcessInstance::HELD_ADHOC`). Abbrechen geht immer.
    5. **Pflichtgrenze „Laufzeit bis“** (§11, Entscheid F2): Spalte `process_instances.run_until` (Migration 166).
       Die Freigabe eines Prozesses verlangt sie, Vorgabe und Höchstwert 30 Tage ab heute
       (`AdHocActor::MAX_DAYS`, `processes.run_until_invalid`). Nur die Person verlängert bzw. führt fort
       (`ProcessService::extend()`), wieder höchstens 30 Tage ab heute und nur mit gültigem Recht; eine festgehaltene
       Instanz läuft dann weiter bzw. wird geweckt, wenn ihr Wartepunkt fällig ist.
    6. **Grenzen** (Entscheide F3, F4, F5): Schritte für Menschen und Aufgaben gehen nur an die Person. `call` nur auf
       Prozesse für alle, die die Person starten darf (`ProcessService::assertCallable()` bei Vorschlag und Freigabe,
       `ProcessCalls` ohne deklarierte Wirkung zur Laufzeit, `processes.call_start`). Kein „Für mich speichern“ für
       Prozesse; persönliche Prozesse sind ein eigenes späteres Thema.
    7. **Mitteilungen ohne KI** (Frage 31, Entscheid F6): Halt, Fehler und Ende melden Glocke und Instanzseite mit
       festen Texten; der Assistent fasst nur auf Nachfrage zusammen (`process_status`).
    8. **`task.create` bleibt in SAFT** (Nachtrag zu Nr. 88 und 91, aus der Live-Probe): Wie `notify` ist
       `task.create` nicht heikel (`CommandRisk::INSIDE`): kein Häkchen, kein Haltepunkt, kein Satz „Geht nach
       aussen“. Häkchen anderer heikler Befehle nennen die Bezeichnung des Befehls
       (`processes.ui.proposal.risky_step_command`).
    9. **Nutzungen** (Nachtrag zu Nr. 90): Ein Feld oder eine Tabelle, die eine offene, freigegebene flüchtige
       Instanz braucht, lässt sich nicht löschen (`ProcessVersionUsages::usingAdHoc()`, seit Nr. 98 `ProcessUsages`,
       `tables.errors.used_by_adhoc_instance`).
    10. **Oberfläche** (Nachtrag zu Nr. 65 und 66): Instanzseite mit Probelauf bis zum Wartepunkt, Feld „Laufzeit
        bis“ in der Freigabe, Zeile „Läuft längstens bis …“, Knopf „Laufzeit verlängern“ bzw. „Fortführen“ (nur die
        Person). Die Liste der Instanzen des Assistenten heisst „Vom Assistenten“, hat Spalte und Filter „Art“ und
        erscheint als Reiter über „Läufe“ und „Prozesse“ (`RunListTabs`, `?from=runs|processes`). Die Karte im Chat
        zeigt den Halt und „Prozess öffnen“.
    11. **Zwei Knöpfe in der Kopfzeile** (Nachtrag zu Nr. 53, aus der Abnahme): „?“ öffnet nur die Hilfe, ein eigener
        Knopf mit Stern „Assistent · Daten“ (jeweils mit Recht); das gemeinsame Fenster mit zwei Reitern entfällt,
        ebenso der Reiter „KI-Assistent“ auf der Seite „Dokumentation“ (dieselbe Hilfe, frühere Unterhaltungen über
        „Unterhaltungen“ im Fenster; ein Verweis springt über `hashchange` in den Abschnitt).
    *Warum:* Viele Wünsche im Gespräch handeln von später („erinnere mich“, „wenn bezahlt“, „frag mich vorher“).
    Ein flüchtiger Prozess deckt sie, ohne dass die Person einen Prozess für alle beantragen muss. Weil er nach der
    Freigabe tagelang allein weiterläuft, braucht er eine feste Person, eine Frist und eine Rückfrage vor heiklen
    Schritten; Festhalten statt Scheitern lässt die Person entscheiden, statt Arbeit zu verlieren.
    *Folge:* `AdHocActor`, `DraftProcessTool`, `ProcessService::extend()`/`assertCallable()`,
    `ProcessPermissions::canActAdHoc()`, `ProcessInstance::HELD_ADHOC`, `ProcessValidator::proposalKeys()`/
    `heldCommand()`, Migration 166. Kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable, Plugin-API
    unverändert. Abweichungen vom Plan: P6a.2 ist in zwei Etappen geteilt; die Befehle aus P4 in Vorschlägen (E-Mail,
    Auswertungen, Dateien, Arbeiten) folgen mit P6a.2b. Offen: persönliche Prozesse, Fragen 35 und 37 unverändert
    (Nr. 65).
    *Nachtrag (31.12.2026, B-275/E1, EdElling/SAFT-XT-planung#260):* Der Akteur nach einem Wartepunkt, „Laufzeit bis“ und das Festhalten gelten für jede einmalige Instanz; das geprüfte Recht folgt der Herkunft (`actor_own_rights`). Der Reiter heisst „Einmalig“, der Zustand „Wartet auf Freigabe“. Siehe Nr. 117.

96. **Prozesse aus Worten: Befehle aus P4 im Vorschlag, E-Mails mit Grenze, Rechte je Schritt** (14.12.2026, B-051
    P6a.2b, EdElling/SAFT-XT-planung#275, PROCESSES.md §11, §15, Frage 16; AI_AGENTS.md §13.3; Nachtrag zu Nr. 91, 92,
    93, 94 und 95). Entschieden und umgesetzt am 14.12.2026:
    1. **Befehle aus P4 im Vorschlag:** Der Assistent im Modus Daten schlägt Läufe und Prozesse mit `mail`,
       `document.generate` mit `send`, `report.run`, `file.attach`, `file.detach`, `export.start`, `import.start`,
       `work.start` (auch mit Warten) und eigenen, nicht geteilten Auswertungen (`report.create`, `report.update`,
       `report.delete`) vor; `menu.*` bleibt abgelehnt (Nr. 94). Die Ablehnung `processes.proposal_mail` entfällt.
    2. **Empfänger** (Entscheid F1): Eine E-Mail eines Vorschlags geht an die Person (`to: {starter: true}`), an
       Personen aus einem Feld (`user` als Feldpfad, auch `param(x).feld` oder `@name.feld`) oder an Adressen aus einem
       Feld (`address` nur aus Platzhaltern `{{…}}`). Abgelehnt sind Rollen (`proposal_mail_role`), geschriebene
       Adressen und Personen (`proposal_mail_field`) und `reply_to` (`proposal_mail_reply_to`); Anhänge gehen nur an
       die Person (`proposal_mail_attach`). So schreibt das Modell keine Adresse, die es aus Daten der Stufe 2 erraten
       hätte.
    3. **Grenze `max_mails` mit Vorgabe 0** (Frage 16, Entscheid F2): Versendet ein Vorschlag (`ProcessFormat::sends()`),
       trägt er `max_mails: 0`. Die Freigabe verlangt mindestens 1 (`processes.mails_zero`, Feldfehler im Feld
       „Höchstens so viele E-Mails versenden“); die Person setzt die Zahl bewusst. Die Grenze zählt Empfänger, wie in
       Läufen für alle (Nr. 91). Erreicht, hält die Instanz an (`ProcessInstance::stoppedByLimit()`).
    4. **Rechte bei der Freigabe** (Entscheid F3): Die Freigabe prüft die Rechte der Person für Versand, Belegversand,
       Export, Import und Arbeit wie bei einer deklarierten Wirkung (`ProcessApproval::missingRights()`, nur diese
       Einträge, `processes.errors.proposal_rights`), dazu `authorizeStart()` der Arbeit.
    5. **Arbeiten nur lesend** (Entscheid F4): `work.start` im Vorschlag nur für Arten mit `x-effect: read`
       (`proposal_work_effect`); `import.start` bleibt erlaubt, weil er mit Rücknahme in den Papierkorb schreibt
       (Nr. 93) und `max_records` gilt.
    6. **Recht je Schritt nach einem Wartepunkt** (Nachtrag zu Nr. 95): Fehlt der Person nach einem Wartepunkt ein Recht
       für einen Schritt (etwa *E-Mails: versenden*), scheitert die Instanz nicht, sondern hält über `approval_hold`
       mit dem Grund `actor_step_rights` an (`AdHocActor::STEP_RIGHTS`, `AdHocActor::waited()`); das Stück wird
       zurückgerollt, die Meldung nennt den Schritt (`processes.messages.adhoc_step`), ohne Protokollzeile, damit der
       nächste Versuch nach „Fortführen“ dieselbe Zeile schreibt. Vor dem ersten Wartepunkt deckt die Freigabe die
       Rechte.
    7. **Probelauf ohne Wirkung nach aussen** (Entscheid F5): Der Probelauf versendet nichts, startet keine Arbeit und
       behält keine Datei: Dateien der Instanz löscht er danach, Dateien aus `file.attach` merkt sich `TrialFiles` und
       löscht sie nach dem Zurückrollen. Er zählt die E-Mails (Empfänger, je Beleg 1) und nennt die Dateien, die
       entstünden (`trial.mails`, `trial.files` mit Art, Name und Zeilen). Das Modell sieht die Zahl der E-Mails auf
       Stufe 1 ohne Schwelle (eine Anzahl von Empfängern, kein Personenbezug) und die Dateien mit Zeilenzahl nach
       der Schwelle.
    8. **Werkzeug `app_objects`** (Entscheid F6): Stufe 0, Modus Daten: Auswertungen, die die Person ausführen darf
       (Schlüssel, Name, Tabelle, eigene), aktive Dokumentvorlagen (mit „kann versenden“), startbare Arbeiten mit
       Wirkung und Parametern, Tabellen mit Export oder Import. Beschriftung „Objekte der App gelesen“.
    9. **Nutzungen** (Nachtrag zu Nr. 94): Eine offene, freigegebene flüchtige Instanz hält die Auswertungen, die sie
       nennt (`ReportUsages::of()` mit `exceptRun`); `report.delete` derselben Instanz ist davon ausgenommen.
    10. **Oberfläche** (Entscheid F7, Nachtrag zu Nr. 65): Die Instanzseite eines Vorschlags zeigt im Probelauf die
        Zahl der E-Mails („Versandt wurde nichts.“) und die Dateien („der Probelauf behält sie nicht“); heikle Schritte
        haben einen eigenen Satz mit Betreff und Empfängern bzw. Vorlage oder Auswertung (`risky_mail`,
        `risky_document_send`, `risky_report_update`, `risky_report_delete`); die Freigabe hat das Feld „Höchstens so
        viele E-Mails versenden“ mit Vorgabe 0 und Hilfe.
    *Warum:* „Schick mir die Auswertung“ und „mahne in 14 Tagen“ sind die häufigsten Wünsche, die über das Ändern von
    Datensätzen hinausgehen. Ein Versand lässt sich nicht zurücknehmen; darum bestimmt die Person die Zahl, die
    Empfänger stammen aus Feldern statt aus dem Modell, und der Probelauf zeigt, was entstünde, ohne dass etwas
    hinausgeht.
    *Folge:* `AppObjectsTool`, `TrialFiles`, `ProcessFormat::sends()`/`sendingDocuments()`,
    `ProcessService::assertProposalRights()`, `AdHocActor::STEP_RIGHTS`/`waited()`, `ProcessBudget::exhausted()` nur
    bei einer Grenze über 0. Keine Migration, kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable,
    Plugin-API unverändert. Abweichungen vom Plan: Der Grund heisst `actor_step_rights` statt `actor_rights`, weil
    das Recht des Schritts und nicht das Recht des Assistenten fehlt; der Schritt steht in der Meldung statt im
    Protokoll. P6a.2 ist abgeschlossen.
    *Nachtrag (31.12.2026, B-275/E1, EdElling/SAFT-XT-planung#260):* Grenze und Rechte je Schritt gelten auch für „Einmal ausführen“ ohne KI. Siehe Nr. 117.

97. **Regeln, Läufe und Prozesse im App-Paket** (15.12.2026, B-142 P5.1, EdElling/SAFT-XT-planung#276,
    PROCESSES.md §7.5, §15; APPS.md; WORKFLOWS.md §9 Leitplanken 8, 9, 11; CONFIG_PERSPECTIVE.md §8 Leitplanke 4;
    MASKS.md §11 Leitplanke 7). Entschieden und umgesetzt am 15.12.2026:
    1. **Teil `automations`** in `saft-app/1`, wählbar wie Auswertungen: je Definition `key` (UUID der Definition),
       `name` (fachlicher Schlüssel), `kind`, `label` und `description` je Sprache, `sort_order`, `log_verbose` und
       `document` (`saft-process/1` ohne `key`). Nur Definitionen der App ohne Eigentümerin und nicht vom Assistenten.
       `saft_min` 0.18.0, sobald der Teil Definitionen enthält. Der Validator lehnt eine unbekannte Art und ein
       Dokument in anderem Format ab; den Inhalt prüft der `ProcessValidator` gegen die angelegte App.
    2. **Nur die freigegebene Version** (Nutzerentscheid): Ins Paket geht die Version, mit der gestartet wird; eine
       Definition ohne Freigabe bleibt draussen, der Export-Dialog nennt sie. Ein neuerer Entwurf ändert den Export nicht.
    3. **Verweise wie im übrigen Paket:** Tabellen und Felder per Name, Auswertungen und Menüs per Schlüssel, Rollen
       (`to.role`) und Vorlagen per Name, `call` und `process.start` per fachlichem Schlüssel. Bekommt eine Rolle beim
       Installieren einen anderen Namen, folgt `to.role` ihm – auch im gespeicherten Ausgangsstand und im Paket beim
       Planen, damit das Aktualisieren keine eigene Änderung sieht.
    4. **Installieren inaktiv und ohne Freigabe** (Nr. 49): Version 1 mit dem Dokument des Pakets, angelegt nach
       Auswertungen und Menüs und vor den Rollen, damit die Startrechte `processes.run.<name>` bestehen, wenn die Rollen
       sie bekommen. Prüffehler sind Hinweise (Aufrufe von Prozessen desselben Pakets ohne Freigabe zählen nicht).
    5. **Fachlicher Schlüssel installationsweit eindeutig** (Nutzerentscheid): Gibt es ihn in einer anderen App, ist das
       ein Hinderungsgrund, beim Installieren wie beim Aktualisieren. Eine Kopie stellt das Präfix voran
       (`<präfix>_<name>`) und schreibt Tabellen, Aufrufe, Schlüssel von Auswertungen und Menüs, Startrechte der Rollen
       und den Parameter geplanter Aufgaben „Prozess starten“ um.
    6. **Aktualisieren** (Objektart `automation`, Nutzerentscheide): verglichen werden `label`, `description`,
       `sort_order`, `log_verbose` und `document`; der aktuelle Stand ist die **neueste** Version, damit ein übernommener,
       noch nicht freigegebener Entwurf nicht als eigene Änderung gilt. Ein geändertes Dokument wird über
       `ProcessDefinition::revise()` ein Entwurf, die freigegebene Version läuft weiter. Fehlt eine Definition im
       Paket, wird sie deaktiviert (vorgewählt); Löschen ist ein zerstörender Schritt, gesperrt bei offenen Instanzen.
       Eine Definition mit demselben fachlichen Schlüssel in der App wird übernommen (B-217).
    7. **„App gestalten“ ohne Automatisierungen:** Der Assistent · Gestalten baut seinen Stand mit
       `AppDefinition::designParts()`, damit ein Entwurf in SAFT nicht als Abweichung im Plan erscheint.
       *Nachtrag* (17.12.2026, Nr. 111): Gilt für alle Schritte ausser *Automatisierung*; dieser baut den Stand mit den
       Automatisierungen in ihrer neuesten Version.
    8. **Musikschule 1.13:** Läufe, Prozesse und Regel der Demo kommen mit der App-Definition samt Startrechten der Rolle
       „Musikschule“; der Seeder gibt sie nur noch frei (Aufgerufenes zuerst). Ältere Installationen übernehmen die
       vom Seeder angelegten Definitionen beim Aktualisieren über den fachlichen Schlüssel.
    *Warum:* Automatisierung ist Teil einer Fachanwendung; ohne sie trägt ein Paket nur die halbe App, und jede
    Installation müsste Läufe und Prozesse von Hand nachbauen. Die freigegebene Version ist die geprüfte; installiert
    wird trotzdem ohne Freigabe, weil Rechte, Personen und Daten der Zielinstallation andere sind.
    *Folge:* `DefinitionAutomations`, `AppDefinition::SAFT_MIN_AUTOMATIONS`/`designParts()`, Objektart `automation` in
    `ChangePlanner`, `ChangeExecutor`, `ChangeStep::EXECUTABLE`. Keine Migration, kein neues Recht, keine neue
    Lesestelle, keine neue `.env`-Variable, Plugin-API unverändert. Abweichungen vom Plan: Verglichen wird mit der
    neuesten statt der freigegebenen Version (Punkt 6); die Rollennamen stehen auch im Ausgangsstand mit den Namen
    dieser Installation (Punkt 3). Offen: Blockeditor (P5.3); Nutzungen im Table-Designer siehe Nr. 98.
98. **Nutzungen von Regeln, Läufen und Prozessen im Table-Designer** (15.12.2026, B-142 P5.2,
    EdElling/SAFT-XT-planung#277, PROCESSES.md §7.5, §15; CONFIG_PERSPECTIVE.md §8 Leitplanken 3 und 4; WORKFLOWS.md §9
    Leitplanken 1, 6, 8, 10, 11; MASKS.md §11 Leitplanken 1, 7; ergänzt Nr. 90). Entschieden (Go 15.12.2026, alle
    Fragen wie empfohlen) und umgesetzt am 15.12.2026:
    1. **Der Prüfer meldet die Verweise** (CONFIG_PERSPECTIVE Leitplanke 3), nichts wird im Text gesucht. Während
       `ProcessReferences::collect()` melden `ProcessExpressions` und `RuleExpressions` jede Formel und jeden Text mit
       Platzhaltern samt Grundtabelle und `ProcessScope`; `FormulaReferences` liest den ungebundenen Baum (eigene Felder,
       Pfade über Verknüpfungen, Kind-Tabellen in Summen und `exists()`, `@name.feld`, `param(x).feld…`,
       `me('t').feld`). Feldnamen ausserhalb von Formeln meldet der Prüfer an seinem Pfad (`trigger.fields[0]`,
       `steps[2].values`). Tabellen kommen dazu aus Auslöser und abgeleiteter Wirkung.
    2. **Was zählt:** je Definition der App die aktuelle Version, eine neuere Entwurfsversion und ältere Versionen mit
       offenen Instanzen, dazu offene, freigegebene flüchtige Instanzen. Persönliche Definitionen zählen; Definitionen
       anderer Apps nicht (sie nennen nur Tabellen ihrer App, Schnittstellenfelder sperrt B-107). Geprüft wird mit
       der Tabelle und allen Feldern als aktiv, so erscheinen auch Nutzungen deaktivierter Felder.
    3. **Reiter „Verwendet in“:** ein Bereich „Regel, Lauf, Prozess“ (nicht nach Art gegliedert, WORKFLOWS Leitplanke
       8) mit Art, Versionen, „persönlich“ bzw. „inaktiv“ und den Bezeichnungen der genutzten Felder in der Reihenfolge
       der Tabelle; Link auf Regel, Lauf, Prozess bzw. Instanz nur mit dem Recht, sie zu sehen.
    4. **Umbenennen in place:** Ein umbenanntes Feld schreibt SAFT in alle unter Punkt 2 genannten Dokumente, ohne neue
       Version (Nachtrag zu PROCESSES §7.5: Umbenennen ist keine inhaltliche Änderung; eine Instanz läuft mit ihrer
       Version zu Ende und braucht den neuen Namen). Die Freigabe bleibt, weil die Wirkung (Befehl und Tabelle) gleich
       bleibt und Tabellennamen fest sind; das Activity-Log der Version hält die Änderung fest. Werte unter
       Strukturschlüsseln (`id`, `as`, `name` …) bleiben, gleichnamige Felder anderer Tabellen und Parameter auch.
       Formeln werden über den Baum neu gedruckt. Wäre ein gültiges Dokument danach ungültig, bleibt es unverändert und
       Nr. 83 greift.
    5. **Löschen:** gesperrt durch die aktuelle Version einer Definition für alle, die aktiv ist oder nur durch SAFT
       inaktiv wurde (`approvalInvalid()`), durch Versionen mit offenen Instanzen und durch flüchtige Instanzen (Nr. 90).
       Entwürfe, bewusst deaktivierte und persönliche Definitionen warnen nur (Dialog „Feld endgültig löschen“), damit
       eine private Definition das Löschen nicht dauerhaft blockiert.
    6. **Bei Bedarf erhoben, nichts gespeichert:** Ein gespeicherter Verweis veraltete bei jeder Schemaänderung.
    *Warum:* Wer ein Feld umbenennt oder löscht, soll vorher sehen und danach nicht entdecken, dass Abläufe daran
    hängen; bisher machte ein Umbenennen jede Definition ungültig (Nr. 83) und hielt wartende Instanzen fest.
    *Folge:* `App\Processes\References\ProcessReferences`, `FormulaReferences`, `ReferenceSet`, `ProcessReference`;
    `ProcessUsages` und `ProcessUsage` (ersetzen `ProcessVersionUsages`); `ProcessScope::paramTable()`;
    `TableUsage::AUTOMATION`; Fehler `tables.errors.used_by_definition`/`table_used_by_definition`. Neue Blöcke und
    Befehle melden ihre Feldnamen (Entwicklerhandbuch). Keine Migration, kein neues Recht, keine neue Lesestelle, keine
    neue `.env`-Variable, Plugin-API unverändert. Abweichung vom Plan: Die Rücknahme nach einem Umbenennen übergeht das
    Feld stillschweigend; das betrifft das Rücknahme-Protokoll allgemein und ist B-284 (EdElling/SAFT-XT-planung#278).
    Gemessen mit den Demodaten: rund 0,4 s je Aufruf des Reiters (Zahl und Liste je einmal).
    *Nachtrag (15.12.2026, B-284, EdElling/SAFT-XT-planung#278):* Das Änderungsprotokoll wird beim Umbenennen
    bewusst nicht nachgeführt (Audit). Die Rücknahme liest die Umbenennung aus dem Protokoll der Felder (Nr. 102).

99. **Blockeditor für Prozesse und Sperre je Schritt** (15.12.2026, B-142 P5.3a,
    EdElling/SAFT-XT-planung#279, PROCESSES.md §12, §15; WORKFLOWS.md §9 Leitplanken 1, 3, 6, 8; CONFIG_PERSPECTIVE.md §8
    Leitplanken 3 und 5; MASKS.md §11 Leitplanke 4; erweitert Nr. 84). Entschieden (Go am 15.12.2026, alle Fragen
    wie empfohlen, `document.generate` schon jetzt mit Baustein) und umgesetzt am 15.12.2026; P5.3 ist geteilt in P5.3a
    (Blockeditor) und P5.3b (Lücken der Zusammenfassung in Sätzen):
    1. **Formular „Ablauf“ eines Prozesses** als Ansicht des JSON (`ProcessDocumentForm`, `ProcessStepsForm`,
       `SyncsProcessDocument`): Parameter, Auslöser und eine freie Liste von Schritten in jeder Reihenfolge und
       Verschachtelung, mit Bausteinen für alle Blöcke von P3 (`wait`, `human`, `if`, `repeat`, `call`, `select`,
       `foreach`, `fail`, `end`) und die Befehle. Gespeichert wird nur das JSON (Nr. 84).
    2. **Sperre je Schritt statt fürs ganze Formular:** Ein Block, den kein Baustein vollständig darstellt, wird ein
       gesperrter Schritt (`RawPart`, Art `raw`): im Wortlaut gehalten, verschiebbar und löschbar. Das gilt auch für
       Läufe und Regeln. Null liefert die Abbildung nur noch, wenn die Gestalt nicht passt: kein Prozess, ein Lauf ohne
       die feste Form (die der Prüfer verlangt), keine Regel. In Prozessen sperren unbekannte Parameter oder ein
       unbekannter Auslöser nur ihren Teil. Unbekannte Schlüssel der Wurzel reicht das Formular durch.
    3. **Tiefe:** Das Register gibt sich selbst in die Zweige (`inner()`, `writer()`), bis fünf Ebenen
       (`BlockParts::MAX_DEPTH`); Tieferes ist ein gesperrter Schritt. Damit gibt es `if` in `if` auch in Läufen.
       Das Schema eines Schritts entsteht als Closure nur für vorhandene Schritte.
    4. **Stellen vom Prüfer, kein Nachbau des Geltungsbereichs** (CONFIG §8 Nr. 5, WORKFLOWS §9 Nr. 6): Der
       `ProcessValidator` hält je Pfad eines Blocks fest, welcher Datensatz dort gilt und was sichtbar ist
       (`ProcessValidation::$places`). `ProcessBlockHost` bildet den Zustandspfad eines Felds auf den Pfad im Dokument
       ab und nimmt Formelkontext, Datensatz-Ziele, Mengen und Variablen von dort. Ein Schritt, den der Prüfer nicht
       erreicht hat, nimmt die Stelle davor.
    5. **Art-Auswahl je Stelle** (`StepPlace`, `ProcessDocumentForm::types()`): angeboten wird, was der Prüfer dort
       erlaubt (je Treffer nur Befehle, Bedingung und Unterprozess; in einer Wiederholung keine Auswahl und keine
       Schleife). Auswahl und „Je Treffer“ sind in Prozessen zwei Schritte.
    6. **Auslöser als Baustein mit Arten** (`TriggerForm`, `TriggerFields`; WORKFLOWS §9 Nr. 1): heute `manual` und
       `record`; eine weitere Art ist ein weiterer Fall an diesen zwei Orten.
    7. **Parameter-Zeilen einmal** (`ParamRows`, `ParamFields`; WORKFLOWS §9 Nr. 3, MASKS §11 Nr. 4): dieselben Zeilen
       für `params` und für die Angaben einer Aufgabe (`human.fields`).
    8. **Baustein `document.generate`** (`DocumentPart`, `DocumentFields`) für Läufe und Prozesse; `record.update_where`,
       `record.restore` und `record.create_each` bleiben gesperrte Schritte (B-285, EdElling/SAFT-XT-planung#280).
    9. **Verweise meldet der Prüfer** (Nr. 98): Ein im Formular gebauter Prozess erscheint ohne Zutun in „Verwendet
       in“, weil das Formular nur das JSON schreibt; ein Test belegt es.
    *Warum:* Prozesse liessen sich nur als JSON schreiben, und ein einziger unbekannter Befehl sperrte das ganze Formular
    eines Laufs (so beim Rechnungslauf der Musikschule).
    *Folge:* `App\Processes\Forms\{ProcessDocumentForm, RawPart, WaitPart, HumanPart, RepeatPart, CallPart, FailPart,
    EndPart, DocumentPart, Deadline, ParamRows, TriggerForm}`; `App\Filament\Support\ProcessBlocks\{FlowHost, FlowFields,
    DeadlineFields, DocumentFields, TriggerFields, StepPlace}`; `ProcessBlockHost`, `ProcessFormulaContexts`,
    `ProcessStepsForm`; `ProcessScope::describe()`; Host-Methoden mit `?Component $at`. Texte
    `processes.ui.flow_form.*` mit Rückfall auf `run_form`. Kein Assistent auf der Prozess-Seite (P6b.2; seit Nr. 100 gibt es ihn). Ein Text ohne
    Sprache wird beim Schreiben aus dem Formular zum Text der Vorgabesprache (wie seit Nr. 84). Nebenbei: Der Prüfer
    meldet eine deaktivierte Tabelle der App als `processes.inactive_table` statt als fremd. Keine Migration, kein
    neues Recht, keine neue Lesestelle, keine neue `.env`-Variable, Plugin-API unverändert.

    *Nachtrag (15.12.2026, B-142 P5.3b, EdElling/SAFT-XT-planung#281, PROCESSES.md §12, §15; WORKFLOWS.md §9
    Leitplanken 1, 6, 8, 10; CONFIG_PERSPECTIVE.md §8 Leitplanke 5):* Die Zusammenfassung in Sätzen hat keine Lücken
    mehr. Eine Stelle für den Klartext, `SummaryText`, geteilt von `ProcessSummary` und `RuleSummary`: Tabellen,
    Felder, Parameter (auch `param(x).feld`), Auswahlwerte und feste Werte mit Bezeichnung, anderes als Formel im
    Wortlaut. Der Auslöser ist eine Methode mit Arten (Datensatz beim Speichern, Datensatz aus einer Regel, von Hand);
    der Zeitplan steht nicht im Dokument und darum nicht in der Zusammenfassung. Bedingungen von `if` und `repeat`
    stehen wie die der Auswahl als „Genaue Bedingung“ unter dem Satz; im Protokoll einer Instanz (`stepTexts()`) im
    Satz selbst, im Andockfenster der Assistenten und im Dialog eines Knopfs hinter dem Satz
    (`SummaryText::inline()`). Neu genannt: Titel einer Mitteilung, Angaben einer Aufgabe, Frist von `task.create`,
    Datensatz und Parameter eines Unterprozesses und von `process.start`, der Datensatz bei `record`, eine abweichende
    Fehlerbehandlung, `schedule.preview: skip`, Felder eines Exports, was `report.update` und `menu.update` ändern. In
    Läufen und Prozessen beginnt jede Zeile gross; Regeln bleiben ein Satz „Wenn … dann …“, jetzt mit Werten im
    Klartext. „Wird von Hand gestartet.“ entfällt im Startdialog und beim Vorschlag des Assistenten (`lines(...,
    manualStart: false)`). Der Rückfall nimmt die Bezeichnung des Befehls aus dem Register. Keine Migration, kein
    neues Recht, Plugin-API unverändert.
100. **Der Assistent für Prozesse arbeitet im Formular des Prozesses wie die für Läufe und Regeln; die drei teilen
    einen Unterbau, und die Listen haben „Mit Assistent erstellen“** (15.12.2026, B-051 P6b.2a,
    EdElling/SAFT-XT-planung#282, PROCESSES.md §12, §15; WORKFLOWS.md §9 Leitplanken 1, 6, 8, 10;
    CONFIG_PERSPECTIVE.md §8 Leitplanken 3 und 5; Nachtrag zu Nr. 69, 81 und 99). Entschieden (Go am 15.12.2026, alle
    Fragen wie empfohlen) und umgesetzt am 15.12.2026; P6b.2 ist geteilt in P6b.2a (dies) und P6b.2b (Anträge im
    Gespräch prüfen, Erklären bei Läufen):
    1. **Knopf und Recht:** Auf „Prozess erstellen“ und „Prozess bearbeiten“ steht der Knopf **Assistent** mit dem
       Fenster aus Nr. 67. Er braucht `processes.assistant` (**KI-Assistent: Automatisierung**), das Recht der Seite
       und den Hauptschalter; kein neues Recht, Modell und Verbrauch unter `AiPurpose::Processes`.
    2. **Ein Unterbau für drei Assistenten:** Fragen, Warten auf „Übernehmen“ und Übernehmen stehen einmal in
       `LoopFormAssistant` (`ask()`, `pending()`, `apply()`); ein Assistent liefert nur noch, wo sein Entwurf liegt und
       wie er als Dokument aussieht (`draft()`, `store()`, `meta()`, `document()`, `lines()`). Ebenso die Seite:
       `AssistsWithAgentLoop` hat `askLoop()`, `fillApplied()` und den Schnappschuss fürs Rückgängig; die Seite nennt,
       was nach dem Füllen folgt (`loopDocumentChanged()`). Das Profil wählt `AssistantTurnWork` über
       `LoopFormAssistant::PROFILES` (`processes`, `rules`, `flows`). Die Assistenten für Läufe und Regeln verhalten
       sich unverändert.
    3. **Runde und Werkzeuge:** Profil `FlowFormProfile` (Kontext `{assistant: flows, subject}`, Datenstufe 0).
       Werkzeuge: `draft_trigger` (neu; Arten aus `TriggerForm`, WORKFLOWS §9 Nr. 1), `draft_params`, `draft_step`
       (alle Blöcke von P3 und die Befehle aus `ProcessFormat::PROCESS_COMMANDS`, Nr. 8), `draft_check`, `app_objects`
       (Auswertungen, Vorlagen, Arbeiten der App; damit die Befehle aus P4), dazu `schema`, `validate`, `ask_user`.
       Kein `draft_select`: Die Auswahl ist in Prozessen ein Schritt. Jedes Werkzeug gibt das Ergebnis des
       `ProcessValidator` zurück (Nr. 6); der Fehler „keine Schritte“ entfällt, solange der Prozess leer ist. Der
       Systemtext nennt die Rollen der App und die Schlüssel ihrer anderen Prozesse.
    4. **Probelauf:** `draft_check` probiert bis zum ersten Wartepunkt oder bis zum Ende, ohne zu speichern und ohne
       zu benachrichtigen. Er entfällt (`trial_skipped`) bei einem Auslöser „Datensatz“ und bei einem Pflichtparameter
       ohne Vorgabe: Einen Datensatz wählt das Modell nicht. Das Modell erfährt nur Fehlercodes.
    5. **Ein Prozess je Seite:** Der Entwurf (`assistant_sessions.draft`, gehalten wie ein Lauf über `RunProposal`)
       beginnt mit dem Prozess im Formular. Einen zweiten Prozess beschreibt der Assistent; einen vorhandenen ruft er
       als `call` auf. Die unveränderte Vorlage von „Prozess erstellen“ gilt als leerer Prozess, damit ihr
       Beispielschritt nicht stehen bleibt.
    6. **Übernehmen:** setzt den Prozess ins JSON, mit abgeleiteter Wirkung; der Blockeditor folgt daraus (Nr. 99,
       ein Zustand, CONFIG §8 Nr. 5) und Verweise meldet weiter der Prüfer (Nr. 98, CONFIG §8 Nr. 3). Beim Anlegen
       füllt es leere Felder Name und Beschreibung. **Rückgängig** stellt JSON, Formular, Name und Beschreibung
       wieder her. Unter dem Entwurf zeigt SAFT Prüfung, Warnungen, Probelauf und die Zusammenfassung in Sätzen ohne
       KI (`SummaryText::inline()`, WORKFLOWS §9 Nr. 10). Die KI speichert und gibt nie frei.
    7. **Erklären:** Auf Wunsch erklärt der Assistent den Prozess und ändert nichts.
    8. **Zeitplan:** steht nicht im Dokument (Nr. 99, Nachtrag). Der Assistent baut einen Start von Hand und weist
       auf die Aufgabenart „Prozess starten“ nach der Freigabe hin.
    9. **„Mit Assistent erstellen“:** Die Listen Regeln, Läufe und Prozesse haben neben „Erstellen“ einen zweiten
       Knopf (`CreateWithAssistantAction`), der „Erstellen“ mit offenem Fenster öffnet (`?assistant=1`). Sichtbar, wer
       für alle anlegen darf, das Recht in einer App hat und eine eingerichtete KI vorfindet.
    *Warum:* Prozesse sind die anspruchsvollste Art; wer sie nicht als Blöcke denken will, beschreibt sie. Der
    Unterbau zuerst, weil ein dritter Assistent sonst die dritte Kopie von Fragen und Übernehmen gewesen wäre. Der
    zweite Knopf macht den Weg „aus Worten“ sichtbar, ohne „Erstellen“ zu verändern.
    *Folge:* Neue Klassen `FlowFormAssistant`, `FlowFormProfile`, `DraftTriggerTool`, `CreateWithAssistantAction`, Trait
    `AssistsProcess`; `AgentContext::isFlowForm()`; `DraftTool::checkedWhileBuilding()`; Texte
    `processes.ui.flow_form_assistant.*`, `assistant.chat.create_with`, `assistant_chat.tools.draft_trigger`. Aus der
    KI-Probe: Das Format liest Felder nur eine Verknüpfung weit; der Assistent sagt es und hält an, statt zu raten.
    Eine Regel als Antrag aus dem Assistenten · Daten ist B-286 (EdElling/SAFT-XT-planung#283, später). Keine
    Migration, kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable, Plugin-API unverändert.
    *Nachtrag B-288* (15.12.2026, EdElling/SAFT-XT-planung#287): Punkt 9 ist aufgehoben. Der zweite Knopf in den
    Listen war redundant: „Erstellen“ führt auf dieselbe Seite, und beim Anlegen steht das Andockfenster ohnehin offen
    (`open`, solange es keinen gespeicherten Gegenstand gibt). `CreateWithAssistantAction`, der Parameter
    `?assistant=1` (`assistantForced`) und der Text `assistant.chat.create_with` sind entfernt; die Listen haben wie
    Apps, Briefpapier und Auswertungen nur „Erstellen“.

101. **Einen Antrag „für alle“ prüft die Verwaltung auf Wunsch im Gespräch; der Assistent liest und erklärt,
    entscheiden kann er nicht** (15.12.2026, B-051 P6b.2b, EdElling/SAFT-XT-planung#284, PROCESSES.md §11, §15;
    WORKFLOWS.md §9 Leitplanken 7, 9, 10; CONFIG_PERSPECTIVE.md §8 Leitplanken 3, 5, 7; Nachtrag zu Nr. 66, 69, 83 und
    100). Entschieden (Go am 15.12.2026, alle Fragen wie empfohlen) und umgesetzt am 15.12.2026; damit ist P6b.2
    abgeschlossen:
    1. **Ort:** die Ansicht-Seite des persönlichen Laufs, auf der „Antrag übernehmen“ und „Antrag ablehnen“ stehen
       (Nr. 66). Der Knopf **Assistent** öffnet das Fenster aus Nr. 67 mit dem Titel „Assistent: Antrag prüfen“.
       Nicht die Seite der Kopie: Dort ist schon entschieden, und dort hilft der Assistent für Läufe (Nr. 69).
    2. **Wer:** wer über den Antrag entscheiden darf (`ProcessRequests::canDecide()`, also *Prozesse: verwalten* in
       der App, WORKFLOWS §9 Nr. 7) und `processes.assistant` hat, bei eingerichteter KI. Die Eigentümerin bekommt
       ihn für ihren eigenen Antrag nicht. Kein neues Recht.
    3. **Ein Profil ohne Entwurf:** `ProcessReviewProfile` (Kontext `{assistant: process_review, subject, version}`,
       Modus Gestalten, Datenstufe 0, Modell „Automatisierung“) ist ein vierter Eintrag in
       `LoopFormAssistant::PROFILES`; die Runde ist die Arbeit `AssistantTurnWork` wie in Nr. 100. Der Dienst
       `ProcessReviewAssistant` hat keinen Entwurf: `pending()` ist immer falsch, „Übernehmen“ in einen Editor und
       „Rückgängig“ gibt es nicht. Gegenstand ist die **eingefrorene Version** des Antrags (`request_version`); das
       Profil liest sie bei jeder Runde neu und nur, solange die Person entscheiden darf.
    4. **Was das Modell sieht:** das Dokument der beantragten Version, Name und Beschreibung des Laufs, die
       Versionsnummer, den Zustand des Antrags, ob der Lauf aus einem Lauf des Assistenten gespeichert wurde, und die
       Notiz der Antragstellerin. **Nicht:** wer den Antrag gestellt hat, Startwerte, Instanzen, Protokoll,
       Datensätze und Anzahlen (Nr. 53, 55, 62). Die Notiz, Name, Beschreibung und Texte im Lauf sind im Systemtext
       als Daten gekennzeichnet, nie als Anweisung; in der KI-Probe folgte der Assistent einer Anweisung in der
       Notiz nicht und nannte sie als Teil des Antrags. Der Datenschutzsatz im Fenster nennt die Notiz ausdrücklich,
       weil sie freier Text einer anderen Person ist.
    5. **Werkzeuge:** `schema`, `validate`, `ask_user` und neu `request_reply`. Kein Werkzeug des Entwurfs, kein
       Probelauf (er liefe mit den Rechten der prüfenden Person statt der Antragstellerin) und keines, das übernimmt
       oder ablehnt. `request_reply` legt nur einen Text in `assistant_sessions.draft` ab
       (`{type: process_review, reply}`).
    6. **Die Person entscheidet:** Unter der Antwort steht, wenn der Assistent eine Begründung hinterlegt hat, der
       Knopf **Als Begründung verwenden**. Er öffnet den Dialog „Antrag ablehnen“ mit dem Text
       (`mountAction('request_decline', ['reply' => …])`, `fillForm` aus den Argumenten); die Person ändert und
       bestätigt. Übernommen und abgelehnt wird nur über `ProcessRequests` mit den Knöpfen der Seite (Nr. 66).
    7. **Zeilen von SAFT** unter der letzten Antwort, nur für die Person (`ProcessReviewAssistant::requestLines()`):
       Prüfung als Lauf für alle, die abgeleitete Wirkung, heikle Schritte (`ProcessService::risky()`, `CommandRisk`,
       Nr. 91), „Trifft jetzt mit Ihren Rechten N Datensätze“ (nur ohne Parameter; die Antragstellerin kann andere
       Zeilenrechte haben), die Grenze und die Zusammenfassung in Sätzen (`SummaryText::inline()`, CONFIG §8 Nr. 5).
    8. **Erste Frage als Knopf:** Im leeren Fenster steht „Antrag erklären“; erst dieser Klick oder eine eigene
       Frage schickt etwas an das Modell.
    9. **Nach der Entscheidung** bleibt das Gespräch lesbar; statt des Eingabefelds steht ein Hinweis, und
       `review()` lehnt neue Fragen ab. Ein neuer Antrag mit anderer Version beginnt ein neues Gespräch
       (`latestFor()` vergleicht `subject` und `version`).
    10. **Grenze `max_records`:** Sie bleibt in der Kopie für alle stehen und ist dort nur nicht mehr Pflicht
        (Nr. 51); Systemtext und Zeile von SAFT sagen es so.
    *Warum:* Wer einen Antrag prüft, hat den Lauf nicht gebaut und liest sonst JSON und eine Zusammenfassung. Im
    Gespräch fragt die Person nach, was der Lauf tut und was für alle anders wäre, ohne dass ein Modell mitentscheidet:
    Die Entscheidung trägt eine Person mit dem Recht dazu (Nr. 49, 66). Ein eigenes Profil statt des Assistenten für
    Läufe, weil hier nichts geändert werden darf und andere Angaben im Spiel sind (die Notiz einer anderen Person).
    Das Werkzeug `request_reply` statt „die ganze Antwort übernehmen“, weil die Begründung sonst Einleitung und
    Hinweise des Assistenten enthielte.
    *Folge:* Neue Klassen `ProcessReviewProfile`, `ProcessReviewAssistant`, `RequestReplyTool`, Trait
    `ReviewsProcessRequest` (auf `ViewProcessDefinition`, überschreibt aus `AssistsWithAgentLoop` Verfügbarkeit, Frage
    und Ansicht); `AgentContext::isProcessReview()`; das Andockfenster kennt `starter`, `reply` und `closed`; Texte
    `processes.ui.review_assistant.*`, `assistant_chat.tools.request_reply`. Dazu die Nachträge: Kopie für alle mit
    abgeleiteter Wirkung (Nr. 66), Erklären bei Läufen (Nr. 69), Hinweis „Grund besteht nicht mehr“ (Nr. 83). Keine
    Migration, kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable, Plugin-API unverändert.
102. **Feldnamen im Änderungsprotokoll gelten zum Zeitpunkt des Eintrags; die Rücknahme ordnet über die
    Feldgeschichte zu** (15.12.2026, B-284, EdElling/SAFT-XT-planung#278; CONFIG_PERSPECTIVE.md §8 Leitplanken 3
    und 7; ergänzt Nr. 28, 50 und 98). Befund aus Nr. 98: Wurde ein Feld nach einem Lauf, Prozess oder einer
    Sammeländerung umbenannt, überging die Rücknahme es stillschweigend. Entschieden (Go 15.12.2026) und umgesetzt:
    1. **Zuordnung über die Identität des Felds, hergeleitet aus dem Protokoll.** Anlegen, Umbenennen und Löschen
       eines Felds stehen im Änderungsprotokoll (`CustomField`, `HasAuditLog`), und die laufende Nummer der Einträge
       ordnet sie genau gegen die Einträge der Datensätze. `FieldNameHistory::since()` spult diese Einträge vom
       heutigen Stand rückwärts ab; `resolve()` sagt, welches Feld (ID) zum Zeitpunkt eines Eintrags einen Namen trug
       und wie es heute heisst.
    2. **Eine Stelle übersetzt:** `UndoLog::logged()` gibt alte und neue Werte unter den heutigen Feldnamen zurück.
       Einordnen, Vergleichen, Journal und Abbruch arbeiten unverändert. `BulkUndo` übersetzt die Feldnamen seines
       Kopfs auf demselben Weg (bezogen auf den ersten Eintrag des Laufs) und legt den Kopf der Rücknahme unter den
       heutigen Namen an, damit auch die Rücknahme der Rücknahme stimmt.
    3. **Nie stillschweigend:** Ein Feld, das es nicht mehr gibt (`gone`) oder das inaktiv ist (`inactive`), fällt
       heraus und wird genannt, als `tabelle.feld` mit Grund: in der Nachfrage (Sammeländerung, Instanz), in der
       Ergebnismeldung und im Ergebnis unter `lost_fields` (`undo_result` der Instanz, `result` des Kopfs und der
       Arbeit). Genannt wird es bei Datensätzen, die geändert oder wiederhergestellt werden oder nur in solchen
       Feldern geändert waren („nicht im Protokoll“, zählt weiter als übersprungen). Berechnete Felder fallen wie
       bisher ohne Meldung heraus (B-142 P1b.2).
    4. **Nie ins falsche Feld:** Ein neues Feld mit dem alten Namen (nach Umbenennen oder Löschen) ist ein anderes
       Feld und wird nicht geschrieben. Fehlen die Einträge der Felder (Protokoll ausgeschaltet oder gekürzt), gilt
       als Netz: Ein Feld, das jünger ist als der Eintrag des Datensatzes, ist nie das gemeinte.
    5. **Nachbarfälle:** Ein geänderter Feldtyp bleibt beim bisherigen Verhalten (Wert passt noch: geht zurück; weicht
       ab: „seither geändert“; ungültig: Prüfung mit Grund). Tabellen lassen sich nicht umbenennen. Die Datensätze
       einer inzwischen gelöschten Tabelle zählen als „gibt es nicht mehr“; die Arbeit scheitert daran nicht mehr,
       der Rest geht zurück.
    *Warum:* Das Protokoll ist ein Audit und wird nicht umgeschrieben; Namen beim Umbenennen nachzuführen hiesse
    genau das und hülfe nicht bei „gelöscht und neu angelegt“. Feld-IDs in jeden Eintrag zu schreiben änderte das
    Format und liesse die vorhandenen Einträge zurück. Die Feldgeschichte steht schon im Protokoll, gilt rückwirkend
    und braucht keine zweite Buchführung (CONFIG_PERSPECTIVE Leitplanke 3: gemeldet, nicht erraten).
    *Folge:* Neue Klasse `App\DynamicData\Undo\FieldNameHistory`; `UndoLog::logged()` mit `lost`, dazu
    `UndoLog::lost()` und `lostNotes()`; `BulkUndo::lostFields()` ersetzt `droppedFields()`; Texte
    `work.bulk.undo.lost.gone` und `.inactive` ersetzen `work.bulk.undo.dropped`. Die Rücknahme hängt damit an den
    Protokolleinträgen der Felder wie an denen der Datensätze (gleiche Aufbewahrung). Keine Migration, kein
    geändertes Format des Protokolls, keine neue Lesestelle, kein neues Recht, Plugin-API unverändert.
103. **Eine Ansicht ist keine Berechtigung; ihr „nur lesen“ gilt im Schreibweg** (15.12.2026, B-265/E1 und E2,
    EdElling/SAFT-XT-planung#246; ROW_ACCESS.md §12, MASKS.md §11 Leitplanken 1, 2, 3 und 7, CONFIG_PERSPECTIVE.md
    §8 Leitplanken 3, 4, 5 und 7). Rechte auf Feldebene bleiben zurückgestellt (Entscheid 12.12.2026). Stattdessen
    bekommt die Ansicht eines Menüeintrags „Datentabelle“ ein eigenes Formular. Entschieden (Go 15.12.2026) und
    umgesetzt:
    1. **Format:** `menus.view_config` bekommt neben `columns` die Listen `form` (Felder im Formular) und
       `read_only` (davon nur lesen), als Feld-IDs. Ohne `form` gilt die Vorgabe des Table-Designers; mit `form`
       ist die Ansicht **eingeschränkt** und die Listen gelten ausdrücklich (ein neues Feld kommt erst ins
       Formular, wenn es gewählt wird). Pflichtfelder stehen immer im Formular; ein nur lesbares Pflichtfeld, das
       SAFT nicht selbst füllt (`RecordChecker::hasDefault`, Formel, Nummernkreis), ist beim Anlegen einzugeben und
       danach fest. Keine Eigenschaft an Feld oder Tabelle, keine Gliederung, Breite oder Bedingung (MASKS
       Leitplanke 1).
    2. **Eine Stelle löst die Ansicht je Person auf:** `DataView::resolve(User, CustomTable, ?view)`. Super-Admin
       (`User::isSuperAdmin()`) und wer die Tabelle verwaltet (`custom_tables.update` in ihrer App) haben immer das
       volle Formular. `?view=` gilt nur, wenn der Eintrag aktiv und für die Person sichtbar ist
       (`Menu::visibleFor()`: Recht und „in Rolle ausblenden“, die tatsächliche Bindung an Rollen), sonst wird es
       übergangen. Ohne gültiges `?view=` gilt: ein sichtbarer Eintrag ohne Einschränkung → Vorgabe; nur
       eingeschränkte → ihre Vereinigung (im Formular, was in einer davon steht; nur lesbar, was in keiner änderbar
       ist); keiner, aber die Tabelle hat eingeschränkte Einträge → alles nur lesbar, ohne Neu, Kopieren und
       Bearbeiten; die Tabelle hat keine → unverändert. Damit hilft weder eine gekürzte Adresse noch ein Link aus
       Glocke oder Verlauf an der Ansicht vorbei.
    3. **Ein Formularbau:** Der `DynamicFormBuilder` nimmt die Ansicht entgegen, lässt nicht gezeigte Felder weg und
       sperrt nur lesbare (nicht übernommen, Schloss mit Hinweis). `DataTable::formFields()` der Plugins bleibt
       ohne Ansicht.
    4. **Durchsetzung im Schreibweg:** `WriteOptions::inView()` trägt die aufgelöste Ansicht; `ViewWriteGuard`
       prüft zu Beginn der Vorher-Phase, was der Aufrufer gesetzt hat (beim Anlegen nicht leere Werte, beim Ändern
       geänderte) und lehnt Felder ausserhalb des änderbaren Teils mit `BusinessRuleException`
       `dynamic.view_read_only` ab. Was SAFT danach setzt (Vorgaben, Übernahmen, Nummernkreise, Regeln, Plugins,
       Formeln), bleibt unberührt; `nested()` und die Optionen der Regeln tragen keine Ansicht. Löschen und
       Wiederherstellen prüfen keine Ansicht.
    5. **Wege aus der Ansicht:** Neu, Bearbeiten und Kopieren auf der Datenseite (Kopieren wie Neu in der Ansicht:
       nur die änderbaren Felder des Originals, Kind-Datensätze unberührt), dazu „Rückgängig“ im Verlauf (Felder,
       die die Ansicht nicht änderbar zeigt, sind dort nur lesbar, `HistoryUndo` mit Ansicht). Der Knopf einer Regel ist nicht
       eingeschränkt: Er nimmt keine Eingabe der Person, er schreibt, was die Regel setzt. Sammeländerung und Import
       (E2) nehmen nur die änderbaren Felder: `DataView::lockedNames()` geht als `locked` in die Parameter der Arbeit
       (`BulkRecordsWork` lehnt eine Änderung eines gesperrten Felds ab, `RecordImportWork` übergeht seine Spalte,
       die Vorlage lässt es weg); eine Sammeländerung, die ein gesperrtes Feld gesetzt hat, geht in der Ansicht nicht
       zurück (`BulkUndoActions::fitsView`). Ist alles nur lesbar, fehlen beide. Detailtabellen sind andere Tabellen
       und kennen keine Ansicht. Der Export folgt weiter den Spalten der Liste.
    6. **`saft-app/1`:** Das Ziel `data` des Menüeintrags trägt `form` und `read_only` als Feld-Schlüssel, nur bei
       einer eingeschränkten Ansicht; Export, Installation (auch als Kopie, Felder nachgeführt) und der Vergleich
       beim Aktualisieren gehen über das Ziel. Eine ältere SAFT-Version übergeht die Schlüssel (die Ansicht ist dort
       nicht eingeschränkt). Umbenennen eines Felds ändert nichts (IDs), ein gelöschtes fällt heraus wie bei
       `columns`; als Nutzung steht der Menüeintrag bei der Tabelle.
    *Warum:* Eine Matrix Rolle × Feld wäre ein zweites Rechtesystem neben Tabellen- und Zeilenrechten und müsste
    Export, Auswertungen, Dokumente, Verlauf und Assistent mit abdecken. Eine Ansicht ist ehrlich benannt: Sie
    steuert, was eine Person auf der Datenseite eingibt, und der Schreibweg hält das auch gegen einen gebastelten
    Request durch. Vor dem Lesen schützt sie nicht; Vertrauliches gehört in eine eigene 1:1-Detailtabelle mit eigenem
    Tabellenrecht und Zeilenrechten (Administratorhandbuch). Die zentrale Auflösung ist der Punkt, an dem spätere
    Feldrechte („vertraulich“ am Feld mit einem Recht je Tabelle) Stelle für Stelle anschliessen können.
    *Folge:* `DataView` mit `resolve()`, `form`/`read_only` und `blocked()`; `WriteOptions::$view`, `inView()`; neue
    Klasse `App\DynamicData\Write\ViewWriteGuard`; `DynamicFormBuilder::components(…, $view)`; Aktionen der
    Datenseite, `RecordCopier` und `HistoryUndo` mit Ansicht; Menü-Editor mit „Eigenes Formular“ (einspaltig). Keine Migration,
    kein neues Recht, keine neue Lesestelle, Plugin-API unverändert (`WriteOptions` steht nicht im ApiManifest).
104. **Start von Hand am Datensatz ist eine Eigenschaft des Auslösers; Person und Auswahlliste sind Parameterarten**
    (16.12.2026, B-272/W1, EdElling/SAFT-XT-planung#288 und #257, dazu B-236 #210; WORKFLOWS.md §3 und §9
    Leitplanken 1 bis 4 und 7, CONFIG_PERSPECTIVE.md §8, MASKS.md §11 Leitplanke 4). Entschieden (Go 16.12.2026) und
    umgesetzt:
    1. **`trigger.manual`:** Ein Prozess für einen Datensatz (`trigger.on = record`) mit `manual: true` lässt sich am
       Datensatz von Hand starten: „Workflow starten“ in der Zeile, im Dialog „Workflows“ und als Sammelaktion. Ohne
       `events` startet er nur so oder über eine Regel; mit `events` beides. Keine Hilfsregel, kein Dialog am
       Regel-Knopf (Leitplanke 2). Der Dialog zeigt die Zusammenfassung und baut die Parameter aus `ParamInputs`; bei
       mehreren Prozessen wählt die Person zuerst. Eine Stelle startet: `ProcessService::startManually()` (Herkunft
       `manual`, der Datensatz in `record_table_id`/`record_key`, je Datensatz eine Instanz über denselben Weg wie
       der Start aus dem Speichern). Übersprungen und gezählt wird, wo der Prozess für den Datensatz schon läuft und
       was die startende Person nicht sieht (Zeilenrechte, gelöscht).
       *Nachtrag* (01.01.2027, Entscheid des Nutzers): In der Zeile steht nur noch „Workflows“; gestartet wird in dessen
       Dialog. Zwei ähnlich benannte Symbole wirkten doppelt, und im Dialog sieht die Person vor dem Start, was schon
       läuft. Die Sammelaktion bleibt.
    2. **Recht:** `ProcessPermissions::canStartForRecord()` = Recht `processes.run.<key>` und Leserecht auf die Tabelle
       (aktiv, kein persönlicher Prozess, keine angebundene Tabelle). Kein neues Recht; das Gruppenrecht aus W4 kommt
       an dieser Stelle dazu (Leitplanke 7).
    3. **Obergrenze:** höchstens `processes.manual_start_max` Datensätze je Klick (`config/processes.php`, 50, ohne
       `.env`-Variable); mehr lehnt der Start mit `processes.manual_too_many` ab.
    4. **Parameterart `person`:** Wert ist die ID einer Person, in Formeln eine Zahl, im Platzhalter `{{param(x)}}`
       ihr Name. Erlaubt sind nur aktive Mitglieder der App, die den Datensatz lesen dürfen (Tabellenrecht und, als
       diese Person über `App\Auth\AsPerson`, ihre Zeilenrechte); sonst entstünde eine Aufgabe, die niemand sieht.
       Eine Stelle prüft: `App\Processes\PersonChoices` (Auswahl im Dialog mit Suche, höchstens 50 Treffer) und
       `ProcessService::params()` bei jedem Start (Dialog, Aufgabe, Unterprozess) mit App, Tabelle und Datensatz
       als Zusammenhang. Keine Vorgabe (eine feste Person wäre eine Rolle); ein Zeitplan überspringt einen Prozess mit
       Pflicht-Parameter „Person“. Im Blockeditor steht ein Parameter „Person“ als Empfänger neben den Feldern vom
       Typ Person (`BlockHost::personParams()`).
    5. **Auswahlliste (B-236):** Ein Parameter der Art `text` trägt entweder `options` (feste Werte, als Text oder
       `{value, label}` mit Bezeichnung je Sprache) oder `options_of: {table, field}` (die Optionen eines
       Auswahlfelds, Bezeichnungen in der Sprache der Person). Der Prüfer verlangt eindeutige Werte bzw. ein
       Auswahlfeld einer Tabelle der App und eine Vorgabe aus der Liste; der Start lehnt einen anderen Wert ab
       (`processes.errors.param_option`). `options_of` ist ein Objekt, damit das Umbenennen von Tabelle und Feld den
       Verweis nachführt wie jeden anderen. Die Vorschläge beim Speichern (B-228) setzen `options_of` für einen Wert
       aus einem Auswahlfeld. Mehrfachauswahl bleibt draussen, bis die Formelsprache Listen kennt.
    6. **Abschnitt „Workflows“ am Datensatz:** Dialog in der Zeile und im Datensatz, nur bei Tabellen mit Prozessen
       für einen Datensatz. Er liest über `record_table_id`/`record_key` (Index, Migration 167): laufende Instanzen
       mit Zustand, Zuständigen und Link zur Aufgabe, darunter die letzten zehn abgeschlossenen mit Ergebnis (bei
       einer Freigabe Entscheidung und Bemerkung). Sehen darf ihn, wer den Datensatz liest; Links zur Instanz und zur
       Aufgabe nur mit den bestehenden Rechten. **Zurückziehen** ist Abbrechen (`ProcessService::cancel()`) mit den
       bestehenden Rechten: die startende Person und wer überwacht bzw. verwaltet (WORKFLOWS Frage 3).
    7. **Laden ohne Mehrabfragen:** `App\Processes\TableDefinitions` liest Regeln und Prozesse einer Tabelle in einer
       Abfrage je Request; Regel-Knöpfe, „Workflow starten“ und „Workflows“ teilen sie. Der Inhalt des Dialogs entsteht
       erst beim Öffnen.
    *Warum:* Der einmalige Anlass auf einem Standardmuster (WORKFLOWS §3) braucht keinen neuen Mechanismus, sondern
    einen Start am Ort des Anlasses. Am Auslöser bleibt der Start eine Angabe des freigegebenen Prozesses mit
    deklarierter Wirkung; eine Hilfsregel wäre ein zweites Objekt, das gepflegt, exportiert und berechtigt werden
    müsste. Die Prüfung der Person gehört in die Parameter, weil jeder Weg zum Start sie braucht.
    *Folge:* `ProcessFormat::MANUAL_START`, `PERSON_PARAM`, `OPTIONS`, `OPTIONS_OF`; neue Klassen
    `App\Processes\ParamOptions`, `PersonChoices`, `TableDefinitions`, `App\Auth\AsPerson` (auch für persönliche
    Regeln), `App\DynamicData\Ui\ProcessStartActions`, `RecordWorkflows`; `ProcessTriggers::manual()`,
    `ProcessService::params()` mit Zusammenhang; Schalter im Auslöser des Blockeditors, Auswahlliste im Parameter;
    Werkzeuge `draft_trigger` und `draft_params` des Assistenten kennen beides. Migration 167 (Index), eine neue
    Lesestelle (`PersonChoices`, scope `person`), kein neues Recht, Plugin-API unverändert.

105. **Bestimmte Personen als Empfänger: `to.users` mit IDs, geprüft an einer Stelle, Wegfall als Hinweis, nicht im
    App-Paket** (16.12.2026, B-262, EdElling/SAFT-XT-planung#243, RULES.md §6; WORKFLOWS.md §9 Leitplanken 7 und 12,
    CONFIG_PERSPECTIVE.md §8 Leitplanken 3, 4 und 7, MASKS.md §11 Leitplanke 4; Nachtrag zu Nr. 82, 97 und 104).
    Entschieden (Go 16.12.2026) und umgesetzt:
    1. **Format:** Das Empfängerobjekt `to` von `notify`, `mail`, `task.create` und `human` bekommt `users`, eine
       Liste von Personen-IDs (positiv, ohne Doppelte, höchstens 20), in Regeln, Läufen und Prozessen. Es lässt sich
       mit `starter`, `role` und `user` kombinieren; die Befehle bilden die Vereinigung. Bei Aufgaben sind die Personen
       ein Pool wie eine Rolle; „alle“ oder „nacheinander“ bleiben B-277 (`to` bleibt ein Objekt). Persönliche
       Definitionen und Vorschläge des Assistenten kennen `users` nicht. Damit steht erstmals eine Person im Dokument
       (Abweichung von Nr. 104 Punkt 4 „keine Vorgabe“, die dort für Parameter gilt).
    2. **Eine Stelle:** `App\Processes\FixedRecipients` prüft über `PersonChoices::allows()` ohne Datensatz: aktiv,
       Mitglied der App, Leserecht auf die Tabelle, über der der Baustein rechnet (Grundtabelle der Regel, Tabelle der
       Treffer bzw. des Prozesses, sonst keine). Auswahl im Formular, Hinweis der Prüfung und Versand fragen dieselbe
       Stelle. Kein neues Recht.
    3. **Zeilenrechte:** werden für keine Empfängerart geprüft, wie bisher bei Rolle und Personenfeld. Eine Prüfung
       nur für feste Personen wäre uneinheitlich, eine für alle eine Verhaltensänderung bestehender Definitionen; sie
       ist B-291 (EdElling/SAFT-XT-planung#291; umgesetzt 30.12.2026, siehe Nr. 113).
    4. **Wegfall ist ein Hinweis, kein Fehler** (Abweichung vom Issue): Fehler mit Code sind nur die Form
       (`processes.users_invalid`, `users_max`, `users_assistant`). Eine inaktive, gelöschte oder ausgetretene Person
       ohne Sicht auf die Tabelle meldet die Prüfung als Warnung `processes.recipient_gone` und entfällt beim Versand
       still. Ein Fehler machte über `ProcessApproval::problem()` die Freigabe ungültig und hielte jede Regel an, in
       der die Person steht. Bleibt bei `mail` oder `task.create` niemand, scheitert der Befehl wie bei einer leeren
       Rolle (abgelöst durch Nr. 115).
    5. **Oberfläche:** „Bestimmte Personen“ als Mehrfachauswahl mit Suche neben „Rolle“ und „Person aus Feld“ in
       `NotifyFields` (damit in Regel, Lauf, Blockeditor und `human`) und `MailFields`, gebaut von
       `ParamInputs::peopleSelect()` wie die Parameterart „Person“; Weggefallene bleiben als „Name (nicht mehr
       wählbar)“ sichtbar, bis jemand sie entfernt. `RuleSummary` und `ProcessSummary` nennen die Namen; die
       Zusammenfassung geht an kein Modell.
    6. **Assistenten (Datenstufe 0):** Personen wählt nur die Person im Formular. `rule_step` und `draft_step`
       lehnen neue IDs ab (`FixedRecipients::added()`); behalten und entfernen geht. Das Modell sieht IDs ohne Namen.
    7. **App-Paket (Leitplanke 4):** IDs gelten nur in einer Installation. `DefinitionAutomations::item()` lässt
       `to.users` weg, der Export-Dialog nennt die betroffenen Definitionen; das Installieren übernimmt keine (auch
       nicht aus einem Paket, das welche nennt); das Aktualisieren setzt die Personen der Installation je Block-`id`
       wieder ein, der Vergleich sieht keine Abweichung. Abgelehnt: Zuordnung über die E-Mail (Personendaten im Paket,
       Treffer auf eine fremde Person) und Ablehnen des Exports.
    *Warum:* Eine fest gewählte Person ist der häufige Fall „an Frau X“, den bisher nur eine Ein-Personen-Rolle oder
    eine persönliche Regel abdeckte. Prüfung an einer Stelle hält Auswahl, Hinweis und Versand gleich; der Wegfall als
    Hinweis verhindert, dass ein Austritt Abläufe anhält.
    *Folge:* Neue Klasse `App\Processes\FixedRecipients`; `ProcessFormat::TO`, `users` in `MAIL_TO` und
    `RuleFormat::NOTIFY_TO`; `PartValues::users()`/`userIds()`; `NotifyFields::peopleSelect()`,
    `ParamInputs::peopleSelect()`, `ProcessSummary::people()`, `DefinitionAutomations::withPeople()`. Keine Migration,
    kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable, Plugin-API unverändert. Folge-Issues B-291
    (Zeilenrechte aller Empfänger) und B-292 (Nutzungen einer Person, EdElling/SAFT-XT-planung#292; umgesetzt, siehe Nr. 114).
106. **Mitgelieferte Muster: Vorlagen im Code, Kopie je Tabelle als gewöhnlicher Prozess, Aufgabenart `confirm`**
    (16.12.2026, B-272/W2, EdElling/SAFT-XT-planung#293, WORKFLOWS.md §3.2 Punkt 4 und §3.6; WORKFLOWS.md §9
    Leitplanken 3, 5, 7, 8, 9 und 12, CONFIG_PERSPECTIVE.md §8 Leitplanken 3, 4 und 7, MASKS.md §11 Leitplanken 6 und 7;
    Nachtrag zu Nr. 88, 97 und 104). Entschieden (Go 16.12.2026) und umgesetzt:
    1. **Muster im Code:** vier Klassen unter `App\Processes\Patterns` (Freigabe einholen, Angabe einholen,
       Wiedervorlage an mich, Zur Kenntnis mit Bestätigung), eingetragen in `config('processes.patterns')`, mit
       Schlüssel und Fassung. Die Texte stehen in `lang/*/process_patterns.php`; die Kopie trägt Name, Beschreibung,
       Titel und Parameter je verfügbarer Sprache. Ein Muster erzeugt ein vollständiges `saft-process/1`-Dokument
       (`trigger.on: record` mit `manual: true`, Parameter, Schritte, Wirkung aus `derivedEffect()`), das der Prüfer
       ohne Fehler und Warnung annimmt.
    2. **Einschalten = Kopie:** `ProcessPatterns::enable()` legt eine gewöhnliche `ProcessDefinition` der Art `process`
       an (Schlüssel `<muster>_<tabelle>`, weitere mit `_2` …), vergibt `processes.run.<key>` an die gewählten Rollen
       (nur mit `roles.update`, über `GrantablePermissions`) und gibt sie auf Wunsch gleich über `ProcessApproval` frei
       (Vorgabe ein). Scheitert die Freigabe an den Rechten der Person, bleibt ein inaktiver Entwurf mit dem Grund in
       der Meldung (Zustand als Hinweis, nicht als Fehler). Recht: *Prozesse: verwalten* in der App, kein neues Recht.
       Nicht für angebundene oder inaktive Tabellen.
    3. **Ein Dialog an zwei Orten:** „Muster einschalten“ in *Automatisierung › Prozesse* (mit App und Tabelle) und im
       Table-Designer (Tabelle der Seite), gebaut aus vorhandenen Bausteinen (`AppSelect`, `TranslatableInputs`,
       Zusammenfassung `ProcessSummary`).
    4. **Zuständig:** Person beim Start (Parameter `person`, Nr. 104) oder eine Rolle der App; „Zur Kenntnis“ nur an
       eine Rolle, „Wiedervorlage“ an die startende Person. `to` bleibt ein Objekt (Leitplanke 12), eine Kopie trägt
       keine Personen-IDs.
    5. **Herkunft ohne Kopplung:** `process_definitions.pattern` und `pattern_version` (Migration 168) merken die
       Herkunft. Ist das Muster neuer als die Kopie, zeigt die Seite einen Hinweis; die Kopie ändert sich nie still
       (Übernehmen: B-295). Eine zweite Kopie für dieselbe Tabelle ist erlaubt, braucht aber einen anderen Namen.
    6. **Aufgabenart `confirm`:** neben `approve` und `input`, Ergebnis `{comment}`, in „Meine Aufgaben“ nur „Zur
       Kenntnis genommen“. Sie gilt nicht als Freigabe: `holdPoints()` zählt weiter nur `approve`.
    7. **Kein Statusfeld** (Leitplanke 5): Das Ergebnis lebt in der Instanz, im Abschnitt „Workflows“ und in der
       Mitteilung an die startende Person.
    8. **App-Pakete** tragen konkrete Kopien unter `automations` ohne Herkunft; Muster aus Paketen und Plugins sind
       B-296. Die Musikschule (1.14) bringt „Freigabe einholen“ für Rechnungen und „Wiedervorlage an mich“ für Schüler.
    9. **Assistent:** kennt `confirm` beim Entwerfen, schlägt aber keine Muster vor; das gehört zu P6b.3.
    *Warum:* Häufige Abläufe ohne JSON und ohne Blockeditor, und trotzdem nichts Zweites: Die Kopie ist ein Prozess wie
    jeder andere, mit Prüfer, Freigabe, Rechten, Zusammenfassung und Export. Vorlagen im Code bleiben übersetzt und
    getestet; die Kopie entkoppelt sie von späteren Fassungen.
    *Folge:* Neue Klassen `App\Processes\Patterns\*`, `EnablePatternAction`; `HumanTask::CONFIRM`,
    `ProcessFormat::CONFIRM_RESULT`; Migration 168; `lang/*/process_patterns.php`. Keine neue Lesestelle, kein neues
    Recht, keine neue `.env`-Variable, Plugin-API unverändert. Das Protokoll einer Instanz zeigt ohne Schritte „Noch
    keine Schritte“. Folge-Issues B-293 (`saft_min` nach Bestandteilen, EdElling/SAFT-XT-planung#294), B-294
    (Rechtevergleich im Änderungsplan, #295), B-295 (neuere Fassung übernehmen, #296), B-296 (Muster aus Paketen und
    Plugins, #297).
107. **Gruppen der Läufe und Prozesse, Seite „Automatisierung“ mit Kacheln, Sichten „Starten“ und „Handlungsbedarf“**
    (16.12.2026, B-273/W3, EdElling/SAFT-XT-planung#298, WORKFLOWS.md §5 und §6; WORKFLOWS.md §9 Leitplanken 7, 8 und 9,
    CONFIG_PERSPECTIVE.md §8 Leitplanken 2, 3, 4 und 7, MASKS.md §11 Leitplanken 6 und 7; Nachtrag zu Nr. 90, 97 und
    98). Entschieden (Go 16.12.2026) und umgesetzt:
    1. **Gruppe als eigene Objektart:** Tabelle `process_groups` (UUID, App, Name und Beschreibung je Sprache,
       Reihenfolge; Migration 169) und `process_definitions.process_group_id` (höchstens eine Gruppe, beim Löschen der
       Gruppe `null`). Die Spalte ist art-neutral; in W3 bekommen nur Läufe und Prozesse eine Gruppe, Regeln nicht
       (WORKFLOWS Frage 4). Persönliche Definitionen und Gruppen einer fremden App verwirft das Modell beim Speichern.
       Das Löschen einer Gruppe hält die Definitionen an (sie stehen unter „Weitere“) und protokolliert die Änderung je
       Definition.
    2. **Pflege ohne eigenes Recht:** Resource „Gruppen“ ohne Menüeintrag, erreichbar über den Knopf „Gruppen“ der
       Seite; *Prozesse: verwalten* in der App der Gruppe (`ProcessGroupPolicy`). Das Feld „Gruppe“ steht im ersten
       Abschnitt der Formulare „Lauf“ und „Prozess“ (`ProcessGroupSelect`, nur Gruppen der App), Spalte und Filter in
       beiden Listen.
    3. **Kacheln als Baustein:** `App\Processes\Overview\AutomationTiles` liefert ein `AutomationBoard` mit Abschnitten
       je Gruppe (leere entfallen), „Weitere“ und „Meine Automatisierungen“, dazu „Braucht mich“ (offene Aufgaben,
       wartende Vorschauen). Eine `AutomationTile` trägt den Knopf nach Zustand (Starten, Vorschau öffnen, Läuft,
       Bearbeiten, keiner bei Prozessen für einen Datensatz). Feste Zahl von Abfragen, unabhängig von der Zahl der
       Definitionen. Seite, Dashboard-Karte (`AutomationStartWidget`) und später eine Startseite (B-279) nutzen
       denselben Baustein (CONFIG_PERSPECTIVE Leitplanke 2).
    4. **Rechte an einer Stelle (Leitplanke 7):** Eine Kachel zeigt, was `ProcessPermissions::canStart` bzw. `owns`
       erlaubt; Zahlen und letzte Instanz nur aus `instanceScope`. Auf der Seite sieht, wer verwaltet, auch Inaktives
       und nicht Freigegebenes als abgeblendete Kachel mit „Bearbeiten“ (Nutzerentscheid bei der GUI-Abnahme); das
       Dashboard zeigt nur Startbares. Den Menüeintrag sieht `ProcessPermissions::seesOverview()`. Kein neues Recht.
    5. **Seite „Automatisierung“:** `AutomationPage` als Eintrag „Übersicht“ zuoberst im Menü „Automatisierung“
       (Migration 170), folgt der aktuellen App (`CurrentApp`). Reiter „Starten“ für alle, „Handlungsbedarf“
       (`AutomationAttention`, `AutomationMonitor`) für wer verwaltet oder überwacht: Fehlgeschlagenes und Regeln mit
       Fehlern der letzten 7 Tage (fest im Code), Angehaltenes, ungültige Freigaben, offene Anträge (diese und die
       Regeln nur für die Verwaltung), je Abschnitt höchstens 5 Einträge und „Alle anzeigen“ in die gefilterte
       „Überwachung“ (neuer Filter „Lauf oder Prozess“). Die Listen je Art bleiben (WORKFLOWS §5 „Einordnung“).
    6. **App-Paket (Leitplanke 8, MASKS Leitplanke 7):** Teil `automation_groups` (Schlüssel, Name, Beschreibung,
       Reihenfolge) und Attribut `group` an einer Automatisierung, beide mit dem Teil „automations“. Prüfen, Installieren,
       Kopieren (neue Schlüssel, `group` mitgezogen), Vergleich und Aktualisieren (Objektart `automation_group`, vor den
       Automatisierungen). Ein Paket mit Gruppen verlangt `saft_min` 0.19.0. Die Musikschule (1.15) bringt
       „Fakturierung“ und „Zahlungen“.
    7. **Gruppenrecht offen für W4:** Ob ein Startrecht je Gruppe zum Recht je Definition hinzukommt oder es entziehen
       kann (WORKFLOWS Frage 5), entscheidet W4; `canStart` bleibt die eine Stelle, an der es dazukommt.
    *Warum:* Viele Läufe und Prozesse brauchen eine Ordnung nach Thema statt nach Technik; die Seite beantwortet „was
    kann ich starten“ und „wo muss ich handeln“, ohne die Listen zu ersetzen. Als Baustein bleibt sie für Dashboard und
    Startseite verwendbar.
    *Folge:* Neue Klassen `ProcessGroup`, `ProcessGroupPolicy`, `ProcessGroupResource`, `ProcessGroupSelect`,
    `App\Processes\Overview\*`, `AutomationPage`, `AutomationStartWidget`, `AutomationMonitor`; Migrationen 169 und
    170; `lang/*/automation.php`. Keine neue Lesestelle, kein neues Recht, keine neue `.env`-Variable, Plugin-API
    unverändert.
108. **Startrecht je Gruppe, Pflege von beiden Seiten, Matrix „Wer darf was“**
    (16.12.2026, B-273/W4, EdElling/SAFT-XT-planung#299, WORKFLOWS.md §6; WORKFLOWS.md §9 Leitplanken 7, 8, 9 und 12,
    CONFIG_PERSPECTIVE.md §8 Leitplanken 2, 3, 4 und 7, MASKS.md §11 Leitplanken 6 und 7; Nachtrag zu Nr. 60, 90, 97,
    98 und 107). Entschieden (Go 16.12.2026) und umgesetzt:
    1. **Additiv (WORKFLOWS Frage 5):** Eine Person darf einen Lauf oder Prozess starten, wenn sie *Prozesse: verwalten*
       hat, das Recht je Definition `processes.run.<key>` oder das Recht ihrer Gruppe `processes.group.<uuid>` – je in
       der App der Definition (Nr. 60). Eine Definition kann das geerbte Recht nicht entziehen. Entschieden wird nur in
       `ProcessPermissions::canStart`/`canStartForRecord` über `startSource()` (`StartSource::Manage`, `Direct`,
       `Group`); Kacheln, Listen, Dashboard, Start am Datensatz und Werkzeuge des Assistenten fragen weiter diese Stelle.
       Persönliche Definitionen bleiben bei `owns`.
    2. **Schlüssel des Gruppenrechts ist die UUID der Gruppe,** nicht der Name: Umbenennen ändert das Recht nicht, die
       Bezeichnung im Rollenformular („Gruppe starten: <Name>“) folgt dem Namen. `ProcessGroup::saved` legt das Recht an,
       `deleted` entfernt es samt Zuordnung an Rollen; die Rückfrage beim Löschen nennt die betroffenen Rollen. Eine
       Migration (171) legt das Recht für vorhandene Gruppen an. `ProcessGroupKeys` (scoped) hält die UUIDs je Request,
       damit die Zahl der Abfragen fest bleibt.
    3. **Pflege von beiden Seiten:** Das Feld „Starten dürfen: Rollen“ (`StartRolesField`) steht in den Formularen
       „Lauf“, „Prozess“ (Recht je Definition) und „Gruppe“ (Gruppenrecht). Es schreibt dieselben Rechte wie das
       Rollenformular, über `StartRoles::sync()`: nur Rollen der App, nur mit *Rollen: bearbeiten*, nur was
       `GrantablePermissions` erlaubt (das Gruppenrecht nur für Gruppen derselben App), danach `ApprovalWatch::role()`.
       Ohne *Rollen: bearbeiten* zeigt das Formular die Rollen nur als Text. Lauf und Prozess nennen darunter die Rollen,
       die über die Gruppe dürfen. Persönliche Definitionen haben das Feld nicht.
    4. **Matrix „Wer darf was“** (`AutomationRights`, Seite `AutomationRightsPage`, Slug `automation/rights`, Knopf auf
       *Automatisierung › Übersicht*): je App Zeilen nach Gruppen, „Weitere“ und „Knöpfe an Datensätzen“, Spalten
       Rollen der App. Eine Zelle zeigt das Startrecht unterscheidbar (je Definition, über die Gruppe, über *Prozesse:
       verwalten*) und die Zuständigkeit in Aufgaben (`human … to.role`, `ProcessFormat::taskRoles()`); daneben die
       deklarierte Wirkung der freigegebenen Version. Nur zum Lesen; geprüft wird weiter über „Ansicht als Rolle“.
       Sichtbar mit *Prozesse: verwalten*, *Prozesse: überwachen* oder *Rollen: anzeigen* in der App. Profile und direkt
       vergebene Rechte stehen nicht in der Matrix (Fussnote). Feste Zahl von Abfragen.
    5. **Regeln ohne Gruppe (WORKFLOWS Frage 4):** Regeln bekommen keine Gruppe; Regeln mit Knopf erscheinen in der
       Matrix im eigenen Abschnitt „Knöpfe an Datensätzen“, Regeln ohne Knopf gar nicht (sie hat niemand zu starten).
    6. **App-Paket (Leitplanke 8, MASKS Leitplanke 7):** Das Gruppenrecht reist in den Rechten der Rollen mit
       (`processes.group.<key>`, Liste sortiert). Der Prüfer verlangt eine Gruppe des Pakets; der Export lässt Rechte
       fremder Gruppen weg; eine Kopie zieht das Recht auf die neuen Gruppenschlüssel nach; das Entfernen einer App
       löscht ihre Gruppen samt Recht. Musikschule 1.16 vergibt die Startrechte der Rolle „Musikschule“ über die Gruppen
       „Fakturierung“ und „Zahlungen“, nur „Wiedervorlage an mich“ bleibt je Definition; `saft_min` bleibt 0.19.0. Den
       Vergleich der Rechte im Änderungsplan (Rechte einer vorhandenen Rolle) bringt B-294 (#295).
    7. **Wirkung lesbar:** Die Bezeichnung einer Wirkung fällt auf die Bezeichnung des Befehls im `CommandRegistry`
       zurück, wenn `processes.ui.commands.*` keine eigene hat (vorher stand der technische Name).
    *Warum:* Bei vielen Definitionen wird das Recht je Definition unübersichtlich; ein additives Gruppenrecht hält die
    Prüfung einfach (keine Verneinung, keine Reihenfolge) und bleibt an einer Stelle. Die Pflege am Objekt spart den Weg
    über das Rollenformular, ohne ein zweites Rechtesystem zu bauen; die Matrix macht sichtbar, was sonst über viele
    Rollen verteilt ist.
    *Folge:* Neue Klassen `StartSource`, `StartRoles`, `ProcessGroupKeys`, `StartRolesField`,
    `App\Processes\Overview\AutomationRights`, `AutomationRightsPage`; Migration 171; `lang/*/automation.php`. Neues
    Recht je Gruppe (`processes.group.<uuid>`, app-bezogen über das Präfix `processes.`), keine neue Lesestelle, keine
    neue `.env`-Variable, Plugin-API unverändert.
109. **`app.saft_min` aus einer Tabelle Bestandteil → Fassung** (17.12.2026, B-293, EdElling/SAFT-XT-planung#294;
     WORKFLOWS.md §9 Leitplanken 7 und 8, CONFIG_PERSPECTIVE.md §8 Leitplanke 7, MASKS.md §11 Leitplanke 7; Nachtrag zu
     Nr. 40, 97, 103 bis 108). Entschieden (Go 17.12.2026) und umgesetzt:
     1. **Eine Tabelle an einer Stelle:** `App\Apps\Definition\SaftMinimum::SINCE` nennt je Bestandteil die
        SAFT-Fassung, die ihn einführte. `saft_min` ist die höchste Fassung der verwendeten Bestandteile; ohne solche
        fehlt die Angabe wie bisher. Die einzelnen Konstanten `AppDefinition::SAFT_MIN_*` und ihre if-Abfragen entfallen.
     2. **Regel für künftige Bestandteile:** Einen Eintrag bekommt jeder Bestandteil von `saft-app/1` oder
        `saft-process/1`, den eine ältere Fassung ablehnt **oder missversteht** (stillschweigend übergeht). Was beim
        Export wegfällt (`to.users`, B-262; Herkunft eines Musters, Nr. 106), braucht keinen.
     3. **Erkannt an der Struktur, nicht im Text:** `SaftMinimum::features()` liest die fertige Definition (Feldtyp
        `user`, `row_access` mit `me()`/`has_role()`, `automations`, `automation_groups`, `form` im Ziel eines
        Menüeintrags); Bestandteile eines Prozessdokuments meldet `ProcessFormat::features()` – auch in verschachtelten
        Blöcken und in den Eingaben einer Aufgabe.
     4. **Stand v0.19.0:** `trigger.manual`, Parameterart `person` und Auswahlliste `options`/`options_of` (W1, B-236),
        Aufgabenart `confirm` (W2), Gruppen samt Gruppenrecht (W3/W4) und – Nutzerentscheid – das Formular einer
        Ansicht (`form`/`read_only`, B-265): v0.18.0 übergeht diese Schlüssel und machte die Ansicht schreibbar.
     5. **Was diese Installation versteht:** `SaftMinimum::understood()` ist das Maximum aus `saft.version` und der
        Tabelle, damit die eigene Fassung ihr Paket auch vor dem Nachführen von `saft.version` zum Release annimmt.
        Ein höheres `saft_min` lehnt der Validator ab (`apps.definition.errors.saft_min`); Installieren und
        Aktualisieren zeigen das schon heute als Hinderungsgrund ohne Schritte – keine neue Meldung.
     *Warum:* Jeder neue Bestandteil musste bisher an zwei Stellen (Export und `understoodVersion()`) von Hand
     nachgetragen werden; vergessene Bestandteile führten dazu, dass ältere Installationen Automatisierungen ablehnten
     oder Einschränkungen verloren. Eine Tabelle macht die Regel prüfbar.
     *Folge:* Neue Klasse `SaftMinimum`, `ProcessFormat::features()`; Musikschule 1.16 bleibt auf 0.19.0 (Gruppen).
     Keine Migration, kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable, keine GUI-Änderung,
     Plugin-API unverändert.
110. **Eine Aufgabe nennt ihren Datensatz mit `record`; er hat Vorrang vor dem Datensatz der Stelle** (17.12.2026,
     B-298/E1, EdElling/SAFT-XT-planung#302, Etappe 1 von #301; WORKFLOWS.md §9 Leitplanke 12, CONFIG_PERSPECTIVE.md §8,
     MASKS.md §11 Leitplanke 7, BUSINESS_PROCESSES.md Abschnitt 12; Nachtrag zu Nr. 88 und 109). Entschieden (Go
     17.12.2026) und umgesetzt:
     1. **Schlüssel `record`** am Block `human` und am Befehl `task.create`, in Läufen und Prozessen: ein Ausdruck wie
        bei `wait` und `call` (`param(x)` mit Art „Datensatz“ oder `@name` eines früheren Schritts); die Tabelle ergibt
        sich aus dem Ausdruck, ein eigener Schlüssel `table` entfällt. `to` bleibt ein Objekt (Leitplanke 12). Regeln
        kennen weder Parameter noch Variablen und lehnen `record` als unbekannten Schlüssel ab; dort bleibt die Aufgabe
        beim Datensatz der Regel.
     2. **Vorrang:** `record` gilt vor dem Treffer bzw. dem Datensatz des Prozesses (`ProcessFlow::taskRecord()`, eine
        Stelle für `human` und `task.create`). Ist der Ausdruck zur Laufzeit leer (optionaler Parameter), entsteht die
        Aufgabe ohne Datensatz; das Stück scheitert nicht, denn der Datensatz ist nur ein Link.
     3. **Rechte an einer Stelle:** Sichtbarkeit und Link prüfen wie bisher Leserecht und Zeilenrecht über
        `HumanTasks::recordLabel()` (`RecordChoices::labelOf()`); keine neue Lesestelle. Fest gewählte Personen
        (`to.users`, Nr. 105) müssen die Tabelle des Datensatzes der Aufgabe sehen, im Prüfer (Warnung
        `recipient_gone`) wie beim Anlegen.
     4. **Prüfer:** Liefert der Ausdruck keinen Datensatz einer Tabelle, ist das ein Fehler an `….record`
        (`invalid_value`).
     5. **Oberfläche:** Im Blockeditor das Feld „Zu welchem Datensatz“ an „Aufgabe für Menschen“ und „Aufgabe an …“
        (Auswahl aus Parametern „Datensatz“ und `@name`, leer = Datensatz der Stelle); die Zusammenfassung hängt „Zum
        Datensatz …“ an. Auf der Seite einer Aufgabe steht der Datensatz als erkennbarer Link unter dem Text und öffnet
        sich in einem neuen Tab, damit die Aufgabe zum Weitermachen offen bleibt. Die Bezeichnung eines Schritts im
        Blockeditor ist bis 160 Zeichen lang (vorher 80).
     6. **Assistenten:** Der Daten-Assistent (einmalige Prozesse) und der Assistent für Prozesse setzen `record`, wenn
        eine Aufgabe einen bestimmten Datensatz betrifft (Systemtext, Beschreibung von `draft_step`).
     7. **`saft_min` (Nr. 109):** Bestandteil `task_record` → 0.19.0, erkannt in `ProcessFormat::features()`; v0.18.0
        lehnt den Schlüssel ab.
     *Warum:* Aufgaben aus einmaligen Prozessen nannten den Datensatz nur im Titel; wer sie bearbeitet, musste ihn
     suchen, obwohl das Ergebnis oft eine Änderung an ihm verlangt. Ein Ausdruck wie bei `wait` und `call` hält eine
     Schreibweise für „welcher Datensatz“.
     *Folge:* `ProcessFormat::HUMAN_KEYS`/`TASK_KEYS` mit `record`, `ProcessFlow::taskRecord()`. Keine Migration, kein
     neues Recht, keine neue Lesestelle, keine neue `.env`-Variable; Plugin-API unverändert (das Prozessformat steht
     nicht im ApiManifest, `task.create` kannte `record` schon). Daten bei der Aufgabe zeigen oder ändern bleibt
     Etappe 2 von #301 (zuerst Konzept, Station „Aufgabe“ der Vorgänge nicht vorwegnehmen).
111. **Schritt „Automatisierung“ in „App gestalten“: Kopien der Muster und Gruppen, inaktiv und ohne Freigabe; Pläne der
     Schritte vom aktuellen Stand aus** (17.12.2026, B-051 P6b.3a, EdElling/SAFT-XT-planung#305, Etappe 1 von #285;
     APPS.md §7.1.3, PROCESSES.md §15; WORKFLOWS.md §9 Leitplanken 8 und 11, CONFIG_PERSPECTIVE.md §8, MASKS.md §11
     Leitplanke 7, BUSINESS_PROCESSES.md Abschnitt 12; Nachtrag zu Nr. 71, 97, 106 und 107). Entschieden (Go 17.12.2026,
     alle Empfehlungen) und umgesetzt:
     1. **Schritt 6 „Automatisierung“** nach *Rollen* und vor *Dokumentvorlagen* (`AutomationStep`,
        `AppAutomationProfile`), als Eintrag in `DesignSteps::STEPS`/`PROFILES` wie die übrigen (Nr. 71). Recht wie von
        Hand: `processes.manage` (dazu `assistant.design`). Höchstens 12 Einträge je Vorschlag.
     2. **Kopien der Muster** (Nr. 106, Werkzeug `pattern_set`): Muster, Tabelle der App (aktiv, nicht angebunden),
        zuständig Rolle der App, Person beim Start oder startende Person, Frist 1 bis 365 Tage, Gruppe und eine kurze
        Beschreibung des Assistenten in der Sprache der Person. Das Dokument baut `ProcessPatterns::document()`, der
        `ProcessValidator` prüft es; Fehler sind Probleme des Entwurfs. Name aus dem Muster (mit „(2)“, wenn es schon
        Kopien gibt), fachlicher Schlüssel `<muster>_<tabelle>`, frei gemacht wie beim Kopieren von Hand.
     3. **Herkunft nach dem Anwenden:** `pattern` und `pattern_version` setzt `DesignsAutomations::applied()` an den
        neu angelegten Definitionen; das Format `saft-app/1` bleibt unverändert (kein neuer Bestandteil, `saft_min`
        unberührt).
     4. **Gruppen** (Nr. 107, Werkzeug `group_set`): neu, oder eine vorhandene über ihren Namen in irgendeiner Sprache:
        umbenennen, Beschreibung, Reihenfolge, und vorhandene Läufe und Prozesse per fachlichem Schlüssel hineinlegen.
        Regeln haben keine Gruppe. Neue und umbenannte Gruppen sowie die Beschreibungen der Kopien übersetzt
        `AppPartAssistant` beim Anwenden (`DraftTranslator`); scheitert die Übersetzung, steht der Text der Person in
        allen Sprachen.
     5. **Nur zugelassene Planschritte** (`allows()`): `automation` nur anlegen oder als einzige Änderung die Gruppe;
        `automation_group` anlegen oder Name, Beschreibung, Reihenfolge ändern. Nie freigeben, aktivieren,
        deaktivieren, löschen, den Inhalt vorhandener Regeln, Läufe und Prozesse ändern oder Startrechte vergeben;
        das bleibt der Person auf der Seite des Prozesses bzw. im Rollenformular.
     6. **Stand mit Automatisierungen:** Ein Schritt, der `DesignsAutomations` ist, baut die Definition der App mit
        allen Teilen und den Automatisierungen in ihrer **neuesten** Version (`DefinitionAutomations::export(latest)`,
        wie beim Aktualisieren, Nr. 97 Punkt 6); die übrigen Schritte bleiben bei `designParts()` (Nr. 97 Punkt 7).
     7. **Plan vom aktuellen Stand aus:** Die Schritte nach dem Datenmodell rechnen mit
        `ChangePlanner::plan(…, fromCurrent: true)`: Ausgangsstand ist der aktuelle Stand statt der Grundlage des
        Pakets. Sonst galt ein lokal geänderter Wert, den der Schritt auf den Wert des Pakets zurücksetzt (z. B. ein
        Prozess zurück in seine Gruppe des Pakets), als lokale Anpassung und fiel aus dem Plan.
     8. **Vorschau:** Jede Zeile nennt die Art (Lauf, Prozess), bei Kopien die Eckdaten (Start, zuständig, Frist,
        Gruppe, „inaktiv, ohne Freigabe“) und aufklappbar „Was der Prozess tut“ in Sätzen aus `ProcessSummary::lines()`.
        Der Plan nennt Name und Art, bei gleichen Namen zusätzlich den fachlichen Schlüssel.
     9. **Sprache der Anweisung:** Das Recht „Prozesse: verwalten“ und das Wort „freigeben“ stehen in der Sprache der
        Person in der Anweisung, damit der Assistent sie so nennt wie die Oberfläche; bei einer allgemeinen Frage
        schlägt er zuerst Muster je Tabelle vor und lässt wählen (Nr. 71 Punkt 8).
     *Warum:* Muster und Gruppen sind fertige, geprüfte Bausteine; der Assistent wählt nur Tabelle, Zuständige und
     Gruppe, statt Prozesse frei zu schreiben, und nichts wird ohne die Person wirksam (Nr. 49). Der Plan vom aktuellen
     Stand aus zeigt, was der Schritt wirklich ändert; die Grundlage des Pakets bleibt dem Aktualisieren vorbehalten.
     *Folge:* Neue Klassen `AutomationStep`, `DesignsAutomations`, `AppAutomationProfile` und die Werkzeuge
     `pattern_set`, `pattern_remove`, `group_set`, `group_remove`; `ChangePlanner::plan()` mit `fromCurrent`,
     `DraftTranslator` übersetzt Gruppen und Beschreibungen der Automatisierungen. Keine Migration, kein neues Recht,
     keine neue Lesestelle, keine neue `.env`-Variable, Plugin-API unverändert. Offen: Regeln, Läufe und Prozesse aus
     Worten und Startrechte je Rolle in diesem Schritt (P6b.3b, B-302, EdElling/SAFT-XT-planung#306).
     *Nachtrag* (17.12.2026, Nr. 112): Punkt 5 gilt mit zwei Erweiterungen: neue Regeln, Läufe und Prozesse aus Worten
     und bei Rollen hinzugefügte Startrechte.
112. **Schritt „Automatisierung“: Regeln, Läufe und Prozesse aus Worten im offenen Stück, Startrechte je Rolle nur
     hinzufügen** (17.12.2026, B-051 P6b.3b, EdElling/SAFT-XT-planung#306, Etappe 2 von #285; APPS.md §7.1.3,
     PROCESSES.md §15; WORKFLOWS.md §9 Leitplanken 1, 3, 7, 8, 9, 11 und 12, CONFIG_PERSPECTIVE.md §8 Leitplanken 3, 4
     und 7, MASKS.md §11 Leitplanken 4, 6 und 7, BUSINESS_PROCESSES.md Abschnitt 12 Punkte 3 und 5; Nachtrag zu Nr. 60,
     69, 81, 100, 108 und 111). Entschieden (Go 17.12.2026, alle Empfehlungen) und umgesetzt:
     1. **Ein offenes Stück („Werkbank“):** `automation_open` öffnet eine neue Regel, einen Lauf oder Prozess oder einen
        Eintrag des Entwurfs; das Stück steht im Entwurf der Sitzung unter `piece`. Solange es offen ist, arbeiten die
        **vorhandenen Entwurfswerkzeuge** der Formular-Assistenten daran (Regeln `rule_trigger`, `rule_step`,
        `rule_check`, Nr. 81; Läufe `draft_select`, `draft_params`, `draft_step`, `draft_check`, Nr. 69; Prozesse
        `draft_trigger`, `draft_params`, `draft_step`, `draft_check`, `app_objects`, Nr. 100; dazu `validate`).
        `RunProposal` und `RuleDraft` lesen und schreiben ihren Entwurf dann im Stück. Die Werkzeuge fragen
        `AgentContext::draftKind()`; `AgentContext::of()` liest die Art des offenen Stücks, damit die nächste Anfrage
        genau die Werkzeuge dieser Art bekommt.
     2. **Eine Textquelle für die Formate:** Die Beschreibung von Regel, Lauf und Prozess steht als statische Methoden in
        `RuleFormProfile`, `ProcessFormProfile` und `FlowFormProfile`; die Formular-Assistenten und der Schritt nutzen
        dieselben Zeilen (die Anweisungen der Formular-Assistenten sind Zeichen für Zeichen unverändert). Alle drei
        Formate stehen im gecachten Teil der Anweisung des Schritts, das offene Stück ungecacht beim Entwurf.
     3. **Übernehmen geprüft:** `automation_take` prüft wie die Seite der Definition (`RunProposal::formCheck`,
        `RuleDraft::formCheck`, also `ProcessValidator` mit abgeleiteter Wirkung); Fehler halten an, Hinweise gehen mit.
        Der fachliche Schlüssel entsteht aus dem Namen (in der Sprache der Person umschrieben, frei in der Installation).
        `merge()` prüft den Eintrag noch einmal mit demselben Prüfer.
     4. **Eintrag** `{type: rule|run|process, name, definition, group}` wird zur Automatisierung im Teil `automations`:
        neu, inaktiv, ohne Freigabe (Nr. 49, 97), Herkunft „aus Worten“ nur bis zum Anwenden. Nicht möglich und als
        Problem gemeldet: ein vorhandener Schlüssel (Vorhandenes ändert der Schritt nicht, Punkt 5 von Nr. 111 bleibt),
        fest gewählte Personen `to.users` (reisen nicht, Nr. 105), eine Gruppe an einer Regel, ein `call` ausserhalb der
        Definitionen der App. Name und Beschreibung stehen in der Sprache der Person; `DraftTranslator` übersetzt sie
        beim Anwenden.
     5. **Startrechte** `{type: start_right, role, automation | group}`: `processes.run.<key>` für einen Lauf, Prozess
        oder eine Regel mit Knopf, auch für eine neue im Entwurf, oder `processes.group.<uuid>` für eine Gruppe. `merge()`
        ergänzt das Recht in den Rechten der Rolle in der Definition, sortiert und ohne Doppel (B-294).
     6. **Nur mit *Rollen: bearbeiten*** (`StartRoles::grantable()`, Nr. 108): Ohne dieses Recht fehlen die Werkzeuge
        `start_right_set`/`start_right_remove`, und ein solcher Eintrag ist ein Problem. Beim Vorschlag: nur Rollen der
        App, ein vorhandenes Ziel nur über `GrantablePermissions` (Nr. 60). Beim Anwenden (`authorize()`): *Rollen:
        bearbeiten* und jedes hinzugefügte Recht über `GrantablePermissions`, ausser es gehört zu einer Definition oder
        Gruppe, die derselbe Plan anlegt (der Ausführer legt Automatisierungen vor den Rollen an).
     7. **`allows()` bleibt eng:** Bei Rollen nur eine Änderung, deren einziges Attribut `permissions` ist und die nur
        Rechte mit `processes.run.` oder `processes.group.` hinzufügt; nichts entfernen, keine Rolle anlegen, kein anderes
        Recht. Entfernen bleibt Matrix, Rollenformular und „Starten dürfen“.
     8. **Zustand als Hinweis** (Lehre B-262): Hat die Rolle das Recht schon, entsteht kein Planschritt; hat sie keine
        Mitglieder, sagt es die Zeile. Beides hält den Vorschlag nicht an.
     9. **Grenzen:** höchstens 12 Einträge, davon höchstens 3 Regeln, Läufe und Prozesse aus Worten. Ein Startrecht gibt
        nichts frei; eine neue Definition startet erst nach der Freigabe.
     *Warum:* Dieselben Werkzeuge und Prüfer wie auf den Seiten der Definitionen halten Format und Regeln an einer Stelle;
     ein Stück auf einmal hält Werkzeugliste und Anweisung klein. Startrechte sind Rechte an Rollen: Sie folgen denselben
     Grenzen wie das Rollenformular und „Starten dürfen“ und werden beim Anwenden noch einmal geprüft.
     *Folge:* Neue Werkzeuge `automation_open`, `automation_take`, `automation_remove`, `start_right_set`,
     `start_right_remove`; `AgentContext::draftKind()`; Formate als statische Methoden der drei Formular-Profile.
     `saft-app/1` unverändert (Regeln, Läufe, Prozesse und Startrechte gab es schon; kein Eintrag in
     `SaftMinimum::SINCE`). Keine Migration, kein neues Recht, keine neue Lesestelle, keine neue `.env`-Variable,
     Plugin-API unverändert.
     *Nachtrag (30.12.2026, B-304, EdElling/SAFT-XT-planung#308):* Zu Punkt 3: Nennt die Person einen Schlüssel,
     übergibt ihn der Assistent als `key` an `automation_take`. Er gilt, wenn er wie im Formular der Definition gültig
     und in der Installation und im Entwurf frei ist; sonst bleibt es beim Schlüssel aus dem Namen (bzw. beim
     bisherigen des Eintrags), und `key_problem` nennt den Grund. Ein Eintrag des Entwurfs lässt sich so auch später
     umbenennen; Startrechte und Gruppen des Entwurfs ziehen mit. Schlüssel angelegter Definitionen bleiben fest.
113. **Empfänger nur mit Sicht auf den Datensatz, für jede Empfängerart; wer keine hat, entfällt ohne Fehler**
     (30.12.2026, B-291, EdElling/SAFT-XT-planung#291, RULES.md §6; löst Punkt 3 von Nr. 105 ab, Nachtrag zu Nr. 88 und
     91). Entschieden (Go 30.12.2026) und umgesetzt:
     1. **Eine Prüfung für alle:** startende bzw. auslösende Person, Rolle, Person aus Feld und bestimmte Personen, in
        Regeln, Läufen und Prozessen. Geprüft wird als die Empfängerin: Leserecht auf die Tabelle und Zeilenrechte, mit
        ihren echten Rollen auch unter „Ansicht als Rolle“.
     2. **Welche Datensätze:** der Treffer, der Datensatz des Prozesses bzw. der auslösende, dazu jeder, den Titel oder
        Text über `param(x).feld` oder `@name.feld` nennt. Ohne Datensatz keine Prüfung. Ein Datensatz im Papierkorb
        zählt mit; einen endgültig gelöschten sieht nur, wer nicht eingeschränkt ist.
     3. **Niemand übrig ist kein Fehler:** `notify` und `mail` geben `withheld` (Anzahl, ohne Namen) aus. Ein Fehler von
        `mail` hielte in einer Regel das Speichern auf. Das Protokoll eines Laufs und der Probelauf einer Regel zeigen
        die Zahl; Regeln führen im Betrieb kein Protokoll je Aktion, das bleibt so.
     4. **Aufgaben entstehen immer.** Für sie zählt nur ihr eigener Datensatz, weil er schon entscheidet, wer sie sieht
        (Nr. 88). Glocke und Erinnerung gehen an Zugewiesene mit Sicht; sieht ihn niemand, an die Verwaltung der
        Prozesse. Ist gar niemand zugewiesen, gilt Nr. 115.
     5. **Nicht geprüft:** freie Adressen, Werte verknüpfter Datensätze und Zusammenfassungen im Text, Anhänge und
        Aufrufe von Plugins über `Saft::command()`.
     *Warum:* Titel und Text tragen Werte über Platzhalter; bisher konnten sie Personen erreichen, denen die
     Zeilenrechte den Datensatz verwehren. Eine Prüfung nur für einzelne Empfängerarten wäre uneinheitlich.
     *Folge:* Bestehende Definitionen können weniger Personen erreichen. Neue Klasse `App\Processes\RecipientSight`
     (Lesestelle scope person), `CommandContext::$about`, `ProcessExpressions::recordsIn()`,
     `ProcessScope::recordBehind()`. Eine Abfrage je Person und Datensatz nur, wenn ihre Rollen die Tabelle
     einschränken. Keine Migration, kein neues Recht, keine neue `.env`-Variable, Plugin-API unverändert.
114. **Nutzungen einer Person als fest gewählter Empfänger: zeigen und hinweisen, nichts sperren** (31.12.2026, B-292,
     EdElling/SAFT-XT-planung#292, RULES.md §6; CONFIG_PERSPECTIVE.md §8 Leitplanken 3 und 7, WORKFLOWS.md §9
     Leitplanke 7; Nachtrag zu Nr. 98 und 105). Entschieden (Go 30.12.2026) und umgesetzt:
     1. **Reiter „Verwendet in“ am Benutzer:** Regeln, Läufe und Prozesse für alle, die die Person über `to.users`
        nennen, auch Entwürfe und Versionen mit offenen Instanzen; mit Befehl, „einziger Empfänger“ und „bekommt
        nichts“. Persönliche Definitionen nennen niemanden fest und zählen nicht.
     2. **Hinweis vor dem Wegfall:** beim Ausschalten von „Aktiv“, beim Löschen (einzeln und mehrfach), beim
        endgültigen Löschen und beim Entfernen aus einer Rolle, dort nur, wenn die Person danach wirklich wegfällt.
        Geänderte Rollen im Benutzerformular meldet SAFT nach dem Speichern. Er sagte auch, wenn eine Regel danach das
        Speichern aufhält; das entfällt mit Nr. 115.
     3. **Keine Sperre:** Ein Austritt darf nicht an einem Ablauf scheitern, den die Benutzerverwaltung nicht ändern
        darf.
     4. **Name und Link nur mit Recht:** *Prozesse: verwalten* der App, bei Läufen und Prozessen auch *überwachen*.
        Sonst App und Anzahl. Der Reiter „Mitglieder“ einer Rolle nennt nur Abläufe der eigenen App.
     5. **Erhebung bei Bedarf** aus den Dokumenten, wie Nr. 98, kein zweites Verzeichnis: Die Prüfer melden Bausteine mit
        `to.users`; gelesen werden nur Dokumente, die eine der Personen enthalten.
     *Warum:* Der Wegfall ist seit Nr. 105 ein Hinweis im Prüfergebnis der Definition; wer das Konto bearbeitet, sah ihn
     nicht.
     *Folge:* Neue Klassen `PersonUsage`, `PersonPlace`, `PersonUsageHint`, `AutomationText`,
     `PersonUsagesRelationManager`; `ProcessUsages::ofPeople()`, `ProcessReferences::people()`,
     `ProcessPermissions::seesPersonUsage()`. Namen von Konten im Papierkorb bleiben in Hinweis und Auswahl lesbar. Keine
     Migration, kein neues Recht, keine neue `.env`-Variable, Plugin-API unverändert. Folge-Issues: Person ersetzen
     (B-306, #310), Regel ohne Empfänger hält das Speichern auf (B-307, #311; umgesetzt, siehe Nr. 115), persönliche Regeln und Läufe beim Löschen
     (B-308, #312).
115. **Kein Empfänger mehr hält nichts auf: Nachrichten und E-Mails entfallen, Aufgaben entstehen trotzdem, die Verwaltung
     erfährt es** (31.12.2026, B-307, EdElling/SAFT-XT-planung#311, RULES.md §6; WORKFLOWS.md §9 Leitplanken 7 und 12,
     CONFIG_PERSPECTIVE.md §8 Leitplanken 1 und 7; löst Nr. 88 Punkt 3 und Nr. 105 Punkt 4 im Fall „niemand übrig“ ab,
     Nachtrag zu Nr. 91, 113 und 114). Entschieden (Go 31.12.2026) und umgesetzt:
     1. **Für alle Empfängerarten**, in Regeln, Läufen und Prozessen: weggefallene feste Personen, eine leere Rolle, ein
        leeres Personenfeld.
     2. **`notify` und `mail` entfallen ohne Fehler** mit `recipients: 0`. Nicht als `withheld`: Das heisst „darf den
        Datensatz nicht sehen“ und wäre hier falsch. Protokoll und Probelauf sagen „Es gibt keinen Empfänger“.
     3. **Aufgaben (`human`, `task.create`) entstehen immer**, ohne Zugewiesene mit der Glocke „Aufgabe ohne Empfänger“ an
        die Verwaltung der Prozesse, die sie erledigen kann. Eine Instanz behält ihre Version; eine weggefallene Person
        liesse sich dort nicht ersetzen, ein Fehler wäre endgültig. Bei einer Rolle sieht sie, wer die Rolle später
        bekommt.
     4. **Wer es erfährt:** Bei `notify` und `mail` läutet es bei der Verwaltung, wenn die Definition eine Rolle oder feste
        Personen nennt, nach dem Commit und je Baustein höchstens einmal in 24 Stunden. Ein leeres Feld (Person, Adresse)
        ist ein Fall der Daten und meldet nichts. Einmalige Instanzen des Assistenten haben keine Definition; dort zeigt
        es das Protokoll.
     5. **Fehler bleiben:** eine ungültige Adresse; in Läufen und Prozessen eine E-Mail, die nur eine leere Adresse nennt
        (der Treffer bleibt so im Protokoll sichtbar), in Regeln entfällt sie; direkte Aufrufe über `Saft::command()`.
     6. **Hinweise am Benutzer (Nr. 114):** Der Satz, dass Datensätze sich nicht mehr speichern lassen, und
        `PersonPlace::$blocksSaving` entfallen; der Hinweis „Danach bleibt kein Empfänger“ sagt, was geschieht.
     *Warum:* Der Austritt einer Person darf weder das Speichern einer Tabelle noch laufende Prozesse anhalten. Ein stiller
     Wegfall bliebe unbemerkt; darum die Meldung an die, die den Ablauf ändern können.
     *Folge:* `CommandContext::direct()`, `ProcessStepMessage::noRecipient()`, `ProcessNotices::withoutRecipient()`,
     `HumanTasks::open(assigneeRequired:)`. Keine Migration, kein neues Recht, keine neue `.env`-Variable, Plugin-API
     unverändert. Eine dauerhafte Liste „Empfänger fehlt“ bleibt B-306 (#310).
116. **Persönliche Regeln und Läufe folgen dem Konto: im Papierkorb ruhen sie, erst das endgültige Löschen entfernt sie**
     (31.12.2026, B-308, EdElling/SAFT-XT-planung#312, RULES.md §4.1, PROCESSES.md §5.4 und §8.5; WORKFLOWS.md §9
     Leitplanke 7, CONFIG_PERSPECTIVE.md §8 Leitplanke 7; löst Nr. 82 Punkt 6 ab, Nachtrag zu Nr. 51). Entschieden (Go
     31.12.2026) und umgesetzt:
     1. **Papierkorb und inaktiv sind dasselbe:** Persönliche Regeln und Läufe ruhen, Zeitpläne werden mit Begründung
        übersprungen. Nach dem Wiederherstellen gilt alles wieder, ohne dass jemand etwas einschaltet.
     2. **Endgültig löschen** entfernt Regeln und Läufe samt Versionen und Zeitplan, bricht offene Instanzen ab und lässt
        offene Anträge „für alle“ entfallen, in einer Transaktion mit dem Konto. Instanzen, ihre Schritte und das
        Änderungsprotokoll bleiben, ebenso Kopien für alle aus einem Antrag.
     3. **Eine laufende persönliche Instanz hält an** (`paused`), wenn ihre Eigentümerin inaktiv oder gelöscht ist oder
        *Eigene Automatisierungen* verloren hat; geprüft wird vor jedem Stück. Fortsetzen kann nur sie, bis zum Verfall.
        Nach dem Warten auf eine Arbeit handelt die Instanz wieder als ihre Eigentümerin.
     4. **Hinweise vor dem Löschen, Wiederherstellen und endgültigen Löschen**, einzeln und mehrfach, nennen nur die
        Anzahl, nie Namen oder Inhalte. Gesperrt wird nichts. Wo die Eigentümerin steht, heisst sie im Papierkorb „Name
        (gelöscht)“.
     5. **Verwaiste aus früheren Fassungen** löscht Migration 172. Merkmal: keine Eigentümerin, und die geltende Version
        wurde nie freigegeben; bei Definitionen für alle setzt nur die Freigabe die geltende Version, sie sind nie
        betroffen. Hat jemand inzwischen eine neuere Version gespeichert, bleibt sie als inaktiver Entwurf.
     *Warum:* Das Löschen eines Kontos lässt sich rückgängig machen, der Verlust seiner Regeln liess es nicht. Läufe
     verhielten sich anders als Regeln und blieben nach dem endgültigen Löschen ohne Eigentümerin stehen, als wären sie
     für alle. Ohne Person gelten keine Zeilenrechte; ein persönlicher Lauf durfte darum nie ohne sie weiterarbeiten.
     *Folge:* Neue Klassen `PersonalAutomations` und `PersonalAutomationHint`, `ProcessDefinition::ownerName()`,
     `ProcessService::abandon()`, Migration 172 (nicht umkehrbar). Kein neues Recht, keine neue `.env`-Variable,
     Plugin-API unverändert. Folge-Issues: nicht geteilte Auswertungen beim endgültigen Löschen (B-309, #313), andere
     Arbeiten, die ohne Person weiterlaufen (B-310, #314).

117. **Geltung und Herkunft sind getrennt: „Einmal ausführen“ aus dem Editor ohne KI** (31.12.2026, B-275/E1,
     EdElling/SAFT-XT-planung#260, WORKFLOWS.md Abschnitt 4 und §9 Leitplanke 10, PROCESSES.md §11; Nachtrag zu Nr. 50, 65, 95 und 96).
     Entschieden (Go 31.12.2026) und umgesetzt:
     1. **Geltung und Herkunft:** Einmalig ist eine Instanz, die ihre Definition selbst trägt
        (`ProcessInstance::isAdHoc()`). Woher sie kommt, sagt die Herkunft (`fromAssistant()`): vom Assistenten
        (`assistant:<uuid>`) oder von Hand aus dem Editor (`process:<uuid>`). Alles, was am Einmaligen hängt, fragt nach
        der Geltung; nur Recht, Kennung und Texte fragen nach der Herkunft.
     2. **Recht:** „Einmal ausführen“ braucht *Eigene Automatisierungen* in der App, geprüft beim Anlegen, bei der Freigabe
        und vor jedem Stück. *Prozesse: verwalten* allein reicht nicht, das Recht des Assistenten auch nicht.
     3. **Derselbe Weg wie ein Vorschlag:** Prüfer im Modus `proposal`, Probelauf, Freigabe mit Grenzen, höchstens 24
        Stunden, Arbeit als die Person. Mitteilungen und Aufgaben gehen nur an sie selbst, E-Mails nie an Rollen, feste
        Personen oder geschriebene Adressen. Einziger Unterschied (`once`): Parameter jeder Art, weil die Person sie im
        Dialog selbst eingibt.
     4. **Aus dem Editor, ohne zu speichern:** Es gilt der Stand im Editor. `OneOffDocument` nimmt heraus, was nur eine
        gespeicherte Definition braucht (Wirkung, Zeitplan, Grenzen, Vorschau), und der Dialog nennt es. Der Editor
        bleibt offen, die Freigabe öffnet in einem neuen Tab.
     5. **Gründe an der Zeile:** Geht es so nicht, markiert der Dialog den betroffenen Satz der Zusammenfassung und nennt
        darunter Grund und Abhilfe in Worten. Die Texte des Prüfers bleiben für den Assistenten und nennen JSON.
     6. **Eine Liste:** Der Reiter heisst „Einmalig“ und enthält beide Herkünfte, mit Spalte und Filter „Herkunft“. „Art“
        nennt nur noch Lauf und Prozess. Der Zustand `proposed` heisst „Wartet auf Freigabe“.
     *Warum:* Ein einmaliger Ablauf brauchte bisher die KI, obwohl die Engine nur eine Definition braucht. Ein eigener Weg
     mit eigenen Regeln hätte dieselben Grenzen ein zweites Mal beschrieben. Das Recht folgt dem Handeln mit eigenen
     Rechten, nicht dem Verwalten fremder Abläufe.
     *Folge:* `ProcessService::proposeOnce()`, `OneOffDocument`, `RunsOnce`, `ProcessPermissions::canRunOnce()`,
     `AdHocActor::OWN_RIGHTS`, `ProcessSummary::lines(…, paths: true)`. Keine Migration, kein neues Recht, keine neue
     `.env`-Variable, Plugin-API unverändert. Geltung in allen Listen und Aufbewahrung: Nr. 118 (E2);
     persönliche Prozesse als eigenes Issue.

118. **Geltung ist überall sichtbar, einmalige Instanzen haben eine Aufbewahrungsfrist** (31.12.2026, B-275/E2,
     EdElling/SAFT-XT-planung#260, WORKFLOWS.md Abschnitt 4 und §9 Leitplanke 10, PROCESSES.md §11; Nachtrag zu Nr. 65, 87 und 117).
     Entschieden (Go 31.12.2026) und umgesetzt:
     1. **Eine Stelle für die Geltung:** `App\Processes\Validity` bestimmt einmalig, persönlich oder für alle, für Instanzen
        und Definitionen. Spalte und Filter „Geltung“ (`ValidityColumn`) stehen in der Überwachung und in den Listen von
        Läufen, Prozessen und Regeln; sie ersetzen dort die Filter „Persönliche Läufe“ und „Persönliche Regeln“.
     2. **Instanzseite:** Jede Instanz nennt Geltung und Herkunft; „Gestartet durch“ entfällt, weil es die Herkunft war.
     3. **Gelöschte Definition:** Eine Instanz, deren Definition gelöscht wurde, ist nicht einmalig, und SAFT kennt ihre
        Geltung nicht mehr. Sie heisst „Gelöschter Ablauf“, der Filter findet sie unter „Definition gelöscht“.
     4. **Aufbewahrung:** Die Aufgabenart `process_prune` löscht einmalige Instanzen beider Herkünfte: nie freigegebene 30
        Tage, ausgeführte 365 Tage nach ihrem Ende, nach einer Rücknahme ab dieser. Beide Fristen sind Parameter der Aufgabe
        und unabhängig von `activity_prune`. Ausgeliefert eingeschaltet, täglich 03:55, ohne Person.
     5. **Eine Folge nur als Ganzes:** Es zählt ihr spätestes Ende und, sobald ein Glied freigegeben war, die längere Frist.
        Offenes, Vorschläge vor der Freigabe und Instanzen, an denen eine Rücknahme arbeitet, bleiben.
     6. **Was bleibt:** geänderte Daten, Änderungsprotokoll, To-dos aus `task.create`, Unterprozesse und der daraus
        gespeicherte persönliche Lauf. Er nennt das Datum des Speicherns aus dem Protokolleintrag `saved_from`; die Karte im
        Chat sagt, dass es die Ausführung nicht mehr gibt.
     7. **Suche:** Überwachung und „Einmalig“ suchen in Name, Person und Meldung.
     *Warum:* Jede Frage an den Assistenten kann eine Instanz hinterlassen, die niemand mehr öffnet. Eine Frist an der
     Rücknahme allein hätte nie Freigegebenes ein Jahr behalten; eine Folge ohne ihren ersten Lauf liesse sich nicht mehr
     zurücknehmen. Instanzen mit Definition bleiben, weil sie zum Nachweis eines eingerichteten Ablaufs gehören.
     *Folge:* `Validity`, `ValidityColumn`, `OneOffPruner`, `ProcessPruneTask`, Migration 173 (nur die Systemaufgabe). Kein
     neues Recht, keine neue `.env`-Variable, Plugin-API unverändert. Der erste Lauf nach einem Update erfasst auch den
     Bestand (Sysadmin-Handbuch). Folge-Issue: Unterprozesse eines einmaligen Prozesses zurücknehmen (B-312, #316).

119. **Felder des Haupt-Datensatzes lesen persönliche und einmalige Abläufe mit den Rechten der Person, der Nachfilter
     einer Auswahl wie ihr Vorfilter** (01.01.2027, B-259, EdElling/SAFT-XT-planung#238, FORMULA_SPEC §16, §17; löst
     Nr. 79 Punkt 4 ein, Nachtrag zu Nr. 45, 52 und 63). Entschieden (Go 01.01.2027) und umgesetzt:
     1. **Tabellenrecht:** Handelt eine Person (persönlicher Lauf, einmalige Ausführung, Vorschlag des Assistenten), liest
        `verknüpfung.feld` nur Tabellen, die sie *sehen* darf. Sonst lehnt SAFT die Formel ab
        (`processes.errors.link_table`). Dasselbe gilt für jede Tabelle in `param(x).verknüpfung.feld`.
     2. **Nicht sichtbarer Haupt-Datensatz je Treffer:** In Werten, `if`, Platzhaltern und Empfängern scheitert der
        Treffer (`processes.link_record`), und `on_error` entscheidet wie bei jedem Fehler. Das weicht bewusst von der
        Sammeländerung ab (Nr. 45, dort leer). Eine leere Verknüpfung bleibt leer, der Papierkorb zählt mit.
     3. **In einer Auswahl gilt er als leer**, im Nachfilter wie im Vorfilter: kein Treffer, kein Fehler.
     4. **Nachfilter ohne Person:** Läufe für alle und Regeln lesen den Haupt-Datensatz ohne Zeilenrechte. Der Prüfer
        leitet `record.search` der Tabelle ab, auch in `record.update_where`, `record.create_each` und bei Kindern einer
        Regel. Zusammenfassungen über Kinder bleiben für Personen gesperrt (B-210); der Prüfer meldet sie schon beim
        Speichern.
     5. **Wann geprüft wird:** im Editor und beim Speichern, bei Start, Vorschlag und Freigabe, nach Zeitplan mit den
        Rechten der Eigentümerin und bei jedem Lesen. Die handelnde Person geht ausdrücklich an den Prüfer
        (`actor`); ohne sie, etwa bei Nutzungen und beim Umbenennen, prüft er nur den Aufbau.
     6. **Assistent:** Die verknüpfte Tabelle zählt zu `reads`. Ist sie personenbezogen, gilt ihre Schwelle (Nr. 62). Das
        Modell sieht Formel, Codes und Anzahlen, keine Werte.
     7. **Formeleditor:** Er bietet in persönlichen Läufen nur Haupt-Datensätze sichtbarer Tabellen an. Der Zusatz „folgt
        dessen Änderungen“ steht nur noch bei berechneten Feldern, weil alle übrigen Stellen den Wert einmal lesen.
     *Warum:* Ein Wert „leer“ für etwas, das die Person nur nicht sieht, würde ein Feld leeren oder den falschen Zweig
     nehmen; in einer Auswahl trifft er dagegen nur weniger. Der Nachfilter las bisher mit den Rechten der gerade
     angemeldeten Person, auch in Regeln: Dieselbe Regel traf je nach speichernder Person andere Datensätze.
     *Folge:* Bereits freigegebene Läufe und Regeln, deren Nachfilter einen Haupt-Datensatz liest, brauchen
     `record.search` in der Wirkung und eine neue Freigabe. `ProcessScope` (`actor`, `sees()`, `assertSees()`),
     `BulkFormula::masters()` mit `asPerson` und je einer Lesestelle `person` und `system`. Kein Eintrag in
     `SaftMinimum`: Am Aufbau allein ist ein solcher Nachfilter nicht zu erkennen; eine ältere Version meldet ihn beim
     Einspielen als Prüfhinweis. Keine Migration, kein neues Recht, keine neue `.env`-Variable, Plugin-API unverändert.
     Offen: Lesen von Kind-Tabellen in Zusammenfassungen als Wirkung ableiten (B-313, #317).

120. **Das Ablaufbild ist die Zusammenfassung als Bild, sein Stand kommt aus Protokoll und Position** (01.01.2027, B-287,
     EdElling/SAFT-XT-planung#286, WORKFLOWS §5; Nachtrag zu Nr. 99 und 107). Entschieden (Go und GUI-Abnahme
     01.01.2027) und umgesetzt:
     1. **Ein Wortlaut:** `ProcessSummary::tree()` liefert den Blockbaum mit Sätzen; die Zeilen der Zusammenfassung
        entstehen aus demselben Baum. Das Bild hat keine eigenen Sätze, nur Beschriftungen wie „Ja“, „Nein“ und Zustände.
     2. **HTML und CSS vom Server**, kein mermaid, kein JavaScript. Der Baum ohne Sprünge braucht kein Layoutprogramm, und
        die Sätze bleiben lesbar, umbrechbar und für Vorleseprogramme zugänglich.
     3. **Wo:** Ansicht und Bearbeiten von Läufen und Prozessen, eingeklappt unter der Zusammenfassung, beim Bearbeiten nach
        dem Stand im Editor; auf der Instanzseite offen über dem Protokoll. Nicht im Startdialog, in Vorschlägen und bei
        Regeln: Dort genügen die Sätze. Ein noch nicht freigegebener Vorschlag hat nichts durchlaufen und zeigt kein Bild.
     4. **Stand je Schritt:** die letzte Zeile des Protokolls, in einer Wiederholung nur die des letzten Durchgangs; Fehler
        früherer Versuche zählen nicht mehr. Den aktuellen Schritt nennt die Position. Den gescheiterten nennt das
        Protokoll, weil die Position dann am Anfang des zurückgerollten Stücks steht.
     5. **Je Treffer** stehen Anzahlen statt eines Zustands, gezählt nach Treffern, nicht nach Zeilen. Ein einziger
        gescheiterter Treffer färbt die Schleife rot, auch wenn der Lauf „Fertig“ ist. Ein `if` darin protokolliert nicht
        und bleibt ohne Stand.
     6. **Version und Rechte:** Eine Instanz zeigt die Definition, mit der sie läuft. Wer die Instanz sehen darf, sieht das
        Bild; Datensätze nennt es nicht.
     *Warum:* Ein zweiter Wortlaut liefe auseinander, sobald ein Block dazukommt. Zusätzliche Protokollzeilen nur für das
     Bild würden jeden Lauf vergrössern; was sie nicht hergeben, bleibt darum offen sichtbar ohne Stand.
     *Folge:* `App\Processes\Diagram\FlowDiagram`, `InstanceProgress`, Livewire-Baustein `ProcessFlowDiagram` (fragt alle
     3 Sekunden nach, solange etwas läuft). Keine Migration, kein neues Recht, keine neue `.env`-Variable, keine neue
     Abhängigkeit, keine neue Lesestelle auf Datensätze, Plugin-API unverändert.

121. **Ein Vergleich hat überall dieselbe Bedeutung: Datenansicht und Auswertungen filtern über `Comparison`** (01.01.2027,
     B-208, EdElling/SAFT-XT-planung#156; Nachtrag zu Nr. 42 und 73). Entschieden (Go und GUI-Abnahme 01.01.2027) und
     umgesetzt:
     1. **Eine Stelle:** `App\Reports\Comparison` legt fest, was ein Operator auf Zahlen und Datumswerten trifft und wie er
        als Satz heisst. `ReportQuery`, `ReportDescriber` und der Filter der Datenansicht (`ComparisonFilter`) rufen sie
        auf. Die Operatoren stehen in `DefinitionResolver::OPERATORS`, die Begriffe in `reports.operators`.
     2. **„ungleich“ zählt leere Werte mit**, bei Datum gibt es den Operator nicht. Datum und Uhrzeit vergleichen ganze
        Tage, Zeiträume ab heute gelten bei jeder Abfrage neu, auch in einem gespeicherten Filter.
     3. **Ganzzahlspalten bekommen nur Ganzzahlen.** Brüche und zu grosse Werte werden vorher gleichwertig umgeformt
        („grösser als 2,5“ wird „ab 3“, „gleich 2,5“ trifft nichts). PostgreSQL lehnte sie sonst mit einem Fehler ab, auch
        in Auswertungen.
     4. **Vorgabe ist „zwischen“ ohne eigenen Zustand:** Der Operator steht im Schlüssel `content`, in dem vorher nur
        „leer/gefüllt“ lag; ohne Angabe gelten `from` und `until`. Gespeicherte Filter von vorher gelten unverändert.
     5. **Unbekanntes schränkt nicht ein:** Der Zustand kommt aus Sitzung, Datenbank oder Browser. Ein ungültiger Operator
        oder Wert wird übergangen, statt die Liste mit einem Fehler zu sperren; das Kärtchen zeigt, was wirkt.
     *Warum:* Zwei Umsetzungen desselben Begriffs liefen auseinander; der Fehler mit Brüchen war in der Datenansicht
     behoben und in den Auswertungen nicht (CONFIG_PERSPECTIVE §8 Nr. 5, ein Mechanismus).
     *Folge:* Die Datenansicht filtert Datumswerte weiter mit `whereDate`, weil sie auch angebundene Datenbanken abfragt;
     der Zeitraum selbst kommt aus `Comparison::period()`. Keine Migration, kein neues Recht, keine neue
     `.env`-Variable, keine neue Lesestelle, Plugin-API unverändert.
122. **Fixierte Spalten sind eine persönliche Anzahl, Abstände misst der Browser** (02.01.2027, B-257,
     EdElling/SAFT-XT-planung#234). Entschieden (Go und GUI-Abnahme 02.01.2027) und umgesetzt:
     1. **Gespeichert wird eine Anzahl (0 bis 3), kein Spaltenname:** Gezählt werden die sichtbaren Spalten von links. Die
        Zahl ist kein Verweis auf ein Feld; Umbenennen, Löschen und Umsortieren brauchen keine Nachführung. Die Spalte
        mit den Häkchen steht mit fest und zählt nicht.
     2. **Gleicher Eintrag wie Spaltenauswahl und Reihenfolge:** Schlüssel `_pinned` in `user_table_columns.columns`, je
        Person, Tabelle und Menüeintrag. „Zurücksetzen“ im Spaltenmenü und „Ansicht zurücksetzen“ setzen auf 0.
     3. **Der Server gibt nur die Anzahl aus** (`data-saft-pinned`, Trait `PinsTableColumns`). Ein Skript misst die
        Kopfzellen und setzt die Abstände als CSS-Variablen; stehen bleiben die Zellen mit `position: sticky` im
        vorhandenen Scrollbereich. Spaltenbreiten hängen vom Inhalt ab und sind auf dem Server nicht bekannt.
     4. **Grenzen wirken nur auf die Anzeige:** höchstens 60 % der sichtbaren Breite, unter 768 Pixeln höchstens eine
        Spalte. Die gespeicherte Anzahl bleibt.
     5. **Tastaturfokus wird nie verdeckt:** Liegt eine fokussierte Zelle hinter den fixierten Spalten, rückt das Skript
        den Scrollbereich nach, aber nur bei sichtbarem Fokus, damit sich beim Klicken nichts verschiebt.
     *Warum:* Filament kennt keine fixierten Spalten. Eine zweite, stehende Tabelle daneben hätte Zeilenhöhen, Auswahl und
     Vorlesereihenfolge doppelt führen müssen.
     *Folge:* Gilt in Datenansicht und Detailtabellen, nicht in den Listen der Administration und nicht in Auswertungen;
     die Zeilenaktionen rechts werden nicht fixiert. Der Export bleibt unverändert. Eine Vorgabe je Menüeintrag ist B-314
     (EdElling/SAFT-XT-planung#318). Keine Migration, kein neues Recht, keine neue `.env`-Variable, keine neue Lesestelle,
     Plugin-API unverändert.
123. **Webadressen sind ein eigener Feldtyp, der sich wie Text verhält** (02.01.2027, B-254,
     EdElling/SAFT-XT-planung#231). Entschieden (Go und GUI-Abnahme 02.01.2027) und umgesetzt:
     1. **Typ `url`, gespeichert als Text** (Vorgabe 500 Zeichen). `valueType()` ist Text wie beim Nummernkreis; Suche,
        Filter, Sortierung, Formeln, Regeln, Zeilenrechte und Export behandeln die Adresse wie einzeiligen Text.
     2. **Eine Stelle entscheidet, was ein Link ist:** `App\Support\WebAddress`. Erlaubt sind nur `http` und `https`;
        abgewiesen werden lokale Pfade und Netzlaufwerke, andere Schemata, Leer-, Steuer- und unsichtbare Zeichen und
        Adressen mit Zugangsdaten. `RecordChecker` und Formular benutzen dieselbe Prüfung und dieselben Meldungen.
     3. **Die Ausgabe prüft jeden Wert erneut.** `UrlLink` baut den Link für alle Anzeigen; ein Wert, der an der Prüfung
        vorbei gespeichert wurde, erscheint als Text, nie als Link.
     4. **Der Linktext gehört zum Feld,** als `{sprache: text}` in `options.link_text` (Nr. 36). Er ist nur Anzeige; gesucht,
        gefiltert und exportiert wird die Adresse.
     5. **Umstellen von Text** nur, wenn alle Werte nicht gelöschter Datensätze sichere Adressen sind; sonst nennt die
        Meldung Anzahl und Datensätze. Übernehmen in ein URL-Feld geht nur aus einem URL-Feld.
     *Warum:* Ein Schalter „als Link anzeigen“ am Textfeld hätte die Anzeige von einer abschaltbaren Prüfung abhängig
     gemacht. Die vorhandene Prüfung „URL“ am Textfeld lässt mehr Schemata zu und ist für die Ausgabe als Link zu schwach;
     sie bleibt unverändert, damit gespeicherte Werte gültig bleiben.
     *Folge:* In Auswertungen führt die erste Spalte, die keine Adresse ist, zum Datensatz; gibt es keine, steht ein
     eigenes Symbol davor. App-Pakete mit einem solchen Feld verlangen SAFT 0.20.0 (Nr. 109). Angebundene Tabellen sind
     B-315 (EdElling/SAFT-XT-planung#319). Keine Migration, kein neues Recht, keine neue `.env`-Variable; eine neue
     begründete Lesestelle (Prüfung beim Umstellen). Plugin-API unverändert: Prüfregeln aus Plugins
     (`FieldRule::TYPES`) gibt es für den Typ nicht.
