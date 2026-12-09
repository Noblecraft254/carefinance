<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\BankTransfer;
use App\Models\Cashbook;
use App\Services\CashbookService;
use App\Services\TransferService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class BankingController extends Controller
{
    use RendersReports;

    public function transfers(Request $request)
    {
        $rows = BankTransfer::with(['from', 'to'])
            ->when($request->cashbook_id, fn ($q, $id) => $q->where(fn ($w) => $w->where('from_cashbook_id', $id)->orWhere('to_cashbook_id', $id)))
            ->orderByDesc('transfer_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('banking.transfers', ['rows' => $rows, 'cashbooks' => Cashbook::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request, TransferService $service)
    {
        $data = $request->validate([
            'transfer_date'    => ['required', 'date'],
            'from_cashbook_id' => ['required', 'exists:cashbooks,id'],
            'to_cashbook_id'   => ['required', 'exists:cashbooks,id'],
            'amount'           => ['required', 'numeric', 'min:0.01'],
            'reference'        => ['nullable', 'max:100'],
            'description'      => ['nullable', 'max:191'],
        ]);

        try {
            $t = $service->record($data);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['transfer' => $e->getMessage()]);
        }

        return back()->with('status', "{$t->transfer_no} posted.");
    }

    public function reverse(Request $request, BankTransfer $transfer, TransferService $service)
    {
        try {
            $service->reverse($transfer, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['transfer' => $e->getMessage()]);
        }

        return back()->with('status', "{$transfer->transfer_no} reversed.");
    }

    public function cashbooks(CashbookService $cash)
    {
        $rows = Cashbook::orderBy('type')->orderBy('name')->get()->map(function ($cb) use ($cash) {
            $cb->balance = $cash->balance($cb);
            return $cb;
        });

        return view('banking.cashbooks', compact('rows'));
    }

    public function ledger(Request $request, CashbookService $cash)
    {
        [$from, $to] = $this->dateRange($request);
        $cashbooks = Cashbook::orderBy('name')->get();
        $report = null;

        if ($this->shouldRun($request) && $request->filled('cashbook_id')) {
            $cashbook = Cashbook::findOrFail($request->cashbook_id);
            [$opening, $lines] = $cash->statement($cashbook, $from, $to);

            $rows = [['cells' => ['', '', '', 'Opening balance', '', '', $opening]]];
            foreach ($lines as $l) {
                $rows[] = ['cells' => [$this->fmtDate($l->journal_date), $l->journal_no, str_replace('_', ' ', $l->source_type), $l->description ?: $l->jdesc,
                                       $l->debit > 0 ? (float) $l->debit : '', $l->credit > 0 ? (float) $l->credit : '', (float) $l->running]];
            }
            $rows[] = ['type' => 'total', 'cells' => ['', '', '', 'Closing balance', (float) $lines->sum('debit'), (float) $lines->sum('credit'), $lines->isEmpty() ? $opening : (float) $lines->last()->running]];

            $report = ['title' => 'Cashbook ledger - '.$cashbook->name, 'subtitle' => $this->fmtDate($from).' to '.$this->fmtDate($to),
                       'columns' => ['Date', 'Journal', 'Type', 'Description', 'Money in', 'Money out', 'Balance'], 'numeric' => [4, 5, 6], 'rows' => $rows];
        }

        return $this->respond($request, 'Cashbook ledger', $report, 'reports.forms.cashbook-ledger', ['cashbooks' => $cashbooks, 'from' => $from, 'to' => $to]);
    }
}
