# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 10.12.2026, Version 0.17.0 (Commit `63a136d`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 243'506 in 1'834 Dateien |
| davon Anwendung (`app/`) | 120'614 in 907 Dateien (ca. 82'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 73'738 in 358 Dateien |
| Testfälle Unit, Feature, Plugins | 2'263 |
| Testfälle Browser (Dusk) | 380 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 25'794 |
| Commits / Releases | 480 / 22 (v0.1.0 bis v0.17.0) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 907 | 120'614 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 358 | 73'738 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 159 | 11'299 |
| `config/` | 24 | 2'884 |
| `lang/` (PHP-Sprachdateien) | 246 | 24'614 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 79 | 4'010 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 128 | 53'989 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'329 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 199 | 26'051 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 143 | 24'227 |
| `Models` (davon 33 Base-Models) | 75 | 6'620 |
| `Plugins` (Plugin-API) | 36 | 3'843 |
| `Auth` | 30 | 2'267 |
| `Reports` | 30 | 5'209 |
| `Apps` | 39 | 9'694 |
| `Documents` | 27 | 3'485 |
| `Work` (Arbeiten) | 27 | 3'933 |
| `ExternalData` (Table-Connector) | 22 | 3'428 |
| `Tasks` (Aufgaben) | 25 | 2'266 |
| `Console` | 19 | 1'505 |
| `Http` | 19 | 1'062 |
| `Policies` | 17 | 829 |
| `Ai` (KI-Assistenten) | 90 | 8'873 |
| `Commands` (Befehle) | 31 | 2'995 |
| `Processes` (Läufe) | 23 | 6'079 |
| übrige 16 Verzeichnisse | 55 | 8'248 |
| **Summe** | **907** | **120'614** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 33 / 42 |
| Filament-Ressourcen / eigene Seiten / Widgets | 17 / 16 / 13 |
| Policies | 17 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 13 |
| Aufgabenarten (`config/tasks.php`) | 15 |
| Migrationen / Settings-Migrationen | 126 / 15 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 257 | 1'903 | 2'027 | 54'951 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 27 | 101 | 189 | 2'295 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 46 | 380 | 380 | 13'857 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 1'137 | 1'071 | 1'197 | 1'139 |
| Administratorhandbuch | 2'859 | 2'761 | 2'980 | 2'891 |
| Häufige Fragen | 712 | 683 | 726 | 709 |
| Systemadministration | 610 | 601 | – | – |
| Entwicklerhandbuch | 2'882 | 2'836 | – | – |

Dazu 68 Screenshots, 19 Konzepte unter `docs/concept/` und 71 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 183 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 71 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 221, davon 128 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 480 |
| Releases | 22 (v0.1.0 bis v0.17.0) |
| Aktuelle Version (`config/saft.php`) | 0.17.0 |

## So entstehen die Zahlen

```bash
# Dateien und Zeilen je Bereich (Beispiel app/)
git ls-files 'app/*.php' | wc -l
git ls-files 'app/*.php' | xargs cat | wc -l

# Testfälle je Suite (führt keine Tests aus)
vendor/bin/phpunit --testsuite Feature --list-tests | grep -c '^ - '
vendor/bin/phpunit -c phpunit.dusk.xml --testsuite Browser --list-tests | grep -c '^ - '

# Testmethoden
git ls-files 'tests/Feature/*Test.php' | xargs grep -hE 'public function test|#\[Test\]' | wc -l

# Commits und Releases
git rev-list --count HEAD
git tag | wc -l
```
