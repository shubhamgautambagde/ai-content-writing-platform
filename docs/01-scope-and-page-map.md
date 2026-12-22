# 01 — Product Scope, Journeys and Page Map

## 1. Product scope (MVP)

**Product:** AI Content Writing Platform — a workspace where marketing teams, bloggers and agencies draft,
edit, version and approve source-aware marketing content.

**Core user journey (mandatory end-to-end flow):**

1. Writer creates a **content project** and a **brief** (audience, tone, format, keywords, key points, sources).
2. Writer picks a **brand voice profile** and/or a **prompt preset**.
3. Writer requests generation of an **outline**, then a **draft** (a `generation_jobs` record tracks the run).
4. Writer revises the Markdown document; every save creates a `document_versions` row.
5. Writer **submits for review**; an editor/approver reviews comments, then **approves** (or requests changes).
6. Only an approved document can be **published**; archived documents are read-only. Exports (Markdown/HTML/Text) are available to permitted users.

**Audience / monetization:** marketing teams, bloggers, agencies. Monthly plans with credit-based generation
quotas; a free tier with a small credit allowance; optional paid upgrades enforced server-side. Pricing,
currency, branding, support contact and locale are configurable, never hard-coded.

**What is explicitly in scope:**

- Workspaces (tenant isolation), members and roles.
- Briefs, prompt presets, brand voices, projects, documents, versions, generation jobs, editorial reviews.
- Offline local template generation as a clearly labeled fallback; optional OpenAI-compatible HTTPS provider
  integration behind a settings UI with a disabled/not-connected state.
- Credit quotas enforced server-side; usage history; plans list; admin plan configuration.
- Public marketing pages, account pages, application screens, admin area, audit log.

**Out of scope / deferred (see roadmap `docs/07-roadmap.md`):** real payment gateway capture (schema and
disabled settings ready), multi-language UI translation packs, collaborative real-time editing, plugin
marketplace, SEO metadata automation beyond per-document fields.

## 2. Assumptions recorded during discovery

| # | Assumption | Consequence |
|---|---|---|
| A1 | One registered user may own one default workspace; creating additional workspaces is an admin/upgrade action. | `workspace_members` resolves the active workspace per session. |
| A2 | "AI generation" may run two ways: provider API (configured) or local template generator (always available, labeled non-AI). | Job records `provider` and never presents local output as a provider result. |
| A3 | Publishing means status change + published timestamp; no external CMS publishing in MVP. | `documents.status = published`, `published_at` recorded. |
| A4 | Email delivery uses PHP `mail()` when available; otherwise outgoing mail (reset links, notifications) is written to `storage/logs/mail.log` for the owner to relay. | `MailService` abstraction; documented limitation. |
| A5 | Shared/cPanel hosting assumed: document root = `public/`, everything else outside it. | `.htaccess`, protected `storage/`, no Composer. |

## 3. Page map

### 3.1 Public pages (no authentication; indexable marketing pages)

| Method | URL | Purpose | Permissions |
|---|---|---|---|
| GET | `/` | Landing: value proposition, feature highlights, CTA to register/pricing | guest |
| GET | `/features` | Feature overview mapped to the product modules | guest |
| GET | `/pricing` | Plan comparison read from `plans`; quota summaries; CTA to sign up | guest |
| GET | `/faq` | Frequently asked questions (configurable list) | guest |
| GET | `/contact` / POST `/contact` | Contact form; submissions stored in `contact_messages`; rate-limited | guest |
| GET | `/privacy` | Privacy placeholder marked "draft for owner review" | guest |
| GET | `/terms` | Terms placeholder marked "draft for owner review" | guest |
| GET | `/login` | Login form | guest only (redirect if authenticated) |
| POST | `/login` | Authenticate, rotate session, write `auth_sessions` | guest only |
| GET | `/register` | Registration form (creates user + default workspace) | guest only |
| POST | `/register` | Create account | guest only |
| POST | `/logout` | Invalidate session row, destroy session | authenticated |
| GET | `/forgot-password` | Request reset token | guest |
| POST | `/forgot-password` | Issue hashed token, email/log it | guest, rate-limited |
| GET | `/reset-password?token=` | Reset form (validates token) | guest with valid token |
| POST | `/reset-password` | Set new password, invalidate tokens | guest with valid token |
| GET | `/404` | Not-found page | any |

### 3.2 Authenticated application (`/app/...`, `noindex`, auth required)

| Method | URL | Module | Permission |
|---|---|---|---|
| GET | `/app/dashboard` | Dashboard with real counts: drafts, pending reviews, credits used, recent jobs | authenticated |
| GET/POST | `/app/projects`, `/app/projects/new`, `/app/projects/{id}` | Projects | `project.create/edit` |
| POST | `/app/projects/{id}/archive` | Project archive | `project.edit` |
| GET/POST | `/app/briefs`, `/app/briefs/new`, `/app/briefs/{id}/edit` | Briefs | `brief.manage` |
| POST | `/app/briefs/{id}/delete` | Brief deletion (soft-delete flag) | `brief.manage` |
| GET | `/app/presets` | Prompt preset library (system + workspace) | authenticated |
| GET/POST | `/app/presets/new`, `/app/presets/{id}/edit`, DELETE | Workspace presets | `preset.manage` |
| GET/POST | `/app/brand-voices`, `/app/brand-voices/new`, `/app/brand-voices/{id}/edit`, DELETE | Brand voices | `brand_voice.manage` |
| GET | `/app/documents` | Document table with status filter, search, paging | authenticated (own/workspace scope) |
| GET | `/app/documents/new` | Create document from brief/project | `document.create` |
| GET | `/app/documents/{id}` | Editor screen (Markdown textarea + preview, versions, reviews) | `document.view` |
| POST | `/api/documents/{id}/save` | Autosave/manual save; creates version | `document.edit` |
| GET | `/app/documents/{id}/versions` | Version history list | `document.view` |
| GET | `/app/documents/{id}/versions/{v}` | Compare/restore target version | `document.edit` |
| GET | `/app/documents/{id}/export?format=md|html|txt` | Export document | `document.export` |
| POST | `/app/documents/{id}/submit` | Draft → in_review | `document.submit` |
| POST | `/app/documents/{id}/request-changes` | in_review → draft with review note | `document.review` |
| POST | `/app/documents/{id}/approve` | in_review → approved | `document.review` |
| POST | `/app/documents/{id}/publish` | approved → published | `document.publish` |
| POST | `/app/documents/{id}/archive` | any → archived | `document.edit` |
| POST | `/api/generate/outline` | Queue/run outline job against brief | `job.run`, credit check |
| POST | `/api/generate/draft` | Queue/run draft job | `job.run`, credit check |
| GET | `/api/jobs/{id}` | Poll job status (Fetch JSON) | owner/admin of workspace |
| GET | `/app/jobs` | Job history with retry action | authenticated |
| GET | `/app/reviews` | Pending editorial reviews for current user's role | `document.review` |
| GET/POST | `/app/settings/profile` | Profile, timezone, locale | self |
| POST | `/app/settings/password` | Change password | self |
| GET | `/app/settings/workspace` | Workspace name, branding, member list | `workspace.manage` |
| GET/POST | `/app/settings/provider` | LLM provider configuration + connection test | `workspace.manage` |
| GET | `/app/billing` | Current plan, credit balance, usage events, plan comparison | authenticated; billing actions `billing.manage` |
| GET | `/app/notifications` | In-app notifications | self |

### 3.3 Admin area (`/admin/...`, `admin.*` permission, separate layout)

| Method | URL | Purpose |
|---|---|---|
| GET | `/admin` | Operational dashboard: users, workspaces, active subscriptions, failed jobs, audit volume |
| GET/POST | `/admin/users` | List, filter, activate/suspend, role assignment |
| GET/POST | `/admin/workspaces` | List, owner, plan assignment, credit adjustment |
| GET/POST | `/admin/plans` | Plan CRUD: credits, price, currency, features, active flag |
| GET | `/admin/audit` | Filterable audit log (no secret values) |
| GET | `/admin/jobs` | Job queue status, manual retry of failed jobs |
| GET/POST | `/admin/settings` | Global settings: site name, support contact, default plan, maintenance flag |
| GET/POST | `/admin/system` | Environment/extension check, storage writability, disabled integrations status |

## 4. Navigation structure

- Public nav: Home, Features, Pricing, FAQ, Contact; right side Log In / Sign Up.
- App shell nav (top bar + responsive hamburger): Dashboard, Projects, Documents, Briefs, Brand Voices,
  Presets, Reviews, Jobs, Billing, Settings; admin link shown only to holders of `admin.*`.
- Admin sub-nav: Dashboard, Users, Workspaces, Plans, Jobs, Audit, Settings, System.
- Breadcrumbs on record screens; active menu item marked with `aria-current="page"`.

## 5. State coverage requirements

Every list screen defines: empty state (with CTA to create), loading state (skeleton/button spinner via JS),
success flash, error banner with retry action, permission-denied screen (403 template), not-found (404 template).
JSON endpoints return `{ "ok": bool, "data": ..., "error": { "code", "message" } }` with matching HTTP status.
