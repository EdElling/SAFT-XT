# SAFT XT – Administratorhandbuch

**Deutsch** · [English](ADMIN_GUIDE.md) · [Français](ADMIN_GUIDE.fr.md) · [Italiano](ADMIN_GUIDE.it.md)

**Stand:** Version 0.1 · **Zielgruppe:** Administratorinnen und Administratoren in SAFT

**Weitere Handbücher:** [Anwenderhandbuch](USER_GUIDE.de.md) · [Häufige Fragen](FAQ.de.md) · [Systemadministration](SYSADMIN_GUIDE.de.md)

> **Zu den Abbildungen:** Die Bilder sind Screenshots der Anwendung mit den Demo-Daten. Die roten Ziffern in den
> Bildern verweisen auf die Erläuterungen im Text.

---

## Inhalt

- [1. Benutzer](#1-benutzer)
- [2. Rollen und Rechte](#2-rollen-und-rechte)
- [3. Menüs](#3-menüs)
- [4. Table-Designer](#4-table-designer)
- [5. Authentifizierung](#5-authentifizierung)
- [6. Identity Provider (Single Sign-On)](#6-identity-provider-single-sign-on)
- [7. Globale Einstellungen](#7-globale-einstellungen)
- [8. Änderungsprotokoll](#8-änderungsprotokoll)
- [9. Datenbankverbindungen](#9-datenbankverbindungen)
- [10. Table-Connector](#10-table-connector)
- [11. Tabellenverknüpfungen](#11-tabellenverknüpfungen)
- [12. Geplante Aufgaben](#12-geplante-aufgaben)
- [13. KI-Funktionen](#13-ki-funktionen)
- [14. Plugins](#14-plugins)
- [15. Apps (Fachanwendungen)](#15-apps-fachanwendungen)
- [16. Dokumente](#16-dokumente)
- [17. Läufe (Automatisierung)](#17-läufe-automatisierung)
- [18. Regeln (Automatisierung)](#18-regeln-automatisierung)
- [19. Prozesse (Automatisierung)](#19-prozesse-automatisierung)
- [Anhang A – Rechte im Überblick](#anhang-a--rechte-im-überblick)

---

Die folgenden Funktionen finden Sie im Menü unter **Administration**. Sie sind nur mit den entsprechenden
Rechten sichtbar. Auch hier sind Listen und Tabellen nur so breit wie ihre Spalten (siehe [Anwenderhandbuch 4.1](USER_GUIDE.de.md#41-die-tabellenansicht)).

## 1. Benutzer

**Administration → Benutzer und Zugriff → Benutzer**

- **Liste** mit Name, E-Mail, Rollen, aktiv, letzter Anmeldung. Filter: aktiv, Rolle, **ohne Rolle**,
  **SSO-Verknüpfung**, gelöschte Benutzer.
- **Anlegen / Bearbeiten:** Name, E-Mail, Passwort (beim Anlegen Pflicht, ausser im reinen SSO-Modus), aktiv,
  Rollen. Die **Standardrolle** (siehe [Kapitel 5](#5-authentifizierung)) ist beim Anlegen vorausgewählt.
- **Passwortregel:** Neue Passwörter brauchen mindestens 12 Zeichen. Passwörter aus bekannten Datenlecks lehnt SAFT
  ab (Abgleich ohne Übermittlung des Passworts). Bestehende Passwörter bleiben gültig, bis sie geändert werden.
- **Zwei-Faktor zurücksetzen:** Hat jemand Handy und Wiederherstellungscodes verloren, löscht diese Aktion oben in
  der Bearbeitungsmaske die eingerichtete Authenticator-App. Die Person meldet sich danach mit dem Passwort an und
  richtet den zweiten Faktor neu ein. Einrichten, Ausschalten und Zurücksetzen stehen im Änderungsprotokoll.
- **Inaktive Benutzer** können sich nicht anmelden – weder per Passwort noch per SSO.
- **SSO-Verknüpfungen:** Im Benutzer sehen Sie, mit welchen Single-Sign-On-Konten er verbunden ist, und können
  eine Verknüpfung trennen.
- **Verwendet in:** Der Reiter unten auf der Seite nennt die Regeln, Läufe und Prozesse, die die Person unter
  [„Bestimmte Personen“](#formular-wenn--und--dann) als Empfänger nennen: App, Version, was sie bekommt (Nachricht,
  E-Mail, Aufgabe) und ob sie der einzige Empfänger ist oder nichts mehr bekommt. Entwürfe zählen mit, persönliche
  Regeln und Läufe nicht. Namen und Links sehen Sie nur für Apps, deren Prozesse Sie verwalten (Läufe und Prozesse auch,
  wenn Sie sie überwachen); sonst stehen dort die App und die Anzahl.
- **Hinweis, bevor eine Person wegfällt:** Ist jemand fest gewählter Empfänger, zeigt SAFT den Hinweis **„Fest gewählter
  Empfänger“**, wenn Sie „Aktiv“ ausschalten, das Konto löschen oder die Person aus einer Rolle der App entfernen.
  Nehmen Sie ihr Rollen im Benutzerformular weg, erscheint er als Meldung nach dem Speichern. Er nennt die betroffenen
  Abläufe und ob danach kein Empfänger bleibt. Er sperrt nichts, und Datensätze lassen sich weiter
  speichern: Ohne Empfänger entfallen Nachrichten und E-Mails, Aufgaben gehen an die Verwaltung der Prozesse (siehe
  [Kapitel 18](#formular-wenn--und--dann)). Tragen Sie dort zuerst jemand anderen ein.
- **Änderungshistorie:** Jede Änderung am Benutzer ist unten auf der Seite nachvollziehbar.
- **Sprache:** Jeder Benutzer wählt seine Sprache selbst über das Sprach-Symbol; sie wird an seinem Konto
  gespeichert und gilt auch für E-Mails an ihn, etwa zum Zurücksetzen des Passworts.
- **Gelöschte Benutzer** lassen sich über den Filter anzeigen, wiederherstellen oder endgültig löschen. Ihre
  Einträge im Änderungsprotokoll bleiben erhalten (siehe [Kapitel 8](#8-änderungsprotokoll)).
- **Inaktiv, gelöscht oder endgültig gelöscht?**

  | | Inaktiv | Gelöscht (Papierkorb) | Endgültig gelöscht |
  |---|---|---|---|
  | Anmeldung | gesperrt | gesperrt | – |
  | In der Liste | sichtbar | nur über den Filter „Gelöschte Datensätze“ | nicht mehr vorhanden |
  | Rückgängig | Schalter „Aktiv“ | „Wiederherstellen“ | nicht möglich |
  | Name im Änderungsprotokoll | ja | ja, als „gelöscht“ gekennzeichnet | nein, nur die Benutzer-Nummer |
  | Erneute SSO-Anmeldung | abgewiesen | abgewiesen („Ihr Benutzerkonto wurde entfernt“) | kann ein **neues** Konto anlegen |
  | Persönliche Regeln und Läufe | ruhen | ruhen; nach „Wiederherstellen“ gelten sie wieder | werden mitgelöscht |

  „Inaktiv“ eignet sich für vorübergehende Sperren. Ein gelöschtes Konto bleibt bewusst gesperrt: Sonst bekäme eine
  Person, die beim Identity Provider weiter existiert, mit der Auto-Provisionierung bei der nächsten Anmeldung sofort
  ein neues Konto. **Endgültig löschen** (Zeilenaktion bei gelöschten Konten, auch als Mehrfachaktion) ist für
  Datenschutz-Löschungen gedacht – oder wenn eine Person per SSO bewusst ein neues Konto erhalten soll.

  Hat die Person persönliche [Regeln](#persönliche-regeln) oder [Läufe](#17-läufe-automatisierung), nennen die Dialoge
  zum Löschen, Wiederherstellen und endgültigen Löschen deren Anzahl, nicht aber Namen oder Inhalte. Eine Instanz, die
  gerade läuft, hält an, solange das Konto inaktiv oder gelöscht ist; danach setzt die Person sie selbst fort, sofern
  sie nicht verfallen ist. Beim endgültigen Löschen bricht SAFT offene Instanzen ab und löscht auch die Zeitpläne;
  offene Anträge „für alle“ entfallen. Kopien für alle, die aus einem Antrag entstanden sind, bleiben, ebenso das
  Protokoll der Instanzen.

Schutzregeln: Niemand kann sich selbst löschen oder deaktivieren. Super-Admin-Konten können nur von
Super-Admins bearbeitet werden, und anderen Benutzern wird die Rolle `super-admin` gar nicht erst angeboten. Die Rollenauswahl bietet nur Rollen an, die Sie zuweisen
dürfen (Recht „Rollen: zuweisen“, für Profile über ein Profil), gegliedert in **Profile** und **Rollen** (mit der App
in Klammern, z. B. „lagerist (Lager)“); übrige Rollen der Person stehen darunter als „Weitere
Rollen (nur zentral änderbar)“ und bleiben beim Speichern erhalten.

## 2. Rollen und Rechte

**Administration → Benutzer und Zugriff → Rollen**

![Rollen und Datenrechte](images/de/07-roles-data-permissions.png)

Eine Rolle bündelt Rechte. Benutzer erhalten Rechte ausschliesslich über Rollen.

Rollen und Profile haben je einen eigenen Eintrag unter *Administration › Benutzer und Zugriff*: **Rollen** (Rollen
einer App) und **Profile** (Rollen ohne App, siehe unten). Beim Bearbeiten einer Rolle stehen oben **Name** und **App**,
darunter die Rechte in Reitern: **Berechtigungen**,
**Tabellenrechte**, **Zeilenrechte**, **Freigegebene Tabellen anderer Apps** und **Menüeinträge**, bei Bedarf als
letzter Reiter **Rechte ausserhalb dieser App** (mit Warnzeichen). Reiter ohne Inhalt fehlen; Profile haben keine
App-Auswahl und nur „Berechtigungen“.

- **Berechtigungen** – Rechte auf Funktionen der Anwendung, z. B. „Benutzer: bearbeiten“,
  „Table-Designer: anzeigen“ oder **Dashboard-Widgets**.
  Der Reiter zeigt sie in zwei Gruppen, jede mit eigenem Suchfeld: **Allgemeine Rechte** gibt es in jeder App
  (z. B. „Auswertungen: anzeigen“, „E-Mails: versenden“); **Rechte dieser App** sind die Rechte, die es nur in dieser
  App gibt: „Lauf starten“, „Regel ausführen“ und „Prozess starten“ je Definition, „Gruppe starten“ je [Gruppe](#startrechte-und-wer-darf-was) sowie Rechte der Plugins der App.
- **Tabellenrechte** (Datenrechte) – eine Matrix mit allen Tabellen des Table-Designers und den Spalten **Anzeigen, Anlegen,
  Bearbeiten, Löschen, Exportieren, Importieren**. Neue Tabellen erscheinen hier automatisch. **Importieren** wirkt
  nur zusammen mit **Anlegen** und wenn der Import für die Tabelle freigegeben ist. **Exportieren** wirkt nur, wenn
  der Export für die Tabelle freigegeben ist (siehe [Kapitel 4](#4-table-designer)) und die Rolle die Tabelle auch
  anzeigen darf. Angebundene externe Tabellen (siehe [Kapitel 10](#10-table-connector)) bieten **Anlegen, Bearbeiten**
  und **Löschen** nur, wenn das für die Tabelle freigeschaltet ist; sonst steht dort „–“.
  Die Matrix hat die Reiter **Eigene Tabellen** (nach Menügruppe gegliedert, technischer Name dezent daneben) und
  **Verknüpfte Tabellen** (nach Datenbankverbindung). **Alle** in einer Zeile setzt alle Rechte der Tabelle, das
  Kästchen über einer Spalte („ganze Spalte“) setzt das Recht für alle sichtbaren Tabellen. Das **Suchfeld** filtert
  die Zeilen nach Bezeichnung oder technischem Namen.

- **Menüeinträge** – alle Menüeinträge der App mit eigenem Ziel, z. B. „Daten › Kunden“, ein Datenmodell oder eine
  Auswertung, auch auf der Hauptebene. Ohne Haken sieht die Rolle den
  Eintrag nicht im Menü. Neue Einträge und neue Rollen sind angehakt, also sichtbar. Das ist nur Darstellung: Ob die
  Tabelle angezeigt werden darf, legen die Datenrechte fest. Ein ausgeblendeter Eintrag bleibt über Links, die
  Master-Detail-Ansicht und die Vorschau erreichbar. Bei mehreren Rollen genügt bei Datentabellen eine Rolle mit Leserecht, die den Eintrag zeigt, bei anderen Einträgen
  eine Rolle der App; `super-admin` sieht immer alle Einträge.
- **Zeilenrechte** (B-020) – der Reiter „Nur Datensätze, für die gilt …“ mit einer Zeile je Tabelle, die im Reiter
  Tabellenrechte ein Recht hat (ein Haken dort lässt die Zeile sofort erscheinen). Eine **Bedingung** in der Formelsprache schränkt ein, welche Datensätze die Rolle sieht – in Liste,
  Detailtabellen, Export, Auswertungen und Dokumenten; leer heisst alle. Beispiele: `verantwortlich = user()` (die
  angemeldete Person im Benutzer-Feld *Verantwortlich*), `status = 'offen'`, `kurs.lehrperson.benutzer = user()`
  (Pfad über Verknüpfungen), `exists(anmeldungen, teilnehmer = user())` (es gibt einen Kind-Datensatz). Erlaubt sind
  Auswahl-, Text-, Nummernkreis-, Zahl-, Datum-, Ja/Nein-, Verknüpfungs- und Benutzer-Felder sowie die Systemspalten,
  Vergleiche `=`, `<>`, `<`, `<=`, `>`, `>=`, `and`, `or`, Klammern, `isblank(feld)`, `user()`, `me()`, `has_role()`, `exists()` und
  `master()`; kein mehrzeiliger Text. **Text** (einzeiliger Text und Nummernkreis) vergleicht nur mit `=` und `<>`,
  ohne Beachtung der Gross-/Kleinschreibung, sonst genau: `kursart.bezeichnung = 'einzel 45'` trifft „Einzel 45“,
  aber nicht „Einzel45“ oder „Einzel 45 “; Akzente zählen (é ist nicht e). Unter einer Bedingung mit Text erscheint
  der Hinweis, dass Textvergleiche keinen Index nutzen, und „Kein Datensatz in … hat … – Schreibweise prüfen“, wenn
  ein Wert zurzeit nirgends vorkommt (nur ein Hinweis; gespeichert wird trotzdem).
  **Editor** über der Eingabe öffnet den Formeleditor (wie bei berechneten Feldern): Seine Bausteine fügen Felder,
  Pfade über Verknüpfungen, Systemspalten, Kind-Tabellen, Vergleiche und die Funktionen des Zeilenrechts per Klick ein,
  die Prüfung darunter zeigt die Bedingung in Worten; die **Kurzwahl „wie Master-Tabelle“** schreibt `master(verknüpfung)`: Eine Detailtabelle
  (z. B. *Lektionen*) übernimmt damit die Einschränkung ihrer Master-Tabelle (*Kurse*) – eine Änderung dort wirkt auf
  alle. Beim Tippen wird die Bedingung geprüft (Fehler mit Stelle), die **Zusammenfassung in Worten** über der Eingabe
  zeigt, was sie bedeutet („Nur Kurse, bei denen ‚Verantwortlich‘ die angemeldete Person ist.“). Der **Zähler zur
  Probe** nennt für eine wählbare Person (Mitglied der Rolle, sonst eine aktive Person der App), wie viele Datensätze
  sichtbar wären („Für Anna Muster wären 12 von 340 Datensätzen in ‚Kurse‘ sichtbar.“). Hinweise erscheinen bei
  Feldern ohne Index (ein Index beschleunigt die Abfrage; „Sortierbar“ im Table-Designer legt einen an) und wenn die
  Rolle zugleich *Änderungsprotokoll: anzeigen* hat (das Protokoll zeigt alle Einträge). Hat eine Person mehrere
  Rollen, sieht sie, was eine davon sieht; eine Rolle mit Recht und ohne Bedingung sieht alles. Die Bedingung wirkt
  erst mit dem Recht *Anzeigen* auf die Tabelle. Ein Feld, das eine Bedingung verwendet, lässt sich nicht entfernen,
  deaktivieren oder im Typ ändern; Umbenennen ist frei. Bewusst nicht eingeschränkt: Summen im Master-Datensatz zählen
  auch nicht sichtbare Kind-Datensätze, „Wert schon vergeben“ und die Löschsperre sehen alle Datensätze, die
  Bezeichnung eines nicht sichtbaren verknüpften Datensatzes wird angezeigt (nicht verlinkt), freigegebene Tabellen
  lesen andere Apps ohne diese Bedingungen, und das Änderungsprotokoll zeigt mit `activity_log.view` alles. **Schreiben:** Ändern, Löschen und
  Wiederherstellen aus dem Papierkorb gehen nur bei Datensätzen, die die Rolle sieht; ein neuer oder geänderter
  Datensatz muss die Bedingung danach weiter erfüllen („Diesen Datensatz dürfen Sie so nicht anlegen“, „Nach dieser
  Änderung dürften Sie den Datensatz nicht mehr bearbeiten“). Niemand schiebt so einen Datensatz aus der eigenen Sicht;
  Übergaben (z. B. eine andere Region) macht eine Rolle ohne Bedingung. Eine geänderte Verknüpfung muss auf einen
  sichtbaren Datensatz zeigen. Das gilt auch für Import (die Meldung nennt die Zeile, der ganze Import wird
  zurückgenommen), Sammeländerung (die Prüfung meldet die betroffenen Datensätze), Rückgängig (betroffene Datensätze
  bleiben und werden gemeldet), Kopieren, Dokumente und Plugins. Bei mehreren Rollen zählen fürs Ändern nur die Rollen
  mit dem Recht *Bearbeiten*, fürs Löschen nur die mit *Löschen*: Wer über eine Rolle alle Kunden sieht, aber nur über
  eine andere mit Bedingung bearbeiten darf, bearbeitet nur die Kunden dieser Bedingung. Summen im Master-Datensatz
  führt SAFT unabhängig davon nach.

  **Ändern und Löschen nur, wenn …** – Hat die Rolle für die Tabelle *Anlegen*, *Bearbeiten* oder *Löschen*,
  erscheint unter der ersten eine zweite Bedingung. Sie gilt zusätzlich zur ersten fürs Anlegen, Ändern, Löschen und
  Wiederherstellen; leer heisst alle sichtbaren Datensätze. Beispiel bei *Kurse*: oben
  `lehrperson.benutzer = user()`, unten `kursart.bezeichnung = 'Einzel 45'` – die Lehrperson sieht alle eigenen
  Kurse, ändert und löscht aber nur Einzelkurse. Die Zusammenfassung nennt beide („Ändern und Löschen nur, wenn …“),
  der Zähler zur Probe zusätzlich „Davon änderbar: …“. Jede der beiden Bedingungen hat ihren eigenen **Editor**. In
  Liste, Details, Detailtabelle und Papierkorb stehen **Bearbeiten**, **Löschen** und **Wiederherstellen** nur bei
  Datensätzen, die die Person ändern bzw. löschen darf (eine Abfrage je Seite); bei mehreren Rollen gilt je Rolle
  erste und zweite Bedingung zusammen, und es genügt eine Rolle mit dem Recht.

  **Personen-Tabellen und Rollen** (B-020 Z4) – Merkmale einer Person wie Region, Abteilung oder Filiale pflegen Sie als
  gewöhnliche Felder der App, z. B. in einer Tabelle *Mitarbeitende* mit einem Benutzer-Feld *Benutzer*. Die Bedingung
  liest sie mit **`me('tabelle')`**, dem eigenen Datensatz der angemeldeten Person: `region = me('mitarbeitende').region`
  zeigt die Kunden der eigenen Region, `betreuung = me('mitarbeitende')` die Kunden, deren Verknüpfung *Betreuung* auf
  den eigenen Datensatz zeigt. Nach `me()` steht höchstens ein Feld derselben Art (Verknüpfungen auf dieselbe Tabelle),
  verglichen wird nur mit `=` und `<>`. Die Tabelle gehört zur selben App; hat sie mehrere Benutzer-Felder, nennen Sie
  das Feld als zweiten Wert: `me('mitarbeitende', 'benutzer')`. Hat die Person keinen eigenen Datensatz (oder liegt er
  im Papierkorb) oder ist der Wert leer, sieht sie über diese Bedingung nichts; hat sie mehrere, genügt einer davon.
  SAFT liest den eigenen Datensatz einmal je Anfrage, auch wenn die Rolle die Tabelle *Mitarbeitende* selbst nicht
  sehen darf. **`has_role('Name')`** ist wahr, wenn die Person die Rolle der App hat, z. B. `has_role('Leitung') or
  verantwortlich = user()`; Umbenennen der Rolle ist frei, eine gelöschte Rolle macht die Bedingung ungültig (die Rolle
  sieht dann nichts). Im Editor bietet die Gruppe **„Eigener Datensatz“** die Felder jeder Tabelle mit Benutzer-Feld an
  (den Datensatz selbst nur, wenn die Tabelle eine Verknüpfung darauf hat), die Gruppe **„Rollen der App“** die Rollen.
  Zusammenfassung und Zähler zur Probe rechnen beides für die gewählte Person. Felder, die `me()` verwendet, lassen sich
  wie die übrigen nicht entfernen.

**Speichern** unter den Reitern speichert alle Reiter zusammen; jeder Reiter ändert dabei nur seine eigenen Rechte.
Der gewählte Reiter bleibt nach dem Speichern offen und steht in der Adresse (z. B. `…/edit?tab=data-rights`), so
dass ein Link oder das Neuladen der Seite ihn wieder öffnet. Ist ein Eintrag fehlerhaft, öffnet sich der Reiter mit
dem Fehler; Name und App stehen über den Reitern.

Geänderte Rechte gelten sofort, auch für bereits angemeldete Benutzer. Wer ein Recht verloren hat, erhält beim
nächsten Klick „Keine Berechtigung“; das Menü ist nach dem Neuladen der Seite aktuell.

**Besondere Rollen:**

| Rolle | Bedeutung |
|---|---|
| `super-admin` | Hat **alle** Rechte, auch für künftige Funktionen. Kann weder gelöscht noch umbenannt werden und wird nie automatisch per SSO vergeben. |
| `benutzer` | Standardrolle für neue Benutzer, ohne Admin-Rechte; sieht das Dashboard mit den persönlichen Widgets. Ein Profil (ohne App); solange sie als Standardrolle eingestellt ist, kann sie nicht gelöscht werden. |

**Ansicht als Rolle (Rechte prüfen):** Super-Admins wählen im Benutzermenü oben rechts **„Ansicht als Rolle …“** und
eine oder mehrere Rollen – so, wie eine Person sie hat (vorausgewählt ist die Standardrolle, meist kommt eine
Fachrolle dazu). Die Auswahl hat zwei Blöcke: **Profile** und **Rollen**, diese mit der App in Klammern und nach App und
Name sortiert. Danach sehen sie SAFT ausschliesslich mit deren Rechten – Menü, Seiten, Datenrechte, Auswertungen und
Widgets –, wie eine andere Person mit genau diesen Rollen: Eigene Auswertungen gelten dabei nicht als die eigenen. Ein gelbes Band oben nennt die Rolle; **Beenden** im Band stellt die
eigenen Rechte wieder her (auch die Abmeldung beendet die Ansicht). Die Datenbank bleibt unverändert, Start und Ende
stehen im Änderungsprotokoll. Achtung: Was die Rolle darf, wird während der Ansicht wirklich gespeichert – mit Ihnen
als Verursacher.

**Ansicht als Rolle und Person:** Enthält eine Rolle Bedingungen mit `user()`, ist unter *Ansicht als Rolle* niemand
„die angemeldete Person“, und solche Datensätze fehlen. Darum lässt sich auf der Seite zusätzlich eine **Person**
wählen: Sie gilt in den Bedingungen als angemeldete Person, die Rechte bleiben die der gewählten Rollen. Das Band
nennt beide („Ansicht als Rolle „Lehrperson“, als Anna Muster“), das Protokoll ebenso. Arbeiten, die während der
Ansicht starten (Export, Dokumente, Sammeländerung), laufen im Hintergrund mit denselben Rollen und derselben Person.
Fehlt die Person und hängt die Einschränkung einer Tabelle an `user()` oder `me()` – direkt, in `exists()` oder über `master()` –,
ergänzt der Hinweis „Eingeschränkte Ansicht“ einen gelben Satz: „Ohne gewählte Person ist „angemeldete Person“ leer“.
Die leere Liste ist dann kein Fehler; **Beenden** im Band und die Ansicht mit einer Person neu starten.

**App und Kopie** (B-107): Jede Rolle gehört zu einer [App](#15-apps-fachanwendungen); Datenrechte, Menüeinträge und
die Rechte von Plugins zeigt das Formular nur für diese App (die allgemeinen Rechte von SAFT immer); die App ist
Pflicht. Hat die Rolle noch Rechte **ausserhalb** ihrer
App – auf Tabellen oder Plugins anderer Apps, etwa nach einem Wechsel der App oder aus der Zeit vor den Apps, oder auf
gelöschte Tabellen –, stehen sie im letzten Reiter **„Rechte ausserhalb dieser App“**: Tabellen als Matrix nach
App gegliedert, nur mit den vorhandenen Rechten (angehakt), Plugin-Rechte und gelöschte Tabellen als Liste. Dort lassen
sie sich nur entfernen (Haken weg, speichern), nicht hinzufügen. Wechseln Sie die App einer Rolle, bleiben alle Rechte
erhalten, bis Sie sie dort abwählen. Leserechte auf **freigegebene Tabellen anderer Apps** (Schnittstellen,
[Kapitel 15](#15-apps-fachanwendungen)) vergeben Sie im eigenen Reiter „Freigegebene Tabellen anderer Apps“ – nur
*Anzeigen*, zum Öffnen der fremden Tabelle; die freigegebenen Felder in Verknüpfungen sehen alle auch ohne dieses Recht.

**Profile** (B-186, B-220): Ein Profil ist eine Rolle ohne App. Es gilt in allen Apps und enthält nur app-übergreifende
Rechte (z. B. Dashboard, Widgets, Hilfe) und Systemrechte – etwa mehrere Profile neben *benutzer* für verschiedene
Personengruppen. Tabellenrechte, Zeilenrechte und Menüeinträge vergeben Sie über die Rollen der Apps. Profile stehen
in einer eigenen Liste (*Benutzer und Zugriff › Profile*) mit eigenem Formular ohne App-Auswahl; die Liste *Rollen*
zeigt nur Rollen mit App. Beides sehen und bearbeiten nur Personen mit den Rechten „Rollen“ über ein Profil (zentrale
Verwaltung). Rolle und Profil wechseln nur ausdrücklich: **Als Profil kopieren** (beim Bearbeiten einer Rolle) legt ein
neues Profil mit den app-übergreifenden Rechten der Rolle an – ohne Tabellenrechte, Zeilenrechte, ausgeblendete
Menüeinträge und Mitglieder; die Rolle bleibt unverändert. **In Rolle einer App umwandeln** (beim Bearbeiten eines
Profils) macht das Profil zur Rolle der gewählten App; der Dialog nennt die Systemrechte, die dabei entfernt werden.
Die Personen behalten die Rolle, haben ihre Rechte danach aber nur noch in dieser App. Alte Links auf ein Profil unter
*Rollen* (auch der frühere Eintrag „System“ der Rollenliste) führen zur Profilseite. *super-admin* und *benutzer* sind
Profile; geschützt sind nur *super-admin* und die eingestellte Standardrolle ([Kapitel 5](#5-authentifizierung)), jedes
Profil und jede Rolle ist als Standardrolle wählbar. Die Auswahlen der Standardrolle, der SSO-Zuordnung und des
Benutzerformulars sind in **Profile** und **Rollen** gegliedert; Rollen tragen die App in Klammern, z. B.
„lagerist (Lager)“.
**Kopieren** (in der Liste und beim Bearbeiten) legt eine neue Rolle mit Namen und Ziel-App an – mit denselben Rechten
(Datenrechte und Bedingungen der Zeilenrechte nur für Tabellen der Ziel-App) und ausgeblendeten Menüeinträgen, ohne
Mitglieder; die Kopie eines Profils bleibt ein Profil, z. B. als Kopie von *benutzer*.

**Rechte enden an der App** (B-187): Die Rechte gehören zu drei Klassen. **App-Rechte** – Table-Designer,
Table-Connector, Menüs, Rollen, Auswertungen, Tabellenverknüpfungen, Dokumente, Geplante Aufgaben, Arbeiten, „Apps:
anzeigen/verwalten/exportieren/aktualisieren/sichern“, Tabellenrechte und Rechte von Plugins – wirken in einer Rolle mit
App nur für Einträge dieser App: Eine Rolle der App *Lager* mit „Table-Designer: bearbeiten“ ändert nur Tabellen von
*Lager*. Tabellen, Menüs, Verknüpfungen, Aufgaben und Arbeiten anderer Apps fehlen in den Listen, ihre Adresse meldet
„Nicht gefunden“, und die App-Auswahl über den Listen und in den Formularen bietet nur die eigenen Apps an. Dasselbe
Recht in einem **Profil** gilt in allen Apps und für Einträge ohne App (Systemmenüs, System-Aufgaben, Arbeiten ohne App)
– das ist die zentrale Verwaltung. **Systemrechte** – Benutzer, Identity Provider, Einstellungen, Datenbankverbindungen,
Plugins, „Apps: installieren“ und „KI-Assistent: App-Designer“, System- und Änderungsprotokoll, die Widgets zu Anmeldungen,
Benutzern, letzten Änderungen und Aufgaben – vergeben Sie über ein Profil. **Persönliche Rechte** (eigene Widgets,
Hilfe-Assistent) gelten für die Person. Eine Rolle einer deaktivierten App gibt keine App-Rechte. Tabellen anbinden
braucht zusätzlich „Datenbankverbindungen: anzeigen“ über ein Profil. Beim Update auf 0.15 kommen Systemrechte aus
Rollen mit App in ein neues Profil *<rolle>-system* mit denselben Mitgliedern und SSO-Zuordnungen; für die Personen
ändert sich nichts. Gibt es mehrere Apps, gelten die übrigen Verwaltungsrechte einer Rolle danach nur in ihrer App
(Hinweis im Systemprotokoll); wer die bisherige Reichweite braucht, legt mit **Als Profil kopieren** ein Profil an.

**Rollen einer App verwalten** (B-187 A2): Auch die Rechte „Rollen“ enden an der App. Wer sie über eine Rolle der App
*Lager* hat, sieht in der Liste nur Rollen von *Lager* und legt, kopiert und löscht Rollen nur dort; Profile (auch der
Menüeintrag „Profile“) und Rollen anderer Apps fehlen, die App-Auswahl im Formular bietet nur die eigenen Apps an;
„Als Profil kopieren“ und „In Rolle einer App umwandeln“ gibt es nur für die zentrale Verwaltung. Vergeben lassen sich App-Rechte und persönliche Rechte, Rechte von Plugins der App,
Tabellen- und Zeilenrechte auf Tabellen der App und „Anzeigen“ auf freigegebene Tabellen anderer Apps – auch der eigenen
Rolle: Die Grenze ist die App, nicht das einzelne Recht. Wer Daten vor der Verwaltung einer App schützen will, gibt die
Rechte „Rollen“ nicht. **Systemrechte** bietet „Berechtigungen“ bei einer Rolle mit App nicht an, auch der zentralen
Verwaltung nicht. Wandeln Sie ein Profil mit Systemrechten in eine Rolle um, nennt der Dialog die Systemrechte, die
entfernt werden (umgekehrt übernimmt „Als Profil kopieren“ keine Tabellenrechte, Zeilenrechte und ausgeblendeten
Menüeinträge); hat eine Rolle aus älterer Zeit noch Systemrechte, nennt sie ein gelber Hinweis, und das Speichern
entfernt sie. Kopieren übernimmt nur Rechte, die in die Ziel-App gehören. Geschützt bleiben *super-admin*
(unveränderlich) und die Standardrolle neuer Benutzer: nicht löschbar und nur mit den Rechten „Rollen“ über ein Profil
zu bearbeiten, weil jedes neue Konto sie erhält.

**Mitglieder einer Rolle** (B-187 A3): Wer Personen Rollen der App geben darf, regelt das eigene Recht **„Rollen:
zuweisen“**, getrennt von „Rollen: bearbeiten“ – wer zuweist, muss keine Rechte ändern können, und umgekehrt; zum Öffnen
der Rollen braucht es zusätzlich „Rollen: anzeigen“. Der Reiter **Mitglieder** unter einer Rolle mit App zeigt ihre
Personen mit Name und E-Mail. **Person hinzufügen** sucht unter allen aktiven Personen nach Name oder E-Mail,
**Entfernen** entzieht die Rolle; wer sich selbst entfernt, wird eigens gewarnt, weil danach nur die zentrale
Verwaltung es rückgängig machen kann. Zuweisen und Entziehen stehen im Änderungsprotokoll der Person mit auslösender
Person. Mit „Rollen: zuweisen“ in einer Rolle der App *Lager* weisen Sie nur Rollen von *Lager* zu – nie Profile, nie
*super-admin*, nie Rollen anderer Apps; Super-Admin-Konten ändert nur ein Super-Admin. Wer die Rolle ansehen, aber nicht
bearbeiten darf, öffnet sie über **Ansehen** und pflegt dort die Mitglieder. Ordnet ein Identity Provider mit
Rollenabgleich die Rolle aus Gruppen zu, weist ein gelber Hinweis darauf hin: Die nächste Anmeldung der Person gleicht
die Rolle wieder an die Gruppen an. Konten anlegen, sperren und löschen, Passwörter, SSO-Verknüpfungen und
SSO-Zuordnungen bleiben bei der zentralen Verwaltung; neue Personen erhalten die Standardrolle, die Rolle der App
weisen Sie danach zu. Beim Update auf 0.15 erhält jedes Profil mit „Benutzer: bearbeiten“ auch „Rollen: zuweisen“.

**Personen der App:** Die Schaltfläche **Personen der App** über der Rollenliste zeigt, wer welche Rolle einer App hat
(Name, E-Mail, Rollen der App, aktiv) – für App-Administratoren anstelle der Benutzerliste, nur für Apps, in denen sie
„Rollen: anzeigen“ haben. Geändert wird im Reiter „Mitglieder“ der Rolle.

## 3. Menüs

**Administration → Anwendung → Menüs**

Das Menü auf der linken Seite wird hier gepflegt. Jeder Eintrag hat einen **Typ**:

| Typ | Verwendung |
|---|---|
| **Gruppe** | Überschrift für untergeordnete Einträge (z. B. „Daten“) |
| **Interne Seite** | eine Seite der Anwendung (z. B. Dashboard, Benutzer) |
| **Externe URL** | ein Link nach aussen; öffnet in einem neuen Tab |
| **Datentabelle** | eine Tabelle des Table-Designers mit eigener Spaltenauswahl |
| **Datenmodell** | grafische Übersicht der Datentabellen dieser Gruppe und ihrer Verknüpfungen (siehe unten) |
| **Auswertung** | eine geteilte Auswertung (siehe [Anwenderhandbuch 4.9](USER_GUIDE.de.md#49-auswertungen)); erscheint nur für Personen, die sie mit ihren Datenrechten ausführen dürfen |

![Menüeintrag Datentabelle](images/de/08-menu-data-table.png)

**Menüeintrag vom Typ „Datentabelle“** (1):

- Wählen Sie die **Datentabelle** – es werden nur aktive Tabellen des Table-Designers angeboten.
- Wählen Sie die **weiteren angezeigten Spalten** (2). **Pflichtfelder** werden immer angezeigt und stehen
  deshalb nicht zur Auswahl.
- Das nötige Leserecht wird automatisch gesetzt: Der Eintrag ist nur für Benutzer sichtbar, die die Tabelle
  anzeigen dürfen.
- Für dieselbe Tabelle können **mehrere Einträge** mit unterschiedlichen Spalten angelegt werden.
- Wechseln Sie später den Typ, entfällt das automatisch gesetzte Leserecht wieder.
- Für einzelne Rollen lässt sich der Eintrag ausblenden, ohne das Leserecht zu entziehen (Rollen → Menüeinträge, siehe
  [Kapitel 2](#2-rollen-und-rechte)).

**Eigenes Formular einer Ansicht:** Mit dem Schalter **Eigenes Formular** zeigt das Formular dieses Eintrags nur die
gewählten Felder, einzelne davon **nur lesen**. Das ist eine **Ansicht, keine Berechtigung**.

- **Felder im Formular:** vorbelegt mit den Formularfeldern des Table-Designers. **Pflichtfelder** stehen immer im
  Formular. Ein später neu angelegtes Feld kommt erst ins Formular, wenn Sie es hier wählen.
- **Davon nur lesen:** gezeigt, aber gesperrt (Schloss mit Hinweis „In dieser Ansicht nur lesbar“). Ein Pflichtfeld,
  das SAFT nicht selbst füllt, ist beim Anlegen einzugeben und danach fest. Berechnete Felder und Nummernkreise
  sind ohnehin nur lesbar und stehen nicht zur Wahl.
- **Auch beim Speichern:** SAFT lehnt eine Änderung an einem nicht gezeigten oder nur lesbaren Feld aus dieser Ansicht
  ab („In der Ansicht … nicht änderbar“), auch wenn sie nicht über das Formular kommt. Was SAFT selbst setzt
  (Vorgaben, Übernahmen, Nummern, Formeln, Regeln, Plugins), bleibt erlaubt. **Kopieren** übernimmt nur die
  änderbaren Felder, **Rückgängig** im Verlauf nimmt nur sie zurück. Der **Knopf einer Regel** ist nicht eingeschränkt.
- **Wer welche Ansicht bekommt:** Welche Einträge eine Person sieht, bestimmen Leserecht und „Menüeinträge
  ausblenden“ ihrer Rollen. Eine Ansicht gilt nur für Personen, die ihren Eintrag sehen – auch wenn die Adresse
  `?view=` einer anderen Ansicht enthält. Öffnet jemand die Tabelle ohne Ansicht (Link aus der Glocke, gekürzte
  Adresse), gilt: Sieht die Person einen Eintrag ohne eigenes Formular, das volle Formular; sieht sie nur Einträge
  mit eigenem Formular, deren Felder zusammen; sieht sie keinen Eintrag, ist alles nur lesbar. **Super-Admins** und
  wer die Tabelle im Table-Designer verwaltet, haben immer das volle Formular.
- **Sammeländerung und Import in der Ansicht:** „Ändern …“ bietet nur die Felder an, die die Ansicht änderbar zeigt;
  eine Sammeländerung, die ein anderes Feld gesetzt hat, lässt sich dort nicht zurücknehmen. Die Importvorlage
  enthält nur die Felder, die beim Anlegen einzugeben sind; Spalten anderer Felder in einer Datei werden als
  „übergangen“ genannt und bleiben leer. Ist in der Ansicht alles nur lesbar, fehlen beide. Detailtabellen darunter
  zeigen ihr eigenes Formular.

**Grenzen einer Ansicht:**

- **Kein Schutz vor dem Lesen:** Wer die Tabelle lesen darf, sieht alle Felder weiterhin in Export, Auswertungen,
  Dokumentvorlagen, Verlauf und im Assistenten.
- **Vertrauliches** (z. B. Lohn) gehört deshalb in eine eigene **1:1-Detailtabelle** mit eigenem Tabellenrecht:
  Legen Sie eine Tabelle „Lohn“ mit einem eindeutigen Pflicht-Verknüpfungsfeld auf „Mitarbeitende“ an, geben Sie nur
  der Personalabteilung `data.lohn.*` und schränken Sie bei Bedarf mit Zeilenrechten weiter ein (Reiter „Zeilenrechte“
  der Rolle, [Kapitel 2](#2-rollen-und-rechte)). Die übrigen Rollen sehen die Tabelle gar nicht.

**Menüeintrag vom Typ „Datenmodell“:** Die Seite zeigt die Datentabellen der Gruppe, in der der Eintrag steht –
einschliesslich aller Untergruppen – als Diagramm mit ihren Verknüpfungen. Steht der Eintrag auf oberster Ebene, erscheinen alle Datentabellen seiner App (ohne App: alle). Die Seite ist generisch: Derselbe Typ lässt sich in mehrere Gruppen einhängen, und
wird ein Eintrag verschoben, zeigt er automatisch die neue Gruppe. Es gilt:

- Gezeigt werden Tabellen mit einem Menüeintrag vom Typ „Datentabelle“ in der Gruppe, und nur solche, die der
  Benutzer sehen darf (Leserecht, für seine Rollen nicht ausgeblendet, aktiv). Tabellen ohne Menüeintrag fehlen.
- Sieht ein Benutzer in der Gruppe **keine einzige Tabelle**, erscheint der Eintrag „Datenmodell“ in seinem Menü
  nicht. Bliebe die Gruppe dadurch leer, wird auch sie ausgeblendet.
- Verknüpfte Tabellen **ausserhalb der Gruppe** erscheinen als Randknoten mit gestricheltem Rahmen, nur mit Namen.
  Verknüpfungen auf Tabellen ohne Leserecht entfallen ganz.
- **Linien:** durchgezogen, wenn die Verknüpfung im Table-Designer als Detailtabelle eingerichtet ist, sonst
  gestrichelt. Die Enden zeigen die Kardinalität: viele Datensätze verweisen auf genau einen (Pflichtfeld) bzw.
  keinen oder einen Stammsatz.
- **„Felder anzeigen“** schaltet ohne Neuladen zwischen der Übersicht mit Tabellennamen und der Ansicht mit allen
  aktiven Feldern um (Typ, technischer Name, PK/FK/UK, Bezeichnung, `*` = Pflichtfeld). Der Browser merkt sich
  die Wahl.
- Angebundene Tabellen aus dem Table-Connector haben einen orangefarbenen Rahmen und nennen ihre Verbindung.
- **Zoom und Vollbild:** Die Knöpfe rechts über dem Diagramm verkleinern und vergrössern es; ein Klick auf die
  Prozentangabe stellt 100 % wieder her, „Einpassen“ zeigt das ganze Diagramm. Strg + Mausrad über dem Diagramm
  zoomt um den Mauszeiger, Ziehen mit der Maus verschiebt es. „Vollbild“ legt Diagramm und Legende über den ganzen
  Bildschirm (beenden mit dem Kreuz oder Esc). Der Browser merkt sich die Zoomstufe je Ansicht.
- Wie jeder Eintrag lässt sich auch dieser über ein **Recht** einschränken. Das Diagramm passt sich dem
  Farbschema (hell/dunkel) an; breite Diagramme lassen sich seitlich verschieben.

**Bezeichnung je Sprache:** Die Bezeichnung hat einen Reiter je aktiver Sprache (z. B. **Deutsch**, **English**,
**Français**, **Italiano**); in der Vorgabesprache ist sie Pflicht. Bleibt ein Feld leer, erscheint in dieser Sprache
die Bezeichnung der Vorgabesprache; darauf weist ein grauer Platzhalter im leeren Feld hin („Leer lassen, um Deutsch zu
verwenden.“). Einträge, die der Table-Designer für eine Tabelle anlegt, übernehmen deren Anzeigenamen in allen
Sprachen und folgen ihm bei jeder Änderung.

**Systemmenüs:** Die mitgelieferten Einträge (Dashboard, Dokumentation, Auswertungen, die Administration mit ihren
Untermenüs und Seiten, je App die Gruppe „Daten“, das „Datenmodell“ und die Untergruppe „Auswertungen“) tragen eine
**Kennung** (z. B. `admin.access.users`); ihre Texte bringt SAFT in allen Sprachen mit, auch in Sprachen, die später
dazukommen. Im Formular stehen diese Felder deshalb leer, der mitgelieferte Text erscheint als grauer Platzhalter
(„Benutzer (mitgeliefert)“), und unter dem Feld steht die Kennung. Eine **eigene Bezeichnung** ersetzt den
mitgelieferten Text nur in der Sprache, in der Sie sie eintragen; die anderen Sprachen zeigen weiter den mitgelieferten
Text. Leeren Sie das Feld, gilt wieder der mitgelieferte Text. Die Suche der Menüverwaltung und die globale Suche
finden Systemmenüs auch ohne eigene Bezeichnung, in jeder aktiven Sprache. Die Kennung lässt sich nicht ändern; ein
erneutes Einspielen der Grundausstattung (`php artisan db:seed --class=MenuSeeder`) setzt eigene Bezeichnungen der
Systemmenüs zurück. Beim Export einer App reisen Kennung und Texte mit; eine ältere Installation zeigt die Texte, eine
aktuelle erkennt die Gruppe an der Kennung und übernimmt nur Bezeichnungen, die vom mitgelieferten Text abweichen.
Beim **Aktualisieren** trägt ein Paket die Kennung auch an einer schon installierten Gruppe nach (Zeile „Systemmenü
– → Auswertungen“); erst dann findet etwa der Befehl *Menüeintrag anlegen* ohne Gruppe das Untermenü „Auswertungen“.

**Icons:** Die Schaltfläche rechts im Feld **Icon** öffnet einen Auswahldialog mit allen vorhandenen Icons, getrennt
nach Stil auf den Reitern **Outline**, **Solid**, **Mini** und **Micro**. Das Suchfeld filtert sofort (z. B. „user“),
die Zahl am Reiter nennt die Treffer je Stil; ein Klick übernimmt den Namen ins Feld. Das aktuelle Icon ist
hervorgehoben und erscheint links im Feld als Vorschau. Den Namen können Sie auch von Hand eingeben, z. B.
`heroicon-o-users`; das Formular nimmt nur bekannte Icons an. Denselben Dialog gibt es beim Tabellen-Icon im
Table-Designer. Ein Eintrag mit Untereinträgen, der kein gültiges Icon hat, erhält ein Ordner-Symbol.

**Weitere Regeln:** Ein Menü hat höchstens drei Ebenen: Gruppe (Überschrift), Eintrag und Untereintrag. Ein Eintrag mit
Untereinträgen ist ein **Untermenü** und erscheint mit einem Pfeil **›**; ein Klick öffnet seine erste Seite und klappt
es auf. So ist die Administration gegliedert (*Benutzer und Zugriff*, *Datenbank*, *Anwendung*, *Betrieb*) und die
Lager-Demo (*Lager führen*, *Stammdaten*, *Auswertungen*); Einträge lassen sich per Drag & Drop sortieren. Beim
Löschen eines Eintrags werden seine Untereinträge mitgelöscht.

> Die **Details** (Master-Detail) werden nicht im Menü, sondern im Table-Designer eingestellt.

**App:** Oberste Einträge und Gruppen gehören zu einer [App](#15-apps-fachanwendungen) oder – ohne Angabe – zum
System; Einträge in einer Gruppe übernehmen deren App. Für Dateneinträge bietet das Formular nur Tabellen dieser App an.

## 4. Table-Designer

**Administration → Datenbank → Table-Designer**

Hier legen Sie eigene Tabellen an – ohne Programmierung.

![Table-Designer](images/de/09-table-designer.png)

**Mehrsprachig:** Anzeigename und Beschreibung einer Tabelle, die Bezeichnung jedes Felds und die Anzeige der
Auswahlwerte haben je Sprache einen Reiter (Deutsch, English, Français, Italiano); Anzeigename und Beschreibung stehen
unter denselben Reitern untereinander. Das gilt ebenso für alle anderen übersetzbaren Texte der Administration
(Menüeinträge, Apps, Tabellenverknüpfungen, Regelmeldungen, Table-Connector). Deutsch ist beim Anzeigenamen und bei
der Bezeichnung Pflicht, die übrigen Sprachen sind freiwillig; ohne sie erscheint der deutsche Text – der graue
Platzhalter im leeren Feld erinnert daran. Der technische Name und die gespeicherten
Auswahlwerte gelten für alle Sprachen.

**Tabelle anlegen:**

1. **Neue Tabelle** → Anzeigename eingeben. Der technische Name wird vorgeschlagen
   (z. B. „Grösse in m²“ → `groesse_in_m2`) und kann **später nicht mehr geändert** werden. Technische Namen sind
   für alle Tabellen eindeutig – eigene, importierte und angebundene. Ist der Name vergeben, meldet SAFT das schon
   beim Verlassen des Felds und nennt die Tabelle, z. B. „Der Name „personen“ ist bereits vergeben: angebundene
   Tabelle „Personen“ (Verbindung Forschung).“ Trägt eine andere Tabelle dieselbe **Bezeichnung**, erscheint nur ein
   Hinweis – erlaubt, aber in Menüs und Auswahllisten schwer zu unterscheiden. Dasselbe gilt beim Import und im
   Table-Connector.
2. Optional **Startfelder** anlegen und unter **„Menüeintrag unter“** die Gruppe im Menü wählen. Vorbelegt ist
   „Daten“; angeboten werden alle Gruppen, Untergruppen eingerückt mit ihrem Pfad (z. B. „Daten › Forschung“).
   „Kein Menüeintrag“ legt keinen an.
3. Speichern – die Tabelle ist sofort nutzbar. Für sie entstehen automatisch die **Datenrechte**
   (Anzeigen/Anlegen/Bearbeiten/Löschen) in der Rollenverwaltung.

**Export erlauben:** Dieser Schalter in den Stammdaten der Tabelle gibt den Export frei (siehe
[Anwenderhandbuch 4.7](USER_GUIDE.de.md#47-daten-exportieren)). Er ist zunächst aus. Auch Super-Admins sehen „Exportieren“ erst, wenn er an ist;
alle anderen brauchen zusätzlich das Recht **Exportieren** in ihrer Rolle. Wer exportieren darf, sieht in der Liste auch
die Häkchen zum Auswählen und **„Auswahl exportieren“** für die ausgewählten Datensätze, auch ohne das Recht
**Bearbeiten**.

**Import erlauben:** Dieser Schalter gibt den Datenimport frei – neue Datensätze aus einer Excel- oder CSV-Datei, etwa
aus einer heruntergeladenen Vorlage (siehe [Anwenderhandbuch 4.8](USER_GUIDE.de.md#48-daten-importieren)). Er ist
zunächst aus. Dann erscheint „Importieren“ in der Liste für Rollen mit den Rechten **Anlegen** und **Importieren**.
Vorhandene Datensätze ändert der Import nie; die Prüfung entspricht dem Erfassen von Hand, und es gilt alles oder
nichts – auch bei Abbruch oder Fehler mitten im Einspielen werden angelegte Datensätze zurückgenommen. Der Import läuft
als [Arbeit](#arbeiten) in zwei Phasen (prüfen, einspielen); der Assistent prüft bis 2'000 Zeilen schon im Dialog
(`APP_DATA_IMPORT_CHECK_ROWS`). Höchstens 100'000 Zeilen je Datei (`APP_DATA_IMPORT_MAX_RECORD_ROWS`, `0` = ohne
Grenze). Für angebundene Tabellen des Table-Connectors gibt es den Import nicht.

**Sammeländerung erlauben:** Dieser Schalter gibt die Sammeländerung frei – mehrere ausgewählte Datensätze auf einmal
ändern (siehe [Anwenderhandbuch 4.11](USER_GUIDE.de.md#411-mehrere-datensätze-ändern-sammeländerung)). Er ist zunächst
**an**; „Ändern …“ erscheint für Rollen mit dem Recht **Bearbeiten**. Schalten Sie ihn bei Tabellen aus, deren Datensätze
nur einzeln geändert werden sollen (z. B. versendete Rechnungen). Eine Sammeländerung prüft jeden Datensatz wie das
Bearbeiten von Hand, samt Prüfregeln und Plugins, und es gilt alles oder nichts. Sie läuft als [Arbeit](#arbeiten),
höchstens 5'000 Datensätze je Sammeländerung (`APP_DATA_BULK_MAX`, `0` = ohne Grenze); im Verlauf steht
„(Sammeländerung)“. Neben *setzen* und *leeren* gibt es *rechnen* (Zahl, Datum), *ersetzen* (Text) und *Formel* (Zahl,
Ja/Nein, in der Formelsprache der berechneten Felder, eine Division durch 0 ist dort ein Fehler). Nicht änderbar sind
Nummernkreise, berechnete Felder und Dateien; eindeutige Felder lassen sich nicht setzen, wohl aber leeren, ersetzen
oder rechnen (doppelte Ergebnisse meldet die Prüfung). Für angebundene Tabellen gibt es die Sammeländerung nicht. **Rückgängig:** Jede Sammeländerung, auch Sammel-Löschen und -Wiederherstellen, steht unter „Letzte Sammeländerungen“ in der Datenansicht und lässt sich zurücknehmen; die alten Werte kommen aus dem Änderungsprotokoll. Eigene Sammeländerungen nimmt zurück, wer das Recht *Bearbeiten* (bzw. *Löschen*) hat, fremde nur, wer zusätzlich das **Änderungsprotokoll** sehen darf (`activity_log.view`; der Super-Admin immer). Die Aufgabe **Änderungsprotokoll kürzen** löscht mit den Einträgen auch ältere Sammeländerungen aus der Liste; danach ist keine Rücknahme mehr möglich. Ist das Änderungsprotokoll ausgeschaltet (`ACTIVITYLOG_ENABLED=false`), gibt es nichts zurückzunehmen.

**Personenbezogen:** Schalten Sie ihn ein, wenn die Datensätze der Tabelle Personen beschreiben (Schüler, Mitglieder,
Kunden, Mitarbeitende: Namen, Adressen, E-Mail, Geburtsdatum). Er wirkt auf die KI-Assistenten: Bei einer
personenbezogenen Tabelle sieht das KI-Modell kleine Anzahlen nur als „weniger als …“ und weder Summe und Durchschnitt noch kleinste oder
grösste Werte ihrer Felder, auch wenn nur die Bedingung einer Frage die Tabelle liest (siehe
[Assistent · Daten](#assistent--daten)). Eine neue Tabelle mit einem Feld vom Typ **Benutzer** ist vorbelegt; fügen Sie
einer bestehenden Tabelle das erste solche Feld hinzu, schaltet SAFT den Schalter mit einem Hinweis ein. Ausschalten
können Sie ihn jederzeit. Bei angebundenen Tabellen steht derselbe Schalter im Formular der Anbindung.

**Felder bearbeiten** (Bereich *Felder*, (2)): Für jedes Feld legen Sie fest:

| Einstellung | Bedeutung |
|---|---|
| Bezeichnung / Spaltenname | Anzeige bzw. technischer Name. **Umbenennen behält die Daten.** |
| Beschreibung | Optional, je Sprache, höchstens 500 Zeichen: was das Feld fachlich bedeutet, wenn die Bezeichnung allein es nicht sagt (z. B. „Datum der Zahlung, nicht des Belegs“, die Einheit, die Bedeutung eines Status). Sie steht im Formular als Hilfetext unter dem Feld und geht an die KI-Assistenten (Hilfe, Tabellen, Auswertungen, App-Designer), in den Entwickler-Kontext und in die App-Definition. Ohne Datensätze ist sie die einzige Quelle, aus der ein Assistent einen Fachbegriff dem richtigen Feld zuordnet. |
| Typ | siehe [Anwenderhandbuch, Anhang A](USER_GUIDE.de.md#anhang-a--feldtypen) |
| Typ-Einstellungen | Länge (Text, URL), Linktext (URL, siehe unten), Stellen (Dezimalzahl), Werte (Auswahlliste), Zieltabelle, Anzeigefelder und Trennzeichen (Verknüpfung), Dateiarten, Höchstgrösse und Anzahl (Datei, siehe unten) |
| Validierung | Mindest-/Höchstlänge, Minimum/Maximum, E-Mail, URL; **Weitere Prüfungen** aus Plugins, z. B. AHV-Nummer oder IBAN (erscheint nur, wenn ein Plugin Prüfregeln für den Feldtyp anbietet; sie gelten bei der Erfassung, beim Import und über die Schnittstelle, leere Werte werden nicht geprüft). Fehlt das Plugin später oder ruht es, wird die Prüfung übersprungen und beim Feld als „nicht verfügbar“ angezeigt |
| Vorgabe beim Anlegen (Ganzzahl) | **Fortlaufend vorschlagen:** Im Dialog „Neuer Datensatz“ steht der höchste vorhandene Wert + 1 und bleibt änderbar; bleibt das Feld leer, setzt SAFT den Wert beim Speichern. Mit **Zählen je** (eine Verknüpfung, z. B. *Bestellung*) wird je Master-Datensatz gezählt: unter einer Bestellung mit zwei Positionen wird 3 vorgeschlagen; in der Liste erscheint der Vorschlag, sobald die Bestellung gewählt ist. Gelöschte Datensätze zählen nicht. |
| Vorgabe beim Anlegen (Datum, Datum und Zeit) | **Mit dem heutigen Datum vorbelegen** bzw. **Mit aktuellem Datum und Uhrzeit vorbelegen:** Im Dialog „Neuer Datensatz“ steht beim Öffnen das aktuelle Datum (bzw. Datum und Uhrzeit auf die Minute) und bleibt änderbar. Beim Bearbeiten, beim Import und über die Schnittstelle setzt SAFT nichts. Nicht zusammen mit „Übernehmen aus“. |
| Vorgabe beim Anlegen (Benutzer) | **Mit der anlegenden Person vorbelegen:** Im Dialog „Neuer Datensatz“ steht die angemeldete Person und bleibt änderbar. Bleibt das Feld leer, setzt SAFT sie beim Speichern ein – auch beim Kopieren, über Plugins und die Schnittstelle; ohne angemeldete Person (z. B. Demo-Daten) bleibt es leer. Beim Bearbeiten setzt SAFT nichts. Nicht zusammen mit „Übernehmen aus“; übernommen werden kann nur aus einem anderen Benutzer-Feld (z. B. *Betreuer* aus **Kunde → Betreuer**). |
| Übernehmen aus | Wert aus dem Master-Datensatz übernehmen, z. B. *Einzelpreis* aus **Artikel → Preis**: Sobald im Formular ein Artikel gewählt ist (oder unter einem Artikel als Detailtabelle sofort), steht sein Preis im Feld und bleibt änderbar. Beim Wechsel des Artikels folgt der Wert, solange er nicht von Hand geändert wurde; leer gespeicherte Felder füllt SAFT. Eine Kopie: Spätere Änderungen am Artikel ändern vorhandene Positionen nicht. Angeboten werden nur passende Felder (Zahl ← Zahl, Datum ← Datum, Text ← Text/Auswahl, Ja/Nein ← Ja/Nein). Ein Quellfeld lässt sich nicht löschen, solange ein Feld daraus übernimmt; Umbenennen wird nachgeführt. |
| Pflichtfeld | muss ausgefüllt werden; wird in Listen immer angezeigt |
| Eindeutig | darf nur einmal vorkommen (gelöschte Datensätze zählen nicht) |
| Durchsuchbar | wird von der Suche berücksichtigt |
| Index anlegen | beschleunigt Sortieren und Filtern bei grossen Tabellen |
| In Tabelle / Im Formular anzeigen | Voreinstellung für Listen und Formulare |

**Webadressen (Typ URL):** Das Feld nimmt nur vollständige Adressen mit `https://` oder `http://` an (Vorgabe 500
Zeichen) und zeigt sie in Listen, Details, Vorschau und Auswertungen als Link, der in einem neuen Tab öffnet. Mit
**Linktext** steht statt der Adresse ein fester Text, je Sprache eingebbar, z. B. „Ordner öffnen“; gesucht, gefiltert
und exportiert wird immer die Adresse. Abgewiesen werden Pfade auf Laufwerke und Server (`file://`, `\\server`, `C:\`),
die ein Browser nicht öffnet, andere Arten von Adressen, Leerzeichen und Adressen mit Benutzername oder Passwort.
Dieselbe Prüfung gilt beim Import, in der Sammeländerung und für Plugins. Steht in der Datenbank trotzdem ein anderer
Wert, erscheint er als Text, nie als Link. Die Prüfung **URL** eines Textfelds prüft nur das Format und zeigt keinen
Link; stellen Sie ein solches Feld dafür auf den Typ *URL* um.

**Anzeigefelder einer Verknüpfung:** Statt der gespeicherten Nummer zeigt eine Verknüpfung Felder des verknüpften
Datensatzes – eines oder mehrere, in der gewählten Reihenfolge und mit einem **Trennzeichen** (Leerzeichen, Komma,
Gedankenstrich, Punkt oder Schrägstrich) verbunden, z. B. Vorname und Nachname zu „Anna Keller“ oder Name und Ort zu
„ETH Zürich, Zürich“. Leere Felder werden übersprungen. Das gilt in Listen, Details, Vorschau, Filtern, Export und in
der Auswahlliste beim Bearbeiten; dort sucht die Eingabe in allen Anzeigefeldern. Sortiert wird nach dem ersten
Anzeigefeld. Benennen Sie ein Anzeigefeld um, folgt die Verknüpfung; solange ein Feld irgendwo als Anzeigefeld dient,
lässt es sich nicht endgültig löschen.

**Kind-Datensätze mitkopieren:** Mit dem Schalter **„Beim Kopieren des übergeordneten Datensatzes mitkopieren“** am
Verknüpfungsfeld legen Sie fest, welche Datensätze zum übergeordneten gehören, z. B. bei `bestellpositionen.bestellung_id`:
Wer eine Bestellung kopiert, kann deren Positionen mitkopieren – im Kopier-Dialog als vorgewähltes Häkchen
„Mitkopieren“, abwählbar. Haben die Positionen selbst wieder solche Kinder, kommen sie mit. Die Verknüpfung zeigt danach
auf die Kopie, andere Verknüpfungen bleiben; Dateien werden kopiert, eindeutige Felder geleert, berechnete Felder neu
gerechnet. Bei Verknüpfungen auf die eigene Tabelle (Hierarchie) und auf Tabellen anderer Apps gibt es den Schalter
nicht. Ist ein Feld einer mitkopierten Tabelle eindeutig und Pflicht, bricht das Kopieren mit einer Meldung ab; mehr als
1000 Datensätze je Kopie sind nicht möglich (`APP_DATA_COPY_MAX_RECORDS`).

**Dateifelder:** Ein Feld vom Typ **Datei** nimmt Anhänge auf. Einstellungen:

- **Erlaubte Dateien:** Bilder (JPEG, PNG, GIF, WebP), PDF, Office-Dokumente (Word, Excel, PowerPoint,
  OpenDocument), Text und CSV oder **Beliebige Dateien**. Geprüft wird der tatsächliche Inhalt, nicht nur die Endung. Eine
  bestimmte Art anzuhaken entfernt „Beliebige Dateien“ und umgekehrt. SVG-Bilder sind nicht vorgesehen (sie können Skripte
  enthalten).
- **Höchstgrösse je Datei** in MB (Vorgabe 10, höchstens 200). Liegt die Grenze des Servers (PHP) darunter, zeigt das
  Feld einen Hinweis; dann gilt die kleinere.
- **Anzahl Dateien** (Vorgabe 1, höchstens 50).

Die Dateien liegen nicht in der Datenbank, sondern im Dateispeicher des Servers (oder in S3, siehe
[Systemadministration](SYSADMIN_GUIDE.de.md#1-für-den-betrieb)); der Datensatz speichert nur Kennung und Namen.
Ersetzte oder entfernte Dateien werden beim Speichern gelöscht, ebenso beim endgültigen Löschen eines Datensatzes,
beim Löschen des Felds oder der Tabelle. Gelöschte Datensätze im Papierkorb behalten ihre Dateien (sichtbar nur mit
Löschrecht). Dateifelder sind nicht eindeutig, nicht sortierbar und haben keinen Index; sie fehlen im Datenimport,
in Auswertungen und als Quelle für „Übernehmen aus“. Der Export enthält die Dateinamen, der Verlauf zeigt, welche
Dateien hinzukamen oder entfernt wurden.

**Benutzer-Felder:** Ein Feld vom Typ **Benutzer** ordnet einen Datensatz einer Person zu, z. B. *Verantwortlich* in Aufträgen oder *Benutzer* in einer Tabelle *Lehrpersonen*. Anders als **Angelegt von** sagt es nicht, wer geschrieben hat, sondern wem der Datensatz gehört; es ist die Grundlage für spätere Rechte auf Zeilenebene. Zur Auswahl stehen die aktiven Benutzer mit einer Rolle der App der Tabelle und die angemeldete Person selbst; ein schon gespeicherter anderer Wert (andere App, inaktiv, gelöscht) bleibt mit Namen sichtbar. Hat die App keine Rollen, ist die Auswahl bis auf Sie selbst leer. Gespeichert wird die Benutzer-ID mit Index; wird ein Benutzer gelöscht, bleibt sie stehen und erscheint als „gelöschter Benutzer (#5)“ – ebenso bei *Angelegt von* und *Geändert von*. Benutzer-Felder sind nie eindeutig und nicht sortierbar, „Durchsuchbar“ sucht nach dem Namen; der Typ lässt sich nicht wechseln. Der Export enthält den Namen, der Datenimport ordnet über die E-Mail oder den eindeutigen Namen zu (nur Personen mit einer Rolle der App), Auswertungen behandeln sie wie *Angelegt von*, und in Dokumenten ergibt `{{feld}}` den Namen, `{{feld.email}}` die E-Mail. Über Plugins und die Schnittstelle muss ein geänderter Wert ein vorhandener Benutzer sein; die Rolle der App wird dort nicht verlangt. In Formeln und Regeln sind sie noch nicht verfügbar; das folgt in einer späteren Version.

**Regeln** (Abbildung unten, 1): Prüfungen über Felder hinweg beim Speichern eines Datensatzes, z. B. „Lieferdatum ≥ Bestelldatum“ oder
„Menge > 0“. Für jede Regel wählen Sie das **Feld**, den **Vergleich** und ob mit einem **anderen Feld** oder einem
**festen Wert** verglichen wird:

![Regeln](images/de/18-table-rules.png)

- Zahlen und Datumswerte erlauben alle Vergleiche (=, ≠, <, ≤, >, ≥) – eine Zahl nur mit einer Zahl, ein Datum nur mit
  einem Datum. Text, Auswahllisten und Ja/Nein lassen sich nur auf Gleichheit prüfen (= und ≠). Verknüpfungen und
  langer Text sind nicht möglich.
- **Nur prüfen, wenn beide Seiten gefüllt sind** (Vorgabe): Ein leeres Feld wird nicht geprüft. Ausgeschaltet gilt
  ein leeres Feld als Verstoss.
- **Eigene Meldung** (optional, je Sprache). Sonst erscheint beim Feld der Standardtext, z. B. „darf nicht vor
  „Bestelldatum“ liegen“.
- Die Regel gilt in allen Formularen der Tabelle (Liste, Detailtabellen, Details → Bearbeiten). Vorhandene Datensätze
  bleiben unverändert; verletzen schon welche eine neue Regel, zeigt ein Hinweis wie viele – sie werden beim nächsten
  Bearbeiten geprüft.
- Wird ein Feld umbenannt, ändern sich seine Regeln mit. Ein Feld, das eine Regel verwendet, lässt sich nicht löschen,
  und sein Typ nur in einen Typ ändern, der weiter zur Regel passt.

**App und Präfix:** Beim Anlegen wählen Sie die [App](#15-apps-fachanwendungen) der Tabelle (bei mehreren Apps
Pflicht). Hat die App ein Präfix, steht es vor dem vorgeschlagenen technischen Namen; ein Wechsel der App ersetzt es.
Verknüpfungen sind zu Tabellen derselben App möglich und zu freigegebenen Tabellen anderer Apps
([Schnittstellen](#15-apps-fachanwendungen)).

### Berechnete Felder

Ein Feld vom Typ **Berechnet** wird nicht eingegeben, sondern beim Speichern aus anderen Feldern desselben Datensatzes
oder aus den zugehörigen Kind-Datensätzen berechnet, z. B. *Betrag* aus Menge und Einzelpreis oder *Gesamtpreis* als
Summe der Beträge aller Positionen einer Bestellung. Der Wert wird gespeichert und lässt sich daher sortieren,
filtern, exportieren und in Regeln verwenden.

- **Ergebnis:** Ganzzahl oder Dezimalzahl (mit Stellen und Nachkommastellen; das Ergebnis wird darauf gerundet), **Datum**
  oder **Datum und Uhrzeit**. Ergibt die Formel ein Datum, stellt das Formular die Ergebnisart selbst auf *Datum*;
  wählen Sie danach eine unpassende, nennt die Meldung unter der Formel die richtige. Ein Feld mit Ergebnis Datum
  verhält sich in Liste, Filter, Export und Auswertung wie ein Datumsfeld. Wechselt die Ergebnisart zwischen Zahl und
  Datum, rechnet SAFT alle Werte neu.
- **Formel:** Zahlenfelder der Tabelle (per Spaltenname), Zahlen, `+ - * /` und Klammern sowie die Funktionen
  `round(x, Stellen)`, `min(a, b, …)`, `max(a, b, …)`, `abs(x)` und `coalesce(a, Ersatz)`. Beispiel:
  `round(menge * einzelpreis, 2)`. `round` rundet kaufmännisch, `roundup(x, Stellen)` auf (von 0 weg) und
  `rounddown(x, Stellen)` ab (zu 0 hin): `roundup(-2.341, 2)` = −2.35, `rounddown(-2.349, 2)` = −2.34. Auf ein Vielfaches
  rundet `roundup(betrag / 0.05) * 0.05`. Die Funktionsnamen sind in allen Sprachen gleich. Plugins können weitere
  Funktionen mitbringen, z. B. `rappen(betrag)` (Rundung auf 5 Rappen); sie stehen im Formeleditor unter
  **Funktionen aus Plugins**, die Beschreibung erscheint beim Zeigen auf den Baustein. In den Ausdrücken der Auswertungen
  gibt es sie nicht. Fehlt das Plugin später, bleibt das Ergebnis leer.
- **Felder des Haupt-Datensatzes:** Über eine Verknüpfung liest eine Formel Felder des verknüpften Datensatzes mit
  `verknüpfung.feld`; vor dem Punkt steht der Spaltenname des Verknüpfungsfelds, nicht der Name der Tabelle. Beispiele:
  im Kurs Tarif = `kursart.tarif_semester`, in der Position `round(artikel_id.preis * menge, 2)`. Anders als „Übernehmen
  aus“ ist der Wert keine Kopie: Ändert sich am Haupt-Datensatz ein Feld, das eine Formel liest, rechnet SAFT die
  Datensätze neu, die auf ihn zeigen – bis 500 sofort (mit Eintrag im Änderungsprotokoll), mehr im Hintergrund als
  Arbeit **Berechnete Felder neu berechnen**. Ist die Verknüpfung leer, ist der Wert leer
  (`coalesce(kursart.tarif_semester, 0)`). Es gibt nur eine Ebene: Für das Land des Kunden in der Auftragsposition legen
  Sie im Auftrag ein berechnetes Feld *Kundenland* = `kunde.land` an und lesen in der Position `auftrag.kundenland`; die
  Nachführung setzt sich über diese Kette fort. Nicht möglich sind Felder angebundener Tabellen, nicht freigegebene
  Felder einer anderen App und – bei einer Verknüpfung auf dieselbe Tabelle – berechnete Felder. Kreise über Tabellen
  (z. B. im Kurs `x = kursart.y` und in der Kursart `y = sum(kurse.x)`) lehnt die Prüfung ab („Kreisbezug über Tabellen:
  …“). Im Formeleditor hat jede Verknüpfung eine eigene Gruppe „Aus dem Haupt-Datensatz über …“. Wird die Verknüpfung
  oder das Feld umbenannt, ändert sich die Formel mit; Löschen und ein anderes Ziel der Verknüpfung sind gesperrt. Auch die
  Formel einer Sammeländerung liest so, dort mit dem Zeilenrecht der Person (siehe Anwenderhandbuch); in Auswertungen
  wählen Sie das Feld über die Verknüpfung (z. B. „Kursart › Tarif je Semester“). In der Bedingung eines Nummernkreises
  gibt es die Schreibweise nicht.
- **Über Kind-Datensätze** (Tabellen, die per Verknüpfung auf diese Tabelle zeigen): `sum(tabelle.feld)`,
  `avg(tabelle.feld)`, `min(tabelle.feld)`, `max(tabelle.feld)` und `count(tabelle)`, z. B. Gesamtpreis =
  `sum(bestellpositionen.betrag)`, MWST = `round(gesamtpreis * 0.081, 2)`. Gelöschte Kind-Datensätze zählen nicht;
  ohne Kind-Datensätze ergeben Summe und Anzahl 0. Zeigt eine Kind-Tabelle mit mehreren Verknüpfungen auf diese
  Tabelle, wird die gewünschte als zweiter Wert genannt: `sum(bestellpositionen.betrag, bestellung_id)`.
- **Ausdruck je Kind-Datensatz:** Statt eines Felds darf in `sum`, `avg`, `min` und `max` auch eine Rechnung mit Feldern
  der Kind-Tabelle stehen; sie wird für jeden Kind-Datensatz ausgerechnet und dann zusammengefasst, z. B.
  `sum(bestellpositionen.einzelpreis * bestellpositionen.menge)` oder
  `sum(round(bestellpositionen.menge * bestellpositionen.einzelpreis * 0.95, 2))`. Im Ausdruck stehen nur Felder dieser
  einen Kind-Tabelle (keine Felder des Master-Datensatzes, keine verschachtelten Zusammenfassungen). Ist das Ergebnis
  für einen Kind-Datensatz leer, zählt er nicht mit – mit `coalesce(…, 0)` lässt sich das steuern.
- **Bedingungen:** `if(bedingung, dann, sonst)` rechnet je nach Bedingung den einen oder den anderen Wert; ohne
  `sonst` ist das Ergebnis leer, wenn die Bedingung nicht erfüllt ist. Bedingungen vergleichen mit `=`, `<>`, `<`, `<=`,
  `>`, `>=` und lassen sich mit `and` und `or` verknüpfen. In Vergleichen sind auch Text-, Auswahl-, Datums- und
  Ja/Nein-Felder erlaubt; Text steht in einfachen Anführungszeichen (ein Anführungszeichen im Text wird verdoppelt).
  Auswahlfelder vergleichen den gespeicherten Wert, nicht die übersetzte Bezeichnung; ein Datum schreibt man
  `'2026-12-31'`. Ja/Nein-Felder zählen als 1 oder 0, also auch direkt als Bedingung: `if(bezahlt, betrag, 0)`. Beispiele: Betrag mit Vorzeichen = `if(typ = 'Ausgabe', -betrag, betrag)`, Zollkosten eines Belegs =
  `sum(if(positionen.art = 'Zoll', positionen.betrag, 0))`, Anzahl Positionen über 10 Stück =
  `sum(positionen.menge > 10)` (ein Vergleich ergibt 1 oder 0). Ist eine Seite eines Vergleichs leer, ist er nicht
  erfüllt – auch bei `<>`. **Text unscharf vergleichen:** `contains(feld, 'teil')`, `startswith(feld, 'anfang')` und
  `endswith(feld, 'ende')` prüfen ohne Gross-/Kleinschreibung, ob der Text den Teil enthält bzw. damit beginnt oder
  endet, und ergeben ebenfalls 1 oder 0, z. B. `sum(contains(positionen.bezeichnung, 'gitarre'))`. Werte in Funktionen dürfen auch mit `;` getrennt werden; SAFT schreibt sie mit Komma. In den
  Ausdrücken der Auswertungen gibt es `if()` (noch) nicht.
- **Datum:** `days_between(a, b)` zählt die Kalendertage von a bis b (negativ, wenn b früher ist, am selben Tag 0);
  bei Datum und Uhrzeit zählt nur das Datum, Sommer- und Winterzeit spielen keine Rolle. a und b sind Datums- oder
  Datum-und-Uhrzeit-Felder oder ein Stichtag `'2026-12-31'`, z. B. Dauer = `days_between(beginn, ende) + 1` oder
  Einsatztage = `sum(days_between(einsaetze.von, einsaetze.bis) + 1)`. Ist ein Datum leer, ist das Ergebnis leer.
  **`add_days(datum, n)`** zählt n Tage dazu (n darf negativ sein, Bruchteile werden gerundet, eine Uhrzeit bleibt),
  z. B. Fällig am = `add_days(rechnungsdatum, 30)` mit Ergebnis *Datum*; `beginn + 5` ist ein Fehler mit dem Hinweis auf
  `add_days`. **`min(tabelle.datum)`** und **`max(tabelle.datum)`** liefern das erste bzw. letzte Datum der
  Kind-Datensätze, z. B. Erste Lektion = `min(lektionen.datum)` oder Kursdauer in Tagen =
  `days_between(min(lektionen.datum), max(lektionen.datum)) + 1`. `min`, `max` und `coalesce` nehmen nur Zahlen oder nur
  Daten, z. B. `coalesce(ende, '2099-12-31')`. **`today()`** und **`now()`** (Datum und Uhrzeit jetzt) gibt es in
  berechneten Feldern und in der Bedingung eines Nummernkreises nicht: Der Wert wird beim Speichern festgehalten und stimmte ab dem nächsten Tag nicht
  mehr. Für „überfällig“ oder „fällig in 14 Tagen“ nehmen Sie eine berechnete Spalte einer Auswertung
  ([Anwenderhandbuch 4.9](USER_GUIDE.de.md#49-auswertungen)) oder einmalig die Sammeländerung.
- **Formeleditor:** Die Formel steht kompakt im Formular; **Editor** über dem Feld öffnet einen Dialog mit Platz.
  Links stehen die Bausteine mit einer Suche: die Felder der Tabelle (z. B. „Menge (menge)“ mit Datentyp), je
  Verknüpfung „Aus dem Haupt-Datensatz über …“ und je Kind-Tabelle `count(tabelle)` mit deren Feldern (`tabelle.feld`) –
  diese Gruppen sind anfangs zugeklappt –, darunter offen **Rechenzeichen und Vergleiche** und **Funktionen**, ganz unten
  die **Funktionen aus Plugins**. Ein Klick fügt den Baustein an der Schreibmarke ein. Zahlenfelder dienen zum Rechnen,
  Text-, Auswahl-, Datums- und Ja/Nein-Felder für Vergleiche. Zeigt die Maus auf einen Baustein, erklärt der Kasten
  **Erklärung** rechts Syntax und Beispiel bzw. Datentyp (bei Auswahlfeldern die gespeicherten Werte). Rechts steht die
  Formel, darunter laufend die Prüfung mit dem Ergebnistyp und zugeklappt die „Hilfe zu den Formeln“ Satz für Satz.
  Angeboten werden nur Funktionen, die hier erlaubt sind (`today()` und `now()` z. B. nicht). Denselben Editor gibt es
  bei „Vergeben, wenn“, bei den Zeilenrechten und in den Auswertungen, jeweils mit den Bausteinen der Stelle. **Übernehmen** setzt die
  Formel ins Formular, die Ergebnisart passt sich an. Ergebnis, Stellen und Nachkommastellen stehen oben in einer Zeile.
  Beim Anlegen einer neuen Tabelle erscheinen nur die Felder, die im Formular weiter oben stehen.
- **KI-Hilfe im Formeleditor:** Mit dem Recht *KI-Assistent: Formeln* steht über der Formel die Zeile „Beschreiben
  Sie, was die Formel tun soll“ mit **Vorschlagen**, darunter **Formel erklären**; sie gilt in jedem Formeleditor
  (berechnetes Feld, „Vergeben, wenn“, Zeilenrechte, Auswertungen, Sammeländerung, Läufe, Regeln). Einzelheiten in
  [KI-Funktionen](#13-ki-funktionen).
- **Prüfung:** Schon während der Eingabe meldet SAFT Fehler mit der Stelle (z. B. „Zeichen 9: Unbekanntes Feld
  „preis““) oder bestätigt, wovon das Ergebnis abhängt. Kreisbezüge werden abgelehnt; die Meldung nennt die Formeln der
  beteiligten Felder, z. B. „Kreisbezug: mwst → einkaufspreis → mwst. Die Formeln: mwst = …; einkaufspreis = …“.
- **Leere Werte:** Ist ein verwendetes Feld leer, ist das Ergebnis leer – ausser mit `coalesce(feld, 0)`. Eine Division
  durch 0 ergibt ebenfalls leer. Gerechnet wird exakt (keine Rundungsfehler bei Geldbeträgen).
- **Wann gerechnet wird:** beim Anlegen eines berechneten Felds für alle vorhandenen Datensätze; beim Anlegen (auch per
  Import) und Ändern eines Datensatzes (die neuen Werte stehen im Änderungsprotokoll);
  beim Anlegen, Ändern, Löschen oder Wiederherstellen eines Kind-Datensatzes für seinen Master-Datensatz – beim
  Wechsel der Bestellung für die alte und die neue – und weiter nach oben (z. B. Umsatz eines Kunden als Summe seiner
  Bestellungen); nach dem Ändern einer Formel für alle Datensätze der Tabelle und der darüberliegenden; und mit `php artisan computed:recompute`, wenn Daten an
  SAFT vorbei geändert wurden.
- Im Formular wird ein berechnetes Feld nur angezeigt („wird beim Speichern berechnet“). Regeln, die ein berechnetes
  Feld prüfen, greifen deshalb erst beim nächsten Bearbeiten.
- Wird ein verwendetes Feld umbenannt (auch in einer Kind-Tabelle), ändert sich die Formel mit; Löschen und ein Wechsel
  auf einen Nicht-Zahlentyp sind gesperrt, solange eine Formel das Feld verwendet. Eine Kind-Tabelle, über die summiert
  wird, lässt sich nicht löschen.
- Die Demo-Daten enthalten *Betrag* (Bestellpositionen) sowie *Gesamtpreis* und *MWST 8,1 %* (Bestellungen).

**Details (Master-Detail)** (1): Hier wählen Sie, welche verknüpften Tabellen unter einem ausgewählten
Datensatz erscheinen (siehe [Anwenderhandbuch 4.3](USER_GUIDE.de.md#43-verknüpfte-tabellen-die-master-detail-ansicht)). Angeboten werden alle
Verknüpfungsfelder anderer Tabellen, die auf diese Tabelle zeigen. Gibt es mehrere Verknüpfungen aus derselben
Tabelle (z. B. „Kunde“ und „Rechnung an“), sind sie einzeln wählbar.

**Weitere Schaltflächen:** *Daten öffnen* (zur Datenansicht), *Menüeintrag anlegen* und *Muster einschalten*. Die
zweite fragt nach der Gruppe und legt auch einen weiteren Eintrag an, wenn die Tabelle an einer zweiten Stelle im Menü
erscheinen soll; die dritte macht aus einem mitgelieferten Muster einen Workflow für diese Tabelle (siehe
[Mitgelieferte Muster](#mitgelieferte-muster)).

**Was geht – und was nicht:**

| Änderung | Regel |
|---|---|
| Feld umbenennen | jederzeit, Daten bleiben erhalten; Regeln, Läufe und Prozesse führt SAFT nach (siehe [Verwendet in](#verwendet-in)) |
| Typ ändern | verlustfrei jederzeit (z. B. Ganzzahl → Dezimalzahl, Text → mehrzeiliger Text, Datum → Datum und Uhrzeit); mehrzeiliger → einzeiliger Text, wenn alle Werte in die Länge passen; sonst nur, wenn die Spalte leer ist |
| Typ ändern zu oder von Nummernkreis | von Text, mehrzeiligem Text, Ganzzahl und Auswahl auch mit Werten, wenn sie eindeutig sind; zurück zu Text immer; sonst nur, wenn das Feld in keinem Datensatz einen Wert hat (auch nicht im Papierkorb); siehe [Nummernkreise](#nummernkreise) |
| Typ ändern zu URL | von Text, wenn alle Werte vollständige Webadressen sind und in die Länge passen; sonst nennt die Meldung die Anzahl und die ersten betroffenen Datensätze. Geprüft werden nur nicht gelöschte Datensätze. Zurück zu Text immer, wenn die Länge reicht |
| Typ ändern zu oder von Benutzer | nie, auch nicht bei leerer Spalte; legen Sie ein neues Feld an |
| Textlänge | vergrössern jederzeit, verkleinern nur, wenn alle vorhandenen Werte in die neue Länge passen (sonst nennt die Meldung, wie viele zu lang sind) |
| „Eindeutig“ einschalten | nur, wenn die vorhandenen Daten keine Duplikate enthalten |
| Wert aus einer Auswahlliste entfernen | jederzeit; ist der Wert in Gebrauch, erscheint eine Warnung mit der Anzahl der Datensätze. Sie behalten ihren Wert, beim nächsten Bearbeiten muss aber ein gültiger gewählt werden. |
| Feld löschen | erst **deaktivieren**, dann „Endgültig löschen“ mit Eingabe des Spaltennamens |
| Tabelle löschen | erst **deaktivieren**, dann „Endgültig löschen“ mit Eingabe des Tabellennamens; nicht möglich, solange andere Tabellen darauf verweisen |
| Verknüpfung | nur zu anderen Tabellen des Table-Designers, nie zu Systemtabellen |

> **Deaktivieren statt löschen:** Ein deaktiviertes Feld oder eine deaktivierte Tabelle ist für Benutzer
> unsichtbar, die Daten bleiben aber vollständig erhalten. Ein Feld holen Sie mit „Aktivieren“ ohne Rückfrage zurück. Endgültiges Löschen kann nicht rückgängig gemacht werden.
>
> **Feldliste:** Die Aktionen stehen als Symbole mit Tooltip in der Zeile – Bearbeiten, **Verlauf** (Uhr: wer wann
> was am Feld geändert hat), Ein-/Ausblenden und Löschen. Das Auge zeigt den Zustand: offen bei aktivem, durchgestrichen
> bei deaktiviertem Feld. Braucht ein Plugin das Feld oder nutzt eine andere App es über die Schnittstelle, ist das
> Symbol gesperrt (blass); der Tooltip nennt den Grund. Wie hier zeigen alle Listen der Administration ihre
> Zeilenaktionen als Symbole mit Tooltip; **Anzeigen** ist die Lupe.

Unter **Physische Tabelle** sehen Sie den Speicherort, die Anzahl Datensätze und eventuelle Abweichungen
zwischen Einstellungen und Datenbank.

### Nummernkreise

Ein Feld vom Typ **Nummernkreis** bekommt seine Nummer von SAFT, z. B. Rechnungs-, Bestell- oder Vertragsnummern wie
`R-2026-0042`. Die Nummer wird beim Anlegen eines Datensatzes vergeben, kommt nie doppelt vor (auch wenn mehrere
Personen gleichzeitig anlegen), wird nach dem Löschen nicht wieder vergeben und lässt sich danach nicht mehr ändern –
weder im Formular noch über Import, Plugins oder Schnittstellen.

- **Muster:** fester Text (Buchstaben, Ziffern, Leerzeichen und `- / . _`) und Platzhalter: `{YYYY}` bzw. `{YY}` für
  das Jahr, `{MM}` für den Monat und genau eine laufende Nummer, `{0000}` mit so vielen Stellen wie Nullen oder `{#}`
  ohne führende Nullen. Mit **Baustein einfügen** hängen Sie einen Platzhalter an. Wird die laufende Nummer länger als
  ihre Stellen, wird sie nicht abgeschnitten (`R-2026-10000`). Höchstens 50 Zeichen.
- **Neubeginn:** nie, jährlich oder monatlich. Jährlich braucht ein Jahr im Muster, monatlich Jahr und Monat – sonst
  entstünden doppelte Nummern.
- **Geschäftsjahr beginnt im** (nur jährlich): z. B. Juli; dann gehört der März 2027 noch zum Geschäftsjahr 2026, und
  `{YYYY}` zeigt 2026.
- **Bezugsdatum:** bestimmt Jahr und Monat in der Nummer und den Neubeginn. Leer gilt das Anlegedatum; wählbar sind
  aktive Pflichtfelder vom Typ Datum, z. B. das Rechnungsdatum. Ein solches Feld bleibt dann ein Pflichtfeld vom Typ
  Datum; Umbenennen wird nachgeführt.
- **Startwert:** erste Nummer je Zeitraum (Vorgabe 1), z. B. 1000.
- Unter den Einstellungen steht die **nächste Nummer**, bei einem ungültigen Muster der Grund.

Ein Nummernkreis ist immer eindeutig und nie Pflicht. Im Formular steht vor dem ersten Speichern „wird beim Speichern
vergeben“. Abgebrochenes Speichern hinterlässt keine Lücke; ein endgültig gelöschter Datensatz schon (sie ist im
Änderungsprotokoll nachvollziehbar). Eine **Kopie** bekommt eine neue Nummer (mit „Vergeben, wenn“ erst, wenn die Bedingung für die Kopie zutrifft). Beim **Import** werden fehlende Nummern
vergeben; mitgebrachte (z. B. aus einem Altsystem) werden übernommen, wenn sie eindeutig sind, und passen sie zum Muster,
zählt SAFT danach weiter. Die [App-Definition](#15-apps-fachanwendungen) enthält die Einstellungen, nicht die
Zählerstände: Eine neue Installation beginnt beim Startwert; ein geändertes Muster beim Aktualisieren gilt als heikel.
„App-Daten zurücksetzen“ setzt auch die Zähler zurück. Ändern Sie Muster, Neubeginn oder Geschäftsjahr, setzt SAFT
den Zähler je Zeitraum mindestens auf die höchste vorhandene Nummer, die zum neuen Muster passt; die Vorschau rechnet
schon vor dem Speichern damit.

#### Vergabe erst bei einer Bedingung

Unter **Vergeben, wenn** steht eine Bedingung in der Formelsprache, z. B. `status <> 'entwurf'` oder `definitiv` (ein
Ja/Nein-Feld). Dann bleibt das Feld beim Anlegen leer, und SAFT vergibt die Nummer beim **ersten Speichern, bei dem die
Bedingung zutrifft** – auch beim Ändern eines bestehenden Datensatzes. Danach ist die Nummer fest, auch wenn die
Bedingung später nicht mehr zutrifft. So bekommen Entwürfe keine Nummer, und verworfene Entwürfe hinterlassen keine
Lücken. Leer heisst: beim Anlegen vergeben.

- **Formeleditor und Prüfung** wie bei einem berechneten Feld: **Editor** über dem Feld bietet die Felder (bei
  Auswahlfeldern stehen die gespeicherten Werte in der Erklärung), Zeichen und Funktionen als Bausteine an; Fehler
  erscheinen beim Tippen, sonst „Bedingung in Ordnung – hängt ab von: …“. Die **Hilfe zur Bedingung** im Editor fasst
  die Regeln zusammen.
- Die Bedingung liest nur Felder desselben Datensatzes, **keine berechneten Felder** und **keine Summen** über andere
  Tabellen: Sie wird vor den Formeln geprüft. Werte, die ein Plugin beim Speichern setzt, sieht sie schon.
- **Bezugsdatum** ist der Zeitpunkt der Vergabe bzw. das gewählte Datumsfeld in diesem Moment.
- Im Formular steht bis dahin „wird vergeben, wenn …“ mit der Bedingung.
- **Jetzt nummerieren** vergibt nur Nummern, wo die Bedingung zutrifft; die übrigen bleiben leer und werden im Ergebnis
  gezählt.
- Beim **Import** werden mitgebrachte Nummern übernommen, ohne die Bedingung zu prüfen; fehlende werden nur vergeben, wo
  sie zutrifft. Eine **Kopie** prüft die Bedingung mit ihren eigenen Werten – kopierter Status *Versendet* heisst also
  sofort eine Nummer.
- Felder, die die Bedingung verwendet, bleiben aktiv und lassen sich nicht in ein Dateifeld ändern; Umbenennen wird
  nachgeführt.

#### Eigener Zähler je Gruppe

Sollen z. B. Einnahmen und Ausgaben oder Rechnungen und Gutschriften je eigene Nummern bekommen (`V-2026-001`,
`E-2026-001`), wählen Sie unter **Gruppe** ein Auswahlfeld der Tabelle, z. B. die Belegart. Jede Wahl zählt dann für
sich, und im Muster steht der Platzhalter `{GROUP}`, z. B. `{GROUP}-{YYYY}-{000}`.

- **Kurzzeichen für {GROUP}:** Je Wahl steht in der Tabelle darunter das Kurzzeichen, das in die Nummer kommt, z. B.
  `V` für *Einnahme*. Beim Wählen der Gruppe ist es mit dem gespeicherten Wert der Wahl vorbelegt. Erlaubt sind 1 bis
  10 Zeichen aus Buchstaben, Ziffern und `- / . _`; Werte mit Umlauten oder Leerzeichen bleiben leer und brauchen ein
  Kurzzeichen. Wahlen mit demselben Kurzzeichen teilen sich einen Zähler.
- **Muster:** Mit Gruppe muss `{GROUP}` genau einmal im Muster stehen, ohne Gruppe darf es nicht vorkommen – sonst
  entstünden doppelte Nummern. Die **nächste Nummer** steht je Kurzzeichen da, z. B. „V-2026-003 (Einnahme) ·
  E-2026-004 (Ausgabe)“.
- **Wählbar** sind aktive Pflichtfelder vom Typ Auswahl. Das Feld bleibt das dann: Es lässt sich nicht deaktivieren,
  nicht zu einem anderen Typ ändern und nicht als freiwillig markieren; Umbenennen wird nachgeführt.
- **Neue Wahlen** im Gruppenfeld bekommen ihren Wert als Kurzzeichen. Ist der Wert keines (z. B. *Rückerstattung*),
  hinterlegen Sie zuerst im Nummernkreis ein Kurzzeichen dafür. **Entfernte Wahlen** behalten ihr Kurzzeichen, damit
  alte Nummern erkannt werden.
- **Gruppe zum Zeitpunkt der Vergabe:** Ändert sich die Belegart eines Datensatzes später, bleibt seine Nummer. Mit
  „Vergeben, wenn“ zählt die Gruppe beim Speichern, bei dem die Nummer vergeben wird.
- **Kurzzeichen ändern:** Vorhandene Nummern bleiben; neue zählen unter dem neuen Kurzzeichen und schliessen an
  vorhandene Nummern mit diesem Kurzzeichen an. Beim Aktualisieren einer App gilt das als heikel.
- **Import, Umstellen und Jetzt nummerieren** erkennen die Gruppe an der Nummer: Eine importierte `E-2026-012` hebt den
  Zähler von `E` für 2026.

#### Bestehende Felder umstellen

Ein Feld vom Typ Text, mehrzeiliger Text, Ganzzahl oder Auswahl lässt sich auch mit Werten auf „Nummernkreis“
umstellen, z. B. eine Rechnungsnummer, die bisher von Hand erfasst wurde. Wählen Sie beim Bearbeiten des Felds den Typ
**Nummernkreis** und das Muster. Unter der nächsten Nummer zeigt SAFT, was mit den vorhandenen Werten geschieht:

- wie viele Werte es gibt und wie viele zum Muster passen,
- die höchste laufende Nummer je Zeitraum: Neue Nummern schliessen daran an,
- die ersten Werte, die nicht passen: Sie bleiben unverändert, z. B. eine alte Nummer mit drei Stellen bei einem Muster
  mit vier. Passen Sie die Stellen im Muster an, wenn die alten Nummern dazugehören sollen,
- wie viele Datensätze keinen Wert haben.

Die vorhandenen Werte müssen eindeutig sein (Datensätze im Papierkorb zählen nicht); sonst nennt das Muster die
doppelten Werte, und Speichern geht nicht. Ganzzahlen werden nach dem Muster aufgefüllt, wenn es nur aus der laufenden
Nummer besteht (`42` wird bei `{0000}` zu `0042`); sonst bleiben sie, wie sie sind. Werte mit mehr als 60 Zeichen
lassen kein Umstellen zu.

Datensätze ohne Wert behalten ihn, bis Sie **Leere Werte jetzt nummerieren** einschalten oder später in der Feldliste
**Jetzt nummerieren** (Symbol #) wählen. SAFT vergibt die Nummern dann in der Reihenfolge des Bezugsdatums, dann des
Anlegedatums; ohne Bezugsdatum gilt das Anlegedatum des Datensatzes auch für Jahr und Monat. Datensätze im Papierkorb
und solche ohne Bezugsdatum bleiben leer. Bei vielen Datensätzen läuft das als Arbeit im Hintergrund weiter (siehe
[Arbeiten](#arbeiten)). Jede Vergabe steht im Änderungsprotokoll des Datensatzes, mit einer gemeinsamen Kennung für den
ganzen Lauf.

Zurück zu Text (ein- oder mehrzeilig) geht immer: Die Nummern bleiben als Text, die Zählerstände entfallen. Für
Positionsnummern, die änderbar bleiben sollen, gibt es weiterhin **Fortlaufend vorschlagen** bei Ganzzahlen.

#### Zählerstand ansehen und setzen

Beim Bearbeiten eines Nummernkreises stehen unter der nächsten Nummer die **Zählerstände** je Zeitraum: die zuletzt
vergebene laufende Nummer und die höchste vorhandene. Mit **Zählerstand setzen** geben Sie für einen Zeitraum (z. B.
`2027`, monatlich `2027-01`, ohne Neubeginn `-`) die letzte vergebene Nummer an; die nächste ist um eins höher.

- **Erhöhen** geht jederzeit, z. B. „Rechnungen 2027 beginnen bei 1000“: Zählerstand 999.
- **Senken** geht nur, wenn keine vorhandene Nummer des Zeitraums höher ist (auch im Papierkorb), und nur mit
  Bestätigung.

Mit einer [Gruppe](#eigener-zähler-je-gruppe) stehen die Zählerstände je Kurzzeichen und Zeitraum da (z. B.
`E · 2026`), und **Zählerstand setzen** fragt zusätzlich nach der Gruppe.

Jede Änderung steht im Verlauf des Felds (Uhr-Symbol in der Feldliste).

#### Nummern migrieren

Beim Wechsel aus einem anderen System gibt es drei Wege:

| Alte Nummern | Weg | Ergebnis |
|---|---|---|
| passen zum Muster | direkt ins Nummernkreis-Feld importieren | Nummern bleiben, SAFT zählt nach der höchsten weiter |
| haben ein anderes Format | ebenfalls direkt importieren | alte Nummern bleiben, neue folgen dem Muster; für bereits versandte Belege meist richtig, denn die Nummer auf dem Papier muss die in SAFT sein |
| taugen nicht oder sind nicht eindeutig | alte Nummer als Referenz in ein eigenes Textfeld, Nummernkreis-Feld leer lassen | neue Nummern für alle Datensätze – bei versandten Belegen heikel |

Beim dritten Weg vergibt der Import die Nummern sofort in der Reihenfolge der Datei. Soll die Reihenfolge dem Datum
folgen, sortieren Sie die Datei vorher nach Datum oder importieren in ein Textfeld und stellen es danach auf
„Nummernkreis“ um, mit **Leere Werte jetzt nummerieren** (siehe [Bestehende Felder umstellen](#bestehende-felder-umstellen)).

### Verwendet in

Der Reiter **Verwendet in** (neben *Felder* und *Änderungsprotokoll*) zeigt, wo die Tabelle vorkommt; die Zahl am
Reiter nennt die Anzahl. Er dient nur der Information, z. B. vor dem Umbenennen oder Löschen:

| Bereich | Was erscheint |
|---|---|
| Plugin | Plugins, die die Tabelle brauchen, Änderungen daran prüfen oder Knöpfe in ihrer Datenansicht zeigen |
| Auswertung | Auswertungen mit der Tabelle als Grundtabelle oder über eine Verknüpfung |
| Verknüpfung (Auswertung) | Verknüpfungen zwischen Auswertungen mit der Tabelle als Quelle oder Ziel |
| Menü | Menüeinträge, die die Datenansicht öffnen (mit Pfad im Menü) |
| Regel, Lauf, Prozess | Regeln, Läufe und Prozesse der App, die die Tabelle oder Felder davon nennen, mit Art, Version (aktuelle, neuerer Entwurf, ältere mit offenen Instanzen), „persönlich“ bzw. „inaktiv“ und den genutzten Feldern; dazu offene Prozesse des Assistenten |
| Verknüpfung | Felder anderer Tabellen, die auf diese Tabelle verweisen |
| Formel | berechnete Felder anderer Tabellen, die über diese Tabelle zusammenfassen, z. B. `sum(bestellungen.betrag)` |
| Übernahme | Felder anderer Tabellen, die einen Wert aus dieser Tabelle übernehmen |
| Rolle | Rollen mit Datenrechten auf die Tabelle, mit den Rechten |
| Geplante Aufgabe | Aufgaben „Datenstand aktualisieren“ für die Tabelle |

Der Name ist ein Link, wenn Sie die Seite dazu öffnen dürfen; der Filter **Bereich** schränkt die Liste ein.

**Regeln, Läufe und Prozesse** nennen Felder beim Namen. Benennen Sie ein Feld um, schreibt SAFT den neuen Namen in
ihre Definitionen: in der aktuellen Version, in einem neueren Entwurf, in älteren Versionen mit offenen Instanzen und
in offenen Prozessen des Assistenten. Es entsteht keine neue Version, die Freigabe bleibt gültig, und wartende
Instanzen laufen mit dem neuen Namen weiter; die Änderung steht im Änderungsprotokoll der Version. Gleichnamige Felder
anderer Tabellen und Parameter mit demselben Namen bleiben unberührt. Formeln schreibt SAFT dabei neu aus; die
Schreibweise kann sich ändern, der Inhalt nicht. Ginge eine Definition dabei kaputt, bleibt sie unverändert und
verliert wie bei anderen Änderungen am Datenmodell ihre Freigabe ([Kapitel 17](#17-läufe-automatisierung)).

### Tabelle oder Feld endgültig löschen

Endgültiges Löschen entfernt die Spalte bzw. Tabelle **samt Daten** aus der Datenbank. Damit das nicht
versehentlich geschieht, geht es in zwei Schritten; der Knopf **„Endgültig löschen“** ist bis dahin zu sehen,
aber gesperrt (der Hinweis erscheint beim Darüberfahren):

| | Tabelle | Feld |
|---|---|---|
| 1. Deaktivieren | Tabelle bearbeiten, Schalter **„Aktiv“** aus, **Speichern** | in der Feldliste **„Deaktivieren“** |
| 2. Löschen | oben **„Endgültig löschen“** | in der Zeile das **Papierkorb-Symbol** („Endgültig löschen“) |
| 3. Bestätigen | technischen Tabellennamen eingeben | Spaltennamen eingeben |

Beim Löschen einer Tabelle entfernt SAFT auch ihre Datenrechte und Menüeinträge; das Änderungsprotokoll bleibt
erhalten. Nötig ist das Recht **Table-Designer: löschen**. Verweist eine andere Tabelle über ein
Verknüpfungsfeld auf die Tabelle, nennt die Meldung dieses Feld – es muss zuerst entfernt werden. Wird die Tabelle
anderswo verwendet (Auswertungen, Menüs, Rollen …), zeigt der Dialog eine Warnung mit der Anzahl je Bereich; das Löschen
bleibt möglich, Einzelheiten stehen im Reiter **Verwendet in**. Ausnahme sind Regeln, Läufe und Prozesse: Nutzt die
aktuelle Version einer Definition für alle die Tabelle oder das Feld, lehnt SAFT das Löschen ab und nennt sie, auch
wenn sie inzwischen ihre Freigabe verloren hat; ebenso bei Versionen mit offenen Instanzen. Nennen nur ein Entwurf,
eine bewusst deaktivierte oder eine persönliche Definition das Feld, warnt der Dialog und das Löschen geht. Enthält die Tabelle bzw. das Feld Dateien (Typ
*Datei*), nennt der Dialog ihre Anzahl und Grösse; sie werden mitgelöscht, auch die von Datensätzen im Papierkorb.

### Tabelle aus Datei importieren

**Table-Designer → Importieren** legt aus einer CSV- oder Excel-Datei eine neue Tabelle an und übernimmt die Daten.
Nötig ist das Recht **Table-Designer: importieren**. Der Assistent hat vier Schritte:

1. **Datei:** CSV (`.csv`, `.txt`, `.tsv`) oder Excel (`.xlsx`), höchstens 20 MB bzw. 50'000 Datenzeilen. Bei
   Excel-Dateien mit mehreren Blättern wählen Sie das Blatt. SAFT prüft die Datei; hat sie Fehler, bleibt der
   Assistent hier stehen und zeigt **alle** gefundenen Probleme mit Zeile und Spalte.
2. **Prüfung:** Zusammenfassung (Zeilen, Spalten, bei CSV Trennzeichen und Zeichensatz) und Hinweise, z. B. auf
   eine vermutete Summenzeile.
3. **Spalten:** je Spalte „Übernehmen“, Feldname, Bezeichnung und Typ. Zur Wahl stehen nur Typen, die zu den
   Daten passen (Text geht immer).
4. **Tabelle und Menü:** Bezeichnung, technischer Tabellenname und die Menügruppe für den Eintrag der Tabelle.

**Eine importierbare Liste** hat die Spaltentitel in Zeile 1 und darunter nur Datenzeilen:

| Erlaubt | Führt zum Abbruch |
|---|---|
| Titel mit Leer- und Sonderzeichen („Kunden-Nr.“, „Strasse“) | Spalte ohne Titel, doppelte Titel |
| leere Zellen | Titel oder Leerzeile über der Liste, Leerzeilen mitten in der Liste |
| Leerzeilen am Ende | Werte in Spalten ohne Titel, CSV-Zeilen mit abweichender Spaltenzahl |
| Formeln (es zählt das gespeicherte Ergebnis) | verbundene Zellen, Fehlerzellen wie `#DIV/0!` |

**Feldnamen** entstehen aus den Titeln: „Strasse & Nr.“ → `strasse_nr`, „2024“ → `f_2024`. Der Titel selbst wird
die Bezeichnung. Systemnamen und reservierte Wörter („ID“, „Order“) erhalten die Endung `_import`. Ergeben zwei
Titel denselben Namen („Kunden Nr“ und „Kunden-Nr.“), nennt die Prüfung beide Spalten.

**Typen** erkennt SAFT nur, wenn **alle** Werte einer Spalte passen:

| Werte | Typ |
|---|---|
| ganze Zahlen | Ganzzahl |
| Zahlen mit Nachkommastellen (`1.234,50` oder `1,234.50`) | Dezimalzahl |
| `TT.MM.JJJJ` oder `JJJJ-MM-TT`, optional mit Uhrzeit | Datum bzw. Datum und Uhrzeit |
| ja/nein, true/false, wahr/falsch | Ja/Nein |
| Zahlen mit führender Null (PLZ `01067`) | Text – die Null bleibt erhalten |
| alles andere | Text; über 255 Zeichen oder mehrzeilig: Langtext |

Ob `1.234` als 1234 oder als 1,234 gelesen wird, entscheidet bei CSV das Trennzeichen (Semikolon: deutsches
Format, Komma: englisches); die Spaltenvorschau nennt das gewählte Format. Schlüssel errät SAFT nicht: Jede Tabelle erhält wie immer ihre eigene
Datensatz-Nummer; eine Spalte „ID“ der Datei wird als normales Feld `id_import` übernommen.

Der Import gilt ganz oder gar nicht: Passt ein Wert nicht, wird nichts angelegt, und die Meldung nennt die
Zelle. Im **Änderungsprotokoll** steht ein Eintrag „importiert“ mit Datei, Zeilen- und Spaltenzahl, nicht ein
Eintrag je Datensatz. Höchstens zehn Spalten werden sortierbar angelegt; weitere schalten Sie im Table-Designer
frei.

**Falsch importiert?** Die Tabelle im Table-Designer öffnen, „Aktiv“ ausschalten und speichern, dann
„Endgültig löschen“ mit dem Tabellennamen bestätigen (siehe [Tabelle oder Feld endgültig
löschen](#tabelle-oder-feld-endgültig-löschen)). Danach lässt sich die Datei erneut importieren.

## 5. Authentifizierung

**Administration → Benutzer und Zugriff → Authentifizierung**

| Einstellung | Bedeutung |
|---|---|
| **Anmeldemodus** | **Lokal** (nur Passwort), **Single Sign-On** (nur Identity Provider) oder **Hybrid** (beides) |
| **Notfall-Anmeldung für Super-Admins** | Erlaubt Super-Admins im SSO-Modus die Anmeldung per Passwort über `…/admin/login?local=1` – für den Fall, dass der Identity Provider ausfällt |
| **„Passwort vergessen“ anbieten** | E-Mail zum Zurücksetzen des Passworts (nur bei Modus Lokal oder Hybrid; erfordert konfigurierten Mailversand) |
| **Standardrolle für neue Benutzer** | wird beim Anlegen vorausgewählt und bei automatisch angelegten SSO-Benutzern vergeben |
| **Zwei-Faktor-Anmeldung** | **Freiwillig**, **Pflicht für Administration** (Vorgabe) oder **Pflicht für alle**. Als Administration gilt: Super-Admin oder ein beliebiges Recht auf Benutzer, Rollen, Menüs, Identity Provider, Einstellungen, Table-Designer, Datenbankverbindungen, Table-Connector, Tabellenverknüpfungen, geplante Aufgaben, Plugins oder Apps. Wer unter die Pflicht fällt, wird nach der Anmeldung zur Einrichtung geführt. Ausgenommen sind Anmeldungen per SSO und Konten ohne Passwort (zweiter Faktor beim Identity Provider) sowie *Ansicht als Rolle*. |
| **Abmelden nach Inaktivität** | Abschnitt **Sitzung**: Abmelden, wenn so lange niemand die Anwendung bedient hat – 15 Minuten bis 24 Stunden oder **Nie**; Vorgabe **4 Stunden**. Gilt für alle Anmeldearten, auch Single Sign-On |
| **„Angemeldet bleiben“ anbieten** | Häkchen auf der Anmeldeseite; die Anmeldung übersteht dann das Schliessen des Browsers. Ausgeschaltet nimmt SAFT auch früher gesetzte Häkchen nicht mehr an. Vorgabe: an |
| **„Angemeldet bleiben“ höchstens** | Wie lange das Häkchen ab der Anmeldung trägt: 1 bis 24 Stunden, Vorgabe **12 Stunden** |

**Was als Bedienung zählt:** Seitenaufrufe sowie Klicks, Tastatureingaben, Scrollen und Berührungen im Browser. Die
automatische Abfrage der Benachrichtigungen (alle 30 Sekunden) und andere selbsttätige Aktualisierungen, z. B. der
Fortschritt einer Arbeit, zählen nicht – ein offener, unbedienter Tab hält die Sitzung also nicht am Leben. Fünf
Minuten vor Ablauf warnt ein Dialog mit Countdown und **Weiterarbeiten**. Nach der Abmeldung steht auf der
Anmeldeseite der Grund. Im Aktivitätsprotokoll erscheint die Abmeldung mit der Methode **Inaktivität** bzw.
**„Angemeldet bleiben“ abgelaufen**. Bei Single Sign-On meldet SAFT nur bei sich selbst ab: Besteht die Sitzung beim
Identity Provider noch, genügt danach ein Klick auf die Anmelde-Schaltfläche.

**„Angemeldet bleiben“** trägt höchstens die eingestellte Dauer ab der Anmeldung, und auch innerhalb dieser Zeit nur,
solange die letzte Bedienung nicht länger als die Inaktivitätsgrenze zurückliegt. Zusammenspiel mit der Lebensdauer
der Sitzung (`SESSION_LIFETIME`) siehe [Systemadministration, Kapitel 4](SYSADMIN_GUIDE.de.md#4-geplante-aufgaben-und-cron).

Schutz vor Aussperren: Der Modus **Single Sign-On** lässt sich nur speichern, wenn mindestens ein aktiver
Identity Provider einen **erfolgreichen Verbindungstest** hat. Zusätzliche Notausgänge für den Betrieb siehe
[Systemadministration, Kapitel 1](SYSADMIN_GUIDE.de.md#1-für-den-betrieb).

## 6. Identity Provider (Single Sign-On)

**Administration → Benutzer und Zugriff → Identity Provider**

![Identity Provider](images/de/11-identity-provider.png)

Unterstützt werden **Microsoft Entra ID** und **SAML 2.0** (z. B. ADFS, Keycloak). Mehrere Anbieter sind
möglich; jeder erscheint als eigene Schaltfläche auf der Anmeldeseite. Eine Schritt-für-Schritt-Anleitung für Entra ID
mit App-Registrierung bei Microsoft und Fehlersuche steht in der Systemadministration, [Anhang D](SSO_ENTRA.de.md). Die Adressen eines SAML-Anbieters müssen
mit `https://` beginnen; ein Anbieter, der nur über http erreichbar ist, kann nicht eingebunden werden.

**Einrichten – Ablauf:**

1. Anbieter anlegen, Typ wählen, Anzeigename und Kennung vergeben.
2. Die angezeigten **Werte für den Identity Provider** (2) – z. B. Redirect-URI bzw. ACS-URL und
   SP-Metadaten-URL – beim Anbieter eintragen. Ein Klick auf einen Wert kopiert die Adresse.
3. Die Angaben des Anbieters eintragen:
   - **Entra ID:** Verzeichnis-ID (Tenant), Anwendungs-ID (Client), geheimer Clientschlüssel. Nur der eigene
     Mandant ist erlaubt (nicht `common`/`organizations`).
   - **SAML:** IdP-Metadaten-URL *oder* Entity-ID, SSO-URL und Zertifikat. Für signierte Anfragen ein
     SP-Zertifikat per Klick erzeugen.
4. Speichern und **„Verbindung testen“** (1). Geheimnisse werden verschlüsselt gespeichert und nie wieder
   angezeigt.
5. Unter *Authentifizierung* den Modus **Hybrid** oder **Single Sign-On** wählen.

**Benutzerzuordnung:**

| Einstellung | Wirkung |
|---|---|
| Vorhandene Benutzer per E-Mail verknüpfen | Ein bekannter Benutzer wird beim ersten SSO-Login anhand der E-Mail zugeordnet |
| Unbekannte Benutzer automatisch anlegen | Neue Personen erhalten ein Konto (mit Standardrolle) |
| Standardrolle für neue Benutzer | Wird nur beim automatischen Anlegen vergeben und bleibt danach erhalten. Leer = globale Standardrolle aus [Kapitel 5](#5-authentifizierung) (das Feld zeigt sie an); zugeordnete Rollen kommen zusätzlich dazu |
| Erlaubte E-Mail-Domains | Nur diese Domains dürfen sich anmelden (leer = alle) |

**Rollen-Zuordnung:** Rollen können aus dem Identity Provider übernommen werden – bei Entra aus **App-Rollen**
(empfohlen) oder **Gruppen**, bei SAML aus einem Attribut. Zuordnungen lauten „externer Wert → Rolle“. Bei jeder
Anmeldung werden die zugeordneten Rollen vergeben bzw. entzogen; andere Rollen bleiben unberührt.
`super-admin` ist nie zuordenbar. Optional: „Anmeldung nur mit zutreffender Zuordnung erlauben“.

**Abmeldung (Single Logout):** Auf Wunsch meldet die Abmeldung in SAFT auch beim Anbieter ab. Bei Entra
betrifft das alle Microsoft-Dienste im Browser (Outlook, Teams …) – daher standardmässig aus.

## 7. Globale Einstellungen

**Administration → Anwendung → Globale Einstellungen**

Die Seite hat fünf Reiter: **Allgemein**, **Sprachen**, **KI-Assistenten**, **E-Mail** und **Web-Cron**.
**Änderungen speichern** unter den Reitern speichert alle Reiter zusammen. Der gewählte Reiter bleibt nach dem Speichern
offen und steht in der Adresse (z. B. `…/app-settings?tab=mail`), so dass ein Link oder das Neuladen der Seite ihn
wieder öffnet. Ist ein Eintrag fehlerhaft, öffnet sich der Reiter mit dem Fehler.

**Allgemein:** Anzeigename, Logo, Farbschema und Wartezeit der Läufe.

| Einstellung | Bedeutung |
|---|---|
| **Anzeigename der Anwendung** | Höchstens 60 Zeichen. Erscheint in der Kopfzeile, im Browser-Tab, auf der Anmeldeseite und als Absender von E-Mails |
| **Logo** | Erscheint neben dem Namen in der Kopfzeile und auf der Anmeldeseite. PNG, JPG oder WebP, höchstens 1 MB, am besten quadratisch; SVG ist nicht erlaubt (kann Skripte enthalten). Ohne eigenes Logo zeigt SAFT den Safttropfen. Entfernen stellt den Safttropfen wieder her. Die Seite „Über SAFT XT“ zeigt immer das SAFT-Logo |
| **Logo auch als Symbol im Browser-Tab verwenden** | Vorgabe aus: Im Tab bleibt der Safttropfen |
| **Farbschema** | Hauptfarbe für alle: **Indigo** (Vorgabe), **Rot (HfH)**, **Grün** oder **Grau**. Färbt Schaltflächen, aktive Menüeinträge, Links und die Markierung der ausgewählten Zeile; Hintergrund, Schrift und Layout bleiben. Gilt sofort nach dem Speichern |
| **Läufe: Wartezeit in Stunden** | Vorgabe 24, 1 bis 720. So lange darf eine Instanz eines [Laufs](#17-läufe-automatisierung) auf die Bestätigung ihrer Vorschau warten oder angehalten sein; danach verfällt sie (siehe unten). Ein Lauf kann mit `limits.expire_hours` eine eigene Wartezeit haben. Gilt für Instanzen, die ab dem Speichern warten |
| **Läufe: Auch die Verwaltung der App benachrichtigen** | Vorgabe aus: Vom Verfallen erfährt die startende Person. Eingeschaltet bekommt die Mitteilung auch, wer die Läufe der App verwaltet. Ein Lauf für alle nach Zeitplan hat keine startende Person und meldet es der Verwaltung immer |

![Farbschema](images/de/16-color-scheme.png)

Im Abschnitt **Darstellung** (1) zeigt jedes Schema zwei Muster: Schaltflächen und die Markierung der ausgewählten
Zeile. Alle Farbschemata erreichen im hellen und dunklen Modus WCAG AA (4,5:1). **Rot (HfH)** folgt dem Web-Styleguide der
HfH: Schaltflächen in #BE1925, die ausgewählte Zeile in der Grundfarbe #E74011 markiert (als Hintergrund von
Schaltflächen ungeeignet, weisse Schrift erreicht darauf nur 4,1:1). Hoher Kontrast ist eine persönliche Einstellung
(siehe [Anwenderhandbuch, Kapitel 3](USER_GUIDE.de.md#3-oberfläche-und-dashboard)).

**Sprachen:** Welche Sprachen diese Installation anbietet.

| Einstellung | Bedeutung |
|---|---|
| **Aktive Sprachen** | Mindestens eine der Sprachen, die SAFT mitbringt (Deutsch, English, Français, Italiano). Nur aktive Sprachen stehen im Sprachumschalter und als Reiter in den Formularen für Bezeichnungen. Eine ausgeschaltete Sprache verschwindet dort; wer sie gewählt hatte, sieht die Vorgabesprache, bis sie wieder eingeschaltet wird – die Wahl im Konto bleibt gespeichert. Vorhandene Übersetzungen bleiben erhalten. Eine neue Sprache eines SAFT-Releases wird hier eingeschaltet |
| **Vorgabesprache** | Gilt, wenn weder Konto noch Browser eine aktive Sprache festlegen; muss aktiv sein. In ihr sind Bezeichnungen Pflicht. Fehlt ein Text in einer anderen Sprache, erscheint er in der Vorgabesprache, sonst in irgendeiner vorhandenen. Der Startwert kommt bei der Installation aus `APP_LOCALE` der `.env`; danach zählt nur diese Einstellung. Ein Wechsel ändert keine gespeicherten Texte |
| **Zahlenformat in Dokumenten** | Zahlen und lange Datumsangaben in PDF und DOCX: **Schweiz** (1'234.50, auf Französisch 1 234,50; Vorgabe) oder **Wie die Sprache des Dokuments** (1.234,50). Die Anzeige in Listen und Details folgt weiterhin der persönlichen Einstellung jeder Person ([Anwenderhandbuch, Kapitel 3](USER_GUIDE.de.md#3-oberfläche-und-dashboard)) |

Der Reiter **KI-Assistenten** richtet Anbieter, Modell und Schlüssel der KI-Funktionen ein (siehe
[Kapitel 13](#13-ki-funktionen)).

**E-Mail:** Mailserver für alle E-Mails von SAFT – „Passwort zurücksetzen“ und Dokumente per E-Mail
([Kapitel 16](#16-dokumente)). Eine Zeile oben zeigt, was gerade gilt (z. B. „Aktiv: SMTP mail.example.ch, Port 587 ·
Absender rechnung@example.ch · eingestellt hier“). Leere Felder nehmen die Werte aus der `.env`; sobald hier ein
**SMTP-Server** steht, gilt er statt `MAIL_MAILER` der `.env`.

| Einstellung | Bedeutung |
|---|---|
| **SMTP-Server**, **Port** | beim Hoster bzw. Mailanbieter nachsehen; Port meist 587 (STARTTLS) oder 465 (SSL/TLS) |
| **Verschlüsselung** | Automatisch (STARTTLS, wenn angeboten), STARTTLS (Pflicht), SSL/TLS oder Keine |
| **Benutzer**, **Passwort** | Anmeldung am Server. Das Passwort wird verschlüsselt gespeichert und nie wieder angezeigt; leer lassen behält es, „Gespeichertes Passwort löschen“ entfernt es. Im Änderungsprotokoll erscheint es maskiert |
| **Absenderadresse** | muss zum Mailserver passen: Viele Anbieter (z. B. GMX, Gmail, Microsoft 365) erlauben nur die Adresse des Kontos oder dort eingerichtete Aliasse; bei eigener Domain müssen SPF/DKIM stimmen, sonst landen E-Mails im Spam |
| **Absendername** | leer: Anzeigename der Anwendung. Dokumente tragen als Namen die Firma aus dem Briefpapier |

**Verbindung prüfen** verbindet sich mit den Werten im Formular (auch ungespeichert), prüft Verschlüsselung, Anmeldung
und Absenderadresse und bricht dann ab – es wird nichts versendet. Die Meldung nennt die Ursache: Server nicht
erreichbar, Verschlüsselung fehlgeschlagen, Anmeldung abgelehnt oder Absenderadresse abgelehnt, darunter die Antwort
des Servers.

**Web-Cron:** Geplante Aufgaben ohne Cron-Dienst des Servers – Token, Adresse, Zeitbudget und letzter Aufruf
(siehe [Kapitel 12](#12-geplante-aufgaben)).

## 8. Änderungsprotokoll

**Administration → Betrieb → Änderungsprotokoll**

Jede Änderung in der Anwendung wird protokolliert: wer, wann, was, mit **vorher/nachher**. Dazu gehören
Datensätze, Benutzer, Rollen und Rechte, Menüs, Tabellenstrukturen, Einstellungen sowie An- und Abmeldungen
und fehlgeschlagene Anmeldeversuche. Geheimnisse (Passwörter, Schlüssel) werden nie protokolliert. Das Protokoll wächst, bis die System-Aufgabe
**Änderungsprotokoll kürzen** (Kapitel 12) eingeschaltet wird; ausgeliefert ist sie ausgeschaltet, und das Dashboard weist auf
Einträge hin, die älter als die eingestellte Frist sind.

- **Filter:** Benutzer, Ereignis, Objekttyp, Zeitraum. Ereignisse sind: angelegt, geändert, gelöscht,
  wiederhergestellt, Anmeldung, Anmeldung fehlgeschlagen, Abmeldung, exportiert, Dokument erzeugt (mit Vorlage,
  Dateiname und Prüfwert SHA-256) und Dokument versendet (zusätzlich mit Empfänger, Betreff und Kopie).
- **Exporte:** Festgehalten werden Tabelle, Format, Zeilenzahl, Filter und Suche, bei „Auswahl exportieren“
  zusätzlich „Auswahl“, nie die exportierten Daten.
- **Benutzer:** „System“ steht nur dort, wo wirklich kein Benutzer beteiligt war. Gelöschte Benutzer erscheinen
  mit Namen und „(gelöscht)“, endgültig gelöschte als „Gelöschter Benutzer #12“.
- **Detailansicht:** in Formularbreite; bei Änderungen eine Tabelle mit allen geänderten Feldern (vorher → nachher),
  beim Anlegen und Löschen die Felder kompakt in Blöcken (Feld und Wert nebeneinander). Lange Werte werden umbrochen.
  Bezeichnungen in mehreren Sprachen erscheinen mit allen Sprachen, z. B. `{"de":"Kunden","en":"Customers"}`.
- **Datensätze lesbar:** Bei Datensätzen der Datentabellen zeigen Liste, Detailansicht und die Dashboard-Widgets
  Feldbezeichnungen und Werte wie in der Anwendung („Fach: Klavier → Schlagzeug“, „Wochentag: Donnerstag“);
  verknüpfte Datensätze mit ihrem heutigen Namen, gelöschte mit „(gelöscht)“. Die Detailansicht hat darunter
  eingeklappt **Technische Werte** mit Spaltennamen und den Werten, wie sie gespeichert sind – für die Fehlersuche.
  Gespeichert bleibt das Protokoll technisch. Einträge einer Sammeländerung tragen den Vermerk „(Sammeländerung)“, Rücknahmen einer einzelnen Änderung aus dem
  Verlauf „(Rückgängig)“; sie sind gewöhnliche Änderungen mit allen Prüfungen und brauchen das Recht *Bearbeiten*.
- **Zeitangaben** erscheinen in der Zeitzone der Anwendung (siehe [Systemadministration, Kapitel 1](SYSADMIN_GUIDE.de.md#1-für-den-betrieb)).
- Im Dashboard-Widget **„Meine letzten Änderungen“** führt ein Klick auf einen Eintrag direkt zum geänderten
  Datensatz – bei Tabellen des Table-Designers in die Datenansicht mit dem Datensatz ausgewählt.
- Das Protokoll kann nicht bearbeitet oder gelöscht werden – auch nicht von Super-Admins.
- **Alles oder nichts:** Scheitert das Speichern oder Löschen eines Datensatzes (Regelverstoss, Ablehnung durch ein
  Plugin, technischer Fehler), wird die ganze Änderung zurückgenommen – samt Summen in übergeordneten Datensätzen,
  Dateien und Protokolleintrag. Was im Protokoll steht, ist auch gespeichert.

## 9. Datenbankverbindungen

**Administration → Datenbank → Datenbankverbindungen**

Hier richten Sie Verbindungen zu externen Datenbanken ein, etwa zu einem ERP- oder Forschungssystem. Der
**Table-Connector** (siehe [Kapitel 10](#10-table-connector)) bindet Tabellen dieser Datenbanken an, so dass sie wie die
Tabellen des Table-Designers gelesen werden können. Unterstützt werden **PostgreSQL**, **MySQL** (ab 8.0.16),
**MariaDB** (ab 10.11) und **Microsoft SQL Server** (ab 2019, auch Express), unabhängig davon, welche Datenbank SAFT selbst nutzt. Für SQL Server
braucht der Server von SAFT die PHP-Erweiterung `pdo_sqlsrv` und den Microsoft ODBC Driver 18; fehlen sie, ist der Typ
in der Auswahl gesperrt.

![Datenbankverbindung](images/de/12-database-connection.png)

| Einstellung | Bedeutung |
|---|---|
| **Name** | Unter diesem Namen wird die Verbindung später im Table-Connector angeboten. |
| **Datenbanktyp, Server, Port, Datenbank** | Wo die Datenbank liegt, z. B. `db.example.com`, Port 5432. |
| **Vorgabeschema** (2) | Das Schema mit den gewünschten Tabellen; leer bedeutet bei PostgreSQL `public`, bei SQL Server `dbo`, bei MySQL und MariaDB die Datenbank der Verbindung (dort heissen Schemas Datenbanken). Nach einem erfolgreichen Test stehen die vorhandenen Schemas zur Auswahl. |
| **Benutzer, Passwort** | Anmeldung an der Datenbank. Das Passwort wird verschlüsselt gespeichert und nie wieder angezeigt; ein leeres Feld behält es. |
| **TLS-Verschlüsselung** | `prefer` verschlüsselt, wenn der Server es anbietet; `verify-full` prüft zusätzlich Zertifikat und Hostnamen. MySQL, MariaDB und SQL Server: `require` (Vorgabe) verschlüsselt ohne Zertifikatsprüfung (z. B. bei einem selbstsignierten Zertifikat), `verify-full` prüft das Zertifikat, `disable` verbindet unverschlüsselt. |
| **Zeitlimits** | Für den Verbindungsaufbau (Vorgabe 5 Sekunden) und je Abfrage (Vorgabe 30 Sekunden). So blockiert eine langsame oder nicht erreichbare Datenbank keine Seiten. |
| **Nur lesen** | Vorgabe für neue Verbindungen. Die Datenbank selbst lehnt dann jede Änderung über diese Verbindung ab. Zum Bearbeiten von Daten ausschalten. SQL Server kann das nicht je Verbindung durchsetzen; dort sperrt SAFT jedes Schreiben – zusätzlich empfiehlt sich ein Benutzer, der nur lesen darf (Rolle `db_datareader`). |
| **Aktiv** | Inaktive Verbindungen stehen im Table-Connector nicht zur Auswahl. |

**Einrichten:**

1. **Erstellen** wählen und die Angaben eintragen. Nach dem Speichern öffnet sich die Bearbeitung.
2. **„Verbindung testen“** (1) speichert die angezeigten Angaben und prüft sie. Bei Erfolg nennt die Meldung die
   Version des Servers, die Zahl der Tabellen und Views im Vorgabeschema und alle vorhandenen Schemas.
3. Schlägt der Test fehl, nennt die Meldung den Grund, z. B. „Anmeldung abgelehnt“, „Der Server … ist nicht
   erreichbar“ oder „Das Schema … gibt es in dieser Datenbank nicht“.

Ändern Sie später Server, Datenbank, Benutzer, Passwort, Schema oder TLS, gilt die Verbindung wieder als
„noch nicht getestet“. Jede Änderung steht in der Änderungshistorie; beim Passwort nur, dass es geändert wurde.

> **Sicherheit:** Legen Sie für SAFT einen eigenen Datenbankbenutzer an, der nur die benötigten Schemas und Tabellen
> sehen und – falls nötig – ändern darf. Die Rechte „Datenbankverbindungen: anzeigen/anlegen/bearbeiten/löschen“
> erhält niemand automatisch; wer Verbindungen anlegen darf, kann beliebige Server ansprechen.

**Löschen:** Sind über die Verbindung keine Tabellen angebunden, genügt die übliche Nachfrage mit **Ja** oder **Nein**. Andernfalls zeigt der
Dialog **„Verbindung löschen“** alle betroffenen Tabellen (Name in SAFT, Bezeichnung, externe Tabelle, Art) und fragt,
was mit ihnen geschieht:

- **Anbindungen behalten (ohne Verbindung, inaktiv)** – Vorgabe; Recht „Table-Connector: bearbeiten“. Tabellen,
  Spalten, Rechte, Menüeinträge und Verknüpfungen bleiben; die Tabellen sind inaktiv und im Table-Connector mit
  „Verbindung fehlt“ gekennzeichnet. Später ordnet man sie mit „Verbindung zuordnen …“ einer (neuen) Verbindung zu.
- **Anbindungen mitlöschen** – Recht „Table-Connector: löschen“, Bestätigung mit dem Namen der Verbindung. Wie bei
  „Anbindung entfernen“ im Table-Connector: Einstellungen, Rechte, Menüeinträge und Verknüpfungen anderer Tabellen auf
  sie werden entfernt.

Die externe Datenbank bleibt in beiden Fällen unverändert.

**Massenverknüpfung:** Beim Bearbeiten einer Verbindung gibt es zwei Reiter: **Verbindung** mit den bisherigen
Einstellungen und **Massenverknüpfung**, um viele Tabellen auf einmal anzubinden. Der zweite Reiter zeigt seine
Tabelle erst nach einem erfolgreichen Verbindungstest; vorher steht dort ein Hinweis.

1. Schema wählen (Filter „Schema“, vorbelegt mit dem Vorgabeschema). Die Liste zeigt alle Tabellen und Views mit
   Art, Schlüssel, dem vorgeschlagenen Namen in SAFT und – falls schon angebunden – dem vorhandenen Namen. Bereits
   angebundene lassen sich nicht noch einmal wählen.
2. Gewünschte Tabellen ankreuzen (oder „Alle auswählen“) und **„Ausgewählte anbinden …“** klicken.
3. Im Dialog gelten die Vorgaben für alle gewählten Tabellen: **Präfix** für die technischen Namen (z. B. `erp_`),
   **Aktiv**, **Export erlauben**, **Anlegen/Bearbeiten/Löschen erlauben**, **Menüeintrag unter** einer Gruppe (oder
   kein Menüeintrag) und optional **Rollen**, die das Anzeigerecht und die freigeschalteten Rechte erhalten (nur
   sichtbar mit dem Recht, Rollen zu bearbeiten). **„Master-Detail aus Fremdschlüsseln einrichten“** (Vorgabe: an)
   trägt bei jeder neu angebundenen Tabelle die Tabellen derselben Verbindung als Details ein, die auf sie verweisen
   – z. B. unter einem Lagerort dessen Bestände und Bewegungen (siehe [Anwenderhandbuch 4.3](USER_GUIDE.de.md#43-verknüpfte-tabellen-die-master-detail-ansicht)).
   Höchstens 5 je Tabelle: Verweisen mehr Tabellen auf sie (typisch für Nachschlagetabellen wie „Länder“), wird dort
   nichts eingerichtet und das Ergebnis nennt sie. Tabellen mit bereits gewählten Details bleiben unverändert.
4. Ein Fortschrittsbalken zeigt den Stand; die Tabellen werden in Portionen angebunden. Danach nennt das
   **Ergebnis** je Tabelle: angebunden, nur lesbar (mit Grund), übersprungen (z. B. Name schon vergeben) oder Fehler.

Je Tabelle gilt dasselbe wie beim Anbinden einer einzelnen Tabelle: Schlüssel, Spaltentypen, Regeln der Datenbank
und Wertelisten werden übernommen. **Verknüpfungen** über Fremdschlüssel werden einmal am Ende für alle Tabellen der
Verbindung ermittelt, also auch zwischen den neu angebundenen. Der **Name in SAFT** entsteht aus dem Tabellennamen:
Präfix, Kleinbuchstaben, CamelCase und Sonderzeichen werden zu `_` (`tblOrder` → `tbl_order`); die Bezeichnung
lässt sich danach im Table-Connector ändern. Schreiben gilt nur, wo es möglich ist: Views, Tabellen ohne
eindeutigen Schlüssel und Verbindungen mit „Nur lesen“ bleiben nur lesbar. Sehr grosse Datenbanken bindet der
Befehl `php artisan table-connector:connect` an (siehe [Systemadministration, Kapitel 1](SYSADMIN_GUIDE.de.md#1-für-den-betrieb)); dort richtet er die Details ebenso
ein, mit `--no-details` nicht.

## 10. Table-Connector

**Administration → Datenbank → Table-Connector**

Der Table-Connector bindet Tabellen und Views einer Datenbankverbindung an. Danach erscheinen sie wie die Tabellen
des Table-Designers unter **Daten**: mit Menüeintrag, Rechten, Liste, Suche, Filtern, Sortierung, „Details“ und
Export. Angebundene Tabellen sind zunächst **nur lesbar**; Anlegen, Bearbeiten und Löschen lassen sich je Tabelle
freischalten (siehe *Schreiben* unten). Die Struktur der externen Datenbank ändert der Table-Connector nie.

![Tabelle anbinden](images/de/13-table-connector-create.png)

**Tabelle anbinden:**

1. **„Tabelle anbinden“** wählen, dann **Datenbankverbindung**, **Schema** und **Tabelle oder View** (1). Views und
   Tabellen ohne Schlüssel sind in der Liste gekennzeichnet.
2. Darunter steht, was übernommen wird (2): Zahl der Spalten, der Schlüssel und Spalten, die SAFT nicht anzeigen
   kann (z. B. Binärdaten).
3. **Anzeigename** und **Beschreibung** sind vorbelegt (Beschreibung aus dem Kommentar der Tabelle, falls
   vorhanden) und je Sprache änderbar.
4. Der **technische Name** (Vorschlag z. B. `forschung_projekte`) bestimmt Adresse und Rechte. Er ist unabhängig vom
   Namen in der externen Datenbank und kann später nicht geändert werden.
5. Unter **„Menüeintrag unter“** die Gruppe im Menü wählen (vorbelegt „Daten“, Untergruppen eingerückt) oder
   „Kein Menüeintrag“. Später fügt die Schaltfläche **„Menüeintrag anlegen“** weitere Einträge hinzu.
6. Speichern. Die Tabelle ist sofort im Menü nutzbar; die Rechte **Anzeigen** und **Exportieren** erscheinen in den
   Rollen.

![Spalten einer angebundenen Tabelle](images/de/14-table-connector-columns.png)

**Spalten** (1): Typ und Originaltyp kommen aus der Datenbank und sind fest. Je Spalte wählbar sind die
**Bezeichnung** und die **Beschreibung** (je Sprache; Hilfetext im Formular, siehe Table-Designer), **In Tabelle** (Liste), **Durchsuchbar** und **Sichtbar** (ausgeblendete Spalten
erscheinen nirgends, auch nicht in Details und Export); die Reihenfolge lässt sich verschieben. Markiert sind der
**Schlüssel** und **generierte** Spalten (2), die die Datenbank selbst füllt (Sequenz, Identity, berechnete Spalte).

| Spaltentyp in der Datenbank | Darstellung in SAFT |
|---|---|
| Text (`varchar`, `char`, `text`, SQL Server auch `nvarchar`, `nchar`, `ntext`) | Text |
| Ganzzahl, `numeric(p,s)` (SQL Server auch `money`) | Zahl bzw. Dezimalzahl |
| `boolean` (SQL Server `bit`), `date`, `timestamp` (SQL Server `datetime2`) | Ja/Nein, Datum, Datum und Uhrzeit |
| `uuid`, `json`, `time`, `interval` und ähnliche (SQL Server `datetimeoffset`, `float`, `xml`; MariaDB `inet4`/`inet6`) | nur als Text; zunächst nicht in der Liste, aber einblendbar |
| Binärdaten, Arrays, Geometrie (SQL Server auch `rowversion`, `hierarchyid`) | nicht angeboten |

**Schlüssel:** Über den Schlüssel findet SAFT einen einzelnen Datensatz. Er wird aus dem Primärschlüssel übernommen und
kann aus mehreren Spalten bestehen, z. B. `publikation_id` und `person_id` in einer Zuordnungstabelle für
n:m-Beziehungen. Mit Schlüssel gibt es Details und Bearbeiten, mit einer einzelnen Schlüsselspalte auch die Auswahl
einer Zeile (Master-Detail) und Verknüpfungen auf die Tabelle. Unter **Schlüssel** können Sie selbst eine oder mehrere
Spalten wählen, z. B. bei Views. Ohne Schlüssel gibt es nur Liste und Export.

**Verknüpfungen:** Eine Spalte wie `projektleiter_id` kann auf eine andere angebundene Tabelle **derselben
Datenbankverbindung** zeigen. Dann erscheint in Listen und Details statt der Zahl ein Feld des verknüpften
Datensatzes, z. B. der Name; ein Klick darauf öffnet die Vorschau (siehe [Anwenderhandbuch 4.5](USER_GUIDE.de.md#45-verknüpften-datensatz-kurz-ansehen-vorschau)).

- **Automatisch:** Fremdschlüssel der Datenbank werden als Verknüpfung übernommen, sobald beide Tabellen angebunden
  sind – egal in welcher Reihenfolge. Als Anzeigefeld wird ein benennendes Feld vorgeschlagen (Name, Titel,
  Bezeichnung …).
- **Von Hand:** In den Spalten über *Bearbeiten* im Bereich **Verknüpfung** Zieltabelle, ein oder mehrere
  **Anzeigefelder** und bei mehreren das **Trennzeichen** wählen (wie im Table-Designer, siehe [Kapitel 4](#4-table-designer)),
  oder „Keine Verknüpfung“. Eine von Hand entfernte Verknüpfung wird nicht wieder automatisch gesetzt. Möglich bei
  Spalten mit Ganzzahl oder Text, auch UUID.
- Wird die Anbindung einer Zieltabelle entfernt, zeigen Spalten, die auf sie verwiesen, wieder ihren Wert.

**Details (Master-Detail):** Wie im Table-Designer wählen Sie in der Bearbeitung der angebundenen Tabelle, welche
verknüpften Tabellen unter einem ausgewählten Datensatz erscheinen (siehe [Anwenderhandbuch 4.3](USER_GUIDE.de.md#43-verknüpfte-tabellen-die-master-detail-ansicht)),
z. B. unter einem Projekt seine Publikationen und darunter deren Autorenzuordnungen. Das funktioniert auch mit
UUID-Schlüsseln; Tabellen ohne einzelnen Schlüssel (z. B. Zuordnungstabellen) erscheinen als Detailtabelle mit Details und
Bearbeiten, ihre Zeilen sind aber nicht weiter auswählbar. Verknüpfungen zwischen Designer- und angebundenen Tabellen gibt es nicht.

**Ist die externe Datenbank nicht erreichbar** oder die Verbindung inaktiv, zeigt die Datenansicht „Daten nicht
verfügbar“ statt der Liste.

![Schreiben freischalten](images/de/15-table-connector-writing.png)

**Schreiben:** Im Abschnitt **Schreiben** (1) der angebundenen Tabelle schalten Sie **Anlegen, Bearbeiten** und
**Löschen** einzeln frei. Das geht nur, wenn die Datenbankverbindung nicht auf „Nur lesen“ steht, die Tabelle eine
echte Tabelle ist (keine View) und die Datenbank die Eindeutigkeit ihres Schlüssels garantiert (Primärschlüssel oder
eindeutiger Index genau auf diesen Spalten). Ein von Hand gewählter Schlüssel ohne diese Garantie genügt zum Lesen,
nicht zum Schreiben. Zusätzlich braucht die Rolle die Datenrechte.

- **Zuordnungstabellen (n:m):** Unter einer Publikation legt „Neuer Datensatz“ eine Zuordnung an; die Publikation ist
  vorbelegt, die Person wählen Sie aus. Schlüsselspalten, die die Datenbank nicht selbst füllt, sind beim Anlegen
  immer eingebbar, auch wenn sie auf „Nur lesen“ stehen. Die Schlüsselspalten sind danach fest: Für eine andere Person die Zuordnung
  löschen und neu anlegen. Bearbeiten ändert nur die übrigen Spalten (z. B. die Reihenfolge). Verknüpfungsspalten mit
  UUID sind über die Auswahl beschreibbar.

- **Formular:** Es enthält die beschreibbaren Spalten. Spalten, die die Datenbank füllt (Sequenz, Identity,
  berechnet), reine Textanzeigen (uuid, json …; ausser Verknüpfungen) und Spalten mit **„Nur lesen“** fehlen; „Nur lesen“ setzen Sie je
  Spalte, z. B. wenn ein Trigger den Wert schreibt, ebenso **„Im Formular anzeigen“**.
- **Schlüssel:** Vergibt die Datenbank den Schlüssel selbst, liest SAFT ihn nach dem Speichern zurück. Einen
  natürlichen Schlüssel (z. B. einen Ländercode) geben Sie beim Anlegen ein; danach ist er fest.
- **Prüfungen** kommen aus dem Datenbankschema: Pflicht (`NOT NULL` ohne Vorgabewert), Länge, Stellen, eindeutige
  Werte und gültige Verknüpfungen. Bleibt eine Spalte mit Vorgabewert leer, setzt die Datenbank ihren Vorgabewert.
  Regeln wie CHECK-Bedingungen, Trigger und Fremdschlüssel prüft die Datenbank; Verstösse erscheinen als Meldung,
  z. B. „Ein Wert verletzt eine Datenbankregel.“
- **Löschen ist endgültig** – es gibt kein Wiederherstellen; die Bestätigung sagt das ausdrücklich. Verweisen
  angebundene Tabellen noch auf den Datensatz, sperrt SAFT das Löschen mit Begründung.
- **Änderungsprotokoll und Verlauf** halten jede Änderung über SAFT fest. Änderungen anderer Programme an der
  externen Datenbank sieht SAFT nicht.
- Bearbeiten zwei Personen denselben Datensatz gleichzeitig, gilt die zuletzt gespeicherte Änderung.

**Wenn sich die externe Tabelle ändert** (z. B. eine Spalte ergänzt, entfernt oder geändert wurde), bemerkt SAFT das:
Die Liste der angebundenen Tabellen zeigt unter **„Abgleich“** die Zahl der Abweichungen („aktuell“, wenn es keine gibt),
die angebundene Tabelle den Hinweis **„Die externe Tabelle hat sich geändert“** mit der Liste der Abweichungen.
**„Neu einlesen“** zeigt die Abweichungen nochmals und übernimmt sie nach **„Übernehmen“**:

- **Neue Spalten** werden sichtbar angelegt und in der Spaltenliste als **„neu“** markiert; die Markierung verschwindet,
  sobald Sie die Spalte bearbeiten.
- **Fehlende Spalten** werden ausgeblendet und als **„fehlt“** markiert, aber nicht gelöscht: Kommt die Spalte zurück,
  bleiben Bezeichnung und Einstellungen erhalten. **„Endgültig entfernen“** löscht nur die Einstellung in SAFT.
  Verknüpfungen, die eine fehlende Spalte als Anzeigefeld nutzen, werden angepasst.
- **Geänderte Spalten** (Typ, Länge, Pflicht, Vorgabewert, eindeutig, generiert) werden nachgeführt; eine Verknüpfung,
  die zum neuen Typ nicht mehr passt, wird entfernt. Ändert sich der Primärschlüssel, wird er übernommen; garantiert
  die Datenbank den Schlüssel nicht mehr als eindeutig, wird das Schreiben gesperrt. Neue Fremdschlüssel werden wie beim Anbinden zu Verknüpfungen.
- Eine **umbenannte Spalte** erscheint als fehlend und neu; die Bezeichnung der neuen Spalte bitte neu setzen.
- **Fehlt die Tabelle selbst**, wird nichts geändert.

Bis zum Übernehmen zeigt die Datenansicht bei fehlenden Spalten „Die externe Tabelle … hat sich geändert. Bitte im
Table-Connector neu einlesen.“ statt eines Datenbankfehlers. `php artisan table-connector:verify` prüft alle angebundenen
Tabellen (Exit-Code 1 bei Abweichungen, z. B. für die Überwachung); mit `--apply` übernimmt er die Abweichungen wie
„Neu einlesen“.

**Regeln der Datenbank (CHECK-Regeln):** SAFT liest beim Anbinden und beim Neu einlesen die CHECK-Regeln der externen
Tabelle. Der Abschnitt **Regeln der Datenbank** der angebundenen Tabelle listet sie auf, jeweils mit **in SAFT
geprüft** oder **nur Datenbank**:

| Regel in der Datenbank | In SAFT | Beispiel |
|---|---|---|
| Spalte auf eine Werteliste beschränkt (`IN (…)`) | Auswahl statt Freitext, auch als Filter der Liste; die Spaltenliste zeigt „Werteliste (n)“, die Werte als Tooltip | Status: geplant, laufend … |
| Spalte gegen eine feste Zahl (`>=`, `<=`, `BETWEEN`) | Min./Max. des Felds | Jahr 1900–2100, Budget ≥ 0 |
| Zwei Spalten verglichen, auch mit „ist leer oder“ | Prüfung beim Feld, z. B. „darf nicht vor „Beginn“ liegen“ | Ende ≥ Beginn |
| Alles andere (Muster, Funktionen, verschachtelte Bedingungen) | nur die Datenbank prüft beim Speichern | Webseite muss mit http(s):// beginnen |

Wie in der Datenbank werden leere Werte nicht geprüft. Wird eine Regel verletzt, die nur die Datenbank prüft, nennt
die Meldung Feld und Regel, z. B. „Ein Wert in „Webseite“ verletzt die Datenbankregel „organisationen_webseite_check““.
Geänderte oder entfallene Regeln erscheinen unter „Abgleich“ als Abweichung und werden mit „Neu einlesen“ übernommen.
Tabellen, die vor dieser Version angebunden wurden, zeigen ihre Regeln einmalig als Abweichung; „Neu einlesen“ oder
`php artisan table-connector:verify --apply` übernimmt sie. Übersetzt werden die Regeln für PostgreSQL, MySQL, MariaDB
und SQL Server. Bei MySQL und MariaDB kommen die Werte einer `enum`-Spalte als Werteliste hinzu; sie erscheinen als
Regel „<Spalte> (enum)“. JSON-Spalten von MariaDB (intern Text mit der Regel `json_valid`) erscheinen als JSON; diese
Regel wird nicht eigens aufgeführt.
SQL Server vergleicht Texte meist ohne Unterscheidung von Gross- und Kleinschreibung (wie MySQL); das gilt dann auch
für eindeutige Werte.

### Datenstände für Auswertungen

Der Reiter **Datenstände** einer angebundenen Tabelle verwaltet die Kopien, mit denen
[Auswertungen](USER_GUIDE.de.md#49-auswertungen) rechnen:

- **Jetzt aktualisieren** liest die externe Tabelle vollständig und legt einen neuen Stand an – als [Arbeit](#arbeiten)
  in Blöcken. Kleine Tabellen sind sofort fertig; bei grossen erscheint ein Hinweis mit Link auf die Arbeit, der Stand
  steht als **läuft** in der Liste (anklickbar: Fortschritt, Abbrechen) und wird vollständig, sobald die Arbeit endet;
  die Liste fragt derweil nach. Solange ein Stand läuft, ist ein zweites „Jetzt aktualisieren“ gesperrt („wird gerade
  aktualisiert“). Scheitert oder bricht die Arbeit ab (Verbindung weg, Tabelle zu gross – Grenze
  `REPORTS_SNAPSHOT_MAX_ROWS`, Vorgabe 1 000 000 Zeilen, `0` = ohne), verwirft SAFT den halben Stand, und der vorherige
  bleibt gültig; der Fehlversuch steht mit Meldung in der Liste, bis der nächste Stand gelingt.
- **Aufbewahrung:** wie viele Stände bleiben (Vorgabe 5) und optional höchstens wie viele Tage. Der neueste Stand
  bleibt immer. Die Frist in Tagen setzt zusätzlich die tägliche System-Aufgabe „Datenstände bereinigen“ durch.
- **Zeitplan:** Über dem Reiter steht, welche [geplanten Aufgaben](#12-geplante-aufgaben) die Tabelle aktualisieren –
  für sie allein oder für ihre ganze Verbindung –, mit nächstem Termin und Link. **Zeitplan einrichten** legt eine
  vorbelegte Aufgabe an (Recht „Geplante Aufgaben: anlegen“). Automatisch gezogene Stände zeigen bei „Ausgelöst von“
  **automatisch**. Mit Zeitplan fragt der Auswertungs-Editor erst nach, wenn ein Stand älter als zwei Intervalle ist.
- **Löschen** entfernt einen Stand, **Alle Stände löschen** alle; Auswertungen darauf laufen dann erst nach dem nächsten
  Aktualisieren wieder.

Ein Stand ändert sich nie: Änderungen und Löschungen in der Quelle wirken erst mit dem nächsten Stand. Neue Spalten
kommen beim nächsten Stand dazu (vorher „Neu einlesen“). Aktualisieren und Löschen stehen im Änderungsprotokoll der
Tabelle. Den Reiter bedienen Rollen mit „Table-Connector: bearbeiten“. Einen Stand erzeugen kann ausserdem jede
Person mit Leserecht auf die Tabelle, indem sie sie im Auswertungs-Editor wählt; Löschen und Aufbewahrung bleiben dem
Table-Connector vorbehalten.

**„Anbindung entfernen“** entfernt die Tabelle aus SAFT – Einstellungen, Rechte, Menüeinträge und Datenstände. Die
Daten in der externen Datenbank bleiben unverändert.

**Ohne Verbindung:** Eine angebundene Tabelle kann ohne Datenbankverbindung bestehen – nach dem Löschen ihrer Verbindung
mit „Anbindungen behalten“ oder aus einer installierten App, deren Verbindung es hier nicht gibt (siehe
[Kapitel 15](#15-apps-fachanwendungen)). Die Liste zeigt dann **„Verbindung fehlt“**; die Tabelle ist inaktiv.
**„Verbindung zuordnen …“** (in der Liste und beim Bearbeiten; Recht „Table-Connector: bearbeiten“) wählt eine aktive
Verbindung und gleicht die Spalten mit der externen Tabelle ab wie „Neu einlesen“. Danach prüfen Sie die Spalten und
aktivieren die Tabelle. Scheitert der Abgleich (Tabelle nicht gefunden, Verbindung nicht erreichbar), bleibt sie ohne
Verbindung.

> **Rechte:** Den Table-Connector bedienen nur Rollen mit „Table-Connector: anzeigen/anlegen/bearbeiten/löschen“,
> unabhängig vom Table-Designer. Wer die Daten sehen darf, legen die Datenrechte der jeweiligen Tabelle fest.

## 11. Tabellenverknüpfungen

**Administration › Datenbank › Tabellenverknüpfungen** verbindet Tabellen **ohne Fremdschlüssel** – auch dort, wo es kein
Verknüpfungsfeld geben kann: eine SAFT-Tabelle mit einer angebundenen Tabelle, zwei angebundene Tabellen
verschiedener Verbindungen oder zwei SAFT-Tabellen, deren Zusammenhang nur in einer Nummer steckt (z. B. nach einem
Import). Nutzbar in **Auswertungen** und als **Details in der Master-Detail-Ansicht**. In den Quelldatenbanken
entsteht nichts: Auswertungen rechnen in SAFTs Datenbank, angebundene Tabellen über ihren
[Datenstand](#datenstände-für-auswertungen); die Master-Detail-Ansicht liest live.

Eine Verknüpfung zeigt wie ein Verknüpfungsfeld von **vielen auf einen**:

| Angabe | Bedeutung |
|---|---|
| Bezeichnung | erscheint im Feldbaum des Auswertungs-Editors und in der Überschrift der Details, z. B. „Person (Forschung)“ (je Sprache) |
| Quelle: Tabelle, Feld | das Feld mit dem gesuchten Wert – Ganzzahl, Text oder Auswahl |
| Ziel: Tabelle, eindeutiges Feld | SAFT-Tabelle: `id` oder ein Feld mit „eindeutig“; angebundene Tabelle: ihr Schlüssel. Nur so kann sich keine Zeile vervielfachen. Angeboten werden nur Felder, die zum Quellfeld passen (Ganzzahl zu Ganzzahl, Text zu Text). |
| Treffer | zeigt beim Anlegen, wie viele Zeilen der Quelle mit Wert ein Ziel finden, z. B. „1 840 von 1 900 (97 %)“ – ein niedriger Wert deutet auf ein falsch gewähltes Feld hin. Bei angebundenen Tabellen zählt der Datenstand. |

Im Auswertungs-Editor erscheinen die Felder der Zieltabelle unter der Bezeichnung der Verknüpfung, bis zu drei Stufen
weit und gemischt mit gewöhnlichen Verknüpfungen (z. B. „Kontakte › Person (Forschung) › Arbeitgeber › Land“). Die
Tabellenauswahl zählt die Verknüpfung als Verbindung; beim Wählen entstehen fehlende Datenstände wie gewohnt.
Werte ohne Treffer ergeben leere Zielfelder. Für die Auswertung braucht die Person wie immer das Leserecht auf jede
beteiligte Tabelle. Wird eine Verknüpfung gelöscht, nennt jede Auswertung darüber die fehlende Verknüpfung; werden
Quell- oder Zieltabelle bzw. -feld gelöscht, verschwindet die Verknüpfung mit. Änderungen stehen im
Änderungsprotokoll.

**Als Details (Master-Detail):** Unter „Details (Master-Detail)“ der **Zieltabelle** (Table-Designer bzw.
Table-Connector) stehen die Tabellenverknüpfungen zur Wahl, z. B. „Kontakte (über Tabellenverknüpfung „Person
(Forschung)“)“. Wählt man dann einen Datensatz der Zieltabelle, erscheinen darunter alle Zeilen der Quelltabelle mit
demselben Wert – live, auch zwischen SAFT-Tabelle und angebundener Tabelle oder zwei Verbindungen. **Neuer
Datensatz** in dieser Detailtabelle belegt das Quellfeld mit dem Wert vor. Anders als bei Verknüpfungsfeldern schützt
eine Tabellenverknüpfung den Zieldatensatz **nicht vor dem Löschen** (es gibt keinen Fremdschlüssel). Bei grossen
angebundenen Tabellen sollte das Quellfeld in der Quelldatenbank einen Index haben. Im
[Datenmodell](#3-menüs) erscheinen Tabellenverknüpfungen mit „⇄“ vor der Bezeichnung.

> **Rechte:** „Tabellenverknüpfungen: anzeigen/anlegen/bearbeiten/löschen“.

## 12. Geplante Aufgaben

**Administration › Betrieb › Geplante Aufgaben** listet, was SAFT nach Zeitplan selbst ausführt. Jede Aufgabe hat eine **Art**,
deren **Parameter** und einen **Zeitplan**:

| Art | Parameter | Wirkung |
|---|---|---|
| Datenstand aktualisieren | angebundene Tabelle | neuer [Datenstand](#datenstände-für-auswertungen) dieser Tabelle |
| Datenstände einer Verbindung aktualisieren | Datenbankverbindung; „Nur Tabellen, die schon einen Datenstand haben“ (Vorgabe an) | neue Stände aller (bzw. der schon genutzten) angebundenen Tabellen der Verbindung, nacheinander. Scheitert eine Tabelle, laufen die übrigen weiter; der Lauf gilt dann als fehlgeschlagen und nennt die Tabellen |
| Datenstände bereinigen (System) | – | setzt die Aufbewahrung aller Datenstände durch, auch ohne neue Aktualisierung, und räumt Stände „läuft“ auf, deren Arbeit es nicht mehr gibt; Vorgabe täglich 03:15 |
| Laufprotokoll bereinigen (System) | Läufe aufbewahren (Tage, Vorgabe 90) | löscht ältere Einträge im Laufprotokoll; Vorgabe täglich 03:30 |
| Regelprotokoll kürzen (System) | Regelprotokoll aufbewahren (Tage, Vorgabe 30) | löscht ältere Einträge unter „Letzte Ausführungen“ der Regeln; Vorgabe täglich 03:35 |
| Änderungsprotokoll kürzen (System) | Protokoll aufbewahren (Tage, Vorgabe 365); Anmeldungen aufbewahren (Tage, Vorgabe 90) | löscht ältere Einträge im Änderungsprotokoll endgültig (Kapitel 8); ausgeliefert ausgeschaltet, das Dashboard weist auf ältere Einträge hin; Vorgabe täglich 03:45 |
| Einmalige Ausführungen aufräumen (System) | Ausgeführte aufbewahren (Tage, Vorgabe 365); Nie freigegebene aufbewahren (Tage, Vorgabe 30) | löscht einmalige Läufe und Prozesse nach ihrem Ende samt Protokoll und Dateien ([Kapitel 17](#läufe-des-assistenten), „Aufbewahrung“); Vorgabe täglich 03:55 |
| Arbeiten aufräumen (System) | Arbeiten aufbewahren (Tage, Vorgabe 30) | löscht Ergebnisdateien der [Arbeiten](#arbeiten) nach 24 Stunden und beendete Arbeiten nach der eingestellten Zahl von Tagen; Vorgabe stündlich zur Minute 20 |
| Sitzungen aufräumen (System) | – | löscht abgelaufene Anmeldesitzungen (älter als die Sitzungsdauer, Vorgabe 120 Minuten) aus der Datenbank bzw. als Dateien; ersetzt das Aufräumen, das Laravel sonst nebenbei in Anfragen erledigt. Bei Sitzungen in Redis oder Memcached „übersprungen“, dort laufen sie selbst ab; Vorgabe stündlich zur Minute 40 |
| Abgelaufene Läufe abbrechen (System) | – | bricht Instanzen von [Läufen](#17-läufe-automatisierung) ab, die länger als ihre Wartezeit auf die Bestätigung der Vorschau warten oder angehalten sind; Protokollzeile „Lauf verfallen“, Mitteilung an die startende Person. Das Ergebnis nennt die abgebrochenen Läufe mit Person und Startzeit. Ohne Cron bricht der nächste Start des Laufs bzw. das Öffnen der Instanz sie ab; Vorgabe stündlich zur Minute 10 |
| Prozesse fortsetzen (System) | – | setzt [Prozesse](#19-prozesse-automatisierung) fort, deren Wartezeit um ist; das Ergebnis nennt die Zahl der fortgesetzten Prozesse. Läuft alle 5 Minuten; dieses Intervall gibt es nur für diese Aufgabe. Ohne Cron setzt das Öffnen der Liste der Prozesse, eines Prozesses oder einer Instanz die fälligen fort |
| Hilfe-Unterhaltungen und Assistent-Sitzungen aufräumen (System) | Unterhaltungen aufbewahren (Tage, Vorgabe 180) | löscht Unterhaltungen mit dem [Hilfe-Assistenten](#hilfe-assistent) und Sitzungen des Assistenten · Daten, die so lange nicht mehr fortgesetzt oder umbenannt wurden, samt ihren Nachrichten; solange die Aufgabe aktiv ist, nennt der Hilfe-Dialog unter der Liste die Frist; Vorgabe täglich 03:50 |
| Datenbank sichern (System) | Dateien aus Dateifeldern mitsichern (Vorgabe an) | Sicherung wie `php artisan db:backup` nach `storage/backups`, die Dateien aus Dateifeldern als ZIP daneben (nur wenn sie auf dem Server liegen); scheitert sie, nennt der Lauf den Grund und die Glocke meldet es den Super-Admins; Vorgabe täglich 02:30 |
| Sicherungen aufräumen (System) | Sicherungen aufbewahren (Tage, Vorgabe 14); mindestens behalten (Vorgabe 3) | löscht ältere Sicherungen in `storage/backups` (eine Sicherung und ihr ZIP zählen als eine), die neuesten bleiben immer; Vorgabe täglich 02:45 |
| App sichern | App (leer: alle aktiven Apps); Dateien mitsichern (Vorgabe an); mindestens behalten (Vorgabe 7); Sicherungen aufbewahren (Tage, Vorgabe 30) | sichert die Daten jeder App einzeln nach `storage/backups/apps` ([Sicherungen je App](#15-apps-fachanwendungen)); während der Sicherung ist die App nur lesbar; ist sie gesperrt oder läuft dort ein Import oder eine andere schreibende Arbeit, wird sie übersprungen und beim nächsten Termin gesichert; ab Werk eine Aufgabe für alle Apps, täglich 02:50, die sich ändern und löschen lässt |
| Prozess starten | Lauf (Läufe für alle der App; persönliche Läufe plant ihre Eigentümerin am Lauf selbst) | startet den Lauf mit den Vorgaben seiner Parameter, ein Lauf für alle ohne Person mit seiner Freigabe; übersprungen, wenn der Lauf abgeschaltet ist, schon eine Instanz offen ist oder bei einem persönlichen Lauf das Konto der Eigentümerin deaktiviert oder gelöscht ist oder ihr das Recht fehlt; gehört zur App des Laufs ([Kapitel 17](#17-läufe-automatisierung)) |
| Dateien aufräumen (System) | – | löscht verwaiste Dateien aus Dateifeldern: Uploads aus abgebrochenen Formularen, Dateien von Datensätzen, die es nicht mehr gibt, und Dateien ohne Eintrag – jeweils erst nach 24 Stunden; fehlende Dateien nennt der Lauf nur; Vorgabe täglich 03:00 |
| App-Daten zurücksetzen (System) | Apps (die installierten Demo-Apps, mit dem Namen ihrer App); vorher sichern (Vorgabe an) | löscht die **Daten** der gewählten Apps und lädt den Auslieferungsstand neu – Tabellen, Menüs, Auswertungen und Rechte bleiben; angehängte Dateien der Demo-Tabellen werden gelöscht (vorher mitgesichert). Für öffentliche Demos; ausgeliefert ausgeschaltet und nur wirksam, wenn der Server es mit `DEMO_RESET=true` erlaubt (sonst „übersprungen“); Vorgabe täglich 04:00 |

Die Liste ist nach dem **angezeigten Namen** sortiert, in der Sprache der Person (Umlaute wie der Grundbuchstabe); über
den Spaltenkopf „Name“ lässt sie sich umkehren (zweiter Klick; der erste sortiert ausdrücklich aufsteigend). Das
**Suchfeld** über der Liste findet Aufgaben über den Namen und die Beschreibung darunter, ohne Gross-/Kleinschreibung,
z. B. „sichern“ oder den Namen einer Tabelle.

Plugins können weitere Arten mitbringen; sie erscheinen unter **Neu** bei „Art“. Das Beispiel-Plugin *Lager-Tafel* bringt
**Lager: Inventur-Erinnerung** (meldet Bestände, die seit einer einstellbaren Zahl von Tagen nicht gezählt wurden, im
Laufprotokoll) und **Lager: Mindestbestand melden** (Meldung in die Glocke an alle Personen mit dem Recht
*Lager-Tafel: Lagerspiegel anzeigen*, wenn Artikel unter dem Mindestbestand liegen). Aufgaben eines ausgeschalteten oder
ruhenden Plugins werden übersprungen.

Für dieselbe Tabelle oder Verbindung sind mehrere Aufgaben möglich, z. B. werktags 06:00 und zusätzlich sonntags.
**System-Aufgaben** lassen sich anpassen und abschalten, aber nicht löschen; fehlen sie, legt `php artisan db:seed` sie
wieder an.

**Zeitplan:** stündlich (zur Minute …), alle N Stunden (2, 3, 4, 6, 8 oder 12, ab Uhrzeit – z. B. ab 06:00 alle
4 Stunden: 06, 10, 14, 18, 22, 02 Uhr), täglich, werktags (Mo–Fr) oder wöchentlich (Tag und Uhrzeit), in der Zeitzone
der Anwendung. Bei der Zeitumstellung gilt die Uhrzeit der Wanduhr; eine Uhrzeit, die es nicht gibt (02:30 im März),
läuft eine Stunde später. War der Server aus, wird ein verpasster Termin **einmal** nachgeholt. „Aktiv“ aus: Die
Aufgabe läuft nicht mehr nach Zeitplan.

**Jetzt ausführen** (Liste oder Bearbeiten) startet eine Aufgabe sofort, der Zeitplan bleibt. Der Reiter **Läufe** zeigt
jede Ausführung mit Zeit, Auslöser (Zeitplan, von Hand, Konsole), Status, Dauer und Meldung. Eine Aufgabe läuft nie
doppelt: Läuft sie noch, wird der neue Lauf „übersprungen“; ebenso, wenn dieselbe Tabelle gerade von Hand aktualisiert
wird.

**Fehlschlag untersuchen:** Bei einem unerwarteten Fehler nennt die Meldung nur eine **Referenz**, z. B. „Die Aufgabe
ist fehlgeschlagen (Referenz K7Q2M9XA)“ – technische Einzelheiten können Pfade, Tabellennamen und Werte enthalten. Wer
das Recht *Geplante Aufgaben: technische Details sehen* hat (Super-Admins immer), öffnet sie beim Lauf mit **Details**:
Fehler, Meldung, Ort im Programm, Ursachen und Ablauf. Ausführlicher steht derselbe Fehler unter der Referenz in der
Logdatei auf dem Server (`storage/logs/laravel.log`).

**Systemprotokoll:** *Administration › Betrieb › Systemprotokoll* (Recht *Systemprotokoll: anzeigen*; Super-Admins immer) zeigt
die neuesten Einträge dieser Logdatei, höchstens 500 und bei grossen Dateien nur deren Ende: Zeit, Stufe (Fehler,
Warnung, Info …), Meldung und Referenz. Suche (auch nach einer Referenz) und Filter nach Stufe grenzen ein,
**Anzeigen** öffnet einen Eintrag vollständig, **Ausschnitt herunterladen** speichert den gelesenen Teil. Aus den
Details eines Laufs führt **Im Systemprotokoll anzeigen** direkt dorthin. Die Einträge können Pfade, SQL mit Werten,
E-Mail- und IP-Adressen enthalten; jeder Aufruf steht im Änderungsprotokoll.

**Benachrichtigung:** Schlägt eine Aufgabe fehl, erhalten **alle Super-Admins** eine Benachrichtigung (Glocke, in ihrer
Sprache) – beim ersten Fehlschlag und wieder, wenn sie danach erstmals gelingt; wiederholte Fehlschläge dazwischen
zählt die Spalte „Fehlschläge in Folge“. Das Dashboard-Widget **Geplante Aufgaben** zeigt eine Ampel (alles in
Ordnung, fehlgeschlagene Aufgaben, Scheduler läuft nicht) und die letzten Läufe.

**Voraussetzung:** Ausgeführt werden die Aufgaben vom Laufzeitplaner (Scheduler) über einen Cron-Eintrag auf dem
Server oder, wo das Hosting keinen Cron bietet, über den Web-Cron (siehe
[Systemadministration](SYSADMIN_GUIDE.de.md#4-geplante-aufgaben-und-cron)). Fehlt beides, steht über der Liste
„Geplante Aufgaben werden zurzeit nicht ausgeführt“.

**Web-Cron einrichten:** In den **globalen Einstellungen**, Reiter **Web-Cron**, erzeugt **Token erzeugen** ein
Token und schaltet den Web-Cron ein. Token und Adresse mit Token stehen danach **einmal** zum Kopieren da; nach dem
Verlassen der Seite lässt sich das Token nur noch erneuern (das alte gilt dann sofort nicht mehr) oder löschen. Beim
externen Dienst tragen Sie die Adresse ein und geben das Token als Kopfzeile `Authorization: Bearer <Token>` mit
(bei cron-job.org unter „Headers“: Key `Authorization`, Value `Bearer <Token>`; die HTTP-Authentifizierung mit
Benutzer und Passwort bleibt leer) oder hängen es als `?token=…` an die Adresse. **Zeitbudget** und
**Mindestabstand** bleiben in der Regel leer. Der Abschnitt zeigt, welches Token gilt, wann der Web-Cron zuletzt
aufgerufen wurde und mit welchem Ergebnis (Aufgaben, davon fehlgeschlagen, Arbeiten, Dauer); der Zeitpunkt steht auch
über der Liste der geplanten Aufgaben. Ist zusätzlich ein Token in der `.env` des Servers gesetzt, bleibt der
Web-Cron damit erreichbar, auch wenn er hier ausgeschaltet ist – die Seite weist darauf hin. Nötig ist das Recht
„Globale Einstellungen: bearbeiten“.

> **Rechte:** „Geplante Aufgaben: anzeigen/anlegen/bearbeiten/löschen“; „Jetzt ausführen“ mit „bearbeiten“. Für das
> Widget zusätzlich „Dashboard-Widget: Geplante Aufgaben (Status)“. Änderungen an Aufgaben stehen im
> Änderungsprotokoll.

**App:** Aufgaben zu einer Tabelle gehören zu deren [App](#15-apps-fachanwendungen); für andere Aufgaben wählen
Sie die App. System-Aufgaben gehören zu keiner App.

### Arbeiten

Lange Arbeiten erledigt SAFT in kurzen Schritten mit gespeichertem Zwischenstand, damit sie an keinem Zeitlimit des
Webservers scheitern. Arten: **Exportieren** (Liste als Excel oder CSV), **Daten importieren** (prüfen, dann
einspielen; bei Fehler oder Abbruch alles zurück), **Dokumente erstellen** (Sammelaktion, E-Mails nach jedem
gespeicherten Schritt), **Datenstand ziehen** (Table-Connector), **Berechnete Felder neu berechnen** (nach einer
Formeländerung im Table-Designer oder `php artisan computed:recompute`, siehe
[Systemadministration](SYSADMIN_GUIDE.de.md#4-geplante-aufgaben-und-cron)) sowie **Datenmodell anwenden**
(Seite [App gestalten](#15-apps-fachanwendungen)). Dazu **App sichern** (siehe [Apps](#15-apps-fachanwendungen)). Plugins können eigene Arten mitbringen.

**Starten und kurz mitarbeiten:** Eine Aktion wie „Exportieren“ startet die Arbeit und arbeitet einige Sekunden im
Hintergrund der Anfrage mit. Ist sie dann fertig – der Normalfall bei kleinen Mengen –, bekommt die Person das Ergebnis
wie gewohnt (Download, Meldung). Sonst führt SAFT sie auf die Seite der Arbeit. Grenzen wie 500'000 Zeilen je Export
schützen nur noch vor Versehen, nicht vor Zeitlimits.

**Administration › Betrieb › Arbeiten** (Recht *Arbeiten: alle sehen*) listet die Arbeiten aller Personen, im Reiter
**Meine** nur die eigenen. Ohne dieses Recht sieht jede Person ihre eigenen Arbeiten über **Meine Arbeiten** im
Benutzermenü. Spalten: Art mit Beschreibung, gestartet von (*System* für Arbeiten aus der Konsole), App, Status
(wartet, läuft, fertig, fehlgeschlagen, abgebrochen), Fortschritt, gestartet, Dauer und Meldung. Solange etwas läuft,
aktualisiert sich die Liste selbst.

**Wie eine Arbeit läuft:** Solange die startende Person die Seite der Arbeit offen hat, treibt ihr Browser sie voran.
Schliesst sie die Seite, übernimmt der Scheduler nach 30 Sekunden, und die Glocke meldet am Ende „fertig“ oder
„fehlgeschlagen“. Mit einem Queue-Worker (`WORK_DRIVER=queue`, siehe
[Systemadministration](SYSADMIN_GUIDE.de.md#4-geplante-aufgaben-und-cron)) treibt dieser jede Arbeit gleich nach dem
Start, und die Seite zeigt nur noch an („Läuft im Hintergrund.“). Lange, unteilbare Schritte wie eine KI-Anfrage
führt der Browser nur aus, wenn sich das Zeitlimit von PHP anheben lässt; sonst übernimmt der Scheduler. Bricht ein Schritt ab (etwa am Zeitlimit des Servers), setzt der nächste beim gespeicherten Stand
fort; bricht derselbe Schritt dreimal ab, gilt die Arbeit als fehlgeschlagen. Im Hintergrund läuft eine Arbeit mit den
Rechten der startenden Person – unter *Ansicht als Rolle* mit den gewählten Rollen und der gewählten Person – und in der App, in der sie
gestartet wurde. Ohne Scheduler (Cron) laufen Arbeiten nur bei offener Seite weiter.

**Abbrechen:** eigene Arbeiten immer, fremde mit dem Recht *Arbeiten: fremde abbrechen*. Eine wartende Arbeit endet
sofort, eine laufende nach dem aktuellen Schritt. Was eine schreibende Arbeit bis dahin geändert hat, bleibt: Jeder
Schritt wird ganz oder gar nicht gespeichert. Zwei Arten räumen beim Abbruch oder Fehlschlag hinter sich auf: Der
**Datenimport** löscht alle angelegten Datensätze (alles oder nichts), der **Datenstand** verwirft die halbe Kopie.

**Ergebnisse:** Liefert eine Arbeit eine Datei, steht sie 24 Stunden unter **Ergebnis herunterladen** bereit – für die
startende Person und mit *Arbeiten: alle sehen*. Die System-Aufgabe **Arbeiten aufräumen** löscht danach die Datei und
nach 30 Tagen die Arbeit selbst.

**Fehlschlag:** Wie bei den Aufgaben nennt die Meldung eine Referenz; **Details** (Recht *Arbeiten: technische Details
sehen*) zeigt Fehler, Ort und Ablauf. Das Dashboard-Widget **Geplante Aufgaben** meldet Arbeiten, die seit über
10 Minuten keinen Fortschritt machen (meist läuft dann der Scheduler nicht), und Arbeiten, die in den letzten
24 Stunden fehlgeschlagen sind. Start, Ende, Abbruch und Fehlschlag stehen im Änderungsprotokoll.

---

## 13. KI-Funktionen

SAFT hat Assistenten, die Beschreibungen in eigenen Worten umsetzen. Sie schlagen nur vor: Das Ergebnis
landet im Editor bzw. Formular, wird dort geprüft und erst mit **Speichern** bzw. **Erstellen** wirksam.

Die Assistenten für Auswertungen, Tabellen, Dokumentvorlagen und Läufe arbeiten in einem **Fenster rechts neben dem Editor**,
das der Knopf **Assistent** in der Kopfzeile der Seite öffnet und schliesst; beim Anlegen ist es offen. Der Editor
bleibt daneben bedienbar, auf schmalen Bildschirmen liegt das Fenster darüber. Es zeigt das Gespräch als Verlauf mit
Anfragen, Rückfragen und übernommenen Vorschlägen. Eine Rückfrage bestätigt **Ja, so machen** oder **Antworten** bei
leerem Feld; bietet sie Antwortknöpfe an, ist ein Klick die Antwort und ein leeres Feld die erste Antwort; **Rückgängig** stellt den Stand vor dem letzten Vorschlag her, **Neu beginnen** beginnt ein neues
Gespräch. Zu einer gespeicherten Auswertung, Tabelle oder Vorlage bleibt das Gespräch der Person erhalten, auch nach
dem Neuladen; alte Gespräche löscht die System-Aufgabe „Hilfe-Unterhaltungen und Assistent-Sitzungen aufräumen“.

| Assistent | Wo | Recht | Kann |
|---|---|---|---|
| **Auswertungen** | Auswertungs-Editor, Knopf **Assistent** („Auswertung beschreiben“) | KI-Assistent: Auswertungen | Grundtabelle, Zeilen, Spalten, Werte, Filter, Sortierung, Anzahl Zeilen und Darstellung wählen, auch einen Zeitstrahl mit Beginn, Ende, Marke und Farbfeld; in Listen Werte von Kind-Datensätzen als Liste in einer Spalte (z. B. alle OE je Vorhaben); berechnete Werte und Spalten sowie Kennzahlen aus Werten mit Formeln bilden; in Listen eine berechnete Spalte filtern (z. B. Tage überfällig grösser als 0, Zahlungsziel bis heute); Rückfragen stellen; einen Vorschlag auf Zuruf ändern |
| **Tabellen** | Table-Designer, Knopf **Assistent**: beim Anlegen „Tabelle beschreiben“, bei bestehenden Tabellen „Mit KI anpassen“ | KI-Assistent: Table-Designer | Neue Tabelle mit App (im Text genannt, sonst die gewählte; ist beides offen, fragt er nach), Menügruppe dieser App, Symbol, Feldern, Typen (auch Dateifelder mit Arten, Grösse und Anzahl), Auswahloptionen, Verknüpfungen zu bestehenden Tabellen, berechneten Feldern mit Formel (im selben Datensatz, z. B. `round(menge * preis, 2)`), Feldregeln (Minimum/Maximum, Länge, E-Mail, URL) und Bezeichnungen in allen vier Sprachen. Bei bestehenden Tabellen im Gespräch (Rückfragen und Hinweise erscheinen im Verlauf, ein weiterer Wunsch verfeinert den Vorschlag, **Übernehmen** am Vorschlag führt ihn aus; ein noch nicht übernommener Vorschlag bleibt auch nach dem Neuladen übernehmbar): neue Felder – auch berechnete mit Bedingungen und Summen über Kind-Tabellen, z. B. „Anzahl Positionen über 2 Stück“ = `sum(positionen.menge > 2)`, und mit Ergebnis *Datum* bzw. *Datum und Uhrzeit*, z. B. „Fällig am“ = `add_days(rechnungsdatum, 30)`, „Erste Lektion“ = `min(lektionen.datum)` oder „Kursdauer in Tagen“ = `days_between(beginn, ende) + 1` (in der Vorschau „Berechnet, Datum“; `today()` und `now()` schlägt er für berechnete Felder nicht vor, „überfällig“ gehört in eine Auswertung); jede Formel wird vor dem Vorschlag wie von Hand geprüft, auch ob sie zur Ergebnisart passt –, auf Wunsch ein anderes Symbol, Bezeichnungen, Pflicht/eindeutig/durchsuchbar/sortierbar, weitere Auswahloptionen, Anzeigefelder von Verknüpfungen, Feldregeln setzen oder entfernen und neue Tabellenregeln (z. B. „Lieferdatum nicht vor Bestelldatum“). Eine Regel auf dieselben zwei Felder ersetzt die vorhandene; widersprüchliche oder nie erfüllbare Regeln schlägt er nicht vor, sondern erklärt, warum. Typ ändern, umbenennen, löschen, vorhandene Regeln ändern oder entfernen und eigene Regelmeldungen bleiben Handarbeit. **Feldbeschreibungen** schlägt er bei neuen Feldern vor, wo die Bezeichnung nicht für sich spricht, und ergänzt oder ändert sie auf Wunsch bei bestehenden („Beschreibe die Felder“) – in der Sprache, in der Sie schreiben; die übrigen Sprachen zeigen diesen Text, bis Sie sie von Hand nachtragen |
| **Dokumentvorlagen** | Dokumentvorlage anlegen oder bearbeiten, Knopf **Assistent** („Vorlage beschreiben“) | KI-Assistent: Dokumente (App-Recht) | Empfänger, Inhalt (HTML mit Platzhaltern), Dateiname und auf Wunsch die E-Mail schreiben bzw. auf Zuruf ändern, beim Anlegen auch den Namen; nutzt nur Felder der Grundtabelle, ihrer Verknüpfungen und Kind-Tabellen und rechnet nie selbst (Summen kommen aus berechneten Feldern); Rückfragen stellen. Nie das Briefpapier (siehe [Kapitel 16](#16-dokumente)) |
| **App gestalten** | Seite **App gestalten** (Apps › „Neue App gestalten“ bzw. Zeilenaktion „Gestalten“) | KI-Assistent: App-Designer (neue App) bzw. KI-Assistent: App gestalten (App-Recht) | Entwirft das Datenmodell einer neuen App Tabelle für Tabelle oder ergänzt eine bestehende um Tabellen und Felder, mit Fachkonzept der App; prüft nach jedem Schritt; die Person erzeugt die App bzw. wendet die Ergänzungen an. In den weiteren Schritten Auswertungen, Menüs, neue Rollen (ohne Mitglieder), inaktive Kopien der Muster und Gruppen der Läufe und Prozesse und inaktive Dokumentvorlagen mit Inhalt vom Vorlagen-Assistenten; im Schritt Testdaten erfundene Datensätze für leere Tabellen. Sieht keine Datensätze ([Kapitel 15](#15-apps-fachanwendungen)) |
| **Läufe** | Lauf erstellen, neuer persönlicher Lauf und Lauf bearbeiten, Knopf **Assistent** | KI-Assistent: Automatisierung (App-Recht) | Baut oder ändert den ganzen Lauf im Editor Schritt für Schritt (Auswahl, Schritte je Treffer, Entscheidungen, Vorschau, Parameter), prüft ihn nach jedem Schritt und macht einen Probelauf ohne Wirkung; die Person übernimmt ihn ins Formular und speichert ihn dort. Sieht keine Anzahlen und keine Werte ([Kapitel 17](#assistent-für-läufe)) |
| **Regeln** | Regel erstellen und Regel bearbeiten, Knopf **Assistent** | KI-Assistent: Automatisierung (App-Recht) | Baut oder ändert eine Regel aus Worten (Auslöser, Bedingung, Zeitpunkt, Aktionen), prüft sie nach jedem Schritt und erklärt sie auf Wunsch; die Person übernimmt sie ins Formular, speichert und gibt sie frei. Sieht keine Datensätze ([Kapitel 18](#assistent-für-regeln)) |
| **Prozesse** | Prozess erstellen und Prozess bearbeiten, Knopf **Assistent** | KI-Assistent: Automatisierung (App-Recht) | Baut oder ändert einen Prozess aus Worten (Parameter, Auslöser, Warten, Aufgaben für Menschen, Bedingungen, Befehle), prüft ihn nach jedem Schritt, probiert bis zum ersten Wartepunkt und erklärt ihn auf Wunsch; die Person übernimmt ihn ins Formular, speichert und gibt ihn frei. Sieht keine Datensätze ([Kapitel 19](#assistent-für-prozesse)) |
| **Formeln** | In jedem Formeleditor: Zeile „Beschreiben Sie, was die Formel tun soll“ mit **Vorschlagen**, dazu **Formel erklären** | KI-Assistent: Formeln (App-Recht) | Schreibt aus einer Beschreibung eine Formel für genau diese Stelle (Funktionen und Schreibweise der Stelle, z. B. `[Bezeichnung]` in Auswertungen) und erklärt eine vorhandene Formel in Worten. Gezeigt wird nur eine Formel, die die Prüfung der Stelle besteht (eine Korrekturrunde); sonst erscheint der Grund oder eine Rückfrage, und die Formel bleibt. Das Modell sieht Namen, Beschriftungen, Datentypen und Beschreibungen der Felder, Auswahlwerte nur mit „Werte von Auswahlfeldern übertragen“, nie Datensätze und nie das Beispiel. Die KI speichert nichts; eine Anfrage zählt für das Tageslimit und steht im Änderungsprotokoll |
| **Hilfe** | Knopf **?** in der Kopfzeile | KI-Assistent: Hilfe | Beantwortet Fragen zur Bedienung aus den Handbüchern, die die Person sehen darf, mit Verweisen auf die Abschnitte; schlägt nichts vor und ändert nichts |
| **Assistent · Daten** | Knopf mit **Stern** in der Kopfzeile | KI-Assistent: Daten bearbeiten (App-Recht) | Beantwortet Fragen zu den Daten der aktuellen App aus Datenmodell und Menü, prüft Bedingungen und Formeln, zählt Datensätze und ermittelt Kennzahlen, zeigt Zahlen als Karten mit Link in die gefilterte Datenansicht, gibt Anleitungen mit Links auf die Seiten; schlägt Läufe und Prozesse vor, die erst nach der Freigabe durch die Person etwas ändern ([Kapitel 17](#läufe-des-assistenten), [Kapitel 19](#prozesse-des-assistenten)); Datensätze sieht nur die Person (Abschnitt *Assistent · Daten* unten) |

### Einrichten

1. **Anbieter vorbereiten:** Für Anthropic einen API-Schlüssel in der Claude Console (*API Keys*) anlegen; ein
   Claude-Abo (Pro/Max) allein genügt nicht, die API wird getrennt nach Verbrauch abgerechnet. Alternativ Amazon
   Bedrock oder Google Vertex AI (Einrichtung siehe [Systemadministration](SYSADMIN_GUIDE.de.md#5-ki-funktionen)).
2. **Administration → Anwendung → Globale Einstellungen → Reiter KI-Assistenten:**

   | Einstellung | Bedeutung |
   |---|---|
   | **KI-Assistent einschalten** | Hauptschalter für die Assistenten für Auswertungen, Tabellen, Dokumentvorlagen, Läufe und Regeln, „App gestalten“ und den Assistenten · Daten |
   | **Anbieter, Modell** | Anthropic, Amazon Bedrock oder Google Vertex AI; Modell-ID, z. B. `claude-opus-5-5` (bei Bedrock mit Präfix `anthropic.`). Ohne Eintrag gilt die `.env` |
   | **Denktiefe** | Niedrig, Mittel (Vorgabe), Hoch – höher ist gründlicher, aber langsamer und teurer |
   | **API-Schlüssel** | Wird verschlüsselt gespeichert und nie wieder angezeigt; leer lassen behält ihn, „Gespeicherten Schlüssel löschen“ entfernt ihn. Im Änderungsprotokoll erscheint er maskiert |
   | **Region der Verarbeitung** | Optional (Anthropic), z. B. `us`; leer = Vorgabe des Workspace |
   | **Anfragen pro Person und Tag** | Standard für alle (Vorgabe 50) |
   | **Werte von Auswahlfeldern übertragen** | Verbessert Filter wie „nur Stammkunden“, gibt aber die Einträge der Auswahllisten an den Anbieter weiter |
   | **Hilfe-Assistent einschalten** | Eigener Schalter für den Hilfe-Assistenten, unabhängig vom Hauptschalter oben |
   | **Hilfe-Assistent kennt das Datenmodell** | Schickt zusätzlich die Tabellen und Felder mit, die die Person sehen darf (für Fragen wie „Wo erfasse ich Lieferanten?“); Vorgabe aus |
   | **Schwelle für kleine Anzahlen** (Bereich *Assistent · Daten*) | Bei personenbezogenen Tabellen sieht das KI-Modell Anzahlen von 1 bis unter diesem Wert nur als „weniger als …“ und weder Summe und Durchschnitt noch kleinste oder grösste Werte; Vorgabe 5, 0 = aus (siehe [Assistent · Daten](#assistent--daten)) |
   | **Token-Budget je Gespräch** | Höchstens so viele Tokens (Eingabe und Ausgabe) je Sitzung des Assistenten · Daten; danach beginnt die Person eine neue Sitzung. Vorgabe 200 000, 0 = ohne Grenze |
   | **Modell je Assistent** | Eigenes Modell für Hilfe, Auswertungen, Tabellen, Dokumentvorlagen, App-Designer, Assistent · Daten, Automatisierung oder Formeln; leer = das Modell oben. Ein schlankes Modell genügt oft für Hilfe, Auswertungen und Vorlagen |

3. **Verbindung testen** prüft Schlüssel und Modell über die kostenlose Modell-Abfrage des Anbieters, ohne zu speichern.
4. **Rechte vergeben:** *KI-Assistent: Auswertungen*, *KI-Assistent: Table-Designer* bzw. *KI-Assistent:
   Dokumente* (je App) an die gewünschten Rollen.
   Für den Hilfe-Assistenten: *KI-Assistent: Hilfe*. Für den Assistenten · Daten: *KI-Assistent: Daten bearbeiten*
   über eine Rolle der App (oder ein Profil für alle Apps).
   Für die Assistenten der Läufe und Regeln: *KI-Assistent: Automatisierung* (je App), zusätzlich zu *Prozesse:
   verwalten* bzw. *Prozesse: eigene Automatisierungen*.
   Für „App gestalten“: *KI-Assistent: App gestalten* (je App, dazu Tabellen anlegen); für eine neue App
   *KI-Assistent: App-Designer* über ein Profil.
   Für die KI-Hilfe im Formeleditor: *KI-Assistent: Formeln* (je App; Recht der Stelle wie bisher).
5. **Limit je Person** (optional): unter **Benutzer** im Feld **KI-Anfragen pro Tag** – leer = Standard, 0 = gesperrt.
   Das Limit gilt gemeinsam für alle Assistenten.

### Was übertragen wird – Datenschutz

- **Übertragen** werden der eingegebene Text, die letzten Gesprächsrunden (für Nachfragen wie „nur 2026“) und das
  **Datenmodell**: beim Auswertungs-Assistenten die Tabellen und Felder, die die Person auswerten darf (Bezeichnungen,
  technische Namen, Typen, Verknüpfungen; Werte von Auswahlfeldern nur mit der Einstellung oben), beim
  Tabellen-Assistenten der Aufbau der Tabellen des Table-Designers (beim Anlegen aller Apps, je mit ihrer App, dazu die
  Apps, ihre Menügruppen und die Namen der verfügbaren Symbole; beim Anpassen nur die App der Tabelle).
- **App gestalten:** die Beschreibung, die letzten Gesprächsrunden, das **Fachkonzept** der App, der Entwurf, Name,
  Beschreibung und Tabellen der App mit Feldern (Namen, Typen, Verknüpfungen, Formeln), die freigegebenen Tabellen
  anderer Apps und die Prüfergebnisse. Keine Datensätze. Beim Erzeugen bzw. Ergänzen gehen die neuen Bezeichnungen zum
  Übersetzen an den Anbieter. In den weiteren Schritten zusätzlich die vorhandenen Auswertungen, der Menübaum der App, die Rollen der App mit ihren Rechten und der Anzahl Mitglieder (keine Namen) bzw. die Vorlagen der App mit Grundtabelle. Im Schritt Automatisierung die Muster, die Tabellen der App, ihre Rollen und Gruppen und die Regeln, Läufe und Prozesse der App mit Schlüssel, Name, Art, Gruppe und Stand – ohne ihren Inhalt – und die Startrechte der Rollen; beim Bauen einer Regel, eines Laufs oder Prozesses aus Worten zusätzlich deren Entwurf. Im Schritt Testdaten je Tabelle die Felder mit Pflicht, Grenzen und Auswahlwerten, die Tabellenregeln und Ihr Hinweis – keine Datensätze, auch keine Stammdaten, auf die SAFT verknüpft.
- **Fachkonzept beim Auswertungs-Assistenten:** Hat die Person in der aktuellen App *KI-Assistent: App gestalten*,
  geht das Fachkonzept der App mit; der Hinweis über dem Eingabefeld nennt es.
- **Assistent für Läufe:** die Anfrage, die letzten Gesprächsrunden, der Lauf im Editor (Definition ohne Datensätze), das
  Fachkonzept der App (falls hinterlegt),
  die Tabellen und Felder, die die Person sehen darf (Werte von Auswahlfeldern nur mit der Einstellung oben), sowie
  Prüfergebnisse und Fehlercodes des Probelaufs. Keine Datensätze und keine Anzahlen: Die Zahlen unter der Antwort
  zeigt SAFT nur der Person.
- **Assistent: Antrag prüfen:** die Fragen der prüfenden Person, die letzten Gesprächsrunden, die beantragte Version
  des Laufs (Definition ohne Datensätze) mit Name und Beschreibung, die Notiz zum Antrag, das Fachkonzept der App
  (falls hinterlegt) sowie die Tabellen und Felder, die die prüfende Person sehen darf. Nicht übermittelt wird, wer
  den Antrag gestellt hat; keine Datensätze, keine Anzahlen, keine Instanzen und kein Protokoll. Die Notiz ist freier
  Text der Antragstellerin: Was sie dort schreibt, geht an den Anbieter.
- **Assistent für Regeln:** die Anfrage, die letzten Gesprächsrunden, die Regel im Editor (Definition ohne
  Datensätze), das Fachkonzept der App (falls hinterlegt), die Tabellen und Felder, die die Person sehen darf, und die
  Prüfergebnisse. Keine Datensätze und keine Anzahlen.
- **Assistent für Prozesse:** die Anfrage, die letzten Gesprächsrunden, der Prozess im Formular (Definition ohne
  Datensätze), das Fachkonzept der App (falls hinterlegt), die Tabellen und Felder, die die Person sehen darf, die
  Namen der Rollen, Prozesse, Auswertungen und Dokumentvorlagen der App sowie Prüfergebnisse und Fehlercodes des
  Probelaufs. Keine Datensätze und keine Anzahlen.
- **Hilfe-Assistent:** die Frage, die letzten sechs Nachrichten der Unterhaltung, Titel und Adresse der Seite, auf
  der die Person gerade ist, und die Handbücher, die sie in der Online-Hilfe sieht (Anwenderhandbuch, Häufige Fragen,
  mit einem Administrationsrecht das Administratorhandbuch), ihre **eigenen Rollen und Rechte** (damit der Assistent
  sagen kann, welches Recht für etwas fehlt – in der Rollen-Simulation die der simulierten Rolle) und ihr **Menü** (Pfade
  und Adressen der Einträge, die sie sieht); mit dem Schalter oben
  zusätzlich das Datenmodell wie beim Auswertungs-Assistenten.
- **Assistent · Daten:** die Frage, die letzten zehn Fragen der Sitzung mit den Ergebnissen seiner Werkzeuge,
  Beschreibung und Handbuch der App, auf Abruf das Datenmodell der App wie beim Auswertungs-Assistenten (mit
  Feldbeschreibungen) und die Bezeichnungen der Menüeinträge der Person, das Ergebnis geprüfter Bedingungen
  (gültig oder Fehlertext) sowie **Anzahlen und Kennzahlen** (Anzahl, gefüllt, verschiedene Werte, kleinster und
  grösster Wert bei Zahl und Datum, Summe und Durchschnitt bei Zahlen, mit *Werte von Auswahlfeldern übertragen* auch die Verteilung); bei
  personenbezogenen Tabellen nur gemindert (siehe [Assistent · Daten](#assistent--daten)). Kleinster und grösster Wert sind
  einzelne Werte aus den Datensätzen (z. B. der höchste Rechnungsbetrag); kennzeichnen Sie Tabellen, bei denen das
  heikel ist, als *Personenbezogen*. Beim Vorschlagen eines
  Laufs zusätzlich das Prüfergebnis des Entwurfs, die Zahlen aus Zählung und Probelauf und Fehler als Code mit Feld
  und Anzahl, nie Werte. Bei einer Auswahlkarte nur die Anzahl der Treffer und nach der Wahl ein Verweis wie `r1`,
  nie der Datensatz.
- **Nie übertragen** werden Datensätze, Ergebnisse von Auswertungen, Benutzerdaten oder Zugangsdaten.
- Über dem Eingabefeld sehen die Personen, an welchen Anbieter ihre Beschreibung geht.
- Für den Vertrag mit dem Anbieter (Auftragsverarbeitung, Speicherort) ist die Organisation zuständig; die **Region der
  Verarbeitung** bzw. die Wahl von Bedrock oder Vertex in einer bestimmten Region helfen dabei.

### Wie ein Vorschlag entsteht

Der Assistent schickt dem Modell drei Dinge:

1. **Feste Anweisungen** (Systemanweisung, im Quellcode hinterlegt). Sie erklären den Aufbau einer Auswertung bzw.
   Tabelle, die Schreibweise der Feldreferenzen, die erlaubten Filter, Formeln und Darstellungen sowie Regeln wie
   „nur Tabellen und Felder aus dem Datenmodell verwenden“, „bei Unklarheit eine kurze Rückfrage stellen“ oder
   „gespeicherte Felder wie *Einkaufswert* einer Formel vorziehen“.
2. **Das Datenmodell** (siehe oben). Es wird beim Anbieter einige Minuten zwischengespeichert; Folgeanfragen sind
   dadurch schneller und günstiger.
3. **Die Anfrage** mit Datum, Sprache und dem aktuellen Stand des Editors – so ändert „als Linie“ den bestehenden
   Vorschlag, statt neu zu beginnen.

Das Modell antwortet in einem **festen JSON-Schema** (keine freie Antwort). SAFT prüft den Vorschlag wie jede Eingabe
von Hand: Gibt es Tabellen und Felder, darf die Person sie verwenden, passen Filter, Formeln und Darstellung? Fehler
gehen **einmal** zur Korrektur an das Modell zurück; ist der Vorschlag danach noch ungültig, meldet SAFT „Kein gültiger
Vorschlag“ und ändert nichts. Das Modell kann also nichts anlegen, was die Person nicht auch von Hand dürfte.

**Gute Beschreibungen** nennen, was gezählt oder summiert wird, wonach gruppiert und gefiltert wird und wie das Ergebnis
aussehen soll: „Einkaufsvolumen je Lieferant für 2026, absteigend, als Balken“. Mehrdeutige Begriffe („Umsatz“ in
einem Lager) beantwortet der Assistent mit einer Rückfrage. Was im Datenmodell fehlt, kann er nicht erfinden – dann
hilft ein zusätzliches (berechnetes) Feld im Table-Designer, z. B. *Einkaufswert* = `round(menge * einkaufspreis, 2)`.

### Hilfe-Assistent

Der Hilfe-Assistent beantwortet Fragen zur Bedienung, z. B. „Wie exportiere ich eine Tabelle nach Excel?“. Er antwortet
nur aus den Handbüchern, die die Person in der Online-Hilfe sieht, in der Sprache der Oberfläche, und verweist auf die
Abschnitte; ein Klick öffnet den Abschnitt in der Dokumentation. Bei Fragen wie „Wo kann ich …?“ verlinkt er die
Seite aus dem Menü der Person. Verweise auf Abschnitte oder Seiten, die es nicht gibt oder die die Person nicht sieht,
entfernt SAFT, ebenso Links nach aussen. Steht etwas nicht in den Handbüchern, sagt er das und verweist an die Administration.

- **Unterhaltungen** werden gespeichert und lassen sich wieder öffnen, fortsetzen und löschen; jede Person sieht nur
  ihre eigenen. Ans Modell gehen jeweils nur die letzten sechs Nachrichten, die Handbücher werden zwischengespeichert.
  Die System-Aufgabe **Hilfe-Unterhaltungen und Assistent-Sitzungen aufräumen** löscht Unterhaltungen nach 180 Tagen ohne Änderung (einstellbar
  unter [Geplante Aufgaben](#12-geplante-aufgaben)); der Hilfe-Dialog nennt die Frist.
- **Rechte:** Es gelten die Rechte der Person – auch in der **Rollen-Simulation**: Hat die simulierte Rolle das Recht
  *KI-Assistent: Hilfe* nicht, fehlt der Knopf; sonst sieht der Assistent die Handbücher und Tabellen dieser Rolle.
  Die Unterhaltungen und das Tageslimit gehören der echten Person.
- **Plugins:** Prüfregeln und Felder aus Plugins kennt der Assistent über das Datenmodell nur mit Namen, nicht ihre
  genaue Regel.

### Assistent · Daten

Der Assistent · Daten hilft beim Arbeiten mit den Datensätzen der aktuellen App, z. B. „Wie finde ich Buchungen ohne
Beleg?“. Er hat in der Kopfzeile einen eigenen Knopf mit einem **Stern** neben **?** (Hilfe), wenn die KI eingerichtet und der
Hauptschalter eingeschaltet ist und die Person in der aktuellen App das Recht *KI-Assistent: Daten bearbeiten* hat.

- **Was er kann:** Er liest das Datenmodell der App, soweit die Person die Tabellen sehen darf (mit
  Feldbeschreibungen), und ihr Menü, prüft Bedingungen und Formeln wie bei einer Eingabe von Hand, **zählt
  Datensätze** und ermittelt **Kennzahlen** (gefüllt, verschiedene Werte, kleinster und grösster Wert, Summe und
  Durchschnitt) über die
  Datensätze, die die Person sehen darf, und antwortet mit einer Erklärung, einer **Anleitung** in Schritten mit Links auf Seiten ihres Menüs oder einer **Rückfrage** mit
  Antwortvorschlägen als Knöpfen. Über der Antwort stehen die Schritte, die er dafür ausgeführt hat (z. B.
  „Datenmodell gelesen“, „Bedingung geprüft (2×)“). Links auf Seiten, die es nicht gibt oder die die Person nicht
  sieht, und Links nach aussen entfernt SAFT.
- **Was er nicht kann:** Er ändert nichts selbst und sieht keine Datensätze (Zeilen, Namen, Texte). Kennzahlen gibt es
  nur für Bedingungen, die sich ganz in der Datenbank filtern lassen. Fragen zur Bedienung von SAFT beantwortet der
  Reiter Hilfe.
- **Läufe vorschlagen:** Bittet die Person darum, viele Datensätze zu ändern, stellt er einen Lauf zusammen und legt
  ihn als Vorschlag vor; geändert wird erst nach ihrer Freigabe. Laufende Läufe aus dem Gespräch darf er anhalten,
  alles Weitere entscheidet die Person (siehe [Läufe des Assistenten](#läufe-des-assistenten)).
- **Auswahlkarte:** Meint die Person einen bestimmten Datensatz („die Rechnungen des Kunden Müller“), zeigt er ihr
  eine Karte mit bis zu 20 Treffern einer Bedingung, gelesen mit ihren Rechten; sie wählt per Klick. Das Modell
  erfährt nur einen Verweis wie `r1`, nie den Datensatz. Erst beim Vorschlagen eines Laufs setzt SAFT den Schlüssel
  ein (Parameter „Datensatz“), und die Freigabe prüft erneut, ob die Person ihn sieht.
- **Karten:** Zahlen erscheinen in der Antwort als Karte mit der genauen Zahl und dem Knopf **In der Datenansicht
  öffnen**, der die Liste mit der Bedingung als Filter öffnet. Lässt sich die Bedingung nicht als Filter öffnen (weil
  ein Teil davon in PHP geprüft wird) oder darf die Person die Tabelle nicht mehr sehen, steht auf der Karte ein Hinweis
  statt des Knopfs. In einer alten Sitzung gilt der Knopf mit den heutigen Rechten; die Zahl ist die von damals.
- **Personenbezogene Tabellen:** Ist eine Tabelle im Table-Designer als *Personenbezogen* gekennzeichnet oder liest
  die Bedingung eine solche (z. B. „Anmeldungen, deren Schüler Meier heisst“), sieht das KI-Modell Anzahlen von 1 bis
  unter der **Schwelle** (Vorgabe 5) nur als „weniger als 5“ und weder Summe und Durchschnitt noch kleinste oder grösste Werte; 0 und grössere
  Anzahlen bleiben genau. Die Person sieht auf der Karte die genaue Zahl. Das **mindert** das Risiko, dass das Modell
  Angaben zu einzelnen Personen erfährt, **anonymisiert aber nicht**: Aus Differenzen mehrerer Zählungen lassen sich
  Einzelwerte weiterhin erschliessen. Bei Tabellen ohne Kennzeichnung sieht das Modell genaue Zahlen.
- **Budget:** Je Sitzung gilt das *Token-Budget je Gespräch* aus den Einstellungen; ist es aufgebraucht, beginnt die
  Person eine neue Sitzung.
- **Ablauf:** Jede Frage ist eine Runde, die als Arbeit **Assistent antwortet** läuft (sichtbar unter **Arbeiten**).
  Das Modell ruft Werkzeuge auf; SAFT prüft jede Eingabe und führt das Werkzeug mit den Rechten der Person aus, bis
  eine Antwort steht. Je Runde gehen höchstens 12 Anfragen an das Modell und 20 Werkzeugaufrufe; in der letzten
  Anfrage muss das Modell antworten und darf kein Werkzeug mehr rufen. Endet die Runde trotzdem an einer Grenze, zeigt
  der Chat eine Meldung und darunter die Karten, die bis dahin entstanden sind; die Person fragt im selben Gespräch
  weiter. Das Tageslimit zählt eine Runde als eine Anfrage.
- **Sitzungen** gehören der Person und der App, in der sie begonnen wurden; sie lassen sich unter **Sitzungen** wieder
  öffnen, fortsetzen und löschen. Die System-Aufgabe **Hilfe-Unterhaltungen und Assistent-Sitzungen aufräumen** löscht
  sie mit derselben Frist wie die Hilfe-Unterhaltungen.
- **Rechte:** Es gelten die Rechte der Person in der App, auch in der **Rollen-Simulation**; für den Super-Admin gibt
  es keine Sonderregel ausser seinen Rechten. Das Recht *KI-Assistent: Daten bearbeiten* vergibt die Verwaltung der App
  über ihre Rollen.

### Protokoll und Kosten

- Jede Anfrage steht im **Änderungsprotokoll** (Ereignis **KI-Assistent**) mit Person, Text der Anfrage, Ergebnis
  (Vorschlag, Rückfrage, Fehler), Modell und verbrauchten **Tokens** (Eingabe, Ausgabe, aus dem Zwischenspeicher),
  beim Assistenten · Daten auch mit der Zahl der Werkzeugaufrufe.
- **Kosten** berechnet der Anbieter nach Tokens; die aktuellen Preise stehen auf seiner Website. Den grössten Teil der
  Eingabe macht das Datenmodell aus, das durch den Zwischenspeicher bei Folgeanfragen günstiger wird. Steuern lassen
  sich die Kosten über das Modell (auch je Assistent), Denktiefe, das Tageslimit und das Token-Budget je Gespräch; ein Ausgabenlimit im Konto des Anbieters begrenzt sie
  zusätzlich.

> **Ausblick:** Organisationsspezifische Begriffe (z. B. „Umsatz meint bei uns den Einkaufswert der Eingänge“) könnten
> künftig als **Hinweise für den KI-Assistenten** in den globalen Einstellungen hinterlegt und mit den festen Anweisungen
> mitgeschickt werden. Bis dahin helfen sprechende Bezeichnungen und Beschreibungen der Tabellen und Felder.

## 14. Plugins

Plugins erweitern SAFT um eigene Seiten und Funktionen, z. B. eine spezialisierte Erfassungsmaske. Installiert werden
sie von der Systemadministration (siehe [Systemadministration, Kapitel 7](SYSADMIN_GUIDE.de.md#7-plugins)); wie man
ein Plugin schreibt, beschreibt das [Entwicklerhandbuch](DEVELOPER_GUIDE.de.md). Plugins sind Programmcode mit vollen
Rechten – lassen Sie nur Plugins aus vertrauenswürdiger Quelle installieren.

**Woran man Teile aus Plugins erkennt:** Seiten eines Plugins tragen unter dem Titel das Etikett **„Plugin: …“** (mit
Puzzle-Symbol; wer diese Seite sehen darf, gelangt mit einem Klick hierher), ebenso Dashboard-Kacheln darunter. Knöpfe
in Datentabellen nennen das Plugin im Tooltip, Arten geplanter Aufgaben tragen den Zusatz „(Plugin …)“, Prüfregeln
unter *Weitere Prüfungen* zeigen Symbol und Plugin, Formelfunktionen im Formel-Editor das Plugin im Tooltip.

Die Seite **Administration › Anwendung › Plugins** (Recht *Plugins: anzeigen*) listet die installierten Plugins:

| Spalte | Bedeutung |
|---|---|
| **Name**, **Kennung** | Name und eindeutige Kennung; darunter Beschreibung, Installationsort (Datei der Plugin-Klasse, z. B. `plugins/lager-umbuchung/src/LagerUmbuchungPlugin.php`) und Composer-Paket. Rechte des Plugins beginnen mit der Kennung |
| **Version** | installierte Version |
| **Status** | *aktiv*; *ruht*, wenn dem Plugin etwas fehlt, das es braucht (siehe **Abhängigkeiten**); *ausgeschaltet*, wenn es die Administration ausgeschaltet hat (siehe unten) |
| **Kompatibel** | *Ja*, wenn das Plugin zur Plugin-Schnittstelle (API) dieser Installation passt (bzw. zur SAFT-Version, falls es eine verlangt); darunter seine Angabe, z. B. „API ^1.0“; *Nein* mit Hinweis, was es verlangt und was bereitsteht; *nicht angegeben*, wenn das Plugin nichts angibt. Die bereitgestellte API-Version steht auch unter **Dokumentation › Über SAFT XT** |
| **Rechte** | Rechte, die das Plugin mitbringt |
| **Erweiterungen** | an welchen Tabellen das Plugin Änderungen prüft, wo es Knöpfe in Datenansichten einblendet sowie seine Kacheln fürs Dashboard, Formelfunktionen und Prüfregeln |
| **Abhängigkeiten** | ob die Tabellen und Felder des Table-Designers vorhanden sind, die das Plugin braucht (z. B. „4 Tabellen vorhanden“), sonst was fehlt; der Knopf daneben öffnet die vollständige Aufstellung mit Bezeichnungen und Zustand (vorhanden, fehlt, deaktiviert). Braucht das Plugin ein anderes Plugin (z. B. „Braucht Plugin: Lager-Umbuchung“), steht es ebenfalls hier – ist jenes ausgeschaltet oder ruht es, ruht dieses mit |
| **Menüeinträge** | wie viele der vorgeschlagenen Einträge schon im Menü sind |

**Ein neues Plugin in Betrieb nehmen** (Recht *Plugins: verwalten*):

1. **Menüeinträge anlegen** übernimmt die Vorschläge des Plugins ins Menü, bei Bedarf mit einer neuen Gruppe. Danach
   sind es gewöhnliche Menüeinträge, die Sie unter **Menüs** verschieben und umbenennen können.
2. Unter **Rollen** die Rechte des Plugins vergeben; sie stehen bei den allgemeinen Rechten als
   „<Name des Plugins>: <Recht>“. Arbeitet das Plugin mit Tabellen des Table-Designers, braucht die Rolle zusätzlich die
   passenden Datenrechte – welche, steht in der Beschreibung des Plugins.

**Abhängigkeiten und Schutz im Table-Designer:** Tabellen und Felder, die ein installiertes Plugin braucht, lassen sich
im Table-Designer nicht löschen, deaktivieren oder umbenennen; bei Feldern ist auch der Typ fest. Die Feldliste zeigt
sie mit einem Puzzle-Symbol, *Deaktivieren* und *Löschen* sind ausgegraut, und der Hinweis nennt das Plugin.
Bezeichnungen, Pflicht, Anzeige und Regeln bleiben änderbar. Fehlt einem Plugin etwas – etwa weil es vor der Lager-Demo
installiert wurde –, meldet die Seite **Plugins ruhen**: Knöpfe und Prüfungen des Plugins wirken dann nicht, und seine
Seiten zeigen, was fehlt.

**Handbücher aus Plugins:** Ein Plugin kann ein eigenes Benutzerhandbuch mitbringen. Es erscheint unter
**Dokumentation** als weiterer Reiter – für Personen mit einem der Rechte, die das Plugin dafür nennt – und ist Wissen
für den Hilfe-Assistenten. Ruht das Plugin oder ist es ausgeschaltet, verschwindet das Handbuch. Die Beispiel-Plugins
*Lager-Umbuchung*, *Lager-Tafel* und *Musikschule: Planung* bringen je eines in vier Sprachen mit. Prüfregeln aus Plugins zeigen im
Table-Designer unter **Weitere Prüfungen** zusätzlich, was sie verlangen.

**Plugins ausschalten** (Recht *Plugins: verwalten*): **Ausschalten** in der Zeile des Plugins legt es still, ohne es
zu entfernen – etwa für Tests oder wenn sich zwei Plugins in ihrer Funktion überschneiden. Das Power-Symbol zeigt den Zustand – grün eingeschaltet, rot
ausgeschaltet –, sein Tooltip, was ein Klick bewirkt. Der Dialog zeigt vorher, was
wegfällt. Solange ein Plugin ausgeschaltet ist,

- sind seine Seiten nicht erreichbar (auch nicht über eine gespeicherte Adresse), seine Kacheln verschwinden vom
  Dashboard und seine Menüeinträge werden ausgeblendet;
- wirken seine Prüfungen von Änderungen, seine Knöpfe in Datenansichten, Prüfregeln und Formelfunktionen nicht, und
  geplante Aufgaben seiner Arten werden übersprungen;
- ruhen Plugins, die es brauchen (der Dialog nennt sie);
- bleiben Rechte, Menüeinträge und Daten erhalten.

**Einschalten** stellt alles sofort wieder her. Vorsicht bei Plugins, die Änderungen prüfen oder ergänzen (Spalte
**Erweiterungen**, „Prüft Änderungen“): Was in der Zwischenzeit erfasst wird, prüft und ergänzt das Plugin auch später
nicht – beim Beispiel *Lager-Umbuchung* buchen Lagerbewegungen in dieser Zeit keinen Bestand. Jedes Aus- und
Einschalten steht im Änderungsprotokoll. Die Systemadministration kann Plugins auch auf der Konsole schalten
([Systemadministration, Kapitel 7](SYSADMIN_GUIDE.de.md#7-plugins)).

**Was Plugins in Datenansichten bewirken:** Ein Plugin kann zusätzliche Knöpfe über einer Tabelle oder in ihren Zeilen
einblenden und Änderungen prüfen. Lehnt es eine Änderung ab, erscheint „Aktion nicht möglich“ mit der Begründung des
Plugins, und es wird nichts gespeichert – in der Datenansicht ebenso wie beim Import. Beim Einspielen der Demo-Daten
wirken diese Prüfungen nicht.

**Entwickler-Kontext herunterladen** (Recht *Plugins: verwalten*): eine ZIP-Datei für externe Entwickler oder
KI-Agenten, die ein Plugin für diese Installation schreiben – Regeln, Beschreibung der Plugin-Schnittstelle und das Schema
der gewählten Tabellen (Felder, Typen, Auswahlwerte, Verknüpfungen, Formeln, Regeln), in Englisch. Datensätze,
Benutzer und Zugangsdaten sind nie enthalten, angebundene Tabellen nur mit ihren Feldern. Tabellen- und Feldnamen
können trotzdem Geschäftsgeheimnisse verraten – geben Sie die Datei nur an Berechtigte weiter. Jeder Download steht im
Änderungsprotokoll.

**Nach dem Entfernen eines Plugins** bleiben dessen Menüeinträge (ausgeblendet) und Rechte zurück. Die Seite meldet
sie dann als **Überbleibsel entfernter Plugins**; **Aufräumen** löscht die ausgewählten Einträge. Menüeinträge sind
vorausgewählt, Rechte nicht: Rollen verlieren gelöschte Rechte endgültig, auch wenn das Plugin später wieder
installiert wird. Der Dialog nennt bei jedem Recht die Rollen, die es noch haben. Fehlen Plugins nur vorübergehend –
etwa nach einem Update ohne die Entwicklungspakete –, installieren Sie sie zuerst wieder, statt aufzuräumen.

> **Beispiel:** Das Plugin *Lager-Umbuchung* (in Entwicklungs- und Demo-Installationen) erweitert die Lager-Demo:
> Lagerbewegungen buchen den Bestand am Lagerort (Ausgang immer negativ, Eingang positiv; eine Inventur setzt die letzte
> Zählung), Bestände lassen sich nur noch über Lagerbewegungen ändern, die Maske *Umbuchung* und der Knopf „Umbuchen“ in
> *Bestände* buchen Ware zwischen Lagerorten um, und sinkt der Gesamtbestand eines Artikels unter seinen Mindestbestand,
> erscheint eine Meldung in der Glocke. Die Kachel *Lager: Mindestbestand* auf dem Dashboard zeigt die betroffenen
> Artikel. Das Plugin *Lager-Tafel* braucht *Lager-Umbuchung* und zeigt den *Lagerspiegel* (Bestand je Artikel und Lagerort), die *Lagertafel* (Bestand per Ziehen umbuchen) und die Kachel *Lager: Bestand je Lagerort* sowie zwei Arten geplanter Aufgaben (siehe [Kapitel 12](#12-geplante-aufgaben)). Das Plugin *CH-Prüfungen* bringt die Prüfregeln AHV-Nummer, IBAN, UID und Postleitzahl sowie die
> Formelfunktion `rappen()` mit.

## 15. Apps (Fachanwendungen)

Eine **App** fasst zusammen, was fachlich zusammengehört: Tabellen, Menüs, Auswertungen, Tabellenverknüpfungen, Rollen
und geplante Aufgaben, z. B. „Lager“ oder „Personal“. Jedes dieser Objekte gehört zu genau einer App; gemeinsam für
alle Apps bleiben Benutzer, Anmeldung, Globale Einstellungen, KI-Anbindung, Datenbankverbindungen und die übrige
Administration. Hintergrund und weitere Schritte (Umschalten zwischen Apps, eigenes Dashboard, Verschieben, Pakete):
[Konzept](../concept/APPS.md).

**Administration → Anwendung → Apps** (Rechte *Apps: anzeigen* bzw. *verwalten*) listet die Apps mit der Anzahl ihrer
Tabellen, Menüs, Auswertungen, Verknüpfungen, Rollen und Aufgaben:

| Einstellung | Bedeutung |
|---|---|
| Name, Beschreibung | in allen Sprachen |
| Präfix für Tabellen | wird beim Anlegen von Tabellen dem technischen Namen vorangestellt, z. B. `hr` → `hr_abwesenheiten`. Beim Anlegen einer App aus dem Namen vorgeschlagen; eine spätere Änderung gilt nur für neue Tabellen |
| Version | frei wählbar, z. B. „1.2“; steht im Export und im Dateinamen |
| Symbol, Sortierung | Darstellung in Listen |

Die Spalte **Status** zeigt *Aktiv*, *Inaktiv*, *Entfernen ab …* oder *Entfernen fehlgeschlagen* (die Meldung als
Tooltip), **Installiert** den Ausgangsstand einer installierten App und **Hinweise** dauernde Warnungen wie „Plugin
fehlt: …“ oder angebundene Tabellen ohne Verbindung. Im Aktionsmenü (drei Punkte) stehen **Datenmodell**, **Schnittstellen**, **Exportieren …**, **Aktualisieren …**, Deaktivieren/Aktivieren, Entfernen und – nur bei
leeren Apps – **Löschen**; Apps mit Inhalt werden deaktiviert und entfernt (unten).

**Wo die App gewählt wird – und wo sie sich ergibt:**

| Objekt | App |
|---|---|
| Tabelle (Table-Designer, Import aus Datei, Table-Connector) | beim Anlegen wählen; bei mehreren Apps Pflicht. Ein Wechsel der App ersetzt das Präfix im vorgeschlagenen Namen |
| Oberster Menüeintrag oder Menügruppe | wählen; ohne App gehört der Eintrag zum System (z. B. Dokumentation) |
| Menüeintrag in einer Gruppe | App der Gruppe; Dateneinträge die App ihrer Tabelle |
| Auswertung | App ihrer Grundtabelle |
| Tabellenverknüpfung | App der Quelltabelle |
| Rolle | wählen (Pflicht, siehe [Rollen](#2-rollen-und-rechte)); Profile haben keine App und eine eigene Liste; *super-admin* und *benutzer* sind Profile |
| Geplante Aufgabe | zu einer Tabelle: deren App; sonst wählen; System-Aufgaben ohne App |

Beim **Anlegen** ist die Auswahl **App** mit der aktuellen App der Titelleiste vorbelegt (bei „Ansicht als Rolle“ mit der
App der simulierten Rollen) und bleibt änderbar: Der vorgeschlagene technische Name trägt ihr Präfix, die Menügruppe ist
ihre Vorgabe, beim Sammel-Anbinden auch das Präfix. Beim **Bearbeiten** bleibt die App des Objekts; **Kopieren** bei
einer Rolle übernimmt die App der kopierten Rolle.

**Grenze zwischen Apps:** Verknüpfungsfelder, Tabellenverknüpfungen für Auswertungen, „Übernehmen aus“ und Formeln über
Kind-Tabellen gibt es innerhalb einer App – über die App-Grenze nur auf **freigegebene** Tabellen (Schnittstellen,
unten). Der Table-Designer bietet Tabellen derselben App an und freigegebene Tabellen anderer Apps mit deren Namen. Der
KI-Tabellenassistent wählt beim Anlegen die App aus dem Text (sonst die gewählte) und verwendet nur Menügruppen dieser App; Verknüpfungen setzt er auf Tabellen dieser App oder auf freigegebene Tabellen
anderer Apps (Anzeige nur freigegebene Felder); beim Anpassen sieht er nur die App der Tabelle. Die Listen der Administration – Table-Designer, Table-Connector, Tabellenverknüpfungen, Rollen, Menüs, Dokumentvorlagen und
Geplante Aufgaben – wählen die App in der Auswahl **App** über der Tabelle, so breit wie diese (Reihenfolge wie auf der
Seite „Apps“, mit der Anzahl Einträge); vorgewählt ist die aktuelle App der Titelleiste. Menüs und Aufgaben haben zusätzlich „System“
(Einträge ohne App), alle Listen „Alle“ mit der Spalte „App“.

**Schnittstellen:** Eine App kann einzelne Tabellen für alle anderen Apps **freigeben** – nur lesend. Im Table-Designer
(Tabelle bearbeiten, Abschnitt **Schnittstelle**) schalten Sie „Für andere Apps freigeben“ ein und wählen die
**freigegebenen Felder** (vorgeschlagen: die durchsuchbaren; die ID gehört immer dazu). Andere Apps können dann:

- mit einem **Verknüpfungsfeld** auf die Tabelle verweisen (in der Auswahl „Artikel (Lagerverwaltung)“); als
  Anzeigefelder gibt es nur freigegebene Felder,
- mit **„Übernehmen aus“** einen freigegebenen Wert in ihre eigene Tabelle holen,
- in **Auswertungen** über ein Verknüpfungsfeld oder eine Tabellenverknüpfung die freigegebenen Felder verwenden – ohne
  Leserecht auf die fremde Tabelle; von dort geht es nicht weiter in die andere App, und als Grundtabelle steht sie nicht
  zur Wahl,
- **Tabellenverknüpfungen** auf die Tabelle anlegen (Zielfeld: ID oder ein freigegebenes eindeutiges Feld; die Auswahl
  nennt die App).

In der fremden Tabelle selbst anlegen, ändern oder löschen geht über die Schnittstelle nicht; Summen über Kind-Tabellen
einer anderen App gibt es nicht, und unter „Details“ erscheinen nur Tabellen der eigenen App. Die freigegebenen Felder
sind in Verknüpfungen für alle sichtbar, die den eigenen Datensatz sehen; die fremde Tabelle selbst öffnen (Liste,
Vorschau) braucht ihr Leserecht – vergeben in der Rolle im Abschnitt „Freigegebene Tabellen anderer Apps“.

Was eine andere App nutzt – Verknüpfungsfelder, Tabellenverknüpfungen, Felder in ihren Auswertungen –, ist
**Vertrag**: Die Tabelle lässt sich nicht deaktivieren, löschen, in eine andere App
verschieben oder aus der Freigabe nehmen, genutzte Felder nicht löschen, umbenennen, im Typ ändern oder abwählen (der
Schalter ist dann gesperrt, genutzte Felder stehen als „Fest freigegeben“ über der Auswahl, der Abschnitt nennt die
Nutzer); eine App mit genutzter Schnittstelle lässt sich nicht entfernen. Nimmt man ein unbenutztes Feld aus der
Freigabe, steigt die **Version** der Schnittstelle der App. Ist die freigebende App **deaktiviert**, zeigen die
verweisenden Felder „nicht verfügbar“, die Auswahl bleibt leer, Auswertungen melden „zurzeit nicht verfügbar“ (der Super-Admin sieht weiterhin die Werte); beim
Deaktivieren weist die Rückfrage darauf hin. Auf der Seite **Apps** zeigt die Spalte **Schnittstellen** die Zahl der
freigegebenen Tabellen und die Aktion **Schnittstellen** (Punkte-Menü), was die App freigibt, wer es nutzt und was sie
selbst von anderen Apps nutzt.

**Zugang und aktuelle App:** Zugang zu einer App hat, wer eine Rolle dieser App hat oder – über irgendeine Rolle oder
direkt – Datenrechte auf eine ihrer Tabellen bzw. Rechte eines Plugins dieser App; der Super-Admin hat alle Apps. Mit
mehreren Apps erscheint oben der **Umschalter** (siehe [Anwenderhandbuch](USER_GUIDE.de.md#apps-umschalten)). Die
aktuelle App bestimmt:

- **Navigation:** System-Einträge (Dashboard, Dokumentation, Auswertungen, Administration) und die Menüs dieser App.
- **Dashboard:** Anordnung je App; Kacheln von Auswertungen nur in ihrer App.
- **Auswertungen:** Liste und Grundtabellen im Editor aus dieser App. Die Rechte *Auswertungen: anzeigen, anlegen,
  bearbeiten, löschen, Assistent* gelten je App – über eine Rolle dieser App oder ein Profil (Rolle ohne App).
- **Dokumentation und Hilfe-Assistent:** die allgemeinen Handbücher, das Handbuch dieser App und die Handbücher ihrer
  Plugins; mit „Hilfe-Assistent kennt das Datenmodell“ nur die Tabellen dieser App.

**Handbuch einer App:** Auf der Seite **Apps** lädt **„Handbuch“** eine Markdown-Datei je Sprache hoch (ersetzen oder
entfernen); fehlt eine Sprache, gilt Deutsch. Überschriften der Ebenen 2 und 3 bilden das Inhaltsverzeichnis. Die
Demo „Shop“ bringt ein Handbuch mit. Bei einer vorhandenen Sprache zeigt der Dialog Grösse und letzte Änderung, dazu
**„Ansehen“** (öffnet die Dokumentation mit dem Reiter dieser App in dieser Sprache, auch wenn sie nicht die aktuelle
App ist) und **„Herunterladen“** (Datei `<präfix>-<sprache>.md` zum Bearbeiten und erneuten Hochladen; steht im
Änderungsprotokoll).

**Plugins:** Ein Plugin gehört zu der App, in der alle Tabellen liegen, die es braucht (z. B. die Lager-Plugins zur App
mit den Lager-Tabellen); Plugins ohne Tabellen gelten für alle Apps. Ihre Handbücher erscheinen nur in ihrer App.

**In andere App verschieben:** Tabellen wechseln samt Menüeinträgen, Auswertungen (mit dieser Grundtabelle),
Tabellenverknüpfungen und Aufgaben in eine andere App; Daten, Dateien und technische Namen bleiben unverändert. Drei
Wege führen zum selben Dialog:

- **Table-Designer:** Tabellen anhaken, Massenaktion **„In andere App verschieben“**.
- **Menüs:** bei einer obersten Gruppe **„Gruppe in andere App verschieben“** – die ganze Gruppe zieht mit allen
  Tabellen darin um.
- **Apps:** bei einer App **„Tabellen verschieben …“**, z. B. um „Bestehende Daten“ aufzuteilen.

Im Dialog wählen Sie die Ziel-App. Geprüft wird der Zustand nach dem Verschieben: Verweise innerhalb der Auswahl sind in
Ordnung; würde eine Verknüpfung, Tabellenverknüpfung oder Auswertung über die App-Grenze reichen, nennt der Dialog sie
und verschiebt nicht. **„Verknüpfte Tabellen hinzufügen“** ergänzt die Auswahl um alles, was zusammenhängt. Menüeinträge
kommen in eine Gruppe der Ziel-App (vorgegeben: neue Gruppe mit dem Namen der bisherigen); leere Gruppen der alten App
werden entfernt. Für jede Rolle mit Rechten auf die Tabellen wählen Sie: **neue Rolle in der Ziel-App** (vorgegeben, Name
mit dem Präfix der Ziel-App, z. B. `vertrieb-lager`), Übertragen auf eine bestehende Rolle der Ziel-App – beide mit den
Mitgliedern, damit niemand den Zugriff verliert – oder Rechte entfernen. Das Verschieben steht im Änderungsprotokoll. Verschieben verlangt „Apps: verwalten“ in der bisherigen und in der Ziel-App; als Ziel stehen nur Apps zur Wahl, in denen Sie das Recht haben.

**Datenmodell:** zeigt das Diagramm aller Tabellen der App mit ihren Verknüpfungen (wie die Seite „Datenmodell“ einer
Menügruppe, mit „Felder anzeigen“); es erscheinen nur Tabellen, die Sie lesen dürfen.

**App gestalten:** Auf der Seite **App gestalten** entwirft der Assistent im Modus *Gestalten* das Datenmodell einer
App im Gespräch – für eine neue App oder als Ergänzung einer bestehenden. Er braucht einen eingerichteten KI-Anbieter
und den eingeschalteten KI-Assistenten (siehe [Kapitel 13](#13-ki-funktionen)); ohne beides bleiben Fachkonzept und
Entwurf sichtbar, und ein Hinweis steht über der Vorschau.

- **Öffnen:** **„Neue App gestalten“** oben auf der Seite Apps (Recht *KI-Assistent: App-Designer*, über ein Profil)
  bzw. bei einer App die Zeilenaktion **„Gestalten“** (App-Recht *KI-Assistent: App gestalten*, dazu Tabellen anlegen
  in dieser App). Das App-Recht haben nach dem Update alle Rollen einer App, die *KI-Assistent: Table-Designer*
  haben.
- **Aufbau:** Links stehen die **Schritte** *Datenmodell*, *Auswertungen*, *Menüs*, *Rollen*, *Automatisierung*, *Dokumentvorlagen* und
  *Testdaten* mit ihrem Stand (offen, Entwurf, Vorschlag bereit, angelegt; vor dem Erzeugen einer neuen App „nach dem Erzeugen“), das **Fachkonzept** und bei einer neuen App die **Entwürfe**. Rechts steht die Vorschau
  des gewählten Schritts, daneben das Gespräch in einem Fenster, das der Knopf **Assistent** öffnet und schliesst.
- **Fachkonzept:** **„Fachkonzept hinterlegen“** bzw. **„Fachkonzept ersetzen“** nimmt Text als Markdown oder eine
  Datei (Markdown `.md`, Text `.txt` oder Word `.docx`) an; die Datei füllt das Textfeld, und Sie können den Text vor
  dem Speichern anpassen. Höchstens 60 000 Zeichen (etwa 20 Seiten), darüber lehnt SAFT ab. Jedes Speichern ist eine
  neue **Fassung**; die Seite zeigt die geltende mit Datum und Person, ältere unter „… Fassungen“; **„Vergrössern“** auf der Karte
  zeigt das Konzept bildschirmfüllend. Das Konzept gehört
  zur App: Alle mit *KI-Assistent: App gestalten* in dieser App sehen und ersetzen es. Bei einer neuen App gehört es
  zuerst zum Entwurf und geht beim Erzeugen an die App. Die Originaldatei ist Teil der Sicherung. Das Fachkonzept geht
  mit jeder Frage an den KI-Anbieter (siehe [Datenschutz](#was-übertragen-wird--datenschutz)) – schreiben Sie keine
  Personendaten hinein.
- **Gespräch:** Sie beschreiben die App bzw. was fehlt, z. B. „Kursverwaltung mit Kursen, Teilnehmenden und
  Anmeldungen“ oder „Bei den Projekten fehlt ein Budget“. Der Assistent baut das Datenmodell **Tabelle für Tabelle**:
  Name, Präfix und Symbol der App, Tabellen mit Feldern, Typen, Auswahlwerten, Verknüpfungen (im Entwurf, auf Tabellen
  der App oder auf freigegebene Tabellen anderer Apps), Dateifeldern, berechneten Feldern und Tabellenregeln. Nach
  jedem Baustein prüft SAFT den Entwurf wie beim Installieren und gibt Fehler an den Assistenten zurück. Ist alles
  gültig, legt er einen **Vorschlag** vor; unter seiner Antwort steht, was entsteht (z. B. „2 Tabellen, 5 Felder“).
  Weitere Wünsche ändern den Entwurf; der Vorschlag gilt nur für den Stand, den er geprüft hat. Jede Frage läuft als
  [Arbeit](#arbeiten) **Assistent antwortet**; Sie dürfen die Seite neu laden oder verlassen.
- **Schritt Datenmodell:** Er arbeitet nur am Datenmodell. Fragen Sie hier nach Auswertungen, Rollen, Menüs oder
  Vorlagen, verweist der Assistent auf den passenden Schritt und ändert den Entwurf dafür nicht. Neue Tabellen kommen
  automatisch in die Menügruppe der App.
- **Schritte nach dem Datenmodell:** *Auswertungen*, *Menüs*, *Rollen*, *Automatisierung* und *Dokumentvorlagen* gibt es, sobald die App
  besteht – auch für installierte oder von Hand gebaute Apps. Jeder Schritt hat sein eigenes Gespräch (die Seite
  öffnet Ihr letztes zu App und Schritt), kennt das Fachkonzept und den Stand der App aus der Datenbank und setzt nur
  um, worum Sie bitten; fragen Sie allgemein („Welche Rollen braucht die App?“), schlägt er zuerst vor und lässt Sie
  wählen. Ist der Entwurf geprüft, legt er einen **Vorschlag** vor; die Vorschau zeigt ihn mit den **geplanten
  Schritten**, und der Knopf des Schritts wendet ihn als Arbeit an – mit Sicherung vorher und als lokale Anpassung wie
  beim Ergänzen. Neue und umbenannte Menüeinträge werden dabei übersetzt. Passt der Vorschlag nach einer Änderung der
  App nicht mehr, wendet SAFT ihn nicht an.
- **Auswertungen** (dazu *Auswertungen: anlegen* in der App): Der Assistent lässt jede Auswertung vom Assistenten der
  Auswertungen bauen; die Vorschau nennt Grundtabelle, Zeilen, Werte und Darstellung. **„Auswertungen anlegen“** legt
  sie geteilt an, mit einem Eintrag im Untermenü „Auswertungen“ der App. Höchstens fünf je Vorschlag; vorhandene
  Auswertungen bleiben unverändert.
- **Menüs** (dazu *Menüs: bearbeiten*, für neue Gruppen auch *Menüs: anlegen*): neue Gruppen, Einträge der App
  verschieben, umsortieren, umbenennen und ihr Symbol ändern. Die Vorschau zeigt den Menübaum heute und nach dem
  Anwenden mit Markierungen (neu, verschoben, umbenannt, neu einsortiert, Symbol); Verschieben ist als heikel
  markiert, weil Personen den Eintrag dann an anderer Stelle finden. Systemmenüs wie „Auswertungen“ lassen sich nur
  verschieben und umsortieren. Löschen, deaktivieren, Ziel oder Recht ändern und Menüs anderer Apps gehen im
  Menü-Editor. Rollen blenden danach dieselben Einträge aus. **„Menüs anwenden“**.
- **Rollen** (dazu *Rollen: anlegen* in der App): nur **neue** Rollen, mit Rechten je Tabelle, weiteren Fachrechten
  (Auswertungen ansehen, Dokumente erzeugen und senden, eigene Automatisierungen, Läufe und Plugin-Rechte der App,
  Meine Auswertungen, Hilfe- und Daten-Assistent), ausgeblendeten Menüeinträgen und **Zeilenrechten** zum Sehen und
  zum Ändern (z. B. „nur Vorhaben, für die die angemeldete Person verantwortlich ist“ = `verantwortlich.benutzer =
  user()`). Jedes Recht muss Ihnen zu vergeben erlaubt sein wie im Rollenformular; SAFT prüft das beim Vorschlag und
  noch einmal beim Anwenden. Rechte zum Gestalten und Verwalten und Änderungen an vorhandenen Rollen gehen im
  Rollenformular. Der Name einer neuen Rolle darf in der ganzen Installation noch nicht vergeben sein. Die Vorschau
  zeigt je Rolle Tabellen und Aktionen, weitere Rechte, ausgeblendete Einträge und das Zeilenrecht als Satz. **„Rollen
  anlegen“** legt sie **ohne Mitglieder** an; Personen weisen Sie in der Mitgliederliste der App zu.
- **Automatisierung** (dazu *Prozesse: verwalten* in der App): Der Assistent schlägt **Kopien der
  [mitgelieferten Muster](#mitgelieferte-muster)** für Tabellen der App vor („Freigabe einholen“, „Angabe einholen“,
  „Wiedervorlage an mich“, „Zur Kenntnis mit Bestätigung“) – mit Zuständigen (Rolle der App, Person beim Start oder startende Person), Frist in
  Tagen, Gruppe und einer kurzen Beschreibung, wozu die Kopie in dieser App dient. Dazu ordnet er Läufe und Prozesse in
  **[Gruppen](#übersicht-und-gruppen)**: neue Gruppen, vorhandene umbenennen, beschreiben, umsortieren und vorhandene
  Läufe und Prozesse hineinlegen; Regeln haben keine Gruppe. Fragen Sie allgemein („Welche Automatisierung braucht die
  App?“), schlägt er zuerst Muster je Tabelle vor und lässt Sie wählen. Die Vorschau nennt je Zeile die Art (Lauf,
  Prozess), bei Kopien die Eckdaten und aufklappbar **„Was der Prozess tut“** in Sätzen. **„Automatisierung
  anlegen“** legt die Kopien **inaktiv und ohne Freigabe** an und übersetzt Namen und Beschreibungen; Sie prüfen,
  geben frei und aktivieren sie auf der Seite des Prozesses und vergeben dort oder im Rollenformular die Startrechte.
  Vorhandene Regeln, Läufe und Prozesse ändert der Schritt nur in ihrer Gruppe, nie im Inhalt; er löscht, deaktiviert
  und gibt nichts frei. Höchstens zwölf Einträge je Vorschlag.
  Wo kein Muster passt, baut der Assistent **Regeln, Läufe und Prozesse aus Ihren Worten**, eines nach dem anderen
  mit denselben Bausteinen und derselben Prüfung wie die Assistenten auf den Seiten der Regeln, Läufe und Prozesse
  (Auslöser oder Auswahl, Parameter, Schritte). Was die Prüfung nicht besteht, kommt nicht in den Entwurf. Die Vorschau
  zeigt je Eintrag Art und Name, die Beschreibung und aufklappbar **„Was die Regel / der Lauf / der Prozess tut“**.
  Zuständig ist immer eine Rolle, die startende Person oder ein Personenfeld, nie eine fest gewählte Person; ein
  Zeitplan gehört nicht dazu, er wird nach der Freigabe eingerichtet. Höchstens drei Regeln, Läufe und Prozesse aus
  Worten je Vorschlag. Den Schlüssel bildet SAFT aus dem Namen; nennen Sie selbst einen, wird er übernommen, wenn er
  gültig und noch frei ist. Sonst sagt der Assistent, warum nicht und welcher gilt. Haben Sie zusätzlich *Rollen:
  bearbeiten*, schlägt der Assistent auch **Startrechte je Rolle** vor: für einen Lauf, Prozess oder eine Regel mit
  Knopf, auch für einen neuen aus demselben Vorschlag, oder für eine ganze Gruppe (wie [„Starten
  dürfen“](#startrechte-und-wer-darf-was)). Er gibt Rechte nur dazu, nimmt keine weg und legt keine Rolle an; hat die
  Rolle das Recht schon oder noch keine Mitglieder, steht das als Hinweis in der Zeile. Ein Startrecht gibt nichts
  frei: Gestartet werden kann erst, wenn Sie die Definition freigegeben und aktiviert haben.
- **Dokumentvorlagen** (dazu *Dokumente: verwalten* in der App): Der Assistent sammelt die gewünschten Dokumente und
  lässt jede Vorlage vom **Vorlagen-Assistenten** schreiben – aus dem Gespräch und dem Fachkonzept: Empfänger, Text mit
  Platzhaltern, Positionen aus einer Kind-Tabelle, Dateiname und, wenn Sie einen Versand wünschen, die E-Mail (An,
  Betreff, Text). Dazu kommen Grundtabelle und auf Wunsch das Ablagefeld (ein Dateifeld der Grundtabelle, das PDF
  annimmt). Die Vorschau zeigt je Vorlage eine Zusammenfassung (Empfänger, Anzahl Platzhalter, Positionen, E-Mail), die
  Notiz des Vorlagen-Assistenten und unter **„Inhalt ansehen“** den Quelltext. Jede Vorlage kostet eine Anfrage des
  Vorlagen-Assistenten; der Assistent · Gestalten sieht nur die Zusammenfassung, nie den Inhalt. **„Vorlagen anlegen“**
  legt sie **inaktiv** an; Sie prüfen sie im Vorlagen-Editor mit einem Beispieldatensatz und aktivieren sie dort.
- **Testdaten** (dazu *anlegen* je Tabelle): Der Assistent füllt Tabellen der App mit **erfundenen**, zum
  Fachkonzept passenden Datensätzen, damit sich Auswertungen, Vorlagen und Läufe ausprobieren lassen. Der Schritt ist
  ein **Formular**, kein Gespräch: Die Tabellen stehen in der Reihenfolge, die SAFT rechnet (Ziele von Verknüpfungen
  zuerst), mit Häkchen, vorhandenen Testdaten und **Anzahl** (Vorgabe 10, höchstens 50 je Tabelle und 300 je
  Durchgang); dazu ein **Hinweis an die KI** (z. B. „Projekte aus 2026, die meisten laufend“). Wählbar ist nur eine
  Tabelle **ohne Datensätze** (auch nicht im Papierkorb) ausser Testdaten – keine Vermischung mit echten Daten. Eine
  gesperrte Tabelle nennt den Grund: Datensätze vorhanden, Recht fehlt, Pflicht-Verknüpfung ohne Ziel oder
  Pflicht-Verknüpfungen im Kreis. **„Testdaten erzeugen“** läuft als Arbeit **Testdaten erzeugen**: Die KI erfindet nur
  Werte, Daten über die letzten zwölf und die nächsten sechs Monate und Auswahlwerte (z. B. Status) verteilt, Namen und
  Adressen erfunden. **Verknüpfungen setzt SAFT** – auf Testdaten der Zieltabelle, sonst auf vorhandene Datensätze, die
  Sie sehen (z. B. die Stammdaten einer Tabelle *Status*); Personenfelder bekommen Sie, Nummernkreise vergibt SAFT.
  Jeder Datensatz wird geprüft und gespeichert wie von Hand (Pflichtfelder, Tabellenregeln, Plugins, Zeilenrechte,
  Änderungsprotokoll); fehlerhafte Zeilen gehen einmal zur Korrektur an die KI, was danach noch scheitert, wird
  übersprungen und unter „… Zeilen übersprungen“ genannt. In der Liste einer Tabelle steht **„Enthält N
  Testdatensätze aus „App gestalten““**, am Datensatz „Testdatensatz aus „App gestalten““. **„Testdaten entfernen“**
  (dazu *löschen* je Tabelle) löscht alle Testdaten der App **endgültig**, auch aus dem Papierkorb und auch bearbeitete;
  ein Testdatensatz, auf den inzwischen ein echter Datensatz zeigt, bleibt stehen und wird gemeldet. Stammdaten, auf
  die verknüpft wurde, bleiben unberührt.
- **Zuletzt angewendet:** Ist der Entwurf eines Schritts leer, zeigt die Vorschau den zuletzt angewendeten Vorschlag
  mit „Zuletzt angewendet am …“ – beim Datenmodell die angelegten Tabellen und Felder (bei einer neuen App mit
  Diagramm), bei Vorlagen mit einem Link in den Vorlagen-Editor. Der Schritt Menüs zeigt stattdessen den Menübaum von
  heute.
- **Neue App:** Die Vorschau zeigt Name und Präfix, das Datenmodell als Diagramm und je Tabelle die Felder mit Typ,
  Verknüpfung (`→ tabelle`), Formel (`= …`) oder Auswahlwerten. **In der Datenbank entsteht dabei nichts.**
  **„App erzeugen“** fragt Name und Präfix (ein anderes Präfix benennt die Tabellen um), übersetzt die Bezeichnungen in
  die übrigen Sprachen und legt die App an: Tabellen, Detailtabellen, Menü mit Datenmodell und eine **Fachrolle** mit
  allen Rechten auf die neuen Tabellen. Die App ist danach **aktiv**, Sie wechseln hinein und landen auf ihrer Seite
  „App gestalten“. Wer kein Super-Admin ist, erhält die Fachrolle. Scheitert die Übersetzung, entsteht die App
  trotzdem, und ein Hinweis nennt den Grund.
- **Bestehende App ergänzen:** Der Assistent **fügt nur hinzu** – neue Tabellen und neue Felder an vorhandenen
  Tabellen (z. B. eine Summe über die neue Kind-Tabelle). Ändern, umbenennen und entfernen gehen im Table-Designer. Die
  Vorschau zeigt nur das Neue und die **geplanten Schritte**. **„Ergänzungen anwenden“** sichert die App, übersetzt
  nur die neuen Bezeichnungen und legt Tabellen und Felder an; die Meldung nennt, was neu ist, z. B. „App ergänzt:
  2 Tabellen, 1 Feld.“ Die Ergänzungen gelten als lokale Anpassung: Ein späteres Update der App behält sie. Hat sich
  die App seit dem Vorschlag geändert, wendet SAFT ihn nicht an; bitten Sie den Assistenten dann, ihn neu zu prüfen.
- **Anwenden** läuft als Arbeit **Datenmodell anwenden** (übersetzen, dann anlegen) mit Fortschritt auf der Seite.
  Der gleichnamige Knopf unter dem Vorschlag im Gespräch öffnet denselben Dialog.
- **Entwürfe:** Eine Sitzung sieht nur die Person, die sie begonnen hat. Bei einer neuen App stehen links Ihre
  Entwürfe; **Neuer Entwurf** beginnt von vorn, der Papierkorb löscht Gespräch, Entwurf und Fachkonzept des Entwurfs.
  Bei einer bestehenden App öffnet die Seite Ihr letztes Gespräch zu dieser App. Offene Entwürfe aus dem früheren „Mit
  KI entwerfen“ stehen nach dem Update als Entwürfe hier, mit einem Hinweis; Auswertungswünsche daraus entfallen.
- **Danach** ändern Sie die App wie jede andere – im Table-Designer von Hand oder je Tabelle mit **„Mit KI
  anpassen“**, Auswertungen mit dem Assistenten im Auswertungs-Editor. Dieser kennt das Fachkonzept der App, wenn Sie
  dort *KI-Assistent: App gestalten* haben, und legt eine darin beschriebene Auswertung an, wenn Sie danach fragen – je
  Auftrag eine.
- **Datenschutz und Kosten:** An die KI gehen Ihre Beschreibung, das Fachkonzept, der Entwurf, die Namen der Tabellen
  und Felder der App und die Struktur freigegebener Tabellen anderer Apps – nie Datensätze. Fachkonzept und Stand der
  App werden zwischengespeichert, Folgefragen sind dadurch günstiger. Jede Frage zählt zum Tageslimit und steht im
  Änderungsprotokoll.

**Exportieren:** lädt die App als **App-Definition** herunter (Datei `<präfix>-<version>.saft-app.json`, Format
`saft-app/1`; Recht *Apps: exportieren*). Immer dabei sind die Tabellen mit Feldern, Regeln und Details, die
Tabellenverknüpfungen und die Menüs der App; wählbar sind Auswertungen (freigegebene und eigene), Rollen mit Rechten,
geplante Aufgaben, Dokumentvorlagen, Regeln, Läufe und Prozesse und das Handbuch. Nie enthalten sind Datensätze, das Briefpapier, Zugangsdaten von Datenbankverbindungen (angebundene
Tabellen nur als Verweis), Systemmenüs, Profile (Rollen ohne App) und System-Aufgaben. Jedes Objekt trägt seinen stabilen Schlüssel,
damit sich eine installierte App später aktualisieren lässt. SAFT prüft die Datei vor dem Herunterladen auf
Stimmigkeit; der Export steht im Änderungsprotokoll. In Auswertungen gehen die Angaben „Angelegt/Geändert am und von“ mit; Filter auf **bestimmte Personen** – auch auf Benutzer-Felder – werden nicht exportiert (Benutzer gibt es nur in dieser Installation), „bin ich“, „ist leer“ und „ist nicht leer“ bleiben. Benutzer-Felder gehen als Feldtyp mit, nie mit Werten. Enthält die App Benutzer-Felder, nennt das Paket die kleinste SAFT-Version (`saft_min`, 0.12.0); ein Paket für eine neuere Version wird mit einer Meldung abgelehnt. **Regeln, Läufe und Prozesse** gehen mit ihrer **freigegebenen Version** mit (ab SAFT 0.18.0, `saft_min`); eine Definition ohne Freigabe nennt der Dialog unter der Auswahl und lässt sie weg, persönliche Definitionen und Vorschläge des Assistenten gehören nie dazu. **Schnittstellen:** Freigaben von Tabellen und Feldern und die
Version der Schnittstelle gehen mit. Was die App von anderen Apps nutzt, steht unter `requires` (App, Version,
Tabellen, genutzte Felder). Rollen nehmen von Tabellen anderer Apps nur das Leserecht auf freigegebene Tabellen mit;
übrige Rechte ausserhalb der App gehören nicht zur Definition.

**Installieren:** **„App installieren …“** oben auf der Seite (Recht *Apps: installieren*) lädt eine solche Datei hoch
und zeigt eine **Vorschau**: Name, Version und Präfix, was angelegt wird, Hinderungsgründe (rot) – etwa wenn die App oder
eine gleichnamige Tabelle schon da ist –, Hinweise (gelb) und das Diagramm der Tabellen. Installiert wird als:

- **neue App (wie exportiert)** – mit denselben stabilen Schlüsseln, damit sie sich später aktualisieren lässt; eine schon
  installierte App wird abgelehnt.
- **Kopie (neuer Name und Präfix)** – z. B. eine Testkopie auf demselben System: Die Tabellen bekommen das neue Präfix
  (`lager_artikel` → `lager2_artikel`), ebenso alle Verweise darauf (Verknüpfungen, Summen in Formeln, Auswertungen,
  Menüs, Datenrechte der Rollen, Grundtabelle und Abschnitte wie `{{#lager_positionen}}` in Dokumentvorlagen); alle
  Schlüssel sind neu.

Die App entsteht **deaktiviert** – prüfen, dann aktivieren. Regeln, Läufe und Prozesse entstehen **inaktiv und ohne Freigabe** – prüfen und unter *Automatisierung* freigeben; Prüffehler nennt das Ergebnis als Hinweis. Ihre Startrechte gehen mit den Rollen mit; bekommt eine Rolle das Präfix, folgen ihr die Empfänger in den Abläufen. Gibt es den Schlüssel einer Regel, eines Laufs oder Prozesses (z. B. `mahnlauf`) schon in einer anderen App, verhindert das die Installation; eine Kopie stellt das neue Präfix voran (`lager2_mahnlauf`), auch bei Aufrufen anderer Prozesse und den Startrechten. Systemrechte in einer Rolle des Pakets werden nicht übernommen (Hinweis in der Vorschau, beim
Aktualisieren im Änderungsplan). Ist ein Rollenname schon vergeben, erhält die Rolle das
Präfix der App (z. B. `vertrieb-lager2`); Auswertungen gehören der installierenden Person; Dateifelder kommen ohne
Dateien. Fehlende Plugins verhindern das Installieren nicht; die Spalte **Hinweise** nennt sie, bis sie installiert
sind. **Angebundene Tabellen** werden inaktiv angelegt: Gibt es eine Datenbankverbindung gleichen Namens, werden sie ihr
zugeordnet und mit der Datenbank abgeglichen, sonst bleiben sie ohne Verbindung (siehe
[Table-Connector](#10-table-connector), „Ohne Verbindung“). Scheitert das Anlegen mittendrin, bleibt die App deaktiviert
stehen und lässt sich mit „Entfernen …“ abbauen. Der installierte Stand wird als **Ausgangsstand** gespeichert
(Spalte **Installiert**, z. B. „Installiert: 1.2 am 20.11.2026“) – Grundlage für das spätere Aktualisieren. Installieren steht im Änderungsprotokoll.

**Benötigte Schnittstellen:** Nutzt die App Tabellen anderer Apps, nennt die Vorschau sie unter „Nutzt Schnittstellen
anderer Apps“ (z. B. „Lagerverwaltung › lager_artikel (Felder: artikelnummer, bezeichnung)“). Fehlt eine solche Tabelle
oder ist sie bzw. ein genutztes Feld nicht freigegeben, verhindert das das Installieren – zuerst die andere App
installieren bzw. freigeben. Ist die andere App deaktiviert oder hat ihre Schnittstelle eine andere Version (die
Felder sind aber da), gibt es nur einen Hinweis. Eine Kopie verweist weiter auf dieselbe Tabelle der anderen App; ihre
eigenen Freigaben übernimmt sie, mit Version 1.

**Aktualisieren:** Eine installierte App bringen Sie mit **„Aktualisieren …“** (Aktionsmenü der App, Recht *Apps:
aktualisieren*) auf den Stand einer neueren Datei derselben App. Das Zusammenspiel:

```
Entwicklung (Quelle) ──Exportieren──▶ Datei 1.0 ──„App installieren“, neue App──▶ Produktion
        │ weiterentwickeln                                                          ▲
        └──────────────Exportieren──▶ Datei 1.1 ──────────„Aktualisieren …“──────────┘
```

- **Dieselbe App** erkennt SAFT am **App-Schlüssel**, jedes Objekt (Tabelle, Feld, Auswertung, Menü, Rolle …) an seinem
  eigenen Schlüssel – nicht am Namen. Ein umbenanntes Feld bleibt so dasselbe Feld, die Daten bleiben.
- Aktualisieren lässt sich daher nur eine App, die **aus derselben Quelle stammt**: als „neue App (wie exportiert)“
  installiert, mit denselben Schlüsseln. Eine **Kopie** (neuer Name und Präfix) bekommt neue Schlüssel und ist danach
  eine eigenständige App – sie lässt sich nur aus ihren eigenen Exporten aktualisieren, nie das Original aus einer Kopie
  oder umgekehrt. Wer auf demselben System eine Testfassung entwickeln will, die später das Original aktualisiert,
  braucht dafür ein zweites System (Test), auf dem die App als neue App installiert ist.
- **Schlüssel nie von Hand ändern:** Ersetzt man in der Datei den App-Schlüssel, erscheinen alle Tabellen der Datei
  als neu und alle Tabellen der installierten App als „im Paket entfernt“ – das Aktualisieren würde sie deaktivieren
  bzw. (auf Wahl) mit ihren Daten löschen.

**Der Änderungsplan** vergleicht drei Stände: den **Ausgangsstand** (Stand der letzten Installation bzw. Aktualisierung,
Spalte „Installiert“), den **aktuellen Stand** in SAFT und das **Paket**. Was nur das Paket ändert, wird übernommen;
was nur in SAFT angepasst wurde, bleibt; haben beide dieselbe Eigenschaft verschieden geändert, ist es ein
**Konflikt** – nicht vorgewählt, ohne Wahl bleibt der Stand in SAFT. Tabellen und Felder, die seit dem Ausgangsstand in
SAFT angelegt wurden und im Paket fehlen, stehen unter „Nur in SAFT, bleibt unverändert“ und werden nie entfernt. Eine
App ohne Ausgangsstand (hier erstellt) lässt sich ebenfalls aktualisieren; dann ist jede Abweichung ein Konflikt.

**Regeln, Läufe und Prozesse beim Aktualisieren:** Ändert das Paket einen Ablauf, entsteht eine neue Version als **Entwurf**; die freigegebene Version läuft weiter, bis jemand den Entwurf freigibt. Fehlt eine Definition im Paket, wird sie deaktiviert (vorgewählt); Löschen ist ein eigener, zerstörender Schritt und gesperrt, solange Instanzen offen sind – Instanzen und Protokoll bleiben auch dann. Eine Definition mit demselben Schlüssel in SAFT wird wie unten übernommen. **Bestimmte Personen** als Empfänger gelten nur in einer Installation: Der Export lässt sie weg (der Dialog nennt die betroffenen Definitionen), beim Installieren wählen Sie die Empfänger neu, und beim Aktualisieren bleiben die Personen Ihrer Installation an ihrem Schritt erhalten.

**Gleichnamiges in SAFT:** Bringt das Paket eine Tabelle, ein Feld, eine Rolle oder einen Menüeintrag, den es in SAFT
unter demselben Namen schon gibt (von Hand angelegt, nicht aus dem Paket), wird das Objekt **übernommen** (Schritt „in
SAFT schon vorhanden – übernehmen“, sicher, vorgewählt): Es erhält den Schlüssel der App, Daten und Bezüge
(Zeilenrechte, Formeln, Auswertungen) bleiben. Weitere Abweichungen – etwa Bezeichnung, Pflicht, Auswahlwerte oder
Rechte einer Rolle – erscheinen als Konflikt; ohne Wahl bleibt der Stand in SAFT. Passt ein gleichnamiges Feld nicht
(anderer Typ, Verknüpfung auf eine andere Tabelle, Einstellungen, die die Daten nicht vertragen) oder gehört eine
gleichnamige Tabelle einer anderen App, ist das Aktualisieren **gesperrt**: Der Plan nennt den Grund unter „Nicht
ausführbar“, es wird nichts ausgeführt und nichts gesichert. Benennen Sie das Feld in SAFT um und aktualisieren Sie
erneut. Gibt es den Namen einer neuen Rolle ausserhalb der App, erhält sie wie beim Installieren das Präfix der App.

Die **Vorschau** nennt Versionen, Hinderungsgründe (z. B. Datei einer anderen App, fehlende Schnittstelle) und Hinweise
(z. B. keine neuere Version) und listet die Schritte mit ihrer Einstufung:

| Einstufung | Bedeutung | Beispiele |
|---|---|---|
| sicher (vorgewählt) | keine Daten betroffen | neue Tabelle oder neues Feld, Bezeichnung, Merkmale, neue Auswahlwerte, Reihenfolge |
| heikel (vorgewählt) | vorhandene Daten oder Abläufe betroffen, nichts geht verloren | Typänderung mit Werten, technischer Name, Pflicht oder eindeutig bei vorhandenen Daten, Feldregeln, die vorhandene Werte verletzen, Formel, wegfallende Auswahlwerte, Tabellenregeln, Deaktivieren; Rechte einer Rolle entziehen (mit Anzahl Personen), Rolle umbenennen, Menü in eine andere Gruppe, Ziel einer Tabellenverknüpfung, Schreiben auf eine angebundene Tabelle einschalten; Auswertung, Menü, Tabellenverknüpfung, Aufgabe oder Rolle ohne Mitglieder entfernen |
| zerstörend (nicht vorgewählt) | Daten oder Zugang gehen verloren | Feld oder Tabelle mit Daten löschen, Rolle mit Mitgliedern entfernen – nur mit zusätzlicher Bestätigung |

Fehlt ein Feld oder eine Tabelle mit Daten im Paket, wird es zuerst nur **deaktiviert** (Daten bleiben); Löschen ist ein
eigener Schritt. Ohne Daten wird direkt gelöscht. **Nicht ausführbar** (mit Grund) sind Änderungen, die der
Table-Designer ablehnen würde – etwa eine Typänderung, bei der Werte verloren gingen (z. B. „1 Wert ist länger als 30
Zeichen“) – und Änderungen an Schnittstellen, die andere Apps nutzen. Ebenso aktualisiert werden **Tabellenverknüpfungen, Auswertungen, Menüs, Rollen, Aufgaben, Dokumentvorlagen, Handbuch und angebundene
Tabellen** – je Eigenschaft (z. B. „Auswertung …: Name A → B“, „Menü …: Gruppe A → B“, „Rolle …: Rechte: + …, − …“):

- **Rollen:** Rechte und ausgeblendete Menüs ändern sich als Differenz; Rechte ausserhalb der App bleiben. Eine neue Rolle
  mit schon vergebenem Namen erhält das Präfix der App.
- **Auswertungen:** neue gehören der aktualisierenden Person; persönliche Auswertungen anderer bleiben unberührt.
- **Menüs:** Die Gruppe wird über ihren Schlüssel erkannt – eine umbenannte Gruppe verschiebt ihre Einträge nicht.
- **Dokumentvorlagen:** Inhalt, Empfänger, Dateiname, Ablage und Aktiv je Eigenschaft. Eine im Paket entfernte Vorlage
  wird gelöscht; schon erzeugte Dokumente bleiben bei ihren Datensätzen (Hinweis mit Anzahl).
- **Nicht ausführbar** ist das Entfernen einer Tabellenverknüpfung, die eine bleibende Auswertung nutzt, oder einer
  Menügruppe mit bleibenden Einträgen, ebenso eine Aufgabe unbekannter Art (z. B. aus einem fehlenden Plugin) oder
  ohne ihre Tabelle bzw. Verbindung.
- **Angebundene Tabellen:** nur die Seite von SAFT (Bezeichnungen, Merkmale der Spalten, Schreibrechte, Export);
  Quelle, Verbindung und Schlüssel ändert das Aktualisieren nicht (Hinweis). Fehlt eine im Paket, wird sie nur
  deaktiviert.

Ist nichts zu tun, heisst die Schaltfläche **„Schliessen“** – es wird weder gesichert noch ein neuer Ausgangsstand
gespeichert.

**Ausführen:** Vorher wird eine Sicherung angelegt; dann laufen die gewählten Schritte über die Operationen des
Table-Designers mit allen Schutzregeln (angebundene Tabellen, neue Tabellen und Felder, Änderungen, Freigaben, Tabellenverknüpfungen, Auswertungen, Menüs,
Rollen, Aufgaben, Dokumentvorlagen, Handbuch, zuletzt Entfernen, Deaktivieren und Löschen). Danach ist das Paket der neue Ausgangsstand und seine Version die Version der App. Scheitert ein Schritt,
bricht das Aktualisieren ab und meldet, wie viele Schritte schon ausgeführt sind und wo die Sicherung liegt; dieselbe
Datei nochmals gewählt zeigt nur noch den Rest. Aktualisieren steht im Änderungsprotokoll.

**Deaktivieren und aktivieren:** Im Aktionsmenü (drei Punkte) einer App; Recht *Apps: verwalten*. Eine deaktivierte
App verschwindet für alle ausser dem Super-Admin: nicht mehr im Umschalter, keine Menüs, Auswertungen und Kacheln, kein
Zugriff auf ihre Tabellen (auch nicht über Links, Auswertungen oder Export); ihre geplanten Aufgaben werden
übersprungen (mit Vermerk). Daten, Rollen und Rechte bleiben unverändert – Aktivieren stellt alles wieder her. Der
Super-Admin sieht sie im Umschalter mit dem Vermerk „(inaktiv)“, etwa um eine neue App vor der Freigabe aufzubauen.

**Entfernen (mit Inhalt):** Nur der **Super-Admin** – ein Recht dafür gibt es nicht, es lässt sich also keiner Rolle
zuteilen – und nur bei einer **deaktivierten** App. **„Entfernen …“** im Aktionsmenü fragt zweimal:

1. **Übersicht:** was endgültig gelöscht wird (Tabellen mit Anzahl Datensätze und ihren Dateien, Anbindungen des
   Table-Connectors – die externe Tabelle bleibt –, Menüeinträge, Auswertungen, Tabellenverknüpfungen, Aufgaben, Rollen
   mit Anzahl Personen, Handbuch), wer danach keine App mehr hat und was das Entfernen verhindert (z. B. Plugins, die
   Tabellen der App brauchen – sie müssen vorher deinstalliert werden). Häkchen „geprüft“.
2. **Bestätigen:** den Namen der App eintippen.

Damit ist das Entfernen nur **vorgemerkt**: Es läuft frühestens **10 Minuten** später – mit Scheduler automatisch, ohne
Cron (z. B. Webhosting) über **„Jetzt entfernen“**, das nach Ablauf erscheint. Bis dahin nimmt **„Entfernen abbrechen“**
es zurück; aktivieren lässt sich die App erst nach dem Abbrechen. Beim Ausführen sichert SAFT zuerst Datenbank und
Dateien (wie `db:backup`, Name der Sicherung in der Meldung), dann werden Aufgaben, Auswertungen, Verknüpfungen, Menüs,
Rollen, Tabellen mit Daten und Dateien, das Handbuch und die App gelöscht; die aktuelle App und die Dashboard-Anordnung
der Personen werden bereinigt. Scheitert ein Schritt, bleibt die Vormerkung mit der Meldung stehen (Status *Entfernen
fehlgeschlagen*); ein neuer Versuch setzt fort. Vormerken, Abbrechen und Entfernen stehen im Änderungsprotokoll.

**Sicherungen je App:** **„Sicherungen“** im Aktionsmenü einer App (Recht *Apps: sichern*) listet die Sicherungen
der Daten dieser App: Zeitpunkt, Art (geplant, von Hand, vor Aktualisieren, vor Entfernen, vor Wiederherstellen), Datensätze, Dateien, Grösse,
SAFT-Version und wer gesichert hat. Eine Sicherung enthält alle Tabellen des Table-Designers der App mit ihren
Datensätzen (auch im Papierkorb), die Angaben und Inhalte ihrer Dateien und erzeugten Dokumente sowie den Aufbau der App
zum Vergleich – nicht aber berechnete Felder (sie werden neu berechnet), angebundene Tabellen, Datenstände, das
Änderungsprotokoll und andere Apps. Format `saft-appdata/1`, eine ZIP-Datei je Sicherung unter
`storage/backups/apps/<Kennung der App>/`, lesbar nur für den Webserver.

- **„Jetzt sichern“** startet die Sicherung als [Arbeit](#arbeiten); kleine Apps sind nach wenigen Sekunden fertig,
  sonst öffnet sich die Seite der Arbeit mit dem Fortschritt.
- **Während der Sicherung ist die App für alle nur lesbar:** Lesen, Auswertungen und Export gehen weiter; wer speichert,
  erhält „Die App wird gerade gesichert …“ und speichert nach der Sicherung nochmals – die Eingaben bleiben im
  Formular. Den Aufbau der App (Tabellen, Felder) ändert in dieser Zeit niemand, Importe, Sammeländerungen und andere
  schreibende Arbeiten der App starten nicht, ihre Aufgaben laufen beim nächsten Termin. Andere Apps sind nicht
  betroffen. Läuft beim Start schon eine schreibende Arbeit der App, beginnt die Sicherung nicht.
- **Herunterladen** und **Löschen** nur der Super-Admin: Die Sicherungen enthalten alle Personendaten der App. Beides
  steht im Änderungsprotokoll.
- **Geplant** über die Aufgabe [App sichern](#12-geplante-aufgaben) (ab Werk täglich für alle Apps). **Vor
  Aktualisieren und Entfernen** legt SAFT neben der Vollsicherung zusätzlich eine Sicherung der App an.
- **Aufbewahrung:** geplante Sicherungen nach den Werten der Aufgabe, die übrigen je App mindestens 5 und sonst 90 Tage.

**Wiederherstellen** (nur der Super-Admin) setzt die Daten der App auf den Stand einer Sicherung zurück. Die Arbeit in
anderen Apps seit der Sicherung bleibt erhalten, ebenso der Aufbau der App, das Änderungsprotokoll und die Zähler der
Nummernkreise.

1. **„Wiederherstellen …“** bei einer Sicherung prüft zuerst, ohne etwas zu ändern (bei grossen Apps auf der Seite der
   Arbeit, von dort führt **„Vorschau öffnen“** zurück). Die **Vorschau** zeigt je Tabelle die Datensätze heute und in
   der Sicherung und wie viele geändert werden, zurückkommen (seither endgültig gelöscht) und gelöscht werden (seither
   neu), dazu Hinweise und darunter die **Änderungen seit der Sicherung** je Person und Tabelle – diese Arbeit geht
   verloren. Häkchen „geprüft“.
2. **Bestätigen:** Hinweis auf die Sperre, wer in den letzten 15 Minuten in der App geschrieben hat, Namen der App
   eintippen.

Ablauf und Regeln:

- **Die App ist während der Wiederherstellung für alle gesperrt**, auch für den Super-Admin: Ihre Tabellen zeigen
  „Wiederherstellung läuft“, ihre Menüeinträge sind ausgeblendet, Auswertungen und Kacheln auf ihre Daten melden den
  Grund, auch in anderen Apps. Läuft noch ein Import oder eine andere schreibende Arbeit der App, wartet die
  Wiederherstellung bis zu 10 Minuten darauf.
- **Zuerst wird der aktuelle Stand gesichert** (Art „vor Wiederherstellen“). Scheitert das Einspielen oder bricht man
  die Arbeit ab, spielt SAFT diesen Stand automatisch wieder ein; die Arbeit endet dann mit „fehlgeschlagen, der
  vorherige Stand ist wieder eingespielt“. Scheitert auch das, bleibt die App gesperrt, die Super-Admins erhalten eine
  Nachricht, und die Systemadministration spielt eine Sicherung mit `app:restore … --recover` ein.
- **Abgleich statt Austausch:** Datensätze werden über ihre Nummer (id) geändert, eingefügt oder gelöscht; Gleiches
  bleibt unberührt. Verweise anderer Apps auf bestehende Datensätze bleiben deshalb erhalten. Zeigt eine andere App
  (oder eine seither neue Tabelle) auf einen Datensatz, der gelöscht würde, lässt sich nicht wiederherstellen – die
  Vorschau nennt die Stelle. Zeigt die Sicherung auf einen Datensatz einer anderen App, den es nicht mehr gibt, wird der
  Verweis geleert und im Bericht genannt.
- **Aufbau seither geändert:** Felder werden über ihre Kennung zugeordnet, umbenannte finden ihre Werte. Entfernte
  Felder und Tabellen entfallen, neue Felder behalten bei bestehenden Datensätzen ihren Wert. Hindernisse sind ein
  seither neues Pflichtfeld für zurückkommende Datensätze, Werte, die nicht mehr zum Feldtyp passen, und Doppel in einem
  seither eindeutigen Feld.
- **Ohne Regeln und Benachrichtigungen:** Es ist eine Wiederherstellung, keine fachliche Änderung. Vorgaben, Prüfungen
  von Plugins, E-Mails und Webhooks laufen nicht; berechnete Felder werden danach neu berechnet. Neue Datensätze
  erhalten nie eine Nummer, die schon vergeben war; Nummernkreise gehen nicht zurück.
- **Protokoll:** je Tabelle ein Eintrag „aus Sicherung … wiederhergestellt“ mit den Zahlen, im Verlauf jedes
  Datensatzes als Zeile „Wiederhergestellt aus Sicherung vom …“. **Rückgängig** im Verlauf und bei Sammeländerungen
  ist für Einträge vor der Wiederherstellung nicht mehr möglich. Den Bericht zeigt die Seite der Arbeit.
- Dateien kommen zurück, wenn die Sicherung sie enthält; Dateien ohne Angabe räumt später *Dateien aufräumen* weg.

Ältere Vollsicherungen von vor den App-Sicherungen lassen sich nur von
Hand verwerten: in eine leere Hilfsdatenbank einspielen, SAFT darauf zeigen lassen und dort die App sichern.

**Nach dem Update:** Bestehende Installationen erhalten eine App „Bestehende Daten“ mit allen vorhandenen Tabellen,
Menüs, Auswertungen, Rollen und Aufgaben; System-Menüs, Profile und System-Aufgaben bleiben ohne App. Neue
Installationen beginnen ohne App; die Demo-Daten legen je eine eigene App an (Shop, Lager, Forschung). Aufteilen lässt sich „Bestehende Daten“ mit „In andere App verschieben“
(oben).

**Zeilenrechte in der Demo Musikschule:** Die Demo *Musikschule* (ab Version 1.7) zeigt Zeilenrechte an einem
vollständigen Beispiel. Die Tabelle *Lehrpersonen* hat das Benutzer-Feld **Benutzerkonto**, die Rolle **Lehrperson**
sieht nur die eigenen Kurse (`lehrperson.benutzer = user()`), deren Lektionen, Anmeldungen und Präsenzen
(`master(…)`), die angemeldeten Schülerinnen und Schüler (`exists(musikschule_anmeldungen, …)`) und den eigenen
Datensatz bei den Lehrpersonen; Präsenzen darf sie erfassen, Rechnungen, Zahlungen, Mietverträge und Kontaktpersonen
sieht sie nicht. Ab Version 1.8 hat die Rolle auch die Rechte *Stundenplan* und *Präsenz erfassen* des Plugins
*Musikschule: Planung*; beide Seiten zeigen dann nur den eigenen Unterricht. Der Demo-Seeder legt je Lehrperson einen Benutzer `vorname.nachname@musikschule.example` mit den
Rollen *benutzer* und *Lehrperson* an und trägt ihn bei der Lehrperson ein. Ab Version 1.17 gibt es dazu die Rolle
*Schulleitung* mit dem Benutzer `schulleitung@musikschule.example`: Sie liest alles, pflegt die Unterrichtsplanung
(Kurse, Lektionen, Lehrpersonen, Räume, Semester), sieht die Finanzen nur und entscheidet über den Zahlungsaufschub. Das Passwort kommt aus
`DEMO_USER_PASSWORD` in der `.env` ([Sysadmin-Handbuch](SYSADMIN_GUIDE.de.md)), sonst ist es zufällig. Ohne
Anmeldung als Lehrperson: **Ansicht als Rolle …** mit *Lehrperson* und als Person z. B. *Luca Moretti*
(siehe *Ansicht als Rolle und Person* in [Kapitel 2](#2-rollen-und-rechte)).

## 16. Dokumente

SAFT erzeugt Dokumente wie Rechnungen und Briefe als PDF. Gestaltung und Inhalt sind getrennt:

- **Briefpapier** (**Administration → Anwendung → Briefpapier**): Hintergrund oder Kopf mit Logo, Schrift, Farben,
  Ränder und Absender – einmal für die Installation, bei Bedarf je App abweichend.
- **Dokumentvorlagen** (**Administration → Anwendung → Dokumentvorlagen**): was auf dem Briefpapier steht – Empfänger,
  Betreff, Positionen, Summen, Texte – mit Platzhaltern für die Felder eines Datensatzes.

Erstellt werden Dokumente in der Zeile eines Datensatzes mit dem Symbol **„Dokument erstellen“** – von Personen mit dem
Recht *Dokumente: erzeugen* in der App (siehe [Anwenderhandbuch, Abschnitt 4.10](USER_GUIDE.de.md#410-dokumente-erstellen)).
Für mehrere Datensätze auf einmal wählen sie die Zeilen mit Häkchen und **„Dokumente erstellen“** im Tabellenkopf –
ein PDF mit allen Dokumenten oder ein ZIP. Das läuft als [Arbeit](#arbeiten) ohne Obergrenze; die Systemadministration
kann mit `DOCUMENTS_BATCH_MAX` eine setzen.

### Briefpapier

**Für wen es gilt:** Oben wählen Sie unter **Briefpapier für** entweder **Alle Apps (Installation)** oder eine App.
Das Briefpapier der Installation gilt für alle Apps. Eine App legt nur ihre **Abweichungen** fest: Leere Felder
übernehmen den Wert der Installation, der grau im Feld steht – so kann z. B. die Musikschule ein eigenes Logo haben
und sonst alles übernehmen. **Abweichungen entfernen** (nur bei einer App) löscht die Einstellungen und Dateien der
App; danach gilt wieder das Briefpapier der Installation. Wird eine App entfernt, wird ihr Briefpapier mitgelöscht.

**Rechte:** Das Briefpapier der Installation ändert, wer *Globale Einstellungen: bearbeiten* hat; das einer App, wer
in dieser App das Recht *Dokumente: verwalten* hat (über eine Rolle der App, siehe [Kapitel 15](#15-apps-fachanwendungen)).

| Abschnitt | Einstellungen |
|---|---|
| **Briefpapier** | **Briefpapier erste Seite (PDF)** und **Briefpapier Folgeseiten (PDF)**; ohne PDF **Logo** und **Logohöhe** |
| **Schrift und Farben** | Hausschrift **normal**, **fett** und **kursiv** (.ttf); **Primärfarbe**, **Sekundärfarbe**, **Textfarbe** |
| **Satzspiegel** | Ränder in mm für **Erste Seite** und **Folgeseiten**; **Adressfeld** links oder rechts; **Absenderzeile** |
| **Absender** | Firma, Adresse, MWST-Nummer, IBAN, Kontakt – erscheinen im Kopf und stehen Vorlagen als Platzhalter zur Verfügung. Darunter **Für die QR-Rechnung**: Strasse, Hausnummer, PLZ, Ort, Land und QR-IBAN (siehe [QR-Rechnung](#qr-rechnung)) |
| **Archivierung** | **PDF/A-3b** (Vorgabe ein); bei einer App: *wie Installation*, *ein* oder *aus* |

### Briefpapier als PDF

Am genauesten wird das Briefpapier, wenn es fertig gestaltet als PDF kommt (z. B. aus InDesign, Affinity oder Word).
SAFT legt es unter jede Seite: Seite 1 der Datei unter die erste Seite, Seite 2 unter die Folgeseiten. Eine eigene
Datei für die Folgeseiten ersetzt Seite 2; ohne beides bleiben die Folgeseiten leer. Beim Speichern prüft SAFT die
Datei: Ein PDF, das sich nicht lesen lässt (z. B. verschlüsselt), wird abgewiesen; ein Hinweis erscheint, wenn es
nicht A4 ist oder – bei PDF/A – vermutlich Transparenzen enthält (Schatten, halbtransparente Flächen). Ein solches
Briefpapier ohne Transparenz exportieren, z. B. als PDF/X-1a oder PDF/A.

Die **Ränder** im Satzspiegel bestimmen, wo der Text steht – so wählen, dass er nicht in Logo, Linien oder Fusszeile
des Briefpapiers läuft. Die Fusszeile mit **Seite x / y** setzt SAFT unten rechts.

### Ohne Briefpapier-PDF: Kopf mit Logo

Ohne PDF setzt SAFT auf die erste Seite einen einfachen **Kopf** mit Logo und Absender (Firma, Adresse, Kontakt) –
auf der Seite **gegenüber dem Adressfeld**: Adressfeld rechts (Schweiz), Kopf links; Adressfeld links (DIN 5008), Kopf
rechts. Reicht der Kopf tiefer als der obere Rand, beginnt der Inhalt darunter.

- **Logo:** SVG, PNG oder JPEG, höchstens 1 MB. Ein SVG wird beim Speichern bereinigt (ohne Skripte und Verweise
  nach aussen); Text darin in Pfade umwandeln, sonst erscheint er in der Standardschrift. Leerraum um die Zeichnung
  vorher wegschneiden, sonst steht das Logo nicht bündig mit dem Absender. Grosse Bilder bettet SAFT auf 1000 Pixel
  Breite verkleinert ein.
- **Logohöhe:** 5 bis 40 mm, Vorgabe 15 mm. Die Breite folgt aus dem Seitenverhältnis, höchstens 80 mm – ein
  breiteres Logo wird entsprechend kleiner.
- PNG- und GIF-Logos braucht die PHP-Erweiterung **gd**; fehlt sie auf dem Server, weist ein Hinweis beim Speichern
  darauf hin (siehe [Anhang C, Abschnitt 1](INSTALL_PRODUCTION.de.md#1-was-der-server-bieten-muss)).

### Schrift, Farben und Adressfeld

- **Hausschrift:** TrueType-Datei (.ttf); ihre Lizenz muss das Einbetten in PDFs erlauben. SAFT prüft beim Hochladen,
  ob sich die Datei verwenden lässt. Fett und kursiv sind optional – fehlen sie, erscheint die normale Schrift. Ohne
  Hausschrift: DejaVu Sans.
- **Farben:** Die **Primärfarbe** färbt Titel und Tabellenköpfe, die **Sekundärfarbe** Absenderzeile, Linien,
  Fusszeile und kleine Texte, die **Textfarbe** den Fliesstext.
- **Adressfeld:** an fester Stelle für Fensterkuverts – **links** nach DIN 5008 (20 mm vom linken, 45 mm vom oberen
  Rand), **rechts** nach Schweizer Brauch (118 mm bzw. 50 mm). Darüber steht klein die **Absenderzeile**; leer
  gelassen, bildet SAFT sie aus Firma und Adresse. Der Inhalt beginnt unter dem Adressfeld.

### PDF/A und Probeseite

**PDF/A-3b** ist das Format für die Langzeitarchivierung: Schriften eingebettet, Farbprofil enthalten, nichts aus dem
Internet. Es ist für die Installation voreingestellt und lässt sich je App ändern.

**Probeseite** (oben rechts) lädt ein PDF aus dem **gespeicherten** Stand herunter – erst speichern, dann prüfen. Es
zeigt Adressfeld, Schrift, Farben, eine Tabelle mit Positionen über zwei Seiten (mit wiederholtem Tabellenkopf) und
Blindtext, damit erste Seite und Folgeseiten zu sehen sind.

### Dokumentvorlagen

Eine Vorlage gehört zu einer **App** und einer **Grundtabelle**, z. B. „Rechnung“ zu *Belege*. Die Liste zeigt die Vorlagen
der App, die oben in der Auswahl **App** gewählt ist; **Kopieren** legt eine Kopie zum Anpassen an. Die Demo-Apps bringen je eine Vorlage mit: **Rechnung** im
Gitarrenshop und **Semesterrechnung** in der Musikschule. Wird eine App oder die Grundtabelle gelöscht, werden ihre Vorlagen mitgelöscht.

| Feld | Bedeutung |
|---|---|
| **Name** | je App eindeutig |
| **App**, **Grundtabelle** | Die Vorlage gilt für Datensätze dieser Tabelle; ihre Kind-Tabellen (z. B. Positionen) sind darin verfügbar |
| **Grundgerüst** | nur beim Anlegen: *Leer*, *Brief*, *Rechnung* oder *Datenblatt (alle Felder)*. SAFT baut es aus den Feldern der Grundtabelle, sobald sie gewählt ist – *Rechnung* nimmt die erste Kind-Tabelle als Positionen und berechnete Beträge als Summen |
| **Dateiname** | ohne `.pdf`, mit Platzhaltern, z. B. `Rechnung-{{belegnummer}}`; Zeichen, die Dateisysteme nicht erlauben, ersetzt SAFT |
| **Sprache aus Feld** | ein Feld mit `de`, `en`, `fr` oder `it` (z. B. Korrespondenzsprache); Zahlen, Daten und Auswahlwerte erscheinen dann in dieser Sprache. Leer: die Sprache der Person. Der feste Text der Vorlage bleibt, wie er ist |
| **Ablage im Dateifeld** | ein Dateifeld der Grundtabelle, das PDF erlaubt: Beim Erstellen ist „Im Feld … ablegen“ vorgewählt, das Dokument kommt als neue, schreibgeschützte Datei zum Datensatz (Ablegen braucht zusätzlich das Recht, den Datensatz zu bearbeiten). Leer: nur herunterladen |
| **Formate** | **PDF** (Vorgabe), **Word (DOCX)** oder **PDF und Word**. Bei beiden wählt man beim Erstellen das Format |
| **E-Mail an** | Adresse mit Platzhaltern, z. B. `{{kunde_id.email}}` oder `{{#kontaktperson}}{{email}}{{/kontaktperson}}{{^kontaktperson}}{{schueler.email}}{{/kontaktperson}}`; mehrere mit Komma. Leer: kein Versand |
| **Antwort an** | optional: Adresse für Antworten (fest oder mit Platzhaltern), sonst die Absenderadresse |
| **Betreff**, **Text der E-Mail** | reiner Text mit Platzhaltern; das PDF geht als Anhang mit. Die Vorschau zeigt die E-Mail für den Beispieldatensatz |
| **Aktiv**, **Reihenfolge** | für die Auswahl beim Erstellen |
| **Empfänger (Adressfeld)** | eine Zeile je Adresszeile mit Platzhaltern; leere Zeilen fallen weg. SAFT setzt sie ins Adressfeld des Briefpapiers, der Inhalt beginnt darunter. Leer: kein Adressfeld |
| **Inhalt (HTML)** | der Text des Dokuments als HTML mit Platzhaltern, im Code-Editor mit Hervorhebung; lange Zeilen brechen um. **„HTML einrücken“** ordnet den Inhalt wie die Grundgerüste (Tabellen und Listen über mehrere Zeilen, je Zeile, Absatz oder Überschrift eine Zeile, Abschnitte `{{#…}}` eingerückt), das Dokument bleibt gleich; gespeichert wird mit „Speichern“. Vorschläge der Assistenten kommen schon so eingerückt |

**Rechte:** Vorlagen bearbeiten darf, wer in der App das Recht *Dokumente: verwalten* hat; die Liste zeigt nur diese
Apps. Platzhalter zeigen nur, was die Person lesen darf (siehe unten).

**Word-Fassung:** Erlaubt die Vorlage Word, entsteht aus demselben Inhalt eine DOCX-Datei zum Nachbearbeiten: Kopf mit
Logo und Absender (statt eines Briefpapier-PDFs, das Word nicht als Hintergrund übernimmt), Adressfeld an derselben
Stelle, Tabellen mit den Formaten der Klassen (`positionen` mit wiederholtem Kopf, `summe`, Farben), Seitenzahlen in der
Fusszeile; Schrift Arial. Ein Logo als SVG und die QR-Rechnung gibt es nur im PDF. Word-Dateien werden nur
heruntergeladen – nie abgelegt oder per E-Mail versendet: verbindlich bleibt das PDF. In der Sammelaktion kommen sie als
ZIP. Im Verlauf steht „Dokument erzeugt“ mit Format DOCX.

**Versand per E-Mail:** Wer in der App zusätzlich *Dokumente: versenden* hat, sieht beim Erstellen den Schalter **„Per
E-Mail senden“** – einzeln mit änderbarem An, Betreff und Text und „Kopie an mich“, in der Sammelaktion je Datensatz an
die Adresse aus der Vorlage. Das Recht hat nach der Installation niemand ausser dem Super-Admin; es wird bewusst
vergeben, weil E-Mails das Haus verlassen. Versendete Dokumente werden abgelegt, wenn die Vorlage ein Dateifeld hat und
die Person den Datensatz bearbeiten darf. Kommt die Adresse über eine Verknüpfung (`kunde_id.email`), muss die Person
die verknüpfte Tabelle lesen dürfen – sonst bleibt sie leer. Mailserver: [Kapitel 7](#7-globale-einstellungen).

**KI-Assistent:** Mit dem Recht *KI-Assistent: Dokumente* in der App öffnet der Knopf **Assistent** oben rechts das
Fenster **„Vorlage beschreiben“** neben dem Formular (zuerst App und Grundtabelle wählen) – z. B. „Mahnung mit offenen Positionen und Zahlungsfrist 10 Tage“ oder danach
„Spalte Rabatt ergänzen“. Ein Vorschlag ersetzt Empfänger, Inhalt und Dateiname (beim Anlegen auch den Namen) und,
wenn Sie einen Versand per E-Mail wünschen, An, Betreff und Text der E-Mail; die Vorschau zeigt ihn sofort; gespeichert ist er erst mit der Vorlage. **Rückgängig** stellt den Stand davor wieder her,
**Neu beginnen** beginnt ein neues Gespräch. Im Verlauf steht eine kurze Notiz der KI, etwa wenn ein gewünschter Betrag als
berechnetes Feld in der Tabelle fehlt. An den Anbieter gehen nur die Beschreibung, die Vorlage und die Felder der
Grundtabelle, ihrer Verknüpfungen und Kind-Tabellen (Auswahlwerte nur mit „Werte von Auswahlfeldern übertragen“) – nie
Datensätze. Fehler der Prüfung und PDF-Hinweise (z. B. Flexbox) gehen einmal zur Korrektur an die KI zurück. Einrichtung,
Tageslimit und Protokoll wie bei den anderen Assistenten ([Kapitel 13](#13-ki-funktionen)). Neue Vorlagen beginnen in
der App, die in der Liste gewählt war.

**Gestalten:** Schrift, Farben, Kopf und Fusszeile kommen aus dem Briefpapier. Die Vorlage verwendet dafür Klassen:
`primaer`, `sekundaer` (Farben), `klein`, `fett`, `rechts`; eine Tabelle mit der Klasse `positionen` erhält einen
farbigen Kopf, der auf jeder Seite wiederholt wird, eine Zeile mit der Klasse `summe` eine Linie darüber. Spalten und
Layouts entstehen mit Tabellen (Breiten mit `width="40%"`); Flexbox, Grid, `float` und `position` stellt das PDF
nicht dar. Bilder nur eingebettet (`data:image/…`), nichts aus dem Internet.

### Platzhalter

Ein Platzhalter in doppelten geschweiften Klammern zeigt den Wert **wie in SAFT**: Zahl mit Tausendertrennung, Datum,
Bezeichnung des Auswahlwerts, Anzeige der Verknüpfung – in der Sprache des Dokuments. Die **Feldauswahl** rechts neben
der Vorschau fügt Platzhalter per Klick an der Schreibmarke ein, im Empfänger oder im Inhalt.

| Schreibweise | Bedeutung |
|---|---|
| `{{belegnummer}}` | Feld der Grundtabelle |
| `{{verantwortlich}}`, `{{verantwortlich.email}}` | Benutzer-Feld: Name der Person (gelöschter Benutzer wie in der Liste) bzw. ihre E-Mail, z. B. als Empfänger einer E-Mail |
| `{{kunde_id}}`, `{{kunde_id.ort}}` | Anzeige der Verknüpfung bzw. ein Feld des verknüpften Datensatzes (bis drei Schritte, z. B. `{{kunde_id.firma_id.ort}}`) |
| `{{#gitarren_buchungen}} … {{/gitarren_buchungen}}` | je Kind-Datensatz wiederholen (z. B. eine Tabellenzeile je Position), in der Reihenfolge der Erfassung; darin die Felder der Kind-Tabelle |
| `{{#bemerkung}} … {{/bemerkung}}` | nur, wenn das Feld einen Wert hat (bei Ja/Nein: wenn ja) |
| `{{^gitarren_zahlungen}} … {{/gitarren_zahlungen}}` | nur, wenn es keine gibt bzw. das Feld leer ist |
| `{{absender.firma}}`, `{{absender.iban}}` | Absender aus dem Briefpapier: `firma`, `adresse`, `mwst`, `iban`, `kontakt` |
| `{{heute}}` | Datum der Erzeugung |

**Formatierungen** folgen nach einem senkrechten Strich und sind gross geschrieben – so verwechselt SAFT sie nie mit
einem Feld:

| Formatierung | Ergebnis |
|---|---|
| `{{summe \| CHF}}` | Betrag mit zwei Stellen: 1'234.50 |
| `{{menge \| Zahl}}`, `{{menge \| Zahl:2}}` | Zahl wie gespeichert bzw. mit der Anzahl Stellen |
| `{{datum \| Datum}}`, `{{datum \| DatumLang}}` | 22.11.2026 bzw. 22. November 2026 |
| `{{bemerkung \| Zeilen}}` | Zeilenumbrüche behalten (mehrzeiliger Text, Adresse) |
| `{{status \| Roh}}` | gespeicherter Wert statt Anzeige |
| `{{name \| Gross}}` | GROSSBUCHSTABEN |

Summen, MWST und Ähnliches rechnen die **berechneten Felder** der Tabellen – die Vorlage zeigt sie nur an. So zeigen
Dokument und Bildschirm dieselben Beträge. Seitenzahlen setzt SAFT selbst in die Fusszeile.

**Rechte:** Verknüpfte Felder und Kind-Datensätze erscheinen nur, wenn die Person, die das Dokument erzeugt, deren
Tabelle lesen darf; sonst bleiben sie leer. Die Anzeige einer Verknüpfung (`{{kunde_id}}`) erscheint immer.

### Prüfung und Vorschau

Die **Vorschau** rechts zeigt das PDF mit einem **Beispieldatensatz** (Vorgabe: der neueste, bei dem die Felder des Empfängers gefüllt sind) und aktualisiert sich
etwa anderthalb Sekunden nach der letzten Eingabe – mit dem ungespeicherten Stand. Fehler stehen statt der Vorschau
in Rot, mit Zeilennummer. Bleibt der Empfänger beim gewählten Datensatz leer (z. B. ein Beleg ohne Kunde), steht das
über der Vorschau.

Beim **Speichern** prüft SAFT die Vorlage:

- **Fehler** – Speichern nicht möglich: unbekannte Platzhalter (auch Felder einer Kind-Tabelle ausserhalb ihres
  Abschnitts), unbekannte Formatierungen, Abschnitte, die nicht oder falsch geschlossen sind, mehr als drei Schritte
  über Verknüpfungen, Teilvorlagen (`{{> …}}`).
- **Hinweise** nach dem Speichern: Flexbox, Grid, `float`, `position` und `@media` wirken im PDF nicht; Bilder von
  aussen werden nicht geladen; Skripte, Frames und externe Stylesheets entfernt SAFT.

Platzhalter führen keinen Code aus; eine Vorlage kann Daten nur anzeigen, nicht verändern.

### QR-Rechnung

Eine Vorlage kann unten den **Zahlteil mit Empfangsschein** der Schweizer QR-Rechnung anfügen (Bereich **„QR-Rechnung“**
der Vorlage, Schalter **„QR-Rechnung anfügen“**). SAFT folgt den *Swiss Implementation Guidelines QR-Rechnung* von SIX
(Version 2.4): Swiss QR Code 46 × 46 mm mit Schweizerkreuz, Schrift Liberation Sans, Trennlinien mit Schere.

| Einstellung | Bedeutung |
|---|---|
| **Zahlteil** | **Auf eigener letzter Seite** (ohne Briefpapier) oder **unten auf der letzten Seite, wenn Platz ist** – reicht der Inhalt in die unteren 105 mm, kommt er auf eine eigene Seite |
| **Betrag** | mit Platzhaltern, z. B. `{{offen \| Roh}}`; „1'234.50“ und „1234,50“ werden gelesen. Leer: Feld zum Ausfüllen |
| **Währung** | CHF oder EUR |
| **Referenz** | z. B. `{{belegnummer}}`. Mit normaler IBAN bildet SAFT daraus eine **RF-Referenz** (ISO 11649, Buchstaben und Ziffern), mit **QR-IBAN** eine **QR-Referenz** aus den Ziffern (höchstens 26, mit Prüfziffer). Leer: ohne Referenz (nur mit normaler IBAN) |
| **Mitteilung** | zusätzliche Information für den Zahler, höchstens 140 Zeichen |
| **Zahlungspflichtiger** | Name, Strasse, Hausnummer, PLZ, Ort, Land – meist aus der Verknüpfung zum Kunden. Ohne Name, PLZ oder Ort: Feld zum Ausfüllen |

**Zahlungsempfänger** ist der Absender des Briefpapiers: Firma, IBAN bzw. **QR-IBAN** und die Adresse unter **„Für
die QR-Rechnung“** (Strasse, Hausnummer, PLZ, Ort, Land; Land leer = CH). Sind Strasse, PLZ und Ort dort leer, nimmt
SAFT sie aus dem Feld **Adresse**, wenn dessen letzte Zeile „PLZ Ort“ ist (z. B. „8610 Uster“, auch „CH-8610 Uster“).
Der Name muss dem Kontoinhaber bei der Bank entsprechen.

**Hausnummer:** Der Standard verlangt Strasse und Hausnummer getrennt. Ist das Feld Hausnummer leer, trennt SAFT eine
Nummer am Ende („Bahnhofstrasse 12a“, „Hauptstrasse 3-5“) oder am Anfang („12, rue du Lac“) vom Strassennamen ab; ein
Postfach bleibt, wie es ist. Endet der Strassenname selbst auf eine Zahl, die Hausnummer im eigenen Feld angeben – beim
Zahlungspflichtigen z. B. mit einem eigenen Feld der Kundentabelle.

**IBAN und QR-IBAN:** Die IBAN muss eine Schweizer oder Liechtensteiner IBAN sein (CH/LI); beim Speichern des
Briefpapiers prüft SAFT die Prüfziffer. Die **QR-IBAN** (Stellen 5–9 zwischen 30000 und 31999) erhalten Sie von der
Bank; mit ihr lassen sich Zahlungen über die QR-Referenz automatisch zuordnen. Sie gilt **nur für CHF** – für
Rechnungen in EUR nimmt SAFT immer die normale IBAN mit RF-Referenz.

**Fehler** (z. B. „Für die QR-Rechnung fehlen im Briefpapier: PLZ, Ort“, ungültige IBAN, Betrag keine Zahl) zeigen die
Vorschau der Vorlage und der Dialog „Dokument erstellen“; das Dokument wird dann nicht erstellt. Zum Prüfen das PDF am
Bildschirm mit der Banking-App scannen – dabei wird nichts bezahlt.

### Mit der App weitergeben

Dokumentvorlagen gehören zur **App-Definition** (Teil „Dokumentvorlagen“ beim Exportieren, vorgewählt; siehe
[Apps](#15-apps-fachanwendungen)): Sie gehen mit der App auf ein anderes System und werden beim Aktualisieren
nachgeführt. Mit einer Kopie der App erhalten Grundtabelle und Abschnitte (`{{#…}}`) das neue Präfix. Das
**Briefpapier** kommt nicht mit – es gehört zum System, auf dem die App läuft. Passt eine Vorlage nach dem
Installieren nicht mehr (z. B. ein Feld fehlt), wird sie trotzdem angelegt; die Meldung nach dem Installieren bzw.
Aktualisieren nennt die Fehler, und die Vorlage lässt sich erst nach dem Anpassen wieder speichern.

## 17. Läufe (Automatisierung)

Ein **Lauf** verarbeitet eine Auswahl von Datensätzen einer App in festen Schritten: Parameter abfragen, Datensätze
auswählen, eine Vorschau zeigen, nach dem Bestätigen je Treffer dieselben Befehle ausführen – etwa ein Mahnlauf, der
überfällige Rechnungen mahnt. Wie Anwenderinnen und Anwender einen Lauf starten, steht im
[Anwenderhandbuch 4.12](USER_GUIDE.de.md#412-läufe-starten). Läufe gehören zu einer App und gehen mit ihrer freigegebenen Version in der
App-Definition mit (Teil „Regeln, Läufe und Prozesse“, siehe *Exportieren* bei den Apps); die Musikschule-Demo bringt ihren Mahnlauf und ihren Rechnungslauf ab 1.13 so mit.

**Menü:** **Automatisierung › Läufe** (oberste Ebene). Die Liste zeigt je Lauf Name, App, aktiv, freigegebene und
neueste Version und die letzte Instanz. Wer verwaltet, sieht alle Läufe seiner Apps; wer nur starten darf, nur diese.

### Lauf anlegen

**„Erstellen“** fragt nach **App**, **Schlüssel** (Kleinbuchstaben, Ziffern und „_“; nach dem Anlegen fest), **Name** und
**Beschreibung** in den Sprachen der Anwendung und nach der **Definition (JSON)** im Format `saft-process/1`. Die
Beschreibung steht oben in der Zusammenfassung und im Startdialog: Schreiben Sie in ein, zwei Sätzen, was der Lauf
fachlich tut. Ein Beispiel, der Mahnlauf der Musikschule (gekürzt):

```json
{
  "format": "saft-process/1",
  "kind": "run",
  "trigger": { "on": "manual" },
  "params": [
    { "name": "stichtag", "type": "date", "default": "today()", "label": { "de": "Stichtag", "en": "Reference date" } },
    { "name": "gebuehr", "type": "number", "default": "10", "label": { "de": "Mahngebühr in CHF" } }
  ],
  "effect": [
    { "command": "record.search", "table": "musikschule_rechnungen" },
    { "command": "record.update", "table": "musikschule_rechnungen" },
    { "command": "notify" }
  ],
  "steps": [
    { "id": "auswahl", "block": "select", "table": "musikschule_rechnungen", "as": "rechnungen", "order": ["faellig_am"],
      "where": "status = 'versendet' and offen > 0 and (isblank(mahnstufe) or mahnstufe < 3) and faellig_am < add_days(param(stichtag), -30)" },
    { "id": "vorschau", "block": "preview", "of": "@rechnungen", "show": ["rechnungsnummer", "faellig_am", "offen", "mahnstufe"] },
    { "id": "je_rechnung", "block": "foreach", "in": "@rechnungen", "do": [
      { "id": "dritte_mahnung", "block": "if", "condition": "coalesce(mahnstufe, 0) = 2", "then": [
        { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
          "title": { "de": "Rechnung {{rechnungsnummer}}: dritte Mahnung" } } ] },
      { "id": "mahnen", "block": "command", "command": "record.update",
        "values": { "mahnstufe": "coalesce(mahnstufe, 0) + 1", "gemahnt_am": "param(stichtag)",
                    "mahngebuehr": "coalesce(mahngebuehr, 0) + param(gebuehr)" } } ] }
  ]
}
```

- **`params`:** Eingaben im Startdialog mit `name`, `type` (`date`, `number`, `text`, `boolean`, `record`), optional
  `default` (fester Wert oder `today()`), `required` und `label` (Bezeichnung je Sprache; ohne sie steht der Name). In
  Formeln heisst ein Parameter `param(name)`. Ein Parameter **`record`** (Datensatz) nennt mit `table` eine Tabelle der
  App und mit `display` die Felder, die die Auswahl zeigt; der Startdialog bietet nur Datensätze an, die die startende
  Person sieht. Er hat keine Vorgabe, in Formeln ist er der Schlüssel des Datensatzes (`semester = param(semester)`).
  Ein Parameter **`person`** bietet aktive Mitglieder der App zur Auswahl an (mit Suche), bei einem Prozess für einen
  Datensatz nur die, die den Datensatz lesen dürfen; er hat keine Vorgabe, in Formeln ist er die ID der Person, im
  Platzhalter `{{param(name)}}` ihr Name, und `to: { "user": "param(name)" }` macht sie zur Empfängerin. Ein Parameter
  **`text`** kann eine **Auswahlliste** tragen: `options` mit festen Werten (`["hoch", "normal"]` oder
  `{ "value": …, "label": { "de": … } }`) oder `options_of` mit `{ "table": …, "field": … }` für die Optionen eines
  Auswahlfelds. Der Startdialog zeigt dann eine Auswahl, eine Vorgabe muss in der Liste stehen, und ein anderer Wert
  wird beim Start abgelehnt.
- **`steps`:** genau ein **`select`** (Tabelle der App und Auswahl als Formelbedingung wie in der Sammeländerung, dazu
  `order`), höchstens eine **`preview`** mit den Spalten in `show`, genau ein **`foreach`** mit den Schritten je
  Treffer: **`command`** (`record.create`, `record.update`, `record.delete`, `record.restore`, `notify`, `task.create`, dazu die
  Befehle über Mengen und Belege im nächsten Abschnitt) und **`if`** mit `condition`, `then` und `else`. Jeder Block hat
  eine eindeutige `id`. Werte in `values` sind Formeln mit den Feldern des Treffers, `param(…)` und `@name.feld` (ein
  mit `as` angelegter Datensatz). `as` am `foreach` nennt den Treffer selbst (`@schueler`, `@schueler.rechnung_an`).
  `on_error` am `foreach` wählt, was nach einem Fehler je Treffer geschieht: `continue` (Vorgabe), `pause` oder `fail`.
- **`effect`:** die **deklarierte Wirkung** – welche Befehle der Lauf auf welchen Tabellen braucht, Lesen als
  `record.search`. Der Lauf arbeitet nur mit diesen Rechten (siehe unten).
- **`limits`:** optional `max_records` (höchstens so viele geschriebene Datensätze) und `max_notifications`. Ist eine
  Grenze erreicht, hält der Lauf an; mehr Treffer als die Obergrenze der Sammeländerung (Vorgabe 5'000, `APP_DATA_BULK_MAX`) nimmt
  er nicht an. `expire_hours` (1 bis 720) ersetzt für diesen Lauf die Wartezeit aus den App-Einstellungen
  (Vorgabe 24 Stunden), nach der eine wartende oder angehaltene Instanz verfällt.

### Mengen und Belege

Drei Befehle wirken je Treffer auf mehrere Datensätze bzw. erzeugen Dokumente. Ein Beispiel ist der **Rechnungslauf**
der Musikschule: je Schülerin oder Schüler mit offenen Anmeldungen eines Semesters eine Rechnung mit einer Position je
Anmeldung, dann die Semesterrechnung (gekürzt):

```json
{ "id": "je_schueler", "block": "foreach", "in": "@schueler", "as": "schueler", "do": [
  { "id": "rechnung", "block": "command", "command": "record.create", "table": "musikschule_rechnungen", "as": "rechnung",
    "values": { "datum": "param(datum)", "status": "'versendet'", "schueler": "id", "kontaktperson": "rechnung_an" } },
  { "id": "positionen", "block": "command", "command": "record.create_each", "children": "musikschule_anmeldungen",
    "where": "status = 'aktiv' and isblank(rechnung) and semester = param(semester)",
    "table": "musikschule_rechnungspositionen",
    "values": { "rechnung": "@rechnung", "kurs": "kurs", "menge": "1", "rabatt_prozent": "rabatt_prozent" },
    "then": { "rechnung": "@rechnung" } },
  { "id": "beleg", "block": "command", "command": "document.generate", "template": "Semesterrechnung",
    "record": "@rechnung", "store": true, "collect": "pdf" } ] }
```

- **`record.create_each`** (nur in `foreach`): je Datensatz aus `children`, der auf den Treffer verweist (bei mehreren
  Verknüpfungen nennt `via` die gemeinte) und die Bedingung `where` erfüllt, ein Datensatz in `table`. Die Werte rechnen
  mit den Feldern des Kind-Datensatzes; `then` setzt danach Werte am Kind – das ist die Markierung, die einen zweiten
  Lauf davon abhält, es noch einmal zu verrechnen.
- **`record.update_where`:** setzt `values` in allen Datensätzen von `table`, die `where` erfüllen (Pflicht), z. B.
  `kunde = @kunde and betrag >= 100`.
- **`document.generate`:** erzeugt ein Dokument aus der Vorlage `template` (Name in der App) für den Treffer oder den
  Datensatz aus `record`. `store: true` legt es im Dateifeld der Vorlage ab; `collect` (`pdf` oder `zip`) fasst am Ende
  alle Dokumente dieses Schritts zu einer Datei zusammen, die auf der Seite der Instanz zum Herunterladen bereitsteht.
  Versand per E-Mail gibt es in Läufen noch nicht.

Bedingungen in `where` folgen der Auswahl: Sie dürfen auch eine Verknüpfung mit einem festen Schlüssel vergleichen
(`semester = param(semester)`, `kunde = @kunde`). Genau einen Datensatz wählt `id = param(rechnung)`, wenn der Parameter
`record` aus derselben Tabelle ist; einen Schlüssel von Hand (`id = 5`) gibt es nicht, und in `record.update_where` ist
`id` nicht möglich. Einem Feld des gewählten Datensatzes folgt `param(schueler).rechnung_an`, auch über Verknüpfungen
(`param(schueler).rechnung_an.ort.name`), in `where`, `if`, Werten und Platzhaltern `{{param(x).feld}}`, nicht in
Vorgaben. Ein Lauf für alle braucht dafür in der Wirkung das Lesen der Tabelle des Parameters und jeder Tabelle auf dem
Pfad; handelt eine Person, liest SAFT mit ihren Zeilenrechten, und ein Datensatz, den sie nicht sieht, lässt den Lauf
bzw. den Treffer scheitern. Ist ein Feld unterwegs leer, ist der Wert leer und kein Vergleich erfüllt. Ein Schritt mit
`record.create_each` oder `record.update_where` nimmt höchstens 200 Datensätze auf einmal (`PROCESS_SET_MAX`,
Systemhandbuch); mehr lässt den Treffer scheitern, ohne etwas zu schreiben – grössere Mengen gehören in einen eigenen
Lauf mit Auswahl und „Je Treffer“. Jeder geschriebene Datensatz zählt für `max_records`. Die deklarierte Wirkung braucht
für `record.create_each` das Lesen der Kind-Tabelle, das Anlegen in der Zieltabelle und mit `then` das Ändern der
Kinder; für `record.update_where` Lesen und Ändern; für `document.generate` den Befehl selbst und mit Ablage
`record.update` der Tabelle der Vorlage. Der Prüfer leitet das aus der Definition ab und nennt, was fehlt.

Die Sammeldatei liegt auf dem Server im Ordner der Instanz und wird mit den Arbeiten aufgeräumt (Aufgabe *Arbeiten
aufräumen*, nach derselben Zahl von Tagen). Herunterladen darf sie, wer die Läufe der App verwaltet, und die startende
Person, wenn ihr kein Treffer verborgen war: Die Dokumente sind mit den Rechten des Laufs erzeugt und können Daten
enthalten, die sie nicht sieht.

Felder eines verknüpften Datensatzes (`verknüpfung.feld`, etwa `kunde.gebuehr` oder `{{kunde.name}}`) lesen Läufe
für alle ohne die Zeilenrechte der Person; die verknüpfte Tabelle gehört mit `record.search` in die Wirkung, auch wenn
nur die Auswahl sie liest. Persönliche Läufe, einmalige Ausführungen und Vorschläge des Assistenten lesen sie **mit den
Rechten der Person**: Darf sie die verknüpfte Tabelle nicht sehen, ist die Formel ungültig. Blenden ihre Zeilenrechte
den verknüpften Datensatz aus, scheitert dieser Treffer mit „Ein verknüpfter Datensatz ist nicht sichtbar oder
gelöscht“; in der Auswahl gilt das Feld als leer. Eine leere Verknüpfung ist kein Fehler, der Wert ist dann leer.

Hat ein Lauf oder eine Regel aus einer früheren Version in der Auswahl ein Feld eines verknüpften Datensatzes und fehlt
dessen Tabelle in der Wirkung, zeigt das Prüfergebnis das. Ergänzen Sie `record.search` und geben Sie die neue Version
frei.

`user()` und `has_role()` sind in Läufen nicht möglich. Vergleiche mit einem leeren Feld sind nicht erfüllt; für neue
Felder ohne Wert schreiben Sie darum `isblank(feld) or …` in der Auswahl und `coalesce(feld, 0)` in Werten.

### Formular „Ablauf“

Über dem JSON steht das Formular **„Ablauf“**. Es stellt denselben Lauf aus Bausteinen zusammen; jede Änderung im
Formular schreibt das JSON neu, und eine Änderung im JSON füllt das Formular neu. Gespeichert wird immer das JSON. Das
Formular und seine fünf Teile sind eingeklappt; neben jedem Titel steht eine Kurzangabe (etwa „Rechnungen · mit
Filter“ oder „2 Schritte“), so bleibt der Aufbau des Laufs auf einen Blick sichtbar.
Ein eingeklappter Schritt nennt, was in ihm steckt („Bedingung: offen > 0 · Dann: Nachricht an die Rolle
„Buchhaltung““, bei mehreren „Dann: 3 Schritte“), und bei Nachricht, E-Mail und Aufgabe den Empfänger. Die Kurzangabe
zählt Schritte in Schritten mit („3 Schritte, davon 1 verschachtelt“). Das gilt auch für Prozesse.

- **Parameter:** Name, Art (Person, Datum, Zahl, Text, Ja/Nein, Datensatz), Bezeichnung im Startdialog je Sprache,
  Vorgabe als Formel und Pflicht; bei „Datensatz“ stattdessen Tabelle und Anzeigefelder, bei „Person“ keine Vorgabe.
  Bei „Text“ die **Auswahlliste**: feste Werte oder die Werte eines Auswahlfelds (Tabelle und Feld).
- **Zuerst:** Schritte, die einmal vor der Auswahl laufen: *Auswertung ausführen*, *E-Mail an …*, *Nachricht an …*,
  *Aufgabe an …*, *Datei anhängen* (an einen Datensatz aus einem Parameter „Datensatz“) und *Bedingung*. Typisch ist
  eine Auswertung, deren Datei eine E-Mail mitschickt (siehe [Dateien und Auswertungen](#dateien-und-auswertungen)).
  Dazu *Daten exportieren*, *Daten importieren* und *Arbeit starten* (siehe
  [Exporte, Importe und Arbeiten](#exporte-importe-und-arbeiten)) sowie *Auswertung anlegen*, *ändern*, *löschen*,
  *Menüeintrag anlegen* und *ändern* (siehe [Auswertungen und Menüeinträge](#auswertungen-und-menüeinträge)).
- **Auswahl:** der Schalter **Datensätze auswählen und je Treffer bearbeiten**, dazu Tabelle, **Filter** im
  Formeleditor (mit den Feldern der Tabelle und den Parametern als `param(name)`) und Sortierung. Ist der Schalter
  aus, fallen „Vorschau“ und „Je Treffer“ weg, und der Lauf besteht nur aus den Schritten unter „Zuerst“.
- **Vorschau:** ein oder aus, dazu die Spalten.
- **Je Treffer:** die Schritte, je Art mit eigenem Formular: *Datensatz ändern*, *Datensatz anlegen* (mit „Als
  Variable“ steht er späteren Schritten als `@name` bereit), *Datensatz löschen*, *Nachricht an …* (Person, die den Lauf
  gestartet hat, Rolle, Person aus einem Feld oder bestimmte Personen), *Aufgabe an …* (dieselben Angaben und eine Frist), *E-Mail an …* (dazu Adressen, siehe [E-Mails und heikle Schritte](#e-mails-und-heikle-schritte)), *Datei anhängen*, *Datei entfernen* und *Bedingung* mit „Dann“ und „Sonst“, die wieder solche Schritte
  enthalten. „Welcher Datensatz“ bei Ändern und Löschen ist der Treffer, sein Haupt-Datensatz über eine Verknüpfung
  oder ein Datensatz, den ein früherer Schritt angelegt hat. Darunter stehen „Bei einem Fehler“ und „Treffer als
  Variable“. Schritte und Parameter sind eingeklappt und nennen in der Überschrift das Wesentliche; ein neuer Schritt
  ist offen.

Die **Wirkung** trägt das Formular selbst ein; das Verhalten nach Zeitplan (`schedule`) und die Grenzen (`limits`)
bleiben, wie sie im JSON stehen. Kann das Formular einen einzelnen Schritt
nicht darstellen, ist nur dieser Schritt gesperrt: Er heisst **„Nur im JSON“**, zeigt seinen Wortlaut, lässt sich
verschieben und löschen und bleibt, wie er im JSON steht; alles andere bearbeiten Sie weiter im Formular. Das gilt für
die Befehle `record.create_each`, `record.update_where` und `record.restore` und für Schritte mit unbekannten
Schlüsseln. *Dokument erzeugen* (`document.generate`: Vorlage, Datensatz, im Datensatz ablegen, Sammeldatei, per E-Mail
versenden) und eine Bedingung in einer Bedingung haben ein Formular. Ganz gesperrt ist das Formular nur, wenn der Lauf
nicht die feste Form aus Auswahl, Vorschau und „Je Treffer“ hat; dann lässt er sich im JSON oder mit dem Assistenten
bearbeiten. Mahnlauf und Rechnungslauf der Musikschule passen ins Formular. Persönliche Läufe haben
dasselbe Formular, ohne Wirkung; ihre Nachrichten gehen nur an die startende Person.

### Prüfergebnis und Zusammenfassung

Beim Bearbeiten ist der Abschnitt **Definition (JSON)** eingeklappt; Zusammenfassung und Prüfergebnis zeigen den Lauf,
ein Klick auf die Überschrift öffnet das JSON. Beim Bearbeiten prüft SAFT das JSON laufend gegen das Datenmodell der App. **Fehler** (unbekanntes Feld, Tabelle einer
anderen App, Befehl nicht deklariert, ungültige Formel) verhindern die Freigabe. **Warnungen** verhindern sie nicht,
z. B. „Der Lauf ändert kein Feld seiner Auswahl. Ein zweiter Lauf träfe dieselben Datensätze noch einmal.“ Markieren Sie
verarbeitete Datensätze darum mit einem Feld, das die Auswahl ausschliesst (beim Mahnlauf `mahnstufe` und `gemahnt_am`).

Die **Zusammenfassung** beschreibt den Lauf in Sätzen: Beschreibung, „Wird von Hand gestartet.“, Parameter mit Vorgabe,
„Wählt Datensätze aus … nach einer Bedingung“, Vorschau, je Treffer die Befehle mit Feldern und Werten, Grenzen.
Bedingungen stehen nicht im Satz, sondern eingeklappt darunter als **„Genaue Bedingung“**: bei der Auswahl, bei „Wenn
die Bedingung zutrifft:“ und in Prozessen bei „Wiederholt, bis die Bedingung gilt“. Feste Werte stehen im Klartext
(Bezeichnungen von Feldern, Parametern und Auswahlwerten, „heute“), gerechnete Werte als Formel. Eine Mitteilung nennt
ihren Titel, eine Aufgabe ihre Angaben und ihre Frist, ein Unterprozess seinen Datensatz und seine Parameter. Dieselben
Sätze sieht die startende Person unter „Was dieser Lauf tut“, dort ohne den Satz zum Start. Regeln lesen sich als ein
Satz „Wenn … dann …“, ebenfalls mit Werten im Klartext („setze „Anmeldedatum“ auf heute“).

Der Abschnitt **„Ablaufbild“** darunter zeigt dieselben Sätze als Bild, in Ansicht und Bearbeiten von Läufen und
Prozessen: die Schritte untereinander, „Ja“ und „Nein“ nebeneinander, was sich wiederholt oder je Treffer läuft, in einem
Rahmen. Er ist eingeklappt und folgt beim Bearbeiten dem Stand im Editor. Im Bild lässt sich nichts ändern. Auf der Seite
einer Instanz zeigt es zusätzlich den Stand je Schritt, immer mit der Version, mit der die Instanz gestartet ist.

### Versionen und Freigabe

Speichern legt nur dann eine **neue Version** an, wenn sich das JSON geändert hat; Name und Beschreibung ändern keine
Version. Gestartet wird immer die **freigegebene** Version; eine neuere bleibt Entwurf, bis sie freigegeben ist.

**„Version N freigeben“** zeigt die deklarierte Wirkung als Rechte („Datensätze ändern: Rechnungen“). Freigeben darf
nur, wer *Prozesse: verwalten* in der App hat **und** jedes dieser Rechte selbst besitzt; für `document.generate` sind
das *Dokumente: erzeugen* und das Leserecht auf jeder Tabelle, die die Vorlage erreichen kann (verknüpfte und
Kind-Tabellen). Die Freigabe schaltet den Lauf aktiv. Ab dann arbeitet der Lauf mit der deklarierten Wirkung,
**nicht** mit den Rechten der startenden Person – so
kann ein Mahnlauf die Mahnstufe setzen, auch wenn die Buchhaltung Rechnungen sonst nicht bearbeiten darf. Die Vorschau
zeigt der startenden Person trotzdem nur, was sie sehen darf; weitere Treffer erscheinen als Anzahl.

Die Freigabe prüft SAFT **gleich nach jeder Änderung**, die sie ungültig machen kann: ein Recht oder eine Rolle
entzogen, eine Rolle gelöscht, ein Konto deaktiviert oder gelöscht, die App deaktiviert, eine Tabelle oder ein Feld
deaktiviert, im Typ geändert oder gelöscht (ein umbenanntes Feld führt SAFT in den Definitionen nach, siehe
[Verwendet in](#verwendet-in)). Zusätzlich prüft SAFT bei jedem Start und vor jedem Stück einer
laufenden Instanz. Ist die Freigabe ungültig, wird der Lauf inaktiv, und die Verwalter erhalten die Mitteilung „Lauf …
ist nicht mehr freigegeben“ mit dem Grund und einem Link auf den Lauf. Die Liste der Läufe zeigt in der Spalte
**„Aktiv“** ein Warnzeichen (Grund im Tooltip), die Seite des Laufs oben den Abschnitt **„Freigabe ungültig“**. Besteht der
Grund inzwischen nicht mehr (etwa weil das Recht zurückgegeben oder die Tabelle wieder aktiv ist), sagt der Abschnitt
das: Dann genügt **„Version N neu freigeben“**; von selbst wird der Lauf nicht wieder aktiv.

**Offene Instanzen** werden angehalten, bis der Lauf neu freigegeben ist: Eine laufende steht auf **„Angehalten:
Freigabe ungültig“**, eine wartende auf **„Wartet (Freigabe ungültig)“**; bestätigen und fortsetzen geht nicht,
abbrechen jederzeit. Das Protokoll der Instanz nennt den Halt. Prüfen Sie Rechte bzw. Datenmodell und geben Sie die
Version mit **„Version N neu freigeben“** erneut frei; ein neuerer Entwurf bleibt dabei Entwurf. Geben Sie **dieselbe** Version frei, setzen Sie die Instanz danach von Hand fort bzw. bestätigen
die Vorschau; geben Sie eine **andere** Version frei, bricht SAFT die angehaltenen Instanzen ab und meldet es der
startenden Person. Die Wartezeit der Instanz läuft weiter. Persönliche Läufe haben keine Freigabe und sind davon nicht
betroffen.

### Rechte und Instanzen

- **Prozesse: verwalten** (App-Recht): Läufe der App anlegen, ändern, freigeben, löschen und jeden Lauf starten; alle
  Instanzen der App sehen und steuern.
- **Lauf starten: <Name>** (App-Recht, entsteht mit dem Lauf): diesen Lauf starten und die eigenen Instanzen sehen und
  steuern. Sie vergeben es im [Rollenformular](#2-rollen-und-rechte) in der Rechteliste der App oder im Formular des
  Laufs im Feld „Starten dürfen: Rollen“; zusätzlich darf starten, wer das Recht der Gruppe des Laufs hat
  ([Startrechte und „Wer darf was“](#startrechte-und-wer-darf-was)).

Jeder Start ist eine **Instanz** mit Parametern, eingefrorenen Treffern, Zählern und Protokoll; die Instanzen eines
Laufs stehen in seiner Ansicht. Ein Lauf hat höchstens **eine offene Instanz**: Solange eine wartet, läuft oder
angehalten ist, ist „Starten“ gesperrt, und die Meldung nennt Person, Zeitpunkt und Zustand. Einen Lauf mit offener
Instanz können Sie nicht löschen. Das Protokoll speichert je Treffer und Schritt den Befehl, die Dauer und bei Fehlern
einen Code mit Feld, aber keine Werte.

**Verfallen:** Eine wartende oder angehaltene Instanz sperrt den Lauf nur bis zum Ende ihrer Wartezeit
(`limits.expire_hours` bzw. die Vorgabe in den [App-Einstellungen](#7-globale-einstellungen), 24 Stunden). Danach gilt sie
nicht mehr als offen und heisst in den Listen *Verfallen*; die System-Aufgabe **Abgelaufene Läufe abbrechen**
([Kapitel 12](#12-geplante-aufgaben)) bricht sie ab, ohne Cron der nächste Start oder das Öffnen der Instanz. Das Protokoll
vermerkt „Lauf verfallen“ (Code `processes.preview_expired` bzw. `processes.paused_expired`), die startende Person bekommt
die Mitteilung „Lauf … ist verfallen“, auf Wunsch auch die Verwaltung. Bestätigen oder Fortsetzen einer verfallenen
Instanz lehnt SAFT ab. Wartezeit und Ablauf nennen die Instanzseite und der Hinweis an „Starten“.

Die Verarbeitung läuft als **Arbeit „Lauf“** (Administration › Betrieb › Arbeiten): ohne Queue-Worker, solange die
Seite offen ist oder der Scheduler läuft ([Kapitel 12](#12-geplante-aufgaben)).

### Rücknahme und Protokoll

Ein beendeter Lauf (fertig, fehlgeschlagen, abgebrochen) lässt sich auf der Seite der Instanz **zurücknehmen**: Die
Rücknahme liest die alten Werte aus dem Änderungsprotokoll wie bei der Sammeländerung, legt angelegte Datensätze in den
Papierkorb und stellt gelöschte wieder her. Datensätze, die seither geändert wurden oder die Prüfungen nicht bestehen,
bleiben und werden gemeldet; versandte Mitteilungen und vergebene Nummern bleiben. Erzeugte Dokumente bleiben, wo sie
sind (Sammeldatei, Download); ein im Datensatz abgelegtes wird gelöst, weil die Änderung des Dateifelds zurückgeht. Mit
`record.create_each` angelegte Kinder kommen vor ihrem Haupt-Datensatz in den Papierkorb, markierte Kinder bekommen ihren
alten Wert zurück. Berechnete Felder zählen nicht als Änderung. Sie läuft als Arbeit „Rücknahme“
mit denselben Rechten wie der Lauf (deklarierte Wirkung bzw. die Eigentümerin) und lässt sich wiederholen, wenn
Datensätze stehen blieben. Zurücknehmen darf, wer die Instanz steuern darf; ohne Änderungsprotokoll
(`ACTIVITYLOG_ENABLED=false`) oder nach einer [Wiederherstellung](#15-apps-fachanwendungen) einer betroffenen Tabelle
ist keine Rücknahme möglich. Das **Protokoll** der Instanz zeigt jeden Schritt in Worten aus der Zusammenfassung, mit
Datensatz und Befehl; der Code steht klein darunter.

### Persönliche Läufe

Mit dem App-Recht **Prozesse: eigene Automatisierungen** legen Anwenderinnen und Anwender eigene Läufe an
([Anwenderhandbuch 4.13](USER_GUIDE.de.md#413-persönliche-läufe)). Ein persönlicher Lauf gehört einer Person, braucht
keine Freigabe und keine deklarierte Wirkung, arbeitet aber immer mit den Tabellen- und Zeilenrechten dieser Person,
auch nach Zeitplan. Der Prüfer verlangt eine Grenze `limits.max_records` und Mitteilungen nur an die startende Person.

Wer **Prozesse: verwalten** hat, sieht die persönlichen Läufe der App (Spalte und Filter „Geltung“ mit „Persönlich · Name“, JSON, Instanzen
und Protokoll), darf sie **abbrechen** und **abschalten** – die Eigentümerin bekommt dann eine Mitteilung – und
**kopieren**: als Entwurf für alle (die Wirkung leitet SAFT aus den Schritten ab, er braucht die Freigabe) oder als eigenen persönlichen Lauf. Ändern, starten,
bestätigen und zurücknehmen darf nur die Eigentümerin. Eine Kopie ist inaktiv, ohne Zeitplan und Instanzen; das
Änderungsprotokoll nennt die Herkunft.

**Einmal ausführen:** Dasselbe Recht zeigt in den Editoren von Läufen und Prozessen **„Einmal ausführen“**; „Prozesse:
verwalten“ allein genügt nicht. Es legt aus dem Stand im Editor eine einzelne Instanz ohne Definition an, ohne dort etwas
zu speichern ([Anwenderhandbuch 4.13](USER_GUIDE.de.md#413-persönliche-läufe)). Es gelten die Grenzen der
[Läufe des Assistenten](#läufe-des-assistenten): Probelauf, Freigabe nach höchstens 24 Stunden, Arbeit mit den Rechten der
Person, Mitteilungen und Aufgaben nur an sie, keine geschriebenen E-Mail-Adressen und keine Rollen oder bestimmten
Personen als Empfänger. Parameter jeder Art sind erlaubt; eine dort beim Start eingegebene Adresse gilt. Im
Änderungsprotokoll steht die Kennung `process:<uuid>`. Verliert die Person das Recht, hält SAFT einen wartenden Prozess
fest. In der Verwaltung stehen diese Instanzen im Reiter **„Einmalig“**, Herkunft *Von Hand aus dem Editor*.

### Läufe des Assistenten

Mit dem App-Recht **KI-Assistent: Daten bearbeiten** stellt der [Assistent · Daten](#assistent--daten) im Gespräch
Läufe zusammen ([Anwenderhandbuch 4.14](USER_GUIDE.de.md#414-läufe-des-assistenten)). Ein solcher Lauf hat keine
Definition in der Liste der Läufe: Er ist eine einzelne Instanz, die ihre Definition selbst trägt, und steht unter
**Automatisierung › Läufe** im Reiter **„Einmalig“**.

- **Vorschlag:** Der Assistent setzt die Definition Schritt für Schritt (Auswahl, Schritte je Treffer). SAFT prüft
  jeden Schritt wie bei einem persönlichen Lauf (keine Wirkung, Mitteilungen nur an die Person) und verlangt
  zusätzlich: Die Definition beginnt mit der Auswahl und hat keinen Zeitplan, keine Vorschau und
  keine Grenzen – die Grenzen setzt SAFT. Beim Vorschlagen friert SAFT die Treffer ein und macht einen Probelauf über
  höchstens 20 Treffer, der zurückgerollt wird. Die Instanz steht dann auf *Wartet auf Freigabe*.
- **Parameter „Datensatz“:** Parameter gibt es nur dieser Art, aus einer Auswahlkarte des Assistenten. SAFT setzt
  beim Vorschlagen den gewählten Datensatz ein (die Seite zeigt ihn bei „Parameter“) und prüft bei der Freigabe erneut,
  ob die Person ihn noch sieht; sonst lehnt SAFT die Freigabe ab.
- **Freigabe:** Freigeben darf nur die Person selbst. Pflicht ist die Grenze `max_records`, vorgeschlagen aus dem
  Probelauf und auf alle Treffer hochgerechnet; abgewählte Treffer werden übersprungen, die Freigabe ersetzt die
  Vorschau. Die Befehle `record.delete` und `record.update_where` gelten als **heikel**; jeder solche Schritt wird
  einzeln bestätigt. Danach läuft die Instanz als diese Person, mit ihren Tabellen- und Zeilenrechten, mit der Herkunft
  *Assistent* und der Kennung `assistant:<uuid>` im Änderungsprotokoll.
- **Zustände und Verfall:** Ohne Freigabe verfällt ein Vorschlag nach 24 Stunden, unabhängig von der Wartezeit der
  App und ohne Mitteilung (Code `processes.proposal_expired`). *Verworfen* heisst, die Person hat ihn verworfen,
  *Ersetzt*, dass der Assistent im selben Gespräch einen neuen vorgelegt hat. Beide haben nichts bewirkt und bleiben
  zum Nachvollziehen stehen, bis SAFT sie aufräumt (siehe „Aufbewahrung“).
- **Folgen:** Bauen mehrere Läufe desselben Gesprächs aufeinander auf, bilden sie eine **Folge**. Ein nächster Schritt
  nach einem fertigen Lauf schreibt unter der Kennung des ersten Laufs und lässt sich erst freigeben, wenn der vorige
  beendet ist. Zurückgenommen wird nur die ganze Folge, am ersten Lauf; die späteren Läufe führen mit **„Zum ersten Lauf
  der Folge“** dorthin.
- **Aufbewahrung:** Einmalige Läufe und Prozesse, vom Assistenten wie aus dem Editor, löscht die System-Aufgabe
  *Einmalige Ausführungen aufräumen* ([Kapitel 12](#12-geplante-aufgaben)) nach ihrem Ende: ausgeführte nach 365 Tagen,
  nie freigegebene (verworfen, ersetzt, verfallen) nach 30 Tagen; beide Fristen sind einstellbar. Nach einer Rücknahme
  zählt die Frist ab der Rücknahme. Eine Folge geht nur als Ganzes: Es zählt das Ende des letzten Laufs, und sobald einer
  freigegeben war, gilt die längere Frist. Was läuft, wartet, angehalten ist oder noch auf die Freigabe wartet, bleibt.
  Mit weg sind Protokoll, Aufgaben und Dateien der Instanz, und sie lässt sich nicht mehr zurücknehmen. Es bleiben die
  geänderten Daten, das Änderungsprotokoll, angelegte To-dos, gestartete Unterprozesse und ein daraus gespeicherter
  persönlicher Lauf. Instanzen gespeicherter Läufe und Prozesse räumt SAFT nicht auf.
- **Verwaltung:** Wer **Prozesse: verwalten** hat, sieht die Läufe des Assistenten der App, hält sie an und bricht sie
  ab (die Person bekommt dann eine Mitteilung). Freigeben, verwerfen, fortsetzen und zurücknehmen darf nur die Person.
- **Anhalten** gibt es für jeden laufenden Lauf, auch mit Definition: Er hält vor dem nächsten Treffer an und verfällt
  wie jede angehaltene Instanz nach der Wartezeit.
- **Für mich speichern:** Mit dem zusätzlichen Recht **Prozesse: eigene Automatisierungen** speichert die Person
  einen eigenen Lauf des Assistenten auf seiner Seite als persönlichen Lauf
  ([Anwenderhandbuch 4.15](USER_GUIDE.de.md#415-läufe-speichern-und-für-alle-beantragen)). Übernommen werden die
  Definition, die Grenze `max_records` (änderbar) und auf Wunsch ein Block `preview` nach der Auswahl. Parameter
  „Datensatz“ werden Pflicht ohne Vorgabe und darum im Startdialog gewählt; nach Zeitplan wird ein solcher Lauf
  übersprungen. Der persönliche Lauf nennt im Abschnitt **„Herkunft und Antrag“** den Lauf des Assistenten, das
  Änderungsprotokoll hält es als `saved_from` fest.

### Assistent für Läufe

Mit dem App-Recht **KI-Assistent: Automatisierung** öffnet der Knopf **Assistent** auf den Seiten eines Laufs (erstellen,
persönlich erstellen, bearbeiten) ein Fenster neben dem Formular
([Anwenderhandbuch 4.16](USER_GUIDE.de.md#416-läufe-mit-dem-assistenten-bauen-und-ändern)). Dazu braucht die Person das
Recht der Seite – **Prozesse: verwalten** für Läufe für alle, **Prozesse: eigene Automatisierungen** für persönliche –
sowie den Hauptschalter und einen eingerichteten Anbieter ([Kapitel 13](#13-ki-funktionen)). Einen persönlichen Lauf
ändert nur seine Eigentümerin; andere sehen den Knopf dort nicht.

- **Erklären:** Auf Wunsch („Erkläre mir den Lauf“) beschreibt der Assistent den Lauf, wie er im Editor steht, in
  Worten und ändert dabei nichts; es wartet dann nichts auf „Übernehmen“.
- **Entwurf:** Der Assistent arbeitet am ganzen Lauf, wie er im Editor steht (auch nach Änderungen von Hand), und ändert
  Blöcke über ihre Kennung an jeder Stelle: Auswahl, Schritte in „Je Treffer“, Zweige einer Entscheidung, Vorschau und
  Parameter aller Arten. Nach jedem Schritt prüft SAFT wie auf der Seite: persönlich mit Grenze und Mitteilungen nur an
  die Person, für alle mit der aus den Schritten abgeleiteten Wirkung.
- **Probelauf:** wie bei den Läufen des Assistenten über höchstens 20 Treffer, zurückgerollt, mit den Vorgaben der
  Parameter. Braucht ein Parameter einen Wert aus dem Startdialog (etwa „Datensatz“), entfällt er.
- **Datenstufe 0:** Das Modell sieht Tabellen, Felder, Formeln, den Lauf und Fehlercodes, aber keine Anzahlen und keine
  Werte. Die Zahlen (Treffer jetzt, Probelauf) zeigt SAFT nur der Person unter der Antwort.
- **Übernehmen:** setzt die Definition in den Editor, bei Läufen für alle mit `effect` gleich der abgeleiteten Wirkung,
  bei persönlichen ohne `effect` und mit der Grenze aus dem Editor. Gespeichert, gestartet oder freigegeben wird dabei
  nichts; eine neue Version eines Laufs für alle braucht die Freigabe wie jede andere
  ([Versionen und Freigabe](#versionen-und-freigabe)).
- **Gespräch:** eine Sitzung im Modus Gestalten je Person und Lauf, in der App des Laufs; jede Runde läuft als Arbeit
  „Assistent antwortet“. Sie erscheint in keiner Sitzungsliste und wird mit den Hilfe-Unterhaltungen aufgeräumt.
- **Modell:** Eintrag „Automatisierung“ unter **Modell je Assistent** ([Einrichten](#einrichten)), gemeinsam mit dem
  [Assistenten für Regeln](#assistent-für-regeln).

### Anträge für alle

Die Eigentümerin eines persönlichen Laufs kann beantragen, dass er für alle gilt
([Anwenderhandbuch 4.15](USER_GUIDE.de.md#415-läufe-speichern-und-für-alle-beantragen)), auch gleich beim Speichern
aus einem Lauf des Assistenten. Beantragt wird die geltende Version; sie bleibt für den Antrag eingefroren, auch wenn
die Eigentümerin den Lauf danach ändert. Je Lauf ist höchstens ein Antrag offen.

- **Mitteilung:** Alle mit **Prozesse: verwalten** in der App bekommen eine Mitteilung in der Glocke mit Link auf den
  Lauf. In der Liste steht „Antrag offen“ beim Lauf; der Filter **„Offene Anträge“** zeigt nur solche Läufe.
- **Prüfen:** Der Abschnitt **„Herkunft und Antrag“** auf der Seite des Laufs zeigt Herkunft, beantragte Version,
  Notiz und Zustand. Geprüft wird von Hand – Definition (JSON), Zusammenfassung, Instanzen und Protokoll – oder im
  Gespräch mit dem Assistenten.
- **Im Gespräch prüfen:** Wer über den Antrag entscheiden darf und das App-Recht **KI-Assistent: Automatisierung**
  hat, öffnet mit **Assistent** das Fenster **„Assistent: Antrag prüfen“**. **„Antrag erklären“** stellt die erste
  Frage; vorher wird nichts übermittelt. Der Assistent sagt, was der beantragte Lauf tut, welche Wirkung er als Lauf
  für alle hätte und was auffällt (Löschen, Versand, feste Werte statt Parameter, fehlende Vorschau, Grenze). Unter der
  Antwort stehen die Zeilen von SAFT, die das Modell nicht sieht: Prüfung als Lauf für alle, abgeleitete Wirkung,
  heikle Schritte, Treffer jetzt mit **Ihren** Rechten (die Antragstellerin kann andere Zeilenrechte haben), die
  Grenze und die Zusammenfassung in Sätzen. Der Assistent ändert den Lauf nicht und entscheidet nicht. Bitten Sie ihn
  um eine Begründung für die Ablehnung, erscheint **„Als Begründung verwenden“**: Der Knopf öffnet „Antrag ablehnen“
  mit dem Text, den Sie ändern und selbst bestätigen. Nach der Entscheidung bleibt das Gespräch lesbar; neue Fragen
  gehen nicht mehr. Was übermittelt wird, steht in [Kapitel 13](#13-ki-funktionen).
- **Übernehmen:** **„Antrag übernehmen“** legt eine Kopie der beantragten Version als **Entwurf für alle** an, inaktiv,
  und öffnet sie. Die Wirkung leitet SAFT aus den Schritten ab; prüfen Sie den Entwurf, geben Sie die Version frei
  und schalten Sie den Lauf aktiv; erst dann können andere ihn starten. Eine Grenze des persönlichen Laufs bleibt in
  der Kopie stehen, ist dort aber nicht mehr Pflicht. Der persönliche Lauf verlinkt die Kopie bei **„Lauf für alle“**.
- **Ablehnen:** **„Antrag ablehnen“** verlangt eine **Begründung**; die Eigentümerin sieht sie in der Mitteilung und
  im Abschnitt „Herkunft und Antrag“.
- **Eigentümerin:** Sie bekommt bei beiden Entscheidungen eine Mitteilung und kann den Antrag bis dahin zurückziehen.
  Ihr persönlicher Lauf bleibt unverändert. Jeder Schritt steht im Änderungsprotokoll des Laufs.

### Zeitplan

Die Aufgabenart **Prozess starten** ([Kapitel 12](#12-geplante-aufgaben)) startet einen Lauf zu festen Zeiten, mit den
Vorgaben seiner Parameter; ein Pflichtparameter ohne Vorgabe lässt den Lauf fehlschlagen, ein Parameter „Datensatz“
lässt den Start überspringen (er ist nur im Startdialog zu wählen). Einen **Lauf für alle** planen
Sie unter *Geplante Aufgaben › Neu* (Recht *Geplante Aufgaben: anlegen* in der App); er startet ohne Person mit seiner
Freigabe, die wie bei jedem Start geprüft wird. Einen **persönlichen Lauf** plant seine Eigentümerin mit **„Zeitplan“**
an der Definition, ohne Rechte für geplante Aufgaben; die Aufgabe erscheint auch in der Liste der geplanten Aufgaben.
Die Ansicht eines Laufs zeigt unter „Zeitplan“ jede solche Aufgabe mit dem nächsten Start.

Hat der Lauf eine Vorschau, entscheidet `schedule.preview` im JSON:

```json
"schedule": { "preview": "wait" }
```

- **`wait`** (Vorgabe ohne Angabe): Die Instanz wartet; wer die Läufe der App verwaltet bzw. die Eigentümerin bekommt
  die Mitteilung „Lauf … wartet auf die Bestätigung der Vorschau“ (mit dem Datum, an dem sie verfällt) und bestätigt
  auf der Seite der Instanz. Verfällt sie, erfahren es dieselben Personen; der nächste Termin bricht eine verfallene
  Instanz selbst ab und startet neu. Ist die Wartezeit länger als der Abstand der Termine, wird der nächste Termin
  übersprungen, solange die Instanz noch wartet.
- **`skip`:** Der Lauf läuft ohne Bestätigung durch; das Protokoll vermerkt „Vorschau übersprungen“.

Übersprungen (mit Begründung im Laufprotokoll der Aufgabe) wird ein Start, wenn der Lauf abgeschaltet ist, schon eine
Instanz offen ist oder bei einem persönlichen Lauf das Konto der Eigentümerin deaktiviert oder gelöscht ist oder ihr
*Prozesse: eigene Automatisierungen* fehlt. Aus denselben Gründen hält eine persönliche Instanz an, die schon läuft;
die Eigentümerin setzt sie fort, wenn der Grund entfallen ist. Abschalten lässt den Zeitplan ruhen, Löschen des Laufs löscht seine Aufgaben. Die Arbeit
eines Laufs nach Zeitplan treibt der Scheduler bzw. Web-Cron beim nächsten Aufruf.

## 18. Regeln (Automatisierung)

Eine **Regel** prüft oder ergänzt einen Datensatz **beim Speichern**, ohne Plugin: „Ein voller Kurs nimmt keine aktive
Anmeldung mehr an“, „Das Anmeldedatum ist heute, wenn es leer bleibt“. Sie gilt für jede Person und jeden Weg, auf dem
ein Datensatz gespeichert wird – Formular, Datenansicht, Import, Sammeländerung, Läufe und Plugins. Anders als ein
[Lauf](#17-läufe-automatisierung) startet niemand eine Regel; sie hat keine Instanz und kein Startrecht.

Es gibt Regeln **vor dem Speichern**: Sie lehnen das Speichern bzw. Löschen mit einer Meldung ab (`reject`) oder
setzen Felder des Datensatzes selbst (`set`). Regeln **nach dem Speichern** legen Datensätze in anderen Tabellen an,
ändern den Haupt-Datensatz oder Kind-Datensätze und senden Nachrichten ([Regeln nach dem Speichern](#regeln-nach-dem-speichern)).
Eine Regel mit dem Ereignis **Knopf** läuft nicht beim Speichern, sondern auf Klick für ausgewählte Datensätze
([Knopf in der Datenzeile](#knopf-in-der-datenzeile)). Eine **persönliche Regel** legt jede Person mit *Prozesse: eigene
Automatisierungen* selbst an; sie sendet nur ihr eine Nachricht ([Persönliche Regeln](#persönliche-regeln)).
Anlegen und ändern lassen sich Regeln im [Formular „Wenn … und … dann“](#formular-wenn--und--dann), direkt im JSON oder
mit dem [Assistenten](#assistent-für-regeln). Formular und JSON sind auf der Seite einer Regel eingeklappt; ein Klick auf
die Überschrift öffnet sie.

**Menü:** **Automatisierung › Regeln**, sichtbar für alle mit *Prozesse: verwalten* oder *Prozesse: eigene
Automatisierungen* in einer App. Die Liste zeigt je
App Name und Schlüssel, Tabelle, Reihenfolge, aktiv und die Versionen. Regeln stehen nicht in der Liste der Läufe.

### Regel anlegen

**„Erstellen“** fragt nach **App**, **Schlüssel** (nach dem Anlegen fest), **Name** und **Beschreibung**, **Reihenfolge**
und nach der **Definition (JSON)** im Format `saft-process/1` mit `"kind": "rule"`. Beispiel aus der Musikschule:

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "kurs_voll",
  "trigger": {
    "on": "record",
    "table": "musikschule_anmeldungen",
    "events": ["created", "updated"],
    "fields": ["status", "kurs"],
    "when": "status = 'aktiv' and kurs.freie_plaetze <= 0"
  },
  "phase": "before",
  "effect": [{ "command": "record.search", "table": "musikschule_kurse" }],
  "steps": [
    { "id": "ablehnen", "block": "reject",
      "message": { "de": "Der Kurs {{kurs.bezeichnung}} ist voll. Bitte auf die Warteliste setzen.",
                   "en": "Course {{kurs.bezeichnung}} is full. Please use the waiting list." } }
  ]
}
```

- **`trigger`:** `table` ist eine Tabelle des Table-Designers der App (angebundene Tabellen haben keine Regeln);
  `events` eines oder mehrere von `created` (angelegt), `updated` (geändert) und `deleted` (gelöscht, auch in den
  Papierkorb). Mit **`fields`** läuft die Regel beim Ändern nur, wenn sich eines dieser Felder ändert. **`when`** ist
  die Bedingung; ohne sie läuft die Regel immer.
- **`phase`:** `before` (vor dem Speichern) oder `after` (nach dem Speichern, siehe unten).
- **`steps`:** Blöcke mit eindeutiger `id`, nacheinander. **`reject`** verhindert das Speichern bzw. Löschen; die
  `message` ist ein Text oder ein Text je Sprache, `{{feld}}` und `{{verknüpfung.feld}}` setzen Werte ein. **`set`**
  setzt mit `values` Felder dieses Datensatzes (`"datum": "today()"`); beim Löschen gibt es kein `set`.
- **`effect`:** die deklarierte Wirkung wie bei Läufen: `record.update` auf der eigenen Tabelle, wenn die Regel Felder
  setzt, und `record.search` auf jeder Tabelle, die sie liest (etwa `kurse` für `kurs.freie_plaetze`). Das
  Prüfergebnis nennt, was fehlt.

Unter dem Editor stehen wie bei Läufen das **Prüfergebnis**, die **Zusammenfassung** in Sätzen („Wenn in
„Anmeldungen“ ein Datensatz angelegt oder geändert wird … verhindere das Speichern mit der Meldung …“) und die Wirkung.

### Formular „Wenn … und … dann“

Über dem JSON steht das Formular **„Wenn … und … dann“**. Es stellt dieselbe Regel als Satz zusammen; jede Änderung im
Formular schreibt das JSON neu, und eine Änderung im JSON füllt das Formular neu. Gespeichert wird immer das JSON.

**Wenn**, **Und** und **Dann** sind eingeklappte Teile; neben dem Titel steht eine Kurzangabe (Tabelle, Ereignisse
und Zeitpunkt; die Bedingung; die Zahl der Aktionen), geöffnet wird nur, woran Sie arbeiten. Die Aktionen sind
anfangs ebenfalls eingeklappt und zeigen das Wesentliche, etwa die Felder, den Titel oder den Betreff. Nach dem
Speichern gibt es zusätzlich *E-Mail an …* (siehe [E-Mails und heikle Schritte](#e-mails-und-heikle-schritte)).

- **Wenn:** **Tabelle**, **Zeitpunkt** (vor oder nach dem Speichern), **Ereignis** (angelegt, geändert, gelöscht oder
  Knopf) und, bei „geändert“, **Nur wenn sich diese Felder ändern**. „Knopf (von Hand)“ schliesst die anderen
  Ereignisse aus und setzt den Zeitpunkt auf „nach dem Speichern“; die Bedingung heisst dann **Voraussetzung**.
- **Und:** die **Bedingung** im Formeleditor, mit den Feldern der Tabelle, `verknüpfung.feld`, Kind-Tabellen und den
  Funktionen der Regeln (`changed`, `old`, `isblank`, `user`, `has_role`). Der Knopf **„Vorlage: Feld wechselt auf
  Wert“** fragt nach einem Auswahl- oder Ja/Nein-Feld und einem Wert aus dessen Liste und setzt daraus
  `changed(status) and status = 'bestätigt'`, die Ereignisse „angelegt“ und „geändert“ und das Feld; eine bisherige
  Bedingung wird ersetzt.
- **Dann:** die **Aktionen**, je Art mit eigenem Formular. Vor dem Speichern: *Felder dieses Datensatzes setzen* und
  *Speichern verhindern* (Meldung je Sprache). Nach dem Speichern: *Datensatz anlegen* (Tabelle, „Nur wenn noch keiner
  verknüpft ist“), *Verknüpften Datensatz ändern* (Verknüpfung), *Kind-Datensätze ändern* (Kind-Tabelle, Verknüpfung,
  „Nur Kinder, wo“), *Nachricht an …* (Person, die gespeichert hat, Rolle, Person aus einem Feld oder bestimmte Personen; Titel und
  Text) und *Aufgabe an …* (dieselben Angaben und eine Frist). Eine Nachricht nur an sich selbst ist eine [persönliche Regel](#persönliche-regeln); darauf weist der Hinweis
  bei „Person, die gespeichert hat“ hin. Beim Anlegen und Ändern bekommt jedes Feld der Zieltabelle eine Formel.

Welche Aktionen es gibt, hängt vom Zeitpunkt ab; die Hinweise unter „Zeitpunkt“ und unter der Aktion nennen die
anderen. Wechseln Sie den Zeitpunkt, wenn schon Aktionen da sind, fragt SAFT nach und entfernt sie. Die **Wirkung**
trägt das Formular selbst ein. Kann das Formular eine Aktion nicht darstellen (etwa wegen eines unbekannten
Schlüssels), ist nur diese Aktion gesperrt: Sie heisst **„Nur im JSON“**, lässt sich verschieben und löschen und
bleibt, wie sie im JSON steht. Ganz gesperrt ist das Formular nur, wenn das JSON keine Regel dieser Form ist. Eine eigene Bedingung je Aktion
gibt es nicht: Alle Aktionen laufen, wenn Auslöser und Bedingung zutreffen; für eine andere Bedingung braucht es eine
zweite Regel. Einen Schlüssel wie `when` an einer Aktion lehnt die Prüfung ab.

**Bestimmte Personen:** Bei *Nachricht an …*, *E-Mail an …* und *Aufgabe an …* – in Regeln, Läufen und Prozessen, dort
auch bei *Aufgabe für Menschen* – wählen Sie unter **„Bestimmte Personen“** eine oder mehrere Personen mit Suche,
höchstens 20 (im JSON `"to": {"users": [IDs]}`). Angeboten werden aktive Mitglieder der App, die die Tabelle sehen, über
der die Aktion rechnet. Die Auswahl lässt sich mit der Person, die gespeichert hat, einer Rolle und einer Person aus
einem Feld kombinieren; jede Person bekommt die Nachricht einmal. Bei einer Aufgabe bilden die Personen einen Kreis wie
eine Rolle: Eine von ihnen erledigt. Ob sie den einzelnen Datensatz sehen darf, prüft SAFT beim Versand (nächster
Absatz). Wird eine gewählte Person inaktiv, verlässt sie die App oder verliert sie die Sicht auf die Tabelle, bekommt
sie nichts mehr; die Regel bleibt freigegeben und läuft weiter. Das **Prüfergebnis** nennt solche Personen in einem
Hinweis, und die Auswahl zeigt sie als „Name (nicht mehr wählbar)“, bis Sie sie entfernen. Bleibt niemand übrig,
gilt der Absatz „Wenn es keinen Empfänger gibt“ weiter unten. Wo eine Person eingetragen ist, zeigt
ihr Reiter **„Verwendet in“** (siehe [Kapitel 1](#1-benutzer)). Die Assistenten wählen keine Personen:
Sie behalten gewählte Personen oder entfernen sie, neue wählen Sie im Formular. Persönliche Regeln und Läufe kennen nur
„an mich“.

**Nur wer den Datensatz sehen darf:** Titel und Text können Werte eines Datensatzes enthalten. Eine Nachricht oder
E-Mail geht darum nur an Personen, die ihn sehen dürfen, nach Tabellenrecht und Zeilenrechten. Das gilt für jede Art von
Empfänger, auch für die Person, die gespeichert oder gestartet hat, in Regeln, Läufen und Prozessen. Es zählen der
Datensatz, um den es geht (bei „Je Treffer“ der Treffer), und jeder, den der Text über `{{param(x).feld}}` oder
`{{@name.feld}}` nennt. Ohne Datensatz geht die Nachricht an alle Gewählten. Wer die Sicht auf den Datensatz hat, sieht
im Text auch Werte verknüpfter Datensätze und Summen, die Sie dort einsetzen; nennen Sie nur, was alle Empfänger wissen
dürfen. Freie E-Mail-Adressen kann SAFT nicht prüfen.

Das Protokoll eines Laufs oder Prozesses nennt die Zahl der Ausgelassenen, ohne Namen („2 Personen ausgelassen: Sie
dürfen den Datensatz nicht sehen“). Eine Regel führt beim Speichern kein solches Protokoll; dort zeigt es der Probelauf.
Darf niemand den Datensatz sehen, entfällt die Nachricht oder E-Mail, und das Speichern gelingt trotzdem. Eine Aufgabe
entsteht immer; für sie zählt nur der Datensatz, an dem sie hängt. Die Glocke meldet sie den Zugewiesenen, die ihn
sehen. Sieht ihn niemand von ihnen, bekommt die Verwaltung der Prozesse die Meldung **„Aufgabe, die niemand sieht“**.

**Wenn es keinen Empfänger gibt:** Sind alle gewählten Personen weggefallen, hat die Rolle keine Mitglieder oder ist das
Feld leer, gelingt das Speichern trotzdem, und Läufe und Prozesse laufen weiter:

- **Nachricht und E-Mail entfallen.** Das Protokoll eines Laufs oder Prozesses zeigt „Nicht versandt: Es gibt keinen
  Empfänger“, bei einer Regel zeigt es der Probelauf. Liegt es an weggefallenen Personen oder einer leeren Rolle, bekommt
  die Verwaltung der Prozesse die Meldung **„… hat keinen Empfänger mehr“**, je Aktion höchstens einmal in 24 Stunden.
  Ein leeres Feld meldet SAFT nicht.
- **Eine Aufgabe entsteht immer.** Die Verwaltung der Prozesse bekommt die Meldung **„Aufgabe ohne Empfänger“** und kann
  die Aufgabe selbst erledigen. Wer eine leere Rolle später bekommt, sieht die Aufgabe auch.
- **Ein Fehler bleibt** eine ungültige Adresse, ebenso in Läufen und Prozessen eine E-Mail, die nur an eine leere
  Adresse geht.

### Bedingungen und Werte

Bedingungen und Werte sind Formeln wie in berechneten Feldern und der Sammeländerung, für den Datensatz, der gerade
gespeichert wird: Felder, `verknüpfung.feld`, Aggregate wie `count(anmeldungen)`, `if`, Vergleiche, `today()`. Hat
die Tabelle Regeln, rechnet SAFT die berechneten Felder vorher neu, damit die Bedingung aktuelle Werte sieht. Dazu
gibt es in Regeln:

| Funktion | Bedeutung |
|---|---|
| `changed(feld)` | Das Feld ändert sich bei diesem Speichern; beim Anlegen: es ist gefüllt; beim Löschen: nie |
| `old(feld)` | Wert vor der Änderung; beim Anlegen leer |
| `isblank(feld)` | Das Feld ist leer |
| `user()` | die Person, die speichert; ein Feld vom Typ „Benutzer“ lässt sich damit vergleichen (`verantwortlich = user()`) |
| `has_role('Leitung')` | Die Person, die speichert, hat diese Rolle der App; eine unbekannte Rolle meldet das Prüfergebnis |

Typische Muster: „Feld wechselt auf Wert“ als `changed(status) and status = 'bestätigt'`, „nicht zurück“ als
`old(status) = 'bestätigt' and status <> 'bestätigt'`, „nur die Leitung“ als `has_role('Leitung') = 0`. Eine Regel
liest keine Tabellen anderer Apps.

### Freigabe und Reihenfolge

Speichern legt eine neue **Version** an, wenn sich das JSON geändert hat. Es wirkt nur die **freigegebene** Version:
**„Version N freigeben“** prüft die Regel, zeigt die Wirkung als Rechte und schaltet die Regel ein – freigeben darf, wer
*Prozesse: verwalten* in der App hat und die Rechte der Wirkung selbst besitzt. Mit „Aktiv“ schalten Sie eine Regel
ab, ohne sie zu löschen.

Ob die Freigabe noch gilt, prüft SAFT gleich nach Änderungen an Rollen, Rechten, Konten, der App und dem Datenmodell
und zusätzlich bei der Ausführung. Ist die freigebende Person deaktiviert, fehlen ihr Rechte der Wirkung oder passt die
Regel nicht mehr zum Datenmodell, wird die Regel inaktiv, und die Verwalter erhalten die Mitteilung „Regel … ist nicht
mehr freigegeben und wurde abgeschaltet“ mit Link; das Speichern läuft ohne sie weiter. Unter **„Letzte Ausführungen“**
steht eine Zeile **„Abgeschaltet“** mit dem Grund, oben auf der Seite der Abschnitt **„Freigabe ungültig“**. Wirksam
wird die Regel erst wieder nach neuer Freigabe (**„Version N neu freigeben“**).

Mehrere Regeln einer Tabelle laufen nach **Reihenfolge** (kleinere Zahl zuerst, bei gleicher Zahl nach Schlüssel). Ein
Wert, den eine Regel setzt, sehen die folgenden Regeln. Regeln laufen nach Vorgaben, „Übernehmen aus“ und Nummern und
vor den Plugins und den berechneten Feldern.

### Ablehnungen und Grenzen

Lehnt eine Regel ab, sieht die Person die Meldung mit dem Namen der Regel, z. B. „Der Kurs Gitarre ist voll. Bitte auf
die Warteliste setzen. (Regel „Kurs voll“)“, und **nichts** von der Änderung wird gespeichert. Lässt sich eine Formel
beim Speichern nicht rechnen, lehnt SAFT ebenso ab („Die Regel … liess sich nicht ausführen“). Ablehnungen und Fehler
hält SAFT fest; die Regel zeigt sie unter [Letzte Ausführungen](#letzte-ausführungen).

Regeln laufen nicht beim Einspielen von Demo-Daten, beim Neuberechnen berechneter Felder und beim Vergeben von
Nummern. Import und Sammeländerung führen sie aus; die Prüfphase der Sammeländerung zeigt Ablehnungen je Datensatz. Für
eine Übernahme von Altdaten gibt es im Import-Dialog den Schalter **„Regeln nicht ausführen“**, nur für Personen mit
*Prozesse: verwalten* in der App und nur, wenn die Tabelle Regeln hat.
Regeln gehen noch nicht mit der App-Definition mit.

**Pflichtfelder:** Setzt eine Regel vor dem Speichern beim **Anlegen** ein Pflichtfeld (`set` mit dem Ereignis
„angelegt“), verlangen Formular, Import, Läufe und Schnittstelle es nicht vorab; im Formular trägt das Feld statt des
Sternchens den Hinweis „Setzt die Regel „…“ beim Speichern“. SAFT prüft die Pflicht nach den Regeln: Bleibt das Feld
leer, etwa weil die Bedingung nicht zutraf, lehnt SAFT ab („„Datum“ ist eine Pflichtangabe; die Regel „…“ hat keinen
Wert gesetzt“). Beim Ändern und mit „Regeln nicht ausführen“ gilt die Pflicht wie gewohnt. Das Prüfergebnis warnt, wenn
eine Regel mit Bedingung oder nur beim Ändern ein Pflichtfeld setzt.

### Regeln nach dem Speichern

Mit `"phase": "after"` läuft eine Regel, nachdem der Datensatz gespeichert ist, aber noch in derselben Transaktion:
Scheitert eine Folgeaktion, wird **die ganze Änderung** nicht gespeichert. Ihre Blöcke sind Befehle
(`"block": "command"`):

| Befehl | Wirkung | Angaben |
|---|---|---|
| `record.create` | legt in einer Tabelle der App einen Datensatz an | `table`, `values`; mit `unless_linked: "<verknüpfung>"` nur, wenn noch kein Datensatz über diese Verknüpfung auf den gespeicherten zeigt – die Verknüpfung setzt SAFT selbst |
| `record.update` mit `record` | ändert den Haupt-Datensatz über ein Verknüpfungsfeld | `table`, `record` (das Verknüpfungsfeld), `values` |
| `record.update` mit `children` | ändert Kind-Datensätze | `children` (Kind-Tabelle), `via` (deren Verknüpfung auf diese Tabelle), optional `where`, `values` |
| `notify` | Mitteilung in die Glocke | `to` mit `"starter": true` (wer gespeichert hat), `role` oder `user` (ein Benutzer-Feld), `title`, `text` mit `{{feld}}` |
| `task.create` | Aufgabe in „Meine Aufgaben“, am gespeicherten Datensatz | wie `notify`, dazu `timeout` (Frist; ist sie erreicht, erinnert SAFT einmal), siehe [Schritte für Menschen](#schritte-für-menschen) |

Werte sind Formeln für den gespeicherten Datensatz, etwa `"bemerkungen": "'Rechnung storniert'"` oder
`"plaetze": "kurs.plaetze + 1"`. Beispiel aus der Musikschule: Wird eine Rechnung storniert, bekommen ihre Positionen
100 % Rabatt, der Schüler eine Bemerkung, und wer gespeichert hat, eine Mitteilung.

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "rechnung-storniert",
  "trigger": {
    "on": "record",
    "table": "musikschule_rechnungen",
    "events": [
      "updated"
    ],
    "when": "changed(status) and status = 'storniert'"
  },
  "phase": "after",
  "effect": [
    {
      "command": "notify"
    },
    {
      "command": "record.search",
      "table": "musikschule_rechnungspositionen"
    },
    {
      "command": "record.update",
      "table": "musikschule_rechnungspositionen"
    },
    {
      "command": "record.update",
      "table": "musikschule_schueler"
    }
  ],
  "steps": [
    {
      "id": "positionen",
      "block": "command",
      "command": "record.update",
      "children": "musikschule_rechnungspositionen",
      "via": "rechnung",
      "values": {
        "rabatt_prozent": "100"
      }
    },
    {
      "id": "schueler",
      "block": "command",
      "command": "record.update",
      "table": "musikschule_schueler",
      "record": "schueler",
      "values": {
        "bemerkungen": "'Rechnung storniert'"
      }
    },
    {
      "id": "info",
      "block": "command",
      "command": "notify",
      "to": {
        "starter": true
      },
      "title": "Rechnung {{rechnungsnummer}} storniert",
      "text": "Positionen auf 100 % Rabatt gesetzt."
    }
  ]
}
```

Die Wirkung nennt `record.create` bzw. `record.update` je Zieltabelle, `notify` und `record.search` auf jeder Tabelle,
die die Regel liest. Die Befehle laufen mit den Rechten der Wirkung, ohne die Zeilenrechte der Person; Pflichtfelder,
Feld- und Tabellenregeln der Zieltabelle gelten immer. Mitteilungen gehen erst hinaus, wenn alles gespeichert ist.
Datensätze löschen kann eine Regel nicht; dafür gibt es Läufe.

### Ketten

Was eine Regel nach dem Speichern schreibt, löst wieder Regeln aus – eine **Kette**, etwa Auftrag → Lieferung →
Mitteilung. Eine Kette hat höchstens **5 Ebenen**; darüber bricht SAFT mit „Die Kette der Regeln ist bei „…“ tiefer
als 5 Ebenen“ ab und speichert nichts. Dieselbe Regel läuft für denselben Datensatz in einer Kette nur einmal. Können
sich Regeln gegenseitig auslösen, warnt das Prüfergebnis („Diese Regel kann sich über andere Regeln selbst wieder
auslösen“); verboten ist das nicht.

### Probelauf

**„Probelauf“** oben im Editor führt die Fassung aus, die gerade im Editor steht, auch wenn sie noch nicht freigegeben
ist. Sie wählen das **Ereignis** und einen **Datensatz**, den Sie sehen dürfen: Bei „angelegt“ legt SAFT eine Kopie
davon an, bei „geändert“ geben Sie Feld und neuen Wert an, bei „gelöscht“ wird er gelöscht. Alle Regeln der Tabelle
und der Kette laufen mit. Das Ergebnis zeigt in Worten, welche Regel lief, ob die Bedingung zutraf und was sie tat
oder ablehnte – ohne Werte aus Datensätzen; was eine Aktion auslöst, steht eingerückt darunter. Löst eine Änderung
eine Regel erneut aus, sagt die Spur das: Sie läuft je Speichern und Datensatz nur einmal. Danach wird alles
zurückgerollt: Nichts bleibt gespeichert, keine Mitteilung geht hinaus, und `rule_runs` bekommt keinen Eintrag. Einen
Probelauf darf starten, wer die Regel freigeben dürfte.

### Rücknahme und Verlauf

Änderungen durch eine Regel stehen im Verlauf des geänderten Datensatzes mit **„(durch Regel „Name“)“**; als Person
steht dort, wer gespeichert hat. Löst ein Lauf oder eine Sammeländerung eine Regel aus, gehören deren Folgen dazu:
**„Rückgängig machen“** des Laufs bzw. der Sammeländerung nimmt sie mit, und die Rücknahme selbst führt keine Regeln
aus. „Rückgängig“ im Verlauf eines einzelnen Datensatzes ist dagegen ein gewöhnliches Speichern, bei dem Regeln laufen.
Mitteilungen lassen sich nicht zurücknehmen; die Zusammenfassung sagt das bei jeder Benachrichtigung.

### Letzte Ausführungen

Unten auf der Seite einer Regel listet **„Letzte Ausführungen“** auf, wann die Regel gewirkt hat: **Zeit**,
**Ergebnis** (abgelehnt, Fehler und, mit „Protokoll ausführlich“, ausgeführt und Bedingung falsch), **Auslöser**,
**Datensatz** (als Link in die Datenansicht, wenn Sie die Tabelle sehen), **Person**, **Kette** (Kurzkennung und Ebene,
als Filter: alle Ausführungen desselben Speicherns), **Version**, **Dauer** und **Meldung**. Werte aus Datensätzen
stehen dort nie. Sichtbar ist die Liste für alle, die die Regel bearbeiten dürfen.

Ohne weiteres hält SAFT nur Ablehnungen und Fehler fest. Mit dem Schalter **„Protokoll ausführlich“** (oben im
Abschnitt „Regel“, bei „Aktiv“) kommen jede Ausführung und jede nicht zutreffende Bedingung dazu – praktisch beim Einrichten, bei einem
grossen Import aber viele Einträge. Die System-Aufgabe **„Regelprotokoll kürzen“** löscht täglich um 03:35 Einträge,
die älter als 30 Tage sind ([Geplante Aufgaben](#12-geplante-aufgaben)). Bei einem Knopf stehen jeder Klick als
„ausgeführt“ bzw. „übersprungen“ immer in der Liste. Persönliche Regeln haben den Schalter nicht; bei ihnen stehen nur
Fehler dort, die Nachrichten selbst in der Glocke.

### Prozess aus einer Regel starten

Eine Regel **nach dem Speichern** kann einen [Prozess](#19-prozesse-automatisierung) starten, der für einen
Datensatz ihrer Tabelle läuft. Im Formular ist es die Aktion **„Prozess starten“**: Sie wählen den Prozess (angeboten
werden die freigegebenen Prozesse der App, die an dieser Tabelle hängen) und geben für seine Parameter je eine Formel
über dem Datensatz an. Im JSON:

```json
{ "id": "ueberwachen", "block": "command", "command": "process.start", "process": "zahlung_ueberwachen",
  "params": { "hinweis": "'Vom Knopf gestartet'" } }
```

- **Datensatz:** Der auslösende Datensatz geht ohne Angabe mit; der Prozess kennt ihn als `@record`.
- **Nach dem Speichern:** Gestartet wird erst, wenn der Schreibvorgang abgeschlossen ist. Scheitert das Speichern,
  startet nichts; der Probelauf nennt den Prozess, startet ihn aber nicht.
- **Einmal je Datensatz:** Läuft für den Datensatz schon eine Instanz des Prozesses, startet keine zweite. Ein
  abgeschalteter Prozess wird übersprungen, das Speichern gelingt.
- **Wirkung und Freigabe:** Die Wirkung der Regel nennt `{ "command": "process.start", "process": "<schlüssel>" }`;
  wer die Regel freigibt, braucht *Prozesse: verwalten*. Die Person, die speichert, braucht kein Recht zum Starten.
- **Nicht möglich:** beim Ereignis „gelöscht“ und in persönlichen Regeln. Der Assistent für Regeln schlägt die Aktion
  nicht vor.

### Knopf in der Datenzeile

Eine Regel mit dem Ereignis **Knopf** (`"events": ["manual"]`) läuft, wenn jemand sie in der Datenansicht auslöst, etwa
„Bestätigung erzeugen“ für ausgewählte Anmeldungen. Sie hat den Zeitpunkt „nach dem Speichern“ und dieselben Aktionen
(Datensatz anlegen, Datensätze ändern, Nachricht an …), aber keine Felder unter `fields`. Die Bedingung ist die
**Voraussetzung** je Datensatz: Trifft sie nicht zu, wird der Datensatz übersprungen. `changed()` ist dabei falsch,
`old(feld)` der gespeicherte Wert und `user()` die Person, die klickt.

- **Wo:** im Menü einer Zeile und als Sammelaktion für die ausgewählten Zeilen, in der Datenansicht und in
  Detailtabellen, nicht im Papierkorb. Beschriftung ist der Name der Regel.
- **Nachfrage:** Ein Dialog nennt die Zusammenfassung der Regel und die Anzahl der Datensätze. Danach meldet SAFT
  „ausgeführt für n, übersprungen m“.
- **Alles oder nichts:** Ein Klick ist eine Transaktion über alle gewählten Datensätze. Scheitert eine Aktion bei einem
  Datensatz, wird nichts gespeichert, und die Meldung nennt die Regel. Höchstens so viele Datensätze wie bei
  Sammelaktionen (`APP_DATA_BULK_MAX`); Datensätze, die die Person nach ihren Zeilenrechten nicht sieht, laufen nicht mit.
- **Recht:** Nach der Freigabe entsteht das App-Recht **„Regel ausführen: Name“**, das Sie im Rollenformular vergeben.
  Den Knopf sehen Personen mit diesem Recht oder mit *Prozesse: verwalten*, wenn sie die Tabelle sehen dürfen.
- **Verlauf und Probelauf:** Folgen stehen im Verlauf mit „(durch Regel „Name“)“. Der [Probelauf](#probelauf) kennt das
  Ereignis „Knopf“ mit einem gewählten Datensatz. Rückgängig machen lässt sich ein Klick noch nicht als Ganzes;
  einzelne Datensätze nehmen Sie im Verlauf zurück.

Lief der Knopf für **keinen** Datensatz, zeigt SAFT statt der Erfolgsmeldung einen Hinweis mit dem Grund: die
**Beschreibung** der Regel, und nur wenn sie keine hat, die Bedingung im Wortlaut. Schreiben Sie in die Beschreibung
einer Regel mit Knopf deshalb einen Satz, der die Voraussetzung in Worten nennt, z. B. „Nur für versendete Rechnungen
mit offenem Betrag.“ Lief der Knopf nur für einen Teil, ergänzt derselbe Satz die Erfolgsmeldung.

### Persönliche Regeln

Eine **persönliche Regel** sendet ihrer Eigentümerin eine Nachricht in die Glocke, wenn jemand anders einen Datensatz
anlegt oder ändert und die Bedingung zutrifft, etwa „Melde mir, wenn eine Anmeldung bestätigt wird“. Angelegt wird sie
mit **„Persönliche Regel …“** in der Liste der Regeln, mit dem App-Recht *Prozesse: eigene Automatisierungen* und dem
Recht, die Tabelle zu sehen.

- **Form:** Tabelle, Ereignis „angelegt“ und/oder „geändert“ (mit Feldern), Bedingung und als einzige Aktion **„Nachricht
  an mich“** mit Titel und Text. Bedingung und Platzhalter kennen nur Felder dieses Datensatzes, keine verknüpften
  Datensätze und keine Zusammenfassungen. Im JSON ist das ein Block `notify` an `{"owner": true}` ohne `effect`.
- **Ohne Freigabe:** Jede gültige Fassung gilt sofort nach dem Speichern. Höchstens 20 persönliche Regeln je Person und
  App.
- **Was gemeldet wird:** nur Datensätze, die die Eigentümerin nach ihren Zeilenrechten sehen darf, und nur Änderungen
  anderer Personen (auch durch Import, Läufe und Regeln), nicht die eigenen. Treffen viele Datensätze auf einmal zu,
  kommen 5 einzelne Nachrichten und dann eine Sammelnachricht mit Link auf die Tabelle. Die Nachricht verlinkt auf den
  Datensatz. Eine persönliche Regel ändert nichts und verhindert das Speichern nie.
- **Ruht:** Ohne das Recht, ohne Sicht auf die Tabelle oder bei inaktivem oder gelöschtem Konto ruht die Regel; die
  Liste nennt den Grund. Wird das Konto wiederhergestellt, gilt sie wieder. Erst wenn das Konto endgültig gelöscht wird,
  löscht SAFT seine persönlichen Regeln.
- **Liste:** Die Eigentümerin sieht ihre persönlichen Regeln, die Verwaltung der App alle, mit „Persönlich · Name“
  in der Spalte **„Geltung“** und dem gleichnamigen Filter. Fremde persönliche Regeln kann die Verwaltung ansehen und
  abschalten (die Eigentümerin erfährt es), ändern kann sie nur ihre Eigentümerin. Persönliche Regeln werden mit der App
  nicht exportiert.
- **Erinnerung nach Datum:** Eine Regel wirkt nur beim Speichern. Für „eine Woche vor dem Soll-Termin melden“ nehmen Sie
  einen persönlichen [Lauf](#17-läufe-automatisierung) mit Zeitplan.

### Assistent für Regeln

Mit dem App-Recht **KI-Assistent: Automatisierung** öffnet der Knopf **Assistent** auf **„Erstellen“** und
**„Bearbeiten“** einer Regel ein Fenster neben dem Formular, wie bei den [Läufen](#assistent-für-läufe). Dazu braucht
die Person *Prozesse: verwalten* in der App, den Hauptschalter und einen eingerichteten Anbieter
([Kapitel 13](#13-ki-funktionen)). Beschreiben Sie die Regel in eigenen Worten, z. B. „Ein Vorhaben darf nur auf einen
erledigten Status gesetzt werden, wenn ein Enddatum eingetragen ist“, oder was sich an ihr ändern soll.

- **Entwurf:** Der Assistent arbeitet an der Regel, wie sie im Editor steht (auch nach Änderungen im Formular oder im
  JSON). Er setzt Tabelle, Ereignisse, Felder, Bedingung und Zeitpunkt und ändert Aktionen über ihre Kennung; die
  übrigen bleiben. Nach jedem Schritt prüft SAFT wie auf der Seite; einen Fehler korrigiert er einmal, bleibt einer,
  nennt er ihn.
- **Eine Regel je Seite:** Braucht ein Teil des Wunsches eine andere Bedingung (etwa „Priorität hoch bei Must do“
  neben „erledigt nur mit Enddatum“), baut der Assistent nur die eine Regel und beschreibt die zweite; diese legen Sie
  mit **„Erstellen“** in der Liste an, wo der Assistent sie ebenso bauen kann.
- **Unter der Antwort:** **„Prüfung“** (ohne Fehler oder mit wie vielen), Warnungen und die **Zusammenfassung** in
  Sätzen, ohne KI. Einen Probelauf macht der Assistent nicht; ihn starten Sie nach dem Speichern mit **„Probelauf“**
  auf einem Datensatz Ihrer Wahl ([Probelauf](#probelauf)).
- **Übernehmen:** **„Übernehmen“** setzt die Regel ins JSON, mit der Wirkung, die SAFT ableitet; das Formular „Wenn …
  und … dann“ folgt daraus. Beim Anlegen füllt der Assistent die leeren Felder Name, Beschreibung und Schlüssel.
  **„Rückgängig“** stellt den Stand vor dem Übernehmen wieder her. Gespeichert wird mit **„Erstellen“** bzw.
  **„Speichern“**; wirksam wird die neue Version erst mit der [Freigabe](#freigabe-und-reihenfolge). Die KI speichert
  und gibt nie frei.
- **Erklären:** Auf Wunsch („Erkläre mir die Regel“) erklärt der Assistent die Regel ausführlicher und ändert nichts.
  Die Zusammenfassung unter dem Editor bleibt ohne KI.
- **Datenstufe 0:** Das Modell sieht Tabellen, Felder, Formeln, die Regel und Prüffehler, keine Datensätze und keine
  Anzahlen. Das Gespräch ist eine Sitzung je Person und Regel; beim Anlegen geht es mit „Erstellen“ auf die neue Regel
  über.
- **Modell:** Eintrag „Automatisierung“ unter **Modell je Assistent** ([Einrichten](#einrichten)), gemeinsam mit den
  Läufen.
- **Rollen und persönliche Regeln:** Der Assistent kennt die Namen der Rollen der App und bietet nur diese an. Wünschen
  Sie eine Nachricht nur an sich selbst, verweist er auf „Persönliche Regel …“; auf den Seiten persönlicher Regeln gibt
  es den Assistenten nicht.

## 19. Prozesse (Automatisierung)

Ein **Prozess** ist ein Ablauf aus Befehlen und Bedingungen, der an **Wartepunkten** ruht und später von selbst
weiterläuft – für Wiedervorlagen und Fristen, etwa „Rechnung 10 Tage nach Fälligkeit nachfassen“. Anders als ein
[Lauf](#17-läufe-automatisierung) wählt ein Prozess keine Menge aus und hat keine Vorschau: Er gilt einem Vorgang,
meist einem Datensatz, den die startende Person als Parameter angibt, und darf mehrmals nebeneinander laufen. Wie
Anwenderinnen und Anwender einen Prozess starten, steht im
[Anwenderhandbuch 4.20](USER_GUIDE.de.md#420-prozesse-starten). Ein Prozess wartet auf **Zeit** oder auf einen
**Datensatz**, auf einen **Menschen** (Freigabe oder Eingabe in „Meine Aufgaben“) oder auf einen **Unterprozess**; er
kann Schritte wiederholen, Mengen abarbeiten und startet von Hand, beim Speichern, aus einer Regel oder nach
Zeitplan.
Prozesse gehören zu einer App, gehen aber nicht mit der App-Definition mit; die Musikschule-Demo legt „Rechnung
nachfassen“ über den Demo-Seeder an.

**Menü:** **Automatisierung › Prozesse**, sichtbar für alle mit *Prozesse: verwalten* und für alle, die einen Prozess
starten dürfen. Die Liste zeigt je Prozess Name, aktiv, Version, **Offene Instanzen** (wartend, laufend, angehalten)
und die App.

### Prozess anlegen

**„Prozess erstellen“** fragt App, Schlüssel, Name, Beschreibung und die Definition als JSON im Format
`saft-process/1` mit `"kind": "process"`. Darüber steht das Formular „Ablauf“ (siehe
[Formular „Ablauf“ eines Prozesses](#formular-ablauf-eines-prozesses)). Unter dem JSON stehen wie beim Lauf das **Prüfergebnis**, die **Zusammenfassung** in Sätzen
(„Wartet bis …“, „Wenn …, dann …“) und die **Wirkung**.

```json
{
  "format": "saft-process/1", "kind": "process", "key": "rechnung_nachfassen",
  "trigger": { "on": "manual" },
  "params": [
    { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "required": true },
    { "name": "tage", "type": "number", "default": 10 }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "warten", "block": "wait", "until": "add_days(param(rechnung).faellig_am, param(tage))" },
    { "id": "pruefen", "block": "if", "condition": "param(rechnung).offen > 0",
      "then": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                  "title": { "de": "Rechnung {{param(rechnung).rechnungsnummer}} ist noch offen" } } ] }
  ]
}
```

| Block | Bedeutung |
|---|---|
| `command` | ein Befehl wie im Lauf: `record.create`, `record.update`, `record.update_where`, `record.delete`, `record.restore`, `notify`, `task.create`, `document.generate` für einen Datensatz; `as` merkt sich einen angelegten Datensatz als `@name`, auch über Wartepunkte hinweg |
| `if` | Bedingung als Formel mit den Zweigen `then` und `else`, in beliebiger Tiefe |
| `wait` | Wartepunkt: `until` mit einer Formel, die ein Datum oder einen Zeitpunkt ergibt, oder `for` mit `{ "minutes": n }`, `{ "hours": n }` bzw. `{ "days": n }`, oder `when` mit einer Bedingung an einen Datensatz, dazu `timeout` und `on_timeout` (siehe „Prozess für einen Datensatz“) |
| `human` | Schritt für Menschen: Freigabe oder Eingabe, an Personen oder eine Rolle, mit Frist (siehe „Schritte für Menschen“) |
| `repeat` | wiederholt seine Schritte, bis eine Bedingung gilt (siehe „Wiederholen, Unterprozesse und Mengen“) |
| `call` | startet einen anderen Prozess als Unterprozess, mit oder ohne Warten |
| `select`, `foreach` | wählt eine Menge aus und arbeitet sie je Datensatz ab, wie im Lauf, aber ohne Vorschau |
| `fail` | bricht mit der Meldung unter `message` (je Sprache) ab; die Instanz ist fehlgeschlagen |
| `end` | beendet den Prozess vorzeitig als erledigt |

- **Datensatz des Prozesses:** ein Parameter der Art `record`; seine Felder lesen Sie mit `param(name).feld`, auch über
  Verknüpfungen. Gelesen wird der Stand beim jeweiligen Schritt, nicht der beim Start.
- **`wait`:** Ein Datum bei `until` weckt um 00:00 Uhr. Liegt die Zeit beim Erreichen des Wartepunkts schon in der
  Vergangenheit, läuft der Prozess ohne Halt weiter; das Protokoll vermerkt es. `today()` und `now()` meinen den
  Zeitpunkt des jeweiligen Stücks, nicht den Start.
- **Ein Stück, alles oder nichts:** Die Schritte von einem Wartepunkt bis zum nächsten laufen in einer Transaktion.
  Scheitert einer, ist das ganze Stück zurückgenommen und die Instanz fehlgeschlagen.
- **Noch nicht möglich:** `preview` und persönliche Prozesse; der Prüfer lehnt sie mit einem Hinweis ab.
- **Aus Worten:** Den Prozess baut auf Wunsch der [Assistent für Prozesse](#assistent-für-prozesse).

### Formular „Ablauf“ eines Prozesses

Über dem JSON steht wie beim Lauf das Formular **„Ablauf“**: Formular und JSON gehen im Gleichschritt, gespeichert wird
das JSON, und die Wirkung trägt das Formular selbst ein. Anders als ein Lauf hat ein Prozess keine feste Form. Das
Formular hat drei Teile, eingeklappt und mit Kurzangabe:

- **Parameter:** wie beim Lauf.
- **Auslöser:** „Von Hand, nach Zeitplan oder als Unterprozess“ oder „Für einen Datensatz“ mit Tabelle, dem Schalter
  **„Von Hand am Datensatz starten“**, den Ereignissen (angelegt, geändert), den Feldern und der Bedingung (siehe
  [Prozess für einen Datensatz](#prozess-für-einen-datensatz)). Bei einer Aufgabe, Nachricht oder E-Mail bietet
  „Person aus Feld oder Parameter“ neben den Feldern vom Typ Person die Parameter „Person“ an; fest gewählte Personen
  stehen unter „Bestimmte Personen“ (siehe [Formular „Wenn … und … dann“](#formular-wenn--und--dann)).
- **Schritte:** in freier Reihenfolge und verschachtelt: *Warten* (eine Dauer, bis zu einem Zeitpunkt oder bis ein
  Datensatz eine Bedingung erfüllt, mit Frist und den Schritten bei Fristablauf), *Aufgabe für Menschen* (freigeben oder
  Angaben eingeben), *Bedingung*, *Wiederholen*, *Unterprozess starten*, *Auswahl* und *Je Treffer*, *Abbrechen mit
  Meldung*, *Prozess beenden* und die Befehle der Läufe, auch *Dokument erzeugen*.

Die Auswahl der Art bietet an jeder Stelle nur an, was der Prozess dort erlaubt: je Treffer keine Wartepunkte und
Aufgaben, in einer Wiederholung keine Auswahl. Die Formeleditoren kennen an jeder Stelle den Datensatz, die Parameter
und die Ergebnisse früherer Schritte. Einen Schritt, den das Formular nicht darstellen kann, zeigt es als **„Nur im
JSON“**: mit seinem Wortlaut, verschiebbar und löschbar; das gilt für die Befehle `record.create_each`,
`record.update_where` und `record.restore`, für unbekannte Schlüssel und für Schritte tiefer als fünf Ebenen. Einen
Auslöser oder Parameter, die das Formular nicht kennt, sperrt es als Teil; der Rest bleibt bearbeitbar. Die vier
Prozesse der Musikschule passen ganz ins Formular.

### Prozess für einen Datensatz

Mit `"trigger": { "on": "record", "table": … }` läuft ein Prozess **für einen Datensatz** einer Tabelle des
Table-Designers. Das Beispiel **„Zahlung überwachen“** der Musikschule startet, wenn eine Rechnung versendet wird, und
wartet auf ihre Zahlung:

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlung_ueberwachen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "events": ["updated"], "fields": ["status"],
               "when": "status = 'versendet' and offen > 0" },
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "zahlung", "block": "wait", "when": "offen <= 0", "timeout": "add_days(faellig_am, 10)",
      "on_timeout": [
        { "id": "erinnern", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
          "title": { "de": "Rechnung {{rechnungsnummer}} ist zehn Tage nach Fälligkeit noch offen" } },
        { "id": "ende", "block": "end" } ] },
    { "id": "bezahlt", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
      "title": { "de": "Rechnung {{rechnungsnummer}} ist bezahlt" } }
  ]
}
```

- **Start beim Speichern:** mit `events` (`created`, `updated`), dazu `fields` und `when` wie bei
  [Regeln](#18-regeln-automatisierung) (`changed()`, `old()`). Gestartet wird nach dem Speichern; das erste Stück läuft
  sofort. Pflichtparameter brauchen eine Vorgabe, weil niemand sie eingibt. Beim Löschen startet kein Prozess.
- **Start aus einer Regel:** ohne `events` startet den Prozess nur die Aktion „Prozess starten“ einer Regel derselben
  Tabelle (Kapitel 18), auch über einen Knopf. Beides lässt sich verbinden, wie im Beispiel.
- **`@record`:** Der Datensatz steht in Formeln und Platzhaltern bereit (`offen`, `@record.status`,
  `{{rechnungsnummer}}`) und ist das Ziel von `record.update` ohne `table`. Gelesen wird je Stück der aktuelle Stand.
- **Start von Hand am Datensatz:** mit `"manual": true` (siehe
  [Start von Hand am Datensatz](#start-von-hand-am-datensatz)).
- **Einmal je Datensatz:** Je Prozess und Datensatz läuft höchstens eine offene Instanz. „Starten“ in der Liste der
  Prozesse gibt es für einen solchen Prozess nicht.
- **`wait` mit `when`:** eine Bedingung an den Datensatz des Prozesses oder, mit `record`, an einen anderen
  (`@name`, `param(x)`). Sie liest nur Felder dieses einen Datensatzes, auch berechnete wie eine Summe über
  Kind-Datensätze; Felder verknüpfter Datensätze, `count()` und `exists()` lehnt die Prüfung ab. Gilt die Bedingung
  schon, hält der Prozess nicht an.
- **`timeout` und `on_timeout`:** Die Frist ist eine Formel (Datum oder Zeitpunkt) oder eine Dauer wie bei `for`. Ist
  sie erreicht, laufen die Blöcke unter `on_timeout`; fehlt `on_timeout`, schlägt die Instanz fehl, und die Verwaltung
  erhält eine Mitteilung. Ohne `timeout` warnt die Prüfung: Die Instanz wartet sonst unbegrenzt.
- **Wecken:** Jede Änderung am Datensatz über SAFT prüft die Bedingung gleich nach dem Speichern, auch wenn sich nur
  ein berechnetes Feld ändert (etwa durch eine neue Zahlung). Die Instanzseite zeigt „Wartet auf Rechnungen: …,
  längstens bis …“; **Jetzt fortsetzen** läuft weiter, als wäre die Bedingung erfüllt.
- **Datensatz gelöscht:** Die Instanz endet als abgebrochen.
- **Angebundene Tabellen:** Für Tabellen des Table-Connectors gibt es weder den Auslöser noch `wait` mit `when`;
  Änderungen in der fremden Datenbank bemerkt SAFT nicht. Warten Sie stattdessen auf Zeit und prüfen Sie danach mit
  `if`.
- **Mitteilungen:** Bleibt eine von selbst gestartete Instanz stehen, erfährt es die Verwaltung der App, nicht die
  Person, die gespeichert hat.
- **Wiederherstellen:** Nach dem Wiederherstellen der Daten einer App laufen offene Instanzen mit dem
  wiederhergestellten Stand weiter; SAFT prüft alle Wartepunkte neu und meldet es der Verwaltung.
- **Ketten:** Ändert ein Prozess die Tabelle, an der er hängt, warnt die Prüfung. Lösen Prozesse und Regeln einander
  tiefer als 5 Stufen aus, scheitert das auslösende Speichern mit einer Meldung.

### Start von Hand am Datensatz

Mit `"manual": true` im Auslöser (im Formular der Schalter **„Von Hand am Datensatz starten“**) startet ein Prozess
für einen Datensatz auch von Hand, dort, wo der Anlass ist: **„Workflow starten“** im Dialog **„Workflows“** des
Datensatzes (Symbol in der Zeile der Datenliste) und als Sammelaktion für markierte Datensätze
([Anwenderhandbuch 4.23](USER_GUIDE.de.md#423-workflows-am-datensatz)). Der Dialog zeigt die Zusammenfassung und die
Parameter des Prozesses. Typisch ist ein Muster wie „Freigabe einholen“:

```json
{
  "format": "saft-process/1", "kind": "process", "key": "freigabe_einholen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "manual": true },
  "params": [
    { "name": "pruefer", "type": "person", "required": true, "label": { "de": "Wer gibt frei?" } },
    { "name": "prioritaet", "type": "text", "options": ["hoch", "normal"], "default": "'normal'" }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "user": "param(pruefer)" }, "as": "ok",
      "title": { "de": "Rechnung {{rechnungsnummer}} freigeben ({{param(prioritaet)}})" } },
    { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
      "title": { "de": "Rechnung {{rechnungsnummer}}: {{param(pruefer)}} hat entschieden" } }
  ]
}
```

- **Wer starten darf:** wer den Prozess starten darf (*Prozess starten* je Prozess) und die Tabelle lesen darf. Der
  Prozess muss aktiv und freigegeben sein. Ein neues Recht gibt es nicht.
- **Mit oder ohne `events`:** Ohne `events` startet der Prozess nur von Hand oder aus einer Regel; mit `events`
  zusätzlich beim Speichern. Pflichtparameter brauchen dann eine Vorgabe.
- **Mehrere Datensätze:** je Datensatz eine Instanz, höchstens 50 je Klick. Wo der Prozess schon läuft oder die
  startende Person den Datensatz nicht sieht, wird er übersprungen; die Meldung nennt die Anzahl.
- **Parameter „Person“:** Zur Auswahl stehen aktive Mitglieder der App, die den Datensatz (bei mehreren: alle
  markierten) lesen dürfen, auch nach ihren Zeilenrechten. SAFT prüft das bei jedem Start erneut. Ein Zeitplan
  überspringt einen Prozess mit Pflichtparameter „Person“, weil niemand ihn eingibt.
- **Abschnitt „Workflows“:** zeigt am Datensatz laufende Instanzen mit Zustand, Zuständigen und Link zur Aufgabe und
  die letzten zehn abgeschlossenen mit Ergebnis. Sichtbar für alle, die den Datensatz lesen; die Links nur für die,
  die Instanz oder Aufgabe sehen dürfen. **„Zurückziehen“** bricht die Instanz ab (offene Aufgaben entfallen) und
  steht der startenden Person und der Überwachung bzw. Verwaltung der Prozesse zu.
- **Nicht dabei:** angebundene Tabellen und persönliche Prozesse.

### Mitgelieferte Muster

Vier häufige Workflows bringt SAFT als **Muster** mit. Sie schalten ein Muster für eine Tabelle ein; SAFT legt dann
eine **Kopie** als gewöhnlichen Prozess für einen Datensatz an, mit `"manual": true` und den Parametern des Musters.
Die Kopie bearbeiten Sie danach wie jeden anderen Prozess; das Muster selbst ändert sich dadurch nicht.

| Muster | Ablauf | Zuständig |
|---|---|---|
| **Freigabe einholen** | Aufgabe „Bitte freigeben: …“ bis zur Frist; die startende Person erfährt „Freigegeben“ oder „Abgelehnt“ mit der Bemerkung | eine Person, beim Start gewählt, oder eine Rolle |
| **Angabe einholen** | Aufgabe „Bitte Angabe machen: …“ mit der Frage aus dem Startdialog bis zur Frist; die Antwort geht an die startende Person | eine Person, beim Start gewählt, oder eine Rolle |
| **Wiedervorlage an mich** | wartet bis zum gewählten Datum und erinnert dann die startende Person in der Glocke | – |
| **Zur Kenntnis mit Bestätigung** | Aufgabe „Bitte zur Kenntnis nehmen: …“, die nur bestätigt werden kann (`"kind": "confirm"`); die startende Person erfährt es mit der Bemerkung | eine Rolle |

Die Texte nennen den Datensatz mit dem ersten Feld der Anzeige und der Tabelle, etwa „Bitte freigeben: R-2026-001
(Rechnungen)“, und liegen in allen Sprachen vor.

**Einschalten:** **„Muster einschalten“** steht oben in **Automatisierung › Prozesse** (dort wählen Sie zuerst App und
Tabelle) und im **Table-Designer** beim Bearbeiten einer Tabelle (für diese Tabelle). Der Dialog fragt:

- **Muster** mit seiner Beschreibung. Ist es für die Tabelle schon eingeschaltet, nennt ein Hinweis die vorhandenen
  Kopien; eine weitere braucht einen anderen Namen.
- **Zuständig:** „Person, beim Start gewählt“ (der Startdialog fragt nach der Person, siehe Parameter „Person“) oder
  „Rolle“ mit einer Rolle der App.
- **Frist in Tagen (Vorgabe):** Der Startdialog schlägt heute plus so viele Tage vor; die startende Person kann das Datum
  ändern.
- **Schlüssel, Name und Beschreibung:** vorbelegt (Schlüssel etwa `approval_rechnungen`, bei einer weiteren Kopie
  `approval_rechnungen_2`), Name und Beschreibung je Sprache. Der Schlüssel ist danach fest; aus ihm entsteht das Recht
  *Prozess starten*.
- **Starten dürfen:** Rollen der App, die das Recht *Prozess starten* bekommen. Vorgeschlagen sind die Rollen, die die
  Tabelle lesen; angeboten werden sie nur, wenn Sie die Rollen der App bearbeiten dürfen (Recht „Rollen: bearbeiten“).
- **Gleich freigeben und aktivieren** (Vorgabe ein): Sie geben die Kopie mit Ihren Rechten frei wie mit „Version 1
  freigeben“. Ohne Häkchen, oder wenn die Freigabe an Ihren Rechten scheitert, entsteht ein inaktiver Entwurf; die
  Meldung nennt den Grund.
- **So läuft es ab:** die Zusammenfassung der Kopie, wie sie der Startdialog später zeigt.

Wer einschaltet, braucht *Prozesse: verwalten* in der App. Angebundene Tabellen und inaktive Tabellen bietet der Dialog
nicht an.

**Herkunft:** Die Seite der Kopie zeigt unter den Angaben **„Muster: Freigabe einholen, Fassung 1“**. Bringt ein
späteres Update von SAFT eine neuere Fassung des Musters, steht dort ein Hinweis; die Kopie ändert sich dadurch nicht.

**In App-Paketen:** Eine Kopie ist ein gewöhnlicher Prozess und reist im Paket unter `automations` mit, ohne Vermerk
der Herkunft. Die Musikschule bringt „Freigabe einholen“ für Rechnungen (Rolle „Musikschule“) und „Wiedervorlage an
mich“ für Schüler mit.

### Schritte für Menschen

Mit dem Block **`human`** wartet ein Prozess auf einen Menschen: eine **Freigabe** (`"kind": "approve"`, freigeben
oder ablehnen mit Bemerkung), eine **Eingabe** (`"kind": "input"` mit `fields`) oder eine **Kenntnisnahme**
(`"kind": "confirm"`, nur bestätigen mit Bemerkung, kein Ablehnen). Die Aufgabe erscheint bei den
Zugewiesenen unter **Meine Aufgaben** ([Anwenderhandbuch 4.21](USER_GUIDE.de.md#421-meine-aufgaben)), im
gleichnamigen Widget und in der Glocke; ist sie erledigt, läuft der Prozess sofort weiter. Das Beispiel
**„Zahlungsaufschub“** der Musikschule fragt die startende Person nach Grund und Tagen und legt den Antrag der Rolle
„Schulleitung“ vor (die Verwaltung beantragt, die Schulleitung entscheidet):

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlungsaufschub",
  "trigger": { "on": "manual" },
  "params": [ { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "display": ["rechnungsnummer"] } ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "antrag", "block": "human", "kind": "input", "to": { "starter": true }, "as": "antrag",
      "record": "param(rechnung)",
      "title": { "de": "Zahlungsaufschub für Rechnung {{param(rechnung).rechnungsnummer}} begründen" },
      "fields": [ { "name": "grund", "type": "text", "required": true, "label": { "de": "Begründung" } },
                  { "name": "tage", "type": "number", "default": "30", "required": true, "label": { "de": "Tage Aufschub" } } ] },
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "role": "Schulleitung" }, "as": "freigabe",
      "timeout": "add_days(today(), 5)", "record": "param(rechnung)",
      "title": { "de": "Zahlungsaufschub für Rechnung {{param(rechnung).rechnungsnummer}} um {{@antrag.tage}} Tage" },
      "text": { "de": "Begründung: {{@antrag.grund}}" } },
    { "id": "ergebnis", "block": "if", "condition": "@freigabe.approved",
      "then": [ { "id": "freigegeben", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "de": "Zahlungsaufschub freigegeben" } } ],
      "else": [ { "id": "abgelehnt", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "de": "Zahlungsaufschub abgelehnt" }, "text": "{{@freigabe.comment}}" } ] }
  ]
}
```

- **`to`:** wie bei `notify`: `"starter": true` (wer gestartet hat), `role` (eine Rolle der App) und `user` (eine
  Formel, die eine Person ergibt, etwa ein Feld vom Typ „Benutzer“ am Datensatz des Prozesses oder `param(x)` mit
  einem Parameter „Person“); mehrere Angaben
  ergänzen sich. Eine Rolle gilt laufend: Wer sie später bekommt, sieht die Aufgabe auch. Findet sich niemand, der
  die Aufgabe erledigen kann, entsteht sie trotzdem, und die Verwaltung der Prozesse bekommt die Meldung „Aufgabe ohne
  Empfänger“.
- **`record`:** der Datensatz, um den es in der Aufgabe geht, etwa `"record": "param(rechnung)"` oder `@name` aus einem
  früheren Schritt. „Meine Aufgaben“ zeigt ihn als Link, damit niemand ihn suchen muss. Ohne Angabe hängt die Aufgabe
  am Datensatz des Prozesses bzw. am Treffer; in einem Prozess ohne Datensatz (Start von Hand) also an keinem. Ist der
  Parameter beim Lauf leer, entsteht die Aufgabe ohne Link. Im Formular heisst das Feld **„Zu welchem Datensatz“**.
- **Wer sie sieht:** aktive Mitglieder der App unter den Zugewiesenen und, wenn die Aufgabe an einem Datensatz hängt,
  nur wer diesen Datensatz lesen darf; bestimmte Personen müssen seine Tabelle sehen. Auch die Glocke meldet sie nur ihnen. Wer *Prozesse: verwalten* hat, sieht und
  erledigt jede offene Aufgabe der App. Wer zuerst erledigt, erledigt für alle.
- **`title` und `text`:** je Sprache mit Platzhaltern (`{{feld}}`, `{{param(x).feld}}`, `{{@name.feld}}`), beim
  Anlegen der Aufgabe eingesetzt.
- **`fields`** (nur bei `input`): dieselbe Beschreibung wie `params` (Name, Art, Bezeichnung je Sprache, Pflicht,
  Vorgabe, bei „Datensatz“ Tabelle und Anzeigefelder); das Formular der Aufgabe ist das des Startdialogs.
- **`as`:** Das Ergebnis steht danach als Variable bereit: `@name.approved` (wahr/falsch) und `@name.comment` bei
  einer Freigabe, `@name.comment` bei einer Kenntnisnahme, `@name.<feld>` bei einer Eingabe – auch über spätere
  Wartepunkte hinweg. Eine Kenntnisnahme gilt nicht als Freigabe: Vor einem heiklen Befehl verlangt die Prüfung
  weiterhin eine Freigabe (`approve`).
- **`timeout` und `on_timeout`:** wie bei `wait` mit `when`. Mit `on_timeout` steht die Aufgabe nach der Frist auf
  „Abgelaufen“, und die Blöcke darunter laufen. Ohne `on_timeout` erinnert SAFT die Zugewiesenen und die Verwaltung
  einmal in der Glocke; die Aufgabe bleibt offen, die Instanz wartet weiter.
- **Wer handelt danach:** Das Stück nach dem Erledigen arbeitet mit der Wirkung des Prozesses; im Änderungsprotokoll
  steht die Person, die erledigt hat. Nach dem nächsten Wartepunkt steht dort wieder niemand.
- **Instanzseite:** Zustand „Wartet auf Aufgabe“ mit **„Wartet auf die Aufgabe …“** und **„Zur Aufgabe“**; das Protokoll
  nennt, wer freigegeben, abgelehnt, eingegeben oder zur Kenntnis genommen hat, ohne die Werte. Ein Schritt steht
  erst im Protokoll, wenn er erledigt ist; wartet die Instanz auf ihre erste Aufgabe, zeigt es „Noch keine Schritte“. „Jetzt fortsetzen“ gibt es an einer Aufgabe
  nicht – erledigen Sie sie als Verwaltung. Wird die Instanz abgebrochen oder schlägt sie fehl, werden ihre offenen
  Aufgaben abgebrochen.
- **Nicht in `foreach`:** `human` und `wait` stehen nie in einem `foreach`; Regeln und Läufe kennen `human` nicht.

**Aufgaben ohne Warten:** Der Befehl **`task.create`** legt eine Aufgabe zum **Erledigen** an, ohne dass jemand darauf
wartet – in Regeln nach dem Speichern, in Läufen je Treffer und in Prozessen. Angaben wie bei `notify` (`to`,
`title`, `text`), dazu `timeout` als Frist: Ist sie erreicht, erinnert SAFT einmal. Die Aufgabe hängt am gespeicherten
Datensatz bzw. am Treffer; in Läufen und Prozessen nennt `record` wie bei `human` einen anderen (Regeln kennen das
nicht). In der Wirkung steht `task.create` wie `notify`, im Probelauf entsteht keine Aufgabe, und
zurücknehmen lässt sie sich nicht. Persönliche Läufe und Regeln legen Aufgaben nur für ihre Eigentümerin an. In den
Formularen heisst die Aktion **„Aufgabe an …“**.

### Wiederholen, Unterprozesse und Mengen

**Wiederholen:** `repeat` führt seine `steps` aus und prüft danach `until`. Gilt die Bedingung nicht, folgt der nächste
Durchgang, höchstens `max` Mal (Vorgabe 10, höchstens 100). Ist `max` erreicht, laufen die Blöcke unter `on_max` und
danach der Rest des Prozesses; fehlt `on_max`, schlägt die Instanz fehl, und die Verwaltung erhält eine Mitteilung.
Ein Durchgang darf warten; das Protokoll zeigt jeden Durchgang eigens. Nach jedem Befehl liest der Prozess die
Datensätze neu, die er über `param(x)` oder `@name` liest; `until` sieht so, was der Durchgang geändert hat.

```json
{ "id": "mahnen", "block": "repeat", "until": "offen <= 0 or mahnstufe >= 3", "max": 3,
  "steps": [
    { "id": "erhoehen", "block": "command", "command": "record.update", "values": { "mahnstufe": "mahnstufe + 1" } },
    { "id": "warten", "block": "wait", "for": { "days": 10 } } ],
  "on_max": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                "title": { "de": "Rechnung {{rechnungsnummer}} nach drei Mahnungen offen" } } ] }
```

**Unterprozesse:** `call` startet einen anderen Prozess derselben App, der für alle gespeichert und freigegeben ist.
`process` nennt seinen Schlüssel, `params` seine Parameter als Formeln. Ein Prozess für einen Datensatz bekommt den
Datensatz mit `record` oder, ohne Angabe, den Datensatz bzw. Treffer des Aufrufers derselben Tabelle.

- **Warten:** Mit `"wait": true` (Vorgabe) wartet der Aufrufer, bis der Unterprozess endet, und läuft dann sofort
  weiter. Die Instanzseite zeigt „Wartet auf Unterprozess“ mit **„Zum Unterprozess“**; „Jetzt fortsetzen“ gibt es
  dort nicht. Mit `"wait": false` läuft der Aufrufer gleich weiter.
- **Ergebnis:** Mit `as` stehen `@name.done` (beendet), `@name.status` (`done`, `failed`, `cancelled`) und
  `@name.started` (gestartet) bereit. Werte tauschen die Prozesse über Datensätze aus.
- **Fehler:** Endet ein abgewarteter Unterprozess nicht als beendet, schlägt auch der Aufrufer fehl; mit
  `"on_error": "continue"` läuft er weiter und kann `@name.status` prüfen.
- **Schon offen:** Läuft der Prozess für den Datensatz schon, startet `call` keinen zweiten; das Protokoll vermerkt
  „Nicht gestartet: Für diesen Datensatz läuft der Prozess schon.“, `@name.started` ist falsch, und der Aufrufer
  wartet nicht.
- **Abbrechen:** Wer den Aufrufer abbricht, bricht auch den Unterprozess ab, auf den er wartet.
- **Wirkung und Freigabe:** Der Unterprozess arbeitet mit seiner eigenen Wirkung und Freigabe. In der Wirkung des
  Aufrufers steht „Prozess starten“; freigeben darf ihn darum nur, wer *Prozesse: verwalten* hat. Ruft ein Prozess
  sich über andere wieder selbst auf, lehnt die Prüfung ihn ab; mehr als 5 Stufen ineinander scheitern.
- **Instanzseite:** Unter Angaben steht beim Unterprozess **„Aufgerufen von“**, beim Aufrufer **„Unterprozesse“**,
  jeweils mit Link.

**Mengen:** `select` und direkt danach `foreach` arbeiten wie im Lauf eine Menge ab, ohne Vorschau. Jeder Treffer
läuft in einer eigenen Transaktion; ein Fehler bei einem Treffer lässt die anderen bestehen (`on_error`: `continue`,
`pause` oder `fail`). Die Instanzseite zeigt „Je Treffer: … verarbeitet · … mit Fehler“. In `do` stehen nur `command`, `if`
und `call` ohne Warten; wer je Treffer warten will, ruft einen Prozess für einen Datensatz auf. In einer Wiederholung
gibt es keine Menge. Das Beispiel **„Offene Rechnungen überwachen“** der Musikschule startet „Zahlung überwachen“ für
jede versendete Rechnung mit offenem Betrag, die noch nicht überwacht wird:

```json
"steps": [
  { "id": "offene", "block": "select", "table": "musikschule_rechnungen", "as": "offene",
    "where": "status = 'versendet' and offen > 0", "order": ["faellig_am"] },
  { "id": "je_rechnung", "block": "foreach", "in": "@offene", "do": [
      { "id": "ueberwachen", "block": "call", "process": "zahlung_ueberwachen", "wait": false } ] }
]
```

**Zeitplan:** Die Aufgabenart **Prozess starten** ([Kapitel 17](#17-läufe-automatisierung), „Zeitplan“) startet auch einen Prozess
ohne Datensatz, mit den Vorgaben seiner Parameter und ohne Person. Sie überspringt, solange eine vom Zeitplan
gestartete Instanz noch offen ist; von Hand gestartete zählen nicht. Die Seite eines Prozesses zeigt seine Zeitpläne.
Prozesse für einen Datensatz lassen sich nicht planen.

### Freigeben und starten

Freigabe, Versionen und die deklarierte Wirkung gelten wie bei den Läufen
([Kapitel 17](#17-läufe-automatisierung)): Ein Prozess arbeitet mit den Rechten seiner Wirkung, unabhängig von der
startenden Person, und freigeben darf nur, wer *Prozesse: verwalten* in der App hat und diese Rechte selbst besitzt.

- **Rechte:** *Prozesse: verwalten* für Anlegen, Ändern, Freigeben, Löschen und Starten; je Prozess das App-Recht
  **Prozess starten: <Name>**, das mit dem Prozess entsteht und im Rollenformular vergeben wird. Wer startet, sieht
  und steuert die eigenen Instanzen. *Prozesse: überwachen* sieht und steuert alle Instanzen, ohne Prozesse zu ändern
  oder zu starten (siehe „Überwachen, wiederholen und zurücknehmen“).
- **Mehrere Instanzen:** „Starten“ ist nie gesperrt; ein Prozess läuft je Vorgang einmal. Wer denselben Datensatz
  zweimal angibt, startet zwei Instanzen.
- **Nach dem Wartepunkt ohne Person:** Bis zum ersten Wartepunkt steht die startende Person im Änderungsprotokoll,
  danach niemand. Das gilt gleich, ob die Aufgabe, eine Seite oder „Jetzt fortsetzen“
  geweckt hat. Nach einem Schritt für Menschen steht bis zum nächsten Wartepunkt die Person, die erledigt hat.
- **Neue Version:** Wartende Instanzen laufen mit ihrer Version zu Ende; die neue Version gilt für neue Instanzen.

### Warten und fortsetzen

- **Wecken:** Die System-Aufgabe **Prozesse fortsetzen** ([Geplante Aufgaben](#12-geplante-aufgaben)) läuft alle
  5 Minuten und setzt fort, was fällig ist. Ohne Cron und Web-Cron geschieht das beim Öffnen der Liste der Prozesse,
  der Seite eines Prozesses oder einer Instanz.
- **Instanzseite:** Zustand „Wartet“ mit **„Wartet bis …“**, darunter das Protokoll je Schritt. **Jetzt fortsetzen**
  (nur mit *Prozesse: verwalten*) überspringt nach einer Nachfrage die restliche Wartezeit. „Abbrechen“ beendet die
  Instanz; was sie getan hat, bleibt, und ein Unterprozess, auf den sie wartet, wird mit abgebrochen. Wiederholen und
  Zurücknehmen stehen im nächsten Abschnitt.
- **Kein Verfall:** Wartende und angehaltene Instanzen eines Prozesses verfallen nicht; die Wartezeit der Läufe
  (24 Stunden) gilt für sie nicht.
- **Mitteilung:** Scheitert ein Stück nach einem Wartepunkt oder hält es an einer Grenze an, bekommen die startende
  Person und alle mit *Prozesse: verwalten* oder *Prozesse: überwachen* in der App eine Mitteilung in der Glocke mit
  Link auf die Instanz. Ist das Konto der startenden Person deaktiviert, geht sie nur an Verwaltung und Überwachung.
- **Freigabe ungültig:** Verliert ein Prozess seine Freigabe (Kapitel 17), werden wartende Instanzen nicht geweckt.
  Geben Sie dieselbe Version neu frei, laufen sie von selbst weiter, sobald ihre Zeit um ist; geben Sie eine andere
  Version frei, werden sie abgebrochen.
- **Gesperrte App:** Während einer Sicherung oder Wiederherstellung wird nicht geweckt; die Instanzen kommen beim
  nächsten Durchgang an die Reihe.

### Überwachen, wiederholen und zurücknehmen

- **Recht *Prozesse: überwachen*:** Wer es in einer App hat, sieht die Instanzen aller Läufe und Prozesse für alle,
  hält sie an, setzt sie fort, bricht sie ab, wiederholt einen Schritt und nimmt sie zurück. Die Definitionen sieht er
  nur lesend: Ändern, Freigeben und Starten bleiben bei *Prozesse: verwalten* bzw. dem Recht je Lauf oder Prozess.
  Nicht dazu gehören „Jetzt fortsetzen“ an einem Wartepunkt, das Erledigen fremder Aufgaben und das Herunterladen der
  Sammeldatei eines Laufs. Persönliche Läufe und Läufe des Assistenten sieht nur, wer sie besitzt oder die App
  verwaltet.
- **Automatisierung › Überwachung:** die Instanzen der Apps, in denen Sie verwalten oder überwachen, über Läufe,
  Prozesse und Läufe des Assistenten hinweg. Der Filter „Zustand“ zeigt als Vorgabe, was offen oder fehlgeschlagen
  ist; weitere Filter sind „Art“, „Herkunft“ (von Hand, Zeitplan, beim Speichern, aus einer Regel, als Unterprozess,
  Assistent), **„Geltung“** und „Person“. Das Suchfeld sucht in Name, Person und Meldung. Ein Klick öffnet die Instanz.
- **Geltung:** Spalte in den Listen und Angabe auf jeder Instanzseite, unabhängig von der Herkunft: *Einmalig* (trägt
  ihre Definition selbst), *Persönlich · Name* oder *Für alle*. *Definition gelöscht* heisst, dass es den Lauf oder Prozess
  der Instanz nicht mehr gibt; sie heisst dann „Gelöschter Ablauf“. Da sie an keiner Definition mehr hängt, finden Sie sie
  nur hier: Filter „Geltung“ auf *Definition gelöscht*, Filter „Zustand“ leeren.
- **Wer nur gespeichert hat, steuert nicht:** Startet ein Prozess beim Speichern, aus einer Regel oder als
  Unterprozess, sieht die auslösende Person die Instanz, anhalten und abbrechen können sie aber nur Verwaltung und
  Überwachung.
- **Schritt wiederholen:** Ist ein Prozess an einem Fehler in einem Schritt fehlgeschlagen (ein Befehl, eine Formel,
  eine Regel lehnt ab) oder an einem gescheiterten Unterprozess, zeigt die Instanzseite **„Schritt wiederholen“**.
  Beheben Sie zuerst die Ursache. Danach läuft der gescheiterte Abschnitt ab dem letzten Wartepunkt noch einmal; was er
  beim ersten Versuch geschrieben hatte, war nicht gespeichert. In einer Menge beginnt er beim gescheiterten Treffer.
  Das Protokoll behält die gescheiterte Zeile und nennt bei den neuen „Versuch 2“. Den Knopf gibt es nicht, wenn die
  Definition den Prozess selbst beendet hat (Block „fail“, Frist ohne „on_timeout“, Wiederholung ohne „on_max“), nach
  einem Abbruch und nach einer Rücknahme. Hat ein aufrufender Prozess auf die Instanz gewartet, wiederholen Sie den
  Schritt dort (Link „Zum aufrufenden Prozess“); er startet einen neuen Unterprozess.
- **Zurücknehmen:** Ein beendeter, fehlgeschlagener oder abgebrochener Prozess lässt sich wie ein Lauf
  ([Kapitel 17](#17-läufe-automatisierung)) zurücknehmen, sobald auch alle seine Unterprozesse zu Ende sind. Die
  Rücknahme nimmt die Instanz und alle Unterprozesse in einem Gang zurück; den Knopf gibt es deshalb nur an der
  obersten Instanz. Die Nachfrage nennt die Zahl der Unterprozesse und was bleibt: Mitteilungen, Dokumente,
  vergebene Nummern, Aufgaben und Prozesse, die über „process.start“ gestartet wurden.
- **Felder und Tabellen löschen:** Ein deaktiviertes Feld oder eine deaktivierte Tabelle lässt sich im
  Table-Designer nicht löschen, solange eine Version mit offenen Instanzen sie nutzt, auch eine ältere Version. Die
  Meldung nennt Lauf bzw. Prozess, Version und Zahl der Instanzen. Warten Sie ihr Ende ab oder brechen Sie sie ab.
  Ebenso sperrt die aktuelle Version eines Prozesses für alle, der aktiv ist oder seine Freigabe verloren hat; ändern
  Sie zuerst den Prozess oder deaktivieren Sie ihn. Ein umbenanntes Feld führt SAFT in den Prozessen nach ([Verwendet
  in](#verwendet-in)).


### E-Mails und heikle Schritte

- **Baustein „E-Mail an …“:** In Läufen („Ablauf“, Schritt je Treffer), in Regeln nach dem Speichern („Wenn … und …
  dann“) und in Prozessen (JSON, Befehl `mail`). Empfänger sind die startende bzw. speichernde Person, eine Rolle der
  App, eine Person aus einem Feld vom Typ Person und **Adressen**. Personen bekommen die E-Mail an die Adresse ihres
  Kontos und in ihrer Sprache, Adressen in der Vorgabesprache der Installation. Betreff und Text lassen sich je
  Sprache erfassen, mit Platzhaltern wie `{{nummer}}`; die Antwortadresse ist optional.
- **Adresse aus einem Feld:** Wer keine Anmeldung hat, etwa Kundinnen oder Rechnungsempfänger, bekommt die E-Mail
  über „Adresse“ mit einem Platzhalter, auch über eine Verknüpfung, z. B. `{{kontaktperson.email}}` für die
  Kontaktperson einer Rechnung. **Adresse aus Feld** bietet die Felder mit E-Mail-Adresse an (Prüfung „E-Mail“ oder
  „mail“ im Namen) und fügt den Platzhalter ein. Die aufklappbare **Hilfe zum E-Mail-Versand** fasst das zusammen.
- **Wann versandt wird:** erst nach dem Speichern des Schritts bzw. Datensatzes, im Probelauf nie. Wird das Speichern
  zurückgerollt, geht nichts hinaus. Absender ist die Adresse aus den Einstellungen, der Name kommt aus dem
  Briefpapier der App. Jede Adresse zählt gegen die Grenze **E-Mails** (`limits.max_mails`); ist sie erreicht, hält
  der Lauf an.
- **Dokumente versenden:** `document.generate` mit `"send": true` (im JSON) schickt jedes Dokument an die Adresse der
  Vorlage, mit deren Betreff und Text. Die Vorlage braucht eine Adresse; die Wirkung nennt `document.send`.
- **Rechte:** Wer einen Lauf, eine Regel oder einen Prozess mit E-Mails freigibt, braucht **E-Mails: versenden**, für
  Dokumente **Dokumente: versenden**. Persönliche Läufe schicken E-Mails nur an die Eigentümerin, persönliche Regeln
  gar keine; Vorschläge des Assistenten enthalten keine E-Mails.
- **Heikel:** Was nach aussen geht und sich nicht zurücknehmen lässt, gilt als heikel; die Zusammenfassung sagt es
  („Geht nach aussen, lässt sich nicht zurücknehmen“). Die Prüfung warnt in einem Prozess, wenn vor einem heiklen
  Schritt niemand freigibt (Schritt für Menschen „Freigeben“), ausser bevor ein von Hand gestarteter Prozess zum
  ersten Mal wartet; bei einem Lauf, wenn er ohne Vorschau oder nach Zeitplan ohne Bestätigung versendet. Die Glocke
  und „Aufgabe anlegen“ sind nicht heikel; sie bleiben in SAFT.
- **Fehlschlag:** Scheitert der Versand (Mailserver), bleiben die gespeicherten Änderungen, und nichts wird nochmals
  versandt. Das Protokoll der Instanz markiert den Schritt, und die Glocke meldet es einmal der startenden Person
  und der Überwachung; bei einer Regel der Person, die gespeichert hat.
- **Zurücknehmen:** Versandte E-Mails und Dokumente bleiben; die Nachfrage nennt ihre Zahl.

### Dateien und Auswertungen

- **Auswertung ausführen:** In Läufen unter „Zuerst“ und in Prozessen (JSON, Befehl `report.run`). Wählen Sie eine
  gespeicherte Auswertung der App, das Format der Datei (Excel, CSV oder keine) und unter **Als Variable** einen Namen,
  z. B. `praesenz`. Die Datei entspricht dem Export der Ergebnisseite und liegt bei der Instanz; die Instanzseite bietet
  sie zum Herunterladen an. Mit dem Namen stehen späteren Schritten bereit: in Texten `{{@praesenz.count}}` (Zahl der
  Zeilen) und `{{@praesenz.file}}` (Dateiname), in Bedingungen `@praesenz.count > 0`. Die Werte einzelner Zeilen sind
  keine Variablen; sie stehen in der Datei.
- **Welche Auswertungen:** Ein Lauf oder Prozess für alle führt nur **geteilte** Auswertungen der App aus, ohne die
  Zeilenrechte einer Person, und wer ihn freigibt, muss die Auswertung selbst ausführen dürfen. Wird sie später
  gelöscht oder nicht mehr geteilt, scheitert der Schritt. Ein persönlicher Lauf führt jede Auswertung aus, die die
  Eigentümerin sieht, mit ihren Zeilenrechten.
- **Als Anhang:** Im Schritt *E-Mail an …* wählen Sie unter **Anhänge** die Auswertungen aus „Zuerst“; zusammen
  höchstens 10 MB, sonst scheitert der Schritt, bevor etwas versandt wird. Beispiel „Wochenbericht“: Zeitplan jeden
  Montag, Schalter „Datensätze auswählen …“ aus, unter „Zuerst“ die Auswertung als `praesenz`, dann eine *Bedingung*
  `@praesenz.count > 0` mit *E-Mail an …* die Rolle Schulleitung, Anhang `praesenz`.
- **Datei anhängen:** an ein Dateifeld des Treffers oder eines anderen Datensatzes. Quelle ist entweder die Datei einer
  Auswertung aus „Zuerst“ oder die Dateien eines Dateifelds eines anderen Datensatzes der App (etwa der Vertrag aus dem
  verknüpften Kunden), wahlweise nur die mit einem bestimmten Namen; sie werden kopiert. Ohne **Vorhandene Dateien
  ersetzen** kommen sie zu den vorhandenen dazu, bis die Höchstzahl des Felds erreicht ist; Dateiarten und Grösse
  prüft SAFT wie beim Hochladen.
- **Datei entfernen:** alle hochgeladenen Dateien eines Dateifelds oder nur die mit einem bestimmten Namen. Erzeugte
  Belege bleiben.
- **Rechte:** Anhängen und Entfernen brauchen dieselben Rechte wie *Datensatz ändern*, für die Quelle zusätzlich das
  Lesen; Ziel und Quelle liegen in der eigenen App. Neue Rechte gibt es nicht.
- **Zurücknehmen:** Angehängte Dateien gehen weg, entfernte kommen zurück; SAFT löscht sie nicht, solange es die
  Instanz gibt. Die Nachfrage nennt ihre Zahl.
- **Nicht in Regeln:** Regeln kennen diese Schritte nicht; dafür gibt es Läufe und Prozesse.

### Exporte, Importe und Arbeiten

- **Wo:** In Läufen direkt unter „Zuerst“ (nicht in einer Bedingung und nicht je Treffer) und in Prozessen (JSON,
  Befehle `export.start`, `import.start`, `work.start`). Regeln kennen diese Schritte nicht.
- **Daten exportieren:** eine Tabelle der App, deren Schalter **Export erlauben** an ist, wahlweise mit einer
  **Bedingung** (Formel, Parameter als `param(name)`) und einer Auswahl der Felder, als Excel oder CSV. Die Datei ist
  dieselbe wie beim Export aus der Liste.
- **Daten importieren:** in eine Tabelle der App, deren Schalter **Import erlauben** an ist (keine angebundene
  Tabelle). Die Datei (xlsx oder csv) kommt aus dem Dateifeld eines Datensatzes, meist aus einem Parameter
  „Datensatz“; liegen mehrere Dateien im Feld, nennen Sie den Dateinamen. Die Spalten ordnet SAFT über die
  Spaltenköpfe zu wie beim Import aus der Liste; die Prüfregeln laufen immer. Ein Import zählt gegen die Grenze
  `max_records` des Laufs; eine grössere Datei scheitert, bevor etwas geschrieben wird.
- **Arbeit starten:** eine Arbeit, die ihre Parameter beschreibt, etwa „Datenstand ziehen“ für eine angebundene
  Tabelle oder eine Arbeit aus einem Plugin. Die Parameter erscheinen je nach Art: Text und Zahl als Wert, Datum und
  Ja/Nein als Formel (z. B. `today()` oder `@export.count > 0`). Eine Arbeit, die nicht sagt, was sie bewirkt, gilt als
  „nach aussen“; die Prüfung warnt dann wie bei einer E-Mail (siehe
  [E-Mails und heikle Schritte](#e-mails-und-heikle-schritte)).
- **Auf das Ende warten:** Mit dem Schalter geht der Lauf erst weiter, wenn die Arbeit fertig ist; die Instanz steht
  so lange auf *Wartet auf Arbeit*. Erst dann gibt es die Datei und die Anzahl. Ohne den Schalter startet der Lauf die
  Arbeit nur und läuft weiter. **Wenn die Arbeit scheitert:** Lauf abbrechen (Vorgabe) oder weitermachen.
- **Als Variable:** Mit einem Namen, z. B. `export`, stehen späteren Schritten `{{@export.count}}` (Zeilen bzw.
  Datensätze), `{{@export.status}}`, `{{@export.file}}` und in Bedingungen `@export.done` bereit. Die Datei eines
  Exports geht unter **Anhänge** einer *E-Mail an …* oder mit *Datei anhängen* in ein Dateifeld; die Instanzseite
  bietet sie zum Herunterladen an.
- **Ablage der Dateien:** Legen Sie für Dateien, die Läufe importieren oder aufbewahren, eine Tabelle der App mit
  einem Dateifeld an, z. B. „Importdateien“ oder „Exporte“, mit je einem Datensatz pro Zweck. Ein Lauf nimmt die
  Datei über einen Parameter „Datensatz“ oder einen festen Datensatz; ein Export kommt mit *Datei anhängen* dorthin.
  Ablageorte ausserhalb von SAFT (Verzeichnis, SFTP) gibt es noch nicht.
- **Rechte:** Wer startet, braucht dieselben Rechte wie beim Export bzw. Import von Hand (*Exportieren*; *Anlegen*
  und *Importieren*, dazu das Lesen der Quelle), mit den eigenen Zeilenrechten. Ein Lauf oder Prozess für alle
  exportiert ohne Zeilenrechte; wer ihn freigibt, braucht diese Rechte selbst bzw. muss die Arbeit mit den festen
  Parametern starten dürfen. Neue Rechte gibt es nicht.
- **Zurücknehmen:** Importierte Datensätze kommen in den Papierkorb. Exporte und andere Arbeiten bleiben; die
  Nachfrage nennt sie.

### Auswertungen und Menüeinträge

- **Wo:** In Läufen direkt unter „Zuerst“ und in Prozessen (JSON, Befehle `report.create`, `report.update`,
  `report.delete`, `menu.create`, `menu.update`). Regeln kennen diese Schritte nicht. Dokumentvorlagen und geplante
  Aufgaben folgen später.
- **Auswertung anlegen:** als Kopie einer Auswertung der App mit neuem Namen (Platzhalter erlaubt, z. B.
  `Umsatz {{param(quartal)}}`) und Beschreibung. Ein ganz anderer Aufbau geht über das JSON (`definition`) oder den
  Assistenten. Ein Lauf für alle legt eine **geteilte** Auswertung an; sie gehört der Person, die den Lauf freigibt.
  Ein persönlicher Lauf legt eine **eigene, nicht geteilte** Auswertung an.
- **Auswertung ändern:** Name und Beschreibung; leere Angaben bleiben. Ein persönlicher Lauf ändert nur eigene, nicht
  geteilte Auswertungen.
- **Auswertung löschen:** Der Lauf lehnt ab, solange ein Menüeintrag auf die Auswertung zeigt oder ein anderer aktiver
  Lauf bzw. Prozess sie ausführt oder in ein Menü hängt. Ihre Karten auf dem Dashboard gehen mit.
- **Menüeintrag anlegen:** Bezeichnung je Sprache (Platzhalter erlaubt), Ziel (eine Auswertung, auch eine eben
  angelegte wie `@neu`, eine Tabelle oder keins für eine Gruppe), Gruppe (leer: die Gruppe „Auswertungen“ der App),
  Symbol und Position (1 = zuerst, leer: ans Ende). Höchstens drei Ebenen. Nur in Läufen und Prozessen für alle.
- **Menüeintrag ändern:** Bezeichnung, Gruppe, Symbol und Position; leere Angaben bleiben.
- **Als Variable:** Mit einem Namen, z. B. `neu`, stehen `{{@neu.title}}` (Name) und `@neu.report` (Schlüssel) bzw.
  bei einem Menüeintrag `{{@neu.menu}}` bereit.
- **Rechte:** Wer startet bzw. freigibt, braucht dieselben Rechte wie von Hand: *Auswertungen: anlegen* und das Lesen
  der Tabelle, das Recht an der Auswertung zum Ändern und Löschen, *Menüs: anlegen* bzw. *Menüs: bearbeiten*. Neue
  Rechte gibt es nicht.
- **Zurücknehmen:** Angelegte Auswertungen und Menüeinträge werden gelöscht, solange sie seither unverändert sind.
  Ändern und Löschen lassen sich nicht zurücknehmen; die Prüfung warnt davor, und die Zusammenfassung sagt es. Was
  bleibt, nennt die Nachfrage.

### Assistent für Prozesse

Mit dem App-Recht **KI-Assistent: Automatisierung** öffnet der Knopf **Assistent** auf **„Prozess erstellen“** und
**„Prozess bearbeiten“** ein Fenster neben dem Formular, wie bei den [Läufen](#assistent-für-läufe) und
[Regeln](#assistent-für-regeln). Dazu braucht die Person *Prozesse: verwalten* in der App, den Hauptschalter und einen
eingerichteten Anbieter ([Kapitel 13](#13-ki-funktionen)). Beschreiben Sie den Prozess in eigenen Worten: wodurch er
startet, worauf er wartet, wer entscheidet und was dann geschieht, z. B. „Wiedervorlage: Beim Start wähle ich einen
Schüler und eine Anzahl Tage. Nach dieser Zeit soll die Rolle Musikschule eine Aufgabe bekommen, den Schüler anzurufen.“

- **Einstieg:** „Erstellen“ in den Listen **Regeln**, **Läufe** und **Prozesse** öffnet die Seite mit dem Fenster des
  Assistenten, wenn die Voraussetzungen für den Knopf „Assistent“ erfüllt sind; einen eigenen Knopf in den Listen
  gibt es nicht.
- **Entwurf:** Der Assistent arbeitet am Prozess, wie er im Formular steht (auch nach Änderungen im Formular „Ablauf“
  oder im JSON). Er setzt Parameter und Auslöser („von Hand“ oder „für einen Datensatz“ mit Tabelle, Ereignissen,
  Feldern und Bedingung) und ändert Schritte über ihre Kennung; die übrigen bleiben. Er baut alle Schritte des
  Formulars: Warten, Aufgabe für Menschen, Bedingung, Wiederholen, Unterprozess, Auswahl und „Je Treffer“, Abbrechen,
  Beenden und die Befehle, auch E-Mails, Dokumente, Auswertungen, Exporte und Arbeiten. Nach jedem Schritt prüft SAFT
  wie auf der Seite; einen Fehler korrigiert er einmal, bleibt einer, nennt er ihn.
- **Neuer Prozess:** Die Vorlage, mit der „Prozess erstellen“ beginnt, gilt für den Assistenten als leerer Prozess;
  ihr Beispielschritt bleibt nicht stehen. Haben Sie die Vorlage schon geändert, arbeitet er an Ihrem Stand weiter.
- **Ein Prozess je Seite:** Braucht der Wunsch einen zweiten Prozess, baut der Assistent nur diesen einen und
  beschreibt den anderen. Einen vorhandenen Prozess der App ruft er als **Unterprozess** auf.
- **Unter der Antwort:** **„Prüfung“** (ohne Fehler oder mit wie vielen), Warnungen, der **Probelauf** und die
  **Zusammenfassung** in Sätzen, ohne KI. Der Probelauf geht bis zum ersten Wartepunkt oder bis zum Ende, speichert
  nichts und benachrichtigt niemanden. Er entfällt, wenn der Prozess für einen Datensatz startet oder ein
  Pflichtparameter keine Vorgabe hat; dann fehlt ihm der Datensatz bzw. der Wert.
- **Übernehmen:** **„Übernehmen“** setzt den Prozess ins JSON, mit der Wirkung, die SAFT ableitet; das Formular
  „Ablauf“ folgt daraus. Beim Anlegen füllt der Assistent die leeren Felder Name und Beschreibung. **„Rückgängig“**
  stellt den Stand vor dem Übernehmen wieder her. Gespeichert wird mit **„Erstellen“** bzw. **„Speichern“**; der
  Prozess läuft erst nach der [Freigabe](#freigeben-und-starten). Die KI speichert und gibt nie frei.
- **Erklären:** Auf Wunsch („Erkläre mir diesen Prozess“) erklärt der Assistent den Prozess ausführlicher und ändert
  nichts.
- **Zeitplan:** Der Zeitplan steht nicht in der Definition. Bei „jeden Monat“ baut der Assistent einen Prozess mit
  Start von Hand und weist darauf hin, dass der Zeitplan nach der Freigabe eingerichtet wird.
- **Datenstufe 0:** Das Modell sieht Tabellen, Felder, Formeln, den Prozess, Prüffehler und Fehlercodes des
  Probelaufs, dazu die Namen der Rollen, der anderen Prozesse, der Auswertungen und der Dokumentvorlagen der App. Keine
  Datensätze und keine Anzahlen. Das Gespräch ist eine Sitzung je Person und Prozess; beim Anlegen geht es mit
  „Erstellen“ auf den neuen Prozess über.
- **Modell:** Eintrag „Automatisierung“ unter **Modell je Assistent** ([Einrichten](#einrichten)), gemeinsam mit
  Läufen und Regeln.

### Prozesse des Assistenten

Mit dem App-Recht **KI-Assistent: Daten bearbeiten** schlägt der [Assistent · Daten](#assistent--daten) auch
**Prozesse** vor, wenn es um später geht („erinnere mich“, „wenn bezahlt“, „frag mich vorher“;
[Anwenderhandbuch 4.22](USER_GUIDE.de.md#422-prozesse-mit-dem-assistenten)). Wie seine Läufe ist ein solcher Prozess
eine einzelne Instanz ohne Definition in der Liste; sie steht unter **Automatisierung › Prozesse** im Reiter
**„Einmalig“** und in der **Überwachung** mit der Art *Prozess*.

- **Was erlaubt ist:** Warten (Zeit, Datum, Datensatz mit Frist), Schritte für Menschen und Aufgaben nur an die Person
  selbst, Befehle auf Datensätze, Mitteilungen an die Person, Bedingungen, Wiederholen und das Starten eines Prozesses
  für alle, den die Person starten darf. Kein Zeitplan, keine Auslösung beim Speichern, keine deklarierte Wirkung;
  dazu E-Mails, Auswertungen, Dateien und Arbeiten (siehe unten).
- **Haltepunkte Pflicht:** Ein heikler Schritt (Löschen, Ändern per Bedingung, alles, was nach aussen geht und sich
  nicht zurücknehmen lässt) nach einem Wartepunkt braucht davor einen Schritt für Menschen „Freigeben“ an die Person;
  sonst lehnt SAFT den Vorschlag ab. Aufgaben anlegen und Mitteilungen gelten nicht als heikel.
- **Freigabe:** Nur die Person gibt frei. Pflicht ist **„Laufzeit bis“** (Spalte `run_until`), Vorgabe und Höchstwert
  30 Tage ab heute. Der Probelauf geht bis zum ersten Wartepunkt.
- **Wer handelt:** Nach jedem Wartepunkt handelt der Prozess als diese Person, mit ihren Tabellen- und Zeilenrechten zur
  Zeit des Schritts, gleich wer ihn weckt („Jetzt fortsetzen“ der Verwaltung eingeschlossen).
- **Festhalten:** Vor jedem Abschnitt prüft SAFT Konto, App-Recht und Laufzeit. Fehlt etwas, hält SAFT die Instanz fest
  (**„Angehalten: Laufzeit oder Recht“**, Code `processes.adhoc_held` im Protokoll) und meldet es der Person und allen,
  die **Prozesse: verwalten** haben, in der Glocke. Die Aufgabenart „Prozesse fortsetzen“ hält abgelaufene Instanzen
  fest; ohne Cron geschieht das beim Öffnen der Seite. Fortführen bzw. verlängern (höchstens 30 Tage) darf nur die
  Person, und nur mit gültigem Recht; die Verwaltung kann anhalten und abbrechen.
- **Nutzungen:** Ein Feld oder eine Tabelle, die ein offener, freigegebener Prozess des Assistenten braucht, lässt sich
  nicht löschen, solange er läuft; brechen Sie ihn zuerst ab.
- **Nicht speicherbar:** „Für mich speichern“ gibt es für Prozesse des Assistenten nicht.
- **E-Mails, Auswertungen, Dateien und Arbeiten** (Läufe und Prozesse des Assistenten): erlaubt sind `mail` an die
  Person, an Personen aus einem Feld oder an Adressen aus Platzhaltern (keine Rollen, keine geschriebenen Adressen,
  kein `reply_to`, Anhänge nur an die Person), Belege mit Versand, `report.run`, `file.attach`, `file.detach`, Export,
  Import und Arbeiten, die nur lesen (`x-effect: read`), eigene, nicht geteilte Auswertungen ohne Menüeinträge.
  Versendet ein Vorschlag, trägt er die Grenze **„Höchstens so viele E-Mails versenden“** mit **0**; die Freigabe
  verlangt mindestens 1 und die Rechte der Person für Versand, Export, Import bzw. Arbeit wie von Hand. Der Probelauf
  versendet nichts, startet keine Arbeit und behält keine Datei. Fehlt der Person nach einem Wartepunkt das Recht eines
  Schritts (etwa *E-Mails: versenden*), hält SAFT die Instanz fest (Grund im Protokoll: Recht für einen Schritt) statt
  sie scheitern zu lassen. Eine offene Instanz hält die Auswertungen, die sie nennt: Sie lassen sich nicht löschen,
  solange sie läuft.

### Übersicht und Gruppen

**Automatisierung › Übersicht** zeigt die Läufe und Prozesse der aktuellen App als Kacheln
([Anwenderhandbuch 4.24](USER_GUIDE.de.md#424-seite-automatisierung)). Den Menüeintrag sieht, wer in einer App einen
Lauf oder Prozess starten darf, *Prozesse: verwalten* oder *Prozesse: überwachen* hat oder eigene Läufe besitzt.

- **Gruppen:** Der Knopf **„Gruppen“** oben rechts (nur mit *Prozesse: verwalten*) öffnet die Liste der Gruppen mit
  Reitern je App. Eine Gruppe hat einen Namen und eine Beschreibung je Sprache und eine **Reihenfolge** (kleinere
  Zahlen stehen weiter oben). Zuordnen: im Formular des Laufs bzw. Prozesses im ersten Abschnitt das Feld **„Gruppe“**;
  angeboten werden nur Gruppen derselben App, bei persönlichen Läufen fehlt das Feld. Die Listen der Läufe und Prozesse
  haben die Spalte und den Filter **„Gruppe“** (auch „ohne Gruppe“). Regeln haben keine Gruppe.
- **Löschen einer Gruppe:** Die Rückfrage nennt, wie viele Läufe und Prozesse danach unter **„Weitere“** stehen; sie
  laufen unverändert weiter. Die Änderung steht im Verlauf jeder Definition.
- **Was wer sieht:** Eine Kachel erscheint, wenn die Person den Lauf oder Prozess starten darf, bzw. bei eigenen
  persönlichen Läufen. Wer *Prozesse: verwalten* hat, sieht auf der Seite auch **inaktive** und **noch nicht
  freigegebene** Definitionen, abgeblendet mit **„Bearbeiten“**; die Karte auf dem Dashboard zeigt nur Startbares.
  Leere Gruppen entfallen.
- **Reiter „Handlungsbedarf“:** Für *Prozesse: verwalten* und *Prozesse: überwachen*: Fehlgeschlagenes der letzten
  7 Tage, Angehaltenes (auch „Angehalten: Freigabe ungültig“), Definitionen mit ungültiger Freigabe, dazu nur für die
  Verwaltung offene Anträge und Regeln mit Fehlern. **„Alle anzeigen“** öffnet die **Überwachung** mit den passenden
  Filtern; dort gibt es neu den Filter **„Lauf oder Prozess“**.
- **App-Paket:** Gruppen gehen mit dem Teil „Regeln, Läufe und Prozesse“ mit, samt Zuordnung (ab SAFT 0.19.0,
  `saft_min`). Beim Aktualisieren legt der Änderungsplan neue Gruppen an, ändert und entfernt sie; eine Kopie der App
  bekommt eigene Gruppen. Die Musikschule-Demo bringt ab 1.15 „Fakturierung“ und „Zahlungen“ mit.

### Startrechte und „Wer darf was“

Wer einen Lauf oder Prozess starten darf, legen Rollen der App fest. Ab SAFT 0.19.0 gibt es dafür zwei Wege, die sich
**addieren**:

- **Recht je Definition:** *Lauf starten: <Name>* bzw. *Prozess starten: <Name>*.
- **Recht je Gruppe:** *Gruppe starten: <Name>* entsteht mit der [Gruppe](#übersicht-und-gruppen) und gilt für jeden
  Lauf und Prozess, der in der Gruppe steht – auch für später zugeordnete. Wer es hat, darf starten, auch ohne Recht je
  Definition; eine Definition kann es nicht entziehen. Wer *Prozesse: verwalten* hat, darf ohnehin alles starten.

Pflegen lassen sich beide Rechte von zwei Seiten, mit demselben Ergebnis:

- im [Rollenformular](#2-rollen-und-rechte), Reiter „Berechtigungen“, unter **„Rechte dieser App“**;
- im Formular des Laufs, des Prozesses oder der Gruppe im Feld **„Starten dürfen: Rollen“**. Angeboten werden die
  Rollen der App; ändern kann nur, wer *Rollen: bearbeiten* hat, sonst steht die Liste nur als Text da. Lauf und
  Prozess nennen darunter, welche Rollen über die Gruppe starten dürfen. Persönliche Läufe haben das Feld nicht.

Eine Gruppe umbenennen ändert das Recht nicht, nur seine Bezeichnung. Wird die Gruppe gelöscht, entfällt das Recht;
die Rückfrage nennt die Rollen, die es hatten. Ändert sich das Startrecht einer Rolle, prüft SAFT die Freigaben wie
beim Rollenformular.

**„Wer darf was“:** Der Knopf auf **Automatisierung › Übersicht** öffnet eine Matrix der aktuellen App, nur zum Lesen.
Sichtbar ist er mit *Prozesse: verwalten*, *Prozesse: überwachen* oder *Rollen: anzeigen*.

- **Zeilen:** die Läufe und Prozesse nach Gruppen, dann „Weitere“, zuletzt **„Knöpfe an Datensätzen“** (Regeln mit
  Knopf; Regeln haben keine Gruppe). Inaktives und nicht Freigegebenes ist markiert.
- **Spalten:** die Rollen der App. Eine Zelle zeigt, ob die Rolle starten darf – grünes Häkchen: Recht je Definition,
  blaues Gruppensymbol: über die Gruppe, graues Schild: über *Prozesse: verwalten* – und ob sie in einer Aufgabe des
  Ablaufs zuständig ist.
- **Deklarierte Wirkung:** was die freigegebene Version tun darf (z. B. „Dokument erzeugen: Rechnungen“ oder „Prozess
  starten: Zahlung überwachen (process.start)“).

Profile und direkt vergebene Rechte stehen nicht in der Matrix; was eine Rolle tatsächlich darf, prüfen Sie über
**Ansicht als Rolle**. Im App-Paket reist das Gruppenrecht in den Rechten der Rollen mit; die Musikschule-Demo vergibt
ab 1.16 die Startrechte der Rolle „Musikschule“ über „Fakturierung“ und „Zahlungen“.

## Anhang A – Rechte im Überblick

Alle Rechte, nach Themen gruppiert, mit der Bezeichnung, wie sie beim Bearbeiten einer [Rolle](#2-rollen-und-rechte)
erscheint. Benutzer erhalten Rechte nur über Rollen. Der **Super-Admin** hat immer alle Rechte, auch künftige; einige
Aktionen bleiben ihm vorbehalten und lassen sich keiner Rolle zuteilen: **Ansicht als Rolle** und **Apps mit Inhalt
entfernen**. „Anzeigen“ ist jeweils Voraussetzung für die übrigen Rechte eines Bereichs (Seite und Menüeintrag). In einer Rolle mit App wirken App-Rechte nur in dieser App, Systemrechte gehören in ein Profil ([Kapitel 2](#2-rollen-und-rechte), „Rechte enden an der App“).

**Benutzer und Zugriff**

| Recht | Wirkung |
|---|---|
| Benutzer: anzeigen | Liste der Benutzer öffnen (Administration › Benutzer und Zugriff › Benutzer) |
| Benutzer: anlegen | neue Benutzer anlegen und einladen |
| Benutzer: bearbeiten | Name, E-Mail, Rollen, Aktivierung, zweiten Faktor zurücksetzen |
| Benutzer: löschen | Benutzer löschen |
| Rollen: anzeigen | Listen „Rollen“ und „Profile“ öffnen; in einer Rolle mit App nur Rollen dieser App, „Profile“ nur über ein Profil |
| Rollen: anlegen | neue Rollen und Profile anlegen und kopieren; „Als Profil kopieren“ nur über ein Profil |
| Rollen: bearbeiten | Rechte, Datenrechte und Menüeinträge einer Rolle ändern; in einer Rolle mit App nur Rechte dieser App, nie Systemrechte; die Standardrolle und „In Rolle einer App umwandeln“ nur über ein Profil |
| Rollen: löschen | Rollen löschen (nicht *super-admin* und nicht die Standardrolle) |
| Rollen: zuweisen | Personen Rollen geben und entziehen (Reiter „Mitglieder“, Rollenauswahl im Benutzerformular); in einer Rolle mit App nur Rollen dieser App, Profile nur über ein Profil, nie *super-admin* |
| Identity Provider: anzeigen | Anbieter für die Anmeldung per SSO ansehen |
| Identity Provider: anlegen / bearbeiten / löschen | Anbieter (Entra ID, SAML) einrichten, ändern, entfernen |
| Einstellungen Authentifizierung: anzeigen / bearbeiten | Anmeldeart (lokal, SSO, beides), Zwei-Faktor-Pflicht, Notfall-Anmeldung, Standardrolle neuer Benutzer, „Passwort vergessen“ |
| Änderungsprotokoll: anzeigen | alle protokollierten Änderungen sehen (Administration › Betrieb) |

**Anwendung und Betrieb**

| Recht | Wirkung |
|---|---|
| Globale Einstellungen: anzeigen / bearbeiten | Name der Anwendung, Logo, Farbschema, KI-Assistenten (Anbieter, Modell, Schalter); Briefpapier der Installation (Administration › Anwendung › Briefpapier) |
| Dokumente: verwalten | Briefpapier und Dokumentvorlagen einer App bearbeiten (App-Recht, siehe [Kapitel 16](#16-dokumente)) |
| KI-Assistent: Dokumente | KI-Assistent in den Dokumentvorlagen einer App (App-Recht, siehe [Kapitel 16](#16-dokumente)) |
| KI-Assistent: Daten bearbeiten | Assistent · Daten (Knopf mit Stern) in einer App (App-Recht, siehe [Assistent · Daten](#assistent--daten)) |
| Dokumente: versenden | erstellte Dokumente per E-Mail senden (App-Recht, zusätzlich zu *Dokumente: erzeugen*; nach der Installation niemandem vergeben) |
| E-Mails: versenden | E-Mails aus Läufen, Regeln und Prozessen versenden (Befehl „E-Mail an …“); wer einen Lauf, eine Regel oder einen Prozess mit E-Mails freigibt, braucht es (App-Recht, siehe [Kapitel 19](#19-prozesse-automatisierung), „E-Mails und heikle Schritte“) |
| Dokumente: erzeugen | Dokumente aus Vorlagen erstellen und herunterladen (App-Recht, dazu Leserecht auf die Tabelle; Ablegen im Dateifeld braucht zusätzlich das Bearbeiten-Recht, erstellte Dokumente entfernen das Lösch-Recht) |
| Prozesse: verwalten | Läufe und Regeln einer App anlegen, ändern, freigeben, löschen, Läufe starten und alle ihre Instanzen steuern (App-Recht, siehe [Kapitel 17](#17-läufe-automatisierung) und [Kapitel 18](#18-regeln-automatisierung)) |
| Prozesse: überwachen | Instanzen der Läufe und Prozesse für alle einer App sehen, anhalten, fortsetzen, abbrechen, Schritt wiederholen und zurücknehmen; Definitionen nur lesen; Liste *Automatisierung › Überwachung* (App-Recht, siehe [Kapitel 19](#19-prozesse-automatisierung), „Überwachen, wiederholen und zurücknehmen“) |
| Prozesse: eigene Automatisierungen | persönliche Läufe in der App anlegen, starten, planen und zurücknehmen; sie laufen mit den eigenen Rechten; persönliche Regeln mit „Nachricht an mich“ (App-Recht, siehe [Kapitel 17](#17-läufe-automatisierung) und [Persönliche Regeln](#persönliche-regeln)) |
| KI-Assistent: Automatisierung | Assistent auf den Seiten eines Laufs, einer Regel und eines Prozesses (App-Recht, zusätzlich zu *Prozesse: verwalten* bzw. *Prozesse: eigene Automatisierungen*; siehe [Assistent für Läufe](#assistent-für-läufe), [Assistent für Regeln](#assistent-für-regeln) und [Assistent für Prozesse](#assistent-für-prozesse)) |
| KI-Assistent: Formeln | KI-Hilfe im Formeleditor: „Vorschlagen“ aus einer Beschreibung und „Formel erklären“ (App-Recht; gilt in der App der Tabelle, bei Auswertungen und Zeilenrechten in der aktuellen App) |
| Lauf starten: <Name> | diesen Lauf starten und die eigenen Instanzen steuern (App-Recht, entsteht mit dem Lauf) |
| Prozess starten: <Name> | diesen [Prozess](#19-prozesse-automatisierung) starten und die eigenen Instanzen steuern (App-Recht, entsteht mit dem Prozess) |
| Gruppe starten: <Name> | jeden Lauf und Prozess dieser Gruppe starten und die eigenen Instanzen steuern, zusätzlich zu den Rechten je Definition (App-Recht, entsteht mit der Gruppe, entfällt mit ihr; siehe [Startrechte und „Wer darf was“](#startrechte-und-wer-darf-was)) |
| Regel ausführen: <Name> | den Knopf dieser Regel in der Datenansicht auslösen (App-Recht, entsteht mit der Freigabe einer Regel mit Ereignis Knopf, siehe [Knopf in der Datenzeile](#knopf-in-der-datenzeile)) |
| Menüs: anzeigen / anlegen / bearbeiten / löschen | den Menübaum pflegen (Gruppen, Einträge, Reihenfolge, Rechte der Einträge) |
| Apps: anzeigen | Seite „Apps“ und Datenmodell je App öffnen |
| Apps: verwalten | Apps anlegen, bearbeiten, aktivieren und deaktivieren, Handbuch hochladen, Tabellen verschieben, leere Apps löschen |
| Apps: exportieren | eine App als Datei (`saft-app/1`) herunterladen |
| Apps: sichern | Sicherungen einer App ansehen und „Jetzt sichern“ (Herunterladen, Löschen: nur Super-Admin) |
| Apps: installieren | eine App aus einer solchen Datei installieren, auch als Kopie |
| Apps: aktualisieren | eine installierte App aus einer neueren Datei derselben App aktualisieren (Änderungsplan) |
| KI-Assistent: App-Designer | eine neue App auf der Seite „App gestalten“ entwerfen und erzeugen (Systemrecht, über ein Profil) |
| KI-Assistent: App gestalten | eine App auf der Seite „App gestalten“ um Tabellen und Felder ergänzen und ihr Fachkonzept pflegen; schickt das Fachkonzept auch an den Assistenten der Auswertungen (App-Recht, dazu Tabellen anlegen; siehe [Apps](#15-apps-fachanwendungen)) |
| Plugins: anzeigen | Seite „Plugins“ mit Version, Status und Abhängigkeiten |
| Plugins: verwalten | Plugins ein- und ausschalten, ihre Menüeinträge anlegen, Reste deinstallierter Plugins aufräumen, Kontext für Entwicklung herunterladen |
| Geplante Aufgaben: anzeigen | Liste der Aufgaben und ihrer Läufe |
| Geplante Aufgaben: anlegen / bearbeiten / löschen | Aufgaben einrichten, ändern (auch „Jetzt ausführen“), entfernen |
| Geplante Aufgaben: technische Details sehen | Fehlerdetails fehlgeschlagener Läufe (Stack-Trace) |
| Arbeiten: alle sehen | Seite „Arbeiten“ mit den Arbeiten aller Personen; deren Ergebnisse herunterladen |
| Arbeiten: fremde abbrechen | Arbeiten anderer Personen abbrechen (eigene darf jede Person abbrechen) |
| Arbeiten: technische Details sehen | Fehlerdetails fehlgeschlagener Arbeiten (Stack-Trace) |
| Systemprotokoll: anzeigen | die Logdatei des Servers lesen (nur lesen) |
| KI-Assistent: Hilfe | den KI-Hilfe-Assistenten (Knopf „?“) verwenden |

**Daten modellieren**

| Recht | Wirkung |
|---|---|
| Table-Designer: anzeigen | Liste der Tabellen und ihr Aufbau |
| Table-Designer: anlegen | neue Tabellen anlegen |
| Table-Designer: bearbeiten | Felder, Regeln, Details, Einstellungen einer Tabelle ändern |
| Table-Designer: löschen | Felder und Tabellen endgültig löschen (nach dem Deaktivieren) |
| Table-Designer: importieren | eine neue Tabelle samt Daten aus einer Excel- oder CSV-Datei anlegen |
| KI-Assistent: Table-Designer | den KI-Tabellenassistenten (Tabelle beschreiben, Mit KI anpassen) verwenden |
| Datenbankverbindungen: anzeigen / anlegen / bearbeiten / löschen | Verbindungen zu externen Datenbanken pflegen und testen |
| Table-Connector: anzeigen | angebundene Tabellen und ihre Datenstände ansehen |
| Table-Connector: anlegen | externe Tabellen anbinden (auch Massenverknüpfung) |
| Table-Connector: bearbeiten | angebundene Tabellen ändern, neu einlesen, Verbindung zuordnen, Datenstände verwalten; beim Löschen einer Verbindung die Anbindungen behalten |
| Table-Connector: löschen | Anbindungen entfernen, auch zusammen mit ihrer Verbindung |
| Tabellenverknüpfungen: anzeigen / anlegen / bearbeiten / löschen | Verknüpfungen für Auswertungen zwischen Tabellen ohne Verknüpfungsfeld |

**Auswertungen und Dashboard** (die Rechte für Auswertungen gelten je App)

| Recht | Wirkung |
|---|---|
| Auswertungen: anzeigen | freigegebene und eigene Auswertungen öffnen |
| Auswertungen: anlegen | eigene Auswertungen erstellen |
| Auswertungen: bearbeiten / löschen | Auswertungen ändern bzw. löschen – auch die anderer Personen |
| KI-Assistent: Auswertungen | den KI-Auswertungsassistenten verwenden |
| Dashboard-Widget: Meine letzte Anmeldung | Kachel mit der eigenen Anmeldung vor der aktuellen und den fehlgeschlagenen Versuchen seither |
| Dashboard-Widget: Meine Anmeldungen | Kachel mit den eigenen letzten Anmeldungen |
| Dashboard-Widget: Meine letzten Änderungen | Kachel mit den eigenen letzten Änderungen an Daten |
| Dashboard-Widget: Meine Aufgaben | Kachel mit den eigenen offenen Aufgaben aus Prozessen, Regeln und Läufen; ab Migration bei allen Rollen mit „Meine letzten Änderungen“ |
| Dashboard-Widget: Änderungen an meinem Konto | Kachel mit Änderungen am eigenen Benutzerkonto |
| Dashboard-Widget: Letzte Änderungen (systemweit) | Kachel mit allen letzten Änderungen; braucht zusätzlich *Änderungsprotokoll: anzeigen* |
| Dashboard-Widget: Meine Auswertungen | angeheftete Auswertungen als Kacheln; braucht zusätzlich *Auswertungen: anzeigen* |
| Dashboard-Widget: Geplante Aufgaben (Status) | Kachel mit dem Zustand der Aufgaben; braucht zusätzlich *Geplante Aufgaben: anzeigen* |
| Dashboard-Widget: Benutzerübersicht | Kachel mit der Zahl aktiver und inaktiver Benutzer, ohne Rolle und mit SSO; braucht zusätzlich *Benutzer: anzeigen* |
| Dashboard-Widget: Anmeldeaktivität | Kachel mit den Anmeldungen aller Benutzer; braucht zusätzlich *Benutzer: anzeigen* |
| Dashboard-Widget: Identity-Provider-Status | Kachel mit dem Zustand der SSO-Anbieter; braucht zusätzlich *Identity Provider: anzeigen* |

**Daten je Tabelle (Datenrechte-Matrix)** – je Tabelle des Table-Designers und je angebundene Tabelle, vergeben in der
Matrix der Rolle:

| Recht | Wirkung |
|---|---|
| Anzeigen | Datensätze lesen; Voraussetzung für alle weiteren Datenrechte |
| Anlegen | neue Datensätze erfassen |
| Bearbeiten | Datensätze ändern |
| Löschen | Datensätze löschen (in den Papierkorb) |
| Exportieren | Liste als Excel/CSV/PDF herunterladen – nur wenn der Export für die Tabelle erlaubt ist |
| Importieren | neue Datensätze aus einer Datei einlesen – nur zusammen mit *Anlegen* und wenn der Import erlaubt ist |

Bei angebundenen externen Tabellen gibt es *Anlegen*, *Bearbeiten* und *Löschen* nur, wenn das Schreiben für die Tabelle
freigeschaltet ist. Tabellen einer deaktivierten App sind nur für den Super-Admin nutzbar.

**Rechte von Plugins** stehen unter dem Namen des Plugins, z. B.:

| Recht | Wirkung |
|---|---|
| Lager-Umbuchung: Umbuchungen ausführen | Bestand zwischen Lagerorten umbuchen |
| Lager-Tafel: Lagerspiegel anzeigen | die Lagertafel (Bestand je Artikel und Ort) öffnen |
| Lager-Tafel: Auf der Lagertafel umbuchen | direkt in der Lagertafel umbuchen |

Welche Rechte ein Plugin mitbringt, zeigt die Seite **Plugins**; gehört es zu einer App, bietet die Rollenverwaltung seine Rechte nur Rollen dieser App an. Ebenso erscheinen seine
Dashboard-Kacheln, Prüfregeln, Formelfunktionen und Aufgabenarten nur in dieser App zur Auswahl; schon eingerichtete
Regeln, Formeln und Aufgaben bleiben gültig. Plugins ohne eigene App stehen in allen Apps zur Verfügung.
