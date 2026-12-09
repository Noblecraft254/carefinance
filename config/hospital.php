<?php

return [
    // Printed at the top of every report and voucher.
    'name' => env('HOSPITAL_NAME', 'Hospital'),

    // Paths inside your public folder, e.g. HOSPITAL_FAVICON=favicon.ico and HOSPITAL_LOGO=images/logo.png. Leave empty for none.
    'favicon' => env('HOSPITAL_FAVICON'),
    'logo' => env('HOSPITAL_LOGO'),

    /**
     * Sidebar links for the payables screens you already built. Change the route names to match your
     * web.php; links whose route does not exist are hidden automatically.
     * The payables reports below these are part of this package.
     */
    'payables_menu' => [
        ['label' => 'Suppliers',        'route' => 'suppliers.index'],
        ['label' => 'Supplier invoice', 'route' => 'invoices.index'],
        ['label' => 'Supplier payment', 'route' => 'receipts.index'],
        ['label' => 'Credit notes',     'route' => 'credit-notes.index'],
    ],
];
