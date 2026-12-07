# SAFT XT in numbers

**English** · [Deutsch](METRICS.de.md)

As of 7 Dec 2026, version 0.15.0 (commit `af25bfd`). Only files under version control are counted (`git ls-files`),
without `vendor/` and `node_modules/`. The figures age with every commit; how they are produced is shown at the end.

## Overview

| Metric | Value |
|---|---:|
| PHP lines in total | 216,690 in 1,698 files |
| of which application (`app/`) | 105,696 in 826 files (about 72,000 without blank and comment lines) |
| of which tests (`tests/`) | 65,732 in 327 files |
| Test cases unit, feature, plugins | 2,086 |
| Test cases browser (Dusk) | 349 |
| Manual lines (five manuals, all languages) | 22,333 |
| Commits / releases | 397 / 19 (v0.1.0 to v0.15.0) |

## Lines of code

Lines including blank and comment lines.

| Area | Files | Lines |
|---|---:|---:|
| `app/` (PHP) | 826 | 105,696 |
| `plugins/` (PHP, four example plugins) | 59 | 6,379 |
| `tests/` (PHP) | 327 | 65,732 |
| `database/` (migrations, settings, seeders, factories) | 145 | 10,331 |
| `config/` | 24 | 2,870 |
| `lang/` (PHP language files) | 238 | 22,042 |
| `lang/` (JSON) | 3 | 693 |
| Blade templates | 77 | 3,676 |
| Markdown (manuals, concepts, readme, backlog) | 127 | 48,496 |

Not counted: `resources/js/vendor/mermaid.min.js` (bundled, 4,329 lines).

## Files in `app/`

| Directory | Files | Lines |
|---|---:|---:|
| `Filament` (user interface) | 186 | 23,641 |
| `DynamicData` (table designer, write path, DDL) | 141 | 23,796 |
| `Models` (33 of them base models) | 75 | 6,333 |
| `Plugins` (plugin API) | 36 | 3,839 |
| `Auth` | 30 | 2,267 |
| `Reports` | 30 | 5,161 |
| `Apps` | 41 | 9,506 |
| `Documents` | 27 | 3,423 |
| `Work` (background work) | 28 | 3,837 |
| `ExternalData` (table connector) | 22 | 3,428 |
| `Tasks` (scheduled tasks) | 23 | 2,029 |
| `Console` | 19 | 1,505 |
| `Http` | 18 | 1,032 |
| `Policies` | 17 | 757 |
| `Ai` (AI assistants) | 39 | 2,324 |
| `Commands` (commands) | 26 | 2,286 |
| `Processes` (runs) | 14 | 2,761 |
| other 16 directories | 54 | 7,771 |
| **Total** | **826** | **105,696** |

Building blocks in detail:

| Building block | Count |
|---|---:|
| Eloquent models (base / business logic) | 33 / 42 |
| Filament resources / custom pages / widgets | 17 / 16 / 13 |
| Policies | 17 |
| Artisan commands | 19 |
| Kinds of work (`config/work.php`) | 14 |
| Task types (`config/tasks.php`) | 13 |
| Migrations / settings migrations | 114 / 14 |
| Example plugins | 4 |

## Tests

Test cases according to `phpunit --list-tests` (data providers count once per data set).

| Suite | Files | Test methods | Test cases | Lines |
|---|---:|---:|---:|---:|
| Feature | 229 | 1,732 | 1,853 | 48,506 |
| Unit (including architecture, migration and manual rules) | 26 | 98 | 186 | 2,226 |
| Plugins (`plugins/*/tests`) | 4 | 47 | 47 | – |
| Browser (Laravel Dusk) | 45 | 349 | 349 | 12,403 |
| Manual screenshots (`tests/Manual`) | 1 | – | 68 | – |

Unit, feature and plugin tests run on GitHub against PostgreSQL, MySQL and MariaDB; the browser suite also runs on all
three databases before every release.

## Documentation

Lines of the manuals per language:

| Manual | DE | EN | FR | IT |
|---|---:|---:|---:|---:|
| User guide | 931 | 882 | 978 | 929 |
| Administrator guide | 2,547 | 2,466 | 2,648 | 2,574 |
| FAQ | 526 | 503 | 537 | 525 |
| System administration | 569 | 561 | – | – |
| Developer guide | 2,598 | 2,559 | – | – |

In addition 68 screenshots, 19 concepts under `docs/concept/` and 62 numbered architecture decisions in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). The user interface is translated into four languages (German, English,
French, Italian).

## Quality and dependencies

| Metric | Value |
|---|---:|
| Larastan level | 5 |
| Entries in the baseline (`phpstan-baseline.neon`) | 187 |
| Direct Composer packages (require / require-dev) | 21 / 16 |
| Installed Composer packages (including transitive) | 166 / 71 |
| npm packages (dependencies / devDependencies) | 1 / 6 |
| Planning issues (private repository, since 29 Nov 2026; archive [BACKLOG.md](BACKLOG.md) B-001 to B-192) | 195, 105 of them closed |
| GitHub workflows | 2 (`tests.yml`, `security-audit.yml`) |

## Project history

| Metric | Value |
|---|---:|
| First commit in this repository | 16 Nov 2026 |
| Commits | 397 |
| Releases | 19 (v0.1.0 to v0.15.0) |
| Current version (`config/saft.php`) | 0.15.0 |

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
