# 04 — Implementation Phases and Acceptance Mapping

Mirrors brief §11. Each phase lists concrete deliverables in this repository and the exit criterion.

## Phase 1 — Discovery (this document set)
- Deliverables: `docs/01` scope/page map, `docs/02` data dictionary, `docs/03` role matrix, `docs/04` phases,
  `docs/05` threat model, `docs/06` routes, assumptions table in `docs/01`.
- Exit: every mandatory module mapped to pages, tables and permissions; no unresolved contradiction with the stack.

## Phase 2 — Foundation
- Deliverables: front controller + router (`public/index.php`, `routes/`), bootstrap (`app/bootstrap.php`),
  PDO singleton, config templates, `database/schema.sql` + migrations + seeds, session/CSRF services, auth
  controllers, RBAC middleware, installer (`install/`).
- Exit: clean install wizard runs; admin account created; login/logout/password reset work; protected routes
  reject anonymous and cross-tenant access in automated tests.

## Phase 3 — Interface
- Deliverables: CSS design system (`public/assets/css/app.css`), public layout/pages, app shell, admin shell,
  reusable form/table/pagination/flash partials, responsive breakpoints 375 / 768 / 1440.
- Exit: every route renders its layout; empty/error/403/404 states present; keyboard focus and labels pass a
  manual accessibility pass recorded in `tests/UI-MANUAL-CHECKLIST.md`.

## Phase 4 — Core product
- Deliverables: controllers/services/models for projects, briefs, brand voices, presets, documents, versions,
  jobs, reviews; Markdown editor screen; state machine service; export service; end-to-end happy path scripted in
  `tests/AcceptanceWorkflowTest.php`.
- Exit: brief → outline → draft → revise → submit → approve → publish flow persists correctly; publishing
  without approval is rejected; failed jobs can be retried; versions restore correctly.

## Phase 5 — Integrations and jobs
- Deliverables: `ProviderService` with OpenAI-compatible adapter (cURL, timeout, 429 handling), connection test
  endpoint, masked secret storage, disabled-state UI, local template provider, `job_queue` processing CLI
  (`scripts/cron/process-jobs.php`), retry/backoff, idempotency on job processing.
- Exit: with no key configured the UI shows "not connected" and local generation still works; with a key the
  request matches official API contract shape; failed provider jobs retry and never charge credits on failure.

## Phase 6 — Commercial operations
- Deliverables: plan CRUD (admin), subscriptions, credit balance, atomic quota charging, `usage_events`, billing
  page, plan comparison from DB; payment gateway settings with explicit disabled state; webhook verification
  scaffolding for future gateway.
- Exit: over-quota generation rejected with 402/403 JSON; credit events reconcile with balance; no fake payment
  success possible when no gateway configured.

## Phase 7 — Quality
- Deliverables: `tests/` PHP CLI suite, `php -l` over all files, SQL loaded on test MySQL, security test cases
  (CSRF, XSS escaping, SQLi via prepared statements, IDOR cross-tenant), responsive manual checklist, bug fixes.
- Exit: test report (`tests/RESULTS.md`) lists pass/fail/skipped with commands and outputs; known failures fixed
  or documented as limitations.

## Phase 8 — Release
- Deliverables: `README.md`, `docs/06-runbook.md` (install, cron, backup/restore, cPanel notes), `.htaccess`,
  security headers, `storage/` protection, release checklist `docs/08-release-checklist.md`, source tag/archive.
- Exit: a fresh host can follow README to a running instance; backup and restore exercised on a copy of the test DB.

## Phase 9 — Future backlog
- Deliverable: `docs/07-roadmap.md` prioritized by value/effort/security.
- Rule: any upgrade must remain on the permitted stack unless the owner explicitly approves another runtime.

## Acceptance-case traceability (brief §12)

| Mandatory case | Covered by |
|---|---|
| Generation limited to plan credits | `QuotaService::charge()` atomic UPDATE; `tests/QuotaTest.php`; UI credit meter |
| Recover failed jobs | job `retrying` state, `scripts/cron/process-jobs.php`, manual retry button; `tests/JobRetryTest.php` |
| Preserve draft history | `document_versions` row per save; restore endpoint; `tests/VersionHistoryTest.php` |
| Approval required before publish | `DocumentStateService` transition guard; `tests/PublishGuardTest.php` |
| Provider secrets never exposed | encrypted secret setting, masked on read, absent from payloads/logs; `tests/SecretExposureTest.php` |
