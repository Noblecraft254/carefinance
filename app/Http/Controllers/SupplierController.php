<?php
namespace App\Http\Controllers;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController extends Controller {
    public function index(Request $r) {
        $suppliers = Supplier::withBalance()
            ->when($r->q, fn($q, $s) => $q->where(fn($w) => $w->where('name', 'like', "%$s%")->orWhere('code', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")))
            ->orderBy('name')->paginate(25)->withQueryString();
        $next = 'SUP-' . str_pad((Supplier::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
        return view('suppliers.index', compact('suppliers', 'next'));
    }
    public function create() {
        $next = 'SUP-' . str_pad((Supplier::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT);
        return view('suppliers.form', ['supplier' => new Supplier(['code' => $next, 'payment_terms_days' => 30, 'is_active' => true])]);
    }
    public function store(Request $r) {
        Supplier::create($this->data($r));
        if ($r->expectsJson()) { session()->flash('ok', 'Supplier saved.'); return response()->json(['ok' => true]); }
        return redirect()->route('suppliers.index')->with('ok', 'Supplier saved.');
    }
    public function edit(Supplier $supplier) { return view('suppliers.form', compact('supplier')); }
    public function update(Request $r, Supplier $supplier) {
        $supplier->update($this->data($r, $supplier));
        return redirect()->route('suppliers.index')->with('ok', 'Supplier updated.');
    }
    public function destroy(Supplier $supplier) {
        if ($supplier->invoices()->exists() || $supplier->receipts()->exists())
            return back()->withErrors('Supplier has transactions; mark inactive instead.');
        $supplier->delete();
        return back()->with('ok', 'Supplier deleted.');
    }
    private function data(Request $r, ?Supplier $s = null): array {
        $d = $r->validate([
            'code' => ['required', 'max:20', Rule::unique('suppliers', 'code')->ignore($s)],
            'name' => 'required|max:255', 'contact_person' => 'nullable|max:255',
            'phone' => 'nullable|max:50', 'email' => 'nullable|email|max:255',
            'address' => 'nullable|max:255', 'tax_pin' => 'nullable|max:50',
            'payment_terms_days' => 'required|integer|min:0|max:365',
            'opening_balance' => 'nullable|numeric',
        ]);
        $d['opening_balance'] = $d['opening_balance'] ?? 0;
        $d['is_active'] = $r->boolean('is_active');
        return $d;
    }
}
