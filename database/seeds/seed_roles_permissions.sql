-- =====================================================================
-- Seed: roles, permissions, role grants, default plans, system presets,
-- global settings. Safe to run on a fresh schema. No live credentials.
-- =====================================================================

INSERT INTO permissions (name, description) VALUES
 ('workspace.view', 'View workspace content'),
 ('workspace.manage', 'Manage workspace profile, branding and members'),
 ('project.create', 'Create content projects'),
 ('project.edit', 'Edit content projects'),
 ('brief.manage', 'Create and edit briefs'),
 ('brand_voice.manage', 'Create and edit brand voices'),
 ('preset.manage', 'Create workspace prompt presets'),
 ('document.view', 'Read documents and versions'),
 ('document.create', 'Create documents'),
 ('document.edit', 'Edit document content'),
 ('document.delete', 'Delete documents'),
 ('document.submit', 'Submit documents for review'),
 ('document.review', 'Approve or request changes'),
 ('document.publish', 'Publish approved documents'),
 ('document.export', 'Export documents'),
 ('job.run', 'Run generation jobs within quota'),
 ('billing.view', 'View plan and usage history'),
 ('billing.manage', 'Change plan and adjust credits'),
 ('admin.users.manage', 'Administrate platform users'),
 ('admin.workspaces.manage', 'Administrate workspaces and plans'),
 ('admin.plans.manage', 'Maintain plan catalog'),
 ('admin.audit.view', 'Read audit logs'),
 ('admin.jobs.manage', 'Retry and inspect platform jobs'),
 ('admin.settings.manage', 'Maintain global settings');

INSERT INTO roles (name, label, is_system) VALUES
 ('super_admin', 'Platform administrator', 1),
 ('workspace_admin', 'Workspace admin', 1),
 ('editor', 'Editor', 1),
 ('writer', 'Writer', 1),
 ('viewer', 'Viewer', 1);

-- super_admin: every permission (code also bypasses checks)
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.name = 'super_admin';

-- workspace_admin: all tenant permissions, no admin.*
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name NOT LIKE 'admin.%'
WHERE r.name = 'workspace_admin';

-- editor
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
 'workspace.view','project.create','project.edit','brief.manage','brand_voice.manage','preset.manage',
 'document.view','document.create','document.edit','document.submit','document.review','document.publish',
 'document.export','job.run','billing.view')
WHERE r.name = 'editor';

-- writer
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN (
 'workspace.view','project.create','brief.manage',
 'document.view','document.create','document.edit','document.submit','document.export','job.run')
WHERE r.name = 'writer';

-- viewer
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p ON p.name IN ('workspace.view','document.view','document.export')
WHERE r.name = 'viewer';

-- Default plans (owner-editable in Admin → Plans). Fictional pricing.
INSERT INTO plans (slug, name, description, monthly_credits, price_amount, currency_code, features_json, is_active, sort_order, created_at, updated_at) VALUES
 ('free', 'Free', 'For individuals getting started', 10, 0.00, 'INR',
  '["10 generation credits / month","Markdown editor","Version history","Local template generator"]', 1, 1, NOW(), NOW()),
 ('starter', 'Starter', 'For solo bloggers and small teams', 60, 999.00, 'INR',
  '["60 generation credits / month","All editor features","Brand voices","Email support"]', 1, 2, NOW(), NOW()),
 ('professional', 'Professional', 'For growing marketing teams', 250, 2499.00, 'INR',
  '["250 generation credits / month","Review workflow","AI provider connection","Priority support"]', 1, 3, NOW(), NOW()),
 ('agency', 'Agency', 'For agencies managing multiple clients', 800, 4999.00, 'INR',
  '["800 generation credits / month","Multiple seats","White-label exports","Dedicated support"]', 1, 4, NOW(), NOW());

-- System prompt presets (workspace_id NULL = read-only to all workspaces)
INSERT INTO prompt_presets (workspace_id, created_by, name, description, category, prompt_template, output_format, is_active, created_at, updated_at) VALUES
 (NULL, NULL, 'Problem-solution outline', 'Structured outline led by reader pain points and resolutions.', 'outline',
  'Build an outline that opens with the reader''s main problem, presents the solution in three sections, adds proof points, and closes with a single clear call to action. Use H2 headings and bullet sub-points.', 'markdown', 1, NOW(), NOW()),
 (NULL, NULL, 'Nurture email draft', 'Short email-sequence draft with subject line and soft CTA.', 'draft',
  'Write a 180–240 word nurture email: subject line, greeting, one value insight, one proof point, and one low-friction CTA. Keep paragraphs short and avoid hype words.', 'markdown', 1, NOW(), NOW()),
 (NULL, NULL, 'Social thread rewrite', 'Compress a long brief into a short social thread.', 'rewrite',
  'Rewrite the brief into a 5-post social thread: hook, three value posts, and a CTA post. Each post under 280 characters where possible; preserve factual claims only.', 'markdown', 1, NOW(), NOW());

-- Global settings (owner-configurable in Admin → Settings)
INSERT INTO settings (scope, scope_id, `key`, value, is_secret, updated_at) VALUES
 ('global', NULL, 'site_name', 'Content For Teams', 0, NOW()),
 ('global', NULL, 'tagline', 'Brief, draft, review and publish marketing content in one workspace.', 0, NOW()),
 ('global', NULL, 'support_email', 'support@example.com', 0, NOW()),
 ('global', NULL, 'brand_color', '#2457d6', 0, NOW()),
 ('global', NULL, 'default_plan_slug', 'free', 0, NOW()),
 ('global', NULL, 'maintenance_mode', '0', 0, NOW()),
 ('global', NULL, 'provider_enabled_default', '0', 0, NOW());
