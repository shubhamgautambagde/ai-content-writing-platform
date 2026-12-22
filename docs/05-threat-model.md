# 05 — Threat Model and Security Controls

## 1. Assets

| Asset | Sensitivity | Protection |
|---|---|---|
| User passwords | High | `password_hash` (bcrypt/Argon2 default), never logged, never returned in API |
| Provider API keys | High | AES-256-GCM at rest in `settings` (secret flag), masked in UI/logs, server-side only |
| Draft documents (commercial-in-progress) | Medium-High | workspace-scoped queries, auth required, non-indexable, HTTPS-only cookies |
| Credit balance / billing records | Medium | atomic quota updates, audited usage events, decimal money, idempotency keys |
| Session tokens | High | hashed in `auth_sessions`, rotation on login, idle/absolute expiry, revocation |
| Contact submissions | Low-Medium | validated, rate-limited, never rendered without escaping |
| Server configuration / `config.local.php` | High | outside `public/`, permissions 0640, not tracked in Git |

## 2. Trust boundaries

1. Browser → public site: untrusted input; validated server-side; CSRF tokens on all POST/Fetch mutations.
2. Authenticated browser → `/app`: authenticated, membership-scoped, permission-checked per action.
3. Admin browser → `/admin`: super_admin only; metadata views; no document bodies.
4. App → LLM provider (optional server-to-server): egress via cURL with timeout, TLS verified, no browser exposure.
5. Cron/CLI → DB: same repository services; no public route; executed via documented scheduler.
6. File system: `storage/` outside web root; no executable upload path; uploads (none in MVP) would be random-named.

## 3. Abuse / attack flows and mitigations

| Threat | Mitigation |
|---|---|
| SQL injection | PDO prepared statements everywhere; sort/order params whitelisted; no string interpolation of user values into SQL |
| Stored/reflected XSS | `e()` HTML-escape helper for all view output; JSON endpoints send `Content-Type: application/json`; no `innerHTML` with user content in JS (textContent / rendered Markdown sanitized at render) |
| CSRF | per-session token, same-origin `Origin/Referer` check; token required for every state-changing form/fetch |
| IDOR / cross-tenant access | repository methods require `workspace_id`; controller loads record within scope; tests assert 403 for foreign IDs |
| Privilege escalation | role edits restricted to `admin.users.manage`/`workspace.manage`; no browser-supplied role fields accepted; mass-assignment whitelists |
| Brute force login / reset | `login_attempts` throttle (5 per 10 min per IP+email); reset tokens single-use, 60 min expiry, rate-limited |
| Session fixation / hijack | session ID regenerated on login; HttpOnly + SameSite=Lax (+Secure on HTTPS); idle timeout; remote revoke |
| Credential stuffing from reused passwords | password policy ≥12 chars; no hint of breach-check service in MVP (documented future control) |
| SSRF via provider base URL | scheme allow-list (https://), host not private/looplink, redirects limited, connect timeout 8s, response size cap |
| Secrets leakage | exceptions in production are generic; stack traces disabled; `display_errors=Off`; logs exclude `value` where `is_secret` |
| File/path traversal | no dynamic include of user filenames; export filenames derived from slug with whitelist characters; storage paths fixed constants |
| Unsafe direct file access | `.htaccess` denies all in `storage/`, `config/`, `app/`, `database/`, `tests/`; front controller serves `/public` |
| DoS on generation | per-job credit cost, per-workspace daily cap configurable, provider timeout, queue concurrency limited to one worker |
| Mass assignment | FormRequest validators define allowed fields; controller passes whitelisted arrays to models |
| Insecure direct job access | job fetch endpoint checks workspace membership; job output belongs to document scope |
| Webhook spoofing | reserved table; future implementation verifies signature, timestamp freshness and replay idempotency before processing |

## 4. Data lifecycle

- Collection: only profile fields needed (name, email, password, timezone/locale); marketing content owned by workspace.
- Retention: soft-deleted records purged after 12 months by documented retention script; audit logs 24 months;
  expired sessions pruned after 90 days; export/deletion request handled by admin action (`docs/06-runbook.md`).
- Deletion: account deletion masks profile email and removes personal content after admin confirmation; audit rows
  keep non-personal action metadata.
- Minors/sensitive data: platform targets professional users; no age-directed features; contact form avoids
  collecting special-category data.

## 5. Production hardening checklist

- `display_errors = Off`, `log_errors = On` to `storage/logs/php-error.log`.
- HTTPS enforced; HSTS header only after TLS verified; `Content-Security-Policy` default-src 'self';
  `X-Frame-Options: DENY`; `X-Content-Type-Options: nosniff`; `Referrer-Policy: strict-origin-when-cross-origin`.
- DB user least-privilege: `SELECT, INSERT, UPDATE, DELETE` on the app DB; no `DROP` needed at runtime.
- Setup wizard locked by `storage/installed.lock`; removing the file requires CLI access.
- Independent security review required before handling payment data or going live (documented in runbook).
