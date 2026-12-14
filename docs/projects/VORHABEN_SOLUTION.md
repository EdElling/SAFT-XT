# Lösungskonzept Vorhaben auf SAFT XT (schlanke Fassung der Projektliste)

Stand: 14.12.2026 · Status: **Entwurf**, Grundlage [Produkt-Spezifikation Projektliste](PROJECT_LIST_SPEC.md) (26.11.2026) und SAFT XT **0.18.0** (Stand `main`) · Verwendung: Fachkonzept der App im App-Designer (*Apps › Neue App gestalten › Fachkonzept hinterlegen*) · Alternative zum [Lösungskonzept Projektliste](PROJECT_LIST_SOLUTION.md) (11.12.2026), das die Excel-Liste eins zu eins abbildet

## Inhalt

- [1. Zweck und Lesart](#1-zweck-und-lesart)
- [2. Use Cases](#2-use-cases)
- [3. Leitgedanken](#3-leitgedanken)
- [4. Schritt Datenmodell](#4-schritt-datenmodell)
- [5. Schritt Auswertungen](#5-schritt-auswertungen)
- [6. Schritt Menüs](#6-schritt-menüs)
- [7. Schritt Rollen](#7-schritt-rollen)
- [8. Regeln und Lauf](#8-regeln-und-lauf)
- [9. Nacharbeiten von Hand](#9-nacharbeiten-von-hand)
- [10. Datenübernahme aus Excel](#10-datenübernahme-aus-excel)
- [11. Abdeckung und bewusste Abstriche](#11-abdeckung-und-bewusste-abstriche)
- [12. Beim Umsetzen zu prüfen](#12-beim-umsetzen-zu-prüfen)
- [13. Vorgehen](#13-vorgehen)

## 1. Zweck und Lesart

Das Dokument beschreibt eine App, mit der ein Team Issues, Projekte und Teilprojekte führt, und dient dem
KI-Assistenten auf der Seite «App gestalten» als Fachkonzept. Sie deckt die wesentlichen Use Cases der Projektliste
mit **4 Tabellen und 17 Eingabefeldern** ab; das Lösungskonzept Projektliste braucht dafür 10 Tabellen und rund 60
Felder. Der Preis sind die Abstriche in Abschnitt 11. Die Abschnitte 4 bis 7 folgen den Schritten des App-Designers.

**Hinweise an den Assistenten**

- Technische Namen stehen in `code` und sind ohne Präfix angegeben; das Präfix der App ist `vh`, SAFT setzt es davor
  (`vorhaben` → `vh_vorhaben`). Formeln über Kind-Tabellen nennen den Namen mit Präfix (`vh_notiz`).
- Auswahlwerte stehen als `wert` «Bezeichnung». Gespeichert wird der Wert, angezeigt die Bezeichnung.
- Die Spalte «Beschreibung» ist als Feldbeschreibung zu übernehmen; sie ist der Hilfetext im Formular und die
  Wissensquelle der Assistenten.
- Lege keine Felder an, die hier nicht stehen. Datum und Verfasser einer Notiz, «zuletzt geändert» und der Verlauf
  kommen aus den Systemspalten und dem Änderungsprotokoll.

## 2. Use Cases

| Nr. | Use Case | Wer | Spezifikation |
| --- | --- | --- | --- |
| U1 | Vorhaben erfassen oder als Idee einreichen; es erhält eine Kennung | Team, Mitwirkende | F-01 bis F-03, O-05 |
| U2 | Bewerten und vergleichen: Must-do, Nutzen, Aufwand ergeben eine Rangfolge | Team | Ziel 2, R-02, R-03 |
| U3 | Grob planen (Start, Ende, Frist) und sehen, was parallel läuft | Team | Ziel 3, A-06 |
| U4 | Stand nachführen: Status, nächster Schritt, Notiz | Team | F-06, F-09 |
| U5 | In Teilprojekte und Aufgaben gliedern | Team | O-02 |
| U6 | Festhalten, für wen das Vorhaben ist und wer zu involvieren oder zu informieren ist | Team | F-05, Ziel 5 |
| U7 | Überblick: offen, abgeschlossen, je Stelle, meine; suchen und filtern | alle | A-01 bis A-05, F-07 |
| U8 | Nach oben berichten (Themenliste, Export) | Leitung | Ziel 6, A-07 |
| U9 | Nachvollziehen, wer wann was geändert hat | alle | F-10, N-03 |
| U10 | Lücken und Verzug erkennen, an Fristen erinnert werden | Team | F-11, O-10, O-14 |

## 3. Leitgedanken

1. **Ein Objekt für alles.** Issue, Projekt, Teilprojekt und Aufgabe sind ein *Vorhaben*; sie unterscheiden sich in
   der Art und in der Ebene (`teil_von`). Eine Neuanforderung oder ein Incident ist selbst ein Vorhaben (O-06), ein
   nächster Schritt, den jemand verfolgen will, ein Teilvorhaben der Art «Aufgabe».
2. **Nichts erfassen, was SAFT schon weiss.** Datum und Verfasser einer Notiz sind *Angelegt am/von*, «Stand
   aktualisiert» ist *Geändert am/von*, das Schrittprotokoll ist der Verlauf des Felds «Nächster Schritt».
3. **Eine Beziehung für alle Beteiligten.** Auftraggebende OE, zu involvierende und zu informierende Stellen sind
   dieselbe Verknüpfung mit einer Rolle.
4. **Leer heisst offen.** Kein Auswahlwert «offen», «tbd» oder «unbekannt»; ein leeres Feld sagt dasselbe und fällt in
   der Liste «Zu klären» auf.
5. **Keine Namen als Text.** Personen kommen nur als Benutzer-Feld und in den Systemspalten vor; keine Tabelle ist
   personenbezogen.

```
vorhaben ──┬── notiz
(teil_von) └── beteiligung ── stelle
```

## 4. Schritt Datenmodell

App: Name **Vorhaben**, Präfix `vh`, Symbol *Liste*.

### 4.1 Tabelle `vorhaben` «Vorhaben»

Ein Projekt, ein Teilprojekt, eine Anforderung, eine Störung oder eine Aufgabe. Anzeigefelder für Verknüpfungen auf das
Vorhaben: `nr` und `titel`, Trennzeichen Leerzeichen («V007 Lohnlauf neu»).

| Feld | Bezeichnung | Typ | Einstellungen | Beschreibung |
| --- | --- | --- | --- | --- |
| `nr` | Nr. | Nummernkreis | Muster `V{000}`, Neubeginn nie | Eindeutige Kennung, wird beim Anlegen vergeben; ein Projektordner trägt dieselbe Nummer |
| `titel` | Titel | Text, 80 | Pflicht, durchsuchbar | Kurzer Titel, wie er in Listen und im Zeitstrahl steht |
| `beschreibung` | Beschreibung | Text mehrzeilig | durchsuchbar | Worum es geht, erwarteter Nutzen, Begründung eines Must-do, Abhängigkeiten |
| `art` | Art | Auswahlliste | Pflicht; `projekt` «Projekt», `erweiterung` «Erweiterung», `aenderung` «Änderung», `anfrage` «Anfrage», `stoerung` «Störung», `aufgabe` «Aufgabe» | Projekt: eigenes Vorgehen mit mehreren Beteiligten. Erweiterung: neue Funktion. Änderung: bestehende Funktion anpassen. Anfrage: Auskunft oder Dienstleistung ohne Systemänderung. Störung: etwas geht nicht wie vorgesehen. Aufgabe: einzelner Schritt, meist Teil eines Vorhabens |
| `teil_von` | Teil von | Verknüpfung → `vorhaben` | Anzeigefelder `nr`, `titel` | Übergeordnetes Vorhaben, wenn dieses ein Teilprojekt oder eine Aufgabe ist |
| `status` | Status | Auswahlliste | Pflicht, Vorgabe `idee`; `idee` «Idee», `abklaerung` «In Abklärung», `geplant` «Geplant», `in_arbeit` «In Arbeit», `wartend` «Wartend», `erledigt` «Erledigt», `verworfen` «Verworfen» | Idee: eingereicht, noch nicht beurteilt. In Abklärung: Nutzen, Aufwand und Vorgehen werden geklärt. Geplant: beschlossen, noch nicht begonnen. In Arbeit: wird umgesetzt, getestet oder eingeführt. Wartend: blockiert, Grund im nächsten Schritt. Erledigt: abgeschlossen. Verworfen: zurückgestellt oder abgelehnt, Grund als Notiz |
| `must_do` | Must-do | Ja/Nein | | Muss umgesetzt werden: regulatorisch, externe Frist oder vertraglich |
| `nutzen` | Nutzen | Auswahlliste | `tief` «Tief», `mittel` «Mittel», `hoch` «Hoch» | Einschätzung des Nutzens; leer, solange niemand eingeschätzt hat |
| `aufwand` | Aufwand | Auswahlliste | wie `nutzen` | Einschätzung von Zeit, Ressourcen und Komplexität; leer, solange offen |
| `verantwortlich` | Verantwortlich | Benutzer | mit der anlegenden Person vorbelegen | Person, die das Vorhaben führt |
| `start` | Start | Datum | | Geplanter Beginn; leer heisst noch offen |
| `ende` | Ende | Datum | | Geplantes Ende; leer heisst noch offen |
| `frist` | Frist | Datum | | Zugesagter oder vorgegebener Termin (heute «Soll-Termin») |
| `naechster_schritt` | Nächster Schritt | Text, 255 | durchsuchbar | Was als Nächstes geschieht und durch wen; wird überschrieben, die früheren Stände zeigt der Verlauf |
| `link` | Link | Text, 500 | URL-Prüfung | Adresse des Projektordners oder der Unterlagen |
| `referenz` | Referenz | Text, 100 | durchsuchbar | Kennungen in anderen Listen, z. B. «P018, NA-008» |
| `portfolio` | Auf Themenliste | Ja/Nein | | Das Vorhaben wird an die übergeordnete Themenliste gemeldet |

**Tabellenregel:** `ende >= start`, nur prüfen, wenn beide Seiten gefüllt sind; Meldung «Ende darf nicht vor Start
liegen».

**Berechnete Felder**

| Feld | Bezeichnung | Ergebnis | Formel | Zweck |
| --- | --- | --- | --- | --- |
| `offen` | Offen | Ganzzahl | `if(status = 'erledigt' or status = 'verworfen', 0, 1)` | steuert alle Sichten (U7) |
| `rang` | Rang | Ganzzahl | `if(must_do, 10, if(nutzen_zahl = 0 or aufwand_zahl = 0, 0, 3 * nutzen_zahl - aufwand_zahl + 1))`, darin steht `nutzen_zahl` für `if(nutzen = 'hoch', 3, if(nutzen = 'mittel', 2, if(nutzen = 'tief', 1, 0)))` und `aufwand_zahl` für dasselbe mit `aufwand` (ausgeschrieben einsetzen, keine eigenen Felder) | Rangfolge (U2): Must-do 10, sonst 1 bis 9 (hoher Nutzen bei tiefem Aufwand = 9), 0 = nicht eingeschätzt |
| `luecke` | Zu klären | Ganzzahl | `if(offen = 1 and (rang = 0 or days_between(frist, ende) > 0), 1, 0)` | eine Prüfliste statt vier (U10): nicht eingeschätzt oder Ende nach der Frist; fehlende Verantwortliche und fehlendes Ende verhindert die Regel G-2 |

Die Formeln kommen ohne Prüfung auf leer aus: `isblank()` gibt es in Regeln und in der Auswahl eines Laufs, nicht in
berechneten Feldern, und ein Benutzer-Feld lässt sich dort nicht vergleichen.

### 4.2 Tabelle `notiz` «Notiz»

Eine Bemerkung zum Vorhaben. Wann und von wem sie stammt, sagen *Angelegt am* und *Angelegt von*.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `vorhaben` | Vorhaben | Verknüpfung → `vorhaben` | Pflicht |
| `text` | Text | Text mehrzeilig | Pflicht, durchsuchbar |

### 4.3 Tabelle `stelle` «Stelle»

Organisationseinheit oder externer Partner. Anzeigefeld `kuerzel`.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `kuerzel` | Kürzel | Text, 20 | Pflicht, eindeutig; z. B. FC, HR |
| `bezeichnung` | Bezeichnung | Text, 100 | Pflicht |

### 4.4 Tabelle `beteiligung` «Beteiligung»

Welche Stelle mit dem Vorhaben zu tun hat.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `vorhaben` | Vorhaben | Verknüpfung → `vorhaben` | Pflicht, beim Kopieren mitkopieren |
| `stelle` | Stelle | Verknüpfung → `stelle` | Pflicht |
| `rolle` | Rolle | Auswahlliste | Pflicht, Vorgabe `auftraggeber`; `auftraggeber` «Auftraggeber», `involvieren` «Involvieren», `informieren` «Informieren» |

**Master-Detail:** Unter einem Vorhaben die Reiter *Teilvorhaben* (über `teil_von`), *Notizen* und *Beteiligung*; unter
einer Stelle *Beteiligung*. Die Kaskade zeigt Liste und drei Detailebenen, also Vorhaben › Teilvorhaben › Aufgabe und
darunter noch deren Notizen.

## 5. Schritt Auswertungen

Sechs geteilte Auswertungen in einem Vorschlag plus eine Kennzahl. **Standardspalten:** Nr., Titel, Art, Status,
Must-do, Rang, Start, Ende, Frist, Verantwortlich, Stellen (Liste aus `beteiligung › stelle › kuerzel`), Nächster
Schritt. Die Spalte «Stellen» nennt alle beteiligten Stellen, gleich in welcher Rolle, weil eine Liste aus
Kind-Datensätzen keinen eigenen Filter hat; wer Auftraggeber ist, zeigt S-3.

| Nr. | Name | Grundtabelle | Filter | Spalten | Sortierung |
| --- | --- | --- | --- | --- | --- |
| S-1 | Offen nach Rang | Vorhaben | Offen = 1, Art ≠ Aufgabe | Standardspalten | Rang absteigend, Start aufsteigend |
| S-2 | Zeitstrahl | Vorhaben | wie S-1 | Nr., Titel, Rang, Verantwortlich | wie S-1; Darstellung Zeitstrahl: Beginn `start`, Ende `ende`, Marke `frist`, Farbe nach `rang`, Raster Monat |
| S-3 | Offen nach Stelle | Beteiligung | Rolle = Auftraggeber, Vorhaben › Offen = 1 | Stelle › Kürzel, dann Vorhaben › Nr., Titel, Status, Rang, Start, Ende, Frist | Stelle › Kürzel, Vorhaben › Rang absteigend |
| S-4 | Abgeschlossen | Vorhaben | Offen = 0 | Standardspalten, Geändert am | Geändert am absteigend |
| S-5 | Themenliste | Vorhaben | Offen = 1, Auf Themenliste = Ja | Nr., Titel, Status, Start, Ende, Frist, Nächster Schritt | Rang absteigend |
| S-6 | Zu klären | Vorhaben | Zu klären = 1 | Nr., Titel, Status, Rang, Verantwortlich, Ende, Frist | Rang absteigend |
| S-7 | Stand | Vorhaben | – | gruppiert nach Status; Anzahl und Maximum von *Geändert am* | Status |

«Meine Vorhaben» und «Offene Aufgaben» sind gespeicherte Filter der Datentabelle (Verantwortlich = ich, Offen = 1 bzw.
Art = Aufgabe), keine eigenen Auswertungen.

## 6. Schritt Menüs

```
Vorhaben
├── Vorhaben               (Datentabelle)
├── Offen nach Rang        (S-1)
├── Zeitstrahl             (S-2)
├── Offen nach Stelle      (S-3)
├── Abgeschlossen          (S-4)
├── Themenliste            (S-5)
├── Zu klären              (S-6, S-7)
└── Stellen                (Datentabelle)
```

Notizen und Beteiligungen haben keinen eigenen Eintrag; sie erscheinen unter dem Vorhaben.

## 7. Schritt Rollen

| Rolle | Für | Tabellenrechte | Weitere Rechte | Zeilenrecht |
| --- | --- | --- | --- | --- |
| `vh-team` «Team» | Applikationsteam | alle Tabellen: alle Rechte | Exportieren, Sammeländerung, Auswertungen ansehen und anlegen, Assistenten | – |
| `vh-mitwirkend` «Mitwirkende» | Fachbereiche | alle Tabellen anzeigen; Vorhaben und Notiz anlegen und bearbeiten | Auswertungen ansehen | Vorhaben ändern nur, wenn `status = 'idee'`; Notiz ändern und löschen nur, wenn `created_by = user()` |
| `vh-lesen` «Lesen» | Leitung, Portfolio | alle Tabellen anzeigen | Auswertungen ansehen, Exportieren | – |

Ausgeblendet für `vh-mitwirkend` und `vh-lesen`: «Zu klären» und «Stellen».

## 8. Regeln und Lauf

Drei Regeln an `vorhaben` (*Automatisierung › Regeln*), ein Lauf mit Zeitplan.

| Nr. | Wenn | Und | Dann |
| --- | --- | --- | --- |
| G-1 | vor dem Speichern, angelegt oder geändert | `changed(status) and status = 'erledigt' and isblank(ende)` | `set`: `ende ← today()` |
| G-2 | vor dem Speichern, angelegt oder geändert | `status = 'in_arbeit' and (isblank(verantwortlich) or isblank(ende))` | `reject`: «Ein Vorhaben in Arbeit braucht eine verantwortliche Person und ein geplantes Ende.» |
| G-3 | nach dem Speichern, geändert, Felder `status`, `verantwortlich`, `frist` | `verantwortlich <> user()` | `notify` an das Benutzer-Feld `verantwortlich`: «{{nr}} {{titel}} wurde geändert (Status {{status}}).» |

**Lauf «Fristen in 14 Tagen»:** Auswahl `offen = 1 and frist >= today() and frist <= add_days(today(), 14)`, Vorschau
überspringen, je Treffer `notify` an `verantwortlich`; Zeitplan wöchentlich am Montag.

## 9. Nacharbeiten von Hand

| Ort | Was |
| --- | --- |
| Table-Designer, `vorhaben` | `verantwortlich`: mit der anlegenden Person vorbelegen; Export, Import und Sammeländerung erlauben |
| Table-Designer, `beteiligung` | `vorhaben`: «Beim Kopieren mitkopieren» |
| Details | Reiter unter dem Vorhaben ordnen: Teilvorhaben, Notizen, Beteiligung |
| Datentabelle Vorhaben | Filter «Meine Vorhaben» und «Offene Aufgaben» speichern |
| Apps › Handbuch | eine Seite: Zweck, Arten, Status, Rang, Vorgehen beim Erfassen |
| Apps › Mitglieder | Personen den Rollen zuweisen |

## 10. Datenübernahme aus Excel

Drei Importe statt acht, in dieser Reihenfolge.

| Schritt | Tabelle | Inhalt und Bereinigung |
| --- | --- | --- |
| 1 | Stelle | die 8 OE und die 7 Spaltenköpfe «Involvieren/informieren» |
| 2 | Vorhaben | 31 Zeilen mit `nr` V001 bis V031. Thema → `titel` (gekürzt), langes Thema, Kurzbeschrieb, Nutzen/Ziel und Abhängigkeiten → `beschreibung`. Typ nach Abschnitt 4.1 (Incident → Störung, Service Request und Beratung → Anfrage, Change Request → Änderung; «tbd» → Anfrage). Die 14 Status auf 7: Neu, Idee, unbekannt → Idee; in Abklärung, Initialisierung → In Abklärung; in Planung, Beauftragt → Geplant; in Umsetzung, Testen, Einführen → In Arbeit; Wartend; Erledigt; Zurückgestellt, Abgelehnt → Verworfen mit Notiz. «???», «tbd» und «offen» → leer. Echte Projektnummern und NA/IN-Kennungen → `referenz`. «P009.1» → `teil_von` = Vorhaben mit P009. Text im Soll-Termin → `naechster_schritt` oder Notiz |
| 3 | Beteiligung | je OE aus «Für OE» eine Zeile mit Rolle Auftraggeber; je gefüllte Zelle der 7 Spalten eine Zeile mit Rolle Involvieren; «nein» entfällt, Namen von Ansprechpersonen entfallen |
| 4 | Notiz | Sammeltext je Vorhaben als eine Notiz, davor «Stand laut Excel vom …»; der offene nächste Schritt aktiver Vorhaben in `naechster_schritt` |

**Abnahme:** S-1, S-3 und S-4 zeigen dieselben Vorhaben wie die Pivot-Blätter 1.1, 1.4 sowie 2 und 3 zusammen.

## 11. Abdeckung und bewusste Abstriche

| Use Case | Lösung |
| --- | --- |
| U1 | Datentabelle Vorhaben, Nummernkreis; Mitwirkende reichen Ideen ein |
| U2 | `must_do`, `nutzen`, `aufwand` → `rang`; S-1 |
| U3 | `start`, `ende`, `frist`; S-2 |
| U4 | `status`, `naechster_schritt` mit Verlauf, `notiz` |
| U5 | `teil_von`, Reiter *Teilvorhaben*, Art «Aufgabe» |
| U6 | `beteiligung` mit Rolle; S-3 |
| U7 | S-1, S-3, S-4, gespeicherte Filter, Suche |
| U8 | S-5 mit Excel-Export |
| U9 | Verlauf, Änderungsprotokoll, *Geändert am/von*, S-7 |
| U10 | `luecke` und S-6, Regeln G-1 bis G-3, Lauf «Fristen in 14 Tagen» |

| Abstrich gegenüber der Spezifikation | Folge | Zurückholen |
| --- | --- | --- |
| Status und Typ sind Auswahllisten statt Tabellen mit Erklärung, Gruppe und Markierung (F-04, R-06, O-03) | Erklärung nur in Feldbeschreibung und Handbuch; neue Werte setzt die App-Verwaltung im Table-Designer; ein neuer Endstatus braucht die Formel `offen` | Tabelle `status` wie im Lösungskonzept Projektliste |
| 7 statt 14 Status (O-04) | «Testen» und «Einführen» sind «In Arbeit» | Werte ergänzen |
| Priorität wird gerechnet, nicht gesetzt (O-01) | kein Übersteuern von Hand | Feld `prioritaet`, `rang` rechnet damit |
| Eine Nummer `V…` statt Vorhaben- und Projektnummer (F-02, R-01) | alte P-Nummern stehen in `referenz`; «P009.1» gibt es nicht mehr als Kennung | zweiter Nummernkreis mit Bedingung |
| Thema und Kurztitel sind ein Feld von 80 Zeichen | lange Titel wandern in die Beschreibung | – |
| Keine Ansprechperson und Bemerkung je Beteiligung (F-05) | nur die Stelle | Feld `bemerkung`; mit Namen wird die Tabelle personenbezogen |
| Keine datierten Schritte mit Erledigt-Zeichen (F-06) | Verlauf von `naechster_schritt` oder Teilvorhaben der Art «Aufgabe» | – |
| Keine Feiertage, Dauer nicht als Spalte (R-05, O-09) | Zeitstrahl in Kalendertagen | berechnetes Feld `days_between(start, ende)` |
| Kein Feld Herkunft, «Auf Portfolioliste» nur Ja/Nein (O-12, O-07) | – | – |
| Abhängigkeiten als Text in der Beschreibung (O-13) | nicht auswertbar | Status «Wartend» und `teil_von` decken die häufigen Fälle |

## 12. Beim Umsetzen zu prüfen

| Nr. | Punkt | Wenn es nicht geht |
| --- | --- | --- |
| C-1 | Master-Detail über die Verknüpfung auf die eigene Tabelle (`teil_von`): `DetailRelations` nimmt Verknüpfungen derselben Tabelle auf, die Kaskade geht über drei Detailebenen; ein eigener Test dafür fehlt | Teilvorhaben über den Filter «Teil von» der Datentabelle |
| C-2 | Die Datentabelle zeigt Vorhaben aller Ebenen untereinander; eine Baumansicht gibt es nicht | gespeicherter Filter «Teil von ist leer» für die oberste Ebene |
| C-3 | `days_between(frist, ende)` ist leer, wenn eines der Daten fehlt, und `luecke` bleibt dann 0 | zweite Bedingung weglassen, Verzug über den Zeitstrahl (Marke `frist`) |
| C-4 | Zählen offener Teilvorhaben am übergeordneten Vorhaben (`sum(vh_vorhaben.offen)` über die eigene Tabelle) | weglassen; der Reiter zeigt sie |
| C-5 | Dieselbe Stelle zweimal mit derselben Rolle am Vorhaben | hinnehmen oder Regel mit `reject` |
| C-6 | Beim Kopieren eines Vorhabens kommen Teilvorhaben nicht mit (Verknüpfung auf die eigene Tabelle wird nicht mitkopiert) | so gewollt |

## 13. Vorgehen

1. Abstriche in Abschnitt 11 mit dem Applikationsteam durchgehen; was fehlt, aus der Spalte «Zurückholen» ergänzen.
2. Im App-Designer: Fachkonzept = dieses Dokument; Schritt Datenmodell («Lege die App gemäss Abschnitt 4 an»),
   Testdaten, Auswertungen, Menüs, Rollen.
3. Punkte C-1 bis C-5 mit den Testdaten prüfen.
4. Regeln und Lauf nach Abschnitt 8, Nacharbeiten nach Abschnitt 9.
5. Datenübernahme nach Abschnitt 10, Abnahme gegen die Pivot-Blätter, Excel-Datei stilllegen.
