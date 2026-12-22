# 07 — Operations Runbook

Audience: the operator deploying and running the platform. Security rationale lives in
`05-threat-model.md`; this document covers day-2 operations.

## 1. Configuration reality map

| Value | Source | Notes |
|---|---|---|
| DB credentials, app name, debug flag | `config/config.local.php` | Gitignored; created by the wizard or copied from `config.example.php`. |
| Provider API key | `settings.provider_api_key` (workspace scope) | AES-256-GCM encrypted at rest; UI shows a masked value only. |
| Encryption master key | `security.secret_key` (config) | Base64 of 32 bytes. Rotating it invalidates stored provider keys; re-enter keys after rotation. |
| Mail transport | `mail.transport` | `log` writes `storage/logs/mail.log`; switch to `mail`/SMTP only after verifying the host. |
| Debug mode | `app.debug` | **MUST be `false` in production**: stack traces are suppressed and generic 500 pages shown. |

## 2. Database operations

### Schema and migrations

- Baseline: `database/schema.sql` (idempotent `CREATE TABLE IF NOT EXISTS`).
- Forward migrations: drop files into `database/migrations/NNN_description.sql`; run
  `php scripts/migrate.php`. The `migrations` table records applied files; skipped on rerun.
- Never hand-edit table structure outside a new migration file.

### Backup

`scripts/backup/mysql-backup.sh` writes gzipped dumps to `storage/private/backups/` and
keeps the last 14 daily files. Schedule it weekly (or nightly for production):

```cron
20 2 * * 0 cd /ABS/PATH/ai-content-writing-platform && bash scripts/backup/mysql-backup.sh >> storage/logs/backup.log 2>&1
```

`MYSQL_PWD` or a limited CLI user should supply the password; the app user only needs
DML on the application database, not `SUPER` or `GRANT` rights.

### Restore

```bash
gunzip < storage/private/backups/db-YYYYMMDD-HHMMSS.sql.gz | mysql -u USER -p DBNAME
```

Verify row counts for `users`, `workspaces`, `documents`, `generation_jobs`, then log in
with a known admin account. Keep one-off restores off the live database until validated on
a scratch copy.

### Retention (cron `scripts/cron/prune.php`)

- Revoked `auth_sessions` older than 90 days are deleted.
- Failed `login_attempts` older than 30 days are deleted.
- `generation_jobs` stuck `retrying` for more than 7 days are marked `failed`.
- Editorial content itself is retained; only audit/system noise ages out. Adjust the
  intervals deliberately and document the change.

## 3. Background jobs

- `scripts/cron/process-jobs.php` — processes up to 5 due provider jobs per run; local
  template jobs execute inline and do not depend on cron.
- Failed provider jobs retry with 30 s × attempts backoff, up to 3 attempts, then `failed`.
  Admins can retry a failed job from Admin → Platform Jobs; admin retries reset the attempt
  counter and do not charge credits until the job succeeds.
- Watch `storage/logs/cron-jobs.log`; repeated `provider_unauthorized` means the stored key
  changed or was revoked — re-enter it in Settings → Provider. `provider_rate_limited`
  indicates upstream throttling; reduce concurrency/retries before extending quotas.

## 4. Logging

| Log | Contents | Rotation |
|---|---|---|
| `storage/logs/application.log` | Exceptions and audit write failures | Logrotate by file size/weekly. |
| `storage/logs/php-error.log` | PHP errors/warnings (debug off: errors logged, never printed) | Logrotate. |
| `storage/logs/mail.log` | Outbound mail while `mail.transport=log` | Logrotate; do not retain message bodies beyond policy. |
| `storage/logs/cron-jobs.log`, `cron-prune.log`, `backup.log` | CLI activity | Logrotate. |
| MySQL `audit_logs` table | Security and business actions; secret values redacted at write time | Retained per threat model; export periodically for compliance. |

Audit entries never store provider keys, passwords or reset tokens; the redactor scans
keys for `password`, `api_key`, `token`, `secret`, `password_hash` (case-insensitive).

## 5. Production hardening checklist

1. `app.debug = false`; PHP `display_errors = Off` in the web SAPI.
2. HTTPS only; HSTS header when behind TLS termination; HTTP→HTTPS redirect at the proxy.
3. Document root = `public/`; `app/`, `config/`, `database/`, `storage/`, `tests/` and
   `install/` are outside the web root or denied by server rules.
4. Database user scoped to the application database; strong password; no remote root login.
5. File permissions: code readable by the web user, writable only for `storage/`
   (`0775` directories, `0660` files where the web group owns them).
6. Session cookie: HttpOnly + SameSite=Lax (set by `Session`), Secure flag automatically
   when `Http::isHttps()` reports HTTPS.
7. CSP `default-src 'self'; script-src 'self'`; no inline application scripts; add
   nonce/allow-list only for explicitly reviewed third-party embeds.
8. Outbound provider calls: HTTPS only, private/loopback IPs rejected, 8 s timeout,
   configured allow-list behavior in `OpenAiCompatibleProvider`.
9. Remove the `install/` directory after the first setup; `storage/installed.lock`
   additionally refuses wizard reruns.
10. Backups encrypted at rest where `storage/private/` resides; restrict its filesystem
    permissions; database dumps contain encrypted provider keys only.
11. Automated vulnerability hygiene: PHP/OS security updates; least-privilege cron user.

## 6. Common operations

| Situation | Action |
|---|---|
| Locked out as admin | Restore a DB backup; or on a trusted shell insert a verified bcrypt hash for an existing super-admin row. |
| Provider key rotated upstream | Settings → Provider: paste the new key, run Test connection, save; old key is overwritten (never returned to the browser). |
| Suspected abuse spike | Review `login_attempts`, `audit_logs`; suspend the user in Admin → Users; rotate `security.secret_key` only after re-entering provider keys. |
| Quota complaints | Adjust plan `monthly_credits` in Admin → Plans; usage ledger (`usage_events`) explains every credit change. |
| Failed migration | Revert from backup; fix the `.sql` file; rerun `php scripts/migrate.php`; never delete history rows from `migrations`. |
| Disk growth | Prune expired jobs/sessions, archive old logs, rotate `storage/private/backups/`. |

## 7. Release verification pointer

Run through `docs/09-release-checklist.md` before marking a deployment production-ready;
the CLI suite and web smoke steps there map directly to this runbook.
