# Konzept: Rechte auf Zeilenebene in SAFT XT

Stand: 15.12.2026 (Nachtrag Abschnitt 12: Formular einer Ansicht statt Feldrechte, B-265/E1, ARCHITECTURE Nr. 103) · vorher 11.12.2026 (Z4 umgesetzt: `me('tabelle')` und `has_role()`, ARCHITECTURE Nr. 77, Frage 5 entschieden; #142) · vorher 05.12.2026 (Nachträge B-209 E2, B-198; B-134: Musikschule-Demo mit Benutzer-Feld und Rolle „Lehrperson“, App 1.7; B-197: Seiten von `musikschule-planung` mit Zeilenrechten, App 1.8) · Status: **nachgeführt auf Fundament 2 und die Entscheidungen Nr. 19–36; Z1–Z3 für
v0.12.0, Z1a umgesetzt am 29.11.2026, Z1b, Z2a, Z2b, Z2c, Z2d und Z3a am 30.11.2026, Z3b und Z3c am 01.12.2026 (Entscheide und Ergebnis in Abschnitt 13, Nr. 14, 16, 17, 18, 19, 20, 21, 22 und 23), Review-Entscheide (Nr. 15)** (Etappen Z1a–Z3c als Sub-Issues von EdElling/SAFT-XT-planung#23), Z4–Z6 später · Vorher: erster Vorschlag
27.11.2026, ergänzt um Hierarchien (Abschnitt 5) und Datenstufen des KI-Agenten (Abschnitt 10) · Backlog: B-020
(Grundlage für B-134, umgesetzt 05.12.2026 mit den Beispielen aus 4.1 ohne `me()`) · Architekturentscheidungen Nr. 37–41, 77

## 1. Ziel

Eine Rolle sieht bzw. bearbeitet in einer Tabelle **nur die Datensätze, die eine Bedingung erfüllen**:

- Eine Lehrperson sieht nur ihre eigenen Kurse und Lektionen und erfasst nur dort Präsenzen (B-134).
- Der Aussendienst sieht nur die Kunden seiner Region.
- Mitarbeitende bearbeiten nur Datensätze, die sie selbst angelegt haben, und sehen die übrigen nur.
- Eine Abteilung sieht nur ihre eigenen Aufträge.

Heute gelten die Rechte **je Tabelle und Aktion** (`data.<tabelle>.view|create|update|delete|export|import`):
Entweder sieht eine Rolle alle Datensätze einer Tabelle oder keinen.

**Grundsätze:**

- **Sicher von Grund auf:** Eine Einschränkung muss **überall** wirken, wo Datensätze gelesen werden: Liste,
  Detailtabelle, Auswahl einer Verknüpfung, Auswertung, Export, Dokument, Datei, Verlauf, Plugin-API, KI. Eine
  vergessene Stelle ist ein Datenleck.
- **In der Datenbank gefiltert:** Die Bedingung wird zu einer Abfrage (Query Builder, portabel), nicht zu einem Filter
  in PHP nach dem Laden. Sonst stimmen Seitenzahlen, Anzahl und Summen nicht, und grosse Tabellen werden langsam.
- **Dieselbe Formelsprache** wie bei Tabellenformeln, Regeln (B-142) und Nummernkreisen (B-135), spezifiziert in
  [FORMULA_SPEC.md](FORMULA_SPEC.md) (Nr. 14).

**Nicht Ziel:**

- Rechte auf **Feldebene** (einzelne Spalten ausblenden). Das ist ein eigenes Thema (Abschnitt 12).
- Rechte je einzelnem Datensatz, die von Hand vergeben werden („diesen Kunden darf auch Frau X sehen“).
  Gruppenzugehörigkeit lässt sich über Felder (Abschnitt 4.3) oder Hierarchien (Abschnitt 5) abbilden.

## 2. Heute (Stand 0.11.0)

| Baustein | Verhalten |
|---|---|
| `DataPermissions`, `DataAccess::allows()` | Recht je Tabelle und Aktion, Tabelle aktiv, App aktiv (Super-Admin ausgenommen), App nicht in Wiederherstellung (Nr. 34) |
| Rollenformular | Häkchen je Tabelle und Aktion, nach App gegliedert |
| Super-Admin | darf alles; erkannt nur über `User::isSuperAdmin()` (Nr. 9) |
| „Ansicht als Rolle“ | `RoleSimulation`; Arbeiten übernehmen die simulierten Rollen (`work_items.simulated_roles`, Nr. 19) |
| Schreibweg | nur `RecordWriter` mit `WriteOptions` (Herkunft `ui`, `plugin`, `import`, `bulk`, …), Transaktion auf beiden Verbindungen, feste Phasen (`WritePhases`), Version (Nr. 10, 11, 13). `WritePhases` sieht Zeilenrechte als weitere Phase vor. |
| Lesestellen | jede Stelle mit `DynamicRecord::forTable()`/`forTableName()` steht in `tests/Fixtures/read-sites.json` mit `scope` `person`/`system`/`none` (Nr. 24, Architekturtest 4). **Nicht** darin: Lesestellen mit dem Query Builder (Auswertungen `ReportQuery`, `ReportLinks`, Sicherung, Prüfungen) |
| Personen am Datensatz | Systemspalten `created_by`, `updated_by` (Benutzer-ID); in Auswertungen als Systemspalte mit Filter `person` und `is_me`, Namen danach über `UserNames` (Nr. 31). **Kein** Feld, das einen Datensatz einer Person zuordnet (z. B. Lehrperson ↔ Benutzerkonto) |
| Metadaten je Request | `CustomTableLookup`, `CurrentApp` scoped; `QueryBudgetTest` begrenzt die Abfragen je Seite und Klick (Nr. 25) |
| Formelsprache | Parser kennt Pfade über **eine** Ebene; `user`, `me`, `has_role`, `exists` sind reserviert (FORMULA_SPEC §11) |
| Protokoll | Seite *Protokoll* und Widget „Letzte Änderungen“ verlangen `activity_log.view` und zeigen alle Einträge; der Verlauf hängt am Datensatz |
| Plugin-API 1.12 | `Saft::table()` prüft die Rechte der Person, ausser nach `withoutAuthorization()`; `query()` liefert alle Datensätze |

## 3. Entscheidungen

Mit der Planung von v0.12.0 am 29.11.2026 übernommen; Architekturentscheidungen Nr. 37–40.

| Frage | Entscheid |
|---|---|
| Wo festlegen | **Im Rollenformular**, je Tabelle neben den Häkchen: eine **Einschränkung** für *sehen* und optional eine engere für *ändern und löschen*. |
| Speicherort | eigene Systemtabelle `row_restrictions` (Rolle, Tabelle, Einschränkung *sehen*, Einschränkung *ändern*) als JSON-Baum, der Felder **über ihre ID** nennt; den Formeltext erzeugt der `Printer` beim Anzeigen (Review 29.11.2026). Eine Zeile je Rolle und Tabelle; wird mit Rolle bzw. Tabelle entfernt |
| Schreibweise | **Formel** in der vorhandenen Sprache, z. B. `lehrperson.benutzer = user()` oder `created_by = user()`. Im Formular gibt es Bausteine (Feld, Vergleich, Wert bzw. „ich“). |
| Mehrere Rollen | **Oder-Verknüpfung:** Eine Person sieht einen Datensatz, wenn **eine** ihrer Rollen mit dem Recht ihn zulässt. Eine Rolle mit Recht und ohne Einschränkung lässt alle zu. Kein Und zwischen Rollen. Für *ändern* bzw. *löschen* gilt je Rolle *sehen* ∧ *ändern*, verknüpft mit Oder nur über die Rollen mit dem Recht `update` bzw. `delete` (Abschnitt 6.1). |
| Durchsetzung | **Voreingestellt** (Nr. 37): globaler Scope `RowAccessScope` an `DynamicRecord` für Eloquent, `RowFilter::apply($query, $table, $alias)` für Lesestellen mit dem Query Builder. Beide holen die Einschränkungen aus dem Dienst `RowAccess`, geschlüsselt nach Person, simulierten Rollen, simulierter Person und App (nicht einfach je Request: `WorkRunner::within()` wechselt die Person im selben Prozess). Ausnahmen (`withoutRowAccess()`) sind genau die Lesestellen mit `scope: system` in `read-sites.json`. |
| Fehlerhafte Einschränkung | **zu:** Ist eine Einschränkung nicht (mehr) übersetzbar, sieht die Rolle in dieser Tabelle nichts. Ein Feld, das eine Einschränkung verwendet, lässt sich nicht entfernen, deaktivieren oder im Typ ändern (`Usages`), auch über Pfade und `exists` aus anderen Tabellen. Umbenennen ist frei, weil der Baum Feld-IDs nennt. |
| Prüfung beim Anlegen, Ändern, Löschen | **Phase „Zeilenrecht“ im `RecordWriter`** (Nr. 39): vorher der alte Stand, nachher der neue, je als `exists`-Abfrage in der Transaktion |
| Verbindung Person ↔ Datensatz | **Feldtyp „Benutzer“** (Nr. 40) und die Funktion `user()`. Die Systemspalten `created_by`/`updated_by` sagen, wer geschrieben hat, nicht wem der Datensatz gehört, und bleiben unveränderlich. Für Gruppen und Abteilungen kommt `me('tabelle')` dazu (Z4). |
| Hierarchien | **Optional** je App ein oder mehrere **Bäume** (Abschnitt 5, Z6), eine weitere Art von Bedingung im selben Mechanismus |
| Super-Admin | sieht immer alles. Mit „Ansicht als Rolle und Person“ prüft er die Einschränkungen. |

## 4. Einschränkungen formulieren

### 4.1 Beispiele

| Fall | Tabelle | Einschränkung *sehen* | *ändern/löschen* |
|---|---|---|---|
| Lehrperson sieht eigene Kurse | *Kurse* | `lehrperson.benutzer = user()` | gleich |
| … und deren Lektionen | *Lektionen* | `kurs.lehrperson.benutzer = user()` | gleich |
| Eigene Datensätze bearbeiten, alle sehen | *Notizen* | – (alle) | `created_by = user()` |
| Verantwortliche sehen ihre Aufträge | *Aufträge* | `verantwortlich = user()` | gleich |
| Region des Aussendiensts (Z4) | *Kunden* | `region = me('mitarbeitende').region` | gleich |
| Nur offene Aufträge | *Aufträge* | `status <> 'archiviert'` | gleich |
| Teilnehmende sehen Kurse, in denen sie eingeschrieben sind | *Kurse* | `exists(anmeldungen, schueler.benutzer = user())` | – (nur sehen) |

### 4.2 Was in einer Einschränkung erlaubt ist

Die Einschränkung ist ein **dritter Auswertungsweg** der Formelsprache neben PHP (`Evaluator`) und SQL der
Auswertungen (`ReportExpression`), Nr. 38. FORMULA_SPEC bekommt dafür den Kontext **Zeilenrecht** in der
Funktionsmatrix, mit Leer-Regel und Fällen in der Konformitätstabelle auf allen drei Datenbanken. Erlaubt ist eine
Teilmenge:

- Felder der Tabelle vom Typ Auswahl, Text (einzeilig), Nummernkreis, Zahl, Dezimal, Datum, Datum/Zeit, Ja/Nein,
  Verknüpfung und Benutzer sowie die Systemspalten (`created_by`, `updated_by`, `created_at`, `updated_at`); kein
  mehrzeiliger Text. **Text** vergleicht nur mit `=`/`<>`, ohne Unterscheidung von Gross- und Kleinschreibung und sonst
  genau, auf allen Datenbanken gleich über `QueryDialect::whereTextEquals()` (Z3c, Nr. 41; ersetzt Z2a-a/Z2a-a′, die
  Text wegen der Kollation ausschlossen). Ein Hinweis meldet Werte, die in der Tabelle des Felds nicht vorkommen
  („Schreibweise prüfen“)
- Vergleiche `=` und `<>`; `<`, `<=`, `>`, `>=` nur bei Zahl und Datum (Z2a-b); `and`, `or`, Klammern; links ein Feld,
  ein Pfad oder eine Systemspalte, rechts ein fester Wert oder `user()` (Z2a-j); Personen nur mit `user()`,
  Verknüpfungen nur als Pfad, mit `master()` oder `isblank()`, keine festen IDs (Z2a-k); leer als `isblank(x)` (Z2a-i)
- **Pfade über Verknüpfungen** zu Master-Datensätzen, **mehrere Ebenen** (`kurs.lehrperson.benutzer`). Der Parser
  lernt Pfade über mehrere Ebenen für alle Kontexte; erlaubt sind sie vorerst nur im Kontext Zeilenrecht (Regeln
  später, Konzept Regel-Engine, offene Frage 4).
- `exists(kindtabelle, bedingung)` für Kind-Datensätze (wird zu `whereExists`, **ohne** Papierkorb: eine gelöschte
  Anmeldung zählt nicht mehr; bei mehreren Verknüpfungen mit `via` wie bei den Aggregaten)
- **„wie Master-Tabelle“** (Review 29.11.2026): Eine Detailtabelle übernimmt die Einschränkung ihres Masters über eine
  Verknüpfung, z. B. *Lektionen* wie *Kurse* über `kurs`; übersetzt zu `whereIn(kurs, gefilterte Kurse)`. So brauchen
  Lektionen, Präsenzen und Positionen keine eigene Formel mit dem Pfad, und eine Änderung am Master wirkt auf alle.
  Im Rollenformular als Kurzwahl (Z2d), im Compiler als eigener Knoten (Z2a). Geschrieben als **`master(kurs)`**:
  wahr, wenn der verknüpfte Master für die Person sichtbar ist, über alle ihre Rollen; ein leeres Feld heisst nicht
  sichtbar; ohne Einschränkung auf dem Master sind alle mit gesetztem Feld sichtbar (Z2a-d).
- Höchstens **5 Ebenen** für Pfade und Ketten aus `master()`; Zyklen (Selbstverweis, A ↔ B) lehnt der Analyzer ab
  (Z2a-e).
- `user()` (Z2); `me('tabelle')`, `has_role('Name')` (Z4, umgesetzt 11.12.2026, Nr. 77), `today()` (mit B-142),
  `within(knotenfeld)` (Z6). `me('tabelle'[, 'benutzerfeld'])[.feld]` steht rechts in einem Vergleich mit `=`/`<>`:
  mit Feld gegen ein Feld gleicher Art, ohne Feld als Datensatz gegen eine Verknüpfung auf die Personen-Tabelle; die
  Tabelle gehört zur selben App, nach `me()` höchstens ein Feld. `has_role('Name')` ist eine Bedingung (Rollen der App
  der Tabelle, im Baum mit Rollen-ID). Beide gibt es nicht im Kontext Auswahl.

**Papierkorb in Pfaden:** Unterabfragen über Pfade und `master()` lesen **mit** Papierkorb (`exists` ohne, siehe
oben), denn die Zuordnung besteht
weiter (liegt die Lehrperson im Papierkorb, sieht sie ihre Kurse trotzdem). Nur die gefilterte Tabelle selbst beachtet
`deleted_at` wie bisher.

Die Leer-Regel passt: `=` und `<>` liefern in PHP 0, sobald eine Seite leer ist; SQL mit NULL filtert dieselben
Zeilen heraus. Die Konformitätsfälle halten das fest.

**Nicht erlaubt:** Rechnen mit Summen (`sum()`), Textfunktionen, die die Datenbank unterschiedlich behandelt,
Formelfunktionen aus Plugins und **Pfade über Verbindungen hinweg** (von `app_data` zu einer angebundenen Tabelle oder
umgekehrt). Diese lassen sich nicht portabel bzw. nicht als Unterabfrage übersetzen.

**`user()` nur im Kontext Zeilenrecht** (und später Regel), nicht in berechneten Feldern: Ein gespeicherter Wert hinge
sonst davon ab, wer zuletzt gespeichert hat. Auswertungen haben dafür den Filter `is_me` (Nr. 31).

Gespeichert wird **nur der Baum mit IDs** (`field_id`, `system`, Pfade als Liste von Feld-IDs, Tabelle bei `exists`),
kein Formeltext (Z2a-f). `user()` ist ohne Person (Ansicht als Rolle ohne Person, Konsole, Aufgaben) leer; eine
Bedingung damit gilt als nicht erfüllt (Z2a-g).

Ein **`RowFilterCompiler`** übersetzt den JSON-Baum der Formel in Aufrufe des Query Builders. Pfade werden zu
`whereIn(fk, Unterabfrage)`, `exists()` zu `whereExists`; Werte der Person (`user()`, später `me()`, Knotenlisten)
werden als feste Werte gesetzt. Es entsteht kein Raw-SQL; einzig der Textvergleich geht über den Dialekt (Z3c, Nr. 41). Der `FormulaCheck` prüft beim
Speichern der Rolle, ob die Formel gültig ist und nur diese Teilmenge nutzt.

### 4.3 Person und Datensatz verbinden

**Feldtyp „Benutzer“** (Nr. 40): ein Feld, das auf einen SAFT-Benutzer verweist, z. B. `benutzer` in *Lehrpersonen*,
`verantwortlich` in *Aufträgen*. Auswahl aus den aktiven Benutzern **mit einer Rolle der App der Tabelle** (Nr. 5; Review 29.11.2026) und der angemeldeten Person (Z1a), mit Name und E-Mail; ein gespeicherter Wert ausserhalb wird weiter angezeigt. Der Filter der Systemspalten bleibt wie bisher. In der Datenbank eine Ganzzahl
mit der Benutzer-ID und einem Index. Weil `users` auf der Hauptverbindung liegt und die Daten in `app_data` (Nr. 1),
gibt es **keinen Fremdschlüssel** und keinen Join: Gelesen, gefiltert und gruppiert wird die ID, die Namen setzt
`UserNames` danach ein (einmal je Anfrage), wie bei den Personen-Systemspalten (Nr. 31). Wird ein Benutzer gelöscht,
bleibt die ID stehen (Anzeige „gelöschter Benutzer“). Import über die E-Mail, Export mit dem Namen, Vorgabe „ich“
beim Anlegen, Filter leer/nicht leer/bestimmte/`is_me`. In der App-Definition steht der Feldtyp, nie Werte.

Warum nicht `created_by`: Die Systemspalten halten fest, **wer geschrieben hat**. Kurse legt das Sekretariat an, nicht
die Lehrperson; Verantwortliche werden zugewiesen und wechseln; Import, Kopieren und Sammeländerung setzen die
ausführende Person ein. `created_by = user()` genügt nur für „selbst angelegt“ und lässt sich ohne Weiteres verwenden.

**`user()`:** die ID der angemeldeten Person, unter „Ansicht als Rolle und Person“ die gewählte Person.

**`me('tabelle')`** (Z4): der Datensatz einer Tabelle der App, dessen Benutzer-Feld auf die angemeldete Person zeigt,
z. B. `me('mitarbeitende')`. Damit lassen sich Abteilung, Region, Filiale usw. als **normale Felder der App** pflegen,
ohne die Benutzerverwaltung zu erweitern: `region = me('mitarbeitende').region`. Hat die Tabelle mehrere
Benutzer-Felder, gibt man das Feld an: `me('mitarbeitende', 'benutzer')`. Gibt es keinen solchen Datensatz, ist die
Bedingung falsch, und die Person sieht nichts. Aufgelöst wird einmal je Request, als fester Wert.
**Umgesetzt (Z4, 11.12.2026, Nr. 77):** als feste Liste je Person und Bezug (`PersonRecords`, ohne Zeilenrechte und
ohne Papierkorb); mehrere eigene Datensätze gelten mit Oder; ohne Person (Ansicht als Rolle ohne Person) ist `me()`
leer wie `user()`. Die Rolle muss die Personen-Tabelle dafür nicht sehen dürfen.

## 5. Hierarchien (Bäume, Etappe Z6)

### 5.1 Idee

Viele Organisationen vergeben Zeilenrechte über **Bäume**:

- **Organigramm:** Unternehmen → Bereich → Abteilung → Team
- **Vertriebsgebiete:** Schweiz → Region Ost → Kanton St. Gallen
- **Personenkreise:** Schule → Fachschaft → Klasse

Jeder Datensatz gehört je Baum zu einem **Knoten**. Eine Person ist einem oder mehreren Knoten zugeordnet und sieht die
Datensätze dieser Knoten. Wahlweise sieht sie auch die Datensätze **aller Knoten darunter**: Eine übergeordnete Stelle
erbt damit die Rechte der untergeordneten (Aufwärts-Vererbung).

Was das gegenüber Formeln allein bringt:

- **Vorgesetzte sehen alles darunter**, über beliebig viele Ebenen. Mit einer Formel ist das ohne Rekursion nicht
  formulierbar.
- **Eine Einstellung statt einer Formel je Tabelle:** Führt jede Tabelle den Knoten mit, genügt im Rollenformular die
  Kurzwahl „nach Organigramm“. Sie gilt für alle Tabellen der App mit diesem Knotenfeld.
- **Mehrere Dimensionen** (Organigramm **und** Gebiet) ohne zusätzlichen Mechanismus.

Hierarchien sind **optional**. Eine App ohne Baum (ein Verein, eine kleine Musikschule) merkt davon nichts.

### 5.2 Aufbau

| Baustein | Inhalt |
|---|---|
| **Baum** | gehört zu einer App; Name, Schlüssel, z. B. *Organigramm*, *Vertriebsgebiete*. Die Knoten aller Bäume stehen in **einer** selbstreferenzierenden Tabelle `hierarchy_nodes` (Baum, übergeordneter Knoten, Name, Kurzzeichen, Sortierung, aktiv). |
| **Closure-Tabelle** `hierarchy_paths` | alle Paare Vorfahr–Nachfahr mit Abstand. SAFT führt sie bei jeder Änderung im Baum nach. So bleibt die Abfrage „alle Knoten unter X“ ein einfaches `whereIn` über den Query Builder, ohne rekursives SQL, und läuft auf allen drei Datenbanken gleich. |
| **Zuordnung Person → Knoten** | Person, Knoten, **„inklusive untergeordnete“** (Vorgabe an), optional „Hauptknoten“ (für die Vorbelegung beim Anlegen), gültig ab/bis. Je Baum mehrere Zuordnungen möglich (z. B. Stellvertretung). |
| **Knotenfeld** | Feldtyp „Knoten“ mit Angabe des Baums: **eine eigene Spalte je Baum** (Ganzzahl mit Index), nur in den Tabellen, die nach diesem Baum geschützt werden (Entscheid 29.11.2026, unten). Beim Anlegen wird es mit dem **Hauptknoten der anlegenden Person** vorbelegt. Ändern darf es nur, wer auch den neuen Knoten sieht (Abschnitt 6, „aus der eigenen Sicht schieben“). |
| **Formelfunktion `within(feld)`** | wahr, wenn der Knoten im Feld zu einem der Knoten der Person gehört, bzw. darunter liegt, wo „inklusive untergeordnete“ gesetzt ist. Übersetzt zu `whereIn(feld, [Knoten der Person samt Nachfahren])`. Die Knotenliste wird **einmal je Request** ermittelt und als **Werteliste** gesetzt, nicht als Unterabfrage: Die Bäume liegen auf der Hauptverbindung, die Daten in `app_data` (Nr. 1). |
| **Kurzwahl im Rollenformular** | „Zeilen nach Baum: ☐ Organigramm ☐ Vertriebsgebiete“, je App. Angehakt heisst: In allen Tabellen dieser App mit einem Knotenfeld dieses Baums gilt `within(knotenfeld)`. Tabellen ohne Knotenfeld bleiben davon unberührt; dort gilt, was die Rolle sonst festlegt (zu Detailtabellen offene Frage 11). Eine Formel für einzelne Tabellen ist weiterhin möglich und kommt mit **Und** dazu. |

**Entscheid 29.11.2026: Spalte je Baum.** Der Knoten steht je Baum in einer eigenen Spalte, nicht in einem JSON-Feld für
alle Bäume und nicht in einer Zuordnungstabelle.

- **JSON verworfen:** „enthält einen dieser Knoten“ ist dialektabhängig (PostgreSQL `jsonb @>`, MySQL
  `JSON_OVERLAPS`, MariaDB speichert JSON als Text) und hiesse Raw-SQL in den Dialekten (Nr. 3); MySQL und MariaDB
  indizieren JSON-Arrays kaum, jede Liste läse die ganze Tabelle; Formeln, Filter, Auswertungen, Import und Export
  bräuchten überall einen Sonderfall.
- **Spalte je Baum:** `where einheit in (…)` mit dem Query Builder, normaler Index, ein Feld wie jedes andere. Ein
  neuer Baum braucht eine Spalte in den betroffenen Tabellen (DDL über `DynamicSchemaService`); in der Praxis hat
  eine App ein bis zwei Bäume.
- **Zuordnungstabelle** (`saft_record_nodes` in `app_data`: Tabelle, Datensatz, Baum, Knoten) nur, falls später ein
  Datensatz in einem Baum zu **mehreren** Knoten gehören soll (z. B. ein Kunde in zwei Gebieten). Das sieht das
  Konzept bisher nicht vor.

Ob die Knoten in einer eigenen Systemtabelle (`hierarchy_nodes`) oder in einer normalen Tabelle der App mit
Selbstverweis stehen, ist zu entscheiden (Abschnitt 13). Für die Systemtabelle spricht, dass Closure-Tabelle,
Zuordnung und Kurzwahl dann ohne Sonderfälle funktionieren. Für die App-Tabelle spricht, dass Knoten eigene Felder
haben könnten (Kostenstelle, Leitung).

### 5.3 Mehrere Bäume

Ist eine Rolle nach mehreren Bäumen eingeschränkt, muss ein Datensatz **alle** erfüllen (**Und**): „Organigramm
**und** Gebiet“ heisst, die Person sieht Aufträge ihres Teams in ihrem Gebiet. Das ist der übliche Fall. Wer
stattdessen „Team **oder** Gebiet“ braucht, schreibt es als Formel: `within(team) or within(gebiet)`. Zwischen
**Rollen** bleibt es beim Oder (Abschnitt 3).

Ein Datensatz mit **leerem** Knotenfeld ist für nach diesem Baum eingeschränkte Rollen nicht sichtbar. Mit einer
Einstellung je Baum („leere sieht jeder“) lässt sich das umkehren, etwa für allgemeine Stammdaten.

### 5.4 Pflege und Reorganisation

Weil Datensätze auf **Knoten** zeigen und die Teilbäume erst bei der Abfrage ermittelt werden, ist die meiste
Reorganisation billig:

| Änderung | Aufwand |
|---|---|
| Team in einen anderen Bereich verschieben | nur der übergeordnete Knoten ändert sich; SAFT führt die Closure-Tabelle nach. **Kein Datensatz** wird angepasst. |
| Person wechselt das Team | nur ihre Zuordnung. Ihre bisherigen Datensätze bleiben beim alten Team, was meist fachlich richtig ist. |
| Knoten umbenennen | nichts |
| Knoten **auflösen** oder zwei **zusammenlegen** | Werkzeug „Knoten auflösen“: Datensätze aller Tabellen mit diesem Knoten an einen anderen übergeben, als Sammeländerung (Arbeit `bulk_records`, Nr. 27, mit Probelauf, Journal und Rückgängig) mit vorheriger Vorschau („312 Aufträge, 45 Kunden“). Danach wird der Knoten deaktiviert, nicht gelöscht. |
| Neue Dimension einführen | Knotenfeld in die Tabellen aufnehmen und **einmalig befüllen**, z. B. per Formel aus vorhandenen Feldern (Kanton → Gebiet) oder über den Hauptknoten der anlegenden Person (`created_by`). Das ist eine Sammeländerung (B-133). |

Zuordnungen mit **gültig ab/bis** erlauben eine Reorganisation zum Stichtag: Die neue Struktur wird vorbereitet und
gilt ab dem Datum.

### 5.5 Beispiel

Baum *Organigramm*: Firma → Verkauf (→ Team Nord, Team Süd), Technik. Die Tabellen *Kunden*, *Aufträge* und *Offerten*
haben ein Knotenfeld `einheit` (Organigramm). Rolle *Verkauf* mit Kurzwahl „nach Organigramm“:

- Ruth ist **Team Nord** zugeordnet und sieht Kunden, Aufträge und Offerten von Team Nord.
- Die Verkaufsleitung ist **Verkauf** zugeordnet, inklusive untergeordnete, und sieht Team Nord und Team Süd.
- Wechselt Team Süd zur Technik, sieht die Verkaufsleitung dessen Datensätze ab sofort nicht mehr, und die
  Technikleitung sieht sie. Kein Datensatz wird geändert.

## 6. Wirkung je Aktion

| Aktion | Wirkung der Einschränkung |
|---|---|
| **sehen** | Liste, Detailtabellen, Suche, Anzahl, Seitenzahlen, „alle auswählen“, Datensatz öffnen (Adresse von Hand → 404), Papierkorb, Verlauf am Datensatz |
| **ändern** | Knopf nur bei zulässigen Datensätzen (eine Abfrage je Seite mit den änderbaren IDs, keine ohne Einschränkung *ändern*; `ChangeableRecords`, Z3b); nach dem Speichern muss der Datensatz die Einschränkung **weiter** erfüllen. Man kann einen Datensatz nicht „aus der eigenen Sicht schieben“; Übergaben macht eine Rolle ohne Einschränkung. |
| **anlegen** | Der neue Datensatz muss die Einschränkung für *ändern* erfüllen (z. B. Präsenz nur zu eigenen Lektionen). Ein Benutzer-Feld lässt sich mit „ich“ vorbelegen. |
| **löschen** | wie *ändern*, geprüft am Stand vor dem Löschen |
| **wiederherstellen** (Papierkorb) | wie *ändern* |
| **Verknüpfung setzen** | Das Ziel muss für die Person sichtbar sein, auch bei Import und Plugin-API (sonst liesse sich über „Wert übernehmen aus“ ein Wert eines nicht sichtbaren Datensatzes kopieren) |
| **exportieren** | genau die Datensätze, die man sieht |
| **importieren** | jeder importierte Datensatz wie *anlegen*. Verletzt einer die Einschränkung, scheitert sein Block, und die Rücknahme nimmt die schon geschriebenen Blöcke zurück (Nr. 21); die Meldung nennt die Zeile. |
| **Sammeländerung** | Auswahl aus den sichtbaren Datensätzen; der Probelauf (Nr. 27) prüft die Einschränkung *ändern* über die Phase im Writer, ohne eigenen Mechanismus |
| **Rückgängig** (Verlauf Nr. 30, Sammeländerung Nr. 28) | ein gewöhnliches Ändern über den Writer; Datensätze, die die Einschränkung nicht erfüllen, bleiben und werden gemeldet |
| **Sammelaktion eines Plugins** (Nr. 29) | Auswahl aus den sichtbaren Datensätzen; geschrieben wird mit Herkunft `plugin`, geprüft wie bei der Plugin-API |

Die Einschränkung für *ändern/löschen* gilt **zusätzlich** zu der für *sehen*. Man kann nur ändern, was man auch sieht.

### 6.1 Die Phase im Schreibweg (Nr. 39)

Die Phase „Zeilenrecht“ kommt in `WritePhases` an zwei Stellen dazu:

- **Vorher** (Ändern, Löschen, Wiederherstellen), direkt nach „nur lesbar?“ und der App-Sperre: Erfüllt der
  **gespeicherte** Stand die Einschränkungen *sehen* und *ändern*? Eine Abfrage `whereKey(id)` mit der Einschränkung,
  in der Transaktion. Sonst `BusinessRuleException` (Code `row_access.denied`).
- **Nachher** (Anlegen, Ändern), direkt nach dem Schreiben und vor den Summen: Erfüllt der **neue** Stand die
  Einschränkungen? Dieselbe Abfrage; sonst rollt der Vorgang zurück (Code `row_access.left_view`).
- Geänderte Verknüpfungsfelder: Ziel sichtbar, eine Abfrage je geändertem Feld.

**Klammerung:** Je Rolle gilt *sehen* ∧ *ändern*; verknüpft mit Oder werden nur die Rollen mit dem jeweiligen Recht,
getrennt für `update` und `delete`. Hat eine Person Rolle A (darf ändern, Einschränkung `x`) und Rolle B (darf nur
sehen, ohne Einschränkung), darf sie nur Datensätze mit `x` ändern, sieht aber alle. Test in Z3a.

Die Prüfung gilt für Herkunft im Namen einer Person (`ui`, `import`, `bulk`, `copy`, `document`, `plugin` mit
Rechteprüfung, auch `work` und `direct`, sobald eine Person angemeldet ist). Ausgenommen sind verschachtelte
Schreibvorgänge der Phasen selbst (Summen in Master-Datensätzen), System-Herkünfte (`recompute`, `seed`, `numbering`;
Wiederherstellen Nr. 34 geht am Writer vorbei) und `WriteOptions::withoutRowAccessCheck()`, das die Plugin-API nach
`withoutAuthorization()` und die Rücknahme eines Imports setzen (umgesetzt in Z3a, §13 Nr. 21).

## 7. Durchsetzung: wo gefiltert wird und wo nicht

Die Einordnung jeder Lesestelle steht in **`tests/Fixtures/read-sites.json`** (Nr. 24); dieses Konzept führt keine
eigene Liste. Regeln (Nr. 37):

- `scope: person` liest im Namen der Person und wird gefiltert. Eine Lesestelle mit `person` ruft
  `withoutRowAccess()` nicht auf.
- `scope: system` setzt SAFTs eigene Regeln um und ruft **`withoutRowAccess()`** auf. Der Architekturtest prüft beides.
- `scope: none` liest nicht.
- Eine Datei kann **mehrere Einordnungen** haben, mit Anzahl je `scope` (Review 29.11.2026): z. B. die Datenansicht
  `person` für die Liste und `system` für die Bezeichnung nicht sichtbarer verknüpfter Datensätze (Frage 1);
  ebenso `DynamicValueFormatter` und `LoggedChanges`, deren Begründungen auf Frage 1 angepasst werden.
- **`withoutGlobalScopes()` ohne Argument** entfernt auch den Zeilen-Scope und ist an `DynamicRecord`-Abfragen
  verboten (**Architekturtest 7**; Nr. 6 ist der Test gegen `label->de` aus B-194 E2). Erlaubt sind `withoutGlobalScope(SoftDeletingScope::class)` und `withoutRowAccess()`.
  Umgestellt werden die heutigen vier Stellen: `SnapshotService` (2 ×, `system`) auf `withoutRowAccess()`,
  `ExportWork` und der Eltern-Datensatz in `DynamicDetailTable` (`person`) auf den Papierkorb-Scope allein.
- **Lesestellen mit dem Query Builder** auf `app_data` und angebundenen Verbindungen bekommen einen eigenen Teil in
  `read-sites.json` mit derselben Einordnung; `person`-Stellen rufen `RowFilter::apply()` je Tabelle bzw. Alias auf.
  Der Architekturtest sucht `->table(` auf diesen Verbindungen ausserhalb des Schreibwegs.
- Ohne angemeldete Person (Cron, Befehle, Aufgaben) ist der Scope aus; Schritte einer Arbeit laufen als die startende
  Person und sind gefiltert (Nr. 19).
- Ohne Recht *sehen* auf die Tabelle filtert der Scope nicht (Z2b-i): Das Tabellenrecht prüfen die Einstiegsstellen
  (`DataAccess`); so findet die Auswahl einer Verknüpfung weiter alle Ziele, wenn die Rolle die Zieltabelle nicht sehen
  darf. `master()` bleibt streng.

**Ohne Einschränkung** (`system`, Auswahl): berechnete Felder und Summen (`Recalculator`), Löschsperre, eindeutige
Werte und Verknüpfungsziel (`RecordChecker`), fortlaufende Nummern, Nummernkreise und Nachnummerieren, „Wert
übernehmen aus“ (`CopySource`), Nachberechnung, Datenstände (gefiltert wird beim Lesen in der Auswertung), Zählen im
Table-Designer und im Änderungsplan, Dateien aufräumen, App-Sicherung und Wiederherstellen (Nr. 33/34),
Demo-Reset, Rücknahme eines abgebrochenen Imports, die Versionsprüfung im Writer (`currentRow(lock)`; die Phase prüft
das Recht selbst), die Bezeichnung eines verknüpften Datensatzes (Frage 1), Plugin-API nach
`withoutAuthorization()`.

**Gefiltert** (`person`, Auswahl): Datenansicht, Detailtabellen, Kaskade, Auswahl einer Verknüpfung, Vorschau eines
verknüpften Datensatzes, Dokumente (`DocumentsWork`, `RecordContext`, Positionen ebenfalls), Vorschau von
Dokumentvorlagen, Dateien (`RecordFileController`), Export, Sammeländerung (Auswahl, Vorschau, Rücknahme),
Kopieren, Zuordnung von Verknüpfungen beim Import, Verlauf am Datensatz, Plugin-API `DataTable::query()`/`find()`,
**Auswertungen**.

**Auswertungen** (`ReportQuery`, `ReportRunner`): jede beteiligte Tabelle mit ihrer Einschränkung, bei der Basis im
`WHERE`, bei Joins in der `ON`-Bedingung (ein nicht sichtbarer Master ergibt leere Spalten, die Zeile bleibt), auch
für Summen, Gruppen, Kreuztabellen und Datenstände. Natürliche Stelle ist `ReportQuery::current()` je Alias;
`ReportQuery` kennt die ausführende Person schon (`userId`). **Datenstände** (`ds_…`): Die Einschränkung der
Quelltabelle wirkt auf die Kopie über deren eigene Spalten; Pfade und `master()` gehen auf den **Datenstand** des
Masters, nicht auf den lebenden Master (Z2c-c, ändert den Entscheid vom 29.11.2026: der Master liegt auf einer anderen
Verbindung). Freigegebene Tabellen anderer Apps: Frage 3. Der Join, der nur die Bezeichnung eines Verknüpfungsfelds
holt, bleibt ungefiltert (Frage 1).

**Protokoll:** Die Seite *Protokoll* und das Widget „Letzte Änderungen“ verlangen `activity_log.view` und zeigen das
**ganze** Protokoll; das Recht ist ein Verwaltungsrecht. Hat eine Rolle Einschränkungen und `activity_log.view`, warnt
das Rollenformular. Eine Filterung nach Sichtbarkeit ginge ohnehin nicht in der Abfrage, weil `activity_log` auf der
Hauptverbindung liegt (Nr. 12). Das Widget „Meine Änderungen“ zeigt die eigenen Einträge.

**Plugin-API 1.13:** `DataTable::query()` und `find()` sind gefiltert, solange `authorizing` an ist. Weil
`DynamicRecord` ein zugesicherter Typ ist, sind auch direkte Abfragen eines Plugins gefiltert, solange eine Person
angemeldet ist, auch in `RecordListener`s. Fachlogik, die alle Datensätze braucht (Bestand prüfen), nutzt
`withoutAuthorization()`. **Das kehrt das Risiko um:** Ein vergessenes `withoutAuthorization()` ergibt kein Leck,
aber ein stillschweigend falsches Ergebnis statt einer Meldung. Darum steht ein Hinweis im Systemprotokoll, wenn ein
Listener auf eine für die Person eingeschränkte Tabelle liest (einmal je Request, Plugin und Tabelle), und
Changelog, Entwicklerhandbuch und die Beispiel-Plugins nennen das ausdrücklich.

**Beispiel `musikschule-planung` 1.3.0 (B-197, 05.12.2026):** Die Seiten *Stundenplan* und *Präsenz erfassen* sowie
„Lektionen erzeugen“ für ein Semester lesen Personen-Daten (Kurse, Lektionen, Anmeldungen, Präsenzen) mit Rechten,
also gefiltert, und verlangen dafür das Tabellenrecht *sehen*; fehlt es, nennt die Seite die Tabellen statt eines
Fehlers. Stammdaten und Namen (Semester, Ferien, Kursarten, Räume, Fächer, Lehrpersonen, Schüler) bleiben ohne Rechte,
damit das Raster beschriftet ist; die Auswahl Lehrperson bzw. Schüler im Stundenplan zeigt aber nur Personen aus den
sichtbaren Kursen. Listener, Fortschreibung und die Suche nach vorhandenen Lektionen bleiben ohne Rechte. Vorgewählt
ist die Lehrperson der angemeldeten Person (Feld `benutzer`, App ab 1.7). Die Musikschule-Demo 1.8 gibt der Rolle
„Lehrperson“ die Plugin-Rechte Stundenplan und Präsenz.

**KI:** Der KI-App-Designer kennt den Feldtyp „Benutzer“. Agenten mit Werkzeugen gibt es noch nicht
([AI_AGENTS.md](AI_AGENTS.md)); ihre Lesestellen werden mit `scope: person` eingetragen (Abschnitt 10).

**Absicherung gegen Vergessenes:**

- **Architekturtest 4** (erweitert): jede Lesestelle in der Inventur, `system` ⇔ `withoutRowAccess()`, auch für den
  Query Builder.
- **Sicherheitstests:** Jede `person`-Lesestelle hat einen Test mit einer eingeschränkten Rolle (Anzahl, Seitenzahl,
  Summe, Direktaufruf), markiert mit `#[CoversReadSite('app/…')]`. Der Meta-Test `ReadSiteCoverageTest` prüft, dass es
  zu jeder `person`-Stelle einen gibt und kein Attribut auf eine andere Datei zeigt (Z2c-j). Compiler, Scope und
  Auswertungen laufen auf allen drei Datenbanken.

Bewusst **in Kauf genommen** (gehört ins Admin-Handbuch):

- Eine **Summe im Master-Datensatz** enthält auch Kind-Datensätze, die die Person nicht sieht.
- Die Meldung „Wert schon vergeben“ verrät, dass es einen Datensatz mit diesem Wert gibt.
- Die Löschsperre nennt die Anzahl auch nicht sichtbarer Kind-Datensätze.
- Die **Bezeichnung** eines verknüpften, nicht sichtbaren Datensatzes wird angezeigt (Frage 1).
- Freigegebene Tabellen lesen andere Apps ohne die Einschränkungen der freigebenden App (Frage 3).

## 8. Bedienung

**Rollenformular** (Z2d umgesetzt): Der Reiter **Zeilenrechte** (nach „Tabellenrechte“, dem bisherigen Reiter
„Datenrechte“) zeigt den Abschnitt „**Nur Datensätze, für die gilt …**“ mit einer Zeile je Tabelle, die im Reiter
Tabellenrechte ein Recht hat (`RowRestrictionFields`; die Matrix ist live, ein Haken lässt die Zeile sofort
erscheinen; Z2d-j). Je Zeile
der Formeleditor wie im Table-Designer (Textarea mit Prüfung beim Tippen über `RowFilterAnalyzer::compile()`, Fehler
mit Stelle am Feld; Bausteine: Felder, Pfade über Verknüpfungen eine Ebene tief, Systemspalten, Kind-Tabellen für
`exists()`, Funktionen und Vergleiche; **Kurzwahl „wie Master-Tabelle“** je Verknüpfung schreibt `master(…)`) und,
sobald die Rolle *Anlegen*, *Bearbeiten* oder *Löschen* hat, das zweite Feld „**Ändern und Löschen nur, wenn …**“
(Z3b; die Bausteine fügen in das zuletzt angeklickte Feld ein). Neben jeder Einschränkung stehen:

- eine **Zusammenfassung in Worten** als Beschreibung der Zeile: „Nur Kurse, bei denen ‚Verantwortlich‘ die angemeldete
  Person ist.“ (`RowFilterSummary`, Texte `row_access.summary.*` in `lang/`), nicht gespeichert.
- ein **Zähler zur Probe**: „Für Anna Muster wären 12 von 340 Datensätzen in ‚Kurse‘ sichtbar.“ für eine wählbare
  Person (Mitglieder der Rolle, sonst aktive Personen mit einer Rolle der App; `RowRestrictionProbe` über
  `RowAccess::ruleForPerson()`, Z2d-b), mit Einschränkung *ändern* zusätzlich „Davon änderbar: …“ (Z3b)
- ein Hinweis bei Feldern ohne Index (`CustomField::needsIndex()`, nicht eindeutig) unter der Eingabe und ein Callout
  bei `activity_log.view` (Abschnitt 7); bei Text der Hinweis, dass Textvergleiche keinen Index nutzen, und je Wert
  ohne Treffer „Kein Datensatz in … hat … – Schreibweise prüfen“ (`RowFilterTextCheck`, Z3c)

**Datenansicht:** Ein kleiner Hinweis über der Liste „Eingeschränkte Ansicht (Rolle „Lehrperson“)“ und als
Beschreibung jeder eingeschränkten Detailtabelle, damit niemand fehlende Datensätze für einen Fehler hält. Genannt
werden die Rollen der Person mit Recht *sehen* und Einschränkung; kein Hinweis, wenn eine Rolle alles zulässt
(`RowAccess::restrictingRoles()`, aus den geladenen Einschränkungen, keine Abfrage). Unter „Ansicht als Rolle“ ohne Person
ergänzt der Hinweis einen Satz in Warnfarbe („Ohne gewählte Person ist „angemeldete Person“ leer – Ansicht beenden und
mit einer Person neu starten“), wenn die Einschränkung *sehen* `user()` nennt, auch in `exists()` oder über `master()`
(`RowAccess::userBlankWithoutPerson()`, ebenfalls ohne Abfrage; B-198, 04.12.2026). Ein Link auf die Seite „Ansicht
als Rolle“ fehlt bewusst: Sie ist während einer Ansicht gesperrt.

**„Ansicht als Rolle und Person“:** Unter „Ansicht als Rolle“ gibt es keine echte Person, `user()` und `me()` wären
leer. Der Super-Admin kann deshalb auf der Seite „Ansicht als Rolle“ zusätzlich eine **Person wählen**. Die Wahl steht
in der Session (`saft.simulated_user`) und für Arbeiten in `work_items.simulated_user_id` (neben `simulated_roles`),
damit Export, Dokumente und Sammeländerung im Hintergrund dieselbe Sicht haben. Das Band nennt Rollen und Person; die
Rechte bleiben die der Rollen.

**Sprachen:** Alle neuen Texte stehen in `lang/` in allen verfügbaren Sprachen (Nr. 36); die Einschränkung selbst ist
eine Formel und nicht übersetzbar.

## 9. Leistung

- **Keine Abfrage je Datensatz:** Die Einschränkung ist Teil der einen Abfrage der Liste und der Abfrage für Anzahl und
  Seitenzahlen.
- **Je Request:** Die Einschränkungen der Rollen der Person liest der scoped Dienst `RowAccess` einmal (+1 Abfrage,
  geleert beim Speichern einer Rolle oder Einschränkung); `me()` und Knotenlisten je +1, als feste Werte. Der
  `QueryBudgetTest` (Nr. 25) wird um genau diese Zahl angehoben und hält sie fest.
- **Je Schreibvorgang** (Z3): +1–2 Abfragen über den Primärschlüssel, +1 je geänderter Verknüpfung. Bei Import und
  Sammeländerung wenige Prozent gegenüber dem vollen Schreibweg (~15 ms je Datensatz).
- **Knöpfe je Zeile:** +1 Abfrage je Seite.
- Felder in Einschränkungen brauchen einen **Index**. Der Table-Designer legt ihn für Verknüpfungs-, Benutzer- und
  Knotenfelder an; bei anderen Feldern weist das Rollenformular darauf hin.
- Pfade über mehrere Ebenen und `exists()` werden zu Unterabfragen. Bei normalen Mengen unkritisch; ein Messfall mit
  der Lager-Demo auf MySQL und MariaDB in Z2b, ausdrücklich mit **zwei Rollen mit Pfaden**: `fk IN (…) OR fk IN (…)`
  nutzt dort den Index oft nicht. Ist es zu langsam, übersetzt der Compiler je Rolle mit `whereExists` (ebenfalls
  Query Builder).
- Die Closure-Tabelle wächst mit Knotenzahl × Tiefe. Bei Organigrammen mit einigen hundert Knoten ist das
  unerheblich; sehr lange Knotenlisten sind in Z6 zu prüfen.

## 10. Apps, App-Definition, KI

- Einschränkungen gehören zu den **Rechten einer Rolle** und gehen mit der Rolle in die App-Definition `saft-app/1`
  (additiv `roles[].row_access = [{table, view, formula}]`: Tabelle über ihre uuid, der Baum *sehen* mit `field_key`,
  `path_keys`, `master_key`, `exists.table_key`/`via_key` statt IDs, der Formeltext nur zur Lesbarkeit; Z2d-d). Der
  Installer übersetzt die Schlüssel in IDs und kompiliert den Baum gegen die angelegte Tabelle neu; ein ungültiger
  Baum bricht ab. Beim Aktualisieren gilt eine geänderte Einschränkung als **heikel** (Rechte ändern sich).
- **`app.saft_min`** (neu, Nr. 40): Enthält eine Definition Einschränkungen oder Benutzer-Felder, steht dort die
  kleinste SAFT-Version. Ab 0.12 lehnt der Validator Definitionen für eine neuere Version ab; so verliert eine
  künftige Definition keine Rechte stillschweigend in einer älteren Installation.
- **Freigegebene Tabellen anderer Apps** (B-107 Etappe 5): Die freigebende App bestimmt mit der Freigabe, was andere
  lesen; bis Z5 ohne Einschränkung (Frage 3). Z5 bringt eine **Einschränkung für Leser anderer Apps**.
- **Bäume** gehören zur App: Struktur und Knotenfelder gehen in die App-Definition, die Knoten selbst als Beispieldaten
  (B-002) oder gar nicht, die Zuordnungen von Personen nie.
- **KI:** Der App-Designer kennt den Feldtyp „Benutzer“ (Z1). Später schlägt er bei Rollen wie „Lehrperson“ das
  Benutzer-Feld und die Einschränkung vor, und ein Assistent im Rollenformular übersetzt „nur eigene Kurse“ in die
  Formel; die Person prüft sie mit dem Zähler zur Probe (Z5).
- **KI-Agent und Datenstufen** ([AI_AGENTS.md](AI_AGENTS.md) 5.2, V6): Die Werkzeuge des Agenten lesen über
  `DataTable` und `ReportRunner` und tragen ihre Lesestellen mit `scope: person` ein; die Einschränkungen wirken dort
  also wie für die Person am Bildschirm, sobald Z2 umgesetzt ist. Bis dahin gilt für den Agenten die Tabellenebene wie
  heute. Für Stufe 0 und 1 (Metadaten, Anzahlen) ist das vertretbar; **Stufe 3** (Datensätze ans Modell) ist in Apps
  mit personenbezogenen Einschränkungen erst nach Z2 freizuschalten.

## 11. Etappen

Z1–Z3 für Release v0.12.0, je eine Sitzung, jede Etappe für sich fertig, getestet und committet. Bis Z2d kann niemand
eine Einschränkung anlegen; Commits davor ändern für Anwender nichts.

| Etappe | Inhalt | Aufwand |
|---|---|---|
| **Z1a Benutzer-Feld** | Feldtyp `user` (Ganzzahl mit Index, kein Fremdschlüssel), Auswahl aus aktiven Benutzern mit einer Rolle der App, Anzeige über `UserNames`, „gelöschter Benutzer“, Filter in der Datenansicht (leer, nicht leer, bestimmte, `is_me`), Vorgabe „ich“ | M |
| **Z1b Benutzer-Feld überall** | Import über E-Mail, Export mit Namen, Auswertungen wie Nr. 31, Platzhalter in Dokumenten, `saft-app/1` (Typ, keine Werte), KI-App-Designer, Sicherung und Wiederherstellen | M |
| **Z2a Einschränkung als Formel** | Tabelle `row_restrictions` (Migration), Parser mit Pfaden über mehrere Ebenen, `RowFilterCompiler` (Teilmenge, `exists`, `user()`, Systemspalten), `FormulaCheck` im Kontext Zeilenrecht, FORMULA_SPEC und Konformitätsfälle auf drei Datenbanken, Baum mit Feld-IDs und `Printer`, „wie Master-Tabelle“, Pfade mit Papierkorb, Dienst `RowAccess` (Oder, zu bei Fehler, Schlüssel je Person/Rollen/App), `Usages` (entfernen, deaktivieren, Typwechsel). Noch ohne Wirkung | L |
| **Z2b Durchsetzung in der Oberfläche** | `RowAccessScope`, `withoutRowAccess()` an allen `system`-Stellen, Architekturtest (auch gegen `withoutGlobalScopes()` ohne Argument), `read-sites.json` mit mehreren Einordnungen je Datei, Test zweier Arbeiten verschiedener Personen in einem Prozess, Datenansicht, Detailtabelle, Kaskade, Auswahl und Bezeichnung von Verknüpfungen, Vorschau, Papierkorb, Direktaufruf → 404, `QueryBudgetTest`, Messfall, Sicherheitstests | L |
| **Z2c Übrige Lesestellen** | Auswertungen je Alias, `ReportLinks`, Export, Dokumente, Dateien, Sammeländerung, Kopieren, Import-Zuordnung, Verlauf, Inventur der Query-Builder-Lesestellen, Datenstände, **Plugin-API 1.13** (Schnappschuss, Changelog, Entwicklerhandbuch, Beispiel-Plugins, Hinweis im Systemprotokoll bei Listenern), Sicherheitstests mit Meta-Test | L |
| **Z2d Rollenformular und Ansicht** (umgesetzt 30.11.2026) | Einschränkung *sehen* im Rollenformular (Editor mit Pfaden, Kurzwahl „wie Master-Tabelle“, Zusammenfassung, Zähler, Hinweise), „Eingeschränkte Ansicht“, „Ansicht als Rolle und Person“ (Session, `work_items.simulated_user_id`, Migration), `saft-app/1` mit `row_access` und `saft_min`, Änderungsplan „heikel“, Handbücher | L |
| **Z3a Schreibphase** (umgesetzt 30.11.2026) | Phase „Zeilenrecht“ (Abschnitt 6.1) mit Klammerung je Rolle und Test, `WriteOptions::withoutRowAccessCheck()`, Verknüpfungsziel sichtbar, Import, Sammeländerung, Rückgängig, Papierkorb, Plugin-API (Verhalten, ohne neue Signatur), Meldungen | M |
| **Z3b Ändern im Rollenformular** (umgesetzt 01.12.2026) | zweite Einschränkung „Ändern und Löschen nur, wenn …“, Knöpfe je Zeile, App-Definition, Handbücher | M |
| **Z3c Text in Einschränkungen** (umgesetzt 01.12.2026, nachträglich in v0.12.0) | Text und Nummernkreis mit `=`/`<>` ohne Gross-/Kleinschreibung über den Dialekt (Nr. 41), Hinweise im Rollenformular, Konformitätsfälle | M |
| **Z4 Personen-Tabellen** (umgesetzt 11.12.2026, v0.18.0, #142) | `me('tabelle')`, `has_role()`, Bausteine „Eigener Datensatz“ und „Rollen der App“, Zusammenfassung, Zähler, App-Definition (`saft_min` 0.18.0), Konformitätsfälle; Prüfstein Musikschule: `lehrperson = me('musikschule_lehrpersonen')` sieht dieselben Kurse wie `lehrperson.benutzer = user()` (Test, Demo unverändert) | M |
| **Z5 Über App-Grenzen** | Einschränkung für Leser anderer Apps auf freigegebenen Tabellen; KI-Assistent im Rollenformular | später |
| **Z6 Hierarchien** | Bäume und Knoten (`hierarchy_nodes`), Closure-Tabelle, Zuordnung Person → Knoten mit „inklusive untergeordnete“, Hauptknoten und gültig ab/bis, Feldtyp „Knoten“ (Spalte je Baum) mit Vorbelegung, `within()`, Kurzwahl im Rollenformular, Werkzeug „Knoten auflösen“, App-Definition | später |

Reihenfolge im Release: E1 → E2 (I18N.md) → Z1a → Z1b → Z2a → Z2b → Z2c → Z2d → Z3a → Z3b → Z3c; Browser-Suite auf
`release/0.12`.

## 12. Abgrenzung

- **Rechte auf Feldebene** (z. B. Lohn nur für die Personalabteilung) sind ein eigenes Thema. Sie berühren
  Formulare, Spalten, Export, Auswertungen und Dokumente ähnlich breit und sollten erst nach Z2 angegangen werden,
  damit die Durchsetzung dort schon steht.
  *Nachtrag 15.12.2026 (B-265/E1, #246, ARCHITECTURE Nr. 103):* Feldrechte bleiben zurückgestellt (Entscheid
  12.12.2026). Stattdessen hat die Ansicht eines Menüeintrags „Datentabelle“ ein eigenes Formular (Felder im
  Formular, davon nur lesen). Das ist eine Ansicht, keine Berechtigung: `DataView::resolve()` löst sie je Person auf
  (Super-Admin und Verwaltung der Tabelle immer voll), der Schreibweg lehnt aus der Ansicht nicht gezeigte und nur
  lesbare Felder ab (`ViewWriteGuard`). Vor dem Lesen schützt sie nicht (Export, Auswertungen, Dokumente, Verlauf,
  Assistent); Vertrauliches gehört in eine eigene 1:1-Detailtabelle mit eigenem Tabellenrecht und Zeilenrechten.
  Echte Feldrechte, falls später: Kennzeichen „vertraulich“ am Feld mit einem Recht je Tabelle, zentral an
  `DataView::resolve()` angeschlossen, keine Matrix Rolle × Feld.
- **Rechte in angebundenen Tabellen:** Einschränkungen wirken auch dort, über eigene Spalten und Pfade innerhalb
  derselben Verbindung (Abschnitt 4.2). Die fremde Datenbank selbst bleibt ungeschützt.
- **Datenbank-eigene Zeilenrechte** (Row Level Security in PostgreSQL) sind nicht portabel zu MariaDB und MySQL und
  arbeiten mit Datenbank-Benutzern statt mit SAFT-Benutzern. Verworfen.

## 13. Fragen

Entschieden am 29.11.2026 mit der Planung von v0.12.0 (die Fragen bleiben zur Nachvollziehbarkeit stehen):

1. **Bezeichnung nicht sichtbarer verknüpfter Datensätze:** anzeigen oder als „nicht sichtbar“ verbergen?
   **Entschieden:** anzeigen, nicht verlinken; sonst sind Bestellungen ohne Kunde unverständlich.
2. **Aus der eigenen Sicht schieben:** Darf eine Person einen Datensatz so ändern, dass sie ihn danach nicht mehr
   sieht? **Entschieden:** nein, Übergaben macht eine Rolle ohne Einschränkung.
3. **Freigegebene Tabellen anderer Apps:** Einschränkung für fremde Leser, oder lesen andere Apps nur ungefiltert bzw.
   gar nicht? **Entschieden:** bis Z5 wie heute ungefiltert, weil die Freigabe ausgewählter Felder ein bewusster
   Entscheid der freigebenden App ist (Admin-Handbuch); Z5 bringt die Einschränkung für fremde Leser.
4. **Protokoll:** Einträge zu nicht sichtbaren Datensätzen ausblenden oder die ganze Protokollseite nur Rollen ohne
   Einschränkungen zeigen? **Entschieden:** `activity_log.view` bleibt das Recht auf das ganze Protokoll, mit Hinweis
   im Rollenformular; der Verlauf am Datensatz folgt dessen Sichtbarkeit.
5. **Personenmerkmale aus dem SSO** (z. B. Abteilung aus einem OIDC-Claim) zusätzlich zu `me('tabelle')`? Vorschlag:
   erst bei Bedarf, denn `me()` deckt das mit App-Daten ab. **Entschieden (Z4, 11.12.2026, Nr. 77 Punkt 6):** nicht
   jetzt, erst bei Bedarf.
6. **Und statt Oder** zwischen Rollen? **Entschieden:** nein; stattdessen eigene Rollen.
7. **Knoten als Systemtabelle oder als Tabelle der App?** Vorschlag: Systemtabelle `hierarchy_nodes` mit festen
   Feldern. *Offen bis Z6.*
8. **Und/Oder über mehrere Bäume:** Und als Vorgabe der Kurzwahl (Vorschlag), Oder nur über eine Formel, oder je
   Rolle wählbar? *Offen bis Z6.*
9. **Vorbelegung des Knotens beim Anlegen:** Hauptknoten der anlegenden Person (Vorschlag), oder je Tabelle aus einem
   anderen Feld ableitbar (z. B. Auftrag erbt den Knoten des Kunden über „Wert übernehmen aus“)? *Offen bis Z6.*
10. **Bäume über App-Grenzen:** Soll ein Baum für alle Apps gelten (installationsweit) statt je App? *Offen bis Z6.*
11. **Kurzwahl und Detailtabellen** (neu 29.11.2026; für Formeln entschieden mit „wie Master-Tabelle“, Abschnitt 4.2, für Bäume offen bis Z6): Gilt die Kurzwahl „nach Baum“ in einer Tabelle ohne Knotenfeld
    automatisch über die Verknüpfung zum Master (`within(auftrag.einheit)`), statt dass jede Detailtabelle ein eigenes
    Knotenfeld führt? Vorschlag: ja, eine Ebene zum Master; so tragen nur Master-Tabellen das Feld, und es gibt keine
    Felder auf Vorrat. Kostet je Detailtabelle eine Unterabfrage. *Offen bis Z6.*
12. **Speicherort des Knotens:** **Entschieden 29.11.2026:** eine Spalte je Baum (Abschnitt 5.2); JSON verworfen,
    Zuordnungstabelle nur bei Mehrfachzuordnung.
13. Weitere Entscheide der Planung 29.11.2026: `user()` nur im Kontext Zeilenrecht bzw. Regel; eigene Tabelle
    `row_restrictions`; Verknüpfungsziel muss sichtbar sein; Pfade nur innerhalb einer Verbindung; ungültige
    Einschränkung lässt nichts durch; Plugin-Listener lesen gefiltert, Systemlogik über `withoutAuthorization()`;
    Plugin-API 1.13 an Z2 (I18N E3 dann 1.14).
Die Entscheide 14, 16 und 17 sind **Vorentscheide**: Die Sitzung der Etappe bestätigt sie oder ändert sie mit
Begründung und hält das im Abschnitt „Ergebnis“ des Etappen-Issues fest.

14. **Entscheide zur Umsetzung von Z1a** (29.11.2026, nach Empfehlung; Vorplanung in #86):
    - **Z1-a Vorbelegung „ich“** setzt der Schreibweg: `WritePhases::beforeSave` beim Anlegen, neben „Übernehmen aus“,
      wenn das Feld leer und die Option „mit der anlegenden Person vorbelegen“ an ist. Sie wirkt damit gleich für
      Oberfläche, Import, Kopieren und Plugin-API; die Reihenfolge der Phasen bleibt, es kommt ein Schritt dazu.
    - **Z1-b Gelöschte Benutzer** erscheinen als „gelöschter Benutzer (#5)“, auch bei den Systemspalten „angelegt
      von“/„geändert von“ (heute „#5“). Inaktive Benutzer sind nicht wählbar, ein gespeicherter Wert wird angezeigt.
    - **Z1-c Formeln:** Benutzer-Felder sind in Formeln gesperrt (`FormulaCheck`), bis Z2a den Kontext Zeilenrecht
      bringt.
    - **Z1-d Typwechsel** zu oder von „Benutzer“ ist nicht erlaubt (`DynamicSchemaService`).
    - **Ergebnis (29.11.2026, umgesetzt, #86):** Z1-a bis Z1-d bestätigt. Zusätzlich entschieden: (1) „(ich)“ gilt
      auch im Filter der Systemspalten „angelegt/geändert von“; (2) die angemeldete Person ist immer wählbar, auch ohne
      Rolle der App (z. B. Super-Admin), weil der Schreibweg sie ohnehin vorbelegt; (3) „Übernehmen aus“ geht für
      Benutzer-Felder nur aus einem anderen Benutzer-Feld und schliesst die Vorbelegung aus; (4) Excel-/CSV-Export
      zeigt schon in Z1a den Namen, Import-Zuordnung, Auswertungen und Dokumentfelder lassen Benutzer-Felder bis Z1b
      aus; (5) ein beim Anlegen bewusst geleertes Feld mit Vorbelegung bekommt trotzdem die anlegende Person (Folge von
      Z1-a, im Hilfetext genannt). Die Prüfung „nur wählbare Benutzer“ macht in Z1a das Formular; im Schreibweg folgt
      sie mit Z1b-b. Nachtrag zu Nr. 40 in ARCHITECTURE.
15. **Entscheide aus dem Review** (29.11.2026, alle elf Vorschläge übernommen; Nachträge zu Nr. 37–40):
    `withoutGlobalScopes()` ohne Argument verboten (§7); `RowAccess` je Person, simulierten Rollen, simulierter Person
    und App (§3); Klammerung *sehen* ∧ *ändern* je Rolle, Oder nur über Rollen mit dem Recht (§6.1); Hinweis im
    Systemprotokoll bei Plugin-Listenern (§7); Felder über ID im Baum, Umbenennen frei, Typwechsel und Deaktivieren
    gesperrt (§3); Benutzer-Feld nur mit Benutzern einer Rolle der App (§4.3); mehrere Einordnungen je Datei in
    `read-sites.json` (§7); „wie Master-Tabelle“ (§4.2); Messfall mit zwei Rollen (§9); Pfade mit Papierkorb (§4.2);
    Datenstände (§7).
16. **Entscheide zur Umsetzung von Z1b** (29.11.2026, nach Empfehlung; Vorplanung in #87):
    - **Z1b-a Import** über die E-Mail, sonst über den eindeutigen Namen, beides nur unter Benutzern mit einer Rolle
      der App; ein Export lässt sich so wieder importieren.
    - **Z1b-b Prüfung beim Schreiben:** `RecordChecker` verlangt bei geändertem Wert einen vorhandenen Benutzer; die
      Rolle der App wird nicht erzwungen (Plugins und Verwaltung dürfen andere zuweisen).
    - **Z1b-c Dokumente:** `{feld}` ergibt den Namen, `{feld.email}` die E-Mail.
    - **Z1b-d App-Export:** Filter auf bestimmte Benutzer entfallen wie bei den Systemspalten (Nr. 31), `is_me` bleibt.
    - **Z1b-e `app.saft_min`** nur, wenn die App etwas enthält, das eine Mindestversion braucht; für Benutzer-Felder
      `0.12.0`.
    - **Z1b-f Excel-/CSV-Export** nur mit dem Namen.
    - Ein Begriff „Person“: `SystemFields::isPerson()` erkennt auch Benutzer-Felder, Auswertungen und Export gehen
      denselben Weg wie die Systemspalten.
    - **Ergebnis (30.11.2026, umgesetzt, #87):** Z1b-a bis Z1b-f bestätigt. Abweichungen: (1) Import nur unter den
      wählbaren Benutzern des Formulars (aktiv, Rolle der App, die importierende Person), auch „Name (E-Mail)“ wird
      erkannt; ein inaktiver oder gelöschter Benutzer lässt sich nicht wieder importieren. (2) Der Validator vergleicht
      `saft_min` mit `max(saft.version, 0.12.0)`, weil `saft.version` erst beim Release nachgeführt wird. (3) Die KI
      schlägt Benutzer-Felder ohne Vorbelegung vor (Grenze der Grammatik). (4) Kopieren bleibt ohne Prüfung im
      `RecordChecker` (übernimmt die ID des Originals). (5) Die Prüfung beim Schreiben gilt mit `references`, also für
      Plugin-API, Sammeländerung und Rückgängig; der Import sichert die Existenz schon bei der Zuordnung. Nachtrag zu
      Nr. 40 in ARCHITECTURE.
17. **Entscheide zur Umsetzung von Z2a** (29.11.2026, nach Empfehlung; Vorplanung in #88):
    - **Z2a-a** (*abgelöst durch Z3c, Nr. 23*) keine freien Textfelder in Einschränkungen (Kollation), erlaubt sind Auswahl, Zahl, Dezimal, Datum,
      Datum/Zeit, Ja/Nein, Verknüpfung, Benutzer, Nummernkreis und die Systemspalten.
    - **Z2a-b** `<`/`>` nur bei Zahl und Datum, Auswahl nur `=`/`<>`.
    - **Z2a-c** `exists()` ohne Papierkorb, Pfade und `master()` mit Papierkorb.
    - **Z2a-d** `master(x)`: Master für die Person sichtbar (alle Rollen); leeres Feld → nicht sichtbar.
    - **Z2a-e** höchstens 5 Ebenen, Zyklen abgelehnt.
    - **Z2a-f** gespeichert nur der Baum mit IDs.
    - **Z2a-g** `user()` ohne Person leer, Bedingung nicht erfüllt.
    - **Z2a-h** `RowRestriction` mit `LogsActivity`.
    - **Ergebnis (30.11.2026, umgesetzt, #88):** Z2a-a bis Z2a-h bestätigt, Z2a-a ohne Nummernkreise (Z2a-a′). In der
      Sitzung dazu entschieden: **Z2a-i** leer nur als `isblank(x)`, `= ''` abgelehnt (nach der Leer-Regel immer 0);
      **Z2a-j** Vergleich nur Feld/Pfad/Systemspalte gegen Wert oder `user()`, kein Feld gegen Feld; **Z2a-k** keine festen
      IDs von Benutzern und Datensätzen; **Z2a-l** Werte beim Speichern geprüft (Auswahl gleich geschrieben, Datum
      `'JJJJ-MM-TT'`, Ganzzahl ganz); **Z2a-m** Benutzer-Felder bleiben in Feldformeln gesperrt; **Z2a-n** eigener
      `RowFilterAnalyzer`, `FormulaCheck` unverändert; **Z2a-o** Spalten `view_filter`/`change_filter`; **Z2a-p** ohne
      Person alle, direkte Rechte wie eine Rolle ohne Einschränkung, eine ungültige Einschränkung sperrt nur ihre Rolle.
      Weiter: `exists(kind, bedingung[, verknüpfung])`; Kreise über `master()` zählen auch über `exists()`; `isblank()` über
      einen Pfad ist auch bei leerer Verknüpfung erfüllt; Wert links wird umgedreht (`3 > stufe`). Der Schlüssel von
      `RowAccess` entsteht bei jedem Aufruf aus dem Zustand, `WorkRunner` bleibt unverändert. Gesperrt ist zusätzlich das
      Ändern des Ziels einer verwendeten Verknüpfung und das Löschen einer Tabelle, die eine andere in `exists()` nennt.
      Nachtrag zu Nr. 38 in ARCHITECTURE.
18. **Entscheide zur Umsetzung von Z2b** (30.11.2026, nach Empfehlung; #89):
    - **Z2b-a′** Der Scope holt die Tabelle über `DynamicRecord::customTable()` (`CustomTableLookup`, ohne Abfrage).
      Einschränkungen sind auf allen Tabellen erlaubt, auch auf angebundenen ohne Schlüssel: „keine“ ist
      `whereIn(spalte, [])` = `0 = 1` über irgendeine Spalte.
    - **Z2b-b** `withoutRowAccess()` als lokaler Scope am Model (geplant als Builder-Makro; der lokale Scope ist für
      Larastan typisiert). Architekturtest 4 vergleicht je Datei die Aufrufe mit der Summe der `system`-Stellen,
      `read-sites.json` erlaubt `"sites": [{scope, count, reason}, …]`; Architekturtest 7 verbietet
      `withoutGlobalScopes()` ohne Argument und `newQueryWithoutScopes()` ausserhalb des Models.
    - **Z2b-c** Nicht sichtbare verknüpfte Datensätze: Text ohne Link, ohne Kennzeichnung. Die Liste holt dafür, nur bei
      eingeschränkter Zieltabelle, eine Spalte `feld__visible` als Unterabfrage mit dem Scope (keine Abfrage je Zeile).
    - **Z2b-d** Ein Datensatz in `?sel=`, der nicht vorhanden oder nicht sichtbar ist, ergibt beim Aufruf über die
      Adresse 404, beides gleich; Klicks kürzen den Pfad wie bisher, ein vorhandener, nicht zugehöriger Datensatz
      ebenfalls.
    - **Z2b-e** Die Versionsprüfung des Writers (`currentRow()`) bleibt im Model ohne Scopes; die Phase in Z3a prüft das
      Recht selbst.
    - **Z2b-f** Die Eloquent-Lesestellen von Z2c (Export, Dokumente, Dateien, Sammeländerung, Kopieren, Import,
      `DataTable`) sind ab Z2b gefiltert; Z2c bringt ihre Tests, die Plugin-API 1.13 und die Query-Builder-Lesestellen.
    - **Z2b-g** `QueryBudgetTest`: eine Abfrage `row_restrictions` je Request und Klick für eine Person mit Rollen (auch
      ohne Einschränkung), keine für den Super-Admin; die Grenzen 50/35 gelten unverändert.
    - **Z2b-h** Messfall `RowAccessMeasureTest` (nur mit `SAFT_MEASURE=1`): 50 000 Lagerbewegungen, zwei Rollen mit
      Pfaden. Anzahl und erste Seite: MySQL 17/67 ms → 40/83 ms, MariaDB 15/18 ms → 37/32 ms, PostgreSQL 12/14 ms →
      38/33 ms. `whereExists` je Rolle ist nicht nötig.
    - **Z2b-i** (in der Sitzung entschieden) Ohne Recht *sehen* auf die Tabelle filtert der Scope nicht
      (`RowAccess::forScope()`); `RowAccess::rule()` und `master()` bleiben streng.
    - Nebenbei behoben: Die Bezeichnung einer Verknüpfung auf die eigene Tabelle (z. B. Obergruppe) blieb in der Liste
      leer; die Unterabfrage liest jetzt mit Alias, der Scope erkennt ihn.
19. **Entscheide zur Umsetzung von Z2c** (30.11.2026, nach Empfehlung; #90; geteilt in Teil A und Teil B):
    - **Z2c-a** `RowFilter::apply($query, $table, $alias)` als eigene Klasse mit der Regel des Scopes (`forScope()`);
      Auswertungen prüfen das Tabellenrecht schon selbst, Tabellen hinter einer Schnittstelle werden übersprungen
      (Frage 3).
    - **Z2c-b** Joins in der `ON`-Bedingung über die vorhandene Closure; Unterabfragen und Bindings bleiben im
      `JoinClause`, kein Raw-SQL, keine Änderung an den Dialekten.
    - **Z2c-c** Datenstände: eigene Spalten der Kopie; Pfade und `master()` auf den Datenstand des Masters (derselbe wie
      in der Auswertung, sonst der neueste), ohne Stand nicht erfüllt (`SnapshotSources`). Abweichung vom 29.11.: Der
      lebende Master liegt auf einer anderen Verbindung.
    - **Z2c-d** Fehlt eine Spalte im Datenstand, gilt die Einschränkung als ungültig (nichts für ihre Rolle), Log
      `row_access.snapshot_column`; die Auswertung läuft.
    - **Z2c-e** Abdeckung einer Verknüpfung für Auswertungen (`ReportLinks`) zählt, was die Person sieht.
    - **Z2c-f** Teil `query_builder` in `read-sites.json`, Architekturtest 8: `person` ⇔ `RowFilter::apply()`.
    - **Z2c-g** `forMorphType()` in der Inventur (RecordLink, Activity, DynamicAwareMorphTo): `person`, Link und Subjekt
      nur für sichtbare Datensätze.
    - **Z2c-h** Plugin-API 1.13: `DataTable` hat eine private Lesestelle `records()` für `query()`, `find()` und das
      Auflösen eines Schlüssels (`update`, `delete`, `version`, Dateien): gefiltert, solange `authorizing` an ist, sonst
      `withoutRowAccess()`; in `read-sites.json` `person` 1, `system` 1. Direkte Abfragen eines Plugins über
      `DynamicRecord` bleiben gefiltert. Keine neuen Klassen, Schnappschuss mit Version 1.13.
    - **Z2c-i** Hinweis bei Listenern: `PluginRegistry::listen()` führt den Handler im scoped `PluginListenerScope` aus
      (Stapel von Plugin-IDs); `RowAccessScope::apply()` meldet über `noticeFiltered()` einmal je Plugin und Tabelle je
      Instanz `Log::notice('row_access.listener_filtered', [plugin, table])`, wenn die Regel nicht „alle“ ist. Keine
      zusätzliche Abfrage; mit `withoutAuthorization()` fehlt der Scope, also kein Hinweis.
    - **Z2c-j** Meta-Test: Attribut `#[CoversReadSite('app/…')]` (`tests/Support`, Klasse oder Methode, wiederholbar),
      in `tests/Feature` als Text gesucht; jede `person`-Datei beider Teile der Inventur braucht ≥ 1 Treffer, ein Attribut
      auf eine Datei, die nicht `person` ist, schlägt fehl.
    - **Z2c-k** Der Meta-Test ist eine eigene Unit-Klasse `ReadSiteCoverageTest`, nicht Architekturtest 9: Die
      Architekturtests prüfen Regeln am App-Code, der Meta-Test durchsucht die Tests.
    - **Z2c-l** Beispiel-Plugins: Listener (`LockArticleNumber`, `StockLedger`, `MinimumStockAlert`, `School`,
      `WaitingListHint`, `RoomCapacityHint`) lesen mit `withoutAuthorization()` und nennen das Risiko im Kommentar.
      `lager-tafel` liest auf Seiten mit Rechten (gefiltert), `lager-umbuchung` nur in Listenern. Die Seiten *Stundenplan*
      und *Präsenz erfassen* von `musikschule-planung` zeigten Kurse, Lektionen und Anmeldungen ohne Zeilenrechte; die
      Umstellung (Personen-Daten mit Rechten, Stammdaten ohne; verlangt das Tabellenrecht *sehen*) ist mit
      EdElling/SAFT-XT-planung#138 (B-197) am 05.12.2026 umgesetzt (Abschnitt 7).
    - **Z2c-m** Die Entdoppelung des Hinweises liegt im `PluginListenerScope` (je Request bzw. Arbeit), nicht im Dienst
      `RowAccess`.
    - **Ergebnis Teil A (30.11.2026):** Z2c-a bis Z2c-g umgesetzt. In der Sitzung dazu entschieden: Der Join für die
      Bezeichnung eines Verknüpfungsfelds ist immer ein eigener Join ohne Zeilenrechte, sonst verschwände die
      Bezeichnung, sobald ein Pfadfeld über dieselbe Verknüpfung liest (Frage 1). Zeilenrechte folgen der angemeldeten
      Person (`auth()`), nicht dem an `ReportRunner::run()` übergebenen Benutzer; Arbeiten laufen als die startende
      Person (Nr. 19).
    - **Ergebnis Teil B (30.11.2026):** Z2c-h bis Z2c-m umgesetzt. Sicherheitstests zu allen `person`-Lesestellen
      (`RowAccessSitesTest`: Export, Datei-Download → 404, Sammeländerung – Auswahl schlägt bei einem nicht sichtbaren
      Datensatz fehl und ändert nichts, Vorschau und Rücknahme überspringen –, Kopieren nur sichtbare Kinder,
      Import-Zuordnung „nicht gefunden“, `RelationPreview`, `RecordLink`/`Activity`/`DynamicAwareMorphTo`;
      `DocumentRowAccessTest`: Dokumente nur für sichtbare Datensätze, `RecordContext` ohne nicht sichtbare Verknüpfung
      und Positionen, Vorschau nur mit sichtbaren Beispielen; `PluginRowAccessTest`: API 1.13 mit und ohne
      `withoutAuthorization()`, Hinweis genau einmal). Alle vorhandenen Lesestellen waren schon gefiltert, kein Code musste
      nachgezogen werden; neu nur `PluginListenerScope` (scoped im `AppServiceProvider`) und `DataTable::records()`. Trait
      `Tests\Concerns\RestrictsRows` für Rollen mit Einschränkungen. Grün auf PostgreSQL, MySQL und MariaDB.
20. **Entscheide zur Umsetzung von Z2d** (30.11.2026, nach Empfehlung; #91):
    - **Z2d-a Formeleingabe:** Textarea und Bausteine des Table-Designers wiederverwendet (`data-formula-input`,
      `filament.components.formula-picker`), eigene Bausteine für den Kontext Zeilenrecht in `RowRestrictionFields`;
      Pfade eine Ebene tief als Bausteine, tiefere tippt man; Kurzwahl „wie Master-Tabelle“ je Verknüpfung.
      *Nachtrag 04.12.2026 (B-209 E2, ARCHITECTURE Nr. 46):* Die Bausteine stehen jetzt im Formeleditor (Kontext
      `RowAccess`), je Bedingung ein eigener Editor; `formula-picker.blade.php` ist entfernt.
    - **Z2d-b Zähler:** `RowAccess::ruleForPerson($person, $tabelle, $baum)` baut die Regel für die gegebene Person
      (`user()` = sie, `master()` über ihre Rollen), ohne die Anmeldung zu wechseln; `RowRestrictionProbe` zählt sichtbar
      und gesamt mit `withoutRowAccess()` – beide `system` in `read-sites.json`, weil der Filter der angemeldeten Person
      an beiden Stellen falsch wäre.
    - **Z2d-c Hinweis:** in der Liste (Text über der Tabelle, nicht im Subheading) und je Detailtabelle (Beschreibung);
      genannt werden alle Rollen mit Recht *sehen* und Einschränkung, keiner, wenn eine Rolle alles zulässt.
    - **Z2d-d `row_access`:** Baum mit uuids (`RowFilterKeys`), Formeltext nur zur Lesbarkeit; Validator prüft die
      Schlüssel, der Installer kompiliert `print(baum)` gegen die angelegte Tabelle; ein ungültiger Baum bricht die
      Installation ab (sonst sähe die Rolle stillschweigend alles); eine Kopie (`asCopy()`) setzt die Schlüssel über die
      Abbildung alter → neuer Schlüssel um.
    - **Z2d-e Person wählen:** optionales durchsuchbares `Select` auf der Seite „Ansicht als Rolle“; der Menüeintrag
      bleibt, das Band nennt Rollen und Person („…, als Anna Muster“); Protokoll mit Person.
    - **Z2d-f Arbeiten:** Migration 111 `work_items.simulated_user_id` (ohne Fremdschlüssel wie Benutzer-Felder),
      `WorkService::create()` schreibt, `WorkRunner::within()` wendet an; eine gelöschte Person wird weggelassen.
    - **Z2d-g `RowAccess`:** Schlüssel mit der Person als drittem Teil; `user()` unter der Ansicht die gewählte Person,
      sonst leer (Z2a-g bleibt).
    - **Z2d-h Kopieren:** `Role::copyAs()` kopiert Einschränkungen der Tabellen der Ziel-App.
    - **Z2d-i Hinweise:** Felder im Baum ohne Index (`needsIndex()` falsch und nicht eindeutig) als Hilfetext;
      `activity_log.view` angehakt und eine Einschränkung gesetzt → Callout.
    - **Z2d-j** (vom Nutzer entschieden): eigener Reiter **Zeilenrechte** nach **Tabellenrechte** (so heisst der Reiter
      „Datenrechte“ jetzt); der Abschnitt ist immer aufgeklappt, die Zeilen der Tabellen anfangs zugeklappt (die Zusammenfassung
      steht in der Kopfzeile), mit genau den Tabellen, die im Reiter Tabellenrechte ein Recht haben.
      Dafür meldet die Matrix jeden Haken live an den Server (`DataPermissionMatrix::live()`); beim Laden des Formulars
      kommen die Tabellen aus den gespeicherten Rechten, damit die Formelfelder ihren Text bekommen. Ohne Recht *sehen*
      wirkt die Bedingung nicht (Z2b-i), der Hilfetext sagt das.
    - **Ergebnis (30.11.2026, umgesetzt, #91):** Z2d-a bis Z2d-j umgesetzt. Zusammenfassung `RowFilterSummary` mit
      Bezeichnungen der Felder (Pfad mit „›“), Auswahlwerte mit ihrer Bezeichnung, Ja/Nein als Ja/Nein, `and`/`or`
      geklammert, wo die Stufe wechselt. Lesestellen: `RowRestrictionProbe` `system` 2. `QueryBudgetTest` bleibt bei
      +1 (`RowAccessHintTest`). Plugin-API unverändert (1.13). Handbücher: Anwender 4.1, FAQ „Ich sehe nicht alle
      Datensätze“, Admin Kap. 2 (Bedingung, Bausteine, Kurzwahl, Zusammenfassung, Zähler, Hinweise, hingenommene
      Punkte, Ansicht als Rolle und Person) und Kap. 12, Entwickler Kap. 19 und App-Definition, je de/en/fr/it bzw.
      de/en. Browser: `RowAccessTest` (ROL-27 bis ROL-29). Nachtrag zu Nr. 37 und 40 in ARCHITECTURE.
21. **Entscheide zur Umsetzung von Z3a** (30.11.2026, nach Empfehlung; #92):
    - **Z3a-a** Wiederherstellen aus dem Papierkorb prüft mit `update` (wie §6), endgültiges Löschen mit `delete`.
    - **Z3a-b** Auch die Herkünfte `direct` und `work` werden geprüft, sobald eine Person angemeldet ist; sonst wäre
      `$record->save()` im eigenen Code eine Lücke. Ausgenommen sind `recompute`, `seed` und `numbering`.
    - **Z3a-c** Beim Kopieren entfällt die Prüfung des Verknüpfungsziels (die Kopie übernimmt die ID des Originals,
      wie Z1b (4)); die Zeilenprüfung bleibt.
    - **Z3a-d** Angebundene Tabelle ohne eindeutigen Schlüssel mit Einschränkung: Ablehnung (`denied`).
    - **Ergebnis (30.11.2026, umgesetzt, #92):** Z3a-a bis Z3a-d bestätigt. In der Sitzung dazu entschieden:
      **Z3a-e** Hat die Person das Recht der Aktion gar nicht, filtert die Phase nicht (`RowAccess::forWrite()`), wie
      beim Lesen (Z2b-i): Das Tabellenrecht prüfen die Einstiegsstellen; `rule()` allein hätte jeden Schreibvorgang
      ohne Recht abgelehnt, auch Listener und eigenen Code, die nie über die Oberfläche gehen. **Z3a-f** Das
      Verknüpfungsziel folgt der Sicht der Auswahl im Formular (`forScope()` der Zieltabelle), dritter Code
      `row_access.target_hidden`. **Z3a-g** Die Option heisst `WriteOptions::withoutRowAccessCheck()`, nicht
      `withoutRowAccess()`: Architekturtest 4 zählt diesen Aufruf textuell als Lesestelle. Sie wird über `nested()`
      vererbt und gesetzt von `Recalculator::propagate()`, der Rücknahme eines Imports und `DataTable` nach
      `withoutAuthorization()`. **Z3a-h** Der Import meldet jede `BusinessRuleException` eines Schreibvorgangs mit der
      Zeilennummer (`import.records.row_error`). Neue Klasse `RowWriteGuard` (`system` 2 in `read-sites.json`), keine
      Migration, Plugin-API unverändert (1.13, Changelog ergänzt). Ist die Regel „alle“, kostet die Phase keine
      Abfrage; sonst je Prüfung ein `exists()`. Tests `RowAccessWriteTest` (Ändern, Anlegen, Löschen, Papierkorb,
      aus der Sicht schieben, Klammerung getrennt für `update`/`delete`, Verknüpfungsziel, Ausnahmen, Plugin-API,
      Import, Sammeländerung, Rückgängig, Abfragen; pgsql, MySQL, MariaDB), Browser `RowAccessTest` (ROL-30 bis
      ROL-32). Handbücher: Anwender 4.1, FAQ (neue Frage), Admin Kap. 2,
      Entwickler (Plugin-API, Changelog 1.13, Schreibweg), je de/en/fr/it bzw. de/en. Nachtrag zu Nr. 39 in
      ARCHITECTURE.
22. **Entscheide zur Umsetzung von Z3b** (01.12.2026, nach Empfehlung; #93):
    - **Z3b-a** Das zweite Feld erscheint nur bei einem Recht *Anlegen*, *Bearbeiten* oder *Löschen*; es wird über das
      erste gespeichert (eine Zeile `row_restrictions` mit beiden Bäumen, entfällt, wenn beide leer sind).
    - **Z3b-b** Die Knöpfe Bearbeiten, Löschen und Wiederherstellen (wie *ändern*) folgen `forWrite()`; eine Abfrage je
      Seite über die Schlüssel der geladenen Seite, keine, wenn jede Rolle mit *sehen* das Recht der Aktion ohne
      Einschränkung *ändern* hat (`changesAllVisible()`). Ein bereits geöffnetes Formular bleibt sichtbar.
    - **Z3b-c** Zähler zur Probe mit „Davon änderbar“ (*sehen* ∧ *ändern* derselben Rolle); die Bausteine fügen in das
      zuletzt angeklickte Formelfeld ein.
    - **Z3b-d** App-Definition: `row_access[].change`/`change_formula`, ein Eintrag braucht `view` oder `change`.
    - **Ergebnis (01.12.2026, umgesetzt, #93):** Z3b-a bis Z3b-d bestätigt, GUI am 01.12.2026 abgenommen. Neue Klasse
      `ChangeableRecords` (`system` 1 in `read-sites.json`), keine Migration, Plugin-API unverändert. Tests
      `RowAccessButtonsTest` (Liste, Klammerung, Papierkorb, Details, Detailtabelle, genau eine Abfrage mehr),
      `RoleRowRestrictionTest`, `AppDefinitionTest`, `AppInstallerTest`; Browser `RowAccessTest` ROL-33 und ROL-34.
      Handbücher: Anwender 4.1, FAQ (neue Frage), Admin Kap. 2, Entwickler (Zeilenrechte, App-Definition), je
      de/en/fr/it bzw. de/en. Nachtrag zu Nr. 39 in ARCHITECTURE.
23. **Entscheide zu Z3c, Text in Einschränkungen** (01.12.2026, nach Abnahme von Z3b gewünscht; #139):
    - **Z3c-a** Text (einzeilig) und Nummernkreis mit `=`/`<>`; `<`/`>` und mehrzeiliger Text bleiben abgelehnt.
    - **Z3c-b** Vergleich ohne Gross-/Kleinschreibung, sonst genau (Akzente, Leerzeichen am Ende, ß ≠ ss), über
      `QueryDialect::whereTextEquals()`. Bewusste Abweichung vom Feldkontext, in dem `=` genau bleibt.
    - **Z3c-c** Hinweise im Rollenformular statt Fehler: Textvergleiche ohne Index, Wert ohne Treffer („Schreibweise
      prüfen“).
    - **Ergebnis (01.12.2026, umgesetzt, #139):** Z3c-a bis Z3c-c bestätigt, GUI mit Z3b abgenommen; geprüft an der
      Musikschule (`kursart.bezeichnung = 'einzel 45'` trifft 10 von 21 Kursen, `'Einzel45'` keinen, mit Hinweis). Neue
      Klasse `RowFilterTextCheck` (`system` 1), Methode `whereTextEquals()` in beiden Dialekten, elf
      Konformitätsfälle (Fälle nur in der Schreibweise im Kontext `row`), keine Migration. Tests
      `RowFilterCompilerTest`, `FormulaConformanceTest` (pgsql, MySQL, MariaDB), `RoleRowRestrictionTest`; Browser
      ROL-33. FORMULA_SPEC §13, neue Entscheidung Nr. 41 in ARCHITECTURE.
