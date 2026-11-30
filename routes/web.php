<?php
use App\Http\Controllers\{DashboardController, AccountController, SupplierController, InvoiceController, ReceiptController, ReportController};
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\{GlReportController, JournalController};

// Wrap in ->middleware('auth') once you install your auth scaffolding (Breeze, your existing one, etc.)
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout'); 
Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('accounts', AccountController::class)->except('show');
    Route::resource('suppliers', SupplierController::class)->except('show');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('invoices/{invoice}/reverse', [InvoiceController::class, 'reverse'])->name('invoices.reverse');

    Route::resource('receipts', ReceiptController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('receipts/{receipt}/reverse', [ReceiptController::class, 'reverse'])->name('receipts.reverse');

    Route::resource('credit-notes', CreditNoteController::class)
        ->parameters(['credit-notes' => 'creditNote'])->only(['index', 'store', 'update']);
    Route::post('credit-notes/{creditNote}/reverse', [CreditNoteController::class, 'reverse'])->name('credit-notes.reverse');
    Route::get('suppliers/{supplier}/open-invoices', [ReceiptController::class, 'openInvoices'])->name('suppliers.open-invoices');
    Route::get('reports/statement', [ReportController::class, 'statement'])->name('reports.statement');
    Route::get('reports/balances', [ReportController::class, 'balances'])->name('reports.balances');
    Route::prefix('gl')->name('gl.')->group(function () {
        Route::get('trial-balance', [GlReportController::class, 'trialBalance'])->name('trial-balance');
        Route::get('balance-sheet', [GlReportController::class, 'balanceSheet'])->name('balance-sheet');
        Route::get('profit-loss', [GlReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('cash-flow', [GlReportController::class, 'cashFlow'])->name('cash-flow');
        Route::get('ledger', [GlReportController::class, 'ledger'])->name('ledger');
    });
    Route::get('journals', [JournalController::class, 'index'])->name('journals.index');
    Route::post('journals', [JournalController::class, 'store'])->name('journals.store');
    Route::post('journals/{journal}/reverse', [JournalController::class, 'reverse'])->name('journals.reverse');    
});