# Konzept: Masken per Konfiguration in SAFT XT

Stand: 17.12.2026 (Stand-Vermerk an Leitplanke 6 in Abschnitt 11: Schritt „Automatisierung“, P6b.3a/b, Nr. 111 und 112) · 16.12.2026 (Stand-Vermerke an den Leitplanken 6 und 7 in Abschnitt 11: mitgelieferte Muster, B-272/W2, Nr. 106) · 16.12.2026 (Stand-Vermerk an Leitplanke 4 in Abschnitt 11: Auswahl bestimmter Personen aus `ParamInputs`, B-262, Nr. 105) · 16.12.2026 (Stand-Vermerk an Leitplanke 4 in Abschnitt 11: Parameterarten „Person“ und Auswahlliste, B-272/W1, Nr. 104) · 15.12.2026 (Stand-Vermerke an den Leitplanken 2, 3 und 7 in Abschnitt 11: Formular einer Ansicht, B-265/E1 und E2, Nr. 103) · 11.12.2026 (ergänzt um Abschnitt 12: Umbauten am bestehenden System) · Status: **Perspektive, zurückgestellt** (Entscheid 11.12.2026: keine Konkretisierung oder Umsetzung vorerst, die nächsten Releases konsolidieren das Vorhandene; die Leitplanken in Abschnitt 11 gelten ab sofort für laufende Entwicklungen und die übrigen Konzepte), bewusst grob · Backlog: B-248 (EdElling/SAFT-XT-planung#225) ·
Bezug: B-107 (Apps, `saft-app/1`), B-051 (KI-Assistenz, Modus Gestalten), B-142 (Prozesse, Läufe, Befehle),
B-125 (Kompakte Formulare), B-022 (Gespeicherte Ansichten), [PORTAL.md](PORTAL.md) (Seiten als Daten)

## 1. Frage und Kurzfassung

SAFT XT verfolgt die Strategie, eine Fachanwendung so weit wie möglich zu **konfigurieren** statt zu programmieren,
und die Konfiguration von KI-Assistenten vorschlagen zu lassen. Datenmodell, Auswertungen, Menüs, Rollen,
Dokumentvorlagen und (im Aufbau) Abläufe sind heute Daten. **Die Oberfläche eines Datensatzes ist es nicht:** Sie
wird 1:1 aus der Tabelle abgeleitet. Alles, was davon abweicht, ist heute Plugin-Code.

**Ziel (ergänzt 11.12.2026):** Masken stärken die Rolle des Administrators. Ein Administrator ohne
Entwicklertätigkeit, aber mit Grundkenntnissen über Datenbanken, soll eine **Standard-App** ohne Plugin-Entwicklung
in SAFT erstellen können. Die Konfiguration der Masken ist Teil von „App gestalten“ (mit Änderungsweg, 6.4), und die
Masken reisen mit der App-Definition `saft-app/1` (Export, Import, Aktualisieren, 6.3).

**Standard-App** heisst hier: eine App, deren Oberflächen mit den Maskenarten A bis C (Abschnitt 4) und den
vorhandenen Listen, Auswertungen und Abläufen auskommen. Prüfstein: die Lager-Umbuchung ohne Plugin nachbauen. Nicht
dazu zählen Kalender, Tafeln und Erfassungsraster (bei der Musikschule Stundenplan und Präsenz); sie bleiben vorerst
Plugins.

**Zwei Ebenen:** Die **Maskenarten** sind vorgefertigt wie die Darstellungen der Auswertungen; Verhalten, Schreibweg
und Rechteprüfung programmiert SAFT je Art einmal. **Innerhalb einer Art** setzt der Administrator die Maske aus
einem festen Satz von Bausteinen zusammen (6.2). Die Datensatzmaske ist dabei am freiesten (ein Baum aus
Abschnitten, Reitern und Feldern); Aktionsmaske und Erfassungsraster sind eher parametrisierte Modelle.

Kurzfassung der Bewertung:

- Die Lücke ist echt und sie ist die grösste im Gesamtbild: Von den vier Beispiel-Plugins bestehen fünf Seiten
  (rund 1 200 Zeilen PHP) im Kern aus Masken, die sich nicht konfigurieren lassen.
- „Maske“ ist nicht ein Thema, sondern vier, mit sehr unterschiedlichem Aufwand: **Gliederung** eines Formulars,
  **zusammengesetzte Maske** (Kopf und Positionen), **Aktionsmaske** (Eingaben, dann ein Ablauf) und
  **Erfassungsraster** (viele Datensätze in einem Gitter).
- Empfohlen wird die **Maske als eigenes Objekt der App** mit einer deklarativen Definition (`saft-form/1`), die zur
  Laufzeit interpretiert wird: derselbe Weg wie bei Auswertungen und Prozessen. Kein erzeugter Code, kein
  Drag-and-drop-Designer, sondern strukturierter Editor mit Vorschau und KI-Assistent.
- Der Kern (Gliederung, mehrere Masken je Tabelle, Bedingungen, KI-Schritt „Masken“) ist ein eigener Milestone von
  grob **5 bis 7 Sitzungen**. Zusammengesetzte Masken und Aktionsmasken kommen danach (weitere 3 bis 5 Sitzungen) und
  hängen an den Prozess-Etappen aus v0.18.0.
- Wichtigste Strategiefrage: Die Maskendefinition sollte **unabhängig von Filament** beschrieben sein, damit das
  Portal ([PORTAL.md](PORTAL.md)) dieselben Definitionen verwendet und nicht ein zweites Formularmodell entsteht.

## 2. Heute: was konfigurierbar ist

| Bereich | Konfigurierbar | KI im Modus Gestalten |
|---|---|---|
| Datenmodell | Table-Designer, angebundene Tabellen, Feldtypen, Formeln, Nummernkreise, Feld- und Tabellenregeln | Schritt Datenmodell (mit Fachkonzept) |
| Listen | Spalten je Feld und je Menüeintrag (`DataView`), Filter, Suche, Sammeländerung, Import und Export | über Menüs |
| Master-Detail | Detailtabellen je Tabelle (`detail_field_ids`), Kaskade über mehrere Ebenen, lesend | – |
| Auswertungen | Definition, Darstellungen (Kennzahl, Diagramm, Zeitstrahl), Dashboard | Schritt Auswertungen |
| Menüs, Rollen, Zeilenrechte | vollständig als Daten | Schritte Menüs und Rollen |
| Dokumente | Vorlagen je Tabelle | Schritt Vorlagen |
| Abläufe | Befehlskatalog, Läufe; Regeln, Wartepunkte und Prozesse folgen in v0.18.0 | Lauf aus Worten; Schritt Aktionen (P6b.3) |
| Paket | App-Definition `saft-app/1`: exportieren, installieren, Änderungsplan | – |
| **Formular eines Datensatzes** | **nur: Feld im Formular ja/nein, Reihenfolge der Tabelle** | **–** |
| **Fachmasken** | **nur als Plugin-Seite (PHP, Filament)** | **–** |

Das Formular entsteht in `DynamicFormBuilder::components()` aus den Feldern der Tabelle: alle Felder mit
`show_in_form`, in `sort_order`, ohne Gliederung, in einem Dialog. Die Detailanzeige ist ein Slide-in mit
`FieldBlocks` (bis zu drei Blöcke, automatisch verteilt). Es gibt genau **ein** Formular je Tabelle; Anlegen und
Bearbeiten, alle Rollen und alle Menüeinträge sehen dasselbe.

## 3. Die Lücke

Was sich heute nicht konfigurieren lässt, an den vorhandenen Beispielen gemessen:

| Bedarf | Beispiel | Heute |
|---|---|---|
| Formular gliedern: Abschnitte, Reiter, Breiten, Hilfetexte, eigene Reihenfolge | Tabellen mit 20 und mehr Feldern (Artikel, Schüler) | nicht möglich |
| Verschiedene Masken zur selben Tabelle | Schnellerfassung und Vollmaske; Sicht des Sekretariats und der Lehrperson | nicht möglich |
| Felder abhängig vom Inhalt zeigen oder sperren | Feld „Kündigungsgrund“ nur bei Status „gekündigt“ | nicht möglich (Regeln prüfen nur) |
| Werte des Haupt-Datensatzes mit anzeigen | Kunde und Zahlungsziel in der Rechnungsposition | nur in Liste und Formel (B-166) |
| Kopf und Positionen in einer Maske bearbeiten | Bestellung mit Positionen, Rechnung | Kopf speichern, dann Positionen einzeln im Detail |
| Eingaben, dann ein Ablauf | „Umbuchung“ (Plugin, 189 Zeilen) | Plugin-Seite |
| Viele Datensätze in einem Gitter erfassen | „Präsenz“ (Plugin, 291 Zeilen) | Plugin-Seite |
| Kalender, Tafel, Übersicht | „Stundenplan“ (346), „Lagertafel“ (201), „Lagerspiegel“ (148) | Plugin-Seite |

Folge für die Strategie: Der Modus Gestalten kann eine App vom Fachkonzept bis zu den Rollen erzeugen, aber das
Ergebnis sieht aus wie eine Tabellenverwaltung. Sobald die App sich wie eine Fachanwendung anfühlen soll, braucht es
einen Entwickler. Das widerspricht der Entscheidung vom 04.12.2026, dass **Administratoren ohne Entwickler** die
Zielgruppe sind (APPS.md Abschnitt 10, Nr. 51).

Die letzte Zeile der Tabelle (Kalender, Tafel) ist **kein Maskenthema**, sondern eine Frage weiterer Darstellungen
von Auswertungen (wie der Zeitstrahl, Nr. 72). Sie gehört nicht in dieses Konzept.

## 4. Vier Arten von Masken

| Art | Inhalt | Schreibt | Schwierigkeit |
|---|---|---|---|
| **A Datensatzmaske** | ein Datensatz einer Tabelle, gegliedert; mehrere Masken je Tabelle; Bedingungen; Anzeige-Felder aus verknüpften Datensätzen | einen Datensatz, wie heute | gering bis mittel: nur Darstellung, der Schreibweg bleibt |
| **B Zusammengesetzte Maske** | Kopf und editierbare Detailzeilen (Positionen), ein Speichern | mehrere Datensätze in einer Transaktion (`RecordWriter::batch()`) | hoch: Validierung je Zeile, Versionen, Nummernkreise, Verlauf und Rücknahme als eine Änderung |
| **C Aktionsmaske** | Eingaben ohne eigene Tabelle, dann ein Lauf, Prozess oder Befehl; auch als Knopf an einem Datensatz | nichts selbst; der Ablauf schreibt | mittel: Parameter und Probelauf gibt es bei Läufen schon, es fehlt die Maske als Menüeintrag und der Knopf |
| **D Erfassungsraster** | Zeilen aus einer Auswahl (z. B. Schüler einer Lektion), Spalten aus Feldern einer Kind-Tabelle; fehlende Zeilen entstehen beim Speichern | viele Datensätze, anlegen und ändern | mittel bis hoch: Sonderfall von B mit erzeugten Zeilen |

Abdeckung der Beispiele: „Umbuchung“ wäre Art C (sobald der Buchungsablauf ein Befehl oder Lauf ist, B-214),
„Präsenz“ Art D, Bestellung und Rechnung Art B. Art A betrifft jede App.

## 5. Varianten

| Variante | Beschreibung | Bewertung |
|---|---|---|
| **V1 Gliederung am Feld** | Abschnitt, Reiter und Breite als Eigenschaften des Felds im Table-Designer | am billigsten; aber genau ein Formular je Tabelle, kein Platz für B, C, D, und die Tabelle wird mit Darstellung überladen. Sackgasse, sobald eine zweite Maske gebraucht wird |
| **V2 Maske als Objekt, deklarativ** (Empfehlung) | eigene Definition `saft-form/1` je Maske, zur Laufzeit interpretiert; Objekt der App mit stabilem Schlüssel | passt zum Muster von Auswertungen und Prozessen; reist im Paket; KI kann sie vorschlagen und ein Prüfer kann sie prüfen; alle vier Arten haben Platz. Mehr Aufwand als V1 beim ersten Schritt |
| **V3 Visueller Designer (Drag-and-drop)** | Maske mit der Maus zusammenstellen | hoher Aufwand in JavaScript, schwer zu testen, in Filament ein Fremdkörper. Nutzen gering, wenn eine KI die Definition schreibt und eine Vorschau sie zeigt. Nicht empfohlen; ein strukturierter Editor (Baum mit Eigenschaften) genügt |
| **V4 KI erzeugt Code** | der Assistent schreibt eine Filament-Seite als Plugin | maximale Freiheit, aber erzeugter Code im Produktivsystem: kein Änderungsplan, kein Prüfer, Rechte und Schreibweg nur so gut wie der Code, bei jedem Filament-Wechsel Nacharbeit. Für Administratoren ohne Entwickler nicht verantwortbar. Bleibt der Entwicklerweg (Coding-Agent gegen die Plugin-API) |
| **V5 Fremder Formularbaukasten** | Bibliothek mit eigenem Format und Renderer einbetten | zweiter Stack, umgeht Feldtypen, Regeln, Rechte und den `RecordWriter`; alles müsste angebunden werden. Nicht empfohlen |
| **V6 Portal zuerst** | Seitenarten aus PORTAL.md bauen und im Panel mitverwenden | vermeidet Doppelarbeit, verschiebt aber den Nutzen im Panel hinter ein grosses Vorhaben mit eigenen Sicherheitsfragen. Besser umgekehrt: Masken zuerst, renderer-neutral, das Portal verwendet sie |

V1 ist kein Vorläufer von V2: Was am Feld gespeichert wird, müsste später in Masken umgezogen werden. Der erste
Schritt von V2 liefert denselben sichtbaren Nutzen (gegliedertes Formular) und kostet grob eine Sitzung mehr.

## 6. Zielbild (V2)

### 6.1 Grundsätze

1. **Die Maske stellt dar, sie entscheidet nichts.** Rechte, Zeilenrechte, Pflicht, Eindeutigkeit, Feld- und
   Tabellenregeln gelten unverändert im Schreibweg. Ein in der Maske ausgeblendetes Feld ist nicht geschützt, und
   eine Bedingung der Maske ersetzt keine Regel. Sonst gälte für Import, Sammeländerung, Läufe und Assistent etwas
   anderes als für die Maske.
2. **Ohne Maske bleibt alles wie heute.** Jede Tabelle hat eine abgeleitete Standardmaske (das heutige Formular).
   Eine gespeicherte Maske ersetzt sie; ein neues Feld erscheint in der Standardmaske von selbst und in eigenen
   Masken in einem Abschnitt „Weitere Felder“, bis es eingeordnet ist (einstellbar).
3. **Ein Schreibweg.** Art A schreibt wie das heutige Formular, Art B und D über `RecordWriter::batch()`, Art C
   über den Befehls- und Prozessweg. Keine Maske schreibt selbst.
4. **Geschlossener Satz von Bausteinen**, von SAFT gerendert, wie die Kartenarten im Befehlskatalog. Was sich damit
   nicht abbilden lässt, ist ein Plugin-Baustein (API-Erweiterung) oder bleibt eine Plugin-Seite.
5. **Renderer-neutral.** Die Definition nennt Bausteine und Felder, keine Filament-Klassen. Im Panel rendert
   Filament, im Portal später Blade und Livewire. Was das Portal nicht zeigen darf, regelt dessen Freigabe, nicht
   die Maske.
6. **Verweise über stabile Schlüssel** (UUID der Felder und Tabellen), wie in `saft-app/1`. Umbenennen bricht nichts.
7. **Arten und Bausteine sind erweiterbar, aber nur durch SAFT (oder ein Plugin), nicht durch Konfiguration.** Eine
   Maskenart ist ein registrierter Typ mit festem Vertrag (Schema ihrer Definition, Prüfer, Renderer, Schreibweg,
   Rechte), wie `WorkType`, `TaskType` und die Befehle. Eine neue Art oder ein neuer Baustein kommt mit einem
   Release dazu, ohne bestehende Masken zu berühren. Jede Maske nennt ihre Art; ein Paket mit einer Art, die die
   Ziel-Installation nicht kennt, lehnt der Import mit Hinweis auf die nötige Version ab. Ob Plugins eigene Arten
   registrieren dürfen, entscheidet sich mit der Plugin-API (6.2, Plugin-Baustein).

### 6.2 Bausteine

| Baustein | Inhalt | Etappe |
|---|---|---|
| Abschnitt, Reiter, Spalten | Gliederung, Titel und Hilfetext je Sprache, einklappbar | M1 |
| Feld | Verweis auf ein Feld; Breite, abweichende Bezeichnung und Hilfe, nur lesend | M1 |
| Text | Hinweistext je Sprache (Markdown ohne HTML) | M1 |
| Bedingung | `sichtbar`, `gesperrt` als Formel in der vorhandenen Formelsprache über die Felder des Datensatzes | M2 |
| Anzeige-Feld | Wert aus dem Haupt-Datensatz über einen Pfad (wie B-166), nur lesend | M2 |
| Detailliste | Detailtabelle lesend, mit Sprung in deren Maske | M2 |
| Detailzeilen | Detailtabelle editierbar in der Maske (Art B) | M4 |
| Aktion | Knopf, der einen Lauf, Prozess oder Befehl mit Werten des Datensatzes startet (Art C) | M5 |
| Parameter | Eingabe ohne Feld einer Tabelle, für Art C | M5 |
| Raster | Art D | M6 |
| Plugin-Baustein | vom Plugin geliefert, neue API-Version | bei Bedarf |

### 6.3 Speicherung und Verwendung

- Systemtabelle `forms` (Hauptverbindung): `app_id`, `uuid`, Tabelle, Name, Bezeichnung je Sprache, Art, Definition
  (JSON), Standard ja/nein; mit `LogsActivity`. Massgeblich ist die Datenbank, wie bei allen Teilen der App.
- Ein **Prüfer** (wie bei Prozessen) lehnt beim Speichern ab, was nicht aufgeht: unbekannte Felder, Pflichtfelder
  ohne Vorgabe, die in einer Anlege-Maske fehlen, Formeln mit fremden Feldern, Pfade über die App-Grenze.
- **Wahl der Maske:** Standardmaske je Tabelle; ein Menüeintrag vom Typ Datentabelle kann eine andere wählen
  (`menus.view_config`, wo heute schon die Spalten stehen). Da Menüs nach Rechten gefiltert sind, ergibt das ohne
  neuen Mechanismus „Maske je Rolle“. Eine getrennte Maske für Anlegen und Bearbeiten ist möglich, aber nicht nötig.
- Die **Detailanzeige** (Slide-in) verwendet dieselbe Gliederung lesend und löst die automatische Verteilung ab.
- Teil von **`saft-app/1`**: Export, Installieren, Kopie, Änderungsplan, Sicherung; „Verwendet in“ am Feld. Ein
  gelöschtes Feld macht die Maske nicht ungültig, sondern fällt mit einem Hinweis heraus.
- **Editor:** Seite je Maske mit dem Baum der Bausteine links, den Eigenschaften des gewählten Bausteins und einer
  Vorschau mit leeren Feldern. Kein Ziehen mit der Maus im ersten Schritt, Reihenfolge über Knöpfe.

### 6.4 KI

Die vorhandene Laufzeit trägt das ohne neue Architektur:

- **Schritt „Masken“** in „App gestalten“ nach dem Muster der Schritte Menüs, Auswertungen, Rollen und Vorlagen
  (`DesignStep`, Vorschlag mit Durchsicht). Der Assistent schlägt je Tabelle eine gegliederte Maske vor und, wo das
  Fachkonzept verschiedene Rollen beschreibt, weitere Masken samt Menüeintrag.
- **Änderungsweg:** Anders als beim Datenmodell (Nr. 70: nur Hinzufügen) soll der Schritt Masken vorhandene Masken
  auch **ändern und entfernen** können, als Änderungsplan mit Durchsicht. An einer Maske hängen keine Daten; eine
  Änderung ist ohne Verlust rücknehmbar. Das braucht eine eigene Architekturentscheidung (Abschnitt 10, Frage 10).
- **Assistent im Editor** im Andockfenster (Nr. 67): „Fasse die Adressfelder in einem Abschnitt zusammen“, „Zeige
  den Kündigungsgrund nur bei Status gekündigt“.
- Die KI sieht nur **Struktur** (Tabellen, Felder, Beschreibungen, Fachkonzept), keine Datensätze. Datenstufen sind
  nicht berührt. Der Prüfer aus 6.3 ist zugleich das Werkzeug, mit dem der Assistent seinen Entwurf prüft.

Gerade hier lohnt die KI: Eine brauchbare Gliederung aus Feldnamen und Beschreibungen abzuleiten, ist eine Aufgabe,
die ein Modell gut löst und die von Hand lästig ist. Das stützt den strukturierten Editor statt eines Designers (V3).

## 7. Etappen und Aufwand

Einheit ist die **Sitzung** (ein abgeschlossener Block mit Tests, Handbüchern in vier Sprachen, Browser-Tests und
Testliste), gemessen an bisherigen Etappen. Die Zahlen sind eine grobe Schätzung aus dem Bestand, kein Plan; die
Etappen M4 bis M6 sind unsicherer als M1 bis M3.

| Etappe | Inhalt | Voraussetzung | Grösse | Sitzungen |
|---|---|---|---|---|
| **M0** | Entscheidungen aus Abschnitt 10, Format `saft-form/1` im Detail, Architekturentscheidung | – | klein | 1 |
| **M1 Gliederung** | Tabelle `forms`, Format, Prüfer, Renderer im `DynamicFormBuilder` und in der Detailanzeige, Editor mit Vorschau, Rechte, Teil von `saft-app/1` (Export, Installieren, Änderungsplan, Sicherung), „Verwendet in“ | – | gross | 2–3 |
| **M2 Mehrere Masken, Bedingungen** | mehrere Masken je Tabelle, Wahl am Menüeintrag, Bedingungen `sichtbar` und `gesperrt`, Anzeige-Felder, Detailliste | M1 | mittel bis gross | 2 |
| **M3 KI** | Schritt „Masken“ in „App gestalten“, Assistent im Editor | M1, besser M2 | mittel | 1–2 |
| **M4 Zusammengesetzte Maske** | editierbare Detailzeilen, ein Speichern, Fehler je Zeile, Verlauf und Rücknahme als eine Änderung | M2 | gross | 2–3 |
| **M5 Aktionen** | Aktionsmaske als Menüeintrag, Knopf am Datensatz und in der Maske | M2; B-142 P3/P4, für Plugin-Abläufe B-214 | mittel | 1–2 |
| **M6 Erfassungsraster** | Art D | M4 | mittel bis gross | 2 |

Summen: **Kern M0 bis M3 rund 6 bis 8 Sitzungen** (ein Milestone in der Grösse von v0.17.0); **mit M4 und M5 rund
9 bis 13**; mit M6 rund 11 bis 15. M3 lässt sich vor M2 ziehen, wenn der sichtbare Nutzen im Modus Gestalten
Vorrang hat. Nicht enthalten: weitere Darstellungen von Auswertungen (Kalender, Tafel) und das Portal.

Was den Aufwand treibt, ist weniger der Renderer als die Breite: Paketformat und Änderungsplan, vier Sprachen,
Handbücher, Browser-Tests je Baustein. Was ihn senkt: Feldtypen, Validierung, Formelsprache, Pfade zum
Haupt-Datensatz, Schritt-Muster des Assistenten und `RecordWriter::batch()` sind vorhanden.

## 8. Strategievarianten zur Entscheidung

| Paket | Umfang | Aufwand | Wirkung | Bewertung |
|---|---|---|---|---|
| **S1 Nur Gliederung** | M0, M1, dazu M3 | 4–6 | Formulare sehen geordnet aus, KI gliedert sie | schneller sichtbarer Gewinn; die eigentliche Lücke (Fachmasken) bleibt. Sinnvoll als erster Abschnitt von S2, nicht als Endzustand |
| **S2 Masken als Objekt in zwei Schritten** (Empfehlung) | Kern M0 bis M3 als eigener Milestone nach v0.18.0; M4 und M5 im Milestone danach; M6 nach Bedarf | 6–8, dann 3–5 | Arten A bis C konfigurierbar; „Umbuchung“ und Bestellung ohne Plugin | deckt den grössten Teil der Lücke; M5 baut auf den Prozess-Etappen aus v0.18.0 auf, die Reihenfolge passt |
| **S3 Portal und Masken gemeinsam** | Seitenarten aus PORTAL.md und Masken als ein Vorhaben | deutlich grösser, nicht geschätzt | ein Modell für innen und aussen von Anfang an | Risiko eines sehr grossen Blocks ohne Zwischennutzen. Besser: S2 renderer-neutral, das Portal später darauf |
| **S4 Entwicklerweg stärken** | keine Masken; stattdessen Bausteine in der Plugin-API (z. B. gegliederte Formulare, Detailzeilen) und Anleitung für Coding-Agenten | 1–3 | Plugins mit Masken werden kürzer | billig und als Ergänzung sinnvoll, löst aber die Aufgabe für Administratoren ohne Entwickler nicht |

Empfehlung: **S2**, mit S4 als Nebenprodukt (die Bausteine aus M1 bis M4 lassen sich Plugins über die API
anbieten, so wie heute `DataTable::formFields()`). Ob M6 lohnt, zeigt sich an der Musikschule als Prüfstein: Ist
„Präsenz“ der einzige Fall, bleibt es ein Plugin.

## 9. Risiken

- **Zweite Wahrheit für Regeln.** Bedingungen in Masken verleiten dazu, Fachregeln dort abzulegen. Grundsatz 1 und
  der Prüfer müssen das verhindern (z. B. Hinweis, wenn ein Pflichtfeld in einer Maske bedingt ausgeblendet ist).
- **Art B ist der anspruchsvollste Teil:** gleichzeitiges Bearbeiten (Versionen je Zeile), Nummernkreise, Regeln
  über Kopf und Positionen, Rücknahme als ein Schritt. Eigene Detailplanung, nicht nebenbei.
- **Leistung:** Bedingungen brauchen Livewire-Roundtrips; grosse Masken mit vielen abhängigen Feldern werden träge.
  Die Master-Detail-Ansicht hat dazu schon offene Themen (B-146, B-151).
- **Pflege:** Jede Maske ist ein weiteres Objekt, das beim Ändern des Datenmodells mitgeführt werden will. Die
  abgeleitete Standardmaske und der Abschnitt „Weitere Felder“ halten das klein.
- **Erwartung:** „Masken konfigurieren“ weckt die Erwartung eines freien Designers. Der geschlossene Satz von
  Bausteinen ist eine bewusste Grenze und sollte so benannt werden.
- **Filament-Wechsel:** Die Definition ist neutral, der Renderer nicht; ein neuer Major von Filament trifft den
  Renderer an einer Stelle statt in jeder Plugin-Seite. Das ist eher ein Vorteil, bleibt aber Arbeit.

## 10. Offene Entscheidungen

1. **Paket:** S1, S2, S3 oder S4 (Abschnitt 8)? Und Einordnung: eigener Milestone nach v0.18.0?
2. **V1 ausschliessen?** Keine Gliederung am Feld, auch nicht als Zwischenschritt.
3. **Bedingungen nur Darstellung** (Grundsatz 1), oder soll eine Maske Pflicht verschärfen dürfen (z. B. Feld in
   dieser Maske Pflicht)? Vorschlag: nein, das ist eine Tabellenregel.
4. **Wahl der Maske** nur über Menüeintrag und Standard, oder zusätzlich ausdrücklich je Rolle?
5. **Renderer-neutral** als feste Vorgabe mit Blick auf das Portal, auch wenn das Portal noch nicht geplant ist?
6. **Editor:** strukturiert mit Vorschau (Vorschlag) oder doch Ziehen mit der Maus?
7. **Felder ohne Recht:** Es gibt heute keine Rechte je Feld. Soll das mit den Masken zusammen betrachtet werden
   (eigenes, grösseres Thema), oder bleibt es ausdrücklich draussen?
8. **Art D und Darstellungen** (Kalender, Tafel): als eigene Themen führen, unabhängig von diesem Konzept?
9. **Bezug zu B-125 und B-022:** B-125 (kompakte Formulare) betrifft die Formulare der Verwaltung und bleibt
   getrennt; B-022 (gespeicherte Ansichten) ist das Gegenstück für Listen. Gemeinsam planen oder nacheinander?
10. **Änderungsweg im Schritt Masken:** Darf der Assistent Masken ändern und entfernen (Vorschlag: ja, als
    Änderungsplan mit Durchsicht), abweichend von Nr. 70 für das Datenmodell?
11. **Standard-App:** Gilt die Abgrenzung aus Abschnitt 1 (Arten A bis C, Prüfstein Lager-Umbuchung), oder gehört
    das Erfassungsraster (Art D) zum Ziel?

## 11. Leitplanken bis zur Umsetzung

Masken werden vorerst nicht konkretisiert (Entscheid 11.12.2026). Damit die Perspektive offen bleibt, gilt für
laufende Entwicklungen und für die übrigen Konzepte:

1. **Keine Darstellung am Feld oder an der Tabelle vorwegnehmen.** Neue Eigenschaften für Gliederung, Breite,
   Reiter oder bedingte Sichtbarkeit kommen nicht in `custom_fields` oder `custom_tables`, solange die Entscheidung
   zwischen V1 und V2 offen ist. Verbesserungen am abgeleiteten Formular für alle Tabellen bleiben möglich.
2. **Ein Formularbau.** Formulare von Datensätzen entstehen weiter nur im `DynamicFormBuilder` (für Plugins über
   `DataTable::formFields()`); keine zweite Stelle, die Felder aus Metadaten rendert. *Stand 15.12.2026 (B-265/E1,
   #246, ARCHITECTURE Nr. 103):* Das Formular einer Ansicht am Menüeintrag (Felder im Formular, davon nur lesen)
   entsteht im `DynamicFormBuilder`, der die aufgelöste `DataView` entgegennimmt.
3. **Fachregeln in den Schreibweg, nicht in die Oberfläche.** Was gültig ist, steht in Feld- und Tabellenregeln
   und später in Regeln (RULES.md), nie nur in einem Dialog. *Stand 15.12.2026 (B-265/E1, Nr. 103):* „Nur lesen“
   und „nicht gezeigt“ einer Ansicht setzt der Schreibweg durch (`WriteOptions::inView()`, `ViewWriteGuard`); Sammeländerung und Import (E2)
   übergeben die gesperrten Felder als Parameter der Arbeit, die sie ablehnt bzw. übergeht.
4. **Abläufe mit beschriebenen Parametern.** Läufe, Prozesse und Befehle beschreiben ihre Eingaben als Daten (Typ,
   Bezeichnung je Sprache, Auswahl, Vorgabe), sodass eine Oberfläche sie ohne Kenntnis des Ablaufs rendern kann.
   Startdialoge werden aus dieser Beschreibung gebaut, nicht je Ablauf von Hand. Das ist die Grundlage der
   Aktionsmaske (Art C) und gilt schon bei der Konsolidierung der Läufe in „App gestalten“. *Stand 16.12.2026
   (B-272/W1, #288, ARCHITECTURE Nr. 104):* Die Auswahl ist Teil der Beschreibung (`options`, `options_of`), dazu die
   Art „Person“; der Startdialog am Datensatz baut sich wie der der Läufe aus `ParamInputs`. *Stand 16.12.2026 (B-262, #243, Nr. 105):*
   Die Auswahl „Bestimmte Personen“ in Regeln, Läufen und Prozessen kommt aus demselben Baustein
   (`ParamInputs::peopleSelect()`, gleiche Auswahl wie die Art „Person“), kein zweites Personenfeld.
5. **Plugin-Funktionen als Befehle** (B-214), wo es sich anbietet: Was ein Befehl ist, kann später ein Knopf oder
   eine Aktionsmaske auslösen.
6. **Schritte in „App gestalten“ nach einem Muster** (`DesignStep`, Vorschlag mit Durchsicht), sodass ein Schritt
   „Masken“ später ohne Umbau dazukommt. Wo ein Schritt Vorhandenes ändert, als Änderungsplan. *Stand 16.12.2026
   (B-272/W2, #293, ARCHITECTURE Nr. 106):* „Muster einschalten“ ist ein Dialog, kein Schritt in „App gestalten“;
   `ProcessPatterns::enable()` ist die eine Stelle, die ein späterer Schritt „Aktionen“ (P6b.3) aufrufen kann.
   *Stand 17.12.2026 (P6b.3a/b, Nr. 111 und 112):* Der Schritt „Automatisierung“ ist ein `DesignStep` mit
   Änderungsplan; Regeln, Läufe und Prozesse baut er mit denselben Werkzeugen wie die Formular-Assistenten, Parameter
   bleiben Daten (Leitplanke 4).
7. **`saft-app/1` bleibt um Teile erweiterbar:** neue Objektarten mit stabilem Schlüssel und als eigener Teil
   (`DefinitionParts`), Import lehnt Unbekanntes mit Hinweis ab. Einstellungen einer Ansicht am Menüeintrag bleiben
   in `menus.view_config`. *Stand 15.12.2026 (B-265/E1, Nr. 103):* `view_config` trägt `form` und `read_only` (Feld-IDs);
   in `saft-app/1` reisen sie im Ziel des Menüeintrags als Feld-Schlüssel, kein neuer Teil. Eine spätere Maske kann
   die Feldlisten einer Ansicht als Startwert übernehmen (Felder und „nur lesen“ einer Maske ohne Gliederung); die
   Auflösung je Person (`DataView::resolve()`) bliebe die Stelle, die entscheidet, welche Maske für wen gilt. *Stand
   16.12.2026 (W2, Nr. 106):* Kein neuer Teil: Kopien von Mustern sind Prozesse im bestehenden Teil `automations`.
8. **Portal:** Die Seitenarten Formular und Detail in PORTAL.md werden nicht als eigenes Formularmodell
   ausgearbeitet, sondern verwenden die Maskendefinition.
9. **Kalender, Tafel und ähnliche Ansichten** sind Darstellungen von Auswertungen (wie der Zeitstrahl, Nr. 72),
   keine Masken.

## 12. Umbauten am bestehenden System

Ergänzt 11.12.2026 nach Durchsicht der betroffenen Stellen im Code. Der grösste Teil des Konzepts ist **Anbau**;
umgebaut wird an vier Stellen, und nur eine davon ist riskant. Grössen wie in Abschnitt 7 (klein = Teil einer
Sitzung, mittel = eine Sitzung, gross = zwei bis drei).

### 12.1 Echte Umbauten

| Stelle | Was sich ändert | Etappe | Aufwand | Risiko |
|---|---|---|---|---|
| **Formularbau** (`DynamicFormBuilder::components()`, `DynamicRecordActions::form()`) | Der Builder liefert heute eine flache Feldliste, das Raster ist fest zweispaltig. Künftig bleibt die Feldliste (mit Regeln, Vorschlägen, Übernahmen), und eine neue Schicht ordnet sie nach der Maske an. | M1 | klein bis mittel | mittel: jedes Formular jeder Tabelle läuft hier durch. Ohne gespeicherte Maske bleibt alles wie heute. `DataTable::formFields()` gibt die flache Liste als Vertrag der Plugin-API heraus und behält sie |
| **Startdialog der Läufe** (`StartProcessAction`) | Die Parameterfelder entstehen heute in dieser Aktion. Sie kommen in einen eigenen Baustein, den Startdialog, Aktionsmaske und Knopf gemeinsam nutzen. | M5, als Vorarbeit schon bei der Konsolidierung der Läufe sinnvoll (Leitplanke 4) | klein | gering |
| **Schritte in „App gestalten“** (`DesignStep`) | Die Schritte fügen heute nur hinzu (Nr. 70, 71). Für den Änderungsweg bietet ein Schritt auch Ändern und Entfernen als Änderungsplan an. | M3 | mittel | gering |
| **Datensatz als Seite statt Dialog** | Formulare sind heute Dialoge, die Detailanzeige ein Slide-in. Kopf mit Positionen braucht eine eigene Datensatzseite, samt Sprungzielen aus Listen, Master-Detail-Kaskade und Links (`RecordLink`, `DataTable::url()`). | M4 | gross | mittel bis hoch: einziger struktureller Umbau der Oberfläche |

### 12.2 Anbau an bestehenden Klassen

Nichts wird umgebaut, aber die neue Objektart „Maske“ muss durch vorhandene Klassen gefädelt werden. Das treibt den
Aufwand von M1.

| Bereich | Betroffen | Aufwand | Risiko |
|---|---|---|---|
| App-Definition und Paket | `AppDefinition`, `DefinitionParts`, `References`, `AppDefinitionValidator`, `AppInstaller` (auch Kopie mit neuen Schlüsseln) | mittel | gering: die Auswertungen sind ein fast gleiches Vorbild (Definition als JSON mit Verweisen auf Felder) |
| Änderungsplan beim Aktualisieren | `ChangePlanner`, `ChangeExecutor` | mittel | mittel: anspruchsvollster Bestandsteil; Masken sind dort einfacher als Tabellen, weil keine Daten daran hängen |
| Sicherung, Verschieben, Entfernen, „Verwendet in“ | `Apps/Backup`, `AppMover`, `AppRemover`, `TableUsages` | je klein, zusammen mittel | gering |
| Wahl der Maske | `DataView`, `menus.view_config` | klein | gering |
| Detailanzeige | `RecordEntries`, `FieldBlocks` | klein | gering |
| Bedingungen | Formeln gegen den Stand des Formulars auswerten (die Tabellenregeln tun das beim Prüfen schon) | mittel | gering bis mittel: Antwortzeit bei vielen abhängigen Feldern |
| Rechte, Plugin-API, Sprachen | neues Recht je App (auch im Seeder), neue API-Minor-Version mit Schnappschuss, Bezeichnungen `{sprache: text}` | klein | gering |

### 12.3 Was unverändert bleibt

Schreibweg (`RecordWriter`), Rechte und Zeilenrechte, Feld- und Tabellenregeln, Nummernkreise, Strukturänderungen
(`DynamicSchemaService`), Auswertungen und die Tabellen der Anwender. Es braucht eine neue Systemtabelle (`forms`)
und keine Datenmigration, weil die Standardmaske abgeleitet wird.

### 12.4 Wo das Risiko liegt

Das Risiko konzentriert sich auf die zusammengesetzte Maske (M4):

- die **Datensatzseite** (12.1);
- **mehrere Datensätze in einem Speichern:** Die Transaktion gibt es (`RecordWriter::batch()`). Die Meldung
  „inzwischen geändert“ ist heute auf genau einen Datensatz gebaut (Version als verstecktes Feld des Formulars)
  und müsste je Zeile funktionieren;
- **Verlauf und Rücknahme als eine Änderung:** noch zu prüfen, ob `batch()` die Schreibvorgänge unter einer Kennung
  zusammenfasst wie die Sammeländerung.

Ebenfalls noch zu prüfen (Detailplanung M1): wie Filament Validierungsfehler in nicht sichtbaren Reitern anzeigt.

### 12.5 Folgerung

- **M1 bis M3** sind risikoarm: ein überschaubarer Umbau am Formularbau, sonst Anbau nach dem Muster der
  Auswertungen. Die Schätzung aus Abschnitt 7 (Kern 6 bis 8 Sitzungen) bleibt.
- **M4** ist ein eigenes Vorhaben mit eigenem Risiko und lässt sich abtrennen: M1 bis M3 und M5 liefern die Arten A
  und C ohne die Datensatzseite.
- **Vorarbeit ohne Masken:** Der Umbau am Startdialog der Läufe lohnt sich auch für sich und passt zur
  Konsolidierung der Läufe in „App gestalten“.
