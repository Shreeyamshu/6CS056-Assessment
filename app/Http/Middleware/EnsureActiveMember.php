<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveMember
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->suspended_at) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = 'This account is suspended. Contact an administrator.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 403)
            : to_route('login')->withErrors(['email' => $message]);
    }
}
