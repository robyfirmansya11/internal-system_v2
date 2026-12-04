<?php

use App\Http\Controllers\FormCutiController;
use App\Http\Controllers\LateWorkingReportController;
use App\Http\Controllers\OvertimeReportController;
use App\Http\Controllers\PerjalananDinasPdfController;
use App\Http\Controllers\SuratPerintahBayarPdfController;
use App\Http\Controllers\NotaPenggantianBiayaPdfController;
use App\Http\Controllers\MealClaimPdfController;
use App\Http\Controllers\PrivateDocumentController;
use Illuminate\Support\Facades\Route;

Route::post('/language', \App\Http\Controllers\LocaleController::class)->name('locale.update');

Route::match(['GET', 'POST'], '/email-approval/{token}', \App\Http\Controllers\EmailApprovalController::class)->middleware(['signed', 'throttle:30,1'])->name('portal.email-approval');

Route::get('/', \App\Http\Controllers\PortalController::class)->name('portal.dashboard');

Route::controller(\App\Http\Controllers\PortalAuthController::class)->name('portal.')->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:5,1')->name('login.store');
    Route::get('/register', 'showRegister')->name('register');
    Route::post('/register', 'register')->middleware('throttle:5,1')->name('register.store');
    Route::post('/logout', 'logout')->name('logout');
});

// Keep signed links in previously delivered email valid at their original URL.
Route::match(['GET', 'POST'], '/tailadmin/email-approval/{token}', \App\Http\Controllers\EmailApprovalController::class)
    ->middleware(['signed', 'throttle:30,1']);

// Preserve bookmarks and submitted forms from both earlier portal prefixes.
foreach (['portal', 'tailadmin'] as $legacyPrefix) {
    Route::match(['GET', 'HEAD', 'POST'], '/'.$legacyPrefix.'/{path?}', function (\Illuminate\Http\Request $request, ?string $path = null) {
        $target = '/'.ltrim($path ?? '', '/');
        if ($query = $request->getQueryString()) $target .= '?'.$query;
        return redirect($target, $request->isMethod('POST') ? 307 : 302);
    })->where('path', '.*');
}

// -------------------------------------------------------
// SURAT PERINTAH BAYAR PDF
// -------------------------------------------------------

Route::middleware(['auth'])->group(function () {
    Route::get('/documents/verify/{type}/{id}', \App\Http\Controllers\DocumentVerificationController::class)->whereNumber('id')->name('documents.verify');
    Route::get('/private-documents/register-surats/{letter}/attachment', [PrivateDocumentController::class, 'registeredLetterAttachment'])->name('private.register-letter-attachment');
    Route::get('/late-permits/{record}/pdf', [\App\Http\Controllers\IndividualRequestPdfController::class, 'late'])->name('late-permit.pdf');
    Route::get('/overtime-requests/{record}/pdf', [\App\Http\Controllers\IndividualRequestPdfController::class, 'overtime'])->name('overtime-request.pdf');
    Route::get('/private-documents/users/{user}/{field}', [PrivateDocumentController::class, 'userDocument'])->name('private.user-document');
    Route::get('/private-documents/cuti/{cuti}', [PrivateDocumentController::class, 'leaveAttachment'])->name('private.leave-attachment');
    Route::get('/private-documents/attendance/{attendance}/{field}', [PrivateDocumentController::class, 'attendancePhoto'])->name('private.attendance-photo');
    Route::get('/private-documents/meal-claim-items/{item}/receipt', [PrivateDocumentController::class, 'mealClaimReceipt'])->name('private.meal-claim-receipt');
    Route::get('/surat-perintah-bayar/{id}/pdf', [SuratPerintahBayarPdfController::class, 'download'])
        ->name('spb.pdf');
    Route::get('/nota-penggantian-biaya/{notaPenggantianBiaya}/pdf', [NotaPenggantianBiayaPdfController::class, 'stream'])
        ->name('nota-penggantian-biaya.pdf');
    Route::get('/meal-claims/{mealClaim}/pdf', [MealClaimPdfController::class, 'stream'])
        ->name('meal-claim.pdf');
});

Route::middleware(['auth'])->get('/overtime-report/pdf', [OvertimeReportController::class, 'exportPdf'])
    ->name('overtime.report.pdf');

Route::middleware(['auth'])->get('/overtime-report/excel', [OvertimeReportController::class, 'exportExcel'])
    ->name('overtime.report.excel');

// -------------------------------------------------------
// PERJALANAN DINAS PDF
// -------------------------------------------------------

Route::middleware(['auth'])->get('/perjalanan-dinas/{id}/pdf',
    [App\Http\Controllers\PerjalananDinasPdfController::class, 'stream']
)->name('perjalanan-dinas.pdf');

Route::middleware(['auth'])->get(
    '/perjalanan-dinas/{record}/export-pdf',
    [PerjalananDinasPdfController::class, 'stream']
)->name('perjalanan-dinas.export-pdf');

// -------------------------------------------------------
// CUTI PDF
// -------------------------------------------------------

Route::middleware(['auth'])->get('/cuti/print/{id}', [FormCutiController::class, 'print'])
    ->name('cuti.print');

// -------------------------------------------------------
// PERMOHONAN STEMPEL PDF
// -------------------------------------------------------

Route::middleware(['auth'])->get('/permohonan-stempel/print/{id}',
    [App\Http\Controllers\PermohonanStempelPdfController::class, 'print']
)->name('permohonan-stempel.print');

// -------------------------------------------------------
// KASBON PDF
// -------------------------------------------------------

Route::middleware(['auth'])->get('/kasbon/{id}/pdf',
    [App\Http\Controllers\KasbonPdfController::class, 'stream']
)->name('kasbon.pdf');

// -------------------------------------------------------
// LATE WORKING REPORT PDF
// -------------------------------------------------------
Route::middleware(['auth'])->get('/late-working/report/pdf',
    [LateWorkingReportController::class, 'exportPdf'])
    ->name('late-working.report.pdf');

// Export Absensi Excel
Route::middleware(['auth'])->get(
    '/attendance/export',
    [\App\Http\Controllers\AttendanceExportController::class, 'export']
)->name('attendance.export');

Route::middleware('auth')->prefix('notifications')->name('portal.notifications.')->controller(\App\Http\Controllers\PortalNotificationController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/read-all', 'readAll')->name('read-all');
    Route::post('/{id}/read', 'read')->name('read');
});

Route::middleware('auth')->prefix('petty-cash')->name('petty-cash.')->controller(\App\Http\Controllers\PettyCashController::class)->group(function(){
 Route::post('/transactions','store')->middleware('throttle:30,1')->name('store');
 Route::get('/receipts/{entry}','receipt')->name('receipt');
 Route::get('/export','export')->name('export');
});

Route::get('/payment-applications/{record}/receipt', \App\Http\Controllers\PaymentReceiptController::class)->middleware('auth')->name('spb.payment-receipt');
