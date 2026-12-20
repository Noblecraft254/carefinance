<?php

namespace App\Http\Controllers;

use App\Models\Cashbook;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/** Paying PAYE, NSSF, SHIF, housing levy and other deductions over to the authorities. */
class PayrollRemitController extends Controller
{
    public function index(PayrollService $svc)
    {
        $liabilities = collect($svc->liabilities())->map(fn ($v, $k) => ['key' => $k, 'label' => $v[0], 'mapped' => (bool) $v[1], 'outstanding' => $svc->outstanding($v[1])]);

        return view('payroll.remit.index', [
            'liabilities' => $liabilities, 'cashbooks' => Cashbook::where('is_active', true)->orderBy('name')->get(),
            'history' => DB::table('payroll_remittances as r')->join('cashbooks as c', 'c.id', '=', 'r.cashbook_id')->leftJoin('journals as j', 'j.id', '=', 'r.journal_id')
                ->select('r.*', 'c.name as cashbook', 'j.journal_no')->orderByDesc('r.id')->paginate(25),
        ]);
    }

    public function store(Request $r, PayrollService $svc)
    {
        $d = $r->validate(['liability' => 'required|string', 'amount' => 'required|numeric|min:0.01', 'cashbook_id' => 'required|exists:cashbooks,id', 'remit_date' => 'required|date', 'reference' => 'nullable|string|max:100']);
        try {
            $svc->remit($d);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors($e->getMessage());
        }

        return back()->with('status', 'Remittance posted.');
    }

    public function reverse(Request $r, int $remittance, PayrollService $svc)
    {
        try {
            $svc->reverseRemit($remittance, $r->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors($e->getMessage());
        }

        return back()->with('status', 'Remittance reversed.');
    }
}
