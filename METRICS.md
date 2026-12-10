# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 10 Dec 2026, version 0.17.0 (commit `63a136d`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 243,506 in 1,834 files |
| of which application (`app/`) | 120,614 in 907 files (about 82,000 without blank and comment lines) |
| of which tests (`tests/`) | 73,738 in 358 files |
| Test cases unit, feature, plugins | 2,263 |
| Test cases browser (Dusk) | 380 |
| Manual lines (five manuals, all languages) | 25,794 |
| Commits / releases | 480 / 22 (v0.1.0 to v0.17.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 907 | 120,614 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 358 | 73,738 |
| `database/` (migrations, settings, seeders, factories) | 159 | 11,299 |
| `config/` | 24 | 2,884 |
| `lang/` (PHP language files) | 246 | 24,614 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 79 | 4,010 |
| Markdown (manuals, concepts, readme, backlog) | 128 | 53,989 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,329 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 199 | 26,051 |
| `DynamicData` (table designer, write path, DDL) | 143 | 24,227 |
| `Models` (33 of them base models) | 75 | 6,620 |
| `Plugins` (plugin API) | 36 | 3,843 |
| `Auth` | 30 | 2,267 |
| `Reports` | 30 | 5,209 |
| `Apps` | 39 | 9,694 |
| `Documents` | 27 | 3,485 |
| `Work` (background work) | 27 | 3,933 |
| `ExternalData` (table connector) | 22 | 3,428 |
| `Tasks` (scheduled tasks) | 25 | 2,266 |
| `Console` | 19 | 1,505 |
| `Http` | 19 | 1,062 |
| `Policies` | 17 | 829 |
| `Ai` (AI assistants) | 90 | 8,873 |
| `Commands` (commands) | 31 | 2,995 |
| `Processes` (runs) | 23 | 6,079 |
| other 16 directories | 55 | 8,248 |
| **Total** | **907** | **120,614** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 33 / 42 |
| Filament resources / custom pages / widgets | 17 / 16 / 13 |
| Policies | 17 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 13 |
| Task types (`config/tasks.php`) | 15 |
| Migrations / settings migrations | 126 / 15 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 257 | 1,903 | 2,027 | 54,951 |
| Unit (including architecture, migration and manual rules) | 27 | 101 | 189 | 2,295 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 46 | 380 | 380 | 13,857 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 1,137 | 1,071 | 1,197 | 1,139 |
| Administrator guide | 2,859 | 2,761 | 2,980 | 2,891 |
| FAQ | 712 | 683 | 726 | 709 |
| System administration | 610 | 601 | – | – |
| Developer guide | 2,882 | 2,836 | – | – |

In addition 68 screenshots, 19 concepts under `docs/concept/` and 71 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 183 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 71 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 221, 128 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 480 |
| Releases | 22 (v0.1.0 to v0.17.0) |
| Current version (`config/saft.php`) | 0.17.0 |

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
