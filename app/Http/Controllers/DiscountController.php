<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\ClaimDiscount;
use App\Services\DiscountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class DiscountController extends Controller
{
    public function index(Request $request)
    {
        $rows = ClaimDiscount::query()
            ->join('claims as c', 'c.id', '=', 'claim_discounts.claim_id')
            ->leftJoin('insurances as i', 'i.id', '=', 'c.insurance_id')
            ->leftJoin('patients as p', 'p.id', '=', 'c.patient_id')
            ->select('claim_discounts.*', 'c.invoice_no', 'i.iname', 'p.pno', 'p.pname')
            ->when($request->status, fn ($q, $v) => $q->where('claim_discounts.status', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('c.invoice_no', 'like', "%{$s}%")
                ->orWhere('claim_discounts.discount_no', 'like', "%{$s}%")->orWhere('p.pname', 'like', "%{$s}%")))
            ->orderByDesc('claim_discounts.discount_date')->orderByDesc('claim_discounts.id')
            ->paginate(25)->withQueryString();

        return view('discounts.index', compact('rows'));
    }

    public function create()
    {
        return view('discounts.create');
    }

    /** Find the claim(s) behind an invoice number, with the balance still open on each. */
    public function lookup(Request $request)
    {
        $inv = trim((string) $request->query('invoice_no'));
        if ($inv === '') {
            return response()->json([]);
        }

        $base = fn () => Claim::query()
            ->leftJoin('insurances as i', 'i.id', '=', 'claims.insurance_id')
            ->leftJoin('patients as p', 'p.id', '=', 'claims.patient_id')
            ->select('claims.id', 'claims.invoice_no', 'claims.claim_date', 'claims.amount', 'i.iname', 'p.pno', 'p.pname')
            ->selectRaw('claims.amount - '.Claim::SETTLED_SQL.' as outstanding')
            ->where('claims.status', 'posted')->whereRaw('claims.amount > '.Claim::SETTLED_SQL);

        $found = $base()->where('claims.invoice_no', $inv)->limit(10)->get();
        if ($found->isEmpty()) {
            $found = $base()->where('claims.invoice_no', 'like', $inv.'%')->orderBy('claims.invoice_no')->limit(10)->get();
        }

        return response()->json($found->map(fn ($c) => [
            'id' => $c->id, 'invoice_no' => $c->invoice_no, 'date' => $c->claim_date->format('d M Y'),
            'insurer' => $c->iname, 'patient' => trim($c->pno.' '.$c->pname),
            'amount' => (float) $c->amount, 'outstanding' => round((float) $c->outstanding, 2),
        ])->values());
    }

    public function store(Request $request, DiscountService $service)
    {
        $data = $request->validate([
            'claim_id'      => ['required', 'exists:claims,id'],
            'discount_date' => ['required', 'date'],
            'amount'        => ['required', 'numeric', 'min:0.01'],
            'reason'        => ['nullable', 'max:191'],
        ]);

        try {
            $d = $service->create($data);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['discount' => $e->getMessage()]);
        }

        return redirect()->route('discounts.index')->with('status', "{$d->discount_no} posted.");
    }

    public function reverse(Request $request, ClaimDiscount $discount, DiscountService $service)
    {
        try {
            $service->reverse($discount, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['discount' => $e->getMessage()]);
        }

        return back()->with('status', 'Discount reversed. The invoice balance is restored.');
    }
}
