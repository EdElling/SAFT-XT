# Konzept: Sicherung je App und Wiederherstellen über die Oberfläche

Stand: 28.11.2026 · Status: **auf Fundament 2 nachgeführt, Fragen §11 entschieden; W1 und W2 umgesetzt (28.11.2026), W3/W4 offen** · Backlog: B-141
(Bezug B-107, B-109, B-133, B-135, B-187)

Erster Vorschlag vom 23.11.2026. Nachgeführt am 28.11.2026 auf Fundament 2 (B-143): Sicherung und Wiederherstellung
laufen als **Arbeit** (`WorkType`, Architekturentscheidungen Nr. 19–21), geplante Sicherungen als **Aufgabenart** „App
sichern“ (`TaskType`), das Einspielen gehört zum **Schreibweg** (`App\DynamicData\Write`, Nr. 10, 11). Was sich daraus
gegenüber dem Entwurf ändert, steht in Abschnitt 12; die Entscheide zu den offenen Fragen in Abschnitt 11.

## 1. Ziel

Haben die Personen **einer** App etwas „kaputt gemacht“ (falsch importiert, versehentlich gelöscht, eine Sammeländerung
mit falschem Filter), soll sich **nur diese App** auf einen früheren Stand zurücksetzen lassen. Die Arbeit in den
anderen Apps seit der Sicherung bleibt erhalten. Heute geht das nur über die ganze Datenbank, von Hand auf dem Server,
und dann ist die Arbeit **aller** Apps seit der Sicherung verloren.

Beispiel: Im Lager wurde am Nachmittag ein Import mit falscher Zuordnung ausgeführt, 2000 Artikel haben falsche Preise.
Der Vertrieb hat am selben Tag Offerten erfasst, die auf Lager-Artikel verweisen. Das Lager soll auf die Sicherung von
heute Morgen zurück, der Vertrieb soll nichts davon merken, ausser dass die Preise wieder stimmen.

Grundsätze:

- **Die App ist die Einheit.** Gesichert und wiederhergestellt werden die Daten einer App: ihre Tabellen, Datei-Angaben
  und Dateien. Konfiguration und Daten anderer Apps bleiben unberührt.
- **Nichts Fremdes kaputt machen.** Verweise anderer Apps (Schnittstellen) werden geprüft, nicht still geleert.
- **Vorher sehen, was verloren geht:** Anzahl neuer, geänderter und gelöschter Datensätze seit der Sicherung, und wer
  sie geändert hat.
- **Rücknehmbar:** Vor jeder Wiederherstellung wird der aktuelle Stand der App gesichert. Scheitert die
  Wiederherstellung oder bricht man sie ab, wird dieser Stand automatisch wieder eingespielt.
- **Portabel:** kein dialektspezifisches SQL ausserhalb von `DynamicData/Ddl`, keine Werkzeuge wie `pg_restore`, auch
  auf Webspaces (Strato) und ohne Queue-Worker (Nr. 4).
- **Keine eigene Mechanik:** Hintergrund über `work_items` (Nr. 19), Zeitplan über `scheduled_tasks`, Schreiben über
  den Namensraum des Writers, Strukturänderungen nur über `DynamicSchemaService`.

## 2. Heute

| Baustein | Stand |
|---|---|
| `db:backup` / System-Aufgabe „Datenbank sichern“ (`db_backup`) | `DatabaseBackup`: PostgreSQL per `pg_dump --format=custom` (eine Datei, Schema `app_data` inklusive), MySQL/MariaDB per `mysqldump` oder in PHP (`SqlDumper`, `--php`), beide Datenbanken in einer `.sql`. Daneben `<name>_files.zip` mit den Dateien aus Dateifeldern (nur lokale Disk) und den Dateien der Dokumente. Aufräumen nach Anzahl und Tagen in der System-Aufgabe `backup_prune`. Läuft synchron in `run()` der Aufgabe, nicht als Arbeit. |
| Wiederherstellen | nur von Hand, in eine **neue, leere** Datenbank (`INSTALL_PRODUCTION`, Abschnitt 8). Keine Oberfläche. |
| Daten einer App | Designer-Tabellen im Namensraum `app_data` (`custom_tables.app_id`), Datei-Angaben in `record_files` (Hauptverbindung, `custom_table_id`, auch erzeugte Dokumente mit `document_template_id`), Dateien unter `files/<tabelle>/<feld>/` bzw. `documents/`. Datenstände angebundener Tabellen als `ds_<tabelle>`, Zähler der Nummernkreise in `saft_number_sequences` (Nr. 26). |
| Verweise | Verknüpfungsfelder sind echte Fremdschlüssel mit `nullOnDelete`, auch über App-Grenzen (freigegebene Tabellen, B-107 Etappe 5). `created_by`/`updated_by` ohne Fremdschlüssel. |
| Sicherung vor gefährlichen Aktionen | App entfernen (`AppRemover::run()`), App aktualisieren (`ChangeExecutor`): jeweils **ganze** Datenbank + Dateien, synchron im Request bzw. im Scheduler (`AppRemover` setzt dafür noch `set_time_limit(0)`). Ein „App-Daten zurücksetzen“ gibt es nur als Demo-Reset (`demo_reset`). |
| Hintergrundarbeit | `work_items` mit `WorkType`, Treibern Browser/Scheduler/Queue, `WritesRecords`, `CleansUp`, `DescribesProgress`, Ordner der Arbeit, Ergebnisdateien 24 h (Nr. 19–23). Aufgaben warten auf eine Arbeit mit `WorkService::drive()` (Muster `SnapshotRefreshTask`). |
| Stabile Schlüssel | App, Tabellen und Felder haben `uuid`; App-Definition `saft-app/1` (`AppDefinition::build()`) beschreibt den Aufbau einer App vollständig |

Die heutige Sicherung taugt für den Katastrophenfall, aber nicht für eine einzelne App. Eine `pg_dump`-Datei lässt sich
nur mit `pg_restore` lesen, und `pg_restore` kann eine einzelne Tabelle nur in eine Datenbank zurückschreiben, nicht in
ein anderes Schema. Bei der `.sql`-Datei müsste SAFT MySQL-Skripte zerlegen.

## 3. Entscheidungen (Vorschlag)

| Frage | Vorschlag |
|---|---|
| Format der App-Sicherung | **Eigenes, portables Format `saft-appdata/1`**: ZIP mit Manifest, App-Definition, je Tabelle JSON Lines, Datei-Angaben und Dateien. Geschrieben und gelesen nur über Query Builder und Storage. Begründung in Abschnitt 4. |
| Vollsicherung | **bleibt wie sie ist** (Katastrophenfall, alle Systemtabellen, Konfiguration). Für App-Wiederherstellung wird sie nicht verwendet. Wiederherstellen der ganzen Datenbank über die Oberfläche erst in Etappe W4. |
| Ausführung | **Arbeit** `app_backup` bzw. `app_restore` (`config/work.php`) mit Fortschritt auf der Seite der Arbeit, getrieben von Browser, Scheduler oder Queue wie jede Arbeit. Kleine Apps sind mit `startAndAdvance()` schon im Request fertig. Kein eigener Hintergrundlauf, kein `set_time_limit`. |
| Wann App-Sicherungen entstehen | **Aufgabenart „App sichern“** (`app_backup`, `config/tasks.php`, in der Verwaltung anlegbar): eine App oder alle Apps, eigener Zeitplan, Aufbewahrung je Aufgabe; ab Werk eine Aufgabe „Alle Apps sichern“, täglich nachts, eingeschaltet (Entscheid 3). Knopf **„Jetzt sichern“** je App auf der Seite „Apps“. Automatisch vor Wiederherstellen, Aktualisieren und Entfernen. `php artisan app:backup {app?}` (treibt die Arbeit mit `startAndDrive()`). |
| Was wiederhergestellt wird | **Daten** der App: alle Designer-Tabellen (ohne angebundene), deren `record_files`-Zeilen und Dateien. **Nicht:** Aufbau (Tabellen, Felder), Menüs, Auswertungen, Rollen, Aufgaben, Änderungsprotokoll, Datenstände `ds_*`, Zähler der Nummernkreise. |
| Art des Einspielens | **Abgleich statt Austausch:** über die Schlüssel `id` Datensätze ändern, fehlende einfügen, überzählige löschen. Kein „alles löschen, neu einfügen“, weil `nullOnDelete` dabei Verweise anderer Apps leeren würde (Abschnitt 6). |
| Schreibweg | Der Abgleich ist Teil des Schreibwegs: Klasse im Namensraum `App\DynamicData\Write`, je Block in `RecordWriter::batch()` mit `WriteOptions::restore()` (Herkunft `restore`, ohne Phasen, ohne Plugin-Ereignisse, Protokoll als Sammeleintrag). Neue Architekturentscheidung Nr. 34 (Abschnitt 6). |
| Sperre | **Nur die App ist gesperrt**, nicht die Installation; andere Apps arbeiten weiter. Während einer Sicherung ist die App **nur lesbar**, während einer Wiederherstellung **ganz gesperrt** (Abschnitt 4.2). |
| Wer | Liste der Sicherungen und „Jetzt sichern“ mit dem neuen Recht *Apps: sichern* (`apps.backup`); Herunterladen, Löschen und Wiederherstellen nur der **Super-Admin** (Entscheid 1). |

## 4. Format `saft-appdata/1`

Datei: `storage/backups/apps/<uuid der App>/<präfix>_<JJJJMMTT_HHMMSS>.saftapp.zip`, Rechte 0600, daneben
`<…>.saftapp.json` mit einer Kopie des Manifests, damit die Liste der Sicherungen kein ZIP öffnen muss (keine
Systemtabelle: eine Tabelle wäre eine zweite Wahrheit neben dem Ordner und ginge bei einer Vollwiederherstellung aus dem
Takt). Die Arbeit schreibt das ZIP im Ordner der Arbeit und verschiebt es erst am Ende; eine abgebrochene Sicherung
hinterlässt in `storage/backups/apps` nichts.

Inhalt:

```
manifest.json          Format, SAFT-Version, letzte Migration, Datenbankart der Quelle, Zeitpunkt (Beginn, Ende),
                       Art (geplant, von Hand, vor Wiederherstellen, vor Aktualisieren, vor Entfernen), Person, Arbeit,
                       App (uuid, Name, Präfix, Version, interface_version), je Tabelle: uuid, Name, Anzahl Zeilen,
                       grösste id, SHA-256 der Datei, Spalten mit Feld-uuid und Typ; Dateien ja/nein
definition.json        App-Definition saft-app/1 zum Zeitpunkt der Sicherung (nur Aufbau, ohne Daten)
tables/<uuid>.jsonl    je Zeile ein Datensatz, aufsteigend nach id: alle Spalten inkl. id, created_by, updated_by,
                       Zeitstempel, deleted_at; ohne Hilfsspalten des Dialekts (DdlDialect::isHelperColumn())
record_files.jsonl     Datei-Angaben der Tabellen (custom_table über die Tabellen-uuid statt id)
files/<id>             je Datei-Angabe die Datei (Name = id in record_files), ohne Vorschaubilder; ungepackt
```

Werte: Datum und Zeit als ISO 8601, Dezimalzahlen als Text (keine Rundung über `float`), Ja/Nein als `true`/`false`,
Dateifelder und Mehrfachauswahl als JSON wie in der Tabelle. Berechnete Felder und Summen ohne Wert, sie werden nach dem
Einspielen neu berechnet (Arbeit `recompute`).

Warum ein eigenes Format und nicht die Vollsicherung in eine Hilfsdatenbank laden:

| | eigenes Format | Vollsicherung in Hilfsdatenbank/-schema |
|---|---|---|
| Werkzeuge | keine | `pg_restore`, `mysql`; fehlen oft auf Webspaces |
| Rechte | keine zusätzlichen | `CREATE DATABASE`, bei Hostern meist nicht erlaubt |
| Dialekt | Query Builder | `pg_restore` kann nicht in anderes Schema; MySQL-Skript umschreiben |
| Grösse und Zeit | nur die App | ganze Datenbank laden, um eine App zu holen |
| In Schritten | ja, Block für Block nach `id` | nein, ein Prozess am Stück |
| Aufbau geändert | Zuordnung über Feld-uuid im Manifest | nur über Spaltennamen |
| Nebennutzen | Umzug in eigene Datenbank (B-109), App mit Daten kopieren, Wechsel PostgreSQL ↔ MySQL | – |

Nachteil: Bestehende Vollsicherungen von vor Etappe W1 lassen sich nicht je App einspielen (Entscheid 6: Anleitung im
Administratorhandbuch).

### 4.1 Sicherung als Arbeit `app_backup`

| Schritt | Inhalt |
|---|---|
| `prepare()` | App **nur lesbar sperren** (Abschnitt 4.2); App, Tabellen in Reihenfolge, Zeilen je Tabelle (für den Fortschritt) |
| Blöcke | je Tabelle Blöcke nach `id` (`where id > cursor order by id limit n`), JSON Lines in den Ordner der Arbeit anhängen; Cursor = Tabelle + letzte id. Gelesen wird mit dem Query Builder auf der Verbindung `app_data`, nicht über `DynamicRecord` (keine Lesestelle im Sinn von Nr. 24, keine Casts, Rohwerte) |
| Dateien | je Block Datei-Angaben und Dateien über die Storage-Disk ins ZIP; auch auf S3 (anders als `_files.zip`). Option „ohne Dateien“ für sehr grosse Bestände, im Manifest vermerkt |
| Abschluss | Datei-Angaben (`record_files`, Hauptverbindung), Prüfsummen, Manifest, ZIP schliessen und verschieben, Seitendatei, **entsperren**, Aufräumen nach der Aufbewahrung der auslösenden Aufgabe bzw. der Vorgabe |

`CleansUp::abort()` löscht das halbe ZIP und entsperrt. `DescribesProgress`: „Artikel: 1 200 von 4 210“. Die Arbeit gehört zur App
(`work_items.app_id`); gestartet von einer Aufgabe hat sie keine Person (`user_id` leer, wie Aufgaben ohne Person
laufen).

### 4.2 Gleichbleibender Stand: die App ist während der Sicherung nur lesbar

Der Entwurf las alle Tabellen in einer Transaktion mit `REPEATABLE READ`. Eine Arbeit besteht aber aus Schritten in
verschiedenen Prozessen (Nr. 19); eine Lese-Transaktion über alle Schritte gibt es nicht. **Entscheid 7:** Die App wird
für die Dauer der Sicherung **nur lesbar** gesperrt. Erwogen und verworfen: Nachlesen der seither geänderten Zeilen im
letzten Schritt (niemand gesperrt, aber eine zweite Lesart mit Randfällen) und alles in einem langen Schritt (auf dem
Webspace für grosse Apps zu lang).

Die **Sperre der App** ist damit schon Teil von W1 und wird in W2 um „ganz gesperrt“ erweitert:

| | Sicherung (`backup`) | Wiederherstellung (`restore`) |
|---|---|---|
| Lesen (Datenansichten, Auswertungen, Export) | ja | nein, „Wiederherstellung läuft“; Auswertungen anderer Apps zeigen freigegebene Felder als „nicht verfügbar“ |
| Schreiben über den `RecordWriter` | abgelehnt: „App wird gesichert, bitte gleich nochmals speichern“ | abgelehnt, ausser Herkunft `restore` der sperrenden Arbeit |
| Aufbau ändern (Table-Designer, Aktualisieren, Entfernen) | abgelehnt | abgelehnt |
| Neue schreibende Arbeiten der App (Import, Sammeländerung, Dokumente, Nachnummerieren, Nachberechnen) | starten nicht, Meldung | starten nicht, Meldung |
| Aufgaben der App | übersprungen (`TaskSkipped`), laufen beim nächsten Termin | übersprungen |

Gespeichert in `apps.locked_kind` (`backup`/`restore`), `lock_token`, `locked_at`, `locked_until` (Migration 105).
Regeln (Entscheid 5):

- **Warten, dann sperren:** Eine Sicherung beginnt erst, wenn keine schreibende Arbeit der App offen ist; sonst meldet
  „Jetzt sichern“ das mit Namen der Arbeit, und die Aufgabe endet mit `TaskSkipped` und läuft beim nächsten Termin.
  Damit bricht nie ein halber Import an der Sperre ab.
- **Laufende Schreibvorgänge** enden vor der Sperre: Der Writer liest in der Vorher-Phase die Sperre der App mit
  `sharedLock()` auf der Hauptverbindung (in der ohnehin offenen Transaktion, Nr. 10); das Setzen der Sperre ist ein
  `update` derselben Zeile und wartet, bis alle laufenden Schreibvorgänge committet sind. Danach liest die Sicherung
  einen festen Stand.
- **Eingaben gehen nicht verloren:** Die Ablehnung ist eine `BusinessRuleException` mit Code; das Formular bleibt
  offen, die Person speichert nach der Sicherung nochmals.
- **Keine hängende Sperre:** Die Sperre trägt ein Kennzeichen, das im Zustand der sperrenden Arbeit steht, und gilt bis
  `locked_until` (10 Minuten); jeder Schritt verlängert sie. Endet die Arbeit, entsperrt sie (auch über `CleansUp`
  bei Fehler oder Abbruch). Bleibt sie liegen (kein Treiber), verfällt die Sperre; der nächste Schritt findet sein
  Kennzeichen nicht mehr und lässt die Sicherung scheitern, statt einen gemischten Stand zu liefern. (Eine Bindung an
  die ID der Arbeit ginge nicht: `WorkStep` gehört zur Plugin-API und kennt seine Arbeit nicht.)
- Die Sicherung dauert für eine App mit einigen zehntausend Datensätzen Sekunden bis wenige Minuten. Wer eine App
  stündlich sichert, nimmt diese kurze Sperre in Kauf; das Administratorhandbuch nennt es.

### 4.3 Aufräumen und Verschlüsseln

**Aufräumen:** je App die neuesten N behalten, ältere als X Tage löschen. Werte in der Aufgabe „App sichern“ (eigene
Aufbewahrung je Aufgabe, gezählt über Sicherungen derselben Art), für „Jetzt sichern“ und automatische Sicherungen eine
feste Vorgabe. Sicherungen „vor Wiederherstellen“ werden nie vor der Wiederherstellung, die sie schützen, gelöscht.

**Verschlüsseln:** nicht in W1/W2, optional in W3 (Entscheid 4).

## 5. Ablauf „Wiederherstellen …“

Seite **„Apps“** → Aktion **„Sicherungen …“** je App. Liste der App-Sicherungen aus den Seitendateien: Zeitpunkt, Art,
Grösse, SAFT-Version, Anzahl Datensätze, Person. Dazu „Jetzt sichern“ (startet die Arbeit; Recht `apps.backup`),
„Herunterladen“, „Löschen“ und **„Wiederherstellen …“** (nur Super-Admin); „Hochladen“ (Sicherung von einem anderen System) erst in W3.

Der Dialog hat vier Schritte:

1. **Prüfen** (ohne etwas zu ändern, als Teil der Arbeit `app_restore` im Probelauf, Abschnitt 6): Manifest,
   Prüfsummen, Format-Version, Vergleich des Aufbaus mit dem aktuellen (Abschnitt 7), Verweise (Abschnitt 6).
   Hindernisse werden mit Grund gezeigt; mit Hindernissen geht es nicht weiter.
2. **Vorschau:** je Tabelle

   | Tabelle | heute | in der Sicherung | wird geändert | kommt zurück | wird gelöscht |
   |---|---|---|---|---|---|
   | Artikel | 4 210 | 4 198 | 2 031 | 3 | 15 |

   „Wird gelöscht“ sind Datensätze, die seit der Sicherung neu angelegt wurden. Darunter: **„Änderungen seit der
   Sicherung“** aus dem Änderungsprotokoll, je Person und Tabelle („M. Keller: 2 012 Änderungen in Artikel, Import
   14:32“). Damit sieht man, wessen Arbeit verloren geht, und kann sie bitten, sie nachzutragen.
3. **Bestätigen:** Name der App eintippen (wie beim Entfernen), Hinweis „Die App ist während der Wiederherstellung für
   alle gesperrt“; darunter, wer in den letzten 15 Minuten in der App geschrieben hat (aus dem Änderungsprotokoll).
4. **Ausführen:** Die Arbeit läuft weiter; die Seite der Arbeit zeigt den Fortschritt, am Ende ein Bericht: was
   eingespielt, was übersprungen, welche Verweise geleert wurden. Der Bericht steht auch im Protokoll.

## 6. Einspielen als Arbeit `app_restore`

Eine Arbeit mit zwei Phasen wie Import und Sammeländerung (Nr. 21, 27): erst prüfen, dann schreiben; „alles oder
nichts“ über eine Rücknahme statt über eine Transaktion über alles.

**Phase Prüfen** (Schritte ohne Schreiben):

1. ZIP in den Ordner der Arbeit, Manifest und Prüfsummen, Format und Migrationsstand.
2. Zuordnung der Spalten über die Feld-uuid (Abschnitt 7), Pflichtfelder und eindeutige Felder nach heutigem Aufbau.
3. Abgleich im **Strom** (Entscheid 8): Die JSON Lines sind nach `id` sortiert; je Block von etwa 1000 Zeilen liest
   die Arbeit den heutigen Bereich derselben ids und vergleicht in PHP: einfügen, ändern, gleich, löschen (heutige ids im
   Bereich ohne Zeile in der Sicherung). Ergebnis: Zählungen für die Vorschau und je Tabelle die Liste der zu löschenden
   ids im Ordner der Arbeit.
4. Verweise von aussen auf zu löschende ids, Verweise nach aussen auf Datensätze, die es nicht mehr gibt (unten).
5. Mit Parameter `dry_run` endet die Arbeit hier mit der Vorschau als Ergebnis (Dialogschritte 1–2, `app:restore
   --dry-run`). `work_items` kennt keinen Status „wartet auf Bestätigung“; nach dem Bestätigen startet der Dialog eine
   zweite Arbeit ohne `dry_run`, die die Prüfphase wiederholt (der Stand kann sich seither geändert haben) und ohne
   neues Hindernis gleich weiterschreibt.

**Phase Schreiben** (nur ohne `dry_run`):

1. **App ganz sperren** (Abschnitt 4.2, Art `restore`), nach denselben Regeln wie bei der Sicherung: erst, wenn keine
   schreibende Arbeit der App offen ist, laufende Schreibvorgänge enden vorher. Vor dem Bestätigen zeigt der Dialog,
   wer in der App zuletzt geschrieben hat (Entscheid 5).
2. **Prüfphase wiederholen**, jetzt bei festem Stand der App (die Vorschau kann einige Minuten alt sein); ein neues
   Hindernis beendet die Arbeit vor dem ersten Schreiben und entsperrt.
3. **Aktuellen Stand der App sichern** (Art „vor Wiederherstellen“) mit demselben Code wie die Arbeit `app_backup`,
   Schritt für Schritt in dieser Arbeit; die App ist schon ganz gesperrt, der Stand also fest.
4. **Abgleich in Blöcken**, je Block eine Transaktion über `RecordWriter::batch()` mit `WriteOptions::restore()` und
   dem Cursor in derselben Transaktion (`WritesRecords`, Nr. 20). Reihenfolge je Tabelle nach den Verknüpfungen:
   - **einfügen**, was in der Sicherung ist und heute fehlt (zuerst ohne Verknüpfungen, damit Kreise und Verweise auf
     sich selbst gehen; die Verknüpfungen setzt ein zweiter Durchgang),
   - **ändern**, was sich unterscheidet; Gleiches wird nicht angefasst,
   - **löschen**, was heute da ist und in der Sicherung fehlt, zuletzt und von den Detail- zu den Mastertabellen. Im
     Block werden die Verweise von aussen auf genau diese ids noch einmal gezählt; ist einer neu dazugekommen, scheitert
     der Block (Hindernis), und die Rücknahme greift.

   Datensätze, die seit der Sicherung nur weich gelöscht wurden, kommen über „ändern“ zurück (`deleted_at` leer).
   Geschrieben wird mit dem Query Builder (`insert`, `update` je Zeile über `id`, `whereIn('id')->delete()`), nicht
   über Eloquent und ohne Phasen: Es ist eine Wiederherstellung, keine fachliche Änderung. Regeln (B-142),
   Plugin-Listener, Webhooks (B-060), Nummernkreis-Vergabe und Benachrichtigungen laufen deshalb **nicht**.
5. **Datei-Angaben** in `record_files` (Hauptverbindung) im selben Muster abgleichen, im selben `batch()` wie der Block
   ihrer Datensätze (beide Verbindungen, Nr. 10); danach die Dateien aus der Sicherung auf die Disk kopieren. Dateien,
   die danach keine Angabe mehr haben, löscht später `files_prune` wie andere verwaiste Dateien; bis dahin sind sie noch
   da, falls etwas schiefgeht.
6. **Zähler der Schlüssel** je Tabelle auf `max(heutiger Zähler, grösste id)` setzen, **nie zurück**: Neue Datensätze
   dürfen keine ids erhalten, auf die das Protokoll oder andere Systeme noch zeigen. Neue Dialekt-Methode
   `DdlDialect::ensureIdentityAtLeast()`.
7. **Zähler der Nummernkreise** bleiben (Nr. 26); liegt eine eingespielte Nummer über dem Zähler (Zähler seither von
   Hand gesenkt), wird er angehoben wie bei Herkunft `import`.
8. Berechnete Felder und Summen neu berechnen (Unterarbeit `recompute` für die Tabellen der App), **App entsperren**,
   Protokoll, Ereignis `AppDataRestored` für Plugins (Minor der Plugin-API), Benachrichtigung an die startende Person.

**Rücknahme** (`CleansUp::abort()` bei Fehler oder Abbruch durch die Person): Die Sicherung aus Schritt 3 wird mit
**demselben Verfahren** eingespielt (Abgleich in Blöcken), danach wird entsperrt. Scheitert auch die Rücknahme, bleibt
die App gesperrt, die Super-Admins erhalten eine Benachrichtigung mit dem Namen der Sicherung, und `app:restore` auf der
Konsole kann sie erneut einspielen. Dieser Weg wird bei jedem Test der Wiederherstellung mitgeprüft.

**Verweise von aussen** (andere Apps zeigen über eine Schnittstelle auf Datensätze dieser App):

| Fall | Verhalten |
|---|---|
| Datensatz bleibt bestehen (gleiche `id`) | nichts zu tun. Darum wird abgeglichen statt ersetzt. |
| Datensatz wird gelöscht (seit der Sicherung neu), eine andere App zeigt darauf | **Hindernis**, mit Liste: „Vertrieb, Offertpositionen: 4 Datensätze zeigen auf Artikel, die seit der Sicherung neu sind“. Wahlweise „Verweise in anderen Apps leeren“ (ausdrücklich angehakt, mit Liste im Bericht und Protokolleintrag in der anderen App). Vorgabe: abbrechen. |
| Feld ist in der Sicherung nicht freigegeben, heute schon | unverändert: Freigaben sind Konfiguration, nicht Daten |

**Verweise nach aussen** (diese App zeigt auf freigegebene Tabellen anderer Apps): Zeigt ein Datensatz der Sicherung
auf einen Datensatz, den es in der anderen App nicht mehr gibt, wird der Verweis **geleert** und im Bericht genannt.
Die andere App wird nicht angefasst. Ohne Leeren würde der Fremdschlüssel das Einfügen ablehnen.

**Personen:** `created_by`/`updated_by` bleiben wie gesichert, auch wenn die Person inzwischen gelöscht ist (kein
Fremdschlüssel, Anzeige „gelöschte Person“, `UserNames`, Nr. 31). Ein künftiges Benutzer-Feld (B-020) wird wie ein
Verweis nach aussen behandelt.

**Protokoll:** kein Eintrag je Datensatz, sondern je Tabelle einer mit Anzahl eingefügt, geändert, gelöscht und der
Kennung der Sicherung (`run` = `restore:<uuid der Arbeit>`), auf der Hauptverbindung (Nr. 12). Die Verlaufsanzeige eines
Datensatzes zeigt danach „wiederhergestellt aus Sicherung vom …“ über diesen Eintrag. **Rückgängig** einer
Sammeländerung (`bulk_changes`, Nr. 28) und je Eintrag im Verlauf (`HistoryUndo`, Nr. 30) ist für Einträge vor der
Wiederherstellung gesperrt: Ihre Werte beziehen sich auf einen Stand, den es nicht mehr gibt.

**Neue Architekturentscheidung Nr. 34 (Entwurf): Wiederherstellen schreibt im Writer-Namensraum ohne Phasen.**
Der Abgleich liegt in `App\DynamicData\Write` (z. B. `BackupReconciler`) und läuft in `RecordWriter::batch()` mit
`WriteOptions::restore()`; er schreibt Rohwerte mit dem Query Builder ohne Vorher-/Nachher-Phasen, Plugin-Ereignisse und
Protokoll je Datensatz. *Warum:* Eine Wiederherstellung setzt einen früheren Zustand, der alle Prüfungen schon bestanden
hat; Phasen würden Werte verändern (Vorgaben, Nummernkreise, Übernehmen) und Regeln auslösen, die auf den Zustand von
damals schon reagiert haben. Mit `batch()` bleiben Transaktion auf beiden Verbindungen, Cursor und `afterCommit()` wie
beim übrigen Schreibweg (Nr. 10, 20). *Folge:* Herkunft `restore` ist die einzige ohne Phasen; die Sperre der App
schliesst aus, dass während des Abgleichs fachlich geschrieben wird; Architekturtest 3 erlaubt den Namensraum ohnehin.

**Neue Architekturentscheidung Nr. 33 (Entwurf, schon W1): Sperre der App im Schreibweg.** Die Sperre aus Abschnitt
4.2 prüft der `RecordWriter` in der Vorher-Phase mit `sharedLock()` auf der App-Zeile; Setzen wartet so auf laufende
Schreibvorgänge. Sie trägt ein Kennzeichen aus dem Zustand der Arbeit und verfällt ohne Verlängerung nach 10 Minuten. *Warum:* Eine Sperre nur in
der Oberfläche liesse Plugins, Arbeiten und die Plugin-API durch; eine Sperre ohne Ablauf bliebe nach einem
abgebrochenen Prozess stehen. *Folge:* eine Abfrage mehr je Schreibvorgang (nicht je Lesen, `QueryBudgetTest`
unberührt); Plugins sehen die Ablehnung als `BusinessRuleException` mit Code (Plugin-API: Code dokumentieren).

## 7. Aufbau hat sich seit der Sicherung geändert

Spalten werden über die **Feld-uuid** zugeordnet, nicht über den Namen. Ein seither umbenanntes Feld findet seine
Werte also wieder. Je Fall:

| Fall | Verhalten |
|---|---|
| Feld seither neu | Wert aus der Vorgabe des Feldes, sonst leer. Ist das Feld Pflicht ohne Vorgabe: Hindernis mit Hinweis „Vorgabe setzen oder Pflicht vorübergehend aufheben“ |
| Feld seither entfernt | Werte der Sicherung entfallen, Hinweis in der Vorschau |
| Typ seither geändert | übernehmen, wenn alle Werte passen (dieselbe Prüfung wie beim Aktualisieren, B-107 Etappe 6a: Typ, Länge, Pflicht, eindeutig, Feldregeln), sonst Hindernis mit Beispielen |
| Feld seither eindeutig | Werte der Sicherung auf Doppel prüfen (im Strom, je Feld), sonst Hindernis |
| Tabelle seither neu | bleibt unverändert. Zeigt sie auf Datensätze, die gelöscht würden: Hindernis wie bei Verweisen von aussen |
| Tabelle seither entfernt | Daten der Sicherung entfallen, Hinweis |
| angebundene Tabelle | nie Teil der Sicherung |

Will man den **Aufbau** auch zurück, geht das in zwei Schritten: zuerst „Aktualisieren …“ mit der `definition.json`
der Sicherung als Paket (Änderungsplan aus B-107 Etappe 6, mit allen Schutzregeln), danach die Daten wiederherstellen.
Der Dialog bietet das an, wenn er Unterschiede im Aufbau findet (W3).

**SAFT-Version:** Sicherungen mit gleicher oder älterer Format-Version lassen sich einspielen, neuere nicht. Die
Systemspalten der Designer-Tabellen ändern sich selten; kommt eine dazu, liefert die Format-Version eine Umsetzung mit.

## 8. Was bewusst nicht wiederhergestellt wird

| Bereich | Warum |
|---|---|
| Änderungsprotokoll | Es dokumentiert, was geschah, auch die „kaputte“ Änderung. Die Wiederherstellung kommt als eigener Eintrag dazu (Abschnitt 6). |
| Nummernkreise (B-135, Nr. 26) | Zähler bleiben beim heutigen Stand: Nummern seit der Sicherung wurden vielleicht schon verschickt (Rechnungen). Lücken sind erlaubt, doppelte Nummern nicht. |
| Arbeiten, Sammeländerungen (B-133), Postausgang (B-060), Läufe (B-142) | Verlauf, keine Daten. Rückgängig aus der Zeit vor der Wiederherstellung wird gesperrt (Abschnitt 6). |
| Datenstände `ds_*` | Kopien einer externen Quelle, jederzeit neu zu ziehen |
| Konfiguration | über Aktualisieren mit der Definition der Sicherung (Abschnitt 7) |

## 9. Zusammenspiel

| Bereich | Verhalten |
|---|---|
| Apps (B-107) | Seite „Apps“ mit Aktion „Sicherungen …“; Sperre ähnlich „deaktiviert“, aber für alle, auch den Super-Admin; Aktualisieren (`ChangeExecutor`) und Entfernen (`AppRemover`) sichern künftig zusätzlich die App in `saft-appdata/1` (W1, synchron über `startAndDrive()`, solange diese Aktionen selbst nicht als Arbeit laufen) |
| Arbeiten (Nr. 19–23) | zwei neue Arten `app_backup`, `app_restore`; Seite „Arbeiten“ zeigt sie; Ergebnis der Sicherung ist die Datei in `storage/backups/apps`, nicht eine Ergebnisdatei für 24 h |
| Aufgaben | neue Aufgabenart „App sichern“ (`app_backup`): Parameter App (eine oder alle), „mit Dateien“, Aufbewahrung; `run()` startet je App die Arbeit und wartet mit `drive()` (Muster `SnapshotRefreshTask`), läuft eine Sicherung derselben App schon → `TaskSkipped`. Eine Aufgabe für eine App gehört zur App (`scheduled_tasks.app_id`), ruht also, wenn die App deaktiviert ist |
| Vollsicherung `db_backup` | unverändert; kein zusätzlicher Schalter, die App-Sicherungen plant die eigene Aufgabenart |
| Rechte | neues Recht `apps.backup` (Migration wie die übrigen `apps.*`), Rolle Administrator ab Werk; Super-Admin über `User::isSuperAdmin()` (Nr. 9) |
| Eigene Datenbank je App (B-109) | `saft-appdata/1` ist die „Sicherung und Wiederherstellung je App“ unabhängig vom Speicherort und der Weg für den **Umzug** einer App in eine eigene Datenbank: sichern, Verbindung umstellen, einspielen |
| App mit Daten kopieren | „Sicherung als Kopie einspielen“: App aus `definition.json` als Kopie installieren (neues Präfix, Etappe 4b) und die Daten hineinladen (W3) |
| Zeilenrechte (B-020) | gelten nicht: Sicherung und Wiederherstellung lesen mit dem Query Builder für die ganze App (keine Lesestelle über `DynamicRecord`, Nr. 24) |
| App-Administrator (B-187, [APP_ADMIN.md](APP_ADMIN.md) §4, abgestimmt 05.12.2026) | Recht `apps.backup` wird ein App-Recht (Etappe A4) und lässt sich damit je App vergeben; Wiederherstellen für App-Admins erst dann, nur aus Sicherungen dieser App und nie mit „Verweise in anderen Apps leeren“ |
| Regeln (B-142), Plugins | laufen beim Einspielen nicht. Plugins können über ein Ereignis `AppDataRestored` eigene Zwischenspeicher leeren (Minor der Plugin-API, Schnappschuss `plugin-api.json`). |
| CLI | `app:backup {app?} {--without-files}`, `app:restore {app} {datei} {--dry-run}` für Server ohne Oberfläche und für Tests; beide treiben die Arbeit mit `startAndDrive()` |
| Handbücher | Administratorhandbuch (neuer Abschnitt Sicherung und Wiederherstellung je App, Anleitung für Vollsicherungen von vor W1) und FAQ („Ich habe Daten kaputt gemacht“) in vier Sprachen; Sysadmin-Handbuch (Ordner `storage/backups/apps` mit an einen anderen Ort kopieren, Aufgabenart, CLI) in zwei; Anwenderhandbuch: Meldungen „App wird gesichert“ und „Wiederherstellung läuft“ |

## 10. Etappen

| Etappe | Inhalt | Umfang |
|---|---|---|
| **W1 App-Sicherung** | Sperre der App „nur lesbar“ (Migration, Writer, Oberfläche, Arbeiten, Aufgaben, Nr. 33); Format `saft-appdata/1` mit Manifest, Definition, Tabellen, Datei-Angaben und Dateien; Arbeit `app_backup`; Aufgabenart „App sichern“ mit Aufgabe ab Werk; Recht `apps.backup`; `app:backup`; „Sicherungen …“ auf der Seite „Apps“ mit Liste, „Jetzt sichern“, Herunterladen, Löschen; Aufräumen je App; App-Sicherung vor Aktualisieren und Entfernen | mittel |
| **W2 App wiederherstellen** (umgesetzt 28.11.2026, Abschnitt 13) | Arbeit `app_restore` mit Prüf- und Schreibphase, Vorschau mit „Änderungen seit der Sicherung“ und wer zuletzt geschrieben hat, Sperre „ganz“, Abgleich im Strom, Verweise von aussen und nach aussen, Zuordnung über Feld-uuid, Zähler, automatische Rücknahme, Bericht und Protokoll, Rückgängig sperren, `AppDataRestored`, `app:restore` mit `--dry-run`, Architekturentscheidung Nr. 34 | gross |
| **W3 Erweiterungen** | Hochladen von Sicherungen anderer Systeme; Aufbau mit zurückholen (Aktualisieren mit `definition.json`); Sicherung als Kopie der App einspielen; einzelne Tabellen statt ganzer App; Excel „Änderungen seit der Sicherung“; Verschlüsselung | mittel |
| **W4 Ganze Datenbank** | Wiederherstellen der Vollsicherung über die Oberfläche: Wartungsmodus für alle, Sicherung des aktuellen Stands, Ausführen ausserhalb des Web-Requests (`db:restore` als Prozess), Prüfung des Migrationsstands (neuer → ablehnen, älter → danach `migrate`), Seitendatei `<name>.json` mit SAFT-Version und Migration bei jeder neuen Vollsicherung | mittel |

W1 ist auch ohne W2 nützlich: Die Sicherungen entstehen ab sofort, und im Notfall kann ein Entwickler sie mit
`app:restore` einspielen, sobald W2 da ist. W4 ist bewusst zuletzt: Wer die ganze Datenbank zurück will, braucht
meist ohnehin den Server, und für den häufigen Fall „eine App hat etwas kaputt gemacht“ ist W2 der richtige Weg.

## 11. Entschiedene Fragen (28.11.2026)

| Nr. | Frage | Entscheid |
|---|---|---|
| 1 | Wer darf sichern und wiederherstellen? | Liste und „Jetzt sichern“ mit neuem Recht `apps.backup`; Herunterladen, Löschen und Wiederherstellen nur der Super-Admin. Wiederherstellen für App-Admins erst mit B-187. |
| 2 | Einzelne Datensätze aus einer Sicherung zurückholen | eigenes Thema im Backlog (als gewöhnliches Bearbeiten wie Nr. 30), nicht in W1–W3 |
| 3 | Häufigkeit und Aufbewahrung | ab Werk eine Aufgabe „Alle Apps sichern“, täglich nachts, eingeschaltet; Aufbewahrung einfach je Aufgabe (N neueste, älter als X Tage), keine Generationen; weitere Aufgaben je App von Hand |
| 4 | Verschlüsselung | nicht in W1/W2 (Dateirechte 0600 wie die Vollsicherung); optional in W3 (ZIP mit AES-256, Kennwort aus der `.env`) |
| 5 | Laufende Bearbeitungen | warten, dann sperren: keine Sperre, solange eine schreibende Arbeit der App läuft; laufende Schreibvorgänge enden vorher; Speichern während der Sperre wird mit Meldung abgelehnt, die Eingaben bleiben; vor einer Wiederherstellung zeigt der Dialog, wer zuletzt geschrieben hat |
| 6 | Vollsicherungen vor W1 | kein Werkzeug, Anleitung im Administratorhandbuch |
| 7 | Gleichbleibender Stand der Sicherung über mehrere Schritte | App während der Sicherung nur lesbar sperren (Abschnitt 4.2) |
| 8 | Arbeitstabellen oder Abgleich im Strom | Abgleich im Strom über die nach `id` sortierten JSON Lines, keine Arbeitstabellen `rs_*` |

## 12. Änderungen gegenüber dem Entwurf vom 23.11.2026

| Thema | Entwurf | Jetzt |
|---|---|---|
| Hintergrund | „Muster wie Aufgaben bzw. Lauf der Regel-Engine“, bei kleinen Apps synchron | Arbeiten `app_backup`, `app_restore` (Nr. 19); kleine Apps über `startAndAdvance()` |
| Geplante Sicherung | Option „Apps zusätzlich einzeln sichern“ in „Datenbank sichern“ | eigene Aufgabenart „App sichern“; `db_backup` bleibt unverändert |
| Gleicher Stand | eine Lese-Transaktion `REPEATABLE READ` über alles | App während der Sicherung nur lesbar (Abschnitt 4.2) |
| Einspielen | eine Transaktion über den ganzen Abgleich auf `app_data`, Rücknahme nur bei Fehlern in Schritt 5/6 | Blöcke mit eigener Transaktion über `RecordWriter::batch()`, Rücknahme über `CleansUp::abort()` auch bei Abbruch (Nr. 20, 21, 27) |
| Schreibweg | „Query Builder, nicht Eloquent“ ohne Einordnung | im Writer-Namensraum mit `WriteOptions::restore()`, Architekturentscheidung Nr. 34 |
| Arbeitstabellen | `rs_*` über `DynamicSchemaService` | Abgleich im Strom (Entscheid 8) |
| Sperre | nur bei der Wiederherstellung, nur Oberfläche | schon bei der Sicherung („nur lesbar“, W1), im `RecordWriter` mit `sharedLock()`, mit Kennzeichen und Ablaufzeit, Aufgaben und Arbeiten der App eingeschlossen (Nr. 33) |
| Rechte | Super-Admin | `apps.backup` für Liste und „Jetzt sichern“, Rest Super-Admin |
| Rückgängig | Sammeländerung gesperrt | auch Rückgängig je Eintrag im Verlauf (Nr. 30) |
| Liste der Sicherungen | aus den ZIP-Dateien | Seitendatei `.saftapp.json` je Sicherung |
| Vor Aktualisieren/Entfernen | zusätzlich „App-Daten zurücksetzen“ | nur Aktualisieren und Entfernen (Zurücksetzen gibt es nur als Demo-Reset) |

## 13. Umsetzung W2 (28.11.2026)

W2 ist umgesetzt wie in Abschnitt 5–7 beschrieben, mit diesen Abweichungen und Präzisierungen:

| Thema | Konzept | Umgesetzt |
|---|---|---|
| Schreibweg | `BackupReconciler` im Namensraum `App\DynamicData\Write`, `WriteOptions::restore()` | `App\Apps\Backup\AppDataReconciler` ausserhalb des Writer-Namensraums, Rohwerte in der Transaktion des Schritts (`WritesRecords`, `RecordWriter::batch()`), je Schritt ein Sicherungspunkt; neue Architekturregel 5 mit begründeten Ausnahmen; Entscheidung Nr. 34 |
| Reihenfolge | einfügen, ändern, zuletzt löschen | **zuerst löschen** (Datensätze seit der Sicherung neu), dann einfügen/ändern ohne Verknüpfungen innerhalb der App, dann Verknüpfungen, dann `record_files`: so ist ein eindeutiger Wert frei, bevor ein zurückkommender Datensatz ihn braucht; `nullOnDelete` innerhalb der App schadet nicht, weil die Werte der Sicherung danach gesetzt werden |
| Prüfen | Probelauf, danach zweite Arbeit prüft erneut ohne Sperre, dann sperren | Probelauf (`dry_run`) ohne Sperre für die Vorschau; die zweite Arbeit **sperrt zuerst** (wartet bis 10 Min. auf schreibende Arbeiten) und prüft dann bei festem Stand |
| Sperre | „ganz gesperrt“ | Art `restore` sperrt auch das Lesen über `DataAccess` (alle, auch Super-Admin): Datenansicht 423 „Wiederherstellung läuft“, Menüeinträge ausgeblendet, Auswertungen und Kacheln mit eigener Meldung; `app_restore` zählt in der Sperre nicht als schreibende Arbeit (sie sperrt selbst) |
| Neuberechnen | Unterarbeit `recompute` | direkt in den Schritten (`Recalculator::recomputeBlock()`), weil eine neue schreibende Arbeit bei gesperrter App nicht startet |
| Rücknahme | `CleansUp::abort()` | Fehler in einem schreibenden Schritt: Umschalten auf Modus „rollback“ in derselben Arbeit, Schritt für Schritt mit der Sicherung „vor Wiederherstellen“, danach endet die Arbeit als fehlgeschlagen; Abbruch durch die Person oder abgebrochene Prozesse: `abort()` nimmt in einem Zug zurück. Scheitert auch das: Art `restore_failed` (5 Jahre, TIMESTAMP-Grenze von MySQL), Nachricht an die Super-Admins, `app:restore … --recover` |
| Verweise von aussen | Hindernis, wahlweise „Verweise in anderen Apps leeren“ | nur Hindernis; das Häkchen kommt mit B-187/W3 in Frage. Seither neue Tabellen der App gelten wie andere Apps als „von aussen“ |
| Zähler | `ensureIdentityAtLeast()` | PostgreSQL `setval` (nie zurück); MySQL/MariaDB ohne Wirkung, InnoDB hebt `AUTO_INCREMENT` beim Einfügen selbst an, ein `ALTER TABLE` würde die Transaktion committen |
| Dialog | vier Schritte | „Wiederherstellen …“ startet den Probelauf; Vorschau und Bestätigung als Assistent mit zwei Schritten (Vorschau mit Häkchen; Sperre, wer in den letzten 15 Minuten geschrieben hat, Name der App); grosse Apps über die Seite der Arbeit mit „Vorschau öffnen“; Bericht auf der Seite der Arbeit |
| Protokoll | je Tabelle ein Eintrag | `data_restored` je Tabelle und für die App (bzw. `restore_rolled_back`), im Verlauf jedes Datensatzes als Zeile „Wiederhergestellt aus Sicherung vom …“; Rückgängig im Verlauf und bei Sammeländerungen für ältere Einträge gesperrt |
| Plugin-API | Minor | 1.12 mit `AppDataRestored` (App-uuid, Sicherung, Tabellen) nach dem Commit |
| Aufräumen | Sicherung „vor Wiederherstellen“ nicht vor der Wiederherstellung löschen | zusätzlich bleibt die Quelle der Wiederherstellung beim Aufräumen nach der Sicherung „vor Wiederherstellen“ stehen |
