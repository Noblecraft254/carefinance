<?php

namespace App\Http\Controllers;

use App\Models\Debtor;
use App\Models\JournalLine;
use App\Models\Setting;
use Illuminate\Http\Request;
use RuntimeException;

/** Debtor statement: the other-receivables control account filtered by debtor. */
class DebtorLedgerController extends Controller
{
    public function index(Request $request)
    {
        $debtor = $request->filled('debtor_id') ? Debtor::find($request->debtor_id) : null;
        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $rows = collect();
        $opening = 0;

        if ($debtor) {
            try {
                $control = Setting::account_id('other_receivables_control');
            } catch (RuntimeException $e) {
                return redirect()->route('settings.index')->withErrors([$e->getMessage()]);
            }

            $base = fn () => JournalLine::query()
                ->where('journal_lines.account_id', $control)->where('journal_lines.debtor_id', $debtor->id)
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id');

            $prior = $base()->where('journals.journal_date', '<', $from)
                ->selectRaw('COALESCE(SUM(journal_lines.debit),0) d, COALESCE(SUM(journal_lines.credit),0) c')->first();
            $opening = (float) $prior->d - (float) $prior->c;

            $balance = $opening;
            $rows = $base()->whereBetween('journals.journal_date', [$from, $to])
                ->orderBy('journals.journal_date')->orderBy('journal_lines.id')
                ->select('journal_lines.*', 'journals.journal_no', 'journals.journal_date', 'journals.description as jdesc')->get()
                ->map(function ($l) use (&$balance) {
                    $balance += (float) $l->debit - (float) $l->credit;
                    $l->running = $balance;
                    return $l;
                });
        }

        return view('debtors.ledger', ['debtors' => Debtor::orderBy('name')->get(), 'debtor' => $debtor, 'from' => $from, 'to' => $to, 'rows' => $rows, 'opening' => $opening]);
    }
}
