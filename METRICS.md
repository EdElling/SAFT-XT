# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 22 Dec 2026, version 0.19.0 (commit `1777ecd`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 316,064 in 2,219 files |
| of which application (`app/`) | 164,491 in 1,174 files (about 112,000 without blank and comment lines) |
| of which tests (`tests/`) | 92,072 in 417 files |
| Test cases unit, feature, plugins | 2,848 |
| Test cases browser (Dusk) | 454 |
| Manual lines (five manuals, all languages) | 36,248 |
| Commits / releases | 579 / 24 (v0.1.0 to v0.19.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 1,174 | 164,491 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 417 | 92,072 |
| `database/` (migrations, settings, seeders, factories) | 190 | 12,718 |
| `config/` | 25 | 2,961 |
| `lang/` (PHP language files) | 262 | 32,398 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 90 | 5,077 |
| Markdown (manuals, concepts, readme, backlog) | 135 | 72,724 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,329 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 276 | 36,291 |
| `DynamicData` (table designer, write path, DDL) | 152 | 26,675 |
| `Models` (39 of them base models) | 87 | 7,946 |
| `Plugins` (plugin API) | 36 | 3,859 |
| `Auth` | 31 | 2,314 |
| `Reports` | 34 | 6,474 |
| `Apps` | 43 | 10,981 |
| `Documents` | 28 | 3,665 |
| `Work` (background work) | 33 | 4,654 |
| `ExternalData` (table connector) | 22 | 3,442 |
| `Tasks` (scheduled tasks) | 27 | 2,435 |
| `Console` | 19 | 1,505 |
| `Http` | 19 | 1,062 |
| `Policies` | 18 | 855 |
| `Ai` (AI assistants) | 119 | 13,323 |
| `Commands` (commands) | 50 | 6,022 |
| `Processes` (rules, runs, processes) | 122 | 24,154 |
| other 16 directories | 58 | 8,834 |
| **Total** | **1,174** | **164,491** |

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
| Feature | 309 | 2,366 | 2,580 | 69,590 |
| Unit (including architecture, migration and manual rules) | 30 | 116 | 221 | 2,602 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 48 | 454 | 454 | 17,175 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 1,506 | 1,413 | 1,586 | 1,504 |
| Administrator guide | 4,192 | 4,027 | 4,390 | 4,225 |
| FAQ | 1,149 | 1,100 | 1,177 | 1,146 |
| System administration | 698 | 685 | – | – |
| Developer guide | 3,752 | 3,698 | – | – |

In addition 68 screenshots, 23 concepts under `docs/concept/` and 112 numbered architecture decisions in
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
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 307, 188 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 579 |
| Releases | 24 (v0.1.0 to v0.19.0) |
| Current version (`config/saft.php`) | 0.19.0 |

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
