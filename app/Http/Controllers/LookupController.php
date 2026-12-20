<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Cashbook;
use App\Models\Cashier;
use App\Models\CostCenter;
use App\Models\Payee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LookupController extends Controller
{
    private function entities(): array
    {
        return [
            'cost-centers' => [
                'model' => CostCenter::class, 'title' => 'Cost centres',
                'fields' => ['code' => ['Code', 'text'], 'name' => ['Name', 'text'], 'expense_account_id' => ['Default expense account', 'account']],
                'rules' => fn ($id) => [
                    'code' => ['required', 'max:20', Rule::unique('cost_centers', 'code')->ignore($id)],
                    'name' => ['required', 'max:255'],
                    'expense_account_id' => ['nullable', 'exists:accounts,id'],
                ],
            ],
            'payees' => [
                'model' => Payee::class, 'title' => 'Payees',
                'fields' => ['name' => ['Name', 'text'], 'phone' => ['Phone', 'text']],
                'rules' => fn ($id) => ['name' => ['required', 'max:255'], 'phone' => ['nullable', 'max:30']],
            ],
            'cashiers' => [
                'model' => Cashier::class, 'title' => 'Cashiers',
                'fields' => ['name' => ['Name', 'text'], 'staff_no' => ['Staff no.', 'text'], 'phone' => ['Phone', 'text']],
                'rules' => fn ($id) => ['name' => ['required', 'max:255'], 'staff_no' => ['nullable', 'max:30'], 'phone' => ['nullable', 'max:30']],
            ],
            'cashbooks' => [
                'model' => Cashbook::class, 'title' => 'Cashbooks',
                'fields' => [
                    'name' => ['Name', 'text'],
                    'type' => ['Type', 'select', ['bank' => 'Bank', 'petty_cash' => 'Petty cash', 'mpesa' => 'M-Pesa']],
                    'account_id' => ['GL account', 'account'],
                    'account_number' => ['Account number', 'text'],
                ],
                'rules' => fn ($id) => [
                    'name' => ['required', 'max:255'],
                    'type' => ['required', Rule::in(['bank', 'petty_cash', 'mpesa'])],
                    'account_id' => ['required', 'exists:accounts,id'],
                    'account_number' => ['nullable', 'max:50'],
                ],
            ],
        ];
    }

    private function entity(string $slug): array
    {
        return $this->entities()[$slug] ?? abort(404);
    }

    public function index(string $slug)
    {
        $e = $this->entity($slug);

        return view('lookups.index', [
            'slug' => $slug,
            'e' => $e,
            'rows' => $e['model']::orderBy('id')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request, string $slug)
    {
        $e = $this->entity($slug);
        $e['model']::create($request->validate($e['rules'](null)));

        return back()->with('status', 'Saved.');
    }

    public function update(Request $request, string $slug, int $id)
    {
        $e = $this->entity($slug);
        $row = $e['model']::findOrFail($id);
        $row->update($request->validate($e['rules']($id)) + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('status', 'Updated.');
    }
}
