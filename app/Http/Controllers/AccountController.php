<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function password()
    {
        return view('account.password');
    }

    public function updatePassword(Request $r)
    {
        $data = $r->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $r->user()->forceFill(['password' => Hash::make($data['password'])])->save();
        LoginLog::record('password_changed', $r);

        return back()->with('status', 'Password changed.');
    }

    public function logout(Request $r)
    {
        LoginLog::record('logout', $r);
        if ($r->user()) DB::table('users')->where('id', $r->user()->id)->update(['last_seen_at' => null]);
        Auth::guard('web')->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect(Route::has('login') ? route('login') : '/');
    }
}
