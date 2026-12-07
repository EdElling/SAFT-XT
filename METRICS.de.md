# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 07.12.2026, Version 0.15.0 (Commit `af25bfd`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 216'690 in 1'698 Dateien |
| davon Anwendung (`app/`) | 105'696 in 826 Dateien (ca. 72'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 65'732 in 327 Dateien |
| Testfälle Unit, Feature, Plugins | 2'086 |
| Testfälle Browser (Dusk) | 349 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 22'333 |
| Commits / Releases | 397 / 19 (v0.1.0 bis v0.15.0) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 826 | 105'696 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 327 | 65'732 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 145 | 10'331 |
| `config/` | 24 | 2'870 |
| `lang/` (PHP-Sprachdateien) | 238 | 22'042 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 77 | 3'676 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 127 | 48'496 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'329 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 186 | 23'641 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 141 | 23'796 |
| `Models` (davon 33 Base-Models) | 75 | 6'333 |
| `Plugins` (Plugin-API) | 36 | 3'839 |
| `Auth` | 30 | 2'267 |
| `Reports` | 30 | 5'161 |
| `Apps` | 41 | 9'506 |
| `Documents` | 27 | 3'423 |
| `Work` (Arbeiten) | 28 | 3'837 |
| `ExternalData` (Table-Connector) | 22 | 3'428 |
| `Tasks` (Aufgaben) | 23 | 2'029 |
| `Console` | 19 | 1'505 |
| `Http` | 18 | 1'032 |
| `Policies` | 17 | 757 |
| `Ai` (KI-Assistenten) | 39 | 2'324 |
| `Commands` (Befehle) | 26 | 2'286 |
| `Processes` (Läufe) | 14 | 2'761 |
| übrige 16 Verzeichnisse | 54 | 7'771 |
| **Summe** | **826** | **105'696** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 33 / 42 |
| Filament-Ressourcen / eigene Seiten / Widgets | 17 / 16 / 13 |
| Policies | 17 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 14 |
| Aufgabenarten (`config/tasks.php`) | 13 |
| Migrationen / Settings-Migrationen | 114 / 14 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 229 | 1'732 | 1'853 | 48'506 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 26 | 98 | 186 | 2'226 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 45 | 349 | 349 | 12'403 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 931 | 882 | 978 | 929 |
| Administratorhandbuch | 2'547 | 2'466 | 2'648 | 2'574 |
| Häufige Fragen | 526 | 503 | 537 | 525 |
| Systemadministration | 569 | 561 | – | – |
| Entwicklerhandbuch | 2'598 | 2'559 | – | – |

Dazu 68 Screenshots, 19 Konzepte unter `docs/concept/` und 62 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 187 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 71 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 195, davon 105 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 397 |
| Releases | 19 (v0.1.0 bis v0.15.0) |
| Aktuelle Version (`config/saft.php`) | 0.15.0 |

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
