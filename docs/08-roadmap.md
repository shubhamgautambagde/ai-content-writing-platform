# 08 — Product Roadmap (prioritized backlog)

Ordered by user value vs. implementation risk. Items marked **MVP-done** already exist;
this list records what follows the current release. Sizes: S ≈ ≤1 day, M ≈ 2–5 days, L ≈ 1–2 weeks.

## P0 — Production readiness (must complete before paid usage)

| # | Item | Size | Notes / acceptance |
|---|---|---|---|
| P0-1 | Real payment gateway connector (e.g. Stripe Checkout) with webhook signature verification | L | Replaces manual `payment_transactions` rows; idempotent webhooks; never charge on unverified callbacks; see `webhook_events` schema already reserved. |
| P0-2 | SMTP/mail transport with queue and bounce handling | M | Replace `mail.transport=log`; reset/invitation emails deliver; failures land in mail log, never block requests. |
| P0-3 | Production hardening pass: TLS headers, log rotation, backup encryption, host permission audit | M | Checks map to `docs/07-runbook.md` §5. |
| P0-4 | Owner review of public legal/contact copy and privacy data-processing language | S | Replace placeholder privacy/terms with counsel-approved text; record last reviewed date. |
| P0-5 | Automated UI smoke for role journeys (viewer/writer/editor/admin) on CI | M | Current suite covers services/schema; add browser-scripted happy paths per `01-scope-and-page-map.md`. |

## P1 — Core product depth

| # | Item | Size | Notes |
|---|---|---|---|
| P1-1 | Multi-provider abstraction: Anthropic-compatible and local-LLM (Ollama) adapters | M | Same message contract as `ProviderService::buildMessages`; per-workspace provider choice; keep disabled-by-default safety. |
| P1-2 | Inline rewrite/expand/tone-change actions on selected text (credits charged on success) | M | Reuse `generation_jobs` + quota rules; preserve original version before mutation. |
| P1-3 | Comment threads on document versions (review annotations) | L | Extend `editorial_reviews` with threaded comments; resolve/reopen state; email digest. |
| P1-4 | Document comparison (diff between two versions) | M | Plain-text/Markdown diff; side-by-side viewer; no external JS dependency required. |
| P1-5 | Scheduled publishing and approval reminders | M | Job queue cron scans `published_at`-targeted drafts; notification records already modeled. |
| P1-6 | Export improvements: DOCX/PDF generation, bundle export of a project | M | Server-side conversion library chosen deliberately; keep Markdown/HTML/TXT as zero-dependency baseline. |

## P2 — Collaboration and workspace growth

| # | Item | Size | Notes |
|---|---|---|---|
| P2-1 | Seat management and per-seat plan limits; invite links with expiry and role preselection | M | Extend `workspace_members`; invitations table; self-serve accept flow. |
| P2-2 | Brand voice library sharing across workspaces (curated templates) | S | Global voices with workspace overrides. |
| P2-3 | Brief template gallery and import/export of briefs/voices/presets as JSON | S | Round-trip validation; same rules as seed files. |
| P2-4 | Activity feed per project (events joined from jobs/reviews/versions) | M | Read model on existing audit/job tables; no new write paths. |
| P2-5 | SSO/SAML and OAuth social login; role mapping at first login | L | Keep password login as recovery path; store identity references, never provider secrets. |

## P3 — Platform economics and insight

| # | Item | Size | Notes |
|---|---|---|---|
| P3-1 | Usage analytics dashboard (credits/day, jobs by type, review cycle time, rejection rate) | M | Aggregations over `usage_events`, `generation_jobs`, `editorial_reviews`; cached hourly rollups. |
| P3-2 | Plan comparison and in-app upgrade flow with proration calculation | M | Builds on payment gateway (P0-1); ledger remains source of truth. |
| P3-3 | Team billing admins vs. content members; scoped receipt export (CSV/PDF) | S | Permission `billing.manage` already separated from `billing.view`. |
| P3-4 | AI cost observability: tokens/latency per provider call and per credit cost | M | Extend `generation_jobs.output_payload` with usage metadata when provider returns it. |

## P4 — Platform quality and scale

| # | Item | Size | Notes |
|---|---|---|---|
| P4-1 | Full-text search across briefs/documents (MySQL FULLTEXT → Meilisearch/DB search later) | M | Token-safe queries; workspace scoping mandatory. |
| P4-2 | Rate limits per workspace for API endpoints and concurrent job caps | M | Counter table or Redis; keep DB-only fallback when Redis unavailable. |
| P4-3 | Object storage for uploads (cover images, imports) with signed URLs | L | Local disk adapter now; S3-compatible adapter later; validate MIME and size. |
| P4-4 | Background worker queue beyond cron (Laravel-style daemon optional) — only when job volume justifies it | L | Preserve `job_queue` table contract; do not introduce framework dependency. |
| P4-5 | Accessibility audit (WCAG 2.2 AA) and keyboard interaction pass on editor and review screens | M | Semantic HTML baseline exists; focus order, ARIA, contrast tokens. |

## Non-goals (deliberately excluded for the MVP)

- No rich-text WYSIWYG editor dependency; Markdown-first by design.
- No public marketplace for prompt presets; sharing stays within curated exports.
- No on-device model inference in the web app; local path remains deterministic templates.
- No automated autopublishing: human approval remains mandatory before `published`.

## Maintenance backlog

- Dependency-less PHP version upgrades tracked against the supported PHP branch policy.
- Periodic seed/data clean-up scripts for local demo data.
- Periodic review of CSP allow-list, allowed provider hosts, and secret-redaction keywords.
