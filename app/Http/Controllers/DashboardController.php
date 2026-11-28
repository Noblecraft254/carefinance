<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, Invoice, Receipt};
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller {
    public function index() {
        $opening = (float) Supplier::sum('opening_balance');
        $invoiced = (float) Invoice::sum('amount');
        $paid = (float) Receipt::sum('amount');
        $totalDue = $opening + $invoiced;
        $balance = $totalDue - $paid;
        $paidPct = $totalDue > 0 ? round($paid / $totalDue * 100, 1) : 0;
        $balPct = $totalDue > 0 ? round(100 - $paidPct, 1) : 0;

        $overdue = (float) Invoice::whereDate('due_date', '<', now())
            ->whereRaw('amount > COALESCE((select sum(amount) from receipt_allocations where invoice_id = invoices.id),0)')
            ->selectRaw('COALESCE(SUM(amount - COALESCE((select sum(amount) from receipt_allocations where invoice_id = invoices.id),0)),0) as x')->value('x');

        $months = collect(range(5, 0))->map(fn($i) => now()->subMonths($i)->format('Y-m'));
        $inv = Invoice::selectRaw("DATE_FORMAT(invoice_date,'%Y-%m') m, SUM(amount) t")->groupBy('m')->pluck('t', 'm');
        $pay = Receipt::selectRaw("DATE_FORMAT(payment_date,'%Y-%m') m, SUM(amount) t")->groupBy('m')->pluck('t', 'm');
        $monthly = [
            'labels' => $months->values(),
            'invoiced' => $months->map(fn($m) => (float) ($inv[$m] ?? 0))->values(),
            'paid' => $months->map(fn($m) => (float) ($pay[$m] ?? 0))->values(),
        ];
        $top = Supplier::withBalance()->get()->sortByDesc('balance')->take(5)->filter(fn($s) => $s->balance > 0);
        $recentInvoices = Invoice::with('supplier')->latest('invoice_date')->latest('id')->take(5)->get();
        $recentReceipts = Receipt::with('supplier')->latest('payment_date')->latest('id')->take(5)->get();

        return view('dashboard', compact('totalDue', 'invoiced', 'paid', 'balance', 'paidPct', 'balPct', 'overdue', 'monthly', 'top', 'recentInvoices', 'recentReceipts') + [
            'supplierCount' => Supplier::count(), 'openInvoices' => Invoice::whereRaw('amount > COALESCE((select sum(amount) from receipt_allocations where invoice_id = invoices.id),0)')->count(),
        ]);
    }
}
