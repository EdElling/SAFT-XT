# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 30.12.2026, Version 0.19.1 (Commit `2e84255`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 317'101 in 2'222 Dateien |
| davon Anwendung (`app/`) | 164'888 in 1'176 Dateien (ca. 112'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 92'497 in 418 Dateien |
| Testfälle Unit, Feature, Plugins | 2'862 |
| Testfälle Browser (Dusk) | 455 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 36'406 |
| Commits / Releases | 595 / 25 (v0.1.0 bis v0.19.1) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 1'176 | 164'888 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 418 | 92'497 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 190 | 12'721 |
| `config/` | 25 | 2'961 |
| `lang/` (PHP-Sprachdateien) | 262 | 32'462 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 90 | 5'225 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 135 | 72'397 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 523 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 276 | 36'302 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 152 | 26'675 |
| `Models` (davon 39 Base-Models) | 87 | 7'946 |
| `Plugins` (Plugin-API) | 36 | 3'859 |
| `Auth` | 31 | 2'336 |
| `Reports` | 34 | 6'474 |
| `Apps` | 43 | 10'981 |
| `Documents` | 28 | 3'665 |
| `Work` (Arbeiten) | 33 | 4'654 |
| `ExternalData` (Table-Connector) | 22 | 3'442 |
| `Tasks` (Aufgaben) | 27 | 2'435 |
| `Console` | 19 | 1'517 |
| `Http` | 19 | 1'062 |
| `Policies` | 18 | 855 |
| `Ai` (KI-Assistenten) | 119 | 13'380 |
| `Commands` (Befehle) | 50 | 6'048 |
| `Processes` (Regeln, Läufe, Prozesse) | 124 | 24'422 |
| übrige 16 Verzeichnisse | 58 | 8'835 |
| **Summe** | **1'176** | **164'888** |

Bausteine im Einzelnen:

| Baustein | Anzahl |
|---|---:|
| Eloquent-Models (Base / Fachlogik) | 39 / 48 |
| Filament-Ressourcen / eigene Seiten / Widgets | 21 / 18 / 15 |
| Policies | 18 |
| Artisan-Befehle | 19 |
| Arten von Arbeit (`config/work.php`) | 15 |
| Aufgabenarten (`config/tasks.php`) | 17 |
| Migrationen / Settings-Migrationen | 156 / 15 |
| Beispiel-Plugins | 4 |

## Tests

Testfälle laut `phpunit --list-tests` (Datenprovider zählen je Datensatz).

| Suite | Dateien | Testmethoden | Testfälle | Zeilen |
|---|---:|---:|---:|---:|
| Feature | 310 | 2'380 | 2'594 | 69'973 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 30 | 116 | 221 | 2'602 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 48 | 455 | 455 | 17'217 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 1'508 | 1'414 | 1'588 | 1'506 |
| Administratorhandbuch | 4'213 | 4'046 | 4'415 | 4'248 |
| Häufige Fragen | 1'153 | 1'104 | 1'181 | 1'150 |
| Systemadministration | 698 | 685 | – | – |
| Entwicklerhandbuch | 3'776 | 3'721 | – | – |

Dazu 68 Screenshots, 23 Konzepte unter `docs/concept/` und 113 nummerierte Architekturentscheidungen in
[docs/ARCHITECTURE.de.md](docs/ARCHITECTURE.de.md). Die Oberfläche ist in vier Sprachen übersetzt (Deutsch,
Englisch, Französisch, Italienisch).

## Qualität und Abhängigkeiten

| Kennzahl | Wert |
|---|---:|
| Larastan-Level | 5 |
| Einträge in der Baseline (`phpstan-baseline.neon`) | 180 |
| Composer-Pakete direkt (require / require-dev) | 21 / 16 |
| Composer-Pakete installiert (inkl. transitiv) | 166 / 73 |
| npm-Pakete (dependencies / devDependencies) | 1 / 6 |
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 310, davon 193 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 595 |
| Releases | 25 (v0.1.0 bis v0.19.1) |
| Aktuelle Version (`config/saft.php`) | 0.19.1 |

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
