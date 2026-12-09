<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalLine;
use Illuminate\Http\Request;

class LedgerController extends Controller
{
    private const DIMENSIONS = ['patient_id', 'insurance_company_id', 'supplier_id', 'debtor_id', 'payee_id', 'cost_center_id', 'cashbook_id'];

    public function index(Request $request)
    {
        $accounts = Account::orderBy('code')->get();
        $account = $request->filled('account_id') ? Account::find($request->account_id) : null;
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $dimension = in_array($request->dimension, self::DIMENSIONS) ? $request->dimension : null;

        $rows = collect();
        $opening = 0;

        if ($account) {
            $scope = fn ($q) => $q->where('account_id', $account->id)
                ->when($dimension && $request->filled('dimension_id'), fn ($q) => $q->where($dimension, $request->dimension_id));

            $sign = $account->isDebitNormal() ? 1 : -1;

            $prior = $scope(JournalLine::query())
                ->whereHas('journal', fn ($q) => $q->where('journal_date', '<', $from))
                ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
            $opening = ($prior->d - $prior->c) * $sign;

            $lines = $scope(JournalLine::query())
                ->with('journal')
                ->whereHas('journal', fn ($q) => $q->whereBetween('journal_date', [$from, $to]))
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id')
                ->orderBy('journals.journal_date')->orderBy('journal_lines.id')
                ->select('journal_lines.*')->get();

            $balance = $opening;
            $rows = $lines->map(function ($l) use (&$balance, $sign) {
                $balance += ($l->debit - $l->credit) * $sign;
                $l->running = $balance;
                return $l;
            });
        }

        return view('ledger.index', compact('accounts', 'account', 'from', 'to', 'rows', 'opening', 'dimension'));
    }
}
