<?php

namespace App\Http\Middleware;

use App\Models\LoginLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Records the sign-in (first request of a session) and keeps "last seen" fresh for the online list.
 * Works with any login screen, so no event listeners need registering. Never blocks the request.
 */
class TrackActivity
{
    public function handle(Request $request, Closure $next)
    {
        try {
            $u = $request->user();
            if ($u) {
                $now = now();
                if (! $request->session()->get('hg_signed_in')) {
                    $request->session()->put('hg_signed_in', true);
                    $request->session()->put('hg_seen_at', $now->timestamp);
                    DB::table('users')->where('id', $u->id)->update(['last_login_at' => $now, 'last_login_ip' => $request->ip(), 'last_seen_at' => $now]);
                    LoginLog::record('login', $request, $u);
                } elseif ($now->timestamp - (int) $request->session()->get('hg_seen_at', 0) >= 60) {
                    $request->session()->put('hg_seen_at', $now->timestamp);
                    DB::table('users')->where('id', $u->id)->update(['last_seen_at' => $now]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }
}
