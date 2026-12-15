# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 15 Dec 2026, version 0.18.0 (commit `1caf3d3`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 301,240 in 2,131 files |
| of which application (`app/`) | 156,511 in 1,120 files (about 106,000 without blank and comment lines) |
| of which tests (`tests/`) | 87,811 in 405 files |
| Test cases unit, feature, plugins | 2,692 |
| Test cases browser (Dusk) | 441 |
| Manual lines (five manuals, all languages) | 34,159 |
| Commits / releases | 549 / 23 (v0.1.0 to v0.18.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 1,120 | 156,511 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 405 | 87,811 |
| `database/` (migrations, settings, seeders, factories) | 184 | 12,134 |
| `config/` | 24 | 2,935 |
| `lang/` (PHP language files) | 254 | 30,914 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 83 | 4,588 |
| Markdown (manuals, concepts, readme, backlog) | 133 | 68,209 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,329 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 265 | 34,775 |
| `DynamicData` (table designer, write path, DDL) | 148 | 25,710 |
| `Models` (38 of them base models) | 85 | 7,708 |
| `Plugins` (plugin API) | 36 | 3,859 |
| `Auth` | 30 | 2,267 |
| `Reports` | 34 | 6,474 |
| `Apps` | 42 | 10,654 |
| `Documents` | 28 | 3,665 |
| `Work` (background work) | 32 | 4,522 |
| `ExternalData` (table connector) | 22 | 3,442 |
| `Tasks` (scheduled tasks) | 27 | 2,430 |
| `Console` | 19 | 1,505 |
| `Http` | 19 | 1,062 |
| `Policies` | 17 | 818 |
| `Ai` (AI assistants) | 107 | 11,221 |
| `Commands` (commands) | 50 | 6,022 |
| `Processes` (rules, runs, processes) | 102 | 21,643 |
| other 16 directories | 57 | 8,734 |
| **Total** | **1,120** | **156,511** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 38 / 47 |
| Filament resources / custom pages / widgets | 20 / 16 / 14 |
| Policies | 17 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 15 |
| Task types (`config/tasks.php`) | 17 |
| Migrations / settings migrations | 151 / 15 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 298 | 2,244 | 2,439 | 65,983 |
| Unit (including architecture, migration and manual rules) | 29 | 112 | 206 | 2,525 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 48 | 441 | 441 | 16,598 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 1,418 | 1,333 | 1,491 | 1,418 |
| Administrator guide | 3,944 | 3,789 | 4,127 | 3,975 |
| FAQ | 1,072 | 1,026 | 1,099 | 1,068 |
| System administration | 699 | 685 | – | – |
| Developer guide | 3,533 | 3,482 | – | – |

In addition 68 screenshots, 22 concepts under `docs/concept/` and 101 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 183 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 74 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 284, 168 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 549 |
| Releases | 23 (v0.1.0 to v0.18.0) |
| Current version (`config/saft.php`) | 0.18.0 |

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
