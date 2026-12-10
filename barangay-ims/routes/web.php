<?php

use App\Http\Controllers\Auth\ClientRegistrationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\BlotterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\Portal\PortalAnnouncementController;
use App\Http\Controllers\Portal\PortalController;
use App\Http\Controllers\Portal\PortalRequestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResidentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\GeneratedDocumentController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

// Shared-host scheduler trigger (InfinityFree has no cron). Disabled unless a
// token is configured; see config/deploy.php and the README section
// "Shared hosts without CLI".
Route::get('/scheduler/run', function (Illuminate\Http\Request $request) {
    $token = (string) config('deploy.scheduler_token');
    $provided = $request->query('token');

    if ($token === '' || ! is_string($provided) || ! hash_equals($token, $provided)) {
        abort(404);
    }

    Artisan::call('schedule:run');

    return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
})->name('scheduler.run');

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    // Residents can create their own accounts here (pending until a secretary
    // links and activates them). The secretary can also create a linked,
    // active account directly from a resident record — see residents.account
    // below. There is still no generic staff-side user creation (/users).
    Route::get('/portal/register', [ClientRegistrationController::class, 'create'])->name('portal.register');
    Route::post('/portal/register', [ClientRegistrationController::class, 'store'])->name('portal.register.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Resident (client) self-service portal. Clients are blocked from the
    // staff routes by the staff-only role checks in the policies/gates.
    Route::middleware('role:client')->prefix('portal')->name('portal.')->group(function () {
        Route::get('/', [PortalController::class, 'index'])->name('dashboard');
        Route::get('/requests', [PortalRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/create', [PortalRequestController::class, 'create'])->name('requests.create');
        Route::post('/requests', [PortalRequestController::class, 'store'])->name('requests.store');
        Route::get('/requests/{document}', [PortalRequestController::class, 'show'])->name('requests.show');
        Route::patch('/requests/{document}/cancel', [PortalRequestController::class, 'cancel'])->name('requests.cancel');
        Route::get('/announcements', [PortalAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('/announcements/{announcement}', [PortalAnnouncementController::class, 'show'])->name('announcements.show');
    });

    Route::resource('residents', ResidentController::class);
    Route::resource('households', HouseholdController::class);
    Route::resource('blotters', BlotterController::class);

    Route::resource('announcements', AnnouncementController::class);
    Route::patch('/announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->name('announcements.publish');
    Route::patch('/announcements/{announcement}/unpublish', [AnnouncementController::class, 'unpublish'])->name('announcements.unpublish');

    // Document requests are recorded once and then work through their status flow
    // (approve / release / cancel). Editing and deleting are deliberately not
    // available: a mistaken request is cancelled and recreated so the audit trail
    // stays clean.
    Route::resource('documents', DocumentController::class)
        ->only(['index', 'create', 'store', 'show']);

    Route::patch('/documents/{document}/approve', [DocumentController::class, 'approve'])->name('documents.approve');
    Route::patch('/documents/{document}/release', [DocumentController::class, 'release'])->name('documents.release');
    Route::patch('/documents/{document}/cancel', [DocumentController::class, 'cancel'])->name('documents.cancel');
    Route::get('/documents/{document}/preview', [GeneratedDocumentController::class, 'preview'])->name('documents.preview');
    Route::get('/documents/{document}/pdf', [GeneratedDocumentController::class, 'pdf'])->name('documents.generated-pdf');

    // Document types are reference data: add or remove only. Editing was removed
    // (no status toggle, no fee edits after the fact) — see the policy.
    Route::resource('document-types', DocumentTypeController::class)
        ->only(['index', 'create', 'store', 'destroy']);

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/residents', [ReportController::class, 'residents'])->name('residents');
        Route::get('/blotters', [ReportController::class, 'blotters'])->name('blotters');
        Route::get('/documents', [ReportController::class, 'documents'])->name('documents');
    });

    Route::prefix('exports')->name('exports.')->group(function () {
        Route::get('/residents/pdf', [ExportController::class, 'residentsPdf'])->name('residents.pdf');
        Route::get('/blotters/pdf', [ExportController::class, 'blottersPdf'])->name('blotters.pdf');
        Route::get('/documents/pdf', [ExportController::class, 'documentsPdf'])->name('documents.pdf');
        Route::get('/residents/excel', [ExportController::class, 'residentsExcel'])->name('residents.excel');
        Route::get('/households/excel', [ExportController::class, 'householdsExcel'])->name('households.excel');
        Route::get('/blotters/excel', [ExportController::class, 'blottersExcel'])->name('blotters.excel');
        Route::get('/documents/excel', [ExportController::class, 'documentsExcel'])->name('documents.excel');
    });

    Route::middleware('role:secretary')->group(function () {
        Route::get('/users-residents-search', [UserController::class, 'searchResidents'])->name('users.residents.search');
        Route::patch('/users/{user}/link-resident', [UserController::class, 'linkResident'])->name('users.link-resident');
        Route::delete('/users/{user}/link-resident', [UserController::class, 'unlinkResident'])->name('users.unlink-resident');
        Route::post('/users/{user}/resident-from-application', [UserController::class, 'createResidentFromApplication'])->name('users.resident-from-application');
        // Create a portal login for an existing resident. Only reachable from
        // that resident's record, and only while they have no account yet.
        Route::get('/residents/{resident}/account/create', [ResidentController::class, 'createAccount'])->name('residents.account.create');
        Route::post('/residents/{resident}/account', [ResidentController::class, 'storeAccount'])->name('residents.account.store');
        Route::resource('users', UserController::class)->except(['show', 'create', 'store']);
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::resource('document-templates', DocumentTemplateController::class)->except(['show', 'destroy']);
    });
});
