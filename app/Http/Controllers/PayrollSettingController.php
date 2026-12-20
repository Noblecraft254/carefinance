<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Setting;
use Illuminate\Http\Request;

/** Payroll has its own settings area, separate from the general Control accounts page. */
class PayrollSettingController extends Controller
{
    public const KEYS = [
        'payroll_salaries_expense', 'payroll_employer_expense', 'payroll_net_payable', 'payroll_paye_payable',
        'payroll_nssf_payable', 'payroll_shif_payable', 'payroll_housing_payable', 'staff_loans',
    ];

    public function index()
    {
        return view('payroll.settings', [
            'settings' => Setting::with('account')->whereIn('key', self::KEYS)->orderBy('id')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function update(Request $r)
    {
        $data = $r->validate(['accounts' => ['required', 'array'], 'accounts.*' => ['nullable', 'exists:accounts,id']]);
        foreach ($data['accounts'] as $key => $id) {
            if (in_array($key, self::KEYS, true)) Setting::where('key', $key)->update(['account_id' => $id ?: null]);
        }

        return back()->with('status', 'Payroll accounts saved.');
    }
}
