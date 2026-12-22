<div align="center">

# ✍️ AI Content Writing Platform

### Brief it. Draft it. Publish it — together.

A self-hosted, team-oriented content writing workspace — project briefs, reusable
prompt presets, brand-voice profiles, a Markdown editor with version history, a
review/approval workflow, credit-based billing, and an optional OpenAI-compatible
provider connector. Plain PHP + MySQL, no framework, no build step.

[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![MySQL 8 / MariaDB](https://img.shields.io/badge/MySQL-8%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Live Demo](https://img.shields.io/badge/Live%20Demo-Try%20it%20now-2ea44f)](https://shubhamgautambagde.github.io/ai-content-writing-platform/demo/)
[![No framework](https://img.shields.io/badge/Framework-None%20%C2%B7%20Vanilla%20JS-f7df1e)](#-tech-stack)

</div>

---

## 🚀 Live Demo

### 👉 [**Try the interactive demo**](https://shubhamgautambagde.github.io/ai-content-writing-platform/demo/)

A working interactive demo — try the tools in your browser: write a brief, generate
a template draft, edit it in the Markdown editor, save versions, move it through
draft → review → approved → published, and export it as a `.md` file. No sign-up,
nothing to install.

> The demo is a static page (`demo/index.html`) that runs entirely in your browser.
> The full PHP + MySQL application runs on your own hosting — see [Installation](#-installation).

---

## ✨ Features

### 📝 Briefs, voices & presets
- Projects with structured briefs: audience, tone, format, keywords, key points, sources
- Brand-voice profiles and reusable prompt presets (system presets included, e.g. outline, nurture email, social rewrite)

### ⌨️ Markdown editor
- Live word count and autosave through a JSON API
- Version history with restore — every save is preserved
- Export to Markdown, HTML, or plain text

### 🔄 Editorial workflow
- `draft → in_review → changes_requested / approved → published`, plus archive
- Publishing requires prior approval — enforced server-side and covered by tests

### 🤖 Generation jobs
- Local offline template assistant, clearly labeled as a non-AI skeleton generator
- Optional OpenAI-compatible cURL connector with connection test, key masking, and a safe disabled state

### 💳 Credit billing
- Atomic credit charging inside a transaction: outline 1, draft 2, rewrite 1
- **Failed jobs charge nothing**; plans and a usage ledger track every credit

### 👥 Workspaces, roles & admin
- Multi-workspace tenancy — every record is workspace-scoped; cross-workspace lookups return nothing (IDOR guard, covered by tests)
- Five roles (`super_admin`, `workspace_admin`, `editor`, `writer`, `viewer`) with a permission matrix
- Admin console: users, workspaces, plans, audit log, platform jobs, global settings, system status
- Public site included: home, features, pricing, FAQ, contact, privacy, terms

---

## 🛠 Tech Stack

| Layer | Technology |
|---|---|
| Backend | Plain PHP 8.1+ (production target 8.3), no framework, no Composer |
| Database | MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4`, PDO prepared statements |
| Frontend | Server-rendered HTML, native CSS, vanilla ES6 JavaScript |
| Provider | Local template generator + optional OpenAI-compatible connector (cURL) |
| Jobs | Cron worker for provider jobs/retries, retention pruning, weekly DB backup |
| Hosting | Apache `mod_rewrite` or Nginx; cPanel/shared-hosting friendly |

---

## 💰 Pricing

Default plan catalogue, priced in ₹ and editable any time in **Admin → Plans**:

|  | **Free** | **Starter** | **Professional** ⭐ Most popular | **Agency** |
|---|---|---|---|---|
| Price | **₹0** / month | **₹999** / month | **₹2,499** / month | **₹4,999** / month |
| Generation credits | 10 / month | 60 / month | 250 / month | 800 / month |
| Includes | Markdown editor, version history, local template generator | All editor features, brand voices, email support | Review workflow, AI provider connection, priority support | Multiple seats, white-label exports*, dedicated support |

\* Plan feature lists are owner-editable catalogue defaults; confirm each feature is
enabled in your deployment before selling a tier.

---

## 📦 Installation

### Requirements
- PHP **8.1+** (production target 8.3+; code avoids 8.2/8.3-only syntax), extensions:
  `pdo_mysql`, `curl`, `openssl`, `mbstring`, `json`, `fileinfo`, `gd` (optional), `session`
- MySQL 8.0+ or MariaDB 10.6+ with InnoDB and `utf8mb4`
- Apache `mod_rewrite` (or Nginx rewrite; see runbook) — or the built-in PHP server for local development
- No Composer, Node.js, or package build step

### Quick start (web installer)
1. Copy the tree to the web root; make `storage/logs` and `storage/private` writable.
2. Create an empty database and a dedicated database user.
3. Open `/install/` in a browser (point the vhost document root at `public/`). The wizard checks PHP/extensions, tests the DB connection, imports `database/schema.sql`, seeds roles/permissions/plans, writes `config/config.local.php` with a generated 32-byte secret, creates the first super-admin and free workspace, then writes `storage/installed.lock` and locks itself.
4. Remove or block the `install/` directory after setup.

### Local development
```bash
php -S 127.0.0.1:8099 -t public public/dev-server.php
# then visit http://127.0.0.1:8099/
```
`dev-server.php` serves static assets and routes everything else through
`public/index.php`; it is development-only.

### CLI installation (shared hosts without browser wizard access)
```bash
# 1. schema + seeds
mysql -u USER -p DBNAME < database/schema.sql
mysql -u USER -p DBNAME < database/seeds/seed_roles_permissions.sql

# 2. configuration
cp config/config.example.php config/config.local.php
# fill db.* and set security.secret_key:
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"

# 3. migrate forward
php scripts/migrate.php

# 4. create the first admin via /register (password >= 12 chars, letter + digit),
#    then promote its users.global_role to 'super_admin'.
```

Demo seed (fictional data only; never production):
```bash
mysql -u USER -p DBNAME < database/seeds/seed_demo.sql
# demo accounts: admin@ / editor@ / writer@ / viewer@example.com — Password12345!
```

### Configuration
All live values live in `config/config.local.php` (gitignored);
`config/config.example.php` documents every key:

- `db.*` — connection (host/port/name/user/pass/charset)
- `security.secret_key` — base64 of 32 random bytes; AES-256-GCM provider-key encryption
- `security.password_min_len`, `security.login_max_attempts`, `security.login_window_min`, `security.reset_token_ttl_min`
- `mail.transport` — `log` (writes `storage/logs/mail.log`) until real SMTP/mail transport is configured
- `provider.*` — defaults disabled; enable only from Settings → Provider after a successful connection test

### Cron jobs
```cron
# every 5 minutes: due provider generation jobs and retries
*/5 * * * * cd /ABS/PATH/ai-content-writing-platform && /usr/bin/php scripts/cron/process-jobs.php >> storage/logs/cron-jobs.log 2>&1
# daily 03:10: retention pruning
10 3 * * * cd /ABS/PATH/ai-content-writing-platform && /usr/bin/php scripts/cron/prune.php >> storage/logs/cron-prune.log 2>&1
# weekly DB backup (Sunday 02:20)
20 2 * * 0 cd /ABS/PATH/ai-content-writing-platform && bash scripts/backup/mysql-backup.sh
```
Local-template jobs run inline during the web request; the cron worker mainly
processes configured-provider jobs and exponential-backoff retries.

### Hosting notes (cPanel / shared PHP)
- Point the domain document root at `public/`; the parent folder must stay above web root
- Ensure `storage/` and `config/` are not downloadable (`.htaccess` deny rules included; verify on the host)
- HTTPS everywhere; session cookie flags adapt to HTTPS automatically
- Disable PHP execution for `storage/` and `database/`

---

## 🧪 Demo vs. Full App — Honest Limits

- **The local generator is not AI.** The template provider is an offline skeleton
  generator, and the UI and output label it as such. Configure an OpenAI-compatible
  endpoint (Settings → Provider) for real AI generation.
- **Payments are an MVP ledger.** Plan changes record manual/pending transactions;
  no payment gateway, tokens, receipts, or webhooks are faked. Integrate an
  authorized gateway before charging users.
- **Mail defaults to the file log** (`storage/logs/mail.log`) until SMTP/mail
  transport is wired — password resets will not reach real inboxes before that.
- Public marketing legal pages are owner-review placeholders until counsel approves copy.
- The browser demo simulates credits and workflow locally; nothing is saved server-side.

---

## 📁 Project Structure

```
ai-content-writing-platform/
├── app/
│   ├── bootstrap.php        # constants, autoloader, config, error policy
│   ├── Services/            # Db, Auth, Csrf, Quota, Jobs, Provider, Markdown, Export…
│   ├── Models/              # repositories (pure data access)
│   ├── Controllers/         # public/, app/, admin/, Api/
│   ├── Middleware/          # auth, guest, admin, permission
│   └── Views/               # layouts, partials, public/app/admin templates
├── config/                  # example template + gitignored local file
├── database/
│   ├── schema.sql           # 33 InnoDB/utf8mb4 tables, indexes, FKs
│   ├── migrations/          # forward-applied .sql files tracked in `migrations`
│   └── seeds/               # roles/permissions/plans + optional fictional demo data
├── public/                  # document root: index.php, assets/, robots/sitemap
├── routes/                  # web.php + api.php
├── scripts/                 # migrate.php, cron/, backup/
├── demo/index.html          # interactive static demo (GitHub Pages)
├── install/                 # one-time wizard (self-locks via storage/installed.lock)
├── tests/                   # CLI suite + scans + RESULTS.md
└── docs/                    # scope, data dictionary, roles, threat model, API, runbook, roadmap
```

Run the zero-dependency test suite with `php tests/run.php` (copy
`tests/config.test.example.php` to `tests/config.test.php` first). It covers credit
quota enforcement, failed-job non-charging, retry recovery, version restore,
approval-before-publish, encryption/masking, cross-tenant IDOR denial, and password
policy. Results: `tests/RESULTS.md`.

---

## 🔐 Security Notes

- PDO prepared statements everywhere; emulated prepares off
- CSRF tokens on unsafe methods; session regeneration with idle/absolute expiry
- Bcrypt password policy (≥12 chars, letter + digit); login throttling
- AES-256-GCM encrypted provider keys; audit-log redaction of secrets
- SSRF guards on outbound provider URLs; CSP and security headers
- Workspace-scoped queries on every record (IDOR guard, test-covered)

---

## 🗺️ Owner Setup Checklist & Roadmap

Before charging real users, the owner still needs to:

- [ ] Connect an OpenAI-compatible provider and pass the connection test (Settings → Provider)
- [ ] Integrate a payment gateway behind the existing plans/ledger
- [ ] Configure SMTP/mail transport (replace the `log` transport)
- [ ] Remove/block `install/`, delete demo seed accounts, replace legal-page placeholder copy
- [ ] Schedule cron jobs (process-jobs, prune, weekly backup) and verify `storage/`/`config/` are not downloadable

Operations: `docs/07-runbook.md` · Roadmap: `docs/08-roadmap.md` · Release
checklist: `docs/09-release-checklist.md` · Threat model: `docs/05-threat-model.md`

---

<div align="center">

**Built by Shubham Bagde** · [Live Demo](https://shubhamgautambagde.github.io/ai-content-writing-platform/demo/) · [Source](https://github.com/shubhamgautambagde/ai-content-writing-platform)

</div>
