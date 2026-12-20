<?php
use App\Http\Controllers\{DashboardController, AccountController, SupplierController, InvoiceController, ReceiptController, ReportController,PayablesReportController};
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\{GlReportController, JournalController};
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ClaimImportController;
use App\Http\Controllers\ClaimLedgerController;
use App\Http\Controllers\InsuranceController;
use App\Http\Controllers\RemittanceController;
use App\Http\Controllers\BankingController;
use App\Http\Controllers\PettyCashController;
use App\Http\Controllers\DebtorController;
use App\Http\Controllers\DebtorLedgerController;
use App\Http\Controllers\ReceivableInvoiceController;
use App\Http\Controllers\ReceivableReceiptController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\UserActivityController;
use App\Http\Controllers\RoleController;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\TrackActivity;
use App\Http\Controllers\BankEntryController;
use App\Http\Controllers\BankReconciliationController;
use App\Http\Controllers\CashierShiftController;


// Wrap in ->middleware('auth') once you install your auth scaffolding (Breeze, your existing one, etc.)
Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout'); 

// Forgot / reset password (for people who are signed out)
Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [PasswordResetController::class, 'forgot'])->name('hospital.forgot');
    Route::post('/forgot-password', [PasswordResetController::class, 'send'])->middleware('throttle:5,1')->name('hospital.forgot.send');
});
// Reset page also works if someone is still signed in on that browser
Route::get('/reset-password/{token}', [PasswordResetController::class, 'form'])->name('hospital.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('hospital.reset.save');

Route::middleware(['auth'])->group(function () {
    Route::post('/sign-out', [AccountController::class, 'logout'])->name('hospital.logout');
    Route::get('/account/password', [AccountController::class, 'password'])->name('account.password');
    Route::post('/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/admin/users', [UserActivityController::class, 'users'])->name('admin.users');
    Route::post('/admin/users/{user}/reset-link', [UserActivityController::class, 'resetLink'])->name('admin.users.reset');
    Route::post('/admin/users/{user}/role', [UserActivityController::class, 'setRole'])->name('admin.users.role');
    Route::get('/admin/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/admin/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/admin/roles/{role}', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/admin/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/admin/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::get('/admin/activity', [UserActivityController::class, 'activity'])->name('admin.activity');
    Route::get('/admin/status', [UserActivityController::class, 'status'])->name('admin.status');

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
    // Settings and Lookups 
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/setup/{slug}', [LookupController::class, 'index'])->name('lookups.index');
    Route::post('/setup/{slug}', [LookupController::class, 'store'])->name('lookups.store');
    Route::put('/setup/{slug}/{id}', [LookupController::class, 'update'])->name('lookups.update');

    Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger.index');

    Route::get('/insurances', [InsuranceController::class, 'index'])->name('insurances.index');
    Route::post('/insurances', [InsuranceController::class, 'store'])->name('insurances.store');
    Route::put('/insurances/{id}', [InsuranceController::class, 'update'])->name('insurances.update');

    Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
    Route::post('/claims', [ClaimController::class, 'store'])->name('claims.store');
    Route::post('/claims/{claim}/reverse', [ClaimController::class, 'reverse'])->name('claims.reverse');
    Route::get('/patients/lookup', [ClaimController::class, 'patientLookup'])->name('patients.lookup');

    // Excel upload: template route must come before {batch}
    Route::get('/claims/import', [ClaimImportController::class, 'create'])->name('claims.import.create');
    Route::get('/claims/import/template', [ClaimImportController::class, 'template'])->name('claims.import.template');
    Route::post('/claims/import', [ClaimImportController::class, 'store'])->name('claims.import.store');
    Route::get('/claims/import/{batch}', [ClaimImportController::class, 'show'])->name('claims.import.show');
    Route::post('/claims/import/{batch}/post', [ClaimImportController::class, 'post'])->name('claims.import.post');
    Route::delete('/claims/import/{batch}', [ClaimImportController::class, 'discard'])->name('claims.import.discard');

    Route::get('/remittances', [RemittanceController::class, 'index'])->name('remittances.index');
    Route::get('/remittances/create', [RemittanceController::class, 'create'])->name('remittances.create');
    Route::post('/remittances', [RemittanceController::class, 'store'])->name('remittances.store');
    Route::get('/remittances/{remittance}', [RemittanceController::class, 'show'])->name('remittances.show');
    Route::post('/remittances/{remittance}/reverse', [RemittanceController::class, 'reverse'])->name('remittances.reverse');

    Route::get('/ledger/patient', [ClaimLedgerController::class, 'patient'])->name('ledger.patient');
    Route::get('/ledger/insurer', [ClaimLedgerController::class, 'insurer'])->name('ledger.insurer');

    // Petty cash. {voucher} binds to PettyCashVoucher.
    Route::get('/petty-cash', [PettyCashController::class, 'index'])->name('petty-cash.index');
    Route::post('/petty-cash', [PettyCashController::class, 'store'])->name('petty-cash.store');
    Route::post('/petty-cash/verify', [PettyCashController::class, 'verify'])->name('petty-cash.verify');
    Route::get('/petty-cash/analysis', [PettyCashReportController::class, 'analysis'])->name('petty-cash.analysis');
    Route::get('/petty-cash/{voucher}', [PettyCashController::class, 'show'])->name('petty-cash.show');
    Route::get('/petty-cash/{voucher}/print', [PettyCashController::class, 'print'])->name('petty-cash.print');
    Route::put('/petty-cash/{voucher}', [PettyCashController::class, 'update'])->name('petty-cash.update');
    Route::post('/petty-cash/{voucher}/receipts', [PettyCashController::class, 'receipts'])->name('petty-cash.receipts');
    Route::post('/petty-cash/{voucher}/cancel', [PettyCashController::class, 'cancel'])->name('petty-cash.cancel');
    Route::post('/petty-cash/{voucher}/reverse', [PettyCashController::class, 'reverse'])->name('petty-cash.reverse');

    // Banking. {transfer} binds to BankTransfer.
    Route::get('/banking/transfers', [BankingController::class, 'transfers'])->name('banking.transfers');
    Route::post('/banking/transfers', [BankingController::class, 'store'])->name('banking.store');
    Route::post('/banking/transfers/{transfer}/reverse', [BankingController::class, 'reverse'])->name('banking.reverse');
    Route::get('/banking/cashbooks', [BankingController::class, 'cashbooks'])->name('banking.cashbooks');
    Route::get('/banking/ledger', [BankingController::class, 'ledger'])->name('banking.ledger');

    // Bank entries (interest, charges), bank reconciliation, cashier shifts
    Route::get('/banking/entries', [BankEntryController::class, 'index'])->name('banking.entries.index');
    Route::post('/banking/entries', [BankEntryController::class, 'store'])->name('banking.entries.store');
    Route::post('/banking/entries/{entry}/reverse', [BankEntryController::class, 'reverse'])->name('banking.entries.reverse');

    Route::get('/banking/reconciliation', [BankReconciliationController::class, 'index'])->name('banking.recon.index');
    Route::post('/banking/reconciliation', [BankReconciliationController::class, 'store'])->name('banking.recon.store');
    Route::get('/banking/reconciliation/{reconciliation}', [BankReconciliationController::class, 'show'])->name('banking.recon.show');
    Route::post('/banking/reconciliation/{reconciliation}', [BankReconciliationController::class, 'save'])->name('banking.recon.save');
    Route::get('/banking/reconciliation/{reconciliation}/print', [BankReconciliationController::class, 'print'])->name('banking.recon.print');
    Route::post('/banking/reconciliation/{reconciliation}/reopen', [BankReconciliationController::class, 'reopen'])->name('banking.recon.reopen');
    Route::delete('/banking/reconciliation/{reconciliation}', [BankReconciliationController::class, 'discard'])->name('banking.recon.discard');

    Route::get('/cashier/shifts', [CashierShiftController::class, 'index'])->name('shifts.index');
    Route::get('/cashier/shifts/create', [CashierShiftController::class, 'create'])->name('shifts.create');
    Route::get('/cashier/summary', [CashierShiftController::class, 'summary'])->name('shifts.summary');
    Route::post('/cashier/shifts', [CashierShiftController::class, 'store'])->name('shifts.store');
    Route::get('/cashier/shifts/{shift}/edit', [CashierShiftController::class, 'edit'])->name('shifts.edit');
    Route::put('/cashier/shifts/{shift}', [CashierShiftController::class, 'update'])->name('shifts.update');
    Route::get('/cashier/shifts/{shift}/print', [CashierShiftController::class, 'print'])->name('shifts.print');
    Route::post('/cashier/shifts/{shift}/verify', [CashierShiftController::class, 'verify'])->name('shifts.verify');
    Route::post('/cashier/shifts/{shift}/reverse', [CashierShiftController::class, 'reverse'])->name('shifts.reverse');
    Route::get('/cashier/settings', [CashierShiftController::class, 'settings'])->name('shifts.settings');
    Route::post('/cashier/settings', [CashierShiftController::class, 'saveSettings'])->name('shifts.settings.save');
    Route::post('/cashier/shifts/{shift}/cancel', [CashierShiftController::class, 'cancel'])->name('shifts.cancel');

    // Payables reports (your existing payables routes stay as they are)
    Route::get('/payables/reports/suppliers', [PayablesReportController::class, 'suppliers'])->name('payables.suppliers');
    Route::get('/payables/reports/balances', [PayablesReportController::class, 'balances'])->name('payables.balances');
    Route::get('/payables/reports/ageing', [PayablesReportController::class, 'ageing'])->name('payables.ageing');
    Route::get('/payables/reports/payments', [PayablesReportController::class, 'payments'])->name('payables.payments');
    Route::get('/payables/reports/statement', [PayablesReportController::class, 'statement'])->name('payables.statement');

    // Receivables
    Route::get('/debtors', [DebtorController::class, 'index'])->name('debtors.index');
    Route::post('/debtors', [DebtorController::class, 'store'])->name('debtors.store');
    Route::put('/debtors/{debtor}', [DebtorController::class, 'update'])->name('debtors.update');
    Route::get('/ledger/debtor', [DebtorLedgerController::class, 'index'])->name('ledger.debtor');

    Route::get('/receivables/invoices', [ReceivableInvoiceController::class, 'index'])->name('rinvoices.index');
    Route::get('/receivables/invoices/create', [ReceivableInvoiceController::class, 'create'])->name('rinvoices.create');
    Route::post('/receivables/invoices', [ReceivableInvoiceController::class, 'store'])->name('rinvoices.store');
    Route::get('/receivables/invoices/{invoice}', [ReceivableInvoiceController::class, 'show'])->name('rinvoices.show');
    Route::post('/receivables/invoices/{invoice}/reverse', [ReceivableInvoiceController::class, 'reverse'])->name('rinvoices.reverse');

    Route::get('/receivables/receipts', [ReceivableReceiptController::class, 'index'])->name('rreceipts.index');
    Route::get('/receivables/receipts/create', [ReceivableReceiptController::class, 'create'])->name('rreceipts.create');
    Route::post('/receivables/receipts', [ReceivableReceiptController::class, 'store'])->name('rreceipts.store');
    Route::get('/receivables/receipts/{receipt}', [ReceivableReceiptController::class, 'show'])->name('rreceipts.show');
    Route::post('/receivables/receipts/{receipt}/reverse', [ReceivableReceiptController::class, 'reverse'])->name('rreceipts.reverse');

    Route::get('/receivables/credit-notes', [ReceivableCreditNoteController::class, 'index'])->name('rcredit.index');
    Route::get('/receivables/credit-notes/create', [ReceivableCreditNoteController::class, 'create'])->name('rcredit.create');
    Route::post('/receivables/credit-notes', [ReceivableCreditNoteController::class, 'store'])->name('rcredit.store');
    Route::post('/receivables/credit-notes/{note}/reverse', [ReceivableCreditNoteController::class, 'reverse'])->name('rcredit.reverse');

    Route::get('/receivables/reports/debtors', [ReceivablesReportController::class, 'debtors'])->name('receivables.debtors');
    Route::get('/receivables/reports/balances', [ReceivablesReportController::class, 'balances'])->name('receivables.balances');
    Route::get('/receivables/reports/ageing', [ReceivablesReportController::class, 'ageing'])->name('receivables.ageing');
    Route::get('/receivables/reports/receipts', [ReceivablesReportController::class, 'receipts'])->name('receivables.receipts');
    require __DIR__.'/web.hospital.php';

});