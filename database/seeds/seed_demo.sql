-- =====================================================================
-- FICTIONAL DEMO DATA — development/testing only. Never run against
-- production. All names/emails are invented. Password for every demo
-- account: Password12345! (bcrypt hash below). Disable or rotate after
-- any evaluation deployment.
-- Run AFTER seed_roles_permissions.sql on a clean schema.
-- =====================================================================

INSERT INTO users (id, email, password_hash, full_name, global_role, status, locale, timezone, created_at, updated_at) VALUES
 (1, 'admin@example.com',  '$2y$10$o7s5BwprYmKAFNvjQAlYvuQqV3FXJMvEr8yDJ0Fnfl05ay85QXwf.', 'Avery Admin',  'super_admin', 'active', 'en', 'Europe/Berlin', '2026-12-01 08:00:00', '2026-12-01 08:00:00'),
 (2, 'editor@example.com','$2y$10$o7s5BwprYmKAFNvjQAlYvuQqV3FXJMvEr8yDJ0Fnfl05ay85QXwf.', 'Ella Editor',  NULL,           'active', 'en', 'Europe/Berlin', '2026-12-01 08:05:00', '2026-12-01 08:05:00'),
 (3, 'writer@example.com', '$2y$10$o7s5BwprYmKAFNvjQAlYvuQqV3FXJMvEr8yDJ0Fnfl05ay85QXwf.', 'Will Writer',  NULL,           'active', 'en', 'Europe/Berlin', '2026-12-01 08:10:00', '2026-12-01 08:10:00'),
 (4, 'viewer@example.com', '$2y$10$o7s5BwprYmKAFNvjQAlYvuQqV3FXJMvEr8yDJ0Fnfl05ay85QXwf.', 'Vera Viewer',  NULL,           'active', 'en', 'Europe/Berlin', '2026-12-01 08:15:00', '2026-12-01 08:15:00');

INSERT INTO workspaces (id, name, slug, owner_id, plan_id, credit_balance, status, created_at, updated_at) VALUES
 (1, 'Northwind Marketing Studio', 'northwind-studio', 1, 1, 25, 'active', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO workspace_members (workspace_id, user_id, role_id, created_at) VALUES
 (1, 1, 2, '2026-12-01 08:00:00'),
 (1, 2, 3, '2026-12-01 08:05:00'),
 (1, 3, 4, '2026-12-01 08:10:00'),
 (1, 4, 5, '2026-12-01 08:15:00');

INSERT INTO subscriptions (workspace_id, plan_id, status, current_period_start, current_period_end, provider, created_at, updated_at) VALUES
 (1, 1, 'active', '2026-12-01 08:00:00', '2026-12-31 23:59:59', 'manual', '2026-12-01 08:00:00', '2026-12-01 08:00:00');

INSERT INTO content_projects (id, workspace_id, owner_id, title, slug, audience, tone, format, status, summary, created_at, updated_at) VALUES
 (1, 1, 3, 'Q3 Product Launch Blog Series', 'q3-launch-blog-series',
  'Marketing managers at mid-size B2B software companies', 'helpful, authoritative', 'blog_post', 'drafting',
  'Four-part blog series supporting the Q3 launch: problem framing, workflow demo, objections, CTA.',
  '2026-12-02 09:00:00', '2026-12-15 14:30:00');

INSERT INTO briefs (id, workspace_id, project_id, created_by, updated_by, title, audience, tone, format, target_keywords, key_points, sources_text, call_to_action, target_word_count, status, created_at, updated_at) VALUES
 (1, 1, 1, 3, 3, 'Launch announcement brief',
  'Marketing managers at mid-size B2B SaaS teams', 'helpful, authoritative', 'blog_post',
  '["content workflow","team approvals","marketing calendar","draft review"]',
  '- Teams lose hours switching between documents, chat threads and review emails.\n- The workspace keeps briefs, drafts and approvals in one place.\n- Credit limits keep spend predictable for small teams.\n- Reviewers can request changes without losing earlier versions.',
  'Fictional internal note: launch announcement scheduled for the team week; cite only verified customer quotes before publishing. Source statistics must be replaced with real ones.',
  'Book a 20-minute demo', 900, 'ready', '2026-12-02 09:10:00', '2026-12-15 14:00:00');

INSERT INTO brand_voices (id, workspace_id, created_by, name, description, tone_rules, do_say, dont_say, banned_terms, sample_text, is_default, created_at, updated_at) VALUES
 (1, 1, 2, 'Calm B2B Voice', 'Default voice for Northwind posts and emails.',
  'Plain sentences; one idea per paragraph; warm but factual; avoid superlatives.',
  '“helps teams”, “review once”, “keep the draft history”',
  '“revolutionary”, “game-changer”, “10x”, guaranteed claims',
  '["revolutionary","game-changer"]',
  'Most teams do not need more tools; they need the brief, the draft and the feedback to live in the same place.',
  1, '2026-12-02 10:00:00', '2026-12-02 10:00:00');

INSERT INTO documents (id, workspace_id, project_id, brief_id, brand_voice_id, created_by, updated_by, title, slug, body_md, status, word_count, created_at, updated_at) VALUES
 (1, 1, 1, 1, 1, 3, 3, 'Launch announcement: three ways teams save writing time',
  'three-ways-teams-save-writing-time',
  '# Launch announcement: three ways teams save writing time\n\n## Introduction\nMarketing teams often rebuild the same brief, draft and feedback loop for every piece of content.\n\n## 1. Keep the brief next to the draft\n[Insert concrete example from a real team.]\n\n## 2. Review without losing history\n[Add version comparison note.]\n\n## 3. Keep spend predictable\n[Explain credit limits in plain language.]\n\n## Call to action\nBook a 20-minute demo to see the workflow.',
  'draft', 96, '2026-12-15 14:05:00', '2026-12-15 15:20:00'),
 (2, 1, 1, 1, 1, 3, 3, 'Onboarding week email sequence', 'onboarding-week-email-sequence',
  '# Onboarding week email sequence\n\n## Email 1 — Day 1\nWelcome and first outcome.\n\n## Email 2 — Day 3\nReview workflow tour.\n\n## Email 3 — Day 5\nInvitation to demo.',
  'in_review', 71, '2026-12-16 09:00:00', '2026-12-16 11:00:00');

INSERT INTO document_versions (document_id, version_no, title, body_md, change_note, created_by, created_at) VALUES
 (1, 1, 'Launch announcement: three ways teams save writing time',
  '# Launch announcement: three ways teams save writing time\n\n## Introduction\nFirst skeleton from local outline.', 'Initial outline draft', 3, '2026-12-15 14:05:00'),
 (1, 2, 'Launch announcement: three ways teams save writing time',
  '# Launch announcement: three ways teams save writing time\n\n## Introduction\nMarketing teams often rebuild the same brief, draft and feedback loop for every piece of content.\n\n## 1. Keep the brief next to the draft\n[Insert concrete example from a real team.]',
  'Filled introduction and first section', 3, '2026-12-15 15:20:00');

INSERT INTO editorial_reviews (workspace_id, document_id, reviewer_id, decision, comment, created_at) VALUES
 (1, 2, 2, 'changes_requested', 'Please shorten Email 1 to under 120 words and add a plain CTA. Version history looks good.', '2026-12-16 11:05:00');

INSERT INTO generation_jobs (workspace_id, triggered_by, job_type, provider, status, document_id, brief_id, input_payload, output_payload, credits_charged, attempts, max_attempts, started_at, finished_at, created_at, updated_at) VALUES
 (1, 3, 'outline', 'local_template', 'succeeded', NULL, 1,
  '{"brief_id":1,"preset_id":1,"voice_id":1}',
  '{"provider":"local_template","content":"# Launch announcement brief outline\\n## 1. Hook\\n## 2. Core message\\n## 3. Proof\\n## 4. CTA"}',
  1, 1, 3, '2026-12-15 13:58:00', '2026-12-15 13:58:02', '2026-12-15 13:58:00', '2026-12-15 13:58:02'),
 (1, 3, 'draft', 'local_template', 'succeeded', 1, 1,
  '{"brief_id":1,"document_id":1}',
  '{"provider":"local_template","content":"# Launch announcement draft (local template)"}',
  2, 1, 3, '2026-12-15 14:04:00', '2026-12-15 14:04:02', '2026-12-15 14:04:00', '2026-12-15 14:04:02');

INSERT INTO usage_events (workspace_id, user_id, event_type, credits_delta, ref_type, ref_id, note, created_at) VALUES
 (1, NULL, 'credit_grant', 25, NULL, NULL, 'Free plan monthly credit grant (demo)', '2026-12-01 08:00:00'),
 (1, 3, 'generation_outline', -1, 'generation_job', 1, 'Outline generation', '2026-12-15 13:58:02'),
 (1, 3, 'generation_draft', -2, 'generation_job', 2, 'Draft generation', '2026-12-15 14:04:02');

INSERT INTO notifications (user_id, type, title, body, link, created_at) VALUES
 (3, 'review_requested', 'Your email sequence needs changes', 'Ella requested changes: shorten Email 1.', '/app/documents/2', '2026-12-16 11:05:00'),
 (2, 'doc_submitted', 'A document is ready for review', '“Onboarding week email sequence” was submitted.', '/app/reviews', '2026-12-16 09:05:00');

INSERT INTO job_queue (queue, payload_json, status, attempts, run_after, created_at, updated_at) VALUES
 ('generation', '{"job_id":1,"kind":"outline"}', 'done', 1, '2026-12-15 13:58:00', '2026-12-15 13:58:00', '2026-12-15 13:58:02'),
 ('generation', '{"job_id":2,"kind":"draft"}', 'done', 1, '2026-12-15 14:04:00', '2026-12-15 14:04:00', '2026-12-15 14:04:02');

INSERT INTO contact_messages (name, email, subject, body, status, ip_address, created_at) VALUES
 ('Demo Visitor', 'visitor@example.com', 'Pricing question', 'Do you offer annual billing for the Agency plan? (fictional message)', 'new', '127.0.0.1', '2026-12-17 10:00:00');
