# Konzept: Workflows für Anwender (Muster, Dashboard, Gruppen, benannte Ereignisse) in SAFT XT

Stand: 01.01.2027 (Ablaufbild umgesetzt; Abschnitte 5 und 8, B-287 #286, ARCHITECTURE Nr. 120) · 31.12.2026 (W5/E2 umgesetzt, W5 abgeschlossen: Geltung in allen Listen und auf der Instanzseite, Aufbewahrung einmaliger Instanzen; Abschnitte 4, 8, Leitplanke 10 in Abschnitt 9, Frage 10 entschieden, B-275 #260, ARCHITECTURE Nr. 118) · 31.12.2026 (W5/E1 umgesetzt: „Einmal ausführen“ ohne KI, Geltung und Herkunft getrennt; Abschnitte 4, 8 und Leitplanke 10 in Abschnitt 9, B-275 #260, ARCHITECTURE Nr. 117) · 31.12.2026 (Stand-Vermerk an der Leitplanke 7 in Abschnitt 9: persönliche Abläufe und das Konto, B-308 #312, ARCHITECTURE Nr. 116) · 31.12.2026 (Stand-Vermerk an der Leitplanke 7 in Abschnitt 9: kein Empfänger mehr, B-307 #311, ARCHITECTURE Nr. 115) · 31.12.2026 (Stand-Vermerk an der Leitplanke 7 in Abschnitt 9: Nutzungen einer Person, B-292 #292, ARCHITECTURE Nr. 114) · 17.12.2026 (P6b.3b umgesetzt: Stand-Vermerke in Abschnitt 8 und an den Leitplanken 7 und 9 in Abschnitt 9; Regeln, Läufe, Prozesse aus Worten und Startrechte je Rolle im Schritt „Automatisierung“, #306, ARCHITECTURE Nr. 112) · 17.12.2026 (P6b.3a umgesetzt: Stand-Vermerk in Abschnitt 8; Schritt „Automatisierung“ mit Mustern und Gruppen, #305, ARCHITECTURE Nr. 111) · 16.12.2026 (W4 umgesetzt: Stand-Vermerk in Abschnitt 6, Abschnitt 8, Stand-Vermerke an den Leitplanken 7, 8, 9 und 12 in Abschnitt 9, Fragen 4 und 5 entschieden; B-273/W4 #299, ARCHITECTURE Nr. 108) · 16.12.2026 (W3 umgesetzt: Stand-Vermerke in Abschnitt 5 und 6, Abschnitt 8, Stand-Vermerke an den Leitplanken 7, 8 und 9 in Abschnitt 9, Frage 4 entschieden, Frage 5 an W4; B-273/W3 #298, ARCHITECTURE Nr. 107) · 16.12.2026 (W2 umgesetzt: Abschnitt 3.6, Abschnitt 8, Stand-Vermerke an den Leitplanken 3, 5, 7, 8, 9 und 12 in Abschnitt 9, Fragen 1 und 2 entschieden; B-272/W2 #293, ARCHITECTURE Nr. 106) · 16.12.2026 (B-262 #243: Stand-Vermerke an den Leitplanken 7 und 12 in Abschnitt 9, ARCHITECTURE Nr. 105) · 16.12.2026 (W1 umgesetzt: Abschnitt 3.5, Abschnitt 8, Stand-Vermerke an den Leitplanken 1 bis 4 und 7 in Abschnitt 9, Frage 3 entschieden; B-272/W1 #288, ARCHITECTURE Nr. 104) · 15.12.2026 (Abschnitt 9 Leitplanke 7: Prüf-Assistent für Anträge fragt `ProcessRequests::canDecide`, P6b.2b, Nr. 101) · 15.12.2026 (Abschnitt 9 Leitplanken 1, 6, 8, 10: Assistent für Prozesse nutzt `TriggerForm`, den Prüfer, das Register und `SummaryText`, P6b.2a, Nr. 100) · 15.12.2026 (Abschnitt 9 Leitplanke 1: Auslöser als Baustein im Blockeditor, P5.3a, Nr. 99) · 14.12.2026 (Abschnitt 5: Befehle aus P4 in einmaligen Abläufen des Assistenten, P6a.2b, Nr. 96) · 14.12.2026 (Abschnitt 5: einmalige Prozesse mit Wartepunkten umgesetzt, P6a.2a, Nr. 95) · 13.12.2026 (Verweis auf CONFIG_PERSPECTIVE.md in Abschnitt 5: Kacheln als Bausteine; erste Fassung aus der Diskussion vom 13.12.2026; B-272 und B-273 dem Milestone v0.19.0 zugeteilt; P6b.2 geteilt, der Schritt „Automatisierung“ in „App gestalten“ als P6b.3 nach v0.19.0, Abschnitt 8) · Status: **Perspektive, nach v0.18.0**
(Entscheid 13.12.2026: Die laufende Umsetzung von PROCESSES.md bis P6 im Milestone v0.18.0 wird weder unterbrochen
noch verlängert; v0.18.0 schliesst zuerst mit einem Release ab. Die Leitplanken in Abschnitt 9 gelten ab sofort für
die übrigen Etappen), bewusst grob · Backlog: B-272 bis B-277 (EdElling/SAFT-XT-planung#257 bis #262) · Bezug:
[PROCESSES.md](PROCESSES.md) (B-142, Engine, Befehle, Läufe, Regeln, Menschen im Prozess), [RULES.md](RULES.md),
[APP_ADMIN.md](APP_ADMIN.md) (Rechte je App, Nr. 60), [MASKS.md](MASKS.md) (Leitplanke 4: Parameter als Daten),
[AI_AGENTS.md](AI_AGENTS.md) (flüchtige Definitionen, Antrag), [FORMULA_SPEC.md](FORMULA_SPEC.md)

## Inhalt

- [1. Frage und Kurzfassung](#1-frage-und-kurzfassung)
- [2. Was heute trägt und was fehlt](#2-was-heute-trägt-und-was-fehlt)
- [3. Der einmalige Anlass auf einem Standardmuster](#3-der-einmalige-anlass-auf-einem-standardmuster)
- [4. Einmalig, für mich, für alle](#4-einmalig-für-mich-für-alle)
- [5. Seite „Automatisierung“ je App](#5-seite-automatisierung-je-app)
- [6. Rechte bei vielen Definitionen](#6-rechte-bei-vielen-definitionen)
- [7. Wirkungen an beliebigen Orten, frei definierte Auslöser](#7-wirkungen-an-beliebigen-orten-frei-definierte-auslöser)
- [8. Etappen und Aufwand](#8-etappen-und-aufwand)
- [9. Leitplanken bis zur Umsetzung](#9-leitplanken-bis-zur-umsetzung)
- [10. Offene Fragen](#10-offene-fragen)

## 1. Frage und Kurzfassung

Die Prozess-Engine (PROCESSES.md) kann seit P3.3 Abläufe mit Entscheidungen, Wartepunkten, Freigaben und Fristen. Vier
Fragen standen am 13.12.2026 zur Diskussion:

1. Wie definieren **normale Anwender** in einer App „Workflows“, und welche Werkzeuge fehlen dafür?
2. Lassen sich **Ad-hoc-Workflows** („Wegwerf-Workflows“) von einer ständigen Sammlung unterscheiden?
3. Wie sieht ein **Dashboard je App** aus, das Läufe und Prozesse gruppiert zeigt und starten lässt?
4. Wie bleiben **Berechtigungen** bei vielen Läufen und Prozessen einfach und durchschaubar?

Kurzfassung der Antworten:

- Ein Workflow für Anwender ist zuerst der **einmalige Anlass auf einem Standardmuster**: „Diese Rechnung bitte von
  Anna freigeben lassen, bis Freitag.“ Das Muster ist ein gewöhnlicher, freigegebener Prozess mit Parametern;
  flüchtig ist nur die Instanz. Es fehlen der Start am Datensatz mit Dialog, die Parameterart „Person“, die Sicht am
  Datensatz und mitgelieferte Muster (Abschnitt 3).
- Die Unterscheidung **einmalig → für mich → für alle** gibt es schon; einmalig geht aber nur über den Assistenten
  (Abschnitt 4).
- Eine **Seite „Automatisierung“** je App zeigt Läufe und Prozesse als Kacheln in Gruppen. Dafür braucht eine
  Definition eine **Gruppe** (Abschnitt 5).
- Rechte bleiben bei den **Rollen der App**; die Gruppe trägt ein Startrecht, gepflegt wird von beiden Seiten, eine
  Matrix zeigt, wer was darf (Abschnitt 6).
- Perspektivisch treten Wirkungen **an beliebigen Orten** ein, und Auslöser werden als **benannte Ereignisse** frei
  definiert: Kriterien über mehrere Tabellen, die wahr werden, ohne ausgewiesenes Statusfeld (Abschnitt 7).

**Nicht Ziel:** ein zweites Format neben `saft-process/1`, ein zweites Rechtesystem neben den Rollen der App, eine
BPMN-Oberfläche. Alles hier ist eine Ansicht auf, ein Start von oder ein Auslöser für Definitionen der bestehenden
Engine.

## 2. Was heute trägt und was fehlt

| Baustein | Stand 13.12.2026 | Fehlt für Anwender |
|---|---|---|
| Prozess für einen Datensatz (`trigger.on: record`, `@record`, P3.2) | Start beim Speichern oder über `process.start` einer Regel; höchstens eine offene Instanz je Prozess und Datensatz | Start von Hand am Datensatz mit Dialog |
| Regel-Knopf (`manual`, P2.4) | Parameter als Formeln über dem Datensatz | Abfrage beim Klick; zwei Definitionen (Regel und Prozess) für eine Absicht |
| Parameter (`PARAM_TYPES`: `date`, `number`, `text`, `boolean`, `record`; `ParamInputs`) | Startdialog aus der Beschreibung (MASKS Leitplanke 4) | Art „Person“, Auswahlliste (B-236, #210) |
| `human` (P3.3) | `approve`, `input`, an Person, Rolle, Personenfeld; wer zuerst erledigt, erledigt für alle | alle bzw. nacheinander, Vertretung, Weiterleiten |
| Instanz am Datensatz (`record_table_id`, `record_key`) | Spalte „Datensatz“ in der Liste der Instanzen | Abschnitt am Datensatz selbst |
| Bearbeiten eines Prozesses | JSON mit Prüfergebnis; Blockeditor (P5.3a, Nr. 99); aus Worten im Assistenten · Daten (P6a.2) und im Formular (P6b.2a, Nr. 100) | Muster statt leerem Editor, Ablaufbild (umgesetzt, Nr. 120) |
| Flüchtige Definition (§8.7, Nr. 65) | nur Vorschlag des Assistenten, nur Art `run` | einmalig ohne KI, Aufbewahrung |
| Listen „Läufe“, „Prozesse“, „Regeln“ | je Art eine Liste, Rechte je Definition (`processes.run.<key>`) | Ordnung nach Fachthema, Startseite, Rechte in Gruppen |
| Auslöser | Schreibvorgang an einer Tabelle, Bedingung über den Datensatz und eine Ebene darüber | Kriterien über mehrere Tabellen, Übergang „wird wahr“, Zeit |
| Wirkung | jede Tabelle der eigenen App (deklarierte Wirkung), Mengen mit P3.4 | andere Apps, Nachschlagen ohne Verknüpfung (Frage 42) |
| Statusmodell (PROCESSES Frage 3) | zurückgestellt | siehe 7.2: geht in benannten Ereignissen auf |

## 3. Der einmalige Anlass auf einem Standardmuster

B-272 (EdElling/SAFT-XT-planung#257).

### 3.1 Zielbild

Die Anwenderin steht auf einem Datensatz (oder hat mehrere markiert) und wählt **„Workflow starten“**. Sie nimmt ein
Muster, füllt wenige Felder aus (wer, bis wann, Bemerkung) und schickt ab. Danach sieht sie am Datensatz, wo es steht,
und kann zurückziehen. Die zuständige Person findet die Aufgabe in „Meine Aufgaben“; das Ergebnis erreicht die
startende Person über die Glocke (`notify` an `starter`).

Dahinter liegt kein neuer Mechanismus: Ein **Muster** ist ein für alle freigegebener Prozess der Art `process` für
einen Datensatz, ohne `events`, mit Parametern. Geprüft, freigegeben und mit deklarierter Wirkung versehen wird er
einmal, von der Verwaltung der App. „Ad hoc“ ist der Anlass, nicht der Ablauf.

### 3.2 Was dazukommt

1. **Start von Hand am Datensatz mit Dialog.** Eine Eigenschaft des Auslösers (Arbeitsname `trigger.manual` am Prozess
   für einen Datensatz: als Knopf in der Zeile, im Datensatz und als Sammelaktion), nicht eine Hilfsregel mit
   `process.start`. Der Dialog entsteht aus den Parametern des Prozesses (`ParamInputs`).
2. **Parameterart „Person“.** Auswahl unter den aktiven Mitgliedern der App, die den Datensatz lesen dürfen; sonst
   entstünde eine Aufgabe, die niemand sieht. Dazu die Auswahlliste mit festen Werten.
3. **Abschnitt „Workflows“ am Datensatz.** Laufende Instanzen mit Zustand („wartet auf Einkauf seit 2 Tagen“),
   Zuständigen und Link zur Aufgabe, abgeschlossene mit Ergebnis. Er hängt an der Instanz (`record_table_id`,
   `record_key`), nicht an einem Statusfeld.
4. **Mitgelieferte Muster.** SAFT liefert Vorlagen mit, die Verwaltung schaltet sie je Tabelle ein (eine Kopie je
   Tabelle aus der Vorlage); App-Pakete bringen eigene mit.

| Muster | Ablauf |
|---|---|
| Freigabe einholen | `human approve` an Person oder Rolle mit Frist, Ergebnis an die startende Person |
| Angabe einholen | `human input` mit einem Textfeld bzw. Feldern der Vorlage |
| Wiedervorlage an mich | `wait until`, dann `notify` an `starter` (nahe an `task.create`) |
| Zur Kenntnis mit Bestätigung | `human approve` ohne Ablehnen, an eine Rolle (umgesetzt als eigene Art `confirm`, 3.6) |

### 3.3 Festlegungen für den Einstieg

- **Eine Person oder Rolle entscheidet** (Entscheid 13.12.2026). Umläufe folgen mit 3.4.
- **Kein Statusfeld vorausgesetzt.** Ein generisches Muster kennt die Tabelle nicht; das Ergebnis lebt in der Instanz
  und in der Mitteilung. Ein Feld zu setzen ist eine Option der Kopie je Tabelle.
- **Mehrere markierte Datensätze:** eine Instanz je Datensatz, mit Obergrenze.
- **Recht:** „Workflows starten“ je Gruppe (Abschnitt 6) zusätzlich zum Leserecht auf den Datensatz, nicht ein Recht
  je Muster und Tabelle.
- **Tabellenübergreifende Muster** („für jede Tabelle der App“) wären ein neuer Auslöser und berühren Prüfer und
  deklarierte Wirkung; erst bei Bedarf (Frage 1).

### 3.5 Stand nach W1

*Stand 16.12.2026 (B-272/W1, EdElling/SAFT-XT-planung#288, ARCHITECTURE Nr. 104).* Umgesetzt sind die Punkte 1 bis 3
aus 3.2 und die Obergrenze aus 3.3, Punkt 4 (mitgelieferte Muster) folgt mit W2:

- **Start von Hand:** `trigger.manual: true` am Prozess für einen Datensatz; „Workflow starten“ im Dialog „Workflows“
  des Datensatzes (bis 01.01.2027 auch in der Zeile, Nachtrag zu Nr. 104) und als Sammelaktion, mit Zusammenfassung und den Parametern aus `ParamInputs`. Ohne `events`
  startet der Prozess nur von Hand oder über eine Regel. Je Datensatz eine Instanz; wo der Prozess schon läuft oder
  der Datensatz für die startende Person nicht sichtbar ist, wird übersprungen und gezählt. Höchstens 50 Datensätze
  je Klick (`config/processes.php`).
- **Recht:** wie bisher `processes.run.<key>`, dazu das Leserecht auf die Tabelle; das Recht „Workflows starten“ je
  Gruppe aus 3.3 kommt mit W4 an derselben Stelle (`ProcessPermissions::canStartForRecord()`) dazu.
- **Parameterart „Person“:** nur aktive Mitglieder der App, die den Datensatz lesen dürfen (auch ihre Zeilenrechte),
  geprüft bei jedem Start; keine Vorgabe. Im Blockeditor ist ein solcher Parameter Empfänger einer Aufgabe,
  Mitteilung oder E-Mail.
- **Auswahlliste (B-236, #210):** `options` mit festen Werten oder `options_of` mit einem Auswahlfeld, für Parameter
  der Art „Text“. Mehrfachauswahl bleibt offen, bis die Formelsprache Listen kennt.
- **Abschnitt „Workflows“:** Dialog am Datensatz mit laufenden (Zustand, seit wann, Zuständige, Link zur Aufgabe) und
  den letzten zehn abgeschlossenen Instanzen (Ergebnis). Sichtbar für alle, die den Datensatz lesen; Zurückziehen
  ist Abbrechen mit den bestehenden Rechten (startende Person, Überwachung, Verwaltung).

### 3.6 Stand nach W2

*Stand 16.12.2026 (B-272/W2, EdElling/SAFT-XT-planung#293, ARCHITECTURE Nr. 106).* Umgesetzt ist Punkt 4 aus 3.2:

- **Vier Muster im Code** (`App\Processes\Patterns`, `config/processes.php`), Texte in vier Sprachen. Eine Kopie
  ist ein gewöhnlicher Prozess für einen Datensatz mit `trigger.manual: true`; der Prüfer nimmt jede Kopie ohne
  Warnung an.
- **„Muster einschalten“** in *Automatisierung › Prozesse* und im Table-Designer: Muster, Zuständig (Person beim
  Start oder Rolle), Frist als Vorgabe, Schlüssel, Name und Beschreibung je Sprache, Rollen mit Startrecht, „Gleich
  freigeben und aktivieren“ (Vorgabe ein, sonst bzw. bei fehlenden Rechten ein inaktiver Entwurf).
- **„Zur Kenntnis“** ist eine eigene Aufgabenart `confirm` (nur bestätigen, mit Bemerkung), die nicht als Freigabe
  zählt.
- **Herkunft** in `pattern` und `pattern_version`; eine neuere Fassung des Musters ist ein Hinweis an der Kopie, kein
  stilles Update (Übernehmen: B-295, #296).
- **Recht:** Abweichend von 3.3 bleibt das Startrecht je Kopie (`processes.run.<key>`), vergeben im Dialog an Rollen;
  das Recht je Gruppe folgt mit W4 an derselben Stelle.
- **Musikschule 1.14** bringt zwei Kopien mit (Freigabe für Rechnungen an die Rolle „Musikschule“, Wiedervorlage für
  Schüler).

### 3.4 Später: mehrere Zuständige, Vertretung

B-277 (#262). „Alle müssen zustimmen“ und „nacheinander A, dann B“ als Modus am Block `human` (`to` bleibt ein Objekt
und wird erweitert), mit einer Liste von Personen als Parameter; `human` in `foreach` bleibt verboten (PROCESSES
Frage 26). Dazu Vertretung und Weiterleiten einer Aufgabe mit Protokoll und eine Aufgabe über eine Menge von
Datensätzen.

## 4. Einmalig, für mich, für alle

B-275 (#260).

| Stufe | Was es ist | Stand |
|---|---|---|
| Einmalig | flüchtige Definition, eingefroren in der Instanz (PROCESSES §8.7, Nr. 65) | über den Assistenten (Nr. 65, 95) und seit W5/E1 aus dem Editor ohne KI (Nr. 117), Arten `run` und `process` |
| Für mich | persönliche Definition, läuft als Eigentümerin (Nr. 51) | vorhanden für Läufe und die persönliche Regel |
| Für alle | Freigabe mit deklarierter Wirkung, aus Persönlichem über einen Antrag | vorhanden |

Zwei Arten von „ad hoc“ sind zu trennen:

- **Einmaliger Anlass:** ein ständiges Muster, einmal gestartet (Abschnitt 3). Das deckt die meisten Wünsche und
  braucht weder KI noch eine neue Prüfung.
- **Einmaliger Ablauf:** eine neue Definition, die nicht gespeichert wird. Dazu fehlen
  - **„Einmal ausführen, nicht speichern“** aus dem Editor, ohne KI. Die Engine nimmt schon eine Definition statt
    einer ID; es gelten der Prüfer im Vorschlagsmodus und die Pflichtgrenzen (PROCESSES §11).
  - **Einmalige Prozesse mit Wartepunkten** (P6a.2). Dort ist Frage 34 zu entscheiden: wer nach einem Wartepunkt
    handelt und was bei Rechteverlust gilt.
    *Umgesetzt 14.12.2026 (P6a.2a, Nr. 95):* Die Person handelt nach jedem Wartepunkt mit ihren Rechten zur Zeit des
    Stücks; bei Rechteverlust, deaktiviertem Konto oder abgelaufener „Laufzeit bis“ (höchstens 30 Tage) hält SAFT
    fest und meldet es. Flüchtig heisst dabei die Instanz mit eigener Definition (`isAdHoc()`), nicht die Herkunft.
    „Einmal ausführen“ aus dem Editor ohne KI bleibt bei B-275 (#260).
    *Ergänzt 14.12.2026 (P6a.2b, Nr. 96):* Einmalige Abläufe des Assistenten versenden E-Mails und Belege, erzeugen
    Dateien und starten lesende Arbeiten. Die Pflichtgrenze „Mitteilungen nach aussen“ hat die Vorgabe 0 und wird bei
    der Freigabe gesetzt; fehlt nach einem Wartepunkt das Recht eines Schritts, hält SAFT fest wie bei Rechteverlust.
    Für „Einmal ausführen“ ohne KI (B-275) sollen dieselben Grenzen gelten.
    *Umgesetzt 31.12.2026 (W5/E1, Nr. 117):* „Einmal ausführen“ steht in den Editoren von Läufen und Prozessen, braucht
    *Eigene Automatisierungen* und geht denselben Weg wie ein Vorschlag, mit denselben Grenzen und Parametern jeder Art.
    Der Reiter heisst „Einmalig“, mit der Herkunft als Spalte und Filter.
  - **Aufbewahrung:** Flüchtige Instanzen sammeln sich in „Läufe des Assistenten“ (seit P6a.2a „Vom Assistenten“). Es braucht eine Frist, die zur
    Rücknahme passt (`activity_prune`). *Umgesetzt 31.12.2026 (W5/E2, Nr. 118):* nie freigegebene 30 Tage, ausgeführte
    365 Tage, eigene Aufgabenart `process_prune`, ausgeliefert eingeschaltet, eine Folge nur als Ganzes; unabhängig von
    `activity_prune`.

Die **Geltung** (einmalig, für mich, für alle) wird ein sichtbares Merkmal in Listen und auf der Instanzseite. Sie ist
unabhängig von der Herkunft: `assistant` heisst nicht „flüchtig“. *Umgesetzt 31.12.2026 (W5/E2, Nr. 118):* Spalte und
Filter „Geltung“ in der Überwachung und den Listen von Läufen, Prozessen und Regeln, dazu Geltung und Herkunft auf jeder
Instanzseite. Persönliche Prozesse sind ein eigenes Issue.

## 5. Seite „Automatisierung“ je App

B-273 (#258).

Läufe und Prozesse stehen gemeinsam auf einer Seite, weil der Unterschied für Anwender technisch ist. Regeln sind
keine Kacheln (man startet sie nicht); ihre Knöpfe gehören zum Datensatz.

Kacheln, Gruppen und die Sicht „Starten“ entstehen als eigene Bausteine mit eigener Rechteprüfung, nicht als Teile
dieser Seite, damit eine spätere Startseite je Rolle oder das Dashboard sie einbinden kann
([CONFIG_PERSPECTIVE.md](CONFIG_PERSPECTIVE.md) Abschnitt 3 und Leitplanke 2, B-279).

```
Automatisierung · Musikschule                  [Starten | Überwachen]

Braucht mich
  2 Aufgaben offen · 1 Vorschau wartet (Mahnlauf, verfällt 14.12.)

Fakturierung
 ┌ Rechnungslauf ────────┐ ┌ Mahnlauf ─────────────┐ ┌ Zahlung überwachen ───┐
 │ Lauf · zuletzt 01.12. │ │ Lauf · monatlich,     │ │ Prozess je Rechnung   │
 │ 84 verarbeitet, 0 Feh.│ │ nächster 01.01.       │ │ 12 laufen, 3 warten   │
 │ [Starten]             │ │ [Vorschau öffnen]     │ │ [Instanzen]           │
 └───────────────────────┘ └───────────────────────┘ └───────────────────────┘

Meine Automatisierungen
 ┌ Erinnerung Vorspiel ──┐
 │ persönlich · wöchentl.│
 └───────────────────────┘
```

- **Gruppe:** kleine Tabelle je App (Name je Sprache, Reihenfolge), eine Definition gehört zu höchstens einer Gruppe;
  Teil von `saft-app/1`. Ohne Gruppe steht eine Definition unter „Weitere“.
- **Kachel:** Name, Beschreibung, Art, letzter Lauf mit Ergebnis, nächster Termin, offene Instanzen. Der Knopf hängt
  vom Zustand ab: Starten (Parameterdialog), Vorschau öffnen, Instanzen. Prozesse für einen Datensatz haben keinen
  Startknopf, sondern die Zahl der laufenden und wartenden Instanzen.
- **Zwei Sichten:** „Starten“ zeigt, was die Person starten darf. „Überwachen“ ist für die Verwaltung: Fehler,
  Angehaltenes, offene Anträge, ungültige Freigaben (Nr. 83), zuletzt fehlgeschlagene Regeln.
- **Einordnung:** Startseite des Menüs „Automatisierung“; die Listen je Art bleiben. Dazu ein Widget fürs allgemeine
  Dashboard.
- **Ablaufbild**: Der Blockbaum als senkrechtes Diagramm, auf der Instanzseite mit markierter Position. Der
  Baum ohne Sprünge (PROCESSES Frage 10) macht das ohne BPMN möglich.

*Stand 16.12.2026 (W3, #298, ARCHITECTURE Nr. 107):* Umgesetzt als *Automatisierung › Übersicht* mit den Reitern
„Starten“ und „Handlungsbedarf“ (bei der GUI-Abnahme umbenannt: „Überwachen“ war neben der Liste „Überwachung“ zu
ähnlich; der Reiter ist der Einstieg, die Liste das Werkzeug). Gruppen sind eine eigene Tabelle je App, gepflegt über
den Knopf „Gruppen“ der Seite; das Feld „Gruppe“ steht in den Formularen „Lauf“ und „Prozess“. Abweichend von der
Skizze sieht, wer verwaltet, in „Starten“ auch Inaktives und nicht Freigegebenes als abgeblendete Kachel mit
„Bearbeiten“, damit eine frisch belegte Gruppe nicht leer erscheint; das Dashboard-Widget „Automatisierung“ zeigt nur
Startbares. „Handlungsbedarf“ schaut 7 Tage zurück (fest) und verlinkt in die gefilterte Liste „Überwachung“. Die
Seite folgt der aktuellen App; ein Kachel-Baustein (`AutomationTiles`) bedient Seite, Dashboard und eine spätere
Startseite. Das Ablaufbild ist B-287 (#286).

*Stand 01.01.2027 (B-287, #286, ARCHITECTURE Nr. 120):* Ablaufbild umgesetzt als eigener Abschnitt in Ansicht und
Bearbeiten von Läufen und Prozessen, auf der Instanzseite mit dem Stand je Schritt. Die Sätze sind die der
Zusammenfassung. Nicht im Startdialog, in Vorschlägen und bei Regeln.

## 6. Rechte bei vielen Definitionen

B-273 (#258). Heute beantworten drei Mechanismen drei verschiedene Fragen; das bleibt so:

| Frage | Gesteuert über | Wie |
|---|---|---|
| Wer darf starten, verwalten, Eigenes anlegen? | Rollen der App (Nr. 60) | `processes.manage`, `processes.own`, je Definition `processes.run.<key>`, je Regel-Knopf ein Recht; „überwachen“ mit P3.4 |
| Wer ist im Ablauf zuständig? | Daten der Definition | `human … to` (Rolle, Person, Feld) und Leserecht auf den Datensatz; Eigentümerin bei Persönlichem |
| Was darf der Ablauf tun? | Freigabe | deklarierte Wirkung, unabhängig von der startenden Person (Nr. 49) |

Ein Zugriffsmodell je Definition (Listen von Personen an der Definition) wäre ein zweites Rechtesystem und ist nicht
vorgesehen. Für die Übersicht kommen dazu:

1. **Startrecht je Gruppe** („Fakturierung: starten“). Die Definition erbt es; das Recht je Definition bleibt als
   Ausnahme. Dieselben Gruppen wie in Abschnitt 5.
2. **Von beiden Seiten pflegen.** Im Formular der Definition ein Feld „Starten dürfen: Rollen“, das dieselben Rechte
   schreibt wie das Rollenformular.
3. **Matrix „Wer darf was“:** Definitionen mal Rollen (Starten, Zuständigkeit in Aufgaben), daneben die deklarierte
   Wirkung. Geprüft wird weiter über „Ansicht als Rolle“.
4. **`has_role()` ist eine Entscheidung im Ablauf, kein Zugriffsschutz.** Als verstecktes Recht taucht es in keiner
   Übersicht auf; der Prüfer weist darauf hin.

*Stand 16.12.2026 (W3, #298, ARCHITECTURE Nr. 107):* Die Gruppen aus Abschnitt 5 stehen; Punkt 1 bis 3 sind W4. Die
Kacheln fragen weiter nur `ProcessPermissions::canStart` bzw. `owns`, damit das Gruppenrecht dort an einer Stelle
dazukommt. Gruppen zu pflegen verlangt *Prozesse: verwalten* in der App, kein neues Recht.

*Stand 16.12.2026 (W4, #299, ARCHITECTURE Nr. 108):* Punkt 1 bis 3 umgesetzt. Das Startrecht je Gruppe heisst
„Gruppe starten: <Name>“, Schlüssel ist die UUID der Gruppe (`processes.group.<uuid>`); es entsteht und entfällt mit der
Gruppe. Es ist **additiv**: Recht je Definition, Recht der Gruppe oder *Prozesse: verwalten* genügt; eine Definition
kann das geerbte Recht nicht entziehen (wer eine Ausnahme braucht, nimmt die Definition aus der Gruppe). Entschieden
wird in `ProcessPermissions::startSource()`. Das Feld „Starten dürfen: Rollen“ steht in den Formularen „Lauf“,
„Prozess“ und „Gruppe“ und schreibt über `GrantablePermissions` mit *Rollen: bearbeiten* dieselben Rechte wie das
Rollenformular. Die Matrix „Wer darf was“ ist eine eigene Seite hinter einem Knopf auf *Automatisierung › Übersicht*,
nur zum Lesen, für Verwaltung, Überwachung und *Rollen: anzeigen*; sie zeigt Starten (direkt, über die Gruppe, über
die Verwaltung), Zuständigkeit in Aufgaben (`human … to.role`) und die deklarierte Wirkung. Regeln mit Knopf stehen
dort im eigenen Abschnitt „Knöpfe an Datensätzen“. Punkt 4 (`has_role()`) bleibt wie beschrieben: Es taucht in der
Matrix nicht auf.

## 7. Wirkungen an beliebigen Orten, frei definierte Auslöser

Entscheid 13.12.2026: Auslöser ist für den Einstieg eine Tabelle bzw. ein einzelner Datensatz. Perspektivisch sollen
Wirkungen an beliebigen Orten eintreten und Auslöser frei definiert werden, aus Kriterien über mehrere Tabellen bzw.
aus „Ereignissen“ im Sinn von Zustandswechseln; ein Zustand muss dabei kein ausgewiesenes Statusfeld sein.

### 7.1 Wirkungen

Ein Prozess ist nur im Auslöser an seine Tabelle gebunden. Jeder `command` kann mit `table` in eine andere Tabelle der
App schreiben, solange die deklarierte Wirkung sie nennt; Mengen (`select`, `foreach`, `call`) kommen mit P3.4. Drei
Grenzen bleiben:

- **Andere Apps** (B-276, #261): Geschrieben wird nur in der eigenen App (Nr. 60). Statt eines Schreibrechts über die
  Grenze gibt die App, der die Daten gehören, einen **Prozess als Schnittstelle** frei, den andere per `call` starten.
  Rechte, Prüfregeln und Wirkung bleiben bei ihr.
- **Ausserhalb von SAFT:** `mail` (P4), `webhook` (P7).
- **Datensätze ohne Verknüpfung:** Nachschlagen in einer Tabelle ohne Beziehung (PROCESSES Frage 42).

### 7.2 Benannte Ereignisse

B-274 (#259).

Heute ist ein Auslöser ein Schreibvorgang. Gemeint ist ein anderer Begriff: Ein **Ereignis** ist der Moment, in dem
eine Bedingung wahr wird, gleich welcher Schreibvorgang das bewirkt hat.

- **Definition:** eigenes, benanntes Objekt der App mit Bezugstabelle („für welchen Datensatz tritt es ein“) und einer
  Bedingung als Formel, auch mit Pfaden und Aggregaten.
- **Auslösung:** beim Übergang von falsch nach wahr, genau einmal je Datensatz und Übergang.
- **Verwendung:** Regeln, Prozesse und `wait` abonnieren das Ereignis (`trigger.on: event`), statt eine eigene
  Bedingung zu tragen.
- **Sichtbarkeit:** mit Namen auf der Seite „Automatisierung“ und am Datensatz („Auftrag wurde lieferbereit“).

Unter denselben Begriff fallen als Quellen: Datensatz gespeichert (heute), Bedingung wird wahr, Zeitpunkt erreicht,
Ereignisse der Engine (Aufgabe abgelehnt, Instanz fehlgeschlagen), von Hand, später Eingänge von aussen.

**Was heute schon geht** (Umweg für Verwalter): Ein berechnetes Ja/Nein-Feld mit Aggregat über die Kinder ist als
Spalte gespeichert und wird neu berechnet, wenn sich ein Kind ändert. `changed(feld) and feld = 1` ist der Übergang,
`wait when` wird davon geweckt.

**Harte Punkte**, vor einer Umsetzung zu klären:

| Punkt | Richtung |
|---|---|
| Wer rechnet wann? | auf die Abhängigkeiten der berechneten Felder abstützen (verborgener, gespeicherter Wahrheitswert je Datensatz als Gedächtnis des Übergangs), kein zweiter Abhängigkeitsgraph |
| Zeit ist kein Schreibvorgang (`today()` ist in berechneten Feldern gesperrt, B-184) | periodische Prüfung über „Prozesse fortsetzen“, eigene Klasse im Prüfer |
| Kosten im Schreibweg | ohne Abonnement keine Abfrage (wie P3.2) |
| Ketten und Kreise | Tiefengrenze der Regeln, Erkennung im Prüfer |
| Lesen über mehrere Tabellen mit `scope: system` | Freigabe mit deklarierten Tabellen, Eintrag in `read-sites.json` |
| Wiederherstellen, Import | Zustände neu berechnen, ohne nachzufeuern; Schalter beim Import wie bei Regeln |
| Angebundene Tabellen | bleiben aussen vor (PROCESSES Frage 18) |

**Statusmodell** (PROCESSES Frage 3): Benannte Ereignisse ersetzen es weitgehend. Erlaubte Übergänge sind dann eine
Regel vorher auf demselben Kriterium; eine Darstellung als Zustände eines Datensatzes kann eine Ansicht darüber werden.

## 8. Etappen und Aufwand

Grobe Schätzung. Keine Etappe gehört zu v0.18.0. **Entschieden 13.12.2026:** B-272 (W1, W2) und B-273 (W3, W4)
sind dem Milestone v0.19.0 zugeteilt; die übrigen Themen sind nicht eingeplant. Issues je Thema; Etappen-Issues entstehen erst,
wenn die Umsetzung unmittelbar bevorsteht.

| Etappe | Inhalt | Issue | Aufwand | Braucht |
|---|---|---|---|---|
| W1 | Start am Datensatz mit Dialog, Parameterart „Person“, Abschnitt „Workflows“ am Datensatz (**erledigt 16.12.2026**, #288, Nr. 104) | B-272 (#257) | M | P3 |
| W2 | Mitgelieferte Muster, Einschalten je Tabelle (**erledigt 16.12.2026**, #293, Nr. 106) | B-272 (#257) | M | W1, P5 (Vorlagen in `saft-app/1`) |
| W3 | Gruppen, Seite „Automatisierung“ mit Kacheln und zwei Sichten (**erledigt 16.12.2026**, #298, Nr. 107) | B-273 (#258) | M–L | P3.4 (überwachen), P5 |
| W4 | Startrecht je Gruppe, Pflege von beiden Seiten, Matrix (**erledigt 16.12.2026**, #299, Nr. 108) | B-273 (#258) | M | W3 |
| W5 | Einmal ausführen ohne KI, Geltung als Merkmal überall, Aufbewahrung (**erledigt 31.12.2026**, E1 Nr. 117, E2 Nr. 118) | B-275 (#260) | M | P6a.2 |
| W6 | Benannte Ereignisse (zuerst Konzept im Detail) | B-274 (#259) | XL | P3, P5 |
| W7 | Prozess einer anderen App als Schnittstelle | B-276 (#261) | L | P3.4 (`call`) |
| W8 | Mehrere Zuständige, Vertretung, Weiterleiten | B-277 (#262) | M–L | W1 |
| – | Ablaufbild (**erledigt 01.01.2027**, Nr. 120) | B-287 (#286) | M | P5 |

**Entschieden 13.12.2026:** Der Schritt 6 „Aktionen“ von „App gestalten“ (APPS.md §7.1.3) wird aus P6b.2 herausgelöst
und als **P6b.3** in v0.19.0 nach W3 gebaut (PROCESSES.md §15). Er schlägt aus Fachkonzept und Stand der App zuerst
Muster je Tabelle vor, dazu Regeln, Läufe und Prozesse, ordnet Gruppen zu und schlägt Startrechte je Rolle vor. Er
folgt dem Muster `DesignStep` mit Änderungsplan, braucht die Definitionen in `saft-app/1` (P5) und legt inaktiv und
ohne Freigabe an; freigeben bleibt Sache eines Menschen (Nr. 49). „Aus Worten“ im Bereich Automatisierung und das
Prüfen von Anträgen bleiben als P6b.2 in v0.18.0.

**Stand 17.12.2026:** P6b.3 ist geteilt. P6b.3a (#305, ARCHITECTURE Nr. 111) ist umgesetzt: Der Schritt heisst
„Automatisierung“, schlägt Kopien der Muster je Tabelle vor (Abschnitt 3.6) und ordnet Läufe und Prozesse Gruppen zu
(Abschnitt 6), alles inaktiv und ohne Freigabe. Regeln, Läufe und Prozesse aus Worten und Startrechte je Rolle folgen
mit P6b.3b (#306).

**Stand 17.12.2026 (P6b.3b, #306, ARCHITECTURE Nr. 112):** Der Schritt baut auch Regeln, Läufe und Prozesse aus Worten
(mit den Entwurfswerkzeugen der Formular-Assistenten) und schlägt Startrechte je Rolle vor, je Definition oder je
Gruppe (Abschnitt 6), nur hinzufügend. P6b.3 ist abgeschlossen.

Empfohlene Reihenfolge: W1 → W2 → W3 → W4, danach W6; W5, W7 und W8 nach Bedarf. W1 nützt schon für sich, weil der
Start am Datensatz auch für selbst gebaute Prozesse gilt. W3 vor W4, weil die Gruppe beides trägt.

## 9. Leitplanken bis zur Umsetzung

Für die übrigen Etappen von v0.18.0 (P3.4, P4, P6a.2, P5, P6b.2), für P6b.3 und alles, was Läufe, Prozesse, Regeln und ihre
Rechte berührt. Vor dem Detailplan einer solchen Etappe diesen Abschnitt lesen und im Plan nennen, was betroffen ist.
Keine Leitplanke verlangt Mehrarbeit in v0.18.0; sie sagen, was offen bleiben soll.

1. **Der Auslöser bleibt eine eigene, erweiterbare Angabe.** `trigger.on` kennt heute `record`, `manual`, `schedule`
   (dazu `call`, `assistant`). Neue Stellen (Blockeditor in P5, Zusammenfassung in Sätzen, Entwurfswerkzeuge in P6a.2
   und P6b.2, `saft-app/1`) behandeln den Auslöser als eigenen Baustein mit Arten, nicht als feste Fallunterscheidung
   an vielen Orten. Später kommen `event` und der Start von Hand am Datensatz dazu. *Stand 15.12.2026 (P5.3a, #279,
   ARCHITECTURE Nr. 99):* Im Blockeditor ist der Auslöser der Baustein `TriggerForm` mit `TriggerFields`; eine neue
   Art ist ein weiterer Fall an diesen zwei Orten. *Stand 15.12.2026 (P6b.2a, #282, ARCHITECTURE Nr. 100):* Das
   Entwurfswerkzeug `draft_trigger` des Assistenten für Prozesse liest und schreibt den Auslöser über `TriggerForm`;
   eine neue Art braucht dort nur ihre Beschreibung im Werkzeug. *Stand 16.12.2026 (W1, #288, Nr. 104):* Der Start
   von Hand am Datensatz ist keine neue Art, sondern die Angabe `manual` an der Art `record`, an denselben Stellen
   (`TriggerForm`, `TriggerFields`, Zusammenfassung, `draft_trigger`).
2. **Kein Start von Hand über Hilfsobjekte verfestigen.** Der Regel-Knopf mit `process.start` bleibt, wird aber nicht
   zum einzigen vorgesehenen Weg ausgebaut (kein Dialog am Regel-Knopf als Ersatz für W1). *Stand 16.12.2026 (W1,
   Nr. 104):* Eingehalten; der Dialog hängt am Prozess, der Regel-Knopf bleibt unverändert.
3. **Parameterarten bleiben eine offene Liste an einer Stelle** (`ProcessFormat::PARAM_TYPES`, `ParamInputs`; MASKS
   Leitplanke 4). Startdialog, Aufgabe und Zeitplan lesen dieselbe Beschreibung; keine zweite Stelle, die Parameter
   rendert oder prüft. *Stand 16.12.2026 (W1, Nr. 104):* „Person“ und die Auswahlliste sind Einträge dieser Liste;
   `ParamInputs` rendert sie, `ProcessService::params()` prüft sie bei jedem Start, `ParamOptions` liefert die
   Auswahl an einer Stelle. *Stand 16.12.2026 (W2, Nr. 106):* Muster erzeugen nur Parameter dieser Liste (Person,
   Datum, Text); keine eigene Art für Muster.
4. **Instanz und Datensatz.** `record_table_id` und `record_key` sind die Verbindung, über die „Workflows am
   Datensatz“ später liest. Was in P3.4 Instanzen für einen Datensatz erzeugt (`call`, Unterprozess je Treffer),
   trägt den Datensatz mit. *Stand 16.12.2026 (W1, Nr. 104):* Der Abschnitt „Workflows“ liest genau darüber
   (Index auf beiden Spalten, Migration 167).
5. **Kein Statusfeld voraussetzen, kein Statusmodell vorwegnehmen.** Beispiele, Vorlagen und Assistenten dürfen ein
   Auswahlfeld „Status“ benutzen; die Engine bekommt keine Sonderbehandlung dafür, und es entsteht keine
   Feldeigenschaft „Übergänge“ (PROCESSES Frage 3 wird mit 7.2 entschieden). *Stand 16.12.2026 (W2, Nr. 106):* Die
   Muster setzen kein Feld; ihr Ergebnis steht in der Instanz, im Abschnitt „Workflows“ und in der Mitteilung.
6. **Bedingungen bleiben Formeln mit bekannten Abhängigkeiten.** Keine zweite Bedingungssprache, kein Auslöser, dessen
   Bedingung SAFT nicht analysieren kann. Der Abonnement-Mechanismus (`process_waits`, „ohne Abonnement keine
   Abfrage“) bleibt die eine Stelle im Schreibweg, die auf Datensätze wartet.
7. **Rechte an einer Stelle prüfen.** Wer starten, sehen, steuern und überwachen darf, entscheidet
   `ProcessPermissions` (neu in P3.4: überwachen), nicht die einzelne Seite oder das einzelne Werkzeug. So kommt das
   Gruppenrecht später an einer Stelle dazu. Keine neuen Rechte je Definition über `processes.run.<key>` und das
   Recht je Regel-Knopf hinaus. *Stand 15.12.2026 (P6b.2b, #284, ARCHITECTURE Nr. 101):* Wer einen Antrag im
   Gespräch prüfen darf, entscheidet `ProcessRequests::canDecide` (über `ProcessPermissions::canManage`), dazu das
   vorhandene Recht des Assistenten; die Seite und das Profil fragen dieselbe Stelle, kein neues Recht. *Stand
   16.12.2026 (W1, Nr. 104):* Den Start am Datensatz entscheidet `ProcessPermissions::canStartForRecord()`, das
   Zurückziehen die bestehende Prüfung für das Abbrechen; kein neues Recht. *Stand 16.12.2026 (B-262, #243, Nr. 105):* Wer
   als fest gewählte Person bekommt, prüft eine Stelle (`FixedRecipients` über `PersonChoices`) bei Auswahl, Prüfung
   und Versand; kein neues Recht. *Stand 31.12.2026 (B-292, #292, Nr. 114):* Wer Abläufe in den Nutzungen einer Person
   beim Namen sieht, entscheidet `ProcessPermissions::seesPersonUsage()`; kein neues Recht. *Stand 31.12.2026 (B-307, #311, Nr. 115):* Wer
   erfährt, dass ein Ablauf keinen Empfänger mehr hat, entscheidet `ProcessPermissions::canManage()`; kein neues Recht.
   *Stand 31.12.2026 (B-308, #312, Nr. 116):* Ob ein persönlicher Lauf weiterarbeiten darf, prüft der Runner vor jedem
   Stück über `ProcessPermissions::canOwn()`; kein neues Recht.
   *Stand 16.12.2026 (W2, Nr. 106):* Einschalten prüft `ProcessPermissions::canManage`,
   die Rollen mit Startrecht `GrantablePermissions`; kein neues Recht. *Stand 16.12.2026 (W3, Nr. 107):* Kacheln,
   Menüeintrag und Sicht „Handlungsbedarf“ fragen `ProcessPermissions` (`canStart`, `owns`, `canManage`,
   `canMonitor`, `instanceScope`, neu `seesOverview()`); Gruppen pflegt *Prozesse: verwalten*; kein neues Recht.
   *Stand 16.12.2026 (W4, Nr. 108):* Das Gruppenrecht kommt in `ProcessPermissions::startSource()` dazu, an der einen
   Stelle hinter `canStart`/`canStartForRecord`; die Matrix fragt dieselbe Stelle. Neu ist genau ein Recht je Gruppe
   (`processes.group.<uuid>`), kein Recht je Definition darüber hinaus. *Stand 17.12.2026 (P6b.3b, Nr. 112):* „App
   gestalten“ gibt Startrechte nur über dieselben Stellen (`StartRoles::grantable()`, `GrantablePermissions`), nur
   hinzufügend und beim Anwenden noch einmal geprüft; kein neues Recht.
8. **Listen und Menüs nicht allein nach Art gliedern.** Neue Übersichten (P5, „App gestalten“ Schritt „Aktionen“)
   lassen Platz für eine Gruppe; in `saft-app/1` sind Definitionen ein eigener Teil mit stabilen Schlüsseln, der um
   ein Attribut „Gruppe“ und um die Objektarten „Gruppe“ und „Ereignis“ erweiterbar ist (MASKS Leitplanke 7). *Stand
   16.12.2026 (W2, Nr. 106):* Eine Kopie steht in der Liste der Prozesse wie jeder andere; „Muster“ ist eine Herkunft
   (`pattern`), keine Art und keine Gruppe. *Stand 16.12.2026 (W3, Nr. 107):* Die Gruppe ist eine eigene Objektart
   (`process_groups`, UUID) und in `saft-app/1` der Teil `automation_groups` mit dem Attribut `group` an der
   Automatisierung; Liste, Formular und Kacheln gliedern nach Gruppe, die Listen je Art bleiben. *Stand
   16.12.2026 (W4, Nr. 108):* Auch die Matrix gliedert nach Gruppe; das Gruppenrecht reist in `saft-app/1` in den
   Rechten der Rollen mit (`processes.group.<key>`, sortiert) und folgt bei einer Kopie den neuen Gruppenschlüsseln.
9. **Name und Beschreibung je Sprache an jeder Definition** bleiben Pflichtbestandteil der Bedienung, auch bei
   Definitionen aus Worten (P6a.2, P6b.2): Kacheln, Muster und die Matrix leben davon. *Stand 16.12.2026 (W2,
   Nr. 106):* Der Dialog belegt beides je Sprache vor; der Name ist Pflicht und je Tabelle eindeutig unter den
   Kopien. *Stand 16.12.2026 (W3, Nr. 107):* Kacheln zeigen Name und Beschreibung in der Sprache der Person; auch
   Gruppen tragen Name und Beschreibung je Sprache. *Stand 16.12.2026 (W4, Nr. 108):* Die Matrix zeigt den Namen
   in der Sprache der Person; das Recht der Gruppe trägt ihren Namen in der Bezeichnung, nicht im Schlüssel.
   *Stand 17.12.2026 (P6b.3b, Nr. 112):* Regeln, Läufe und Prozesse aus Worten in „App gestalten“ tragen Name und
   Beschreibung in der Sprache der Person; beim Anwenden werden beide in die übrigen Sprachen übersetzt.
10. **Geltung und Herkunft getrennt halten.** „Flüchtig“ ist eine Eigenschaft der Instanz (eingefrorene Definition),
    `assistant` eine Herkunft. Die Entscheidung zu Frage 34 (Akteur nach einem Wartepunkt in Ad-hoc-Instanzen, P6a.2)
    gilt für jede flüchtige Instanz, nicht nur für die des Assistenten. *Stand 31.12.2026 (W5/E1, Nr. 117):* umgesetzt als
    `isAdHoc()` (Geltung) und `fromAssistant()` (Herkunft); das geprüfte Recht folgt der Herkunft. *Stand 31.12.2026
    (W5/E2, Nr. 118):* `Validity` ist die eine Stelle für Anzeige und Filter; neue Listen nehmen `ValidityColumn`.
11. **Keine Schreibrechte über die App-Grenze.** Befehle aus P4 und `call` aus P3.4 schreiben nur in der eigenen App;
    `call` wird so gebaut, dass das Ziel später ein freigegebener Prozess einer anderen App sein kann (Verweis über
    einen Schlüssel, nicht über eine Annahme „gleiche App“ an vielen Stellen).
12. **`human … to` bleibt ein Objekt.** Zuweisung und Ergebnis (`@name.approved`, `@name.<feld>`) werden nicht so
    verengt, dass ein Modus „alle“ oder „nacheinander“ das Format bräche. *Stand 16.12.2026 (B-262, #243, Nr. 105):*
    `to` bekommt `users` (fest gewählte Personen) als weiteren Schlüssel; mehrere Personen sind bei einer Aufgabe ein
    Pool wie eine Rolle. Ein Modus „alle“ oder „nacheinander“ (B-277) bleibt ein eigener Schlüssel daneben. *Stand
    16.12.2026 (W2, Nr. 106):* Die Muster nutzen `user` (Parameter „Person“) oder `role`; die neue Art `confirm` hat
    das Ergebnis `@name.comment` und ändert an `to` nichts. *Stand 16.12.2026 (W4, Nr. 108):* Die Matrix liest die
   Zuständigkeit nur aus `to.role` (`ProcessFormat::taskRoles()`, über alle verschachtelten Blöcke); `to` bleibt
   unverändert ein Objekt, Personen und Felder erscheinen nicht als Spalte.

## 10. Offene Fragen

1. **Muster über alle Tabellen:** Kopie je Tabelle aus einer Vorlage (Vorschlag für den Einstieg) oder ein Auslöser
   „beliebige Tabelle der App“? Letzteres nur, solange das Muster liest und benachrichtigt? *Entschieden 16.12.2026
   (W2, Nr. 106):* Kopie je Tabelle; ein Auslöser über alle Tabellen bleibt offen, bis ein Fall ihn braucht.
2. **Woher kommen Muster:** mit SAFT ausgeliefert, im App-Paket, beides? Wie werden ausgelieferte Muster aktualisiert,
   wenn eine Kopie je Tabelle angepasst wurde? *Entschieden 16.12.2026 (W2, Nr. 106):* Mit SAFT ausgeliefert, im Code
   mit Fassung; App-Pakete tragen konkrete Kopien. Eine neuere Fassung ist ein Hinweis an der Kopie, nie ein stilles
   Update; Übernehmen ist B-295 (#296), Muster aus Paketen und Plugins B-296 (#297).
3. **Zurückziehen** durch die startende Person: Abbrechen der Instanz mit eigenem Recht, oder nur über die Verwaltung?
   *Entschieden 16.12.2026 (W1, Nr. 104):* Abbrechen ohne eigenes Recht; die startende Person darf es wie bisher, dazu
   Überwachung und Verwaltung.
4. **Gruppe:** eigene Tabelle (Vorschlag) oder die Menüstruktur der App? Gilt sie auch für Regeln (für die Matrix)?
   *Entschieden 16.12.2026 (W3, Nr. 107):* eigene Tabelle je App. Die Spalte an der Definition ist art-neutral; Regeln
   bekommen in W3 keine Gruppe, ob sie eine brauchen, entscheidet die Matrix in W4. *Entschieden 16.12.2026 (W4,
   Nr. 108):* Regeln bekommen keine Gruppe. Regeln mit Knopf stehen in der Matrix im eigenen Abschnitt „Knöpfe an
   Datensätzen“, Regeln ohne Knopf nicht.
5. **Gruppenrecht und Recht je Definition:** additiv, oder kann die Definition das geerbte Recht entziehen?
   *Stand 16.12.2026 (W3, Nr. 107):* wird in W4 entschieden; `canStart` bleibt die eine Stelle. *Entschieden
   16.12.2026 (W4, Nr. 108):* additiv; die Definition kann das geerbte Recht nicht entziehen.
6. **Ereignis und berechnetes Feld:** Ist das Ereignis ein verborgenes berechnetes Feld, oder ein sichtbares Feld mit
   der Eigenschaft „Ereignis“? Wie viele Ereignisse je Tabelle sind im Schreibweg vertretbar?
7. **Zeit in Ereignissen:** Taktung der periodischen Prüfung, Obergrenze der geprüften Datensätze je Lauf.
8. **Ereignisse der Engine** (Aufgabe abgelehnt, Instanz fehlgeschlagen): eigene Quelle oder Systemtabellen als
   Bezugstabelle eines Ereignisses?
9. **Schnittstellen-Prozess einer anderen App:** Akteur, Grenzen und Rücknahme über den Aufruf hinweg (PROCESSES
   Frage 28), Abhängigkeit zwischen App-Paketen.
10. **Aufbewahrung flüchtiger Instanzen:** Frist, und was bleibt im Protokoll, wenn die Instanz gelöscht ist?
    *Entschieden 31.12.2026 (W5/E2, Nr. 118):* 30 Tage für nie freigegebene, 365 Tage für ausgeführte. Das
    Änderungsprotokoll mit seiner Kennung bleibt; Schrittprotokoll, Aufgaben und Dateien der Instanz gehen mit.
