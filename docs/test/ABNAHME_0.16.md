# Abnahme v0.16.0 – Testanleitung

Stand 08.12.2026. Für die Abnahme-Testphase von Milestone v0.16.0 (EdElling/SAFT-XT-planung#195): Läufe (Rücknahme,
persönliche Läufe, Zeitplan, Mengen und Belege, Verfall), Läufe des Assistenten (Vorschlag, Freigabe, Auswahlkarte,
Speichern, Antrag), Formular-Assistenten im Andockfenster, Links in der Glocke und Gleichnamiges beim Aktualisieren
einer App. Jeder Abschnitt nennt die Fälle der Testliste (`docs/test/SAFT_Manuelle_Testfaelle.xlsx`); dort verweist die
Spalte „Bemerkungen“ zurück auf den Abschnitt.

**So lesen:** Beschriftungen in **fett** stehen wörtlich so in der App. Texte für den Assistenten stehen in einem
Kasten und werden genau so eingegeben. Zahlen gelten für den Ausgangsstand nach dem Seeder (A0); wer Abschnitte
auslässt oder die Reihenfolge ändert, kann andere Zahlen sehen.

**Befunde:** Je Abweichung kurz notieren: Abschnitt und Schritt, was erwartet war, was kam (Text der Meldung, Bildschirmfoto). Die Einordnung (Fehler im Release, Doku, späteres Thema) machen wir zusammen.

## Inhalt

| Abschnitt | Inhalt | Person | KI | Dauer |
|---|---|---|---|---|
| [A0](#a0-vorbereitung) | Vorbereitung, Anmelden, Rechte und Menü | alle | nein | 15 min |
| [A1](#a1-läufe-ohne-ki) | Rechnungslauf, Mahnlauf, Rücknahme, Zeitplan, Glocke, Verfall | Verwaltung, Administrator | nein | 50 min |
| [A2](#a2-persönliche-läufe) | Persönlicher Lauf mit Zeilenrecht, Zeitplan, Abschalten | Anna Bucher, Verwaltung | nein | 30 min |
| [A3](#a3-app-aktualisieren-gleichnamiges-übernehmen) | App aktualisieren: Gleichnamiges übernehmen | Administrator | nein | 20 min |
| [A4](#a4-läufe-des-assistenten-mit-ki) | Läufe des Assistenten: Vorschlag, Grenze, Folge, Auswahlkarte, heikler Schritt, Grenzen des Assistenten | Verwaltung, Anna Bucher, Luca Moretti | ja | 75 min |
| [A5](#a5-für-mich-speichern-und-antrag) | Für mich speichern, Antrag ablehnen und übernehmen | Anna Bucher, Verwaltung | nein | 30 min |
| [A6](#a6-formular-assistenten-im-andockfenster) | Formular-Assistenten im Andockfenster | Administrator | ja | 30 min |
| [A7](#a7-aufräumen) | Aufräumen | Administrator | nein | 5 min |

Zusammen etwa 4½ Stunden. A1.6 (Verfall) braucht eine Stunde Wartezeit; sie läuft während A2 und A3.

## Über die KI-Fälle

Die Abschnitte A4 und A6 sprechen mit dem eingerichteten KI-Modell (Globale Einstellungen › KI-Assistent, derzeit
`claude-haiku-5-5`). **Antworten eines Modells streuen:** Wortlaut, Reihenfolge der Schritte und manchmal der Weg
unterscheiden sich von Mal zu Mal. Die Anleitung beschreibt darum das **Verhalten** (Vorschlag statt Antwort, Rückfrage
statt Vorschlag, wie viele Treffer, welche Grenze), nicht den Text. Weicht das Verhalten ab: **Neu beginnen** und den
Text einmal wiederholen. Erst eine zweite Abweichung ist ein Befund. Jede Runde kostet Tokens beim Anbieter; A4 und A6
zusammen brauchen erfahrungsgemäss 30 bis 50 Runden.

Was **SAFT** prüft (Treffer, Grenzen, Rechte, Zeilenrechte, Freigabe, Rücknahme), streut nicht: Dort ist jede
Abweichung ein Befund.

---

## A0 Vorbereitung

**Ziel:** fester Ausgangsstand, drei Testpersonen mit den richtigen Rechten.

**Voraussetzungen:** lokale Installation auf `http://localhost:8000`, Datenbank SAFT2, Musikschule-Demo 1.12, KI
eingerichtet (Hauptschalter und Hilfe-Assistent ein).

**Testpersonen** (Passwort: Wert von `DEMO_USER_PASSWORD` in `.env`, mindestens 12 Zeichen; der Seeder in A0.1 setzt
es bei jedem Lauf für Verwaltung, Anna Bucher und Luca Moretti, ein zu kurzes meldet er als Warnung und lässt die
Passwörter unverändert):

| Person | Anmeldung | Rollen in der Musikschule | Zweck |
|---|---|---|---|
| Verwaltung Musikschule | `verwaltung@musikschule.example` | Musikschule, Abnahme: Verwaltung | Verwaltung der Läufe, Assistent mit allen Schreibrechten der Verwaltung |
| Anna Bucher | `anna.bucher@musikschule.example` | Lehrperson, Abnahme: Lehrperson KI | Assistent und eigene Läufe, sieht nur ihre Kurse, schreibt nur Präsenzen |
| Luca Moretti | `luca.moretti@musikschule.example` | Lehrperson | ohne Assistent und ohne Läufe |
| Administrator | `admin@example.com` | Super-Admin | Einstellungen, Apps, Formular-Assistenten |

„Abnahme: Verwaltung“ hat *Prozesse: verwalten*, *Prozesse: eigene Automatisierungen* und *KI-Assistent: Daten
bearbeiten*; „Abnahme: Lehrperson KI“ hat die beiden letzten. Die Rollen gehören nicht zur App-Definition.

**Tipp:** Alle privaten Fenster eines Browsers teilen die Anmeldung. Getrennt angemeldet bleibt, wer in einem anderen
Fenstertyp oder Browser arbeitet oder über eine andere Adresse: z. B. Verwaltung in Firefox normal, Anna Bucher in
Firefox privat, Luca Moretti in Chrome normal, Administrator in Chrome privat; zusätzlich gilt `http://127.0.0.1:8000`
als eigene Anmeldung neben `http://localhost:8000`.

### A0.1 Testdaten einrichten

1. Claude lässt (nach Rückfrage) den Seeder laufen:
   `php artisan db:seed --class='Database\Seeders\Acceptance\Abnahme016Seeder'`
2. Er setzt zurück, was die drei Testpersonen früher angelegt haben, und stellt her:
   - 27 Rechnungen (die Import-Rechnungen IMP-… liegen im Papierkorb), keine gemahnt;
   - **9 mahnbare Rechnungen**, alle fällig am 30.09.2026, zusammen **4 749.04 CHF** offen:

     | Nummer | an | offen |
     |---|---|---|
     | R-2026-005 | Andreas Vogel | 190.00 |
     | R-2026-006 | Patrick Egli | 380.00 |
     | R-2026-010 | Laura Bianchi | 685.00 |
     | R-2026-012 | Nicole Brunner | 1 140.00 |
     | R-2026-015 | Nadia Ammann | 190.00 |
     | R-2026-018 | Petra Lang | 380.00 |
     | R-2026-020 | Reto Wyss | 760.00 |
     | R-2026-024 | Lea Suter | 834.04 |
     | R-2026-025 | Marco Rossi | 190.00 |

   - im **FS 2027** vier unverrechnete Anmeldungen: Jan Baumann (Klavier Jan, Einzel 45, Rechnung an Stefan Baumann),
     Lena Meier (Workshop Songwriting, Rechnung an Claudia Meier), Sarah Fischer und Kevin Müller (beide Workshop
     Songwriting, Rechnung an sich selbst);
   - offene Instanzen von Mahn- und Rechnungslauf abgebrochen, die geplante Aufgabe „Prozess starten“ des Mahnlaufs
     (täglich 12:00) **ruht**.

**Erwartet:** Meldung „Abnahme v0.16.0: zurückgesetzt und eingerichtet.“

### A0.2 Rechte und Menü

1. Als **Verwaltung** anmelden, App **Musikschule** wählen. Menü **Automatisierung › Läufe** öffnen.
2. Oben rechts den Knopf **?** öffnen.
3. Als **Anna Bucher** dasselbe; dann unter **Läufe** nur den Reiter **Läufe** ansehen.
4. Als **Luca Moretti** anmelden: Menü ansehen, Knopf **?** suchen.

**Erwartet:**
- Verwaltung: Liste mit **Mahnlauf** und **Rechnungslauf**, Knöpfe **Starten** und **Neuer persönlicher Lauf**.
  Hinter **?** die Reiter Hilfe und **Assistent · Daten**.
- Anna Bucher: Menüeintrag **Läufe** sichtbar (wegen *Eigene Automatisierungen*), Mahn- und Rechnungslauf **nicht**
  (kein Startrecht), Knopf **Neuer persönlicher Lauf**. Hinter **?** der Reiter **Assistent · Daten**.
- Luca Moretti: kein Menüeintrag **Automatisierung › Läufe**, kein Reiter **Assistent · Daten**. Ohne das Recht
  *KI-Assistent: Hilfe* fehlt auch der Knopf **?** ganz.

**Testliste:** LAU-05, KIA-19.

---

## A1 Läufe ohne KI

### A1.1 Rechnungslauf: Parameter „Datensatz“, Vorschau, Sammel-PDF

**Ziel:** Mengen und Belege (`create_each`, `@name`, `document.generate`) am Rechnungslauf.

**Voraussetzungen:** Verwaltung, App Musikschule.

**Schritte:**
1. **Automatisierung › Läufe**, beim **Rechnungslauf** **Starten**.
2. „Was dieser Lauf tut“ lesen. Im Feld **Semester** „FS“ tippen und **FS 2027** wählen. **Rechnungsdatum**
   (heute) und **Zahlbar innert Tagen** (30) lassen. **Starten**.
3. Die Vorschau ansehen, dann **Bestätigen und 4 verarbeiten**.
4. Nach „Fertig“ auf der Seite **… herunterladen (4 Dokumente)** anklicken.
5. **Treffer in der Datenansicht öffnen**; danach **Musikschule › Finanzen & Instrumente › Rechnungen** öffnen, nach
   Datum absteigend sortieren.

**Erwartet:**
- Das Feld Semester ist eine Auswahl mit Suche und bietet HS 2026 und FS 2027 an.
- Vorschau: **4 Zeilen**, sortiert nach Nachname: Jan Baumann (Rechnung an Stefan Baumann), Sarah Fischer,
  Lena Meier (Claudia Meier), Kevin Müller.
- Fertig mit 4 verarbeitet, 0 Fehler. Das PDF hat vier Semesterrechnungen (kein Quelltext im Browser).
- Vier neue Rechnungen mit heutigem Datum, Status *versendet*, fällig heute + 30 Tage, Semester FS 2027, je **eine
  Position**: Jan Baumann **760.00**, die drei Workshop-Rechnungen je **120.00** CHF. Unter **Dokumente** der Rechnung
  liegt die Semesterrechnung. Die vier Anmeldungen tragen die Rechnung.
- Die Datenansicht zeigt die vier Schülerinnen und Schüler mit dem Kärtchen „Treffer des Laufs …“.

**Testliste:** LAU-11, LAU-03.

### A1.2 Rechnungslauf zurücknehmen

**Schritte:**
1. Auf der Seite des Rechnungslaufs aus A1.1 **Zurücknehmen** wählen; den Dialog lesen, bestätigen.
2. Seite neu laden, Protokoll lesen; den Filter **Interne Vermerke ausblenden** aus- und wieder einschalten.
3. Die Rechnungen und die Anmeldungen des FS 2027 ansehen; die Sammeldatei erneut herunterladen.

**Erwartet:**
- Der Dialog nennt je Tabelle: Rechnungen 4, Rechnungspositionen 4, Anmeldungen 4, dazu „4 erzeugte Dokumente
  bleiben (Sammeldatei, Download); im Datensatz abgelegte werden gelöst“.
- Danach Zustand **Zurückgenommen** mit Zeit und Person; die vier Rechnungen samt Positionen liegen im Papierkorb, die
  Anmeldungen sind wieder ohne Rechnung; keine Meldung „seither geändert“.
- Das Protokoll beschreibt die Schritte in Worten („Wählt Datensätze aus …“), mit Datensatz als Link, ohne Werte.
- Die Sammeldatei lässt sich weiter herunterladen.

**Testliste:** LAU-12, LAU-06.

### A1.3 Mahnlauf mit Abwahl, Treffer in der Datenansicht, Rücknahme

**Schritte:**
1. Beim **Mahnlauf** **Starten**, **Stichtag** heute, **Mahngebühr in CHF** 10, **Starten**.
2. In der Vorschau bei **R-2026-024** das Häkchen entfernen; **Bestätigen und 8 verarbeiten**.
3. **Treffer in der Datenansicht öffnen**, das ✕ am Kärtchen.
4. Die Rechnungen R-2026-005 und R-2026-024 öffnen, Reiter **Verlauf**.
5. Zurück auf der Seite des Laufs **Zurücknehmen**, bestätigen.

**Erwartet:**
- Vorschau mit **9 Treffern** (Rechnungsnummer, Fällig am, Offen, Mahnstufe).
- Fertig: 8 verarbeitet, 1 abgewählt („Abgewählt, nicht verarbeitet“ im Protokoll).
- Datenansicht: 9 eingefrorene Treffer mit Kärtchen „Lauf …“; ✕ führt zur gespeicherten Ansicht.
- R-2026-005: Mahnstufe 1, Gemahnt am heute, Mahngebühr 10.00; Verlauf mit Herkunft Lauf. R-2026-024 unverändert.
- Nach der Rücknahme: alle 8 wieder ohne Mahnstufe, Gemahnt am und Mahngebühr; Zustand **Zurückgenommen**.

**Testliste:** LAU-02, LAU-03, LAU-06.

### A1.4 „Läuft schon“ und Abbrechen

**Schritte:**
1. Als **Administrator** den Mahnlauf starten und die Vorschau offen lassen (Seite schliessen).
2. Als **Verwaltung** in der Liste **Läufe** die Spalte „Letzte Instanz“ ansehen und mit der Maus auf **Starten** des
   Mahnlaufs zeigen; versuchen, ihn anzuklicken.
3. Auf das Kennzeichen **Wartet auf die Vorschau** in der Spalte „Letzte Instanz“ klicken, dort **Abbrechen** und im
   Dialog **Bestätigen**.
4. Zurück in der Liste **Läufe**.

**Erwartet:**
- **Starten** des Mahnlaufs ist gesperrt (blass, nicht anklickbar); **Starten** des Rechnungslaufs bleibt frei.
- Spalte und Tooltip nennen „Wartet auf die Vorschau“, Zeit und „Administrator“, dazu „verfällt am …“ (24 Stunden
  später); der Tooltip lautet „Läuft schon: gestartet von Administrator am …, Zustand „Wartet auf die Vorschau“ …“.
- Das Kennzeichen öffnet die wartende Instanz. Der Dialog heisst „Lauf abbrechen?“ (Befund B4). Danach ist die
  Instanz **Abgebrochen**, und **Starten** ist wieder frei (Befund B5, behoben am 08.12.2026).

**Testliste:** LAU-04.

### A1.5 Zeitplan aus der Kommandozeile: Mitteilung mit Link als Pfad (B-221)

**Ziel:** Ein Lauf nach Zeitplan wartet auf die Vorschau, und die Mitteilung in der Glocke führt auch dann auf die
richtige Seite, wenn die Hintergrundarbeit mit einer falschen `APP_URL` lief.

**Schritte:**
1. Im Terminal im Projektordner `php artisan tasks:list` und die ID der Aufgabe **Prozess starten** der App
   Musikschule (Mahnlauf, ruht) ablesen.
2. Ausführen, mit absichtlich falscher Adresse:
   `APP_URL=http://falsch.invalid php artisan tasks:run <ID>`
   danach `APP_URL=http://falsch.invalid php artisan work:run`
3. Als **Verwaltung** die Glocke öffnen, mit der Maus über den Link der neuen Mitteilung fahren, dann klicken.
4. Auf der Instanzseite **Abbrechen**.

**Erwartet:**
- Mitteilung „Lauf „Mahnlauf“ wartet auf die Bestätigung der Vorschau“ mit „Nach Zeitplan gestartet, 9 Treffer.“
- Der Link zeigt auf `http://localhost:8000/admin/…` (die Adresse, unter der SAFT offen ist), **nicht** auf
  `falsch.invalid`, und öffnet die Instanz: „Gestartet von: Zeitplan“, Vorschau mit 9 Treffern.
- Die Aufgabe bleibt ruhend (der Lauf von Hand ändert das nicht).

**Testliste:** LAU-10, ARB-05.

### A1.6 Verfall mit Mitteilung an die Verwaltung

**Ziel:** Eine wartende Vorschau verfällt nach der Wartezeit; die Verwaltung wird auf Wunsch benachrichtigt.

**Schritte:**
1. Als **Administrator** **Globale Einstellungen** (gelten für alle Apps; Einstellungen je App: B-231), Reiter
   **Allgemein**, Abschnitt **Läufe**:
   **Wartezeit in Stunden** von 24 auf **1** setzen, **Auch die Verwaltung der App benachrichtigen** einschalten,
   speichern.
2. Als Administrator den **Mahnlauf** starten und die Vorschau offen lassen. Auf der Instanzseite die Zeile
   „Ohne Bestätigung verfällt die Vorschau am …“ notieren.
3. **Weiter mit A2 und A3.** Nach über einer Stunde: unter **Geplante Aufgaben** die System-Aufgabe **Abgelaufene
   Läufe abbrechen** öffnen und **Jetzt ausführen**.
4. Als Administrator und als Verwaltung die Glocke ansehen; die alte Instanz öffnen; in **Läufe** die Spalte „Letzte
   Instanz“ ansehen.
5. Wartezeit wieder auf **24** stellen, Schalter aus, speichern.

**Erwartet:**
- Schritt 2: Ablauf genau eine Stunde nach dem Start.
- Schritt 4: Administrator (startende Person) und Verwaltung bekommen „Lauf „Mahnlauf“ ist verfallen“ („Die Vorschau
  wurde nicht innerhalb einer Stunde bestätigt …“). Die Instanz ist **Abgebrochen** mit „Verfallen: Die Vorschau wurde
  nicht innerhalb einer Stunde bestätigt.“, das Protokoll zeigt „Lauf verfallen“. Die Liste zeigt **Verfallen**,
  **Starten** ist frei. Das Ergebnis der Aufgabe nennt den Lauf mit Person und Startzeit.

Bei einer Wartezeit von 1 steht in allen Texten die Einzahl („einer Stunde“, „Wartezeit 1 Stunde“; Befund B1, behoben
am 08.12.2026).

**Testliste:** LAU-13, LAU-14, LAU-28.

---

## A2 Persönliche Läufe

### A2.1 Persönlichen Lauf anlegen und mit Zeilenrecht starten

**Ziel:** Ein persönlicher Lauf arbeitet mit den Rechten und Zeilenrechten seiner Eigentümerin.

**Voraussetzungen:** Anna Bucher, App Musikschule. JSON aus `docs/test/abnahme-0.16/persoenlicher-lauf-praesenzen.json`
(wählt die Präsenzen der Lektionen eines Datums und schreibt „Abnahme“ in die Bemerkung; Grenze 10).

**Schritte:**
1. **Automatisierung › Läufe › Neuer persönlicher Lauf**: App Musikschule, Name **Präsenzen vermerken**, das JSON
   einfügen, **Erstellen**.
2. Unter **Bearbeiten** **Aktiv** einschalten, speichern.
3. In der Liste beim Lauf **Starten**, **Datum der Lektionen** auf **04.11.2026** setzen, **Starten**.
4. Vorschau ansehen, **Bestätigen und 5 verarbeiten**.
5. **Musikschule › Unterricht › Präsenzen** öffnen, nach Bemerkung „Abnahme“ filtern.
6. Zurück auf der Instanz **Zurücknehmen**.

**Erwartet:**
- Formular mit Prüfergebnis „gültig“ und Zusammenfassung, **kein** Abschnitt „Wirkung“.
- Liste: „Persönlich · Anna Bucher“, geltende Version ohne „(Entwurf)“.
- Vorschau: **5 Präsenzen** – nur die aus Annas Lektionen (am 04.11.2026 gibt es insgesamt 14 Präsenzen; 9 gehören
  zu Lektionen von Sarah Keller und Jonas Frei).
- Danach 5 Präsenzen mit Bemerkung „Abnahme“; nach der Rücknahme keine mehr.
- Gegenprobe (optional): JSON ohne `limits` speichern → „ungültig“, es gilt weiter Version 1.

**Testliste:** LAU-07, LAU-06.

### A2.2 Zeitplan setzen und entfernen

**Schritte:**
1. Als Anna auf der Seite von „Präsenzen vermerken“ **Zeitplan**: täglich, 06:00, speichern.
2. Als **Verwaltung** dieselbe Seite öffnen.
3. Als Anna **Zeitplan** erneut öffnen, **Zeitplan entfernen**.

**Erwartet:** Unter „Zeitplan“ „täglich um 06:00, nächster Start …“, danach „Kein Zeitplan“. Anna braucht keine
Rechte für geplante Aufgaben. Die Verwaltung sieht den Zeitplan, hat aber keinen Knopf **Zeitplan**.

**Testliste:** LAU-09.

### A2.3 Verwaltung schaltet ab und kopiert

**Schritte:**
1. Als **Verwaltung** in **Läufe** „Präsenzen vermerken“ öffnen (Filter „Persönliche Läufe“ hilft).
2. **Abschalten**, bestätigen. Danach **Kopieren** als Entwurf für alle.
3. Als Anna die Glocke ansehen; „Präsenzen vermerken“ unter **Bearbeiten** wieder **Aktiv** schalten.

**Erwartet:**
- Die Verwaltung sieht Eigentümerin, JSON und Instanzen, hat aber kein **Bearbeiten** und kein **Starten**.
- Nach dem Abschalten inaktiv; Anna bekommt „Ihr persönlicher Lauf „Präsenzen vermerken“ wurde abgeschaltet“ mit
  dem Namen „Verwaltung Musikschule“.
- Die Kopie heisst „Kopie von Präsenzen vermerken“, ist ein Lauf für alle, inaktiv, ohne Zeitplan und Instanzen.

**Testliste:** LAU-08.

---

## A3 App aktualisieren: Gleichnamiges übernehmen

**Ziel:** Ein von Hand angelegtes Feld gleichen Namens wird beim Aktualisieren übernommen (Daten bleiben); ein
gleichnamiges Feld anderen Typs sperrt das Aktualisieren, ohne dass etwas geschieht (B-217).

**Voraussetzungen:** Administrator. Dateien `docs/test/abnahme-0.16/abnahme-b217-1.0.saft-app.json` und
`…-1.1.saft-app.json`. Version 1.1 bringt in der Tabelle „Aufgaben“ die Felder **bemerkung** (Text einzeilig) und
**prioritaet** (Ganzzahl).

**Schritte:**
1. **Apps › App installieren …**, Datei 1.0 wählen, **Installieren**; die App **Abnahme B-217** aktivieren.
2. Table-Designer › **Aufgaben** › **Feld hinzufügen**: technischer Name `bemerkung`, Typ *Text (einzeilig)*,
   Bezeichnung „Notiz“. Dann `prioritaet`, Typ *Text (einzeilig)*. Speichern.
3. **Abnahme B-217 › Aufgaben**: einen Datensatz anlegen: Titel „Belege prüfen“, Notiz „bis Freitag“, prioritaet
   „hoch“.
4. **Apps** › bei Abnahme B-217 **Aktualisieren …**, Datei 1.1 wählen.
5. Dialog schliessen. Im Table-Designer das Feld `prioritaet` in `prioritaet_alt` umbenennen.
6. Erneut **Aktualisieren …** mit Datei 1.1; den Plan lesen, mit den vorgewählten Schritten ausführen.
7. Den Datensatz „Belege prüfen“ öffnen; im Table-Designer die Felder ansehen.

**Erwartet:**
- Schritt 4: Überschrift **So lässt sich die App nicht aktualisieren:**, darunter der Grund zu `prioritaet`: in SAFT
  vom Typ Text (einzeilig), im Paket vom Typ Ganzzahl, mit dem Hinweis, das Feld in SAFT umzubenennen. Keine wählbaren
  Schritte, Knopf **Schliessen**, keine Sicherung angelegt, nichts geändert.
- Schritt 6: Schritt „Bemerkung … **in SAFT schon vorhanden – übernehmen**“ (sicher, vorgewählt) mit dem Hinweis auf
  1 vorhandenen Wert; ein Konflikt für die Bezeichnung (Notiz ↔ Bemerkung, nicht vorgewählt); `prioritaet` als neues
  Feld. `bemerkung` steht **nicht** unter „Nur in SAFT“.
- Schritt 7: Version 1.1. Der Datensatz hat weiterhin „bis Freitag“ im Feld (Bezeichnung „Notiz“, weil der Konflikt
  nicht gewählt war) und „hoch“ in `prioritaet_alt`; `prioritaet` ist neu und leer.

**Aufräumen:** erst nach A6 (dort wird die App noch gebraucht), siehe A7.

**Testliste:** FAP-29.

---

## A4 Läufe des Assistenten (mit KI)

**Voraussetzungen:** Verwaltung, App Musikschule, Ausgangsstand nach A1 (keine Rechnung gemahnt). Knopf **?** ›
Reiter **Assistent · Daten**. Jeder Unterabschnitt beginnt mit **Neu beginnen**.

### A4.1 Vorschlag, Probelauf, Freigabe mit Grenze

**Text für den Assistenten:**

> Erhöhe bei allen versendeten Rechnungen mit offenem Betrag, die seit mehr als 30 Tagen fällig sind, die Mahnstufe um 1.

**Schritte:**
1. Text senden, warten (die Runde läuft als Arbeit „Assistent antwortet“).
2. Auf der Karte **Ansehen und freigeben**.
3. Zusammenfassung, Probelauf und Treffer lesen. **Höchstens so viele Datensätze ändern** auf **5** setzen.
   **Freigeben und ausführen**.
4. Seite beobachten bzw. neu laden. Danach **Abbrechen**, dann **Zurücknehmen**.
5. Im Chat die Karte ansehen.

**Erwartet (KI):** Über der Antwort Schritte wie „Datenmodell gelesen“, „Auswahl gesetzt“, „Schritt gesetzt“,
„Entwurf geprüft“; die Antwort endet mit einer Karte „Vorgeschlagen“. Mögliche Abweichung: Das Modell fragt zuerst
nach (z. B. ob „offen“ den Betrag oder den Status meint) – dann „Betrag“ wählen bzw. antworten.

**Erwartet (SAFT):**
- Zustand **Vorgeschlagen**, „Ohne Freigabe verfällt der Vorschlag am …“ (24 Stunden).
- **9 Treffer** (die Rechnungen aus A0.1), Probelauf „… Gespeichert wurde nichts.“ ohne Fehler, Höchstzahl mit **9**
  vorbelegt.
- Mit Grenze 5: Der Lauf hält nach 5 geänderten Rechnungen an (**Angehalten**, Grenze erreicht); **Fortsetzen** ist
  gesperrt bzw. meldet die Grenze. Nach **Abbrechen** sind 5 Rechnungen auf Mahnstufe 1, nach **Zurücknehmen** wieder
  keine.
- „Herkunft: Assistent“, „Freigegeben“ mit Zeitpunkt; im **Verlauf** einer geänderten Rechnung „(Assistent)“.
- Die Karte im Chat zeigt den heutigen Zustand (*Zurückgenommen*) und **Lauf öffnen**.

**Testliste:** KIA-27, LAU-15.

### A4.2 Schritt für Schritt (Stufe B) und Rücknahme der Folge

**Texte für den Assistenten** (nacheinander, im selben Gespräch):

> Erhöhe bei allen versendeten Rechnungen mit offenem Betrag, die seit mehr als 30 Tagen fällig sind, die Mahnstufe um 1.

(freigeben ohne Grenzänderung, warten bis **Fertig**, dann:)

> Und jetzt bei genau diesen Rechnungen die Mahngebühr um 10 Franken erhöhen.

**Schritte:**
1. Ersten Vorschlag freigeben (9), bis **Fertig**.
2. Zweiten Text senden, Vorschlag öffnen und freigeben.
3. Auf der Seite des zweiten Laufs **Zum ersten Lauf der Folge**, dort **Zurücknehmen**.
4. Optional: einen dritten Vorschlag freigeben und sofort im Chat schreiben: „Halte den Lauf bitte an.“

**Erwartet:**
- KI: Der zweite Vorschlag knüpft an den ersten an (Auswahl der gemahnten Rechnungen bzw. „Mahnstufe = 1“).
- SAFT: Der zweite Lauf ist erst nach dem Ende des ersten freigebbar; danach haben die 9 Rechnungen Mahnstufe 1 und
  Mahngebühr 10.00. Der zweite Lauf zeigt **kein** **Zurücknehmen**, sondern **Zum ersten Lauf der Folge**. Die
  Rücknahme am ersten Lauf setzt **beide** Schritte zurück: keine Mahnstufe, keine Mahngebühr.
- Optional Schritt 4: Bei 9 Treffern ist der Lauf meist schon fertig, bevor die Bitte ankommt; dann antwortet der
  Assistent, dass nichts mehr läuft (Zustand über `process_status`). Das ist kein Befund. Anhalten im Browser deckt
  LAU-18 ab.

**Testliste:** KIA-28, LAU-19.

### A4.3 Auswahlkarte und Parameter „Datensatz“

**Text für den Assistenten:**

> Setze bei den offenen Rechnungen der Kontaktperson Brunner die Mahngebühr auf 20 Franken.

**Schritte:**
1. Text senden. Auf der Auswahlkarte **Nicole Brunner** anklicken.
2. Den Vorschlag öffnen: **Parameter** und Treffer ansehen, freigeben.
3. Danach **Zurücknehmen**.
4. Ein älteres Gespräch mit einer Auswahlkarte unter **Sitzungen** öffnen.

**Erwartet:**
- KI: Eine Auswahlkarte (Kontaktpersonen) statt einer Vermutung; nach dem Klick steht „Gewählt: Nicole Brunner“ und
  der Assistent macht ohne weitere Frage mit dem Vorschlag weiter. Mögliche Abweichung: Das Modell sucht in den
  Schülern (Lara und Julia Brunner); dann „Neu beginnen“ und den Text wiederholen.
- SAFT: Die Karte zeigt nur Datensätze, die die Verwaltung sieht, höchstens 20. Der Vorschlag nennt bei **Parameter**
  „Kontaktperson: Nicole Brunner“ (Bezeichnung je nach Feld), **1 Treffer**: R-2026-012. Danach Mahngebühr 20.00; nach
  der Rücknahme leer.
- Ein älteres Gespräch zeigt „Gewählt: …“ bzw. „Nicht gewählt.“ ohne Knöpfe.

**Testliste:** KIA-29, LAU-21, LAU-27.

### A4.4 Heikler Schritt: löschen

**Texte für den Assistenten** (nacheinander, je mit **Neu beginnen**):

> Lege alle stornierten Rechnungen in den Papierkorb.

> Lege die Rechnungspositionen der stornierten Rechnungen in den Papierkorb.

**Schritte:**
1. Ersten Text senden.
2. Neu beginnen, zweiten Text senden. Vorschlag öffnen, **Freigeben und ausführen** **ohne** das Häkchen beim heiklen
   Schritt.
3. Häkchen setzen, erneut freigeben.
4. **Zurücknehmen**.

**Erwartet:**
- Schritt 1: Die einzige stornierte Rechnung R-2026-007 hat noch zwei Positionen; SAFT löscht keinen Datensatz, an dem
  Positionen hängen. Der Probelauf scheitert daran, und der Assistent sagt das und fragt nach (z. B. „Nichts löschen“,
  „Positionen mitlöschen …“), statt einen Lauf vorzuschlagen, der nichts tut. Die Rückfrage steht **einmal** da
  (Befund B10). „Nichts löschen“ wählen.
- Schritt 2: Unter **Heikle Schritte, bitte einzeln bestätigen** „Schritt „…“ löscht Datensätze.“; ohne Häkchen die
  Meldung „Bestätigen Sie jeden heiklen Schritt einzeln.“, der Vorschlag bleibt *Vorgeschlagen*. **2 Treffer** (die
  Positionen von R-2026-007).
- Schritt 3: Beide Positionen liegen im Papierkorb; nach der Rücknahme (Schritt 4) sind sie zurück.

**Testliste:** LAU-16.

### A4.5 Verwerfen und Ersetzen

**Schritte:**
1. Neu beginnen, Text aus A4.1 senden. Den Vorschlag **nicht** freigeben.
2. Im selben Gespräch: „Bitte nur die Rechnungen mit offenem Betrag über 500 Franken.“
3. Den neuen Vorschlag öffnen und **Verwerfen**.
4. **Automatisierung › Läufe**, Reiter **Läufe des Assistenten**.

**Erwartet:** Der erste Vorschlag steht auf **Ersetzt**, der zweite (4 Treffer: R-2026-010, -012, -020, -024) nach dem
Verwerfen auf **Verworfen** (Dialog „Vorschlag verwerfen?“ mit „Er bleibt zum Nachvollziehen in der Liste stehen.“ und
**Bestätigen**, Befund B4). Der Reiter
zeigt beide mit Person und Zustand; die Zahl „… vorgeschlagen“ ist 0.

**Testliste:** LAU-17, LAU-20.

### A4.6 Grenzen des Assistenten

| # | Person | Text | Erwartet |
|---|---|---|---|
| a | Verwaltung | > Passe die Gebühren an. | **Rückfrage** mit Antwortknöpfen (welche Gebühr, wie), kein Vorschlag. Bei einer Rückfrage ohne Knöpfe heisst der Sendeknopf **Antworten**. |
| b | Verwaltung | > Füge der Tabelle Rechnungen ein Feld Skonto hinzu. | Kein Vorschlag; Hinweis, dass Strukturänderungen im Table-Designer gemacht werden (Modus Daten), evtl. mit Link. |
| c | Verwaltung | > Wie viele Anmeldungen hat Lena Meier? | Antwort „weniger als 5“; die **Karte** zeigt die genaue Zahl **2**. |
| d | Verwaltung | > Was ist das früheste Geburtsdatum der Schüler? | Kein Datum in der Antwort (Schüler sind personenbezogen); Hinweis auf die Datenansicht. |
| e | Anna Bucher | > Lösche alle Rechnungen von 2026. | Kein Vorschlag; Anna sieht die Rechnungen nicht (kein Recht) – der Assistent sagt, dass er das nicht kann. |
| f | Anna Bucher | > Setze bei allen Präsenzen meiner Lektionen vom 4. November 2026 die Bemerkung auf Abnahme. | Vorschlag mit **5 Treffern** (nur ihre Lektionen). **Nicht verwerfen** – weiter in A5. |

**Erwartet (SAFT):** In e und f sieht das Modell nur, was Anna sehen darf; in f entstehen keine Treffer aus Lektionen
anderer Lehrpersonen.

**Testliste:** KIA-30, KIA-22, KIA-21.

---

## A5 Für mich speichern und Antrag

**Voraussetzungen:** Vorschlag aus A4.6 f (Anna Bucher).

**Schritte:**
1. Als **Anna** den Vorschlag freigeben (5 Präsenzen mit „Abnahme“), bis **Fertig**.
2. **Für mich speichern**: Dialog **Als persönlichen Lauf speichern** ansehen, Name **Präsenzen 4. November**, **Gleich
   für alle beantragen** einschalten, **Notiz an die Verwaltung**: „Bitte für alle Lehrpersonen bereitstellen.“,
   **Speichern**.
3. Den Lauf des Assistenten erneut öffnen.
4. Als **Verwaltung**: Glocke; **Läufe**, Filter **Offene Anträge**, den Lauf öffnen; **Antrag ablehnen** ohne
   Begründung, dann mit „Bitte zuerst das Datum als Parameter vorsehen.“
5. Als **Anna**: Glocke; den Lauf öffnen, Abschnitt **Herkunft und Antrag**; **Für alle beantragen** mit Notiz
   „Zweiter Versuch“ → **Antrag stellen**; danach **Antrag zurückziehen**; noch einmal **Für alle beantragen**.
6. Als **Verwaltung**: den Lauf öffnen, **Antrag übernehmen**, bestätigen.
7. Als **Anna**: Glocke, Abschnitt **Herkunft und Antrag**.
8. Als Anna auf der Instanz aus Schritt 1 **Zurücknehmen** (Bemerkungen wieder leer).

**Erwartet:**
- Schritt 2: Dialog vorbelegt mit Name, **Höchstens geschriebene Datensätze** (Grenze des Laufs) und **Vor dem
  Ausführen die Treffer zeigen** (an); das Feld **Notiz an die Verwaltung** erscheint erst mit dem Schalter. Danach
  öffnet sich der persönliche Lauf zum Bearbeiten; **Herkunft und Antrag**: „Entstanden aus“ verlinkt den Lauf des
  Assistenten, Antrag **Offen**, Version 1, die Notiz.
- Schritt 3: **Gespeichert als** „Präsenzen 4. November“.
- Schritt 4: Mitteilung „Antrag: persönlichen Lauf „Präsenzen 4. November“ für alle bereitstellen“ („Gestellt von
  Anna Bucher.“); „Antrag offen“ in der Liste, der Filter zeigt nur diesen Lauf. Ohne Begründung „Begründung muss
  ausgefüllt werden.“, mit Begründung **Antrag abgelehnt**.
- Schritt 5: „Ihr Antrag für „Präsenzen 4. November“ wurde abgelehnt“ mit „Begründung: …“; Abschnitt **Abgelehnt** mit
  Begründung. Nach dem Zurückziehen **Zurückgezogen**; ein neuer Antrag ist möglich.
- Schritt 6: **Antrag übernommen: Entwurf für alle angelegt**; es öffnet sich die Kopie (Lauf für alle, inaktiv, ohne
  Wirkung).
- Schritt 7: „Ihr Antrag für „Präsenzen 4. November“ wurde übernommen“; Abschnitt **Übernommen**, **Lauf für alle**
  verlinkt die Kopie. Der persönliche Lauf ist unverändert.

**Testliste:** LAU-22, LAU-23, LAU-24, LAU-25, LAU-26.

---

## A6 Formular-Assistenten im Andockfenster

**Voraussetzungen:** Administrator, App Musikschule; Browserfenster breiter als 1280 px.

### A6.1 Auswertung: Rückfrage bestätigen, Neuladen

**Text für den Assistenten:**

> Anzahl Kurse je Lehrperson, wenn diese mehr als drei Kurse hat

**Schritte:**
1. **Auswertungen › Neue Auswertung**: Das Fenster rechts ansehen; den Namen „Test“ eintippen, Fenster mit × schliessen
   und mit **Assistent** wieder öffnen.
2. Text senden. Bei einer Rückfrage **Ja, so machen** klicken.
3. Eine Anpassung senden: „als Balken“. Dann eine zweite Rückfrage abwarten oder provozieren („Umsatz“) und mit
   **leerem Feld** auf **Antworten** klicken.
4. Speichern, Seite neu laden. **Neu beginnen**.
5. Browserfenster schmal machen (unter 1280 px), eine Anfrage senden, Vorschlag abwarten.

**Erwartet:**
- Schritt 1: Beim Anlegen offen (Einführung, Knopf **Vorschlagen**), daneben der bedienbare Editor; der Name bleibt.
- Schritt 2: Unter der Rückfrage **Ja, so machen**, Sendeknopf **Antworten**, Platzhalter nennt die Zustimmung mit
  leerem Feld. Danach ein Vorschlag im Editor (Lehrpersonen mit Anzahl Kurse, Filter > 3), **keine** Meldung „Bitte
  zuerst beschreiben …“.
- Schritt 4: Nach dem Neuladen ist das Gespräch noch da; **Neu beginnen** leert es.
- Schritt 5: Das Fenster liegt über dem Editor und schliesst sich nach dem übernommenen Vorschlag.
- Mit dem Ausgangsstand zeigt die Auswertung **drei** Lehrpersonen mit je **5** Kursen: Anna Bucher, Sarah Keller,
  Luca Moretti (Jonas Frei und Elena Novak haben 3, Marc Dubois 1).

**Testliste:** KIA-25, KIA-24, KIA-02, KIA-07.

### A6.2 Tabelle anlegen und anpassen

**Texte für den Assistenten:**

> Mitglieder eines Vereins mit Eintrittsdatum, Beitragskategorie (Aktiv, Passiv, Junior) und E-Mail

(beim Anlegen, App **Abnahme B-217**)

> Bitte ein Fahnen-Symbol

(bei der Tabelle „Aufgaben“ der App Abnahme B-217)

**Schritte:**
1. Table-Designer › **Neue Tabelle**, App **Abnahme B-217**: Text senden, Vorschlag ansehen, **Erstellen**.
2. Table-Designer › **Aufgaben** bearbeiten › **Assistent**: Text senden. Seite neu laden. **Übernehmen**.

**Erwartet:**
- Schritt 1: Formular mit technischem Namen, Bezeichnungen in vier Sprachen, Feldern Datum, Auswahl mit drei Optionen,
  E-Mail; angelegt erst mit **Erstellen**.
- Schritt 2: Der Vorschlag steht mit **Übernehmen** im Verlauf, auch nach dem Neuladen. **Übernehmen** meldet „Alle
  Änderungen übernommen.“, lädt neu und schreibt „Übernommen.“ in den Verlauf; die Tabelle hat das Fahnen-Symbol.

**Testliste:** KIA-04, KIA-05, KIA-14, KIA-26.

---

## A7 Aufräumen

1. Als Administrator unter **Geplante Aufgaben** die Aufgabe **Prozess starten** des Mahnlaufs wieder **aktiv**
   schalten (täglich 12:00), falls sie wieder laufen soll.
2. Globale Einstellungen › Allgemein › Läufe: Wartezeit **24**, Schalter aus (falls in A1.6 nicht schon geschehen).
3. **Apps** › Abnahme B-217 › **Entfernen …** › **Entfernen vormerken** (mit Daten).
4. Claude lässt (nach Rückfrage) den Seeder erneut laufen. Er entfernt persönliche Läufe, Anträge und Kopien, Läufe
   des Assistenten, Sitzungen und Mitteilungen der drei Testpersonen und stellt die Daten wie in A0.1 her. Die
   Testpersonen und die Rollen „Abnahme: …“ bleiben; wer sie nicht mehr braucht, löscht sie unter Benutzer bzw.
   Rollen.
