<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\PayItem;
use Illuminate\Http\Request;

/** The predefined allowances (income) and deductions that can be attached to staff or added to one month. */
class PayItemController extends Controller
{
    public function index()
    {
        return view('payroll.items.index', ['items' => PayItem::with('account')->orderBy('kind')->orderBy('name')->get(), 'accounts' => Account::where('is_active', true)->orderBy('code')->get()]);
    }

    private function rules(?int $id = null): array
    {
        return [
            'name' => 'required|string|max:120|unique:pay_items,name'.($id ? ','.$id : ''), 'kind' => 'required|in:earning,deduction', 'taxable' => 'nullable|boolean',
            'account_id' => 'nullable|exists:accounts,id', 'is_active' => 'nullable|boolean',
        ];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        PayItem::create(['name' => $d['name'], 'kind' => $d['kind'], 'taxable' => $d['kind'] === 'earning' && $r->boolean('taxable'), 'account_id' => $d['account_id'] ?? null, 'is_active' => true]);

        return back()->with('status', 'Added.');
    }

    public function update(Request $r, PayItem $item)
    {
        $d = $r->validate($this->rules($item->id));
        $item->update(['name' => $d['name'], 'kind' => $item->kind, 'taxable' => $item->kind === 'earning' && $r->boolean('taxable'), 'account_id' => $d['account_id'] ?? null, 'is_active' => $r->boolean('is_active')]);

        return back()->with('status', 'Saved.');
    }
}
