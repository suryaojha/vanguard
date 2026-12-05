<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class KycVerified
{
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!auth()->user()->isKycApproved()) {
            return redirect()->route('user.kyc')
                ->with('warning', 'Please complete KYC verification to access this feature.');
        }

        return $next($request);
    }
}
