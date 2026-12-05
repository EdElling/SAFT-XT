# Konzept: App-Administrator (delegierte Verwaltung je App) in SAFT XT

Stand: 05.12.2026 · Status: **abgestimmt** (Fragen in Abschnitt 12 entschieden am 05.12.2026); **A1 umgesetzt** am 05.12.2026 (#170, Architekturentscheidung Nr. 60), **A2 umgesetzt** am 05.12.2026 (#171), **A3 umgesetzt** am 05.12.2026 (#172), **B-220** (Rollen und Profile getrennt) am 05.12.2026 (#173), A4 bis A6 später, noch ohne Issues · Backlog: B-187
(EdElling/SAFT-XT-planung#13, Konzept #77) · Bezug: B-107 (Apps, [APPS.md](APPS.md)), B-186 (Profile, Nr. 35), B-020
(Zeilenrechte, [ROW_ACCESS.md](ROW_ACCESS.md)), B-141 (App-Sicherung, [BACKUP_RESTORE.md](BACKUP_RESTORE.md) §9),
B-142 (Prozesse, [PROCESSES.md](PROCESSES.md) Frage 7) · Architekturentscheidungen: Nr. 60 (Abschnitt 11; die vorgesehene Nr. 58 ging an den Web-Cron)

## 1. Ziel

Die Verwaltung einer App lässt sich an Personen der Fachabteilung abgeben, ohne dass sie die Installation verwalten:

- Die Leiterin des Lagers pflegt Tabellen, Menüs, Auswertungen, Aufgaben, Dokumentvorlagen und Rollen der App
  *Lager* und bestimmt, wer welche Rolle der App hat.
- In der App *Personal* sieht und ändert sie damit nichts, auch nicht über eine direkt aufgerufene Adresse.
- Sie kann sich und anderen keine Rechte geben, die über die App hinausgehen (**keine Rechteausweitung**).

Ein „App-Administrator“ ist dabei **keine neue Art von Rolle**, sondern eine gewöhnliche Rolle der App, die
Verwaltungsrechte enthält. Neu ist nur, dass diese Rechte an der Grenze der App enden.

Ausdrücklich **kein** Ziel: Mandantenfähigkeit ([MULTI_TENANCY.md](MULTI_TENANCY.md)). Personen, Anmeldung und
Einstellungen bleiben gemeinsam; App-Administratoren derselben Organisation dürfen wissen, wer ein Konto hat.

## 2. Heute (Stand 0.13.0, nach B-186)

| Bereich | Stand |
|---|---|
| Verwaltungsrechte | `custom_tables.*`, `table_connector.*`, `menus.*`, `roles.*`, `report_links.*`, `tasks.*`, `users.*`, `apps.*` u. a. prüft `$user->can()`. Spatie zählt dabei jedes Recht jeder Rolle, gleich zu welcher App sie gehört: Eine Rolle der App *Lager* mit „Tabellen: bearbeiten“ darf die Tabellen **aller** Apps ändern. |
| Listen der Administration | zeigen alle Apps; die Auswahl über der Liste (`HasAppTabs`) wählt die aktuelle App nur vor. |
| Schon je App | Auswertungen (`ReportPolicy` über `AppPermissions`), Dokumente (`documents.*`, Liste und Auswahl nur eigene Apps, `DocumentTemplateResource::appIds()`), Datenrechte `data.<tabelle>.*` und Zeilenrechte (hängen an Tabellen einer App), Datenrechte-Matrix im Rollenformular. Diese Stellen sind das Muster für alles Weitere. |
| Rollen | `roles.update` erlaubt, jeder Rolle ausser `super-admin` jedes Recht zu geben, auch der eigenen. |
| Benutzer | `users.update` erlaubt, jeder Person jede Rolle ausser `super-admin` zuzuweisen, auch sich selbst. |
| App-Definition | Der Installer übernimmt die Funktionsrechte einer Rolle aus dem Paket dem Namen nach; ein Paket kann so eine Rolle mit „Benutzer: bearbeiten“ mitbringen. |
| Nur Super-Admin | App entfernen, Sicherung herunterladen, löschen und wiederherstellen, „Ansicht als Rolle“. |
| Ohne App-Bezug | Änderungsprotokoll (kein Filter nach App), Systemprotokoll, Datenbankverbindungen, Anmeldung, Einstellungen, Plugins. |

Folge: Wer heute `roles.update` oder `users.update` hat, ist praktisch Administrator der ganzen Installation. Eine
Verwaltung „nur für meine App“ lässt sich nicht einrichten.

## 3. Entscheidungen

| Frage | Entscheidung |
|---|---|
| Was ist ein App-Administrator? | Eine Person mit einer Rolle der App X, die Verwaltungsrechte enthält. Kein Kennzeichen, kein eigener Rollentyp. Die Rechte bleiben einzeln vergebbar: Eine Rolle „Gestalter“ (Tabellen, Menüs, Auswertungen) ist ebenso möglich wie „App-Administrator“ (zusätzlich Rollen und Mitglieder). |
| Wo endet ein Recht? | **Eine Rolle der App X wirkt nur in X.** Verwaltungsrechte gelten für Objekte mit `app_id = X`, geprüft über `AppPermissions` statt `$user->can()`. Dasselbe Recht in einem **Profil** (Rolle ohne App, Nr. 35) gilt in allen Apps: das ist die zentrale Administration ohne Super-Admin, wie heute. |
| Drei Klassen von Rechten | **App-Rechte** (enden an der App), **Systemrechte** (betreffen die Installation) und **persönliche Rechte** (Widgets mit eigenen Daten, KI-Hilfe). Die Zuordnung steht an einer Stelle im Code (Abschnitt 4). |
| Systemrechte | wirken **nur über ein Profil**. Eine Rolle mit App enthält keine Systemrechte; das Rollenformular bietet sie dort nicht an und entfernt sie beim Speichern (Spiegelbild zu Nr. 35: ein Profil enthält keine Datenrechte). |
| Keine Rechteausweitung | Wer Rollen der App X verwaltet, bearbeitet nur Rollen mit `app_id = X`, vergibt nur App-Rechte, Datenrechte auf Tabellen von X, Leserechte auf freigegebene Tabellen und Rechte von Plugins von X. Profile, Systemrechte, `super-admin` und Rollen anderer Apps sind ausser Reichweite (Abschnitt 6). |
| Grenze ist die App, nicht das einzelne Recht | Wer Rollen der App verwalten darf, kann sich jedes Recht **dieser App** geben, auch Datenrechte auf alle ihre Tabellen, und Einschränkungen der Zeilenrechte aufheben. Eine Regel „nur Rechte vergeben, die man selbst hat“ gibt es nicht: Sie wäre umgehbar, solange jemand die eigene Rolle bearbeitet, und täuschte Sicherheit vor. Wer Daten vor der Verwaltung schützen will, vergibt „Rollen“ nicht. |
| Benutzerkonten | bleiben **zentral** (`users.*` ist Systemrecht): anlegen, sperren, löschen, Passwort, E-Mail, SSO-Konten, KI-Limit. App-Administratoren bekommen ein neues App-Recht **„Rollen: zuweisen“** (`roles.assign`): bestehenden Personen Rollen der eigenen App geben und entziehen (Abschnitt 7). |
| Zentral bleibt | Benutzerkonten, Anmeldung und SSO, Einstellungen, Datenbankverbindungen, Plugins (Code ist plattformweit), Systemprotokoll, System-Aufgaben, Systemmenüs, Profile, Apps anlegen, installieren, aktivieren, entfernen. |
| Durchsetzung | In Policies, in den Listenabfragen und beim Speichern (App erzwingen), dazu das App-Feld im Formular begrenzt oder gesperrt. Ein Architekturtest verbietet `can('<App-Recht>')` ohne App; eine Inventur der Models mit `app_id` erzwingt je Model Sicherheitstests (Abschnitt 5). |
| Umstellung | Enthält eine Rolle mit App heute Systemrechte, teilt eine Migration sie auf: Die Systemrechte gehen in ein neues Profil `<rolle>-system` mit denselben Mitgliedern. So verliert in Installationen mit einer App niemand ein Recht (Abschnitt 9). |

## 4. Klassen der Rechte

Die Zuordnung steht in einer Klasse (Arbeitsname `App\Apps\PermissionScopes`, je Bereich oder Recht eine Klasse) und
dient dem Rollenformular, den Prüfungen, der Migration, dem Installer und dem Architekturtest. Ein neues Recht ohne
Zuordnung lässt einen Test fehlschlagen.

| Klasse | Rechte | Wirkung in einer Rolle der App X | Wirkung in einem Profil |
|---|---|---|---|
| **App** | `custom_tables.*`, `table_connector.*`, `menus.*`, `roles.*` mit neuem `roles.assign`, `reports.*`, `report_links.*`, `documents.*`, `tasks.*`, `work.view_any`, `work.cancel_any`, `work.details`, `apps.view`, `apps.manage`, `apps.export`, `apps.upgrade`, `apps.backup`, Rechte von Plugins der App, `data.<tabelle>.*` | nur Objekte von X | alle Apps und Objekte ohne App (ausser `data.*`, Nr. 35) |
| **System** | `users.*`, `identity_providers.*`, `settings.auth.*`, `settings.app.*`, `database_connections.*`, `plugins.*`, `apps.install`, `apps.design`, `system_log.view`, `activity_log.view` (bis Etappe A5), `widgets.idp_status`, `widgets.login_activity`, `widgets.users_overview`, `widgets.recent_changes` und `widgets.tasks` (bis A5) | nicht vergebbar | Installation |
| **Persönlich** | `widgets.last_login`, `widgets.my_logins`, `widgets.my_changes`, `widgets.account_changes`, `widgets.reports`, `help.assistant` | gilt für die Person | gilt für die Person |

Einzelheiten:

- **Objekte ohne App** (Systemmenüs der Administration, Profile, System-Aufgaben, Briefpapier der Installation)
  verwaltet nur, wer das Recht über ein Profil hat. `AppPermissions::can($user, $recht, null)` zählt schon heute nur
  Rollen ohne App.
- **`apps.manage` in einer Rolle der App:** Name, Beschreibung, Symbol und Handbuch der eigenen App. Anlegen,
  Aktivieren, Deaktivieren und Reihenfolge brauchen das Recht über ein Profil; Entfernen bleibt beim Super-Admin.
- **`apps.upgrade`** der eigenen App ist ein App-Recht: Der Änderungsplan ändert nur Objekte der App. Verlangt ein
  Paket ein Plugin, das nicht aktiv ist, bleibt das ein Hindernis, das nur die zentrale Verwaltung behebt.
- **`apps.install` und `apps.design`** legen neue Apps an und sind Systemrechte. Arbeitet der Modus *Gestalten*
  (Nr. 51) später an einer bestehenden App, prüft jeder seiner Befehle das App-Recht (Nr. 56).
- **`apps.backup`:** Liste und „Jetzt sichern“ der eigenen App, wie in BACKUP_RESTORE.md §9 vorgesehen.
  Wiederherstellen für App-Administratoren kommt mit W3: nur aus Sicherungen der eigenen App, nie mit „Verweise in
  anderen Apps leeren“.
- **Aufgaben:** nur Aufgaben mit `app_id = X` und nur Aufgabenarten, die sich auf eine App beziehen. Die Aufgabenart
  „App sichern“ bietet einem App-Administrator nur die eigene App an, nicht „alle Apps“.
- **Arbeiten:** `work_items` tragen `app_id`; fremde Arbeiten sieht und bricht ein App-Administrator nur in der
  eigenen App ab. Arbeiten ohne App bleiben zentral.
- **Direkt vergebene Rechte** (ohne Rolle) gelten wie bisher in allen Apps. Eine Oberfläche dafür gibt es nicht und
  soll es nicht geben; Seeder und Plugins bleiben der einzige Weg.
- **Prozesse** (PROCESSES.md Frage 7): „Prozesse: verwalten“, „Prozesse: überwachen“ und die Rechte zum Starten werden
  App-Rechte. App-Verantwortliche bekommen sie damit ohne Systemadministration. Wirkungen nach aussen (E-Mail,
  Webhooks, REST-Verbindungen) brauchen eine für die App freigegebene Verbindung (Abschnitt 8).

## 5. Durchsetzung

Drei Stellen je Objektart, wie heute bei Auswertungen und Dokumentvorlagen:

1. **Policy:** Aktionen an einem Datensatz prüfen `AppPermissions::can($user, $recht, $datensatz->app_id)`. Aktionen
   ohne Datensatz (`viewAny`, `create`) verlangen das Recht in mindestens einer App. Ein gemeinsamer Trait
   (Arbeitsname `ChecksAppPermissions`) ersetzt `ChecksResourcePermissions` für Models mit App. Abhängige Objekte
   (Felder, Tabellenregeln, Einschränkungen der Zeilenrechte, Untermenüs, App-Handbuch) erben die App ihres
   Elternobjekts.
2. **Listenabfrage:** `getEloquentQuery()` beschränkt auf die Apps, in denen die Person das Leserecht hat
   (`AppPermissions::appIds($user, $recht)`, verallgemeinert aus `DocumentTemplateResource::appIds()`), Objekte ohne
   App nur mit dem Recht über ein Profil. Die App-Auswahl über der Liste zeigt nur diese Apps; „Alle“ heisst „alle
   meine“. Eine direkt aufgerufene Adresse eines fremden Objekts endet in 404, wie bei den Zeilenrechten.
3. **Speichern:** Die App-Auswahl im Formular bietet nur Apps an, in denen die Person das Recht hat, und ist bei
   genau einer gesperrt. Massgeblich ist die Prüfung auf dem Server gegen die **resultierende** App, auch wenn sie
   abgeleitet wird (Menü aus Gruppe oder Tabelle, Auswertung aus der Grundtabelle, Tabellenverknüpfung aus der
   Quelltabelle, Aufgabe aus der Tabelle). Ein Wechsel der App ist ein Verschieben und verlangt das Recht in **beiden**
   Apps; „In andere App verschieben“ ebenso (heute `apps.manage` ohne App).

Dazu:

- **Navigation:** Einträge der Administration bleiben sichtbar, wenn die Person das Recht in irgendeiner App hat
  (`Menu::visibleFor` unverändert); die Liste dahinter zeigt nur die eigenen Apps.
- **Inaktive Apps** sieht und verwaltet weiterhin nur der Super-Admin; die **Sperre einer App** (Nr. 33) gilt
  unverändert für alle.
- **„Ansicht als Rolle“** wirkt ohne Zutun: `AppPermissions` liest die im Speicher ersetzten Rollen.
- **Assistenten** handeln als die Person (Nr. 56); ihre Befehle prüfen dieselben App-Rechte. Die Rechte
  `custom_tables.assistant`, `reports.assistant` und `documents.assistant` sind App-Rechte.
- **Architekturtest:** Namen von App-Rechten dürfen ausserhalb von `AppPermissions` nicht in `can()`, `@can` oder
  `Gate::` vorkommen (wie die Regel zum Super-Admin, Nr. 9).
- **Inventur:** Jedes Model mit `app_id` steht in `tests/Fixtures/app-scoped-models.json` mit seinem Recht und der
  Herkunft der App (eigene Spalte oder Elternobjekt). Ein Meta-Test verlangt je Eintrag die Sicherheitsfälle: eigene
  App, fremde App, Objekt ohne App, je Liste, Ansehen, Anlegen, Ändern, Löschen, Direktaufruf und manipuliertes
  `app_id` im Formular.
- **Plugin-API** bleibt unverändert. Plugins prüfen ihre eigenen Rechte selbst; ein Helfer „Recht in der App des
  Plugins“ kann später additiv dazukommen.

## 6. Rollen: keine Rechteausweitung

Mit `roles.view`, `roles.create`, `roles.update`, `roles.delete` in einer Rolle der App X:

| Darf | Darf nicht |
|---|---|
| Rollen mit `app_id = X` sehen, anlegen, ändern, kopieren, löschen | Profile sehen, anlegen oder ändern; Rollen anderer Apps |
| App-Rechte und persönliche Rechte vergeben | Systemrechte vergeben (stehen bei einer Rolle mit App nicht im Formular) |
| Datenrechte und Zeilenrechte auf Tabellen von X, „Anzeigen“ auf freigegebenen Tabellen anderer Apps, Menüeinträge von X ausblenden | Datenrechte auf nicht freigegebene Tabellen anderer Apps |
| Rechte von Plugins der App X vergeben | Rechte von Plugins anderer Apps oder ohne App |
| Rolle innerhalb von X kopieren | Rolle zu einem Profil machen (App leeren), in eine fremde App kopieren oder verschieben |

- Das App-Feld des Rollenformulars bietet „keine App“ nur an, wenn die Person `roles.*` über ein Profil hat.
- Wechselt die zentrale Verwaltung ein Profil zu einer Rolle mit App, entfernt das Speichern die Systemrechte, mit
  Warnhinweis wie beim umgekehrten Weg (`Role::removeAppRightsFromProfile()`).
- Geschützt bleiben `super-admin` und die Standardrolle (Nr. 35); die Standardrolle bleibt ein Profil oder eine Rolle
  der zentralen Verwaltung, die Auswahl in den Einstellungen ist ein Systemrecht.
- **Installer und Aktualisieren** übernehmen aus einer App-Definition nur App-Rechte und persönliche Rechte.
  Systemrechte in einer Rolle des Pakets werden verworfen und im Änderungsplan als Hinweis genannt. Das schliesst die
  heutige Lücke (Abschnitt 2).
- Jede Änderung steht wie heute mit auslösender Person im Änderungsprotokoll.

## 7. Mitglieder: Rollen zuweisen

Neues App-Recht **„Rollen: zuweisen“** (`roles.assign`), getrennt von „Rollen: bearbeiten“: Wer zuweist, muss keine
Rechte ändern können, und umgekehrt.

- **Reiter „Mitglieder“** an der Rolle: Personen der Rolle mit Name und E-Mail, „Person hinzufügen“ (Suche unter
  allen aktiven Personen nach Name oder E-Mail), „Entfernen“. Zuweisen lassen sich nur Rollen mit `app_id = X`, nie
  Profile, nie `super-admin`.
- **Übersicht „Personen der App“** (Seite „Apps“ bzw. Rollenliste): wer hat welche Rolle der App. Sie ersetzt für
  App-Administratoren die Benutzerliste, die sie nicht sehen.
- **Benutzerformular** (zentral, `users.update`): Die Rollenauswahl bietet nur Rollen an, die die bearbeitende Person
  zuweisen darf. Die Migration gibt `roles.assign` jedem Profil, das heute `users.update` enthält; für die zentrale
  Verwaltung ändert sich nichts.
- **Neue Konten** legt die zentrale Verwaltung an. Mit SSO entsteht das Konto bei der ersten Anmeldung mit der
  Standardrolle; danach weist der App-Administrator die Rolle zu. Eine SSO-Zuordnung von Gruppen zu Rollen
  (`IdentityProviderRoleMapping`) bleibt zentral.
- Entzieht jemand sich selbst die Rolle, die ihm das Recht gibt, ist das erlaubt (mit Rückfrage); die zentrale
  Verwaltung kann es jederzeit rückgängig machen.
- Zuweisen und Entziehen stehen im Änderungsprotokoll der Person und sind dort für die zentrale Verwaltung sichtbar.

## 8. Was zentral bleibt und warum

| Bereich | Grund |
|---|---|
| Benutzerkonten, Anmeldung, SSO, Sitzungen | ein Konto gilt für alle Apps |
| Einstellungen (ausser Briefpapier je App, heute schon `documents.manage`) | gelten für die Installation |
| **Datenbankverbindungen** | Eine Verbindung öffnet eine ganze fremde Datenbank. Dürfte ein App-Administrator jede Verbindung wählen, käme er an Daten ausserhalb seiner App. Die zentrale Verwaltung **gibt eine Verbindung für Apps frei** (Etappe A6); „Tabelle anbinden“ bietet in App X nur freigegebene Verbindungen an. Bis dahin braucht das Anbinden zusätzlich `database_connections.view`, also ein Profil. Dasselbe gilt später für REST-Verbindungen ([REST_CONNECTIONS.md](REST_CONNECTIONS.md)). |
| Plugins ein- und ausschalten | Code läuft plattformweit, keine Abschottung möglich (APPS.md §3) |
| Systemprotokoll, System-Aufgaben, Vollsicherung | betreffen den Betrieb |
| **Änderungsprotokoll** | Einträge tragen heute keine App und enthalten Werte aller Apps. Je App erst mit Etappe A5 (Spalte `app_id` am Eintrag, Nachtrag für den Bestand); bis dahin Systemrecht. Der **Verlauf am Datensatz** (Nr. 30) folgt schon heute den Datenrechten und ist nicht betroffen. |
| „Ansicht als Rolle“ | heute nur Super-Admin. Für App-Administratoren mit A5: nur Rollen der eigenen App, auf Wunsch mit Person. |
| Schnittstellen | Eine Tabelle freigeben entscheidet die anbietende App (`custom_tables.update` in ihr); nutzen darf sie jede App, wie heute. |

## 9. Umstellung bestehender Installationen

Mit der Migration zu B-107 kamen alle Rollen ausser `super-admin` und `benutzer` in die App „Bestehende Daten“. Eine
typische Rolle „admin“ ist deshalb eine Rolle mit App und enthält Systemrechte.

- **Systemrechte in Rollen mit App:** Die Migration legt je betroffener Rolle ein Profil `<rolle>-system` mit diesen
  Rechten an, weist es denselben Personen zu und entfernt die Systemrechte aus der Rolle. Wirkung für die Personen:
  keine. Die SSO-Zuordnungen auf die Rolle werden um das Profil ergänzt.
- **App-Rechte in Rollen mit App:** gelten nach dem Update nur noch in der App der Rolle. Bei einer App ändert sich
  nichts. Bei mehreren Apps ist das eine **Einengung**; die Migration schreibt die betroffenen Rollen ins
  Systemprotokoll, die Release-Notes nennen es, und wer die bisherige Reichweite will, kopiert die Rolle als Profil
  (übernimmt nur die Funktionsrechte, Nr. 35). Entschieden mit Frage 3.
- **App-Definition `saft-app/1`:** Format unverändert. Rollen einer Definition enthalten nach A2 keine Systemrechte
  mehr; ältere Pakete bleiben einspielbar, ihre Systemrechte werden verworfen.

## 10. Etappen

Jede Etappe engt gegenüber heute ein; kein Zwischenstand ist offener als der vorherige. Den Detailplan macht die
Sitzung der Etappe.

| Etappe | Inhalt | Aufwand |
|---|---|---|
| **A1 App-Grenze im Kern** | `PermissionScopes`, `AppPermissions::appIds()` und Prüfung für Objekte ohne App, Trait für Policies, Listenabfragen und Speichern für Tabellen und Felder, angebundene Tabellen, Menüs, Tabellenverknüpfungen, Aufgaben, Arbeiten, „In andere App verschieben“; Architekturtest, Inventur mit Meta-Test, Sicherheitstests; Migration (Abschnitt 9); Architekturentscheidung; Handbücher | L |
| **A2 Rollen** | Rollenformular (App-Auswahl begrenzt, Systemrechte nur im Profil, Entfernen beim Speichern), Kopieren, Löschen, Installer und Aktualisieren verwerfen Systemrechte, Handbücher | M |
| **A3 Mitglieder** | Recht `roles.assign` (Migration), Reiter „Mitglieder“, „Personen der App“, Rollenauswahl im Benutzerformular, Handbücher | M |
| **A4 Seite „Apps“** | `apps.view`, `apps.manage`, `apps.export`, `apps.upgrade`, `apps.backup` je App, Datenmodell der App, Aktion „Administrator-Rolle anlegen“ (Rolle `<präfix>admin` mit allen App-Rechten) | M |
| **A5 Protokoll und Ansicht als Rolle** | `app_id` am Protokolleintrag (Migration, Nachtrag als Arbeit), Änderungsprotokoll und Widgets „Letzte Änderungen“ und „Aufgaben“ je App, „Ansicht als Rolle“ für Rollen der eigenen App | L |
| **A6 Verbindungen freigeben** | Datenbankverbindungen für Apps freigeben (Migration), Auswahl in „Tabelle anbinden“; Vorlage für REST-Verbindungen | M |

A1 bis A3 sind der Kern und gehören in ein Release (v0.15.0, vor P1a der Prozesse, das seit dem Entscheid vom
05.12.2026 im selben Release folgt); erst mit A3 lässt sich die Verwaltung einer App wirklich abgeben. A4 bis A6 sind je für sich nützlich. Wiederherstellen durch App-Administratoren gehört zu W3
(BACKUP_RESTORE.md), Prozesse zu P1a ff. (PROCESSES.md).

## 11. Architekturentscheidung

**Nr. 60 Eine Rolle wirkt in ihrer App; Systemrechte nur im Profil.** Jedes Recht gehört zu einer von drei Klassen
(App, System, persönlich), festgehalten in `PermissionScopes`. App-Rechte werden nie mit `can()` allein geprüft,
sondern über `AppPermissions` gegen die App des Objekts; eine Rolle mit App gibt sie nur für Objekte ihrer App, ein
Profil für alle Apps und für Objekte ohne App. Systemrechte wirken nur über ein Profil und stehen in keiner Rolle mit
App. Wer Rollen einer App verwaltet, bearbeitet und vergibt nur, was zu dieser App gehört; die Grenze ist die App,
nicht das einzelne Recht. Benutzerkonten bleiben zentral, zugewiesen werden Rollen mit dem App-Recht `roles.assign`.
*Warum:* Verwaltung an die Fachabteilung abgeben, ohne Rechteausweitung; ergänzt Nr. 5 und Nr. 35. *Folge:*
Architekturtest gegen `can('<App-Recht>')`, Inventur `app-scoped-models.json` mit Meta-Test, Migration für
Systemrechte in Rollen mit App, Installer verwirft Systemrechte; Plugin-API unverändert.

Mit Etappe A1 am 05.12.2026 als Nr. 60 in `docs/ARCHITECTURE.de.md` und `docs/ARCHITECTURE.md` angehängt, ergänzt um
die Umsetzung (Trait `ChecksAppPermissions`, `AppPermissions::scope()`, `StoresInPermittedApp` mit `DerivesAppId`).

**Umsetzung A1 (05.12.2026):** wie in Abschnitt 4 und 5, mit diesen Präzisierungen:

- **Inaktive Apps:** Eine Rolle einer inaktiven App gibt keine App-Rechte; über ein Profil sind inaktive Apps
  weiter sichtbar (zentrale Verwaltung).
- **Aufgabenarten ohne App-Bezug** („Datenstände einer Verbindung aktualisieren“) richtet nur ein Profil ein;
  „App sichern“ für alle Apps ebenso.
- **Datenbankverbindung löschen** mit „Anbindungen behalten“ bzw. „mitlöschen“ verlangt das Recht in der App jeder
  betroffenen Tabelle.
- Auswertungen: Liste fremder, nicht geteilter Auswertungen und der Auswertungs-Assistent ebenfalls je App.
- Offene Stellen der späteren Etappen stehen als Ausnahmen im Architekturtest (Rollen: A2, Seite „Apps“: A4) und in
  der Inventur `tests/Fixtures/app-scoped-models.json` (Stand A2/A4).

**Umsetzung A2 (05.12.2026, #171):** wie in Abschnitt 6, mit diesen Präzisierungen:

- **`App\Apps\GrantablePermissions`** entscheidet an einer Stelle, was eine Person einer Rolle geben darf (Formular,
  Prüfung beim Speichern gegen jedes neu angehakte Recht, Kopieren). Rechte von Plugins **ohne App** vergibt in einer
  Rolle mit App nur die zentrale Verwaltung, weil Plugins ihre Rechte plattformweit prüfen.
- **Systemrechte** stehen bei einer Rolle mit App auch für die zentrale Verwaltung nicht im Formular;
  `Role::removeSystemRightsFromAppRole()` entfernt sie beim Speichern (Warnhinweis), `Role::copyAs()` übernimmt sie nicht.
- **Standardrolle:** nicht löschbar und nur mit `roles.update` über ein Profil zu bearbeiten (Entscheid 05.12.2026), weil
  jedes neue Konto sie erhält; ihre Rechte zu ändern hiesse, sie allen zuzuweisen.
- **Installer, Aktualisieren und Export** verwerfen Systemrechte aus Rollen (`PermissionScopes::splitSystem()`), Analyse
  und Änderungsplan nennen sie als Hinweis.
- Die Trennung von Rollen und Profilen in der Oberfläche (eigene Liste „Profile“, gruppierte Auswahl in „Ansicht als
  Rolle“) folgt als B-220 (EdElling/SAFT-XT-planung#173) nach A3.
- Inventur: `Role` auf Stand A1 mit `RoleBoundaryTest`; im Architekturtest bleiben nur die Ausnahmen der Seite „Apps“ (A4).

**Umsetzung A3 (05.12.2026, #172):** wie in Abschnitt 7, mit diesen Präzisierungen:

- **`App\Apps\AssignableRoles`** entscheidet an einer Stelle, welche Rollen eine Person zuweisen und entziehen darf:
  `roles.assign` in der App der Rolle (`AppPermissions::can`), Profile also nur zentral, `super-admin` nur der
  Super-Admin. Geprüft wird auf dem Server jede hinzugefügte und jede entfernte Rolle (403).
- **Migration 116** legt `roles.assign` an und gibt es jedem Profil mit `users.update` und jeder Person, die
  `users.update` direkt hat; Rollen mit App enthalten seit Migration 115 kein `users.update`.
- **Reiter „Mitglieder“** (`MembersRelationManager`) nur an Rollen mit App, sichtbar mit `roles.view`, Ändern mit
  `roles.assign`. „Zuweisen“ braucht zum Öffnen der Rollen zusätzlich „Anzeigen“ (keine Änderung an der Navigation).
  Neue Seite **„Ansehen“** (`ViewRole`, Formular nur lesend) für Personen ohne `roles.update`. „Person hinzufügen“ ist
  eine eigene Aktion statt Filaments AttachAction, deren Auswahl auf PostgreSQL an JSON-Spalten scheitert.
  Super-Admin-Konten ändert nur ein Super-Admin (wie `UserPolicy`). Ein gelber Hinweis erscheint, wenn ein Identity
  Provider mit Rollenabgleich die Rolle zuordnet (Entscheid 05.12.2026).
- **Protokoll** nur an der Person (`logRelationChange('roles', …)` mit auslösender Person), wie im Benutzerformular.
- **„Personen der App“** als Seite der Rollenverwaltung (`/admin/roles/members`, ohne Menüeintrag), erreichbar aus der
  Rollenliste; mit A4 verlinkt die Seite „Apps“ dorthin.
- **Benutzerformular:** Auswahl nur zuweisbarer Rollen; übrige Rollen der Person bleiben erhalten und stehen als Text
  darunter. Die Gliederung in Profile und Rollen kam mit B-220 (EdElling/SAFT-XT-planung#173).
- **Standardrolle:** zuweisbar wie jede Rolle; nur ihre Rechte ändert allein die zentrale Verwaltung (A2).

**Umsetzung B-220 (05.12.2026, #173):** Rollen und Profile in der Oberfläche getrennt (Nr. 35, Nachtrag); Datenmodell
und Rechteprüfung unverändert.

- **Zwei Einträge** unter *Benutzer und Zugriff*: „Rollen“ (`RoleResource`, nur Rollen mit App, Auswahl je App und
  „Alle“ ohne „System“, App im Formular Pflicht) und „Profile“ (`ProfileResource` auf demselben Model, Formular ohne
  App-Auswahl, nur zentrale Verwaltung). Migration 117 legt den Menüeintrag `admin.access.profiles` an; ein Systemmenü
  auf die Liste einer Resource erscheint nur, wenn die Resource den Zugang erlaubt, darum sehen App-Administratoren
  „Profile“ nicht. Alte Links (`/admin/roles?tab=system`, Profil unter `/admin/roles/…`) führen zur Profilseite.
- **Wechsel nur ausdrücklich:** „Als Profil kopieren“ an einer Rolle (nur zentral, `copyAs($name, null)`) und „In
  Rolle einer App umwandeln“ an einem Profil (nur zentral, entfernt Systemrechte, Dialog nennt sie, Protokoll an der
  Rolle). Die Kopie eines Profils bleibt ein Profil.
- **Auswahlen** (Benutzerformular, Standardrolle, SSO-Zuordnung, „Ansicht als Rolle“): Gruppen „Profile“ und „Rollen“,
  Rollen mit der App in Klammern, nach App und Name sortiert (`Role::groupedOptions()`, Entscheid bei der GUI-Abnahme
  05.12.2026 statt einer Gruppe je App).
- **Reiter „Mitglieder“ und „Personen der App“** bleiben bei den Rollen; „Personen der App“ wandert mit A4 auf die Seite
  „Apps“ (Notiz in EdElling/SAFT-XT-planung#13).

## 12. Fragen

Entschieden am 05.12.2026, alle wie vorgeschlagen (die Fragen bleiben zur Nachvollziehbarkeit stehen):

1. **Grenze App statt einzelnes Recht:** Einverstanden, dass ein App-Administrator mit „Rollen“ sich alle Rechte der
   eigenen App geben kann, auch auf alle Daten? **Entschieden:** ja (Abschnitt 3).
2. **Systemrechte nur im Profil:** Einverstanden mit dem strengen Schnitt und der Migration, die bestehende Rollen in
   Rolle und Profil `<rolle>-system` teilt? Alternative: Systemrechte bleiben in Rollen mit App wirksam und sind nur
   für App-Administratoren unsichtbar; dann dürften solche Rollen von ihnen nicht zugewiesen werden, eine zusätzliche
   Regel. **Entschieden:** strenger Schnitt.
3. **App-Rechte bei mehreren Apps:** einengen auf die App der Rolle (mit Hinweis), oder den bisherigen Stand erhalten,
   indem die Migration auch die Verwaltungsrechte in das Profil verschiebt? **Entschieden:** einengen; eine „Rolle der
   App Lager“ soll nach dem Update tun, was ihr Name sagt.
4. **Mitglieder:** Darf ein App-Administrator beim Hinzufügen alle aktiven Personen der Installation nach Name und
   E-Mail durchsuchen? Alternative: nur Treffer bei vollständiger E-Mail-Adresse. **Entschieden:** Suche über alle, es
   ist eine Organisation.
5. **Neue Konten:** bleibt es dabei, dass App-Administratoren keine Konten anlegen (auch nicht „einladen“)?
   **Entschieden:** ja; eine Einladung wäre ein eigenes Thema.
6. **Angebundene Tabellen:** Verbindungen je App freigeben (A6), bis dahin Anbinden nur mit Profil? **Entschieden:** ja.
7. **Änderungsprotokoll je App:** mit `app_id` am Eintrag in A5, bis dahin zentral? Der Nachtrag für den Bestand ist
   bei grossen Protokollen eine längere Arbeit. **Entschieden:** ja, Nachtrag als Arbeit.
8. **„Ansicht als Rolle“ für App-Administratoren:** nur Rollen der eigenen App, mit Person? **Entschieden:** ja, in A5.
9. **Aktualisieren aus einem Paket** als App-Recht, oder zentral wie Installieren? **Entschieden:** App-Recht.
10. **Aktion „Administrator-Rolle anlegen“** in A4? **Entschieden:** ja, sie macht das Einrichten zu einem Klick und
    zeigt, welche Rechte dazugehören.
11. **Release:** A1 bis A3 zusammen in welchem Release? Vorgänger im Plan sind v0.14.0 (dieses Konzept) und der
    Beginn der Prozesse nach v0.15.0; A1 sollte vor P1a liegen, damit „Prozesse: verwalten“ gleich als App-Recht
    entsteht. **Entschieden:** vor P1a, also v0.15.0; A4 bis A6 später. Etappen-Issues entstehen
    mit der Planung des Releases.

## 13. Abgrenzung

- **Mandantenfähigkeit:** getrennte Organisationen mit getrennten Konten sind B-196 (MULTI_TENANCY.md).
- **Rechte auf Feldebene** und **Zeilenrechte für die Verwaltung** (etwa „nur Tabellen mit Präfix …“) gibt es nicht;
  die kleinste Einheit der Verwaltung ist die App.
- **Gewaltenteilung innerhalb einer App** (Gestalten ohne Dateneinsicht, Vier-Augen-Prinzip bei Rollen) ist nur so
  weit möglich, wie die Rechte einzeln vergeben werden; eine erzwungene Trennung ist kein Teil dieses Konzepts.
- **Zentrale Verwaltungsrechte** bleiben mächtig: Wer `users.update` oder `roles.update` über ein Profil hat, kann
  sich alles ausser `super-admin` geben. Das ändert B-187 nicht.
