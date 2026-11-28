<?php
use App\Http\Controllers\{DashboardController, AccountController, SupplierController, InvoiceController, ReceiptController, ReportController};
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;

// Wrap in ->middleware('auth') once you install your auth scaffolding (Breeze, your existing one, etc.)
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout'); 
Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('accounts', AccountController::class)->except('show');
    Route::resource('suppliers', SupplierController::class)->except('show');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::resource('receipts', ReceiptController::class)->only(['index', 'store', 'show', 'destroy']);
    Route::get('suppliers/{supplier}/open-invoices', [ReceiptController::class, 'openInvoices'])->name('suppliers.open-invoices');
    Route::get('reports/statement', [ReportController::class, 'statement'])->name('reports.statement');
    Route::get('reports/balances', [ReportController::class, 'balances'])->name('reports.balances');
});