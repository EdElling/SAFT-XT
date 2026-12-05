# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 05.12.2026, Version 0.13.0 (Commit `04cccd7`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 191'858 in 1'487 Dateien |
| davon Anwendung (`app/`) | 91'729 in 694 Dateien (ca. 63'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 58'736 in 286 Dateien |
| Testfälle Unit, Feature, Plugins | 1'827 |
| Testfälle Browser (Dusk) | 333 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 19'927 |
| Commits / Releases | 351 / 17 (v0.1.0 bis v0.13.0) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 694 | 91'729 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'215 |
| `tests/` (PHP) | 286 | 58'736 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 129 | 9'199 |
| `config/` | 23 | 2'811 |
| `lang/` (PHP-Sprachdateien) | 226 | 19'898 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 68 | 3'320 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 125 | 43'712 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'330 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 161 | 20'750 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 135 | 22'824 |
| `Models` (davon 27 Base-Models) | 63 | 5'254 |
| `Plugins` (Plugin-API) | 36 | 3'686 |
| `Auth` | 30 | 2'267 |
| `Reports` | 30 | 5'085 |
| `Apps` | 36 | 8'980 |
| `Documents` | 27 | 3'422 |
| `Work` (Arbeiten) | 26 | 3'660 |
| `ExternalData` (Table-Connector) | 22 | 3'422 |
| `Tasks` (Aufgaben) | 22 | 1'899 |
| `Console` | 19 | 1'499 |
| `Http` | 17 | 928 |
| `Policies` | 12 | 491 |
| übrige 17 Verzeichnisse | 58 | 7'562 |
| **Summe** | **694** | **91'729** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 27 / 36 |
| Filament-Ressourcen / eigene Seiten / Widgets | 14 / 16 / 13 |
| Policies | 12 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 12 |
| Aufgabenarten (`config/tasks.php`) | 13 |
| Migrationen / Settings-Migrationen | 100 / 12 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 195 | 1'538 | 1'607 | 42'514 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 24 | 88 | 176 | 1'991 |
| Plugins (`plugins/*/tests`) | 4 | 44 | 44 | – |
| Browser (Laravel Dusk) | 43 | 333 | 333 | 11'763 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 862 | 817 | 904 | 861 |
| Administratorhandbuch | 2'266 | 2'194 | 2'356 | 2'293 |
| Häufige Fragen | 410 | 390 | 419 | 407 |
| Systemadministration | 508 | 500 | – | – |
| Entwicklerhandbuch | 2'388 | 2'352 | – | – |

Dazu 68 Screenshots, 17 Konzepte unter `docs/concept/` und 57 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 201 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 71 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 164, davon 75 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 351 |
| Releases | 17 (v0.1.0 bis v0.13.0) |
| Aktuelle Version (`config/saft.php`) | 0.13.0 |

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
