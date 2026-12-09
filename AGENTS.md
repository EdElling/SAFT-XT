# AGENTS.md – Einstieg für KI-Agenten und neue Entwickler

SAFT XT ist ein metadatenbasiertes Datenbank-Applikations-Framework auf Laravel 13, FilamentPHP v5 und PHP 8.4 mit
PostgreSQL, MySQL oder MariaDB. Diese Datei sagt, was ein Agent zuerst liest, welche Regeln verbindlich sind und
wann eine Aufgabe fertig ist. Sie gilt für Arbeit **am Kern** in diesem Repository. Wer ein **Plugin** für eine
bestimmte Installation schreibt, arbeitet stattdessen mit dem Entwickler-Kontext, den `php artisan saft:plugin-context`
erzeugt (eigene `AGENTS.md`, `api-reference.md`, `schema.md`; siehe Entwicklerhandbuch, Kapitel 15).

## Zuerst lesen

1. [`CLAUDE.md`](CLAUDE.md) – verbindliche Regeln und Arbeitsweise (Tech-Stack, Konventionen, Schritt für Schritt mit Bestätigung).
2. [`docs/ARCHITECTURE.de.md`](docs/ARCHITECTURE.de.md) ([English](docs/ARCHITECTURE.md)) – Schichten, die zwei
   Verbindungen, der eine Schreibweg, Rechte, Erweiterungspunkte, Hintergrundarbeit und die nummerierten
   Architekturentscheidungen. Eine Änderung, die einer Entscheidung widerspricht, braucht eine neue Entscheidung dort.
3. Das Konzept des Vorhabens unter [`docs/concept/`](docs/concept/) und sein Issue im privaten Planungs-Repository
   `EdElling/SAFT-XT-planung`; ältere Einträge B-001 bis B-192 im Archiv [`BACKLOG.md`](BACKLOG.md).
4. Für Oberfläche und Verhalten: die [Handbücher](docs/manual/README.de.md); für die Plugin-API das
   [Entwicklerhandbuch](docs/manual/DEVELOPER_GUIDE.de.md).

## Regeln, die die Maschine prüft

- Datensätze des Table-Designers werden nur über `App\DynamicData\Write\RecordWriter` mit `WriteOptions` geschrieben; einzige Ausnahme ohne Phasen ist das Wiederherstellen einer App (`AppDataReconciler`, ARCHITECTURE Nr. 34, Architekturtest 5).
- Kein dialektspezifisches Raw-SQL ausserhalb von `app/DynamicData/Ddl`, `app/Reports/Dialects`, `app/Database`.
- Super-Admin nur über `User::isSuperAdmin()` bzw. `User::superAdmins()`.
- Jede neue Lesestelle über `DynamicRecord::forTable()`/`forTableName()` wird in `tests/Fixtures/read-sites.json`
  mit Begründung und `scope` eingetragen.
- Migrationen heissen `0001_01_01_0000NN_<name>.php` in einer Nummernfolge über `database/migrations` und
  `database/settings`; `php artisan make:migration` vergibt die Nummer.
- Larastan Level 5: `composer analyse` muss ohne neue Meldungen durchlaufen, die Baseline darf nur schrumpfen.
- Die Plugin-API ist ein Vertrag: Änderungen an Klassen im `ApiManifest` brauchen eine neue API-Version und den
  aktualisierten Schnappschuss `tests/Feature/Plugins/plugin-api.json`.
- Handbücher: Anwender, FAQ und Administration in Deutsch, Englisch, Französisch und Italienisch, Sysadmin und
  Entwickler in Deutsch und Englisch; alle Fassungen im selben Commit, gleiche Gliederung
  (`tests/Unit/ManualStructureTest.php`).

Die Prüfungen stehen in `tests/Unit/ArchitectureTest.php`, `MigrationNamingTest.php`, `StaticAnalysisBaselineTest.php`,
`ManualStructureTest.php` und `tests/Feature/Plugins/PluginApiContractTest.php`.

## Sprachen: Leitplanken bis zur Umsetzung von Nr. 36

Noch ohne Test: Für jede neue Funktion gelten die Leitplanken für Sprachen in ARCHITECTURE Nr. 36 (*Folge*), bis die
Etappen aus [`docs/concept/I18N.md`](docs/concept/I18N.md) sie durch Tests ersetzen (`EdElling/SAFT-XT-planung#78`).

## Befehle

```bash
composer analyse                                   # Larastan
vendor/bin/pint --dirty                            # Code-Stil (Preset laravel, strict_types)
vendor/bin/phpunit --filter <Testklasse>           # einzelne Feature- oder Unit-Tests (PostgreSQL)
vendor/bin/phpunit -c phpunit.mysql.xml --filter … # dasselbe auf MySQL; phpunit.mariadb.xml für MariaDB
vendor/bin/phpunit -c phpunit.dusk.xml --filter …  # Browser-Tests (Dusk) gegen die Datenbank SAFT2_dusk
php artisan saft:plugins --check                   # Plugins prüfen
```

Lokal laufen nur die betroffenen Tests und nur auf der Standard-Datenbank (`phpunit.xml`, PostgreSQL); MySQL und
MariaDB prüft der Lauf auf GitHub. Bei Abhängigkeits-Updates gehören `LocalizationTest`, `SwissSpellingTest` und
`ThirdPartyNoticesTest` zu den betroffenen Tests (neue Vendor-Texte, Lizenzliste).

Volle Feature-Läufe laufen auf GitHub (`gh workflow run tests.yml -f suites=feature`, Dauer rund 20 Minuten),
**einmal je Block**: Die Beschreibung des Milestones teilt seine Issues in Blöcke, der Lauf startet nach dem letzten
Code-Issue eines Blocks und prüft alle Commits seit dem letzten grünen Stand. Auf den Lauf wird nicht gewartet: Die
nächste Sitzung beginnt sofort und prüft zuerst sein Ergebnis; ein roter Lauf wird dort vor allem anderen behoben.
Das gilt auch für Issues mit Migrationen oder Kern-Klassen (`RecordWriter`, `DynamicSchemaService`,
`DynamicData/Formula`, `Reports/Dialects`, `DynamicData/Ddl`, Rechte und Zeilenrechte); bei Migrationen laufen lokal
zusätzlich die Migrationstests. **Sofort** einen Lauf starten nur bei:

- Abhängigkeits-Updates (`composer.lock`, `package-lock.json`),
- einem Release-Ast, vor der Browser-Suite.

Reine Doku (Markdown, Regeln) braucht keinen Lauf. Die Browser-Suite läuft dort vor einem Release. Test-Läufe nie
parallel starten: sie teilen die Testdatenbank.

## Wann eine Aufgabe fertig ist

- Die betroffenen Tests sind grün, `composer analyse` meldet nichts Neues, Pint ist gelaufen.
- Neue oder geänderte Oberfläche steht in den Handbüchern aller Sprachen; neue Umgebungsvariablen in der
  `.env`-Tabelle des Sysadmin-Handbuchs; neue Entscheidungen in `docs/ARCHITECTURE.de.md` und `.md`.
- Konzept und Issue sind nachgeführt (Stand, Datum, Commit); Zurückgestelltes ist ein neues Issue in
  `EdElling/SAFT-XT-planung`.
- Commit erst nach grünem Test, danach Push; der Feature-Lauf des Blocks auf GitHub ist grün (siehe „Befehle“). Die Commit-Nachricht nennt das Issue mit
  `Refs EdElling/SAFT-XT-planung#n` (Teilschritt) bzw. `Fixes EdElling/SAFT-XT-planung#n` (fertig).

## Planung und Release

- Die Planung liegt im privaten Repository `EdElling/SAFT-XT-planung`: ein Issue je Thema, Labels je Bereich
  (`apps`, `datenmodell`, `grundfunktionen`, `plugins`, `ki`, `schnittstellen`, `betrieb`, dazu `bug`, `konzept`,
  `beobachten`), ein Milestone je Release (`vX.Y.Z`, dazu „später“), Etappen als Sub-Issues. Das Project
  „SAFT XT Planung“ führt Status (offen, geplant, in Arbeit, zurückgestellt, erledigt, verworfen), Priorität (1–3), die
  B-Nummer und den Aufwand (S = Stunden, M = 1–2 Tage, L = 3–5 Tage, XL = mehr als eine Woche). Ein XL-Thema wird
  erst in Etappen (Sub-Issues) aufgeteilt, wenn es einem Release-Milestone zugeteilt wird, nicht auf Vorrat. Der
  Aufwand wird gesetzt, sobald ein Konzept oder Issue ihn schätzt; das Elternthema trägt die Summe
  seiner Etappen. Ein bewusst nicht umgesetztes Thema wird als „not planned“ geschlossen, bekommt den Status
  „verworfen“ und einen Kommentar mit Grund und gegebenenfalls dem Issue, das es ersetzt.
- **Milestones bei Etappen, Teilthemen je Release** (Entscheid 06.12.2026): Jede Etappe trägt den Milestone des
  Releases, in dem sie umgesetzt wird. Geht ein Thema über mehrere Releases, bekommt es je Release ein **Teilthema**
  als Zwischenebene: Titel „B-NNN vX.Y.Z: <Etappen>“, Feld „B-Nummer“ `B-NNN/vX.Y.Z`, Milestone dieses Releases,
  Labels des Dachthemas; darunter hängen genau die Etappen dieses Releases. Das Dachthema bleibt Ort für Konzept und
  Gesamtstand; solange Etappen offen sind, steht es wie diese auf „später“ (bewusst zurückgestellt) oder bleibt ohne
  Milestone (noch nicht eingeplant), sonst auf dem Milestone seiner letzten Etappe. Etappen ohne Release hängen
  direkt am Dachthema. Ein Teilthema entsteht bei der Planung des Releases, nicht auf
  Vorrat, und wird mit seiner letzten Etappe geschlossen. So zeigt jeder Milestone auch mit „Show hierarchy“ nur das,
  was in ihm bearbeitet wird, und die Release-Notes nennen das Teilthema mit seinen Etappen. Liegen alle Etappen
  eines Themas in einem Release, entfällt das Teilthema; das Dachthema trägt dann diesen Milestone.
- **Nur die nächste Etappe im Detail planen:** Ein Release-Milestone führt seine Etappen mit Inhalt und Aufwand als
  Issues; Architekturentscheidungen und Verträge, die über Etappen hinweg gelten, stehen in ARCHITECTURE und im
  Konzept. Den Detailplan einer Etappe (Dateien, Entscheidungen, Tests) macht die Sitzung, in der sie umgesetzt
  wird, und zeigt ihn vor dem Go. Teilschritte werden **nicht** als Issues geführt. Am Ende bekommt das
  Etappen-Issue einen Abschnitt „Ergebnis“ (umgesetzt, Abweichungen von Konzept und Vorentscheiden mit Begründung,
  Commits, Tests), das Konzept wird nachgeführt und das Issue geschlossen. Eine „Vorplanung“ in einem Etappen-Issue
  ist unverbindlich und wird nicht gepflegt.
- **B-Nummern werden weitergeführt:** Jedes neue Thema bekommt die nächste freie Nummer (höchste im Feld „B-Nummer“
  plus 1; bis B-192 im Archiv `BACKLOG.md`) im Feld und vorn im Titel, z. B. „B-195 Plugins: Infoseite …“. Etappen
  tragen im Feld `B-NNN/<Etappe>` und im Titel „B-NNN <Etappe> …“, z. B. `B-194/E1` und „B-194 E1 Sprachliste …“,
  Teilthemen `B-NNN/vX.Y.Z` und „B-NNN vX.Y.Z: …“, z. B. `B-194/v0.12.0`.
  Commits verweisen weiter auf die Issue-Nummer (`Refs EdElling/SAFT-XT-planung#n`), weil GitHub nur diese verlinkt.
- Releases sind bewusst grösser (mehrere Features je Milestone), damit die lange Browser-Suite seltener läuft;
  einzelne Fehler gehen als Patch-Release (`vX.Y.1`). Jeder Block hat seinen Feature-Lauf nach dem letzten
  Push, jedes Feature die betroffenen Browser-Batches lokal, damit die Suite vor dem Release selten Neues findet.
- Release über einen Ast: `git switch -c release/X.Y main`, Push, dann
  `gh workflow run tests.yml --ref release/X.Y -f suites=browser` (vorher Feature-Lauf auf demselben Ast).
  Auf `main` geht die Entwicklung währenddessen weiter. Korrekturen für rote Tests auf dem Ast committen; Version, Tag
  und GitHub-Release auf dem Ast, danach den Ast mit `git merge` in `main` zusammenführen (so kommen auch die
  Korrekturen nach `main`) und löschen.
- Patch-Release (`vX.Y.1`) nie von `main`, das inzwischen unfertige Features enthalten kann: den Ast aus dem Tag neu
  anlegen (`git switch -c release/X.Y vX.Y.0`), dort nur die Korrektur committen (bzw. per `git cherry-pick` von
  `main` holen), Feature-Lauf und die betroffenen Browser-Batches auf dem Ast, Version, Tag `vX.Y.1` und
  GitHub-Release auf dem Ast; danach wie oben mit `git merge` in `main` zusammenführen und den Ast löschen.
  Ein sauberer Merge heisst nicht, dass der Patch zum neuen Code auf `main` passt (semantischer Konflikt): vor dem
  Push nach `main` die betroffenen Tests (Feature und Browser-Batches) noch einmal auf dem zusammengeführten Stand
  laufen lassen. Hat `main` seit dem Tag Code im Bereich des Patches geändert (`git diff vX.Y.0 origin/main --stat`),
  läuft der Feature-Lauf auf `main` gleich nach dem Push statt erst am Ende des Blocks.
- Release-Notes entstehen aus der Liste des Milestones:
  `gh issue list -R EdElling/SAFT-XT-planung --milestone vX.Y.Z --state all`.
- Nach dem Release: noch offene, erledigte Issues des Milestones schliessen (auf das automatische Schliessen über
  `Fixes` aus einem anderen Repository nicht verlassen), den Milestone schliessen und den nächsten anlegen; Offenes in den nächsten Milestone verschieben.
- Am Ende des Releases, nach dem Veröffentlichen: `METRICS.md` und `METRICS.de.md` mit Stand, Version und Commit neu
  erheben (Befehle am Ende des Dokuments) und auf `main` committen.
