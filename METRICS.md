# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 5 Dec 2026, version 0.14.0 (commit `a790b9c`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 194,642 in 1,496 files |
| of which application (`app/`) | 92,584 in 696 files (about 63,000 without blank and comment lines) |
| of which tests (`tests/`) | 59,955 in 291 files |
| Test cases unit, feature, plugins | 1,871 |
| Test cases browser (Dusk) | 337 |
| Manual lines (five manuals, all languages) | 20,162 |
| Commits / releases | 369 / 18 (v0.1.0 to v0.14.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 696 | 92,584 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 291 | 59,955 |
| `database/` (migrations, settings, seeders, factories) | 131 | 9,519 |
| `config/` | 23 | 2,826 |
| `lang/` (PHP language files) | 226 | 20,054 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 68 | 3,361 |
| Markdown (manuals, concepts, readme, backlog) | 127 | 45,555 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,330 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 161 | 21,025 |
| `DynamicData` (table designer, write path, DDL) | 135 | 22,885 |
| `Models` (27 of them base models) | 63 | 5,317 |
| `Plugins` (plugin API) | 36 | 3,756 |
| `Auth` | 30 | 2,267 |
| `Reports` | 30 | 5,140 |
| `Apps` | 36 | 8,992 |
| `Documents` | 27 | 3,422 |
| `Work` (background work) | 26 | 3,660 |
| `ExternalData` (table connector) | 22 | 3,427 |
| `Tasks` (scheduled tasks) | 23 | 2,015 |
| `Console` | 19 | 1,505 |
| `Http` | 18 | 1,032 |
| `Policies` | 12 | 491 |
| other 17 directories | 58 | 7,650 |
| **Total** | **696** | **92,584** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 27 / 36 |
| Filament resources / custom pages / widgets | 14 / 16 / 13 |
| Policies | 12 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 12 |
| Task types (`config/tasks.php`) | 13 |
| Migrations / settings migrations | 101 / 13 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 200 | 1,579 | 1,648 | 43,585 |
| Unit (including architecture, migration and manual rules) | 24 | 88 | 176 | 1,992 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 43 | 337 | 337 | 11,910 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 866 | 821 | 908 | 865 |
| Administrator guide | 2,299 | 2,224 | 2,387 | 2,323 |
| FAQ | 410 | 390 | 419 | 407 |
| System administration | 549 | 542 | – | – |
| Developer guide | 2,394 | 2,358 | – | – |

In addition 68 screenshots, 19 concepts under `docs/concept/` and 59 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 196 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 71 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 166, 85 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 369 |
| Releases | 18 (v0.1.0 to v0.14.0) |
| Current version (`config/saft.php`) | 0.14.0 |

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
