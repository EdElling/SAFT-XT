# Konzept: Prozesse und Befehle (Prozess-Engine mit Regeln) in SAFT XT

Stand: 04.12.2026, Fragen 10–18 entschieden am selben Tag · Status: **Zuschnitt abgestimmt** (#146, 04.12.2026); Etappen noch ohne Issues · Backlog: B-142
(EdElling/SAFT-XT-planung#27), Abstimmung EdElling/SAFT-XT-planung#146 · Teile: [RULES.md](RULES.md) (Regeln:
Auslöser, Bedingung, Phasen vorher und nachher) · Bezug: [AI_AGENTS.md](AI_AGENTS.md) (B-051),
[FORMULA_SPEC.md](FORMULA_SPEC.md), [ROW_ACCESS.md](ROW_ACCESS.md), [BULK_EDIT.md](BULK_EDIT.md),
[APPS.md](APPS.md), [DOCUMENTS.md](DOCUMENTS.md), [REST_CONNECTIONS.md](REST_CONNECTIONS.md)

## Inhalt

- [1. Ziel und Leitlinie](#1-ziel-und-leitlinie)
- [2. Begriffe](#2-begriffe)
- [3. Was es gibt und was davon trägt](#3-was-es-gibt-und-was-davon-trägt)
- [4. Vorhandene Lösungen und Empfehlung](#4-vorhandene-lösungen-und-empfehlung)
- [5. Befehlskatalog](#5-befehlskatalog)
- [6. Prozessdefinition `saft-process/1`](#6-prozessdefinition-saft-process1)
- [7. Instanz und Ausführung](#7-instanz-und-ausführung)
- [8. Läufe: die Prozessvorlage für Mengen](#8-läufe-die-prozessvorlage-für-mengen)
- [9. Regeln im Prozessmodell](#9-regeln-im-prozessmodell)
- [10. Menschen im Prozess](#10-menschen-im-prozess)
- [11. Ad-hoc-Prozesse durch einen KI-Agenten](#11-ad-hoc-prozesse-durch-einen-ki-agenten)
- [12. Bedienung](#12-bedienung)
- [13. Abgrenzung: was wofür](#13-abgrenzung-was-wofür)
- [14. Architekturentscheidungen](#14-architekturentscheidungen)
- [15. Etappen](#15-etappen)
- [16. Offene Fragen](#16-offene-fragen)

## 1. Ziel und Leitlinie

Der erste Vorschlag (RULES.md, 27.11.2026) beschrieb eine **Regel-Engine**: ein Ereignis, eine Bedingung, Aktionen,
dazu Läufe über eine Menge. Lange Abläufe mit Wartezuständen und Genehmigungen schloss er aus. Der Kommentar zu #27
(01.12.2026) gibt die Richtung für die Überarbeitung vor:

> Ist hier nicht eigentlich eher eine Prozess-Engine gemeint, die aufgrund von Regeln angestossen wird oder
> Entscheidungen trifft? […] zum Erstellen von (Verarbeitungs-)Prozessen brauche ich eine Repräsentation von Abläufen
> aus Regeln und Aktionen (und eine Persistierung dessen in der DB). […] am Ende soll es ad-hoc-Prozesse geben, die
> durch einen KI-Agenten vorgeschlagen, ausgeführt und kontrolliert werden können. Das Konzept der Aktion sollte so
> verallgemeinert werden, dass sie die gesamte (Fach-)Applikation steuern können.

Daraus folgen drei Ziele:

1. **Ein Befehlskatalog über die ganze Fachanwendung.** Datensätze suchen, anlegen, ändern, löschen und
   wiederherstellen, Auswertungen ausführen und verwalten, Daten exportieren und importieren, Dokumente erzeugen,
   benachrichtigen. Dieselben Befehle nutzen Regeln, Prozesse, der KI-Agent, Plugins und später REST und MCP. Jeder
   Befehl prüft Rechte und Zeilenrechte, kann einen Probelauf und sagt, ob und wie er sich zurücknehmen lässt.
2. **Prozesse als Daten.** Ein Ablauf besteht aus Schritten (Befehle, Entscheidungen, Schleifen über Mengen,
   Wartepunkte, Schritte für Menschen). Er wird durch Regeln, Zeitplan, von Hand, durch den Agenten oder einen anderen
   Prozess angestossen. Er ist als Definition in der Datenbank gespeichert, jede Ausführung als **Instanz** mit
   Zustand, Wartepunkt und Protokoll.
3. **Ad-hoc-Prozesse durch einen KI-Agenten.** Der Agent schlägt eine Definition vor, die Person gibt sie mit Grenzen
   frei, SAFT führt sie aus, der Agent und die Person überwachen sie und können sie abbrechen. Die Grundsätze aus
   AI_AGENTS.md gelten unverändert: Das Modell übersetzt, SAFT führt aus, der Mensch sieht die Daten.

Die bisherigen **Ereignisregeln** und **Läufe** sind Sonderfälle dieses Modells (Abschnitte 8 und 9).

**Nicht Ziel:** eigene Formulare und Masken, komplexe Fachlogik (Preislogik, Buchhaltung, Optimierung), frei
programmierbarer Code in Definitionen und eine vollständige BPMN-Engine. Diese Dinge bleiben Aufgabe der Plugins; ein
Plugin kann aber Befehle und Formelfunktionen beisteuern, die Prozesse dann nutzen.

## 2. Begriffe

| Begriff | Bedeutung |
|---|---|
| **Befehl** | Eine benannte Fähigkeit der Anwendung mit Eingabeschema, Rechteprüfung, Wirkungsklasse, Probelauf und Rücknahme, z. B. `record.create` (Abschnitt 5) |
| **Wirkung** | Was ein Befehl tut: lesen, Daten schreiben, Struktur ändern, nach aussen wirken (E-Mail, Webhook) |
| **Prozessdefinition** | JSON nach `saft-process/1`: Auslöser, Parameter, deklarierte Wirkung, Grenzen, Blöcke (Abschnitt 6) |
| **Art** (`kind`) | `rule` (Regel, sofort beim Speichern), `run` (Lauf über eine Menge), `process` (allgemeiner Ablauf) |
| **Instanz** | Eine Ausführung einer Definition, gespeichert mit Zustand, Variablen, Position und Protokoll (Abschnitt 7) |
| **Stück** | Der Teil einer Instanz zwischen zwei Wartepunkten; er läuft als Arbeit (`WorkType`) |
| **Wartepunkt** | Die Instanz ruht, bis eine Zeit erreicht, eine Bedingung erfüllt, ein Ereignis eingetreten oder ein menschlicher Schritt erledigt ist |
| **Haltepunkt** | Ein menschlicher Schritt „Freigeben“, den der Prüfer vor heiklen Befehlen von sich aus einfügt |
| **Freigabe** | Zustimmung einer berechtigten Person zu einer Definition (gespeichert) oder einem Vorschlag (ad hoc), mit Grenzen |
| **Kopf je Kennung** | Eintrag je Ausführung mit Kennung `run` (`process:<uuid>`, `bulk:<uuid>`, `assistant:<uuid>`), über den Protokoll und Rücknahme laufen |

## 3. Was es gibt und was davon trägt

| Baustein | Heute | Trägt | Zu eng bzw. fehlt |
|---|---|---|---|
| `RecordWriter` mit `WriteOptions` (Nr. 11, 27) | ein Schreibweg; Herkunft, Kennung `run`, Version, `trial()`, `savepoint()`, `afterCommit()` | Alle Datensatz-Befehle schreiben darüber, Probelauf ist echt | Herkunft für Prozesse und Agent fehlt (`process`, `assistant`) |
| Arbeiten (`WorkType`, Nr. 19–21) | wiederaufnehmbare Schritte, Journal, `CleansUp`, drei Treiber, auch ohne Queue-Worker | Jedes Stück einer Instanz ist eine Arbeit | Kein Wartezustand – und keiner nötig: die **Instanz** wartet, nicht die Arbeit (wie die Sitzung in AI_AGENTS V4) |
| Geplante Aufgaben (`TaskType`) | Zeitplan mit Laufprotokoll | Zeitauslöser und Weckzeiten über **eine** Aufgabenart „Prozesse fortsetzen“ | `parameterFields()` nur als Filament-Komponenten (V14 `DescribesParameters`) |
| Ereignisse an `DynamicRecord` | `RecordSaving`/`Saved`/`Deleting`/`Deleted` über alle Wege | Auslöser für Regeln und Ereignis-Wartepunkte | – |
| Plugin-API `DataTable` | `query`, `find`, `create`, `update`, `delete`, Dateien, mit Rechten und Zeilenrechten (API 1.13) | Kern der Datensatz-Befehle | Kein Katalog, keine Beschreibung für Maschinen |
| Formelsprache, `FormulaContextKind`, Formeleditor (Nr. 42–46) | Bedingungen, Werte, Ergebnistyp, Matrix je Stelle | Bedingungen, Werte, Auswahl in Prozessen; neue Arten `Rule`, `Process` | `changed()`, `old()`, `param()`, `has_role()`, `me()` |
| Zeilenrechte (Nr. 37–41) | Scope voreingestellt, Ausnahmen aus `read-sites.json` | Befehle als Person lesen gefiltert | Lesen einer gespeicherten Definition braucht eine begründete Ausnahme (Nr. 49) |
| Sammeländerung, `bulk_changes` (Nr. 27–29) | Vorschau, Probelauf, Blöcke, Journal, Rücknahme über Kopf | Vorbild für Vorschau, Ausführung je Treffer und Rücknahme | Kopf hängt an **einer** Tabelle (Nr. 29) |
| Auswertungen (`ReportDefinition`, `ReportRunner`) | rechtegeprüfte Abfragesprache, Satz in Worten | Befehle `report.run`, `count` | Verwaltung von Auswertungen ohne Befehl |
| Dokumente, Export, Import | `DocumentsWork`, `ExportWork`, `RecordImportWork` | Befehle, die eine Arbeit starten | – |
| Werkzeugschicht (AI_AGENTS V2) | Konzept | Datenstufe, Register, gleiche Schicht für innen und aussen | **Zweiter Katalog** neben den Aktionen der Regeln: geht im Befehlskatalog auf |
| RULES.md §6 Aktionen | Konzept | Typen mit festen Parametern, Werte als Formeln | an Phase, Grundtabelle und Master/Kinder gebunden; kein Löschen, Suchen, Auswerten, Import/Export, keine Struktur |
| RULES.md §8 Läufe, §8.7 | Konzept | Definition statt ID, flüchtige Läufe, Kopf je Kennung | nur eine Form (Auswahl → Vorschau → je Treffer) |

**Einschätzung:** Die Ausführung (Writer, Arbeiten, Aufgaben, Probelauf, Rücknahme) ist da. Es fehlen der Katalog als
Vertrag, die Definition mit Blöcken, die gespeicherte Instanz mit Wartepunkten und „Meine Aufgaben“.

## 4. Vorhandene Lösungen und Empfehlung

Geprüft am 04.12.2026, ergänzt die Tabelle in RULES.md §3 (Ausdruckssprachen):

| Kandidat | Was es ist | Bewertung |
|---|---|---|
| `symfony/workflow` | Zustandsautomaten und Workflow-Netze für Objekte, Markierung im Objekt, Ereignisse an Übergängen | Kein Instanzspeicher mit Variablen, keine Timer, keine Schritte für Menschen, Definition in PHP oder YAML. Passt zu einem späteren **Statusmodell** je Auswahlfeld (Frage 3), nicht als Prozess-Engine. |
| Durable Workflow (`durable-workflow/workflow`, früher Laravel Workflow) | Dauerhafte Abläufe als PHP-Code (Fibers), Verlauf in der DB, Signale, dauerhafte Timer, Ausführung über Laravel-Queues | Abläufe sind **Code**, nicht Daten: Weder Table-Designer noch KI können sie als prüfbare Definition erzeugen. Setzt einen Queue-Worker voraus (Strato ohne), Version 2 ist am 04.12.2026 noch Alpha. **Nicht als Grundlage.** Wir übernehmen die Ideen: Schrittprotokoll als Ereignisfolge, Signale, Timer als Daten. |
| BPMN-Engines in PHP (`phpmentors/workflower`, `bingo-soft/jabe`, `saccharine/bpmn-engine`, `small/swoole-workflow`) | BPMN 2.0 ganz oder teilweise | Keine gepflegte, vollständige Engine; teils experimentell, teils Swoole oder Durable Workflow nötig. BPMN ist für Anwender und für die KI zu gross. **Verworfen.** Eine Anzeige als BPMN-Diagramm bleibt später möglich. |
| Camunda, Zeebe, Flowable, Temporal | Prozess-Engines als eigener Dienst (Java bzw. Temporal-Server) | Eigener Dienst, nicht auf Webspace. **Verworfen** (wie RULES.md §3). |
| n8n, Node-RED, Zapier | Externe Automatisierung | Ausserhalb von SAFT, ohne Transaktion, Rechte und Protokoll. Später über Webhooks (B-060) und REST (B-023) anbindbar. |
| `laravel/mcp` | Offizielles Laravel-Paket für MCP-Server: Werkzeuge mit JSON-Schema, Validierung | **Empfohlen für die MCP-Oberfläche** des Befehlskatalogs (Etappe P7). Neue Abhängigkeit, wird dort entschieden. |
| Werkzeugaufrufe der Messages-API (Anthropic, OpenAI-kompatibel) | `tool_use`/`tool_result` | Wie AI_AGENTS V1: eigene Schleife in SAFT, Werkzeuge = Befehle mit Datenstufe. |

**Empfehlung:** eine **eigene, schlanke Engine** auf Arbeiten, Aufgaben, `RecordWriter` und Formelsprache. Die
Definition ist JSON aus Blöcken, die Instanz eine Systemtabelle, die Ausführung eine Arbeit je Stück. Der Aufwand
liegt in Rechten, Transaktion, Protokoll, Apps und Bedienung; dabei hilft keine Bibliothek, und jede würde eine zweite
Ausführung neben den Arbeiten oder einen Queue-Worker mitbringen.

## 5. Befehlskatalog

### 5.1 Vertrag

Ein Befehl ist eine Klasse mit diesem Vertrag (Arbeitsname `App\Commands\Command`, Register `config/commands.php`
und `SaftPlugin::commands()`, wie `WorkType` und `TaskType`):

| Angabe | Inhalt |
|---|---|
| `key()` | stabiler Schlüssel, z. B. `record.update` |
| `label()`, `describe(array $input)` | Name und Satz in Worten je Sprache (für Freigabe und Protokoll) |
| `inputSchema()`, `outputSchema()` | JSON-Schema; Tabellen und Felder als Namen, in der App-Definition als stabile Schlüssel |
| `effect()` | `read`, `write`, `structure`, `external` (Wirkungsklasse) |
| `authorize(Actor, array $input)` | Rechte und Zeilenrechte des handelnden Akteurs (5.4) |
| `trial()` | `real` (über `RecordWriter::trial()`), `describe` (nur beschreiben) oder `none` |
| `undo()` | `change_set` (über den Kopf je Kennung), `trash` (Papierkorb), `none` |
| `dataLevel()` | Datenstufe des Ergebnisses für die KI (AI_AGENTS 5.2) |
| `run(array $input, CommandContext): CommandResult` | Ausführung; Ergebnis mit Zählungen, angelegten Schlüsseln, Hinweisen |

Befehle mit `undo: none` und Wirkung `external` oder `structure` gelten als **heikel**: Der Prüfer setzt in Prozessen,
die nicht von der Person selbst ausgelöst sind, einen Haltepunkt davor (6.5), und Agenten-Vorschläge zeigen sie einzeln.

### 5.2 Katalog

| Familie | Befehle | Wirkung | Probelauf | Rücknahme | Etappe |
|---|---|---|---|---|---|
| Datensätze lesen | `record.search`, `record.get`, `record.count`, `record.statistics` | read | – | – | P1 |
| Datensätze schreiben | `record.create`, `record.update`, `record.update_where`, `record.delete`, `record.restore` | write | real | change_set bzw. trash | P1 (`update_where` P1b) |
| Dateien | `file.attach`, `file.detach` | write | real | change_set | P4 |
| Mitteilungen | `notify` (Glocke), `mail` | external | describe | none | `notify` P1, `mail` P4 |
| Auswertungen | `report.run`, `report.create`, `report.update`, `report.delete` | read bzw. structure | describe | wie Struktur (Frage 13) | P4 |
| Ein- und Ausgabe | `export.start`, `import.start`, `document.generate` | read, write, external | describe | change_set (Import, Dokument im Dateifeld) | P4 |
| Arbeiten | `work.start` (nur Arbeiten mit `DescribesParameters`) | je Arbeit | describe | je Arbeit | P4 |
| Struktur | Menüs, Vorlagen, geplante Aufgaben anlegen oder ändern | structure | describe | Anlegen: Löschen des angelegten Objekts, solange unverändert; Ändern und Löschen: none (Frage 13) | P4, nur über Freigabe |
| Nach aussen | `webhook` | external | describe | none | P7 |
| Plugins | Befehle aus `SaftPlugin::commands()` | je Befehl | je Befehl | je Befehl | P7 |

Nicht im Katalog: Tabellen und Felder ändern (`DynamicSchemaService`, bleibt Table-Designer und dessen Assistent),
Benutzer und Rollen, Datenbankverbindungen, Einstellungen. Systemverwaltung durch Prozesse ist eine eigene Frage
(AI_AGENTS Frage 7).

### 5.3 Ausführer

Ein `CommandExecutor` führt jeden Befehl aus, gleich woher der Aufruf kommt:

- **Zwei Ausführungsarten:** Datensätze über den `RecordWriter` (Phasen, Prüfungen, Nummernkreise, Plugin-Listener,
  Regeln); Struktur über die Eloquent-Models mit Policies und `LogsActivity`.
- **Herkunft und Kennung:** `WriteOptions` bekommt die Herkunft `process` (gespeicherte Definition) und `assistant`
  (Vorschlag des Agenten, AI_AGENTS V4); die Kennung `run` ist die der Instanz.
- **Wirkungen nach aussen** gehen über `WriteContext::afterCommit()` erst mit dem Commit des Schritts bzw. Blocks
  hinaus; im Probelauf gar nicht.
- **Idempotenz:** Jeder Schritt einer Instanz hat einen Schlüssel aus Instanz, Schritt und Treffer. Wird ein Stück
  nach einem Abbruch wiederholt, überspringt der Ausführer fertige Schritte (Journal wie `BulkRecordsWork`).
- **Grenzen:** Der Ausführer zählt je Instanz geschriebene Datensätze, Mails und Befehle und hält die Instanz an,
  sobald eine Grenze der Freigabe erreicht ist (6.1, 11).

### 5.4 Rechte: wer handelt

| Fall | Handelnder Akteur | Rechte |
|---|---|---|
| Ad hoc durch die Person (Knopf, Lauf von Hand) | die Person | ihre Tabellenrechte und Zeilenrechte, wie in der Datenansicht |
| Vorschlag des Agenten | die Person, die freigibt | ebenso; der Agent hat keine eigenen Rechte (AI_AGENTS Entscheidung 3) |
| Gespeicherte Regel oder gespeicherter Prozess | die **Freigabe** der Definition | die **deklarierte Wirkung**: Befehle je Tabelle, die die Definition nennt (6.1). Beim Freigeben muss die freigebende Person diese Rechte selbst haben. Zur Laufzeit wird gegen die Deklaration geprüft, nicht gegen die auslösende Person. |

Damit bleibt der Fall aus RULES.md §7.4 möglich („der Verkauf braucht kein Schreibrecht auf *Lieferungen*“), ohne
`withoutAuthorization()` pauschal zu erlauben:

- **Lesen in Bedingungen und Auswahlen** gespeicherter Definitionen ist eine Lesestelle mit `scope: system`,
  begrenzt auf die deklarierten Tabellen, eingetragen in `read-sites.json` mit Begründung (Nr. 37). Ad hoc und beim
  Agenten liest der Befehl mit `scope: person`.
- **Prüfregeln** der Zieltabelle (Pflicht, Feld- und Tabellenregeln, Plugin-Regeln) gelten immer.
- **App-Grenze:** Geschrieben wird nur in Tabellen der eigenen App; freigegebene Tabellen anderer Apps sind lesbar
  (wie Auswertungen). Angebundene Tabellen sind kein Schreibziel.
- **Verliert** die freigebende Person Rechte oder wird ihr Konto deaktiviert, prüft SAFT die betroffenen Freigaben
  sofort (bei Änderungen an Rollen, Rechten und Konten) und zusätzlich bei jedem Start einer Instanz. Ist eine
  Freigabe ungültig, wird die Definition inaktiv, laufende Instanzen gehen auf `paused`, und wer die Prozesse der App
  verwaltet, bekommt eine Meldung; weiter geht es erst mit einer neuen Freigabe (Frage 17).
- **Im Änderungsprotokoll** bleibt `causer` die auslösende Person (bei Zeitplan: keine), dazu `via: process`,
  Definition und Version.

`user()` ist die auslösende Person, `has_role('Name')` deren Rollen; ohne Person (Zeitplan, Fortsetzung nach einem
Wartepunkt ohne menschlichen Schritt) ist `user()` leer und `has_role()` falsch. Eine Umsetzung für Zeilenrechte und
Prozesse, gemeinsam mit B-020 Z4 (#142); siehe RULES.md §5.

### 5.5 Oberflächen

| Aufrufer | Nutzt den Katalog als | Datenstufe |
|---|---|---|
| Regel (RULES.md) | Aktion der Phase nachher | – |
| Prozess | Schritt (6.2) | – |
| KI-Agent | Werkzeug; lesende Befehle direkt, schreibende nur als Teil eines Vorschlags (11) | je Befehl, Höchststufe der Installation |
| Plugin | `Saft::command($key, $input)` als Person, mit Probelauf (Plugin-API Minor, ab P1a); eigene Befehle über `SaftPlugin::commands()` ab P7 (Frage 15) | – |
| REST-API (B-023), MCP (B-033) | Endpunkt bzw. Werkzeug je Befehl, Token je Person | je Befehl |

Die Werkzeugschicht aus AI_AGENTS V2 geht damit im Befehlskatalog auf: Ein Werkzeug ist ein Befehl mit Beschreibung
für das Modell. Werkzeuge, die keine Befehle sind (`schema`, `pages`, `validate`, `propose_process`), bleiben in
`app/Ai/Tools`.

## 6. Prozessdefinition `saft-process/1`

Der erste Vorschlag nannte das Format `saft-rule/1`. Gebaut ist davon nichts; es geht in `saft-process/1` mit der
Angabe `kind` auf.

### 6.1 Aufbau

| Teil | Inhalt |
|---|---|
| `format`, `kind` | `saft-process/1`; `rule`, `run` oder `process` |
| `app`, `key`, `version` | App, stabiler Schlüssel, Version der Definition |
| `trigger` | `record` (angelegt, geändert, gelöscht, mit Feldern), `schedule` (über die Aufgabenart), `manual` (Menü, Knopf, Sammelaktion), `call` (aus einem anderen Prozess), `assistant` (Vorschlag) |
| `params` | Name, Art, Vorgabe als Formel, Pflicht; im Startdialog und über `param(name)` |
| `effect` | deklarierte Wirkung: Liste aus Befehl und Tabelle, z. B. `record.create: lieferungen` (5.4); der Prüfer leitet sie aus den Blöcken ab und vergleicht |
| `limits` | Grenzen: höchstens N geschriebene Datensätze, N Mitteilungen nach aussen, Start bis, Laufzeit bis, nur diese Tabellen; Pflicht bei Agenten-Vorschlägen (11, Frage 16) |
| `steps` | Blöcke (6.2); jeder Block hat einen stabilen Schlüssel `id`, der über Versionen gleich bleibt (Frage 11) |

### 6.2 Blöcke

Die Definition ist ein **Baum aus Blöcken**, kein freier Graph und ohne Sprünge (Frage 10, entschieden 04.12.2026).
Das hält sie prüfbar, für die KI erzeugbar und im Formular darstellbar. Rücksprünge („zurück zur Bearbeitung, dann
erneut freigeben“) sind ein Block `repeat`.

| Block | Bedeutung | Wartet |
|---|---|---|
| `command` | Ein Befehl mit Eingaben als Formeln; `as: name` speichert das Ergebnis als Variable (`@name`) | nein |
| `if` | Bedingung als Formel, Zweige `then`/`else` (Entscheidung) | nein |
| `select` | Menge über eine Grundtabelle und eine Bedingung, sortiert; Ergebnis als Variable | nein |
| `foreach` | Schritte je Treffer einer Menge, **eine Transaktion je Treffer** | nein |
| `preview` | Vorschau der Menge bzw. der Wirkung für die startende Person, Treffer abwählbar (Lauf) | ja, auf die Person |
| `human` | Schritt für Menschen: freigeben oder eingeben (Parameter-Formular), an Person, Rolle oder Personenfeld, mit Frist | ja |
| `wait` | bis Zeitpunkt (`until`), Dauer (`for`), Bedingung an einem Datensatz (`when`) oder Ereignis (`on`) | ja |
| `repeat` | Schritte wiederholen, bis eine Bedingung gilt (`until`), höchstens `max` Mal (Vorgabe 10, Obergrenze im Prüfer); danach Zweig `on_max` bzw. Fehler | über seine Schritte |
| `call` | Unterprozess starten, optional auf sein Ende warten | optional |
| `fail`, `end` | Abbruch mit Meldung, Ende | – |

Die Phase *vorher* einer Regel (`reject`, `set`) ist kein Block, sondern eine Eigenheit der Art `rule` (RULES.md §4.2).

### 6.3 Ausdrücke und Variablen

Alle Bedingungen und Werte sind **Formeln** der vorhandenen Sprache (FORMULA_SPEC), mit neuen Kontextarten im
`FormulaContextKind` (Nr. 46: Funktionen aus der Matrix je Stelle):

- `rule`: dazu `changed(feld)`, `old(feld)`, `user()`, `has_role()`
- `process`: dazu `param(name)`, `@name.feld` (Variable bzw. angelegter Datensatz), `today()`, `now()`, `add_days()`,
  `user()` und `has_role()` (bei fehlender Person leer bzw. falsch)

Felder des Haupt-Datensatzes über eine Ebene wie in berechneten Feldern (Nr. 44); mehr über ein berechnetes Feld in
der Zwischentabelle (Frage 4).

### 6.4 Beispiel: Bestellung mit Freigabe und Wiedervorlage

```json
{
  "format": "saft-process/1",
  "kind": "process",
  "key": "bestellung-freigeben",
  "trigger": { "on": "record", "table": "bestellungen", "events": ["updated"], "when": "changed(status) and status = 'beantragt'" },
  "effect": [
    { "command": "record.update", "table": "bestellungen" },
    { "command": "notify" }
  ],
  "steps": [
    { "block": "if", "condition": "betrag <= 500",
      "then": [ { "block": "command", "command": "record.update", "values": { "status": "'freigegeben'" } } ],
      "else": [
        { "block": "human", "kind": "approve", "role": "Einkauf", "due": "add_days(today(), 3)",
          "text": { "de": "Bestellung {{nummer}} über {{betrag}} freigeben?" }, "as": "entscheid" },
        { "block": "if", "condition": "@entscheid.approved",
          "then": [ { "block": "command", "command": "record.update", "values": { "status": "'freigegeben'" } } ],
          "else": [ { "block": "command", "command": "record.update", "values": { "status": "'abgelehnt'" } },
                    { "block": "command", "command": "notify", "to": "created_by",
                      "text": { "de": "Bestellung {{nummer}} abgelehnt: {{@entscheid.comment}}" } } ] }
      ] },
    { "block": "wait", "when": "geliefert = 1", "timeout": "add_days(today(), 30)",
      "on_timeout": [ { "block": "command", "command": "notify", "role": "Einkauf",
                        "text": { "de": "Bestellung {{nummer}} seit 30 Tagen nicht geliefert" } } ] }
  ]
}
```

Der Rechnungslauf aus dem ersten Vorschlag steht in Abschnitt 8.3.

### 6.5 Prüfer

Der `ProcessValidator` (vormals `RuleValidator`) prüft eine Definition vollständig gegen das Datenmodell, bevor sie
gespeichert, installiert, vorgeschlagen oder ausgeführt wird:

- Tabellen, Felder und Befehle vorhanden und in der App; Formeln gültig in ihrer Kontextart, Ergebnistyp passt zum
  Zielfeld; Pflichtfelder bei `record.create` belegt
- Blöcke zur Art erlaubt: `rule` ohne Wartepunkte und ohne `human`; `run` mit genau einem `select`/`foreach`
- **deklarierte Wirkung** deckt alle Befehle der Blöcke; die freigebende Person hat die Rechte dazu
- **Haltepunkte:** heikle Befehle (5.1) in Prozessen, die nicht von der Person selbst gestartet werden, bekommen
  einen `human`-Schritt davor, falls keiner da ist (Warnung bei gespeicherten Definitionen, Pflicht bei Vorschlägen
  des Agenten)
- Läufe ändern ihre eigene Auswahl (Schutz vor Doppelverarbeitung, 8.4), Ketten und Kreise (RULES.md §7.2)
- `wait` auf angebundenen Tabellen ist abgelehnt (Frage 18); `repeat` hat eine Obergrenze
- Blockschlüssel sind eindeutig und bleiben über Versionen erhalten

Derselbe Prüfer läuft in der Oberfläche, beim Installieren einer App und für Vorschläge der KI. Felder, die eine
Definition nutzt, sind **Nutzungen** im Table-Designer: Umbenennen führt nach, Löschen wird verhindert.

## 7. Instanz und Ausführung

### 7.1 Zustände

| Zustand | Bedeutung |
|---|---|
| `proposed` | Vorschlag (Agent) bzw. Entwurf, noch nicht freigegeben |
| `approved` | freigegeben, noch nicht gestartet |
| `running` | ein Stück läuft als Arbeit |
| `waiting` | ruht an einem Wartepunkt (Zeit, Bedingung, Ereignis, Mensch) |
| `paused` | von Hand oder durch eine Grenze angehalten |
| `done`, `failed`, `cancelled` | Ende |
| `undone` | über den Kopf zurückgenommen (ganz oder teilweise, mit Übersprungenen) |

### 7.2 Speicherung

Systemtabellen auf der Hauptverbindung (Base-Model-Muster, `LogsActivity` für Definitionen):

| Tabelle | Inhalt |
|---|---|
| `process_definitions` | App, Schlüssel, Art, Name je Sprache, Beschreibung, aktiv, Reihenfolge (Regeln), aktuelle Version, Recht je Definition |
| `process_versions` | Definition, Version, JSON `saft-process/1`, Prüfergebnis, Freigabe (Person, Zeitpunkt, deklarierte Wirkung) |
| `process_instances` | Version (bzw. eingefrorene Definition bei flüchtigen Vorschlägen), Herkunft, Person, App, Zustand, Position, Variablen, Parameter, Grenzen und Zähler, `wake_at`, Kennung `run`, aktuelle Arbeit, `undo_of`/`undone_by` |
| `process_waits` | offene Wartepunkte mit Abonnement: Tabelle und Datensatz (Bedingung, Ereignis) bzw. Zeit |
| `process_steps` | Protokoll je Schritt: Block, Befehl, Eingabe in Kurzform, Ergebnis, Treffer, Dauer, Fehler |
| `human_tasks` | Schritte für Menschen: Instanz, Person bzw. Rolle, Art, Formular, Frist, erledigt durch, Ergebnis (10) |

Die Regel der Art `rule` hat **keine Instanzzeile**; ihr Protokoll ist `rule_runs` (RULES.md §7.5).

### 7.3 Stücke als Arbeiten

Eine Instanz läuft in **Stücken** von Wartepunkt zu Wartepunkt. Jedes Stück ist eine Arbeit `ProcessWork`
(`WritesRecords`, `CleansUp`, `DescribesProgress`) mit dem Treiber der Installation. Die Arbeit endet am Wartepunkt;
die Instanz geht auf `waiting`. Geweckt wird sie

- **Zeit:** durch die Aufgabenart „Prozesse fortsetzen“ (alle Instanzen mit `wake_at` in der Vergangenheit),
- **Bedingung oder Ereignis:** durch den Writer nach dem Commit eines Datensatzes, für den ein Abonnement in
  `process_waits` besteht (eine Abfrage je Tabelle mit Abonnements; ohne Abonnement keine Kosten). Angebundene
  Tabellen sind als Wartepunkt ausgeschlossen, weil Änderungen in der fremden Datenbank kein Ereignis auslösen
  (Frage 18); eine regelmässige Abfrage kommt nur bei Bedarf dazu,
- **Mensch:** durch das Erledigen des Schritts in „Meine Aufgaben“.

Damit braucht `WorkItem` keinen Wartezustand (Nr. 19 bleibt). Fristen und Zeitüberschreitungen sind Weckzeiten.

### 7.4 Transaktionen

- Ein Stück ohne `foreach` läuft in **einer** Transaktion auf beiden Verbindungen.
- `foreach` läuft je Treffer in einer eigenen Transaktion; ein Fehler bei einem Treffer lässt die anderen bestehen
  und steht im Protokoll (wie RULES.md §8.4). Ob ein Fehler die Instanz anhält oder weiterläuft, sagt die
  Definition (`on_error: continue | pause | fail`).
- Wirkungen nach aussen mit dem Commit des Schritts bzw. Treffers.

### 7.5 Versionen

Eine Instanz hängt an der **Version**, mit der sie gestartet wurde. Wer die Definition ändert, legt eine neue Version
an; laufende Instanzen laufen mit ihrer alten Version zu Ende. Ein Feld, das eine Version laufender Instanzen nutzt,
ist nicht löschbar. Laufende Instanzen werden **nicht** auf eine neue Version umgestellt; wer die neue Version will,
bricht ab und startet neu (Frage 11, entschieden 04.12.2026). Weil Blöcke stabile Schlüssel haben, bleibt ein Umstellen
an Wartepunkten später möglich, ohne das Format zu ändern.

### 7.6 Protokoll und Kopf je Kennung

Die Instanz ist der **Kopf je Kennung** (RULES.md §8.7 Punkt 2, AI_AGENTS V7, Entscheidung Nr. 50): Jede Änderung
trägt `run = process:<uuid>` bzw. `assistant:<uuid>`; die Rücknahme liest alte Werte aus dem Änderungsprotokoll wie
die Sammeländerung (Nr. 28), legt angelegte Datensätze in den Papierkorb, löst angehängte Dateien, lässt erzeugte
Dokumente mit Hinweis und vergebene Nummern (Nr. 26) stehen. Befehle mit `undo: none` (versandte Mails, Webhooks,
Strukturänderungen) werden in der Rücknahme als nicht zurücknehmbar gemeldet. `bulk_changes` bleibt der Kopf der
Sammeländerung mit eigener Liste in der Datenansicht (Nr. 28, 29); die Rücknahme-Arbeit wird gemeinsam.

### 7.7 Kontrolle

Auf der Seite einer Instanz (und für den Agenten über Befehle, 11): **anhalten**, **fortsetzen**, **abbrechen**
(laufendes Stück über `CleansUp::abort()`, offene Wartepunkte und Aufgaben werden geschlossen), **Schritt
wiederholen** (nach Fehler), **zurücknehmen** (7.6). Wer das darf: die startende Person, wer die Definition
verwalten darf, und für fremde Instanzen das Recht *Prozesse: überwachen* der App.

### 7.8 Ohne Queue-Worker

Läuft eine Instanz von Hand an, treibt die offene Seite die Stücke wie heute die Arbeiten (Treiber `auto`).
Zeitgesteuerte Starts, Weckzeiten und Fortsetzungen ohne offene Seite brauchen den Scheduler: Cron oder, auf Webspace
ohne Cron, den **Web-Cron (B-117, #54)**. Ein Queue-Worker ist nicht nötig (Nr. 23).

## 8. Läufe: die Prozessvorlage für Mengen

Ein Lauf ist ein Prozess der Art `run` mit der festen Form **manuell bzw. Zeitplan → Parameter → `select` →
`preview` → `foreach` → Abschluss**. Die Abschnitte 8.1 bis 8.7 sind aus RULES.md §8 hierher umgezogen und
nachgeführt; die Nummern sind gleich geblieben.

### 8.1 Unterschied zur Regel

| | Regel (`rule`) | Lauf (`run`) |
|---|---|---|
| Auslöser | Datensatz gespeichert, geändert, gelöscht | Person startet ihn aus dem Menü, oder Zeitplan |
| Welche Datensätze | der eine, der gespeichert wird | **Auswahl** über eine Bedingung auf der Grundtabelle, optional mit Sortierung |
| Eingaben | keine | **Parameter** im Startdialog (Datum, Zahl, Auswahl, Datensatz), z. B. Stichtag |
| Vor dem Ausführen | Probelauf zum Testen | **Vorschau** als fester Schritt: Trefferliste mit Anzahl und Summe, Treffer abwählbar |
| Ausführung | sofort, in der Transaktion des Speicherns | als Instanz im **Hintergrund** mit Fortschritt; eine Transaktion **je Treffer** |
| Ergebnis | Änderungsprotokoll, `rule_runs` | Instanz mit Schrittprotokoll: verarbeitet, übersprungen, Fehler mit Grund; erzeugte Dokumente gesammelt |

### 8.2 Aufbau eines Laufs

1. **Grundtabelle und Auswahl:** eine Bedingung als Formel, z. B. für den Mahnlauf auf *Rechnungen*:
   `bezahlt = 0 and mahnstufe < 3 and days_between(faellig_am, param(stichtag)) > 30`.
2. **Parameter:** Name, Art, Vorgabe (Formel, z. B. `today()`), Pflicht.
3. **Befehle je Treffer:** `record.create`, `record.update`, `notify`, `document.generate` und `create_each` (8.3).
4. **Abschluss** (optional): gesammelte Dokumente als ZIP bzw. Sammel-PDF, Benachrichtigung mit Zusammenfassung.

Speichern die Befehle eines Laufs Datensätze, laufen deren **Regeln** wie bei jeder Änderung, mit den Grenzen für
Ketten (RULES.md §7.2).

### 8.3 Gruppieren: ein Beleg aus mehreren Datensätzen

Eine Rechnung je Kunde aus mehreren offenen Lieferungen: Der Lauf geht über die **Master-Tabelle** (*Kunden*), die
Auswahl prüft die Kinder, `create_each` legt je Kind-Datensatz einen Datensatz an und verknüpft ihn mit dem in
derselben Ausführung angelegten Beleg:

```json
{
  "format": "saft-process/1",
  "kind": "run",
  "key": "rechnungslauf",
  "trigger": { "on": "manual" },
  "params": [{ "name": "stichtag", "type": "date", "default": "today()" }],
  "effect": [
    { "command": "record.create", "table": "rechnungen" },
    { "command": "record.create", "table": "rechnungspositionen" },
    { "command": "record.update", "table": "lieferungen" },
    { "command": "document.generate", "template": "rechnung" }
  ],
  "steps": [
    { "block": "select", "table": "kunden", "where": "count(lieferungen, verrechnet = 0) > 0", "as": "treffer" },
    { "block": "preview", "of": "@treffer", "show": ["name", "count(lieferungen, verrechnet = 0)"] },
    { "block": "foreach", "in": "@treffer", "do": [
      { "block": "command", "command": "record.create", "as": "rechnung", "table": "rechnungen",
        "values": { "kunde": "id", "datum": "param(stichtag)", "status": "'offen'" } },
      { "block": "command", "command": "create_each", "children": "lieferungen", "where": "verrechnet = 0",
        "table": "rechnungspositionen",
        "values": { "rechnung": "@rechnung", "lieferung": "id", "betrag": "betrag" },
        "then": { "verrechnet": "1" } },
      { "block": "command", "command": "document.generate", "template": "rechnung", "record": "@rechnung", "store": "pdf" }
    ] }
  ]
}
```

`create_each` ist ein zusammengesetzter Befehl aus `record.create` je Kind und `record.update` am Kind (`then`, die
Markierung gegen Doppelverrechnung). Ob `count()` mit Bedingung schon geht, ist in P1 zu prüfen (der Parser kennt ein
`via`-Argument bei Aggregaten).

### 8.4 Kein Doppelverarbeiten

- Verarbeitete Datensätze werden **markiert** (`verrechnet`, `mahnstufe + 1`, `gemahnt_am`), die Auswahl schliesst
  sie aus. Der Prüfer warnt, wenn ein Lauf kein Feld seiner Auswahl setzt.
- Eine Definition läuft höchstens einmal gleichzeitig (Sperre je Definition, abschaltbar für Prozesse der Art
  `process`).
- Jeder Treffer in eigener Transaktion; das Protokoll zeigt, was fehlte. Optimistische Sperre je Treffer zwischen
  Vorschau und Ausführung (Version aus der Vorschau, wie `BulkRecordsWork`).

### 8.5 Rechte, Bedienung, Zeitplan

- **Recht je Definition** (*Lauf ausführen: Mahnlauf*), wie bei Auswertungen; verwalten über *Prozesse: verwalten*.
- **Starten:** Menüeinträge bzw. Seite *Prozesse* der App; Dialog mit Parametern, Vorschau, Bestätigen, Fortschritt,
  Ergebnis und Download.
- **Zeitplan:** Die Aufgabenart „Prozess starten“ startet die Definition mit den Vorgaben der Parameter. Die Vorschau
  entfällt oder wird zu einem `human`-Schritt „Freigeben“ (Wahl in der Definition).
- **Ohne Queue-Worker:** 7.8.

### 8.6 Voraussetzungen und Grenzen

**Voraussetzungen:** Nummernkreise (B-135, vorhanden), Datumsfunktionen (B-184, B-167, vorhanden), Aggregate mit
Bedingung (zu prüfen), Dokumente aus Vorlagen und Versand (vorhanden).

**Gut abdeckbar:** Mahnlauf, einfacher Rechnungslauf je Auftrag oder je Kunde, periodische Beiträge.
**Bleibt beim Plugin:** komplexe Preislogik, Buchungen in eine Buchhaltung, Gutschriften und Storno mit Gegenbuchung.
**Prüfstein:** Rechnungslauf der Musikschule (B-137).

### 8.7 Vorgaben aus dem KI-Review (27.11.2026), nachgeführt

1. **Definition statt ID.** Prüfer, Vorschau und Ausführung nehmen eine Definition entgegen. Eine gespeicherte
   Definition hat Namen, Version und Recht; eine **flüchtige** (Vorschlag des Agenten, einmalige Ausführung) ist
   dieselbe Definition, eingefroren in der Instanz. Die Person kann eine flüchtige Definition speichern.
2. **Kopf je Kennung:** die Instanz (7.6, Nr. 50).
3. **Maschinenlesbare Parameter:** `DescribesParameters` mit `parameterSchema()` für `WorkType` und `TaskType`
   (AI_AGENTS V14); Voraussetzung für `work.start` (P4). Plugin-API Minor.

## 9. Regeln im Prozessmodell

Eine **Regel** ist eine Definition der Art `rule`: Auslöser an einem Datensatz, Bedingung, Phase *vorher* mit
`reject` und `set`, Phase *nachher* mit Befehlen, alles **sofort** in der Transaktion des Speicherns, ohne
Wartepunkte und ohne Instanzzeile. Einzelheiten stehen in [RULES.md](RULES.md): Phasen (§4.2), Funktionen (§5),
Aktionen der Phase vorher (§6), Transaktion, Ketten, Reihenfolge, Protokoll, Import (§7).

Eine Regel ist zugleich der **Auslöser** und die **Entscheidung** von Prozessen:

- Als Auslöser: Die Phase nachher kann `process.start` ausführen; der Prozess beginnt nach dem Commit (über
  `afterCommit`) mit dem auslösenden Datensatz als Variable `@record`. Ein Prozess mit `trigger.on: record` ist die
  Kurzform dafür.
- Als Entscheidung: Bedingungen in `if`, `wait when` und Auswahlen sind dieselben Formeln.

## 10. Menschen im Prozess

- **Meine Aufgaben:** eine Systemseite je Person über alle Apps mit den offenen `human_tasks` (eigene und die ihrer
  Rollen), Frist, Bezug zum Datensatz (Sprunglink) und Formular; dazu ein **Dashboard-Widget** wie „Meine Änderungen“.
  Die Glocke meldet neue Aufgaben. Das beantwortet die Option (b) aus AI_AGENTS V10: Mit Prozessen braucht es die
  Systemfunktion (Frage 12, entschieden 04.12.2026).
- **Arten:** *Freigeben* (ja/nein mit Kommentar), *Eingeben* (Felder nach einem Parameterschema, Ergebnis als
  Variable), *Vorschau bestätigen* (Lauf).
- **Zuweisung:** an eine Person, eine Rolle der App oder ein Personenfeld des Datensatzes (Feldtyp „Benutzer“,
  Nr. 40). Wer erledigt, braucht das Leserecht auf den Datensatz; sonst ist die Aufgabe für ihn nicht sichtbar.
- **Frist:** Formel; bei Überschreiten der Zweig `on_timeout` bzw. eine Erinnerung.
- **Protokoll:** wer wann wie entschieden hat, in `process_steps` und im Änderungsprotokoll der Instanz.

## 11. Ad-hoc-Prozesse durch einen KI-Agenten

Ein Ad-hoc-Prozess ist eine **flüchtige Definition**, die der Agent vorschlägt. Der Ablauf folgt AI_AGENTS.md
(Übersetzer-Architektur, Datenstufen) und ersetzt dort „Lauf“ durch „Prozessdefinition“ (Nr. 47):

| Phase | Was geschieht | Wer |
|---|---|---|
| **Vorschlagen** | Der Agent liest Schema und Befehle (Stufe 0), zählt (Stufe 1) und ruft `propose_process(definition)`. Der Prüfer kontrolliert; Fehler gehen einmal zur Korrektur zurück. Ergebnis: Instanz im Zustand `proposed`. | Agent, SAFT |
| **Zeigen** | Zusammenfassung in Sätzen, Schritte mit Wirkungsklasse, Anzahlen aus dem Probelauf des ersten Stücks, Treffer (nur für die Person), heikle Schritte hervorgehoben, vorgeschlagene **Grenzen** | SAFT |
| **Freigeben** | Die Person prüft, wählt Treffer ab, passt Grenzen an und gibt frei: „einmalig“ oder „als Prozess speichern“. Heikle Schritte bestätigt sie einzeln oder bekommt dafür einen Haltepunkt. | Person |
| **Ausführen** | Als Instanz mit Herkunft `assistant`, Kennung `assistant:<uuid>`, als die freigebende Person; Grenzen setzt der Ausführer durch, nicht das Modell | SAFT |
| **Überwachen** | Instanzseite für die Person; für den Agenten die Befehle `process.status` (Stufe 1: Zustand, Zählungen, Fehlerquote) und `process.list`. Der Agent meldet Auffälligkeiten in der Sitzung. | Person, Agent |
| **Eingreifen** | Anhalten darf der Agent (`process.pause`, wirkt sofort, ist ungefährlich). Abbrechen, Fortsetzen und Zurücknehmen schlägt er vor, die Person bestätigt. Eine **Änderung** an einer laufenden Instanz ist ein neuer Vorschlag (abbrechen und ersetzen) mit neuer Freigabe. | Agent schlägt vor, Person entscheidet |
| **Nachvollziehen** | Sitzung mit Werkzeugaufrufen, Vorschlag mit Prüfergebnis, Freigabe (wer, wann, welche Grenzen), Schrittprotokoll, Änderungsprotokoll `via assistant`, Rücknahme | alle mit Recht |

**Pflichtgrenzen** bei der Freigabe eines Agenten-Vorschlags (Frage 16, entschieden 04.12.2026):

| Grenze | Vorgabe | Wirkung beim Erreichen |
|---|---|---|
| Höchstzahl geschriebener Datensätze | Anzahl der Treffer bzw. Datensätze aus der Vorschau | Instanz geht auf `paused` |
| Höchstzahl Mitteilungen nach aussen (Mail, Webhook) | **0**; die Person muss sie bewusst erhöhen | Befehl wird nicht ausgeführt, Instanz `paused` |
| Start bis | 24 Stunden nach der Freigabe | Freigabe verfällt, Instanz `cancelled` |
| Laufzeit bis | 30 Tage (für Wartepunkte) | Instanz `paused` mit Meldung |

Obergrenzen je App (z. B. „Agenten-Prozesse höchstens 500 Datensätze“) kommen später in die App-Einstellungen.

Was der Mensch freigibt, ist immer ein **eingefrorenes Objekt** (Definition, Grenzen, deklarierte Wirkung), nie der
Gesprächsverlauf (AI_AGENTS Entscheidung 5). Die Tabelle `assistant_proposals` aus AI_AGENTS V3 entfällt: Der
Vorschlag ist eine Instanz im Zustand `proposed`, der Bezug zur Sitzung steht in der Instanz.

Ein **gespeicherter** Prozess aus einem Vorschlag läuft danach ohne KI, mit Herkunft `process` und der Freigabe der
speichernden Person (5.4). Der Agent kann vorhandene Definitionen auch nur starten (`process.start` mit Parametern):
Das ist der Weg „vorgefertigte Aktion“ aus AI_AGENTS 5.3.

## 12. Bedienung

- **Begriffe** (Frage 14, entschieden 04.12.2026): Menü **Automatisierung** mit den Arten **Regeln**, **Läufe**,
  **Prozesse**; Englisch *Automation: Rules, Runs, Processes*, Französisch *Automatisation : Règles, Traitements,
  Processus*, Italienisch *Automazione: Regole, Elaborazioni, Processi*. „Lauf“ bleibt, weil Mahnlauf und
  Rechnungslauf eingeführte Fachbegriffe sind. Die Texte kommen nach Nr. 36 aus den Sprachdateien.
- **Administration › Automatisierung** je App: Liste der Definitionen (Art, aktiv, Version, letzte Instanzen), Formular mit
  Blockeditor. Regeln behalten das Formular „Wenn … und … dann …“ (RULES.md §10.1). Läufe und Prozesse zeigen die
  Blöcke als eingerückte Liste mit Bausteinen je Block; Werte über den Formeleditor (Nr. 46).
- **Zusammenfassung in Sätzen** oben im Formular, ohne KI aus der Definition („Wenn eine Bestellung beantragt wird
  und der Betrag über 500 liegt, gibt der Einkauf frei …“).
- **Probelauf** für einen gewählten Datensatz bzw. die aktuelle Auswahl: bis zum ersten Wartepunkt, alles
  zurückgerollt, keine Nachricht.
- **Instanzen:** Liste je Definition und je App (Filter Zustand, Herkunft, Person), Seite je Instanz mit Position im
  Ablauf, Schrittprotokoll, offenen Aufgaben und den Knöpfen aus 7.7.
- **Meine Aufgaben:** Abschnitt 10.
- Texte und Namen der Definitionen je Sprache nach Nr. 36.

## 13. Abgrenzung: was wofür

| Wunsch | Werkzeug |
|---|---|
| Wert eines Felds aus Feldern desselben Datensatzes (und eine Ebene darüber) | berechnetes Feld (Formel) |
| Vorgabe aus einem verknüpften Datensatz beim Anlegen | „Wert übernehmen aus“ |
| Prüfung innerhalb eines Datensatzes | Feldregel, Tabellenregel |
| Einmalige Änderung einer Auswahl von Hand | **Sammeländerung** (bleibt; nutzt intern dieselben Datensatz-Befehle und dieselbe Rücknahme-Arbeit) |
| Systemwartung nach Zeitplan (Sicherung, Aufräumen) | geplante Aufgabe (`TaskType`) |
| Prüfung über mehrere Tabellen, Folgeänderung, Benachrichtigung beim Speichern | **Regel** (`rule`) |
| Menge verarbeiten mit Parametern und Vorschau | **Lauf** (`run`) |
| Ablauf mit Entscheidungen, Warten, Freigaben, Fristen | **Prozess** (`process`) |
| Einmaliger Ablauf aus einer Bitte an den Assistenten | **Ad-hoc-Prozess** (Vorschlag des Agenten) |
| Erlaubte Statusübergänge | später: Statusmodell als Feldeigenschaft (Frage 3) |
| Eigene Maske, komplexe Fachlogik, Fremdsystem | **Plugin**; es kann Befehle und Formelfunktionen beisteuern |
| Lange technische Ausführung | Arbeit (`WorkType`), nur als Träger |

## 14. Architekturentscheidungen

Festgehalten am 04.12.2026 in `docs/ARCHITECTURE.de.md`/`.md`, umgesetzt ab den genannten Etappen:

- **Nr. 47** Ein Befehlskatalog für Regeln, Prozesse, Agent, Plugins und API (5); die KI löst Vorgänge nur über
  Prozessdefinitionen aus (verallgemeinert AI_AGENTS Entscheidungen 4 und 6).
- **Nr. 48** Prozesse sind Daten aus Blöcken; die Instanz wartet, die Arbeit führt ein Stück aus (6, 7; präzisiert
  Nr. 19).
- **Nr. 49** Gespeicherte Definitionen handeln mit deklarierter Wirkung und Freigabe, ad hoc handelt die Person (5.4;
  präzisiert Nr. 37 für die Lesestellen der Engine).
- **Nr. 50** Die Instanz ist der Kopf je Kennung; eine Rücknahme-Arbeit für Sammeländerung, Prozesse und Agent (7.6;
  erweitert Nr. 28, löst den Verweis in Nr. 29 ein).

## 15. Etappen

Jede Etappe ist in einer Sitzung abschliessbar; der Detailplan entsteht in deren Sitzung. P1 ist für sich nützlich
(Mahnlauf ohne Plugin) und legt Katalog, Definition, Instanz und Kopf so an, dass P2 bis P7 sie nur erweitern.

| Etappe | Inhalt | Setzt voraus | Umfang | Ergebnis für Anwender |
|---|---|---|---|---|
| **P1a Befehle und Läufe** | Befehlsvertrag, Register, Ausführer (Datensätze über den Writer, Herkunft `process`, Idempotenz, Grenzen); Befehle `record.search/get/count/create/update/delete/restore`, `notify`; `saft-process/1` mit `kind: run`; `ProcessValidator`; Tabellen `process_definitions`, `process_versions`, `process_instances`, `process_steps`; `select`, `preview`, `foreach`, `command`, `if`; Startdialog, Vorschau, Ausführung als `ProcessWork`, Instanzseite; Recht *Prozesse: verwalten* (vorläufig nur Administration, Frage 7) und je Definition; Freigabe mit deklarierter Wirkung, geprüft bei jedem Start (Frage 17); `Saft::command()` (Plugin-API Minor, Frage 15) | – | gross | Mahnlauf ohne Plugin (Mahnstufe, Gebühr, Benachrichtigung) |
| **P1b Rücknahme, Zeitplan, Belege** | Kopf je Kennung mit Rücknahme-Arbeit (gemeinsam mit `BulkUndo`), `create_each`, `@name`, `record.update_where`, `document.generate` mit Sammel-PDF/ZIP, Aufgabenart „Prozess starten“, flüchtige Definition speichern | P1a; Zeitplan auf Webspace: #54 | mittel | Rechnungslauf Musikschule (B-137), monatlicher Lauf, Rücknahme |
| **P2 Regeln** | `kind: rule` nach RULES.md: Phase vorher (`reject`, `set`), nachher mit Befehlen in der Transaktion, `changed()`, `old()`, `user()`/`has_role()` mit Z4 (#142), sofortige Prüfung der Freigaben bei Änderungen an Rollen, Rechten und Konten (Frage 17), Ketten und Kreise, `rule_runs`, Probelauf, Formular „Wenn … dann“ | P1a | gross | Regeln ohne Plugin (Kurs voll, Lieferung anlegen, Mindestbestand) |
| **P3 Wartepunkte und Menschen** | `kind: process`, `wait`, `human`, `call`, `process.start` aus Regeln, `repeat`, `process_waits`, `human_tasks`, Meine Aufgaben mit Widget, Aufgabenart „Prozesse fortsetzen“, Versionen, Kontrolle (7.7) | P2; Web-Cron #54 | gross | Freigabeabläufe, Fristen, Wiedervorlagen |
| **P4 Ganze Fachanwendung** | Befehle für Auswertungen, Export, Import, Dokumente, Dateien, `mail`, `work.start` mit `DescribesParameters`, Strukturbefehle; Haltepunkte für heikle Befehle | P1b | mittel | Abläufe über Auswertungen, Import und Versand |
| **P5 App-Definition und Editor** | Definitionen in `saft-app/1` (Export, Installieren, Aktualisieren, stabile Schlüssel), Blockeditor, Zusammenfassung in Sätzen für alle Arten, Nutzungen im Table-Designer | P3; i18n E3 #81 | mittel | Prozesse als Teil einer App |
| **P6 Agent** | AI_AGENTS A1 und A3 auf dem Befehlskatalog: Werkzeuge aus Befehlen mit Datenstufe, `propose_process`, Freigabe mit Grenzen, `process.status`/`pause`, Herkunft `assistant`, Sitzung | P4; A1 aus AI_AGENTS; B-172 (#20) hilfreich | gross | Ad-hoc-Prozesse aus Worten |
| **P7 Nach aussen** | MCP (`laravel/mcp`) und REST-API (B-023, #26) über den Katalog, `webhook` (B-060, #51), Befehle aus Plugins (`SaftPlugin::commands()`, `Saft::command()`) | P6 bzw. P4 | offen | externe Agenten und Systeme |

Abbildung des ersten Vorschlags: R1 und R2 → P2, R3 → P2 (Knopf) und P5 (App-Definition), R3b → P1a/P1b, R4 →
P1b (Zeitplan) und P6 (KI), R5 → P7. Die Reihenfolge R2/R3b ist damit entschieden: **Läufe zuerst** (wie AI_AGENTS
Frage 8), weil sie Katalog, Instanz und Kopf anlegen, auf denen Regeln und Prozesse aufbauen.

**Abhängigkeiten aus v0.14.0:** vor P1a nichts zwingend. #77 (App-Administrator) entscheidet, wer Prozesse einer App
verwaltet; bis dahin nur die Administration. #54 (Web-Cron) vor dem Zeitplan in P1b und vor P3. #81 (i18n E3) vor P5.
#12 (Rollen ohne App) blockiert nichts.

## 16. Offene Fragen

Die Fragen 1 bis 9 stammen aus RULES.md §13 (Nummern unverändert), 10 bis 18 sind neu.

1. **Syntax:** Formelsprache gesetzt, Bausteine zusätzlich? **Entschieden 04.12.2026:** Die Formel ist die Wahrheit;
   Bausteine für einfache Bedingungen erzeugen eine Formel (wie Formeleditor Nr. 46 und Zeilenrecht).
2. **Rechte beim Ausführen:** **Entschieden 04.12.2026:** ad hoc und beim Agenten als die Person mit Zeilenrechten;
   gespeicherte Definitionen mit deklarierter Wirkung und Freigabe, Lesen in Bedingungen als `scope: system` auf den
   deklarierten Tabellen (5.4, Nr. 49).
3. **Statusmodell:** **Entschieden 04.12.2026:** nicht Teil von B-142; später als Feldeigenschaft im Table-Designer
   (eigenes Issue, wenn gewünscht), möglich mit oder ohne `symfony/workflow`.
4. **Mehrere Ebenen in Pfaden:** **Entschieden 03.12.2026 (B-166 E1):** eine Ebene, mehr über ein berechnetes Feld in
   der Zwischentabelle (FORMULA_SPEC §15, Nr. 44).
5. **Warteschlange für Mitteilungen:** **Richtung entschieden 04.12.2026:** nach dem Commit über `afterCommit`, mit
   dem Treiber der Arbeit; kein Queue-Worker vorausgesetzt. Versand grosser Mengen als Arbeit (`mail` in P4).
6. **Import:** **Entschieden 04.12.2026:** Regeln laufen beim Import wie bei jeder Änderung; Administratoren können sie
   im Import-Dialog ausschalten.
7. **Wer bearbeitet Regeln und Prozesse?** **Richtung entschieden 04.12.2026:** Recht *Prozesse: verwalten* je App,
   dazu *Prozesse: überwachen* und ein Recht je Definition zum Starten. Ob App-Verantwortliche es ohne
   Systemadministration bekommen, entscheidet das Konzept App-Administrator (#77); bis dahin nur Administration.
8. **Läufe ohne Queue-Worker:** **Entschieden 04.12.2026:** von Hand über die Schritte der Arbeit mit offener Seite;
   zeitgesteuert und ohne Seite über Cron bzw. Web-Cron (#54); kein Worker vorausgesetzt (7.8).
9. **Rückgängig eines Laufs:** **Richtung entschieden 27.11.2026**, nachgeführt 04.12.2026: über den Kopf je Kennung
   (7.6, Nr. 50). Offen für P1b: Sperrt ein versandter Beleg die Rücknahme, oder wird er nur gemeldet?
10. **Blöcke oder Graph:** **Entschieden 04.12.2026:** Baum aus Blöcken ohne Sprünge; Rücksprünge über den Block
    `repeat … until` mit Höchstzahl (Vorgabe 10) (6.2).
11. **Versionen:** **Entschieden 04.12.2026:** Laufende Instanzen bleiben auf ihrer Version; kein Umstellen, sondern
    abbrechen und neu starten. Blöcke haben von Anfang an stabile Schlüssel, damit ein Umstellen an Wartepunkten
    später möglich bleibt (7.5).
12. **Meine Aufgaben:** **Entschieden 04.12.2026:** Systemseite je Person über alle Apps, dazu ein Dashboard-Widget
    und die Glocke (10).
13. **Rücknahme von Strukturbefehlen:** **Entschieden 04.12.2026:** Anlegen ist rücknehmbar (das angelegte Objekt wird
    gelöscht, solange es unverändert ist); Ändern und Löschen sind nicht rücknehmbar, gelten als heikel und bekommen
    einen Haltepunkt. Kein neuer Papierkorb für Verwaltungsobjekte (5.2).
14. **Begriffe:** **Entschieden 04.12.2026:** Menü „Automatisierung“ mit Regeln, Läufen und Prozessen; Übersetzungen
    in 12.
15. **Plugin-API:** **Entschieden 04.12.2026:** `Saft::command()` ab P1a (Minor), eigene Befehle über
    `SaftPlugin::commands()` in P7. Ein Plugin-Befehl ist heikel, wenn er keine Rücknahme hat. Verändernde
    Plugin-Werkzeuge für den Agenten gibt es nur als Befehle in einem freigegebenen Vorschlag (beantwortet AI_AGENTS
    Frage 13 im Sinn von Variante b).
16. **Grenzen bei der Freigabe:** **Entschieden 04.12.2026:** Pflicht sind Höchstzahl Datensätze (Vorgabe: Vorschau),
    Höchstzahl Mitteilungen nach aussen (Vorgabe 0), Start innerhalb von 24 Stunden, Laufzeit höchstens 30 Tage;
    Obergrenzen je App später (11).
17. **Freigabe und Rechteverlust:** **Entschieden 04.12.2026:** sofortige Prüfung bei Änderungen an Rollen, Rechten
    und Konten sowie bei jedem Start; eine ungültige Freigabe macht die Definition inaktiv, hält laufende Instanzen an
    und meldet es der Verwaltung der App; danach braucht es eine neue Freigabe (5.4).
18. **Angebundene Tabellen:** **Entschieden 04.12.2026:** In P3 sind Wartepunkte auf angebundenen Tabellen
    ausgeschlossen (der Prüfer lehnt sie ab); eine regelmässige Abfrage kommt nur bei Bedarf dazu (7.3).
