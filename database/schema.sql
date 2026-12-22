-- =====================================================================
-- AI Content Writing Platform — clean-install schema
-- Target: MySQL 8.0+ / MariaDB 10.6+, InnoDB, utf8mb4.
-- Timestamps: UTC, written by the application. Money: DECIMAL(10,2) + currency.
-- Import: mysql -uUSER -p DATABASE_NAME < database/schema.sql
-- Then run seeds: mysql ... < database/seeds/seed_roles_permissions.sql
-- Fictional demo data: database/seeds/seed_demo.sql (optional, do not use in production).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Identity & access
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  email           VARCHAR(190) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  full_name       VARCHAR(120) NOT NULL,
  global_role     VARCHAR(20) NULL DEFAULT NULL,
  status          VARCHAR(20) NOT NULL DEFAULT 'active',
  locale          VARCHAR(10) NOT NULL DEFAULT 'en',
  timezone        VARCHAR(64) NOT NULL DEFAULT 'UTC',
  email_verified_at DATETIME NULL DEFAULT NULL,
  last_login_at   DATETIME NULL DEFAULT NULL,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email),
  KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS auth_sessions (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id        BIGINT UNSIGNED NOT NULL,
  workspace_id   BIGINT UNSIGNED NULL DEFAULT NULL,
  session_hash   VARCHAR(64) NOT NULL,
  ip_address     VARCHAR(45) NOT NULL DEFAULT '',
  user_agent     VARCHAR(255) NOT NULL DEFAULT '',
  last_active_at DATETIME NOT NULL,
  revoked_at     DATETIME NULL DEFAULT NULL,
  created_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_session_hash (session_hash),
  KEY idx_sessions_user (user_id, revoked_at),
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  token_hash VARCHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_reset_token (token_hash),
  KEY idx_reset_user (user_id),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_address VARCHAR(45) NOT NULL,
  email      VARCHAR(190) NOT NULL DEFAULT '',
  success    TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempts_ip_time (ip_address, created_at),
  KEY idx_attempts_email_time (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS roles (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name      VARCHAR(50) NOT NULL,
  label     VARCHAR(120) NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uk_role_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(80) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uk_perm_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id       INT UNSIGNED NOT NULL,
  permission_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  KEY idx_rp_perm (permission_id),
  CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE,
  CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Tenancy & commercial
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plans (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug            VARCHAR(60) NOT NULL,
  name            VARCHAR(120) NOT NULL,
  description     TEXT NULL,
  monthly_credits INT NOT NULL DEFAULT 0,
  price_amount    DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency_code   CHAR(3) NOT NULL DEFAULT 'INR',
  features_json   JSON NULL,
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  sort_order      INT NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_plan_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS workspaces (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name           VARCHAR(120) NOT NULL,
  slug           VARCHAR(140) NOT NULL,
  owner_id      BIGINT UNSIGNED NOT NULL,
  plan_id        INT UNSIGNED NULL DEFAULT NULL,
  credit_balance INT NOT NULL DEFAULT 0,
  brand_color    VARCHAR(9) NULL DEFAULT NULL,
  support_email  VARCHAR(190) NULL DEFAULT NULL,
  status         VARCHAR(20) NOT NULL DEFAULT 'active',
  settings_json  JSON NULL,
  created_at     DATETIME NOT NULL,
  updated_at     DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_ws_slug (slug),
  KEY idx_ws_owner (owner_id),
  KEY idx_ws_plan (plan_id),
  CONSTRAINT fk_ws_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_ws_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS workspace_members (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id BIGINT UNSIGNED NOT NULL,
  user_id      BIGINT UNSIGNED NOT NULL,
  role_id      INT UNSIGNED NOT NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_ws_member (workspace_id, user_id),
  KEY idx_wsm_user (user_id),
  CONSTRAINT fk_wsm_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_wsm_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_wsm_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS subscriptions (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id         BIGINT UNSIGNED NOT NULL,
  plan_id              INT UNSIGNED NOT NULL,
  status               VARCHAR(20) NOT NULL DEFAULT 'active',
  current_period_start DATETIME NULL DEFAULT NULL,
  current_period_end   DATETIME NULL DEFAULT NULL,
  provider             VARCHAR(40) NULL DEFAULT 'manual',
  external_ref         VARCHAR(190) NULL DEFAULT NULL,
  cancel_reason        VARCHAR(255) NULL DEFAULT NULL,
  created_at           DATETIME NOT NULL,
  updated_at           DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_sub_ws (workspace_id),
  KEY idx_sub_plan (plan_id),
  CONSTRAINT fk_sub_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_sub_plan FOREIGN KEY (plan_id) REFERENCES plans (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS usage_events (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id  BIGINT UNSIGNED NOT NULL,
  user_id       BIGINT UNSIGNED NULL DEFAULT NULL,
  event_type    VARCHAR(40) NOT NULL,
  credits_delta INT NOT NULL DEFAULT 0,
  ref_type      VARCHAR(40) NULL DEFAULT NULL,
  ref_id        BIGINT UNSIGNED NULL DEFAULT NULL,
  note          VARCHAR(255) NULL DEFAULT NULL,
  created_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_usage_ws_time (workspace_id, created_at),
  CONSTRAINT fk_usage_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_usage_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id    BIGINT UNSIGNED NOT NULL,
  subscription_id BIGINT UNSIGNED NULL DEFAULT NULL,
  provider        VARCHAR(40) NOT NULL DEFAULT 'manual',
  provider_ref    VARCHAR(190) NULL DEFAULT NULL,
  amount          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  currency_code   CHAR(3) NOT NULL DEFAULT 'INR',
  status          VARCHAR(20) NOT NULL DEFAULT 'pending',
  payload_json    JSON NULL,
  idempotency_key VARCHAR(100) NULL DEFAULT NULL,
  created_at      DATETIME NOT NULL,
  processed_at    DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_txn_idem (idempotency_key),
  KEY idx_txn_ws (workspace_id, status),
  CONSTRAINT fk_txn_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS webhook_events (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  provider       VARCHAR(40) NOT NULL,
  event_id       VARCHAR(190) NOT NULL,
  signature_valid TINYINT(1) NOT NULL DEFAULT 0,
  status         VARCHAR(20) NOT NULL DEFAULT 'pending',
  payload_json   JSON NULL,
  received_at    DATETIME NOT NULL,
  processed_at   DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_webhook_event (provider, event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Platform support
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  scope      VARCHAR(20) NOT NULL DEFAULT 'global',
  scope_id   BIGINT UNSIGNED NULL DEFAULT NULL,
  `key`      VARCHAR(80) NOT NULL,
  value      TEXT NULL,
  is_secret  TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_setting_scope (scope, scope_id, `key`),
  KEY idx_setting_key (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id BIGINT UNSIGNED NULL DEFAULT NULL,
  user_id      BIGINT UNSIGNED NULL DEFAULT NULL,
  action       VARCHAR(80) NOT NULL,
  object_type  VARCHAR(60) NOT NULL DEFAULT '',
  object_id    BIGINT UNSIGNED NULL DEFAULT NULL,
  detail_json  JSON NULL,
  ip_address   VARCHAR(45) NOT NULL DEFAULT '',
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_audit_ws_time (workspace_id, created_at),
  KEY idx_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    BIGINT UNSIGNED NOT NULL,
  type       VARCHAR(40) NOT NULL,
  title      VARCHAR(180) NOT NULL,
  body       TEXT NULL,
  link       VARCHAR(255) NULL DEFAULT NULL,
  read_at    DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_notif_user_read (user_id, read_at),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS job_queue (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  queue        VARCHAR(40) NOT NULL DEFAULT 'default',
  payload_json JSON NOT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'pending',
  attempts     INT NOT NULL DEFAULT 0,
  run_after    DATETIME NOT NULL,
  locked_at    DATETIME NULL DEFAULT NULL,
  last_error   TEXT NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_queue_due (status, run_after)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  subject    VARCHAR(180) NOT NULL,
  body       TEXT NOT NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'new',
  ip_address VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Product core
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS content_projects (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id BIGINT UNSIGNED NOT NULL,
  owner_id     BIGINT UNSIGNED NOT NULL,
  title        VARCHAR(180) NOT NULL,
  slug         VARCHAR(200) NOT NULL,
  audience     VARCHAR(120) NULL DEFAULT NULL,
  tone         VARCHAR(60) NULL DEFAULT NULL,
  format       VARCHAR(60) NULL DEFAULT NULL,
  status       VARCHAR(20) NOT NULL DEFAULT 'briefing',
  summary      TEXT NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_project_slug (workspace_id, slug),
  KEY idx_project_ws_status (workspace_id, status),
  CONSTRAINT fk_project_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_project_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS briefs (
  id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id      BIGINT UNSIGNED NOT NULL,
  project_id        BIGINT UNSIGNED NULL DEFAULT NULL,
  created_by        BIGINT UNSIGNED NOT NULL,
  updated_by        BIGINT UNSIGNED NULL DEFAULT NULL,
  title             VARCHAR(180) NOT NULL,
  audience          VARCHAR(120) NOT NULL DEFAULT '',
  tone              VARCHAR(60) NOT NULL DEFAULT '',
  format            VARCHAR(60) NOT NULL DEFAULT '',
  target_keywords   JSON NULL,
  key_points        TEXT NULL,
  sources_text      TEXT NULL,
  call_to_action    VARCHAR(200) NULL DEFAULT NULL,
  target_word_count INT NULL DEFAULT NULL,
  status            VARCHAR(20) NOT NULL DEFAULT 'draft',
  deleted_at        DATETIME NULL DEFAULT NULL,
  created_at        DATETIME NOT NULL,
  updated_at        DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_brief_ws_status (workspace_id, status),
  KEY idx_brief_project (project_id),
  CONSTRAINT fk_brief_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_brief_project FOREIGN KEY (project_id) REFERENCES content_projects (id) ON DELETE SET NULL,
  CONSTRAINT fk_brief_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS brand_voices (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id BIGINT UNSIGNED NOT NULL,
  created_by   BIGINT UNSIGNED NOT NULL,
  name         VARCHAR(120) NOT NULL,
  description  TEXT NULL,
  tone_rules   TEXT NULL,
  do_say       TEXT NULL,
  dont_say     TEXT NULL,
  banned_terms JSON NULL,
  sample_text  TEXT NULL,
  is_default   TINYINT(1) NOT NULL DEFAULT 0,
  deleted_at   DATETIME NULL DEFAULT NULL,
  created_at   DATETIME NOT NULL,
  updated_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_voice_name (workspace_id, name),
  CONSTRAINT fk_voice_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_voice_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS prompt_presets (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id    BIGINT UNSIGNED NULL DEFAULT NULL,
  created_by      BIGINT UNSIGNED NULL DEFAULT NULL,
  name            VARCHAR(120) NOT NULL,
  description     TEXT NULL,
  category        VARCHAR(60) NOT NULL DEFAULT 'outline',
  prompt_template TEXT NOT NULL,
  output_format   VARCHAR(20) NOT NULL DEFAULT 'markdown',
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_preset_ws_cat (workspace_id, category),
  CONSTRAINT fk_preset_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS documents (
  id               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id     BIGINT UNSIGNED NOT NULL,
  project_id       BIGINT UNSIGNED NULL DEFAULT NULL,
  brief_id         BIGINT UNSIGNED NULL DEFAULT NULL,
  brand_voice_id   BIGINT UNSIGNED NULL DEFAULT NULL,
  created_by       BIGINT UNSIGNED NOT NULL,
  updated_by       BIGINT UNSIGNED NULL DEFAULT NULL,
  title            VARCHAR(180) NOT NULL,
  slug             VARCHAR(200) NOT NULL,
  body_md          MEDIUMTEXT NULL,
  status           VARCHAR(20) NOT NULL DEFAULT 'draft',
  word_count       INT NOT NULL DEFAULT 0,
  current_version_id BIGINT UNSIGNED NULL DEFAULT NULL,
  submitted_at     DATETIME NULL DEFAULT NULL,
  approved_at      DATETIME NULL DEFAULT NULL,
  approved_by      BIGINT UNSIGNED NULL DEFAULT NULL,
  published_at     DATETIME NULL DEFAULT NULL,
  published_by     BIGINT UNSIGNED NULL DEFAULT NULL,
  created_at       DATETIME NOT NULL,
  updated_at       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_doc_ws_status (workspace_id, status),
  KEY idx_doc_project (project_id),
  KEY idx_doc_brief (brief_id),
  CONSTRAINT fk_doc_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_doc_project FOREIGN KEY (project_id) REFERENCES content_projects (id) ON DELETE SET NULL,
  CONSTRAINT fk_doc_brief FOREIGN KEY (brief_id) REFERENCES briefs (id) ON DELETE SET NULL,
  CONSTRAINT fk_doc_voice FOREIGN KEY (brand_voice_id) REFERENCES brand_voices (id) ON DELETE SET NULL,
  CONSTRAINT fk_doc_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS document_versions (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  version_no  INT NOT NULL,
  title       VARCHAR(180) NOT NULL,
  body_md     MEDIUMTEXT NOT NULL,
  change_note VARCHAR(255) NULL DEFAULT NULL,
  created_by  BIGINT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_doc_version (document_id, version_no),
  KEY idx_version_doc (document_id, created_at),
  CONSTRAINT fk_version_doc FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE CASCADE,
  CONSTRAINT fk_version_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS generation_jobs (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id    BIGINT UNSIGNED NOT NULL,
  triggered_by    BIGINT UNSIGNED NOT NULL,
  job_type        VARCHAR(20) NOT NULL,
  provider        VARCHAR(20) NOT NULL DEFAULT 'local_template',
  status          VARCHAR(20) NOT NULL DEFAULT 'queued',
  document_id     BIGINT UNSIGNED NULL DEFAULT NULL,
  brief_id        BIGINT UNSIGNED NULL DEFAULT NULL,
  input_payload   JSON NOT NULL,
  output_payload  JSON NULL,
  credits_charged INT NOT NULL DEFAULT 0,
  attempts        INT NOT NULL DEFAULT 0,
  max_attempts    TINYINT NOT NULL DEFAULT 3,
  error_code      VARCHAR(60) NULL DEFAULT NULL,
  error_message   TEXT NULL,
  run_after       DATETIME NULL DEFAULT NULL,
  started_at      DATETIME NULL DEFAULT NULL,
  finished_at     DATETIME NULL DEFAULT NULL,
  created_at      DATETIME NOT NULL,
  updated_at      DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_job_status_due (status, run_after),
  KEY idx_job_ws_time (workspace_id, created_at),
  CONSTRAINT fk_job_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_job_user FOREIGN KEY (triggered_by) REFERENCES users (id) ON DELETE RESTRICT,
  CONSTRAINT fk_job_doc FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE SET NULL,
  CONSTRAINT fk_job_brief FOREIGN KEY (brief_id) REFERENCES briefs (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS editorial_reviews (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  workspace_id BIGINT UNSIGNED NOT NULL,
  document_id  BIGINT UNSIGNED NOT NULL,
  reviewer_id  BIGINT UNSIGNED NOT NULL,
  decision     VARCHAR(20) NOT NULL,
  comment      TEXT NULL,
  created_at   DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_review_doc (document_id, created_at),
  CONSTRAINT fk_review_ws FOREIGN KEY (workspace_id) REFERENCES workspaces (id) ON DELETE CASCADE,
  CONSTRAINT fk_review_doc FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (reviewer_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Migration bookkeeping used by scripts/migrate.php
CREATE TABLE IF NOT EXISTS migrations (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  filename   VARCHAR(190) NOT NULL,
  applied_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_migration_file (filename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS = 1;
