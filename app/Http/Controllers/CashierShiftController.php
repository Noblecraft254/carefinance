<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RendersReports;
use App\Models\Cashier;
use App\Models\CashierShift;
use App\Models\Cashbook;
use App\Models\User;
use App\Services\CashierShiftService;
use InvalidArgumentException;
use RuntimeException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** End-of-shift collections per cashier. This is a cash-up record and report; it does not post to the GL. */
class CashierShiftController extends Controller
{
    use RendersReports;

    private const AMOUNTS = ['cash_received', 'cash_refunds', 'mpesa_received', 'mpesa_refunds', 'card_received', 'cheque_received', 'eft_received'];

    private function rules(): array
    {
        $r = [
            'cashier_id' => ['required', Rule::exists('cashiers', 'id')->where('is_active', true)],
            'shift_date' => ['required', 'date', 'before_or_equal:today'],
            'shift'      => ['required', Rule::in(CashierShift::SHIFTS)],
            'notes'      => ['nullable', 'max:255'],
        ];
        foreach (self::AMOUNTS as $a) $r[$a] = ['nullable', 'numeric', 'min:0'];

        return $r;
    }

    /** Validated data with blank amounts as 0, after checking the shift is not a duplicate and something was collected. */
    private function clean(Request $request, ?CashierShift $existing = null): array
    {
        $d = $request->validate($this->rules());
        foreach (self::AMOUNTS as $a) $d[$a] = round((float) ($d[$a] ?? 0), 2);

        if (array_sum(array_intersect_key($d, array_flip(self::AMOUNTS))) <= 0) {
            abort(back()->withInput()->withErrors(['shift' => 'Enter at least one amount.']));
        }
        $dup = CashierShift::where('cashier_id', $d['cashier_id'])->whereDate('shift_date', $d['shift_date'])->where('shift', $d['shift'])
            ->where('status', '<>', 'cancelled')->when($existing, fn ($q) => $q->where('id', '<>', $existing->id))->first();
        if ($dup) {
            abort(back()->withInput()->withErrors(['shift' => "A {$d['shift']} shift for this cashier on that date already exists ({$dup->shift_no})."]));
        }

        return $d;
    }

    public function index(Request $request)
    {
        // Level 1 = captured (awaiting verification), level 2 = verified and posted.
        $tab = in_array($request->input('tab'), ['open', 'verified', 'other'], true) ? $request->input('tab') : 'open';
        $statuses = ['open' => ['open'], 'verified' => ['verified'], 'other' => ['cancelled', 'reversed']][$tab];

        $filtered = fn () => CashierShift::query()->join('cashiers as c', 'c.id', '=', 'cashier_shifts.cashier_id')
            ->when($request->cashier_id, fn ($q, $v) => $q->where('cashier_shifts.cashier_id', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('cashier_shifts.shift_date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('cashier_shifts.shift_date', '<=', $v));
        $base = fn () => $filtered()->whereIn('cashier_shifts.status', $statuses);

        $rows = $base()->leftJoin('journals as j', 'j.id', '=', 'cashier_shifts.journal_id')
            ->select('cashier_shifts.*', 'c.name as cashier_name', 'j.journal_no')->orderByDesc('shift_date')->orderByDesc('cashier_shifts.id')->paginate(25)->withQueryString();
        $t = $base()->selectRaw('COUNT(*) n, COALESCE(SUM(cash_received-cash_refunds),0) cash, COALESCE(SUM(mpesa_received-mpesa_refunds),0) mpesa, COALESCE(SUM(card_received),0) card,
            COALESCE(SUM(cheque_received),0) cheque, COALESCE(SUM(eft_received),0) eft, COALESCE(SUM('.CashierShift::TOTAL_SQL.'),0) total')->first();
        $counts = $filtered()->selectRaw('cashier_shifts.status, COUNT(*) n')->groupBy('cashier_shifts.status')->pluck('n', 'status');

        return view('shifts.index', ['rows' => $rows, 'totals' => $t, 'tab' => $tab, 'counts' => $counts, 'cashiers' => Cashier::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('shifts.form', ['shift' => null, 'cashiers' => Cashier::where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $d = $this->clean($request);
        $s = CashierShift::create($d + ['shift_no' => 'TMP-'.uniqid(), 'created_by' => auth()->id()]);
        $s->update(['shift_no' => 'SHF-'.str_pad((string) $s->id, 6, '0', STR_PAD_LEFT)]);

        return redirect()->route('shifts.index')->with('status', "{$s->shift_no} saved. Verify it to post to the GL.")
            ->with('dialog', route('shifts.print', $s))->with('dialog_title', "Cashier shift report {$s->shift_no}");
    }

    public function edit(CashierShift $shift)
    {
        abort_unless($shift->status === 'open', 403, 'Only open shifts can be edited.');

        return view('shifts.form', ['shift' => $shift, 'cashiers' => Cashier::where('is_active', true)->orWhere('id', $shift->cashier_id)->orderBy('name')->get()]);
    }

    public function update(Request $request, CashierShift $shift)
    {
        abort_unless($shift->status === 'open', 403, 'Only open shifts can be edited.');
        $shift->update($this->clean($request, $shift));

        return redirect()->route('shifts.index')->with('status', "{$shift->shift_no} updated.");
    }

    public function verify(CashierShift $shift, CashierShiftService $service)
    {
        try {
            $service->verify($shift);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['shift' => $e->getMessage()]);
        }

        return back()->with('status', "{$shift->shift_no} verified and posted to the GL.");
    }

    public function reverse(Request $request, CashierShift $shift, CashierShiftService $service)
    {
        try {
            $service->reverse($shift, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withErrors(['shift' => $e->getMessage()]);
        }

        return back()->with('status', "{$shift->shift_no} reversed.");
    }

    /** Which cashbook receives each payment method when a shift is verified. */
    public function settings()
    {
        return view('shifts.settings', [
            'map' => DB::table('cashier_shift_cashbooks')->pluck('cashbook_id', 'method')->all(),
            'cashbooks' => Cashbook::where('is_active', true)->orderBy('name')->get(),
            'revenue' => optional(\App\Models\Setting::with('account')->where('key', 'cashier_revenue')->first())->account,
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['cashbooks' => ['required', 'array'], 'cashbooks.*' => ['nullable', 'exists:cashbooks,id']]);
        foreach (array_keys(CashierShift::METHODS) as $m) {
            $id = $data['cashbooks'][$m] ?? null;
            if ($id) DB::table('cashier_shift_cashbooks')->updateOrInsert(['method' => $m], ['cashbook_id' => $id, 'updated_at' => now(), 'created_at' => now()]);
            else DB::table('cashier_shift_cashbooks')->where('method', $m)->delete();
        }

        return back()->with('status', 'Saved.');
    }

    public function cancel(CashierShift $shift)
    {
        if ($shift->status !== 'open') {
            return back()->withErrors(['shift' => 'Only open shifts can be cancelled.']);
        }
        $shift->update(['status' => 'cancelled']);

        return back()->with('status', "{$shift->shift_no} cancelled.");
    }

    public function print(CashierShift $shift)
    {
        $name = fn ($id) => $id ? optional(User::find($id))->name : null;

        return view('shifts.print', ['journalNo' => $shift->journal_id ? DB::table('journals')->where('id', $shift->journal_id)->value('journal_no') : null, 's' => $shift->load('cashier'), 'preparedBy' => $name($shift->created_by), 'verifiedBy' => $name($shift->verified_by)]);
    }

    /** Shift summary between dates: detailed, grouped by cashier or grouped by date. */
    public function summary(Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        $report = null;

        if ($this->shouldRun($request)) {
            $shifts = CashierShift::with('cashier')->where('status', '<>', 'cancelled')->whereBetween('shift_date', [$from, $to])
                ->when($request->cashier_id, fn ($q, $v) => $q->where('cashier_id', $v))
                ->orderBy('shift_date')->orderBy('id')->get();
            $subtitle = $this->fmtDate($from).' to '.$this->fmtDate($to).($request->filled('cashier_id') ? ' | '.optional(Cashier::find($request->cashier_id))->name : ' | all cashiers').' | collections net of refunds';
            $mode = $request->input('group_by', 'detail');

            if ($mode === 'detail') {
                $rows = $shifts->map(fn ($s) => ['cells' => [$this->fmtDate($s->shift_date), $s->shift, $s->cashier->name ?? '', (float) $s->cash_received, (float) $s->cash_refunds, (float) $s->mpesa_received,
                    (float) $s->mpesa_refunds, (float) $s->card_received, (float) $s->cheque_received, (float) $s->eft_received, $s->total]])->all();
                $rows[] = ['type' => 'total', 'cells' => ['Total', '', '', (float) $shifts->sum('cash_received'), (float) $shifts->sum('cash_refunds'), (float) $shifts->sum('mpesa_received'),
                    (float) $shifts->sum('mpesa_refunds'), (float) $shifts->sum('card_received'), (float) $shifts->sum('cheque_received'), (float) $shifts->sum('eft_received'), (float) $shifts->sum('total')]];
                $report = ['title' => 'Cashier shift report (detailed)', 'subtitle' => $subtitle, 'columns' => ['Date', 'Shift', 'Cashier', 'Cash in', 'Cash refunds', 'M-Pesa in', 'M-Pesa refunds', 'Cards', 'Cheques', 'EFT / RTGS', 'Net total'],
                    'numeric' => [3, 4, 5, 6, 7, 8, 9, 10], 'rows' => $shifts->isEmpty() ? [] : $rows];
            } else {
                $groups = $mode === 'cashier' ? $shifts->groupBy(fn ($s) => $s->cashier->name ?? '') : $shifts->groupBy(fn ($s) => $s->shift_date->format('Y-m-d'));
                $rows = [];
                foreach ($groups->sortKeys() as $k => $g) {
                    $rows[] = ['cells' => [$mode === 'cashier' ? $k : $this->fmtDate($k), $g->count(), (float) $g->sum('cash_net'), (float) $g->sum('mpesa_net'), (float) $g->sum('card_received'),
                        (float) $g->sum('cheque_received'), (float) $g->sum('eft_received'), (float) $g->sum('total')]];
                }
                $rows[] = ['type' => 'total', 'cells' => ['Total', $shifts->count(), (float) $shifts->sum('cash_net'), (float) $shifts->sum('mpesa_net'), (float) $shifts->sum('card_received'),
                    (float) $shifts->sum('cheque_received'), (float) $shifts->sum('eft_received'), (float) $shifts->sum('total')]];
                $report = ['title' => 'Cashier shift report (by '.($mode === 'cashier' ? 'cashier' : 'date').')', 'subtitle' => $subtitle,
                    'columns' => [$mode === 'cashier' ? 'Cashier' : 'Date', 'Shifts', 'Cash (net)', 'M-Pesa (net)', 'Cards', 'Cheques', 'EFT / RTGS', 'Net total'], 'numeric' => [1, 2, 3, 4, 5, 6, 7],
                    'rows' => $shifts->isEmpty() ? [] : $rows];
            }
        }

        return $this->respond($request, 'Cashier shift report', $report, 'reports.forms.shift-summary', ['cashiers' => Cashier::orderBy('name')->get(), 'from' => $from, 'to' => $to]);
    }
}
