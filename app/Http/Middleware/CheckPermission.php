<?php

namespace App\Http\Middleware;

use App\Models\LoginLog;
use App\Support\Perm;
use Closure;
use Illuminate\Http\Request;

/** Blocks any screen the user's role does not allow, even if they type the URL. */
class CheckPermission
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        $route = $request->route();
        $name = $route?->getName();
        if (! $user || ! $name) return $next($request);

        $slug = $route->parameter('slug');
        if (Perm::canRoute($user, $name, is_string($slug) ? $slug : null)) return $next($request);

        // Landing page not allowed: send them to the first screen they can use.
        if ($name === 'dashboard' && ($home = Perm::home($user))) return redirect($home);

        LoginLog::record('denied', $request, $user, $request->method().' '.$name);
        $message = Perm::role($user)
            ? 'Your role ('.Perm::role($user)->name.') does not allow this page.'
            : 'Your account has no role yet. Ask an administrator to assign one.';

        if ($request->expectsJson()) return response()->json(['message' => $message], 403);

        return response()->view('errors.denied', ['message' => $message], 403);
    }
}
