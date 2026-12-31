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
        $member = $request->user();
        if (! $member?->suspended_at) {
            $response = $next($request);
            if ($member) {
                $response->headers->set('Cache-Control', 'private, no-store');
            }

            return $response;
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
