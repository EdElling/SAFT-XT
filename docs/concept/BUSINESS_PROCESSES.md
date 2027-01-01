# Konzept: Vorgänge – Benutzerführung entlang der Geschäftsprozesse in SAFT XT

Stand: 01.01.2027 (Ablaufbild umgesetzt, B-287; Vermerke in Abschnitten 2, 4 und 9) · 17.12.2026 (Abschnitt 9: dritte Rolle „Schulleitung“ der Musikschule 1.17, B-299) · 16.12.2026 (Abschnitt 9 mit der Musikschule-Demo abgeglichen; daraus Abschnitte 3, 5, 11, 12 und 13
nachgeführt) · 16.12.2026 (erste Fassung, Stand der Diskussion vom 16.12.2026) · Status: **Konzept, nicht eingeplant**.
Dieses Dokument beschreibt eine Ebene über Tabellen, Ansichten, Regeln, Läufen, Prozessen und Auswertungen: den
**Vorgang**, der einen Geschäftsprozess als Folge von Stationen zeigt und unerfahrene Personen auf Wunsch Schritt
für Schritt hindurchführt · Backlog: B-297 (EdElling/SAFT-XT-planung#300) · Bezug:
[WORKFLOWS.md](WORKFLOWS.md), [CONFIG_PERSPECTIVE.md](CONFIG_PERSPECTIVE.md), [MASKS.md](MASKS.md),
[PROCESSES.md](PROCESSES.md), [APPS.md](APPS.md), [AI_AGENTS.md](AI_AGENTS.md)

## Inhalt

1. Frage und Kurzfassung
2. Was heute trägt und was fehlt
3. Der Vorgang und seine Stationen
4. Die Seite eines Vorgangs
5. Geführter Durchgang
6. Drei Arten von Geschäftsprozessen
7. Pflege, Rechte, Menü, Paket
8. KI
9. Beispiele aus der Musikschule
10. Abgrenzung
11. Etappen und Aufwand
12. Leitplanken bis zur Umsetzung
13. Offene Fragen

## 1. Frage und Kurzfassung

Die Oberfläche von SAFT XT folgt heute den Daten: Das Menü zeigt Tabellen und Ansichten, daneben stehen
Auswertungen und die Automatisierung. Wer eine App benutzt, muss den Geschäftsprozess dahinter schon kennen: dass
nach dem Erfassen eines Schülers Kontaktperson und Anmeldung folgen, dass Rechnungen am Semesterbeginn aus dem
Rechnungslauf entstehen und erst mit dem Versenden überwacht werden, dass danach der Mahnlauf kommt. Dieses Wissen steht in Anleitungen oder in
den Köpfen. Die Frage vom 16.12.2026: Wie wird die datengetriebene Oberfläche um eine Führung entlang der
Geschäftsprozesse ergänzt, auf der Basis dessen, was schon gebaut und konzipiert ist?

Kurzfassung:

- Technisch fehlt wenig. Es fehlt eine **beschreibende Ebene** über den Bausteinen: der **Vorgang**. Er nennt die
  **Stationen** eines Geschäftsprozesses in ihrer Reihenfolge, und jede Station verweist auf ein vorhandenes Objekt
  (Ansicht, später Maske, Regel, Lauf, Prozess, Auswertung) oder beschreibt einen Schritt ausserhalb der App.
- Ein Vorgang ist **beschreibend, nicht erzwingend**. Er führt keine Marke durch die Stationen und sperrt nichts.
  Erzwungen wird weiter nur im Schreibweg, durch Regeln, Prozesse und später das Zustandsmodell.
- Ein Vorgang ist **linear**. Statt Verzweigungen gibt es Verweise auf andere Vorgänge; welchem Weg sie folgt,
  entscheidet die Person.
- Jeder Vorgang hat eine **Seite**, die die Stationen mit Zuständigen, Knöpfen und offenen Fällen zeigt
  (Abschnitt 4), und kann als **geführter Durchgang** aufgerufen werden, der wie ein Assistent („Wizard“) von
  Station zu Station führt und den entstandenen Datensatz mitnimmt (Abschnitt 5).
- Vorgänge stehen in einem **eigenen Menüzweig** je App. Der Zweig der Tabellen bleibt, für schnelles Nachschlagen
  und für die Verwaltung, und lässt sich wie heute über Rollen ausblenden.
- Vorgänge werden **von Hand gepflegt** wie Läufe und Prozesse, nur eine Stufe abstrakter. „App gestalten“ schlägt
  sie aus dem Fachkonzept vor, der Daten-Assistent verwendet sie als Kontext.

**Nicht Ziel:** eine zweite Engine neben `saft-process/1`, eine BPMN-Oberfläche, ein zweites Rechtesystem, eine
zweite Stelle, die Formulare baut. Ein Vorgang führt nichts aus, was nicht auch ohne ihn ausführbar wäre.

Entscheide vom 16.12.2026: Begriff „Vorgang“ mit „Stationen“; eigener Menüzweig zusätzlich zu den Tabellen; linear
mit Verweisen; Pflege von Hand und Vorschlag durch die KI; geführter Durchgang als Wunsch für später.

## 2. Was heute trägt und was fehlt

| Baustein | Stand | Rolle im Vorgang |
|---|---|---|
| Ansicht am Menüeintrag mit eigenem Formular (Nr. 103) | gebaut | manuelle Station: Erfassen, Liste öffnen |
| Regeln, Läufe, Prozesse mit Zusammenfassung in Klartext (`SummaryText`, Nr. 99) | gebaut | automatische Station |
| Aufgaben in Prozessen (Nr. 88), „Meine Aufgaben“ | gebaut | Station, an der jemand entscheidet |
| Start von Hand am Datensatz, Muster (Nr. 104, 106) | gebaut | Station mit Knopf am Datensatz |
| Kacheln und Gruppen der Seite „Automatisierung“ (`AutomationTiles`, Nr. 107) | gebaut | Darstellung automatischer Stationen |
| Auswertungen, Dokumentvorlagen | gebaut | Kontrolle, Beleg |
| Fachkonzept je App (`AppConcepts`, Nr. 70), App-Handbuch (B-192) | gebaut | Quelle für Vorschlag und Hinweistexte |
| Masken, besonders Aktionsmaske (MASKS.md Art C) | Perspektive | bessere manuelle Station |
| Startseite je Rolle (B-279), Zustandsmodell (B-281), Ablaufbild (B-287, umgesetzt) | Perspektive | Einstieg, Sicht am Datensatz, Bild |

Es fehlt:

- **Der freie manuelle Schritt als benannter Teil eines Ablaufs.** „Neuen Schüler erfassen“ ist heute ein
  Menüeintrag auf eine Tabelle. Dass er der Anfang von etwas ist, steht nirgends.
- **Der Zusammenhang der Objekte.** Was zu einem Geschäftsprozess gehört, liegt in fünf Menüs. Die Gruppen der
  Automatisierung bündeln nur Läufe und Prozesse.
- **Die Reihenfolge über Bausteine hinweg.** Das Fachkonzept beschreibt sie als freien Text, den nur „App
  gestalten“ liest.
- **Die Führung.** Niemand sagt nach dem Speichern: „Als Nächstes die Anmeldung zu einem Kurs.“

## 3. Der Vorgang und seine Stationen

Ein **Vorgang** gehört zu einer App und hat einen stabilen Schlüssel, Name und Beschreibung je Sprache, eine
Reihenfolge im Menü und eine geordnete Liste von Stationen.

Eine **Station** hat einen Namen und einen Hinweistext je Sprache (ein bis zwei Sätze: was ist hier zu tun, woran
erkennt man, dass es erledigt ist), optional eine zuständige Rolle der App und eine Art:

| Art | Verweist auf | Zeigt | Knopf |
|---|---|---|---|
| **Erfassen / Bearbeiten** | Menüeintrag mit Ansicht (später Maske) | Zuständige, offene Fälle | „Erfassen“, „Liste öffnen“ |
| **Seite** | anderer Menüeintrag, namentlich die Seite eines Plugins („Präsenz erfassen“, „Stundenplan“) | Name und Beschreibung | „Öffnen“ |
| **Automatisch** | Regel, Lauf oder Prozess | Zusammenfassung in Klartext, letzter Lauf, nächster Termin, laufende Instanzen (die Kachel aus Nr. 107) | „Starten“, „Vorschau öffnen“ oder keiner |
| **Aufgabe** | Aufgabe eines Prozesses | wer entscheidet, wie viele offen | „Meine Aufgaben“ |
| **Kontrolle** | Auswertung oder Ansicht | Kennzahl oder Trefferzahl | „Öffnen“ |
| **Ausserhalb** | nichts | nur der Hinweistext („Eltern unterschreiben den Vertrag“) | keiner |
| **Weiter mit Vorgang** | anderer Vorgang derselben App | Name und Beschreibung des Ziels | „Zum Vorgang“ |

Festlegungen:

- **Offene Fälle sind die Trefferzahl einer Ansicht.** Eine Station kann eine Ansicht nennen, deren Treffer
  „offen“ bedeuten („Rechnungen im Entwurf“). Die Zahl zählt mit den Zeilenrechten der Person. Mehr Mechanik gibt
  es nicht; ein späteres Zustandsmodell (B-281) kann dieselbe Stelle bedienen, ohne dass sich die Station ändert.
  **Voraussetzung, die heute fehlt:** Die Ansicht am Menüeintrag (`DataView`) kennt Spalten, Formularfelder und
  „nur lesen“, aber keinen festen Filter. Sie braucht eine Bedingung in der Formelsprache, wie das `when` einer
  Regel (`status = 'entwurf'`), keine zweite Filtersprache (CONFIG_PERSPECTIVE Leitplanke 5). Das ist Teil von V1
  und für sich nützlich („Offene Rechnungen“ als Menüeintrag).
- **Linear.** Die Stationen haben eine Reihenfolge, keine Bedingungen und keine Sprünge. Wo ein Geschäftsprozess
  sich teilt („bei Ablehnung …“), steht eine Station „Weiter mit Vorgang“ oder ein Satz im Hinweistext. Die Person
  entscheidet.
- **Beschreibend.** Niemand muss Station 2 nach Station 1 aufrufen; die Tabellen bleiben direkt erreichbar. Ein
  Vorgang ändert nicht, was erlaubt ist.
- **Verweise über Schlüssel.** Jede Station nennt ihr Objekt über dessen stabilen Schlüssel und meldet den Verweis
  an die Nutzungen (CONFIG_PERSPECTIVE Leitplanken 3 und 4). Ein Lauf, der in einem Vorgang steht, lässt sich nicht
  stillschweigend löschen.
- **Zusätzliches** neben den Stationen: eine Liste „Gehört dazu“ mit Auswertungen, Dokumentvorlagen und einem
  Abschnitt des App-Handbuchs, ohne Reihenfolge.

## 4. Die Seite eines Vorgangs

```
Semesterabrechnung · Musikschule                    Semester: [HS 2026 ▾]   [Geführt starten]

 (1) Anmeldungen ─▶ (2) Rechnungen ─▶ (3) Rechnungen   ─▶ (4) Versenden ─▶ (5) Zahlung    ─▶ (6) Zahlungen
     prüfen            erzeugen          kontrollieren                        überwachen        erfassen
     Musikschule       Musikschule       Musikschule       Musikschule       automatisch       Musikschule
     84 ohne Rechnung  Lauf, zuletzt     84 im Entwurf                       12 laufen         [Erfassen]
     [Liste öffnen]    01.08.            [Liste öffnen]                      3 erinnert
                       [Vorschau öffnen]

 ▸ (3) Rechnungen kontrollieren: Prüfen Sie Stichproben der erzeugten Rechnungen und das PDF aller
       Rechnungen. Erledigt, wenn keine Rechnung des Semesters mehr im Entwurf steht.

 Gehört dazu: Auswertung „Offene Rechnungen je Kontaktperson“ · Vorlage „Semesterrechnung“ · Handbuch
```

Die Skizze zeigt den Vorgang 9.2 mit den Objekten der Musikschule-Demo; die Zähler setzen Ansichten mit Bedingung
voraus (Abschnitt 3).

- Auf breiten Bildschirmen stehen die Stationen nebeneinander, auf schmalen untereinander. Ein Klick auf eine
  Station klappt Hinweistext und Einzelheiten auf.
- **Stationen anderer Rollen sind sichtbar, aber abgeblendet** und ohne Knopf. Wer nur Station 1 bedient, sieht
  trotzdem, was danach geschieht und wer zuständig ist. Zahlen erscheinen nur, wo die Person das Objekt dahinter
  lesen darf.
- Eine automatische Station verwendet den Kachel-Baustein der Seite „Automatisierung“ und zeigt die
  Zusammenfassung aus `SummaryText`, dazu das Ablaufbild (B-287, umgesetzt, Nr. 120).
- Die Seite ist selbst ein Baustein: Eine Startseite je Rolle (B-279) kann „meine Stationen“ aus allen Vorgängen
  zeigen, das Dashboard eine Karte „Vorgänge“.

## 5. Geführter Durchgang

Wunsch vom 16.12.2026: Wo möglich, soll ein Vorgang wie ein „Wizard“ aufgerufen werden können, der unerfahrene
Personen durch Routinearbeiten führt.

**Zielbild:** „Geführt starten“ öffnet die erste Station, die die Person bedienen darf. Über dem Formular oder der
Liste steht eine Leiste:

```
Vorgang „Schüler aufnehmen“ · Schritt 1 von 3: Schüler erfassen                     [Abbrechen]
Erfassen Sie die Stammdaten. Kontaktpersonen und Rechnungsempfänger folgen im nächsten Schritt.
────────────────────────────────────────────────────────────────────────────────────────────
  … das gewöhnliche Formular der Ansicht …
                                                 [Speichern und weiter: Kontaktperson ▸]
```

- **Dieselben Formulare.** Der Durchgang rahmt die vorhandene Seite, er baut kein eigenes Formular (MASKS
  Leitplanke 2). Gespeichert wird über den gewöhnlichen Schreibweg mit allen Regeln.
- **Der Datensatz geht mit.** Eine Station kann angeben, dass sie den Datensatz einer früheren Station übernimmt:
  als den Datensatz, der geöffnet wird, oder als Vorgabe für ein Beziehungsfeld (die neue Belegung zeigt auf den
  eben erfassten Schüler). Das ist die einzige zusätzliche Angabe gegenüber Abschnitt 3 und nennt Felder über ihren
  Schlüssel.
- **Ein Wert geht mit.** Periodische Vorgänge führen keinen Datensatz mit, sondern eine Angabe (das Semester, der
  Stichtag). Ein Vorgang kann darum Parameter haben, beschrieben wie die eines Laufs (`ParamInputs`); der Durchgang
  fragt sie am Anfang ab und gibt sie an den Startdialog eines Laufs und an die Bedingung einer Ansicht weiter
  (Befund aus Abschnitt 9).
- **Automatische Stationen** zeigen im Durchgang, was jetzt von selbst geschieht oder geschehen ist („Die Zahlung
  wird jetzt überwacht“ mit Link), oder den Startdialog des Laufs aus `ParamInputs`.
- **Wechsel der Zuständigkeit beendet den Durchgang.** Folgt eine Station einer anderen Rolle, endet er mit „Als
  Nächstes: Präsenz erfassen (Lehrperson)“. Eine Übergabe als Aufgabe ist Sache eines Prozesses oder eines Musters
  („Angabe einholen“), nicht des Vorgangs; die Abschlussseite kann den Start eines solchen Musters anbieten.
- **Unterbrechen und fortsetzen.** Ein Durchgang ist ein kleiner Zustand je Person: Vorgang, Station, mitgeführte
  Datensätze. Er lässt sich abbrechen und unter „Angefangen“ fortsetzen; gespeicherte Daten bleiben in jedem Fall.
  Er sperrt nichts und ist für andere unsichtbar. Er ist keine Prozessinstanz.
- **Wo es nicht geht:** Stationen „Ausserhalb“ und „Weiter mit Vorgang“ sind im Durchgang eine Textseite mit
  „Weiter“ bzw. einer Auswahl. Ein Vorgang, dessen Stationen alle bei verschiedenen Rollen liegen, hat keinen
  sinnvollen Durchgang; der Knopf erscheint nur, wenn die Person mindestens zwei aufeinanderfolgende Stationen
  bedienen darf oder der Vorgang aus einer einzigen besteht.

Der Durchgang ist die Stelle, an der später eine **Aktionsmaske** (MASKS Art C) am meisten nützt: Eine Station
„Umbuchung“ ist dann eine Maske statt ein Formular plus Lauf.

## 6. Drei Arten von Geschäftsprozessen

Dieselbe Definition, verschiedene Sichten:

- **Fallbezogen** (Anmeldung, Antrag, Auftrag): Ein Datensatz durchläuft die Stationen. Zusätzlich zur Seite steht
  am Datensatz „Station 2 von 3, als Nächstes: Zu einem Kurs anmelden“. Das setzt voraus, dass sich aus dem Datensatz ablesen
  lässt, wo er steht: über die Ansichten der Stationen (er ist Treffer von „ohne aktive Anmeldung“) oder später über das
  Zustandsmodell. Der Abschnitt „Workflows“ am Datensatz (Nr. 104) ist der Ort dafür.
- **Periodisch** (Semesterabrechnung, Mahnwesen, Semesterwechsel): Die Seite wirkt als Checkliste mit Läufen und Kontrollen. Der
  Durchgang ist hier die natürliche Form; „erledigt“ je Periode ergibt sich aus dem letzten Lauf und den Zählern,
  nicht aus Haken.
- **Einzelschritt** (Stammdatenpflege, Umbuchung): eine Station allein. Sie steht als Vorgang im Menü, damit sie
  unter ihrem fachlichen Namen auffindbar ist, und der Durchgang ist ein Formular mit Hinweistext.

## 7. Pflege, Rechte, Menü, Paket

- **Formular „Vorgang“** unter den Werkzeugen der App, gebaut wie die Formulare „Lauf“ und „Prozess“: Kopf, dann
  die Stationen als Liste von Blöcken mit Art, Verweis (Auswahl aus den Objekten der App), Rolle, Hinweistext,
  Ansicht für offene Fälle und Übernahme des Datensatzes. Eine Vorschau zeigt die Seite. Ein Prüfer meldet
  Verweise auf Fehlendes und Stationen, die niemand bedienen kann.
- **Recht:** ein Recht „Vorgänge verwalten“ je App. Für das Ansehen gibt es kein Recht je Vorgang: Sichtbar ist ein
  Vorgang für alle Mitglieder der App (optional eingeschränkt auf Rollen, wie ein Menüeintrag), benutzbar ist eine
  Station, wenn die Person das Objekt dahinter benutzen darf. Der Vorgang erteilt nie ein Recht.
- **Menü:** ein Zweig „Vorgänge“ je App, ein Eintrag je Vorgang, über die bestehende Menüstruktur mit
  `permission_name` und Rollenfilter. Der Zweig der Tabellen bleibt unverändert.
- **Paket:** eigener Teil in `saft-app/1` mit Export, Import und Vergleich im Änderungsplan; Verweise als
  Schlüssel. Die Demo-Apps liefern ihre Vorgänge mit.
- **Sprachen:** Namen und Hinweistexte nach der Speicherregel aus I18N (E3), wie bei Gruppen und Definitionen.
- **Audit:** Das Model protokolliert Änderungen wie jede Definition.

## 8. KI

- **„App gestalten“:** ein Schritt „Vorgänge“ nach dem Muster `DesignStep`, nach dem Schritt „Automatisierung“
  (P6b.3). Er liest das Fachkonzept und den Stand der App, schlägt Vorgänge mit Stationen und Hinweistexten vor und
  zeigt sie zur Durchsicht. Er schreibt nur, was das Formular auch schreiben könnte.
- **Daten-Assistent:** Die Vorgänge der App sind Kontext. Auf „Wie melde ich einen Schüler an?“ antwortet er mit
  den Stationen und Links und bietet den geführten Durchgang an. Hinweistexte sind Konfiguration und enthalten
  keine Personendaten; Zähler gehen wie jede Zahl nur nach den Regeln aus Nr. 62 an das Modell.
- **Formular-Assistent** für das Formular „Vorgang“ wie bei Regeln und Prozessen (Nr. 81, 100), sobald das
  Formular steht.
- **Handbuch:** Aus Vorgängen und Hinweistexten lässt sich ein Kapitel „Abläufe“ des App-Handbuchs erzeugen; die
  Station verlinkt umgekehrt auf ihren Abschnitt.

## 9. Beispiele aus der Musikschule

Abgeglichen am 16.12.2026 mit der Demo-App (`musikschule.saft-app.json`) und dem Plugin `musikschule-planung`,
nachgeführt am 17.12.2026 auf Stand 1.17. Die Demo hat drei Rollen: „Musikschule“ (Verwaltung, alle Rechte der
App), „Lehrperson“ (liest Stammdaten, erfasst Präsenzen, sieht den Stundenplan) und seit 1.17 „Schulleitung“ (liest
alles, pflegt die Unterrichtsplanung, sieht die Finanzen nur lesend, entscheidet über den Zahlungsaufschub; B-299,
EdElling/SAFT-XT-planung#303). Verrechnet wird je Semester. Rechnungen kennen
„Entwurf“, „Versendet“ und „Storniert“; „bezahlt“ ergibt sich aus dem berechneten Feld „Offen“. Anmeldungen kennen
„Warteliste“, „Aktiv“ und „Abgemeldet“.

Legende: **vorhanden** heisst, das Objekt gibt es in der Demo; *fehlt* heisst, die Station bräuchte etwas Neues.

### 9.1 Schüler aufnehmen (fallbezogen, Rolle Musikschule)

| Nr. | Station | Art | Objekt in der Demo |
|---|---|---|---|
| 1 | Schüler erfassen | Erfassen | Tabelle „Schüler“: **vorhanden** |
| 2 | Kontaktperson erfassen und zuordnen, Rechnungsempfänger bestimmen | Erfassen | „Kontaktpersonen“, „Schüler-Kontakte“, Feld „Rechnung an“: **vorhanden**; übernimmt den Schüler als Vorgabe |
| 3 | Zu einem Kurs anmelden | Erfassen | „Anmeldungen“: **vorhanden**; übernimmt den Schüler. Hinweise des Plugins zu Warteliste und Raumgrösse greifen im gewöhnlichen Formular |
| 4 | Instrument mieten (bei Bedarf) | Weiter mit Vorgang | 9.5 |
| 5 | Rechnung folgt mit der Semesterabrechnung | Weiter mit Vorgang | 9.2 |

Offen an Station 3: „Schüler ohne aktive Anmeldung“ lässt sich nicht als Bedingung über die Felder des Schülers
ausdrücken (Bedingung über Kind-Datensätze), ausser über ein berechnetes Feld „Anzahl aktive Anmeldungen“. Einfach
ist dagegen „Anmeldungen auf Warteliste“. Der ganze Vorgang liegt bei einer Rolle und ist ein Durchgang.

### 9.2 Semesterabrechnung (periodisch, Rolle Musikschule, Parameter: Semester)

| Nr. | Station | Art | Objekt in der Demo |
|---|---|---|---|
| 1 | Anmeldungen prüfen | Kontrolle | Ansicht „aktiv und ohne Rechnung“ (`status = 'aktiv' and rechnung = ''`): *Ansicht mit Bedingung fehlt* |
| 2 | Rechnungen erzeugen | Automatisch | Lauf „Rechnungslauf“ mit Vorschau, erzeugt die Semesterrechnung als PDF: **vorhanden** |
| 3 | Rechnungen kontrollieren | Kontrolle | Ansicht „Rechnungen im Entwurf“: *fehlt*; bei Bedarf Muster „Freigabe einholen“ am Datensatz: **vorhanden** |
| 4 | Rechnungen versenden | Erfassen / Ausserhalb | Status von Hand oder per Sammeländerung auf „Versendet“; der Versand selbst geschieht ausserhalb. *Kein benannter Schritt vorhanden* |
| 5 | Zahlungseingang überwachen | Automatisch | Prozess „Zahlung überwachen“, startet beim Versenden von selbst: **vorhanden** |
| 6 | Zahlungen erfassen | Erfassen | Tabelle „Zahlungen“: **vorhanden** |
| 7 | Offene Posten | Kontrolle | Auswertung „Offene Rechnungen je Kontaktperson“: **vorhanden** |

Dazu gehört: Auswertung „Einnahmen je Fach und Semester“, Vorlage „Semesterrechnung“. Station 4 ist der schwächste
Punkt: „Versenden“ ist in der Demo ein Wechsel im Statusfeld ohne eigenen Namen. Als Station bräuchte es eine Regel
mit Knopf (Nr. 82) oder später einen Übergang des Zustandsmodells.

### 9.3 Mahnwesen (periodisch, Rollen Musikschule und Schulleitung, Parameter: Stichtag)

| Nr. | Station | Art | Objekt in der Demo |
|---|---|---|---|
| 1 | Offene Posten sichten | Kontrolle | Auswertung „Offene Rechnungen je Kontaktperson“: **vorhanden** |
| 2 | Mahnen | Automatisch | Lauf „Mahnlauf“ mit Vorschau; vor der dritten Mahnung eine Mitteilung: **vorhanden** |
| 3 | Einzelfall auf Wiedervorlage | Automatisch | Prozess „Rechnung nachfassen“: **vorhanden** |
| 4 | Zahlungsaufschub beantragen und entscheiden | Automatisch (mit Aufgaben) | Prozess „Zahlungsaufschub“: **vorhanden**; die Verwaltung beantragt, die Schulleitung entscheidet |

„Zahlungsaufschub“ ist kein eigener Vorgang: Der Prozess enthält Antrag, Entscheid und Mitteilung schon als
Aufgaben. Ein Vorgang beschreibt das Innere eines Prozesses nicht nach; die Station zeigt dessen Zusammenfassung
und das Ablaufbild (B-287).

### 9.4 Semester vorbereiten und Unterricht (periodisch, drei Rollen)

| Nr. | Station | Art | Rolle | Objekt in der Demo |
|---|---|---|---|---|
| 1 | Semester und Ferien anlegen | Erfassen | Schulleitung | Tabellen „Semester“, „Ferien“: **vorhanden** |
| 2 | Kurse ins nächste Semester übernehmen | Automatisch | Schulleitung | Aktion des Plugins an der Liste „Kurse“: **vorhanden**, aber *nicht als Station ansprechbar* |
| 3 | Kurse prüfen (Lehrperson, Raum, Zeit) | Kontrolle | Schulleitung | Tabelle „Kurse“, Auswertung „Belegung je Kurs“: **vorhanden** |
| 4 | Lektionen erzeugen | Automatisch | Schulleitung | Aktion des Plugins: **vorhanden**, *nicht ansprechbar* |
| 5 | Stundenplan | Seite | alle | Seite des Plugins: **vorhanden** |
| 6 | Präsenz erfassen | Seite | Lehrperson | Seite des Plugins: **vorhanden** |
| 7 | Präsenz und Honorar auswerten | Kontrolle | Schulleitung, Musikschule | Auswertungen „Präsenzquote je Schüler“, „Unterrichtsstunden und Honorar je Lehrperson“: **vorhanden** |

Die Schulleitung plant (1 bis 4), die Lehrperson unterrichtet (5 und 6), ausgewertet wird wieder oben (7). Die
Lehrperson sieht die Stationen 1 bis 4 und 7 abgeblendet. Die Rolle „Musikschule“ darf in der Demo weiterhin alles;
die Spalte nennt, wer fachlich zuständig ist.

### 9.5 Weitere

- **Instrument vermieten:** „Mietinstrumente“ → „Mietverträge“ (unterschriebener Vertrag als Datei, die Unterschrift
  ausserhalb) → Rechnungsposition „Instrumentenmiete“ von Hand, weil der Rechnungslauf laut Beschreibung nur
  Anmeldungen verrechnet.
- **Lehrperson aufnehmen:** Lehrperson erfassen → Unterrichtsfächer zuordnen → Benutzer verknüpfen (Feld
  „Benutzer“) → als Mitglied der App mit Rolle „Lehrperson“ eintragen. Kein Einzelschritt, und die letzte Station
  liegt in der App-Verwaltung.
- **Vorspiel organisieren:** „Veranstaltungen“ → „Auftritte“.
- **Echte Einzelschritte:** Zahlung erfassen, Ferien erfassen.

### 9.6 Befunde

1. **Ansichten mit Bedingung fehlen ganz.** Kein Menüeintrag der Demo hat einen Filter, weil `DataView` keinen
   kennt. Ohne ihn gibt es keine Zähler (Abschnitt 3). Gebraucht würden: Anmeldungen ohne Rechnung, Anmeldungen
   auf Warteliste, Rechnungen im Entwurf, versendete Rechnungen mit offenem Betrag.
2. **Bedingungen über Kind-Datensätze** („Schüler ohne Anmeldung“) gehen nur über ein berechnetes Feld. Für V1
   genügt das; es ist als Grenze zu nennen.
3. **Aktionen eines Plugins sind keine Stationen.** „Kurse übernehmen“ und „Lektionen erzeugen“ sind Knöpfe an
   einer Liste. Als Befehle des Katalogs (B-214, MASKS Leitplanke 5) wären sie als Lauf startbar und damit
   Station. Bis dahin bleibt nur eine Station „Erfassen“ auf die Liste mit Hinweistext „Knopf … verwenden“.
   Seiten eines Plugins gehen als Stationsart „Seite“ (in Abschnitt 3 ergänzt).
4. **Ein Wechsel im Statusfeld ist kein benannter Schritt** (9.2 Station 4). Lösung heute: Regel mit Knopf;
   später das Zustandsmodell. Das spricht dafür, B-281 nicht zu weit hinter die Vorgänge zu legen.
5. **Periodische Vorgänge führen einen Wert mit, keinen Datensatz** (Semester, Stichtag). Vorgänge brauchen
   Parameter (in Abschnitt 5 ergänzt).
6. **Die Übernahme des Datensatzes trägt.** In 9.1 und 9.5 genügt ein mitgeführter Datensatz (der Schüler, das
   Instrument, die Lehrperson) als Vorgabe für ein Beziehungsfeld. Mehrere braucht keines der Beispiele.
7. **Kind-Listen am Datensatz konkurrieren mit Stationen.** Kontakte und Anmeldungen lassen sich schon heute am
   Schüler-Datensatz als Kind-Listen erfassen. Der Durchgang muss entscheiden, ob Station 2 und 3 eigene Formulare
   öffnen oder auf dem Schüler-Datensatz bleiben und zur Kind-Liste führen. Offen (Abschnitt 13).
8. **Ein Prozess mit Aufgaben ist eine Station**, kein Vorgang (9.3). Die Stationsart „Aufgabe“ braucht kein
   Beispiel der Demo; sie bleibt für Vorgänge, in denen eine Aufgabe zwischen manuellen Schritten liegt, ist aber
   für V1 entbehrlich.
9. **Rollenwechsel waren in der Demo selten** (nur 9.4). Seit 1.17 zeigt die Rolle „Schulleitung“ zwei: Planung
   und Unterricht in 9.4, Antrag und Entscheid im Zahlungsaufschub (9.3). Sekretariat und Finanzen sind weiter eine
   Rolle; mehr Wechsel prüft die Lager-Demo oder das Fachkonzept „Vorhaben“
   ([VORHABEN_SOLUTION.md](../projects/VORHABEN_SOLUTION.md)).
10. **Eine Station liegt ausserhalb der Daten der App** (Mitglied mit Rolle eintragen, 9.5). Sie ist als „Seite“
    ansprechbar, aber nur für Personen, die die App verwalten.

## 10. Abgrenzung

- **Gegenüber Prozessen der Engine:** Ein Prozess wird ausgeführt, hat Instanzen, wartet, schreibt und ist
  freigegeben. Ein Vorgang wird gelesen. Ein Prozess ist oft eine Station eines Vorgangs, nie umgekehrt. Wer
  erzwingen will, dass auf A zwingend B folgt, baut einen Prozess mit Aufgaben, keinen Vorgang.
- **Gegenüber Gruppen der Automatisierung (Nr. 107):** Gruppen ordnen Kacheln und tragen später das Startrecht
  (W4). Sie bleiben. Ein Vorgang ordnet nach Ablauf, nicht nach Thema, und umfasst auch Manuelles.
- **Gegenüber Masken:** Eine Maske ist der Inhalt einer Station, der Vorgang die Folge. Der Vorgang braucht Masken
  nicht, gewinnt aber durch sie.
- **Gegenüber dem Zustandsmodell (B-281):** Das Zustandsmodell sagt, was an einem Datensatz zulässig ist. Der
  Vorgang sagt, was eine Person als Nächstes tun soll. Stationen und Zustände decken sich oft; verbunden werden sie
  über die Ansicht der Station, nicht über eine feste Kopplung.
- **Gegenüber der Startseite je Rolle (B-279):** Die Startseite beantwortet „was steht für mich an“, über alle
  Vorgänge. Sie verwendet die Bausteine der Vorgangsseite.

## 11. Etappen und Aufwand

Grobe Schätzung, nicht eingeplant. Insgesamt XL; aufgeteilt wird erst bei der Zuteilung zu einem Release.

| Etappe | Inhalt | Aufwand |
|---|---|---|
| **V1** | Bedingung an der Ansicht eines Menüeintrags (Voraussetzung für Zähler, Abschnitt 3); Vorgang und Stationen (ohne Übernahme des Datensatzes), Formular mit Prüfer, Seite mit Zählern, Menüzweig, Recht, Nutzungen | L bis XL; die Bedingung an der Ansicht lässt sich als eigene Etappe vorziehen |
| **V2** | Teil in `saft-app/1` mit Änderungsplan, Vorgänge der Demo-Apps, Verweis ins App-Handbuch | M |
| **V3** | Geführter Durchgang: Leiste, Parameter des Vorgangs, Übernahme des Datensatzes, Unterbrechen und Fortsetzen | L |
| **V4** | KI: Schritt in „App gestalten“, Kontext des Daten-Assistenten, Formular-Assistent | M bis L |
| **V5** | Sicht am Datensatz für fallbezogene Vorgänge | M, sinnvoll zusammen mit B-281 |

V1 und V2 hängen weder von Masken noch vom Zustandsmodell ab. V3 ist ohne Masken möglich, mit ihnen besser.

## 12. Leitplanken bis zur Umsetzung

Zusätzlich zu WORKFLOWS.md Abschnitt 9, CONFIG_PERSPECTIVE.md Abschnitt 8 und MASKS.md Abschnitt 11:

1. **Jedes Objekt, das Station werden kann, hat einen stabilen Schlüssel, einen Namen und eine Beschreibung je
   Sprache** und ist über einen Link aufrufbar, der ohne Kenntnis seiner Art gebildet werden kann. Gilt schon für
   Ansichten an Menüeinträgen, Definitionen und Auswertungen; neue Objektarten (Masken, benannte Ereignisse) halten
   sich daran.
2. **Seiten für Datensätze nehmen Vorgaben von aussen an** (zu öffnender Datensatz, Vorgabe für ein Feld, Ziel nach
   dem Speichern) über einen gemeinsamen, geprüften Weg, nicht je Seite verschieden. Der geführte Durchgang braucht
   genau das.
3. **Zusammenfassungen in Klartext bleiben an einer Stelle** (`SummaryText`); eine Station zeigt sie, sie
   formuliert nichts nach.
4. **Zähler sind Treffer von Ansichten** mit den Rechten der Person. Kein zweiter Zählmechanismus je Seite. Bekommt
   die Ansicht eines Menüeintrags einen Filter, dann als Bedingung der Formelsprache.
7. **Was ein Plugin als Arbeitsschritt anbietet, ist ein Befehl des Katalogs oder eine Seite mit Menüeintrag**,
   kein Knopf, der nur an einer Liste hängt (Befund 9.6 Nr. 3).
5. **Gruppen der Automatisierung werden nicht zu Vorgängen ausgebaut** und bekommen keine Reihenfolge von
   Schritten.
6. **Kein Statusfeld voraussetzen** (CONFIG_PERSPECTIVE Leitplanke 6): Wo eine Station „offen“ bestimmt, ist es
   eine Ansicht.

## 13. Offene Fragen

1. Reicht „sichtbar für alle Mitglieder der App“, oder braucht ein Vorgang eine Einschränkung auf Rollen von
   Anfang an?
2. Zeigt die Seite Zähler sofort oder erst auf Klick (Abfragebudget bei vielen Stationen)?
3. Geführter Durchgang: eigene kleine Tabelle je Person oder Zustand in der Sitzung? Wie lange lebt ein
   angefangener Durchgang?
4. Übernahme des Datensatzes: „öffnen“ und „Vorgabe für ein Beziehungsfeld“ mit einem mitgeführten Datensatz
   genügen den Beispielen der Musikschule (9.6 Nr. 6). Gilt das auch für Lager und „Vorhaben“?
5. Verweise auf Vorgänge anderer Apps (wie B-276 für Prozesse)?
6. Soll ein Vorgang im Portal (PORTAL.md) als geführte Strecke für Besucher dienen können?
7. Reihenfolge gegenüber Masken (B-248), Startseiten (B-279) und Zustandsmodell (B-281). Der Abgleich mit der
   Musikschule (9.6 Nr. 4) spricht dafür, das Zustandsmodell näher an die Vorgänge zu rücken.
8. Durchgang bei Kind-Datensätzen: eigenes Formular je Station oder Führung zur Kind-Liste am Haupt-Datensatz
   (9.6 Nr. 7)?
9. ~~Bekommt die Demo eine dritte Rolle?~~ Entschieden 16.12.2026: Rolle „Schulleitung“, umgesetzt mit Musikschule
   1.17 (B-299).
