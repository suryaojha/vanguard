<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class KycVerified
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || $user->kyc_status !== 'approved') {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'KYC verification required. Please complete your KYC to continue.',
                    'kyc_status' => $user?->kyc_status,
                ], 403);
            }

            return redirect()->route('user.kyc')
                ->with('warning', 'Please complete your KYC verification to access this feature.');
        }

        return $next($request);
    }
}
