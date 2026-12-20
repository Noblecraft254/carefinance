<?php

/**
 * One permission per menu item (plus a few action permissions). A role either has it (1) or not (0).
 * The first entry whose route patterns match the current route decides, so action entries come first.
 * Patterns use * as a wildcard. ['lookups.*', 'slug' => 'payees'] also requires the {slug} URL segment.
 */
$i = fn (string $label, string $group, array $routes) => compact('label', 'group', 'routes');

return [
    // Always allowed for anyone signed in
    'open' => ['account.*', 'hospital.logout', 'hospital.forgot*', 'hospital.reset*'],

    'items' => [
        // ---- actions (matched before the menu items) ----
        'verify'    => $i('Verify / approve (shift reports, petty cash)', 'Actions', ['*.verify']),
        'reversals' => $i('Reverse, cancel or reopen posted entries', 'Actions', ['*.reverse', '*.cancel', '*.reopen']),

        'dashboard' => $i('Dashboard', 'Dashboard', ['dashboard']),
        'dashboard.staff' => $i('Dashboard: staff numbers and male/female analysis', 'Dashboard', []),

        // ---- Insurance ----
        'insurances.index'       => $i('Insurance companies', 'Insurance', ['insurances.*']),
        'claims.index'           => $i('Claims (list and single entry)', 'Insurance', ['claims.index', 'claims.create', 'claims.store', 'patients.lookup']),
        'claims.batches.index'   => $i('Claim batches (view, post, discard)', 'Insurance', ['claims.batches.*']),
        'claims.import.create'   => $i('Claims Excel upload', 'Insurance', ['claims.import.*']),
        'remittances.index'      => $i('Remittances / receipts', 'Insurance', ['remittances.*']),
        'discounts.index'        => $i('Discounts', 'Insurance', ['discounts.*']),
        'ledger.insurer'         => $i('Insurance ledger', 'Insurance', ['ledger.insurer']),
        'ledger.patient'         => $i('Patient ledger', 'Insurance', ['ledger.patient']),

        // ---- Banking ----
        'banking.transfers'      => $i('Transfers', 'Banking', ['banking.transfers', 'banking.store']),
        'banking.entries.index'  => $i('Bank entries', 'Banking', ['banking.entries.*']),
        'banking.recon.index'    => $i('Bank reconciliation', 'Banking', ['banking.recon.*']),
        'banking.cashbooks'      => $i('Cashbook balances', 'Banking', ['banking.cashbooks']),
        'banking.ledger'         => $i('Cashbook ledger', 'Banking', ['banking.ledger']),
        'shifts.index'           => $i('Shift reports (capture, edit, print)', 'Banking', ['shifts.index', 'shifts.create', 'shifts.store', 'shifts.edit', 'shifts.update', 'shifts.print']),
        'shifts.summary'         => $i('Shift summary', 'Banking', ['shifts.summary']),

        // ---- Petty cash ----
        'petty-cash.analysis'    => $i('Petty cash analysis report', 'Petty cash', ['petty-cash.analysis']),
        'petty-cash.index'       => $i('Petty cash vouchers', 'Petty cash', ['petty-cash.*']),

        // ---- Payables (your existing screens) ----
        'suppliers.index'        => $i('Suppliers', 'Payables', ['suppliers.*']),
        'invoices.index'         => $i('Supplier invoices', 'Payables', ['invoices.*']),
        'receipts.index'         => $i('Supplier payments', 'Payables', ['receipts.*']),
        'credit-notes.index'     => $i('Supplier credit notes', 'Payables', ['credit-notes.*']),
        'payables.suppliers'     => $i('Report: list of suppliers', 'Payables', ['payables.suppliers']),
        'payables.statement'     => $i('Report: supplier statement', 'Payables', ['payables.statement']),
        'payables.balances'      => $i('Report: supplier balances', 'Payables', ['payables.balances']),
        'payables.ageing'        => $i('Report: payables ageing', 'Payables', ['payables.ageing']),
        'payables.payments'      => $i('Report: payment list', 'Payables', ['payables.payments']),

        // ---- Receivables ----
        'debtors.index'          => $i('Debtors', 'Receivables', ['debtors.*']),
        'rinvoices.index'        => $i('Receivable invoices', 'Receivables', ['rinvoices.*']),
        'rreceipts.index'        => $i('Receivable receipts', 'Receivables', ['rreceipts.*']),
        'rcredit.index'          => $i('Receivable credit notes', 'Receivables', ['rcredit.*']),
        'ledger.debtor'          => $i('Debtor statement', 'Receivables', ['ledger.debtor']),
        'receivables.debtors'    => $i('Report: list of debtors', 'Receivables', ['receivables.debtors']),
        'receivables.balances'   => $i('Report: debtor balances', 'Receivables', ['receivables.balances']),
        'receivables.ageing'     => $i('Report: receivables ageing', 'Receivables', ['receivables.ageing']),
        'receivables.receipts'   => $i('Report: receipt list', 'Receivables', ['receivables.receipts']),

        // ---- General ledger ----
        'gl.trial'               => $i('Trial balance', 'General ledger', ['gl.trial']),
        'gl.income'              => $i('Income statement', 'General ledger', ['gl.income']),
        'gl.balance'             => $i('Balance sheet', 'General ledger', ['gl.balance']),
        'gl.cashflow'            => $i('Cash flow', 'General ledger', ['gl.cashflow']),
        'ledger.index'           => $i('Account statement', 'General ledger', ['ledger.index']),
        'journals.index'         => $i('Journals (view)', 'General ledger', ['journals.index']),
        'journals.create'        => $i('Manual journals (post)', 'General ledger', ['journals.create', 'journals.store']),
        'journals.opening'       => $i('Opening balances', 'General ledger', ['journals.opening', 'journals.opening.store']),

        // ---- Payroll ----
        'payroll.pay'                => $i('Pay salaries (run payment, bank file)', 'Payroll', ['payroll.runs.pay', 'payroll.runs.bankfile']),
        'payroll.employees.index'    => $i('Employees (salary and personal details)', 'Payroll', ['payroll.employees.*']),
        'payroll.items.index'        => $i('Allowances and deductions', 'Payroll', ['payroll.items.*']),
        'payroll.loans.index'        => $i('Staff loans and advances', 'Payroll', ['payroll.loans.*']),
        'payroll.runs.index'         => $i('Payroll runs and payslips', 'Payroll', ['payroll.runs.*']),
        'payroll.remit.index'        => $i('Statutory remittances', 'Payroll', ['payroll.remit.*']),
        'payroll.reports.schedule'   => $i('Report: monthly payroll schedule', 'Payroll', ['payroll.reports.schedule']),
        'payroll.reports.bank'       => $i('Report: bank paying details', 'Payroll', ['payroll.reports.bank']),
        'payroll.reports.deductions' => $i('Report: deductions', 'Payroll', ['payroll.reports.deductions']),
        'payroll.reports.paye'       => $i('Report: PAYE schedule', 'Payroll', ['payroll.reports.paye']),
        'payroll.reports.nssf'       => $i('Report: NSSF schedule', 'Payroll', ['payroll.reports.nssf']),
        'payroll.reports.shif'       => $i('Report: SHIF schedule', 'Payroll', ['payroll.reports.shif']),
        'payroll.reports.housing'    => $i('Report: Housing levy schedule', 'Payroll', ['payroll.reports.housing']),
        'payroll.rates'              => $i('Payroll settings: rates and PAYE scale', 'Payroll', ['payroll.rates*']),
        'payroll.departments.index'  => $i('Payroll settings: departments', 'Payroll', ['payroll.departments.*']),
        'payroll.banks.index'        => $i('Payroll settings: banks and branches', 'Payroll', ['payroll.banks.*']),
        'payroll.settings'           => $i('Payroll settings: GL accounts', 'Payroll', ['payroll.settings*']),

        // ---- Setup ----
        'lookups.cost-centers'   => $i('Cost centres', 'Setup', [['lookups.*', 'slug' => 'cost-centers']]),
        'lookups.payees'         => $i('Payees', 'Setup', [['lookups.*', 'slug' => 'payees']]),
        'lookups.cashiers'       => $i('Cashiers', 'Setup', [['lookups.*', 'slug' => 'cashiers']]),
        'lookups.cashbooks'      => $i('Cashbooks', 'Setup', [['lookups.*', 'slug' => 'cashbooks']]),
        'shifts.settings'        => $i('Shift cashbooks', 'Setup', ['shifts.settings', 'shifts.settings.save']),
        'settings.index'         => $i('Control accounts', 'Setup', ['settings.*', 'lookups.*']),
        'admin.users'            => $i('Users and activity (assign roles, reset links)', 'Setup', ['admin.users', 'admin.users.*', 'admin.activity']),
        'admin.status'           => $i('System status', 'Setup', ['admin.status']),
        'roles.index'            => $i('Roles and permissions', 'Setup', ['roles.*']),
    ],

    // Starting permissions. Edit freely under Setup > Roles and permissions afterwards.
    'roles' => [
        'Administrator' => ['admin' => true, 'description' => 'Full access, including roles and users.', 'keys' => '*'],
        'Accountant' => ['description' => 'All accounting work. No role, user or server administration.', 'keys' => '*', 'except' => ['roles.index', 'admin.users', 'admin.status']],
        'Manager' => ['description' => 'Views everything, verifies and approves, does not post or edit setup.', 'keys' => [
            'dashboard', 'dashboard.staff', 'verify', 'insurances.index', 'claims.index', 'claims.batches.index', 'remittances.index', 'discounts.index', 'ledger.insurer', 'ledger.patient',
            'banking.recon.index', 'banking.cashbooks', 'banking.ledger', 'shifts.index', 'shifts.summary', 'petty-cash.analysis', 'petty-cash.index',
            'suppliers.index', 'invoices.index', 'receipts.index', 'credit-notes.index', 'payables.suppliers', 'payables.statement', 'payables.balances', 'payables.ageing', 'payables.payments',
            'debtors.index', 'rinvoices.index', 'rreceipts.index', 'rcredit.index', 'ledger.debtor', 'receivables.debtors', 'receivables.balances', 'receivables.ageing', 'receivables.receipts',
            'gl.trial', 'gl.income', 'gl.balance', 'gl.cashflow', 'ledger.index', 'journals.index',
            'payroll.runs.index', 'payroll.reports.schedule', 'payroll.reports.deductions', 'payroll.reports.paye', 'payroll.reports.nssf', 'payroll.reports.shif', 'payroll.reports.housing']],
        'Operations' => ['description' => 'Claims clerks and day-to-day operations.', 'keys' => [
            'insurances.index', 'claims.index', 'claims.batches.index', 'claims.import.create', 'ledger.insurer', 'ledger.patient', 'petty-cash.index', 'suppliers.index', 'invoices.index']],
        'Cashier' => ['description' => 'Captures own shift reports and receipts.', 'keys' => ['shifts.index', 'rreceipts.index']],
        'Marketer' => ['description' => 'Insurer relationships: sees insurers, claims and insurer ledgers.', 'keys' => ['insurances.index', 'claims.index', 'claims.batches.index', 'ledger.insurer']],
    ],
];
