# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 8 Dec 2026, version 0.16.0 (commit `6d2f153`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 232,086 in 1,769 files |
| of which application (`app/`) | 113,716 in 871 files (about 77,000 without blank and comment lines) |
| of which tests (`tests/`) | 70,849 in 345 files |
| Test cases unit, feature, plugins | 2,203 |
| Test cases browser (Dusk) | 374 |
| Manual lines (five manuals, all languages) | 24,621 |
| Commits / releases | 444 / 20 (v0.1.0 to v0.16.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 871 | 113,716 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 345 | 70,849 |
| `database/` (migrations, settings, seeders, factories) | 154 | 11,097 |
| `config/` | 24 | 2,889 |
| `lang/` (PHP language files) | 238 | 23,366 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 76 | 3,822 |
| Markdown (manuals, concepts, readme, backlog) | 128 | 52,132 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,329 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 197 | 25,075 |
| `DynamicData` (table designer, write path, DDL) | 143 | 24,126 |
| `Models` (33 of them base models) | 75 | 6,625 |
| `Plugins` (plugin API) | 36 | 3,843 |
| `Auth` | 30 | 2,267 |
| `Reports` | 30 | 5,161 |
| `Apps` | 41 | 9,786 |
| `Documents` | 27 | 3,484 |
| `Work` (background work) | 29 | 4,074 |
| `ExternalData` (table connector) | 22 | 3,428 |
| `Tasks` (scheduled tasks) | 25 | 2,266 |
| `Console` | 19 | 1,505 |
| `Http` | 19 | 1,062 |
| `Policies` | 17 | 829 |
| `Ai` (AI assistants) | 53 | 3,692 |
| `Commands` (commands) | 31 | 2,978 |
| `Processes` (runs) | 22 | 5,312 |
| other 16 directories | 55 | 8,203 |
| **Total** | **871** | **113,716** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 33 / 42 |
| Filament resources / custom pages / widgets | 17 / 16 / 13 |
| Policies | 17 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 15 |
| Task types (`config/tasks.php`) | 15 |
| Migrations / settings migrations | 121 / 15 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 245 | 1,847 | 1,968 | 52,422 |
| Unit (including architecture, migration and manual rules) | 27 | 100 | 188 | 2,285 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 46 | 374 | 374 | 13,545 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 1,091 | 1,031 | 1,149 | 1,094 |
| Administrator guide | 2,755 | 2,665 | 2,866 | 2,786 |
| FAQ | 632 | 606 | 645 | 630 |
| System administration | 597 | 588 | – | – |
| Developer guide | 2,764 | 2,722 | – | – |

In addition 68 screenshots, 19 concepts under `docs/concept/` and 67 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 186 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 71 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 204, 116 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 444 |
| Releases | 20 (v0.1.0 to v0.16.0) |
| Current version (`config/saft.php`) | 0.16.0 |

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
