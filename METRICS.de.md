# SAFT XT in Zahlen

[English](METRICS.md) · **Deutsch**

Stand: 22.12.2026, Version 0.19.0 (Commit `1777ecd`). Gezählt werden nur Dateien unter Versionskontrolle
(`git ls-files`), ohne `vendor/` und `node_modules/`. Die Zahlen veralten mit jedem Commit; wie sie entstehen, steht
am Ende.

## Überblick

| Kennzahl | Wert |
|---|---:|
| PHP-Zeilen gesamt | 316'064 in 2'219 Dateien |
| davon Anwendung (`app/`) | 164'491 in 1'174 Dateien (ca. 112'000 ohne Leer- und Kommentarzeilen) |
| davon Tests (`tests/`) | 92'072 in 417 Dateien |
| Testfälle Unit, Feature, Plugins | 2'848 |
| Testfälle Browser (Dusk) | 454 |
| Handbuchzeilen (fünf Handbücher, alle Sprachen) | 36'248 |
| Commits / Releases | 579 / 24 (v0.1.0 bis v0.19.0) |

## Codezeilen

Zeilen einschliesslich Leer- und Kommentarzeilen.

| Bereich | Dateien | Zeilen |
|---|---:|---:|
| `app/` (PHP) | 1'174 | 164'491 |
| `plugins/` (PHP, vier Beispiel-Plugins) | 59 | 6'379 |
| `tests/` (PHP) | 417 | 92'072 |
| `database/` (Migrationen, Settings, Seeder, Factories) | 190 | 12'718 |
| `config/` | 25 | 2'961 |
| `lang/` (PHP-Sprachdateien) | 262 | 32'398 |
| `lang/` (JSON) | 3 | 693 |
| Blade-Vorlagen | 90 | 5'077 |
| Markdown (Handbücher, Konzepte, Readme, Backlog) | 135 | 72'724 |

Nicht mitgezählt: `resources/js/vendor/mermaid.min.js` (mitgeliefert, 4'329 Zeilen).

## Dateien in `app/`

| Verzeichnis | Dateien | Zeilen |
|---|---:|---:|
| `Filament` (Oberfläche) | 276 | 36'291 |
| `DynamicData` (Table-Designer, Schreibweg, DDL) | 152 | 26'675 |
| `Models` (davon 39 Base-Models) | 87 | 7'946 |
| `Plugins` (Plugin-API) | 36 | 3'859 |
| `Auth` | 31 | 2'314 |
| `Reports` | 34 | 6'474 |
| `Apps` | 43 | 10'981 |
| `Documents` | 28 | 3'665 |
| `Work` (Arbeiten) | 33 | 4'654 |
| `ExternalData` (Table-Connector) | 22 | 3'442 |
| `Tasks` (Aufgaben) | 27 | 2'435 |
| `Console` | 19 | 1'505 |
| `Http` | 19 | 1'062 |
| `Policies` | 18 | 855 |
| `Ai` (KI-Assistenten) | 119 | 13'323 |
| `Commands` (Befehle) | 50 | 6'022 |
| `Processes` (Regeln, Läufe, Prozesse) | 122 | 24'154 |
| übrige 16 Verzeichnisse | 58 | 8'834 |
| **Summe** | **1'174** | **164'491** |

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
| Feature | 309 | 2'366 | 2'580 | 69'590 |
| Unit (u. a. Architektur-, Migrations-, Handbuchregeln) | 30 | 116 | 221 | 2'602 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 48 | 454 | 454 | 17'175 |
| Handbuch-Screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit-, Feature- und Plugin-Tests laufen auf GitHub gegen PostgreSQL, MySQL und MariaDB, die Browser-Suite vor jedem
Release ebenfalls auf allen drei Datenbanken.

## Dokumentation

Zeilen der Handbücher je Sprache:

| Handbuch | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| Anwenderhandbuch | 1'506 | 1'413 | 1'586 | 1'504 |
| Administratorhandbuch | 4'192 | 4'027 | 4'390 | 4'225 |
| Häufige Fragen | 1'149 | 1'100 | 1'177 | 1'146 |
| Systemadministration | 698 | 685 | – | – |
| Entwicklerhandbuch | 3'752 | 3'698 | – | – |

Dazu 68 Screenshots, 23 Konzepte unter `docs/concept/` und 112 nummerierte Architekturentscheidungen in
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
| Planungs-Issues (privates Repository, seit 29.11.2026; Archiv [BACKLOG.md](BACKLOG.md) B-001 bis B-192) | 307, davon 188 geschlossen |
| GitHub-Workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Projektverlauf

| Kennzahl | Wert |
|---|---:|
| Erster Commit in diesem Repository | 16.11.2026 |
| Commits | 579 |
| Releases | 24 (v0.1.0 bis v0.19.0) |
| Aktuelle Version (`config/saft.php`) | 0.19.0 |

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
