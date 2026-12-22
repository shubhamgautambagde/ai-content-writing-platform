# 03 — Role / Permission Matrix and Authorization Rules

## 1. Roles

| Role | Level | Typical user | Membership |
|---|---|---|---|
| `super_admin` | Platform | Operator / support lead | Assigned directly on `users`; not editable in workspace UI; bypasses workspace scoping for admin screens only |
| `workspace_admin` | Tenant | Agency owner, account manager | `workspace_members.role_id`; manages members, billing, provider settings |
| `editor` | Tenant | Senior content editor | Reviews and approves content; manages briefs/voices/presets |
| `writer` | Tenant | Content writer | Creates and revises content; submits; cannot approve |
| `viewer` | Tenant | Stakeholder / client reader | Read-only access and exports |

## 2. Permission catalog and matrix

`✓` = allowed, `—` = denied. Object rows additionally require workspace membership (or `super_admin`).

| Permission | super_admin | workspace_admin | editor | writer | viewer |
|---|---|---|---|---|---|
| `workspace.view` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `workspace.manage` (name, branding, members) | ✓ | ✓ | — | — | — |
| `project.create` / `project.edit` | ✓ | ✓ | ✓ | ✓ (own) | — |
| `project.delete/archive` | ✓ | ✓ | ✓ | — | — |
| `brief.manage` (CRUD) | ✓ | ✓ | ✓ | ✓ (create/edit own) | — (read ✓) |
| `brand_voice.manage` | ✓ | ✓ | ✓ | — | — (read ✓) |
| `preset.manage` (workspace presets) | ✓ | ✓ | ✓ | — | — (read ✓) |
| `document.create` | ✓ | ✓ | ✓ | ✓ | — |
| `document.edit` | ✓ | ✓ | ✓ | own docs in draft/changes_requested | — |
| `document.delete` | ✓ | ✓ | ✓ | — | — |
| `document.submit` | ✓ | ✓ | ✓ | ✓ (own) | — |
| `document.review` (approve / request changes) | ✓ | ✓ | ✓ | — | — |
| `document.publish` | ✓ | ✓ | ✓ | — | — |
| `document.export` | ✓ | ✓ | ✓ | ✓ | ✓ |
| `job.run` (spend credits) | ✓ | ✓ | ✓ | ✓ (within quota) | — |
| `billing.view` | ✓ | ✓ | ✓ | — | — |
| `billing.manage` (plan change, credit adjustment) | ✓ | ✓ | — | — | — |
| `notification.view.self` | ✓ self only | ✓ | ✓ | ✓ | ✓ |
| `admin.users.manage` | ✓ | — | — | — | — |
| `admin.workspaces.manage` | ✓ | — | — | — | — |
| `admin.plans.manage` | ✓ | — | — | — | — |
| `admin.audit.view` | ✓ | — | — | — | — |
| `admin.jobs.manage` | ✓ | — | — | — | — |
| `admin.settings.manage` | ✓ | — | — | — | — |

Rules:
1. Permission checks run on the server for every page controller and JSON endpoint; the browser only hides controls.
2. "own" rows: repository scopes by `created_by = current_user` unless the user holds a workspace-wide role.
3. A workspace member without a role row receives `viewer` defaults (deny-by-default when no row exists).
4. `super_admin` has no private content visibility beyond admin operational aggregates; per brief §4, support staff
   do not get unrestricted row access: admin user/workspace management shows metadata only; document bodies are
   not rendered in admin.
5. Denial responses: pages render the 403 template; JSON returns `403 {"ok":false,"error":{"code":"forbidden"}}`.

## 3. Per-module ownership and valid actions

| Record | Create | Read | Update | Delete | Approve/Publish |
|---|---|---|---|---|---|
| Project | member | members | admin/editor/owner | admin | n/a |
| Brief | writer+ | members | editor+ / own writer | admin/editor | n/a |
| Brand voice | editor+ | members | editor+ | admin/editor | n/a |
| Preset (workspace) | editor+ | members | editor+ | admin/editor | n/a |
| Document | writer+ | members | own writer (editable states), editor+ all | admin | editor+ approve; admin/editor publish |
| Review | editor+ on `in_review` | members | immutable after creation | n/a | n/a |
| Generation job | member with credits | own/admin | retry by admin/owner | admin (soft) | n/a |
| Subscription | admin | members | admin/owner | admin | n/a |

## 4. Authentication and session rules

- Registration requires unique email, password ≥ 12 chars with mixed classes; hashed with `PASSWORD_DEFAULT`.
- Login: throttle 5 failures / 10 minutes per IP and per email; on success regenerate session ID (session
  fixation defense), record `auth_sessions`, set `last_login_at`.
- Cookies: `HttpOnly`, `SameSite=Lax`, `Secure` when `HTTPS` detected; lifetime 12h idle / 14h absolute; idle
  expiry re-authenticates.
- Password reset: token stored as SHA-256 hash, expires 60 min, single use, invalidated on use and on new request.
- Logout revokes the current session row; "log out all devices" revokes remaining rows.
