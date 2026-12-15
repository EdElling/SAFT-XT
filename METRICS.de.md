# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 15.12.2026, Version 0.18.0 (Commit `1caf3d3`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 301'240 in 2'131 Dateien |
| davon Anwendung (`app/`) | 156'511 in 1'120 Dateien (ca. 106'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 87'811 in 405 Dateien |
| Testfälle Unit, Feature, Plugins | 2'692 |
| Testfälle Browser (Dusk) | 441 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 34'159 |
| Commits / Releases | 549 / 23 (v0.1.0 bis v0.18.0) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 1'120 | 156'511 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 405 | 87'811 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 184 | 12'134 |
| `config/` | 24 | 2'935 |
| `lang/` (PHP-Sprachdateien) | 254 | 30'914 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 83 | 4'588 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 133 | 68'209 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'329 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 265 | 34'775 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 148 | 25'710 |
| `Models` (davon 38 Base-Models) | 85 | 7'708 |
| `Plugins` (Plugin-API) | 36 | 3'859 |
| `Auth` | 30 | 2'267 |
| `Reports` | 34 | 6'474 |
| `Apps` | 42 | 10'654 |
| `Documents` | 28 | 3'665 |
| `Work` (Arbeiten) | 32 | 4'522 |
| `ExternalData` (Table-Connector) | 22 | 3'442 |
| `Tasks` (Aufgaben) | 27 | 2'430 |
| `Console` | 19 | 1'505 |
| `Http` | 19 | 1'062 |
| `Policies` | 17 | 818 |
| `Ai` (KI-Assistenten) | 107 | 11'221 |
| `Commands` (Befehle) | 50 | 6'022 |
| `Processes` (Regeln, Läufe, Prozesse) | 102 | 21'643 |
| übrige 16 Verzeichnisse | 57 | 8'734 |
| **Summe** | **1'120** | **156'511** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 38 / 47 |
| Filament-Ressourcen / eigene Seiten / Widgets | 20 / 16 / 14 |
| Policies | 17 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 15 |
| Aufgabenarten (`config/tasks.php`) | 17 |
| Migrationen / Settings-Migrationen | 151 / 15 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 298 | 2'244 | 2'439 | 65'983 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 29 | 112 | 206 | 2'525 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 48 | 441 | 441 | 16'598 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 1'418 | 1'333 | 1'491 | 1'418 |
| Administratorhandbuch | 3'944 | 3'789 | 4'127 | 3'975 |
| Häufige Fragen | 1'072 | 1'026 | 1'099 | 1'068 |
| Systemadministration | 699 | 685 | – | – |
| Entwicklerhandbuch | 3'533 | 3'482 | – | – |

Dazu 68 Screenshots, 22 Konzepte unter `docs/concept/` und 101 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 183 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 74 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 284, davon 168 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 549 |
| Releases | 23 (v0.1.0 bis v0.18.0) |
| Aktuelle Version (`config/saft.php`) | 0.18.0 |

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
