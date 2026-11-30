# Konzept: Mandantenfähigkeit in SAFT XT

Stand: 30.11.2026 · Status: **Entwurf zur Diskussion** (Ergebnis einer Architekturprüfung, noch nicht geplant) ·
Backlog: B-196 (EdElling/SAFT-XT-planung#137) · Bezug: B-107 (Apps), B-109 (eigene Datenbank je App, #9), B-141
(App-Sicherung), B-023 (REST-API) · Architekturentscheidungen: Vorschlag Nr. 41 (Abschnitt 9)

## 1. Ziel

Eine Installation von SAFT XT bedient **mehrere Mandanten**, die sich **nur den Programmcode teilen, aber keine
Daten**: keine Benutzer, keine Rollen, keine Tabellen, keine Metadaten, kein Änderungsprotokoll, keine Dateien.

- Ein Anbieter betreibt SAFT für mehrere Vereine, Schulen oder Firmen auf einem Server, mit einem Deploy und einem
  Update für alle.
- Eine Organisation trennt Tochtergesellschaften oder Standorte vollständig, auch im Datenschutz.
- Ein Mandant lässt sich einzeln sichern, wiederherstellen, sperren, umziehen und löschen, ohne die anderen zu
  berühren.

**Grundsätze:**

- **Kein geteiltes Datum.** Was zu einem Mandanten gehört, liegt in seinen Datenbanken. Es gibt keine Tabelle, in der
  Zeilen verschiedener Mandanten nebeneinander stehen. Ein Datenleck zwischen Mandanten ist damit kein Problem einer
  vergessenen Abfrage, sondern wäre ein Fehler in der Verbindungsauswahl, den ein Architekturtest prüft.
- **Ein Mandant sieht aus wie eine Einzelinstallation.** Alles, was heute für eine Installation gilt (Apps, Rollen,
  Super-Admin, Plugins, Aufgaben, Arbeiten, Sicherung), gilt unverändert innerhalb eines Mandanten. Eine bestehende
  Einzelinstallation wird zum ersten Mandanten, ohne dass ihre Daten umziehen.
- **Betrieb ohne Sonderausstattung bleibt** (Grundsatz 4): Webspace mit Cron genügt weiterhin; der Cron arbeitet
  die Mandanten nacheinander ab.
- **Apps bleiben die fachliche Klammer** innerhalb eines Mandanten (Nr. 5). Ein Mandant ist keine App und eine App
  kein Mandant; das Review vom 23.11.2026 hält fest, dass das App-Konzept bewusst keine Mandantenfähigkeit ist.

## 2. Begriffe

| Begriff | Bedeutung |
|---|---|
| **Mandant** | eine abgeschlossene Datenwelt: eine Hauptverbindung (Systemtabellen) und ein Namensraum `app_data`, dazu eigene Dateiablage |
| **Verzeichnis** | die einzige mandantenübergreifende Datenbank: Liste der Mandanten mit Kennung, Domain, Zugangsdaten, Status und Migrationsstand; dazu die Konten der Mandantenverwaltung |
| **Mandantenkontext** | der Dienst, der im laufenden Prozess sagt, welcher Mandant aktiv ist, und beim Wechsel Verbindungen und Prozesszustand umschaltet |
| **Mandantenverwaltung** | die Rolle und das Panel oberhalb der Mandanten („Super-Super-Admin“): legt Mandanten an, sperrt, sichert, löscht; sieht keine Fachdaten |
| **Einzelbetrieb** | der heutige Zustand: ein Mandant, kein Verzeichnis; bleibt die Vorgabe |

## 3. Ausgangslage: Was die Architektur mitbringt

Die Prüfung am 30.11.2026 (Stand v0.12.0 in Arbeit) hat ergeben, dass der Code den Weg „Datenbank je Mandant“
weitgehend vorbereitet hat:

- **Ein Zugang zum Namensraum.** `DynamicDataNamespace` liest Verbindung und Namensraum nur aus der Konfiguration
  (`dynamic_data.connection`, `dynamic_data.namespace`). Ein Namensraum je Mandant ist eine Konfigurationsfrage.
- **Laufzeitverbindungen gibt es.** `ConnectionRegistry` legt Verbindungen `ext_<id>` zur Laufzeit an: Konfiguration
  setzen, `DB::purge()`, verschlüsselte Zugangsdaten, Host- und Namensprüfung (`assertSafe`). Dasselbe Muster trägt
  Mandantenverbindungen.
- **Ein Weg je Aufgabe.** Writer, Schema-Dienst, Arbeiten und Aufgaben sind Container-Dienste; ein Mandantenwechsel
  schaltet wenige zentrale Stellen um.
- **Sitzung, Cache und Queue in der Datenbank** (`SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` = `database`):
  mit getrennten Datenbanken automatisch je Mandant getrennt, ohne Schlüsselpräfixe.
- **Sicherung** (`DatabaseBackup`) dumpt genau eine Hauptdatenbank plus `app_data`, also genau einen Mandanten.
- **App-Sicherung und App-Definition** (B-141, `saft-app/1`) erlauben, eine App in einen anderen Mandanten zu
  übertragen, ohne neuen Mechanismus.
- **SSO je Mandant** funktioniert von selbst, weil Identity-Provider und Rollenabgleich in Systemtabellen liegen.

Was fehlt bzw. im Weg steht:

- **Prozesszustand in statischen Registern:** `DynamicRecord::$definitions` (je Tabellenname), `WriteContext`,
  `PluginStates`, `CustomTableLookup` (je Request), der Permission-Registrar von Spatie, `HasAuditLog`. Innerhalb
  eines Requests unkritisch, bei einem Wechsel im selben Prozess (Scheduler-Schleife, Queue-Worker) ein Datenleck.
- **Cron-Befehle laufen gegen eine Datenbank:** `tasks:run-due`, `work:run`, `work:prune`, Sicherung.
- **Dateipfade sind global:** `storage/app/private/work/<uuid>`, Dateifelder (`dynamic_data.files.directory`),
  Briefpapiere, Dokumente, `storage/backups`; viele Stellen rufen `Storage::disk('local')` direkt.
- **Mandant muss vor der Sitzung feststehen**, weil die Sitzung in der Mandantendatenbank liegt.

## 4. Varianten und Entscheid

| Variante | Kern | Bewertung |
|---|---|---|
| **A: Systemtabellen mit Mandantenspalte** | `tenant_id` in allen Systemtabellen, globale Scopes, Spatie `teams`, `app_data` je Mandant als Namensraum | Rund dreissig Base-Models, dazu `activity_log`, Settings, Sitzungen, Benachrichtigungen, `work_items`. Jeder Unique-Index auf `name` wird `(tenant_id, name)`; jede Lesestelle auf Systemtabellen wird Sicherheitsgrenze ohne heutigen Architekturtest. `data.<tabelle>.<aktion>` (Nr. 8) setzt global eindeutige Tabellennamen voraus. Plugins sehen alle Daten, die Plugin-API bekäme eine neue Hauptversion. Einziger Vorteil: mandantenübergreifende Sicht in einer Oberfläche. **Verworfen.** |
| **B: Mandantenpräfix im technischen Tabellennamen** | `m1_kunden`, `m2_kunden` in einem gemeinsamen `app_data` | Trennt nur `app_data`, braucht A dazu. Tabellennamen stecken in App-Definitionen, Formeln, Auswertungen, Rechten und Dateipfaden; eine Definition aus Mandant X liesse sich in Y nur mit Umbenennung installieren. **Verworfen**; ein eigener Namensraum je Mandant leistet dasselbe sauberer. |
| **C: Datenbanken je Mandant, gemeinsamer Code** | je Mandant Hauptverbindung und Namensraum `app_data`, ein Verzeichnis für die Verwaltung | Erfüllt alle fünf Grundsätze: eine Wahrheit je Mandant, kein geteiltes Datum, Trennung auf Datenbankebene, Sicherung je Mandant mit Bordmitteln, Cron genügt. Nutzt `DynamicDataNamespace` und `ConnectionRegistry` unverändert im Muster. **Gewählt.** |

**Datenbankarten:**

| Datenbank | Je Mandant | Bemerkung |
|---|---|---|
| PostgreSQL | zwei Schemas in **einer** Datenbank (`<kennung>` für die Systemtabellen über `search_path`, `<kennung>_app_data`) oder zwei eigene Datenbanken | Schemas genügen einem Datenbankkonto; empfohlen für Hoster mit begrenzter Datenbankzahl |
| MySQL / MariaDB | **zwei Datenbanken** (`<name>_<kennung>`, `<name>_<kennung>_app_data`) | kein Schema-Begriff; die Datenbankzahl des Hosters ist die praktische Grenze (Strato) |

Verschiedene Server je Mandant sind erlaubt (wie heute `DB_APP_DATA_HOST`), eine Datenbankart je Installation
bleibt die Vorgabe; eine andere Datenbankart je Mandant ist technisch möglich, aber kein Ziel (Konformitätstabelle
und Browser-Suite laufen ohnehin auf allen drei).

## 5. Zielbild

### 5.1 Verzeichnis

Eine eigene, kleine Datenbank (Verbindung `landlord`, konfiguriert über `.env`), eigene Migrationsreihe unter
`database/landlord` (eigene Nummernfolge, `MigrationNamingTest` erweitern). Tabellen:

- `tenants`: `id`, `uuid`, `key` (Kennung, Muster wie Tabellennamen), `name`, `domains` (JSON), `main_connection`
  und `app_data_connection` (verschlüsselt, Felder wie `database_connections`), `status` (`active`, `locked`,
  `creating`, `deleting`), `migrated_to` (Nummer der letzten Migration je Reihe), `settings` (JSON: Dateidisk,
  Grenzen), Zeitstempel.
- `landlord_users` mit Zwei-Faktor: die Konten der Mandantenverwaltung, getrennt von den Benutzern der Mandanten.
- `activity_log` des Verzeichnisses: wer welchen Mandanten angelegt, gesperrt, gesichert, gelöscht hat.

**Einzelbetrieb ohne Verzeichnis:** Fehlt die Verbindung `landlord` in der `.env`, verhält sich SAFT wie heute
(ein impliziter Mandant aus `DB_CONNECTION` und `app_data`). Niemand muss Mandanten einführen, um SAFT zu nutzen.

### 5.2 Mandantenkontext

`App\Tenancy\TenantContext` (Container-Singleton):

- `current(): ?Tenant`, `switch(Tenant $tenant): void`, `forget(): void`, `run(Tenant $tenant, Closure $work)`.
- `switch()` setzt die Laravel-Verbindungen `tenant` (Systemtabellen) und `app_data` neu (Konfiguration setzen,
  `DB::purge()`), macht `tenant` zur Standardverbindung, setzt `dynamic_data.namespace`, die Dateidisk und das
  Cache-Präfix (falls doch ein gemeinsamer Cache-Store wie Redis genutzt wird), und ruft `RuntimeState::reset()`.
- `RuntimeState::reset()` leert jeden statischen und je Prozess gehaltenen Zustand: `DynamicRecord::forget()`,
  `WriteContext`, `PluginStates`, `CustomTableLookup`, `CurrentApp`, Permission-Registrar, `HasAuditLog`,
  `AppLocale`-Caches. Ein **Architekturtest** hält die Liste vollständig: jede Klasse mit `static` Zustand oder
  Container-Singleton mit Cache steht in `tests/Fixtures/runtime-state.json` oder meldet sich beim Reset an.
- Aus Sicht der übrigen Anwendung ändert sich nichts: Models haben weiterhin keine feste Verbindung, der Writer
  öffnet weiterhin eine Transaktion je Verbindung, `DynamicDataNamespace` liest weiterhin die Konfiguration.

### 5.3 Auflösung im Request

- Eine Middleware **vor** `StartSession` (in `bootstrap/app.php` an den Anfang der Web-Gruppe, auch für `/livewire`)
  bestimmt den Mandanten aus dem Host (`domains`), optional aus einem Pfadpräfix `/t/<kennung>` für Betrieb ohne
  Wildcard-DNS. Unbekannter Host: Hinweisseite, keine Anmeldung. Gesperrter Mandant: Hinweisseite mit Text der
  Verwaltung.
- Der Filament-Pfad `admin` bleibt; Filaments eigenes Tenancy-Konzept (Tenant-Model in derselben Datenbank) wird
  **nicht** verwendet, weil es Variante A entspricht.
- Signierte URLs, Benachrichtigungs-Links, Download-Links und `APP_URL` müssen den Mandanten enthalten: `url()` wird
  je Mandant auf dessen erste Domain gesetzt (`UrlGenerator::forceRootUrl()`).

### 5.4 Hintergrundarbeit

- `tasks:run-due`, `work:run`, `work:prune`, `files:prune` und die Sicherungsaufgabe bekommen `--tenant=<kennung>`;
  ohne Angabe laufen sie **über alle aktiven Mandanten nacheinander**, mit `TenantContext::run()` je Mandant und
  dem bisherigen Zeitbudget je Mandant (`WORK_SCHEDULER_BUDGET` gilt je Mandant; Gesamtlaufzeit = Budget × Mandanten,
  Hinweis im Sysadmin-Handbuch). Cache-Sperren (`tasks:run:<id>`, `dynamic-schema:<tabelle>`, Sperre je Arbeit)
  liegen im Cache-Store des Mandanten und kollidieren nicht.
- Queue-Jobs (`AdvanceWork`, E-Mail-Versand, Benachrichtigungen) tragen die Mandantenkennung als Eigenschaft; ein
  Job-Middleware stellt den Kontext vor `handle()` her. Die Queue-Tabelle liegt in der Mandantendatenbank, ein
  Queue-Worker je Mandant (`queue:work --tenant=`) oder ein Verzeichnis-Worker, der die Mandanten abfragt.
- `WorkItem`-Ordner und Ergebnisse liegen unter dem Mandantenpfad (5.5).

### 5.5 Dateien

Ein Dienst `TenantStorage` liefert die Disk und das Wurzelverzeichnis des Mandanten (`storage/app/private/tenants/
<kennung>/…` oder eine eigene Disk je Mandant aus `tenants.settings`). Alle heutigen direkten Aufrufe von
`Storage::disk('local')` (Arbeiten, Dateifelder, Briefpapiere, Dokumente, Sicherung, Logos) gehen über diesen
Dienst; ein Architekturtest verbietet den direkten Aufruf ausserhalb des Dienstes. Im Einzelbetrieb bleibt der
Pfad wie heute, damit bestehende Installationen keine Dateien verschieben müssen.

### 5.6 Sicherung und Wiederherstellung

`DatabaseBackup` arbeitet schon mit „eine Hauptdatenbank plus `app_data`“ und wird je Mandant aufgerufen; die
Ablage wechselt in den Mandantenpfad. Die App-Sicherung (B-141) bleibt unverändert innerhalb des Mandanten. Neu: die
Mandantenverwaltung kann eine vollständige Mandantensicherung (Datenbanken plus Dateien) auslösen und einen Mandanten
daraus **in einen neuen Mandanten** wiederherstellen (Kopie für Tests, Umzug auf einen anderen Server).

### 5.7 Personen, Anmeldung, SSO

- Keine geteilten Personen: Wer in zwei Mandanten arbeitet, hat zwei Konten. Eine mandantenübergreifende Anmeldung
  gibt es nur über SSO, wenn beide Mandanten denselben Identity-Provider konfigurieren.
- Super-Admin bleibt die Systemrolle **innerhalb** eines Mandanten (Nr. 9). Die Mandantenverwaltung ist **keine**
  Rolle der Mandanten und hat keinen Zugang zu Fachdaten; sie meldet sich am Verzeichnis an.
- Zwei-Faktor, HIBP, Leerlauf-Abmeldung (B-162) gelten je Mandant wie heute.

### 5.8 Plugins

Plugins laufen je Mandant mit dessen `plugin_states`; ein Plugin kann in Mandant A aktiv und in B ruhend sein.
Die Plugin-API ändert sich **nicht**: `Saft::table()`, Writer, Ereignisse sehen immer nur den aktiven Mandanten. Ein
Plugin, das selbst statischen Zustand hält, muss `RuntimeState` implementieren (neue optionale Schnittstelle in der
API, Nebenversion). Plugin-Migrationen laufen mit `tenants:migrate` je Mandant.

### 5.9 Mandantenverwaltung (Super-Super-Admin)

Eigenes, kleines Filament-Panel `/landlord` auf der Verbindung `landlord`, eigener Guard, Zwei-Faktor Pflicht:

- **Mandant anlegen:** Kennung, Name, Domains, Zugangsdaten oder „auf demselben Server anlegen“ (erzeugt Schemas bzw.
  Datenbanken, wie heute `DynamicDataNamespace::reset()`), dann Migrationen beider Reihen, Seed der Systemrollen und
  Rechte, erster Super-Admin mit Einladungslink. Läuft als **Arbeit** des Verzeichnisses (eigene `work_items` dort).
- **Übersicht:** Status, Migrationsstand gegen die Code-Version, letzte Sicherung, Grösse, Anzahl Benutzer, letzte
  Anmeldung; Warnung bei Mandanten, deren Migrationsstand hinter dem Code liegt.
- **Sperren und Entsperren** mit Hinweistext; gesperrte Mandanten werden vom Cron übersprungen, ausser Sicherung.
- **Sichern, Wiederherstellen in neuen Mandanten, Löschen** (Löschen mit Frist und Sicherung vorher, Nr. 22 „Grenzen
  mit Vorgabe“).
- Artisan-Gegenstücke für Skripte und Deploy: `tenants:list`, `tenants:create`, `tenants:migrate [--tenant=]`,
  `tenants:lock`, `tenants:backup`, `tenants:delete`. Das Deploy-Skript ruft nach dem Code-Update `tenants:migrate`
  statt `migrate`.

### 5.10 Umzug einer Einzelinstallation

Eine bestehende Installation wird Mandant, indem das Verzeichnis angelegt und ein Eintrag mit ihren heutigen
Verbindungsdaten und Domain erzeugt wird (`tenants:adopt`). Daten und Dateien bleiben liegen; nur die Verzeichniswahl
der Dateien wechselt beim nächsten Schreiben (5.5, Pfad des impliziten Mandanten bleibt der heutige).

## 6. Was gleich bleibt

- Apps, Rollen je App, Schnittstellen zwischen Apps, App-Definition und Änderungsplan (Nr. 5, 6).
- Writer, Phasen, Transaktion je Verbindung, Protokoll auf der Hauptverbindung (Nr. 10–13); die „Hauptverbindung“
  ist die des aktiven Mandanten.
- Zeilenrechte (Nr. 37–40), Nummernkreise, Sammeländerung, Arbeiten, Aufgaben: alles innerhalb eines Mandanten.
- Plugin-API-Vertrag bis auf die optionale Schnittstelle `RuntimeState`.
- Einzelbetrieb ohne Verzeichnis bleibt Vorgabe und Testgrundlage.

## 7. Etappen (Vorschlag, nur Richtung)

Detailplan je Etappe in der Sitzung, in der sie umgesetzt wird (AGENTS.md „Nur die nächste Etappe im Detail
planen“). Aufwände grob.

| Etappe | Inhalt | Aufwand |
|---|---|---|
| **M0 Vorarbeiten ohne Mandanten** | `RuntimeState::reset()` mit Architekturtest; `TenantStorage` als einziger Weg zu Dateipfaden mit Architekturtest; Cron-Befehle mit `--connection`/`--tenant`-Vorbereitung; Verbindungsname statt `DB::connection()` ohne Namen. Lohnt sich auch ohne Mandanten (Tests, Queue-Worker). | M |
| **M1 Verzeichnis und Kontext** | Verbindung `landlord`, Migrationsreihe, `Tenant`-Model, `TenantContext`, Middleware vor der Sitzung, `tenants:list/create/migrate/adopt`, `TestDatabaseGuard` für Mandantendatenbanken, Feature-Tests mit zwei Mandanten (Trennung, Wechsel, Reset). | L |
| **M2 Hintergrundarbeit, Dateien, Sicherung je Mandant** | Schleife über Mandanten in `tasks:run-due`, `work:run`, Prune-Aufgaben; Job-Middleware; Mandantenpfad der Dateien; `DatabaseBackup` je Mandant; Sysadmin-Handbuch (Cron-Laufzeit, `.env`). | L |
| **M3 Mandantenverwaltung** | Panel `/landlord` mit Guard und Zwei-Faktor, Anlegen als Arbeit, Übersicht, Sperren, Löschen mit Frist; Handbuchkapitel in DE/EN (Sysadmin) und Admin-Handbuch in vier Sprachen (Hinweis auf gesperrten Mandanten). | L |
| **M4 Kopie und Umzug** | Mandantensicherung inklusive Dateien, Wiederherstellen in neuen Mandanten, Umzug auf anderen Server; Browser-Tests mit zwei Mandanten. | M |

Summe XL. M0 kann vorgezogen werden, weil es die heutige Codebasis auch ohne Mandanten robuster macht.

## 8. Offene Fragen

1. **Domain oder Pfad?** Wildcard-DNS (`<kennung>.saft.example`) ist sauber, braucht aber ein Wildcard-Zertifikat;
   Pfadpräfix `/t/<kennung>` läuft überall, verlangt aber Anpassung aller absoluten URLs und der Livewire-Pfade.
   Vorschlag: Domain als Vorgabe, Pfad als Option für Hoster ohne Wildcard.
2. **Gemeinsame Verbindung je Server oder je Mandant eigenes Datenbankkonto?** Eigenes Konto trennt auch auf
   Datenbankebene (empfohlen für Produktion, wie heute `DB_APP_DATA_*`); ein Konto für alle vereinfacht das Anlegen.
   Vorschlag: beides zulassen, Vorgabe „auf demselben Server mit demselben Konto anlegen“.
3. **Mandantenübergreifende Auswertungen** (Anbieter will Nutzungszahlen über alle Mandanten sehen)? Nur über das
   Verzeichnis mit Kennzahlen, die je Mandant beim Cron-Lauf geschrieben werden, nie über Abfragen auf Fachdaten.
4. **Lizenz und Grenzen je Mandant** (Anzahl Benutzer, Speicher)? Felder in `tenants.settings`, Prüfung beim Anlegen
   von Benutzern und Dateien; Nr. 22 „Grenzen mit Vorgabe statt Verbot“.
5. **KI-Anbieter-Schlüssel je Mandant oder je Installation?** Heute in den Einstellungen (`AppSettings`), also je
   Mandant; ein Fallback aus dem Verzeichnis wäre eine Option für den Anbieter.
6. **Verhältnis zu B-109 „Eigene Datenbank je App“ (#9):** Der Mandant übernimmt die Trennungsaufgabe (getrennte
   Sicherung, Datenschutz, Infrastruktur), die App bleibt Fremdschlüssel-fähig innerhalb des Mandanten. Vorschlag:
   B-109 auf B-196 verweisen und zurückstellen; wer eine App vollständig trennen will, legt einen Mandanten an und
   überträgt die App per Definition und App-Sicherung.

## 9. Vorgeschlagene Architekturentscheidung

**Nr. 41 Mandant = eigene Datenbanken, ein Verzeichnis, kein geteiltes Datum.** Ein Mandant besteht aus einer
Hauptverbindung und einem Namensraum `app_data` samt Dateiablage; die einzige mandantenübergreifende Datenbank ist das
Verzeichnis mit Mandanten und Verwaltungskonten. Es gibt keine Tabelle mit Zeilen mehrerer Mandanten. Der
`TenantContext` ist der einzige Weg, Mandantenverbindungen zu setzen, und setzt dabei den Prozesszustand zurück
(`RuntimeState`); Architekturtests prüfen, dass jede Klasse mit Zustand je Prozess am Reset teilnimmt und dass
Dateipfade nur über `TenantStorage` entstehen. Einzelbetrieb ohne Verzeichnis bleibt die Vorgabe. Filaments
Tenancy-Konzept wird nicht verwendet.

Wird mit der ersten umgesetzten Etappe (M0 oder M1) in `docs/ARCHITECTURE.de.md` und `docs/ARCHITECTURE.md`
angehängt.
