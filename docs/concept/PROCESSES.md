# Konzept: Prozesse und Befehle (Prozess-Engine mit Regeln) in SAFT XT

Stand: 01.01.2027 (#286 B-287: Ablaufbild, ARCHITECTURE Nr. 120; §12) · 01.01.2027 (#238 B-259: Felder des Haupt-Datensatzes in persönlichen und einmaligen Abläufen und im Nachfilter, ARCHITECTURE Nr. 119; §6, Frage 28) · 31.12.2026 (#260 B-275/E2: Geltung in allen Listen und auf der Instanzseite, Aufbewahrung einmaliger Instanzen mit der Aufgabenart `process_prune`, ARCHITECTURE Nr. 118; §11) · 31.12.2026 (#260 B-275/E1: „Einmal ausführen“ aus dem Editor ohne KI, Geltung und Herkunft getrennt, ARCHITECTURE Nr. 117; §11) · 31.12.2026 (#312 B-308: persönliche Läufe ruhen mit dem Konto, laufende halten an, endgültiges Löschen entfernt sie, ARCHITECTURE Nr. 116; §5.4, §8.5) · 31.12.2026 (#311 B-307: ohne Empfänger entfallen Nachricht und E-Mail, eine Aufgabe entsteht trotzdem und geht an die Verwaltung, ARCHITECTURE Nr. 115; §10) · 30.12.2026 (#291 B-291: Mitteilungen nur an Personen mit Sicht auf den Datensatz, ARCHITECTURE Nr. 113; §10) · 17.12.2026 (#306 B-051 P6b.3b umgesetzt: im Schritt „Automatisierung“ Regeln, Läufe und Prozesse aus Worten mit den Entwurfswerkzeugen der Formular-Assistenten und Startrechte je Rolle, nur hinzufügen, ARCHITECTURE Nr. 112; §15; P6b.3 abgeschlossen) · 17.12.2026 (#305 B-051 P6b.3a umgesetzt: Schritt „Automatisierung“ in „App gestalten“ mit Kopien der Muster und Gruppen, inaktiv und ohne Freigabe, Pläne der Schritte vom aktuellen Stand aus, ARCHITECTURE Nr. 111; §15; P6b.3 geteilt in P6b.3a und P6b.3b) · 16.12.2026 (#243 B-262: Empfänger „bestimmte Personen“ (`to.users`) bei `notify`, `mail`, `task.create` und `human`, ARCHITECTURE Nr. 105; Details in RULES.md §6) · 16.12.2026 (#210 B-236 mit B-272/W1 umgesetzt: Auswahlliste für Parameter, `options_of` aus den Vorschlägen beim Speichern, ARCHITECTURE Nr. 104; §11) · 15.12.2026 (#278 B-284 umgesetzt: Rücknahme nach Umbenennen eines Felds über die Feldgeschichte, ARCHITECTURE Nr. 102; §7.6) · 15.12.2026 (#254 B-270 umgesetzt: Mitteilung zum Ende eines Stücks nach dem Zustand der Instanz, keine an Wartepunkten, Nachtrag zu ARCHITECTURE Nr. 86; §7.3, §15) · 15.12.2026 (#287 B-288: Knopf „Mit Assistent erstellen“ in den Listen entfällt, Nachtrag zu ARCHITECTURE Nr. 100; §15) · 15.12.2026 (#284 B-051 P6b.2b umgesetzt: Anträge „für alle“ im Gespräch prüfen, Prüf-Assistent ohne Entwurf mit Werkzeug `request_reply`, Erklären bei Läufen, Kopie für alle mit abgeleiteter Wirkung, Hinweis „Grund besteht nicht mehr“, ARCHITECTURE Nr. 101 und Nachträge zu Nr. 66, 69, 83; §11, §15; P6b.2 abgeschlossen) · 15.12.2026 (#282 B-051 P6b.2a umgesetzt: Assistent für Prozesse im Formular, gemeinsamer Unterbau der Formular-Assistenten, „Mit Assistent erstellen“ in den Listen, ARCHITECTURE Nr. 100; §12, §15; P6b.2 geteilt in P6b.2a und P6b.2b) · 15.12.2026 (#281 B-142 P5.3b umgesetzt: Zusammenfassung in Sätzen ohne Lücken, Klartext an einer Stelle `SummaryText` für Regeln, Läufe und Prozesse, Bedingungen als „Genaue Bedingung“, Auslöser mit Arten, Nachtrag zu ARCHITECTURE Nr. 99; §12, §15; P5 abgeschlossen) · 15.12.2026 (#279 B-142 P5.3a umgesetzt: Formular „Ablauf“ für Prozesse mit Bausteinen für alle Blöcke von P3, freie Reihenfolge und Verschachtelung bis fünf Ebenen, Sperre je Schritt statt fürs ganze Formular auch in Läufen und Regeln, Stellen vom Prüfer für die Formeleditoren, Auslöser als Baustein, Baustein `document.generate`, P5.3 geteilt in P5.3a und P5.3b, ARCHITECTURE Nr. 99; §12, §15) · 15.12.2026 (#277 B-142 P5.2 umgesetzt: Nutzungen von Regeln, Läufen und Prozessen im Reiter „Verwendet in“, der Prüfer meldet die Verweise, Umbenennen eines Felds schreibt die Dokumente ohne neue Version um, Löschen gesperrt durch die aktuelle Version und Versionen offener Instanzen, Entwürfe und persönliche nur Warnung, ARCHITECTURE Nr. 98; §7.5, §15) · 15.12.2026 (#276 B-142 P5.1 umgesetzt: Regeln, Läufe und Prozesse im App-Paket `saft-app/1` als Teil `automations`, nur die freigegebene Version, Installieren inaktiv ohne Freigabe, Aktualisieren als neue Entwurfsversion, Entfernen deaktiviert, Löschen eigener Schritt ohne offene Instanzen, Musikschule 1.13; P5 in drei Etappen, ARCHITECTURE Nr. 97; §7.5, §15) · 14.12.2026 (#275 B-051 P6a.2b umgesetzt: Befehle aus P4 im Vorschlag, E-Mails an die Person oder aus Feldern mit Grenze `max_mails` Vorgabe 0, Rechte bei der Freigabe, Halt bei fehlendem Recht eines Schritts nach einem Wartepunkt, Probelauf ohne Versand und ohne Dateien, Werkzeug `app_objects`, ARCHITECTURE Nr. 96; §6.5, §11, §15, Frage 16; P6a.2 abgeschlossen) · 14.12.2026 (#274 B-051 P6a.2a umgesetzt: Prozesse als Vorschlag des Assistenten mit Warten, Schritten für die Person und Fristen, Haltepunkte in Vorschlägen Pflicht, Akteur nach Wartepunkten, Festhalten statt Scheitern, Pflichtgrenze „Laufzeit bis“, `task.create` nicht heikel, Liste „Vom Assistenten“, ARCHITECTURE Nr. 95; §6.5, §11, §12, §15, Fragen 31 und 34) · 14.12.2026 (#272 B-142 P4.4 umgesetzt: Strukturbefehle `report.create`, `report.update`, `report.delete`, `menu.create`, `menu.update`, gemeinsamer Schreibweg `ReportStore`, Rücknahme des Angelegten über einen Fingerabdruck, Vorlagen und geplante Aufgaben als B-283, ARCHITECTURE Nr. 94; §5.2, §6.3, §7.6, §8.2, §15, Frage 13; P4 abgeschlossen) · 14.12.2026 (#270 B-142 P4.3 umgesetzt: Befehle `export.start`, `import.start`, `work.start`, Warten auf eine Arbeit, `DescribesParameters` mit `x-effect` und `authorizeStart()`, Rücknahme eines Imports in den Papierkorb, ARCHITECTURE Nr. 93; §5.2, §6.2, §6.3, §7.2, §7.3, §7.4, §7.6, §8.2, §15, Frage 25, Frage 46) · 14.12.2026 (#269 B-142 P4.2 umgesetzt: Befehle `report.run`, `file.attach`, `file.detach`, Anhänge an `mail`, gelöste Dateien geparkt für die Rücknahme, Lauf ohne Auswahl mit Schritten „Zuerst“, ARCHITECTURE Nr. 92; §5.2, §6.3, §7.6, §8.2, §15, Frage 45) · 13.12.2026 (#268 B-142 P4.1 umgesetzt: Befehl `mail`, `document.generate` mit Versand, Recht *E-Mails: versenden*, heikle Befehle in `CommandRisk`, Haltepunkte als Warnungen, Grenze `max_mails`, ARCHITECTURE Nr. 91; §5.1, §5.2, §6.5, §15, Fragen 5, 9, 25; P4 in vier Etappen) · 13.12.2026 (#264 B-142 P3.4b umgesetzt: Recht *Prozesse: überwachen*, Liste „Überwachung“, Schritt wiederholen, Rücknahme für Prozesse samt Unterprozessen, Schutz der Versionen offener Instanzen, Mitteilung an die Überwachung, ARCHITECTURE Nr. 90; §7.2, §7.5, §7.6, §7.7, §12, §15, Frage 44; P3 abgeschlossen) · Stand: 13.12.2026 (Rest von Frage 44 entschieden: Mitteilung auch an *Prozesse: überwachen*, für P3.4b) · 13.12.2026 (#256 B-142 P3.4a umgesetzt: `repeat`, `call`, `select`/`foreach` und Zeitplan in Prozessen, Spalte `caller_id`, ARCHITECTURE Nr. 89; §6.2, §6.5, §7.2, §7.3, §7.4, §7.7, §15, Frage 28; P3.4 in zwei Etappen) · 13.12.2026 (Perspektive Workflows für Anwender: [WORKFLOWS.md](WORKFLOWS.md), B-272 bis B-277, nach v0.18.0; Leitplanken dort in Abschnitt 9 gelten für die übrigen Etappen; §5.5) · 13.12.2026 (#253 B-142 P3.3 umgesetzt: Block `human` mit Freigeben und Eingeben, Tabelle `human_tasks`, „Meine Aufgaben“ mit Widget und Glocke, Befehl `task.create`, ARCHITECTURE Nr. 88; §6.2, §6.4, §7.2, §7.3, §7.7, §10, §15, Fragen 26 und 34) · 12.12.2026 (#251 B-142 P3.2 umgesetzt: Prozess für einen Datensatz mit `trigger.on: record`, Start beim Speichern und aus einer Regel mit `process.start` nach dem Commit, `wait when` mit `timeout` und `on_timeout`, Tabelle `process_waits`, ARCHITECTURE Nr. 87; §6.2, §7.2, §7.3, §7.7, §15, Fragen 18 und 29) · 12.12.2026 (#250 B-142 P3.1 umgesetzt: Art `process` mit Warten auf Zeit, Aufgabenart „Prozesse fortsetzen“, P3 in vier Etappen, ARCHITECTURE Nr. 86; §6.2, §6.5, §7.2, §7.3, §7.7, §12, §15, Fragen 34 und 44) · 12.12.2026 (#241 B-261 umgesetzt: Formular „Ablauf“ der Läufe als Ansicht des JSON, Bausteine je Blockart für Regeln, Läufe und den Blockeditor von P5, ARCHITECTURE Nr. 84; §12, §15) · 12.12.2026 (#180 B-225 umgesetzt: sofortige Prüfung der Freigabe nach Änderungen an Rollen, Rechten, Konten, Apps und Datenmodell, angehaltene Instanzen, ARCHITECTURE Nr. 83; §5.4, §15, Frage 17) · 12.12.2026 (B-142 P2.4 umgesetzt: Knopf einer Regel mit Auslöser `manual`, persönliche Regel „Nachricht an mich“, Frage 40 entschieden, ARCHITECTURE Nr. 82; §13, §15, §16) · 11.12.2026 (#236 B-258 Assistent auf der Seite einer Regel, ARCHITECTURE Nr. 81; §15), 11.12.2026 (B-142 P2.3 umgesetzt: Formular „Wenn … und … dann“, letzte Ausführungen, Import-Schalter, Pflichtfelder nach den Regeln, ARCHITECTURE Nr. 80; §15), 11.12.2026 (B-142 P2.2 umgesetzt: Regeln nachher, Ketten, Probelauf, ARCHITECTURE Nr. 79; §15, Fragen 27 und 28), 11.12.2026 (B-142 P2.1 umgesetzt: Regeln vorher mit `reject` und `set`, ARCHITECTURE Nr. 78; §15 mit P2 in vier Etappen, Fragen 17, 27, 28, 40), 10.12.2026 (B-051 P6b.1b umgesetzt: Schritte Auswertungen, Menüs, Rollen und Dokumentvorlagen auf der Seite „App gestalten“, ARCHITECTURE Nr. 71; §15, P6b.1 abgeschlossen, Schritt „Aktionen“ mit P6b.2), 10.12.2026 (B-051 P6b.1a umgesetzt: Seite „App gestalten“, Schritt Datenmodell mit Fachkonzept, ARCHITECTURE Nr. 70; §15, als Nächstes P6b.1b), 09.12.2026 (B-233 umgesetzt: Assistent auf den Seiten eines Laufs, Läufe im Editor bauen und ganz ändern, ARCHITECTURE Nr. 69; §11), 09.12.2026 (B-228 umgesetzt: beim Speichern feste Werte als Parameter vorschlagen, festes Datum relativ zum Start, Nachtrag zu ARCHITECTURE Nr. 51; §11), 09.12.2026 (B-234 umgesetzt: Feld eines Parameter-Datensatzes `param(x).feld`, auch über Verknüpfungen, Nachtrag zu ARCHITECTURE Nr. 63; §8.3, §11), 09.12.2026 (B-229 umgesetzt: der Datensatz selbst in der Auswahl mit `id = param(x)`, Nachträge zu ARCHITECTURE Nr. 63, 65, 66; §8.3, §11), 08.12.2026 (B-211 umgesetzt: Formular-Assistenten als Chat im Andockfenster, ARCHITECTURE Nr. 67; §15; P6a.1b umgesetzt: Auswahlkarte mit Parameter „Datensatz“, für mich speichern, Antrag für alle, ARCHITECTURE Nr. 66 und Nachträge zu Nr. 51, 53, 65; §11, §15; P6a.1a umgesetzt: Läufe des Assistenten, Vorschlag als Instanz ohne Definition, ARCHITECTURE Nr. 65; §7.1, §11, §15, Fragen 24, 35–37), 07.12.2026 (B-223 umgesetzt: wartende und angehaltene Instanzen verfallen; §8.4, §8.5, §15, Fragen 8 und 44; P1b.2 umgesetzt: Mengen und Belege, Rechnungslauf der Musikschule; §5.2, §8.3, §15, Fragen 9 und 25; P1b.1 umgesetzt: Rücknahme, Protokoll im Klartext, persönliche Läufe, Zeitplan; §7.2, §7.6, §8.5, §15), 06.12.2026 (A1b umgesetzt, A1 abgeschlossen, §15; A1a umgesetzt, §15; P1a.2 Läufe umgesetzt: Engine, Oberfläche, Mahnlauf der Musikschule; §8.4, §15; P1a.1 umgesetzt: Teil 1 Auswahl, Teil 2 Befehle), 05.12.2026 (Zuteilung zu v0.15.0: P1a.1, P1a.2 und A1; §15), 04.12.2026 Fragen 10–18 entschieden; nach dem Review vom 04.12.2026 Profile und persönliche Definitionen (Nr. 51, Fragen 19–21), Auswahlsprache (Nr. 52, Frage 22), Sichten eines Ergebnisses (Nr. 53, Fragen 23 und 24), Reihenfolge der Etappen (Frage 38, P6b geteilt) und offene Fragen 25–43 · Status: **Zuschnitt abgestimmt** (#146, 04.12.2026); Etappen ohne Issues, bis ihre Umsetzung unmittelbar bevorsteht · Backlog: B-142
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
| **Persönliche Definition** | Gespeicherte Definition mit Eigentümerin; sie läuft als ihre Eigentümerin mit deren Rechten, ohne deklarierte Wirkung (5.4, Nr. 51) |
| **Antrag** | Eine persönliche Definition oder ein Entwurf einer Regel, der Verwaltung der App zur Freigabe für alle vorgelegt (11) |
| **Entwurf** | Die Definition, die der Agent in einer Sitzung Schritt für Schritt aufbaut, bevor daraus ein Vorschlag wird (11) |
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
| `inputSchema()`, `outputSchema()` | JSON-Schema; Tabellen und Felder als Namen, in der App-Definition als stabile Schlüssel. Das Ausgabeschema nennt **je Eigenschaft die Datenstufe** (Nr. 53); ohne Angabe gilt Stufe 3 |
| `effect()` | `read`, `write`, `structure`, `external` (Wirkungsklasse) |
| `authorize(Actor, array $input)` | Rechte und Zeilenrechte des handelnden Akteurs (5.4) |
| `trial()` | `real` (über `RecordWriter::trial()`), `describe` (nur beschreiben) oder `none` |
| `undo()` | `change_set` (über den Kopf je Kennung), `trash` (Papierkorb), `none` |
| `dataLevel()` | kleinste Datenstufe, ab der der Befehl dem Modell etwas liefert (AI_AGENTS 5.2); was es sieht, bestimmt die Stufe je Eigenschaft im Ausgabeschema |
| `run(array $input, CommandContext): CommandResult` | Ausführung; **ein** vollständiges Ergebnis nach dem Ausgabeschema (Zählungen, angelegte Schlüssel, Hinweise) und die Beschreibung der Karte; der Befehl filtert nie selbst (Nr. 53) |

**Sichten eines Ergebnisses** (Nr. 53, Fragen 23 und 24): SAFT leitet an einer Stelle ab, wer was bekommt.

| Sicht | Für | Inhalt |
|---|---|---|
| Prozess | Variablen (`@name`), nächster Schritt | alles |
| Modell | Agent im Chat, MCP | nur Eigenschaften bis zur Höchst-Datenstufe (zentraler Projektor); Fehler als Code, Feldname und Anzahl |
| Person | Chat, Vorschau eines Laufs, Instanzseite | eine **Karte**: Art, Titel und ein Verweis (Auswahl nach Nr. 52, Datensatz, Instanz, Auswertungsdefinition, Datei), aufgelöst beim Anzeigen mit den aktuellen Rechten der Person |
| Protokoll | `process_steps`, Sitzung | Zählungen, Codes, Verweise; keine Datensatzwerte |

Die Kartenarten sind ein geschlossener Satz, von SAFT gerendert: Zahl, Trefferliste, Datensatz, Auswahl, Vorschau
vorher → nachher, Änderungsplan (Strukturänderungen im Modus Gestalten: sicher, heikel, zerstörend), Auswertung,
Datei, Anleitung mit Links, Instanz, Fehler. Plugin-Befehle verwenden diese Arten.

Befehle mit `undo: none` und Wirkung `external` oder `structure` gelten als **heikel**: Der Prüfer setzt in Prozessen,
die nicht von der Person selbst ausgelöst sind, einen Haltepunkt davor (6.5), und Agenten-Vorschläge zeigen sie einzeln.

*Stand 13.12.2026 (P4.1, #268, Nr. 91):* Was heikel ist, entscheidet eine Stelle, `CommandRisk::sensitive()`:
Wirkung `external` oder `structure` ohne Rücknahme, ausgenommen `notify` (bleibt in SAFT); `document.generate` nur mit
`send`. Der Prüfer warnt (6.5), fügt aber nichts ein; die Zusammenfassung nennt heikle Schritte.

### 5.2 Katalog

| Familie | Befehle | Wirkung | Probelauf | Rücknahme | Etappe |
|---|---|---|---|---|---|
| Datensätze lesen | `record.search`, `record.get`, `record.count`, `record.statistics` | read | – | – | P1 |
| Datensätze schreiben | `record.create` (mit `unless_linked`: nur, wenn noch keiner verknüpft ist), `record.update`, `record.update_where`, `record.delete`, `record.restore`, zusammengesetzt `record.create_each` (8.3, Schritt des Runners, kein Katalogbefehl) | write | real | change_set bzw. trash | P1 (`update_where`, `create_each` P1b.2) |
| Dateien | `file.attach` (aus einer Auswertung der Instanz oder kopiert aus einem Datensatz der App), `file.detach` (Belege bleiben) | write | real | change_set (gelöste Dateien geparkt, Nr. 92) | P4.2 |
| Mitteilungen | `notify` (Glocke), `mail` (an Personen und Adressen, Recht *E-Mails: versenden*, Grenze `max_mails`) | external | describe | none | `notify` P1, `mail` P4.1 |
| Auswertungen | `report.run`, `report.create`, `report.update`, `report.delete` | read bzw. structure; eine **persönliche** Auswertung (Eigentümerin, nicht geteilt) gilt als persönliches Objekt und ist im Modus Daten erlaubt (Nr. 51) | describe (`report.run`: –) | wie Struktur (Frage 13) | `report.run` P4.2 (mit Datei und Variable `@name`, deklarierte Wirkung nur geteilte Auswertungen ohne Zeilenrechte, Nr. 92), übrige P4.4 (Nr. 94: als Kopie `from` oder mit `definition`; persönlich nur eigene, nicht geteilte; für alle immer geteilt, Eigentümerin die freigebende Person; Löschen lehnt bei Gebrauch ab) |
| Ein- und Ausgabe | `export.start` (Tabelle, Bedingung, Felder, xlsx/csv), `import.start` (Datei aus dem Dateifeld eines Datensatzes der App), `document.generate` | read, write, external | describe | Import: Papierkorb über die Kennung im Protokoll (Nr. 93); Dokument im Dateifeld: change_set; Export: none | `document.generate` P1b.2, Versand (`send`) P4.1, Export und Import P4.3 (Nr. 93) |
| Arbeiten | `work.start` (nur Arbeiten mit `DescribesParameters`, Parameter nach deren Schema) | nach `x-effect` der Art (read, write, external; ohne Angabe external und heikel) | describe | none (die Rücknahme nennt sie) | P4.3 (Nr. 93) |
| Prozesse | `process.start`, `process.list`, `process.status`, `process.preview` (Vorschau einer Definition mit Parametern als Zahlen), `process.pause` (9, 11) | read bzw. je Definition | describe | je Definition | P1b (`start`), P3, P6 |
| Struktur (nur Modus Gestalten, Nr. 51) | `menu.create`, `menu.update`; Vorlagen und geplante Aufgaben (`template.*`, `schedule.*`) später (B-283, EdElling/SAFT-XT-planung#273) | structure | describe | Anlegen: Löschen des angelegten Objekts, solange unverändert (`remove`, Fingerabdruck im Protokoll); Ändern und Löschen: none (Frage 13) | Menüs P4.4 (Nr. 94), nur über Freigabe |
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
| **Persönliche Definition** (Nr. 51) | die **Eigentümerin**, auch bei Start nach Zeitplan | ihre Tabellen- und Zeilenrechte **zur Laufzeit**, `scope: person`; keine deklarierte Wirkung. Die Pflichtgrenzen aus Abschnitt 11 gelten bei jedem Lauf. Ohne aktives Konto oder ohne *Eigene Automatisierungen* hält die Instanz vor dem nächsten Stück an (Nr. 116). |
| Gespeicherte Regel oder gespeicherter Prozess (für alle) | die **Freigabe** der Definition | die **deklarierte Wirkung**: Befehle je Tabelle, die die Definition nennt (6.1). Beim Freigeben muss die freigebende Person diese Rechte selbst haben. Zur Laufzeit wird gegen die Deklaration geprüft, nicht gegen die auslösende Person. |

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
  verwaltet, bekommt eine Meldung; weiter geht es erst mit einer neuen Freigabe (Frage 17). *Umgesetzt 12.12.2026
  (B-225, Nr. 83):* auch nach Änderungen an Apps und am Datenmodell; eine wartende Vorschau bleibt wartend, lässt sich
  aber erst nach der neuen Freigabe bestätigen; fortgesetzt wird von Hand.
- **Im Änderungsprotokoll** bleibt `causer` die auslösende Person (bei Zeitplan: keine), dazu `via: process`,
  Definition und Version.

- **Persönliche Definition** (Nr. 51): Sie hat eine Eigentümerin (`owner_id`, wie Auswertungen), nur diese sieht
  und startet sie. Die Aufgabenart „Prozess starten“ startet sie als Arbeit der Eigentümerin (Nr. 19). Mitteilungen
  nach aussen gibt es nur bis zu einer Obergrenze je App (Vorgabe 0). Ist das Konto deaktiviert, ruht die Definition.
  Sie braucht das Recht *Eigene Automatisierungen* der App. „Für alle bereitstellen“ ist ein Antrag (11).

`user()` ist die auslösende Person, bei einer persönlichen Definition die Eigentümerin; `has_role('Name')` deren
Rollen. Ohne Person (Zeitplan oder Fortsetzung nach einem Wartepunkt ohne menschlichen Schritt bei einer für alle
gespeicherten Definition) ist `user()` leer und `has_role()` falsch. Wer nach einem Wartepunkt in einer
Ad-hoc-Instanz handelt, ist offen (Frage 34). Eine Umsetzung für Zeilenrechte und
Prozesse, gemeinsam mit B-020 Z4 (#142); siehe RULES.md §5.

### 5.5 Oberflächen

| Aufrufer | Nutzt den Katalog als | Datenstufe |
|---|---|---|
| Regel (RULES.md) | Aktion der Phase nachher | – |
| Prozess | Schritt (6.2) | – |
| KI-Agent | Werkzeug; lesende Befehle direkt, schreibende nur als Teil eines Vorschlags (11); welche Befehle es gibt, bestimmt der Modus (Daten oder Gestalten, Nr. 51) | je Befehl, Höchststufe nach Anbieter |
| Plugin | `Saft::command($key, $input)` als Person, mit Probelauf (Plugin-API Minor, ab P1a); eigene Befehle über `SaftPlugin::commands()` ab P7 (Frage 15) | – |
| REST-API (B-023), MCP (B-033) | Endpunkt bzw. Werkzeug je Befehl, Token je Person | REST ist das Programm der Person: volle Ausgabe mit ihren Rechten. MCP ist ein Modell-Kanal: Projektor mit Datenstufe (Nr. 53) |

**Perspektive Masken (11.12.2026, [MASKS.md](MASKS.md) Abschnitt 11, B-248):** Ein weiterer Aufrufer wird später die
Aktionsmaske bzw. ein Knopf an einem Datensatz. Befehle, Läufe und Prozesse beschreiben ihre Eingaben deshalb als
Daten, und Startdialoge entstehen aus dieser Beschreibung.

**Perspektive Workflows (13.12.2026, [WORKFLOWS.md](WORKFLOWS.md), B-272 bis B-277):** Nach v0.18.0 kommen der Start
eines Prozesses von Hand am Datensatz mit Dialog, mitgelieferte Muster, Gruppen mit einer Seite „Automatisierung“ je
App und einem Startrecht je Gruppe sowie benannte Ereignisse als frei definierte Auslöser dazu. Die Etappen bis P6
ändern sich dadurch nicht; für sie gelten die Leitplanken in WORKFLOWS.md Abschnitt 9 (Auslöser und Parameterarten
erweiterbar, Rechte an einer Stelle, kein Statusmodell vorwegnehmen, keine Schreibrechte über die App-Grenze).

Die Werkzeugschicht aus AI_AGENTS V2 geht damit im Befehlskatalog auf: Ein Werkzeug ist ein Befehl mit Beschreibung
für das Modell. Werkzeuge, die keine Befehle sind (`schema`, `pages`, `validate`, `propose_process`, die Werkzeuge des
Entwurfs), bleiben in `app/Ai/Tools`. Die zwei Modi des Agenten beschreibt AI_AGENTS.md §13.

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
| `select` | Menge über eine Grundtabelle und eine Bedingung im Kontext „Auswahl“ (6.3, Nr. 52), sortiert; Ergebnis als Variable | nein |
| `foreach` | Schritte je Treffer einer Menge, **eine Transaktion je Treffer** | nein |
| `preview` | Vorschau der Menge bzw. der Wirkung für die startende Person, Treffer abwählbar (Lauf) | ja, auf die Person |
| `human` | Schritt für Menschen: freigeben oder eingeben (Parameter-Formular), an Person, Rolle oder Personenfeld, mit Frist | ja |
| `wait` | bis Zeitpunkt (`until`), Dauer (`for`), Bedingung an einem Datensatz (`when`) oder Ereignis (`on`) | ja |
| `repeat` | Schritte wiederholen, bis eine Bedingung gilt (`until`), höchstens `max` Mal (Vorgabe 10, Obergrenze im Prüfer); danach Zweig `on_max` bzw. Fehler | über seine Schritte |
| `call` | Unterprozess starten, optional auf sein Ende warten | optional |
| `command` mit `export.start`, `import.start`, `work.start` | Arbeit starten, mit `wait: true` auf ihr Ende warten (P4.3, Nr. 93) | optional |
| `fail`, `end` | Abbruch mit Meldung, Ende | – |

*Stand 12.12.2026 (P3.1, #250, Nr. 86):* In der Art `process` gibt es `command`, `if`, `wait` mit `until` (Formel mit
Ergebnis Datum oder Zeitpunkt; ein Datum weckt um 00:00 Uhr) oder `for` (`{ "minutes" | "hours" | "days": n }`), `fail`
(Meldung je Sprache) und `end`, in beliebiger Tiefe. Eine Wartezeit, die schon vorbei ist, hält nicht an. `wait when`
und `on` folgen mit P3.2, `human` mit P3.3, `repeat`, `call` und `select`/`foreach` in Prozessen mit P3.4.

*Stand 12.12.2026 (P3.2, #251, Nr. 87):* Ein Prozess kann **für einen Datensatz** laufen:
`"trigger": { "on": "record", "table": "rechnungen" }`. Mit `events` (`created`, `updated`, dazu `fields` und `when`
wie bei Regeln) startet er beim Speichern von selbst, ohne `events` startet ihn `process.start` einer Regel derselben
Tabelle. Der Datensatz heisst `@record` und ist der Treffer der Befehle ohne `table`. Je Prozess und Datensatz läuft
höchstens eine offene Instanz. `wait` kennt neben `until` und `for` jetzt `when`: eine Bedingung an den Datensatz des
Prozesses oder an `record` (`@name`, `param(x)`), die nur Felder dieses Datensatzes liest (auch berechnete); dazu
`timeout` (Formel oder Dauer) und `on_timeout` (Blöcke bei erreichter Frist; ohne schlägt die Instanz fehl). Ein
eigenes `on` gibt es nicht. Beispiel:

```json
{ "id": "zahlung", "block": "wait", "when": "offen <= 0", "timeout": "add_days(faellig_am, 10)",
  "on_timeout": [ { "id": "erinnern", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                    "title": "Rechnung {{rechnungsnummer}} ist noch offen" }, { "id": "ende", "block": "end" } ] }
```

*Stand 13.12.2026 (P3.3, #253, Nr. 88):* `human` gibt es in der Art `process`: `kind` `approve` (Ergebnis
`@name.approved`, `@name.comment`) oder `input` (`fields` wie `params`, Ergebnis `@name.<feld>`), `to` wie bei `notify`
(`starter`, `role`, `user` als Formel mit Personen-ID), `title` und `text` mit Platzhaltern, `timeout` und
`on_timeout` wie bei `wait when`. Ohne `on_timeout` erinnert SAFT einmal, die Aufgabe bleibt offen. Neu ist der Befehl
`task.create` (To-do ohne Warten) in Regeln, Läufen und Prozessen (Frage 26). Beispiel:

```json
{ "id": "freigabe", "block": "human", "kind": "approve", "to": { "role": "Musikschule" },
  "title": "Zahlungsaufschub für {{rechnungsnummer}}", "text": "Begründung: {{@antrag.grund}}",
  "timeout": "add_days(today(), 5)", "as": "freigabe" }
```

*Stand 13.12.2026 (P3.4a, #256, Nr. 89):* In der Art `process` gibt es jetzt auch `repeat` (`until` nach jedem
Durchgang, `max` Vorgabe 10, höchstens 100, `on_max`; ohne `on_max` schlägt die Instanz fehl), `call` (`process`,
`params`, `record`, `wait` Vorgabe wahr, `as` mit `@name.done`, `@name.status` und `@name.started`, `on_error: continue`)
sowie `select` mit direkt folgendem `foreach` (in `do` nur `command`, `if` und `call` ohne Warten, keine Vorschau).
`select` und `foreach` stehen nicht in einer Wiederholung. Beispiel aus der Musikschule:

```json
[ { "id": "offene", "block": "select", "table": "musikschule_rechnungen", "as": "offene",
    "where": "status = 'versendet' and offen > 0" },
  { "id": "je_rechnung", "block": "foreach", "in": "@offene", "do": [
      { "id": "ueberwachen", "block": "call", "process": "zahlung_ueberwachen", "wait": false } ] } ]
```

Die Phase *vorher* einer Regel (`reject`, `set`) ist kein Block, sondern eine Eigenheit der Art `rule` (RULES.md §4.2).

### 6.3 Ausdrücke und Variablen

Alle Bedingungen und Werte sind **Formeln** der vorhandenen Sprache (FORMULA_SPEC), mit neuen Kontextarten im
`FormulaContextKind` (Nr. 46: Funktionen aus der Matrix je Stelle):

- `rule`: dazu `changed(feld)`, `old(feld)`, `user()`, `has_role()`
- `process`: dazu `param(name)`, `@name.feld` (Variable bzw. angelegter Datensatz), `today()`, `now()`, `add_days()`,
  `user()` und `has_role()` (bei fehlender Person leer bzw. falsch)

Felder des Haupt-Datensatzes über eine Ebene wie in berechneten Feldern (Nr. 44); mehr über ein berechnetes Feld in
der Zwischentabelle (Frage 4). Handelt eine Person, lesen sie mit deren Rechten (Nr. 119).

**Auswahl einer Menge** (Nr. 52, Frage 22, FORMULA_SPEC §16): Die Bedingung von `select` und der Befehle
`record.count`, `record.search` und `record.update_where` ist eine Formel im Kontext `selection`. Sie wird an ihren
obersten `and`-Gliedern geteilt: Übersetzbare Glieder gehen als Vorfilter in die Abfrage, die übrigen rechnet PHP als
Nachfilter auf der vorgefilterten Menge; PHP bleibt die Referenz. Der Prüfer gibt jeder Auswahl eine Klasse:

| Klasse | Zählen | Sprunglink |
|---|---|---|
| ganz übersetzbar | eine Abfrage, sofort | gefilterte Datenansicht (vorübergehender Filter „Auswahl“) |
| gemischt | sofort „höchstens n“, genau als Arbeit | eingefrorene Trefferliste der Instanz |
| nur PHP | als Arbeit | eingefrorene Trefferliste der Instanz |

Übersetzbar ist die Teilmenge des Zeilenrechts (Feld gegen festen Wert, `and`/`or`, `isblank`, Pfade, `exists`,
`user()`), dazu vorab ausgerechnete feste Teile (`param()`, `today()`, `add_days()` auf festen Werten, `@name.feld`),
berechnete Felder als Spalten und Feld gegen Feld für Zahl und Datum. Der Prüfer nennt ein nicht übersetzbares Glied
und, wo möglich, die Umformung. Text wird in Bedingungen (Auswahl, Regel, Prozess, wie im Zeilenrecht) ohne
Unterscheidung von Gross- und Kleinschreibung verglichen. Handelt eine Person (5.4), filtern auch Pfade und `exists`
nach ihren Zeilenrechten; Aggregate im Nachfilter sind für Personen gesperrt, bis B-210 (#160) gelöst ist.
Bedingungen an einem einzelnen Datensatz (`if`, `wait when`, Regeln) rechnet PHP.

**Ergebnisse von Auswertungen** (P4.2, Nr. 92): `report.run` mit `as: name` legt die Variable `@name` an, mit
`@name.count` (Anzahl der Zeilen, Zahl in Formeln, z. B. `@bericht.count > 0`) und `@name.file` (Dateiname, in
Texten). Platzhalter in Texten schreiben sich `{{@bericht.count}}`. Die Zeilen selbst sind keine Variable; die Datei
geht über `attach` einer `mail` oder `file.attach` mit `report: "@bericht"` weiter.

**Ergebnisse von Arbeiten** (P4.3, Nr. 93): `export.start`, `import.start` und `work.start` mit `as: name` legen
`@name` an mit `done` (Wahrheitswert, nur nach dem Warten wahr), `status`, `count` (Zeilen bzw. Datensätze; bei
`work.start` das, was die Arbeit zählt) und `file` (Datei eines Exports). Ein abgewarteter Export geht wie eine
Auswertung über `attach` und `file.attach` weiter. Parameter von `work.start` sind Formeln je Parameter wie bei
`call`.

**Ergebnisse von Strukturbefehlen** (P4.4, Nr. 94): `report.create` mit `as: name` legt `@name.report` (Schlüssel der
neuen Auswertung) und `@name.title` an, `menu.create` `@name.menu`. `menu.create` zeigt mit `report: "@name"` auf eine
eben angelegte Auswertung. Name, Beschreibung und Bezeichnung nehmen Platzhalter; Schlüssel vorhandener Auswertungen
und Menüeinträge sind fest (`structure_fixed_key`).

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
        { "block": "human", "kind": "approve", "to": { "role": "Einkauf" }, "timeout": "add_days(today(), 3)",
          "title": { "de": "Bestellung {{nummer}} über {{betrag}} freigeben?" }, "as": "entscheid" },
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

*Stand 13.12.2026 (P3.3, Nr. 88):* Die Frist eines `human` heisst wie bei `wait when` `timeout` (statt `due`), die
Zuweisung steht unter `to`. Ohne `on_timeout` erinnert SAFT einmal an die offene Aufgabe.

Der Rechnungslauf aus dem ersten Vorschlag steht in Abschnitt 8.3.

### 6.5 Prüfer

Der `ProcessValidator` (vormals `RuleValidator`) prüft eine Definition vollständig gegen das Datenmodell, bevor sie
gespeichert, installiert, vorgeschlagen oder ausgeführt wird:

- Tabellen, Felder und Befehle vorhanden und in der App; Formeln gültig in ihrer Kontextart, Ergebnistyp passt zum
  Zielfeld; Pflichtfelder bei `record.create` belegt
- Blöcke zur Art erlaubt: `rule` ohne Wartepunkte und ohne `human`; `run` mit genau einem `select`/`foreach`;
  `process` (seit P3.1) mit `command`, `if`, `wait`, `fail`, `end`, Start von Hand, ohne Zeitplan und ohne
  `limits.expire_hours`; was später kommt, lehnt der Prüfer mit Hinweis ab
- **deklarierte Wirkung** deckt alle Befehle der Blöcke; die freigebende Person hat die Rechte dazu
- **Haltepunkte:** heikle Befehle (5.1) in Prozessen, die nicht von der Person selbst gestartet werden, bekommen
  einen `human`-Schritt davor, falls keiner da ist (Warnung bei gespeicherten Definitionen, Pflicht bei Vorschlägen
  des Agenten)
- Läufe ändern ihre eigene Auswahl (Schutz vor Doppelverarbeitung, 8.4), Ketten und Kreise (RULES.md §7.2)
- `wait` auf angebundenen Tabellen ist abgelehnt (Frage 18); `repeat` hat eine Obergrenze
- Blockschlüssel sind eindeutig und bleiben über Versionen erhalten
- Vorschläge aus dem Modus Daten und persönliche Definitionen enthalten keine Befehle der Wirkungsklasse
  `structure` (ausser persönlichen Auswertungen) und keine deklarierte Wirkung (Nr. 51)

*Stand 13.12.2026 (P4.1, #268):* Haltepunkte sind Warnungen: in einem Prozess an einem heiklen Befehl, dem auf seinem
Weg kein `human` der Art `approve` vorausgeht (ausser vor dem ersten Wartepunkt eines von Hand gestarteten Prozesses),
in einem Lauf bei Versand ohne Vorschau oder nach Zeitplan ohne Bestätigung; Regeln ohne Warnung. Pflicht werden sie
mit den Vorschlägen von Prozessen aus Worten (P6a.2); bis dahin lehnt der Prüfer `mail` und `send` in Vorschlägen ab.
*Stand 14.12.2026 (P6a.2a, Nr. 95):* In Vorschlägen sind Haltepunkte Pflicht (`proposal_hold_point`); `mail` und
`send` bleiben dort abgelehnt bis P6a.2b.
*Stand 14.12.2026 (P6a.2b, Nr. 96):* `mail` und `send` sind in Vorschlägen erlaubt: E-Mails an die Person, an Personen
aus einem Feld oder an Adressen aus Platzhaltern, nicht an Rollen, ohne geschriebene Adressen und ohne `reply_to`;
Anhänge nur an die Person. `work.start` im Vorschlag nur für lesende Arbeiten, `menu.*` bleibt abgelehnt.

*Stand 13.12.2026 (P3.4a, #256):* Der Prüfer verlangt für `call` einen für alle gespeicherten Prozess derselben App
mit aktueller Version, lehnt Kreise über die aktuellen Versionen ab, prüft die Parameter wie bei `process.start` und
verlangt bei einem Prozess für einen Datensatz einen passenden Datensatz. Er leitet `process.start` in die Wirkung ab.
Zeitplan ist für Prozesse ohne Datensatz erlaubt.

Derselbe Prüfer läuft in der Oberfläche, beim Installieren einer App und für Vorschläge der KI. Felder, die eine
Definition nutzt, sind **Nutzungen** im Table-Designer: Umbenennen führt nach, Löschen wird verhindert.

## 7. Instanz und Ausführung

### 7.1 Zustände

| Zustand | Bedeutung |
|---|---|
| `proposed` | Vorschlag (Agent) bzw. Entwurf, noch nicht freigegeben |
| `rejected`, `replaced` | Vorschlag verworfen bzw. durch einen neueren derselben Sitzung ersetzt; hat nichts bewirkt (P6a.1a, Frage 37) |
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
| `process_definitions` | App, Schlüssel, Art, Name je Sprache, Beschreibung, aktiv, Reihenfolge (Regeln), aktuelle Version, Recht je Definition; Eigentümerin und „geteilt“ (`owner_id`, `is_shared`) nach dem Muster der Auswertungen (Nr. 51) |
| `process_versions` | Definition, Version, JSON `saft-process/1`, Prüfergebnis, Freigabe (Person, Zeitpunkt, deklarierte Wirkung) |
| `process_instances` | Version (bzw. eingefrorene Definition bei flüchtigen Vorschlägen), Herkunft, Person, App, Zustand, Position, Variablen, Parameter, Grenzen und Zähler, `wake_at`, Kennung `run`, aktuelle Arbeit, `undo_of`/`undone_by` |
| `process_waits` | offene Wartepunkte mit Abonnement: Tabelle und Datensatz (Bedingung, Ereignis) bzw. Zeit |
| `process_steps` | Protokoll je Schritt: Block, Befehl, Eingabe in Kurzform, Ergebnis, Treffer, Dauer, Fehler |
| `human_tasks` | Schritte für Menschen: Instanz, Person bzw. Rolle, Art, Formular, Frist, erledigt durch, Ergebnis (10) |

Die Regel der Art `rule` hat **keine Instanzzeile**; ihr Protokoll ist `rule_runs` (RULES.md §7.5).

*Stand 07.12.2026 (P1b.1, #193):* `process_instances` trägt Herkunft `manual` oder `schedule` und das Ergebnis der
Rücknahme (`undone_at`, `undone_by`, `undo_result`, Migration 129). Persönliche Läufe nutzen `owner_id`; `is_shared`
ist angelegt, aber noch ungenutzt. Der Zeitplan ist keine eigene Tabelle, sondern eine geplante Aufgabe der Art
`process_start` (`scheduled_tasks`, Parameter: UUID der Definition). `process_waits` und `human_tasks` folgen mit P3.

*Stand 12.12.2026 (P3.1, #250):* `process_instances.wake_at` (Migration 150) trägt die Weckzeit eines Wartepunkts auf
Zeit; die Position eines Prozesses ist ein Pfad im Baum der Blöcke (`{"path": [2, "else", 0]}`). `process_waits` kommt
mit P3.2 (Abonnements), `human_tasks` mit P3.3.

*Stand 12.12.2026 (P3.2, #251):* `process_waits` (Migration 153) hält je wartender Instanz ein Abonnement: Block,
Tabelle, Schlüssel und `touched_at` (vom Schreibweg markiert). `process_instances` trägt den Datensatz des Prozesses
(`record_table_id`, `record_key`) und die Starttiefe `depth` (Migration 154); Herkunft `record` (beim Speichern) oder
`rule`.

*Stand 13.12.2026 (P3.3, #253):* `human_tasks` (Migration 155) mit App, Instanz (leer bei `task.create`), Block, Art
(`approve`, `input`, `todo`), Titel und Text je Sprache, Feldbeschreibung, Datensatz, Rolle, Zustand (`open`, `done`,
`expired`, `cancelled`), Frist, Erinnerung, Ergebnis, erledigt durch und wann; Personen in `human_task_users`
(Migration 156). Die Instanz wartet mit der Position `{"wait": "task", "task": <id>}`, ohne neue Spalte.

*Stand 13.12.2026 (P3.4a, #256):* `process_instances.caller_id` (Migration 159) verweist auf den Aufrufer eines
Unterprozesses, Herkunft `call`; ein Unterprozess für einen Datensatz trägt ihn wie jeder Prozess für einen Datensatz
(`record_table_id`, `record_key`). Der Aufrufer wartet mit der Position `{"wait": "call", "instance": <id>}`; laufende
Wiederholungen stehen als `loops` in der Position, die Treffer eines `select` in `hits`.

*Stand 14.12.2026 (P4.3, #270, Nr. 93):* `process_waits.work_item_id` (Migration 165) abonniert das Ende einer Arbeit.
Die Instanz wartet mit der Position `{"wait": "work", "work": <id>}`.

*Stand 13.12.2026 (P3.4b, #264):* `process_steps.attempt` (Migration 161) zählt die Versuche nach „Schritt
wiederholen“ und gehört zum eindeutigen Schlüssel (Instanz, Block, Treffer, Versuch); die Instanz zählt sie in
`counters.retries`.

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

*Stand 15.12.2026 (B-270, #254, Nachtrag zu Nr. 86):* Weil die Arbeit eines Stücks am Wartepunkt als „fertig“ endet,
richtet sich die Mitteilung an die startende Person nach dem Zustand der **Instanz**, nicht nach dem der Arbeit
(`ConcludesItself`, `ProcessNotices::pieceConcluded()`): keine an einem Wartepunkt, „wartet auf die Bestätigung der
Vorschau“ bei einem Lauf, sonst fertig, fehlgeschlagen oder angehalten mit Namen und Link auf die Instanz.

*Stand 12.12.2026 (P3.1, #250, Nr. 86):* Umgesetzt ist das Wecken nach Zeit. Die System-Aufgabe „Prozesse fortsetzen“
(`process_resume`) läuft alle 5 Minuten und führt je fälliger Instanz das nächste Stück sofort aus; ein Stück ist eine
Transaktion (`ProcessFlow`). Geweckt wird **ohne Person** mit der deklarierten Wirkung. Nicht geweckt wird, solange die
App gesperrt ist oder die Freigabe nicht gilt (Nr. 83); nach der neuen Freigabe derselben Version läuft die Instanz von
selbst weiter. `today()` und `now()` gelten je Stück.

*Stand 12.12.2026 (P3.2, #251, Nr. 87):* Umgesetzt ist das Wecken durch ein Ereignis am Datensatz. Der Schreibweg
(Writer nach dem Speichern und Löschen, auch neu berechnete Werte) markiert die Abonnements des Datensatzes in seiner
Transaktion und prüft die Bedingung nach dem Commit sofort; ohne Abonnement auf der Tabelle kostet das keine Abfrage.
Was dabei liegen bleibt, holt „Prozesse fortsetzen“ nach. Die Frist eines `wait when` ist eine Weckzeit. Starts
(beim Speichern, `process.start`) laufen ebenfalls nach dem Commit, das erste Stück sofort. Angebundene Tabellen sind
als Auslöser und als Wartepunkt abgelehnt (Frage 18).

*Stand 13.12.2026 (P3.3, #253, Nr. 88):* Umgesetzt ist das Wecken durch einen Menschen. Das Erledigen einer Aufgabe
startet das nächste Stück sofort, mit der deklarierten Wirkung und der erledigenden Person als `causer` (Frage 34);
ist die App gesperrt, ist das Erledigen abgelehnt, ist die Freigabe ungültig, läuft die Instanz nach der neuen
Freigabe von selbst weiter. Die Frist ist eine Weckzeit.

*Stand 13.12.2026 (P3.4a, #256, Nr. 89):* Ein Unterprozess wird in der Transaktion des Aufrufers angelegt und läuft
nach dem Commit mit seiner eigenen Wirkung. Endet er, läuft der wartende Aufrufer sofort weiter; kann er nicht laufen
(App gesperrt, Freigabe ungültig), bekommt er eine fällige Weckzeit. Die Aufgabenart „Prozess starten“ startet auch
Prozesse ohne Datensatz und überspringt nur, solange eine von ihr gestartete Instanz offen ist.

*Stand 14.12.2026 (P4.3, #270, Nr. 93):* Umgesetzt ist das Wecken durch das Ende einer **Arbeit**. `export.start`,
`import.start` und `work.start` legen die Arbeit in der Transaktion des Stücks an und stossen sie nach dem Commit an;
mit `wait: true` endet das Stück an einem Wartepunkt. Das Ende jeder Arbeit (`WorkFinished`) weckt die wartende
Instanz wie das Ende eines Unterprozesses; ein abgebrochener Prozess bricht die abgewartete Arbeit ab. `WorkItem`
bleibt ohne Wartezustand.

### 7.4 Transaktionen

- Ein Stück ohne `foreach` läuft in **einer** Transaktion auf beiden Verbindungen.
- `foreach` läuft je Treffer in einer eigenen Transaktion; ein Fehler bei einem Treffer lässt die anderen bestehen
  und steht im Protokoll (wie RULES.md §8.4). Ob ein Fehler die Instanz anhält oder weiterläuft, sagt die
  Definition (`on_error: continue | pause | fail`).
- Wirkungen nach aussen mit dem Commit des Schritts bzw. Treffers.

*Stand 13.12.2026 (P3.4a, #256):* In Prozessen laufen `select` und `foreach` als eigene Abschnitte ausserhalb der
Transaktion des Stücks, `foreach` je Treffer in einer Transaktion mit Zählern und Fortsetzen nach einer Zeitgrenze.

*Stand 14.12.2026 (P4.3, #270, Nr. 93):* Import, Export und `work.start` laufen nicht in der Transaktion des Stücks,
sondern als eigene Arbeit (Frage 25). In der Transaktion entsteht nur die Arbeit; scheitert das Stück, gibt es sie
nicht. Ein Import schreibt in den Transaktionen seiner Arbeit, mit der Kennung der Instanz.

### 7.5 Versionen

Eine Instanz hängt an der **Version**, mit der sie gestartet wurde. Wer die Definition ändert, legt eine neue Version
an; laufende Instanzen laufen mit ihrer alten Version zu Ende. Ein Feld, das eine Version laufender Instanzen nutzt,
ist nicht löschbar. Laufende Instanzen werden **nicht** auf eine neue Version umgestellt; wer die neue Version will,
bricht ab und startet neu (Frage 11, entschieden 04.12.2026). Weil Blöcke stabile Schlüssel haben, bleibt ein Umstellen
an Wartepunkten später möglich, ohne das Format zu ändern.

*Stand 13.12.2026 (P3.4b, #264, Nr. 90):* Umgesetzt ist der Schutz beim Löschen. Ein Feld oder eine Tabelle lässt sich
nicht löschen, solange eine Version mit offenen Instanzen (laufend, wartend, angehalten) sie nutzt, auch eine ältere als
die aktuelle; die Meldung nennt Lauf bzw. Prozess, Version und Zahl der Instanzen. Weil nur Deaktiviertes gelöscht wird
und das Deaktivieren die Freigabe schon ungültig macht (Nr. 83), fragt die Prüfung den Prüfer: Die Version ist jetzt
ungültig und wäre gültig, wäre das Feld aktiv. Deaktivieren, Typwechsel und Umbenennen bleiben bei Nr. 83 (Freigabe
ungültig, Instanzen festgehalten, umkehrbar). Die allgemeinen Nutzungen im Table-Designer folgen mit P5.2 (siehe unten).

*Stand 15.12.2026 (P5.1, #276, Nr. 97):* Definitionen gehen mit der App ins Paket (`automations` in `saft-app/1`, nur
die freigegebene Version); beim Installieren entstehen sie inaktiv ohne Freigabe, beim Aktualisieren wird eine
Änderung eine neue Entwurfsversion, die freigegebene läuft weiter. Ein aus dem Paket entfernter Ablauf wird
deaktiviert; Löschen ist ein eigener Schritt und gesperrt, solange Instanzen offen sind.

*Stand 15.12.2026 (P5.2, #277, Nr. 98):* Felder und Tabellen, die eine Regel, ein Lauf oder ein Prozess nutzt, stehen
im Reiter „Verwendet in“ (Bereich „Regel, Lauf, Prozess“). Die Verweise meldet der Prüfer (`ProcessReferences`), nicht
eine Textsuche. Es zählen die aktuelle Version, eine neuere Entwurfsversion, Versionen mit offenen Instanzen und offene
flüchtige Instanzen. **Umbenennen ist keine inhaltliche Änderung:** SAFT schreibt den neuen Namen in diese Dokumente,
ohne neue Version und ohne die Freigabe zu verlieren; wartende Instanzen laufen weiter. Würde ein Dokument dadurch
ungültig, bleibt es, wie es ist, und Nr. 83 greift. Das Löschen sperrt die aktuelle Version einer aktiven (oder von
SAFT deaktivierten) Definition für alle, dazu wie bisher Versionen offener Instanzen; Entwürfe, bewusst deaktivierte
und persönliche Definitionen warnen nur. Offen: Rücknahme nach einem Umbenennen (B-284, #278).

### 7.6 Protokoll und Kopf je Kennung

Die Instanz ist der **Kopf je Kennung** (RULES.md §8.7 Punkt 2, AI_AGENTS V7, Entscheidung Nr. 50): Jede Änderung
trägt `run = process:<uuid>` bzw. `assistant:<uuid>`; die Rücknahme liest alte Werte aus dem Änderungsprotokoll wie
die Sammeländerung (Nr. 28), legt angelegte Datensätze in den Papierkorb, löst angehängte Dateien, lässt erzeugte
Dokumente mit Hinweis und vergebene Nummern (Nr. 26) stehen. Befehle mit `undo: none` (versandte Mails, Webhooks,
Strukturänderungen) werden in der Rücknahme als nicht zurücknehmbar gemeldet. `bulk_changes` bleibt der Kopf der
Sammeländerung mit eigener Liste in der Datenansicht (Nr. 28, 29); die Rücknahme-Arbeit wird gemeinsam.

*Stand 07.12.2026 (P1b.1, #193):* Umgesetzt für Läufe. Die Rücknahme ist die gemeinsame Arbeit `UndoWork` mit den
Quellen `BulkUndo` und `ProcessUndo`, keine eigene Instanz; die Instanz trägt das Ergebnis und lässt sich erneut
zurücknehmen, wenn Datensätze stehen blieben. Sie handelt wie der Lauf (deklarierte Wirkung bzw. Eigentümerin).
Zurücknehmen darf, wer die Instanz steuern darf, einen persönlichen Lauf nur die Eigentümerin. Angehängte Dateien und
erzeugte Dokumente kommen in Läufen erst mit P1b.2 bzw. P4 vor. Das Protokoll zeigt jede Zeile im Klartext aus der
Zusammenfassung (Ergänzung zu P1a.2); gespeichert bleiben Code und Feld, nie Werte (Nachtrag zu Nr. 50).

*Stand 13.12.2026 (P3.4b, #264, Nr. 90):* Umgesetzt für Prozesse. Zurücknehmen lässt sich eine beendete,
fehlgeschlagene oder abgebrochene Instanz, wenn auch alle ihre Unterprozesse zu Ende sind. Ein Gang nimmt die Instanz
und alle Unterprozesse zurück (über `caller_id`, alle Ebenen, mit und ohne Warten), jede mit ihrer Kennung, rückwärts
in der Reihenfolge des Schreibens; angeboten wird er nur an der obersten Instanz. Akteur ist die deklarierte Wirkung.
Aufgaben und To-dos sowie über `process.start` gestartete Prozesse bleiben und werden gemeldet, wie Mitteilungen,
Dokumente und Nummern.

*Stand 14.12.2026 (P4.2, #269, Nr. 92):* Dateien. Was ein Lauf oder Prozess aus einem Dateifeld entfernt
(`file.detach`, auch `record.update`, das ein Dateifeld leert), löscht SAFT nicht, sondern parkt es unter der Kennung
(`record_files.detached_run`); die Rücknahme stellt den Feldwert wieder her und hängt die Dateien wieder an. Nachfrage
und Ergebnis nennen sie („kommen zurück“). Angehängte Dateien gehen mit dem alten Feldwert weg. Geparkte Dateien
bleiben, solange es die Instanz gibt.

*Stand 14.12.2026 (P4.3, #270, Nr. 93):* Arbeiten. Die Datensätze eines Imports aus einem Lauf oder Prozess tragen die
Kennung im Änderungsprotokoll; die Rücknahme legt sie in den Papierkorb. Exporte und andere Arbeiten bleiben; Nachfrage
und Ergebnis nennen sie („bleiben, wie sie sind“). Das Protokoll nennt je Schritt die Arbeit, ihren Zustand und ihre
Anzahl; scheitert sie, steht der Code `processes.work_failed` an der Zeile.

*Stand 14.12.2026 (P4.4, #272, Nr. 94):* Strukturbefehle. Zu jeder angelegten Auswertung und jedem angelegten
Menüeintrag hält das Protokoll einen Fingerabdruck der Inhaltsfelder (ohne Sortierung). Die Rücknahme löscht, was
unverändert ist, rückwärts (den Menüeintrag vor seiner Auswertung); Geändertes, ein Eintrag mit Kindern und was die
Instanz geändert oder gelöscht hat, bleiben und werden in Nachfrage und Ergebnis genannt. Kein Papierkorb für
Verwaltungsobjekte.

*Stand 15.12.2026 (B-284, #278, ARCHITECTURE Nr. 102):* Struktur seit dem Lauf geändert. Das Protokoll nennt Felder
beim Namen von damals; die Rücknahme ordnet sie über die Feldgeschichte (Anlegen, Umbenennen, Löschen von Feldern
stehen selbst im Protokoll) dem heutigen Feld zu. Ein umbenanntes Feld geht unter seinem neuen Namen zurück, auch
nach mehrfachem Umbenennen; ein neues Feld mit dem alten Namen wird nicht geschrieben. Felder, die es nicht mehr gibt
oder die inaktiv sind, bleiben; Nachfrage, Meldung und `undo_result.lost_fields` nennen sie. Die Datensätze einer
gelöschten Tabelle zählen als „gibt es nicht mehr“, der Rest geht zurück. Gilt für Läufe, Prozesse samt
Unterprozessen, Folgen des Assistenten, Folgeänderungen von Regeln und Importe eines Laufs.

### 7.7 Kontrolle

Auf der Seite einer Instanz (und für den Agenten über Befehle, 11): **anhalten**, **fortsetzen**, **abbrechen**
(laufendes Stück über `CleansUp::abort()`, offene Wartepunkte und Aufgaben werden geschlossen), **Schritt
wiederholen** (nach Fehler), **zurücknehmen** (7.6). Wer das darf: die startende Person, wer die Definition
verwalten darf, und für fremde Instanzen das Recht *Prozesse: überwachen* der App.

*Stand 12.12.2026 (P3.1, #250):* Für Prozesse gelten Abbrechen, Anhalten und Fortsetzen; dazu **Jetzt fortsetzen** an
einem Wartepunkt auf Zeit (überspringt die restliche Wartezeit, nur mit *Prozesse: verwalten*). Schritt wiederholen,
Zurücknehmen und *Prozesse: überwachen* folgen mit P3.4; bis dahin ist die Rücknahme für Prozesse gesperrt.

*Stand 12.12.2026 (P3.2, #251):* **Jetzt fortsetzen** gilt auch an einem Wartepunkt auf einen Datensatz: Die Instanz
läuft weiter, als wäre die Bedingung erfüllt.

*Stand 13.12.2026 (P3.3, #253):* An einer Aufgabe gibt es **Jetzt fortsetzen** nicht; die Verwaltung erledigt sie
stattdessen. Endet eine Instanz, werden ihre offenen Aufgaben „abgebrochen“.

*Stand 13.12.2026 (P3.4a, #256):* Wer einen Aufrufer abbricht, bricht den Unterprozess ab, auf den er wartet. Am Warten
auf einen Unterprozess gibt es **Jetzt fortsetzen** nicht. Schritt wiederholen, Zurücknehmen und *Prozesse:
überwachen* folgen mit P3.4b.

*Stand 13.12.2026 (P3.4b, #264, Nr. 90):* Die Kontrolle ist vollständig.
- **Recht *Prozesse: überwachen*** (`processes.monitor`): Instanzen der Läufe und Prozesse für alle sehen, anhalten,
  fortsetzen, abbrechen, Schritt wiederholen, zurücknehmen; Definitionen nur lesen. Nicht: **Jetzt fortsetzen**,
  fremde Aufgaben erledigen, Sammeldatei herunterladen. Persönliche Läufe und Läufe des Assistenten bleiben bei
  Eigentümerin und Verwaltung.
- **Startende Person** ist nur, wer wissentlich gestartet hat: Bei der Herkunft `record`, `rule` und `call` sieht die
  auslösende Person die Instanz, steuert sie aber nicht.
- **Schritt wiederholen** (nur Prozesse): nach einem Fehler in einem Schritt oder einem gescheiterten Unterprozess
  läuft das zurückgerollte Stück ab dem letzten Wartepunkt noch einmal, in einem `foreach` ab dem gescheiterten
  Treffer; nicht nach `fail`, einer Frist ohne `on_timeout`, einer Wiederholung ohne `on_max`, einem gelöschten
  Datensatz, einem Abbruch oder einer Rücknahme. Hat ein Aufrufer auf den Unterprozess gewartet, wird am Aufrufer
  wiederholt. Die gescheiterte Protokollzeile bleibt, der neue Versuch steht daneben („Versuch 2“).
- **Zurücknehmen:** siehe 7.6.
- Die Steuerung durch den Agenten über Befehle folgt mit P6a.2. *Stand 14.12.2026 (P6a.2a):* Für flüchtige Prozesse
  verlängert bzw. führt die Person auf der Instanzseite fort; der Agent fragt den Stand mit `process_status` ab und
  hält mit `process_pause` an.

### 7.8 Ohne Queue-Worker

Läuft eine Instanz von Hand an, treibt die offene Seite die Stücke wie heute die Arbeiten (Treiber `auto`).
Zeitgesteuerte Starts, Weckzeiten und Fortsetzungen ohne offene Seite brauchen den Scheduler: Cron oder, auf Webspace
ohne Cron, den **Web-Cron (B-117, #54)**. Ein Queue-Worker ist nicht nötig (Nr. 23). Ohne beides wecken die Liste der
Prozesse, die Seite eines Prozesses und die Instanzseite beim Öffnen die fälligen Instanzen (P3.1).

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
   `bezahlt = 0 and mahnstufe < 3 and faellig_am < add_days(param(stichtag), -30)` (ganz übersetzbar, Nr. 52;
   `days_between(faellig_am, param(stichtag)) > 30` träfe dasselbe, wäre aber ein Nachfilter in PHP).
2. **Parameter:** Name, Art, Vorgabe (Formel, z. B. `today()`), Pflicht.
3. **Befehle je Treffer:** `record.create`, `record.update`, `notify`, `document.generate` und `create_each` (8.3).
4. **Abschluss** (optional): gesammelte Dokumente als ZIP bzw. Sammel-PDF, Benachrichtigung mit Zusammenfassung.

*Stand 14.12.2026 (P4.2, Nr. 92):* Vor der Auswahl stehen wahlweise Schritte **„Zuerst“**, die einmal laufen
(Auswertung, E-Mail, Mitteilung, Aufgabe, Datei anhängen, Bedingung). Ein Lauf darf ganz ohne Auswahl sein und besteht
dann nur aus ihnen, z. B. „jeden Montag die Auswertung ‚Präsenzquote‘ als Excel an die Schulleitung, wenn
`@praesenz.count > 0`“.

*Stand 14.12.2026 (P4.3, Nr. 93):* In „Zuerst“ stehen auch **„Daten exportieren“**, **„Daten importieren“** und
**„Arbeit starten“**, nur dort und nur direkt (nicht in einer Bedingung). Mit „Auf das Ende warten“ geht der Lauf
erst weiter, wenn die Arbeit fertig ist; dann gibt es ihre Datei und ihre Anzahl (`@export.file`, `@import.count`).
Beispiel: „jeden Montag die offenen Bestellungen als Excel exportieren und an den Einkauf senden“ oder „die Datei im
Datensatz ‚Lieferantenliste‘ importieren, dann die neuen Lieferanten benachrichtigen“. Dateien zum Import liegen per
Konvention in einer Tabelle der App mit Dateifeld (z. B. „Importdateien“); benannte Ablageorte folgen mit B-282
(EdElling/SAFT-XT-planung#271, Frage 46).

*Stand 14.12.2026 (P4.4, Nr. 94):* In „Zuerst“ stehen auch **„Auswertung anlegen“** (als Kopie einer Auswertung der
App), **„Auswertung ändern“**, **„Auswertung löschen“**, **„Menüeintrag anlegen“** und **„Menüeintrag ändern“**, nur
direkt. Beispiel: „zum Quartalsbeginn die Auswertung ‚Umsatz‘ als ‚Umsatz Q1‘ kopieren und unter ‚Auswertungen‘
einhängen“. Ein ganzer Aufbau und `shared` gehen über das JSON oder den Assistenten; ein persönlicher Lauf kennt nur
die Auswertungen.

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
    { "block": "select", "table": "kunden", "where": "exists(lieferungen, verrechnet = 0)", "as": "treffer" },
    { "block": "preview", "of": "@treffer", "show": ["name", "sum(lieferungen.verrechnet = 0)"] },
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
Markierung gegen Doppelverrechnung). Die Auswahl nutzt `exists(kind, bedingung)` (ganz
übersetzbar, Nr. 52); ein Aggregat nimmt als zweiten Wert die Verknüpfung, keine Bedingung, die Anzahl in der Vorschau
ist darum `sum(lieferungen.verrechnet = 0)` (FORMULA_SPEC §9).

**Umgesetzt in P1b.2** (07.12.2026, EdElling/SAFT-XT-planung#194), mit Abweichungen vom Beispiel oben: (1) Der Befehl
heisst `record.create_each` und ist ein Schritt des Runners, kein Befehl des Katalogs (Nachtrag zu Nr. 47); `via`
nennt bei mehreren Verknüpfungen die gemeinte. (2) Die Wirkung deklariert Befehle je Tabelle; `document.generate`
steht mit der Tabelle der Vorlage, nicht mit dem Vorlagennamen. (3) `store` ist ein Schalter (`true`), das Format ist
immer PDF; `collect` (`pdf` oder `zip`) fasst die Dokumente eines Blocks zu einer Sammeldatei an der Instanz zusammen.
(4) `as` am `foreach` nennt den Treffer (`@schueler`). (5) Eine Verknüpfung darf in der Auswahl mit einem festen
Schlüssel verglichen werden (Nr. 63), etwa `semester = param(semester)` mit einem Parameter vom Typ `record`; den
Datensatz selbst wählt `id = param(rechnung)` mit einem Parameter derselben Tabelle (B-229, 09.12.2026, Nachtrag zu
Nr. 63), nicht in `record.update_where`. Einem Feld des gewählten Datensatzes folgt `param(schueler).rechnung_an`, auch über
Verknüpfungen (B-234, 09.12.2026, Nachtrag zu Nr. 63); es gilt auch in `if`, Werten und Platzhaltern.
(6) `record.create_each` und `record.update_where` schreiben höchstens `PROCESS_SET_MAX` (200) Datensätze je Schritt.
Prüfstein ist der **Rechnungslauf der Musikschule** (`MusikschuleDemoSeeder::invoiceRun()`, App 1.12): je Schülerin
oder Schüler mit aktiven, nicht verrechneten Anmeldungen eines Semesters eine Rechnung an die Person in „Rechnung an“,
eine Position je Anmeldung, die Rechnung in der Anmeldung als Markierung, die Semesterrechnung abgelegt und gesammelt.
Gruppiert wird je Schülerin oder Schüler, nicht je Rechnungsempfänger (F-20 in MUSIKSCHULE.md M-5): Zwei Kinder
derselben Kontaktperson bekommen zwei Rechnungen. Eine Gruppierung über die Kontaktperson als Master-Tabelle ginge mit
denselben Bausteinen, wenn auch erwachsene Schüler eine Kontaktperson hätten.

### 8.4 Kein Doppelverarbeiten

- Verarbeitete Datensätze werden **markiert** (`verrechnet`, `mahnstufe + 1`, `gemahnt_am`), die Auswahl schliesst
  sie aus. Der Prüfer warnt, wenn ein Lauf kein Feld seiner Auswahl setzt.
- Eine Definition hat höchstens **eine offene Instanz** (wartend, laufend oder angehalten); „Starten“ ist so lange
  gesperrt. Die Ausnahme ist allein die Art `process` (P3), deren Instanzen je Datensatz nebeneinander laufen dürfen.
  Die Meldung, die Spalte „Letzte Instanz“ und der Tooltip am Startknopf nennen Person, Zeit und Zustand der offenen
  Instanz für alle, die den Lauf starten dürfen; „Offene Instanz öffnen“ nur mit Sicht auf die Instanz (startende
  Person oder *Prozesse: verwalten*). Umgesetzt in P1a.2 (06.12.2026).
  *Stand 08.12.2026 (Abnahme v0.16.0, Befund B5):* Der Knopf „Starten“ ist bei offener Instanz tatsächlich gesperrt
  (bisher nur die Meldung nach dem Klick); zur Instanz führt das Kennzeichen in „Letzte Instanz“. Die Meldung mit
  „Offene Instanz öffnen“ bleibt für den Fall, dass jemand startet, während der Startdialog offen ist.
  *Stand 07.12.2026 (B-223, EdElling/SAFT-XT-planung#178):* Eine wartende (Vorschau) oder angehaltene Instanz verfällt
  nach ihrer Wartezeit: `limits.expire_hours` (1–720) oder die Vorgabe der App-Einstellungen (24 Stunden, Entscheid
  07.12.2026). Danach zählt sie nicht mehr als offen und heisst in den Listen „Verfallen“; abgebrochen wird sie von der
  System-Aufgabe „Abgelaufene Läufe abbrechen“ (stündlich), ohne Cron beim nächsten Start, beim Öffnen der Instanz oder
  beim Versuch, sie zu bestätigen bzw. fortzusetzen. Protokollzeile mit eigenem Code (`processes.preview_expired`,
  `processes.paused_expired`), Mitteilung an die startende Person, ohne sie an die Verwaltung, auf Wunsch immer auch an
  die Verwaltung. Angehaltene Instanzen verfallen mit (Entscheid 07.12.2026), keine Erinnerung vor dem Ablauf.
- Jeder Treffer in eigener Transaktion; das Protokoll zeigt, was fehlte. Optimistische Sperre je Treffer zwischen
  Vorschau und Ausführung (Version aus der Vorschau, wie `BulkRecordsWork`).

### 8.5 Rechte, Bedienung, Zeitplan

- **Recht je Definition** (*Lauf ausführen: Mahnlauf*), wie bei Auswertungen; verwalten über *Prozesse: verwalten*.
  Eine persönliche Definition (5.4) startet nur ihre Eigentümerin; sie braucht kein Recht je Definition.
- **Starten:** Menüeinträge bzw. Seite *Prozesse* der App; Dialog mit Parametern, Vorschau, Bestätigen, Fortschritt,
  Ergebnis und Download.
- **Zeitplan:** Die Aufgabenart „Prozess starten“ startet die Definition mit den Vorgaben der Parameter. Die Vorschau
  entfällt oder wird zu einem `human`-Schritt „Freigeben“ (Wahl in der Definition).
  *Stand 07.12.2026 (P1b.1, #193):* Umgesetzt als `ProcessStartTask` (`process_start`, auch über den Web-Cron). Ein
  Lauf für alle startet ohne Person mit seiner Freigabe, ein persönlicher als Arbeit der Eigentümerin. Statt eines
  `human`-Schritts (P3) entscheidet `schedule.preview`: `wait` (Vorgabe) hält an und meldet es der Verwaltung bzw. der
  Eigentümerin, `skip` läuft ohne Bestätigung durch. Übersprungen wird mit Begründung, wenn der Lauf inaktiv ist, eine
  Instanz offen ist oder die Eigentümerin inaktiv ist bzw. *Eigene Automatisierungen* verloren hat. Läufe für alle plant
  die Verwaltung über die geplanten Aufgaben, persönliche die Eigentümerin mit der Aktion „Zeitplan“ ohne Rechte für
  geplante Aufgaben (`ProcessSchedule`); Abschalten lässt den Zeitplan ruhen, Löschen des Laufs löscht ihn.
  *Stand 07.12.2026 (B-223):* Mit `schedule.preview: wait` gilt die Wartezeit aus 8.4; die Mitteilung nennt das Datum
  des Ablaufs, vom Verfallen erfahren dieselben Personen. Der nächste Termin bricht eine verfallene Instanz selbst ab und
  startet neu; ist die Wartezeit länger als der Abstand der Termine, wird er übersprungen, solange sie noch wartet.
  *Stand 31.12.2026 (B-308, Nr. 116):* Ein gelöschtes Konto zählt wie ein inaktives; der Zeitplan bleibt und startet nach
  dem Wiederherstellen wieder. Endgültiges Löschen des Kontos löscht Lauf und Zeitplan.
- **Ohne Queue-Worker:** 7.8.

### 8.6 Voraussetzungen und Grenzen

**Voraussetzungen:** Nummernkreise (B-135, vorhanden), Datumsfunktionen (B-184, B-167, vorhanden), Kontext „Auswahl“ mit
`exists` (Nr. 52, P1a), Dokumente aus Vorlagen und Versand (vorhanden).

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

*Stand 13.12.2026 (P3.3, #253, Nr. 88):* Umgesetzt sind „Meine Aufgaben“ (Systemmenü nach dem Dashboard, Liste über
alle Apps, Seite je Aufgabe), das Widget „Meine Aufgaben“ (Recht `widgets.my_tasks`) und die Glocke („Neue Aufgabe“,
„Frist erreicht“). *Freigeben* und *Eingeben* als Block `human`, dazu *To-do* über `task.create`; *Vorschau
bestätigen* bleibt bei den Läufen. Eine Rolle bleibt dynamisch, Personen werden beim Anlegen aufgelöst; sehen und
erledigen dürfen aktive Mitglieder der App mit Leserecht auf den Datensatz, dazu die Verwaltung der App. Wer zuerst
erledigt, erledigt für alle. Die Frist ist `timeout`: mit `on_timeout` dessen Zweig, sonst eine Erinnerung. Das
Protokoll nennt, wer freigegeben, abgelehnt oder eingegeben hat, ohne die Werte; das Ergebnis steht im
Änderungsprotokoll der Aufgabe.

*Stand 30.12.2026 (B-291, #291, Nr. 113):* `notify` und `mail` gehen nur an Personen mit Sicht auf den Treffer bzw. den
Datensatz des Prozesses und auf jeden, den der Text über `param(x).feld` oder `@name.feld` nennt; das Protokoll nennt
die Zahl der Ausgelassenen (`withheld`). Die Glocke zu einer Aufgabe bekommen nur Zugewiesene mit Sicht auf ihren
Datensatz, sonst die Verwaltung.

## 11. Ad-hoc-Prozesse durch einen KI-Agenten

Ein Ad-hoc-Prozess ist eine **flüchtige Definition**, die der Agent vorschlägt. Der Ablauf folgt AI_AGENTS.md
(Übersetzer-Architektur, Datenstufen) und ersetzt dort „Lauf“ durch „Prozessdefinition“ (Nr. 47):

| Phase | Was geschieht | Wer |
|---|---|---|
| **Vorschlagen** | Der Agent liest Schema und Befehle (Stufe 0), zählt (Stufe 1), baut die Definition als **Entwurf in Schritten** auf (unten) und ruft `propose_process(definition)`. Der Prüfer kontrolliert; Fehler gehen einmal zur Korrektur zurück. Ergebnis: Instanz im Zustand `proposed`. | Agent, SAFT |
| **Zeigen** | Zusammenfassung in Sätzen, Schritte mit Wirkungsklasse, Anzahlen aus dem Probelauf des ersten Stücks, Treffer (nur für die Person), heikle Schritte hervorgehoben, vorgeschlagene **Grenzen** | SAFT |
| **Freigeben** | Die Person prüft, wählt Treffer ab, passt Grenzen an und gibt frei: „einmalig“ oder „für mich speichern“ (persönliche Definition, 5.4). Heikle Schritte bestätigt sie einzeln oder bekommt dafür einen Haltepunkt. | Person |
| **Ausführen** | Als Instanz mit Herkunft `assistant`, Kennung `assistant:<uuid>`, als die freigebende Person; Grenzen setzt der Ausführer durch, nicht das Modell | SAFT |
| **Überwachen** | Instanzseite für die Person; für den Agenten die Befehle `process.status` (Stufe 1: Zustand, Zählungen, Fehlerquote) und `process.list`. Der Agent meldet Auffälligkeiten in der Sitzung. | Person, Agent |
| **Eingreifen** | Anhalten darf der Agent (`process.pause`, wirkt sofort, ist ungefährlich). Abbrechen, Fortsetzen und Zurücknehmen schlägt er vor, die Person bestätigt. Eine **Änderung** an einer laufenden Instanz ist ein neuer Vorschlag (abbrechen und ersetzen) mit neuer Freigabe. | Agent schlägt vor, Person entscheidet |
| **Nachvollziehen** | Sitzung mit Werkzeugaufrufen, Vorschlag mit Prüfergebnis, Freigabe (wer, wann, welche Grenzen), Schrittprotokoll, Änderungsprotokoll `via assistant`, Rücknahme | alle mit Recht |

**Ohne KI** (*Stand 31.12.2026*, B-275/E1, ARCHITECTURE Nr. 117): „Einmal ausführen“ im Editor eines Laufs oder Prozesses
geht ab „Zeigen“ denselben Weg, mit Herkunft `manual`, Kennung `process:<uuid>` und dem Recht *Eigene
Automatisierungen*. Die Liste „Vom Assistenten“ heisst seither „Einmalig“ und enthält beide Herkünfte.

**Geltung und Aufbewahrung** (*Stand 31.12.2026*, B-275/E2, ARCHITECTURE Nr. 118): Jede Instanz nennt ihre Geltung
(einmalig, persönlich, für alle, Definition gelöscht) neben der Herkunft. Einmalige Instanzen löscht die Aufgabenart
`process_prune` nach ihrem Ende: nie freigegebene nach 30, ausgeführte nach 365 Tagen, eine Folge nur als Ganzes.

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

**Entwurf in Schritten** (Nr. 51, AI_AGENTS.md §13.5): Der Agent erzeugt die Definition nicht in einem Wurf. SAFT
hält einen Entwurf in der Sitzung; der Agent setzt Auswahl und Blöcke einzeln, der Prüfer antwortet nach jedem
Schritt, Zählung und Probelauf liefern Zahlen und Fehlercodes. Erst der geprüfte Entwurf wird mit `propose_process`
zur Instanz im Zustand `proposed`.

**Autonomie** (AI_AGENTS.md §13.6): Stufe A ist der Ablauf der Tabelle oben (ganz planen, einmal freigeben). Auf
Stufe B führt SAFT nach der Freigabe einen Schritt aus, der Agent sieht das Ergebnis als Zahlen und schlägt den
nächsten vor; jeder schreibende Schritt braucht seine Freigabe, alle laufen unter einer Kennung. Stufe C (ein
freigegebener Rahmen aus `effect` und `limits`, in dem der Agent selbstständig arbeitet) ist zurückgestellt (Frage 39).

**Speichern und Antrag** (Nr. 51): „Für mich speichern“ macht aus dem Vorschlag eine **persönliche Definition**; sie
läuft danach ohne KI, mit Herkunft `process`, als ihre Eigentümerin (5.4). Soll sie für alle gelten, stellt die
Eigentümerin einen **Antrag**: Wer die Prozesse der App verwaltet, prüft die Definition im Modus Gestalten und gibt
sie mit deklarierter Wirkung frei (5.4, Nr. 49). Regeln entstehen aus dem Modus Daten nur als Antrag; ausgenommen ist
die persönliche Benachrichtigung (RULES.md §4.1). Der Agent kann vorhandene Definitionen auch nur starten
(`process.start` mit Parametern): Das ist der Weg „vorgefertigte Aktion“ aus AI_AGENTS 5.3.

**Stand P6a.1a** (08.12.2026, EdElling/SAFT-XT-planung#196): Die Phasen Vorschlagen bis Nachvollziehen sind für die Art
`run` gebaut, mit folgenden Festlegungen (ARCHITECTURE Nr. 65 und Nachträge zu Nr. 50, 51, 53, 54, 57):

- **Vorschlag als Instanz ohne Definition:** `ProcessService::propose()` prüft (Vorschlagsmodus des Prüfers), friert
  die Treffer ein, macht einen Probelauf über höchstens 20 Treffer (`ProcessTrial`, zurückgerollt) und rechnet
  `max_records` daraus auf alle Treffer hoch. Ein offener Vorschlag derselben Sitzung wird `replaced`.
- **Zeigen und Freigeben** auf der Instanzseite: Zusammenfassung in Sätzen, Probelauf mit Fehlertexten, Treffer mit
  Abwahl, Abschnitt „Freigabe“ mit der Höchstzahl und einem Häkchen je heiklem Schritt (`record.delete`,
  `record.update_where`) statt eines Haltepunkts, „Freigeben und ausführen“ und „Verwerfen“. Im Chat eine Karte der
  Art Instanz mit dem heutigen Zustand und „Ansehen und freigeben“ bzw. „Lauf öffnen“.
- **Pflichtgrenzen:** `max_records` ist Pflicht. Mitteilungen nach aussen gibt es in Vorschlägen nicht (`notify` nur
  an die Person), die Grenze dafür entfällt bis dahin. „Start bis“ ist der **Verfall des Vorschlags** 24 Stunden nach
  dem Vorschlagen; nach der Freigabe startet der Lauf sofort. „Laufzeit bis“ entfällt, weil Läufe keine Wartepunkte
  haben (kommt mit P6a.2).
- **Überwachen und Eingreifen:** `process.status` und `process.pause` (Plugin-API 1.19) als Werkzeuge
  `process_status` und `process_pause`, angesprochen über die Karten-Kennung. Statt `process.list` hat die Person den
  Reiter **„Läufe | Läufe des Assistenten“** (seit P6a.2a „Vom Assistenten“, auch über „Prozesse“) über beiden Listen, mit der Zahl offener Vorschläge. „Anhalten“ gibt es
  für jede laufende Instanz.
- **Stufe B:** `propose_process` mit `after` hängt an einen fertigen Lauf derselben Sitzung, schreibt unter dessen
  Kennung und lässt sich erst nach dem Ende des vorigen freigeben; zurückgenommen wird die Folge nur als Ganzes am
  ersten Lauf („Zum ersten Lauf der Folge“ an den übrigen).
- **Offen:** „Für mich speichern“, Antrag und Auswahlkarte (P6a.1b, #197); einen erledigten Lauf als Lauf speichern
  (B-228, #199, später). *Beide erledigt:* P6a.1b am 08.12.2026, B-228 als Parameter beim Speichern am 09.12.2026.

**Stand P6a.1b** (08.12.2026, EdElling/SAFT-XT-planung#197): Auswahlkarte, Speichern und Antrag sind gebaut
(ARCHITECTURE Nr. 66 und Nachträge zu Nr. 51, 53, 65):

- **Auswahlkarte mit Rückfluss:** Das Werkzeug `choose_record` zeigt der Person bis zu 20 Treffer einer Bedingung und
  beendet die Runde. Die Wahl erreicht das Modell als Verweis `r1`, `r2`, …; `draft_select` setzt ihn als Parameter der
  Art `record`, die Bedingung vergleicht ein Verknüpfungsfeld mit `param(name)`. Beim Vorschlagen bindet SAFT den
  Schlüssel an die Instanz, die Freigabe prüft die Sichtbarkeit erneut. Ein Vorschlag hat damit Parameter, aber nur
  diese Art. „Genau dieser eine Datensatz“ („diese Rechnung stornieren“) geht seit B-229 (09.12.2026,
  EdElling/SAFT-XT-planung#200) mit `id = param(name)`, wenn der Parameter aus der Tabelle des Laufs ist (Nachtrag zu
  Nr. 63); einen frei geschriebenen Schlüssel gibt es nicht.
  Steht der gesuchte Datensatz an einem Feld des gewählten („die Rechnung an die Kontaktperson des Schülers“), folgt
  der Lauf ihm mit `param(schueler).rechnung_an` (B-234, 09.12.2026, EdElling/SAFT-XT-planung#205), statt ein zweites
  Mal wählen zu lassen; SAFT liest den Wert mit den Zeilenrechten der Person.
- **Für mich speichern:** Abweichend von der Tabelle oben gibt es das nicht bei der Freigabe und nicht auf der Karte im
  Chat (Nutzerentscheid 08.12.2026), sondern als Knopf auf der Seite eines eigenen Laufs des Assistenten, vor oder nach
  der Ausführung. Der persönliche Lauf übernimmt die Grenze, bekommt auf Wunsch eine Vorschau nach der Auswahl, macht
  Parameter „Datensatz“ zur Pflicht ohne Vorgabe und nennt seine Herkunft. Damit ist B-228 aufgegangen; Parameter
  beim Speichern vorschlagen bleibt #199 (später).
  *Stand B-228* (09.12.2026, EdElling/SAFT-XT-planung#199, Nachtrag zu Nr. 51): Der Dialog schlägt jetzt feste Werte
  als Parameter vor, ohne KI aus der Definition (`ParamSuggestions`): Vergleiche eines Felds mit einem festen Wert in
  Auswahl und `if`, Werte aus einem Literal in `record.create`/`record.update`; nie Schlüssel, Verknüpfungen oder
  Literale in Rechnungen. Gleiches Feld mit gleichem Wert wird ein Parameter. Ein festes Datum wird relativ zu
  `started_at` der Instanz (`add_days(today(), n)`) und ist als einziges vorgewählt. Die Person gibt Bezeichnung und
  Vorgabe; ein Zeitplan nimmt die Vorgabe. Parameter „Datensatz“ bleiben ohne Vorgabe (Nr. 53), der Lauf startet
  darum nicht nach Zeitplan. Ein Antrag nimmt die Parameter mit der Version mit. *Stand 16.12.2026 (B-236 #210 mit
  B-272/W1, ARCHITECTURE Nr. 104):* Ein Wert aus einem Auswahlfeld wird ein Parameter mit `options_of: {table, field}`;
  der Startdialog zeigt die Optionen des Felds, und der Start lehnt einen anderen Wert ab.
- **Antrag:** Abweichend vom Text oben ohne Modus Gestalten. Die Eigentümerin stellt ihn auf der Seite ihres
  persönlichen Laufs oder gleich beim Speichern; beantragt wird die geltende Version, eingefroren. Die Verwaltung
  erfährt es in der Glocke, findet ihn über den Filter „Offene Anträge“ und übernimmt ihn als Kopie für alle (Entwurf,
  inaktiv, ohne Wirkung; Wirkung und Freigabe von Hand im Formular) oder lehnt ihn mit Begründung ab. Der Antrag steht
  an der Definition, eine eigene Tabelle gibt es nicht (Migration 136). Das Prüfen im Gespräch folgt mit P6b.2.
  *Stand P6b.2b* (15.12.2026, EdElling/SAFT-XT-planung#284, ARCHITECTURE Nr. 101 und Nachtrag zu Nr. 66): Auf der
  Ansicht-Seite des beantragten Laufs erklärt der **Prüf-Assistent** der Verwaltung die eingefrorene Version, nennt
  Wirkung und Auffälligkeiten und formuliert auf Wunsch eine Begründung, die „Als Begründung verwenden“ in den
  Dialog „Antrag ablehnen“ holt. Er ändert nichts und entscheidet nie. Die Kopie für alle trägt seither die aus den
  Schritten abgeleitete Wirkung, statt ohne Wirkung mit Prüffehlern zu entstehen; die Freigabe bestätigt sie.

**Stand B-233** (09.12.2026, EdElling/SAFT-XT-planung#204, ARCHITECTURE Nr. 69): Ein Stück von P6b.2 ist vorgezogen.
Auf „Lauf erstellen“, „Neuer persönlicher Lauf“ und „Lauf bearbeiten“ baut oder ändert der Assistent den Lauf im
Editor, mit denselben Entwurfswerkzeugen wie im Assistenten · Daten, dazu Parameter und Schritte in Bedingungen. Er
sieht nur Datenstufe 0; **Übernehmen** setzt den Entwurf in den Editor, gespeichert und freigegeben wird wie bisher.
Recht *KI-Assistent: Läufe* je App (Migration 137). Regeln und Prozesse aus Worten bleiben bei P6b.2 (Regeln: B-258,
Nr. 81; Prozesse: P6b.2a, Nr. 100).

**Stand P6a.2a** (14.12.2026, EdElling/SAFT-XT-planung#274, ARCHITECTURE Nr. 95): Die Phasen Vorschlagen bis
Nachvollziehen gelten jetzt auch für die Art `process`, als flüchtige Instanz der Person:

- **Vorschlagen:** Werkzeug `draft_process` (Name, Beschreibung, Parameter aus gewählten Datensätzen), danach
  `draft_step` mit `wait` (Zeit, Datensatz mit Frist), `human` und `task.create` an die Person, Befehle auf
  Datensätze, `notify` an die Person, `if`, `repeat`, `call`, `fail`, `end`. Der Prüfer verlangt Start von Hand,
  keinen Zeitplan, keine deklarierte Wirkung und Empfänger nur die Person. Der Probelauf geht bis zum ersten
  Wartepunkt; Treffer werden nicht eingefroren.
- **Haltepunkte Pflicht:** Ein heikler Schritt nach einem Wartepunkt braucht vorher eine Rückfrage `human` mit
  `approve` an die Person (Fehler `proposal_hold_point`). Was vor dem ersten Wartepunkt läuft, deckt die Freigabe.
  `task.create` ist wie `notify` nicht heikel (Nachtrag zu Nr. 88 und 91).
- **Freigeben:** mit der Pflichtgrenze **„Laufzeit bis“**, Vorgabe und Höchstwert 30 Tage ab heute
  (`process_instances.run_until`, Migration 166). Kein „Für mich speichern“ für Prozesse; persönliche Prozesse sind
  ein eigenes späteres Thema.
- **Ausführen:** Nach jedem Wartepunkt handelt die Instanz als ihre Person, mit deren Rechten zur Zeit des Stücks,
  wer sie auch weckt (Frage 34). Vor jedem Stück prüft SAFT Konto, Recht *KI-Assistent: Daten bearbeiten* und Laufzeit. Fehlt
  etwas, hält SAFT die Instanz fest (`approval_hold` mit Grund), statt sie scheitern zu lassen; die Person und die
  Verwaltung erfahren es in der Glocke. Abweichend von der Tabelle oben geht eine wartende Instanz dabei nicht auf
  `paused`, sondern bleibt an ihrem Wartepunkt.
- **Eingreifen:** Die Person verlängert („Laufzeit verlängern“) bzw. führt fort („Fortführen“), wieder höchstens 30
  Tage, nur mit gültigem Recht. `call` nur auf Prozesse für alle, die sie starten darf.
- **Überwachen:** Mitteilungen ohne KI (Frage 31); die Liste heisst **„Vom Assistenten“**, hat Spalte und Filter
  „Art“ und steht als Reiter über „Läufe“ und „Prozesse“.
- **Offen:** die Befehle aus P4 in Vorschlägen (E-Mail mit Grenze für Mitteilungen nach aussen, Vorgabe 0;
  Auswertungen, Dateien, Arbeiten, persönliche `report.*`) mit **P6a.2b**.

*Stand P6a.2b (14.12.2026, #275, ARCHITECTURE Nr. 96):*

- **Vorschlagen:** Der Agent nutzt die Befehle aus P4: `mail`, `document.generate` mit `send`, `report.run`,
  `file.attach`, `file.detach`, `export.start`, `import.start`, lesende `work.start` (auch mit Warten) und eigene,
  nicht geteilte Auswertungen (`report.*` ohne `menu.*`). Welche Auswertungen, Vorlagen, Arbeiten und Tabellen mit
  Export oder Import es gibt, liest er auf Stufe 0 mit `app_objects`. Empfänger stammen aus Feldern oder sind die
  Person selbst; geschriebene Adressen, Rollen und `reply_to` lehnt der Prüfer ab.
- **Zeigen:** Der Probelauf versendet nichts, startet keine Arbeit und behält keine Datei; er zählt die E-Mails und
  nennt die Dateien, die entstünden. Heikle Schritte haben einen Satz mit Betreff und Empfängern.
- **Freigeben:** Die Grenze „Höchstzahl Mitteilungen nach aussen“ aus der Tabelle oben ist umgesetzt: Ein Vorschlag,
  der versendet, trägt `max_mails` mit **0**; die Freigabe verlangt mindestens 1, die Person setzt die Zahl bewusst.
  Die Freigabe prüft die Rechte für Versand, Export, Import und Arbeit.
- **Ausführen:** Fehlt der Person nach einem Wartepunkt ein Recht für einen Schritt, hält SAFT die Instanz fest
  (Grund „Recht für einen Schritt“), die Meldung nennt den Schritt; nach „Fortführen“ wird das Stück wiederholt. Eine
  offene Instanz hält die Auswertungen, die sie nennt.

## 12. Bedienung

- **Begriffe** (Frage 14, entschieden 04.12.2026): Menü **Automatisierung** mit den Arten **Regeln**, **Läufe**,
  **Prozesse**; Englisch *Automation: Rules, Runs, Processes*, Französisch *Automatisation : Règles, Traitements,
  Processus*, Italienisch *Automazione: Regole, Elaborazioni, Processi*. „Lauf“ bleibt, weil Mahnlauf und
  Rechnungslauf eingeführte Fachbegriffe sind. Die Texte kommen nach Nr. 36 aus den Sprachdateien.
- **Administration › Automatisierung** je App: Liste der Definitionen (Art, aktiv, Version, letzte Instanzen), Formular mit
  Blockeditor. Regeln behalten das Formular „Wenn … und … dann …“ (RULES.md §10.1). Läufe und Prozesse zeigen die
  Blöcke als eingerückte Liste mit Bausteinen je Block; Werte über den Formeleditor (Nr. 46). *Umgesetzt 12.12.2026
  (B-261, Nr. 84):* Läufe haben das Formular „Ablauf“ über dem JSON, aus Bausteinen je Blockart, die auch die Regeln
  nutzen; der Blockeditor (P5) verwendet sie weiter und ergänzt Verschachtelung, freie Reihenfolge und die Blöcke
  von P3. *Umgesetzt 12.12.2026 (P3.1, Nr. 86):* **Automatisierung › Prozesse** als eigener Eintrag; ein Prozess wird
  bis zum Blockeditor als JSON mit Prüfergebnis, Zusammenfassung und Wirkung bearbeitet. *Umgesetzt 15.12.2026
  (P5.3a, #279, Nr. 99):* Prozesse haben das Formular „Ablauf“ mit Parametern, Auslöser und frei verschachtelten
  Schritten; was ein Baustein nicht darstellt, sperrt nur seinen Schritt („Nur im JSON“), auch in Läufen und Regeln.
- **Zusammenfassung in Sätzen** oben im Formular, ohne KI aus der Definition („Wenn eine Bestellung beantragt wird
  und der Betrag über 500 liegt, gibt der Einkauf frei …“). *Umgesetzt 15.12.2026 (P5.3b, #281, Nachtrag zu
  Nr. 99):* für alle Arten ohne Lücken; Bezeichnungen statt Bezeichner aus einer Stelle (`SummaryText`), Bedingungen
  eingeklappt als „Genaue Bedingung“, zuerst der Auslöser („Wird von Hand gestartet.“ bzw. „Startet für einen
  Datensatz in …“; nicht im Startdialog und beim Vorschlag). Der Zeitplan steht nicht im Dokument und darum nicht in
  der Zusammenfassung. Eine Übersetzung beliebiger Formeln in Sätze gibt es nicht.
- **Probelauf** für einen gewählten Datensatz bzw. die aktuelle Auswahl: bis zum ersten Wartepunkt, alles
  zurückgerollt, keine Nachricht.
- **Instanzen:** Liste je Definition und je App (Filter Zustand, Herkunft, Person), Seite je Instanz mit Position im
  Ablauf, Schrittprotokoll, offenen Aufgaben und den Knöpfen aus 7.7.
  *Umgesetzt 13.12.2026 (P3.4b, Nr. 90):* **Automatisierung › Überwachung** listet die Instanzen der Apps, in denen
  die Person verwaltet oder überwacht (Filter Zustand, Art, Herkunft, Person; Vorgabe offen und fehlgeschlagen).
  *Umgesetzt 01.01.2027 (B-287, #286, Nr. 120):* Die Position im Ablauf zeigt das Ablaufbild über dem Protokoll;
  ohne Stand steht es auch in Ansicht und Bearbeiten von Läufen und Prozessen.
- **Meine Aufgaben:** Abschnitt 10.
- **Meine Automatisierungen:** die persönlichen Definitionen der Person je App (Zeitplan, letzter Lauf, Start mit
  Parameterdialog, „Für alle bereitstellen“), mit dem Recht *Eigene Automatisierungen* (Nr. 51).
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
| Eigene Routine, die nur für mich läuft, auch nach Zeitplan | **persönliche Definition** (5.4, Nr. 51) |
| „Melde mir, wenn jemand … speichert“ | **persönliche Regel** mit „Nachricht an mich“ (RULES.md §4.1, Nr. 82) |
| „Erinnere mich eine Woche vor dem Termin“ | persönlicher **Lauf** mit Zeitplan (eine Regel wirkt nur beim Speichern) |
| Aktion für ausgewählte Datensätze per Klick, freigegeben | **Knopf einer Regel** (`manual`, Frage 40, Nr. 82) |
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
- **Nr. 54 bis 57** Grundsätze des Assistenten aus AI_AGENTS.md §9: das Modell übersetzt und freigegeben wird ein
  eingefrorenes Objekt (54), Datenstufen mit Höchststufe am Anbieter (55), der Assistent handelt als die Person (56),
  SAFT treibt die Werkzeugschleife (57).
- **Nr. 53** Ein Ergebnis, zentral abgeleitete Sichten (Prozess, Modell, Person, Protokoll); Datenstufe je Eigenschaft
  im Ausgabeschema; die Karte ist ein Verweis, aufgelöst beim Anzeigen; geschlossene Kartenarten (5.1).
- **Nr. 52** Eine Auswahlsprache: Formelbedingung im Kontext „Auswahl“, Vorfilter in der Datenbank, Nachfilter in PHP,
  Klassen, eine Textregel für Bedingungen, Sprunglink als vorübergehender Filter (6.3).
- **Nr. 51** Ein Assistent, zwei Modi (Daten, Gestalten); persönliche Definitionen laufen als ihre Eigentümerin, für
  alle nur über einen Antrag; Modell je Werkzeug und Modus; Entwurf in Schritten (5.4, 11; ergänzt Nr. 47 und 49).

## 15. Etappen

Jede Etappe ist in einer Sitzung abschliessbar; der Detailplan entsteht in deren Sitzung. Die Tabelle steht in der
**Reihenfolge der Umsetzung** (Frage 38, entschieden 04.12.2026). **Entschieden 05.12.2026:** Beginn in v0.15.0,
nicht danach: v0.15.0 enthält nach dem App-Administrator A1 bis A3 (APP_ADMIN.md) die Etappen P1a.1, P1a.2 und A1;
P1b und P6a.1 folgen in v0.16.0. P1 ist für sich nützlich
(Mahnlauf ohne Plugin) und legt Katalog, Definition, Instanz und Kopf so an, dass die späteren Etappen sie nur
erweitern. A1 ist die Etappe aus AI_AGENTS.md §8.

**Stand P1a.1** (06.12.2026, EdElling/SAFT-XT-planung#175, in zwei Teilen): *Teil 1 Auswahl* umgesetzt – Kontext
„Auswahl“ mit Prüfer, Klassen, Vor- und Nachfilter, Konformitätsfällen `select` und Sprunglink `?where=` in die
Datenansicht (Abweichungen im Nachtrag zu Nr. 52). *Teil 2 Befehle* umgesetzt – Vertrag `App\Commands\Command`,
Register `config/commands.php`, `CommandExecutor`, eigener Schema-Prüfer, lesende Befehle `record.search/get/count/
statistics`, Ausgabeschema mit `x-data-level` an jeder Eigenschaft (`CommandOutputSchemaTest`), Karten Trefferliste und
Datensatz als Wertobjekt, `Saft::command()` (API 1.15); Abweichungen in den Nachträgen zu Nr. 47 und 53. P1a.1 ist
damit abgeschlossen.

**Stand P1a.2** (06.12.2026, EdElling/SAFT-XT-planung#176, in drei Teilen): *Teil 1 Engine* – schreibende Befehle
`record.create/update/delete/restore` und `notify`, `saft-process/1` Art `run`, `ProcessValidator`, Systemtabellen
(Migrationen 118–122), `ProcessRunner` mit Journal, Grenzen und optimistischer Sperre, Arbeit `ProcessWork`, Akteur
„deklarierte Wirkung“, `Saft::command(…, trial:)` (API 1.16). *Teil 2 Oberfläche* – Resource „Läufe“ mit
Prüfergebnis, Zusammenfassung in Sätzen und Freigeben, Startdialog mit „Was dieser Lauf tut“, Instanzseite mit
Vorschau und Abwahl, eingefrorene Treffer in der Datenansicht (`?process=`), Karten Vorschau und Instanz, Menü
„Automatisierung › Läufe“ (Migration 123), Rechte im Rollenformular, eine offene Instanz je Lauf (§8.4). *Teil 3* –
Musikschule 1.10 mit Mahnstufe, Gemahnt am und Mahngebühr, **Mahnlauf** über den Demo-Seeder (seit P5.1 mit Musikschule 1.13 im App-Paket),
Handbücher, Nachträge zu Nr. 39, 47–49, 52, 53 (Abweichungen 1–11) und FORMULA_SPEC §17 „Kontext Prozess“. Neu
zurückgestellt: B-222 Bedingungen im Klartext (#177), B-223 wartende Vorschau verfällt (#178), B-224 Kennzahlen über
Nachfilter als Arbeit (#179). P1a.2 ist damit abgeschlossen; weiter mit A1.

**Stand A1a** (06.12.2026, EdElling/SAFT-XT-planung#189): Erster Teil von A1 umgesetzt (AI_AGENTS.md §8):
`AgentClient` mit neutralem Nachrichtenmodell, Schleife als Arbeit `AssistantTurnWork`, Sitzung als Model, Werkzeuge
`schema`, `pages`, `validate`, `ask_user`, Chat als Reiter **Assistent · Daten** hinter **?**, Recht
`assistant.data` je App (Nachträge zu Nr. 51, 53, 56, 57). Befehle aus dem Katalog nutzt der Assistent noch nicht;
`record.count`/`record.statistics` über den Projektor mit der Schwelle aus Nr. 61, Karten und Sprunglinks kommen mit
A1b. Zuvor B-226 (EdElling/SAFT-XT-planung#190): Verneinung von `exists()` und `isblank()` auf Dateifeldern in der
Auswahlsprache, im Gespräch mit dem Assistenten als Lücke aufgefallen.

**Stand A1b** (06.12.2026, EdElling/SAFT-XT-planung#191): A1 abgeschlossen. Der Assistent zählt und ermittelt
Kennzahlen über `record.count`/`record.statistics` als Werkzeuge; die Modell-Sicht leitet der Projektor `ModelView`
ab (Nr. 53, 55), mit der Schwelle für personenbezogene Tabellen, die nun je Tabelle gekennzeichnet sind und auch über
die Bedingung greifen (`reads`, Nr. 62). Karten über Kennungen mit Sprunglink `?where=`, Token-Budget je Sitzung,
Werkzeugaufrufe im Audit, Modell je Assistent statt je Werkzeug (B-128, #34, Nachtrag zu Nr. 57), Referenzanfragen
(Frage 32) als Tests mit der Attrappe `FakeAgentClient`. Die Seitenleiste aus B-211 bleibt bei den
Formularassistenten in v0.16.0 (#161). Weiter mit P1b.

**Stand P1b.1** (07.12.2026, EdElling/SAFT-XT-planung#193, in vier Teilen): P1b ist geteilt in P1b.1 (Rücknahme,
persönliche Läufe, Zeitplan) und P1b.2 (#194: `create_each`, `@name`, `record.update_where`, `document.generate`,
Prüfstein Rechnungslauf Musikschule). *Teil 1* – Rücknahme über die gemeinsame Arbeit `UndoWork` (Migration 129),
Protokoll im Klartext. *Teil 2* – persönliche Läufe: Recht *Eigene Automatisierungen* (`processes.own`, Migration 130),
`PersonalProcesses`, Prüfer im Modus `personal`, Runner und Rücknahme mit den Rechten und Zeilenrechten der
Eigentümerin; die Verwaltung sieht, bricht ab, schaltet ab und kopiert (Entscheid 5). *Teil 3* – Zeitplan (§8.5).
*Teil 4* – Handbücher, Nachträge zu Nr. 49–51, Browser-Tests. Abweichungen in den Nachträgen; „für mich speichern“ aus
dem Chat folgt mit P6a.1. Weiter mit P1b.2.

**Stand P1b.2** (07.12.2026, EdElling/SAFT-XT-planung#194, in vier Teilen): *Teil 1* – Mengen: `record.update_where`,
`record.create_each` mit `then`, `as` am `foreach`, Grenze `PROCESS_SET_MAX`. *Teil 2* – Belege: `document.generate`
mit Ablage und Sammeldatei (PDF oder ZIP, Migration 131, Download auf der Instanzseite, Aufräumen mit den Arbeiten),
Freigabe mit Leserecht auf allen Tabellen, die die Vorlage erreicht. *Teil 3* – Rechnungslauf der Musikschule
(App 1.12) mit Parameter „Datensatz“ (`record`) und dem Vergleich einer Verknüpfung mit einem festen Schlüssel in der
Auswahl (Nr. 63); Rücknahme in der Reihenfolge der Schritte und ohne berechnete Felder. *Teil 4* – Handbücher,
Nachträge zu Nr. 47–50, Nr. 63, Plugin-API 1.18 (`record.update_where`, `document.generate` über `Saft::command()`),
Browser-Tests. Abweichungen in §8.3 und den Nachträgen. P1b ist damit abgeschlossen; weiter mit P6a.1.

**Stand B-223** (07.12.2026, EdElling/SAFT-XT-planung#178): Wartende und angehaltene Instanzen verfallen (§8.4, §8.5):
`process_instances.expires_at` (Migrationen 132–134), `limits.expire_hours`, Vorgabe 24 Stunden in den
App-Einstellungen mit Schalter für die Verwaltung, `ProcessExpiry`, System-Aufgabe „Abgelaufene Läufe abbrechen“,
Abbruch ohne Cron beim nächsten Start und auf der Instanzseite, Anzeige „Verfallen“ und „verfällt am“; Nachträge zu
Nr. 48 und 49. Davor in Block 1 noch #174 (B-221) und #167 (B-217).

**Stand P6a.1a** (08.12.2026, EdElling/SAFT-XT-planung#196, in vier Teilen): P6a.1 ist geteilt in P6a.1a (Lauf
vorschlagen) und P6a.1b (#197: Auswahlkarte mit Rückfluss, „für mich speichern“, Antrag). *Teile 1 und 2* – Engine und
Werkzeuge: Vorschlag als Instanz ohne Definition (Nr. 65, Migration 135), Zustände `proposed`, `rejected`,
`replaced`, Herkunft `assistant`, Probelauf `ProcessTrial`, Freigabe mit Grenzen und heiklen Schritten, Stufe B,
Werkzeuge `draft_select`, `draft_step`, `draft_check`, `propose_process`, `process_status`, `process_pause`, Plugin-API
1.19. *Teil 3* – Oberfläche: Freigabe auf der Instanzseite, „Anhalten“ für jede laufende Instanz, Karte im Chat, Reiter
„Läufe | Läufe des Assistenten“; aus einer Live-Probe die Grenze von 12 Modellaufrufen mit erzwungener Antwort im
letzten (Nachtrag zu Nr. 57). *Teil 4* – Handbücher, Nr. 65 und Nachträge zu Nr. 50, 51, 53, 54, 57, Browser-Tests
LAU-15 bis LAU-20. Abweichungen in §11 und den Nachträgen; neu zurückgestellt B-228 „Als Lauf speichern“ (#199).
Weiter mit P6a.1b.

**Stand P6a.1b** (08.12.2026, EdElling/SAFT-XT-planung#197, in vier Teilen): *Teile 1–3* – Auswahlkarte
(`choose_record`, Verweis `rN`, Parameter „Datensatz“ im Vorschlag, erneute Prüfung bei der Freigabe), „für mich
speichern“ auf der Seite des Laufs (`PersonalProcesses::fromInstance()`, Grenze, Vorschau, Herkunft) und Antrag für
alle (`ProcessRequests`, Migration 136, Glocke, Abschnitt „Herkunft und Antrag“, Filter „Offene Anträge“); nebenbei
behoben eine endlose Rekursion im Zeilenrecht mit Textvergleich. *Teil 4* – Handbücher, Nr. 66 und Nachträge zu Nr. 51,
53, 65, Browser-Tests LAU-21 ff. B-228 ist in #197 aufgegangen, #199 bleibt als „Parameter beim Speichern
vorschlagen“ (später). Plugin-API bleibt 1.19. P6a.1 ist damit abgeschlossen; in Block 2 von v0.16.0 folgt noch #161.

**Stand B-211** (08.12.2026, EdElling/SAFT-XT-planung#161, in drei Teilen): Die Seitenleiste aus A1 ist für die
Formular-Assistenten umgesetzt, als Andockfenster neben dem Editor statt hinter **?** (ARCHITECTURE Nr. 67): Verlauf,
Rückfrage bestätigen mit „Ja, so machen“ oder leerem Feld, Rückgängig, Übernehmen bei „Tabelle anpassen“, Gespräch als
Sitzung im Modus `design`, die das Neuladen übersteht. Im Assistenten · Daten heisst der Sendeknopf bei offener
Rückfrage „Antworten“. Plugin-API bleibt 1.19. Block 2 von v0.16.0 ist damit abgeschlossen.

**Stand P6b.1a** (10.12.2026, EdElling/SAFT-XT-planung#208, in vier Teilen): Erster Teil von P6b.1 umgesetzt (APPS.md
§7.1, ARCHITECTURE Nr. 70). *Teil 1* Fachkonzept je App in Fassungen (`app_concepts`, Migration 138; md, txt, docx,
höchstens 60 000 Zeichen) und App-Recht `assistant.design` (Migration 139). *Teil 2* Laufzeit des Schritts Datenmodell:
Profil `AppModelProfile`, Werkzeuge `model_app`, `model_table`, `model_field`, `model_check`, `propose_model`
(Datenstufe 0), eingefrorener Vorschlag `AppModelProposal`, Arbeit `app_model_apply`; beim Ergänzen nur Hinzufügen,
als lokale Anpassung. *Teil 3* Seite „App gestalten“ ersetzt „Mit KI entwerfen“ (Migration 140). Danach: Der
Assistent verweist bei Auswertungen, Rollen und Menüs auf den späteren Schritt; das Fachkonzept geht auch an den
Assistenten der Auswertungen. *Teil 4* Handbücher, Nr. 70 und Nachträge zu Nr. 51, 53, 54, 57, Browser-Tests FAP-19
ff. und FAP-30 ff. Plugin-API bleibt 1.19. **Als Nächstes P6b.1b** (EdElling/SAFT-XT-planung#209): Schritte
Auswertungen, Rollen, Menüs und Dokumentvorlagen.

**Stand P6b.1b** (10.12.2026, EdElling/SAFT-XT-planung#209, in fünf Teilen): P6b.1 abgeschlossen (APPS.md §7.1.3,
ARCHITECTURE Nr. 71). Rahmen: Schritt `DesignStep` mit einem Vorschlagstyp `AppPartProposal` (Einträge in die
Definition der App, Änderungsplan als Prüfer, je Schritt nur zugelassene Planschritte), Profil und Werkzeuge je
Schritt, Anwenden als Arbeit `app_model_apply` mit `step`. *Teil 1* Auswertungen mit dem Auswertungs-Assistenten als
Werkzeug `report_draft`; `app_drafts` entfernt (Migration 141). *Teil 2* Menüs: neue Gruppen, verschieben,
umsortieren, umbenennen; der Änderungsplan vergleicht ausgeblendete Menüs der Rollen über Schlüssel. *Teil 3* Rollen:
nur neu, ohne Mitglieder, mit Fachrechten aus einer Positivliste und Zeilenrechten, jedes Recht vergebbar; dazu der
zuletzt angewendete Vorschlag je Schritt zur Ansicht. *Teil 4* Dokumentvorlagen als inaktive Hülle. *Teil 5*
Handbücher, Nr. 71, Browser-Test FAP-37, manuelle Fälle FAP-33 bis FAP-36. Plugin-API bleibt 1.19. Offen daraus:
B-239 (#213), B-241 (#215), B-245 (#219). Der Schritt „Aktionen“ folgt mit **P6b.2**; die nächste Etappe nach der
Reihenfolge oben ist P2.

**P2 in vier Etappen** (entschieden 11.12.2026, EdElling/SAFT-XT-planung#222): **P2.1** Regeln vorher (`reject`,
`set`, Funktionen des Regelkontexts, `rule_runs`, Liste „Automatisierung › Regeln“), **P2.2** Regeln nachher (Befehle
in der Transaktion, Lesen über Verknüpfungen mit deklarierter Wirkung, Ketten und Kreise, Regelgraph, Frage 27,
Probelauf, „durch Regel …“ im Protokoll), **P2.3** Formular „Wenn … und … dann“, Vorlage „Feld wechselt auf Wert“,
letzte Ausführungen, Protokoll ausführlich und Kürzen, Import-Schalter, Pflichtfelder, die eine Regel beim Anlegen
setzt, im Formular nicht vorab verlangen und die Pflicht im Schreibweg nach den Regeln prüfen (Nutzerentscheid
11.12.2026; bis dahin warnt der Prüfer), danach #236 B-258 Assistent auf der Seite einer Regel, **P2.4** Auslöser `manual` (Frage 40) und
persönliche Benachrichtigung.

**Stand P2.1** (11.12.2026, EdElling/SAFT-XT-planung#235, ARCHITECTURE Nr. 78): `kind: rule` mit `RuleValidator`,
`RuleEngine` im Writer nach den Nummern und vor `RecordSaving` und den Formeln (beim Löschen nach der Löschsperre),
berechnete Felder vorab gerechnet, Funktionen `changed()`, `old()`, `isblank()`, `user()`, `has_role()` als feste
Werte (`RuleScope`), Reihenfolge `sort_order`, Ablehnung mit dem Namen der Regel, Freigabe bei der Ausführung geprüft,
`rule_runs` für Ablehnungen und Fehler (Migrationen 143–145), `WriteOptions::withoutRules()`, Liste „Automatisierung ›
Regeln“ mit Editor, Prüfergebnis, Zusammenfassung und Freigabe. Plugin-API unverändert. **Als Nächstes P2.2**, dann
P2.3, P2.4 und #180 B-225 (Frage 17), alle in Block 2 von v0.18.0.

**Stand P2.2** (11.12.2026, EdElling/SAFT-XT-planung#237, ARCHITECTURE Nr. 79): Phase nachher mit `record.create`
(`unless_linked`), `record.update` auf Haupt-Datensatz und Kinder und `notify` über den Ausführer mit
`CommandContext::forRule()`; Ketten mit Höchsttiefe 5 und Kreiserkennung (`RuleChain`), `chain_id` und `depth` in
`rule_runs`, Regelgraph als Warnung, Probelauf im Editor (`RuleTrial`, Spur in Worten), „(durch Regel …)“ im Verlauf,
Rücknahme der Folgen mit Lauf und Sammeländerung (Frage 27), `verknüpfung.feld` in Läufen für alle (Frage 28). Keine
Migration, Plugin-API unverändert. **Als Nächstes P2.3**, dann #236 B-258, P2.4 und #180 B-225.

**Stand P2.3** (11.12.2026, EdElling/SAFT-XT-planung#239, ARCHITECTURE Nr. 80): Formular „Wenn … und … dann“ als
Ansicht des JSON (`RuleDocumentForm`, `SyncsRuleDocument`; nicht Abbildbares sperrt das Formular), Vorlage „Feld
wechselt auf Wert“, Formelkontext `Rule`; „Letzte Ausführungen“ (`RuleRunsRelationManager`) ohne Werte, „Protokoll
ausführlich“ (`log_verbose`, Migration 146) mit `executed` und `skipped`, System-Aufgabe `rule_runs_prune` (Migration
147); Import-Schalter „Regeln nicht ausführen“ für *Prozesse: verwalten*; Pflichtfelder, die eine Regel beim Anlegen
setzt, im Formular nicht vorab verlangt und nach den Regeln geprüft (`rules.required`). Plugin-API unverändert.
**Als Nächstes #236 B-258**, dann P2.4 und #180 B-225; dazwischen #240 B-260 (Vorlagen-HTML lesbar).

**Stand #236 B-258** (11.12.2026, EdElling/SAFT-XT-planung#236, ARCHITECTURE Nr. 81): Assistent auf „Regel
erstellen“ und „Regel bearbeiten“ wie bei den Läufen (Nr. 69): Modus Gestalten, Datenstufe 0, Profil `RuleFormProfile`
mit `rule_trigger`, `rule_step`, `rule_check`; eine Regel je Seite, Übernehmen ins JSON mit abgeleiteter Wirkung, das
Formular „Wenn … dann“ folgt; Erklären auf Wunsch; Recht `processes.assistant` als *KI-Assistent: Automatisierung* für
Läufe und Regeln. „Wenn … dann“ und JSON eingeklappt. Prüfer lehnt unbekannte Angaben an `reject` und `set` ab
(Nachtrag zu Nr. 78). Keine Migration, Plugin-API unverändert. Ein vorgezogenes Stück von P6b.2; P6b.2 bleibt für
Anträge, den Schritt „Aktionen“ in „App gestalten“ und Prozesse. **Als Nächstes P2.4**, dann #180 B-225 und der
Feature-Lauf für Block 2.

**Stand P2.4** (12.12.2026, EdElling/SAFT-XT-planung#242, ARCHITECTURE Nr. 82): Auslöser `manual` als Regel ohne
Speichern (Frage 40): Knopf als Zeilen- und Sammelaktion (`RuleButton`, `RuleButtonActions`), eine Transaktion je Klick,
Kennung `rule:<uuid>`, höchstens `APP_DATA_BULK_MAX`, Recht je Regel `processes.run.<key>`, Probelauf im Modus „Knopf“.
Persönliche Regel (Nr. 51) mit `owner_id` und genau einer Aktion „Nachricht an mich“ (`notify` an `owner`): Prüfer im
Modus `personal`, `PersonalRules` (gilt sofort, höchstens 20 je Person und App), `PersonalRuleNotifier` nach dem
Commit als Eigentümerin (nur sichtbare Datensätze, eigene Änderungen nicht, 5 einzelne Meldungen, dann eine
Sammelmeldung), ruht ohne Recht, geht mit dem Konto (seit B-308, Nr. 116: erst mit dem endgültigen Löschen). `notify` heisst in Regeln „Nachricht an …“. Keine Migration,
Plugin-API unverändert. Folge-Issues: Rücknahme je Klick, Vorschlag im Modus Daten und Probelauf persönlicher Regeln,
Nachricht an bestimmte Personen (#243 B-262). **Als Nächstes #180 B-225**, dann #241 B-261 und der Feature-Lauf für
Block 2.

**Stand #180 B-225** (12.12.2026, EdElling/SAFT-XT-planung#180, ARCHITECTURE Nr. 83): Frage 17 ist vollständig
umgesetzt. Entzogene Rechte und Rollen, gelöschte Rollen und Rechte, deaktivierte oder gelöschte Konten, deaktivierte
Apps und Änderungen am Datenmodell melden die Betroffenen an `ApprovalWatch`; nach der Antwort prüft SAFT die Läufe
und Regeln für alle einmal je Definition. Eine ungültige Freigabe macht die Definition inaktiv (Grund in
`approval_problem`), hält offene Instanzen fest (`approval_hold`, Migration 148; auch eine wartende Vorschau), schreibt
ins Protokoll (`processes.approval_invalid`, bei Regeln `rule_runs`) und meldet es der Verwaltung mit Link. Der
`ProcessRunner` prüft vor jedem Stück. Dieselbe Version neu freigegeben: von Hand fortsetzen; andere Version: alte
Instanzen abgebrochen. Persönliche Definitionen unverändert. Keine neuen Rechte, Plugin-API unverändert. **Als
Nächstes #241 B-261**, dann der Feature-Lauf für Block 2.

**Stand #241 B-261** (12.12.2026, EdElling/SAFT-XT-planung#241, ARCHITECTURE Nr. 84): Läufe haben über dem JSON das
Formular „Ablauf“ (Parameter, Auswahl mit Filter und Sortierung, Vorschau, je Treffer ändern, anlegen, löschen,
benachrichtigen und `if` mit einer Ebene), für alle und persönlich. Es ist eine Ansicht des Dokuments: Jede Eingabe
schreibt das JSON mit abgeleiteter Wirkung neu, das JSON und der Assistent füllen das Formular; `schedule` und `limits`
bleiben erhalten. Nicht Abbildbares (`record.create_each`, `record.update_where`, `document.generate`,
`record.restore`, `if` in `if`, unbekannte Schlüssel) sperrt das ganze Formular. Gebaut aus Bausteinen je Blockart in
zwei Schichten (`App\Processes\Forms`, `App\Filament\Support\ProcessBlocks`), die Regeln sind darauf umgestellt; die
Abbildung trägt schon jede Tiefe. Format, Prüfer, Versionen, Freigabe, Zusammenfassung unverändert, keine Migration.
**P5 baut darauf:** Blockeditor mit denselben Bausteinen, dazu Verschachtelung, freie Reihenfolge, die Blöcke von P3 und
eine Sperre je Schritt. Block 2 von v0.18.0 ist damit fertig; **als Nächstes Block 3, P3** (Wartepunkte und Menschen).

**P3 in vier Etappen** (Schnitt vom 12.12.2026, EdElling/SAFT-XT-planung#222), nach den drei Arten, eine Instanz zu
wecken (§7.3): **P3.1** Art `process` und Warten auf Zeit · **P3.2** Ereignisse: Start aus einer Regel
(`process.start`, `trigger.on: record`), `wait when` mit `timeout`, Tabelle `process_waits`, Fragen 18 und 29 ·
**P3.3** Menschen: Block `human`, `human_tasks`, „Meine Aufgaben“ mit Widget, Frage 26 · **P3.4** `repeat`, `call`,
`select`/`foreach` in Prozessen, Zeitplan, Kontrolle nach §7.7 vollständig mit *Prozesse: überwachen*, Nutzungen der
Versionen (§7.5), Rest von Frage 44.

**Stand P3.1** (12.12.2026, EdElling/SAFT-XT-planung#250, ARCHITECTURE Nr. 86): Prozesse sind die dritte Art mit
eigenem Eintrag **Automatisierung › Prozesse** (Liste mit „Offene Instanzen“, JSON mit Prüfergebnis, Zusammenfassung
und Wirkung, Freigabe, Start von Hand mit Parametern, Recht je Definition „Prozess starten: …“). Blöcke `command`,
`if`, `wait` (`until`, `for`), `fail`, `end` in beliebiger Tiefe; ein Stück je Transaktion von Wartepunkt zu
Wartepunkt (`ProcessFlow`, Position als Pfad); `wake_at` an der Instanz (Migration 150), System-Aufgabe „Prozesse
fortsetzen“ alle 5 Minuten (Migration 152), ohne Cron beim Öffnen der Seiten. Nach dem Wartepunkt handelt der Prozess
ohne Person (Frage 34); mehrere Instanzen nebeneinander, kein Verfall, Mitteilung an die startende Person und die
Verwaltung, wenn ein Stück unbeobachtet stehen bleibt (Frage 44). Instanzseite mit „Wartet bis …“ und „Jetzt
fortsetzen“ für die Verwaltung. Festgehaltene Instanzen (Nr. 83) werden nicht geweckt und laufen nach der neuen
Freigabe derselben Version von selbst weiter. Beispiel „Rechnung nachfassen“ in der Musikschule. Abweichungen vom
Plan: Die Befehle führt weiter der `ProcessRunner` aus (`runBlock()`), keine eigene Klasse; die Rücknahme ist für
Prozesse bis P3.4 gesperrt. Kein Formular „Ablauf“, kein neues Recht, Plugin-API unverändert. **Als Nächstes P3.2.**

**Stand P3.2** (12.12.2026, EdElling/SAFT-XT-planung#251, ARCHITECTURE Nr. 87): Ein Prozess läuft für einen Datensatz
(`trigger.on: record`, `@record`) und startet beim Speichern (`events`, `fields`, `when`) oder aus einer Regel
(`process.start` in der Phase nachher, auch am Knopf), jeweils nach dem Commit über `afterCommit`; das erste Stück
läuft sofort mit der Wirkung des Prozesses, die Person braucht kein Startrecht. Höchstens eine offene Instanz je
Prozess und Datensatz, Tiefe wie bei Regelketten (5). `wait when` mit `timeout` und `on_timeout`, Bedingung nur über
Felder des einen Datensatzes; Abonnements in `process_waits` (Migration 153), vom Schreibweg markiert und nach dem
Commit geprüft, auch über neu berechnete Felder; Datensatz weg → Instanz abgebrochen. Angebundene Tabellen abgelehnt
(Frage 18); Sperre, Wiederherstellen und Update nach Frage 29. Oberfläche: Zusammenfassung mit Auslöser und Frist,
Instanzseite „Wartet auf …, längstens bis …“, Baustein „Prozess starten“ im Formular der Regeln; der Knopf einer
Regel nennt den Grund, wenn er für keinen Datensatz lief. Beispiel „Zahlung überwachen“ mit Regel samt Knopf in der
Musikschule. Abweichungen vom Plan: Über der Höchsttiefe scheitert der auslösende Schreibvorgang (statt Eintrag im
Regelprotokoll mit Mitteilung); die Aufgabe räumt Abonnements beendeter Instanzen weg. Kein neues Recht, Plugin-API
unverändert. **Als Nächstes P3.3.**

**Stand P3.3** (13.12.2026, EdElling/SAFT-XT-planung#253, ARCHITECTURE Nr. 88): Ein Prozess wartet mit dem Block
`human` auf einen Menschen: Freigeben mit Kommentar oder Eingeben nach einer Feldbeschreibung wie `params`, Ergebnis
als Variable (`as`). Zuweisung an die startende Person, eine Rolle der App oder eine Person per Formel; die Aufgabe
steht in **Meine Aufgaben** (Systemmenü, Liste über alle Apps, Seite je Aufgabe), im Widget „Meine Aufgaben“ und in
der Glocke. Frist mit `timeout`/`on_timeout`, ohne `on_timeout` eine Erinnerung. Nach dem Erledigen läuft das nächste
Stück sofort mit der Wirkung des Prozesses, `causer` ist, wer erledigt hat (Frage 34). Frage 26 entschieden: `human`
und `wait` nicht in `foreach`, Befehl `task.create` für To-dos ohne Warten in Regeln, Läufen und Prozessen.
Migrationen 155 bis 158, Recht `widgets.my_tasks`, Beispiel „Zahlungsaufschub“ in der Musikschule. Abweichungen vom
Plan: Die Zuweisung an eine Person heisst `to.user` (Formel, auch ein Feld „Benutzer“) statt `field`/`users`; eine
Aufgabe trägt einen Datensatz nur in einem Prozess für einen Datensatz; fremde Aufgaben antworten mit 404;
Erinnerungen gehen an Personen mit *Prozesse: verwalten*, nicht pauschal an den Super-Admin; die Glocke hat allgemeine
Titel. Mitgezogen: `notify` an `starter` erreicht nach einem
Wartepunkt die startende Person (vorher niemanden). Plugin-API unverändert. Die Meldung „ist fertig“ an
Wartepunkten ist mit B-270 behoben (#254, 15.12.2026: Die Mitteilung zum Ende eines Stücks richtet sich nach dem
Zustand der Instanz – nichts an einem Wartepunkt, „wartet auf die Bestätigung der Vorschau“ bei einem Lauf, sonst
fertig, fehlgeschlagen oder angehalten mit dem Namen; Nachtrag zu ARCHITECTURE Nr. 86). **Als Nächstes P3.4.**

**P3.4 in zwei Etappen** (Schnitt vom 13.12.2026): **P3.4a** Kontrollfluss und Start (`repeat`, `call`,
`select`/`foreach` in Prozessen, Zeitplan) · **P3.4b** Kontrolle (*Prozesse: überwachen*, Schritt wiederholen,
Rücknahme für Prozesse samt Unterprozessen, Nutzungen der Versionen nach §7.5, Rest von Frage 44).

**Stand P3.4a** (13.12.2026, EdElling/SAFT-XT-planung#256, ARCHITECTURE Nr. 89): Prozesse wiederholen Schritte mit
`repeat` (Bedingung nach jedem Durchgang, höchstens `max`, `on_max`, auch über Wartepunkte), rufen mit `call`
Unterprozesse auf (mit oder ohne Warten, Ergebnis als Zustand, Fehler mit `on_error: continue` abfangbar, Abbrechen
des Aufrufers bricht den abgewarteten Unterprozess ab, kein zweiter Start für denselben Datensatz) und arbeiten mit
`select`/`foreach` Mengen ab (eine Transaktion je Treffer, in `do` nur `command`, `if` und `call` ohne Warten). Der
Zeitplan startet Prozesse ohne Datensatz. Instanzseite mit „Wartet auf Unterprozess“, „Aufgerufen von“ und den
aufgerufenen Instanzen; Migration 159 (`caller_id`); Beispiel „Offene Rechnungen überwachen“ in der Musikschule.
Abweichungen vom Plan: Jeder Durchgang einer Wiederholung protokolliert seine Blöcke eigens, darum keine `select` und
`foreach` in einer Wiederholung; nach jedem Befehl liest der Prozess Datensätze von Parametern und Variablen neu, damit
`until` die eigenen Änderungen sieht. Leitplanken aus WORKFLOWS.md §9: Unterprozesse für einen Datensatz tragen ihn
mit (4); das Ziel von `call` und `process.start` sucht eine Stelle über seinen Schlüssel
(`ProcessDefinition::startTarget()`, 11). Kein neues Recht, Plugin-API unverändert. **Als Nächstes P3.4b.**

**Stand P3.4b** (13.12.2026, EdElling/SAFT-XT-planung#264, ARCHITECTURE Nr. 90): Recht *Prozesse: überwachen* mit der
Liste „Automatisierung › Überwachung“; „Schritt wiederholen“ an fehlgeschlagenen Prozessen mit dem Versuch im
Protokoll; Rücknahme eines Prozesses samt Unterprozessen an der obersten Instanz; ein Feld oder eine Tabelle, die eine
Version mit offenen Instanzen nutzt, ist nicht löschbar (§7.5); die Mitteilung über ein unbeobachtet stehen
gebliebenes Stück geht auch an die Überwachung (Frage 44). Migrationen 160 (Recht), 161 (`process_steps.attempt`), 162
(Menü). Abweichungen vom Plan: Der Schutz der Versionen greift beim Löschen und stellt die Nutzung über den Prüfer
fest („gültig, wäre das Feld aktiv“), weil nur Deaktiviertes gelöscht wird; beim Entfernen einer ganzen App ist er
nicht nötig, weil Definitionen nur Tabellen der eigenen App nennen und mit ihr gehen. Leitplanken aus WORKFLOWS.md §9:
Rechte an einer Stelle in `ProcessPermissions` (7), die Liste gliedert über Filter statt Reiter je Art (8), Herkünfte
als Liste am Modell (1), Ausnahmen für flüchtige Instanzen an `isAdHoc()` (10), die Rücknahme liest die App je Instanz
(11). Plugin-API unverändert. **P3 ist abgeschlossen; als Nächstes Block 4 (P4).**

**Schnitt P4** (13.12.2026, Kommentar in EdElling/SAFT-XT-planung#222): P4.1 Versand und Haltepunkte, P4.2 Dateien und
Auswertungen lesen (`file.attach`/`detach`, `report.run`), P4.3 Arbeiten starten (`DescribesParameters`, `work.start`,
`export.start`, `import.start`, Frage 25), P4.4 Strukturbefehle (Auswertungen, Menüs, Vorlagen, geplante Aufgaben,
Frage 13). `notify` ist nicht heikel.

**Stand P4.1** (13.12.2026, EdElling/SAFT-XT-planung#268, ARCHITECTURE Nr. 91): Befehl `mail` an Personen und
Adressen mit Platzhaltern, je Sprache, nach dem Commit; `document.generate` mit `send` über `DocumentMailer`; App-Recht
*E-Mails: versenden* (Migration 163); Grenze `max_mails`; heikle Befehle in `CommandRisk`; Haltepunkte als Warnungen;
Fehlschlag nach dem Commit mit Code an der Protokollzeile und einer Meldung je Instanz, ohne erneuten Versand;
Rücknahme zählt versandte E-Mails. Baustein „E-Mail an …“ mit „Adresse aus Feld“ und Hilfe in „Ablauf“ und „Wenn …
und … dann“; „Wenn … und … dann“ in eingeklappten Teilen wie „Ablauf“; im Rollen-Dialog allgemeine Rechte und Rechte
der App getrennt. Abweichungen vom Plan: keine Warnung ohne Mailserver (gemeldet wird der Fehlschlag), bei Regeln keine
Zeile in `rule_runs`, kein eigener Fehlercode für persönliche Regeln (sie kennen nur `notify`). Leitplanken aus
WORKFLOWS.md §9: Recht an einer Stelle (7), App-Grenze für `document.send` (11), Texte je Sprache (9); aus
CONFIG_PERSPECTIVE.md §8: kein zweiter Versandweg (1), Meldung ohne Person an Verwaltung und Überwachung (7). Plugin-API
1.20. **Als Nächstes P4.2.**

**Stand P4.2** (14.12.2026, EdElling/SAFT-XT-planung#269, ARCHITECTURE Nr. 92): Befehle `report.run` (Datei wie der
Export der Ergebnisseite im Ordner der Instanz, Variable `@name` mit `count` und `file`, Datenstufe je Spalte
`x-column-levels`, Karte „Auswertung“; mit deklarierter Wirkung nur geteilte Auswertungen der App ohne Zeilenrechte),
`file.attach` (aus einer Auswertung oder kopiert aus einem Datensatz, `replace`) und `file.detach` (Belege bleiben);
`mail` mit Anhängen (`attach`, zusammen höchstens 10 MB); gelöste Dateien geparkt (Migration 164), die Rücknahme
bringt sie zurück; nicht in Regeln. Im Formular „Ablauf“ der Teil „Zuerst“, der Schalter für die Auswahl und die
Bausteine „Auswertung ausführen“, „Datei anhängen“, „Datei entfernen“ sowie „Anhänge“; die Instanzseite bietet die
Datei der Auswertung zum Herunterladen an. Abweichungen vom Plan: Ein Lauf darf ohne Auswahl sein (nur „Zuerst“), damit
eine Auswertung allein per E-Mail gehen kann; die Grenze „Befehle“ gibt es nicht, `report.run` zählt gegen keine;
Anhänge nur aus der laufenden Instanz; behoben nebenbei: Die Rücknahme
schrieb Werte von Dateifeldern doppelt kodiert zurück (auch aus dem Verlauf). Leitplanken aus WORKFLOWS.md §9: Formeln
statt zweiter Bedingungssprache (6), keine neuen Rechte (7), Ziel und Quelle in der eigenen App (11); aus
CONFIG_PERSPECTIVE.md §8: kein eigener Versand (1), stabiler Schlüssel der Auswertung (4), ohne Person lauffähig (7);
aus MASKS.md §11: dieselbe Auswertung und derselbe Export (9). Plugin-API 1.21.

**Stand P4.3** (14.12.2026, EdElling/SAFT-XT-planung#270, ARCHITECTURE Nr. 93): Befehle `export.start`,
`import.start` und `work.start` über die vorhandenen Arten (`ExportWork`, `RecordImportWork`, „Datenstand ziehen“);
`DescribesParameters` mit `x-effect` und `authorizeStart()` (Plugin-API 1.22); Warten auf eine Arbeit mit
`process_waits.work_item_id` (Migration 165) und dem Ereignis `WorkFinished`; Variable `@name` mit `done`, `status`,
`count`, `file`; abgewarteter Export im Ordner der Instanz, als Anhang und mit `file.attach` weiter; Import mit
Kennung, Prüfregeln und Grenze „Datensätze“, Rücknahme in den Papierkorb; Freigabe mit den Rechten wie von Hand bzw.
`authorizeStart()` mit den festen Parametern; nicht in Regeln. Bausteine „Daten exportieren“, „Daten importieren“ und
„Arbeit starten“ in „Zuerst“; Instanzseite mit „Wartet auf Arbeit“. Abweichungen vom Plan: Rücknahme eines Imports
über das Protokoll statt einer eigenen Liste; Bausteine nur direkt unter „Zuerst“; Datum und Ja/Nein als Formel; die
Glocke meldet zusätzlich „… ist fertig“; Ablageorte als Frage 46 und B-282. Leitplanken aus WORKFLOWS.md §9: keine
neuen Rechte (7), Quelle und Ziel in der eigenen App (11), Formeln statt zweiter Sprache (6); aus
CONFIG_PERSPECTIVE.md §8: kein eigener Weg nach aussen neben den Arbeiten (1), ohne Person lauffähig (7), startbare
Arten aus der Registrierung, auch aus Plugins (8). **Als Nächstes P4.4.**

**Stand P4.4** (14.12.2026, EdElling/SAFT-XT-planung#272, ARCHITECTURE Nr. 94): Befehle `report.create` (als Kopie
oder mit ganzem Aufbau), `report.update`, `report.delete`, `menu.create` und `menu.update` mit Wirkung `structure`;
ein Schreibweg `ReportStore` für Editor, „Duplizieren“ und Befehle, Einordnung von Menüeinträgen `MenuSort` gemeinsam
mit „App gestalten“; persönlich nur eigene, nicht geteilte Auswertungen, keine Menüs; für alle nur über die Freigabe,
angelegte Auswertungen geteilt und der freigebenden Person gehörend; `report.delete` lehnt bei Gebrauch durch einen
Menüeintrag oder einen anderen aktiven Lauf bzw. Prozess ab (`commands.report_in_use`); Rücknahme `remove` über einen
Fingerabdruck im Protokoll, Ändern und Löschen heikel; nicht in Regeln. Fünf Bausteine in „Zuerst“. Abweichungen vom
Plan: Vorlagen und geplante Aufgaben zurückgestellt (B-283, EdElling/SAFT-XT-planung#273); kein Haltepunkt als
Pflicht, die Prüfung warnt; nebenbei behoben, dass eine Rücknahme ohne Datensätze nicht abschloss. Leitplanken aus
WORKFLOWS.md §9: Rechte an einer Stelle, keine neuen Rechte (7), nur Objekte der eigenen App (11); aus
CONFIG_PERSPECTIVE.md §8: Verweise auf Auswertungen gemeldet statt erraten (`ReportUsages`, 3), stabile Schlüssel von
Auswertung und Menüeintrag (4), Eigentümerin ohne startende Person die freigebende (7); aus MASKS.md §11: Befehle
statt Sonderwege (5), dieselbe Auswertung wie im Editor (9). Plugin-API 1.23. **P4 ist abgeschlossen; als Nächstes P6a.2.**

*Stand 14.12.2026 (P6a.2a, #274):* P6a.2 ist in zwei Etappen geteilt. **P6a.2a** ist umgesetzt (ARCHITECTURE Nr.
95, §11 „Stand P6a.2a“): Prozesse als Vorschlag mit Warten, Schritten für die Person und Fristen, Haltepunkte in
Vorschlägen Pflicht, Akteur nach Wartepunkten mit Festhalten statt Scheitern, Pflichtgrenze „Laufzeit bis“ (Migration
166), `call` nur mit Startrecht, Liste „Vom Assistenten“ als Reiter über „Läufe“ und „Prozesse“, getrennte Knöpfe für
Hilfe und Assistent · Daten. Leitplanken aus WORKFLOWS.md §9: Rechte an einer Stelle (`ProcessPermissions`, 7),
flüchtig unabhängig von der Herkunft (10), nur Objekte der eigenen App (11); aus CONFIG_PERSPECTIVE.md §8: Verweise
gemeldet statt erraten (Nutzungen flüchtiger Instanzen, 3), handelnde Person eindeutig (7); aus MASKS.md §11: dieselbe
Instanzseite wie für Läufe (4). Abgrenzung: Workflows für Anwender (B-275, #260) und Automatisierung aus Worten
(P6b.2) bleiben eigene Etappen. **Als Nächstes P6a.2b:** die Befehle aus P4 in Vorschlägen.

*Stand 14.12.2026 (P6a.2b, #275):* **P6a.2b** ist umgesetzt (ARCHITECTURE Nr. 96, §11 „Stand P6a.2b“): Befehle aus P4
im Vorschlag, E-Mails an die Person oder aus Feldern mit `max_mails` Vorgabe 0, Rechte bei der Freigabe, Halt bei
fehlendem Recht eines Schritts nach einem Wartepunkt, Probelauf ohne Versand, Arbeit und Datei, Werkzeug
`app_objects`. Leitplanken aus WORKFLOWS.md §9: Auslöser unverändert als eigene Angabe (1), Rechte an einer Stelle
(`ProcessApproval::missingRights()`, 7), flüchtig unabhängig von der Herkunft (Halt je Schritt für jede flüchtige
Instanz, 10), nur Objekte der eigenen App (`app_objects`, 11); aus CONFIG_PERSPECTIVE.md §8: kein eigener Weg nach
aussen, Versand nur über `mail` und `send` (1), Verweise gemeldet statt erraten (`ReportUsages`, `app_objects`, 3),
der Handelnde nach dem Wartepunkt ist die freigebende Person (7), Arbeiten aus dem Verzeichnis `WorkRegistry` (8); aus
MASKS.md §11: Arbeiten mit beschriebenen Parametern (4), Befehle statt Sonderwege (5). **P6a.2 und damit Block 4 von v0.18.0 sind
abgeschlossen; als Nächstes P5.**

**P5 in drei Etappen (15.12.2026, #222):** P5.1 Definitionen im App-Paket (#276), P5.2 Nutzungen im Table-Designer,
P5.3 Blockeditor und Lücken der Zusammenfassung in Sätzen. *Umgesetzt P5.1 (15.12.2026, #276, Nr. 97):* Teil
`automations` in `saft-app/1` (ab SAFT 0.18.0) mit Regeln, Läufen und Prozessen der App, je mit UUID, Geschäftsschlüssel,
Art, Bezeichnung und dem Dokument der freigegebenen Version; Definitionen ohne Freigabe bleiben draussen, der
Exportdialog nennt sie (`DefinitionAutomations`). Installieren legt sie inaktiv und ohne Freigabe an; Startrechte
`processes.run.<key>` gehen mit den Rollen mit; ein Geschäftsschlüssel einer anderen App sperrt. Eine Kopie setzt das
Präfix vor die Schlüssel und schreibt Tabellen, Unterprozesse, Rollen, Startrechte und die Aufgabe „Prozess starten“ um.
Aktualisieren vergleicht mit der neuesten Version: eine Änderung wird eine neue Entwurfsversion (die freigegebene läuft
weiter, Freigabe von Hand), fehlt ein Ablauf im Paket, wird er deaktiviert; Löschen ist ein eigener, nicht vorgewählter
Schritt, gesperrt bei offenen Instanzen. Musikschule 1.13 bringt ihre sieben Abläufe im Paket mit, der Demo-Seeder gibt
sie nur noch frei. Leitplanken aus WORKFLOWS.md §9: Startrechte an der Rolle (7), nur Objekte der eigenen App (11); aus
CONFIG_PERSPECTIVE.md §8: ein Format für Austausch und Aktualisieren, Verweise über stabile Schlüssel (3); aus
MASKS.md §11: keine eigene Ablage neben dem Paket. *Umgesetzt P5.2 (15.12.2026, #277, Nr. 98):* Reiter „Verwendet in“
mit dem Bereich „Regel, Lauf, Prozess“ (Art, Versionen, persönlich/inaktiv, genutzte Felder, Link mit Sichtrecht); die
Prüfer melden Verweise an `ProcessReferences` (Formeln über `FormulaReferences`, Feldnamen an ihrem Pfad), `ProcessUsages`
ersetzt `ProcessVersionUsages`. Umbenennen eines Felds schreibt die Dokumente in place um (Freigabe bleibt), Löschen
ist gesperrt durch aktuelle Versionen und Versionen offener Instanzen, Entwürfe und persönliche Definitionen warnen im
Dialog. Folge B-284 (#278): Rücknahme nach Umbenennen. Leitplanken aus WORKFLOWS.md §9: ein Bereich statt je Art (8),
nur Objekte der eigenen App (11), Klartext in den Angaben (1, 6, 10); aus CONFIG_PERSPECTIVE.md §8: Verweise gemeldet,
nicht erraten (3); aus MASKS.md §11: keine eigene Ablage (1, 7). *Umgesetzt P5.3a (15.12.2026, #279, Nr. 99):*
P5.3 ist geteilt in P5.3a (Blockeditor) und P5.3b (Lücken der Zusammenfassung in Sätzen). Formular „Ablauf“ für
Prozesse (`ProcessDocumentForm`, `ProcessStepsForm`) mit Bausteinen für `wait`, `human`, `repeat`, `call`, `fail`, `end`,
Auswahl und „Je Treffer“ als zwei Schritte, `if` in jeder Tiefe bis fünf Ebenen; Sperre je Schritt (`RawPart`) statt
fürs ganze Formular, auch in Läufen und Regeln; die Formeleditoren nehmen Datensatz und Sichtbares von den Stellen des
Prüfers (`ProcessValidation::$places`); Auslöser als Baustein mit Arten (`TriggerForm`); Baustein `document.generate`.
Offen als gesperrte Schritte: `record.update_where`, `record.restore`, `record.create_each` (B-285, #280). Leitplanken
aus WORKFLOWS.md §9: Auslöser als Baustein (1), Parameter-Zeilen einmal (3), ein Prüfer (6), Arten aus dem Register
(8); aus CONFIG_PERSPECTIVE.md §8: Verweise meldet der Prüfer (3), kein zweiter Geltungsbereich (5); aus MASKS.md §11:
Felder einer Aufgabe wie Parameter (4). *Umgesetzt P5.3b (15.12.2026, #281, Nachtrag zu Nr. 99):* Lücken der
Zusammenfassung geschlossen (`SummaryText`, geteilt von `ProcessSummary` und `RuleSummary`): Titel einer Mitteilung,
Angaben und Frist einer Aufgabe, Datensatz und Parameter eines Unterprozesses und von `process.start`, der Datensatz
bei `record`, abweichende Fehlerbehandlung, `schedule.preview: skip`, Parameter „Datensatz aus …“, Felder eines
Exports, was `report.update` und `menu.update` ändern; Bedingungen von `if` und `repeat` als „Genaue Bedingung“;
Regeln mit Werten im Klartext. Leitplanken aus WORKFLOWS.md §9: Auslöser mit Arten (1), eine Quelle (6), Befehle aus
dem Register (8), Klartext (10); aus CONFIG_PERSPECTIVE.md §8: kein zweiter Zustand (5). P5 ist abgeschlossen. Als
Nächstes P6b.2.

**Stand P6b.2a** (15.12.2026, EdElling/SAFT-XT-planung#282, ARCHITECTURE Nr. 100): P6b.2 ist geteilt. **P6b.2a**
(umgesetzt): Auf „Prozess erstellen“ und „Prozess bearbeiten“ baut, ändert und erklärt der **Assistent für Prozesse**
den Prozess im Formular, auf Datenstufe 0, mit Parametern, Auslöser (`draft_trigger`), allen Blöcken von P3 und den
Befehlen aus P4; SAFT zeigt Prüfung, Warnungen, Probelauf bis zum ersten Wartepunkt und die Zusammenfassung in
Sätzen, **Übernehmen** setzt das JSON, der Blockeditor folgt. Kein Probelauf bei Auslöser „Datensatz“ oder
Pflichtparameter ohne Vorgabe; ein Prozess je Seite; der Zeitplan bleibt die Aufgabenart „Prozess starten“. Die
Assistenten für Läufe, Regeln und Prozesse teilen einen Unterbau (`LoopFormAssistant`, `AssistsWithAgentLoop`); die
Listen Regeln, Läufe und Prozesse haben **„Mit Assistent erstellen“** (mit B-288, #287, wieder entfernt: „Erstellen“
öffnet dieselbe Seite mit offenem Fenster). Kein neues Recht, keine Migration, Plugin-API
unverändert. Leitplanken aus WORKFLOWS.md §9: Auslöser als Baustein mit Arten (1), ein Prüfer (6), Befehle aus dem
Register (8), Klartext (10); aus CONFIG_PERSPECTIVE.md §8: Verweise meldet der Prüfer (3), ein Zustand (5).
Zurückgestellt: Regel als Antrag aus dem Assistenten · Daten (B-286, #283). **Als Nächstes P6b.2b:** Anträge im
Gespräch prüfen, Erklären bei Läufen; danach ist P6b.2 abgeschlossen.

**Stand P6b.2b** (15.12.2026, EdElling/SAFT-XT-planung#284, ARCHITECTURE Nr. 101): **Anträge im Gespräch prüfen.** Wer
über einen Antrag „für alle“ entscheiden darf und *KI-Assistent: Automatisierung* hat, öffnet auf der Ansicht-Seite
des beantragten Laufs den **Assistenten: Antrag prüfen**. „Antrag erklären“ stellt die erste Frage; der Assistent
sagt, was der Lauf tut, welche Wirkung er als Lauf für alle hätte und was auffällt (Löschen, Versand, feste Werte,
fehlende Vorschau, Grenze). Das Modell sieht die beantragte Version, Name, Beschreibung und die Notiz, nicht die
Antragstellerin, keine Datensätze und keine Anzahlen; seine Werkzeuge sind `schema`, `validate`, `ask_user` und
`request_reply` (hinterlegt nur eine Begründung). Unter der Antwort stehen die Zeilen von SAFT: Prüfung als Lauf für
alle, abgeleitete Wirkung, heikle Schritte, Treffer mit den Rechten der prüfenden Person, Grenze, Zusammenfassung in
Sätzen. Übernehmen und Ablehnen bleiben Knöpfe der Person; nach der Entscheidung ist das Gespräch nur noch lesbar.
**Erklären bei Läufen:** Der Assistent für Läufe erklärt den Lauf auf Wunsch, ohne ihn zu ändern (Nachtrag zu
Nr. 69). **Dazu:** Die Kopie für alle (Antrag übernehmen, „Kopieren als Entwurf für alle“) bekommt die Wirkung aus den
Schritten abgeleitet (Nachtrag zu Nr. 66); der Hinweis „Freigabe ungültig“ sagt, wenn der Grund nicht mehr besteht
und die neue Freigabe genügt (Nachtrag zu Nr. 83). Kein neues Recht, keine Migration, Plugin-API unverändert.
Leitplanken aus WORKFLOWS.md §9: Rechte an einer Stelle (7), Name und Beschreibung (9), Geltung und Herkunft
getrennt (10); aus CONFIG_PERSPECTIVE.md §8: kein Verweis nur in freiem Text (3), eine Bedingung, ein Klartext (5),
der Handelnde der Entscheidung bleibt eine Person im Protokoll (7); MASKS.md §11 nicht betroffen. **P6b.2 ist damit
abgeschlossen;** als Nächstes die Abnahme von v0.18.0, danach P6b.3 (v0.19.0).

**P6b.3 geteilt (17.12.2026, Go mit allen Empfehlungen):** P6b.3a (#305, B-301) Muster und Gruppen, P6b.3b (#306,
B-302) Regeln, Läufe und Prozesse aus Worten und Startrechte je Rolle. **P6b.3a umgesetzt 17.12.2026 (ARCHITECTURE
Nr. 111):** Schritt „Automatisierung“ nach den Rollen; Kopien der Muster je Tabelle mit Zuständigen, Frist, Gruppe und
Beschreibung, Gruppen neu oder umbenannt, vorhandene Läufe und Prozesse nur in eine Gruppe gelegt; angelegt inaktiv und
ohne Freigabe, die Herkunft (Muster, Fassung) nach dem Anwenden. Die Schritte nach dem Datenmodell planen vom aktuellen
Stand aus. Keine Migration, kein neues Recht, Plugin-API unverändert. Als Nächstes P6b.3b.

**P6b.3b umgesetzt 17.12.2026 (#306, B-302, ARCHITECTURE Nr. 112):** Im Schritt „Automatisierung“ baut der Assistent
Regeln, Läufe und Prozesse aus Worten Stück für Stück mit den Entwurfswerkzeugen und Prüfern der Formular-Assistenten
(Nr. 69, 81, 100) und übernimmt sie geprüft in den Entwurf; angelegt inaktiv und ohne Freigabe, höchstens drei je
Vorschlag. Startrechte je Rolle (`processes.run.<key>`, `processes.group.<uuid>`) schlägt er nur vor, wenn die Person
*Rollen: bearbeiten* hat; sie werden nur hinzugefügt und beim Vorschlag und beim Anwenden über `GrantablePermissions`
geprüft. `saft-app/1` unverändert, keine Migration, kein neues Recht, Plugin-API unverändert. **P6b.3 ist damit
abgeschlossen;** als Nächstes der Feature-Lauf Block 4 und die Abnahme von v0.19.0.

| # | Etappe | Inhalt | Setzt voraus | Umfang | Ergebnis für Anwender |
|---|---|---|---|---|---|
| 1 | **P1a.1 Befehle und Auswahl** | Befehlsvertrag, Register, Ausführer; lesende Befehle `record.search/get/count/statistics`; Kontext „Auswahl“ mit Übersetzer, Klassen und Konformitätstest (Nr. 52), Filter „Auswahl“ der Datenansicht; Ausgabeschema mit Datenstufe je Eigenschaft samt Test, Karte Trefferliste (Nr. 53); `Saft::command()` (Plugin-API Minor, Frage 15) | – | gross | Sprunglink in die gefilterte Datenansicht; Grundlage für alles Weitere (auch B-213) |
| 2 | **P1a.2 Läufe** | Ausführer für Datensätze über den Writer (Herkunft `process`, Idempotenz, Grenzen); schreibende Befehle `record.create/update/delete/restore`, `notify`; `saft-process/1` mit `kind: run`; `ProcessValidator`; Tabellen `process_definitions`, `process_versions`, `process_instances`, `process_steps`; `select`, `preview`, `foreach`, `command`, `if`; Startdialog, Vorschau, Ausführung als `ProcessWork`, Instanzseite, Karten Vorschau und Instanz; Recht *Prozesse: verwalten* (vorläufig nur Administration, Frage 7) und je Definition; Freigabe mit deklarierter Wirkung, geprüft bei jedem Start (Frage 17) | P1a.1 | gross | Mahnlauf ohne Plugin (Mahnstufe, Gebühr, Benachrichtigung) |
| 3 | **A1 Assistent · Daten, beratend** | AI_AGENTS A1: `AgentClient`, Schleife, Sitzung mit Runden als Arbeit, Chat als Seitenleiste (nimmt B-211, #161 auf), Register nach Modus, Werkzeuge `schema`, `pages`, `validate`, lesende Befehle über den Projektor, Karten über Kennungen (Nr. 53), Antwort, Rückfrage und Anleitung mit Sprunglinks, Token-Budget und Audit (AI_AGENTS V11), Recht *Assistent: Daten bearbeiten*, Modell je Werkzeug und Modus (nimmt B-128, #34 auf), Satz Referenzanfragen (Frage 32) | P1a.1; B-172 (#20) | gross, in zwei Teilen | „Welche Buchungen haben keinen Beleg?“ → Zahl, Karte und Anleitung |
| 4 | **P1b Rücknahme, Zeitplan, Belege** | Kopf je Kennung mit Rücknahme-Arbeit (gemeinsam mit `BulkUndo`), `create_each`, `@name`, `record.update_where`, `document.generate` mit Sammel-PDF/ZIP, Aufgabenart „Prozess starten“, flüchtige Definition als **persönliche Definition** speichern (Eigentümerin, Recht *Eigene Automatisierungen*, Start als Eigentümerin; Nr. 51) | P1a.2; Zeitplan auf Webspace: #54 | mittel | Rechnungslauf Musikschule (B-137), monatlicher Lauf, Rücknahme, persönliche Läufe |
| 5 | **P6a.1 Ad-hoc-Läufe** | Entwurf in Schritten, `propose_process` für die Art `run`, Freigabe mit Grenzen (Stufen A und B), Herkunft `assistant`, Auswahlkarte mit Rückfluss als Parameter „Datensatz“ (Nr. 53), Fehler als Codes, `process.status`/`pause`, „für mich speichern“ und Antrag stellen aus dem Chat (Nr. 51) | A1, P1b | gross | Läufe aus Worten, eigene Routinen |
| 6 | **P6b.1 Assistent · Gestalten: App in Schritten** | Modus Gestalten auf der Laufzeit aus A1 (AI_AGENTS.md §13.8): Sitzung je App und Schritt, Vorschlagstypen als Vertrag, Fachkonzept je App als Wissensquelle, Schrittübersicht; Schritte Datenmodell (auch ergänzen), Auswertungen, Rollen mit Zeilenrechten, Menüs, Dokumentvorlagen (APPS.md §7.1, B-178 #42, B-139 #41); die vorhandenen Assistenten zusätzlich als Werkzeuge, ihre Formulare bleiben; Karte Änderungsplan (Nr. 53); Recht *Assistent: App gestalten*, Modell je Werkzeug (Nr. 51) | A1; steht nach P6a.1; wer gestalten darf: #77, bis dahin die Administration | gross, in mehreren Teilen | App im Gespräch aufbauen und ergänzen, Bereich für Bereich |
| 7 | **P2 Regeln** | `kind: rule` nach RULES.md: Phase vorher (`reject`, `set`), nachher mit Befehlen in der Transaktion, `changed()`, `old()`, `user()`/`has_role()` mit Z4 (#142), sofortige Prüfung der Freigaben bei Änderungen an Rollen, Rechten und Konten (Frage 17), Ketten und Kreise, `rule_runs`, Probelauf, Formular „Wenn … dann“; persönliche Benachrichtigung (RULES.md §4.1) | P1a.2 | gross | Regeln ohne Plugin (Kurs voll, Lieferung anlegen, Mindestbestand) |
| 8 | **P3 Wartepunkte und Menschen** | `kind: process`, `wait`, `human`, `call`, `process.start` aus Regeln, `repeat`, `process_waits`, `human_tasks`, Meine Aufgaben mit Widget, Aufgabenart „Prozesse fortsetzen“, Versionen, Kontrolle (7.7) | P2; Web-Cron #54 | gross | Freigabeabläufe, Fristen, Wiedervorlagen |
| 9 | **P4 Ganze Fachanwendung** | Befehle für Auswertungen, Export, Import, Dokumente, Dateien, `mail`, `work.start` mit `DescribesParameters`, Strukturbefehle; Haltepunkte für heikle Befehle | P1b | mittel | Abläufe über Auswertungen, Import und Versand |
| 10 | **P6a.2 Prozesse aus Worten** | `propose_process` für die Art `process` (Warten, Schritte für Menschen) und die Befehle aus P4 im Modus Daten | P6a.1, P3, P4 | mittel | Ad-hoc-Prozesse mit Freigaben und Fristen |
| 11 | **P5 App-Definition und Editor** | Definitionen in `saft-app/1` (Export, Installieren, Aktualisieren, stabile Schlüssel), Blockeditor, Zusammenfassung in Sätzen für alle Arten, Nutzungen im Table-Designer | P3, **P6a.1**; i18n E3 #81 | mittel | Prozesse als Teil einer App |
| 12 | **P6b.2 Automatisierung aus Worten** (geteilt: P6b.2a Assistent für Prozesse und Einstieg aus den Listen, umgesetzt 15.12.2026, Nr. 100; P6b.2b Anträge im Gespräch prüfen und Erklären bei Läufen, umgesetzt 15.12.2026, Nr. 101) | Regeln, Läufe und Prozesse für alle aus Worten im Bereich „Automatisierung“, Anträge prüfen | P6b.1, P6a.2, P5; #77 | mittel | Regeln und Prozesse einer App im Gespräch |
| 12a | **P6b.3 Schritt „Automatisierung“ in „App gestalten“** (v0.19.0, Entscheid 13.12.2026: aus P6b.2 herausgelöst) | Schritt 6 „Aktionen“ des App-Designers (APPS.md §7.1.3) nach dem Muster `DesignStep`: schlägt aus Fachkonzept und Stand der App zuerst Muster je Tabelle vor, dazu Regeln, Läufe und Prozesse, ordnet Gruppen zu und schlägt Startrechte je Rolle vor ([WORKFLOWS.md](WORKFLOWS.md) Abschnitte 3, 5 und 6); angelegt wird inaktiv und ohne Freigabe (Nr. 49) | P6b.2, P5; WORKFLOWS W1 bis W3 | mittel | Automatisierung als Teil des Gestaltens einer App |
| 13 | **P7 Nach aussen** | MCP (`laravel/mcp`) und REST-API (B-023, #26) über den Katalog, `webhook` (B-060, #51), Befehle aus Plugins (`SaftPlugin::commands()`) | P4 bzw. P6a.2 | offen | externe Agenten und Systeme |

**Warum diese Reihenfolge** (Frage 38): Der Agent ist der anspruchsvollste Abnehmer von Format und Prüfer; er soll
Definitionen erzeugen, bevor Regeln und Prozesse das Format erweitern. P6a.1 braucht nur Datensatz-Befehle, `notify`
und `document.generate` und darum P1b, nicht P4. A1 liefert die Infrastruktur (Schleife, Sitzung, Budget, Karten),
die P6a.1 voraussetzt, und für sich Zahlen, Karten und Anleitungen. Der Preis: Die Arbeit wechselt zweimal zwischen
Engine und KI, und Regeln (P2) kommen nach dem ersten Assistenten.

**P6b geteilt (04.12.2026):** Die Schritte des App-Designers für Datenmodell, Auswertungen, Rollen, Menüs und
Dokumentvorlagen brauchen nur die Laufzeit aus A1 und die vorhandenen Assistenten; sie sind P6b.1 und stehen nach
P6a.1. Nur „Regeln und Prozesse für alle aus Worten“ (P6b.2) setzt P5 und P6a.2 voraus. Damit die Laufzeit aus A1
beide Modi trägt, gelten für ihren Detailplan die Anforderungen aus AI_AGENTS.md §13.8.

**Regel: P5 erst nach P6a.1.** `saft-process/1` geht erst in App-Pakete, wenn ein Modell das Format mit dem Satz
Referenzanfragen (Frage 32) erzeugt hat. Bis dahin darf es sich ohne Migrationspfad ändern.

**Wo „P1a“ und „P6a“ steht** (ARCHITECTURE Nr. 47 bis 53, übrige Abschnitte): P1a meint P1a.1 und P1a.2 zusammen,
P6a meint A1, P6a.1 und P6a.2, P6b meint P6b.1, P6b.2 und P6b.3. Aus Nr. 52 und Nr. 53 gehören der Kontext „Auswahl“, das Ausgabeschema und die Karte
Trefferliste zu P1a.1, der Projektor und die Karten im Chat zu A1, die Auswahlkarte mit Rückfluss zu P6a.1.

**Im Planungs-Repository:** P1 bis P5 und P7 sind Etappen von B-142 (EdElling/SAFT-XT-planung#27), A1, P6a.1, P6a.2,
P6b.1, P6b.2 und P6b.3 Etappen von B-051 (#47). Ein Issue entsteht erst, wenn die Umsetzung der Etappe unmittelbar bevorsteht
(Entscheid 05.12.2026), nicht schon mit der Zuteilung zu einem Milestone; bis dahin führt die Beschreibung des
Milestones die Reihenfolge. Später und an keine P-Etappe gebunden: lokales Modell und Datenstufe 3 (AI_AGENTS A5, B-052), Dokumente lokal (A4).

**Prüfstein für den Assistenten (vermerkt 04.12.2026, B-214, EdElling/SAFT-XT-planung#164):** Zum Erproben des Assistenten
an der Grenze zwischen Zusammensetzen und Fachlogik (Fragen 41 bis 43) soll eine Demo-App in ihrem Plugin um genügend
„interessante“ Funktionen erweitert werden, die als Befehle bereitstehen; vorgeschlagen ist die Musikschule mit dem
Plugin Musikschule-Planung (heute „Lektionen erzeugen“; verwandt B-131 #36, B-132 #37, B-137 #39). Das kommt
nach P7, weil es eigene Befehle aus Plugins voraussetzt; rücken diese vor (Frage 41), rückt der Prüfstein mit.

Abbildung des ersten Vorschlags: R1 und R2 → P2, R3 → P2 (Knopf) und P5 (App-Definition), R3b → P1a/P1b, R4 →
P1b (Zeitplan) und P6a/P6b (KI), R5 → P7. Die Reihenfolge R2/R3b ist damit entschieden: **Läufe zuerst** (wie AI_AGENTS
Frage 8), weil sie Katalog, Instanz und Kopf anlegen, auf denen Regeln und Prozesse aufbauen.

**Abhängigkeiten aus v0.14.0:** vor P1a.1 nichts zwingend. B-172 (#20, Feldbeschreibung) vor A1. #77
(App-Administrator, [APP_ADMIN.md](APP_ADMIN.md), abgestimmt 05.12.2026): Die Rechte der Prozesse werden App-Rechte;
die Etappen A1 bis A3 des App-Administrators liegen vor P1a, im selben Release v0.15.0. #54 (Web-Cron) vor dem Zeitplan in P1b und vor P3. #81 (i18n E3) vor P5. #12 (Rollen ohne App)
blockiert nichts.

## 16. Offene Fragen

Die Fragen 1 bis 9 stammen aus RULES.md §13 (Nummern unverändert), 10 bis 18 sind vom 04.12.2026. Die Fragen 19 bis
21 hält Nr. 51 fest; 22 bis 43 stammen aus dem Review der Konzepte vom 04.12.2026. Die Fragen 22 (Nr. 52), 23 und 24 (Nr. 53), 35 bis 37
(Nr. 65) und 38 sind entschieden, 30 zum Teil; die übrigen sind **offen**. Sie werden in
der Sitzung der genannten Etappe entschieden.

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
   dem Treiber der Arbeit; kein Queue-Worker vorausgesetzt. Versand grosser Mengen als Arbeit (`mail` in P4). *Umgesetzt 13.12.2026 (P4.1):* `mail` versendet je
   Treffer nach dem Commit; grosse Mengen laufen als Lauf mit `foreach`, begrenzt durch `max_mails`.
6. **Import:** **Entschieden 04.12.2026:** Regeln laufen beim Import wie bei jeder Änderung; Administratoren können sie
   im Import-Dialog ausschalten.
7. **Wer bearbeitet Regeln und Prozesse?** **Richtung entschieden 04.12.2026:** Recht *Prozesse: verwalten* je App,
   dazu *Prozesse: überwachen* und ein Recht je Definition zum Starten. **Entschieden 05.12.2026**
   ([APP_ADMIN.md](APP_ADMIN.md) §4): Es sind App-Rechte; App-Verantwortliche bekommen sie über eine Rolle ihrer App,
   ohne Systemadministration. Wirkungen nach aussen brauchen eine für die App freigegebene Verbindung.
8. **Läufe ohne Queue-Worker:** **Entschieden 04.12.2026:** von Hand über die Schritte der Arbeit mit offener Seite;
   zeitgesteuert und ohne Seite über Cron bzw. Web-Cron (#54); kein Worker vorausgesetzt (7.8).
   *Ergänzt 07.12.2026 (B-223):* Was ohne Cron nicht rechtzeitig geschieht, darf nichts sperren: Eine verfallene
   Instanz gilt sofort nicht mehr als offen; abgebrochen und gemeldet wird sie beim nächsten Anlass (Start, Instanzseite).
9. **Rückgängig eines Laufs:** **Richtung entschieden 27.11.2026**, nachgeführt 04.12.2026: über den Kopf je Kennung
   (7.6, Nr. 50). Offen für P1b: Sperrt ein versandter Beleg die Rücknahme, oder wird er nur gemeldet? **Teilweise
   entschieden 07.12.2026 (P1b.2):** Erzeugte Dokumente sperren nicht, sie werden gemeldet und bleiben; ein im
   Datensatz abgelegtes wird gelöst (Nachtrag zu Nr. 50). Versand gibt es in Läufen noch nicht; die Frage für
   versandte Belege bleibt bis P4. **Entschieden 13.12.2026 (P4.1, Nr. 91):** Versandte E-Mails und Belege sperren
   die Rücknahme nicht; sie bleiben und werden gezählt.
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
    **Umgesetzt 14.12.2026 (P4.4, Nr. 94)** für Auswertungen und Menüeinträge: „unverändert“ über einen Fingerabdruck
    der Inhaltsfelder im Schrittprotokoll; der Haltepunkt ist wie bei `mail` eine Warnung der Prüfung.
14. **Begriffe:** **Entschieden 04.12.2026:** Menü „Automatisierung“ mit Regeln, Läufen und Prozessen; Übersetzungen
    in 12.
15. **Plugin-API:** **Entschieden 04.12.2026:** `Saft::command()` ab P1a (Minor), eigene Befehle über
    `SaftPlugin::commands()` in P7. Ein Plugin-Befehl ist heikel, wenn er keine Rücknahme hat. Verändernde
    Plugin-Werkzeuge für den Agenten gibt es nur als Befehle in einem freigegebenen Vorschlag (beantwortet AI_AGENTS
    Frage 13 im Sinn von Variante b).
16. **Grenzen bei der Freigabe:** **Entschieden 04.12.2026:** Pflicht sind Höchstzahl Datensätze (Vorgabe: Vorschau),
    Höchstzahl Mitteilungen nach aussen (Vorgabe 0), Start innerhalb von 24 Stunden, Laufzeit höchstens 30 Tage;
    Obergrenzen je App später (11).
    **Umgesetzt 14.12.2026 (P6a.2b, Nr. 96):** Versendet ein Vorschlag, trägt er `max_mails: 0`; die Freigabe
    verlangt mindestens 1. Die Grenze zählt Empfänger; erreicht, hält die Instanz an. Webhooks folgen mit P7.
17. **Freigabe und Rechteverlust:** **Entschieden 04.12.2026:** sofortige Prüfung bei Änderungen an Rollen, Rechten
    und Konten sowie bei jedem Start; eine ungültige Freigabe macht die Definition inaktiv, hält laufende Instanzen an
    und meldet es der Verwaltung der App; danach braucht es eine neue Freigabe (5.4). *Stand 11.12.2026 (P2.1):* Regeln
    prüfen die Freigabe bei der Ausführung; die sofortige Prüfung bei Änderungen ist B-225 (#180). *Umgesetzt
    12.12.2026 (B-225, ARCHITECTURE Nr. 83):* geprüft nach der Antwort, je Definition einmal; der Runner prüft vor
    jedem Stück; nach neuer Freigabe derselben Version wird von Hand fortgesetzt.
18. **Angebundene Tabellen:** **Entschieden 04.12.2026:** In P3 sind Wartepunkte auf angebundenen Tabellen
    ausgeschlossen (der Prüfer lehnt sie ab); eine regelmässige Abfrage kommt nur bei Bedarf dazu (7.3).
    *Stand 12.12.2026 (P3.2, #251, Nr. 87):* umgesetzt für `wait when` und für `trigger.on: record`; die Meldung
    empfiehlt, auf Zeit zu warten und danach mit `if` zu prüfen.
19. **Ein Agent oder zwei?** **Entschieden 04.12.2026 (Nr. 51):** eine Laufzeit, ein „Assistent“ mit zwei sichtbaren
    Modi, Daten und Gestalten; zwei Rechte je App über die Rollen, der Ort wählt den Modus, Werkzeuge je Sitzung hart
    getrennt; Modell und Anbieter über die Kette Werkzeug → Modus → App → Installation (AI_AGENTS.md §13).
20. **Persönliche Definitionen und Auswertungen:** **Entschieden 04.12.2026 (Nr. 51):** Anwenderinnen speichern
    eigene Läufe (mit Zeitplan) und eigene Auswertungen (auch auf dem Dashboard); sie laufen als ihre Eigentümerin.
    Mitteilungen nach aussen nur bis zu einer Obergrenze je App, Vorgabe 0. Für alle nur über einen Antrag (5.4, 11).
    Persönliche Dokumentvorlagen sind ein eigenes Thema (B-212, EdElling/SAFT-XT-planung#162).
21. **Regeln aus dem Modus Daten:** **Entschieden 04.12.2026 (Nr. 51):** nur als Antrag, weil eine Regel bei jedem
    Speichern jeder Person wirkt; ausgenommen die persönliche Benachrichtigung (RULES.md §4.1, frühestens P2).
22. **Eine Auswahlsprache (P1a):** Es gab vier Darstellungen einer Auswahl (Formel, Baum des Zeilenrechts, Filter der
    `ReportDefinition`, Filterzustand der Datenansicht) mit verschiedener Bedeutung von „ungleich“ und von
    Textgleichheit. **Entschieden 04.12.2026 (Nr. 52):** Die Formelbedingung im Kontext „Auswahl“ ist die eine
    Sprache; Vorfilter in der Datenbank, Nachfilter in PHP, PHP als Referenz mit Konformitätstest; Klassen ganz
    übersetzbar, gemischt, nur PHP; Text in Bedingungen ohne Gross-/Kleinschreibung; Zeilenrechte der handelnden
    Person auch in Pfaden und `exists`; Sprunglink als vorübergehender Filter „Auswahl“ (6.3). Umfang in P1a wie in
    6.3. Der „Erweiterte Filter“ für Anwenderinnen ist B-213 (EdElling/SAFT-XT-planung#163).
23. **Zwei Kanäle je Ergebnis (P1a, P6a):** „Treffer sieht nur die Person“ war ein Grundsatz, kein Vertrag.
    **Entschieden 04.12.2026 (Nr. 53):** Der Befehl liefert ein vollständiges Ergebnis; SAFT leitet zentral die
    Sichten Prozess, Modell, Person und Protokoll ab. Datenstufe je Eigenschaft im Ausgabeschema, ohne Angabe Stufe 3,
    mit Test. Die Karte ist ein Verweis, aufgelöst beim Anzeigen mit den aktuellen Rechten; geschlossene Kartenarten,
    auch für Plugins; im Chat über Kennungen im Antworttext; die Wahl der Person fliesst als undurchsichtiger Verweis
    zurück und wird Parameter der Art „Datensatz“ (5.1).
24. **Fehler aus dem Probelauf für das Modell (P6a):** **Entschieden 04.12.2026 (Nr. 53):** Die Person sieht die
    Meldungen je Treffer, das Modell Code der `BusinessRuleException`, Feldname und Anzahl, ohne Werte. **Umgesetzt
    08.12.2026 (P6a.1a):** in `draft_check`, `propose_process` und `process.status`; die Meldung bleibt beim Modell
    auch in `process.status` aussen vor, weil sie Werte enthalten kann.
25. **Befehle, die Arbeiten starten (P4):** `import.start`, `export.start`, `document.generate`, `work.start` und
    grosse `record.update_where` passen nicht in „ein Stück, eine Transaktion“ (7.4), weil eine Transaktion nicht
    über Arbeitsschritte reicht (Nr. 33). Braucht es einen Wartepunkt „auf eine Arbeit warten“ (6.2)? **Teilweise
   entschieden 07.12.2026 (P1b.2):** `record.update_where` und `record.create_each` laufen in der Transaktion des
   Treffers mit harter Obergrenze `PROCESS_SET_MAX` (Vorgabe 200), geprüft vor dem ersten Schreiben; grössere Mengen
   gehören in einen Lauf mit `select` und `foreach`. `document.generate` erzeugt je Treffer ein Dokument im Stück; die
   Sammeldatei entsteht am Ende der Instanz. Für Import, Export und `work.start` bleibt die Frage offen (P4). *Ergänzt 13.12.2026 (P4.1):* Der Versand eines
   Dokuments (`send`) geschieht je Treffer nach dem Commit; Import, Export und `work.start` folgen mit P4.3.
   **Entschieden und umgesetzt 14.12.2026 (P4.3, Nr. 93):** Ja, ein Wartepunkt „auf eine Arbeit warten“. Die drei
   Befehle legen eine Arbeit in der Transaktion an und stossen sie nach dem Commit an; mit `wait: true` wartet die
   Instanz an einem Abonnement in `process_waits` und wird beim Ende der Arbeit geweckt. In einem Lauf nur direkt unter
   „Zuerst“, in einem Prozess nicht je Treffer.
26. **To-do-Liste (P3):** Ein `human`-Schritt blockiert seine Instanz; im `foreach` entstünden die Aufgaben
    nacheinander. Braucht es einen nicht blockierenden Befehl (Arbeitsname `task.create`) für Beispiel 3.1 aus
    AI_AGENTS.md, und sind `human` und `wait` innerhalb von `foreach` erlaubt?
    **Entschieden 12.12.2026, umgesetzt 13.12.2026 (P3.3, Nr. 88):** `human` und `wait` bleiben in `foreach`
    verboten; ein Wartepunkt je Treffer ist ein Unterprozess (`call`, P3.4). Der Befehl `task.create` legt ein To-do in
    „Meine Aufgaben“ an, ohne zu warten, in Regeln (nachher), Läufen und Prozessen; in persönlichen Definitionen nur an
    die Eigentümerin. Die Assistenten schlagen ihn ab P6a.2 vor.
27. **Rücknahme und Regeln (P1b, P2):** Erben Änderungen durch Regeln, die ein Prozess auslöst, dessen Kennung `run`
    (sonst bleiben sie bei der Rücknahme stehen)? Lösen Rücknahmen selbst wieder Regeln aus? Die Freigabe muss zeigen,
    ob eine Rücknahme möglich ist (Änderungsprotokoll eingeschaltet, Frist von `activity_prune`, Sperre nach einer
    Wiederherstellung, Nr. 34). *Stand 11.12.2026:* mit P2.2; Regeln vorher (P2.1) ändern nur den
    gespeicherten Datensatz selbst und erben damit seine Kennung.
    **Entschieden 11.12.2026 (P2.2, Nr. 79):** Ja, Folgen durch Regeln erben `run`; `ProcessUndo` und `BulkUndo` nehmen
    sie mit. Die Rücknahme läuft ohne Regeln, „Rückgängig“ im Verlauf eines Datensatzes (B-173) mit. Mitteilungen
    lassen sich nicht zurücknehmen, die Zusammenfassung sagt das. Die Anzeige in der Freigabe, ob eine Rücknahme
    möglich ist, bleibt offen.
28. **Phasen im Writer (P2):** Vorher-Regeln laufen vor den Formeln; `changed()` auf einem berechneten Feld wäre dort
    immer falsch (ablehnen im Prüfer?). Nr. 39 prüft Zeilenrechte für jede Herkunft mit angemeldeter Person; die
    Herkunft `process` mit deklarierter Wirkung braucht eine ausdrückliche Ausnahme. Ruft eine Ad-hoc- oder
    persönliche Definition über `call` eine für alle gespeicherte auf, wechselt der Akteur; zählen die Grenzen
    darüber hinweg?
    **Teil 1 entschieden 11.12.2026 (P2.1, Nr. 78):** Hat eine Tabelle Regeln, rechnet SAFT die berechneten Felder vor
    den Regeln; `changed()` gilt damit auch für sie. Die übrigen Teile mit P2.2.
    **Teil 2 entschieden 11.12.2026 (P2.2, Nr. 79):** Die Herkunft `process` mit deklarierter Wirkung schreibt ohne
    Zeilenrechte der Person (`WriteOptions::rule()` bzw. der Akteur „deklarierte Wirkung“); `verknüpfung.feld` lesen
    Läufe für alle ohne Zeilenrecht über die deklarierte Wirkung, persönliche Läufe und Vorschläge des Assistenten
    seit 01.01.2027 mit den Rechten der Person (B-259, Nr. 119). Der Teil zu `call` bleibt offen, bis es `call` gibt.
    **Teil `call` entschieden 13.12.2026 (P3.4a, Nr. 89):** Ein Unterprozess handelt mit seiner eigenen deklarierten
    Wirkung und seinen eigenen Grenzen; `call` erreicht nur für alle gespeicherte Prozesse. Persönliche Prozesse und
    Ad-hoc-Instanzen rufen noch nichts auf (P6a.2).
29. **Wartepunkte, Sperre und Wiederherstellen (P3):** `wait when` mit Feldern des Haupt-Datensatzes oder Aggregaten
    wird nicht geweckt, wenn sich nur der andere Datensatz ändert. Was geschieht mit laufenden Instanzen bei
    App-Sperre (Nr. 33), Wiederherstellen (Nr. 34), App-Sicherung und Aktualisieren einer App?
    **Entschieden 12.12.2026 (P3.2, #251, Nr. 87):** Die Bedingung liest nur Felder des Datensatzes, auf den gewartet
    wird, auch berechnete (Summen über Kinder wecken, weil die Neuberechnung den Datensatz schreibt); Pfade und
    Aggregate in der Bedingung lehnt der Prüfer ab. Solange die App gesperrt ist, startet und weckt nichts; Markierungen
    bleiben stehen. Nach dem Wiederherstellen bleiben offene Instanzen bestehen, alle Abonnements der App werden neu
    geprüft, und die Verwaltung erhält eine Mitteilung; gibt es den Datensatz nicht mehr, endet die Instanz
    „abgebrochen“. Eine App-Sicherung enthält keine Instanzen. Aktualisieren einer App und Änderungen am Datenmodell
    behandelt die Prüfung der Freigabe (Nr. 83).
30. **Nr. 47 nach aussen (P7):** REST und MCP nutzen beide ein Token je Person. **Zum Teil entschieden 04.12.2026
    (Nr. 53):** MCP ist ein Modell-Kanal (Projektor mit Datenstufe), REST das Programm der Person (volle Ausgabe mit
    ihren Rechten). **Offen bis P7:** Woran erkennt SAFT den Kanal eines Tokens, und dürfen Agenten über MCP
    schreibende Befehle nur über einen Vorschlag nutzen? `schema`, `validate` und `propose_process` liegen in
    `app/Ai/Tools`, externe Agenten brauchen sie ebenfalls.
31. **Überwachen ohne Person (P6a):** Sitzungen folgen den Eingaben der Person. Wer löst eine Runde des Agenten aus,
    wenn niemand da ist, und zu wessen Budget? Vorschlag: Meldungen kommen ohne KI von SAFT; der Agent fasst beim
    nächsten Besuch zusammen.
    **Entschieden 14.12.2026 (P6a.2a, Nr. 95):** wie vorgeschlagen. Halt, Fehler und Ende melden Glocke und
    Instanzseite mit festen Texten ohne KI; der Assistent fasst nur auf Nachfrage zusammen (`process_status`), zum
    Budget der Person, die fragt.
32. **Referenzanfragen (A1, P6a):** ein Satz Anfragen je Demo-App mit erwarteter Definition als Test für Prompt- und
    Modellwechsel (ARCHITECTURE Grundsatz 5) und als Mass für die Modellwahl je Modus; dazu maschinenlesbare Fehler
    des Prüfers mit Pfad und Code.
33. **Fremder Text auf Stufe 0 (A1):** Beschreibungen und Handbücher aus installierten App-Paketen und Plugins
    erreichen das Modell, ohne dass Administratoren sie geschrieben haben (AI_AGENTS V11 nennt nur gepflegte Texte).
34. **Akteur nach einem Wartepunkt in Ad-hoc-Instanzen (P3, P6a):** Laut 5.4 handelt die freigebende Person; ist
    `user()` nach einem Wartepunkt dann sie (wie die Arbeit nach Nr. 19) oder leer? Was gilt, wenn sie in der
    Laufzeit von bis zu 30 Tagen Rechte verliert (Frage 17 regelt nur Freigaben gespeicherter Definitionen)?
    **Teil entschieden 12.12.2026 (P3.1, Nr. 86):** Ein gespeicherter Prozess für alle handelt nach einem Wartepunkt
    mit der deklarierten Wirkung **ohne Person**, gleich wer weckt. Für Ad-hoc-Instanzen bleibt die Frage bis P6a.2
    offen; P3.1 verbaut keine der beiden Antworten.
    **Teil entschieden 13.12.2026 (P3.3, Nr. 88):** Nach einem Schritt für Menschen handelt der Prozess mit seiner
    Wirkung, `causer` ist die Person, die erledigt hat; nach dem nächsten Wartepunkt wieder niemand.
    **Rest entschieden 14.12.2026 (P6a.2a, Nr. 95):** Eine Ad-hoc-Instanz handelt nach jedem Wartepunkt als ihre
    Person, mit deren Rechten und Zeilenrechten zur Zeit des Stücks, gleich wer weckt. Vor jedem Stück prüft SAFT
    Konto, Recht *KI-Assistent: Daten bearbeiten* und „Laufzeit bis“; fehlt etwas, hält SAFT die Instanz fest und meldet es der
    Person und der Verwaltung. Die Person führt fort, sobald ihr Recht wieder gilt.
    *Ergänzt 14.12.2026 (P6a.2b, Nr. 96):* Fehlt ihr nach einem Wartepunkt das Recht eines Schritts (etwa *E-Mails:
    versenden*), hält SAFT ebenso fest (Grund „Recht für einen Schritt“) und nennt den Schritt.
35. **Korrekturrunden (P6a):** „Fehler gehen einmal zur Korrektur zurück“ (11) stammt aus den Assistenten mit einer
    Antwort; in der Werkzeugschleife mit Entwurf in Schritten gelten die Grenzen je Runde (AI_AGENTS V11).
    **Entschieden 08.12.2026 (P6a.1a):** Keine feste Zahl von Korrekturen. Der Prüfer antwortet nach jedem Schritt mit
    Pfad und Code, das Modell bessert nach, so oft es die Grenzen der Runde erlauben (12 Modellaufrufe, 20
    Werkzeugaufrufe; Nachtrag zu Nr. 57); `propose_process` nimmt nur einen gültigen Entwurf.
36. **Vorschau doppelt (P6a):** Ein Ad-hoc-Lauf hat die Freigabe mit Abwahl von Treffern (11) und den Block
    `preview`, der erneut wartet. Vorschlag: Bei Vorschlägen des Agenten ist die Freigabe der `preview`-Schritt.
    **Entschieden 08.12.2026 (P6a.1a, Nr. 65):** wie vorgeschlagen. Ein Vorschlag enthält keinen Block `preview` (der
    Prüfer lehnt ihn ab, `proposal_preview`); die Freigabe zeigt die Treffer mit Abwahl.
37. **Zustände (P6a):** Für verworfene und ersetzte Vorschläge fehlen Zustände in 7.1 (`rejected`, „ersetzt“); jede
    Nachbesserung im Chat erzeugte sonst eine weitere Instanz `proposed` in den Listen.
    **Entschieden 08.12.2026 (P6a.1a, Nr. 65):** Zustände `rejected` und `replaced` (7.1); ein neuer Vorschlag derselben
    Sitzung ersetzt den offenen. Beide bleiben zum Nachvollziehen in der Liste „Läufe des Assistenten“.
38. **Reihenfolge der Etappen:** P6a setzte P4 voraus, A1 aus AI_AGENTS.md hatte keinen Platz in den P-Etappen, und
    P1a war mit Nr. 52 und Nr. 53 zu gross geworden. **Entschieden 04.12.2026:** P1a geteilt in P1a.1 (Befehle und
    Auswahl) und P1a.2 (Läufe), P6a in P6a.1 (Ad-hoc-Läufe, braucht nur A1 und P1b) und P6a.2. Reihenfolge: P1a.1 →
    P1a.2 → A1 → P1b → P6a.1 → P6b.1 → P2 → P3 → P4 → P6a.2 → P5 → P6b.2 → P7; P5 erst nach P6a.1 (P6b am selben Tag
    geteilt, P6b.1 nach P6a.1). A1 nimmt B-211 (#161) und
    B-128 (#34) auf. Verworfen: Regeln (P2) vor dem Assistenten, weil ein Modell Format und Prüfer dann erst nach
    einer weiteren Erweiterung des Formats erprobte. Beginn zuerst nach v0.15.0 vorgesehen; **entschieden
    05.12.2026:** Beginn in v0.15.0 mit P1a.1, P1a.2 und A1 (15).
39. **Autonomie-Stufe C:** der „Auftrag“ als freigegebener Rahmen (AI_AGENTS.md §13.6). Zurückgestellt; setzt P1b
    (Rücknahme) voraus und präzisiert Nr. 47 (jeder Schritt bleibt eine geprüfte Definition, angehängt an die Instanz).
40. **Regel mit Auslöser `manual` (P2):** RULES.md §4.1 nennt den Knopf in der Datenzeile und die Sammelaktion; eine
    Regel läuft aber sofort beim Speichern und hat keine Instanz. Ist das ein Lauf ohne Vorschau oder ein Prozess mit
    `@record`, und wie grenzt es sich von Sammeländerung und `DataAction::BULK` ab? **Entschieden 11.12.2026 (P2.4,
    ARCHITECTURE Nr. 82):** weder noch, sondern eine Regel ohne Speichern: `manual` steht allein, Phase nachher, eine
    Transaktion je Klick über die gewählten Datensätze, alles oder nichts, Recht je Regel. Sammeländerung bleibt ad hoc
    ohne Definition, `DataAction::BULK` Code eines Plugins, ein Lauf mit Parameter „Datensatz“ die Menge mit Vorschau
    im Hintergrund.
41. **Eigene Befehle aus Plugins früher (P1b statt P7)?** Frage 15 legt `SaftPlugin::commands()` in die letzte
    Etappe. Bis dahin sieht der Assistent keine Funktion eines Plugins, etwa „Lektionen erzeugen“ der
    Musikschule-Planung (`LessonGenerator`); P6a.1 könnte sie weder aufrufen noch mit anderen Befehlen verbinden. Der
    Weg „vorgefertigte Aktion“ (AI_AGENTS.md §5.3) trägt für Plugins erst, wenn sie Befehle beisteuern. Zu klären:
    Etappe, Wirkungsklasse und Probelauf eines Plugin-Befehls (Vorschau über `plan()` wie im Beispiel), Karte nach
    Nr. 53, Plugin-API Minor.
42. **Reihen und Nachschlagen ohne Verknüpfung:** „Lektionen erzeugen“ lässt sich mit den Blöcken aus 6.2 nicht
    abbilden. Es fehlen (a) ein Erzeuger für Reihen: `foreach` läuft über Datensätze, nicht über Daten, `repeat` ist
    auf wenige Wiederholungen ausgelegt, eine Funktion für den Wochentag gibt es nicht; (b) das Nachschlagen in einer
    Tabelle ohne Verknüpfung („liegt das Datum in den Ferien?“): `exists` geht nur über Kind-Datensätze. Terminserien
    brauchen auch Schichten, Wartungen und Raten. Vorschlag zur Diskussion: ein allgemeiner Befehl „Reihe anlegen“
    (wöchentlich oder monatlich von/bis, Ausnahmen aus einer Kalendertabelle) statt neuer Blöcke. Grundsatz dazu:
    Die Blocksprache bleibt geschlossen und nicht frei programmierbar (1); was sie nicht ausdrückt, kommt als Befehl
    des Kerns oder eines Plugins dazu.
43. **Grenze des Zusammensetzbaren (A1, P6a.1):** Der Assistent erzeugt zur Laufzeit nur, was sich aus Befehlen,
    Blöcken, Formeln und den Kartenarten (Nr. 53) zusammensetzen lässt; neue Fachlogik (Terminserien, Konfliktprüfung,
    Preislogik) und neue Bedienformen entstehen nicht im Gespräch. Das ist gewollt: Geschlossen heisst prüfbar, mit
    Vorschau, Rücknahme und ohne Datensätze beim Modell (1, AI_AGENTS.md §5.1). Beispiel für eine Bedienform ist die
    Lagertafel mit Drag and Drop aus dem Beispiel-Plugin der Lager-Demo: Sie bleibt eine Plugin-Seite; als
    konfigurierbare Ansichtsart wäre sie denkbar, ob sie ausserhalb der Demo gebraucht wird, ist offen. Zu klären:
    (a) **Die Grenze benennen.** Wie erkennt und sagt der Assistent, dass ein Wunsch nicht abbildbar ist und welcher
    Baustein fehlt, statt etwas Halbes vorzuschlagen? Grundlage sind die Meldungen des Prüfers; wo es einen passenden
    Befehl eines Plugins gibt, verweist er darauf (Frage 41). (b) **Nicht abbildbare Wünsche zählen.** Ein Protokoll
    ohne Datensatzwerte (Art des Wunsches, fehlender Baustein, App) zeigt, welcher Befehl oder welche Ansichtsart als
    Nächstes den meisten Nutzen brächte. Wer sieht es, und wie lange wird es aufbewahrt?
44. **Verfallen und Wartepunkte (P3):** Seit B-223 (07.12.2026) verfallen nur die Vorschau eines Laufs und angehaltene
    Instanzen (`expires_at`). Wartepunkte aus P3 (`wait`, `human`) haben Fristen als Weckzeiten (7.3); sie dürfen nicht
    mit der Wartezeit der Läufe verfallen. Braucht eine Instanz der Art `process`, die angehalten ist, dieselbe Frist,
    und wer erfährt es, wenn die startende Person nicht mehr zuständig ist?
    **Entschieden 12.12.2026 (P3.1, Nr. 86):** Ein Wartepunkt setzt kein `expires_at`; die Frist ist die Weckzeit.
    Auch eine angehaltene Instanz der Art `process` verfällt nicht. Scheitert ein Stück oder hält es an einer Grenze
    an, ohne dass jemand zusieht, bekommen die startende Person (falls aktiv) und die Verwaltung der App eine
    Mitteilung mit Link. Die Pflichtgrenze „Laufzeit bis“ für Ad-hoc-Prozesse (§11) kommt mit P6a.2; Fristen von
    `human` mit P3.3. *Umgesetzt 14.12.2026 (P6a.2a, Nr. 95):* „Laufzeit bis“ höchstens 30 Tage, danach festgehalten.
    **Rest entschieden 13.12.2026 (für P3.4b):** Die Mitteilung geht zusätzlich an alle Personen mit dem Recht
    *Prozesse: überwachen* in der App. Ist die startende Person nicht mehr aktiv, geht sie nur an die Verwaltung und
    an die Personen mit *überwachen*.
    **Umgesetzt 13.12.2026 (P3.4b, #264, Nr. 90).**

45. **Parameter oder Zusatzfilter für `report.run` (P4.2):** Eine Auswertung trägt ihre Filter selbst, auch relative
    wie „dieser Monat“. Soll `report.run` später Parameter des Laufs oder einen zusätzlichen Filter bekommen, etwa „nur
    die Schülerinnen und Schüler dieses Lehrers“? Verwandt: Sollen Werte einer Auswertung im Text einer E-Mail stehen
    können (eine Tabelle als Platzhalter, mit Obergrenze), statt nur als Anhang? Das brächte Personendaten in den Text
    der E-Mail. **Offen** (notiert 14.12.2026, Nr. 92).
46. **Ablageorte für Import und Export (P4.3):** Woher kommt die Datei eines Imports, wohin geht ein Export, wenn
    viele Läufe und Apps Dateien austauschen? **Vorläufig entschieden 14.12.2026 (Nr. 93):** per Konvention eine
    Tabelle der App mit Dateifeld (z. B. „Importdateien“, „Exporte“); ein Export geht als Anhang einer E-Mail oder mit
    `file.attach` in einen Datensatz. Benannte Ablageorte (Verzeichnis, SFTP, Cloud-Speicher) als Grundlage
    dateibasierter Schnittstellen gehören zusammen mit Online-Schnittstellen (REST) betrachtet: B-282
    (EdElling/SAFT-XT-planung#271, später).
