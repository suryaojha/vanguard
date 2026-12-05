<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(private OtpService $otpService) {}

    public function show()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if (!$user->two_factor_enabled) {
            return redirect()->route('user.dashboard');
        }

        // Send 2FA OTP if not sent yet
        if (!session('2fa_otp_sent')) {
            $this->otpService->sendLoginOtp($user->mobile, $user->email, $user->name);
            session(['2fa_otp_sent' => true]);
        }

        return view('auth.two-factor');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $user   = auth()->user();
        $result = $this->otpService->verify($user->mobile, $request->otp, 'login');

        if (!$result['success']) {
            return back()->withErrors(['otp' => $result['message']]);
        }

        session(['2fa_verified' => true, '2fa_otp_sent' => null]);

        return redirect()->intended(route('user.dashboard'));
    }
}
