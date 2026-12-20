<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('settings.index', [
            'settings' => Setting::with('account')->whereNotIn('key', PayrollSettingController::KEYS)->orderBy('id')->get(),
            'accounts' => Account::where('is_active', true)->orderBy('code')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'accounts'   => ['required', 'array'],
            'accounts.*' => ['nullable', 'exists:accounts,id'],
        ]);

        foreach ($data['accounts'] as $key => $accountId) {
            Setting::where('key', $key)->update(['account_id' => $accountId ?: null]);
        }

        return back()->with('status', 'Control accounts saved.');
    }
}
