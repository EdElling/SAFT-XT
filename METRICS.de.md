# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 09.12.2026, Version 0.16.1 (Commit `294ccab`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 232'089 in 1'769 Dateien |
| davon Anwendung (`app/`) | 113'715 in 871 Dateien (ca. 77'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 70'853 in 345 Dateien |
| Testfälle Unit, Feature, Plugins | 2'203 |
| Testfälle Browser (Dusk) | 374 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 24'621 |
| Commits / Releases | 446 / 21 (v0.1.0 bis v0.16.1) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 871 | 113'715 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 345 | 70'853 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 154 | 11'097 |
| `config/` | 24 | 2'889 |
| `lang/` (PHP-Sprachdateien) | 238 | 23'366 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 76 | 3'822 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 128 | 52'132 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'329 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 197 | 25'075 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 143 | 24'126 |
| `Models` (davon 33 Base-Models) | 75 | 6'625 |
| `Plugins` (Plugin-API) | 36 | 3'843 |
| `Auth` | 30 | 2'267 |
| `Reports` | 30 | 5'161 |
| `Apps` | 41 | 9'786 |
| `Documents` | 27 | 3'484 |
| `Work` (Arbeiten) | 29 | 4'074 |
| `ExternalData` (Table-Connector) | 22 | 3'428 |
| `Tasks` (Aufgaben) | 25 | 2'266 |
| `Console` | 19 | 1'505 |
| `Http` | 19 | 1'062 |
| `Policies` | 17 | 829 |
| `Ai` (KI-Assistenten) | 53 | 3'692 |
| `Commands` (Befehle) | 31 | 2'978 |
| `Processes` (Läufe) | 22 | 5'312 |
| übrige 16 Verzeichnisse | 55 | 8'202 |
| **Summe** | **871** | **113'715** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 33 / 42 |
| Filament-Ressourcen / eigene Seiten / Widgets | 17 / 16 / 13 |
| Policies | 17 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 15 |
| Aufgabenarten (`config/tasks.php`) | 15 |
| Migrationen / Settings-Migrationen | 121 / 15 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 245 | 1'847 | 1'968 | 52'424 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 27 | 100 | 188 | 2'285 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 46 | 374 | 374 | 13'547 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 1'091 | 1'031 | 1'149 | 1'094 |
| Administratorhandbuch | 2'755 | 2'665 | 2'866 | 2'786 |
| Häufige Fragen | 632 | 606 | 645 | 630 |
| Systemadministration | 597 | 588 | – | – |
| Entwicklerhandbuch | 2'764 | 2'722 | – | – |

Dazu 68 Screenshots, 19 Konzepte unter `docs/concept/` und 67 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 186 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 71 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 207, davon 117 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 446 |
| Releases | 21 (v0.1.0 bis v0.16.1) |
| Aktuelle Version (`config/saft.php`) | 0.16.1 |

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
