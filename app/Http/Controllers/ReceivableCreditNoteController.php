<?php

namespace App\Http\Controllers;

use App\Models\Debtor;
use App\Models\ReceivableCreditNote;
use App\Models\ReceivableInvoice;
use App\Services\ReceivableService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class ReceivableCreditNoteController extends Controller
{
    public function index(Request $request)
    {
        $rows = ReceivableCreditNote::query()
            ->join('receivable_invoices as i', 'i.id', '=', 'receivable_credit_notes.invoice_id')
            ->leftJoin('debtors as d', 'd.id', '=', 'receivable_credit_notes.debtor_id')
            ->select('receivable_credit_notes.*', 'i.invoice_no', 'd.name as debtor_name')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('i.invoice_no', 'like', "%{$s}%")
                ->orWhere('receivable_credit_notes.credit_note_no', 'like', "%{$s}%")->orWhere('d.name', 'like', "%{$s}%")))
            ->orderByDesc('receivable_credit_notes.note_date')->orderByDesc('receivable_credit_notes.id')
            ->paginate(25)->withQueryString();

        return view('rcredit.index', compact('rows'));
    }

    public function create(Request $request)
    {
        $invoices = collect();
        if ($request->filled('debtor_id')) {
            $invoices = ReceivableInvoice::query()->select('receivable_invoices.*')
                ->selectRaw('receivable_invoices.total - '.ReceivableInvoice::SETTLED_SQL.' as outstanding')
                ->where('debtor_id', $request->debtor_id)->where('status', 'posted')
                ->whereRaw('receivable_invoices.total > '.ReceivableInvoice::SETTLED_SQL)
                ->orderBy('invoice_date')->get();
        }

        return view('rcredit.create', ['debtors' => Debtor::where('is_active', true)->orderBy('name')->get(), 'invoices' => $invoices]);
    }

    public function store(Request $request, ReceivableService $service)
    {
        $data = $request->validate([
            'invoice_id' => ['required', 'exists:receivable_invoices,id'],
            'note_date'  => ['required', 'date'],
            'amount'     => ['required', 'numeric', 'min:0.01'],
            'reason'     => ['nullable', 'max:191'],
        ]);

        try {
            $n = $service->createCreditNote($data);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['credit' => $e->getMessage()]);
        }

        return redirect()->route('rcredit.index')->with('status', "{$n->credit_note_no} posted.");
    }

    public function reverse(Request $request, ReceivableCreditNote $note, ReceivableService $service)
    {
        try {
            $service->reverseCreditNote($note, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['credit' => $e->getMessage()]);
        }

        return back()->with('status', 'Credit note reversed.');
    }
}
