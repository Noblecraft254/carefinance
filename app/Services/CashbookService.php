<?php

namespace App\Services;

use App\Models\Cashbook;
use App\Models\JournalLine;

/** Cashbook balances and statements come straight from the GL lines on the cashbook's account. */
class CashbookService
{
    private function lines(Cashbook $cashbook)
    {
        return JournalLine::query()
            ->where('journal_lines.account_id', $cashbook->account_id)
            ->join('journals', 'journals.id', '=', 'journal_lines.journal_id');
    }

    public function balance(Cashbook $cashbook, ?string $asOf = null): float
    {
        $r = $this->lines($cashbook)
            ->when($asOf, fn ($q) => $q->where('journals.journal_date', '<=', $asOf))
            ->selectRaw('COALESCE(SUM(journal_lines.debit),0) d, COALESCE(SUM(journal_lines.credit),0) c')->first();

        return round((float) $r->d - (float) $r->c, 2);
    }

    /** @return array{0: float, 1: \Illuminate\Support\Collection} opening balance and statement rows with a running balance */
    public function statement(Cashbook $cashbook, string $from, string $to): array
    {
        $opening = $this->balance($cashbook, date('Y-m-d', strtotime($from.' -1 day')));

        $balance = $opening;
        $rows = $this->lines($cashbook)
            ->whereBetween('journals.journal_date', [$from, $to])
            ->orderBy('journals.journal_date')->orderBy('journal_lines.id')
            ->select('journal_lines.*', 'journals.journal_no', 'journals.journal_date', 'journals.source_type', 'journals.description as jdesc')
            ->get()
            ->map(function ($l) use (&$balance) {
                $balance += (float) $l->debit - (float) $l->credit;
                $l->running = round($balance, 2);
                return $l;
            });

        return [$opening, $rows];
    }
}
