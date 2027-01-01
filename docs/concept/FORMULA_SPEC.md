# Spezifikation der Formelsprache

Stand: 01.01.2027 (`verknüpfung.feld` in persönlichen und einmaligen Abläufen und im Nachfilter einer Auswahl, B-259, ARCHITECTURE Nr. 119, Abschnitte 16 und 17); 12.12.2026 (KI-Hilfe im Formeleditor „Formel aus Worten“ und „Formel erklären“, Anleitung fürs Modell aus dem Formelkontext, B-267, ARCHITECTURE Nr. 85, Abschnitt 1; kein neuer Funktionsumfang); 12.12.2026 (Formeleditor im Formular „Ablauf“ der Läufe, B-261, ARCHITECTURE Nr. 84, Abschnitt 17; kein neuer Funktionsumfang); 11.12.2026 (Kontext Regel gebaut: `changed`, `old`, `isblank`, `user`, `has_role` als feste Werte, B-142 P2.1, ARCHITECTURE Nr. 78, Abschnitte 2, 11 und 18); 11.12.2026 (`me('tabelle')[.feld]` und `has_role('Name')` im Kontext Zeilenrecht gebaut, B-020 Z4, ARCHITECTURE Nr. 77, Abschnitte 2, 11 und 13; Konformitätsfälle mit eigenem Datensatz `me.…` und Rollen `roles`); 09.12.2026 (Feld eines Parameters „Datensatz“ `param(x).feld`, auch über Verknüpfungen, leerer Text `''` im Vergleich ist leer, B-234, Nachtrag zu ARCHITECTURE Nr. 63, Abschnitte 5, 16 und 17); 09.12.2026 (der Datensatz selbst in der Auswahl, `id = param(x)` nur mit einem Parameter „Datensatz“ derselben Tabelle, B-229, Nachtrag zu ARCHITECTURE Nr. 63, Abschnitte 16 und 17); 07.12.2026 (Verknüpfung gegen festen Schlüssel in der Auswahl, ARCHITECTURE Nr. 63, Abschnitte 13 und 16; Parameter `record`, `as` am `foreach`, `where` von `record.create_each` und `record.update_where`, B-142 P1b.2, Abschnitt 17); 06.12.2026 (`notexists()` und `isblank()` auf Dateifeldern in der Auswahl, B-226, Abschnitt 16; Kontext Prozess für Läufe, B-142 P1a.2, Abschnitt 17; Auswahl mit `param()` und `@name.feld`, Abschnitt 16); 05.12.2026 (Kontext Auswahl gebaut, B-142 P1a.1, Abschnitt 16); 04.12.2026 (Assistent der Auswertungen filtert berechnete Spalten B-205; KI-Assistenten mit Ergebnis Datum B-206; Kontext Auswahl geplant, ARCHITECTURE Nr. 52, Abschnitt 16; Formeleditor B-209 E1 und E2; Felder des Haupt-Datensatzes B-166 E1 und E2; Auf- und Abrunden B-168; Ergebnis Datum B-167; Datumsfunktionen B-184; Kontext Zeilenrecht, B-020 Z2a; Text Z3c) · Status: **verbindlich für Feld-, Auswertungs-, Sammeländerungs-, Zeilenrecht- und Auswahlkontext** (Fundament 2, F4; Backlog B-143) · Prüfung: `tests/Fixtures/formula-conformance.json` mit `FormulaConformanceTest` auf PostgreSQL, MySQL und MariaDB; `tests/Unit/FormulaSpecTest.php` vergleicht die Funktionsmatrix (Abschnitt 2) mit dem Code.

## 1. Zweck und Geltung

SAFT hat **eine** Formelsprache mit **einem** Parser (`App\DynamicData\Formula\Parser`), aber mehrere Auswertungswege:

| Kontext | Wo | Auswertung | Klasse |
|---|---|---|---|
| **Feld** | berechnete Felder des Table-Designers | PHP, exakte Dezimalarithmetik (bcmath) je Datensatz beim Speichern | `Formula\FormulaAnalyzer` (Prüfung), `Formula\Evaluator` |
| **Auswertung** | berechnete Werte und Spalten in Auswertungen | SQL, die Datenbank rechnet je Zeile bzw. Gruppe | `Reports\ReportExpression` mit `Reports\Dialects` |
| **Regel** (geplant, B-142) | Bedingungen und Werte von Regeln | PHP wie Feld, plus Datums- und Benutzerfunktionen | – |
| **Prozess** (B-142 P1a.2) | Läufe `saft-process/1`: Vorgaben der Parameter, Bedingungen von `if`, Werte von Befehlen, Platzhalter in Mitteilungen (Abschnitt 17); die Auswahl von `select` ist Kontext Auswahl | PHP wie Feld bzw. streng wie Sammeländerung (Werte); feste Teile vorab eingesetzt | `Processes\ProcessExpressions`, `Processes\ProcessScope` |
| **Auswahl** (B-142 P1a.1, Nr. 52) | Bedingung, die eine **Menge** bestimmt: `select` in Läufen und Prozessen, Zählen, Suchen, Sprunglink (Abschnitt 16) | Vorfilter als Abfrage über den Query Builder, Nachfilter in PHP; PHP ist die Referenz | `Selection\SelectionAnalyzer` (Prüfung, Klasse), `Selection\SelectionQuery`, `RowAccess\RowFilterCompiler`, `Formula\Evaluator::evaluateCondition()` |
| **Zeilenrecht** (B-020 Z2a) | Einschränkung je Rolle und Tabelle (*sehen*, *ändern*): eine Bedingung, ob ein Datensatz zählt. Eine **Teilmenge** der Sprache (Abschnitt 13), gespeichert als Baum mit Feld-IDs | SQL über den Query Builder, kein Raw-SQL und kein Dialekt; ausgewählt heisst wahr | `RowAccess\RowFilterAnalyzer` (Prüfung), `RowAccess\RowFilterCompiler` |
| **Sammeländerung** (B-133 S2) | Art „Formel“ der Sammeländerung: je Datensatz ein neuer Wert für ein Ganzzahl-, Dezimal-, Ja/Nein-, Datums- oder Datum-und-Uhrzeit-Feld (`BULK_EDIT.md` §12; Datum B-167). Der Ergebnistyp muss zum Feld passen (Abschnitt 4). Wie Feld, aber **streng**: Division durch 0 ist ein Fehler je Datensatz statt leer (auch innerhalb von `coalesce`; nur gerechnete Zweige zählen). Das **eigene Feld ist erlaubt** und meint den bisherigen Wert; berechnete Felder und Aggregate lesen den gespeicherten Stand vor der Änderung, Felder des Haupt-Datensatzes mit dem Zeilenrecht der Person (Abschnitt 15). Ein leeres Ergebnis lässt den Datensatz unverändert | PHP wie Feld, `Evaluator::evaluateStrict()` | `Bulk\BulkFormula` |
| **Nummernkreis** (B-135) | Bausteine einer Nummer: keine Formel, sondern ein Muster mit Platzhaltern (`NUMBERING.md` Abschnitt 5). Die Bedingung „Vergeben, wenn“ (N3) ist eine Formel wie Feld, ausgewertet als wahr/falsch (ungleich 0), **ohne berechnete Felder und Aggregate**, weil sie vor den Formeln läuft | PHP wie Feld | `Numbering\NumberPattern`, `Numbering\NumberCondition` |

Wer dieselbe Formel als Feld und als Auswertungsspalte sieht, erwartet dasselbe Ergebnis. Diese Spezifikation legt die Bedeutung fest; die **PHP-Auswertung ist die Referenz**. Wo SQL abweicht, wird das SQL angepasst oder die Funktion für den Kontext gesperrt (Abschnitt 2). **Neue Funktionen und Operatoren werden zuerst hier eingetragen** – mit Kontext, Leer-Regel und Fällen in der Konformitätstabelle – und erst dann gebaut.

**Eingabe:** Formeln werden im Formeleditor eingegeben (B-209, ARCHITECTURE Nr. 46). Er bietet je Stelle genau die Funktionen an, die die Matrix (Abschnitt 2) dort erlaubt (`FormulaContextKind::functions()`, geprüft von `FormulaSpecTest`); eine neue Funktion braucht dazu nur ihren Eintrag hier und ihre Erklärung in `tables.formula.tips`. Auswertungen bekommen die Funktionen der Spalte *Auswertung* (eine Kennzahl aus Werten nur die Rechenfunktionen, ohne Datumsfunktionen, weil ihre Werte Zahlen sind), das Zeilenrecht die der Spalte *Zeilenrecht* mit den Erklärungen aus `row_access.form.tips`.

**KI-Hilfe (B-267, ARCHITECTURE Nr. 85):** Im Dialog des Formeleditors schreibt ein Sprachmodell auf Wunsch eine Formel aus einer Beschreibung in Worten („Vorschlagen“) und erklärt eine vorhandene („Formel erklären“), an jeder Stelle, mit dem Recht *KI-Assistent: Formeln*. Die Anleitung fürs Modell baut `Formula\FormulaGuide` aus dem `FormulaContext` der Stelle: Schreibweise der Art (Auswertungen `[Bezeichnung]` und „;“, Zeilenrecht nur seine Teilmenge nach Abschnitt 13), Rechenzeichen und Funktionen aus `FormulaContextKind::operators()` und `functions()`, also aus der Matrix (Abschnitt 2), mit den englischen Erklärungen aus `tables.formula.tips` bzw. `row_access.form.tips`, und die Bausteine der Stelle. Eine neue Funktion steht damit mit ihrem Eintrag hier und ihrer Erklärung auch in der Anleitung; eine neue Art von Stelle braucht ihren Zweig in `FormulaGuide::syntax()`. Die Sprache selbst ändert sich nicht: Gezeigt wird nur eine Formel, die die Prüfung der Stelle besteht (eine Korrekturrunde), und das Modell sieht keine Datensätze und kein Beispielergebnis (Datenstufe 0, AI_AGENTS.md §5.2).

Nicht Teil dieser Sprache: die *Tabellenregeln* (`Rules\TableRule`, Vergleich zweier Operanden mit festem Operator) und die *Feldregeln* der Plugins. Beide bleiben eigene, kleine Strukturen; die Regel-Engine (B-142) nutzt für Bedingungen und Werte diese Formelsprache.

## 2. Funktionsmatrix

Die Tabelle ist der Vertrag; `tests/Unit/FormulaSpecTest.php` liest sie und vergleicht sie mit `FormulaAnalyzer::FUNCTIONS`, `FormulaAnalyzer::TEXT_FUNCTIONS`, `FormulaAnalyzer::AGGREGATES`, den Schlüsselwörtern und den in `ReportExpression` erlaubten Knoten. Spalten: Argumente (mindestens–höchstens), Kontexte (✔ erlaubt, – nicht erlaubt, ◇ geplant).

| Name | Argumente | Feld | Auswertung | Zeilenrecht | Auswahl | Regel | Ergebnis | Leer-Regel |
|---|---|---|---|---|---|---|---|---|
| `+` `-` `*` `/` | 2 | ✔ | ✔ | – | ✔ | ✔ | Zahl | leer, sobald eine Seite leer; `/ 0` leer |
| `-x` (Vorzeichen) | 1 | ✔ | ✔ | – | ✔ | ✔ | Zahl | leer, wenn x leer (im Zeilenrecht nur vor einer Zahl als Wert) |
| `=` `<>` `<` `<=` `>` `>=` | 2 | ✔ | – | ✔ | ✔ | ✔ | 1 oder 0 | **0**, sobald eine Seite leer – auch bei `<>` |
| `and` `or` | 2 | ✔ | – | ✔ | ✔ | ✔ | 1 oder 0 | leer gilt als 0; kurzgeschlossen |
| `round` | 1–2 | ✔ | ✔ | – | ✔ | ✔ | Zahl | leer, wenn x leer |
| `roundup` | 1–2 | ✔ | ✔ | – | ✔ | ✔ | Zahl | leer, wenn x leer |
| `rounddown` | 1–2 | ✔ | ✔ | – | ✔ | ✔ | Zahl | leer, wenn x leer |
| `abs` | 1 | ✔ | ✔ | – | ✔ | ✔ | Zahl | leer, wenn x leer |
| `min` | 2–∞ | ✔ | ✔ | – | ✔ | ✔ | Zahl oder Datum (alle Werte gleich) | leer, sobald ein Wert leer |
| `max` | 2–∞ | ✔ | ✔ | – | ✔ | ✔ | Zahl oder Datum (alle Werte gleich) | leer, sobald ein Wert leer |
| `coalesce` | 2–∞ | ✔ | ✔ | – | ✔ | ✔ | Zahl oder Datum (alle Werte gleich) | erster nicht leerer Wert; leer, wenn alle leer |
| `if` | 2–3 | ✔ | – | – | ✔ | ✔ | wie der gewählte Zweig | leere Bedingung gilt als 0; ohne „sonst“ leer |
| `contains` `startswith` `endswith` | 2 | ✔ | – | – | ✔ | ✔ | 1 oder 0 | 0, sobald eine Seite leer |
| `sum` `avg` `min` `max` (Aggregat) | 1–2 | ✔ | – | – | ✔ ohne Person | ✔ | Zahl; `min` `max` auch Datum | `sum` ohne Kinder 0, übrige leer; leere Kindwerte zählen nicht |
| `count` (Aggregat) | 1–2 | ✔ | – | – | ✔ ohne Person | ✔ | Zahl | ohne Kinder 0 |
| Plugin-Funktionen | je Plugin | ✔ | – | – | ✔ | ✔ | Zahl | leer, sobald ein Argument leer (Funktion wird nicht aufgerufen) |
| `verknüpfung.feld` (Haupt-Datensatz) | – | ✔ berechnete Felder und Sammeländerung | ✔ als Feld mit Pfad | ✔ als Pfad | ✔ | ✔ | wie das Feld | leer bei leerer Verknüpfung oder fehlendem Datensatz (Abschnitt 15) |
| `user` | 0 | – | – | ✔ | ✔ | ✔ | Benutzer-ID | leer ohne Person (Ansicht als Rolle ohne Person, Konsole, Aufgaben): jeder Vergleich 0 |
| `isblank` | 1 | – | – | ✔ | ✔ | ✔ | 1 oder 0 | 1, wenn leer (Auswahl auch bei Leertext); über einen Pfad auch bei leerer Verknüpfung; in der Auswahl auch ein Dateifeld ohne Datei |
| `exists` | 2–3 | – | – | ✔ | ✔ | – | 1 oder 0 | 0 ohne passenden Kind-Datensatz; gelöschte zählen nicht |
| `notexists` | 2–3 | – | – | – | ✔ | – | 1 oder 0 | 1 ohne passenden Kind-Datensatz; gelöschte zählen nicht |
| `master` | 1 | – | – | ✔ | – | – | 1 oder 0 | 0 bei leerer Verknüpfung |
| `days_between` | 2 | ✔ | ✔ | – | ✔ | ✔ | ganze Zahl (Tage) | leer, sobald a oder b leer oder kein Datum ist (Abschnitt 14) |
| `add_days` | 2 | ✔ | ✔ | – | ✔ | ✔ | Datum bzw. Datum und Uhrzeit wie a | leer, sobald a oder n leer ist oder das Ergebnis ausserhalb von 1000–9999 liegt (Abschnitt 14) |
| `today` | 0 | ✔ nur Sammeländerung | ✔ | ◇ | ✔ | ✔ | Datum | nie leer (Abschnitt 14) |
| `now` | 0 | ✔ nur Sammeländerung | ✔ | ◇ | ✔ | ✔ | Datum und Uhrzeit | nie leer (Abschnitt 14) |
| `changed` `old` | 1 | – | – | – | – | ✔ | 1/0 bzw. Wert | beim Anlegen: `changed` 1, wenn gefüllt, `old` leer; beim Löschen `changed` 0 (Abschnitt 18) |
| `has_role` | 1 | – | – | ✔ | – | ✔ | 1 oder 0 | 0 ohne Person bzw. wenn die Person die Rolle nicht hat; unter „Ansicht als Rolle“ zählen die simulierten Rollen (B-020 Z4); in Regeln die Rollen der schreibenden Person, eine unbekannte Rolle ist ein Prüffehler (Abschnitt 18) |
| `me` | 1–2 | – | – | ✔ | – | – | Datensatz bzw. mit `.feld` dessen Wert | leer ohne Person, ohne eigenen Datensatz (Papierkorb zählt nicht) oder bei leerem Wert: jeder Vergleich 0; mehrere eigene Datensätze mit Oder (B-020 Z4) |
| `within` | 1 | – | – | ◇ | – | – | 1 oder 0 | – (B-020 Z6) |

Spalte *Feld* meint die Kontexte, die in PHP rechnen (berechnete Felder, Sammeländerung, Bedingung eines Nummernkreises). `today()` und `now()` sind davon nur in der Sammeländerung erlaubt, weil ein gespeicherter Wert sonst ab dem nächsten Tag nicht mehr stimmt (Abschnitt 14).

Spalte *Auswahl* (Abschnitt 16): `user`, `isblank`, `exists`, `notexists` und Pfade über mehr als eine Verknüpfung gibt es nur in einem Glied, das sich als Vorfilter übersetzen lässt; alles übrige rechnet, wo nötig, der Nachfilter in PHP. „✔ ohne Person“: nur, wo keine Person auswählt (SAFTs eigene Regeln, Tests); im Namen einer Person gesperrt, bis Zusammenfassungen mit Zeilenrecht lesen (B-210). `param()` und `@name.feld` kommen mit den Läufen (P1a.2).

Spalte *Regel* (B-142 P2.1, Abschnitt 18): Bedingungen, Werte und Platzhalter einer Regel rechnen wie der Feldkontext
mit `today()` und `now()`; dazu `changed`, `old`, `isblank`, `user` und `has_role`, die vor dem Übersetzen zu festen
Werten werden. `changed`, `old` und `isblank` nehmen nur ein Feld des Datensatzes selbst.

Die Funktionsnamen sind in allen Sprachen gleich und werden klein geschrieben; Gross-/Kleinschreibung im Quelltext spielt keine Rolle (`Round` = `round`).

## 3. Syntax

Grammatik (aus `Parser`):

```
ausdruck   = und ( 'or' und )*
und        = vergleich ( 'and' vergleich )*
vergleich  = summe [ ( '=' | '<>' | '<' | '<=' | '>' | '>=' ) summe ]
summe      = term ( ( '+' | '-' ) term )*
term       = vorzeichen ( ( '*' | '/' ) vorzeichen )*
vorzeichen = '-' vorzeichen | primär
primär     = Zahl | 'Text' | Name ( '.' Name )* | Name '(' [ ausdruck ( ',' ausdruck )* ] ')' | '(' ausdruck ')'
```

- **Zahl:** Ziffern mit optionalem Dezimalpunkt (`12`, `0.081`). Kein Komma, kein Tausendertrennzeichen, kein Exponent. Negative Zahlen entstehen durch das Vorzeichen (`-5`).
- **Text:** in einfachen Anführungszeichen; ein Anführungszeichen im Text wird verdoppelt (`'l''Ourson'`). Text ist nur in Vergleichen und in den Textfunktionen erlaubt.
- **Name:** Buchstabe oder `_`, dann Buchstaben, Ziffern, `_`; bezeichnet ein Feld der Tabelle (technischer Name) oder eine Funktion. Ein Pfad aus zwei Teilen ist entweder `verknüpfung.feld`, ein Feld des Haupt-Datensatzes (erster Teil ein Verknüpfungsfeld der Tabelle, Abschnitt 15), oder `tabelle.feld` in einer Kind-Tabelle (erster Teil eine Kind-Tabelle, nur in Aggregaten). Ist ein Name beides, ist die Formel mehrdeutig und ein Fehler bei der Prüfung. Pfade über mehrere Ebenen (`kurs.lehrperson.benutzer`) liest der Parser in allen Kontexten; erlaubt sind sie nur im Kontext Zeilenrecht (Abschnitt 13).
- **Trennzeichen** in Funktionen: Komma; ein Semikolon gilt gleich (Auswertungen schreiben mit Semikolon, SAFT speichert mit Komma). Auswertungen schreiben Felder als `[Bezeichnung]` und erlauben `×`, `÷`, `−` als Rechenzeichen; der Editor setzt sie in `*`, `/`, `-` um.
- **Vorrang** (schwach nach stark): `or` · `and` · Vergleich · `+ -` · `* /` · Vorzeichen · Funktionsaufruf, Klammern. Vergleiche sind nicht verkettbar (`a < b < c` ist ein Fehler).
- **Grenzen:** höchstens 100 Knoten je Formel in Auswertungen (`ReportExpression::MAX_NODES`); `round`, `roundup` und `rounddown` mit fester ganzer Stellenzahl 0–10.

## 4. Typen und Werte

| Typ | Herkunft | Darstellung in der Formel |
|---|---|---|
| **Zahl** | Ganzzahl, Dezimalzahl, berechnetes Feld, Zahl-Literal, Ergebnis von Rechnung, Vergleich und Logik | Dezimalzahl als Text, z. B. `12.35`, `-3`, intern ohne Rundungsfehler |
| **Wahrheitswert** | Ja/Nein-Feld, Vergleich, `and`/`or`, Textfunktionen | `1` (wahr) oder `0` (falsch); jede Zahl ungleich 0 gilt als wahr |
| **Text** | Text-, mehrzeiliges Text-, Auswahlfeld, Text-Literal | Zeichenkette; Auswahlfelder liefern den **gespeicherten Wert**, nicht die Bezeichnung |
| **Datum** | Datum, Datum und Uhrzeit (auch berechnete Felder mit Ergebnis Datum), `today()`, `now()`, `add_days()`, `min`/`max` über Datumsfelder, Text-Literal `'JJJJ-MM-TT'` an einer Stelle, die ein Datum erwartet | Text `JJJJ-MM-TT` bzw. `JJJJ-MM-TT HH:MM:SS` (Uhrzeit nur, wenn nicht 00:00:00); Vergleich als Text, damit chronologisch. Rechnen mit Datum nur über `days_between` und `add_days` (Abschnitt 14) |
| **Verweis** | Verknüpfungsfeld | der Schlüssel des verknüpften Datensatzes als Zahl bzw. Text |
| **Leer** | leeres Feld, `null`, leerer Text, nicht numerischer Text an einer Zahl-Stelle | kein Wert |
| Datei | Dateifeld | **nicht** in Formeln erlaubt |

Rechnen (`+ - * /`, Zahlfunktionen) ist nur mit Zahl-Feldern erlaubt: Ganzzahl, Dezimalzahl, Ja/Nein (als 1/0). Vergleiche und Textfunktionen nehmen zusätzlich Text-, Auswahl-, Datums- und Verknüpfungsfelder. Ein Text-Literal ausserhalb eines Vergleichs ist ein Fehler bei der Prüfung; zur Laufzeit wäre es leer – ausser als Datum `'JJJJ-MM-TT'` an einer Stelle, die ein Datum erwartet.

**Ergebnistyp (B-167):** Jede Formel hat einen Ergebnistyp, **Zahl**, **Datum** oder **Datum und Uhrzeit**; die Prüfung bestimmt ihn und vermerkt ihn im gespeicherten Baum (`'type' => 'date'|'datetime'` an Knoten mit Datumswert). Datum und Uhrzeit hat ein Ausdruck, sobald ein Wert darin eine Uhrzeit hat (Datum-und-Uhrzeit-Feld, `now()`), sonst Datum.

- `if`, `coalesce`, `min`, `max` verlangen Werte **eines** Typs: alle Zahlen oder alle Datumswerte (Datum und Datum und Uhrzeit mischen ist erlaubt, das Ergebnis hat dann eine Uhrzeit). `coalesce(ende, 0)` ist ein Fehler. Ein Literal `'JJJJ-MM-TT'` zählt neben einem Datumswert als Datum: `coalesce(ende, '2099-12-31')`.
- Ein Datum steht nur als Ergebnis, als Argument von `days_between`/`add_days`, als Wert von `if`/`coalesce`/`min`/`max` (siehe oben) und als Seite eines Vergleichs.
- **Ziel:** Ein berechnetes Feld mit Ergebnis *Datum* nimmt eine Formel mit Ergebnis Datum; mit Ergebnis *Datum und Uhrzeit* auch eine mit Ergebnis Datum (dann 00:00). Mit Ergebnis *Ganzzahl* oder *Dezimalzahl* nur Zahlen. Dasselbe gilt für das Feld einer Sammeländerung (Ja/Nein nimmt Zahlen). Eine Formel mit Uhrzeit in ein Datumsfeld ist ein Fehler bei der Prüfung, kein stilles Abschneiden.

## 5. Leer

Leer breitet sich aus: Jede Rechnung, jedes Vorzeichen und jede Zahlfunktion (`round`, `roundup`, `rounddown`, `abs`, `min`, `max`, Plugin-Funktionen) mit einem leeren Operanden ergibt leer. Ausnahmen:

- `coalesce(a, b, …)` liefert den ersten nicht leeren Wert – der einzige Weg, Leer zu ersetzen.
- Vergleiche mit einer leeren Seite sind **nicht erfüllt (0)**, auch `<>`. `feld <> 'x'` ist bei leerem Feld 0, nicht 1. Wer „leer oder ungleich“ meint, schreibt `coalesce(feld, 0) <> 1` bzw. prüft gezielt.
- Ein leerer Text `''` ist leer: `feld = ''` und `feld <> ''` sind nie erfüllt (Leer prüft `isblank()`). So steht auch ein fester Teil eines Laufs ohne Wert da (Abschnitt 17, B-234).
- `and`/`or` behandeln leer wie 0.
- `if(bedingung, dann, sonst)`: eine leere Bedingung gilt als 0 und wählt „sonst“; ohne „sonst“ ist das Ergebnis leer. Nur der gewählte Zweig wird gerechnet.
- Textfunktionen mit leerer Seite ergeben 0.
- `days_between(a, b)` ist leer, sobald a oder b leer oder kein gültiges Datum ist; `today()` und `now()` sind nie leer.
- `add_days(a, n)` ist leer, sobald a oder n leer ist, und wenn das Ergebnis vor 1000-01-01 oder nach 9999-12-31 läge (Abschnitt 14).
- In Aggregaten zählen Kind-Datensätze, deren Wert bzw. Ausdruck leer ist, nicht mit (wie `SUM` in SQL); `sum` und `count` ohne passende Kinder sind 0, `avg`, `min`, `max` leer – auch `min`/`max` über Datumswerte.

Das Ergebnis eines berechneten Felds ist leer, wenn die Formel leer ergibt; die Spalte wird dann `NULL`. Das gilt für Zahlen und Datumswerte.

## 6. Arithmetik und Genauigkeit

- Gerechnet wird **exakt dezimal** (bcmath), nicht mit Gleitkommazahlen. `0.1 + 0.2 = 0.3`.
- **Zwischenergebnisse** haben 12 Nachkommastellen; weitere Stellen werden **abgeschnitten** (nicht gerundet). Die Division `10 / 3` ergibt intern `3.333333333333`.
- **Rundung auf das Ziel** geschieht einmal am Ende: auf die Nachkommastellen des berechneten Felds bzw. der Spalte der Auswertung, kaufmännisch (Abschnitt 7). Ein Feld „Ganzzahl“ hat 0 Nachkommastellen.
- **Division durch 0** ergibt leer, kein Fehler – ausser im Kontext Sammeländerung (Abschnitt 1), dort ist sie ein Fehler je Datensatz.
- **Grosse Zahlen:** PHP rechnet beliebig lang; die Datenbank mit `numeric` (PostgreSQL) bzw. `DECIMAL(65,10)` (MySQL, MariaDB). Ergebnisse, die nicht ins Zielfeld passen, lehnt die Datenbank beim Speichern ab.

**Entscheidung 23.11.2026 (Fundament 2, F4):** In Auswertungen rechnet die Datenbank Zwischenergebnisse mit **mehr** Stellen als 12 (PostgreSQL `numeric` mit mindestens 16 Stellen, MySQL/MariaDB Dividend-Skala + 4). SQL wird nicht künstlich abgeschnitten. Abweichungen jenseits der zwölften Nachkommastelle sind hingenommen; sie werden nach der Rundung auf höchstens 10 Stellen nur sichtbar, wenn ein Zwischenergebnis genau auf einer Rundungsgrenze liegt und zugleich nicht abbrechend ist. Die Konformitätstabelle enthält solche Grenzfälle; wo einer sichtbar wird, entscheidet der Fall (SQL anpassen oder Fall als bekannte Abweichung markieren).

## 7. Rundung

- `round(x)` rundet auf ganze Zahlen, `round(x, n)` auf n Nachkommastellen, n fest zwischen 0 und 10.
- **Kaufmännisch, ab 5 weg von 0** (Half away from zero): `round(2.5) = 3`, `round(-2.5) = -3`, `round(2.675, 2) = 2.68`, `round(1.005, 2) = 1.01`. Weil dezimal gerechnet wird, gibt es keine Überraschungen wie bei binären Gleitkommazahlen.
- Die Datenbanken runden `numeric`/`DECIMAL` gleich (PostgreSQL `ROUND(numeric)`, MySQL/MariaDB `ROUND(DECIMAL)`); `float` würden sie anders runden, darum werden Spalten in Auswertungen vorher auf `numeric` bzw. `DECIMAL` umgewandelt (`QueryDialect::decimal()`).
- Die Rundung auf das Zielfeld folgt derselben Regel. Zwischenergebnisse werden nicht gerundet, nur abgeschnitten (Abschnitt 6).

**Auf- und Abrunden (B-168, 01.12.2026).** `roundup(x)` bzw. `roundup(x, n)` rundet **von 0 weg**, `rounddown(x)` bzw. `rounddown(x, n)` **zu 0 hin** (abschneiden), auf ganze Zahlen bzw. n Nachkommastellen, n fest zwischen 0 und 10 – symmetrisch wie ROUNDUP/ROUNDDOWN der Tabellenkalkulationen und wie `round` (ab 5 weg von 0).

| Formel | Ergebnis |
|---|---|
| `roundup(2.341, 2)` · `rounddown(2.349, 2)` | 2.35 · 2.34 |
| `roundup(-2.341, 2)` · `rounddown(-2.349, 2)` | −2.35 · −2.34 |
| `roundup(2.34, 2)` (liegt schon auf 2 Stellen) | 2.34 |
| `rounddown(-0.009, 2)` | 0 |
| `roundup(10 / 3)` · `rounddown(-10 / 3)` | 4 · −3 |

- Richtung ±∞ (`ceil`/`floor`) gibt es nicht; wer sie braucht, schreibt `if(x < 0, rounddown(x, 2), roundup(x, 2))`. Negative Stellen (auf Zehner) auch nicht, dafür das Vielfache.
- **Auf ein Vielfaches** rundet das Muster `roundup(x / 0.05) * 0.05` bzw. `rounddown(x / 10) * 10`, wie bei `round` (`BULK_EDIT.md` §12 Frage 2); eine eigene Funktion gibt es nicht.
- Danach wird wie immer kaufmännisch auf die Stellen des Ziels gerundet: `roundup(x, 3)` in ein Feld mit 2 Stellen rundet die dritte Stelle noch einmal kaufmännisch.
- **Zwölf Stellen auch in SQL.** Weil beim Auf- und Abrunden jede Stelle über 0 zählt, schneiden die Auswertungen das Argument zuerst auf 12 Nachkommastellen ab, wie PHP seine Zwischenergebnisse (Abschnitt 6): `roundup(a / b, 2)` mit a = 0.000001 und b = 10000000 (Wert erst in der 13. Stelle) ergibt überall 0. Gerechnet wird ohne Division, mit `TRUNC` (PostgreSQL) bzw. `TRUNCATE` (MySQL, MariaDB) und einem Zuschlag von einer Einheit der letzten Stelle mit dem Vorzeichen von x (`QueryDialect::truncate()`). Über mehrere Rechenschritte bleiben die Abweichungen jenseits der zwölften Stelle hingenommen (Entscheidung vom 23.11.2026, Abschnitt 6).
- Die Sammeländerung bietet dieselben Richtungen in der Art *rechnen* an (Rundungsart, `BULK_EDIT.md` §12 Frage 2).

## 8. Vergleiche und Logik

- **Zahl gegen Zahl** (beide Seiten als Zahl lesbar): exakt dezimal. `'10' = 10` ist wahr, `1.0 = 1` ist wahr.
- **Sonst Text gegen Text**: byteweiser Vergleich (`strcmp`), **gross-/kleinschreibungsabhängig**, ohne Kollation der Datenbank. `'Abc' = 'abc'` ist 0. Datums-Texte `JJJJ-MM-TT` vergleichen damit chronologisch.
- **Leer** auf einer Seite: 0 (Abschnitt 5).
- Auswahlfelder vergleichen den gespeicherten Wert (`status = 'offen'`), Ja/Nein-Felder 1/0 (`bezahlt = 1`, kürzer: `bezahlt`), Verknüpfungen den Schlüssel.
- `and`/`or` sind **kurzgeschlossen**: Bei `a and b` wird b nicht gerechnet, wenn a 0 ist; bei `a or b` nicht, wenn a wahr ist. Das Ergebnis ist 1 oder 0.
- **Wahr** ist jede Zahl ungleich 0; leer ist falsch.
- `contains(text, teil)`, `startswith(text, anfang)`, `endswith(text, ende)`: **ohne** Gross-/Kleinschreibung (`mb_strtolower`), Teiltext als Text-Literal oder Feld; beide Seiten dürfen Text-, Auswahl-, Datums- oder Zahl-Felder sein.

In Auswertungen gibt es Vergleiche, Logik, `if` und Textfunktionen heute nicht (Matrix). Das Zeilenrecht übersetzt Vergleiche und Logik über den Query Builder (Abschnitt 13); **Textvergleiche schliesst es aus**, statt sie dialektabhängig binär zu machen.

## 9. Aggregate (Feldkontext)

- `sum(kind.feld)`, `avg(kind.feld)`, `min(kind.feld)`, `max(kind.feld)`, `count(kind)` über die Kind-Datensätze, die per Verknüpfung auf den Datensatz zeigen. Hat die Kind-Tabelle mehrere Verknüpfungen auf diese Tabelle, nennt der zweite Wert die gewünschte: `sum(positionen.betrag, bestellung_id)`.
- Statt eines Felds darf ein **Ausdruck je Kind-Datensatz** stehen: `sum(positionen.menge * positionen.preis)`, `sum(if(positionen.art = 'Zoll', positionen.betrag, 0))`, `sum(positionen.menge > 10)`. Darin nur Felder dieser einen Kind-Tabelle, keine Felder des Master-Datensatzes, keine verschachtelten Aggregate. Ein Feld summiert die Datenbank; einen Ausdruck rechnet PHP je Kind-Datensatz exakt und fasst dann zusammen.
- **Gelöschte** Kind-Datensätze (Papierkorb) zählen nicht.
- Leere Werte zählen nicht; `sum` und `count` ohne Kinder 0, `avg`/`min`/`max` leer (Abschnitt 5).
- `min`/`max` mit zwei oder mehr Werten sind die normalen Funktionen; mit einem Pfad das Aggregat.
- **Datum (B-167):** `min`/`max` über ein Datums- oder Datum-und-Uhrzeit-Feld der Kind-Tabelle bzw. über einen Ausdruck mit Ergebnis Datum liefern ein Datum, z. B. die erste Lektion `min(lektionen.datum)` oder die Dauer `days_between(min(lektionen.datum), max(lektionen.datum)) + 1`. `sum`/`avg` über Datumswerte sind ein Fehler bei der Prüfung.
- Über die **eigene Tabelle** (Baum) sind berechnete Felder und das Feld selbst ausgeschlossen (Kreis).
- Nachführung: beim Anlegen, Ändern, Löschen und Wiederherstellen eines Kind-Datensatzes rechnet SAFT den alten und den neuen Master-Datensatz neu, und weiter nach oben (`Recalculator::propagate`, höchstens 20 Ebenen).

## 10. Plugin-Funktionen

- Ein Plugin liefert `FormulaFunction` mit Name, Argumentzahl und Auswertung (`SaftPlugin::formulaFunctions()`). Nur im **Feldkontext**; Auswertungen kennen sie nicht.
- Argumente und Ergebnis sind **Zahlen als Text**; ist ein Argument leer, wird die Funktion nicht aufgerufen und das Ergebnis ist leer. Ein Fehler in der Funktion ergibt leer und einen Eintrag im Log; das Speichern scheitert nicht.
- Fehlt das Plugin oder ruht es, ist das Ergebnis leer.
- Namen: Kleinbuchstaben, Ziffern, `_`; eingebaute Namen und die reservierten Namen aus Abschnitt 2 lassen sich nicht belegen.

## 11. Reservierte Namen (noch nicht gebaut)

| Name | Für | Kontext | Bedeutung |
|---|---|---|---|
| `within(knotenfeld)` | B-020 Z6 | Zeilenrecht | 1, wenn der Knoten zu den Knoten der Person gehört bzw. darunter liegt |

`changed`, `old`, `user` und `has_role` im Kontext Regel sind seit 11.12.2026 gebaut (Abschnitt 18).

Der `RowFilterAnalyzer` meldet die reservierten Namen des Zeilenrechts als „noch nicht verfügbar“ (`RowFilterAnalyzer::RESERVED`). Wer eine davon baut, ergänzt zuerst die Matrix (Abschnitt 2), die Leer-Regel und Fälle in der Konformitätstabelle; `FormulaSpecTest` und `FormulaConformanceTest` sichern das ab.

## 12. Konformitätstabelle

`tests/Fixtures/formula-conformance.json` enthält Fälle der Form

```json
{"formula": "round(a / b, 2)", "fields": {"a": "10", "b": "3"}, "expected": "3.33", "scale": 2, "contexts": ["field", "report"], "note": "Division, Rundung"}
```

- `fields`: Werte der Hilfstabelle `formel_konformitaet` (Spalten `a`, `b`, `c` Dezimal 18,6; `i` Ganzzahl; `t` Text; `s` Auswahl; `d` und `e` Datum; `z` Datum und Uhrzeit; `j` Ja/Nein). Fehlende Felder sind leer.
- `today`: optional, das Datum, das `today()` in diesem Fall liefert (der Test hält die Uhr an, `now()` liefert dann 12:00:00 dieses Tages); Vorgabe `2026-03-15`.
- `type`: optional `date` oder `datetime` für Formeln mit Ergebnis Datum (B-167); `expected` ist dann Text `JJJJ-MM-TT` bzw. `JJJJ-MM-TT HH:MM:SS` und wird genau verglichen, `scale` entfällt. In Auswertungen liest der Test den Wert der Spalte als Datum.
- `expected`: erwartetes Ergebnis nach Rundung auf `scale` Nachkommastellen (Vorgabe 2), `null` für leer.
- `contexts`: `field` (PHP über `FormulaAnalyzer` und `Evaluator`; Fälle mit `today()` oder `now()` rechnen wie die Sammeländerung, die sie als einziger Feldkontext erlaubt), `report` (SQL über `ReportExpression::sql()` auf der Hilfstabelle, Rundung durch die Datenbank), `bulk` (PHP streng über `Evaluator::evaluateStrict()`, Kontext Sammeländerung), `row` (Zeilenrecht: `RowFilterAnalyzer` und `RowFilterCompiler` als Bedingung auf die Hilfstabelle; erwartet `1` = ausgewählt, `0` = nicht; ohne das Textfeld `t`; Felder `me.a`, `me.s`, `me.t` legen den eigenen Datensatz der Person in der Haupttabelle an, `m.me` macht den Haupt-Datensatz dazu, `roles` nennt die Rollen der Person für `has_role()`, B-020 Z4). Fälle mit `field` und `row` sichern, dass die Abfrage genau die Datensätze wählt, für die PHP wahr rechnet. `select` (Auswahl, Abschnitt 16): `SelectionAnalyzer` und `SelectionQuery` als Bedingung auf die Hilfstabelle (Vorfilter, dann Nachfilter), erwartet `1` oder `0`; lässt sich die Formel ganz in PHP rechnen (ohne `isblank`, `exists`, `user` und Pfade), muss die Bedingung allein über den `Evaluator` dasselbe ergeben. Optional `class` (`translatable`, `mixed`, `php`): die erwartete Klasse. Die Hilfstabelle hat dafür das berechnete Feld `k` (= `a * 2`). Vorgabe: `field` und `report`, wenn die Formel in Auswertungen erlaubt ist.
- `error`: nur im Kontext `bulk`, erwarteter Fehler statt eines Ergebnisses (`division_by_zero`); ein Fall mit `error` nennt nur diesen Kontext.
- `FormulaConformanceTest` rechnet jeden Fall in jedem genannten Kontext und vergleicht exakt als Dezimalzahl. Er läuft in der CI auf PostgreSQL, MySQL und MariaDB.

Regel: Jede Änderung an `Evaluator`, `ReportExpression` oder einem Dialekt, die ein Ergebnis verändert, braucht einen Fall, der sie zeigt.

## 13. Kontext Zeilenrecht (B-020 Z2a)

Eine Einschränkung ist eine **Bedingung**: Ein Datensatz zählt, wenn sie wahr ist. Sie wird nicht in PHP gerechnet, sondern als Abfrage übersetzt (`RowFilterCompiler`, ARCHITECTURE Nr. 38); die Bedeutung ist dieselbe wie im Feldkontext (Leer-Regel, `and`/`or`, Klammern), die Konformitätsfälle mit `field` und `row` halten das fest.

**Erlaubt** (`RowFilterAnalyzer`, alles andere ist ein Fehler mit Stelle):

| Baustein | Schreibweise | Abfrage |
|---|---|---|
| Vergleich | links ein Feld, ein Pfad oder eine Systemspalte, rechts ein fester Wert oder `user()`; ein Wert links wird umgedreht (`3 > stufe` = `stufe < 3`). **Kein** Feld gegen Feld, kein Rechnen | `where` |
| Ja/Nein-Feld allein | `aktiv` (= `aktiv = 1`) | `where(feld, true)` |
| `isblank(x)` | x ein Feld, Pfad oder eine Systemspalte. Leer heisst `isblank`, nicht `= ''` (das ist nach Abschnitt 5 immer 0 und wird abgelehnt) | `whereNull`, bei Auswahl und Text auch `''` |
| Pfad | `kurs.lehrperson.benutzer`: jedes Glied ausser dem letzten eine Verknüpfung, höchstens 5 Ebenen, nur innerhalb einer Verbindung | verschachteltes `whereIn(fk, Unterabfrage)` **mit** Papierkorb |
| `exists(kind, bedingung[, verknüpfung])` | Kind-Datensätze, die über eine Verknüpfung auf den Datensatz zeigen; die Bedingung gilt für Felder der Kind-Tabelle. Bei mehreren Verknüpfungen nennt der dritte Wert die gewünschte (wie bei den Aggregaten) | `whereExists`, **ohne** Papierkorb |
| `master(verknüpfung)` | wahr, wenn der verknüpfte Master für die Person sichtbar ist (über alle ihre Rollen); leer → 0; Master ohne Einschränkung → alle mit gesetztem Feld. Kreise (auch über `exists`) und Ketten über 5 Glieder werden abgelehnt | `whereIn(fk, gefilterter Master)` mit Papierkorb |
| `user()` | Schlüssel der Person; ohne Person leer, jeder Vergleich damit 0 | fester Wert |
| `me('tabelle'[, 'benutzerfeld'])[.feld]` (Z4, Nr. 77) | rechts in einem Vergleich mit `=`/`<>`: der eigene Datensatz der Person in einer Tabelle derselben App (Benutzer-Feld = Person; bei mehreren Benutzer-Feldern als zweiter Wert). Mit Feld gegen ein Feld gleicher Art (Verknüpfungen auf dieselbe Tabelle), ohne Feld gegen eine Verknüpfung auf diese Tabelle; höchstens ein Feld nach `me()`. Ohne Person, ohne eigenen Datensatz (Papierkorb zählt nicht) oder bei leerem Wert 0; mehrere eigene Datensätze mit Oder | feste Liste: `whereIn` bzw. `whereNotIn` (Text über den Dialekt) |
| `has_role('Name')` (Z4, Nr. 77) | Bedingung: die Person hat die Rolle (Rollen der App der Tabelle; unter „Ansicht als Rolle“ die simulierten); im Baum die Rollen-ID | fest 1 = 1 bzw. 0 = 1 (`whereNotIn`/`whereIn` mit leerer Liste) |

**Felder und Werte:**

| Art | Feldtypen | Vergleiche | Wert |
|---|---|---|---|
| Auswahl | Auswahl | `=` `<>` | einer der gespeicherten Werte, gleich geschrieben |
| Zahl | Ganzzahl, Dezimalzahl | alle | Zahl; bei Ganzzahl eine ganze |
| Datum | Datum, Datum/Zeit, `created_at`, `updated_at` | alle | `'JJJJ-MM-TT'`, bei Datum/Zeit auch `'JJJJ-MM-TT HH:MM:SS'` |
| Ja/Nein | Ja/Nein | `=` `<>` | `1` oder `0` |
| Text (Z3c) | Text (einzeilig), Nummernkreis | `=` `<>` | Text in Anführungszeichen, nicht leer; verglichen **ohne Unterscheidung von Gross- und Kleinschreibung**, sonst genau (Akzente, Leerzeichen, ß ≠ ss) – `QueryDialect::whereTextEquals()`, ARCHITECTURE Nr. 41 |
| Person | Benutzer, `created_by`, `updated_by` | `=` `<>` | nur `user()` |
| Verknüpfung | Verknüpfung | keine; im Kontext Auswahl `=` `<>` (Nr. 63) | nur als Pfad, in `master()` oder `isblank()`; in der Auswahl auch ein fester Schlüssel (Zahl, Text, `param()`, `@name`) |

**Nicht erlaubt:** mehrzeilige Textfelder, `<`/`>` auf Text (die Reihenfolge hinge von der Kollation ab), berechnete Felder, Dateien, feste IDs von Benutzern und Datensätzen (sie gelten nur in einer Installation), Rechnen, Aggregate, Text- und Plugin-Funktionen, Pfade über Verbindungen hinweg.

**Leer:** wie Abschnitt 5. `<>` mit leerer Seite ist 0 (SQL: `NULL`; Auswahl- und Textfelder schliessen zusätzlich `''` aus). Ein Pfad über eine leere Verknüpfung ist leer.

**Text nur hier ohne Gross-/Kleinschreibung (Z3c):** In Feld-, Auswertungs- und Sammeländerungskontext bleibt `=` auf Text genau (Abschnitt 5). Die Abweichung ist gewollt: Eine Einschränkung nennt meist die Bezeichnung einer Schlüsseltabelle, und „Einzel 45“ soll nicht an „einzel 45“ scheitern. Konformitätsfälle, die sich nur in der Schreibweise unterscheiden, laufen deshalb nur im Kontext `row`.

**Gespeichert** wird der Baum mit Feld-IDs (`RowAccess\RowFilterTree`), nie der Text; den Text erzeugt der `Printer`. Umbenennen ändert nichts, ein Feld, das eine Einschränkung verwendet, lässt sich nicht entfernen, deaktivieren oder im Typ ändern.

## 14. Datum (B-184, B-167)

**`days_between(a, b)`** zählt die **Kalendertage** von a bis b, also b − a; ist b früher als a, ist das Ergebnis negativ, am selben Tag 0. Bei Datum und Uhrzeit zählt nur das Datum: 23:30 bis 00:10 am Folgetag ist 1. Damit spielen Uhrzeiten, Bruchteile von Tagen und die Umstellung auf Sommer- oder Winterzeit keine Rolle. Das Ergebnis ist eine ganze Zahl und lässt sich weiterrechnen (`days_between(start, ende) + 1`, `round(days_between(a, b) / 7, 1)`).

Erlaubt sind als a und b:

- ein Datums- oder Datum-und-Uhrzeit-Feld,
- `today()`,
- ein Datum als Text-Literal `'JJJJ-MM-TT'`, z. B. ein Stichtag `days_between(eintritt, '2026-12-31')`. Ein ungültiges Datum (`'2026-02-30'`) ist ein Fehler bei der Prüfung.

- jeder andere Ausdruck mit Ergebnis Datum (B-167): `add_days(start, 30)`, `now()`, `min(lektionen.datum)`, `coalesce(ende, today())`.

Andere Werte (Zahlen, Textfelder, Rechnungen) sind ein Fehler bei der Prüfung. In Aggregaten dürfen es Felder der Kind-Tabelle sein: `sum(days_between(einsaetze.von, einsaetze.bis))`.

**`add_days(a, n)`** (B-167) zählt n **Kalendertage** zu a: `add_days(rechnungsdatum, 30)`; n darf negativ sein (`add_days(termin, -7)`) und ein beliebiger Zahl-Ausdruck. Ist n nicht ganz, wird es kaufmännisch auf ganze Tage gerundet (`1.5` → 2, `-2.5` → −3, Abschnitt 7). a ist ein Datumswert wie bei `days_between`; hat a eine Uhrzeit, **bleibt sie**: `add_days(beginn, 1)` ist derselbe Zeitpunkt am Folgetag. Weil die Werte ohne Zeitzone gespeichert sind, spielt die Umstellung auf Sommer- oder Winterzeit keine Rolle. Leer, sobald a oder n leer ist, und wenn das Ergebnis vor 1000-01-01 oder nach 9999-12-31 läge (in Auswertungen ist ein solches Ergebnis nicht festgelegt: die Datenbanken liefern dort einen Wert, leer oder einen Fehler; |n| über 3 660 000 ist auch dort leer). Rechnen mit `+`/`-` an einem Datum bleibt ein Fehler bei der Prüfung mit dem Hinweis auf `add_days`.

**`today()`** ist das heutige Datum in der **Zeitzone der Anwendung** (`APP_TIMEZONE`), **`now()`** (B-167) der Zeitpunkt in derselben Zeitzone, auf die Sekunde. Beide sind Datumswerte (Abschnitt 4): Ergebnis einer Sammeländerung (`frist = add_days(today(), 14)`, `erledigt_am = now()`), Argument von `days_between`/`add_days`, Seite eines Vergleichs (`soll_termin < today()`). Ein Vergleich mit einem Datum-und-Uhrzeit-Feld behandelt `today()` als Tagesbeginn (00:00): `termin < today()` heisst „vor heute“; „heute“ schreibt man `days_between(termin, today()) = 0`.

Wann `today()` und `now()` festgelegt werden:

| Kontext | Erlaubt | Festgelegt |
|---|---|---|
| Berechnetes Feld, Bedingung „Vergeben, wenn“ eines Nummernkreises | **nein** – der gespeicherte Wert wäre ab dem nächsten Tag falsch; eine nächtliche Nachberechnung gibt es nicht | – |
| Sammeländerung | ja | **beim Start**: Datum und Zeitpunkt stehen in den Parametern der Arbeit, damit ein Lauf über Mitternacht für alle Datensätze dasselbe rechnet |
| Auswertung | ja | **je Ausführung**: PHP setzt das Datum als festes Literal in die Abfrage, auch bei einem älteren Datenstand (es ist der Tag der Ausführung, nicht der des Datenstands) |
| Zeilenrecht | geplant (◇) | – |

**Nie aus der Datenbank:** SQL verwendet nicht `CURRENT_DATE` und nicht `NOW()`. Die Sitzungszeitzone der Datenbank kann von der Anwendung abweichen (UTC), sonst gälte zwischen Mitternacht und der Verschiebung das falsche Datum; Datums- und Zeitfelder sind ohne Zeitzone gespeichert, in der Zeit der Anwendung. Die Dialekte liefern dafür `QueryDialect::dateLiteral()`, `QueryDialect::dateTimeLiteral()` (B-167), `QueryDialect::daysBetween()` (PostgreSQL Differenz zweier `date`, MySQL und MariaDB `DATEDIFF`) und `QueryDialect::addDays()` (B-167; PostgreSQL `date + integer` bzw. `+ n * interval '1 day'`, MySQL und MariaDB `DATE_ADD(…, INTERVAL n DAY)`, n vorher mit `ROUND` gerundet).

**Auswertungen:** `days_between` und `today()` stehen in berechneten Listenspalten, in Werten je Datensatz (`avg(days_between([Start]; [Ende]))`) – nicht in der Kennzahl aus Werten. Eine berechnete Listenspalte lässt sich filtern (gleich, ungleich, grösser, kleiner, zwischen, leer) und sortieren: „überfällig“ ist die Spalte `days_between([Soll-Termin]; today())` mit Filter „grösser als 0“, „fällig in 14 Tagen“ `days_between(today(); [Soll-Termin])` zwischen 0 und 14. Vergleiche gibt es in Auswertungen weiterhin nicht (Abschnitt 8). Der Assistent der Auswertungen setzt solche Filter selbst (B-205, ARCHITECTURE Nr. 43, Nachtrag B-205), mit Ergebnis Datum ebenso (`add_days([Rechnungsdatum]; 30)` mit *bis heute*); reicht ein Filter auf das Feld selbst, nimmt er diesen.

**Berechnete Felder mit Ergebnis Datum (B-167):** Ergebnisart *Datum* oder *Datum und Uhrzeit* neben *Ganzzahl* und *Dezimalzahl*. Gespeichert wird in einer Spalte `date` bzw. `datetime`; Anzeige, Filter, Sortierung, Export und Dokumentvorlagen behandeln das Feld wie ein Datumsfeld. `today()` und `now()` bleiben gesperrt, `add_days(start, 30)`, `min(lektionen.datum)` und `coalesce(ende, start)` gehen. Wechselt die Ergebnisart zwischen Zahl und Datum, legt SAFT die Spalte neu an und rechnet alle Werte neu (eine Umwandlung der alten Werte gibt es nicht).

**KI-Assistenten (B-206):** Tabellen-Assistent und KI-App-Designer schlagen solche Felder vor, im Vorschlag mit dem Typ `computed_date` bzw. `computed_datetime` (kein eigenes Feld für die Ergebnisart, Grenze der Grammatik des Anbieters); eine Zahlformel bleibt `computed`. Ihre Anleitung nennt `days_between`, `add_days` und `min`/`max` über Kind-Daten und sagt, dass `today()` und `now()` in berechneten Feldern gesperrt sind. `FormulaCheck` prüft den Ergebnistyp jedes Vorschlags gegen die Ergebnisart (Abschnitt 4, *Ziel*); ein Fehler geht in die Korrekturrunde.

**Auswertungen mit Ergebnis Datum (B-167):** Eine berechnete Listenspalte mit Ergebnis Datum (`add_days([Rechnungsdatum]; 30)`, `coalesce([Ende]; today())`) zeigt ein Datum und lässt sich wie ein Datumsfeld filtern (gleich, vor, nach, zwischen, leer, heute, bis heute, ab heute, diese/letzte/nächste Woche, Monat und Jahr, letzte und nächste N Tage) und sortieren. **Bis heute**, **ab heute**, die **Wochen** (Montag bis Sonntag), **nächster Monat**, **nächstes Jahr** und **nächste N Tage** (heute und die folgenden N − 1 Tage, Gegenstück zu *letzte N Tage*) sind mit B-167 dazugekommen und gelten für Datumsfelder ebenso: Sie gelten bei jeder Ausführung ab dem Tag der Ausführung, heute eingeschlossen, wie `today()` aus PHP (ARCHITECTURE Nr. 42) – „alle Lektionen bis heute“ ist der Filter *bis heute*, „die Lektionen der folgenden Woche“ *nächste Woche*, nie ein Datum der Erstellung als fester Wert. Als Wert je Datensatz einer Kennzahl sind über Datumswerte nur `min` und `max` erlaubt. Die Kennzahl aus Werten bleibt Zahl: `days_between` über Kennzahlen ist geplant (◇).


## 15. Felder des Haupt-Datensatzes (B-166)

Ein berechnetes Feld liest Felder des Datensatzes, auf den eine Verknüpfung zeigt, mit `verknüpfung.feld`: im Kurs der Tarif der Kursart `kursart.tarif_semester`, in der Position `artikel.preis`. Der erste Teil ist der technische Name des **Verknüpfungsfelds** dieser Tabelle (wie bei „Übernehmen aus“ und im Zeilenrecht), nicht der Name der Tabelle. Anders als „Übernehmen aus“ ist der Wert keine Kopie: Er folgt dem Haupt-Datensatz (Nachführung unten).

**Felder:** dieselben wie für Felder des eigenen Datensatzes (Abschnitt 4): Zahl, Ja/Nein und berechnete Felder zum Rechnen, Datum und Datum und Uhrzeit als Datumswert, Text, Auswahl und Verknüpfung in Vergleichen und Textfunktionen; nicht Benutzer- und Dateifelder. Fehler bei der Prüfung sind:

- ein Haupt-Datensatz in einer **angebundenen Tabelle** (dort ändern sich Werte auch ausserhalb von SAFT, die Nachführung sähe es nicht);
- in einer Tabelle einer **anderen App** ein Feld, das diese App nicht freigibt (wie bei „Übernehmen aus“);
- bei einer Verknüpfung auf die **eigene Tabelle** (Baum, z. B. `vorgesetzter.lohn`) ein berechnetes Feld – es rechnete von Ebene zu Ebene;
- ein **Kreis über Tabellen**, z. B. `kurse.x = kursart.y` und zugleich `kursarten.y = sum(kurse.x)`. Die Prüfung folgt Feldern, Feldern des Haupt-Datensatzes und Aggregaten über alle Tabellen und nennt den Kreis.

**Eine Ebene (Entscheidung 03.12.2026, RULES.md Frage 4).** `auftrag.kunde.land` ist ein Fehler. Wer mehrere Ebenen braucht, legt in der Zwischentabelle ein berechnetes Feld an (im Auftrag `kunde_land = kunde.land`) und liest es von dort (`auftrag.kunde_land`); die Nachführung setzt sich über diese Kette fort. So bleibt jede Stufe sichtbar, prüfbar und in Auswertungen nutzbar, und die Nachführung muss keine Pfade rückwärts auflösen.

**Wo:** in berechneten Feldern (auch im Tabellen-Assistenten und im KI-App-Designer) und in der Formel einer Sammeländerung (B-166 E2, unten). In Auswertungen ist ein Feld des Haupt-Datensatzes ein Feld mit Pfad (unten). In der Bedingung „Vergeben, wenn“ eines Nummernkreises ist die Schreibweise nicht erlaubt (eine vergebene Nummer folgt dem Haupt-Datensatz nicht). Das Zeilenrecht hat eigene Pfade (Abschnitt 13). In einem Aggregat bleiben Pfade Felder der Kind-Tabelle; Felder des Haupt-Datensatzes eines Kind-Datensatzes (`sum(positionen.artikel.preis)`) gibt es nicht.

**Mehrdeutig:** Heisst ein Verknüpfungsfeld der Tabelle wie eine ihrer Kind-Tabellen, ist jeder Pfad mit diesem Namen ein Fehler; das Feld umbenennen löst es. `sum(kursart.tarif_semester)` ist ein Fehler mit dem Hinweis, dass Aggregate über Kind-Tabellen gehen.

**Leer:** Ist die Verknüpfung leer oder gibt es den Haupt-Datensatz nicht mehr, ist der Wert leer; weiter wie Abschnitt 5 (`coalesce(kursart.tarif_semester, 0)`). Ein Haupt-Datensatz im Papierkorb liefert weiter seine Werte (die Löschsperre lässt ihn dorthin nur, wenn keine aktiven Datensätze auf ihn zeigen). Im berechneten Feld wird **ohne Zeilenrecht** gelesen (Sammeländerung und Auswertungen unten): Das Ergebnis ist eine Eigenschaft des Datensatzes, nicht der Person, wie bei Summen und „Übernehmen aus“ (`read-sites.json`, Scope `system`).

**Nachführung:** Ändert sich am Haupt-Datensatz ein Feld, das eine Formel einer anderen Tabelle liest, rechnet SAFT die Datensätze neu, die auf ihn zeigen – nach dem Speichern im RecordWriter (Phase „Nachher“, nach den Summen):

| Zahl der Datensätze, die auf ihn zeigen | Nachführung | Protokoll |
|---|---|---|
| bis 500 (`Recalculator::BLOCK`) | sofort, in derselben Transaktion; jeder geänderte Datensatz wird über den RecordWriter gespeichert und führt seinerseits Summen und Haupt-Datensatz-Felder weiter nach | wie bei Summen: Eintrag im Änderungsprotokoll des Datensatzes |
| mehr als 500 | nach dem Commit als Arbeit „Berechnete Felder neu berechnen“, nur für diese Datensätze, dann wie nach einer Formeländerung für die abhängigen Tabellen | wie nach einer Formeländerung: ohne Eintrag, ohne neuen Änderungszeitpunkt |

Datensätze im Papierkorb werden beim sofortigen Nachführen übersprungen; Wiederherstellen rechnet sie neu. Ändert sich nur ein Feld, das keine Formel liest, geschieht nichts. Wechselt ein Datensatz die Verknüpfung, rechnet er beim Speichern ohnehin neu. Ändert sich eine Formel, rechnet die Arbeit „Berechnete Felder neu berechnen“ auch die Tabellen nach, die Felder dieser Tabelle lesen.

**Sammeländerung (B-166 E2, Entscheidung 04.12.2026):** Die Formel liest `verknüpfung.feld` wie ein berechnetes Feld, aber **im Namen der Person**, die die Sammeländerung startet: Sie schreibt die Formel selbst, und das Ergebnis darf nichts zeigen, was sie nicht sehen darf. Darum gilt:

- Darf die Person die Tabelle des Haupt-Datensatzes nicht sehen (Recht *sehen*), wird die Formel abgelehnt („Sie dürfen die Tabelle dieser Verknüpfung nicht sehen“).
- Einen Haupt-Datensatz, den ihr Zeilenrecht ausblendet, liest die Formel als leer; ergibt das ein leeres Ergebnis, bleibt der Datensatz unverändert und zählt als „ohne Wert“ (wie Abschnitt 5). Haupt-Datensätze im Papierkorb liefern ihre Werte wie oben.
- Bei einer Verknüpfung auf die **eigene Tabelle** (Baum) darf die Formel kein Feld lesen, das dieselbe Sammeländerung ändert (`lohn = vorgesetzter.lohn * 1.02`): Der Wert hinge davon ab, ob der Vorgesetzte schon geändert ist, und widerspräche der Regel, dass alle Formeln die Werte vor der Änderung sehen (`BULK_EDIT.md` §12 Frage 7). Andere Felder des Vorgesetzten sind erlaubt.
- Gelesen wird je Block in einer Abfrage je Verknüpfung (`BulkChange::prepare()`), in Prüfung, Vorschau und Schreibphase gleich.

Aggregate über Kind-Tabellen lesen in der Sammeländerung weiterhin ohne Zeilenrecht (wie berechnete Felder).

**Auswertungen (B-166 E2, Entscheidung 04.12.2026):** Auswertungen brauchen keine eigene Schreibweise: Ein Feld des Haupt-Datensatzes ist dort ein **Feld mit Pfad** über die Verknüpfung (`[Kursart › Tarif je Semester]`), und die Abfrage holt es mit einem LEFT JOIN. Es gilt das **Zeilenrecht der Person** wie für jede Spalte einer Auswertung (ARCHITECTURE Nr. 37): Ein nicht sichtbarer Haupt-Datensatz ergibt `NULL`, die Formel damit leer; leere Verknüpfung ebenso. Gelöschte Haupt-Datensätze zählen in Auswertungen nie mit. Das weicht bewusst vom berechneten Feld ab, das ohne Zeilenrecht und mit Papierkorb liest: Ein berechnetes Feld ist eine Eigenschaft des Datensatzes, eine Auswertung zeigt, was die Person sieht. Wer denselben Wert ohne diese Abweichung braucht, wertet das berechnete Feld aus.

**Konformität:** Die Hilfstabelle `formel_konformitaet` hat eine Verknüpfung `m` auf die Hilfstabelle `formel_konformitaet_haupt` (Felder `a`, `d`, `s`, `t` wie oben). In `fields` setzt `"m.a": "10"` den Wert im Haupt-Datensatz; ohne `m.…` bleibt die Verknüpfung leer. Fälle mit `m.` laufen im Kontext `field` über den Recalculator, im Kontext `bulk` über `BulkFormula` (die den Haupt-Datensatz aus der Datenbank lesen) und im Kontext `report` über einen Join auf `formel_konformitaet_haupt` mit `[m.a]` bzw. `[m.d]` als Feldern mit Pfad; Fälle mit `if`, Vergleichen oder Textfunktionen nur in `field` und `bulk`.

**Gespeichert** wird der Knoten `['master' => 'kursart', 'master_field' => 'tarif_semester', 'master_table' => 'kursarten']`, mit Namen wie die übrigen Formeln: Umbenennen der Verknüpfung oder des Felds im Haupt-Datensatz zieht nach; Löschen, Typwechsel und ein anderes Ziel der Verknüpfung sind gesperrt, solange eine Formel sie liest.

## 16. Kontext Auswahl (B-142 P1a.1)

Entschieden am 04.12.2026 (ARCHITECTURE Nr. 52, PROCESSES.md §6.3 und Frage 22), gebaut am 05.12.2026 (B-142 P1a.1,
EdElling/SAFT-XT-planung#175). Matrix: Spalte *Auswahl* in Abschnitt 2; Fälle: Kontext `select` in Abschnitt 12.

**Zweck:** Eine Auswahl ist eine Bedingung, die eine Menge von Datensätzen einer Grundtabelle bestimmt. Erlaubt ist
die Sprache des Feldkontexts mit `today()` und `now()`, dazu `isblank()`, `exists()` und `user()` aus dem
Zeilenrecht und `notexists()`. In Läufen kommen `param()` und `@name.feld` als feste Teile dazu (Abschnitt 17). Bedingungen an einem einzelnen Datensatz
(`if`, `wait when`, Regeln) gehören nicht hierher; sie rechnet PHP.

**Verknüpfung gegen festen Schlüssel** (07.12.2026, ARCHITECTURE Nr. 63): Anders als im Zeilenrecht darf eine
Verknüpfung mit `=` oder `<>` gegen einen festen Schlüssel stehen – eine Zahl, einen nicht leeren Text oder einen
festen Teil eines Laufs, der zu einem solchen wird (`semester = param(semester)`, `kunde = @kunde`). Der Vergleich geht
in den Vorfilter wie einer auf die Spalte der Verknüpfung, auch innerhalb von `exists()`.

**Der Datensatz selbst** (09.12.2026, B-229, Nachtrag zu ARCHITECTURE Nr. 63): `id = param(x)` und `id <> param(x)`
wählen genau den Datensatz bzw. alle anderen, aber nur, wenn `x` ein Parameter der Art `record` **derselben Tabelle**
ist (innerhalb von `exists()` der Kind-Tabelle). `ProcessScope::bind()` markiert dessen Wert mit der Tabelle; ohne
Markierung ist `id` ein Fehler, der das Glied ungültig macht (kein Nachfilter). Einen frei geschriebenen Schlüssel
(`id = 5`) gibt es nicht, auch nicht in der Datenansicht, in Befehlen und im Zeilenrecht; andere Vergleichszeichen auch
nicht. Hat eine angebundene Tabelle ein eigenes Feld `id`, ist `id` dieses Feld wie bisher. Ein leerer Parameter
erfüllt keinen Vergleich. Fehlermeldungen nennen das Glied wie geschrieben (`param(x)`), nie den eingesetzten Wert.

**Feld eines Parameter-Datensatzes** (09.12.2026, B-234, Nachtrag zu ARCHITECTURE Nr. 63): `param(x).feld`, auch über
Verknüpfungen (`param(schueler).rechnung_an.ort.name`), ist ein fester Teil wie `param(x)` (Abschnitt 17) und geht in den
Vorfilter. Endet der Pfad auf einer Verknüpfung, ist der Wert deren Schlüssel mit der Zieltabelle als Markierung:
`kontaktperson = param(schueler).rechnung_an` vergleicht die Verknüpfung (Nr. 63), `id = param(schueler).rechnung_an`
wählt auf der Zieltabelle genau diesen Datensatz. Hinweise zu Gliedern im Nachfilter nennen das Glied wie geschrieben.

**Auswertung:** Die Bedingung wird an ihren obersten `and`-Gliedern geteilt (`SelectionAnalyzer`).

| Glied | Weg |
|---|---|
| in der Teilmenge des Zeilenrechts (Abschnitt 13) ohne `master()` | Vorfilter: Abfrage über den Query Builder (`RowFilterAnalyzer::compileSelection()`, `RowFilterCompiler`) |
| feste Teile ohne Feld: `today()`, `now()`, `add_days()` auf einem festen Datum und einer festen Zahl, Vorzeichen vor einer Zahl | vorab in PHP zu einem Wert ausgerechnet, danach wie ein fester Wert |
| berechnetes Feld | Vorfilter: gespeicherte Spalte seines Ergebnistyps (anders als im Zeilenrecht erlaubt) |
| Feld gegen Feld: Zahl gegen Zahl, Datum gegen Datum, Datum und Uhrzeit gegen Datum und Uhrzeit, beide ohne Pfad | Vorfilter (`whereColumn`); leere Seite ergibt 0 wie in Abschnitt 5 |
| Rechnen mit Feldern, `if`, Text- und Plugin-Funktionen, `days_between`, mehrzeiliger Text, `<`/`>` auf Text, Feld des Haupt-Datensatzes gegen Feld, Aggregate (nur ohne Person) | Nachfilter: `Evaluator::evaluateCondition()` auf der vorgefilterten Menge |
| `isblank`, `exists`, `notexists`, `user`, Pfade über mehr als eine Verknüpfung in einem nicht übersetzbaren Glied | Fehler: diese Bausteine gibt es nur im Vorfilter |

**Regel:** Die PHP-Auswertung ist die Referenz. Der Vorfilter darf nie einen Datensatz ausschliessen, den PHP träfe;
die Konformitätsfälle laufen einmal ganz in PHP und einmal auf dem gemischten Weg und müssen gleich enden, auf allen
drei Datenbanken. Für `isblank`, `exists`, `user` und Pfade, die PHP hier nicht rechnet, sind die Fälle des Kontexts
`row` die Referenz. Daraus folgt die **Klasse** einer Auswahl: *ganz übersetzbar* (kein Nachfilter), *gemischt* oder
*nur PHP*; der Prüfer meldet sie und nennt je nicht übersetzbares Glied den Grund, für `days_between(…) > n` die
Umformung `feld < add_days(today(), -n)`.

**Text:** In den Bedingungskontexten Zeilenrecht, Auswahl, Regel und Prozess vergleichen `=` und `<>` Text ohne
Unterscheidung von Gross- und Kleinschreibung, sonst genau (wie Abschnitt 13, Nr. 41). Im Nachfilter tut das die
Betriebsart „Bedingung“ des `Evaluator` (`mb_strtolower`). In berechneten Feldern, in der Sammeländerung und in
Auswertungen bleibt der Vergleich genau.

**Zeilenrecht:** Handelt eine Person, gelten ihre Zeilenrechte für die Grundtabelle (Scope) und für Pfade und
`exists` der Bedingung (`RowFilter::apply()` in den Unterabfragen); jede Tabelle darin muss sie sehen dürfen
(Tabellenrecht), sonst ist die Auswahl ungültig. Ein nicht sichtbarer Haupt-Datensatz liest sich im Nachfilter als
leer (wie Abschnitt 15, Sammeländerung). Aggregate über Kind-Datensätze sind für Personen gesperrt, bis sie mit
Zeilenrecht lesen (B-210). Bei Definitionen für alle liest die Bedingung ohne Zeilenrechte der auslösenden Person, nur
auf den deklarierten Tabellen (ARCHITECTURE Nr. 49). Das gilt für Vor- und Nachfilter; auch die Haupt-Datensätze des
Nachfilters gehören mit `record.search` in die Wirkung (B-259, Nr. 119).

**Zählen:** Ganz übersetzbar zählt eine Abfrage. Mit Nachfilter zählt `SelectionQuery::count()` genau, solange der
Vorfilter höchstens `APP_DATA_BULK_MAX` Datensätze liefert, sonst „höchstens n“. Ein Lauf zählt in seiner Arbeit genau
(`select`); Kennzahlen über einen Nachfilter als Arbeit sind B-224 (EdElling/SAFT-XT-planung#179).

**Nur in der Auswahl** (B-226, EdElling/SAFT-XT-planung#190, 06.12.2026): `notexists(kind, bedingung[, verknüpfung])`
ist wahr, wenn kein Kind-Datensatz über die Verknüpfung auf den Datensatz zeigt und die Bedingung erfüllt; Argumente,
Tiefe, Zeilenrechte der Kind-Tabelle und Papierkorb wie `exists()`, Abfrage `whereNotExists`. „Schüler ohne aktive
Anmeldung“ ist `notexists(anmeldungen, status = 'aktiv')`. Ein allgemeines `not()` gibt es nicht: In SQL fiele
`NOT (betrag > 5)` bei leerem Betrag weg, nach Abschnitt 5 wäre es wahr. `isblank(dateifeld)` ist wahr, wenn keine
Datei angehängt ist (leere Dateifelder stehen als `NULL` in der Spalte, wie beim Filter „Ohne Dateien“); jeder andere
Gebrauch eines Dateifelds ist ein Fehler, auch im Nachfilter. Im Zeilenrecht gibt es beides nicht.

**Sprunglink:** `?where=<Formel>` an der Datenansicht öffnet eine vorübergehende Ansicht mit dem Filter „Auswahl“
(`SelectionFilter`), nur für ganz übersetzbare Auswahlen und mit den Rechten der Person beim Öffnen; andere werden
gemeldet. Die eingefrorene Trefferliste eines Laufs öffnet `?process=<uuid>` (Abschnitt 17).

**Abgrenzung:** Die Filter der Auswertungen (`ReportDefinition::filters`) bleiben eine eigene Struktur mit eigener
Bedeutung: „ungleich“ schliesst dort leere Werte ein, in der Formel ist `<>` mit leerer Seite 0.

## 17. Kontext Prozess (B-142 P1a.2)

Gebaut am 06.12.2026 (B-142 P1a.2, EdElling/SAFT-XT-planung#176; ARCHITECTURE Nr. 48, 49, 52; PROCESSES.md §6–8).
Kein eigener Funktionsumfang in der Matrix: Ein Lauf verwendet die Sprache des Feldkontexts mit `today()` und `now()`
und setzt vorher seine **festen Teile** ein. Die Klasse ist `ProcessExpressions`, die festen Teile kennt `ProcessScope`.
Im Formular „Ablauf“ (B-261, Nr. 84) bietet der Formeleditor dafür die Funktionen der Sammeländerung und die Gruppen
„Parameter“ (`param(x)`) und „Variablen“ (`@name`) an und prüft wie der Prüfer; der Filter der Auswahl steht im Kontext
Auswahl (Abschnitt 16).

**Feste Teile:** `param(name)` ist der Wert eines Parameters, `@name.feld` ein Feld des Datensatzes, den ein Befehl mit
`as` angelegt hat, `@name` dessen Schlüssel. `ProcessScope::bind()` ersetzt sie vor dem Prüfen durch Literale ihres
Typs (Datum, Zahl, Text, Ja/Nein). Damit gehen sie in der Auswahl in den Vorfilter wie ein fester Wert:
`faellig_am < add_days(param(stichtag), -30)` ist ganz übersetzbar. Beim Prüfen der Definition stehen Platzhalter
ihres Typs (`ProcessScope(placeholders: true)`); ein unbekannter Parameter oder eine unbekannte Variable ist ein
Fehler mit Pfad. Der Wert eines Parameters `record` trägt seine Tabelle als Markierung, damit `id = param(x)` in
`select.where` und `record.create_each` gilt (Abschnitt 16); in der Bedingung von `record.update_where`, die als Text an
den Befehl geht, meldet der Prüfer `id` als Fehler. **Feld eines Parameters `record`** (B-234): `param(x).feld` bzw.
`param(x).verknüpfung.feld`, höchstens 5 Glieder, jedes ausser dem letzten eine Verknüpfung in derselben Verbindung,
kein Dateifeld; `param(x).id` ist `param(x)`. `ProcessScope` liest jeden Datensatz entlang des Pfads einmal je Lauf:
handelt eine Person (Vorschlag, persönlicher Lauf), mit ihren Zeilenrechten, sonst ohne sie; der Prüfer leitet dann das
Lesen jeder gelesenen Tabelle ab (Nr. 49). Eine leere Verknüpfung unterwegs ergibt leer; ein nicht sichtbarer oder
gelöschter Datensatz ist ein Fehler, der den Pfad wie geschrieben nennt (`processes.errors.param_path_record`), ebenso
eine Tabelle, die die handelnde Person nicht sehen darf (`processes.errors.link_table`). Ein
Punkt nach einer anderen Funktion ist ein Lesefehler. `today()` und `now()` sind der **Zeitpunkt der Instanz** (Start), für alle Schritte und Treffer
gleich, auch wenn die Verarbeitung über Mitternacht läuft.

| Stelle | Formel | Felder | Auswertung |
|---|---|---|---|
| `params[].default` | ohne Felder, z. B. `today()`, `add_days(today(), -30)`, `10`; kein `param(x).feld` | keine | einmal beim Öffnen des Startdialogs bzw. beim Start |
| `select.where` | Kontext Auswahl (Abschnitt 16), mit festen Teilen | Grundtabelle | Vor- und Nachfilter, **ohne** Zeilenrechte der startenden Person, nur auf deklarierten Tabellen (Nr. 49) |
| `if.condition` | Bedingung wie Feldkontext | Felder des Treffers | `Evaluator::evaluateCondition()`; Text ohne Gross-/Kleinschreibung (Abschnitt 16, *Text*) |
| `command.values` bei Zahl, Ja/Nein, Datum, Datum und Uhrzeit | Formel wie Sammeländerung, **streng** | Felder des Treffers, das Zielfeld meint seinen bisherigen Wert | `Evaluator::evaluateStrict()`: Division durch 0 ist ein Fehler je Treffer; Ergebnistyp muss zum Feld passen (Abschnitt 4) |
| `command.values` bei Text, Auswahl, Verknüpfung, Benutzer | **einfacher Wert**: `'Text'`, Zahl, Feld des Treffers, `id`, `param(x)`, `param(x).feld`, `@name`, `@name.feld` | wie links | ohne Rechnen; anderes ist ein Fehler („Hier ist nur ein einfacher Wert möglich“) |
| `notify.title`, `notify.text` | Platzhalter `{{feld}}`, `{{@name.feld}}`, `{{param(x)}}`, `{{param(x).feld}}` im Text je Sprache | Felder des Treffers | eingesetzt als Text, ohne Formel |

**Stand des Treffers:** Je Treffer liest SAFT den Datensatz einmal, prüft seine Version gegen die Vorschau
(`processes.hit_changed`) und rechnet alle Bedingungen und Werte dieses Durchgangs mit **diesem** Stand – auch nach
einem `record.update` am Treffer im selben Durchgang. `mahnstufe + 1` und eine Bedingung `mahnstufe = 2` danach sehen
also beide die Stufe vor dem Mahnen. Aggregate über Kind-Datensätze rechnen wie im Feldkontext mit dem gespeicherten
Bestand, ohne Zeilenrechte (deklarierte Wirkung).

**Leer:** wie überall (Abschnitt 5). Ein neues Feld ohne Wert ist leer, `mahnstufe < 3` ist dann nicht erfüllt; die
Auswahl schreibt `isblank(mahnstufe) or mahnstufe < 3`, der Wert `coalesce(mahnstufe, 0) + 1`. Ein leeres Ergebnis
eines Werts setzt das Feld leer (anders als die Sammeländerung, die den Datensatz dann unverändert lässt).

**Ergänzt in P1b.2** (07.12.2026, EdElling/SAFT-XT-planung#194): `as` am `foreach` macht den Treffer zu `@name`
(`@schueler`, `@schueler.rechnung_an`). Ein Parameter vom Typ `record` ist in Formeln der Schlüssel des gewählten
Datensatzes (Platzhalter beim Prüfen: `1`). Das `where` von `record.update_where` ist eine Auswahl auf dessen Tabelle,
das von `record.create_each` eine Auswahl auf der Kind-Tabelle, beide mit festen Teilen; `values` von
`record.create_each` rechnen mit den Feldern des Kinds, `then` setzt einfache Werte am Kind.

**Felder des Haupt-Datensatzes** (`verknüpfung.feld`, Nr. 79 und 119): überall, wo Felder des Treffers stehen, auch in
Platzhaltern und bei Empfängern. Ein Ablauf für alle liest sie mit der deklarierten Wirkung ohne Zeilenrechte. Handelt
eine Person (persönlicher Lauf, einmalige Ausführung, Vorschlag), gilt:

- Sie muss die verknüpfte Tabelle sehen dürfen, sonst ist die Formel ungültig.
- Blenden ihre Zeilenrechte den Haupt-Datensatz aus oder gibt es ihn nicht mehr, scheitert der Treffer
  (`processes.link_record`). In der Auswahl gilt er als leer (Abschnitt 16).
- Eine leere Verknüpfung ergibt leer, Haupt-Datensätze im Papierkorb liefern ihre Werte (Abschnitt 15).

**Nicht im Kontext Prozess:** `user()` und `has_role()`. Ausser in der Auswahl gibt es auch `isblank()`, `exists()` und
Pfade über mehr als eine Verknüpfung nicht, wie im Feldkontext.

**Klartext:** Die Zusammenfassung eines Laufs (`ProcessSummary`) zeigt feste Werte, Parameter mit ihrer Bezeichnung
und `today()` in Worten und die Auswahl als „nach einer Bedingung“ mit der genauen Formel eingeklappt. Bedingungen und
Formeln ganz in Worten sind B-222 (EdElling/SAFT-XT-planung#177).

**Beispiel:** Der Mahnlauf der Musikschule-Demo (`MusikschuleDemoSeeder::dunningRun()`, App 1.10) verwendet alle
Stellen: Vorgaben `today()` und `10`, Auswahl mit `param(stichtag)`, `isblank()` und einem berechneten Feld (`offen`),
`if` mit `coalesce(mahnstufe, 0) = 2`, Werte `coalesce(mahngebuehr, 0) + param(gebuehr)` und `param(stichtag)`,
Platzhalter `{{rechnungsnummer}}` in der Mitteilung.

## 18. Kontext Regel (B-142 P2.1)

Gebaut am 11.12.2026 (B-142 P2.1, EdElling/SAFT-XT-planung#235; ARCHITECTURE Nr. 78; RULES.md §5). Eine Regel rechnet
in der Sprache des Feldkontexts mit `today()` und `now()` (Zeitpunkt des Speicherns) für den Datensatz, der gerade
gespeichert wird. Die Klasse ist `RuleExpressions`; die Funktionen der Regel ersetzt `RuleScope` vor dem Übersetzen
durch Literale, wie `ProcessScope` die festen Teile eines Laufs (Abschnitt 17).

| Funktion | Wert |
|---|---|
| `changed(feld)` | 1, wenn das Feld bei diesem Speichern geändert wurde (auch ein berechnetes Feld, weil SAFT vorab rechnet); beim Anlegen 1, wenn es gefüllt ist; beim Löschen 0 |
| `old(feld)` | Wert vor der Änderung; beim Anlegen leer |
| `isblank(feld)` | 1, wenn das Feld leer ist |
| `user()` | Schlüssel der schreibenden Person; leer ohne Person |
| `has_role('Name')` | 1, wenn die schreibende Person die Rolle der App hat (Name ohne Gross-/Kleinschreibung); eine Rolle, die es in der App nicht gibt, ist ein Fehler |
| Benutzer-Feld | sein Schlüssel als Zahl, damit `verantwortlich = user()` geht |

`changed`, `old` und `isblank` nehmen nur ein Feld des Datensatzes selbst, kein Dateifeld und keinen Pfad. Beim Prüfen
stehen Platzhalter (`changed` 1, `user()` 1).

| Stelle | Formel | Auswertung |
|---|---|---|
| `trigger.when` | Bedingung wie Feldkontext, mit `verknüpfung.feld` und Aggregaten | `Evaluator::evaluateCondition()`; Text ohne Gross-/Kleinschreibung |
| `set.values` bei Zahl, Ja/Nein, Datum, Datum und Uhrzeit | Formel wie Sammeländerung, **streng** | `Evaluator::evaluateStrict()`; ein Fehler lehnt das Speichern ab (`rules.failed`) |
| `set.values` bei Text, Auswahl, Verknüpfung, Benutzer | **einfacher Wert**: `'Text'`, Zahl, Feld, `verknüpfung.feld`, `old(feld)`, `user()` | ohne Rechnen |
| `reject.message` | Platzhalter `{{feld}}`, `{{verknüpfung.feld}}` oder eine Formel im Text je Sprache | eingesetzt als Text |

`verknüpfung.feld` und Aggregate liest der `Recalculator` wie bei berechneten Feldern ohne Zeilenrecht (Abschnitt 15);
der Prüfer leitet für jede gelesene Tabelle `record.search` in der deklarierten Wirkung ab. Tabellen anderer Apps
liest eine Regel in P2.1 nicht.
