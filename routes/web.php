<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvidenceController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FindingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupportAssetController;
use App\Http\Middleware\ConfirmSensitiveAction;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('auth')->group(function () {
    Route::delete('/administrasi/{resource}/{id}', [AdministrationController::class, 'destroy'])->whereNumber('id')->name('admin.destroy');
    Route::delete('/laporan/{report}', [ReportController::class, 'destroy'])->whereNumber('report')->name('reports.destroy');
    Route::delete('/temuan/{finding}', [FindingController::class, 'destroy'])->whereNumber('finding')->name('findings.destroy');
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifikasi/{notification}/dibaca', [NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read_all');
    Route::redirect('/dashboard', '/dasbor');
    Route::get('/dasbor', DashboardController::class)->name('dashboard');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/laporan', [ReportController::class, 'store'])->name('reports.store');
    Route::get('/laporan/{report}', [ReportController::class, 'show'])->whereNumber('report')->name('reports.show');
    Route::post('/laporan/{report}/temuan', [FindingController::class, 'store'])->whereNumber('report')->name('findings.store');
    foreach (['close', 'reopen', 'correct'] as $action) {
        Route::post('/laporan/{report}/'.$action, [ReportController::class, $action])->whereNumber('report')->name('reports.'.$action);
    }
    Route::post('/laporan/{report}/surat-pernyataan', [ReportController::class, 'uploadStatement'])->whereNumber('report')->name('reports.statement.upload');
    Route::get('/laporan/{report}/surat-pernyataan/{statement}/unduh', [ReportController::class, 'downloadStatement'])->whereNumber(['report', 'statement'])->name('reports.statement.download');
    Route::post('/temuan/{finding}/kembalikan-verifikator', [FindingController::class, 'returnToVerifier'])->whereNumber('finding')->name('findings.return_to_verifier');
    Route::get('/temuan/{finding}', [FindingController::class, 'show'])->whereNumber('finding')->name('findings.show');
    foreach (['review', 'finalize', 'correct', 'reassign'] as $action) {
        Route::post('/temuan/{finding}/'.$action, [FindingController::class, $action])->whereNumber('finding')->name('findings.'.$action);
    }
    Route::post('/temuan/{finding}/bukti', [EvidenceController::class, 'store'])->whereNumber('finding')->name('evidence.store');
    Route::get('/bukti/{attachment}/unduh', [EvidenceController::class, 'download'])->whereNumber('attachment')->name('evidence.download');
    Route::get('/ekspor', [ExportController::class, 'index'])->name('exports.index');
    Route::get('/ekspor/{export}', [ExportController::class, 'status'])->whereNumber('export')->name('exports.status');
    Route::post('/ekspor', [ExportController::class, 'store'])->name('exports.store');
    Route::get('/ekspor/{export}/unduh', [ExportController::class, 'download'])->whereNumber('export')->name('exports.download');
    Route::get('/administrasi/{resource}', [AdministrationController::class, 'index'])->name('admin.index');
    Route::post('/administrasi/{resource}', [AdministrationController::class, 'store'])->name('admin.store');
    Route::put('/administrasi/{resource}/{id}', [AdministrationController::class, 'update'])->whereNumber('id')->name('admin.update');
    Route::post('/administrasi/{resource}/{id}/arsipkan', [AdministrationController::class, 'archive'])->whereNumber('id')->name('admin.archive');
    Route::put('/administrasi/peran/{id}/izin', [AdministrationController::class, 'rolePermissions'])->whereNumber('id')->middleware(ConfirmSensitiveAction::class)->name('admin.role_permissions');
    Route::post('/administrasi/pengguna/{user}/akses', [AdministrationController::class, 'assignAccess'])->whereNumber('user')->middleware(ConfirmSensitiveAction::class)->name('admin.assign_access');
    Route::post('/administrasi/pengguna/{id}/atur-ulang-sandi', [AdministrationController::class, 'resetPassword'])->whereNumber('id')->middleware(ConfirmSensitiveAction::class)->name('admin.reset_password');
    Route::post('/administrasi/pengguna/{id}/atur-ulang-totp', [AdministrationController::class, 'resetTotp'])->whereNumber('id')->middleware(ConfirmSensitiveAction::class)->name('admin.reset_totp');
    Route::get('/berkas/{asset}', [SupportAssetController::class, 'download'])->whereNumber('asset')->name('assets.download');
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
