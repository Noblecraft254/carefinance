<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Debtor;
use App\Models\ReceivableInvoice;
use App\Services\ReceivableService;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class ReceivableInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $rows = ReceivableInvoice::query()
            ->leftJoin('debtors as d', 'd.id', '=', 'receivable_invoices.debtor_id')
            ->select('receivable_invoices.*', 'd.name as debtor_name')
            ->selectRaw(ReceivableInvoice::PAID_SQL.' as paid')
            ->selectRaw(ReceivableInvoice::CREDIT_SQL.' as credited')
            ->when($request->debtor_id, fn ($q, $v) => $q->where('receivable_invoices.debtor_id', $v))
            ->when($request->status, fn ($q, $v) => $q->where('receivable_invoices.status', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('receivable_invoices.invoice_no', 'like', "%{$s}%")->orWhere('d.name', 'like', "%{$s}%")))
            ->orderByDesc('receivable_invoices.invoice_date')->orderByDesc('receivable_invoices.id')
            ->paginate(25)->withQueryString();

        return view('rinvoices.index', ['rows' => $rows, 'debtors' => Debtor::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('rinvoices.create', [
            'debtors' => Debtor::where('is_active', true)->orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, ReceivableService $service)
    {
        $data = $request->validate([
            'debtor_id'    => ['required', 'exists:debtors,id'],
            'invoice_date' => ['required', 'date'],
            'due_date'     => ['nullable', 'date'],
            'invoice_no'   => ['nullable', 'max:50'],
            'description'  => ['nullable', 'max:191'],
            'lines'        => ['required', 'array'],
            'lines.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $invoice = $service->createInvoice($data, $data['lines']);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['invoice' => $e->getMessage()]);
        }

        return redirect()->route('rinvoices.show', $invoice)->with('status', "{$invoice->invoice_no} posted.");
    }

    public function show(ReceivableInvoice $invoice)
    {
        $invoice->load(['debtor', 'lines.account']);
        $paid = app(ReceivableService::class)->paid($invoice->id);
        $credited = app(ReceivableService::class)->credited($invoice->id);

        return view('rinvoices.show', compact('invoice', 'paid', 'credited'));
    }

    public function reverse(Request $request, ReceivableInvoice $invoice, ReceivableService $service)
    {
        try {
            $service->reverseInvoice($invoice, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', 'Invoice reversed.');
    }
}
