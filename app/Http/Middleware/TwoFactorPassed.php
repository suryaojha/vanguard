<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TwoFactorPassed
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // 2FA not enabled — allow through
        if (!$user->two_factor_enabled) {
            return $next($request);
        }

        // Must have verified 2FA in this session
        if (!session('2fa_verified')) {
            return redirect()->route('2fa');
        }

        return $next($request);
    }
}
