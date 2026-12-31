# SAFT XT – System Administration

**English** · [Deutsch](SYSADMIN_GUIDE.de.md)

**Version:** 0.1 · **Audience:** operation and installation (server, database, updates)

**Other guides:** [User guide](USER_GUIDE.md) · [Administrator guide](ADMIN_GUIDE.md) · [Frequently asked questions](FAQ.md)

---

## Contents

- [1. Operations](#1-operations)
- [2. Online help and version](#2-online-help-and-version)
- [3. Updates and security](#3-updates-and-security)
- [4. Scheduled tasks and cron](#4-scheduled-tasks-and-cron)
- [5. AI functions](#5-ai-functions)
- [6. Command reference (php artisan)](#6-command-reference-php-artisan)
   - [6.1 SAFT's own commands](#61-safts-own-commands)
   - [6.2 Basic setup and demo data (seeders)](#62-basic-setup-and-demo-data-seeders)
   - [6.3 Laravel commands SAFT needs](#63-laravel-commands-saft-needs)
   - [6.4 Commands during operation](#64-commands-during-operation)
- [7. Plugins](#7-plugins)
- [Appendix A – Updating the screenshots](#appendix-a--updating-the-screenshots)
- [Further guides](#further-guides)

---
## 1. Operations

Installing SAFT step by step is described in [Appendix B](INSTALL_DEVELOPMENT.md) (development machine) and
[Appendix C](INSTALL_PRODUCTION.md) (production server, e.g. a managed server).

| Task | Command / setting |
|---|---|
| Force local sign-in (emergency exit, e.g. if the IdP fails) | `AUTH_FORCE_LOCAL=true` in `.env` |
| Set the sign-in mode from the console | `php artisan auth:mode local` (or `sso`, `hybrid`) |
| Reset the two-factor authentication of an account (e.g. the only admin lost their phone) | `php artisan auth:two-factor-reset <email>` |
| Compare the table designer settings with the database | `php artisan app-data:verify` |
| Compare the linked tables with the schema of their external databases (exit code 1 for differences; `--apply` applies them) | `php artisan table-connector:verify` |
| Bulk link on the console: all tables not linked yet (`--all`) or single ones (`--table=…`), with `--app=<ID>` (required if there are several apps), `--prefix=`, `--menu-group=<ID>` or `none`, `--role=<name>`, `--export`, `--create`, `--update`, `--delete`, `--inactive`, `--schema=`, `--no-details` | `php artisan table-connector:connect "<connection>" --all` |
| Choose the database: PostgreSQL, MySQL or MariaDB, with the credentials `PGSQL_*`, `MYSQL_*` or `MARIADB_*` | `DB_CONNECTION=pgsql`, `mysql` or `mariadb` in `.env` |
| Back up the database (to `storage/backups`; MySQL/MariaDB: main database and `…_app_data` in one `.sql` file, in two parts if `app_data` has its own credentials (`DB_APP_DATA_*`); without a suitable `mysqldump` in PHP with `DB_BACKUP_METHOD=php` or `--php`; path to the program if needed in `PGSQL_DUMP_BINARY`, `MYSQL_DUMP_BINARY` or `MARIADB_DUMP_BINARY`; the files from file fields and the letterhead alongside as `<same name>_files.zip`, without them with `--without-files`) | `php artisan db:backup` |
| Back up the data of an app (`saft-appdata/1` to `storage/backups/apps/<uuid of the app>/`; without argument all active apps; the app is read-only meanwhile) | `php artisan app:backup [app]` |
| Restore the data of an app from an app backup (check first with `--dry-run`; after a failed rollback `--recover`) | `php artisan app:restore <app> <file>` |
| Recalculate computed fields (after changes outside SAFT; optionally table names) | `php artisan computed:recompute` |
| Change the maximum number of records per export (default 500,000, `0` = no limit; the export runs as a job in blocks of `APP_DATA_EXPORT_CHUNK` rows, default 1000) | `APP_DATA_EXPORT_MAX_ROWS=500000` in `.env` |
| Change the maximum number of rows per data import into an existing table (default 100,000, `0` = no limit); up to `APP_DATA_IMPORT_CHECK_ROWS` rows (default 2000) the wizard checks the file in the dialog already, above that the job does | `APP_DATA_IMPORT_MAX_RECORD_ROWS=100000` in `.env` |
| Change the maximum number of records per copy including child records copied along (default 1000) | `APP_DATA_COPY_MAX_RECORDS=1000` in `.env` |
| Change the maximum number of records per bulk edit, bulk delete and bulk restore (default 5000, `0` = no limit; the bulk edit runs as a job in blocks of 100 records) | `APP_DATA_BULK_MAX=5000` in `.env` |
| Change the maximum number of records a `record.create_each` or `record.update_where` step of a run writes at once (default 200; above it the hit fails without writing) | `PROCESS_SET_MAX=200` in `.env` |
| Mail server for all emails (password reset, documents): in the global settings (“Email” tab, password encrypted, “Check connection”) or in `.env`; a server in the settings takes precedence over `MAIL_MAILER`. The sender address must suit the server (account address or SPF/DKIM of the domain) | Administrator guide, chapter 7, or `MAIL_*` in `.env` |
| Set a limit per batch “Create documents” (default `0` = no limit; the batch is a job in steps). A single PDF with all documents merges all pages in memory at the end (`memory_limit`), a ZIP does not | `DOCUMENTS_BATCH_MAX=0` in `.env` |
| Change the maximum number of rows per snapshot of a linked table (default 1,000,000, `0` = no limit; taken as a job in blocks of `REPORTS_SNAPSHOT_CHUNK` rows, default 1000) | `REPORTS_SNAPSHOT_MAX_ROWS=1000000` in `.env` |
| Storage for file fields: `local` (default, `storage/app/private/files`) or `s3` (S3-compatible storage, e.g. AWS, Infomaniak, Exoscale; credentials in `AWS_*`, for providers other than AWS also `AWS_ENDPOINT` and `AWS_USE_PATH_STYLE_ENDPOINT=true`; first run `composer require league/flysystem-aws-s3-v3`). Do not switch while files are stored: existing files are not moved | `APP_DATA_FILES_DISK=local` in `.env` |
| Time zone of the application (default `Europe/Zurich`) | `APP_TIMEZONE` in `.env` |
| Scheduled tasks without a cron service: token of the address `/web-cron` (at least 32 characters, empty = the address does not exist), time budget per call `WEB_CRON_BUDGET` (default 25 seconds) and minimum interval `WEB_CRON_MIN_INTERVAL` (default 55 seconds), see [chapter 4](#4-scheduled-tasks-and-cron) | *Global settings → Web cron* in the administration; as the default `WEB_CRON_TOKEN` in `.env`, then `php artisan optimize` |
| Where login sessions are kept: `database` (default) or `file`; with a single web server `file` is faster, several web servers need `database` or `redis`. Changing it signs out everyone once ([Appendix C, step 4](INSTALL_PRODUCTION.md#4-configuration-env)) | `SESSION_DRIVER=database` in `.env` |
| Where the cache is kept (permissions, settings, locks): `database` (default) or `file`; with a single web server `file` is faster, several web servers need a shared cache (`database` or `redis`) | `CACHE_STORE=database` in `.env`, then `php artisan optimize` |
| Keep the global settings in the cache instead of reading them from the database on every request (default off, recommended for production). `php artisan migrate` discards them itself; after changes bypassing SAFT run `php artisan cache:clear` | `SETTINGS_CACHE_ENABLED=true` in `.env`, then `php artisan optimize` |
| Trust the provider's load balancer when HTTPS ends before the server (proxy addresses, comma-separated) | `TRUSTED_PROXIES` in `.env` |
| Public address of SAFT, exactly as it appears in the browser (scheme, host, port, subdirectory if any). Links in e-mails and every address built without a browser (cron, web cron, command line) come from it. SAFT stores the “Open” links in the bell as a path; they do not depend on it | `APP_URL` in `.env`, then `php artisan optimize` |
| Break down response times: `Server-Timing` header with Laravel start-up (`boot`), number and duration of database queries (`db`), remaining application time (`app`) and total (`total`), plus the three slowest queries (`q1` to `q3`: duration, connection, tables and kind of query, no SQL text; "erste" = first query of the connection, includes connecting), shown in the browser's developer tools under Network → request → Timing, also for Livewire clicks. Every visitor sees the timings – switch off again after measuring (default off) | `SERVER_TIMING=true` in `.env`, then `php artisan optimize` |
| Password of the demo users (teachers of the music school demo, `firstname.lastname@musikschule.example`, and the school management, `schulleitung@musikschule.example`), set only when the demo seeder creates them; must meet the password rules. Empty (default) = random, then try it out with *View as role and person*. Set it on public demos only deliberately | `DEMO_USER_PASSWORD` in `.env` |
| Initial value of the default language at installation (settings migration); afterwards active languages and default come from *Global settings → Languages*, `.env` is no longer read | `APP_LOCALE=de` in `.env` |
| Load demo data (articles, customers, orders, order lines) (not with an installation using `--no-dev`) | `php artisan db:seed --class=DemoDataSeeder` |
| External demo database (schema `forschung`; the empty database `SAFT2_ext` must exist) with the connection "Forschung (Demo)" and the six linked tables under "Research database" (technical names `fdb_…`, so they coexist with the internal research demo `forschung_…`; if another table uses one of these names, the command stops without creating anything; tables already linked remain unchanged; connection only: `--without-tables`). With `--driver=mysql` as the MySQL version (credentials `MYSQL_*`), with `--driver=mariadb` as the MariaDB version (credentials `MARIADB_*`), with `--driver=sqlsrv` as the SQL Server version in the schema `forschung` of an existing database (credentials `MSSQL_*`) | `php artisan external-demo:install` |
| Basic setup (roles, permissions, menu) | `php artisan db:seed` |

Notes:

- **Production:** Install with `composer install --no-dev --optimize-autoloader` and set `APP_ENV=production`.
  Otherwise a test route is available through which anyone can sign in without a password.
- **Backups** contain all data. Keep an additional copy outside the server. How to restore a backup is described in
  the [README](../../README.md#operations).
- **App backups** (`storage/backups/apps`, one folder per app) contain the data of single apps including their files,
  even if these are stored in S3. Copy the folder to another place along with the full backups. It is not cleaned up
  by *Clean up backups* but by the task *Back up app* per app.
- **Restoring an app** works without tools like `pg_restore` and also without cron (the browser drives the job). If
  the restore fails and the automatic rollback fails too, the app stays locked (note “Restore failed” on the
  “Backups” page, message to the super admins). Then restore a backup with
  `php artisan app:restore <app> <file> --recover`, usually the backup “before restore”.
- **Files from file fields** and the documents' **letterhead** (`documents/`) are saved by `db:backup` as a ZIP next
  to the database backup (same name with `_files.zip`, without thumbnails). To restore, unzip it into `storage/app/private` after restoring the database
  (`unzip <file>_files.zip -d storage/app/private`); thumbnails are recreated when first shown. If the files from file
  fields are stored in S3 (`APP_DATA_FILES_DISK=s3`), they are not included – back them up there, e.g. with bucket versioning.
- **Apps (from 0.4):** after the update, `php artisan migrate` assigns all existing tables, menus, reports, roles and
  tasks to an app “Existing data”; system roles, system menus and system tasks stay without an app. Splitting into
  separate apps is then done in the interface (see
  [Administrator guide, chapter 15](ADMIN_GUIDE.md#15-apps-business-applications)). The menu entry “App settings” has
  been called “Global settings” since then.
- **Runs (from 0.15):** `php artisan migrate` creates the tables `process_definitions`, `process_versions`,
  `process_instances` and `process_steps` (migrations 118–121), the app permission *Processes: manage* (122) and the
  system menu "Automation › Runs" (123). There are no new `.env` variables for this. A run processes its hits as the
  job "Run" (see *Jobs* below), one transaction per hit; it does not accept more hits than `APP_DATA_BULK_MAX`. While
  a run waits for its preview to be confirmed, no job runs; for now the instance waits without a deadline. See
  [administrator guide, chapter 17](ADMIN_GUIDE.md#17-runs-automation).
- **Sets and documents in runs (from 0.16):** migration 131 adds the column `files` to `process_instances`. New is
  `PROCESS_SET_MAX` (default 200, table above). Collection files of runs (PDF or ZIP of all documents of a step) are
  stored under `storage/app/private/processes/<instance>`; the system task *Clean up jobs* deletes the folders of
  finished instances after the same number of days as the jobs, folders without an instance right away.
- **Runs of the assistant (from 0.16):** Migration 135 adds the columns `definition`, `assistant_session_id`,
  `parent_id`, `proposal` and `approved_at` to `process_instances`. There are no new `.env` variables. Proposals of the
  assistant that nobody approves are cancelled after 24 hours by the system task *Cancel expired runs*; an approved run
  is a job “Run” like any other.
- **Saving and requests (from 0.16):** Migration 136 adds to `process_definitions` the column `source_instance_id`
  (origin in an assistant run) and the columns of the request “for everyone”: `request_status`, `request_version`,
  `request_note`, `requested_at`, `request_reply`, `request_decided_by`, `request_decided_at` and
  `request_result_id`. Foreign keys are set to empty on delete. There are no new `.env` variables.
- **Assistant for runs (from 0.17):** Migration 137 creates the permission `processes.assistant` (**AI assistant:
  Runs**, since 0.18 **AI assistant: Automation**, granted per app in the roles). Each question is a job “Assistant answers” as in the data assistant; model and
  usage run under the purpose “Runs”. There are no new `.env` variables.
- **Design app (from 0.17):** Migration 138 creates `app_concepts` (business concept per app in versions), migration
  139 the permission `assistant.design` (**AI assistant: design the app**, per app; every app role with *AI
  assistant: Table designer* receives it). Migration 140 turns open drafts of “Design with AI” (`app_drafts`) into
  assistant sessions, deletes empty drafts and ends open jobs of the removed types “Design app” and “Create app”;
  migration 141 then removes the table `app_drafts` including created drafts and ends open jobs “Create the app's
  reports” (reports are now created in the step *Reports*). Original files of business concepts are stored under
  `storage/app/private/documents/concepts` and are included in the ZIP of `db:backup`. Applying – the data model as
  well as reports, menus, roles and document templates – is a job “Apply data model” with a backup first; its
  translation step allows for `AI_DESIGNER_TIMEOUT` per request. There are no new `.env` variables;
  `AI_DESIGNER_MAX_TOKENS` is dropped (remove it from `.env`).
- **Rules (from 0.18):** Migration 143 adds `custom_table_id` and `sort_order` to `process_definitions`, migration 144
  creates the table `rule_runs` (rejections and errors of rules), migration 145 the system menu "Automation › Rules".
  There are no new `.env` variables. Rules run in the transaction of the save, without work and without cron. Rules
  after saving (also 0.18) need no migration; a chain of rules ends after a fixed 5 levels (`config/commands.php`,
  `rule_chain_max_depth`, no `.env` variable). Migration 146 adds `log_verbose` ("Detailed log") to
  `process_definitions`, migration 147 the system task *Prune rule log* (see below). See
  [Administrator guide, chapter 18](ADMIN_GUIDE.md#18-rules-automation).
- **Assistant for rules (from 0.18):** no migration. It uses the permission `processes.assistant`, now called **AI
  assistant: Automation** (runs and rules), and the purpose “Automation” (previously “Runs”) for model and usage; each
  question is a job “Assistant answers”. There are no new `.env` variables.
- **Assistant for processes (from 0.18):** no migration, no new permission. The **Assistant** button on the pages of
  a process uses `processes.assistant` and the
  purpose “Automation”; each question is a job “Assistant answers”. There are no new `.env` variables.
- **AI help in the formula editor (from 0.18):** migration 149 creates the permission `assistant.formulas` (**AI
  assistant: Formulas**, granted per app in the roles; not granted to any role in advance). A request runs within the
  request, not as a job, with the time limit `AI_TIMEOUT`; model and usage run under the purpose “Formulas”, every
  request counts towards the daily limit and is in the change log (area `formulas`). There are no new `.env` variables.
- **Button of a rule and personal rules (from 0.18):** no migration and no new `.env` variables. A click on the button
  of a rule runs in the request, in one transaction, and is limited by `APP_DATA_BULK_MAX`. Personal rules notify the
  bell after the commit, without a job and without cron; at most 20 per person and app (`config/commands.php`,
  `personal_rules_max`, without an `.env` variable).
- **Immediate approval check (from 0.18):** migration 148 adds `approval_problem` to `process_definitions` and
  `approval_hold` to `process_instances`. No new `.env` variables. After changes to roles, permissions, accounts, apps
  and the data model SAFT checks the approvals of runs and rules after the response in the same PHP process, without
  a job and without cron. For this `config/permission.php` enables the events of spatie/laravel-permission
  (`events_enabled`); do not switch them off, or SAFT checks approvals only at the next start or piece.
- **Documents (PDF):** SAFT generates PDFs with the library tc-lib-pdf (pure PHP, no external programs). For logos
  as PNG or GIF, PHP needs the extension `gd`. Letterheads, logos and house fonts are stored under
  `storage/app/private/documents` and are included in the ZIP of `db:backup`. SAFT stores converted fonts and reduced logos under `storage/framework/cache/pdf-fonts` and `pdf-logos`; they
  are recreated when needed and may be deleted.
- **Orphaned files** (uploads from cancelled forms, files of records deleted outside SAFT) are removed after 24 hours by
  the system task *Clean up files* or `php artisan files:prune`.
- **Upload size:** The maximum size per file field only applies up to PHP's limit. For e.g. 50 MB set
  `upload_max_filesize = 50M` and `post_max_size = 55M` in `php.ini` (with web hosts often via `.user.ini` or their
  control panel); on the web server possibly also `client_max_body_size` (nginx) or `LimitRequestBody` (Apache).
- The **technical name** `APP_NAME` in `.env` determines cookie and cache names. The visible name is maintained in
  the global settings; changing it there does not sign anyone out.
- The tables of the table designer are stored separately from the system tables: with PostgreSQL in the schema
  `app_data`, with MySQL in a database of their own, `<database>_app_data`.
- **Time zone:** All times are shown in the time zone from `APP_TIMEZONE`. It also determines which day `today()` is in
  formulas (reports, bulk edits) – not the time zone of the database server.

**Adding another language** (development, not through the interface):

1. Add an entry with name, date formats and CSV notation in `config/locales.php`.
2. Install Laravel's standard texts with `php artisan lang:add <language>`.
3. Translate the application's own texts: for every file in `lang/de`, a file of the same name in
   `lang/<language>`.
4. The tests show whether texts are missing, including those missing from Filament's own translation. Add these
   under `lang/vendor/<package>/<language>/`.

The new language then appears automatically in the language icon and as an input field for multilingual labels.

---

## 2. Online help and version

The online help "Documentation" reads the user guide, the frequently asked questions and the administrator guide
directly from `docs/manual` (German for a German interface, otherwise English); changes to these files appear without
any further step. This guide and the installation guides intentionally do not appear there. The version shown under
"About SAFT XT" is set in `config/saft.php` (`version`) and is raised with every release; next to it is the
version of the plugin interface (`api_versions`, see [developer guide, chapter 18](DEVELOPER_GUIDE.md#18-api-versions-and-change-log)).

## 3. Updates and security

SAFT consists of its own code plus about 135 PHP packages and a few JavaScript libraries (complete list:
`THIRD_PARTY_NOTICES.md`). Three levels are responsible for their security:

| Level | Examples | Responsible | How |
|---|---|---|---|
| Server | operating system, web server, PHP, PostgreSQL/MySQL/MariaDB, TLS | operations | operating system security updates (automatic where possible), apply PHP patch versions promptly |
| Dependencies | Laravel, Filament, other packages, Mermaid | SAFT development | monitoring and updates as below; shipped only with a tested SAFT release |
| SAFT | own code | SAFT development; operations installs releases | releases on GitHub (pre-release or release with notes) |

**Pinned versions:** `composer.lock` pins every dependency exactly. A server therefore never receives new packages by
itself, only with the next SAFT release (`composer install --no-dev` installs exactly the tested versions).

**Monitoring:**

- **Dependabot alerts** (GitHub) report known vulnerabilities in dependencies by e-mail and in the repository's
  *Security* tab.
- **Dependabot security updates** immediately open a pull request with the fixed version; `.github/dependabot.yml`
  also bundles compatible updates (patch/minor) into one pull request every week.
- The **Security audit** workflow checks every week and on every change to `composer.lock` or `package-lock.json`
  with `composer audit` and `npm audit` (only what runs on the server).

**Cadence:**

| Kind | When | Tests before the release |
|---|---|---|
| security fix affecting SAFT | within days, as a patch release (e.g. 2.4.1), marked as a security update in the notes | feature tests on all databases; browser tests of the affected areas |
| compatible updates (patch/minor) | collected monthly | feature tests on all databases and the complete browser tests |
| new major versions (Laravel, Filament, OpenSpout …) | planned as a separate stage | complete, with adjustments |

Not every reported vulnerability affects SAFT: what matters is whether the affected part of a package is used in
operation. When in doubt, update.

**For operators:** watch releases on GitHub (*Watch → Custom → Releases*), install updates on a test system first,
then in production – with a backup beforehand (`php artisan db:backup`) and the previous release as a way back.
Procedure: [Appendix C, section 9](INSTALL_PRODUCTION.md#9-installing-updates).

**Supported versions** of the foundations: Laravel 13 receives security fixes for about two years, PHP 8.4 until the
end of 2028; switch to the next version in good time. Reporting vulnerabilities in SAFT itself: see `SECURITY.md` in
the program directory.

**Security headers:** SAFT sends headers with every response that harden the browser: no embedding in other sites
(`X-Frame-Options`, `frame-ancestors`), no guessing of file types (`X-Content-Type-Options`), addresses only shortened
to other sites (`Referrer-Policy`), no camera, microphone or location (`Permissions-Policy`). Over HTTPS, **HSTS** is
added: the browser then calls SAFT only over HTTPS for one year, even if someone types `http://` or an attacker on the
network tries to redirect to http. HSTS can be switched off with `SECURITY_HSTS=false` in `.env`, e.g. if the address
is to run without a certificate again in future – browsers that already know the header keep to it until it expires.
If the web server sets the same headers itself, its values apply. Check: `curl -sI https://saft.example.ch/admin/login`.

**Passwords:** new passwords need at least 12 characters and are checked against known data leaks (*Have I Been
Pwned*). Only the beginning of the SHA-1 hash (5 characters) leaves the server, never the password; the server needs
outbound HTTPS access to `api.pwnedpasswords.com:443` for this. If the service cannot be reached, the password counts
as safe. Without internet access, set `PASSWORD_CHECK_LEAKED=false`, otherwise every password change waits for the
timeout. The same rule applies to `ADMIN_PASSWORD` during the first `db:seed`.

**Two-factor authentication:** the administration decides who must set it up (*Administration › Users and access › Authentication*,
default: required for administration). The authenticator app's secret and the (hashed) recovery codes are stored
encrypted with `APP_KEY` in the `users` table – if `APP_KEY` is lost, all accounts must set up again. The codes depend
on the time: the server clock must be correct (NTP), otherwise codes are rejected. If the only admin has lost phone and
codes: `php artisan auth:two-factor-reset <email>`. `TWO_FACTOR_ENFORCE=false` only suspends the requirement and is
meant for the automated tests; anyone who has set up a second factor is still asked for it.

## 4. Scheduled tasks and cron

[Scheduled tasks](ADMIN_GUIDE.md#12-scheduled-tasks) (e.g. refreshing data snapshots) are run by the Laravel
scheduler. It needs **one** cron entry that calls it every minute; SAFT does not need a queue worker for this. The
tasks run in the cron process, without the web server's time limit, one after another.

**Own server or VPS** (as the user SAFT runs as – usually the web server's user):

1. Open the cron table: `crontab -e` (for the web server user e.g. `sudo crontab -u www-data -e`). The first time, the
   system asks for an editor; `nano` is the easiest.
2. Add this line (adjust the paths; `which php` shows the path to PHP):

   ```cron
   * * * * * cd /path/to/saft && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
   ```

   Write out full paths: cron starts with a minimal environment. The output is discarded; results are shown in SAFT
   under *Scheduled tasks → Runs*.
3. Save (in nano `Ctrl+O`, `Enter`, `Ctrl+X`); you see `crontab: installing new crontab`. `crontab -l` shows the entry.
4. Check: after one or two minutes `php artisan tasks:list` shows a current time under "Scheduler last ran", and the
   notice "Scheduled tasks are currently not running" in the administration disappears.

**Web hosting with a customer portal:** most hosting plans include cron jobs (section "Cron jobs" or "Scheduled
tasks"). Enter `cd /path/to/saft && php artisan schedule:run` as the command, interval every minute. If the plan only
allows coarser intervals (e.g. every 15 minutes), SAFT still works: due tasks then run up to that interval later.
Without cron, the web cron helps.

**Without cron: web cron.** If the hosting plan offers no cron jobs, an external web cron service (or another machine
with cron and `curl`) calls an address of SAFT. It does the same as the cron entry: run due tasks, then advance
abandoned work items.

1. Create a token. **In the interface** (without access to `.env`): *Global settings → Web cron tab → Generate token*.
   The token and the address with the token appear once for copying; afterwards the token can only be renewed or
   deleted. It is stored encrypted and applies immediately. **Or in `.env`:** create a token of at least 32
   characters (`php -r "echo bin2hex(random_bytes(24)), PHP_EOL;"`).
2. Only for the way through `.env`: enter it as `WEB_CRON_TOKEN=<token>`, then run `php artisan optimize`. Without a
   token the address does not exist (404).
3. Enter `https://<domain>/web-cron` at the service, interval every minute or the shortest one offered, at most every
   10 minutes. The token belongs in the header `Authorization: Bearer <token>`; if the service cannot send headers,
   use `https://<domain>/web-cron?token=<token>` – it then appears in the web server's access log and at the service.
   Example cron-job.org: under "Headers" enter the key `Authorization` with the value `Bearer <token>`; the fields
   of the HTTP authentication (user, password) stay empty, SAFT does not evaluate them.
4. Check: `curl -H "Authorization: Bearer <token>" https://<domain>/web-cron` answers with numbers, e.g.
   `{"tasks":1,"failed":0,"work":0}` (tasks run, of which failed, work items advanced). `php artisan tasks:list` shows
   "Web cron last called", and the notice in the administration disappears. The same is shown in the global settings
   (with the result of the last call) and above the list of scheduled tasks.

**`APP_URL` must be right:** what the web cron triggers runs without a browser; SAFT then builds addresses (e.g. in
e-mails) from `APP_URL`. If it holds an address other than the public one, such links lead nowhere. Links in the bell
are not affected: SAFT stores them as a path, so they apply to the address under which SAFT is open.

**Interface and `.env` together:** if the web cron is switched on in the global settings and a token has been
generated, only that token applies; `WEB_CRON_TOKEN` is then refused. Switched off or without a token,
`WEB_CRON_TOKEN` still applies as the default – to switch the web cron off completely, also remove the entry in
`.env`. Time budget and minimum interval from the settings take precedence over `WEB_CRON_BUDGET` and
`WEB_CRON_MIN_INTERVAL`; empty fields take the values of `.env`. The status line of the section names which token
applies.

Answers: 403 for a wrong token, 429 for a call before `WEB_CRON_MIN_INTERVAL` has passed (default 55 seconds) or while
a call is still running, and likewise for more than 10 calls per minute from one address. Unlike the cron process, the
call is subject to the **time limit of the web server**: after `WEB_CRON_BUDGET` seconds (default 25, always below
PHP's `max_execution_time`) no further task starts; what is left runs with the next call. If the service aborts the
request earlier, the task that has started still finishes. A single task cannot be split: if it takes longer than the
web server allows (large database backup with `DB_BACKUP_METHOD=php`, *Reset app data*), the server aborts it; the run
then stays on "running" until `TASKS_HANGING_HOURS` and the task is locked for that long. Start such tasks on the
console with `php artisan tasks:run <ID>` or schedule them at a time without other due tasks. Cron and web cron side
by side do no harm; no task runs twice.

**Trying it out without cron** (developer machine): `php artisan schedule:work` calls the scheduler every minute as long
as the terminal is open.

**Console:** `php artisan tasks:list` (tasks, next and last run, last scheduler call), `php artisan tasks:run <ID>`
(one task immediately), `php artisan tasks:run-due` (due tasks; this is what the scheduler calls). Optional settings in
`.env`: `TASKS_HEARTBEAT_MINUTES` (when the administration warns, default 15), `TASKS_HANGING_HOURS` (when a run counts
as aborted, default 6).

**Failed runs:** the message names a reference; under it, the error with trace is in `storage/logs/laravel.log`
(entry `Geplante Aufgabe fehlgeschlagen`). The administration also sees error, message, location and trace in SAFT at
the run under **Details** (permission *Scheduled tasks: see technical details*). *Administration › Operations › System log*
(permission *System log: view*) shows the end of the log file – useful without SSH access, e.g. on web hosting. At most
the last 2 MB are read; files `laravel.log` and `laravel-YYYY-MM-DD.log` (log channel `daily`) in `storage/logs`.

**Jobs:** The same cron entry also drives the [jobs](ADMIN_GUIDE.md#jobs) forward: `work:run` runs every minute for
at most 50 seconds and takes over jobs whose starting person has left the page. With coarser cron intervals an
abandoned job continues correspondingly later; without cron only while the page is open. In the browser SAFT works at
most 15 seconds per request, always below PHP's `max_execution_time`. Result files are stored in
`storage/app/private/work/<uuid>/` and deleted by the system task *Clean up jobs* (hourly). Failures are logged under
their reference in `storage/logs/laravel.log` (entry `Arbeit fehlgeschlagen`). Actions such as export, import,
documents, snapshot or a confirmed run start a job and work along for up to `WORK_INLINE_BUDGET` seconds (default 10) within the
request; small amounts are done at once this way. Optional settings in `.env`: `WORK_INLINE_BUDGET` (10),
`WORK_BROWSER_BUDGET` (15), `WORK_SCHEDULER_BUDGET` (50), `WORK_TAKEOVER_SECONDS` (30), `WORK_MAX_STALLS` (aborts of the
same step until failure, 3), `WORK_RESULT_HOURS` (24), `WORK_STUCK_MINUTES` (when the dashboard warns, 10). All budgets
stay below PHP's `max_execution_time`. Long, indivisible steps (translating when applying in “Design app”, `AI_DESIGNER_TIMEOUT`)
raise the time limit for themselves; if that is not possible in the browser, the scheduler runs them. A queue worker is
not needed.

**With a queue worker:** On a server of your own, a worker can take over the jobs – they then start without delay,
independent of browser and cron interval, and the browser only displays. For this set `QUEUE_CONNECTION=database`
(default, the `jobs` table exists) and `WORK_DRIVER=queue` in `.env`; after changes run `php artisan optimize:clear` and
`php artisan queue:restart`. The worker runs permanently as a service, e.g. under systemd:

```ini
[Unit]
Description=SAFT queue worker
After=network.target

[Service]
User=www-data
WorkingDirectory=/var/www/saft
ExecStart=/usr/bin/php artisan queue:work --max-time=3600 --tries=1
Restart=always

[Install]
WantedBy=multi-user.target
```

or under Supervisor with the same command. `--max-time=3600` restarts the worker every hour so that it loads changed
code and configuration. Per job a worker run works `WORK_QUEUE_BUDGET` seconds (default 50) and queues itself again
until the job is done; on the queue connection `sync` no job is ever started. If the worker fails, the scheduler takes
over after `WORK_TAKEOVER_SECONDS` as without a worker.

**System tasks for backups and demos:** *Back up database* (02:30, with the files from file fields), *Clean up
backups* (02:45, 14 days, at least 3; a backup and its ZIP count as one) and *Clean up files* (03:00) run from
installation on; the scheduler thus replaces a separate cron entry for `db:backup`. If you still have such
an entry, remove it or switch off the task, otherwise backups are made twice.
The task *Back up app* (02:50, all active apps, 7 backups and 30 days per app) is not a system task: schedule and
scope can be changed, and further tasks per app can be added, for example hourly for a very active app.
*Reset app data* is destructive:
delivered switched off and, even when switched on, only effective with `DEMO_RESET=true` in `.env` – set this only on
public demo or training systems.

**Sessions:** The system task *Clean up sessions* deletes expired login sessions hourly (minute 40), for
`SESSION_DRIVER=database` and `file`; the limit is `SESSION_LIFETIME` (minutes, default 120). Laravel's own cleanup on
the side in requests (the “lottery”) is deliberately switched off in `config/session.php`: on MySQL and MariaDB it
occasionally ran into a deadlock with another request, which then ended with error 500. Without cron, expired sessions
remain; that is harmless (they still count as expired), but the `sessions` table or the folder
`storage/framework/sessions` grows until the next run. With `redis`, `memcached` or `cookie`, sessions expire on their
own and the task reports “skipped”.

**Runs:** The system task *Cancel expired runs* cancels waiting and paused instances of runs hourly (minute 10) once
their waiting time is over (app settings, default 24 hours; column `process_instances.expires_at`). Without cron an
expired instance no longer blocks the run anyway; it is then cancelled and reported at the next start of the run or
when the instance is opened. No `.env` variable.

**Processes:** The system task *Continue processes* continues instances of processes whose waiting time is over
(`process_instances.wake_at`) every 5 minutes; it therefore needs the scheduler (cron every minute or the web cron). No
queue worker is needed: the next piece runs right in the task. Without cron and web cron, due instances are only
continued when someone opens the list of processes, a process or an instance (for at most 5 seconds per request).
Waiting processes do not expire. No `.env` variable.

**Processes waiting for a record:** each waiting instance has a subscription in `process_waits`. Every write through
SAFT marks the subscriptions of the record written and checks them right afterwards; the list of tables with
subscriptions is cached (key `process_waits.tables`), so that writing without a subscription costs no query.
*Continue processes* reconciles this list with the database every 5 minutes, works off marks that were left behind
and wakes instances whose deadline has been reached. Nothing needs to be done after `cache:clear`. Changes to the
database that bypass SAFT wake nothing. No `.env` variable.

**Tasks for people ("My tasks"):** tasks from processes, rules and runs are stored in `human_tasks`, their assignment
to people in `human_task_users`; both grow with use and are not cleaned up automatically. *Continue processes* works
off deadlines and reminders every 5 minutes. Without cron and web cron, opening the list of processes or an instance
page wakes only processes; reminders for tasks from rules and runs do not come then. Notices only go to the bell, no e-mail. No `.env` variable.
Notices only go to the bell, no e-mail. No `.env` variable.

**Subprocesses and schedules for processes:** a process can start other processes (`process_instances.caller_id`) and
work through a set per record in separate transactions; the log `process_steps` grows per hit and per pass of a
repetition. Subprocesses run after the save in the same request, schedules for processes through the scheduled task
*Start process*. No `.env` variable.

**Monitoring and retrying a step:** the permission `processes.monitor` (*Processes: monitor*) and the menu entry
*Automation › Monitoring* come with migrations 160 and 162; after the update, grant the permission in the roles of the
apps. Migration 161 adds `process_steps.attempt` and replaces the unique index of the table; with very large logs it
takes correspondingly long. Undoing a process including its subprocesses is the work *Undo*. No `.env` variable.

**Emails from runs, rules and processes:** The command "Email to …" and sending documents from runs use the mail
server of the installation (row "Mail server" in the table above). The permission `mail.send` (*Emails: send*) comes
with migration 163; after the update, grant it in the roles of the apps that should send emails. Sending happens in
the same request or step of the work after the commit, without a queue worker. If sending fails, the error is in the
log (`report()`), the saved data stays, and SAFT reports it in the bell; nothing is retried automatically. No `.env`
variable.

**Files and reports in runs and processes:** Migration 164 adds `record_files.detached_run`. Files a run or process
removes from a file field are not deleted right away but kept for undo until the instance is cleaned up; after that the
task that cleans up orphaned uploads removes them. Report files are in the instance folder on the `local` disk
(`storage/app/private/processes/<uuid>/reports`) and are removed like collected files by the system task *Clean up jobs*. Email
attachments are limited to 10 MB together (`config/commands.php`, `mail_attach_max_mb`); the mail server must accept
messages of that size. No `.env` variable.

**Jobs from runs and processes:** Migration 165 adds `process_waits.work_item_id`. Exports, imports and other jobs a
run or process starts are ordinary jobs with the installation's driver (as described above); without a queue worker the
browser and the scheduler drive them. If an instance waits for a job, it continues as soon as the job ends; if a job hangs, the
instance waits with it. SAFT copies the file of an awaited export into the instance folder
(`storage/app/private/processes/<uuid>/works`); it is cleaned up with the instance's other files. No `.env` variable.

**Processes of the assistant:** Migration 166 adds `process_instances.run_until` ("run until"). The system task
"Continue processes" holds instances whose run time is over; without cron this happens when the pages that also wake
are opened. No `.env` variable, no new permission.

**Rule log:** The table `rule_runs` holds rejections and errors of rules, with "Detailed log" also every run and every
condition that was not met; it then grows with every save of the table. The system task *Prune rule log* deletes
entries older than 30 days daily at 03:35 (parameter `days`). Without cron the table stays and keeps growing. No `.env`
variable.

**One-time executions:** Migration 173 creates the system task *Clean up one-time executions* (`process_prune`), switched on,
daily at 03:55. It deletes one-time runs and processes in `process_instances` after they end: executed ones after 365 days
(parameter `days`), never approved ones after 30 days (`proposed_days`), with their folder under
`storage/app/private/processes`. **Note before updating:** the first run also covers existing entries. To keep older ones,
raise the periods or switch the task off after the update. Without cron the entries stay. No `.env` variable.

**Signing out after inactivity:** Independently of `SESSION_LIFETIME`, SAFT signs out when the last use lies further
back than the limit in **Authentication → Session** (default 4 hours, [Administrator guide, chapter 5](ADMIN_GUIDE.md#5-authentication)).
The check for notifications every 30 seconds keeps a session alive but does not count as use. The shorter limit
applies: if the tab is closed and "Remember me" is not ticked, the session already ends after `SESSION_LIFETIME`. With
"Remember me", the remember cookie signs in again after the session has expired, at most for the configured time
(default 12 hours from sign-in) and only within the inactivity limit; for this, the last use is also stored in the
encrypted cookie `saft_activity`. Behind a proxy or firewall, the routes `session/idle` and `session/activity` must be
reachable. There is no new `.env` variable.

**Runs by schedule:** The task “Start process” only starts a run; its processing is a job taken over by the next
call of the scheduler or web cron (after `WORK_TAKEOVER_SECONDS`, if no open page drives it). With an interval of one
minute a run is thus finished one to two minutes after its time, with coarser intervals correspondingly later.

## 5. AI functions

The AI assistants for reports, tables and document templates (see [Administrator guide, chapter 13](ADMIN_GUIDE.md#13-ai-functions)) are
**off** until set up. Provider, model and API key can be entered in the global settings (AI assistants tab); whatever is left empty there
comes from the `.env`:

| Variable | Meaning |
|---|---|
| `AI_PROVIDER` | `none` (default), `anthropic`, `bedrock` or `vertex` |
| `AI_MODEL` | Model ID, default `claude-opus-5-5`; with Bedrock prefixed, e.g. `anthropic.claude-opus-5-5` |
| `AI_EFFORT` | Thinking depth `low`, `medium` (default), `high` |
| `AI_DAILY_LIMIT` | Requests per person and day (default 50) |
| `AI_MAX_TOKENS`, `AI_TIMEOUT` | Maximum answer size (default 16000) and seconds per request (default 120) |
| `AI_DESIGNER_TIMEOUT` | Seconds per AI request when applying in “Design app” (translating the labels of a new app, of the additions or of new and renamed menu entries; default 900). PHP and proxy time limits must be correspondingly higher, otherwise the scheduler takes over the step. `AI_DESIGNER_MAX_TOKENS` applied to the former app designer and is dropped with 0.17 (the assistant builds the data model table by table) |
| `ANTHROPIC_API_KEY` | Key for `anthropic`; better in the global settings (stored encrypted there) |
| `AI_INFERENCE_GEO` | Optional: processing region with Anthropic, e.g. `us` |
| `AI_BASE_URL` | Only for proxies/gateways; empty = `api.anthropic.com` |
| `AI_AWS_REGION` | Amazon Bedrock: region; credentials as usual from the environment (`AWS_ACCESS_KEY_ID` …) or the instance role |
| `AI_VERTEX_PROJECT`, `AI_VERTEX_LOCATION` | Google Vertex AI: project and region; sign-in via Application Default Credentials, requires `composer require google/auth` once |

- The server needs **outbound HTTPS access** to the provider (e.g. `api.anthropic.com:443`); **Test connection** in the
  global settings reports network and firewall problems separately from wrong keys.
- After changing the `.env` with a cached configuration, run `php artisan config:cache` again.
- Depending on model and thinking depth a request takes a few seconds up to about a minute; it runs in the web server
  process. PHP's `max_execution_time` and time limits of an upstream proxy should therefore be above `AI_TIMEOUT`.
- Errors are written to the application log (`storage/logs`), every request also to the activity log.
- Switching off: main switch off or provider "Off" in the global settings, or `AI_PROVIDER=none`.
- **Help assistant:** separate switch in the global settings. It sends the manuals of the online help (in the
  language of the interface, about 35,000 tokens), which the provider caches; follow-up questions within a few minutes
  are therefore much cheaper. The conversations are stored in SAFT's database (tables `ai_help_conversations` and
  `ai_help_messages`) and are not deleted automatically; each person deletes their own. A locally operated model is
  planned but cannot be connected yet.
- **Assistant · Data:** needs no variable of its own; it uses provider, model, `AI_TIMEOUT` and the daily limit as
  above and obeys the main switch. Every question runs as the work **Assistant answers** (like other long work, pushed
  on by the queue worker or in the browser); a step may take `AI_TIMEOUT` plus 60 seconds. Sessions are stored in the
  tables `assistant_sessions` and `assistant_messages`; the system task **Clean up help conversations and assistant
  sessions** deletes old sessions.
  It counts records and determines figures with the permissions of the person; records do not go to the provider,
  counts and figures do. **Threshold for small counts**, **token budget per conversation** and **model per assistant**
  are settings in the interface (global settings, tab AI assistants), not `.env` variables. The threshold (default 5)
  applies to tables marked as *Personal data* in the table designer (column `custom_tables.is_personal`), also when
  only the condition of a question reads one. It **reduces** the risk that the model learns details about individual
  people, **but does not anonymise**: differences between several counts can still reveal single values. For a data
  protection assessment this means: counts and value ranges reach the provider, small counts of personal-data tables
  only rounded.

## 6. Command reference (php artisan)

Run all commands in the SAFT root directory, on a production server as the web server user. `php artisan list`
shows all available commands, `php artisan help <command>` the options of a command.

### 6.1 SAFT's own commands

| Command | Purpose | Important options |
|---|---|---|
| `php artisan db:backup` | Backup of SAFT's database (PostgreSQL, MySQL or MariaDB), plus the files from file fields and the letterhead as a ZIP | `--path=` target folder (default `storage/backups`), `--without-files` without files |
| `php artisan app:backup [app]` | Backs up the data of an app (id, prefix or uuid) or of all active apps as `saft-appdata/1` to `storage/backups/apps`; runs as a [job](ADMIN_GUIDE.md#jobs), the app is read-only meanwhile | `--without-files` without files |
| `php artisan app:restore <app> <file>` | Restores the data of an app (id, prefix or uuid) from a backup in `storage/backups/apps/<uuid of the app>/`, like “Restore …” in the interface: backs up the current state first, locks the app completely and rolls back on an error; runs as a [job](ADMIN_GUIDE.md#jobs) | `--dry-run` only check and show the preview (exit code 1 with obstacles), `--recover` also restore an app that is locked after a failed rollback |
| `php artisan files:prune` | Removes orphaned files from file fields: uploads never saved, files without record and files without entry (after 24 hours); reports entries whose file is missing | `--dry-run` only count, `--hours=` waiting time |
| `php artisan app-data:verify` | Checks whether the table designer's metadata and the tables in the `app_data` namespace match; exit code 1 on differences (for monitoring) | – |
| `php artisan auth:mode [local\|sso\|hybrid]` | Shows or sets the sign-in mode, e.g. `auth:mode local` as an emergency exit when no identity provider is reachable | – |
| `php artisan auth:two-factor-reset <email>` | Deletes the authenticator app and recovery codes of an account; the person signs in with the password and sets up again. Recorded in the activity log | – |
| `php artisan computed:recompute [table …]` | Recalculates the computed fields (without arguments: all tables with computed fields); runs as a [job](ADMIN_GUIDE.md#jobs) and then shows the number of changed records per table | internal table names; `--background` only start, the scheduler computes |
| `php artisan work:run` | Drives open jobs forward that nobody has worked on for 30 seconds; the scheduler calls it every minute | `--budget=` seconds (default 50) |
| `php artisan table-connector:verify [table …]` | Compares connected tables with the schema of the external database; exit code 1 on differences | `--apply` takes over differences like "Re-read" |
| `php artisan table-connector:connect <connection>` | Bulk link on the console (without the web server's time limit) | `--all` or `--table=` (repeatable), `--app=` (ID of the app), `--schema=`, `--prefix=`, `--menu-group=` (ID or `none`), `--role=` (repeatable), `--export`, `--create`, `--update`, `--delete`, `--inactive`, `--no-details` |
| `php artisan tasks:list` | Scheduled tasks with schedule, next and last run; last scheduler call | – |
| `php artisan tasks:run <ID>` | Run one scheduled task immediately (the schedule stays) | – |
| `php artisan tasks:run-due` | Run due scheduled tasks and app removals scheduled by the super admin (after the 10-minute waiting time); called by the scheduler every minute. Without a scheduler, removals run via “Remove now” on the Apps page | – |
| `php artisan saft:plugins` | Lists the installed plugins with version and compatibility and creates their permissions (also runs after every `migrate`) | – |
| `php artisan saft:plugins --check [id]` | Checks plugins before delivery (ID, API, permissions, menu, plugin API only); exit code 1 on errors | – |
| `php artisan saft:plugin-context` | Developer context for plugins (AGENTS.md, API reference, schema; no data) | `--output=`, `--tables=` (repeatable), `--without-external`, `--zip` |
| `php artisan saft:third-party-notices` | Generates `THIRD_PARTY_NOTICES.md` (all third-party components with version, license, copyright and license texts, including the libraries inside the Mermaid bundle). Run it on the development machine after every package update and commit the file; a test checks it is complete | needs `node_modules` |
| `php artisan external-demo:install` | Creates the external demo research database and a database connection for it and links its tables (`fdb_…`) | `--driver=pgsql\|mysql\|mariadb\|sqlsrv`, `--database=`, `--name=`, `--without-connection`, `--without-tables` |

### 6.2 Basic setup and demo data (seeders)

| Command | Content |
|---|---|
| `php artisan db:seed` (production: `--force`) | Basic setup: roles, permissions, menu and the first administrator from `ADMIN_*` in `.env`; repeatable |
| `php artisan db:seed --class=DemoDataSeeder` | Shop demo (articles, customers, orders, order lines) with an example report, group "Shop (Demo)" |
| `php artisan db:seed --class=LagerDemoSeeder` | Warehouse demo (`lager_…`), group "Lager (Demo)" |
| `php artisan db:seed --class=VertriebDemoSeeder` | Sales demo (`vertrieb_…`), own app "Sales (demo)" that uses the warehouse items through an interface; loads the warehouse demo first if missing. Resetting the warehouse data also resets the sales data |
| `php artisan db:seed --class=GitarrenshopDemoSeeder` | Guitar shop demo (`gitarren_…`), own app "Guitar shop (demo)": income and expenses with VAT, receipts and payments with files, item images (placeholders), role "Gitarrenshop" with all permissions of the app. Receipt numbers as a number sequence per document type (`V-2026-001`, `E-2026-001`); run again, it converts an older installation with receipt numbers as text (the numbers stay) |
| `php artisan db:seed --class=MusikschuleDemoSeeder` | Music school demo (`musikschule_…`), medium-sized app "Music school (demo)" with 21 tables, installed from the app definition `database/seeders/apps/musikschule.saft-app.json` (designed with the AI app designer): courses, lessons with attendance, rental instruments, semester invoices with payments, concerts, holidays; 5 reports, roles "Musikschule", "Lehrperson" (with row access) and from 1.17 "Schulleitung" (teaching plan, finances read-only, decides on payment deferrals), one user per teacher `firstname.lastname@musikschule.example` and `schulleitung@musikschule.example` for the school management (password from `DEMO_USER_PASSWORD`, otherwise random), the approved run "Dunning run" (from 1.10, startable by the role "Musikschule") and the approved "Invoice run" (from 1.12: semester invoices per pupil with PDF); from 1.13 runs, processes and rule come from the app definition, the seeder approves them. Run again, it updates an installed older version of the app (as with *Update*, with a backup first) and adds the holidays. Needs a super admin (after `php artisan db:seed`) |
| `php artisan db:seed --class=ForschungDemoSeeder` | Internal research demo (`forschung_…`), group "Research (demo)" |

Load demo data only on test and training systems (not with an installation using `--no-dev`). The demos first check
whether their table names are free and otherwise stop without creating anything. On a server with
`APP_ENV=production` (e.g. a demo at Strato), Laravel asks "Are you sure you want to run this command?" before every
seeder – `--force` skips the question, e.g. `php artisan db:seed --class=MusikschuleDemoSeeder --force`. Do not
interrupt a running seeder (Ctrl+C): the demo then stays half filled. The music school demo detects this on the next run
and reloads all its data; for the other demos, reload their data with the task "Reset app data" (needs
`DEMO_RESET=true`) or e.g.
`php artisan tinker --execute='echo app(\Database\Seeders\LagerDemoSeeder::class)->resetDemoData();'`.

### 6.3 Laravel commands SAFT needs

| Command | When |
|---|---|
| `php artisan migrate --force` | after every update: creates new tables, columns, permissions and menu entries and discards the cached settings (`SETTINGS_CACHE_ENABLED=true`) |
| `php artisan optimize` and `php artisan filament:optimize` | after every update in production (cache configuration, routes, views, Filament components) |
| `php artisan optimize:clear` | clear the caches, e.g. after changes to `.env` |
| `php artisan cache:clear` | as a fallback when every page ends with "500" after an update: clears the cache, including the settings of the old version (e.g. when pages of the new version were opened before `migrate`) |
| `php artisan key:generate` | once during installation (key `APP_KEY`) |
| `php artisan storage:link` | once during installation (public storage for uploaded logos) |
| `php artisan queue:work` | only if `QUEUE_CONNECTION` is not `sync` (e.g. for sending mail) or with `WORK_DRIVER=queue` for the [jobs](#4-scheduled-tasks-and-cron) |
| `php artisan schedule:run` (every minute via cron) | runs the [scheduled tasks](#4-scheduled-tasks-and-cron); without a cron entry they do not run |
| `php artisan down` / `php artisan up` | maintenance mode during an update |

### 6.4 Commands during operation

- **Caches** (`optimize`, `filament:optimize`, `optimize:clear`): safe while the system is running, and recommended in
  production after every update. While the configuration is cached, changes to `.env` only take effect after
  `php artisan optimize:clear` (or another `optimize`).
- **Do not cache on development or test machines** that run the automated tests: with a cached configuration Laravel
  ignores the test database from `phpunit*.xml`, and the tests would wipe the database from `.env`. The feature tests
  therefore abort immediately in that case; run `php artisan optimize:clear` before testing.
- **Schema changes** (`migrate`): in maintenance mode – `php artisan down`, `php artisan db:backup`,
  `php artisan migrate --force`, `php artisan optimize`, `php artisan filament:optimize`,
  `php artisan up`.
- **Destructive commands** (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `migrate:rollback`, `db:wipe`) empty or
  drop tables. With `APP_ENV=production` SAFT refuses them. `db:seed` can be repeated safely, but demo data does not
  belong in production.

## 7. Plugins

Plugins extend SAFT with their own pages and functions (see the [developer guide](DEVELOPER_GUIDE.md)). They are
Composer packages; SAFT includes every package in the `plugins/` folder as a Composer repository. Plugins run with all
of the application's rights – only install plugins from a trusted source.

**Installing or updating** (in maintenance mode, like an update):

```bash
php artisan down
php artisan db:backup
composer require saft/<name>              # folder plugins/<name>; for a Git repository, first add it under
                                          # "repositories" in composer.json
php artisan migrate --force               # the plugin's own tables and its permissions
php artisan optimize && php artisan filament:optimize
php artisan up
```

Afterwards **Administration › Application › Plugins** shows the plugin with its version and whether it fits the installed SAFT
version; there the administration adopts the suggested menu entries and grants the permissions in role management.
`php artisan saft:plugins` lists the plugins on the console and creates missing permissions.

**Switching off and on** without removing – e.g. for tests or with plugins that overlap in function:

```bash
php artisan saft:plugins --disable=<id>    # e.g. lager-umbuchung; reports plugins that rest as a result
php artisan saft:plugins --enable=<id>
```

A switched-off plugin stays installed; its pages return “not found”, tiles and menu entries are hidden, listeners,
buttons, validation rules and formula functions do not apply, scheduled tasks of its kinds are skipped. No restart or
`optimize` is needed; the state is kept in the database (table `plugin_states`) and in the change log. The same is
possible on the **Plugins** page (see [administrator guide, chapter 14](ADMIN_GUIDE.md#14-plugins)).

**Removing:**

1. If the plugin has its own tables, roll them back first: `php artisan migrate:rollback --path=plugins/<name>/database/migrations`
   (back up first; in production SAFT refuses `migrate:rollback` – then change `APP_ENV` temporarily or remove the
   tables by hand).
2. `composer remove saft/<name>`, then `php artisan optimize` and `php artisan filament:optimize`.
3. The plugin's menu entries are hidden automatically. On the **Plugins** page, **Clean up** deletes them together
   with the permissions that are no longer needed.

Data a plugin wrote to table designer tables is kept. The example plugins `saft/lager-umbuchung`, `saft/lager-tafel`,
`saft/ch-pruefungen` and `saft/musikschule-planung` are only installed with the development packages (not with `composer install --no-dev`).

---

## Appendix A – Updating the screenshots

The screenshots are stored in `docs/manual/images/<language>/` (`de`, `en`, `fr`, `it`). They are not
made by hand but by a script that operates the application like the browser tests, in a Chrome without a window.
After changes to the interface, this command recreates all figures in all four languages (setup as for the browser
tests, see the [README](../../README.md#browser-tests-laravel-dusk)):

```bash
composer manual:screenshots
```

Only some languages, e.g. French and Italian:

```bash
vendor/bin/phpunit -c phpunit.dusk.xml --testsuite Manual --filter '/with data set "(fr|it)"/'
```

The script is `tests/Manual/ManualScreenshotsTest.php`. It empties the test database `SAFT2_dusk`, loads the demo
data, opens each view and adds the red markers with the numbers used in the text. It never works with the production
database.

| File | Content |
|---|---|
| `01-login.png` | Sign-in page in Hybrid mode with two SSO buttons and "Forgot password" |
| `02-dashboard.png` | Dashboard of a super admin |
| `03-data-table.png` | Customer list with search, filter, sorting and "Details" |
| `04-cascade.png` | Customer → order → order lines selected |
| `05-details-popup.png` | "Details" window of an order |
| `06-preview.png` | Preview of an article from the order lines |
| `07-roles-data-permissions.png` | Role with the data permissions matrix and menu entries |
| `08-menu-data-table.png` | New menu entry of type "Data table" |
| `09-table-designer.png` | Table "Orders" in the table designer |
| `10-cascade-logic.svg` | Diagram of the cascade logic (drawing, not a screenshot) |
| `11-identity-provider.png` | Editing an Entra ID provider |
| `12-database-connection.png` | Editing the connection to the demo research database |
| `13-table-connector-create.png` | Linking the table "projekte" |
| `14-table-connector-columns.png` | Columns of the linked table "projekte" |
| `15-table-connector-writing.png` | Enabling writing for "organisationen" |

For the customer list the script hides the columns contact person, email and postcode so that the list fits into the
picture together with "Details". New figures are added in the script; every view is a method of its own there.

---

## Further guides

- [Appendix B – Installation on a development machine](INSTALL_DEVELOPMENT.md)
- [Appendix C – Installation on a production server](INSTALL_PRODUCTION.md)
- [Appendix D – Setting up single sign-on with Microsoft Entra ID](SSO_ENTRA.md)
- [Developer guide for plugins and core](DEVELOPER_GUIDE.md)
