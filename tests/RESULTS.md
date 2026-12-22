# Test Results — AI Content Writing Platform

## Environment

- Runtime observed during verification: Ubuntu 22.04, PHP **8.1.2 CLI** (application code keeps
  to PHP 8.1-compatible syntax; production target is PHP 8.3+), MariaDB **10.6.23**.
- Scratch database `cw_test`, dedicated least-privilege user; `database/schema.sql` +
  `database/seeds/seed_roles_permissions.sql` loaded before the run.
- No Composer/packages; tests use the production autoloader and service classes directly.

## Commands

```bash
# 1. Syntax check every PHP file
find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;
# result: No syntax errors on all files

# 2. Static helper scans
php tests/_scan_placeholders.php     # repeated named PDO placeholders (emulated prepares off)
php tests/_scan_static_calls.php    # undefined static methods/constants
# result: clean

# 3. Integration/service suite
cp tests/config.test.example.php tests/config.test.php   # scratch DB credentials
php tests/run.php
```

## Suite result

**20 passed, 0 failed, 0 skipped** on the final run.

| File | Cases | Coverage |
|---|---:|---|
| `QuotaTest.php` | 3 | Atomic credit charge decrements balance and writes `usage_events`; over-quota rejected with zero balance movement and no ledger row; failed job charges 0 credits. |
| `JobTest.php` | 3 | Local outline job succeeds and charges 1; local draft job writes the document body and charges 2; exhausted failed job retries (admin force reset) and succeeds. |
| `WorkflowTest.php` | 3 | Submit → approve → publish happy path stamps timestamps/actors; publish rejected from `draft` and `in_review`; request-changes and archive transitions valid. |
| `VersionTest.php` | 2 | Versions append without mutating history; restore copies a snapshot into a new version while v1/v2 bodies remain intact. |
| `SecurityTest.php` | 4 | AES-256-GCM round-trip + masking hides the middle of secrets; Markdown escapes raw HTML (`<script>` becomes entities); password policy rejects short/no-digit values and accepts strong ones; audit log redacts `api_key` values. |
| `RbacTest.php` | 2 | Super-admin covers every seeded permission; document lookup from another workspace returns `null` (IDOR guard). |
| `SchemaTest.php` | 3 | Required 23 core tables exist; money/credit columns use `decimal`/`int`; document status vocabulary matches the state machine. |

## Mapping to the brief's mandatory cases (§12)

| Mandatory case | Where verified |
|---|---|
| Quota/credit limits enforced; over-quota rejected | `QuotaTest::testOverQuotaChargeIsRejectedWithoutMovement` |
| Failed jobs consume no credits | `QuotaTest::testFailedJobChargesNothing`, `JobTest::testFailedJobCanBeRetriedAndRunsAgain` |
| Failed-job retry/recovery | `JobTest::testFailedJobCanBeRetriedAndRunsAgain`; cron entry `scripts/cron/process-jobs.php` |
| Version history preserved; restore safe | `VersionTest::testVersionsAreAppendedAndHistoricalBodiesPreserved`, `testRestoreCreatesNewVersionWithoutErasingHistory` |
| Approval required before publish | `WorkflowTest::testPublishIsRejectedBeforeApproval`, state service tests |
| Provider secret never exposed (masking, redaction) | `SecurityTest::testEncryptionRoundTripAndMaskingNeverExposesPlaintext`, `testAuditLogRedactsSecrets` |
| Cross-tenant access denied | `RbacTest::testDocumentLookupIsScopedToWorkspace` |
| CSRF / XSS / SQL-injection sanity | `SecurityTest::testMarkdownEscapesRawHtml`; PDO prepared statements used throughout repositories/services; CSRF verified on all unsafe methods (`Csrf::verifyOrAbort`) |
| Schema loads on MySQL/MariaDB | `SchemaTest` + live import into MariaDB 10.6 |

## Manual web smoke performed (built-in server, demo seed)

- Public pages `/`, `/features`, `/pricing`, `/faq`, `/contact`, `/login`, `/register`,
  `/privacy`, `/terms`, `/assets/css/app.css` → HTTP 200, no error page.
- Login as `admin@example.com` → 302 to dashboard; app pages (dashboard, projects, briefs,
  presets, brand voices, documents, reviews, jobs, billing, notifications, settings ×3) → 200.
- Admin console (dashboard, users, workspaces, plans, audit, jobs, settings, system) → 200;
  admin views render metadata only, never raw `body_md`.
- JSON API: outline generation (`local_template`, 1 credit) and draft generation (2 credits)
  return `ok:true` with labeled local-template content; document autosave returns a new
  `version_no` and word count.
- HTTP actions: approve → publish; submit → request-changes; contact message persisted to
  `contact_messages`; export MD/HTML return 200.
- Security behavior observed: rejected cross-token POSTs return 403 and write
  `security.csrf_rejected` audit rows; sessions use HttpOnly cookies.

## Verified vs. not tested / blocked

**Verified:** service and schema behavior above; routing, views and core HTTP flows on the
built-in server; prepared statements; encryption/masking; state machine; tenancy scoping;
seed/schema import; syntax and static scans.

**Not executed in this environment (documented limitations):**

1. Real external LLM provider calls — `openai_compatible` connector code exists with SSRF
   guards, timeout, masked storage and connection test, but no upstream key was available;
   unconfigured state safely falls back to the disabled/local-template path.
2. Real payment gateway transactions — billing MVP records manual/pending ledger rows; no
   Stripe/PayPal tokenization was exercised by design (never faked).
3. Multi-browser visual/accessibility matrix (keyboard, screen readers, mobile breakpoints) —
   CSS is mobile-first but needs the P0-5/P4-5 QA passes in the roadmap.
4. Load/concurrency benchmarks and production TLS vhost; runbook documents the hardening steps.
5. PHP 8.3-specific runtime behavior — observed on 8.1; code avoids newer-only syntax, but the
   production target should re-run this suite on PHP 8.3 before launch.

**Blocked:** none for the delivered MVP scope; the items above are follow-up requirements,
not defects in implemented modules.
