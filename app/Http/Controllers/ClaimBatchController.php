<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\ClaimBatch;
use App\Models\User;
use App\Services\ClaimBatchService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

/** Claim batches (master) and their claims (details). */
class ClaimBatchController extends Controller
{
    public function index(Request $request)
    {
        $rows = ClaimBatch::query()
            ->leftJoin('users as u', 'u.id', '=', 'claim_batches.created_by')
            ->leftJoin('accounts as a', 'a.id', '=', 'claim_batches.control_account_id')
            ->leftJoin('insurances as i', 'i.id', '=', 'claim_batches.insurance_id')
            ->select('claim_batches.*', 'u.name as staff', 'a.code as control_code', 'a.name as control_name', 'i.iname')
            ->selectRaw("(SELECT COUNT(DISTINCT insurance_id) FROM claims WHERE claims.batch_id = claim_batches.id AND claims.status IN ('staged','posted','reversed')) AS insurers")
            ->when($request->status, fn ($q, $v) => $q->where('claim_batches.status', $v))
            ->when($request->source, fn ($q, $v) => $q->where('claim_batches.source', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('claim_batches.batch_no', 'like', "%{$s}%")->orWhere('claim_batches.filename', 'like', "%{$s}%")))
            ->orderByDesc('claim_batches.id')->paginate(25)->withQueryString();

        return view('claims.batches', compact('rows'));
    }

    public function show(Request $request, ClaimBatch $batch)
    {
        $batch->load(['controlAccount', 'revenueAccount', 'insurance']);

        $counts = Claim::where('batch_id', $batch->id)->selectRaw('status, COUNT(*) n, COALESCE(SUM(amount),0) t')->groupBy('status')->get()->keyBy('status');
        $rows = Claim::query()->where('claims.batch_id', $batch->id)
            ->leftJoin('insurances as i', 'i.id', '=', 'claims.insurance_id')
            ->select('claims.*', 'i.iname')
            ->selectRaw(Claim::PAID_SQL.' as paid')->selectRaw(Claim::DISCOUNT_SQL.' as discount')
            ->when($request->show === 'problems', fn ($q) => $q->where('claims.status', 'rejected'))
            ->orderByRaw("claims.status = 'rejected' DESC")->orderBy('claims.row_no')->orderBy('claims.id')
            ->paginate(100)->withQueryString();

        return view('claims.batch-show', [
            'batch' => $batch, 'rows' => $rows, 'counts' => $counts,
            'staff' => optional(User::find($batch->created_by))->name,
        ]);
    }

    public function post(ClaimBatch $batch, ClaimBatchService $service)
    {
        set_time_limit(300);
        try {
            $service->post($batch);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['batch' => 'Nothing was posted: '.$e->getMessage()]);
        }

        return redirect()->route('claims.batches.show', $batch)->with('status', "{$batch->batch_no} posted.");
    }

    public function reverse(Request $request, ClaimBatch $batch, ClaimBatchService $service)
    {
        set_time_limit(300);
        try {
            $service->reverseBatch($batch, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['batch' => 'Nothing was reversed. '.$e->getMessage()]);
        }

        return back()->with('status', "{$batch->batch_no} reversed.");
    }

    public function discard(ClaimBatch $batch, ClaimBatchService $service)
    {
        try {
            $service->discard($batch);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['batch' => $e->getMessage()]);
        }

        return redirect()->route('claims.batches.index')->with('status', "{$batch->batch_no} discarded.");
    }
}
