# Konzept: Regeln (Ereignisregeln über mehrere Tabellen) in SAFT XT

Stand: 31.12.2026 (#312 B-308: persönliche Regeln ruhen mit dem Konto und gehen erst mit dem endgültigen Löschen, ARCHITECTURE Nr. 116; §4.1) · 31.12.2026 (#311 B-307: ohne Empfänger entfallen Nachricht und E-Mail, Aufgaben entstehen trotzdem, ARCHITECTURE Nr. 115; §6) · 31.12.2026 (#292 B-292: Nutzungen einer Person und Hinweis vor dem Wegfall, ARCHITECTURE Nr. 114; §6) · 30.12.2026 (#291 B-291: Empfänger nur mit Sicht auf den Datensatz, ARCHITECTURE Nr. 113; §6) · 16.12.2026 (#243 B-262: Empfänger „bestimmte Personen“ (`to.users`) bei Nachricht, E-Mail und Aufgabe, ARCHITECTURE Nr. 105; §6) · 14.12.2026 (#272 B-142 P4.4: Strukturbefehle `report.*` und `menu.*` nicht in Regeln, ARCHITECTURE Nr. 94; §6) · 14.12.2026 (#270 B-142 P4.3: `export.start`, `import.start` und `work.start` nicht in Regeln, ARCHITECTURE Nr. 93; §6) · 14.12.2026 (#269 B-142 P4.2: `report.run`, `file.attach`, `file.detach` und Anhänge an `mail` nicht in Regeln, ARCHITECTURE Nr. 92; §6) · 13.12.2026 (#268 B-142 P4.1 umgesetzt: Aktion „E-Mail an …“ (`mail`) nach dem Speichern, Formular „Wenn … und … dann“ in eingeklappten Teilen wie „Ablauf“, ARCHITECTURE Nr. 91, EdElling/SAFT-XT-planung#268; §6, §10.1) · 12.12.2026 (#251 B-142 P3.2 umgesetzt: Befehl `process.start` in der Phase nachher mit Baustein „Prozess starten“ im Formular, Meldung des Knopfs mit Grund, ARCHITECTURE Nr. 87, EdElling/SAFT-XT-planung#251; §6, §10.1) · 12.12.2026 (#241 B-261 umgesetzt: „Wenn … und … dann“ nutzt die Bausteine je Blockart, die es mit dem Formular „Ablauf“ der Läufe teilt, ohne Änderung für Anwender, ARCHITECTURE Nr. 84, EdElling/SAFT-XT-planung#241; §10.1) · 12.12.2026 (#180 B-225 umgesetzt: Freigabe einer Regel gleich nach Änderungen an Rollen, Rechten, Konten, Apps und Datenmodell geprüft, ARCHITECTURE Nr. 83, EdElling/SAFT-XT-planung#180; §7.4) · 12.12.2026 (B-142 P2.4 umgesetzt: Knopf einer Regel mit Auslöser `manual` und persönliche Regel „Nachricht an mich“, ARCHITECTURE Nr. 82, EdElling/SAFT-XT-planung#242; §4.1, §10.1, §10.2) · 11.12.2026 (#236 B-258 umgesetzt: Assistent auf der Seite einer Regel, ARCHITECTURE Nr. 81, EdElling/SAFT-XT-planung#236; §10.2) · 11.12.2026 (B-142 P2.3 umgesetzt: Formular „Wenn … und … dann“, letzte Ausführungen, Protokoll ausführlich, Import-Schalter, Pflichtfelder nach den Regeln, ARCHITECTURE Nr. 80, EdElling/SAFT-XT-planung#239; Hinweise in §4.1, §5, §7.5, §7.6, §10.1) · 11.12.2026 (B-142 P2.2 umgesetzt: Regeln nachher mit Befehlen, Ketten, Regelgraph, Probelauf, ARCHITECTURE Nr. 79, EdElling/SAFT-XT-planung#237; Hinweise in §4.2, §6, §7, §10.1) · 11.12.2026 (B-142 P2.1 umgesetzt: Regeln vorher mit `reject` und `set`, ARCHITECTURE Nr. 78, EdElling/SAFT-XT-planung#235; Hinweise in §4, §5, §7) · 04.12.2026 (Teil von [PROCESSES.md](PROCESSES.md), #146; nach dem Review vom selben Tag Beispiel in §9 im Format von PROCESSES.md §6, persönliche Benachrichtigung, Nr. 51) · erster Vorschlag 27.11.2026, §5 nachgeführt 01.12.2026 (B-184) und 03.12.2026 (B-166 E1) · Status: **Teil des Konzepts Prozesse und Befehle**; Läufe (§8), Etappen (§12) und offene Fragen (§13) sind nach PROCESSES.md umgezogen · Backlog: B-142 (EdElling/SAFT-XT-planung#27, ersetzt B-025)

> **Nachgeführt 04.12.2026 (#146):** Aus der Regel-Engine ist eine Prozess-Engine mit Befehlskatalog geworden
> ([PROCESSES.md](PROCESSES.md)). Eine Regel ist darin eine Definition der Art `rule`: sofort beim Speichern, ohne
> Wartepunkte. Dieses Dokument beschreibt nur noch, was für Regeln eigen ist: Auslöser, Phasen vorher und nachher,
> Bedingungsfunktionen, Transaktion, Ketten, Reihenfolge, Protokoll und das Formular „Wenn … dann“. Aktionen der
> Phase nachher sind Befehle des Katalogs (PROCESSES.md §5), Rechte folgen der deklarierten Wirkung (PROCESSES.md
> §5.4, Nr. 49), das Format ist `saft-process/1` (PROCESSES.md §6).

> **Stand P2.1 (11.12.2026, EdElling/SAFT-XT-planung#235, ARCHITECTURE Nr. 78):** Umgesetzt sind Regeln der Phase
> vorher: Auslöser `created`, `updated` (mit `fields`) und `deleted`, Bedingung `when`, Blöcke `reject` und `set`, die
> Funktionen `changed()`, `old()`, `isblank()`, `user()` und `has_role()`, Reihenfolge, Freigabe mit deklarierter
> Wirkung, Protokoll `rule_runs` für Ablehnungen und Fehler und die Liste „Automatisierung › Regeln“ mit JSON-Editor,
> Prüfergebnis und Zusammenfassung. Es folgen P2.2 (Phase nachher mit Befehlen, Ketten, Probelauf, Regelgraph), P2.3
> (Formular „Wenn … dann“, letzte Ausführungen, Import-Schalter) und P2.4 (Auslöser `manual`, persönliche
> Benachrichtigung).

> **Stand P2.2 (11.12.2026, EdElling/SAFT-XT-planung#237, ARCHITECTURE Nr. 79):** Umgesetzt sind Regeln der Phase
> nachher mit Blöcken `command`: `record.create` (auch „nur wenn noch keiner verknüpft ist“), `record.update` auf den
> Haupt-Datensatz oder auf Kinder (mit `where`) und `notify`; Ketten mit Höchsttiefe 5 und Kreiserkennung, `chain_id`
> und `depth` in `rule_runs`, der Regelgraph als Warnung im Prüfer, der Probelauf im Editor, „(durch Regel …)“ im
> Verlauf und die Rücknahme der Folgen mit dem auslösenden Lauf bzw. der Sammeländerung. Es folgen P2.3 und P2.4.

> **Stand P2.3 (11.12.2026, EdElling/SAFT-XT-planung#239, ARCHITECTURE Nr. 80):** Umgesetzt sind das Formular „Wenn …
> und … dann“ als zweiter Weg neben dem JSON (beide ergeben dasselbe Dokument; was das Formular nicht abbilden kann,
> sperrt es), die Vorlage „Feld wechselt auf Wert“, „Letzte Ausführungen“ aus `rule_runs` ohne Werte, „Protokoll
> ausführlich“ mit `executed` und `skipped`, die System-Aufgabe „Regelprotokoll kürzen“, der Import-Schalter „Regeln
> nicht ausführen“ und Pflichtfelder, die eine Regel beim Anlegen setzt, geprüft nach den Regeln. Es folgt P2.4.

> **Stand P2.4 (12.12.2026, EdElling/SAFT-XT-planung#242, ARCHITECTURE Nr. 82):** Umgesetzt sind der Auslöser
> `manual` (Knopf in der Datenzeile und Sammelaktion, eine Transaktion je Klick, Recht je Regel) und die persönliche
> Regel mit der einzigen Aktion „Nachricht an mich“ (ohne Freigabe, nur eigene Felder, nur sichtbare Datensätze, eigene
> Änderungen melden nichts). In Regeln für alle heisst die Aktion `notify` jetzt „Nachricht an …“. Damit ist P2
> abgeschlossen; offen bleiben Rücknahme je Klick, Vorschlag im Modus Daten, Probelauf persönlicher Regeln und
> Nachricht an bestimmte Personen (B-262).

## 1. Ziel

Fachanwender bzw. App-Verantwortliche definieren **Geschäftsregeln über mehrere Tabellen** in der Oberfläche, ohne ein
Plugin zu schreiben. Eine Regel reagiert auf ein **Ereignis** in einer Tabelle, prüft eine **Bedingung** und führt
**Aktionen** aus, auch in anderen Tabellen. Beispiele:

- Wechselt in *Aufträge* der Status auf *bestätigt*, wird in *Lieferungen* ein Datensatz mit Kunde, Adresse und
  Auftrag angelegt.
- Eine *Anmeldung* lässt sich nicht speichern, wenn der Kurs schon voll ist (`count(kurs.anmeldungen) >= kurs.plaetze`).
- Fällt der *Bestand* unter das Minimum, erhält die Rolle *Einkauf* eine Benachrichtigung.
- Wird eine *Rechnung* bezahlt, wechselt der zugehörige *Auftrag* auf *abgeschlossen*.

Vorgaben aus dem Backlog:

- **Vorhandene Lösungen prüfen** (Abschnitt 3).
- **Generisch, aber an die App angepasst:** Tabellen, Felder, Verknüpfungen und Wertelisten kommen aus dem
  Table-Designer. Wer eine Regel bearbeitet, wählt aus und tippt keine Namen ab.
- **Für einen KI-Assistenten gut strukturiert:** Eine Regel ist eine prüfbare JSON-Definition nach einem festen Schema
  und lässt sich in einem Satz lesbar zusammenfassen (Abschnitt 10).

**Nicht Ziel der Regeln:** eigene Formulare und Masken und komplexe Fachlogik (Planung, Optimierung, Anbindungen an
Fremdsysteme) bleiben Aufgabe der Plugins. Lange Abläufe mit Wartezuständen und Genehmigungsschritten sind
**Prozesse** (PROCESSES.md, 04.12.2026); eine Regel kann einen Prozess starten. Regeln sollen die **häufigen,
einfachen 80 %** abdecken, die heute ein Plugin mit `RecordListener` brauchen.

## 2. Was es heute schon gibt

Die Regel-Engine setzt auf Vorhandenem auf und erfindet möglichst wenig neu:

| Baustein | Heute | Bedeutung für Regeln |
|---|---|---|
| Ereignisse an `DynamicRecord` | `RecordSaving`, `RecordSaved`, `RecordDeleting`, `RecordDeleted`. Sie laufen über alle Wege: Datenansicht, Import, Plugin-API (`Saft::table()`) und Aufgaben. | **Auslöser** für Regeln. Plugins hören schon darauf (`RecordListener`). |
| Formelsprache (`Formula\Parser`) | `round(menge * preis, 2)`, `if(typ = 'Ausgabe', -betrag, betrag)`, `and`/`or`, Vergleiche, Pfad `kunde.land`, Summen über Kind-Datensätze `sum(positionen.betrag)`, Textfunktionen, Formelfunktionen aus Plugins. Die Formel wird in einen **JSON-Baum** gelesen und geprüft (`FormulaCheck`). | **Bedingungen und Werte** von Regeln. Diese Sprache kennen Anwender bereits aus den Tabellenformeln. |
| Feldregeln, Tabellenregeln (`TableRule`) | Prüfungen innerhalb **eines** Datensatzes, z. B. „Ende ≥ Beginn“. | Bleiben, wie sie sind. Regeln decken nur ab, was darüber hinausgeht. |
| „Wert übernehmen aus“, fortlaufende Nummer, berechnete Felder | Werte im **selben** Datensatz, beim Anlegen oder Speichern | Bleiben. Regeln ergänzen sie um Werte, die in **andere** Tabellen geschrieben werden. |
| Ablehnen mit Meldung (`RecordRejected`) | Plugin lehnt eine Speicherung ab, SAFT zeigt die Meldung an | Gleiche Anzeige für die Aktion „Speichern verhindern“ |
| Geplante Aufgaben (`TaskType`, `TaskRunner`) | Zeitgesteuerte Aufgaben mit Laufprotokoll | Zeitplan für Läufe und Prozesse (PROCESSES.md §8.5, §7.3) |
| App-Definition `saft-app/1`, stabile Schlüssel | Export, Installieren und Aktualisieren je App | Regeln werden Teil der App-Definition |
| Änderungsprotokoll (`LogsActivity`) | Feldgenau mit `causer` | Änderungen durch Regeln sind als solche erkennbar |

## 3. Vorhandene Lösungen und Bibliotheken

Diese Tabelle betrifft Ausdruckssprachen und kleine Regelparser. Prozess-Engines (Durable Workflow, BPMN in PHP,
`symfony/workflow` als Engine) und MCP sind in PROCESSES.md §4 geprüft (04.12.2026).

| Kandidat | Was es ist | Bewertung |
|---|---|---|
| **Eigene Formelsprache** (vorhanden) | Parser, JSON-Baum, Prüfung gegen das Datenmodell, Pfade, Aggregate, Plugin-Funktionen; wird in PHP ausgewertet und ist damit unabhängig vom Datenbanksystem | **Empfohlen für Bedingungen und Werte.** Es gibt nur eine Syntax für Anwender und die KI, und sie ist an Tabellen und Felder gebunden. Es fehlen wenige Funktionen: `changed()`, `old()` und eine Benutzer- oder Rollenabfrage (Abschnitt 5). |
| `symfony/expression-language` | Ausgereifte Ausdruckssprache mit Caching und eigenen Funktionen | Technisch gut, aber es wäre **eine zweite Syntax** neben den Formeln (`a and b`, `a.b` greift auf Objekte zu). Für die Sicherheit müssten die verfügbaren Variablen genau abgegrenzt werden. Kein Mehrwert gegenüber der eigenen Sprache, darum nicht empfohlen. |
| JSON Logic (`jwadhams/json-logic-php`) | Regeln als reines JSON, z. B. `{">":[{"var":"betrag"},100]}` | Für Maschinen ideal, für Menschen schwer lesbar. Unser Parser erzeugt bereits einen JSON-Baum und liefert damit denselben Vorteil, darum nicht nötig. Das Paket wird zudem nur wenig gepflegt. |
| `hoa/ruler`, `nicoswd/php-rule-parser` | Kleine Regelparser | `hoa` wird nicht mehr gepflegt; beide bieten weniger als die eigene Sprache. Verworfen. |
| `symfony/workflow` | Zustandsautomaten (Status mit erlaubten Übergängen), Ereignisse bei Übergängen | Interessant für ein späteres **Statusmodell** („von *offen* nur nach *bestätigt* oder *storniert*“). Das ist eine Regel-Art für sich und keine Grundlage der Engine. Entschieden 04.12.2026: nicht Teil von B-142 (PROCESSES.md Frage 3). |
| Business-Rule-Engines (Drools, DMN-Engines), BPMN-Engines (Camunda, Zeebe) | Java-Dienste, sehr mächtig | Sie brauchen einen eigenen Dienst und laufen nicht auf einem Webspace wie Strato. Für die Zielgruppe überdimensioniert. Verworfen. |
| Automatisierungsdienste (n8n, Node-RED, Zapier) | Externe Abläufe über Webhooks und APIs | Ausserhalb von SAFT: keine Transaktion, Rechte und Protokoll fehlen. Später über Webhooks anbindbar (B-060), nicht als Kern. |
| Laravel-Pakete für Workflows bzw. Automatisierung | Meist an feste Models gebunden, oft ohne Pflege | Passen nicht zu dynamischen Tabellen. Verworfen. |

**Empfehlung:** Wir bauen eine **schlanke, eigene Engine** auf den vorhandenen Ereignissen und der vorhandenen
Formelsprache. Eine externe Bibliothek würde vor allem eine zweite Syntax mitbringen. Den eigentlichen Aufwand machen
das Zusammenspiel mit Transaktion, Rechten, Protokoll und Apps sowie die Bedienung aus, und dabei hilft keine der
Bibliotheken.

## 4. Aufbau einer Regel

Eine Regel ist eine Prozessdefinition der Art `rule` (PROCESSES.md §6). Sie gehört zu einer **App** und einer
**Grundtabelle** und hat:

1. **Auslöser:** wann sie läuft (Abschnitt 4.1).
2. **Bedingung** (optional): eine Formel, die wahr oder falsch ergibt.
3. **Aktionen:** eine oder mehrere, nacheinander (Abschnitt 6); nachher sind es Befehle des Katalogs.
4. **Verwaltung:** Name, Beschreibung, aktiv ja oder nein, Reihenfolge, stabiler Schlüssel.

### 4.1 Auslöser

| Auslöser | Bedeutung |
|---|---|
| `created` | Datensatz angelegt |
| `updated` | Datensatz geändert, optional nur bei Änderung bestimmter Felder (`fields: ["status"]`) |
| `deleted` | Datensatz gelöscht (in den Papierkorb) |
| `scheduled` | entfällt als Auslöser einer Regel (04.12.2026): Zeitgesteuertes über viele Datensätze ist ein Lauf mit Zeitplan (PROCESSES.md §8.5) |
| `manual` | Knopf in der Datenzeile bzw. Sammelaktion für die ausgewählten Datensätze, z. B. „Lieferung erzeugen“. **Umgesetzt mit P2.4** (Frage 40 entschieden: eine Regel ohne Speichern): steht allein, ohne `fields`, Phase nachher, `when` ist die Voraussetzung je Datensatz; ein Klick ist eine Transaktion, alles oder nichts. Für eine selbst gesuchte Menge mit Parametern und Vorschau gibt es den **Lauf** (PROCESSES.md §8). |

**Umgesetzt mit P2.1:** `created`, `updated` und `deleted`. Mit `fields` läuft eine Regel bei `updated` nur, wenn
sich eines der genannten Felder ändert; beim Anlegen und Löschen gilt `fields` nicht.

Der häufigste Fall heisst „**Feld wechselt auf Wert**“. Dafür gibt es keinen eigenen Auslöser: Er wird mit `updated`
(bzw. `created`) und der Bedingung `changed(status) and status = 'bestätigt'` umgesetzt. Die Oberfläche bietet ihn als
Vorlage an. **Umgesetzt mit P2.3:** Aktion „Feld wechselt auf Wert“ an der Bedingung im Formular; sie setzt die
Bedingung, ergänzt die Ereignisse `created` und `updated` und das Feld unter `fields`.

**Persönliche Benachrichtigung** (entschieden 04.12.2026, ARCHITECTURE Nr. 51, frühestens P2): Regeln legt die
Verwaltung der App an, weil eine Regel bei jedem Speichern jeder Person wirkt; aus dem Modus Daten des Assistenten
entsteht eine Regel nur als Antrag (PROCESSES.md §11). Die eine Ausnahme ist eine eng begrenzte Form für
Anwenderinnen: Auslöser (angelegt, geändert), Bedingung und als einzige Aktion „mich benachrichtigen“ („Melde mir,
wenn ein Bestand unter das Minimum fällt“). Sie hat eine Eigentümerin, ändert keine Daten, läuft nur in der Phase
nachher und meldet nur Datensätze, die die Eigentümerin nach ihren Zeilenrechten sehen darf; die Bedingung liest
darum mit `scope: person` der Eigentümerin, nicht der auslösenden Person. Sie braucht das Recht *Eigene
Automatisierungen* der App.

**Umgesetzt mit P2.4 (12.12.2026, ARCHITECTURE Nr. 82)** als **persönliche Regel** mit der Aktion **„Nachricht an
mich“** (Knopf „Persönliche Regel …“ in der Liste der Regeln): ohne Freigabe, gilt sofort; Bedingung und Platzhalter
nur mit Feldern des Datensatzes selbst; eigene Änderungen der Eigentümerin melden nichts; höchstens 5 einzelne
Meldungen je Regel, dann eine Sammelmeldung; höchstens 20 je Person und App. Ohne Recht, Sicht auf die Tabelle oder
aktives Konto ruht sie, auch im Papierkorb; gelöscht wird sie erst mit dem endgültigen Löschen des Kontos (Stand
31.12.2026, B-308, Nr. 116). Erinnerungen nach Datum („eine Woche vor dem Soll-Termin“)
sind keine Regel, weil eine Regel nur beim Speichern wirkt, sondern ein persönlicher Lauf mit Zeitplan.

### 4.2 Zeitpunkt: vorher oder nachher

| Phase | Läuft | Erlaubte Aktionen |
|---|---|---|
| **vor dem Speichern** (`before`) | in `RecordSaving` bzw. `RecordDeleting`, nach Vorgaben, „Wert übernehmen“ und fortlaufenden Nummern, vor den Formeln | Felder **dieses** Datensatzes setzen, Speichern bzw. Löschen **verhindern** |
| **nach dem Speichern** (`after`) | in `RecordSaved` bzw. `RecordDeleted`, nach SAFTs eigenen Nacharbeiten (Summen nachführen, Dateien) | Datensätze in anderen Tabellen anlegen oder ändern, benachrichtigen, später Dokument und Webhook |

**Umgesetzt mit P2.2:** Regeln nachher laufen im Writer nach den Summen und dem Abgleich der Dateien und vor
`RecordSaved` (beim Löschen vor `RecordDeleted`, nicht beim endgültigen Löschen); sie haben nur Blöcke `command`.

Durch diese Trennung kann eine Prüfung nie eine halbe Änderung zurücklassen. Folgeaktionen sehen zudem den fertig
gespeicherten Datensatz mit Schlüssel und berechneten Werten.

## 5. Bedingungen und Werte: die Formelsprache

Bedingungen und Werte in Aktionen sind **Formeln der Tabellenformeln**, ausgewertet für den auslösenden Datensatz:

- Felder: `status`, `betrag`
- Verknüpfte Datensätze (Master): `kunde.land`, `kurs.plaetze`
- Kind-Datensätze: `count(anmeldungen)`, `sum(positionen.betrag)`
- Logik: `and`, `or`, `if(…)`, Vergleiche, `contains()` usw.
- Text: `=` und `<>` vergleichen in Bedingungen ohne Unterscheidung von Gross- und Kleinschreibung, wie im
  Zeilenrecht und in der Auswahl eines Laufs (ARCHITECTURE Nr. 52)

**Neu für Regeln** (nur im Regelkontext gültig, `FormulaCheck` lehnt sie sonst ab):

| Funktion | Bedeutung |
|---|---|
| `changed(feld)` | Das Feld wurde bei diesem Speichern geändert (beim Anlegen: ist gefüllt) |
| `old(feld)` | Wert vor der Änderung (beim Anlegen leer) |
| `today()`, `now()` | Datum bzw. Zeitpunkt. Seit B-184 (01.12.2026) gibt es `today()` und `days_between(a, b)` in Auswertungen und Sammeländerungen, `days_between` auch in berechneten Feldern (FORMULA_SPEC Abschnitt 14); im Regelkontext gilt `today()` beim Auslösen. `now()` und `add_days(datum, n)` (auch für Fälligkeiten in Läufen) kommen mit B-167. |
| `param(name)` | Parameter eines Laufs bzw. Prozesses, z. B. `param(stichtag)` (nicht in Regeln, PROCESSES.md §6.3) |
| `user()`, `has_role('Einkauf')` | Wer die Änderung auslöst, für Regeln wie „nur Einkauf darf auf *bestellt* setzen“. **Entschieden 04.12.2026:** eine Umsetzung für Zeilenrechte und Regeln, gemeinsam mit B-020 Z4 (#142): `user()` gibt es im Zeilenrecht schon (Z2), `has_role()` und `me('tabelle')` kommen mit Z4 in den `FormulaAnalyzer` und gelten in den Kontextarten `RowAccess`, `Rule` und `Process`. Ohne Person (Zeitplan, Fortsetzung eines Prozesses ohne menschlichen Schritt) ist `user()` leer und `has_role()` falsch, wie in B-198 (#140). Kommt Z4 nach P2, bringt P2 `has_role()` mit und Z4 übernimmt es. |

**Pflichtfelder (11.12.2026):** Ein Pflichtfeld verlangt das Formular vor dem Speichern, `set` kommt dort nicht zum
Zug; der Prüfer warnt (`rules.required_set`). **Umgesetzt mit P2.3 (Nr. 80):** Setzt eine aktive Regel ein Pflichtfeld
beim Anlegen, verlangt das Formular es nicht vorab (Hinweis „Setzt die Regel … beim Speichern“), Import, Befehle und
Plugin-API behandeln es wie vorbelegt, und der Schreibweg lehnt nach den Regeln mit `rules.required` ab, wenn es leer
bleibt. Der Prüfer warnt nur noch, wenn die Regel beim Anlegen nicht läuft (`rules.required_set`) oder eine Bedingung
das Setzen auslassen kann (`rules.required_set_condition`).

**Umgesetzt mit P2.1 (11.12.2026, Nr. 78):** `changed(feld)` und `old(feld)` wie oben, beim Löschen ist `changed()`
falsch; dazu `isblank(feld)` für ein Feld dieses Datensatzes. `user()` ist die schreibende Person, Benutzer-Felder
vergleichen sich mit ihr (`verantwortlich = user()`). `has_role('Name')` nennt eine Rolle der App beim Namen, ohne
Gross-/Kleinschreibung; eine unbekannte Rolle lehnt der Prüfer ab. `today()` und `now()` gelten beim Speichern. Hat
die Tabelle Regeln, rechnet SAFT die berechneten Felder vorab, damit Bedingungen aktuelle Werte sehen und `changed()`
auch für berechnete Felder gilt (PROCESSES.md Frage 28). In P2.1 liest eine Regel keine Tabellen anderer Apps.

Felder des Haupt-Datensatzes (`kunde.land`) gibt es seit B-166 E1 in berechneten Feldern (FORMULA_SPEC §15); Regeln
übernehmen dieselbe Schreibweise. Mehrere Ebenen (`auftrag.kunde.land`) gibt es bewusst nicht (Frage 4, entschieden
03.12.2026): Der Wert wird in der Zwischentabelle als berechnetes Feld bereitgestellt (`kunde_land = kunde.land`) und
von dort gelesen (`auftrag.kunde_land`).

## 6. Aktionen

Jede Aktion ist ein **Typ mit festen Parametern**. Es gibt keinen frei programmierbaren Code. Werte sind immer Formeln
(Abschnitt 5). **Nachgeführt 04.12.2026:** `reject` und `set` sind Eigenheiten der Phase vorher und gibt es nur in
Regeln. Alle Aktionen der Phase nachher sind **Befehle des Katalogs** (PROCESSES.md §5.2): `create` → `record.create`,
`update` → `record.update` bzw. `record.update_where`, `notify`, `document` → `document.generate`, `webhook`, `plugin`
→ Befehle aus Plugins; neu `process.start` (startet einen Prozess nach dem Commit, PROCESSES.md §9). Die Tabelle
unten bleibt als Beispiel der Parameter.

| Typ | Phase | Parameter | Beispiel |
|---|---|---|---|
| `reject` | before | Meldung je Sprache | „Der Kurs ist voll ({{kurs.plaetze}} Plätze).“ |
| `set` | before | Feld ← Formel (mehrere) | `erledigt_am ← today()` |
| `create` | after | Zieltabelle, Feld ← Formel (mehrere), optional „nur wenn noch keiner verknüpft ist“ | *Lieferungen*: `auftrag ← id`, `adresse ← kunde.adresse`, `status ← 'offen'` |
| `update` | after | Ziel: **Master** über ein Verknüpfungsfeld (`auftrag`) oder **Kinder** über eine Verknüpfung (`positionen`, optional gefiltert), Feld ← Formel | Master `auftrag`: `status ← 'abgeschlossen'` |
| `notify` | after | Empfänger (Personen, Rollen, Benutzer aus einem Feld), Text mit Platzhaltern, Glocke und optional E-Mail | Rolle *Einkauf*: „Bestand {{artikel.name}} unter Minimum“ |
| `document` | after | Dokumentvorlage, Ablage im Dateifeld (B-124) | Rechnung erzeugen, sobald der Status *fakturiert* ist (P4) |
| `webhook` | after | Adresse, Inhalt (B-060) | später |
| `plugin` | before/after | Aktion, die ein Plugin bereitstellt (Plugin-API, Minor) | Erweiterungspunkt für Fälle, die der Katalog nicht abdeckt (P7) |

Absichtlich **nicht** in Regeln: Datensätze löschen (in P2; in Läufen und Prozessen ist `record.delete` mit Papierkorb
und Rücknahme möglich) und Schleifen über beliebige Abfragen. Schleifen gibt es in Regeln nur über „Kinder über eine
Verknüpfung“; eine Menge verarbeitet ein Lauf.

**Umgesetzt mit P2.2** (Format in §9 bzw. `RuleFormat`): `record.create` mit `unless_linked: <verknüpfung>` (setzt
die Verknüpfung auf diesen Datensatz und legt nur an, wenn noch keiner auf ihn zeigt), `record.update` mit `record`
(Haupt-Datensatz über ein Verknüpfungsfeld) oder `children`, `via` und optional `where` (Kinder, intern
`record.update_where`, höchstens `commands.set_max` Datensätze) und `notify` an `starter`, eine Rolle oder ein
Benutzer-Feld. Werte rechnen im Kontext des auslösenden Datensatzes. `document`, `webhook`, `plugin` und
`process.start` folgen später.

**Umgesetzt mit P3.2** (12.12.2026, #251, Nr. 87): `process.start` mit `process` (Schlüssel eines freigegebenen
Prozesses derselben App, der mit `trigger.on: record` an der Tabelle der Regel hängt) und optional `params` (Name →
Formel über dem auslösenden Datensatz). Der Datensatz geht als `@record` mit; gestartet wird nach dem Commit, im
Probelauf nicht. Läuft für den Datensatz schon eine Instanz, startet keine zweite; ein nicht aktiver Prozess wird
übersprungen. Nicht beim Löschen und nicht in persönlichen Regeln. Die Wirkung nennt
`{ "command": "process.start", "process": "<schlüssel>" }`. Im Formular „Wenn … und … dann“ ist es die Aktion
**Prozess starten**; der Assistent für Regeln schlägt sie nicht vor. Der Knopf einer Regel (`manual`) zeigt, wenn er
für keinen Datensatz lief, statt der Erfolgsmeldung den Grund: die Beschreibung der Regel, ohne Beschreibung die
Bedingung im Wortlaut.

**Umgesetzt mit P4.1** (13.12.2026, #268, Nr. 91): `mail` in der Phase nachher, Empfänger wie `notify` (`starter` ist
die Person, die gespeichert hat, `role`, `user` als Feld vom Typ Person) und `address` (Text mit Platzhaltern, auch über
eine Verknüpfung, z. B. `{{kontaktperson.email}}`), Betreff Pflicht, Text, `reply_to`. Versandt nach dem Commit, beim
Zurückrollen nicht; ein Fehlschlag danach geht als Meldung an die Person, die gespeichert hat. Wirkung
`{ "command": "mail" }`, wer freigibt, braucht *E-Mails: versenden*. Nicht in persönlichen Regeln. Im Formular die
Aktion **E-Mail an …** mit „Adresse aus Feld“; die Zusammenfassung nennt sie heikel (PROCESSES.md §5.1).

**Nicht in Regeln (P4.2, 14.12.2026, #269, Nr. 92):** `report.run`, `file.attach` und `file.detach` sowie Anhänge an
`mail` (`attach`). Die Datei einer Auswertung liegt im Ordner einer Instanz, und eine Regel hat keine; Dateien beim
Speichern umzuhängen bringt wenig. Der Prüfer der Regeln kennt die Befehle nicht und lehnt sie ab. Dafür gibt es Läufe
und Prozesse, auch einen Lauf ohne Auswahl, der nur eine Auswertung per E-Mail verschickt.

**Nicht in Regeln (P4.3, 14.12.2026, #270, Nr. 93):** `export.start`, `import.start` und `work.start`. Eine Regel läuft
im Schreibweg eines einzelnen Datensatzes und hat keine Instanz, die auf eine Arbeit warten oder ihr Ergebnis halten
könnte; ein Import aus einer Regel wäre zudem eine Kette ohne Grenze. Der Prüfer der Regeln lehnt die Befehle ab.
Startet eine Regel einen Prozess (`process.start`), darf dieser exportieren, importieren und Arbeiten starten.

**Nicht in Regeln (P4.4, 14.12.2026, #272, Nr. 94):** `report.create`, `report.update`, `report.delete`, `menu.create`
und `menu.update`. Sie ändern die Gestalt der App (Wirkung `structure`), gelten nur im Modus Gestalten über die
Freigabe (Nr. 51) und hätten beim Speichern eines einzelnen Datensatzes keinen Platz. Der Prüfer der Regeln lehnt sie
ab; ein Prozess, den eine Regel startet, darf sie mit seiner Freigabe nutzen.

**Umgesetzt mit B-262** (16.12.2026, #243, Nr. 105): Empfänger **bestimmte Personen** bei `notify`, `mail` und
`task.create` (auch in Läufen und Prozessen, dort zusätzlich bei `human`): `to.users` als Liste von Personen-IDs,
höchstens 20, zusammen mit `starter`, `role` und `user` (Vereinigung). Wählbar und beim Versand berücksichtigt sind
aktive Mitglieder der App mit Leserecht auf die Grundtabelle (`FixedRecipients`, `PersonChoices`); die Zeilenrechte prüft seit B-291 der Versand (siehe unten). Eine weggefallene Person ist ein Hinweis der
Prüfung, kein Fehler, und entfällt still; die Freigabe bleibt gültig. Bleibt bei `mail` oder `task.create` niemand,
scheiterte der Befehl wie bei einer leeren Rolle (seit B-307 nicht mehr, siehe unten). Im Formular „Bestimmte Personen“ (Mehrfachauswahl mit Suche), die
Zusammenfassung nennt die Namen. Der Assistent für Regeln setzt keine Personen (Datenstufe 0); persönliche Regeln
bleiben bei `owner`. Im App-Paket reisen die Personen nicht mit.

**Umgesetzt mit B-291** (30.12.2026, #291, Nr. 113): Eine Mitteilung oder E-Mail geht nur an Personen, die den
auslösenden Datensatz sehen (Leserecht und Zeilenrechte, `RecipientSight`), gleich welche Empfängerart. Bleibt mangels
Sicht niemand, entfällt sie, und das Speichern gelingt. Eine Aufgabe entsteht immer, die Glocke läutet nur bei
Zugewiesenen mit Sicht, sonst bei der Verwaltung der Prozesse. Adressen sind nicht prüfbar. Den Probelauf ergänzt eine
Zeile mit der Zahl der Ausgelassenen.

**Umgesetzt mit B-292** (31.12.2026, #292, Nr. 114): Der Reiter „Verwendet in“ am Benutzer nennt die Regeln, Läufe und
Prozesse, die die Person fest als Empfänger nennen. Vor dem Deaktivieren, Löschen und Entfernen aus einer Rolle weist SAFT
darauf hin, auch darauf, dass danach kein Empfänger bleibt.

**Umgesetzt mit B-307** (31.12.2026, #311, Nr. 115): Bleibt niemand (weggefallene Personen, leere Rolle, leeres
Personen- oder Adressfeld), entfallen `notify` und `mail`, und das Speichern gelingt; `task.create` legt die Aufgabe
trotzdem an. Die Verwaltung der Prozesse erfährt es über die Glocke, bei `notify` und `mail` nur bei weggefallenen Personen
oder leerer Rolle und je Aktion höchstens einmal in 24 Stunden. Eine ungültige Adresse bleibt ein Fehler.

Die Platzhalter in Texten nutzen dieselbe Mustache-Schreibweise wie die Dokumentvorlagen (`{{feld}}`, `{{kunde.name}}`).

## 7. Ausführung

### 7.1 Transaktion

Speichern und **alle** Regeln vorher und nachher laufen in **einer Transaktion** des `RecordWriter` auf beiden
Verbindungen (ARCHITECTURE Nr. 10). Scheitert eine Aktion (Regelverstoss, Prüfregel der Zieltabelle,
Datenbankfehler), wird die **ganze Änderung zurückgerollt** und die Meldung wie bei `RecordRejected` angezeigt, mit
dem Namen der Regel. Seit Nr. 11 öffnet der Writer diese Transaktion für jeden Speicherweg; die Engine braucht dafür
nichts Eigenes.

Benachrichtigungen, E-Mails und Webhooks gehen erst **nach dem Commit** hinaus (`afterCommit` bzw. Warteschlange).
Wird die Änderung zurückgerollt, entsteht also keine Benachrichtigung.

### 7.2 Ketten und Endlosschleifen

Aktionen speichern Datensätze und lösen damit wieder Regeln aus. Das ist gewollt (Kette Auftrag → Lieferung →
Benachrichtigung). Damit daraus keine Endlosschleife wird, gilt:

- **Höchsttiefe** der Kette, z. B. 5 Ebenen. Darüber hinaus bricht die Engine ab und rollt die ganze Änderung zurück.
- **Kreis-Erkennung:** Dieselbe Regel für denselben Datensatz läuft in einer Kette nur einmal.
- Beim Speichern einer Regel prüft der **Regelgraph**, ob Regeln sich gegenseitig auslösen können (A schreibt in
  Tabelle T, B hört auf T, B schreibt in die Grundtabelle von A), und zeigt einen Hinweis. Verboten wird das nicht,
  weil es fachlich sinnvoll sein kann.

**Umgesetzt mit P2.2:** Höchsttiefe fest 5 (`config/commands.php`, `rule_chain_max_depth`); darüber bricht die Engine
mit „Die Kette der Regeln ist … tiefer als 5 Ebenen“ ab und rollt zurück. Die Kreiserkennung zählt Regel und
Datensatz je äusserstem Schreibvorgang. Der Regelgraph ist eine Warnung im Prüfergebnis über die aktiven,
freigegebenen Regeln nachher der App.

### 7.3 Reihenfolge

Je Tabelle und Phase laufen Regeln in einer festen **Reihenfolge** (Sortierfeld, dann Schlüssel). **Umgesetzt mit
P2.1:** Ein Wert, den `set` setzt, sehen spätere Blöcke und Regeln; vorher-Regeln laufen nach Vorgaben, „Übernehmen
aus“ und Nummern. Regeln laufen **vor
den Listenern der Plugins**: Ein Plugin sieht damit die Werte, die eine Regel gesetzt hat, und kann sie noch ablehnen.

### 7.4 Rechte

**Nachgeführt 04.12.2026 (Frage 2 entschieden, Nr. 49):**

- **Regeln verwalten:** Recht *Prozesse: verwalten* je App (PROCESSES.md Frage 7; Zuschnitt mit #77).
- **Ausführen:** Aktionen laufen im Namen der auslösenden Person (`causer`), geprüft aber gegen die **deklarierte
  Wirkung** der freigegebenen Definition, nicht gegen deren Tabellenrechte (PROCESSES.md §5.4). So braucht nicht jede
  Person im Verkauf Schreibrechte auf *Lieferungen*, und doch läuft nichts pauschal ohne Prüfung: Wer freigibt, muss
  die deklarierten Rechte selbst haben. **Prüfregeln** (Pflicht, Feldregeln, Tabellenregeln, Plugins) der
  Zieltabelle gelten immer.
- **Zeilenrechte:** Bedingungen lesen verknüpfte und Kind-Datensätze ohne die Zeilenrechte der auslösenden Person
  (sonst wäre `count(kurs.anmeldungen)` je Person verschieden), aber nur auf den deklarierten Tabellen; die
  Lesestelle steht mit `scope: system` und Begründung in `read-sites.json` (Nr. 37). Meldungen von `reject` zeigen nur
  Platzhalter, die die Definition nennt; wer sie freigibt, verantwortet, was sie zeigen.
- **Grenzen zwischen Apps:** Bedingungen dürfen **freigegebene** Tabellen anderer Apps lesen (wie Auswertungen).
  Aktionen schreiben nur in Tabellen der **eigenen** App, weil Freigaben nur lesend gelten.
- **Angebundene (externe) Tabellen:** Sie sind nur lesbar und damit kein Ziel. Als Auslöser zählen nur Änderungen über
  SAFT, Änderungen direkt in der fremden Datenbank lösen keine Regel aus.
- **Freigabe ungültig** (umgesetzt 12.12.2026, B-225, ARCHITECTURE Nr. 83): Verliert die Person, die freigegeben
  hat, ein Recht der Wirkung oder ihr Konto, wird die App deaktiviert oder passt die Regel nicht mehr zum Datenmodell,
  prüft SAFT das gleich nach der Änderung. Die Regel wird inaktiv und läuft beim Speichern nicht mehr; „Letzte
  Ausführungen“ zeigt eine Zeile „Abgeschaltet“ mit dem Grund, die Verwaltung der App bekommt eine Mitteilung mit Link.
  Wirksam wird sie erst nach neuer Freigabe. Persönliche Regeln haben keine Freigabe und ruhen wie bisher (§4.1).

### 7.5 Protokoll

- Im **Änderungsprotokoll** bleibt `causer` die auslösende Person. Zusätzlich steht in den Eigenschaften
  `via: process` (die eine Herkunft für Regeln, Läufe und Prozesse, Nr. 47), dazu Art `rule`, Schlüssel und Version
  der Regel. Die Oberfläche zeigt dann „durch Regel *Lieferung anlegen*“. **Umgesetzt mit P2.2:** „(durch Regel
  „Name“)“ im Verlauf; die Folgen erben `run` des auslösenden Schreibvorgangs, die Rücknahme eines Laufs oder einer
  Sammeländerung nimmt sie mit und führt selbst keine Regeln aus (PROCESSES.md Frage 27). Mitteilungen lassen sich
  nicht zurücknehmen.
- Ein **Regelprotokoll** (`rule_runs`, eine Regel hat keine Instanzzeile, PROCESSES.md §7.2) hält je Ausführung fest: Regel, Datensatz, Ergebnis (ausgeführt, Bedingung
  falsch, abgelehnt, Fehler), Kette und Dauer. Es lässt sich nach Wochen kürzen, wie die Läufe der Aufgaben
  (geplante System-Aufgabe). Erfolgreiche Läufe werden nur bei eingeschaltetem „Protokoll ausführlich“ festgehalten,
  damit Massenimporte die Tabelle nicht füllen. **Umgesetzt mit P2.1:** nur „abgelehnt“ und „Fehler“; die Zeilen
  stehen auch dann, wenn die Änderung zurückgerollt wurde, nicht aber nach einem Probelauf. Seit P2.2 mit `chain_id` und `depth`.
  **Umgesetzt mit P2.3:** Schalter „Protokoll ausführlich“ je Regel (`log_verbose`) schreibt auch „ausgeführt“ und
  „Bedingung falsch“; „Letzte Ausführungen“ auf der Seite der Regel zeigt Ergebnis, Datensatz, Person, Zeit und Kette,
  nie Werte; die System-Aufgabe „Regelprotokoll kürzen“ löscht täglich Einträge älter als 30 Tage.

### 7.6 Import, Sammeländerung, Demo-Daten

- **Import** und **Sammeländerung** (B-133): Regeln laufen wie bei jeder Änderung. Im Import-Dialog gibt es für
  Administratoren einen Schalter „Regeln nicht ausführen“, z. B. für eine Übernahme von Altdaten.
- **Demo-Daten** setzen Regeln still, so wie heute die Plugin-Ereignisse (`withoutPluginEvents`). **Umgesetzt mit
  P2.1:** `WriteOptions::withoutRules()`; Demo-Daten, Neuberechnung und Nummernkreise führen nie Regeln aus. Import
  und Sammeländerung führen Regeln aus; der Schalter im Import kam mit P2.3: sichtbar, wenn
  die Tabelle aktive Regeln hat und die Person *Prozesse: verwalten* der App hat; Pflichtfelder gelten dann wie ohne
  Regel.

## 8. Läufe (Verarbeitungsläufe)

**Umgezogen 04.12.2026** nach [PROCESSES.md §8](PROCESSES.md#8-läufe-die-prozessvorlage-für-mengen): Ein Lauf ist
dort ein Prozess der Art `run`. Die Unterabschnitte haben dieselben Nummern behalten, Verweise wie „RULES.md §8.7“
gelten für PROCESSES.md §8.7:

| Hier bis 03.12.2026 | Jetzt |
|---|---|
| 8.1 Unterschied zur Regel | PROCESSES.md §8.1 |
| 8.2 Aufbau eines Laufs | PROCESSES.md §8.2 |
| 8.3 Gruppieren (`create_each`, `@name`) | PROCESSES.md §8.3 |
| 8.4 Kein Doppelverarbeiten | PROCESSES.md §8.4 |
| 8.5 Rechte, Bedienung, Zeitplan | PROCESSES.md §8.5 |
| 8.6 Voraussetzungen und Grenzen | PROCESSES.md §8.6 |
| 8.7 Vorgaben aus dem KI-Review (Definition statt ID, Kopf je Kennung, `DescribesParameters`) | PROCESSES.md §8.7, §7.6 |

## 9. Datenmodell und Format

**Nachgeführt 04.12.2026:** Regeln liegen in `process_definitions` mit Art `rule` und Versionen in
`process_versions` (PROCESSES.md §7.2); eine eigene Tabelle `rules` gibt es nicht. Für Regeln eigen sind die
Grundtabelle (`custom_table_id`, für die schnelle Suche je Tabelle und Phase) und die Reihenfolge (`sort_order`).

Tabelle `rule_runs`: `process_definition_id`, `version`, `table`, `record_key`, `trigger`, `outcome`, `message`, `chain_id`, `depth`,
`duration_ms`, `user_id`, `created_at`.

**Format** (Beispiel; seit 04.12.2026 `saft-process/1` mit `kind: rule`, vorher `saft-rule/1`, nichts davon gebaut;
Aufbau wie PROCESSES.md §6). Felder stehen hier mit ihrem Namen. In der App-Definition werden sie wie bei den
Auswertungen über stabile Schlüssel aufgelöst.

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "lieferung-anlegen",
  "trigger": { "on": "record", "table": "auftraege", "events": ["updated"], "fields": ["status"],
               "when": "changed(status) and status = 'bestätigt'" },
  "phase": "after",
  "effect": [
    { "command": "record.create", "table": "lieferungen" },
    { "command": "notify" }
  ],
  "steps": [
    { "block": "command", "command": "record.create", "table": "lieferungen", "unless_linked": "auftrag",
      "values": { "auftrag": "id", "kunde": "kunde", "adresse": "kunde.adresse", "status": "'offen'" } },
    { "block": "command", "command": "notify", "role": "Versand",
      "text": { "de": "Neuer Auftrag {{nummer}} für {{kunde.name}} bereit zur Lieferung" } }
  ]
}
```

Eigen für Regeln sind `phase` und, in der Phase vorher, die Aktionen `reject` und `set` anstelle von Befehlen (§6,
PROCESSES.md §6.2). Die Bedingung steht wie bei Prozessen in `trigger.when`; Aktionen der Phase nachher sind
`command`-Blöcke.

Der **`ProcessValidator`** (vormals `RuleValidator`, PROCESSES.md §6.5) prüft eine Regel vollständig gegen das
Datenmodell:

- Tabellen und Felder vorhanden und in der eigenen App
- Formeln gültig (`FormulaCheck` mit Regelfunktionen)
- Ergebnistypen passen zu den Zielfeldern
- Pflichtfelder der Zieltabelle bei `create` belegt oder mit Vorgabe
- Aktion zur Phase erlaubt

Derselbe Prüfer läuft beim Speichern in der Oberfläche, beim Installieren einer App und für Vorschläge der KI. Wird
im Table-Designer ein Feld umbenannt oder gelöscht, das eine Regel nutzt, gilt das wie bei Formeln und Auswertungen
als **Nutzung** (Usages): Umbenennen führt die Regel nach, Löschen wird verhindert.

## 10. Bedienung und KI

### 10.1 Oberfläche

*Administration › Automatisierung › Regeln* (Liste je App, wie die anderen Admin-Listen mit App-Auswahl; PROCESSES.md
§12). Das Formular folgt dem Satz
„**Wenn** … **und** … **dann** …“:

1. **Wenn:** Tabelle wählen, dann Ereignis (angelegt, geändert, gelöscht), optional „nur wenn sich diese Felder
   ändern“. Vorlage „Feld wechselt auf Wert“: Feld und Wert aus der Werteliste wählen, daraus entsteht die Bedingung.
2. **Und** (Bedingung): Formeleditor mit Feldauswahl wie bei den Tabellenformeln, auch Felder verknüpfter Tabellen
   und Kind-Tabellen.
3. **Dann:** Aktionen als Liste (Repeater). Je Typ ein eigenes Formular, bei `create` und `update` die Felder der
   Zieltabelle mit je einer Formel.

Oben steht laufend die **Zusammenfassung in einem Satz**: „Wenn in *Aufträge* der Status auf *bestätigt* wechselt,
lege in *Lieferungen* einen Datensatz an (Auftrag, Kunde, Adresse, Status = offen) und benachrichtige die Rolle
*Versand*.“

**Probelauf:** Einen vorhandenen Datensatz wählen und die Regel so ausführen, als würde er gespeichert. SAFT zeigt, ob
die Bedingung zutrifft und was jede Aktion täte (welche Datensätze mit welchen Werten, an wen eine Nachricht ginge).
Danach wird alles zurückgerollt, und es geht keine Nachricht hinaus. **Umgesetzt mit P2.2:** Knopf „Probelauf“ im
Editor; er nimmt die Fassung im Editor, auch unfreigegeben, und nur Datensätze, die die Person sieht. „Angelegt“ legt
eine Kopie an, „geändert“ nimmt Feld und Wert, „gelöscht“ löscht. Das Ergebnis nennt je Regel der Kette, was
geschah, in Worten und ohne Werte von Datensätzen. Nur mit *Prozesse: verwalten* und den deklarierten Rechten.

**Datensatz:** Im Änderungsprotokoll eines Datensatzes stehen Änderungen durch Regeln mit dem Namen der Regel. In der
Regel selbst gibt es einen Reiter „Letzte Ausführungen“ aus `rule_runs`.

**Umgesetzt mit P2.3 (Nr. 80):** Das Formular steht über dem JSON-Editor; jede Eingabe schreibt das JSON neu, eine
Eingabe im JSON füllt das Formular. Eine Umschaltung Vorher/Nachher bestimmt die Aktionen (vorher ablehnen und
setzen, nachher anlegen, ändern und benachrichtigen); wechselt sie mit Schritten, fragt SAFT nach. Die Bedingung und
alle Werte haben den Formeleditor mit Feldern der Tabelle und ihrer Haupt-Datensätze. Die Zusammenfassung blieb
unverändert. „Letzte Ausführungen“ ist eine Liste unter der Regel, sichtbar für alle, die die Regel bearbeiten
dürfen.

**Umgesetzt mit P2.4 (12.12.2026):** Im Formular schliesst das Ereignis „Knopf (von Hand)“ die anderen aus und setzt
den Zeitpunkt auf nachher; die Bedingung heisst dann Voraussetzung. Der Knopf steht als Zeilen- und Sammelaktion in
der Datenansicht und in Detailtabellen, mit Nachfrage (Zusammenfassung, Anzahl) und Ergebnis „ausgeführt für n,
übersprungen m“. Die persönliche Regel hat ein eigenes, schmales Formular „Wenn … und … dann: Nachricht an mich“; die
Liste zeigt sie mit Abzeichen, Filter und, falls sie ruht, dem Grund. Die Aktion `notify` heisst überall „Nachricht an
…“, der erste Abschnitt der Seite „Regel“ (vorher „Lauf“).

**Umgesetzt mit B-261 (12.12.2026, Nr. 84):** Anlegen, Ändern, Benachrichtigen und die Werte sind Bausteine je
Blockart (`App\Processes\Forms`, `App\Filament\Support\ProcessBlocks`), die das Formular mit dem Formular „Ablauf“ der
Läufe teilt (PROCESSES.md §12). Zustand, Dokument und Bedienung der Regel sind unverändert.

**Umgesetzt mit P4.1 (13.12.2026, Nr. 91):** „Wenn“, „Und“ und „Dann“ sind wie im „Ablauf“ der Läufe eingeklappte
Teile mit Kurzangabe (Tabelle, Ereignisse und Zeitpunkt; Bedingung; Anzahl Aktionen); die Aktionen sind anfangs
eingeklappt und zeigen das Wesentliche (Felder, Titel, Betreff, Meldung).

### 10.2 KI-Assistent

Mit dieser Struktur kann die KI mitarbeiten, ohne dass ihr Code vertraut werden muss. Regeln aus Worten sind Sache
des Assistenten im **Modus Gestalten** (ARCHITECTURE Nr. 51, AI_AGENTS.md §13); im Modus Daten entsteht eine Regel nur
als Antrag, dazu die persönliche Benachrichtigung (§4.1).

**Stand P2.4 (12.12.2026):** Auf den Seiten persönlicher Regeln gibt es den Assistenten nicht; der Vorschlag einer
persönlichen Regel im Modus Daten ist ein Folge-Issue. Der Assistent für Regeln für alle kennt die Rollen der App
(nur Namen) und verweist bei „mich benachrichtigen“ auf die persönliche Regel.

- **Regel aus Worten:** „Wenn ein Auftrag bestätigt wird, soll eine Lieferung entstehen und der Versand Bescheid
  bekommen.“ Der Assistent kennt das Datenmodell der App (wie der Tabellen-Assistent) und das Schema `saft-process/1` und
  liefert eine Definition. Der `ProcessValidator` prüft sie; Fehler gehen einmal zur Korrektur zurück (wie bei den
  Dokumentvorlagen). Die Person sieht Zusammenfassung und Formular und speichert selbst, die KI speichert nie.
- **Datenstufe:** Der Assistent für Regeln und Läufe arbeitet auf **Stufe 0** (AI_AGENTS.md 5.2): Er sieht
  Datenmodell, Schema und Prüffehler, keine Datensätze. Treffer eines vorgeschlagenen Laufs sieht nur die Person in der
  Vorschau; ans Modell gehen höchstens Anzahlen (Stufe 1). Ein Lauf wird nie aus dem Gesprächsverlauf ausgeführt,
  sondern aus der geprüften Definition (PROCESSES.md §8.7). Vorschlagen, Freigeben, Überwachen und Abbrechen von
  Ad-hoc-Prozessen beschreibt PROCESSES.md §11.
- **Regel erklären:** Die Zusammenfassung in Worten ergibt sich ohne KI aus der Definition. Die KI kann auf Wunsch
  ausführlicher erklären.
- **Umgesetzt mit #236 B-258 (11.12.2026, ARCHITECTURE Nr. 81):** Knopf **Assistent** auf „Regel erstellen“ und
  „Regel bearbeiten“ im Andockfenster, wie bei den Läufen. Der Assistent setzt Auslöser und Phase (`rule_trigger`) und
  Blöcke über ihre Kennung (`rule_step`), jedes Werkzeug gibt das Prüfergebnis des `RuleValidator` zurück, ein Fehler
  geht einmal zur Korrektur zurück. Stufe 0, kein Probelauf (der braucht einen Datensatz). **Übernehmen** schreibt die
  Regel ins JSON mit abgeleiteter Wirkung, das Formular „Wenn … dann“ folgt; beim Anlegen setzt es leere Felder Name,
  Beschreibung und Schlüssel. Die Person speichert, wirksam wird die Regel erst nach der Freigabe. Eine Seite hält eine
  Regel: Braucht ein Teil eine andere Bedingung, beschreibt der Assistent die zweite Regel und verweist auf
  „Erstellen“. Auf Wunsch erklärt er die Regel, ohne sie zu ändern. Recht *KI-Assistent: Automatisierung*
  (`processes.assistant`, für Läufe und Regeln). Eine Bedingung je Block gibt es nicht; der Prüfer lehnt sie ab.
- **Später:** Der App-Designer schlägt beim Entwurf einer App Regeln vor (wie Auswertungen und Dokumentvorlagen, B-139).
  Der Tabellen-Assistent erkennt, wenn ein Wunsch eine Regel statt einer Feldregel braucht (B-110). Stufe 4 von B-051
  („Automatisieren“) erzeugt Regeln.

## 11. Abgrenzung: was wofür

Die Abgrenzung von Formeln, Feldregeln, Regeln, Läufen, Prozessen, Sammeländerung, geplanten Aufgaben und Plugins
steht seit 04.12.2026 in [PROCESSES.md §13](PROCESSES.md#13-abgrenzung-was-wofür).

## 12. Etappen

**Umgezogen 04.12.2026** nach [PROCESSES.md §15](PROCESSES.md#15-etappen) (P1a bis P7). Abbildung: R1 und R2 → P2,
R3 → P2 (Knopf) und P5 (App-Definition), R3b → P1a/P1b, R4 → P1b (Zeitplan) und P6 (KI), R5 → P7. Die Reihenfolge
R2/R3b ist entschieden: Läufe zuerst.

Prüfsteine für Regeln (P2) bleiben: Musikschule (Raumkapazität und Warteliste als Hinweis), Lager (Mindestbestand mit
Benachrichtigung); Plugin bleibt z. B. die Konfliktprüfung im Stundenplan mit Zeitüberschneidungen.

## 13. Offene Fragen zur Diskussion

**Umgezogen 04.12.2026** nach [PROCESSES.md §16](PROCESSES.md#16-offene-fragen). Die Nummern 1 bis 9 sind gleich
geblieben (Verweise wie „RULES.md Frage 4“ gelten dort); entschieden sind 1 bis 4, 6 und 8, in der Richtung 5, 7 und 9.
Neue Fragen ab 10.
