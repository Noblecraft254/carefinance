<?php

namespace App\Http\Controllers;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as PasswordBroker;

class UserActivityController extends Controller
{
    public function users(Request $r)
    {
        $minutes = (int) config('hospital.online_minutes', 5);
        $users = User::orderBy('name')->get();
        $online = $users->filter(fn ($u) => $u->last_seen_at && \Illuminate\Support\Carbon::parse($u->last_seen_at)->gt(now()->subMinutes($minutes)))->count();

        $roles = \Illuminate\Support\Facades\DB::table('roles')->orderBy('name')->get();

        return view('admin.users', compact('users', 'minutes', 'online', 'roles'));
    }

    public function activity(Request $r)
    {
        $q = LoginLog::query()->orderByDesc('id');
        if ($r->filled('user_id')) $q->where('user_id', $r->user_id);
        if ($r->filled('event')) $q->where('event', $r->event);
        if ($r->filled('from')) $q->where('created_at', '>=', $r->from.' 00:00:00');
        if ($r->filled('to')) $q->where('created_at', '<=', $r->to.' 23:59:59');

        return view('admin.activity', ['rows' => $q->paginate(50)->withQueryString(), 'users' => User::orderBy('name')->get(['id', 'name', 'email'])]);
    }

    public function setRole(Request $r, User $user)
    {
        $data = $r->validate(['role_id' => 'required|exists:roles,id']);
        $new = DB::table('roles')->find($data['role_id']);
        $old = $user->role_id ? DB::table('roles')->find($user->role_id) : null;

        if ($old?->is_admin && ! $new->is_admin) {
            if ($user->id === $r->user()->id) return back()->withErrors('You cannot remove your own Administrator role. Ask another administrator.');
            if (DB::table('users')->where('role_id', $old->id)->count() <= 1) return back()->withErrors('There must be at least one Administrator.');
        }
        DB::table('users')->where('id', $user->id)->update(['role_id' => $new->id]);
        LoginLog::record('role_changed', $r, $user, ($old->name ?? 'none').' to '.$new->name.', by '.$r->user()->email);

        return back()->with('status', "{$user->name} is now {$new->name}.");
    }

    /** Creates a one-time reset link for a user and shows it to the administrator (works without mail). */
    public function resetLink(Request $r, User $user)
    {
        $token = PasswordBroker::broker()->createToken($user);
        $url = route('hospital.reset', ['token' => $token, 'email' => $user->email]);
        LoginLog::record('reset_link', $r, $user, 'issued by '.$r->user()->email);

        return back()->with('status', "Reset link for {$user->name} (valid ".config('auth.passwords.users.expire', 60).' minutes): '.$url);
    }

    public function status(Request $r)
    {
        $uptime = null;
        if (is_readable('/proc/uptime')) $uptime = (int) explode(' ', trim(file_get_contents('/proc/uptime')))[0];
        $dbUp = null; $dbVersion = null;
        try {
            $dbUp = (int) (DB::selectOne("SHOW GLOBAL STATUS LIKE 'Uptime'")->Value ?? 0);
            $dbVersion = DB::selectOne('select version() v')->v;
        } catch (\Throwable $e) {}
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : null;
        $disk = ['free' => @disk_free_space(base_path()), 'total' => @disk_total_space(base_path())];
        $started = \Illuminate\Support\Facades\Cache::rememberForever('hospital.first_seen', fn () => now()->toDateTimeString());

        return view('admin.status', compact('uptime', 'dbUp', 'dbVersion', 'load', 'disk', 'started'));
    }
}
