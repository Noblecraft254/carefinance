<?php

namespace App\Http\Controllers;

use App\Models\Cashbook;
use App\Models\Claim;
use App\Models\Insurance;
use App\Models\Remittance;
use App\Services\RemittanceService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class RemittanceController extends Controller
{
    public function index(Request $request)
    {
        $rows = Remittance::with(['insurance', 'cashbook'])->withCount('allocations')
            ->when($request->insurance_id, fn ($q, $v) => $q->where('insurance_id', $v))
            ->orderByDesc('remit_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('remittances.index', [
            'rows' => $rows,
            'insurances' => Insurance::orderBy('iname')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $claims = collect();
        if ($request->filled('insurance_id')) {
            $claims = Claim::query()
                ->leftJoin('patients as p', 'p.id', '=', 'claims.patient_id')
                ->select('claims.*')
                ->selectRaw(Claim::PAID_SQL.' as paid')
                ->selectRaw(Claim::DISCOUNT_SQL.' as discount')
                ->where('claims.insurance_id', $request->insurance_id)
                ->where('claims.status', 'posted')
                ->whereRaw('claims.amount > '.Claim::SETTLED_SQL)
                ->orderBy('claims.claim_date')->orderBy('claims.id')->get();
        }

        return view('remittances.create', [
            'insurances' => Insurance::where('status', 1)->orderBy('iname')->get(),
            'cashbooks'  => Cashbook::where('is_active', true)->orderBy('name')->get(),
            'claims'     => $claims,
        ]);
    }

    public function store(Request $request, RemittanceService $service)
    {
        $data = $request->validate([
            'insurance_id' => ['required', 'exists:insurances,id'],
            'remit_date'   => ['required', 'date'],
            'reference'    => ['required', 'max:100'],
            'cashbook_id'  => ['required', 'exists:cashbooks,id'],
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'alloc'        => ['required', 'array'],
            'alloc.*'      => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $remittance = $service->record($data, $data['alloc']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['remittance' => $e->getMessage()]);
        }

        return redirect()->route('remittances.show', $remittance)->with('status', 'Remittance recorded and posted.');
    }

    public function show(Remittance $remittance)
    {
        $remittance->load(['insurance', 'cashbook', 'allocations.claim.patient']);

        return view('remittances.show', compact('remittance'));
    }

    public function reverse(Request $request, Remittance $remittance, RemittanceService $service)
    {
        try {
            $service->reverse($remittance, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['remittance' => $e->getMessage()]);
        }

        return back()->with('status', 'Remittance reversed. The invoices are outstanding again.');
    }
}
