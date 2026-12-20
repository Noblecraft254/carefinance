<?php

namespace App\Http\Controllers;

use App\Models\BankReconciliation;
use App\Models\Cashbook;
use App\Services\BankReconciliationService;
use App\Services\CashbookService;
use App\Support\Report;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class BankReconciliationController extends Controller
{
    public function index(Request $request)
    {
        $rows = BankReconciliation::query()->join('cashbooks as c', 'c.id', '=', 'bank_reconciliations.cashbook_id')
            ->when($request->cashbook_id, fn ($q, $v) => $q->where('bank_reconciliations.cashbook_id', $v))
            ->select('bank_reconciliations.*', 'c.name as cashbook_name')
            ->orderByDesc('bank_reconciliations.statement_date')->orderByDesc('bank_reconciliations.id')->paginate(25)->withQueryString();

        return view('banking.reconciliations', ['rows' => $rows, 'cashbooks' => Cashbook::whereIn('type', ['bank', 'mpesa'])->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, BankReconciliationService $service)
    {
        $data = $request->validate(['cashbook_id' => ['required', 'exists:cashbooks,id'], 'statement_date' => ['required', 'date'], 'statement_balance' => ['required', 'numeric']]);

        try {
            $r = $service->start((int) $data['cashbook_id'], $data['statement_date'], (float) $data['statement_balance']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['recon' => $e->getMessage()]);
        }

        return redirect()->route('banking.recon.show', $r);
    }

    public function show(BankReconciliation $reconciliation, BankReconciliationService $service, CashbookService $cash)
    {
        $r = $reconciliation;
        $cashbook = Cashbook::findOrFail($r->cashbook_id);

        if ($r->status === 'completed') {
            return view('banking.reconcile', ['r' => $r, 'cashbook' => $cashbook, 'report' => $service->report($r), 'lines' => collect(), 'ticked' => [], 'base' => 0, 'bookBalance' => 0]);
        }

        return view('banking.reconcile', [
            'r' => $r, 'cashbook' => $cashbook, 'report' => null, 'lines' => $service->lines($r), 'ticked' => $service->ticked($r),
            'base' => $service->clearedBefore($r), 'bookBalance' => $cash->balance($cashbook, $r->statement_date->toDateString()),
        ]);
    }

    public function save(Request $request, BankReconciliation $reconciliation, BankReconciliationService $service)
    {
        $data = $request->validate(['statement_date' => ['required', 'date'], 'statement_balance' => ['required', 'numeric'], 'lines' => ['nullable', 'array'], 'lines.*' => ['integer']]);
        $ids = $data['lines'] ?? [];

        try {
            if ($request->input('action') === 'complete') {
                $service->complete($reconciliation, $ids, $data['statement_date'], (float) $data['statement_balance']);

                return redirect()->route('banking.recon.show', $reconciliation)->with('status', 'Reconciliation completed.');
            }
            $service->save($reconciliation, $ids, $data['statement_date'], (float) $data['statement_balance']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            // Keep what was ticked so the work is not lost when completing fails.
            try { $service->save($reconciliation, $ids, $data['statement_date'], (float) $data['statement_balance']); } catch (\Throwable $ignore) {}

            return back()->withErrors(['recon' => $e->getMessage()]);
        }

        return back()->with('status', 'Progress saved.');
    }

    public function print(Request $request, BankReconciliation $reconciliation, BankReconciliationService $service)
    {
        $report = $service->report($reconciliation);

        return $request->boolean('export') ? Report::xlsx($report, 'bank-reconciliation-'.$reconciliation->statement_date->format('Ymd')) : view('reports.print', compact('report'));
    }

    public function reopen(BankReconciliation $reconciliation, BankReconciliationService $service)
    {
        try {
            $service->reopen($reconciliation);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['recon' => $e->getMessage()]);
        }

        return redirect()->route('banking.recon.show', $reconciliation)->with('status', 'Re-opened. Change the ticks and complete it again.');
    }

    public function discard(BankReconciliation $reconciliation, BankReconciliationService $service)
    {
        try {
            $service->discard($reconciliation);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['recon' => $e->getMessage()]);
        }

        return redirect()->route('banking.recon.index')->with('status', 'Discarded.');
    }
}
