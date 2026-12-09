<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\CostCenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Petty cash analysis: verified vouchers only, split by cost centre and expense account. */
class PettyCashReportController extends Controller
{
    use RendersReports;

    public function analysis(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $report = null;

        if ($this->shouldRun($request)) {
            $ccId = $request->integer('cost_center_id') ?: null;
            $lines = DB::table('petty_cash_allocations as a')
                ->join('petty_cash_vouchers as v', 'v.id', '=', 'a.voucher_id')
                ->join('cost_centers as c', 'c.id', '=', 'a.cost_center_id')
                ->leftJoin('accounts as ac', 'ac.id', '=', 'a.account_id')
                ->leftJoin('payees as p', 'p.id', '=', 'v.payee_id')
                ->where('v.status', 'verified')->whereBetween('v.pcv_date', [$from, $to])
                ->when($ccId, fn ($q) => $q->where('a.cost_center_id', $ccId))
                ->select('a.voucher_id', 'a.amount', 'a.description', 'v.pcv_no', 'v.pcv_date', 'v.purpose', 'c.id as cc_id', 'c.name as cc_name',
                         'ac.code as ac_code', 'ac.name as ac_name', 'p.name as payee')
                ->selectRaw("(SELECT GROUP_CONCAT(r.receipt_ref SEPARATOR ', ') FROM petty_cash_receipts r WHERE r.voucher_id = v.id) as refs")
                ->orderBy('c.name')->orderBy('v.pcv_date')->orderBy('v.id')->get();

            $subtitle = $this->fmtDate($from).' to '.$this->fmtDate($to).' | '.($ccId ? optional(CostCenter::find($ccId))->name : 'All cost centres').' | verified vouchers only';
            $rows = [];
            $grand = 0.0;

            if ($request->boolean('grouped')) {
                $title = 'Petty cash analysis (grouped by cost centre)';
                $grandVouchers = [];
                foreach ($lines->groupBy('cc_id') as $group) {
                    $first = true; $ccTotal = 0.0; $ccVouchers = [];
                    foreach ($group->groupBy(fn ($l) => $l->ac_code.'|'.$l->ac_name) as $acLines) {
                        $f = $acLines->first(); $sum = (float) $acLines->sum('amount'); $vs = $acLines->pluck('voucher_id')->unique();
                        $rows[] = ['cells' => [$first ? $f->cc_name : '', trim($f->ac_code.' '.$f->ac_name), $vs->count(), $sum]];
                        $first = false; $ccTotal += $sum; $ccVouchers = array_merge($ccVouchers, $vs->all());
                    }
                    $rows[] = ['type' => 'total', 'cells' => ['Total '.$group->first()->cc_name, '', count(array_unique($ccVouchers)), $ccTotal]];
                    $grand += $ccTotal; $grandVouchers = array_merge($grandVouchers, $ccVouchers);
                }
                $rows[] = ['type' => 'total', 'cells' => ['Grand total', '', count(array_unique($grandVouchers)), $grand]];
                $columns = ['Cost centre', 'Expense account', 'Vouchers', 'Amount']; $numeric = [3];
            } else {
                $title = 'Petty cash analysis (listing)';
                foreach ($lines->groupBy('cc_id') as $group) {
                    $rows[] = ['type' => 'section', 'label' => $group->first()->cc_name];
                    foreach ($group as $l) {
                        $rows[] = ['cells' => [$this->fmtDate($l->pcv_date), $l->pcv_no, $l->payee, $l->refs, trim($l->ac_code.' '.$l->ac_name), $l->description ?: $l->purpose, (float) $l->amount]];
                    }
                    $sum = (float) $group->sum('amount'); $grand += $sum;
                    $rows[] = ['type' => 'total', 'cells' => ['', '', '', '', '', 'Total '.$group->first()->cc_name, $sum]];
                }
                $rows[] = ['type' => 'total', 'cells' => ['', '', '', '', '', 'Grand total', $grand]];
                $columns = ['Date', 'PCV no.', 'Payee', 'Receipt refs', 'Expense account', 'Description', 'Amount']; $numeric = [6];
            }

            $report = ['title' => $title, 'subtitle' => $subtitle, 'columns' => $columns, 'numeric' => $numeric, 'rows' => $lines->isEmpty() ? [] : $rows];
        }

        return $this->respond($request, 'Petty cash analysis', $report, 'reports.forms.petty-analysis',
            ['costCenters' => CostCenter::orderBy('name')->get(), 'from' => $from, 'to' => $to]);
    }
}
