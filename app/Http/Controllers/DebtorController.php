<?php

namespace App\Http\Controllers;

use App\Models\Debtor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DebtorController extends Controller
{
    private function rules($id = null): array
    {
        return [
            'code'    => ['nullable', 'max:30', Rule::unique('debtors', 'code')->ignore($id)],
            'name'    => ['required', 'max:255'],
            'phone'   => ['nullable', 'max:30'],
            'email'   => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'max:255'],
        ];
    }

    public function index(Request $request)
    {
        $rows = Debtor::query()
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%")))
            ->orderBy('name')->paginate(25)->withQueryString();

        return view('debtors.index', compact('rows'));
    }

    public function store(Request $request)
    {
        Debtor::create($request->validate($this->rules()));

        return back()->with('status', 'Debtor added.');
    }

    public function update(Request $request, Debtor $debtor)
    {
        $debtor->update($request->validate($this->rules($debtor->id)) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Debtor updated.');
    }
}
