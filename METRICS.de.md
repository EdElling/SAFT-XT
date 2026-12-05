# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 05.12.2026, Version 0.14.0 (Commit `a790b9c`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 194'642 in 1'496 Dateien |
| davon Anwendung (`app/`) | 92'584 in 696 Dateien (ca. 63'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 59'955 in 291 Dateien |
| Testfälle Unit, Feature, Plugins | 1'871 |
| Testfälle Browser (Dusk) | 337 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 20'162 |
| Commits / Releases | 369 / 18 (v0.1.0 bis v0.14.0) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 696 | 92'584 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 291 | 59'955 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 131 | 9'519 |
| `config/` | 23 | 2'826 |
| `lang/` (PHP-Sprachdateien) | 226 | 20'054 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 68 | 3'361 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 127 | 45'555 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'330 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 161 | 21'025 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 135 | 22'885 |
| `Models` (davon 27 Base-Models) | 63 | 5'317 |
| `Plugins` (Plugin-API) | 36 | 3'756 |
| `Auth` | 30 | 2'267 |
| `Reports` | 30 | 5'140 |
| `Apps` | 36 | 8'992 |
| `Documents` | 27 | 3'422 |
| `Work` (Arbeiten) | 26 | 3'660 |
| `ExternalData` (Table-Connector) | 22 | 3'427 |
| `Tasks` (Aufgaben) | 23 | 2'015 |
| `Console` | 19 | 1'505 |
| `Http` | 18 | 1'032 |
| `Policies` | 12 | 491 |
| übrige 17 Verzeichnisse | 58 | 7'650 |
| **Summe** | **696** | **92'584** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 27 / 36 |
| Filament-Ressourcen / eigene Seiten / Widgets | 14 / 16 / 13 |
| Policies | 12 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 12 |
| Aufgabenarten (`config/tasks.php`) | 13 |
| Migrationen / Settings-Migrationen | 101 / 13 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 200 | 1'579 | 1'648 | 43'585 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 24 | 88 | 176 | 1'992 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 43 | 337 | 337 | 11'910 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 866 | 821 | 908 | 865 |
| Administratorhandbuch | 2'299 | 2'224 | 2'387 | 2'323 |
| Häufige Fragen | 410 | 390 | 419 | 407 |
| Systemadministration | 549 | 542 | – | – |
| Entwicklerhandbuch | 2'394 | 2'358 | – | – |

Dazu 68 Screenshots, 19 Konzepte unter `docs/concept/` und 59 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 196 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 71 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 166, davon 85 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 369 |
| Releases | 18 (v0.1.0 bis v0.14.0) |
| Aktuelle Version (`config/saft.php`) | 0.14.0 |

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
