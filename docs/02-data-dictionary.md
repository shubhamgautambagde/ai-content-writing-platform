# 02 — Database Design and Data Dictionary

MySQL 8+, InnoDB, `utf8mb4` / `utf8mb4_0900_ai_ci` (falls back to `utf8mb4_general_ci` on MariaDB).
All timestamps `UTC DATETIME(0)` written from PHP (application clock), displayed in the user's timezone setting.
Money: `DECIMAL(10,2)` + separate `currency_code CHAR(3)`. No floats for money. All business tables carry
`workspace_id` except global reference tables; ownership checks enforced in the repository layer and indexed.

## 1. Entity relationship summary

```
users ──< auth_sessions
users ──< password_reset_tokens
users ──< workspace_members >── workspaces
roles ──< role_permissions >── permissions
workspaces ──< subscriptions >── plans
workspaces ──< content_projects ──< briefs
workspaces ──< brand_voices
workspaces ──< prompt_presets           (workspace_id NULL = system preset)
content_projects ──< documents ──< document_versions
documents ──< editorial_reviews
workspaces ──< generation_jobs ──> documents (nullable target)
workspaces ──< usage_events
workspaces ──< payment_transactions
workspaces ──< audit_logs
users ──< notifications
```

Tenant isolation rule: every product query filters `WHERE workspace_id = :ws`; repository methods never accept
arbitrary IDs without a workspace scope (prevents IDOR). Global rows (system presets, system plans if any) are
visible read-only to all workspaces.

## 2. Table dictionary

### 2.1 Identity and access

**`users`**
| Column | Type | Null | Notes |
|---|---|---|---|
| id | BIGINT UNSIGNED AI | NO | PK |
| email | VARCHAR(190) | NO | UNIQUE, ci collation |
| password_hash | VARCHAR(255) | NO | `password_hash()` PASSWORD_DEFAULT |
| full_name | VARCHAR(120) | NO | |
| status | VARCHAR(20) | NO | `active` / `suspended`; default active |
| locale | VARCHAR(10) | NOT NULL DEFAULT 'en' | |
| timezone | VARCHAR(64) | NOT NULL DEFAULT 'UTC' | |
| email_verified_at | DATETIME | YES | reserved (registration confirms via login flow in MVP) |
| created_at | DATETIME | NO | UTC |
| updated_at | DATETIME | NO | |
| last_login_at | DATETIME | YES | |

**`auth_sessions`** — server-side record of logins (PHP session id stored hashed)
`id PK`, `user_id FK→users`, `workspace_id FK→workspaces NULL`, `session_hash VARCHAR(64)`,
`ip_address VARCHAR(45)`, `user_agent VARCHAR(255)`, `last_active_at DATETIME`, `revoked_at DATETIME NULL`,
`created_at DATETIME`; index `(user_id, revoked_at)`.

**`password_reset_tokens`**
`id PK`, `user_id FK`, `token_hash VARCHAR(64) UNIQUE`, `expires_at DATETIME`, `used_at DATETIME NULL`,
`created_at DATETIME`. Tokens single-use, 60-minute expiry.

**`roles`** `id PK`, `name VARCHAR(50) UNIQUE` (`super_admin`,`workspace_admin`,`editor`,`writer`,`viewer`),
`label VARCHAR(120)`, `is_system TINYINT(1)`.

**`permissions`** `id PK`, `name VARCHAR(80) UNIQUE`, `description VARCHAR(255)`.

**`role_permissions`** `role_id`, `permission_id`, PK(`role_id`,`permission_id`), both FKs CASCADE.

**`login_attempts`** `id PK`, `ip_address VARCHAR(45)`, `email VARCHAR(190)`, `success TINYINT(1)`,
`created_at DATETIME`; index `(ip_address, created_at)` for throttling.

### 2.2 Tenancy and commercial

**`workspaces`**
`id PK`, `name VARCHAR(120)`, `slug VARCHAR(140) UNIQUE`, `owner_id FK→users`,
`plan_id FK→plans NULL`, `credit_balance INT NOT NULL DEFAULT 0`,
`brand_color VARCHAR(9) NULL`, `support_email VARCHAR(190) NULL`, `status VARCHAR(20) DEFAULT 'active'`,
`settings_json JSON NULL`, `created_at`, `updated_at`.

**`workspace_members`** `id PK`, `workspace_id FK`, `user_id FK`, `role_id FK→roles`,
`created_at`, PK alternate UNIQUE(`workspace_id`,`user_id`); index `(user_id)`.

**`plans`**
`id PK`, `slug VARCHAR(60) UNIQUE`, `name VARCHAR(120)`, `description TEXT NULL`,
`monthly_credits INT NOT NULL DEFAULT 0`, `price_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00`,
`currency_code CHAR(3) NOT NULL DEFAULT 'INR'`, `features_json JSON NULL`, `is_active TINYINT(1) DEFAULT 1`,
`sort_order INT DEFAULT 0`, `created_at`, `updated_at`.

**`subscriptions`**
`id PK`, `workspace_id FK`, `plan_id FK`, `status VARCHAR(20)` (`trialing`,`active`,`past_due`,`canceled`),
`current_period_start DATETIME NULL`, `current_period_end DATETIME NULL`,
`provider VARCHAR(40) NULL` (`manual`/`stripe`/`paypal`…, disabled until gateway configured),
`external_ref VARCHAR(190) NULL`, `cancel_reason VARCHAR(255) NULL`, `created_at`, `updated_at`;
UNIQUE active-enforced app-side: one active subscription per workspace.

**`usage_events`**
`id PK`, `workspace_id FK`, `user_id FK NULL`, `event_type VARCHAR(40)` (`generation_outline`,`generation_draft`,`generation_rewrite`,`credit_grant`,`plan_change`,`manual_adjust`),
`credits_delta INT NOT NULL`, `ref_type VARCHAR(40) NULL`, `ref_id BIGINT NULL`, `note VARCHAR(255) NULL`,
`created_at DATETIME`; index `(workspace_id, created_at)`.

**`payment_transactions`** (reserved; gateway disabled in MVP)
`id PK`, `workspace_id FK`, `subscription_id FK NULL`, `provider VARCHAR(40)`,
`provider_ref VARCHAR(190)`, `amount DECIMAL(10,2)`, `currency_code CHAR(3)`,
`status VARCHAR(20)` (`pending`,`succeeded`,`failed`,`refunded`), `payload_json JSON NULL`,
`idempotency_key VARCHAR(100) UNIQUE NULL`, `created_at`, `processed_at DATETIME NULL`.
Card data never stored.

**`webhook_events`** (reserved) `id PK`, `provider VARCHAR(40)`, `event_id VARCHAR(190)`,
`signature_valid TINYINT(1)`, `status VARCHAR(20)`, `payload_json JSON`, `received_at`, `processed_at NULL`.

### 2.3 Product core

**`content_projects`**
`id PK`, `workspace_id FK`, `owner_id FK→users`, `title VARCHAR(180)`, `slug VARCHAR(200)`,
`audience VARCHAR(120) NULL`, `tone VARCHAR(60) NULL`, `format VARCHAR(60) NULL`
(`blog_post`,`landing_page`,`email`,`social_post`,`case_study`,`whitepaper`),
`status VARCHAR(20) DEFAULT 'briefing'` (`briefing`,`outlining`,`drafting`,`in_review`,`approved`,`published`,`archived`),
`summary TEXT NULL`, `created_at`, `updated_at`; INDEX(`workspace_id`,`status`), UNIQUE(`workspace_id`,`slug`).

**`briefs`**
`id PK`, `workspace_id FK`, `project_id FK NULL→content_projects`, `created_by FK→users`, `updated_by FK NULL`,
`title VARCHAR(180)`, `audience VARCHAR(120)`, `tone VARCHAR(60)`, `format VARCHAR(60)`,
`target_keywords JSON NULL`, `key_points TEXT NULL`, `sources_text TEXT NULL` (raw source notes, treated as untrusted),
`call_to_action VARCHAR(200) NULL`, `target_word_count INT NULL`,
`status VARCHAR(20) DEFAULT 'draft'` (`draft`,`ready`,`archived`),
`deleted_at DATETIME NULL` (soft delete), `created_at`, `updated_at`; INDEX(`workspace_id`,`status`).

**`brand_voices`**
`id PK`, `workspace_id FK`, `created_by FK`, `name VARCHAR(120)`, `description TEXT NULL`,
`tone_rules TEXT NULL`, `do_say TEXT NULL`, `dont_say TEXT NULL`, `banned_terms JSON NULL`,
`sample_text TEXT NULL`, `is_default TINYINT(1) DEFAULT 0`, `deleted_at DATETIME NULL`,
`created_at`, `updated_at`; UNIQUE(`workspace_id`,`name`).

**`prompt_presets`**
`id PK`, `workspace_id FK NULL` (NULL = system), `created_by FK NULL`, `name VARCHAR(120)`,
`description TEXT NULL`, `category VARCHAR(60) NULL` (`outline`,`draft`,`rewrite`,`social`),
`prompt_template TEXT`, `output_format VARCHAR(20) DEFAULT 'markdown'`, `is_active TINYINT(1) DEFAULT 1`,
`created_at`, `updated_at`; INDEX(`workspace_id`,`category`).

**`documents`**
`id PK`, `workspace_id FK`, `project_id FK NULL`, `brief_id FK NULL`, `brand_voice_id FK NULL`,
`created_by FK`, `updated_by FK NULL`, `title VARCHAR(180)`, `slug VARCHAR(200)`,
`body_md MEDIUMTEXT NULL`, `status VARCHAR(20) DEFAULT 'draft'`
(`draft`,`in_review`,`changes_requested`,`approved`,`published`,`archived`),
`word_count INT NOT NULL DEFAULT 0`, `current_version_id BIGINT NULL`,
`submitted_at DATETIME NULL`, `approved_at DATETIME NULL`, `approved_by FK NULL`,
`published_at DATETIME NULL`, `published_by FK NULL`, `created_at`, `updated_at`;
INDEX(`workspace_id`,`status`), INDEX(`project_id`).

**`document_versions`**
`id PK`, `document_id FK`, `version_no INT`, `title VARCHAR(180)`, `body_md MEDIUMTEXT`,
`change_note VARCHAR(255) NULL`, `created_by FK`, `created_at DATETIME`;
UNIQUE(`document_id`,`version_no`); INDEX(`document_id`,`created_at`).

**`generation_jobs`**
`id PK`, `workspace_id FK`, `triggered_by FK`, `job_type VARCHAR(20)` (`outline`,`draft`,`rewrite`),
`provider VARCHAR(20)` (`local_template`,`openai_compatible`),
`status VARCHAR(20) DEFAULT 'queued'` (`queued`,`running`,`succeeded`,`failed`,`retrying`),
`document_id FK NULL`, `brief_id FK NULL`, `input_payload JSON`, `output_payload JSON NULL`,
`credits_charged INT NOT NULL DEFAULT 0`, `attempts INT NOT NULL DEFAULT 0`,
`max_attempts TINYINT DEFAULT 3`, `error_code VARCHAR(60) NULL`, `error_message TEXT NULL`,
`run_after DATETIME NULL`, `started_at DATETIME NULL`, `finished_at DATETIME NULL`,
`created_at`, `updated_at`; INDEX(`status`,`run_after`), INDEX(`workspace_id`,`created_at`).

**`editorial_reviews`**
`id PK`, `workspace_id FK`, `document_id FK`, `reviewer_id FK`,
`decision VARCHAR(20)` (`approved`,`changes_requested`), `comment TEXT NULL`,
`created_at DATETIME`; INDEX(`document_id`,`created_at`).

### 2.4 Platform support

**`settings`** `id PK`, `scope VARCHAR(20) DEFAULT 'global'` (`global`,`workspace`),
`scope_id BIGINT NULL`, `key VARCHAR(80)`, `value TEXT NULL`, `is_secret TINYINT(1) DEFAULT 0`,
`updated_at`; UNIQUE(`scope`,`scope_id`,`key`). Secrets encrypted at rest (AES-256-GCM via `config/secret.key`).

**`audit_logs`** `id PK`, `workspace_id FK NULL`, `user_id FK NULL`, `action VARCHAR(80)`,
`object_type VARCHAR(60)`, `object_id BIGINT NULL`, `detail_json JSON NULL`,
`ip_address VARCHAR(45)`, `created_at`; INDEX(`workspace_id`,`created_at`), INDEX(`action`).
Never records passwords, tokens or provider keys.

**`notifications`** `id PK`, `user_id FK`, `type VARCHAR(40)`, `title VARCHAR(180)`,
`body TEXT NULL`, `link VARCHAR(255) NULL`, `read_at DATETIME NULL`, `created_at`;
INDEX(`user_id`,`read_at`).

**`job_queue`** `id PK`, `queue VARCHAR(40) DEFAULT 'default'`, `payload_json JSON`,
`status VARCHAR(20) DEFAULT 'pending'`, `attempts INT DEFAULT 0`, `run_after DATETIME`,
`locked_at DATETIME NULL`, `last_error TEXT NULL`, `created_at`, `updated_at`.
(MVP enqueues provider jobs; local jobs execute inline and also log a queue row for observability.)

**`contact_messages`** `id PK`, `name VARCHAR(120)`, `email VARCHAR(190)`, `subject VARCHAR(180)`,
`body TEXT`, `status VARCHAR(20) DEFAULT 'new'`, `ip_address VARCHAR(45)`, `created_at`.

## 3. Status transition rules (server-enforced)

### Documents
```
draft ──submit──▶ in_review
in_review ──request_changes──▶ changes_requested ──save/resubmit──▶ in_review
in_review ──approve──▶ approved
approved ──publish──▶ published          # approve is REQUIRED (cannot publish from draft/in_review)
any non-published ──archive──▶ archived
published ──archive──▶ archived
```
Invalid transitions return HTTP 422 with `error.code = "invalid_transition"` and are audited.

### Generation jobs
```
queued ──start──▶ running ──success──▶ succeeded
running ──failure──▶ failed (attempts<max) ──cron/retry──▶ queued(retrying)
failed exhausted ──final failed state; user may retry manually (new job, credits only charged on success)
```
Credits are charged atomically when a job succeeds; failed jobs charge nothing.

## 4. Indexing and retention

- Search workloads: `documents(workspace_id, status, updated_at)`, `briefs(workspace_id, status)`,
  `audit_logs(workspace_id, created_at)`, `usage_events(workspace_id, created_at)`.
- Retention: soft-delete on briefs/brand voices; hard delete only via admin retention job after 12 months
  (documented in runbook); audit logs retained 24 months; sessions expired >90 days pruned by cron.
- Backups: `scripts/backup/mysql-backup.sh` dumps schema+data to `storage/private/backups`; restore documented
  in `docs/06-runbook.md`.
