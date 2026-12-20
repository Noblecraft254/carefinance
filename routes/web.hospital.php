<?php
// ONE routes file for the whole hospital app (replaces the earlier phase snippets).
// Paste the contents inside your auth group in routes/web.php, or add at the bottom:
//   require __DIR__.'/web.hospital.php';

use App\Http\Controllers\AccountController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\UserActivityController;
use App\Http\Controllers\RoleController;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\TrackActivity;
use App\Http\Controllers\BankController;
use App\Http\Controllers\BankEntryController;
use App\Http\Controllers\BankingController;
use App\Http\Controllers\BankReconciliationController;
use App\Http\Controllers\CashierShiftController;

use App\Http\Controllers\ClaimBatchController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ClaimImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtorController;
use App\Http\Controllers\DebtorLedgerController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\GlReportController;
use App\Http\Controllers\InsuranceController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\InsuranceReportController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PayablesReportController;
use App\Http\Controllers\PettyCashController;
use App\Http\Controllers\PettyCashReportController;
use App\Http\Controllers\ReceivableCreditNoteController;
use App\Http\Controllers\ReceivableInvoiceController;
use App\Http\Controllers\ReceivableReceiptController;
use App\Http\Controllers\ReceivablesReportController;
use App\Http\Controllers\RemittanceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\PayItemController;
use App\Http\Controllers\PayrollRateController;
use App\Http\Controllers\PayrollRemitController;
use App\Http\Controllers\PayrollReportController;
use App\Http\Controllers\PayrollRunController;
use App\Http\Controllers\PayrollSettingController;
use App\Http\Controllers\StaffLoanController;
use App\Http\Controllers\DepartmentController;

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/hospital', DashboardController::class)->name('dashboard');   // point '/' or '/home' here if you like

    // Setup
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::get('/setup/{slug}', [LookupController::class, 'index'])->name('lookups.index');
    Route::post('/setup/{slug}', [LookupController::class, 'store'])->name('lookups.store');
    Route::put('/setup/{slug}/{id}', [LookupController::class, 'update'])->name('lookups.update');
    Route::get('/ledger', [LedgerController::class, 'index'])->name('ledger.index');

    // General ledger reports and journals
    Route::get('/gl/trial-balance', [GlReportController::class, 'trial'])->name('gl.trial');
    Route::get('/gl/income-statement', [GlReportController::class, 'income'])->name('gl.income');
    Route::get('/gl/balance-sheet', [GlReportController::class, 'balanceSheet'])->name('gl.balance');
    Route::get('/gl/cash-flow', [GlReportController::class, 'cashFlow'])->name('gl.cashflow');
    Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
    Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
    Route::get('/journals/opening', [JournalController::class, 'opening'])->name('journals.opening');
    Route::post('/journals/opening', [JournalController::class, 'storeOpening'])->name('journals.opening.store');
    Route::post('/journals/{journal}/reverse', [JournalController::class, 'reverse'])->name('journals.reverse');

    // Insurance
    Route::get('/insurances', [InsuranceController::class, 'index'])->name('insurances.index');
    Route::post('/insurances', [InsuranceController::class, 'store'])->name('insurances.store');
    Route::put('/insurances/{id}', [InsuranceController::class, 'update'])->name('insurances.update');

    Route::get('/claims', [ClaimController::class, 'index'])->name('claims.index');
    Route::get('/claims/create', [ClaimController::class, 'create'])->name('claims.create');
    Route::post('/claims', [ClaimController::class, 'store'])->name('claims.store');
    Route::post('/claims/{claim}/reverse', [ClaimController::class, 'reverse'])->name('claims.reverse');
    Route::get('/patients/lookup', [ClaimController::class, 'patientLookup'])->name('patients.lookup');

    // Claim batches (master) and their details
    Route::get('/claims/batches', [ClaimBatchController::class, 'index'])->name('claims.batches.index');
    Route::get('/claims/batches/{batch}', [ClaimBatchController::class, 'show'])->name('claims.batches.show');
    Route::post('/claims/batches/{batch}/post', [ClaimBatchController::class, 'post'])->name('claims.batches.post');
    Route::post('/claims/batches/{batch}/reverse', [ClaimBatchController::class, 'reverse'])->name('claims.batches.reverse');
    Route::delete('/claims/batches/{batch}', [ClaimBatchController::class, 'discard'])->name('claims.batches.discard');

    // Excel upload
    Route::get('/claims/import', [ClaimImportController::class, 'create'])->name('claims.import.create');
    Route::get('/claims/import/template', [ClaimImportController::class, 'template'])->name('claims.import.template');
    Route::post('/claims/import', [ClaimImportController::class, 'store'])->name('claims.import.store');

    Route::get('/remittances', [RemittanceController::class, 'index'])->name('remittances.index');
    Route::get('/remittances/create', [RemittanceController::class, 'create'])->name('remittances.create');
    Route::post('/remittances', [RemittanceController::class, 'store'])->name('remittances.store');
    Route::get('/remittances/{remittance}', [RemittanceController::class, 'show'])->name('remittances.show');
    Route::post('/remittances/{remittance}/reverse', [RemittanceController::class, 'reverse'])->name('remittances.reverse');

    Route::get('/discounts', [DiscountController::class, 'index'])->name('discounts.index');
    Route::get('/discounts/create', [DiscountController::class, 'create'])->name('discounts.create');
    Route::get('/discounts/lookup', [DiscountController::class, 'lookup'])->name('discounts.lookup');
    Route::post('/discounts', [DiscountController::class, 'store'])->name('discounts.store');
    Route::post('/discounts/{discount}/reverse', [DiscountController::class, 'reverse'])->name('discounts.reverse');

    Route::get('/ledger/insurer', [InsuranceReportController::class, 'insurer'])->name('ledger.insurer');
    Route::get('/ledger/patient', [InsuranceReportController::class, 'patient'])->name('ledger.patient');

    // Banking
    Route::get('/banking/transfers', [BankingController::class, 'transfers'])->name('banking.transfers');
    Route::post('/banking/transfers', [BankingController::class, 'store'])->name('banking.store');
    Route::post('/banking/transfers/{transfer}/reverse', [BankingController::class, 'reverse'])->name('banking.reverse');
    Route::get('/banking/cashbooks', [BankingController::class, 'cashbooks'])->name('banking.cashbooks');
    Route::get('/banking/ledger', [BankingController::class, 'ledger'])->name('banking.ledger');

    // Petty cash (fixed paths before {voucher})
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

    // Payables reports (your existing payables routes stay as they are)
    Route::get('/payables/reports/suppliers', [PayablesReportController::class, 'suppliers'])->name('payables.suppliers');
    Route::get('/payables/reports/balances', [PayablesReportController::class, 'balances'])->name('payables.balances');
    Route::get('/payables/reports/ageing', [PayablesReportController::class, 'ageing'])->name('payables.ageing');
    Route::get('/payables/reports/payments', [PayablesReportController::class, 'payments'])->name('payables.payments');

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

    // Payroll
    Route::get('/payroll/employees', [EmployeeController::class, 'index'])->name('payroll.employees.index');
    Route::get('/payroll/employees/create', [EmployeeController::class, 'create'])->name('payroll.employees.create');
    Route::post('/payroll/employees', [EmployeeController::class, 'store'])->name('payroll.employees.store');
    Route::get('/payroll/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('payroll.employees.edit');
    Route::put('/payroll/employees/{employee}', [EmployeeController::class, 'update'])->name('payroll.employees.update');
    Route::post('/payroll/employees/{employee}/items', [EmployeeController::class, 'itemStore'])->name('payroll.employees.items.store');
    Route::delete('/payroll/employees/{employee}/items/{row}', [EmployeeController::class, 'itemDestroy'])->name('payroll.employees.items.destroy');

    Route::get('/payroll/loans', [StaffLoanController::class, 'index'])->name('payroll.loans.index');
    Route::post('/payroll/loans', [StaffLoanController::class, 'store'])->name('payroll.loans.store');
    Route::post('/payroll/loans/{loan}/reverse', [StaffLoanController::class, 'reverse'])->name('payroll.loans.reverse');

    Route::get('/payroll/months', [PayrollRunController::class, 'index'])->name('payroll.runs.index');
    Route::post('/payroll/months', [PayrollRunController::class, 'store'])->name('payroll.runs.store');
    Route::get('/payroll/months/{run}', [PayrollRunController::class, 'show'])->name('payroll.runs.show');
    Route::post('/payroll/months/{run}/recalculate', [PayrollRunController::class, 'recalc'])->name('payroll.runs.recalc');
    Route::post('/payroll/months/{run}/adjustments', [PayrollRunController::class, 'adjust'])->name('payroll.runs.adjust');
    Route::delete('/payroll/months/{run}/adjustments/{adjustment}', [PayrollRunController::class, 'adjustRemove'])->name('payroll.runs.adjust.remove');
    Route::post('/payroll/months/{run}/close', [PayrollRunController::class, 'verify'])->name('payroll.runs.verify');
    Route::post('/payroll/months/{run}/reverse', [PayrollRunController::class, 'reverse'])->name('payroll.runs.reverse');
    Route::post('/payroll/months/{run}/cancel', [PayrollRunController::class, 'cancel'])->name('payroll.runs.cancel');
    Route::post('/payroll/months/{run}/pay', [PayrollRunController::class, 'pay'])->name('payroll.runs.pay');
    Route::get('/payroll/months/{run}/bank-file', [PayrollRunController::class, 'bankfile'])->name('payroll.runs.bankfile');
    Route::get('/payroll/months/{run}/payslips', [PayrollRunController::class, 'payslips'])->name('payroll.runs.payslips');
    Route::get('/payroll/months/{run}/payslips/{slip}', [PayrollRunController::class, 'payslip'])->name('payroll.runs.payslip');
    Route::post('/payroll/payments/{journal}/reverse', [PayrollRunController::class, 'paymentReverse'])->name('payroll.payments.reverse');

    Route::get('/payroll/remittances', [PayrollRemitController::class, 'index'])->name('payroll.remit.index');
    Route::post('/payroll/remittances', [PayrollRemitController::class, 'store'])->name('payroll.remit.store');
    Route::post('/payroll/remittances/{remittance}/reverse', [PayrollRemitController::class, 'reverse'])->name('payroll.remit.reverse');

    Route::get('/payroll/reports/schedule', [PayrollReportController::class, 'schedule'])->name('payroll.reports.schedule');
    Route::get('/payroll/reports/bank-paying', [PayrollReportController::class, 'bank'])->name('payroll.reports.bank');
    Route::get('/payroll/reports/deductions', [PayrollReportController::class, 'deductions'])->name('payroll.reports.deductions');
    Route::get('/payroll/reports/paye', [PayrollReportController::class, 'paye'])->name('payroll.reports.paye');
    Route::get('/payroll/reports/nssf', [PayrollReportController::class, 'nssf'])->name('payroll.reports.nssf');
    Route::get('/payroll/reports/shif', [PayrollReportController::class, 'shif'])->name('payroll.reports.shif');
    Route::get('/payroll/reports/housing-levy', [PayrollReportController::class, 'housing'])->name('payroll.reports.housing');

    Route::get('/payroll/settings', [PayrollSettingController::class, 'index'])->name('payroll.settings');
    Route::post('/payroll/settings', [PayrollSettingController::class, 'update'])->name('payroll.settings.save');
    Route::get('/payroll/settings/rates', [PayrollRateController::class, 'index'])->name('payroll.rates');
    Route::post('/payroll/settings/rates', [PayrollRateController::class, 'saveRate'])->name('payroll.rates.save');
    Route::post('/payroll/settings/rates/bands', [PayrollRateController::class, 'saveBands'])->name('payroll.rates.bands');
    Route::get('/payroll/settings/departments', [DepartmentController::class, 'index'])->name('payroll.departments.index');
    Route::post('/payroll/settings/departments', [DepartmentController::class, 'store'])->name('payroll.departments.store');
    Route::put('/payroll/settings/departments/{department}', [DepartmentController::class, 'update'])->name('payroll.departments.update');
    Route::delete('/payroll/settings/departments/{department}', [DepartmentController::class, 'destroy'])->name('payroll.departments.destroy');
    Route::get('/payroll/settings/banks', [BankController::class, 'index'])->name('payroll.banks.index');
    Route::post('/payroll/settings/banks', [BankController::class, 'store'])->name('payroll.banks.store');
    Route::get('/payroll/settings/banks/{bank}', [BankController::class, 'show'])->name('payroll.banks.show');
    Route::put('/payroll/settings/banks/{bank}', [BankController::class, 'update'])->name('payroll.banks.update');
    Route::delete('/payroll/settings/banks/{bank}', [BankController::class, 'destroy'])->name('payroll.banks.destroy');
    Route::post('/payroll/settings/banks/{bank}/branches', [BankController::class, 'branchStore'])->name('payroll.banks.branches.store');
    Route::put('/payroll/settings/banks/{bank}/branches/{branch}', [BankController::class, 'branchUpdate'])->name('payroll.banks.branches.update');
    Route::delete('/payroll/settings/banks/{bank}/branches/{branch}', [BankController::class, 'branchDestroy'])->name('payroll.banks.branches.destroy');
    Route::get('/payroll/settings/items', [PayItemController::class, 'index'])->name('payroll.items.index');
    Route::post('/payroll/settings/items', [PayItemController::class, 'store'])->name('payroll.items.store');
    Route::put('/payroll/settings/items/{item}', [PayItemController::class, 'update'])->name('payroll.items.update');

});
