<?php
namespace App\Http\Controllers;
use App\Models\{Supplier, Invoice, Receipt, CreditNote};

class DashboardController extends Controller {
    public function index() {
        $opening = (float) Supplier::sum('opening_balance');
        $invoiced = (float) Invoice::whereNull('reversed_at')->sum('amount');
        $credits = (float) CreditNote::whereNull('reversed_at')->sum('amount');
        $paid = (float) Receipt::whereNull('reversed_at')->sum('amount');
        $totalDue = $opening + $invoiced - $credits;
        $balance = $totalDue - $paid;
        $paidPct = $totalDue > 0 ? round($paid / $totalDue * 100, 1) : 0;
        $balPct = $totalDue > 0 ? round(100 - $paidPct, 1) : 0;

        $settled = Invoice::settledSql();
        $overdue = (float) Invoice::whereNull('reversed_at')->whereDate('due_date', '<', now())
            ->whereRaw("invoices.amount > $settled")
            ->selectRaw("COALESCE(SUM(invoices.amount - $settled), 0) as x")->value('x');
        $openInvoices = Invoice::whereNull('reversed_at')->whereRaw("invoices.amount > $settled")->count();

        $months = collect(range(5, 0))->map(fn($i) => now()->subMonths($i)->format('Y-m'));
        $inv = Invoice::whereNull('reversed_at')->selectRaw("DATE_FORMAT(invoice_date,'%Y-%m') m, SUM(amount) t")->groupBy('m')->pluck('t', 'm');
        $pay = Receipt::whereNull('reversed_at')->selectRaw("DATE_FORMAT(payment_date,'%Y-%m') m, SUM(amount) t")->groupBy('m')->pluck('t', 'm');
        $monthly = [
            'labels' => $months->values(),
            'invoiced' => $months->map(fn($m) => (float) ($inv[$m] ?? 0))->values(),
            'paid' => $months->map(fn($m) => (float) ($pay[$m] ?? 0))->values(),
        ];
        $top = Supplier::withBalance()->get()->sortByDesc('balance')->take(5)->filter(fn($s) => $s->balance > 0);
        $recentInvoices = Invoice::with('supplier')->whereNull('reversed_at')->latest('invoice_date')->latest('id')->take(5)->get();
        $recentReceipts = Receipt::with('supplier')->whereNull('reversed_at')->latest('payment_date')->latest('id')->take(5)->get();
        $recentCreditNotes = CreditNote::with('supplier')->whereNull('reversed_at')->latest('note_date')->latest('id')->take(5)->get();

        return view('dashboard', compact('totalDue', 'invoiced', 'paid', 'balance', 'paidPct', 'balPct', 'overdue', 'monthly', 'top', 'recentInvoices', 'recentReceipts', 'recentCreditNotes', 'credits', 'openInvoices') + [
            'supplierCount' => Supplier::count(),
        ]);
    }
}
