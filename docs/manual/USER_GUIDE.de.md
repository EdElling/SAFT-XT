# SAFT XT – Anwenderhandbuch

**Deutsch** · [English](USER_GUIDE.md) · [Français](USER_GUIDE.fr.md) · [Italiano](USER_GUIDE.it.md)

**Stand:** Version 0.1 · **Zielgruppe:** Anwenderinnen und Anwender

**Weitere Handbücher:** [Administratorhandbuch](ADMIN_GUIDE.de.md) · [Häufige Fragen](FAQ.de.md) · [Systemadministration](SYSADMIN_GUIDE.de.md)

> **Zu den Abbildungen:** Die Bilder sind Screenshots der Anwendung mit den Demo-Daten. Die roten Ziffern in den
> Bildern verweisen auf die Erläuterungen im Text.

---

## Inhalt

- [1. Grundbegriffe](#1-grundbegriffe)
- [2. Anmelden und Abmelden](#2-anmelden-und-abmelden)
- [3. Oberfläche und Dashboard](#3-oberfläche-und-dashboard)
- [4. Mit Daten arbeiten](#4-mit-daten-arbeiten)
   - [4.1 Die Tabellenansicht](#41-die-tabellenansicht)
   - [4.2 Datensätze ansehen, anlegen, bearbeiten, löschen](#42-datensätze-ansehen-anlegen-bearbeiten-löschen)
   - [4.3 Verknüpfte Tabellen: die Master-Detail-Ansicht](#43-verknüpfte-tabellen-die-master-detail-ansicht)
   - [4.4 Wie die Master-Detail-Ansicht entscheidet, was sie zeigt](#44-wie-die-master-detail-ansicht-entscheidet-was-sie-zeigt)
   - [4.5 Verknüpften Datensatz kurz ansehen (Vorschau)](#45-verknüpften-datensatz-kurz-ansehen-vorschau)
   - [4.6 Prüfregeln bei der Eingabe](#46-prüfregeln-bei-der-eingabe)
   - [4.7 Daten exportieren](#47-daten-exportieren)
   - [4.8 Daten importieren](#48-daten-importieren)
   - [4.9 Auswertungen](#49-auswertungen)
   - [4.10 Dokumente erstellen](#410-dokumente-erstellen)
   - [4.11 Mehrere Datensätze ändern (Sammeländerung)](#411-mehrere-datensätze-ändern-sammeländerung)
   - [4.12 Läufe starten](#412-läufe-starten)
   - [4.13 Persönliche Läufe](#413-persönliche-läufe)
   - [4.14 Läufe des Assistenten](#414-läufe-des-assistenten)
   - [4.15 Läufe speichern und für alle beantragen](#415-läufe-speichern-und-für-alle-beantragen)
   - [4.16 Läufe mit dem Assistenten bauen und ändern](#416-läufe-mit-dem-assistenten-bauen-und-ändern)
   - [4.17 Regeln beim Speichern](#417-regeln-beim-speichern)
   - [4.18 Knöpfe von Regeln](#418-knöpfe-von-regeln)
   - [4.19 Persönliche Regeln](#419-persönliche-regeln)
   - [4.20 Prozesse starten](#420-prozesse-starten)
   - [4.21 Meine Aufgaben](#421-meine-aufgaben)
   - [4.22 Prozesse mit dem Assistenten](#422-prozesse-mit-dem-assistenten)
   - [4.23 Workflows am Datensatz](#423-workflows-am-datensatz)
   - [4.24 Seite „Automatisierung“](#424-seite-automatisierung)
- [Anhang A – Feldtypen](#anhang-a--feldtypen)
- [Anhang B – Glossar](#anhang-b--glossar)

---
## 1. Grundbegriffe

| Begriff | Bedeutung |
|---|---|
| **Tabelle** | Eine Sammlung gleichartiger Daten, z. B. *Kunden* oder *Artikel*. Tabellen werden von Administratoren im **Table-Designer** angelegt. |
| **Datensatz** | Eine Zeile einer Tabelle, z. B. ein einzelner Kunde. |
| **Feld / Spalte** | Eine Eigenschaft eines Datensatzes, z. B. *Firma* oder *Ort*. |
| **Verknüpfung** | Ein Feld, das auf einen Datensatz einer anderen Tabelle zeigt, z. B. das Feld *Kunde* in einer Bestellung. |
| **Details** | Die Datensätze, die über eine Verknüpfung *zu* einem Datensatz gehören, z. B. alle Bestellungen eines Kunden („1:n“). |
| **Rolle** | Eine Gruppe von Rechten, die Benutzern zugewiesen wird, z. B. *Vertrieb*. |
| **Recht (Permission)** | Die Erlaubnis für eine bestimmte Aktion, z. B. „Daten: Kunden: bearbeiten“. |

---

## 2. Anmelden und Abmelden

![Anmeldeseite](images/de/01-login.png)

Je nach Einstellung der Administration sehen Sie auf der Anmeldeseite:

1. **Anmelde-Schaltflächen für Single Sign-On** – z. B. „Anmelden mit Firmen-Login“. Sie werden zu Ihrem
   Firmenkonto (Microsoft oder ein anderes Anmeldeportal) weitergeleitet und kommen danach angemeldet zurück.
2. **E-Mail und Passwort** – die klassische Anmeldung mit einem Konto dieser Anwendung. Gross- und Kleinschreibung
   der E-Mail-Adresse spielen keine Rolle.
3. **„Passwort vergessen?“** – nur sichtbar, wenn die Administration diese Funktion freigegeben hat. Die Antwort
   lautet aus Sicherheitsgründen immer gleich, auch wenn es zu der Adresse kein Konto gibt. Die Bestätigung
   bedeutet also nicht, dass eine E-Mail verschickt wurde.

Welche Varianten angeboten werden, hängt vom **Anmeldemodus** ab (siehe [Administratorhandbuch, Kapitel 5](ADMIN_GUIDE.de.md#5-authentifizierung)):
nur Passwort, nur Single Sign-On oder beides.

**Sprache:** Über das Sprach-Symbol können Sie schon auf der Anmeldeseite die Sprache wählen. Ohne Wahl richtet
sich die Seite nach der Sprache Ihres Browsers. Nach der Anmeldung gilt die in Ihrem Konto gespeicherte Sprache
(siehe [3](#3-oberfläche-und-dashboard)); nach dem Abmelden merkt sich der Browser die zuletzt gewählte.

**Abmelden:** über das Benutzermenü oben rechts. Je nach Einstellung werden Sie dabei zusätzlich beim
Firmen-Login abgemeldet.

**Abmeldung nach Inaktivität:** Bedienen Sie die Anwendung längere Zeit nicht (Vorgabe: 4 Stunden, einstellbar durch
die Administration), werden Sie automatisch abgemeldet – auch bei Anmeldung über Single Sign-On. Als Bedienung
zählen Klicks, Tastatureingaben, Scrollen und Seitenwechsel; ein offenes Fenster allein hält Sie nicht angemeldet.
Fünf Minuten vorher erscheint die Warnung **Abmeldung wegen Inaktivität** mit einem Countdown; mit
**Weiterarbeiten** (oder einem beliebigen Klick) bleiben Sie angemeldet. Nicht gespeicherte Eingaben in einem
Formular gehen bei der Abmeldung verloren. Arbeiten Sie in mehreren Tabs, zählt die Bedienung in jedem davon.

**„Angemeldet bleiben“:** Mit diesem Häkchen auf der Anmeldeseite übersteht die Anmeldung das Schliessen des
Browsers, höchstens aber 12 Stunden ab der Anmeldung (einstellbar), und auch dann nur, wenn Sie die Anwendung
zwischendurch nicht länger als die Inaktivitätsgrenze unbedient gelassen haben. Das Häkchen fehlt, wenn die
Administration es abgeschaltet hat. Auf fremden oder gemeinsam genutzten Geräten nicht setzen.

> **Gut zu wissen:** Wird Ihnen die Anmeldung über Single Sign-On verweigert („Für Ihr Konto ist kein Zugang
> eingerichtet“ o. ä.), wenden Sie sich an die Administration – Ihr Konto ist dann noch nicht freigeschaltet
> oder keiner berechtigten Gruppe zugeordnet.

---

## 3. Oberfläche und Dashboard

![Dashboard](images/de/02-dashboard.png)

- **Sprache:** Über das Sprach-Symbol oben rechts neben der Suche wählen Sie eine der Sprachen, die die Administration
  eingeschaltet hat (ausgeliefert **Deutsch**, **English**, **Français** und **Italiano**), auch schon
  auf der Anmeldeseite. Die Wahl gilt sofort und wird mit Ihrem Konto gespeichert, also auch auf anderen Geräten.
  Schaltet die Administration Ihre Sprache aus, sehen Sie die Vorgabesprache, bis sie wieder eingeschaltet ist.
  Alle Texte der Oberfläche, Meldungen, Datumsangaben und Zahlen folgen der Sprache. Menüeinträge, Namen von
  Tabellen und Feldern sowie die Anzeige von Auswahlwerten kann die Administration je Sprache pflegen (siehe
  [Administratorhandbuch, Kapitel 3](ADMIN_GUIDE.de.md#3-menüs) und [Administratorhandbuch, Kapitel 4](ADMIN_GUIDE.de.md#4-table-designer)); fehlt eine Übersetzung, erscheint der Text in der Vorgabesprache der Installation. Datensätze und
  Rollennamen bleiben, wie sie eingegeben wurden.
- **Meine Einstellungen:** Im Benutzermenü (1, Ihre Initialen oben rechts) finden Sie **Meine Einstellungen**. Dort
  schalten Sie **Hoher Kontrast** (2) für Ihr Konto ein oder aus; die Wahl gilt dann auf allen Geräten. **Automatisch**
  (Vorgabe) nutzt hohen Kontrast, wenn im Betriebssystem „Mehr Kontrast“ eingestellt ist. Hoher Kontrast bedeutet
  dunklere Schrift (im dunklen Modus hellere, mindestens 7:1 nach WCAG AAA), kräftige Rahmen, einen deutlich
  sichtbaren Tastaturfokus, unterstrichene Links und eine umrandete ausgewählte Zeile. Hell, dunkel oder System wählen
  Sie im selben Menü; die Wahl wird mit Ihrem Konto gespeichert und gilt auf allen Geräten – wer sich danach im selben
  Browser anmeldet, erhält seine eigene Einstellung. Ebenfalls dort: das **Zahlenformat** – **Automatisch** (Vorgabe:
  Schweizer Format, wenn die bevorzugte Sprache des Browsers auf die Schweiz eingestellt ist, z. B. „Deutsch (Schweiz)“),
  **Wie die Sprache** oder **Schweiz** (1'234.50, auf Französisch 1 234,50). Es gilt für Listen, Details, Auswertungen
  und den CSV-Export; Formeln schreiben Dezimalzahlen immer mit Punkt.

  ![Meine Einstellungen](images/de/17-my-settings.png)

- **Passwort ändern:** ebenfalls im Benutzermenü. Geben Sie Ihr aktuelles Passwort und zweimal das neue ein; Sie
  bleiben dabei angemeldet. Der Eintrag fehlt, wenn Ihr Konto per Single Sign-On angebunden ist (das Passwort
  verwaltet dann Ihre Firma) oder die Anmeldung mit Passwort abgeschaltet ist.
  Das neue Passwort braucht mindestens 12 Zeichen; ein Passwort, das schon in einem bekannten Datenleck aufgetaucht
  ist, nimmt SAFT nicht an. Tipp: mehrere Wörter, die nur Sie zusammenbringen, sind lang und gut zu merken.
- **Zwei-Faktor-Anmeldung:** in *Meine Einstellungen* unter **Zwei-Faktor-Anmeldung › Einrichten**. Sie brauchen
  eine Authenticator-App auf dem Handy (z. B. Microsoft Authenticator, Google Authenticator oder 2FAS). Scannen Sie den
  QR-Code, geben Sie zur Bestätigung den 6-stelligen Code aus der App und Ihr Passwort ein. Danach zeigt SAFT einmalig
  **8 Wiederherstellungscodes** – drucken Sie sie aus oder speichern Sie sie an einem sicheren Ort. Ab jetzt fragt
  SAFT nach dem Passwort zusätzlich nach dem aktuellen Code aus der App. Ohne Handy melden Sie sich mit
  **„Stattdessen einen Wiederherstellungscode verwenden“** an; jeder Code gilt nur einmal. Ist die Zwei-Faktor-Anmeldung
  für Ihr Konto vorgeschrieben, führt SAFT Sie nach der Anmeldung direkt zur Einrichtung. Bei der Anmeldung per Single
  Sign-On entfällt sie – dort ist Ihre Firma zuständig. Handy und Codes verloren: Die Administration setzt den zweiten
  Faktor zurück.
- **Meine Arbeiten:** Lange Arbeiten – Export, Import, Dokumente für viele Datensätze, Datenstände, das
  Gestalten von Apps – erledigt SAFT in Schritten. Kleine Mengen sind fertig, bevor Sie es merken: Die Datei kommt wie
  gewohnt als Download. Dauert es länger, führt SAFT Sie auf die Seite der Arbeit. Im Benutzermenü zeigt **Meine
  Arbeiten**, was Sie gestartet haben, mit Status und Fortschritt. Öffnen Sie eine Arbeit, sehen Sie einen
  Fortschrittsbalken; bei Arbeiten mit zwei Phasen (Import und Sammeländerung: erst prüfen, dann einspielen bzw.
  schreiben) läuft er je Phase von 0 bis 100 %. Solange die Seite offen ist, arbeitet SAFT zügig weiter. Sie dürfen die Seite auch schliessen:
  Die Arbeit läuft im Hintergrund weiter, und die Glocke meldet, wenn sie fertig oder fehlgeschlagen ist.
  **Abbrechen** beendet sie nach dem laufenden Schritt. Liefert eine Arbeit eine Datei, laden Sie sie mit **Ergebnis
  herunterladen** – sie bleibt 24 Stunden verfügbar, auch wenn Sie sie schon direkt heruntergeladen haben.
- **Nachfragen:** Bevor SAFT etwas mit Folgen ausführt, etwa löschen, abbrechen oder freigeben, stellt ein Dialog eine
  Frage, z. B. „Soll der Lauf abgebrochen werden?“. **Ja** führt es aus; **Nein** schliesst den Dialog, und nichts
  geschieht. Geben Sie im Dialog etwas ein, wählen Sie etwas aus oder zeigt er eine Vorschau, nennt der Knopf
  stattdessen, was geschieht, z. B. **2 Datensätze zurücknehmen**; daneben steht **Abbrechen**.

- **Links** befindet sich das **Menü**. Es zeigt nur die Bereiche, für die Sie Rechte haben. Unter **Daten**
  finden Sie die Tabellen, unter **Administration** die Verwaltungsfunktionen. Einträge mit einem Pfeil **›** rechts sind
  Untermenüs (z. B. *Administration › Benutzer und Zugriff*): Ein Klick klappt sie auf und zu wie die Hauptgruppen; der Pfeil zeigt offen nach unten. Ihr Browser merkt sich den
  Zustand; das Untermenü mit der aktuellen Seite ist offen. Hat ein solcher Eintrag selbst eine Seite, öffnet ein
  Klick diese.
  Über den Pfeil **‹** neben dem Namen der Anwendung blenden Sie das Menü ganz aus, um mehr Platz für Tabellen zu
  haben; die Schaltfläche **☰** an derselben Stelle blendet es wieder ein. Ihr Browser merkt sich die Wahl. Das
  Menü ist so breit wie sein längster Eintrag.
- **Dokumentation** (im Menü direkt unter dem Dashboard) zeigt dieses Handbuch und die häufigen Fragen in der
  Anwendung, mit Inhaltsverzeichnis und einem Suchfeld, das beim Tippen über alle Handbücher sucht. Wer ein Recht im
  Bereich Administration hat, sieht zusätzlich das Administratorhandbuch. Bringen Plugins eigene Handbücher mit (z. B.
  *Lager-Umbuchung*), erscheinen sie als weitere Reiter, wenn Sie mit den Funktionen arbeiten dürfen. **Über SAFT XT** zeigt das SAFT-Logo und nennt die Version mit ihrem Status (z. B.
  *pre-release*), verweist für Updates auf die Seite *Releases* auf GitHub und zeigt die Lizenzbedingungen (mit Link zur
  Webseite des PolyForm Project) und die Komponenten von Drittanbietern mit ihren Lizenzen.
- **Hilfe-Assistent:** Ist er eingerichtet und haben Sie das Recht dazu, öffnet der Knopf **?** oben rechts ein
  seitliches Fenster, in dem Sie Fragen zur Bedienung stellen, z. B. „Wie exportiere ich diese Tabelle?“. Die Antwort stützt sich
  auf die Handbücher, die Sie sehen dürfen, und verweist auf die passenden Abschnitte; der Assistent weiss, auf welcher Seite Sie gerade sind. Beim Öffnen steht schon „Beschreibe die aktuelle Maske“ im
  Feld – absenden genügt, oder einfach darüber tippen. Über **Unterhaltungen** oben im Fenster öffnen Sie
  frühere Unterhaltungen wieder, setzen sie fort oder löschen sie. Unterhaltungen, die Sie lange nicht fortsetzen, löscht
  SAFT nach einer Frist der Administration (Vorgabe 180 Tage); die Frist steht unter der Liste. KI-Antworten können
  Fehler enthalten – massgeblich sind die Handbücher.
- **Assistent · Daten:** Haben Sie in der aktuellen App das Recht dazu, steht oben rechts neben **?** ein eigener
  Knopf mit einem **Stern**; er öffnet seitlich das Fenster **Assistent · Daten**. Dort fragen Sie nach den Daten der App, z. B. „Wie finde ich Buchungen ohne Beleg?“.
  Der Assistent kennt die Tabellen und Felder, die Sie sehen dürfen, und Ihr Menü; er antwortet mit einer Erklärung,
  einer Anleitung mit Links auf die passenden Seiten oder einer Rückfrage mit Antwortknöpfen; bei einer Rückfrage ohne
  Antwortknöpfe stimmen Sie mit **Ja, so machen** oder mit **Antworten** bei leerem Feld zu. Über der Antwort sehen
  Sie, was er dafür nachgeschaut hat. Er zählt auch Datensätze und ermittelt Kennzahlen, z. B. „Wie viele offene
  Rechnungen sind älter als 30 Tage?“, und zeigt das Ergebnis als **Karte** mit der Zahl und dem Knopf **In der
  Datenansicht öffnen**, der die Liste gleich gefiltert öffnet. Datensätze selbst sieht er nicht. Ändern lässt er Daten
  nur über einen **Lauf** oder **Prozess**, den er Ihnen vorschlägt und den Sie freigeben
  ([4.14](#414-läufe-des-assistenten), [4.22](#422-prozesse-mit-dem-assistenten)).
  Auch Summe und Durchschnitt eines Zahlenfelds ermittelt er, z. B. „Wie hoch waren die Ausgaben für Wareneinkäufe
  2026 insgesamt?“; die Karte zeigt dazu die genauen Werte. Bei Tabellen mit Personendaten nennt er kleine Anzahlen
  nur ungefähr („weniger als 5“) und Summen, Durchschnitte sowie kleinste und grösste Werte gar nicht; die genauen
  Zahlen stehen auf der Karte. Frühere Sitzungen öffnen Sie unter **Sitzungen** wieder; sie gehören zur App, in der Sie sie begonnen
  haben. Ist eine Sitzung sehr lang geworden, bittet Sie der Assistent, ein neues Gespräch zu beginnen. Je Frage hat
  der Assistent eine Grenze an Arbeitsschritten; erreicht er sie, steht eine Meldung im Chat und darunter, was bis
  dahin entstanden ist (z. B. Karten). Fragen Sie dann im selben Gespräch weiter.
- Das **Dashboard** ist die Startseite. Die Kacheln (Widgets) stehen in zwei Spalten, die unabhängig voneinander
  nach unten wachsen; breite Kacheln folgen darunter über die volle Breite. Welche Kacheln Sie sehen, legt die
  Administration über Ihre Rolle fest; dazu können Kacheln aus Plugins kommen, z. B. *Lager: Mindestbestand* – sie tragen darunter das Etikett „Plugin: …“, wie auch Seiten aus Plugins unter ihrem Titel; Kacheln eines Plugins erscheinen nur in der App, zu der das Plugin gehört. **Anordnen** können Sie sie selbst: **„Dashboard anpassen“** (oben rechts)
  zeigt an jeder Kachel einen Griff und **„Ausblenden“**. Am Griff ziehen Sie eine Kachel innerhalb einer Spalte,
  in die andere Spalte oder – nur Auswertungen – in den breiten Bereich unten, wo sie die volle Breite bekommt.
  Ausgeblendete Kacheln stehen oben in einer Liste und lassen sich dort wieder einblenden. Die Anordnung wird sofort
  gespeichert und gilt auch auf anderen Geräten; **„Standard wiederherstellen“** setzt sie zurück, **„Fertig“**
  beendet das Anpassen.

| Widget | Inhalt | Für wen |
|---|---|---|
| Meine letzte Anmeldung | Zeitpunkt, Methode und IP Ihrer **vorherigen** Anmeldung, dazu fehlgeschlagene Anmeldeversuche seither | alle |
| Meine Anmeldungen | Ihre letzten An- und Abmeldungen | alle |
| Meine letzten Änderungen | Was Sie zuletzt geändert haben | alle |
| Meine Aufgaben | offene Aufgaben, die nächste Frist zuerst (höchstens 10), Anzahl im Kopf; siehe [4.21](#421-meine-aufgaben) | alle |
| Änderungen an meinem Konto | Was andere an Ihrem Konto geändert haben, z. B. Ihre Rollen | alle |
| Auswertungen | je angeheftete Auswertung eine eigene Kachel (siehe [4.9](#49-auswertungen)); Diagramme und Kennzahlen zunächst halb breit, Tabellen und Zeitstrahlen voll | alle mit Recht „Auswertungen: anzeigen“ |
| Anmeldeaktivität | Anmeldungen der letzten 7 Tage, Fehlversuche, angemeldete Benutzer | Admins |
| Benutzerübersicht | aktive, inaktive Benutzer, Benutzer ohne Rolle, mit SSO | Admins |
| Identity-Provider-Status | Zustand der Single-Sign-On-Anbindungen, ablaufende Zertifikate | Admins |
| Geplante Aufgaben | Ampel (alles in Ordnung, fehlgeschlagene Aufgaben, Scheduler läuft nicht, hängende oder fehlgeschlagene Arbeiten) und die letzten Läufe | Admins |
| Letzte Änderungen (systemweit) | die jüngsten Einträge im Änderungsprotokoll | Admins |

> **Sicherheitstipp:** Zeigt „Meine letzte Anmeldung“ einen Zeitpunkt, an dem Sie sich nicht angemeldet haben,
> oder fehlgeschlagene Versuche, informieren Sie bitte die Administration.

---

### Apps umschalten

Arbeiten Sie mit mehreren **Apps** (Fachanwendungen, z. B. „Shop“ und „Lager“), steht links neben der Suche ein
**Umschalter** mit dem Namen der aktuellen App. Er listet die Apps, zu denen Sie Zugang haben; ein Klick wechselt die
App und öffnet ihr Dashboard. Die Wahl bleibt auch nach dem Abmelden erhalten.

Die aktuelle App bestimmt, was Sie sehen: die Menüs dieser App (dazu Dashboard, Meine Aufgaben, Dokumentation, Auswertungen und – je
nach Rechten – die Administration), die Anordnung des Dashboards, die Auswertungen und unter **Dokumentation** das
Handbuch der App, sofern es eines gibt. Öffnen Sie über einen Link oder ein Lesezeichen eine Tabelle oder Auswertung
einer anderen App, wechselt SAFT von selbst dorthin. Mit Zugang zu nur einer App erscheint kein Umschalter. Eine von der Administration deaktivierte App wird nicht angeboten.

## 4. Mit Daten arbeiten

### 4.1 Die Tabellenansicht

Öffnen Sie im Menü unter **Daten** eine Tabelle, z. B. **Kunden**.

![Tabellenansicht](images/de/03-data-table.png)

1. **Suche** – durchsucht die Felder, die als „durchsuchbar“ eingerichtet sind.
2. **Filter** – für jede Spalte gibt es einen passenden Filter:
   - Text: „enthält …“
   - Zahl und Datum: ein Vergleich und die Eingabe dazu. Vorgabe ist **„zwischen“** mit *von* und *bis*, beide
     eingeschlossen; eine Seite darf leer bleiben. Weiter gibt es *gleich*, *grösser als*, *mindestens*, *kleiner als* und
     *höchstens*, bei Zahlen auch *ungleich* (zählt leere Werte mit).
   - Datum zusätzlich mit Zeiträumen ab heute: *heute*, *bis heute*, *ab heute*, *diese/letzte/nächste Woche* (Montag bis
     Sonntag), *Monat*, *Jahr*, *letzte/nächste N Tage*. Sie gelten bei jedem Öffnen neu, auch wenn SAFT sich den
     Filter gemerkt hat. Bei Datum und Uhrzeit zählt immer der ganze Tag.
   - Ja/Nein, Auswahllisten und Verknüpfungen: Auswahl aus einer Liste
   - Benutzer: Auswahl aus allen Benutzern, dazu **„(ich)“** für die angemeldete Person – auch bei **Angelegt von** und **Geändert von**. Ein gelöschter Benutzer erscheint als „gelöschter Benutzer (#5)“.
   - **Leer oder gefüllt:** bei Text die Auswahl *alle · nur leere · nur gefüllte* neben der Eingabe, bei Zahl und
     Datum die Vergleiche *ist leer* und *ist nicht leer*; bei Auswahllisten und Verknüpfungen die Einträge „(leer)“ und „(gefüllt)“ zuoberst in der Liste, bei Ja/Nein
     „(leer)“. So finden Sie z. B. Rechnungen ohne Nummer. Leer ist ein Feld ohne Wert, bei Text auch ein leerer
     Text; `0` gilt als gefüllt. Pflichtfelder sind nie leer und haben die Auswahl nicht.
   - „Gelöschte Datensätze“: nur für Benutzer mit Löschrecht

   Der Filterdialog zeigt die Felder in zwei Spalten, die Bezeichnung links neben der Eingabe; am Ende steht
   eingeklappt der Abschnitt **Angelegt und geändert**. Jeder gesetzte Filter erscheint als Kärtchen über der Tabelle
   (z. B. „Nummer: leer“ oder „Menge grösser als „10““) und lässt sich dort einzeln entfernen.

3. **Sortieren** – Klick auf einen Spaltenkopf sortiert auf- bzw. absteigend. Jede Spalte ist sortierbar.
   Auswahllisten sortieren nach dem gespeicherten Wert, nicht nach der angezeigten Bezeichnung. Leere Werte stehen
   auf- wie absteigend am Ende, wie in den Auswertungen.
4. **Bearbeiten, Löschen, …** – am Ende der Zeile (siehe [4.2](#42-datensätze-ansehen-anlegen-bearbeiten-löschen)); auf
   dem Smartphone **Details**.

Unten wählen Sie, wie viele Datensätze pro Seite angezeigt werden (10, 25, 50 oder 100), und blättern mit
Seitenzahlen und Pfeilen zwischen den Seiten (auf schmalen Bildschirmen mit „Vorherige“ und „Nächste“). Datumswerte und Zahlen folgen der gewählten Sprache: auf Deutsch z. B. `01.02.2026 14:30` und
`1.234,50`, auf Englisch `01/02/2026 14:30` und `1,234.50`, auf Französisch und Italienisch `01/02/2026 14:30`. Mit
dem Zahlenformat **Schweiz** (siehe [Kapitel 3](#3-oberfläche-und-dashboard)) erscheinen Zahlen als `1'234.50`.

**Testdaten:** Steht über der Tabelle „Enthält N Testdatensätze aus „App gestalten““, hat jemand die Tabelle mit
erfundenen Datensätzen gefüllt, um Auswertungen, Vorlagen und Läufe auszuprobieren. Ein solcher Datensatz trägt den
Hinweis „Testdatensatz aus „App gestalten““. Testdaten sind keine echten Daten; wer die App gestaltet, entfernt sie
wieder. Verweisen Sie mit echten Datensätzen nicht auf sie.

**Eingeschränkte Ansicht:** Steht über der Tabelle „Eingeschränkte Ansicht (Rolle …)“, sehen Sie nur die Datensätze,
die Ihre Rolle sehen darf – zum Beispiel nur Ihre eigenen Kurse oder nur Kunden Ihrer Region. Das ist kein Fehler:
Anzahl, Seiten, Detailtabellen, Export, Auswertungen und Dokumente zeigen dieselbe Auswahl. Der Hinweis nennt die
Rolle, deren Bedingung gilt; welche Datensätze dazugehören, legt die Administration fest. Fehlt ein Datensatz, den Sie
brauchen, wenden Sie sich an sie.
Bearbeiten, löschen und wiederherstellen können Sie nur Datensätze, die Ihre Rolle bearbeiten darf, und ein neuer oder
geänderter Datensatz muss danach weiter dazugehören: Wer z. B. nur Kunden seiner Region bearbeitet, kann einem Kunden
keine andere Region geben („Nach dieser Änderung dürften Sie den Datensatz nicht mehr bearbeiten“). Solche Übergaben
macht die Administration oder eine Rolle ohne Einschränkung. Die Schaltflächen **Bearbeiten**, **Löschen** und
**Wiederherstellen** stehen nur bei Datensätzen, die Sie bearbeiten bzw. löschen dürfen; die übrigen können Sie
ansehen. Die Administration kann das Ändern enger fassen als das Sehen – z. B. alle Kurse sehen, aber nur Einzelkurse
ändern.

**Breite:** Eine Tabelle ist so breit wie ihre Spalten. Bei wenigen Spalten bleibt rechts daneben Platz frei, und die Schaltflächen der Zeile stehen direkt neben der letzten Spalte. Passen die Spalten nicht ins Fenster, ist die Tabelle so breit wie
das Fenster und lässt sich waagrecht scrollen. Kurzanzeigen und Detailtabellen der Master-Detail-Ansicht verhalten
sich genauso.

> **Welche Spalten sehe ich?** Die Vorgabe legt der Menüeintrag fest, über den Sie die Tabelle geöffnet haben. Es
> kann daher z. B. „Bestellungen“ und „Bestellungen (kurz)“ mit unterschiedlichen Spalten geben. **Pflichtfelder**
> werden immer angezeigt.
>
> Über das **Spalten-Symbol** rechts neben dem Filter blenden Sie weitere Felder ein oder vorgegebene aus und
> bestätigen mit „Spalten anwenden“. SAFT merkt sich Ihre Auswahl **dauerhaft für Sie persönlich** – je Tabelle und
> Menüeintrag, auch nach dem Abmelden und auf einem anderen Rechner. Die **Reihenfolge** ändern Sie im selben Menü durch Ziehen am Griff einer Spalte; auch sie bleibt gespeichert.
> „Zurücksetzen“ stellt die Vorgabe wieder her. Spalten-Symbol und Reihenfolge gibt es auch in den Detailtabellen der
> Master-Detail-Ansicht, das Spalten-Symbol zudem in den Listen der Administration.
>
> **Spalten fixieren:** Mit **„Fixieren bis Spalte“** unten im Spaltenmenü bleiben die ersten ein bis drei Spalten beim
> waagrechten Scrollen stehen, zum Beispiel Nummer und Bezeichnung. Wählen Sie die letzte Spalte, die stehen bleiben
> soll, und bestätigen Sie mit „Spalten anwenden“. Gezählt wird von links; ändern Sie später die Reihenfolge, stehen
> die neuen ersten Spalten fest. Auch diese Wahl gilt nur für Sie, je Tabelle und Menüeintrag und je Detailtabelle. Damit
> genug Platz zum Scrollen bleibt, belegen fixierte Spalten höchstens etwa 60 % der Breite, auf dem Smartphone
> bleibt höchstens eine stehen. In einem breiteren Fenster gilt wieder Ihre ganze Wahl. Der Export ändert sich nicht.
>
> **Angelegt und geändert:** Am Ende des Spaltenmenüs stehen in jeder Tabelle die Spalten **Angelegt am**,
> **Geändert am**, **Angelegt von** und **Geändert von** – zunächst ausgeblendet. Nach den beiden Daten lässt sich
> sortieren, die Personen erscheinen mit Namen (nicht sortierbar). Im Filter wählen Sie dafür einen Zeitraum bzw. eine
> Person. Angebundene Tabellen haben diese Spalten nicht.
>
> Im Filterdialog stehen diese vier Filter im Abschnitt **Angelegt und geändert** am Ende; bei den Personen findet
> „(leer)“ Datensätze ohne Person, z. B. aus einem Import. In Auswertungen gibt es dieselben Angaben als Felder
> (Abschnitt 4.9).

**Filter, Suche, Sortierung und Zeilen pro Seite** merkt sich SAFT in den Datenansichten ebenfalls **dauerhaft für
Sie persönlich** – je Tabelle und Menüeintrag, auch nach dem Abmelden. Öffnen Sie also eine Tabelle wieder, sehen
Sie sie so, wie Sie sie verlassen haben. Weicht die Ansicht von der Vorgabe ab, erscheint über der Tabelle der Knopf
**Ansicht zurücksetzen**: Er stellt Filter, Suche, Sortierung, Zeilen pro Seite, Spaltenauswahl und fixierte Spalten
wieder auf die Vorgabe. In den Listen der Administration gelten Filter, Suche und Sortierung nur bis zum Abmelden. **Zahlen** stehen
in allen Tabellen rechtsbündig.

**Link mit Auswahl:** Ein Link kann eine Tabelle mit einer Bedingung öffnen, z. B. aus einer Nachricht oder später
aus dem Assistenten – etwa alle Gruppenkurse mit freien Plätzen. Die Bedingung ist eine Formel wie bei berechneten
Feldern, z. B. `kursart.form = 'Gruppe' and freie_plaetze > 0` oder `offen > 0 and faellig_am < add_days(today(), -30)`.
Über der Tabelle steht dann das Kärtchen „Auswahl: …“ mit der Bedingung. Sie sehen nur Datensätze, die Sie ohnehin
sehen dürfen; auch Pfade wie `kunde.region` und `exists(…)` zählen nur Datensätze, die Sie sehen dürfen.
`notexists(…)` wählt Datensätze ohne passenden Kind-Datensatz, z. B. `notexists(anmeldungen, status = 'aktiv')` für
Schülerinnen und Schüler ohne aktive Anmeldung; `isblank(beleg)` wählt bei einem Dateifeld Datensätze ohne angehängte
Datei. Text und Werte
von Auswahllisten vergleicht die Auswahl ohne Unterscheidung von Gross- und Kleinschreibung. Diese Ansicht wird nicht
gespeichert: Das ✕ am Kärtchen führt zurück zu Ihrer gespeicherten Ansicht. Lässt sich die Bedingung nicht öffnen
(z. B. ein unbekanntes Feld), meldet SAFT den Grund. Rechnet die Bedingung mit Feldern (z. B. `preis * 2 > budget`)
oder nutzt sie Funktionen wie `days_between()`, lässt sie sich nicht als Filter zeigen; die Meldung nennt den Teil und,
wo es eine gibt, eine Schreibweise, die geht. In beiden Fällen sehen Sie Ihre gespeicherte Ansicht.

### 4.2 Datensätze ansehen, anlegen, bearbeiten, löschen

Ein Klick auf eine Zeile wählt den Datensatz aus (siehe [4.3](#43-verknüpfte-tabellen-die-master-detail-ansicht)).
Bearbeitet wird über die Schaltflächen am Ende der Zeile – je nach Bildschirmbreite unterschiedlich:

**Am Desktop** (ab etwa Tablet-Breite) stehen dort Symbole; der Tooltip nennt die Funktion:

| Symbol | Funktion |
|---|---|
| **Ansehen** (Lupe) | Das Formular mit allen Feldern, gesperrt – auch berechnete Felder. |
| **Bearbeiten** (Stift) | Öffnet das Eingabeformular als Fenster; **Speichern** bzw. **Abbrechen** führt direkt zurück zur Tabelle. |
| **Kopieren** (zwei Blätter) | Öffnet „Neuer Datensatz“ mit allen Werten des Originals; eindeutige Felder (z. B. Artikelnummer) bleiben leer, berechnete werden neu gerechnet. Dateien und Bilder werden beim Speichern als eigene Kopien angelegt. Gehören Datensätze dazu (z. B. die Positionen einer Bestellung), stehen sie oben unter **Mitkopieren** als vorgewähltes Häkchen – zum Abwählen. Braucht das Recht zum Anlegen. |
| **Verlauf** (Uhr) | Wer wann was geändert hat, je Feld eine Zeile (z. B. „Status: Neu → Versendet“). Mit dem Pfeil zurück bei einem Eintrag „geändert“ machen Sie diese Änderung rückgängig (siehe unten). |
| **Löschen** (Papierkorb) | Löscht nach einer Nachfrage mit **Ja** oder **Nein**. |
| **Wiederherstellen** | Bei gelöschten Datensätzen statt „Bearbeiten“ und „Löschen“. |
| Plugin-Symbole | Funktionen aus Plugins, z. B. *Lager-Tafel*; der Tooltip nennt auch das Plugin. |

Ohne Bearbeitungsrecht fehlen „Bearbeiten“ und „Löschen“.

**Auf dem Smartphone** öffnen Sie den Datensatz über **„Details“** in einem Fenster, das von rechts einfährt:

![Details-Fenster](images/de/05-details-popup.png)

Das Fenster zeigt alle Felder des Datensatzes in einer Liste – je Feld Name und daneben der Wert (ebenso die
Vorschau verknüpfter Datensätze). „Wiederherstellen“ erscheint nur bei gelöschten Datensätzen.
Unten finden Sie (1):

| Schaltfläche | Funktion |
|---|---|
| **Bearbeiten** | Öffnet das Eingabeformular. Änderungen werden nach dem Speichern sofort übernommen. Bei gelöschten Datensätzen nicht verfügbar. Manche Menüeinträge zeigen ein eigenes Formular mit nur einem Teil der Felder; Felder mit Schloss sind in dieser Ansicht nur lesbar (die Verwaltung legt das im Menü fest). |
| **Kopieren** | Legt einen neuen Datensatz mit den Werten dieses Datensatzes an (wie in der Tabelle). |
| **Verlauf** | Zeigt, wer wann was geändert hat: die letzten 25 Einträge, neueste oben, je Feld eine Zeile mit der Bezeichnung des Felds und den Werten wie in der Anwendung (z. B. „Status: Neu → Versendet“, „Kunde: Müller AG → Meier GmbH“, „Betrag: 120,00 → 135,50“). Verknüpfte Datensätze erscheinen mit ihrem heutigen Namen, gelöschte mit „(gelöscht)“. Sammeländerungen tragen den Vermerk „(Sammeländerung)“. **Rückgängig:** Der Pfeil zurück rechts bei einem Eintrag „geändert“ öffnet eine Bestätigung mit einer Zeile je Feld: *Feld: jetzt → zurück auf alt*. Felder, die seither nochmals geändert wurden, sind mit „Seither geändert“ vermerkt und nicht angehakt; Felder, die schon den alten Wert haben, sowie berechnete Felder, Nummernkreise, Dateien und nur lesbare Felder sind grau. **Zurücknehmen** speichert die angehakten Felder wie beim Bearbeiten, mit allen Prüfungen; der Verlauf zeigt dann „geändert (Rückgängig)“, und auch diese Rücknahme lässt sich wieder zurücknehmen. Braucht das Recht zum Bearbeiten. |
| **Löschen** | Markiert den Datensatz als gelöscht. Er verschwindet aus der Liste, bleibt aber wiederherstellbar. |
| **Wiederherstellen** | Nur bei gelöschten Datensätzen sichtbar. |
| **Schliessen** | Schliesst das Fenster ohne Änderung. |

**Neuer Datensatz:** Schaltfläche **„Neuer Datensatz“** in der Kopfzeile der jeweiligen Tabelle.

**Dateien anhängen:** Ein Feld vom Typ *Datei* nimmt Bilder, PDF oder andere Dokumente auf. Ziehen Sie die Dateien
in das Feld oder klicken Sie auf **„auswählen“**; bei mehreren Dateien lässt sich die Reihenfolge durch Ziehen ändern,
das ✕ entfernt eine Datei. Gespeichert wird erst mit **Erstellen** bzw. **Speichern**. Welche Arten und wie grosse
Dateien erlaubt sind, legt die Administration je Feld fest; andere Dateien werden schon beim Hochladen abgewiesen.
In der Liste erscheinen Bilder als kleine Vorschau und andere Dateien mit einer Büroklammer (höchstens drei, dazu
„+2“ usw.), in den Details alle. Ein Klick auf ein Bild oder PDF – oder auf
„+2“ – zeigt die Datei in einem **Vorschaufenster**: Mit den Pfeilen (auch den Pfeiltasten) blättern Sie durch alle
Dateien des Felds, oben stehen **In neuem Tab öffnen**, **Herunterladen** und **Schliessen** (auch Esc). Andere
Dateien werden direkt heruntergeladen. Dateien sieht nur, wer die Tabelle lesen darf. Der Filter **„mit Dateien“ / „ohne Dateien“** findet
Datensätze mit bzw. ohne Anhang.

Welche Schaltflächen Sie sehen, hängt von Ihren Rechten ab: Mit reinem Leserecht fehlen „Neuer Datensatz“,
„Bearbeiten“ und „Löschen“.

> **Löschen nicht möglich?** Ein Datensatz kann nicht gelöscht werden, solange andere Datensätze darauf
> verweisen – z. B. eine Bestellung, zu der noch Bestellpositionen existieren. Die Meldung nennt den Grund,
> z. B. „1 × Bestellpositionen (über „Bestellung“)“. Löschen Sie zuerst die zugeordneten Datensätze.

**Gelöschte Datensätze ansehen:** Mit Löschrecht können Sie über den Filter „Gelöschte Datensätze“ auch
gelöschte Einträge anzeigen und über **Wiederherstellen** in der Zeile (Smartphone: „Details → Wiederherstellen“) zurückholen. Gibt es inzwischen einen anderen
Datensatz mit demselben Wert in einem eindeutigen Feld, erscheint die Meldung „Datenkonflikt“, und der Datensatz
bleibt gelöscht.

> **Inzwischen geändert oder gelöscht?** Hat jemand den Datensatz geändert, während Sie ihn bearbeiten, meldet SAFT
> beim Speichern „Inzwischen geändert“ mit Name und Uhrzeit, und das Fenster bleibt mit Ihren Eingaben offen. **Neu laden**
> schliesst es und zeigt den aktuellen Stand; **Trotzdem speichern** überschreibt die fremde Änderung mit Ihren Eingaben
> (im Verlauf als bewusstes Überschreiben vermerkt). Wurde der Datensatz gelöscht, wird das Speichern abgelehnt. Dasselbe
> gilt für die Formulare der Verwaltung (Rollen, Benutzer, Menüs, Tabellen …).

> **Die App wird gerade gesichert?** Während einer Sicherung ist die App für alle nur lesbar – meist nachts, nach
> „Jetzt sichern“ auch tagsüber, einige Sekunden bis Minuten. Speichern meldet dann „Die App … wird gerade gesichert“,
> und das Fenster bleibt mit Ihren Eingaben offen; speichern Sie nach einem Moment nochmals. Lesen und Exportieren gehen
> weiter.

> **„Wiederherstellung läuft“?** Stellt der Super-Admin die Daten einer App aus einer Sicherung wieder her, ist die
> App für alle gesperrt: Ihre Tabellen zeigen „Wiederherstellung läuft“, ihre Menüeinträge fehlen, Auswertungen nennen
> den Grund. Danach ist die App wieder da, auf dem Stand der Sicherung; was Sie seither erfasst haben, tragen Sie nach.
> Im Verlauf eines Datensatzes steht dann „Wiederhergestellt aus Sicherung vom …“, und ältere Einträge lassen sich nicht
> mehr rückgängig machen.

### 4.3 Verknüpfte Tabellen: die Master-Detail-Ansicht

Tabellen sind oft miteinander verknüpft: Ein **Kunde** hat **Bestellungen**, eine Bestellung hat
**Bestellpositionen**. Die Master-Detail-Ansicht zeigt diese Zusammenhänge **auf einer Seite untereinander**:

![Master-Detail-Kaskade](images/de/04-cascade.png)

So funktioniert es:

1. **Zeile anklicken** – In der Liste (hier *Kunden*) klicken Sie auf einen Datensatz. Er wird **farbig
   hervorgehoben**.
2. **Kurzanzeige** – Darunter erscheinen die Angaben des ausgewählten Kunden – die Felder, deren Spalten in der Liste sichtbar sind (auch
   selbst eingeblendete), und die Pflichtfelder –, je Feld der Name und
   daneben der Wert, in bis zu drei Blöcken nebeneinander (Zahlen rechtsbündig, lange Texte umbrochen) …
3. **… und seine Details** – hier die Tabelle seiner **Bestellungen**. Klicken Sie dort auf eine Bestellung,
   wird auch sie hervorgehoben …
4. **… und darunter erscheinen deren Details** – hier die **Bestellpositionen**.
5. **Verknüpfte Werte** (hier die Artikelnamen) sind anklickbar und zeigen den verknüpften Datensatz in einer
   Vorschau (siehe [4.5](#45-verknüpften-datensatz-kurz-ansehen-vorschau)).

Weitere Regeln:

- **Auswahl aufheben:** Klicken Sie erneut auf die hervorgehobene Zeile.
- **Andere Zeile wählen:** Alles unterhalb wird neu aufgebaut.
- **Ausgewählten Datensatz löschen:** Die Auswahl wird aufgehoben, Kurzanzeige und Details darunter verschwinden
  sofort.
- **Bis zu vier Ebenen** werden untereinander angezeigt (Liste + drei Detailebenen).
- **Mehrere Detailtabellen auf einer Ebene** (z. B. ein Kunde hat *Bestellungen* und *Rechnungen*) erscheinen
  als **Reiter**. Die Beschriftung nennt auch die Verknüpfung, z. B. „Bestellungen (über „Kunde“)“. So bleiben auch
  zwei Verknüpfungen aus derselben Tabelle unterscheidbar. Die nächste Ebene erscheint unter dem Reiter, in dem
  Sie ausgewählt haben. Ein weiterer Reiter lädt seine Tabelle erst, wenn Sie ihn öffnen – kurz erscheint dabei
  eine Ladeanzeige. So bleibt der Klick auf einen Datensatz schnell, auch wenn er viele Detailtabellen hat.
- **Neuer Datensatz in einer Detailtabelle:** Die Verknüpfung ist automatisch gesetzt – eine neue
  Bestellposition gehört immer zur gerade ausgewählten Bestellung. Unter einem gelöschten Datensatz können keine
  neuen Datensätze angelegt werden, die Schaltfläche fehlt dort.
- **Bearbeiten** geschieht auch hier über die Schaltflächen in der jeweiligen Zeile (Smartphone: **„Details“**).
- **Lesezeichen und Links:** Ihre Auswahl steht in der Adresszeile des Browsers. Neu laden und ein
  weitergegebener Link zeigen genau dieselbe Ansicht. Auch wer die Seite verlässt und mit „Zurück“ zurückkehrt,
  findet seine Auswahl wieder. Durch einzelne Zeilenklicks geht „Zurück“ aber nicht: Die Taste führt zur
  vorherigen Seite.

### 4.4 Wie die Master-Detail-Ansicht entscheidet, was sie zeigt

![Logik der Kaskade](images/de/10-cascade-logic.svg)

- **Welche Details** unter einer Tabelle erscheinen, ist eine **Eigenschaft der Tabelle** und wird im
  Table-Designer festgelegt (siehe [Administratorhandbuch, Kapitel 4](ADMIN_GUIDE.de.md#4-table-designer)) – über Verknüpfungsfelder oder über
  [Tabellenverknüpfungen](ADMIN_GUIDE.de.md#11-tabellenverknüpfungen), auch zu Tabellen anderer Datenbanken. Deshalb sehen Sie unter einer Bestellung immer
  dieselben Bestellpositionen – **egal**, ob Sie über „Daten → Bestellungen“ oder über „Daten → Kunden“ und dann
  eine Bestellung gekommen sind.
- **Rechte gelten pro Tabelle:** Eine Detailtabelle erscheint nur, wenn Sie die Tabelle **anzeigen** dürfen.
  Haben Sie kein Leserecht auf Bestellpositionen, sehen Sie die Bestellung, aber keine Positionen darunter.
- **Gelöschte Datensätze** erscheinen in der Kaskade nur für Benutzer mit Löschrecht.
- **Sicherheit:** Die Auswahl in der Adresszeile wird bei jedem Aufruf geprüft. Passt ein Teil nicht
  zusammen (z. B. eine Bestellung, die gar nicht zum ausgewählten Kunden gehört), wird die Auswahl an dieser
  Stelle abgeschnitten – es werden nie fremde Daten angezeigt.

### 4.5 Verknüpften Datensatz kurz ansehen (Vorschau)

Verknüpfte Werte – z. B. der **Artikel** in einer Bestellposition oder der **Kunde** in einer Bestellung – sind
in Tabellen anklickbar. Ein Klick öffnet rechts ein Fenster mit allen Daten des verknüpften Datensatzes, **ohne
die aktuelle Seite zu verlassen**:

![Vorschau](images/de/06-preview.png)

- **Schliessen** führt zurück zur unveränderten Ansicht.
- **„Zu „Artikel“ wechseln“** (1) öffnet die Tabelle *Artikel* mit diesem Artikel ausgewählt – samt seinen
  Details darunter.
- Ohne Leserecht auf die verknüpfte Tabelle ist der Wert nicht anklickbar.
- Ist der verknüpfte Datensatz gelöscht, wird das im Fenster deutlich angezeigt.

**Webadressen:** Felder vom Typ *URL* sind in Listen, Details, Vorschau und Auswertungen ebenfalls anklickbar. Sie öffnen
die Adresse in einem neuen Tab; SAFT bleibt unverändert offen, auch die ausgewählte Zeile. Beim Bearbeiten öffnet das
Symbol rechts im Feld die eingegebene Adresse, solange sie gültig ist.

### 4.6 Prüfregeln bei der Eingabe

Unter manchen Feldern steht ein **Hilfetext** in kleiner Schrift, z. B. „Datum der Zahlung, nicht des Belegs“. Er
sagt, was in das Feld gehört; Ihre Administratorin oder Ihr Administrator legt ihn als Beschreibung des Felds fest.

Beim Speichern prüft die Anwendung die Eingaben anhand der Einstellungen im Table-Designer. Fehler werden am
jeweiligen Feld angezeigt:

| Prüfung | Beispiel-Meldung |
|---|---|
| Pflichtfeld | „Titel muss ausgefüllt werden.“ |
| Länge / Wertebereich | maximale Zeichenzahl, Minimum, Maximum |
| E-Mail / URL | Format wird geprüft; ein Feld vom Typ *URL* nimmt nur Webadressen mit `https://` oder `http://` an, keine Pfade auf Laufwerke und Server |
| Eindeutig | „… ist bereits vergeben“ (gelöschte Datensätze zählen nicht) |
| Auswahlliste | nur die vorgegebenen Werte |
| Verknüpfung | nur vorhandene, nicht gelöschte Datensätze |
| Benutzer | nur aktive Benutzer mit einer Rolle der App oder Sie selbst; ein schon gespeicherter anderer Wert darf bleiben |
| Datei | nur erlaubte Dateiarten, höchstens die eingestellte Grösse und Anzahl |

### 4.7 Daten exportieren

Über **„Exportieren“** oben in einer Liste speichern Sie die aktuelle Ansicht als Datei auf Ihrem Rechner:
**Excel (.xlsx)** oder **CSV (.csv)**. Die Schaltfläche erscheint, wenn der Export für die Tabelle freigegeben ist
(siehe [Administratorhandbuch, Kapitel 4](ADMIN_GUIDE.de.md#4-table-designer)) und Ihre Rolle das Recht **Exportieren** hat (siehe [Administratorhandbuch, Kapitel 2](ADMIN_GUIDE.de.md#2-rollen-und-rechte)).

Die Datei enthält, was die Liste gerade zeigt:

- **Datensätze:** alle Treffer über alle Seiten, mit aktuellem Filter, aktueller Suche und Sortierung. In einer
  Detailtabelle sind das nur die Datensätze zum ausgewählten Eintrag.
- **Spalten:** die gerade sichtbaren Spalten, also auch Ihre eigene Spaltenauswahl, samt eingeblendeten Spalten
  „Angelegt am/von“ und „Geändert am/von“ (Personen mit Namen).
- **Werte:** wie angezeigt, also z. B. die Bezeichnung einer Auswahlliste und „Ja“ oder „Nein“. Lange Texte stehen
  dagegen vollständig in der Datei.

| Format | Besonderheiten |
|---|---|
| **Excel** | Zahlen und Datumswerte sind echte Werte, mit denen Sie rechnen können. Eine Excel-Zelle fasst höchstens 32.767 Zeichen, längere Texte werden dort abgeschnitten. Zahlen mit mehr als 15 Stellen stehen als Text in der Zelle, damit keine Stelle verloren geht. |
| **CSV** | In der Schreibweise der gewählten Sprache: auf Deutsch mit Semikolon getrennt (`1234,50`, `01.02.2026`), auf Englisch mit Komma (`1234.50`, `01/02/2026`), auf Französisch und Italienisch mit Semikolon (`1234,50`, `01/02/2026`). So öffnet ein Excel in derselben Sprache die Datei direkt in Spalten. Texte, die mit `=`, `+`, `-` oder `@` beginnen, erhalten zum Schutz vor eingeschleusten Formeln ein vorangestelltes `'`. |

Der Export läuft als **Arbeit** (siehe [Meine Arbeiten](#3-oberfläche-und-dashboard)): Kleine Listen kommen wie
gewohnt sofort als Download. Dauert es länger als einige Sekunden, führt SAFT Sie auf die Seite der Arbeit mit
Fortschrittsbalken; am Ende steht die Datei dort unter **Ergebnis herunterladen** bereit und bleibt 24 Stunden
verfügbar – auch unter **Meine Arbeiten**, wenn Sie die Seite zwischenzeitlich verlassen. Als Richtwert schafft SAFT
einige hundert Zeilen pro Sekunde. Pro Export sind standardmässig höchstens 500'000 Datensätze möglich (die
Administration kann die Grenze ändern oder aufheben); bei mehr Treffern erscheint ein Hinweis, und es wird keine Datei
erstellt – schränken Sie die Auswahl dann mit Filter oder Suche ein.

**Nur ausgewählte Datensätze:** Setzen Sie die Häkchen am Zeilenanfang (auch über alle Seiten mit **„Alle N
Datensätze auswählen“**, einzelne lassen sich danach wieder abwählen) und wählen Sie in der Leiste über der Tabelle
**„Auswahl exportieren“**. Die Datei enthält dann nur die ausgewählten Datensätze, die der Filter zeigt, in der
Sortierung der Liste und mit denselben Spalten und Formaten wie oben; es gilt dieselbe Grenze. Das geht auch in
Detailtabellen und bei angebundenen Tabellen. Die Häkchen erscheinen, sobald Sie exportieren dürfen, auch ohne das Recht
*Bearbeiten*.

> **Datenschutz:** Jeder Export wird im Änderungsprotokoll festgehalten. Die exportierte Datei selbst unterliegt
> danach aber keiner Rechteprüfung mehr. Gehen Sie entsprechend sorgfältig mit ihr um.

### 4.8 Daten importieren

Über **„Importieren“** oben in einer Liste legen Sie neue Datensätze aus einer Datei an – zum Beispiel eine leere
Vorlage herunterladen, ausserhalb von SAFT befüllen und wieder einlesen. Die Schaltfläche erscheint, wenn der Import für
die Tabelle freigegeben ist (siehe [Administratorhandbuch, Kapitel 4](ADMIN_GUIDE.de.md#4-table-designer)) und Ihre
Rolle die Rechte **Anlegen** und **Importieren** hat.

- **Vorlage herunterladen:** eine leere Excel-Datei mit allen Feldern, die sich befüllen lassen; Pflichtfelder sind mit
  `*` markiert. Auch ein Export der Tabelle eignet sich als Vorlage.
- **Datei importieren …:** Excel (.xlsx) oder CSV, höchstens 20 MB und 100'000 Zeilen. In der ersten Zeile stehen die
  Spaltenüberschriften – die Bezeichnung des Felds in einer der aktiven Sprachen oder sein technischer Name. Spalten ohne
  passendes Feld, z. B. berechnete Felder aus einem Export, werden übergangen und genannt. Zeigt der Menüeintrag ein
  eigenes Formular, enthält die Vorlage nur dessen änderbare Felder; Spalten anderer Felder werden ebenso übergangen.
- **Prüfung:** SAFT prüft die Datei wie beim Erfassen von Hand: Pflichtfelder, Länge, Wertebereich, E-Mail/URL,
  eindeutige Werte (auch innerhalb der Datei) und die Regeln der Tabelle. Bis 2'000 Zeilen geschieht das sofort im
  Dialog: Ist etwas nicht in Ordnung, erscheint eine Liste mit Zeile, Spalte und Grund, und es wird **nichts**
  angelegt; sonst nennt der zweite Schritt die Zahl der neuen Datensätze. Grössere Dateien prüft SAFT erst beim
  Import vollständig; der zweite Schritt sagt das. Erst **Importieren** legt die Datensätze an.
- **Als Arbeit:** Der Import läuft als [Arbeit](#3-oberfläche-und-dashboard) in zwei Phasen – erst **Prüfen**, dann
  **Einspielen** –, der Fortschritt nennt beide. Kleine Dateien sind sofort fertig, und die Meldung nennt die Zahl der
  Datensätze. Bei grossen führt SAFT Sie auf die Seite der Arbeit; rechnen Sie mit einigen Minuten je zehntausend
  Zeilen, weil jeder Datensatz wie von Hand erfasst wird. Findet die Prüfung Fehler, endet die Arbeit als
  fehlgeschlagen mit der Fehlerliste, und es ist nichts angelegt. Auch **Abbrechen** oder ein Fehler beim Einspielen
  nehmen alle bis dahin angelegten Datensätze wieder zurück – es gilt immer alles oder nichts.
- **Werte** dürfen so geschrieben sein, wie der Export sie liefert: Auswahllisten mit Bezeichnung oder gespeichertem
  Wert, Ja/Nein (auch Yes/No, Oui/Non, Sì/No, 1/0), Verknüpfungen mit dem angezeigten Namen (z. B. „ACME AG“) oder der
  Nummer, Datum als 31.12.2026, 31/12/2026 oder 2026-12-31, Zahlen als 1234,50, 1234.50 oder 1'234.50.
- **Benutzer-Felder** mit der E-Mail oder dem Namen der Person (wie im Export), Gross- und Kleinschreibung egal. In
  Frage kommen die Personen, die auch das Formular anbietet: aktive Benutzer mit einer Rolle der App und Sie selbst.
  Passt ein Name auf mehrere Personen, geben Sie die E-Mail an; eine Person ohne Rolle der App wird als Fehler mit
  Zeile gemeldet. Ist das Feld leer und „Mit der anlegenden Person vorbelegen“ eingeschaltet, setzt SAFT Sie ein.
- **Dateifelder** stehen nicht in der Vorlage und bleiben beim Import leer, auch wenn sie Pflichtfelder sind; der
  Dialog weist darauf hin.
- **Nur neue Datensätze:** Vorhandene Datensätze werden nie geändert. Ein unverändert wieder eingelesener Export meldet
  deshalb bei eindeutigen Feldern „bereits vergeben“.
- Vorgaben (fortlaufende Nummern, Übernehmen aus) und berechnete Felder werden wie beim Erfassen gesetzt. Im
  Änderungsprotokoll steht ein Eintrag „importiert“ mit Datei und Anzahl.

### 4.9 Auswertungen

**Auswertungen** im Hauptmenü fasst Daten der Tabellen des Table-Designers und angebundener Tabellen (über ihren
[Datenstand](ADMIN_GUIDE.de.md#datenstände-für-auswertungen)) zusammen – als Liste, Tabelle,
Kreuztabelle, Balken-, Linien- oder Kreisdiagramm, als einzelne Kennzahl oder als Zeitstrahl (Gantt). Nötig sind die Rechte
**Auswertungen: anzeigen** (ansehen) bzw. **anlegen** (eigene erstellen).

**Der Editor** (Anlegen bzw. Bearbeiten) funktioniert wie eine Pivot-Tabelle:

| Bereich | Bedeutung |
|---|---|
| Links: Grundtabelle und Felder | Die „feinste“ Tabelle wählen, z. B. Positionen statt Bestellungen. Darunter ihre Felder und die Felder **übergeordneter** Tabellen, gegliedert nach Verknüpfung (z. B. „Bestellung › Kunde“, bis zu drei Stufen); mit Suchfeld. |
| Rechts: Spalten der Liste | Ohne Werte die **Spalten einer Liste** (ein Datensatz je Zeile); mit Werten die Felder, nach denen gruppiert wird. Datumsfelder lassen sich nach Tag, Woche, Monat, Quartal oder Jahr zusammenfassen. |
| Rechts: Spalten der Kreuztabelle | optional ein Feld, dessen Werte zu Spalten werden (**Kreuztabelle**). |
| Rechts: Werte | Berechnungen: Summe, Durchschnitt, Minimum, Maximum (Zahlen), Anzahl, Anzahl verschiedener; „Anzahl Datensätze“ ohne Feld; **＋ Berechneter Wert** mit eigener Formel und **＋ Kennzahl aus Werten** (siehe unten). |
| Rechts: Filter | Bedingung und Wert im Dialog, passend zum Feldtyp; bei Datumsfeldern auch Zeiträume ab dem Tag der Ausführung: „heute“, „bis heute“, „ab heute“, „diese/letzte/nächste Woche“ (Montag bis Sonntag), „dieser/letzter/nächster Monat“, „dieses/letztes/nächstes Jahr“, „letzte N Tage“, „nächste N Tage“. Eine gespeicherte Auswertung „bis heute“ zeigt morgen auch die Daten von morgen. |
| Rechts: Sortierung | eine oder mehrere **Sortierstufen**, z. B. „Status, dann Priorität absteigend, dann Start“: **＋ Sortierstufe hinzufügen** wählt eine Spalte der Auswertung, daneben die Richtung (auf- oder absteigend); die Reihenfolge der Stufen ändern Sie am Griff, ✕ entfernt eine Stufe. Ohne Stufe gilt die Vorgabe (gruppiert nach den Zeilen, eine Liste in der Reihenfolge der Erfassung). Wird ein Feld aus Zeilen oder Werten entfernt oder verschoben, fällt die Sortierung weg. Leere Werte stehen auf- wie absteigend am Ende, auf jeder Datenbank gleich. |
| Mitte: Vorschau | rechnet nach jeder Änderung neu (höchstens 100 Zeilen). Darüber die Darstellung (Tabelle, Kreuztabelle, Balken, Linie, Kreis, Kennzahl, Zeitstrahl); nicht passende sind gesperrt, der Tooltip nennt den Grund. Ein Klick auf eine Spaltenüberschrift sortiert nach dieser Spalte (aufsteigend, absteigend, keine); Umschalt+Klick fügt sie als weitere Sortierstufe hinzu. Bei mehreren Stufen steht ihre Nummer am Pfeil. |

**Angelegt und geändert:** Am Ende der Feldliste jeder Tabelle stehen **Angelegt am**, **Geändert am**, **Angelegt
von** und **Geändert von** (nicht bei angebundenen Tabellen und nicht bei Tabellen anderer Apps). Die beiden Daten
verhalten sich wie Datumsfelder. Die Personen erscheinen mit Namen; sie lassen sich als Spalte, zum Gruppieren und als
Anzahl verwenden, und eine gruppierte Auswertung ist nach dem Namen sortiert. In einer Liste lässt sich nach einer
Person nicht sortieren. Als Filter gibt es bestimmte Personen, *ist leer*, *ist nicht leer* und **„bin ich“**: die
Person, die die Auswertung gerade ausführt. So zeigt eine freigegebene Auswertung „Meine Aufträge“ jeder Person ihre
eigenen. **Benutzer-Felder** (z. B. *Verantwortlich*) verhalten sich genauso.

**Werte aus Kind-Datensätzen:** Eine Liste zeigt je Datensatz auch die Werte der Datensätze, die auf ihn zeigen – z. B.
je Vorhaben alle beteiligten Organisationseinheiten in einer Zelle („FIN, BAU“). Unter der Feldliste stehen dafür die
eingeklappten Abschnitte **Listen aus Kind-Datensätzen**, je Kind-Tabelle einer, z. B. „Liste aus Vorhaben-OE (über
„Vorhaben“)“; ein Klick klappt ihn auf, bei einer Suche sind passende Abschnitte offen. Darin stehen die Felder der
Kind-Tabelle und ihrer übergeordneten Tabellen (z. B. „Vorhaben-OE › Organisationseinheit › Kürzel“). Ein solches Feld
(Zeichen ≡) geht nur als **Spalte einer Liste** – nicht in Werte, Spalten der Kreuztabelle, Filter, Formeln oder den
Zeitstrahl; in einer gruppierten Auswertung sind die Abschnitte gesperrt. Die Zelle nennt jeden Wert einmal, aufsteigend
und ohne leere Werte, höchstens 20, danach „… (+n)“. Gelöschte Kind-Datensätze und solche, die Sie nicht sehen dürfen,
fehlen; Datensätze ohne Kinder haben eine leere Zelle und stehen beim Sortieren nach dieser Spalte am Ende. Kind-Tabellen
sind Tabellen derselben App, keine angebundenen Tabellen. Nach Kind-Werten filtern oder gruppieren Sie, indem Sie die
Kind-Tabelle als Grundtabelle wählen (eine Zeile je Kind-Datensatz).

Felder **zieht** man aus der Liste in einen Bereich oder ordnet sie mit **＋** zu (auch per Tastatur); innerhalb und
zwischen den Bereichen lassen sie sich verschieben, ✎ ändert Bezeichnung bzw. Filter, ✕ entfernt. Über der Vorschau
steht ein **Satz, der die Auswertung beschreibt**, z. B. „Summe Betrag je Monat (Bestelldatum), aufgeteilt nach
Kategorie; nur Status ungleich „storniert““ – er erscheint auch auf der Ergebnisseite und in der Liste. Gelöschte
Datensätze zählen nie mit.

**Berechnete Werte und Spalten:** Wo ein gespeichertes Feld fehlt, rechnet eine **Formel** je Datensatz.

- **＋ Berechneter Wert** (unter „Werte“) fasst eine Formel zusammen – als Summe, Durchschnitt, Minimum oder Maximum,
  z. B. *Einkaufsvolumen* = Summe von `[Menge] × [Artikel › Einkaufspreis]`.
- **＋ Berechnete Spalte** (unter „Spalten der Liste“, nur in Listen ohne Werte) zeigt das Ergebnis je Datensatz, z. B.
  *Marge* = `[Verkaufspreis] − [Einkaufspreis]`. Die Spalte lässt sich sortieren und exportieren.
- **Formeleditor:** **Editor** über dem Formelfeld öffnet einen Dialog mit Bausteinen: die erreichbaren Zahlenfelder –
  auch Felder übergeordneter Tabellen wie „Artikel › Einkaufspreis“ –, anfangs zugeklappt; ein Klick fügt
  `[Bezeichnung]` an der Schreibmarke ein. Dazu die Rechenzeichen `+ − × ÷ ( ) ;` und die Funktionen `round(x; Stellen)`, `roundup(x; Stellen)` (aufrunden), `rounddown(x; Stellen)` (abrunden), `abs(x)`, `min(a; b)`, `max(a; b)` und `coalesce(x; Ersatz)`. Statt `×` und
  `÷` darf man `*` und `/` tippen. Zeigt die Maus auf einen Baustein, erklärt ihn der Kasten rechts; darunter steht laufend
  die Prüfung. **Übernehmen** setzt die Formel ins Feld. Felder übergeordneter Tabellen zeigen nur, was Sie sehen
  dürfen: Ist der übergeordnete Datensatz für Sie ausgeblendet, ist der Wert leer und damit auch das Ergebnis der Formel.
- **KI-Hilfe im Formeleditor:** Mit dem Recht **„KI-Assistent: Formeln“** (und eingerichteter, eingeschalteter KI) steht
  in jedem Formeleditor über der Formel die Zeile **„Beschreiben Sie, was die Formel tun soll“**, auch bei der
  Sammeländerung, in Läufen und in Regeln. Schreiben Sie in eigenen Worten, z. B. „Preis mal Menge, auf 5 Rappen
  gerundet“, und klicken Sie auf **Vorschlagen** (oder drücken Sie die Eingabetaste). Die KI schreibt die Formel in den
  Editor; darunter stehen wie immer die Prüfung, bei der Sammeländerung das Beispiel und neu **„In Worten (KI)“**, ein
  Satz, was die Formel tut. Sie sehen nur Formeln, die die Prüfung bestehen. Findet die KI kein passendes Feld, fragt
  sie nach, und Ihre Formel bleibt stehen. **Vorherige Formel** holt die Formel vor dem Vorschlag zurück, **Formel
  erklären** beschreibt eine vorhandene Formel in Worten. Die KI kennt nur die Namen und Beschreibungen der Felder,
  keine Datensätze, und sie speichert nichts: Erst **Übernehmen** setzt die Formel ins Feld. Lesen Sie den Satz in
  Worten, bevor Sie übernehmen. Jede Anfrage zählt für Ihr Tageslimit.
- **Datum:** `days_between([Start]; [Ende])` zählt die Kalendertage von Start bis Ende (negativ, wenn Ende früher ist);
  bei Datum und Uhrzeit zählt nur das Datum. Statt eines Felds geht `today()` – das heutige Datum in der Zeitzone der
  Anwendung, bei jedem Öffnen der Auswertung neu – oder ein Stichtag `'2026-12-31'`. Die Datumsfelder stehen im
  Formeleditor als eigene Gruppe, dazu die Funktionen `days_between`, `add_days`, `today` und `now`. Beispiele: *Überfällig* =
  `days_between([Termin]; today())`, *Durchschnittliche Dauer* = Durchschnitt von `days_between([Start]; [Ende])`.
  **`add_days([Datum]; n)`** ergibt ein Datum n Tage später (n darf negativ sein), z. B. *Zahlbar bis* =
  `add_days([Rechnungsdatum]; 30)`; `now()` ist Datum und Uhrzeit jetzt. Eine Spalte mit Ergebnis Datum zeigt ein Datum;
  als berechneter Wert über ein Datum gehen nur Minimum und Maximum, z. B. das späteste Zahlungsziel.
- **Filter auf diese Spalte:** Unten im Dialog einer berechneten Spalte wählen Sie eine Bedingung (gleich, ungleich,
  grösser als, mindestens, kleiner als, höchstens, zwischen, ist leer, ist nicht leer) und den Wert; die Liste zeigt dann
  nur passende Datensätze. Verglichen wird der angezeigte, gerundete Wert. Der Baustein im Aufbau nennt den Filter, z. B.
  „ƒ Überfällig · Filter auf diese Spalte: grösser als 0“. So entstehen „überfällig“ (grösser als 0) oder „fällig in 14
  Tagen“ (`days_between(today(); [Termin])` zwischen 0 und 14). Ergibt die Spalte ein Datum, wählen Sie wie bei einem
  Datumsfeld ein Datum oder einen Zeitraum, z. B. *Zahlbar bis* „bis heute“.
- **Prüfung während der Eingabe:** Rechts über dem Formelfeld steht „Formel ist gültig.“ oder der Fehler, z. B. „„Name“
  ist keine Zahl“. Ausserdem wählen Sie Bezeichnung und **Nachkommastellen** (Vorgabe 2).
- **Leere Werte:** Ist ein Feld leer, ist das Ergebnis leer – ausser mit `coalesce([Feld]; 0)`. Eine Division durch 0
  ergibt ebenfalls leer. Gerechnet wird exakt in der Datenbank.
- Im Aufbau erscheinen Formeln mit **ƒ**; ✎ öffnet den Dialog wieder. Fügen Sie zu einer Liste mit berechneter Spalte
  Werte hinzu, wird die Spalte rot markiert: Berechnete Spalten gibt es nur in Listen.
- **Tipp:** Gibt es den Wert schon als gespeichertes (z. B. berechnetes) Feld, ist dieses Feld meist die bessere Wahl,
  etwa *Einkaufswert* der Lagerbewegungen: Es hält den Preis zum Zeitpunkt der Bewegung fest.

Die Lager-Demo zeigt alle Möglichkeiten in **Artikel-Kalkulation** (berechnete Spalten), **Bewegungskennzahlen je
Artikelgruppe** (berechnete Werte) und der Kennzahl **Lagerwert gesamt**.

**Kennzahl aus Werten:** Ein berechneter Wert rechnet je Datensatz, *bevor* zusammengefasst wird. Für Verhältnisse
zusammengefasster Werte – etwa *Budget je Publikation* = Projektbudget ÷ Anzahl Publikationen des Projekts – gibt es
**＋ Kennzahl aus Werten** (unter „Werte“, sobald es einen Wert gibt). Sie rechnet je Zeile des Ergebnisses *nach* dem
Zusammenfassen:

- Bausteine im Formeleditor sind die übrigen **Werte** (z. B. „Anzahl Datensätze“) und die **gruppierten Zahlenfelder**
  unter „Spalten der Liste“ (z. B. „Projekt › Budget (CHF)“), die je Zeile genau einen Wert haben. Datumsfelder mit
  Stufe und Texte gehen nicht, ebenso wenig eine andere Kennzahl aus Werten; Datumsfunktionen gibt es hier nicht.
- Rechenzeichen, Funktionen, Prüfung während der Eingabe, Bezeichnung und Nachkommastellen wie beim berechneten Wert;
  Division durch 0 ergibt leer. Im Aufbau erscheint die Kennzahl mit **Σƒ**; sie lässt sich sortieren und exportieren
  und funktioniert auch in Kreuztabelle und Diagramm.
- **Vorsicht bei Feldern übergeordneter Tabellen:** Mit der Grundtabelle *Publikationen* steht das Projektbudget in
  jeder Publikationszeile. Gruppieren Sie danach (unter „Spalten der Liste“) oder fassen Sie es mit **Durchschnitt**
  bzw. **Maximum** zusammen – mit **Summe** zählte ein Projekt mit fünf Publikationen sein Budget fünfmal.

Beispiel in der Forschungs-Demo: **Budget je Publikation** (Grundtabelle Publikationen, Spalten Projekt und Projekt ›
Budget (CHF), Wert Anzahl Datensätze, Kennzahl `[Budget (CHF)] ÷ [Publikationen]`).

**KI-Assistent:** Ist er eingerichtet und haben Sie das Recht dazu, öffnet der Knopf **Assistent** oben rechts ein
Fenster neben dem Editor (beim Anlegen ist es schon offen). Beschreiben Sie in eigenen Worten, was Sie sehen möchten,
z. B. „Einkaufsvolumen je Lieferant 2026 als Balken“; der Vorschlag füllt den Editor daneben und lässt sich wie gewohnt
prüfen und ändern. Gespeichert wird erst mit **Speichern**. Das Fenster zeigt das Gespräch als Verlauf: Ihre Anfragen,
Rückfragen und übernommene Vorschläge. Mit einer weiteren Eingabe passen Sie den Vorschlag an („nur Eingänge“, „als
Linie“); **Rückgängig** stellt den Stand vor dem letzten Vorschlag her, **Neu beginnen** startet ein neues Gespräch.
Stellt der Assistent eine **Rückfrage**, stimmen Sie mit **Ja, so machen** zu oder mit **Antworten** bei leerem Feld;
eine andere Antwort tippen Sie ein. Gibt es mehrere sinnvolle Wege, bietet er sie als **Antwortknöpfe** unter der
Rückfrage an; ein Klick ist Ihre Antwort, ein leeres Feld gilt dann als die erste Antwort (sein Vorschlag). Bei einer gespeicherten Auswertung bleibt das Gespräch erhalten, auch nach dem
Neuladen der Seite. Auf schmalen Bildschirmen liegt das Fenster über dem Editor und schliesst sich nach einem
übernommenen Vorschlag; der Knopf **Assistent** öffnet es wieder. Den Namen der Auswertung setzt der Assistent, solange Sie ihn nicht selbst eintragen oder
ändern; **Neu beginnen** leert einen so gesetzten Namen. Der Assistent bildet auch Formeln, Kennzahlen aus Werten und Datumsfilter wie „bis heute“ oder „nächste Woche“, in Listen auch einen Filter auf eine berechnete Spalte: „überfällige Rechnungen“ ergibt die Spalte `days_between([Fällig]; today())` mit dem Filter „grösser als 0“, „Zahlungsziel 30 Tage überschritten“ die Spalte `add_days([Rechnungsdatum]; 30)` mit „bis heute“. Reicht ein Filter auf das Feld selbst (z. B. „fällig vor heute“), setzt er diesen und keine berechnete Spalte. Übermittelt werden Ihre Beschreibung und die Namen der
Tabellen und Felder der aktuellen App, die Sie auswerten dürfen, dazu freigegebene Felder anderer Apps – **nie
Datensätze**. Die Zahl der Anfragen pro Tag ist begrenzt; der
Assistent zeigt an, wie viele heute noch möglich sind.

**Teilen:** Eine Auswertung ist privat oder **geteilt**. Wer sie sieht und ausführt, entscheiden immer die
**Datenrechte der Person, die sie aufruft**: Sie braucht das Leserecht auf jede beteiligte Tabelle, auch auf
Tabellen, die nur im Filter vorkommen. Geteilte Auswertungen über Tabellen, die Sie nicht lesen dürfen, erscheinen
in Ihrer Liste nicht; ein direkter Aufruf nennt die fehlende Tabelle. Fremde Auswertungen bearbeiten nur Personen
mit **Auswertungen: bearbeiten**; **Duplizieren** legt eine eigene Kopie an.

**Im Menü:** Geteilte Auswertungen lassen sich als Menüeintrag vom Typ **Auswertung** in eine Menügruppe hängen
(siehe [Administratorhandbuch, Kapitel 3](ADMIN_GUIDE.de.md#3-menüs)).

**Zeitstrahl (Gantt):** Eine **Liste** (ohne Werte und Spalten der Kreuztabelle) lässt sich als Zeitstrahl zeigen, z. B.
Projekte, Kurse oder Ausleihen: je Datensatz ein waagrechter Balken, links die Spalten der Liste in ihrer Sortierung,
rechts die Zeitachse. Wählen Sie über der Vorschau **Zeitstrahl (Gantt)**; die Leiste **Zeitstrahl** darunter nimmt die
Felder auf, die keine Spalten der Liste sein müssen:

| Einstellung | Bedeutung |
|---|---|
| Beginn, Ende | zwei Datumsfelder (Datum oder Datum/Zeit, angezeigt tageweise); Pflicht. Beim Umschalten sind die ersten zwei Datumsfelder der Liste vorbelegt. |
| Marke | optional ein drittes Datumsfeld als Raute, z. B. ein Soll-Termin. Endet der Balken danach, ist er **überfällig** und rot umrandet. |
| Farbe nach | optional ein Auswahl-, Zahl-, Ja/Nein- oder Textfeld. Je Wert wählen Sie eine Farbe aus der Palette; Werte ohne Wahl bekommen die nächste freie Farbe. Unter dem Diagramm steht die Legende. Ohne Farbfeld haben alle Balken eine Farbe. |
| Raster (Vorgabe) | Woche, Monat oder Quartal. |
| Spalten auf dem Dashboard | welche Spalten der Liste die Kachel auf dem Dashboard neben den Balken zeigt; ohne Auswahl die erste. |

Der Ausschnitt reicht von selbst vom frühesten bis zum spätesten Datum; eine rote Linie markiert **heute**, im
Wochenraster ist das Wochenende schattiert. Auf der Ergebnisseite schalten Sie das **Raster** um und wählen mit **Ab**
einen anderen Beginn (**Ganzer Zeitraum** setzt ihn zurück); beides bleibt in der Adresse der Seite. Lücken in den Daten:
Hat ein Datensatz nur einen Beginn, läuft sein Balken offen bis heute; hat er nur ein Ende, steht dort eine Marke.
Datensätze ohne Beginn und Ende stehen unter dem Diagramm in der Liste **Ohne Termine**, solche mit einem Ende vor dem
Beginn dort mit dem Hinweis **Termine prüfen**. Ein Klick auf einen Balken öffnet den Datensatz. Gedruckt wird über den
Browser; Excel und CSV enthalten die Spalten der Liste.

**Zum Datensatz:** In einer Liste öffnet ein Klick auf eine Zeile (oder auf den Link in der ersten Spalte) den
Datensatz der Grundtabelle – auf der Ergebnisseite und in der Kachel, nicht in der Vorschau des Editors. Gruppierte
Tabellen und Auswertungen über angebundene Tabellen haben keinen solchen Link.

**Exportieren:** Auf der Ergebnisseite unter **Exportieren** als Excel oder CSV – so, wie die Seite die Auswertung
zeigt (Liste, gruppierte Tabelle oder Kreuztabelle), ohne die Grenze der Vorschau. In Excel bleiben Zahlen und Datum
Zahlen und Datum; CSV verwendet Trenn- und Dezimalzeichen der Sprache. Jeder Export steht im Änderungsprotokoll.

**Auf mein Dashboard:** heftet die Auswertung als **eigene Kachel** an Ihr persönliches Dashboard (Diagramme und
Kennzahlen vollständig, Tabellen und Zeitstrahlen mit den ersten zehn Zeilen). Diagramme und Kennzahlen stehen zunächst in einer der
beiden Spalten, Tabellen und Zeitstrahlen in voller Breite; mit „Dashboard anpassen“ ziehen Sie eine Kachel in den breiten Bereich
oder zurück (siehe [Kapitel 3](#3-oberfläche-und-dashboard)). Derselbe Knopf entfernt sie wieder. Auch dort gelten
Ihre Datenrechte.

**Liste der Auswertungen:** Die Spalte **Darstellung** zeigt Tabelle, Kreuztabelle, Balken, Linie, Kreis,
Kennzahl oder Zeitstrahl mit Symbol. Die Suche findet Namen und Beschreibungen; Filter grenzen nach **Darstellung**, **Grundtabelle**,
**Erstellt von**, **Geteilt** und **Geändert** (von–bis) ein, **Nur meine** zeigt die eigenen.

> **Gut zu wissen:** Ändert sich das Datenmodell (Feld deaktiviert oder gelöscht), zeigt die Auswertung statt
> eines Ergebnisses, welches Feld fehlt. Umbenennen schadet nicht – Auswertungen verweisen auf das Feld selbst,
> nicht auf seinen Namen.

**Angebundene Tabellen** (Table-Connector) werden nicht live abgefragt, sondern über ihren **Datenstand** – eine
Kopie in SAFTs Datenbank (siehe [Administratorhandbuch, Kapitel 10](ADMIN_GUIDE.de.md#datenstände-für-auswertungen)).

Die Auswahl der Grundtabelle hat oben ein **Suchfeld** (Bezeichnung, technischer Name, Verbindung) und zeigt je
Tabelle ein Symbol: Datenbank = SAFT-Tabelle, graue Wolke = angebunden ohne Datenstand, grüne Wolke = angebunden mit
Datenstand (mit Datum). Wählen Sie eine angebundene Tabelle, erzeugt SAFT fehlende Datenstände sofort – für sie und
für die über Verknüpfungen erreichbaren angebundenen Tabellen, die Sie lesen dürfen. Dafür genügt das **Leserecht**
auf die Tabelle. Ist ein Stand älter als einen Tag (`REPORTS_SNAPSHOT_STALE_HOURS`, Vorgabe 24), fragt ein Dialog:
**Neuen Stand erzeugen** oder **Vorhandenen verwenden**.

Ist eine Grundtabelle gewählt, sind nur noch Tabellen wählbar, die mit ihr **über Verknüpfungen verbunden** sind
(in beide Richtungen, über beliebig viele Stufen); die übrigen stehen ausgegraut unter „Nicht verknüpft mit …“. Für
eine nicht verknüpfte Tabelle zuerst **Auswahl aufheben** (oberster Eintrag der Liste). Hat die Auswertung schon
Felder, fragt SAFT vor dem Wechsel bzw. Aufheben, denn Zeilen, Spalten, Werte und Filter werden dabei geleert.

Das Ergebnis nennt unter der Tabelle den verwendeten Stand, z. B. „Datenstand: Personen (Forschung) vom
04.12.2026 09:30“. Es gilt immer der **neueste vollständige** Stand; wird er gelöscht, rechnet die Auswertung
automatisch mit dem vorherigen. Verknüpfungen zwischen angebundenen Tabellen derselben Verbindung lassen sich wie
gewohnt nutzen. **Zwischen Quellen** – SAFT-Tabelle mit angebundener Tabelle oder Tabellen verschiedener Verbindungen –
verbinden [Tabellenverknüpfungen](ADMIN_GUIDE.de.md#11-tabellenverknüpfungen); ihre Felder erscheinen im Feldbaum
unter der Bezeichnung der Verknüpfung, z. B. „Kontakte › Person (Forschung) › Nachname“.

### 4.10 Dokumente erstellen

Gibt es für eine Tabelle eine **Dokumentvorlage** (z. B. „Rechnung“ für Belege), erscheint in der Zeile eines Datensatzes
das Symbol **„Dokument erstellen“** (Pfeil nach unten); auf dem Smartphone steht es im Details-Fenster. Es erscheint nur,
wenn Ihre Rolle das Recht *Dokumente: erzeugen* hat.

1. Symbol anklicken. Gibt es mehrere Vorlagen, wählen Sie die **Vorlage**.
2. **„Im Feld … ablegen“** (vorgewählt) legt das PDF zusätzlich beim Datensatz ab, z. B. in den Belegdateien. Der
   Schalter erscheint nur, wenn die Vorlage ein Ablagefeld hat und Sie den Datensatz bearbeiten dürfen.
3. **Erstellen** lädt das PDF herunter.

Das PDF steht auf dem Briefpapier Ihrer Organisation, mit Adressfeld für Fensterkuverts und Seitenzahlen. Zahlen, Daten
und Auswahlwerte erscheinen in der Sprache der Vorlage bzw. des Datensatzes; ob Zahlen in Schweizer Schreibweise
(1'234.50) oder wie in der Sprache (1.234,50) stehen, legt die Administration in den Globalen Einstellungen (Reiter Sprachen) fest.

**Abgelegte Dokumente** sind schreibgeschützt: Ein erneutes Erstellen legt eine **neue Fassung** daneben
(`Rechnung-V-2025-001 (2).pdf`), überschrieben wird nie. Aus dem Dateifeld entfernen darf ein solches Dokument nur, wer
Datensätze der Tabelle löschen darf; sonst erscheint beim Entfernen sofort eine Meldung, und die Datei bleibt. Beim
**Kopieren** eines Datensatzes kommen erstellte Dokumente nicht mit. Jedes erstellte Dokument steht im **Verlauf** des
Datensatzes („Dokument erzeugt“, mit Vorlage, Dateiname und Prüfwert SHA-256) – auch, wenn es nur heruntergeladen wurde.

Ist das Dateifeld voll (Höchstzahl Dateien), wird das Dokument nur heruntergeladen; eine Meldung weist darauf hin.

**Mehrere Datensätze auf einmal** (z. B. alle Rechnungen eines Semesters):

1. In der Liste die Datensätze mit den **Häkchen** vorne in der Zeile wählen. Das Häkchen im Tabellenkopf wählt die
   ganze Seite; danach bietet SAFT an, **alle** zu wählen, die der Filter zeigt – auch auf den weiteren Seiten.
2. Im Tabellenkopf **„Dokumente erstellen“** anklicken, die Vorlage und die **Ausgabe** wählen: **ein PDF mit allen
   Dokumenten** (zum Drucken; jedes beginnt auf einer neuen ersten Seite des Briefpapiers) oder **ZIP mit einer Datei
   je Dokument**.
3. **„Je Datensatz im Feld … ablegen“** (vorgewählt) legt jedes Dokument bei seinem Datensatz ab, wie oben.
4. **Erstellen** lädt die Datei herunter (z. B. `Rechnung-2026-11-22.pdf`). Bei vielen Datensätzen läuft das als
   [Arbeit](#3-oberfläche-und-dashboard): SAFT führt Sie auf ihre Seite, der Fortschritt zählt die Dokumente, und am
   Ende steht die Datei dort 24 Stunden unter **Ergebnis herunterladen** bereit. **Abbrechen** beendet den Lauf; schon
   abgelegte Dokumente bleiben bei ihren Datensätzen.

Die Meldung danach nennt, wie viele Dokumente erstellt und abgelegt wurden, und je Datensatz, was nicht abgelegt werden
konnte (z. B. Feld voll) – diese Dokumente sind trotzdem in der Datei. Eine Obergrenze gibt es nur, wenn die
Administration eine setzt; bei sehr vielen Dokumenten ist ZIP die bessere Ausgabe, weil ein einziges PDF alle Seiten
auf einmal zusammenführt. Gelöschte Datensätze übergeht die Sammelaktion.

**Per E-Mail senden:** Sieht die Vorlage eine E-Mail vor und hat Ihre Rolle das Recht *Dokumente: versenden*, steht
im Dialog der Schalter **„Per E-Mail senden“**. **An**, **Betreff** und **Text** sind aus der Vorlage vorausgefüllt
(z. B. die Adresse des Kunden) und lassen sich vor dem Senden ändern; mehrere Adressen trennen Sie mit Komma. **Kopie an
mich** schickt Ihnen eine Blindkopie. Das PDF geht als Anhang mit; versendete Dokumente werden beim Datensatz abgelegt,
wenn das möglich ist. Im **Verlauf** steht „Dokument versendet“ mit Empfänger und Betreff. In der Sammelaktion sendet
**„Je Datensatz per E-Mail senden“** jedem Datensatz seine E-Mail mit Betreff und Text der Vorlage – jeweils, sobald
die Dokumente eines Schritts abgelegt sind; die Meldung danach nennt, wie viele E-Mails gesendet wurden und welche
Datensätze keine gültige Adresse haben.

**QR-Rechnung:** Hängt die Vorlage eine QR-Rechnung an, steht unten auf der letzten Seite oder auf einer eigenen Seite
der **Zahlteil mit Empfangsschein** – mit Betrag, Referenz und Ihrem Kunden als Zahlungspflichtigem. Kunden bezahlen
ihn mit der Banking-App (QR-Code scannen) oder am Postschalter. Fehlen dafür Angaben (z. B. eine gültige IBAN im
Briefpapier) oder ist der Betrag keine Zahl, erscheint eine Meldung mit dem Grund, und das Dokument wird nicht erstellt
– wenden Sie sich an die Administration.

**Als Word:** Erlaubt die Vorlage auch Word, wählen Sie im Dialog das **Format** **PDF** oder **Word**. Die Word-Datei
(.docx) ist zum Nachbearbeiten gedacht, z. B. um einen Brief noch anzupassen: Sie hat Kopf, Adressfeld und Tabellen
wie das PDF, aber ohne Briefpapier-Hintergrund und ohne QR-Rechnung. Sie wird nur heruntergeladen – abgelegt und per
E-Mail versendet wird immer das PDF. Mehrere Datensätze als Word kommen als ZIP.

---

### 4.11 Mehrere Datensätze ändern (Sammeländerung)

Mit der Sammeländerung ändern Sie ein Feld bei vielen Datensätzen auf einmal, ohne jeden einzeln zu öffnen – etwa alle
Anmeldungen von *Warteliste* auf *aktiv*, in allen Kursen eines Semesters eine Lehrperson durch eine andere oder den
Tarif aller Kurse eines Fachs um 5 %.

1. **Auswählen:** Grenzen Sie die Liste mit Filter oder Suche ein und setzen Sie die **Häkchen** am Zeilenanfang. Das
   Häkchen im Tabellenkopf wählt die Zeilen der Seite; danach bietet die Liste **„Alle N Datensätze auswählen“** über alle Seiten an.
   Geändert werden nur Datensätze, die der Filter gerade zeigt.
2. **„Ändern …“** in der Leiste über der Tabelle öffnet den Dialog. Haken Sie die Felder an, die geändert werden
   sollen, und wählen Sie je Feld die Art: **setzen** (ein Wert für alle, mit dem gewohnten Eingabefeld), **leeren**,
   **rechnen**, **ersetzen** oder **Formel** (siehe unten). Alle anderen Felder bleiben, wie sie sind. Zeigt der
   Menüeintrag ein eigenes Formular, bietet der Dialog nur dessen änderbare Felder an.
3. Die **Vorschau** darunter zeigt bis zu zehn Datensätze, die sich ändern, mit *vorher → nachher*, zählt die
   unveränderten und gibt Hinweise, z. B. zu Nummernkreisen. Scheitert eine Rechnung, steht der Grund rot im Beispiel.
4. **„Nur prüfen“** prüft alle ausgewählten Datensätze, ohne etwas zu ändern; der Dialog bleibt offen.
   **„N Datensätze ändern“** prüft und ändert.

**Rechnen, ersetzen, Formel:** Diese Arten rechnen den neuen Wert je Datensatz aus seinem bisherigen Wert.

- **rechnen** bei Zahlen: + − × ÷ oder „um % ändern“ (auch negativ, −10 %). Gerundet wird kaufmännisch auf die
  Nachkommastellen des Felds, auf Wunsch auf weniger Stellen oder auf ein **Vielfaches** (z. B. 0,05). Beispiel: Tarif
  der Kurse eines Fachs um 5 %, gerundet auf 0,05 – aus 12.34 wird 12.95. Die **Rundungsart** ist *kaufmännisch*,
  *aufrunden* (von 0 weg) oder *abrunden* (zu 0 hin, also abschneiden); aufgerundet auf 0,05 wird aus 12.34 13.00.
  Unter dem Feld für Stellen bzw. Vielfaches steht, wie viele Nachkommastellen das Feld erlaubt. Bei Datumsfeldern: ± Tage oder ± Monate, z. B.
  Fälligkeit offener Rechnungen + 30 Tage. Am Monatsende bleibt das Datum im Monat (31.01. + 1 Monat = 28.02.), eine
  Uhrzeit bleibt stehen.
- **ersetzen** bei Text: Suchtext → Ersatz innerhalb des Werts, alle Treffer. Wahlweise **„Gross-/Kleinschreibung
  beachten“**, **„nur ganzes Wort“** (davor und danach kein Buchstabe und keine Ziffer) und **„Schreibweise
  übernehmen“** (der Ersatz wird gross oder klein geschrieben wie der Treffer). Beispiel: „str.“ → „strasse“ mit
  „Schreibweise übernehmen“ macht aus „Bahnhofstr. 3“ „Bahnhofstrasse 3“ und aus „Str. des 1. Mai“ „Strasse des 1.
  Mai“. Es ist immer ein Suchtext je Feld und Lauf; Platzhalter und reguläre Ausdrücke gibt es nicht.
- **Formel** bei Zahlen, Ja/Nein und Datum: eine Formel wie bei berechneten Feldern, je Datensatz gerechnet. Der Name des Felds
  steht für seinen bisherigen Wert, andere Felder, berechnete Felder und Summen über Detail-Datensätze sind erlaubt.
  Beispiel: `round(tarif * 1.05 / 0.05, 0) * 0.05`, aufgerundet `roundup(tarif * 1.05 / 0.05) * 0.05`. Mit Datum: `days_between(beginn, today())` oder ein Ja/Nein-Feld
  `termin < today()`; bei einem Datumsfeld z. B. `add_days(frist, 7)` (eine Woche später) oder `add_days(today(), 14)`,
  bei Datum und Uhrzeit auch `now()`. `today()` und `now()` gelten ab dem Start der Sammeländerung, auch wenn sie über
  Mitternacht läuft. Ergibt die Formel eine Zahl für ein Datumsfeld oder umgekehrt, meldet die Prüfung das. Unter dem Eingabefeld steht, ob die Formel in Ordnung ist. Eine
  Division durch 0 ist ein Fehler und verhindert die Sammeländerung.
  **Felder des verknüpften Datensatzes** schreiben Sie wie bei berechneten Feldern als `verknüpfung.feld`, z. B. in den
  Kursen `kursart.tarif_semester` (der Tarif der Kursart) oder `round(kursart.tarif_semester * 1.05, 2)`. Ist die
  Verknüpfung leer, ist der Wert leer und der Datensatz bleibt unverändert. Gelesen wird nur, was Sie sehen dürfen:
  Ohne Leserecht auf die Tabelle der Verknüpfung lehnt die Prüfung die Formel ab, und einen verknüpften Datensatz, der
  für Sie ausgeblendet ist, liest die Formel als leer. Zeigt eine Verknüpfung auf dieselbe Tabelle (z. B. `vorgesetzt`),
  darf die Formel kein Feld lesen, das dieselbe Sammeländerung ändert – das Ergebnis hinge von der Reihenfolge ab.
  **Formeleditor:** **Editor** über dem Formelfeld öffnet einen Dialog mit den Feldern dieser Tabelle, des verknüpften
  Datensatzes und der Detail-Tabellen (anfangs zugeklappt), den Rechenzeichen und Funktionen; die Suche findet sie, ein
  Klick fügt sie an der Schreibmarke ein, und die Erklärung rechts zeigt beim Zeigen mit der Maus Syntax und Beispiel.
  Felder, die dieselbe Sammeländerung über eine Verknüpfung auf dieselbe Tabelle ändern würde, fehlen. Unter der Formel
  steht laufend, ob sie in Ordnung ist, und das Ergebnis für den ersten ausgewählten Datensatz (bisher → neu).
  **Übernehmen** setzt die Formel in den Dialog „Ändern …“.

Ist der bisherige Wert leer, hat ein Text keinen Treffer oder ergibt eine Formel nichts, bleibt der Datensatz
unverändert; Vorschau und Meldung zählen ihn als „ohne Wert bzw. ohne Treffer“. Alle Arten sehen die Werte vor der
Sammeländerung, auch wenn mehrere Felder zugleich geändert werden. Passt ein Ergebnis nicht ins Feld (zu viele Stellen,
zu langer Text), ist das ein Fehler, nichts wird abgeschnitten.

SAFT prüft jeden Datensatz wie beim Bearbeiten von Hand – Pflichtfelder, Prüfregeln, Regeln der Tabelle und Plugins
(z. B. eine Konfliktprüfung). Es gilt **alles oder nichts**: Besteht ein Datensatz nicht, wird keiner geändert, und die
Meldung nennt die Datensätze mit Grund. Wählen Sie diese ab oder korrigieren Sie sie und versuchen Sie es erneut. Die Prüfung sieht die anderen ausgewählten Datensätze schon mit den neuen Werten: Ein Konflikt kann auch zwischen zwei ausgewählten Datensätzen bestehen, z. B. zwei Kurse derselben Lehrperson zur selben neuen Uhrzeit.
Datensätze, die schon den neuen Wert haben, bleiben unverändert. Bei vielen Datensätzen läuft die Sammeländerung als
**Arbeit** weiter; Sie sehen den Fortschritt unter *Meine Arbeiten*. Hat jemand einen der Datensätze während der
Sammeländerung geändert, wird sie vollständig zurückgenommen.

Nicht angeboten werden Felder, deren Wert SAFT bestimmt oder die sich nicht für alle gleich setzen lassen:
Nummernkreise, berechnete Felder, Dateien und Bilder. Eindeutige Felder lassen sich nicht setzen (ein Wert für alle),
wohl aber leeren, ersetzen oder rechnen; ergäbe sich dabei ein Wert doppelt, meldet die Prüfung das. Pflichtfelder
lassen sich nicht leeren. In einer Detailtabelle (z. B. die Anmeldungen eines Kurses) ist die Verknüpfung zur Haupttabelle fest. Im
**Verlauf** eines Datensatzes steht bei solchen Änderungen „(Sammeländerung)“. Ändern Sie ein Feld, das bestimmt, wann
eine Nummer vergeben wird, bekommen die Datensätze ihre Nummern dabei in der Reihenfolge ihrer Schlüssel.

**Löschen und Wiederherstellen:** **„Ausgewählte löschen“** löscht die ausgewählten Datensätze; solche, auf die andere
Datensätze verweisen, bleiben und werden in der Meldung gezählt. Mit dem Filter „Gelöschte Datensätze“ holt
**„Ausgewählte wiederherstellen“** gelöschte Datensätze zurück.

**Rückgängig:** Die Erfolgsmeldung einer Sammeländerung bietet den Link **„Rückgängig“**. Später finden Sie dieselben
Sammeländerungen unter **„Letzte Sammeländerungen“** über der Tabelle: die letzten 20 mit Wann, Wer, Was und Anzahl,
auch „Ausgewählte löschen“ und „Ausgewählte wiederherstellen“. Vor der Rücknahme zeigt eine Vorschau, wie viele
Datensätze zurückkommen, und bis zu zehn Beispiele mit *jetzt → danach*. Die alten Werte kommen aus dem
Änderungsprotokoll. Hat ein geändertes Feld seither einen anderen Wert, bleibt der ganze Datensatz stehen und die
Meldung nennt ihn; Änderungen an anderen Feldern spielen keine Rolle. Ebenso bleiben Datensätze, die eine Prüfung nicht
mehr bestehen, z. B. weil der alte Wert eines eindeutigen Felds inzwischen vergeben ist. Haben Sie dieselben Datensätze
mehrmals geändert, nehmen Sie zuerst die letzte Sammeländerung zurück. Auch eine Rücknahme lässt sich zurücknehmen. Ein seither umbenanntes Feld geht unter seinem neuen Namen zurück; ein Feld, das es nicht mehr gibt oder das inaktiv ist, bleibt, wie es ist, und Vorschau und Meldung nennen es.
Vergebene Nummern, Folgen über Plugins und versendete E-Mails bleiben. Eigene Sammeländerungen nehmen Sie mit dem Recht
*Bearbeiten* (bzw. *Löschen*) zurück, die anderer Personen nur mit dem Recht, das Änderungsprotokoll zu sehen. Wird das
Änderungsprotokoll gekürzt, verschwinden ältere Sammeländerungen auch aus der Liste.

**Datensätze anzeigen:** Der Link **„Datensätze anzeigen“** in „Letzte Sammeländerungen“ und in der Bestätigung
„Rückgängig“ öffnet die Liste mit genau den Datensätzen dieser Sammeländerung, bei Personen mit dem Recht *Löschen* auch
die inzwischen gelöschten. Ein Kärtchen über der Tabelle zeigt „Sammeländerung vom …“. Sie können darin sortieren,
weiter filtern, die Auswahl exportieren oder erneut ändern. Diese Ansicht wird nicht gespeichert: Das ✕ am Kärtchen,
**„Alle Filter löschen“** oder **„Ansicht zurücksetzen“** führt zurück zu Ihrer gespeicherten Ansicht mit Ihren
bisherigen Filtern, ebenso der nächste Aufruf der Tabelle über das Menü.

**Sammelaktionen aus Plugins:** Plugins können weitere Aktionen für die ausgewählten Datensätze in die Leiste über der
Tabelle bringen, z. B. „Lektionen erzeugen“ für die angehakten Kurse der Musikschule; der Tooltip nennt das Plugin. Was
sie tun, beschreibt das Handbuch des Plugins. Sie erscheinen nicht unter „Letzte Sammeländerungen“ und lassen sich dort
nicht zurücknehmen. Auch für sie gilt die Obergrenze je Sammelaktion; im Papierkorb-Filter werden sie nicht angeboten.

Den Knopf „Ändern …“ sehen Sie mit dem Recht *Bearbeiten*, wenn die Administration die Sammeländerung für die Tabelle
erlaubt. Höchstens 5'000 Datensätze je Sammeländerung, sofern die Administration nichts anderes einstellt.

### 4.12 Läufe starten

Ein **Lauf** verarbeitet viele Datensätze nach festen Schritten, z. B. der **Mahnlauf** der Musikschule: Er sucht die
überfälligen Rechnungen, zeigt sie Ihnen und erhöht nach Ihrer Bestätigung bei jeder die Mahnstufe. Läufe richtet die
Administration ein (Administratorhandbuch, Kapitel 17); Sie starten sie unter **Automatisierung › Läufe**. Dort sehen
Sie die Läufe, die Sie starten dürfen.

1. **Starten:** **„Starten“** in der Zeile des Laufs öffnet den Dialog. Oben steht **„Was dieser Lauf tut“** in
   Sätzen: welche Datensätze er wählt, was er mit jedem tut und wen er benachrichtigt. Darunter füllen Sie die
   **Parameter** aus, z. B. den Stichtag und die Mahngebühr; die Vorgaben sind schon eingesetzt. Ein Parameter wie
   „Semester“ beim **Rechnungslauf** ist eine Auswahl mit Suche: Sie wählen einen Datensatz, den Sie sehen dürfen.
2. **Vorschau:** Nach dem Start sucht SAFT die Treffer und hält an. Die Seite des Laufs zeigt die **Vorschau** mit den
   Spalten, die der Lauf vorsieht. Entfernen Sie das Häkchen bei Treffern, die nicht verarbeitet werden sollen –
   abgewählte Treffer werden übersprungen. Trifft der Lauf Datensätze, die Sie nicht sehen dürfen, steht nur ihre
   Anzahl darunter; sie werden mitverarbeitet und lassen sich nicht abwählen.
3. **Bestätigen:** **„Bestätigen und N verarbeiten“** startet die Verarbeitung im Hintergrund. Sie dürfen die Seite
   verlassen; die Seite des Laufs zeigt den Fortschritt und am Ende das Ergebnis (verarbeitet, mit Fehler, abgewählt).
   Findet die Auswahl nichts, steht dort „Fertig: Die Auswahl ergab keine Treffer.“ **„Abbrechen“** beendet den Lauf;
   bereits verarbeitete Treffer bleiben verarbeitet. Haben Sie die Seite verlassen, meldet die Glocke mit dem Namen
   des Laufs, wenn er auf die Bestätigung der Vorschau wartet, fertig, fehlgeschlagen oder angehalten ist;
   **„Öffnen“** führt auf die Seite des Laufs.

**Die Seite des Laufs (Instanz):** Jeder Start ist eine **Instanz** mit Zustand (*Wartet auf die Vorschau*, *Läuft*,
*Angehalten*, *Fertig*, *Fehlgeschlagen*, *Abgebrochen*), Parametern, Zählern und einem **Protokoll** je Treffer und
Schritt. Das Protokoll nennt bei einem Fehler den Grund (z. B. „Der Datensatz wurde seit der Vorschau geändert.“), aber
keine Werte. Jeder Treffer wird für sich gespeichert: Scheitert einer, bleiben die anderen verarbeitet, und der Lauf
macht mit dem nächsten weiter. Ist er so eingerichtet, dass er bei einem Fehler anhält, setzt **„Fortsetzen“** ihn mit
dem nächsten Treffer fort. Hat er eine Grenze erreicht (z. B.
höchstens so viele geänderte Datensätze), brechen Sie ihn ab; die Administration kann die Grenze erhöhen.

**Angehalten: Freigabe ungültig:** Gilt die Freigabe eines Laufs nicht mehr, z. B. weil der Person, die ihn
freigegeben hat, ein Recht entzogen wurde, hält SAFT seine offene Instanz an. Sie steht dann auf *Angehalten: Freigabe
ungültig* bzw. *Wartet (Freigabe ungültig)*; „Bestätigen“ und „Fortsetzen“ fehlen, „Abbrechen“ geht. Hat die
Administration den Lauf neu freigegeben, bestätigen bzw. setzen Sie ihn fort; bei einer geänderten Fassung bricht SAFT
die Instanz ab und Sie bekommen eine Mitteilung.

**Dokumente eines Laufs:** Erzeugt ein Lauf Dokumente, z. B. der Rechnungslauf die Semesterrechnungen, liegen sie je
nach Einrichtung im Datensatz (beim Rechnungslauf unter „Dokumente“ der Rechnung) und am Ende gesammelt in einer Datei:
**„… herunterladen (N Dokumente)“** auf der Seite des Laufs lädt ein PDF mit allen Dokumenten bzw. eine ZIP-Datei. Den
Link sehen Sie, wenn Sie den Lauf gestartet haben und alle seine Treffer sehen dürfen, oder wenn Sie die Läufe der App
verwalten. Die Datei wird nach einiger Zeit (Vorgabe 30 Tage) aufgeräumt; die Dokumente im Datensatz bleiben.

**Auswertungen eines Laufs:** Führt ein Lauf eine Auswertung aus, z. B. einen Wochenbericht, den er per E-Mail
verschickt, bietet die Seite des Laufs ihre Datei an: **„… herunterladen (N Zeilen)“**, mit denselben Rechten und
derselben Aufbewahrung wie die Dokumente. Manche Läufe bestehen nur aus solchen Schritten und wählen keine Datensätze
aus; sie haben keine Vorschau und laufen nach dem Start sofort.

**Exporte, Importe und andere Arbeiten eines Laufs:** Ein Lauf kann Daten exportieren, eine Datei importieren oder
eine andere Arbeit starten, etwa den Datenstand einer angebundenen Tabelle ziehen. Wartet er auf ihr Ende, steht er
auf *Wartet auf Arbeit* mit „Wartet auf die Arbeit …“ und dem Link **„Zur Arbeit“**; ist sie fertig, läuft er von selbst weiter.
Die Datei eines Exports bietet die Seite des Laufs zum Herunterladen an, wie die Datei einer Auswertung. Daneben
meldet die Glocke wie bei jeder Arbeit „… ist fertig“.

**Treffer in der Datenansicht:** **„Treffer in der Datenansicht öffnen“** zeigt genau die Datensätze dieser Instanz in
der gewohnten Tabelle, mit einem Kärtchen „Treffer des Laufs … vom …“ über der Tabelle. Es sind die Treffer, die beim
Start gefunden wurden, auch wenn sie inzwischen nicht mehr in die Auswahl passen – beim Mahnlauf also auch die eben
gemahnten Rechnungen. Wie bei einer Sammeländerung führt das ✕ am Kärtchen zurück zu Ihrer gespeicherten Ansicht.

**„Läuft schon“:** Ein Lauf hat höchstens **eine offene Instanz** (wartend, laufend oder angehalten). Ist eine offen,
ist „Starten“ gesperrt; der Hinweis an „Starten“ nennt, wer ihn wann gestartet hat und in welchem Zustand er ist. Wer
die Instanz sehen darf, öffnet sie über das Kennzeichen in der Spalte **„Letzte Instanz“** und bestätigt oder bricht
sie ab. Startet jemand den Lauf, während Ihr Startdialog offen ist, meldet „Starten“ im Dialog „Läuft schon“ mit
**„Offene Instanz öffnen“**. So verarbeiten zwei Personen nie gleichzeitig dieselben Datensätze.

**Wartezeit:** Eine Instanz, die auf die Bestätigung ihrer Vorschau wartet oder angehalten ist, sperrt den Lauf nicht
unbegrenzt. Nach einer Wartezeit (Vorgabe 24 Stunden, die Administration kann sie ändern) **verfällt** sie: Sie wird
abgebrochen, das Protokoll vermerkt „Lauf verfallen“, Sie bekommen die Mitteilung „Lauf … ist verfallen“, und der Lauf
lässt sich neu starten. Bis wann sie wartet, steht auf der Seite des Laufs („Ohne Bestätigung verfällt die Vorschau am
…“) und im Hinweis an „Starten“. In der Liste der Läufe heisst eine abgelaufene Instanz *Verfallen*. Bei einer
wartenden Vorschau ist noch nichts verarbeitet; bei einer angehaltenen bleiben die bereits verarbeiteten Treffer
verarbeitet. Schliessen Sie einen Lauf darum ab, bevor Sie länger weg sind, oder starten Sie ihn danach neu.

Den Lauf starten Sie mit dem Recht **„Lauf starten: <Name>“**. Er arbeitet mit den Rechten, die die Administration bei
der Freigabe festgelegt hat, nicht mit Ihren: Ein Mahnlauf kann die Mahnstufe auch setzen, wenn Sie Rechnungen sonst
nicht bearbeiten dürfen.

**Ablaufbild:** Über dem Protokoll zeigt das **„Ablaufbild“** alle Schritte des Laufs oder Prozesses in ihrer Reihenfolge
und wo die Instanz steht. Der aktuelle Schritt ist umrandet und nennt den Zustand, z. B. „Wartet“; davor steht
„Erledigt“, danach „Noch offen“. Ein Schritt mit „Fehler“ ist rot, ein nicht genommener Zweig blass („Nicht ausgeführt“).
Bei „Je Treffer“ stehen Anzahlen, z. B. „4 erledigt · 1 abgewählt“; eine Bedingung darin zeigt keinen Stand. Eine
Wiederholung nennt den Durchgang, und ihre Schritte zeigen den Stand dieses Durchgangs. Solange etwas läuft, aktualisiert
sich das Bild von selbst.

**Protokoll im Klartext:** Das Protokoll beschreibt jeden Schritt in Worten wie die Zusammenfassung des Laufs, z. B.
„Wählt Datensätze aus …“, „Treffer abgeschlossen“ oder „Abgewählt, nicht verarbeitet“, mit dem Datensatz als Link und
dem Befehl. **„Interne Vermerke ausblenden“** (Vorgabe an) blendet die Abschlusszeilen je Treffer aus; der Filter
„Zustand“ zeigt z. B. nur die Fehler.

**Zurücknehmen:** Ist ein Lauf beendet (fertig, fehlgeschlagen oder abgebrochen), nimmt **„Zurücknehmen“** auf seiner
Seite zurück, was er geschrieben hat: Angelegte Datensätze gehen in den Papierkorb, geänderte bekommen ihre alten Werte
aus dem Änderungsprotokoll, gelöschte kommen zurück. Die Bestätigung zeigt je Tabelle, wie viele Datensätze betroffen
sind. Datensätze, die seither jemand geändert hat oder die die Prüfungen nicht bestehen, bleiben und werden gemeldet;
versandte Mitteilungen, E-Mails und vergebene Nummern bleiben; die Bestätigung nennt die Zahl der versandten
E-Mails. Erzeugte Dokumente bleiben in der Sammeldatei; ein im Datensatz
abgelegtes wird dort entfernt. Dateien, die der Lauf an Datensätze gehängt hat, gehen weg; Dateien, die er entfernt
hat, kommen zurück. Importierte Datensätze kommen in den Papierkorb; Exporte und andere Arbeiten bleiben, wie sie
sind. Auswertungen und Menüeinträge, die der Lauf angelegt hat, werden gelöscht, solange sie seither unverändert
sind; was er an Auswertungen oder Menüeinträgen geändert oder gelöscht hat, bleibt so, und die Bestätigung nennt es. Ein seither umbenanntes Feld geht unter seinem neuen Namen zurück; Felder, die es nicht mehr gibt oder die inaktiv sind, bleiben, wie sie sind, und Bestätigung und Meldung nennen sie. Die Rücknahme läuft im Hintergrund; danach steht der Lauf auf
*Zurückgenommen*, mit Zeitpunkt und Person. Blieben Datensätze stehen, lässt sie sich wiederholen. Zurücknehmen darf,
wer den Lauf gestartet hat oder die Läufe der App verwaltet, einen persönlichen Lauf nur die Person, der er gehört.
Ohne Änderungsprotokoll gibt es keine Rücknahme.

**Nach Zeitplan:** Die Administration kann einen Lauf zu festen Zeiten starten lassen (Administratorhandbuch,
Kapitel 17). Er startet mit den Vorgaben der Parameter und ohne Person; bei „Gestartet von“ steht **Zeitplan**. Ein
Lauf mit einem Parameter, den man auswählen muss (z. B. „Semester“), startet nur von Hand. Hat er
eine Vorschau, wartet er in der Regel auf die Bestätigung, und wer die Läufe der App verwaltet, bekommt die Mitteilung
„Lauf … wartet auf die Bestätigung der Vorschau“ mit einem Link auf seine Seite.

### 4.13 Persönliche Läufe

Mit dem Recht **„Prozesse: eigene Automatisierungen“** in einer App legen Sie Läufe an, die nur Ihnen gehören, z. B.
einen wöchentlichen Lauf, der Ihre überfälligen Rechnungen markiert und Ihnen meldet. Ein persönlicher Lauf arbeitet
immer **mit Ihren Rechten und Zeilenrechten**, auch nach Zeitplan: Er sieht und ändert nur, was Sie selbst sehen und
ändern dürfen. Darum braucht er keine Freigabe.

- **Anlegen:** **„Neuer persönlicher Lauf“** unter **Automatisierung › Läufe** fragt nach App, Name, Beschreibung und
  der Definition wie im Administratorhandbuch, Kapitel 17, aber ohne deklarierte Wirkung: im Formular **„Ablauf“**
  (Parameter, Auswahl, Vorschau, Schritte je Treffer) oder im JSON darunter. Jeder persönliche Lauf
  braucht eine **Grenze** `limits.max_records` (höchstens so viele geänderte Datensätze) und sendet Mitteilungen nur an
  die startende Person (`"to": { "starter": true }`). Eine gültige Fassung gilt sofort; eine ungültige wird gespeichert,
  es gilt aber weiter die vorige.
- **Felder verknüpfter Datensätze:** In Formeln und Texten lesen Sie sie als `verknüpfung.feld`, z. B. `kunde.name`. Der
  Formeleditor bietet nur Tabellen an, die Sie sehen dürfen. Ist ein verknüpfter Datensatz für Sie ausgeblendet,
  überspringt der Lauf diesen Treffer als Fehler (oder hält an, je nach **„Bei einem Fehler“**). Das Protokoll auf der
  Seite des Laufs nennt ihn mit „Ein verknüpfter Datensatz ist nicht sichtbar oder gelöscht“.
- **Eigene Auswertungen:** Unter „Zuerst“ legt ein persönlicher Lauf mit **„Auswertung anlegen“** eine Kopie einer
  Auswertung als Ihre eigene, nicht geteilte Auswertung an, etwa jeden Monat „Meine Rechnungen {{param(monat)}}“.
  **„Auswertung ändern“** und **„Auswertung löschen“** treffen nur Ihre eigenen, nicht geteilten Auswertungen.
  Teilen und Menüeinträge gibt es nur in Läufen für alle.
- **Liste:** Ihre Läufe tragen in der Spalte **„Geltung“** „Persönlich · <Ihr Name>“; der Filter „Geltung“ zeigt nur sie
  oder nur die Läufe für alle. Andere sehen Ihre Läufe nicht, ausser wer die Läufe der App verwaltet (für Unterstützung und um sie
  anzuhalten).
- **Starten, Vorschau, Zurücknehmen** wie in 4.12. Nur Sie starten, ändern, bestätigen und nehmen Ihren Lauf zurück.
- **Zeitplan:** **„Zeitplan“** auf der Seite des Laufs startet ihn regelmässig: stündlich, alle N Stunden, täglich,
  werktags oder wöchentlich, mit Uhrzeit. Die Ansicht zeigt den Zeitplan mit dem nächsten Start; **„Zeitplan
  entfernen“** im selben Dialog beendet ihn. Hat der Lauf eine Vorschau, wartet er nach Zeitplan auf Ihre Bestätigung,
  und Sie bekommen eine Mitteilung mit Link; steht im JSON `"schedule": { "preview": "skip" }`, läuft er ohne
  Bestätigung durch. Ist Ihr Konto deaktiviert oder fehlt Ihnen das Recht, startet er nicht.
- **Angehalten:** Wird Ihr Konto deaktiviert oder gelöscht oder entfällt Ihr Recht, während der Lauf arbeitet, hält er an
  und nennt den Grund. Ist Ihr Konto wieder aktiv und das Recht da, setzen Sie ihn auf seiner Seite mit
  **„Fortsetzen“** fort, sofern er nicht verfallen ist. Ihre persönlichen Läufe und Regeln bleiben erhalten, solange
  Ihr Konto wiederhergestellt werden kann.
- **Kopieren:** **„Kopieren“** legt eine inaktive Kopie als Ihren persönlichen Lauf an, ohne Zeitplan und Instanzen.
- **Abschalten:** Wer die Läufe der App verwaltet, kann Ihren Lauf **abbrechen** und **abschalten**, aber nicht ändern
  oder starten; Sie bekommen dann eine Mitteilung mit dem Namen der Person. Ein abgeschalteter Lauf startet auch nach
  Zeitplan nicht, sein Zeitplan ruht. Schalten Sie ihn unter „Bearbeiten“ mit **„Aktiv“** wieder ein und aktivieren Sie
  den Zeitplan im Dialog **„Zeitplan“** erneut.

**Einmal ausführen, ohne zu speichern:** Im Editor eines Laufs oder Prozesses führt **„Einmal ausführen“** aus, was
gerade dort steht, auch ungespeichert. Dafür brauchen Sie in der App das Recht **„Prozesse: eigene
Automatisierungen“**; „Prozesse: verwalten“ allein genügt nicht. Der Dialog zeigt in Sätzen, was geschieht, was für die
einmalige Ausführung entfällt (Zeitplan, Vorschau, Grenzen), und fragt die Parameter ab.

- **Probelauf und Freigabe:** **„Probelauf starten“** ändert nichts. Danach steht die Ausführung auf *Wartet auf
  Freigabe*; **„Prüfen und freigeben“** öffnet sie in einem neuen Tab, der Editor bleibt offen. Prüfen, Treffer
  abwählen, Grenzen setzen, freigeben und zurücknehmen gehen wie in [4.14](#414-läufe-des-assistenten) beschrieben,
  Prozesse wie in [4.22](#422-prozesse-mit-dem-assistenten). Alles geschieht mit Ihren Rechten.
- **Geht es so nicht,** fehlt der Knopf. Der Dialog markiert dann die betroffene Zeile und nennt darunter Grund und
  Abhilfe, z. B. wenn eine Nachricht an eine Rolle geht: Mitteilungen und Aufgaben gehen hier nur an Sie selbst.
- **Wiederfinden:** im Reiter **„Einmalig“**. Einen Lauf können Sie dort nachträglich **„Für mich speichern“**
  ([4.15](#415-läufe-speichern-und-für-alle-beantragen)). Das Suchfeld sucht in Name, Person und Meldung.
- **Aufbewahrung:** Einmalige Läufe und Prozesse löscht SAFT ein Jahr nach ihrem Ende, nie freigegebene nach 30 Tagen
  (Vorgaben der Administration). Ihre Daten bleiben geändert; zurücknehmen lässt sich die Ausführung dann nicht mehr. Was
  Sie länger brauchen, speichern Sie für sich.

### 4.14 Läufe des Assistenten

Im Fenster **Assistent · Daten** ([Kapitel 3](#3-oberfläche-und-dashboard)) können Sie den Assistenten bitten, viele
Datensätze auf einmal zu ändern, z. B. „Erhöhe bei allen offenen Rechnungen, die seit 30 Tagen fällig sind, die
Mahnstufe um 1“. Er stellt dann einen **Lauf** zusammen und legt ihn Ihnen als **Vorschlag** vor. Bis Sie ihn
freigeben, ist nichts geändert.

- **Karte im Chat:** Der Vorschlag erscheint als Karte mit seinem Zustand (*Wartet auf Freigabe*, später z. B. *Läuft* oder
  *Fertig*) und dem Link **„Ansehen und freigeben“**, nach der Freigabe **„Lauf öffnen“**. Die Karte zeigt immer den
  heutigen Zustand, auch in einem älteren Gespräch.
- **Ansehen:** Die Seite des Vorschlags zeigt in Sätzen, was der Lauf tut (wie „Was dieser Lauf tut“ in
  [4.12](#412-läufe-starten)), das Ergebnis eines **Probelaufs** mit bis zu 20 Treffern (ohne Fehler, mit Fehler samt
  Grund, betroffene Datensätze; gespeichert wurde dabei nichts) und die **Treffer**. Entfernen Sie das Häkchen bei
  Treffern, die nicht verarbeitet werden sollen.
- **Freigeben:** Im Abschnitt **„Freigabe“** steht **„Höchstens so viele Datensätze ändern“**, vorgeschlagen aus dem
  Probelauf; ist die Zahl erreicht, hält der Lauf an. Löscht der Lauf Datensätze oder ändert er alle Datensätze, auf die
  eine Bedingung passt, steht unter **„Heikle Schritte, bitte einzeln bestätigen“** jeder solche Schritt mit einem
  Häkchen; fehlt eines, lehnt SAFT die Freigabe mit einer Meldung ab. **„Freigeben und ausführen“** startet den Lauf
  im Hintergrund. Er arbeitet **als Sie**, mit Ihren Rechten und Zeilenrechten.
- **Verwerfen:** **„Verwerfen“** beendet den Vorschlag nach einer Rückfrage; er bleibt als *Verworfen* in der Liste.
  Bitten Sie den Assistenten im selben Gespräch um eine Änderung, ersetzt sein neuer Vorschlag den alten (*Ersetzt*).
- **Verfall:** Ohne Freigabe verfällt ein Vorschlag nach **24 Stunden**; die Seite nennt den Zeitpunkt („Ohne Freigabe
  verfällt der Vorschlag am …“). Danach bitten Sie den Assistenten erneut.
- **Datensatz wählen:** Meinen Sie einen bestimmten Datensatz, z. B. „die offenen Rechnungen des Kunden Müller“, zeigt
  der Assistent eine **Auswahlkarte** mit bis zu 20 passenden Datensätzen, gelesen mit Ihren Rechten. Klicken Sie auf
  den richtigen; die Karte zeigt danach „Gewählt: …“. Gibt es mehr Treffer, bittet die Karte, genauer zu beschreiben,
  welchen Sie meinen. Der Assistent erfährt nicht, welchen Datensatz Sie gewählt haben, nur dass Sie gewählt haben. Im
  Vorschlag steht der Datensatz bei **„Parameter“** mit seiner Bezeichnung, und die Auswahl grenzt über ein
  Verknüpfungsfeld darauf ein (die Rechnungen *dieses* Kunden) oder, wenn der Lauf genau diesem Datensatz gilt („diese
  Rechnung stornieren“), trifft sie nur ihn. Bei der Freigabe prüft SAFT, ob Sie ihn noch sehen
  dürfen. Wählen können Sie nur auf der Karte, mit der die letzte Antwort endete; eine ältere zeigt „Nicht gewählt“.
  Steht, was der Lauf braucht, am gewählten Datensatz (die Kontaktperson, an die eine Rechnung geht, am Schüler),
  nimmt der Lauf es von dort; Sie wählen es nicht ein zweites Mal.

**Während und nach dem Lauf:** Die Seite zeigt Fortschritt, Zähler und Protokoll wie bei jedem Lauf
([4.12](#412-läufe-starten)). **„Anhalten“** hält einen laufenden Lauf vor dem nächsten Treffer an, **„Fortsetzen“**
macht weiter, **„Abbrechen“** beendet ihn; Verarbeitetes bleibt verarbeitet. Anhalten gibt es bei jedem laufenden Lauf,
auch bei den Läufen aus 4.12. Den Assistenten können Sie im Gespräch bitten, den Lauf anzuhalten; fortsetzen,
abbrechen und zurücknehmen tun nur Sie. Bei „Herkunft“ steht *Assistent*, bei „Freigegeben“ der Zeitpunkt der
Freigabe, im **Verlauf** eines geänderten Datensatzes „(Assistent)“.

**Schritt für Schritt:** Nach einem fertigen Lauf kann der Assistent im selben Gespräch einen nächsten Schritt
vorschlagen, z. B. „und jetzt bei den gemahnten Rechnungen 5 Franken Gebühr“. Auch er braucht Ihre Freigabe, die erst
möglich ist, wenn der vorige beendet ist. Alle Schritte bilden eine **Folge**: **„Zurücknehmen“** gibt es nur am ersten Lauf der
Folge und nimmt alle ihre Schritte zusammen zurück; ein späterer Lauf zeigt stattdessen **„Zum ersten Lauf der
Folge“**.

**Läufe des Assistenten finden:** Unter **Automatisierung › Läufe** stehen die Reiter **„Läufe“** und
**„Einmalig“**. Der zweite erscheint, sobald es für Sie Läufe gibt, die nur einmal ausgeführt werden – vom Assistenten
oder mit „Einmal ausführen“ ([4.13](#413-persönliche-läufe)) –, und nennt mit einer Zahl, wie viele auf Ihre Freigabe
warten (z. B. „1 wartet auf Freigabe“). Spalte und Filter **„Herkunft“** trennen die beiden. Die Liste zeigt dann nur Läufe (Filter **„Art“**), mit
der Spalte „Art“ auch Prozesse ([4.22](#422-prozesse-mit-dem-assistenten)), wenn Sie den Filter entfernen. Darin
filtern Sie nach App; ein Klick auf eine Zeile öffnet den Lauf, **„Einmalig“** auf seiner Seite führt zurück. Den Menüeintrag „Läufe“ sehen Sie auch dann,
wenn Sie sonst keine Läufe starten dürfen, aber eigene Läufe des Assistenten haben.

Freigeben, verwerfen, fortsetzen und zurücknehmen darf nur die Person, der der Assistent den Lauf vorgeschlagen hat.
Wer die Läufe der App verwaltet, sieht ihn und kann ihn anhalten oder abbrechen; beim Abbrechen bekommen Sie eine
Mitteilung. Vorschläge eines KI-Modells können Fehler enthalten: Prüfen Sie Zusammenfassung, Probelauf und Treffer,
bevor Sie freigeben.

### 4.15 Läufe speichern und für alle beantragen

Ein Lauf des Assistenten gilt einmal. Wollen Sie ihn wieder verwenden, speichern Sie ihn als **persönlichen Lauf**
([4.13](#413-persönliche-läufe)); dafür brauchen Sie in der App zusätzlich das Recht **„Prozesse: eigene
Automatisierungen“**. Einen persönlichen Lauf, der allen nützt, beantragen Sie für alle.

- **Für mich speichern:** Auf der Seite eines eigenen Laufs des Assistenten, vor oder nach der Freigabe, öffnet
  **„Für mich speichern“** einen Dialog mit **Name**, **Beschreibung**, **„Höchstens geschriebene Datensätze“**
  (Vorgabe ist die Grenze dieses Laufs; bei mehr hält der gespeicherte Lauf an), **„Vor dem Ausführen die Treffer
  zeigen“** (der Lauf zeigt nach dem Start zuerst die Treffer, Sie bestätigen oder wählen ab) und **„Gleich für alle
  beantragen“**. **„Speichern“** öffnet den neuen persönlichen Lauf zum Bearbeiten. Er läuft ohne Assistenten, mit
  Ihren Rechten; Sie starten ihn unter **Automatisierung › Läufe** oder geben ihm einen Zeitplan. Hatte der Vorschlag
  einen gewählten Datensatz, fragt der Startdialog jedes Mal danach.
- **Feste Werte als Parameter:** Enthält der Lauf feste Werte, etwa einen Status, einen Betrag oder ein Datum, zeigt
  der Dialog sie im Abschnitt **„Feste Werte als Parameter“**, je mit der Stelle, an der der Wert steht (z. B.
  „Auswahl: offen > 500“ oder „Wert: mahngebuehr = 20“). Schalten Sie **„Als Parameter“** ein, fragt der Startdialog
  den Wert bei jedem Start ab; Sie geben ihm eine **Bezeichnung** und eine **Vorgabe** (eine Formel ohne Felder, z. B.
  `today()`, `add_days(today(), -30)`, `500` oder `'offen'`), die der Startdialog vorausfüllt und die ein Zeitplan
  verwendet. Ein festes Datum ist schon eingeschaltet und rechnet SAFT in einen Abstand zum Tag des Laufs um: War der
  Lauf am 09.12. und das Datum der 09.11., ist die Vorgabe `add_days(today(), -30)`. Was Sie nicht einschalten, bleibt
  fest. Ein gewählter Datensatz bleibt ohne Vorgabe; nach ihm fragt der Lauf bei jedem Start, und nach Zeitplan
  startet er darum nicht.
- **Herkunft:** Die Seite des Laufs des Assistenten nennt danach **„Gespeichert als“** mit Link auf den persönlichen
  Lauf; dieser nennt im Abschnitt **„Herkunft und Antrag“** bei **„Entstanden aus“** den Lauf des Assistenten. Aus
  einer Folge wird nur der eine Schritt gespeichert. Ein ersetzter Vorschlag lässt sich nicht speichern; speichern Sie
  den neueren.
- **Für alle beantragen:** Auf der Seite eines eigenen persönlichen Laufs wählen Sie **„Für alle beantragen“**, auf
  Wunsch mit einer **„Notiz an die Verwaltung“**, und **„Antrag stellen“**. Beantragt wird die geltende Version;
  ändern Sie den Lauf danach, betrifft das den Antrag nicht. Wer die Läufe der App verwaltet, erfährt es in der
  Glocke. Je Lauf ist höchstens ein Antrag offen; in der Liste steht dann „Antrag offen“ beim Lauf. Mit **„Antrag
  zurückziehen“** ziehen Sie ihn zurück, solange niemand entschieden hat.
- **Stand des Antrags:** Der Abschnitt **„Herkunft und Antrag“** zeigt den Zustand (*Offen*, *Übernommen*,
  *Abgelehnt*, *Zurückgezogen*), wann welche Version beantragt wurde, Ihre Notiz und wer wann entschieden hat.
- **Entscheidung:** Wird der Antrag **übernommen**, legt die Verwaltung eine Kopie als **Lauf für alle** an, ergänzt
  dort die Wirkung und gibt ihn frei; der Abschnitt verlinkt ihn bei **„Lauf für alle“**. Wird er **abgelehnt**,
  steht die **Begründung** im Abschnitt. In beiden Fällen bekommen Sie eine Mitteilung in der Glocke. Ihr persönlicher
  Lauf bleibt so oder so, wie er ist.

### 4.16 Läufe mit dem Assistenten bauen und ändern

Auf den Seiten eines Laufs – **Erstellen**, **Neuer persönlicher Lauf** und **Bearbeiten** – öffnet der Knopf
**„Assistent“** rechts neben dem Formular ein Fenster. Dort beschreiben Sie in eigenen Worten, was der Lauf tun oder was
sich an ihm ändern soll, z. B. „Bei allen offenen Rechnungen, die älter als 30 Tage sind, die Mahnstufe um eins
erhöhen“ oder „Melde mir auch die erste Mahnung“. Sie brauchen dafür in der App das Recht **„KI-Assistent: Automatisierung“** und
das Recht für die Seite („Prozesse: verwalten“ für Läufe für alle, „Prozesse: eigene Automatisierungen“ für
persönliche). Anders als beim Assistenten · Daten ([4.14](#414-läufe-des-assistenten)) läuft hier nichts: Der Assistent
schreibt die Definition, Sie übernehmen sie ins Formular und speichern sie dort.

- **Bauen und ändern:** Der Assistent arbeitet am Lauf, wie er gerade im Editor steht, auch mit Ihren Änderungen von
  Hand. An einem bestehenden Lauf ändert er nur, was Sie verlangen; Vorschau, Parameter und Entscheidungen bleiben.
  Solange er arbeitet, steht „Der Assistent arbeitet am Lauf …“ im Fenster.
- **Erklären:** Bitten Sie den Assistenten, den Lauf zu erklären („Erkläre mir diesen Lauf“): Er beschreibt in Worten,
  welche Datensätze der Lauf wählt und was er mit jedem tut, und ändert dabei nichts.
- **Unter der Antwort:** **„Prüfung“** (ohne Fehler oder mit wie vielen), **„Trifft jetzt … Datensätze“** (mit Ihren
  Rechten gezählt; fehlt, wenn der Lauf Parameter hat), das Ergebnis eines **Probelaufs** über die ersten Treffer
  (gespeichert wird nichts) und die **Zusammenfassung** in Sätzen. Diese Zahlen sehen nur Sie; der Assistent bekommt
  keine Anzahlen und keine Werte.
- **Übernehmen:** **„Übernehmen“** setzt den Lauf in den Editor. Beim Anlegen füllt der Assistent die leeren Felder Name
  und Beschreibung. Bei einem Lauf für alle trägt SAFT die Wirkung aus den Schritten ein, bei einem persönlichen bleibt
  die Grenze. **„Rückgängig“** stellt den Editor wieder her, wie er vor dem Übernehmen war. Gespeichert wird erst mit
  **„Erstellen“** bzw. **„Speichern“**; ein Lauf für alle braucht danach wie immer die Freigabe.
- **Bestimmte Datensätze und wechselnde Werte:** Statt eines festen Datensatzes oder Datums setzt der Assistent einen
  **Parameter**, nach dem der Startdialog fragt, z. B. das Semester oder einen Stichtag mit der Vorgabe „vor 30 Tagen“.
  Eine Auswahlkarte wie beim Assistenten · Daten gibt es hier nicht. Hat ein Parameter keine Vorgabe, entfällt der
  Probelauf; er kommt mit dem Start.
- **Gespräch:** Beim Bearbeiten bleibt das Gespräch zum Lauf erhalten, auch nach dem Neuladen; ein Gespräch beim Anlegen
  geht mit „Erstellen“ auf den neuen Lauf über. **„Neu beginnen“** beginnt ein neues Gespräch. Wechseln Sie beim
  Anlegen die App, beginnen Sie ebenfalls neu.

Vorschläge eines KI-Modells können Fehler enthalten: Prüfen Sie den übernommenen Lauf, bevor Sie ihn speichern.

### 4.17 Regeln beim Speichern

Die Verwaltung Ihrer App kann **Regeln** hinterlegen, die beim Speichern prüfen oder ergänzen – etwa „Ein voller Kurs
nimmt keine aktive Anmeldung mehr an“ oder „Das Anmeldedatum ist heute, wenn es leer bleibt“. Sie merken eine Regel nur,
wenn sie greift:

- **Ablehnung:** Statt zu speichern zeigt SAFT eine Meldung mit dem Namen der Regel in Klammern, z. B. „Der Kurs Gitarre
  ist voll. Bitte auf die Warteliste setzen. (Regel „Kurs voll“)“. Gespeichert ist dann **nichts**; Ihre Eingaben
  bleiben im Formular. Ändern Sie, was die Meldung nennt, und speichern Sie erneut. Auch Löschen kann eine Regel
  verhindern.
- **Ergänzung:** Eine Regel kann Felder selbst setzen. Nach dem Speichern sehen Sie den gesetzten Wert, etwa das Datum
  von heute.
- **Pflichtfeld ohne Sternchen:** Setzt eine Regel ein Pflichtfeld beim Anlegen selbst, fehlt im Formular das
  Sternchen; neben dem Feld steht stattdessen „Setzt die Regel „…“ beim Speichern“. Sie können es leer lassen. Bleibt
  es auch nach der Regel leer, lehnt SAFT das Speichern mit einer Meldung ab, und Sie füllen es selbst aus.

Regeln gelten für alle Wege, auf denen gespeichert wird, auch für Import und Sammeländerung. Erscheint eine Meldung,
die Sie nicht nachvollziehen können, wenden Sie sich an die Verwaltung der App; sie findet die Regel unter ihrem Namen.

Eine Regel kann **nach dem Speichern** auch andere Datensätze ändern oder anlegen und Mitteilungen schicken, etwa die
Positionen einer stornierten Rechnung. Das geschieht zusammen mit Ihrem Speichern: Scheitert es, ist auch Ihre Änderung
nicht gespeichert. Im **Verlauf** des geänderten Datensatzes steht dann Ihr Name mit dem Zusatz **„(durch Regel
„Name“)“**. Machen Sie eine Sammeländerung rückgängig, nimmt SAFT die Änderungen durch Regeln mit; eine verschickte
Mitteilung bleibt.

### 4.18 Knöpfe von Regeln

Manche Regeln laufen nicht beim Speichern, sondern auf Klick: Im Menü einer Zeile oder, nachdem Sie Zeilen ausgewählt
haben, über der Tabelle steht dann ein Knopf mit dem Namen der Regel, etwa **„Bestätigung erzeugen“**. Sie sehen ihn,
wenn Ihre Rolle das Recht „Regel ausführen: …“ hat.

1. Klicken Sie auf den Knopf. Ein Dialog sagt in Worten, was die Regel tut, und für wie viele Datensätze.
2. Klicken Sie auf **Ja**. SAFT meldet danach, für wie viele Datensätze die Regel ausgeführt wurde und wie viele übersprungen
   wurden, weil ihre Voraussetzung nicht zutraf (etwa „nur bestätigte Anmeldungen“).

Ein Klick gilt ganz oder gar nicht: Scheitert die Regel bei einem Datensatz, wird für keinen etwas gespeichert, und die
Meldung nennt die Regel. Was die Regel geändert hat, steht im Verlauf mit „(durch Regel „Name“)“.

Lief die Regel für **keinen** der gewählten Datensätze, erscheint statt der Erfolgsmeldung ein gelber Hinweis
„Regel … nicht ausgeführt“ mit dem Grund, etwa „Nur für versendete Rechnungen mit offenem Betrag.“ Gespeichert ist dann
nichts.

### 4.19 Persönliche Regeln

Mit einer **persönlichen Regel** lassen Sie sich benachrichtigen, wenn jemand anders einen Datensatz anlegt oder ändert,
etwa „Melde mir, wenn eine Anmeldung bestätigt wird“. Sie brauchen dafür in der App das Recht *Prozesse: eigene
Automatisierungen*; dann sehen Sie das Menü **Automatisierung › Regeln**.

1. Klicken Sie auf **„Persönliche Regel …“**.
2. Wählen Sie unter **Wenn** die Tabelle und das Ereignis (angelegt, geändert); bei „geändert“ auf Wunsch die Felder,
   deren Änderung zählt.
3. Geben Sie unter **Und** die Bedingung ein, z. B. `status = 'bestätigt'`, oder lassen Sie sie leer.
4. Unter **Dann: Nachricht an mich** stehen Titel und Text der Nachricht; `{{name}}` setzt den Wert eines Felds ein.
5. Speichern Sie. Die Regel gilt sofort, eine Freigabe braucht es nicht.

Die Nachricht erscheint in der Glocke mit einem Link auf den Datensatz. **Nicht gemeldet** werden Ihre eigenen
Änderungen und Datensätze, die Sie nicht sehen dürfen. Ändern sich viele Datensätze auf einmal, etwa bei einem Import,
erhalten Sie fünf einzelne Nachrichten und dann eine Sammelnachricht. Eine persönliche Regel ändert nie Daten. Mit
dem Schalter **Aktiv** schalten Sie sie ab; die Verwaltung der App kann sie ebenfalls abschalten. Für Erinnerungen
nach Datum („eine Woche vor dem Termin“) eignet sich ein persönlicher Lauf mit Zeitplan, nicht eine Regel, weil eine
Regel nur beim Speichern wirkt.

### 4.20 Prozesse starten

Ein **Prozess** ist ein Ablauf, der warten kann: Er tut etwas, wartet auf einen Zeitpunkt und macht danach von selbst
weiter. Ein Beispiel ist **„Rechnung nachfassen“** der Musikschule: Der Prozess wartet bis einige Tage nach der
Fälligkeit einer Rechnung und meldet der Verwaltung, wenn dann noch ein Betrag offen ist. Prozesse richtet die
Administration ein (Administratorhandbuch, Kapitel 19); Sie starten sie unter **Automatisierung › Prozesse**. Dort
sehen Sie die Prozesse, die Sie starten dürfen.

1. **Starten:** **„Starten“** in der Zeile des Prozesses öffnet den Dialog. Oben steht **„Was dieser Prozess tut“** in
   Sätzen, darunter füllen Sie die **Parameter** aus, z. B. die Rechnung und die Zahl der Tage. Derselbe Prozess darf
   mehrmals gleichzeitig laufen, etwa einmal je Rechnung; „Starten“ ist deshalb nie gesperrt.
2. **Warten:** Die Seite der Instanz zeigt den Zustand **„Wartet“** und die Zeile **„Wartet bis … Danach läuft die
   Instanz von selbst weiter.“** Sie dürfen die Seite verlassen. Ist die Zeit um, läuft der Prozess innert weniger
   Minuten weiter.
3. **Ergebnis:** Das Protokoll auf der Seite der Instanz zeigt jeden Schritt, auch den Wartepunkt und welchen Zweig
   eine Bedingung genommen hat. Scheitert ein Schritt nach einer Wartezeit, erhalten Sie eine Mitteilung in der Glocke
   mit einem Link auf die Instanz. Haben Sie die Seite verlassen, meldet die Glocke mit dem Namen des Prozesses, wenn
   er fertig, fehlgeschlagen oder angehalten ist. Solange er an einem Wartepunkt steht, meldet sie nichts: Er ist
   dann nicht fertig; eine Aufgabe für Sie meldet sich selbst mit „Neue Aufgabe“. Schickt Ihnen der Prozess am Ende
   selbst eine Nachricht (etwa „Wiedervorlage: …“), entfällt die Meldung „ist fertig“.

**„Abbrechen“** beendet die Instanz; was sie bisher getan hat, bleibt bestehen. Eine Vorschau wie
beim Lauf gibt es bei Prozessen nicht. Nach einer Wartezeit handelt der Prozess nicht mehr in Ihrem Namen, sondern mit
den Rechten, die die Administration für ihn freigegeben hat; im Verlauf der Datensätze steht dann keine Person.

**Schritt wiederholen und zurücknehmen:** Ist ein Prozess, den Sie gestartet haben, an einem Fehler in einem Schritt
fehlgeschlagen, zeigt die Seite der Instanz **„Schritt wiederholen“**. Ist die Ursache behoben (zum Beispiel ein
fehlender Wert im Datensatz), läuft der gescheiterte Abschnitt damit noch einmal; was er beim ersten Versuch
geschrieben hatte, war nicht gespeichert. Den Knopf gibt es nicht, wenn der Prozess sich selbst mit einer Meldung
beendet hat. **„Zurücknehmen“** stellt nach dem Ende wie beim Lauf (Abschnitt 4.12) die alten Werte wieder her, samt
dem, was Unterprozesse geändert haben; Mitteilungen, Dokumente, vergebene Nummern und Aufgaben bleiben. Bei Prozessen,
die von selbst gestartet sind, wiederholt und nimmt die Administration zurück.

**Prozesse, die von selbst starten:** Manche Prozesse laufen **für einen Datensatz** und starten, ohne dass Sie etwas
tun: beim Speichern (in der Musikschule **„Zahlung überwachen“**, sobald eine Rechnung auf „Versendet“ wechselt) oder
über den Knopf einer Regel (Abschnitt 4.18). Solche Prozesse haben kein „Starten“. Ihre Instanz steht auf **„Wartet
auf Datensatz“**, und die Seite nennt, worauf: **„Wartet auf Rechnungen: R-2026-014, längstens bis …“**. Sobald der
Datensatz die Bedingung erfüllt (hier: nichts mehr offen) oder die Frist erreicht ist, läuft der Prozess von selbst
weiter. Je Datensatz läuft derselbe Prozess nur einmal; wird der Datensatz gelöscht, endet die Instanz als
abgebrochen. Manche dieser Prozesse starten Sie auch selbst am Datensatz, mit **„Workflow starten“**
([4.23](#423-workflows-am-datensatz)).

**Prozesse mit Unterprozessen:** Ein Prozess kann andere Prozesse starten. In der Musikschule startet **„Offene
Rechnungen überwachen“** für jede versendete Rechnung mit offenem Betrag den Prozess „Zahlung überwachen“; Rechnungen,
die schon überwacht werden, überspringt er. Ist eine Rechnung schon mehr als zehn Tage überfällig, kommt die
Erinnerung sofort, bei jedem Start erneut. Seine Seite zeigt danach **„Je Treffer: … verarbeitet · … mit Fehler“** und
unter **„Unterprozesse“** die gestarteten Instanzen; deren Seite nennt unter **„Aufgerufen von“** den Prozess, der sie
gestartet hat. Wartet ein Prozess auf einen Unterprozess, steht er auf **„Wartet auf Unterprozess“** mit einem Link
**„Zum Unterprozess“** und läuft weiter, sobald dieser endet. Brechen Sie ihn ab, wird der Unterprozess, auf den er
wartet, mit abgebrochen. Manche Prozesse startet die Administration auch zu festen Zeiten (Zeitplan).

**Prozesse mit Aufgaben:** Ein Prozess kann auf Sie oder Ihre Kolleginnen und Kollegen warten, etwa auf eine Freigabe.
In der Musikschule fragt **„Zahlungsaufschub“** zuerst Sie nach Grund und Anzahl Tagen und legt den Antrag dann der
Rolle „Schulleitung“ zur Freigabe vor. Die Instanz steht dabei auf **„Wartet auf Aufgabe“**, die Seite nennt die
Aufgabe mit einem Link **„Zur Aufgabe“**. Wie Sie eine Aufgabe erledigen, steht im nächsten Abschnitt.

### 4.21 Meine Aufgaben

Unter **Meine Aufgaben** (im Menü gleich nach dem Dashboard) stehen die Aufgaben, die Ihnen oder einer Ihrer Rollen
zugewiesen sind, aus allen Apps, zu denen Sie Zugang haben. Aufgaben entstehen in Prozessen (Freigeben, Eingeben)
und durch Regeln und Läufe, die Ihnen etwas zu erledigen geben. Eine neue Aufgabe meldet die Glocke mit **„Neue
Aufgabe“**; das Widget **„Meine Aufgaben“** im Dashboard zeigt die offenen, die nächste Frist zuerst, und im Kopf ihre
Anzahl.

- **Liste:** Aufgabe, App, Datensatz (mit Link, wenn Sie ihn sehen dürfen), Frist (überfällig rot), Zustand und an
  wen sie geht. Der Filter zeigt offene oder erledigte Aufgaben; erledigte sehen Sie, wenn Sie sie selbst erledigt
  haben.
- **Seite einer Aufgabe:** ein Klick öffnet sie mit Beschreibung, Datensatz und Prozess. Geht es um einen
  bestimmten Datensatz, steht er als Link direkt unter der Beschreibung und öffnet sich in einem neuen Tab; die Aufgabe
  bleibt offen, und Sie erledigen sie danach. Je nach Art:
  - **Freigabe:** **„Freigeben“** oder **„Ablehnen“**, jeweils mit einer Bemerkung.
  - **Eingabe:** **„Ausfüllen“** öffnet die Felder, die der Prozess braucht (z. B. Grund und Anzahl Tage);
    **„Absenden“** schickt sie ab.
  - **Erledigen:** **„Erledigt“**, wenn Sie die Aufgabe ausgeführt haben.
  - **Zur Kenntnis nehmen:** **„Zur Kenntnis genommen“** mit einer Bemerkung; ablehnen lässt sich eine solche Aufgabe
    nicht.
- **Wer erledigt:** Geht eine Aufgabe an eine Rolle, sehen sie alle mit dieser Rolle; wer zuerst erledigt, erledigt
  für alle. Danach läuft der Prozess sofort weiter. Im Verlauf der Datensätze stehen Sie als Person, die das
  ausgelöst hat; der Prozess arbeitet aber mit den Rechten, die die Administration für ihn freigegeben hat.
- **Frist:** Ist die Frist erreicht, erinnert die Glocke einmal mit **„Frist erreicht“**; die Aufgabe bleibt offen,
  ausser der Prozess sieht für diesen Fall etwas anderes vor (dann steht sie auf „Abgelaufen“).
- **Nicht mehr offen:** Wird der Prozess abgebrochen, steht die Aufgabe auf „Abgebrochen“. Eine Aufgabe zu einem
  Datensatz, den Sie nicht sehen dürfen, erscheint bei Ihnen nicht.

### 4.22 Prozesse mit dem Assistenten

Geht es in Ihrer Bitte um **später**, baut der Assistent statt eines Laufs einen **Prozess**, z. B. „Erinnere mich in
zwei Wochen an diese Rechnung und frag mich dann, ob ich mahnen soll“, „Sag mir Bescheid, sobald die Rechnung bezahlt
ist; ist sie in drei Wochen noch offen, leg mir eine Aufgabe an“. Meinen Sie einen bestimmten Datensatz, wählen Sie ihn
zuerst auf der Auswahlkarte ([4.14](#414-läufe-des-assistenten)). Wie bei einem Lauf ist bis zur Freigabe nichts
geändert.

- **Was ein solcher Prozess kann:** warten (eine Zeit lang, bis zu einem Datum oder bis ein Datensatz eine Bedingung
  erfüllt, mit Frist), Sie fragen (Ja/Nein oder Eingabe, in **Meine Aufgaben**, [4.21](#421-meine-aufgaben)), Ihnen
  eine Aufgabe anlegen, Ihnen eine Mitteilung schicken, Datensätze ändern und einen Prozess starten, den Sie selbst
  starten dürfen. Mitteilungen und Aufgaben gehen nur an Sie.
- **Ansehen:** Die Seite zeigt, was der Prozess tut, und einen **Probelauf** bis zum ersten Wartepunkt („Der
  Probelauf ist bis zum ersten Wartepunkt gekommen …“); gespeichert wurde nichts.
- **Freigeben:** Im Abschnitt „Freigabe“ wählen Sie **„Laufzeit bis“**, vorbelegt mit 30 Tagen ab heute, höchstens
  30 Tage. Löscht der Prozess später Datensätze oder ändert er alle, auf die eine Bedingung passt, fragt er Sie davor
  noch einmal; ohne diese Rückfrage lässt SAFT den Vorschlag nicht zu. **„Freigeben und ausführen“** startet ihn.
- **Während er läuft:** Der Prozess arbeitet auch nach jeder Wartezeit **als Sie**, mit Ihren Rechten zu diesem
  Zeitpunkt. Die Seite nennt, worauf er wartet, und **„Läuft längstens bis …“**. Mit **„Laufzeit verlängern“** setzen
  Sie ein neues Ende, wieder höchstens 30 Tage ab heute.
- **Angehalten:** Ist die Laufzeit um, ist Ihr Konto deaktiviert oder fehlt Ihnen das Recht *KI-Assistent: Daten bearbeiten*, hält
  SAFT den Prozess fest (**„Angehalten: Laufzeit oder Recht“**) und meldet es Ihnen und der Verwaltung der App in der
  Glocke. Mit **„Fortführen“** wählen Sie ein neues Ende, und er macht weiter; fehlt ein Recht, brauchen Sie es zuerst
  wieder. **„Abbrechen“** geht immer.
- **Finden:** unter **Automatisierung › Prozesse** im Reiter **„Einmalig“** (Filter „Art“ auf „Prozess“),
  ebenso über die Karte im Chat (**„Prozess öffnen“**). Den Stand fragen Sie den Assistenten im selben Gespräch
  („Worauf wartet mein Prozess?“).

**E-Mails, Auswertungen, Dateien und Arbeiten:** Läufe und Prozesse des Assistenten können auch über die Datensätze
hinaus wirken, z. B. „Schick mir die Auswertung der offenen Rechnungen als Datei“ oder „Ist die Rechnung in 14 Tagen
noch offen, frag mich und schick dann eine Mahnung an die Kontaktperson“.

- **Was dazugehört:** E-Mails an Sie, an Personen aus einem Feld oder an die Adresse aus einem Feld (z. B. der
  E-Mail-Adresse der Kontaktperson); Dokumente mit Versand; eine Auswertung als Datei, als Anhang an Sie oder an einen
  Datensatz; Dateien an Datensätzen anhängen oder entfernen; Exporte, Importe und Arbeiten, die nur lesen; eigene
  Auswertungen anlegen, ändern oder löschen (nicht geteilt, ohne Menüeintrag). Adressen tippt der Assistent nie selbst
  ein, an Rollen schickt er nichts, und Anhänge gehen nur an Sie.
- **Ansehen:** Der Probelauf versendet nichts, startet keine Arbeit und behält keine Datei. Er zeigt, an wie viele
  Adressen E-Mails gingen („Versandt wurde nichts.“), und welche Dateien entstünden, mit ihrer Zeilenzahl. Jeder
  Versand ist ein **heikler Schritt** mit Betreff und Empfängern; Sie bestätigen ihn mit dem Häkchen.
- **Freigeben:** Versendet der Vorschlag etwas, steht im Abschnitt „Freigabe“ **„Höchstens so viele E-Mails
  versenden“** mit **0**. Ohne Ihre Angabe geht nichts hinaus: Setzen Sie die Zahl auf mindestens 1, sonst lässt SAFT
  die Freigabe nicht zu. Ist die Zahl erreicht, hält der Lauf bzw. Prozess an. Für die Freigabe brauchen Sie die
  Rechte für den Versand (*E-Mails: versenden*, *Dokumente: versenden*), den Export, den Import bzw. die Arbeit.
- **Später fehlt ein Recht:** Fehlt Ihnen nach einer Wartezeit das Recht für einen Schritt, z. B. *E-Mails:
  versenden*, hält SAFT den Prozess fest (**„Angehalten: Laufzeit oder Recht“**); die Seite nennt den Schritt. Haben
  Sie das Recht wieder, setzt **„Fortführen“** genau dort fort.
- **Zurücknehmen:** Versandte E-Mails, erzeugte Exporte und gestartete Arbeiten bleiben; die Nachfrage nennt sie.

Einen Prozess des Assistenten können Sie nicht „für mich speichern“; das geht nur bei Läufen
([4.15](#415-läufe-speichern-und-für-alle-beantragen)). Vorschläge eines KI-Modells können Fehler enthalten: Prüfen Sie
Zusammenfassung und Probelauf, bevor Sie freigeben.

### 4.23 Workflows am Datensatz

Manche Abläufe beginnen bei einem bestimmten Datensatz: eine Rechnung freigeben lassen, zu einem Schüler eine Angabe
einholen. Hat die Administration einen solchen Prozess eingerichtet (Administratorhandbuch, Kapitel 19, „Start von Hand
am Datensatz“), starten Sie ihn direkt in der Datenliste.

1. **Starten:** In der Zeile des Datensatzes das Symbol **„Workflows“** (bzw. der Knopf unten in den Details), im Dialog
   dann **„Workflow starten“**. So sehen Sie vorher, ob schon etwas läuft. Danach erscheinen **„Was dieser Prozess tut“** und die Angaben, die der Prozess braucht; gibt es mehrere, wählen Sie zuerst unter **„Workflow“**.
   - **Person:** Die Auswahl mit Suche bietet nur aktive Personen der App an, die diesen Datensatz sehen dürfen. So
     entsteht keine Aufgabe, die niemand öffnen kann.
   - **Auswahlliste:** Wo der Prozess feste Werte vorsieht (z. B. „hoch“ oder „normal“), wählen Sie einen davon.

   **„Starten“** legt die Instanz an; die gewählte Person findet ihre Aufgabe unter **Meine Aufgaben**
   ([4.21](#421-meine-aufgaben)).
2. **Mehrere Datensätze:** Markieren Sie die Zeilen und wählen Sie oben **„Workflow starten“**. Der Dialog nennt die
   Anzahl (höchstens 50 auf einmal); je Datensatz entsteht eine Instanz. Wo derselbe Workflow schon läuft oder ein
   Datensatz für Sie nicht sichtbar ist, überspringt SAFT ihn und sagt es in der Meldung.
3. **Wo steht es?** Derselbe Dialog **„Workflows“** ist die Übersicht des Datensatzes; nach dem Start steht der neue
   Workflow gleich darin:
   - **Laufend:** Workflow, Zustand mit „seit …“, **Zuständig** (Person oder Rolle) mit **„Aufgabe öffnen“**, wenn Sie
     die Aufgabe sehen dürfen, und wer wann gestartet hat.
   - **Abgeschlossen:** die letzten zehn mit **Ergebnis**, bei einer Freigabe „freigegeben“ oder „abgelehnt“ mit der
     Bemerkung.

   Ohne das Recht zu starten zeigt der Dialog nur diesen Stand.
4. **Zurückziehen:** Haben Sie den Workflow gestartet, steht in der Zeile **„Zurückziehen“**. Nach der Nachfrage wird
   er abgebrochen; offene Aufgaben entfallen, was schon geschehen ist, bleibt.

Den Abschnitt „Workflows“ sehen alle, die den Datensatz sehen; den Namen eines Workflows als Link zur Instanz nur, wer
sie sehen darf. Starten können Sie nur Workflows, für die Sie das Recht haben.

**Häufige Workflows:** Oft hat die Administration eines der mitgelieferten Muster eingeschaltet. Was Sie beim Start
angeben und was Sie danach bekommen:

- **Freigabe einholen:** zuständige Person (falls gefragt), Frist und Bemerkung. Die Person bekommt „Bitte freigeben:
  …“; Sie erfahren in der Glocke „Freigegeben: …“ oder „Abgelehnt: …“ mit ihrer Bemerkung.
- **Angabe einholen:** zuständige Person (falls gefragt), Ihre Frage und Frist. Die Antwort kommt als „Angabe erhalten:
  …“ in die Glocke.
- **Wiedervorlage an mich:** Datum und Bemerkung. An diesem Tag erinnert die Glocke mit „Wiedervorlage: …“.
- **Zur Kenntnis mit Bestätigung:** eine Bemerkung. Die Rolle bestätigt mit „Zur Kenntnis genommen“; Sie erfahren es
  mit ihrer Bemerkung.

### 4.24 Seite „Automatisierung“

Unter **Automatisierung › Übersicht** sehen Sie auf einer Seite alle Läufe und Prozesse der aktuellen App, die Sie
starten dürfen. Die Seite folgt der App, die Sie oben gewählt haben; ohne gewählte App bittet sie darum.

1. **Reiter „Starten“:** Oben steht **„Braucht mich“**, wenn etwas auf Sie wartet: offene Aufgaben (Link zu **Meine
   Aufgaben**, [4.21](#421-meine-aufgaben)) und Vorschauen Ihrer Läufe, die noch nicht bestätigt sind, mit dem Datum,
   an dem sie verfallen.
2. **Kacheln nach Gruppen:** Darunter stehen die Kacheln, geordnet nach den Gruppen, die die Administration angelegt
   hat (z. B. „Fakturierung“); was keiner Gruppe angehört, steht unter **„Weitere“**, Ihre persönlichen Läufe unter
   **„Meine Automatisierungen“**. Eine Kachel zeigt Name, Art (Lauf oder Prozess), Beschreibung, wann sie zuletzt lief
   und mit welchem Ergebnis (bzw. „Noch nie gelaufen“), den nächsten Termin und bei Prozessen, wie viele gerade laufen
   und warten.
3. **Knopf der Kachel:** Er hängt vom Zustand ab.
   - **„Starten“** öffnet denselben Dialog wie in der Liste ([4.12](#412-läufe-starten), [4.20](#420-prozesse-starten)).
   - **„Vorschau öffnen“**: Eine Vorschau dieses Laufs wartet auf Sie.
   - **„Läuft“**: Der Lauf ist gerade unterwegs; der Knopf öffnet ihn.
   - **„Zur Tabelle“**: Der Prozess startet an einem Datensatz ([4.23](#423-workflows-am-datensatz)).
   - Dazu die Links **„Instanzen“** (bei Prozessen) bzw. **„Letzter Lauf“**.
4. **Reiter „Handlungsbedarf“:** Nur wer Läufe und Prozesse verwaltet oder überwacht, sieht ihn. Er zeigt, was
   Aufmerksamkeit braucht: Fehlgeschlagenes der letzten 7 Tage, Angehaltenes, ungültige Freigaben, offene Anträge und
   Regeln mit Fehlern, je höchstens fünf Einträge. **„Alle anzeigen“** öffnet die passend gefilterte Liste
   **Automatisierung › Überwachung**, in der Sie eingreifen.

Dieselben Kacheln zeigt die Karte **„Automatisierung“** auf dem Dashboard, mit dem Link **„Alle anzeigen“** auf diese
Seite.

Wer Läufe und Prozesse verwaltet oder überwacht oder Rollen ansehen darf, findet oben rechts den Knopf **„Wer darf
was“**: eine Tabelle, welche Rolle der App welchen Lauf oder Prozess starten darf (direkt oder über die Gruppe) und wo
sie in Aufgaben zuständig ist. Sie dient nur zum Lesen. Ob Sie selbst etwas starten dürfen, zeigen die Kacheln: Eine
Kachel sehen Sie, wenn Ihre Rolle den Lauf oder Prozess starten darf oder die ganze Gruppe.

---

## Anhang A – Feldtypen

| Typ | Beispiel | Besonderheiten |
|---|---|---|
| Text (einzeilig) | Firma, Artikelnummer | maximale Länge einstellbar; optional E-Mail- oder URL-Prüfung |
| Text (mehrzeilig) | Bemerkung | |
| URL (Link) | Projektordner in der Ablage, Webseite | vollständige Webadresse mit `https://` oder `http://`, beim Speichern geprüft; erscheint als Link, der in einem neuen Tab öffnet, auf Wunsch mit festem Linktext (z. B. „Ordner öffnen“). Listen kürzen lange Adressen, die ganze steht im Tooltip und in den Details. Gesucht, gefiltert, sortiert und exportiert wird die Adresse, nicht der Linktext |
| Ganzzahl | Lagerbestand, Jahr | Minimum/Maximum; **„Mit Tausendertrennzeichen“** abschalten für Jahre und Nummern („2024“ statt „2.024“) – wirkt in Tabellen, Details, Auswertungen und Export. Beim Import und bei MySQL-Spalten vom Typ `YEAR` für Jahreszahlen automatisch aus |
| Dezimalzahl | Preis | Stellen gesamt und Nachkommastellen; Minimum/Maximum |
| Ja/Nein | Aktiv | |
| Datum | Bestelldatum | |
| Datum und Uhrzeit | Zeitpunkt | |
| Auswahlliste | Status, Land | feste Werte mit Anzeige-Bezeichnung |
| Verknüpfung | Kunde einer Bestellung | Zieltabelle und angezeigtes Feld; Grundlage für Details und Vorschau |
| Benutzer | Verantwortlich, Lehrperson | eine Person aus der Benutzerverwaltung. Auswahl mit Suche (Name, E-Mail) aus den aktiven Benutzern mit einer Rolle der App, dazu Sie selbst; optional mit der anlegenden Person vorbelegt. Angezeigt wird der Name, ein gelöschter Benutzer als „gelöschter Benutzer (#5)“; Suche nach dem Namen, nicht sortierbar, Filter mit „(ich)“. Import über E-Mail oder Namen, in Auswertungen wie *Angelegt von*, in Dokumenten mit Namen bzw. E-Mail |
| Datei | Vertrag, Produktfoto | Bilder, PDF, Office-Dokumente, Text/CSV oder beliebige Dateien; Höchstgrösse und Anzahl je Feld; Vorschau in Liste und Details. Nicht im Import, im Export nur die Dateinamen (siehe [4.2](#42-datensätze-ansehen-anlegen-bearbeiten-löschen)) |
| Berechnet | Betrag = Menge × Einzelpreis | Ergebnis als Ganz- oder Dezimalzahl, Formel; wird beim Speichern berechnet, nicht eingegeben (siehe [Berechnete Felder](ADMIN_GUIDE.de.md#berechnete-felder)) |
| Nummernkreis | Rechnungsnummer R-2026-0042 | Muster mit Jahr, Monat und laufender Nummer, auf Wunsch je Belegart mit eigenem Zähler (z. B. V-2026-001 für Einnahmen, E-2026-001 für Ausgaben); wird beim Anlegen vergeben (oder erst, wenn eine Bedingung zutrifft, z. B. Status *Versendet*; bis dahin steht im Formular „wird vergeben, wenn …“), ist eindeutig und danach nicht änderbar (siehe [Nummernkreise](ADMIN_GUIDE.de.md#nummernkreise)) |

---

## Anhang B – Glossar

| Begriff | Erklärung |
|---|---|
| **App** | Fachanwendung, z. B. „Shop“ oder „Lager“: Tabellen, Menüs, Auswertungen und Rollen, die zusammengehören; Wechsel über den Umschalter oben |
| **Single Sign-On (SSO)** | Anmeldung über ein zentrales Firmenkonto statt eines eigenen Passworts |
| **Identity Provider (IdP)** | Der Dienst, der beim SSO die Anmeldung durchführt, z. B. Microsoft Entra ID |
| **Entra ID** | Microsofts Identitätsdienst (früher Azure Active Directory) |
| **SAML** | Ein verbreiteter Standard für SSO |
| **Master-Detail** | Darstellung eines Datensatzes (Master) mit den ihm zugeordneten Datensätzen (Details) |
| **Soft Delete** | „Löschen“ als Markierung; der Datensatz bleibt wiederherstellbar |
| **Audit / Änderungsprotokoll** | Lückenlose Aufzeichnung aller Änderungen |
| **Vorgabesprache** | Deutsch; gilt, wenn weder Konto noch Browser eine angebotene Sprache festlegen, und als Ersatz für fehlende Übersetzungen |
| **CSV** | Textdatei mit durch Trennzeichen getrennten Werten; von Excel und anderen Programmen lesbar |
