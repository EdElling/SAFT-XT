# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 5 Dec 2026, version 0.13.0 (commit `04cccd7`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 191,858 in 1,487 files |
| of which application (`app/`) | 91,729 in 694 files (about 63,000 without blank and comment lines) |
| of which tests (`tests/`) | 58,736 in 286 files |
| Test cases unit, feature, plugins | 1,827 |
| Test cases browser (Dusk) | 333 |
| Manual lines (five manuals, all languages) | 19,927 |
| Commits / releases | 351 / 17 (v0.1.0 to v0.13.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 694 | 91,729 |
| `plugins/` (PHP, four example plugins) | 59 | 6,215 |
| `tests/` (PHP) | 286 | 58,736 |
| `database/` (migrations, settings, seeders, factories) | 129 | 9,199 |
| `config/` | 23 | 2,811 |
| `lang/` (PHP language files) | 226 | 19,898 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 68 | 3,320 |
| Markdown (manuals, concepts, readme, backlog) | 125 | 43,712 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,330 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 161 | 20,750 |
| `DynamicData` (table designer, write path, DDL) | 135 | 22,824 |
| `Models` (27 of them base models) | 63 | 5,254 |
| `Plugins` (plugin API) | 36 | 3,686 |
| `Auth` | 30 | 2,267 |
| `Reports` | 30 | 5,085 |
| `Apps` | 36 | 8,980 |
| `Documents` | 27 | 3,422 |
| `Work` (background work) | 26 | 3,660 |
| `ExternalData` (table connector) | 22 | 3,422 |
| `Tasks` (scheduled tasks) | 22 | 1,899 |
| `Console` | 19 | 1,499 |
| `Http` | 17 | 928 |
| `Policies` | 12 | 491 |
| other 17 directories | 58 | 7,562 |
| **Total** | **694** | **91,729** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 27 / 36 |
| Filament resources / custom pages / widgets | 14 / 16 / 13 |
| Policies | 12 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 12 |
| Task types (`config/tasks.php`) | 13 |
| Migrations / settings migrations | 100 / 12 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 195 | 1,538 | 1,607 | 42,514 |
| Unit (including architecture, migration and manual rules) | 24 | 88 | 176 | 1,991 |
| Plugins (`plugins/*/tests`) | 4 | 44 | 44 | – |
| Browser (Laravel Dusk) | 43 | 333 | 333 | 11,763 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 862 | 817 | 904 | 861 |
| Administrator guide | 2,266 | 2,194 | 2,356 | 2,293 |
| FAQ | 410 | 390 | 419 | 407 |
| System administration | 508 | 500 | – | – |
| Developer guide | 2,388 | 2,352 | – | – |

In addition 68 screenshots, 17 concepts under `docs/concept/` and 57 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 201 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 71 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 164, 75 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 351 |
| Releases | 17 (v0.1.0 to v0.13.0) |
| Current version (`config/saft.php`) | 0.13.0 |

## How the figures are produced

```bash
# Files and lines per area (example app/)
git ls-files 'app/*.php' | wc -l
git ls-files 'app/*.php' | xargs cat | wc -l

# Test cases per suite (does not run any tests)
vendor/bin/phpunit --testsuite Feature --list-tests | grep -c '^ - '
vendor/bin/phpunit -c phpunit.dusk.xml --testsuite Browser --list-tests | grep -c '^ - '

# Test methods
git ls-files 'tests/Feature/*Test.php' | xargs grep -hE 'public function test|#\[Test\]' | wc -l

# Commits and releases
git rev-list --count HEAD
git tag | wc -l
```
