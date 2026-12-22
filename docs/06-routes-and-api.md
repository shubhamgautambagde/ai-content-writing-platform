# 06 — Route Table and API Contract

Router: `public/index.php` → `routes/web.php` (HTML pages) and `routes/api.php` (JSON). Patterns use `{id}`.
JSON responses: success `200 { "ok": true, "data": ... }`; failure `4xx/5xx { "ok": false, "error": { "code",
"message" } }`. CSRF token sent as `X-CSRF-Token` header or `csrf_token` field for Fetch.

## 1. HTML routes

### Public (guest middleware; redirect authenticated users away from login/register)

| Method | Path | Handler | Permission |
|---|---|---|---|
| GET | `/` | HomeController@index | guest/public |
| GET | `/features` | HomeController@features | public |
| GET | `/pricing` | HomeController@pricing | public |
| GET | `/faq` | HomeController@faq | public |
| GET | `/contact` | HomeController@contactForm | public |
| POST | `/contact` | HomeController@contactSubmit | public, throttle |
| GET | `/privacy` | PageController@privacy | public |
| GET | `/terms` | PageController@terms | public |
| GET | `/login` | AuthController@loginForm | guest |
| POST | `/login` | AuthController@login | guest, throttle |
| GET | `/register` | AuthController@registerForm | guest |
| POST | `/register` | AuthController@register | guest, throttle |
| POST | `/logout` | AuthController@logout | auth |
| GET | `/forgot-password` | PasswordController@forgotForm | guest |
| POST | `/forgot-password` | PasswordController@forgotSend | guest, throttle |
| GET | `/reset-password` | PasswordController@resetForm | token valid |
| POST | `/reset-password` | PasswordController@resetSave | token valid |

### App (auth middleware; workspace resolved; permission middleware)

| Method | Path | Handler | Permission |
|---|---|---|---|
| GET | `/app/dashboard` | DashboardController@index | auth |
| GET/POST | `/app/projects` | ProjectController@index/create | project.view/create |
| GET | `/app/projects/new` | ProjectController@createForm | project.create |
| GET | `/app/projects/{id}` | ProjectController@show | project.view |
| GET | `/app/projects/{id}/edit` | ProjectController@editForm | project.edit |
| POST | `/app/projects/{id}` | ProjectController@update | project.edit |
| POST | `/app/projects/{id}/archive` | ProjectController@archive | project.edit |
| GET/POST | `/app/briefs` | BriefController@index/store | brief.view/manage |
| GET | `/app/briefs/new` | BriefController@create | brief.manage |
| GET | `/app/briefs/{id}/edit` | BriefController@edit | brief.manage |
| POST | `/app/briefs/{id}` | BriefController@update | brief.manage |
| POST | `/app/briefs/{id}/delete` | BriefController@softDelete | brief.manage |
| GET | `/app/presets` | PresetController@index | auth |
| GET/POST | `/app/presets/new` | PresetController@create | preset.manage |
| GET | `/app/presets/{id}/edit` | PresetController@edit | preset.manage |
| POST | `/app/presets/{id}` | PresetController@update | preset.manage |
| POST | `/app/presets/{id}/delete` | PresetController@destroy | preset.manage |
| GET | `/app/brand-voices` | BrandVoiceController@index | auth |
| GET/POST | `/app/brand-voices/new` | BrandVoiceController@create | brand_voice.manage |
| GET | `/app/brand-voices/{id}/edit` | BrandVoiceController@edit | brand_voice.manage |
| POST | `/app/brand-voices/{id}` | BrandVoiceController@update | brand_voice.manage |
| POST | `/app/brand-voices/{id}/delete` | BrandVoiceController@destroy | brand_voice.manage |
| GET | `/app/documents` | DocumentController@index | auth |
| GET | `/app/documents/new` | DocumentController@create | document.create |
| POST | `/app/documents` | DocumentController@store | document.create |
| GET | `/app/documents/{id}` | DocumentController@edit | document.view |
| GET | `/app/documents/{id}/versions` | VersionController@index | document.view |
| GET | `/app/documents/{id}/versions/{v}` | VersionController@show | document.view |
| POST | `/app/documents/{id}/versions/{v}/restore` | VersionController@restore | document.edit |
| GET | `/app/documents/{id}/export` | DocumentController@export | document.export |
| POST | `/app/documents/{id}/submit` | DocumentController@submit | document.submit |
| POST | `/app/documents/{id}/request-changes` | ReviewController@requestChanges | document.review |
| POST | `/app/documents/{id}/approve` | ReviewController@approve | document.review |
| POST | `/app/documents/{id}/publish` | DocumentController@publish | document.publish |
| POST | `/app/documents/{id}/archive` | DocumentController@archive | document.edit |
| GET | `/app/jobs` | JobController@index | auth |
| POST | `/app/jobs/{id}/retry` | JobController@retry | job.run |
| GET | `/app/reviews` | ReviewController@pending | document.review |
| GET | `/app/settings/profile` | SettingsController@profile | self |
| POST | `/app/settings/profile` | SettingsController@saveProfile | self |
| POST | `/app/settings/password` | SettingsController@savePassword | self |
| GET | `/app/settings/workspace` | SettingsController@workspace | workspace.manage |
| POST | `/app/settings/workspace` | SettingsController@saveWorkspace | workspace.manage |
| GET | `/app/settings/provider` | SettingsController@provider | workspace.manage |
| POST | `/app/settings/provider` | SettingsController@saveProvider | workspace.manage |
| GET | `/app/billing` | BillingController@index | billing.view |
| POST | `/app/billing/plan` | BillingController@changePlan | billing.manage |
| GET | `/app/notifications` | NotificationController@index | self |
| POST | `/app/notifications/{id}/read` | NotificationController@markRead | self |

### Admin (`admin.*`)

| Method | Path | Handler |
|---|---|---|
| GET | `/admin` | Admin\DashboardController@index |
| GET/POST | `/admin/users` | Admin\UserController@index/update |
| GET/POST | `/admin/workspaces` | Admin\WorkspaceController@index/update |
| GET/POST | `/admin/plans` | Admin\PlanController@index/store/update |
| GET | `/admin/audit` | Admin\AuditController@index |
| GET | `/admin/jobs` | Admin\JobController@index |
| POST | `/admin/jobs/{id}/retry` | Admin\JobController@retry |
| GET/POST | `/admin/settings` | Admin\SettingController@index/save |
| GET | `/admin/system` | Admin\SystemController@index |

## 2. JSON endpoints

| Method | Path | Auth | Body | Success | Failure codes |
|---|---|---|---|---|---|
| POST | `/api/generate/outline` | job.run | `{brief_id, preset_id?, brand_voice_id?}` | `{ok,data:{job_id,status}}` | 400 invalid, 402 quota_exceeded, 403 forbidden, 404 not_found |
| POST | `/api/generate/draft` | job.run | `{document_id, brief_id?, tone?}` | same | 402 quota_exceeded |
| POST | `/api/documents/{id}/save` | document.edit | `{title, body_md, change_note}` | `{ok,data:{version_no, word_count, saved_at}}` | 409 conflict (stale version), 422 invalid_transition |
| GET | `/api/jobs/{id}` | workspace member | — | `{ok,data:{status,output,error,credits_charged}}` | 403, 404 |
| POST | `/api/provider/test` | workspace.manage | `{base_url, model, api_key}` (key masked in response) | `{ok,data:{reachable, model, latency_ms}}` | 422 provider_disabled, 502 upstream_error |
| POST | `/api/contact` | throttle | `{name,email,subject,body}` | `{ok,data:{id}}` | 422 validation |
| POST | `/app/notifications/{id}/read` | self | — | `{ok}` | 403 |

Idempotency: generation endpoints accept optional `Idempotency-Key` header; repeated key returns the existing job
for the same workspace+brief+type within 24h (stored in `generation_jobs.input_payload` hash).

## 3. Error code catalog

`validation_failed`, `invalid_csrf`, `unauthenticated`, `forbidden`, `not_found`, `invalid_transition`,
`quota_exceeded`, `provider_disabled`, `provider_upstream_error`, `provider_rate_limited`, `conflict`,
`invalid_credentials`, `token_expired`, `too_many_requests`, `internal_error`.
