<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Forgot-password and reset screens that work without Breeze/Fortify (route names hospital.forgot / hospital.reset). */
class PasswordResetController extends Controller
{
    public function forgot()
    {
        return view('auth.forgot');
    }

    public function send(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        try {
            $status = PasswordBroker::sendResetLink($r->only('email'), function ($user, $token) use ($r) {
                \Illuminate\Support\Facades\Notification::route('mail', $user->email)
                    ->notify(new \App\Notifications\HospitalResetPassword(route('hospital.reset', ['token' => $token, 'email' => $user->email])));
                LoginLog::record('reset_link', $r, $user, 'requested by user');
            });
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['email' => 'The reset email could not be sent. Check the mail settings in .env, or ask an administrator to issue a link for you.']);
        }

        // Same answer whether or not the address exists, so the form cannot be used to find valid emails.
        return back()->with('status', 'If that email address is registered, a reset link has been sent. It expires in '.config('auth.passwords.users.expire', 60).' minutes.');
    }

    public function form(Request $r, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]);
    }

    public function reset(Request $r)
    {
        $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => ['required', 'confirmed', Password::min(8)]]);
        $status = PasswordBroker::reset($r->only('email', 'password', 'password_confirmation', 'token'), function ($user, $password) use ($r) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
            LoginLog::record('password_reset', $r, $user);
        });

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'This reset link is invalid or has expired. Request a new one.']);
        }

        return redirect(Route::has('login') ? route('login') : '/')->with('status', 'Password changed. You can sign in now.');
    }
}
