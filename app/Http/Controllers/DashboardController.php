<?php

namespace App\Http\Controllers;

use App\Models\Cashbook;
use App\Models\Claim;
use App\Models\ClaimBatch;
use App\Models\PettyCashVoucher;
use App\Models\ReceivableInvoice;
use App\Models\Setting;
use App\Services\CashbookService;
use App\Support\Perm;
use App\Support\Suppliers;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DashboardController extends Controller
{
    /** Balance of a control account straight from the ledger; null when the account is not mapped yet. */
    private function balance(string $key, string $side): ?float
    {
        try { $id = Setting::account_id($key); } catch (RuntimeException $e) { return null; }
        $r = DB::table('journal_lines')->where('account_id', $id)->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();

        return round($side === 'dr' ? $r->d - $r->c : $r->c - $r->d, 2);
    }

    private function buckets(string $inner): array
    {
        $r = DB::selectOne("SELECT
            COALESCE(SUM(CASE WHEN age <= 30 THEN o END),0) b1,
            COALESCE(SUM(CASE WHEN age BETWEEN 31 AND 60 THEN o END),0) b2,
            COALESCE(SUM(CASE WHEN age BETWEEN 61 AND 90 THEN o END),0) b3,
            COALESCE(SUM(CASE WHEN age > 90 THEN o END),0) b4
            FROM ({$inner}) t WHERE o > 0.004");

        return [(float) $r->b1, (float) $r->b2, (float) $r->b3, (float) $r->b4];
    }

    /** Your existing routes call DashboardController@index, the new /hospital route calls the controller directly. */
    public function index(CashbookService $cash)
    {
        return $this->__invoke($cash);
    }

    public function __invoke(CashbookService $cash)
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));

        // ---- insurance claims ----
        $claimsOutstanding = (float) DB::selectOne('SELECT COALESCE(SUM(o),0) t FROM (SELECT claims.amount - '.Claim::SETTLED_SQL." AS o FROM claims WHERE claims.status = 'posted') x WHERE o > 0.004")->t;
        $insuranceLedger = $this->balance('insurance_control', 'dr');
        $claimedThisMonth = (float) DB::table('claims')->where('status', 'posted')->where('claim_date', '>=', $monthStart)->sum('amount');
        $receivedThisMonth = (float) DB::table('remittances')->where('status', 'posted')->where('remit_date', '>=', $monthStart)->sum('amount');
        $discountedThisMonth = (float) DB::table('claim_discounts')->where('status', 'posted')->where('discount_date', '>=', $monthStart)->sum('amount');

        $claimsByMonth = DB::table('claims')->where('status', 'posted')->where('claim_date', '>=', $months->first()->toDateString())
            ->selectRaw("DATE_FORMAT(claim_date, '%Y-%m') m, SUM(amount) t")->groupBy('m')->pluck('t', 'm');
        $remitByMonth = DB::table('remittances')->where('status', 'posted')->where('remit_date', '>=', $months->first()->toDateString())
            ->selectRaw("DATE_FORMAT(remit_date, '%Y-%m') m, SUM(amount) t")->groupBy('m')->pluck('t', 'm');
        $monthly = [
            'labels' => $months->map->format('M Y')->all(),
            'claims' => $months->map(fn ($m) => (float) ($claimsByMonth[$m->format('Y-m')] ?? 0))->all(),
            'remittances' => $months->map(fn ($m) => (float) ($remitByMonth[$m->format('Y-m')] ?? 0))->all(),
        ];

        $byInsurer = collect(DB::select('SELECT i.iname name, SUM(t.o) bal FROM (SELECT claims.insurance_id, claims.amount - '.Claim::SETTLED_SQL." AS o FROM claims WHERE claims.status = 'posted') t JOIN insurances i ON i.id = t.insurance_id WHERE t.o > 0.004 GROUP BY i.id, i.iname ORDER BY bal DESC LIMIT 8"));
        $claimAgeing = $this->buckets('SELECT claims.amount - '.Claim::SETTLED_SQL." AS o, DATEDIFF(CURDATE(), claims.claim_date) AS age FROM claims WHERE claims.status = 'posted'");

        // ---- payables ----
        $payables = $this->balance('trade_payables_control', 'cr');
        $topSuppliers = collect();
        try {
            $pid = Setting::account_id('trade_payables_control');
            $top = DB::table('journal_lines')->where('account_id', $pid)->whereNotNull('supplier_id')->selectRaw('supplier_id, SUM(credit - debit) bal')
                ->groupBy('supplier_id')->havingRaw('SUM(credit - debit) > 0.004')->orderByDesc('bal')->limit(8)->get();
            $names = Suppliers::names($top->pluck('supplier_id')->all());
            $topSuppliers = $top->map(fn ($r) => ['name' => $names[$r->supplier_id] ?? '#'.$r->supplier_id, 'bal' => (float) $r->bal]);
        } catch (RuntimeException $e) {
        }

        // ---- other receivables ----
        $receivables = $this->balance('other_receivables_control', 'dr');
        $receivableAgeing = $this->buckets('SELECT receivable_invoices.total - '.ReceivableInvoice::SETTLED_SQL." AS o, DATEDIFF(CURDATE(), receivable_invoices.invoice_date) AS age FROM receivable_invoices WHERE receivable_invoices.status = 'posted'");

        // ---- petty cash ----
        $pending = PettyCashVoucher::whereIn('status', ['requested', 'receipts_submitted'])->get()->groupBy('cashbook_id');
        $petty = Cashbook::whereIn('type', ['petty_cash', 'mpesa'])->where('is_active', true)->orderBy('name')->get()->map(function ($cb) use ($cash, $pending) {
            $bal = $cash->balance($cb);
            $out = ($pending->get($cb->id) ?? collect())->sum(fn ($v) => $v->pendingCashOut());
            return ['name' => $cb->name, 'balance' => $bal, 'on_hand' => $bal - $out];
        });
        $pettyOnHand = $petty->sum('on_hand');
        $spend = DB::table('petty_cash_allocations as a')->join('petty_cash_vouchers as v', 'v.id', '=', 'a.voucher_id')->join('cost_centers as c', 'c.id', '=', 'a.cost_center_id')
            ->where('v.status', 'verified')->where('v.pcv_date', '>=', $monthStart)->selectRaw('c.name, SUM(a.amount) t')->groupBy('c.id', 'c.name')->orderByDesc('t')->limit(8)->get();

        $cashbooks = Cashbook::where('is_active', true)->orderBy('type')->orderBy('name')->get()->map(fn ($cb) => ['name' => $cb->name, 'type' => $cb->type, 'balance' => $cash->balance($cb)]);

        // ---- staff (only for roles with the 'dashboard.staff' permission) ----
        $staff = null;
        if (Perm::can(auth()->user(), 'dashboard.staff') && Schema::hasTable('employees')) {
            $g = "CASE WHEN UPPER(LEFT(TRIM(e.gender),1)) = 'M' THEN 'male' WHEN UPPER(LEFT(TRIM(e.gender),1)) = 'F' THEN 'female' ELSE 'unknown' END";
            $tot = DB::table('employees as e')->where('e.is_active', true)->selectRaw("$g g, COUNT(*) n")->groupBy('g')->pluck('n', 'g');
            $dep = DB::table('employees as e')->leftJoin('departments as d', 'd.id', '=', 'e.department_id')->where('e.is_active', true)
                ->selectRaw("COALESCE(d.name, 'No department') dept, SUM($g = 'male') m, SUM($g = 'female') f, SUM($g = 'unknown') u, COUNT(*) n")->groupBy('dept')->orderByDesc('n')->limit(12)->get();
            $staff = [
                'total' => (int) $tot->sum(), 'male' => (int) ($tot['male'] ?? 0), 'female' => (int) ($tot['female'] ?? 0), 'unknown' => (int) ($tot['unknown'] ?? 0),
                'inactive' => (int) DB::table('employees')->where('is_active', false)->count(),
                'chart' => ['genders' => [(int) ($tot['male'] ?? 0), (int) ($tot['female'] ?? 0), (int) ($tot['unknown'] ?? 0)],
                    'depts' => ['labels' => $dep->pluck('dept')->all(), 'male' => $dep->pluck('m')->map(fn ($v) => (int) $v)->all(), 'female' => $dep->pluck('f')->map(fn ($v) => (int) $v)->all(), 'unknown' => $dep->pluck('u')->map(fn ($v) => (int) $v)->all()]],
            ];
        }

        return view('dashboard.index', [
            'staff' => $staff,
            'claimsOutstanding' => $claimsOutstanding, 'insuranceLedger' => $insuranceLedger,
            'claimedThisMonth' => $claimedThisMonth, 'receivedThisMonth' => $receivedThisMonth, 'discountedThisMonth' => $discountedThisMonth,
            'payables' => $payables, 'receivables' => $receivables, 'pettyOnHand' => $pettyOnHand, 'petty' => $petty,
            'charts' => [
                'monthly' => $monthly,
                'insurer' => ['labels' => $byInsurer->pluck('name')->all(), 'data' => $byInsurer->pluck('bal')->map(fn ($v) => (float) $v)->all()],
                'claimAgeing' => $claimAgeing, 'receivableAgeing' => $receivableAgeing,
                'suppliers' => ['labels' => $topSuppliers->pluck('name')->all(), 'data' => $topSuppliers->pluck('bal')->all()],
                'spend' => ['labels' => $spend->pluck('name')->all(), 'data' => $spend->pluck('t')->map(fn ($v) => (float) $v)->all()],
            ],
            'awaitingReceipts' => PettyCashVoucher::where('status', 'requested')->count(),
            'awaitingVerification' => PettyCashVoucher::where('status', 'receipts_submitted')->count(),
            'pendingBatches' => ClaimBatch::where('status', 'pending')->count(),
            'cashbooks' => $cashbooks,
            'asAt' => Carbon::now()->format('d M Y'),
        ]);
    }
}
