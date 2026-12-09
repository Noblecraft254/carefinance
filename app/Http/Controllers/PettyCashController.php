<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Cashbook;
use App\Models\CostCenter;
use App\Models\Payee;
use App\Models\PettyCashVoucher;
use App\Services\CashbookService;
use App\Services\PettyCashService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use RuntimeException;

class PettyCashController extends Controller
{
    /** Suppliers come from the payables module. The name column is detected so this works with your table. */
    private function suppliers()
    {
        if (! Schema::hasTable('suppliers')) {
            return collect();
        }
        $col = collect(['name', 'supplier_name', 'sname', 'company_name'])->first(fn ($c) => Schema::hasColumn('suppliers', $c)) ?? 'id';

        return DB::table('suppliers')->selectRaw("id, `{$col}` as label")->orderBy('label')->get();
    }

    private function rules(): array
    {
        $supplier = ['nullable', 'integer'];
        if (Schema::hasTable('suppliers')) $supplier[] = 'exists:suppliers,id';

        return [
            'pcv_date'     => ['required', 'date'],
            'payment_type' => ['required', 'in:cash,mpesa'],
            'cashbook_id'  => ['required', 'exists:cashbooks,id'],
            'payee_id'     => ['required', 'exists:payees,id'],
            'supplier_id'  => $supplier,
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'lpo_no'       => ['nullable', 'max:50'],
            'purpose'      => ['nullable', 'max:191'],
        ];
    }

    public function index(Request $request, CashbookService $cash)
    {
        $vouchers = PettyCashVoucher::with(['payee', 'cashbook'])
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('pcv_no', 'like', "%{$s}%")->orWhere('lpo_no', 'like', "%{$s}%")
                ->orWhereIn('payee_id', Payee::where('name', 'like', "%{$s}%")->pluck('id'))))
            ->orderByDesc('pcv_date')->orderByDesc('id')->paginate(25)->withQueryString();

        $pending = PettyCashVoucher::whereIn('status', ['requested', 'receipts_submitted'])->get()->groupBy('cashbook_id');
        $summary = Cashbook::whereIn('type', ['petty_cash', 'mpesa'])->where('is_active', true)->orderBy('name')->get()->map(function ($cb) use ($cash, $pending) {
            $balance = $cash->balance($cb);
            $out = ($pending->get($cb->id) ?? collect())->sum(fn ($v) => $v->pendingCashOut());
            return ['cashbook' => $cb, 'balance' => $balance, 'pending' => $out, 'on_hand' => $balance - $out];
        });

        return view('petty-cash.index', [
            'vouchers' => $vouchers, 'summary' => $summary,
            'cashbooks' => Cashbook::whereIn('type', ['petty_cash', 'mpesa'])->where('is_active', true)->orderBy('name')->get(),
            'payees' => Payee::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => $this->suppliers(),
        ]);
    }

    public function store(Request $request, PettyCashService $service)
    {
        $data = $request->validate($this->rules());
        try {
            $v = $service->requisition($data);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['voucher' => $e->getMessage()]);
        }

        return redirect()->route('petty-cash.show', $v)->with('status', "{$v->pcv_no} created. Add the receipts when the payee returns.");
    }

    public function show(PettyCashVoucher $voucher)
    {
        $voucher->load(['payee', 'cashbook', 'receipts', 'allocations.costCenter', 'allocations.account']);

        return view('petty-cash.show', [
            'v' => $voucher,
            'costCenters' => CostCenter::where('is_active', true)->orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
            'cashbooks' => Cashbook::whereIn('type', ['petty_cash', 'mpesa'])->where('is_active', true)->orderBy('name')->get(),
            'payees' => Payee::where('is_active', true)->orderBy('name')->get(),
            'suppliers' => $this->suppliers(),
            'supplierName' => optional($this->suppliers()->firstWhere('id', $voucher->supplier_id))->label,
        ]);
    }

    /** Printable voucher. Titled "Cash requisition voucher" until it is verified (approved), then "Petty cash voucher". */
    public function print(PettyCashVoucher $voucher)
    {
        $voucher->load(['payee', 'cashbook', 'receipts', 'allocations.costCenter', 'allocations.account']);
        $name = fn ($id) => $id ? optional(\App\Models\User::find($id))->name : null;

        return view('petty-cash.print', [
            'v' => $voucher,
            'approved' => $voucher->verified_at !== null,
            'preparedBy' => $name($voucher->created_by) ?: $voucher->prepared_by_name,
            'approvedBy' => $name($voucher->verified_by) ?: $voucher->approved_by_name,
            'supplierName' => optional($this->suppliers()->firstWhere('id', $voucher->supplier_id))->label,
        ]);
    }

    public function update(Request $request, PettyCashVoucher $voucher, PettyCashService $service)
    {
        try {
            $service->updateRequisition($voucher, $request->validate($this->rules()));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['voucher' => $e->getMessage()]);
        }

        return back()->with('status', 'Requisition updated.');
    }

    public function receipts(Request $request, PettyCashVoucher $voucher, PettyCashService $service)
    {
        $request->validate([
            'receipts' => ['required', 'array'], 'receipts.*.amount' => ['nullable', 'numeric', 'min:0'],
            'receipts.*.receipt_date' => ['nullable', 'date'],
            'allocations' => ['required', 'array'], 'allocations.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $service->submitReceipts($voucher, $request->input('receipts', []), $request->input('allocations', []), $request->boolean('reimbursement_paid'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['voucher' => $e->getMessage()]);
        }

        return redirect()->route('petty-cash.index')->with('status', "{$voucher->pcv_no} is now awaiting verification.");
    }

    /** The final tick, done from the list for one or many vouchers. */
    public function verify(Request $request, PettyCashService $service)
    {
        $ids = (array) $request->input('ids', []);
        if (! $ids) {
            return back()->withErrors(['voucher' => 'Tick at least one voucher to verify.']);
        }

        $done = 0;
        $problems = [];
        foreach (PettyCashVoucher::whereIn('id', $ids)->orderBy('id')->get() as $v) {
            try {
                $service->verify($v);
                $done++;
            } catch (InvalidArgumentException|RuntimeException $e) {
                $problems[] = $e->getMessage();
            }
        }

        $redirect = back()->with('status', "{$done} voucher(s) verified and posted.");

        return $problems ? $redirect->withErrors(['voucher' => implode(' | ', $problems)]) : $redirect;
    }

    public function cancel(PettyCashVoucher $voucher, PettyCashService $service)
    {
        try {
            $service->cancel($voucher);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['voucher' => $e->getMessage()]);
        }

        return redirect()->route('petty-cash.index')->with('status', "{$voucher->pcv_no} cancelled.");
    }

    public function reverse(Request $request, PettyCashVoucher $voucher, PettyCashService $service)
    {
        try {
            $service->reverse($voucher, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['voucher' => $e->getMessage()]);
        }

        return back()->with('status', "{$voucher->pcv_no} reversed.");
    }
}
