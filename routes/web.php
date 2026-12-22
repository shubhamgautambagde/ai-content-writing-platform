<?php
declare(strict_types=1);

use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\DashboardController as AdminDashboard;
use App\Controllers\Admin\JobController as AdminJobs;
use App\Controllers\Admin\PlanController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\SystemController;
use App\Controllers\Admin\UserController;
use App\Controllers\Admin\WorkspaceController;
use App\Controllers\AuthController;
use App\Controllers\BillingController;
use App\Controllers\BrandVoiceController;
use App\Controllers\BriefController;
use App\Controllers\DashboardController;
use App\Controllers\DocumentController;
use App\Controllers\HomeController;
use App\Controllers\JobController;
use App\Controllers\NotificationController;
use App\Controllers\PageController;
use App\Controllers\PasswordController;
use App\Controllers\PresetController;
use App\Controllers\ProjectController;
use App\Controllers\ReviewController;
use App\Controllers\SettingsController;
use App\Controllers\VersionController;

return [
    // ---- Public ----
    ['GET', '/', [HomeController::class, 'index'], []],
    ['GET', '/features', [HomeController::class, 'features'], []],
    ['GET', '/pricing', [HomeController::class, 'pricing'], []],
    ['GET', '/faq', [HomeController::class, 'faq'], []],
    ['GET', '/contact', [HomeController::class, 'contactForm'], []],
    ['POST', '/contact', [HomeController::class, 'contactSubmit'], []],
    ['GET', '/privacy', [PageController::class, 'privacy'], []],
    ['GET', '/terms', [PageController::class, 'terms'], []],

    // ---- Auth ----
    ['GET', '/login', [AuthController::class, 'loginForm'], ['guest']],
    ['POST', '/login', [AuthController::class, 'login'], ['guest']],
    ['GET', '/register', [AuthController::class, 'registerForm'], ['guest']],
    ['POST', '/register', [AuthController::class, 'register'], ['guest']],
    ['POST', '/logout', [AuthController::class, 'logout'], ['auth']],
    ['GET', '/forgot-password', [PasswordController::class, 'forgotForm'], ['guest']],
    ['POST', '/forgot-password', [PasswordController::class, 'forgotSend'], ['guest']],
    ['GET', '/reset-password', [PasswordController::class, 'resetForm'], ['guest']],
    ['POST', '/reset-password', [PasswordController::class, 'resetSave'], ['guest']],

    // ---- App shell ----
    ['GET', '/app/dashboard', [DashboardController::class, 'index'], ['auth']],

    ['GET', '/app/projects', [ProjectController::class, 'index'], ['auth']],
    ['GET', '/app/projects/new', [ProjectController::class, 'createForm'], ['auth', 'perm:project.create']],
    ['POST', '/app/projects', [ProjectController::class, 'store'], ['auth', 'perm:project.create']],
    ['GET', '/app/projects/{id}', [ProjectController::class, 'show'], ['auth']],
    ['GET', '/app/projects/{id}/edit', [ProjectController::class, 'editForm'], ['auth', 'perm:project.edit']],
    ['POST', '/app/projects/{id}', [ProjectController::class, 'update'], ['auth', 'perm:project.edit']],
    ['POST', '/app/projects/{id}/archive', [ProjectController::class, 'archive'], ['auth', 'perm:project.edit']],

    ['GET', '/app/briefs', [BriefController::class, 'index'], ['auth']],
    ['GET', '/app/briefs/new', [BriefController::class, 'createForm'], ['auth', 'perm:brief.manage']],
    ['POST', '/app/briefs', [BriefController::class, 'store'], ['auth', 'perm:brief.manage']],
    ['GET', '/app/briefs/{id}/edit', [BriefController::class, 'editForm'], ['auth', 'perm:brief.manage']],
    ['POST', '/app/briefs/{id}', [BriefController::class, 'update'], ['auth', 'perm:brief.manage']],
    ['POST', '/app/briefs/{id}/delete', [BriefController::class, 'softDelete'], ['auth', 'perm:brief.manage']],

    ['GET', '/app/presets', [PresetController::class, 'index'], ['auth']],
    ['GET', '/app/presets/new', [PresetController::class, 'createForm'], ['auth', 'perm:preset.manage']],
    ['POST', '/app/presets', [PresetController::class, 'store'], ['auth', 'perm:preset.manage']],
    ['GET', '/app/presets/{id}/edit', [PresetController::class, 'editForm'], ['auth', 'perm:preset.manage']],
    ['POST', '/app/presets/{id}', [PresetController::class, 'update'], ['auth', 'perm:preset.manage']],
    ['POST', '/app/presets/{id}/delete', [PresetController::class, 'destroy'], ['auth', 'perm:preset.manage']],

    ['GET', '/app/brand-voices', [BrandVoiceController::class, 'index'], ['auth']],
    ['GET', '/app/brand-voices/new', [BrandVoiceController::class, 'createForm'], ['auth', 'perm:brand_voice.manage']],
    ['POST', '/app/brand-voices', [BrandVoiceController::class, 'store'], ['auth', 'perm:brand_voice.manage']],
    ['GET', '/app/brand-voices/{id}/edit', [BrandVoiceController::class, 'editForm'], ['auth', 'perm:brand_voice.manage']],
    ['POST', '/app/brand-voices/{id}', [BrandVoiceController::class, 'update'], ['auth', 'perm:brand_voice.manage']],
    ['POST', '/app/brand-voices/{id}/delete', [BrandVoiceController::class, 'destroy'], ['auth', 'perm:brand_voice.manage']],

    ['GET', '/app/documents', [DocumentController::class, 'index'], ['auth']],
    ['GET', '/app/documents/new', [DocumentController::class, 'createForm'], ['auth', 'perm:document.create']],
    ['POST', '/app/documents', [DocumentController::class, 'store'], ['auth', 'perm:document.create']],
    ['GET', '/app/documents/{id}', [DocumentController::class, 'edit'], ['auth', 'perm:document.view']],
    ['POST', '/app/documents/{id}/submit', [DocumentController::class, 'submit'], ['auth', 'perm:document.submit']],
    ['POST', '/app/documents/{id}/archive', [DocumentController::class, 'archive'], ['auth', 'perm:document.edit']],
    ['GET', '/app/documents/{id}/export', [DocumentController::class, 'export'], ['auth', 'perm:document.export']],

    ['GET', '/app/documents/{id}/versions', [VersionController::class, 'index'], ['auth', 'perm:document.view']],
    ['GET', '/app/documents/{id}/versions/{v}', [VersionController::class, 'show'], ['auth', 'perm:document.view']],
    ['POST', '/app/documents/{id}/versions/{v}/restore', [VersionController::class, 'restore'], ['auth', 'perm:document.edit']],

    ['POST', '/app/documents/{id}/request-changes', [ReviewController::class, 'requestChanges'], ['auth', 'perm:document.review']],
    ['POST', '/app/documents/{id}/approve', [ReviewController::class, 'approve'], ['auth', 'perm:document.review']],
    ['POST', '/app/documents/{id}/publish', [DocumentController::class, 'publish'], ['auth', 'perm:document.publish']],
    ['GET', '/app/reviews', [ReviewController::class, 'pending'], ['auth', 'perm:document.review']],

    ['GET', '/app/jobs', [JobController::class, 'index'], ['auth']],
    ['POST', '/app/jobs/{id}/retry', [JobController::class, 'retry'], ['auth', 'perm:job.run']],

    ['GET', '/app/settings/profile', [SettingsController::class, 'profile'], ['auth']],
    ['POST', '/app/settings/profile', [SettingsController::class, 'saveProfile'], ['auth']],
    ['POST', '/app/settings/password', [SettingsController::class, 'savePassword'], ['auth']],
    ['GET', '/app/settings/workspace', [SettingsController::class, 'workspace'], ['auth', 'perm:workspace.manage']],
    ['POST', '/app/settings/workspace', [SettingsController::class, 'saveWorkspace'], ['auth', 'perm:workspace.manage']],
    ['GET', '/app/settings/provider', [SettingsController::class, 'provider'], ['auth', 'perm:workspace.manage']],
    ['POST', '/app/settings/provider', [SettingsController::class, 'saveProvider'], ['auth', 'perm:workspace.manage']],

    ['GET', '/app/billing', [BillingController::class, 'index'], ['auth', 'perm:billing.view']],
    ['POST', '/app/billing/plan', [BillingController::class, 'changePlan'], ['auth', 'perm:billing.manage']],

    ['GET', '/app/notifications', [NotificationController::class, 'index'], ['auth']],

    // ---- Admin ----
    ['GET', '/admin', [AdminDashboard::class, 'index'], ['admin']],
    ['GET', '/admin/users', [UserController::class, 'index'], ['admin']],
    ['POST', '/admin/users/{id}', [UserController::class, 'update'], ['admin']],
    ['GET', '/admin/workspaces', [WorkspaceController::class, 'index'], ['admin']],
    ['POST', '/admin/workspaces/{id}', [WorkspaceController::class, 'update'], ['admin']],
    ['GET', '/admin/plans', [PlanController::class, 'index'], ['admin']],
    ['POST', '/admin/plans', [PlanController::class, 'store'], ['admin']],
    ['POST', '/admin/plans/{id}', [PlanController::class, 'update'], ['admin']],
    ['GET', '/admin/audit', [AuditController::class, 'index'], ['admin']],
    ['GET', '/admin/jobs', [AdminJobs::class, 'index'], ['admin']],
    ['POST', '/admin/jobs/{id}/retry', [AdminJobs::class, 'retry'], ['admin']],
    ['GET', '/admin/settings', [SettingController::class, 'index'], ['admin']],
    ['POST', '/admin/settings', [SettingController::class, 'save'], ['admin']],
    ['GET', '/admin/system', [SystemController::class, 'index'], ['admin']],
];
