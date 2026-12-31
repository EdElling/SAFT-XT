# Perspektive: App-Entwicklung durch Konfiguration – fehlende Bausteine und Leitplanken in SAFT XT

Stand: 31.12.2026 (Abschnitt 8 Leitplanke 7: persönliche Abläufe und das Konto, B-308, Nr. 116) · 31.12.2026 (Abschnitt 8 Leitplanke 7: kein Empfänger mehr, B-307, Nr. 115) · 31.12.2026 (Abschnitt 8 Leitplanken 3 und 7: Nutzungen einer Person, B-292, Nr. 114) · 16.12.2026 (Abschnitt 8: Verweis auf die Leitplanken für Vorgänge, B-297) · 16.12.2026 (Abschnitt 8 Leitplanken 3, 4 und 7: mitgelieferte Muster, B-272/W2, Nr. 106) · 16.12.2026 (Abschnitt 8 Leitplanken 3, 4 und 7: bestimmte Personen als Empfänger, B-262, Nr. 105) · 16.12.2026 (Abschnitt 8 Leitplanken 3, 4, 6 und 7: Start von Hand am Datensatz, Parameterarten „Person“ und Auswahlliste, B-272/W1, Nr. 104) · 15.12.2026 (Abschnitt 8 Leitplanken 3, 4, 5 und 7: Formular einer Ansicht, B-265/E1, Nr. 103) · 15.12.2026 (Abschnitt 8 Leitplanke 5: Prüf-Assistent für Anträge zeigt den Klartext aus `SummaryText`, kein neues Werkzeug mit Verweisen, P6b.2b, Nr. 101) · 15.12.2026 (Abschnitt 8 Leitplanken 3 und 5: Assistent für Prozesse schreibt nur das JSON, P6b.2a, Nr. 100) · 15.12.2026 (Abschnitt 8 Leitplanken 3 und 5: Blockeditor aus P5.3a) · 15.12.2026 (Abschnitt 8 Leitplanke 3: Gegenstück aus P5.2) · 14.12.2026 (Abschnitt 2: Export und Import aus Läufen, B-282) · 13.12.2026 (erste Fassung, Stand der Diskussion vom 13.12.2026; Abschnitt 5 um Beispiel, Abgrenzung
und Einordnung „freiwillig je Tabelle“ ergänzt) · Status: **Perspektive, kein Lösungskonzept**.
Dieses Dokument hält fest, welche Bausteine dem Ziel „Datenbankanwendungen so weit wie möglich konfigurieren“ noch
fehlen, was vor einem Lösungskonzept zu klären ist und welche **Leitplanken** (Abschnitt 8) bis dahin für jede neue
Entwicklung gelten, damit keine Umbauten nötig werden. Je Thema entsteht später ein eigenes Konzept ·
Backlog: B-279 (Startseiten), B-280 (Lebenszyklus der Konfiguration), B-281 (Zustandsmodell),
EdElling/SAFT-XT-planung#265 bis #267; bestehend B-060 (#51), B-023 (#26) · Bezug:
[WORKFLOWS.md](WORKFLOWS.md), [MASKS.md](MASKS.md), [PROCESSES.md](PROCESSES.md), [APPS.md](APPS.md),
[REST_CONNECTIONS.md](REST_CONNECTIONS.md), [PORTAL.md](PORTAL.md), [MULTI_TENANCY.md](MULTI_TENANCY.md)

## Inhalt

1. Frage und Kurzfassung
2. Schnittstellen nach aussen
3. Startseiten und Übersichten je Rolle (B-279)
4. Lebenszyklus der Konfiguration (B-280)
5. Zustandsmodell je Tabelle (B-281)
6. Querschnittsthemen mit Umbaurisiko
7. Weitere Bausteine, kleiner
8. Leitplanken bis zur Umsetzung
9. Reihenfolge und offene Fragen

## 1. Frage und Kurzfassung

SAFT XT hat zum Konfigurieren: Table-Designer mit berechneten Feldern, Sammeländerung, Auswertungen,
Dokumentvorlagen, Apps mit „App gestalten“, Regeln, Läufe und Prozesse; geplant sind Masken (MASKS.md) und Workflows
für Anwender (WORKFLOWS.md). Die Frage vom 13.12.2026: Was fehlt noch, um dem Ziel möglichst nahe zu kommen?

Kurzfassung:

- Es fehlen weniger weitere Designer als vier Dinge um sie herum: der **Weg nach aussen** (Abschnitt 2), die
  **Startseite je Rolle** (3), der **Lebenszyklus der Konfiguration** (4) und ein Ausdruck für **Zustände** (5).
- Die **Komplexität** tragen die KI-Assistenten beim Einstieg. Das Verstehen einer bestehenden Konfiguration tragen
  sie nicht; dafür braucht es die Gesamtsicht aus Abschnitt 4. Sie nützt dem Menschen und gibt „App gestalten“ den
  Kontext für sichere Änderungen.
- Ein Rest bleibt Code (Sonderalgorithmen, Schnittstellen mit Fachlogik, ungewöhnliche Oberflächen). Dafür ist die
  Plugin-API da. Der Übergang muss sauber bleiben: Was ein Plugin liefert (Befehl, Feldart, Verbindung), erscheint in
  den Designern wie Eingebautes.
- **Entscheid 13.12.2026:** Jetzt nur dieser Stand und die Leitplanken. Für die Abschnitte 3 und 4 werden zuerst
  Anforderungen, Ziele und Anwendungsfälle gesammelt, erst danach ein Lösungskonzept. Abschnitt 5 kann warten.
  Laufende Milestones werden dadurch nicht erweitert.

## 2. Schnittstellen nach aussen

Eigenes Thema mit eigenen Konzepten, weitgehend unabhängig von den übrigen Abschnitten:

- **SAFT als Client:** [REST_CONNECTIONS.md](REST_CONNECTIONS.md) (B-060, #51; erster Vorschlag vom 23.11.2026):
  Verbindungen, Abruf mit Abgleich, Senden, Webhooks, Postausgang. Das Konzept ist älter als die Prozess-Engine; vor der
  Umsetzung nachführen: Senden und Webhook sind **Befehle** des Katalogs (PROCESSES.md), ein Abruf nach Zeitplan ist
  ein **Lauf**, ein eingehender Anstoss ist ein Auslöser derselben Art wie die benannten Ereignisse (B-274,
  WORKFLOWS.md Abschnitt 7).
- **SAFT als Server:** B-023 (#26), noch ohne Konzept: API je Tabelle mit Token, denselben Rechten, Zeilenrechten und
  Prüfungen wie die Oberfläche.
- **Fehlt in beiden:** wiederkehrender Datei-Import und -Export mit gespeicherter Zuordnung als Lauf; eingehende
  E-Mail als Auslöser.
- *Stand 14.12.2026 (B-142 P4.3, ARCHITECTURE Nr. 93):* Läufe und Prozesse exportieren und importieren jetzt als
  Arbeit (`export.start`, `import.start`); die Datei liegt per Konvention in einer Tabelle der App mit Dateifeld.
  Benannte Ablageorte (Verzeichnis, SFTP, Cloud-Speicher) als Grundlage dateibasierter Schnittstellen sind B-282
  (EdElling/SAFT-XT-planung#271) und gehören mit REST in den Gesamtzusammenhang dieses Abschnitts.

Warum das Umbaurisiko klein ist: Geschrieben wird nur über den `RecordWriter`, Wirkungen nach aussen gehen über
`WriteContext::afterCommit()`, Befehle sind registriert. Eine API oder Verbindung ist ein weiterer Aufrufer derselben
Wege.

## 3. Startseiten und Übersichten je Rolle (B-279)

**Ziel:** Normale Anwender sollen nicht wissen müssen, aus welchen Werkzeugen eine App besteht. Sie sehen beim
Einstieg, was für sie ansteht und was sie tun können.

**Heute:** ein persönlich anpassbares Dashboard (Karten verschieben und ausblenden, angeheftete Auswertungen als
Karten, „Meine Aufgaben“), dazu der Menübaum je App. Die Karten sind fest programmiert oder Auswertungen; eine
Vorgabe je Rolle oder App gibt es nicht. Geplant ist die Seite „Automatisierung“ mit Kacheln (B-273, v0.19.0).

**Was fehlt (Richtung, noch keine Lösung):**

- eine Startseite, die die App-Verwaltung je App und Rolle vorgibt und die die Person danach anpassen darf
- Karten als Baustein über die Auswertung hinaus: Kennzahl, Liste (gespeicherte Ansicht), offene Aufgaben, startbare
  Läufe und Prozesse, Verknüpfung zu einer Maske oder einem Menüeintrag
- weitere Sichten auf dieselbe Tabelle: Kalender, Board nach einem Feld (ergänzt den Zeitstrahl, Nr. 72)

**Zuerst zu klären (Anforderungen):** Welche Rollen in den Demo-Apps brauchen welche Startseite? Was gehört auf die
Startseite, was ins Menü? Eine Startseite je App oder eine über alle Apps? Wer pflegt sie? Verhältnis zu Masken
(eine Startseite könnte eine Maske ohne Datensatz sein) und zum Portal.

## 4. Lebenszyklus der Konfiguration (B-280)

**Ziel:** Je mehr konfiguriert statt programmiert wird, desto mehr braucht die Konfiguration, was sonst der Code hat:
Übersicht, Wirkungsanalyse, Prüfung, kontrollierte Übertragung.

**Heute vorhanden:**

- stabile Schlüssel an allen Objekten der App-Definition (APPS.md), App-Versionen, Export und Import
- Reiter „Verwendet in“ im Table-Designer (`TableUsages`: Plugins, Auswertungen, Menüs, Verknüpfungen, Formeln,
  Rollen, Zeilenrechte, Aufgaben); Abhängigkeiten berechneter Felder; Nutzungen der Prozessversionen (mit P3.4b), die
  allgemeinen Nutzungen von Regeln, Läufen und Prozessen folgen mit P5.2
- Freigabe mit deklarierter Wirkung (Nr. 49), Prüfung der Freigabe nach Änderungen (Nr. 83), Vorschau bei Läufen

**Was fehlt (Richtung):**

- **Gesamtsicht:** eine Stelle, die für eine Tabelle, ein Feld oder eine Definition zeigt, was daran hängt, über alle
  Werkzeuge (auch Vorlagen, Sammeländerungen, Masken, Startseiten, Verbindungen), und umgekehrt eine Landkarte der App
- **Wirkungsanalyse vor der Änderung:** „Was bricht, wenn ich dieses Feld ändere oder lösche?“, auch für den
  Änderungsplan von „App gestalten“
- **Übertragung:** Entwicklung, Test und Produktion als getrennte Installationen oder Stände, Übertragen einer
  App-Version mit Vergleich „was ändert sich“
- **Prüffälle:** Beispiele für Formeln, Regeln und Prozesse, die nach einer Änderung wieder laufen

**Zuerst zu klären (Anforderungen):** Anwendungsfälle sammeln (App übernehmen, Feld umbenennen, Fehler suchen,
Version ausliefern, Änderung der KI beurteilen). Wer ist die Zielgruppe: App-Verwaltung, Entwicklung, beide? Reicht
die Übertragung über Export und Import der App-Definition? Welche Werkzeuge melden ihre Verweise heute noch nicht an
`TableUsages` (zu prüfen: Dokumentvorlagen, gespeicherte Sammeländerungen)?

## 5. Zustandsmodell je Tabelle (B-281)

**Idee:** Viele Fachanwendungen sind im Kern Zustandsautomaten: Zustände, erlaubte Übergänge, wer sie auslösen darf,
welche Felder je Zustand Pflicht oder gesperrt sind. Heute lässt sich das zusammensetzen, aber an drei Stellen:
Regeln „vorher“ (Nr. 78), Rechte, später Masken.

**Einschätzung:** additiv, kein Umbau. Ein Zustandsmodell wäre Metadaten an einer Tabelle (ein Auswahlfeld und eine
Liste von Übergängen) und würde auf Vorhandenes abgebildet: Regeln „vorher“ prüfen den Übergang, ein Recht oder eine
Gruppe erlaubt ihn, Masken regeln Pflicht und Sperre je Zustand. Anders als das App-Konzept zieht es keine
Zugehörigkeit durch alle Modelle.

**Gewinn:** ein Ort statt drei, ein Zustandsbild, Knöpfe für Übergänge am Datensatz, ein Muster, das „App gestalten“
vorschlagen kann. Berührung mit den benannten Ereignissen (B-274): Ein Übergang ist ein Ereignis.

**Beispiel** (zur Veranschaulichung, kein Entwurf): eine gedachte Tabelle „Zahlungsaufschub“ mit den Zuständen
beantragt, bewilligt, abgelehnt und erledigt; nicht der gleichnamige Beispielprozess der Musikschule.

- Die Sachbearbeitung sieht am beantragten Datensatz die Knöpfe „Bewilligen“ und „Ablehnen“, die Lehrperson sieht
  keinen.
- „Bewilligen“ verlangt das Feld „Neue Fälligkeit“; fehlt es, kommt die übliche Meldung einer Regel „vorher“.
- Nach dem Bewilligen sind Betrag und Schüler gesperrt.
- Niemand stellt von „abgelehnt“ zurück auf „beantragt“, auch nicht per Import oder Sammeländerung, weil der
  Schreibweg prüft.
- Der Übergang nach „bewilligt“ startet als Ereignis einen Prozess, der die Familie benachrichtigt.

**Abgrenzung:**

- **Gegenüber Prozessen:** Ein Prozess beschreibt einen Ablauf mit Schritten, Warten und Aufgaben
  ([PROCESSES.md](PROCESSES.md)). Das Zustandsmodell beschreibt, was an einem Datensatz jederzeit zulässig ist, egal
  wer oder was ihn ändert. Beide ergänzen sich: Ein Prozess löst Übergänge aus, ein Übergang kann einen Prozess
  starten.
- **Eigener Begriff oder Muster** (offene Frage 4 in Abschnitt 9): Als reines Muster, das der Assistent aus Regel,
  Recht und Maske anlegt, entfielen der eine Ort und das Zustandsbild weitgehend, weil die drei Teile danach wieder
  einzeln gepflegt würden.
- **Freiwillig je Tabelle:** Eine Tabelle ohne Zustandsmodell verhält sich wie heute. Es lohnt sich bei Vorgängen
  (Rechnung, Antrag, Anmeldung, Auftrag), deren Datensätze Stationen durchlaufen. Stammdaten brauchen meist keines;
  für „aktiv / inaktiv“ genügt ein Ja/Nein-Feld. Ausnahme sind Stammdaten mit Freigabe (Artikel „Entwurf →
  freigegeben → ausgelaufen“, Lieferant „in Prüfung → zugelassen → gesperrt“). Nachschlagetabellen (Tarife, Fächer)
  brauchen nie eines. Die Grenze ist fachlich: Ein Schüler „Interessent → angemeldet → ausgetreten“ ist ein Vorgang
  an Stammdaten; ob daraus ein Zustandsmodell am Schüler oder eine eigene Tabelle „Anmeldung“ wird, entscheidet das
  Datenmodell. Faustregel: Ein Modell lohnt sich erst, wenn nicht jeder Wechsel erlaubt ist, nicht jeder ihn auslösen
  darf oder Felder sich je Zustand verschieden verhalten; sonst reicht ein Auswahlfeld. In einer typischen App
  betrifft es darum eine Handvoll Tabellen, nicht alle.
- **Bis zur Umsetzung** gilt Leitplanke 6 (Abschnitt 8): Neue Funktionen setzen kein bestimmtes Statusfeld voraus.

**Stand:** interessant, Nutzen noch nicht abgeschätzt, nicht dringend. Ein Konzept erst, wenn Masken und B-274
konkreter sind.

## 6. Querschnittsthemen mit Umbaurisiko

Teuer im Nachhinein sind Themen, die wie das App-Konzept quer durch alle Modelle gehen. Für jedes ist früh zu
entscheiden, ob es je gebraucht wird; ein Nein ist auch eine nützliche Entscheidung.

- **Aussenstehende als Handelnde:** Besucher eines Portals oder eines öffentlichen Formulars sind eine zweite Art von
  Person neben dem Benutzer, mit Folgen für Rechte, Zeilenrechte, Protokoll und Aufgaben. Konzept:
  [PORTAL.md](PORTAL.md); Formulare dort über die Maskendefinition (MASKS.md Abschnitt 11).
- **Mandanten:** [MULTI_TENANCY.md](MULTI_TENANCY.md) (B-196, #137).
- **Gültigkeit in der Zeit (Historisierung):** Datensätze mit gültig von/bis, Stand zu einem Stichtag. Betrifft Lesen,
  Schreiben, Formeln, Auswertungen. Nicht dasselbe wie der Verlauf (HISTORY.md). Kein Konzept, kein Issue; offen, ob
  gebraucht.
- **Zusammengesetzte Feldarten:** Betrag mit Währung, Menge mit Einheit, Adresse, Zeitraum. Betrifft Speicher,
  Formeln, Import, Auswertungen. Kein Konzept, kein Issue; offen, ob gebraucht.

## 7. Weitere Bausteine, kleiner

- **Zusammenarbeit am Datensatz:** Kommentare, Erwähnungen, Wiedervorlagen als Standard jeder Tabelle (Wiedervorlage
  als Muster in B-272)
- **Suche über die ganze App**, mit Zeilenrechten
- **Erweiterbarkeit der Designer durch Plugins:** eigene Feldarten und Kartenarten, wie heute schon Befehle
  (`Saft::command()`)

## 8. Leitplanken bis zur Umsetzung

Gelten ab sofort für jeden Detailplan, zusätzlich zu WORKFLOWS.md Abschnitt 9, MASKS.md Abschnitt 11 und
[BUSINESS_PROCESSES.md](BUSINESS_PROCESSES.md) Abschnitt 12 (Vorgänge, B-297).

1. **Kein eigener Weg nach aussen je Feature.** Wirkungen nach aussen sind Befehle des Katalogs und laufen über
   `afterCommit` (später den Postausgang). Eingehendes schreibt über den `RecordWriter` mit den Rechten eines
   benannten Handelnden.
2. **Kacheln und Karten sind Bausteine, keine Sonderseiten.** Was B-273 für die Seite „Automatisierung“ baut (Kachel
   eines Laufs oder Prozesses, Gruppe, Sicht „Starten“), ist so geschnitten, dass eine Startseite oder das Dashboard
   dieselbe Kachel einbinden kann: eigene Komponente mit eigener Rechteprüfung, nicht Teil der Seite.
3. **Verweise werden gemeldet, nicht erraten.** Jedes neue Werkzeug, das Tabellen, Felder oder andere Definitionen
   nennt, meldet diese Verweise an die Nutzungen (`TableUsages` bzw. das Gegenstück aus P5) und wird beim Umbenennen
   nachgeführt. Kein Verweis nur in freiem Text. *Stand 15.12.2026 (P5.2, #277, ARCHITECTURE Nr. 98):* Für Regeln,
   Läufe und Prozesse melden die Prüfer an `ProcessReferences`; `ProcessUsages` liefert die Nutzungen, sperrt das
   Löschen und führt beim Umbenennen nach. Neue Blöcke und Befehle melden ihre Feldnamen dort. *Stand 15.12.2026
   (P5.3a, #279, Nr. 99):* Der Blockeditor schreibt nur das JSON; Verweise und der Geltungsbereich an jeder Stelle
   kommen vom Prüfer (`ProcessValidation::$places`), nicht aus einem zweiten Mechanismus (Leitplanke 5). *Stand
   15.12.2026 (B-265/E1, #246, Nr. 103):* Das Formular einer Ansicht nennt Felder über ihre ID; Umbenennen ändert
   nichts, ein gelöschtes Feld fällt heraus; als Nutzung steht der Menüeintrag bei der Tabelle. *Stand 16.12.2026
   (B-272/W1, #288, Nr. 104):* `options_of` eines Parameters ist ein Objekt `{table, field}`; der Prüfer meldet es an
   `ProcessReferences`, Umbenennen führt es nach. *Stand 16.12.2026 (B-262, #243, Nr. 105):* Fest gewählte
   Personen (`to.users`) sind keine Verweise auf das Datenmodell; fällt eine weg, meldet es der Prüfer als Hinweis. *Stand
   31.12.2026 (B-292, #292, Nr. 114):* Die Nutzungen einer Person zeigt der Reiter „Verwendet in“ am Benutzer; auch sie
   melden die Prüfer an `ProcessReferences` (`people()`), ein neuer Block mit Empfängern ebenso. *Stand 16.12.2026 (B-272/W2, #293,
   Nr. 106):* Eine Kopie eines Musters ist ein gewöhnlicher Prozess; ihre Verweise auf die Tabelle meldet der Prüfer
   wie bei jedem anderen, die Herkunft (`pattern`) ist kein Verweis.
4. **Stabile Schlüssel statt IDs** in allem, was zur App-Definition gehört; jedes neue konfigurierbare Objekt gehört
   ins Format `saft-app/1` mit Export, Import und Vergleich. *Stand 15.12.2026 (B-265/E1, Nr. 103):* `form` und
   `read_only` einer Ansicht reisen als Feld-Schlüssel im Ziel des Menüeintrags. *Stand 16.12.2026 (W1, Nr. 104):*
   `trigger.manual`, die Art „Person“ und die Auswahlliste stehen im Dokument der Definition und reisen mit ihr; die
   Auswahlliste nennt Tabelle und Feld beim Namen. Eine Person steht nie im Dokument (keine Vorgabe). *Stand 16.12.2026
   (B-262, #243, Nr. 105):* Ausnahme sind fest gewählte Empfänger (`to.users`, IDs). Sie gelten nur in einer
   Installation und reisen nicht in `saft-app/1`: Der Export lässt sie weg und nennt die Definitionen, das Installieren
   übernimmt keine, das Aktualisieren behält die der Installation je Block. *Stand 16.12.2026 (W2, Nr. 106):* Kopien
   reisen als Prozesse unter `automations` mit Schlüssel, ohne Herkunft; das Muster selbst hat einen stabilen
   Schlüssel und eine Fassung im Code. Muster aus Paketen sind B-296 (#297).
5. **Eine Bedingung, ein Mechanismus.** „Feld unter Bedingung gesperrt, Pflicht oder unsichtbar“ entsteht nicht
   getrennt in Regeln und Masken; Bedingungen sind Formeln derselben Sprache, durchgesetzt wird im Schreibweg.
   *Stand 15.12.2026 (B-265/E1, Nr. 103):* „Nur lesen“ einer Ansicht ist unbedingt (keine zweite
   Bedingungssprache) und wird im Schreibweg durchgesetzt (`ViewWriteGuard`).
6. **Zustände nicht fest verdrahten.** Neue Funktionen setzen kein bestimmtes Statusfeld voraus; wo ein Zustand
   gebraucht wird, ist er eine Formel oder ein gewähltes Feld (wie in WORKFLOWS.md Abschnitt 7). *Stand 16.12.2026
   (W1, Nr. 104):* Der Abschnitt „Workflows“ zeigt den Zustand der Instanz, kein Statusfeld des Datensatzes.
7. **Der Handelnde ist nicht immer ein Benutzer.** Neue Protokolle, Aufgaben und Rechteprüfungen nehmen nicht an,
   dass hinter jeder Handlung ein `User` steht (System, Zeitplan, Verbindung, später Besucher). *Stand 15.12.2026
   (B-265/E1, Nr. 103):* Die Prüfung der Ansicht hängt an den Schreiboptionen, nicht an einer Person; aufgelöst wird
   je Person nur auf der Datenseite. *Stand 16.12.2026 (W1, Nr. 104):* Die Prüfung einer Person als Parameter
   läuft als diese Person (`App\Auth\AsPerson`), unabhängig davon, wer oder was den Prozess startet. *Stand 16.12.2026
   (B-262, Nr. 105):* Ob eine fest gewählte Person bekommt, entscheidet ihr eigener Zustand (aktiv, Mitglied, Leserecht),
   nicht wer auslöst. *Stand 16.12.2026 (W2, Nr. 106):* Die Muster nennen Empfänger nur über `starter`, eine Rolle oder
   einen Parameter „Person“, nie über eine feste Person; wer handelt, bestimmt die Instanz wie bei jedem Prozess. *Stand
   31.12.2026 (B-292, Nr. 114):* Fällt eine Person weg, weist SAFT vorher darauf hin; Abläufe hängen nicht an ihrem Konto. *Stand
   31.12.2026 (B-307, Nr. 115):* Bleibt niemand, laufen Speichern und Abläufe weiter; die Verwaltung erfährt es.
   *Stand 31.12.2026 (B-308, Nr. 116):* Umgekehrt gilt: Was als Person handelt, arbeitet nie ohne sie weiter; ein
   persönlicher Lauf hält an, statt ohne Zeilenrechte zu laufen.
8. **Plugins erweitern die Designer über Verzeichnisse.** Auswahllisten für Befehle, Karten, Feldarten und
   Verbindungen kommen aus einer Registrierung, nicht aus einer festen Liste im Formular.

## 9. Reihenfolge und offene Fragen

Vorschlag zur Reihenfolge, nicht eingeplant: Lebenszyklus (4) vor dem Masken-Designer, weil jede weitere
Konfigurationsart die Gesamtsicht dringender macht; Schnittstellen (2) danach; Startseiten (3) nach B-273 und
zusammen mit den Masken; Zustände (5) zuletzt.

Offen:

1. Anforderungen an Startseiten (Abschnitt 3) und an den Lebenszyklus (Abschnitt 4) sammeln: in welcher Form, mit
   welchen Beispiel-Apps?
2. Werden Gültigkeit in der Zeit und zusammengesetzte Feldarten je gebraucht (Abschnitt 6)?
3. Übertragung zwischen Installationen: reicht die App-Definition, oder gehören Daten (Stammdaten, Nummernkreise)
   dazu?
4. Zustandsmodell: eigener Begriff oder nur ein Muster aus Regel, Recht und Maske, das der Assistent anlegt?
5. REST_CONNECTIONS.md auf die Prozess-Engine nachführen, bevor B-060 eingeplant wird.
