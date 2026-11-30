<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AdminContentController;
use App\Http\Controllers\Api\AdminAuditLogController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminLeadController;
use App\Http\Controllers\Api\AdminMediaController;
use App\Http\Controllers\Api\AdminPageController;
use App\Http\Controllers\Api\AdminNavigationController;
use App\Http\Controllers\Api\AdminSettingsController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\PublicContentController;
use App\Http\Controllers\Api\PublicSettingsController;
use App\Http\Controllers\Api\PublicPageController;
use App\Http\Controllers\Api\QuoteRequestController;
use App\Http\Controllers\Api\AdminCrmController;
use App\Http\Controllers\Api\AdminCrmOperationsController;

Route::get('/health', static fn () => response()->json([
    'status' => 'ok',
    'service' => 'northstar-digital-api',
]));

Route::prefix('content')->group(function () {
    Route::get('/settings/seo', [PublicSettingsController::class, 'seo']);
    Route::get('/services', [PublicContentController::class, 'services']);
    Route::get('/services/{slug}', [PublicContentController::class, 'service']);
    Route::get('/service-categories', [PublicContentController::class, 'serviceCategories']);
    Route::get('/packages', [PublicContentController::class, 'packages']);
    Route::get('/portfolio', [PublicContentController::class, 'portfolio']);
    Route::get('/portfolio/{slug}', [PublicContentController::class, 'project']);
    Route::get('/case-studies', [PublicContentController::class, 'caseStudies']);
    Route::get('/case-studies/{slug}', [PublicContentController::class, 'caseStudy']);
    Route::get('/blog-categories', [PublicContentController::class, 'blogCategories']);
    Route::get('/blog', [PublicContentController::class, 'blog']);
    Route::get('/blog/{slug}', [PublicContentController::class, 'post']);
    Route::get('/pages/{slug}', [PublicPageController::class, 'show']);
    Route::get('/faqs', [PublicContentController::class, 'faqs']);
    Route::get('/testimonials', [PublicContentController::class, 'testimonials']);
});

Route::post('/leads', [LeadController::class, 'store'])->middleware('throttle:public-leads');
Route::post('/quote-requests', [QuoteRequestController::class, 'store'])->middleware('throttle:public-quotes');

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('/admin-login', [AuthController::class, 'login'])->middleware('throttle:admin-login');
    Route::post('/customer-login', [AuthController::class, 'customerLogin'])->middleware('throttle:public-leads');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:public-leads');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:admin-login');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:admin-login');
    Route::get('/email/verify/{id}', [AuthController::class, 'verifyEmail'])->name('verification.verify');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:public-leads');
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'changePassword']);
    });
});

Route::prefix('admin')->middleware(['auth:sanctum', 'administrator'])->group(function () {
    Route::prefix('crm')->middleware('permission:crm.read')->group(function () {
        Route::get('/dashboard', [AdminCrmController::class, 'dashboardFiltered']);
        Route::get('/pipelines', [AdminCrmController::class, 'pipelines']);
        Route::get('/lead-sources', [AdminCrmController::class, 'sources']);
        Route::get('/reports', [AdminCrmOperationsController::class, 'report']);
        Route::get('/inquiries', [AdminCrmOperationsController::class, 'inquiries']);
        Route::get('/calendar', [AdminCrmOperationsController::class, 'calendar']);
        Route::get('/lead-scoring', [AdminCrmOperationsController::class, 'scoringRules']);
        Route::patch('/lead-scoring/{id}', [AdminCrmOperationsController::class, 'updateScoringRule'])->middleware('permission:crm.manage');
        Route::get('/quotations', [AdminCrmOperationsController::class, 'quotations']);
        Route::post('/quotations', [AdminCrmOperationsController::class, 'storeQuotation'])->middleware('permission:crm.manage');
        Route::get('/quotations/{id}', [AdminCrmOperationsController::class, 'showQuotation']);
        Route::patch('/quotations/{id}', [AdminCrmOperationsController::class, 'updateQuotation'])->middleware('permission:crm.manage');
        Route::get('/settings', [AdminCrmOperationsController::class, 'settings'])->middleware('permission:settings.manage');
        Route::put('/settings/{key}', [AdminCrmOperationsController::class, 'updateSetting'])->middleware('permission:settings.manage');
        Route::get('/segments', [AdminCrmOperationsController::class, 'segments']);
        Route::post('/segments', [AdminCrmOperationsController::class, 'storeSegment'])->middleware('permission:crm.manage');
        Route::post('/import/{resource}', [AdminCrmOperationsController::class, 'import'])->middleware('permission:crm.manage')->where('resource', 'clients|companies|contacts|leads|deals');
        Route::post('/import/{resource}/preview', [AdminCrmOperationsController::class, 'previewImport'])->middleware('permission:crm.manage')->where('resource', 'clients|companies|contacts|leads|deals');
        Route::post('/attachments', [AdminCrmOperationsController::class, 'upload'])->middleware('permission:crm.manage');
        Route::get('/attachments/{id}', [AdminCrmOperationsController::class, 'download']);
        Route::post('/clients/{id}/link-account', [AdminCrmOperationsController::class, 'linkClient'])->middleware('permission:crm.manage');
        Route::delete('/{resource}/{id}', [AdminCrmOperationsController::class, 'archive'])->middleware('permission:crm.manage')->where('resource', 'clients|companies|contacts');
        Route::post('/{resource}/{id}/restore', [AdminCrmOperationsController::class, 'restore'])->middleware('permission:crm.manage')->where('resource', 'clients|companies|contacts');
        Route::get('/timeline/{resource}/{id}', [AdminCrmOperationsController::class, 'timeline'])->where('resource', 'clients|companies|contacts|leads|deals');
        Route::post('/leads/{id}/score', [AdminCrmController::class, 'score'])->middleware('permission:crm.manage');
        Route::get('/export/{resource}', [AdminCrmController::class, 'export'])->middleware('permission:crm.export')->where('resource', 'clients|companies|contacts|leads|deals|follow-ups');
        Route::get('/{resource}', [AdminCrmController::class, 'index'])->where('resource', 'clients|companies|contacts|leads|deals|follow-ups|activities|communications|notes|consultations|tags');
        Route::get('/{resource}/{id}', [AdminCrmOperationsController::class, 'show'])->where('resource', 'clients|companies|contacts|leads|deals|follow-ups');
        Route::post('/{resource}', [AdminCrmController::class, 'store'])->middleware('permission:crm.manage')->where('resource', 'clients|companies|contacts|leads|deals|follow-ups|activities|communications|notes|consultations|tags');
        Route::patch('/{resource}/{id}', [AdminCrmController::class, 'update'])->middleware('permission:crm.manage')->where('resource', 'clients|companies|contacts|deals|follow-ups');
        Route::post('/leads/{id}/convert', [AdminCrmController::class, 'convert'])->middleware('permission:crm.convert');
    });
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/dashboard', AdminDashboardController::class);
    Route::get('/leads', [AdminLeadController::class, 'leads'])->middleware('permission:leads.read');
    Route::get('/lead-staff', [AdminLeadController::class, 'staff'])->middleware('permission:leads.read');
    Route::get('/leads/export', [AdminLeadController::class, 'export'])->middleware('permission:leads.read');
    Route::post('/leads/retention/purge', [AdminLeadController::class, 'purgeArchived'])->middleware('permission:leads.manage');
    Route::get('/leads/{lead}', [AdminLeadController::class, 'lead'])->middleware('permission:leads.read');
    Route::patch('/leads/{lead}', [AdminLeadController::class, 'updateLead'])->middleware('permission:leads.manage');
    Route::post('/leads/{lead}/notes', [AdminLeadController::class, 'addLeadNote'])->middleware('permission:leads.manage');
    Route::post('/leads/{lead}/archive', [AdminLeadController::class, 'archiveLead'])->middleware('permission:leads.manage');
    Route::get('/quote-requests', [AdminLeadController::class, 'quotes'])->middleware('permission:leads.read');
    Route::get('/quote-requests/{quote}', [AdminLeadController::class, 'quote'])->middleware('permission:leads.read');
    Route::patch('/quote-requests/{quote}', [AdminLeadController::class, 'updateQuote'])->middleware('permission:leads.manage');
    Route::post('/quote-requests/{quote}/archive', [AdminLeadController::class, 'archiveQuote'])->middleware('permission:leads.manage');
    Route::get('/settings', [AdminSettingsController::class, 'index'])->middleware('permission:settings.manage');
    Route::get('/settings/{key}', [AdminSettingsController::class, 'show'])->middleware('permission:settings.manage');
    Route::put('/settings/{key}', [AdminSettingsController::class, 'update'])->middleware('permission:settings.manage');
    Route::get('/navigation', [AdminNavigationController::class, 'index'])->middleware('permission:navigation.manage');
    Route::post('/navigation', [AdminNavigationController::class, 'store'])->middleware('permission:navigation.manage');
    Route::put('/navigation/{navigation}', [AdminNavigationController::class, 'update'])->middleware('permission:navigation.manage');
    Route::delete('/navigation/{navigation}', [AdminNavigationController::class, 'destroy'])->middleware('permission:navigation.manage');
    Route::get('/media', [AdminMediaController::class, 'index'])->middleware('permission:media.manage');
    Route::post('/media', [AdminMediaController::class, 'store'])->middleware('permission:media.manage');
    Route::patch('/media/{media}', [AdminMediaController::class, 'update'])->middleware('permission:media.manage');
    Route::delete('/media/{media}', [AdminMediaController::class, 'destroy'])->middleware('permission:media.manage');
    Route::get('/users', [AdminUserController::class, 'index'])->middleware('permission:users.manage');
    Route::get('/roles', [AdminUserController::class, 'roles'])->middleware('permission:users.manage');
    Route::post('/users', [AdminUserController::class, 'store'])->middleware('permission:users.manage');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->middleware('permission:users.manage');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->middleware('permission:users.manage');
    Route::get('/audit-logs', AdminAuditLogController::class)->middleware('permission:audit.read');
    Route::get('/content/{resource}', [AdminContentController::class, 'index']);
    Route::post('/content/{resource}', [AdminContentController::class, 'store']);
    Route::get('/content/{resource}/{content}', [AdminContentController::class, 'show']);
    Route::match(['put', 'patch'], '/content/{resource}/{content}', [AdminContentController::class, 'update']);
    Route::post('/content/{resource}/{content}/publish', [AdminContentController::class, 'publish']);
    Route::post('/content/{resource}/{content}/unpublish', [AdminContentController::class, 'unpublish']);
    Route::delete('/content/{resource}/{content}', [AdminContentController::class, 'destroy']);
    Route::get('/pages', [AdminPageController::class, 'index'])->middleware('permission:pages.read');
    Route::post('/pages', [AdminPageController::class, 'store'])->middleware('permission:pages.manage');
    Route::get('/pages/{page}', [AdminPageController::class, 'show'])->middleware('permission:pages.read');
    Route::put('/pages/{page}', [AdminPageController::class, 'update'])->middleware('permission:pages.manage');
    Route::post('/pages/{page}/publish', [AdminPageController::class, 'publish'])->middleware('permission:pages.publish');
    Route::post('/pages/{page}/unpublish', [AdminPageController::class, 'unpublish'])->middleware('permission:pages.publish');
    Route::get('/pages/{page}/revisions', [AdminPageController::class, 'revisions'])->middleware('permission:pages.read');
    Route::post('/pages/{page}/revisions/{revision}/restore', [AdminPageController::class, 'restoreRevision'])->middleware('permission:pages.manage');
});
