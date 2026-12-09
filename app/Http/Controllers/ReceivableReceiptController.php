<?php

namespace App\Http\Controllers;

use App\Models\Cashbook;
use App\Models\Debtor;
use App\Models\ReceivableInvoice;
use App\Models\ReceivableReceipt;
use App\Services\ReceivableService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class ReceivableReceiptController extends Controller
{
    public function index(Request $request)
    {
        $rows = ReceivableReceipt::with(['debtor', 'cashbook'])->withCount('allocations')
            ->when($request->debtor_id, fn ($q, $v) => $q->where('debtor_id', $v))
            ->orderByDesc('receipt_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('rreceipts.index', ['rows' => $rows, 'debtors' => Debtor::orderBy('name')->get()]);
    }

    public function create(Request $request)
    {
        $invoices = collect();
        if ($request->filled('debtor_id')) {
            $invoices = ReceivableInvoice::query()
                ->select('receivable_invoices.*')
                ->selectRaw(ReceivableInvoice::PAID_SQL.' as paid')
                ->selectRaw(ReceivableInvoice::CREDIT_SQL.' as credited')
                ->where('debtor_id', $request->debtor_id)->where('status', 'posted')
                ->whereRaw('receivable_invoices.total > '.ReceivableInvoice::SETTLED_SQL)
                ->orderBy('invoice_date')->orderBy('id')->get();
        }

        return view('rreceipts.create', [
            'debtors' => Debtor::where('is_active', true)->orderBy('name')->get(),
            'cashbooks' => Cashbook::where('is_active', true)->orderBy('name')->get(),
            'invoices' => $invoices,
        ]);
    }

    public function store(Request $request, ReceivableService $service)
    {
        $data = $request->validate([
            'debtor_id'    => ['required', 'exists:debtors,id'],
            'receipt_date' => ['required', 'date'],
            'reference'    => ['required', 'max:100'],
            'cashbook_id'  => ['required', 'exists:cashbooks,id'],
            'amount'       => ['required', 'numeric', 'min:0.01'],
            'alloc'        => ['required', 'array'],
            'alloc.*'      => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $receipt = $service->recordReceipt($data, $data['alloc']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['receipt' => $e->getMessage()]);
        }

        return redirect()->route('rreceipts.show', $receipt)->with('status', 'Receipt recorded and posted.');
    }

    public function show(ReceivableReceipt $receipt)
    {
        $receipt->load(['debtor', 'cashbook', 'allocations.invoice']);

        return view('rreceipts.show', compact('receipt'));
    }

    public function reverse(Request $request, ReceivableReceipt $receipt, ReceivableService $service)
    {
        try {
            $service->reverseReceipt($receipt, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['receipt' => $e->getMessage()]);
        }

        return back()->with('status', 'Receipt reversed. The invoices are outstanding again.');
    }
}
