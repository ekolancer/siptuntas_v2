<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardRecapController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\HistoricalFindingImportController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\ConfirmSensitiveAction;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/impersonasi', [ImpersonationController::class, 'index'])->name('impersonation.index');
    Route::post('/impersonasi', [ImpersonationController::class, 'start'])->middleware('throttle:5,1')->name('impersonation.start');
    Route::delete('/impersonasi', [ImpersonationController::class, 'end'])->name('impersonation.end');
    Route::delete('/administrasi/{resource}/{id}', [AdministrationController::class, 'destroy'])->whereNumber('id')->name('admin.destroy');
    Route::delete('/laporan/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');
    Route::delete('/temuan/{finding}', [FindingController::class, 'destroy'])->name('findings.destroy');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{notification}/dibaca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::redirect('/dashboard', '/dasbor');
    Route::get('/dasbor', DashboardController::class)->name('dashboard');
    Route::get('/dasbor/rekapitulasi', DashboardRecapController::class)->name('dashboard.recap');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan/impor-historis/pratinjau', [HistoricalFindingImportController::class, 'preview'])->middleware('throttle:10,1')->name('reports.historical_import.preview');
    Route::post('/laporan/impor-historis', [HistoricalFindingImportController::class, 'commit'])->middleware('throttle:3,1')->name('reports.historical_import.commit');
    Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/laporan/tambah', [ReportController::class, 'create'])->name('reports.create');
    Route::get('/laporan/{report}/correct', [ReportController::class, 'edit'])->name('reports.edit');
    Route::get('/laporan/{report}/temuan/tambah', [FindingController::class, 'create'])->name('findings.create');
    Route::get('/temuan/{finding}/correct', [FindingController::class, 'edit'])->name('findings.edit');
    Route::get('/temuan/{finding}/saran/tambah', [FindingController::class, 'createRecommendation'])->name('recommendations.create');
    Route::post('/temuan/{finding}/saran', [FindingController::class, 'storeRecommendation'])->name('recommendations.store');
    Route::get('/temuan/{finding}/saran/{recommendation}/correct', [FindingController::class, 'editRecommendation'])->name('recommendations.edit');
    Route::post('/temuan/{finding}/saran/{recommendation}/correct', [FindingController::class, 'correctRecommendation'])->name('recommendations.correct');
    Route::get('/laporan/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::post('/laporan/{report}/temuan', [FindingController::class, 'store'])->name('findings.store');
    foreach (['close', 'reopen', 'correct'] as $action) {
        Route::post('/laporan/{report}/'.$action, [ReportController::class, $action])->name('reports.'.$action);
    }
    Route::post('/laporan/{report}/surat-pernyataan', [ReportController::class, 'uploadStatement'])->name('reports.statement.upload');
    Route::get('/laporan/{report}/surat-pernyataan/{statement}/unduh', [ReportController::class, 'downloadStatement'])->name('reports.statement.download');
    Route::post('/temuan/{finding}/kembalikan-verifikator', [FindingController::class, 'returnToVerifier'])->name('findings.return_to_verifier');
    Route::get('/temuan/{finding}', [FindingController::class, 'show'])->name('findings.show');
    foreach (['review', 'finalize', 'correct', 'reassign'] as $action) {
        Route::post('/temuan/{finding}/'.$action, [FindingController::class, $action])->name('findings.'.$action);
    }
    Route::post('/temuan/{finding}/bukti', [EvidenceController::class, 'store'])->name('evidence.store');
    Route::get('/bukti/{attachment}/unduh', [EvidenceController::class, 'download'])->name('evidence.download');
    Route::get('/ekspor', [ExportController::class, 'index'])->name('exports.index');
    Route::get('/ekspor/{export}', [ExportController::class, 'status'])->name('exports.status');
    Route::post('/ekspor', [ExportController::class, 'store'])->name('exports.store');
    Route::get('/ekspor/{export}/unduh', [ExportController::class, 'download'])->name('exports.download');
    Route::get('/administrasi/{resource}', [AdministrationController::class, 'index'])->name('admin.index');
    Route::post('/administrasi/verifier-teams', [AdministrationController::class, 'saveVerifierTeam'])->name('admin.verifier-teams.store');
    Route::put('/administrasi/verifier-teams/{id}', [AdministrationController::class, 'updateVerifierTeam'])->whereNumber('id')->name('admin.verifier-teams.update');
    Route::delete('/administrasi/verifier-teams/{id}', [AdministrationController::class, 'destroyVerifierTeam'])->whereNumber('id')->name('admin.verifier-teams.destroy');
    Route::post('/administrasi/{resource}', [AdministrationController::class, 'store'])->name('admin.store');
    Route::put('/administrasi/{resource}/{id}', [AdministrationController::class, 'update'])->whereNumber('id')->name('admin.update');
    Route::post('/administrasi/{resource}/{id}/arsipkan', [AdministrationController::class, 'archive'])->whereNumber('id')->name('admin.archive');
    Route::put('/administrasi/peran/{id}/izin', [AdministrationController::class, 'rolePermissions'])->whereNumber('id')->middleware(ConfirmSensitiveAction::class)->name('admin.role_permissions');
    Route::post('/administrasi/pengguna/{user}/akses', [AdministrationController::class, 'assignAccess'])->whereNumber('user')->middleware(ConfirmSensitiveAction::class)->name('admin.assign_access');
    Route::post('/administrasi/pengguna/{id}/atur-ulang-sandi', [AdministrationController::class, 'resetPassword'])->whereNumber('id')->middleware(ConfirmSensitiveAction::class)->name('admin.reset_password');
    Route::post('/administrasi/pengguna/{id}/atur-ulang-totp', [AdministrationController::class, 'resetTotp'])->whereNumber('id')->middleware(ConfirmSensitiveAction::class)->name('admin.reset_totp');
    Route::get('/operasional', [OperationsController::class, 'index'])->name('operations.index');
    Route::get('/operasional/audit', [OperationsController::class, 'audit'])->name('operations.audit');
    Route::get('/operasional/audit/ekspor', [OperationsController::class, 'exportAudit'])->name('operations.audit_export');
    Route::get('/operasional/log/ekspor', [OperationsController::class, 'exportSystemLogs'])->name('operations.logs_export');
    Route::get('/operasional/log', [OperationsController::class, 'systemLogs'])->name('operations.logs');
    Route::get('/pengaturan/aplikasi', [OperationsController::class, 'settings'])->name('platform.settings');
    Route::put('/pengaturan/aplikasi', [OperationsController::class, 'updateSettings'])->middleware('password.confirm')->name('platform.update');
    Route::post('/pengaturan/aplikasi/uji-smtp', [OperationsController::class, 'testSmtp'])->middleware('throttle:3,1')->middleware('password.confirm')->name('platform.smtp_test');
});

require __DIR__.'/settings.php';
