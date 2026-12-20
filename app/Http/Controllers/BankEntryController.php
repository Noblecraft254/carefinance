<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\BankEntry;
use App\Models\Cashbook;
use App\Models\Setting;
use App\Services\BankEntryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;

/** Bank interest, bank charges and other items that appear on the bank statement before they are in the cashbook. */
class BankEntryController extends Controller
{
    public function index(Request $request)
    {
        $rows = BankEntry::with(['cashbook', 'account'])
            ->when($request->cashbook_id, fn ($q, $v) => $q->where('cashbook_id', $v))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('entry_date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('entry_date', '<=', $v))
            ->orderByDesc('entry_date')->orderByDesc('id')->paginate(25)->withQueryString();

        // Default GL account per entry type, so the form can preselect it.
        $defaults = [];
        foreach (BankEntry::TYPES as $k => $t) {
            $defaults[$k] = $t[2] ? (int) Setting::where('key', $t[2])->value('account_id') : null;
        }

        return view('banking.entries', [
            'rows' => $rows, 'defaults' => $defaults,
            'cashbooks' => Cashbook::whereIn('type', ['bank', 'mpesa'])->where('is_active', true)->orderBy('name')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, BankEntryService $service)
    {
        $data = $request->validate([
            'entry_date'  => ['required', 'date'],
            'cashbook_id' => ['required', 'exists:cashbooks,id'],
            'type'        => ['required', Rule::in(array_keys(BankEntry::TYPES))],
            'amount'      => ['required', 'numeric', 'min:0.01'],
            'account_id'  => ['nullable', 'exists:accounts,id'],
            'reference'   => ['nullable', 'max:100'],
            'description' => ['nullable', 'max:191'],
        ]);

        try {
            $e = $service->record($data);
        } catch (InvalidArgumentException|RuntimeException $ex) {
            return back()->withInput()->withErrors(['entry' => $ex->getMessage()]);
        }

        return back()->with('status', "{$e->entry_no} posted.");
    }

    public function reverse(Request $request, BankEntry $entry, BankEntryService $service)
    {
        try {
            $service->reverse($entry, $request->input('reason'));
        } catch (InvalidArgumentException|RuntimeException $ex) {
            return back()->withErrors(['entry' => $ex->getMessage()]);
        }

        return back()->with('status', "{$entry->entry_no} reversed.");
    }
}
