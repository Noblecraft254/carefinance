<?php

namespace App\Http\Controllers;

use App\Models\Insurance;
use App\Models\JournalLine;
use App\Models\Patient;
use App\Models\Setting;
use Illuminate\Http\Request;
use RuntimeException;

/** Patient and insurer ledgers: the insurance control account filtered by patient or insurer. */
class ClaimLedgerController extends Controller
{
    public function patient(Request $request)
    {
        $subject = $request->filled('pno') ? Patient::where('pno', $request->pno)->first() : null;

        return $this->build($request, 'Patient ledger', 'patient_id', $subject, $subject ? "{$subject->pno} - {$subject->pname}" : null);
    }

    public function insurer(Request $request)
    {
        $subject = $request->filled('insurance_id') ? Insurance::find($request->insurance_id) : null;

        return $this->build($request, 'Insurance company ledger', 'insurance_company_id', $subject, $subject?->iname);
    }

    private function build(Request $request, string $title, string $dimension, $subject, ?string $subjectLabel)
    {
        $from = $request->input('from', now()->startOfYear()->toDateString());
        $to = $request->input('to', now()->toDateString());
        $rows = collect();
        $opening = 0;

        if ($subject) {
            try {
                $control = Setting::account_id('insurance_control');
            } catch (RuntimeException $e) {
                return redirect()->route('settings.index')->withErrors([$e->getMessage()]);
            }

            $base = fn () => JournalLine::query()
                ->where('journal_lines.account_id', $control)
                ->where("journal_lines.{$dimension}", $subject->id)
                ->join('journals', 'journals.id', '=', 'journal_lines.journal_id');

            $prior = $base()->where('journals.journal_date', '<', $from)
                ->selectRaw('COALESCE(SUM(journal_lines.debit),0) as d, COALESCE(SUM(journal_lines.credit),0) as c')->first();
            $opening = (float) $prior->d - (float) $prior->c;

            $balance = $opening;
            $rows = $base()->whereBetween('journals.journal_date', [$from, $to])
                ->orderBy('journals.journal_date')->orderBy('journal_lines.id')
                ->select('journal_lines.*', 'journals.journal_no', 'journals.journal_date', 'journals.description as jdesc')
                ->with('patient')->get()
                ->map(function ($l) use (&$balance) {
                    $balance += (float) $l->debit - (float) $l->credit;
                    $l->running = $balance;
                    return $l;
                });
        }

        return view('claims.ledger', [
            'title' => $title, 'dimension' => $dimension, 'subject' => $subject, 'subjectLabel' => $subjectLabel,
            'from' => $from, 'to' => $to, 'rows' => $rows, 'opening' => $opening,
            'insurances' => Insurance::orderBy('iname')->get(),
        ]);
    }
}
