# Lösungskonzept Projektliste auf SAFT XT

Stand: 11.12.2026 · Status: **Entwurf**, Grundlage [Produkt-Spezifikation Projektliste](PROJECT_LIST_SPEC.md) (26.11.2026) und SAFT XT **0.17.0** · Verwendung: Fachkonzept der App im App-Designer (*Apps › Neue App gestalten › Fachkonzept hinterlegen*, höchstens 60 000 Zeichen)

## Inhalt

- [1. Zweck und Lesart](#1-zweck-und-lesart)
- [2. Lösungsüberblick](#2-lösungsüberblick)
- [3. Annahmen zu den offenen Fragen](#3-annahmen-zu-den-offenen-fragen)
- [4. Schritt Datenmodell](#4-schritt-datenmodell)
- [5. Schritt Auswertungen](#5-schritt-auswertungen)
- [6. Schritt Menüs](#6-schritt-menüs)
- [7. Schritt Rollen](#7-schritt-rollen)
- [8. Schritt Dokumentvorlagen](#8-schritt-dokumentvorlagen)
- [9. Nacharbeiten von Hand](#9-nacharbeiten-von-hand)
- [10. Datenübernahme aus Excel](#10-datenübernahme-aus-excel)
- [11. Abdeckung der Anforderungen](#11-abdeckung-der-anforderungen)
- [12. Lücken in SAFT XT und Plugin](#12-lücken-in-saft-xt-und-plugin)
- [13. Vorgehen](#13-vorgehen)

## 1. Zweck und Lesart

Das Dokument beschreibt, wie die Projektliste als App in SAFT XT gebaut wird, und dient dem KI-Assistenten auf der
Seite «App gestalten» als Fachkonzept. Die Abschnitte 4 bis 8 folgen den Schritten des App-Designers; jeder Abschnitt
enthält genau das, was der Assistent in diesem Schritt umsetzen soll. Abschnitt 9 nennt, was der App-Designer in
0.17.0 nicht einstellen kann und von Hand im Table-Designer, in den Läufen oder auf der Seite Apps folgt.

**Hinweise an den Assistenten**

- Technische Namen stehen in `code` und sind ohne Präfix angegeben; das Präfix der App ist `pl`, SAFT setzt es davor
  (`vorhaben` → `pl_vorhaben`). Formeln über Kind-Tabellen nennen den Namen mit Präfix (`pl_eintrag.art`).
- Auswahlwerte stehen als `wert` «Bezeichnung». Gespeichert wird der Wert, angezeigt die Bezeichnung.
- Feldbeschreibungen in der Spalte «Beschreibung» sind als Feldbeschreibung zu übernehmen; sie sind zugleich der
  Hilfetext im Formular (F-13) und die Wissensquelle der Assistenten.
- Die Oberfläche ist deutsch; Bezeichnungen und Begriffe der Excel-Liste bleiben erhalten (N-04).

**Versionsstand.** Basis ist 0.17.0. Vier Funktionen, die die Projektliste braucht, sind seit 0.17.0 auf `main`
umgesetzt und erscheinen mit **0.18.0**: Zeitstrahl in Auswertungen (B-244, eigens für diese App), Werte der
Kind-Datensätze als Liste in einer Spalte (B-239), leere Werte beim Sortieren am Ende (B-242) und der Schritt
Testdaten im App-Designer (B-241). Sie sind unten mit **ab 0.18.0** gekennzeichnet. Empfehlung: die App auf 0.18.0
bauen oder auf 0.17.0 beginnen und den Zeitstrahl nach dem Update ergänzen.

## 2. Lösungsüberblick

Die Excel-Zeile wird zum Datensatz *Vorhaben*; alles, was heute als Mehrfachwert, Farbe oder Sammeltext in der Zeile
steht, wird eine eigene Tabelle. Die Wertelisten mit Erklärung (Status, Typ) werden Tabellen, damit die Verwaltung sie
ohne Entwicklung pflegt und Erklärung, Statusgruppe und Markierungsfarbe daran hängen. Die Pivot-Blätter werden
geteilte Auswertungen im Menü, der Gantt-Chart eine Auswertung mit der Darstellung Zeitstrahl.

| Excel | SAFT XT |
| --- | --- |
| Zeile der Projektliste | Datensatz in `vorhaben` mit Master-Detail-Ansicht |
| Spalte «Für OE» mit «HR, FC» | Zwischentabelle `vorhaben_oe` (je OE ein Datensatz) |
| 7 Spalten «Involvieren/informieren» | Kind-Tabelle `beteiligung` auf `stelle` |
| Referenz «NA-008, IN-060» | Kind-Tabelle `referenz` |
| Sammelzelle Notizen / nächste Schritte | Kind-Tabelle `eintrag`, dazu der aktuelle nächste Schritt am Vorhaben |
| Blatt Drop-downs | Tabellen `status`, `typ`; Auswahllisten für Nutzen, Aufwand, Priorität |
| Blatt Holidays | Tabelle `feiertag` |
| Formelspalten | berechnete Felder (Abschnitt 4.3) |
| «Nächste freie Nr.» | Nummernkreis `P{000}` mit Vergabe auf Wunsch |
| «Stand aktual. am», «Letzte Aktualisierung» | Systemspalten *Geändert am/von*, Verlauf je Datensatz, Kennzahl |
| Pivot-Blätter 1.1, 1.3, 1.4, 2, 3 | Auswertungen A-01 bis A-05 |
| Gantt 1.2 | Auswertung A-06, Darstellung Zeitstrahl (ab 0.18.0) |
| Farbmarkierung von Hand | aus dem Status abgeleitet (`status.markierung`) |
| Blatt Anleitung | Handbuch der App und Feldbeschreibungen |

Eingebaute Leistungen von SAFT, die nichts weiter brauchen: Anmeldung über das Organisationskonto (Entra ID, N-02),
Änderungsprotokoll und Verlauf je Datensatz mit Rückgängig (F-10, N-03), Schutz vor unbemerktem Überschreiben
(«Inzwischen geändert», N-01), Filter, Suche, Sortierung und gespeicherte Ansicht je Person (F-07), Export nach Excel
und CSV (Ausgaben), Papierkorb mit Wiederherstellen, nächtliche App-Sicherung (N-08).

## 3. Annahmen zu den offenen Fragen

Die offenen Fragen aus Abschnitt 10 der Spezifikation sind nicht entschieden. Das Konzept trifft je Frage eine Annahme,
die ohne Umbau änderbar ist; die Spalte «Wenn anders» sagt, was sich dann ändert.

| Nr. | Annahme | Wenn anders |
| --- | --- | --- |
| O-01 | Priorität bleibt von Hand gesetzt; Must-do zählt beim Sortieren immer als 3 (R-02) | Vorschlag aus Nutzen/Aufwand als weiteres berechnetes Feld `prio_vorschlag`, Abschnitt 4.3 |
| O-02 | Jedes Vorhaben hat eine eigene Kennung `V001` (immer vergeben). Die Projektnummer `P018` erhalten nur Vorhaben mit eigenem Ordner, auf Wunsch. Unternummern sind Teilvorhaben eines Vorhabens mit Projektnummer | ohne Teilvorhaben entfallen `teil_von` und `unternummer` |
| O-03 | Die Markierungsfarbe ist ein Merkmal des Status (`status.markierung`), gepflegt von der Verwaltung | als freies Feld am Vorhaben: Auswahlliste `markierung` statt Pfad |
| O-04 | Alle 14 Status werden übernommen; nicht mehr gebrauchte setzt die Verwaltung auf «nicht mehr wählen» (Abschnitt 4.2) | Pflichtbegründung bei «Abgelehnt» braucht Regeln (Abschnitt 12, L-04) |
| O-05 | Nur das Applikationsteam erfasst und ändert; Fachbereiche lesen alles und schreiben Einträge. Variante: Ideen einreichen (Abschnitt 7) | Sicht nur auf eigene OE: Zeilenrecht, Abschnitt 7 |
| O-06 | Referenzen bleiben Kennungen als Text | Anbindung der NA/IN-Liste über den Table-Connector oder als weitere Tabelle der App |
| O-07 | Übergabe an die Themenliste als Excel-Export einer Auswertung (A-07) | automatischer Abgleich: Schnittstelle (REST, P7), Abschnitt 12 |
| O-08 | Projektordner werden nur verlinkt | automatisch anlegen: Plugin, Abschnitt 12 |
| O-09 | Dauer in Kalendertagen wie heute; Feiertage werden übernommen und gepflegt, aber noch nicht verrechnet | Arbeitstage: Plugin, Abschnitt 12 |
| O-10 | Soll-Termin ist die zugesagte Frist, Start/Ende die Planung; endet die Planung nach dem Soll-Termin, gilt das Vorhaben als überfällig (Zeitstrahl rot umrandet, Prüfliste) | – |
| O-11 | Fortschritt, Vorgänger, Teilaufgaben und Zuständige der Gantt-Vorlage werden nicht übernommen | Vorgänger als Tabelle `abhaengigkeit` (O-13) |
| O-12 | «Herkunft» bleibt als freiwilliges Feld | Feld deaktivieren |
| O-13 | Abhängigkeiten bleiben Freitext | Tabelle `abhaengigkeit` mit zwei Verknüpfungen auf `vorhaben` |
| O-14 | Erinnerung an nahe Soll-Termine als geplanter Lauf in die Glocke; keine Meldung bei Statuswechsel in 0.17.0 | Regeln (P2, 0.18.0) oder Plugin, Abschnitt 12 |
| O-15 | Eine App für die Vorhaben einer Geschäftsapplikation | weitere Geschäftsapplikationen: Tabelle `applikation` und Verknüpfung am Vorhaben |

Ein zusätzliches Feld, das die Spezifikation nicht nennt: `verantwortlich` (Benutzer) am Vorhaben. Es ersetzt die
Kürzel in den Notizen, ist Grundlage für persönliche Sichten («Meine Vorhaben») und später für Benachrichtigungen.

## 4. Schritt Datenmodell

App: Name **Projektliste**, Präfix `pl`, Symbol *Liste*. Zehn Tabellen: fünf Stammdaten, das Vorhaben und vier
Kind-Tabellen.

```
status ─┐            ┌─ vorhaben_oe ── oe
typ ────┼─ vorhaben ─┼─ beteiligung ── stelle
oe ─────┘  (teil_von)├─ referenz
                     └─ eintrag
feiertag (unabhängig)
```

### 4.1 Tabelle `vorhaben` «Vorhaben»

Ein Projekt, eine Erweiterung oder eine grössere Anforderung rund um die Geschäftsapplikation. Anzeigefelder für
Verknüpfungen auf das Vorhaben: `vorhaben_nr` und `kurztitel`, Trennzeichen Leerzeichen («V007 Lohnlauf neu»).

| Feld | Bezeichnung | Typ | Einstellungen | Beschreibung |
| --- | --- | --- | --- | --- |
| `vorhaben_nr` | Vorhaben-Nr. | Nummernkreis | Muster `V{000}`, Neubeginn nie | Eindeutige Kennung jedes Vorhabens, wird beim Anlegen vergeben |
| `projekt_nr_vergeben` | Projektnummer vergeben | Ja/Nein | | Einschalten, wenn das Vorhaben einen eigenen Projektordner erhält; dann wird die nächste freie Projektnummer vergeben |
| `projektnummer` | Projektnummer | Nummernkreis | Muster `P{000}`, Neubeginn nie, vergeben wenn `projekt_nr_vergeben` | Nummer des Projektordners, z. B. P018; nur für Vorhaben mit eigenem Ordner |
| `teil_von` | Teil von | Verknüpfung → `vorhaben` | Anzeigefelder `projektnummer`, `kurztitel` | Übergeordnetes Vorhaben, wenn dieses ein Teilvorhaben ist (heute P009.1) |
| `unternummer` | Unternummer | Ganzzahl | ohne Tausendertrennzeichen, min 1 | Nummer des Teilvorhabens unter dem übergeordneten Vorhaben (.1, .3) |
| `ordner_link` | Link zum Ordner | Text, 500 | URL-Prüfung | Adresse des Projektordners in der Ablage |
| `typ` | Typ | Verknüpfung → `typ` | Pflicht | Art des Vorhabens; die Erklärung erscheint in der Auswahl |
| `herkunft` | Herkunft | Auswahlliste | `extern` «von extern», `linie` «Anforderung der Linie» | Woher die Anforderung kommt (heute «Kategorie») |
| `thema` | Thema / Projekt | Text, 255 | Pflicht, durchsuchbar | Ausführlicher Titel des Vorhabens |
| `kurztitel` | Kurztitel | Text, 60 | durchsuchbar | Kurzer Titel für Listen und Zeitstrahl (heute «Titel für Chart»); für aktive Vorhaben nötig |
| `kurzbeschrieb` | Kurzbeschrieb | Text mehrzeilig | durchsuchbar | Worum es geht |
| `nutzen_ziel` | Erwarteter Nutzen / Ziel | Text mehrzeilig | | Effizienz, Zufriedenheit, Risikoreduktion, Qualität |
| `must_do` | Must-do | Ja/Nein | Pflicht | Muss umgesetzt werden: regulatorisch, externe Frist oder vertraglich |
| `must_do_grund` | Begründung Must-do | Text mehrzeilig | | Warum das Vorhaben ein Must-do ist |
| `nutzen` | Nutzen | Auswahlliste | `tief` «Tief», `mittel` «Mittel», `hoch` «Hoch», `offen` «offen» | Einschätzung des Nutzens; «offen», solange niemand eingeschätzt hat |
| `aufwand` | Aufwand | Auswahlliste | wie `nutzen` | Einschätzung von Zeit, Ressourcen und Komplexität |
| `einschaetzung_durch` | Einschätzung durch | Verknüpfung → `oe` | Anzeigefeld `kuerzel` | OE, die Nutzen oder Aufwand noch einschätzen muss (heute «??? HR muss einschätzen») |
| `prioritaet` | Priorität | Auswahlliste | `tief` «Tief», `mittel` «Mittel», `hoch` «Hoch» | Von Hand gesetzte Priorität; bei Must-do immer «Hoch» |
| `abhaengigkeiten` | Abhängigkeiten | Text mehrzeilig | | Abhängigkeiten von Projekten, Personen, Systemen |
| `status` | Status | Verknüpfung → `status` | Pflicht, Anzeigefelder `bezeichnung`, `kurz_erklaerung` mit « – » | Bearbeitungsstand; bestimmt, in welcher Sicht das Vorhaben erscheint |
| `verantwortlich` | Verantwortlich | Benutzer | mit der anlegenden Person vorbelegen | Person des Applikationsteams, die das Vorhaben führt |
| `start` | Start | Datum | | Geplanter Beginn (Grobplan); leer heisst «noch offen» |
| `ende` | Ende | Datum | | Geplantes Ende (Grobplan); leer heisst «noch offen» |
| `soll_termin` | Soll-Termin | Datum | | Zugesagte oder vorgegebene Frist |
| `soll_termin_vermerk` | Vermerk Soll-Termin | Text, 100 | | Zusatz zum Soll-Termin, z. B. «MUSS bis 8.2.» |
| `portfolio` | Auf Portfolioliste | Auswahlliste | `ja` «Ja», `nein` «Nein», `noch_nicht` «Noch nicht», `nicht_noetig` «Nicht nötig» | Ob das Vorhaben auf der übergeordneten Themenliste steht |
| `naechster_schritt` | Nächster Schritt | Text, 255 | durchsuchbar | Der aktuell nächste Schritt, wie er in Sichten und an die Themenliste geht |
| `naechster_schritt_bis` | Nächster Schritt bis | Datum | | Termin des nächsten Schritts |

**Tabellenregel:** `ende >= start`, nur prüfen, wenn beide Seiten gefüllt sind; Meldung «Ende darf nicht vor Start
liegen».

### 4.2 Stammdaten

**`status` «Status»** – Bearbeitungsstand mit Erklärung. Anzeigefelder `bezeichnung`, `kurz_erklaerung`.

| Feld | Bezeichnung | Typ | Einstellungen | Beschreibung |
| --- | --- | --- | --- | --- |
| `bezeichnung` | Status | Text, 40 | Pflicht, eindeutig | Name des Status, z. B. «in Abklärung» |
| `kurz_erklaerung` | Kurzerklärung | Text, 80 | | Erklärung in wenigen Worten, erscheint in der Auswahl |
| `erklaerung` | Erklärung | Text mehrzeilig | | Ausführliche Erklärung (heute Blatt Drop-downs) |
| `gruppe` | Statusgruppe | Auswahlliste | Pflicht; `laufend` «Laufend und Pipeline», `erledigt` «Erledigt», `zurueckgestellt` «Zurückgestellt oder abgelehnt» | Bestimmt die Sicht (R-04) |
| `markierung` | Markierung | Auswahlliste | `laeuft` «Läuft», `bestaetigt` «Bestätigt – wird kommen», `erledigt` «Erledigt», `on_hold` «On-hold / nicht umsetzbar» | Farbe der Ordner und der Legende |
| `reihenfolge` | Reihenfolge | Ganzzahl | fortlaufend vorschlagen | Ordnung der Status im Ablauf |
| `waehlbar` | Wählbar | Ja/Nein | | Aus: Status wird nicht mehr neu gesetzt (bleibt bei bestehenden Vorhaben) |

Werte (Übernahme): Neu, Idee, in Abklärung, Initialisierung, Wartend, in Planung, in Umsetzung, Beauftragt, Testen,
Einführen, unbekannt (???) → `laufend`; Erledigt → `erledigt`; Zurückgestellt, Abgelehnt → `zurueckgestellt`.

**`typ` «Typ»** – Art des Vorhabens. Anzeigefelder `bezeichnung`, `kurz_erklaerung`.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `bezeichnung` | Typ | Text, 40 | Pflicht, eindeutig |
| `kurz_erklaerung` | Kurzerklärung | Text, 80 | |
| `zweck` | Zweck | Text mehrzeilig | |
| `ausloeser` | Auslöser | Text mehrzeilig | |
| `systemaenderung` | Systemänderung | Text mehrzeilig | |
| `umfang` | Umfang | Text mehrzeilig | |
| `beispiele` | Beispiele | Text mehrzeilig | |

Werte: Incident, Service Request, Change Request (funktionale Änderung), Erweiterung, Projekt, Beratung, noch offen
(tbd).

**`oe` «Organisationseinheit»** – auftraggebende Einheit. Anzeigefeld `kuerzel`.

| Feld | Bezeichnung | Typ | Einstellungen | Beschreibung |
| --- | --- | --- | --- | --- |
| `kuerzel` | Kürzel | Text, 10 | Pflicht, eindeutig | z. B. FC, HR |
| `bezeichnung` | Bezeichnung | Text, 100 | Pflicht | |
| `vertretung` | Vertretung | Benutzer | | Ansprechperson der OE in SAFT (für die Variante Zeilenrecht, Abschnitt 7) |
| `aktiv` | Aktiv | Ja/Nein | | |

**`stelle` «Beteiligte Stelle»** – interne Einheit oder externer Partner. Anzeigefeld `bezeichnung`.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `bezeichnung` | Stelle | Text, 100 | Pflicht, eindeutig |
| `art` | Art | Auswahlliste | `intern` «Intern», `extern` «Externer Partner» |
| `bemerkung` | Bemerkung | Text mehrzeilig | |

Werte: die sieben Spaltenköpfe «Involvieren/informieren» der Excel-Liste.

**`feiertag` «Feiertag»** – arbeitsfreier Tag.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `datum` | Datum | Datum | Pflicht, eindeutig |
| `bezeichnung` | Bezeichnung | Text, 60 | Pflicht |

### 4.3 Berechnete Felder am Vorhaben

| Feld | Bezeichnung | Ergebnis | Formel | Regel |
| --- | --- | --- | --- | --- |
| `prio_zahl` | Priorität (Zahl) | Ganzzahl | `if(must_do, 3, if(prioritaet = 'hoch', 3, if(prioritaet = 'mittel', 2, if(prioritaet = 'tief', 1, 0))))` | R-02, R-03 |
| `farbstufe` | Farbstufe | Ganzzahl | `if(must_do, 4, prio_zahl)` | R-07: 4 Must-do, 3/2/1 Priorität, 0 ohne |
| `dauer_tage` | Dauer (Tage) | Ganzzahl | `days_between(start, ende)` | R-05; leer ohne beide Daten |
| `aktiv` | Aktiv | Ganzzahl | `if(status.gruppe = 'laufend', 1, 0)` | R-04 |
| `prio_fehlt` | Must-do ohne Priorität | Ganzzahl | `if(must_do, if(prioritaet = 'hoch' or prioritaet = 'mittel' or prioritaet = 'tief', 0, 1), 0)` | R-03, F-11 |
| `ueberfaellig` | Planung nach Soll-Termin | Ganzzahl | `if(days_between(soll_termin, ende) > 0, 1, 0)` | O-10 |
| `offene_schritte` | Offene Schritte | Ganzzahl | `sum(if(pl_eintrag.art = 'schritt', 1, 0)) - sum(if(pl_eintrag.art = 'schritt' and pl_eintrag.erledigt, 1, 0))` | F-06 |
| `anzahl_oe` | Anzahl OE | Ganzzahl | `count(pl_vorhaben_oe)` | Prüfliste: Vorhaben ohne OE |

`aktiv` liest `status.gruppe` über die Verknüpfung; ändert die Verwaltung die Gruppe eines Status, rechnet SAFT die
Vorhaben nach. Optional (O-01): `prio_vorschlag` = `if(nutzen = 'hoch' and aufwand = 'tief', 3, if(nutzen = 'hoch'
or aufwand = 'tief', 2, if(nutzen = 'offen' or aufwand = 'offen', 0, 1)))`.

### 4.4 Kind-Tabellen

**`vorhaben_oe` «Vorhaben-OE»** – für welche OE das Vorhaben ist (F-05, A-03).

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `vorhaben` | Vorhaben | Verknüpfung → `vorhaben` | Pflicht, beim Kopieren mitkopieren |
| `oe` | OE | Verknüpfung → `oe` | Pflicht |

**`beteiligung` «Beteiligung»** – zu involvierende oder zu informierende Stelle (F-05). Personenbezogen (enthält Namen).

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `vorhaben` | Vorhaben | Verknüpfung → `vorhaben` | Pflicht, mitkopieren |
| `stelle` | Stelle | Verknüpfung → `stelle` | Pflicht |
| `art` | Art | Auswahlliste | `involvieren` «Involvieren», `informieren` «Informieren» |
| `ansprechperson` | Ansprechperson | Text, 100 | |
| `bemerkung` | Bemerkung | Text, 255 | |

**`referenz` «Referenz»** – Kennung in der Neuanforderungs- oder Incident-Liste.

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `vorhaben` | Vorhaben | Verknüpfung → `vorhaben` | Pflicht, mitkopieren |
| `art` | Liste | Auswahlliste | `na` «Neuanforderung», `in` «Incident», `andere` «Andere» |
| `kennung` | Kennung | Text, 20 | Pflicht, durchsuchbar; z. B. NA-008 |
| `bemerkung` | Bemerkung | Text, 255 | |

**`eintrag` «Notiz / Schritt»** – datierter Eintrag mit Verfasser (F-06).

| Feld | Bezeichnung | Typ | Einstellungen |
| --- | --- | --- | --- |
| `vorhaben` | Vorhaben | Verknüpfung → `vorhaben` | Pflicht |
| `art` | Art | Auswahlliste | Pflicht; `notiz` «Notiz», `schritt` «Nächster Schritt» |
| `datum` | Datum | Datum | Pflicht, mit heutigem Datum vorbelegen |
| `verfasser` | Verfasser | Benutzer | mit der anlegenden Person vorbelegen |
| `text` | Text | Text mehrzeilig | Pflicht, durchsuchbar |
| `termin` | Termin | Datum | nur bei Schritten |
| `erledigt` | Erledigt | Ja/Nein | nur bei Schritten |

Master-Detail: Unter einem Vorhaben erscheinen als Reiter *Vorhaben-OE*, *Beteiligung*, *Referenz*, *Notiz / Schritt*
und *Teilvorhaben* (über `teil_von`). Unter einer OE *Vorhaben-OE*, unter Status und Typ die Vorhaben.

## 5. Schritt Auswertungen

Alle Auswertungen sind geteilt und stehen im Untermenü «Sichten» bzw. «Prüfen». Der App-Designer legt höchstens fünf
je Vorschlag an; in drei Vorschlägen: A-01 bis A-05, dann A-06 bis A-08, dann P-01 bis P-04.

**Spalten der Listen** (Spezifikation Abschnitt 7), hier «Standardspalten»: Must-do, Priorität (Zahl), Start, Ende,
Dauer (Tage), Soll-Termin, Vorhaben-Nr., Projektnummer, Teil von, Unternummer, Referenzen, Kurztitel, OE, Status ›
Status, Thema. *Referenzen* (`referenz.kennung`) und *OE* (`vorhaben_oe › oe › kuerzel`) sind Listen aus
Kind-Datensätzen (ab 0.18.0); auf 0.17.0 entfallen die beiden Spalten in A-01, A-02, A-04 und A-05.

| Nr. | Name | Grundtabelle | Filter | Spalten | Sortierung |
| --- | --- | --- | --- | --- | --- |
| A-01 | Laufend und Pipeline nach Priorität | Vorhaben | Status › Statusgruppe = Laufend und Pipeline | Standardspalten, Auf Portfolioliste, Nächster Schritt | Must-do absteigend, Priorität (Zahl) absteigend, Start aufsteigend |
| A-02 | Laufend und Pipeline nach Start | Vorhaben | wie A-01 | Standardspalten | Start, Ende aufsteigend (ohne Termin am Schluss, ab 0.18.0) |
| A-03 | Laufend und Pipeline nach OE | Vorhaben-OE | Vorhaben › Status › Statusgruppe = Laufend und Pipeline | OE › Kürzel zuerst, dann die Standardspalten über «Vorhaben ›» (ohne Referenzen und OE) | OE › Kürzel, Must-do absteigend, Priorität (Zahl) absteigend, Start |
| A-04 | Erledigte | Vorhaben | Status › Statusgruppe = Erledigt | Standardspalten | wie A-01 |
| A-05 | Zurückgestellt oder abgelehnt | Vorhaben | Status › Statusgruppe = Zurückgestellt oder abgelehnt | Standardspalten, Status › Kurzerklärung | wie A-01 |
| A-06 | Zeitstrahl Laufend und Pipeline | Vorhaben | wie A-01 | Projektnummer, Kurztitel, OE, Priorität (Zahl), Must-do | wie A-01; Darstellung Zeitstrahl (ab 0.18.0) |
| A-07 | Übergabe Themenliste | Vorhaben | wie A-01 | Projektnummer, Kurztitel, Status › Status, Start, Ende, Soll-Termin, Nächster Schritt, Nächster Schritt bis, Auf Portfolioliste | wie A-01 |
| A-08 | Anzahl je Statusgruppe | Vorhaben | – | gruppiert nach Status › Statusgruppe; Werte Anzahl Datensätze und berechneter Wert «Letzte Änderung» = Maximum von `[Geändert am]` | Statusgruppe; Darstellung Tabelle |

**A-06 Zeitstrahl:** Beginn `start`, Ende `ende`, Marke `soll_termin`, Farbe nach `farbstufe` mit 4 = Rot,
3 = Dunkelrot, 2 = Orange, 1 = Grau, 0 = Hellgrau; Raster Monat; Spalte auf dem Dashboard: Kurztitel. Vorhaben ohne
Termine stehen unter dem Diagramm in «Ohne Termine» (Anforderung der Spezifikation), Balken nach dem Soll-Termin sind
rot umrandet.

**Prüflisten (F-11):** je Bedingung eine Liste, weil Filter einer Auswertung mit «und» verbunden sind.

| Nr. | Name | Filter | Spalten |
| --- | --- | --- | --- |
| P-01 | Must-do ohne Priorität | Must-do ohne Priorität = 1 | Vorhaben-Nr., Kurztitel, Status, Verantwortlich |
| P-02 | Aktiv ohne Kurztitel | Aktiv = 1 und Kurztitel ist leer | Vorhaben-Nr., Thema, Status, Verantwortlich |
| P-03 | Aktiv ohne Termine | Aktiv = 1 und Start ist leer (zweite Liste oder Variante: Ende ist leer) | Vorhaben-Nr., Kurztitel, Start, Ende, Verantwortlich |
| P-04 | Planung nach Soll-Termin | Aktiv = 1 und Planung nach Soll-Termin = 1 | Vorhaben-Nr., Kurztitel, Ende, Soll-Termin, Vermerk |

Doppelte Projektnummern (dritter Fall von F-11) sind ausgeschlossen: Nummernkreise sind eindeutig. Weitere nützliche
Sichten für das Dashboard: «Meine Vorhaben» (Verantwortlich = bin ich, Aktiv = 1) und «Offene Schritte» (Grundtabelle
Notiz / Schritt, Art = Nächster Schritt, Erledigt ≠ Ja, sortiert nach Termin).

## 6. Schritt Menüs

```
Projektliste
├── Vorhaben                      (Datentabelle)
├── Sichten
│   ├── Laufend und Pipeline nach Priorität   (A-01)
│   ├── Laufend und Pipeline nach Start       (A-02)
│   ├── Laufend und Pipeline nach OE          (A-03)
│   ├── Zeitstrahl                            (A-06)
│   ├── Erledigte                             (A-04)
│   ├── Zurückgestellt oder abgelehnt         (A-05)
│   └── Übergabe Themenliste                  (A-07)
├── Prüfen                        (P-01 bis P-04, A-08)
├── Notizen und Schritte          (Datentabelle eintrag)
├── Stammdaten
│   ├── Status, Typen, Organisationseinheiten, Beteiligte Stellen, Feiertage
│   └── Datenmodell
└── Ablagen                       (drei externe Links, von Hand, Abschnitt 9)
```

Die Kind-Tabellen *Vorhaben-OE*, *Beteiligung* und *Referenz* brauchen keinen eigenen Eintrag; sie erscheinen unter dem
Vorhaben.

## 7. Schritt Rollen

| Rolle | Für | Tabellenrechte | Weitere Rechte | Zeilenrecht |
| --- | --- | --- | --- | --- |
| `pl-team` «Listenverantwortung» | Applikationsteam | Vorhaben und Kind-Tabellen: anzeigen, anlegen, bearbeiten, löschen; Stammdaten: anzeigen | Exportieren, Sammeländerung, Auswertungen ansehen und anlegen, Dokumente erzeugen, Hilfe- und Daten-Assistent | – |
| `pl-fachbereich` «Fachbereich» | Vertretungen der OE | alle Tabellen anzeigen; Notiz / Schritt anlegen | Auswertungen ansehen | Notiz / Schritt ändern und löschen nur, wenn `verfasser = user()` |
| `pl-leitung` «Leitung / Portfolio» | Empfänger der Themenliste | alle Tabellen anzeigen | Auswertungen ansehen, Exportieren | – |
| `pl-verwaltung` «Verwaltung» | eine Person des Teams | Stammdaten (Status, Typ, OE, Stelle, Feiertag): alle Rechte; übrige anzeigen | Auswertungen ansehen | – |

Ausgeblendete Menüs: «Prüfen» für `pl-fachbereich` und `pl-leitung`; «Stammdaten» ausser «Datenmodell» für
`pl-fachbereich`.

**Variante Ideen einreichen (O-05):** `pl-fachbereich` erhält auf Vorhaben zusätzlich *anlegen* und *bearbeiten* mit der
Bedingung «Ändern und Löschen nur, wenn» `status.bezeichnung = 'Idee' or status.bezeichnung = 'Neu'`. Ein Fachbereich
legt dann Ideen an und ändert sie, bis das Team den Status weiterschiebt; danach nur noch lesen.

**Variante Sicht nur auf eigene OE (O-05):** Zeilenrecht für `pl-fachbereich` auf Vorhaben
`exists(pl_vorhaben_oe, oe.vertretung = user())` (Pfad in `exists()` beim Umsetzen mit dem Zähler zur Probe prüfen), auf den Kind-Tabellen «wie Master-Tabelle» (`master(vorhaben)`). Eine
Vertretung je OE; für mehrere Personen je OE braucht es eine Tabelle «OE-Mitglied» und `me()` aus B-020 Z4 (0.18.0).

## 8. Schritt Dokumentvorlagen

Optional eine Vorlage **Projektsteckbrief**: Grundtabelle Vorhaben, Grundgerüst Datenblatt, Dateiname
`Steckbrief-{vorhaben_nr}`, ohne Ablagefeld. Sie entsteht inaktiv; Text und Gestaltung im Vorlagen-Editor. Nutzen: ein
Blatt je Vorhaben für Sitzungen und die Themenliste.

## 9. Nacharbeiten von Hand

Der App-Designer legt in 0.17.0 Tabellen, Felder, Typen, Auswahlwerte, Verknüpfungen mit Anzeigefeldern, berechnete
Felder, Feldregeln, Tabellenregeln, das Muster eines Nummernkreises, Auswertungen, Menüs, Rollen und Vorlagenhüllen an.
Folgendes stellt die Verwaltung danach ein:

| Ort | Was |
| --- | --- |
| Table-Designer, `vorhaben` | `projektnummer`: «Vergeben, wenn» `projekt_nr_vergeben`; `verantwortlich`: mit der anlegenden Person vorbelegen; `unternummer`: «Mit Tausendertrennzeichen» aus; Export und Import erlauben; Sammeländerung an |
| Table-Designer, `eintrag` | `datum`: mit heutigem Datum vorbelegen; `verfasser`: mit der anlegenden Person vorbelegen |
| Table-Designer, `status` | `reihenfolge`: fortlaufend vorschlagen |
| Table-Designer, Kind-Tabellen | `vorhaben`: «Beim Kopieren mitkopieren» bei `vorhaben_oe`, `beteiligung`, `referenz` |
| Table-Designer, `beteiligung` | Schalter «Personenbezogen» |
| Table-Designer, alle Stammdaten | Import erlauben (für die Übernahme), danach wieder aus |
| Details (Master-Detail) | Reiter unter dem Vorhaben prüfen und ordnen |
| Menüs | Gruppe «Ablagen» mit drei Einträgen vom Typ *Externe URL* (die drei Links im Kopf der Excel-Liste) |
| Apps › Handbuch | Handbuch der App auf Deutsch hochladen: Zweck, Felder, Vorgehen beim Erfassen (heute Blatt Anleitung, F-13) |
| Apps › Mitglieder | Personen den Rollen zuweisen |
| Läufe | Erinnerung Soll-Termine (unten) |
| Geplante Aufgaben | Zeitplan des Laufs, wöchentlich am Montag |

**Lauf «Soll-Termine in 14 Tagen»** (*Automatisierung › Läufe*): Auswahl
`status.gruppe = 'laufend' and soll_termin >= today() and soll_termin <= add_days(today(), 14)`, Vorschau überspringen,
Befehl `notify` an die Rolle `pl-team` mit Titel «Soll-Termine in den nächsten 14 Tagen»; welche Vorhaben es sind, zeigt die Instanz des Laufs. Ein
zweiter Lauf mit der Bedingung `aktiv = 1 and days_between(soll_termin, ende) > 0` meldet überfällige Planungen.

## 10. Datenübernahme aus Excel

Die Übernahme läuft über den Datenimport je Tabelle (neue Datensätze, alles oder nichts, gleiche Prüfungen wie beim
Erfassen). Verknüpfungen werden über den angezeigten Namen zugeordnet; deshalb zuerst die Stammdaten, dann die Vorhaben
mit vorgegebener Vorhaben-Nr., dann die Kind-Tabellen über die Vorhaben-Nr.

| Schritt | Datei | Inhalt und Bereinigung |
| --- | --- | --- |
| 1 | Status, Typ | Blatt Drop-downs: Bezeichnung, Erklärung, Statusgruppe; Kurzerklärung und Markierung ergänzen (O-03) |
| 2 | OE, Stelle | 8 OE mit Kürzel; die 7 Spaltenköpfe «Involvieren/informieren» als Stellen |
| 3 | Feiertag | Blatt Holidays, 65 Zeilen |
| 4 | Vorhaben | 31 Zeilen. `vorhaben_nr` V001–V031 in der Reihenfolge der Excel-Liste mitbringen. `projektnummer` nur echte Nummern im Muster `P000`; Platzhalter («nicht nötig», «xxx», «tbd», «kein Projekt.») leer. «P009.1»: `projektnummer` leer, `teil_von` = Vorhaben mit P009, `unternummer` = 1; der doppelte Eintrag wird vorher geklärt. «???» in Start/Ende leer; Text im Soll-Termin in `soll_termin_vermerk`. «??? HR muss einschätzen» → `offen` und `einschaetzung_durch` = HR. Typ «? tbd» oder leer → «noch offen (tbd)». `must_do` Ja/Nein, nicht leer |
| 5 | Vorhaben-OE | «HR, FC» in zwei Zeilen; «HR?» als HR mit Notiz |
| 6 | Beteiligung | je gefüllte Zelle der 7 Spalten eine Zeile; «nein» entfällt |
| 7 | Referenz | je Kennung eine Zeile; Text wie «kommt nicht auf die Incident-Liste» als Notiz |
| 8 | Notiz / Schritt | Sammeltext je Vorhaben als ein Eintrag «Notiz» mit Datum der Übernahme; bei aktiven Vorhaben in Einzeleinträge mit Datum und Erledigt aufteilen; «Stand aktual. am» als Notiz «Stand laut Excel: …» |

Nummernkreise übernehmen mitgebrachte Nummern, die eindeutig sind, und zählen danach weiter: Die nächste Projektnummer
ist die höchste übernommene plus 1 (R-01). *Angelegt am* und *Geändert am* tragen das Datum der Übernahme; der
Stand aus Excel bleibt als Notiz erhalten.

**Abnahme der Übernahme:** A-01, A-03, A-04 und A-05 zeigen dieselben Vorhaben wie die Pivot-Blätter 1.1, 1.4, 2 und 3
(Anzahl und Kennungen vergleichen). Danach wird die Excel-Datei nicht mehr nachgeführt.

## 11. Abdeckung der Anforderungen

Zeichen: ✔ mit Bordmitteln von 0.17.0 · ◐ mit Umweg oder teilweise · ⏳ ab 0.18.0 · ✖ fehlt (Abschnitt 12).

| Nr. | Anforderung | Stand | Lösung |
| --- | --- | --- | --- |
| F-01 | Erfassen, ändern, löschen | ✔ | Datenansicht; Löschen nur `pl-team` |
| F-02 | Nächste freie Projektnummer, Unternummern | ◐ | Nummernkreis `P{000}` mit Bedingung; Unternummer als eigenes Feld mit `teil_von`, die Anzeige «P009.1» als ein Wert fehlt (L-02) |
| F-03 | Nur Werte der Wertelisten, «noch offen» als Wert | ✔ | Auswahllisten und Verknüpfungen; Datum leer = noch offen |
| F-04 | Erklärung zu Typ und Status | ◐ | Kurzerklärung in der Auswahl, ausführliche Erklärung in der Vorschau des verknüpften Datensatzes |
| F-05 | Mehrere OE und Beteiligte | ✔ | `vorhaben_oe`, `beteiligung` |
| F-06 | Notizen und Schritte als Einträge | ✔ | `eintrag` mit Datum, Verfasser, Erledigt |
| F-07 | Filtern, sortieren, Volltext; Kennung sichtbar beim Blättern | ✔ | fixierte Spalten ab 0.20.0, je Person im Spaltenmenü (L-09) |
| F-08 | Link zum Ordner und zu den Ablagen öffnen | ◐ | Link gespeichert und geprüft, in der Liste nicht anklickbar (L-08); Ablagen als Menülinks ✔ |
| F-09 | Statuswechsel verschiebt sofort | ✔ | Sichten filtern über die Statusgruppe |
| F-10 | Änderungen mit Person, Zeit, alt/neu; letzter Stand | ✔ | Verlauf, Änderungsprotokoll, *Geändert am/von*, A-08 |
| F-11 | Hinweise bei unvollständigen Angaben | ◐ | Prüflisten P-01 bis P-04; kein Hinweis im Formular (L-04) |
| F-12 | Wertelisten, OE, Stellen, Feiertage pflegen | ✔ | Stammdaten mit Rolle `pl-verwaltung`; Nutzen/Aufwand/Priorität im Table-Designer |
| F-13 | Hilfe | ✔ | Handbuch der App, Feldbeschreibungen als Hilfetext |
| R-01 | Nächste Projektnummer | ✔ | Nummernkreis zählt nach der höchsten übernommenen weiter |
| R-02 | Priorität als Zahl | ✔ | `prio_zahl` |
| R-03 | Must-do = hohe Priorität, sonst unvollständig | ◐ | `prio_zahl` setzt 3; P-01 meldet; automatisches Setzen von «Hoch» fehlt (L-04) |
| R-04 | Statusgruppe bestimmt die Sicht | ✔ | `status.gruppe` |
| R-05 | Dauer in Kalendertagen | ✔ | `dauer_tage`; Arbeitstage fehlen (L-07) |
| R-06 | Erklärung aus der Werteliste | ✔ | Tabellen `status`, `typ` |
| R-07 | Balkenfarbe | ⏳ | `farbstufe` als «Farbe nach»; Legende zeigt Zahlen statt Namen (L-02) |
| R-08 | Anzahl je Sicht | ◐ | A-08 und Zahl der Treffer der Liste |
| A-01–A-05 | Sichten | ✔ / ⏳ | Auswertungen; Kind-Listen und «ohne Termin am Schluss» ab 0.18.0 |
| A-06 | Zeitstrahl | ⏳ | Darstellung Zeitstrahl; Feiertage und PDF-Export fehlen (L-10) |
| Ausgaben | Export, Themenliste | ✔ | Excel/CSV je Auswertung, A-07; Zeitstrahl über den Browser drucken |
| N-01 | Gleichzeitiges Arbeiten | ✔ | «Inzwischen geändert» mit Neu laden / Trotzdem speichern |
| N-02 | Organisationskonto, Rollen | ✔ | SSO (Entra ID), Rollen der App |
| N-03 | Lückenlose Historie | ✔ | Änderungsprotokoll |
| N-04 | Begriffe der Excel-Liste | ✔ | Bezeichnungen wie heute |
| N-05 | Deutsch, TT.MM.JJJJ, Montag | ✔ | Sprache Deutsch, Woche Montag bis Sonntag |
| N-06 | Browser, Laptop | ✔ | |
| N-07 | Pflege ohne Entwicklung | ✔ | Stammdaten-Tabellen, Table-Designer |
| N-08 | Sicherung, offener Export | ✔ | App-Sicherung, Export Excel/CSV je Tabelle |
| N-09 | Interne Daten, Namen | ✔ | `beteiligung` personenbezogen; Assistenten senden keine Datensätze |
| N-10 | Hunderte Vorhaben, 20 Benutzer, 2 Sekunden | ✔ | weit unter den Grenzen (Auswertungen bis 5000 Zeilen) |

## 12. Lücken in SAFT XT und Plugin

| Nr. | Lücke | Wirkung | Weg | Aufwand |
| --- | --- | --- | --- | --- |
| L-01 | Zeitstrahl, Kind-Listen, leere Werte zuletzt, Schritt Testdaten fehlen in 0.17.0 | A-06, OE und Referenzen in Listen, A-02 | im Kern umgesetzt, Release 0.18.0 | – |
| L-02 | Formeln mit Ergebnis Text (B-203, `EdElling/SAFT-XT-planung#151`, «später») | «P009.1» als ein Wert, Statusgruppe als Text am Vorhaben, Legende des Zeitstrahls mit Namen | Kern; bis dahin zwei Spalten bzw. Pfad `status.gruppe`; Legende: Farbe nach einem Auswahlfeld, das ein Plugin setzt (P-1) | Kern M |
| L-03 | Eindeutigkeit über zwei Felder (z. B. Vorhaben + OE) | dieselbe OE zweimal am Vorhaben möglich | Plugin-Prüfung (P-1) oder Regel (P2, 0.18.0) | S |
| L-04 | Bedingte Pflicht, Werte setzen beim Speichern, Hinweis ohne Ablehnung | Kurztitel bei aktiven Vorhaben, Must-do → Priorität «Hoch», Begründung bei «Abgelehnt» | Regeln P2 (0.18.0: `reject`, `set`); Hinweis im Formular ohne Ablehnung ist nicht geplant, bis dahin Prüflisten | Kern geplant |
| L-05 | Benachrichtigung bei Statuswechsel; Meldung an die Person im Feld *Verantwortlich* | O-14 | `notify` kennt in 0.17.0 nur Startende, Rollen und feste Personen; Regeln P2 mit persönlicher Benachrichtigung (0.18.0) oder Plugin (P-1) | Kern geplant |
| L-06 | Schreibrecht je Feld | Fachbereich soll nur Nutzen und Aufwand einschätzen | Masken (B-248, zurückgestellt); bis dahin Einschätzung als Notiz oder Variante Ideen | Kern L |
| L-07 | Arbeitstage mit Feiertagen | Dauer in Arbeitstagen (O-09) | Plugin (P-1): Formelfunktionen eines Plugins erhalten nur Zahlen, darum ein Listener, der `dauer_arbeitstage` beim Speichern aus `start`, `ende` und `pl_feiertag` setzt | S |
| L-08 | Text mit URL-Prüfung ist in Liste und Details nicht anklickbar | Ordner öffnen (F-08) | klein im Kern (Link darstellen) oder Plugin-Aktion «Ordner öffnen» (P-1) | S |
| L-09 | Fixierte Spalten beim waagrechten Blättern | F-07 | im Kern umgesetzt (B-257), Release 0.20.0; je Person, Vorgabe im Menüeintrag zurückgestellt (B-314) | – |
| L-10 | Zeitstrahl ohne Feiertage, ohne Export als PDF/Bild | A-06 | in Nr. 72 als «später bei Bedarf» vermerkt; Drucken über den Browser | M |
| L-11 | Liste aus Kind-Datensätzen ohne eigenen Filter | in A-01 nur offene nächste Schritte zeigen | Feld `naechster_schritt` am Vorhaben | – |
| L-12 | Gruppenüberschriften in Listen | A-03 «gruppiert» | OE als erste Spalte und erste Sortierstufe | – |
| L-13 | Symbole statt Werte in Listen | Priorität «als Symbol» | Bezeichnungen der Auswahlwerte mit Zeichen, z. B. «▲▲▲ Hoch» | – |
| L-14 | Projektordner anlegen (O-08), Abgleich mit der Themenliste (O-07), Anbindung NA/IN-Liste (O-06) | Abgrenzung | Plugin mit Zugriff auf die Ablage; Schnittstelle (P7); Table-Connector | je nach System |
| L-15 | App-Designer in 0.17.0 ohne Nummernkreis-Bedingung, Vorgaben, Mitkopieren, Tabellenschalter, Handbuch, Läufe | Nacharbeit | Abschnitt 9; Läufe im Gespräch mit P6b.2 (0.18.0) | – |

**Plugin P-1 «Projektliste»** (nur wenn nicht auf 0.18.0 gewartet wird oder für L-07/L-08). Bausteine aus der
Plugin-API 1.19:

1. **Listener `RecordSaving` auf `pl_vorhaben`:** setzt `prioritaet = 'hoch'` bei Must-do (R-03), lehnt aktive Vorhaben
   ohne Kurztitel ab (`RecordRejected`), rechnet `dauer_arbeitstage` aus `start`, `ende` und den Feiertagen (L-07),
   schreibt die Anzeige-Kennung `kennung` («P009.1») als Textfeld (L-02).
2. **Listener `RecordSaved` auf `pl_vorhaben`:** bei geändertem Status (`previous('status')`) Meldung in die Glocke an
   `verantwortlich` über `Saft::notify()` nach dem Commit (L-05); nach einer neuen Projektnummer die `kennung` der
   Teilvorhaben nachführen.
3. **Listener `RecordSaving` auf `pl_vorhaben_oe`:** lehnt eine OE ab, die am Vorhaben schon steht (L-03).
4. **Zeilenaktion `DataAction::RECORD`** «Ordner öffnen» mit `url()` auf `ordner_link` in neuem Tab (L-08).

Aufwand P-1: klein (zwei bis drei Tage mit Tests und Handbuch). Empfehlung: P-1 nur für L-07 und L-08 bauen, falls
gebraucht; L-02 bis L-05 löst der Kern (B-203, P2 in 0.18.0) dauerhaft und ohne Plugin.

## 13. Vorgehen

1. Offene Fragen O-01 bis O-15 mit dem Applikationsteam klären; Annahmen in Abschnitt 3 nachführen.
2. Auf 0.18.0 (oder `main`) im App-Designer: Fachkonzept = dieses Dokument; Schritt Datenmodell («Lege die App gemäss
   Abschnitt 4 an»), dann Auswertungen in drei Vorschlägen, Menüs, Rollen, optional Dokumentvorlage.
3. Nacharbeiten nach Abschnitt 9.
4. Mit Testdaten (Schritt Testdaten, ab 0.18.0) Sichten und Zeitstrahl prüfen, Testdaten entfernen.
5. Datenübernahme nach Abschnitt 10, Abnahme gegen die Pivot-Blätter.
6. Rollen besetzen, Handbuch hochladen, Excel-Datei stilllegen.
7. Nach Bedarf Plugin P-1 oder Regeln (P2) für L-04 und L-05.
