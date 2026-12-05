<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TwoFactorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // If 2FA not enabled for this user, skip
        if (!$user->two_factor_enabled) {
            return $next($request);
        }

        // If already verified in this session, skip
        if (session('2fa_verified')) {
            return $next($request);
        }

        return redirect()->route('2fa');
    }
}
