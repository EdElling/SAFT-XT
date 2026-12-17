# Konzept: Apps (Fachanwendungen) in SAFT XT

Stand: 18.11.2026 · 17.12.2026 Schritt 6 „Automatisierung“ vollständig (P6b.3b, Nr. 112) · Status: abgestimmt, Etappe 1a in Planung · Backlog: B-107 · 27.11.2026 ergänzt um 7.1 (Ausbau des KI-App-Designers: Fachkonzept und Schritte, Vorschlag zur Diskussion, B-178) · 04.12.2026 Einordnung von 7.1 in den Modus Gestalten (Nr. 51), Nutzenfrage 7.1.6 entschieden, Etappe P6b.1 · 05.12.2026 Rollen ohne App als Profile (B-186, Nr. 35) · 05.12.2026 Verweis auf die delegierte Verwaltung je App ([APP_ADMIN.md](APP_ADMIN.md), B-187) · 07.12.2026 Gleichnamiges beim Aktualisieren übernehmen (B-217, Abschnitt 6) · 10.12.2026 Schritt Datenmodell mit Fachkonzept umgesetzt, Seite „App gestalten“ ersetzt „Mit KI entwerfen“ (B-051 P6b.1a, ARCHITECTURE Nr. 70; 7.1 und Abschnitt 10) · 10.12.2026 Schritte Auswertungen, Menüs, Rollen und Dokumentvorlagen umgesetzt, 7c abgelöst (B-051 P6b.1b, ARCHITECTURE Nr. 71; 7, 7.1, 7.1.3, 7.1.5) · 11.12.2026 Schritt Testdaten umgesetzt (B-241, ARCHITECTURE Nr. 75; 7.1, 7.1.3) · 11.12.2026 Inhalt der Dokumentvorlagen vom Vorlagen-Assistenten (B-245, ARCHITECTURE Nr. 76; 7.1.3) · 15.12.2026 Regeln, Läufe und Prozesse im Paket (B-142 P5.1, ARCHITECTURE Nr. 97; Abschnitt 6) · 17.12.2026 Schritt „Automatisierung“ mit Mustern und Gruppen umgesetzt (B-051 P6b.3a, ARCHITECTURE Nr. 111; 7.1, 7.1.3)

## 1. Ziel

Auf derselben SAFT-Installation laufen mehrere **Fachanwendungen (Apps)** einer Organisation nebeneinander, z. B.
Lager, Forschung, Personaladministration. Eine App fasst zusammen, was fachlich zusammengehört, damit man es
gemeinsam sieht, freigibt, ausschaltet, überträgt, aktualisiert und entfernt. Personen mit Rollen in mehreren Apps
schalten in der Titelzeile zwischen ihnen um.

Ausdrücklich **kein** Ziel: Mandantenfähigkeit (getrennte Organisationen, getrennte Benutzer oder Datenbanken).

## 2. Entscheidungen

| Frage | Entscheidung |
|---|---|
| Art der Trennung | Fachliche Klammer: Jedes Objekt gehört zu genau einer App; die App bestimmt Sichtbarkeit (Navigation, Dashboard, Listen, KI-Kontext). Den Zugriff regeln weiterhin die Rechte. |
| Gemeinsam für alle Apps | Nur das System: Benutzer, Anmeldung und SSO, Globale Einstellungen, KI-Anbindung, Datenbankverbindungen, Systemtabellen, System-Aufgaben, Administration. |
| Tabellen | Jede Tabelle des Table-Designers (auch angebundene) gehört zu genau einer App. Keine gemeinsamen Stammdaten-Tabellen: Braucht eine App die Stammdaten einer anderen, wird besser die erste App erweitert. |
| Verweise zwischen Apps | Erlaubt, aber nur über eine **ausdrücklich freigegebene Schnittstelle** der anbietenden App (Abschnitt 5), nur lesend und robust gegen Änderungen. |
| Rollen | Je App, nicht gemischt. Ausnahmen: Profile, Rollen ohne App wie *super-admin* und *benutzer* (B-186, Nr. 35). Ein Profil gilt in allen Apps und enthält nur app-übergreifende Rechte (Dashboard, KI-Hilfe, Dokumentation …), keine Datenrechte; geschützt sind nur *super-admin* und die eingestellte Standardrolle. Rollen lassen sich einer App zuordnen und als Vorlage für eine neue Rolle **kopieren**. |
| Zugang zu einer App | Ergibt sich aus den Rollen: Wer eine Rolle einer App hat, sieht die App. Kein zusätzliches Recht. |
| Umschalten | Ein Filament-Panel; aktuelle App in der Sitzung, Umschalter in der Titelzeile (nur bei mehr als einer App). Adressen bleiben gleich, die App ergibt sich aus der Tabelle bzw. dem Objekt. |
| Verwaltung | Neue Administrationsseite **Apps** für den Super-Admin: anlegen, bearbeiten, aktivieren, deaktivieren, installieren (aus Paket), exportieren, aktualisieren, entfernen. Sie ersetzt „Konfiguration übertragen“. Verwaltung je App durch App-Administratoren (Rechte enden an der App, Systemrechte nur im Profil): [APP_ADMIN.md](APP_ADMIN.md) (B-187, abgestimmt 05.12.2026, Umsetzung ab v0.15.0). |
| Umstellung bestehender Installationen | Minimal: Die Migration legt bei vorhandenen Objekten **eine** App „Bestehende Daten“ an und ordnet ihr alles zu (Tabellen, Menüs, Auswertungen, Rollen, Aufgaben) – ohne automatisches Aufteilen. Aufgeteilt wird danach von Hand mit „In andere App verschieben“ (z. B. die Lager-Demo in eine eigene App). Neue Installationen haben keine solche App; die Demo-Seeder legen ihre eigenen Apps an. |
| Verschieben | Tabellen lassen sich samt Zugehörigem **in eine andere App verschieben** (Abschnitt 5a), z. B. um „Bestehende Daten“ aufzuteilen. |
| Alte Pakete | Konfigurationspakete `saft-config/1` bleiben einspielbar; der Import fragt nach der Ziel-App (bestehende oder neue). |
| Tabellennamen | Bleiben global eindeutig (ein Namensraum `app_data`). Der Table-Designer schlägt das Präfix der App vor (`lager_…`). |

## 3. Was je App getrennt ist

| Objekt | Zuordnung |
|---|---|
| Tabellen, Felder, Tabellenregeln, Detailtabellen | `app_id` an der Tabelle |
| Menüs | Eine App hat beliebig viele Gruppen und Untermenüs; die Navigation zeigt nur die aktuelle App (plus System). |
| Auswertungen, Tabellenverknüpfungen für Auswertungen | `app_id` |
| Dashboard | je Person **und** App (Kacheln, Auswertungen) |
| Rollen | `app_id`; beim Erstellen und Bearbeiten richtet sich alles nach der gewählten App: Datenrechte-Matrix und Daten-Menü nur mit Tabellen dieser App (ohne gewählte App keine Tabellen, sondern ein Hinweis), Rechte von Plugins nur für Plugins dieser App; allgemeine Rechte von SAFT bleiben sichtbar. Nicht angezeigte Rechte bleiben beim Speichern unverändert |
| Table-Connector | angebundene Tabellen gehören wie Designer-Tabellen zu einer App; die Übersicht zeigt die App als Spalte mit Filter |
| Lebenszyklus | aktiv/inaktiv (inaktiv: nur der Super-Admin sieht und nutzt sie, Aufgaben ruhen); Entfernen samt Inhalt nur durch den Super-Admin (kein zuteilbares Recht), nur deaktiviert, zweifach bestätigt, frühestens 10 Minuten nach dem Vormerken (bis dahin abbrechbar), vorher Sicherung von Datenbank und Dateien |
| Geplante Aufgaben (nicht System) | `app_id` |
| Plugins | einer App zugeordnet, je App aktiv/inaktiv; Code bleibt plattformweit (keine echte Abschottung möglich) |
| KI-Kontext | Tabellen-, Auswertungs- und Hilfe-Assistent sehen nur die aktuelle App (Tabellen, Menüs, Rollen, Handbücher ihrer Plugins) |
| Handbücher | System-Handbücher überall; Handbuch der App (Markdown je Sprache, Seite „Apps“) und Handbücher ihrer Plugins nur in dieser App – in „Dokumentation“ und im Hilfe-Assistenten. Teil der App-Definition (Etappe 4); ein KI-App-Designer kann es erzeugen |
| Protokolle, Datenstände | global, mit Filter nach App |

## 4. Die App-Definition als gemeinsame Grundlage

Drei Vorhaben brauchen dasselbe: **Pakete** (Export/Import), **Aktualisieren** bestehender Apps und der spätere
**KI-App-Designer**. Gemeinsame Grundlage wird eine deklarative **App-Definition** (JSON, Format `saft-app/1`), die
eine App vollständig beschreibt: Tabellen mit Feldern, Regeln und Verknüpfungen, Schnittstellen, Auswertungen,
Tabellenverknüpfungen, Rollen mit Rechten, Menüs, Dashboard-Vorgaben, Aufgaben, benötigte Plugins, optional
Beispieldaten. Sie entwickelt das heutige `saft-config/1` weiter.

**Massgeblich ist die Datenbank, nicht das JSON.** Die Definition einer App wird bei Bedarf aus dem aktuellen Stand
erzeugt (Export, KI-Kontext, Diagramm) – sie ist damit immer aktuell, auch nach Änderungen von Hand im Table-Designer.
Gespeichert wird je App nur der **Ausgangsstand**: die Definition, wie sie zuletzt installiert oder angewendet wurde,
mit Version, Zeitpunkt und Person. Er dient dem Erkennen lokaler Änderungen beim Aktualisieren (Abschnitt 6) und
ergibt nebenbei den Verlauf der App-Konfiguration. Ein gespeichertes JSON als zweite Wahrheit, das bei jeder Änderung
von Hand nachgeführt werden müsste, gibt es bewusst nicht.

**Stabile Schlüssel:** Jedes Objekt der Definition bekommt einen dauerhaften Schlüssel (`key`, UUID), der in der
Datenbank mitgespeichert wird und sich beim Umbenennen nicht ändert. Nur so lässt sich später unterscheiden, ob ein
Feld umbenannt oder gelöscht und neu angelegt wurde. **Die Schlüssel werden in Etappe 1 eingeführt**, auch wenn
Aktualisieren erst später kommt, damit vorhandene Installationen von Anfang an vergleichbar sind.

Wer was mit der Definition macht:

```
Fachkonzept (Text) ──KI-App-Designer──▶ App-Definition (JSON) ──▶ Diagramm (Mermaid, wie Datenmodell)
                                              │
 installierte App ──Export──▶ App-Definition   ▼
                                       Änderungsplan (Abschnitt 6) ──Bestätigen──▶ installierte App
```

## 5. Schnittstellen zwischen Apps

Damit Verweise zwischen Apps robust sind (und dieselbe Logik später der REST-API B-023 dient):

- Eine App **gibt** einzelne Tabellen als Schnittstelle **frei**, mit ausgewählten Feldern (z. B. *Lager: Artikel* mit
  Artikelnummer und Bezeichnung). Nur freigegebene Tabellen und Felder sind für andere Apps sichtbar.
- Andere Apps können darauf **verweisen** (Verknüpfung, Anzeige, Auswertung), nur **lesend**: kein Anlegen, Ändern,
  Löschen, kein „Übernehmen aus“ in die fremde Tabelle, keine Formeln über fremde Kind-Tabellen.
- Freigegebene Felder sind **Vertrag**: Solange eine andere App sie nutzt, lassen sie sich nicht löschen, umbenennen
  (technischer Name) oder in einen unverträglichen Typ ändern – wie heute bei Verknüpfungen und Regeln, nur über App-
  Grenzen. Die Seite „Verwendet in“ zeigt die Nutzer.
- Eine App mit genutzter Schnittstelle lässt sich nicht entfernen; Deaktivieren zeigt einen Hinweis (verweisende Felder
  zeigen dann „nicht verfügbar“ statt Fehler).
- Rechte (entschieden 20.11.2026): Die **freigegebenen Felder** sind in Verknüpfungen und Auswertungen ohne eigenes Recht
  sichtbar (z. B. der Name des verknüpften Kunden). Die fremde Tabelle selbst öffnen (Liste, Vorschau) geht nur mit
  ihrem Leserecht; dafür hat die Rechtematrix einer Rolle den Abschnitt „Freigegebene Tabellen anderer Apps“ (nur
  *Anzeigen*). Sonst bleiben Rollen je App getrennt.
- Freigabe gilt für **alle Apps** (gezielte Freigabe für einzelne Apps später möglich).
- Ist die freigebende App deaktiviert, zeigen verweisende Felder **„nicht verfügbar“**.
- Umsetzung in zwei Teilen: **5a** Freigeben, Verknüpfen, Schutz, Rechte, Lebenszyklus; **5b** Auswertungen und
  Tabellenverknüpfungen über Schnittstellen, App-Definition (`requires`), Version, KI-Tabellenassistent.
- Entschieden 5b (20.11.2026): In Auswertungen führt ein Pfad nur **in** die freigegebene Tabelle (freigegebene Felder,
  ohne eigenes Leserecht), nicht weiter in die andere App; sie ist keine Grundtabelle. Tabellenverknüpfungen dürfen auf
  freigegebene Tabellen zeigen (Zielfeld freigegeben). Auswertungen und Tabellenverknüpfungen anderer Apps zählen als
  Nutzung (Vertrag). Die App-Definition trägt Freigaben und `interface_version`; `requires` nennt je App die genutzten
  Tabellen und Felder. Fehlt beim Installieren eine benötigte Schnittstelle, ist das ein **Hinderungsgrund** (nicht:
  Felder inaktiv anlegen); andere Version oder deaktivierte App nur Hinweis. Der Bruch beim Aktualisieren kommt mit
  Etappe 6.
- Später (B-109, eigene Datenbank je App): Verknüpfungen über App-Grenzen sind heute Fremdschlüssel in derselben
  Datenbank; mit getrennten Datenbanken müssten sie ohne Fremdschlüssel auskommen.
- Die Schnittstelle ist Teil der App-Definition und hat eine **Version**; inkompatible Änderungen erhöhen sie und
  werden beim Aktualisieren als Bruch gemeldet.

## 5a. In andere App verschieben

Verschoben wird eine **Auswahl von Tabellen in einem Schritt** (Mehrfachauswahl im Table-Designer oder eine ganze
Menügruppe), jeweils mit allem, was nur an ihnen hängt. Alle Prüfungen beziehen sich auf den **Endzustand nach dem
Verschieben**, nicht auf Zwischenschritte: Ein Verweis zwischen zwei Tabellen, die beide verschoben werden, ist danach
ein Verweis innerhalb der neuen App und braucht keine Schnittstelle. Der Dialog zeigt vorher, was mitgeht und was zu
klären ist:

- **Mit:** Menüeinträge, die nur diese Tabelle öffnen (Ziel: eine Gruppe der neuen App, wählbar), Auswertungen mit
  dieser Tabelle als Grundtabelle, Tabellenverknüpfungen für Auswertungen von ihr aus, geplante Aufgaben zu ihr,
  Datenstände, Dateien (bleiben einfach liegen, sie hängen an der Tabelle).
- **Verknüpfte Tabellen:** Verweist eine gewählte Tabelle auf Tabellen, die in der alten App bleiben würden (oder
  umgekehrt), bietet der Dialog an, sie mit einem Klick **zur Auswahl hinzuzufügen** – bis zur ganzen zusammenhängenden
  Gruppe (z. B. Bestellungen mit Positionen und Kunden). Nur Verweise, die nach dem Verschieben tatsächlich über die
  App-Grenze gehen, werden zu Verweisen über eine Schnittstelle (Abschnitt 5): Die Zieltabelle wird freigegeben, der
  Dialog nennt das ausdrücklich. Vor Etappe 5 verhindern solche verbleibenden Verweise das Verschieben.
- **Auswertungen über mehrere Apps:** Nutzt eine Auswertung der alten App die verschobene Tabelle, braucht sie die
  Schnittstelle (wie oben) – sonst wird sie mitverschoben, wenn sie nur diese Tabelle und mitverschobene nutzt.
- **Rollen:** Datenrechte auf die Tabelle gehören zu Rollen der alten App und werden dort entfernt. Der Dialog bietet
  an, sie einer Rolle der neuen App zu übertragen (bestehende wählen oder neue anlegen). Wer dadurch die Tabelle nicht
  mehr sieht, nennt der Dialog vorher (Anzahl Personen je Rolle).
- **Daten** bleiben unverändert; der technische Tabellenname auch (kein Umbenennen auf das neue Präfix, das wäre ein
  eigener Schritt).
- Alles in einem Schritt, im Änderungsprotokoll festgehalten; die Ausgangsstände beider Apps werden als „lokal
  geändert“ markiert (für spätere Paket-Updates).

## 6. Aktualisieren: Änderungsplan statt Überschreiben

Grundlage für das Einspielen neuer Versionen einer App, für B-001 und für Änderungen durch den KI-App-Designer:

1. **Vergleich** von gewünschter Definition (Paket oder KI-Vorschlag) und installiertem Stand über die stabilen
   Schlüssel.
2. **Änderungsplan** je Objekt: neu, geändert (feldgenau), entfernt, unverändert. Jede Änderung wird eingestuft:
   - *sicher* (neue Tabelle, neues Feld, Bezeichnung, neue Auswertung),
   - *heikel* (Typänderung mit Umwandlung, Pflichtfeld bei vorhandenen Daten, Regel, die Bestand verletzt),
   - *zerstörend* (Feld oder Tabelle mit Daten entfernen).
3. **Lokale Änderungen erkennen (Paket-Updates):** Verglichen werden drei Stände – Ausgangsstand (zuletzt
   installiert), aktueller Stand (aus der Datenbank erzeugt) und neue Paketversion. Was nur das Paket ändert, wird
   übernommen; was jemand seither in SAFT geändert hat und das Paket ebenfalls ändert, ist ein **Konflikt**; je
   Konflikt wählt man „behalten“ oder „übernehmen“. Für Änderungen durch den KI-Assistenten genügen zwei Stände
   (aktuell und Vorschlag), denn der Vorschlag entsteht aus dem aktuellen Stand.
4. **Vorschau** in Worten (wie beim Tabellen-Assistenten), Auswahl was übernommen wird; zerstörende Schritte nur mit
   ausdrücklicher Bestätigung.
5. **Ausführen** mit Sicherung vorher, über die bestehenden Schutzregeln des Table-Designers
   (`DynamicSchemaService`), protokolliert; scheitert ein Schritt, bleibt der Plan teilweise angewendet und meldet das
   – Schemaänderungen lassen sich nicht in jeder Datenbank zurückrollen.

Die Schritte des Plans sind die Operationen, die es heute schon von Hand gibt (Tabelle bzw. Feld anlegen, ändern,
deaktivieren, löschen; Auswertung, Rolle, Menü anlegen oder ändern) – mit denselben Schutzregeln. Neu sind Vergleich,
Einstufung, Vorschau und Konflikterkennung. Nach dem Ausführen wird der neue Stand als Ausgangsstand gespeichert.

Der Plan ist ein eigenständiger Baustein (Eingabe: zwei Definitionen; Ausgabe: Schritte), damit Pakete, KI-Designer
und später die REST-API dieselbe Logik nutzen.

Entschieden für Etappe 6 (20.11.2026): Entfernt das Paket ein Feld oder eine Tabelle mit Daten, wird standardmässig nur
deaktiviert; Löschen ist ein eigener, nicht vorgewählter Schritt mit Bestätigung. Apps ohne Ausgangsstand lassen sich
aktualisieren (passender App-Schlüssel), jede Abweichung ist dann ein Konflikt. Konflikte: Vorauswahl „behalten“.
Ältere oder gleiche Version nur Hinweis. Seit dem Ausgangsstand in SAFT angelegte Objekte bleiben („Nur in SAFT“).
Nach dem Ausführen ist das Paket der neue Ausgangsstand, auch wenn Konflikte „behalten“ wurden. Aufteilung: **6a**
Plan für alle Teile, Ausführen für App, Tabellen, Felder; **6b** Ausführen für Tabellenverknüpfungen, Auswertungen,
Menüs, Rollen, Aufgaben, Handbuch, angebundene Tabellen. Aktualisieren geht nur aus derselben Quelle (App-Schlüssel);
eine Kopie ist eigenständig – Übernahme aus einer Kopie über Namen: B-111.

Entschieden 07.12.2026 (B-217, #167): Gleichnamiges in SAFT ohne Schlüssel des Pakets (von Hand angelegt) wird im Plan
übernommen statt neu angelegt – Tabelle und Feld über den technischen Namen, Rolle der App über den Namen, Menü über den
Pfad; Abweichungen sind Konflikte (Vorauswahl „behalten“). Anderer Typ, andere Zieltabelle einer Verknüpfung oder
Optionen, die die Daten nicht vertragen, sowie Tabellennamen einer anderen App sperren das Aktualisieren vor dem Start
(nichts ausgeführt, keine Sicherung). Rollennamen ausserhalb der App: Präfix wie beim Installieren. Installieren bleibt
unverändert (Tabellennamen sperren dort schon).

Entschieden für Etappe 6b (20.11.2026): Rolle mit Mitgliedern entfernen ist zerstörend (nicht vorgewählt, Bestätigung),
ohne Mitglieder heikel. Neue Auswertungen gehören der aktualisierenden Person, persönliche Auswertungen anderer bleiben
unberührt. Angebundene Tabellen: nur die Seite von SAFT (Bezeichnungen, Spaltenmerkmale, Schreibrechte, Export) – Quelle,
Verbindung und Schlüssel nicht; fehlt eine im Paket, wird sie nur deaktiviert. Rollenrechte als Differenz (Rechte
ausserhalb der App bleiben); Menügruppen über ihren Schlüssel (Umbenennen verschiebt nicht). Ohne Arbeit nur
„Schliessen“, ohne gewählte Schritte keine Sicherung.

Entschieden 15.12.2026 (B-142 P5.1, #276, Nr. 97): Teil `automations` mit Regeln, Läufen und Prozessen der App, nur die
freigegebene Version; Definitionen ohne Freigabe nennt der Exportdialog. Installieren legt sie inaktiv ohne Freigabe an,
ein Geschäftsschlüssel einer anderen App sperrt. Aktualisieren macht aus einer Änderung eine neue Entwurfsversion (die
freigegebene läuft weiter); fehlt eine Definition im Paket, wird sie deaktiviert (heikel), Löschen ist zerstörend und
gesperrt, solange Instanzen offen sind.

## 7. KI-App-Designer

Aus einem Fachkonzept (Text) entwirft der Assistent eine App-Definition, zuerst nur das Datenmodell. SAFT zeigt sie als
Diagramm (Renderer des Datenmodells, ohne dass etwas angelegt ist). Assistent und Person klären Details im Dialog; die
Definition wird schrittweise ergänzt (Auswertungen, Rollen, Menüs). „Anlegen“ erzeugt daraus eine neue App über den
Änderungsplan – derselbe Weg wie beim Installieren eines Pakets.

**Änderungen an bestehenden Apps:** Der Assistent erhält die aus der Datenbank erzeugte aktuelle Definition (inkl.
Änderungen von Hand), schlägt eine geänderte Definition vor („füge Lieferanten hinzu“, „Bestellung braucht ein
Lieferdatum“), SAFT zeigt Diagramm und Änderungsplan, nach Bestätigung wird er ausgeführt. Der heutige
Tabellen-Assistent („Mit KI anpassen“) ist eine Vorstufe davon für eine einzelne Tabelle.

Voraussetzungen aus den Etappen davor: App-Definition mit Schema für strukturierte KI-Antworten (wie heute beim
Tabellen-Assistenten), Diagramm aus einer Definition, Änderungsplan.

**Umgesetzt in 7a (neue App):** Seite *Apps › Mit KI entwerfen* (Recht *Apps: mit KI entwerfen*), Entwürfe je Person
(Tabelle `app_drafts`: Gespräch, letzter geprüfter Vorschlag, Definition). Die KI antwortet in einem knappen Format
(App, Tabellen mit Feldern wie beim Tabellen-Assistenten, Tabellenregeln, Menügruppen; `DesignerSchema`), das
`DraftCompiler` vollständig prüft und in eine Definition `saft-app/1` übersetzt: Präfix, Namen, Felder,
Verknüpfungen (im Entwurf oder auf Schnittstellen anderer Apps), Formeln samt Summen über Kind-Tabellen des Entwurfs
(`FormulaAnalyzer::withChildren`), Regeln, Menüs, zuletzt die Installationsanalyse; ergänzt Detailtabellen, Menü mit
Datenmodell und eine Fachrolle. Fehler gehen als Korrektur an die KI. Erzeugt wird über den `AppInstaller` (bei
anderem Präfix als Kopie), die App ist danach aktiv. Das Antwortformat ist dem Anbieter als Grammatik zu gross („grammar
too large“): Es geht nur als Vorgabe im Auftrag mit (`strict: false`), geprüft wird ohnehin alles.

**Umgesetzt in 7c (Auswertungen):** Die KI schlägt im Entwurf 2–6 Auswertungswünsche vor (Titel und Beschreibung); im
Entwurf gibt es noch keine IDs, deshalb legt sie erst nach dem Erzeugen der bewährte Auswertungs-Assistent gegen die
echten Tabellen an (`DraftReports`, je Aufruf eine, Status je Wunsch in `app_drafts.reports`, Schleife im Browser statt
langer Anfrage oder Warteschlange). Geteilt, im Untermenü „Auswertungen“ der App; Rückfragen oder Fehler als „nicht
möglich“ mit Grund und erneutem Versuch.

*Abgelöst 10.12.2026 (P6b.1b, ARCHITECTURE Nr. 71):* Auswertungen entstehen im Schritt *Auswertungen* der Seite „App
gestalten“ (7.1.3); `DraftReports`, `AppDesignerReportsWork` und `app_drafts` sind entfernt (Migration 141).

Vor dem Erzeugen lassen sich die vorgeschlagenen Auswertungen einzeln abwählen.

**Sprachen:** Im Gespräch entstehen alle Bezeichnungen nur in der Sprache der Person (etwa 40 % kürzere Antworten);
beim Erzeugen übersetzt `DraftTranslator` den fertigen Stand einmal in die übrigen Sprachen – als Liste der Texte in
Teilen, nicht als zweiter Entwurf. Scheitert es, entsteht die App unübersetzt mit Hinweis.

**Zurückgestellt (Entscheid 2026-11-21):** 7b Editor für den Entwurf. Eine frisch erzeugte App hat keine Daten und lässt
sich im Table-Designer frei ändern (auch mit „Mit KI anpassen“); ein eigener Entwurfs-Editor müsste dessen Formulare
für nicht gespeicherte Tabellen nachbauen und dauerhaft mitpflegen. Grobe Umbauten gehen im Gespräch einfacher.

**Offen:** Änderungen an bestehenden Apps über den Änderungsplan (Etappe 6).

### 7.1 Ausbau: Fachkonzept und Schritte (Vorschlag, 27.11.2026)

Stand: **Richtung entschieden 04.12.2026, Umsetzung als Etappe P6b.1** nach P6a.1 (PROCESSES.md §15; B-178). Die
Nutzenfrage (7.1.6) ist entschieden: Administratoren ohne Entwickler sind Zielgruppe. Die Fragen in Abschnitt 10
bleiben offen und werden in der Sitzung der Etappe entschieden.

**Perspektive Masken (11.12.2026):** Ein späterer Schritt „Masken“ ist in [MASKS.md](MASKS.md) beschrieben (B-248,
zurückgestellt). Neue Schritte folgen deshalb weiter einem Muster (`DesignStep`), siehe dort Abschnitt 11.

**Umgesetzt 10.12.2026 (P6b.1a, EdElling/SAFT-XT-planung#208, ARCHITECTURE Nr. 70):** Schritt 1 „Datenmodell“ mit
Fachkonzept auf der neuen Seite **App gestalten** (`app-design`), für eine neue App (Knopf „Neue App gestalten“, Recht
`apps.design`) und je bestehende App (Zeilenaktion „Gestalten“, App-Recht `assistant.design`). Sie ersetzt „Mit KI
entwerfen“ (7a); Migration 140 macht offene Entwürfe zu Sitzungen. Das Modell baut den Entwurf mit den Werkzeugen
`model_app`, `model_table`, `model_field`, `model_check` und `propose_model` Tabelle für Tabelle (Datenstufe 0) statt in
einer Antwort; der Vorschlag ist eingefroren, angewendet wird er als Arbeit (übersetzen, dann erzeugen bzw. ergänzen).
Schritt 1 enthält keine Auswertungswünsche mehr (7c ruht bis P6b.1b); neue Tabellen kommen in die Menügruppe der App.
Beim Ergänzen nur Hinzufügen (7.1.4), als lokale Anpassung ohne neuen Ausgangsstand. Die Schritte 2 bis 5 folgen mit
P6b.1b; die Schrittübersicht zeigt sie als „folgt“. Entschieden sind die Fragen 2 bis 5 und 7 in Abschnitt 10.

**Umgesetzt 10.12.2026 (P6b.1b, EdElling/SAFT-XT-planung#209, ARCHITECTURE Nr. 71):** Die Schritte 2 bis 5
(Auswertungen, Menüs, Rollen, Dokumentvorlagen) auf derselben Seite, für jede bestehende App; Einzelheiten und
Abweichungen vom Vorschlag in 7.1.3. Offen ist nur noch Schritt 6 „Aktionen“ (P6b.3, v0.19.0; Entscheid 13.12.2026: aus P6b.2 herausgelöst, damit er
Muster und Gruppen aus [WORKFLOWS.md](WORKFLOWS.md) vorschlagen kann).

**Umgesetzt 11.12.2026 (B-241, EdElling/SAFT-XT-planung#215, ARCHITECTURE Nr. 75):** Schritt **Testdaten** nach
den Dokumentvorlagen; Einzelheiten in 7.1.3.

**Umgesetzt 17.12.2026 (P6b.3a, EdElling/SAFT-XT-planung#305, ARCHITECTURE Nr. 111):** Schritt 6 heisst
**Automatisierung** und steht nach den Rollen: Kopien der Muster je Tabelle und Gruppen der Läufe und Prozesse, inaktiv
und ohne Freigabe. Regeln, Läufe und Prozesse aus Worten und Startrechte je Rolle folgen mit P6b.3b (#306).

**Umgesetzt 17.12.2026 (P6b.3b, EdElling/SAFT-XT-planung#306, ARCHITECTURE Nr. 112):** Im selben Schritt Regeln, Läufe
und Prozesse aus Worten (eines nach dem anderen, mit den Werkzeugen und Prüfern der Formular-Assistenten) und
Startrechte je Rolle (nur hinzufügen, nur mit *Rollen: bearbeiten*). Schritt 6 ist damit vollständig.

**Nachgeführt 04.12.2026 (ARCHITECTURE Nr. 51):** Der Assistent hat zwei Modi, Daten und Gestalten (AI_AGENTS.md
§13). Der App-Designer in Schritten ist die **oberste Ebene des Modus Gestalten**: Er bearbeitet die Bereiche einer
App nacheinander, zuerst das Datenmodell, und ruft je Schritt den passenden Assistenten als Werkzeug auf
(PROCESSES.md P6b.1 für die Schritte 1 bis 5, P6b.3 für Schritt 6 „Aktionen“). Der Rahmen aus 7.1.5 (Sitzung je
Schritt, Vertrag je Schritt, Entwurf) ist die Laufzeit des Assistenten aus A1, kein eigener Bau; die Anforderungen
dazu stehen in AI_AGENTS.md §13.8. Die Formulare der einzelnen Assistenten bleiben daneben bestehen. Modell und Anbieter werden je
Werkzeug gewählt; für die einzelnen Assistenten hat sich ein schlankes Modell bewährt, für den Entwurf einer ganzen App
in einer Antwort nicht.

#### 7.1.1 Anlass

Heute schlägt der Designer Tabellen, Menüs und Auswertungswünsche in **einer** Antwort vor und schreibt bei jeder
Runde die ganze App neu (bis 32'000 Tokens, oft 2–3 Minuten). Das Antwortschema ist dem Anbieter als Grammatik zu
gross (`strict: false`, siehe B-161). Der Gesprächskontext wächst dagegen kaum: Jede Runde bekommt den aktuellen
Entwurf und höchstens vier frühere Runden in Kurzfassung. Der Engpass ist die Antwort, nicht das Kontextfenster.

Zwei Änderungen:

1. Ausgangspunkt ist ein gespeichertes **Fachkonzept**, das die ganze Lösung beschreibt und allen Schritten vorliegt.
2. Der Entwurf läuft in **Schritten**, die einzeln aufrufbar sind und je eine eigene Sitzung haben.

#### 7.1.2 Das Fachkonzept

*Umgesetzt 10.12.2026:* Markdown, Text und Word, höchstens 60 000 Zeichen, Fassungen in `app_concepts`, Originaldatei
unter `documents/concepts` (Teil der Sicherung); gecachter Block in jedem Schritt des Modus Gestalten und im Assistenten
der Auswertungen (nur mit `assistant.design`). PDF und `saft-app/1` später (Abschnitt 10, Fragen 3 und 4).

- **Eingabe:** Text eingeben oder einfügen, oder eine Datei hochladen (Markdown, Text, Word, PDF).
- **Gespeichert wird Markdown.** SAFT wandelt die Datei einmal um, zeigt das Ergebnis zum Prüfen und Bearbeiten und
  speichert den Text; die Originaldatei bleibt als Anhang. An die KI geht nur der Text. Markdown und Text direkt, Word
  über PhpWord (vorhanden, heute nur zum Erzeugen von Dokumenten genutzt). Für PDF gibt es keine Textextraktion in
  SAFT: neue Abhängigkeit oder einmaliges Lesen durch das Modell als Dokumentblock (Frage 3).
- **Ort:** zuerst am Entwurf (`app_drafts`), mit dem Erzeugen an der App, wie das Handbuch der App. Je App ein
  Fachkonzept; ersetzen legt eine neue Fassung an, die vorherige bleibt lesbar.
- **An die KI** als eigener, gecachter Block der Anfrage (wie heute der Kontext mit Präfixen, Schnittstellen und
  Symbolen). Innerhalb eines Schritts ist er je Runde gleich, das Prompt-Caching wirkt voll.
- **Grösse:** Obergrenze in Zeichen (Vorschlag in der Grössenordnung von 20 Seiten); darüber Ablehnung mit Hinweis
  statt stillem Kürzen.
- **Datenschutz:** Das Fachkonzept geht an den KI-Anbieter. Hinweis beim Hochladen, dass es keine Personendaten oder
  Datensätze enthalten soll; SAFT kann das nicht prüfen.
- **Absicht und Stand:** Das Fachkonzept beschreibt die Absicht, die Datenbank den Stand. Nach Änderungen von Hand
  weichen beide ab; jeder Schritt bekommt beides, und der Stand gilt. Das Fachkonzept nachführen (von Hand, später
  auf Vorschlag der KI) ist freiwillig.

#### 7.1.3 Schritte

Schritt 1 arbeitet am Entwurf und endet mit „App erzeugen“. **Alle weiteren Schritte arbeiten gegen die erzeugte
App**, nicht gegen den Entwurf: Auswertungen und Dokumentvorlagen brauchen echte Tabellen und IDs (so schon in 7c),
und der Kontext eines Schritts entsteht frisch aus der Datenbank statt aus einem Gesprächsverlauf. Damit sind
getrennte Sitzungen die natürliche Form, und die Schritte gehen auch für installierte oder von Hand gebaute Apps.

| Schritt | Inhalt | Vorhanden | Fehlt |
|---|---|---|---|
| 1 Datenmodell | Tabellen, Felder, Verknüpfungen, berechnete Felder, Tabellenregeln; im Dialog verfeinern; erzeugen | `AppDesigner`, `DraftCompiler`, Vorschau, `AppInstaller` | Fachkonzept als Eingabe; Auswertungen und Menüs aus dem Schema nehmen |
| 2 Auswertungen | Wunschliste vorschlagen, im Dialog ändern, einzeln anlegen | `ReportAssistant`, `DraftReports` (anlegen als Arbeit) | Dialog über die Wunschliste; Verfeinern einer angelegten Auswertung im Auswertungs-Designer wie heute |
| 3 Rollen | Rollen mit Rechten je Tabelle und ausgeblendeten Menüs | eine Fachrolle mit allen Rechten, automatisch | Rollen-Assistent: Schema, Prüfung, Vorschau als Differenz; weist nie Mitglieder zu. Nach B-020 (Zeilenrechte erweitern die Rolle) |
| 4 Menüs | Gruppen und Reihenfolge, auch der Auswertungen | Menügruppen im Entwurf, Untermenü „Auswertungen“ | Assistent auf den bestehenden Menüs der App |
| 5 Dokumentvorlagen | Vorlagen vorschlagen, erzeugen, Grundtabelle und Ablagefeld zuordnen | `TemplateAssistant` (B-124 D2a) | Vorschlagsliste und Zuordnung (B-139 geht hier auf) |
| 6 Automatisierung (bis 17.12.2026 „Aktionen“) | Muster je Tabelle, Gruppen; später Regeln, Läufe, Prozesse und Startrechte | umgesetzt 17.12.2026 mit P6b.3a (Nr. 111): Kopien der Muster und Gruppen, inaktiv und ohne Freigabe; mit P6b.3b (Nr. 112): Regeln, Läufe und Prozesse aus Worten, Startrechte je Rolle | erledigt; ursprünglich: nach B-142; dasselbe wie `propose_process` im Modus Gestalten (AI_AGENTS.md V2 und §13, PROCESSES.md P6b.3, v0.19.0); schlägt zuerst Muster je Tabelle vor, ordnet Gruppen zu und schlägt Startrechte vor (WORKFLOWS.md) |
| weitere | Beispieldaten zum Prüfen von Auswertungen und Vorlagen; Handbuch der App | Handbuch je App und Sprache | Beispieldaten: Schritt Testdaten (B-241, Nr. 75); Handbuch: eigener Schritt, später |

Reihenfolge: Datenmodell zuerst, danach frei wählbar und wiederholbar. Menüs sinnvoll nach Auswertungen, weil diese
selbst Menüeinträge sind. Die Schrittübersicht je App zeigt, was gemacht ist und wo Vorschläge offen sind.

Jeder Schritt bekommt drei Dinge: das Fachkonzept, den für ihn zugeschnittenen Stand der App (aus der Datenbank
erzeugte Definition) und das Gespräch dieses Schritts. Er liefert einen Vorschlag in einem kleinen, eigenen Schema,
den SAFT vollständig prüft und erst nach Bestätigung anwendet (AI_AGENTS.md, Entscheidung 1: das Modell übersetzt,
SAFT führt aus).

*Umgesetzt 10.12.2026 (P6b.1b, ARCHITECTURE Nr. 71):* Schritte 2 bis 5 wie in der Tabelle, mit diesen Abweichungen:

- **Reihenfolge auf der Seite** Datenmodell, Auswertungen, Menüs, Rollen, Dokumentvorlagen: Rollen nach Menüs, weil
  sie Menüeinträge ausblenden. Frei wählbar, sobald die App besteht.
- **Ein Vertrag für alle Schritte** statt eines Schemas je Schritt: Der Entwurf ist eine Liste von Einträgen, die der
  Schritt in die aus der Datenbank erzeugte Definition einfügt; der Änderungsplan rechnet den Weg, und je Schritt sind
  nur bestimmte Planschritte erlaubt. Angewendet wird wie beim Ergänzen (Sicherung, lokale Anpassung).
- **Auswertungen** ohne Wunschliste: Der Assistent lässt jede gewünschte Auswertung sofort vom Auswertungs-Assistenten
  bauen (höchstens fünf je Vorschlag); nur Hinzufügen.
- **Menüs** ohne Löschen, Deaktivieren, Ziel oder Recht; Systemmenüs nur verschieben und umsortieren.
- **Rollen** nur neu, nie Mitglieder, mit Zeilenrechten; jedes Recht muss die Person vergeben dürfen (beim Vorschlag
  und beim Anwenden). Vorhandene Rollen ändert weiter das Rollenformular.
- **Dokumentvorlagen** inaktiv, den Inhalt (Empfänger, Text, Positionen, Dateiname, auf Wunsch E-Mail) schreibt seit
  B-245 (EdElling/SAFT-XT-planung#219, ARCHITECTURE Nr. 76) der Vorlagen-Assistent als Werkzeug `template_draft`; die
  Person prüft und aktiviert im Vorlagen-Editor mit einem Beispieldatensatz (B-139 #41 ist darin aufgegangen).
- **Weitere:** Eine Liste von Kind-Werten in einer Zelle einer Auswertung ist mit B-239 (#213, Nr. 74) umgesetzt.

*Umgesetzt 11.12.2026 (B-241, ARCHITECTURE Nr. 75):* **Schritt Testdaten** für die Beispieldaten der Tabelle:

- **Formular statt Gespräch:** Tabellen in der Reihenfolge, die SAFT rechnet, mit Häkchen und Anzahl (Vorgabe 10,
  höchstens 50 je Tabelle und 300 je Durchgang), dazu ein Hinweis an die KI. Kein `DesignStep`, weil Datensätze nicht
  zur Definition gehören; geschrieben wird als Arbeit über den `RecordWriter` mit der Kennung `testdata:<uuid>`.
- **Nur leere Tabellen** (ausser Testdaten, auch Papierkorb); ein Kennzeichen „Entwurfs-App“ gibt es nicht.
  Verknüpfungen setzt SAFT – auf Testdaten, sonst auf vorhandene Datensätze wie Stammdaten; die KI erfindet nur Werte
  (Datenstufe 0) und bekommt Fehler einmal zur Korrektur.
- **Gekennzeichnet** in Liste und Datensatz; **„Testdaten entfernen“** löscht genau sie endgültig, ausser ein echter
  Datensatz zeigt darauf. Abgrenzung: echte Stammdaten im Paket (B-002) und anonymisierte echte Zeilen (B-034).

#### 7.1.4 Datenmodell erweitern

Für spätere Änderungen bleiben Table-Designer und „Mit KI anpassen“ je Tabelle. Zusätzlich soll Schritt 1 an einer
bestehenden App **ergänzen** können: neue Tabellen, die aus fachlichen Gründen mit vorhandenen verknüpft sind, und
neue Felder an vorhandenen Tabellen (z. B. eine Summe über die neue Kind-Tabelle).

- Die KI erhält Fachkonzept und aktuellen Stand und schlägt **nur Ergänzungen** vor.
- `DraftCompiler` lässt als Ziel einer Verknüpfung heute Tabellen des Entwurfs und freigegebene Tabellen anderer Apps
  zu; neu auch die vorhandenen Tabellen der eigenen App.
- Ausgeführt über den Änderungsplan (Etappe 6). Reine Ergänzungen sind dort „sicher“; damit braucht dieser Weg weder
  Konflikte noch Datenprüfung.
- Ändern oder Entfernen von Vorhandenem durch den Designer bleibt der offene Punkt aus Abschnitt 7 und ist nicht Teil
  dieses Ausbaus.

#### 7.1.5 Was es als Rahmen braucht

- **Sitzung je App und Schritt** (Gespräch, offener Vorschlag, Stand). `app_drafts` kennt heute einen Entwurf, der zu
  einer App wird; entweder um Schritt und App erweitern oder eine eigene Tabelle. Migration.
- **Ein Vertrag je Schritt** (Auftrag, Antwortschema, Prüfung, Anwenden), damit Schritt 6 ohne Umbau dazukommt; die
  Runden laufen wie heute als Arbeiten mit langen Schritten.
- **Fachkonzept:** Speicherung, Umwandlung, Fassungen, Seite zum Ansehen und Bearbeiten.
- **Schrittübersicht** je App (Oberfläche).
- **Übersetzung je Schritt:** `DraftTranslator` läuft heute einmal beim Erzeugen (Lücke schon in B-130).
- **App-Definition:** Fachkonzept als optionaler Teil von `saft-app/1` (Frage 4).
- Handbücher in vier Sprachen, Browser-Tests.

*Umgesetzt (P6b.1a/b):* Sitzung je Person, App und Schritt in `assistant_sessions` (`app_drafts` entfernt), Vertrag
je Schritt `DesignStep` mit einem Vorschlagstyp, Fachkonzept in `app_concepts`, Schrittübersicht auf der Seite, Übersetzung
beim Anwenden jedes Schritts. Das Fachkonzept bleibt ausserhalb von `saft-app/1` (Abschnitt 10, B-238 #212).

#### 7.1.6 Nutzenfrage: App-Designer oder Entwicklung mit einem Coding-Agenten?

Eine Entwicklerin oder ein Entwickler erreicht mit einem Coding-Agenten (z. B. Claude Code) im Repository dasselbe
und mehr; so sind die Demo-Apps entstanden bzw. verbessert worden.

| | KI-App-Designer in SAFT | Coding-Agent im Repository |
|---|---|---|
| Wer | Administratorin ohne Entwicklungsumgebung, auf der laufenden Installation | Entwickler mit Repository, Agent und Deployment |
| Ergebnis | App aus Tabellen, Auswertungen, Rollen, Menüs, Vorlagen; später Regeln | dasselbe als `saft-app/1`, dazu **Plugins**, Beispieldaten als Seeder, Handbuch, Tests |
| Grenzen | Antwortgrösse je Anfrage, geschlossene Schemata, nur was der Designer kennt | keine der drei; dafür Fachwissen über SAFT nötig (Entwickler-Kontext) |
| Kontrolle | Rechte, Tageslimit, Protokoll und Prüfung der Installation | Review und Tests des Entwicklers; Prüfung erst beim Installieren |
| Weg in die Installation | direkt | Paket installieren bzw. aktualisieren (Etappen 4b, 6) |

Beide Wege treffen sich in der App-Definition. Daraus folgen zwei mögliche Investitionen:

- **(a) Designer ausbauen** wie in 7.1.1 bis 7.1.5. Lohnt, wenn Administratoren ohne Entwickler Apps bauen sollen.
- **(b) Entwicklerweg stärken:** Beschreibung von `saft-app/1` in den Entwickler-Kontext (`saft:plugin-context` liefert
  heute `AGENTS.md`, API-Referenz und Schema, aber nicht das Format der App-Definition), ein Konsolenbefehl zum Prüfen
  und Installieren einer Definition (fehlt; die Musikschule installiert der Seeder), später der MCP-Server (B-033).
  Deutlich kleiner als (a) und nützt auch Plugins.

**Entschieden 04.12.2026:** (a) wird gebaut, als oberste Ebene des Modus Gestalten (ARCHITECTURE Nr. 51, Etappe
P6b.1); Zielgruppe sind Administratoren ohne Entwickler. (b) bleibt daneben sinnvoll und ist früher möglich.

**Vorschlag vom 27.11.2026:** Zuerst die Zielgruppe entscheiden. (b) ist klein und unabhängig. Aus (a) trägt das Fachkonzept auch
für sich: Es dokumentiert die App und kann dem Coding-Agenten mit dem Paket mitgegeben werden. Die Schritte 2 bis 6
erst bauen, wenn feststeht, dass Administratoren ohne Entwickler die Zielgruppe sind.

## 8. Etappen

| Etappe | Inhalt | Grösse |
|---|---|---|
| 1a Fundament | Tabelle `apps`; `app_id` an Tabellen, Menüs, Auswertungen, Tabellenverknüpfungen, Rollen, Aufgaben; **stabile Schlüssel** an allen Objekten; minimale Umstellung („Bestehende Daten“); Demo-Seeder legen ihre Apps an; Seite „Apps“; App-Auswahl in Formularen (nur wo nicht ableitbar), Filter in Listen; Grenze zwischen Apps (Verknüpfungen, Übernehmen aus, Formeln, Auswertungen nur innerhalb einer App); Präfix-Vorschlag; **Rolle kopieren**; Import alter Pakete mit Ziel-App | gross |
| 1b Verschieben | **In andere App verschieben** (Abschnitt 5a: mehrere Tabellen oder eine Menügruppe in einem Schritt, Prüfung auf den Endzustand, Rollenrechte übertragen); verbleibende Verweise über die App-Grenze verhindern das Verschieben, bis Etappe 5 sie erlaubt | mittel |
| 2 Umschalten | aktuelle App, Umschalter in der Titelzeile, Navigation und Dashboard je App (Navigations-Cache je App), Zugang über Rollen, Datenrechte und Plugin-Rechte; Rechte der Auswertungen je App; Handbuch je App; Plugins und Datenmodell des Hilfe-Assistenten je App (Plugin-App aus requiredTables) | mittel |
| 3 Lebenszyklus | aktivieren, deaktivieren, entfernen (Abhängigkeiten, Sicherung, Bestätigung); „Demo-Daten zurücksetzen“ wird „App-Daten zurücksetzen“; Rollenformular ganz nach der gewählten App (Tabellen und Plugin-Rechte; Rechte ausserhalb der App nur zum Entfernen), App-Spalte und Filter im Table-Connector; KI-Tabellenassistent wählt die App (aus dem Text, sonst Rückfrage) und ein Symbol | mittel |
| 4 App-Definition | Format `saft-app/1`: aus dem aktuellen Stand erzeugen, exportieren, als neue App installieren, Ausgangsstand speichern; Diagramm aus einer Definition; Seite „Apps“ ersetzt „Konfiguration übertragen“. Beim Export **zuerst die App wählen**, dann ihre Objekte; System-Menüs (Dashboard, Dokumentation, Auswertungen, Administration) und Systemrollen werden nie angeboten. In zwei Teilen: **4a** Format, Export, Version, Datenmodell je App; **4b** Installieren (auch **als Kopie** mit neuen Schlüsseln und anderem Präfix; dieselbe App ein zweites Mal sonst abgelehnt), Ausgangsstand, eigene Rechte *Apps: exportieren* und *Apps: installieren*, „Konfiguration übertragen“ wird abgelöst (alte Pakete weiter einspielbar) | mittel |
| 5 Schnittstellen | Freigabe von Tabellen/Feldern, Verweise aus anderen Apps nur darauf, Vertragsschutz, „Verwendet in“ über Apps | mittel |
| 6 Änderungsplan | Vergleich, Einstufung, Konflikte, Vorschau, Ausführen; Aktualisieren einer installierten App aus einem Paket (löst B-001 ab) | gross |
| 7 KI-App-Designer | siehe Abschnitt 7: **7a** Entwurf im Gespräch, Vorschau, Erzeugen (umgesetzt); **7c** Auswertungen (umgesetzt); **7b** Editor (zurückgestellt); **7.1** Fachkonzept und Schritte (Schritte 1 bis 5 umgesetzt mit P6b.1a/b, Schritt 6 „Aktionen“ mit P6b.3) | gross |
| 8 Plugins je App | Plugin-Zuordnung von Hand und Aktivierung je App, Plugin-API 1.9 (Plugin schlägt seine App vor). Bereits umgesetzt (in 0.4.0): App eines Plugins aus seinen Tabellen, Menüs, Rechte, Handbücher, Kacheln, Prüfregeln, Formelfunktionen und Aufgabenarten je App, KI-Kontext je App (Hilfe-, Tabellen- und Auswertungsassistent) | mittel |

Jede Etappe ist für sich auslieferbar; ab Etappe 2 ist der Nutzen sichtbar. Etappe 1 legt mit den stabilen
Schlüsseln die Grundlage für 4, 6 und 8.

## 9. Risiken

- **Breite:** Fast jede Liste und jedes Formular der Administration ist betroffen; Browser-Tests und Handbücher in vier
  Sprachen entsprechend.
- **Umstellung bestehender Installationen** (auch Strato): bewusst minimal (alles in „Bestehende Daten“); das Aufteilen
  geschieht von Hand mit „In andere App verschieben“ und ist damit sichtbar und kontrolliert.
- **Plugins** sehen technisch weiterhin alle Tabellen; „je App“ betrifft Zuordnung, Sichtbarkeit und Aktivierung.
- **Änderungsplan** ist der anspruchsvollste Teil (Konflikte, teilweise angewendete Pläne); er kommt bewusst spät, auf
  einem stabilen Fundament.

## 10. Offene Punkte

Etappen 1 bis 6 und 8: keine – Etappe 1a ist abgestimmt (18.11.2026).

Zum Ausbau des KI-App-Designers (7.1, B-178, 27.11.2026):

1. **Nutzen und Zielgruppe (7.1.6):** Bringt der Ausbau genug, wenn ein Entwickler dasselbe mit einem Coding-Agenten
   gleich gut oder besser erreicht, samt Plugins? Für wen wird der Designer gebaut: Administratoren ohne Entwickler,
   oder genügt der gestärkte Entwicklerweg (b)? **Entschieden 04.12.2026:** Administratoren ohne Entwickler sind
   Zielgruppe; der Ausbau kommt als Etappe P6b.1 im Modus Gestalten (7.1, ARCHITECTURE Nr. 51). Der Entwicklerweg (b)
   bleibt daneben sinnvoll.
2. **Rückkehr zum Datenmodell:** Reichen Ergänzungen (7.1.4), oder soll der Designer Vorhandenes auch ändern und
   entfernen können (Änderungsplan mit Konflikten und Datenprüfung)? **Entschieden 10.12.2026:** nur Hinzufügen;
   Ändern und Entfernen bleiben im Table-Designer. Ergänzungen sind lokale Anpassungen (Nr. 70).
3. **PDF als Fachkonzept:** Textextraktion in SAFT (neue Abhängigkeit) oder einmaliges Lesen durch das Modell? Oder
   zuerst nur Markdown, Text und Word? **Entschieden 10.12.2026:** zuerst nur Markdown, Text und Word; PDF ist ein
   eigenes Issue (B-237, EdElling/SAFT-XT-planung#211, später, mit Bezug zu B-052).
4. **Fachkonzept in der App-Definition:** optionaler Teil von `saft-app/1`, der mit dem Paket wandert, oder nur in der
   Installation, in der die App entworfen wurde? **Entschieden 10.12.2026:** vorerst nur in der Installation; das
   Paket ist ein eigenes Issue (B-238, EdElling/SAFT-XT-planung#212, später).
5. **Grösse des Fachkonzepts:** feste Obergrenze, oder ab einer Grösse eine von der KI erzeugte Kurzfassung je Schritt?
   **Entschieden 10.12.2026:** feste Obergrenze von 60 000 Zeichen, darüber Ablehnung.
6. **Rollen-Schritt:** vor oder nach B-020 (Zeilenrechte)?
7. **Sitzungen:** `app_drafts` erweitern oder eigene Tabelle je App und Schritt? Sitzungen nur für die Person, die sie
   begonnen hat (wie heute), oder für alle mit dem Recht *Apps: mit KI entwerfen* an dieser App?
   **Entschieden 10.12.2026:** keine eigene Tabelle, die Sitzungen des Assistenten (`assistant_sessions`, Modus
   Gestalten, Schritt im Kontext); `app_drafts` geht darin auf (Migration 140). Eine Sitzung sieht nur ihre Person,
   das Fachkonzept gehört zur App und ist für alle mit *KI-Assistent: App gestalten* lesbar.
