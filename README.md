# AI Content Writing Platform

A self-hosted, team-oriented content writing workspace: project briefs, reusable prompt
presets, brand-voice profiles, a Markdown editor with version history, a review/approval
workflow, credit-based billing MVP, and an optional OpenAI-compatible provider connector.

Built with **plain PHP, MySQL/MariaDB, native CSS and vanilla ES6 JavaScript** — no
framework, no Composer packages, no build step.

## Feature overview

- **Public site** — home, features, pricing, FAQ, contact (persisted to `contact_messages`), privacy and terms pages.
- **Accounts & RBAC** — registration, login, password reset, throttling, five roles
  (`super_admin`, `workspace_admin`, `editor`, `writer`, `viewer`) with a permission matrix.
- **Multi-workspace tenancy** — every record is scoped to a workspace; cross-workspace lookups return nothing (IDOR guard, covered by tests).
- **Content core** — projects, briefs (audience/tone/format/keywords/key points/sources), brand voices, prompt presets, documents.
- **Markdown editor** — live word count, autosave through a JSON API, version history and restore, export to Markdown / HTML / plain text.
- **Generation jobs** — local offline template assistant (clearly labeled non-AI skeleton) plus an optional OpenAI-compatible cURL connector with connection test, masking and safe disabled state.
- **Editorial workflow** — `draft → in_review → changes_requested / approved → published`, archive; publishing requires prior approval.
- **Credits & billing MVP** — atomic credit charging inside a transaction; outline 1, draft 2, rewrite 1; failed jobs charge nothing; plans and usage ledger; payment rows are recorded as manual/pending and never pretend to be a gateway transaction.
- **Admin console** — users, workspaces, plans, audit log, platform jobs, global settings, system status.
- **Security baseline** — PDO prepared statements, CSRF tokens on unsafe methods, session regeneration and idle/absolute expiry, bcrypt password policy (≥12 chars, letter + digit), AES-256-GCM encrypted provider keys, audit redaction, SSRF guards on outbound provider URLs, CSP and security headers.

## Requirements

- PHP **8.1+** (production target 8.3+; code avoids 8.2/8.3-only syntax), extensions:
  `pdo_mysql`, `curl`, `openssl`, `mbstring`, `json`, `fileinfo`, `gd` (optional), `session`.
- MySQL 8.0+ or MariaDB 10.6+ with InnoDB and `utf8mb4`.
- Apache `mod_rewrite` (or Nginx rewrite; see runbook) — or run the built-in PHP server for local development.
- No Composer, Node.js or package build step.

## Quick start (web installer)

1. Copy the tree to the web root; make `storage/logs` and `storage/private` writable.
2. Create an empty database and a dedicated database user.
3. Open `/install/` in a browser (the front controller lives in `public/`; point the
   vhost document root at `public/`). The wizard checks PHP/extensions, tests the DB
   connection, imports `database/schema.sql`, seeds roles/permissions/plans, writes
   `config/config.local.php` with a generated 32-byte secret, creates the first
   super-admin and free workspace, then writes `storage/installed.lock` and locks itself.
4. Remove or block the `install/` directory after setup.

### Local development with the built-in server

```bash
php -S 127.0.0.1:8099 -t public public/dev-server.php
# then visit http://127.0.0.1:8099/
```

`dev-server.php` serves static assets and routes everything else through `public/index.php`;
it is development-only.

### CLI installation (shared hosts without browser wizard access)

```bash
# 1. schema + seeds
mysql -u USER -p DBNAME < database/schema.sql
mysql -u USER -p DBNAME < database/seeds/seed_roles_permissions.sql

# 2. configuration
cp config/config.example.php config/config.local.php
# fill db.* and set security.secret_key:
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"

# 3. migrate forward (placeholder for additional migration files)
php scripts/migrate.php

# 4. create the first admin user (password >= 12 chars, letter + digit) via /register
#    or directly in the database, then promote its users.global_role to 'super_admin'.
```

Demo seed (fictional data only; never production):

```bash
mysql -u USER -p DBNAME < database/seeds/seed_demo.sql
# demo accounts: admin@ / editor@ / writer@ / viewer@example.com  —  Password12345!
```

## Configuration

All live values live in `config/config.local.php` (gitignored); `config/config.example.php`
documents every key. Key sections:

- `db.*` — connection (host/port/name/user/pass/charset).
- `security.secret_key` — base64 of 32 random bytes; used for AES-256-GCM provider-key encryption.
- `security.password_min_len`, `security.login_max_attempts`, `security.login_window_min`, `security.reset_token_ttl_min`.
- `mail.transport` — `log` (writes `storage/logs/mail.log`) until real SMTP/mail transport is configured.
- `provider.*` — defaults disabled; enable only from Settings → Provider after a successful connection test.

## Cron jobs

```cron
# every 5 minutes: due provider generation jobs and retries
*/5 * * * * cd /ABS/PATH/ai-content-writing-platform && /usr/bin/php scripts/cron/process-jobs.php >> storage/logs/cron-jobs.log 2>&1
# daily 03:10: retention pruning
10 3 * * * cd /ABS/PATH/ai-content-writing-platform && /usr/bin/php scripts/cron/prune.php >> storage/logs/cron-prune.log 2>&1
# weekly DB backup (Sunday 02:20)
20 2 * * 0 cd /ABS/PATH/ai-content-writing-platform && bash scripts/backup/mysql-backup.sh
```

Local-template jobs run inline during the web request; the cron worker mainly processes
configured-provider jobs and exponential backoff retries.

## Tests (zero-dependency CLI suite)

```bash
# create a scratch database and user, then:
cp tests/config.test.example.php tests/config.test.php   # edit credentials
php tests/run.php
```

The suite covers credit quota enforcement, failed-job non-charging, retry recovery, version
history preservation/restore, approval-before-publish enforcement, encryption/masking and
audit redaction, cross-tenant IDOR denial, schema typing, and password policy. Results are
recorded in `tests/RESULTS.md`.

`php -l` should be clean over every PHP file; helper scans:

```bash
php tests/_scan_placeholders.php     # repeated named PDO placeholders (emulated prepares are off)
php tests/_scan_static_calls.php     # undefined static methods/constants
```

## Directory map

```
app/
  bootstrap.php            # constants, autoloader, config, error policy
  Services/                # Db, Auth, Csrf, Quota, Jobs, Provider, Markdown, Export, ...
  Models/                  # repositories (pure data access)
  Controllers/             # public/, app/, admin/, Api/
  Middleware/              # auth, guest, admin, permission
  Views/                   # layouts, partials, public/app/admin templates
config/                    # example template + gitignored local file
database/
  schema.sql               # 33 InnoDB/utf8mb4 tables, indexes, FKs
  migrations/              # forward-applied .sql files tracked in `migrations`
  seeds/                   # roles/permissions/plans + optional fictional demo data
public/                    # document root: index.php, assets/, robots/sitemap
routes/                    # web.php + api.php
scripts/                   # migrate.php, cron/, backup/
install/                   # one-time wizard (self-locks via storage/installed.lock)
tests/                     # CLI suite + scans + RESULTS.md
docs/                      # scope, ERD/data dictionary, roles, phases, threat model, API, runbook, roadmap
```

## Hosting notes (cPanel / shared PHP)

- Point the domain document root at `public/`; the parent folder must stay above web root.
- Ensure `storage/` and `config/` are not downloadable (Apache `FilesMatch` rules and
  `.htaccess` deny rules already protect SQL/log/lock/sh files; verify on the host).
- PHP version ≥ 8.1; extensions listed above enabled; MySQL/MariaDB user restricted to
  the application database.
- HTTPS everywhere; the session cookie flags adapt to HTTPS automatically.
- Cron entries as above; disable any "PHP execution" for `storage/` and `database/`.

## Honest limitations (MVP boundaries)

- Payments are an MVP ledger: plan changes record manual/pending transactions; no payment
  gateway tokens, receipts or webhooks are faked.
- The local template provider is an offline skeleton generator, **not** an AI model; the
  UI and output label it as such. Configure an OpenAI-compatible endpoint for real generation.
- Mail defaults to the file log until SMTP/mail transport is wired.
- Public marketing legal pages are owner-review placeholders until counsel approves copy.

See `docs/07-runbook.md` for operations, `docs/08-roadmap.md` for prioritized follow-up work,
and `docs/09-release-checklist.md` before production use.

## Demo & pricing

Static demo: https://shubhamgautambagde.github.io/ai-content-writing-platform/demo/ (full PHP + MySQL app needs its own hosting).
Plan pricing is in INR: Free ₹0, Starter ₹999/month, Professional ₹2,499/month, Agency ₹4,999/month.
