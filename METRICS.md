# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 30 Dec 2026, version 0.19.1 (commit `2e84255`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 317,101 in 2,222 files |
| of which application (`app/`) | 164,888 in 1,176 files (about 112,000 without blank and comment lines) |
| of which tests (`tests/`) | 92,497 in 418 files |
| Test cases unit, feature, plugins | 2,862 |
| Test cases browser (Dusk) | 455 |
| Manual lines (five manuals, all languages) | 36,406 |
| Commits / releases | 595 / 25 (v0.1.0 to v0.19.1) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 1,176 | 164,888 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 418 | 92,497 |
| `database/` (migrations, settings, seeders, factories) | 190 | 12,721 |
| `config/` | 25 | 2,961 |
| `lang/` (PHP language files) | 262 | 32,462 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 90 | 5,225 |
| Markdown (manuals, concepts, readme, backlog) | 135 | 72,397 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 523 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 276 | 36,302 |
| `DynamicData` (table designer, write path, DDL) | 152 | 26,675 |
| `Models` (39 of them base models) | 87 | 7,946 |
| `Plugins` (plugin API) | 36 | 3,859 |
| `Auth` | 31 | 2,336 |
| `Reports` | 34 | 6,474 |
| `Apps` | 43 | 10,981 |
| `Documents` | 28 | 3,665 |
| `Work` (background work) | 33 | 4,654 |
| `ExternalData` (table connector) | 22 | 3,442 |
| `Tasks` (scheduled tasks) | 27 | 2,435 |
| `Console` | 19 | 1,517 |
| `Http` | 19 | 1,062 |
| `Policies` | 18 | 855 |
| `Ai` (AI assistants) | 119 | 13,380 |
| `Commands` (commands) | 50 | 6,048 |
| `Processes` (rules, runs, processes) | 124 | 24,422 |
| other 16 directories | 58 | 8,835 |
| **Total** | **1,176** | **164,888** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 39 / 48 |
| Filament resources / custom pages / widgets | 21 / 18 / 15 |
| Policies | 18 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 15 |
| Task types (`config/tasks.php`) | 17 |
| Migrations / settings migrations | 156 / 15 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 310 | 2,380 | 2,594 | 69,973 |
| Unit (including architecture, migration and manual rules) | 30 | 116 | 221 | 2,602 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 48 | 455 | 455 | 17,217 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 1,508 | 1,414 | 1,588 | 1,506 |
| Administrator guide | 4,213 | 4,046 | 4,415 | 4,248 |
| FAQ | 1,153 | 1,104 | 1,181 | 1,150 |
| System administration | 698 | 685 | – | – |
| Developer guide | 3,776 | 3,721 | – | – |

In addition 68 screenshots, 23 concepts under `docs/concept/` and 113 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 180 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 73 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 310, 193 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 595 |
| Releases | 25 (v0.1.0 to v0.19.1) |
| Current version (`config/saft.php`) | 0.19.1 |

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
