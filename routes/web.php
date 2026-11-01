<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPortalController::class, 'index'])->name('home');
Route::get('/published/documents/{document}/download', [PublicPortalController::class, 'document'])->whereNumber('document')->name('published.documents.download');
Route::get('/portal/{resource}', [ContentController::class, 'publicIndex'])->name('portal.index');
Route::get('/portal/{resource}/{id}', [ContentController::class, 'publicShow'])->whereNumber('id')->name('portal.show');
Route::get('/content/files/{asset}', [ContentController::class, 'download'])->whereNumber('asset')->name('content.download');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->whereNumber('report')->name('reports.show');
    Route::post('/reports/{report}/findings', [FindingController::class, 'store'])->whereNumber('report')->name('findings.store');
    foreach (['close', 'reopen', 'correct'] as $action) {
        Route::post('/reports/{report}/'.$action, [ReportController::class, $action])->whereNumber('report')->name('reports.'.$action);
    }
    Route::post('/reports/{report}/statement', [ReportController::class, 'uploadStatement'])->whereNumber('report')->name('reports.statement.upload');
    Route::get('/reports/{report}/statements/{statement}/download', [ReportController::class, 'downloadStatement'])->whereNumber(['report', 'statement'])->name('reports.statement.download');
    Route::post('/findings/{finding}/return-to-verifier', [FindingController::class, 'returnToVerifier'])->whereNumber('finding')->name('findings.return_to_verifier');
    Route::get('/findings/{finding}', [FindingController::class, 'show'])->whereNumber('finding')->name('findings.show');
    foreach (['review', 'finalize', 'correct', 'reassign'] as $action) {
        Route::post('/findings/{finding}/'.$action, [FindingController::class, $action])->whereNumber('finding')->name('findings.'.$action);
    }
    Route::post('/findings/{finding}/evidence', [EvidenceController::class, 'store'])->whereNumber('finding')->name('evidence.store');
    Route::get('/evidence/{attachment}/download', [EvidenceController::class, 'download'])->whereNumber('attachment')->name('evidence.download');
    Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
    Route::post('/exports', [ExportController::class, 'store'])->name('exports.store');
    Route::get('/exports/{export}/download', [ExportController::class, 'download'])->whereNumber('export')->name('exports.download');
    Route::get('/admin/{resource}', [AdministrationController::class, 'index'])->name('admin.index');
    Route::post('/admin/{resource}', [AdministrationController::class, 'store'])->name('admin.store');
    Route::put('/admin/{resource}/{id}', [AdministrationController::class, 'update'])->whereNumber('id')->name('admin.update');
    Route::post('/admin/{resource}/{id}/archive', [AdministrationController::class, 'archive'])->whereNumber('id')->name('admin.archive');
    Route::put('/admin/roles/{id}/permissions', [AdministrationController::class, 'rolePermissions'])->whereNumber('id')->middleware('password.confirm')->name('admin.role_permissions');
    Route::post('/admin/users/{user}/access', [AdministrationController::class, 'assignAccess'])->whereNumber('user')->middleware('password.confirm')->name('admin.assign_access');
    Route::post('/admin/users/{id}/reset-password', [AdministrationController::class, 'resetPassword'])->whereNumber('id')->middleware('password.confirm')->name('admin.reset_password');
    Route::post('/admin/users/{id}/reset-totp', [AdministrationController::class, 'resetTotp'])->whereNumber('id')->middleware('password.confirm')->name('admin.reset_totp');
    Route::get('/content/correspondence/export', [ContentController::class, 'exportCorrespondence'])->name('content.correspondence_export');
    Route::get('/content/{resource}', [ContentController::class, 'index'])->name('content.index');
    Route::post('/content/{resource}', [ContentController::class, 'store'])->name('content.store');
    Route::put('/content/{resource}/{id}', [ContentController::class, 'update'])->whereNumber('id')->name('content.update');
    Route::post('/content/{resource}/{id}/archive', [ContentController::class, 'archive'])->whereNumber('id')->name('content.archive');
    Route::get('/assets/{asset}/download', [ContentController::class, 'download'])->whereNumber('asset')->name('assets.download');
    Route::get('/operations', [OperationsController::class, 'index'])->name('operations.index');
    Route::get('/operations/audit', [OperationsController::class, 'audit'])->name('operations.audit');
    Route::get('/operations/audit/export', [OperationsController::class, 'exportAudit'])->name('operations.audit_export');
    Route::get('/operations/logs/export', [OperationsController::class, 'exportSystemLogs'])->name('operations.logs_export');
    Route::get('/operations/logs', [OperationsController::class, 'systemLogs'])->name('operations.logs');
    Route::get('/platform/settings', [OperationsController::class, 'settings'])->name('platform.settings');
    Route::put('/platform/settings', [OperationsController::class, 'updateSettings'])->middleware('password.confirm')->name('platform.update');
    Route::post('/platform/settings/test-smtp', [OperationsController::class, 'testSmtp'])->middleware('throttle:3,1')->middleware('password.confirm')->name('platform.smtp_test');
});

require __DIR__.'/settings.php';
