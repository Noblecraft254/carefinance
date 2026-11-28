# Payables (Creditors) module – Laravel 11 / MySQL

Drop these folders into a fresh Laravel 10/11 project (they merge with app/, database/, resources/, routes/):

    composer create-project laravel/laravel payables
    cp -r app database resources routes /path/to/payables/      # overwrite routes/web.php
    # set DB_* in .env (MySQL/MariaDB), then:
    php artisan migrate
    php artisan db:seed --class=AccountSeeder     # optional starter chart of accounts
    php artisan serve

Notes
- Balance = supplier opening balance + invoices - receipts. Receipts may be allocated to specific invoices
  (per-invoice paid/balance, open/paid filter, overdue flag); any unallocated part stays "on account".
- Routes in routes/web.php are not behind auth; add ->middleware('auth') using your existing login scaffolding.
- UI uses Bootstrap 5 + Chart.js from CDN (no npm build needed).
