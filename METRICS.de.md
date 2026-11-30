# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 30.11.2026, Version 0.11.0, 0.12.0 in Arbeit (Commit `ea673fc`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 185'099 in 1'461 Dateien |
| davon Anwendung (`app/`) | 88'310 in 686 Dateien (ca. 61'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 55'968 in 279 Dateien |
| Testfälle Unit, Feature, Plugins | 1'752 |
| Testfälle Browser (Dusk) | 324 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 19'167 |
| Commits / Releases | 308 / 15 (v0.1.0 bis v0.11.0; 0.12.0 in Arbeit) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 686 | 88'310 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'215 |
| `tests/` (PHP) | 279 | 55'968 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 128 | 9'165 |
| `config/` | 23 | 2'803 |
| `lang/` (PHP-Sprachdateien) | 218 | 19'477 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 66 | 3'211 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 124 | 40'988 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'330 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 160 | 20'317 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 131 | 20'855 |
| `Models` (davon 27 Base-Models) | 63 | 5'212 |
| `Plugins` (Plugin-API) | 36 | 3'680 |
| `Auth` | 30 | 2'229 |
| `Reports` | 29 | 4'503 |
| `Apps` | 36 | 8'886 |
| `Documents` | 27 | 3'422 |
| `Work` (Arbeiten) | 26 | 3'633 |
| `ExternalData` (Table-Connector) | 22 | 3'422 |
| `Tasks` (Aufgaben) | 21 | 1'819 |
| `Console` | 19 | 1'499 |
| `Http` | 17 | 928 |
| `Policies` | 12 | 491 |
| übrige 17 Verzeichnisse | 57 | 7'414 |
| **Summe** | **686** | **88'310** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 27 / 36 |
| Filament-Ressourcen / eigene Seiten / Widgets | 14 / 16 / 13 |
| Policies | 12 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 12 |
| Aufgabenarten (`config/tasks.php`) | 12 |
| Migrationen / Settings-Migrationen | 99 / 12 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 188 | 1'467 | 1'534 | 40'287 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 24 | 86 | 174 | 1'905 |
| Plugins (`plugins/*/tests`) | 4 | 44 | 44 | – |
| Browser (Laravel Dusk) | 43 | 324 | 324 | 11'346 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 825 | 780 | 862 | 822 |
| Administratorhandbuch | 2'189 | 2'124 | 2'277 | 2'218 |
| Häufige Fragen | 360 | 342 | 366 | 357 |
| Systemadministration | 507 | 499 | – | – |
| Entwicklerhandbuch | 2'337 | 2'302 | – | – |

Dazu 72 Screenshots, 16 Konzepte unter `docs/concept/` und 40 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 202 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 71 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 136, davon 52 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 308 |
| Releases | 15 (v0.1.0 bis v0.11.0) |
| Aktuelle Version (`config/saft.php`) | 0.11.0 (0.12.0 in Arbeit) |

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
