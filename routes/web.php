<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OcrScanController;
use App\Http\Controllers\PresentationController;
use App\Http\Controllers\ProofGalleryController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TransferController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('buku-kas', [LedgerController::class, 'index'])->name('ledger.index');
    Route::get('kas-masuk', [LedgerController::class, 'income'])->name('ledger.income');
    Route::get('kas-keluar', [LedgerController::class, 'expense'])->name('ledger.expense');

    Route::get('transactions/create', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('transactions/check-warnings', [TransactionController::class, 'checkWarnings'])->name('transactions.check-warnings');
    Route::post('transactions', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::post('transactions/{transaction}/void', [TransactionController::class, 'void'])->name('transactions.void');

    Route::get('transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::post('transfers/check-warnings', [TransferController::class, 'checkWarnings'])->name('transfers.check-warnings');
    Route::post('transfers', [TransferController::class, 'store'])->name('transfers.store');

    Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::get('scans/create', [OcrScanController::class, 'create'])->name('scans.create');
    Route::post('scans', [OcrScanController::class, 'store'])->name('scans.store');
    Route::get('scans/{ocrScan}', [OcrScanController::class, 'show'])->name('scans.show');
    Route::post('scans/{ocrScan}/check-warnings', [OcrScanController::class, 'checkWarnings'])->name('scans.check-warnings');
    Route::post('scans/{ocrScan}/confirm', [OcrScanController::class, 'confirm'])->name('scans.confirm');
    Route::delete('scans/{ocrScan}', [OcrScanController::class, 'destroy'])->name('scans.destroy');

    Route::get('laporan/bulanan', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('laporan/bulanan/export', [ReportController::class, 'export'])->name('reports.monthly.export');

    Route::get('galeri-bukti', [ProofGalleryController::class, 'index'])->name('gallery.index');
    Route::get('presentasi', [PresentationController::class, 'index'])->name('presentation.index');

    Route::get('anggaran', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('anggaran', [BudgetController::class, 'store'])->name('budgets.store');
    Route::post('anggaran/salin-sebelumnya', [BudgetController::class, 'copyPrevious'])->name('budgets.copy-previous');
    Route::delete('anggaran/{budget}', [BudgetController::class, 'destroy'])->name('budgets.destroy');

    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifikasi/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('notifikasi/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-logs.index');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

if (app()->isLocal()) {
    Route::get('ui-kit', fn () => Inertia::render('dev/UiKit'))->name('dev.ui-kit');
}
