# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 30 Nov 2026, version 0.11.0 with 0.12.0 in progress (commit `ea673fc`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 185,099 in 1,461 files |
| of which application (`app/`) | 88,310 in 686 files (about 61,000 without blank and comment lines) |
| of which tests (`tests/`) | 55,968 in 279 files |
| Test cases unit, feature, plugins | 1,752 |
| Test cases browser (Dusk) | 324 |
| Manual lines (five manuals, all languages) | 19,167 |
| Commits / releases | 308 / 15 (v0.1.0 to v0.11.0; 0.12.0 in progress) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 686 | 88,310 |
| `plugins/` (PHP, four example plugins) | 59 | 6,215 |
| `tests/` (PHP) | 279 | 55,968 |
| `database/` (migrations, settings, seeders, factories) | 128 | 9,165 |
| `config/` | 23 | 2,803 |
| `lang/` (PHP language files) | 218 | 19,477 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 66 | 3,211 |
| Markdown (manuals, concepts, readme, backlog) | 124 | 40,988 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,330 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 160 | 20,317 |
| `DynamicData` (table designer, write path, DDL) | 131 | 20,855 |
| `Models` (27 of them base models) | 63 | 5,212 |
| `Plugins` (plugin API) | 36 | 3,680 |
| `Auth` | 30 | 2,229 |
| `Reports` | 29 | 4,503 |
| `Apps` | 36 | 8,886 |
| `Documents` | 27 | 3,422 |
| `Work` (background work) | 26 | 3,633 |
| `ExternalData` (table connector) | 22 | 3,422 |
| `Tasks` (scheduled tasks) | 21 | 1,819 |
| `Console` | 19 | 1,499 |
| `Http` | 17 | 928 |
| `Policies` | 12 | 491 |
| other 17 directories | 57 | 7,414 |
| **Total** | **686** | **88,310** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 27 / 36 |
| Filament resources / custom pages / widgets | 14 / 16 / 13 |
| Policies | 12 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 12 |
| Task types (`config/tasks.php`) | 12 |
| Migrations / settings migrations | 99 / 12 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 188 | 1,467 | 1,534 | 40,287 |
| Unit (including architecture, migration and manual rules) | 24 | 86 | 174 | 1,905 |
| Plugins (`plugins/*/tests`) | 4 | 44 | 44 | – |
| Browser (Laravel Dusk) | 43 | 324 | 324 | 11,346 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 825 | 780 | 862 | 822 |
| Administrator guide | 2,189 | 2,124 | 2,277 | 2,218 |
| FAQ | 360 | 342 | 366 | 357 |
| System administration | 507 | 499 | – | – |
| Developer guide | 2,337 | 2,302 | – | – |

In addition 72 screenshots, 16 concepts under `docs/concept/` and 40 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 202 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 71 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 136, 52 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 308 |
| Releases | 15 (v0.1.0 to v0.11.0) |
| Current version (`config/saft.php`) | 0.11.0 (0.12.0 in progress) |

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
