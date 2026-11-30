<?php
namespace App\Http\Controllers;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller {
    public function index(Request $r) {
        $accounts = Account::when($r->q, fn($q, $s) => $q->where(fn($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")))
            ->when($r->type, fn($q, $t) => $q->where('type', $t))
            ->orderBy('code')->paginate(25)->withQueryString();
        return view('accounts.index', compact('accounts'));
    }
    public function create() { return view('accounts.form', ['account' => new Account(['is_active' => true])]); }
    public function store(Request $r) {
        Account::create($this->data($r));
        return redirect()->route('accounts.index')->with('ok', 'Account created.');
    }
    public function edit(Account $account) { return view('accounts.form', compact('account')); }
    public function update(Request $r, Account $account) {
        $account->update($this->data($r, $account));
        return redirect()->route('accounts.index')->with('ok', 'Account updated.');
    }
    public function destroy(Account $account) {
        if ($account->invoices()->exists() || $account->receipts()->exists() || \App\Models\JournalLine::where('account_id', $account->id)->exists() || \App\Models\InvoiceItem::where('account_id', $account->id)->exists())
            return back()->withErrors('Account is used in transactions; deactivate it instead.');
        $account->delete();
        return back()->with('ok', 'Account deleted.');
    }
    private function data(Request $r, ?Account $a = null): array {
        $d = $r->validate([
            'code' => ['required', 'max:20', Rule::unique('accounts', 'code')->ignore($a)],
            'name' => 'required|max:255',
            'type' => 'required|in:asset,liability,equity,income,expense',
        ]);
        $d['is_active'] = $r->boolean('is_active');
        $d['is_cash'] = $r->boolean('is_cash');
        return $d;
    }
}
