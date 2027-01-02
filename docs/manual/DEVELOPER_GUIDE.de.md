# SAFT XT – Entwicklerhandbuch für Plugins und Kern

[English](DEVELOPER_GUIDE.md) · **Deutsch**

**Stand:** Version 0.1 · **Zielgruppe:** Programmiererinnen und Programmierer, die SAFT um eigene Seiten und Funktionen erweitern oder am Kern arbeiten (Kapitel 19)

**Weitere Handbücher:** [Administratorhandbuch](ADMIN_GUIDE.de.md) · [Systemadministration](SYSADMIN_GUIDE.de.md) · [Installation auf einem Entwickler-Rechner](INSTALL_DEVELOPMENT.de.md)

---

## Inhalt

- [1. Überblick](#1-überblick)
- [2. Eigene Anwendungen auf SAFT entwickeln](#2-eigene-anwendungen-auf-saft-entwickeln)
- [3. Erste Schritte](#3-erste-schritte)
- [4. Aufbau eines Plugins](#4-aufbau-eines-plugins)
- [5. Die Plugin-Klasse](#5-die-plugin-klasse)
- [6. Seiten, Ressourcen und Widgets](#6-seiten-ressourcen-und-widgets)
- [7. Rechte und Menü](#7-rechte-und-menü)
- [8. Übersetzungen, Views und eigene Tabellen](#8-übersetzungen-views-und-eigene-tabellen)
- [9. Auf Daten zugreifen](#9-auf-daten-zugreifen)
- [10. Auf Änderungen reagieren (Ereignisse)](#10-auf-änderungen-reagieren-ereignisse)
- [11. Aktionen in Datenansichten](#11-aktionen-in-datenansichten)
- [12. Formelfunktionen und Prüfregeln](#12-formelfunktionen-und-prüfregeln)
- [13. Installieren, aktualisieren, entfernen](#13-installieren-aktualisieren-entfernen)
- [14. Testen](#14-testen)
- [15. Kontext für externe Entwicklung und KI-Agenten](#15-kontext-für-externe-entwicklung-und-ki-agenten)
- [16. Sicherheit](#16-sicherheit)
- [17. Beispiele: Lager-Umbuchung, Lager-Tafel, CH-Prüfungen und Musikschule-Planung](#17-beispiele-lager-umbuchung-lager-tafel-ch-prüfungen-und-musikschule-planung)
- [18. API-Versionen und Änderungsprotokoll](#18-api-versionen-und-änderungsprotokoll)
- [19. Am Kern entwickeln](#19-am-kern-entwickeln)
- [Anhang A – Schritt-für-Schritt-Anleitungen](#anhang-a--schritt-für-schritt-anleitungen)

---

## 1. Überblick

SAFT deckt die häufigen Aufgaben einer Fachanwendung über Konfiguration ab: Tabellen im Table-Designer, Rechte,
Menüs, Auswertungen, Import und Export. Was darüber hinausgeht – eine spezialisierte Erfassungsmaske, ein Ablauf über
mehrere Tabellen, Geschäftsregeln beim Speichern – kommt als **Plugin** dazu, ohne den Kern von SAFT zu verändern.
Updates von SAFT bleiben dadurch konfliktfrei.

Ein Plugin ist ein gewöhnliches **Composer-Paket** mit einer Plugin-Klasse und einem ServiceProvider. Es kann
mitbringen:

| Was | Wie |
|---|---|
| Seiten, Ressourcen, Widgets | Filament-Klassen unter `src/Pages`, `src/Resources`, `src/Widgets` – werden automatisch gefunden |
| Rechte | in der Plugin-Klasse; SAFT legt sie nach jedem `migrate` an, sie erscheinen in der Rollenverwaltung |
| Menüeinträge | als Vorschläge; die Administration übernimmt sie auf der Seite **Plugins** mit einem Klick |
| Zugriff auf Tabellen des Table-Designers | `Saft::table(…)` – mit Rechten, Prüfregeln und Änderungsprotokoll |
| Geschäftsregeln beim Speichern und Löschen | Listener für Ereignisse; sie können Änderungen ablehnen |
| Knöpfe in Datenansichten | über der Tabelle oder je Zeile |
| Kacheln fürs Dashboard | Widgets unter `src/Widgets`, mit Bezeichnung über `DashboardWidget` |
| Formelfunktionen | zusätzliche Funktionen für berechnete Felder, z. B. `rappen(betrag)` |
| Prüfregeln für Felder | im Table-Designer unter „Weitere Prüfungen“ wählbar, z. B. IBAN |
| Übersetzungen, Views | unter `lang/` und `resources/views/`, im Namensraum der Plugin-id |
| Eigene Tabellen | Migrationen unter `database/migrations/` |
| Arten geplanter Aufgaben | Klassen, die `App\Tasks\TaskType` umsetzen |

**Was zugesichert ist:** Die Programmierschnittstelle für Plugins (Plugin-API) hat eine **eigene Versionsnummer**,
unabhängig von SAFT – derzeit **1.23**. Zugesichert sind die Klassen `App\Plugins\SaftPlugin`,
`App\Plugins\PluginServiceProvider`, `App\Plugins\MenuSuggestion`, alle Klassen unter `App\Plugins\Api` (ausser
`ApiManifest`), die Test-Basis `App\Plugins\Testing\PluginTestCase`, für Arten geplanter Aufgaben
`App\Tasks\TaskType`, `App\Tasks\TaskResult` und `App\Tasks\TaskSkipped`, für Arten von Arbeiten `App\Work\WorkType`,
`App\Work\WorkPlan`, `App\Work\WorkStep`, `App\Work\StepOutcome`, `App\Work\WritesRecords`, `App\Work\CleansUp`,
`App\Work\LongSteps` und `App\Work\DescribesParameters` sowie das Trait
`App\Filament\Concerns\LimitsFormWidth`; von `App\Models\DynamicRecord` (Datensätze) und
`App\Models\User` nur die Klasse als Typ mit ihrem Eloquent-Verhalten. Innerhalb einer API-Major-Version bleibt alles
kompatibel. Alle übrigen Klassen von SAFT sind intern – Plugins verwenden sie nicht (ein Test prüft das). Einzelheiten:
[Kapitel 18](#18-api-versionen-und-änderungsprotokoll).

**Schritt für Schritt:** [Anhang A](#anhang-a--schritt-für-schritt-anleitungen) führt für die häufigsten Aufgaben –
eigene Tabellensicht, eigenes Formular, Widget, Knopf in einer Datenansicht, Listener, Prüfregel, Menüvorschlag,
geplante Aufgabe – von
der leeren Datei bis zum Test, am Beispiel-Plugin *Lager-Tafel*.

## 2. Eigene Anwendungen auf SAFT entwickeln

Eine Fachanwendung auf SAFT entsteht zum grössten Teil durch **Konfiguration**; Programmcode in Form von **Plugins**
braucht es nur für das, was sich nicht konfigurieren lässt. Diese Übersicht zeigt den Weg von der Anforderung bis zum
Betrieb und verweist auf die Kapitel mit den Einzelheiten. Gearbeitet wird in zwei Installationen: im **Testsystem**
wird die Anwendung aufgebaut und erprobt, im **Echtsystem** läuft sie.

1. **Entwicklungs- und Testsystem aufsetzen.** Für Plugins eine Entwicklungsinstallation (Git-Klon mit Dev-Paketen,
   siehe [Installation auf einem Entwickler-Rechner](INSTALL_DEVELOPMENT.de.md)); für die Abnahme durch die Fachabteilung
   ein Testsystem, das wie das spätere Echtsystem eingerichtet ist
   ([Installation auf einem Produktionsserver](INSTALL_PRODUCTION.de.md)).

2. **Tabellengerüst definieren.** Aus der Anforderungsanalyse entstehen die Tabellen im
   [Table-Designer](ADMIN_GUIDE.de.md#4-table-designer): Felder ([Feldtypen](USER_GUIDE.de.md#anhang-a--feldtypen)),
   Verknüpfungen und Detailtabellen, Pflichtfelder und Prüfregeln, Tabellenregeln, berechnete Felder und Vorgaben beim
   Anlegen. Vorhandene Listen lassen sich als Tabelle
   [aus einer Datei importieren](ADMIN_GUIDE.de.md#tabelle-aus-datei-importieren). Bestehende Datenbanken werden nicht
   nachgebaut, sondern angebunden: [Datenbankverbindungen](ADMIN_GUIDE.de.md#9-datenbankverbindungen) und
   [Table-Connector](ADMIN_GUIDE.de.md#10-table-connector).

3. **Rollen, Datenrechte und Menüs einrichten.** Rollen erhalten je Tabelle Datenrechte (anzeigen, anlegen, bearbeiten,
   löschen, exportieren, importieren) und allgemeine Rechte ([Rollen und Rechte](ADMIN_GUIDE.de.md#2-rollen-und-rechte));
   das [Menü](ADMIN_GUIDE.de.md#3-menüs) ordnet die Tabellen und Seiten in Gruppen.

4. **Auswertungen und Dashboard konfigurieren.** Auswertungen entstehen im Auswertungs-Designer
   ([Auswertungen](USER_GUIDE.de.md#49-auswertungen)), über mehrere Tabellen mit
   [Tabellenverknüpfungen](ADMIN_GUIDE.de.md#11-tabellenverknüpfungen); angeheftet erscheinen sie als Kachel auf dem
   [Dashboard](USER_GUIDE.de.md#3-oberfläche-und-dashboard). Für angebundene Tabellen halten
   [Datenstände](ADMIN_GUIDE.de.md#datenstände-für-auswertungen) Auswertungen schnell, aktualisiert durch
   [geplante Aufgaben](ADMIN_GUIDE.de.md#12-geplante-aufgaben). Auch das ist Konfiguration, kein Plugin.

5. **Plugins für das, was Konfiguration nicht abdeckt.** Geschäftsregeln über mehrere Tabellen (Listener), eigene
   Tabellensichten und Erfassungsmasken, Knöpfe in Datenansichten, Kacheln, Prüfregeln, Formelfunktionen und Arten
   geplanter Aufgaben. Einstieg: [Erste Schritte](#3-erste-schritte); jeder Baustein Schritt für Schritt in
   [Anhang A](#anhang-a--schritt-für-schritt-anleitungen). Externe Entwickler und KI-Agenten erhalten Regeln und Schema
   der Installation als [Entwickler-Kontext](#15-kontext-für-externe-entwicklung-und-ki-agenten).

6. **Im Testsystem testen und optimieren.** Mit Beispiel- oder Bestandsdaten
   ([Daten importieren](USER_GUIDE.de.md#48-daten-importieren)) und mit Personen in den späteren Rollen. Plugins
   werden zusätzlich automatisch geprüft: [Tests](#14-testen) auf PostgreSQL, MySQL und MariaDB sowie
   `php artisan saft:plugins --check`.

7. **Echtsystem: Plugins installieren, dann die Konfiguration einspielen.** Die Reihenfolge ist wichtig:
   1. Plugins installieren ([Installieren, aktualisieren, entfernen](#13-installieren-aktualisieren-entfernen),
      [Systemadministration, Kapitel 7](SYSADMIN_GUIDE.de.md#7-plugins)) – mit Sicherung und im Wartungsmodus. Danach
      sind sie eingeschaltet; ihre Rechte gibt es ab jetzt.
   2. Im Testsystem die [App exportieren](ADMIN_GUIDE.de.md#15-apps-fachanwendungen) und im Echtsystem installieren:
      Tabellen, Auswertungen, Menüs, Rollen und Aufgaben der App. Die Vorschau warnt vor fehlenden Plugins; die App
      entsteht deaktiviert und wird nach der Prüfung aktiviert. (Eine schon installierte App aktualisieren folgt in
      einer späteren Version.)
   3. Auf der Seite [Plugins](ADMIN_GUIDE.de.md#14-plugins) prüfen, dass alle *aktiv* sind, und Menüvorschläge
      übernehmen, die nicht schon mit dem Paket kamen.

8. **Echtsystem: einrichten, was nicht im Paket ist.** Datenbankverbindungen mit ihren Zugangsdaten, geplante
   Aufgaben und Globale Einstellungen; [Benutzer](ADMIN_GUIDE.de.md#1-benutzer) anlegen oder Single Sign-On einrichten
   ([Authentifizierung](ADMIN_GUIDE.de.md#5-authentifizierung),
   [Identity Provider](ADMIN_GUIDE.de.md#6-identity-provider-single-sign-on)); Bestandsdaten importieren. Für den
   Betrieb: Scheduler per Cron ([Geplante Aufgaben und Cron](SYSADMIN_GUIDE.de.md#4-geplante-aufgaben-und-cron)) und
   [Sicherungen](INSTALL_PRODUCTION.de.md#8-sicherungen).

9. **Weiterentwickeln.** Änderungen entstehen wieder im Testsystem. Der Konfigurationstransfer spielt **nur Neues** ein:
   Einträge, die es im Echtsystem schon gibt und die abweichen, werden übersprungen. Änderungen an bestehenden
   Tabellen, Auswertungen oder Rollen ziehen Sie im Echtsystem von Hand nach. Plugins werden mit einer neuen Version
   aktualisiert ([Kapitel 13](#13-installieren-aktualisieren-entfernen)); ob sie zu einem neuen SAFT passen, sagt die
   [Plugin-API-Version](#18-api-versionen-und-änderungsprotokoll).

## 3. Erste Schritte

**Voraussetzungen:** eine Entwicklungsinstallation von SAFT (Git-Klon mit `composer install` inklusive Dev-Paketen,
siehe [Installation auf einem Entwickler-Rechner](INSTALL_DEVELOPMENT.de.md)) mit Testdatenbank, dazu Kenntnisse in
Laravel, Filament und Livewire. Dieses Handbuch beschreibt nur, was SAFT dazu beiträgt.

**1. Gerüst erzeugen** – im Hauptverzeichnis von SAFT:

```bash
php artisan saft:make-plugin kunden-portal --label="Kunden-Portal" --vendor=acme --namespace="Acme\KundenPortal"
```

Das legt `plugins/kunden-portal/` an: `composer.json` mit der aktuellen Plugin-API, Plugin-Klasse, ServiceProvider, eine
Startseite mit Recht und Menüvorschlag, Übersetzungen (Deutsch, Englisch), einen Test und eine `README.md`. Ohne
Optionen sind Bezeichnung, Hersteller (`saft`) und Namensraum aus der Kennung abgeleitet.

**2. Installieren und ausprobieren:**

```bash
composer require acme/kunden-portal               # bindet plugins/kunden-portal ein (symbolischer Link)
php artisan saft:plugins                          # legt die Rechte an
```

Danach unter **Administration › Anwendung › Plugins** den Menüvorschlag übernehmen und das Recht *Kunden-Portal verwenden* einer
Rolle geben (Super-Admins haben es ohnehin). Änderungen am Code wirken sofort, ein erneutes `composer require` ist nur
nach Änderungen an der `composer.json` des Plugins nötig.

**3. Testen und prüfen:**

```bash
vendor/bin/phpunit --testsuite Plugins --filter KundenPortalTest
php artisan saft:plugins --check kunden-portal
```

Die Prüfung meldet ungültige Angaben, fehlende Routen und Rechte, nicht erfüllte Abhängigkeiten und Klassen von SAFT, die
nicht zur Plugin-API gehören. Bei Fehlern endet sie mit einem Exit-Code ungleich 0 und eignet sich so auch für die CI
des Plugins.

**4. Eigenes Repository:** Der Ordner `plugins/` ist im Repository von SAFT ignoriert (ausser den Beispiel-Plugins).
Führen Sie das Plugin in einem eigenen Git-Repository:

```bash
cd plugins/kunden-portal && git init && git add . && git commit -m "Erste Fassung"
```

`composer require` trägt das Plugin in die `composer.json` und `composer.lock` von SAFT ein. In Ihrer
Entwicklungsinstallation ist das gewollt – committen Sie diese beiden Änderungen aber nicht ins Repository von SAFT.
Zum Ausliefern siehe [Kapitel 13](#13-installieren-aktualisieren-entfernen).

## 4. Aufbau eines Plugins

```
plugins/lager-umbuchung/
  composer.json
  src/
    LagerUmbuchungPlugin.php            Plugin-Klasse
    LagerUmbuchungServiceProvider.php   meldet das Plugin an
    Pages/Umbuchung.php                 Filament-Seite
  lang/{de,en,fr,it}/umbuchung.php      Übersetzungen
  tests/LagerUmbuchungTest.php          Tests (Testsuite „Plugins“)
  resources/views/                      (optional)
  database/migrations/                  (optional)
```

Die `composer.json` nennt den ServiceProvider (Laravel findet ihn automatisch) und die benötigte Version der Plugin-API:

```json
{
    "name": "saft/lager-umbuchung",
    "description": "Beispiel-Plugin für SAFT: Umbuchung zwischen Lagerorten",
    "type": "library",
    "version": "1.2.0",
    "require": { "php": "^8.4", "filament/filament": "^5.0" },
    "autoload": { "psr-4": { "Saft\\LagerUmbuchung\\": "src/" } },
    "autoload-dev": { "psr-4": { "Saft\\LagerUmbuchung\\Tests\\": "tests/" } },
    "extra": {
        "laravel": { "providers": ["Saft\\LagerUmbuchung\\LagerUmbuchungServiceProvider"] },
        "saft": { "api": "^1.0" }
    }
}
```

- `extra.saft.api` ist eine Composer-Versionsbedingung für die Plugin-API (siehe [Kapitel 18](#18-api-versionen-und-änderungsprotokoll)).
  Die Seite **Plugins** zeigt danach, ob das Plugin zu dieser Installation passt. Nur wenn ein Plugin auf ein Verhalten
  einer bestimmten SAFT-Version angewiesen ist, geben Sie zusätzlich `"requires"` mit der SAFT-Version an.
- `filament/filament` in `require`: Seiten, Ressourcen und Widgets sind Filament-Klassen. Mit der Hauptversion von
  Filament verhindert Composer, dass das Plugin auf einem SAFT mit einer anderen Filament-Hauptversion installiert wird –
  das deckt die Plugin-API nicht ab.
- `version` erscheint auf der Seite **Plugins**; bei Paketen aus einem Git-Repository kommt sie sonst aus dem Tag.
- `autoload-dev` nennt den Namensraum der Tests; SAFT lädt ihn beim Testen (siehe [Kapitel 14](#14-testen)).
- Pakete von SAFT selbst müssen Sie nicht in `require` aufnehmen – das Plugin läuft innerhalb von SAFT. **Andere
  Plugins**, deren Klassen Sie verwenden, gehören dagegen hinein, z. B. `"saft/lager-umbuchung": "^1.3"` im Plugin
  Lager-Tafel. SAFT liest daraus auch, welche Plugins Ihr Plugin braucht: Ist eines davon ausgeschaltet oder ruht es,
  ruht Ihr Plugin mit (siehe [Kapitel 13](#13-installieren-aktualisieren-entfernen)).

Der ServiceProvider besteht aus einer Zeile:

```php
final class LagerUmbuchungServiceProvider extends PluginServiceProvider
{
    protected function plugin(): string
    {
        return LagerUmbuchungPlugin::class;
    }
}
```

## 5. Die Plugin-Klasse

```php
final class LagerUmbuchungPlugin extends SaftPlugin
{
    public const string ID = 'lager-umbuchung';

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('lager-umbuchung::umbuchung.plugin');
    }

    public function permissions(): array
    {
        return ['execute' => __('lager-umbuchung::umbuchung.permission')];
    }

    public function menuSuggestions(): array
    {
        return [new MenuSuggestion(
            route: Umbuchung::ROUTE,
            label: ['de' => 'Umbuchung', 'en' => 'Transfer', 'fr' => 'Transfert', 'it' => 'Trasferimento'],
            icon: 'heroicon-o-arrows-right-left',
            permission: $this->permissionName('execute'),
            group: ['de' => 'Lager (Demo)', 'en' => 'Warehouse (demo)', 'fr' => 'Entrepôt (démo)', 'it' => 'Magazzino (demo)'],
            sortOrder: 30,
            subgroup: ['de' => 'Lager führen', 'en' => 'Warehouse operations', 'fr' => 'Gestion de l’entrepôt', 'it' => 'Gestione del magazzino'],
        )];
    }
}
```

| Methode | Pflicht | Bedeutung |
|---|---|---|
| `id()` | ja | Eindeutige Kennung aus Kleinbuchstaben, Ziffern und Bindestrichen, z. B. `lager-umbuchung`. Präfix für Rechte, Übersetzungen und Views; nach der ersten Installation nicht mehr ändern |
| `label()` | ja | Name in der aktuellen Sprache |
| `description()` | nein | Kurzbeschreibung; ohne Angabe aus der `composer.json` |
| `permissions()` | nein | Aktion => Bezeichnung; der Name des Rechts ist `<id>.<aktion>` (`permissionName('execute')`) |
| `menuSuggestions()` | nein | Liste von `MenuSuggestion`, siehe [Kapitel 7](#7-rechte-und-menü) |
| `taskTypes()` | nein | Klassen zusätzlicher Arten geplanter Aufgaben, siehe [Anhang A.8](#a8-geplante-aufgaben) |
| `workTypes()` | nein | Klassen zusätzlicher Arten von Arbeiten (lange Arbeiten in Schritten, seit API 1.10), siehe [Anhang A.8](#a8-geplante-aufgaben) |
| `requiredTables()` | nein | Tabellen und Felder des Table-Designers, die das Plugin braucht, siehe [Kapitel 9](#9-auf-daten-zugreifen) |
| `recordListeners()` | nein | Listener für Änderungen an Tabellen, siehe [Kapitel 10](#10-auf-änderungen-reagieren-ereignisse) |
| `dataActions()` | nein | Knöpfe in Datenansichten, siehe [Kapitel 11](#11-aktionen-in-datenansichten) |
| `formulaFunctions()` | nein | Formelfunktionen für berechnete Felder, siehe [Kapitel 12](#12-formelfunktionen-und-prüfregeln) |
| `fieldRules()` | nein | Prüfregeln für Felder, siehe [Kapitel 12](#12-formelfunktionen-und-prüfregeln) |
| `manuals()` | nein | Handbücher für Online-Hilfe und Hilfe-Assistent, siehe [Anhang A.9](#a9-handbuch-mitliefern) |
| `register(Panel)` | nein | Standard: Seiten, Ressourcen und Widgets aus den Unterordnern; überschreiben Sie die Methode nur für Sonderfälle und rufen Sie dann `parent::register($panel)` auf |

## 6. Seiten, Ressourcen und Widgets

Seiten, Ressourcen und Widgets sind gewöhnliche Filament-Klassen (Filament 5). Drei Regeln gelten für Plugins:

1. **Adresse mit der id beginnen**, damit sie mit SAFT und anderen Plugins nicht kollidiert:
   `protected static ?string $slug = 'lager-umbuchung';` (Route `filament.admin.pages.lager-umbuchung`) bzw.
   `lager-umbuchung/umbuchungen` für weitere Seiten.
2. **Nicht selbst in die Navigation eintragen:** `protected static bool $shouldRegisterNavigation = false;`. Das Menü von
   SAFT kommt aus der Datenbank; Ihre Seite gelangt über einen Menüvorschlag dorthin.
3. **Zugriff prüfen:** `canAccess()` fragt das Recht des Plugins ab, z. B.
   `auth()->user()?->can('lager-umbuchung.execute') ?? false`. Prüfen Sie Rechte zusätzlich in jeder Aktion, die etwas
   ändert – Livewire-Aufrufe lassen sich auch ohne die Oberfläche auslösen.

Für Formularseiten gibt es das Trait `App\Filament\Concerns\LimitsFormWidth` (1280 px, linksbündig, wie die
Formulare von SAFT). Meldungen zeigen Sie mit `Filament\Notifications\Notification` an.

**Abmelden nach Inaktivität:** Livewire-Anfragen zählen nur als Bedienung, wenn ihnen im Browser ein Klick, eine Taste,
Scrollen oder eine Berührung vorausging (SAFT setzt dann den Header `X-Saft-Activity`). `wire:poll` und `->poll()` in
einem Plugin halten eine Sitzung deshalb nicht am Leben, und es ist nichts weiter zu tun. Eigene `fetch`-Aufrufe ausserhalb
von Livewire zählen dagegen immer als Bedienung; lösen Sie sie nicht selbsttätig in kurzen Abständen aus.

Eigene Views gestalten Sie mit Filament-Komponenten und einem `<style>`-Block: Tailwind-Klassen aus Views eines Plugins
sind im CSS von SAFT nicht enthalten. Schritt für Schritt: eigene Tabellensicht in
[Anhang A.1](#a1-eigene-tabellensicht), eigenes Formular mit Drag and Drop in [Anhang A.2](#a2-eigenes-bearbeiten-formular).

### Widgets

Ein Widget unter `src/Widgets` erscheint als Kachel auf dem **Dashboard** – neben den Kacheln von SAFT, verschieb- und
ausblendbar. Damit die Kachel beim Anpassen des Dashboards eine Bezeichnung hat, setzt das Widget
`App\Plugins\Api\DashboardWidget` um:

```php
final class MinimumStockWidget extends StatsOverviewWidget implements DashboardWidget
{
    protected int|string|array $columnSpan = 1;   // halbe Breite; 'full' = breiter Bereich unten

    public static function dashboardLabel(): string
    {
        return __('lager-umbuchung::umbuchung.widget.label');
    }

    public static function canView(): bool
    {
        return auth()->user()?->can('lager-umbuchung.execute') ?? false;
    }

    protected function getStats(): array { /* Daten über Saft::table(…) */ }
}
```

- **Wer die Kachel sieht**, entscheidet `canView()`: das Recht des Plugins, bei Bedarf die Datenrechte
  (`Saft::table('…')->can('view')`) und ob die nötigen Tabellen da sind. Lesen Sie Daten mit Rechteprüfung.
- **Breite:** `$columnSpan = 1` für eine Spalte, `'full'` für den breiten Bereich.
- **Nur auf einer eigenen Seite statt auf dem Dashboard:** `protected static bool $isDiscovered = false;` im Widget
  und auf der Seite `getHeaderWidgets()` bzw. `getFooterWidgets()`.
- Schritt für Schritt mit einem Diagramm: [Anhang A.3](#a3-widget).


## 7. Rechte und Menü

**Rechte** heissen `<id>.<aktion>`. SAFT legt sie nach jedem `php artisan migrate` und mit `php artisan saft:plugins`
an und löscht sie nie automatisch. In der Rollenverwaltung erscheinen sie als „<Name des Plugins>: <Bezeichnung>“.
Rollen erhalten sie dort wie jedes andere Recht; der Super-Admin hat sie automatisch.

**Apps (B-107):** Gehört das Plugin zu einer App (alle Tabellen aus `requiredTables()` in einer App), bietet die
Rollenverwaltung seine Rechte nur Rollen dieser App an; Rollen anderer Apps sehen vorhandene Rechte nur noch zum
Entfernen. Ist die App **deaktiviert**, gelten Datenrechte auf ihre Tabellen nur noch für den Super-Admin
(`->can()` liefert sonst `false`), und geplante Aufgaben der App werden übersprungen. Eine App, deren Tabellen ein
installiertes Plugin braucht, lässt sich nicht entfernen – zuerst das Plugin deinstallieren.

**Rechte enden an der App (B-187, ARCHITECTURE Nr. 60):** SAFT ordnet jedes Recht einer Klasse zu
(`App\Apps\PermissionScopes`: App, System, persönlich); Rechte von Plugins sind App-Rechte. Die eigenen
Verwaltungsrechte von SAFT (Table-Designer, Menüs, Aufgaben …) prüft der Kern über `AppPermissions` gegen die App des
Objekts, sodass eine Rolle der App *Lager* nur dort wirkt. Für Plugins ändert sich nichts: Die Plugin-API bleibt gleich,
Sie prüfen Ihre Rechte weiter mit `$user->can('<id>.<aktion>')`; weil die Rollenverwaltung sie nur Rollen der App des
Plugins anbietet, wirken sie dort. Systemrechte (z. B. `users.*`, `settings.*`) wirken nur über ein Profil. Was eine
Person einer Rolle geben darf, entscheidet `App\Apps\GrantablePermissions` (Rollenformular, Speichern, Kopieren): Wer
Rollen einer App verwaltet, vergibt Rechte von Plugins dieser App, Rechte von Plugins ohne App nur die zentrale
Verwaltung. Installer und Aktualisieren verwerfen Systemrechte in Rollen eines App-Pakets. Wer wem welche Rolle
zuweisen darf, entscheidet `App\Apps\AssignableRoles` (App-Recht `roles.assign` in der App der Rolle; Reiter
„Mitglieder“ der Rolle, Benutzerformular); die Plugin-API ändert sich dadurch nicht. Rollen und Profile haben getrennte
Seiten (`RoleResource` nur Rollen mit App, `ProfileResource` Rollen ohne App, B-220) auf demselben Model und mit
derselben Rechteprüfung; Auswahlen von Rollen gliedern sie mit `Role::groupedOptions()` in „Profile“ und „Rollen“. Ein
Systemmenü auf die Liste einer Resource erscheint nur, wenn die Resource den Zugang erlaubt (`canAccess()`). Neue
Resourcen und Seiten erscheinen lokal erst nach `php artisan filament:cache-components`, wenn
`bootstrap/cache/filament` existiert.

Brauchen Sie zusätzlich **Datenrechte** auf Tabellen des Table-Designers (z. B. „Bestände: bearbeiten“), prüfen Sie diese
in Ihrem Code (siehe [Kapitel 9](#9-auf-daten-zugreifen)) und nennen Sie sie in der Beschreibung des Plugins,
damit die Administration sie mit vergibt.

**Menüvorschläge** (`App\Plugins\MenuSuggestion`):

| Parameter | Bedeutung |
|---|---|
| `route` | Name der Route der Seite |
| `label` | Bezeichnung je Sprache (`['de' => …, 'en' => …]`); jede Sprache ist zulässig, angezeigt wird über die Rückfallkette |
| `icon` | Heroicon, z. B. `heroicon-o-arrows-right-left` |
| `permission` | Recht, das den Eintrag sichtbar macht (vollständiger Name) |
| `group` | Menügruppe je Sprache; gefunden über eine übereinstimmende Bezeichnung in irgendeiner Sprache (Systemgruppen wie „Daten“ über ihren mitgelieferten Text), sonst neu angelegt; `null` = oberste Ebene |
| `sortOrder` | Reihenfolge innerhalb der Gruppe bzw. des Untermenüs |
| `subgroup` | Untermenü innerhalb der Gruppe je Sprache (seit API 1.7), z. B. „Lager führen“; gefunden wie die Gruppe, sonst neu angelegt; `null` = direkt in der Gruppe |
| `groupKey` | Kennung einer Systemgruppe (seit API 1.14), z. B. `admin`: gefunden unabhängig von Sprache und Umbenennung; gibt es sie nicht, gilt `group`, ohne `group` die oberste Ebene |
| `subgroupKey` | Kennung des Untermenüs innerhalb der Gruppe (seit API 1.14), z. B. `admin.operations`; sonst gilt `subgroup` |

Übernommen werden die Vorschläge erst, wenn die Administration auf der Seite **Plugins** „Menüeinträge anlegen“
wählt. Danach sind es gewöhnliche Menüeinträge, die sich verschieben und umbenennen lassen. Schritt für Schritt:
[Anhang A.7](#a7-menüvorschläge).

## 8. Übersetzungen, Views und eigene Tabellen

- **Übersetzungen** liegen unter `lang/<sprache>/<datei>.php` und heissen `__('<id>::<datei>.<schlüssel>')`. Liefern
  Sie Deutsch und Englisch; Französisch und Italienisch fallen sonst auf Englisch zurück. Deutsche Texte in Schweizer
  Rechtschreibung (Doppel-s statt Eszett), wie im Rest von SAFT.
- **Weitere Sprachen vorbereiten:** Es gelten die Leitplanken in
  [Architekturentscheidung Nr. 36](../ARCHITECTURE.de.md#10-entscheidungen) (*Folge*). Für Plugins heisst das: die
  aktuelle Sprache über `app()->getLocale()`, die Sprachen der Installation über `Saft::locales()` (aktive Sprachen),
  `Saft::defaultLocale()` und `Saft::localeChain($sprache)` (Rückfallkette; seit API 1.14) statt `AppLocale` (nicht
  Teil der API) und statt einer eigenen Sprachliste; `Manual::LANGUAGES` ist veraltet. Texte je Sprache, die die API
  verlangt (`MenuSuggestion`, `Manual`), in allen übersetzten Sprachen angeben; weitere Sprachen sind zulässig und
  bleiben gespeichert, auch wenn die Installation sie nicht anbietet.
- **Views** unter `resources/views/` heissen `view('<id>::<name>')`.
- **Nachfragen** vor dem Löschen, Abbrechen oder Verwerfen stellen Sie als Filament-Aktion mit
  `requiresConfirmation()` (`modalHeading` als Ja/Nein-Frage „Soll … werden?“, Folge in `modalDescription`). Die Knöpfe
  **Ja** und **Nein** setzt SAFT selbst; geben Sie ihnen keine eigene Beschriftung. Hat der Dialog Eingaben, eine Auswahl
  oder eine Vorschau, ist er keine Frage: Überschrift ohne Fragezeichen und mit `modalSubmitActionLabel()` ein Knopf, der
  die Tat nennt; daneben steht „Abbrechen“. Nie `wire:confirm` verwenden: Das Fenster
  des Browsers zeigt die Adresse des Servers und Knöpfe in der Sprache des Browsers. Eine Livewire-Komponente
  ausserhalb einer Filament-Seite braucht dafür `HasActions`/`HasSchemas` und `<x-filament-actions::modals />` in der
  View. Der Architekturtest prüft auch die Views der Plugins
  ([Architekturentscheidung Nr. 68](../ARCHITECTURE.de.md#10-entscheidungen)).
- **Eigene Tabellen** legen Sie mit Migrationen unter `database/migrations/` an; sie laufen mit `php artisan migrate`.
  Es gelten die Regeln von SAFT:
  - Kein dialektspezifisches SQL – nur Schema-Builder, Eloquent und Query Builder (SAFT läuft auf PostgreSQL, MySQL
    und MariaDB).
  - Models nach dem Base-Model-Muster: Schema-Definition in `src/Models/Base/`, Logik in `src/Models/`.
  - Jedes geschäftsrelevante Model protokolliert Änderungen mit `Spatie\Activitylog\Traits\LogsActivity` und
    `logOnlyDirty()`; die Person, die etwas ändert, wird automatisch als Verursacher eingetragen.
  - Tabellennamen mit einem Präfix aus der id, z. B. `lager_umbuchung_…`.

## 9. Auf Daten zugreifen

Tabellen aus dem Table-Designer haben kein festes Model. Plugins greifen über `App\Plugins\Api\Saft` darauf zu:

```php
use App\Plugins\Api\Saft;

$bestaende = Saft::table('lager_bestaende');                    // InvalidArgumentException, wenn es sie nicht gibt
$bestaende->query()->where('artikel_id', $id)->get();           // Eloquent-Abfrage (ohne Papierkorb)
$bestaende->find($id);
$bewegung = Saft::table('lager_bewegungen')->create(['artikel_id' => $id, 'art' => 'Eingang', 'menge' => 5]);
Saft::table('lager_bewegungen')->update($bewegung, ['menge' => 4]);
Saft::table('lager_bewegungen')->delete($bewegung);

Saft::transaction(function (): void { /* mehrere Änderungen: alles oder nichts */ });
```

| Methode | Bedeutung |
|---|---|
| `Saft::hasTable($name)` | Gibt es die Tabelle? Prüfen Sie das, bevor Sie eine Seite anzeigen, und zeigen Sie sonst einen Hinweis |
| `Saft::table($name)` | Tabelle des Table-Designers (lesend auch angebundene Tabellen) |
| `->label()`, `->name()`, `->fieldNames()` | Bezeichnung, interner Name, technische Namen der aktiven Felder |
| `->isPersonal()` | als personenbezogen gekennzeichnet (Table-Designer, seit API 1.17, siehe Kapitel 9 „Befehle“) |
| `->query()`, `->find($id)` | Lesen; Datensätze im Papierkorb sind ausgenommen |
| `->create($werte)`, `->update($datensatz, $werte)`, `->delete($datensatz)` | Schreiben; `$datensatz` als Model oder Schlüssel |
| `->version($datensatz)`, `->update($datensatz, $werte, $version)` | Optimistische Sperre (seit API 1.10): `version()` beim Lesen merken (z. B. versteckt im Formular Ihrer Seite) und bei `update()` mitgeben. Hat jemand den Datensatz inzwischen geändert, wirft SAFT `StaleRecordException` (`changedBy`, `changedAt`, `currentVersion`) und speichert nichts; mit `currentVersion` lässt sich bewusst überschreiben. Ohne `$version` prüft SAFT nichts |
| `->validate($werte, $vorhanden)` | Prüfen ohne zu speichern |
| `->can('update')`, `->authorize('update')` | Datenrechte der angemeldeten Person (`view`, `create`, `update`, `delete`, `export`, `import`) |
| `->formFields(only: [...], except: [...])` | Formularfelder aus dem Table-Designer für eigene Masken |
| `->files($datensatz, 'feld')`, `->attachFile($datensatz, 'feld', $datei, $name)`, `->detachFile($datensatz, 'feld', $id)` | Dateien eines Felds vom Typ „Datei“ lesen, anhängen und entfernen (seit API 1.8, siehe unten) |
| `->url($datensatz)` | Adresse der Datenansicht, mit dem Datensatz ausgewählt (ohne `$datensatz`: die Tabelle) – für Links aus eigenen Seiten; die Rechte prüft die Datenansicht (seit API 1.9) |
| `->withoutAuthorization()` | Kopie ohne Rechteprüfung und ohne Zeilenrechte (alle Datensätze lesen, jeden schreiben), für Hintergrundarbeit und Fachlogik, die den ganzen Bestand braucht (seit API 1.13, siehe unten) |
| `Saft::transaction(fn …)` | Mehrere Änderungen als Einheit. Jede einzelne Änderung (`create`, `update`, `delete`) ist für sich schon eine Transaktion über Datensatz, Summen in Master-Datensätzen, Dateien und Protokoll (seit API 1.10) |
| `Saft::startWork($art, $parameter)` | Eine [Arbeit](#a8-geplante-aufgaben) starten (seit API 1.10), als angemeldete Person in ihrer aktuellen App; liefert die Adresse der Arbeit mit Fortschritt |
| `Saft::afterCommit($callback)` | Wirkung nach aussen (E-Mail, Aufruf eines Dienstes) erst nach dem Commit des laufenden Schreibvorgangs (seit API 1.10) – aus einem `RecordSaved`-Listener oder innerhalb von `Saft::transaction()`; nach einem Rollback läuft sie nicht, ohne Schreibvorgang sofort |
| `Saft::notify($person, $meldung)` | Benachrichtigung in die Glocke (siehe unten) |
| `Saft::command($befehl, $eingabe, trial: false)` | einen Befehl des Befehlskatalogs ausführen, als die angemeldete Person; liefert die Ausgabe als Array (seit API 1.15, Probelauf und schreibende Befehle seit 1.16, siehe unten) |

**Rechte:** Jede Methode prüft die Datenrechte der angemeldeten Person und wirft sonst eine
`Illuminate\Auth\Access\AuthorizationException`, die SAFT als Meldung anzeigt. Ohne angemeldete Person (Konsole,
geplante Aufgabe) oder für bewusst systemseitige Buchungen schalten Sie die Prüfung mit `withoutAuthorization()` ab –
nur dort, wo es fachlich gewollt ist.

**Zeilenrechte (API 1.13, ab v0.12.0):** Darf eine Rolle in einer Tabelle nur bestimmte Datensätze sehen, liefern
`query()`, `find()` und das Auflösen eines Schlüssels in `update()`, `delete()`, `version()` und den Dateimethoden nur
diese Datensätze, solange eine Person angemeldet ist und die Tabelle sehen darf; ein nicht sichtbarer Schlüssel ist
„nicht gefunden“. Dasselbe gilt für direkte Abfragen auf `DynamicRecord`, etwa in einem Listener. Ohne angemeldete
Person (Konsole, Aufgaben) wird nicht gefiltert. **`withoutAuthorization()` schaltet auch die Zeilenrechte ab** und
liest alle Datensätze – für Fachlogik, die den ganzen Bestand braucht (Bestand prüfen, Nummer sperren, Konflikte
suchen). Das Risiko ist umgekehrt wie bei den Datenrechten: Ein vergessenes `withoutAuthorization()` ergibt kein Leck,
aber ein **stillschweigend falsches Ergebnis** statt einer Meldung – der Listener einer Person mit eingeschränkter
Rolle sieht nur einen Teil und rechnet damit. Darum schreibt SAFT einen Hinweis ins Systemprotokoll (`notice`,
`row_access.listener_filtered` mit Plugin und Tabelle, einmal je Request, Plugin und Tabelle), sobald ein Listener
gefiltert auf eine Tabelle liest, die für die Person eingeschränkt ist. Prüfen Sie diese Hinweise nach dem Einrichten
von Einschränkungen und begründen Sie jedes `withoutAuthorization()` im Kommentar; die Beispiel-Plugins zeigen das
(`LockArticleNumber`, `StockLedger`, `School`).

**Schreiben mit Zeilenrechten (ab v0.12.0, Z3a):** `create()`, `update()`, `delete()` und die Dateimethoden prüfen wie
die Oberfläche, ob die Person den Datensatz bearbeiten bzw. löschen darf (gespeicherter Stand), ob der neue Stand ihre
Bedingung weiter erfüllt und ob geänderte Verknüpfungen auf sichtbare Datensätze zeigen; sonst eine
`BusinessRuleException` mit `errorCode` `row_access.denied`, `row_access.left_view` bzw. `row_access.target_hidden`,
und der Schreibvorgang samt Transaktion rollt zurück. Ein Listener, der im Namen der Person einen anderen Datensatz
nachführt (Bestand, Zähler), schreibt darum mit `withoutAuthorization()` – sonst scheitert das Speichern der Person an
einer Tabelle, die sie gar nicht bearbeitet. Direktes `$record->save()` im eigenen Code wird ebenso geprüft, solange
eine Person angemeldet ist.

**Prüfregeln:** `create` und `update` prüfen dieselben Regeln wie die Erfassung in SAFT: Pflichtfelder, Länge,
Minimum und Maximum, E-Mail und URL, eindeutige Werte, gültige Werte von Auswahllisten, vorhandene verknüpfte
Datensätze und die Regeln der Tabelle. Verstösse werfen eine `Illuminate\Validation\ValidationException` mit Meldungen
je Feldname („Menge: Wert ist kleiner als 0.“). Eine Möglichkeit, die Regeln zu umgehen, gibt es bewusst nicht: Muss ein
Plugin Werte schreiben, die die Regeln verbieten, sind die Regeln im Table-Designer anzupassen. Unbekannte und
berechnete Felder werden abgewiesen.

**Werte:** Felder vom Typ URL erwarten eine vollständige Adresse mit `https://` oder `http://`, Verknüpfungen den
Schlüssel des verknüpften Datensatzes, Auswahllisten den gespeicherten Wert (nicht die Bezeichnung), Datum und Zeit
einen Text wie `2026-11-15` bzw. `2026-11-15 10:30:00` oder ein Datumsobjekt. Berechnete Felder, fortlaufende Nummern
und „Übernehmen aus“ setzt SAFT selbst; alle Änderungen landen im Änderungsprotokoll. **Benutzer-Felder** (Typ `user`,
B-020) erwarten die Benutzer-ID als Ganzzahl (`$user->id`); in der Datenbank ist das eine Spalte `bigint` mit Index,
ohne Fremdschlüssel, weil `users` auf der Hauptverbindung liegt und die Daten in `app_data`. Ist am Feld „Mit der
anlegenden Person vorbelegen“ (Option `prefill_me`) eingeschaltet und das Feld beim Anlegen leer, setzt der Schreibweg
(`WritePhases`, nach „Übernehmen aus“, vor `RecordSaving`) die angemeldete Person ein – auch bei `create()` aus einem
Plugin; ohne angemeldete Person bleibt es leer. Wer Typen mit `match` auswertet, braucht einen Zweig für `'user'`; die
Plugin-API ändert sich dadurch nicht. `create()` und `update()` prüfen einen geänderten Wert: Es muss ein vorhandener
Benutzer sein, sonst gibt es einen Prüffehler. Die Rolle der App wird nicht verlangt, und ein unveränderter Wert eines
inzwischen gelöschten Benutzers bleibt gültig.

**Angebundene Tabellen** (Table-Connector) sind über die Schnittstelle nur lesbar.

**Benötigte Tabellen und Felder angeben:** Spalten heissen wie die technischen Namen im Table-Designer – benennt die
Administration ein Feld um oder löscht es, funktioniert das Plugin nicht mehr. Geben Sie deshalb in der Plugin-Klasse
an, was es braucht:

```php
public function requiredTables(): array
{
    return [
        'lager_bestaende' => ['artikel_id', 'lagerort_id', 'menge'],
        'lager_orte' => ['bezeichnung'],
    ];
}
```

- Solange das Plugin installiert ist, lassen sich diese Tabellen und Felder im Table-Designer nicht löschen,
  deaktivieren oder umbenennen, und der Typ der Felder ist fest. Die Feldliste zeigt sie mit einem Puzzle-Symbol.
- Fehlt etwas oder ist es deaktiviert (z. B. weil das Plugin vor der Lager-Demo installiert wurde), **ruht** das Plugin:
  Seine Listener und Datenaktionen wirken nicht, und die Seite **Plugins** warnt mit einer Liste dessen, was fehlt.
- Ihre Seiten prüfen das mit `$plugin->missingDependencies()` (Liste lesbarer Meldungen, leer = alles da) und zeigen
  sonst einen Hinweis statt eines Fehlers. Die Liste nennt auch Plugins aus `require`, die ausgeschaltet sind oder
  ruhen („Plugin Lager-Umbuchung ist ausgeschaltet“).
- Geben Sie nur an, ohne was das Plugin nicht arbeiten kann. Optionale Felder (im Beispiel *Mindestbestand*) prüfen Sie
  beim Zugriff selbst – fehlen sie, entfällt nur die jeweilige Funktion.

**Formularfelder für eigene Masken:** `formFields()` liefert Filament-Felder mit Bezeichnung, Prüfregeln,
Auswahllisten und Verknüpfungsauswahl, wie sie der Table-Designer festlegt. Der Name jedes Felds ist der technische
Name, die Felder lassen sich wie andere Filament-Felder anpassen:

```php
...array_map(fn ($feld) => $feld->columnSpanFull(), Saft::table('lager_bewegungen')->formFields(only: ['bemerkung'])),
```

Fehler der Schnittstelle zeigen Sie in Masken als Meldung an, denn die Feldnamen müssen nicht zu Ihrem Formular passen:
`catch (ValidationException $e) { Notification::make()->danger()->body(implode("\n", Arr::flatten($e->errors())))->send(); }`.

**Dateien aus Dateifeldern** (seit API 1.8): `files()` liefert die Dateien eines Felds als `StoredFile` (Kennung,
Name, Typ, Grösse, `contents()`, `stream()`, `url()`). `attachFile()` hängt eine Datei an – als Pfad auf dem Server oder
als hochgeladene Datei – und prüft dabei wie das Formular Dateiart (nach Inhalt), Höchstgrösse und Anzahl; Verstösse
kommen als `ValidationException`. `detachFile()` entfernt eine Datei und löscht sie. Beide Methoden brauchen das Recht
**Ändern** und stehen im Änderungsprotokoll. Über `create()` und `update()` lassen sich Dateifelder nicht setzen:

```php
$tabelle = Saft::table('lager_lieferanten');
$datei = $tabelle->attachFile($lieferant, 'vertrag', storage_path('app/import/vertrag-17.pdf'), 'Rahmenvertrag.pdf');
foreach ($tabelle->files($lieferant, 'vertrag') as $vorhanden) {
    $inhalt = $vorhanden->contents();
}
$tabelle->detachFile($lieferant, 'vertrag', $datei->id);
```

**Benachrichtigungen in die Glocke** verschicken Sie mit `Saft::notify($person, Notification::make()->…)`. Filaments
eigenes `sendToDatabase()` stellt sie in eine Warteschlange, die ohne Queue-Worker nie abgearbeitet wird. Links von
Aktionen, die auf SAFT selbst zeigen (z. B. `Lagerspiegel::getUrl()`), speichert `Saft::notify()` als Pfad; so gelten
sie für die Adresse, unter der SAFT geöffnet ist, auch wenn die Meldung in einer Aufgabe ohne Browser entsteht und
`APP_URL` nicht stimmt ([ARCHITECTURE Nr. 64](../ARCHITECTURE.de.md#10-entscheidungen)). Fremde Adressen bleiben.

**Befehle** (seit API 1.15): `Saft::command($befehl, $eingabe)` führt einen Befehl des Befehlskatalogs aus, den auch
Prozesse und der Assistent verwenden ([ARCHITECTURE Nr. 47](../ARCHITECTURE.de.md#10-entscheidungen)). Er läuft als die
angemeldete Person in ihrer aktuellen App, mit ihren Tabellen- und Zeilenrechten, und liefert die vollständige Ausgabe.
Eine Menge von Datensätzen bestimmt `where`, eine Formelbedingung im Kontext „Auswahl“ (wie ein Sprunglink `?where=`).
Lesende Befehle:

| Befehl | Eingabe | Ausgabe |
|---|---|---|
| `record.count` | `table`, `where` | `table`, `reads`, `count` (genau oder `null`), `at_most`, `exact`, `class`, `notes` |
| `record.search` | `table`, `where`, `sort` (`[['field' => …, 'direction' => 'asc'\|'desc']]`), `limit` (Vorgabe 50, höchstens 200), `fields` | `table`, `reads`, `rows` (Schlüssel `id` und Feldwerte), `count`, `total`, `at_most`, `class`, `notes` |
| `record.get` | `table`, `id`, `fields` | `found`, `record` |
| `record.statistics` | `table`, `where`, `fields` (1–20) | `table`, `reads`, `count`; je Feld `filled`, `distinct`, bei Zahl und Datum `min`/`max`, bei Zahlen `sum`/`avg`, bei Auswahlfeldern `distribution` |

```php
$offen = Saft::command('record.count', ['table' => 'rechnungen', 'where' => "status = 'offen' and faellig_am < today()"]);
if ($offen['exact']) {
    $text = $offen['count'].' offene Rechnungen';
}
$liste = Saft::command('record.search', ['table' => 'rechnungen', 'where' => "status = 'offen'", 'sort' => [['field' => 'faellig_am']], 'limit' => 10]);
```

Lässt sich ein Teil der Bedingung nicht in der Datenbank filtern (Klasse `mixed` oder `php`, Gründe in `notes`), rechnet
PHP nach; mehr als `APP_DATA_BULK_MAX` Kandidaten prüft es nicht, dann ist `count` bzw. `total` gleich `null` und
`at_most` die Obergrenze. `record.statistics` nimmt nur Bedingungen, die sich ganz in der Datenbank filtern lassen.

Schreibende Befehle (seit API 1.16) schreiben über den RecordWriter mit Herkunft `plugin`, mit allen Prüfregeln der
Tabelle und den Rechten und Zeilenrechten der Person:

| Befehl | Eingabe | Ausgabe |
|---|---|---|
| `record.create` | `table`, `values` (Feldname => Wert, wie gespeichert) | `table`, `id` |
| `record.update` | `table`, `id`, `values`, optional `version` (optimistische Sperre) | `table`, `id`, `changed` |
| `record.delete` | `table`, `id`, optional `version` | `table`, `id` |
| `record.restore` | `table`, `id` | `table`, `id`, `changed` |
| `record.update_where` (seit 1.18) | `table`, `where` (Bedingung wie bei `record.search`, Pflicht), `values` (feste Werte) | `table`, `count`, `changed`, `records` |
| `document.generate` (seit 1.18) | `template` (Name der Vorlage in der aktuellen App), `id` (Datensatz der Grundtabelle), optional `store` | `template`, `table`, `id`, `name`, `stored` |
| `notify` | `to` (`starter`, `role`, `users`), `title`, `text` (Text oder Sprache => Text) | `recipients`, `sent` |

`record.update_where` schreibt höchstens `PROCESS_SET_MAX` Datensätze (Vorgabe 200); trifft die Bedingung mehr, schreibt
er nichts (`commands.set_too_many`). `document.generate` braucht *Dokumente: erzeugen* und für `store` das Recht zu
bearbeiten; das Dokument selbst gibt der Befehl nicht zurück, nur seinen Namen.

Mit `trial: true` läuft ein Probelauf: Schreibende Befehle schreiben wirklich und rollen zurück (alle Prüfungen und
Plugin-Ereignisse laufen), `notify` zählt nur die Empfängerinnen. Mitteilungen gehen erst nach dem Commit hinaus.

```php
$probe = Saft::command('record.update', ['table' => 'rechnungen', 'id' => 7, 'values' => ['mahnstufe' => 1]], trial: true);
Saft::command('notify', ['to' => ['role' => 'Buchhaltung'], 'title' => ['de' => 'Mahnlauf fertig', 'en' => 'Dunning run done']]);
```

Befehle für Läufe (seit API 1.19) sprechen eine Instanz über ihre Kennung (UUID) an; wer sie nicht sehen bzw. steuern
darf, bekommt dieselbe Antwort wie bei einer unbekannten (`commands.unknown_instance`):

| Befehl | Eingabe | Ausgabe |
|---|---|---|
| `process.status` | `instance` | `table`, `status`, `hits`, `processed`, `failed`, `skipped`, `errors` (je Fehler `code`, `field`, `count`; nie Werte oder Meldungen) |
| `process.pause` | `instance` | `status` – hält eine laufende Instanz vor dem nächsten Treffer an (Recht wie Abbrechen); ist sie nicht am Laufen, `processes.not_running` |

E-Mails (seit API 1.20): `mail` schickt eine E-Mail an Personen und Adressen; die angemeldete Person braucht das
App-Recht *E-Mails: versenden* (`mail.send`). `document.generate` mit `send: true` schickt das Dokument an die Adresse
der Vorlage (Recht *Dokumente: versenden*). Versandt wird nach dem Commit, im Probelauf nicht; die Ausgabe nennt nur
die Zahl der Empfänger (`recipients`, `sent`), nie Adressen. Keine gültige Adresse: `commands.mail_no_address`;
in Regeln, Läufen und Prozessen entfällt eine E-Mail ohne Empfänger stattdessen (Nr. 115).

```php
Saft::command('mail', ['to' => ['role' => 'Buchhaltung', 'addresses' => ['revision@example.ch']],
    'subject' => ['de' => 'Mahnlauf fertig', 'en' => 'Dunning run done'], 'text' => 'Siehe SAFT.']);
```

Dateien und Auswertungen (seit API 1.21): `file.attach` hängt die Dateien eines Dateifelds eines anderen Datensatzes
der App an (`from`, kopiert, wahlweise nur mit `name`; `replace` ersetzt), `file.detach` löst hochgeladene Dateien
(alle oder mit `name`; erzeugte Belege bleiben, Ausgabe `detached`, `kept`); beide mit den Rechten von
`record.update`. `report.run` führt eine Auswertung aus, die die Person sieht und ausführen darf, genannt über ihren
stabilen Schlüssel (`uuid`); die Ausgabe hat `columns` mit Datenstufe, `rows`, `count` und `truncated`. Eine Datei
(`file`) und Anhänge an `mail` gibt es nur in einem Lauf oder Prozess. Fehler: `commands.unknown_report`,
`commands.not_a_file_field`, `commands.file_field_full`.

```php
Saft::command('file.attach', ['table' => 'rechnungen', 'id' => $rechnung, 'field' => 'beleg',
    'from' => ['table' => 'vertraege', 'id' => $vertrag, 'field' => 'dokument']]);
$bericht = Saft::command('report.run', ['report' => $uuid, 'limit' => 100]);
```

Arbeiten starten (seit API 1.22): `export.start` legt einen Export einer Tabelle als Arbeit an (`table`, `where` als
Formel, `fields`, `format` `xlsx` oder `csv`; die Datei erscheint unter *Arbeiten*), `import.start` einen Import aus
dem Dateifeld eines Datensatzes der App (`table`, `from: {table, id, field, name?}`; die Prüfregeln laufen) und
`work.start` eine Arbeit einer Art mit `DescribesParameters` (`type`, `params` nach ihrem Schema). Alle drei mit den
Rechten wie von Hand; die Arbeit beginnt nach dem Commit. Die Ausgabe nennt `work` (UUID), `status`, `count` und
`file`; gewartet wird nicht. Fehler: `commands.export_too_large`, `commands.import_file_ambiguous`,
`commands.work_not_startable`, `commands.work_params`; fehlende Freigabe in den Stammdaten oder fehlende Rechte sind
ein Rechtefehler.

```php
Saft::command('export.start', ['table' => 'bestellungen', 'where' => "status = 'offen'", 'format' => 'xlsx']);
Saft::command('work.start', ['type' => 'lager_tafel_inventory_count', 'params' => ['location' => 'A']]);
```

Auswertungen und Menüeinträge (seit API 1.23): `report.create` legt eine Auswertung der aktuellen App an, als Kopie
(`from`, Schlüssel einer Auswertung) oder mit ganzem Aufbau (`definition` wie im Editor), dazu `name`, `description`
und `shared`; Recht *Auswertungen: anlegen* und Lesen der Grundtabelle. `report.update` ändert `name`,
`description`, `shared` oder `definition`, `report.delete` löscht, beide nach den Rechten an der Auswertung;
`report.delete` lehnt mit `commands.report_in_use` ab, solange ein Menüeintrag oder ein aktiver Lauf bzw. Prozess die
Auswertung braucht. `menu.create` legt einen Menüeintrag der App an (`label` als Text oder je Sprache, `report` oder
`table` als Ziel, ohne Ziel eine Gruppe, `parent`, `icon`, `position`), `menu.update` ändert ihn (`menu`, Schlüssel);
Rechte *Menüs: anlegen* bzw. *bearbeiten*. Ausgabe der Schlüssel (`report` bzw. `menu`). Die Befehle haben die Wirkung
`structure`; Ändern und Löschen lassen sich nicht zurücknehmen.

```php
$copy = Saft::command('report.create', ['from' => $reportKey, 'name' => 'Offene Bestellungen Lager A', 'shared' => true]);
Saft::command('menu.create', ['label' => ['de' => 'Lager A', 'en' => 'Warehouse A'], 'report' => $copy['report']]);
```

Fehler: unbekannter Befehl `InvalidArgumentException`, fehlendes Recht `AuthorizationException`, sonst
`BusinessRuleException` mit Code (`commands.invalid_input`, `commands.invalid_selection`, `commands.unknown_table`,
`commands.unknown_field`, `commands.selection_not_translatable`, `commands.record_not_found`, `commands.no_trash`,
`commands.unknown_role`); eine verletzte Prüfregel ist eine `App\Commands\FieldRuleException` mit Code
`commands.invalid_value` bzw. `commands.field_not_writable` und dem Feldnamen in `$field`. Eigene Befehle aus Plugins
sind vorgesehen, aber noch nicht möglich.

## 10. Auf Änderungen reagieren (Ereignisse)

Bei jeder Änderung an einem Datensatz einer Tabelle des Table-Designers – über die Datenansicht, den Import, die
Schnittstelle oder eine geplante Aufgabe – löst SAFT Ereignisse aus (`App\Plugins\Api\Events`):

| Ereignis | Wann | Typische Verwendung |
|---|---|---|
| `RecordSaving` | vor dem Speichern, nach den Vorgaben (fortlaufend, Übernehmen aus, anlegende Person, Nummernkreise ohne Bedingung) und den Regeln der App, **vor** den berechneten Feldern und Nummernkreisen mit „Vergeben, wenn“ | Werte ergänzen oder korrigieren, Änderung ablehnen |
| `RecordSaved` | nach dem Speichern, nach den Summen in Master-Datensätzen und dem Nachführen der Datensätze, die Felder dieses Datensatzes in Formeln lesen (`verknüpfung.feld`, B-166; bis 500 sofort, je Datensatz ebenfalls mit `RecordSaved`, darüber als Arbeit ohne Ereignisse) | Folgebuchungen in anderen Tabellen, Benachrichtigungen |
| `RecordDeleting` | vor dem Löschen (auch in den Papierkorb) | Löschen ablehnen |
| `RecordDeleted` | nach dem Löschen | Folgebuchungen zurücknehmen |

**Regeln der App** (Automatisierung › Regeln, ARCHITECTURE Nr. 78) laufen vor `RecordSaving` bzw. `RecordDeleting`:
Ihr Listener sieht Werte, die eine Regel gesetzt hat, und kann trotzdem ablehnen. Lehnt eine Regel ab, erreicht die
Änderung Ihren Listener nicht. Schreibt Ihr Plugin über `RecordWriter`, laufen die Regeln ebenfalls; mit
`WriteOptions::withoutRules()` schalten Sie sie für einen Schreibvorgang ab, etwa beim Übernehmen von Altdaten.
Setzt eine Regel vor dem Speichern ein Pflichtfeld beim Anlegen, prüft SAFT das Pflichtfeld erst nach den Regeln
(Nr. 80): `RecordChecker::hasDefault()` und `check()` sehen das Feld dann als vorbelegt an, und bleibt es leer, lehnt der
Writer mit `BusinessRuleException` und Code `rules.required` ab. Ohne Regeln (`withoutRules()`, beim Import das Argument
`rules: false` der Arbeit `record_import`) gilt das Pflichtfeld wie gewohnt.
**Regeln nach dem Speichern** (Nr. 79) laufen nach den Summen und vor `RecordSaved` bzw. `RecordDeleted`, in derselben
Transaktion: Ihr Listener sieht Datensätze, die eine Regel angelegt oder geändert hat, und deren Schreibvorgänge lösen
ihrerseits Ihre Ereignisse aus. Solche Schreibvorgänge tragen `WriteOptions::$source` (Definition, Schlüssel, Version der
Regel) und die Herkunft `process`; im Protokoll steht die Regel unter `properties.rule`.

**App wiederhergestellt** (seit API 1.12): Stellt der Super-Admin die Daten einer App aus einer App-Sicherung wieder her,
schreibt SAFT am Schreibweg vorbei, ohne Phasen (ARCHITECTURE Nr. 34): keines der vier Ereignisse, keine Vorgaben, keine
Prüfregeln. Danach, nach dem Commit, folgt einmal `AppDataRestored` mit `$app` (uuid), `$backup` (Name der Sicherung)
und `$tables` (interne Namen). Plugins mit eigenen Zwischenspeichern oder Folgedaten zu Datensätzen gleichen sie dort ab;
anmelden wie jeden Laravel-Listener (`Event::listen(AppDataRestored::class, …)` im `PluginServiceProvider`).

Ein Plugin meldet seine Listener in der Plugin-Klasse an; sie laufen nur für die genannte Tabelle:

```php
public function recordListeners(): array
{
    return [
        new RecordListener('lager_bewegungen', RecordSaving::class, PruefeBestand::class),   // Klasse mit __invoke
        new RecordListener('lager_bestaende', RecordSaved::class, fn (RecordSaved $e) => …),  // oder Closure
    ];
}
```

Im Ereignis stehen `$event->table` (interner Name), `$event->record` (der Datensatz), `$event->value('feld')`,
`$event->previous('feld')` (Wert vor der Änderung) und bei `RecordSaving`/`RecordSaved` `$event->creating()` (neu
angelegt oder geändert).

- **Werte setzen** in `RecordSaving`: `$event->record->setAttribute('menge', -abs($menge))`. Berechnete Felder sehen den
  neuen Wert.
- **Nummernkreise** (Feldtyp „Nummernkreis“): SAFT vergibt die Nummer beim Anlegen vor `RecordSaving`; der Listener
  sieht sie also schon, darf sie aber weder setzen noch ändern – sonst wird das Speichern abgelehnt. Ebenso lehnt
  `DataTable::create()` eine mitgegebene Nummer ab (Code `dynamic.number_given`) und `update()` die Änderung einer
  vergebenen (`dynamic.number_immutable`); lassen Sie das Feld einfach weg. Nur der Datenimport und Seeder dürfen
  Nummern mitbringen. Leere Nummern bestehender Datensätze füllt allein die Arbeit „Leere Nummern vergeben“
  (`number_backfill`, Herkunft `WriteOptions::NUMBERING` ohne Plugin-Ereignisse); ihre Protokolleinträge tragen die
  Laufkennung `run`. Hat das Feld eine Bedingung **„Vergeben, wenn“** (Option `assign_when`), vergibt SAFT die Nummer
  erst **nach** `RecordSaving` beim ersten Speichern, bei dem die Bedingung zutrifft – auch bei `update()`. Die
  Bedingung sieht also Werte, die Ihr Listener setzt (z. B. einen Status); die Nummer selbst sieht der Listener erst in
  `RecordSaved`. Mit einer **Gruppe** (Optionen `group_field`, `group_codes`) zählt SAFT je Kurzzeichen der Wahl im
  Gruppenfeld zum Zeitpunkt der Vergabe; fehlt der Wert des Gruppenfelds, lehnt der Schreibweg mit
  `dynamic.number_group_missing` ab.
- **Ablehnen** in `RecordSaving` oder `RecordDeleting`: `throw new RecordRejected('Meldung für die Anzeige');`. SAFT
  speichert nichts und zeigt „Aktion nicht möglich“ mit Ihrer Meldung an; beim Import erscheint sie als Fehler der
  Zeile, und der ganze Import wird nicht ausgeführt.
- **Sammeländerung** (Arbeit `bulk_records`, Herkunft `WriteOptions::BULK`, Laufkennung `run` = `bulk:<uuid>`): Ihr
  Listener sieht jeden ausgewählten Datensatz wie beim Bearbeiten, und zwar **zweimal**: zuerst in der Prüfphase, die
  wirklich speichert und danach zurückrollt (`RecordWriter::trial()`), dann beim eigentlichen Schreiben. Ein
  `RecordRejected` in der Prüfphase verhindert die ganze Sammeländerung, nichts wird geändert. Wirkungen nach aussen
  (E-Mail, Webhook, Dateien ausserhalb der Datenbank) melden Sie deshalb mit `Saft::afterCommit()` an; in der
  Prüfphase verfallen sie. Scheitert die Schreibphase, schreibt SAFT die alten Werte **ohne** Plugin-Ereignisse
  zurück. Ob eine Änderung aus einer Sammeländerung kommt, steht im Protokolleintrag (`via: bulk`). Bei den Arten
  *rechnen*, *ersetzen* und *Formel* rechnet SAFT den neuen Wert je Datensatz (`App\DynamicData\Bulk\BulkChange::resolve()`)
  vor Ihrem Listener; er sieht ihn wie einen eingegebenen Wert. Datensätze ohne Wert bzw. ohne Treffer speichert SAFT
  gar nicht, Ihr Listener sieht sie also nicht.
- **Rückgängig einer Sammeländerung** (S3): Jede erfolgreiche Sammelaktion legt einen Kopf in `bulk_changes` an
  (Kennung, Person, Art und Angaben je Feld, geänderte Schlüssel; `App\Models\BulkChange`). Die Rücknahme ist wieder
  eine Arbeit `bulk_records` (Parameter `undo_of`) mit eigener Kennung `bulk:<uuid>` und Herkunft `bulk`. Ihr Listener
  sieht sie wie ein gewöhnliches Ändern, auch in der Prüfphase, und ein `RecordRejected` lässt nur diesen Datensatz
  stehen (er wird gemeldet), nicht die ganze Rücknahme. Die alten Werte liest `App\DynamicData\Bulk\BulkUndo` aus dem
  Änderungsprotokoll. Seit 0.8.1 stehen dort in `attribute_changes` **Rohwerte** wie in der Datenbank, alt und neu in
  derselben Form (Datum `2026-09-01`, Datum/Uhrzeit in der Zeitzone der Anwendung, Dezimalzahlen als Text); ältere
  Einträge haben neue Datumswerte in UTC (`…Z`). Werte vergleicht `App\DynamicData\Write\LoggedValue`.
- **Rückgängig einer einzelnen Änderung** (B-173): Im Verlauf eines Datensatzes lässt sich ein Eintrag „geändert“ je
  Feld zurücknehmen (`App\DynamicData\History\HistoryUndo`). Das ist ein gewöhnliches Bearbeiten mit Herkunft `ui`
  und der Version beim Öffnen; Ihr Listener sieht es wie jedes Ändern, und `RecordRejected` verhindert es. Im
  Protokolleintrag steht zusätzlich `reverts` mit der Kennung des zurückgenommenen Eintrags
  (`WriteOptions::reverting()`, intern; nicht Teil der Plugin-API). Summen im Master übernehmen den Vermerk nicht.
- **Folgeänderungen** in `RecordSaved` und `RecordDeleted` schreiben Sie über `Saft::table(…)`. Sie laufen immer in
  derselben Transaktion wie die auslösende Änderung (seit API 1.10, Datensatz, Summen, Dateien und Protokoll): Wirft ein
  Listener dort eine Ausnahme, wird auch die auslösende Änderung zurückgerollt. Lösen Sie selbst Ereignisse aus, achten
  Sie auf Endlosschleifen.
- **Demo-Daten:** Beim Einspielen der Demo-Daten (`db:seed --class=…DemoSeeder`) sind die Ereignisse für Plugins
  ausgeschaltet – Ihre Regeln wirken dort nicht.
- **Löschen verknüpfter Datensätze** lehnt SAFT selbst ab, solange Datensätze anderer Tabellen darauf verweisen –
  dafür braucht es keinen Listener.
- Auf der Seite **Plugins** sieht die Administration, an welchen Tabellen ein Plugin mithört.
- Schritt für Schritt, mit Werte setzen und Ablehnen: [Anhang A.5](#a5-listener).

## 11. Aktionen in Datenansichten

Knöpfe in der Datenansicht einer Tabelle (auch in Detailtabellen) meldet die Plugin-Klasse an:

```php
public function dataActions(): array
{
    return [
        new DataAction('lager_bestaende', DataAction::RECORD, fn (DataTable $table): Action => Action::make('lagerUmbuchung')
            ->label('Umbuchen')
            ->icon('heroicon-o-arrows-right-left')
            ->iconButton()
            ->visible(fn (): bool => Umbuchung::canAccess())
            ->disabled(fn (DynamicRecord $record): bool => (int) $record->getAttribute('menge') <= 0)
            ->url(fn (DynamicRecord $record): string => Umbuchung::getUrl(['artikel' => $record->getAttribute('artikel_id')]))),
    ];
}
```

- `DataAction::TABLE` setzt den Knopf über die Tabelle (neben „Neu“ und „Export“), `DataAction::RECORD` in jede Zeile
  (neben „Details“); dort erhalten Closures den Datensatz als `$record`.
- Die Aktion ist eine gewöhnliche Filament-Aktion: mit `url()` öffnet sie eine Seite, mit `action()` und `schema()` ein
  Dialogfenster. Prüfen Sie Sichtbarkeit und Rechte in der Aktion selbst.
- Zeilen ohne eigenen Schlüssel (z. B. Views) erhalten keine Zeilenaktionen.
- Schritt für Schritt: [Anhang A.4](#a4-aktion-in-einer-bestehenden-tabellensicht).

**Sammelaktionen** (seit API 1.11): `DataAction::BULK` setzt eine Aktion für die ausgewählten Datensätze in die Leiste
über der Tabelle (neben „Ändern …“). Sie muss eine `Filament\Actions\BulkAction` sein; ihre Closures erhalten die
ausgewählten Datensätze als `$records` (bzw. über `$action->getSelectedRecords()`), geschnitten mit Filter und Suche.
Beispiel aus „Musikschule: Planung“:

```php
new DataAction(School::COURSES, DataAction::BULK, fn (DataTable $table): BulkAction => BulkAction::make('musikschuleLektionenSelected')
    ->label('Lektionen erzeugen')
    ->visible(fn (): bool => LessonAction::allowed())
    ->schema([/* Von, Bis, Ferien überspringen, Vorschau */])
    ->action(function (Collection $records, array $data): void {
        app(LessonGenerator::class)->run($records->modelKeys(), $data['von'], $data['bis']);
    })),
```

- SAFT übernimmt den Rahmen: nur bei Tabellen mit einfachem Schlüssel; ausgeblendet, sobald der Papierkorb-Filter
  gesetzt ist (es sind also nie gelöschte Datensätze dabei); die Obergrenze `APP_DATA_BULK_MAX` wird vor der Ausführung
  geprüft; danach wird die Auswahl aufgehoben. Eigene `hidden()`- und `before()`-Hooks bleiben erhalten. Eine andere
  Aktion als `BulkAction` wird mit Plugin-Namen ins Fehlerprotokoll geschrieben und nicht angezeigt.
- Rechte prüft die Aktion selbst (`visible()`, z. B. ein eigenes Plugin-Recht). Der Schalter „Sammeländerung erlauben“
  der Tabelle gilt nur für „Ändern …“, nicht für Plugin-Aktionen.
- **Im Request oder als Arbeit:** Kleine Mengen (bis einige hundert Datensätze, ohne Wirkungen nach aussen) erledigt die
  Aktion im Request, am besten in `Saft::transaction()` (ganz oder gar nicht). Fachvorgänge über viele Datensätze –
  Rechnungen anlegen, Dokumente erzeugen, E-Mails senden – baut man als eigene **Arbeit** (`SaftPlugin::workTypes()`, siehe
  [Anhang A.8](#a8-geplante-aufgaben)) und startet sie mit `Saft::startWork()` und den Schlüsseln als Parameter; die Aktion leitet auf
  die zurückgegebene Adresse weiter. So lassen sie sich später auch aus Läufen der Regel-Engine starten. E-Mails und
  Webhooks immer über `Saft::afterCommit()`.
- **Keine Rücknahme durch SAFT:** Plugin-Sammelaktionen schreiben mit der Herkunft `plugin`, ohne Kennung `run`, und
  erscheinen nicht unter „Letzte Sammeländerungen“. Ein allgemeines Laufprotokoll mit Rücknahme (auch angelegter
  Datensätze) entsteht mit der Regel-Engine; bis dahin bietet ein Plugin, das es braucht, eine eigene Gegenaktion an.
- Sammelaktionen erscheinen auch in Detailtabellen der Tabelle.

## 12. Formelfunktionen und Prüfregeln

Zwei Bausteine erweitern den Table-Designer, ohne dass Ihr Plugin eine eigene Seite braucht.

**Formelfunktionen** für berechnete Felder liefert `formulaFunctions()`:

```php
public function formulaFunctions(): array
{
    return [new FormulaFunction(
        name: 'rappen',
        minArguments: 1,
        maxArguments: 1,
        evaluate: static fn (array $args): string => SwissChecks::roundToFiveRappen($args[0]),
        description: __('ch-pruefungen::pruefungen.functions.rappen'),   // Erklärung im Formeleditor
    )];
}
```

- Formeln rechnen mit Dezimalzahlen: Argumente und Ergebnis sind **Zahlen als Text** („12.35“); rechnen Sie exakt
  (`bcmath`), nicht mit `float`. `null` als Ergebnis bedeutet leer. Ist ein Argument leer, wird die Funktion nicht
  aufgerufen – das Ergebnis ist leer.
- **Semantik:** Was Leer, Rundung, Vergleiche und Kontexte bedeuten, legt die [Spezifikation der
  Formelsprache](../concept/FORMULA_SPEC.md) fest; sie nennt auch die reservierten Namen künftiger Funktionen, die ein
  Plugin nicht belegen darf.
- **Datum:** Plugin-Funktionen bekommen nur Zahlen. Die eingebauten Datumsfunktionen `days_between`, `add_days`,
  `today` und `now` (B-184, B-167) sind reserviert und rechnen in PHP (`Evaluator`) und in SQL (`ReportExpression`).
  `today()` und `now()` kommen immer aus PHP in der Zeitzone der Anwendung, nie aus der Datenbank (ARCHITECTURE
  Nr. 42): Ein neuer Abfrage-Dialekt liefert `QueryDialect::dateLiteral()`, `dateTimeLiteral()`, `daysBetween()` und
  `addDays()` und muss die Datumsfälle in `formula-conformance.json` bestehen, auch die mit Ergebnis Datum (`type`).
- **Sortieren (B-242, ARCHITECTURE Nr. 73):** Leere Werte stehen auf- wie absteigend am Ende. Auswertungen und Listen
  sortieren über `QueryDialect::orderByEmptyLast($query, $spalte, $richtung)` (PostgreSQL `NULLS LAST`, MySQL/MariaDB
  `spalte IS NULL` davor); die Spalte darf ein Alias der Ausgabe sein. Neue Sortierstellen nutzen dieselbe Methode.
- **Werte der Kind-Datensätze (B-239, ARCHITECTURE Nr. 74):** Ein Feld mit `child` (Verknüpfungsfeld der Kind-Tabelle
  auf die Grundtabelle, `path` dann ab der Kind-Tabelle) wird je Spalte eine korrelierte Unterabfrage in `ReportQuery`
  mit Papierkorb und `RowFilter::apply()` der Kind-Tabelle. Ein neuer Abfrage-Dialekt liefert
  `QueryDialect::listAggregate($wert, $ordnung)` (Werte als Text, getrennt durch `LIST_SEPARATOR` U+001F, leere weg,
  PostgreSQL `string_agg`, MySQL/MariaDB `GROUP_CONCAT` mit erhöhtem `group_concat_max_len`) und `listParts()` für die
  Anzeigefelder eines Verknüpfungsfelds (`PART_SEPARATOR` U+001E). Getrennt, formatiert, ohne Wiederholung und auf
  `reports.list_values` gekappt wird in `ReportResult`. Im Editor heisst die Referenz `~<child>/<pfad>:<feld>`.
- **Auf- und Abrunden (B-168):** `roundup`/`rounddown` rechnen in PHP mit `bcround` (`AwayFromZero`/`TowardsZero`).
  `ReportExpression` übersetzt sie ohne Division über `QueryDialect::truncate()` (PostgreSQL `TRUNC`, MySQL/MariaDB
  `TRUNCATE`): erst auf `Evaluator::SCALE` (12) Stellen abschneiden wie PHP, dann auf die Stellen, beim Aufrunden eine
  Einheit der letzten Stelle mit dem Vorzeichen dazu. Ein neuer Dialekt muss die Fälle „Auf-/Abrunden (B-168)“ in
  `formula-conformance.json` bestehen.
- **Ergebnistyp (B-167, ARCHITECTURE Nr. 43):** `FormulaAnalyzer::compile()` liefert neben dem Baum den Typ
  (`number`, `date`, `datetime`, `FormulaAnalyzer::typeOf()`), Datumsknoten tragen `'type'`. Wer eine Formel an ein Ziel
  bindet, prüft mit `FormulaAnalyzer::assertResult($typ, FormulaAnalyzer::targetOf($feldtyp))`. Ein Datum ist im
  `Evaluator` Text `JJJJ-MM-TT[ HH:MM:SS]`; gerundet wird nur eine Zahl.
- **Formeleditor (B-209, ARCHITECTURE Nr. 46):** Eine Formeleingabe ist `App\Filament\Forms\Components\FormulaEditor`
  (eine Textarea) mit `->context(fn (Get $get): FormulaContext => …)`. Der `App\DynamicData\Formula\FormulaContext`
  nennt die Stelle (`FormulaContextKind`: `Field`, `BulkChange`, `Condition`, `Report`, `ReportCalc`, `RowAccess`), den Titel, die Feldgruppen
  (`FormulaContext::tableGroups()` für eine Tabelle), die Prüfung (`Closure(string): array{state, message}`), die App
  (Plugin-Funktionen) und optional ein Beispielergebnis. Welche Funktionen der Editor anbietet, folgt aus
  `FormulaContextKind::functions()`; `FormulaSpecTest` vergleicht das mit der Funktionsmatrix. Eine neue Funktion
  erscheint so nur dort, wo die Matrix sie erlaubt, ihre Erklärung steht in `tables.formula.tips.<name>` (Zeilenrecht:
  `row_access.form.tips.<name>`). Rechenzeichen je Stelle liefert `FormulaContextKind::operators()` (Auswertungen
  `+ − × ÷ ( ) ;`, Zeilenrecht nur Vergleiche, `and`/`or` und Klammern); Plugin-Funktionen nur, wo PHP rechnet
  (`offersPlugins()`).
- **KI-Hilfe im Formeleditor (B-267, ARCHITECTURE Nr. 85):** Jede Stelle mit `FormulaEditor` hat sie ohne eigenes
  Zutun, sobald ihr `FormulaContext` Gruppen und Prüfung liefert. `App\DynamicData\Formula\FormulaGuide` baut daraus die
  Anleitung fürs Modell: `syntax(kind)` (Schreibweise der Art), `functions(kind, appId)` (Rechenzeichen und Funktionen
  mit den englischen Erklärungen aus `tipPrefix()`), `blocks(groups, withChoices)` (Bausteine wie einzufügen) und
  `for(context, withChoices)`. `App\DynamicData\Assistant\FormulaAssistant` (`suggest()`, `explain()`,
  `availableFor()`; Recht `assistant.formulas`, Zweck `AiPurpose::Formulas`) fragt über `AiConversation` mit einer
  Korrekturrunde gegen `FormulaContext::check()`. Datenstufe 0: Ein Baustein darf `type`, `description` und `values`
  tragen (`FormulaContext::facts($field)` für ein Feld); `values` gehen nur mit „Werte von Auswahlfeldern übertragen“
  ans Modell, `title` und das Beispiel nie. Eigene Bausteine einer Stelle (z. B. `param(x)`) brauchen nur `label` und
  `insert`. Eine neue Art in `FormulaContextKind` braucht ihren Zweig in `FormulaGuide::syntax()`.
- **Name:** Kleinbuchstaben, Ziffern und `_`; eingebaute Funktionen (`round`, `sum` …) lassen sich nicht ersetzen. Gibt
  es den Namen in zwei Plugins, gilt das erste nach Kennung – `saft:plugins --check` meldet den Konflikt.
- Die Funktion erscheint im Formeleditor unter **Funktionen aus Plugins**. In den Ausdrücken des
  Auswertungs-Designers gibt es sie nicht (diese werden zu SQL); berechnete Felder, die sie verwenden, lassen sich aber
  normal auswerten, ihr Wert ist gespeichert.
- Wirft die Funktion eine Ausnahme, bleibt das Ergebnis leer und der Fehler steht im Log – das Speichern scheitert nicht.
- Auch die Art **Formel** der Sammeländerung kennt die Funktion (Kontext „Sammeländerung“ der Spezifikation). Dort rechnet
  SAFT streng (`Evaluator::evaluateStrict()`): Eine Division durch 0 ist ein Fehler je Datensatz; für Ihre Funktion
  gelten dieselben Regeln wie oben.

**Prüfregeln** für Felder liefert `fieldRules()`:

```php
public function fieldRules(): array
{
    return [new FieldRule(
        name: 'iban',
        label: __('ch-pruefungen::pruefungen.rules.iban'),
        types: ['string'],                                    // string, text, integer, decimal
        check: static fn (mixed $value): ?string => SwissChecks::iban((string) $value)
            ? null : __('ch-pruefungen::pruefungen.invalid.iban'),
        description: __('ch-pruefungen::pruefungen.descriptions.iban'),   // was die Regel verlangt (seit API 1.6)
    )];
}
```

- Die Administration wählt die Regel im Table-Designer beim Feld unter **Weitere Prüfungen**; gespeichert wird sie als
  `<plugin-id>.<name>`, z. B. `ch-pruefungen.iban`. Name: Kleinbuchstaben, Ziffern und Bindestriche.
- `check` gibt die Fehlermeldung zurück oder `null`. Leere Werte werden nicht geprüft (dafür gibt es „Pflichtfeld“).
- Die Regel gilt bei der Erfassung, beim Import und über `Saft::table(…)`.
- `description` (optional) sagt in einem Satz, was die Regel verlangt. Sie erscheint im Table-Designer als Hilfetext
  zur gewählten Regel, im Datenmodell für den Hilfe-Assistenten und im Entwickler-Kontext.
- Schritt für Schritt: [Anhang A.6](#a6-prüfregeln).

**Wenn das Plugin fehlt oder ruht:** Prüfregeln werden übersprungen, Formeln mit seinen Funktionen ergeben leer. Der
Table-Designer zeigt beim Feld „nicht verfügbar“, und `php artisan saft:plugins --check` listet die betroffenen Felder
unter **Table-Designer**.

## 13. Installieren, aktualisieren, entfernen

SAFT bindet alle Pakete unter `plugins/` als Composer-Repository ein. Installiert, aktualisiert und entfernt werden
Plugins von der Systemadministration auf der Konsole (siehe [Systemadministration, Kapitel 7](SYSADMIN_GUIDE.de.md#7-plugins)):

```bash
composer require saft/lager-umbuchung       # installieren (Ordner plugins/lager-umbuchung)
php artisan migrate --force                 # eigene Tabellen und Rechte
php artisan optimize && php artisan filament:optimize
```

Ein Plugin aus einem eigenen Git-Repository tragen Sie zusätzlich unter `repositories` in der `composer.json` von SAFT
ein (`{"type": "vcs", "url": "…"}`). Vor dem Ausliefern: `php artisan saft:plugins --check <id>` ohne Fehler, Version in
der `composer.json` bzw. als Git-Tag erhöht.

Nach der Installation zeigt **Administration › Anwendung › Plugins** das Plugin mit Version, Kompatibilität und Erweiterungen; dort
übernimmt die Administration die Menüeinträge und vergibt anschliessend die Rechte in der Rollenverwaltung.

**Ausschalten:** Die Administration kann ein installiertes Plugin auf der Seite **Plugins** ausschalten, die
Systemadministration mit `php artisan saft:plugins --disable=<id>` (`--enable=<id>` schaltet es wieder ein). Ein
ausgeschaltetes Plugin bleibt installiert, wirkt aber nicht: Seiten, Ressourcen und Kacheln liefern „nicht gefunden“
(SAFT sperrt alle Livewire-Komponenten im Namensraum der Plugin-Klasse), Menüeinträge sind ausgeblendet, Listener,
Datenaktionen, Prüfregeln und Formelfunktionen ruhen, geplante Aufgaben seiner Arten werden übersprungen. Plugins, die
es per `require` brauchen, ruhen mit. Ihr Plugin muss dafür nichts tun. Brauchen Sie ein anderes Plugin nur optional,
prüfen Sie es mit `Saft::plugin('…')->isEnabled()`; ist es nicht installiert, wirft `Saft::plugin()` eine
`InvalidArgumentException`.

**Entfernen:** Eigene Tabellen zuerst zurückrollen (`php artisan migrate:rollback --path=…` auf die Migrationen des
Plugins), dann `composer remove <paket>` und `php artisan optimize`. Menüeinträge des Plugins werden danach automatisch
ausgeblendet; zusammen mit den Rechten lassen sie sich auf der Seite **Plugins** unter **Aufräumen** löschen. Daten, die
das Plugin in Tabellen des Table-Designers geschrieben hat, bleiben erhalten; seine Listener und Aktionen wirken nicht
mehr.

## 14. Testen

Die Tests eines Plugins liegen in seinem Ordner `tests/` und laufen mit der Testsuite **Plugins** von SAFT – auf
PostgreSQL, MySQL und MariaDB wie die Tests von SAFT selbst. SAFT lädt dafür den Namensraum aus `autoload-dev` der
`composer.json` des Plugins; Tests von Plugins, die nicht installiert sind, werden übersprungen.

```bash
vendor/bin/phpunit --testsuite Plugins                         # alle Plugins
vendor/bin/phpunit --testsuite Plugins --filter KundenPortal   # nur eines
vendor/bin/phpunit -c phpunit.mysql.xml --testsuite Plugins    # auf MySQL (phpunit.mariadb.xml: MariaDB)
```

Testklassen erben von `App\Plugins\Testing\PluginTestCase` (Teil der Plugin-API). Jeder Test beginnt mit einer leeren
Testdatenbank samt Rollen, Rechten, Menü und einer App „Test-App“ (B-107): Tabellen, Rollen und Menügruppen ohne
Angabe einer App landen in ihr. Gibt es im Test mehrere Apps (z. B. nach dem Einspielen einer Demo), geben Sie die App
beim Anlegen einer Tabelle an (`DynamicSchemaService::createTable(['app_id' => …, 'name' => …])`); ohne Angabe lehnt
SAFT dann mit „Bitte eine App wählen“ ab.

| Hilfe | Zweck |
|---|---|
| `$this->actingAsSuperAdmin()` | meldet eine Person mit allen Rechten an |
| `$this->actingWithPermissions(['kunden-portal.use', 'data.kunden.view'])` | meldet eine Person mit genau diesen Rechten an |
| `$this->createTable('kunden', 'Kunden', [...])` | legt eine Tabelle des Table-Designers an (Felder wie im Table-Designer) und gibt die `DataTable` zurück |
| `$this->withoutPluginEvents(fn () => …)` | Testdaten anlegen, ohne dass Listener reagieren – z. B. um eigene Regeln zu umgehen |
| `$this->withoutPlugin('lager-umbuchung', fn () => …)` | ein Plugin nur für die Dauer der Closure ausschalten, ohne Eintrag in der Datenbank – z. B. um zu prüfen, dass Ihr Plugin ruht, wenn ein benötigtes Plugin ausgeschaltet ist |
| `$this->createTablesFromSchema($pfad, ['kunden'])` | legt Tabellen aus der `schema.json` des Entwickler-Kontexts an, siehe [Kapitel 15](#15-kontext-für-externe-entwicklung-und-ki-agenten) |
| `$this->dataView('kunden')` | Datenansicht als Livewire-Test, z. B. für Knöpfe des Plugins (`TestAction::make('…')->table($record)`) |

```php
final class KundenPortalTest extends PluginTestCase
{
    public function test_start_page_needs_the_permission(): void
    {
        $this->actingWithPermissions([]);
        $this->get(StartPage::getUrl())->assertForbidden();

        $this->actingWithPermissions(['kunden-portal.use']);
        $this->get(StartPage::getUrl())->assertOk();
    }
}
```

Für Masken: `Livewire::test(MeineSeite::class)->fillForm([...])->call('aktion')->assertNotified()`. Listener eines
installierten Plugins sind in Tests aktiv.

Beispiel: `plugins/lager-umbuchung/tests/LagerUmbuchungTest.php`.

## 15. Kontext für externe Entwicklung und KI-Agenten

Wer ein Plugin für eine bestimmte Installation schreibt – eine externe Firma oder ein KI-Agent –, braucht die Regeln, die
Plugin-API und das Schema der Fachtabellen dieser Installation. SAFT erzeugt das als **Entwickler-Kontext** (Englisch,
weil Agenten und viele Entwickler damit am besten arbeiten):

| Datei | Inhalt |
|---|---|
| `AGENTS.md` | Einstieg: verbindliche Regeln, Umgebung (Versionen, Sprachen, Datenbanken), Befehle, wann eine Aufgabe fertig ist, installierte Plugins, verfügbare Formelfunktionen und Prüfregeln |
| `api-reference.md` | alle zugesicherten Klassen und Methoden mit Signaturen und Doc-Kommentaren – aus dem Code erzeugt, also immer passend zur Installation |
| `schema.md` | die Fachtabellen kompakt: Felder, Typen, Feldbeschreibungen (was ein Feld fachlich bedeutet, in der Spalte „Details“ zuerst), Auswahlwerte, Verknüpfungen, Formeln, Prüfungen, Tabellenregeln |
| `schema.json` | dasselbe exakt (Format `saft-schema/1`), z. B. für `createTablesFromSchema()`; je Feld `description` mit dem Text je Sprache oder `null` |

Datensätze, Benutzer und Zugangsdaten externer Verbindungen sind nie enthalten; angebundene Tabellen erscheinen nur mit
ihren Feldern. Tabellen- und Feldnamen können trotzdem vertraulich sein.

**Erzeugen:**

```bash
php artisan saft:plugin-context --output=plugins/kunden-portal/context   # Ordner (Standard: storage/app/plugin-context)
php artisan saft:plugin-context --tables=kunden --tables=bestellungen    # nur diese Tabellen
php artisan saft:plugin-context --zip --output=kontext.zip               # als ZIP; --without-external ohne angebundene
```

In der Oberfläche: **Administration › Anwendung › Plugins › „Entwickler-Kontext herunterladen“** (Recht *Plugins: verwalten*) mit
Auswahl der Tabellen – so gibt die Administration einer Kundeninstallation den Kontext weiter, ohne Zugang zur
Datenbank zu gewähren. Der Download steht im Änderungsprotokoll.

**Einem KI-Agenten geben:** Das Gerüst (`saft:make-plugin`) legt eine `AGENTS.md` ins Plugin, die auf `context/` verweist;
Agenten wie Claude Code, Codex oder Cursor lesen sie selbst. Legen Sie den Kontext nach `plugins/<id>/context/` (in der
`.gitignore` des Plugins) und beginnen Sie die Aufgabe mit „Lies AGENTS.md“. Arbeitet der Agent in der
Entwicklungsinstallation, kann er den Kontext mit dem Befehl oben selbst auffrischen.

**Beispiel-Prompt** für einen Agenten, der im Ordner des Plugins (`plugins/kunden-portal`) arbeitet und den Kontext
unter `context/` vorfindet:

```text
Du entwickelst das SAFT-Plugin in diesem Ordner. Lies zuerst AGENTS.md und context/AGENTS.md
und halte dich an die dort genannten Regeln. Die Plugin-API steht in context/api-reference.md,
die Fachtabellen in context/schema.md.

Aufgabe: Erstelle eine Seite „Offene Bestellungen“, die für einen gewählten Kunden alle
Bestellungen mit Status „offen“ auflistet (Tabellen kunden und bestellungen) und mit einem
Knopf „Erledigt“ den Status auf „erledigt“ setzt.
- Zugriff nur mit dem Plugin-Recht kunden-portal.use; Daten nur über Saft::table(…).
- Biete einen Menüvorschlag an und gib die benötigten Tabellen und Felder in requiredTables() an.
- Texte auf Deutsch und Englisch.
- Schreibe Tests mit PluginTestCase; lege die Tabellen mit
  createTablesFromSchema(__DIR__.'/../context/schema.json', ['kunden', 'bestellungen']) an.

Fertig ist die Aufgabe, wenn
  vendor/bin/phpunit --testsuite Plugins --filter KundenPortal
grün ist und
  php artisan saft:plugins --check kunden-portal
keine Fehler meldet (beide Befehle im Hauptverzeichnis von SAFT). Fasse am Ende zusammen,
welche Dateien du geändert hast und was die Administration einrichten muss
(Menüvorschlag übernehmen, Rechte vergeben).
```

Bewährt hat sich: die Aufgabe fachlich beschreiben (welche Tabellen, was soll passieren), die Rechte nennen und die
Abnahmebefehle als Ende vorgeben. Ein Agent ohne Zugang zur Kundeninstallation arbeitet nur mit `context/`; die Tabellen
für seine Tests legt er mit `createTablesFromSchema()` an.

**Gegen das Schema einer anderen Installation testen:** `createTablesFromSchema()` legt die Tabellen aus der
`schema.json` im eigenen Entwicklungs-SAFT an (in Durchgängen, auch mit gegenseitigen Verknüpfungen und Formeln):

```php
public function test_orders_page(): void
{
    $this->createTablesFromSchema(__DIR__.'/../context/schema.json', ['kunden', 'bestellungen']);
    $this->actingWithPermissions(['kunden-portal.use', 'data.kunden.view', 'data.bestellungen.view']);
    // …
}
```

### App-Definition (`saft-app/1`)

Seit B-107 lässt sich eine ganze App als Definition exportieren (Seite **Apps** › Aktionsmenü › **Exportieren …**,
Recht *Apps: exportieren*). Die Datei beschreibt die App vollständig und ist die gemeinsame Grundlage für Pakete, das
spätere Aktualisieren und KI-Werkzeuge; massgeblich bleibt die Datenbank, die Definition wird bei jedem Export neu
erzeugt (`App\Apps\Definition\AppDefinition`).

| Schlüssel | Inhalt |
|---|---|
| `format`, `saft`, `api`, `exported_at` | `saft-app/1`, SAFT- und API-Version, Zeitpunkt |
| `app` | `key`, Name und Beschreibung je Sprache (auch Sprachen, die die Installation nicht anbietet, bleiben erhalten), `source_locale` (Sprache, in der die App geschrieben wurde; nur ein Hinweis), Symbol, Präfix, Version, Handbuch je Sprache (Markdown); `saft_min` (kleinste SAFT-Version) nur, wenn die App etwas enthält, das sie braucht: die höchste Fassung der verwendeten Bestandteile aus der Tabelle `SaftMinimum::SINCE` (B-293, Nr. 109) – Benutzer-Felder und Einschränkungen der Zeilenrechte `0.12.0`; Einschränkungen mit `me()` oder `has_role()` und Automatisierungen `0.18.0`; im Prozessdokument `trigger.manual`, Parameterart `person`, Auswahlliste `options`/`options_of`, Aufgabenart `confirm` und der Datensatz einer Aufgabe `record` an `human`/`task.create` (`ProcessFormat::features()`), Gruppen und das Formular einer Ansicht (`form`/`read_only` im Menüziel) `0.19.0`. Ein neuer Bestandteil, den eine ältere Fassung ablehnt oder stillschweigend übergeht, bekommt dort einen Eintrag. Der Validator lehnt eine Definition mit höherem `saft_min` ab (`SaftMinimum::understood()`: Maximum aus `saft.version` und der Tabelle); Installieren und Aktualisieren zeigen das als Hinderungsgrund |
| `plugins` | benötigte Plugins mit installierter Version |
| `tables` | Tabellen im Eingabeformat des Table-Designers wie `saft-schema/1` (Felder mit Optionen und Feldregeln, Tabellenregeln, Details), zusätzlich `key` je Tabelle und Feld |
| `external_tables` | angebundene Tabellen nur als Verweis (Name, Bezeichnung, Name der Verbindung – ohne Zugangsdaten) |
| `report_links`, `reports`, `menus`, `roles`, `tasks` | wie im Konfigurationspaket, je mit `key`; Menüs mit Pfad („Lager › Artikel“), Eltern vor Kindern; Rollen zusätzlich `row_access` (nur wenn vorhanden): je Tabelle `table` (Schlüssel der Tabelle), `view` (Baum der Einschränkung *sehen* mit `field_key`, `path_keys`, `master_key`, `exists.table_key`/`via_key` statt IDs) und `formula` (Text nur zur Lesbarkeit), `change` und `change_formula` ebenso für die Einschränkung *ändern* (ab v0.12.0); mindestens einer der beiden Bäume |
| `documents` | Dokumentvorlagen (Teil `documents`): `key`, `name`, `table` (Grundtabelle), `recipient`, `body`, `file_name`, `language_field`, `file_field` (Feldnamen der Grundtabelle), `email_to`, `email_subject`, `email_body`, `email_reply_to` (E-Mail mit Platzhaltern), `qr_bill` (QR-Rechnung: `enabled`, `position` `page`/`bottom`, `amount`, `currency`, `reference`, `message`, `debtor_name`, `debtor_street`, `debtor_building_number`, `debtor_postal_code`, `debtor_city`, `debtor_country` – Texte mit Platzhaltern), `formats` (`pdf`, `docx` oder `both`; fehlt der Schlüssel, gilt `pdf`), `is_active`, `sort_order`. Abschnitte `{{#tabelle}}` nennen Kind-Tabellen beim Namen; eine Kopie mit neuem Präfix benennt sie um. Das Briefpapier gehört nicht dazu |
| `automations` | Regeln, Läufe und Prozesse (Teil `automations`, B-142 P5.1, `DefinitionAutomations`): je Definition `key` (UUID der Definition), `name` (fachlicher Schlüssel, installationsweit eindeutig), `kind` (`rule`, `run`, `process`), `label` und `description` je Sprache, `sort_order`, `log_verbose` und `document` – das Dokument `saft-process/1` der **freigegebenen** Version ohne `key`. Ohne Freigabe, persönlich oder vom Assistenten: nicht dabei. Verweise im Dokument: Tabellen und Felder per Name, Auswertungen und Menüs per Schlüssel, Rollen (`to.role`) und Vorlagen per Name, `call`/`process.start` per fachlichem Schlüssel; fest gewählte Personen (`to.users`, B-262) reisen nicht mit. Installieren legt sie inaktiv ohne Freigabe vor den Rollen an (Startrechte `processes.run.<name>`), setzt `to.role` auf umbenannte Rollen und prüft sie mit dem `ProcessValidator` (Hinweise); eine Kopie stellt das Präfix vor `name`, Aufrufe und Startrechte. Aktualisieren vergleicht mit der neuesten Version; ein geändertes `document` wird über `ProcessDefinition::revise()` ein Entwurf. `saft_min` `0.18.0` |
| `automation_groups` | Gruppen der Läufe und Prozesse (B-273/W3, Nr. 107, `DefinitionAutomations::groups()`): je Gruppe `key` (UUID), `name` und `description` je Sprache, `sort_order`; nur mit dem Teil `automations` und nur, wenn die App Gruppen hat. Eine Automatisierung nennt ihre Gruppe im Attribut `group` (Schlüssel). Der Prüfer verlangt eine bekannte Gruppe (`apps.definition.errors.automation_group`); Installieren legt Gruppen vor den Automatisierungen an, eine Kopie bekommt neue Schlüssel und zieht `group` mit; Aktualisieren kennt die Objektart `automation_group` (anlegen, ändern, entfernen). `saft_min` `0.19.0` (`SaftMinimum::SINCE`). Das Startrecht einer Gruppe steht in den Rechten der Rollen als `processes.group.<key>` (B-273/W4, Nr. 108); der Prüfer verlangt eine Gruppe des Pakets, eine Kopie zieht den Schlüssel nach |
| `parts` | die gewählten Teile: `reports`, `roles`, `tasks`, `documents`, `automations`, `manual` (`AppDefinition::PARTS`; „App gestalten“ baut ohne `automations`, `AppDefinition::designParts()`, ausser im Schritt Automatisierung) |

**Auswertungen** (`reports[].definition`) nennen ihre Felder als `{key, path, field, bucket, label}` mit `field` =
`tabelle.feld`. Eine **Systemspalte** (angelegt/geändert am und von) hat keine Feld-ID: `field` ist `null` und
`system` nennt `created_at`, `updated_at`, `created_by` oder `updated_by`; die Tabelle ergibt sich aus `path`. In der
gespeicherten Definition (`reports.definition`) ist `field` dann `0`. Filter auf eine Person kennen `eq`, `neq`, `in`
(Benutzer-IDs), `is_me` (die ausführende Person), `is_empty` und `not_empty`; `eq`, `neq` und `in` lässt der Export
weg, weil Benutzer-IDs nur in einer Installation gelten. Ein Feld aus Kind-Datensätzen (B-239) trägt zusätzlich
`child` = `tabelle.feld` des Verknüpfungsfelds der Kind-Tabelle, `path` beginnt dann bei der Kind-Tabelle.

Jedes Objekt trägt seinen **stabilen Schlüssel** (`key`, UUID), der sich beim Umbenennen nicht ändert. Verweise stehen
als Namen („bestellungen.kunde_id“, Menüpfad), damit die Datei lesbar bleibt. Nicht enthalten sind Datensätze,
Zugangsdaten, Briefpapier, Systemmenüs, Profile (Rollen ohne App) und System-Aufgaben. `App\Apps\Definition\AppDefinitionValidator::errors()`
prüft eine Definition (Pflichtangaben, Schlüssel, Feldtypen, Verweise innerhalb der App) und meldet Fehler mit Pfad,
z. B. `tables[2].fields[5].type: Unbekannter Feldtyp „foo“.`

## 16. Sicherheit

Ein Plugin ist Programmcode, der mit allen Rechten von SAFT läuft. Die Administration sollte nur Plugins aus
vertrauenswürdiger Quelle installieren; prüfen Sie bei eigenen Plugins mindestens:

- Jede Seite hat `canAccess()`, jede ändernde Aktion prüft das Recht erneut.
- Zugriff auf Tabellen nur über `Saft::table(…)`; `withoutAuthorization()` nur, wo es fachlich gewollt ist, mit
  Kommentar.
- Eingaben werden validiert; keine Werte ungeprüft in Abfragen, Dateipfade oder Shell-Aufrufe.
- Kein Raw-SQL, keine Shell-Aufrufe, kein `eval`; Dateien nur unter `storage/`.
- Listener lehnen nur ab, was fachlich falsch ist – sie wirken in allen Datenansichten und beim Import.
- Zugangsdaten und Schlüssel nie im Code, sondern in der `.env` bzw. in verschlüsselten Einstellungen.

## 17. Beispiele: Lager-Umbuchung, Lager-Tafel, CH-Prüfungen und Musikschule-Planung

Vier Beispiel-Plugins liegen bei SAFT: *Lager-Umbuchung* zeigt eine Fachanwendung mit Maske, Geschäftsregeln und
Kachel, *Lager-Tafel* ist das Beispiel zu den Anleitungen in Anhang A, *CH-Prüfungen* zeigt Formelfunktionen und
Prüfregeln ohne eigene Seiten, *Musikschule-Planung* zeigt eine Planungsansicht und eine Massenaktion für eine App, die
mit dem KI-App-Designer entstanden ist.

### 17.1 Lager-Umbuchung

Das Plugin `plugins/lager-umbuchung` ist mit SAFT ausgeliefert und in Entwicklungs- und Demo-Installationen aktiv (in
der Produktion mit `--no-dev` nicht). Es zeigt alle Bausteine an der Lager-Demo:

| Baustein | Datei | Was es tut |
|---|---|---|
| Fachmaske | `src/Pages/Umbuchung.php` | Artikel wählen; „Von Lagerort“ nur mit Bestand; Menge höchstens der Bestand; Bemerkung als Feld aus dem Table-Designer; Vorbelegung über `?artikel=…&von=…` |
| Ablauf | `src/StockTransfer.php` | schreibt zwei Lagerbewegungen der Art „Umbuchung“ (−/+) in einer Transaktion |
| Listener `StockLedger` | `src/StockLedger.php` | jede neue, geänderte, gelöschte oder wiederhergestellte Lagerbewegung bucht den Bestand am Lagerort; Ausgang immer negativ, Eingang immer positiv; würde ein Bestand negativ, wird abgelehnt; eine Inventur setzt die letzte Zählung |
| Listener `StockGuard` | `src/StockGuard.php` | Bestände sind nur über Lagerbewegungen änderbar – direktes Anlegen, Ändern, Löschen wird abgelehnt |
| Listener `MinimumStockAlert` | `src/MinimumStockAlert.php` | sinkt der Gesamtbestand eines Artikels unter seinen Mindestbestand, kommt eine Meldung in die Glocke (nicht bei Umbuchungen) |
| Zeilenaktion | `LagerUmbuchungPlugin::dataActions()` | Knopf „Umbuchen“ in jeder Zeile von *Bestände*; ohne Bestand ausgegraut |
| Abhängigkeiten | `LagerUmbuchungPlugin::requiredTables()` | vier Tabellen der Lager-Demo mit zehn Feldern; ohne sie zeigt die Maske, was fehlt |

**Rechte:** Die Seite braucht das Plugin-Recht *Lager-Umbuchung: Umbuchungen ausführen* und die Datenrechte
*anzeigen* auf Artikel und Lagerorte, *anzeigen*, *anlegen* und *bearbeiten* auf Bestände sowie *anlegen* auf
Lagerbewegungen. Die Bestände bucht der Listener ohne Rechteprüfung nach – wer nur Bewegungen in der Datenansicht
erfasst, braucht keine Rechte auf die Bestände.

So probieren Sie es aus: Lager-Demo einspielen (`php artisan db:seed --class=LagerDemoSeeder`), unter
**Administration › Anwendung › Plugins** „Menüeinträge anlegen“, dann **Lager (Demo) › Lager führen › Umbuchung** oder der Knopf „Umbuchen“ in
**Lager (Demo) › Lager führen › Bestände**. Eine Lagerbewegung „Ausgang“ zeigt die Buchung des Bestands und – unter dem
Mindestbestand – die Meldung in der Glocke. Die Kachel **Lager: Mindestbestand** (`src/Widgets/MinimumStockWidget.php`)
auf dem Dashboard zeigt die Artikel unter dem Mindestbestand. Das Benutzerhandbuch (`docs/manual/`) erscheint als Reiter
*Lager-Umbuchung* in der Online-Hilfe.

### 17.2 Lager-Tafel

Das Plugin `plugins/lager-tafel` (nur in Entwicklungs- und Demo-Installationen) setzt jeden Baustein aus
[Anhang A](#anhang-a--schritt-für-schritt-anleitungen) einmal an der Lager-Demo um. Es braucht das Plugin
*Lager-Umbuchung*, über dessen Ablauf es bucht.

| Baustein | Datei | Was es tut |
|---|---|---|
| Tabellensicht | `src/Pages/Lagerspiegel.php` | je Artikel eine Zeile, je Lagerort eine Spalte; Suche, Filter „Nur unter Mindestbestand“ |
| Formular mit Drag and Drop | `src/Pages/Lagertafel.php`, `resources/views/lagertafel.blade.php` | Bestand auf einen anderen Lagerort ziehen, Menge im Dialog, Buchung über `StockTransfer` |
| Kachel | `src/Widgets/StockByLocationChart.php` | Balkendiagramm: Bestand je Lagerort |
| Knöpfe | `LagerTafelPlugin::dataActions()` | in der Datenansicht Artikel: „Lagerspiegel“ über der Tabelle, „Auf Lagertafel verteilen“ je Zeile |
| Listener | `src/Listeners/` | Artikelnummer in einer Schreibweise speichern; gesperrt, sobald es Lagerbewegungen gibt |
| Prüfregel | `src/ArticleNumber.php`, `LagerTafelPlugin::fieldRules()` | „Artikelnummer (Lager-Demo)“: ein Buchstabe, Bindestrich, vier Ziffern |
| Menüvorschläge | `LagerTafelPlugin::menuSuggestions()` | Lagerspiegel und Lagertafel in der Gruppe *Lager (Demo)* |
| Benutzerhandbuch | `docs/manual/{de,en,fr,it}.md`, `LagerTafelPlugin::manuals()` | Reiter *Lager-Tafel* in der Online-Hilfe, Wissen für den Hilfe-Assistenten |
| Geplante Aufgaben | `src/Tasks/` | „Lager: Inventur-Erinnerung“ (Bestände ohne Zählung seit N Tagen) und „Lager: Mindestbestand melden“ (Glocke) |

**Rechte:** *Lager-Tafel: Lagerspiegel anzeigen* für Lagerspiegel und Kachel, *Lager-Tafel: Auf der Lagertafel umbuchen*
für die Lagertafel; dazu die Datenrechte wie bei Lager-Umbuchung.

### 17.3 CH-Prüfungen

Das Plugin `plugins/ch-pruefungen` (ebenfalls nur in Entwicklungs- und Demo-Installationen) zeigt Formelfunktionen und
Prüfregeln ohne eigene Seiten – es braucht daher weder Rechte noch Menüvorschläge, und es verlangt keine Tabellen:

| Baustein | Datei | Was es tut |
|---|---|---|
| Prüfregeln | `ChPruefungenPlugin::fieldRules()` | AHV-Nummer (756.xxxx.xxxx.xx mit Prüfziffer), IBAN (Prüfsumme, CH/LI 21 Zeichen), UID (CHE-xxx.xxx.xxx mit Prüfziffer), Postleitzahl Schweiz |
| Formelfunktion | `ChPruefungenPlugin::formulaFunctions()` | `rappen(betrag)`: kaufmännisch auf 5 Rappen runden |
| Prüfziffern | `src/SwissChecks.php` | die Algorithmen, ohne Bezug zu SAFT – einfach zu testen |
| Übersetzungen | `lang/{de,en,fr,it}/pruefungen.php` | Bezeichnungen der Regeln, Fehlermeldungen, Beschreibung von `rappen()` |
| Tests | `tests/ChPruefungenTest.php` | Prüfziffern, Regeln über die Schnittstelle und in der Datenansicht, `rappen` im berechneten Feld |

So probieren Sie es aus: im Table-Designer bei einem Textfeld unter **Weitere Prüfungen** „IBAN“ wählen, oder ein
berechnetes Feld mit der Formel `rappen(betrag * 1.081)` anlegen.

### 17.4 Musikschule-Planung

Das Plugin `plugins/musikschule-planung` (nur in Entwicklungs- und Demo-Installationen) arbeitet mit den Tabellen der
Demo-App *Musikschule* (`php artisan db:seed --class=MusikschuleDemoSeeder`). Es zeigt, wie ein Plugin eine App ergänzt,
die nicht von Hand, sondern mit dem KI-App-Designer entworfen wurde:

| Baustein | Datei | Was es tut |
|---|---|---|
| Zugriff auf die App | `src/School.php` | Tabellen- und Feldnamen an einer Stelle (`REQUIRED` für `requiredTables()`), Kurse mit Zeitfenster (Dauer aus der Kursart), Überschneidung, laufendes und nächstes Semester |
| Eigene Ansicht | `src/Pages/Stundenplan.php`, `resources/views/stundenplan.blade.php` | Wochenraster je Lehrperson, Raum oder Schüler: Blöcke nach Zeit, Farbe je Fach, Überschneidungen nebeneinander, Druckansicht; Links mit `DataTable::url()` (API 1.9) |
| Listener (verbietet) | `src/CourseConflictGuard.php` | `RecordSaving`: Lehrperson oder Raum zur selben Zeit belegt → `RecordRejected` mit Meldung |
| Listener (meldet) | `src/RoomCapacityHint.php` | `RecordSaved`: mehr Teilnehmende als Plätze → Hinweis in der Glocke |
| Massenaktion | `src/SemesterRollover.php`, `src/RolloverAction.php` | Kurse und Anmeldungen in ein anderes Semester kopieren, mit Vorschau im Dialog, in einer Transaktion (`Saft::transaction`); Knopf je Zeile und über der Tabelle Semester |
| Massenaktion mit Kalender | `src/LessonGenerator.php`, `src/LessonAction.php` | wöchentliche Lektionen für einen Zeitraum, begrenzt aufs Semester, ohne Ferien und ohne vorhandene Termine; ein Dialog für drei Stellen (Zeile Kurs, Zeile Semester, über der Tabelle Kurse) |
| Erfassungsseite | `src/Pages/Praesenz.php`, `resources/views/praesenz.blade.php` | eigene Livewire-Seite statt Formular: je Schüler eine Zeile, lädt vorhandene Datensätze und legt beim Speichern fehlende an bzw. ändert geänderte; Aufruf mit `?lektion=` aus einer Zeilenaktion |
| Listener (meldet mit Link) | `src/WaitingListHint.php` | `RecordSaved`/`RecordDeleted` auf Anmeldungen und Kurse: Platz frei und Wartende → Hinweis mit Aktion, die per `DataTable::url()` den Kurs öffnet |
| Optionale Tabelle | `School::hasHolidays()` | die Tabelle Ferien (App 1.1) ist nicht in `requiredTables()`; fehlt sie, bleibt der Schalter „Ferien überspringen“ aus |
| Tests | `tests/MusikschulePlanungTest.php` | installiert die App aus ihrer App-Definition und prüft Konflikte, Fortschreibung (auch „alles oder nichts“), Stundenplan, Lektionen, Präsenzen, Warteliste und Rechte |

**Rechte:** *Musikschule: Planung: Stundenplan ansehen*, *Semester fortschreiben*, *Lektionen erzeugen* und *Präsenz
erfassen*; dazu die Datenrechte auf Kurse, Anmeldungen, Lektionen bzw. Präsenzen. Fortschreibung, Lektionen und Präsenzen schreiben mit den Rechten der angemeldeten Person; die Konfliktprüfung gilt dabei
wie bei jeder anderen Erfassung.

## 18. API-Versionen und Änderungsprotokoll

Die Plugin-API hat eine eigene Versionsnummer **Major.Minor** (derzeit **1.23**). Sie steht in `config/saft.php`
(`api_versions`) und erscheint unter **Dokumentation › Über SAFT XT** sowie auf der Seite **Plugins**.

| Änderung | Version | Wirkung für Plugins |
|---|---|---|
| Neue Klassen, Methoden, Ereignisse, optionale Parameter | **Minor** (1.0 → 1.1) | keine – bestehende Plugins laufen weiter |
| Entfernen oder Ändern einer zugesicherten Methode, eines Ereignisses oder eines Verhaltens | **Major** (1 → 2) | Plugin anpassen |
| Interne Klassen von SAFT, neue SAFT-Versionen | keine | keine, solange die API-Version gleich bleibt |

**Regeln, an die sich SAFT hält:**

- Breaking Changes nur mit einer neuen API-Major-Version. Was wegfallen soll, wird vorher in einer Minor-Version als
  *veraltet* markiert (`@deprecated` im Code, Hinweis in diesem Kapitel).
- Erscheint API 2, liefert SAFT API 1 noch mindestens zwölf Monate bzw. bis zur nächsten SAFT-Hauptversion mit (beide
  Versionen stehen dann in `api_versions`). Plugins mit `"api": "^1.0"` gelten so lange als kompatibel.
- Die zugesicherten Klassen und ihre öffentlichen Methoden, Eigenschaften und Konstanten sowie die geschützten
  Methoden (für abgeleitete Klassen) sind in
  `tests/Feature/Plugins/plugin-api.json` festgehalten. Der Test `PluginApiContractTest` schlägt fehl, wenn sich daran
  etwas ändert, ohne dass die API-Version passend erhöht wurde, und wenn ein Plugin unter `plugins/` andere Klassen von
  SAFT verwendet.

**Für Plugin-Entwickler:** Geben Sie die niedrigste Minor-Version an, deren Funktionen Sie nutzen – z. B. `"api": "^1.1"`,
wenn Ihre Tests `PluginTestCase` verwenden – und testen Sie Ihr Plugin, wenn eine neue API-Major-Version erscheint,
nicht bei jedem SAFT-Release. Verwenden Sie nur die zugesicherten Klassen; `php artisan saft:plugins --check` prüft das.

### Änderungsprotokoll

| API | SAFT | Änderungen |
|---|---|---|
| **1.15** | 0.15.0 | **Befehle** (B-142 P1a.1, Nr. 47): `Saft::command()` führt einen Befehl des Befehlskatalogs als die angemeldete Person aus; lesende Befehle `record.search`, `record.get`, `record.count`, `record.statistics` mit einer Auswahl als Formelbedingung (Kapitel 9) |
| **1.23** | 0.18.0 | **Auswertungen und Menüeinträge** (B-142 P4.4, Nr. 94): `report.create`, `report.update`, `report.delete`, `menu.create` und `menu.update` über `Saft::command()` (Kapitel 9); neuer Rücknahme-Modus `UndoMode::Remove` |
| **1.22** | 0.18.0 | **Arbeiten starten** (B-142 P4.3, Nr. 93): `App\Work\DescribesParameters` (`parameterSchema()` mit `x-effect`, `authorizeStart()`) macht eine Art von Arbeit aus Läufen und Prozessen startbar; `export.start`, `import.start` und `work.start` über `Saft::command()` (Kapitel 9, Anhang A.8) |
| **1.21** | 0.18.0 | **Dateien und Auswertungen** (B-142 P4.2, Nr. 92): `file.attach`, `file.detach` und `report.run` über `Saft::command()` (Kapitel 9) |
| **1.20** | 0.18.0 | **E-Mails** (B-142 P4.1, Nr. 91): `mail` (an Personen und Adressen, Recht *E-Mails: versenden*) und `document.generate` mit `send` (an die Adresse der Vorlage) über `Saft::command()` (Kapitel 9) |
| **1.19** | 0.16.0 | **Befehle für Läufe** (B-051 P6a.1a, Nr. 47, 65): `process.status` (Zustand, Zählungen, Fehler als Code) und `process.pause` (laufende Instanz anhalten) über `Saft::command()` (Kapitel 9) |
| **1.18** | 0.16.0 | **Befehle über Mengen und Belege** (B-142 P1b.2, Nr. 47, 52, 63): `record.update_where` und `document.generate` über `Saft::command()`; in Bedingungen darf eine Verknüpfung mit einem festen Schlüssel verglichen werden (`kunde = 7`) (Kapitel 9) |
| **1.17** | 0.15.0 | **Personenbezogen und Modell-Sicht** (B-051 A1b, B-215, Nr. 53, 62): `DataTable::isPersonal()` – die Tabelle ist als personenbezogen gekennzeichnet; ein Plugin, das Zahlen an ein KI-Modell gibt, mindert dann kleine Anzahlen und gibt keine Feldwerte weiter. Ausgabeschemata der Befehle kennen `x-count` (Anzahl von Datensätzen) und `x-field-value` (Wert eines Felds); `record.count`, `record.search` und `record.statistics` liefern zusätzlich `table` und `reads` (weitere Tabellen, aus denen die Bedingung liest) |
| **1.16** | 0.15.0 | **Schreibende Befehle** (B-142 P1a.2, Nr. 47, 49): `record.create`, `record.update`, `record.delete`, `record.restore` und `notify` über `Saft::command()`; neuer optionaler Parameter `trial` für den Probelauf (Kapitel 9) |
| **1.14** | 0.14.0 | **Sprachen** (B-194 E3, Nr. 36): `Saft::locales()`, `Saft::defaultLocale()`, `Saft::localeChain()`; `Manual::LANGUAGES` veraltet (entfällt mit 2.0), Handbücher und Titel in jeder Sprache, gezeigt über die Rückfallkette; `MenuSuggestion::$groupKey` und `$subgroupKey` finden Systemgruppen über ihre Kennung; `saft:plugins --check` verlangt den Titel eines Handbuchs in der Vorgabesprache oder auf Englisch und nennt fehlende aktive Sprachen |
| **1.13** | 0.12.0 | **Zeilenrechte** (B-020): `DataTable::query()`, `find()` und das Auflösen eines Schlüssels (`update`, `delete`, `version`, Dateien) liefern nur die Datensätze, die die angemeldete Person nach den Einschränkungen ihrer Rollen sieht; `withoutAuthorization()` liest alle. Liest ein `RecordListener` gefiltert auf eine für die Person eingeschränkte Tabelle, steht ein Hinweis `row_access.listener_filtered` im Systemprotokoll (Kapitel 9). Schreiben (`create`, `update`, `delete`, Dateien) prüft ab Z3a die Zeilenrechte (`row_access.denied`, `row_access.left_view`, `row_access.target_hidden`), nach `withoutAuthorization()` nicht. Keine neuen Klassen; Verhalten geändert, aber nur sichtbar, sobald eine Rolle Einschränkungen hat (Rollenformular ab Z2d) |
| **1.12** | 0.11.0 | Ereignis `AppDataRestored` (App, Sicherung, Tabellen): die Daten einer App wurden aus einer App-Sicherung wiederhergestellt, nach dem Commit; die Wiederherstellung löst kein `RecordSaving`/`RecordSaved`/`RecordDeleting`/`RecordDeleted` aus (Kapitel 10). Schreibvorgänge in eine App, die gesichert oder wiederhergestellt wird, lehnt SAFT mit `BusinessRuleException` (Code `apps.locked`) ab |
| **1.11** | 0.10.0 | `DataAction::BULK` – Sammelaktion für die ausgewählten Datensätze (Filament-`BulkAction`, Datensätze als `$records`); SAFT blendet sie im Papierkorb-Filter aus, prüft `APP_DATA_BULK_MAX` und hebt die Auswahl danach auf (Kapitel 11). `ReportsPhaseProgress` – Fortschritt je Phase einer Arbeit (Anhang A.8) |
| **1.10** | 0.6.0 | Jede Änderung über `DataTable` (auch `$record->save()` auf einem Datensatz) läuft in einer eigenen Transaktion über Daten und Protokoll; `RecordSaved` und `RecordDeleted` laufen **innerhalb** dieser Transaktion – wirft ein Listener dort, wird die auslösende Änderung zurückgerollt (bisher nur in der Dokumentation so beschrieben). `Saft::transaction()` und `DataTable::transaction()` fassen mehrere Änderungen in einer Transaktion zusammen (unverändert). Optimistische Sperre: `DataTable::version()`, `update()` mit `$expectedVersion`, `StaleRecordException`. Arten von Arbeiten: `SaftPlugin::workTypes()`, `Saft::startWork()`, `WorkType`, `WorkPlan`, `WorkStep`, `StepOutcome`, `WritesRecords`, `CleansUp` (aufräumen bei Fehlschlag oder Abbruch), `LongSteps` (unteilbare lange Schritte, etwa KI-Anfragen). `Saft::afterCommit()` für Wirkungen nach aussen erst nach dem Commit. Neu: `DynamicRecord::definition()` (intern, kein Vertrag) |
| **1.9** | 0.5.0 | `DataTable::url()` – Adresse der Datenansicht mit ausgewähltem Datensatz, z. B. für Links aus einem Stundenplan |
| **1.8** | 0.3.0 | `DataTable::files()`, `attachFile()` und `detachFile()` sowie `StoredFile` – Dateien aus Feldern vom Typ „Datei“ lesen, anhängen (mit den Prüfungen des Formulars) und entfernen |
| **1.7** | 0.1 | `MenuSuggestion` mit optionalem `subgroup` – Menüvorschlag in ein Untermenü der Gruppe (dritte Ebene) |
| **1.6** | 0.1 | `FieldRule` mit optionaler `description`; `SaftPlugin::manuals()` und `Manual` – Handbücher aus Plugins in Online-Hilfe und Hilfe-Assistent; `saft:plugins --check` prüft sie |
| **1.5** | 0.1 | `App\Tasks\TaskType`, `TaskResult` und `TaskSkipped` gehören zur API – Arten geplanter Aufgaben aus Plugins (`SaftPlugin::taskTypes()`) bestehen damit `saft:plugins --check` |
| **1.4** | 0.1 | `SaftPlugin::isEnabled()`, `PluginTestCase::withoutPlugin()`. Plugins lassen sich ausschalten (Seite **Plugins**, `saft:plugins --disable`); Plugins aus `require` der `composer.json` gelten als benötigt – ruht oder fehlt eines, ruht das abhängige Plugin mit |
| **1.3** | 0.1 | `PluginTestCase::createTablesFromSchema()`. Werkzeuge (nicht Teil der API): Entwickler-Kontext (`saft:plugin-context`, Download in der Plugin-Verwaltung), `AGENTS.md` im Gerüst |
| **1.2** | 0.1 | `DashboardWidget` (Bezeichnung der Kachel), `FormulaFunction` und `SaftPlugin::formulaFunctions()`, `FieldRule` und `SaftPlugin::fieldRules()` |
| **1.1** | 0.1 | Test-Basis `PluginTestCase` (`actingAsSuperAdmin`, `actingWithPermissions`, `createTable`, `withoutPluginEvents`, `dataView`); geschützte Methoden gehören zum Vertrag (`PluginServiceProvider::plugin()`). Werkzeuge (nicht Teil der API): `saft:make-plugin`, `saft:plugins --check`, Testsuite „Plugins“ |
| **1.0** | 0.1 | Erste Fassung: `SaftPlugin` (Rechte, Menüvorschläge, Aufgaben-Arten, `requiredTables()`, `recordListeners()`, `dataActions()`), `PluginServiceProvider`, `MenuSuggestion`; `Saft` (`table`, `hasTable`, `plugin`, `transaction`, `notify`), `DataTable` (Lesen, Schreiben mit Rechten und Prüfregeln, `formFields`, `withoutAuthorization`), Ereignisse `RecordSaving`, `RecordSaved`, `RecordDeleting`, `RecordDeleted`, `RecordRejected`, `RecordListener`, `DataAction`; Trait `LimitsFormWidth` |

## 19. Am Kern entwickeln

Dieses Kapitel richtet sich an alle, die SAFT selbst ändern statt ein Plugin zu schreiben. Verbindlich sind
[`AGENTS.md`](../../AGENTS.md) (Regeln, Befehle, wann eine Aufgabe fertig ist) und die nummerierten Entscheidungen in
[`ARCHITECTURE.de.md`](../ARCHITECTURE.de.md).

**Sprachen.** SAFT soll weitere Sprachen ohne Änderung an Code, Migrationen und Datenstrukturen aufnehmen können
(Konzept [`I18N.md`](../concept/I18N.md), Etappen E1–E6). Bis das umgesetzt ist, gelten für jede neue Funktion die
Leitplanken in [Architekturentscheidung Nr. 36](../ARCHITECTURE.de.md#10-entscheidungen) (*Folge*). Seit E1 (v0.12.0)
ist `App\Support\AppLocale` die einzige Quelle: `available()` (Sprachen aus `config/locales.php`, für Werte aus
Dateien und von aussen), `active()` und `activeLabels()` (von der Installation eingeschaltete, für Umschalter und
Formulare), `default()` (Vorgabesprache, in ihr sind Bezeichnungen Pflicht), `chain($locale)` (Rückfallkette: Sprache,
`fallback` aus der Konfiguration, Vorgabe) und `pick($texts)` (Text nach der Kette, sonst irgendeiner – die eine Regel
hinter `Translations::pick`, `HasTranslatedAttributes` und `AppLock`), `forUser($user)` (gespeicherte Sprache, wenn
aktiv, sonst Vorgabe – für Mails, Benachrichtigungen und die Schritte von Arbeiten),
`documentRegion()`/`documentNumberLocale()` (Zahlenformat in Dokumenten) sowie `bcp47()`, `english()`, `aiHint()` und
`importNumberFormat()` statt Abbildungen im Code. Assistenten nennen der KI die Sprache über `aiLanguage($locale)`
(englischer Name, dahinter `ai_hint` mit Schreibweise, Anführungszeichen und Anrede, z. B. „Sie“, „vous“, „Lei“); eine
neue Sprache bringt ihre Anrede in `ai_hint` mit, ein neuer Assistent nutzt `aiLanguage()` statt `getLocale()`. Die
Einstellungen werden einmal je Request gelesen (`LocaleSettings`, scoped); `Translations::clean()` speichert immer
`{sprache: text}`, nie einen einfachen Text.

**Systemmenüs (E2).** Menüeinträge, die SAFT mitbringt, tragen eine Kennung in `menus.system_key` und keinen
gespeicherten Text; die Texte stehen in `lang/<sprache>/menus.php` unter `system` und werden nur über
`App\Navigation\SystemMenus` gelesen (`text()`, `texts()`, `keysMatching()`; die Kennungen enthalten Punkte, darum nie
`__('menus.system.…')`). `Menu::getTranslation()` liefert den gespeicherten Text der Sprache, sonst den aus `lang/`;
`getTranslations()` nur das Gespeicherte. Eine **Migration legt ein neues Systemmenü nur mit `system_key` an**, ohne
Texte, und trägt den Text in allen verfügbaren Sprachen in `lang/*/menus.php` nach (`SystemMenusTest` prüft die
Vollständigkeit); gefunden wird es über `where('system_key', …)`, nie über `label->de` (Architekturtest 6). Gruppen
ohne Kennung (Plugins, Demos, Verschieben) findet `Menu::matchesLabel()` über eine übereinstimmende Bezeichnung in
irgendeiner Sprache. Sortiert wird in PHP (`Menu::sortByLabel()`), weil Systemmenüs keinen gespeicherten Text haben.

**Zeilenrechte: Kontext Zeilenrecht der Formelsprache (B-020 Z2a).** Eine Einschränkung je Rolle und Tabelle steht in
`row_restrictions` (`view_filter`, `change_filter`) als **Baum mit Feld-IDs** (`App\DynamicData\RowAccess\RowFilterTree`),
nie als Text; den Text erzeugt `RowFilterTree::print()` über den `Printer`. Geprüft wird beim Speichern mit
`RowFilterAnalyzer::compile($formel, $tabelle)`: eine Teilmenge der Formelsprache (Vergleich Feld, Pfad oder Systemspalte
gegen festen Wert bzw. `user()`, `and`/`or`, `isblank()`, `exists(kind, bedingung[, verknüpfung])`, `master(verknüpfung)`;
Text und Nummernkreis nur mit `=`/`<>` (Z3c), keine festen IDs, höchstens 5 Ebenen, Pfade nur innerhalb einer Verbindung), die
Einzelheiten in [FORMULA_SPEC.md](../concept/FORMULA_SPEC.md) Abschnitt 13. `RowFilterCompiler::prepare()` übersetzt den
Baum in Aufrufe des Query Builders (kein Raw-SQL; nur der Textvergleich geht über den Dialekt, siehe unten) und wirft, wenn er nicht mehr gültig ist.
`App\DynamicData\RowAccess\RowAccess::rule($tabelle, $aktion)` liefert die `RowRule` der Person (alle, keine oder Oder
über die Rollen; je Rolle *sehen* ∧ *ändern* für `create`, `update`, `delete`), gehalten je Person, simulierten Rollen
und App; `RowRule::apply($query, $alias, $schlüssel)` hängt sie an eine Abfrage. Im Schreibweg wirkt sie über `forWrite()` (Z3a). Ein Feld, das eine Einschränkung nennt, lässt sich nicht entfernen,
deaktivieren oder im Typ ändern (`RowRestrictionUsages`); Umbenennen ist frei. Neue Formelfunktionen für diesen Kontext
trägt man zuerst in die Matrix der Spezifikation ein (`FormulaSpecTest` vergleicht die Spalte „Zeilenrecht“ mit
`RowFilterAnalyzer::FUNCTIONS` und `RESERVED`) und ergänzt Fälle mit Kontext `row` in der Konformitätstabelle.

**Personen-Tabellen (B-020 Z4, Nr. 77).** Rechts in einem Vergleich steht auch `me('tabelle'[, 'benutzerfeld'])[.feld]`
(Baumknoten `['me' => ['table_id', 'user_field_id', 'explicit', 'field_id'?]]`), als Bedingung `has_role('Name')`
(`['role_id' => …]`, Rollen der App der Tabelle). Der Compiler setzt beide beim Vorbereiten als feste Werte ein: die
Werte des eigenen Datensatzes liefert `RowFilterContext::$meValues` (in `RowAccess` über `PersonRecords`, je Person und
Bezug einmal, `scope: system`, ohne Papierkorb) als `whereIn`/`whereNotIn`, die Rollen `RowFilterContext::$roleIds` als
`whereNotIn(…, [])` bzw. `whereIn(…, [])` (1 = 1 bzw. 0 = 1, damit `or` stimmt). Im Kontext Auswahl gibt es beide nicht
(`RowFilterAnalyzer::ROW_ONLY`). In `saft-app/1` stehen `me.table_key`, `user_field_key`, `field_key` und `role_key`;
der Installer legt zuerst alle Rollen an, dann die Einschränkungen, und setzt `saft_min` auf `0.18.0`.

**Zeilenrechte an den Lesestellen (B-020 Z2b, Nr. 37).** Der globale Scope `RowAccessScope` an `DynamicRecord` filtert
**jede** Eloquent-Abfrage auf Datensätze nach `RowAccess::forScope()`: ungefiltert ohne angemeldete Person, für den
Super-Admin ohne „Ansicht als Rolle“, ohne Einschränkung und ohne Recht *sehen* auf die Tabelle (das prüfen wie bisher
die Einstiegsstellen über `DataAccess`). Anzahl, Seiten, „alle auswählen“, Papierkorb, Detailtabellen, Kaskade,
Auswahl einer Verknüpfung und Arbeiten (als die startende Person) folgen damit von selbst. Wer **alle** Datensätze
braucht, weil er SAFTs eigene Regeln umsetzt (Summen, Löschsperre, eindeutige Werte, Nummern, Zählen im
Table-Designer, Bezeichnung eines verknüpften Datensatzes), schreibt `->withoutRowAccess()` (lokaler Scope am Model)
und trägt die Stelle in [`tests/Fixtures/read-sites.json`](../../tests/Fixtures/read-sites.json) mit `scope: system`
ein; eine Datei mit mehreren Einordnungen bekommt `"sites": [{scope, count, reason}, …]`. Der **Architekturtest 4**
verlangt je Datei genau so viele Aufrufe von `withoutRowAccess()` wie `system`-Stellen, **Architekturtest 7**
verbietet `withoutGlobalScopes()` ohne Argument und `newQueryWithoutScopes()` (beide entfernten auch die Zeilenrechte);
für den Papierkorb gibt es `withTrashed()` bzw. `withoutGlobalScope(SoftDeletingScope::class)`. Unterabfragen auf
dieselbe Tabelle (Verknüpfung auf sich selbst) lesen mit `from('tabelle as alias')`; der Scope nimmt dann den Alias.
Nicht sichtbare verknüpfte Datensätze werden **angezeigt, nicht verlinkt**: Die Liste holt die Bezeichnung ohne
Zeilenrechte und, nur bei eingeschränkter Zieltabelle, eine Spalte `feld__visible` mit dem Scope
(`DynamicTableBuilder::relationVisible()`). Ein Datensatz in `?sel=`, der nicht vorhanden oder nicht sichtbar ist,
ergibt beim Aufruf über die Adresse 404. Die Einschränkungen kosten eine Abfrage je Request (`QueryBudgetTest`); den
Messfall mit vielen Datensätzen startet `SAFT_MEASURE=1 vendor/bin/phpunit -c phpunit.mysql.xml --filter
RowAccessMeasureTest`.

**Zeilenrechte am Query Builder, Plugin-API und Meta-Test (B-020 Z2c, Nr. 37).** Lesestellen, die am Model vorbei mit
dem Query Builder auf `app_data` oder eine angebundene Verbindung lesen (`->table(` in einer Datei mit `qualify()`,
`qualified()` oder `ConnectionRegistry`), stehen im Teil **`query_builder`** von `read-sites.json`; eine `person`-Stelle
ruft **`RowFilter::apply($query, $tabelle, $alias)`** je Tabelle bzw. Alias auf (Auswertungen: Basis im `WHERE`, Joins in
der `ON`-Bedingung, Datenstände über `SnapshotSources`), **Architekturtest 8** prüft `person` ⇔ `RowFilter::apply()`.
Architekturtest 4 zählt auch `DynamicRecord::forMorphType()` (Subjekt eines Protokolleintrags: nur sichtbare
Datensätze ergeben Link und Subjekt). `DataTable::records()` (privat) ist die eine Lesestelle der Plugin-API: gefiltert,
solange die Rechteprüfung an ist, sonst `withoutRowAccess()` (`person` 1, `system` 1 in der Inventur). Läuft ein
`RecordListener`, hält `App\Plugins\PluginListenerScope` (scoped) die Plugin-ID auf einem Stapel; `RowAccessScope`
meldet über `noticeFiltered()` einmal je Plugin und Tabelle, wenn die Regel nicht „alle“ ist. **Jede `person`-Stelle
braucht einen Sicherheitstest** mit einer eingeschränkten Rolle (Trait `Tests\Concerns\RestrictsRows`), markiert mit
`#[CoversReadSite('app/…')]` (`tests/Support/CoversReadSite.php`) an der Klasse oder Methode in `tests/Feature`;
`tests/Unit/ReadSiteCoverageTest.php` sucht die Attribute als Text und schlägt fehl, wenn eine `person`-Datei keinen Test
hat oder ein Attribut auf eine Datei zeigt, die nicht `person` ist. Eine neue Lesestelle heisst also: Eintrag in
`read-sites.json`, bei `person` ein Test mit Attribut, bei `system` `withoutRowAccess()` mit Begründung.

**Zeilenrechte im Rollenformular, Ansicht als Person, App-Definition (B-020 Z2d, Nr. 37/40).**
`App\Filament\Resources\Roles\Schemas\RowRestrictionFields` baut im Reiter „Zeilenrechte“ je Tabelle mit einem Recht im Reiter „Tabellenrechte“ (Matrix `->live()`, Rückfall auf
die gespeicherten Rechte beim Laden) eine Zeile mit
Formeleingabe (`FormulaEditor` im Kontext `RowAccess`, Bausteine einschliesslich Kurzwahl `master(verknüpfung)`,
Prüfung im Editor mit der Zusammenfassung in Worten), prüft beim Tippen über `RowFilterAnalyzer::compile()` und speichert den Baum in `RowRestriction`
(`saveRelationshipsUsing`; die Textarea wird nicht dehydriert). Die Zusammenfassung in Worten erzeugt
`RowFilterSummary` aus dem Baum mit den Texten `row_access.summary.*`; den Zähler zur Probe liefert `RowRestrictionProbe`
über `RowAccess::ruleForPerson($person, $tabelle, $baum)` – die eine Methode, die eine Regel für eine **andere** Person
baut, ohne die Anmeldung zu wechseln (zwei `system`-Lesestellen). Der Hinweis „Eingeschränkte Ansicht (Rolle …)“ kommt
aus `RowAccess::restrictingRoles($tabelle)` (Rollen mit Recht *sehen* und Einschränkung, leer, wenn eine Rolle alles
zulässt), ohne weitere Abfrage; `DynamicDataPage::restrictedHint()` zeigt ihn über der Liste, `DynamicDetailTable` als
Beschreibung der Detailtabelle. Unter „Ansicht als Rolle“ ohne Person ergänzt er `row_access.hint.no_person`
(`data-row-access-no-person`), wenn `RowAccess::userBlankWithoutPerson($tabelle)` wahr ist: Eine Einschränkung *sehen*
der Rollen nennt `user()` (`RowFilterTree::usesUser()`, auch in `exists()`) oder führt über `master()` zu einer
Zieltabelle, deren Einschränkung das tut – wie `ruleFor()` endet der Weg bei einer Rolle ohne Einschränkung, aus den
geladenen Einschränkungen, ohne Abfrage (B-198). „Ansicht als Rolle und Person“: `RoleSimulation::start($user, $rollen, $person)` legt
`saft.simulated_user` in die Session, `applyRoles($user, $ids, $personId)` und `person()` tragen sie durch den Request,
`work_items.simulated_user_id` (Migration 111) durch Arbeiten (`WorkService::create()`, `WorkRunner::within()`); der
Schlüssel von `RowAccess` hat die Person als dritten Teil, `user()` ist unter der Ansicht die gewählte Person, sonst
leer. Jede Ansicht hat eine Kennung (`saft.simulation_token`); `stop()` merkt sie im Cache als beendet vor und `apply()`
verwirft beendete Ansichten, weil eine beim Beenden noch laufende Anfrage ihren alten Stand der Sitzung zurückschreibt
(B-070). In `saft-app/1` gehen Einschränkungen als `roles[].row_access` mit (`RowFilterKeys::toKeys()`/`toIds()`,
`DefinitionParts::role()`); `app.saft_min` steht dann auf `0.12.0`. Der Validator prüft Tabellen- und Feldschlüssel
gegen die Definition, `AppInstaller::rowRestrictions()` übersetzt Schlüssel in IDs und kompiliert den Baum gegen die
angelegte Tabelle neu (ein ungültiger Baum bricht ab, damit keine Rolle stillschweigend alles sieht); eine Kopie
(`asCopy()`) setzt die Schlüssel über die Abbildung aus `newKeys()` um. Im Änderungsplan ist ein geändertes
`row_access` **heikel** (`apps.update.notes.row_access`), `ChangeExecutor` ersetzt den Stand der Rolle. `Role::copyAs()`
kopiert die Einschränkungen der Ziel-App mit.
Rechte und ausgeblendete Menüs einer Rolle vergleicht der Plan als Menge (`ChangePlanner::canonicalRoles()`, B-294):
Eine andere Reihenfolge im Paket ist keine Änderung; `DefinitionParts::role()`, `AppDefinition` und `DraftCompiler`
schreiben die Rechte sortiert.

**Zeilenrechte im Schreibweg (B-020 Z3a, Nr. 39).** `App\DynamicData\RowAccess\RowWriteGuard` ist die Phase
„Zeilenrecht“ in `WritePhases`: `beforeSave` (Ändern, auch Wiederherstellen) und `beforeDelete` prüfen direkt nach
„nur lesbar?“ den **gespeicherten** Stand (`row_access.denied`), `afterSave` vor den Summen den **neuen** Stand
(`row_access.left_view`) und je geändertem Verknüpfungsfeld das Ziel (`row_access.target_hidden`, mit
`RowAccess::forScope()` der Zieltabelle wie die Auswahl im Formular; beim Kopieren nicht). Die Regel liefert
`RowAccess::forWrite($tabelle, $aktion)`: Klammerung *sehen* ∧ *ändern* je Rolle mit dem Recht der Aktion, Oder
darüber; hat die Person das Recht der Aktion gar nicht, filtert sie nicht – das Tabellenrecht prüfen die
Einstiegsstellen. Ist die Regel „alle“, gibt es keine Abfrage, sonst je Prüfung ein `exists()` über den Schlüssel in
der Transaktion (`system` 2 in `read-sites.json`). Ausgenommen sind `WriteOptions::checksRowAccess() === false`: die
System-Herkünfte `recompute`, `seed`, `numbering` und `withoutRowAccessCheck()` – gesetzt von `Recalculator::propagate()`
(Summen im Master), `Recalculator::follow()` (Felder des Haupt-Datensatzes, B-166), der Rücknahme eines Imports und `DataTable` nach `withoutAuthorization()`; verschachtelte
Schreibvorgänge erben die Option über `nested()`. Der Name ist bewusst nicht `withoutRowAccess()`, weil
Architekturtest 4 diesen Aufruf als Lesestelle zählt. Import, Sammeländerung (Probelauf), Rückgängig und Papierkorb
brauchen keinen eigenen Mechanismus: Die `BusinessRuleException` der Phase scheitert dort je Zeile bzw. Datensatz
wie jede andere Prüfung; der Import meldet sie mit Zeilennummer. Tests: `RowAccessWriteTest`.

**Formular einer Ansicht (B-265, Nr. 103).** Ein Menüeintrag „Datentabelle“ kann in `view_config` neben `columns`
die Listen `form` und `read_only` tragen (Feld-IDs; ohne `form` keine Einschränkung). `App\DynamicData\DataView::resolve($user,
$tabelle, $viewId)` ist die eine Stelle, die die Ansicht einer Person auflöst: Super-Admin und `custom_tables.update`
voll; `?view=` nur, wenn `Menu::visibleFor()` den Eintrag liefert; sonst Vorgabe, Vereinigung der sichtbaren
eingeschränkten Einträge oder `allReadOnly`. `DynamicFormBuilder::components(…, $view)` lässt nicht gezeigte Felder
weg und sperrt nur lesbare; die Aktionen der Datenseite (`DynamicRecordActions::create/edit/view/copy/history/rowActions`,
`RecordCopier`, `HistoryUndo`) reichen die Ansicht durch. Sammeländerung und Import bekommen `DataView::lockedNames($tabelle, $anlegen)` als `$locked` (Parameter
`locked` von `BulkRecordsWork` und `RecordImportWork`, `RecordImporter::fields/template/analyze/columns`), die Rücknahme
einer Sammeländerung prüft `BulkUndoActions::fitsView()`. Im Schreibweg trägt `WriteOptions::inView($view)` sie (nur eine
eingeschränkte; `nested()` und `WriteOptions::rule()` ohne), und `App\DynamicData\Write\ViewWriteGuard` prüft als
zweite Phase nach „nur lesbar?“ die gesetzten Felder (`DataView::blocked()`): Anlegen nicht leere Werte, Ändern
`getDirty()`; Ablehnung mit `BusinessRuleException` Code `dynamic.view_read_only`. Plugins (`DataTable`,
`formFields()`) kennen keine Ansicht; `WriteOptions` steht nicht im ApiManifest. In `saft-app/1` reisen `form` und
`read_only` im Ziel `data` als Feld-Schlüssel (`DefinitionParts::menu()`, `DefinitionObjects::menuTarget()`,
`AppInstaller` beim Kopieren). Tests: `DataViewTest`.

**Ändern und Löschen im Rollenformular, Knöpfe je Zeile (B-020 Z3b, Nr. 39).** `RowRestrictionFields` zeigt je Tabelle
mit einem Recht *Anlegen*, *Bearbeiten* oder *Löschen* ein zweites Feld `row_access_change.<tabelle>` (nicht
dehydriert, gespeichert über das erste) für `change_filter`; Zusammenfassung und Hinweise decken beide Bäume ab,
`RowRestrictionProbe::count()` liefert zusätzlich `changeable` über `RowAccess::ruleForPerson($person, $tabelle,
$sehen, $ändern)`. Die Knöpfe Bearbeiten, Löschen und Wiederherstellen in `DynamicRecordActions` fragen
`App\DynamicData\RowAccess\ChangeableRecords::allows($tabelle, $aktion, $datensatz, $livewire)`: Regel „alle“ oder
`RowAccess::changesAllVisible()` (jede Rolle mit *sehen* hat das Recht der Aktion ohne `change_filter`) – ohne
Abfrage; sonst **eine** Abfrage je Seite über die Schlüssel der geladenen Seite (`cachedTableRecords`, ohne Laden),
gemerkt je `RowAccess::writeSignature()` (gleiche Rollen mit beiden Rechten teilen die Abfrage; `flush()` macht die
Signatur ungültig). Lesestelle `system` in `read-sites.json`; der `RowWriteGuard` bleibt die Prüfung, die Knöpfe sind
nur Komfort. Ein bereits geöffnetes Formular bleibt sichtbar (die Aktion ist gemountet). Tests:
`RowAccessButtonsTest`. In `saft-app/1` steht die Einschränkung als `row_access[].change`/`change_formula`.

**Text in Einschränkungen (B-020 Z3c, Nr. 41).** Einzeiliger Text und Nummernkreis sind die Art
`RowFilterTypes::TEXT` mit `=`/`<>`. Verglichen wird ohne Unterscheidung von Gross- und Kleinschreibung, sonst genau,
über `QueryDialect::whereTextEquals($query, $spalte, $op, $wert)`: PostgreSQL `lower(spalte) = lower(?)`, MySQL und
MariaDB `CAST(LOWER(CONVERT(spalte USING utf8mb4)) AS BINARY)` auf beiden Seiten – sonst würde die Kollation der Spalte
Akzente und Leerzeichen am Ende übergehen. `<>` und `isblank()` behandeln einen leeren Text wie bei Auswahlfeldern.
Die Formelsprache selbst bleibt in den anderen Kontexten genau (Konformitätsfälle mit Unterschied nur in der
Schreibweise laufen nur im Kontext `row`). `RowFilterTextCheck::unmatched($baum)` liefert für den Hinweis im
Rollenformular die Vergleiche `=` ohne Treffer in der Tabelle des Felds (Lesestelle `system`). Ein neuer Dialekt
braucht `whereTextEquals()` und muss `formula-conformance.json` bestehen.

**Auswahl: Kontext Auswahl der Formelsprache (B-142 P1a.1, Nr. 52).** Eine Menge von Datensätzen bestimmt eine
Formelbedingung im Kontext `select` (`FormulaContextKind::Selection`), Einzelheiten in
[FORMULA_SPEC.md](../concept/FORMULA_SPEC.md) Abschnitt 16. `App\DynamicData\Selection\SelectionAnalyzer::analyze($tabelle,
$formel, asPerson: true)` teilt die Bedingung an den obersten `and`-Gliedern, rechnet feste Teile vorab aus (`today()`,
`now()`, `add_days()` auf festen Werten) und liefert eine `Selection` mit Vorfilter (Bäume für den
`RowFilterCompiler` im Modus Auswahl: berechnete Felder als Spalten, Feld gegen Feld für Zahl und Datum per
`whereColumn`, Auswahlwerte ohne Gross-/Kleinschreibung) und Nachfilter (ASTs für `Evaluator::evaluateCondition()`,
Text ohne Gross-/Kleinschreibung). `class()` nennt *ganz übersetzbar*, *gemischt* oder *nur PHP*, `notes` je
Nachfilter-Glied den Grund. `isblank()`, `exists()`, `notexists()`, `user()` und lange Pfade gibt es nur im Vorfilter;
`notexists()` (`whereNotExists`) und `isblank()` auf Dateifeldern (`RowFilterTypes::FILE`) nur in der Auswahl, nicht
im Zeilenrecht (B-226). Im Namen einer
Person filtern Pfade und `exists()` nach ihren Zeilenrechten (`RowFilterContext::forSelection()`), jede genannte
Tabelle braucht *sehen*, Aggregate im Nachfilter sind gesperrt (B-210). `SelectionQuery` führt aus: `query()`,
`constrain()` (Vorfilter an eine vorhandene Abfrage), `matches()` (Nachfilter je Datensatz) und `count()` (genau bis
`APP_DATA_BULK_MAX` Kandidaten, sonst `atMost`); Lesestelle `person`. Den Sprunglink baut
`DynamicDataPage::urlFor($tabelle, where: $formel)`; der Filter `SelectionFilter` (`_selection`) gilt nur in der
vorübergehenden Ansicht. Eine neue Funktion für diesen Kontext steht zuerst in der Spalte „Auswahl“ der Matrix
(`FormulaSpecTest`) und bekommt Konformitätsfälle mit `select` und `class`; der Konformitätstest rechnet jeden Fall
gemischt und, wo möglich, ganz in PHP und vergleicht.

**Befehlskatalog (B-142 P1a.1, Nr. 47, 53, 55).** Was Prozesse, der Assistent, Plugins und später REST und MCP in der
Fachanwendung tun, ist ein Befehl: eine Klasse mit `App\Commands\Command` (`key()` als `familie.name`, `label()`,
`describe($eingabe)`, `inputSchema()`, `outputSchema()`, `effect()`, `trial()`, `undo()`, `dataLevel()`,
`authorize($eingabe, $kontext)`, `run($eingabe, $kontext)`), eingetragen in `config/commands.php`. Ausgeführt wird nur
über `CommandExecutor::run($schluessel, $eingabe, $kontext)`: Eingabe gegen das Schema prüfen und Vorgaben einsetzen
(`CommandInputException`, Code `commands.invalid_input`), `authorize()`, `run()`, Ausgabe gegen das Ausgabeschema
prüfen (ein Verstoss ist ein `LogicException`, also ein Fehler im Befehl). Schemata sind JSON-Schema in der Teilmenge
von `App\Commands\Schema\SchemaValidator` (`type`, `properties`, `required`, `additionalProperties`, `items`, `enum`,
Grenzen, `default`); andere Schlüsselwörter sind ein Fehler. Das Ausgabeschema nennt an **jeder** Eigenschaft die
Datenstufe `x-data-level` (0 Metadaten, 1 Statistik, 2 Auswahlwerte, 3 Datensätze und Schlüssel; Enum `DataLevel`);
`dataLevel()` ist die kleinste davon. `CommandOutputSchemaTest` prüft das für jeden eingetragenen Befehl, auch in
`items` und `additionalProperties`. Der Befehl liefert in `CommandResult` **eine** vollständige Ausgabe und filtert nie
selbst; die Sicht für ein Modell leitet der Projektor `App\Commands\ModelView` ab (Nr. 53, 62). Dafür kennzeichnet das
Ausgabeschema Anzahlen von Datensätzen mit `x-count: true` und Werte eines Felds (z. B. `min`, `max`) mit
`x-field-value: true`; ein Befehl, der über Datensätze einer Tabelle zählt, nennt sie in `table` und die Tabellen, aus
denen seine Bedingung liest, in `reads` (`RecordCommand::reads()`). Ist eine davon personenbezogen oder unbekannt,
werden Anzahlen von 1 bis unter der Schwelle zu „fewer than n“ und Feldwerte gelten als Stufe 3. Die Karte für die Person (`Card` mit `CardKind`,
geschlossener Satz nach Nr. 53) ist ein Verweis aus Art, Titel und Auswahl bzw. Datensatz; `Card::url()` löst ihn mit
den aktuellen Rechten auf und liefert für eine ganz übersetzbare Auswahl den Sprunglink `?where=`, sonst `null`.
`CommandContext::person()` ist bis P1a.2 der einzige Handelnde (die angemeldete Person). Die lesenden Befehle unter
`App\Commands\Records` lesen über die Auswahl (`SelectionAnalyzer`, `SelectionQuery`) bzw. in `RecordCommand`
(Lesestelle `person`); `record.statistics` rechnet mit dem Query Builder und verlangt eine ganz übersetzbare Auswahl.
Ein neuer Befehl braucht Texte in `lang/*/commands.php` und Tests mit einer eingeschränkten Rolle.

**Läufe: `saft-process/1` und die Engine (B-142 P1a.2, Nr. 39, 47–53).** Ein Lauf ist eine Definition der Art `run`
in `process_definitions` (Schlüssel, Name und Beschreibung je Sprache, aktiv, `current_version`) mit Versionen in
`process_versions` (JSON-Dokument, Prüfergebnis, deklarierte Wirkung, `approved_by`/`approved_at`).
`ProcessDefinition::revise($dokument, $person)` legt nur bei geändertem Inhalt eine neue Version an (Vergleich mit
sortierten Schlüsseln); der Schlüssel ist nach dem Anlegen fest, weil daraus das Recht `processes.run.<key>` entsteht
(`ProcessPermissions::sync()` beim Speichern). Das Format steht in `App\Processes\ProcessFormat`: Wurzel `format`,
`kind`, `key`, `trigger` (bisher nur `manual`), `params` (`name`, `type` `date|number|text|boolean`, `default`,
`required`, `label` je Sprache), `effect`, `limits` (`max_records`, `max_notifications`,
`expire_hours`) und `steps` mit den Blöcken `select`, `preview`, `foreach`, `command`, `if`.

- **`ProcessValidator::validate($dokument, $appId)`** prüft gegen das Datenmodell der App und liefert
  `ProcessValidation` mit Fehlern und Warnungen je Pfad (`steps[2].do[0].values.mahnstufe`). Die Auswahl prüft der
  `SelectionAnalyzer` (Kontext Auswahl), Werte und Bedingungen `ProcessExpressions` (Kontext Prozess, FORMULA_SPEC
  §17): `param(name)` und `@name.feld` sind feste Teile, Felder des Treffers Feldwerte; `user()`
  und `has_role()` sind abgelehnt. `verknüpfung.feld` liest ein Ablauf für alle mit der deklarierten Wirkung, ein
  persönlicher oder einmaliger mit den Rechten der Person (ARCHITECTURE Nr. 119): Geben Sie dem Prüfer dann mit `actor`
  die handelnde Person mit, ohne sie prüft er nur den Aufbau. Die Wirkung leitet der Prüfer aus den Blöcken ab und vergleicht sie mit `effect`.
  `ProcessScope::bind()` markiert den Wert eines Parameters `record` mit seiner Tabelle (`ProcessScope::RECORD_MARK`);
  nur so nimmt `RowFilterAnalyzer` im Kontext Auswahl `id = param(x)` an (B-229, Nachtrag zu ARCHITECTURE Nr. 63), und
  `RowFilterCompiler` vergleicht dann die Schlüsselspalte (`keyColumn()`). Wer `withParam()` für einen solchen
  Parameter aufruft, gibt die Tabelle mit. Auch `param(x).feld`, über Verknüpfungen auch mehrstufig, ist ein fester
  Teil (B-234): Der Parser legt den Pfad als `param_path` an den Aufruf `param`, `ProcessScope` liest jeden Datensatz
  entlang des Pfads einmal je Lauf (mit Zeilenrechten bei `ProcessScope(asPerson: true)`, wie der Runner es für
  Vorschläge und persönliche Läufe setzt, sonst ohne), und `readTables()` nennt die gelesenen Tabellen, aus denen
  `ProcessValidator` das Lesen für die Wirkung ableitet.
- **Verweise (B-142 P5.2, ARCHITECTURE Nr. 98):** Während `ProcessReferences::collect($prüfung, $umbenennen)` melden
  die Prüfer, welche Tabellen und Felder ein Dokument nennt. Formeln und Texte melden `ProcessExpressions` und
  `RuleExpressions` selbst (`compile()`, `simple()`, `selection()`, `interpolate()` je Sprache); `FormulaReferences`
  liest dafür den ungebundenen Baum mit Grundtabelle und `ProcessScope` (eigene Felder, Pfade, Kind-Tabellen,
  `@name.feld`, `param(x).feld…`, `me('t').feld`). Feldnamen ausserhalb von Formeln meldet der Prüfer an ihrem Pfad:
  `field($tabelle, $name, $pfad)` bzw. `references()->name($pfad, $tabelle, $name, key: true)` für Schlüssel von
  `values`/`set`. **Wer einen Block oder Befehl ergänzt, der Felder per Name nennt, meldet sie so**, sonst fehlen sie im
  Reiter „Verwendet in“ und werden beim Umbenennen nicht nachgeführt (CONFIG_PERSPECTIVE §8 Nr. 3). Mit `$umbenennen`
  entstehen die Änderungen gleich mit (`ReferenceSet::apply()`); Werte unter den Schlüsseln `ReferenceSet::STRUCTURE`
  (`id`, `as`, `name` …) ändert SAFT nie. `ProcessUsages` nutzt das für den Reiter (`of()`), die Sperre beim Löschen
  (`blockingField()`, `blockingTable()`, `warningsForField()`) und das Umbenennen (`renamePlan()` vor,
  `applyRename()` nach dem Umbenennen der Spalte in `DynamicSchemaService::updateField()`).
- **`ProcessApproval`**: `approve($version, $person)` verlangt *Prozesse: verwalten* und jedes Recht der Wirkung
  (`missingRights()`); `problem($version)` prüft neu (Person aktiv, Rechte, Wirkung, Datenmodell), `invalidate()`
  schaltet die Definition nur beim Wechsel von aktiv auf inaktiv aus (Grund in `approval_problem`), hält ihre offenen
  Instanzen fest (`ApprovalHold`, `approval_hold`), schreibt bei Regeln eine Zeile `invalidated` in `rule_runs` und
  benachrichtigt die Verwalter mit Link (B-225, ARCHITECTURE Nr. 83).
- **Sofortige Prüfung der Freigabe (B-225):** `ApprovalTriggers` hört auf entzogene Rechte und Rollen
  (spatie-Ereignisse, `permission.events_enabled`), gelöschte Rollen und Rechte, deaktivierte oder gelöschte Konten,
  deaktivierte Apps und Änderungen an Tabellen und Feldern und meldet Personen bzw. Apps an `ApprovalWatch` (scoped).
  Der Sammler prüft nach der Antwort (`defer()`) je Definition einmal; in Tests ruft man `flush()` selbst. Rechte und
  Rollen ändert Code nur mit den Methoden von spatie (`revokePermissionTo()`, `removeRole()` …), nicht über
  `roles()`/`permissions()` mit `attach`/`detach`/`sync` (**Architekturtest 12**); wer an spatie vorbei speichern muss
  (Filament-Formulare), meldet danach `ApprovalWatch::role()` bzw. `user()`. Der `ProcessRunner` prüft vor jedem Stück,
  `ProcessService::confirm()`/`resume()` lehnen eine festgehaltene Instanz mit `processes.approval_hold` ab.
- **`ProcessService`**: `start($definition, $eingabe, $person)` (Recht, aktiv, Freigabe, eine offene Instanz je Lauf,
  Parameter über `params()`), `confirm($instanz, $abgewählt, $person)`, `resume()`, `cancel()`; jede Aktion startet
  bzw. treibt die Arbeit `ProcessWork`. Abwählen lassen sich nur Treffer, die die Person sieht.
- **`ProcessRunner`** führt ein Stück aus: `select` friert die Treffer mit ihrer Version in `process_instances.hits`
  ein, `preview` hält an (Zustand `waiting`), `foreach` verarbeitet je Treffer eine Transaktion über
  `RecordWriter::batch()` mit Herkunft `process` und optimistischer Sperre aus der Vorschau. Gehandelt wird mit dem
  Akteur **deklarierte Wirkung** (`CommandContext` mit `DeclaredEffect`), nicht mit der Person; `WriteOptions::process($lauf, true)`
  schaltet für ihn die Phase Zeilenrecht im RecordWriter ab (Nr. 39), und nur der Runner darf so handeln
  (`ArchitectureTest::test_only_the_process_runner_acts_with_a_declared_effect`). Jeder Schritt steht in
  `process_steps` (Block, Treffer, Befehl, Zustand, Dauer, bei Fehlern Code und Feld, nie Werte); ein Neustart nach
  Abbruch überspringt, was im Journal schon steht. `ProcessBudget` zählt die Grenzen.
- **Sichten:** `ProcessSummary::lines($dokument, $beschreibung)` erzeugt die Zusammenfassung in Sätzen (Startdialog und
  Resource; mit `manualStart: false` ohne „Wird von Hand gestartet.“), `RuleSummary::lines()` die einer Regel. Beide
  nehmen den Klartext für Tabellen, Felder, Parameter und Werte aus `SummaryText`; eine Zeile kann `detail` tragen
  („Genaue Bedingung“), `SummaryText::inline()` hängt sie an, wo sich nichts aufklappen lässt. Ein neuer Block oder
  Befehl bekommt seinen Satz in `ProcessSummary::sentence()` bzw. `command()` und Texte unter `processes.summary.*`
  in allen vier Sprachen. `Card::preview()` und `Card::instance()` sind die Karten eines Laufs; `Card::url()` führt auf die
  Instanzseite bzw. mit `?process=<uuid>` auf die Datenansicht. Diese Ansicht filtert `ProcessHitsFilter` auf die
  eingefrorenen Treffer, mit den Zeilenrechten der Person; sie wird nicht gespeichert.
- **Ablaufbild (B-287, ARCHITECTURE Nr. 120):** `ProcessSummary::tree($dokument)` liefert den Blockbaum mit denselben
  Sätzen; `lines()` entsteht aus demselben Baum. `FlowDiagram::forDocument()` bzw. `::forInstance()` ergänzt Symbole und
  den Stand aus `InstanceProgress` (Protokoll und Position). Ein neuer Block mit eigenen Schritten braucht seine Zweige in
  `ProcessSummary::nodes()` und ein Symbol in `FlowDiagram::ICONS`; `FlowDiagramTest` vergleicht Bild und
  Zusammenfassung in allen Sprachen, nehmen Sie ihn dort in `everyBlock()` auf. Ansicht: `filament.processes.diagram`,
  auf der Instanzseite im Livewire-Baustein `ProcessFlowDiagram`.
- **Oberfläche:** Resource `ProcessDefinitions` (JSON mit Prüfergebnis, Zusammenfassung, Wirkung, Freigeben,
  Instanzen), `StartProcessAction`, Resource `ProcessInstances` mit dem Livewire-Baustein `ProcessInstanceMonitor`
  (Vorschau, Bestätigen, Abbrechen, Fortsetzen) und `ProcessStepsTable`; Menü `automation.runs` (Migration 123).
- **Tests:** `tests/Feature/Processes` mit `ProcessTestCase` (Tabelle mit Mahnfeldern, Mahnlauf, `drive()` treibt die
  Arbeit bis zum Wartepunkt); Browser `ProcessRunsTest`. Ein vollständiges Beispiel ist
  `MusikschuleDemoSeeder::dunningRun()`.

**Rücknahme, persönliche Läufe, Zeitplan (B-142 P1b.1, Nr. 50, 51).**

- **Rücknahme:** eine gemeinsame Arbeit `UndoWork` mit Quellen (`UndoSource`): `BulkUndo` für die Sammeländerung,
  `ProcessUndo` für eine Instanz. `UndoLog` liest die alten Werte je Kennung aus dem Änderungsprotokoll; die Instanz
  ist der Kopf (`undone_at`, `undone_by`, `undo_result`, Zustand `undone`), keine eigene Instanz. `ProcessUndo::problem()`
  nennt, warum nicht (Recht, offen, schon zurückgenommen, ohne Protokoll, Tabelle wiederhergestellt). Das Protokoll
  nennt Felder beim Namen von damals; `UndoLog::logged()` ordnet sie über `FieldNameHistory` dem heutigen Feld zu
  (Umbenennen, Anlegen und Löschen von Feldern stehen selbst im Protokoll, B-284, Nr. 102). Was es nicht mehr gibt
  oder inaktiv ist, steht in `lost` und im Ergebnis unter `lost_fields`.
- **Persönliche Läufe:** `PersonalProcesses` (`create`, `save`, `copy`), `ProcessValidator::validate(…, personal: true)`
  (Grenze `max_records` Pflicht, `notify` nur an `starter`, keine Wirkung), `CommandContext::forPersonal()` – Runner und
  Rücknahme handeln mit den Rechten und Zeilenrechten der Eigentümerin. `ProcessNotices` meldet Eingriffe der Verwaltung.
- **Zeitplan:** Aufgabenart `ProcessStartTask` (`process_start`, Parameter `definition` = UUID) ruft
  `ProcessService::startScheduled()`; Herkunft `ProcessInstance::SCHEDULE`, ein Lauf für alle ohne Person, ein
  persönlicher als Arbeit der Eigentümerin. `ProcessSchedule` findet die Aufgaben eines Laufs, setzt den Zeitplan der
  Eigentümerin (`setPersonal`), lässt ihn beim Abschalten ruhen (`pause`) und löscht ihn mit dem Lauf. `schedule.preview`
  (`wait` | `skip`) prüft der Validator, der Runner wertet es am Block `preview` aus.
- **Verfallen (B-223):** `process_instances.expires_at` setzt der Runner beim Eintritt in `waiting` bzw. `paused`
  (`ProcessExpiry::deadline()`: `limits.expire_hours` oder `AppSettings::$process_expire_hours`), `confirm()`/`resume()`
  leeren es mit einem bedingten Update, das eine gleichzeitig abgelaufene Instanz nicht mehr fortsetzt (Code
  `processes.expired`). `ProcessExpiry::expire()` bricht unter Zeilensperre ab, schreibt die Protokollzeile mit dem
  Pseudo-Block `ProcessExpiry::BLOCK` (`~expired`, kein gültiger Block-Schlüssel) und den Codes
  `processes.preview_expired`/`processes.paused_expired` und meldet über `ProcessNotices::expired()`. Aufgerufen von der
  System-Aufgabe `ProcessExpireTask` (`process_expire`), von `ProcessService::open()` (ohne Cron), beim Bestätigen und
  Fortsetzen und beim Öffnen der Instanzseite. `ProcessDefinition::openInstance()` zählt abgelaufene Instanzen nicht;
  `ProcessInstance::displayStatus()` liefert für die Anzeige `expired` („Verfallen“), gespeichert wird das nie.
- **Tests:** `ProcessUndoTest`, `PersonalProcessTest`, `ProcessScheduleTest` (auch über den Web-Cron), `ProcessExpiryTest`.

**Mengen und Belege (B-142 P1b.2, Nr. 47–50, 52, 63).**

- **Befehle:** `record.update_where` (Befehl, `RecordUpdateWhere::max()` = `commands.set_max`), `record.create_each`
  (kein Befehl des Katalogs, sondern ein Schritt des Runners: Kinder über `ProcessFormat::childRelation()`, je Kind
  `record.create`, danach `then` als `record.update` am Kind) und `document.generate` (`DocumentGenerate`,
  `DocumentGenerator` mit der Wirkung als Akteur, `RecordContext` im Systemmodus). `as` am `foreach` macht den Treffer
  als `@name` greifbar (`ProcessScope`).
- **Sammeldatei:** `CommandContext::withCollector()` gibt jedes Dokument eines Blocks mit `collect` an `ProcessFiles`
  (`processes/<uuid>/parts/<block>/<treffer>.pdf`); vor *Erledigt* fasst `ProcessFiles::assemble()` die Teile der
  erledigten Schritte über `DocumentBatch::assemble()` zusammen und schreibt `process_instances.files` (Migration 131).
  Herunterladen über `ProcessFileController` (Route `processes.file`, Policy `download`), aufräumen in
  `WorkPruneTask::pruneProcessFiles()`.
- **Parameter `record`:** `ProcessFormat::RECORD_PARAM`; `StartProcessAction::recordSelect()` bietet die für die Person
  sichtbaren Datensätze an, `ProcessService` prüft den Wert mit ihren Zeilenrechten, `ProcessStartTask` überspringt
  den Zeitplan (`tasks.results.process_record_param`).
- **Auswahl:** `RowFilterAnalyzer` und `RowFilterCompiler` lassen im Auswahlmodus eine Verknüpfung `=`/`<>` mit einem
  festen Schlüssel zu (Nr. 63); Zeilenrechte bleiben ohne.
- **Rücknahme:** `ProcessUndo` nimmt `document.generate` nur mit Ablage auf, ordnet die Datensätze nach ihrem
  frühesten Schritt (Kinder vor dem Haupt-Datensatz) und meldet bleibende Dokumente; `UndoLog` übergeht berechnete
  Felder.
- **Tests:** `ProcessSetCommandsTest`, `ProcessDocumentsTest`, `ProcessRecordParamTest`,
  `DemoSeedersTest::test_musikschule_invoice_run_…`. Ein vollständiges Beispiel ist
  `MusikschuleDemoSeeder::invoiceRun()`.

Plugins starten Läufe noch nicht; ein Befehl `process.start` kommt mit einer späteren Etappe.

**Assistent · Daten: Laufzeit (B-051 A1a, Nr. 51, 53, 56, 57).** Der Werkzeug-Kreislauf liegt bei SAFT, nicht beim
Anbieter-SDK:

- **Nachrichtenmodell** in `App\Ai\Agent`: `AgentMessage` mit Blöcken (`TextBlock`, `ToolUseBlock`, `ToolResultBlock`,
  `DocumentBlock`, `ImageBlock`), `ToolDefinition`, `AgentReply` (Stop-Grund, Verbrauch). Die Schnittstelle
  `AgentClient::turn($system, $tools, $messages, $answer)` ist anbieterneutral; `AnthropicAgentClient` übersetzt (eigene
  Schlüssel `x-…` im Schema werden entfernt, das letzte Werkzeug bekommt den Cache-Punkt). Mit `$answer = true` muss
  das Modell antworten und darf kein Werkzeug rufen (beim Anthropic-Client `tool_choice: none`); die Werkzeuge gehen
  trotzdem mit, weil der Verlauf Aufrufe enthält und der Zwischenspeicher sie braucht. In Tests ersetzt
  `Tests\Fakes\FakeAgentClient` den Anbieter (`text()`, `tool()`, `fail()`, mitgeschnittene `calls`).
- **Sitzung und Runde:** `AssistantSession` (Person, App, Modus, Kontext, Verbrauch) mit `AssistantMessage` (Blöcke im
  JSON, Art `answer`, `question`, `error`). Jede Frage startet die Arbeit `AssistantTurnWork` (`assistant_turn`); ein
  Schritt ist ein Modellaufruf mit den Werkzeugen danach (`AgentLoop::step`). Grenzen in `config/ai.php` unter
  `agent` (`max_model_calls` 12, `max_tool_calls` 20, `history_turns`); der letzte erlaubte Modellaufruf geht mit
  `$answer = true`. Endet eine Runde trotzdem an einer Grenze, hängt `DataAssistant` die Karten der Runde an die
  Fehlermeldung (`assistant_chat.errors.limit`).
- **Profil und Werkzeuge:** `AgentMode` (heute nur `data`, Recht `assistant.data` je App), `DataProfile` (Anweisungen,
  App-Beschreibung und App-Handbuch, höchste Datenstufe). `ToolRegistry` wählt die Werkzeuge nach Modus und
  Datenstufe: `schema`, `pages`, `validate`, `ask_user`. Ein Werkzeug (`AgentTool`) hat ein JSON-Schema als Eingabe;
  SAFT prüft die Eingabe mit dem `SchemaValidator`, bevor es läuft, und gibt Fehler als `tool_result` mit Code zurück
  (`invalid_input`, `unknown_tool`, `forbidden`, Code der `BusinessRuleException`). Die Werkzeuge gelten mit den
  Rechten der Person (`DataAccess::current`, `PersonSchema`, `PersonMenu`); `ArchitectureTest` verbietet unter
  `app/Ai` das Umgehen der Rechte.
- **Antwort:** Links `[Text](page:KEY)` ersetzt `DataAssistant::html()` durch Menüeinträge der Person; unbekannte
  Schlüssel und Links nach aussen werden Text. Die Oberfläche ist `App\Livewire\AssistantChat` im Fenster
  `saft-data-assistant` hinter dem eigenen Knopf mit Stern (seit P6a.2a; vorher zweiter Reiter hinter **?**).
- **Tests:** `tests/Feature/Ai/DataAssistantTest.php`, `tests/Unit/Ai/AnthropicAgentClientTest.php`.

**Assistent · Daten: Zahlen, Karten, Budget (B-051 A1b, Nr. 53, 55, 57, 62).**

- **Befehle als Werkzeuge:** `App\Ai\Tools\CommandTool` macht einen Befehl des Katalogs zum Werkzeug
  (`RecordCountTool` → `record_count`, `RecordStatisticsTool` → `record_statistics`; Unterstrich statt Punkt, weil der
  Anbieter keine Punkte erlaubt). Es führt den Befehl über den `CommandExecutor` als die Person aus und gibt dem Modell
  nur die Sicht des Projektors (`ModelView::project()` mit der Höchststufe aus `AgentContext::$maxLevel` und
  `AiConfig::personalThreshold()`).
- **Karten:** `AgentLoop` vergibt je Sitzung Kennungen `c1`, `c2`, … und legt die Karte mit genauer Zahl in
  `ToolResultBlock::$meta['card']` ab (geht nie an den Anbieter). Das Modell schreibt `[[card:c1]]`;
  `DataAssistant::html()` setzt `livewire.partials.assistant-card` ein, mit Link aus `Card::url()` nach den aktuellen
  Rechten; unbekannte Kennungen fallen weg.
- **Grenzen und Audit:** Token-Budget je Sitzung `AppSettings::$ai_session_token_budget` (`AgentLoop::overBudget()`),
  Modell je Assistent über `AiPurpose` und `AiConfig::model($purpose)`; Clients bekommen den Zweck mit
  `withPurpose()` (auch `ChatClient` und `AssistantClient`; die Attrappen schneiden `purposes` mit).
  `AiUsage::log(..., tools:)` schreibt die Zahl der Werkzeugaufrufe.
- **Personenbezogen:** `CustomTable::isPersonal()` (Spalte `is_personal`), in `saft-schema/1` und `saft-app/1` als
  `personal` der Tabelle; `SelectionAnalyzer::touchedTables()` liefert die Tabellen, die eine Bedingung liest.
- **Tests:** Referenzanfragen in `tests/Feature/Ai/DataAssistantReferenceTest.php` (`FakeAgentClient::tool()` und
  `results()`), Projektor in `tests/Feature/Commands/ModelViewTest.php`, Kennzeichnung in
  `tests/Feature/DynamicData/PersonalTablesTest.php`.

**Assistent · Daten: Läufe vorschlagen (B-051 P6a.1a, Nr. 51, 54, 65).**

- **Entwurf in Schritten:** `App\Ai\Proposals\RunProposal` (Vorschlagstyp „Lauf“) hält den Entwurf in
  `assistant_sessions.draft`: eine Auswahl (`select` „auswahl“) und einen Block `foreach` („je_treffer“). Die Werkzeuge
  `draft_select` (Name, Tabelle, Bedingung; zählt über `record.count`), `draft_step` (Schritt je Treffer setzen,
  ersetzen, entfernen) und `draft_check` (Prüfung und Probelauf) antworten mit dem Prüfergebnis mit Pfad und Code;
  `propose_process` legt den Vorschlag an, mit `after` als nächsten Schritt nach einem fertigen Lauf der Sitzung.
  `process_status` und `process_pause` rufen die gleichnamigen Befehle. Das Modell spricht einen Lauf nur über die
  Kennung seiner Karte an (`c1`, …), `RunReference` löst sie auf; die UUID sieht es nie.
- **Vertrag:** `ProposalType::propose()` (vorher `apply()`) legt den Vorschlag an und gibt die Karte zurück; es wendet
  nichts an, ausgeführt wird erst nach der Freigabe.
- **Engine:** `ProcessService::propose($user, $appId, $document, $session, $after)` prüft mit
  `ProcessValidator::validate(…, proposal: true)`, friert die Treffer ein, macht über `ProcessTrial` einen Probelauf
  (höchstens `ProcessTrial::SAMPLE` = 20 Treffer, zurückgerollt) und schlägt `limits.max_records` vor.
  `approve($instance, $user, $limits, $deselected, $confirmed)` verlangt die Bestätigung jedes heiklen Schritts
  (`ProcessService::RISKY`: `record.delete`, `record.update_where`), `reject()` verwirft, `pause()` hält an.
  Migration 135 ergänzt `process_instances` um `definition`, `assistant_session_id`, `parent_id`, `proposal` und
  `approved_at`; Zustände `proposed`, `rejected`, `replaced`, Herkunft `assistant`. `ProcessInstance::head()` ist der
  erste Lauf einer Folge, dessen Kennung `assistant:<uuid>` alle Glieder teilen.
- **Rechte:** `ProcessInstancePolicy` – steuern (`update`) nur die Person, zurücknehmen (`undo`) nur am ersten Lauf,
  anhalten und abbrechen (`cancel`) auch die Verwaltung.
- **Oberfläche:** Freigabe, Verwerfen und Anhalten im `ProcessInstanceMonitor`, Liste
  `ListAssistantRuns` mit dem Trait `RunListTabs`, Karte `livewire.partials.assistant-card`.
- **Tests:** `tests/Feature/Processes/AssistantProposalTest.php`, `AssistantProposalPageTest.php`,
  `ProcessInstanceCommandsTest.php`, `tests/Feature/Ai/DataAssistantRunTest.php`, im Browser LAU-15 bis LAU-20 in
  `tests/Browser/ProcessRunsTest.php`.

**Assistent · Daten: Auswahlkarte, für mich speichern, Antrag (B-051 P6a.1b, Nr. 51, 53, 65, 66).**

- **Auswahlkarte:** Das Werkzeug `App\Ai\Tools\ChooseRecordTool` (`choose_record`: `table`, `where`, `question`;
  Stufe 1) zählt über `record.count`, gibt `Card::selection()` zurück und beendet die Runde (`AgentLoop::ENDS_TURN`
  neben `ask_user`). `App\Ai\RecordChoices` liest die Zeilen der Karte (höchstens `LIMIT` = 20) über `record.search`
  als die angemeldete Person, mit der Bezeichnung wie im Startdialog; nichts davon geht an das Modell.
  `DataAssistant::choose($user, $session, $card, $key)` nimmt nur eine Wahl auf der Karte an, mit der die letzte Runde
  endete (`openSelection()`), und nur einen Treffer, den die Karte jetzt zeigt; Livewire-Methode
  `AssistantChat::choose()`, Ansicht `livewire.partials.assistant-selection-card`.
- **Verweis:** Die Wahl wird eine Nachricht der Person mit einem `TextBlock`, dessen `$meta['choice']` Karte, Verweis,
  Tabelle und Schlüssel hält. `TextBlock::$meta` geht wie `ToolResultBlock::$meta` nie an den Anbieter; das Modell
  liest nur den Text mit dem Verweis `r1`, `r2`, … `App\Ai\Tools\RecordReference` sammelt die Wahlen der Sitzung
  (`choices()`), löst einen Verweis auf (`resolve()`, sonst `assistant.record_unknown`) und vergibt den nächsten
  (`next()`).
- **Rückfluss:** `draft_select` nimmt `params: [{name, label, ref}]` (höchstens drei) und setzt je Eintrag einen
  Parameter `record` mit der Tabelle der Wahl; die Bindung Parameter → Verweis speichert `RunProposal::store()` im
  Entwurf (`bindings`), die Definition enthält keinen Schlüssel. `draft_check` und `propose_process` lösen die
  Bindungen mit `RunProposal::boundParams()` auf; `ProcessService::propose(…, $params)` prüft sie wie im Startdialog,
  `approve()` prüft sie erneut (`processes.param_invalid`). Der Prüfer lässt im Vorschlagsmodus nur Parameter der Art
  `record` zu (`proposal_param`).
- **Für mich speichern:** `PersonalProcesses::fromInstance($instance, $user, $name, $description, $maxRecords,
  $preview)` baut mit `fromProposal()` die Definition (Grenze, Parameter als Pflicht, auf Wunsch Block `preview` mit
  der Kennung `PersonalProcesses::PREVIEW_ID` nach der Auswahl), legt den persönlichen Lauf an, setzt
  `source_instance_id` und protokolliert `saved_from`. Oberfläche: `SaveForMeAction` auf `ViewProcessInstance`
  (`?action=save_for_me` öffnet sie direkt), Anzeige „Gespeichert als“.
- **Parameter beim Speichern (B-228, Nachtrag zu Nr. 51):** `App\Processes\ParamSuggestions::suggest($document,
  $reference)` nennt feste Werte der Definition als Kandidaten (Name, Art, Bezeichnung in allen Sprachen, Vorgabe,
  vorgewählt, Stellen); `apply($document, $chosen, $reference, $locale)` prüft jede gewählte Vorgabe mit
  `ProcessExpressions::constant()` (`FieldRuleException` `processes.param_default`), setzt `param(name)` an den
  Positionen ein, die der Parser meldet (`pos`), und hängt die Parameter an. Bezugszeitpunkt ist
  `PersonalProcesses::reference($instance)` (`started_at`). `fromInstance(…, $params)` nimmt die gewählten je Name;
  `fromProposal()` macht nur Parameter „Datensatz“ zur Pflicht. Der Dialog zeigt sie als festen Repeater `params`.
  Tests: `tests/Feature/Processes/ParamSuggestionsTest.php`, `AssistantSaveRequestPageTest.php`, im Browser LAU-29 und
  LAU-30.
- **Antrag:** `App\Processes\ProcessRequests` mit `request()`, `withdraw()`, `accept()` (Kopie der beantragten Version
  über `PersonalProcesses::copy(…, personal: false, version: …)`) und `decline()` (Begründung Pflicht,
  `FieldRuleException` auf `reply`); `canDecide()` heisst Läufe der App verwalten. Text höchstens `MAX_TEXT` = 2000
  Zeichen. Zustände als Konstanten `ProcessDefinition::REQUEST_*`, `hasOpenRequest()`; Mitteilungen über
  `ProcessNotices::requested()` und `requestDecided()`. Oberfläche: `ProcessRequestActions` (Seiten Ansehen und
  Bearbeiten), `ProcessRequestSection` („Herkunft und Antrag“), Filter `requests` in `ProcessDefinitionsTable`.
  Migration 136.
- **Plugin-API:** unverändert 1.19; keine der neuen Klassen steht im `ApiManifest`.
- **Tests:** `tests/Feature/Ai/DataAssistantChoiceTest.php`, `tests/Feature/Processes/AssistantSaveRequestTest.php`,
  `AssistantSaveRequestPageTest.php`, im Browser LAU-21 bis LAU-27 in `tests/Browser/ProcessRunsTest.php`.

**Formular-Assistenten als Chat (B-211, Nr. 67).** Die Assistenten für Auswertungen, Tabellen und Dokumentvorlagen
(`ReportAssistant`, `TableAssistant`, `TemplateAssistant`) bleiben, wie sie sind; nur ihre Oberfläche ist gemeinsam:

- **Trait** `App\Filament\Concerns\ChatsWithAssistant` für die Seite, die den Editor hält (`ReportDesigner`,
  `CreateCustomTable`, `EditCustomTable`, über `AssistsDocumentTemplate` die Vorlagen-Seiten). Die Seite liefert
  `assistantName()` (`reports`, `tables`, `tables_edit`, `templates`), `assistantSubject()` (Kennung des gespeicherten
  Gegenstands, beim Anlegen `null`), `assistantAvailable()`, `assistantTexts()` und `assistantTurn($user, $prompt,
  $history)`: Sie fragt ihren Assistenten, übernimmt einen gültigen Vorschlag selbst in den Editor und gibt ein
  `App\Ai\FormAssistant\FormAssistantTurn` zurück (Status, Text, Verlauf, Zeilen, `applied` oder `pending`). Optional
  `assistantSnapshot()`/`restoreAssistantSnapshot()` für **Rückgängig**, `applyAssistantPending()` und
  `afterAssistantApplied()` für einen Vorschlag mit **Übernehmen** (Tabelle anpassen), `afterAssistantReset()`.
- **Bestätigen:** Nach einer Rückfrage (`assistantAwaitsAnswer`) wird ein leeres Feld zu `assistant.chat.confirm_text`;
  `confirmAssistant()` ist der Knopf „Ja, so machen“. Hat die Rückfrage Antworten (`FormAssistantTurn::$options`, aus
  `options` des Antwortschemas über `AiConversation::options()`, höchstens 4; B-252), stehen sie als `meta.options` an
  der Nachricht und als Knöpfe im Fenster; `answerAssistant($option)` schickt eine davon über `askAssistant()`, ein
  leeres Feld wird zur ersten (`assistantEmptyAnswer()`). Ein neues Antwortschema mit `kind: question` bekommt
  `options` als Pflicht-Array (kein `null`, Grenze `ProposalSchema::MAX_UNIONS`) und `AiConversation::OPTIONS_INSTRUCTION`
  im Systemprompt. Ein `BusinessRuleException` des Assistenten wird
  `assistantError` unter dem Eingabefeld, ein fehlerhafter Vorschlag eine Fehlernachricht im Verlauf.
- **Gespräch:** `App\Ai\FormAssistant\FormAssistantSessions` speichert es als `AssistantSession` im Modus `design` mit
  `context = {assistant, subject}`; Nachrichten sind Textblöcke mit `$meta` (`lines`, `applied`, `pending`, `undone`, `options`),
  der Verlauf für das Modell und ein wartender Vorschlag stehen im Entwurf (`draft.history`, `draft.pending`).
  `loadAssistant()` im `mount()` lädt das letzte Gespräch zum Gegenstand; `attachAssistantSession($id)` nach dem ersten
  Speichern hängt ein Gespräch vom Anlegen an den neuen Gegenstand. Keine Migration; Aufräumen über die vorhandene
  System-Aufgabe.
- **Ansicht:** `filament.assistant.dock` mit `['assistant' => $this->assistantView()]`, fest positioniert, darum auch als
  `View`-Komponente im Formular möglich (ohne eigenes `<form>`). Den Knopf in der Kopfzeile liefert
  `assistantToggleAction()`; er schickt das Browser-Ereignis `saft-assistant-toggle`, ein übernommener Vorschlag
  `saft-assistant-applied` (schliesst das Fenster unter 1280 px). Offen/zu merkt sich Alpine `$persist` je Assistent.
- **Assistent · Daten:** `AssistantChat::confirm()` und ein leeres Feld stimmen nur einer Rückfrage ohne `options` zu
  (`openQuestion()`); der Sendeknopf heisst bei offener Rückfrage „Antworten“.
- **Plugin-API:** unverändert 1.19.
- **Tests:** `tests/Feature/Reports/ReportAssistantTest.php`, `tests/Feature/DynamicData/TableAssistantTest.php`,
  `tests/Feature/Documents/TemplateAssistantTest.php`, `tests/Feature/Ai/DataAssistantTest.php`, im Browser KIA-24 bis
  KIA-26 in `tests/Browser/AssistantTest.php`.

**Assistent für Läufe (B-233, Nr. 69).** Der erste Assistent im Modus Gestalten mit Werkzeugschleife:

- **Profil:** `App\Ai\Agent\ProcessFormProfile` (`ASSISTANT` = `processes`, Modus `design`, höchste Stufe
  `DataLevel::Metadata`). Anweisungen und App-Beschreibung sind zwischengespeichert, der Lauf im Entwurf steht als
  letzter Block ohne Cache. `AgentProfile::purpose()` nennt den Zweck (`AiPurpose::Processes`); `AgentContext::
  isProcessForm()` und `personal()` lesen den Kontext der Sitzung `{assistant, subject, personal}`, nach dem
  `AssistantTurnWork` das Profil wählt.
- **Werkzeuge:** `draft_step` mit `parent` (`top`, Kennung eines `foreach` oder `if`) und `branch` (`then`, `else`);
  ersetzen und entfernen finden den Block überall, die Antwort nennt die Gliederung (`RunProposal::outline()`).
  `FormDraftSelectTool` ist `draft_select` im Modus Gestalten (ändert die vorhandene Auswahl, Name optional, ohne
  Auswahlkarte), `DraftParamsTool` (`draft_params`) setzt und entfernt Parameter. `draft_check` probiert im Formular
  mit den Vorgaben der Parameter und meldet sonst `trial_skipped`; `propose_process` und das `draft_select` des
  Assistenten · Daten gibt es nur im Modus `data`.
- **Entwurf:** `RunProposal::store(…, $extra)` hält neben der Definition `trial`, `editor`, `seeded` und `applied`
  (Hash über `RunProposal::hash()`). `formDocument()` macht daraus das Dokument des Editors (persönlich ohne
  Wirkung, für alle mit abgeleiteter Wirkung), `formCheck()` prüft wie das Formular.
- **Dienst:** `App\Ai\FormAssistant\ProcessFormAssistant` (`PERMISSION` = `processes.assistant`) mit
  `availableFor()`, `ask()` (prüft Länge, Budget, App; legt die Sitzung an, setzt den Entwurf neu, wenn sich der
  Editor geändert hat, und startet die Arbeit), `entries()`, `pending()`, `lines()` (Prüfung, Treffer, Probelauf,
  Zusammenfassung mit Einrückung) und `apply()`.
- **Seiten:** Trait `App\Filament\Resources\ProcessDefinitions\Concerns\AssistsProcessDefinition` über
  `ChatsWithAssistant` auf `CreateProcessDefinition` und `EditProcessDefinition`; `pollAssistant()` treibt die
  Arbeit, die Ansicht `filament.assistant.dock` fragt mit `wire:poll.2s` nach, solange sie läuft. Migration 137
  legt das Recht an.
- **Plugin-API:** unverändert 1.19.
- **Tests:** `tests/Feature/Processes/ProcessFormAssistantTest.php`, im Browser LAU-31 in
  `tests/Browser/ProcessRunsTest.php`.

**Assistent für Regeln (B-258, Nr. 81).** Dasselbe Muster für die Seiten einer Regel; das Gemeinsame mit den Läufen
steht in zwei Bausteinen:

- **Gemeinsam:** `App\Ai\FormAssistant\LoopFormAssistant` (`PERMISSION` = `processes.assistant`, `availableFor()`,
  `latest()`, `find()`, `openWork()`, `attach()`, `entries()`, geschützt `begin()` und `startTurn()`; abstrakt
  `assistant()`, `pending()`, `lines()`, `apply()`) und der Trait `App\Filament\Concerns\AssistsWithAgentLoop`
  (Fenster, Nachfragen, Übernehmen, Rückgängig; die Seite liefert `loopAssistant()`, `loopRecord()`, `loopLang()`,
  `askLoop()` und `fillApplied()`). `ProcessFormAssistant` und `AssistsProcessDefinition` bauen darauf.
- **Profil:** `App\Ai\Agent\RuleFormProfile` (`ASSISTANT` = `rules`, Zweck `AiPurpose::Processes`, Stufe 0),
  `AgentContext::isRuleForm()`; `AssistantTurnWork` wählt es. Der Systemtext nennt die Knöpfe mit ihrer Beschriftung
  in der Sprache der Person.
- **Entwurf und Werkzeuge:** `App\Ai\Proposals\RuleDraft` (Typ `process.rule`; `withTrigger()`, `withStep()`,
  `outline()`, `formDocument()` mit abgeleiteter Wirkung, `formCheck()`), Werkzeuge `rule_trigger`, `rule_step`,
  `rule_check` unter `App\Ai\Tools\Rules` (nur in `isRuleForm()`), dazu `schema`, `validate`, `ask_user`.
- **Seiten:** Trait `App\Filament\Resources\Rules\Concerns\AssistsRule` auf `CreateRule` und `EditRule`;
  `fillApplied()` ruft danach `ruleJsonChanged()`, damit das Formular „Wenn … dann“ folgt, und setzt beim Anlegen
  einen freien Schlüssel aus dem Namen. „Wenn … dann“ und JSON sind eingeklappt.
- **Prüfer:** `RuleFormat::REJECT_KEYS` und `SET_KEYS`; `RuleValidator` meldet weitere Schlüssel an `reject` und
  `set` als `processes.unknown_key`, `RuleDocumentForm` nutzt dieselben Listen.
- **Plugin-API:** unverändert. Keine Migration.
- **Tests:** `tests/Feature/Processes/RuleFormAssistantTest.php`, Fälle in `RuleValidatorTest`, im Browser REG-14 in
  `tests/Browser/RulesTest.php`.

**Assistent für Prozesse und gemeinsamer Unterbau (B-051 P6b.2a, Nr. 100).** Der dritte Formular-Assistent der
Automatisierung; Fragen, Warten auf „Übernehmen“ und Übernehmen stehen seither einmal im Unterbau:

- **Unterbau:** `LoopFormAssistant` hat `ask()`, `pending()` und `apply()` konkret; ein Assistent liefert nur
  `assistant()`, `draft()`, `store()`, `meta()`, `document()` und `lines()`. `LoopFormAssistant::PROFILES` ordnet dem
  Namen im Kontext der Sitzung (`processes`, `rules`, `flows`) das Profil zu; `AssistantTurnWork` wählt danach. Der
  Trait `AssistsWithAgentLoop` hat `askLoop()`, `fillApplied()` und `assistantSnapshot()` konkret; die Seite liefert
  `loopAssistant()`, `loopRecord()`, `loopLang()` und `loopDocumentChanged()`, bei Bedarf `loopSnapshotKeys()`,
  `loopContext()`, `loopCreateFill()` und `loopEditorDocument()`. Ein weiterer Formular-Assistent ist damit ein
  Profil, ein Dienst mit sechs Methoden, ein dünner Trait und ein Eintrag in `PROFILES`.
- **Profil:** `App\Ai\Agent\FlowFormProfile` (`ASSISTANT` = `flows`, Zweck `AiPurpose::Processes`, Stufe 0),
  `AgentContext::isFlowForm()`. Der Systemtext nennt die Blöcke, die Befehle aus `ProcessFormat::PROCESS_COMMANDS`,
  die Rollen der App und die Schlüssel ihrer anderen Prozesse.
- **Werkzeuge:** `draft_trigger` (`DraftTriggerTool`, Arten aus `TriggerForm`) nur in `isFlowForm()`; `draft_step`,
  `draft_params`, `draft_check` und `app_objects` auch dort, `draft_select` nicht (die Auswahl ist in Prozessen ein
  Schritt). `DraftTool::checkedWhileBuilding()` unterdrückt den Fehler „keine Schritte“, solange der Prozess leer ist.
  `draft_check` probiert bis zum ersten Wartepunkt und meldet `trial_skipped` bei `trigger.on = record` oder einem
  Pflichtparameter ohne Vorgabe.
- **Dienst und Entwurf:** `App\Ai\FormAssistant\FlowFormAssistant` hält den Entwurf wie ein Lauf (`RunProposal`,
  Typ `process.run`) und gibt ihn mit `formDocument(…, false)` fürs JSON zurück.
- **Seiten:** Trait `App\Filament\Resources\Processes\Concerns\AssistsProcess` auf `CreateProcess` und
  `EditProcess`; die unveränderte Vorlage (`ProcessForm::template()`) geht als Prozess ohne Schritte an den
  Assistenten. Beim Anlegen steht das Andockfenster offen (`open` in `assistantDock()`); einen eigenen Knopf in den
  Listen gibt es seit B-288 nicht mehr.
- **Plugin-API:** unverändert. Keine Migration, kein neues Recht.
- **Tests:** `tests/Feature/Processes/FlowFormAssistantTest.php`, im Browser PRZ-46 in
  `tests/Browser/ProcessFlowsTest.php`.

**Anträge im Gespräch prüfen (B-051 P6b.2b, Nr. 101).** Ein vierter Eintrag in `LoopFormAssistant::PROFILES`, aber
ohne Entwurf und ohne Editor:

- **Profil:** `App\Ai\Agent\ProcessReviewProfile` (Kontext `{assistant: process_review, subject, version}`,
  Datenstufe 0). `subject()` liefert den beantragten Lauf nur in der App der Sitzung und nur, solange die Person
  entscheiden darf (`ProcessRequests::canDecide()`); der Systemtext enthält die eingefrorene Version
  (`request_version`), Name, Beschreibung und die Notiz, nie die Antragstellerin.
- **Werkzeuge:** `schema`, `validate`, `ask_user` und `App\Ai\Tools\RequestReplyTool` (`request_reply`), das nur
  eine Begründung in `assistant_sessions.draft` ablegt (`ProcessReviewAssistant::storeReply()`, `reply()`).
  `AgentContext::isProcessReview()` schaltet es frei; kein `draft_*`.
- **Dienst:** `App\Ai\FormAssistant\ProcessReviewAssistant` – `allowed()`, `review()` (nur bei offenem Antrag),
  `latestFor()` (Gespräch je Lauf und beantragter Version), `requestLines()` (Zeilen von SAFT für die Person).
  `draft()` ist leer, darum wartet nie etwas auf „Übernehmen“.
- **Seite:** Trait `App\Filament\Resources\ProcessDefinitions\Concerns\ReviewsProcessRequest` auf
  `ViewProcessDefinition`; er benutzt `AssistsWithAgentLoop` und überschreibt Verfügbarkeit, `askLoop()` und
  `assistantView()` (Schlüssel `starter`, `reply`, `closed` für `filament/assistant/dock.blade.php`).
  `useAssistantReply()` öffnet `request_decline` mit dem Argument `reply`.
- **Dazu:** `PersonalProcesses::copy()` leitet für eine Kopie für alle die Wirkung ab (Nachtrag zu Nr. 66);
  `ApprovalProblemSection` prüft beim Anzeigen mit `ProcessApproval::problem()`, ob der Grund noch besteht
  (Nachtrag zu Nr. 83); `ProcessFormProfile` erklärt auf Wunsch (Nachtrag zu Nr. 69).
- **Plugin-API:** unverändert. Keine Migration, kein neues Recht.
- **Tests:** `tests/Feature/Processes/ProcessReviewAssistantTest.php`, `AssistantSaveRequestPageTest`,
  `ApprovalWatchTest`, im Browser LAU-40 und LAU-41 in `tests/Browser/ProcessRunsTest.php`.

**Formulare aus Bausteinen je Blockart (B-261, Nr. 84).**

- **Dokument:** `App\Processes\Forms` – Interface `BlockPart` (`matches()`, `state()`, `block()`), je Blockart eine
  Klasse (`SelectPart`, `PreviewPart`, `ForeachPart`, `IfPart`, `CreatePart`, `UpdatePart`, `ChildrenPart`,
  `DeletePart`, `NotifyPart`, `SetPart`, `RejectPart`), das Register `BlockParts` (Liste von Blöcken ↔ Schritte, in
  jeder Tiefe) und `BlockIds` (stabile Kennungen). `RunDocumentForm` und `RuleDocumentForm` setzen daraus `state()` und
  `document()` zusammen; ein Baustein, der einen Block nicht vollständig darstellt, liefert null; seit Nr. 99 ist dann nur
  dieser Schritt gesperrt (`RawPart`). Unterschiede zwischen Regel und Lauf sind Optionen des Bausteins (`CreatePart(unlessLinked:, as:)`,
  `UpdatePart(targetOptional:)`, Empfänger von `NotifyPart`).
- **Oberfläche:** `App\Filament\Support\ProcessBlocks` – `ValuesFields`, `CreateFields`, `TargetFields`,
  `NotifyFields`, `StepFields` (Liste von Schritten, Bedingung mit Zweigen), `ParamFields`, `SelectFields`,
  `PreviewFields`. Sie kennen nur `BlockHost` bzw. `RunHost` (Texte, Tabellen, Formelkontexte, JSON nachführen);
  Stellen sind `RuleBlockHost` und `RunBlockHost`. Der Blockeditor (P5) baut eine weitere Stelle und gibt `StepFields`
  dieselben Arten auch in die Zweige.
- **Gleichschritt:** Trait `SyncsDocumentForm` (`writeDocumentFromForm()`, `fillFormFromDocument()`), darauf
  `SyncsRuleDocument` (`rule`, `rule_locked`) und `SyncsRunDocument` (`run`, `run_locked`). Der Zustand des Formulars
  wird nie gespeichert.
- **Formeln:** `RunFormulaContexts` prüft mit `ProcessExpressions` und einem `ProcessScope` aus dem Formular
  (Platzhalter), wie der `ProcessValidator`. Kein neuer `FormulaContextKind`.
- **Neuer Baustein:** Klasse mit `BlockPart`, ins Register der Stelle, Felder in `StepFields::item()`, Texte
  `types.<art>` in `rules.ui.form` bzw. `processes.ui.run_form`.
- **Plugin-API:** unverändert. Keine Migration.
- **Tests:** `tests/Feature/Processes/RunDocumentFormTest.php`, `RunStepsFormTest.php`, unverändert
  `RuleWhenThenFormTest.php`; im Browser LAU-33 bis LAU-35 in `tests/Browser/ProcessRunsTest.php`.

**Blockeditor für Prozesse und Sperre je Schritt (B-142 P5.3a, Nr. 99).**

- **Dokument:** `ProcessDocumentForm` (`parts()`, `types(each:, repeat:)`, `state()`, `document()`) mit den Bausteinen
  `WaitPart`, `HumanPart`, `RepeatPart`, `CallPart`, `FailPart`, `EndPart`, dazu `DocumentPart` (`document.generate`,
  auch in Läufen), `Deadline` (Dauer oder Zeitpunkt), `ParamRows` (Parameter und `human.fields`) und `TriggerForm`
  (Auslöser als Baustein mit Arten; eine weitere Art ist ein weiterer Fall dort und in `TriggerFields`).
- **Sperre je Schritt:** `BlockParts::withRaw()` macht aus einem Block, den kein Baustein vollständig darstellt, einen
  `RawPart` (Art `raw`, Block im Wortlaut); `inner()` und `writer()` geben das Register in die Zweige weiter, bis
  `BlockParts::MAX_DEPTH`. `BlockIds::reserve()` kennt auch die Kennungen in gesperrten Schritten. Null liefert
  `state()` nur noch, wenn die Gestalt des Dokuments nicht passt (kein Prozess, Lauf ohne feste Form, keine Regel).
- **Stellen vom Prüfer:** `ProcessValidation::$places` nennt je Pfad eines Blocks (`steps[1].then[0]`, `''` für den
  Anfang, `….until` einer Wiederholung) den Datensatz der Stelle und den `ProcessScope`. `ProcessBlockHost` bildet den
  Zustandspfad eines Felds auf diesen Pfad ab (`documentPath()`) und fragt die Stelle; die Formelkontexte baut
  `ProcessFormulaContexts` daraus (`ProcessScope::describe()`). Der Geltungsbereich wird nie nachgebaut.
- **Oberfläche:** `FlowHost` (erweitert `RunHost`), `FlowFields`, `DeadlineFields`, `DocumentFields`, `TriggerFields`,
  `StepPlace` (welche Arten eine Stelle anbietet). `StepFields::repeater()` nimmt Stelle und Tiefe und baut das Schema
  als Closure, also nur für vorhandene Schritte. Host-Methoden mit Stelle bekommen `?Component $at`.
- **Zustandsnamen:** Alle Bausteine eines Schritts teilen einen Zustand; gleiche Namen brauchen dieselbe Gestalt
  (deshalb `inputs` für `human.fields` neben `fields` des Exports und `call_params` neben `params`).
- **Gleichschritt:** `SyncsProcessDocument` (`flow`, `flow_locked`), `ProcessStepsForm`. Texte unter
  `processes.ui.flow_form`, Rückfall auf `processes.ui.run_form`.
- **Neuer Block eines Prozesses:** Baustein ins Register von `ProcessDocumentForm::parts()`, Felder in `FlowFields`,
  Art in `StepPlace`, Text `types.<art>`; der Prüfer meldet Stelle und Feldnamen (Nr. 98).
- **Prüfer:** Code `processes.inactive_table` für eine deaktivierte Tabelle der App (bisher `foreign_table`).
- **Plugin-API:** unverändert. Keine Migration, kein neues Recht.
- **Tests:** `ProcessDocumentFormTest`, `ProcessStepsFormTest`, angepasst `RunDocumentFormTest`, `RunStepsFormTest`,
  `RuleWhenThenFormTest`, `tests/Unit/RuleDocumentFormTest.php`; im Browser PRZ-41 in
  `tests/Browser/ProcessFlowsTest.php` und LAU-35 in `tests/Browser/ProcessRunsTest.php`.

**Knopf einer Regel und persönliche Regel (B-142 P2.4, Nr. 82).**

- **Format:** `RuleFormat::MANUAL` (allein, Phase nachher, ohne `fields`), `RECORD_EVENTS`, `PERSONAL_EVENTS`,
  `OWNER` in `notify.to`. `RuleValidator::validate($document, $appId, personal: true)` prüft die persönliche Form
  (Codes `rules.personal_*`, `rules.owner_personal`, `rules.manual_alone`, `rules.manual_phase`); `ProcessValidator`
  reicht `personal` durch.
- **Knopf:** `App\Processes\Rules\RuleButton` (`available()`, `press()`; Transaktion über `RecordWriter::batch()` mit
  `WriteOptions::ui()->withRun('rule:'.uuid)`, Lesestelle `scope: person`), `RuleEngine::button()`,
  `RuleRegistry::buttons()`. Oberfläche `App\DynamicData\Ui\RuleButtonActions` (`record()`, `bulk()`) in
  `DynamicDataPage` und `DynamicDetailTable`. Recht je Regel über `ProcessPermissions::sync()` und `canPress()`,
  `ProcessDefinition::isButton()`. Probelauf: `RuleTrial` mit Ereignis `manual`.
- **Persönliche Regel:** `App\Processes\Rules\PersonalRules` (`canCreate()`, `create()`, `save()`, `dormant()`;
  Grenze `commands.personal_rules_max`), `RuleEngine::personal()` (Bedingung mit der Eigentümerin als `user()`, Fehler
  nur ins Protokoll), `PersonalRuleNotifier` (scoped; `queue()` über `WriteContext::afterCommit()`, `deliver()` als
  Eigentümerin, Lesestelle `scope: person`, `MAX_SINGLE` = 5, `Bell::send`). `User` löscht beim Löschen seine
  persönlichen Regeln. Seiten: `CreateRule` mit `?personal=1`, `RuleWhenThenForm::personalSection()`,
  `ProcessPermissions::seesRules()` für Menü und Liste; `AssistsRule::assistantAvailable()` ist bei persönlichen Regeln
  falsch.
- **Plugin-API:** unverändert. Keine Migration.
- **Tests:** `tests/Feature/Processes/RuleManualTest.php`, `PersonalRuleTest.php`, im Browser REG-15 bis REG-17 in
  `tests/Browser/RulesTest.php`.

**App gestalten (B-051 P6b.1a, Nr. 70).** Der Schritt Datenmodell des Modus Gestalten auf einer eigenen Seite:

- **Fachkonzept:** `App\Apps\Concept\AppConcepts` (`store()` als neue Fassung, `current()`, `versions()`,
  `knowledge()` als gecachter Block, `transfer()` beim Erzeugen; `MAX_CHARS` = 60 000, Dateien unter
  `documents/concepts`) und `ConceptImporter` (`.md`, `.txt`, `.docx` → Markdown). Model `AppConcept`, Tabelle
  `app_concepts` (Migration 138), in `tests/Fixtures/app-scoped-models.json`.
- **Profil:** `App\Ai\Agent\AppModelProfile` (`ASSISTANT` = `app_model`, `STEP` = `datamodel`, Modus `design`,
  `DataLevel::Metadata`, Zweck `AiPurpose::AppDesigner`): zwei gecachte Blöcke (Anweisungen; Kontext mit Präfixen,
  Schnittstellen, Symbolen, Stand der App und Fachkonzept), der Entwurf ohne Cache. `ProcessFormProfile` und der
  `ReportAssistant` (nur mit `assistant.design`, `ReportAssistant::concept()`) hängen das Fachkonzept ebenfalls an.
- **Werkzeuge:** `App\Ai\Tools\Model\*` – `model_app` (nur neue App), `model_table`, `model_field` (auch neue
  Felder vorhandener Tabellen), `model_check`, `propose_model`; gemeinsame Basis `ModelTool` mit der Prüfung nach
  jedem Schritt.
- **Vorschlag:** `App\Ai\Proposals\AppModelProposal` hält den Entwurf `{app, tables, fields}` in
  `assistant_sessions.draft`, `compile()` prüft über `DraftCompiler::compile()` bzw. `compileExtension()` und
  `ChangePlanner`, `propose()` friert Hash und `signature()` des Plans ein, `pending()` sagt, ob er noch gilt;
  `isAddition()` lässt beim Ergänzen nur Hinzufügen zu.
- **Dienst und Arbeit:** `App\Ai\FormAssistant\AppModelAssistant` (`availableFor()`, `ask()`, `start()`,
  `latest()`, `drafts()`, `apply()`, `prepare()`, `install()`, `extend()`); `App\Work\Types\AppModelApplyWork`
  (`app_model_apply`, `LongSteps`: übersetzen mit `DraftTranslator`, dann `AppInstaller` bzw. `ChangeExecutor` mit
  `package: false`).
- **Seite:** `App\Filament\Pages\AppDesignPage` (`app-design`, `?app=`), Ansicht `filament.pages.app-design`, das
  Gespräch über `ChatsWithAssistant` im Andockfenster. Auf der Seite Apps die Kopfaktion `designApp` und die
  Zeilenaktion „Gestalten“. Migration 139 legt `assistant.design` an, Migration 140 übernimmt `app_drafts`.
- **Plugin-API:** unverändert 1.19.
- **Tests:** `tests/Feature/Apps/AppConceptTest.php`, `tests/Feature/Ai/AppModelAssistantTest.php`,
  `tests/Feature/Apps/AppDesignPageTest.php`, `tests/Feature/Apps/AppDesignerTest.php` (Compiler und Übersetzer),
  `tests/Feature/Reports/ReportAssistantTest.php`, im Browser FAP-19 ff. und FAP-30 ff. in
  `tests/Browser/AppDesignTest.php`.

**App gestalten: Schritte nach dem Datenmodell (B-051 P6b.1b, Nr. 71).** Auswertungen, Menüs, Rollen und
Dokumentvorlagen auf derselben Seite, je Schritt eine Sitzung `{assistant: app_design, step, subject}`:

- **Schritt:** `App\Ai\Design\DesignStep` mit `key()`, `permission()` (App-Recht zusätzlich zu
  `assistant.design`), `merge()` (Einträge des Entwurfs in die Definition aus `AppDefinition::build()` einfügen,
  Probleme melden), `allows()` (welche Schritte des `ChangePlanner` entstehen dürfen), `authorize()` (unmittelbar vor
  dem Ausführen, z. B. `GrantablePermissions` bei Rollen) und `summary()` („2 Auswertungen“). Umsetzungen
  `ReportsStep`, `MenusStep`, `RolesStep` (Positivliste `FUNCTIONAL`), `TemplatesStep` (Inhalt vom
  Vorlagen-Assistenten, `content()`, `contentSummary()`, `MAX_BODY`; Einträge ohne `body` aus älteren Entwürfen über
  `TemplateSkeletons` und `EMPTY_BODY`); Reihenfolge und Profile in `DesignSteps::STEPS`/`PROFILES`.
- **Profil:** `App\Ai\Agent\DesignStepProfile` (Modus `design`, `DataLevel::Metadata`, Zweck
  `AiPurpose::AppDesigner`) mit `instructions()`, `stepKnowledge(App, AgentContext)` und `draftText()`; gecacht sind
  Anweisungen und Wissensblock (`appKnowledge()` mit Fachkonzept), der Entwurf nicht. Umsetzungen
  `AppReportsProfile`, `AppMenusProfile`, `AppRolesProfile`, `AppTemplatesProfile`.
- **Werkzeuge:** `App\Ai\Tools\Design\*` auf der Basis `DesignTool` (`step()` bindet ein Werkzeug an seinen Schritt,
  ohne gilt es für alle): `report_draft` (Auswertungs-Assistent als Werkzeug), `report_remove`, `menu_set`,
  `menu_remove`, `role_set`, `role_remove`, `template_draft` (Vorlagen-Assistent als Werkzeug: `TemplateAssistant::propose()` mit
  `checkPermission: false`, das Modell bekommt nur `contentSummary()`, nie den Inhalt), `template_remove`,
  `design_check`, `propose_design`.
- **Vorschlag und Dienst:** `App\Ai\Proposals\AppPartProposal` (`compile()`, `items()`, `meta()`, `pending()`;
  eingefroren werden Einträge, Hash und Plan-Signatur, nach dem Anwenden bleibt `last`). `App\Ai\FormAssistant\AppPartAssistant`
  (`availableFor()`, `ask()`, `latest()`, `lastApplied()`, `apply()`, `prepare()` übersetzt neue und umbenannte
  Menüeinträge, `execute()` prüft `allows()` und `authorize()` und ruft den `ChangeExecutor` mit `package: false`).
  Angewendet wird mit `app_model_apply` und dem Parameter `step`.
- **Seite:** `AppDesignPage` (`?app=&step=`); Vorschau je Schritt, Menübaum vorher/nachher
  (`filament.partials.menu-tree-compare`), Rollen (`filament.partials.role-preview`), je Eintrag `filament.partials.app-design-item` (bei Vorlagen mit
  Notiz und aufklappbarem Quelltext). Migration 141 entfernt
  `app_drafts`, `DraftReports` und `AppDesignerReportsWork`.
- **Einen Schritt hinzufügen:** Klasse für `DesignStep` und Profil von `DesignStepProfile` anlegen, in
  `DesignSteps::STEPS` und `PROFILES` eintragen; Werkzeuge von `DesignTool` mit `step()` in
  `ToolRegistry` eintragen; Beschriftungen der Werkzeuge in `lang/*/assistant_chat.php` (`tools`), Texte des Schritts
  in `lang/*/app_design.php` (`steps`, `apply`, `lines` und ein eigener Abschnitt), je in allen vier Sprachen; die
  Vorschau in `AppDesignPage` und der Ansicht ergänzen, falls die Zeile je Eintrag nicht reicht. `allows()` so eng wie
  möglich halten – es ist die Grenze dessen, was die KI ändern kann.
- **Plugin-API:** unverändert 1.19.
- **Tests:** `tests/Feature/Ai/AppPartAssistantTest.php` (Rahmen und Auswertungen), `AppMenusStepTest.php`,
  `AppRolesStepTest.php`, `AppTemplatesStepTest.php`, dazu `tests/Feature/Apps/AppDesignPageTest.php` und
  `AppUpdateTest.php` (ausgeblendete Menüs über Schlüssel); im Browser FAP-33 ff. in `tests/Browser/AppDesignTest.php`.

**App gestalten: Schritt Automatisierung (B-051 P6b.3a, Nr. 111).** Kopien der Muster und Gruppen als `DesignStep`:

- **Schritt:** `App\Ai\Design\AutomationStep` (`KEY = 'automation'`, Einträge vom Typ `PATTERN` und `GROUP`,
  `MAX_ITEMS = 12`, Recht `ProcessPermissions::MANAGE`). `merge()` legt Gruppen an oder ändert sie (Name in jeder
  Sprache gesucht, UUID v5 aus App und Name) und baut je Muster das Dokument mit `ProcessPatterns::document()`, geprüft
  vom `ProcessValidator`; die Kopie trägt `ORIGIN` (Muster, Fassung). `allows()`: `automation` nur `create` oder
  `update` mit einzig `group`, `automation_group` `create` oder `update` von Name, Beschreibung, Reihenfolge.
  `itemRow()` liefert Titel, Beschreibung, Eckdaten und die Schritte aus `ProcessSummary::lines()` für
  `filament.partials.app-design-item` (`data-design-item-steps`).
- **Stand mit Automatisierungen:** Ein Schritt, der `App\Ai\Design\DesignsAutomations` umsetzt, bekommt in
  `AppPartProposal` die Definition mit allen Teilen und `DefinitionAutomations::export(latest: true)`; nach dem
  `ChangeExecutor` ruft `AppPartAssistant::execute()` `applied()` auf (hier: `pattern` und `pattern_version` an den
  neuen Definitionen).
- **Plan vom aktuellen Stand:** `ChangePlanner::plan($app, $target, $user, fromCurrent: true)` in `AppPartProposal`
  und `AppPartAssistant` – Ausgangsstand ist der aktuelle Stand, nicht die Grundlage des Pakets. Das Aktualisieren aus
  einem Paket ruft `plan()` weiter ohne `fromCurrent` auf.
- **Übersetzen:** `AppPartAssistant::prepare()` übersetzt neue und umbenannte Gruppen und die Beschreibungen der
  Kopien (`DraftTranslator` kennt `automation_groups` und `automations.description`); ohne Übersetzung gilt der Text
  der Person für alle Sprachen.
- **Profil und Werkzeuge:** `AppAutomationProfile` (Wissen: Muster, wählbare Tabellen, Rollen, Gruppen, vorhandene
  Definitionen ohne Dokument; Recht und Wort „freigeben“ aus `app_design.automation.manage_right`/`approve_word` in
  der Sprache der Person), Werkzeuge `pattern_set`, `pattern_remove`, `group_set`, `group_remove`.
- **Seite:** `AppDesignPage::planSteps()` beschriftet Automatisierungen mit Name und Art, bei gleichen Namen mit dem
  fachlichen Schlüssel.
- **Plugin-API:** unverändert.
- **Tests:** `tests/Feature/Ai/AppAutomationStepTest.php` (auch die Texte aller Schritte in vier Sprachen),
  `tests/Feature/Apps/AppDesignPageTest.php`; im Browser FAP-42 in `tests/Browser/AppDesignTest.php`.

**App gestalten: Regeln, Läufe, Prozesse aus Worten und Startrechte (B-051 P6b.3b, Nr. 112).** Erweiterung von
`AutomationStep`:

- **Offenes Stück:** Einträge vom Typ `rule`, `run`, `process` (`AutomationStep::PIECE_KINDS`) entstehen im Stück
  `piece` des Sitzungsentwurfs (`AutomationStep::piece()`, `openPiece()`, `storePiece()`). `RunProposal` und
  `RuleDraft` lesen und schreiben ihren Entwurf dort, solange ein Stück offen ist (`slot()`).
  `AgentContext::of()` übernimmt die Art des Stücks in den Gegenstand; `AgentContext::draftKind()` liefert `run`,
  `process` oder `rule` für die Formular-Assistenten und das offene Stück. Neue Werkzeuge fragen diese eine Stelle,
  nicht `isProcessForm()`/`isFlowForm()`/`isRuleForm()`.
- **Werkzeuge:** `automation_open`, `automation_take` (prüft mit `RunProposal::formCheck()` bzw.
  `RuleDraft::formCheck()`, Schlüssel aus dem Namen über `Str::slug` in der Sprache der Person und `freeKey()`;
  optional `key`, wenn die Person einen nennt, sonst `key_problem` mit dem Grund, B-304),
  `automation_remove`; dazu `start_right_set`/`start_right_remove`, nur mit `roles.update` in der App sichtbar.
- **Formate:** `RuleFormProfile::formatTrigger()`, `formatAfter()`, `formatValues()`,
  `ProcessFormProfile::format()`, `conditions()`, `FlowFormProfile::format()`, `formulas()` – eine Quelle für die
  Formular-Assistenten und `AppAutomationProfile`. Wer ein Format ändert, ändert es für beide.
- **Startrechte:** Eintrag `{type: start_right, role, automation | group}`; `merge()` ergänzt `processes.run.<key>`
  bzw. `processes.group.<uuid>` in `roles[].permissions` (sortiert). `allows()` lässt bei `role` nur ein `update` von
  `permissions` zu, das nur solche Rechte hinzufügt; `authorize()` prüft `StartRoles::grantable()` und
  `GrantablePermissions::filter()` für alles, was der Plan nicht selbst anlegt.
- **Übersetzen:** `AppPartAssistant::prepare()` übersetzt Name und Beschreibung der Einträge aus Worten
  (`DraftTranslator` kennt `automations.label`).
- **Tests:** `tests/Feature/Ai/AppAutomationStepTest.php`; im Browser FAP-45 in `tests/Browser/AppDesignTest.php`.

**App gestalten: Schritt Testdaten (B-241, Nr. 75).** Ein Formular, kein `DesignStep`: Datensätze gehören nicht zur
Definition `saft-app/1`, darum ein eigener Weg neben Änderungsplan und `ChangeExecutor`.

- **Planer:** `App\Apps\TestData\TestDataPlanner` – `tables(App, User)` in der Reihenfolge der Verknüpfungen (Ziele
  zuerst, Kreis aus Pflicht-Verknüpfungen → `CYCLE`), je Tabelle Grund (`NO_RIGHT`, `HAS_RECORDS`, `NO_TARGET`,
  `CYCLE`), Felder für die KI (`aiFields()`: wie beim Import ohne Verknüpfung, Person, Nummernkreis, übernommene
  Werte), Verknüpfungen und Personenfelder; `validate()` prüft eine Auswahl; `targets()` liefert die Ziele einer
  Verknüpfung (Testdaten des Ziels, sonst vorhandene Datensätze, die die Person sieht). Grenzen `DEFAULT_COUNT`,
  `MAX_TABLE`, `MAX_RUN`, `CHUNK`. Liegt unter `app/Apps`, weil er alle Datensätze zählt (`withoutRowAccess()` ist
  unter `app/Ai` verboten).
- **KI:** `App\Ai\Design\TestDataAssistant` über `AssistantClient`/`AiConversation`, Zweck `AppDesigner`,
  Datenstufe 0 (App, Tabellen, Fachkonzept, nie Datensätze). Schema ohne Unions: `{rows: [{values: [{field, value}]}]}`,
  `field` als `enum`, `value` immer Text. Prüfung mit `RecordImporter::convert()` und `RecordChecker`; eine
  Korrekturrunde, danach werden gültige Zeilen behalten und die übrigen gemeldet.
- **Arbeit:** `test_data` (`TestDataWork`, `LongSteps`, `WritesRecords`): je Block zwei Schritte – erst KI, dann
  Schreiben mit `RecordWriter::create()` in einem Sicherungspunkt je Datensatz, `WriteOptions::testData($run)`
  (Herkunft `test_data`, Kennung `testdata:<uuid>`). `test_data_remove` (`TestDataRemoveWork`): `forceDelete()`
  abhängige Tabellen zuerst, `DeleteGuard` hält verwendete Testdatensätze; keine `UndoWork`.
- **Kennung:** Migration 142 `app_test_data` (Lauf) und `app_test_data_records` (Tabelle, Schlüssel); Modelle
  `AppTestData` (`countFor()`, `holds()`) und `AppTestDataRecord`. `TestDataService` (Start, Rechte, Stand);
  `DynamicDataPage::testDataHint()` und der Hinweis am Datensatz.
- **Seite:** `AppDesignPage` mit `TestDataService::STEP` (kein Andockfenster), Ansicht
  `filament.partials.app-design-testdata`.
- **Plugin-API:** unverändert 1.19. **Tests:** `tests/Feature/Apps/AppTestDataTest.php` (KI über `FakeAssistantClient`),
  im Browser FAP-38 in `tests/Browser/AppDesignTest.php`.

**Prozesse: Art `process` und Warten auf Zeit (B-142 P3.1, Nr. 86).**

- **Format:** `kind: process` (`ProcessFormat::PROCESS`) mit den Blöcken `command`, `if`, `wait` (`until` oder `for`),
  `fail`, `end` in beliebiger Tiefe, `trigger.on: manual`. Der `ProcessValidator` hat dafür einen eigenen Zweig; was
  spätere Etappen bringen, lehnte er mit `block_later` ab (seit P3.4a entfallen; `preview` im Prozess ist
  `process_preview`), `wait` ausserhalb von Prozessen mit `block_process_only`.
- **`ProcessFlow::advance()`** führt ein Stück aus: von `position.path` (Pfad im Baum, z. B. `[2, "else", 0]`) bis zum
  nächsten `wait` oder zum Ende, in **einer** Transaktion über `RecordWriter::batch()`. Befehlsblöcke gehen an
  `ProcessRunner::runBlock()` (`@internal`); den Akteur erzeugt weiter nur der Runner. Ein Fehler rollt das Stück
  zurück, die Instanz wird `failed` (an einer Grenze `paused`). `ProcessExpressions::moment()` wertet `until` aus;
  `CommandContext::$moment` ist der Beginn des Stücks.
- **Warten und Wecken:** Am Wartepunkt setzt der Gang `status = waiting` und `wake_at` (Migration 150);
  `ProcessInstance::waitsForTime()`/`wakeDue()`, Anzeige `WAITING_TIME`. `ProcessService::wake($instance, $by = null)`
  stellt auf `running`, vermerkt `position.woken` (`time` oder `manual`) und führt das nächste Stück sofort als
  `ProcessWork` aus (`WorkService::startAndAdvance()`), **ohne Person**; mit `$by` („Jetzt fortsetzen“) wird nur das
  Recht *Prozesse: verwalten* geprüft. `wakeDue()` weckt alle fälligen, auf Wunsch nur die einer Definition und bis
  zu einer Zeitgrenze (`WAKE_ON_PAGE_SECONDS` auf den Seiten). Gesperrte Apps und Instanzen mit `approval_hold` werden
  übergangen.
- **Aufgabe:** `App\Tasks\Types\ProcessResumeTask` (`process_resume`, System-Aufgabe, Migration 152) mit
  `Frequency::EveryMinutes` (alle `Frequency::MINUTES` Minuten; nur über `Frequency::options(system: true)` wählbar).
- **Unterschiede zum Lauf:** keine Sperre je Definition (`ProcessService::start()` ohne `openInstance()`), kein
  Verfall (`ProcessExpiry::deadline()` liefert `null`), keine Rücknahme (`ProcessInstancePolicy::undo`),
  `ProcessNotices::stoppedUnattended()` meldet ein stehen gebliebenes Stück über `Bell`.
- **Oberfläche:** `App\Filament\Resources\Processes\ProcessResource` (Slug `processes`, Systemmenü
  `automation.processes`, Migration 151) nutzt die Bausteine von `ProcessDefinitionForm` und die Instanzseite der
  Läufe (`ProcessInstanceResource::definitionResource()` wählt die Resource der Definition).
  `ProcessPermissions::scope()`/`startableIds()` nehmen die Art als Parameter, `seesProcesses()` steuert das Menü.
- **Tests:** `ProcessFlowTest`, `ProcessResourceTest`, `DemoSeedersTest` (Prozess „Rechnung nachfassen“),
  `ProcessValidatorTest`, `ScheduledTasksTest`.

**Prozesse für einen Datensatz (B-142 P3.2, Nr. 87).**

- **Format:** `trigger.on: record` mit `table`, wahlweise `events` (`created`, `updated`), `fields`, `when`
  (`ProcessFormat::ON_RECORD`, `TRIGGER_KEYS`); `wait` mit `when`, wahlweise `record`, `timeout`, `on_timeout`; in Regeln der
  Befehl `process.start` mit `process` und `params` (`RuleFormat`, `RuleValidator::start()`). Die Wirkung nennt den
  Prozess: `DeclaredEffect::processes()`, in Dokumentform über `DeclaredEffect::toDocument()`. Angebundene Tabellen
  lehnt der Validator ab.
- **Instanz:** `process_instances.record_table_id`, `record_key`, `depth` (Migration 154);
  `ProcessInstance::recordTable()`, `triggered()`, `waitsForRecord()`, Anzeige `WAITING_RECORD`.
  `ProcessDefinition::startsForRecord()` sperrt den Start von Hand.
- **Start:** `ProcessTriggers::after()` läuft in `RuleEngine::after()` nach den Regeln, prüft `events`, `fields` und
  `when` mit `RuleExpressions` und stellt den Start über `queue()` in `WriteContext::afterCommit()`. Dort ruft
  `ProcessService::startForRecord()` den Prozess auf: höchstens eine offene Instanz je Definition und Datensatz,
  erstes Stück sofort (`WorkService::startAndAdvance()`), Verursacher ist die speichernde Person. `RuleActions::start()`
  nimmt denselben Weg. `ProcessTriggers::within()` zählt die Tiefe; über 5 scheitert der auslösende Schreibvorgang mit
  `processes.start_depth`.
- **`@record`:** `ProcessScope` und `ProcessExpressions` stellen den Datensatz je Stück frisch bereit
  (`ProcessFlow`, Lesestelle mit `scope: system` in `read-sites.json`). Fehlt er, wird die Instanz `cancelled`.
- **Warten:** `ProcessFlow` wertet `when` aus; gilt die Bedingung nicht, legt `ProcessWaits::subscribe()` ein
  Abonnement in `process_waits` an (Migration 153; eines je Instanz), `wake_at` trägt die Frist. Der Runner prüft nach
  dem Abonnieren einmal nach, damit eine Änderung zwischen Lesen und Abonnieren nicht verloren geht.
- **Wecken:** `WritePhases::afterSave()`/`afterDelete()` und `RecordWriter::persist()` rufen
  `ProcessWaits::touched($record)`: nur für Tabellen aus der Liste im Cache (`process_waits.tables`), setzt
  `touched_at` in der Transaktion des Schreibens und prüft nach dem Commit über `ProcessService::recheck()`.
  `ProcessService::wakeDue()` ruft `checkTouched()` für liegen Gebliebenes, `ProcessResumeTask` zusätzlich `heal()`
  (Cache abgleichen, Abonnements beendeter Instanzen löschen). Ist die Frist erreicht, läuft der Gang beim Wecken auf Zeit
  (`position.woken = time`) in `on_timeout`; ohne `on_timeout` wird die Instanz `failed`, und
  `ProcessNotices::stoppedUnattended()` meldet es.
- **Sperre und Wiederherstellen:** Gesperrte Apps starten und wecken nichts. `AppRestoreWork` ruft nach dem Lösen der
  Sperre `ProcessNotices::restored($appId)`; `ProcessWaits::touchApp()` markiert dabei alle Abonnements der App.
- **Oberfläche:** Baustein `App\Processes\Forms\StartPart` mit `StartFields` im Regelformular;
  `ProcessInstanceResource::recordLabel()`/`waitLabel()`, Spalte „Datensatz“ im `InstancesRelationManager`.
  `RuleButtonActions` meldet mit `rules.button.none`, wenn der Knopf für keinen Datensatz lief.
- **Tests:** `ProcessRecordFlowTest`, `RuleManualTest`, `RuleDocumentFormTest`, `DemoSeedersTest` (Prozess „Zahlung
  überwachen“).

**Menschen im Prozess (B-142 P3.3, Nr. 88).**

- **Format:** Block `human` (`ProcessFormat::HUMAN`, `HUMAN_KEYS`, `HUMAN_KINDS` `approve`/`input`) nur in Prozessen
  (`PROCESS_ONLY`); `fields` prüft `ProcessValidator::params()` wie `params`, `to` und Texte `addressed()` wie bei
  `notify`, `timeout`/`on_timeout` wie `wait when`. Befehl `task.create` (`ProcessFormat::TASK`, `TASK_KEYS`) in Regeln
  nachher, Läufen und Prozessen; in persönlichen Definitionen nur `to: {"starter": true}` (`personal_task`).
- **Daten:** `human_tasks` (Migration 155) und `human_task_users` (156), Modell `HumanTask` (Base-Model-Muster,
  `HasAuditLog`, `HasStableKey`), Zustände `open`, `done`, `expired`, `cancelled`, Arten `approve`, `input`, `todo`.
  Die Instanz wartet mit `position = {"wait": "task", "task": <id>}`; `ProcessInstance::waitsForTask()`, Anzeige
  `WAITING_TASK`. Endet eine Instanz, schliesst ein `updated`-Hook ihre offenen Aufgaben (`HumanTasks::closeFor()`).
- **Dienst `App\Processes\HumanTasks`** (scoped singleton): `resolve()` (Rolle bleibt Rolle, `starter`/`user` werden zu
  Personen), `open()` (ohne Zugewiesene Glocke `unassigned` an die Verwaltung; `tasks.no_assignee` nur mit
  `assigneeRequired`, Nr. 115; Glocke über `Bell` nach dem Commit), `complete()` (Sperre der Zeile,
  App-Sperre, Ergebnis über `ProcessService::params()`, dann `ProcessService::continueAfterTask()`), `remind()`,
  `remindDue()` (To-dos mit erreichter Frist, aus `ProcessResumeTask`), `visibleQuery()`/`canSee()`/`canComplete()`
  (Mitglied der App, Rolle, Person oder *Prozesse: verwalten*, Leserecht auf den Datensatz über
  `RecordChoices::labelOf()`).
- **Ablauf:** `ProcessFlow::human()` legt beim ersten Erreichen die Aufgabe an (`openTask()`, Platzhalter eingesetzt)
  und wartet; geweckt mit `woken = task` schreibt es die Protokollzeile (`by`, `outcome`, ohne Werte) und legt mit `as`
  eine Variable der Art `task` an (`ProcessScope::withTask()`, im Runner über Wartepunkte wiederhergestellt). Geweckt
  durch die Frist: mit `on_timeout` `expire()` und der Zweig, sonst `remind()` und weiter warten ohne Frist.
  `ProcessService::continueAfterTask()` startet das nächste Stück mit der erledigenden Person als Verursacher
  (`reopen(..., $user)`); gelingt das nicht (Sperre, Freigabe), setzt es `wake_at = jetzt`. `wake()` von Hand ist an
  einer Aufgabe gesperrt. `ProcessRunner::command()` löst `to.starter` auf die Person der Instanz auf, wenn das Stück
  ohne sie läuft.
- **Oberfläche:** `App\Filament\Resources\MyTasks\*` (Liste, Seite; fremde Aufgaben 404), `MyTasksWidget` (Recht
  `widgets.my_tasks`, Migration 158), Systemmenü `my_tasks` (Migration 157, `SystemMenus`, `SystemObjects::routes()`),
  Felder über `App\Filament\Support\ParamInputs` (gemeinsam mit dem Startdialog, Lesestelle `scope: person`),
  Baustein „Aufgabe an …“ (`NotifyPart`/`NotifyFields` mit Art `task`). Befehl `App\Commands\Tasks\TaskCreate`
  (`Effect::External`, nicht zurücknehmbar, zählt gegen `limits.max_notifications`).
- **Datensatz der Aufgabe (B-298/E1, Nr. 110):** `record` in `HUMAN_KEYS` und `TASK_KEYS` (nicht in
  `RuleFormat::TASK_KEYS`), ein Ausdruck wie bei `wait`/`call` über `ProcessExpressions::recordOf()`. Prüfer:
  `ProcessValidator::taskRecord()` (Fehler `invalid_value` an `….record`), die Tabelle geht an die Prüfung der festen
  Personen. Laufzeit: `ProcessFlow::taskRecord()` (Vorrang vor Treffer bzw. Datensatz des Prozesses, leer → ohne
  Datensatz) für `openTask()` und `ProcessRunner::taskInput()`; `FixedRecipients::keep()` mit der Tabelle der Aufgabe.
  Blockeditor: `FlowFields::record()` an `human` und, nur mit `RunHost`, am Baustein `task`; Zusammenfassung
  `processes.summary.task_record`. `saft_min`: Bestandteil `task_record`.
- **Tests:** `HumanBlockTest`, `TaskCreateTest`, `MyTasksPageTest`, `DemoSeedersTest` (Prozess „Zahlungsaufschub“).

**Wiederholen, Unterprozesse, Mengen und Zeitplan (B-142 P3.4a, Nr. 89).**

- **Format:** `repeat` (`ProcessFormat::REPEAT`, `REPEAT_KEYS`, `REPEAT_MAX` 10, `REPEAT_LIMIT` 100) und `call`
  (`CALL`, `CALL_KEYS`, `CALL_ON_ERROR`, Ergebnis `CALL_RESULT` als Variable der Art `task`) nur in Prozessen;
  `select`/`foreach` in Prozessen mit `ProcessValidator::processForeach()` (direkt hinter dem `select`, in `do` nur
  `command`, `if`, `call` ohne Warten; in `repeat` abgelehnt mit `repeat_block`). `ProcessFormat::callsOf()` sammelt
  die aufgerufenen Schlüssel; der Prüfer erkennt Kreise über die aktuellen Versionen (`call_cycle`) und leitet
  `process.start` in die Wirkung ab. Das Ziel von `call` und `process.start` sucht nur
  `ProcessDefinition::startTarget()` (WORKFLOWS.md §9 Leitplanke 11).
- **Ablauf:** `ProcessFlow::piece()` gibt `null` zurück, wenn ein `select`/`foreach` folgt; `segment()` führt sie über
  `ProcessRunner::selectInProcess()` (eine Transaktion, Treffer in `hits`) und `foreachInProcess()` (eine Transaktion
  je Treffer, Position `hit`, Zähler) aus. `repeat` hält Durchgänge in `position.loops`; das Protokoll trägt sie in
  `process_steps.hit` (`ProcessFlow::passOf()`, z. B. `mahnen:2`). Nach jedem Befehl `ProcessScope::forgetRecords()`.
- **Unterprozess:** `App\Processes\ProcessCalls::start()` prüft Wirkung, Aktivität, Freigabe und Tiefe, sucht eine
  offene Instanz für den Datensatz (dann `call_running`) und legt die Instanz in der Transaktion des Aufrufers an
  (Herkunft `call`, `caller_id`, Migration 159); `ProcessService::driveCalled()` treibt sie nach dem Commit. Der
  `updated`-Hook von `ProcessInstance` ruft `ProcessService::calledEnded()`, das den wartenden Aufrufer öffnet
  (`reopen(..., 'call')`) oder `wake_at` setzt. `ProcessService::cancel()` bricht den abgewarteten Unterprozess mit ab.
  Parameter wertet `ProcessExpressions::param()` aus.
- **Zeitplan:** `ProcessStartTask` nimmt Läufe und Prozesse; bei Prozessen zählt nur eine offene Instanz mit Herkunft
  `schedule`, Prozesse für einen Datensatz werden übersprungen (`tasks.results.process_record`).
- **Oberfläche:** `ProcessInstance::WAITING_CALL`, `waitsForCall()`, `caller()`, `callees()`; Monitor mit `waitCall`
  und Zählern, Angaben „Aufgerufen von“/„Unterprozesse“ in `ViewProcessInstance`, Zeitplan in `ProcessInfolist`.
- **Tests:** `ProcessRepeatCallTest`, `DemoSeedersTest` (Prozess „Offene Rechnungen überwachen“).

**Kontrolle: überwachen, Schritt wiederholen, Rücknahme, Nutzungen (B-142 P3.4b, Nr. 90).**

- **Rechte an einer Stelle:** `ProcessPermissions::MONITOR` (`processes.monitor`, App-Recht) mit `canMonitor()`,
  `canViewInstance()`, `canControlInstance()`, `canCancelInstance()`, `canRetryInstance()`, `canUndoInstance()`,
  `instanceScope()`, `seesMonitoring()`, `monitoringAppIds()` und `overseers()`; `ProcessInstancePolicy` delegiert nur.
  `started()` gilt nicht für Instanzen aus einem Auslöser und nicht für Unterprozesse. Die Policy hat bewusst kein
  `viewAny`: Die Instanzseiten erreicht auch, wer nur startet; den Zugang zur Liste prüft
  `ListProcessInstances::canAccess()`.
- **Schritt wiederholen:** `ProcessService::retry()` prüft Recht, `ProcessInstance::retryProblem()` (`not_failed`,
  `final` über `FINAL_ERRORS`, `at_caller`), App-Sperre und Freigabe, erhöht `counters.retries` und setzt die Instanz
  mit bedingtem Update von `failed` auf `running`; ein gescheiterter `foreach`-Treffer beginnt neu
  (`ProcessFormat::blockKind()`). Das Journal schreibt `process_steps.attempt` (`ProcessInstance::attempt()`); der
  eindeutige Schlüssel ist Instanz, Block, Treffer, Versuch. Wer einen neuen endgültigen Fehlercode einführt, trägt
  ihn in `FINAL_ERRORS` ein.
- **Rücknahme:** `UndoSource::runs()` liefert mehrere Kennungen (bisher `run()`), `UndoLog::logged()` und
  `ruleFollowUps()` nehmen eine Liste. `ProcessUndo` arbeitet über `ProcessInstance::treeIds()` (Instanz samt
  Unterprozessen über `caller_id`) und meldet in `undo_result` zusätzlich `tasks`, `started` und `subprocesses`.
- **Nutzungen der Versionen:** seit P5.2 in `ProcessUsages::blockingField()`/`blockingTable()` (Verweise mit der
  Tabelle und allen Feldern als aktiv, `CustomTableLookup::pretending()`); eine Version mit offenen Instanzen lehnt mit
  `tables.errors.used_by_open_instances` bzw. `table_used_by_open_instances` ab, die aktuelle Version mit
  `used_by_definition`.
- **Mitteilung:** `ProcessNotices::stoppedUnattended()` geht an `ProcessPermissions::overseers()` und an die
  startende Person, sofern ihr Konto aktiv ist.
- **Oberfläche:** `ListProcessInstances` (Systemmenü `automation.monitoring`, `HasAppTabs`), Knopf und Hinweise in
  `ProcessInstanceMonitor` (`retryAction()`), „Versuch N“ in `ProcessStepsTable`, `UndoProcessAction` mit den Texten
  für Prozesse.
- **Tests:** `ProcessControlTest`.

**E-Mails, Versand und heikle Befehle (B-142 P4.1, Nr. 91).**

- **Befehl `mail`:** `App\Commands\Messages\Mail` (Wirkung `External`, Probelauf `Describe`, Rücknahme `None`),
  Mailable `App\Mail\ProcessMail` (reiner Text). Empfänger aus `to.starter`, `to.role`, `to.users` und
  `to.addresses` (geprüft mit `TemplateRenderer::addresses()`), Sprache je Empfängerin über `AppLocale::forUser()`
  bzw. `AppLocale::default()`. Versand in `WriteContext::afterCommit()`, Grenze `ProcessBudget::MAILS`
  (`limits.max_mails`). Im Prozessformat heisst der Empfänger `to.user` (Formel) und `to.address` (Text mit
  Platzhaltern); `ProcessRunner::mailInput()` übersetzt.
- **Fehlschlag nach dem Commit:** `App\Commands\Messages\MailFailures` meldet ihn: im Lauf bzw. Prozess über den
  Rückruf aus `CommandContext::withMailFailure()` (Code `commands.mail_failed` an der Protokollzeile, Zustand bleibt
  erledigt, eine Mitteilung je Instanz über `ProcessNotices::mailsFailed()`), sonst an die Person
  (`ProcessNotices::mailsFailedForPerson()`).
- **Dokumente versenden:** `DocumentGenerate` mit `send` nutzt `DocumentMailer::send(..., declared: true)`; die
  Wirkung heisst `document.send` (`ProcessFormat::DOCUMENT_SEND`), geprüft in `ProcessApproval::missingRights()`.
- **Heikel an einer Stelle:** `App\Commands\CommandRisk::sensitive($key, $input)`. Ein Plugin-Befehl mit Wirkung
  `External` oder `Structure` und Rücknahme `None` ist damit heikel. `ProcessService::risky()`, `ProcessSummary`,
  `RuleSummary` und die Haltepunkte des `ProcessValidator` (`holdPoints()`, `runHoldPoint()`, Warnungen
  `processes.hold_point` und `processes.hold_point_run`) fragen dort.
- **Formulare:** Baustein `App\Processes\Forms\MailPart` mit `App\Filament\Support\ProcessBlocks\MailFields`
  (in `RunDocumentForm`, `RuleDocumentForm`, `StepFields`); `BlockTables::mailFields()` liefert die Felder mit
  E-Mail-Adresse, auch über eine Verknüpfung; `NotifyFields::userSelect()` teilen sich Nachricht und E-Mail.
  `FormPart` ist der eingeklappte Teil mit Kurzangabe in „Ablauf“ und „Wenn … und … dann“; `StepFields::label()`
  beschriftet auch die Aktionen der Regeln.
- **Rollen-Dialog:** `RoleForm::permissionGroup()` zeigt zwei `CheckboxList` auf derselben Relation `permissions`;
  `RoleForm::appSpecific()` trennt (Recht je Definition `processes.run.*`, Rechte von Plugins einer App). Filament
  entfernt beim Speichern nur Rechte der eigenen Abfrage, darum bleiben sich die Gruppen gegenseitig unberührt.
- **Recht:** `mail.send` (Migration 163, `RolesAndPermissionsSeeder`, `PermissionScopes::APP`, `RolesStep`).
- **Tests:** `MailCommandTest`, `ProcessDocumentsTest`, `RuleAfterTest`, `RunDocumentFormTest`,
  `RuleWhenThenFormTest`, `ProcessDefinitionResourceTest`.

**Dateien und Auswertungen (B-142 P4.2, Nr. 92).**

- **Befehle:** `App\Commands\Reports\ReportRun` (`report.run`, Wirkung `Read`), `App\Commands\Files\FileAttach`
  und `FileDetach` (gemeinsame Basis `FileCommand`, Wirkung `Write`, Rücknahme `ChangeSet`, geschrieben als Änderung
  des Dateifelds über den `RecordWriter`). Auswertungen immer über `Report::query()->keyed($uuid)`: ein Wert, der keine
  UUID ist, trifft keine (PostgreSQL wirft sonst einen Fehler).
- **Datei der Auswertung:** In einem Lauf oder Prozess setzt der Runner `CommandContext::$collect` und `folder`
  (`withFolder()`); `report.run` schreibt über `ReportExporter` nach `ProcessFiles::reportPath()` im Ordner der Instanz,
  der Eintrag in `files` hat die Art `ProcessFiles::REPORT`. `ProcessScope::withReport()` legt `@name` mit `count`
  und `file` an; der Pfad bleibt intern und wird nach der Vorschau wiederhergestellt (`ProcessRunner::scope()`).
  `file.attach` mit `process_file` und `mail` mit `attach` lesen nur über `ProcessFiles::inFolder()` aus diesem
  Ordner.
- **Deklarierte Wirkung:** Eintrag `report.run` mit dem Schlüssel unter `report` (`DeclaredEffect`), ausgeführt über
  `ReportRunner::runDeclared()` ohne Zeilenrechte (`ReportQuery` mit `rowAccess: false`), nur geteilte Auswertungen;
  `ProcessApproval` prüft, dass die freigebende Person sie ausführen darf.
- **Datenstufe je Spalte:** Schlüsselwort `ModelView::COLUMN_LEVELS` (`x-column-levels`) im Ausgabeschema;
  `ReportRun::column()` bestimmt die Stufe.
- **Dateien parken:** `RecordFiles::sync()` parkt entfernte Dateien mit Herkunft `process`/`assistant` (ausser
  Rücknahme) in `record_files.detached_run` (Migration 164) und ordnet sie bei der Rücknahme wieder zu; `FilePruner`
  lässt sie stehen, solange es die Instanz gibt. `RecordFiles::copyTo()` und `storeFrom()` legen Kopien an.
  `LoggedValue::writable()` gibt der Rücknahme Werte von JSON-Feldern dekodiert zurück.
- **Formulare:** Bausteine `ReportRunPart`, `FileAttachPart`, `FileDetachPart` (mit `ReportFields`, `FileFields`),
  `MailPart` mit `attach`; `RunDocumentForm::first()` für „Zuerst“, `select.enabled` für den Lauf ohne Auswahl,
  `RunBlockHost` mit `first`, `RunFormulaContexts::reports()` für die Variablen.
- **Tests:** `ReportFileCommandsTest`, `RunDocumentFormTest`, `RunStepsFormTest`, `PluginApiContractTest`.

**Arbeiten starten (B-142 P4.3, Nr. 93).**

- **Befehle:** `App\Commands\Data\ExportStart` (`export.start`), `ImportStart` (`import.start`) und
  `App\Commands\Work\WorkStart` (`work.start`) mit dem Trait `StartsWork`: Die Arbeit entsteht in der Transaktion
  (`WorkService::open()`) und wird über `WriteContext::afterCommit()` angestossen (`WorkService::kick()`); Probelauf
  `describe`. `work.start` hat in der Ausgabe kein `x-count`, weil die Anzahl keine Datensätze einer Tabelle zählt
  (Nr. 61). Ein in den Stammdaten nicht freigegebener Export ist eine `AuthorizationException`.
- **Arten:** nur `WorkRegistry::startable()` (Arten mit `DescribesParameters`). Arten des Kerns, die ihre Arbeit selbst
  anlegen, setzen `App\Work\OpensItself` um (intern, z. B. `SnapshotRefreshWork` über `SnapshotService::open()`).
  `CommandRisk` hält `work.start` nach `WorkStart::effectOf()` für heikel. `WorkParams` übersetzt das Schema in
  Parameter-Typen und Formeln; `literals()` liefert nur konstante Werte für Prüfer und Freigabe.
- **Warten:** `ProcessRunner::workStarted()` abonniert mit `wait: true` über `ProcessWaits::subscribeWork()`
  (`process_waits.work_item_id`, Migration 165); `WorkRunner` löst am Ende `App\Work\WorkFinished` aus, der Listener
  ruft `ProcessWaits::workEnded()` und `ProcessService::workEnded()`, das die Instanz wie bei `call` weckt.
  `ProcessRunner::workCompleted()` setzt `@name` (`ProcessScope::withWork()`), kopiert einen Export nach
  `ProcessFiles::EXPORT` (`adoptWork()`) und rechnet einen Import gegen `ProcessBudget` an. Der Prüfer erlaubt das
  Warten nur, wo `$mayWait` gilt.
- **Import und Rücknahme:** `RecordImportWork` schreibt in einem Lauf mit `WriteOptions(origin: IMPORT, run: …)` und
  Protokoll; `UndoLog::imported()` findet die Datensätze für `ProcessUndo`. `max_rows` aus `ProcessBudget::remaining()`.
- **Rechte:** `ProcessApproval::missingRights()` bekommt das Dokument, damit `authorizeStart()` die festen Parameter
  sieht; `DeclaredEffect` hält die Art unter `work`.
- **Lesestellen:** `ExportStart` und `ExportWork` lesen als Person oder ohne Zeilenrechte, je eine Stelle in
  `tests/Fixtures/read-sites.json`.
- **Formulare:** `ExportStartPart`, `ImportStartPart`, `WorkStartPart` mit `WorkFields` und `WorkPartValues`, nur in
  `RunDocumentForm::first()`; `RunFormulaContexts::works()`.
- **Tests:** `WorkCommandsTest` (mit `tests/Fixtures/Work/StartableWork.php`), `RunDocumentFormTest`,
  `RunStepsFormTest`, `RowAccessSitesTest`, `PluginApiContractTest`.

**Strukturbefehle (B-142 P4.4, Nr. 94).**

- **Befehle:** `App\Commands\Reports\ReportCreate`, `ReportUpdate`, `ReportDelete` (Basis `ReportStructureCommand`) und
  `App\Commands\Menus\MenuCreate`, `MenuUpdate` (Basis `MenuStructureCommand`), Wirkung `structure`, Probelauf
  `describe`. `CommandContext::personal()` (ohne Wirkung, Herkunft `process` oder `assistant`) erlaubt nur eigene, nicht
  geteilte Auswertungen und keine Menüs; mit deklarierter Wirkung legt `report.create` geteilt an, Eigentümerin ist
  `CommandContext::$approver` (aus `approved_by` der Version).
- **Schreibwege:** `App\Reports\ReportStore` ist der eine Weg für Auswertungen (Editor, „Duplizieren“, Befehle); er löst
  den Aufbau vor dem Speichern auf (`ReportRunner::resolve()` bzw. `resolveDeclared()`). Menüs über
  `MenuForm::normalize()`, Einordnung über `App\Navigation\MenuSort` (auch `MenusStep`). `ReportUsages::of()` findet
  Menüeinträge und aktive Definitionen, die eine Auswertung nennen. Schlüssel immer über `Report::keyed()` bzw.
  `Menu::keyed()` (eine ungültige UUID wirft in PostgreSQL sonst einen Fehler).
- **Rücknahme:** `UndoMode::Remove`; `StructureUndo::journalOutput()` legt `created` und `fingerprint` ins Protokoll,
  `ProcessUndo` ruft `StructureUndo::preview()` und `undo()`. Eine Rücknahme ohne Datensätze schliesst in
  `UndoWork::advance()` sofort ab.
- **Prüfer, Freigabe, Zusammenfassung:** `ProcessValidator::structure()` (nicht in persönlichen Definitionen ausser
  `report.*`, `shared` nach Art der Definition, `@name` nur aus einem früheren `report.create`), `DeclaredEffect` mit
  `report` bzw. `menu`, `ProcessApproval::mayChangeStructure()`, `ProcessSummary::structure()`; heikel über
  `CommandRisk` (Ändern und Löschen ohne Rücknahme).
- **Formulare:** `ReportCreatePart`, `ReportUpdatePart`, `ReportDeletePart`, `MenuCreatePart`, `MenuUpdatePart` mit
  `StructureFields`, nur in `RunDocumentForm::first()`; `RunFormulaContexts::createdReports()`.
- **Tests:** `StructureCommandsTest`, `RunDocumentFormTest`, `RunStepsFormTest`, `PluginApiContractTest`.

**Prozesse aus Worten (B-051 P6a.2a, Nr. 95).**

- **Werkzeuge:** `App\Ai\Tools\DraftProcessTool` (`draft_process`) beginnt im Modus Daten einen Entwurf der Art
  `process` (Parameter aus Verweisen `r1` über `RecordReference`); ohne Schritte ist der Entwurf noch kein Fehler.
  `draft_step` kennt die Zweige `then`, `else`, `steps`, `on_max`, `on_timeout` (`RunProposal::branches()`),
  `draft_check` liefert im Probelauf `waiting`, `propose_process` `kind` und `max_days`. Der Prompt steht in
  `DataProfile`.
- **Prüfer:** `ProcessValidator` im Modus `proposal` prüft Prozesse wie Läufe des Assistenten (`proposalKeys()`:
  kein Zeitplan, keine Wirkung, keine Grenzen; nur `trigger.on: manual`; Empfänger nur `starter`, Code
  `proposal_to`); `heldCommand()` macht den Haltepunkt nach einem Wartepunkt zum Fehler `proposal_hold_point`.
  `CommandRisk::INSIDE` nimmt `notify` und `task.create` aus.
- **Laufzeit:** `ProcessService::propose()` setzt für Prozesse die Position `path [0]`, friert nichts ein und prüft
  `call` (`assertCallable()`); `approve(…, runUntil:)` verlangt `AdHocActor::allowed()`; `extend()` verlängert bzw.
  hebt einen Halt auf. `App\Processes\AdHocActor` prüft vor jedem Stück (`problem()`: Konto, `canActAdHoc()`,
  `run_until`), hält über `approval_hold` fest (`hold()`, `holdExpired()` in `ProcessResumeTask`) und meldet über
  `Bell`. `ProcessService::reopen()` weckt eine flüchtige Instanz als ihre Person; `ProcessRunner::holdWithoutApproval()`
  hält vor dem Stück an. `ProcessCalls` verlangt ohne deklarierte Wirkung das Startrecht der Person.
- **Nutzungen:** `ProcessUsages` (Rolle `adhoc`), Fehler `tables.errors.used_by_adhoc_instance` im
  `DynamicSchemaService`; beim Umbenennen führt SAFT die Definition der Instanz nach (P5.2).
- **Oberfläche:** `ProcessInstanceMonitor` (`runUntil`, `extendAction()`, Halt beim Öffnen), `ProcessInstance::HELD_ADHOC`,
  `ListAssistantRuns` mit Filter `kind` und `?from=runs|processes`, `RunListTabs::onceKind()` auch über
  `ListProcesses`; `SaveForMeAction` nicht für Prozesse. Kopfzeile: `filament.help-assistant-button` mit zwei Knöpfen
  (`data-help-button`, `data-assistant-button`) und zwei Fenstern (`saft-help-assistant`, `saft-data-assistant`).
- **Migration 166:** `process_instances.run_until`.
- **Tests:** `AssistantProcessProposalTest`, `DataAssistantRunTest`, `AssistantProposalTest`, `DataAssistantTest`.

**Befehle aus P4 im Vorschlag (B-051 P6a.2b, Nr. 96).**

- **Prüfer:** `ProcessValidator::proposalMail()` (Codes `proposal_mail_role`, `proposal_mail_field`,
  `proposal_mail_reply_to`, `proposal_mail_attach`; Feldpfade über `FIELD_PATH`), `work.start` nur mit
  `WorkStart::effectOf() === 'read'` (`proposal_work_effect`); `menu.*` bleibt abgelehnt.
- **Grenze:** `ProcessFormat::sends()`/`sendingDocuments()`; `ProcessService::propose()` setzt `max_mails: 0`,
  `approve()` verlangt mindestens 1 (`FieldRuleException` `processes.mails_zero` am Feld `max_mails`) und prüft mit
  `assertProposalRights()` die Einträge `mail`, `document.send`, `export.start`, `import.start`, `work.start` über
  `ProcessApproval::missingRights()`. `ProcessBudget::exhausted()` greift nur bei einer Grenze über 0.
- **Probelauf:** `ProcessRunner::trial()` liefert `mails` (Empfänger erledigter `mail`-Schritte, 1 je versendetem
  Beleg) und `files` (`block`, `kind` `ProcessFiles::REPORT|EXPORT`, `name`, `count`) und löscht danach den Ordner der
  Instanz; `App\Processes\TrialFiles` merkt sich Dateien aus `file.attach` im Probelauf, `ProcessTrial` löscht sie im
  `finally`.
- **Halt je Schritt:** `ProcessFlow::failed()` hält eine freigegebene flüchtige Instanz nach einem Wartepunkt
  (`AdHocActor::waited()`) bei einem Fehler der Klasse `authorization` über `AdHocActor::hold(…, STEP_RIGHTS)` fest,
  ohne Protokollzeile (sonst kollidiert der nächste Versuch mit dem eindeutigen Schlüssel von `process_steps`).
- **Werkzeug:** `App\Ai\Tools\AppObjectsTool` (`app_objects`, Stufe 0); `draft_check` mit `trial.mails` (Stufe 1 ohne
  Schwelle) und `trial.files`; `propose_process` meldet `max_mails`. Prompt in `DataProfile`.
- **Nutzungen:** `ReportUsages::of(…, exceptRun:)` zählt offene, freigegebene flüchtige Instanzen mit.
- **Oberfläche:** `ProcessInstanceMonitor` mit `maxMails`, `riskyText()` je Befehl, Abschnitt Probelauf mit
  `data-proposal-trial-mails` und `data-proposal-trial-files`, Freigabe mit `data-proposal-max-mails`.
- **Tests:** `AssistantProposalCommandsTest`.

**Start von Hand am Datensatz, Person und Auswahlliste (B-272/W1, Nr. 104).**

- **Format:** `trigger.manual` (`ProcessFormat::MANUAL_START`, in `TRIGGER_KEYS`, nur bei `on: record`, Prüfer-Code
  `trigger_manual`); Parameterart `person` (`PERSON_PARAM`, in `PARAM_TYPES`, in Formeln `NUMBER`, keine Vorgabe:
  `param_person_default`); bei `text` entweder `options` (Liste von Texten oder `{value, label}`) oder `options_of`
  (`{table, field}`, nur Auswahlfelder; `param_options`, `param_options_of`, `param_option_default`).
  `App\Processes\ParamOptions::choices()`/`values()` liefert die Auswahl an einer Stelle (Bezeichnungen über
  `Translations::pick`).
- **Start:** `ProcessService::startManually(definition, table, keys, input, user)` prüft
  `ProcessPermissions::canStartForRecord()` (`processes.run.<key>` und Leserecht), `ProcessTriggers::manual()`,
  `approvalProblem()` und die Obergrenze `config('processes.manual_start_max')`, liest die sichtbaren Schlüssel über
  `DynamicRecord::forTable()` (Lesestelle `scope: person`), prüft die Parameter einmal und startet je Datensatz über
  `openForRecord()` (gemeinsam mit `startForRecord()`, Herkunft `ProcessInstance::MANUAL`). Ergebnis
  `{started, running, hidden}`.
- **Parameter mit Zusammenhang:** `ProcessService::params($specs, $input, $moment, $appId, $table, $keys)`; Aufgabe
  (`HumanTasks::result()`) und Unterprozess (`ProcessCalls`) geben App, Tabelle und Datensatz mit. Eine Person prüft
  `App\Processes\PersonChoices::allows()` (aktiv, Mitglied über `CurrentApp::accessible()`, `DataAccess::allows`, als
  die Person über `App\Auth\AsPerson` die Zeilenrechte), Fehler `FieldRuleException` `processes.errors.param_person`
  bzw. `param_option`. `ProcessExpressions::interpolate()` setzt für `{{param(x)}}` einer Person den Namen ein;
  `ProcessStartTask` überspringt einen Pflicht-Parameter „Person“ (`tasks.results.process_person_param`).
- **Laden:** `App\Processes\TableDefinitions` (scoped) liest Regeln und Prozesse einer Tabelle in einer Abfrage;
  `RuleRegistry::all()` und `ProcessTriggers::all()` filtern daraus, `flush()` wie bei den Registern
  (`ProcessDefinition::booted()`). `ProcessTriggers::hasRecordProcesses()` entscheidet über den Abschnitt „Workflows“.
- **Oberfläche:** `App\DynamicData\Ui\ProcessStartActions` (`rowActions()`, `bulkActions()`, Aktion `startWorkflowFromList` im Dialog „Workflows“,
  Sammelaktion `startWorkflowBulk`, Parameter je Prozess unter `p<id>`) in `DynamicDataPage` und `DynamicDetailTable`;
  `App\DynamicData\Ui\RecordWorkflows` (`action()`, `rows()`, Aktion `withdrawWorkflow` über
  `ProcessService::cancel()`, View `filament.data.record-workflows`) auch im Detaildialog (`DynamicRecordActions`).
  `ParamInputs::fields($specs, $appId, $table, $keys)` rendert Person (durchsuchbar) und Auswahlliste. Blockeditor:
  Schalter in `TriggerFields`/`TriggerForm`, Auswahlliste in `ParamFields`/`ParamRows`, Parameter „Person“ als
  Empfänger über `BlockHost::personParams()` in `NotifyFields::userSelect()`.
- **Assistent:** `draft_trigger` mit `manual`, `draft_params` mit `person`, `options`, `options_of`;
  `ParamSuggestions` setzt `options_of` für einen Wert aus einem Auswahlfeld.
- **Datenbank:** Index `process_instances(record_table_id, record_key)` (Migration 167); `config/processes.php`.
- **Tests:** `ManualRecordStartTest`, Browser `ProcessFlowsTest` (PRZ-49 bis PRZ-51).

**Bestimmte Personen als Empfänger (B-262, Nr. 105).**

- **Format:** `to.users` (Liste von Personen-IDs, positiv, ohne Doppelte, höchstens `FixedRecipients::MAX` = 20) bei
  `notify`, `mail`, `task.create` und `human` in Regeln, Läufen und Prozessen, neben `starter`, `role` und `user`
  (`ProcessFormat::TO`, `MAIL_TO`, `RuleFormat::NOTIFY_TO`). Nicht in persönlichen Definitionen und Vorschlägen.
- **Eine Stelle:** `App\Processes\FixedRecipients`: `wellFormed()`, `ids()`, `keep()` (Versand: aktiv, Mitglied, Leserecht
  auf die Tabelle des Bausteins über `PersonChoices::allows()` ohne Datensatz), `gone()` (Hinweis), `names()`,
  `added()` (Assistent), `strip()`/`restore()`/`present()` (App-Paket).
- **Prüfer:** `RuleValidator` und `ProcessValidator` (`fixedRecipients()`): Form als Fehler (`processes.users_invalid`,
  `users_max`), weggefallene Personen als Warnung `processes.recipient_gone` – kein Fehler, sonst machte
  `ProcessApproval::problem()` die Freigabe ungültig. Vorschläge: `users_assistant`.
- **Versand:** `RuleActions::message()`, `ProcessRunner::command()` (notify, mail, task.create) und
  `ProcessFlow::openTask()` (human) mischen `keep()` in `to.users` des Befehls; bei Aufgaben ein Pool.
- **Formular:** `NotifyPart`, `MailPart`, `HumanPart` mit `users` (`PartValues::users()`, `userIds()`);
  `NotifyFields::peopleSelect()` über `ParamInputs::peopleSelect()` (Mehrfachauswahl, Weggefallene als
  `processes.ui.person_gone`). Zusammenfassung: `ProcessSummary::people()` auch in `RuleSummary`.
- **Assistenten:** `rule_step` und `draft_step` lehnen neue IDs ab (`FixedRecipients::added()`,
  `processes.users_assistant`).
- **App-Paket:** `DefinitionAutomations::item()` und `create()` ohne `to.users`, `update()` setzt die Personen der
  Installation je Block-`id` wieder ein; `withPeople()` für den Hinweis im Export-Dialog.
- **Tests:** `FixedRecipientsTest`, `RuleFormAssistantTest`.

**Empfänger nur mit Sicht auf den Datensatz (B-291, Nr. 113).**

- **Eine Stelle:** `App\Processes\RecipientSight::keep($personen, $datensätze)` lässt nur Personen, die alle Datensätze
  sehen: `DataAccess` und Zeilenrechte, geprüft als sie (`AsPerson`, frisch geladen, ohne simulierte Rollen). Abgefragt
  wird nur, wenn `RowAccess::restrictingRoles()` nicht leer ist; der Papierkorb zählt mit.
- **Welche Datensätze:** `CommandContext::$about` (`withAbout()`, Liste von `table`/`id`). `ProcessRunner::command()`
  setzt den Treffer bzw. den Datensatz des Prozesses und die aus `ProcessExpressions::recordsIn()` (`@name.feld`,
  `param(x).feld`), `RuleActions` den auslösenden. Aufrufe über `Saft::command()` setzen nichts und bleiben ungeprüft:
  Ein Plugin prüft selbst.
- **Befehle:** `notify` und `mail` geben `withheld` aus (fehlt bei 0). `mail` ohne verbliebene Empfänger scheitert
  nicht, wenn jemand mangels Sicht entfiel. Anzeige: `ProcessStepMessage::withheld()`, im Probelauf einer Regel
  `rules.trace.withheld`.
- **Aufgaben:** `HumanTasks::open()` und `remind()` läuten nur bei Zugewiesenen mit Sicht auf den Datensatz der Aufgabe;
  sonst bekommt die Verwaltung `human_tasks.notifications.unseen`.
- **Tests:** `RecipientSightTest`.

**Nutzungen einer Person (B-292, Nr. 114).**

- **Erhebung:** `ProcessUsages::ofPeople($ids, $appIds)` liefert je Person `PersonUsage` (Definition, Versionen) mit
  `PersonPlace` je Baustein: `command`, `table`, `live` (aktuelle, aktive Version oder offene Instanz), `receives`,
  `sole` (ohne alle übergebenen Personen bleibt niemand). Nur Definitionen für alle; geprüft werden nur Dokumente, die eine der IDs enthalten.
- **Meldung:** Die Prüfer melden Bausteine mit `to.users` an `ProcessReferences::people($pfad, $block, $tabelle)`. Ein
  neuer Block oder Befehl mit Empfängern meldet dort, sonst fehlt die Tabelle für `receives` und `sole`.
- **Anzeige:** `PersonUsagesRelationManager` (Reiter) und `PersonUsageHint` (`whenDeactivating()`, `leaving()`,
  `erasing()`, `withoutRole()`, `notifyLost()`). Name und Link nur mit `ProcessPermissions::seesPersonUsage()`.
  `AutomationText` formuliert Art, Versionen und Link, gemeinsam mit `TableUsages`.
- **Stolperstein:** Filament speichert Relationen (Rollen) direkt nach `beforeSave()` und vor `handleRecordUpdate()`. Wer
  den Stand vorher braucht, liest ihn in `beforeSave()`.
- **Tests:** `PersonUsagesTest`, Browser `RulesTest` (REG-27, REG-28).

**Kein Empfänger mehr (B-307, Nr. 115).**

- **Regel:** In Regeln, Läufen und Prozessen ist ein fehlender Empfänger kein Fehler; `CommandContext::direct()` (Aufruf
  über `Saft::command()` oder aus SAFT selbst) behält `commands.mail_no_address` und `tasks.no_assignee`. In Läufen und
  Prozessen bleibt der Fehler auch, wenn `mail` nur eine leere Adresse nennt.
- **Ausgabe:** `recipients: 0` ohne `withheld`; `ProcessStepMessage::noRecipient()` erkennt es für das Protokoll
  (`processes.ui.steps.no_recipient`) und den Probelauf (`rules.trace.mailed_nobody`, `notified_nobody`).
- **Meldung:** `ProcessNotices::withoutRecipient()` nach dem Commit an die Verwaltung, nur bei `role` oder `to.users`,
  je Definition und Baustein einmal in 24 Stunden (`Cache::add`). Ein neuer Baustein mit Empfängern ruft sie auf.
- **Tests:** `NoRecipientTest`, `HumanBlockTest`.

**Persönliche Definitionen und das Konto (B-308, Nr. 116).**

- **Löschen:** `User::booted()` ruft bei `forceDeleting` `PersonalAutomations::remove()`; `User::forceDelete()` läuft in
  einer Transaktion. Ein gewöhnliches `delete()` (Papierkorb) lässt die Definitionen stehen. Ein endgültiges Löschen
  über den Query Builder umgeht das und hinterliesse Definitionen ohne `owner_id`, die wie Definitionen für alle
  aussehen.
- **Laufzeit:** `ProcessRunner::advance()` prüft vor jedem Stück `PersonalAutomations::problem()` und hält mit `paused`
  an; `ProcessService::reopen()` setzt nach dem Warten auf eine Arbeit die Eigentümerin als Handelnde. Ohne Person
  gelten keine Zeilenrechte, ein neuer Weg zum Fortsetzen braucht deshalb dieselbe Prüfung.
- **Anzeige:** `ProcessDefinition::ownerName()` statt `owner?->name`: Im Papierkorb liefert die Beziehung null.
  `PersonalAutomationHint` (`trashing()`, `restoring()`, `erasing()`) zeigt nur Anzahlen.
- **Migration 172** räumt Verwaiste auf: ohne `owner_id`, geltende Version ohne `approved_at`. Wer `current_version`
  einer Definition für alle ohne Freigabe setzt, bricht diese Unterscheidung.
- **Tests:** `PersonalAutomationsOfAccountTest`, `PersonalRuleTest`, Browser `RulesTest` (REG-32).

**Einmal ausführen ohne KI (B-275/E1, Nr. 117).**

- **Geltung und Herkunft:** `ProcessInstance::isAdHoc()` heisst „trägt ihre Definition selbst“, `fromAssistant()` nennt
  die Herkunft. Neuer Code fragt nach der Geltung; nach der Herkunft nur bei Recht, Kennung und Text. Eine Instanz ohne
  Definition, deren Definition gelöscht wurde, ist nicht einmalig.
- **Engine:** `ProcessService::proposeOnce($user, $appId, $document, $params)` teilt sich `openAdHoc()` mit `propose()`;
  Recht über `ProcessPermissions::canRunOnce()`, vor jedem Stück `AdHocActor` (`actor_own_rights`). Der Prüfer lässt mit
  `once: true` Parameter jeder Art zu. `OneOffDocument::from()` bereinigt das Dokument und meldet in `dropped`, was entfällt.
- **Oberfläche:** Trait `RunsOnce` auf den vier Editorseiten, Aktion `run_once`. `ProcessSummary::lines(…, paths: true)`
  gibt je Zeile die Stelle im Dokument; `placeProblems()` ordnet Fehler zu. Ein neuer Prüfer-Code nur für Vorschläge
  braucht einen Text unter `processes.ui.once.reasons`, sonst erscheint der Text des Prüfers.
- **Beschriftung der Schritte:** `StepFields::label()` nennt Empfänger und verschachtelte Schritte,
  `StepFields::countLabel()` zählt alle Ebenen. Ein Baustein mit eigenen Schritten gehört in `StepFields::branches()`.
- **Geltung anzeigen und filtern (E2, Nr. 118):** `App\Processes\Validity` ist die eine Stelle für einmalig, persönlich und
  für alle (`ofInstance()`, `ofDefinition()`, `text()`, Filter `instances()`/`definitions()`). `ofInstance()` gibt `null`,
  wenn die Definition gelöscht ist. Listen nehmen `ValidityColumn::make()` und `::instances()` bzw. `::definitions()`.
  Listen von Instanzen laden `process_definition.owner` vor.
- **Aufbewahrung (E2, Nr. 118):** `OneOffPruner::prune()` löscht nur Instanzen mit eigener Definition, eine Folge nur als
  Ganzes und unter Sperre. Eine neue Tabelle mit Verweis auf `process_instances` braucht einen Fremdschlüssel mit `cascade`
  oder `set null` und einen Fall in `OneOffRetentionTest`. Wer auf eine Instanz verweist (Karte, Mitteilung), rechnet
  damit, dass es sie nicht mehr gibt.
- **Tests:** `OneOffRunTest`, `OneOffRetentionTest`, `ProcessStepsFormTest`, Browser `ProcessRunsTest` (LAU-49 bis LAU-51).

**Mitgelieferte Muster und Aufgabenart „confirm“ (B-272/W2, Nr. 106).**

- **Muster:** `App\Processes\Patterns\ProcessPattern` (abstrakt: `key()`, `version()`, `assignees()`, `usesDays()`,
  `params()`, `steps()`, `document(PatternSettings)`), vier Klassen `ApprovalPattern`, `InputPattern`,
  `FollowUpPattern`, `AcknowledgePattern`, eingetragen in `config('processes.patterns')`. Texte je Sprache in
  `lang/*/process_patterns.php`; die Kopie trägt sie je Sprache (`AppLocale::available()`), der Datensatz heisst
  `{{feld}} (Tabelle)` mit dem ersten Feld aus `RecordChoices::displayFields()`. `PatternSettings` (Tabelle,
  `person`/`role`, Rolle, Tage) baut `to` und die Vorgabe `add_days(today(), n)`.
- **Einschalten:** `App\Processes\Patterns\ProcessPatterns::enable(user, pattern, settings, key, name, description,
  roles, approve)` prüft `canManage`, Tabelle (aktiv, nicht angebunden, `process_patterns.table`), Rolle, Schlüssel und
  Namen unter den Kopien (`key_taken`, `name_taken`), legt in einer Transaktion `ProcessDefinition` (inaktiv, `pattern`,
  `pattern_version`) und Version 1 an (`effect` aus `ProcessValidator::derivedEffect()`), vergibt
  `processes.run.<key>` an die Rollen (`GrantablePermissions::filter`, nur mit `roles.update`) und gibt danach optional
  über `ProcessApproval::approve()` frei; scheitert das, bleibt der Entwurf (`PatternResult::problem`).
  `suggestKey()`, `copies()`, `readingRoles()`, `newerVersion()`.
- **Oberfläche:** `App\Filament\Resources\Processes\Actions\EnablePatternAction::make()` (Kopfaktion in
  `ListProcesses`, mit App und Tabelle) und `forTable()` (in `EditCustomTable`, Tabelle aus der Seite). Herkunft in
  `ProcessForm` (`patternOrigin()`, `patternNewer()`).
- **Aufgabenart `confirm`:** `HumanTask::CONFIRM`, `ProcessFormat::HUMAN_KINDS`, Ergebnis
  `ProcessFormat::CONFIRM_RESULT` (`comment`); `HumanTasks::result()`, `ViewMyTask` (Aktion `confirm`),
  `ProcessFlow` (Ausgang `confirmed`), `RecordWorkflows`, `HumanPart`, `ProcessSummary` (`summary.human_confirm`),
  Assistent (`FlowFormProfile`). `ProcessValidator::holdPoints()` zählt nur `approve`.
- **Datenbank:** Migration 168 (`process_definitions.pattern`, `pattern_version`).
- **Protokoll:** `ProcessStepsTable` mit leerem Zustand `processes.ui.steps.empty`.
- **Tests:** `ProcessPatternsTest`, `DemoSeedersTest` (Musikschule 1.14), Browser `ProcessFlowsTest` (PRZ-56, PRZ-57).

**Gruppen und Seite „Automatisierung“ (B-273/W3, Nr. 107).**

- **Daten:** `process_groups` (Migration 169; UUID, `app_id`, `name`/`description` je Sprache, `sort_order`), Modell
  `ProcessGroup` (`BelongsToApp`, `HasAuditLog`, `HasStableKey`, `HasTranslatedAttributes`, `getRouteKeyName()` =
  `uuid`); `process_definitions.process_group_id` (nullOnDelete). `ProcessDefinition::saving` verwirft Gruppen
  persönlicher Definitionen und fremder Apps; `ProcessGroup::deleting` setzt die Gruppe der Definitionen über Eloquent
  auf `null` (protokolliert).
- **Pflege:** `ProcessGroupResource` (ohne Navigation, `HasAppTabs`, `emptyStateHeading`), `ProcessGroupPolicy`
  (*Prozesse: verwalten*), `ProcessGroupSelect::make()`/`column()`/`filter()` in `ProcessDefinitionForm`,
  `ProcessForm` und beiden Listen.
- **Kacheln:** `App\Processes\Overview\AutomationTiles::board(user, app, withInactive)` → `AutomationBoard`
  (`sections`, `personal`, `openTasks`, `previews`), je Definition eine `AutomationTile` (Knopf `START`, `PREVIEW`,
  `RUNNING`, `INACTIVE`, `NONE`). Feste Zahl von Abfragen (`withCount`/`withMax` im `instanceScope`, Versionen,
  Instanzen mit vorbelegter Relation, Gruppen, geplante Aufgaben, Aufgaben, Vorschauen). Inaktives nur mit
  `withInactive` und `canManage`.
- **Handlungsbedarf:** `AutomationAttention::sections(user, app)` (`DAYS` = 7, `LIMIT` = 5; `canSee()` =
  `canManage` oder `canMonitor`), Livewire `AutomationMonitor`.
- **Oberfläche:** `AutomationPage` (Slug `automation`, Reiter über `?view=`), Widget `AutomationStartWidget`
  (Dashboard und Seite, `page`), Komponente `x-automation-tile`, CSS `.saft-automation-*` in `PanelAppearance`.
  Menü `automation.overview` (Migration 170), sichtbar über `ProcessPermissions::seesOverview()`. Filter
  `process_definition_id` in `ListProcessInstances`.
- **Tests:** `AutomationOverviewTest`, `AppAutomationsTest`, `DemoSeedersTest` (Musikschule 1.15), Browser
  `ProcessFlowsTest` (PRZ-63 bis PRZ-67, PRZ-70).

**Startrecht je Gruppe und Matrix „Wer darf was“ (B-273/W4, Nr. 108).**

- **Prüfung:** `ProcessPermissions::startSource(user, definition)` → `StartSource::Manage`, `Direct`
  (`processes.run.<key>`) oder `Group` (`processes.group.<uuid>`, `ProcessDefinition::groupPermission()`), je über
  `AppPermissions::can` in der App der Definition; `canStart`/`canStartForRecord` fragen nur das. Additiv, keine
  Verneinung. `StartableDefinitions` liest `process_group_id` mit, `ProcessGroupKeys` (scoped) die UUIDs – feste Zahl
  von Abfragen.
  `seesList`/`seesProcesses` merken ihre Antwort je Person und Request in `StartableDefinitions::remember()` („Läufe“
  und „Übersicht“ fragen dasselbe); `ProcessInstance` verwirft sie beim Anlegen.
- **Recht der Gruppe:** `ProcessGroup::START_PERMISSION_PREFIX`, `startPermission()`; `saved` legt es an
  (`Permission::findOrCreate`), `deleted` löscht es; Migration 171 für vorhandene Gruppen. `GrantablePermissions` lässt
  es nur für Gruppen derselben App zu, `RoleForm::label()` zeigt „Gruppe starten: <Name>“, `appSpecific()` kennt das
  Präfix. Die Rückfrage beim Löschen ergänzt `ProcessGroupsTable::deleteHint()`.
- **Pflege:** `StartRoles::grantable()`/`holders()`/`sync()` (nur mit `roles.update`, nur Rollen der App, danach
  `ApprovalWatch::role()`); `StartRolesField::make(permission, help, hidden, group)` liefert die Auswahl
  `start_roles` (`dehydrated(false)`, `saveRelationshipsUsing`), den Text für Personen ohne `roles.update` und den
  Hinweis „über die Gruppe“. Eingebaut in `ProcessDefinitionForm`, `ProcessForm` und `ProcessGroupForm`;
  `ProcessPatterns::grantableRoles()` nutzt `StartRoles::grantable()`.
- **Matrix:** `App\Processes\Overview\AutomationRights::build(app)` → `roles`, `sections` (Gruppen, „Weitere“,
  „Knöpfe an Datensätzen“ für Regeln mit Startrecht), je Zeile `definition`, `kind`, `active`, `approved`, `effect`,
  `cells` (`start`: Liste von `StartSource`, `task`: aus `ProcessFormat::taskRoles()`). `canSee()` = verwalten,
  überwachen oder `roles.view` in der App. Seite `AutomationRightsPage` (Slug `automation/rights`, ohne Navigation),
  Ansicht `filament.pages.automation-rights` mit `data-rights-*`-Markierungen; Farben über CSS-Variablen
  (`var(--success-600)` usw.), nicht über Tailwind-Klassen, die das Panel-CSS nicht enthält.
- **Paket:** `AppDefinition` exportiert Gruppenrechte nur für mitgegebene Gruppen; `AppDefinitionValidator::roles()`
  verlangt eine Gruppe des Pakets; `DefinitionAutomations::copyReferences()` zieht `processes.group.<key>` auf die neuen
  Schlüssel und sortiert die Rechte; `AppRemover` löscht die Gruppen der App über das Modell.
- **Wirkung:** `ProcessDefinitionForm::effectLabel()` fällt auf `CommandRegistry->get(...)->label()` zurück; die Namen
  der Ziele (Prozess, Auswertung, Menü, Arbeit, Tabelle) liefert `App\Processes\EffectTargets`, je Art mit einer
  Abfrage für die App.
- **Spur des Probelaufs:** `RuleTrace::mark()` merkt sich die Stelle vor einer Aktion; ihre Zeile steht damit vor den
  Zeilen der Regeln, die sie auslöst.
- **Tests:** `AutomationStartRightsTest` (inkl. Abfragebudget), `AppAutomationsTest`, `DemoSeedersTest` (Musikschule
  1.16), Browser `ProcessFlowsTest` (PRZ-74, PRZ-75, PRZ-78).

## Anhang A – Schritt-für-Schritt-Anleitungen

Die Kapitel 1–18 beschreiben jeden Baustein für sich. Dieser Anhang führt für die neun häufigsten Aufgaben von der
leeren Datei bis zum getesteten Ergebnis. Alle Beispiele stammen aus dem Beispiel-Plugin **Lager-Tafel**
(`plugins/lager-tafel`). Sein Code ist mit Tests auf PostgreSQL, MySQL und MariaDB abgesichert, die Ausschnitte hier
laufen also so, wie sie dastehen.

| Anleitung | Baustein im Plugin | Datei |
|---|---|---|
| [A.1 Eigene Tabellensicht](#a1-eigene-tabellensicht) | Lagerspiegel: je Artikel eine Zeile, je Lagerort eine Spalte | `src/Pages/Lagerspiegel.php` |
| [A.2 Eigenes Bearbeiten-Formular](#a2-eigenes-bearbeiten-formular) | Lagertafel: Bestand per Drag and Drop umbuchen | `src/Pages/Lagertafel.php`, `resources/views/lagertafel.blade.php` |
| [A.3 Widget](#a3-widget) | Kachel „Lager: Bestand je Lagerort“ | `src/Widgets/StockByLocationChart.php` |
| [A.4 Aktion in einer bestehenden Tabellensicht](#a4-aktion-in-einer-bestehenden-tabellensicht) | Knöpfe in der Datenansicht Artikel | `LagerTafelPlugin::dataActions()` |
| [A.5 Listener](#a5-listener) | Artikelnummer vereinheitlichen und sperren | `src/Listeners/` |
| [A.6 Prüfregeln](#a6-prüfregeln) | „Artikelnummer (Lager-Demo)“ | `src/ArticleNumber.php`, `LagerTafelPlugin::fieldRules()` |
| [A.7 Menüvorschläge](#a7-menüvorschläge) | Lagerspiegel und Lagertafel im Menü | `LagerTafelPlugin::menuSuggestions()` |
| [A.8 Geplante Aufgaben](#a8-geplante-aufgaben) | Inventur-Erinnerung, Mindestbestand melden | `src/Tasks/` |
| [A.9 Handbuch mitliefern](#a9-handbuch-mitliefern) | Benutzerhandbuch in vier Sprachen | `docs/manual/`, `LagerTafelPlugin::manuals()` |

**Ausprobieren:** Lager-Demo einspielen (`php artisan db:seed --class=LagerDemoSeeder`), unter
**Administration › Anwendung › Plugins** bei *Lager-Tafel* „Menüeinträge anlegen“, dann **Lager (Demo) › Lager führen › Lagerspiegel** bzw.
**Lagertafel**. Die Tests: `vendor/bin/phpunit --testsuite Plugins --filter LagerTafelTest`.

### Typsicher programmieren

Plugins laufen innerhalb von SAFT – ein Tippfehler in einem Tabellen- oder Rechtnamen fällt sonst erst in der
Produktion auf. Alle Beispiele halten sich deshalb an dieselben Regeln:

- **`declare(strict_types=1);`** in jeder Datei, Klassen **`final`**, Eigenschaften, Parameter und Rückgaben **typisiert**.
- **Namen als Konstanten:** die id des Plugins (`LagerTafelPlugin::ID`), Routen (`Lagerspiegel::ROUTE`), Tabellen
  (`Warehouse::ARTICLES`) und der Präfix der Übersetzungen (`private const string T = 'lager-tafel::tafel.';`). Ein
  falscher Name ist dann ein Fehler der IDE, kein leeres Ergebnis zur Laufzeit.
- **Array-Formen im PHPDoc**, wo PHP selbst keinen genaueren Typ kennt:
  `@return array<int, array<int, int>>` oder `@return list<array{id: int, label: string, quantity: int}>`.
- **Werte aus Datensätzen umwandeln:** `getAttribute()` liefert `mixed` – je nach Datenbank auch Zahlen als Text.
  Wandeln Sie sofort um: `(int) $record->getAttribute('menge')`.
- **Fachlogik ohne Bezug zu SAFT** in eigene Klassen (hier `ArticleNumber`): einfach zu testen, ohne Datenbank.
- **Lesezugriffe an einer Stelle bündeln:** `Warehouse` kapselt alle Abfragen auf die Lager-Tabellen. Seiten, Kachel und
  Listener rufen nur seine Methoden auf; ändert sich ein Feldname, ist es eine Stelle.

**Abhängigkeit von einem anderen Plugin:** Die Lagertafel bucht über `StockTransfer` des Plugins *Lager-Umbuchung*,
statt den Ablauf zu kopieren. Ein anderes Plugin gehört – anders als SAFT selbst – in `require` der `composer.json`:

```json
"require": { "php": "^8.4", "filament/filament": "^5.0", "saft/lager-umbuchung": "^1.3" }
```

Ist *Lager-Umbuchung* ausgeschaltet, ruht Lager-Tafel mit: `missingDependencies()` meldet „Plugin Lager-Umbuchung ist
ausgeschaltet“, und die Seiten zeigen den Hinweis aus A.1. Der Test dazu nutzt `withoutPlugin()`:

```php
$this->withoutPlugin('lager-umbuchung', function (): void {
    Livewire::withQueryParams(['artikel' => $this->screw])->test(Lagertafel::class)
        ->assertSee('Plugin Lager-Umbuchung ist ausgeschaltet')
        ->assertDontSeeHtml('wire:sort:group-id');
});
```

### A.1 Eigene Tabellensicht

**Wozu:** Die Datenansicht von SAFT zeigt eine Tabelle so, wie sie im Table-Designer steht. Eine eigene Tabellensicht
lohnt sich, wenn Zeilen oder Spalten anders entstehen sollen – hier der *Lagerspiegel*: je Artikel eine Zeile, je
Lagerort eine Spalte mit dem Bestand, dazu Gesamtbestand und Mindestbestand. Die Spalten der Lagerorte entstehen zur
Laufzeit. **Nicht nötig** ist eine eigene Sicht für andere Spalten, Filter oder Sortierung derselben Tabelle – das
richtet die Administration im Table-Designer bzw. mit einer Auswertung ein.

**Schritt 1 – Seite mit Tabelle anlegen** (`src/Pages/Lagerspiegel.php`). Eine Filament-Seite mit `HasTable` und
`InteractsWithTable`; Adresse mit der id beginnen, nicht selbst in die Navigation eintragen, Zugriff über das Recht
des Plugins:

```php
final class Lagerspiegel extends Page implements HasTable
{
    use InteractsWithTable;

    public const string ROUTE = 'filament.admin.pages.lager-tafel.lagerspiegel';

    private const string T = 'lager-tafel::tafel.matrix.';

    protected static ?string $slug = 'lager-tafel/lagerspiegel';

    protected static bool $shouldRegisterNavigation = false;

    /** @var array<int, array<int, int>>|null Bestände je Artikel und Lagerort, einmal je Anfrage geladen */
    private ?array $matrix = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can(LagerTafelPlugin::ID.'.view') ?? false;
    }
```

**Schritt 2 – Hinweis statt Fehler.** Fehlen Tabellen der Lager-Demo oder Datenrechte, zeigt die Seite einen Hinweis
und keine Tabelle. `content()` legt fest, was die Seite zeigt; `EmbeddedTable` ist die Tabelle:

```php
public function content(Schema $schema): Schema
{
    if (! $this->warehouse()->available()) {
        return $schema->components([Callout::make(__('lager-tafel::tafel.unavailable_title'))
            ->description(__('lager-tafel::tafel.unavailable').' '.implode('; ', $this->warehouse()->missing()))
            ->warning()]);
    }

    if (! $this->warehouse()->canRead()) {
        return $schema->components([Callout::make(__('lager-tafel::tafel.no_rights'))->danger()]);
    }

    return $schema->components([EmbeddedTable::make()]);
}
```

**Schritt 3 – Abfrage und Spalten.** Die Zeilen kommen aus `Saft::table(…)->query()` – damit gelten die Datenrechte,
und Datensätze im Papierkorb sind ausgenommen. Spalten, die es in der Tabelle gibt, sind gewöhnliche `TextColumn`s
mit `searchable()` und `sortable()`. Berechnete Spalten erhalten ihren Wert über `state()`; die Bestände lädt die
Seite **einmal** für alle Zeilen (`$this->matrix`), nicht je Zeile eine Abfrage:

```php
public function table(Table $table): Table
{
    $warehouse = $this->warehouse();

    if (! $warehouse->available() || ! $warehouse->canRead()) {
        return $table->records(static fn (): array => []);     // content() zeigt den Hinweis
    }

    $locationColumns = [];

    foreach ($warehouse->locations() as $id => $label) {
        $locationColumns[] = TextColumn::make('lagerort_'.$id)
            ->label($label)
            ->state(fn (DynamicRecord $record): int => $this->stocks($record)[$id] ?? 0)
            ->numeric()
            ->alignEnd()
            ->color(static fn (int $state): ?string => $state === 0 ? 'gray' : null);
    }

    $hasMinimum = $warehouse->hasMinimum();

    return $table
        ->query(static fn (): Builder => Saft::table(Warehouse::ARTICLES)->query())
        ->defaultSort('artikelnummer')
        ->columns([
            TextColumn::make('artikelnummer')->label(__(self::T.'number'))->searchable()->sortable(),
            TextColumn::make('bezeichnung')->label(__(self::T.'article'))->searchable()->sortable()->wrap(),
            ...$locationColumns,
            TextColumn::make('gesamt')
                ->label(__(self::T.'total'))
                ->state(fn (DynamicRecord $record): int => array_sum($this->stocks($record)))
                ->numeric()->alignEnd()->weight('bold'),
            TextColumn::make('mindestbestand')->label(__(self::T.'minimum'))->numeric()->alignEnd()->sortable()
                ->visible($hasMinimum),
        ])
        // …
}
```

**Schritt 4 – Filter und Zeilenaktionen.** Ein Filter verändert die Abfrage; hier liefert `Warehouse` die Schlüssel der
Artikel unter dem Mindestbestand. Die Zeilenaktion öffnet die Lagertafel (A.2) für den Artikel:

```php
        ->filters([
            Filter::make('unter_mindestbestand')
                ->label(__(self::T.'below_minimum'))
                ->toggle()
                ->visible($hasMinimum)
                ->query(fn (Builder $query): Builder => $query->whereKey($this->warehouse()->belowMinimum())),
        ])
        ->recordActions([
            Action::make('verteilen')
                ->label(__('lager-tafel::tafel.actions.board'))
                ->icon('heroicon-o-view-columns')
                ->iconButton()
                ->visible(static fn (): bool => Lagertafel::canAccess())
                ->url(static fn (DynamicRecord $record): string => Lagertafel::getUrl(['artikel' => $record->getKey()])),
        ]);
```

**Schritt 5 – ins Menü bringen und Rechte vergeben:** Menüvorschlag (A.7), danach in der Rollenverwaltung das Recht
*Lager-Tafel: Lagerspiegel anzeigen* und die Datenrechte *anzeigen* auf Artikel, Lagerorte und Bestände.

**Testen:**

```php
Livewire::test(Lagerspiegel::class)
    ->assertCanSeeTableRecords([$schraube, $nagel])
    ->assertTableColumnStateSet('lagerort_'.$nord, 10, $schraube->getKey())
    ->searchTable('Nagel')
    ->assertCanNotSeeTableRecords([$schraube])
    ->searchTable('')
    ->filterTable('unter_mindestbestand')
    ->assertCanSeeTableRecords([$nagel]);
```

**Stolpersteine:**

- **Suchen und Sortieren** gehen nur bei Spalten, die es in der Tabelle gibt. Berechnete Spalten (`state()`) lassen sich
  weder durchsuchen noch sortieren – dafür bräuchte es die Werte in der Datenbank.
- **Keine Abfrage je Zeile:** `state()` läuft für jede Zelle. Laden Sie Zusatzdaten einmal in eine Eigenschaft.
- **Verknüpfungen** zeigen in der Tabelle den gespeicherten Schlüssel. Brauchen Sie die Bezeichnung, laden Sie die
  Zuordnung Schlüssel → Bezeichnung einmal (wie `Warehouse::locations()`) und geben sie in `state()` aus.
- `Saft::table()` wirft ohne Leserecht eine `AuthorizationException`. Prüfen Sie `can('view')` vorher und zeigen Sie
  einen Hinweis, statt die Seite scheitern zu lassen.

### A.2 Eigenes Bearbeiten-Formular

**Wozu:** Das Formular von SAFT bearbeitet einen Datensatz einer Tabelle. Ein eigenes Formular braucht es, wenn ein
Vorgang mehrere Datensätze oder Tabellen auf einmal ändert oder anders bedient werden soll. Die *Lagertafel* zeigt
für einen Artikel je Lagerort eine Karte mit dem Bestand. Wer den Bestand auf eine andere Karte zieht, gibt im
Dialog die Menge ein; gebucht werden zwei Lagerbewegungen in einer Transaktion.

> Ein Plugin ersetzt das Standard-Formular einer Tabelle nicht. Ein eigenes Formular ist immer eine eigene Seite, die
> ein Menüeintrag (A.7) oder ein Knopf in der Datenansicht (A.4) öffnet.

**Schritt 1 – Seite mit eigener View** (`src/Pages/Lagertafel.php`). Für Drag and Drop braucht die Seite eigenes HTML,
deshalb eine View aus dem Plugin (`view('lager-tafel::lagertafel')` liegt unter `resources/views/lagertafel.blade.php`):

```php
final class Lagertafel extends Page
{
    public const string ROUTE = 'filament.admin.pages.lager-tafel.lagertafel';

    private const string T = 'lager-tafel::tafel.board.';

    protected static ?string $slug = 'lager-tafel/lagertafel';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'lager-tafel::lagertafel';

    /** @var array{artikel?: int|string|null} Zustand des Formulars (Auswahl des Artikels) */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can(LagerTafelPlugin::ID.'.transfer') ?? false;
    }

    /** Vorbelegung aus dem Knopf „Auf Lagertafel verteilen“ (?artikel=…). */
    public function mount(): void
    {
        $this->form->fill(['artikel' => request()->integer('artikel') ?: null]);
    }
```

**Schritt 2 – Formular für die Auswahl.** Ein gewöhnliches Filament-Formular; `live()` zeichnet die Tafel neu, sobald
ein Artikel gewählt ist:

```php
public function form(Schema $schema): Schema
{
    return $schema
        ->statePath('data')
        ->components($this->ready() ? [
            Select::make('artikel')
                ->label(__(self::T.'article'))
                ->options(fn (): array => $this->warehouse()->articles())
                ->searchable()
                ->live(),
        ] : []);
}
```

**Schritt 3 – Daten für die View.** Öffentliche Methoden der Seite sind in der View als `$this->…()` aufrufbar.
`board()` liefert je Lagerort eine Karte – auch ohne Bestand, denn dorthin soll man ziehen können:

```php
/** @return list<array{id: int, label: string, quantity: int}> */
public function board(): array
{
    if (($article = $this->article()) === null) {
        return [];
    }

    $stocks = $this->warehouse()->stocksOf($article);
    $cards = [];

    foreach ($this->warehouse()->locations() as $id => $label) {
        $cards[] = ['id' => $id, 'label' => $label, 'quantity' => $stocks[$id] ?? 0];
    }

    return $cards;
}
```

**Schritt 4 – Drag and Drop in der View.** Livewire 4 bringt `wire:sort` mit; zusätzliches JavaScript ist nicht nötig.
Alle Karten bilden eine Gruppe (`wire:sort:group`), damit sich zwischen ihnen ziehen lässt. Jede Karte nennt ihre
Kennung (`wire:sort:group-id`), das ziehbare Element seinen Schlüssel (`wire:sort:item`, hier der Quellort):

```blade
<x-filament-panels::page>
    {{ $this->content }}

    @if ($this->article() !== null)
        <div class="lager-tafel-board">
            @foreach ($this->board() as $card)
                <x-filament::section :heading="$card['label']" compact wire:key="lager-tafel-card-{{ $card['id'] }}">
                    <div class="lager-tafel-drop"
                         wire:sort="drop"
                         wire:sort:group="lager-tafel"
                         wire:sort:group-id="{{ $card['id'] }}">
                        @if ($card['quantity'] > 0)
                            <div class="lager-tafel-item"
                                 wire:key="lager-tafel-item-{{ $card['id'] }}-{{ $card['quantity'] }}"
                                 wire:sort:item="{{ $card['id'] }}">
                                <x-filament::badge size="lg" icon="heroicon-m-cube">{{ $card['quantity'] }}</x-filament::badge>
                            </div>
                        @else
                            <span class="lager-tafel-empty" wire:sort:ignore>{{ __('lager-tafel::tafel.board.empty') }}</span>
                        @endif
                    </div>
                </x-filament::section>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
```

**Gestaltung:** SAFT liefert die Oberfläche mit dem fertig übersetzten CSS von Filament aus. Tailwind-Klassen aus
Views eines Plugins sind darin **nicht** enthalten und wirken nicht. Verwenden Sie Filament-Komponenten
(`<x-filament::section>`, `<x-filament::badge>`, `<x-filament::button>` …) und für den Rest ein `<style>`-Block in der
View, mit dem Präfix der Plugin-id und den Farbvariablen von Filament (`var(--gray-300)`, `var(--primary-500)`), damit
der dunkle Modus passt:

```css
.lager-tafel-drop { min-height: 4.5rem; border: 2px dashed var(--gray-300); border-radius: .75rem; /* … */ }
.dark .lager-tafel-drop { border-color: var(--gray-600); }
```

**Schritt 5 – Ablegen entgegennehmen.** Beim Ablegen ruft Livewire die Methode aus `wire:sort` mit dem Schlüssel des
Elements, der Position und der Kennung der Zielkarte auf. Die Seite bucht noch nicht, sondern öffnet einen Dialog:

```php
public function drop(int|string $item, int $position, int|string $target): void
{
    abort_unless(self::canAccess(), 403);                 // Livewire-Aufrufe lassen sich auch ohne Oberfläche auslösen
    [$from, $to] = [(int) $item, (int) $target];

    if ($from === $to || $this->article() === null) {
        return;
    }

    $this->mountAction('transfer', ['from' => $from, 'to' => $to]);
}
```

**Schritt 6 – Dialog und Buchung.** Eine Aktion `transferAction()` gehört automatisch zur Seite. Die Argumente aus
`mountAction()` stehen in `$arguments`; `maxValue()` verhindert schon im Dialog zu grosse Mengen:

```php
public function transferAction(): Action
{
    return Action::make('transfer')
        ->modalHeading(fn (array $arguments): string => __(self::T.'modal', [
            'from' => $this->warehouse()->locations()[(int) $arguments['from']] ?? '?',
            'to' => $this->warehouse()->locations()[(int) $arguments['to']] ?? '?',
        ]))
        ->modalSubmitActionLabel(__(self::T.'submit'))
        ->fillForm(fn (array $arguments): array => ['menge' => $this->available((int) $arguments['from'])])
        ->schema(fn (array $arguments): array => [
            TextInput::make('menge')
                ->label(__(self::T.'quantity'))
                ->integer()
                ->required()
                ->minValue(1)
                ->maxValue($this->available((int) $arguments['from'])),
        ])
        ->action(function (array $data, array $arguments): void {
            abort_unless(self::canAccess(), 403);
            $this->transfer((int) $arguments['from'], (int) $arguments['to'], (int) $data['menge']);
        });
}
```

Die Buchung selbst übernimmt `StockTransfer` des Plugins *Lager-Umbuchung* (zwei Lagerbewegungen in
`Saft::transaction()`, siehe [Kapitel 17.1](#171-lager-umbuchung)). Fehler zeigt die Seite als Meldung an – auch die
Ablehnung eines Listeners (`RecordRejected`) und Verstösse gegen Prüfregeln (`ValidationException`):

```php
try {
    $transfers->transfer((int) $this->article(), $from, $to, $quantity);
} catch (TransferRejected|RecordRejected $e) {
    Notification::make()->danger()->title($e->getMessage())->send();

    return;
} catch (ValidationException $e) {
    Notification::make()->danger()->title(__(self::T.'invalid'))->body(implode("\n", Arr::flatten($e->errors())))->send();

    return;
}
```

Nach der Aktion zeichnet Livewire die Seite neu; die Tafel zeigt die neuen Bestände.

**Testen:** Ziehen lässt sich im Feature-Test nicht, wohl aber der Aufruf, den Livewire beim Ablegen macht:

```php
Livewire::withQueryParams(['artikel' => $schraube])->test(Lagertafel::class)
    ->assertSeeHtml('wire:sort:group-id="'.$sued.'"')
    ->call('drop', (string) $nord, 0, (string) $sued)
    ->assertActionMounted(TestAction::make('transfer')->arguments(['from' => $nord, 'to' => $sued]))
    ->fillForm(['menge' => 11])
    ->callMountedAction()
    ->assertHasFormErrors(['menge' => 'max'])
    ->fillForm(['menge' => 4])
    ->callMountedAction()
    ->assertNotified('4 Stück von Nord nach Süd umgebucht.');
```

**Stolpersteine:**

- **`wire:key` mit dem Inhalt:** Das gezogene Element hängt der Browser in die Zielkarte. Ein Schlüssel, der die Menge
  enthält, sorgt dafür, dass Livewire es nach der Buchung sauber neu zeichnet – auch wenn der Dialog abgebrochen wird.
- **Rechte zweimal prüfen:** in `canAccess()` und in jeder Methode, die etwas ändert (`drop()`, `action()`).
- **Bedienung ohne Maus:** Drag and Drop geht nicht mit der Tastatur. Bieten Sie denselben Vorgang zusätzlich als
  Formular an – hier die Seite *Umbuchung* des Plugins Lager-Umbuchung.
- **Eingaben mehrerer Tabellen** schreiben Sie in `Saft::transaction()`, damit nichts halb gebucht wird.

### A.3 Widget

**Wozu:** Eine Kachel auf dem **Dashboard** zeigt eine Kennzahl oder ein Diagramm, ohne dass man eine Seite öffnen
muss. Die Kachel *Lager: Bestand je Lagerort* summiert die Bestände aller Artikel je Lagerort als Balkendiagramm.

**Schritt 1 – Klasse unter `src/Widgets` anlegen.** SAFT findet sie dort selbst. Filament bietet als Grundlage
`StatsOverviewWidget` (Kennzahlen), `ChartWidget` (Diagramme mit Chart.js) und `TableWidget` (Tabelle). Das Interface
`DashboardWidget` liefert die Bezeichnung für „Dashboard anpassen“:

```php
final class StockByLocationChart extends ChartWidget implements DashboardWidget
{
    protected static ?int $sort = 51;                     // Reihenfolge beim ersten Anzeigen

    protected int|string|array $columnSpan = 1;           // halbe Breite; 'full' = breiter Bereich unten

    protected ?string $maxHeight = '16rem';

    public static function dashboardLabel(): string
    {
        return __('lager-tafel::tafel.widget.label');
    }
```

**Schritt 2 – wer die Kachel sieht.** `canView()` prüft das Recht des Plugins, ob die Lager-Demo da ist, und die
Datenrechte. Ohne diese Prüfung scheitert das Dashboard für alle, denen ein Recht fehlt:

```php
public static function canView(): bool
{
    $warehouse = app(Warehouse::class);

    return Lagerspiegel::canAccess() && $warehouse->available() && $warehouse->canRead();
}
```

**Schritt 3 – Daten liefern.** Ein `ChartWidget` gibt Datenreihen und Beschriftungen im Format von Chart.js zurück:

```php
protected function getType(): string
{
    return 'bar';
}

/** @return array{datasets: list<array{label: string, data: list<int>}>, labels: list<string>} */
protected function getData(): array
{
    $warehouse = app(Warehouse::class);
    $totals = [];

    foreach ($warehouse->matrix() as $stocks) {
        foreach ($stocks as $location => $quantity) {
            $totals[$location] = ($totals[$location] ?? 0) + $quantity;
        }
    }

    $locations = $warehouse->locations();

    return [
        'datasets' => [[
            'label' => __('lager-tafel::tafel.widget.quantity'),
            'data' => array_values(array_map(static fn (int $id): int => $totals[$id] ?? 0, array_keys($locations))),
        ]],
        'labels' => array_values($locations),
    ];
}
```

**Verwenden:** Nach der Installation erscheint die Kachel auf dem Dashboard aller Personen, für die `canView()` wahr
ist. Jede Person kann sie unter **Dashboard anpassen** verschieben oder ausblenden. Ein eigenes Recht der
Administration für die Kachel braucht es nicht – sie folgt dem Recht des Plugins.

**Testen:**

```php
$this->assertFalse(StockByLocationChart::canView(), 'Ohne Lager-Demo.');
$data = (fn (): array => $this->getData())->call(new StockByLocationChart);
$this->assertSame(['Nord', 'Süd'], $data['labels']);
$key = 'plugin:Saft.LagerTafel.Widgets.StockByLocationChart';                 // Schlüssel auf dem Dashboard
$this->assertSame('Lager: Bestand je Lagerort', Livewire::test(Dashboard::class)->instance()->cards()[$key]['label']);
```

**Stolpersteine:**

- **Nur auf einer eigenen Seite:** `protected static bool $isDiscovered = false;` im Widget, auf der Seite
  `getHeaderWidgets()` bzw. `getFooterWidgets()`.
- **Teure Abfragen** laufen bei jedem Aufruf des Dashboards. Lesen Sie mit einer Abfrage für alle Werte, nicht je
  Balken eine.

### A.4 Aktion in einer bestehenden Tabellensicht

**Wozu:** Ein Knopf in der Datenansicht einer Tabelle von SAFT führt von dort in Ihr Plugin – ohne dass die
Administration etwas einrichten muss. Lager-Tafel setzt zwei Knöpfe in die Datenansicht **Artikel**: *Lagerspiegel*
über der Tabelle und *Auf Lagertafel verteilen* in jeder Zeile.

**Schritt 1 – Knöpfe in der Plugin-Klasse anmelden.** `DataAction` nennt die Tabelle, den Platz und eine Closure, die
eine Filament-Aktion baut:

```php
public function dataActions(): array
{
    return [
        new DataAction(Warehouse::ARTICLES, DataAction::TABLE, static fn (): Action => Action::make('lagerTafelSpiegel')
            ->label(__(self::T.'actions.matrix'))
            ->icon('heroicon-o-table-cells')
            ->color('gray')
            ->visible(static fn (): bool => Lagerspiegel::canAccess())
            ->url(static fn (): string => Lagerspiegel::getUrl())),
        new DataAction(Warehouse::ARTICLES, DataAction::RECORD, static fn (): Action => Action::make('lagerTafelVerteilen')
            ->label(__(self::T.'actions.board'))
            ->tooltip(__(self::T.'actions.board'))
            ->icon('heroicon-o-view-columns')
            ->iconButton()
            ->visible(static fn (): bool => Lagertafel::canAccess())
            ->url(static fn (DynamicRecord $record): string => Lagertafel::getUrl(['artikel' => $record->getKey()]))),
    ];
}
```

- `DataAction::TABLE` – über der Tabelle, neben „Neu“ und „Export“.
- `DataAction::RECORD` – in jeder Zeile, neben „Details“; Closures erhalten den Datensatz als `DynamicRecord $record`.
- **Namen der Aktionen** mit einem Präfix aus der id (`lagerTafel…`), damit sie nicht mit Aktionen von SAFT oder anderen
  Plugins kollidieren.
- **Herkunft:** SAFT hängt an den Tooltip „Aus dem Plugin …“ an (ein eigener Tooltip bleibt vorne). Ebenso tragen Seiten
  des Plugins unter dem Titel und Dashboard-Kacheln darunter das Etikett „Plugin: …“, Arten geplanter Aufgaben den
  Zusatz „(Plugin …)“. Die Zuordnung geschieht über den Namensraum der Klassen; das Plugin muss nichts dafür tun.

**Schritt 2 – Ziel entgegennehmen.** Die Seite liest die Vorbelegung aus der Adresse, siehe `mount()` in A.2.

**Statt einer Seite einen Dialog öffnen:** Mit `schema()` und `action()` statt `url()` öffnet der Knopf ein
Dialogfenster in der Datenansicht – z. B. für eine kurze Eingabe, die über `Saft::table(…)` gespeichert wird. Prüfen Sie
das Recht dann auch in `action()`.

**Testen** mit `dataView()` aus `PluginTestCase`:

```php
$this->dataView('lager_artikel')
    ->assertActionVisible(TestAction::make('lagerTafelSpiegel')->table())
    ->assertActionHasUrl(TestAction::make('lagerTafelVerteilen')->table($schraube), Lagertafel::getUrl(['artikel' => $schraube->getKey()]));

$this->actingWithPermissions(['lager-tafel.view', 'data.lager_artikel.view']);
$this->dataView('lager_artikel')->assertActionHidden(TestAction::make('lagerTafelVerteilen')->table($schraube));
```

**Stolpersteine:**

- **Ausblenden oder ausgrauen:** `visible()` für Knöpfe, die eine Person nie benutzen darf; `disabled()` für Knöpfe, die
  nur bei diesem Datensatz nicht gehen (wie „Umbuchen“ ohne Bestand im Plugin Lager-Umbuchung) – so bleiben die
  Knöpfe der Zeilen untereinander.
- **Zeilen ohne Schlüssel** (z. B. aus Views) erhalten keine Zeilenaktionen.
- **Ruht das Plugin** (fehlende Tabellen oder Felder), erscheinen seine Knöpfe nicht.

### A.5 Listener

**Wozu:** Ein Listener setzt eine Geschäftsregel durch, die **überall** gilt, wo Datensätze einer Tabelle geändert
werden: in der Datenansicht, beim Import, über die Schnittstelle und in geplanten Aufgaben. Eine Seite des Plugins
kann das nicht – sie sieht nur ihre eigenen Eingaben. Typische Aufgaben:

| Aufgabe | Ereignis | Beispiel |
|---|---|---|
| Werte vereinheitlichen oder ergänzen | `RecordSaving` | Artikelnummer in Grossbuchstaben |
| Änderung ablehnen, die über mehrere Tabellen falsch wäre | `RecordSaving`, `RecordDeleting` | Nummer gesperrt, sobald es Lagerbewegungen gibt |
| Folgebuchungen in anderen Tabellen | `RecordSaved`, `RecordDeleted` | Lagerbewegung bucht den Bestand (Lager-Umbuchung) |
| Benachrichtigen | `RecordSaved` | Mindestbestand unterschritten (Lager-Umbuchung) |

**Nicht nötig** ist ein Listener für Prüfungen eines einzelnen Felds (dafür eine Prüfregel, A.6, oder die Regeln des
Table-Designers) und für das Löschen verknüpfter Datensätze – das lehnt SAFT selbst ab, solange Datensätze anderer
Tabellen darauf verweisen.

**Schritt 1 – Werte setzen** (`src/Listeners/NormalizeArticleNumber.php`). Ein Listener ist eine Klasse mit
`__invoke()`, die das Ereignis erhält. In `RecordSaving` ändern Sie den Datensatz direkt; berechnete Felder sehen
danach den neuen Wert:

```php
final class NormalizeArticleNumber
{
    public function __invoke(RecordSaving $event): void
    {
        $number = $event->value('artikelnummer');

        if (is_string($number) && $number !== '') {
            $event->record->setAttribute('artikelnummer', ArticleNumber::normalize($number));
        }
    }
}
```

**Schritt 2 – Ablehnen** (`src/Listeners/LockArticleNumber.php`). `previous()` liefert den Wert vor der Änderung,
`creating()` sagt, ob der Datensatz neu ist. Eine `RecordRejected` bricht das Speichern ab; SAFT zeigt die Meldung
an, beim Import als Fehler der Zeile:

```php
final class LockArticleNumber
{
    private const string MOVEMENTS = 'lager_bewegungen';

    public function __invoke(RecordSaving $event): void
    {
        if ($event->creating() || ! Saft::hasTable(self::MOVEMENTS)) {
            return;
        }

        $before = ArticleNumber::normalize((string) $event->previous('artikelnummer'));
        $after = ArticleNumber::normalize((string) $event->value('artikelnummer'));

        if ($before === $after) {
            return;
        }

        // Ohne Rechteprüfung lesen: Die Regel gilt auch für Personen, die Lagerbewegungen nicht sehen dürfen.
        $used = Saft::table(self::MOVEMENTS)->withoutAuthorization()->query()
            ->where('artikel_id', $event->record->getKey())
            ->exists();

        if ($used) {
            throw new RecordRejected(__('lager-tafel::tafel.errors.number_locked', ['number' => $before]));
        }
    }
}
```

**Schritt 3 – in der Plugin-Klasse anmelden.** Je Tabelle und Ereignis ein `RecordListener`; mehrere Listener für
dasselbe Ereignis laufen in der angegebenen Reihenfolge:

```php
public function recordListeners(): array
{
    return [
        new RecordListener(Warehouse::ARTICLES, RecordSaving::class, NormalizeArticleNumber::class),
        new RecordListener(Warehouse::ARTICLES, RecordSaving::class, LockArticleNumber::class),
    ];
}
```

**Verwenden:** Nichts einzurichten – nach der Installation wirkt der Listener sofort, für alle Personen. Auf der Seite
**Plugins** sieht die Administration, an welchen Tabellen ein Plugin mithört.

**Testen:** Listener eines installierten Plugins sind in Tests aktiv. Testdaten, die die eigene Regel verletzen müssten,
legen Sie mit `$this->withoutPluginEvents(fn () => …)` an. Um Ihr Plugin ohne die Listener *eines* anderen Plugins zu
testen, schalten Sie nur dieses mit `$this->withoutPlugin('<id>', fn () => …)` aus.

```php
$artikel = Saft::table('lager_artikel')->create(['artikelnummer' => ' b-2001 ', 'bezeichnung' => 'Dübel']);
$this->assertSame('B-2001', $artikel->fresh()->getAttribute('artikelnummer'));

$this->expectException(RecordRejected::class);
Saft::table('lager_artikel')->update($schraube, ['artikelnummer' => 'A-9999']);   // hat Lagerbewegungen
```

**Stolpersteine:**

- **Rechte:** Ein Listener läuft mit den Rechten der Person, die speichert. Lesen oder schreiben Sie dort, wo die Regel
  für alle gelten muss, mit `withoutAuthorization()` – und begründen Sie es im Kommentar.
- **Endlosschleifen:** Schreibt ein Listener in `RecordSaved` in dieselbe Tabelle, löst er sich selbst wieder aus.
  Merken Sie sich mit einer statischen Eigenschaft, dass Sie gerade schreiben (wie `StockLedger::$writing` im Plugin
  Lager-Umbuchung).
- **Nur ablehnen, was fachlich falsch ist:** Die Ablehnung trifft jede Datenansicht und jeden Import, auch einen ganzen
  Import wegen einer Zeile.
- **Demo-Daten:** Beim Einspielen der Demo-Daten sind die Ereignisse für Plugins ausgeschaltet.

### A.6 Prüfregeln

**Wozu:** Eine Prüfregel prüft den Wert **eines Felds**, z. B. eine IBAN oder das Format einer Artikelnummer. Anders als
ein Listener wirkt sie nur dort, wo die Administration sie im Table-Designer auswählt – das Plugin liefert die Regel,
die Administration entscheidet, wo sie gilt.

**Schritt 1 – die Prüfung ohne Bezug zu SAFT** (`src/ArticleNumber.php`). So lässt sie sich ohne Datenbank testen und
vom Listener (A.5) mitbenutzen:

```php
final class ArticleNumber
{
    private const string PATTERN = '/^[A-Z]-\d{4}$/';

    /** Schreibweise vereinheitlichen: Leerzeichen weg, Grossbuchstaben („ a-1001 “ → „A-1001“). */
    public static function normalize(string $value): string
    {
        return mb_strtoupper(preg_replace('/\s+/u', '', $value) ?? $value);
    }

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, self::normalize($value)) === 1;
    }
}
```

**Schritt 2 – Regel in der Plugin-Klasse anmelden.** `check` gibt die Fehlermeldung zurück oder `null`, wenn der Wert
in Ordnung ist. `types` bestimmt, bei welchen Feldtypen die Regel zur Auswahl steht (`string`, `text`, `integer`,
`decimal`):

```php
public function fieldRules(): array
{
    return [new FieldRule(
        name: 'artikelnummer',
        label: __(self::T.'rules.article_number'),
        types: ['string'],
        check: static fn (mixed $value): ?string => ArticleNumber::isValid((string) $value)
            ? null
            : __(self::T.'rules.article_number_invalid'),
        description: __(self::T.'rules.article_number_description'),   // erscheint im Table-Designer
    )];
}
```

**Schritt 3 – Texte in allen Sprachen.** Bezeichnung und Meldung kommen aus `lang/{de,en,fr,it}/tafel.php`. Die
Bezeichnung erscheint im Table-Designer, die Meldung beim Feld.

**Verwenden:** Im **Table-Designer** beim Feld *Artikelnummer* unter **Weitere Prüfungen** „Artikelnummer (Lager-Demo)“
wählen. Gespeichert wird die Regel als `lager-tafel.artikelnummer`. Sie gilt danach bei der Erfassung, beim Import und
über `Saft::table(…)`; leere Werte prüft sie nicht (dafür gibt es „Pflichtfeld“).

**Testen:** In `createTable()` wählen Sie die Regel wie der Table-Designer:

```php
$this->createTable('lager_artikel', 'Artikel', [
    ['name' => 'artikelnummer', 'label' => 'Nummer', 'type' => 'string', 'options' => ['length' => 20],
     'validation_rules' => ['checks' => ['lager-tafel.artikelnummer']]],
    // …
]);

$this->expectException(ValidationException::class);
Saft::table('lager_artikel')->create(['artikelnummer' => '1001', 'bezeichnung' => 'Falsch']);
```

**Stolpersteine:**

- **Name:** Kleinbuchstaben, Ziffern und Bindestriche; nach der ersten Installation nicht mehr ändern, sonst verlieren
  die Felder ihre Regel.
- **Prüfen und Speichern trennen:** Die Regel ändert keinen Wert. Soll eine andere Schreibweise gespeichert werden,
  übernimmt das ein Listener (A.5). Darum prüft `isValid()` den vereinheitlichten Wert – „a-1001“ besteht, gespeichert
  wird „A-1001“.
- **Fehlt das Plugin oder ruht es,** wird die Regel übersprungen; der Table-Designer zeigt beim Feld „nicht verfügbar“.

### A.7 Menüvorschläge

**Wozu:** Das Menü von SAFT kommt aus der Datenbank und gehört der Administration. Ein Plugin trägt sich deshalb nicht
selbst ein, sondern **schlägt** Einträge vor; die Administration übernimmt sie mit einem Klick und kann sie danach
verschieben, umbenennen oder löschen wie jeden anderen Eintrag.

**Schritt 1 – Seiten aus der Navigation von Filament heraushalten:** in jeder Seite
`protected static bool $shouldRegisterNavigation = false;` (siehe A.1 und A.2).

**Schritt 2 – Vorschläge in der Plugin-Klasse:**

```php
public function menuSuggestions(): array
{
    $group = ['de' => 'Lager (Demo)', 'en' => 'Warehouse (demo)', 'fr' => 'Entrepôt (démo)', 'it' => 'Magazzino (demo)'];
    $operations = ['de' => 'Lager führen', 'en' => 'Warehouse operations', 'fr' => 'Gestion de l’entrepôt', 'it' => 'Gestione del magazzino']; // Untermenü der Lager-Demo (seit API 1.7)

    return [
        new MenuSuggestion(
            route: Lagerspiegel::ROUTE,
            label: ['de' => 'Lagerspiegel', 'en' => 'Stock matrix', 'fr' => 'Matrice des stocks', 'it' => 'Matrice delle giacenze'],
            icon: 'heroicon-o-table-cells',
            permission: $this->permissionName('view'),
            group: $group,
            sortOrder: 50,
            subgroup: $operations,
        ),
        new MenuSuggestion(
            route: Lagertafel::ROUTE,
            label: ['de' => 'Lagertafel', 'en' => 'Stock board', 'fr' => 'Tableau des stocks', 'it' => 'Tabellone delle giacenze'],
            icon: 'heroicon-o-view-columns',
            permission: $this->permissionName('transfer'),
            group: $group,
            sortOrder: 40,
            subgroup: $operations,
        ),
    ];
}
```

- **`route`** als Konstante der Seite – ein Tippfehler fällt so beim Prüfen auf (`saft:plugins --check` meldet fehlende
  Routen).
- **`permission`** über `permissionName()` – der Eintrag erscheint nur für Personen mit diesem Recht.
- **`group`** wird über eine übereinstimmende Bezeichnung in irgendeiner Sprache gefunden; gibt es die Gruppe schon (hier aus der Lager-Demo und dem
  Plugin Lager-Umbuchung), landen die Einträge darin, sonst legt SAFT sie an. `null` = oberste Ebene.
- **`subgroup`** (seit API 1.7) legt den Eintrag in ein Untermenü der Gruppe, hier „Lager führen“ der Lager-Demo; es wird
  ebenso gefunden oder angelegt. Systemgruppen finden Sie sicherer über ihre Kennung (`groupKey`, `subgroupKey`, seit API 1.14). Untermenüs erscheinen in der Seitenleiste mit einem
  Pfeil ›; ein Klick öffnet ihre erste Seite und klappt sie auf.
- **`sortOrder`** ordnet innerhalb des Untermenüs; hier hinter „Umbuchung“ (30), in der Reihenfolge der Lager-Demo.
- **`label`** in allen vier Sprachen angeben (`de`, `en`, `fr`, `it`).

**Verwenden:** Unter **Administration › Anwendung › Plugins** beim Plugin **Menüeinträge anlegen** wählen, danach in der
**Rollenverwaltung** die Rechte vergeben. Ein zweites Übernehmen legt nichts doppelt an. Wird das Plugin entfernt,
blendet SAFT seine Einträge aus; unter **Aufräumen** lassen sie sich zusammen mit den Rechten löschen.

**Testen:**

```php
$vorschlaege = Saft::plugin(LagerTafelPlugin::ID)->menuSuggestions();
$this->assertSame([Lagerspiegel::ROUTE, Lagertafel::ROUTE], array_map(static fn ($s): string => $s->route, $vorschlaege));
$this->assertSame(['lager-tafel.view', 'lager-tafel.transfer'], array_map(static fn ($s): ?string => $s->permission, $vorschlaege));
```

**Stolpersteine:**

- **Ein Recht je Zweck:** Lager-Tafel trennt *anzeigen* (Lagerspiegel, Kachel) und *umbuchen* (Lagertafel) – so kann
  die Administration lesen erlauben, ohne Buchungen zu erlauben.
- **Vorschläge ändern** wirkt nicht auf schon übernommene Einträge; die Administration übernimmt neue Vorschläge mit
  einem erneuten Klick.

### A.8 Geplante Aufgaben

**Wozu:** Eine geplante Aufgabe erledigt Arbeit nach Zeitplan, ohne dass jemand eine Seite öffnet – prüfen, erinnern,
benachrichtigen, Daten abgleichen. Das Plugin liefert die **Art** der Aufgabe; die Administration legt unter
**Administration › Betrieb › Geplante Aufgaben › Neu** Aufgaben dieser Art an, mit Parametern und Zeitplan, und kann sie mit
„Jetzt ausführen“ sofort starten. Lager-Tafel bringt zwei Arten mit:

| Art | Parameter | Ergebnis |
|---|---|---|
| **Lager: Inventur-Erinnerung** (`StocktakingReminderTask`) | Nicht gezählt seit (Tagen), Vorgabe 90 | Bestände mit Ware, deren letzte Zählung älter ist oder fehlt, im Laufprotokoll |
| **Lager: Mindestbestand melden** (`MinimumStockReportTask`) | – | Meldung in die Glocke an alle aktiven Personen mit dem Recht *Lagerspiegel anzeigen*, wenn Artikel unter dem Mindestbestand liegen |

**Nicht nötig** ist eine Aufgabe für Reaktionen auf einzelne Änderungen – dafür gibt es Listener (A.5).

**Schritt 1 – Klasse anlegen** (`src/Tasks/StocktakingReminderTask.php`). Eine Art setzt `App\Tasks\TaskType` um (seit
Plugin-API 1.5). SAFT erzeugt die Klasse über den Container, deshalb gehören keine Daten in Eigenschaften:

```php
final readonly class StocktakingReminderTask implements TaskType
{
    private const string T = 'lager-tafel::tafel.tasks.inventory.';

    public const int DEFAULT_DAYS = 90;

    /** Kennung, gespeichert bei jeder Aufgabe – mit der Plugin-id beginnen und nie mehr ändern. */
    public function key(): string
    {
        return 'lager_tafel_inventory_reminder';
    }

    public function label(): string
    {
        return __(self::T.'label');
    }

    /** true: Die Administration kann Aufgaben dieser Art unter „Neu“ anlegen. */
    public function creatable(): bool
    {
        return true;
    }
```

**Schritt 2 – Parameter.** `parameterFields()` liefert Filament-Felder; SAFT zeigt sie im Formular der Aufgabe, sobald die
Art gewählt ist, und belegt sie mit ihren Vorgaben. `describe()` ist die Kurzbeschreibung in der Liste:

```php
public function parameterFields(): array
{
    return [
        TextInput::make('days')
            ->label(__(self::T.'days'))
            ->helperText(__(self::T.'days_help'))
            ->integer()
            ->minValue(1)
            ->maxValue(3650)
            ->default(self::DEFAULT_DAYS)
            ->required(),
    ];
}

public function describe(array $parameters): string
{
    return __(self::T.'describe', ['days' => $this->days($parameters)]);
}

/** @param  array<string, mixed>  $parameters  Werte aus dem Formular kommen als Text */
private function days(array $parameters): int
{
    $days = $parameters['days'] ?? self::DEFAULT_DAYS;

    return is_numeric($days) ? max(1, (int) $days) : self::DEFAULT_DAYS;
}
```

**Schritt 3 – ausführen.** `run()` läuft **ohne angemeldete Person** – über den Scheduler oder „Jetzt ausführen“. Lesen
Sie deshalb ohne Rechteprüfung (hier über `Warehouse::system()`, das `withoutAuthorization()` verwendet). Das Ergebnis
ist ein `TaskResult` mit einer Meldung für das Laufprotokoll und Kennzahlen; kann die Aufgabe gerade nicht laufen, wirft
sie `TaskSkipped` – der Lauf gilt dann als „übersprungen“, nicht als Fehler:

```php
public function run(array $parameters): TaskResult
{
    $warehouse = Warehouse::system();

    if (! $warehouse->available()) {
        throw new TaskSkipped(__('lager-tafel::tafel.tasks.unavailable', ['missing' => implode('; ', $warehouse->missing())]));
    }

    $days = $this->days($parameters);
    $due = $warehouse->stocksNotCountedSince(now()->subDays($days)->toDateString());
    // … Namen „Artikel (Lagerort)“ zusammenstellen

    if ($names === []) {
        return new TaskResult(__(self::T.'none', ['days' => $days]), ['count' => 0]);
    }

    return new TaskResult(trans_choice(self::T.'found', count($names), [/* … */]), ['count' => count($names)]);
}
```

Jede andere Ausnahme lässt den Lauf **fehlschlagen**; die Meldung im Protokoll ist dann allgemein, die Einzelheiten
stehen im Log, und SAFT benachrichtigt die aktiven Super-Admins in der Glocke.

**Benachrichtigen statt nur protokollieren** (`MinimumStockReportTask`): Wer eine Meldung bekommt, entscheidet die
Aufgabe selbst – hier alle aktiven Personen mit dem Leserecht des Plugins (Super-Admins haben es immer):

```php
$recipients = User::query()->where('is_active', true)->orderBy('id')->get()
    ->filter(static fn (User $user): bool => $user->can(LagerTafelPlugin::ID.'.view'))
    ->values()
    ->all();

foreach ($recipients as $user) {
    Saft::notify($user, Notification::make()
        ->warning()
        ->title(trans_choice(self::T.'title', count($below), ['count' => count($below)]))
        ->body($list)
        ->actions([Action::make('open')->label(__(self::T.'open'))->url(Lagerspiegel::getUrl())]));
}
```

`Saft::notify()` stellt die Meldung sofort zu, ohne Queue-Worker (siehe [Kapitel 9](#9-auf-daten-zugreifen)).

**Schritt 4 – in der Plugin-Klasse anmelden:**

```php
public function taskTypes(): array
{
    return [StocktakingReminderTask::class, MinimumStockReportTask::class];
}
```

**Verwenden:** Unter **Administration › Betrieb › Geplante Aufgaben › Neu** erscheinen die Arten bei „Art“; Parameter und
Zeitplan wählen, speichern. Der Scheduler von SAFT (`php artisan schedule:run` per Cron, siehe Systemadministration)
startet sie zur gewählten Zeit; „Jetzt ausführen“ startet sie sofort. Ist das Plugin ausgeschaltet oder ruht es, werden
seine Aufgaben übersprungen.

**Testen:** Rufen Sie `run()` direkt auf – ohne angemeldete Person, wie im Betrieb:

```php
$this->actingAsSuperAdmin();
$this->demoTables();
auth()->logout();                                          // geplante Aufgaben laufen ohne angemeldete Person

$result = (new StocktakingReminderTask)->run(['days' => '30']);
$this->assertSame(['count' => 2], $result->data);

$this->expectException(TaskSkipped::class);                // z. B. ohne Lager-Demo
```

**Stolpersteine:**

- **Kennung (`key()`)** mit der Plugin-id beginnen (`lager_tafel_…`) und nach der ersten Installation nicht ändern – sie
  steht bei jeder angelegten Aufgabe.
- **Parameter kommen als Text** aus dem Formular und als gespeicherte Werte zurück. Wandeln Sie sie in `run()` um und
  rechnen Sie mit fehlenden Werten (ältere Aufgaben, neue Parameter).
- **Keine Rechte der Person:** `Saft::table(…)` ohne `withoutAuthorization()` scheitert in `run()`. Dafür gilt: Was die
  Aufgabe ins Protokoll schreibt oder verschickt, sieht jemand, der die Daten vielleicht nicht sehen darf – Empfänger
  bewusst wählen.
- **Lange Läufe:** Ein Lauf hat keine Zeitbegrenzung. Viele Daten in Stücken verarbeiten und das Ergebnis knapp
  halten.

**Arbeiten statt langer Läufe (seit API 1.10):** Was eine Person anstösst und das länger als einige Sekunden dauert,
gehört nicht in eine Aufgabe, sondern in eine **Art von Arbeit** (`SaftPlugin::workTypes()`). SAFT zerlegt sie in
Schritte: `prepare()` liefert Startzustand und Menge, `step()` arbeitet einen Block ab und gibt den neuen Zustand
zurück, bis `StepOutcome::finished()`. Zwischen zwei Schritten kann der Prozess wechseln (Browser der Person,
Scheduler) – alles, was der nächste Schritt braucht, steht im Zustand. Jeder Schritt läuft als die startende Person;
`WorkStep::remaining()` nennt die verbleibenden Sekunden, `WorkStep::path('datei.csv')` einen Pfad für eine
Ergebnisdatei, die die Seite *Arbeiten* 24 Stunden zum Herunterladen anbietet (Name in `finished(…, ['file' => …])`).
Schreibt die Art Datensätze, setzt sie zusätzlich `WritesRecords` um: Dann sind ein Schritt und sein Fortschritt eine
Transaktion. Gestartet wird eine Arbeit mit `Saft::startWork('lager_tafel_inventory_count', ['location' => …])`, als
angemeldete Person in ihrer aktuellen App; die Methode liefert die Adresse der Arbeit – leiten Sie dorthin weiter
(`redirect($url)` in einer Aktion), dann sieht die Person den Fortschritt.

```php
use App\Work\StepOutcome;
use App\Work\WorkPlan;
use App\Work\WorkStep;
use App\Work\WorkType;

final class InventoryCountWork implements WorkType
{
    public function key(): string { return 'lager_tafel_inventory_count'; }

    public function label(): string { return __('lager-tafel::work.inventory_count'); }

    public function describe(array $parameters): string { return (string) ($parameters['location'] ?? ''); }

    public function prepare(array $parameters): WorkPlan
    {
        // Menge für den Fortschrittsbalken; null, wenn unbekannt.
        return new WorkPlan(['after' => 0], Saft::table('lager_bestaende')->query()->count());
    }

    public function step(WorkStep $step): StepOutcome
    {
        $rows = Saft::table('lager_bestaende')->query()
            ->where('id', '>', $step->state['after'])->orderBy('id')->limit(500)->get();

        if ($rows->isEmpty()) {
            return StepOutcome::finished(__('lager-tafel::work.done'));
        }

        // … Block verarbeiten; der Cursor wandert mit.
        return StepOutcome::continue(['after' => $rows->last()->id], $rows->count());
    }
}
```

**Aufräumen, lange Schritte, Wirkungen nach aussen:** Hinterlässt eine abgebrochene oder fehlgeschlagene Arbeit etwas,
das nicht bleiben soll (halb angelegte Datensätze, eine Zwischentabelle), setzt die Art zusätzlich `CleansUp` um: SAFT
ruft `abort($schritt, $status, $meldung)` mit dem letzten gespeicherten Zustand (`$schritt->state`, Parameter und
Ordner der Arbeit wie in einem Schritt) und der Meldung, mit der die Arbeit endet, bevor sie endet – auch beim Abbruch einer wartenden Arbeit, dann mit leerem
Zustand. Ergebnisdateien im Ordner der Arbeit räumt SAFT danach selbst weg.
Lässt sich ein Schritt nicht teilen und dauert er länger als einige Sekunden (eine Anfrage an die KI), setzt die Art
`LongSteps` um und nennt in `stepSeconds()` die Höchstdauer: SAFT hebt das Zeitlimit von PHP dafür an, führt je Aufruf
genau einen solchen Schritt aus und überlässt ihn dem Scheduler, wenn sich das Zeitlimit im Browser nicht anheben lässt.
Was ein Schritt nach aussen wirkt (E-Mail, Aufruf eines Dienstes), gehört in `Saft::afterCommit(fn () => …)`: Bei einer
schreibenden Art (`WritesRecords`) läuft es erst, wenn der Block gespeichert ist – ein zurückgerollter Block verschickt
nichts. Würde „erledigt / Menge“ allein in die Irre führen (zwei Phasen über dieselben Zeilen), setzt die Art
`DescribesProgress` um und liefert den Text, der als Fortschritt erscheint, solange die Arbeit offen ist. Soll der
Balken je Phase von 0 bis 100 % zählen, setzt sie zusätzlich `ReportsPhaseProgress` um (seit API 1.11):
`phaseProgress($state, $done, $total)` liefert `[erledigt, Menge]` der laufenden Phase oder `null` für „erledigt /
Menge“ über alles. SAFTs Import und Sammeländerung tun das.

**Aus Läufen und Prozessen startbar (seit API 1.22):** Setzt die Art zusätzlich `DescribesParameters` um, lässt sie
sich im Formular „Ablauf“ mit *Arbeit starten* und über `work.start` starten. `parameterSchema()` beschreibt die
Parameter als JSON-Schema (Typen `string`, `integer`, `number`, `boolean`, `format: date` für ein Datum, dazu `enum`,
`minimum`, `maximum`, `default`, `title`, `required`); daraus entstehen die Eingaben im Formular, und SAFT prüft die
Werte, bevor die Arbeit entsteht. `x-effect` auf der obersten Ebene sagt, was die Arbeit tut: `read`, `write` oder
`external`. Ohne Angabe gilt `external`, und die Prüfung eines Laufs warnt wie vor einer E-Mail.
`authorizeStart($user, $appId, $parameters)` entscheidet, wer starten darf; SAFT fragt es beim Start als Person und
bei der Freigabe eines Laufs für alle, dann mit den Parametern, die in der Definition feste Werte sind (Formeln wie
`today()` sind dort noch unbekannt). Mit `as` bekommt der Lauf `@name.count` aus der Menge der Arbeit und `@name.file`
aus `finished(…, ['file' => …])`.

```php
use App\Models\User;
use App\Work\DescribesParameters;

final class InventoryCountWork implements WorkType, DescribesParameters
{
    // … wie oben

    public function parameterSchema(): array
    {
        return ['type' => 'object', 'x-effect' => 'write', 'required' => ['location'], 'additionalProperties' => false,
            'properties' => ['location' => ['type' => 'string', 'title' => 'Lagerort']]];
    }

    public function authorizeStart(User $user, int $appId, array $parameters): bool
    {
        return $user->can('lager-tafel.count');
    }
}
```

### A.9 Handbuch mitliefern

**Wozu:** Ein Plugin bringt Funktionen, die in den Handbüchern von SAFT nicht stehen. Ein mitgeliefertes
**Benutzerhandbuch** erscheint als eigener Reiter in der **Online-Hilfe** (mit Inhaltsverzeichnis und Suche) und ist
Wissen für den **Hilfe-Assistenten** – er beantwortet dann auch Fragen wie „Wie korrigiere ich einen Bestand?“ aus Ihrem
Text und verweist auf dessen Abschnitte. Lager-Umbuchung und Lager-Tafel liefern je ein Handbuch mit.

**Schritt 1 – Dateien anlegen:** je Sprache eine Markdown-Datei in einem Ordner des Plugins, hier `docs/manual/`:

```
plugins/lager-tafel/docs/manual/
  de.md
  en.md        Pflicht – fehlt die Sprache der Oberfläche, gilt ihre Rückfallkette, dann Englisch
  fr.md
  it.md
```

Aufbau einer Datei:

```markdown
# Lager-Tafel – Benutzerhandbuch        ← entfällt in der Anzeige (der Reiter trägt den Titel)

## Überblick                            ← Ebene 2 und 3: Inhaltsverzeichnis und Anker
…
## Lagerspiegel
…
```

- Schreiben Sie für die **Anwender**, in den Begriffen der Oberfläche (Menüeinträge, Knöpfe, Felder wie in der
  jeweiligen Sprache), mit Abläufen in nummerierten Schritten.
- Nennen Sie die **Rechte**, die eine Funktion braucht – der Hilfe-Assistent gibt sie weiter.
- Verweise innerhalb des Handbuchs zeigen auf die Anker seiner Überschriften, Verweise auf die Handbücher von SAFT auf
  deren Datei und Anker – wie in den Handbüchern von SAFT selbst.
- Deutsch in Schweizer Rechtschreibung, wie der Rest von SAFT.

**Schritt 2 – in der Plugin-Klasse anmelden:**

```php
public function manuals(): array
{
    return [new Manual(
        id: 'manual',
        title: ['de' => 'Lager-Tafel', 'en' => 'Stock board', 'fr' => 'Tableau des stocks', 'it' => 'Tabellone delle giacenze'],
        path: 'docs/manual',
        permissions: $this->permissionNames(),      // sichtbar mit einem dieser Rechte; [] = für alle
    )];
}
```

- **`id`**: Kleinbuchstaben, Ziffern, Bindestriche; Teil der Anker (`plugin-lager-tafel-manual-lagerspiegel`) – nach der
  ersten Auslieferung nicht mehr ändern, sonst brechen Verweise in gespeicherten Antworten des Assistenten.
- **`permissions`**: Wer eines dieser Rechte hat, sieht das Handbuch. Lager-Umbuchung nennt neben seinem eigenen Recht
  die Datenrechte *anzeigen* auf Lagerbewegungen und Bestände – so sieht das Handbuch auch, wer nur Bewegungen erfasst.
- Ruht das Plugin oder ist es ausgeschaltet, verschwindet sein Handbuch aus Online-Hilfe und Assistent.
- **App (B-107):** Liegen alle Tabellen aus `requiredTables()` in einer App, gehört das Plugin zu ihr; sein Handbuch
  erscheint dann nur, solange diese App die aktuelle ist. Plugins ohne Tabellen gelten für alle Apps.

**Schritt 3 – prüfen:** `php artisan saft:plugins --check lager-tafel` meldet „Handbuch „manual“ in de, en, fr, it“ bzw.
fehlende Dateien. Danach unter **Dokumentation** den Reiter ansehen.

**Testen:**

```php
$this->actingWithPermissions(['lager-tafel.view']);
$this->get(route('filament.admin.pages.documentation'))->assertSee('data-doc-tab="plugin-lager-tafel-manual"', false);
```

**Stolpersteine:**

- **Nur Ebenen 2 und 3** bilden das Inhaltsverzeichnis; eine weitere Ebene 1 im Text erscheint als normale Überschrift.
- **Umfang:** Der Hilfe-Assistent schickt die Handbücher, die eine Person sieht, vollständig mit. Halten Sie das
  Handbuch knapp und sachlich – Hintergründe für Entwickler gehören in die `README.md` des Plugins.
- **Prüfregeln** beschreiben Sie zusätzlich mit `description:` bei `FieldRule` ([Kapitel 12](#12-formelfunktionen-und-prüfregeln)):
  Die Beschreibung erscheint im Table-Designer und im Datenmodell, auch ohne Handbuch.
