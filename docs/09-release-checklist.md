# 09 — Release Checklist

Work top to bottom. Sign-off columns are for the release owner; an item marked **Blocked**
must be resolved or explicitly accepted in writing before production traffic.

## A. Code and syntax

- [ ] `php -l` clean for every `.php` file (no errors/warnings reported).
  ```bash
  find . -name '*.php' -not -path './vendor/*' -exec php -l {} \; | grep -v 'No syntax errors'
  ```
- [ ] Helper scans clean: `php tests/_scan_placeholders.php`, `php tests/_scan_static_calls.php`.
- [ ] No framework/package/vendor directory introduced; stack remains plain PHP + vanilla JS/CSS.
- [ ] No `display_errors`/stack trace path reachable in production (`app.debug=false`).
- [ ] No debug `var_dump`, `print_r`, `console.log`, or temporary test routes left in `app/`/`public/`.

## B. Tests

- [ ] Scratch database prepared; `tests/config.test.php` present and gitignored.
- [ ] `php tests/run.php` reports **0 failed**; counts recorded in `tests/RESULTS.md`.
- [ ] Brief §12 mandatory cases mapped:
  - [ ] Quota rejection over balance; failed jobs charge zero credits.
  - [ ] Failed provider job retry/reset behavior.
  - [ ] Draft version history preserved; restore creates a new version and keeps history.
  - [ ] Publish rejected without prior approval.
  - [ ] Provider secret masked/redacted in UI and audit logs; ciphertext never equals plaintext.
  - [ ] Cross-workspace (IDOR) lookup denied.
  - [ ] CSRF present on unsafe forms; Markdown output escapes raw HTML; queries use prepared statements.

## C. Database

- [ ] Fresh install imports `schema.sql` without errors on target MySQL/MariaDB version.
- [ ] `seed_roles_permissions.sql` applied; roles/permissions/plans/presets present.
- [ ] `php scripts/migrate.php` idempotent on rerun (no duplicate errors).
- [ ] Demo seed only loaded in non-production; demo accounts rotated/removed before launch.
- [ ] Storage engine InnoDB; charset/collation `utf8mb4`; FKs enabled (`foreign_key_checks=1`).
- [ ] Backup command tested end-to-end; one restore verified on scratch data.

## D. Configuration and secrets

- [ ] `config/config.local.php` exists, is gitignored, and is not shipped in the ZIP source.
- [ ] `security.secret_key` = base64 of 32 bytes; different value per environment.
- [ ] DB user scoped to application database; strong password; no `SUPER`/`GRANT` privileges.
- [ ] `mail.transport` not left on `log` for customer-facing transactional mail unless documented.
- [ ] Provider disabled until a real connection test succeeds; keys stored only encrypted.
- [ ] Session/cookie flags verified over HTTPS (HttpOnly, SameSite=Lax, Secure when TLS).

## E. Web smoke (browser or HTTP client)

- [ ] Public: `/`, `/features`, `/pricing`, `/faq`, `/contact`, `/login`, `/register`, `/privacy`, `/terms` return 200 with unique titles/OG tags.
- [ ] Contact form persists a row to `contact_messages` and shows success feedback.
- [ ] Login succeeds for admin/editor/writer/viewer with correct menus; wrong password shows error and throttles after the configured limit.
- [ ] Dashboard, briefs, presets, brand voices, documents, reviews, jobs, billing, notifications, settings pages render without 500s.
- [ ] Editor autosave saves a new version; word count updates; Markdown preview escapes injected HTML.
- [ ] Generate outline (1 credit) and draft (2 credits) on local provider; balance and `usage_events` match; failed/blocked job charges 0.
- [ ] Review flow: submit → approve → publish succeeds; publish from draft/review rejected with clear message; request-changes path returns the document to edit.
- [ ] Version list, version view, and restore produce a new version without erasing history.
- [ ] Export MD/HTML/TXT returns valid content for a published document.
- [ ] Admin: users, workspaces, plans, audit, jobs, settings, system pages render; admin never sees raw document bodies.
- [ ] Cross-account/role check: viewer cannot open edit/review/publish actions; writer cannot manage presets/voices outside permissions.

## F. Security headers and access control

- [ ] CSP response present; `script-src 'self'`; no inline application scripts.
- [ ] `X-Content-Type-Options`, `X-Frame-Options: DENY`, `Referrer-Policy` sent.
- [ ] Direct access to `app/`, `config/`, `database/`, `storage/`, `tests/`, `install/` blocked from web root.
- [ ] After wizard success: `storage/installed.lock` present; wizard rerun blocked; `install/` removed or denied at the host.
- [ ] Outbound provider requests enforce HTTPS, private-IP rejection, and timeout; invalid URLs fail closed.
- [ ] Password reset tokens hashed, single-use, expired after TTL; login throttling active.
- [ ] Audit log contains no secret values after create/update/provider actions.

## G. Operations

- [ ] Cron entries installed: `process-jobs.php`, `prune.php`, backup script; logs written under `storage/logs/`.
- [ ] Log rotation configured for `storage/logs/*`; backups land under `storage/private/backups/` with retention policy.
- [ ] Error monitoring or `application.log` watch defined; generic 500 page shows no internals.
- [ ] Clock/timezone policy documented (app writes UTC; UI renders in user timezone).

## H. Documentation and delivery

- [ ] README reflects actual install steps and current credentials/placeholders.
- [ ] Runbook covers backup/restore, rotation, retention, and common incidents.
- [ ] Roadmap records known MVP boundaries (payments, local provider, mail transport, legal copy).
- [ ] Final ZIP contains source, `docs/`, `tests/`, seeds and scripts; excludes `config.local.php`,
      `storage/logs/*`, `storage/private/*`, test DB config, and stray build artifacts.
- [ ] Release notes list: implemented features, verified test results, known limitations, and rollback steps.

## Sign-off

| Role | Name | Date | Notes |
|---|---|---|---|
| Developer | | | |
| Security review | | | |
| Release owner | | | |
