<?php

namespace App\Http\Controllers;

use App\Exceptions\ClaimRowsInvalid;
use App\Models\Claim;
use App\Models\Insurance;
use App\Models\Patient;
use App\Services\ClaimBatchService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class ClaimController extends Controller
{
    /** Claim details (posted and reversed). Staged and rejected upload rows are shown on their batch. */
    public function index(Request $request)
    {
        $claims = Claim::query()
            ->leftJoin('insurances as i', 'i.id', '=', 'claims.insurance_id')
            ->leftJoin('claim_batches as b', 'b.id', '=', 'claims.batch_id')
            ->whereIn('claims.status', ['posted', 'reversed'])
            ->select('claims.*', 'i.iname', 'b.batch_no')
            ->selectRaw(Claim::PAID_SQL.' as paid')
            ->selectRaw(Claim::DISCOUNT_SQL.' as discount')
            ->when($request->insurance_id, fn ($q, $v) => $q->where('claims.insurance_id', $v))
            ->when($request->batch_id, fn ($q, $v) => $q->where('claims.batch_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('claims.status', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('claims.claim_date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('claims.claim_date', '<=', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('claims.invoice_no', 'like', "%{$s}%")->orWhere('claims.pno', 'like', "%{$s}%")->orWhere('claims.pname', 'like', "%{$s}%")
                ->orWhere('claims.account_no', 'like', "%{$s}%")))
            ->orderByDesc('claims.claim_date')->orderByDesc('claims.id')
            ->paginate(25)->withQueryString();

        return view('claims.index', ['claims' => $claims, 'insurances' => Insurance::where('status', 1)->orderBy('iname')->get()]);
    }

    /** Single entry: one insurance company, several patients and services. */
    public function create()
    {
        return view('claims.create', ['insurances' => Insurance::where('status', 1)->orderBy('iname')->get()]);
    }

    public function store(Request $request, ClaimBatchService $service)
    {
        $data = $request->validate([
            'insurance_id' => ['required', 'exists:insurances,id'],
            'rows'         => ['required', 'array', 'min:1', 'max:200'],
            'rows.*.claim_date' => ['nullable', 'date'],
            'rows.*.pno'        => ['nullable', 'max:30'],
            'rows.*.pname'      => ['nullable', 'max:50'],
            'rows.*.invoice_no' => ['nullable', 'max:50'],
            'rows.*.service'    => ['nullable', 'max:255'],
            'rows.*.account_no' => ['nullable', 'max:50'],
            'rows.*.amount'     => ['nullable', 'numeric'],
        ]);

        try {
            $batch = $service->captureManual((int) $data['insurance_id'], $data['rows']);
        } catch (ClaimRowsInvalid $e) {
            return back()->withInput()->withErrors(['claim' => $e->messages]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['claim' => $e->getMessage()]);
        }

        return redirect()->route('claims.batches.show', $batch)->with('status', "{$batch->batch_no} posted with {$batch->claim_count} claim(s).");
    }

    public function reverse(Request $request, Claim $claim, ClaimBatchService $service)
    {
        try {
            $service->reverseClaim($claim, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['claim' => $e->getMessage()]);
        }

        return back()->with('status', 'Claim reversed.');
    }

    public function patientLookup(Request $request)
    {
        $p = Patient::where('pno', $request->query('pno'))->first();

        return response()->json($p ? ['found' => true, 'pname' => $p->pname] : ['found' => false]);
    }
}
